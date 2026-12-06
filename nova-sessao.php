<?php
// nova-sessao.php: POST /sessoes
// LÓGICA da tela de nova sessão; o HTML fica em telas/nova-sessao.php
// o ADMIN escolhe o monitor primeiro (nova-sessao.php?monitor=ID) e só depois vê as disciplinas dele
require_once __DIR__ . '/api.php';

// MONITOR cria para si mesmo; o ADMIN também passa e escolhe o monitor
exigirPapel('MONITOR');

$usuario = usuarioLogado();
$ehAdmin = $usuario['papel'] === 'ADMIN';

$erro = null;          // mensagem em cima do formulário
$errosCampos = [];     // problema de cada campo, vindo de um 400
$primeiroErro = null;  // campo que recebe o autofocus

// a tela tem três jeitos:
//   'escolher'        só o ADMIN: select de monitor e o botão Continuar (GET)
//   'inativo'         só o MONITOR: o cadastro dele está inativo, aviso no lugar do formulário
//   'sem-disciplinas' o monitor não atende nenhuma disciplina: aviso no lugar do formulário
//   'formulario'      disciplina (só as do monitor), início, duração, local e vagas
$etapa = 'formulario';
$monitores = [];             // select do ADMIN na etapa 'escolher'
$monitorEscolhido = null;    // monitor da API (id, nome, ativo, disciplinas) que o ADMIN escolheu
$erroMonitor = null;         // problema embaixo do select de monitor
// "Trocar monitor" volta para a etapa 1 com o monitor atual já marcado (nova-sessao.php?trocar=ID); só marca, não avança
$monitorMarcado = idGet('trocar');
$atendidas = null;           // ids das disciplinas do monitor; null = não deu para ler (fica a lista inteira)

// o monitor vem no endereço (?monitor=ID): no GET do Continuar e no POST do formulário (action com o mesmo endereço)
// isset: sem ?monitor= é a primeira vez; vazio (ou lista) é o Continuar sem escolher
$parametroMonitor = trim(textoGet('monitor'));
if ($ehAdmin) {
    if (!isset($_GET['monitor'])) {
        $etapa = 'escolher';
    } elseif ($parametroMonitor === '') {
        // Continuar sem escolher
        $etapa = 'escolher';
        $erroMonitor = 'Escolha o monitor.';
    } elseif (!preg_match('/^\d+$/D', $parametroMonitor)) {
        // só dígitos vão para o caminho: o curl resolve "." e ".." como pasta ("/monitores/." viraria a lista)
        $erro = 'Monitor não encontrado. Escolha um monitor da lista.';
        $etapa = 'escolher';
    } else {
        // quem diz se o monitor existe (e se o número cabe no id) é a API
        $resposta = chamarApi('GET', '/monitores/' . $parametroMonitor);
        if ($resposta['status'] === 200) {
            $monitorEscolhido = $resposta['dados'];
        } elseif ($resposta['status'] === 400 || $resposta['status'] === 404) {
            // id que não é número ou que não existe: volta para a escolha
            $erro = 'Monitor não encontrado. Escolha um monitor da lista.';
            $etapa = 'escolher';
        } else {
            $erro = $resposta['dados']['mensagem'];
            $etapa = 'escolher';
        }

        // o select só traz os ativos; um inativo no endereço volta para a escolha (a API também barra)
        if ($monitorEscolhido && !$monitorEscolhido['ativo']) {
            $erro = $monitorEscolhido['nome'] . ' está inativo e não pode criar sessões. Escolha outro monitor.';
            $etapa = 'escolher';
            $monitorEscolhido = null;
        }

        if ($monitorEscolhido) {
            $atendidas = $monitorEscolhido['disciplinas'];
        }
    }
} else {
    // o MONITOR só vê as disciplinas que atende; a API manda só os ids delas
    // (se essa leitura falhar, fica a lista inteira: a API confere a RN1 do mesmo jeito)
    $resposta = chamarApi('GET', '/monitores/' . (int) $usuario['monitorId']);
    if ($resposta['status'] === 200) {
        $atendidas = $resposta['dados']['disciplinas'];
        // inativo não cria sessão (a API barra com MONITOR_INATIVO); o aviso vem antes do de sem disciplinas
        if (!$resposta['dados']['ativo']) {
            $etapa = 'inativo';
        }
    }
}

// sem nenhuma disciplina não adianta mostrar o formulário
if ($atendidas === [] && $etapa === 'formulario') {
    $etapa = 'sem-disciplinas';
}

// o que aparece nos campos: vazio na primeira vez (a duração começa em 1 h), o que a pessoa digitou depois de um erro
$campos = [
    'disciplinaId' => '',
    'inicio' => '',
    'duracaoMinutos' => '60',
    'local' => '',
    'vagas' => '',
];

// o ADMIN só envia depois de escolher um monitor que existe e está ativo
// (a disciplina não é conferida aqui: quem garante que o monitor a atende é a API, RN1)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $etapa !== 'escolher') {
    foreach ($campos as $nome => $valor) {
        $campos[$nome] = trim(textoPost($nome));
    }

    // o formulário entrega texto; a API exige inteiro nos ids, na duração e nas vagas
    // o fim não vai: a API calcula com o início e a duração
    $corpo = [
        'disciplinaId' => inteiroOuTexto($campos['disciplinaId']),
        'inicio' => paraApi($campos['inicio']),
        'duracaoMinutos' => inteiroOuTexto($campos['duracaoMinutos']),
        'local' => $campos['local'],
        'vagas' => inteiroOuTexto($campos['vagas']),
    ];
    // o MONITOR não manda monitorId: a API usa o monitor logado; o ADMIN manda o que escolheu
    if ($ehAdmin) {
        $corpo['monitorId'] = $monitorEscolhido['id'];
    }

    $resposta = chamarApi('POST', '/sessoes', $corpo);

    if ($resposta['status'] === 201) {
        guardarAviso('ok', 'Sessão criada.');
        redirecionar('sessao.php?id=' . (int) $resposta['dados']['id']);
    }

    // 400: a mensagem da API em cima e o problema de cada campo embaixo dele
    // 409 CONFLITO_DE_HORARIO, 422 (passado, não atende, inativo), 403 ou API fora do ar: só a mensagem em cima
    $erro = $resposta['dados']['mensagem'];
    $errosCampos = errosDosCampos($resposta);

    // o foco vai para o primeiro campo com erro, na ordem em que aparecem na tela
    foreach (['disciplinaId', 'inicio', 'duracaoMinutos', 'local', 'vagas'] as $nome) {
        if (isset($errosCampos[$nome])) {
            $primeiroErro = $nome;
            break;
        }
    }
}

$disciplinas = [];
if ($etapa === 'escolher') {
    // o ADMIN escolhe entre os monitores ativos (o inativo não pode criar sessão)
    // ativo vai como texto 'true': http_build_query transformaria o booleano em "1"
    $resposta = chamarApi('GET', '/monitores?' . http_build_query(['ativo' => 'true']));
    if ($resposta['status'] === 200) {
        $monitores = $resposta['dados'];
    } elseif (!$erro) {
        $erro = $resposta['dados']['mensagem'];
    }
} elseif ($etapa === 'formulario') {
    // disciplinas para o select: só as que o monitor atende (ou todas, se não deu para ler o monitor)
    $resposta = chamarApi('GET', '/disciplinas');
    if ($resposta['status'] === 200) {
        foreach ($resposta['dados'] as $disciplina) {
            if ($atendidas === null || in_array($disciplina['id'], $atendidas)) {
                $disciplinas[] = $disciplina;
            }
        }
    } elseif (!$erro) {
        $erro = $resposta['dados']['mensagem'];
    }
}

$titulo = 'Nova sessão';
if ($etapa === 'escolher') {
    $subtitulo = 'Escolha o monitor; depois, a disciplina e o horário.';
} elseif ($etapa === 'formulario') {
    $subtitulo = 'Aparece na lista de sessões assim que for criada.';
}
$voltar = ['href' => 'sessoes.php', 'texto' => 'Sessões'];
require __DIR__ . '/telas/nova-sessao.php';

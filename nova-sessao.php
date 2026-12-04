<?php
// nova-sessao.php: POST /sessoes
// LÓGICA da tela de nova sessão; o HTML fica em telas/nova-sessao.php
require_once __DIR__ . '/api.php';

// MONITOR cria para si mesmo; o ADMIN também passa e escolhe o monitor
exigirPapel('MONITOR');

$usuario = usuarioLogado();
$ehAdmin = $usuario['papel'] === 'ADMIN';

$erro = null;          // mensagem em cima do formulário
$errosCampos = [];     // problema de cada campo, vindo de um 400
$primeiroErro = null;  // campo que recebe o autofocus

// o que aparece nos campos: vazio na primeira vez, o que a pessoa digitou depois de um erro
$campos = [
    'monitorId' => '',
    'disciplinaId' => '',
    'inicio' => '',
    'fim' => '',
    'local' => '',
    'vagas' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($campos as $nome => $valor) {
        $campos[$nome] = trim($_POST[$nome] ?? '');
    }

    // o formulário entrega texto; a API exige inteiro nos ids e nas vagas
    $corpo = [
        'disciplinaId' => (int) $campos['disciplinaId'],
        'inicio' => paraApi($campos['inicio']),
        'fim' => paraApi($campos['fim']),
        'local' => $campos['local'],
        'vagas' => (int) $campos['vagas'],
    ];
    // o MONITOR não manda monitorId: a API usa o monitor logado; o ADMIN precisa dizer qual é
    if ($ehAdmin) {
        $corpo['monitorId'] = (int) $campos['monitorId'];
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
    foreach (['monitorId', 'disciplinaId', 'inicio', 'fim', 'local', 'vagas'] as $nome) {
        if (isset($errosCampos[$nome])) {
            $primeiroErro = $nome;
            break;
        }
    }
}

// disciplinas para o select
$disciplinas = [];
$resposta = chamarApi('GET', '/disciplinas');
if ($resposta['status'] === 200) {
    $disciplinas = $resposta['dados'];
} elseif (!$erro) {
    $erro = $resposta['dados']['mensagem'];
}

$monitores = [];
if ($ehAdmin) {
    // o ADMIN escolhe entre os monitores ativos (o inativo não pode criar sessão)
    // ativo vai como texto 'true': http_build_query transformaria o booleano em "1"
    $resposta = chamarApi('GET', '/monitores?' . http_build_query(['ativo' => 'true']));
    if ($resposta['status'] === 200) {
        $monitores = $resposta['dados'];
    } elseif (!$erro) {
        $erro = $resposta['dados']['mensagem'];
    }
} else {
    // o MONITOR só vê as disciplinas que atende; a API manda só os ids delas
    // (se essa leitura falhar, fica a lista inteira: a API confere a RN1 do mesmo jeito)
    $resposta = chamarApi('GET', '/monitores/' . (int) $usuario['monitorId']);
    if ($resposta['status'] === 200) {
        $atendidas = [];
        foreach ($disciplinas as $disciplina) {
            if (in_array($disciplina['id'], $resposta['dados']['disciplinas'])) {
                $atendidas[] = $disciplina;
            }
        }
        $disciplinas = $atendidas;
    }
}

$titulo = 'Nova sessão';
$subtitulo = 'Aparece na lista de sessões assim que for criada.';
$voltar = ['href' => 'sessoes.php', 'texto' => 'Sessões'];
require __DIR__ . '/telas/nova-sessao.php';

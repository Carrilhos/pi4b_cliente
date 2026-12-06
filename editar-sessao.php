<?php
// editar-sessao.php: GET /sessoes/{id} + PUT /sessoes/{id}
// LÓGICA da tela de edição; o HTML fica em telas/editar-sessao.php
require_once __DIR__ . '/api.php';

exigirPapel('MONITOR');

$usuario = usuarioLogado();

// idGet (só dígitos) impede que alguém mande "../" no caminho da API
$id = idGet('id');

$erro = null;          // mensagem em cima do formulário (ou no lugar dele, se a sessão não existe)
$errosCampos = [];     // problema de cada campo, vindo de um 400
$primeiroErro = null;  // campo que recebe o autofocus
$campos = [];
$inscritos = 0;

// a sessão é lida de novo também no POST: dela vêm o dono, a disciplina e o monitor originais
$sessao = null;
$resposta = chamarApi('GET', '/sessoes/' . $id);
if ($resposta['status'] === 200) {
    $sessao = $resposta['dados'];
} else {
    // 404 SESSAO_NAO_ENCONTRADA ou API fora do ar: a tela mostra a mensagem e o link de volta
    $erro = $resposta['dados']['mensagem'];
}

if ($sessao) {
    // só o dono edita: o MONITOR da sessão ou o ADMIN
    $ehDono = $usuario['papel'] === 'ADMIN' || $sessao['monitorId'] === $usuario['monitorId'];
    if (!$ehDono) {
        guardarAviso('erro', 'Só o monitor da sessão pode editá-la.');
        redirecionar('sessao.php?id=' . $id);
    }

    // a API só altera sessão ABERTA que ainda não terminou; nem adianta mostrar o formulário
    if ($sessao['status'] !== 'ABERTA' || jaTerminou($sessao['fim'])) {
        guardarAviso('erro', 'Só é possível editar uma sessão aberta que ainda não terminou.');
        redirecionar('sessao.php?id=' . $id);
    }

    // as vagas não podem ficar abaixo das inscrições ativas
    $inscritos = $sessao['vagas'] - $sessao['vagasDisponiveis'];

    // primeira vez: os campos vêm da sessão (o datetime-local não aceita segundos)
    // duração fora da lista (sessão antiga) não marca nenhuma opção: a pessoa precisa escolher uma
    $campos = [
        'inicio' => paraFormulario($sessao['inicio']),
        'duracaoMinutos' => $sessao['duracaoMinutos'],
        'local' => $sessao['local'],
        'vagas' => $sessao['vagas'],
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // depois de um erro, o formulário volta com o que a pessoa digitou
        foreach ($campos as $nome => $valor) {
            $campos[$nome] = trim(textoPost($nome));
        }

        // o PUT pede o corpo inteiro, igual ao POST /sessoes
        // monitorId e disciplinaId vão com os valores da sessão: não podem ser trocados
        // (o ADMIN precisa mandar o monitorId; para o MONITOR é o próprio, então também pode ir)
        $corpo = [
            'monitorId' => (int) $sessao['monitorId'],
            'disciplinaId' => (int) $sessao['disciplinaId'],
            'inicio' => paraApi($campos['inicio']),
            'duracaoMinutos' => inteiroOuTexto($campos['duracaoMinutos']),
            'local' => $campos['local'],
            'vagas' => inteiroOuTexto($campos['vagas']),
        ];

        $resposta = chamarApi('PUT', '/sessoes/' . $id, $corpo);

        if ($resposta['status'] === 200) {
            guardarAviso('ok', 'Sessão alterada.');
            redirecionar('sessao.php?id=' . $id);
        }

        // 400: a mensagem da API em cima e o problema de cada campo embaixo dele
        // 409 CONFLITO_DE_HORARIO, 422 (passado, vagas, já terminou, campo não alterável...), 403
        // ou API fora do ar: só a mensagem em cima
        $erro = $resposta['dados']['mensagem'];
        $errosCampos = errosDosCampos($resposta);

        // o foco vai para o primeiro campo com erro, na ordem em que aparecem na tela
        foreach (['inicio', 'duracaoMinutos', 'local', 'vagas'] as $nome) {
            if (isset($errosCampos[$nome])) {
                $primeiroErro = $nome;
                break;
            }
        }
    }
}

$titulo = 'Editar sessão';
if ($sessao) {
    $voltar = ['href' => 'sessao.php?id=' . $id, 'texto' => $sessao['disciplinaNome']];
} else {
    $voltar = ['href' => 'sessoes.php', 'texto' => 'Sessões'];
}
require __DIR__ . '/telas/editar-sessao.php';

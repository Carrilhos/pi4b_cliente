<?php
// editar-disciplina.php: GET /disciplinas (para achar a disciplina) + PUT /disciplinas/{id}
// LÓGICA da edição de disciplina; o HTML fica em telas/editar-disciplina.php
require_once __DIR__ . '/api.php';

exigirPapel('COORDENADOR');

// idGet (só dígitos) impede que alguém mande "../" no caminho da API
$id = idGet('id');

$erro = null;            // mensagem em cima do formulário
$errosCampos = [];       // problema de cada campo, vindo de um 400
$primeiroErro = null;    // campo que recebe o autofocus

// não existe GET /disciplinas/{id}: a disciplina sai da lista (lida de novo também no POST)
$disciplina = null;
$resposta = chamarApi('GET', '/disciplinas');
if ($resposta['status'] !== 200) {
    // API fora do ar ou outro erro: volta para a lista, que mostra o problema
    guardarAviso('erro', $resposta['dados']['mensagem']);
    redirecionar('disciplinas.php');
}
foreach ($resposta['dados'] as $item) {
    if ($item['id'] === $id) {
        $disciplina = $item;
    }
}
if (!$disciplina) {
    guardarAviso('erro', 'Disciplina não encontrada. Ela pode ter sido excluída.');
    redirecionar('disciplinas.php');
}

// primeira vez: os campos vêm da disciplina
$campos = ['codigo' => $disciplina['codigo'], 'nome' => $disciplina['nome']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // depois de um erro, o formulário volta com o que a pessoa digitou
    foreach ($campos as $nome => $valor) {
        $campos[$nome] = textoPost($nome);
    }

    // quem confere os campos e passa o código para maiúsculas é a API
    $resposta = chamarApi('PUT', '/disciplinas/' . $id, $campos);

    if ($resposta['status'] === 200) {
        guardarAviso('ok', 'Disciplina alterada: ' . $resposta['dados']['codigo'] . ' · ' . $resposta['dados']['nome'] . '.');
        redirecionar('disciplinas.php');
    }

    // 404: foi excluída enquanto a tela estava aberta
    if ($resposta['status'] === 404) {
        guardarAviso('erro', $resposta['dados']['mensagem']);
        redirecionar('disciplinas.php');
    }

    // 409 DISCIPLINA_JA_CADASTRADA, 400 ou API fora do ar
    $erro = $resposta['dados']['mensagem'];
    $errosCampos = errosDosCampos($resposta);

    // o foco vai para o primeiro campo com erro, na ordem em que aparecem na tela
    foreach (['codigo', 'nome'] as $nome) {
        if (isset($errosCampos[$nome])) {
            $primeiroErro = $nome;
            break;
        }
    }
}

$titulo = 'Editar disciplina';
$subtitulo = 'Os monitores e as sessões da disciplina passam a mostrar o código e o nome novos.';
$voltar = ['href' => 'disciplinas.php', 'texto' => 'Disciplinas'];
require __DIR__ . '/telas/editar-disciplina.php';

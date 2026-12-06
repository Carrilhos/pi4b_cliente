<?php
// nova-disciplina.php: POST /disciplinas
// LÓGICA do cadastro de disciplina; o HTML fica em telas/nova-disciplina.php
require_once __DIR__ . '/api.php';

exigirPapel('COORDENADOR');

// o que foi digitado, para o formulário voltar preenchido
$campos = ['codigo' => '', 'nome' => ''];
$erro = null;            // mensagem em cima do formulário
$errosCampos = [];       // problema de cada campo, vindo de um 400
$primeiroErro = null;    // campo que recebe o autofocus

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($campos as $nome => $valor) {
        $campos[$nome] = textoPost($nome);
    }

    // quem confere os campos (obrigatórios, tamanho) e passa o código para maiúsculas é a API
    $resposta = chamarApi('POST', '/disciplinas', $campos);

    if ($resposta['status'] === 201) {
        guardarAviso('ok', 'Disciplina cadastrada: ' . $resposta['dados']['codigo'] . ' · ' . $resposta['dados']['nome'] . '.');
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

$titulo = 'Nova disciplina';
$subtitulo = 'Depois de cadastrada, ela pode ser vinculada aos monitores.';
$voltar = ['href' => 'disciplinas.php', 'texto' => 'Disciplinas'];
require __DIR__ . '/telas/nova-disciplina.php';

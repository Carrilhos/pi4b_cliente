<?php
// novo-aluno.php: POST /alunos (cria o aluno e o login dele; como monitor, cria também o monitor sem disciplinas)
// LÓGICA do cadastro de aluno; o HTML fica em telas/novo-aluno.php
require_once __DIR__ . '/api.php';

exigirPapel('COORDENADOR');

// o que foi digitado, para o formulário voltar preenchido (a senha nunca volta)
$campos = ['nome' => '', 'email' => '', 'matricula' => '', 'curso' => ''];
$tipo = 'aluno';         // 'aluno' ou 'monitor'
$erro = null;            // mensagem em cima do formulário
$errosCampos = [];       // problema de cada campo, vindo de um 400
$primeiroErro = null;    // campo que recebe o autofocus

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($campos as $nome => $valor) {
        $campos[$nome] = textoPost($nome);
    }
    $senha = textoPost('senha');
    $tipo = textoPost('tipo') === 'monitor' ? 'monitor' : 'aluno';

    // quem confere os campos (obrigatórios, formato do e-mail, tamanho da senha) é a API, que responde 400 com os campos
    // monitor vai como booleano de verdade no JSON
    $corpo = $campos;
    $corpo['senha'] = $senha;
    $corpo['monitor'] = $tipo === 'monitor';
    $resposta = chamarApi('POST', '/alunos', $corpo);

    if ($resposta['status'] === 201) {
        if ($tipo === 'monitor') {
            guardarAviso('ok', 'Monitor cadastrado: ' . $resposta['dados']['nome'] . '. Ainda não atende nenhuma disciplina.');
        } else {
            guardarAviso('ok', 'Aluno cadastrado: ' . $resposta['dados']['nome'] . '.');
        }
        redirecionar('alunos.php');
    }

    // 409 EMAIL_JA_CADASTRADO ou MATRICULA_JA_CADASTRADA, 400 ou API fora do ar
    $erro = $resposta['dados']['mensagem'];
    $errosCampos = errosDosCampos($resposta);

    // o foco vai para o primeiro campo com erro, na ordem em que aparecem na tela
    foreach (['nome', 'email', 'matricula', 'curso', 'senha', 'monitor'] as $nome) {
        if (isset($errosCampos[$nome])) {
            $primeiroErro = $nome;
            break;
        }
    }
}

$titulo = 'Novo aluno';
$subtitulo = 'Cria o cadastro e o login. O monitor começa sem disciplinas.';
$voltar = ['href' => 'alunos.php', 'texto' => 'Alunos'];
require __DIR__ . '/telas/novo-aluno.php';

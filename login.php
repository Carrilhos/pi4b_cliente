<?php
// login.php: POST /login
// LÓGICA da tela de login; o HTML fica em telas/login.php
require_once __DIR__ . '/api.php';

// quem já está logado não precisa ver o login
if (usuarioLogado()) {
    redirecionar('sessoes.php');
}

$email = '';
$erro = null;          // mensagem em cima do formulário
$errosCampos = [];     // problema de cada campo, vindo de um 400

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    $resposta = chamarApi('POST', '/login', ['email' => $email, 'senha' => $senha]);

    if ($resposta['status'] === 200) {
        // guarda o token (vai em toda chamada) e o usuário (nome e papel para o menu)
        $_SESSION['token'] = $resposta['dados']['token'];
        $_SESSION['usuario'] = $resposta['dados']['usuario'];
        // troca o id da sessão depois do login, para ninguém reaproveitar um id antigo
        session_regenerate_id(true);
        redirecionar('sessoes.php');
    }

    // 401 LOGIN_INVALIDO, 400 (campo vazio) ou API fora do ar (status 0): a API já manda a mensagem
    $erro = $resposta['dados']['mensagem'];
    $errosCampos = errosDosCampos($resposta);
}

$titulo = 'Entrar';
require __DIR__ . '/telas/login.php';

<?php
// sair.php: a API não tem logout; o cliente só descarta o token, apagando a sessão do PHP
require_once __DIR__ . '/api.php';

session_destroy();
redirecionar('login.php');

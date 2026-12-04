<?php
// index.php: a porta de entrada; quem já fez login vai para as sessões, quem não fez vai para o login
require_once __DIR__ . '/api.php';

if (usuarioLogado()) {
    redirecionar('sessoes.php');
}
redirecionar('login.php');

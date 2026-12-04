<?php
// config.php: configurações do cliente web
// a URL da API fica só aqui; para apontar para outro servidor, basta trocar esta linha

// endereço da API de monitorias (sem a barra no final)
define('API_URL', 'http://localhost:3000');

// quanto tempo esperar a API, em segundos
define('API_TEMPO_CONEXAO', 5);  // para conseguir conectar
define('API_TEMPO_TOTAL', 15);   // para a resposta inteira chegar

// nome que aparece no topo das páginas
define('NOME_SISTEMA', 'Monitorias Acadêmicas');

// a API trabalha na hora de Pelotas, sem fuso; o PHP precisa usar a mesma hora
// (usada no jaTerminou() e nas datas mostradas na tela)
date_default_timezone_set('America/Sao_Paulo');

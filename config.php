<?php
// config.php: configurações do cliente web
// a URL da API fica só aqui; em produção ela vem da variável de ambiente API_URL

// endereço da API de monitorias; sem a variável, usa a API local (desenvolvimento)
// a barra do final é tirada, porque os caminhos já começam com "/"
define('API_URL', rtrim(getenv('API_URL') ?: 'http://localhost:3000', '/'));

// quanto tempo esperar a API, em segundos
define('API_TEMPO_CONEXAO', 5);  // para conseguir conectar
define('API_TEMPO_TOTAL', 15);   // para a resposta inteira chegar

// nome que aparece no topo das páginas
define('NOME_SISTEMA', 'Monitorias Acadêmicas');

// a API trabalha na hora de Pelotas, sem fuso; o PHP precisa usar a mesma hora
// (usada no jaTerminou() e nas datas mostradas na tela)
date_default_timezone_set('America/Sao_Paulo');

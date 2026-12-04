<?php
// sessoes.php: GET /disciplinas, GET /sessoes e POST /sessoes/{id}/inscricoes
// LÓGICA da lista de sessões; o HTML fica em telas/sessoes.php
require_once __DIR__ . '/api.php';

exigirLogin();
$usuario = usuarioLogado();

// filtros vindos da URL (formulário GET); o id da disciplina vira número
$filtros = [
    'disciplina' => (int) ($_GET['disciplina'] ?? 0),
    'status'     => $_GET['status'] ?? '',
    'data'       => $_GET['data'] ?? '',
];

// filtro vazio não vai para a API (disciplina= vazio dá 400); array_filter tira o 0 e o ''
$query = http_build_query(array_filter($filtros));

// endereço desta lista com os filtros atuais: o POST de inscrição volta para cá sem perder os filtros
$enderecoLista = 'sessoes.php';
if ($query !== '') {
    $enderecoLista = 'sessoes.php?' . $query;
}

// POST = clicou em "Inscrever-se" numa linha
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idSessao = (int) ($_POST['sessao'] ?? 0);

    // sem corpo (null): a API inscreve o aluno do token; um [] viraria a lista JSON []
    $resposta = chamarApi('POST', '/sessoes/' . $idSessao . '/inscricoes', null);

    if ($resposta['status'] === 201) {
        guardarAviso('ok', 'Inscrição feita. A sessão já aparece em Minhas inscrições.');
    } else {
        // 409 JA_INSCRITO, 409 SEM_VAGAS, 422 SESSAO_NAO_ABERTA... a API já manda a mensagem
        guardarAviso('erro', $resposta['dados']['mensagem']);
    }
    redirecionar($enderecoLista);
}

// disciplinas para o select do filtro e para achar o código de cada sessão
$disciplinas = [];
$codigos = [];   // id da disciplina => código (ex.: 1 => 'ADS101')
$resposta = chamarApi('GET', '/disciplinas');
if ($resposta['status'] === 200) {
    $disciplinas = $resposta['dados'];
    foreach ($disciplinas as $disciplina) {
        $codigos[$disciplina['id']] = $disciplina['codigo'];
    }
}

// opções do select de status (o valor vai para a API, o texto sai do nomeStatus na tela)
$listaStatus = ['ABERTA', 'CONCLUIDA', 'CANCELADA'];

// a lista de sessões com os filtros
$sessoes = [];
$erro = null;
$resposta = chamarApi('GET', '/sessoes' . ($query !== '' ? '?' . $query : ''));
if ($resposta['status'] === 200) {
    $sessoes = $resposta['dados'];
} else {
    // API fora do ar (status 0) ou filtro inválido (400): mostra a mensagem no lugar da tabela
    $erro = $resposta['dados']['mensagem'];
}

// só quem é aluno se inscreve (ADMIN e coordenação não têm alunoId); para eles nem aparece a coluna
$ehAluno = $usuario['alunoId'] !== null;

foreach ($sessoes as $i => $sessao) {
    // a sessão só traz o id da disciplina; o código vem do mapa montado acima
    $sessoes[$i]['disciplinaCodigo'] = $codigos[$sessao['disciplinaId']] ?? '';

    // mesmas regras da API, para não mostrar um botão que só daria erro
    $sessoes[$i]['podeInscrever'] = $ehAluno
        && $sessao['status'] === 'ABERTA'
        && !jaTerminou($sessao['fim'])
        && $sessao['vagasDisponiveis'] > 0
        && $sessao['monitorId'] !== $usuario['monitorId'];   // o monitor não se inscreve na própria sessão
}

// a mensagem da lista vazia muda se a pessoa filtrou ou não
$temFiltro = $query !== '';

// botão principal só para quem cria sessões (MONITOR; o ADMIN passa)
$acao = null;
if (temPapel('MONITOR')) {
    $acao = ['href' => 'nova-sessao.php', 'texto' => 'Nova sessão'];
}

$titulo = 'Sessões de monitoria';
require __DIR__ . '/telas/sessoes.php';

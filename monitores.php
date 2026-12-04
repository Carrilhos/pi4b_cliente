<?php
// monitores.php: GET /monitores (com filtros) + PUT /monitores/{id} (ativar ou desativar)
// LÓGICA da lista de monitores; o HTML fica em telas/monitores.php
require_once __DIR__ . '/api.php';

exigirPapel('COORDENADOR');

$erro = null;   // mensagem da API em cima da lista

// filtros que vieram pela URL; o que não for válido fica vazio
// ativo vai como TEXTO 'true'/'false': http_build_query transformaria o booleano true em "1"
$filtroAtivo = $_GET['ativo'] ?? '';
if ($filtroAtivo !== 'true' && $filtroAtivo !== 'false') {
    $filtroAtivo = '';
}
$filtroDisciplina = (int) ($_GET['disciplina'] ?? 0);

// array_filter tira os filtros vazios ('' e 0): a API responde 400 para disciplina= vazio
$filtros = array_filter([
    'ativo' => $filtroAtivo,
    'disciplina' => $filtroDisciplina,
]);
$query = http_build_query($filtros);

// endereço desta página com os filtros, para o formulário de ação e o redirect voltarem para a mesma lista
$enderecoAtual = 'monitores.php';
if ($query !== '') {
    $enderecoAtual .= '?' . $query;
}

// ativar ou desativar: o formulário manda POST e aqui vira PUT na API
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'alterar') {
    $monitorId = (int) ($_POST['monitor'] ?? 0);
    // a API exige um booleano de verdade no JSON
    $ativo = ($_POST['ativo'] ?? '') === '1';

    $resposta = chamarApi('PUT', '/monitores/' . $monitorId, ['ativo' => $ativo]);

    if ($resposta['status'] === 200) {
        $nome = $resposta['dados']['nome'];
        if ($ativo) {
            guardarAviso('ok', 'Monitor ativado: ' . $nome . '.');
        } else {
            guardarAviso('ok', 'Monitor desativado: ' . $nome . '. As sessões abertas continuam na lista.');
        }
        redirecionar($enderecoAtual);
    }

    // 404 (monitor não existe), 403, 400 ou API fora do ar: mostra a mensagem em cima da lista
    $erro = $resposta['dados']['mensagem'];
}

// disciplinas: para o filtro e para trocar os ids de cada monitor pelos nomes
$disciplinas = [];
$nomesDisciplinas = [];
$respostaDisciplinas = chamarApi('GET', '/disciplinas');
if ($respostaDisciplinas['status'] === 200) {
    $disciplinas = $respostaDisciplinas['dados'];
    foreach ($disciplinas as $disciplina) {
        $nomesDisciplinas[$disciplina['id']] = $disciplina['nome'];
    }
} elseif (!$erro) {
    $erro = $respostaDisciplinas['dados']['mensagem'];
}

$monitores = [];
$resposta = chamarApi('GET', '/monitores' . ($query !== '' ? '?' . $query : ''));
if ($resposta['status'] === 200) {
    $monitores = $resposta['dados'];
    foreach ($monitores as $i => $monitor) {
        // a API manda só os ids; se algum id não estiver na lista, mostra o próprio id
        $nomes = [];
        foreach ($monitor['disciplinas'] as $disciplinaId) {
            $nomes[] = $nomesDisciplinas[$disciplinaId] ?? 'Disciplina ' . $disciplinaId;
        }
        $monitores[$i]['nomesDisciplinas'] = implode(', ', $nomes);
        // a API de monitores não devolve a matrícula hoje; se um dia devolver, a tela já mostra
        $monitores[$i]['matricula'] = $monitor['matricula'] ?? '';
    }
} elseif (!$erro) {
    $erro = $resposta['dados']['mensagem'];
}

// para a lista vazia saber se oferece "Limpar filtros"
$temFiltro = $query !== '';

$titulo = 'Monitores';
$acao = ['href' => 'novo-monitor.php', 'texto' => 'Novo monitor'];
require __DIR__ . '/telas/monitores.php';

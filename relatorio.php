<?php
// relatorio.php: GET /relatorios/avaliacoes
// LÓGICA do relatório de avaliações; o HTML fica em telas/relatorio.php
require_once __DIR__ . '/api.php';

exigirPapel('COORDENADOR');

$linhas = [];   // uma linha por monitor e disciplina
$erro = null;   // mensagem da API, se alguma chamada falhar

$resposta = chamarApi('GET', '/relatorios/avaliacoes');

if ($resposta['status'] === 200) {
    $linhas = $resposta['dados'];

    // o relatório só traz o nome da disciplina; o código (ADS101) vem da lista de disciplinas
    $codigos = [];
    $respostaDisciplinas = chamarApi('GET', '/disciplinas');
    if ($respostaDisciplinas['status'] === 200) {
        foreach ($respostaDisciplinas['dados'] as $disciplina) {
            $codigos[$disciplina['id']] = $disciplina['codigo'];
        }
    }

    // sem a lista de disciplinas, a tabela sai do mesmo jeito, só sem o código
    foreach ($linhas as $i => $linha) {
        $linhas[$i]['disciplinaCodigo'] = $codigos[$linha['disciplinaId']] ?? '';
    }
} else {
    $erro = $resposta['dados']['mensagem'];
}

$titulo = 'Avaliações por monitor';
$subtitulo = 'Média das notas de 1 a 5 das sessões concluídas.';
require __DIR__ . '/telas/relatorio.php';

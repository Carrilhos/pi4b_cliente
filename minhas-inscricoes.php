<?php
// minhas-inscricoes.php: GET /alunos/{alunoId}/inscricoes e DELETE /inscricoes/{id}
// LÓGICA da lista de inscrições do aluno logado; o HTML fica em telas/minhas-inscricoes.php
require_once __DIR__ . '/api.php';

exigirLogin();

// só quem é aluno tem inscrições (o MONITOR também é aluno; a coordenação e o ADMIN não são)
$usuario = usuarioLogado();
if ($usuario['alunoId'] === null) {
    guardarAviso('erro', 'Só alunos têm inscrições em sessões.');
    redirecionar('sessoes.php');
}
$alunoId = (int) $usuario['alunoId'];

// cancelar inscrição: o formulário manda POST e aqui vira DELETE na API
if ($_SERVER['REQUEST_METHOD'] === 'POST' && textoPost('acao') === 'cancelar') {
    $inscricaoId = idPost('inscricao');
    $resposta = chamarApi('DELETE', '/inscricoes/' . $inscricaoId);

    if ($resposta['status'] === 200) {
        guardarAviso('ok', 'Inscrição cancelada. A vaga voltou para a sessão.');
    } else {
        // 422 INSCRICAO_JA_CANCELADA, 422 SESSAO_NAO_ABERTA, 403, 404 ou API fora do ar: a API já manda a mensagem
        guardarAviso('erro', $resposta['dados']['mensagem']);
    }
    // Post/Redirect/Get: o F5 não cancela de novo
    redirecionar('minhas-inscricoes.php');
}

$erro = null;
$inscricoes = [];

$resposta = chamarApi('GET', '/alunos/' . $alunoId . '/inscricoes');
if ($resposta['status'] === 200) {
    $inscricoes = $resposta['dados'];
} else {
    $erro = $resposta['dados']['mensagem'];
}

// a sessão que vem junto da inscrição não traz o código da disciplina (ADS101), então busca a lista de disciplinas
// se essa chamada falhar, a tela só fica sem o código
$codigos = [];
$respostaDisciplinas = chamarApi('GET', '/disciplinas');
if ($respostaDisciplinas['status'] === 200) {
    foreach ($respostaDisciplinas['dados'] as $disciplina) {
        $codigos[$disciplina['id']] = $disciplina['codigo'];
    }
}

// as ações de cada linha já saem decididas daqui; a tela só mostra o que estiver true
foreach ($inscricoes as $i => $inscricao) {
    $ativa = $inscricao['status'] === 'ATIVA';
    $inscricoes[$i]['disciplinaCodigo'] = $codigos[$inscricao['sessao']['disciplinaId']] ?? '';
    // cancelar só com a sessão ABERTA e antes do fim (a API recusa depois disso)
    $inscricoes[$i]['podeCancelar'] = $ativa
        && $inscricao['sessao']['status'] === 'ABERTA'
        && !jaTerminou($inscricao['sessao']['fim']);
    // avaliar só depois que o monitor concluiu a sessão
    // a API não diz se já foi avaliada: se foi, o 409 JA_AVALIADA aparece na tela de avaliar
    $inscricoes[$i]['podeAvaliar'] = $ativa && $inscricao['sessao']['status'] === 'CONCLUIDA';
}

$titulo = 'Minhas inscrições';
require __DIR__ . '/telas/minhas-inscricoes.php';

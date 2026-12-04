<?php
// avaliar.php: POST /inscricoes/{id}/avaliacao
// LÓGICA da tela de avaliar uma sessão; o HTML fica em telas/avaliar.php
require_once __DIR__ . '/api.php';

exigirLogin();

// só quem é aluno avalia (o MONITOR também é aluno; a coordenação e o ADMIN não são)
$usuario = usuarioLogado();
if ($usuario['alunoId'] === null) {
    guardarAviso('erro', 'Só alunos podem avaliar sessões.');
    redirecionar('sessoes.php');
}
$alunoId = (int) $usuario['alunoId'];

// (int) para ninguém montar outro caminho da API pela URL
$inscricaoId = (int) ($_GET['inscricao'] ?? 0);

// a API não tem GET de uma inscrição só; procura na lista do aluno para mostrar qual sessão está sendo avaliada
$resposta = chamarApi('GET', '/alunos/' . $alunoId . '/inscricoes');
if ($resposta['status'] !== 200) {
    guardarAviso('erro', $resposta['dados']['mensagem']);
    redirecionar('minhas-inscricoes.php');
}

$sessao = null;
foreach ($resposta['dados'] as $inscricao) {
    if ($inscricao['id'] === $inscricaoId) {
        $sessao = $inscricao['sessao'];
    }
}
if ($sessao === null) {
    guardarAviso('erro', 'Inscrição não encontrada entre as suas inscrições.');
    redirecionar('minhas-inscricoes.php');
}

$nota = '';            // texto, para marcar de novo o radio escolhido
$comentario = '';
$erro = null;          // mensagem em cima do formulário
$errosCampos = [];     // problema de cada campo, vindo de um 400

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nota = $_POST['nota'] ?? '';
    $comentario = trim($_POST['comentario'] ?? '');

    // a API exige a nota como inteiro; sem nota escolhida vira 0 e a API responde 400 no campo nota
    $corpo = ['nota' => (int) $nota];
    // comentário é opcional: vazio não vai no corpo
    if ($comentario !== '') {
        $corpo['comentario'] = $comentario;
    }

    $resposta = chamarApi('POST', '/inscricoes/' . $inscricaoId . '/avaliacao', $corpo);

    if ($resposta['status'] === 201) {
        guardarAviso('ok', 'Avaliação registrada.');
        redirecionar('minhas-inscricoes.php');
    }

    // 400 (nota ou comentário), 409 JA_AVALIADA, 422 SESSAO_NAO_CONCLUIDA, 422 INSCRICAO_JA_CANCELADA, 403
    // ou API fora do ar (status 0): a API já manda a mensagem, e o formulário volta com o que foi digitado
    $erro = $resposta['dados']['mensagem'];
    $errosCampos = errosDosCampos($resposta);
}

$titulo = 'Avaliar sessão';
$voltar = ['href' => 'minhas-inscricoes.php', 'texto' => 'Minhas inscrições'];
require __DIR__ . '/telas/avaliar.php';

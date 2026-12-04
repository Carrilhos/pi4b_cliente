<?php
// sessao.php: GET /sessoes/{id}, GET /sessoes/{id}/inscricoes, DELETE /sessoes/{id} e PUT /sessoes/{id}/concluir
// LÓGICA do detalhe da sessão; o HTML fica em telas/sessao.php
require_once __DIR__ . '/api.php';

exigirLogin();
$usuario = usuarioLogado();

// (int) no id: assim ninguém monta um caminho estranho na API com ../
$id = (int) ($_GET['id'] ?? 0);
$enderecoSessao = 'sessao.php?id=' . $id;

// POST = "Sim, cancelar sessão" ou "Concluir sessão"; o formulário diz qual pelo campo acao
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $operacao = $_POST['acao'] ?? '';

    if ($operacao === 'cancelar') {
        // o formulário não manda DELETE; quem chama a API com DELETE é o PHP
        $resposta = chamarApi('DELETE', '/sessoes/' . $id);
        $mensagemOk = 'Sessão cancelada.';
    } elseif ($operacao === 'concluir') {
        // concluir não tem corpo
        $resposta = chamarApi('PUT', '/sessoes/' . $id . '/concluir', null);
        $mensagemOk = 'Sessão concluída. Os alunos inscritos já podem avaliar.';
    } else {
        redirecionar($enderecoSessao);
    }

    if ($resposta['status'] === 200) {
        guardarAviso('ok', $mensagemOk);
    } else {
        // 422 SESSAO_NAO_ABERTA, SESSAO_JA_TERMINOU, SESSAO_NAO_TERMINOU, 403...: a API já manda a mensagem
        guardarAviso('erro', $resposta['dados']['mensagem']);
    }
    redirecionar($enderecoSessao);
}

$voltar = ['href' => 'sessoes.php', 'texto' => 'Sessões'];

$resposta = chamarApi('GET', '/sessoes/' . $id);

// 404 (sessão não existe), 400 (id inválido) ou API fora do ar: só a mensagem e o link de volta
if ($resposta['status'] !== 200) {
    $erro = $resposta['dados']['mensagem'];
    $titulo = 'Detalhe da sessão';
    require __DIR__ . '/telas/sessao.php';
    exit;
}

$erro = null;
$sessao = $resposta['dados'];

// a sessão só traz o id da disciplina; o código vem do GET /disciplinas
$codigo = '';
$resposta = chamarApi('GET', '/disciplinas');
if ($resposta['status'] === 200) {
    foreach ($resposta['dados'] as $disciplina) {
        if ($disciplina['id'] === $sessao['disciplinaId']) {
            $codigo = $disciplina['codigo'];
        }
    }
}

// dono = o monitor da sessão, ou o ADMIN (que pode tudo)
$ehDono = ($usuario['papel'] === 'MONITOR' && $usuario['monitorId'] === $sessao['monitorId'])
    || $usuario['papel'] === 'ADMIN';
$ehCoordenacao = $usuario['papel'] === 'COORDENADOR';

$aberta = $sessao['status'] === 'ABERTA';
$terminou = jaTerminou($sessao['fim']);

// tabela de botões da seção 4.3 do PLANEJAMENTO
$podeEditar = $ehDono && $aberta && !$terminou;
$podeCancelar = ($ehDono || $ehCoordenacao) && $aberta && !$terminou;
$podeConcluir = ($ehDono || $ehCoordenacao) && $aberta && $terminou;

// ABERTA mas o horário já passou: a ficha avisa que falta concluir
$abertaJaTerminou = $aberta && $terminou;

// o primeiro clique em "Cancelar sessão" só abre a caixa de confirmação
$confirmarCancelamento = $podeCancelar && isset($_GET['confirmar']);

// inscritos: a API só mostra para o monitor da sessão e para a coordenação
$verInscritos = $ehDono || $ehCoordenacao;
$inscritos = [];
$inscritosAtivos = 0;
$erroInscritos = null;
if ($verInscritos) {
    $resposta = chamarApi('GET', '/sessoes/' . $id . '/inscricoes');
    if ($resposta['status'] === 200) {
        $inscritos = $resposta['dados'];
        foreach ($inscritos as $inscrito) {
            if ($inscrito['status'] === 'ATIVA') {
                $inscritosAtivos++;
            }
        }
    } else {
        $erroInscritos = $resposta['dados']['mensagem'];
    }
}

// título = disciplina; subtítulo = "ADS101 · Sessão nº 12"
$titulo = $sessao['disciplinaNome'];
$subtitulo = 'Sessão nº ' . $sessao['id'];
if ($codigo !== '') {
    $subtitulo = $codigo . ' · ' . $subtitulo;
}

require __DIR__ . '/telas/sessao.php';

<?php
// sessao.php: GET /sessoes/{id}, GET /sessoes/{id}/inscricoes, DELETE /sessoes/{id} e PUT /sessoes/{id}/concluir,
// e para o aluno: GET /alunos/{alunoId}/inscricoes, POST /sessoes/{id}/inscricoes e DELETE /inscricoes/{id}
// LÓGICA do detalhe da sessão; o HTML fica em telas/sessao.php
require_once __DIR__ . '/api.php';

exigirLogin();
$usuario = usuarioLogado();

// id só com dígitos (idGet): assim ninguém monta um caminho estranho na API com ../
$id = idGet('id');
$enderecoSessao = 'sessao.php?id=' . $id;

// POST = "Sim, cancelar sessão", "Concluir sessão", "Inscrever-se" ou "Cancelar inscrição"; o campo acao diz qual
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $operacao = textoPost('acao');
    $statusOk = 200;

    if ($operacao === 'cancelar') {
        // o formulário não manda DELETE; quem chama a API com DELETE é o PHP
        $resposta = chamarApi('DELETE', '/sessoes/' . $id);
        $mensagemOk = 'Sessão cancelada.';
    } elseif ($operacao === 'concluir') {
        // concluir não tem corpo
        $resposta = chamarApi('PUT', '/sessoes/' . $id . '/concluir', null);
        $mensagemOk = 'Sessão concluída. Os alunos inscritos já podem avaliar.';
    } elseif ($operacao === 'inscrever') {
        // sem corpo (null): a API inscreve o aluno do token
        $resposta = chamarApi('POST', '/sessoes/' . $id . '/inscricoes', null);
        $statusOk = 201;
        $mensagemOk = 'Inscrição feita. A sessão já aparece em Minhas inscrições.';
    } elseif ($operacao === 'cancelar-inscricao') {
        // "cancelar" sozinho já é cancelar a sessão; aqui o POST vira DELETE da inscrição
        $inscricaoId = idPost('inscricao');
        $resposta = chamarApi('DELETE', '/inscricoes/' . $inscricaoId);
        $mensagemOk = 'Inscrição cancelada. A vaga voltou para a sessão.';
    } else {
        redirecionar($enderecoSessao);
    }

    if ($resposta['status'] === $statusOk) {
        guardarAviso('ok', $mensagemOk);
    } else {
        // 422 SESSAO_NAO_ABERTA, SESSAO_JA_TERMINOU, SESSAO_NAO_TERMINOU, 409 JA_INSCRITO, 403...: a API já manda a mensagem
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

// inscrição do aluno logado: mesmas regras da lista (sessoes.php)
// ADMIN e coordenação não têm alunoId; o MONITOR também é aluno
$ehAluno = $usuario['alunoId'] !== null;
$inscricaoId = null;   // id da inscrição ATIVA do aluno nesta sessão, ou null
if ($ehAluno) {
    $resposta = chamarApi('GET', '/alunos/' . (int) $usuario['alunoId'] . '/inscricoes');
    if ($resposta['status'] === 200) {
        foreach ($resposta['dados'] as $inscricao) {
            if ($inscricao['sessaoId'] === $sessao['id'] && $inscricao['status'] === 'ATIVA') {
                $inscricaoId = $inscricao['id'];
            }
        }
    }
    // se falhar, aparece o "Inscrever-se"; repetir a inscrição recebe o 409 JA_INSCRITO da API
}
$alunoInscrito = $inscricaoId !== null;
$podeInscrever = $ehAluno
    && !$alunoInscrito
    && $aberta
    && !$terminou
    && $sessao['vagasDisponiveis'] > 0
    && $sessao['monitorId'] !== $usuario['monitorId'];   // o monitor não se inscreve na própria sessão
// cancelar só com a sessão ABERTA e antes do fim; senão a tela mostra "Inscrito"
$podeCancelarInscricao = $alunoInscrito && $aberta && !$terminou;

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

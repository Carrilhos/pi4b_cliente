<?php
// alunos.php: GET /alunos + POST /alunos/{id}/monitor (tornar monitor) + DELETE /alunos/{id}/monitor (voltar a ser aluno)
// LÓGICA da lista de alunos; o HTML fica em telas/alunos.php
require_once __DIR__ . '/api.php';

exigirPapel('COORDENADOR');

$erro = null;   // mensagem da API em cima da lista

// POST = "Tornar monitor" ou "Sim, voltar a ser aluno"; o formulário diz qual pelo campo acao
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $operacao = textoPost('acao');
    // id só com dígitos (idPost): assim ninguém monta um caminho estranho na API com ../
    $alunoId = idPost('aluno');

    if ($operacao === 'tornar-monitor') {
        // sem corpo: o monitor nasce ativo e sem disciplinas
        $resposta = chamarApi('POST', '/alunos/' . $alunoId . '/monitor', null);
        if ($resposta['status'] === 201) {
            guardarAviso('ok', $resposta['dados']['nome'] . ' agora é monitor. Ainda não atende nenhuma disciplina.');
        } else {
            // 409 ALUNO_JA_E_MONITOR, 404, 403, 400 ou API fora do ar: a API já manda a mensagem
            guardarAviso('erro', $resposta['dados']['mensagem']);
        }
    } elseif ($operacao === 'voltar-a-ser-aluno') {
        // o formulário não manda DELETE; quem chama a API com DELETE é o PHP
        $resposta = chamarApi('DELETE', '/alunos/' . $alunoId . '/monitor');
        if ($resposta['status'] === 200) {
            guardarAviso('ok', $resposta['dados']['nome'] . ' voltou a ser só aluno.');
        } else {
            // 422 MONITOR_TEM_SESSOES, 404 ALUNO_NAO_E_MONITOR...: a API explica o motivo
            guardarAviso('erro', $resposta['dados']['mensagem']);
        }
    }
    redirecionar('alunos.php');
}

$alunos = [];
$resposta = chamarApi('GET', '/alunos');
if ($resposta['status'] === 200) {
    $alunos = $resposta['dados'];
} else {
    $erro = $resposta['dados']['mensagem'];
}

// o primeiro clique em "Voltar a ser aluno" só abre a caixa de confirmação (alunos.php?confirmar=id)
$confirmar = null;
$idConfirmar = idGet('confirmar');
foreach ($alunos as $aluno) {
    if ($aluno['id'] === $idConfirmar && $aluno['monitorId'] !== null) {
        $confirmar = $aluno;
    }
}

$titulo = 'Alunos';
$subtitulo = 'Cadastre alunos e escolha quem é monitor.';
$acao = ['href' => 'novo-aluno.php', 'texto' => 'Novo aluno'];
require __DIR__ . '/telas/alunos.php';

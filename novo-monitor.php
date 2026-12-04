<?php
// novo-monitor.php: GET /alunos + GET /disciplinas + POST /monitores
// LÓGICA do cadastro de monitor; o HTML fica em telas/novo-monitor.php
require_once __DIR__ . '/api.php';

exigirPapel('COORDENADOR');

$alunoId = 0;            // aluno escolhido (0 = nenhum), para o formulário voltar preenchido
$disciplinaIds = [];     // disciplinas marcadas
$erro = null;            // mensagem em cima do formulário
$errosCampos = [];       // problema de cada campo, vindo de um 400

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // o formulário entrega texto ("3"); a API exige inteiros
    $alunoId = (int) ($_POST['alunoId'] ?? 0);
    if (isset($_POST['disciplinaIds']) && is_array($_POST['disciplinaIds'])) {
        foreach ($_POST['disciplinaIds'] as $id) {
            $disciplinaIds[] = (int) $id;
        }
    }

    // quem confere se o aluno foi escolhido e se há disciplina marcada é a API (responde 400 com os campos)
    $resposta = chamarApi('POST', '/monitores', ['alunoId' => $alunoId, 'disciplinaIds' => $disciplinaIds]);

    if ($resposta['status'] === 201) {
        guardarAviso('ok', 'Monitor cadastrado: ' . $resposta['dados']['nome'] . '.');
        redirecionar('monitores.php');
    }

    // 409 ALUNO_JA_E_MONITOR, 404 ALUNO_NAO_ENCONTRADO ou DISCIPLINA_NAO_ENCONTRADA, 400 ou API fora do ar
    $erro = $resposta['dados']['mensagem'];
    $errosCampos = errosDosCampos($resposta);
}

// listas para o select de aluno e os checkboxes de disciplinas
$alunos = [];
$respostaAlunos = chamarApi('GET', '/alunos');
if ($respostaAlunos['status'] === 200) {
    $alunos = $respostaAlunos['dados'];
} elseif (!$erro) {
    $erro = $respostaAlunos['dados']['mensagem'];
}

$disciplinas = [];
$respostaDisciplinas = chamarApi('GET', '/disciplinas');
if ($respostaDisciplinas['status'] === 200) {
    $disciplinas = $respostaDisciplinas['dados'];
} elseif (!$erro) {
    $erro = $respostaDisciplinas['dados']['mensagem'];
}

$titulo = 'Novo monitor';
$subtitulo = 'Escolha um aluno e as disciplinas que ele vai atender.';
$voltar = ['href' => 'monitores.php', 'texto' => 'Monitores'];
require __DIR__ . '/telas/novo-monitor.php';

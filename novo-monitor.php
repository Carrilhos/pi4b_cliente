<?php
// novo-monitor.php: GET /monitores?semDisciplinas=true ou GET /monitores/{id} + GET /disciplinas
// + PUT /monitores/{id}/disciplinas
// LÓGICA de vincular disciplinas a um monitor que já existe; o HTML fica em telas/novo-monitor.php
// (o monitor é criado antes, em novo-aluno.php ou no "Tornar monitor" de alunos.php, e nasce sem disciplinas)
// dois modos na mesma tela:
//   novo-monitor.php             cadastro: select só com os monitores sem disciplinas
//   novo-monitor.php?monitor=ID  edição: o monitor fixo e as disciplinas dele já marcadas ("Editar" em monitores.php)
require_once __DIR__ . '/api.php';

exigirPapel('COORDENADOR');

$editando = isset($_GET['monitor']);
$monitorId = 0;          // monitor escolhido (0 = nenhum), para o formulário voltar preenchido
$monitor = null;         // na edição: o monitor da API (null se não foi encontrado)
$disciplinaIds = [];     // disciplinas marcadas
$erro = null;            // mensagem em cima do formulário (ou no lugar dele, se o monitor não existe)
$errosCampos = [];       // problema de cada campo, vindo de um 400

if ($editando) {
    // idGet (só dígitos) impede que alguém mande "../" no caminho da API
    $monitorId = idGet('monitor');
    // lido de novo também no POST: dele vêm o nome e, na primeira vez, as disciplinas marcadas
    $resposta = chamarApi('GET', '/monitores/' . $monitorId);
    if ($resposta['status'] === 200) {
        $monitor = $resposta['dados'];
        $disciplinaIds = $monitor['disciplinas'];
    } else {
        // 404 MONITOR_NAO_ENCONTRADO, 400 (id inválido) ou API fora do ar: a tela mostra a mensagem e o link de volta
        $erro = $resposta['dados']['mensagem'];
    }
}

// na edição, só envia se o monitor foi encontrado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (!$editando || $monitor)) {
    // o formulário entrega texto ("3"); a API exige inteiros
    // na edição o monitor vem do endereço, não do formulário
    if (!$editando) {
        $monitorId = idPost('monitorId');
    }
    // depois de um erro, os checkboxes voltam com o que a pessoa marcou
    $disciplinaIds = [];
    foreach (listaPost('disciplinaIds') as $id) {
        $disciplinaIds[] = (int) $id;
    }

    // quem confere se o monitor foi escolhido é a API: sem escolha vai /monitores/0/disciplinas,
    // e o 400 volta no campo id (o id do caminho), que aqui é o select de monitor
    // nenhuma disciplina marcada vale: o monitor fica sem disciplinas
    $resposta = chamarApi('PUT', '/monitores/' . $monitorId . '/disciplinas', ['disciplinaIds' => $disciplinaIds]);

    if ($resposta['status'] === 200) {
        $nome = $resposta['dados']['nome'];
        if (!$resposta['dados']['disciplinas']) {
            guardarAviso('ok', 'Monitor sem disciplinas: ' . $nome . '.');
        } elseif ($editando) {
            guardarAviso('ok', 'Disciplinas salvas: ' . $nome . '.');
        } else {
            guardarAviso('ok', 'Disciplinas vinculadas: ' . $nome . '.');
        }
        redirecionar('monitores.php');
    }

    // 422 DISCIPLINA_COM_SESSAO_ABERTA (a mensagem diz quais), 404 MONITOR_NAO_ENCONTRADO
    // ou DISCIPLINA_NAO_ENCONTRADA, 400 ou API fora do ar
    $erro = $resposta['dados']['mensagem'];
    $errosCampos = errosDosCampos($resposta);
    // o select só tem ids válidos: 400 no id quer dizer que nenhum monitor foi escolhido
    if (isset($errosCampos['id'])) {
        $errosCampos['monitorId'] = 'Escolha o monitor.';
        unset($errosCampos['id']);
    }
}

// cadastro: o select mostra só os monitores que ainda não têm disciplinas
// (para mudar as de quem já tem, o caminho é o "Editar" da lista de monitores)
// $semMonitores: a API respondeu e não há nenhum; a tela troca o formulário pelo aviso
$monitores = [];
$semMonitores = false;
if (!$editando) {
    $respostaMonitores = chamarApi('GET', '/monitores?semDisciplinas=true');
    if ($respostaMonitores['status'] === 200) {
        $monitores = $respostaMonitores['dados'];
        $semMonitores = !$monitores;
    } elseif (!$erro) {
        $erro = $respostaMonitores['dados']['mensagem'];
    }
}

// checkboxes de disciplinas (na edição, só se o monitor foi encontrado)
$disciplinas = [];
if (!$editando || $monitor) {
    $respostaDisciplinas = chamarApi('GET', '/disciplinas');
    if ($respostaDisciplinas['status'] === 200) {
        $disciplinas = $respostaDisciplinas['dados'];
    } elseif (!$erro) {
        $erro = $respostaDisciplinas['dados']['mensagem'];
    }
}

if ($editando) {
    $titulo = 'Editar disciplinas';
    $subtitulo = 'Marque ou desmarque as disciplinas que o monitor atende.';
} else {
    $titulo = 'Vincular disciplinas';
    $subtitulo = 'Escolha um monitor sem disciplinas e as disciplinas que ele vai atender.';
}
$voltar = ['href' => 'monitores.php', 'texto' => 'Monitores'];
require __DIR__ . '/telas/novo-monitor.php';

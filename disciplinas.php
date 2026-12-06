<?php
// disciplinas.php: GET /disciplinas + DELETE /disciplinas/{id} (excluir, depois de confirmar)
// LÓGICA da lista de disciplinas; o HTML fica em telas/disciplinas.php
require_once __DIR__ . '/api.php';

exigirPapel('COORDENADOR');

$erro = null;   // mensagem da API em cima da lista

// POST = "Sim, excluir disciplina" da caixa de confirmação
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // id só com dígitos (idPost): assim ninguém monta um caminho estranho na API com ../
    $disciplinaId = idPost('disciplina');

    if (textoPost('acao') === 'excluir') {
        // o formulário não manda DELETE; quem chama a API com DELETE é o PHP
        $resposta = chamarApi('DELETE', '/disciplinas/' . $disciplinaId);
        if ($resposta['status'] === 200) {
            guardarAviso('ok', 'Disciplina excluída: ' . $resposta['dados']['codigo'] . ' · ' . $resposta['dados']['nome'] . '.');
        } else {
            // 422 DISCIPLINA_EM_USO (monitores ou sessões), 404, 403 ou API fora do ar: a API explica o motivo
            guardarAviso('erro', $resposta['dados']['mensagem']);
        }
    }
    redirecionar('disciplinas.php');
}

$disciplinas = [];
$resposta = chamarApi('GET', '/disciplinas');
if ($resposta['status'] === 200) {
    $disciplinas = $resposta['dados'];
} else {
    $erro = $resposta['dados']['mensagem'];
}

// o primeiro clique em "Excluir" só abre a caixa de confirmação (disciplinas.php?confirmar=id)
$confirmar = null;
$idConfirmar = idGet('confirmar');
foreach ($disciplinas as $disciplina) {
    if ($disciplina['id'] === $idConfirmar) {
        $confirmar = $disciplina;
    }
}

$titulo = 'Disciplinas';
$subtitulo = 'As disciplinas que os monitores podem atender.';
$acao = ['href' => 'nova-disciplina.php', 'texto' => 'Nova disciplina'];
require __DIR__ . '/telas/disciplinas.php';

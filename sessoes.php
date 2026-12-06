<?php
// sessoes.php: GET /disciplinas, GET /sessoes, GET /alunos/{alunoId}/inscricoes,
// POST /sessoes/{id}/inscricoes e DELETE /inscricoes/{id}
// LÓGICA da lista de sessões; o HTML fica em telas/sessoes.php
require_once __DIR__ . '/api.php';

exigirLogin();
$usuario = usuarioLogado();

// filtros vindos da URL (formulário GET); o id da disciplina vira número
$filtros = [
    'disciplina' => idGet('disciplina'),
    'status'     => textoGet('status'),
    'data'       => textoGet('data'),
];

// filtro vazio não vai para a API (disciplina= vazio dá 400); array_filter tira o 0 e o ''
$query = http_build_query(array_filter($filtros));

// endereço desta lista com os filtros atuais: o POST de inscrição volta para cá sem perder os filtros
$enderecoLista = 'sessoes.php';
if ($query !== '') {
    $enderecoLista = 'sessoes.php?' . $query;
}

// POST = clicou em "Inscrever-se" ou "Cancelar inscrição" numa linha; o campo acao diz qual
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acaoPedida = textoPost('acao');

    if ($acaoPedida === 'inscrever') {
        $idSessao = idPost('sessao');

        // sem corpo (null): a API inscreve o aluno do token; um [] viraria a lista JSON []
        $resposta = chamarApi('POST', '/sessoes/' . $idSessao . '/inscricoes', null);

        if ($resposta['status'] === 201) {
            guardarAviso('ok', 'Inscrição feita. A sessão já aparece em Minhas inscrições.');
        } else {
            // 409 JA_INSCRITO, 409 SEM_VAGAS, 422 SESSAO_NAO_ABERTA... a API já manda a mensagem
            guardarAviso('erro', $resposta['dados']['mensagem']);
        }
    } elseif ($acaoPedida === 'cancelar') {
        // o POST vira DELETE na API, igual a Minhas inscrições
        $inscricaoId = idPost('inscricao');
        $resposta = chamarApi('DELETE', '/inscricoes/' . $inscricaoId);

        if ($resposta['status'] === 200) {
            guardarAviso('ok', 'Inscrição cancelada. A vaga voltou para a sessão.');
        } else {
            // 422 INSCRICAO_JA_CANCELADA, 422 SESSAO_NAO_ABERTA, 403, 404... a API já manda a mensagem
            guardarAviso('erro', $resposta['dados']['mensagem']);
        }
    }
    // acao desconhecida não chama a API; em todo caso volta para a lista (o F5 não repete o pedido)
    redirecionar($enderecoLista);
}

// disciplinas para o select do filtro e para achar o código de cada sessão
$disciplinas = [];
$codigos = [];   // id da disciplina => código (ex.: 1 => 'ADS101')
$resposta = chamarApi('GET', '/disciplinas');
if ($resposta['status'] === 200) {
    $disciplinas = $resposta['dados'];
    foreach ($disciplinas as $disciplina) {
        $codigos[$disciplina['id']] = $disciplina['codigo'];
    }
}

// opções do select de status (o valor vai para a API, o texto sai do nomeStatus na tela)
$listaStatus = ['ABERTA', 'CONCLUIDA', 'CANCELADA'];

// a lista de sessões com os filtros
$sessoes = [];
$erro = null;
$resposta = chamarApi('GET', '/sessoes' . ($query !== '' ? '?' . $query : ''));
if ($resposta['status'] === 200) {
    $sessoes = $resposta['dados'];
} else {
    // API fora do ar (status 0) ou filtro inválido (400): mostra a mensagem no lugar da tabela
    $erro = $resposta['dados']['mensagem'];
}

// só quem é aluno se inscreve (ADMIN e coordenação não têm alunoId); para eles nem aparece a coluna
$ehAluno = $usuario['alunoId'] !== null;

// sessões em que o aluno já está inscrito: id da sessão => id da inscrição ATIVA
// uma chamada só para a lista toda; a API garante no máximo uma ATIVA por sessão e aluno
$inscricoesAtivas = [];
if ($ehAluno && $sessoes) {
    $resposta = chamarApi('GET', '/alunos/' . (int) $usuario['alunoId'] . '/inscricoes');
    if ($resposta['status'] === 200) {
        foreach ($resposta['dados'] as $inscricao) {
            if ($inscricao['status'] === 'ATIVA') {
                $inscricoesAtivas[$inscricao['sessaoId']] = $inscricao['id'];
            }
        }
    }
    // se falhar, a lista sai sem essa marca; um "Inscrever-se" repetido recebe o 409 JA_INSCRITO da API
}

foreach ($sessoes as $i => $sessao) {
    // a sessão só traz o id da disciplina; o código vem do mapa montado acima
    $sessoes[$i]['disciplinaCodigo'] = $codigos[$sessao['disciplinaId']] ?? '';

    // id da inscrição ATIVA do aluno nesta sessão, ou null
    $inscricaoId = $inscricoesAtivas[$sessao['id']] ?? null;
    $sessoes[$i]['inscricaoId'] = $inscricaoId;
    $sessoes[$i]['inscrito'] = $inscricaoId !== null;

    // mesmas regras da API, para não mostrar um botão que só daria erro
    $sessoes[$i]['podeInscrever'] = $ehAluno
        && $inscricaoId === null                             // já inscrito: aparece o Cancelar no lugar
        && $sessao['status'] === 'ABERTA'
        && !jaTerminou($sessao['fim'])
        && $sessao['vagasDisponiveis'] > 0
        && $sessao['monitorId'] !== $usuario['monitorId'];   // o monitor não se inscreve na própria sessão

    // cancelar só com a sessão ABERTA e antes do fim (a API recusa depois disso); senão a tela mostra "Inscrito"
    $sessoes[$i]['podeCancelar'] = $inscricaoId !== null
        && $sessao['status'] === 'ABERTA'
        && !jaTerminou($sessao['fim']);
}

// a mensagem da lista vazia muda se a pessoa filtrou ou não
$temFiltro = $query !== '';

// botão principal só para quem cria sessões (MONITOR; o ADMIN passa)
$acao = null;
if (temPapel('MONITOR')) {
    $acao = ['href' => 'nova-sessao.php', 'texto' => 'Nova sessão'];
}

$titulo = 'Sessões de monitoria';
require __DIR__ . '/telas/sessoes.php';

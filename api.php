<?php
// api.php: tudo que a lógica das páginas precisa para conversar com a API
// toda página começa com: require_once __DIR__ . '/api.php';
// aqui não tem HTML: o que aparece na tela fica na pasta telas/

require_once __DIR__ . '/config.php';

// a sessão do PHP guarda o token e o usuário do login, e os avisos entre um redirect e outro
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---------------------------------------------------------------------------
// chamada à API
// ---------------------------------------------------------------------------

// chama a API e devolve ['status' => código HTTP, 'dados' => JSON já convertido em array]
// exemplos:
//   chamarApi('GET', '/sessoes?' . http_build_query(['status' => 'ABERTA']))
//   chamarApi('POST', '/sessoes', ['disciplinaId' => 1, 'vagas' => 10, ...])
// quando a API não responde, o status é 0 e 'dados' vem no mesmo formato de erro da API
// ({ erro, mensagem }), assim a página mostra a mensagem do mesmo jeito em qualquer caso
function chamarApi($metodo, $caminho, $corpo = null)
{
    // no Windows a extensão curl vem desligada no php.ini; melhor avisar do que dar erro fatal
    if (!function_exists('curl_init')) {
        return erroLocal('A extensão curl do PHP não está ativada. No php.ini, tire o ; da linha extension=curl.');
    }

    $cabecalhos = ['Accept: application/json'];

    // se o usuário já fez login, manda o token junto
    if (!empty($_SESSION['token'])) {
        $cabecalhos[] = 'Authorization: Bearer ' . $_SESSION['token'];
    }

    $curl = curl_init(API_URL . $caminho);
    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $metodo);    // GET, POST, PUT ou DELETE
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);      // devolve a resposta em vez de imprimir
    curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, API_TEMPO_CONEXAO);
    curl_setopt($curl, CURLOPT_TIMEOUT, API_TEMPO_TOTAL);

    // POST e PUT mandam o corpo em JSON
    // JSON_UNESCAPED_UNICODE mantém os acentos como estão (ex.: "Sala 204, Bloco C")
    if ($corpo !== null) {
        $cabecalhos[] = 'Content-Type: application/json';
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($corpo, JSON_UNESCAPED_UNICODE));
    }

    curl_setopt($curl, CURLOPT_HTTPHEADER, $cabecalhos);

    $resposta = curl_exec($curl);

    // false = não chegou resposta nenhuma (API desligada, endereço errado, tempo esgotado)
    // (desde o PHP 8 o curl é fechado sozinho no fim da função, não precisa de curl_close)
    if ($resposta === false) {
        return erroLocal('Não foi possível conectar à API de monitorias. Verifique se ela está rodando em ' . API_URL . '.');
    }

    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $dados = json_decode($resposta, true);

    // a API sempre responde JSON; se veio outra coisa num erro, monta uma mensagem genérica
    if ($dados === null && $status >= 400) {
        $dados = ['erro' => 'RESPOSTA_INVALIDA', 'mensagem' => 'A API respondeu com erro ' . $status . '.'];
    }

    // 401 com alguém logado = o token venceu (vale 8 h); limpa o login e manda entrar de novo
    if ($status === 401 && !empty($_SESSION['token'])) {
        unset($_SESSION['token'], $_SESSION['usuario']);
        guardarAviso('neutro', 'Sua sessão expirou. Entre de novo para continuar.');
        redirecionar('login.php');
    }

    return ['status' => $status, 'dados' => $dados];
}

// erro que aconteceu aqui no cliente, antes de ter resposta da API (por isso status 0)
function erroLocal($mensagem)
{
    return [
        'status' => 0,
        'dados' => ['erro' => 'API_FORA_DO_AR', 'mensagem' => $mensagem],
    ];
}

// os problemas de cada campo de um erro 400, no formato ['vagas' => 'deve ser maior que 0', ...]
// a tela mostra cada um embaixo do seu campo
function errosDosCampos($resposta)
{
    $erros = [];
    if ($resposta['status'] === 400 && !empty($resposta['dados']['detalhes'])) {
        foreach ($resposta['dados']['detalhes'] as $detalhe) {
            $erros[$detalhe['campo']] = $detalhe['problema'];
        }
    }
    return $erros;
}

// ---------------------------------------------------------------------------
// login e papéis
// ---------------------------------------------------------------------------

// o usuário que fez login (id, nome, papel, alunoId, monitorId) ou null
function usuarioLogado()
{
    return $_SESSION['usuario'] ?? null;
}

// sem login, vai para a tela de login; chamada no topo de toda página, menos o login
function exigirLogin()
{
    if (empty($_SESSION['token'])) {
        redirecionar('login.php');
    }
}

// mesma regra da API: ADMIN sempre passa e MONITOR passa onde ALUNO passa
// uso: temPapel('MONITOR', 'COORDENADOR')
function temPapel(...$papeis)
{
    $usuario = usuarioLogado();
    if (!$usuario) {
        return false;
    }

    $papel = $usuario['papel'];
    if ($papel === 'ADMIN' || in_array($papel, $papeis)) {
        return true;
    }
    if ($papel === 'MONITOR' && in_array('ALUNO', $papeis)) {
        return true;
    }
    return false;
}

// quem não tem o papel recebe um aviso e volta para a lista de sessões
function exigirPapel(...$papeis)
{
    exigirLogin();
    if (!temPapel(...$papeis)) {
        guardarAviso('erro', 'Seu usuário não tem permissão para abrir essa página.');
        redirecionar('sessoes.php');
    }
}

// os itens do menu que o usuário logado pode ver (seção 5 do PLANEJAMENTO.md)
function montarMenu()
{
    $usuario = usuarioLogado();
    if (!$usuario) {
        return [];
    }

    $menu = [];
    $menu[] = ['arquivo' => 'sessoes.php', 'texto' => 'Sessões'];
    if (temPapel('MONITOR')) {
        $menu[] = ['arquivo' => 'nova-sessao.php', 'texto' => 'Nova sessão'];
    }
    // só quem é aluno tem inscrições (o ADMIN e a coordenação não são alunos)
    if ($usuario['alunoId'] !== null) {
        $menu[] = ['arquivo' => 'minhas-inscricoes.php', 'texto' => 'Minhas inscrições'];
    }
    if (temPapel('COORDENADOR')) {
        $menu[] = ['arquivo' => 'monitores.php', 'texto' => 'Monitores'];
        $menu[] = ['arquivo' => 'relatorio.php', 'texto' => 'Relatório'];
    }
    return $menu;
}

// ---------------------------------------------------------------------------
// avisos e redirect (Post/Redirect/Get)
// ---------------------------------------------------------------------------

// guarda uma mensagem que aparece na próxima página aberta
// tipo: 'ok' (deu certo), 'erro' ou 'neutro'
function guardarAviso($tipo, $texto)
{
    $_SESSION['avisos'][] = ['tipo' => $tipo, 'texto' => $texto];
}

// devolve os avisos guardados e apaga, para não aparecerem de novo no F5
function pegarAvisos()
{
    $avisos = $_SESSION['avisos'] ?? [];
    unset($_SESSION['avisos']);
    return $avisos;
}

// manda o navegador para outra página e para o script aqui
function redirecionar($endereco)
{
    header('Location: ' . $endereco);
    exit;
}

// ---------------------------------------------------------------------------
// datas
// ---------------------------------------------------------------------------

// formulário (datetime-local) para a API: "2026-12-10T14:00" vira "2026-12-10T14:00:00"
function paraApi($valor)
{
    if (strlen($valor) === 16) {
        return $valor . ':00';
    }
    return $valor;
}

// API para o formulário: "2026-12-10T14:00:00" vira "2026-12-10T14:00" (o datetime-local não aceita segundos)
function paraFormulario($valor)
{
    return substr($valor, 0, 16);
}

// true se o horário de fim já passou (a hora de Pelotas vem do config.php)
function jaTerminou($fim)
{
    return strtotime($fim) <= time();
}

// ---------------------------------------------------------------------------
// texto seguro no HTML
// ---------------------------------------------------------------------------

// escapa o texto antes de colocar no HTML
// todo dado que vem da API passa por aqui, para um nome como <script> aparecer como texto
function e($texto)
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

<?php
// cabecalho.php: início do HTML, o menu, o título e os avisos, igual em todas as páginas
// a tela (pasta telas/) inclui este arquivo depois que a lógica definiu as variáveis:
//   $titulo    = 'Sessões de monitoria';                                    (obrigatório)
//   $subtitulo = 'Texto curto embaixo do título.';                         (opcional)
//   $voltar    = ['href' => 'sessoes.php', 'texto' => 'Sessões'];          (opcional, link acima do título)
//   $acao      = ['href' => 'nova-sessao.php', 'texto' => 'Nova sessão'];  (opcional, o botão principal da tela)
//   $semTitulo = true;                                                     (opcional, a tela desenha o próprio título, ex.: login)
require_once __DIR__ . '/formatar.php';

$menu = montarMenu();
$usuario = usuarioLogado();
$avisos = pegarAvisos();

// nome do arquivo aberto agora, para marcar o item do menu
$paginaAtual = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?> | <?= e(NOME_SISTEMA) ?></title>
    <!-- IBM Plex Sans; sem internet, o estilo.css cai para a fonte do sistema -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600&display=swap">
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>
<header class="topo">
    <div class="topo__conteudo">
        <a class="marca" href="index.php"><?= e(NOME_SISTEMA) ?></a>
        <?php if ($menu): ?>
            <nav aria-label="Menu principal">
                <?php foreach ($menu as $item): ?>
                    <a href="<?= e($item['arquivo']) ?>"<?= $item['arquivo'] === $paginaAtual ? ' aria-current="page"' : '' ?>><?= e($item['texto']) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <?php if ($usuario): ?>
            <div class="usuario">
                <p><strong><?= e($usuario['nome']) ?></strong><?php if (nomePapel($usuario['papel']) !== $usuario['nome']): ?> <span>(<?= e(nomePapel($usuario['papel'])) ?>)</span><?php endif; ?></p>
                <a href="sair.php">Sair</a>
            </div>
        <?php endif; ?>
    </div>
</header>
<main id="conteudo">
    <?php if (empty($semTitulo)): ?>
        <?php if (!empty($voltar)): ?>
            <a class="voltar" href="<?= e($voltar['href']) ?>">← <?= e($voltar['texto']) ?></a>
        <?php endif; ?>
        <div class="titulo-pagina">
            <div>
                <h1><?= e($titulo) ?></h1>
                <?php if (!empty($subtitulo)): ?>
                    <p><?= e($subtitulo) ?></p>
                <?php endif; ?>
            </div>
            <?php if (!empty($acao)): ?>
                <a class="btn btn-primario" href="<?= e($acao['href']) ?>"><?= e($acao['texto']) ?></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php foreach ($avisos as $aviso): ?>
        <div class="aviso <?= e($aviso['tipo']) ?>" role="<?= $aviso['tipo'] === 'erro' ? 'alert' : 'status' ?>"><?= e($aviso['texto']) ?></div>
    <?php endforeach; ?>

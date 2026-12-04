<?php
// telas/relatorio.php: só o HTML do relatório de avaliações
// recebe da lógica (relatorio.php):
//   $titulo, $subtitulo
//   $linhas: monitorNome, disciplinaNome, disciplinaCodigo, media, quantidade
//   $erro: mensagem da API ou null
require __DIR__ . '/../layout/cabecalho.php';
?>
<?php if ($erro): ?>
    <div class="aviso erro" role="alert"><?= e($erro) ?></div>
<?php elseif (!$linhas): ?>
    <div class="vazio">
        <p>Ainda não há avaliações.</p>
    </div>
<?php else: ?>
    <table>
        <thead><tr><th scope="col">Monitor</th><th scope="col">Disciplina</th><th scope="col" class="numero">Média</th><th scope="col" class="numero">Avaliações</th></tr></thead>
        <tbody>
            <?php foreach ($linhas as $linha): ?>
                <tr>
                    <td data-rotulo="Monitor"><?= e($linha['monitorNome']) ?></td>
                    <td data-rotulo="Disciplina"><?= e($linha['disciplinaNome']) ?><?php if ($linha['disciplinaCodigo'] !== ''): ?><span class="sub"><?= e($linha['disciplinaCodigo']) ?></span><?php endif; ?></td>
                    <td data-rotulo="Média" class="numero"><?= e(decimal($linha['media'])) ?></td>
                    <td data-rotulo="Avaliações" class="numero"><?= (int) $linha['quantidade'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

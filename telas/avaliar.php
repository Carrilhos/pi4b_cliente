<?php
// telas/avaliar.php: só o HTML do formulário de avaliação
// recebe da lógica (avaliar.php): $inscricaoId, $sessao (a sessão da inscrição, como vem da API),
//   $nota (texto, '' se nenhuma), $comentario, $erro, $errosCampos
require_once __DIR__ . '/../layout/formatar.php';

// "Banco de Dados com Ana Souza · qua, 02/12, 14:00–15:30"
$subtitulo = $sessao['disciplinaNome'] . ' com ' . $sessao['monitorNome'] . ' · '
    . dataCurta($sessao['inicio']) . ', ' . horario($sessao['inicio'], $sessao['fim']);
require __DIR__ . '/../layout/cabecalho.php';
?>
<div class="estreito">
    <?php if ($erro): ?>
        <div class="aviso erro" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>

    <form method="post" action="avaliar.php?inscricao=<?= (int) $inscricaoId ?>" novalidate>
        <fieldset>
            <legend>Nota</legend>
            <div class="notas">
                <?php for ($valor = 1; $valor <= 5; $valor++): ?>
                    <label class="nota"><input type="radio" name="nota" value="<?= $valor ?>"<?= $nota === (string) $valor ? ' checked' : '' ?>
                        <?php if (isset($errosCampos['nota'])): ?>aria-invalid="true" aria-describedby="nota-erro"<?php if ($valor === 1): ?> autofocus<?php endif; ?><?php endif; ?>><span><?= $valor ?></span></label>
                <?php endfor; ?>
            </div>
            <p class="dica">1 é a pior nota e 5 a melhor.</p>
            <?php if (isset($errosCampos['nota'])): ?>
                <p class="erro-campo" id="nota-erro"><?= e($errosCampos['nota']) ?></p>
            <?php endif; ?>
        </fieldset>
        <div class="campo">
            <label for="comentario">Comentário (opcional)</label>
            <textarea id="comentario" name="comentario" maxlength="500"
                <?php if (isset($errosCampos['comentario'])): ?>aria-invalid="true" aria-describedby="comentario-erro"<?php if (!isset($errosCampos['nota'])): ?> autofocus<?php endif; ?><?php endif; ?>><?= e($comentario) ?></textarea>
            <p class="dica">Até 500 caracteres.</p>
            <?php if (isset($errosCampos['comentario'])): ?>
                <p class="erro-campo" id="comentario-erro"><?= e($errosCampos['comentario']) ?></p>
            <?php endif; ?>
        </div>
        <div class="acoes">
            <button class="btn btn-primario" type="submit">Enviar avaliação</button>
            <a class="btn btn-secundario" href="minhas-inscricoes.php">Voltar para inscrições</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

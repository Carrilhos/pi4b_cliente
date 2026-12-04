<?php
// telas/campos-sessao.php: os campos início, fim, local e vagas, iguais na nova sessão e na edição
// incluído por telas/nova-sessao.php e telas/editar-sessao.php, dentro do <form>
// usa: $campos (inicio, fim, local, vagas), $errosCampos, $primeiroErro
//      $dicaVagas: texto embaixo das vagas ('' para não mostrar)
?>
<div class="linha-campos">
    <div class="campo">
        <label for="inicio">Início</label>
        <input id="inicio" name="inicio" type="datetime-local" value="<?= e($campos['inicio']) ?>"
            <?php if (isset($errosCampos['inicio'])): ?>aria-invalid="true" aria-describedby="inicio-erro"<?= $primeiroErro === 'inicio' ? ' autofocus' : '' ?><?php endif; ?>>
        <?php if (isset($errosCampos['inicio'])): ?>
            <p class="erro-campo" id="inicio-erro"><?= e($errosCampos['inicio']) ?></p>
        <?php endif; ?>
    </div>
    <div class="campo">
        <label for="fim">Fim</label>
        <input id="fim" name="fim" type="datetime-local" value="<?= e($campos['fim']) ?>"
            <?php if (isset($errosCampos['fim'])): ?>aria-invalid="true" aria-describedby="fim-erro"<?= $primeiroErro === 'fim' ? ' autofocus' : '' ?><?php endif; ?>>
        <?php if (isset($errosCampos['fim'])): ?>
            <p class="erro-campo" id="fim-erro"><?= e($errosCampos['fim']) ?></p>
        <?php endif; ?>
    </div>
</div>
<div class="campo">
    <label for="local">Local</label>
    <input id="local" name="local" type="text" maxlength="100" value="<?= e($campos['local']) ?>"
        <?php if (isset($errosCampos['local'])): ?>aria-invalid="true" aria-describedby="local-erro"<?= $primeiroErro === 'local' ? ' autofocus' : '' ?><?php endif; ?>>
    <?php if (isset($errosCampos['local'])): ?>
        <p class="erro-campo" id="local-erro"><?= e($errosCampos['local']) ?></p>
    <?php endif; ?>
</div>
<div class="campo">
    <label for="vagas">Vagas</label>
    <input id="vagas" name="vagas" type="number" min="1" inputmode="numeric" value="<?= e($campos['vagas']) ?>"
        <?php if (isset($errosCampos['vagas'])): ?>aria-invalid="true" aria-describedby="vagas-erro"<?= $primeiroErro === 'vagas' ? ' autofocus' : '' ?><?php endif; ?>>
    <?php if ($dicaVagas !== ''): ?>
        <p class="dica"><?= e($dicaVagas) ?></p>
    <?php endif; ?>
    <?php if (isset($errosCampos['vagas'])): ?>
        <p class="erro-campo" id="vagas-erro"><?= e($errosCampos['vagas']) ?></p>
    <?php endif; ?>
</div>

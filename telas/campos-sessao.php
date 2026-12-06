<?php
// telas/campos-sessao.php: os campos início, duração, local e vagas, iguais na nova sessão e na edição
// incluído por telas/nova-sessao.php e telas/editar-sessao.php, dentro do <form>
// usa: $campos (inicio, duracaoMinutos, local, vagas), $errosCampos, $primeiroErro
//      $duracaoAtual: minutos da sessão que está sendo editada (null na nova sessão)
//      $dicaVagas: texto embaixo das vagas ('' para não mostrar)

// 90 vira "1 h 30", 60 vira "1 h", 45 vira "45 min"
function textoDuracao($minutos)
{
    $horas = intdiv($minutos, 60);
    $resto = $minutos % 60;
    if ($horas === 0) {
        return $resto . ' min';
    }
    if ($resto === 0) {
        return $horas . ' h';
    }
    return $horas . ' h ' . str_pad($resto, 2, '0', STR_PAD_LEFT);
}

// as durações que a API aceita (ela confere de novo)
$duracoes = [30, 60, 90, 120, 150, 180, 210, 240];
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
        <label for="duracao">Duração</label>
        <select id="duracao" name="duracaoMinutos"
            <?php if (isset($errosCampos['duracaoMinutos'])): ?>aria-invalid="true" aria-describedby="duracao-erro"<?= $primeiroErro === 'duracaoMinutos' ? ' autofocus' : '' ?><?php endif; ?>>
            <option value="">Escolha a duração</option>
            <?php foreach ($duracoes as $minutos): ?>
                <option value="<?= $minutos ?>"<?= (string) $campos['duracaoMinutos'] === (string) $minutos ? ' selected' : '' ?>><?= textoDuracao($minutos) ?></option>
            <?php endforeach; ?>
        </select>
        <?php // sessão antiga com duração fora da lista: o select fica em "Escolha a duração" até a pessoa escolher ?>
        <?php if ($duracaoAtual !== null && !in_array($duracaoAtual, $duracoes) && !in_array((int) $campos['duracaoMinutos'], $duracoes)): ?>
            <p class="dica">A duração atual (<?= e(textoDuracao($duracaoAtual)) ?>) não está mais entre as opções: escolha uma.</p>
        <?php endif; ?>
        <?php if (isset($errosCampos['duracaoMinutos'])): ?>
            <p class="erro-campo" id="duracao-erro"><?= e($errosCampos['duracaoMinutos']) ?></p>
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
    <input id="vagas" name="vagas" type="number" min="1" step="1" inputmode="numeric" value="<?= e($campos['vagas']) ?>"
        <?php if (isset($errosCampos['vagas'])): ?>aria-invalid="true" aria-describedby="vagas-erro"<?= $primeiroErro === 'vagas' ? ' autofocus' : '' ?><?php endif; ?>>
    <?php if ($dicaVagas !== ''): ?>
        <p class="dica"><?= e($dicaVagas) ?></p>
    <?php endif; ?>
    <?php if (isset($errosCampos['vagas'])): ?>
        <p class="erro-campo" id="vagas-erro"><?= e($errosCampos['vagas']) ?></p>
    <?php endif; ?>
</div>

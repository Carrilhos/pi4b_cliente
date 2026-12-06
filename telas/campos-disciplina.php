<?php
// telas/campos-disciplina.php: os campos código e nome, iguais na nova disciplina e na edição
// incluído por telas/nova-disciplina.php e telas/editar-disciplina.php, dentro do <form>
// usa: $campos (codigo, nome), $errosCampos, $primeiroErro

// rótulo e dica de cada campo, na ordem da tela
$textos = [
    'codigo' => ['Código', 'Como ADS105 ou ADS-105. Letras sem acento e números, com hífen só entre eles; fica em maiúsculas e não pode repetir.'],
    'nome'   => ['Nome', null],
];
?>
<?php foreach ($textos as $nome => [$rotulo, $dica]): ?>
    <?php
    // a dica e o erro (se houver) descrevem o campo para o leitor de tela
    $descricao = [];
    if ($dica) {
        $descricao[] = $nome . '-dica';
    }
    if (isset($errosCampos[$nome])) {
        $descricao[] = $nome . '-erro';
    }
    ?>
    <div class="campo">
        <label for="<?= e($nome) ?>"><?= e($rotulo) ?></label>
        <input id="<?= e($nome) ?>" name="<?= e($nome) ?>" type="text" autocomplete="off" value="<?= e($campos[$nome]) ?>"
            <?php if ($descricao): ?>aria-describedby="<?= e(implode(' ', $descricao)) ?>"<?php endif; ?>
            <?php if (isset($errosCampos[$nome])): ?>aria-invalid="true"<?= $primeiroErro === $nome ? ' autofocus' : '' ?><?php endif; ?>>
        <?php if ($dica): ?>
            <p class="dica" id="<?= e($nome) ?>-dica"><?= e($dica) ?></p>
        <?php endif; ?>
        <?php if (isset($errosCampos[$nome])): ?>
            <p class="erro-campo" id="<?= e($nome) ?>-erro"><?= e($errosCampos[$nome]) ?></p>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

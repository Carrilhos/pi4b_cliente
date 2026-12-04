<?php
// telas/login.php: só o HTML da tela de login
// recebe da lógica (login.php): $email, $erro, $errosCampos
$semTitulo = true;
require __DIR__ . '/../layout/cabecalho.php';
?>
<div class="caixa-login">
    <h1>Entrar</h1>
    <p class="apagado">Use o e-mail institucional e a senha da monitoria.</p>

    <?php if ($erro): ?>
        <div class="aviso erro" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" novalidate>
        <div class="campo">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" autocomplete="email" value="<?= e($email) ?>"
                <?php if (isset($errosCampos['email'])): ?>aria-invalid="true" aria-describedby="email-erro" autofocus<?php endif; ?>>
            <?php if (isset($errosCampos['email'])): ?>
                <p class="erro-campo" id="email-erro"><?= e($errosCampos['email']) ?></p>
            <?php endif; ?>
        </div>
        <div class="campo">
            <label for="senha">Senha</label>
            <input id="senha" name="senha" type="password" autocomplete="current-password"
                <?php if (isset($errosCampos['senha'])): ?>aria-invalid="true" aria-describedby="senha-erro"<?php endif; ?>>
            <?php if (isset($errosCampos['senha'])): ?>
                <p class="erro-campo" id="senha-erro"><?= e($errosCampos['senha']) ?></p>
            <?php endif; ?>
        </div>
        <button class="btn btn-primario" type="submit">Entrar no sistema</button>
    </form>
</div>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

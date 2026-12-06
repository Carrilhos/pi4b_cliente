<?php
// telas/novo-aluno.php: só o HTML do cadastro de aluno (ou monitor)
// recebe da lógica (novo-aluno.php):
//   $titulo, $subtitulo, $voltar
//   $campos: nome, email, matricula, curso (o que foi digitado; a senha nunca volta)
//   $tipo: 'aluno' ou 'monitor' (o que estava escolhido no envio)
//   $erro: mensagem da API ou null
//   $errosCampos: ['nome' => '...', 'email' => '...', ...]
//   $primeiroErro: campo que recebe o autofocus, ou null
require __DIR__ . '/../layout/cabecalho.php';

// rótulo e tipo do input de cada campo de texto, na ordem da tela
// autocomplete off: quem preenche é a coordenação, com os dados de outra pessoa
$textos = [
    'nome'      => ['Nome', 'text'],
    'email'     => ['E-mail', 'email'],
    'matricula' => ['Matrícula', 'text'],
    'curso'     => ['Curso', 'text'],
];
?>
<div class="estreito">
    <?php if ($erro): ?>
        <div class="aviso erro" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>

    <form method="post" action="novo-aluno.php" novalidate>
        <?php foreach ($textos as $nome => [$rotulo, $tipoInput]): ?>
            <div class="campo">
                <label for="<?= e($nome) ?>"><?= e($rotulo) ?></label>
                <input id="<?= e($nome) ?>" name="<?= e($nome) ?>" type="<?= e($tipoInput) ?>" autocomplete="off" value="<?= e($campos[$nome]) ?>"
                    <?php if (isset($errosCampos[$nome])): ?>aria-invalid="true" aria-describedby="<?= e($nome) ?>-erro"<?= $primeiroErro === $nome ? ' autofocus' : '' ?><?php endif; ?>>
                <?php if (isset($errosCampos[$nome])): ?>
                    <p class="erro-campo" id="<?= e($nome) ?>-erro"><?= e($errosCampos[$nome]) ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <div class="campo">
            <label for="senha">Senha</label>
            <input id="senha" name="senha" type="password" autocomplete="new-password" aria-describedby="senha-dica<?= isset($errosCampos['senha']) ? ' senha-erro' : '' ?>"
                <?php if (isset($errosCampos['senha'])): ?>aria-invalid="true"<?= $primeiroErro === 'senha' ? ' autofocus' : '' ?><?php endif; ?>>
            <p class="dica" id="senha-dica">Senha de acesso, com pelo menos 6 caracteres. Passe para a pessoa cadastrada.</p>
            <?php if (isset($errosCampos['senha'])): ?>
                <p class="erro-campo" id="senha-erro"><?= e($errosCampos['senha']) ?></p>
            <?php endif; ?>
        </div>
        <fieldset<?php if (isset($errosCampos['monitor'])): ?> aria-describedby="tipo-erro"<?php endif; ?>>
            <legend>Cadastrar como</legend>
            <div class="opcoes">
                <label class="opcao"><input type="radio" name="tipo" value="aluno"<?= $tipo === 'aluno' ? ' checked' : '' ?>> Aluno</label>
                <label class="opcao"><input type="radio" name="tipo" value="monitor"<?= $tipo === 'monitor' ? ' checked' : '' ?>> Monitor (começa sem disciplinas)</label>
            </div>
            <?php if (isset($errosCampos['monitor'])): ?>
                <p class="erro-campo" id="tipo-erro"><?= e($errosCampos['monitor']) ?></p>
            <?php endif; ?>
        </fieldset>
        <div class="acoes">
            <button class="btn btn-primario" type="submit">Cadastrar</button>
            <a class="btn btn-secundario" href="alunos.php">Voltar para alunos</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

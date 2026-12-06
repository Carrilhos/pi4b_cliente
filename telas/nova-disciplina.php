<?php
// telas/nova-disciplina.php: só o HTML do cadastro de disciplina
// recebe da lógica (nova-disciplina.php):
//   $titulo, $subtitulo, $voltar
//   $campos: codigo, nome (o que foi digitado)
//   $erro: mensagem da API ou null
//   $errosCampos: ['codigo' => '...', 'nome' => '...']
//   $primeiroErro: campo que recebe o autofocus, ou null
require __DIR__ . '/../layout/cabecalho.php';
?>
<div class="estreito">
    <?php if ($erro): ?>
        <div class="aviso erro" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>

    <form method="post" action="nova-disciplina.php" novalidate>
        <?php require __DIR__ . '/campos-disciplina.php'; ?>
        <div class="acoes">
            <button class="btn btn-primario" type="submit">Cadastrar</button>
            <a class="btn btn-secundario" href="disciplinas.php">Voltar para disciplinas</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

<?php
// telas/editar-disciplina.php: só o HTML da edição de disciplina
// recebe da lógica (editar-disciplina.php):
//   $titulo, $subtitulo, $voltar
//   $disciplina: id, codigo, nome (como está na API)
//   $campos: codigo, nome (o que vai nos campos)
//   $erro: mensagem da API ou null
//   $errosCampos: ['codigo' => '...', 'nome' => '...'], $primeiroErro: campo com autofocus ou null
require __DIR__ . '/../layout/cabecalho.php';
?>
<div class="estreito">
    <?php if ($erro): ?>
        <div class="aviso erro" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>

    <form method="post" action="editar-disciplina.php?id=<?= (int) $disciplina['id'] ?>" novalidate>
        <?php require __DIR__ . '/campos-disciplina.php'; ?>
        <div class="acoes">
            <button class="btn btn-primario" type="submit">Salvar alterações</button>
            <a class="btn btn-secundario" href="disciplinas.php">Voltar sem salvar</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

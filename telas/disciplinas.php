<?php
// telas/disciplinas.php: só o HTML da lista de disciplinas
// recebe da lógica (disciplinas.php):
//   $titulo, $subtitulo, $acao
//   $disciplinas: id, codigo, nome (a API já manda ordenadas pelo código)
//   $confirmar: a disciplina do "Excluir" que espera confirmação, ou null
//   $erro: mensagem da API ou null
require __DIR__ . '/../layout/cabecalho.php';
?>
<?php if ($erro): ?>
    <div class="aviso erro" role="alert"><?= e($erro) ?></div>
<?php endif; ?>

<?php if ($confirmar): ?>
    <div class="confirmacao" role="alert">
        <p>
            <strong>Excluir a disciplina <?= e($confirmar['codigo']) ?> · <?= e($confirmar['nome']) ?>?</strong>
            Só dá para excluir se nenhum monitor atende a disciplina e se ela nunca teve sessão. Não dá para desfazer.
        </p>
        <div class="acoes">
            <form class="form-inline" method="post" action="disciplinas.php">
                <input type="hidden" name="acao" value="excluir">
                <input type="hidden" name="disciplina" value="<?= (int) $confirmar['id'] ?>">
                <button class="btn btn-primario" type="submit">Sim, excluir disciplina</button>
            </form>
            <a class="btn btn-secundario" href="disciplinas.php">Voltar</a>
        </div>
    </div>
<?php endif; ?>

<?php if (!$disciplinas && !$erro): ?>
    <div class="vazio">
        <p>Ainda não há disciplinas.</p>
        <a href="nova-disciplina.php">Cadastrar disciplina</a>
    </div>
<?php elseif ($disciplinas): ?>
    <table>
        <thead><tr><th scope="col">Código</th><th scope="col">Nome</th><th scope="col"><span class="oculto">Ações</span></th></tr></thead>
        <tbody>
            <?php foreach ($disciplinas as $disciplina): ?>
                <tr>
                    <td data-rotulo="Código"><?= e($disciplina['codigo']) ?></td>
                    <td data-rotulo="Nome"><?= e($disciplina['nome']) ?></td>
                    <td class="acoes-linha">
                        <a class="btn btn-secundario btn-compacto" href="editar-disciplina.php?id=<?= (int) $disciplina['id'] ?>" aria-label="Editar <?= e($disciplina['codigo']) ?>">Editar</a>
                        <a class="btn btn-secundario btn-compacto" href="disciplinas.php?confirmar=<?= (int) $disciplina['id'] ?>" aria-label="Excluir <?= e($disciplina['codigo']) ?>">Excluir</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

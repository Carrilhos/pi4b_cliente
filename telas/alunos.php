<?php
// telas/alunos.php: só o HTML da lista de alunos
// recebe da lógica (alunos.php):
//   $titulo, $subtitulo, $acao
//   $alunos: id, nome, matricula, curso, monitorId (null = não é monitor)
//   $confirmar: o aluno do "Voltar a ser aluno" que espera confirmação, ou null
//   $erro: mensagem da API ou null
require __DIR__ . '/../layout/cabecalho.php';
?>
<?php if ($erro): ?>
    <div class="aviso erro" role="alert"><?= e($erro) ?></div>
<?php endif; ?>

<?php if ($confirmar): ?>
    <div class="confirmacao" role="alert">
        <p>
            <strong><?= e($confirmar['nome']) ?> vai voltar a ser só aluno?</strong>
            O cadastro de monitor e as disciplinas vinculadas são apagados. O login continua valendo, e dá para
            tornar monitor de novo depois.
        </p>
        <div class="acoes">
            <form class="form-inline" method="post" action="alunos.php">
                <input type="hidden" name="acao" value="voltar-a-ser-aluno">
                <input type="hidden" name="aluno" value="<?= (int) $confirmar['id'] ?>">
                <button class="btn btn-primario" type="submit">Sim, voltar a ser aluno</button>
            </form>
            <a class="btn btn-secundario" href="alunos.php">Voltar</a>
        </div>
    </div>
<?php endif; ?>

<?php if (!$alunos && !$erro): ?>
    <div class="vazio">
        <p>Ainda não há alunos.</p>
        <a href="novo-aluno.php">Cadastrar aluno</a>
    </div>
<?php elseif ($alunos): ?>
    <table>
        <thead><tr><th scope="col">Nome</th><th scope="col">Curso</th><th scope="col">Situação</th><th scope="col"><span class="oculto">Ações</span></th></tr></thead>
        <tbody>
            <?php foreach ($alunos as $aluno): ?>
                <tr>
                    <td data-rotulo="Nome"><?= e($aluno['nome']) ?><span class="sub">Matrícula <?= e($aluno['matricula']) ?></span></td>
                    <td data-rotulo="Curso"><?= e($aluno['curso']) ?></td>
                    <td data-rotulo="Situação">
                        <?php if ($aluno['monitorId'] !== null): ?>
                            <span class="status ativo">Monitor</span>
                        <?php else: ?>
                            <span class="status inativo">Aluno</span>
                        <?php endif; ?>
                    </td>
                    <td class="acoes-linha">
                        <?php if ($aluno['monitorId'] !== null): ?>
                            <a class="btn btn-secundario btn-compacto" href="alunos.php?confirmar=<?= (int) $aluno['id'] ?>">Voltar a ser aluno</a>
                        <?php else: ?>
                            <form class="form-inline" method="post" action="alunos.php">
                                <input type="hidden" name="acao" value="tornar-monitor">
                                <input type="hidden" name="aluno" value="<?= (int) $aluno['id'] ?>">
                                <button class="btn btn-secundario btn-compacto" type="submit">Tornar monitor</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

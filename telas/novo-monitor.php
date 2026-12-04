<?php
// telas/novo-monitor.php: só o HTML do cadastro de monitor
// recebe da lógica (novo-monitor.php):
//   $titulo, $subtitulo, $voltar
//   $alunos: id, nome, matricula (para o select)
//   $disciplinas: id, codigo, nome (para os checkboxes)
//   $alunoId (0 = nenhum) e $disciplinaIds (lista de ints): o que estava escolhido no envio
//   $erro: mensagem da API ou null
//   $errosCampos: ['alunoId' => '...', 'disciplinaIds' => '...']
require __DIR__ . '/../layout/cabecalho.php';
?>
<div class="estreito">
    <?php if ($erro): ?>
        <div class="aviso erro" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>

    <form method="post" action="novo-monitor.php" novalidate>
        <div class="campo">
            <label for="aluno">Aluno</label>
            <select id="aluno" name="alunoId"
                <?php if (isset($errosCampos['alunoId'])): ?>aria-invalid="true" aria-describedby="aluno-erro" autofocus<?php endif; ?>>
                <option value="">Escolha o aluno</option>
                <?php foreach ($alunos as $aluno): ?>
                    <option value="<?= (int) $aluno['id'] ?>"<?= $aluno['id'] === $alunoId ? ' selected' : '' ?>><?= e($aluno['nome']) ?> · <?= e($aluno['matricula']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errosCampos['alunoId'])): ?>
                <p class="erro-campo" id="aluno-erro"><?= e($errosCampos['alunoId']) ?></p>
            <?php endif; ?>
        </div>
        <fieldset<?php if (isset($errosCampos['disciplinaIds'])): ?> aria-describedby="disciplinas-erro"<?php endif; ?>>
            <legend>Disciplinas</legend>
            <div class="opcoes">
                <?php foreach ($disciplinas as $i => $disciplina): ?>
                    <label class="opcao"><input type="checkbox" name="disciplinaIds[]" value="<?= (int) $disciplina['id'] ?>"<?= in_array($disciplina['id'], $disciplinaIds) ? ' checked' : '' ?><?php if (isset($errosCampos['disciplinaIds'])): ?> aria-invalid="true"<?php if ($i === 0 && !isset($errosCampos['alunoId'])): ?> autofocus<?php endif; ?><?php endif; ?>> <?= e($disciplina['codigo']) ?> · <?= e($disciplina['nome']) ?></label>
                <?php endforeach; ?>
            </div>
            <?php if (isset($errosCampos['disciplinaIds'])): ?>
                <p class="erro-campo" id="disciplinas-erro"><?= e($errosCampos['disciplinaIds']) ?></p>
            <?php endif; ?>
        </fieldset>
        <div class="acoes">
            <button class="btn btn-primario" type="submit">Cadastrar monitor</button>
            <a class="btn btn-secundario" href="monitores.php">Voltar para monitores</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

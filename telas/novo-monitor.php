<?php
// telas/novo-monitor.php: só o HTML de vincular (cadastro) ou editar (edição) as disciplinas de um monitor
// recebe da lógica (novo-monitor.php):
//   $titulo, $subtitulo, $voltar
//   $editando: true no modo edição (novo-monitor.php?monitor=ID)
//   $monitor: na edição, o monitor da API (id, nome, ativo) ou null se não foi encontrado
//   $monitores: no cadastro, id, nome, ativo dos monitores sem disciplinas (para o select)
//   $semMonitores: no cadastro, true se não há nenhum monitor sem disciplinas
//   $disciplinas: id, codigo, nome (para os checkboxes)
//   $monitorId (0 = nenhum) e $disciplinaIds (lista de ints): o que está escolhido
//   $erro: mensagem da API ou null
//   $errosCampos: ['monitorId' => '...', 'disciplinaIds' => '...']
require __DIR__ . '/../layout/cabecalho.php';

// endereço do formulário: na edição o monitor vai no endereço
$enderecoFormulario = $editando ? 'novo-monitor.php?monitor=' . (int) $monitorId : 'novo-monitor.php';
// textos ligados ao grupo de disciplinas: a dica (só na edição) e o erro do campo
$descricaoDisciplinas = trim(($editando ? 'disciplinas-dica' : '') . (isset($errosCampos['disciplinaIds']) ? ' disciplinas-erro' : ''));
?>
<div class="estreito">
    <?php if ($erro): ?>
        <div class="aviso erro" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>

    <?php if ($editando && !$monitor): ?>
        <p><a href="monitores.php">Voltar para a lista de monitores</a></p>
    <?php elseif ($semMonitores): ?>
        <?php // nenhum monitor sem disciplinas: o select fica só com o aviso e não há o que enviar ?>
        <div class="campo">
            <label for="monitor">Monitor</label>
            <select id="monitor" disabled aria-describedby="monitor-dica">
                <option>Nenhum monitor sem disciplinas</option>
            </select>
            <p class="dica" id="monitor-dica">Nenhum monitor está esperando disciplinas. Para mudar as de um monitor, use Editar na lista de monitores; para ter um monitor novo, torne um aluno monitor.</p>
        </div>
        <div class="acoes">
            <a class="btn btn-primario" href="alunos.php">Tornar um aluno monitor</a>
            <a class="btn btn-secundario" href="monitores.php">Voltar para monitores</a>
        </div>
    <?php else: ?>
        <form method="post" action="<?= e($enderecoFormulario) ?>" novalidate>
            <?php if ($editando): ?>
                <div class="campo">
                    <p class="rotulo">Monitor</p>
                    <div class="valor-fixo"><?= e($monitor['nome']) ?><?= $monitor['ativo'] ? '' : ' · inativo' ?></div>
                </div>
            <?php else: ?>
                <div class="campo">
                    <label for="monitor">Monitor</label>
                    <select id="monitor" name="monitorId" aria-describedby="monitor-dica<?= isset($errosCampos['monitorId']) ? ' monitor-erro' : '' ?>"
                        <?php if (isset($errosCampos['monitorId'])): ?>aria-invalid="true" autofocus<?php endif; ?>>
                        <option value="">Escolha o monitor</option>
                        <?php foreach ($monitores as $item): ?>
                            <option value="<?= (int) $item['id'] ?>"<?= $item['id'] === $monitorId ? ' selected' : '' ?>><?= e($item['nome']) ?><?= $item['ativo'] ? '' : ' · inativo' ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="dica" id="monitor-dica">Só aparecem monitores sem disciplinas. Para mudar as de outro, use Editar na lista de monitores.</p>
                    <?php if (isset($errosCampos['monitorId'])): ?>
                        <p class="erro-campo" id="monitor-erro"><?= e($errosCampos['monitorId']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <fieldset<?php if ($descricaoDisciplinas !== ''): ?> aria-describedby="<?= $descricaoDisciplinas ?>"<?php endif; ?>>
                <legend>Disciplinas</legend>
                <div class="opcoes">
                    <?php foreach ($disciplinas as $i => $disciplina): ?>
                        <label class="opcao"><input type="checkbox" name="disciplinaIds[]" value="<?= (int) $disciplina['id'] ?>"<?= in_array($disciplina['id'], $disciplinaIds) ? ' checked' : '' ?><?php if (isset($errosCampos['disciplinaIds'])): ?> aria-invalid="true"<?php if ($i === 0 && !isset($errosCampos['monitorId'])): ?> autofocus<?php endif; ?><?php endif; ?>> <?= e($disciplina['codigo']) ?> · <?= e($disciplina['nome']) ?></label>
                    <?php endforeach; ?>
                </div>
                <?php if ($editando): ?>
                    <p class="dica" id="disciplinas-dica">Nenhuma marcada deixa o monitor sem disciplinas.</p>
                <?php endif; ?>
                <?php if (isset($errosCampos['disciplinaIds'])): ?>
                    <p class="erro-campo" id="disciplinas-erro"><?= e($errosCampos['disciplinaIds']) ?></p>
                <?php endif; ?>
            </fieldset>
            <div class="acoes">
                <button class="btn btn-primario" type="submit"><?= $editando ? 'Salvar disciplinas' : 'Vincular disciplinas' ?></button>
                <a class="btn btn-secundario" href="monitores.php">Voltar para monitores</a>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

<?php
// telas/monitores.php: só o HTML da lista de monitores
// recebe da lógica (monitores.php):
//   $titulo, $acao
//   $monitores: id, nome, matricula ('' se a API não mandar), nomesDisciplinas, ativo
//   $disciplinas: id, codigo, nome (para o filtro)
//   $filtroAtivo ('', 'true' ou 'false'), $filtroDisciplina (0 = todas)
//   $enderecoAtual: monitores.php com os filtros, para onde vão os formulários de ativar/desativar
// cada linha tem "Editar" (abre novo-monitor.php?monitor=ID, as disciplinas do monitor) e ativar/desativar
//   $temFiltro: true se algum filtro está ligado
//   $erro: mensagem da API ou null
require __DIR__ . '/../layout/cabecalho.php';
?>
<?php if ($erro): ?>
    <div class="aviso erro" role="alert"><?= e($erro) ?></div>
<?php endif; ?>

<form class="filtros" method="get" action="monitores.php">
    <div class="campo">
        <label for="f-situacao">Situação</label>
        <select id="f-situacao" name="ativo">
            <option value="">Todos</option>
            <option value="true"<?= $filtroAtivo === 'true' ? ' selected' : '' ?>>Ativos</option>
            <option value="false"<?= $filtroAtivo === 'false' ? ' selected' : '' ?>>Inativos</option>
        </select>
    </div>
    <div class="campo">
        <label for="f-disciplina">Disciplina</label>
        <select id="f-disciplina" name="disciplina">
            <option value="">Todas</option>
            <?php foreach ($disciplinas as $disciplina): ?>
                <option value="<?= (int) $disciplina['id'] ?>"<?= $disciplina['id'] === $filtroDisciplina ? ' selected' : '' ?>><?= e($disciplina['codigo']) ?> · <?= e($disciplina['nome']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="acoes">
        <button class="btn btn-secundario" type="submit">Filtrar monitores</button>
    </div>
</form>

<?php if (!$monitores && !$erro): ?>
    <div class="vazio">
        <?php if ($temFiltro): ?>
            <p>Nenhum monitor encontrado com esses filtros.</p>
            <a href="monitores.php">Limpar filtros</a>
        <?php else: ?>
            <p>Ainda não há monitores.</p>
            <a href="alunos.php">Tornar um aluno monitor</a>
        <?php endif; ?>
    </div>
<?php elseif ($monitores): ?>
    <table>
        <thead><tr><th scope="col">Nome</th><th scope="col">Disciplinas</th><th scope="col">Situação</th><th scope="col"><span class="oculto">Ações</span></th></tr></thead>
        <tbody>
            <?php foreach ($monitores as $monitor): ?>
                <tr>
                    <td data-rotulo="Nome"><?= e($monitor['nome']) ?><?php if ($monitor['matricula'] !== ''): ?><span class="sub">Matrícula <?= e($monitor['matricula']) ?></span><?php endif; ?></td>
                    <td data-rotulo="Disciplinas"><?= $monitor['nomesDisciplinas'] !== '' ? e($monitor['nomesDisciplinas']) : 'Nenhuma' ?></td>
                    <td data-rotulo="Situação">
                        <?php if ($monitor['ativo']): ?>
                            <span class="status ativo">Ativo</span>
                        <?php else: ?>
                            <span class="status inativo">Inativo</span>
                        <?php endif; ?>
                    </td>
                    <td class="acoes-linha">
                        <a class="btn btn-secundario btn-compacto" href="novo-monitor.php?monitor=<?= (int) $monitor['id'] ?>" aria-label="Editar disciplinas de <?= e($monitor['nome']) ?>">Editar</a>
                        <form class="form-inline" method="post" action="<?= e($enderecoAtual) ?>">
                            <input type="hidden" name="acao" value="alterar">
                            <input type="hidden" name="monitor" value="<?= (int) $monitor['id'] ?>">
                            <?php if ($monitor['ativo']): ?>
                                <input type="hidden" name="ativo" value="0">
                                <button class="btn btn-secundario btn-compacto" type="submit">Desativar monitor</button>
                            <?php else: ?>
                                <input type="hidden" name="ativo" value="1">
                                <button class="btn btn-secundario btn-compacto" type="submit">Ativar monitor</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

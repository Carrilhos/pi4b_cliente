<?php
// telas/sessoes.php: só o HTML da lista de sessões
// recebe da lógica (sessoes.php):
//   $filtros       ['disciplina' => int, 'status' => texto, 'data' => texto], os valores escolhidos
//   $disciplinas   lista de disciplinas (id, codigo, nome) para o select
//   $listaStatus   valores possíveis do select de status
//   $sessoes       lista de sessões; cada uma com disciplinaCodigo, inscricaoId, inscrito,
//                  podeInscrever e podeCancelar já calculados
//   $erro          mensagem quando a lista não pôde ser carregada (ou null)
//   $ehAluno       true se aparece a coluna de ações (Inscrever-se / Cancelar inscrição)
//   $enderecoLista sessoes.php com os filtros atuais (destino do POST de inscrever e cancelar)
//   $temFiltro     true se algum filtro está ativo
//   $titulo, $acao (cabeçalho)
require __DIR__ . '/../layout/cabecalho.php';
?>
<form class="filtros" method="get" action="sessoes.php">
    <div class="campo">
        <label for="f-disciplina">Disciplina</label>
        <select id="f-disciplina" name="disciplina">
            <option value="">Todas</option>
            <?php foreach ($disciplinas as $disciplina): ?>
                <option value="<?= (int) $disciplina['id'] ?>"<?= $disciplina['id'] === $filtros['disciplina'] ? ' selected' : '' ?>><?= e($disciplina['codigo']) ?> · <?= e($disciplina['nome']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="f-status">Status</label>
        <select id="f-status" name="status">
            <option value="">Todos</option>
            <?php foreach ($listaStatus as $status): ?>
                <option value="<?= e($status) ?>"<?= $status === $filtros['status'] ? ' selected' : '' ?>><?= e(nomeStatus($status)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="campo">
        <label for="f-data">Data</label>
        <input id="f-data" name="data" type="date" value="<?= e($filtros['data']) ?>">
    </div>
    <div class="acoes">
        <button class="btn btn-secundario" type="submit">Filtrar sessões</button>
    </div>
</form>

<?php if ($erro): ?>
    <div class="aviso erro" role="alert"><?= e($erro) ?></div>
<?php elseif (!$sessoes): ?>
    <div class="vazio">
        <?php if ($temFiltro): ?>
            <p>Nenhuma sessão encontrada com esses filtros.</p>
            <a href="sessoes.php">Limpar filtros</a>
        <?php else: ?>
            <p>Nenhuma sessão cadastrada ainda.</p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th scope="col">Data e horário</th>
                <th scope="col">Disciplina</th>
                <th scope="col">Monitor</th>
                <th scope="col">Local</th>
                <th scope="col" class="numero">Vagas livres</th>
                <th scope="col">Status</th>
                <?php if ($ehAluno): ?>
                    <th scope="col"><span class="oculto">Ações</span></th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($sessoes as $sessao): ?>
                <tr>
                    <td data-rotulo="Data e horário"><?= e(dataCurta($sessao['inicio'])) ?><span class="sub"><?= e(horario($sessao['inicio'], $sessao['fim'])) ?></span></td>
                    <td data-rotulo="Disciplina">
                        <a href="sessao.php?id=<?= (int) $sessao['id'] ?>"><?= e($sessao['disciplinaNome']) ?></a>
                        <?php if ($sessao['disciplinaCodigo'] !== ''): ?><span class="sub"><?= e($sessao['disciplinaCodigo']) ?></span><?php endif; ?>
                    </td>
                    <td data-rotulo="Monitor"><?= e($sessao['monitorNome']) ?></td>
                    <td data-rotulo="Local"><?= e($sessao['local']) ?></td>
                    <td data-rotulo="Vagas livres" class="numero">
                        <?php if ($sessao['status'] !== 'ABERTA'): ?>
                            <span class="apagado">—</span>
                        <?php elseif ($sessao['vagasDisponiveis'] === 0): ?>
                            Lotada
                        <?php else: ?>
                            <?= (int) $sessao['vagasDisponiveis'] ?> de <?= (int) $sessao['vagas'] ?>
                        <?php endif; ?>
                    </td>
                    <td data-rotulo="Status"><span class="status <?= e(classeStatus($sessao['status'])) ?>"><?= e(nomeStatus($sessao['status'])) ?></span></td>
                    <?php if ($ehAluno): ?>
                        <td class="acoes-linha">
                            <?php if ($sessao['podeCancelar']): ?>
                                <form class="form-inline" method="post" action="<?= e($enderecoLista) ?>">
                                    <input type="hidden" name="acao" value="cancelar">
                                    <input type="hidden" name="inscricao" value="<?= (int) $sessao['inscricaoId'] ?>">
                                    <button class="btn btn-secundario btn-compacto" type="submit">Cancelar inscrição</button>
                                </form>
                            <?php elseif ($sessao['inscrito']): ?>
                                <span class="apagado">Inscrito</span>
                            <?php elseif ($sessao['podeInscrever']): ?>
                                <form class="form-inline" method="post" action="<?= e($enderecoLista) ?>">
                                    <input type="hidden" name="acao" value="inscrever">
                                    <input type="hidden" name="sessao" value="<?= (int) $sessao['id'] ?>">
                                    <button class="btn btn-secundario btn-compacto" type="submit">Inscrever-se</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

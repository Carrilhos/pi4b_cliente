<?php
// telas/minhas-inscricoes.php: só o HTML da lista de inscrições do aluno
// recebe da lógica (minhas-inscricoes.php):
//   $inscricoes  lista de inscrições, cada uma com a 'sessao' da API e mais
//                'disciplinaCodigo', 'podeCancelar' e 'podeAvaliar' (true/false)
//   $erro        mensagem da API se a lista não pôde ser lida, ou null
require __DIR__ . '/../layout/cabecalho.php';
?>
<?php if ($erro): ?>
    <div class="aviso erro" role="alert"><?= e($erro) ?></div>
<?php elseif (!$inscricoes): ?>
    <div class="vazio">
        <p>Você ainda não se inscreveu em nenhuma sessão.</p>
        <a href="sessoes.php?status=ABERTA">Ver sessões abertas</a>
    </div>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th scope="col">Data e horário</th>
                <th scope="col">Disciplina</th>
                <th scope="col">Monitor</th>
                <th scope="col">Local</th>
                <th scope="col">Sessão</th>
                <th scope="col">Inscrição</th>
                <th scope="col"><span class="oculto">Ações</span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inscricoes as $inscricao): ?>
                <?php $sessao = $inscricao['sessao']; ?>
                <tr>
                    <td data-rotulo="Data e horário"><?= e(dataCurta($sessao['inicio'])) ?><span class="sub"><?= e(horario($sessao['inicio'], $sessao['fim'])) ?></span></td>
                    <td data-rotulo="Disciplina"><a href="sessao.php?id=<?= (int) $sessao['id'] ?>"><?= e($sessao['disciplinaNome']) ?></a><?php if ($inscricao['disciplinaCodigo'] !== ''): ?><span class="sub"><?= e($inscricao['disciplinaCodigo']) ?></span><?php endif; ?></td>
                    <td data-rotulo="Monitor"><?= e($sessao['monitorNome']) ?></td>
                    <td data-rotulo="Local"><?= e($sessao['local']) ?></td>
                    <td data-rotulo="Sessão"><span class="status <?= e(classeStatus($sessao['status'])) ?>"><?= e(nomeStatus($sessao['status'])) ?></span></td>
                    <td data-rotulo="Inscrição"><span class="status <?= e(classeStatus($inscricao['status'])) ?>"><?= e(nomeStatus($inscricao['status'])) ?></span></td>
                    <td class="acoes-linha">
                        <?php if ($inscricao['podeCancelar']): ?>
                            <form class="form-inline" method="post" action="minhas-inscricoes.php">
                                <input type="hidden" name="acao" value="cancelar">
                                <input type="hidden" name="inscricao" value="<?= (int) $inscricao['id'] ?>">
                                <button class="btn btn-secundario btn-compacto" type="submit">Cancelar inscrição</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($inscricao['podeAvaliar']): ?>
                            <a class="btn btn-secundario btn-compacto" href="avaliar.php?inscricao=<?= (int) $inscricao['id'] ?>">Avaliar sessão</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

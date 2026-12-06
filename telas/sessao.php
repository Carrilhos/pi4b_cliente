<?php
// telas/sessao.php: só o HTML do detalhe da sessão
// recebe da lógica (sessao.php):
//   $erro                  mensagem quando a sessão não pôde ser carregada (404, API fora do ar) ou null
//   $sessao                a sessão (id, disciplinaNome, monitorNome, inicio, fim, local, vagas, vagasDisponiveis, status)
//   $enderecoSessao        sessao.php?id=X (destino dos formulários e do "Voltar")
//   $podeEditar, $podeCancelar, $podeConcluir   quais botões aparecem
//   $abertaJaTerminou      true se está ABERTA mas o horário já passou
//   $confirmarCancelamento true para mostrar a caixa "Cancelar esta sessão?"
//   $podeInscrever, $podeCancelarInscricao, $alunoInscrito   inscrição do aluno logado (Inscrever-se / Cancelar inscrição / "Inscrito")
//   $inscricaoId           id da inscrição ATIVA do aluno nesta sessão, ou null
//   $verInscritos          true se a tabela de inscritos aparece
//   $inscritos             lista de inscrições (nome, matricula, status)
//   $inscritosAtivos       quantas inscrições estão ATIVA
//   $erroInscritos         mensagem se a lista de inscritos não carregou (ou null)
//   $titulo, $subtitulo, $voltar (cabeçalho)
require __DIR__ . '/../layout/cabecalho.php';
?>
<?php if ($erro): ?>
    <div class="aviso erro" role="alert"><?= e($erro) ?></div>
    <p><a href="sessoes.php">Voltar para sessões</a></p>
<?php else: ?>
    <dl class="ficha">
        <div><dt>Data e horário</dt><dd><?= e(dataCompleta($sessao['inicio'])) ?><span class="sub"><?= e(horario($sessao['inicio'], $sessao['fim'])) ?></span></dd></div>
        <div><dt>Local</dt><dd><?= e($sessao['local']) ?></dd></div>
        <div><dt>Monitor</dt><dd><?= e($sessao['monitorNome']) ?></dd></div>
        <div><dt>Vagas livres</dt><dd>
            <?php if ($sessao['status'] !== 'ABERTA'): ?>
                <span class="apagado">—</span>
            <?php elseif ($sessao['vagasDisponiveis'] === 0): ?>
                Lotada
            <?php else: ?>
                <?= (int) $sessao['vagasDisponiveis'] ?> de <?= (int) $sessao['vagas'] ?>
            <?php endif; ?>
        </dd></div>
        <div><dt>Status</dt><dd><span class="status <?= e(classeStatus($sessao['status'])) ?>"><?= e(nomeStatus($sessao['status'])) ?></span><?php if ($abertaJaTerminou): ?> <span class="apagado">· já terminou</span><?php endif; ?></dd></div>
    </dl>

    <?php if ($confirmarCancelamento): ?>
        <div class="confirmacao" role="alert">
            <p>
                <strong>Cancelar esta sessão?</strong>
                <?php if ($inscritosAtivos > 1): ?>
                    Os <?= (int) $inscritosAtivos ?> alunos inscritos deixam de vê-la como aberta, e isso não pode ser desfeito.
                <?php elseif ($inscritosAtivos === 1): ?>
                    O aluno inscrito deixa de vê-la como aberta, e isso não pode ser desfeito.
                <?php else: ?>
                    Isso não pode ser desfeito.
                <?php endif; ?>
            </p>
            <div class="acoes">
                <form class="form-inline" method="post" action="<?= e($enderecoSessao) ?>">
                    <input type="hidden" name="acao" value="cancelar">
                    <button class="btn btn-primario" type="submit">Sim, cancelar sessão</button>
                </form>
                <a class="btn btn-secundario" href="<?= e($enderecoSessao) ?>">Voltar</a>
            </div>
        </div>
    <?php elseif ($podeEditar || $podeCancelar || $podeConcluir): ?>
        <div class="acoes">
            <?php if ($podeEditar): ?>
                <a class="btn btn-primario" href="editar-sessao.php?id=<?= (int) $sessao['id'] ?>">Editar sessão</a>
            <?php endif; ?>
            <?php if ($podeCancelar): ?>
                <a class="btn btn-secundario" href="<?= e($enderecoSessao) ?>&amp;confirmar=1">Cancelar sessão</a>
            <?php endif; ?>
            <?php if ($podeConcluir): ?>
                <form class="form-inline" method="post" action="<?= e($enderecoSessao) ?>">
                    <input type="hidden" name="acao" value="concluir">
                    <button class="btn btn-primario" type="submit">Concluir sessão</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($podeInscrever || $alunoInscrito): ?>
        <div class="acoes">
            <?php if ($podeCancelarInscricao): ?>
                <form class="form-inline" method="post" action="<?= e($enderecoSessao) ?>">
                    <input type="hidden" name="acao" value="cancelar-inscricao">
                    <input type="hidden" name="inscricao" value="<?= (int) $inscricaoId ?>">
                    <button class="btn btn-secundario" type="submit">Cancelar inscrição</button>
                </form>
            <?php elseif ($alunoInscrito): ?>
                <span class="apagado">Inscrito</span>
            <?php else: ?>
                <form class="form-inline" method="post" action="<?= e($enderecoSessao) ?>">
                    <input type="hidden" name="acao" value="inscrever">
                    <button class="btn btn-primario" type="submit">Inscrever-se</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($verInscritos): ?>
        <h2>Inscritos</h2>
        <?php if ($erroInscritos): ?>
            <div class="aviso erro" role="alert"><?= e($erroInscritos) ?></div>
        <?php elseif (!$inscritos): ?>
            <p class="apagado">Ninguém se inscreveu nesta sessão ainda.</p>
        <?php else: ?>
            <table>
                <thead><tr><th scope="col">Nome</th><th scope="col">Matrícula</th><th scope="col">Inscrição</th></tr></thead>
                <tbody>
                    <?php foreach ($inscritos as $inscrito): ?>
                        <tr>
                            <td data-rotulo="Nome"><?= e($inscrito['nome']) ?></td>
                            <td data-rotulo="Matrícula"><?= e($inscrito['matricula']) ?></td>
                            <td data-rotulo="Inscrição"><span class="status <?= e(classeStatus($inscrito['status'])) ?>"><?= e(nomeStatus($inscrito['status'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

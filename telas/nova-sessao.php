<?php
// telas/nova-sessao.php: só o HTML da tela de nova sessão
// recebe da lógica (nova-sessao.php):
//   $titulo, $subtitulo, $voltar
//   $ehAdmin: true quando quem cria é o ADMIN (escolhe o monitor antes)
//   $etapa: 'escolher' (select de monitor), 'inativo' (aviso, só MONITOR), 'sem-disciplinas' (aviso) ou 'formulario'
//   $monitores: id, nome, disciplinas (só na etapa 'escolher')
//   $erroMonitor: problema embaixo do select de monitor ou null
//   $monitorMarcado: id do monitor que vem marcado no select (0 = nenhum), vindo do "Trocar monitor"
//   $monitorEscolhido: id, nome do monitor que o ADMIN escolheu (null para o MONITOR)
//   $disciplinas: id, codigo, nome (só as que o monitor atende)
//   $campos: disciplinaId, inicio, duracaoMinutos, local, vagas (o que vai nos campos)
//   $errosCampos: ['campo' => 'problema'], $primeiroErro: campo com autofocus ou null
//   $erro: mensagem em cima do formulário ou null
require __DIR__ . '/../layout/cabecalho.php';
?>
<div class="estreito">
    <?php if ($erro): ?>
        <div class="aviso erro" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>

    <?php if ($etapa === 'escolher'): ?>
        <?php if (!$monitores && !$erro): ?>
            <div class="vazio">
                <p>Nenhum monitor ativo para criar a sessão.</p>
                <a href="monitores.php">Ver monitores</a>
            </div>
        <?php elseif ($monitores): ?>
            <?php // GET: o Continuar só leva para nova-sessao.php?monitor=ID, nada é gravado ?>
            <form method="get" action="nova-sessao.php" novalidate>
                <div class="campo">
                    <label for="monitor">Monitor</label>
                    <select id="monitor" name="monitor"
                        <?php if ($erroMonitor): ?>aria-invalid="true" aria-describedby="monitor-erro" autofocus<?php endif; ?>>
                        <option value="">Escolha o monitor</option>
                        <?php foreach ($monitores as $monitor): ?>
                            <option value="<?= (int) $monitor['id'] ?>"<?= $monitor['id'] === $monitorMarcado ? ' selected' : '' ?>><?= e($monitor['nome']) ?><?= $monitor['disciplinas'] ? '' : ' · sem disciplinas' ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="dica">Depois aparecem só as disciplinas que ele atende.</p>
                    <?php if ($erroMonitor): ?>
                        <p class="erro-campo" id="monitor-erro"><?= e($erroMonitor) ?></p>
                    <?php endif; ?>
                </div>

                <div class="acoes">
                    <button class="btn btn-primario" type="submit">Continuar</button>
                    <a class="btn btn-secundario" href="sessoes.php">Voltar para sessões</a>
                </div>
            </form>
        <?php endif; ?>

    <?php elseif ($etapa === 'inativo'): ?>
        <div class="vazio">
            <p>Seu cadastro de monitor está inativo. Fale com a coordenação.</p>
            <a href="sessoes.php">Voltar para sessões</a>
        </div>

    <?php elseif ($etapa === 'sem-disciplinas'): ?>
        <div class="vazio">
            <?php if ($ehAdmin): ?>
                <p><?= e($monitorEscolhido['nome']) ?> ainda não atende nenhuma disciplina. Vincule disciplinas a ele para criar a sessão.</p>
                <p><a href="novo-monitor.php?monitor=<?= (int) $monitorEscolhido['id'] ?>">Vincular disciplinas a <?= e($monitorEscolhido['nome']) ?></a></p>
                <a href="nova-sessao.php?trocar=<?= (int) $monitorEscolhido['id'] ?>">Trocar monitor</a>
            <?php else: ?>
                <p>Você ainda não atende nenhuma disciplina. Peça à coordenação para vincular.</p>
                <a href="sessoes.php">Voltar para sessões</a>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <?php // o ADMIN volta para o mesmo endereço, com o monitor escolhido; o MONITOR não precisa dele ?>
        <form method="post" action="nova-sessao.php<?= $ehAdmin ? '?monitor=' . (int) $monitorEscolhido['id'] : '' ?>" novalidate>
            <?php if ($ehAdmin): ?>
                <div class="campo">
                    <p class="rotulo">Monitor</p>
                    <div class="valor-fixo"><?= e($monitorEscolhido['nome']) ?></div>
                    <p class="dica"><a href="nova-sessao.php?trocar=<?= (int) $monitorEscolhido['id'] ?>">Trocar monitor</a></p>
                </div>
            <?php endif; ?>

            <div class="campo">
                <label for="disciplina">Disciplina</label>
                <select id="disciplina" name="disciplinaId"
                    <?php if (isset($errosCampos['disciplinaId'])): ?>aria-invalid="true" aria-describedby="disciplina-erro"<?= $primeiroErro === 'disciplinaId' ? ' autofocus' : '' ?><?php endif; ?>>
                    <option value="">Escolha a disciplina</option>
                    <?php foreach ($disciplinas as $disciplina): ?>
                        <option value="<?= (int) $disciplina['id'] ?>"<?= (int) $campos['disciplinaId'] === $disciplina['id'] ? ' selected' : '' ?>><?= e($disciplina['codigo']) ?> · <?= e($disciplina['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($ehAdmin): ?>
                    <p class="dica">Só as disciplinas que esse monitor atende.</p>
                <?php else: ?>
                    <p class="dica">Só as disciplinas que você atende.</p>
                <?php endif; ?>
                <?php if (isset($errosCampos['disciplinaId'])): ?>
                    <p class="erro-campo" id="disciplina-erro"><?= e($errosCampos['disciplinaId']) ?></p>
                <?php endif; ?>
            </div>

            <?php
            // início, duração, local e vagas: o mesmo pedaço da tela de edição
            $duracaoAtual = null;
            $dicaVagas = '';
            require __DIR__ . '/campos-sessao.php';
            ?>

            <div class="acoes">
                <button class="btn btn-primario" type="submit">Criar sessão</button>
                <a class="btn btn-secundario" href="sessoes.php">Voltar para sessões</a>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

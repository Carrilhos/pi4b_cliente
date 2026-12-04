<?php
// telas/nova-sessao.php: só o HTML da tela de nova sessão
// recebe da lógica (nova-sessao.php):
//   $titulo, $subtitulo, $voltar
//   $ehAdmin: true mostra o select de monitor
//   $monitores: id, nome (só para o ADMIN)
//   $disciplinas: id, codigo, nome (para o MONITOR, só as que ele atende)
//   $campos: monitorId, disciplinaId, inicio, fim, local, vagas (o que vai nos campos)
//   $errosCampos: ['campo' => 'problema'], $primeiroErro: campo com autofocus ou null
//   $erro: mensagem em cima do formulário ou null
require __DIR__ . '/../layout/cabecalho.php';
?>
<div class="estreito">
    <?php if ($erro): ?>
        <div class="aviso erro" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>

    <form method="post" action="nova-sessao.php" novalidate>
        <?php if ($ehAdmin): ?>
            <div class="campo">
                <label for="monitor">Monitor</label>
                <select id="monitor" name="monitorId"
                    <?php if (isset($errosCampos['monitorId'])): ?>aria-invalid="true" aria-describedby="monitor-erro"<?= $primeiroErro === 'monitorId' ? ' autofocus' : '' ?><?php endif; ?>>
                    <option value="">Escolha o monitor</option>
                    <?php foreach ($monitores as $monitor): ?>
                        <option value="<?= (int) $monitor['id'] ?>"<?= (int) $campos['monitorId'] === $monitor['id'] ? ' selected' : '' ?>><?= e($monitor['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errosCampos['monitorId'])): ?>
                    <p class="erro-campo" id="monitor-erro"><?= e($errosCampos['monitorId']) ?></p>
                <?php endif; ?>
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
                <p class="dica">O monitor escolhido precisa atender a disciplina.</p>
            <?php else: ?>
                <p class="dica">Só as disciplinas que você atende.</p>
            <?php endif; ?>
            <?php if (isset($errosCampos['disciplinaId'])): ?>
                <p class="erro-campo" id="disciplina-erro"><?= e($errosCampos['disciplinaId']) ?></p>
            <?php endif; ?>
        </div>

        <?php
        // início, fim, local e vagas: o mesmo pedaço da tela de edição
        $dicaVagas = '';
        require __DIR__ . '/campos-sessao.php';
        ?>

        <div class="acoes">
            <button class="btn btn-primario" type="submit">Criar sessão</button>
            <a class="btn btn-secundario" href="sessoes.php">Voltar para sessões</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

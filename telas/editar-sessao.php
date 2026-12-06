<?php
// telas/editar-sessao.php: só o HTML da tela de edição de sessão
// recebe da lógica (editar-sessao.php):
//   $titulo, $voltar
//   $sessao: a sessão da API (id, disciplinaNome, ...) ou null se não foi encontrada
//   $campos: inicio, duracaoMinutos, local, vagas (o que vai nos campos)
//   $inscritos: quantas inscrições ativas a sessão tem (o mínimo de vagas)
//   $errosCampos: ['campo' => 'problema'], $primeiroErro: campo com autofocus ou null
//   $erro: mensagem em cima do formulário ou null
require __DIR__ . '/../layout/cabecalho.php';
?>
<div class="estreito">
    <?php if ($erro): ?>
        <div class="aviso erro" role="alert"><?= e($erro) ?></div>
    <?php endif; ?>

    <?php if (!$sessao): ?>
        <p><a href="sessoes.php">Voltar para a lista de sessões</a></p>
    <?php else: ?>
        <form method="post" action="editar-sessao.php?id=<?= (int) $sessao['id'] ?>" novalidate>
            <div class="campo">
                <p class="rotulo">Disciplina</p>
                <div class="valor-fixo"><?= e($sessao['disciplinaNome']) ?></div>
                <p class="dica">A disciplina não pode ser trocada depois de criada.</p>
            </div>

            <?php
            // início, duração, local e vagas: o mesmo pedaço da tela de nova sessão
            // a duração atual serve para avisar quando ela não está mais entre as opções
            $duracaoAtual = $sessao['duracaoMinutos'];
            if ($inscritos === 0) {
                $dicaVagas = 'Nenhum aluno inscrito ainda.';
            } elseif ($inscritos === 1) {
                $dicaVagas = '1 aluno inscrito: o mínimo é 1.';
            } else {
                $dicaVagas = $inscritos . ' alunos inscritos: o mínimo é ' . $inscritos . '.';
            }
            require __DIR__ . '/campos-sessao.php';
            ?>

            <div class="acoes">
                <button class="btn btn-primario" type="submit">Salvar alterações</button>
                <a class="btn btn-secundario" href="sessao.php?id=<?= (int) $sessao['id'] ?>">Voltar sem salvar</a>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/rodape.php'; ?>

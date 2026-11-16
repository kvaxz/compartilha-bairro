<div class="conteudo estreito">
    <p class="pequeno"><a href="<?= e(url('/admin#usuarios')) ?>">Administração</a> / Usuário #<?= (int)$u['id'] ?></p>
    <div class="painel-box secao">
        <h1>Editar usuário</h1>
        <p class="sub">E-mail: <?= e($u['email']) ?> · CPF: <?= $u['cpf_final'] ? 'informado (final ' . e($u['cpf_final']) . ')' : 'não informado' ?> · Papel: <?= e($u['papel']) ?></p>
        <form method="post" action="<?= e(url('/admin/usuarios/' . $u['id'] . '/editar')) ?>" novalidate>
            <?= csrf_campo() ?>
            <div class="campo"><label for="nome">Nome</label><input id="nome" type="text" name="nome" value="<?= e(old('nome', $u['nome'])) ?>" maxlength="80" required></div>
            <div class="campo"><label for="bairro">Bairro</label><input id="bairro" type="text" name="bairro" value="<?= e(old('bairro', $u['bairro'])) ?>" maxlength="80" list="lista-bairros" autocomplete="off" required></div>
            <?php if ($u['papel'] !== 'admin'): ?>
                <div class="campo"><label class="check"><input type="checkbox" name="ativo" value="1" <?= $u['ativo'] ? 'checked' : '' ?>><span>Conta ativa</span></label></div>
            <?php endif; ?>
            <div class="linha"><button class="btn" type="submit">Salvar</button><a class="btn sec" href="<?= e(url('/admin#usuarios')) ?>">Voltar</a></div>
        </form>
    </div>
    <?php if ($u['cpf_hash']): ?>
    <form class="painel-box" method="post" action="<?= e(url('/admin/usuarios/' . $u['id'] . '/editar')) ?>" data-confirmar="Remover o CPF deste cadastro? O usuário precisará informá-lo novamente.">
        <?= csrf_campo() ?><input type="hidden" name="acao" value="limpar_cpf">
        <h2>CPF</h2><p class="sub">Use apenas se o usuário informou o número errado. O CPF completo não é guardado, então a pessoa precisará cadastrá-lo de novo.</p>
        <button class="btn perigo" type="submit">Remover CPF do cadastro</button>
    </form>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/_bairros.php'; ?>

<div class="conteudo medio">
    <h1>Minha conta</h1>
    <div class="painel-box secao">
        <h2>Dados pessoais</h2>
        <form method="post" action="<?= e(url('/conta')) ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_campo() ?>
            <div class="campo"><label for="nome">Nome de exibição</label><input id="nome" type="text" name="nome" value="<?= e(old('nome', $u['nome'])) ?>" maxlength="80" required></div>
            <div class="campo"><label for="bairro">Bairro</label><input id="bairro" type="text" name="bairro" value="<?= e(old('bairro', $u['bairro'])) ?>" maxlength="80" list="lista-bairros" autocomplete="off" required></div>
            <div class="campo"><label for="foto">Foto de perfil (opcional)</label><input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp"></div>
            <p class="ajuda">E-mail da conta: <?= e($u['email']) ?> (visível somente para você).</p>
            <button class="btn" type="submit">Salvar dados</button>
        </form>
    </div>
    <div class="painel-box secao" id="cpf">
        <h2>CPF</h2>
        <?php if ($u['cpf_hash']): ?>
            <p><span class="selo"><?= icone('check') ?> CPF informado</span> terminado em <strong><?= e($u['cpf_final']) ?></strong>. Não pode ser alterado por aqui.</p>
        <?php else: ?>
            <p class="sub">Necessário para publicar ou pedir empréstimos. O número é validado e guardado apenas como código irreversível (hash) mais os 2 últimos dígitos; ninguém, nem o administrador, consegue ver o CPF completo. Outros usuários só veem o selo "CPF informado".</p>
            <form method="post" action="<?= e(url('/conta/cpf')) ?>" novalidate>
                <?= csrf_campo() ?>
                <div class="campo"><label for="cpf-campo">CPF</label><input id="cpf-campo" type="text" name="cpf" inputmode="numeric" maxlength="14" placeholder="000.000.000-00" autocomplete="off" required></div>
                <button class="btn" type="submit">Registrar CPF</button>
            </form>
        <?php endif; ?>
    </div>
    <div class="painel-box">
        <h2>Alterar senha</h2>
        <form method="post" action="<?= e(url('/conta/senha')) ?>" novalidate>
            <?= csrf_campo() ?>
            <div class="campo"><label for="senha_atual">Senha atual</label><input id="senha_atual" type="password" name="senha_atual" required autocomplete="current-password"></div>
            <div class="campo"><label for="senha">Nova senha</label><input id="senha" type="password" name="senha" required minlength="8" maxlength="72" autocomplete="new-password"></div>
            <div class="campo"><label for="senha2">Confirmar nova senha</label><input id="senha2" type="password" name="senha2" required autocomplete="new-password"></div>
            <button class="btn" type="submit">Alterar senha</button>
        </form>
    </div>
</div>
<?php include __DIR__ . '/_bairros.php'; ?>

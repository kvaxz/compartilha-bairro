<div class="conteudo estreito">
    <div class="painel-box">
        <h1>Criar conta</h1>
        <form method="post" action="<?= e(url('/cadastro')) ?>" novalidate>
            <?= csrf_campo() ?>
            <div class="campo"><label for="nome">Nome</label><input id="nome" type="text" name="nome" value="<?= e(old('nome')) ?>" required maxlength="80" autocomplete="name"></div>
            <div class="campo"><label for="email">E-mail</label><input id="email" type="email" name="email" value="<?= e(old('email')) ?>" required maxlength="120" autocomplete="email"><p class="ajuda">Não será exibido publicamente.</p></div>
            <div class="campo"><label for="bairro">Bairro</label><input id="bairro" type="text" name="bairro" value="<?= e(old('bairro')) ?>" required maxlength="80" list="lista-bairros" autocomplete="off"></div>
            <div class="campo"><label for="senha">Senha</label><input id="senha" type="password" name="senha" required minlength="8" maxlength="72" autocomplete="new-password"><p class="ajuda">Mínimo de 8 caracteres.</p></div>
            <div class="campo"><label for="senha2">Confirmar senha</label><input id="senha2" type="password" name="senha2" required autocomplete="new-password"></div>
            <div class="campo"><label class="check"><input type="checkbox" name="termos" value="1" <?= old('termos') === '1' ? 'checked' : '' ?>><span>Li e aceito os <a href="<?= e(url('/termos')) ?>">Termos de Uso</a> e a <a href="<?= e(url('/privacidade')) ?>">Política de Privacidade</a>.</span></label></div>
            <button class="btn" type="submit">Criar conta</button>
        </form>
        <p class="pequeno" style="margin-top:1rem">Já tem conta? <a href="<?= e(url('/entrar')) ?>">Entrar</a></p>
    </div>
</div>
<?php include __DIR__ . '/_bairros.php'; ?>

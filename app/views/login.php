<div class="conteudo estreito">
    <div class="painel-box">
        <h1>Entrar</h1>
        <form method="post" action="<?= e(url('/entrar')) ?>" novalidate>
            <?= csrf_campo() ?>
            <div class="campo"><label for="email">E-mail</label><input id="email" type="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email" maxlength="120"></div>
            <div class="campo"><label for="senha">Senha</label><input id="senha" type="password" name="senha" required autocomplete="current-password"></div>
            <button class="btn" type="submit">Entrar</button>
        </form>
        <p class="pequeno" style="margin-top:1rem"><a href="<?= e(url('/esqueci')) ?>">Esqueci minha senha</a> · <a href="<?= e(url('/cadastro')) ?>">Criar conta</a></p>
    </div>
</div>

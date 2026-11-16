<div class="conteudo estreito">
    <div class="painel-box">
        <h1>Nova senha</h1>
        <form method="post" action="<?= e(url('/redefinir/' . $token)) ?>" novalidate>
            <?= csrf_campo() ?>
            <div class="campo"><label for="senha">Nova senha</label><input id="senha" type="password" name="senha" required minlength="8" maxlength="72" autocomplete="new-password"></div>
            <div class="campo"><label for="senha2">Confirmar nova senha</label><input id="senha2" type="password" name="senha2" required autocomplete="new-password"></div>
            <button class="btn" type="submit">Salvar senha</button>
        </form>
    </div>
</div>

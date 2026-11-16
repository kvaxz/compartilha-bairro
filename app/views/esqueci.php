<div class="conteudo estreito">
    <div class="painel-box">
        <h1>Recuperar senha</h1>
        <p class="sub">Informe o e-mail da conta. Como o projeto roda localmente sem serviço de e-mail, o link de redefinição é gravado no arquivo <code>storage/emails.log</code>.</p>
        <form method="post" action="<?= e(url('/esqueci')) ?>" novalidate>
            <?= csrf_campo() ?>
            <div class="campo"><label for="email">E-mail</label><input id="email" type="email" name="email" required maxlength="120" autocomplete="email"></div>
            <button class="btn" type="submit">Gerar link</button>
        </form>
    </div>
</div>

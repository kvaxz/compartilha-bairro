<div class="conteudo medio texto">
    <h1>Contato</h1>
    <?php if ($email !== ''): ?>
        <p>Dúvidas, sugestões ou pedidos relacionados aos seus dados: <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a>.</p>
    <?php else: ?>
        <p>O canal oficial de contato ainda não foi definido para esta instalação. A equipe responsável pelo projeto deve informar um e-mail na chave <code>contato_email</code> do arquivo <code>config/local.php</code>.</p>
    <?php endif; ?>
    <p>Para denunciar um anúncio ou usuário, use o link "Denunciar" na página correspondente.</p>
</div>

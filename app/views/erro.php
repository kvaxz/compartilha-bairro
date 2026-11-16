<div class="conteudo estreito">
    <div class="vazio">
        <?= icone('alerta') ?>
        <h1><?= (int)$codigo ?></h1>
        <p><?= e($msg) ?></p>
        <a class="btn" href="<?= e(url('/')) ?>">Voltar para o início</a>
    </div>
</div>

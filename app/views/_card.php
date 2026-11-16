<?php $link = url('/anuncios/' . $o['id']); ?>
<article class="card">
    <a class="card-img" href="<?= e($link) ?>" tabindex="-1" aria-hidden="true">
        <?php if ($o['foto']): ?><img src="<?= e(foto_url($o['foto'])) ?>" alt="Foto de <?= e($o['titulo']) ?>" loading="lazy"><?php else: ?><?= icone($o['icone']) ?><?php endif; ?>
    </a>
    <div class="card-corpo">
        <div class="linha">
            <span class="selo"><?= icone($o['modalidade']) ?> <?= e(rot('modalidade', $o['modalidade'])) ?></span>
            <?php if ($o['status'] !== 'disponivel'): ?><span class="selo <?= $o['status'] === 'reservado' ? 'aviso-s' : 'cinza' ?>"><?= e(rot('obj', $o['status'])) ?></span><?php endif; ?>
        </div>
        <h3><a href="<?= e($link) ?>"><?= e($o['titulo']) ?></a></h3>
        <div class="meta">
            <span><?= e($o['categoria']) ?></span>
            <span><?= e(rot('conservacao', $o['conservacao'])) ?></span>
            <span><?= icone('pino') ?> <?= e($o['bairro']) ?></span>
        </div>
    </div>
</article>

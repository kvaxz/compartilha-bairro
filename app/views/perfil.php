<div class="conteudo">
    <div class="linha" style="margin-bottom:2rem">
        <?php if ($u['foto']): ?><img class="avatar grande" src="<?= e(foto_url($u['foto'])) ?>" alt="Foto de <?= e($u['nome']) ?>"><?php else: ?><span class="avatar grande" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($u['nome'], 0, 1))) ?></span><?php endif; ?>
        <div>
            <h1 style="margin:0"><?= e($u['nome']) ?></h1>
            <p class="sub" style="margin:0"><?= icone('pino') ?> <?= e($u['bairro']) ?> · Na plataforma desde <?= e(data_br($u['criado_em'])) ?></p>
            <p style="margin:0"><?= e(estrelas($media)) ?><?= $totalAval ? ' · ' . (int)$totalAval . ' ' . ($totalAval === 1 ? 'avaliação' : 'avaliações') : '' ?></p>
        </div>
        <?php if ($proprio): ?><a class="btn sec peq" href="<?= e(url('/conta')) ?>">Editar meus dados</a>
        <?php elseif (Sessao::id()): ?><a class="pequeno" href="<?= e(url('/denunciar?usuario=' . $u['id'])) ?>"><?= icone('alerta') ?> Denunciar</a><?php endif; ?>
    </div>

    <section class="secao"><h2><?= $proprio ? 'Meus objetos publicados' : 'Objetos publicados' ?></h2>
        <?php if ($objetos): ?><div class="grade"><?php foreach ($objetos as $o) { include __DIR__ . '/_card.php'; } ?></div>
        <?php else: ?><p class="sub">Nenhum objeto publicado.</p><?php endif; ?>
    </section>

    <section class="secao"><h2>Avaliações recebidas</h2>
        <?php if (!$avaliacoes): ?><p class="sub">Ainda não há avaliações.</p><?php endif; ?>
        <?php foreach ($avaliacoes as $a): ?>
            <div class="item"><div><strong><?= (int)$a['nota'] ?>/5</strong> · <?= e($a['avaliador']) ?> · <span class="sub"><?= e(data_br($a['criado_em'])) ?></span><?php if ($a['comentario']): ?><br><?= e($a['comentario']) ?><?php endif; ?></div></div>
        <?php endforeach; ?>
    </section>

    <?php if ($proprio): ?>
    <section class="secao"><h2>Minhas solicitações</h2>
        <?php if (!$enviadas): ?><p class="sub">Você ainda não enviou solicitações.</p><?php endif; ?>
        <?php foreach ($enviadas as $s) { include __DIR__ . '/_sol.php'; } ?>
    </section>
    <section class="secao"><h2>Transações concluídas</h2>
        <?php if (!$concluidas): ?><p class="sub">Nenhuma transação concluída ainda.</p><?php endif; ?>
        <?php foreach ($concluidas as $s) { include __DIR__ . '/_sol.php'; } ?>
    </section>
    <?php endif; ?>
</div>

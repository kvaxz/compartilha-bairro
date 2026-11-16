<div class="conteudo medio">
    <h1>Conversas</h1>
    <p class="sub">Cada conversa está ligada a uma solicitação. Só os dois participantes enxergam as mensagens.</p>
    <?php if (!$conversas): ?>
        <div class="vazio"><?= icone('busca') ?><p>Você ainda não tem solicitações nem conversas.</p><a class="btn" href="<?= e(url('/anuncios')) ?>">Explorar objetos</a></div>
    <?php endif; ?>
    <?php foreach ($conversas as $c): ?>
        <div class="item">
            <div>
                <strong><?= e($c['outro']) ?></strong> <span class="sub">· <?= e($c['titulo']) ?></span>
                <div class="meta"><span class="selo cinza"><?= e(rot('sol', $c['status'])) ?></span><span><?= e(rot('modalidade', $c['modalidade'])) ?></span><span><?= e(data_br($c['ultima_em'] ?? $c['criado_em'], true)) ?></span></div>
                <div class="pequeno <?= $c['nao_lidas'] ? '' : 'sub' ?>"><?= $c['ultima'] !== null ? e(mb_strimwidth($c['ultima'], 0, 90, '…')) : 'Nenhuma mensagem ainda.' ?></div>
            </div>
            <div class="linha">
                <?php if ($c['nao_lidas']): ?><span class="contador"><?= (int)$c['nao_lidas'] ?> nova<?= $c['nao_lidas'] > 1 ? 's' : '' ?></span><?php endif; ?>
                <a class="btn peq" href="<?= e(url('/solicitacoes/' . $c['id'] . '#mensagens')) ?>">Abrir conversa</a>
            </div>
        </div>
    <?php endforeach; ?>
</div>

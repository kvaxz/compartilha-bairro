<div class="conteudo">
    <div class="linha entre"><h1>Meu painel</h1><div class="linha"><a class="btn sec" href="<?= e(url('/conversas')) ?>">Conversas</a><a class="btn" href="<?= e(url('/anuncios/novo')) ?>">Publicar objeto</a></div></div>
    <div class="numeros secao">
        <div class="numero"><strong><?= (int)$anunciosAtivos ?></strong>anúncios ativos</div>
        <div class="numero"><strong><?= count($recebidas) ?></strong>solicitações recebidas pendentes</div>
        <div class="numero"><strong><?= count($enviadas) ?></strong>solicitações enviadas em aberto</div>
        <div class="numero"><strong><?= count($emprestimos) ?></strong>empréstimos ativos comigo</div>
        <div class="numero"><strong><?= count($devolucoes) ?></strong>aguardando devolução</div>
    </div>

    <section class="secao"><h2>Solicitações recebidas</h2>
        <?php if (!$recebidas): ?><p class="sub">Nenhuma solicitação pendente.</p><?php endif; ?>
        <?php foreach ($recebidas as $s) { include __DIR__ . '/_sol.php'; } ?>
    </section>
    <section class="secao"><h2>Solicitações enviadas</h2>
        <?php if (!$enviadas): ?><p class="sub">Você não tem solicitações em aberto. <a href="<?= e(url('/anuncios')) ?>">Explorar objetos</a></p><?php endif; ?>
        <?php foreach ($enviadas as $s) { include __DIR__ . '/_sol.php'; } ?>
    </section>
    <section class="secao"><h2>Empréstimos ativos</h2>
        <?php if (!$emprestimos): ?><p class="sub">Nenhum empréstimo ativo.</p><?php endif; ?>
        <?php foreach ($emprestimos as $s) { include __DIR__ . '/_sol.php'; } ?>
    </section>
    <section class="secao"><h2>Objetos aguardando devolução</h2>
        <?php if (!$devolucoes): ?><p class="sub">Nenhum objeto seu está emprestado agora.</p><?php endif; ?>
        <?php foreach ($devolucoes as $s) { include __DIR__ . '/_sol.php'; } ?>
    </section>
    <section class="secao"><h2>Doações e trocas em andamento</h2>
        <?php if (!$andamento): ?><p class="sub">Nenhuma doação ou troca em andamento.</p><?php endif; ?>
        <?php foreach ($andamento as $s) { include __DIR__ . '/_sol.php'; } ?>
    </section>

    <section class="secao"><h2>Meus anúncios</h2>
        <?php if (!$meus): ?>
            <div class="vazio"><?= icone('caixa') ?><p>Você ainda não publicou nenhum objeto.</p><a class="btn" href="<?= e(url('/anuncios/novo')) ?>">Publicar meu primeiro objeto</a></div>
        <?php endif; ?>
        <?php foreach ($meus as $o): ?>
            <div class="item">
                <div><a href="<?= e(url('/anuncios/' . $o['id'])) ?>"><strong><?= e($o['titulo']) ?></strong></a>
                    <div class="meta"><span><?= e(rot('modalidade', $o['modalidade'])) ?></span><span><?= e($o['categoria']) ?></span><span class="selo <?= $o['status'] === 'disponivel' ? '' : 'cinza' ?>"><?= e(rot('obj', $o['status'])) ?></span></div></div>
                <div class="acoes"><a class="btn sec peq" href="<?= e(url('/anuncios/' . $o['id'] . '/editar')) ?>">Editar</a><?php include __DIR__ . '/_acoes_anuncio.php'; ?></div>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="secao"><h2>Histórico de transações</h2>
        <?php if (!$historico): ?><p class="sub">Nenhuma transação encerrada ainda.</p><?php endif; ?>
        <?php foreach ($historico as $s) { include __DIR__ . '/_sol.php'; } ?>
    </section>

    <section class="secao" id="notificacoes"><div class="linha entre"><h2>Notificações</h2>
        <?php if ($notificacoes): ?><form method="post" action="<?= e(url('/notificacoes/lidas')) ?>"><?= csrf_campo() ?><button class="btn sec peq" type="submit">Marcar como lidas</button></form><?php endif; ?></div>
        <?php if (!$notificacoes): ?><p class="sub">Sem notificações.</p><?php endif; ?>
        <?php foreach ($notificacoes as $n): ?>
            <div class="item"><div><?= $n['link'] ? '<a href="' . e(url($n['link'])) . '">' . e($n['texto']) . '</a>' : e($n['texto']) ?> <?= $n['lida'] ? '' : '<span class="selo">Nova</span>' ?><div class="pequeno sub"><?= e(data_br($n['criado_em'], true)) ?></div></div></div>
        <?php endforeach; ?>
    </section>
</div>

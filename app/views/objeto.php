<?php $logado = Sessao::id() !== null; ?>
<div class="conteudo">
    <p class="pequeno"><a href="<?= e(url('/anuncios')) ?>">Explorar</a> / <a href="<?= e(url('/anuncios?categoria=' . $o['categoria_id'])) ?>"><?= e($o['categoria']) ?></a></p>
    <div class="detalhe">
        <div>
            <div class="detalhe-img"><?php if ($o['foto']): ?><img src="<?= e(foto_url($o['foto'])) ?>" alt="Foto de <?= e($o['titulo']) ?>"><?php else: ?><?= icone($o['icone']) ?><?php endif; ?></div>
            <h2 style="margin-top:1.5rem">Descrição</h2>
            <p><?= nl2br(e($o['descricao'])) ?></p>
        </div>
        <aside>
            <div class="linha" style="margin-bottom:0.5rem">
                <span class="selo"><?= icone($o['modalidade']) ?> <?= e(rot('modalidade', $o['modalidade'])) ?></span>
                <span class="selo <?= $o['status'] === 'disponivel' ? '' : ($o['status'] === 'reservado' ? 'aviso-s' : 'cinza') ?>"><?= e(rot('obj', $o['status'])) ?></span>
            </div>
            <h1><?= e($o['titulo']) ?></h1>
            <ul class="lista-info">
                <li><span>Categoria</span><span><?= e($o['categoria']) ?></span></li>
                <li><span>Conservação</span><span><?= e(rot('conservacao', $o['conservacao'])) ?></span></li>
                <li><span>Bairro</span><span><?= e($o['bairro']) ?></span></li>
                <li><span>Publicado em</span><span><?= e(data_br($o['criado_em'])) ?></span></li>
            </ul>
            <div class="item">
                <div class="linha">
                    <?php if ($dono['foto']): ?><img class="avatar" src="<?= e(foto_url($dono['foto'])) ?>" alt=""><?php else: ?><span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($dono['nome'], 0, 1))) ?></span><?php endif; ?>
                    <div><a href="<?= e(url('/perfil/' . $dono['id'])) ?>"><strong><?= e($dono['nome']) ?></strong></a><br><span class="pequeno sub"><?= e($dono['bairro']) ?> · <?= e(estrelas($media)) ?><?= $totalAval ? ' (' . (int)$totalAval . ')' : '' ?></span></div>
                </div>
            </div>

            <div class="painel-box">
            <?php if ($meu): ?>
                <p>Este é o seu anúncio.</p>
                <div class="linha">
                    <a class="btn sec peq" href="<?= e(url('/anuncios/' . $o['id'] . '/editar')) ?>">Editar</a>
                    <?php include __DIR__ . '/_acoes_anuncio.php'; ?>
                </div>
                <?php if ($o['status'] === 'reservado'): ?><p class="ajuda">Há uma transação em andamento. Conclua ou cancele-a para alterar o status do anúncio.</p><?php endif; ?>
            <?php elseif (!$logado): ?>
                <p>Entre na sua conta para solicitar este objeto.</p>
                <a class="btn" href="<?= e(url('/entrar')) ?>">Entrar para solicitar</a>
            <?php elseif ($aberta): ?>
                <p>Você já tem uma solicitação em aberto para este objeto (<?= e(rot('sol', $aberta['status'])) ?>).</p>
                <a class="btn" href="<?= e(url('/solicitacoes/' . $aberta['id'])) ?>">Ver minha solicitação</a>
            <?php elseif ($o['status'] !== 'disponivel'): ?>
                <button class="btn" type="button" disabled>Solicitar indisponível</button>
                <p class="ajuda" role="status"><?= $o['status'] === 'reservado' ? 'Este objeto está reservado para outra pessoa no momento.' : ($o['status'] === 'indisponivel' ? 'O proprietário marcou este objeto como indisponível.' : 'Este anúncio não está ativo.') ?></p>
            <?php else: ?>
                <h2 style="font-size:1.2rem">Solicitar <?= e(mb_strtolower(rot('modalidade', $o['modalidade']))) ?></h2>
                <form method="post" action="<?= e(url('/anuncios/' . $o['id'] . '/solicitar')) ?>" novalidate>
                    <?= csrf_campo() ?>
                    <div class="campo"><label for="retirada">Data pretendida para retirada<?= $o['modalidade'] === 'emprestimo' ? '' : ' (opcional)' ?></label><input id="retirada" type="date" name="retirada" value="<?= e(old('retirada', date('Y-m-d'))) ?>" min="<?= e(date('Y-m-d')) ?>" <?= $o['modalidade'] === 'emprestimo' ? 'required' : '' ?>></div>
                    <?php if ($o['modalidade'] === 'emprestimo'): ?>
                        <div class="campo"><label for="devolucao">Data pretendida para devolução</label><input id="devolucao" type="date" name="devolucao" value="<?= e(old('devolucao')) ?>" min="<?= e(date('Y-m-d')) ?>" required><p class="ajuda">Prazo máximo de 90 dias.</p></div>
                        <div class="campo"><label class="check"><input type="checkbox" name="termo" value="1"><span>Me comprometo a cuidar do objeto, devolvê-lo na data combinada e no mesmo estado, e a avisar o proprietário caso haja qualquer problema.</span></label></div>
                    <?php elseif ($o['modalidade'] === 'troca'): ?>
                        <div class="campo"><label for="oferta">O que você oferece em troca</label><input id="oferta" type="text" name="oferta" value="<?= e(old('oferta')) ?>" maxlength="200" required></div>
                    <?php endif; ?>
                    <div class="campo"><label for="mensagem">Mensagem (opcional)</label><textarea id="mensagem" name="mensagem" maxlength="500"><?= e(old('mensagem')) ?></textarea></div>
                    <button class="btn" type="submit">Enviar solicitação</button>
                </form>
            <?php endif; ?>
            </div>
            <?php if ($logado && !$meu): ?><p class="pequeno" style="margin-top:1rem"><a href="<?= e(url('/denunciar?objeto=' . $o['id'])) ?>"><?= icone('alerta') ?> Denunciar este anúncio</a></p><?php endif; ?>
        </aside>
    </div>
    <?php if ($outros): ?>
        <section class="secao" style="margin-top:3rem"><h2>Outros objetos de <?= e(explode(' ', $dono['nome'])[0]) ?></h2>
            <div class="grade"><?php foreach ($outros as $o) { include __DIR__ . '/_card.php'; } ?></div>
        </section>
    <?php endif; ?>
</div>

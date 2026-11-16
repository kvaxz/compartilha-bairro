<?php
$st = $s['status'];
$mod = $s['modalidade'];
$outroId = $dono ? $s['solicitante_id'] : $s['proprietario_id'];
$outroNome = $dono ? $s['solicitante_nome'] : $s['proprietario_nome'];
$botoes = [];
if ($st === 'pendente' && $dono) { $botoes = ['aceitar' => ['Aceitar', ''], 'recusar' => ['Recusar', 'perigo']]; }
if ($st === 'pendente' && !$dono) { $botoes = ['cancelar' => ['Cancelar solicitação', 'perigo']]; }
if ($st === 'aceita') {
    if ($mod === 'doacao' && $dono) { $botoes['entrega'] = ['Registrar entrega', '']; }
    if ($mod === 'troca') { $botoes['confirmar_troca'] = ['Confirmar troca', '']; }
    $botoes['cancelar'] = ['Cancelar', 'perigo'];
}
if ($st === 'em_andamento') {
    if ($mod === 'emprestimo' && $dono) { $botoes['devolucao'] = ['Confirmar devolução', '']; }
    if ($mod === 'doacao' && !$dono) { $botoes['recebimento'] = ['Confirmar recebimento', '']; }
    if ($mod === 'troca' && !(int)$s[$dono ? 'conf_proprietario' : 'conf_solicitante']) { $botoes['confirmar_troca'] = ['Confirmar troca', '']; }
}
$aberta = in_array($st, ['pendente', 'aceita', 'em_andamento'], true);
$ajudas = [
    'pendente' => $dono ? 'Aceite ou recuse esta solicitação.' : 'Aguardando resposta do proprietário.',
    'aceita' => 'Solicitação aceita. Combine os detalhes pelas mensagens e registre cada etapa aqui.',
    'em_andamento' => 'Transação em andamento.',
    'concluida' => 'Transação concluída.',
    'recusada' => 'Esta solicitação foi recusada.',
    'cancelada' => 'Esta solicitação foi cancelada.',
];
?>
<div class="conteudo medio">
    <p class="pequeno"><a href="<?= e(url('/painel')) ?>">Meu painel</a> / Solicitação #<?= (int)$s['id'] ?></p>
    <div class="linha entre"><h1><?= e($s['titulo']) ?></h1><span class="linha"><?php if ($atrasada): ?><span class="selo erro-s">Atrasado</span><?php endif; ?><span class="selo"><?= e(rot('sol', $st)) ?></span></span></div>
    <?php if ($atrasada): ?><div class="aviso erro" role="alert">A data de devolução (<?= e(data_br($s['data_devolucao'])) ?>) já passou. Combine a devolução pelas mensagens.</div><?php endif; ?>
    <p class="sub" role="status"><?= e($ajudas[$st]) ?></p>
    <div class="painel-box">
        <ul class="lista-info">
            <li><span>Modalidade</span><span><?= e(rot('modalidade', $mod)) ?></span></li>
            <li><span><?= $dono ? 'Solicitante' : 'Proprietário' ?></span><span><a href="<?= e(url('/perfil/' . $outroId)) ?>"><?= e($outroNome) ?></a> (<?= e($dono ? $s['solicitante_bairro'] : $s['proprietario_bairro']) ?>)</span></li>
            <li><span>Solicitada em</span><span><?= e(data_br($s['criado_em'], true)) ?></span></li>
            <?php if ($s['data_retirada']): ?><li><span>Retirada pretendida</span><span><?= e(data_br($s['data_retirada'])) ?></span></li><?php endif; ?>
            <?php if ($s['data_devolucao']): ?><li><span>Devolução pretendida</span><span><?= e(data_br($s['data_devolucao'])) ?></span></li><?php endif; ?>
            <?php if ($s['oferta']): ?><li><span>Oferta em troca</span><span><?= e($s['oferta']) ?></span></li><?php endif; ?>
            <?php if ($s['mensagem']): ?><li><span>Mensagem inicial</span><span><?= e($s['mensagem']) ?></span></li><?php endif; ?>
            <?php if ($s['termo_aceito_em']): ?><li><span>Termo de responsabilidade</span><span>Aceito em <?= e(data_br($s['termo_aceito_em'], true)) ?></span></li><?php endif; ?>
            <?php if ($s['estado_retirada']): ?><li><span>Estado na retirada</span><span><?= e($s['estado_retirada']) ?></span></li><?php endif; ?>
            <?php if ($s['retirada_em']): ?><li><span><?= $mod === 'doacao' ? 'Entrega registrada' : 'Retirada confirmada' ?></span><span><?= e(data_br($s['retirada_em'], true)) ?></span></li><?php endif; ?>
            <?php if ($mod === 'troca' && $aberta): ?><li><span>Confirmações</span><span>Proprietário: <?= $s['conf_proprietario'] ? 'sim' : 'não' ?> · Solicitante: <?= $s['conf_solicitante'] ? 'sim' : 'não' ?></span></li><?php endif; ?>
            <?php if ($s['concluida_em']): ?><li><span>Concluída em</span><span><?= e(data_br($s['concluida_em'], true)) ?></span></li><?php endif; ?>
        </ul>
        <p><a href="<?= e(url('/anuncios/' . $s['objeto_id'])) ?>">Ver anúncio do objeto</a></p>
        <?php if ($mod === 'emprestimo' && $st === 'aceita'): ?>
            <?php if (!$dono && $s['codigo_retirada']): ?>
                <div class="codigo"><p>Seu código de retirada</p><strong><?= e(substr($s['codigo_retirada'], 0, 3) . ' ' . substr($s['codigo_retirada'], 3)) ?></strong><p class="pequeno">Mostre este código ao proprietário somente quando for pegar o objeto. Sem ele, a retirada não é registrada.</p></div>
            <?php elseif ($dono): ?>
                <form method="post" action="<?= e(url('/solicitacoes/' . $s['id'] . '/acao')) ?>" class="secao">
                    <?= csrf_campo() ?><input type="hidden" name="acao" value="retirada">
                    <h3>Registrar retirada</h3>
                    <?php if ($s['codigo_retirada']): ?><div class="campo"><label for="codigo">Código mostrado pelo solicitante</label><input id="codigo" type="text" name="codigo" inputmode="numeric" maxlength="7" autocomplete="off" required></div><?php endif; ?>
                    <div class="campo"><label for="estado">Estado do objeto na entrega (opcional)</label><textarea id="estado" name="estado" maxlength="300" placeholder="Ex.: funcionando, com maleta, arranhão leve na lateral"></textarea><p class="ajuda">Ajuda a evitar discordâncias sobre danos na devolução.</p></div>
                    <button class="btn" type="submit">Confirmar retirada</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($botoes): ?>
        <div class="linha">
            <?php foreach ($botoes as $k => [$rotulo, $classe]): ?>
                <form method="post" action="<?= e(url('/solicitacoes/' . $s['id'] . '/acao')) ?>" <?= in_array($k, ['recusar', 'cancelar'], true) ? 'data-confirmar="Confirmar esta ação?"' : '' ?>>
                    <?= csrf_campo() ?><input type="hidden" name="acao" value="<?= e($k) ?>"><button class="btn <?= e($classe) ?>" type="submit"><?= e($rotulo) ?></button>
                </form>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="painel-box" style="margin-top:1.5rem">
        <h2 style="font-size:1.1rem">Sobre <?= e($outroNome) ?></h2>
        <div class="linha">
            <span class="selo cinza">Na plataforma desde <?= e(data_br($rep['desde'])) ?></span>
            <span class="selo cinza"><?= (int)$rep['concluidas'] ?> <?= $rep['concluidas'] === 1 ? 'transação concluída' : 'transações concluídas' ?></span>
            <span class="selo cinza"><?= e(estrelas($rep['media'])) ?></span>
            <?php if ($rep['cpf']): ?><span class="selo"><?= icone('check') ?> CPF informado</span><?php else: ?><span class="selo aviso-s">CPF não informado</span><?php endif; ?>
            <?php if ($rep['concluidas'] === 0): ?><span class="selo aviso-s">Conta sem histórico</span><?php endif; ?>
        </div>
    </div>
    <?php if ($aberta): ?>
    <details class="painel-box" style="margin-top:1rem" open>
        <summary><strong>Dicas de segurança</strong></summary>
        <ul>
            <li>Combine a retirada em local público e movimentado, de preferência de dia.</li>
            <li>Não envie endereço completo, documentos ou dados bancários pelas mensagens.</li>
            <li>No empréstimo, confira o objeto junto com a pessoa e registre o estado dele na retirada.</li>
            <li>Nunca informe o código de retirada antes de estar com o proprietário.</li>
            <li>Desconfie de pressa, pedidos de pagamento ou de contato fora da plataforma. Se algo parecer errado, denuncie.</li>
        </ul>
    </details>
    <?php endif; ?>

    <section class="secao" id="mensagens" style="margin-top:2rem">
        <h2>Mensagens</h2>
        <?php if (!$mensagens): ?><p class="sub">Nenhuma mensagem ainda.</p><?php endif; ?>
        <div class="chat" id="chat">
        <?php foreach ($mensagens as $m): ?>
            <div class="msg <?= (int)$m['autor_id'] === (int)Sessao::id() ? 'minha' : '' ?>"><small><?= e($m['nome']) ?> · <?= e(data_br($m['criado_em'], true)) ?></small><?= nl2br(e($m['texto'])) ?></div>
        <?php endforeach; ?>
        </div>
        <?php if ($aberta): ?>
        <form method="post" action="<?= e(url('/solicitacoes/' . $s['id'] . '/mensagens')) ?>">
            <?= csrf_campo() ?>
            <div class="campo"><label for="texto">Nova mensagem</label><textarea id="texto" name="texto" maxlength="1000" required></textarea><p class="ajuda">Evite compartilhar endereço completo e telefone antes de confiar na outra pessoa. Combine a entrega em local público quando possível.</p></div>
            <button class="btn" type="submit">Enviar mensagem</button>
        </form>
        <?php else: ?><p class="ajuda">As mensagens estão encerradas para esta solicitação.</p><?php endif; ?>
    </section>

    <?php if ($st === 'concluida'): ?>
    <section class="secao">
        <h2>Avaliação</h2>
        <?php if ($jaAvaliou): ?><p>Você já avaliou esta transação. Obrigado!</p>
        <?php else: ?>
        <form class="painel-box" method="post" action="<?= e(url('/solicitacoes/' . $s['id'] . '/avaliar')) ?>">
            <?= csrf_campo() ?>
            <fieldset class="campo" style="border:0;padding:0;margin:0 0 1rem"><legend><strong>Como foi a experiência com <?= e($outroNome) ?>?</strong></legend>
                <div class="nota"><?php for ($i = 1; $i <= 5; $i++): ?><label><input type="radio" name="nota" value="<?= $i ?>" required> <?= $i ?></label><?php endfor; ?></div></fieldset>
            <div class="campo"><label for="comentario">Comentário (opcional)</label><textarea id="comentario" name="comentario" maxlength="500"></textarea></div>
            <button class="btn" type="submit">Enviar avaliação</button>
        </form>
        <?php endif; ?>
    </section>
    <?php endif; ?>
    <p class="pequeno"><a href="<?= e(url('/denunciar?usuario=' . $outroId)) ?>"><?= icone('alerta') ?> Denunciar <?= e($outroNome) ?></a></p>
</div>
<script>
(function () {
    var c = document.getElementById('chat');
    if (c) { c.scrollTop = c.scrollHeight; }
})();
</script>

<?php $euSou = (int)Sessao::id(); $outro = $euSou === (int)$s['proprietario_id'] ? $s['solicitante_nome'] : $s['proprietario_nome']; ?>
<div class="item">
    <div>
        <a href="<?= e(url('/solicitacoes/' . $s['id'])) ?>"><strong><?= e($s['titulo']) ?></strong></a>
        <div class="meta"><span><?= e(rot('modalidade', $s['modalidade'])) ?></span><span><?= $euSou === (int)$s['proprietario_id'] ? 'Solicitante' : 'Proprietário' ?>: <?= e($outro) ?></span><span><?= e(data_br($s['criado_em'])) ?></span><?php if ($s['modalidade'] === 'emprestimo' && $s['data_devolucao']): ?><span>Devolução prevista: <?= e(data_br($s['data_devolucao'])) ?></span><?php endif; ?></div>
    </div>
    <span class="linha"><?php if (Solicitacoes::atrasada($s)): ?><span class="selo erro-s">Atrasado</span><?php endif; ?><span class="selo <?= in_array($s['status'], ['recusada', 'cancelada'], true) ? 'cinza' : ($s['status'] === 'pendente' ? 'aviso-s' : '') ?>"><?= e(rot('sol', $s['status'])) ?></span></span>
</div>

<?php
$acoes = [];
if ($o['status'] === 'disponivel') {
    $acoes = ['pausar' => ['Pausar', 'sec'], 'indisponivel' => ['Marcar indisponível', 'sec']];
} elseif (in_array($o['status'], ['pausado', 'indisponivel'], true)) {
    $acoes = ['ativar' => ['Reativar', 'sec']];
}
if ($o['status'] !== 'reservado') {
    $acoes['arquivar'] = ['Arquivar', 'sec'];
    $acoes['excluir'] = ['Excluir', 'perigo'];
}
$confirma = ['arquivar' => 'Arquivar este anúncio? Ele deixará de aparecer no catálogo.', 'excluir' => 'Excluir este anúncio? Se já houve solicitações, ele será apenas arquivado.'];
?>
<?php foreach ($acoes as $k => [$rotulo, $classe]): ?>
    <form method="post" action="<?= e(url('/anuncios/' . $o['id'] . '/status')) ?>" <?= isset($confirma[$k]) ? 'data-confirmar="' . e($confirma[$k]) . '"' : '' ?>>
        <?= csrf_campo() ?><input type="hidden" name="acao" value="<?= e($k) ?>">
        <button class="btn peq <?= e($classe) ?>" type="submit"><?= e($rotulo) ?></button>
    </form>
<?php endforeach; ?>

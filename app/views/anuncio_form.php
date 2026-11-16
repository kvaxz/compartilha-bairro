<?php
$edit = $o !== null;
$v = fn($k, $pad = '') => old($k, $o[$k] ?? $pad);
$catSel = (int)old('categoria', $o['categoria_id'] ?? 0);
$acao = $acaoUrl ?? ($edit ? url('/anuncios/' . $o['id'] . '/editar') : url('/anuncios'));
$cancelar = $voltarUrl ?? ($edit ? url('/anuncios/' . $o['id']) : url('/painel'));
?>
<div class="conteudo medio">
    <h1><?= $edit ? 'Editar anúncio' : 'Publicar objeto' ?></h1>
    <div class="painel-box">
        <form method="post" action="<?= e($acao) ?>" enctype="multipart/form-data" novalidate>
            <?= csrf_campo() ?>
            <div class="grade-form">
                <div class="campo cheio"><label for="titulo">Título</label><input id="titulo" type="text" name="titulo" value="<?= e($v('titulo')) ?>" maxlength="100" required></div>
                <div class="campo cheio"><label for="descricao">Descrição</label><textarea id="descricao" name="descricao" maxlength="2000" required><?= e($v('descricao')) ?></textarea><p class="ajuda">Descreva o objeto, acessórios incluídos e condições de uso. Não informe endereço, telefone ou outros dados pessoais.</p></div>
                <div class="campo"><label for="categoria">Categoria</label>
                    <select id="categoria" name="categoria" required><option value="">Selecione</option>
                        <?php foreach ($categorias as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $catSel === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="campo"><label for="conservacao">Estado de conservação</label>
                    <select id="conservacao" name="conservacao" required><option value="">Selecione</option>
                        <?php foreach (ROTULOS['conservacao'] as $k => $r): ?><option value="<?= e($k) ?>" <?= $v('conservacao') === $k ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="campo"><label for="modalidade">Modalidade</label>
                    <select id="modalidade" name="modalidade" required><option value="">Selecione</option>
                        <?php foreach (ROTULOS['modalidade'] as $k => $r): ?><option value="<?= e($k) ?>" <?= $v('modalidade') === $k ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="campo"><label for="bairro">Bairro</label><input id="bairro" type="text" name="bairro" value="<?= e($v('bairro', Sessao::usuario()['bairro'])) ?>" maxlength="80" list="lista-bairros" autocomplete="off" required></div>
                <div class="campo cheio"><label for="foto">Foto do objeto<?= $edit ? ' (envie outra para substituir)' : '' ?></label><input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp"><p class="ajuda">JPG, PNG ou WebP, até <?= e(round($GLOBALS['config']['upload_max'] / 1048576, 1)) ?> MB.</p>
                    <?php if ($edit && $o['foto']): ?><img id="previa" src="<?= e(foto_url($o['foto'])) ?>" alt="Foto atual do anúncio" style="max-width:14rem;margin-top:0.5rem;border-radius:0.5rem"><?php else: ?><img id="previa" alt="Pré-visualização da foto" hidden style="max-width:14rem;margin-top:0.5rem;border-radius:0.5rem"><?php endif; ?></div>
            </div>
            <div class="linha"><button class="btn" type="submit"><?= $edit ? 'Salvar alterações' : 'Publicar' ?></button><a class="btn sec" href="<?= e($cancelar) ?>">Cancelar</a></div>
        </form>
    </div>
</div>
<script>
document.getElementById('foto').addEventListener('change', function (ev) {
    var p = document.getElementById('previa'), a = ev.target.files[0];
    if (a && a.type.indexOf('image/') === 0) { p.src = URL.createObjectURL(a); p.hidden = false; }
});
</script>
<?php include __DIR__ . '/_bairros.php'; ?>

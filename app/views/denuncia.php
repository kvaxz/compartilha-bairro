<div class="conteudo estreito">
    <div class="painel-box">
        <h1>Denunciar</h1>
        <p class="sub">Denunciando: <strong><?= $obj ? 'anúncio "' . e($obj['titulo']) . '"' : 'usuário ' . e($usr['nome']) ?></strong></p>
        <form method="post" action="<?= e(url('/denunciar')) ?>" novalidate>
            <?= csrf_campo() ?>
            <?php if ($objId): ?><input type="hidden" name="objeto" value="<?= (int)$objId ?>"><?php endif; ?>
            <?php if ($usrId): ?><input type="hidden" name="usuario" value="<?= (int)$usrId ?>"><?php endif; ?>
            <div class="campo"><label for="tipo">Motivo</label>
                <select id="tipo" name="tipo" required><option value="">Selecione</option>
                    <?php foreach (ROTULOS['denuncia'] as $k => $r): ?><option value="<?= e($k) ?>" <?= old('tipo') === $k ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?>
                </select></div>
            <div class="campo"><label for="descricao">O que aconteceu?</label><textarea id="descricao" name="descricao" maxlength="1000" required><?= e(old('descricao')) ?></textarea></div>
            <button class="btn" type="submit">Enviar denúncia</button>
        </form>
    </div>
</div>

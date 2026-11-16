<div class="conteudo">
    <h1>Explorar objetos</h1>
    <form class="filtros" method="get" action="<?= e(url('/anuncios')) ?>" role="search">
        <div class="campo"><label for="q">Buscar</label><input id="q" type="search" name="q" value="<?= e($f['q']) ?>" maxlength="100" placeholder="Nome ou descrição"></div>
        <div class="campo"><label for="categoria">Categoria</label>
            <select id="categoria" name="categoria"><option value="">Todas</option>
                <?php foreach ($categorias as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $f['categoria'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['nome']) ?></option><?php endforeach; ?>
            </select></div>
        <div class="campo"><label for="modalidade">Modalidade</label>
            <select id="modalidade" name="modalidade"><option value="">Todas</option>
                <?php foreach (ROTULOS['modalidade'] as $k => $v): ?><option value="<?= e($k) ?>" <?= $f['modalidade'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
            </select></div>
        <div class="campo"><label for="bairro">Bairro</label><input id="bairro" type="text" name="bairro" value="<?= e($f['bairro']) ?>" maxlength="80" list="lista-bairros" autocomplete="off"></div>
        <div class="campo"><label for="disp">Disponibilidade</label>
            <select id="disp" name="disp"><option value="disponivel" <?= $f['disponivel'] ? 'selected' : '' ?>>Somente disponíveis</option><option value="todos" <?= !$f['disponivel'] ? 'selected' : '' ?>>Todos</option></select></div>
        <div class="campo"><button class="btn" type="submit"><?= icone('busca') ?> Filtrar</button></div>
    </form>
    <p class="sub" role="status"><?= (int)$total ?> <?= $total === 1 ? 'resultado' : 'resultados' ?></p>
    <?php if ($itens): ?>
        <div class="grade"><?php foreach ($itens as $o) { include __DIR__ . '/_card.php'; } ?></div>
        <?php if ($paginas > 1): ?>
        <nav class="paginacao" aria-label="Paginação">
            <?php if ($pagina > 1): ?><a class="btn sec peq" href="<?= e(url('/anuncios?' . http_build_query($query + ['pagina' => $pagina - 1]))) ?>">Anterior</a><?php endif; ?>
            <span>Página <?= (int)$pagina ?> de <?= (int)$paginas ?></span>
            <?php if ($pagina < $paginas): ?><a class="btn sec peq" href="<?= e(url('/anuncios?' . http_build_query($query + ['pagina' => $pagina + 1]))) ?>">Próxima</a><?php endif; ?>
        </nav>
        <?php endif; ?>
    <?php else: ?>
        <div class="vazio">
            <?= icone('busca') ?>
            <h3>Nenhum objeto encontrado</h3>
            <p>Tente remover filtros ou buscar por outro termo.</p>
            <a class="btn sec" href="<?= e(url('/anuncios')) ?>">Limpar filtros</a>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/_bairros.php'; ?>

<section class="hero">
    <div class="hero-int">
        <h1>Empreste, doe e troque com quem mora perto de você</h1>
        <p class="lead">Do furadeira ao livro de estudo: dê mais uso ao que já existe no seu bairro e conheça seus vizinhos.</p>
        <form class="busca" action="<?= e(url('/anuncios')) ?>" method="get" role="search">
            <label class="sr" for="q-home">Buscar objetos</label>
            <input id="q-home" type="search" name="q" maxlength="100" placeholder="O que você procura? Ex.: furadeira, escada, livro">
            <button class="btn" type="submit"><?= icone('busca') ?> Buscar</button>
        </form>
        <div class="linha">
            <a class="btn" href="<?= e(url('/anuncios')) ?>">Explorar objetos</a>
            <a class="btn sec" href="<?= e(url('/anuncios/novo')) ?>">Publicar um anúncio</a>
        </div>
    </div>
</section>
<div class="conteudo">
    <section class="secao" aria-labelledby="h-cat">
        <h2 id="h-cat">Categorias</h2>
        <div class="cats">
            <?php foreach ($categorias as $c): ?>
                <a class="cat" href="<?= e(url('/anuncios?categoria=' . $c['id'])) ?>"><?= icone($c['icone']) ?><strong><?= e($c['nome']) ?></strong><span class="pequeno sub"><?= (int)$c['total'] ?> <?= $c['total'] == 1 ? 'anúncio' : 'anúncios' ?></span></a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="secao" aria-labelledby="h-rec">
        <div class="linha entre"><h2 id="h-rec">Anúncios disponíveis</h2><a href="<?= e(url('/anuncios')) ?>">Ver todos</a></div>
        <?php if ($anuncios): ?>
            <div class="grade"><?php foreach ($anuncios as $o) { include __DIR__ . '/_card.php'; } ?></div>
        <?php else: ?>
            <div class="vazio">
                <?= icone('caixa') ?>
                <h3>Ainda não há objetos anunciados</h3>
                <p>Seja a primeira pessoa a compartilhar algo com a vizinhança.</p>
                <a class="btn" href="<?= e(url('/anuncios/novo')) ?>">Publicar o primeiro objeto</a>
            </div>
        <?php endif; ?>
    </section>

    <section class="secao" id="como-funciona" aria-labelledby="h-como">
        <h2 id="h-como">Como funciona</h2>
        <div class="passos">
            <div class="passo"><h3>Crie sua conta</h3><p>Cadastre-se informando seu bairro. Seu e-mail e endereço nunca aparecem publicamente.</p></div>
            <div class="passo"><h3>Publique ou procure</h3><p>Anuncie o que pode emprestar, doar ou trocar, ou busque o que precisa por categoria e bairro.</p></div>
            <div class="passo"><h3>Solicite e combine</h3><p>Envie uma solicitação, converse pelas mensagens da própria solicitação e combine a entrega com segurança.</p></div>
            <div class="passo"><h3>Conclua e avalie</h3><p>Confirme retirada, devolução ou entrega e deixe uma avaliação para fortalecer a confiança na comunidade.</p></div>
        </div>
    </section>

    <section class="secao" aria-labelledby="h-imp">
        <h2 id="h-imp">Impacto que queremos acompanhar</h2>
        <p class="sub medio">Compartilhar pode prolongar a vida útil dos objetos e reduzir compras desnecessárias. A plataforma não afirma resultados ambientais: ela registra a atividade abaixo para que o efeito possa ser avaliado depois, com método adequado.</p>
        <div class="numeros">
            <div class="numero"><strong><?= (int)$ind['moradores'] ?></strong>moradores cadastrados</div>
            <div class="numero"><strong><?= (int)$ind['objetos'] ?></strong>objetos anunciados e em uso</div>
            <div class="numero"><strong><?= (int)$ind['concluidas'] ?></strong>compartilhamentos concluídos</div>
        </div>
    </section>
</div>

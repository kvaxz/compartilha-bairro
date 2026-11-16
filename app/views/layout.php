<?php
$u = Sessao::usuario();
$naoLidas = $u ? Notificacoes::naoLidas((int)$u['id']) : 0;
$msgsNovas = $u ? Mensagens::naoLidas((int)$u['id']) : 0;
$tituloPagina = str_contains($titulo, 'Compartilha Bairro') ? $titulo : $titulo . ' | Compartilha Bairro';
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($tituloPagina) ?></title>
<meta name="description" content="Plataforma para emprestar, doar e trocar objetos com os vizinhos do seu bairro.">
<link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>">
</head>
<body>
<a class="pular" href="#conteudo">Ir para o conteúdo</a>
<svg class="sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
<symbol id="i-folha" viewBox="0 0 24 24"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.5 19 2c1 2 2 4.2 2 8 0 5.5-4.8 10-10 10Z"/><path d="M2 21c0-3 1.9-5.5 6-7.5"/></symbol>
<symbol id="i-ferramenta" viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.8-3.8a6 6 0 0 1-7.9 7.9l-6.9 6.9a2.1 2.1 0 0 1-3-3l6.9-6.9a6 6 0 0 1 7.9-7.9z"/></symbol>
<symbol id="i-livro" viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></symbol>
<symbol id="i-jogo" viewBox="0 0 24 24"><path d="M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M8 8h.01M16 8h.01M8 16h.01M16 16h.01M12 12h.01"/></symbol>
<symbol id="i-casa" viewBox="0 0 24 24"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></symbol>
<symbol id="i-barraca" viewBox="0 0 24 24"><path d="M3 20 12 4l9 16z"/><path d="M12 4v16"/></symbol>
<symbol id="i-caixa" viewBox="0 0 24 24"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/></symbol>
<symbol id="i-busca" viewBox="0 0 24 24"><path d="M21 21l-4.3-4.3"/><circle cx="11" cy="11" r="7"/></symbol>
<symbol id="i-sino" viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></symbol>
<symbol id="i-usuario" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></symbol>
<symbol id="i-pino" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></symbol>
<symbol id="i-troca" viewBox="0 0 24 24"><path d="M17 3l4 4-4 4"/><path d="M3 11V9a2 2 0 0 1 2-2h16"/><path d="M7 21l-4-4 4-4"/><path d="M21 13v2a2 2 0 0 1-2 2H3"/></symbol>
<symbol id="i-doacao" viewBox="0 0 24 24"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></symbol>
<symbol id="i-emprestimo" viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></symbol>
<symbol id="i-alerta" viewBox="0 0 24 24"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></symbol>
<symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></symbol>
</svg>
<header class="topo">
    <div class="topo-int">
        <a class="logo" href="<?= e(url('/')) ?>"><?= icone('folha') ?> Compartilha Bairro</a>
        <button class="menu-btn" type="button" aria-expanded="false" aria-controls="nav" id="menu-btn"><?= icone('menu') ?><span class="sr">Menu</span></button>
        <nav class="nav" id="nav" aria-label="Principal">
            <a href="<?= e(url('/anuncios')) ?>">Explorar</a>
            <a href="<?= e(url('/#como-funciona')) ?>">Como funciona</a>
            <a href="<?= e(url('/anuncios/novo')) ?>">Publicar objeto</a>
            <?php if ($u): ?>
                <a href="<?= e(url('/painel')) ?>">Meu painel</a>
                <a href="<?= e(url('/conversas')) ?>">Conversas<?php if ($msgsNovas): ?><span class="contador" aria-label="<?= (int)$msgsNovas ?> mensagens não lidas"><?= (int)$msgsNovas ?></span><?php endif; ?></a>
                <a class="sino" href="<?= e(url('/painel#notificacoes')) ?>" aria-label="Notificações<?= $naoLidas ? ", $naoLidas não lidas" : '' ?>"><?= icone('sino') ?><?php if ($naoLidas): ?><span class="contador"><?= (int)$naoLidas ?></span><?php endif; ?></a>
                <a href="<?= e(url('/perfil/' . $u['id'])) ?>"><?= icone('usuario') ?> <?= e(explode(' ', $u['nome'])[0]) ?></a>
                <?php if ($u['papel'] === 'admin'): ?><a href="<?= e(url('/admin')) ?>">Administração</a><?php endif; ?>
                <form method="post" action="<?= e(url('/sair')) ?>"><?= csrf_campo() ?><button class="link" type="submit">Sair</button></form>
            <?php else: ?>
                <a href="<?= e(url('/entrar')) ?>">Entrar</a>
                <a class="btn" href="<?= e(url('/cadastro')) ?>">Criar conta</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<?php $flashes = Sessao::flashes(); if ($flashes): ?>
<div class="avisos">
<?php foreach ($flashes as [$tipo, $msg]): ?>
    <div class="aviso <?= $tipo === 'ok' ? 'ok' : 'erro' ?>" role="<?= $tipo === 'ok' ? 'status' : 'alert' ?>"><?= e($msg) ?></div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<main id="conteudo">
<?= $conteudo ?>
</main>
<footer class="rodape">
    <div class="rodape-int">
        <div>
            <p><strong><?= icone('folha') ?> Compartilha Bairro</strong></p>
            <p>Plataforma para emprestar, doar e trocar objetos entre moradores.</p>
        </div>
        <div>
            <h2>Plataforma</h2>
            <ul>
                <li><a href="<?= e(url('/anuncios')) ?>">Explorar objetos</a></li>
                <li><a href="<?= e(url('/anuncios/novo')) ?>">Publicar um objeto</a></li>
            </ul>
        </div>
        <div>
            <h2>Institucional</h2>
            <ul>
                <li><a href="<?= e(url('/termos')) ?>">Termos de Uso</a></li>
                <li><a href="<?= e(url('/privacidade')) ?>">Política de Privacidade</a></li>
                <li><a href="<?= e(url('/contato')) ?>">Contato</a></li>
            </ul>
        </div>
    </div>
</footer>
<script>
(function () {
    var b = document.getElementById('menu-btn'), n = document.getElementById('nav');
    b.addEventListener('click', function () {
        var aberto = n.classList.toggle('aberto');
        b.setAttribute('aria-expanded', aberto ? 'true' : 'false');
    });
    document.querySelectorAll('form[data-confirmar]').forEach(function (f) {
        f.addEventListener('submit', function (ev) {
            if (!window.confirm(f.getAttribute('data-confirmar'))) { ev.preventDefault(); }
        });
    });
})();
</script>
</body>
</html>

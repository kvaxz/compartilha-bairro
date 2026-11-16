<?php
return function (Rota $r): void {
    $r->add('GET', '/', 'HomeCtl@inicio');
    $r->add('GET', '/anuncios', 'AnunciosCtl@lista');
    $r->add('GET', '/anuncios/novo', 'AnunciosCtl@novo', ['login']);
    $r->add('POST', '/anuncios', 'AnunciosCtl@salvar', ['login']);
    $r->add('GET', '/anuncios/{id}', 'AnunciosCtl@ver');
    $r->add('GET', '/anuncios/{id}/editar', 'AnunciosCtl@editar', ['login']);
    $r->add('POST', '/anuncios/{id}/editar', 'AnunciosCtl@atualizar', ['login']);
    $r->add('POST', '/anuncios/{id}/status', 'AnunciosCtl@status', ['login']);
    $r->add('POST', '/anuncios/{id}/solicitar', 'SolicitacoesCtl@criar', ['login']);

    $r->add('GET', '/solicitacoes/{id}', 'SolicitacoesCtl@ver', ['login']);
    $r->add('POST', '/solicitacoes/{id}/acao', 'SolicitacoesCtl@acao', ['login']);
    $r->add('POST', '/solicitacoes/{id}/mensagens', 'SolicitacoesCtl@mensagem', ['login']);
    $r->add('POST', '/solicitacoes/{id}/avaliar', 'SolicitacoesCtl@avaliar', ['login']);
    $r->add('GET', '/conversas', 'SolicitacoesCtl@conversas', ['login']);

    $r->add('GET', '/painel', 'PainelCtl@inicio', ['login']);
    $r->add('POST', '/notificacoes/lidas', 'PainelCtl@lerNotificacoes', ['login']);

    $r->add('GET', '/entrar', 'AuthCtl@formLogin', ['visitante']);
    $r->add('POST', '/entrar', 'AuthCtl@login', ['visitante']);
    $r->add('GET', '/cadastro', 'AuthCtl@formCadastro', ['visitante']);
    $r->add('POST', '/cadastro', 'AuthCtl@cadastro', ['visitante']);
    $r->add('POST', '/sair', 'AuthCtl@sair');
    $r->add('GET', '/esqueci', 'AuthCtl@formEsqueci', ['visitante']);
    $r->add('POST', '/esqueci', 'AuthCtl@esqueci', ['visitante']);
    $r->add('GET', '/redefinir/{token}', 'AuthCtl@formRedefinir', ['visitante']);
    $r->add('POST', '/redefinir/{token}', 'AuthCtl@redefinir', ['visitante']);

    $r->add('GET', '/perfil/{id}', 'PerfilCtl@ver');
    $r->add('GET', '/conta', 'PerfilCtl@conta', ['login']);
    $r->add('POST', '/conta', 'PerfilCtl@atualizar', ['login']);
    $r->add('POST', '/conta/senha', 'PerfilCtl@senha', ['login']);
    $r->add('POST', '/conta/cpf', 'PerfilCtl@cpf', ['login']);

    $r->add('GET', '/denunciar', 'DenunciasCtl@form', ['login']);
    $r->add('POST', '/denunciar', 'DenunciasCtl@enviar', ['login']);

    $r->add('GET', '/admin', 'AdminCtl@inicio', ['admin']);
    $r->add('POST', '/admin/denuncias/{id}', 'AdminCtl@denuncia', ['admin']);
    $r->add('POST', '/admin/objetos/{id}/remover', 'AdminCtl@removerObjeto', ['admin']);
    $r->add('POST', '/admin/usuarios/{id}/ativo', 'AdminCtl@usuarioAtivo', ['admin']);
    $r->add('GET', '/admin/anuncios/{id}/editar', 'AdminCtl@editarAnuncio', ['admin']);
    $r->add('POST', '/admin/anuncios/{id}/editar', 'AdminCtl@salvarAnuncio', ['admin']);
    $r->add('POST', '/admin/anuncios/{id}/status', 'AdminCtl@statusAnuncio', ['admin']);
    $r->add('POST', '/admin/anuncios/{id}/excluir', 'AdminCtl@excluirAnuncio', ['admin']);
    $r->add('GET', '/admin/usuarios/{id}/editar', 'AdminCtl@editarUsuario', ['admin']);
    $r->add('POST', '/admin/usuarios/{id}/editar', 'AdminCtl@salvarUsuario', ['admin']);
    $r->add('POST', '/admin/categorias', 'AdminCtl@categoriaCriar', ['admin']);
    $r->add('POST', '/admin/categorias/{id}', 'AdminCtl@categoriaRenomear', ['admin']);

    $r->add('GET', '/termos', 'PaginasCtl@termos');
    $r->add('GET', '/privacidade', 'PaginasCtl@privacidade');
    $r->add('GET', '/contato', 'PaginasCtl@contato');
};

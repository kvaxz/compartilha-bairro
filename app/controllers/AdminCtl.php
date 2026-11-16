<?php
class AdminCtl extends AnunciosCtl
{
    public function inicio(): void
    {
        Visao::render('admin', [
            'titulo' => 'Administração',
            'ind' => Indicadores::admin(),
            'denuncias' => Denuncias::listar('aberta'),
            'q' => mb_substr(consulta('q'), 0, 80),
            'objetos' => Objetos::admin(mb_substr(consulta('q'), 0, 80), 40),
            'usuarios' => Usuarios::listar(mb_substr(consulta('q'), 0, 80), 50),
            'categorias' => Categorias::comContagem(),
        ]);
    }

    public function denuncia(string $id): void
    {
        $d = Denuncias::achar((int)$id);
        if (!$d) {
            nao_encontrado();
        }
        $acao = post('acao');
        switch ($acao) {
            case 'analisada':
            case 'arquivada':
                Denuncias::mudarStatus((int)$id, $acao);
                $msg = 'Denúncia atualizada.';
                break;
            case 'remover_anuncio':
                if ($d['objeto_id'] && Objetos::moderar((int)$d['objeto_id'])) {
                    Denuncias::mudarStatus((int)$id, 'analisada');
                    $msg = 'Anúncio desativado e denúncia marcada como analisada.';
                    break;
                }
                $this->voltar('/admin', 'Não há anúncio vinculado a esta denúncia.');
            case 'desativar_usuario':
                if ($d['usuario_id']) {
                    Usuarios::definirAtivo((int)$d['usuario_id'], false);
                    Denuncias::mudarStatus((int)$id, 'analisada');
                    $msg = 'Usuário desativado (contas administrativas não são afetadas) e denúncia analisada.';
                    break;
                }
                $this->voltar('/admin', 'Não há usuário vinculado a esta denúncia.');
            default:
                $this->voltar('/admin', 'Ação inválida.');
        }
        $this->sucesso('/admin', $msg);
    }

    public function removerObjeto(string $id): void
    {
        $this->sucesso('/admin', Objetos::moderar((int)$id) ? 'Anúncio desativado.' : 'Anúncio não encontrado.');
    }

    public function usuarioAtivo(string $id): void
    {
        $u = Usuarios::achar((int)$id);
        if (!$u || $u['papel'] === 'admin' || (int)$u['id'] === Sessao::id()) {
            $this->voltar('/admin', 'Esta conta não pode ser alterada aqui.');
        }
        Usuarios::definirAtivo((int)$id, post('valor') === '1');
        $this->sucesso('/admin', 'Usuário atualizado.');
    }

    public function editarAnuncio(string $id): void
    {
        $o = Objetos::achar((int)$id);
        if (!$o) {
            nao_encontrado();
        }
        Visao::render('anuncio_form', ['titulo' => 'Editar anúncio (administração)', 'o' => $o, 'categorias' => Categorias::todas(), 'acaoUrl' => url('/admin/anuncios/' . $o['id'] . '/editar'), 'voltarUrl' => url('/admin')]);
    }

    public function salvarAnuncio(string $id): void
    {
        $o = Objetos::achar((int)$id);
        if (!$o) {
            nao_encontrado();
        }
        [$d, $erros] = $this->validar();
        [$okFoto, $foto] = Upload::salvar($_FILES['foto'] ?? null, 'objetos');
        if (!$okFoto) {
            $erros[] = $foto;
        }
        if ($erros) {
            if ($okFoto) {
                Upload::apagar($foto);
            }
            $this->voltar('/admin/anuncios/' . (int)$id . '/editar', $erros);
        }
        Objetos::atualizar((int)$o['id'], $d, $foto);
        if ($foto) {
            Upload::apagar($o['foto']);
        }
        $this->sucesso('/admin#anuncios', 'Anúncio atualizado.');
    }

    public function statusAnuncio(string $id): void
    {
        [$ok, $msg] = Objetos::adminStatus((int)$id, post('status'));
        Sessao::flash($ok ? 'ok' : 'erro', $msg);
        redirecionar('/admin#anuncios');
    }

    public function excluirAnuncio(string $id): void
    {
        [$ok, $msg] = Objetos::excluirAdmin((int)$id);
        Sessao::flash($ok ? 'ok' : 'erro', $msg);
        redirecionar('/admin#anuncios');
    }

    public function editarUsuario(string $id): void
    {
        $u = Usuarios::achar((int)$id);
        if (!$u) {
            nao_encontrado();
        }
        Visao::render('admin_usuario', ['titulo' => 'Editar usuário', 'u' => $u]);
    }

    public function salvarUsuario(string $id): void
    {
        $u = Usuarios::achar((int)$id);
        if (!$u) {
            nao_encontrado();
        }
        if (post('acao') === 'limpar_cpf') {
            Usuarios::limparCpf((int)$id);
            $this->sucesso('/admin/usuarios/' . (int)$id . '/editar', 'CPF removido do cadastro.');
        }
        $nome = post('nome');
        $bairro = post('bairro');
        $erros = [];
        if (!$this->tamanho($nome, 2, 80)) {
            $erros[] = 'Informe o nome (de 2 a 80 caracteres).';
        }
        if (!$this->tamanho($bairro, 2, 80)) {
            $erros[] = 'Informe o bairro (de 2 a 80 caracteres).';
        }
        if ($erros) {
            $this->voltar('/admin/usuarios/' . (int)$id . '/editar', $erros);
        }
        $ativo = post('ativo') === '1';
        if ((int)$u['id'] === Sessao::id()) {
            $ativo = true;
        }
        Usuarios::atualizarAdmin((int)$id, $nome, $bairro, $ativo);
        $this->sucesso('/admin#usuarios', 'Usuário atualizado.');
    }

    public function categoriaCriar(): void
    {
        $nome = post('nome');
        $icone = post('icone');
        if (!$this->tamanho($nome, 2, 60) || !in_array($icone, ['ferramenta', 'livro', 'jogo', 'casa', 'folha', 'barraca', 'caixa'], true)) {
            $this->voltar('/admin#categorias', 'Informe um nome (2 a 60 caracteres) e um ícone válido.');
        }
        [$ok, $msg] = Categorias::criar($nome, $icone);
        Sessao::flash($ok ? 'ok' : 'erro', $msg);
        redirecionar('/admin#categorias');
    }

    public function categoriaRenomear(string $id): void
    {
        if (!$this->tamanho(post('nome'), 2, 60)) {
            $this->voltar('/admin#categorias', 'O nome deve ter de 2 a 60 caracteres.');
        }
        [$ok, $msg] = Categorias::renomear((int)$id, post('nome'));
        Sessao::flash($ok ? 'ok' : 'erro', $msg);
        redirecionar('/admin#categorias');
    }
}

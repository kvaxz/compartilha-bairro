<?php
class AnunciosCtl extends Ctl
{
    public function lista(): void
    {
        $f = [
            'q' => mb_substr(consulta('q'), 0, 100),
            'categoria' => (int)consulta('categoria'),
            'modalidade' => consulta('modalidade'),
            'bairro' => mb_substr(consulta('bairro'), 0, 80),
            'disponivel' => consulta('disp', 'disponivel') !== 'todos',
        ];
        $pagina = max(1, (int)consulta('pagina', '1'));
        $por = 12;
        [$itens, $total] = Objetos::buscar($f, $pagina, $por);
        $query = array_filter(['q' => $f['q'], 'categoria' => $f['categoria'] ?: '', 'modalidade' => $f['modalidade'], 'bairro' => $f['bairro'], 'disp' => $f['disponivel'] ? '' : 'todos'], fn($v) => $v !== '');
        Visao::render('lista', [
            'titulo' => 'Explorar objetos',
            'itens' => $itens,
            'total' => $total,
            'pagina' => $pagina,
            'paginas' => max(1, (int)ceil($total / $por)),
            'f' => $f,
            'query' => $query,
            'categorias' => Categorias::todas(),
        ]);
    }

    public function ver(string $id): void
    {
        $o = Objetos::achar((int)$id);
        if (!$o) {
            nao_encontrado();
        }
        $uid = Sessao::id();
        $meu = $uid === (int)$o['usuario_id'];
        $dono = Usuarios::publico((int)$o['usuario_id']);
        if (!$meu && !Sessao::admin() && (in_array($o['status'], ['pausado', 'arquivado', 'removido'], true) || !$dono['ativo'])) {
            nao_encontrado();
        }
        [$media, $totalAval] = Avaliacoes::media((int)$o['usuario_id']);
        Visao::render('objeto', [
            'titulo' => $o['titulo'],
            'o' => $o,
            'dono' => $dono,
            'meu' => $meu,
            'media' => $media,
            'totalAval' => $totalAval,
            'outros' => Objetos::outrosDoDono((int)$o['usuario_id'], (int)$o['id']),
            'aberta' => $uid ? Solicitacoes::abertaDoUsuario((int)$o['id'], $uid) : null,
        ]);
    }

    public function novo(): void
    {
        Visao::render('anuncio_form', ['titulo' => 'Publicar objeto', 'o' => null, 'categorias' => Categorias::todas()]);
    }

    protected function validar(): array
    {
        $d = [
            'titulo' => post('titulo'),
            'descricao' => post('descricao'),
            'categoria' => (int)post('categoria'),
            'conservacao' => post('conservacao'),
            'modalidade' => post('modalidade'),
            'bairro' => post('bairro'),
        ];
        $erros = [];
        if (!$this->tamanho($d['titulo'], 3, 100)) {
            $erros[] = 'O título deve ter de 3 a 100 caracteres.';
        }
        if (!$this->tamanho($d['descricao'], 10, 2000)) {
            $erros[] = 'A descrição deve ter de 10 a 2000 caracteres.';
        }
        if (!Categorias::existe($d['categoria'])) {
            $erros[] = 'Escolha uma categoria válida.';
        }
        if (!isset(ROTULOS['conservacao'][$d['conservacao']])) {
            $erros[] = 'Escolha o estado de conservação.';
        }
        if (!isset(ROTULOS['modalidade'][$d['modalidade']])) {
            $erros[] = 'Escolha a modalidade de compartilhamento.';
        }
        if (!$this->tamanho($d['bairro'], 2, 80)) {
            $erros[] = 'Informe o bairro (de 2 a 80 caracteres).';
        }
        return [$d, $erros];
    }

    public function salvar(): void
    {
        [$d, $erros] = $this->validar();
        if ($d['modalidade'] === 'emprestimo') {
            $this->exigeCpf('Para publicar um empréstimo, informe seu CPF. Ele aumenta a confiança de quem vai pegar o objeto.');
        }
        [$okFoto, $foto] = Upload::salvar($_FILES['foto'] ?? null, 'objetos');
        if (!$okFoto) {
            $erros[] = $foto;
        }
        if ($erros) {
            if ($okFoto) {
                Upload::apagar($foto);
            }
            $this->voltar('/anuncios/novo', $erros);
        }
        $id = Objetos::criar((int)Sessao::id(), $d, $foto);
        $this->sucesso('/anuncios/' . $id, 'Anúncio publicado!');
    }

    private function meu(string $id): array
    {
        $o = Objetos::achar((int)$id);
        if (!$o || (int)$o['usuario_id'] !== Sessao::id() || $o['status'] === 'removido') {
            nao_encontrado();
        }
        return $o;
    }

    public function editar(string $id): void
    {
        $o = $this->meu($id);
        Visao::render('anuncio_form', ['titulo' => 'Editar anúncio', 'o' => $o, 'categorias' => Categorias::todas()]);
    }

    public function atualizar(string $id): void
    {
        $o = $this->meu($id);
        if (Objetos::temReservaAtiva((int)$o['id']) && post('modalidade') !== $o['modalidade']) {
            $this->voltar("/anuncios/$id/editar", 'Não é possível mudar a modalidade durante uma transação em andamento.');
        }
        [$d, $erros] = $this->validar();
        if ($d['modalidade'] === 'emprestimo') {
            $this->exigeCpf('Para publicar um empréstimo, informe seu CPF. Ele aumenta a confiança de quem vai pegar o objeto.');
        }
        [$okFoto, $foto] = Upload::salvar($_FILES['foto'] ?? null, 'objetos');
        if (!$okFoto) {
            $erros[] = $foto;
        }
        if ($erros) {
            if ($okFoto) {
                Upload::apagar($foto);
            }
            $this->voltar("/anuncios/$id/editar", $erros);
        }
        Objetos::atualizar((int)$o['id'], $d, $foto);
        if ($foto) {
            Upload::apagar($o['foto']);
        }
        $this->sucesso('/anuncios/' . $id, 'Anúncio atualizado.');
    }

    public function status(string $id): void
    {
        [$ok, $msg] = Objetos::mudarStatus((int)$id, (int)Sessao::id(), post('acao'));
        Sessao::flash($ok ? 'ok' : 'erro', $msg);
        redirecionar('/painel');
    }
}

<?php
class PerfilCtl extends Ctl
{
    public function ver(string $id): void
    {
        $u = Usuarios::publico((int)$id);
        $uid = Sessao::id();
        $proprio = $uid === (int)$id;
        if (!$u || (!$u['ativo'] && !$proprio && !Sessao::admin())) {
            nao_encontrado();
        }
        [$media, $total] = Avaliacoes::media((int)$id);
        $dados = [
            'titulo' => 'Perfil de ' . $u['nome'],
            'u' => $u,
            'proprio' => $proprio,
            'objetos' => Objetos::doUsuario((int)$id, !$proprio),
            'media' => $media,
            'totalAval' => $total,
            'avaliacoes' => Avaliacoes::recebidas((int)$id),
            'enviadas' => [],
            'concluidas' => [],
        ];
        if ($proprio) {
            $todas = Solicitacoes::doUsuario($uid);
            $dados['enviadas'] = array_values(array_filter($todas, fn($s) => (int)$s['solicitante_id'] === $uid));
            $dados['concluidas'] = array_values(array_filter($todas, fn($s) => $s['status'] === 'concluida'));
        }
        Visao::render('perfil', $dados);
    }

    public function conta(): void
    {
        Visao::render('conta', ['titulo' => 'Minha conta', 'u' => Sessao::usuario()]);
    }

    public function atualizar(): void
    {
        $nome = post('nome');
        $bairro = post('bairro');
        $erros = [];
        if (!$this->tamanho($nome, 2, 80)) {
            $erros[] = 'Informe seu nome (de 2 a 80 caracteres).';
        }
        if (!$this->tamanho($bairro, 2, 80)) {
            $erros[] = 'Informe seu bairro (de 2 a 80 caracteres).';
        }
        [$ok, $foto] = Upload::salvar($_FILES['foto'] ?? null, 'perfis');
        if (!$ok) {
            $erros[] = $foto;
        }
        if ($erros) {
            if ($ok) {
                Upload::apagar($foto);
            }
            $this->voltar('/conta', $erros);
        }
        $atual = Sessao::usuario();
        Usuarios::atualizar((int)$atual['id'], $nome, $bairro, $foto);
        if ($foto) {
            Upload::apagar($atual['foto']);
        }
        $this->sucesso('/conta', 'Dados atualizados.');
    }

    public function cpf(): void
    {
        [$ok, $msg] = Usuarios::salvarCpf((int)Sessao::id(), post('cpf'));
        Sessao::flash($ok ? 'ok' : 'erro', $msg);
        redirecionar('/conta#cpf');
    }

    public function senha(): void
    {
        $u = Sessao::usuario();
        if (!password_verify((string)($_POST['senha_atual'] ?? ''), $u['senha_hash'])) {
            $this->voltar('/conta', 'A senha atual está incorreta.');
        }
        if ($m = $this->senhaValida((string)($_POST['senha'] ?? ''), (string)($_POST['senha2'] ?? ''))) {
            $this->voltar('/conta', $m);
        }
        Usuarios::trocarSenha((int)$u['id'], (string)$_POST['senha']);
        Sessao::entrar((int)$u['id']);
        $this->sucesso('/conta', 'Senha alterada com sucesso.');
    }
}

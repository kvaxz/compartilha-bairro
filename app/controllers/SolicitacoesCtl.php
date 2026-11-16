<?php
class SolicitacoesCtl extends Ctl
{
    private function minha(string $id): array
    {
        $s = Solicitacoes::achar((int)$id);
        $uid = Sessao::id();
        if (!$s || ($uid !== (int)$s['solicitante_id'] && $uid !== (int)$s['proprietario_id'])) {
            nao_encontrado();
        }
        return $s;
    }

    public function criar(string $id): void
    {
        $dados = [
            'retirada' => post('retirada'),
            'devolucao' => post('devolucao'),
            'mensagem' => post('mensagem'),
            'oferta' => post('oferta'),
            'termo' => post('termo'),
        ];
        $alvo = Objetos::achar((int)$id);
        if ($alvo && $alvo['modalidade'] === 'emprestimo') {
            $this->exigeCpf('Para pedir um objeto emprestado, informe seu CPF. Ele fica protegido e só aparece como selo "CPF informado".');
        }
        [$ok, $r] = Solicitacoes::criar((int)$id, (int)Sessao::id(), $dados);
        if (!$ok) {
            $this->voltar('/anuncios/' . (int)$id, $r);
        }
        $this->sucesso('/solicitacoes/' . $r, 'Solicitação enviada. O proprietário será avisado.');
    }

    public function ver(string $id): void
    {
        $s = $this->minha($id);
        $uid = (int)Sessao::id();
        Mensagens::marcarLidas((int)$s['id'], $uid);
        $outroId = $uid === (int)$s['proprietario_id'] ? (int)$s['solicitante_id'] : (int)$s['proprietario_id'];
        Visao::render('solicitacao', [
            'rep' => Usuarios::reputacao($outroId),
            'atrasada' => Solicitacoes::atrasada($s),
            'titulo' => 'Solicitação #' . $s['id'],
            's' => $s,
            'dono' => $uid === (int)$s['proprietario_id'],
            'mensagens' => Mensagens::listar((int)$s['id']),
            'jaAvaliou' => Avaliacoes::jaAvaliou((int)$s['id'], $uid),
        ]);
    }

    public function acao(string $id): void
    {
        $this->minha($id);
        [$ok, $msg] = Solicitacoes::acao((int)$id, (int)Sessao::id(), post('acao'), ['codigo' => post('codigo'), 'estado' => post('estado')]);
        Sessao::flash($ok ? 'ok' : 'erro', $msg);
        redirecionar('/solicitacoes/' . (int)$id);
    }

    public function conversas(): void
    {
        Visao::render('conversas', ['titulo' => 'Conversas', 'conversas' => Mensagens::caixa((int)Sessao::id())]);
    }

    public function mensagem(string $id): void
    {
        $s = $this->minha($id);
        $texto = post('texto');
        if (!in_array($s['status'], ['pendente', 'aceita', 'em_andamento'], true)) {
            $this->voltar("/solicitacoes/$id", 'As mensagens estão encerradas para esta solicitação.');
        }
        if (!$this->tamanho($texto, 1, 1000)) {
            $this->voltar("/solicitacoes/$id", 'A mensagem deve ter de 1 a 1000 caracteres.');
        }
        $uid = (int)Sessao::id();
        Mensagens::criar((int)$s['id'], $uid, $texto);
        $outro = $uid === (int)$s['proprietario_id'] ? (int)$s['solicitante_id'] : (int)$s['proprietario_id'];
        Notificacoes::criar($outro, 'Nova mensagem sobre "' . $s['titulo'] . '".', '/solicitacoes/' . $s['id']);
        redirecionar("/solicitacoes/$id#mensagens");
    }

    public function avaliar(string $id): void
    {
        $this->minha($id);
        [$ok, $msg] = Avaliacoes::criar((int)$id, (int)Sessao::id(), (int)post('nota'), post('comentario'));
        Sessao::flash($ok ? 'ok' : 'erro', $msg);
        redirecionar('/solicitacoes/' . (int)$id);
    }
}

<?php
class DenunciasCtl extends Ctl
{
    private function alvo(): array
    {
        $objId = (int)($_REQUEST['objeto'] ?? 0) ?: null;
        $usrId = (int)($_REQUEST['usuario'] ?? 0) ?: null;
        $obj = $objId ? Objetos::achar($objId) : null;
        $usr = $usrId ? Usuarios::publico($usrId) : null;
        if (($objId && !$obj) || ($usrId && !$usr) || (!$objId && !$usrId)) {
            nao_encontrado();
        }
        if (($obj && (int)$obj['usuario_id'] === Sessao::id()) || ($usr && (int)$usr['id'] === Sessao::id())) {
            $this->voltar('/painel', 'Você não pode denunciar o próprio conteúdo.');
        }
        return [$objId, $usrId, $obj, $usr];
    }

    public function form(): void
    {
        [$objId, $usrId, $obj, $usr] = $this->alvo();
        Visao::render('denuncia', ['titulo' => 'Denunciar', 'objId' => $objId, 'usrId' => $usrId, 'obj' => $obj, 'usr' => $usr]);
    }

    public function enviar(): void
    {
        [$objId, $usrId] = $this->alvo();
        $tipo = post('tipo');
        $desc = post('descricao');
        $volta = '/denunciar?' . http_build_query(array_filter(['objeto' => $objId, 'usuario' => $usrId]));
        if (!isset(ROTULOS['denuncia'][$tipo])) {
            $this->voltar($volta, 'Escolha o motivo da denúncia.');
        }
        if (!$this->tamanho($desc, 10, 1000)) {
            $this->voltar($volta, 'Descreva o problema (de 10 a 1000 caracteres).');
        }
        if (Denuncias::jaAberta((int)Sessao::id(), $objId, $usrId)) {
            $this->sucesso('/painel', 'Você já enviou uma denúncia sobre isto e ela está em análise.');
        }
        Denuncias::criar((int)Sessao::id(), $tipo, $objId, $usrId, $desc);
        $this->sucesso($objId ? '/anuncios/' . $objId : '/perfil/' . $usrId, 'Denúncia enviada para a moderação. Obrigado por ajudar a comunidade.');
    }
}

<?php
class Solicitacoes
{
    private const BASE = 'SELECT s.*, o.titulo, o.foto, o.status AS obj_status, a.nome AS solicitante_nome, a.bairro AS solicitante_bairro, p.nome AS proprietario_nome, p.bairro AS proprietario_bairro FROM solicitacoes s JOIN objetos o ON o.id = s.objeto_id JOIN usuarios a ON a.id = s.solicitante_id JOIN usuarios p ON p.id = s.proprietario_id';

    public static function achar(int $id): ?array
    {
        return Banco::um(self::BASE . ' WHERE s.id = ?', [$id]);
    }

    public static function doUsuario(int $uid): array
    {
        return Banco::todos(self::BASE . ' WHERE s.solicitante_id = ? OR s.proprietario_id = ? ORDER BY s.atualizado_em DESC, s.id DESC LIMIT 200', [$uid, $uid]);
    }

    private static function dataValida(string $s): ?DateTimeImmutable
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $s);
        return ($d && $d->format('Y-m-d') === $s) ? $d : null;
    }

    public static function criar(int $objetoId, int $uid, array $d): array
    {
        try {
            return Banco::transacao(function () use ($objetoId, $uid, $d) {
                $o = Banco::um('SELECT * FROM objetos WHERE id = ? FOR UPDATE', [$objetoId]);
                if (!$o || in_array($o['status'], ['pausado', 'arquivado', 'removido'], true)) {
                    return [false, 'Anúncio não encontrado.'];
                }
                if ((int)$o['usuario_id'] === $uid) {
                    return [false, 'Você não pode solicitar o seu próprio objeto.'];
                }
                if ($o['status'] !== 'disponivel') {
                    return [false, 'Este objeto não está disponível no momento.'];
                }
                if (Banco::valor("SELECT 1 FROM solicitacoes WHERE objeto_id = ? AND solicitante_id = ? AND status IN ('pendente','aceita','em_andamento') LIMIT 1", [$objetoId, $uid])) {
                    return [false, 'Você já possui uma solicitação em aberto para este objeto.'];
                }
                $hoje = new DateTimeImmutable('today');
                $ret = $d['retirada'] !== '' ? self::dataValida($d['retirada']) : null;
                $dev = $d['devolucao'] !== '' ? self::dataValida($d['devolucao']) : null;
                if ($d['retirada'] !== '' && ($ret === null || $ret < $hoje)) {
                    return [false, 'Informe uma data de retirada válida, a partir de hoje.'];
                }
                if ($o['modalidade'] === 'emprestimo') {
                    if ($ret === null || $dev === null) {
                        return [false, 'Para empréstimos, informe as datas de retirada e devolução.'];
                    }
                    if ($dev < $ret || $dev > $ret->modify('+90 days')) {
                        return [false, 'A devolução deve ser após a retirada e em até 90 dias.'];
                    }
                } else {
                    $dev = null;
                }
                if ($o['modalidade'] === 'troca' && (mb_strlen($d['oferta']) < 3 || mb_strlen($d['oferta']) > 200)) {
                    return [false, 'Descreva o que você oferece em troca (de 3 a 200 caracteres).'];
                }
                if (mb_strlen($d['mensagem']) > 500) {
                    return [false, 'A mensagem pode ter no máximo 500 caracteres.'];
                }
                if ($o['modalidade'] === 'emprestimo' && ($d['termo'] ?? '') !== '1') {
                    return [false, 'Aceite o termo de responsabilidade para solicitar um empréstimo.'];
                }
                $abertas = (int)Banco::valor("SELECT COUNT(*) FROM solicitacoes WHERE solicitante_id = ? AND status IN ('pendente','aceita','em_andamento')", [$uid]);
                if ($abertas >= 2 && !Banco::valor("SELECT 1 FROM solicitacoes WHERE status = 'concluida' AND (solicitante_id = ? OR proprietario_id = ?) LIMIT 1", [$uid, $uid])) {
                    return [false, 'Contas novas podem ter até 2 solicitações em aberto. Conclua uma transação para liberar mais.'];
                }
                $id = Banco::inserir(
                    'INSERT INTO solicitacoes (objeto_id, solicitante_id, proprietario_id, modalidade, data_retirada, data_devolucao, mensagem, oferta, termo_aceito_em) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$objetoId, $uid, $o['usuario_id'], $o['modalidade'], $ret?->format('Y-m-d'), $dev?->format('Y-m-d'), $d['mensagem'] ?: null, $o['modalidade'] === 'troca' ? $d['oferta'] : null, $o['modalidade'] === 'emprestimo' ? date('Y-m-d H:i:s') : null]
                );
                Notificacoes::criar((int)$o['usuario_id'], 'Nova solicitação para "' . $o['titulo'] . '".', '/solicitacoes/' . $id);
                return [true, $id];
            });
        } catch (PDOException $ex) {
            return [false, 'Não foi possível registrar a solicitação agora. Tente novamente.'];
        }
    }

    public static function acao(int $id, int $uid, string $acao, array $extra = []): array
    {
        try {
            return Banco::transacao(fn() => self::executar($id, $uid, $acao, $extra));
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                return [false, 'Este objeto já possui uma reserva ativa.'];
            }
            throw $ex;
        }
    }

    private static function executar(int $id, int $uid, string $acao, array $extra): array
    {
        $s = Banco::um('SELECT * FROM solicitacoes WHERE id = ? FOR UPDATE', [$id]);
        if (!$s || ($uid !== (int)$s['proprietario_id'] && $uid !== (int)$s['solicitante_id'])) {
            return [false, 'Solicitação não encontrada.'];
        }
        $o = Banco::um('SELECT * FROM objetos WHERE id = ? FOR UPDATE', [$s['objeto_id']]);
        $dono = $uid === (int)$s['proprietario_id'];
        $outro = $dono ? (int)$s['solicitante_id'] : (int)$s['proprietario_id'];
        $st = $s['status'];
        $mod = $s['modalidade'];
        $link = '/solicitacoes/' . $id;
        $tit = '"' . $o['titulo'] . '"';
        $negado = [false, 'Esta ação não está disponível para a situação atual da solicitação.'];

        switch ($acao) {
            case 'aceitar':
                if (!$dono || $st !== 'pendente') {
                    return $negado;
                }
                if ($o['status'] !== 'disponivel') {
                    return [false, 'O objeto não está mais disponível.'];
                }
                Banco::exec("UPDATE solicitacoes SET status = 'aceita', codigo_retirada = ?, tentativas_codigo = 0 WHERE id = ?", [$mod === 'emprestimo' ? self::novoCodigo() : null, $id]);
                Banco::exec("UPDATE objetos SET status = 'reservado' WHERE id = ?", [$o['id']]);
                $outras = Banco::todos("SELECT id, solicitante_id FROM solicitacoes WHERE objeto_id = ? AND status = 'pendente' AND id <> ?", [$o['id'], $id]);
                foreach ($outras as $x) {
                    Banco::exec("UPDATE solicitacoes SET status = 'recusada' WHERE id = ?", [$x['id']]);
                    Notificacoes::criar((int)$x['solicitante_id'], "Sua solicitação por $tit não foi aceita: o objeto foi reservado para outra pessoa.", '/solicitacoes/' . $x['id']);
                }
                Notificacoes::criar($outro, "Sua solicitação por $tit foi aceita.", $link);
                return [true, 'Solicitação aceita. Combine os detalhes pelas mensagens.'];

            case 'recusar':
                if (!$dono || $st !== 'pendente') {
                    return $negado;
                }
                Banco::exec("UPDATE solicitacoes SET status = 'recusada' WHERE id = ?", [$id]);
                Notificacoes::criar($outro, "Sua solicitação por $tit foi recusada.", $link);
                return [true, 'Solicitação recusada.'];

            case 'cancelar':
                if (!(($st === 'pendente' && !$dono) || $st === 'aceita')) {
                    return $negado;
                }
                Banco::exec("UPDATE solicitacoes SET status = 'cancelada' WHERE id = ?", [$id]);
                if ($st === 'aceita') {
                    Banco::exec("UPDATE objetos SET status = 'disponivel' WHERE id = ? AND status = 'reservado'", [$o['id']]);
                }
                Notificacoes::criar($outro, "A solicitação por $tit foi cancelada.", $link);
                return [true, 'Solicitação cancelada.'];

            case 'retirada':
            case 'entrega':
                $esperada = $acao === 'retirada' ? 'emprestimo' : 'doacao';
                if ($mod !== $esperada || !$dono || $st !== 'aceita') {
                    return $negado;
                }
                if ($acao === 'retirada' && $s['codigo_retirada'] !== null) {
                    $informado = preg_replace('/\D/', '', (string)($extra['codigo'] ?? ''));
                    if (!hash_equals((string)$s['codigo_retirada'], $informado)) {
                        $t = (int)$s['tentativas_codigo'] + 1;
                        if ($t >= 5) {
                            Banco::exec('UPDATE solicitacoes SET codigo_retirada = ?, tentativas_codigo = 0 WHERE id = ?', [self::novoCodigo(), $id]);
                            Notificacoes::criar($outro, "Foram feitas várias tentativas com código incorreto em $tit. Um novo código foi gerado.", $link);
                            return [false, 'Código incorreto várias vezes. Um novo código foi gerado para o solicitante.'];
                        }
                        Banco::exec('UPDATE solicitacoes SET tentativas_codigo = ? WHERE id = ?', [$t, $id]);
                        return [false, 'Código de retirada incorreto. Peça ao solicitante o código exibido na tela dele.'];
                    }
                }
                $estado = mb_substr(trim((string)($extra['estado'] ?? '')), 0, 300);
                Banco::exec("UPDATE solicitacoes SET status = 'em_andamento', retirada_em = NOW(), estado_retirada = ? WHERE id = ?", [$estado !== '' ? $estado : null, $id]);
                Notificacoes::criar($outro, $acao === 'retirada' ? "A retirada de $tit foi confirmada." : "A entrega de $tit foi registrada. Confirme o recebimento.", $link);
                return [true, $acao === 'retirada' ? 'Retirada confirmada. O empréstimo está em andamento.' : 'Entrega registrada. Aguarde a confirmação de recebimento.'];

            case 'recebimento':
                if ($mod !== 'doacao' || $dono || $st !== 'em_andamento') {
                    return $negado;
                }
                Banco::exec("UPDATE solicitacoes SET status = 'concluida', concluida_em = NOW() WHERE id = ?", [$id]);
                Banco::exec("UPDATE objetos SET status = 'indisponivel' WHERE id = ?", [$o['id']]);
                Notificacoes::criar($outro, "A doação de $tit foi concluída.", $link);
                return [true, 'Doação concluída. Que tal avaliar a experiência?'];

            case 'devolucao':
                if ($mod !== 'emprestimo' || !$dono || $st !== 'em_andamento') {
                    return $negado;
                }
                Banco::exec("UPDATE solicitacoes SET status = 'concluida', concluida_em = NOW() WHERE id = ?", [$id]);
                Banco::exec("UPDATE objetos SET status = 'disponivel' WHERE id = ?", [$o['id']]);
                Notificacoes::criar($outro, "A devolução de $tit foi confirmada e o empréstimo foi concluído.", $link);
                return [true, 'Devolução confirmada. Empréstimo concluído.'];

            case 'confirmar_troca':
                if ($mod !== 'troca' || !in_array($st, ['aceita', 'em_andamento'], true)) {
                    return $negado;
                }
                $col = $dono ? 'conf_proprietario' : 'conf_solicitante';
                if ((int)$s[$col] === 1) {
                    return [false, 'Você já confirmou esta troca. Aguarde a outra parte.'];
                }
                Banco::exec("UPDATE solicitacoes SET $col = 1 WHERE id = ?", [$id]);
                $ambos = (int)$s[$dono ? 'conf_solicitante' : 'conf_proprietario'] === 1;
                if ($ambos) {
                    Banco::exec("UPDATE solicitacoes SET status = 'concluida', concluida_em = NOW() WHERE id = ?", [$id]);
                    Banco::exec("UPDATE objetos SET status = 'indisponivel' WHERE id = ?", [$o['id']]);
                    Notificacoes::criar($outro, "A troca por $tit foi concluída.", $link);
                    return [true, 'Troca concluída pelas duas partes.'];
                }
                Banco::exec("UPDATE solicitacoes SET status = 'em_andamento' WHERE id = ?", [$id]);
                Notificacoes::criar($outro, "A outra parte confirmou a troca por $tit. Falta a sua confirmação.", $link);
                return [true, 'Confirmação registrada. Aguardando a outra parte.'];
        }
        return [false, 'Ação inválida.'];
    }

    public static function abertaDoUsuario(int $objetoId, int $uid): ?array
    {
        return Banco::um("SELECT id, status FROM solicitacoes WHERE objeto_id = ? AND solicitante_id = ? AND status IN ('pendente','aceita','em_andamento') ORDER BY id DESC LIMIT 1", [$objetoId, $uid]);
    }

    private static function novoCodigo(): string
    {
        return str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public static function avisarAtrasos(int $uid): void
    {
        $r = Banco::todos("SELECT s.id, s.solicitante_id, s.proprietario_id, o.titulo FROM solicitacoes s JOIN objetos o ON o.id = s.objeto_id WHERE s.modalidade = 'emprestimo' AND s.status = 'em_andamento' AND s.aviso_atraso = 0 AND s.data_devolucao < CURDATE() AND (s.solicitante_id = ? OR s.proprietario_id = ?)", [$uid, $uid]);
        foreach ($r as $s) {
            if (Banco::exec('UPDATE solicitacoes SET aviso_atraso = 1 WHERE id = ? AND aviso_atraso = 0', [$s['id']])) {
                $link = '/solicitacoes/' . $s['id'];
                Notificacoes::criar((int)$s['solicitante_id'], 'A devolução de "' . $s['titulo'] . '" está atrasada. Combine a entrega com o proprietário.', $link);
                Notificacoes::criar((int)$s['proprietario_id'], 'O empréstimo de "' . $s['titulo'] . '" passou da data de devolução.', $link);
            }
        }
    }

    public static function atrasada(array $s): bool
    {
        return $s['modalidade'] === 'emprestimo' && $s['status'] === 'em_andamento' && $s['data_devolucao'] && $s['data_devolucao'] < date('Y-m-d');
    }
}

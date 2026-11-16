<?php
class Avaliacoes
{
    public static function criar(int $solId, int $uid, int $nota, string $comentario): array
    {
        $s = Banco::um('SELECT * FROM solicitacoes WHERE id = ?', [$solId]);
        if (!$s || ($uid !== (int)$s['proprietario_id'] && $uid !== (int)$s['solicitante_id'])) {
            return [false, 'Transação não encontrada.'];
        }
        if ($s['status'] !== 'concluida') {
            return [false, 'Só é possível avaliar depois que a transação for concluída.'];
        }
        if ($nota < 1 || $nota > 5) {
            return [false, 'Escolha uma nota de 1 a 5.'];
        }
        if (mb_strlen($comentario) > 500) {
            return [false, 'O comentário pode ter no máximo 500 caracteres.'];
        }
        $avaliado = $uid === (int)$s['proprietario_id'] ? (int)$s['solicitante_id'] : (int)$s['proprietario_id'];
        if ($avaliado === $uid) {
            return [false, 'Não é possível se autoavaliar.'];
        }
        try {
            Banco::exec(
                'INSERT INTO avaliacoes (solicitacao_id, avaliador_id, avaliado_id, nota, comentario) VALUES (?, ?, ?, ?, ?)',
                [$solId, $uid, $avaliado, $nota, $comentario ?: null]
            );
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                return [false, 'Você já avaliou esta transação.'];
            }
            throw $ex;
        }
        Notificacoes::criar($avaliado, 'Você recebeu uma nova avaliação.', '/perfil/' . $avaliado);
        return [true, 'Avaliação enviada. Obrigado!'];
    }

    public static function jaAvaliou(int $solId, int $uid): bool
    {
        return (bool)Banco::valor('SELECT 1 FROM avaliacoes WHERE solicitacao_id = ? AND avaliador_id = ?', [$solId, $uid]);
    }

    public static function media(int $uid): array
    {
        $r = Banco::um('SELECT AVG(nota) AS media, COUNT(*) AS total FROM avaliacoes WHERE avaliado_id = ?', [$uid]);
        return [$r['total'] > 0 ? (float)$r['media'] : null, (int)$r['total']];
    }

    public static function recebidas(int $uid, int $n = 10): array
    {
        return Banco::todos('SELECT a.nota, a.comentario, a.criado_em, u.nome AS avaliador FROM avaliacoes a JOIN usuarios u ON u.id = a.avaliador_id WHERE a.avaliado_id = ? ORDER BY a.id DESC LIMIT ' . $n, [$uid]);
    }
}

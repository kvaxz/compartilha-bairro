<?php
class Mensagens
{
    public static function listar(int $solicitacaoId): array
    {
        return Banco::todos('SELECT m.*, u.nome FROM mensagens m JOIN usuarios u ON u.id = m.autor_id WHERE m.solicitacao_id = ? ORDER BY m.id ASC LIMIT 300', [$solicitacaoId]);
    }

    public static function criar(int $solicitacaoId, int $autor, string $texto): void
    {
        Banco::exec('INSERT INTO mensagens (solicitacao_id, autor_id, texto) VALUES (?, ?, ?)', [$solicitacaoId, $autor, $texto]);
    }

    public static function marcarLidas(int $solicitacaoId, int $uid): void
    {
        Banco::exec('UPDATE mensagens SET lida = 1 WHERE solicitacao_id = ? AND autor_id <> ? AND lida = 0', [$solicitacaoId, $uid]);
    }

    public static function naoLidas(int $uid): int
    {
        return (int)Banco::valor('SELECT COUNT(*) FROM mensagens m JOIN solicitacoes s ON s.id = m.solicitacao_id WHERE (s.solicitante_id = ? OR s.proprietario_id = ?) AND m.autor_id <> ? AND m.lida = 0', [$uid, $uid, $uid]);
    }

    public static function caixa(int $uid): array
    {
        return Banco::todos(
            "SELECT s.id, s.status, s.modalidade, o.titulo, IF(s.proprietario_id = ?, a.nome, p.nome) AS outro,
                (SELECT m.texto FROM mensagens m WHERE m.solicitacao_id = s.id ORDER BY m.id DESC LIMIT 1) AS ultima,
                (SELECT m.criado_em FROM mensagens m WHERE m.solicitacao_id = s.id ORDER BY m.id DESC LIMIT 1) AS ultima_em,
                (SELECT COUNT(*) FROM mensagens m WHERE m.solicitacao_id = s.id AND m.autor_id <> ? AND m.lida = 0) AS nao_lidas,
                s.criado_em
             FROM solicitacoes s
             JOIN objetos o ON o.id = s.objeto_id
             JOIN usuarios a ON a.id = s.solicitante_id
             JOIN usuarios p ON p.id = s.proprietario_id
             WHERE s.solicitante_id = ? OR s.proprietario_id = ?
             ORDER BY COALESCE((SELECT m.criado_em FROM mensagens m WHERE m.solicitacao_id = s.id ORDER BY m.id DESC LIMIT 1), s.criado_em) DESC, s.id DESC
             LIMIT 100",
            [$uid, $uid, $uid, $uid]
        );
    }
}

<?php
class Notificacoes
{
    public static function criar(int $usuarioId, string $texto, ?string $link = null): void
    {
        Banco::exec('INSERT INTO notificacoes (usuario_id, texto, link) VALUES (?, ?, ?)', [$usuarioId, mb_substr($texto, 0, 200), $link]);
    }

    public static function recentes(int $usuarioId, int $limite = 20): array
    {
        return Banco::todos('SELECT * FROM notificacoes WHERE usuario_id = ? ORDER BY id DESC LIMIT ' . $limite, [$usuarioId]);
    }

    public static function naoLidas(int $usuarioId): int
    {
        return (int)Banco::valor('SELECT COUNT(*) FROM notificacoes WHERE usuario_id = ? AND lida = 0', [$usuarioId]);
    }

    public static function marcarLidas(int $usuarioId): void
    {
        Banco::exec('UPDATE notificacoes SET lida = 1 WHERE usuario_id = ? AND lida = 0', [$usuarioId]);
    }
}

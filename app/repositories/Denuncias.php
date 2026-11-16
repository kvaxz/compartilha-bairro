<?php
class Denuncias
{
    public static function criar(int $uid, string $tipo, ?int $objetoId, ?int $usuarioId, string $descricao): int
    {
        return Banco::inserir(
            'INSERT INTO denuncias (denunciante_id, objeto_id, usuario_id, tipo, descricao) VALUES (?, ?, ?, ?, ?)',
            [$uid, $objetoId, $usuarioId, $tipo, $descricao]
        );
    }

    public static function listar(string $status = 'aberta', int $limite = 50): array
    {
        return Banco::todos(
            'SELECT d.*, o.titulo AS objeto_titulo, o.status AS objeto_status, u.nome AS usuario_nome, r.nome AS denunciante_nome FROM denuncias d LEFT JOIN objetos o ON o.id = d.objeto_id LEFT JOIN usuarios u ON u.id = d.usuario_id JOIN usuarios r ON r.id = d.denunciante_id WHERE d.status = ? ORDER BY d.id DESC LIMIT ' . $limite,
            [$status]
        );
    }

    public static function mudarStatus(int $id, string $status): void
    {
        Banco::exec('UPDATE denuncias SET status = ? WHERE id = ?', [$status, $id]);
    }

    public static function achar(int $id): ?array
    {
        return Banco::um('SELECT * FROM denuncias WHERE id = ?', [$id]);
    }

    public static function jaAberta(int $uid, ?int $objetoId, ?int $usuarioId): bool
    {
        return (bool)Banco::valor("SELECT 1 FROM denuncias WHERE denunciante_id = ? AND status = 'aberta' AND objeto_id <=> ? AND usuario_id <=> ? LIMIT 1", [$uid, $objetoId, $usuarioId]);
    }
}

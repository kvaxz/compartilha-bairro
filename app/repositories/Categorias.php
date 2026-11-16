<?php
class Categorias
{
    public static function todas(): array
    {
        return Banco::todos('SELECT * FROM categorias ORDER BY id');
    }

    public static function comContagem(): array
    {
        return Banco::todos(
            "SELECT c.*, (SELECT COUNT(*) FROM objetos o JOIN usuarios u ON u.id = o.usuario_id WHERE o.categoria_id = c.id AND o.status IN ('disponivel','reservado') AND u.ativo = 1) AS total FROM categorias c ORDER BY c.id"
        );
    }

    public static function existe(int $id): bool
    {
        return (bool)Banco::valor('SELECT 1 FROM categorias WHERE id = ?', [$id]);
    }

    public static function criar(string $nome, string $icone): array
    {
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $nome))), '-');
        if ($slug === '') {
            return [false, 'Nome inválido.'];
        }
        try {
            Banco::exec('INSERT INTO categorias (nome, slug, icone) VALUES (?, ?, ?)', [$nome, $slug, $icone]);
        } catch (PDOException $ex) {
            return [false, 'Já existe uma categoria com esse nome.'];
        }
        return [true, 'Categoria criada.'];
    }

    public static function renomear(int $id, string $nome): array
    {
        try {
            Banco::exec('UPDATE categorias SET nome = ? WHERE id = ?', [$nome, $id]);
        } catch (PDOException $ex) {
            return [false, 'Já existe uma categoria com esse nome.'];
        }
        return [true, 'Categoria atualizada.'];
    }
}

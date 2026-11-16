<?php
class Usuarios
{
    public static function achar(int $id): ?array
    {
        return Banco::um('SELECT * FROM usuarios WHERE id = ?', [$id]);
    }

    public static function porEmail(string $email): ?array
    {
        return Banco::um('SELECT * FROM usuarios WHERE email = ?', [$email]);
    }

    public static function publico(int $id): ?array
    {
        return Banco::um('SELECT id, nome, bairro, foto, criado_em, ativo FROM usuarios WHERE id = ?', [$id]);
    }

    public static function criar(string $nome, string $email, string $senha, string $bairro): int
    {
        return Banco::inserir(
            'INSERT INTO usuarios (nome, email, senha_hash, bairro) VALUES (?, ?, ?, ?)',
            [$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $bairro]
        );
    }

    public static function atualizar(int $id, string $nome, string $bairro, ?string $foto): void
    {
        Banco::exec('UPDATE usuarios SET nome = ?, bairro = ?, foto = COALESCE(?, foto) WHERE id = ?', [$nome, $bairro, $foto, $id]);
    }

    public static function trocarSenha(int $id, string $senha): void
    {
        Banco::exec('UPDATE usuarios SET senha_hash = ?, reset_hash = NULL, reset_expira = NULL, falhas = 0, bloqueado_ate = NULL WHERE id = ?', [password_hash($senha, PASSWORD_DEFAULT), $id]);
    }

    public static function registrarFalha(int $id): void
    {
        Banco::exec('UPDATE usuarios SET falhas = falhas + 1, bloqueado_ate = IF(falhas >= 5, DATE_ADD(NOW(), INTERVAL 15 MINUTE), bloqueado_ate) WHERE id = ?', [$id]);
    }

    public static function zerarFalhas(int $id): void
    {
        Banco::exec('UPDATE usuarios SET falhas = 0, bloqueado_ate = NULL WHERE id = ?', [$id]);
    }

    public static function gerarToken(int $id): string
    {
        $token = bin2hex(random_bytes(32));
        Banco::exec('UPDATE usuarios SET reset_hash = ?, reset_expira = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?', [hash('sha256', $token), $id]);
        return $token;
    }

    public static function porToken(string $token): ?array
    {
        return Banco::um('SELECT * FROM usuarios WHERE reset_hash = ? AND reset_expira > NOW() AND ativo = 1', [hash('sha256', $token)]);
    }

    public static function listar(string $q = '', int $limite = 50): array
    {
        $where = '';
        $p = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where = ' WHERE nome LIKE ? OR email LIKE ? OR bairro LIKE ?';
            $p = [$like, $like, $like];
        }
        return Banco::todos('SELECT id, nome, email, bairro, papel, ativo, cpf_final, criado_em FROM usuarios' . $where . ' ORDER BY id DESC LIMIT ' . $limite, $p);
    }

    public static function definirAtivo(int $id, bool $ativo): void
    {
        Banco::exec('UPDATE usuarios SET ativo = ? WHERE id = ? AND papel <> \'admin\'', [(int)$ativo, $id]);
    }

    public static function salvarCpf(int $id, string $cpf): array
    {
        $d = Cpf::normalizar($cpf);
        if ($d === null) {
            return [false, 'CPF inválido. Confira os 11 dígitos.'];
        }
        $hash = Cpf::hash($d);
        if (Banco::valor('SELECT 1 FROM usuarios WHERE cpf_hash = ? AND id <> ?', [$hash, $id])) {
            return [false, 'Este CPF já está vinculado a outra conta.'];
        }
        try {
            $n = Banco::exec('UPDATE usuarios SET cpf_hash = ?, cpf_final = ? WHERE id = ? AND cpf_hash IS NULL', [$hash, substr($d, -2), $id]);
        } catch (PDOException $ex) {
            return [false, 'Este CPF já está vinculado a outra conta.'];
        }
        return $n ? [true, 'CPF registrado.'] : [false, 'O CPF desta conta já foi informado e não pode ser alterado.'];
    }

    public static function limparCpf(int $id): void
    {
        Banco::exec('UPDATE usuarios SET cpf_hash = NULL, cpf_final = NULL WHERE id = ?', [$id]);
    }

    public static function atualizarAdmin(int $id, string $nome, string $bairro, bool $ativo): void
    {
        Banco::exec("UPDATE usuarios SET nome = ?, bairro = ?, ativo = IF(papel = 'admin', ativo, ?) WHERE id = ?", [$nome, $bairro, (int)$ativo, $id]);
    }

    public static function reputacao(int $id): array
    {
        $u = Banco::um("SELECT criado_em, cpf_hash IS NOT NULL AS cpf, (SELECT COUNT(*) FROM solicitacoes s WHERE s.status = 'concluida' AND (s.solicitante_id = usuarios.id OR s.proprietario_id = usuarios.id)) AS concluidas FROM usuarios WHERE id = ?", [$id]);
        [$media, $total] = Avaliacoes::media($id);
        return ['desde' => $u['criado_em'], 'cpf' => (bool)$u['cpf'], 'concluidas' => (int)$u['concluidas'], 'media' => $media, 'avaliacoes' => $total];
    }
}

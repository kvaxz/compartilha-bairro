<?php
class Sessao
{
    private static ?array $usuario = null;
    private static bool $carregado = false;

    public static function iniciar(): void
    {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('cbsess');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
        $GLOBALS['antigo'] = $_SESSION['antigo'] ?? [];
        unset($_SESSION['antigo']);
    }

    public static function entrar(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        self::$usuario = null;
        self::$carregado = false;
    }

    public static function sair(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        session_destroy();
        self::$usuario = null;
        self::$carregado = false;
    }

    public static function usuario(): ?array
    {
        if (!self::$carregado) {
            self::$carregado = true;
            if (!empty($_SESSION['uid'])) {
                $u = Usuarios::achar((int)$_SESSION['uid']);
                self::$usuario = ($u && $u['ativo']) ? $u : null;
                if (!self::$usuario) {
                    unset($_SESSION['uid']);
                }
            }
        }
        return self::$usuario;
    }

    public static function id(): ?int
    {
        $u = self::usuario();
        return $u ? (int)$u['id'] : null;
    }

    public static function admin(): bool
    {
        $u = self::usuario();
        return $u !== null && $u['papel'] === 'admin';
    }

    public static function csrf(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function csrfValido(): bool
    {
        $enviado = $_POST['csrf'] ?? '';
        return is_string($enviado) && $enviado !== '' && hash_equals(self::csrf(), $enviado);
    }

    public static function flash(string $tipo, string $msg): void
    {
        $_SESSION['flash'][] = [$tipo, $msg];
    }

    public static function flashes(): array
    {
        $f = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $f;
    }

    public static function guardarAntigo(array $dados): void
    {
        unset($dados['senha'], $dados['senha2'], $dados['senha_atual'], $dados['csrf']);
        $_SESSION['antigo'] = $dados;
    }
}

<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$raiz = dirname(__DIR__);
$GLOBALS['config'] = require $raiz . '/config/config.php';
require $raiz . '/app/core/Banco.php';

$email = mb_strtolower(trim($argv[1] ?? ''));
$nome = trim($argv[2] ?? 'Administrador');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Uso: php database/admin.php email@exemplo.com \"Nome do Administrador\"\n");
    exit(1);
}

$existente = Banco::um('SELECT id FROM usuarios WHERE email = ?', [$email]);

if ($existente) {
    Banco::exec("UPDATE usuarios SET papel = 'admin', ativo = 1 WHERE id = ?", [$existente['id']]);
    echo "Conta existente promovida a administradora: $email\n";
    exit(0);
}

echo 'Defina a senha (mínimo 12 caracteres; ela ficará visível ao digitar): ';
$senha = trim((string)fgets(STDIN));
if (strlen($senha) < 12 || strlen($senha) > 72) {
    fwrite(STDERR, "Senha inválida: use de 12 a 72 caracteres.\n");
    exit(1);
}

Banco::exec(
    "INSERT INTO usuarios (nome, email, senha_hash, bairro, papel) VALUES (?, ?, ?, 'Administração', 'admin')",
    [$nome, $email, password_hash($senha, PASSWORD_DEFAULT)]
);
echo "Administrador criado: $email\n";

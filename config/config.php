<?php
$base = [
    'db' => ['host' => '127.0.0.1', 'porta' => 3306, 'nome' => 'compartilha_bairro', 'usuario' => 'root', 'senha' => ''],
    'upload_max' => 2097152,
    'url_publica' => '',
    'contato_email' => 'compartilhabairro@outlook.com',
    'debug' => false,
];
$local = __DIR__ . '/local.php';
if (is_file($local)) {
    $base = array_replace_recursive($base, require $local);
}
return $base;

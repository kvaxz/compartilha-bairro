<?php
declare(strict_types=1);

define('RAIZ', dirname(__DIR__));

spl_autoload_register(function (string $classe): void {
    foreach (['core', 'repositories', 'controllers', 'middleware'] as $pasta) {
        $arquivo = RAIZ . "/app/$pasta/$classe.php";
        if (is_file($arquivo)) {
            require $arquivo;
            return;
        }
    }
});

require RAIZ . '/app/core/fn.php';

$config = require RAIZ . '/config/config.php';
$GLOBALS['config'] = $config;

if (!$config['debug']) {
    ini_set('display_errors', '0');
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

Sessao::iniciar();

$rota = new Rota();
(require RAIZ . '/routes/web.php')($rota);

try {
    $rota->despachar($_SERVER['REQUEST_METHOD'], parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
} catch (Throwable $ex) {
    error_log($ex->getMessage() . ' em ' . $ex->getFile() . ':' . $ex->getLine());
    http_response_code(500);
    Visao::render('erro', ['codigo' => 500, 'msg' => 'Algo deu errado do nosso lado. Tente novamente em instantes.', 'titulo' => 'Erro']);
}

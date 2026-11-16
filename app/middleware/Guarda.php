<?php
class Guarda
{
    public static function csrf(): void
    {
        if (!Sessao::csrfValido()) {
            http_response_code(419);
            Visao::render('erro', ['codigo' => 419, 'msg' => 'Sua sessão expirou ou o formulário é inválido. Volte, recarregue a página e tente de novo.', 'titulo' => 'Formulário inválido']);
            exit;
        }
    }

    public static function login(): void
    {
        if (Sessao::id() === null) {
            Sessao::flash('erro', 'Entre na sua conta para continuar.');
            redirecionar('/entrar');
        }
    }

    public static function visitante(): void
    {
        if (Sessao::id() !== null) {
            redirecionar('/painel');
        }
    }

    public static function admin(): void
    {
        self::login();
        if (!Sessao::admin()) {
            proibido();
        }
    }
}

<?php
class PaginasCtl extends Ctl
{
    public function termos(): void
    {
        Visao::render('termos', ['titulo' => 'Termos de Uso']);
    }

    public function privacidade(): void
    {
        Visao::render('privacidade', ['titulo' => 'Política de Privacidade']);
    }

    public function contato(): void
    {
        Visao::render('contato', ['titulo' => 'Contato', 'email' => (string)$GLOBALS['config']['contato_email']]);
    }
}

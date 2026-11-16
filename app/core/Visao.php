<?php
class Visao
{
    public static function render(string $view, array $dados = [], ?string $layout = 'layout'): void
    {
        extract($dados, EXTR_SKIP);
        ob_start();
        require RAIZ . "/app/views/$view.php";
        $conteudo = ob_get_clean();
        if ($layout === null) {
            echo $conteudo;
            return;
        }
        $titulo = $titulo ?? 'Compartilha Bairro';
        require RAIZ . "/app/views/$layout.php";
    }
}

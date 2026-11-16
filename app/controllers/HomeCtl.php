<?php
class HomeCtl extends Ctl
{
    public function inicio(): void
    {
        Visao::render('home', [
            'titulo' => 'Compartilha Bairro — empreste, doe e troque com seus vizinhos',
            'categorias' => Categorias::comContagem(),
            'anuncios' => Objetos::recentes(6),
            'ind' => Indicadores::publicos(),
        ]);
    }
}

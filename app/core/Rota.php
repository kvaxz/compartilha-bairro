<?php
class Rota
{
    private array $rotas = [];

    public function add(string $metodo, string $padrao, string $acao, array $guardas = []): void
    {
        $regex = '~^' . preg_replace(['~\{id\}~', '~\{token\}~'], ['(\d+)', '([A-Fa-f0-9]{64})'], $padrao) . '$~';
        $this->rotas[] = [$metodo, $regex, $acao, $guardas];
    }

    public function despachar(string $metodo, string $caminho): void
    {
        $b = base();
        if ($b !== '' && str_starts_with($caminho, $b)) {
            $caminho = substr($caminho, strlen($b));
        }
        $caminho = '/' . trim(rawurldecode($caminho), '/');
        $existe = false;
        foreach ($this->rotas as [$m, $regex, $acao, $guardas]) {
            if (!preg_match($regex, $caminho, $achou)) {
                continue;
            }
            $existe = true;
            if ($m !== $metodo) {
                continue;
            }
            if ($metodo === 'POST') {
                Guarda::csrf();
            }
            foreach ($guardas as $g) {
                Guarda::$g();
            }
            [$classe, $fn] = explode('@', $acao);
            array_shift($achou);
            (new $classe())->$fn(...array_map('strval', $achou));
            return;
        }
        if ($existe) {
            http_response_code(405);
            Visao::render('erro', ['codigo' => 405, 'msg' => 'Método não permitido.', 'titulo' => 'Erro']);
            return;
        }
        nao_encontrado();
    }
}

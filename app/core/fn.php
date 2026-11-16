<?php
const ROTULOS = [
    'conservacao' => ['novo' => 'Novo', 'excelente' => 'Excelente', 'bom' => 'Bom', 'uso' => 'Com sinais de uso'],
    'modalidade' => ['emprestimo' => 'Empréstimo', 'doacao' => 'Doação', 'troca' => 'Troca'],
    'sol' => ['pendente' => 'Pendente', 'aceita' => 'Aceita', 'recusada' => 'Recusada', 'cancelada' => 'Cancelada', 'em_andamento' => 'Em andamento', 'concluida' => 'Concluída'],
    'obj' => ['disponivel' => 'Disponível', 'reservado' => 'Reservado', 'indisponivel' => 'Indisponível', 'pausado' => 'Pausado', 'arquivado' => 'Arquivado', 'removido' => 'Removido'],
    'denuncia' => ['anuncio_inadequado' => 'Anúncio inadequado', 'objeto_proibido' => 'Objeto proibido', 'fraude' => 'Suspeita de fraude', 'comportamento_abusivo' => 'Comportamento abusivo'],
    'den_status' => ['aberta' => 'Aberta', 'analisada' => 'Analisada', 'arquivada' => 'Arquivada'],
];

function rot(string $grupo, ?string $chave): string
{
    return ROTULOS[$grupo][$chave] ?? (string)$chave;
}

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base(): string
{
    static $b = null;
    if ($b === null) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $b = substr($script, -10) === '/index.php' ? rtrim(substr($script, 0, -10), '/') : '';
    }
    return $b;
}

function url(string $caminho = ''): string
{
    return base() . $caminho;
}

function redirecionar(string $caminho): never
{
    header('Location: ' . url($caminho));
    exit;
}

function post(string $campo, string $padrao = ''): string
{
    $v = $_POST[$campo] ?? $padrao;
    return is_string($v) ? trim($v) : $padrao;
}

function consulta(string $campo, string $padrao = ''): string
{
    $v = $_GET[$campo] ?? $padrao;
    return is_string($v) ? trim($v) : $padrao;
}

function old(string $campo, $padrao = '')
{
    return $GLOBALS['antigo'][$campo] ?? $padrao;
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(Sessao::csrf()) . '">';
}

function data_br(?string $dt, bool $hora = false): string
{
    if (!$dt) {
        return '—';
    }
    $t = strtotime($dt);
    return $t ? date($hora ? 'd/m/Y H:i' : 'd/m/Y', $t) : '—';
}

function foto_url(?string $rel): ?string
{
    return $rel ? url('/uploads/' . $rel) : null;
}

function icone(string $nome, string $classe = 'ic'): string
{
    return '<svg class="' . e($classe) . '" aria-hidden="true" focusable="false"><use href="#i-' . e($nome) . '"/></svg>';
}

function nao_encontrado(): never
{
    http_response_code(404);
    Visao::render('erro', ['codigo' => 404, 'msg' => 'A página que você procurou não existe ou não está disponível.', 'titulo' => 'Não encontrado']);
    exit;
}

function proibido(): never
{
    http_response_code(403);
    Visao::render('erro', ['codigo' => 403, 'msg' => 'Você não tem permissão para acessar este conteúdo.', 'titulo' => 'Acesso negado']);
    exit;
}

function estrelas(?float $media): string
{
    return $media === null ? 'Sem avaliações' : number_format($media, 1, ',', '.') . ' de 5';
}

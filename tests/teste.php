<?php
if (PHP_SAPI !== 'cli') {
    exit;
}

$raiz = dirname(__DIR__);
$GLOBALS['config'] = require $raiz . '/config/config.php';
require $raiz . '/app/core/Banco.php';

$base = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$sufixo = bin2hex(random_bytes(3));
$ok = 0;
$falhas = 0;

function t(string $nome, bool $cond, string $detalhe = ''): void
{
    global $ok, $falhas;
    if ($cond) {
        $ok++;
        echo "  [ok]    $nome\n";
    } else {
        $falhas++;
        echo "  [FALHA] $nome $detalhe\n";
    }
}

class Cli
{
    public string $jar;
    public bool $logado = false;
    public string $final = '';
    public int $codigo = 0;
    public string $corpo = '';

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'cj');
    }

    public function req(string $metodo, string $caminho, $dados = null): string
    {
        $c = curl_init($this->base . $caminho);
        curl_setopt_array($c, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_CUSTOMREQUEST => $metodo,
        ]);
        if ($metodo === 'POST') {
            curl_setopt($c, CURLOPT_POSTFIELDS, $dados ?? []);
        }
        $this->corpo = (string)curl_exec($c);
        $this->codigo = (int)curl_getinfo($c, CURLINFO_HTTP_CODE);
        $this->final = (string)curl_getinfo($c, CURLINFO_EFFECTIVE_URL);
        return $this->corpo;
    }

    public function get(string $caminho): string
    {
        return $this->req('GET', $caminho);
    }

    public function token(): string
    {
        $h = $this->get($this->logado ? '/conta' : '/cadastro');
        preg_match('/name="csrf" value="([a-f0-9]+)"/', $h, $m);
        return $m[1] ?? '';
    }

    public function post(string $caminho, array $dados = [], bool $csrf = true): string
    {
        if ($csrf) {
            $dados['csrf'] = $this->token();
        }
        return $this->req('POST', $caminho, $dados);
    }

    public function cadastrar(string $nome, string $email, string $senha = 'senhaforte123'): string
    {
        $h = $this->post('/cadastro', ['nome' => $nome, 'email' => $email, 'bairro' => 'Centro', 'senha' => $senha, 'senha2' => $senha, 'termos' => '1']);
        $this->logado = str_contains($this->final, '/painel');
        return $h;
    }

    public function entrar(string $email, string $senha = 'senhaforte123'): string
    {
        $h = $this->post('/entrar', ['email' => $email, 'senha' => $senha]);
        $this->logado = str_contains($this->final, '/painel');
        return $h;
    }
}

function imagem(int $w = 80, int $h = 80): string
{
    $arq = tempnam(sys_get_temp_dir(), 'img') . '.png';
    $im = imagecreatetruecolor($w, $h);
    imagefill($im, 0, 0, imagecolorallocate($im, 30, 120, 60));
    imagepng($im, $arq);
    return $arq;
}

function anuncio(Cli $c, string $titulo, string $modalidade, ?string $foto = null, string $cat = '1'): int
{
    $d = ['titulo' => $titulo, 'descricao' => 'Descrição de teste do objeto.', 'categoria' => $cat, 'conservacao' => 'bom', 'modalidade' => $modalidade, 'bairro' => 'Centro'];
    if ($foto) {
        $d['foto'] = new CURLFile($foto, 'image/png', 'foto.png');
    }
    $c->post('/anuncios', $d);
    preg_match('~/anuncios/(\d+)~', $c->final, $m);
    return (int)($m[1] ?? 0);
}

function cpfGerado(): string
{
    static $n = 0;
    $d = str_split(str_pad((string)(mt_rand(100000000, 899999999) + (++$n)), 9, '0'));
    foreach ([9, 10] as $t) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += (int)$d[$i] * ($t + 1 - $i);
        }
        $d[] = (string)((($soma * 10) % 11) % 10);
    }
    return implode('', $d);
}

function sol(Cli $c, int $obj, array $extra = []): int
{
    $extra += ['termo' => '1'];
    $c->post("/anuncios/$obj/solicitar", $extra + ['mensagem' => 'Olá!']);
    preg_match('~/solicitacoes/(\d+)~', $c->final, $m);
    return (int)($m[1] ?? 0);
}

function status_sol(int $id): string
{
    return (string)Banco::valor('SELECT status FROM solicitacoes WHERE id = ?', [$id]);
}

function status_obj(int $id): string
{
    return (string)Banco::valor('SELECT status FROM objetos WHERE id = ?', [$id]);
}

$amanha = date('Y-m-d', strtotime('+1 day'));
$semana = date('Y-m-d', strtotime('+8 days'));
$emailA = "teste_a_$sufixo@exemplo.test";
$emailB = "teste_b_$sufixo@exemplo.test";
$emailC = "teste_c_$sufixo@exemplo.test";
$A = new Cli($base);
$B = new Cli($base);
$C = new Cli($base);
$V = new Cli($base);
$foto = imagem();

echo "1. Cadastro\n";
$A->cadastrar('Ana Teste', $emailA);
t('cadastro válido leva ao painel', $A->logado);
$dup = new Cli($base);
$h = $dup->cadastrar('Outra Ana', $emailA);
t('e-mail duplicado é rejeitado', str_contains($h, 'já está cadastrado') && !$dup->logado);
$hash = Banco::valor('SELECT senha_hash FROM usuarios WHERE email = ?', [$emailA]);
t('senha armazenada com hash', $hash !== 'senhaforte123' && password_verify('senhaforte123', $hash));
$B->cadastrar('Beto Teste', $emailB);
$C->cadastrar('Carla Teste', $emailC);
foreach ([$A, $B, $C] as $x) {
    $x->post('/conta/cpf', ['cpf' => cpfGerado()]);
}
$curta = new Cli($base);
$h = $curta->cadastrar('Dani', "teste_d_$sufixo@exemplo.test", '123');
t('senha curta é rejeitada', str_contains($h, 'entre 8 e 72'));

echo "2. Login e recuperação de senha\n";
$A->post('/sair');
t('logout efetivo', str_contains($A->get('/painel'), 'Entre na sua conta'));
$A->entrar($emailA, 'errada');
t('login inválido rejeitado', !$A->logado && str_contains($A->corpo, 'incorretos'));
$A->entrar($emailA);
t('login válido', $A->logado);
$V->post('/esqueci', ['email' => $emailA]);
$log = file_get_contents($raiz . '/storage/emails.log');
preg_match_all('~/redefinir/([a-f0-9]{64})~', $log, $m);
$token = end($m[1]);
$V->get('/redefinir/' . $token);
$V->post('/redefinir/' . $token, ['senha' => 'novasenha456', 'senha2' => 'novasenha456']);
$A2 = new Cli($base);
$A2->entrar($emailA, 'novasenha456');
t('redefinição de senha via link', $A2->logado);
$A2->post('/sair');
$V->post('/redefinir/' . $token, ['senha' => 'outrasenha789', 'senha2' => 'outrasenha789']);
t('token de redefinição não pode ser reutilizado', str_contains($V->corpo, 'inválido ou expirou'));
$A->post('/sair');
$A->entrar($emailA, 'novasenha456');

echo "3. Páginas privadas sem login\n";
foreach (['/painel', '/anuncios/novo', '/conta', '/solicitacoes/1', '/denunciar?objeto=1'] as $p) {
    $v = new Cli($base);
    $v->get($p);
    t("bloqueia $p", str_contains($v->final, '/entrar'));
}

echo "4. Anúncios\n";
$idEmp = anuncio($A, "Furadeira $sufixo", 'emprestimo', $foto, '1');
$idDoa = anuncio($A, "Livro de cálculo $sufixo", 'doacao', null, '2');
$idTroca = anuncio($A, "Jogo de tabuleiro $sufixo", 'troca', null, '3');
t('três anúncios criados', $idEmp && $idDoa && $idTroca);
$arq = Banco::valor('SELECT foto FROM objetos WHERE id = ?', [$idEmp]);
t('foto salva com nome aleatório e acessível', (bool)preg_match('~^objetos/[a-f0-9]{32}\.png$~', (string)$arq) && is_file($raiz . '/public/uploads/' . $arq));
$A->post("/anuncios/$idEmp/editar", ['titulo' => "Furadeira de impacto $sufixo", 'descricao' => 'Descrição atualizada do objeto.', 'categoria' => '1', 'conservacao' => 'excelente', 'modalidade' => 'emprestimo', 'bairro' => 'Centro']);
t('edição persiste', str_contains($A->get("/anuncios/$idEmp"), 'Furadeira de impacto'));
$A->post("/anuncios/$idTroca/status", ['acao' => 'pausar']);
t('pausar remove do catálogo público', status_obj($idTroca) === 'pausado' && str_contains($V->get('/anuncios?q=' . urlencode("Jogo de tabuleiro $sufixo")), '0 resultados'));
$V->get("/anuncios/$idTroca");
t('anúncio pausado devolve 404 a terceiros', $V->codigo === 404);
$A->post("/anuncios/$idTroca/status", ['acao' => 'ativar']);
t('reativar volta a disponível', status_obj($idTroca) === 'disponivel');
$A->post("/anuncios/$idDoa/status", ['acao' => 'indisponivel']);
t('marcar indisponível', status_obj($idDoa) === 'indisponivel');
$A->post("/anuncios/$idDoa/status", ['acao' => 'ativar']);

echo "5. Busca e filtros\n";
$h = $V->get('/anuncios?q=' . urlencode($sufixo));
t('busca por texto', str_contains($h, 'Furadeira de impacto') && str_contains($h, 'Livro de cálculo'));
$h = $V->get('/anuncios?q=' . urlencode($sufixo) . '&categoria=2');
t('filtro por categoria', str_contains($h, 'Livro de cálculo') && !str_contains($h, 'Furadeira de impacto'));
$h = $V->get('/anuncios?q=' . urlencode($sufixo) . '&modalidade=troca');
t('filtro por modalidade', str_contains($h, 'Jogo de tabuleiro') && !str_contains($h, 'Livro de cálculo'));
$h = $V->get('/anuncios?q=' . urlencode($sufixo) . '&modalidade=doacao&categoria=2&bairro=Centro');
t('filtros combinados', str_contains($h, '1 resultado') && str_contains($h, 'Livro de cálculo'));
$h = $V->get('/anuncios?q=' . urlencode($sufixo) . '&bairro=BairroInexistente');
t('estado vazio sem resultados', str_contains($h, 'Nenhum objeto encontrado'));
$V->get("/anuncios?q=" . urlencode("' OR 1=1 -- "));
t('entrada com SQL não quebra a busca', $V->codigo === 200);

echo "6. Solicitação do próprio objeto\n";
$A->post("/anuncios/$idEmp/solicitar", ['retirada' => $amanha, 'devolucao' => $semana]);
t('proprietário não solicita o próprio objeto', str_contains($A->corpo, 'próprio objeto') && !Banco::valor('SELECT COUNT(*) FROM solicitacoes WHERE solicitante_id = (SELECT id FROM usuarios WHERE email = ?)', [$emailA]));

echo "7/8. Fluxo de solicitações e conflitos\n";
$B->post("/anuncios/$idEmp/solicitar", ['retirada' => $semana, 'devolucao' => $amanha]);
t('datas incoerentes rejeitadas', str_contains($B->corpo, 'devolução deve ser após'));
$s1 = sol($B, $idEmp, ['retirada' => $amanha, 'devolucao' => $semana]);
$s1c = sol($C, $idEmp, ['retirada' => $amanha, 'devolucao' => $semana]);
t('duas solicitações pendentes podem coexistir', $s1 && $s1c && status_sol($s1) === 'pendente' && status_sol($s1c) === 'pendente');
$dup = sol($B, $idEmp, ['retirada' => $amanha, 'devolucao' => $semana]);
t('solicitação duplicada do mesmo usuário bloqueada', $dup === 0 && str_contains($B->corpo, 'em aberto'));
$B->post("/solicitacoes/$s1/acao", ['acao' => 'aceitar']);
t('solicitante não pode aceitar', status_sol($s1) === 'pendente');
$A->post("/solicitacoes/$s1/acao", ['acao' => 'aceitar']);
t('proprietário aceita; objeto reservado', status_sol($s1) === 'aceita' && status_obj($idEmp) === 'reservado');
t('solicitação conflitante é recusada automaticamente', status_sol($s1c) === 'recusada');
$D = new Cli($base);
$D->cadastrar('Davi Teste', "teste_e_$sufixo@exemplo.test");
$D->post('/conta/cpf', ['cpf' => cpfGerado()]);
$D->post("/anuncios/$idEmp/solicitar", ['retirada' => $amanha, 'devolucao' => $semana]);
t('novo pedido em objeto reservado é bloqueado', str_contains($D->corpo, 'não está disponível'));
$h = $D->get("/anuncios/$idEmp");
t('botão de solicitação desativado e explicado', str_contains($h, 'disabled') && str_contains($h, 'reservado para outra pessoa'));
$bloqueou = false;
try {
    Banco::exec("INSERT INTO solicitacoes (objeto_id, solicitante_id, proprietario_id, modalidade, status) SELECT objeto_id, solicitante_id, proprietario_id, modalidade, 'aceita' FROM solicitacoes WHERE id = ?", [$s1c]);
} catch (PDOException $e) {
    $bloqueou = $e->getCode() === '23000';
}
t('banco impede duas reservas ativas do mesmo objeto', $bloqueou);
$A->post("/anuncios/$idEmp/status", ['acao' => 'pausar']);
t('não é possível pausar objeto com transação ativa', status_obj($idEmp) === 'reservado');

$B->post("/solicitacoes/$s1/acao", ['acao' => 'cancelar']);
t('solicitante cancela solicitação aceita; objeto volta a disponível', status_sol($s1) === 'cancelada' && status_obj($idEmp) === 'disponivel');
$s2 = sol($C, $idEmp, ['retirada' => $amanha, 'devolucao' => $semana]);
$A->post("/solicitacoes/$s2/acao", ['acao' => 'recusar']);
t('proprietário recusa', status_sol($s2) === 'recusada');
$s3 = sol($C, $idEmp, ['retirada' => $amanha, 'devolucao' => $semana]);
$C->post("/solicitacoes/$s3/acao", ['acao' => 'cancelar']);
t('solicitante cancela pendente', status_sol($s3) === 'cancelada');

echo "9. Conclusão das modalidades\n";
$s4 = sol($B, $idEmp, ['retirada' => $amanha, 'devolucao' => $semana]);
$A->post("/solicitacoes/$s4/acao", ['acao' => 'aceitar']);
$A->post("/solicitacoes/$s4/acao", ['acao' => 'devolucao']);
t('devolução antes da retirada é rejeitada', status_sol($s4) === 'aceita');
$A->post("/solicitacoes/$s4/acao", ['acao' => 'retirada', 'codigo' => Banco::valor('SELECT codigo_retirada FROM solicitacoes WHERE id = ?', [$s4])]);
t('retirada confirmada: em andamento', status_sol($s4) === 'em_andamento');
$B->post("/solicitacoes/$s4/acao", ['acao' => 'devolucao']);
t('solicitante não confirma a própria devolução', status_sol($s4) === 'em_andamento');
$A->post("/solicitacoes/$s4/acao", ['acao' => 'devolucao']);
t('empréstimo concluído; objeto disponível', status_sol($s4) === 'concluida' && status_obj($idEmp) === 'disponivel');
$A->post("/solicitacoes/$s4/acao", ['acao' => 'devolucao']);
t('conclusão repetida é rejeitada', str_contains($A->corpo, 'não está disponível') && status_sol($s4) === 'concluida');

$s5 = sol($B, $idDoa);
$A->post("/solicitacoes/$s5/acao", ['acao' => 'aceitar']);
$A->post("/solicitacoes/$s5/acao", ['acao' => 'entrega']);
$A->post("/solicitacoes/$s5/acao", ['acao' => 'recebimento']);
t('doador não confirma o recebimento', status_sol($s5) === 'em_andamento');
$B->post("/solicitacoes/$s5/acao", ['acao' => 'recebimento']);
t('doação concluída; objeto indisponível', status_sol($s5) === 'concluida' && status_obj($idDoa) === 'indisponivel');

$s6 = sol($B, $idTroca, ['oferta' => 'Baralho completo']);
$A->post("/solicitacoes/$s6/acao", ['acao' => 'aceitar']);
$A->post("/solicitacoes/$s6/acao", ['acao' => 'confirmar_troca']);
t('primeira confirmação de troca: em andamento', status_sol($s6) === 'em_andamento');
$A->post("/solicitacoes/$s6/acao", ['acao' => 'confirmar_troca']);
t('mesma parte não confirma duas vezes', status_sol($s6) === 'em_andamento');
$B->post("/solicitacoes/$s6/acao", ['acao' => 'confirmar_troca']);
t('troca concluída após as duas confirmações', status_sol($s6) === 'concluida' && status_obj($idTroca) === 'indisponivel');
$B->post("/anuncios/$idEmp/solicitar", ['retirada' => $amanha, 'devolucao' => $semana]);
$vazio = $B->post("/anuncios/$idTroca/solicitar", ['oferta' => 'x']);
t('troca sem oferta válida ou objeto indisponível é rejeitada', str_contains($vazio, 'não está disponível'));

echo "10. Avaliações\n";
$s7 = sol($C, $idEmp, ['retirada' => $amanha, 'devolucao' => $semana]);
$C->post("/solicitacoes/$s7/avaliar", ['nota' => '5']);
t('avaliação antes da conclusão bloqueada', str_contains($C->corpo, 'depois que a transação for concluída') && !Banco::valor('SELECT COUNT(*) FROM avaliacoes WHERE solicitacao_id = ?', [$s7]));
$B->post("/solicitacoes/$s4/avaliar", ['nota' => '5', 'comentario' => 'Tudo certo']);
t('participante avalia transação concluída', (int)Banco::valor('SELECT COUNT(*) FROM avaliacoes WHERE solicitacao_id = ?', [$s4]) === 1);
$B->post("/solicitacoes/$s4/avaliar", ['nota' => '1']);
t('avaliação duplicada bloqueada', (int)Banco::valor('SELECT COUNT(*) FROM avaliacoes WHERE solicitacao_id = ?', [$s4]) === 1 && str_contains($B->corpo, 'já avaliou'));
$B->post("/solicitacoes/$s5/avaliar", ['nota' => '9']);
t('nota fora de 1 a 5 rejeitada', str_contains($B->corpo, 'nota de 1 a 5'));
$C->post("/solicitacoes/$s4/avaliar", ['nota' => '5']);
t('não participante não avalia', $C->codigo === 404 && (int)Banco::valor('SELECT COUNT(*) FROM avaliacoes WHERE solicitacao_id = ?', [$s4]) === 1);
t('média aparece no perfil', str_contains($V->get('/perfil/' . Banco::valor('SELECT id FROM usuarios WHERE email = ?', [$emailA])), 'Tudo certo') || str_contains($V->corpo, '5,0 de 5'));

echo "11. Registros de outros usuários\n";
$B->post("/anuncios/$idEmp/editar", ['titulo' => 'Invadido', 'descricao' => 'Tentativa de alteração.', 'categoria' => '1', 'conservacao' => 'bom', 'modalidade' => 'emprestimo', 'bairro' => 'X']);
t('edição de anúncio alheio negada', $B->codigo === 404 && Banco::valor('SELECT titulo FROM objetos WHERE id = ?', [$idEmp]) !== 'Invadido');
$B->post("/anuncios/$idEmp/status", ['acao' => 'excluir']);
t('exclusão de anúncio alheio negada', status_obj($idEmp) === 'disponivel');
$C->get("/solicitacoes/$s4");
t('terceiros não veem transação alheia', $C->codigo === 404);
$C->post("/solicitacoes/$s7/mensagens", ['texto' => 'oi']);
$B->post("/solicitacoes/$s7/mensagens", ['texto' => 'intruso']);
t('terceiros não enviam mensagens', $B->codigo === 404 && !Banco::valor('SELECT COUNT(*) FROM mensagens WHERE texto = ?', ['intruso']));
t('participante envia mensagem', (int)Banco::valor('SELECT COUNT(*) FROM mensagens WHERE solicitacao_id = ? AND texto = ?', [$s7, 'oi']) === 1);
$A->post("/solicitacoes/$s7/acao", ['acao' => 'cancelar']);

echo "12. Uploads inválidos\n";
$antes = count(glob($raiz . '/public/uploads/objetos/*'));
$php = tempnam(sys_get_temp_dir(), 'x') . '.php';
file_put_contents($php, '<?php echo 1;');
$falso = tempnam(sys_get_temp_dir(), 'y') . '.png';
file_put_contents($falso, '<?php echo 1; ?>');
$grande = tempnam(sys_get_temp_dir(), 'z') . '.png';
copy(imagem(), $grande);
file_put_contents($grande, random_bytes(3 * 1048576), FILE_APPEND);
$dupla = tempnam(sys_get_temp_dir(), 'w') . '.php.png';
copy(imagem(), $dupla);
foreach (['script .php' => [$php, 'application/x-php', 'shell.php'], 'texto como .png' => [$falso, 'image/png', 'a.png'], 'arquivo grande' => [$grande, 'image/png', 'g.png'], 'dupla extensão' => [$dupla, 'image/png', 'a.php.png']] as $nome => [$arqT, $mime, $nomeArq]) {
    $r = $A->post('/anuncios', ['titulo' => 'Upload inválido', 'descricao' => 'Descrição de teste.', 'categoria' => '1', 'conservacao' => 'bom', 'modalidade' => 'doacao', 'bairro' => 'Centro', 'foto' => new CURLFile($arqT, $mime, $nomeArq)]);
    t("rejeita $nome", !str_contains($A->final, '/anuncios/') || str_contains($A->final, '/novo'));
}
t('nenhum arquivo inválido foi gravado', count(glob($raiz . '/public/uploads/objetos/*')) === $antes);
t('nenhum anúncio criado com upload inválido', !Banco::valor("SELECT COUNT(*) FROM objetos WHERE titulo = 'Upload inválido'"));

echo "13. Área administrativa\n";
$V->get('/admin');
t('visitante é enviado ao login', str_contains($V->final, '/entrar'));
$B->get('/admin');
t('usuário comum recebe 403', $B->codigo === 403);
$B->post('/conta', ['nome' => 'Beto Teste', 'bairro' => 'Centro', 'papel' => 'admin']);
t('não é possível virar admin por formulário', Banco::valor('SELECT papel FROM usuarios WHERE email = ?', [$emailB]) === 'usuario');
Banco::exec("UPDATE usuarios SET papel = 'admin' WHERE email = ?", [$emailC]);
$C->get('/admin');
t('administrador acessa o painel', $C->codigo === 200 && str_contains($C->corpo, 'denúncias abertas'));
$B->post('/denunciar', ['objeto' => $idEmp, 'tipo' => 'fraude', 'descricao' => "Denúncia de teste automatizado $sufixo."]);
$den = (int)Banco::valor('SELECT id FROM denuncias WHERE descricao = ?', ["Denúncia de teste automatizado $sufixo."]);
t('denúncia registrada', $den > 0);
$B->post("/admin/denuncias/$den", ['acao' => 'remover_anuncio']);
t('usuário comum não modera', status_obj($idEmp) === 'disponivel');
$C->post("/admin/denuncias/$den", ['acao' => 'remover_anuncio']);
t('admin desativa anúncio denunciado', status_obj($idEmp) === 'removido' && Banco::valor('SELECT status FROM denuncias WHERE id = ?', [$den]) === 'analisada');
$V->get("/anuncios/$idEmp");
t('anúncio removido some do público', $V->codigo === 404);

echo "14. CSRF e entradas maliciosas\n";
$B->entrar($emailB, 'senhaforte123');
$B->post('/conta', ['nome' => 'Hack', 'bairro' => 'X'], false);
t('POST sem token CSRF é recusado', $B->codigo === 419 && Banco::valor('SELECT nome FROM usuarios WHERE email = ?', [$emailB]) !== 'Hack');
$B->post('/conta', ['nome' => 'Hack', 'bairro' => 'X', 'csrf' => 'errado'], false);
t('POST com token inválido é recusado', $B->codigo === 419);
$xss = '<script>alert(1)</script>';
$idx = anuncio($C, $xss, 'doacao');
$h = $V->get("/anuncios/$idx");
t('XSS no título é escapado', str_contains($h, '&lt;script&gt;alert(1)') && !str_contains($h, '<script>alert(1)'));
$idq = anuncio($C, "O'Brien \"ferramenta\" $sufixo", 'doacao');
t('aspas no título persistem sem quebrar a consulta', $idq > 0 && Banco::valor('SELECT titulo FROM objetos WHERE id = ?', [$idq]) === "O'Brien \"ferramenta\" $sufixo");

echo "15. Responsividade (verificação estática do markup)\n";
$h = $V->get('/');
$css = file_get_contents($raiz . '/public/assets/css/app.css');
t('meta viewport presente', str_contains($h, 'name="viewport"'));
t('botão de menu móvel e navegação rotulada', str_contains($h, 'id="menu-btn"') && str_contains($h, 'aria-label="Principal"'));
t('CSS com media query para telas pequenas', (bool)preg_match('/@media \(max-width: 48rem\)/', $css));
t('CSS usa apenas rem para comprimentos', !preg_match('/\d(px|em|vh|vw)\b/', preg_replace('/\d+\.?\d*rem/', '', $css)));
t('página inicial sem anúncios fictícios (todos vêm do banco)', !str_contains($h, 'Lorem'));


echo "16. CPF, segurança, conversas e administração\n";
$E = new Cli($base);
$E->cadastrar('Eva Teste', "teste_f_$sufixo@exemplo.test");
$E->post('/conta/cpf', ['cpf' => '111.111.111-11']);
t('CPF inválido rejeitado', str_contains($E->corpo, 'CPF inválido'));
$cpfE = cpfGerado();
$E->post('/conta/cpf', ['cpf' => $cpfE]);
$linha = Banco::um('SELECT cpf_hash, cpf_final FROM usuarios WHERE email = ?', ["teste_f_$sufixo@exemplo.test"]);
t('CPF guardado só como hash e 2 últimos dígitos', strlen((string)$linha['cpf_hash']) === 64 && $linha['cpf_hash'] !== $cpfE && $linha['cpf_final'] === substr($cpfE, -2));
$F = new Cli($base);
$F->cadastrar('Fábio Teste', "teste_g_$sufixo@exemplo.test");
$F->post('/conta/cpf', ['cpf' => $cpfE]);
t('CPF duplicado em outra conta rejeitado', str_contains($F->corpo, 'já está vinculado'));
$E->post('/conta/cpf', ['cpf' => cpfGerado()]);
t('CPF já informado não pode ser trocado', str_contains($E->corpo, 'não pode ser alterado') && Banco::valor('SELECT cpf_final FROM usuarios WHERE email = ?', ["teste_f_$sufixo@exemplo.test"]) === substr($cpfE, -2));

$antes = (int)Banco::valor('SELECT COUNT(*) FROM objetos');
anuncio($F, "Sem CPF $sufixo", 'emprestimo');
t('publicar empréstimo exige CPF', (int)Banco::valor('SELECT COUNT(*) FROM objetos') === $antes && str_contains($F->final, '/conta'));

$idN = anuncio($A, "Escada $sufixo", 'emprestimo');
$hoje = date('Y-m-d');
$h = $B->get("/anuncios/$idN");
t('data de retirada vem preenchida com hoje', str_contains($h, 'name="retirada" value="' . $hoje . '"') && str_contains($h, 'min="' . $hoje . '"'));
$F->post("/anuncios/$idN/solicitar", ['retirada' => $hoje, 'devolucao' => date('Y-m-d', strtotime('+3 days')), 'termo' => '1']);
t('pedir empréstimo exige CPF', str_contains($F->final, '/conta') && !Banco::valor('SELECT COUNT(*) FROM solicitacoes WHERE objeto_id = ? AND solicitante_id = (SELECT id FROM usuarios WHERE email = ?)', [$idN, "teste_g_$sufixo@exemplo.test"]));
$B->post("/anuncios/$idN/solicitar", ['retirada' => date('Y-m-d', strtotime('-1 day')), 'devolucao' => $hoje, 'termo' => '1']);
t('data de retirada no passado rejeitada no servidor', str_contains($B->corpo, 'data de retirada válida'));
$B->post("/anuncios/$idN/solicitar", ['retirada' => $hoje, 'devolucao' => date('Y-m-d', strtotime('+3 days'))]);
t('empréstimo sem termo de responsabilidade rejeitado', str_contains($B->corpo, 'termo de responsabilidade'));
$sN = sol($B, $idN, ['retirada' => $hoje, 'devolucao' => date('Y-m-d', strtotime('+3 days'))]);
$A->post("/solicitacoes/$sN/acao", ['acao' => 'aceitar']);
$cod = (string)Banco::valor('SELECT codigo_retirada FROM solicitacoes WHERE id = ?', [$sN]);
t('código de retirada de 6 dígitos gerado ao aceitar', (bool)preg_match('/^\d{6}$/', $cod));
$h = $B->get("/solicitacoes/$sN");
t('solicitante vê o código', str_contains($h, substr($cod, 0, 3) . ' ' . substr($cod, 3)));
$h = $A->get("/solicitacoes/$sN");
t('proprietário não vê o código', !str_contains($h, substr($cod, 0, 3) . ' ' . substr($cod, 3)));
$errado = $cod === '000000' ? '111111' : '000000';
$A->post("/solicitacoes/$sN/acao", ['acao' => 'retirada', 'codigo' => $errado]);
t('código errado não registra a retirada', status_sol($sN) === 'aceita' && str_contains($A->corpo, 'incorreto'));
$B->post("/solicitacoes/$sN/acao", ['acao' => 'retirada', 'codigo' => $cod]);
t('solicitante não registra a própria retirada', status_sol($sN) === 'aceita');
$A->post("/solicitacoes/$sN/acao", ['acao' => 'retirada', 'codigo' => $cod, 'estado' => 'Funcionando, com maleta']);
t('código correto registra retirada e estado do objeto', status_sol($sN) === 'em_andamento' && str_contains($B->get("/solicitacoes/$sN"), 'Funcionando, com maleta'));

$idN2 = anuncio($A, "Serra $sufixo", 'emprestimo');
$sN2 = sol($D, $idN2, ['retirada' => $hoje, 'devolucao' => date('Y-m-d', strtotime('+3 days'))]);
$A->post("/solicitacoes/$sN2/acao", ['acao' => 'aceitar']);
$cod2 = (string)Banco::valor('SELECT codigo_retirada FROM solicitacoes WHERE id = ?', [$sN2]);
$errado2 = $cod2 === '000000' ? '111111' : '000000';
for ($i = 0; $i < 5; $i++) {
    $A->post("/solicitacoes/$sN2/acao", ['acao' => 'retirada', 'codigo' => $errado2]);
}
t('após 5 códigos errados um novo código é gerado', str_contains($A->corpo, 'novo código') && status_sol($sN2) === 'aceita');

Banco::exec('UPDATE solicitacoes SET data_devolucao = ? WHERE id = ?', [date('Y-m-d', strtotime('-1 day')), $sN]);
$h = $A->get('/painel');
t('empréstimo vencido aparece como atrasado', str_contains($h, 'Atrasado'));
t('atraso notifica proprietário e solicitante uma única vez', (int)Banco::valor("SELECT COUNT(*) FROM notificacoes WHERE texto LIKE ? ", ['%passou da data de devolução%']) >= 1 && (int)Banco::valor('SELECT aviso_atraso FROM solicitacoes WHERE id = ?', [$sN]) === 1);
$conta = (int)Banco::valor('SELECT COUNT(*) FROM notificacoes');
$A->get('/painel');
t('aviso de atraso não se repete', (int)Banco::valor('SELECT COUNT(*) FROM notificacoes') === $conta);

$G = new Cli($base);
$G->cadastrar('Gabi Teste', "teste_h_$sufixo@exemplo.test");
$g = [anuncio($A, "Doação 1 $sufixo", 'doacao'), anuncio($A, "Doação 2 $sufixo", 'doacao'), anuncio($A, "Doação 3 $sufixo", 'doacao')];
sol($G, $g[0]);
sol($G, $g[1]);
$G->post("/anuncios/{$g[2]}/solicitar", ['mensagem' => 'oi']);
t('conta nova tem limite de 2 solicitações em aberto', str_contains($G->corpo, 'até 2 solicitações'));

$A->post("/solicitacoes/$sN/mensagens", ['texto' => 'Lembre de trazer a escada limpa']);
$h = $B->get('/conversas');
t('caixa de conversas lista a conversa com mensagem nova', str_contains($h, 'Abrir conversa') && str_contains($h, 'Lembre de trazer') && str_contains($h, '1 nova'));
t('menu mostra contador de mensagens não lidas', str_contains($B->get('/termos'), 'mensagens não lidas'));
$B->get("/solicitacoes/$sN");
t('abrir a conversa marca como lida', !Banco::valor('SELECT COUNT(*) FROM mensagens WHERE solicitacao_id = ? AND lida = 0 AND autor_id <> (SELECT id FROM usuarios WHERE email = ?)', [$sN, $emailB]) && !str_contains($B->get('/termos'), 'mensagens não lidas'));
$V->get('/conversas');
t('conversas exige login', str_contains($V->final, '/entrar'));

$C->post("/admin/anuncios/$idN/editar", ['titulo' => "Escada reforçada $sufixo", 'descricao' => 'Descrição editada pelo administrador.', 'categoria' => '1', 'conservacao' => 'bom', 'modalidade' => 'emprestimo', 'bairro' => 'Centro']);
t('admin edita anúncio de outro usuário', Banco::valor('SELECT titulo FROM objetos WHERE id = ?', [$idN]) === "Escada reforçada $sufixo");
$B->post("/admin/anuncios/{$g[0]}/editar", ['titulo' => 'Invadido', 'descricao' => 'Descrição qualquer válida.', 'categoria' => '1', 'conservacao' => 'bom', 'modalidade' => 'doacao', 'bairro' => 'X']);
t('usuário comum não edita pela rota admin', $B->codigo === 403);
$C->post("/admin/anuncios/$idN/status", ['status' => 'pausado']);
t('admin não pausa objeto com empréstimo ativo', status_obj($idN) !== 'pausado');
$C->post("/admin/anuncios/{$g[2]}/status", ['status' => 'pausado']);
t('admin altera status de anúncio livre', status_obj($g[2]) === 'pausado');
$C->post("/admin/anuncios/$idN/excluir");
t('admin não exclui anúncio com histórico', (bool)Banco::valor('SELECT 1 FROM objetos WHERE id = ?', [$idN]));
$C->post("/admin/anuncios/{$g[2]}/excluir");
t('admin exclui anúncio sem histórico', !Banco::valor('SELECT 1 FROM objetos WHERE id = ?', [$g[2]]));
$idG = (int)Banco::valor('SELECT id FROM usuarios WHERE email = ?', ["teste_h_$sufixo@exemplo.test"]);
$C->post("/admin/usuarios/$idG/editar", ['nome' => 'Gabi Editada', 'bairro' => 'Amambaí', 'ativo' => '1']);
t('admin edita dados de usuário', Banco::valor('SELECT nome FROM usuarios WHERE id = ?', [$idG]) === 'Gabi Editada');
$B->post("/admin/usuarios/$idG/editar", ['nome' => 'Hack', 'bairro' => 'X', 'ativo' => '1']);
t('usuário comum não edita usuários', $B->codigo === 403 && Banco::valor('SELECT nome FROM usuarios WHERE id = ?', [$idG]) === 'Gabi Editada');
$idE = (int)Banco::valor('SELECT id FROM usuarios WHERE email = ?', ["teste_f_$sufixo@exemplo.test"]);
$C->post("/admin/usuarios/$idE/editar", ['acao' => 'limpar_cpf']);
t('admin remove CPF informado errado', Banco::valor('SELECT cpf_hash FROM usuarios WHERE id = ?', [$idE]) === null);
$C->post('/admin/categorias', ['nome' => "Brinquedos $sufixo", 'icone' => 'jogo']);
$idc = (int)Banco::valor('SELECT id FROM categorias WHERE nome = ?', ["Brinquedos $sufixo"]);
t('admin cria categoria', $idc > 0);
$C->post("/admin/categorias/$idc", ['nome' => "Brinquedos e jogos $sufixo"]);
t('admin renomeia categoria', Banco::valor('SELECT nome FROM categorias WHERE id = ?', [$idc]) === "Brinquedos e jogos $sufixo");
$B->post('/admin/categorias', ['nome' => "Intruso $sufixo", 'icone' => 'caixa']);
t('usuário comum não cria categoria', !Banco::valor('SELECT 1 FROM categorias WHERE nome = ?', ["Intruso $sufixo"]));
$h = $C->get('/admin?q=' . urlencode("Escada reforçada $sufixo"));
t('busca do admin filtra anúncios', str_contains($h, "Escada reforçada $sufixo") && !str_contains($h, "Serra $sufixo"));
t('admin não vê CPF completo', !str_contains($C->get('/admin'), $cpfE));

echo "\nResultado: $ok aprovados, $falhas falhas\n";
exit($falhas ? 1 : 0);

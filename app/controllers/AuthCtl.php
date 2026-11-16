<?php
class AuthCtl extends Ctl
{
    public function formLogin(): void
    {
        Visao::render('login', ['titulo' => 'Entrar']);
    }

    public function login(): void
    {
        $email = mb_strtolower(post('email'));
        $senha = (string)($_POST['senha'] ?? '');
        $u = $email !== '' ? Usuarios::porEmail($email) : null;
        if ($u && $u['bloqueado_ate'] && strtotime($u['bloqueado_ate']) > time()) {
            $this->voltar('/entrar', 'Muitas tentativas incorretas. Tente novamente em alguns minutos.');
        }
        $hash = $u['senha_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        if (!password_verify($senha, $hash) || !$u) {
            if ($u) {
                Usuarios::registrarFalha((int)$u['id']);
            }
            $this->voltar('/entrar', 'E-mail ou senha incorretos.');
        }
        if (!$u['ativo']) {
            $this->voltar('/entrar', 'Esta conta está desativada. Entre em contato com a moderação.');
        }
        Usuarios::zerarFalhas((int)$u['id']);
        if (password_needs_rehash($u['senha_hash'], PASSWORD_DEFAULT)) {
            Usuarios::trocarSenha((int)$u['id'], $senha);
        }
        Sessao::entrar((int)$u['id']);
        $this->sucesso('/painel', 'Bem-vindo(a) de volta, ' . $u['nome'] . '!');
    }

    public function formCadastro(): void
    {
        Visao::render('cadastro', ['titulo' => 'Criar conta']);
    }

    public function cadastro(): void
    {
        $nome = post('nome');
        $email = mb_strtolower(post('email'));
        $bairro = post('bairro');
        $senha = (string)($_POST['senha'] ?? '');
        $senha2 = (string)($_POST['senha2'] ?? '');
        $erros = [];
        if (!$this->tamanho($nome, 2, 80)) {
            $erros[] = 'Informe seu nome (de 2 a 80 caracteres).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
            $erros[] = 'Informe um e-mail válido.';
        }
        if (!$this->tamanho($bairro, 2, 80)) {
            $erros[] = 'Informe seu bairro (de 2 a 80 caracteres).';
        }
        if ($m = $this->senhaValida($senha, $senha2)) {
            $erros[] = $m;
        }
        if (post('termos') !== '1') {
            $erros[] = 'Aceite os Termos de Uso e a Política de Privacidade para continuar.';
        }
        if (!$erros && Usuarios::porEmail($email)) {
            $erros[] = 'Este e-mail já está cadastrado.';
        }
        if ($erros) {
            $this->voltar('/cadastro', $erros);
        }
        try {
            $id = Usuarios::criar($nome, $email, $senha, $bairro);
        } catch (PDOException $ex) {
            $this->voltar('/cadastro', 'Este e-mail já está cadastrado.');
        }
        Sessao::entrar($id);
        $this->sucesso('/painel', 'Conta criada com sucesso. Bem-vindo(a) ao Compartilha Bairro!');
    }

    public function sair(): void
    {
        Sessao::sair();
        session_start();
        Sessao::flash('ok', 'Você saiu da sua conta.');
        redirecionar('/');
    }

    public function formEsqueci(): void
    {
        Visao::render('esqueci', ['titulo' => 'Recuperar senha']);
    }

    public function esqueci(): void
    {
        $email = mb_strtolower(post('email'));
        $u = $email !== '' ? Usuarios::porEmail($email) : null;
        if ($u && $u['ativo']) {
            $token = Usuarios::gerarToken((int)$u['id']);
            $host = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
            if (!preg_match('/^[A-Za-z0-9.\-:]+$/', $host)) {
                $host = 'localhost';
            }
            $esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $publica = rtrim((string)$GLOBALS['config']['url_publica'], '/');
            $link = ($publica !== '' ? $publica . url('/redefinir/' . $token) : "$esquema://$host" . url('/redefinir/' . $token));
            file_put_contents(RAIZ . '/storage/emails.log', date('c') . " | para: $email | link: $link\n", FILE_APPEND | LOCK_EX);
        }
        $this->sucesso('/esqueci', 'Se o e-mail estiver cadastrado, as instruções foram geradas. Em ambiente local, o link fica no arquivo storage/emails.log.');
    }

    public function formRedefinir(string $token): void
    {
        if (!Usuarios::porToken($token)) {
            $this->voltar('/esqueci', 'Este link de recuperação é inválido ou expirou. Solicite um novo.');
        }
        Visao::render('redefinir', ['titulo' => 'Nova senha', 'token' => $token]);
    }

    public function redefinir(string $token): void
    {
        $u = Usuarios::porToken($token);
        if (!$u) {
            $this->voltar('/esqueci', 'Este link de recuperação é inválido ou expirou. Solicite um novo.');
        }
        if ($m = $this->senhaValida((string)($_POST['senha'] ?? ''), (string)($_POST['senha2'] ?? ''))) {
            $this->voltar('/redefinir/' . $token, $m);
        }
        Usuarios::trocarSenha((int)$u['id'], (string)$_POST['senha']);
        $this->sucesso('/entrar', 'Senha alterada. Entre com a nova senha.');
    }
}

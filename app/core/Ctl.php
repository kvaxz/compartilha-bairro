<?php
abstract class Ctl
{
    protected function voltar(string $rota, $erros): never
    {
        foreach ((array)$erros as $m) {
            Sessao::flash('erro', $m);
        }
        Sessao::guardarAntigo($_POST);
        redirecionar($rota);
    }

    protected function sucesso(string $rota, string $msg): never
    {
        Sessao::flash('ok', $msg);
        redirecionar($rota);
    }

    protected function exigeCpf(string $msg): void
    {
        if (!Sessao::usuario()['cpf_hash']) {
            $this->voltar('/conta#cpf', $msg);
        }
    }

    protected function tamanho(string $s, int $min, int $max): bool
    {
        $n = mb_strlen($s);
        return $n >= $min && $n <= $max;
    }

    protected function senhaValida(string $senha, string $senha2): ?string
    {
        if (strlen($senha) < 8 || strlen($senha) > 72) {
            return 'A senha deve ter entre 8 e 72 caracteres.';
        }
        if ($senha !== $senha2) {
            return 'A confirmação da senha não confere.';
        }
        return null;
    }
}

<?php
class Cpf
{
    public static function normalizar(string $cpf): ?string
    {
        $d = preg_replace('/\D/', '', $cpf);
        if (strlen($d) !== 11 || preg_match('/^(\d)\1{10}$/', $d)) {
            return null;
        }
        for ($t = 9; $t < 11; $t++) {
            $soma = 0;
            for ($i = 0; $i < $t; $i++) {
                $soma += (int)$d[$i] * ($t + 1 - $i);
            }
            if ((int)$d[$t] !== (($soma * 10) % 11) % 10) {
                return null;
            }
        }
        return $d;
    }

    public static function hash(string $digitos): string
    {
        return hash_hmac('sha256', $digitos, self::chave());
    }

    private static function chave(): string
    {
        $arq = RAIZ . '/storage/chave.key';
        if (!is_file($arq)) {
            file_put_contents($arq, bin2hex(random_bytes(32)), LOCK_EX);
            @chmod($arq, 0600);
        }
        return trim((string)file_get_contents($arq));
    }
}

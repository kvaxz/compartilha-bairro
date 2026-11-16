<?php
class Upload
{
    private const MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const EXTENSOES = ['jpg', 'jpeg', 'png', 'webp'];

    public static function salvar(?array $arq, string $sub): array
    {
        if ($arq === null || !isset($arq['error']) || $arq['error'] === UPLOAD_ERR_NO_FILE) {
            return [true, null];
        }
        if ($arq['error'] === UPLOAD_ERR_INI_SIZE || $arq['error'] === UPLOAD_ERR_FORM_SIZE) {
            return [false, 'A imagem excede o tamanho máximo permitido.'];
        }
        if ($arq['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($arq['tmp_name'])) {
            return [false, 'Não foi possível receber a imagem. Tente novamente.'];
        }
        $max = (int)$GLOBALS['config']['upload_max'];
        if ($arq['size'] > $max || filesize($arq['tmp_name']) > $max) {
            return [false, 'A imagem deve ter no máximo ' . round($max / 1048576, 1) . ' MB.'];
        }
        $ext = strtolower(pathinfo((string)$arq['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, self::EXTENSOES, true) || substr_count((string)$arq['name'], '.') > 1) {
            return [false, 'Envie uma imagem JPG, PNG ou WebP com nome de arquivo simples.'];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($arq['tmp_name']);
        if (!isset(self::MIMES[$mime])) {
            return [false, 'O arquivo enviado não é uma imagem JPG, PNG ou WebP válida.'];
        }
        $info = @getimagesize($arq['tmp_name']);
        if ($info === false || $info[0] > 6000 || $info[1] > 6000 || $info[0] < 50 || $info[1] < 50) {
            return [false, 'A imagem é inválida ou tem dimensões fora do permitido.'];
        }
        $dir = RAIZ . '/public/uploads/' . $sub;
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            return [false, 'Não foi possível armazenar a imagem.'];
        }
        $nome = bin2hex(random_bytes(16)) . '.' . self::MIMES[$mime];
        if (!move_uploaded_file($arq['tmp_name'], "$dir/$nome")) {
            return [false, 'Não foi possível armazenar a imagem.'];
        }
        chmod("$dir/$nome", 0644);
        return [true, "$sub/$nome"];
    }

    public static function apagar(?string $rel): void
    {
        if ($rel && preg_match('~^(objetos|perfis)/[a-f0-9]{32}\.(jpg|png|webp)$~', $rel)) {
            @unlink(RAIZ . '/public/uploads/' . $rel);
        }
    }
}

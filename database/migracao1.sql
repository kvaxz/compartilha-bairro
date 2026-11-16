USE compartilha_bairro;

ALTER TABLE usuarios
    ADD COLUMN IF NOT EXISTS cpf_hash CHAR(64) NULL AFTER bairro,
    ADD COLUMN IF NOT EXISTS cpf_final CHAR(2) NULL AFTER cpf_hash;
ALTER TABLE usuarios ADD UNIQUE KEY IF NOT EXISTS uq_usuarios_cpf (cpf_hash);

ALTER TABLE mensagens
    ADD COLUMN IF NOT EXISTS lida TINYINT(1) NOT NULL DEFAULT 0 AFTER texto;
UPDATE mensagens SET lida = 1 WHERE lida = 0 AND id > 0 AND criado_em < NOW();

ALTER TABLE solicitacoes
    ADD COLUMN IF NOT EXISTS codigo_retirada CHAR(6) NULL,
    ADD COLUMN IF NOT EXISTS tentativas_codigo TINYINT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS estado_retirada VARCHAR(300) NULL,
    ADD COLUMN IF NOT EXISTS termo_aceito_em DATETIME NULL,
    ADD COLUMN IF NOT EXISTS aviso_atraso TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE mensagens ADD KEY IF NOT EXISTS ix_mensagens_lida (solicitacao_id, autor_id, lida);

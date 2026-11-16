CREATE DATABASE IF NOT EXISTS compartilha_bairro CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE compartilha_bairro;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(80) NOT NULL,
    email VARCHAR(120) NOT NULL,
    senha_hash VARCHAR(255) NOT NULL,
    bairro VARCHAR(80) NOT NULL,
    cpf_hash CHAR(64) NULL,
    cpf_final CHAR(2) NULL,
    foto VARCHAR(80) NULL,
    papel ENUM('usuario','admin') NOT NULL DEFAULT 'usuario',
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    falhas TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bloqueado_ate DATETIME NULL,
    reset_hash CHAR(64) NULL,
    reset_expira DATETIME NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_usuarios_email (email),
    UNIQUE KEY uq_usuarios_cpf (cpf_hash),
    KEY ix_usuarios_reset (reset_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categorias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(60) NOT NULL,
    slug VARCHAR(60) NOT NULL,
    icone VARCHAR(20) NOT NULL DEFAULT 'caixa',
    UNIQUE KEY uq_categorias_slug (slug),
    UNIQUE KEY uq_categorias_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS objetos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    categoria_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(100) NOT NULL,
    descricao TEXT NOT NULL,
    conservacao ENUM('novo','excelente','bom','uso') NOT NULL,
    modalidade ENUM('emprestimo','doacao','troca') NOT NULL,
    bairro VARCHAR(80) NOT NULL,
    foto VARCHAR(80) NULL,
    status ENUM('disponivel','reservado','indisponivel','pausado','arquivado','removido') NOT NULL DEFAULT 'disponivel',
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY ix_objetos_busca (status, categoria_id, modalidade, criado_em),
    KEY ix_objetos_bairro (bairro),
    KEY ix_objetos_usuario (usuario_id, status),
    CONSTRAINT fk_objetos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    CONSTRAINT fk_objetos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS solicitacoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    objeto_id INT UNSIGNED NOT NULL,
    solicitante_id INT UNSIGNED NOT NULL,
    proprietario_id INT UNSIGNED NOT NULL,
    modalidade ENUM('emprestimo','doacao','troca') NOT NULL,
    status ENUM('pendente','aceita','recusada','cancelada','em_andamento','concluida') NOT NULL DEFAULT 'pendente',
    data_retirada DATE NULL,
    data_devolucao DATE NULL,
    mensagem VARCHAR(500) NULL,
    oferta VARCHAR(200) NULL,
    retirada_em DATETIME NULL,
    conf_proprietario TINYINT(1) NOT NULL DEFAULT 0,
    conf_solicitante TINYINT(1) NOT NULL DEFAULT 0,
    concluida_em DATETIME NULL,
    codigo_retirada CHAR(6) NULL,
    tentativas_codigo TINYINT UNSIGNED NOT NULL DEFAULT 0,
    estado_retirada VARCHAR(300) NULL,
    termo_aceito_em DATETIME NULL,
    aviso_atraso TINYINT(1) NOT NULL DEFAULT 0,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    reserva_objeto INT UNSIGNED GENERATED ALWAYS AS (IF(status IN ('aceita','em_andamento'), objeto_id, NULL)) STORED,
    UNIQUE KEY uq_solicitacoes_reserva (reserva_objeto),
    KEY ix_solicitacoes_objeto (objeto_id, status),
    KEY ix_solicitacoes_solicitante (solicitante_id, status),
    KEY ix_solicitacoes_proprietario (proprietario_id, status),
    CONSTRAINT fk_solicitacoes_objeto FOREIGN KEY (objeto_id) REFERENCES objetos(id),
    CONSTRAINT fk_solicitacoes_solicitante FOREIGN KEY (solicitante_id) REFERENCES usuarios(id),
    CONSTRAINT fk_solicitacoes_proprietario FOREIGN KEY (proprietario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mensagens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    solicitacao_id INT UNSIGNED NOT NULL,
    autor_id INT UNSIGNED NOT NULL,
    texto VARCHAR(1000) NOT NULL,
    lida TINYINT(1) NOT NULL DEFAULT 0,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_mensagens_solicitacao (solicitacao_id, id),
    KEY ix_mensagens_lida (solicitacao_id, autor_id, lida),
    CONSTRAINT fk_mensagens_solicitacao FOREIGN KEY (solicitacao_id) REFERENCES solicitacoes(id) ON DELETE CASCADE,
    CONSTRAINT fk_mensagens_autor FOREIGN KEY (autor_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS avaliacoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    solicitacao_id INT UNSIGNED NOT NULL,
    avaliador_id INT UNSIGNED NOT NULL,
    avaliado_id INT UNSIGNED NOT NULL,
    nota TINYINT UNSIGNED NOT NULL,
    comentario VARCHAR(500) NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_avaliacoes (solicitacao_id, avaliador_id, avaliado_id),
    KEY ix_avaliacoes_avaliado (avaliado_id),
    CONSTRAINT ck_avaliacoes_nota CHECK (nota BETWEEN 1 AND 5),
    CONSTRAINT ck_avaliacoes_auto CHECK (avaliador_id <> avaliado_id),
    CONSTRAINT fk_avaliacoes_solicitacao FOREIGN KEY (solicitacao_id) REFERENCES solicitacoes(id),
    CONSTRAINT fk_avaliacoes_avaliador FOREIGN KEY (avaliador_id) REFERENCES usuarios(id),
    CONSTRAINT fk_avaliacoes_avaliado FOREIGN KEY (avaliado_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS denuncias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    denunciante_id INT UNSIGNED NOT NULL,
    objeto_id INT UNSIGNED NULL,
    usuario_id INT UNSIGNED NULL,
    tipo ENUM('anuncio_inadequado','objeto_proibido','fraude','comportamento_abusivo') NOT NULL,
    descricao VARCHAR(1000) NOT NULL,
    status ENUM('aberta','analisada','arquivada') NOT NULL DEFAULT 'aberta',
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_denuncias_status (status, criado_em),
    CONSTRAINT fk_denuncias_denunciante FOREIGN KEY (denunciante_id) REFERENCES usuarios(id),
    CONSTRAINT fk_denuncias_objeto FOREIGN KEY (objeto_id) REFERENCES objetos(id) ON DELETE SET NULL,
    CONSTRAINT fk_denuncias_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notificacoes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    texto VARCHAR(200) NOT NULL,
    link VARCHAR(160) NULL,
    lida TINYINT(1) NOT NULL DEFAULT 0,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY ix_notificacoes_usuario (usuario_id, lida, id),
    CONSTRAINT fk_notificacoes_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categorias (nome, slug, icone) VALUES
('Ferramentas', 'ferramentas', 'ferramenta'),
('Livros', 'livros', 'livro'),
('Jogos', 'jogos', 'jogo'),
('Utensílios domésticos', 'utensilios-domesticos', 'casa'),
('Jardinagem', 'jardinagem', 'folha'),
('Equipamentos de lazer', 'equipamentos-de-lazer', 'barraca'),
('Outros', 'outros', 'caixa');

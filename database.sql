-- =====================================================================
-- Banco de Ideias e Anotações (versão 2)
-- O jeito mais fácil de instalar é abrir http://localhost/banco_ideias
-- no navegador: o instalador roda este arquivo sozinho.
-- Para instalar manualmente, veja o README.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS banco_ideias
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE banco_ideias;

CREATE TABLE IF NOT EXISTS usuarios (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    nome  VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categorias: as que têm usuario_id NULL são padrão do sistema;
-- as demais são personalizadas de cada usuário.
CREATE TABLE IF NOT EXISTS categorias (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id      INT NULL,
    nome            VARCHAR(60) NOT NULL,
    icone           VARCHAR(40) NOT NULL DEFAULT 'bi-tag',
    cor             VARCHAR(20) NOT NULL DEFAULT 'secondary',
    dica_referencia VARCHAR(120) NULL,
    usa_projeto     TINYINT(1) NOT NULL DEFAULT 0,  -- 1 = mostra estágio e dificuldade
    ativa           TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_categoria_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS anotacoes (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id    INT NOT NULL,
    categoria_id  INT NOT NULL,
    titulo        VARCHAR(150) NOT NULL,
    conteudo      MEDIUMTEXT NOT NULL,
    referencia    VARCHAR(255) NULL,
    dificuldade   ENUM('Fácil', 'Média', 'Difícil') NULL,
    estagio       ENUM('Rascunho', 'Validando', 'Em execução') NULL,
    favorita      TINYINT(1) NOT NULL DEFAULT 0,
    arquivada     TINYINT(1) NOT NULL DEFAULT 0,
    excluida_em   DATETIME NULL,  -- preenchido = está na lixeira
    data_registro DATE NOT NULL,
    criado_em     DATETIME NOT NULL,
    atualizado_em DATETIME NOT NULL,
    INDEX idx_anotacoes_usuario (usuario_id, excluida_em, arquivada),
    CONSTRAINT fk_anotacao_usuario   FOREIGN KEY (usuario_id)   REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT fk_anotacao_categoria FOREIGN KEY (categoria_id) REFERENCES categorias(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A collation utf8mb4_unicode_ci ignora maiúsculas e acentos,
-- então "Hábitos" e "habitos" contam como a mesma etiqueta.
CREATE TABLE IF NOT EXISTS etiquetas (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    nome       VARCHAR(40) NOT NULL,
    UNIQUE KEY uk_etiqueta_usuario_nome (usuario_id, nome),
    CONSTRAINT fk_etiqueta_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS anotacao_etiqueta (
    anotacao_id INT NOT NULL,
    etiqueta_id INT NOT NULL,
    PRIMARY KEY (anotacao_id, etiqueta_id),
    CONSTRAINT fk_ae_anotacao FOREIGN KEY (anotacao_id) REFERENCES anotacoes(id) ON DELETE CASCADE,
    CONSTRAINT fk_ae_etiqueta FOREIGN KEY (etiqueta_id) REFERENCES etiquetas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Categorias padrão (INSERT IGNORE: rodar de novo não duplica)
INSERT IGNORE INTO categorias (id, usuario_id, nome, icone, cor, dica_referencia, usa_projeto) VALUES
(1, NULL, 'Ideias',           'bi-lightbulb',        'warning',   'Ex.: onde a ideia surgiu ou um link de inspiração', 0),
(2, NULL, 'Livros',           'bi-book',             'primary',   'Ex.: Hábitos Atômicos — James Clear, p. 45', 0),
(3, NULL, 'Filmes e séries',  'bi-film',             'danger',    'Ex.: nome do filme (ano) ou da série — T2E5', 0),
(4, NULL, 'Estudos bíblicos', 'bi-journal-bookmark', 'success',   'Ex.: Romanos 8:28-39', 0),
(5, NULL, 'Estudos',          'bi-mortarboard',      'info',      'Ex.: Cálculo I — Aula 7', 0),
(6, NULL, 'Pessoal',          'bi-person-heart',     'secondary', 'Opcional', 0),
(7, NULL, 'Projetos',         'bi-kanban',           'dark',      'Ex.: link do repositório ou do documento', 1);

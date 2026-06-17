-- ============================================================
-- MandaBrasa — banco.sql
-- Criação completa do banco de dados
-- Execute no MySQL/MariaDB antes de rodar o projeto
-- ============================================================

CREATE DATABASE IF NOT EXISTS mandabrasa
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE mandabrasa;

-- ── Categorias de serviço ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS categorias (
  id     INT          NOT NULL AUTO_INCREMENT,
  nome   VARCHAR(60)  NOT NULL,
  icone  VARCHAR(10)  NOT NULL DEFAULT '🔨',
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO categorias (nome, icone) VALUES
  ('Encanador',   '🔧'),
  ('Eletricista', '⚡'),
  ('Diarista',    '🏠'),
  ('Costureira',  '✂️'),
  ('Pedreiro',    '🧱'),
  ('Pintor',      '🖌️'),
  ('Jardineiro',  '🌿'),
  ('Marceneiro',  '🪚');

-- ── Usuários (base comum) ────────────────────────────────────
CREATE TABLE IF NOT EXISTS usuarios (
  id          INT          NOT NULL AUTO_INCREMENT,
  nome        VARCHAR(120) NOT NULL,
  email       VARCHAR(180) NOT NULL UNIQUE,
  senha_hash  VARCHAR(255) NOT NULL,
  tipo        ENUM('prestador','contratante') NOT NULL DEFAULT 'contratante',
  telefone    VARCHAR(20),
  criado_em   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Prestadores (perfil estendido) ───────────────────────────
CREATE TABLE IF NOT EXISTS prestadores (
  id          INT          NOT NULL AUTO_INCREMENT,
  usuario_id  INT          NOT NULL,
  bairro      VARCHAR(120) NOT NULL,
  cidade      VARCHAR(120) NOT NULL DEFAULT 'Recife',
  bio         TEXT,
  foto_url    VARCHAR(255),
  nota_media  DECIMAL(3,1) NOT NULL DEFAULT 0.0,
  ativo       TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uk_usuario (usuario_id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Contratantes (perfil do cliente) ─────────────────────────
CREATE TABLE IF NOT EXISTS contratantes (
  id          INT          NOT NULL AUTO_INCREMENT,
  usuario_id  INT          NOT NULL,
  bairro      VARCHAR(120),
  PRIMARY KEY (id),
  UNIQUE KEY uk_usuario (usuario_id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Serviços oferecidos ───────────────────────────────────────
CREATE TABLE IF NOT EXISTS servicos (
  id              INT            NOT NULL AUTO_INCREMENT,
  prestador_id    INT            NOT NULL,
  categoria_id    INT            NOT NULL,
  titulo          VARCHAR(150)   NOT NULL,
  descricao       TEXT,
  preco_estimado  DECIMAL(10,2),
  disponivel      TINYINT(1)     NOT NULL DEFAULT 1,
  criado_em       TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (prestador_id) REFERENCES prestadores(id) ON DELETE CASCADE,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Avaliações ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS avaliacoes (
  id              INT       NOT NULL AUTO_INCREMENT,
  prestador_id    INT       NOT NULL,
  contratante_id  INT       NOT NULL,
  nota            TINYINT   NOT NULL CHECK (nota BETWEEN 1 AND 5),
  comentario      TEXT,
  criado_em       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_aval (prestador_id, contratante_id),
  FOREIGN KEY (prestador_id)   REFERENCES prestadores(id)  ON DELETE CASCADE,
  FOREIGN KEY (contratante_id) REFERENCES contratantes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Trigger: atualiza nota_media automaticamente ──────────────
DELIMITER $$
CREATE TRIGGER atualiza_nota AFTER INSERT ON avaliacoes
FOR EACH ROW
BEGIN
  UPDATE prestadores
  SET nota_media = (
    SELECT ROUND(AVG(nota), 1)
    FROM avaliacoes
    WHERE prestador_id = NEW.prestador_id
  )
  WHERE id = NEW.prestador_id;
END$$
DELIMITER ;

-- ── Mensagens do Fale Conosco ────────────────────────────────
CREATE TABLE IF NOT EXISTS contatos (
  id          INT          NOT NULL AUTO_INCREMENT,
  nome        VARCHAR(120) NOT NULL,
  email       VARCHAR(180) NOT NULL,
  mensagem    TEXT         NOT NULL,
  usuario_id  INT          NULL,
  ip          VARCHAR(45)  NULL,
  lido        TINYINT(1)   NOT NULL DEFAULT 0,
  criado_em   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Dados de exemplo ─────────────────────────────────────────
-- Senha padrão para todos: "senha123" (hash bcrypt)
INSERT INTO usuarios (nome, email, senha_hash, tipo, telefone) VALUES
  ('João da Silva',   'joao@email.com',  '$2y$10$examplehashhere1234567890abcdef', 'prestador',    '81991110001'),
  ('Maria de Fátima', 'maria@email.com', '$2y$10$examplehashhere1234567890abcdef', 'prestador',    '81991110002'),
  ('Raimundo Costa',  'raimundo@email.com','$2y$10$examplehashhere1234567890abcdef','prestador',   '81991110003'),
  ('Ana Souza',       'ana@email.com',   '$2y$10$examplehashhere1234567890abcdef', 'contratante',  '81991110004');

INSERT INTO prestadores (usuario_id, bairro, bio, nota_media) VALUES
  (1, 'Afogados',    'Conserto de vazamentos, instalação de pias e chuveiros. 12 anos de experiência.', 4.9),
  (2, 'Casa Amarela','Limpeza residencial e comercial. Disponível de seg a sáb, manhã e tarde.', 5.0),
  (3, 'Beberibe',    'Instalações, quadros de distribuição, tomadas e iluminação. Laudo incluso.', 4.8);

INSERT INTO contratantes (usuario_id, bairro) VALUES (4, 'Boa Viagem');

INSERT INTO servicos (prestador_id, categoria_id, titulo, preco_estimado, disponivel) VALUES
  (1, 1, 'Conserto de vazamento',      80.00,  1),
  (2, 3, 'Limpeza residencial',        120.00, 1),
  (3, 2, 'Instalação elétrica geral', 150.00, 1);

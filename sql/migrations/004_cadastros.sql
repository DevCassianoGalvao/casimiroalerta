-- Etapa 4: cadastros administrativos (categorias, bairros, áreas, modelos, secretarias, configurações).

ALTER TABLE categorias
  ADD COLUMN ativo TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN atualizado_em DATETIME NULL;

ALTER TABLE bairros
  ADD COLUMN fonte VARCHAR(160) NULL,
  ADD COLUMN atualizado_em DATETIME NULL;

ALTER TABLE areas_risco
  ADD COLUMN ativo TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN fonte VARCHAR(160) NULL,
  ADD COLUMN atualizado_em DATETIME NULL;

ALTER TABLE modelos_alerta
  ADD COLUMN ativo TINYINT(1) NOT NULL DEFAULT 1,
  ADD COLUMN ordem INT NOT NULL DEFAULT 0,
  ADD COLUMN atualizado_em DATETIME NULL;

CREATE TABLE IF NOT EXISTS secretarias (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(160) NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  ordem INT NOT NULL DEFAULT 0,
  criado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_secretaria_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO secretarias (nome, ordem, criado_em) VALUES
  ('Obras', 1, NOW()), ('Meio Ambiente', 2, NOW()), ('Serviços Públicos', 3, NOW()),
  ('Saúde', 4, NOW()), ('Assistência Social', 5, NOW()), ('Trânsito', 6, NOW());

-- Valores do config que o coordenador pode mudar pela tela (lista fechada em app/lib/cadastros.php).
CREATE TABLE IF NOT EXISTS configuracoes (
  chave VARCHAR(80) NOT NULL,
  valor TEXT NOT NULL,
  atualizado_em DATETIME NOT NULL,
  atualizado_por INT UNSIGNED NULL,
  PRIMARY KEY (chave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

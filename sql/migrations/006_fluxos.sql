-- Etapa 6: laudo selado, FIDE, moderação.

-- Laudo de vistoria: cada vistoria vira um documento fechado. O conteúdo impresso fica
-- congelado em "conteudo" (JSON) e o "hash" (SHA-256) permite conferir que nada mudou.
-- Correção não edita: gera nova versão que aponta para a anterior.
ALTER TABLE vistorias
  ADD COLUMN numero VARCHAR(20) DEFAULT NULL,
  ADD COLUMN versao INT UNSIGNED NOT NULL DEFAULT 1,
  ADD COLUMN substitui_id INT UNSIGNED DEFAULT NULL,
  ADD COLUMN motivo_retificacao VARCHAR(300) DEFAULT NULL,
  ADD COLUMN conteudo MEDIUMTEXT DEFAULT NULL,
  ADD COLUMN hash CHAR(64) DEFAULT NULL,
  ADD COLUMN codigo VARCHAR(16) DEFAULT NULL,
  ADD COLUMN selado_em DATETIME DEFAULT NULL,
  ADD UNIQUE KEY u_numero (numero),
  ADD UNIQUE KEY u_codigo (codigo);

-- Dados do FIDE que não saem do sistema (preenchidos pela Defesa Civil).
CREATE TABLE IF NOT EXISTS eventos_fide (
  evento VARCHAR(120) NOT NULL PRIMARY KEY,
  dados TEXT NOT NULL,                    -- JSON
  atualizado_em DATETIME NOT NULL,
  atualizado_por INT UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Moderação: oculta sem apagar (o original fica para o histórico e a auditoria).
ALTER TABLE aviso_fotos
  ADD COLUMN oculta TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN oculta_motivo VARCHAR(200) DEFAULT NULL,
  ADD COLUMN oculta_por INT UNSIGNED DEFAULT NULL,
  ADD COLUMN oculta_em DATETIME DEFAULT NULL;

ALTER TABLE avisos
  ADD COLUMN descricao_oculta TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN descricao_oculta_motivo VARCHAR(200) DEFAULT NULL;

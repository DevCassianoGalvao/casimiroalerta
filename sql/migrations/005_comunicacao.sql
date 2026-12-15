-- Etapa 5: envio real (Brevo), webhooks, aviso ao plantão.

ALTER TABLE emails_saida
  ADD COLUMN proxima_em DATETIME NULL,
  ADD COLUMN lote VARCHAR(24) NULL,
  ADD COLUMN provedor_id VARCHAR(120) NULL,
  ADD COLUMN evento VARCHAR(20) NULL,
  ADD COLUMN evento_em DATETIME NULL,
  ADD KEY idx_es_provedor (provedor_id),
  ADD KEY idx_es_lote (lote);

-- status: fila | enviando | enviado (aceito pelo provedor) | entregue | erro
ALTER TABLE alerta_envios
  MODIFY status VARCHAR(12) NOT NULL DEFAULT 'fila',
  ADD COLUMN tentativas INT NOT NULL DEFAULT 0,
  ADD COLUMN lote VARCHAR(24) NULL,
  ADD COLUMN provedor_id VARCHAR(120) NULL,
  ADD COLUMN erro VARCHAR(255) NULL,
  ADD COLUMN enviado_em DATETIME NULL,
  ADD COLUMN proxima_em DATETIME NULL,
  ADD KEY k_lote (lote),
  ADD KEY k_provedor (provedor_id);

-- Eventos recebidos dos provedores (sem o e-mail: só o hash), para conferência.
CREATE TABLE IF NOT EXISTS webhook_eventos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  provedor VARCHAR(20) NOT NULL,
  evento VARCHAR(30) NOT NULL,
  provedor_id VARCHAR(120) NULL,
  email_hash CHAR(64) NULL,
  resultado VARCHAR(120) NULL,
  criado_em DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY k_we_prov (provedor_id),
  KEY k_we_data (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Avisos ao plantão (Telegram e e-mail): caso novo de prioridade alta e escalonamento.
CREATE TABLE IF NOT EXISTS plantao_avisos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  aviso_id INT UNSIGNED NOT NULL,
  motivo VARCHAR(20) NOT NULL,
  canal VARCHAR(12) NOT NULL,
  texto TEXT NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'fila',
  tentativas INT NOT NULL DEFAULT 0,
  erro VARCHAR(255) NULL,
  criado_em DATETIME NOT NULL,
  enviado_em DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_plantao (aviso_id, motivo, canal),
  KEY k_pl_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Morador escolhe receber (ou não) as atualizações do aviso por e-mail.
ALTER TABLE avisos ADD COLUMN notificar_email TINYINT(1) NOT NULL DEFAULT 1;

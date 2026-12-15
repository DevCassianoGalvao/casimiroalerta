-- Etapa 2: contas e acesso (senha, 2FA, bloqueio, sessões, auditoria, e-mails transacionais)

ALTER TABLE usuarios
  ADD COLUMN troca_senha TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN senha_alterada_em DATETIME DEFAULT NULL,
  ADD COLUMN totp_segredo VARCHAR(255) DEFAULT NULL,
  ADD COLUMN totp_ativo TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN totp_ultimo BIGINT DEFAULT NULL,
  ADD COLUMN falhas INT NOT NULL DEFAULT 0,
  ADD COLUMN bloqueado_ate DATETIME DEFAULT NULL,
  ADD COLUMN criado_em DATETIME DEFAULT NULL;

CREATE TABLE IF NOT EXISTS codigos_recuperacao (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  hash CHAR(64) NOT NULL,
  usado_em DATETIME DEFAULT NULL,
  criado_em DATETIME NOT NULL,
  KEY idx_cr_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS senha_tokens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  hash CHAR(64) NOT NULL UNIQUE,
  expira_em DATETIME NOT NULL,
  usado_em DATETIME DEFAULT NULL,
  criado_em DATETIME NOT NULL,
  KEY idx_st_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sessoes (
  id CHAR(64) NOT NULL PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  ip VARCHAR(45) DEFAULT NULL,
  agente VARCHAR(200) DEFAULT NULL,
  criado_em DATETIME NOT NULL,
  visto_em DATETIME NOT NULL,
  revogada_em DATETIME DEFAULT NULL,
  KEY idx_sessoes_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auditoria (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED DEFAULT NULL,
  usuario_nome VARCHAR(120) DEFAULT NULL,
  acao VARCHAR(60) NOT NULL,             -- ex.: login, login_falhou, ver, pn_caso_status, usuario_criar
  recurso VARCHAR(40) DEFAULT NULL,      -- ex.: avisos, vulneraveis, usuarios
  registro_id INT UNSIGNED DEFAULT NULL,
  detalhe VARCHAR(255) DEFAULT NULL,
  ip VARCHAR(45) DEFAULT NULL,
  criado_em DATETIME NOT NULL,
  KEY idx_aud_data (criado_em),
  KEY idx_aud_usuario (usuario_id),
  KEY idx_aud_recurso (recurso, registro_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO auditoria (usuario_id,usuario_nome,acao,recurso,registro_id,detalhe,ip,criado_em)
  SELECT usuario_id,usuario_nome,'ver',recurso,registro_id,detalhe,ip,criado_em FROM log_acesso;

CREATE TABLE IF NOT EXISTS emails_saida (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  para VARCHAR(160) NOT NULL,
  assunto VARCHAR(200) NOT NULL,
  html MEDIUMTEXT NOT NULL,
  tipo VARCHAR(30) NOT NULL,             -- senha | confirmacao | aviso | ...
  status VARCHAR(12) NOT NULL DEFAULT 'pendente', -- pendente | simulado | enviado | erro
  tentativas INT NOT NULL DEFAULT 0,
  erro VARCHAR(255) DEFAULT NULL,
  criado_em DATETIME NOT NULL,
  enviado_em DATETIME DEFAULT NULL,
  KEY idx_es_status (status),
  KEY idx_es_para (para)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

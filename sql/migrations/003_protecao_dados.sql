-- Etapa 3: proteção de dados (LGPD)

-- Fotos: hash SHA-256 do arquivo guardado e do original recebido (integridade da prova)
ALTER TABLE aviso_fotos
  ADD COLUMN sha256 CHAR(64) DEFAULT NULL,
  ADD COLUMN sha256_original CHAR(64) DEFAULT NULL;

-- Links sem login com validade
ALTER TABLE pontos_apoio ADD COLUMN token_expira_em DATETIME DEFAULT NULL;
ALTER TABLE avisos ADD COLUMN secretaria_token_expira_em DATETIME DEFAULT NULL;

-- Antispam por dispositivo, trote e anonimização
ALTER TABLE avisos
  ADD COLUMN dispositivo CHAR(64) DEFAULT NULL,
  ADD COLUMN trote TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN contato_apagado_em DATETIME DEFAULT NULL,
  ADD KEY idx_avisos_dispositivo (dispositivo);

-- Campos cifrados (libsodium) precisam de mais espaço
ALTER TABLE avisos MODIFY nome VARCHAR(400) DEFAULT NULL, MODIFY telefone VARCHAR(255) DEFAULT NULL, MODIFY email VARCHAR(500) DEFAULT NULL;
ALTER TABLE familias MODIFY responsavel VARCHAR(400) NOT NULL, MODIFY endereco VARCHAR(500) DEFAULT NULL, MODIFY necessidades VARCHAR(800) DEFAULT NULL, MODIFY telefone VARCHAR(255) DEFAULT NULL,
  ADD COLUMN anonimizado_em DATETIME DEFAULT NULL;
ALTER TABLE vulneraveis MODIFY nome VARCHAR(400) NOT NULL, MODIFY endereco VARCHAR(500) DEFAULT NULL, MODIFY contato VARCHAR(400) DEFAULT NULL, MODIFY telefone VARCHAR(255) DEFAULT NULL, MODIFY observacao VARCHAR(800) DEFAULT NULL,
  ADD COLUMN revisado_em DATETIME DEFAULT NULL;

-- Consentimento versionado nos alertas por e-mail
ALTER TABLE inscritos
  ADD COLUMN aceite_versao VARCHAR(20) DEFAULT NULL,
  ADD COLUMN aceite_em DATETIME DEFAULT NULL,
  ADD COLUMN aceite_ip VARCHAR(45) DEFAULT NULL,
  ADD COLUMN confirmado_em DATETIME DEFAULT NULL;

-- Quem se descadastrou: só o hash do e-mail, para não reenviar
CREATE TABLE IF NOT EXISTS descadastros (
  email_hash CHAR(64) NOT NULL PRIMARY KEY,
  criado_em DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pedidos do titular (LGPD art. 18)
CREATE TABLE IF NOT EXISTS pedidos_titular (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  protocolo VARCHAR(20) NOT NULL UNIQUE,
  tipo VARCHAR(20) NOT NULL,             -- confirmacao | acesso | correcao | exclusao | informacao | revogacao | outro
  nome VARCHAR(400) NOT NULL,            -- cifrado
  contato VARCHAR(500) NOT NULL,         -- cifrado (e-mail ou telefone)
  descricao TEXT NOT NULL,               -- cifrado
  status VARCHAR(12) NOT NULL DEFAULT 'aberto', -- aberto | andamento | respondido | indeferido
  resposta TEXT DEFAULT NULL,
  responsavel_id INT UNSIGNED DEFAULT NULL,
  ip VARCHAR(45) DEFAULT NULL,
  criado_em DATETIME NOT NULL,
  prazo_em DATETIME NOT NULL,
  respondido_em DATETIME DEFAULT NULL,
  KEY idx_pt_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Execuções das rotinas automáticas (retenção, limpeza)
CREATE TABLE IF NOT EXISTS rotinas (
  nome VARCHAR(60) NOT NULL PRIMARY KEY,
  ultima_em DATETIME NOT NULL,
  resultado VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Links que já existiam ganham validade a partir de agora
UPDATE pontos_apoio SET token_expira_em = DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE token_expira_em IS NULL;
UPDATE avisos SET secretaria_token_expira_em = DATE_ADD(NOW(), INTERVAL 60 DAY) WHERE secretaria_token IS NOT NULL AND secretaria_token_expira_em IS NULL;

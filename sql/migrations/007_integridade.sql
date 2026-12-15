-- Integridade da auditoria: cada registro é encadeado ao anterior por SHA-256 (o cron sela a cada minuto).
-- "seq" é a ordem do selo (não o id, que pode chegar fora de ordem); "hash_anterior" aponta o selo anterior.
-- Apagar ou alterar um registro selado quebra a corrente e aparece em tools/verificar_integridade.php.
ALTER TABLE auditoria
  ADD COLUMN seq BIGINT UNSIGNED NULL,
  ADD COLUMN hash CHAR(64) NULL,
  ADD COLUMN hash_anterior CHAR(64) NULL,
  ADD UNIQUE KEY uk_aud_seq (seq),
  ADD KEY idx_aud_hash (hash);

-- Passo 1.3: PIN do jogador para reconectar com o mesmo apelido.
-- Aplicar ANTES de subir o codigo novo. Pode rodar mais de uma vez.
ALTER TABLE `jogadores`
  ADD COLUMN IF NOT EXISTS `pin_hash` VARCHAR(255) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `pin_tentativas` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS `pin_bloqueado_ate` DATETIME NULL DEFAULT NULL;

-- Para desfazer (so se for preciso):
-- ALTER TABLE `jogadores` DROP COLUMN `pin_hash`, DROP COLUMN `pin_tentativas`, DROP COLUMN `pin_bloqueado_ate`;

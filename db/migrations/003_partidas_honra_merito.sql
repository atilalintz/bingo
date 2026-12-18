-- Passo 2c: modo "Honra ao Merito" da sala (sorteia sem exigir premio ativo).
-- Aplicar ANTES de subir o codigo novo. Pode rodar mais de uma vez.
ALTER TABLE `partidas`
  ADD COLUMN IF NOT EXISTS `honra_merito` TINYINT(1) NOT NULL DEFAULT 0;

-- Para desfazer (so se for preciso):
-- ALTER TABLE `partidas` DROP COLUMN `honra_merito`;

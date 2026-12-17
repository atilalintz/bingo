-- Passo 2.1: a cartela lembra em quais modos de vitoria ja ganhou (ex.: "linha,coluna").
-- Aplicar ANTES de subir o codigo novo. Pode rodar mais de uma vez.
ALTER TABLE `cartelas`
  ADD COLUMN IF NOT EXISTS `modos_ganhos` VARCHAR(100) NOT NULL DEFAULT '';

-- Para desfazer (so se for preciso):
-- ALTER TABLE `cartelas` DROP COLUMN `modos_ganhos`;

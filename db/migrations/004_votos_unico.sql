-- Passo 3: um voto por jogador por partida (o banco passa a garantir).
-- Aplicar ANTES de subir o codigo novo. Pode rodar mais de uma vez.
DELETE v1 FROM `votos` v1
  JOIN `votos` v2
    ON v1.partida_id = v2.partida_id AND v1.jogador_id = v2.jogador_id AND v1.id > v2.id;

ALTER TABLE `votos` DROP INDEX IF EXISTS `uq_votos_partida_jogador`;
ALTER TABLE `votos` ADD UNIQUE KEY `uq_votos_partida_jogador` (`partida_id`, `jogador_id`);

-- Para desfazer (so se for preciso):
-- ALTER TABLE `votos` DROP INDEX `uq_votos_partida_jogador`;

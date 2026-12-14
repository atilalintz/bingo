DROP TABLE IF EXISTS `partidas`;
CREATE TABLE `partidas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo_sala` varchar(4) NOT NULL,
  `host_id` int(11) NOT NULL,
  `status` enum('aberta','bingo','desempate','finalizada') NOT NULL DEFAULT 'aberta',
  `intervalo_sorteio` int(11) DEFAULT 5,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  `modo_vitoria` varchar(20) DEFAULT 'cheia',
  `voto_dividir` int(11) DEFAULT 0,
  `voto_sorteio` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo_sala` (`codigo_sala`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
DROP TABLE IF EXISTS `jogadores`;
CREATE TABLE `jogadores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `partida_id` int(11) NOT NULL,
  `nome` varchar(50) NOT NULL,
  `is host` tinyint(1) DEFAULT 0,
  `ultimo_clique` timestamp NOT NULL DEFAULT current_timestamp(),
  `voto_desempate` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `partida_id` (`partida_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
DROP TABLE IF EXISTS `cartelas`;
CREATE TABLE `cartelas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `jogador_id` int(11) NOT NULL,
  `partida_id` int(11) NOT NULL,
  `modelo_id` int(11) DEFAULT NULL,
  `numeros` text NOT NULL,
  `ganhou` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `jogador_id` (`jogador_id`),
  KEY `partida_id` (`partida_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
DROP TABLE IF EXISTS `cartelas_biblioteca`;
CREATE TABLE `cartelas_biblioteca` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nick_criador` varchar(50) DEFAULT NULL,
  `nome_cartela` varchar(15) NOT NULL,
  `dados_json` text NOT NULL,
  `criado_em` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
DROP TABLE IF EXISTS `desempate`;
CREATE TABLE `desempate` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `partida_id` int(11) DEFAULT NULL,
  `jogador_id` int(11) DEFAULT NULL,
  `numero_pedra` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_partida` (`partida_id`),
  KEY `fk_jogador` (`jogador_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
DROP TABLE IF EXISTS `numeros_sorteados`;
CREATE TABLE `numeros_sorteados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `partida_id` int(11) NOT NULL,
  `numero` int(11) NOT NULL,
  `ordem` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `partida_id` (`partida_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
DROP TABLE IF EXISTS `premios`;
CREATE TABLE `premios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `partida_id` int(11) NOT NULL,
  `nome_premio` varchar(255) NOT NULL,
  `valor_estimado` decimal(10,2) DEFAULT 0.00,
  `ganhador_id` int(11) DEFAULT NULL,
  `ganhadores_nomes` text DEFAULT NULL,
  `status` enum('pendente','em_jogo','entregue') NOT NULL,
  `ordem` int(11) DEFAULT 0,
  `data_ganho` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `partida_id` (`partida_id`),
  KEY `ganhador_id` (`ganhador_id`),
  CONSTRAINT `fk_premios_partida` FOREIGN KEY (`partida_id`) REFERENCES `partidas` (`id`),
  CONSTRAINT `fk_premios_ganhador` FOREIGN KEY (`ganhador_id`) REFERENCES `jogadores` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
DROP TABLE IF EXISTS `votos`;
CREATE TABLE `votos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `partida_id` int(11) NOT NULL,
  `jogador_id` int(11) NOT NULL,
  `voto` enum('dividir','pedra_maior') NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

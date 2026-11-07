-- VTS — Political parties & electable positions
-- Parties: 18 INEC-registered political parties (2023 general election)
-- Positions: electable positions from local to federal level

CREATE TABLE IF NOT EXISTS `parties` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `acronym` varchar(20) NOT NULL,
  `color` varchar(20) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_party_acronym` (`acronym`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `parties` (`name`, `acronym`, `color`) VALUES
('Accord', 'A', '#8A2BE2'),
('Action Alliance', 'AA', '#B22222'),
('Action Democratic Party', 'ADP', '#2E8B57'),
('Action Peoples Party', 'APP', '#FF8C00'),
('African Action Congress', 'AAC', '#DC143C'),
('African Democratic Congress', 'ADC', '#4169E1'),
('All Progressives Congress', 'APC', '#1E90FF'),
('All Progressives Grand Alliance', 'APGA', '#00CED1'),
('Allied Peoples Movement', 'APM', '#6A5ACD'),
('Boot Party', 'BP', '#8B4513'),
('Labour Party', 'LP', '#228B22'),
('National Rescue Movement', 'NRM', '#2F4F4F'),
('New Nigeria Peoples Party', 'NNPP', '#DAA520'),
('Peoples Democratic Party', 'PDP', '#FF4500'),
('Peoples Redemption Party', 'PRP', '#800080'),
('Social Democratic Party', 'SDP', '#556B2F'),
('Young Progressives Party', 'YPP', '#008080'),
('Zenith Labour Party', 'ZLP', '#4682B4')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

CREATE TABLE IF NOT EXISTS `positions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `level` enum('federal','state','local') NOT NULL DEFAULT 'state',
  `sort_order` int NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_position_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `positions` (`name`, `level`, `sort_order`) VALUES
('President', 'federal', 10),
('Vice President', 'federal', 20),
('Senator', 'federal', 30),
('House of Representatives', 'federal', 40),
('Governor', 'state', 50),
('Deputy Governor', 'state', 60),
('State House of Assembly', 'state', 70),
('Local Government Chairman', 'local', 80),
('Councillor', 'local', 90)
ON DUPLICATE KEY UPDATE `level` = VALUES(`level`);

-- Link aspirants to their political party
ALTER TABLE `aspirants`
  ADD COLUMN `party_id` int(10) unsigned DEFAULT NULL AFTER `position`,
  ADD KEY `idx_aspirant_party` (`party_id`),
  ADD CONSTRAINT `fk_aspirant_party` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`) ON DELETE SET NULL;

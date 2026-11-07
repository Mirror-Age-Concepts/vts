-- VTS — Constituencies (senatorial districts & federal constituencies)
-- Seeded from the INEC polling-unit dataset (database/inec/inec_polling_units.csv)
-- via database/inec/import_constituencies.php

CREATE TABLE IF NOT EXISTS `constituencies` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `state_id` int(10) unsigned NOT NULL,
  `name` varchar(190) NOT NULL,
  `type` varchar(30) NOT NULL DEFAULT 'senatorial',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_const_state_name_type` (`state_id`,`name`,`type`),
  KEY `idx_const_state` (`state_id`),
  CONSTRAINT `fk_const_state` FOREIGN KEY (`state_id`) REFERENCES `states` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

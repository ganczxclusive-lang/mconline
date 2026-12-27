-- ============================================================================
-- Minecraft Server List (Java & Bedrock) — Full MySQL 8.0+ Schema & Seed Data
-- Pure PHP 8.2+ / PDO edition (No non-Minecraft games, No PayPal)
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS `settings` (
  `setting_key` VARCHAR(64) NOT NULL,
  `setting_value` TEXT NULL,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(32) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `name` VARCHAR(80) NOT NULL DEFAULT '',
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_username` (`username`),
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address` VARCHAR(45) NOT NULL,
  `username` VARCHAR(64) NOT NULL,
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_lookup` (`ip_address`, `username`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(64) NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `servers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NULL,
  `platform` ENUM('java', 'bedrock') NOT NULL DEFAULT 'java',
  `address` VARCHAR(191) NOT NULL,
  `port` INT UNSIGNED NOT NULL DEFAULT 25565,
  `name` VARCHAR(120) NOT NULL,
  `description` MEDIUMTEXT NULL,
  `motd` VARCHAR(255) NOT NULL DEFAULT '',
  `website` VARCHAR(255) NOT NULL DEFAULT '',
  `country` CHAR(2) NOT NULL DEFAULT 'RU',
  `status` TINYINT(1) NOT NULL DEFAULT 0,
  `players` INT UNSIGNED NOT NULL DEFAULT 0,
  `max_players` INT UNSIGNED NOT NULL DEFAULT 0,
  `version` VARCHAR(64) NOT NULL DEFAULT '',
  `votes` INT UNSIGNED NOT NULL DEFAULT 0,
  `highlight` TINYINT(1) NOT NULL DEFAULT 0,
  `highlight_expires_at` DATETIME NULL,
  `active` TINYINT(1) NOT NULL DEFAULT 1,
  `private` TINYINT(1) NOT NULL DEFAULT 0,
  `last_check` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_servers_address_port_platform` (`address`, `port`, `platform`),
  KEY `idx_servers_listing` (`active`, `private`, `highlight`, `votes`, `players`),
  KEY `idx_servers_platform` (`platform`),
  KEY `idx_servers_country` (`country`),
  KEY `idx_servers_highlight_exp` (`highlight`, `highlight_expires_at`),
  CONSTRAINT `fk_servers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_servers_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tags` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` ENUM('version', 'mode', 'mod') NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `h1` VARCHAR(180) NOT NULL,
  `seo_title` VARCHAR(200) NOT NULL,
  `seo_description` VARCHAR(320) NOT NULL DEFAULT '',
  `seo_text` MEDIUMTEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tags_type_slug` (`type`, `slug`),
  KEY `idx_tags_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `server_tags` (
  `tag_id` INT UNSIGNED NOT NULL,
  `server_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`tag_id`, `server_id`),
  KEY `idx_server_tags_server_id` (`server_id`),
  CONSTRAINT `fk_server_tags_tag` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_server_tags_server` FOREIGN KEY (`server_id`) REFERENCES `servers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `votes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `server_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `voter_ip` VARCHAR(45) NOT NULL,
  `mc_username` VARCHAR(32) NOT NULL DEFAULT '',
  `voted_date` DATE NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_votes_daily` (`server_id`, `voter_ip`, `voted_date`),
  CONSTRAINT `fk_votes_server` FOREIGN KEY (`server_id`) REFERENCES `servers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `comments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `server_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `comment` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_comments_server` (`server_id`, `created_at`),
  CONSTRAINT `fk_comments_server` FOREIGN KEY (`server_id`) REFERENCES `servers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `player_history` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `server_id` INT UNSIGNED NOT NULL,
  `players` INT UNSIGNED NOT NULL DEFAULT 0,
  `recorded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_player_history_server_time` (`server_id`, `recorded_at`),
  CONSTRAINT `fk_player_history_server` FOREIGN KEY (`server_id`) REFERENCES `servers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `server_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `gateway` VARCHAR(64) NOT NULL DEFAULT 'manual_stub',
  `tariff` VARCHAR(64) NOT NULL DEFAULT 'custom',
  `days` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
  `currency` CHAR(3) NOT NULL DEFAULT 'USD',
  `status` ENUM('pending', 'paid', 'expired') NOT NULL DEFAULT 'pending',
  `external_id` VARCHAR(191) NULL,
  `note` VARCHAR(255) NULL,
  `paid_at` DATETIME NULL,
  `expires_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_payments_status_expires` (`status`, `expires_at`),
  KEY `idx_payments_server_status` (`server_id`, `status`),
  KEY `idx_payments_user_created` (`user_id`, `created_at`),
  CONSTRAINT `fk_payments_server` FOREIGN KEY (`server_id`) REFERENCES `servers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed default settings (Russian default, Minecraft Java + Bedrock, ManualStubGateway)
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('site_title', 'Мониторинг серверов Minecraft'),
  ('meta_description', 'Мониторинг лучших серверов Minecraft Java и Bedrock по онлайну, голосам и режимам игры'),
  ('default_language', 'ru'),
  ('payment_gateway', 'manual_stub'),
  ('payment_currency', 'USD'),
  ('per_day_cost', '2.00'),
  ('minimum_days', '1'),
  ('maximum_days', '30'),
  ('minecraft_java_enabled', '1'),
  ('minecraft_bedrock_enabled', '1')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- Minecraft-only categories
INSERT INTO `categories` (`slug`, `name`, `description`) VALUES
  ('survival', 'Выживание', 'Серверы Minecraft с режимом выживания (SMP)'),
  ('creative', 'Креатив', 'Строительные серверы Minecraft с плотами и WorldEdit'),
  ('pvp', 'PvP', 'Боевые серверы Minecraft: дуэли, кланы и рейды'),
  ('roleplay', 'Roleplay', 'Ролевые проекты Minecraft'),
  ('modded', 'Модовые', 'Технические и магические сборки с модами')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`);

-- Initial SEO tags across Versions, Modes & Minigames, and Mods
INSERT INTO `tags` (`type`, `slug`, `name`, `h1`, `seo_title`, `seo_description`, `seo_text`) VALUES
  ('version', '1-21-4', '1.21.4', 'Серверы Minecraft 1.21.4', 'Мониторинг серверов Майнкрафт 1.21.4 — IP адреса, онлайн и рейтинг', 'Лучшие серверы Minecraft Java Edition 1.21.4 с актуальным онлайном, голосами и отзывами.', '<p>Версия <strong>Minecraft 1.21.4</strong> приносит актуальные улучшения игрового процесса и высокую стабильность серверов.</p>'),
  ('version', '1-21-50', '1.21.50', 'Серверы Minecraft Bedrock 1.21.50', 'Серверы Майнкрафт Бедрок 1.21.50 — мониторинг MCPE и рейтинг', 'Актуальный список серверов Minecraft Bedrock Edition 1.21.50 (телефоны, Windows, консоли).', '<p>Серверы <strong>Minecraft Bedrock 1.21.50</strong> поддерживают кроссплатформенную игру на стандартном порту 19132.</p>'),
  ('version', '1-20-1', '1.20.1', 'Серверы Minecraft 1.20.1', 'Мониторинг серверов Майнкрафт 1.20.1 — моды, выживание и PvP', 'Каталог проверенных серверов Minecraft 1.20.1: технические сборки, ванильное выживание и ролевые проекты.', '<p><strong>Minecraft 1.20.1</strong> остаётся одной из самых популярных версий для модовых сборок Forge и Fabric.</p>'),
  ('version', '1-16-5', '1.16.5', 'Серверы Minecraft 1.16.5', 'Серверы Майнкрафт 1.16.5 — классика выживания, анархии и грифа', 'Список серверов Minecraft 1.16.5 с рейтингом по голосам и онлайну.', '<p>На версии <strong>1.16.5</strong> работают десятки легендарных серверов с анархией и гриферским выживанием.</p>'),
  ('mode', 'survival', 'Выживание (SMP)', 'Серверы Майнкрафт с выживанием (SMP)', 'Серверы Minecraft Выживание (SMP) — топ проектов по онлайну и голосам', 'Лучшие серверы Minecraft с режимом выживания: приваты, экономика, кланы.', '<p>Классическое и полуванильное <strong>выживание (SMP)</strong> — самый популярный режим в Minecraft.</p>'),
  ('mode', 'creative', 'Креатив', 'Серверы Майнкрафт с креативом и плотами', 'Серверы Minecraft Креатив — рейтинг строительных проектов', 'Лучшие креатив-серверы Minecraft с большими плотами и WorldEdit.', '<p>На <strong>креатив-серверах</strong> игроки получают бесконечные ресурсы и инструменты для масштабных построек.</p>'),
  ('mode', 'pvp', 'PvP и Арены', 'Серверы Майнкрафт с PvP и дуэлями', 'PvP серверы Minecraft — дуэли, кланы, рейды и турниры', 'Топ PvP-серверов Minecraft Java и Bedrock.', '<p>В этой подборке собраны <strong>PvP-серверы</strong> с честным балансом, дуэлями и клановыми войнами.</p>'),
  ('mode', 'bedwars', 'BedWars', 'Серверы Майнкрафт с BedWars', 'Серверы Minecraft BedWars — мониторинг мини-игр и арен', 'Лучшие серверы с мини-игрой BedWars для Minecraft Java и Bedrock.', '<p><strong>BedWars</strong> — культовая командная мини-игра по защите кровати и атаке баз соперников.</p>'),
  ('mode', 'anarchy', 'Анархия', 'Серверы Майнкрафт с анархией', 'Серверы Minecraft Анархия — топ серверов без лишних правил', 'Рейтинг серверов с режимом анархии и гриферского выживания.', '<p>На серверах <strong>анархии</strong> действуют минимальные ограничения.</p>'),
  ('mod', 'create', 'Create', 'Серверы Майнкрафт с модом Create', 'Серверы Minecraft с модом Create — инженерия и автоматизация', 'Топ серверов Minecraft с модом Create: шестерёнки, поезда, фабрики.', '<p>Мод <strong>Create</strong> превращает Minecraft в инженерный конструктор с кинетической энергией и поездами.</p>'),
  ('mod', 'applied-energistics', 'Applied Energistics 2', 'Серверы Майнкрафт с Applied Energistics 2', 'Модовые серверы Minecraft с AE2 — техно-сборки и онлайн', 'Лучшие технические серверы с модом Applied Energistics 2.', '<p><strong>Applied Energistics 2 (AE2)</strong> — незаменимый мод для МЭ-сетей и автокрафта.</p>'),
  ('mod', 'industrial-craft', 'IndustrialCraft 2', 'Серверы Майнкрафт с IndustrialCraft 2', 'Серверы Minecraft с модом IndustrialCraft 2 (IC2)', 'Классические индустриальные серверы Minecraft с модом IC2.', '<p><strong>IndustrialCraft 2</strong> — легендарный индустриальный мод с реакторами и электричеством.</p>')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `h1` = VALUES(`h1`);

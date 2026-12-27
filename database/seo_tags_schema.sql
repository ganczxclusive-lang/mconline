-- ============================================================================
-- Minecraft Server Monitoring — SEO Tags & SEF Landing Pages Schema (MySQL 8+)
-- Categories:
--   Versions:         /version/{slug}/
--   Modes & Minigames:/mode/{slug}/
--   Mods:             /mods/{slug}/
-- ============================================================================

CREATE TABLE IF NOT EXISTS `tags` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` ENUM('version', 'mode', 'mod') NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `h1` VARCHAR(180) NOT NULL,
  `seo_title` VARCHAR(200) NOT NULL,
  `seo_description` VARCHAR(320) NOT NULL DEFAULT '',
  `seo_text` MEDIUMTEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tags_type_slug` (`type`, `slug`),
  KEY `idx_tags_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `server_tags` (
  `tag_id` INT UNSIGNED NOT NULL,
  `server_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`tag_id`, `server_id`),
  KEY `idx_server_tags_server_id` (`server_id`),
  CONSTRAINT `fk_server_tags_tag`
    FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_server_tags_server`
    FOREIGN KEY (`server_id`) REFERENCES `servers` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed initial SEO tags across Versions, Modes & Minigames, and Mods
INSERT INTO `tags` (`type`, `slug`, `name`, `h1`, `seo_title`, `seo_description`, `seo_text`) VALUES
-- Versions
('version', '1-21-4', '1.21.4', 'Серверы Minecraft 1.21.4', 'Мониторинг серверов Майнкрафт 1.21.4 — IP адреса, онлайн и рейтинг', 'Лучшие серверы Minecraft Java Edition 1.21.4 с актуальным онлайном, голосами и отзывами. Скопируйте IP и начните играть прямо сейчас!', '<p>Версия <strong>Minecraft 1.21.4</strong> приносит актуальные улучшения игрового процесса и высокую стабильность серверов. В нашем рейтинге представлены лучшие проекты на 1.21.4 — от классического выживания (SMP) до креатива и PvP.</p>'),
('version', '1-21-50', '1.21.50', 'Серверы Minecraft Bedrock 1.21.50', 'Серверы Майнкрафт Бедрок 1.21.50 — мониторинг MCPE и рейтинг', 'Актуальный список серверов Minecraft Bedrock Edition 1.21.50 (телефоны, Windows, консоли). Выбирайте по онлайну и голосам!', '<p>Серверы <strong>Minecraft Bedrock 1.21.50</strong> поддерживают кроссплатформенную игру с Android, iOS, Windows 10/11 и консолей. Подключайтесь по стандартному порту 19132.</p>'),
('version', '1-20-1', '1.20.1', 'Серверы Minecraft 1.20.1', 'Мониторинг серверов Майнкрафт 1.20.1 — моды, выживание и PvP', 'Каталог проверенных серверов Minecraft 1.20.1: технические сборки, ванильное выживание и ролевые проекты.', '<p><strong>Minecraft 1.20.1</strong> остаётся одной из самых популярных версий для модовых сборок благодаря широкой совместимости с Forge и Fabric модами.</p>'),
('version', '1-16-5', '1.16.5', 'Серверы Minecraft 1.16.5', 'Серверы Майнкрафт 1.16.5 — классика выживания, анархии и грифа', 'Список серверов Minecraft 1.16.5 с рейтингом по голосам и онлайну. Найдите проект по душе!', '<p>На версии <strong>1.16.5</strong> работают десятки легендарных серверов с анархией, гриферским выживанием и проверенными плагинами.</p>'),

-- Modes & Minigames
('mode', 'survival', 'Выживание (SMP)', 'Серверы Майнкрафт с выживанием (SMP)', 'Серверы Minecraft Выживание (SMP) — топ проектов по онлайну и голосам', 'Лучшие серверы Minecraft с режимом выживания: приваты, экономика, кланы и дружное комьюнити.', '<p>Классическое и полуванильное <strong>выживание (SMP)</strong> — самый популярный режим в Minecraft. Добывайте ресурсы, стройте базы, торгуйте с игроками и участвуйте в сезонных ивентах.</p>'),
('mode', 'creative', 'Креатив', 'Серверы Майнкрафт с креативом и плотами', 'Серверы Minecraft Креатив — рейтинг строительных проектов', 'Лучшие креатив-серверы Minecraft с большими плотами, WorldEdit и конкурсами построек.', '<p>На <strong>креатив-серверах</strong> игроки получают бесконечные ресурсы, доступ к плотам и инструментам WorldEdit для создания масштабных построек.</p>'),
('mode', 'pvp', 'PvP и Арены', 'Серверы Майнкрафт с PvP и дуэлями', 'PvP серверы Minecraft — дуэли, кланы, рейды и турниры', 'Топ PvP-серверов Minecraft Java и Bedrock: дуэли, фракции, арены и сезонные рейтинги.', '<p>Любите сражения? В этой подборке собраны <strong>PvP-серверы</strong> с честным балансом, кастомными чарами, дуэлями и клановыми войнами.</p>'),
('mode', 'bedwars', 'BedWars', 'Серверы Майнкрафт с BedWars', 'Серверы Minecraft BedWars — мониторинг мини-игр и арен', 'Лучшие серверы с мини-игрой BedWars для Minecraft Java и Bedrock. Защищайте кровать и побеждайте!', '<p><strong>BedWars</strong> — культовая командная мини-игра, где нужно защищать свою кровать и уничтожать базы соперников.</p>'),
('mode', 'anarchy', 'Анархия', 'Серверы Майнкрафт с анархией', 'Серверы Minecraft Анархия — топ серверов без лишних правил', 'Рейтинг серверов с режимом анархии и гриферского выживания.', '<p>На серверах <strong>анархии</strong> действуют минимальные ограничения — выживайте любым способом, объединяйтесь в кланы и сражайтесь за ресурсы.</p>'),

-- Mods
('mod', 'create', 'Create', 'Серверы Майнкрафт с модом Create', 'Серверы Minecraft с модом Create — инженерия и автоматизация', 'Топ серверов Minecraft с модом Create: шестерёнки, поезда, фабрики и механизмы.', '<p>Мод <strong>Create</strong> превращает Minecraft в настоящий инженерный конструктор с кинетической энергией, конвейерами, поездами и автоматическими заводами.</p>'),
('mod', 'applied-energistics', 'Applied Energistics 2', 'Серверы Майнкрафт с Applied Energistics 2', 'Модовые серверы Minecraft с AE2 — техно-сборки и онлайн', 'Лучшие технические серверы с модом Applied Energistics 2 для хранения ресурсов и автокрафта.', '<p><strong>Applied Energistics 2 (AE2)</strong> — незаменимый технический мод для создания МЭ-сетей, хранения миллионов предметов и сложного автокрафта.</p>'),
('mod', 'industrial-craft', 'IndustrialCraft 2', 'Серверы Майнкрафт с IndustrialCraft 2', 'Серверы Minecraft с модом IndustrialCraft 2 (IC2)', 'Классические индустриальные серверы Minecraft с модом IC2.', '<p><strong>IndustrialCraft 2</strong> — легендарный индустриальный мод с реакторами, дробителями, электричеством и квантовой бронёй.</p>')
ON DUPLICATE KEY UPDATE
  `name` = VALUES(`name`),
  `h1` = VALUES(`h1`),
  `seo_title` = VALUES(`seo_title`),
  `seo_description` = VALUES(`seo_description`),
  `seo_text` = VALUES(`seo_text`);

-- Example pivot links matching seeded servers
INSERT IGNORE INTO `server_tags` (`tag_id`, `server_id`) VALUES
  (1, 1), (5, 1),
  (1, 2), (6, 2),
  (1, 3), (7, 3),
  (3, 4), (10, 4), (11, 4),
  (2, 5), (5, 5),
  (2, 6), (7, 6), (8, 6);

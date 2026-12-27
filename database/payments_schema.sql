-- Gateway-agnostic monetization schema for Minecraft server VIP & top highlights (MySQL 8.0+)
-- Replaces legacy PayPal-specific columns/tables with a pluggable `gateway` driver model.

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
  INDEX `idx_payments_status_expires` (`status`, `expires_at`),
  INDEX `idx_payments_server_status` (`server_id`, `status`),
  INDEX `idx_payments_user_created` (`user_id`, `created_at`),
  INDEX `idx_payments_gateway_external` (`gateway`, `external_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Track active VIP/highlight expiration directly on servers for fast catalog sorting
-- (Run once on existing MySQL 8.0 databases; ignore duplicate-column error if already applied)
ALTER TABLE `servers`
  ADD COLUMN `highlight_expires_at` DATETIME NULL AFTER `highlight`;

-- Optional cleanup query for legacy PayPal settings rows when upgrading an existing MySQL database
DELETE FROM `settings`
WHERE `setting_key` IN (
  'paypal_client_id',
  'paypal_client_secret',
  'paypal_email',
  'paypal_sandbox'
);

-- Example periodic expiration job (executed automatically every 5 minutes in server.js):
-- 1) Mark elapsed paid highlights as expired:
-- UPDATE `payments`
-- SET `status` = 'expired', `updated_at` = NOW()
-- WHERE `status` = 'paid' AND `expires_at` IS NOT NULL AND `expires_at` <= NOW();
--
-- 2) Revoke server highlight flag when no active paid order remains:
-- UPDATE `servers` s
-- LEFT JOIN `payments` p
--   ON p.`server_id` = s.`id`
--   AND p.`status` = 'paid'
--   AND p.`expires_at` > NOW()
-- SET s.`highlight` = 0, s.`highlight_expires_at` = NULL
-- WHERE s.`highlight` = 1
--   AND (s.`highlight_expires_at` IS NULL OR s.`highlight_expires_at` <= NOW())
--   AND p.`id` IS NULL;

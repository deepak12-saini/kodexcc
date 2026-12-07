ALTER TABLE `iso_containers`
  ADD COLUMN IF NOT EXISTS `port_eta` DATE NULL AFTER `dispatched_on`,
  ADD COLUMN IF NOT EXISTS `delivery_eta` DATE NULL AFTER `port_eta`,
  ADD COLUMN IF NOT EXISTS `fare` DECIMAL(12,2) NULL AFTER `reference_no`;

ALTER TABLE `hr_users`
  ADD COLUMN IF NOT EXISTS `logistics_access` TINYINT(1) NOT NULL DEFAULT 0 AFTER `iso_sections`;

CREATE TABLE IF NOT EXISTS `iso_container_files` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `container_id` INT UNSIGNED NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `created` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_iso_container_files_container` (`container_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add user_meta table for storing user preferences
CREATE TABLE IF NOT EXISTS `user_meta` (
  `meta_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `meta_key` VARCHAR(191) NOT NULL,
  `meta_value` LONGTEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`meta_id`),
  UNIQUE KEY `uk_user_meta_user_key` (`user_id`, `meta_key`),
  KEY `idx_user_meta_user` (`user_id`),
  KEY `idx_user_meta_key` (`meta_key`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='User preferences and metadata (theme, notifications, etc)';

-- Insert default theme if not exists
INSERT IGNORE INTO `user_meta` (`user_id`, `meta_key`, `meta_value`) 
SELECT `user_id`, 'theme_mode', 'light' FROM `users` WHERE `user_id` NOT IN (
  SELECT `user_id` FROM `user_meta` WHERE `meta_key` = 'theme_mode'
);

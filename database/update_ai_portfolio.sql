-- ==========================================================
-- DATABASE UPDATES FOR GROK AI PORTFOLIO BUILDER
-- ==========================================================

-- Add updated_at column to portfolios table if not exists
ALTER TABLE `portfolios` ADD COLUMN `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

-- Create table for storing improved/rewritten content history (optional, for audit trail)
CREATE TABLE IF NOT EXISTS `ai_content_history` (
  `history_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `portfolio_id` INT UNSIGNED DEFAULT NULL,
  `field_name` VARCHAR(100) NOT NULL,
  `original_content` LONGTEXT NOT NULL,
  `improved_content` LONGTEXT NOT NULL,
  `action_type` ENUM('improve', 'rewrite', 'shorten') NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`history_id`),
  KEY `fk_history_user` (`user_id`),
  KEY `fk_history_portfolio` (`portfolio_id`),
  CONSTRAINT `fk_history_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_history_portfolio_fk` FOREIGN KEY (`portfolio_id`) REFERENCES `portfolios` (`portfolio_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='History of AI-improved content for audit trail and rollback';

-- Add index for faster queries on ai_logs
ALTER TABLE `ai_logs` ADD INDEX `idx_ai_logs_user_created` (`user_id`, `created_at`);
ALTER TABLE `ai_logs` ADD INDEX `idx_ai_logs_action` (`action_type`);

-- Add indexes for portfolio optimization
ALTER TABLE `portfolios` ADD INDEX `idx_portfolios_user_created` (`user_id`, `created_at`);

-- Optional: Create a settings table for AI configuration
CREATE TABLE IF NOT EXISTS `ai_settings` (
  `setting_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` LONGTEXT,
  `description` TEXT,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_id`),
  KEY `idx_ai_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Configuration for AI features';

-- Insert default AI settings
INSERT INTO `ai_settings` (`setting_key`, `setting_value`, `description`) VALUES
('grok_api_key', '', 'Grok AI API Key for resume parsing (set via environment)'),
('grok_model', 'grok-2-latest', 'Grok model to use for AI requests'),
('max_resume_size', '10485760', 'Maximum resume file size in bytes (10MB)'),
('enable_ai_improvements', '1', 'Enable AI improvement features (1=yes, 0=no)'),
('improvement_temperature', '0.7', 'Temperature for creative improvements (0.0-1.0)'),
('parsing_temperature', '0.3', 'Temperature for precise parsing (0.0-1.0)')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- End of database updates

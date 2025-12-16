-- Create database for Resume Builder & Portfolio Generator
CREATE DATABASE IF NOT EXISTS `resume_builder`
  CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;
USE `resume_builder`;

-- ---------------------------------------------------------
-- Table `users`
-- Stores user accounts
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uk_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='User accounts (site users)';

-- ---------------------------------------------------------
-- Table `resume_templates`
-- Stores available resume templates (HTML files and preview images)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `resume_templates` (
  `template_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `template_name` VARCHAR(191) NOT NULL,
  `file_name` VARCHAR(255) NOT NULL COMMENT 'Filename in resume/resume_templates (e.g. coolfreecv_resume_001.html). UNIQUE per template',
  `preview_image` VARCHAR(255) DEFAULT NULL COMMENT 'Preview image filename stored in resume/resume_templates_preview (e.g. coolfreecv_resume_001.png). Store only filename or relative path.',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`template_id`),
  KEY `idx_resume_templates_name` (`template_name`),
  UNIQUE KEY `uk_resume_templates_file` (`file_name`),
  KEY `idx_resume_templates_preview` (`preview_image`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Available resume templates';

-- ---------------------------------------------------------
-- Table `portfolio_themes`
-- Stores available portfolio theme folders and preview images
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `portfolio_themes` (
  `theme_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `theme_name` VARCHAR(191) NOT NULL,
  `folder_name` VARCHAR(255) NOT NULL COMMENT 'Folder name inside portfolio/themes (e.g. theme2). UNIQUE per theme folder',
  `preview_image` VARCHAR(255) DEFAULT NULL COMMENT 'Preview image filename stored in portfolio/themes_preview (e.g. theme2.png). Store only filename or relative path.',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`theme_id`),
  KEY `idx_portfolio_themes_name` (`theme_name`)
  , UNIQUE KEY `uk_portfolio_themes_folder` (`folder_name`)
  , KEY `idx_portfolio_themes_preview` (`preview_image`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Portfolio themes available for generation';

-- ---------------------------------------------------------
-- Table `resumes`
-- Generated resumes (HTML produced by Grok AI or stored)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `resumes` (
  `resume_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `template_id` INT UNSIGNED DEFAULT NULL COMMENT 'FK -> resume_templates.template_id; SET NULL if template removed',
  `resume_html` LONGTEXT NOT NULL COMMENT 'Full generated HTML content',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`resume_id`),
  KEY `fk_resumes_user` (`user_id`),
  KEY `fk_resumes_template` (`template_id`),
  CONSTRAINT `fk_resumes_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_resumes_template_fk` FOREIGN KEY (`template_id`) REFERENCES `resume_templates` (`template_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Generated resumes (HTML) tied to users and optional template reference';

-- ---------------------------------------------------------
-- Table `portfolios`
-- Generated portfolio HTML (from uploaded resume + selected theme)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `portfolios` (
  `portfolio_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `theme_id` INT UNSIGNED DEFAULT NULL COMMENT 'FK -> portfolio_themes.theme_id; SET NULL if theme removed',
  `portfolio_html` LONGTEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`portfolio_id`),
  KEY `fk_portfolios_user` (`user_id`),
  KEY `fk_portfolios_theme` (`theme_id`),
  CONSTRAINT `fk_portfolios_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_portfolios_theme_fk` FOREIGN KEY (`theme_id`) REFERENCES `portfolio_themes` (`theme_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Generated portfolio HTML (from uploaded resume and chosen theme)';

-- ---------------------------------------------------------
-- Table `uploads`
-- Raw uploaded resume files (PDF/DOCX) stored on server
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `uploads` (
  `upload_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `original_filename` VARCHAR(255) NOT NULL,
  `stored_path` VARCHAR(512) NOT NULL COMMENT 'Relative path on server where file is stored (e.g. uploads/tmp/abcd.pdf)',
  `file_type` VARCHAR(100) DEFAULT NULL COMMENT 'MIME type (application/pdf, application/vnd.openxmlformats-officedocument.wordprocessingml.document, etc.)',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`upload_id`),
  KEY `fk_uploads_user` (`user_id`),
  CONSTRAINT `fk_uploads_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Uploaded resume files (PDF/DOCX)';

-- ---------------------------------------------------------
-- Table `ai_logs`
-- Optional logs for AI requests/responses (Grok/OpenAI) for auditing and debugging
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ai_logs` (
  `log_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `action_type` ENUM('generate_resume','generate_portfolio','parse_resume','other') NOT NULL DEFAULT 'other',
  `input_excerpt` TEXT DEFAULT NULL COMMENT 'Short excerpt of input sent to AI (for debugging, avoid storing full sensitive content if not necessary)',
  `ai_response_excerpt` TEXT DEFAULT NULL COMMENT 'Short excerpt of AI response (trimmed)',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `fk_ai_logs_user` (`user_id`),
  CONSTRAINT `fk_ai_logs_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='AI request/response logs (Grok/OpenAI)';

-- ---------------------------------------------------------
-- Helpful indexes (optional)
-- ---------------------------------------------------------
ALTER TABLE `resumes` ADD INDEX `idx_resumes_created_at` (`created_at`);
ALTER TABLE `portfolios` ADD INDEX `idx_portfolios_created_at` (`created_at`);
ALTER TABLE `uploads` ADD INDEX `idx_uploads_created_at` (`created_at`);
ALTER TABLE `ai_logs` ADD INDEX `idx_ai_logs_created_at` (`created_at`);

-- End of script
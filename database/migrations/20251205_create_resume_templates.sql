-- Migration: create resume_templates table
-- Run this SQL in your MySQL database (phpMyAdmin or mysql CLI)

CREATE TABLE IF NOT EXISTS `resume_templates` (
  `id` VARCHAR(100) NOT NULL PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `preview_image` VARCHAR(512) DEFAULT NULL,
  `file_path` VARCHAR(512) DEFAULT NULL,
  `category` VARCHAR(50) DEFAULT 'Free',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Example inserts (adjust paths as needed)
INSERT INTO `resume_templates` (`id`,`title`,`preview_image`,`file_path`,`category`) VALUES
('template_01','Modern Minimal','assets/templates/thumbnails/template_01.svg','assets/templates/template_01/index.html','Free')
ON DUPLICATE KEY UPDATE title=VALUES(title);

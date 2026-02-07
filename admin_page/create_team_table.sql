-- Create leadership team table
CREATE TABLE IF NOT EXISTS `team_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `position` varchar(255) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default team members
INSERT INTO `team_members` (`name`, `position`, `title`, `description`, `sort_order`, `is_active`) VALUES
('Naftali Karanja', 'Chief Executive Officer', 'CEO', 'Visionary leader with 15+ years in e-commerce and logistic business', 1, 1),
('Susan Wanjiku', 'Director', 'CTO', 'Tech innovator driving our platform development and innovation', 2, 1),
('Kevin Mwoshi', 'Head of Operations', 'COO', 'Operations expert ensuring seamless customer experiences', 3, 1);

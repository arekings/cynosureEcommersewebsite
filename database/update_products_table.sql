-- Update products table to add missing columns and modify existing ones

-- Add slug column with index
ALTER TABLE `products` ADD COLUMN `slug` VARCHAR(255) NOT NULL AFTER `name`;
ALTER TABLE `products` ADD INDEX `idx_slug` (`slug`);

-- Add full_description column
ALTER TABLE `products` ADD COLUMN `full_description` TEXT DEFAULT NULL AFTER `description`;

-- Add original_price column
ALTER TABLE `products` ADD COLUMN `original_price` DECIMAL(10,2) DEFAULT NULL AFTER `price`;

-- Rename image column to image_url and increase length
ALTER TABLE `products` CHANGE COLUMN `image` `image_url` VARCHAR(500) DEFAULT NULL;

-- Add featured column
ALTER TABLE `products` ADD COLUMN `featured` TINYINT(1) DEFAULT 0 AFTER `in_stock`;

-- Add views_count column
ALTER TABLE `products` ADD COLUMN `views_count` INT(11) DEFAULT 0 AFTER `featured`;

-- Add sales_count column
ALTER TABLE `products` ADD COLUMN `sales_count` INT(11) DEFAULT 0 AFTER `views_count`;

-- Add features column
ALTER TABLE `products` ADD COLUMN `features` LONGTEXT DEFAULT NULL AFTER `sales_count`;

-- Add specifications column
ALTER TABLE `products` ADD COLUMN `specifications` LONGTEXT DEFAULT NULL AFTER `features`;

-- Update created_at to NOT NULL
ALTER TABLE `products` MODIFY COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP();

-- Update updated_at to NOT NULL
ALTER TABLE `products` MODIFY COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP() ON UPDATE CURRENT_TIMESTAMP();

-- Remove old columns that are no longer needed
ALTER TABLE `products` DROP COLUMN `stock`;
ALTER TABLE `products` DROP COLUMN `status`;
ALTER TABLE `products` DROP COLUMN `pictures`;
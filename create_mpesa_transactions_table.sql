-- Create mpesa_transactions table for storing M-Pesa payment details
-- This table stores all M-Pesa transactions including those from POS

CREATE TABLE IF NOT EXISTS `mpesa_transactions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `merchant_request_id` VARCHAR(100) NOT NULL,
  `checkout_request_id` VARCHAR(100) NOT NULL,
  `amount` DECIMAL(10, 2) NOT NULL,
  `phone_number` VARCHAR(20) NOT NULL,
  `mpesa_receipt_number` VARCHAR(50) DEFAULT NULL,
  `result_code` VARCHAR(20) DEFAULT NULL,
  `result_desc` TEXT DEFAULT NULL,
  `transaction_date` VARCHAR(50) DEFAULT NULL,
  `status` ENUM('pending', 'success', 'failed') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  INDEX `idx_order_id` (`order_id`),
  INDEX `idx_checkout_request_id` (`checkout_request_id`),
  INDEX `idx_merchant_request_id` (`merchant_request_id`),
  INDEX `idx_status` (`status`),
  INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add foreign key constraint to orders table
ALTER TABLE `mpesa_transactions`
ADD CONSTRAINT `fk_mpesa_transactions_order_id`
FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`)
ON DELETE CASCADE
ON UPDATE CASCADE;

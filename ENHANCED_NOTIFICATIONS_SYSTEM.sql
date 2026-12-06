-- Enhanced Notifications System
-- Run this SQL to add new columns and tables for comprehensive notification tracking

-- Add new columns to notifications table
ALTER TABLE `notifications` 
ADD COLUMN `action_type` VARCHAR(255) NULL AFTER `type`,
ADD COLUMN `resource_type` VARCHAR(255) NULL AFTER `action_type`,
ADD COLUMN `resource_id` BIGINT UNSIGNED NULL AFTER `resource_type`,
ADD COLUMN `actor_id` BIGINT UNSIGNED NULL AFTER `resource_id`,
ADD COLUMN `amount` DECIMAL(15,2) NULL AFTER `actor_id`,
ADD COLUMN `receipt_id` VARCHAR(255) NULL AFTER `amount`,
ADD COLUMN `details` JSON NULL AFTER `data`,
ADD COLUMN `deleted_at` TIMESTAMP NULL AFTER `updated_at`;

-- Create notification_reads table for tracking who read each notification
CREATE TABLE `notification_reads` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `notification_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `read_at` TIMESTAMP NOT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_reads_notification_id_user_id_unique` (`notification_id`, `user_id`),
  KEY `notification_reads_notification_id_foreign` (`notification_id`),
  KEY `notification_reads_user_id_foreign` (`user_id`),
  CONSTRAINT `notification_reads_notification_id_foreign` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notification_reads_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Example of updating existing notifications with detailed information
-- UPDATE `notifications` 
-- SET 
--   `action_type` = 'created',
--   `resource_type` = 'transaction',
--   `details` = JSON_OBJECT(
--     'employee_name', 'John Doe',
--     'service_names', JSON_ARRAY('Haircut', 'Manicure'),
--     'payment_method', 'Cash'
--   )
-- WHERE `type` = 'Income' OR `type` = 'Expense';

-- ============================================
-- COMPREHENSIVE NOTIFICATION SYSTEM MIGRATION
-- Run this SQL directly in your database
-- ============================================

-- Step 1: Drop old notification_reads table if it exists
DROP TABLE IF EXISTS `notification_reads`;

-- Step 2: Add new columns to notifications table (skip if already exists)
ALTER TABLE `notifications` 
ADD COLUMN IF NOT EXISTS `actor_id` BIGINT UNSIGNED NULL AFTER `type`,
ADD COLUMN IF NOT EXISTS `actor_name` VARCHAR(255) NULL AFTER `actor_id`,
ADD COLUMN IF NOT EXISTS `actor_email` VARCHAR(255) NULL AFTER `actor_name`,
ADD COLUMN IF NOT EXISTS `action` VARCHAR(255) NULL AFTER `actor_email`,
ADD COLUMN IF NOT EXISTS `module` VARCHAR(255) NULL AFTER `action`,
ADD COLUMN IF NOT EXISTS `record_id` BIGINT UNSIGNED NULL AFTER `module`,
ADD COLUMN IF NOT EXISTS `record_reference` VARCHAR(255) NULL AFTER `record_id`,
ADD COLUMN IF NOT EXISTS `record_url` VARCHAR(255) NULL AFTER `record_reference`,
ADD COLUMN IF NOT EXISTS `total_amount` DECIMAL(15,2) NULL AFTER `record_url`,
ADD COLUMN IF NOT EXISTS `payment_method` VARCHAR(255) NULL AFTER `total_amount`,
ADD COLUMN IF NOT EXISTS `customer_name` VARCHAR(255) NULL AFTER `payment_method`,
ADD COLUMN IF NOT EXISTS `items` JSON NULL AFTER `customer_name`,
ADD COLUMN IF NOT EXISTS `changes` JSON NULL AFTER `items`,
ADD COLUMN IF NOT EXISTS `snapshot` JSON NULL AFTER `changes`,
ADD COLUMN IF NOT EXISTS `is_deleted` TINYINT(1) DEFAULT 0 AFTER `snapshot`;

-- Step 3: Add soft deletes column if not exists
ALTER TABLE `notifications` 
ADD COLUMN IF NOT EXISTS `deleted_at` TIMESTAMP NULL AFTER `updated_at`;

-- Step 4: Add foreign key constraint for actor_id (drop first if exists)
ALTER TABLE `notifications` DROP FOREIGN KEY IF EXISTS `notifications_actor_id_foreign`;
ALTER TABLE `notifications` 
ADD CONSTRAINT `notifications_actor_id_foreign` 
FOREIGN KEY (`actor_id`) REFERENCES `users`(`id`) ON DELETE SET NULL;

-- Step 5: Create notification_user pivot table for per-user read/delete tracking
CREATE TABLE IF NOT EXISTS `notification_user` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `notification_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `read_at` TIMESTAMP NULL,
  `deleted_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_user_notification_id_user_id_unique` (`notification_id`, `user_id`),
  KEY `notification_user_notification_id_foreign` (`notification_id`),
  KEY `notification_user_user_id_foreign` (`user_id`),
  KEY `notification_user_user_id_read_at_index` (`user_id`, `read_at`),
  KEY `notification_user_user_id_deleted_at_index` (`user_id`, `deleted_at`),
  CONSTRAINT `notification_user_notification_id_foreign` 
    FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notification_user_user_id_foreign` 
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- MIGRATION COMPLETE
-- ============================================
-- Now you can refresh the page and the notification system will work!

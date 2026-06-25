-- database.sql
CREATE DATABASE IF NOT EXISTS vidora;
USE vidora;

CREATE TABLE `users` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `niche` VARCHAR(100) DEFAULT NULL,
    `status` ENUM('active', 'banned') DEFAULT 'active',
    `verification_code` VARCHAR(6) DEFAULT NULL,
    `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE `admins` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` VARCHAR(50) DEFAULT 'admin',
    `two_factor_secret` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE `campaigns` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `banner_path` VARCHAR(255) DEFAULT NULL,
    `brand_name` VARCHAR(255) NOT NULL,
    `platform` ENUM('YouTube', 'Instagram', 'TikTok', 'Other') NOT NULL,
    `reward_amount` DECIMAL(10, 2) NOT NULL,
    `max_participants` INT DEFAULT NULL,
    `current_participants` INT DEFAULT 0,
    `deadline` DATETIME NOT NULL,
    `difficulty` ENUM('Easy', 'Medium', 'Hard') DEFAULT 'Medium',
    `status` ENUM('Draft', 'Active', 'Paused', 'Completed', 'Archived') DEFAULT 'Draft',
    `tutorial_link` VARCHAR(500) DEFAULT NULL,
    `example_link` VARCHAR(500) DEFAULT NULL,
    `created_by` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (`created_by`) REFERENCES `admins`(`id`) ON DELETE CASCADE
);

CREATE TABLE `tags` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE `campaign_tags` (
    `campaign_id` BIGINT UNSIGNED NOT NULL,
    `tag_id` BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (`campaign_id`, `tag_id`),
    FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`tag_id`) REFERENCES `tags`(`id`) ON DELETE CASCADE
);

CREATE TABLE `campaign_participations` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `campaign_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `status` ENUM('joined', 'withdrawn') DEFAULT 'joined',
    `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_participation` (`campaign_id`, `user_id`),
    FOREIGN KEY (`campaign_id`) REFERENCES `campaigns`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

CREATE TABLE `submissions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `campaign_participation_id` BIGINT UNSIGNED NOT NULL,
    `proof_type` ENUM('link', 'screenshot', 'video') NOT NULL,
    `proof_path_or_url` VARCHAR(500) NOT NULL,
    `status` ENUM('pending', 'under_review', 'approved', 'rejected') DEFAULT 'pending',
    `rejection_reason` TEXT DEFAULT NULL,
    `reviewed_by` BIGINT UNSIGNED DEFAULT NULL,
    `reviewed_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`campaign_participation_id`) REFERENCES `campaign_participations`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`reviewed_by`) REFERENCES `admins`(`id`) ON DELETE SET NULL
);

CREATE TABLE `wallet_transactions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `type` ENUM('earning', 'payout_debit', 'refund', 'manual_adjustment') NOT NULL,
    `amount` DECIMAL(10, 2) NOT NULL,
    `reference_type` VARCHAR(50) NOT NULL, -- e.g., 'submission', 'payout_request'
    `reference_id` BIGINT UNSIGNED NOT NULL,
    `balance_after` DECIMAL(10, 2) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_transaction_ref` (`reference_type`, `reference_id`, `type`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

CREATE TABLE `payout_requests` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `amount` DECIMAL(10, 2) NOT NULL,
    `method` ENUM('UPI', 'Bank Transfer', 'PayPal') NOT NULL,
    `destination_details` JSON NOT NULL,
    `status` ENUM('requested', 'under_review', 'approved', 'processing', 'completed', 'rejected', 'failed') DEFAULT 'requested',
    `processed_by` BIGINT UNSIGNED DEFAULT NULL,
    `processed_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`processed_by`) REFERENCES `admins`(`id`) ON DELETE SET NULL
);

CREATE TABLE `levels` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL,
    `min_xp` INT NOT NULL,
    `benefits_description` TEXT DEFAULT NULL
);

CREATE TABLE `xp_events` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `amount` INT NOT NULL,
    `reason` VARCHAR(255) NOT NULL,
    `reference_type` VARCHAR(50) DEFAULT NULL,
    `reference_id` BIGINT UNSIGNED DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

CREATE TABLE `badges` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT NOT NULL,
    `icon_path` VARCHAR(255) DEFAULT NULL
);

CREATE TABLE `user_badges` (
    `user_id` BIGINT UNSIGNED NOT NULL,
    `badge_id` BIGINT UNSIGNED NOT NULL,
    `awarded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`, `badge_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`badge_id`) REFERENCES `badges`(`id`) ON DELETE CASCADE
);

CREATE TABLE `notifications` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED DEFAULT NULL,
    `type` VARCHAR(50) NOT NULL,
    `payload` JSON NOT NULL,
    `is_read` BOOLEAN DEFAULT FALSE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

CREATE TABLE `audit_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `actor_type` ENUM('user', 'admin', 'system') NOT NULL,
    `actor_id` BIGINT UNSIGNED DEFAULT NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(50) NOT NULL,
    `entity_id` BIGINT UNSIGNED DEFAULT NULL,
    `old_value` JSON DEFAULT NULL,
    `new_value` JSON DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed Data
-- Password for admin is 'password' (bcrypt hash of 'password')
INSERT INTO `admins` (`name`, `email`, `password_hash`, `role`) VALUES
('Super Admin', 'admin@vidora.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin');

-- Password for users is 'password'
INSERT INTO `users` (`name`, `email`, `password_hash`, `niche`, `status`) VALUES
('Creator One', 'creator1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Tech', 'active'),
('Creator Two', 'creator2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lifestyle', 'active');

INSERT INTO `levels` (`name`, `min_xp`, `benefits_description`) VALUES
('Beginner', 0, 'Welcome to Vidora!'),
('Rising Creator', 1000, 'Access to Medium difficulty campaigns'),
('Verified Creator', 5000, 'Access to Hard difficulty campaigns, priority payout'),
('Elite Creator', 10000, 'Lower payout threshold'),
('Pro Influencer', 25000, 'Dedicated account manager'),
('Vidora Ambassador', 50000, 'Highest reward multiplier');

INSERT INTO `tags` (`name`) VALUES
('Tech'), ('Beauty'), ('Gaming'), ('Lifestyle'), ('Finance'), ('Fashion');

INSERT INTO `campaigns` (`title`, `description`, `brand_name`, `platform`, `reward_amount`, `max_participants`, `deadline`, `difficulty`, `status`, `created_by`) VALUES
('Tech Gadget Review', 'Review our latest smartphone model. Ensure 1 minute feature highlight.', 'TechCorp', 'YouTube', 50.00, 10, DATE_ADD(NOW(), INTERVAL 30 DAY), 'Medium', 'Active', 1),
('Fashion Haul Spring', 'Try on 5 outfits from our Spring collection and post a reel.', 'ChicStyle', 'Instagram', 25.00, 50, DATE_ADD(NOW(), INTERVAL 15 DAY), 'Easy', 'Active', 1);

INSERT INTO `campaign_tags` (`campaign_id`, `tag_id`) VALUES
(1, 1), -- Tech Gadget Review -> Tech
(2, 6); -- Fashion Haul Spring -> Fashion

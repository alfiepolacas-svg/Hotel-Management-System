-- Create user_preferences table for extended profile information
USE `hotel_management_system`;

CREATE TABLE IF NOT EXISTS `user_preferences` (
    `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT(11) UNSIGNED NOT NULL,
    `birth_date` DATE DEFAULT NULL,
    `address` TEXT DEFAULT NULL,
    `emergency_contact_name` VARCHAR(100) DEFAULT NULL,
    `emergency_contact_phone` VARCHAR(20) DEFAULT NULL,
    `department` VARCHAR(50) DEFAULT NULL,
    `position` VARCHAR(50) DEFAULT NULL,
    `hire_date` DATE DEFAULT NULL,
    `language` VARCHAR(20) DEFAULT 'English',
    `timezone` VARCHAR(50) DEFAULT 'Asia/Manila',
    `two_factor_enabled` BOOLEAN DEFAULT FALSE,
    `email_notifications` BOOLEAN DEFAULT TRUE,
    `sms_notifications` BOOLEAN DEFAULT FALSE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unique_user` (`user_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create default preferences for existing users
INSERT IGNORE INTO user_preferences (user_id, department, position, hire_date, language, timezone, two_factor_enabled, email_notifications, sms_notifications)
SELECT 
    id,
    CONCAT(UPPER(SUBSTRING(role, 1, 1)), LOWER(SUBSTRING(role, 2))) as department,
    CONCAT(UPPER(SUBSTRING(role, 1, 1)), LOWER(SUBSTRING(role, 2))) as position,
    DATE(created_at) as hire_date,
    'English' as language,
    'Asia/Manila' as timezone,
    FALSE as two_factor_enabled,
    TRUE as email_notifications,
    FALSE as sms_notifications
FROM users;
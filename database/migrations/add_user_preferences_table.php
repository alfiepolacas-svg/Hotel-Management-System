<?php
/**
 * Add user_preferences table for extended profile information
 */

// Database configuration
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "hotel_management_system";

// Create connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h3>Creating user_preferences table...</h3>";

// Create user_preferences table
$create_table_sql = "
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
";

if ($conn->query($create_table_sql) === TRUE) {
    echo "✅ user_preferences table created successfully!<br>";
    
    // Check if there are existing users without preferences
    $users_result = $conn->query("SELECT id, role, created_at FROM users");
    if ($users_result->num_rows > 0) {
        echo "<h4>Creating default preferences for existing users...</h4>";
        
        while ($user = $users_result->fetch_assoc()) {
            // Check if preferences already exist
            $check_prefs = $conn->prepare("SELECT id FROM user_preferences WHERE user_id = ?");
            $check_prefs->bind_param("i", $user['id']);
            $check_prefs->execute();
            
            if ($check_prefs->get_result()->num_rows == 0) {
                // Create default preferences
                $dept = ucfirst($user['role']);
                $position = ucfirst($user['role']);
                
                $insert_prefs = $conn->prepare("
                    INSERT INTO user_preferences 
                    (user_id, department, position, hire_date, language, timezone, two_factor_enabled, email_notifications, sms_notifications) 
                    VALUES (?, ?, ?, ?, 'English', 'Asia/Manila', FALSE, TRUE, FALSE)
                ");
                $insert_prefs->bind_param("isss", $user['id'], $dept, $position, $user['created_at']);
                
                if ($insert_prefs->execute()) {
                    echo "✅ Default preferences created for user ID: {$user['id']}<br>";
                } else {
                    echo "❌ Error creating preferences for user ID: {$user['id']}<br>";
                }
                $insert_prefs->close();
            }
            $check_prefs->close();
        }
    }
    
    echo "<br><strong>Migration completed successfully!</strong><br>";
    echo "<p>You can now use the profile module with real user data.</p>";
    
} else {
    echo "❌ Error creating table: " . $conn->error;
}

$conn->close();
?>
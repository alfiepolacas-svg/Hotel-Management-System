<?php
/**
 * Add Check-in/Check-out Columns Migration
 * Adds necessary columns for enhanced check-in/check-out functionality
 */

// Database connection
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "hotel_management_system";

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "<h2>Adding Check-in/Check-out Columns to Hotel Management System</h2>";

try {
    // Check existing columns first
    $existing_check = $conn->query("SHOW COLUMNS FROM reservations");
    $existing_columns = [];
    while ($row = $existing_check->fetch_assoc()) {
        $existing_columns[] = $row['Field'];
    }
    
    echo "<h3>Existing columns analysis:</h3>";
    $already_exists = [];
    $columns_to_add = [];
    
    // Check for existing similar columns and map them
    if (in_array('actual_check_in', $existing_columns)) {
        echo "✓ actual_check_in already exists (equivalent to actual_checkin_time)<br>";
        $already_exists['actual_checkin_time'] = 'actual_check_in';
    } else {
        $columns_to_add['actual_checkin_time'] = "DATETIME DEFAULT NULL COMMENT 'Actual check-in timestamp'";
    }
    
    if (in_array('actual_check_out', $existing_columns)) {
        echo "✓ actual_check_out already exists (equivalent to actual_checkout_time)<br>";
        $already_exists['actual_checkout_time'] = 'actual_check_out';
    } else {
        $columns_to_add['actual_checkout_time'] = "DATETIME DEFAULT NULL COMMENT 'Actual check-out timestamp'";
    }
    
    if (in_array('special_requests', $existing_columns)) {
        echo "✓ special_requests already exists<br>";
        $already_exists['special_requests'] = 'special_requests';
    } else {
        $columns_to_add['special_requests'] = "TEXT DEFAULT NULL COMMENT 'Special guest requests'";
    }
    
    // Add remaining columns that need to be created
    $new_columns = [
        'checkin_notes' => "TEXT DEFAULT NULL COMMENT 'Check-in process notes'",
        'checkout_notes' => "TEXT DEFAULT NULL COMMENT 'Check-out process notes'",
        'id_verification' => "ENUM('Verified', 'Pending', 'Not Required') DEFAULT 'Pending' COMMENT 'ID verification status'",
        'security_deposit' => "DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Security deposit amount'",
        'room_condition' => "ENUM('Good', 'Minor Issues', 'Damages', 'Major Damages') DEFAULT 'Good' COMMENT 'Room condition on checkout'",
        'damages_cost' => "DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Cost of room damages'",
        'additional_charges' => "DECIMAL(10,2) DEFAULT 0.00 COMMENT 'Additional charges (minibar, laundry, etc)'"
    ];
    
    foreach ($new_columns as $column_name => $column_definition) {
        if (!in_array($column_name, $existing_columns)) {
            $columns_to_add[$column_name] = $column_definition;
        } else {
            echo "✓ $column_name already exists<br>";
        }
    }
    
    echo "<p>Checking reservations table structure...</p>";
    
    // Get current columns
    $current_columns_result = $conn->query("SHOW COLUMNS FROM reservations");
    $current_columns = [];
    while ($row = $current_columns_result->fetch_assoc()) {
        $current_columns[] = $row['Field'];
    }
    
    $columns_added = 0;
    
    foreach ($columns_to_add as $column_name => $column_definition) {
        if (!in_array($column_name, $current_columns)) {
            echo "<p>Adding column: <strong>$column_name</strong>...</p>";
            
            $alter_query = "ALTER TABLE reservations ADD COLUMN `$column_name` $column_definition";
            
            if ($conn->query($alter_query)) {
                echo "✓ Column '$column_name' added successfully<br>";
                $columns_added++;
            } else {
                throw new Exception("Error adding column '$column_name': " . $conn->error);
            }
        } else {
            echo "✓ Column '$column_name' already exists<br>";
        }
    }
    
    // Also check if we need to add payment_type to payments table for tracking different payment types
    echo "<p>Checking payments table for payment_type column...</p>";
    
    $payments_columns_result = $conn->query("SHOW COLUMNS FROM payments");
    $payments_columns = [];
    while ($row = $payments_columns_result->fetch_assoc()) {
        $payments_columns[] = $row['Field'];
    }
    
    if (!in_array('payment_type', $payments_columns)) {
        echo "<p>Adding payment_type column to payments table...</p>";
        
        $alter_payments = "ALTER TABLE payments ADD COLUMN `payment_type` ENUM('Room Charge', 'Security Deposit', 'Minibar Charges', 'Laundry Charges', 'Damage Charges', 'Deposit Refund', 'Other') DEFAULT 'Room Charge' COMMENT 'Type of payment'";
        
        if ($conn->query($alter_payments)) {
            echo "✓ Column 'payment_type' added to payments table<br>";
            $columns_added++;
        } else {
            throw new Exception("Error adding payment_type column: " . $conn->error);
        }
    } else {
        echo "✓ Column 'payment_type' already exists in payments table<br>";
    }
    
    if ($columns_added > 0) {
        echo "<h3>✅ Database migration complete!</h3>";
        echo "<p>Added $columns_added new columns for enhanced check-in/check-out functionality.</p>";
    } else {
        echo "<h3>✅ Database is already up to date!</h3>";
        echo "<p>All required columns already exist.</p>";
    }
    
    echo "<p><a href='admin/modules/check-in-out/' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Check-in/Check-out Management</a></p>";

} catch (Exception $e) {
    echo "<h3 style='color: red;'>❌ Error: " . $e->getMessage() . "</h3>";
}

$conn->close();
?>
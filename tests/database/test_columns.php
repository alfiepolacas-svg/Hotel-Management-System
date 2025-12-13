<?php
/**
 * Test Database Columns
 * Quick test to see what columns exist in the reservations table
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

echo "<h2>Current Reservations Table Structure</h2>";

try {
    // Get current columns
    $current_columns_result = $conn->query("SHOW COLUMNS FROM reservations");
    
    if ($current_columns_result) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Column Name</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        
        while ($row = $current_columns_result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Default']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Extra']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Check specifically for enhanced columns
        $enhanced_columns = [
            'actual_checkin_time', 'actual_checkout_time', 'checkin_notes', 
            'checkout_notes', 'id_verification', 'security_deposit', 
            'room_condition', 'damages_cost', 'additional_charges'
        ];
        
        echo "<h3>Enhanced Check-in/out Columns Status:</h3>";
        $current_columns_result = $conn->query("SHOW COLUMNS FROM reservations");
        $existing_columns = [];
        while ($row = $current_columns_result->fetch_assoc()) {
            $existing_columns[] = $row['Field'];
        }
        
        foreach ($enhanced_columns as $column) {
            $status = in_array($column, $existing_columns) ? "✅ EXISTS" : "❌ MISSING";
            echo "<p><strong>$column</strong>: $status</p>";
        }
        
        // Also check payments table for payment_type
        echo "<h3>Payments Table - payment_type Column:</h3>";
        $payments_columns_result = $conn->query("SHOW COLUMNS FROM payments");
        $payment_columns = [];
        while ($row = $payments_columns_result->fetch_assoc()) {
            $payment_columns[] = $row['Field'];
        }
        
        $payment_type_exists = in_array('payment_type', $payment_columns);
        $status = $payment_type_exists ? "✅ EXISTS" : "❌ MISSING";
        echo "<p><strong>payment_type</strong>: $status</p>";
        
    } else {
        echo "<p style='color: red;'>Error: Could not retrieve table structure.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}

$conn->close();
?>
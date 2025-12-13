<?php
/**
 * Add Refunds Table Migration
 * Creates refunds table for comprehensive refund management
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

echo "<h2>Adding Refunds Management System</h2>";

try {
    // Check if refunds table already exists
    $check_refunds = $conn->query("SHOW TABLES LIKE 'refunds'");
    
    if ($check_refunds->num_rows > 0) {
        echo "<p>✓ Refunds table already exists</p>";
    } else {
        echo "<p>Creating refunds table...</p>";
        
        // First, check if related tables exist
        $tables_info = [];
        $table_check = $conn->query("
            SELECT TABLE_NAME, ENGINE 
            FROM information_schema.TABLES 
            WHERE TABLE_SCHEMA = 'hotel_management_system'
            AND TABLE_NAME IN ('guests', 'reservations', 'payments', 'invoices')
        ");
        
        while ($row = $table_check->fetch_assoc()) {
            $tables_info[$row['TABLE_NAME']] = $row['ENGINE'];
            echo "✓ Found table: {$row['TABLE_NAME']} (Engine: {$row['ENGINE']})<br>";
        }
        
        $create_refunds = "
            CREATE TABLE `refunds` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `refund_number` varchar(50) NOT NULL UNIQUE,
                `reservation_id` int(11) DEFAULT NULL,
                `guest_id` int(11) DEFAULT NULL,
                `payment_id` int(11) DEFAULT NULL,
                `invoice_id` int(11) DEFAULT NULL,
                `refund_type` enum('Full Refund', 'Partial Refund', 'Service Refund', 'Cancellation Refund', 'Damage Deposit Refund', 'Overpayment Refund', 'Other') NOT NULL DEFAULT 'Partial Refund',
                `original_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
                `refund_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
                `refund_reason` enum('Guest Request', 'Cancellation', 'Overbooking', 'Service Issue', 'Damage Dispute', 'System Error', 'Policy Violation', 'Emergency', 'Other') NOT NULL DEFAULT 'Guest Request',
                `reason_details` text DEFAULT NULL,
                `refund_method` enum('Cash', 'Credit Card', 'Bank Transfer', 'Check', 'Store Credit', 'Original Payment Method', 'Other') NOT NULL DEFAULT 'Original Payment Method',
                `status` enum('Pending', 'Approved', 'Processing', 'Completed', 'Rejected', 'Cancelled') NOT NULL DEFAULT 'Pending',
                `requested_by` varchar(255) DEFAULT NULL,
                `approved_by` varchar(255) DEFAULT NULL,
                `processed_by` varchar(255) DEFAULT NULL,
                `request_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `approved_date` datetime DEFAULT NULL,
                `processed_date` datetime DEFAULT NULL,
                `completed_date` datetime DEFAULT NULL,
                `transaction_reference` varchar(100) DEFAULT NULL,
                `processing_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
                `net_refund_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
                `notes` text DEFAULT NULL,
                `admin_notes` text DEFAULT NULL,
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_refund_number` (`refund_number`),
                KEY `idx_reservation_id` (`reservation_id`),
                KEY `idx_guest_id` (`guest_id`),
                KEY `idx_payment_id` (`payment_id`),
                KEY `idx_invoice_id` (`invoice_id`),
                KEY `idx_status` (`status`),
                KEY `idx_refund_type` (`refund_type`),
                KEY `idx_request_date` (`request_date`),
                KEY `idx_processed_date` (`processed_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        if ($conn->query($create_refunds)) {
            echo "✓ Refunds table created successfully<br>";
            
            // Now add foreign key constraints separately if tables exist
            try {
                echo "<p>Adding foreign key constraints...</p>";
                
                if (isset($tables_info['reservations'])) {
                    $add_fk_reservation = "ALTER TABLE refunds ADD CONSTRAINT fk_refunds_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE SET NULL ON UPDATE CASCADE";
                    if ($conn->query($add_fk_reservation)) {
                        echo "✓ Added foreign key constraint for reservation_id<br>";
                    } else {
                        echo "⚠ Warning: Could not add reservation foreign key: " . $conn->error . "<br>";
                    }
                }
                
                if (isset($tables_info['guests'])) {
                    $add_fk_guest = "ALTER TABLE refunds ADD CONSTRAINT fk_refunds_guest FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE SET NULL ON UPDATE CASCADE";
                    if ($conn->query($add_fk_guest)) {
                        echo "✓ Added foreign key constraint for guest_id<br>";
                    } else {
                        echo "⚠ Warning: Could not add guest foreign key: " . $conn->error . "<br>";
                    }
                }
                
                if (isset($tables_info['payments'])) {
                    $add_fk_payment = "ALTER TABLE refunds ADD CONSTRAINT fk_refunds_payment FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL ON UPDATE CASCADE";
                    if ($conn->query($add_fk_payment)) {
                        echo "✓ Added foreign key constraint for payment_id<br>";
                    } else {
                        echo "⚠ Warning: Could not add payment foreign key: " . $conn->error . "<br>";
                    }
                }
                
                if (isset($tables_info['invoices'])) {
                    $add_fk_invoice = "ALTER TABLE refunds ADD CONSTRAINT fk_refunds_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE SET NULL ON UPDATE CASCADE";
                    if ($conn->query($add_fk_invoice)) {
                        echo "✓ Added foreign key constraint for invoice_id<br>";
                    } else {
                        echo "⚠ Warning: Could not add invoice foreign key: " . $conn->error . "<br>";
                    }
                }
                
            } catch (Exception $fk_error) {
                echo "⚠ Warning: Some foreign key constraints not added: " . $fk_error->getMessage() . "<br>";
                echo "✓ Table created without some foreign keys - refunds will still work<br>";
            }
            
        } else {
            throw new Exception("Error creating refunds table: " . $conn->error);
        }
    }
    
    // Add refund_id column to payments table if it doesn't exist (for tracking refund payments)
    $payments_columns_result = $conn->query("SHOW COLUMNS FROM payments");
    $payments_columns = [];
    while ($row = $payments_columns_result->fetch_assoc()) {
        $payments_columns[] = $row['Field'];
    }
    
    if (!in_array('refund_id', $payments_columns)) {
        echo "<p>Adding refund_id column to payments table...</p>";
        
        $alter_payments = "ALTER TABLE payments ADD COLUMN `refund_id` int(11) DEFAULT NULL AFTER `invoice_id`";
        
        if ($conn->query($alter_payments)) {
            echo "✓ Added refund_id column to payments table<br>";
            
            // Add foreign key constraint if refunds table exists
            try {
                $add_fk = "ALTER TABLE payments ADD CONSTRAINT fk_payments_refund FOREIGN KEY (refund_id) REFERENCES refunds(id) ON DELETE SET NULL ON UPDATE CASCADE";
                if ($conn->query($add_fk)) {
                    echo "✓ Added foreign key constraint for refund_id<br>";
                } else {
                    echo "⚠ Warning: Could not add foreign key constraint: " . $conn->error . "<br>";
                }
            } catch (Exception $fk_error) {
                echo "⚠ Warning: Foreign key constraint not added for refund_id<br>";
            }
        } else {
            throw new Exception("Error adding refund_id column: " . $conn->error);
        }
    } else {
        echo "✓ Column 'refund_id' already exists in payments table<br>";
    }
    
    // Update payment status enum to include 'Refunded' if not already present
    echo "<p>Checking payment status enum values...</p>";
    $payment_status_check = $conn->query("SHOW COLUMNS FROM payments LIKE 'status'");
    $payment_status_info = $payment_status_check->fetch_assoc();
    
    if ($payment_status_info && strpos($payment_status_info['Type'], 'Refunded') === false) {
        echo "<p>Adding 'Refunded' to payment status enum...</p>";
        
        $alter_payment_status = "ALTER TABLE payments MODIFY COLUMN status ENUM('Pending', 'Paid', 'Failed', 'Cancelled', 'Refunded', 'Partially Refunded') NOT NULL DEFAULT 'Pending'";
        
        if ($conn->query($alter_payment_status)) {
            echo "✓ Updated payment status enum to include refund statuses<br>";
        } else {
            echo "⚠ Warning: Could not update payment status enum: " . $conn->error . "<br>";
        }
    } else {
        echo "✓ Payment status enum already includes refund statuses<br>";
    }
    
    // Create some sample refunds from existing data
    echo "<h3>Creating sample refunds from existing data...</h3>";
    
    $sample_payments = $conn->query("
        SELECT p.*, r.id as reservation_id, r.guest_id, 
               CONCAT(g.first_name, ' ', g.last_name) as guest_name, g.email
        FROM payments p 
        JOIN reservations r ON p.reservation_id = r.id
        JOIN guests g ON r.guest_id = g.id 
        WHERE p.status = 'Paid' 
        AND NOT EXISTS (SELECT 1 FROM refunds WHERE payment_id = p.id)
        ORDER BY p.payment_date DESC 
        LIMIT 3
    ");
    
    $refunds_created = 0;
    
    while ($payment = $sample_payments->fetch_assoc()) {
        $refund_number = 'REF-' . date('Y') . '-' . str_pad($payment['id'], 6, '0', STR_PAD_LEFT);
        $refund_amount = round($payment['amount'] * 0.1, 2); // 10% sample refund
        $processing_fee = round($refund_amount * 0.03, 2); // 3% processing fee
        $net_refund = $refund_amount - $processing_fee;
        
        $insert_refund = $conn->prepare("
            INSERT INTO refunds 
            (refund_number, reservation_id, guest_id, payment_id, refund_type, 
             original_amount, refund_amount, refund_reason, reason_details,
             refund_method, status, requested_by, processing_fee, net_refund_amount, notes) 
            VALUES (?, ?, ?, ?, 'Partial Refund', ?, ?, 'Service Issue', 
                   'Sample refund for service adjustment', 'Original Payment Method', 
                   'Completed', 'System Admin', ?, ?, 'Sample refund entry for demonstration')
        ");
        
        $insert_refund->bind_param(
            "siisdddd", 
            $refund_number, $payment['reservation_id'], $payment['guest_id'], $payment['id'],
            $payment['amount'], $refund_amount, $processing_fee, $net_refund
        );
        
        if ($insert_refund->execute()) {
            $refunds_created++;
            echo "✓ Created sample refund {$refund_number} for payment #{$payment['id']} - {$payment['guest_name']}<br>";
        }
        
        $insert_refund->close();
    }
    
    echo "<h3>✅ Refunds system setup complete!</h3>";
    echo "<p>Created {$refunds_created} sample refunds from existing payments.</p>";
    echo "<p>Features included:</p>";
    echo "<ul>";
    echo "<li>✓ Comprehensive refund tracking</li>";
    echo "<li>✓ Multiple refund types and reasons</li>";
    echo "<li>✓ Approval workflow (Pending → Approved → Processing → Completed)</li>";
    echo "<li>✓ Processing fees calculation</li>";
    echo "<li>✓ Multiple refund methods</li>";
    echo "<li>✓ Integration with payments, reservations, and invoices</li>";
    echo "<li>✓ Audit trail with timestamps</li>";
    echo "</ul>";
    echo "<p><a href='admin/modules/refunds/' style='background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Refunds Management</a></p>";

} catch (Exception $e) {
    echo "<h3 style='color: red;'>❌ Error: " . $e->getMessage() . "</h3>";
}

$conn->close();
?>
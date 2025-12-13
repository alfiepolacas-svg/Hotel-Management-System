<?php
/**
 * Add Invoices Table Migration
 * Creates invoices and invoice_items tables for comprehensive invoice management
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

echo "<h2>Adding Invoices Management System</h2>";

try {
    // Check if invoices table already exists
    $check_invoices = $conn->query("SHOW TABLES LIKE 'invoices'");
    $check_invoice_items = $conn->query("SHOW TABLES LIKE 'invoice_items'");
    
    if ($check_invoices->num_rows > 0) {
        echo "<p>✓ Invoices table already exists</p>";
    } else {
        echo "<p>Creating invoices table...</p>";
        
        // First, check the engine and structure of referenced tables
        $tables_info = [];
        $table_check = $conn->query("
            SELECT TABLE_NAME, ENGINE 
            FROM information_schema.TABLES 
            WHERE TABLE_SCHEMA = 'hotel_management_system'
            AND TABLE_NAME IN ('guests', 'reservations')
        ");
        
        while ($row = $table_check->fetch_assoc()) {
            $tables_info[$row['TABLE_NAME']] = $row['ENGINE'];
            echo "✓ Found table: {$row['TABLE_NAME']} (Engine: {$row['ENGINE']})<br>";
        }
        
        // Check if referenced columns exist
        $reservations_columns = [];
        $res_cols = $conn->query("DESCRIBE reservations");
        while ($row = $res_cols->fetch_assoc()) {
            $reservations_columns[] = $row['Field'];
        }
        
        $guests_columns = [];
        $guest_cols = $conn->query("DESCRIBE guests");
        while ($row = $guest_cols->fetch_assoc()) {
            $guests_columns[] = $row['Field'];
        }
        
        if (!in_array('id', $reservations_columns) || !in_array('id', $guests_columns)) {
            throw new Exception("Referenced tables missing 'id' columns");
        }
        
        $create_invoices = "
            CREATE TABLE `invoices` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `invoice_number` varchar(50) NOT NULL UNIQUE,
                `reservation_id` int(11) DEFAULT NULL,
                `guest_id` int(11) DEFAULT NULL,
                `invoice_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `due_date` datetime NOT NULL,
                `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
                `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
                `tax_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
                `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
                `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
                `paid_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
                `balance_due` decimal(10,2) NOT NULL DEFAULT 0.00,
                `status` enum('Draft', 'Sent', 'Paid', 'Overdue', 'Cancelled') NOT NULL DEFAULT 'Draft',
                `payment_status` enum('Unpaid', 'Partially Paid', 'Paid', 'Refunded') NOT NULL DEFAULT 'Unpaid',
                `notes` text DEFAULT NULL,
                `terms_conditions` text DEFAULT NULL,
                `created_by` int(11) DEFAULT NULL,
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_invoice_number` (`invoice_number`),
                KEY `idx_reservation_id` (`reservation_id`),
                KEY `idx_guest_id` (`guest_id`),
                KEY `idx_status` (`status`),
                KEY `idx_payment_status` (`payment_status`),
                KEY `idx_due_date` (`due_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        if ($conn->query($create_invoices)) {
            echo "✓ Invoices table created successfully<br>";
            
            // Now add foreign key constraints separately (safer approach)
            try {
                echo "<p>Adding foreign key constraints...</p>";
                
                $add_fk_reservation = "ALTER TABLE invoices ADD CONSTRAINT fk_invoices_reservation FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE SET NULL ON UPDATE CASCADE";
                if ($conn->query($add_fk_reservation)) {
                    echo "✓ Added foreign key constraint for reservation_id<br>";
                } else {
                    echo "⚠ Warning: Could not add reservation foreign key: " . $conn->error . "<br>";
                }
                
                $add_fk_guest = "ALTER TABLE invoices ADD CONSTRAINT fk_invoices_guest FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE SET NULL ON UPDATE CASCADE";
                if ($conn->query($add_fk_guest)) {
                    echo "✓ Added foreign key constraint for guest_id<br>";
                } else {
                    echo "⚠ Warning: Could not add guest foreign key: " . $conn->error . "<br>";
                }
                
            } catch (Exception $fk_error) {
                echo "⚠ Warning: Foreign key constraints not added: " . $fk_error->getMessage() . "<br>";
                echo "✓ Table created without foreign keys - invoices will still work<br>";
            }
            
        } else {
            throw new Exception("Error creating invoices table: " . $conn->error);
        }
    }
    
    if ($check_invoice_items->num_rows > 0) {
        echo "<p>✓ Invoice items table already exists</p>";
    } else {
        echo "<p>Creating invoice_items table...</p>";
        
        $create_invoice_items = "
            CREATE TABLE `invoice_items` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `invoice_id` int(11) NOT NULL,
                `item_type` enum('Room Charge', 'Service Charge', 'Tax', 'Amenity', 'Extra Charge', 'Discount', 'Other') NOT NULL DEFAULT 'Room Charge',
                `description` varchar(255) NOT NULL,
                `quantity` decimal(8,2) NOT NULL DEFAULT 1.00,
                `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
                `total_price` decimal(10,2) NOT NULL DEFAULT 0.00,
                `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
                `tax_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
                `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_invoice_id` (`invoice_id`),
                KEY `idx_item_type` (`item_type`),
                FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
        
        if ($conn->query($create_invoice_items)) {
            echo "✓ Invoice items table created successfully<br>";
        } else {
            throw new Exception("Error creating invoice_items table: " . $conn->error);
        }
    }
    
    // Add invoice_id column to payments table if it doesn't exist
    $payments_columns_result = $conn->query("SHOW COLUMNS FROM payments");
    $payments_columns = [];
    while ($row = $payments_columns_result->fetch_assoc()) {
        $payments_columns[] = $row['Field'];
    }
    
    if (!in_array('invoice_id', $payments_columns)) {
        echo "<p>Adding invoice_id column to payments table...</p>";
        
        $alter_payments = "ALTER TABLE payments ADD COLUMN `invoice_id` int(11) DEFAULT NULL AFTER `reservation_id`";
        
        if ($conn->query($alter_payments)) {
            echo "✓ Added invoice_id column to payments table<br>";
            
            // Add foreign key constraint
            try {
                $add_fk = "ALTER TABLE payments ADD CONSTRAINT fk_payments_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE SET NULL ON UPDATE CASCADE";
                if ($conn->query($add_fk)) {
                    echo "✓ Added foreign key constraint for invoice_id<br>";
                } else {
                    echo "⚠ Warning: Could not add foreign key constraint: " . $conn->error . "<br>";
                }
            } catch (Exception $fk_error) {
                echo "⚠ Warning: Foreign key constraint not added for payments table<br>";
            }
        } else {
            throw new Exception("Error adding invoice_id column: " . $conn->error);
        }
    } else {
        echo "✓ Column 'invoice_id' already exists in payments table<br>";
    }
    
    // Create some sample invoices from existing reservations
    echo "<h3>Creating sample invoices from existing data...</h3>";
    
    $sample_reservations = $conn->query("
        SELECT r.*, CONCAT(g.first_name, ' ', g.last_name) as guest_name, g.email
        FROM reservations r 
        JOIN guests g ON r.guest_id = g.id 
        WHERE r.status IN ('Confirmed', 'Checked-Out') 
        AND NOT EXISTS (SELECT 1 FROM invoices WHERE reservation_id = r.id)
        ORDER BY r.created_at DESC 
        LIMIT 10
    ");
    
    $invoices_created = 0;
    
    while ($reservation = $sample_reservations->fetch_assoc()) {
        $invoice_number = 'INV-' . date('Y') . '-' . str_pad($reservation['id'], 6, '0', STR_PAD_LEFT);
        $due_date = date('Y-m-d H:i:s', strtotime($reservation['check_out_date'] . ' +7 days'));
        $subtotal = $reservation['total_amount'];
        $tax_rate = 10.00; // 10% tax rate
        $tax_amount = round($subtotal * ($tax_rate / 100), 2);
        $total_amount = $subtotal + $tax_amount;
        
        // Get paid amount for this reservation
        $paid_result = $conn->query("SELECT COALESCE(SUM(amount), 0) as paid FROM payments WHERE reservation_id = {$reservation['id']} AND status = 'Paid'");
        $paid_amount = $paid_result->fetch_assoc()['paid'];
        $balance_due = $total_amount - $paid_amount;
        
        $payment_status = 'Unpaid';
        if ($paid_amount >= $total_amount) {
            $payment_status = 'Paid';
        } elseif ($paid_amount > 0) {
            $payment_status = 'Partially Paid';
        }
        
        $status = ($reservation['status'] == 'Checked-Out' && $payment_status == 'Paid') ? 'Paid' : 'Sent';
        
        $insert_invoice = $conn->prepare("
            INSERT INTO invoices 
            (invoice_number, reservation_id, guest_id, invoice_date, due_date, 
             subtotal, tax_rate, tax_amount, total_amount, paid_amount, balance_due, 
             status, payment_status, notes) 
            VALUES (?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $notes = "Invoice for reservation #{$reservation['id']} - {$reservation['guest_name']}";
        
        $insert_invoice->bind_param(
            "siissdddddsss", 
            $invoice_number, $reservation['id'], $reservation['guest_id'], $due_date,
            $subtotal, $tax_rate, $tax_amount, $total_amount, $paid_amount, $balance_due,
            $status, $payment_status, $notes
        );
        
        if ($insert_invoice->execute()) {
            $invoice_id = $conn->insert_id;
            
            // Add invoice items
            // Room charge
            $conn->query("
                INSERT INTO invoice_items 
                (invoice_id, item_type, description, quantity, unit_price, total_price, tax_rate, tax_amount) 
                VALUES 
                ({$invoice_id}, 'Room Charge', 'Room accommodation', 1.00, {$subtotal}, {$subtotal}, 0.00, 0.00)
            ");
            
            // Tax item
            $conn->query("
                INSERT INTO invoice_items 
                (invoice_id, item_type, description, quantity, unit_price, total_price, tax_rate, tax_amount) 
                VALUES 
                ({$invoice_id}, 'Tax', 'Service Tax ({$tax_rate}%)', 1.00, {$tax_amount}, {$tax_amount}, {$tax_rate}, {$tax_amount})
            ");
            
            $invoices_created++;
            echo "✓ Created invoice {$invoice_number} for reservation #{$reservation['id']}<br>";
        }
        
        $insert_invoice->close();
    }
    
    echo "<h3>✅ Invoices system setup complete!</h3>";
    echo "<p>Created {$invoices_created} sample invoices from existing reservations.</p>";
    echo "<p><a href='admin/modules/invoices/' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Go to Invoice Management</a></p>";

} catch (Exception $e) {
    echo "<h3 style='color: red;'>❌ Error: " . $e->getMessage() . "</h3>";
}

$conn->close();
?>
<?php
/**
 * Check In/Out Management
 * 
 * Dedicated interface for handling guest check-ins and check-outs
 * with detailed forms and validation
 */

// Define admin access constant
define('ADMIN_ACCESS', true);

// Load configuration and dependencies
require_once '../../config/constants.php';
require_once '../../config/database.php';
require_once '../../config/navigation.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

// Page configuration
$page_title = 'Check In/Out Management';
$page_subtitle = 'Process guest arrivals and departures';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$action = $_GET['action'] ?? 'dashboard';
$reservation_id = $_GET['reservation_id'] ?? 0;

// Check if enhanced check-in/out columns exist
function checkColumnExists($conn, $table, $column) {
    try {
        $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        return $result && $result->num_rows > 0;
    } catch (Exception $e) {
        return false;
    }
}

// Check for enhanced columns (use existing column names where available)
$has_actual_checkin = checkColumnExists($conn, 'reservations', 'actual_check_in') || checkColumnExists($conn, 'reservations', 'actual_checkin_time');
$has_actual_checkout = checkColumnExists($conn, 'reservations', 'actual_check_out') || checkColumnExists($conn, 'reservations', 'actual_checkout_time');
$has_special_requests = checkColumnExists($conn, 'reservations', 'special_requests');
$has_security_deposit = checkColumnExists($conn, 'reservations', 'security_deposit');
$has_enhanced_payment_types = checkColumnExists($conn, 'payments', 'payment_type');
$has_checkin_notes = checkColumnExists($conn, 'reservations', 'checkin_notes');
$has_checkout_notes = checkColumnExists($conn, 'reservations', 'checkout_notes');
$has_id_verification = checkColumnExists($conn, 'reservations', 'id_verification');
$has_room_condition = checkColumnExists($conn, 'reservations', 'room_condition');
$has_damages_cost = checkColumnExists($conn, 'reservations', 'damages_cost');

// Overall check - we have enhanced columns if we have at least special_requests and basic check-in/out tracking
$has_enhanced_columns = $has_special_requests && ($has_actual_checkin || $has_actual_checkout);

// Show migration notice if columns don't exist
if (!$has_enhanced_columns && $action === 'dashboard') {
    $errors[] = "Enhanced check-in/out features require database updates. Please run the migration script: <a href='../../../add_checkin_checkout_columns.php' target='_blank' style='color: var(--primary); text-decoration: underline;'>Run Migration</a>";
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        $errors[] = "Invalid security token. Please try again.";
    } else {
        try {
            $form_action = $_POST['action'] ?? '';
            $reservation_id = intval($_POST['reservation_id']);
            
            if ($form_action === 'checkin') {
                // Check-in process
                $notes = sanitize($_POST['notes'] ?? '');
                $actual_checkin_time = $_POST['actual_checkin_time'] ?? date('H:i');
                $id_verification = $_POST['id_verification'] ?? '';
                $deposit_amount = floatval($_POST['deposit_amount'] ?? 0);
                $special_requests = sanitize($_POST['special_requests'] ?? '');
                
                // Start transaction
                $conn->autocommit(false);
                
                // Update reservation status and check-in details
                // Build the update query dynamically based on available columns
                $update_fields = ["status = 'Checked-In'"];
                $bind_params = "";
                $bind_values = [];
                
                if ($has_actual_checkin) {
                    $update_fields[] = "actual_check_in = CONCAT(CURDATE(), ' ', ?)";
                    $bind_params .= "s";
                    $bind_values[] = $actual_checkin_time;
                }
                
                if ($has_checkin_notes) {
                    $update_fields[] = "checkin_notes = ?";
                    $bind_params .= "s";
                    $bind_values[] = $notes;
                }
                
                if ($has_id_verification) {
                    $update_fields[] = "id_verification = ?";
                    $bind_params .= "s";
                    $bind_values[] = $id_verification;
                }
                
                if ($has_security_deposit) {
                    $update_fields[] = "security_deposit = ?";
                    $bind_params .= "d";
                    $bind_values[] = $deposit_amount;
                }
                
                if ($has_special_requests && !empty($special_requests)) {
                    $update_fields[] = "special_requests = ?";
                    $bind_params .= "s";
                    $bind_values[] = $special_requests;
                }
                
                // Add reservation ID at the end
                $bind_params .= "i";
                $bind_values[] = $reservation_id;
                
                $checkin_stmt = $conn->prepare("
                    UPDATE reservations 
                    SET " . implode(", ", $update_fields) . "
                    WHERE id = ? AND status = 'Confirmed'
                ");
                
                if (!empty($bind_values)) {
                    $checkin_stmt->bind_param($bind_params, ...$bind_values);
                }
                
                if (!$checkin_stmt->execute()) {
                    throw new Exception("Failed to update reservation status.");
                }
                
                if ($checkin_stmt->affected_rows === 0) {
                    throw new Exception("Reservation not found or not eligible for check-in.");
                }
                
                // Update room status to occupied
                $room_stmt = $conn->prepare("UPDATE rooms SET status = 'Occupied' WHERE id = (SELECT room_id FROM reservations WHERE id = ?)");
                $room_stmt->bind_param("i", $reservation_id);
                $room_stmt->execute();
                $room_stmt->close();
                
                // Record security deposit payment if provided
                if ($deposit_amount > 0) {
                    if ($has_enhanced_payment_types) {
                        $deposit_stmt = $conn->prepare("
                            INSERT INTO payments (reservation_id, amount, payment_method, payment_type, status, notes, payment_date) 
                            VALUES (?, ?, 'Cash', 'Security Deposit', 'Completed', 'Security deposit on check-in', NOW())
                        ");
                    } else {
                        $deposit_stmt = $conn->prepare("
                            INSERT INTO payments (reservation_id, amount, payment_method, status, notes, payment_date) 
                            VALUES (?, ?, 'Cash', 'Completed', 'Security deposit on check-in', NOW())
                        ");
                    }
                    $deposit_stmt->bind_param("id", $reservation_id, $deposit_amount);
                    $deposit_stmt->execute();
                    $deposit_stmt->close();
                }
                
                $conn->commit();
                $checkin_stmt->close();
                
                $success = "Guest successfully checked in!";
                
            } elseif ($form_action === 'checkout') {
                // Check-out process
                $notes = sanitize($_POST['notes'] ?? '');
                $actual_checkout_time = $_POST['actual_checkout_time'] ?? date('H:i');
                $room_condition = $_POST['room_condition'] ?? 'Good';
                $damages_cost = floatval($_POST['damages_cost'] ?? 0);
                $minibar_charges = floatval($_POST['minibar_charges'] ?? 0);
                $laundry_charges = floatval($_POST['laundry_charges'] ?? 0);
                $refund_deposit = isset($_POST['refund_deposit']) ? 1 : 0;
                
                // Start transaction
                $conn->autocommit(false);
                
                // Calculate additional charges
                $additional_charges = $damages_cost + $minibar_charges + $laundry_charges;
                
                // Update reservation with additional charges if any
                if ($additional_charges > 0) {
                    $update_total = $conn->prepare("UPDATE reservations SET total_amount = total_amount + ? WHERE id = ?");
                    $update_total->bind_param("di", $additional_charges, $reservation_id);
                    $update_total->execute();
                    $update_total->close();
                }
                
                // Update reservation status and check-out details
                // Build the update query dynamically based on available columns
                $update_fields = ["status = 'Checked-Out'"];
                $bind_params = "";
                $bind_values = [];
                
                if ($has_actual_checkout) {
                    $update_fields[] = "actual_check_out = CONCAT(CURDATE(), ' ', ?)";
                    $bind_params .= "s";
                    $bind_values[] = $actual_checkout_time;
                }
                
                if ($has_checkout_notes) {
                    $update_fields[] = "checkout_notes = ?";
                    $bind_params .= "s";
                    $bind_values[] = $notes;
                }
                
                if ($has_room_condition) {
                    $update_fields[] = "room_condition = ?";
                    $bind_params .= "s";
                    $bind_values[] = $room_condition;
                }
                
                if ($has_damages_cost) {
                    $update_fields[] = "damages_cost = ?";
                    $bind_params .= "d";
                    $bind_values[] = $damages_cost;
                }
                
                if ($has_damages_cost) { // Using same check for additional charges
                    $update_fields[] = "additional_charges = ?";
                    $bind_params .= "d";
                    $bind_values[] = $additional_charges;
                }
                
                // Add reservation ID at the end
                $bind_params .= "i";
                $bind_values[] = $reservation_id;
                
                $checkout_stmt = $conn->prepare("
                    UPDATE reservations 
                    SET " . implode(", ", $update_fields) . "
                    WHERE id = ? AND status = 'Checked-In'
                ");
                
                if (!empty($bind_values)) {
                    $checkout_stmt->bind_param($bind_params, ...$bind_values);
                }
                
                if (!$checkout_stmt->execute()) {
                    throw new Exception("Failed to update reservation status.");
                }
                
                if ($checkout_stmt->affected_rows === 0) {
                    throw new Exception("Reservation not found or not eligible for check-out.");
                }
                
                // Update room status to available (needs cleaning)
                $room_stmt = $conn->prepare("UPDATE rooms SET status = 'Maintenance' WHERE id = (SELECT room_id FROM reservations WHERE id = ?)");
                $room_stmt->bind_param("i", $reservation_id);
                $room_stmt->execute();
                $room_stmt->close();
                
                // Record additional charges as payments if any
                if ($minibar_charges > 0) {
                    if ($has_enhanced_payment_types) {
                        $minibar_stmt = $conn->prepare("
                            INSERT INTO payments (reservation_id, amount, payment_method, payment_type, status, notes, payment_date) 
                            VALUES (?, ?, 'Cash', 'Minibar Charges', 'Completed', 'Minibar consumption charges', NOW())
                        ");
                    } else {
                        $minibar_stmt = $conn->prepare("
                            INSERT INTO payments (reservation_id, amount, payment_method, status, notes, payment_date) 
                            VALUES (?, ?, 'Cash', 'Completed', 'Minibar consumption charges', NOW())
                        ");
                    }
                    $minibar_stmt->bind_param("id", $reservation_id, $minibar_charges);
                    $minibar_stmt->execute();
                    $minibar_stmt->close();
                }
                
                if ($laundry_charges > 0) {
                    if ($has_enhanced_payment_types) {
                        $laundry_stmt = $conn->prepare("
                            INSERT INTO payments (reservation_id, amount, payment_method, payment_type, status, notes, payment_date) 
                            VALUES (?, ?, 'Cash', 'Laundry Charges', 'Completed', 'Laundry service charges', NOW())
                        ");
                    } else {
                        $laundry_stmt = $conn->prepare("
                            INSERT INTO payments (reservation_id, amount, payment_method, status, notes, payment_date) 
                            VALUES (?, ?, 'Cash', 'Completed', 'Laundry service charges', NOW())
                        ");
                    }
                    $laundry_stmt->bind_param("id", $reservation_id, $laundry_charges);
                    $laundry_stmt->execute();
                    $laundry_stmt->close();
                }
                
                if ($damages_cost > 0) {
                    if ($has_enhanced_payment_types) {
                        $damages_stmt = $conn->prepare("
                            INSERT INTO payments (reservation_id, amount, payment_method, payment_type, status, notes, payment_date) 
                            VALUES (?, ?, 'Cash', 'Damage Charges', 'Completed', 'Room damage charges', NOW())
                        ");
                    } else {
                        $damages_stmt = $conn->prepare("
                            INSERT INTO payments (reservation_id, amount, payment_method, status, notes, payment_date) 
                            VALUES (?, ?, 'Cash', 'Completed', 'Room damage charges', NOW())
                        ");
                    }
                    $damages_stmt->bind_param("id", $reservation_id, $damages_cost);
                    $damages_stmt->execute();
                    $damages_stmt->close();
                }
                
                // Handle security deposit refund (only if security deposit column exists)
                if ($refund_deposit && $has_security_deposit) {
                    if ($has_enhanced_payment_types) {
                        $deposit_refund_stmt = $conn->prepare("
                            INSERT INTO payments (reservation_id, amount, payment_method, payment_type, status, notes, payment_date) 
                            VALUES (?, -(SELECT security_deposit FROM reservations WHERE id = ?), 'Cash', 'Deposit Refund', 'Completed', 'Security deposit refund', NOW())
                        ");
                    } else {
                        $deposit_refund_stmt = $conn->prepare("
                            INSERT INTO payments (reservation_id, amount, payment_method, status, notes, payment_date) 
                            VALUES (?, -(SELECT security_deposit FROM reservations WHERE id = ?), 'Cash', 'Completed', 'Security deposit refund', NOW())
                        ");
                    }
                    $deposit_refund_stmt->bind_param("ii", $reservation_id, $reservation_id);
                    $deposit_refund_stmt->execute();
                    $deposit_refund_stmt->close();
                }
                
                $conn->commit();
                $checkout_stmt->close();
                
                $success = "Guest successfully checked out!";
            }
            
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = $e->getMessage();
        }
        
        $conn->autocommit(true);
    }
}

// Get today's arrivals and departures
$special_requests_column = $has_special_requests ? 'r.special_requests' : 'NULL as special_requests';

$today_arrivals = $conn->query("
    SELECT r.id, r.check_in_date, r.check_out_date, r.status, $special_requests_column,
           CONCAT(g.first_name, ' ', g.last_name) as guest_name,
           g.phone, g.email,
           rm.room_number,
           rt.type_name as room_type
    FROM reservations r
    LEFT JOIN guests g ON r.guest_id = g.id
    LEFT JOIN rooms rm ON r.room_id = rm.id
    LEFT JOIN room_types rt ON rm.room_type_id = rt.id
    WHERE DATE(r.check_in_date) = CURDATE() 
    AND r.status IN ('Confirmed', 'Checked-In')
    ORDER BY r.check_in_date ASC
")->fetch_all(MYSQLI_ASSOC);

// Build departures query based on available columns
$checkin_time_column = $has_actual_checkin ? 'r.actual_check_in as actual_checkin_time' : 'NULL as actual_checkin_time';
$security_deposit_column = $has_security_deposit ? 'r.security_deposit' : '0 as security_deposit';
$group_by_extra = $has_security_deposit ? ', r.security_deposit' : '';

$today_departures = $conn->query("
    SELECT r.id, r.check_in_date, r.check_out_date, r.status, $checkin_time_column,
           CONCAT(g.first_name, ' ', g.last_name) as guest_name,
           g.phone, g.email,
           rm.room_number,
           rt.type_name as room_type,
           r.total_amount,
           COALESCE(SUM(p.amount), 0) as paid_amount,
           $security_deposit_column
    FROM reservations r
    LEFT JOIN guests g ON r.guest_id = g.id
    LEFT JOIN rooms rm ON r.room_id = rm.id
    LEFT JOIN room_types rt ON rm.room_type_id = rt.id
    LEFT JOIN payments p ON r.id = p.reservation_id AND p.status != 'Refunded'
    WHERE DATE(r.check_out_date) = CURDATE() 
    AND r.status IN ('Checked-In')
    GROUP BY r.id, g.first_name, g.last_name, g.phone, g.email, rm.room_number, rt.type_name, r.total_amount$group_by_extra
    ORDER BY r.check_out_date ASC
")->fetch_all(MYSQLI_ASSOC);

// Get statistics
$stats = $conn->query("
    SELECT 
        SUM(CASE WHEN DATE(check_in_date) = CURDATE() AND status = 'Confirmed' THEN 1 ELSE 0 END) as pending_checkins,
        SUM(CASE WHEN DATE(check_in_date) = CURDATE() AND status = 'Checked-In' THEN 1 ELSE 0 END) as completed_checkins,
        SUM(CASE WHEN DATE(check_out_date) = CURDATE() AND status = 'Checked-In' THEN 1 ELSE 0 END) as pending_checkouts,
        SUM(CASE WHEN DATE(check_out_date) = CURDATE() AND status = 'Checked-Out' THEN 1 ELSE 0 END) as completed_checkouts
    FROM reservations
")->fetch_assoc();

// Set header actions based on current action
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <a href="./" class="btn btn-outline">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="../reservations/" class="btn btn-outline">
            <i class="fas fa-calendar-check"></i> All Reservations
        </a>
    </div>
';

// Generate CSRF token
$csrf_token = generateCSRFToken();

// Include header
include '../../includes/header.php';
?>

<!-- Page Content -->
<div style="padding: var(--space-8);">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error" style="margin-bottom: var(--space-6);">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
                <?php foreach ($errors as $error): ?>
                    <div><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success" style="margin-bottom: var(--space-6);">
            <i class="fas fa-check-circle"></i>
            <div><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
    <?php endif; ?>

    <?php if ($action === 'dashboard'): ?>
        <!-- Statistics Cards -->
        <div class="stats-grid" style="margin-bottom: var(--space-8);">
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo $stats['pending_checkins']; ?></div>
                        <div class="stat-label">Pending Check-ins</div>
                    </div>
                    <div class="stat-icon warning">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo $stats['completed_checkins']; ?></div>
                        <div class="stat-label">Completed Check-ins</div>
                    </div>
                    <div class="stat-icon success">
                        <i class="fas fa-sign-in-alt"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo $stats['pending_checkouts']; ?></div>
                        <div class="stat-label">Pending Check-outs</div>
                    </div>
                    <div class="stat-icon info">
                        <i class="fas fa-sign-out-alt"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?php echo $stats['completed_checkouts']; ?></div>
                        <div class="stat-label">Completed Check-outs</div>
                    </div>
                    <div class="stat-icon primary">
                        <i class="fas fa-check"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Arrivals -->
        <div class="card" style="margin-bottom: var(--space-6);">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-plane-arrival" style="color: var(--success); margin-right: var(--space-2);"></i>
                    Today's Arrivals (<?php echo date('M d, Y'); ?>)
                </h3>
                <p class="card-subtitle">Guests checking in today</p>
            </div>
            
            <div class="table-container">
                <?php if (empty($today_arrivals)): ?>
                    <div style="text-align: center; padding: var(--space-8); color: var(--gray-500);">
                        <i class="fas fa-plane-arrival" style="font-size: var(--font-size-2xl); margin-bottom: var(--space-4); opacity: 0.5;"></i>
                        <h3>No arrivals today</h3>
                        <p>No guests are scheduled to check in today.</p>
                    </div>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Guest Details</th>
                                <th>Room</th>
                                <th>Check-in Time</th>
                                <th>Status</th>
                                <th>Special Requests</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($today_arrivals as $arrival): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: var(--font-weight-semibold); color: var(--gray-900);">
                                            <?php echo htmlspecialchars($arrival['guest_name'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                            <?php echo htmlspecialchars($arrival['phone'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                            <?php echo htmlspecialchars($arrival['email'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-weight: var(--font-weight-medium);">
                                            Room <?php echo htmlspecialchars($arrival['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                            <?php echo htmlspecialchars($arrival['room_type'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div><?php echo formatDate($arrival['check_in_date'], 'H:i'); ?></div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                            <?php echo formatDate($arrival['check_in_date'], 'M d, Y'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($arrival['status'] === 'Confirmed'): ?>
                                            <span class="badge badge-warning">Pending Check-in</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">Checked In</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($arrival['special_requests'])): ?>
                                            <div style="font-size: var(--font-size-sm); color: var(--gray-700);">
                                                <?php echo htmlspecialchars($arrival['special_requests'], ENT_QUOTES, 'UTF-8'); ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: var(--gray-500);">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($arrival['status'] === 'Confirmed'): ?>
                                            <a href="?action=checkin&reservation_id=<?php echo $arrival['id']; ?>" 
                                               class="btn btn-sm btn-success">
                                                <i class="fas fa-sign-in-alt"></i> Check In
                                            </a>
                                        <?php else: ?>
                                            <span class="badge badge-outline">Already Checked In</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Today's Departures -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-plane-departure" style="color: var(--info); margin-right: var(--space-2);"></i>
                    Today's Departures (<?php echo date('M d, Y'); ?>)
                </h3>
                <p class="card-subtitle">Guests checking out today</p>
            </div>
            
            <div class="table-container">
                <?php if (empty($today_departures)): ?>
                    <div style="text-align: center; padding: var(--space-8); color: var(--gray-500);">
                        <i class="fas fa-plane-departure" style="font-size: var(--font-size-2xl); margin-bottom: var(--space-4); opacity: 0.5;"></i>
                        <h3>No departures today</h3>
                        <p>No guests are scheduled to check out today.</p>
                    </div>
                <?php else: ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Guest Details</th>
                                <th>Room</th>
                                <th>Check-out Time</th>
                                <th>Stay Duration</th>
                                <th>Bill Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($today_departures as $departure): ?>
                                <?php 
                                $remaining_balance = $departure['total_amount'] - $departure['paid_amount'];
                                $nights = (strtotime($departure['check_out_date']) - strtotime($departure['check_in_date'])) / (60 * 60 * 24);
                                ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: var(--font-weight-semibold); color: var(--gray-900);">
                                            <?php echo htmlspecialchars($departure['guest_name'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                            <?php echo htmlspecialchars($departure['phone'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                            <?php echo htmlspecialchars($departure['email'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-weight: var(--font-weight-medium);">
                                            Room <?php echo htmlspecialchars($departure['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                            <?php echo htmlspecialchars($departure['room_type'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div><?php echo formatDate($departure['check_out_date'], 'H:i'); ?></div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                            <?php echo formatDate($departure['check_out_date'], 'M d, Y'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div><?php echo $nights; ?> night(s)</div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                            <?php echo formatDate($departure['check_in_date'], 'M d') . ' - ' . formatDate($departure['check_out_date'], 'M d'); ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div style="font-weight: var(--font-weight-semibold);">
                                            ₱<?php echo number_format($departure['total_amount'], 2); ?>
                                        </div>
                                        <div style="font-size: var(--font-size-sm);">
                                            <span style="color: var(--success);">Paid: ₱<?php echo number_format($departure['paid_amount'], 2); ?></span>
                                        </div>
                                        <?php if ($remaining_balance > 0): ?>
                                            <div style="font-size: var(--font-size-sm); color: var(--danger);">
                                                Balance: ₱<?php echo number_format($remaining_balance, 2); ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="?action=checkout&reservation_id=<?php echo $departure['id']; ?>" 
                                           class="btn btn-sm btn-info">
                                            <i class="fas fa-sign-out-alt"></i> Check Out
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($action === 'checkin' && $reservation_id): ?>
        <!-- Check-in Form -->
        <?php
        // Get reservation details for check-in
        $special_requests_select = $has_special_requests ? 'r.special_requests' : 'NULL as special_requests';
        $checkin_reservation = $conn->prepare("
            SELECT r.id, r.guest_id, r.room_id, r.check_in_date, r.check_out_date, r.total_amount, r.status, r.created_at, r.updated_at,
                   $special_requests_select,
                   CONCAT(g.first_name, ' ', g.last_name) as guest_name,
                   g.email, g.phone, g.address, g.id_number, g.id_type,
                   rm.room_number,
                   rt.type_name as room_type,
                   rm.price_per_night
            FROM reservations r
            LEFT JOIN guests g ON r.guest_id = g.id
            LEFT JOIN rooms rm ON r.room_id = rm.id
            LEFT JOIN room_types rt ON rm.room_type_id = rt.id
            WHERE r.id = ? AND r.status = 'Confirmed'
        ");
        $checkin_reservation->bind_param("i", $reservation_id);
        $checkin_reservation->execute();
        $reservation = $checkin_reservation->get_result()->fetch_assoc();
        $checkin_reservation->close();
        
        if (!$reservation):
        ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <div>Reservation not found or not eligible for check-in.</div>
            </div>
            <a href="./" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        <?php else: ?>
            <div class="card" style="max-width: 800px; margin: 0 auto;">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-sign-in-alt" style="color: var(--success); margin-right: var(--space-2);"></i>
                        Guest Check-in
                    </h3>
                    <p class="card-subtitle">Process guest arrival and room assignment</p>
                </div>
                
                <form method="POST" class="card-body">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action" value="checkin">
                    <input type="hidden" name="reservation_id" value="<?php echo $reservation_id; ?>">
                    
                    <!-- Guest Information -->
                    <div style="background: var(--gray-50); padding: var(--space-4); border-radius: var(--radius-md); margin-bottom: var(--space-6);">
                        <h4 style="margin: 0 0 var(--space-3) 0; color: var(--gray-800);">Guest Information</h4>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--space-4);">
                            <div>
                                <strong>Name:</strong> <?php echo htmlspecialchars($reservation['guest_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <div>
                                <strong>Email:</strong> <?php echo htmlspecialchars($reservation['email'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <div>
                                <strong>Phone:</strong> <?php echo htmlspecialchars($reservation['phone'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <div>
                                <strong>Room:</strong> Room <?php echo htmlspecialchars($reservation['room_number'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($reservation['room_type'], ENT_QUOTES, 'UTF-8'); ?>)
                            </div>
                            <div>
                                <strong>Stay Period:</strong> 
                                <?php echo formatDate($reservation['check_in_date'], 'M d') . ' - ' . formatDate($reservation['check_out_date'], 'M d, Y'); ?>
                            </div>
                            <div>
                                <strong>Total Amount:</strong> ₱<?php echo number_format($reservation['total_amount'], 2); ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Check-in Details -->
                    <div class="form-row">
                        <div class="form-group">
                            <label for="actual_checkin_time" class="form-label">Actual Check-in Time</label>
                            <input type="time" id="actual_checkin_time" name="actual_checkin_time" 
                                   class="form-input" value="<?php echo date('H:i'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="id_verification" class="form-label">ID Verification</label>
                            <select id="id_verification" name="id_verification" class="form-select" required>
                                <option value="">Select ID verification status...</option>
                                <option value="Verified">Verified</option>
                                <option value="Pending">Pending</option>
                                <option value="Not Required">Not Required</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="deposit_amount" class="form-label">Security Deposit Amount (₱)</label>
                        <input type="number" id="deposit_amount" name="deposit_amount" 
                               class="form-input" min="0" step="0.01" placeholder="0.00">
                        <div class="form-help">Optional security deposit collected on check-in</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="special_requests" class="form-label">Special Requests</label>
                        <textarea id="special_requests" name="special_requests" class="form-textarea" rows="3"
                                  placeholder="Any special requests or preferences..."><?php echo htmlspecialchars($reservation['special_requests'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes" class="form-label">Check-in Notes</label>
                        <textarea id="notes" name="notes" class="form-textarea" rows="3"
                                  placeholder="Any notes about the check-in process..."></textarea>
                    </div>
                    
                    <div class="form-group" style="margin-top: var(--space-6);">
                        <div style="display: flex; gap: var(--space-3); justify-content: flex-end;">
                            <a href="./" class="btn btn-outline">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-sign-in-alt"></i> Complete Check-in
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        <?php endif; ?>

    <?php elseif ($action === 'checkout' && $reservation_id): ?>
        <!-- Check-out Form -->
        <?php
        // Get reservation details for check-out
        $security_deposit_select = $has_security_deposit ? 'r.security_deposit' : '0 as security_deposit';
        $checkout_reservation = $conn->prepare("
            SELECT r.id, r.guest_id, r.room_id, r.check_in_date, r.check_out_date, r.total_amount, r.status, r.created_at, r.updated_at,
                   $security_deposit_select,
                   CONCAT(g.first_name, ' ', g.last_name) as guest_name,
                   g.email, g.phone,
                   rm.room_number,
                   rt.type_name as room_type,
                   rm.price_per_night,
                   COALESCE(SUM(p.amount), 0) as paid_amount
            FROM reservations r
            LEFT JOIN guests g ON r.guest_id = g.id
            LEFT JOIN rooms rm ON r.room_id = rm.id
            LEFT JOIN room_types rt ON rm.room_type_id = rt.id
            LEFT JOIN payments p ON r.id = p.reservation_id AND p.status != 'Refunded'
            WHERE r.id = ? AND r.status = 'Checked-In'
            GROUP BY r.id, g.first_name, g.last_name, g.email, g.phone, rm.room_number, rt.type_name, rm.price_per_night, $security_deposit_select
        ");
        $checkout_reservation->bind_param("i", $reservation_id);
        $checkout_reservation->execute();
        $reservation = $checkout_reservation->get_result()->fetch_assoc();
        $checkout_reservation->close();
        
        if (!$reservation):
        ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <div>Reservation not found or not eligible for check-out.</div>
            </div>
            <a href="./" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        <?php else: 
            $remaining_balance = $reservation['total_amount'] - $reservation['paid_amount'];
        ?>
            <div class="card" style="max-width: 800px; margin: 0 auto;">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-sign-out-alt" style="color: var(--info); margin-right: var(--space-2);"></i>
                        Guest Check-out
                    </h3>
                    <p class="card-subtitle">Process guest departure and final billing</p>
                </div>
                
                <form method="POST" class="card-body">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action" value="checkout">
                    <input type="hidden" name="reservation_id" value="<?php echo $reservation_id; ?>">
                    
                    <!-- Guest Information -->
                    <div style="background: var(--gray-50); padding: var(--space-4); border-radius: var(--radius-md); margin-bottom: var(--space-6);">
                        <h4 style="margin: 0 0 var(--space-3) 0; color: var(--gray-800);">Guest Information</h4>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--space-4);">
                            <div>
                                <strong>Name:</strong> <?php echo htmlspecialchars($reservation['guest_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                            <div>
                                <strong>Room:</strong> Room <?php echo htmlspecialchars($reservation['room_number'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($reservation['room_type'], ENT_QUOTES, 'UTF-8'); ?>)
                            </div>
                            <div>
                                <strong>Total Bill:</strong> ₱<?php echo number_format($reservation['total_amount'], 2); ?>
                            </div>
                            <div>
                                <strong>Paid Amount:</strong> ₱<?php echo number_format($reservation['paid_amount'], 2); ?>
                            </div>
                            <div>
                                <strong>Balance:</strong> 
                                <span style="color: <?php echo $remaining_balance > 0 ? 'var(--danger)' : 'var(--success)'; ?>">
                                    ₱<?php echo number_format($remaining_balance, 2); ?>
                                </span>
                            </div>
                            <div>
                                <strong>Security Deposit:</strong> ₱<?php echo number_format($reservation['security_deposit'] ?? 0, 2); ?>
                            </div>
                        </div>
                        <?php if ($remaining_balance > 0): ?>
                            <div class="alert alert-warning" style="margin-top: var(--space-4); margin-bottom: 0;">
                                <i class="fas fa-exclamation-triangle"></i>
                                <div>Outstanding balance must be settled before check-out.</div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Check-out Details -->
                    <div class="form-row">
                        <div class="form-group">
                            <label for="actual_checkout_time" class="form-label">Actual Check-out Time</label>
                            <input type="time" id="actual_checkout_time" name="actual_checkout_time" 
                                   class="form-input" value="<?php echo date('H:i'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="room_condition" class="form-label">Room Condition</label>
                            <select id="room_condition" name="room_condition" class="form-select" required>
                                <option value="Good">Good</option>
                                <option value="Minor Issues">Minor Issues</option>
                                <option value="Damages">Damages</option>
                                <option value="Major Damages">Major Damages</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Additional Charges -->
                    <h4 style="margin: var(--space-6) 0 var(--space-4) 0; color: var(--gray-800);">Additional Charges</h4>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="minibar_charges" class="form-label">Minibar Charges (₱)</label>
                            <input type="number" id="minibar_charges" name="minibar_charges" 
                                   class="form-input" min="0" step="0.01" placeholder="0.00">
                        </div>
                        
                        <div class="form-group">
                            <label for="laundry_charges" class="form-label">Laundry Charges (₱)</label>
                            <input type="number" id="laundry_charges" name="laundry_charges" 
                                   class="form-input" min="0" step="0.01" placeholder="0.00">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="damages_cost" class="form-label">Damage Charges (₱)</label>
                        <input type="number" id="damages_cost" name="damages_cost" 
                               class="form-input" min="0" step="0.01" placeholder="0.00">
                        <div class="form-help">Any charges for room damages or missing items</div>
                    </div>
                    
                    <!-- Security Deposit -->
                    <?php if ($reservation['security_deposit'] > 0): ?>
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" name="refund_deposit" checked>
                                <span class="checkmark"></span>
                                Refund Security Deposit (₱<?php echo number_format($reservation['security_deposit'], 2); ?>)
                            </label>
                        </div>
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="notes" class="form-label">Check-out Notes</label>
                        <textarea id="notes" name="notes" class="form-textarea" rows="3"
                                  placeholder="Any notes about the check-out process..."></textarea>
                    </div>
                    
                    <div class="form-group" style="margin-top: var(--space-6);">
                        <div style="display: flex; gap: var(--space-3); justify-content: flex-end;">
                            <a href="./" class="btn btn-outline">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-info">
                                <i class="fas fa-sign-out-alt"></i> Complete Check-out
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Styles -->
<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: var(--space-6);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-4);
}

.alert {
    padding: var(--space-4);
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
    gap: var(--space-3);
}

.alert-error {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #dc2626;
}

.alert-success {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    color: #16a34a;
}

.alert-warning {
    background: #fffbeb;
    border: 1px solid #fed7aa;
    color: #d97706;
}

.checkbox-label {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    cursor: pointer;
    user-select: none;
}

.checkbox-label input[type="checkbox"] {
    margin: 0;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- JavaScript for form enhancements -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-calculate total additional charges
    const chargeInputs = document.querySelectorAll('#minibar_charges, #laundry_charges, #damages_cost');
    chargeInputs.forEach(input => {
        input.addEventListener('input', calculateTotalCharges);
    });
    
    function calculateTotalCharges() {
        const minibar = parseFloat(document.getElementById('minibar_charges')?.value || 0);
        const laundry = parseFloat(document.getElementById('laundry_charges')?.value || 0);
        const damages = parseFloat(document.getElementById('damages_cost')?.value || 0);
        
        const total = minibar + laundry + damages;
        
        // You can display this total somewhere if needed
        console.log('Total additional charges:', total);
    }
    
    // Room condition change handler
    const roomCondition = document.getElementById('room_condition');
    if (roomCondition) {
        roomCondition.addEventListener('change', function() {
            const damagesField = document.getElementById('damages_cost');
            if (this.value.includes('Damages') && damagesField) {
                damagesField.focus();
                if (this.value === 'Minor Issues') {
                    damagesField.placeholder = 'e.g., 500.00 for minor repairs';
                } else if (this.value === 'Damages') {
                    damagesField.placeholder = 'e.g., 1000.00 for damages';
                } else if (this.value === 'Major Damages') {
                    damagesField.placeholder = 'e.g., 2500.00 for major damages';
                }
            }
        });
    }
});
</script>

<?php include '../../includes/footer.php'; ?>
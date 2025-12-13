<?php
/**
 * Refunds Management Page
 * 
 * Comprehensive refund management with approval workflow and financial tracking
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
$page_title = 'Refunds Management';
$page_subtitle = 'Process and track refunds with approval workflow';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$refunds = [];
$total_refunds = 0;
$search = '';
$filter_status = '';
$filter_type = '';
$filter_reason = '';
$date_from = '';
$date_to = '';

// Check if refunds table exists
$check_table = $conn->query("SHOW TABLES LIKE 'refunds'");
if ($check_table->num_rows == 0) {
    $errors[] = "Refunds table not found. Please run the refund setup migration first.";
}

// Handle search and filters
if (isset($_GET['search'])) {
    $search = sanitize($_GET['search']);
}

if (isset($_GET['filter_status'])) {
    $filter_status = sanitize($_GET['filter_status']);
}

if (isset($_GET['filter_type'])) {
    $filter_type = sanitize($_GET['filter_type']);
}

if (isset($_GET['filter_reason'])) {
    $filter_reason = sanitize($_GET['filter_reason']);
}

if (isset($_GET['date_from'])) {
    $date_from = sanitize($_GET['date_from']);
}

if (isset($_GET['date_to'])) {
    $date_to = sanitize($_GET['date_to']);
}

// Handle refund actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (verifyCSRFToken($csrf_token)) {
        switch ($_POST['action']) {
            case 'approve_refund':
                $refund_id = intval($_POST['refund_id']);
                $admin_notes = sanitize($_POST['admin_notes'] ?? '');
                
                $update_stmt = $conn->prepare("
                    UPDATE refunds 
                    SET status = 'Approved', approved_date = NOW(), approved_by = ?, admin_notes = ?
                    WHERE id = ? AND status = 'Pending'
                ");
                $approved_by = "Admin"; // In real app, use logged-in user
                $update_stmt->bind_param("ssi", $approved_by, $admin_notes, $refund_id);
                
                if ($update_stmt->execute()) {
                    setFlashMessage("Refund approved successfully.", 'success');
                } else {
                    setFlashMessage("Failed to approve refund.", 'error');
                }
                $update_stmt->close();
                break;
                
            case 'reject_refund':
                $refund_id = intval($_POST['refund_id']);
                $admin_notes = sanitize($_POST['admin_notes'] ?? '');
                
                $update_stmt = $conn->prepare("
                    UPDATE refunds 
                    SET status = 'Rejected', admin_notes = ?
                    WHERE id = ? AND status = 'Pending'
                ");
                $update_stmt->bind_param("si", $admin_notes, $refund_id);
                
                if ($update_stmt->execute()) {
                    setFlashMessage("Refund rejected.", 'warning');
                } else {
                    setFlashMessage("Failed to reject refund.", 'error');
                }
                $update_stmt->close();
                break;
                
            case 'process_refund':
                $refund_id = intval($_POST['refund_id']);
                $transaction_ref = sanitize($_POST['transaction_reference'] ?? '');
                
                $update_stmt = $conn->prepare("
                    UPDATE refunds 
                    SET status = 'Processing', processed_date = NOW(), processed_by = ?, transaction_reference = ?
                    WHERE id = ? AND status = 'Approved'
                ");
                $processed_by = "Admin"; // In real app, use logged-in user
                $update_stmt->bind_param("ssi", $processed_by, $transaction_ref, $refund_id);
                
                if ($update_stmt->execute()) {
                    setFlashMessage("Refund marked as processing.", 'info');
                } else {
                    setFlashMessage("Failed to process refund.", 'error');
                }
                $update_stmt->close();
                break;
                
            case 'complete_refund':
                $refund_id = intval($_POST['refund_id']);
                
                $update_stmt = $conn->prepare("
                    UPDATE refunds 
                    SET status = 'Completed', completed_date = NOW()
                    WHERE id = ? AND status = 'Processing'
                ");
                $update_stmt->bind_param("i", $refund_id);
                
                if ($update_stmt->execute()) {
                    // Update related payment status
                    $conn->query("
                        UPDATE payments p
                        INNER JOIN refunds r ON p.id = r.payment_id
                        SET p.status = 'Refunded'
                        WHERE r.id = {$refund_id} AND r.refund_type = 'Full Refund'
                    ");
                    
                    setFlashMessage("Refund completed successfully.", 'success');
                } else {
                    setFlashMessage("Failed to complete refund.", 'error');
                }
                $update_stmt->close();
                break;
                
            case 'create_refund':
                $payment_id = intval($_POST['payment_id']);
                $refund_amount = floatval($_POST['refund_amount']);
                $refund_reason = sanitize($_POST['refund_reason']);
                $reason_details = sanitize($_POST['reason_details']);
                $refund_method = sanitize($_POST['refund_method']);
                
                // Get payment details
                $payment_query = "
                    SELECT p.*, r.guest_id, r.id as reservation_id
                    FROM payments p
                    JOIN reservations r ON p.reservation_id = r.id
                    WHERE p.id = ?
                ";
                $payment_stmt = $conn->prepare($payment_query);
                $payment_stmt->bind_param("i", $payment_id);
                $payment_stmt->execute();
                $payment = $payment_stmt->get_result()->fetch_assoc();
                $payment_stmt->close();
                
                if ($payment) {
                    $refund_number = 'REF-' . date('Y') . '-' . str_pad($payment_id, 6, '0', STR_PAD_LEFT) . '-' . rand(100, 999);
                    $processing_fee = round($refund_amount * 0.03, 2); // 3% processing fee
                    $net_refund = $refund_amount - $processing_fee;
                    $refund_type = ($refund_amount >= $payment['amount']) ? 'Full Refund' : 'Partial Refund';
                    
                    $insert_stmt = $conn->prepare("
                        INSERT INTO refunds 
                        (refund_number, reservation_id, guest_id, payment_id, refund_type, 
                         original_amount, refund_amount, refund_reason, reason_details, refund_method,
                         processing_fee, net_refund_amount, requested_by) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    
                    $requested_by = "Admin"; // In real app, use logged-in user
                    $insert_stmt->bind_param(
                        "siiisdssssds",
                        $refund_number, $payment['reservation_id'], $payment['guest_id'], $payment_id, $refund_type,
                        $payment['amount'], $refund_amount, $refund_reason, $reason_details, $refund_method,
                        $processing_fee, $net_refund, $requested_by
                    );
                    
                    if ($insert_stmt->execute()) {
                        setFlashMessage("Refund request created successfully: {$refund_number}", 'success');
                    } else {
                        setFlashMessage("Failed to create refund request.", 'error');
                    }
                    $insert_stmt->close();
                }
                break;
        }
    } else {
        setFlashMessage("Invalid security token.", 'error');
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Only proceed if table exists
if (empty($errors)) {
    // Build query with search and filters
    $where_conditions = [];
    $params = [];
    $param_types = '';

    if (!empty($search)) {
        $where_conditions[] = "(r.refund_number LIKE ? OR g.first_name LIKE ? OR g.last_name LIKE ? OR g.email LIKE ?)";
        $search_term = "%{$search}%";
        $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
        $param_types .= 'ssss';
    }

    if (!empty($filter_status)) {
        $where_conditions[] = "r.status = ?";
        $params[] = $filter_status;
        $param_types .= 's';
    }

    if (!empty($filter_type)) {
        $where_conditions[] = "r.refund_type = ?";
        $params[] = $filter_type;
        $param_types .= 's';
    }

    if (!empty($filter_reason)) {
        $where_conditions[] = "r.refund_reason = ?";
        $params[] = $filter_reason;
        $param_types .= 's';
    }

    if (!empty($date_from)) {
        $where_conditions[] = "DATE(r.request_date) >= ?";
        $params[] = $date_from;
        $param_types .= 's';
    }

    if (!empty($date_to)) {
        $where_conditions[] = "DATE(r.request_date) <= ?";
        $params[] = $date_to;
        $param_types .= 's';
    }

    // Get pagination parameters
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $limit = RECORDS_PER_PAGE;
    $offset = ($page - 1) * $limit;

    // Build WHERE clause
    $where_clause = '';
    if (!empty($where_conditions)) {
        $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
    }

    // Get total count for pagination
    $count_query = "
        SELECT COUNT(*) as total 
        FROM refunds r
        INNER JOIN guests g ON r.guest_id = g.id
        {$where_clause}
    ";

    if (!empty($params)) {
        $count_stmt = $conn->prepare($count_query);
        if (!empty($param_types)) {
            $count_stmt->bind_param($param_types, ...$params);
        }
        $count_stmt->execute();
        $count_result = $count_stmt->get_result();
        $total_refunds = $count_result->fetch_assoc()['total'];
        $count_stmt->close();
    } else {
        $count_result = $conn->query($count_query);
        $total_refunds = $count_result->fetch_assoc()['total'];
    }

    // Get refunds with pagination
    $refunds_query = "
        SELECT r.*, 
               CONCAT(g.first_name, ' ', g.last_name) as guest_name,
               g.email as guest_email,
               res.check_in_date,
               res.check_out_date,
               p.amount as payment_amount,
               p.payment_method as original_payment_method,
               rm.room_number
        FROM refunds r
        INNER JOIN guests g ON r.guest_id = g.id
        LEFT JOIN reservations res ON r.reservation_id = res.id
        LEFT JOIN payments p ON r.payment_id = p.id
        LEFT JOIN rooms rm ON res.room_id = rm.id
        {$where_clause}
        ORDER BY 
            CASE r.status 
                WHEN 'Pending' THEN 1
                WHEN 'Approved' THEN 2
                WHEN 'Processing' THEN 3
                WHEN 'Completed' THEN 4
                WHEN 'Rejected' THEN 5
                WHEN 'Cancelled' THEN 6
                ELSE 7
            END,
            r.request_date DESC
        LIMIT {$limit} OFFSET {$offset}
    ";

    if (!empty($params)) {
        $refunds_stmt = $conn->prepare($refunds_query);
        if (!empty($param_types)) {
            $refunds_stmt->bind_param($param_types, ...$params);
        }
        $refunds_stmt->execute();
        $refunds_result = $refunds_stmt->get_result();
        $refunds = $refunds_result->fetch_all(MYSQLI_ASSOC);
        $refunds_stmt->close();
    } else {
        $refunds_result = $conn->query($refunds_query);
        $refunds = $refunds_result->fetch_all(MYSQLI_ASSOC);
    }

    // Get statistics
    $stats = [];
    $stats['total_refunds'] = $conn->query("SELECT COUNT(*) as count FROM refunds")->fetch_assoc()['count'];
    $stats['pending_refunds'] = $conn->query("SELECT COUNT(*) as count FROM refunds WHERE status = 'Pending'")->fetch_assoc()['count'];
    $stats['total_refunded'] = $conn->query("SELECT COALESCE(SUM(refund_amount), 0) as total FROM refunds WHERE status = 'Completed'")->fetch_assoc()['total'];
    $stats['processing_fees'] = $conn->query("SELECT COALESCE(SUM(processing_fee), 0) as total FROM refunds WHERE status = 'Completed'")->fetch_assoc()['total'];

    // Get payments that can be refunded (for quick refund creation)
    $refundable_payments = $conn->query("
        SELECT p.id, p.amount, p.payment_date, p.payment_method,
               CONCAT(g.first_name, ' ', g.last_name) as guest_name,
               rm.room_number, res.id as reservation_id
        FROM payments p
        JOIN reservations res ON p.reservation_id = res.id
        JOIN guests g ON res.guest_id = g.id
        LEFT JOIN rooms rm ON res.room_id = rm.id
        WHERE p.status = 'Paid'
        AND NOT EXISTS (
            SELECT 1 FROM refunds WHERE payment_id = p.id AND refund_type = 'Full Refund'
        )
        ORDER BY p.payment_date DESC
        LIMIT 10
    ")->fetch_all(MYSQLI_ASSOC);
}

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <button class="btn btn-outline" onclick="showRefundCreator()">
            <i class="fas fa-plus"></i> Create Refund
        </button>
        <button class="btn btn-primary" onclick="window.location.href=\'add.php\'">
            <i class="fas fa-undo"></i> New Refund Request
        </button>
    </div>
';

// Include header
include '../../includes/header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <h4><i class="fas fa-exclamation-triangle"></i> Setup Required</h4>
        <p>The refunds system needs to be set up before you can manage refunds.</p>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
            <?php endforeach; ?>
        </ul>
        <p><a href="../../../add_refunds_table.php" class="btn btn-primary">
            <i class="fas fa-database"></i> Run Refunds Setup
        </a></p>
    </div>
<?php else: ?>

<!-- Page Content -->
<div style="padding: var(--space-8);">
    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($stats['total_refunds']); ?></div>
                    <div class="stat-label">Total Refunds</div>
                </div>
                <div class="stat-icon primary">
                    <i class="fas fa-undo"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($stats['pending_refunds']); ?></div>
                    <div class="stat-label">Pending Approval</div>
                </div>
                <div class="stat-icon warning">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value">$<?php echo number_format($stats['total_refunded'], 2); ?></div>
                    <div class="stat-label">Total Refunded</div>
                </div>
                <div class="stat-icon success">
                    <i class="fas fa-dollar-sign"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value">$<?php echo number_format($stats['processing_fees'], 2); ?></div>
                    <div class="stat-label">Processing Fees</div>
                </div>
                <div class="stat-icon info">
                    <i class="fas fa-percentage"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Refund Creation -->
    <?php if (!empty($refundable_payments)): ?>
    <div class="card" style="margin-bottom: var(--space-6);">
        <div class="card-header">
            <h3 class="card-title">Quick Refund Creation</h3>
            <p style="margin: 0; color: var(--gray-600);">Recent payments eligible for refunds</p>
        </div>
        <div style="overflow-x: auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Payment</th>
                        <th>Guest</th>
                        <th>Room</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($refundable_payments as $payment): ?>
                        <tr>
                            <td><strong>#<?php echo $payment['id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($payment['guest_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>Room #<?php echo htmlspecialchars($payment['room_number'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><strong>$<?php echo number_format($payment['amount'], 2); ?></strong></td>
                            <td><?php echo formatDate($payment['payment_date'], 'M d, Y'); ?></td>
                            <td>
                                <button onclick="showRefundForm(<?php echo $payment['id']; ?>, <?php echo $payment['amount']; ?>, '<?php echo htmlspecialchars($payment['guest_name'], ENT_QUOTES, 'UTF-8'); ?>')" 
                                        class="btn btn-sm btn-primary">
                                    <i class="fas fa-undo"></i> Create Refund
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Search and Filters -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Search & Filter Refunds</h3>
        </div>
        <form method="GET" action="">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--space-4);">
                <div class="form-group">
                    <label for="search" class="form-label">Search</label>
                    <input type="text" id="search" name="search" class="form-input" 
                           value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" 
                           placeholder="Search by refund #, guest name...">
                </div>
                
                <div class="form-group">
                    <label for="filter_status" class="form-label">Status</label>
                    <select id="filter_status" name="filter_status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="Pending" <?php echo $filter_status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Approved" <?php echo $filter_status === 'Approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="Processing" <?php echo $filter_status === 'Processing' ? 'selected' : ''; ?>>Processing</option>
                        <option value="Completed" <?php echo $filter_status === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="Rejected" <?php echo $filter_status === 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                        <option value="Cancelled" <?php echo $filter_status === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="filter_type" class="form-label">Refund Type</label>
                    <select id="filter_type" name="filter_type" class="form-select">
                        <option value="">All Types</option>
                        <option value="Full Refund" <?php echo $filter_type === 'Full Refund' ? 'selected' : ''; ?>>Full Refund</option>
                        <option value="Partial Refund" <?php echo $filter_type === 'Partial Refund' ? 'selected' : ''; ?>>Partial Refund</option>
                        <option value="Service Refund" <?php echo $filter_type === 'Service Refund' ? 'selected' : ''; ?>>Service Refund</option>
                        <option value="Cancellation Refund" <?php echo $filter_type === 'Cancellation Refund' ? 'selected' : ''; ?>>Cancellation Refund</option>
                        <option value="Damage Deposit Refund" <?php echo $filter_type === 'Damage Deposit Refund' ? 'selected' : ''; ?>>Damage Deposit Refund</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="filter_reason" class="form-label">Reason</label>
                    <select id="filter_reason" name="filter_reason" class="form-select">
                        <option value="">All Reasons</option>
                        <option value="Guest Request" <?php echo $filter_reason === 'Guest Request' ? 'selected' : ''; ?>>Guest Request</option>
                        <option value="Cancellation" <?php echo $filter_reason === 'Cancellation' ? 'selected' : ''; ?>>Cancellation</option>
                        <option value="Service Issue" <?php echo $filter_reason === 'Service Issue' ? 'selected' : ''; ?>>Service Issue</option>
                        <option value="Overbooking" <?php echo $filter_reason === 'Overbooking' ? 'selected' : ''; ?>>Overbooking</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="date_from" class="form-label">From Date</label>
                    <input type="date" id="date_from" name="date_from" class="form-input" 
                           value="<?php echo htmlspecialchars($date_from, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="date_to" class="form-label">To Date</label>
                    <input type="date" id="date_to" name="date_to" class="form-input" 
                           value="<?php echo htmlspecialchars($date_to, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                
                <div class="form-group" style="display: flex; align-items: end; gap: var(--space-2);">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <?php if (!empty($search) || !empty($filter_status) || !empty($filter_type) || !empty($filter_reason) || !empty($date_from) || !empty($date_to)): ?>
                        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-outline">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Refunds Table -->
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>Refund #</th>
                    <th>Guest</th>
                    <th>Type & Reason</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Status</th>
                    <th>Dates</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($refunds)): ?>
                    <?php foreach ($refunds as $refund): ?>
                        <tr>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-semibold);">
                                        <?php echo htmlspecialchars($refund['refund_number'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                        Payment #<?php echo $refund['payment_id']; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-semibold);">
                                        <?php echo htmlspecialchars($refund['guest_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                        <?php echo htmlspecialchars($refund['guest_email'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <?php if ($refund['room_number']): ?>
                                        <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                            Room #<?php echo htmlspecialchars($refund['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div style="font-size: var(--font-size-sm); font-weight: var(--font-weight-medium);">
                                        <?php echo htmlspecialchars($refund['refund_type'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-xs); color: var(--gray-600);">
                                        <?php echo htmlspecialchars($refund['refund_reason'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <?php if ($refund['reason_details']): ?>
                                        <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                            <?php echo htmlspecialchars(substr($refund['reason_details'], 0, 50), ENT_QUOTES, 'UTF-8'); ?>
                                            <?php if (strlen($refund['reason_details']) > 50) echo '...'; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-semibold);">
                                        $<?php echo number_format($refund['refund_amount'], 2); ?>
                                    </div>
                                    <?php if ($refund['processing_fee'] > 0): ?>
                                        <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                            Fee: $<?php echo number_format($refund['processing_fee'], 2); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div style="font-size: var(--font-size-xs); color: var(--success);">
                                        Net: $<?php echo number_format($refund['net_refund_amount'], 2); ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: var(--font-size-sm);">
                                    <?php echo htmlspecialchars($refund['refund_method'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                                <?php if ($refund['transaction_reference']): ?>
                                    <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                        Ref: <?php echo htmlspecialchars($refund['transaction_reference'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $status_class = '';
                                switch ($refund['status']) {
                                    case 'Completed':
                                        $status_class = 'badge-success';
                                        break;
                                    case 'Processing':
                                        $status_class = 'badge-info';
                                        break;
                                    case 'Approved':
                                        $status_class = 'badge-primary';
                                        break;
                                    case 'Pending':
                                        $status_class = 'badge-warning';
                                        break;
                                    case 'Rejected':
                                        $status_class = 'badge-danger';
                                        break;
                                    case 'Cancelled':
                                        $status_class = 'badge-secondary';
                                        break;
                                }
                                ?>
                                <span class="badge <?php echo $status_class; ?>">
                                    <?php echo $refund['status']; ?>
                                </span>
                            </td>
                            <td>
                                <div>
                                    <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                        Requested: <?php echo formatDate($refund['request_date'], 'M d, Y'); ?>
                                    </div>
                                    <?php if ($refund['completed_date']): ?>
                                        <div style="font-size: var(--font-size-xs); color: var(--success);">
                                            Completed: <?php echo formatDate($refund['completed_date'], 'M d'); ?>
                                        </div>
                                    <?php elseif ($refund['processed_date']): ?>
                                        <div style="font-size: var(--font-size-xs); color: var(--info);">
                                            Processing: <?php echo formatDate($refund['processed_date'], 'M d'); ?>
                                        </div>
                                    <?php elseif ($refund['approved_date']): ?>
                                        <div style="font-size: var(--font-size-xs); color: var(--primary);">
                                            Approved: <?php echo formatDate($refund['approved_date'], 'M d'); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; gap: var(--space-2); flex-wrap: wrap;">
                                    <a href="view.php?id=<?php echo $refund['id']; ?>" class="btn btn-sm btn-outline" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    
                                    <?php if ($refund['status'] == 'Pending'): ?>
                                        <button onclick="approveRefund(<?php echo $refund['id']; ?>, '<?php echo htmlspecialchars($refund['refund_number'], ENT_QUOTES, 'UTF-8'); ?>')" 
                                                class="btn btn-sm btn-success" title="Approve">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button onclick="rejectRefund(<?php echo $refund['id']; ?>, '<?php echo htmlspecialchars($refund['refund_number'], ENT_QUOTES, 'UTF-8'); ?>')" 
                                                class="btn btn-sm btn-danger" title="Reject">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($refund['status'] == 'Approved'): ?>
                                        <button onclick="processRefund(<?php echo $refund['id']; ?>, '<?php echo htmlspecialchars($refund['refund_number'], ENT_QUOTES, 'UTF-8'); ?>')" 
                                                class="btn btn-sm btn-primary" title="Process">
                                            <i class="fas fa-cogs"></i>
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($refund['status'] == 'Processing'): ?>
                                        <button onclick="completeRefund(<?php echo $refund['id']; ?>, '<?php echo htmlspecialchars($refund['refund_number'], ENT_QUOTES, 'UTF-8'); ?>')" 
                                                class="btn btn-sm btn-info" title="Complete">
                                            <i class="fas fa-flag-checkered"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: var(--space-16); color: var(--gray-500);">
                            <i class="fas fa-undo" style="font-size: var(--font-size-3xl); margin-bottom: var(--space-4); opacity: 0.5;"></i>
                            <div style="font-size: var(--font-size-lg); margin-bottom: var(--space-2);">No refunds found</div>
                            <div>Try adjusting your search criteria or create your first refund</div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_refunds > $limit): ?>
        <div style="margin-top: var(--space-6); text-align: center;">
            <?php
            $total_pages = ceil($total_refunds / $limit);
            $query_params = $_GET;
            ?>
            <div style="display: inline-flex; gap: var(--space-1);">
                <?php if ($page > 1): ?>
                    <?php $query_params['page'] = $page - 1; ?>
                    <a href="?<?php echo http_build_query($query_params); ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <?php $query_params['page'] = $i; ?>
                    <a href="?<?php echo http_build_query($query_params); ?>" 
                       class="btn btn-sm <?php echo $i === $page ? 'btn-primary' : 'btn-outline'; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <?php $query_params['page'] = $page + 1; ?>
                    <a href="?<?php echo http_build_query($query_params); ?>" class="btn btn-outline btn-sm">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
            
            <div style="margin-top: var(--space-4); font-size: var(--font-size-sm); color: var(--gray-500);">
                Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $total_refunds); ?> of <?php echo $total_refunds; ?> refunds
            </div>
        </div>
    <?php endif; ?>
</div>

<?php endif; ?>

<!-- Hidden Forms for Actions -->
<form method="POST" id="refundActionForm" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    <input type="hidden" name="action" id="refundAction">
    <input type="hidden" name="refund_id" id="refundId">
    <input type="hidden" name="admin_notes" id="refundAdminNotes">
    <input type="hidden" name="transaction_reference" id="refundTransactionRef">
</form>

<form method="POST" id="createRefundForm" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    <input type="hidden" name="action" value="create_refund">
    <input type="hidden" name="payment_id" id="createPaymentId">
    <input type="hidden" name="refund_amount" id="createRefundAmount">
    <input type="hidden" name="refund_reason" id="createRefundReason">
    <input type="hidden" name="reason_details" id="createReasonDetails">
    <input type="hidden" name="refund_method" id="createRefundMethod">
</form>

<!-- JavaScript -->
<script>
function showRefundCreator() {
    alert('Use the Quick Refund Creation section above or create a new refund request manually.');
}

function approveRefund(refundId, refundNumber) {
    const notes = prompt(`Approve refund ${refundNumber}?\n\nOptional admin notes:`);
    if (notes !== null) {
        document.getElementById('refundAction').value = 'approve_refund';
        document.getElementById('refundId').value = refundId;
        document.getElementById('refundAdminNotes').value = notes;
        document.getElementById('refundActionForm').submit();
    }
}

function rejectRefund(refundId, refundNumber) {
    const reason = prompt(`Reject refund ${refundNumber}?\n\nPlease provide a reason:`);
    if (reason && reason.trim()) {
        document.getElementById('refundAction').value = 'reject_refund';
        document.getElementById('refundId').value = refundId;
        document.getElementById('refundAdminNotes').value = reason;
        document.getElementById('refundActionForm').submit();
    }
}

function processRefund(refundId, refundNumber) {
    const transactionRef = prompt(`Process refund ${refundNumber}?\n\nTransaction reference (optional):`);
    if (transactionRef !== null) {
        document.getElementById('refundAction').value = 'process_refund';
        document.getElementById('refundId').value = refundId;
        document.getElementById('refundTransactionRef').value = transactionRef;
        document.getElementById('refundActionForm').submit();
    }
}

function completeRefund(refundId, refundNumber) {
    if (confirm(`Mark refund ${refundNumber} as completed?\n\nThis action cannot be undone.`)) {
        document.getElementById('refundAction').value = 'complete_refund';
        document.getElementById('refundId').value = refundId;
        document.getElementById('refundActionForm').submit();
    }
}

function showRefundForm(paymentId, maxAmount, guestName) {
    const amount = prompt(`Create refund for ${guestName}\n\nRefund amount (max: $${maxAmount}):`);
    if (amount && !isNaN(amount) && parseFloat(amount) > 0 && parseFloat(amount) <= maxAmount) {
        const reason = prompt('Refund reason:', 'Service Issue');
        if (reason) {
            const details = prompt('Reason details (optional):');
            const method = prompt('Refund method:', 'Original Payment Method');
            
            if (method) {
                document.getElementById('createPaymentId').value = paymentId;
                document.getElementById('createRefundAmount').value = amount;
                document.getElementById('createRefundReason').value = reason;
                document.getElementById('createReasonDetails').value = details || '';
                document.getElementById('createRefundMethod').value = method;
                document.getElementById('createRefundForm').submit();
            }
        }
    } else if (amount !== null) {
        alert('Please enter a valid amount between $0.01 and $' + maxAmount);
    }
}
</script>

<?php include '../../includes/footer.php'; ?>
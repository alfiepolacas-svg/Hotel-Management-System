<?php
/**
 * Invoices Management Page
 * 
 * Comprehensive invoice management with generation, tracking, and financial analytics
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
$page_title = 'Invoice Management';
$page_subtitle = 'Generate, track, and manage invoices';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$invoices = [];
$total_invoices = 0;
$search = '';
$filter_status = '';
$filter_payment_status = '';
$date_from = '';
$date_to = '';

// Check if invoices table exists
$check_table = $conn->query("SHOW TABLES LIKE 'invoices'");
if ($check_table->num_rows == 0) {
    $errors[] = "Invoices table not found. Please run the invoice setup migration first.";
}

// Handle search and filters
if (isset($_GET['search'])) {
    $search = sanitize($_GET['search']);
}

if (isset($_GET['filter_status'])) {
    $filter_status = sanitize($_GET['filter_status']);
}

if (isset($_GET['filter_payment_status'])) {
    $filter_payment_status = sanitize($_GET['filter_payment_status']);
}

if (isset($_GET['date_from'])) {
    $date_from = sanitize($_GET['date_from']);
}

if (isset($_GET['date_to'])) {
    $date_to = sanitize($_GET['date_to']);
}

// Handle invoice actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (verifyCSRFToken($csrf_token)) {
        switch ($_POST['action']) {
            case 'mark_sent':
                $invoice_id = intval($_POST['invoice_id']);
                $update_stmt = $conn->prepare("UPDATE invoices SET status = 'Sent' WHERE id = ?");
                $update_stmt->bind_param("i", $invoice_id);
                if ($update_stmt->execute()) {
                    setFlashMessage("Invoice marked as sent.", 'success');
                } else {
                    setFlashMessage("Failed to update invoice status.", 'error');
                }
                $update_stmt->close();
                break;
                
            case 'mark_paid':
                $invoice_id = intval($_POST['invoice_id']);
                $update_stmt = $conn->prepare("UPDATE invoices SET status = 'Paid', payment_status = 'Paid', paid_amount = total_amount, balance_due = 0.00 WHERE id = ?");
                $update_stmt->bind_param("i", $invoice_id);
                if ($update_stmt->execute()) {
                    setFlashMessage("Invoice marked as paid.", 'success');
                } else {
                    setFlashMessage("Failed to update invoice status.", 'error');
                }
                $update_stmt->close();
                break;
                
            case 'generate_invoice':
                $reservation_id = intval($_POST['reservation_id']);
                
                // Check if invoice already exists for this reservation
                $check_stmt = $conn->prepare("SELECT id FROM invoices WHERE reservation_id = ?");
                $check_stmt->bind_param("i", $reservation_id);
                $check_stmt->execute();
                $existing = $check_stmt->get_result()->fetch_assoc();
                $check_stmt->close();
                
                if ($existing) {
                    setFlashMessage("Invoice already exists for this reservation.", 'warning');
                } else {
                    // Generate new invoice
                    $reservation_query = "
                        SELECT r.*, g.first_name, g.last_name, g.email, rm.room_number, rt.type_name as room_type
                        FROM reservations r
                        JOIN guests g ON r.guest_id = g.id
                        LEFT JOIN rooms rm ON r.room_id = rm.id
                        LEFT JOIN room_types rt ON rm.room_type_id = rt.id
                        WHERE r.id = ?
                    ";
                    $res_stmt = $conn->prepare($reservation_query);
                    $res_stmt->bind_param("i", $reservation_id);
                    $res_stmt->execute();
                    $reservation = $res_stmt->get_result()->fetch_assoc();
                    $res_stmt->close();
                    
                    if ($reservation) {
                        $invoice_number = 'INV-' . date('Y') . '-' . str_pad($reservation_id, 6, '0', STR_PAD_LEFT);
                        $due_date = date('Y-m-d H:i:s', strtotime('+7 days'));
                        $subtotal = $reservation['total_amount'];
                        $tax_rate = 10.00;
                        $tax_amount = round($subtotal * ($tax_rate / 100), 2);
                        $total_amount = $subtotal + $tax_amount;
                        
                        $insert_stmt = $conn->prepare("
                            INSERT INTO invoices 
                            (invoice_number, reservation_id, guest_id, due_date, subtotal, tax_rate, tax_amount, total_amount, balance_due, notes) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        
                        $notes = "Invoice for reservation #{$reservation_id} - {$reservation['first_name']} {$reservation['last_name']}";
                        
                        $insert_stmt->bind_param(
                            "siisdddddds",
                            $invoice_number, $reservation_id, $reservation['guest_id'], $due_date,
                            $subtotal, $tax_rate, $tax_amount, $total_amount, $total_amount, $notes
                        );
                        
                        if ($insert_stmt->execute()) {
                            $invoice_id = $conn->insert_id;
                            
                            // Add invoice items
                            $nights = max(1, (strtotime($reservation['check_out_date']) - strtotime($reservation['check_in_date'])) / (60*60*24));
                            $room_desc = "Room #{$reservation['room_number']} ({$reservation['room_type']}) - {$nights} night(s)";
                            
                            $conn->query("
                                INSERT INTO invoice_items 
                                (invoice_id, item_type, description, quantity, unit_price, total_price) 
                                VALUES 
                                ({$invoice_id}, 'Room Charge', '{$room_desc}', {$nights}, " . ($subtotal/$nights) . ", {$subtotal})
                            ");
                            
                            $conn->query("
                                INSERT INTO invoice_items 
                                (invoice_id, item_type, description, quantity, unit_price, total_price, tax_rate, tax_amount) 
                                VALUES 
                                ({$invoice_id}, 'Tax', 'Service Tax ({$tax_rate}%)', 1.00, {$tax_amount}, {$tax_amount}, {$tax_rate}, {$tax_amount})
                            ");
                            
                            setFlashMessage("Invoice {$invoice_number} generated successfully!", 'success');
                        } else {
                            setFlashMessage("Failed to generate invoice.", 'error');
                        }
                        $insert_stmt->close();
                    }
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
        $where_conditions[] = "(i.invoice_number LIKE ? OR g.first_name LIKE ? OR g.last_name LIKE ? OR g.email LIKE ?)";
        $search_term = "%{$search}%";
        $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
        $param_types .= 'ssss';
    }

    if (!empty($filter_status)) {
        $where_conditions[] = "i.status = ?";
        $params[] = $filter_status;
        $param_types .= 's';
    }

    if (!empty($filter_payment_status)) {
        $where_conditions[] = "i.payment_status = ?";
        $params[] = $filter_payment_status;
        $param_types .= 's';
    }

    if (!empty($date_from)) {
        $where_conditions[] = "DATE(i.invoice_date) >= ?";
        $params[] = $date_from;
        $param_types .= 's';
    }

    if (!empty($date_to)) {
        $where_conditions[] = "DATE(i.invoice_date) <= ?";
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
        FROM invoices i
        INNER JOIN guests g ON i.guest_id = g.id
        {$where_clause}
    ";

    if (!empty($params)) {
        $count_stmt = $conn->prepare($count_query);
        if (!empty($param_types)) {
            $count_stmt->bind_param($param_types, ...$params);
        }
        $count_stmt->execute();
        $count_result = $count_stmt->get_result();
        $total_invoices = $count_result->fetch_assoc()['total'];
        $count_stmt->close();
    } else {
        $count_result = $conn->query($count_query);
        $total_invoices = $count_result->fetch_assoc()['total'];
    }

    // Get invoices with pagination
    $invoices_query = "
        SELECT i.*, 
               CONCAT(g.first_name, ' ', g.last_name) as guest_name,
               g.email as guest_email,
               r.check_in_date,
               r.check_out_date,
               rm.room_number,
               rt.type_name as room_type,
               DATEDIFF(i.due_date, NOW()) as days_until_due
        FROM invoices i
        INNER JOIN guests g ON i.guest_id = g.id
        INNER JOIN reservations r ON i.reservation_id = r.id
        LEFT JOIN rooms rm ON r.room_id = rm.id
        LEFT JOIN room_types rt ON rm.room_type_id = rt.id
        {$where_clause}
        ORDER BY 
            CASE i.status 
                WHEN 'Overdue' THEN 1
                WHEN 'Sent' THEN 2
                WHEN 'Draft' THEN 3
                WHEN 'Paid' THEN 4
                WHEN 'Cancelled' THEN 5
                ELSE 6
            END,
            i.due_date ASC,
            i.invoice_date DESC
        LIMIT {$limit} OFFSET {$offset}
    ";

    if (!empty($params)) {
        $invoices_stmt = $conn->prepare($invoices_query);
        if (!empty($param_types)) {
            $invoices_stmt->bind_param($param_types, ...$params);
        }
        $invoices_stmt->execute();
        $invoices_result = $invoices_stmt->get_result();
        $invoices = $invoices_result->fetch_all(MYSQLI_ASSOC);
        $invoices_stmt->close();
    } else {
        $invoices_result = $conn->query($invoices_query);
        $invoices = $invoices_result->fetch_all(MYSQLI_ASSOC);
    }

    // Update overdue invoices
    $conn->query("UPDATE invoices SET status = 'Overdue' WHERE due_date < NOW() AND status = 'Sent' AND payment_status != 'Paid'");

    // Get statistics
    $stats = [];
    $stats['total_invoices'] = $conn->query("SELECT COUNT(*) as count FROM invoices")->fetch_assoc()['count'];
    $stats['total_amount'] = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM invoices")->fetch_assoc()['total'];
    $stats['paid_amount'] = $conn->query("SELECT COALESCE(SUM(paid_amount), 0) as total FROM invoices")->fetch_assoc()['total'];
    $stats['outstanding'] = $conn->query("SELECT COALESCE(SUM(balance_due), 0) as total FROM invoices WHERE payment_status != 'Paid'")->fetch_assoc()['total'];
    $stats['overdue_count'] = $conn->query("SELECT COUNT(*) as count FROM invoices WHERE status = 'Overdue'")->fetch_assoc()['count'];

    // Get reservations without invoices for quick generation
    $uninvoiced_reservations = $conn->query("
        SELECT r.id, r.check_in_date, r.check_out_date, r.total_amount,
               CONCAT(g.first_name, ' ', g.last_name) as guest_name,
               rm.room_number, rt.type_name as room_type
        FROM reservations r
        JOIN guests g ON r.guest_id = g.id
        LEFT JOIN rooms rm ON r.room_id = rm.id
        LEFT JOIN room_types rt ON rm.room_type_id = rt.id
        WHERE r.status IN ('Confirmed', 'Checked-Out')
        AND NOT EXISTS (SELECT 1 FROM invoices WHERE reservation_id = r.id)
        ORDER BY r.check_out_date DESC
        LIMIT 10
    ")->fetch_all(MYSQLI_ASSOC);
}

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <button class="btn btn-outline" onclick="showInvoiceGenerator()">
            <i class="fas fa-plus"></i> Generate Invoice
        </button>
        <button class="btn btn-primary" onclick="window.location.href=\'add.php\'">
            <i class="fas fa-file-invoice"></i> New Invoice
        </button>
    </div>
';

// Include header
include '../../includes/header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <h4><i class="fas fa-exclamation-triangle"></i> Setup Required</h4>
        <p>The invoices system needs to be set up before you can manage invoices.</p>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
            <?php endforeach; ?>
        </ul>
        <p><a href="../../../add_invoices_table.php" class="btn btn-primary">
            <i class="fas fa-database"></i> Run Invoice Setup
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
                    <div class="stat-value">$<?php echo number_format($stats['total_amount'], 2); ?></div>
                    <div class="stat-label">Total Invoiced</div>
                </div>
                <div class="stat-icon primary">
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value">$<?php echo number_format($stats['paid_amount'], 2); ?></div>
                    <div class="stat-label">Total Paid</div>
                </div>
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value">$<?php echo number_format($stats['outstanding'], 2); ?></div>
                    <div class="stat-label">Outstanding</div>
                </div>
                <div class="stat-icon warning">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($stats['overdue_count']); ?></div>
                    <div class="stat-label">Overdue Invoices</div>
                </div>
                <div class="stat-icon danger">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Invoice Generation -->
    <?php if (!empty($uninvoiced_reservations)): ?>
    <div class="card" style="margin-bottom: var(--space-6);">
        <div class="card-header">
            <h3 class="card-title">Quick Invoice Generation</h3>
            <p style="margin: 0; color: var(--gray-600);">Reservations without invoices</p>
        </div>
        <div style="overflow-x: auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Reservation</th>
                        <th>Guest</th>
                        <th>Room</th>
                        <th>Dates</th>
                        <th>Amount</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($uninvoiced_reservations as $reservation): ?>
                        <tr>
                            <td><strong>#<?php echo $reservation['id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($reservation['guest_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($reservation['room_number'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($reservation['room_type'], ENT_QUOTES, 'UTF-8'); ?>)</td>
                            <td>
                                <div><?php echo formatDate($reservation['check_in_date'], 'M d'); ?> - <?php echo formatDate($reservation['check_out_date'], 'M d, Y'); ?></div>
                            </td>
                            <td><strong>$<?php echo number_format($reservation['total_amount'], 2); ?></strong></td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    <input type="hidden" name="action" value="generate_invoice">
                                    <input type="hidden" name="reservation_id" value="<?php echo $reservation['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="fas fa-file-invoice"></i> Generate
                                    </button>
                                </form>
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
            <h3 class="card-title">Search & Filter Invoices</h3>
        </div>
        <form method="GET" action="">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--space-4);">
                <div class="form-group">
                    <label for="search" class="form-label">Search</label>
                    <input type="text" id="search" name="search" class="form-input" 
                           value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" 
                           placeholder="Search by invoice #, guest name...">
                </div>
                
                <div class="form-group">
                    <label for="filter_status" class="form-label">Status</label>
                    <select id="filter_status" name="filter_status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="Draft" <?php echo $filter_status === 'Draft' ? 'selected' : ''; ?>>Draft</option>
                        <option value="Sent" <?php echo $filter_status === 'Sent' ? 'selected' : ''; ?>>Sent</option>
                        <option value="Paid" <?php echo $filter_status === 'Paid' ? 'selected' : ''; ?>>Paid</option>
                        <option value="Overdue" <?php echo $filter_status === 'Overdue' ? 'selected' : ''; ?>>Overdue</option>
                        <option value="Cancelled" <?php echo $filter_status === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="filter_payment_status" class="form-label">Payment Status</label>
                    <select id="filter_payment_status" name="filter_payment_status" class="form-select">
                        <option value="">All Payment Status</option>
                        <option value="Unpaid" <?php echo $filter_payment_status === 'Unpaid' ? 'selected' : ''; ?>>Unpaid</option>
                        <option value="Partially Paid" <?php echo $filter_payment_status === 'Partially Paid' ? 'selected' : ''; ?>>Partially Paid</option>
                        <option value="Paid" <?php echo $filter_payment_status === 'Paid' ? 'selected' : ''; ?>>Paid</option>
                        <option value="Refunded" <?php echo $filter_payment_status === 'Refunded' ? 'selected' : ''; ?>>Refunded</option>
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
                    <?php if (!empty($search) || !empty($filter_status) || !empty($filter_payment_status) || !empty($date_from) || !empty($date_to)): ?>
                        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-outline">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Invoices Table -->
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>Invoice #</th>
                    <th>Guest</th>
                    <th>Room & Dates</th>
                    <th>Amount</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($invoices)): ?>
                    <?php foreach ($invoices as $invoice): ?>
                        <tr>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-semibold);">
                                        <?php echo htmlspecialchars($invoice['invoice_number'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                        <?php echo formatDate($invoice['invoice_date'], 'M d, Y'); ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-semibold);">
                                        <?php echo htmlspecialchars($invoice['guest_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                        <?php echo htmlspecialchars($invoice['guest_email'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-semibold);">
                                        Room #<?php echo htmlspecialchars($invoice['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-xs); color: var(--gray-600);">
                                        <?php echo htmlspecialchars($invoice['room_type'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                        <?php echo formatDate($invoice['check_in_date'], 'M d'); ?> - <?php echo formatDate($invoice['check_out_date'], 'M d'); ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-semibold);">
                                        $<?php echo number_format($invoice['total_amount'], 2); ?>
                                    </div>
                                    <?php if ($invoice['balance_due'] > 0): ?>
                                        <div style="font-size: var(--font-size-xs); color: var(--warning);">
                                            Balance: $<?php echo number_format($invoice['balance_due'], 2); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div style="font-size: var(--font-size-sm);">
                                        <?php echo formatDate($invoice['due_date'], 'M d, Y'); ?>
                                    </div>
                                    <?php 
                                    $days_until_due = $invoice['days_until_due'];
                                    if ($days_until_due < 0): ?>
                                        <div style="font-size: var(--font-size-xs); color: var(--danger);">
                                            <?php echo abs($days_until_due); ?> days overdue
                                        </div>
                                    <?php elseif ($days_until_due <= 3): ?>
                                        <div style="font-size: var(--font-size-xs); color: var(--warning);">
                                            Due in <?php echo $days_until_due; ?> days
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php
                                $status_class = '';
                                switch ($invoice['status']) {
                                    case 'Paid':
                                        $status_class = 'badge-success';
                                        break;
                                    case 'Sent':
                                        $status_class = 'badge-info';
                                        break;
                                    case 'Overdue':
                                        $status_class = 'badge-danger';
                                        break;
                                    case 'Draft':
                                        $status_class = 'badge-outline';
                                        break;
                                    case 'Cancelled':
                                        $status_class = 'badge-secondary';
                                        break;
                                }
                                ?>
                                <span class="badge <?php echo $status_class; ?>">
                                    <?php echo $invoice['status']; ?>
                                </span>
                            </td>
                            <td>
                                <?php
                                $payment_class = '';
                                switch ($invoice['payment_status']) {
                                    case 'Paid':
                                        $payment_class = 'badge-success';
                                        break;
                                    case 'Partially Paid':
                                        $payment_class = 'badge-warning';
                                        break;
                                    case 'Unpaid':
                                        $payment_class = 'badge-outline';
                                        break;
                                    case 'Refunded':
                                        $payment_class = 'badge-secondary';
                                        break;
                                }
                                ?>
                                <span class="badge <?php echo $payment_class; ?>">
                                    <?php echo $invoice['payment_status']; ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: var(--space-2); flex-wrap: wrap;">
                                    <a href="view.php?id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-outline" title="View Invoice">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    
                                    <?php if ($invoice['status'] == 'Draft'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="action" value="mark_sent">
                                            <input type="hidden" name="invoice_id" value="<?php echo $invoice['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-info" title="Mark as Sent">
                                                <i class="fas fa-paper-plane"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <?php if ($invoice['payment_status'] != 'Paid' && $invoice['status'] != 'Cancelled'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="action" value="mark_paid">
                                            <input type="hidden" name="invoice_id" value="<?php echo $invoice['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-success" title="Mark as Paid">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <a href="print.php?id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-primary" title="Print Invoice" target="_blank">
                                        <i class="fas fa-print"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: var(--space-16); color: var(--gray-500);">
                            <i class="fas fa-file-invoice" style="font-size: var(--font-size-3xl); margin-bottom: var(--space-4); opacity: 0.5;"></i>
                            <div style="font-size: var(--font-size-lg); margin-bottom: var(--space-2);">No invoices found</div>
                            <div>Try adjusting your search criteria or generate your first invoice</div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_invoices > $limit): ?>
        <div style="margin-top: var(--space-6); text-align: center;">
            <?php
            $total_pages = ceil($total_invoices / $limit);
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
                Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $total_invoices); ?> of <?php echo $total_invoices; ?> invoices
            </div>
        </div>
    <?php endif; ?>
</div>

<?php endif; ?>

<!-- JavaScript -->
<script>
function showInvoiceGenerator() {
    alert('Invoice generation is available in the Quick Generation section above or you can create a new invoice manually.');
}
</script>

<?php include '../../includes/footer.php'; ?>
<?php
/**
 * Payments Management Page
 * 
 * Complete payment management with financial analytics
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
$page_title = 'Payments Management';
$page_subtitle = 'Track and manage all hotel payments';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$payments = [];
$total_payments = 0;
$search = '';
$filter_status = '';
$filter_method = '';
$date_from = '';
$date_to = '';

// Handle search and filters
if (isset($_GET['search'])) {
    $search = sanitize($_GET['search']);
}

if (isset($_GET['filter_status'])) {
    $filter_status = sanitize($_GET['filter_status']);
}

if (isset($_GET['filter_method'])) {
    $filter_method = sanitize($_GET['filter_method']);
}

if (isset($_GET['date_from'])) {
    $date_from = sanitize($_GET['date_from']);
}

if (isset($_GET['date_to'])) {
    $date_to = sanitize($_GET['date_to']);
}

// Handle payment status update
if (isset($_POST['update_status'])) {
    $payment_id = intval($_POST['payment_id']);
    $new_status = sanitize($_POST['status']);
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (verifyCSRFToken($csrf_token)) {
        $update_stmt = $conn->prepare("UPDATE payments SET status = ? WHERE id = ?");
        $update_stmt->bind_param("si", $new_status, $payment_id);
        
        if ($update_stmt->execute()) {
            setFlashMessage("Payment status updated successfully!", 'success');
        } else {
            setFlashMessage("Failed to update payment status.", 'error');
        }
        $update_stmt->close();
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Build query with search and filters
$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_conditions[] = "(g.first_name LIKE ? OR g.last_name LIKE ? OR p.reference_number LIKE ? OR rm.room_number LIKE ?)";
    $search_term = "%{$search}%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
    $param_types .= 'ssss';
}

if (!empty($filter_status)) {
    $where_conditions[] = "p.status = ?";
    $params[] = $filter_status;
    $param_types .= 's';
}

if (!empty($filter_method)) {
    $where_conditions[] = "p.payment_method = ?";
    $params[] = $filter_method;
    $param_types .= 's';
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(p.payment_date) >= ?";
    $params[] = $date_from;
    $param_types .= 's';
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(p.payment_date) <= ?";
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
    FROM payments p
    LEFT JOIN reservations r ON p.reservation_id = r.id
    LEFT JOIN guests g ON r.guest_id = g.id
    LEFT JOIN rooms rm ON r.room_id = rm.id
    {$where_clause}
";

if (!empty($params)) {
    $count_stmt = $conn->prepare($count_query);
    if (!empty($param_types)) {
        $count_stmt->bind_param($param_types, ...$params);
    }
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total_payments = $count_result->fetch_assoc()['total'];
    $count_stmt->close();
} else {
    $count_result = $conn->query($count_query);
    $total_payments = $count_result->fetch_assoc()['total'];
}

// Get payments with pagination
$payments_query = "
    SELECT p.*, 
           r.id as reservation_id,
           r.check_in_date,
           r.check_out_date,
           CONCAT(g.first_name, ' ', g.last_name) as guest_name,
           g.email as guest_email,
           rm.room_number,
           rt.type_name as room_type
    FROM payments p
    LEFT JOIN reservations r ON p.reservation_id = r.id
    LEFT JOIN guests g ON r.guest_id = g.id
    LEFT JOIN rooms rm ON r.room_id = rm.id
    LEFT JOIN room_types rt ON rm.room_type_id = rt.id
    {$where_clause}
    ORDER BY p.payment_date DESC
    LIMIT {$limit} OFFSET {$offset}
";

if (!empty($params)) {
    $payments_stmt = $conn->prepare($payments_query);
    if (!empty($param_types)) {
        $payments_stmt->bind_param($param_types, ...$params);
    }
    $payments_stmt->execute();
    $payments_result = $payments_stmt->get_result();
    $payments = $payments_result->fetch_all(MYSQLI_ASSOC);
    $payments_stmt->close();
} else {
    $payments_result = $conn->query($payments_query);
    $payments = $payments_result->fetch_all(MYSQLI_ASSOC);
}

// Get financial statistics
$today = date('Y-m-d');
$this_month = date('Y-m');
$this_year = date('Y');

// Today's revenue
$today_revenue = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE DATE(payment_date) = '{$today}' AND status = 'Completed'")->fetch_assoc()['total'];

// This month's revenue
$month_revenue = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = '{$this_month}' AND status = 'Completed'")->fetch_assoc()['total'];

// This year's revenue
$year_revenue = $conn->query("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE YEAR(payment_date) = '{$this_year}' AND status = 'Completed'")->fetch_assoc()['total'];

// Pending payments
$pending_payments = $conn->query("SELECT COUNT(*) as count FROM payments WHERE status = 'Pending'")->fetch_assoc()['count'];

// Payment methods breakdown
$payment_methods = $conn->query("
    SELECT payment_method, COUNT(*) as count, COALESCE(SUM(amount), 0) as total
    FROM payments 
    WHERE status = 'Completed' AND DATE_FORMAT(payment_date, '%Y-%m') = '{$this_month}'
    GROUP BY payment_method
    ORDER BY total DESC
")->fetch_all(MYSQLI_ASSOC);

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Process Payment
        </a>
        <a href="reports.php" class="btn btn-outline">
            <i class="fas fa-chart-line"></i> Financial Reports
        </a>
    </div>
';

// Generate CSRF token for status updates
$csrf_token = generateCSRFToken();

// Include header
include '../../includes/header.php';
?>

<!-- Page Content -->
<div style="padding: var(--space-8);">
    <!-- Financial Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value">₱<?php echo number_format($today_revenue, 2); ?></div>
                    <div class="stat-label">Today's Revenue</div>
                </div>
                <div class="stat-icon success">
                    <i class="fas fa-calendar-day"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value">₱<?php echo number_format($month_revenue, 2); ?></div>
                    <div class="stat-label">This Month</div>
                </div>
                <div class="stat-icon primary">
                    <i class="fas fa-calendar-alt"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value">₱<?php echo number_format($year_revenue, 2); ?></div>
                    <div class="stat-label">This Year</div>
                </div>
                <div class="stat-icon info">
                    <i class="fas fa-chart-line"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($pending_payments); ?></div>
                    <div class="stat-label">Pending Payments</div>
                </div>
                <div class="stat-icon warning">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Payment Methods Breakdown -->
    <?php if (!empty($payment_methods)): ?>
    <div class="card" style="margin-bottom: var(--space-6);">
        <div class="card-header">
            <h3 class="card-title">Payment Methods (This Month)</h3>
            <p class="card-subtitle">Breakdown by payment method</p>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--space-4);">
            <?php foreach ($payment_methods as $method): ?>
                <div style="padding: var(--space-4); background: var(--gray-50); border-radius: var(--radius-lg); text-align: center;">
                    <div style="font-size: var(--font-size-lg); font-weight: var(--font-weight-semibold); color: var(--gray-900);">
                        ₱<?php echo number_format($method['total'], 2); ?>
                    </div>
                    <div style="font-size: var(--font-size-sm); color: var(--gray-600); margin: var(--space-1) 0;">
                        <?php echo htmlspecialchars($method['payment_method'], ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                    <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                        <?php echo $method['count']; ?> transactions
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Search and Filters -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Search & Filter Payments</h3>
        </div>
        <form method="GET" action="">
            <div style="display: grid; grid-template-columns: 2fr 1fr 1fr 1fr 1fr auto; gap: var(--space-4); align-items: end;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="search" class="form-label">Search</label>
                    <input type="text" id="search" name="search" class="form-input" 
                           value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" 
                           placeholder="Search by guest, reference, room...">
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="filter_status" class="form-label">Status</label>
                    <select id="filter_status" name="filter_status" class="form-select">
                        <option value="">All Status</option>
                        <option value="Pending" <?php echo $filter_status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Completed" <?php echo $filter_status === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="Refunded" <?php echo $filter_status === 'Refunded' ? 'selected' : ''; ?>>Refunded</option>
                    </select>
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="filter_method" class="form-label">Method</label>
                    <select id="filter_method" name="filter_method" class="form-select">
                        <option value="">All Methods</option>
                        <option value="Cash" <?php echo $filter_method === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                        <option value="Credit Card" <?php echo $filter_method === 'Credit Card' ? 'selected' : ''; ?>>Credit Card</option>
                        <option value="Debit Card" <?php echo $filter_method === 'Debit Card' ? 'selected' : ''; ?>>Debit Card</option>
                        <option value="Online Transfer" <?php echo $filter_method === 'Online Transfer' ? 'selected' : ''; ?>>Online Transfer</option>
                        <option value="GCash" <?php echo $filter_method === 'GCash' ? 'selected' : ''; ?>>GCash</option>
                        <option value="PayPal" <?php echo $filter_method === 'PayPal' ? 'selected' : ''; ?>>PayPal</option>
                    </select>
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="date_from" class="form-label">From Date</label>
                    <input type="date" id="date_from" name="date_from" class="form-input" 
                           value="<?php echo htmlspecialchars($date_from, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="date_to" class="form-label">To Date</label>
                    <input type="date" id="date_to" name="date_to" class="form-input" 
                           value="<?php echo htmlspecialchars($date_to, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                
                <div style="display: flex; gap: var(--space-2);">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <?php if (!empty($search) || !empty($filter_status) || !empty($filter_method) || !empty($date_from) || !empty($date_to)): ?>
                        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-outline">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Payments Table -->
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>Payment ID</th>
                    <th>Guest & Reservation</th>
                    <th>Amount</th>
                    <th>Payment Method</th>
                    <th>Status</th>
                    <th>Payment Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($payments)): ?>
                    <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td>
                                <div style="font-weight: var(--font-weight-semibold); color: var(--gray-900);">
                                    #<?php echo $payment['id']; ?>
                                </div>
                                <?php if ($payment['reference_number']): ?>
                                    <div style="font-size: var(--font-size-xs); color: var(--gray-500); font-family: monospace;">
                                        <?php echo htmlspecialchars($payment['reference_number'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-medium); color: var(--gray-900);">
                                        <?php echo htmlspecialchars($payment['guest_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                        Room <?php echo htmlspecialchars($payment['room_number'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($payment['room_type'], ENT_QUOTES, 'UTF-8'); ?>)
                                    </div>
                                    <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                        <?php echo formatDate($payment['check_in_date'], 'M d') . ' - ' . formatDate($payment['check_out_date'], 'M d, Y'); ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: var(--font-size-lg); font-weight: var(--font-weight-semibold); color: var(--gray-900);">
                                    ₱<?php echo number_format($payment['amount'], 2); ?>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: var(--space-2);">
                                    <?php
                                    $method_icons = [
                                        'Cash' => 'fas fa-money-bill',
                                        'Credit Card' => 'fas fa-credit-card',
                                        'Debit Card' => 'fas fa-credit-card',
                                        'Online Transfer' => 'fas fa-university',
                                        'GCash' => 'fas fa-mobile-alt',
                                        'PayPal' => 'fab fa-paypal'
                                    ];
                                    $icon = $method_icons[$payment['payment_method']] ?? 'fas fa-money-bill';
                                    ?>
                                    <i class="<?php echo $icon; ?>" style="color: var(--gray-400);"></i>
                                    <span><?php echo htmlspecialchars($payment['payment_method'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                            </td>
                            <td>
                                <?php
                                $status_classes = [
                                    'Completed' => 'badge-success',
                                    'Pending' => 'badge-warning',
                                    'Refunded' => 'badge-danger'
                                ];
                                $badge_class = $status_classes[$payment['status']] ?? 'badge-outline';
                                ?>
                                <span class="badge <?php echo $badge_class; ?>">
                                    <?php echo htmlspecialchars($payment['status'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-medium);">
                                        <?php echo formatDate($payment['payment_date'], 'M d, Y'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                        <?php echo formatDate($payment['payment_date'], 'h:i A'); ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; gap: var(--space-2);">
                                    <a href="view.php?id=<?php echo $payment['id']; ?>" class="btn btn-sm btn-outline" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="invoice.php?id=<?php echo $payment['id']; ?>" class="btn btn-sm btn-primary" title="View Invoice" target="_blank">
                                        <i class="fas fa-file-invoice"></i>
                                    </a>
                                    <?php if ($payment['status'] === 'Pending'): ?>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                            <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">
                                            <input type="hidden" name="status" value="Completed">
                                            <button type="submit" name="update_status" class="btn btn-sm btn-success" title="Mark as Completed" onclick="return confirm('Mark this payment as completed?')">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($payment['status'] === 'Completed'): ?>
                                        <a href="refund.php?id=<?php echo $payment['id']; ?>" class="btn btn-sm btn-warning" title="Process Refund">
                                            <i class="fas fa-undo"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: var(--space-16); color: var(--gray-500);">
                            <i class="fas fa-credit-card" style="font-size: var(--font-size-3xl); margin-bottom: var(--space-4); opacity: 0.5;"></i>
                            <div style="font-size: var(--font-size-lg); margin-bottom: var(--space-2);">No payments found</div>
                            <div>Try adjusting your search criteria or process your first payment</div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_payments > $limit): ?>
        <div style="margin-top: var(--space-6); text-align: center;">
            <?php
            $total_pages = ceil($total_payments / $limit);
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
                Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $total_payments); ?> of <?php echo $total_payments; ?> payments
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../../includes/footer.php'; ?>
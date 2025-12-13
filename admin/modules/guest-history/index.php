<?php
/**
 * Guest History Management Page
 * 
 * Comprehensive guest history tracking with analytics and insights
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
$page_title = 'Guest History';
$page_subtitle = 'Track guest interactions, stays, and behavior analytics';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$history_records = [];
$total_records = 0;
$search = '';
$filter_guest = '';
$filter_type = '';
$filter_date_from = '';
$filter_date_to = '';

// Check for column variations in reservations table
function checkColumnExists($conn, $table, $column) {
    $result = $conn->query("SHOW COLUMNS FROM {$table} LIKE '{$column}'");
    return $result->num_rows > 0;
}

// Dynamic column detection for reservations table
$actual_checkin_col = 'NULL';
$actual_checkout_col = 'NULL';

if (checkColumnExists($conn, 'reservations', 'actual_checkin_time')) {
    $actual_checkin_col = 'r.actual_checkin_time';
} elseif (checkColumnExists($conn, 'reservations', 'actual_check_in')) {
    $actual_checkin_col = 'r.actual_check_in';
}

if (checkColumnExists($conn, 'reservations', 'actual_checkout_time')) {
    $actual_checkout_col = 'r.actual_checkout_time';
} elseif (checkColumnExists($conn, 'reservations', 'actual_check_out')) {
    $actual_checkout_col = 'r.actual_check_out';
}

// Check for other optional columns
$special_requests_col = checkColumnExists($conn, 'reservations', 'special_requests') ? 'r.special_requests' : 'NULL';
$checkin_notes_col = checkColumnExists($conn, 'reservations', 'checkin_notes') ? 'r.checkin_notes' : 'NULL';
$checkout_notes_col = checkColumnExists($conn, 'reservations', 'checkout_notes') ? 'r.checkout_notes' : 'NULL';

// Handle search and filters
if (isset($_GET['search'])) {
    $search = sanitize($_GET['search']);
}

if (isset($_GET['filter_guest'])) {
    $filter_guest = intval($_GET['filter_guest']);
}

if (isset($_GET['filter_type'])) {
    $filter_type = sanitize($_GET['filter_type']);
}

if (isset($_GET['filter_date_from'])) {
    $filter_date_from = sanitize($_GET['filter_date_from']);
}

if (isset($_GET['filter_date_to'])) {
    $filter_date_to = sanitize($_GET['filter_date_to']);
}

// Build comprehensive guest history query
$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_conditions[] = "(g.first_name LIKE ? OR g.last_name LIKE ? OR g.email LIKE ? OR rm.room_number LIKE ?)";
    $search_term = "%{$search}%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
    $param_types .= 'ssss';
}

if (!empty($filter_guest)) {
    $where_conditions[] = "g.id = ?";
    $params[] = $filter_guest;
    $param_types .= 'i';
}

if (!empty($filter_type)) {
    switch ($filter_type) {
        case 'checkin':
            if ($actual_checkin_col !== 'NULL') {
                $where_conditions[] = "{$actual_checkin_col} IS NOT NULL";
            }
            break;
        case 'checkout':
            if ($actual_checkout_col !== 'NULL') {
                $where_conditions[] = "{$actual_checkout_col} IS NOT NULL";
            }
            break;
        case 'vip_promotion':
            $where_conditions[] = "g.is_vip = 1";
            break;
        case 'payment':
            $where_conditions[] = "p.id IS NOT NULL";
            break;
    }
}

if (!empty($filter_date_from)) {
    $where_conditions[] = "DATE(COALESCE({$actual_checkin_col}, r.check_in_date, r.created_at)) >= ?";
    $params[] = $filter_date_from;
    $param_types .= 's';
}

if (!empty($filter_date_to)) {
    $where_conditions[] = "DATE(COALESCE({$actual_checkout_col}, r.check_out_date, r.created_at)) <= ?";
    $params[] = $filter_date_to;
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

// Main query - comprehensive guest history with all interactions
$history_query = "
    SELECT 
        'reservation' as activity_type,
        r.id as activity_id,
        g.id as guest_id,
        CONCAT(g.first_name, ' ', g.last_name) as guest_name,
        g.email,
        g.phone,
        g.is_vip,
        rm.room_number,
        r.status as activity_status,
        r.created_at as activity_date,
        r.check_in_date as check_in,
        r.check_out_date as check_out,
        {$actual_checkin_col} as actual_checkin_time,
        {$actual_checkout_col} as actual_checkout_time,
        r.total_amount,
        {$special_requests_col} as special_requests,
        {$checkin_notes_col} as checkin_notes,
        {$checkout_notes_col} as checkout_notes,
        NULL as payment_amount,
        NULL as payment_method,
        rt.type_name as room_type
    FROM reservations r
    INNER JOIN guests g ON r.guest_id = g.id
    LEFT JOIN rooms rm ON r.room_id = rm.id
    LEFT JOIN room_types rt ON rm.room_type_id = rt.id
    LEFT JOIN payments p ON r.id = p.reservation_id
    
    UNION ALL
    
    SELECT 
        'payment' as activity_type,
        p.id as activity_id,
        g.id as guest_id,
        CONCAT(g.first_name, ' ', g.last_name) as guest_name,
        g.email,
        g.phone,
        g.is_vip,
        rm.room_number,
        p.status as activity_status,
        p.payment_date as activity_date,
        r.check_in_date as check_in,
        r.check_out_date as check_out,
        {$actual_checkin_col} as actual_checkin_time,
        {$actual_checkout_col} as actual_checkout_time,
        r.total_amount as reservation_total,
        NULL as special_requests,
        NULL as checkin_notes,
        NULL as checkout_notes,
        p.amount as payment_amount,
        p.payment_method,
        rt.type_name as room_type
    FROM payments p
    INNER JOIN reservations r ON p.reservation_id = r.id
    INNER JOIN guests g ON r.guest_id = g.id
    LEFT JOIN rooms rm ON r.room_id = rm.id
    LEFT JOIN room_types rt ON rm.room_type_id = rt.id
    
    {$where_clause}
    ORDER BY activity_date DESC
    LIMIT {$limit} OFFSET {$offset}
";

// Execute history query
if (!empty($params)) {
    $history_stmt = $conn->prepare($history_query);
    if (!empty($param_types)) {
        $history_stmt->bind_param($param_types, ...$params);
    }
    $history_stmt->execute();
    $history_result = $history_stmt->get_result();
    $history_records = $history_result->fetch_all(MYSQLI_ASSOC);
    $history_stmt->close();
} else {
    $history_result = $conn->query($history_query);
    $history_records = $history_result->fetch_all(MYSQLI_ASSOC);
}

// Get total count for pagination
$count_query = "
    SELECT COUNT(*) as total FROM (
        SELECT r.id FROM reservations r
        INNER JOIN guests g ON r.guest_id = g.id
        LEFT JOIN rooms rm ON r.room_id = rm.id
        LEFT JOIN room_types rt ON rm.room_type_id = rt.id
        LEFT JOIN payments p ON r.id = p.reservation_id
        
        UNION ALL
        
        SELECT p.id FROM payments p
        INNER JOIN reservations r ON p.reservation_id = r.id
        INNER JOIN guests g ON r.guest_id = g.id
        LEFT JOIN rooms rm ON r.room_id = rm.id
        LEFT JOIN room_types rt ON rm.room_type_id = rt.id
        
        {$where_clause}
    ) as total_activities
";

if (!empty($params)) {
    // For count query, we need to duplicate the parameters since we have two subqueries
    $count_params = array_merge($params, $params);
    $count_param_types = $param_types . $param_types;
    
    $count_stmt = $conn->prepare($count_query);
    if (!empty($count_param_types)) {
        $count_stmt->bind_param($count_param_types, ...$count_params);
    }
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total_records = $count_result->fetch_assoc()['total'];
    $count_stmt->close();
} else {
    $count_result = $conn->query($count_query);
    $total_records = $count_result->fetch_assoc()['total'];
}

// Get analytics data
$analytics = [];

// Total guests and activities
$analytics['total_guests'] = $conn->query("SELECT COUNT(*) as count FROM guests")->fetch_assoc()['count'];
$analytics['total_reservations'] = $conn->query("SELECT COUNT(*) as count FROM reservations")->fetch_assoc()['count'];
$analytics['total_payments'] = $conn->query("SELECT COUNT(*) as count FROM payments")->fetch_assoc()['count'];

// VIP guest statistics
$analytics['vip_count'] = $conn->query("SELECT COUNT(*) as count FROM guests WHERE is_vip = 1")->fetch_assoc()['count'];
$analytics['vip_percentage'] = $analytics['total_guests'] > 0 ? round(($analytics['vip_count'] / $analytics['total_guests']) * 100, 1) : 0;

// Recent activity (last 30 days)
if ($actual_checkin_col !== 'NULL') {
    $checkin_col_raw = str_replace('r.', '', $actual_checkin_col);
    $analytics['recent_checkins'] = $conn->query("
        SELECT COUNT(*) as count 
        FROM reservations 
        WHERE {$checkin_col_raw} IS NOT NULL 
        AND {$checkin_col_raw} >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ")->fetch_assoc()['count'];
} else {
    $analytics['recent_checkins'] = 0;
}

if ($actual_checkout_col !== 'NULL') {
    $checkout_col_raw = str_replace('r.', '', $actual_checkout_col);
    $analytics['recent_checkouts'] = $conn->query("
        SELECT COUNT(*) as count 
        FROM reservations 
        WHERE {$checkout_col_raw} IS NOT NULL 
        AND {$checkout_col_raw} >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ")->fetch_assoc()['count'];
} else {
    $analytics['recent_checkouts'] = 0;
}

// Top guests by booking frequency
$top_guests_query = "
    SELECT g.id, 
           CONCAT(g.first_name, ' ', g.last_name) as name,
           g.email,
           g.is_vip,
           COUNT(r.id) as booking_count,
           SUM(CASE WHEN r.status = 'Checked-Out' THEN r.total_amount ELSE 0 END) as total_spent,
           MAX(COALESCE({$actual_checkout_col}, r.check_out_date)) as last_visit
    FROM guests g
    LEFT JOIN reservations r ON g.id = r.guest_id
    GROUP BY g.id
    HAVING booking_count > 0
    ORDER BY booking_count DESC, total_spent DESC
    LIMIT 5
";
$analytics['top_guests'] = $conn->query($top_guests_query)->fetch_all(MYSQLI_ASSOC);

// Get all guests for filter dropdown
$all_guests = $conn->query("
    SELECT id, CONCAT(first_name, ' ', last_name) as name 
    FROM guests 
    ORDER BY first_name, last_name
")->fetch_all(MYSQLI_ASSOC);

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <button class="btn btn-outline" onclick="exportHistory()">
            <i class="fas fa-download"></i> Export History
        </button>
        <button class="btn btn-primary" onclick="refreshAnalytics()">
            <i class="fas fa-sync-alt"></i> Refresh Analytics
        </button>
    </div>
';

// Include header
include '../../includes/header.php';
?>

<!-- Page Content -->
<div style="padding: var(--space-8);">
    <!-- Analytics Dashboard -->
    <div class="stats-grid" style="margin-bottom: var(--space-8);">
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($analytics['total_guests']); ?></div>
                    <div class="stat-label">Total Guests</div>
                </div>
                <div class="stat-icon primary">
                    <i class="fas fa-users"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($analytics['total_reservations']); ?></div>
                    <div class="stat-label">Total Reservations</div>
                </div>
                <div class="stat-icon success">
                    <i class="fas fa-calendar-check"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo $analytics['vip_count']; ?> (<?php echo $analytics['vip_percentage']; ?>%)</div>
                    <div class="stat-label">VIP Guests</div>
                </div>
                <div class="stat-icon warning">
                    <i class="fas fa-star"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo $analytics['recent_checkins']; ?> / <?php echo $analytics['recent_checkouts']; ?></div>
                    <div class="stat-label">Check-ins / Check-outs (30d)</div>
                </div>
                <div class="stat-icon info">
                    <i class="fas fa-exchange-alt"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Guests Section -->
    <div class="card" style="margin-bottom: var(--space-6);">
        <div class="card-header">
            <h3 class="card-title">Top Guests by Activity</h3>
        </div>
        <div style="overflow-x: auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Guest</th>
                        <th>Bookings</th>
                        <th>Total Spent</th>
                        <th>Last Visit</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($analytics['top_guests'] as $guest): ?>
                        <tr>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-semibold);">
                                        <?php echo htmlspecialchars($guest['name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-500);">
                                        <?php echo htmlspecialchars($guest['email'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-info">
                                    <?php echo $guest['booking_count']; ?> bookings
                                </span>
                            </td>
                            <td>
                                <span style="font-weight: var(--font-weight-semibold);">
                                    $<?php echo number_format($guest['total_spent'], 2); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($guest['last_visit']): ?>
                                    <div>
                                        <div><?php echo formatDate($guest['last_visit'], 'M d, Y'); ?></div>
                                        <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                            <?php echo formatDate($guest['last_visit'], 'h:i A'); ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span style="color: var(--gray-400);">Never</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($guest['is_vip']): ?>
                                    <span class="badge badge-warning">
                                        <i class="fas fa-star"></i> VIP
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-outline">Regular</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="../guests/view.php?id=<?php echo $guest['id']; ?>" class="btn btn-sm btn-outline">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Filter Guest History</h3>
        </div>
        <form method="GET" action="">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--space-4);">
                <div class="form-group">
                    <label for="search" class="form-label">Search</label>
                    <input type="text" id="search" name="search" class="form-input" 
                           value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" 
                           placeholder="Search by name, email, room...">
                </div>
                
                <div class="form-group">
                    <label for="filter_guest" class="form-label">Specific Guest</label>
                    <select id="filter_guest" name="filter_guest" class="form-select">
                        <option value="">All Guests</option>
                        <?php foreach ($all_guests as $guest_option): ?>
                            <option value="<?php echo $guest_option['id']; ?>" 
                                    <?php echo $filter_guest == $guest_option['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($guest_option['name'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="filter_type" class="form-label">Activity Type</label>
                    <select id="filter_type" name="filter_type" class="form-select">
                        <option value="">All Activities</option>
                        <option value="checkin" <?php echo $filter_type === 'checkin' ? 'selected' : ''; ?>>Check-ins</option>
                        <option value="checkout" <?php echo $filter_type === 'checkout' ? 'selected' : ''; ?>>Check-outs</option>
                        <option value="payment" <?php echo $filter_type === 'payment' ? 'selected' : ''; ?>>Payments</option>
                        <option value="vip_promotion" <?php echo $filter_type === 'vip_promotion' ? 'selected' : ''; ?>>VIP Guests</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="filter_date_from" class="form-label">From Date</label>
                    <input type="date" id="filter_date_from" name="filter_date_from" class="form-input" 
                           value="<?php echo htmlspecialchars($filter_date_from, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="filter_date_to" class="form-label">To Date</label>
                    <input type="date" id="filter_date_to" name="filter_date_to" class="form-input" 
                           value="<?php echo htmlspecialchars($filter_date_to, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                
                <div class="form-group" style="display: flex; align-items: end; gap: var(--space-2);">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <?php if (!empty($search) || !empty($filter_guest) || !empty($filter_type) || !empty($filter_date_from) || !empty($filter_date_to)): ?>
                        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-outline">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    
    <!-- History Timeline -->
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>Date & Time</th>
                    <th>Guest</th>
                    <th>Activity</th>
                    <th>Details</th>
                    <th>Room</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($history_records)): ?>
                    <?php foreach ($history_records as $record): ?>
                        <tr>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-semibold);">
                                        <?php echo formatDate($record['activity_date'], 'M d, Y'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-500);">
                                        <?php echo formatDate($record['activity_date'], 'h:i A'); ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-semibold); color: var(--gray-900);">
                                        <?php echo htmlspecialchars($record['guest_name'], ENT_QUOTES, 'UTF-8'); ?>
                                        <?php if ($record['is_vip']): ?>
                                            <span class="badge badge-warning" style="margin-left: var(--space-1);">VIP</span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-500);">
                                        <?php echo htmlspecialchars($record['email'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php
                                $activity_icon = '';
                                $activity_label = '';
                                $activity_class = '';
                                
                                switch ($record['activity_type']) {
                                    case 'reservation':
                                        if ($record['actual_checkin_time']) {
                                            $activity_icon = 'fas fa-sign-in-alt';
                                            $activity_label = 'Check-in';
                                            $activity_class = 'badge-success';
                                        } elseif ($record['actual_checkout_time']) {
                                            $activity_icon = 'fas fa-sign-out-alt';
                                            $activity_label = 'Check-out';
                                            $activity_class = 'badge-info';
                                        } else {
                                            $activity_icon = 'fas fa-calendar-plus';
                                            $activity_label = 'Reservation';
                                            $activity_class = 'badge-primary';
                                        }
                                        break;
                                    case 'payment':
                                        $activity_icon = 'fas fa-credit-card';
                                        $activity_label = 'Payment';
                                        $activity_class = 'badge-success';
                                        break;
                                }
                                ?>
                                <span class="badge <?php echo $activity_class; ?>">
                                    <i class="<?php echo $activity_icon; ?>"></i>
                                    <?php echo $activity_label; ?>
                                </span>
                            </td>
                            <td>
                                <div>
                                    <?php if ($record['activity_type'] === 'reservation'): ?>
                                        <div style="font-size: var(--font-size-sm);">
                                            <?php echo formatDate($record['check_in'], 'M d'); ?> - 
                                            <?php echo formatDate($record['check_out'], 'M d, Y'); ?>
                                        </div>
                                        <?php if ($record['special_requests']): ?>
                                            <div style="font-size: var(--font-size-xs); color: var(--gray-600);">
                                                Special: <?php echo htmlspecialchars(substr($record['special_requests'], 0, 50), ENT_QUOTES, 'UTF-8'); ?>
                                                <?php if (strlen($record['special_requests']) > 50) echo '...'; ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php elseif ($record['activity_type'] === 'payment'): ?>
                                        <div style="font-size: var(--font-size-sm);">
                                            Method: <?php echo htmlspecialchars($record['payment_method'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-semibold);">
                                        #<?php echo htmlspecialchars($record['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <?php if ($record['room_type']): ?>
                                        <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                            <?php echo htmlspecialchars($record['room_type'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($record['activity_type'] === 'payment' && $record['payment_amount']): ?>
                                    <span style="font-weight: var(--font-weight-semibold); color: var(--success);">
                                        $<?php echo number_format($record['payment_amount'], 2); ?>
                                    </span>
                                <?php elseif ($record['total_amount']): ?>
                                    <span style="font-weight: var(--font-weight-semibold);">
                                        $<?php echo number_format($record['total_amount'], 2); ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color: var(--gray-400);">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $status_class = '';
                                switch (strtolower($record['activity_status'])) {
                                    case 'confirmed':
                                    case 'paid':
                                    case 'completed':
                                        $status_class = 'badge-success';
                                        break;
                                    case 'pending':
                                        $status_class = 'badge-warning';
                                        break;
                                    case 'cancelled':
                                    case 'failed':
                                        $status_class = 'badge-danger';
                                        break;
                                    default:
                                        $status_class = 'badge-outline';
                                }
                                ?>
                                <span class="badge <?php echo $status_class; ?>">
                                    <?php echo htmlspecialchars($record['activity_status'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: var(--space-2);">
                                    <?php if ($record['activity_type'] === 'reservation'): ?>
                                        <a href="../reservations/view.php?id=<?php echo $record['activity_id']; ?>" 
                                           class="btn btn-sm btn-outline" title="View Reservation">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    <?php elseif ($record['activity_type'] === 'payment'): ?>
                                        <a href="../payments/view.php?id=<?php echo $record['activity_id']; ?>" 
                                           class="btn btn-sm btn-outline" title="View Payment">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    <?php endif; ?>
                                    <a href="../guests/view.php?id=<?php echo $record['guest_id']; ?>" 
                                       class="btn btn-sm btn-primary" title="View Guest Profile">
                                        <i class="fas fa-user"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: var(--space-16); color: var(--gray-500);">
                            <i class="fas fa-history" style="font-size: var(--font-size-3xl); margin-bottom: var(--space-4); opacity: 0.5;"></i>
                            <div style="font-size: var(--font-size-lg); margin-bottom: var(--space-2);">No history found</div>
                            <div>Try adjusting your search criteria or check back later</div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_records > $limit): ?>
        <div style="margin-top: var(--space-6); text-align: center;">
            <?php
            $total_pages = ceil($total_records / $limit);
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
                Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $total_records); ?> of <?php echo $total_records; ?> records
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- JavaScript -->
<script>
function exportHistory() {
    // Get current filters
    const params = new URLSearchParams(window.location.search);
    params.set('export', 'csv');
    
    // Create download link
    const exportUrl = window.location.pathname + '?' + params.toString();
    window.open(exportUrl, '_blank');
}

function refreshAnalytics() {
    window.location.reload();
}

// Auto-refresh every 5 minutes
setTimeout(() => {
    window.location.reload();
}, 300000);
</script>

<?php include '../../includes/footer.php'; ?>
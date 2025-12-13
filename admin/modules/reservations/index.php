<?php
/**
 * Reservations Management Page
 * 
 * Complete reservation management with flat design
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
$page_title = 'Reservations Management';
$page_subtitle = 'Manage hotel bookings and reservations';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$reservations = [];
$total_reservations = 0;
$search = '';
$filter_status = '';
$date_from = '';
$date_to = '';

// Handle search and filters
if (isset($_GET['search'])) {
    $search = sanitize($_GET['search']);
}

if (isset($_GET['filter_status'])) {
    $filter_status = sanitize($_GET['filter_status']);
}

if (isset($_GET['date_from'])) {
    $date_from = sanitize($_GET['date_from']);
}

if (isset($_GET['date_to'])) {
    $date_to = sanitize($_GET['date_to']);
}

// Handle reservation status update
if (isset($_POST['update_status'])) {
    $reservation_id = intval($_POST['reservation_id']);
    $new_status = sanitize($_POST['status']);
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (verifyCSRFToken($csrf_token)) {
        $update_stmt = $conn->prepare("UPDATE reservations SET status = ? WHERE id = ?");
        $update_stmt->bind_param("si", $new_status, $reservation_id);
        
        if ($update_stmt->execute()) {
            // Update room status based on reservation status
            if ($new_status === 'Checked-In') {
                $room_update = $conn->prepare("UPDATE rooms SET status = 'Occupied' WHERE id = (SELECT room_id FROM reservations WHERE id = ?)");
                $room_update->bind_param("i", $reservation_id);
                $room_update->execute();
                $room_update->close();
            } elseif ($new_status === 'Checked-Out' || $new_status === 'Cancelled') {
                $room_update = $conn->prepare("UPDATE rooms SET status = 'Available' WHERE id = (SELECT room_id FROM reservations WHERE id = ?)");
                $room_update->bind_param("i", $reservation_id);
                $room_update->execute();
                $room_update->close();
            }
            
            setFlashMessage("Reservation status updated successfully!", 'success');
        } else {
            setFlashMessage("Failed to update reservation status.", 'error');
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
    $where_conditions[] = "(g.first_name LIKE ? OR g.last_name LIKE ? OR g.email LIKE ? OR rm.room_number LIKE ?)";
    $search_term = "%{$search}%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
    $param_types .= 'ssss';
}

if (!empty($filter_status)) {
    $where_conditions[] = "r.status = ?";
    $params[] = $filter_status;
    $param_types .= 's';
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(r.check_in_date) >= ?";
    $params[] = $date_from;
    $param_types .= 's';
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(r.check_out_date) <= ?";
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
    FROM reservations r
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
    $total_reservations = $count_result->fetch_assoc()['total'];
    $count_stmt->close();
} else {
    $count_result = $conn->query($count_query);
    $total_reservations = $count_result->fetch_assoc()['total'];
}

// Get reservations with pagination
$reservations_query = "
    SELECT r.*, 
           CONCAT(g.first_name, ' ', g.last_name) as guest_name,
           g.email as guest_email,
           g.phone as guest_phone,
           rm.room_number,
           rt.type_name as room_type,
           rm.price_per_night,
           DATEDIFF(r.check_out_date, r.check_in_date) as nights,
           COALESCE(SUM(p.amount), 0) as paid_amount
    FROM reservations r
    LEFT JOIN guests g ON r.guest_id = g.id
    LEFT JOIN rooms rm ON r.room_id = rm.id
    LEFT JOIN room_types rt ON rm.room_type_id = rt.id
    LEFT JOIN payments p ON r.id = p.reservation_id AND p.status != 'Refunded'
    {$where_clause}
    GROUP BY r.id, g.first_name, g.last_name, g.email, g.phone, rm.room_number, rt.type_name, rm.price_per_night
    ORDER BY 
        CASE r.status 
            WHEN 'Checked-In' THEN 1
            WHEN 'Confirmed' THEN 2
            WHEN 'Pending' THEN 3
            WHEN 'Checked-Out' THEN 4
            WHEN 'Cancelled' THEN 5
            ELSE 6
        END,
        r.check_in_date DESC
    LIMIT {$limit} OFFSET {$offset}
";

if (!empty($params)) {
    $reservations_stmt = $conn->prepare($reservations_query);
    if (!empty($param_types)) {
        $reservations_stmt->bind_param($param_types, ...$params);
    }
    $reservations_stmt->execute();
    $reservations_result = $reservations_stmt->get_result();
    $reservations = $reservations_result->fetch_all(MYSQLI_ASSOC);
    $reservations_stmt->close();
} else {
    $reservations_result = $conn->query($reservations_query);
    $reservations = $reservations_result->fetch_all(MYSQLI_ASSOC);
}

// Get reservation statistics
$reservation_stats = $conn->query("
    SELECT 
        COUNT(*) as total_reservations,
        SUM(CASE WHEN status = 'Confirmed' THEN 1 ELSE 0 END) as confirmed_reservations,
        SUM(CASE WHEN status = 'Checked-In' THEN 1 ELSE 0 END) as checked_in_reservations,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_reservations,
        SUM(CASE WHEN DATE(check_in_date) = CURDATE() THEN 1 ELSE 0 END) as arrivals_today,
        SUM(CASE WHEN DATE(check_out_date) = CURDATE() THEN 1 ELSE 0 END) as departures_today
    FROM reservations
")->fetch_assoc();

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> New Reservation
        </a>
        <a href="calendar.php" class="btn btn-outline">
            <i class="fas fa-calendar"></i> Calendar View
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
    <!-- Reservation Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo $reservation_stats['checked_in_reservations']; ?></div>
                    <div class="stat-label">Currently Staying</div>
                </div>
                <div class="stat-icon success">
                    <i class="fas fa-user-check"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo $reservation_stats['confirmed_reservations']; ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
                <div class="stat-icon primary">
                    <i class="fas fa-calendar-check"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo $reservation_stats['arrivals_today']; ?></div>
                    <div class="stat-label">Arrivals Today</div>
                </div>
                <div class="stat-icon info">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo $reservation_stats['departures_today']; ?></div>
                    <div class="stat-label">Departures Today</div>
                </div>
                <div class="stat-icon warning">
                    <i class="fas fa-sign-out-alt"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Search and Filters -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Search & Filter Reservations</h3>
        </div>
        <form method="GET" action="">
            <div style="display: grid; grid-template-columns: 2fr 1fr 1fr 1fr auto; gap: var(--space-4); align-items: end;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="search" class="form-label">Search</label>
                    <input type="text" id="search" name="search" class="form-input" 
                           value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" 
                           placeholder="Search by guest name, email, or room...">
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="filter_status" class="form-label">Status</label>
                    <select id="filter_status" name="filter_status" class="form-select">
                        <option value="">All Status</option>
                        <option value="Pending" <?php echo $filter_status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Confirmed" <?php echo $filter_status === 'Confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="Checked-In" <?php echo $filter_status === 'Checked-In' ? 'selected' : ''; ?>>Checked-In</option>
                        <option value="Checked-Out" <?php echo $filter_status === 'Checked-Out' ? 'selected' : ''; ?>>Checked-Out</option>
                        <option value="Cancelled" <?php echo $filter_status === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="date_from" class="form-label">Check-in From</label>
                    <input type="date" id="date_from" name="date_from" class="form-input" 
                           value="<?php echo htmlspecialchars($date_from, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="date_to" class="form-label">Check-out To</label>
                    <input type="date" id="date_to" name="date_to" class="form-input" 
                           value="<?php echo htmlspecialchars($date_to, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                
                <div style="display: flex; gap: var(--space-2);">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <?php if (!empty($search) || !empty($filter_status) || !empty($date_from) || !empty($date_to)): ?>
                        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-outline">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Reservations Table -->
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>Reservation ID</th>
                    <th>Guest & Contact</th>
                    <th>Room Details</th>
                    <th>Dates & Duration</th>
                    <th>Amount & Payment</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($reservations)): ?>
                    <?php foreach ($reservations as $reservation): ?>
                        <tr>
                            <td>
                                <div style="font-weight: var(--font-weight-semibold); color: var(--gray-900);">
                                    #<?php echo $reservation['id']; ?>
                                </div>
                                <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                    <?php echo formatDate($reservation['created_at'], 'M d, Y'); ?>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-medium); color: var(--gray-900);">
                                        <?php echo htmlspecialchars($reservation['guest_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                        <?php echo htmlspecialchars($reservation['guest_email'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                        <?php echo htmlspecialchars($reservation['guest_phone'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-medium); color: var(--gray-900);">
                                        Room <?php echo htmlspecialchars($reservation['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                        <?php echo htmlspecialchars($reservation['room_type'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                        ₱<?php echo number_format($reservation['price_per_night'], 2); ?>/night
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-900);">
                                        <strong>Check-in:</strong> <?php echo formatDate($reservation['check_in_date'], 'M d, Y'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-900);">
                                        <strong>Check-out:</strong> <?php echo formatDate($reservation['check_out_date'], 'M d, Y'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                        <?php echo $reservation['nights']; ?> night(s)
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div style="font-size: var(--font-size-lg); font-weight: var(--font-weight-semibold); color: var(--gray-900);">
                                        ₱<?php echo number_format($reservation['total_amount'], 2); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--success);">
                                        Paid: ₱<?php echo number_format($reservation['paid_amount'], 2); ?>
                                    </div>
                                    <?php 
                                    $remaining = $reservation['total_amount'] - $reservation['paid_amount'];
                                    if ($remaining > 0): 
                                    ?>
                                        <div style="font-size: var(--font-size-sm); color: var(--warning);">
                                            Balance: ₱<?php echo number_format($remaining, 2); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php
                                $status_classes = [
                                    'Confirmed' => 'badge-primary',
                                    'Checked-In' => 'badge-success',
                                    'Checked-Out' => 'badge-info',
                                    'Pending' => 'badge-warning',
                                    'Cancelled' => 'badge-danger'
                                ];
                                $badge_class = $status_classes[$reservation['status']] ?? 'badge-outline';
                                ?>
                                <span class="badge <?php echo $badge_class; ?>">
                                    <?php echo htmlspecialchars($reservation['status'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: var(--space-2);">
                                    <!-- Action buttons -->
                                    <div style="display: flex; gap: var(--space-2);">
                                        <a href="view.php?id=<?php echo $reservation['id']; ?>" class="btn btn-xs btn-outline" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit.php?id=<?php echo $reservation['id']; ?>" class="btn btn-xs btn-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="../payments/add.php?reservation_id=<?php echo $reservation['id']; ?>" class="btn btn-xs btn-success" title="Add Payment">
                                            <i class="fas fa-credit-card"></i>
                                        </a>
                                    </div>
                                    
                                    <!-- Quick status updates -->
                                    <form method="POST" action="" style="display: flex; gap: var(--space-1);">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                        <input type="hidden" name="reservation_id" value="<?php echo $reservation['id']; ?>">
                                        
                                        <?php if ($reservation['status'] === 'Pending'): ?>
                                            <button type="submit" name="update_status" value="Confirmed" 
                                                    class="btn btn-xs btn-primary" title="Confirm">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        <?php endif; ?>
                                        
                                        <?php if ($reservation['status'] === 'Confirmed'): ?>
                                            <button type="submit" name="update_status" value="Checked-In" 
                                                    class="btn btn-xs btn-success" title="Check In">
                                                <i class="fas fa-sign-in-alt"></i>
                                            </button>
                                        <?php endif; ?>
                                        
                                        <?php if ($reservation['status'] === 'Checked-In'): ?>
                                            <button type="submit" name="update_status" value="Checked-Out" 
                                                    class="btn btn-xs btn-info" title="Check Out">
                                                <i class="fas fa-sign-out-alt"></i>
                                            </button>
                                        <?php endif; ?>
                                        
                                        <?php if (in_array($reservation['status'], ['Pending', 'Confirmed'])): ?>
                                            <button type="submit" name="update_status" value="Cancelled" 
                                                    class="btn btn-xs btn-danger" title="Cancel"
                                                    onclick="return confirm('Cancel this reservation?')">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: var(--space-16); color: var(--gray-500);">
                            <i class="fas fa-calendar" style="font-size: var(--font-size-3xl); margin-bottom: var(--space-4); opacity: 0.5;"></i>
                            <div style="font-size: var(--font-size-lg); margin-bottom: var(--space-2);">No reservations found</div>
                            <div>Try adjusting your search criteria or create your first reservation</div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_reservations > $limit): ?>
        <div style="margin-top: var(--space-6); text-align: center;">
            <?php
            $total_pages = ceil($total_reservations / $limit);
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
                Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $total_reservations); ?> of <?php echo $total_reservations; ?> reservations
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Reservations Styles and Animations -->
<style>
/* Enhanced table animations */
.table tbody tr {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.table tbody tr:hover {
    background: linear-gradient(135deg, var(--blue-50), var(--gray-50));
    transform: scale(1.01);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

/* Status badge animations */
.badge {
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
}

.badge::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
    transition: left 0.5s ease;
}

.badge:hover::before {
    left: 100%;
}

/* Button group animations */
.btn-xs {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.btn-xs:hover {
    transform: scale(1.15) translateY(-2px);
}

/* Search animation */
.form-input:focus {
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    border-color: var(--primary);
}

/* Payment progress bars */
.payment-progress {
    height: 4px;
    background: var(--gray-200);
    border-radius: var(--radius-full);
    margin-top: var(--space-1);
    overflow: hidden;
}

.payment-progress-bar {
    height: 100%;
    border-radius: var(--radius-full);
    transition: width 1.5s ease-out;
}
</style>

<!-- Reservations JavaScript -->
<script src="../../assets/js/animations.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize reservation animations
    function initReservationAnimations() {
        // Animate table rows with staggered entrance
        const tableRows = document.querySelectorAll('.table tbody tr');
        tableRows.forEach((row, index) => {
            row.style.opacity = '0';
            row.style.transform = 'translateX(-50px)';
            
            setTimeout(() => {
                row.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
                row.style.opacity = '1';
                row.style.transform = 'translateX(0)';
            }, index * 100);
        });

        // Add hover effects for reservation details
        tableRows.forEach(row => {
            row.addEventListener('mouseenter', function() {
                // Animate action buttons
                const actionButtons = this.querySelectorAll('.btn-xs');
                actionButtons.forEach((btn, index) => {
                    setTimeout(() => {
                        btn.style.transform = 'scale(1.15) translateY(-2px)';
                    }, index * 50);
                });
            });

            row.addEventListener('mouseleave', function() {
                // Reset action buttons
                const actionButtons = this.querySelectorAll('.btn-xs');
                actionButtons.forEach(btn => {
                    btn.style.transform = 'scale(1) translateY(0)';
                });
            });
        });
    }

    // Status update animations
    function initStatusUpdateAnimations() {
        const statusButtons = document.querySelectorAll('button[name="update_status"]');
        
        statusButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                const row = this.closest('tr');
                const newStatus = this.value;
                
                // Show loading animation
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                this.disabled = true;
                
                // Animate the entire row
                row.style.background = 'linear-gradient(135deg, var(--warning-light), var(--white))';
                
                // Simulate processing and update status
                setTimeout(() => {
                    updateStatusBadge(row, newStatus);
                    
                    // Success animation
                    row.style.background = 'linear-gradient(135deg, var(--success-light), var(--white))';
                    
                    setTimeout(() => {
                        row.style.background = '';
                    }, 1000);
                }, 1500);
            });
        });
    }

    // Update status badge with smooth transition
    function updateStatusBadge(row, newStatus) {
        const statusBadge = row.querySelector('.badge');
        if (statusBadge) {
            statusBadge.style.transform = 'scale(0) rotate(180deg)';
            
            setTimeout(() => {
                statusBadge.textContent = newStatus;
                statusBadge.className = 'badge ' + getStatusBadgeClass(newStatus);
                statusBadge.style.transform = 'scale(1) rotate(0deg)';
            }, 300);
        }
    }

    // Helper function for status badge classes
    function getStatusBadgeClass(status) {
        const statusClasses = {
            'Confirmed': 'badge-primary',
            'Checked-In': 'badge-success',
            'Checked-Out': 'badge-info',
            'Pending': 'badge-warning',
            'Cancelled': 'badge-danger'
        };
        return statusClasses[status] || 'badge-outline';
    }

    // Payment indicator animation
    function initPaymentIndicators() {
        document.querySelectorAll('tr').forEach(row => {
            const amountCell = row.querySelector('td:nth-child(5)');
            if (amountCell) {
                const paidText = amountCell.textContent.match(/Paid: ₱([\d,]+\.?\d*)/);
                const totalText = amountCell.textContent.match(/₱([\d,]+\.?\d*)/);
                
                if (paidText && totalText) {
                    const paidAmount = parseFloat(paidText[1].replace(/,/g, ''));
                    const totalAmount = parseFloat(totalText[1].replace(/,/g, ''));
                    const percentage = (paidAmount / totalAmount) * 100;
                    
                    const progressBar = document.createElement('div');
                    progressBar.className = 'payment-progress';
                    progressBar.innerHTML = `<div class="payment-progress-bar" style="width: 0%"></div>`;
                    
                    amountCell.appendChild(progressBar);
                    
                    // Animate progress bar
                    setTimeout(() => {
                        const bar = progressBar.querySelector('.payment-progress-bar');
                        bar.style.width = Math.min(percentage, 100) + '%';
                        
                        // Color based on percentage
                        if (percentage >= 100) {
                            bar.style.background = 'var(--success)';
                        } else if (percentage >= 50) {
                            bar.style.background = 'var(--warning)';
                        } else {
                            bar.style.background = 'var(--danger)';
                        }
                    }, 500);
                }
            }
        });
    }

    // Search and filter animations
    function initSearchAnimations() {
        const searchInputs = document.querySelectorAll('.form-input, .form-select');
        
        searchInputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.style.transform = 'scale(1.02)';
                this.parentElement.style.transform = 'translateY(-2px)';
            });
            
            input.addEventListener('blur', function() {
                this.style.transform = 'scale(1)';
                this.parentElement.style.transform = 'translateY(0)';
            });
        });
    }

    // Initialize all animations
    setTimeout(() => initReservationAnimations(), 200);
    initStatusUpdateAnimations();
    initSearchAnimations();
    setTimeout(() => initPaymentIndicators(), 1000);

    // Add floating animation to stat cards
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
        card.style.animation = `float 3s ease-in-out infinite ${index * 0.5}s`;
    });
});

// Add floating animation keyframes
const floatKeyframes = `
<style>
@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-3px); }
}
</style>
`;
document.head.insertAdjacentHTML('beforeend', floatKeyframes);
</script>

<?php include '../../includes/footer.php'; ?>
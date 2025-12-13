<?php
/**
 * Hotel Management Dashboard
 * 
 * Main dashboard with statistics and overview
 * Organized for hotel_management_system database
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
$page_title = 'Dashboard';
$page_subtitle = 'Hotel Management System Overview & Key Metrics';
$page_css = [];

// Initialize statistics array
$stats = [];
$errors = [];

// Initialize all variables with default values to prevent undefined variable errors
$room_stats = [
    'total_rooms' => 0, 'available_rooms' => 0, 'occupied_rooms' => 0, 
    'maintenance_rooms' => 0, 'reserved_rooms' => 0, 'out_of_order_rooms' => 0
];

$guest_stats = [
    'total_guests' => 0, 'new_guests_today' => 0, 'new_guests_week' => 0, 'vip_guests' => 0
];

$reservation_stats = [
    'total_reservations' => 0, 'confirmed_reservations' => 0, 'checked_in_reservations' => 0,
    'completed_reservations' => 0, 'pending_reservations' => 0, 'cancelled_reservations' => 0,
    'new_reservations_today' => 0, 'checking_in_today' => 0, 'checking_out_today' => 0
];

$payment_stats = [
    'today_revenue' => 0, 'week_revenue' => 0, 'month_revenue' => 0,
    'pending_payments' => 0, 'completed_payments' => 0, 'today_transactions' => 0
];

$recent_reservations = [];
$recent_payments = [];

try {
    // =====================================================
    // ROOM STATISTICS
    // =====================================================
    $room_query = @$conn->query("
        SELECT 
            COUNT(*) as total_rooms,
            SUM(CASE WHEN status = 'Available' THEN 1 ELSE 0 END) as available_rooms,
            SUM(CASE WHEN status = 'Occupied' THEN 1 ELSE 0 END) as occupied_rooms,
            SUM(CASE WHEN status = 'Maintenance' THEN 1 ELSE 0 END) as maintenance_rooms,
            SUM(CASE WHEN status = 'Reserved' THEN 1 ELSE 0 END) as reserved_rooms,
            SUM(CASE WHEN status = 'Out of Order' THEN 1 ELSE 0 END) as out_of_order_rooms
        FROM rooms
    ");
    
    if ($room_query) {
        $room_stats = $room_query->fetch_assoc();
    }

    // =====================================================
    // GUEST STATISTICS  
    // =====================================================
    $guest_query = @$conn->query("
        SELECT 
            COUNT(*) as total_guests,
            COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as new_guests_today,
            COUNT(CASE WHEN DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) THEN 1 END) as new_guests_week,
            COUNT(CASE WHEN is_vip = 1 THEN 1 END) as vip_guests
        FROM guests
    ");
    
    if ($guest_query) {
        $guest_stats = $guest_query->fetch_assoc();
    }

    // =====================================================
    // RESERVATION STATISTICS
    // =====================================================
    $reservation_query = @$conn->query("
        SELECT 
            COUNT(*) as total_reservations,
            SUM(CASE WHEN status = 'Confirmed' THEN 1 ELSE 0 END) as confirmed_reservations,
            SUM(CASE WHEN status = 'Checked-In' THEN 1 ELSE 0 END) as checked_in_reservations,
            SUM(CASE WHEN status = 'Checked-Out' THEN 1 ELSE 0 END) as completed_reservations,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_reservations,
            SUM(CASE WHEN status = 'Cancelled' THEN 1 ELSE 0 END) as cancelled_reservations,
            SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as new_reservations_today,
            SUM(CASE WHEN check_in_date = CURDATE() THEN 1 ELSE 0 END) as checking_in_today,
            SUM(CASE WHEN check_out_date = CURDATE() THEN 1 ELSE 0 END) as checking_out_today
        FROM reservations
    ");
    
    if ($reservation_query) {
        $reservation_stats = $reservation_query->fetch_assoc();
    }

    // =====================================================
    // PAYMENT & REVENUE STATISTICS
    // =====================================================
    $payment_query = @$conn->query("
        SELECT 
            COALESCE(SUM(CASE WHEN DATE(payment_date) = CURDATE() AND status = 'Completed' THEN amount ELSE 0 END), 0) as today_revenue,
            COALESCE(SUM(CASE WHEN WEEK(payment_date) = WEEK(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE()) AND status = 'Completed' THEN amount ELSE 0 END), 0) as week_revenue,
            COALESCE(SUM(CASE WHEN MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE()) AND status = 'Completed' THEN amount ELSE 0 END), 0) as month_revenue,
            COUNT(CASE WHEN status = 'Pending' THEN 1 END) as pending_payments,
            COUNT(CASE WHEN status = 'Completed' THEN 1 END) as completed_payments,
            COUNT(CASE WHEN DATE(payment_date) = CURDATE() THEN 1 END) as today_transactions
        FROM payments
    ");
    
    if ($payment_query) {
        $payment_stats = $payment_query->fetch_assoc();
    }

    // =====================================================
    // RECENT ACTIVITIES - RESERVATIONS
    // =====================================================
    $recent_res_query = @$conn->query("
        SELECT r.*, 
               CONCAT(g.first_name, ' ', g.last_name) as guest_name,
               rm.room_number,
               rt.type_name as room_type,
               r.total_amount
        FROM reservations r
        LEFT JOIN guests g ON r.guest_id = g.id
        LEFT JOIN rooms rm ON r.room_id = rm.id
        LEFT JOIN room_types rt ON rm.room_type_id = rt.id
        ORDER BY r.created_at DESC
        LIMIT 5
    ");
    
    if ($recent_res_query) {
        $recent_reservations = $recent_res_query->fetch_all(MYSQLI_ASSOC);
    }

    // =====================================================
    // RECENT ACTIVITIES - PAYMENTS
    // =====================================================
    $recent_pay_query = @$conn->query("
        SELECT p.*, 
               CONCAT(g.first_name, ' ', g.last_name) as guest_name,
               rm.room_number,
               r.reservation_number
        FROM payments p
        LEFT JOIN reservations r ON p.reservation_id = r.id
        LEFT JOIN guests g ON r.guest_id = g.id
        LEFT JOIN rooms rm ON r.room_id = rm.id
        ORDER BY p.payment_date DESC
        LIMIT 5
    ");
    
    if ($recent_pay_query) {
        $recent_payments = $recent_pay_query->fetch_all(MYSQLI_ASSOC);
    }

} catch (Exception $e) {
    // Log error and show user-friendly message
    error_log("Dashboard Error: " . $e->getMessage());
    $errors[] = "Some dashboard data could not be loaded. Please check if all required tables exist.";
}

// Check if database tables are missing
if ($room_stats['total_rooms'] == 0 && $guest_stats['total_guests'] == 0 && $reservation_stats['total_reservations'] == 0) {
    // Check if this is because tables don't exist
    $table_check = @$conn->query("SHOW TABLES");
    if (!$table_check || $table_check->num_rows == 0) {
        $errors[] = "Database tables are not set up. Please import the hotel_management_system.sql file into your database.";
    }
}

// Calculate occupancy rate
$occupancy_rate = $room_stats['total_rooms'] > 0 ? 
    round(($room_stats['occupied_rooms'] / $room_stats['total_rooms']) * 100, 1) : 0;

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <a href="../reservations/add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> New Reservation
        </a>
        <a href="../guests/add.php" class="btn btn-outline">
            <i class="fas fa-user-plus"></i> Add Guest
        </a>
    </div>
';

// Include header
include '../../includes/header.php';
?>

<!-- Page Content -->
<div style="padding: var(--space-8);">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-warning" style="margin-bottom: var(--space-6);">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
                <?php foreach ($errors as $error): ?>
                    <div><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Statistics Grid -->
    <div class="stats-grid">
        <!-- Room Statistics -->
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($room_stats['total_rooms']); ?></div>
                    <div class="stat-label">Total Rooms</div>
                </div>
                <div class="stat-icon primary">
                    <i class="fas fa-bed"></i>
                </div>
            </div>
            <div class="stat-details">
                <div class="stat-detail">
                    <span class="badge badge-success"><?php echo number_format($room_stats['available_rooms']); ?> Available</span>
                    <span class="badge badge-danger"><?php echo number_format($room_stats['occupied_rooms']); ?> Occupied</span>
                    <span class="badge badge-warning"><?php echo number_format($room_stats['maintenance_rooms']); ?> Maintenance</span>
                </div>
                <div style="margin-top: var(--space-2); font-size: var(--font-size-sm); color: var(--gray-600);">
                    Occupancy Rate: <?php echo $occupancy_rate; ?>%
                </div>
            </div>
        </div>

        <!-- Guest Statistics -->
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($guest_stats['total_guests']); ?></div>
                    <div class="stat-label">Total Guests</div>
                </div>
                <div class="stat-icon success">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            <div class="stat-details">
                <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                    <?php echo number_format($guest_stats['new_guests_today']); ?> new today, 
                    <?php echo number_format($guest_stats['new_guests_week']); ?> this week
                </div>
                <div style="margin-top: var(--space-1);">
                    <span class="badge badge-primary"><?php echo number_format($guest_stats['vip_guests']); ?> VIP Guests</span>
                </div>
            </div>
        </div>

        <!-- Reservation Statistics -->
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($reservation_stats['checked_in_reservations']); ?></div>
                    <div class="stat-label">Active Stays</div>
                </div>
                <div class="stat-icon info">
                    <i class="fas fa-calendar-check"></i>
                </div>
            </div>
            <div class="stat-details">
                <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                    <?php echo number_format($reservation_stats['confirmed_reservations']); ?> confirmed, 
                    <?php echo number_format($reservation_stats['pending_reservations']); ?> pending
                </div>
                <div style="margin-top: var(--space-1);">
                    <span class="badge badge-info"><?php echo number_format($reservation_stats['checking_in_today']); ?> Check-ins Today</span>
                    <span class="badge badge-outline"><?php echo number_format($reservation_stats['checking_out_today']); ?> Check-outs Today</span>
                </div>
            </div>
        </div>

        <!-- Revenue Statistics -->
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value">₱<?php echo number_format($payment_stats['today_revenue'], 2); ?></div>
                    <div class="stat-label">Today's Revenue</div>
                </div>
                <div class="stat-icon warning">
                    <i class="fas fa-peso-sign"></i>
                </div>
            </div>
            <div class="stat-details">
                <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                    ₱<?php echo number_format($payment_stats['week_revenue'], 2); ?> this week<br>
                    ₱<?php echo number_format($payment_stats['month_revenue'], 2); ?> this month
                </div>
                <div style="margin-top: var(--space-1);">
                    <span class="badge badge-success"><?php echo number_format($payment_stats['today_transactions']); ?> Transactions Today</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card" style="margin-bottom: var(--space-6);">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-bolt" style="color: var(--primary); margin-right: var(--space-2);"></i>
                Quick Actions
            </h3>
            <p class="card-subtitle">Frequently used operations</p>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--space-4); padding: var(--space-4);">
            <a href="../reservations/add.php" class="quick-action-card">
                <div style="display: flex; align-items: center; gap: var(--space-3);">
                    <div style="width: 48px; height: 48px; border-radius: var(--radius-lg); background: var(--primary); color: var(--white); display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-calendar-plus" style="font-size: var(--font-size-xl);"></i>
                    </div>
                    <div>
                        <div style="font-weight: var(--font-weight-semibold); color: var(--gray-900);">New Reservation</div>
                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">Create new booking</div>
                    </div>
                </div>
            </a>

            <a href="../guests/add.php" class="quick-action-card">
                <div style="display: flex; align-items: center; gap: var(--space-3);">
                    <div style="width: 48px; height: 48px; border-radius: var(--radius-lg); background: var(--success); color: var(--white); display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-user-plus" style="font-size: var(--font-size-xl);"></i>
                    </div>
                    <div>
                        <div style="font-weight: var(--font-weight-semibold); color: var(--gray-900);">Add Guest</div>
                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">Register new guest</div>
                    </div>
                </div>
            </a>

            <a href="../payments/add.php" class="quick-action-card">
                <div style="display: flex; align-items: center; gap: var(--space-3);">
                    <div style="width: 48px; height: 48px; border-radius: var(--radius-lg); background: var(--warning); color: var(--white); display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-credit-card" style="font-size: var(--font-size-xl);"></i>
                    </div>
                    <div>
                        <div style="font-weight: var(--font-weight-semibold); color: var(--gray-900);">Process Payment</div>
                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">Record payment</div>
                    </div>
                </div>
            </a>

            <a href="../rooms/add.php" class="quick-action-card">
                <div style="display: flex; align-items: center; gap: var(--space-3);">
                    <div style="width: 48px; height: 48px; border-radius: var(--radius-lg); background: var(--info); color: var(--white); display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-door-open" style="font-size: var(--font-size-xl);"></i>
                    </div>
                    <div>
                        <div style="font-weight: var(--font-weight-semibold); color: var(--gray-900);">Add Room</div>
                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">Register new room</div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Recent Activities -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6);">
        <!-- Recent Reservations -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Recent Reservations</h3>
                <a href="../reservations/" class="btn btn-sm btn-outline">View All</a>
            </div>
            <div class="activity-list">
                <?php if (!empty($recent_reservations)): ?>
                    <?php foreach ($recent_reservations as $reservation): ?>
                        <div class="activity-item">
                            <div class="activity-icon" style="background: var(--primary); color: var(--white);">
                                <i class="fas fa-calendar"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title">
                                    <?php echo htmlspecialchars($reservation['guest_name'] ?: 'Unknown Guest', ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                                <div class="activity-subtitle">
                                    Room <?php echo htmlspecialchars($reservation['room_number'] ?: 'TBD', ENT_QUOTES, 'UTF-8'); ?> - 
                                    <span class="badge badge-outline badge-<?php echo getReservationStatusClass($reservation['status']); ?>">
                                        <?php echo htmlspecialchars($reservation['status'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </div>
                                <div style="font-size: var(--font-size-xs); color: var(--gray-500); margin-top: var(--space-1);">
                                    ₱<?php echo number_format($reservation['total_amount'] ?? 0, 2); ?>
                                </div>
                            </div>
                            <div class="activity-time">
                                <?php echo formatDate($reservation['created_at'], 'M d'); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: var(--space-8); color: var(--gray-500);">
                        <i class="fas fa-calendar" style="font-size: var(--font-size-2xl); margin-bottom: var(--space-2); opacity: 0.5;"></i>
                        <div>No recent reservations</div>
                        <div style="font-size: var(--font-size-sm); margin-top: var(--space-2);">
                            <a href="../reservations/add.php" class="btn btn-sm btn-primary">Create First Reservation</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Payments -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Recent Payments</h3>
                <a href="../payments/" class="btn btn-sm btn-outline">View All</a>
            </div>
            <div class="activity-list">
                <?php if (!empty($recent_payments)): ?>
                    <?php foreach ($recent_payments as $payment): ?>
                        <div class="activity-item">
                            <div class="activity-icon" style="background: var(--success); color: var(--white);">
                                <i class="fas fa-peso-sign"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title">
                                    ₱<?php echo number_format($payment['amount'], 2); ?> from <?php echo htmlspecialchars($payment['guest_name'] ?: 'Unknown Guest', ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                                <div class="activity-subtitle">
                                    <?php echo htmlspecialchars($payment['payment_method'], ENT_QUOTES, 'UTF-8'); ?> - 
                                    Room <?php echo htmlspecialchars($payment['room_number'] ?: 'TBD', ENT_QUOTES, 'UTF-8'); ?>
                                    <span class="badge badge-outline badge-<?php echo strtolower($payment['status']); ?>">
                                        <?php echo htmlspecialchars($payment['status'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </div>
                                <?php if ($payment['reservation_number']): ?>
                                <div style="font-size: var(--font-size-xs); color: var(--gray-500); margin-top: var(--space-1);">
                                    Booking: <?php echo htmlspecialchars($payment['reservation_number'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="activity-time">
                                <?php echo formatDate($payment['payment_date'], 'M d'); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align: center; padding: var(--space-8); color: var(--gray-500);">
                        <i class="fas fa-credit-card" style="font-size: var(--font-size-2xl); margin-bottom: var(--space-2); opacity: 0.5;"></i>
                        <div>No recent payments</div>
                        <div style="font-size: var(--font-size-sm); margin-top: var(--space-2);">
                            <a href="../payments/add.php" class="btn btn-sm btn-primary">Record First Payment</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Dashboard Styles -->
<style>
.quick-action-card {
    padding: var(--space-4);
    border: 1px solid var(--gray-200);
    border-radius: var(--radius-lg);
    text-decoration: none;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    background: var(--white);
    position: relative;
    overflow: hidden;
}

.quick-action-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.5s ease;
}

.quick-action-card:hover::before {
    left: 100%;
}

.quick-action-card:hover {
    border-color: var(--primary);
    box-shadow: 0 8px 25px rgba(37, 99, 235, 0.15);
    transform: translateY(-5px) scale(1.02);
}

.stat-card {
    position: relative;
    overflow: hidden;
}

.stat-card::after {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 100px;
    height: 100px;
    background: linear-gradient(45deg, transparent 50%, rgba(255,255,255,0.1) 50%);
    border-radius: 50%;
    transform: translate(50%, -50%);
    transition: all 0.3s ease;
}

.stat-card:hover::after {
    transform: translate(30%, -30%) scale(1.2);
}

.activity-item {
    transition: all 0.3s ease;
}

.activity-item:hover {
    background: linear-gradient(135deg, var(--gray-50), var(--blue-50));
    transform: translateX(5px);
    border-radius: var(--radius-md);
}

.activity-list {
    display: flex;
    flex-direction: column;
    gap: var(--space-3);
    padding: var(--space-4);
}

.activity-item {
    display: flex;
    align-items: flex-start;
    gap: var(--space-3);
    padding: var(--space-3);
    border-radius: var(--radius-md);
    transition: background-color 0.2s ease;
}

.activity-item:hover {
    background: var(--gray-50);
}

.activity-icon {
    width: 36px;
    height: 36px;
    border-radius: var(--radius-lg);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: var(--font-size-sm);
    flex-shrink: 0;
}

.activity-content {
    flex: 1;
    min-width: 0;
}

.activity-title {
    font-weight: var(--font-weight-medium);
    color: var(--gray-900);
    font-size: var(--font-size-sm);
    margin-bottom: var(--space-1);
    word-break: break-word;
}

.activity-subtitle {
    font-size: var(--font-size-xs);
    color: var(--gray-600);
}

.activity-time {
    font-size: var(--font-size-xs);
    color: var(--gray-500);
    white-space: nowrap;
    flex-shrink: 0;
}

.alert {
    padding: var(--space-4);
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
    gap: var(--space-3);
}

.alert-warning {
    background: #fffbeb;
    border: 1px solid #fed7aa;
    color: #92400e;
}

/* Status badges */
.badge-pending { background: #fef3c7; color: #92400e; }
.badge-confirmed { background: #dbeafe; color: #1e40af; }
.badge-checked-in { background: #dcfce7; color: #166534; }
.badge-checked-out { background: #f3f4f6; color: #374151; }
.badge-cancelled { background: #fee2e2; color: #dc2626; }
.badge-completed { background: #dcfce7; color: #166534; }
.badge-failed { background: #fee2e2; color: #dc2626; }

/* Dashboard specific animations */
@keyframes pulse-glow {
    0%, 100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.4); }
    50% { box-shadow: 0 0 0 10px rgba(37, 99, 235, 0); }
}

.stat-icon {
    animation: pulse-glow 3s infinite;
}

@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-5px); }
}

.quick-action-card:nth-child(1) { animation: float 6s ease-in-out infinite; }
.quick-action-card:nth-child(2) { animation: float 6s ease-in-out infinite 1.5s; }
.quick-action-card:nth-child(3) { animation: float 6s ease-in-out infinite 3s; }
.quick-action-card:nth-child(4) { animation: float 6s ease-in-out infinite 4.5s; }
</style>

<!-- Dashboard JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Enhanced dashboard animations
    function initDashboardAnimations() {
        // Animate activity items with staggered loading
        const activityItems = document.querySelectorAll('.activity-item');
        activityItems.forEach((item, index) => {
            item.style.opacity = '0';
            item.style.transform = 'translateX(-30px)';
            
            setTimeout(() => {
                item.style.transition = 'all 0.5s cubic-bezier(0.4, 0, 0.2, 1)';
                item.style.opacity = '1';
                item.style.transform = 'translateX(0)';
            }, index * 100);
        });

        // Add interactive hover effects to stat cards
        document.querySelectorAll('.stat-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                const icon = this.querySelector('.stat-icon i');
                if (icon) {
                    icon.style.transform = 'rotate(360deg)';
                    icon.style.transition = 'transform 0.6s ease';
                }
            });
            
            card.addEventListener('mouseleave', function() {
                const icon = this.querySelector('.stat-icon i');
                if (icon) {
                    icon.style.transform = 'rotate(0deg)';
                }
            });
        });
    }

    // Add click animations to quick action cards
    document.querySelectorAll('.quick-action-card').forEach(card => {
        card.addEventListener('click', function(e) {
            const ripple = document.createElement('div');
            const rect = this.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height);
            const x = e.clientX - rect.left - size / 2;
            const y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            ripple.style.position = 'absolute';
            ripple.style.borderRadius = '50%';
            ripple.style.background = 'rgba(37, 99, 235, 0.3)';
            ripple.style.transform = 'scale(0)';
            ripple.style.animation = 'ripple-animation 0.6s linear';
            ripple.style.pointerEvents = 'none';
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });

    // Initialize all dashboard animations
    initDashboardAnimations();
});

// Add CSS for ripple animation
const style = document.createElement('style');
style.textContent = `
    @keyframes ripple-animation {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
</script>

<?php include '../../includes/footer.php'; ?>
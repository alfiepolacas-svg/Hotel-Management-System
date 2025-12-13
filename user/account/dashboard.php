<?php
/**
 * Guest Dashboard
 * 
 * Main dashboard for logged-in guests
 */

// Define access constant
define('USER_ACCESS', true);

// Load configuration
require_once '../config/constants.php';
require_once '../config/database.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['guest_id'])) {
    header('Location: ../auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit();
}

$guest_id = $_SESSION['guest_id'];
$guest_stats = [];
$recent_bookings = [];
$upcoming_bookings = [];

try {
    // Get guest statistics
    $stats_query = "
        SELECT 
            COUNT(*) as total_bookings,
            COUNT(CASE WHEN status = 'Confirmed' THEN 1 END) as confirmed_bookings,
            COUNT(CASE WHEN check_in_date > NOW() THEN 1 END) as upcoming_bookings,
            SUM(CASE WHEN status = 'Confirmed' THEN total_amount ELSE 0 END) as total_spent
        FROM bookings 
        WHERE guest_email = ?
    ";
    
    $stats_stmt = $conn->prepare($stats_query);
    $stats_stmt->bind_param("s", $_SESSION['guest_email']);
    $stats_stmt->execute();
    $guest_stats = $stats_stmt->get_result()->fetch_assoc();
    
    // Get recent bookings
    $recent_stmt = $conn->prepare("
        SELECT b.*, r.room_number, rt.type_name 
        FROM bookings b
        LEFT JOIN rooms r ON b.room_id = r.id
        LEFT JOIN room_types rt ON r.room_type_id = rt.id
        WHERE b.guest_email = ?
        ORDER BY b.created_at DESC
        LIMIT 5
    ");
    $recent_stmt->bind_param("s", $_SESSION['guest_email']);
    $recent_stmt->execute();
    $recent_result = $recent_stmt->get_result();
    
    while ($booking = $recent_result->fetch_assoc()) {
        $recent_bookings[] = $booking;
    }
    
    // Get upcoming bookings
    $upcoming_stmt = $conn->prepare("
        SELECT b.*, r.room_number, rt.type_name 
        FROM bookings b
        LEFT JOIN rooms r ON b.room_id = r.id
        LEFT JOIN room_types rt ON r.room_type_id = rt.id
        WHERE b.guest_email = ? AND b.check_in_date > NOW() AND b.status = 'Confirmed'
        ORDER BY b.check_in_date ASC
        LIMIT 3
    ");
    $upcoming_stmt->bind_param("s", $_SESSION['guest_email']);
    $upcoming_stmt->execute();
    $upcoming_result = $upcoming_stmt->get_result();
    
    while ($booking = $upcoming_result->fetch_assoc()) {
        $upcoming_bookings[] = $booking;
    }
    
} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
}

// Page configuration
$page_title = 'Guest Dashboard';
$page_description = 'Manage your bookings and account information';
$active_page = 'dashboard';

// Include header
include '../includes/header.php';
?>

<!-- Dashboard Header -->
<section class="dashboard-header">
    <div class="container">
        <div class="header-content">
            <div class="welcome-message">
                <h1>Welcome back, <?php echo htmlspecialchars(explode(' ', $_SESSION['guest_name'])[0]); ?>!</h1>
                <p>Manage your reservations and account information from your personal dashboard.</p>
            </div>
            
            <div class="quick-actions">
                <a href="../rooms/" class="btn btn-primary">
                    <i class="fas fa-plus"></i> New Booking
                </a>
                <a href="profile.php" class="btn btn-outline-primary">
                    <i class="fas fa-user"></i> Edit Profile
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Dashboard Stats -->
<section class="dashboard-stats">
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($guest_stats['total_bookings'] ?? 0); ?></div>
                    <div class="stat-label">Total Bookings</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($guest_stats['upcoming_bookings'] ?? 0); ?></div>
                    <div class="stat-label">Upcoming Stays</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($guest_stats['confirmed_bookings'] ?? 0); ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo CURRENCY . number_format($guest_stats['total_spent'] ?? 0, 0); ?></div>
                    <div class="stat-label">Total Spent</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Dashboard Content -->
<section class="dashboard-content">
    <div class="container">
        <div class="dashboard-grid">
            <!-- Left Column -->
            <div class="main-content">
                <!-- Upcoming Bookings -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>Upcoming Bookings</h2>
                        <a href="bookings.php" class="view-all-link">View All</a>
                    </div>
                    
                    <?php if (!empty($upcoming_bookings)): ?>
                        <div class="bookings-list">
                            <?php foreach ($upcoming_bookings as $booking): ?>
                                <div class="booking-card upcoming">
                                    <div class="booking-info">
                                        <div class="booking-header">
                                            <h4>Room <?php echo htmlspecialchars($booking['room_number'] ?? 'N/A'); ?></h4>
                                            <span class="booking-status status-<?php echo strtolower($booking['status']); ?>">
                                                <?php echo htmlspecialchars($booking['status']); ?>
                                            </span>
                                        </div>
                                        <p class="room-type"><?php echo htmlspecialchars($booking['type_name'] ?? 'Room'); ?></p>
                                        <div class="booking-dates">
                                            <div class="date-item">
                                                <i class="fas fa-calendar"></i>
                                                <span><?php echo date('M j, Y', strtotime($booking['check_in_date'])); ?> - <?php echo date('M j, Y', strtotime($booking['check_out_date'])); ?></span>
                                            </div>
                                            <div class="date-item">
                                                <i class="fas fa-users"></i>
                                                <span><?php echo $booking['guests']; ?> <?php echo $booking['guests'] == 1 ? 'Guest' : 'Guests'; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="booking-actions">
                                        <div class="booking-amount"><?php echo CURRENCY . number_format($booking['total_amount'], 2); ?></div>
                                        <a href="booking-details.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-outline-primary">View Details</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <h3>No Upcoming Bookings</h3>
                            <p>You don't have any confirmed bookings coming up.</p>
                            <a href="../rooms/" class="btn btn-primary">Browse Rooms</a>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Recent Bookings -->
                <div class="dashboard-section">
                    <div class="section-header">
                        <h2>Recent Activity</h2>
                        <a href="bookings.php" class="view-all-link">View All</a>
                    </div>
                    
                    <?php if (!empty($recent_bookings)): ?>
                        <div class="activity-list">
                            <?php foreach ($recent_bookings as $booking): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <i class="fas fa-bed"></i>
                                    </div>
                                    <div class="activity-content">
                                        <h4>
                                            Booking <?php echo htmlspecialchars($booking['booking_reference']); ?>
                                            <span class="booking-status status-<?php echo strtolower($booking['status']); ?>">
                                                <?php echo htmlspecialchars($booking['status']); ?>
                                            </span>
                                        </h4>
                                        <p>Room <?php echo htmlspecialchars($booking['room_number'] ?? 'N/A'); ?> - <?php echo htmlspecialchars($booking['type_name'] ?? 'Room'); ?></p>
                                        <div class="activity-meta">
                                            <span><?php echo date('M j, Y', strtotime($booking['check_in_date'])); ?> - <?php echo date('M j, Y', strtotime($booking['check_out_date'])); ?></span>
                                            <span><?php echo CURRENCY . number_format($booking['total_amount'], 2); ?></span>
                                        </div>
                                    </div>
                                    <div class="activity-date">
                                        <?php echo date('M j', strtotime($booking['created_at'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-history"></i>
                            <h3>No Booking History</h3>
                            <p>Your booking history will appear here once you make your first reservation.</p>
                            <a href="../rooms/" class="btn btn-primary">Make Your First Booking</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Right Sidebar -->
            <div class="sidebar-content">
                <!-- Profile Summary -->
                <div class="dashboard-widget">
                    <h3>Profile Summary</h3>
                    <div class="profile-info">
                        <div class="profile-avatar">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <div class="profile-details">
                            <h4><?php echo htmlspecialchars($_SESSION['guest_name']); ?></h4>
                            <p><?php echo htmlspecialchars($_SESSION['guest_email']); ?></p>
                            <?php if (isset($_SESSION['is_vip']) && $_SESSION['is_vip']): ?>
                                <span class="vip-badge"><i class="fas fa-crown"></i> VIP Member</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <a href="profile.php" class="btn btn-outline-primary btn-sm btn-block">Edit Profile</a>
                </div>
                
                <!-- Quick Links -->
                <div class="dashboard-widget">
                    <h3>Quick Links</h3>
                    <div class="quick-links">
                        <a href="bookings.php" class="quick-link">
                            <i class="fas fa-calendar-alt"></i>
                            <span>All Bookings</span>
                        </a>
                        <a href="profile.php" class="quick-link">
                            <i class="fas fa-user-edit"></i>
                            <span>Edit Profile</span>
                        </a>
                        <a href="change-password.php" class="quick-link">
                            <i class="fas fa-key"></i>
                            <span>Change Password</span>
                        </a>
                        <a href="../pages/contact.php" class="quick-link">
                            <i class="fas fa-headset"></i>
                            <span>Contact Support</span>
                        </a>
                    </div>
                </div>
                
                <!-- Hotel Information -->
                <div class="dashboard-widget">
                    <h3>Hotel Information</h3>
                    <div class="hotel-contact">
                        <div class="contact-item">
                            <i class="fas fa-phone"></i>
                            <span><?php echo SITE_PHONE; ?></span>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-envelope"></i>
                            <span><?php echo SITE_EMAIL; ?></span>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-clock"></i>
                            <span>Check-in: 3:00 PM<br>Check-out: 12:00 PM</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Dashboard Header */
.dashboard-header {
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    color: var(--white);
    padding: var(--space-12) 0;
}

.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.welcome-message h1 {
    font-size: var(--font-size-4xl);
    margin-bottom: var(--space-3);
    color: var(--white);
}

.welcome-message p {
    opacity: 0.9;
    font-size: var(--font-size-lg);
    margin: 0;
}

.quick-actions {
    display: flex;
    gap: var(--space-3);
}

/* Dashboard Stats */
.dashboard-stats {
    padding: var(--space-8) 0;
    background: var(--gray-50);
    border-bottom: 1px solid var(--gray-200);
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: var(--space-6);
}

.stat-card {
    background: var(--white);
    padding: var(--space-6);
    border-radius: var(--border-radius-lg);
    box-shadow: var(--shadow);
    display: flex;
    align-items: center;
    gap: var(--space-4);
}

.stat-icon {
    font-size: var(--font-size-3xl);
    color: var(--primary);
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--blue-50);
    border-radius: var(--border-radius);
}

.stat-number {
    font-size: var(--font-size-2xl);
    font-weight: var(--font-weight-bold);
    color: var(--gray-900);
    line-height: 1;
}

.stat-label {
    color: var(--gray-600);
    font-size: var(--font-size-sm);
    margin-top: var(--space-1);
}

/* Dashboard Content */
.dashboard-content {
    padding: var(--space-12) 0;
}

.dashboard-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: var(--space-12);
}

.dashboard-section {
    margin-bottom: var(--space-12);
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--space-8);
}

.section-header h2 {
    color: var(--gray-900);
    margin: 0;
}

.view-all-link {
    color: var(--primary);
    text-decoration: none;
    font-weight: var(--font-weight-medium);
}

.view-all-link:hover {
    text-decoration: underline;
}

/* Booking Cards */
.bookings-list {
    display: flex;
    flex-direction: column;
    gap: var(--space-6);
}

.booking-card {
    background: var(--white);
    border: 1px solid var(--gray-200);
    border-radius: var(--border-radius-lg);
    padding: var(--space-6);
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    box-shadow: var(--shadow-sm);
    transition: var(--transition);
}

.booking-card:hover {
    box-shadow: var(--shadow-md);
    transform: translateY(-2px);
}

.booking-card.upcoming {
    border-left: 4px solid var(--success);
}

.booking-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--space-2);
}

.booking-header h4 {
    color: var(--gray-900);
    margin: 0;
}

.room-type {
    color: var(--gray-600);
    margin-bottom: var(--space-4);
    font-size: var(--font-size-sm);
}

.booking-dates {
    display: flex;
    flex-direction: column;
    gap: var(--space-2);
}

.date-item {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    color: var(--gray-600);
    font-size: var(--font-size-sm);
}

.date-item i {
    color: var(--primary);
    width: 16px;
}

.booking-actions {
    text-align: right;
}

.booking-amount {
    font-size: var(--font-size-lg);
    font-weight: var(--font-weight-bold);
    color: var(--primary);
    margin-bottom: var(--space-3);
}

/* Booking Status */
.booking-status {
    padding: var(--space-1) var(--space-2);
    border-radius: var(--border-radius);
    font-size: var(--font-size-xs);
    font-weight: var(--font-weight-medium);
    text-transform: uppercase;
}

.status-confirmed {
    background: var(--success);
    color: var(--white);
}

.status-pending {
    background: var(--warning);
    color: var(--white);
}

.status-cancelled {
    background: var(--danger);
    color: var(--white);
}

/* Activity List */
.activity-list {
    display: flex;
    flex-direction: column;
    gap: var(--space-6);
}

.activity-item {
    display: flex;
    gap: var(--space-4);
    padding: var(--space-4);
    border: 1px solid var(--gray-200);
    border-radius: var(--border-radius);
    background: var(--white);
}

.activity-icon {
    width: 40px;
    height: 40px;
    background: var(--blue-50);
    border-radius: var(--border-radius);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary);
    flex-shrink: 0;
}

.activity-content {
    flex: 1;
}

.activity-content h4 {
    margin-bottom: var(--space-1);
    color: var(--gray-900);
    font-size: var(--font-size-base);
    display: flex;
    align-items: center;
    gap: var(--space-3);
}

.activity-content p {
    color: var(--gray-600);
    margin-bottom: var(--space-2);
    font-size: var(--font-size-sm);
}

.activity-meta {
    display: flex;
    gap: var(--space-4);
    color: var(--gray-500);
    font-size: var(--font-size-xs);
}

.activity-date {
    color: var(--gray-500);
    font-size: var(--font-size-xs);
    text-align: right;
}

/* Dashboard Widgets */
.dashboard-widget {
    background: var(--white);
    border: 1px solid var(--gray-200);
    border-radius: var(--border-radius-lg);
    padding: var(--space-6);
    margin-bottom: var(--space-6);
}

.dashboard-widget h3 {
    color: var(--gray-900);
    margin-bottom: var(--space-6);
    font-size: var(--font-size-lg);
    border-bottom: 1px solid var(--gray-200);
    padding-bottom: var(--space-3);
}

/* Profile Info */
.profile-info {
    display: flex;
    align-items: center;
    gap: var(--space-4);
    margin-bottom: var(--space-6);
}

.profile-avatar {
    font-size: var(--font-size-4xl);
    color: var(--gray-400);
}

.profile-details h4 {
    margin-bottom: var(--space-1);
    color: var(--gray-900);
}

.profile-details p {
    color: var(--gray-600);
    font-size: var(--font-size-sm);
    margin-bottom: var(--space-2);
}

.vip-badge {
    background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
    color: var(--gray-800);
    padding: var(--space-1) var(--space-2);
    border-radius: var(--border-radius);
    font-size: var(--font-size-xs);
    font-weight: var(--font-weight-bold);
}

/* Quick Links */
.quick-links {
    display: flex;
    flex-direction: column;
    gap: var(--space-2);
}

.quick-link {
    display: flex;
    align-items: center;
    gap: var(--space-3);
    padding: var(--space-3);
    color: var(--gray-700);
    text-decoration: none;
    border-radius: var(--border-radius);
    transition: var(--transition);
}

.quick-link:hover {
    background: var(--gray-50);
    color: var(--primary);
}

.quick-link i {
    width: 20px;
    color: var(--primary);
}

/* Hotel Contact */
.hotel-contact {
    display: flex;
    flex-direction: column;
    gap: var(--space-3);
}

.contact-item {
    display: flex;
    align-items: flex-start;
    gap: var(--space-3);
    color: var(--gray-700);
    font-size: var(--font-size-sm);
}

.contact-item i {
    color: var(--primary);
    width: 16px;
    margin-top: 2px;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: var(--space-12);
    color: var(--gray-500);
}

.empty-state i {
    font-size: var(--font-size-5xl);
    margin-bottom: var(--space-6);
    color: var(--gray-300);
}

.empty-state h3 {
    color: var(--gray-600);
    margin-bottom: var(--space-3);
}

.empty-state p {
    margin-bottom: var(--space-6);
}

/* Responsive Design */
@media (max-width: 1024px) {
    .dashboard-grid {
        grid-template-columns: 1fr;
        gap: var(--space-8);
    }
}

@media (max-width: 768px) {
    .header-content {
        flex-direction: column;
        gap: var(--space-6);
        text-align: center;
    }
    
    .welcome-message h1 {
        font-size: var(--font-size-3xl);
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .booking-card {
        flex-direction: column;
        gap: var(--space-4);
    }
    
    .booking-actions {
        text-align: left;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .profile-info {
        flex-direction: column;
        text-align: center;
    }
}

@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .stat-card {
        flex-direction: column;
        text-align: center;
        gap: var(--space-3);
    }
    
    .quick-actions {
        flex-direction: column;
        align-items: stretch;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
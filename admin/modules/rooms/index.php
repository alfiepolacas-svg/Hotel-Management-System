<?php
/**
 * Rooms Management Page
 * 
 * Complete room management with flat design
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
$page_title = 'Rooms Management';
$page_subtitle = 'Manage hotel rooms, availability, and room status';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$rooms = [];
$total_rooms = 0;
$search = '';
$filter_status = '';
$filter_type = '';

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

// Handle room status update
if (isset($_POST['update_status'])) {
    $room_id = intval($_POST['room_id']);
    $new_status = sanitize($_POST['status']);
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (verifyCSRFToken($csrf_token)) {
        $update_stmt = $conn->prepare("UPDATE rooms SET status = ? WHERE id = ?");
        $update_stmt->bind_param("si", $new_status, $room_id);
        
        if ($update_stmt->execute()) {
            setFlashMessage("Room status updated successfully!", 'success');
        } else {
            setFlashMessage("Failed to update room status.", 'error');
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
    $where_conditions[] = "(r.room_number LIKE ? OR rt.type_name LIKE ? OR r.description LIKE ?)";
    $search_term = "%{$search}%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
    $param_types .= 'sss';
}

if (!empty($filter_status)) {
    $where_conditions[] = "r.status = ?";
    $params[] = $filter_status;
    $param_types .= 's';
}

if (!empty($filter_type)) {
    $where_conditions[] = "rt.type_name = ?";
    $params[] = $filter_type;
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
$count_query = "SELECT COUNT(DISTINCT r.id) as total FROM rooms r LEFT JOIN room_types rt ON r.room_type_id = rt.id {$where_clause}";
if (!empty($params)) {
    $count_stmt = $conn->prepare($count_query);
    if (!empty($param_types)) {
        $count_stmt->bind_param($param_types, ...$params);
    }
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total_rooms = $count_result->fetch_assoc()['total'];
    $count_stmt->close();
} else {
    $count_result = $conn->query($count_query);
    $total_rooms = $count_result->fetch_assoc()['total'];
}

// Get rooms with pagination
$rooms_query = "
    SELECT r.*,
           rt.type_name as room_type,
           COUNT(res.id) as total_bookings,
           MAX(res.check_out_date) as last_checkout
    FROM rooms r
    LEFT JOIN room_types rt ON r.room_type_id = rt.id
    LEFT JOIN reservations res ON r.id = res.room_id
    {$where_clause}
    GROUP BY r.id, rt.type_name
    ORDER BY 
        CASE r.status 
            WHEN 'Available' THEN 1
            WHEN 'Occupied' THEN 2
            WHEN 'Maintenance' THEN 3
            WHEN 'Out of Order' THEN 4
            ELSE 5
        END,
        r.room_number
    LIMIT {$limit} OFFSET {$offset}
";

if (!empty($params)) {
    $rooms_stmt = $conn->prepare($rooms_query);
    if (!empty($param_types)) {
        $rooms_stmt->bind_param($param_types, ...$params);
    }
    $rooms_stmt->execute();
    $rooms_result = $rooms_stmt->get_result();
    $rooms = $rooms_result->fetch_all(MYSQLI_ASSOC);
    $rooms_stmt->close();
} else {
    $rooms_result = $conn->query($rooms_query);
    $rooms = $rooms_result->fetch_all(MYSQLI_ASSOC);
}

// Get room statistics
$room_stats = $conn->query("
    SELECT 
        COUNT(*) as total_rooms,
        SUM(CASE WHEN status = 'Available' THEN 1 ELSE 0 END) as available_rooms,
        SUM(CASE WHEN status = 'Occupied' THEN 1 ELSE 0 END) as occupied_rooms,
        SUM(CASE WHEN status = 'Maintenance' THEN 1 ELSE 0 END) as maintenance_rooms,
        SUM(CASE WHEN status = 'Out of Order' THEN 1 ELSE 0 END) as out_of_order_rooms,
        AVG(price_per_night) as avg_price
    FROM rooms
")->fetch_assoc();

// Get room types
$room_types = $conn->query("
    SELECT DISTINCT rt.id, rt.type_name as room_type 
    FROM room_types rt
    INNER JOIN rooms r ON rt.id = r.room_type_id
    ORDER BY rt.type_name
")->fetch_all(MYSQLI_ASSOC);

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <a href="add.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add Room
        </a>
        <a href="bulk-update.php" class="btn btn-outline">
            <i class="fas fa-edit"></i> Bulk Update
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
    <!-- Room Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo $room_stats['total_rooms']; ?></div>
                    <div class="stat-label">Total Rooms</div>
                </div>
                <div class="stat-icon primary">
                    <i class="fas fa-bed"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo $room_stats['available_rooms']; ?></div>
                    <div class="stat-label">Available</div>
                </div>
                <div class="stat-icon success">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo $room_stats['occupied_rooms']; ?></div>
                    <div class="stat-label">Occupied</div>
                </div>
                <div class="stat-icon danger">
                    <i class="fas fa-user"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value">₱<?php echo number_format($room_stats['avg_price'], 0); ?></div>
                    <div class="stat-label">Avg. Price</div>
                </div>
                <div class="stat-icon warning">
                    <i class="fas fa-peso-sign"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Search and Filters -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Search & Filter Rooms</h3>
        </div>
        <form method="GET" action="">
            <div style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: var(--space-4); align-items: end;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="search" class="form-label">Search</label>
                    <input type="text" id="search" name="search" class="form-input" 
                           value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" 
                           placeholder="Search by room number, type, or description...">
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="filter_status" class="form-label">Status</label>
                    <select id="filter_status" name="filter_status" class="form-select">
                        <option value="">All Status</option>
                        <option value="Available" <?php echo $filter_status === 'Available' ? 'selected' : ''; ?>>Available</option>
                        <option value="Occupied" <?php echo $filter_status === 'Occupied' ? 'selected' : ''; ?>>Occupied</option>
                        <option value="Maintenance" <?php echo $filter_status === 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                        <option value="Out of Order" <?php echo $filter_status === 'Out of Order' ? 'selected' : ''; ?>>Out of Order</option>
                    </select>
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="filter_type" class="form-label">Room Type</label>
                    <select id="filter_type" name="filter_type" class="form-select">
                        <option value="">All Types</option>
                        <?php foreach ($room_types as $type): ?>
                            <option value="<?php echo htmlspecialchars($type['room_type'], ENT_QUOTES, 'UTF-8'); ?>" 
                                    <?php echo $filter_type === $type['room_type'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['room_type'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div style="display: flex; gap: var(--space-2);">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <?php if (!empty($search) || !empty($filter_status) || !empty($filter_type)): ?>
                        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-outline">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Rooms Grid -->
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: var(--space-6);">
        <?php if (!empty($rooms)): ?>
            <?php foreach ($rooms as $room): ?>
                <div class="room-card">
                    <div class="room-header">
                        <div class="room-number">
                            Room <?php echo htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <div class="room-status">
                            <?php
                            $status_classes = [
                                'Available' => 'badge-success',
                                'Occupied' => 'badge-danger',
                                'Maintenance' => 'badge-warning',
                                'Out of Order' => 'badge-dark'
                            ];
                            $badge_class = $status_classes[$room['status']] ?? 'badge-outline';
                            ?>
                            <span class="badge <?php echo $badge_class; ?>">
                                <?php echo htmlspecialchars($room['status'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="room-content">
                        <div class="room-type">
                            <i class="fas fa-bed" style="margin-right: var(--space-2); color: var(--gray-400);"></i>
                            <?php echo htmlspecialchars($room['room_type'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        
                        <div class="room-capacity">
                            <i class="fas fa-users" style="margin-right: var(--space-2); color: var(--gray-400);"></i>
                            Max <?php echo $room['capacity']; ?> guests
                        </div>
                        
                        <div class="room-price">
                            <i class="fas fa-peso-sign" style="margin-right: var(--space-2); color: var(--gray-400);"></i>
                            ₱<?php echo number_format($room['price_per_night'], 2); ?> per night
                        </div>
                        
                        <?php if (!empty($room['description'])): ?>
                            <div class="room-description">
                                <?php echo htmlspecialchars($room['description'], ENT_QUOTES, 'UTF-8'); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="room-stats">
                            <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                <?php echo $room['total_bookings']; ?> total bookings
                                <?php if ($room['last_checkout']): ?>
                                    • Last checkout: <?php echo formatDate($room['last_checkout'], 'M d, Y'); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="room-actions">
                        <div style="display: flex; gap: var(--space-2); margin-bottom: var(--space-3);">
                            <a href="view.php?id=<?php echo $room['id']; ?>" class="btn btn-sm btn-outline" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="edit.php?id=<?php echo $room['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="../reservations/add.php?room_id=<?php echo $room['id']; ?>" class="btn btn-sm btn-success" title="Book Room">
                                <i class="fas fa-calendar-plus"></i>
                            </a>
                        </div>
                        
                        <!-- Quick Status Change -->
                        <form method="POST" action="" style="display: inline;">
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                            <div style="display: flex; gap: var(--space-1);">
                                <?php if ($room['status'] !== 'Available'): ?>
                                    <button type="submit" name="update_status" value="Available" 
                                            class="btn btn-xs btn-success" title="Mark Available">
                                        <i class="fas fa-check"></i>
                                    </button>
                                <?php endif; ?>
                                
                                <?php if ($room['status'] !== 'Maintenance'): ?>
                                    <button type="submit" name="update_status" value="Maintenance" 
                                            class="btn btn-xs btn-warning" title="Mark Maintenance">
                                        <i class="fas fa-wrench"></i>
                                    </button>
                                <?php endif; ?>
                                
                                <?php if ($room['status'] !== 'Out of Order'): ?>
                                    <button type="submit" name="update_status" value="Out of Order" 
                                            class="btn btn-xs btn-danger" title="Mark Out of Order">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="grid-column: 1 / -1; text-align: center; padding: var(--space-16); color: var(--gray-500);">
                <i class="fas fa-bed" style="font-size: var(--font-size-3xl); margin-bottom: var(--space-4); opacity: 0.5;"></i>
                <div style="font-size: var(--font-size-lg); margin-bottom: var(--space-2);">No rooms found</div>
                <div>Try adjusting your search criteria or add your first room</div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_rooms > $limit): ?>
        <div style="margin-top: var(--space-6); text-align: center;">
            <?php
            $total_pages = ceil($total_rooms / $limit);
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
                Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $total_rooms); ?> of <?php echo $total_rooms; ?> rooms
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Room Card Styles -->
<style>
.room-card {
    background: var(--white);
    border: 1px solid var(--gray-200);
    border-radius: var(--radius-lg);
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
}

.room-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--primary), var(--secondary), var(--success));
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.3s ease;
}

.room-card:hover::before {
    transform: scaleX(1);
}

.room-card:hover {
    border-color: var(--primary);
    box-shadow: 0 10px 30px rgba(37, 99, 235, 0.15);
    transform: translateY(-8px) scale(1.02);
}

.room-card.available {
    border-left: 4px solid var(--success);
}

.room-card.occupied {
    border-left: 4px solid var(--danger);
}

.room-card.maintenance {
    border-left: 4px solid var(--warning);
}

.room-card.out-of-order {
    border-left: 4px solid var(--gray-400);
}

.room-header {
    padding: var(--space-4);
    border-bottom: 1px solid var(--gray-100);
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: var(--gray-50);
}

.room-number {
    font-size: var(--font-size-lg);
    font-weight: var(--font-weight-semibold);
    color: var(--gray-900);
}

.room-content {
    padding: var(--space-4);
    display: flex;
    flex-direction: column;
    gap: var(--space-3);
}

.room-type, .room-capacity, .room-price {
    display: flex;
    align-items: center;
    font-size: var(--font-size-sm);
    color: var(--gray-700);
}

.room-description {
    font-size: var(--font-size-sm);
    color: var(--gray-600);
    line-height: 1.5;
    margin-top: var(--space-2);
}

.room-stats {
    margin-top: var(--space-2);
    padding-top: var(--space-3);
    border-top: 1px solid var(--gray-100);
}

.room-actions {
    padding: var(--space-4);
    border-top: 1px solid var(--gray-100);
    background: var(--gray-50);
}

/* Room animations */
@keyframes room-card-entrance {
    from {
        opacity: 0;
        transform: translateY(30px) scale(0.9);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.room-actions button {
    transition: all 0.3s ease;
}

.room-actions button:hover {
    transform: scale(1.1);
}

@keyframes status-pulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

.badge {
    transition: all 0.3s ease;
}

.badge:hover {
    animation: status-pulse 0.6s ease-in-out;
}

.capacity-indicator {
    display: inline-flex;
    gap: 3px;
    margin-left: 8px;
}

.capacity-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--primary);
    opacity: 0;
    animation: capacity-pulse 2s ease-in-out infinite;
}

@keyframes capacity-pulse {
    0%, 100% { opacity: 0.3; transform: scale(1); }
    50% { opacity: 1; transform: scale(1.2); }
}

@keyframes float {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-5px); }
}
</style>

<!-- Rooms JavaScript -->
<script src="../../assets/js/animations.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize room animations
    function initRoomAnimations() {
        // Staggered animation for room cards
        const roomCards = document.querySelectorAll('.room-card');
        roomCards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(50px) scale(0.8)';
            
            setTimeout(() => {
                card.style.transition = 'all 0.6s cubic-bezier(0.4, 0, 0.2, 1)';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0) scale(1)';
                
                // Add status-based class for border animation
                const statusBadge = card.querySelector('.badge');
                if (statusBadge) {
                    const status = statusBadge.textContent.trim().toLowerCase();
                    card.classList.add(status.replace(' ', '-'));
                }
            }, index * 150);
        });

        // Add interactive hover effects to room cards
        roomCards.forEach(card => {
            card.addEventListener('mouseenter', function() {
                const roomNumber = this.querySelector('.room-number');
                if (roomNumber) {
                    roomNumber.style.color = 'var(--primary)';
                    roomNumber.style.transform = 'scale(1.1)';
                }
                
                // Animate room stats
                const stats = this.querySelectorAll('.room-type, .room-capacity, .room-price');
                stats.forEach((stat, index) => {
                    setTimeout(() => {
                        stat.style.transform = 'translateX(10px)';
                        stat.style.color = 'var(--primary)';
                    }, index * 100);
                });
            });
            
            card.addEventListener('mouseleave', function() {
                const roomNumber = this.querySelector('.room-number');
                if (roomNumber) {
                    roomNumber.style.color = '';
                    roomNumber.style.transform = 'scale(1)';
                }
                
                // Reset room stats
                const stats = this.querySelectorAll('.room-type, .room-capacity, .room-price');
                stats.forEach(stat => {
                    stat.style.transform = 'translateX(0)';
                    stat.style.color = '';
                });
            });
        });
    }

    // Status update animations
    function initStatusAnimations() {
        const statusButtons = document.querySelectorAll('button[name="update_status"]');
        
        statusButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                const roomCard = this.closest('.room-card');
                const newStatus = this.value;
                
                // Show loading animation
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                this.disabled = true;
                
                // Animate status change
                setTimeout(() => {
                    const statusBadge = roomCard.querySelector('.badge');
                    statusBadge.style.transform = 'scale(0)';
                    
                    setTimeout(() => {
                        statusBadge.textContent = newStatus;
                        statusBadge.className = 'badge badge-' + getStatusClass(newStatus);
                        statusBadge.style.transform = 'scale(1)';
                        
                        // Update room card class
                        roomCard.className = roomCard.className.replace(/\b(available|occupied|maintenance|out-of-order)\b/g, '');
                        roomCard.classList.add(newStatus.toLowerCase().replace(' ', '-'));
                        
                        // Success animation
                        roomCard.style.background = 'linear-gradient(135deg, var(--success-light), var(--white))';
                        setTimeout(() => {
                            roomCard.style.background = '';
                        }, 1000);
                        
                    }, 300);
                }, 1000);
            });
        });
    }

    // Helper function to get status class
    function getStatusClass(status) {
        const statusClasses = {
            'Available': 'success',
            'Occupied': 'danger',
            'Maintenance': 'warning',
            'Out of Order': 'dark'
        };
        return statusClasses[status] || 'outline';
    }

    // Add room capacity indicator animation
    function initCapacityIndicator() {
        document.querySelectorAll('.room-card').forEach(card => {
            const capacity = card.querySelector('.room-capacity');
            if (capacity) {
                const capacityMatch = capacity.textContent.match(/\d+/);
                if (capacityMatch) {
                    const capacityNumber = parseInt(capacityMatch[0]);
                    const indicator = document.createElement('div');
                    indicator.className = 'capacity-indicator';
                    
                    for (let i = 0; i < capacityNumber; i++) {
                        const dot = document.createElement('span');
                        dot.className = 'capacity-dot';
                        dot.style.animationDelay = (i * 0.2) + 's';
                        indicator.appendChild(dot);
                    }
                    
                    capacity.appendChild(indicator);
                }
            }
        });
    }

    // Initialize all animations
    setTimeout(() => initRoomAnimations(), 100);
    initStatusAnimations();
    initCapacityIndicator();

    // Add floating animation to stats
    const statCards = document.querySelectorAll('.stat-card');
    statCards.forEach((card, index) => {
        card.style.animation = `float 4s ease-in-out infinite ${index * 0.5}s`;
    });

    // Search box focus animation
    const searchInput = document.querySelector('input[name="search"]');
    if (searchInput) {
        searchInput.addEventListener('focus', function() {
            this.style.boxShadow = '0 0 0 3px rgba(37, 99, 235, 0.1)';
            this.style.borderColor = 'var(--primary)';
        });
        
        searchInput.addEventListener('blur', function() {
            this.style.boxShadow = '';
            this.style.borderColor = '';
        });
    }
});
</script>

<?php include '../../includes/footer.php'; ?>
<?php
/**
 * Guests Management Page
 * 
 * Complete guest management with modern flat design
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
$page_title = 'Guests Management';
$page_subtitle = 'Manage hotel guests and customer information';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$guests = [];
$total_guests = 0;
$search = '';
$filter_status = '';

// Handle search and filters
if (isset($_GET['search'])) {
    $search = sanitize($_GET['search']);
}

if (isset($_GET['filter_status'])) {
    $filter_status = sanitize($_GET['filter_status']);
}

// Handle DELETE operation
if (isset($_GET['delete']) && isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
    $guest_id = intval($_GET['delete']);
    
    // Check if guest has active reservations
    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM reservations WHERE guest_id = ? AND status IN ('Confirmed', 'Checked-In', 'Pending')");
    $check_stmt->bind_param("i", $guest_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $reservation_count = $check_result->fetch_assoc()['count'];
    
    if ($reservation_count > 0) {
        setFlashMessage("Cannot delete guest with active reservations.", 'error');
    } else {
        $delete_stmt = $conn->prepare("DELETE FROM guests WHERE id = ?");
        $delete_stmt->bind_param("i", $guest_id);
        if ($delete_stmt->execute()) {
            setFlashMessage("Guest deleted successfully!", 'success');
        } else {
            setFlashMessage("Failed to delete guest.", 'error');
        }
        $delete_stmt->close();
    }
    $check_stmt->close();
    
    // Redirect to prevent resubmission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Handle VIP status toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_vip') {
    $guest_id = intval($_POST['guest_id']);
    $is_vip = intval($_POST['is_vip']);
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (verifyCSRFToken($csrf_token)) {
        $update_stmt = $conn->prepare("UPDATE guests SET is_vip = ? WHERE id = ?");
        $update_stmt->bind_param("ii", $is_vip, $guest_id);
        
        if ($update_stmt->execute()) {
            $status_text = $is_vip ? "promoted to VIP status" : "removed from VIP status";
            setFlashMessage("Guest has been successfully {$status_text}.", 'success');
        } else {
            setFlashMessage("Failed to update VIP status.", 'error');
        }
        $update_stmt->close();
    } else {
        setFlashMessage("Invalid security token.", 'error');
    }
    
    // Redirect to prevent resubmission
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Build query with search and filters
$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_conditions[] = "(first_name LIKE ? OR last_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $search_term = "%{$search}%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
    $param_types .= 'ssss';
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
$count_query = "SELECT COUNT(*) as total FROM guests {$where_clause}";
if (!empty($params)) {
    $count_stmt = $conn->prepare($count_query);
    if (!empty($param_types)) {
        $count_stmt->bind_param($param_types, ...$params);
    }
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total_guests = $count_result->fetch_assoc()['total'];
    $count_stmt->close();
} else {
    $count_result = $conn->query($count_query);
    $total_guests = $count_result->fetch_assoc()['total'];
}

// Get guests with pagination
$guests_query = "
    SELECT g.*, 
           COUNT(r.id) as total_bookings,
           COALESCE(SUM(CASE WHEN r.status = 'Checked-In' THEN 1 ELSE 0 END), 0) as active_bookings,
           MAX(r.created_at) as last_booking_date
    FROM guests g
    LEFT JOIN reservations r ON g.id = r.guest_id
    {$where_clause}
    GROUP BY g.id
    ORDER BY g.created_at DESC
    LIMIT {$limit} OFFSET {$offset}
";

if (!empty($params)) {
    $guests_stmt = $conn->prepare($guests_query);
    if (!empty($param_types)) {
        $guests_stmt->bind_param($param_types, ...$params);
    }
    $guests_stmt->execute();
    $guests_result = $guests_stmt->get_result();
    $guests = $guests_result->fetch_all(MYSQLI_ASSOC);
    $guests_stmt->close();
} else {
    $guests_result = $conn->query($guests_query);
    $guests = $guests_result->fetch_all(MYSQLI_ASSOC);
}

// Get statistics
$total_guests_count = $conn->query("SELECT COUNT(*) as count FROM guests")->fetch_assoc()['count'];
$vip_guests_count = $conn->query("SELECT COUNT(*) as count FROM guests WHERE is_vip = 1")->fetch_assoc()['count'];
$active_guests_count = $conn->query("SELECT COUNT(DISTINCT guest_id) as count FROM reservations WHERE status = 'Checked-In'")->fetch_assoc()['count'];
$new_guests_today = $conn->query("SELECT COUNT(*) as count FROM guests WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['count'];

// Set header actions
$header_actions = '
    <button class="btn btn-primary" onclick="window.location.href=\'add.php\'">
        <i class="fas fa-plus"></i> Add New Guest
    </button>
';

// Include header
include '../../includes/header.php';
?>

<!-- Page Content -->
<div style="padding: var(--space-8);">
    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($total_guests_count); ?></div>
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
                    <div class="stat-value"><?php echo number_format($active_guests_count); ?></div>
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
                    <div class="stat-value"><?php echo number_format($vip_guests_count); ?></div>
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
                    <div class="stat-value"><?php echo number_format($new_guests_today); ?></div>
                    <div class="stat-label">New Today</div>
                </div>
                <div class="stat-icon info">
                    <i class="fas fa-user-plus"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Search and Filters -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Search & Filter Guests</h3>
        </div>
        <form method="GET" action="">
            <div style="display: grid; grid-template-columns: 1fr auto; gap: var(--space-4); align-items: end;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="search" class="form-label">Search Guests</label>
                    <input type="text" id="search" name="search" class="form-input" 
                           value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" 
                           placeholder="Search by name, email, or phone...">
                </div>
                <div style="display: flex; gap: var(--space-2);">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <?php if (!empty($search) || !empty($filter_status)): ?>
                        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-outline">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Guests Table -->
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>Guest</th>
                    <th>Contact Info</th>
                    <th>ID Information</th>
                    <th>Bookings</th>
                    <th>Status</th>
                    <th>Last Booking</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($guests)): ?>
                    <?php foreach ($guests as $guest): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: var(--space-3);">
                                    <div style="width: 40px; height: 40px; border-radius: var(--radius-lg); background: linear-gradient(135deg, var(--primary), var(--secondary)); color: var(--white); display: flex; align-items: center; justify-content: center; font-weight: var(--font-weight-semibold);">
                                        <?php echo strtoupper(substr($guest['first_name'], 0, 1) . substr($guest['last_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div style="font-weight: var(--font-weight-semibold); color: var(--gray-900);">
                                            <?php echo htmlspecialchars($guest['first_name'] . ' ' . $guest['last_name'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                            ID: #<?php echo $guest['id']; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>
                                    <div style="font-size: var(--font-size-sm);">
                                        <i class="fas fa-envelope" style="color: var(--gray-400); margin-right: var(--space-1);"></i>
                                        <?php echo htmlspecialchars($guest['email'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); margin-top: var(--space-1);">
                                        <i class="fas fa-phone" style="color: var(--gray-400); margin-right: var(--space-1);"></i>
                                        <?php echo htmlspecialchars($guest['phone'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($guest['id_type']) && !empty($guest['id_number'])): ?>
                                    <div>
                                        <div style="font-size: var(--font-size-sm); font-weight: var(--font-weight-medium);">
                                            <?php echo htmlspecialchars($guest['id_type'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                            <?php echo htmlspecialchars($guest['id_number'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span style="color: var(--gray-400); font-size: var(--font-size-sm);">Not provided</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div>
                                    <div style="font-weight: var(--font-weight-semibold);">
                                        <?php echo $guest['total_bookings']; ?> Total
                                    </div>
                                    <?php if ($guest['active_bookings'] > 0): ?>
                                        <div style="font-size: var(--font-size-xs); color: var(--success);">
                                            <?php echo $guest['active_bookings']; ?> Active
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php
                                $is_vip = (bool)$guest['is_vip']; // Use actual is_vip column
                                $is_active = $guest['active_bookings'] > 0;
                                $is_frequent = $guest['total_bookings'] >= 3; // Eligible for VIP
                                ?>
                                <div style="display: flex; flex-direction: column; gap: var(--space-1);">
                                    <?php if ($is_active): ?>
                                        <span class="badge badge-success">Currently Staying</span>
                                    <?php endif; ?>
                                    <?php if ($is_vip): ?>
                                        <span class="badge badge-warning">
                                            <i class="fas fa-star"></i> VIP Guest
                                        </span>
                                    <?php elseif ($is_frequent): ?>
                                        <span class="badge badge-info">VIP Eligible</span>
                                    <?php else: ?>
                                        <span class="badge badge-outline">Regular</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($guest['last_booking_date']): ?>
                                    <div>
                                        <div style="font-size: var(--font-size-sm);">
                                            <?php echo formatDate($guest['last_booking_date'], 'M d, Y'); ?>
                                        </div>
                                        <div style="font-size: var(--font-size-xs); color: var(--gray-500);">
                                            <?php echo formatDate($guest['last_booking_date'], 'h:i A'); ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span style="color: var(--gray-400); font-size: var(--font-size-sm);">Never</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: var(--space-2); flex-wrap: wrap;">
                                    <a href="view.php?id=<?php echo $guest['id']; ?>" class="btn btn-sm btn-outline" title="View Profile">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit.php?id=<?php echo $guest['id']; ?>" class="btn btn-sm btn-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    
                                    <?php if ($is_vip): ?>
                                        <a href="../vip-guests/" class="btn btn-sm btn-warning" title="Manage VIP">
                                            <i class="fas fa-star"></i>
                                        </a>
                                        <button onclick="toggleVipStatus(<?php echo $guest['id']; ?>, 0, '<?php echo htmlspecialchars($guest['first_name'] . ' ' . $guest['last_name'], ENT_QUOTES, 'UTF-8'); ?>')" 
                                                class="btn btn-sm btn-outline" title="Remove VIP">
                                            <i class="fas fa-user-minus"></i>
                                        </button>
                                    <?php elseif ($is_frequent): ?>
                                        <button onclick="toggleVipStatus(<?php echo $guest['id']; ?>, 1, '<?php echo htmlspecialchars($guest['first_name'] . ' ' . $guest['last_name'], ENT_QUOTES, 'UTF-8'); ?>')" 
                                                class="btn btn-sm btn-success" title="Promote to VIP">
                                            <i class="fas fa-star"></i> VIP
                                        </button>
                                    <?php endif; ?>
                                    
                                    <button onclick="confirmDelete(<?php echo $guest['id']; ?>, '<?php echo htmlspecialchars($guest['first_name'] . ' ' . $guest['last_name'], ENT_QUOTES, 'UTF-8'); ?>')" 
                                            class="btn btn-sm btn-danger" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: var(--space-16); color: var(--gray-500);">
                            <i class="fas fa-users" style="font-size: var(--font-size-3xl); margin-bottom: var(--space-4); opacity: 0.5;"></i>
                            <div style="font-size: var(--font-size-lg); margin-bottom: var(--space-2);">No guests found</div>
                            <div>Try adjusting your search criteria or add your first guest</div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_guests > $limit): ?>
        <div style="margin-top: var(--space-6); text-align: center;">
            <?php
            $total_pages = ceil($total_guests / $limit);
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
                Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $total_guests); ?> of <?php echo $total_guests; ?> guests
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Hidden Forms -->
<form method="POST" id="vipToggleForm" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    <input type="hidden" name="action" value="toggle_vip">
    <input type="hidden" name="guest_id" id="vipGuestId">
    <input type="hidden" name="is_vip" id="vipStatus">
</form>

<!-- JavaScript -->
<script>
function confirmDelete(guestId, guestName) {
    if (confirm(`Are you sure you want to delete ${guestName}?\n\nThis action cannot be undone and will fail if the guest has active reservations.`)) {
        window.location.href = `?delete=${guestId}&confirm=yes`;
    }
}

function toggleVipStatus(guestId, newStatus, guestName) {
    const action = newStatus ? 'promote to VIP status' : 'remove from VIP status';
    const confirmMessage = `Are you sure you want to ${action} for ${guestName}?`;
    
    if (confirm(confirmMessage)) {
        document.getElementById('vipGuestId').value = guestId;
        document.getElementById('vipStatus').value = newStatus;
        document.getElementById('vipToggleForm').submit();
    }
}
</script>

<?php include '../../includes/footer.php'; ?>
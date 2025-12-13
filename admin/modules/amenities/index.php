<?php
/**
 * Amenities Management
 * 
 * Comprehensive amenities management with categories and room assignments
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
$page_title = 'Amenities';
$page_subtitle = 'Manage Hotel Amenities and Features';
$page_css = [];

// Initialize variables
$amenities = [];
$categories = [];
$errors = [];
$success = '';

// Filter parameters
$filter_category = $_GET['category'] ?? '';
$filter_status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        $errors[] = "Invalid security token. Please try again.";
    } else {
        try {
            switch ($action) {
                case 'add':
                    $name = sanitize($_POST['name']);
                    $description = sanitize($_POST['description']);
                    $icon = sanitize($_POST['icon']);
                    $category = sanitize($_POST['category']);
                    $sort_order = intval($_POST['sort_order'] ?? 0);
                    
                    // Validation
                    if (empty($name)) {
                        throw new Exception("Amenity name is required.");
                    }
                    if (empty($category)) {
                        throw new Exception("Category is required.");
                    }
                    
                    // Check if name already exists
                    $check_stmt = $conn->prepare("SELECT id FROM amenities WHERE name = ?");
                    $check_stmt->bind_param("s", $name);
                    $check_stmt->execute();
                    if ($check_stmt->get_result()->num_rows > 0) {
                        throw new Exception("An amenity with this name already exists.");
                    }
                    $check_stmt->close();
                    
                    // Insert new amenity
                    $insert_stmt = $conn->prepare("INSERT INTO amenities (name, description, icon, category, sort_order) VALUES (?, ?, ?, ?, ?)");
                    $insert_stmt->bind_param("ssssi", $name, $description, $icon, $category, $sort_order);
                    $insert_stmt->execute();
                    $insert_stmt->close();
                    
                    $success = "Amenity '{$name}' added successfully!";
                    break;
                    
                case 'edit':
                    $id = intval($_POST['id']);
                    $name = sanitize($_POST['name']);
                    $description = sanitize($_POST['description']);
                    $icon = sanitize($_POST['icon']);
                    $category = sanitize($_POST['category']);
                    $sort_order = intval($_POST['sort_order'] ?? 0);
                    $is_active = isset($_POST['is_active']) ? 1 : 0;
                    
                    // Validation
                    if (empty($name)) {
                        throw new Exception("Amenity name is required.");
                    }
                    if (empty($category)) {
                        throw new Exception("Category is required.");
                    }
                    
                    // Check if name already exists (excluding current record)
                    $check_stmt = $conn->prepare("SELECT id FROM amenities WHERE name = ? AND id != ?");
                    $check_stmt->bind_param("si", $name, $id);
                    $check_stmt->execute();
                    if ($check_stmt->get_result()->num_rows > 0) {
                        throw new Exception("An amenity with this name already exists.");
                    }
                    $check_stmt->close();
                    
                    // Update amenity
                    $update_stmt = $conn->prepare("UPDATE amenities SET name = ?, description = ?, icon = ?, category = ?, sort_order = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $update_stmt->bind_param("ssssiii", $name, $description, $icon, $category, $sort_order, $is_active, $id);
                    $update_stmt->execute();
                    $update_stmt->close();
                    
                    $success = "Amenity '{$name}' updated successfully!";
                    break;
                    
                case 'delete':
                    $id = intval($_POST['id']);
                    
                    // Check if amenity is being used by any rooms
                    $usage_check = $conn->prepare("SELECT COUNT(*) as count FROM room_amenities WHERE amenity_id = ?");
                    $usage_check->bind_param("i", $id);
                    $usage_check->execute();
                    $usage_result = $usage_check->get_result()->fetch_assoc();
                    $room_count = $usage_result['count'];
                    $usage_check->close();
                    
                    if ($room_count > 0) {
                        throw new Exception("Cannot delete this amenity. It is currently used by {$room_count} room(s).");
                    }
                    
                    // Delete amenity
                    $delete_stmt = $conn->prepare("DELETE FROM amenities WHERE id = ?");
                    $delete_stmt->bind_param("i", $id);
                    $delete_stmt->execute();
                    $delete_stmt->close();
                    
                    $success = "Amenity deleted successfully!";
                    break;
                    
                case 'toggle_status':
                    $id = intval($_POST['id']);
                    
                    // Toggle status
                    $toggle_stmt = $conn->prepare("UPDATE amenities SET is_active = NOT is_active, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $toggle_stmt->bind_param("i", $id);
                    $toggle_stmt->execute();
                    $toggle_stmt->close();
                    
                    $success = "Amenity status updated successfully!";
                    break;
                    
                default:
                    throw new Exception("Invalid action specified.");
            }
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}

// Initialize default values
$amenities = [];
$categories = [];
$stats = [
    'total_amenities' => 0, 
    'active_amenities' => 0, 
    'total_categories' => 0, 
    'rooms_with_amenities' => 0
];

try {
    // Check if amenities table exists
    $table_check = @$conn->query("SHOW TABLES LIKE 'amenities'");
    if (!$table_check || $table_check->num_rows == 0) {
        throw new Exception("Amenities table does not exist. Please run the database migration first.");
    }
    
    // Build WHERE clause for filtering
    $where_conditions = [];
    $params = [];
    $param_types = '';

    if (!empty($search)) {
        $where_conditions[] = "(a.name LIKE ? OR a.description LIKE ?)";
        $search_term = "%{$search}%";
        $params = array_merge($params, [$search_term, $search_term]);
        $param_types .= 'ss';
    }

    if (!empty($filter_category)) {
        $where_conditions[] = "a.category = ?";
        $params[] = $filter_category;
        $param_types .= 's';
    }

    if (!empty($filter_status)) {
        $where_conditions[] = "a.is_active = ?";
        $params[] = ($filter_status === 'active') ? 1 : 0;
        $param_types .= 'i';
    }

    $where_clause = '';
    if (!empty($where_conditions)) {
        $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
    }

    // Get amenities with room counts
    $amenities_query = "
        SELECT a.*, 
               COUNT(ra.room_id) as room_count,
               GROUP_CONCAT(DISTINCT r.room_number ORDER BY r.room_number SEPARATOR ', ') as room_numbers
        FROM amenities a
        LEFT JOIN room_amenities ra ON a.id = ra.amenity_id
        LEFT JOIN rooms r ON ra.room_id = r.id
        {$where_clause}
        GROUP BY a.id
        ORDER BY a.category ASC, a.sort_order ASC, a.name ASC
    ";

    if (!empty($params)) {
        $amenities_stmt = $conn->prepare($amenities_query);
        if (!empty($param_types)) {
            $amenities_stmt->bind_param($param_types, ...$params);
        }
        $amenities_stmt->execute();
        $amenities_result = $amenities_stmt->get_result();
        $amenities = $amenities_result->fetch_all(MYSQLI_ASSOC);
        $amenities_stmt->close();
    } else {
        $amenities_result = $conn->query($amenities_query);
        $amenities = $amenities_result ? $amenities_result->fetch_all(MYSQLI_ASSOC) : [];
    }

    // Get categories with counts
    $categories_result = $conn->query("
        SELECT category, 
               COUNT(*) as total_amenities,
               SUM(is_active) as active_amenities
        FROM amenities 
        GROUP BY category 
        ORDER BY category ASC
    ");
    $categories = $categories_result ? $categories_result->fetch_all(MYSQLI_ASSOC) : [];
    
    // Get overall statistics
    $stats_result = $conn->query("
        SELECT 
            COUNT(*) as total_amenities,
            SUM(is_active) as active_amenities,
            COUNT(DISTINCT category) as total_categories,
            COUNT(DISTINCT ra.room_id) as rooms_with_amenities
        FROM amenities a
        LEFT JOIN room_amenities ra ON a.id = ra.amenity_id
    ");
    $stats = $stats_result ? $stats_result->fetch_assoc() : [
        'total_amenities' => 0, 'active_amenities' => 0, 'total_categories' => 0, 'rooms_with_amenities' => 0
    ];
    
} catch (Exception $e) {
    $errors[] = "Error loading amenities: " . $e->getMessage();
    
    // Check if this is a missing table issue
    if (strpos($e->getMessage(), "doesn't exist") !== false || strpos($e->getMessage(), "does not exist") !== false) {
        $errors[] = "The amenities tables have not been created yet. Please run the database migration.";
    }
}

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <button type="button" class="btn btn-primary" onclick="showAddModal()">
            <i class="fas fa-plus"></i> Add Amenity
        </button>
        <a href="../rooms/" class="btn btn-outline">
            <i class="fas fa-bed"></i> View Rooms
        </a>
    </div>
';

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

    <?php 
    // Check if this is a missing tables error
    $missing_tables = false;
    foreach ($errors as $error) {
        if (strpos($error, "does not exist") !== false || strpos($error, "database migration") !== false) {
            $missing_tables = true;
            break;
        }
    }
    
    if ($missing_tables): ?>
        <div class="card" style="margin-bottom: var(--space-6); border-color: var(--warning);">
            <div class="card-header" style="background: #fffbeb; border-bottom-color: var(--warning);">
                <h3 class="card-title" style="color: var(--warning);">
                    <i class="fas fa-database" style="margin-right: var(--space-2);"></i>
                    Database Setup Required
                </h3>
            </div>
            <div class="card-body">
                <p style="margin-bottom: var(--space-4);">
                    The amenities tables have not been created yet. To use the amenities management system, 
                    you need to run the database migration script first.
                </p>
                
                <div style="display: flex; gap: var(--space-3); margin-bottom: var(--space-6);">
                    <a href="../../../add_amenities_tables.php" class="btn btn-warning">
                        <i class="fas fa-play"></i> Run Database Migration
                    </a>
                    <a href="../dashboard/" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>
                
                <div style="background: var(--gray-50); padding: var(--space-4); border-radius: var(--radius-md); border-left: 4px solid var(--info);">
                    <h4 style="margin-top: 0; color: var(--info);">
                        <i class="fas fa-info-circle"></i> What will be created:
                    </h4>
                    <ul style="margin: var(--space-2) 0;">
                        <li><strong>amenities</strong> - Main amenities table with categories and icons</li>
                        <li><strong>room_amenities</strong> - Links rooms to their amenities</li>
                        <li><strong>40+ Default Amenities</strong> - Pre-loaded with common hotel amenities</li>
                    </ul>
                    <p style="margin-bottom: 0; font-size: var(--font-size-sm); color: var(--gray-600);">
                        This is a one-time setup that will not affect your existing data.
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="stats-grid" style="margin-bottom: var(--space-8);">
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($stats['total_amenities']); ?></div>
                    <div class="stat-label">Total Amenities</div>
                </div>
                <div class="stat-icon primary">
                    <i class="fas fa-concierge-bell"></i>
                </div>
            </div>
            <div class="stat-details">
                <span class="badge badge-success"><?php echo number_format($stats['active_amenities']); ?> active</span>
                <span class="badge badge-outline"><?php echo number_format($stats['total_amenities'] - $stats['active_amenities']); ?> inactive</span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($stats['total_categories']); ?></div>
                    <div class="stat-label">Categories</div>
                </div>
                <div class="stat-icon success">
                    <i class="fas fa-layer-group"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($stats['rooms_with_amenities']); ?></div>
                    <div class="stat-label">Rooms with Amenities</div>
                </div>
                <div class="stat-icon info">
                    <i class="fas fa-bed"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="card" style="margin-bottom: var(--space-6);">
        <div class="card-body">
            <form method="GET" style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: var(--space-3); align-items: end;">
                <div class="form-group" style="margin: 0;">
                    <label for="search" class="form-label">Search Amenities</label>
                    <input type="text" 
                           id="search" 
                           name="search" 
                           class="form-input" 
                           value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"
                           placeholder="Search by name or description...">
                </div>
                
                <div class="form-group" style="margin: 0;">
                    <label for="category" class="form-label">Category</label>
                    <select id="category" name="category" class="form-select">
                        <option value="">All Categories</option>
                        <?php
                        $available_categories = ['Basic', 'Premium', 'Luxury', 'Technology', 'Bathroom', 'Kitchen', 'Entertainment', 'Business', 'Accessibility', 'Other'];
                        foreach ($available_categories as $cat): ?>
                            <option value="<?php echo $cat; ?>" <?php echo $filter_category === $cat ? 'selected' : ''; ?>>
                                <?php echo $cat; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group" style="margin: 0;">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $filter_status === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo $filter_status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                
                <div style="display: flex; gap: var(--space-2);">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <a href="?" class="btn btn-outline">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Categories Overview -->
    <div class="card" style="margin-bottom: var(--space-6);">
        <div class="card-header">
            <h3 class="card-title">Categories Overview</h3>
            <p class="card-subtitle">Amenities grouped by category</p>
        </div>
        <div class="card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--space-4);">
                <?php foreach ($categories as $category): ?>
                    <div class="category-card">
                        <div class="category-header">
                            <h4><?php echo htmlspecialchars($category['category'], ENT_QUOTES, 'UTF-8'); ?></h4>
                            <span class="category-count"><?php echo $category['total_amenities']; ?></span>
                        </div>
                        <div class="category-stats">
                            <span class="badge badge-success"><?php echo $category['active_amenities']; ?> active</span>
                            <?php if ($category['total_amenities'] - $category['active_amenities'] > 0): ?>
                                <span class="badge badge-outline"><?php echo $category['total_amenities'] - $category['active_amenities']; ?> inactive</span>
                            <?php endif; ?>
                        </div>
                        <a href="?category=<?php echo urlencode($category['category']); ?>" class="category-link">View amenities</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Amenities List -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-concierge-bell" style="color: var(--primary); margin-right: var(--space-2);"></i>
                Amenities Management
                <?php if ($filter_category): ?>
                    <span style="font-weight: var(--font-weight-normal); color: var(--gray-600);">
                        - <?php echo htmlspecialchars($filter_category, ENT_QUOTES, 'UTF-8'); ?> Category
                    </span>
                <?php endif; ?>
            </h3>
            <p class="card-subtitle">Manage hotel amenities and features</p>
        </div>
        
        <div class="table-container">
            <?php if (empty($amenities)): ?>
                <div style="text-align: center; padding: var(--space-8); color: var(--gray-500);">
                    <i class="fas fa-concierge-bell" style="font-size: var(--font-size-2xl); margin-bottom: var(--space-4); opacity: 0.5;"></i>
                    <h3>No Amenities Found</h3>
                    <p style="margin-bottom: var(--space-4);">
                        <?php if (!empty($search) || !empty($filter_category) || !empty($filter_status)): ?>
                            No amenities match your current filters. Try adjusting your search criteria.
                        <?php else: ?>
                            Start by adding your first amenity to enhance room features.
                        <?php endif; ?>
                    </p>
                    <?php if (empty($search) && empty($filter_category) && empty($filter_status)): ?>
                        <button type="button" class="btn btn-primary" onclick="showAddModal()">
                            <i class="fas fa-plus"></i> Add First Amenity
                        </button>
                    <?php else: ?>
                        <a href="?" class="btn btn-outline">Clear Filters</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Amenity</th>
                            <th>Category</th>
                            <th>Usage</th>
                            <th>Sort Order</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($amenities as $amenity): ?>
                            <tr class="<?php echo !$amenity['is_active'] ? 'row-inactive' : ''; ?>">
                                <td>
                                    <div style="display: flex; align-items: center; gap: var(--space-3);">
                                        <?php if ($amenity['icon']): ?>
                                            <div style="width: 32px; text-align: center; color: var(--primary);">
                                                <i class="<?php echo htmlspecialchars($amenity['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <div style="font-weight: var(--font-weight-semibold); color: var(--gray-900);">
                                                <?php echo htmlspecialchars($amenity['name'], ENT_QUOTES, 'UTF-8'); ?>
                                            </div>
                                            <?php if (!empty($amenity['description'])): ?>
                                                <div style="font-size: var(--font-size-sm); color: var(--gray-600); margin-top: var(--space-1);">
                                                    <?php echo htmlspecialchars(substr($amenity['description'], 0, 60), ENT_QUOTES, 'UTF-8'); ?>
                                                    <?php if (strlen($amenity['description']) > 60): ?>...<?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-outline badge-<?php echo strtolower($amenity['category']); ?>">
                                        <?php echo htmlspecialchars($amenity['category'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($amenity['room_count'] > 0): ?>
                                        <div>
                                            <strong><?php echo number_format($amenity['room_count']); ?></strong> room<?php echo $amenity['room_count'] != 1 ? 's' : ''; ?>
                                        </div>
                                        <?php if ($amenity['room_numbers']): ?>
                                            <div style="font-size: var(--font-size-xs); color: var(--gray-600); margin-top: var(--space-1);" title="<?php echo htmlspecialchars($amenity['room_numbers'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php 
                                                $room_list = explode(', ', $amenity['room_numbers']);
                                                echo implode(', ', array_slice($room_list, 0, 3));
                                                if (count($room_list) > 3) echo ', +' . (count($room_list) - 3) . ' more';
                                                ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: var(--gray-500);">Not used</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="color: var(--gray-600);">
                                        <?php echo number_format($amenity['sort_order']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($amenity['is_active']): ?>
                                        <span class="badge badge-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge badge-outline">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="color: var(--gray-600); font-size: var(--font-size-sm);">
                                        <?php echo formatDate($amenity['created_at'], 'M d, Y'); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button type="button" class="btn btn-xs btn-outline" 
                                                onclick="editAmenity(<?php echo htmlspecialchars(json_encode($amenity), ENT_QUOTES, 'UTF-8'); ?>)" 
                                                title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Toggle status?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?php echo $amenity['id']; ?>">
                                            <button type="submit" class="btn btn-xs <?php echo $amenity['is_active'] ? 'btn-warning' : 'btn-success'; ?>" 
                                                    title="<?php echo $amenity['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                                <i class="fas fa-<?php echo $amenity['is_active'] ? 'pause' : 'play'; ?>"></i>
                                            </button>
                                        </form>
                                        <?php if ($amenity['room_count'] == 0): ?>
                                            <button type="button" class="btn btn-xs btn-danger" 
                                                    onclick="deleteAmenity(<?php echo $amenity['id']; ?>, '<?php echo htmlspecialchars($amenity['name'], ENT_QUOTES, 'UTF-8'); ?>')" 
                                                    title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-xs btn-outline" 
                                                    disabled 
                                                    title="Cannot delete - used by <?php echo $amenity['room_count']; ?> room(s)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add/Edit Amenity Modal -->
<div class="modal" id="amenityModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Add Amenity</h3>
                <button type="button" class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" id="amenityForm">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="amenityId" value="">
                    
                    <div class="form-group">
                        <label for="name" class="form-label">
                            Amenity Name <span class="required">*</span>
                        </label>
                        <input type="text" 
                               id="name" 
                               name="name" 
                               class="form-input" 
                               required 
                               placeholder="e.g., WiFi, Air Conditioning">
                    </div>
                    
                    <div class="form-group">
                        <label for="description" class="form-label">Description</label>
                        <textarea id="description" 
                                  name="description" 
                                  class="form-textarea" 
                                  rows="2" 
                                  placeholder="Brief description of the amenity..."></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="category" class="form-label">
                                Category <span class="required">*</span>
                            </label>
                            <select id="category" name="category" class="form-select" required>
                                <option value="">Select category...</option>
                                <option value="Basic">Basic</option>
                                <option value="Premium">Premium</option>
                                <option value="Luxury">Luxury</option>
                                <option value="Technology">Technology</option>
                                <option value="Bathroom">Bathroom</option>
                                <option value="Kitchen">Kitchen</option>
                                <option value="Entertainment">Entertainment</option>
                                <option value="Business">Business</option>
                                <option value="Accessibility">Accessibility</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="sort_order" class="form-label">Sort Order</label>
                            <input type="number" 
                                   id="sort_order" 
                                   name="sort_order" 
                                   class="form-input" 
                                   value="0"
                                   min="0"
                                   placeholder="0">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="icon" class="form-label">Font Awesome Icon</label>
                        <input type="text" 
                               id="icon" 
                               name="icon" 
                               class="form-input" 
                               placeholder="e.g., fas fa-wifi, fas fa-bath">
                        <div class="form-help">
                            Visit <a href="https://fontawesome.com/icons" target="_blank">FontAwesome</a> for icon names
                        </div>
                    </div>
                    
                    <div class="form-group" id="statusGroup" style="display: none;">
                        <label class="form-checkbox">
                            <input type="checkbox" id="is_active" name="is_active" checked>
                            <span class="checkmark"></span>
                            Active (available for assignment)
                        </label>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="fas fa-save"></i> Save Amenity
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Form -->
<form method="POST" id="deleteForm" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteId" value="">
</form>

<!-- Include styles and scripts -->
<?php 
$additional_scripts = '
<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: var(--space-6);
}

.action-buttons {
    display: flex;
    gap: var(--space-2);
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-4);
}

.required {
    color: var(--danger);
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

.category-card {
    padding: var(--space-4);
    border: 1px solid var(--gray-200);
    border-radius: var(--radius-md);
    transition: var(--transition);
}

.category-card:hover {
    border-color: var(--primary);
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.1);
}

.category-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: var(--space-2);
}

.category-header h4 {
    margin: 0;
    color: var(--gray-900);
    font-size: var(--font-size-base);
}

.category-count {
    background: var(--primary);
    color: var(--white);
    padding: var(--space-1) var(--space-2);
    border-radius: var(--radius-full);
    font-size: var(--font-size-sm);
    font-weight: var(--font-weight-semibold);
}

.category-stats {
    margin-bottom: var(--space-3);
    display: flex;
    gap: var(--space-2);
}

.category-link {
    color: var(--primary);
    text-decoration: none;
    font-size: var(--font-size-sm);
    transition: var(--transition);
}

.category-link:hover {
    color: var(--primary-dark);
    text-decoration: underline;
}

.row-inactive {
    opacity: 0.6;
}

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    padding: var(--space-4);
}

.modal.show {
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-dialog {
    background: var(--white);
    border-radius: var(--radius-lg);
    max-width: 600px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-header {
    padding: var(--space-6);
    border-bottom: 1px solid var(--gray-200);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.modal-header h3 {
    margin: 0;
    font-size: var(--font-size-xl);
    color: var(--gray-900);
}

.modal-close {
    background: none;
    border: none;
    font-size: var(--font-size-2xl);
    color: var(--gray-500);
    cursor: pointer;
    padding: 0;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-close:hover {
    color: var(--gray-700);
}

.modal-body {
    padding: var(--space-6);
}

.modal-footer {
    padding: var(--space-6);
    border-top: 1px solid var(--gray-200);
    display: flex;
    gap: var(--space-3);
    justify-content: flex-end;
}

.form-checkbox {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    cursor: pointer;
}

.form-checkbox input[type="checkbox"] {
    margin: 0;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .modal-dialog {
        margin: 0;
        max-height: 100vh;
        border-radius: 0;
    }
}
</style>

<script>
function showAddModal() {
    document.getElementById("modalTitle").textContent = "Add Amenity";
    document.getElementById("formAction").value = "add";
    document.getElementById("amenityId").value = "";
    document.getElementById("submitBtn").innerHTML = "<i class=\"fas fa-save\"></i> Save Amenity";
    document.getElementById("statusGroup").style.display = "none";
    
    // Reset form
    document.getElementById("amenityForm").reset();
    document.querySelector("input[name=\"csrf_token\"]").value = "' . generateCSRFToken() . '";
    
    // Show modal
    document.getElementById("amenityModal").classList.add("show");
}

function editAmenity(amenity) {
    document.getElementById("modalTitle").textContent = "Edit Amenity";
    document.getElementById("formAction").value = "edit";
    document.getElementById("amenityId").value = amenity.id;
    document.getElementById("submitBtn").innerHTML = "<i class=\"fas fa-save\"></i> Update Amenity";
    document.getElementById("statusGroup").style.display = "block";
    
    // Populate form
    document.getElementById("name").value = amenity.name;
    document.getElementById("description").value = amenity.description || "";
    document.getElementById("icon").value = amenity.icon || "";
    document.getElementById("category").value = amenity.category;
    document.getElementById("sort_order").value = amenity.sort_order || 0;
    document.getElementById("is_active").checked = amenity.is_active == 1;
    
    // Show modal
    document.getElementById("amenityModal").classList.add("show");
}

function deleteAmenity(id, name) {
    if (confirm(`Are you sure you want to delete the amenity "${name}"?\n\nThis action cannot be undone.`)) {
        document.getElementById("deleteId").value = id;
        document.getElementById("deleteForm").submit();
    }
}

function closeModal() {
    document.getElementById("amenityModal").classList.remove("show");
}

// Close modal when clicking outside
document.getElementById("amenityModal").addEventListener("click", function(e) {
    if (e.target === this) {
        closeModal();
    }
});

// Close modal on escape key
document.addEventListener("keydown", function(e) {
    if (e.key === "Escape") {
        closeModal();
    }
});
</script>
';

include '../../includes/footer.php';
?>
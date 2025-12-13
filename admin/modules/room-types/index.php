<?php
/**
 * Room Types Management
 * 
 * Manage hotel room types with CRUD operations
 * Professional interface with statistics and filtering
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
$page_title = 'Room Types';
$page_subtitle = 'Manage Hotel Room Types and Categories';
$page_css = [];

// Initialize variables
$room_types = [];
$errors = [];
$success = '';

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
                    $type_name = sanitize($_POST['type_name']);
                    $base_price = floatval($_POST['base_price']);
                    $description = sanitize($_POST['description']);
                    $max_occupancy = intval($_POST['max_occupancy']);
                    
                    // Validation
                    if (empty($type_name)) {
                        throw new Exception("Room type name is required.");
                    }
                    if ($base_price <= 0) {
                        throw new Exception("Base price must be greater than 0.");
                    }
                    if ($max_occupancy <= 0) {
                        throw new Exception("Max occupancy must be greater than 0.");
                    }
                    
                    // Check if type name already exists
                    $check_stmt = $conn->prepare("SELECT id FROM room_types WHERE type_name = ?");
                    $check_stmt->bind_param("s", $type_name);
                    $check_stmt->execute();
                    if ($check_stmt->get_result()->num_rows > 0) {
                        throw new Exception("A room type with this name already exists.");
                    }
                    $check_stmt->close();
                    
                    // Insert new room type
                    $insert_stmt = $conn->prepare("INSERT INTO room_types (type_name, base_price, description, max_occupancy) VALUES (?, ?, ?, ?)");
                    $insert_stmt->bind_param("sdsi", $type_name, $base_price, $description, $max_occupancy);
                    $insert_stmt->execute();
                    $insert_stmt->close();
                    
                    $success = "Room type '{$type_name}' added successfully!";
                    break;
                    
                case 'edit':
                    $id = intval($_POST['id']);
                    $type_name = sanitize($_POST['type_name']);
                    $base_price = floatval($_POST['base_price']);
                    $description = sanitize($_POST['description']);
                    $max_occupancy = intval($_POST['max_occupancy']);
                    
                    // Validation
                    if (empty($type_name)) {
                        throw new Exception("Room type name is required.");
                    }
                    if ($base_price <= 0) {
                        throw new Exception("Base price must be greater than 0.");
                    }
                    if ($max_occupancy <= 0) {
                        throw new Exception("Max occupancy must be greater than 0.");
                    }
                    
                    // Check if type name already exists (excluding current record)
                    $check_stmt = $conn->prepare("SELECT id FROM room_types WHERE type_name = ? AND id != ?");
                    $check_stmt->bind_param("si", $type_name, $id);
                    $check_stmt->execute();
                    if ($check_stmt->get_result()->num_rows > 0) {
                        throw new Exception("A room type with this name already exists.");
                    }
                    $check_stmt->close();
                    
                    // Update room type
                    $update_stmt = $conn->prepare("UPDATE room_types SET type_name = ?, base_price = ?, description = ?, max_occupancy = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $update_stmt->bind_param("sdsii", $type_name, $base_price, $description, $max_occupancy, $id);
                    $update_stmt->execute();
                    $update_stmt->close();
                    
                    $success = "Room type '{$type_name}' updated successfully!";
                    break;
                    
                case 'delete':
                    $id = intval($_POST['id']);
                    
                    // Check if room type is being used by any rooms
                    $usage_check = $conn->prepare("SELECT COUNT(*) as count FROM rooms WHERE room_type_id = ?");
                    $usage_check->bind_param("i", $id);
                    $usage_check->execute();
                    $usage_result = $usage_check->get_result()->fetch_assoc();
                    $room_count = $usage_result['count'];
                    $usage_check->close();
                    
                    if ($room_count > 0) {
                        throw new Exception("Cannot delete this room type. It is currently used by {$room_count} room(s).");
                    }
                    
                    // Delete room type
                    $delete_stmt = $conn->prepare("DELETE FROM room_types WHERE id = ?");
                    $delete_stmt->bind_param("i", $id);
                    $delete_stmt->execute();
                    $delete_stmt->close();
                    
                    $success = "Room type deleted successfully!";
                    break;
                    
                default:
                    throw new Exception("Invalid action specified.");
            }
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}

// Get all room types with room counts
try {
    $room_types_query = "
        SELECT rt.*, 
               COUNT(r.id) as room_count,
               AVG(r.price_per_night) as avg_room_price,
               SUM(CASE WHEN r.status = 'Available' THEN 1 ELSE 0 END) as available_rooms,
               SUM(CASE WHEN r.status = 'Occupied' THEN 1 ELSE 0 END) as occupied_rooms
        FROM room_types rt
        LEFT JOIN rooms r ON rt.id = r.room_type_id
        GROUP BY rt.id, rt.type_name, rt.base_price, rt.description, rt.max_occupancy, rt.created_at, rt.updated_at
        ORDER BY rt.type_name ASC
    ";
    
    $room_types_result = $conn->query($room_types_query);
    $room_types = $room_types_result ? $room_types_result->fetch_all(MYSQLI_ASSOC) : [];
    
    // Get overall statistics
    $stats_query = "
        SELECT 
            COUNT(rt.id) as total_types,
            AVG(rt.base_price) as avg_base_price,
            MIN(rt.base_price) as min_price,
            MAX(rt.base_price) as max_price,
            SUM(r.room_count) as total_rooms
        FROM room_types rt
        LEFT JOIN (
            SELECT room_type_id, COUNT(*) as room_count 
            FROM rooms 
            GROUP BY room_type_id
        ) r ON rt.id = r.room_type_id
    ";
    
    $stats_result = $conn->query($stats_query);
    $stats = $stats_result ? $stats_result->fetch_assoc() : [
        'total_types' => 0, 'avg_base_price' => 0, 'min_price' => 0, 'max_price' => 0, 'total_rooms' => 0
    ];
    
} catch (Exception $e) {
    $errors[] = "Error loading room types: " . $e->getMessage();
}

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <button type="button" class="btn btn-primary" onclick="showAddModal()">
            <i class="fas fa-plus"></i> Add Room Type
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

    <!-- Statistics Cards -->
    <div class="stats-grid" style="margin-bottom: var(--space-8);">
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($stats['total_types']); ?></div>
                    <div class="stat-label">Total Types</div>
                </div>
                <div class="stat-icon primary">
                    <i class="fas fa-th-large"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value">₱<?php echo number_format($stats['avg_base_price'], 0); ?></div>
                    <div class="stat-label">Average Base Price</div>
                </div>
                <div class="stat-icon success">
                    <i class="fas fa-peso-sign"></i>
                </div>
            </div>
            <div class="stat-details">
                <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                    Range: ₱<?php echo number_format($stats['min_price'], 0); ?> - ₱<?php echo number_format($stats['max_price'], 0); ?>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($stats['total_rooms'] ?? 0); ?></div>
                    <div class="stat-label">Total Rooms</div>
                </div>
                <div class="stat-icon info">
                    <i class="fas fa-bed"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Room Types Table -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-th-large" style="color: var(--primary); margin-right: var(--space-2);"></i>
                Room Types Management
            </h3>
            <p class="card-subtitle">Manage room categories and pricing</p>
        </div>
        
        <div class="table-container">
            <?php if (empty($room_types)): ?>
                <div style="text-align: center; padding: var(--space-8); color: var(--gray-500);">
                    <i class="fas fa-th-large" style="font-size: var(--font-size-2xl); margin-bottom: var(--space-4); opacity: 0.5;"></i>
                    <h3>No Room Types Found</h3>
                    <p style="margin-bottom: var(--space-4);">Start by adding your first room type to organize your rooms.</p>
                    <button type="button" class="btn btn-primary" onclick="showAddModal()">
                        <i class="fas fa-plus"></i> Add First Room Type
                    </button>
                </div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Type Name</th>
                            <th>Base Price</th>
                            <th>Max Occupancy</th>
                            <th>Rooms Count</th>
                            <th>Avg. Room Price</th>
                            <th>Availability</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($room_types as $room_type): ?>
                            <tr>
                                <td>
                                    <div style="font-weight: var(--font-weight-semibold); color: var(--gray-900);">
                                        <?php echo htmlspecialchars($room_type['type_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <?php if (!empty($room_type['description'])): ?>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600); margin-top: var(--space-1);">
                                            <?php echo htmlspecialchars(substr($room_type['description'], 0, 50), ENT_QUOTES, 'UTF-8'); ?>
                                            <?php if (strlen($room_type['description']) > 50): ?>...<?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="font-weight: var(--font-weight-semibold); color: var(--success);">
                                        ₱<?php echo number_format($room_type['base_price'], 2); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-outline badge-info">
                                        <?php echo $room_type['max_occupancy']; ?> <?php echo $room_type['max_occupancy'] == 1 ? 'guest' : 'guests'; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($room_type['room_count'] > 0): ?>
                                        <a href="../rooms/?type=<?php echo urlencode($room_type['type_name']); ?>" class="text-link">
                                            <?php echo number_format($room_type['room_count']); ?> rooms
                                        </a>
                                    <?php else: ?>
                                        <span style="color: var(--gray-500);">No rooms</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($room_type['avg_room_price']): ?>
                                        ₱<?php echo number_format($room_type['avg_room_price'], 0); ?>
                                    <?php else: ?>
                                        <span style="color: var(--gray-500);">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($room_type['room_count'] > 0): ?>
                                        <div style="display: flex; gap: var(--space-2); align-items: center;">
                                            <span class="badge badge-success">
                                                <?php echo $room_type['available_rooms']; ?> available
                                            </span>
                                            <?php if ($room_type['occupied_rooms'] > 0): ?>
                                                <span class="badge badge-warning">
                                                    <?php echo $room_type['occupied_rooms']; ?> occupied
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: var(--gray-500);">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="color: var(--gray-600); font-size: var(--font-size-sm);">
                                        <?php echo formatDate($room_type['created_at'], 'M d, Y'); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button type="button" class="btn btn-sm btn-outline" 
                                                onclick="editRoomType(<?php echo htmlspecialchars(json_encode($room_type), ENT_QUOTES, 'UTF-8'); ?>)" 
                                                title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($room_type['room_count'] == 0): ?>
                                            <button type="button" class="btn btn-sm btn-danger" 
                                                    onclick="deleteRoomType(<?php echo $room_type['id']; ?>, '<?php echo htmlspecialchars($room_type['type_name'], ENT_QUOTES, 'UTF-8'); ?>')" 
                                                    title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-sm btn-outline" 
                                                    disabled 
                                                    title="Cannot delete - has <?php echo $room_type['room_count']; ?> room(s)">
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

<!-- Add/Edit Room Type Modal -->
<div class="modal" id="roomTypeModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Add Room Type</h3>
                <button type="button" class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" id="roomTypeForm">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="roomTypeId" value="">
                    
                    <div class="form-group">
                        <label for="type_name" class="form-label">
                            Room Type Name <span class="required">*</span>
                        </label>
                        <input type="text" 
                               id="type_name" 
                               name="type_name" 
                               class="form-input" 
                               required 
                               placeholder="e.g., Standard Room, Deluxe Suite">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="base_price" class="form-label">
                                Base Price (₱) <span class="required">*</span>
                            </label>
                            <input type="number" 
                                   id="base_price" 
                                   name="base_price" 
                                   class="form-input" 
                                   required 
                                   min="1" 
                                   step="0.01"
                                   placeholder="2500.00">
                        </div>
                        
                        <div class="form-group">
                            <label for="max_occupancy" class="form-label">
                                Max Occupancy <span class="required">*</span>
                            </label>
                            <select id="max_occupancy" name="max_occupancy" class="form-select" required>
                                <option value="">Select...</option>
                                <option value="1">1 Guest</option>
                                <option value="2">2 Guests</option>
                                <option value="3">3 Guests</option>
                                <option value="4">4 Guests</option>
                                <option value="5">5 Guests</option>
                                <option value="6">6 Guests</option>
                                <option value="8">8 Guests</option>
                                <option value="10">10+ Guests</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="description" class="form-label">Description</label>
                        <textarea id="description" 
                                  name="description" 
                                  class="form-textarea" 
                                  rows="3" 
                                  placeholder="Describe the room type features and amenities..."></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="fas fa-save"></i> Save Room Type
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

<!-- Styles -->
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

.text-link {
    color: var(--primary);
    text-decoration: none;
    transition: var(--transition);
}

.text-link:hover {
    color: var(--primary-dark);
    text-decoration: underline;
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
    max-width: 500px;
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

<!-- JavaScript -->
<script>
function showAddModal() {
    document.getElementById('modalTitle').textContent = 'Add Room Type';
    document.getElementById('formAction').value = 'add';
    document.getElementById('roomTypeId').value = '';
    document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Save Room Type';
    
    // Reset form
    document.getElementById('roomTypeForm').reset();
    document.querySelector('input[name="csrf_token"]').value = '<?php echo generateCSRFToken(); ?>';
    
    // Show modal
    document.getElementById('roomTypeModal').classList.add('show');
}

function editRoomType(roomType) {
    document.getElementById('modalTitle').textContent = 'Edit Room Type';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('roomTypeId').value = roomType.id;
    document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Update Room Type';
    
    // Populate form
    document.getElementById('type_name').value = roomType.type_name;
    document.getElementById('base_price').value = roomType.base_price;
    document.getElementById('max_occupancy').value = roomType.max_occupancy;
    document.getElementById('description').value = roomType.description || '';
    
    // Show modal
    document.getElementById('roomTypeModal').classList.add('show');
}

function deleteRoomType(id, typeName) {
    if (confirm(`Are you sure you want to delete the room type "${typeName}"?\n\nThis action cannot be undone.`)) {
        document.getElementById('deleteId').value = id;
        document.getElementById('deleteForm').submit();
    }
}

function closeModal() {
    document.getElementById('roomTypeModal').classList.remove('show');
}

// Close modal when clicking outside
document.getElementById('roomTypeModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

// Close modal on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeModal();
    }
});
</script>

<?php include '../../includes/footer.php'; ?>
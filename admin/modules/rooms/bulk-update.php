<?php
/**
 * Bulk Update Rooms
 * 
 * Update multiple rooms at once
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
$page_title = 'Bulk Update Rooms';
$page_subtitle = 'Update multiple rooms at once';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$rooms = [];
$room_types = [];

// Fetch room types for dropdown
try {
    $room_type_query = $conn->query("SELECT id, type_name FROM room_types ORDER BY type_name");
    if ($room_type_query) {
        $room_types = $room_type_query->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    $errors[] = "Error loading room types: " . $e->getMessage();
}

// Fetch all rooms
try {
    $rooms_query = $conn->query("
        SELECT r.*, rt.type_name 
        FROM rooms r 
        LEFT JOIN room_types rt ON r.room_type_id = rt.id 
        ORDER BY r.room_number
    ");
    if ($rooms_query) {
        $rooms = $rooms_query->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    $errors[] = "Error loading rooms: " . $e->getMessage();
}

// Handle bulk update submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_update'])) {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Invalid security token. Please try again.";
    } else {
        $selected_rooms = isset($_POST['selected_rooms']) ? $_POST['selected_rooms'] : [];
        $update_type = sanitize($_POST['update_type']);
        $update_value = sanitize($_POST['update_value']);
        
        if (empty($selected_rooms)) {
            $errors[] = "Please select at least one room to update.";
        } else if (empty($update_type)) {
            $errors[] = "Please select what to update.";
        } else if (empty($update_value) && $update_value !== '0') {
            $errors[] = "Please provide an update value.";
        } else {
            // Prepare update query based on update type
            $update_count = 0;
            
            try {
                $conn->begin_transaction();
                
                foreach ($selected_rooms as $room_id) {
                    $room_id = (int) $room_id;
                    $update_query = "";
                    
                    switch ($update_type) {
                        case 'status':
                            $update_query = "UPDATE rooms SET status = ? WHERE id = ?";
                            $stmt = $conn->prepare($update_query);
                            $stmt->bind_param("si", $update_value, $room_id);
                            break;
                            
                        case 'price':
                            $price = (float) $update_value;
                            if ($price <= 0) {
                                throw new Exception("Price must be greater than 0");
                            }
                            $update_query = "UPDATE rooms SET price_per_night = ? WHERE id = ?";
                            $stmt = $conn->prepare($update_query);
                            $stmt->bind_param("di", $price, $room_id);
                            break;
                            
                        case 'floor':
                            $floor = (int) $update_value;
                            if ($floor < 0) {
                                throw new Exception("Floor must be a valid number");
                            }
                            $update_query = "UPDATE rooms SET floor = ? WHERE id = ?";
                            $stmt = $conn->prepare($update_query);
                            $stmt->bind_param("ii", $floor, $room_id);
                            break;
                            
                        case 'room_type':
                            $room_type_id = (int) $update_value;
                            $update_query = "UPDATE rooms SET room_type_id = ? WHERE id = ?";
                            $stmt = $conn->prepare($update_query);
                            $stmt->bind_param("ii", $room_type_id, $room_id);
                            break;
                            
                        default:
                            throw new Exception("Invalid update type selected");
                    }
                    
                    if ($stmt->execute()) {
                        $update_count++;
                    }
                    $stmt->close();
                }
                
                $conn->commit();
                $success = "Successfully updated $update_count room(s).";
                
                // Refresh room list
                $rooms_query = $conn->query("
                    SELECT r.*, rt.type_name 
                    FROM rooms r 
                    LEFT JOIN room_types rt ON r.room_type_id = rt.id 
                    ORDER BY r.room_number
                ");
                if ($rooms_query) {
                    $rooms = $rooms_query->fetch_all(MYSQLI_ASSOC);
                }
                
            } catch (Exception $e) {
                $conn->rollback();
                $errors[] = "Error updating rooms: " . $e->getMessage();
            }
        }
    }
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <a href="index.php" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i> Back to Rooms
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

    <form method="POST" id="bulkUpdateForm">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        
        <!-- Update Options -->
        <div class="card" style="margin-bottom: var(--space-6);">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-cog" style="color: var(--primary); margin-right: var(--space-2);"></i>
                    Bulk Update Options
                </h3>
                <p class="card-subtitle">Select what you want to update and the new value</p>
            </div>
            <div style="padding: var(--space-6);">
                <div class="form-row">
                    <div class="form-group">
                        <label for="update_type" class="form-label">
                            <i class="fas fa-list"></i> What to Update
                        </label>
                        <select id="update_type" name="update_type" class="form-input" required onchange="showUpdateField()">
                            <option value="">Select update type</option>
                            <option value="status">Room Status</option>
                            <option value="price">Price per Night</option>
                            <option value="floor">Floor Number</option>
                            <option value="room_type">Room Type</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="update_value" class="form-label">
                            <i class="fas fa-edit"></i> New Value
                        </label>
                        
                        <!-- Status dropdown -->
                        <select id="status_value" name="update_value" class="form-input" style="display: none;">
                            <option value="">Select status</option>
                            <option value="Available">🟢 Available</option>
                            <option value="Occupied">🔴 Occupied</option>
                            <option value="Maintenance">🟡 Maintenance</option>
                            <option value="Reserved">🟠 Reserved</option>
                            <option value="Out of Order">⚫ Out of Order</option>
                        </select>
                        
                        <!-- Price input -->
                        <input type="number" id="price_value" name="update_value" class="form-input" 
                               min="1" step="0.01" placeholder="0.00" style="display: none;">
                        
                        <!-- Floor input -->
                        <input type="number" id="floor_value" name="update_value" class="form-input" 
                               min="0" max="50" placeholder="Floor number" style="display: none;">
                        
                        <!-- Room type dropdown -->
                        <select id="room_type_value" name="update_value" class="form-input" style="display: none;">
                            <option value="">Select room type</option>
                            <?php foreach ($room_types as $type): ?>
                                <option value="<?php echo $type['id']; ?>">
                                    <?php echo htmlspecialchars($type['type_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        
                        <!-- Default text -->
                        <div id="select_type_first" style="padding: var(--space-3); background: var(--gray-50); border-radius: var(--radius-md); color: var(--gray-600);">
                            Please select what to update first
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Room Selection -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-check-square" style="color: var(--success); margin-right: var(--space-2);"></i>
                    Select Rooms to Update
                </h3>
                <div style="display: flex; gap: var(--space-3);">
                    <button type="button" class="btn btn-sm btn-outline" onclick="selectAll()">
                        <i class="fas fa-check"></i> Select All
                    </button>
                    <button type="button" class="btn btn-sm btn-outline" onclick="selectNone()">
                        <i class="fas fa-times"></i> Select None
                    </button>
                    <button type="submit" name="bulk_update" class="btn btn-sm btn-primary">
                        <i class="fas fa-save"></i> Update Selected
                    </button>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th width="50">
                                <input type="checkbox" id="selectAllCheckbox" onchange="toggleAll()">
                            </th>
                            <th>Room Number</th>
                            <th>Room Type</th>
                            <th>Floor</th>
                            <th>Current Price</th>
                            <th>Current Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rooms as $room): ?>
                            <tr>
                                <td>
                                    <input type="checkbox" name="selected_rooms[]" 
                                           value="<?php echo $room['id']; ?>" 
                                           class="room-checkbox">
                                </td>
                                <td><?php echo htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($room['type_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo $room['floor']; ?></td>
                                <td>₱<?php echo number_format($room['price_per_night'], 2); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo getRoomStatusClass($room['status']); ?>">
                                        <?php echo $room['status']; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</div>

<!-- Page Specific Styles -->
<style>
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-4);
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}

.alert {
    padding: var(--space-4);
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
    gap: var(--space-3);
}

.alert-error {
    background: #fee2e2;
    border: 1px solid #fecaca;
    color: #dc2626;
}

.alert-success {
    background: #dcfce7;
    border: 1px solid #bbf7d0;
    color: #166534;
}

.table-responsive {
    overflow-x: auto;
}

.badge-available { background: #dcfce7; color: #166534; }
.badge-occupied { background: #fee2e2; color: #dc2626; }
.badge-maintenance { background: #fef3c7; color: #92400e; }
.badge-reserved { background: #fed7aa; color: #92400e; }
.badge-out { background: #f3f4f6; color: #374151; }
</style>

<!-- JavaScript -->
<script>
function showUpdateField() {
    const updateType = document.getElementById('update_type').value;
    
    // Hide all fields
    document.getElementById('select_type_first').style.display = 'none';
    document.getElementById('status_value').style.display = 'none';
    document.getElementById('price_value').style.display = 'none';
    document.getElementById('floor_value').style.display = 'none';
    document.getElementById('room_type_value').style.display = 'none';
    
    // Remove name attribute from all
    document.getElementById('status_value').removeAttribute('name');
    document.getElementById('price_value').removeAttribute('name');
    document.getElementById('floor_value').removeAttribute('name');
    document.getElementById('room_type_value').removeAttribute('name');
    
    // Show and enable the appropriate field
    switch(updateType) {
        case 'status':
            document.getElementById('status_value').style.display = 'block';
            document.getElementById('status_value').setAttribute('name', 'update_value');
            break;
        case 'price':
            document.getElementById('price_value').style.display = 'block';
            document.getElementById('price_value').setAttribute('name', 'update_value');
            break;
        case 'floor':
            document.getElementById('floor_value').style.display = 'block';
            document.getElementById('floor_value').setAttribute('name', 'update_value');
            break;
        case 'room_type':
            document.getElementById('room_type_value').style.display = 'block';
            document.getElementById('room_type_value').setAttribute('name', 'update_value');
            break;
        default:
            document.getElementById('select_type_first').style.display = 'block';
    }
}

function toggleAll() {
    const mainCheckbox = document.getElementById('selectAllCheckbox');
    const checkboxes = document.querySelectorAll('.room-checkbox');
    
    checkboxes.forEach(checkbox => {
        checkbox.checked = mainCheckbox.checked;
    });
}

function selectAll() {
    const checkboxes = document.querySelectorAll('.room-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = true;
    });
    document.getElementById('selectAllCheckbox').checked = true;
}

function selectNone() {
    const checkboxes = document.querySelectorAll('.room-checkbox');
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
    });
    document.getElementById('selectAllCheckbox').checked = false;
}

// Form validation
document.getElementById('bulkUpdateForm').addEventListener('submit', function(e) {
    const selectedRooms = document.querySelectorAll('.room-checkbox:checked');
    if (selectedRooms.length === 0) {
        e.preventDefault();
        alert('Please select at least one room to update.');
        return false;
    }
    
    const updateType = document.getElementById('update_type').value;
    if (!updateType) {
        e.preventDefault();
        alert('Please select what to update.');
        return false;
    }
    
    // Check if update value is provided
    let updateValue = '';
    switch(updateType) {
        case 'status':
            updateValue = document.getElementById('status_value').value;
            break;
        case 'price':
            updateValue = document.getElementById('price_value').value;
            break;
        case 'floor':
            updateValue = document.getElementById('floor_value').value;
            break;
        case 'room_type':
            updateValue = document.getElementById('room_type_value').value;
            break;
    }
    
    if (!updateValue) {
        e.preventDefault();
        alert('Please provide a value for the update.');
        return false;
    }
    
    // Confirm action
    if (!confirm(`Are you sure you want to update ${selectedRooms.length} room(s)?`)) {
        e.preventDefault();
        return false;
    }
});

</script>

<?php include '../../includes/footer.php'; ?>
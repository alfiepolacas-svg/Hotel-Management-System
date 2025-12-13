<?php
/**
 * Add New Room
 * 
 * Create new room with complete form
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
$page_title = 'Add New Room';
$page_subtitle = 'Create a new room in the system';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$room_types = [];
$amenities = [];

// Fetch room types for dropdown
try {
    $room_type_query = $conn->query("SELECT id, type_name, base_price FROM room_types ORDER BY type_name");
    if ($room_type_query) {
        $room_types = $room_type_query->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    $errors[] = "Error loading room types: " . $e->getMessage();
}

// Fetch amenities for checkboxes
try {
    $amenities_query = $conn->query("SELECT id, name, icon FROM amenities WHERE is_active = 1 ORDER BY name");
    if ($amenities_query) {
        $amenities = $amenities_query->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    // Amenities table might not exist yet, not critical
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_room'])) {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Invalid security token. Please try again.";
    } else {
        // Get form data
        $room_number = sanitize($_POST['room_number']);
        $room_type_id = (int) $_POST['room_type_id'];
        $floor = (int) $_POST['floor'];
        $price_per_night = (float) $_POST['price_per_night'];
        $status = sanitize($_POST['status']);
        $description = sanitize($_POST['description']);
        $selected_amenities = isset($_POST['amenities']) ? $_POST['amenities'] : [];
        
        // Basic validation
        if (empty($room_number)) $errors[] = "Room number is required.";
        if (empty($room_type_id)) $errors[] = "Please select a room type.";
        if ($floor < 0) $errors[] = "Floor must be a valid number.";
        if ($price_per_night <= 0) $errors[] = "Price per night must be greater than 0.";
        if (empty($status)) $errors[] = "Please select room status.";
        
        // Check for duplicate room number
        if (!empty($room_number)) {
            $check_stmt = $conn->prepare("SELECT id FROM rooms WHERE room_number = ?");
            $check_stmt->bind_param("s", $room_number);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $errors[] = "Room number already exists.";
            }
            $check_stmt->close();
        }
        
        // If no errors, insert room
        if (empty($errors)) {
            try {
                // Start transaction
                $conn->begin_transaction();
                
                // Insert room
                $stmt = $conn->prepare("
                    INSERT INTO rooms (
                        room_number, room_type_id, floor, 
                        price_per_night, status, description, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $stmt->bind_param("siidss", 
                    $room_number, $room_type_id, $floor,
                    $price_per_night, $status, $description
                );
                
                if ($stmt->execute()) {
                    $room_id = $conn->insert_id;
                    
                    // Insert room amenities if any selected
                    if (!empty($selected_amenities)) {
                        $amenity_stmt = $conn->prepare("INSERT INTO room_amenities (room_id, amenity_id) VALUES (?, ?)");
                        foreach ($selected_amenities as $amenity_id) {
                            $amenity_id = (int) $amenity_id;
                            $amenity_stmt->bind_param("ii", $room_id, $amenity_id);
                            $amenity_stmt->execute();
                        }
                        $amenity_stmt->close();
                    }
                    
                    // Commit transaction
                    $conn->commit();
                    
                    $success = "Room added successfully! Room Number: " . $room_number;
                    
                    // Redirect to rooms list after 2 seconds
                    echo "<script>
                        setTimeout(function() {
                            window.location.href = 'index.php';
                        }, 2000);
                    </script>";
                } else {
                    throw new Exception("Error creating room: " . $conn->error);
                }
            } catch (Exception $e) {
                $conn->rollback();
                $errors[] = "Database error: " . $e->getMessage();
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

    <!-- Room Form -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-bed" style="color: var(--primary); margin-right: var(--space-2);"></i>
                New Room Details
            </h3>
            <p class="card-subtitle">Fill in the room information</p>
        </div>
        
        <form method="POST" class="form" style="padding: var(--space-6);">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            
            <!-- Basic Information -->
            <div class="form-row">
                <div class="form-group">
                    <label for="room_number" class="form-label">
                        <i class="fas fa-door-open"></i> Room Number *
                    </label>
                    <input type="text" id="room_number" name="room_number" class="form-input" 
                           placeholder="e.g., 101, 201A"
                           value="<?php echo isset($_POST['room_number']) ? htmlspecialchars($_POST['room_number'], ENT_QUOTES, 'UTF-8') : ''; ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="room_type_id" class="form-label">
                        <i class="fas fa-tags"></i> Room Type *
                    </label>
                    <select id="room_type_id" name="room_type_id" class="form-input" required onchange="updateSuggestedPrice()">
                        <option value="">Select Room Type</option>
                        <?php foreach ($room_types as $type): ?>
                            <option value="<?php echo $type['id']; ?>" 
                                    data-base-price="<?php echo $type['base_price']; ?>"
                                    <?php echo (isset($_POST['room_type_id']) && $_POST['room_type_id'] == $type['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['type_name'], ENT_QUOTES, 'UTF-8'); ?>
                                (Base: ₱<?php echo number_format($type['base_price'], 2); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <!-- Location and Pricing -->
            <div class="form-row">
                <div class="form-group">
                    <label for="floor" class="form-label">
                        <i class="fas fa-building"></i> Floor *
                    </label>
                    <input type="number" id="floor" name="floor" class="form-input" 
                           min="0" max="50"
                           value="<?php echo isset($_POST['floor']) ? $_POST['floor'] : '1'; ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="price_per_night" class="form-label">
                        <i class="fas fa-peso-sign"></i> Price per Night *
                    </label>
                    <input type="number" id="price_per_night" name="price_per_night" class="form-input" 
                           min="1" step="0.01"
                           value="<?php echo isset($_POST['price_per_night']) ? $_POST['price_per_night'] : ''; ?>" 
                           placeholder="0.00"
                           required>
                    <small class="form-help" id="price_suggestion"></small>
                </div>
            </div>
            
            <!-- Status -->
            <div class="form-group">
                <label for="status" class="form-label">
                    <i class="fas fa-info-circle"></i> Status *
                </label>
                <select id="status" name="status" class="form-input" required>
                    <option value="">Select Status</option>
                    <option value="Available" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Available') ? 'selected' : ''; ?>>
                        🟢 Available
                    </option>
                    <option value="Occupied" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Occupied') ? 'selected' : ''; ?>>
                        🔴 Occupied
                    </option>
                    <option value="Maintenance" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Maintenance') ? 'selected' : ''; ?>>
                        🟡 Maintenance
                    </option>
                    <option value="Reserved" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Reserved') ? 'selected' : ''; ?>>
                        🟠 Reserved
                    </option>
                    <option value="Out of Order" <?php echo (isset($_POST['status']) && $_POST['status'] == 'Out of Order') ? 'selected' : ''; ?>>
                        ⚫ Out of Order
                    </option>
                </select>
            </div>
            
            <!-- Description -->
            <div class="form-group">
                <label for="description" class="form-label">
                    <i class="fas fa-align-left"></i> Description
                </label>
                <textarea id="description" name="description" class="form-input" rows="3"
                          placeholder="Additional room details, special features, view, etc."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description'], ENT_QUOTES, 'UTF-8') : ''; ?></textarea>
            </div>
            
            <?php if (!empty($amenities)): ?>
            <!-- Amenities -->
            <div class="form-group">
                <label class="form-label">
                    <i class="fas fa-check-square"></i> Room Amenities
                </label>
                <div class="amenities-grid">
                    <?php foreach ($amenities as $amenity): ?>
                        <label class="amenity-checkbox">
                            <input type="checkbox" name="amenities[]" value="<?php echo $amenity['id']; ?>"
                                   <?php echo (isset($_POST['amenities']) && in_array($amenity['id'], $_POST['amenities'])) ? 'checked' : ''; ?>>
                            <span class="amenity-label">
                                <?php if ($amenity['icon']): ?>
                                    <i class="<?php echo htmlspecialchars($amenity['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                                <?php endif; ?>
                                <?php echo htmlspecialchars($amenity['name'], ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Form Actions -->
            <div style="display: flex; gap: var(--space-3); justify-content: flex-end; margin-top: var(--space-6);">
                <a href="index.php" class="btn btn-outline">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" name="add_room" class="btn btn-primary">
                    <i class="fas fa-save"></i> Create Room
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Page Specific Styles -->
<style>
.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-4);
    margin-bottom: var(--space-4);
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

.form-help {
    color: var(--gray-600);
    font-size: var(--font-size-sm);
    margin-top: var(--space-1);
}

.amenities-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: var(--space-2);
    margin-top: var(--space-2);
}

.amenity-checkbox {
    display: flex;
    align-items: center;
    padding: var(--space-2);
    border: 1px solid var(--gray-200);
    border-radius: var(--radius-md);
    cursor: pointer;
    transition: all 0.2s;
}

.amenity-checkbox:hover {
    background: var(--gray-50);
    border-color: var(--primary);
}

.amenity-checkbox input[type="checkbox"] {
    margin-right: var(--space-2);
}

.amenity-checkbox input[type="checkbox"]:checked + .amenity-label {
    color: var(--primary);
    font-weight: 500;
}

.amenity-label {
    display: flex;
    align-items: center;
    gap: var(--space-2);
}
</style>

<!-- JavaScript for form interactions -->
<script>
function updateSuggestedPrice() {
    const roomTypeSelect = document.getElementById('room_type_id');
    const selectedOption = roomTypeSelect.options[roomTypeSelect.selectedIndex];
    const basePrice = selectedOption.getAttribute('data-base-price');
    const priceSuggestion = document.getElementById('price_suggestion');
    const priceInput = document.getElementById('price_per_night');
    
    if (basePrice) {
        priceSuggestion.textContent = `Suggested price based on room type: ₱${parseFloat(basePrice).toLocaleString('en-US', {minimumFractionDigits: 2})}`;
        
        // Only set price if field is empty
        if (!priceInput.value) {
            priceInput.value = basePrice;
        }
    } else {
        priceSuggestion.textContent = '';
    }
}

// Initialize form
document.addEventListener('DOMContentLoaded', function() {
    // Set default floor if empty
    const floorInput = document.getElementById('floor');
    if (!floorInput.value) {
        floorInput.value = '1';
    }
    
    // Update price suggestion if room type is selected
    updateSuggestedPrice();
});
</script>

<?php include '../../includes/footer.php'; ?>
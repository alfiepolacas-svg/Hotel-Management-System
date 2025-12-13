<?php
/**
 * Add Room Type
 * 
 * Standalone form for adding new room types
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
$page_title = 'Add Room Type';
$page_subtitle = 'Create a new room type category';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        $errors[] = "Invalid security token. Please try again.";
    } else {
        try {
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
            
            // Reset form on success
            $_POST = [];
            
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <a href="./" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i> Back to Room Types
        </a>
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
            <div>
                <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                <div style="margin-top: var(--space-2);">
                    <a href="./" class="text-link">View all room types</a> or 
                    <a href="#" onclick="resetForm()" class="text-link">add another</a>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Add Room Type Form -->
    <div class="card" style="max-width: 600px; margin: 0 auto;">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-plus" style="color: var(--primary); margin-right: var(--space-2);"></i>
                Add New Room Type
            </h3>
            <p class="card-subtitle">Create a new room category with pricing and specifications</p>
        </div>
        
        <form method="POST" class="card-body">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="form-group">
                <label for="type_name" class="form-label">
                    Room Type Name <span class="required">*</span>
                </label>
                <input type="text" 
                       id="type_name" 
                       name="type_name" 
                       class="form-input" 
                       required 
                       value="<?php echo htmlspecialchars($_POST['type_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                       placeholder="e.g., Standard Room, Deluxe Suite, Presidential Suite">
                <div class="form-help">
                    Choose a descriptive name that guests will easily understand
                </div>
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
                           value="<?php echo htmlspecialchars($_POST['base_price'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                           placeholder="2500.00">
                    <div class="form-help">Starting price for this room type</div>
                </div>
                
                <div class="form-group">
                    <label for="max_occupancy" class="form-label">
                        Max Occupancy <span class="required">*</span>
                    </label>
                    <select id="max_occupancy" name="max_occupancy" class="form-select" required>
                        <option value="">Select maximum guests...</option>
                        <?php for($i = 1; $i <= 10; $i++): ?>
                            <option value="<?php echo $i; ?>" 
                                    <?php echo (($_POST['max_occupancy'] ?? '') == $i) ? 'selected' : ''; ?>>
                                <?php echo $i; ?> <?php echo $i == 1 ? 'Guest' : 'Guests'; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    <div class="form-help">Maximum number of guests allowed</div>
                </div>
            </div>
            
            <div class="form-group">
                <label for="description" class="form-label">Description</label>
                <textarea id="description" 
                          name="description" 
                          class="form-textarea" 
                          rows="4" 
                          placeholder="Describe the room type features, amenities, and what makes it special..."><?php echo htmlspecialchars($_POST['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                <div class="form-help">
                    Detailed description of the room type, amenities, and features (optional)
                </div>
            </div>
            
            <div class="form-group" style="margin-top: var(--space-6);">
                <div style="display: flex; gap: var(--space-3); justify-content: flex-end;">
                    <a href="./" class="btn btn-outline">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Create Room Type
                    </button>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Quick Add Examples -->
    <div class="card" style="max-width: 600px; margin: var(--space-8) auto 0;">
        <div class="card-header">
            <h4 class="card-title">
                <i class="fas fa-lightbulb" style="color: var(--warning); margin-right: var(--space-2);"></i>
                Common Room Types
            </h4>
            <p class="card-subtitle">Click any example to quick-fill the form</p>
        </div>
        
        <div class="card-body">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: var(--space-4);">
                <div class="example-card" onclick="fillExample('Standard Room', 2500, 2, 'Comfortable room with essential amenities including WiFi, air conditioning, and private bathroom.')">
                    <h5>Standard Room</h5>
                    <div>₱2,500 • 2 guests</div>
                </div>
                
                <div class="example-card" onclick="fillExample('Deluxe Room', 3500, 2, 'Spacious room with premium amenities, mini-fridge, work desk, and city view.')">
                    <h5>Deluxe Room</h5>
                    <div>₱3,500 • 2 guests</div>
                </div>
                
                <div class="example-card" onclick="fillExample('Suite', 5000, 4, 'Luxury suite with separate living area, kitchenette, premium furnishing, and panoramic views.')">
                    <h5>Suite</h5>
                    <div>₱5,000 • 4 guests</div>
                </div>
                
                <div class="example-card" onclick="fillExample('Family Room', 4000, 6, 'Large family room with multiple beds, extra space, and child-friendly amenities.')">
                    <h5>Family Room</h5>
                    <div>₱4,000 • 6 guests</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Styles -->
<style>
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
    align-items: flex-start;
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

.text-link {
    color: var(--primary);
    text-decoration: none;
    transition: var(--transition);
}

.text-link:hover {
    color: var(--primary-dark);
    text-decoration: underline;
}

.example-card {
    padding: var(--space-4);
    border: 1px solid var(--gray-200);
    border-radius: var(--radius-md);
    cursor: pointer;
    transition: var(--transition);
}

.example-card:hover {
    border-color: var(--primary);
    background: var(--primary-light);
    transform: translateY(-2px);
}

.example-card h5 {
    margin: 0 0 var(--space-2) 0;
    color: var(--gray-900);
    font-weight: var(--font-weight-semibold);
}

.example-card div {
    color: var(--gray-600);
    font-size: var(--font-size-sm);
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- JavaScript -->
<script>
function fillExample(name, price, occupancy, description) {
    document.getElementById('type_name').value = name;
    document.getElementById('base_price').value = price;
    document.getElementById('max_occupancy').value = occupancy;
    document.getElementById('description').value = description;
    
    // Smooth scroll to form
    document.querySelector('.card').scrollIntoView({ 
        behavior: 'smooth', 
        block: 'start' 
    });
    
    // Focus on the first field
    setTimeout(() => {
        document.getElementById('type_name').focus();
    }, 500);
}

function resetForm() {
    if (confirm('Are you sure you want to reset the form?')) {
        document.querySelector('form').reset();
        document.getElementById('type_name').focus();
    }
}

// Auto-focus first field on page load
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('type_name').focus();
});
</script>

<?php include '../../includes/footer.php'; ?>
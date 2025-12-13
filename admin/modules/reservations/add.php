<?php
/**
 * Add New Reservation
 * 
 * Create new hotel reservations with complete form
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
$page_title = 'Add New Reservation';
$page_subtitle = 'Create a new hotel reservation';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$guests = [];
$rooms = [];
$room_types = [];

// Fetch guests for dropdown
try {
    $guest_query = $conn->query("SELECT id, CONCAT(first_name, ' ', last_name) as name, email FROM guests ORDER BY first_name");
    if ($guest_query) {
        $guests = $guest_query->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    $errors[] = "Error loading guests: " . $e->getMessage();
}

// Fetch available rooms
try {
    $room_query = $conn->query("
        SELECT r.*, rt.type_name, r.price_per_night 
        FROM rooms r 
        LEFT JOIN room_types rt ON r.room_type_id = rt.id 
        WHERE r.status = 'Available' 
        ORDER BY r.room_number
    ");
    if ($room_query) {
        $rooms = $room_query->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    $errors[] = "Error loading rooms: " . $e->getMessage();
}

// Fetch room types for pricing reference
try {
    $room_type_query = $conn->query("SELECT * FROM room_types ORDER BY type_name");
    if ($room_type_query) {
        $room_types = $room_type_query->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    $errors[] = "Error loading room types: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_reservation'])) {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = "Invalid security token. Please try again.";
    } else {
        // Get form data
        $guest_id = (int) $_POST['guest_id'];
        $room_id = (int) $_POST['room_id'];
        $check_in_date = sanitize($_POST['check_in_date']);
        $check_out_date = sanitize($_POST['check_out_date']);
        $adults = (int) $_POST['adults'];
        $children = (int) $_POST['children'];
        $special_requests = sanitize($_POST['special_requests']);
        $total_amount = (float) $_POST['total_amount'];
        
        // Basic validation
        if (empty($guest_id)) $errors[] = "Please select a guest.";
        if (empty($room_id)) $errors[] = "Please select a room.";
        if (empty($check_in_date)) $errors[] = "Check-in date is required.";
        if (empty($check_out_date)) $errors[] = "Check-out date is required.";
        if ($adults < 1) $errors[] = "At least one adult is required.";
        if (empty($total_amount) || $total_amount <= 0) $errors[] = "Valid total amount is required.";
        
        // Date validation
        if (!empty($check_in_date) && !empty($check_out_date)) {
            $check_in = new DateTime($check_in_date);
            $check_out = new DateTime($check_out_date);
            $today = new DateTime('today');
            
            if ($check_in < $today) {
                $errors[] = "Check-in date cannot be in the past.";
            }
            
            if ($check_out <= $check_in) {
                $errors[] = "Check-out date must be after check-in date.";
            }
        }
        
        // Check room availability
        if (!empty($room_id) && !empty($check_in_date) && !empty($check_out_date)) {
            $availability_check = $conn->prepare("
                SELECT COUNT(*) as conflicts 
                FROM reservations 
                WHERE room_id = ? 
                AND status NOT IN ('Cancelled', 'Checked-Out') 
                AND (
                    (check_in_date <= ? AND check_out_date > ?) OR
                    (check_in_date < ? AND check_out_date >= ?) OR
                    (check_in_date >= ? AND check_in_date < ?)
                )
            ");
            $availability_check->bind_param("issssss", 
                $room_id, $check_in_date, $check_in_date, 
                $check_out_date, $check_out_date, 
                $check_in_date, $check_out_date
            );
            $availability_check->execute();
            $result = $availability_check->get_result()->fetch_assoc();
            
            if ($result['conflicts'] > 0) {
                $errors[] = "Selected room is not available for the chosen dates.";
            }
        }
        
        // If no errors, insert reservation
        if (empty($errors)) {
            try {
                // Generate reservation number
                $reservation_number = 'RES-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
                
                // Insert reservation
                $stmt = $conn->prepare("
                    INSERT INTO reservations (
                        reservation_number, guest_id, room_id, 
                        check_in_date, check_out_date, 
                        adults, children, status, 
                        special_requests, total_amount, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, 'Confirmed', ?, ?, NOW())
                ");
                
                $stmt->bind_param("siissiisd", 
                    $reservation_number, $guest_id, $room_id,
                    $check_in_date, $check_out_date,
                    $adults, $children, $special_requests, $total_amount
                );
                
                if ($stmt->execute()) {
                    // Update room status to reserved
                    $update_room = $conn->prepare("UPDATE rooms SET status = 'Reserved' WHERE id = ?");
                    $update_room->bind_param("i", $room_id);
                    $update_room->execute();
                    
                    $success = "Reservation created successfully! Reservation Number: " . $reservation_number;
                    
                    // Redirect to reservations list after 2 seconds
                    echo "<script>
                        setTimeout(function() {
                            window.location.href = 'index.php';
                        }, 2000);
                    </script>";
                } else {
                    $errors[] = "Error creating reservation: " . $conn->error;
                }
            } catch (Exception $e) {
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
            <i class="fas fa-arrow-left"></i> Back to Reservations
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

    <!-- Reservation Form -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-calendar-plus" style="color: var(--primary); margin-right: var(--space-2);"></i>
                New Reservation Details
            </h3>
            <p class="card-subtitle">Fill in the reservation information</p>
        </div>
        
        <form method="POST" class="form" style="padding: var(--space-6);">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            
            <!-- Guest Selection -->
            <div class="form-row">
                <div class="form-group" style="flex: 1;">
                    <label for="guest_id" class="form-label">
                        <i class="fas fa-user"></i> Guest *
                    </label>
                    <select id="guest_id" name="guest_id" class="form-input" required>
                        <option value="">Select Guest</option>
                        <?php foreach ($guests as $guest): ?>
                            <option value="<?php echo $guest['id']; ?>" 
                                    <?php echo (isset($_POST['guest_id']) && $_POST['guest_id'] == $guest['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($guest['name'], ENT_QUOTES, 'UTF-8'); ?> 
                                (<?php echo htmlspecialchars($guest['email'], ENT_QUOTES, 'UTF-8'); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-help">
                        <a href="../guests/add.php" target="_blank" style="color: var(--primary);">
                            <i class="fas fa-plus"></i> Add New Guest
                        </a>
                    </small>
                </div>
                
                <div class="form-group" style="flex: 1;">
                    <label for="room_id" class="form-label">
                        <i class="fas fa-bed"></i> Room *
                    </label>
                    <select id="room_id" name="room_id" class="form-input" required onchange="updateRoomPrice()">
                        <option value="">Select Room</option>
                        <?php foreach ($rooms as $room): ?>
                            <option value="<?php echo $room['id']; ?>" 
                                    data-price="<?php echo $room['price_per_night']; ?>"
                                    <?php echo (isset($_POST['room_id']) && $_POST['room_id'] == $room['id']) ? 'selected' : ''; ?>>
                                Room <?php echo htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8'); ?> - 
                                <?php echo htmlspecialchars($room['type_name'], ENT_QUOTES, 'UTF-8'); ?>
                                (₱<?php echo number_format($room['price_per_night'], 2); ?>/night)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <!-- Date Selection -->
            <div class="form-row">
                <div class="form-group">
                    <label for="check_in_date" class="form-label">
                        <i class="fas fa-calendar-check"></i> Check-In Date *
                    </label>
                    <input type="date" id="check_in_date" name="check_in_date" class="form-input" 
                           value="<?php echo isset($_POST['check_in_date']) ? $_POST['check_in_date'] : ''; ?>"
                           min="<?php echo date('Y-m-d'); ?>" onchange="calculateTotal()" required>
                </div>
                
                <div class="form-group">
                    <label for="check_out_date" class="form-label">
                        <i class="fas fa-calendar-times"></i> Check-Out Date *
                    </label>
                    <input type="date" id="check_out_date" name="check_out_date" class="form-input"
                           value="<?php echo isset($_POST['check_out_date']) ? $_POST['check_out_date'] : ''; ?>"
                           min="<?php echo date('Y-m-d'); ?>" onchange="calculateTotal()" required>
                </div>
            </div>
            
            <!-- Guest Count -->
            <div class="form-row">
                <div class="form-group">
                    <label for="adults" class="form-label">
                        <i class="fas fa-users"></i> Adults *
                    </label>
                    <input type="number" id="adults" name="adults" class="form-input" min="1" max="10"
                           value="<?php echo isset($_POST['adults']) ? $_POST['adults'] : '1'; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="children" class="form-label">
                        <i class="fas fa-child"></i> Children
                    </label>
                    <input type="number" id="children" name="children" class="form-input" min="0" max="10"
                           value="<?php echo isset($_POST['children']) ? $_POST['children'] : '0'; ?>">
                </div>
            </div>
            
            <!-- Special Requests -->
            <div class="form-group">
                <label for="special_requests" class="form-label">
                    <i class="fas fa-comment"></i> Special Requests
                </label>
                <textarea id="special_requests" name="special_requests" class="form-input" rows="3"
                          placeholder="Any special requests or notes..."><?php echo isset($_POST['special_requests']) ? htmlspecialchars($_POST['special_requests'], ENT_QUOTES, 'UTF-8') : ''; ?></textarea>
            </div>
            
            <!-- Pricing Summary -->
            <div class="pricing-summary" style="background: var(--gray-50); padding: var(--space-4); border-radius: var(--radius-md); margin-bottom: var(--space-4);">
                <h4 style="margin-bottom: var(--space-3); color: var(--gray-900);">
                    <i class="fas fa-calculator"></i> Pricing Summary
                </h4>
                <div style="display: grid; gap: var(--space-2);">
                    <div style="display: flex; justify-content: space-between;">
                        <span>Room Rate per Night:</span>
                        <span id="room_rate">₱0.00</span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>Number of Nights:</span>
                        <span id="nights_count">0</span>
                    </div>
                    <hr>
                    <div style="display: flex; justify-content: space-between; font-weight: 600; font-size: 1.1em;">
                        <span>Total Amount:</span>
                        <span id="total_display">₱0.00</span>
                    </div>
                </div>
            </div>
            
            <!-- Hidden field for total amount -->
            <input type="hidden" id="total_amount" name="total_amount" value="0">
            
            <!-- Form Actions -->
            <div style="display: flex; gap: var(--space-3); justify-content: flex-end; margin-top: var(--space-6);">
                <a href="index.php" class="btn btn-outline">
                    <i class="fas fa-times"></i> Cancel
                </a>
                <button type="submit" name="add_reservation" class="btn btn-primary">
                    <i class="fas fa-save"></i> Create Reservation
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

.pricing-summary {
    border-left: 4px solid var(--primary);
}

.form-help {
    color: var(--gray-600);
    font-size: var(--font-size-sm);
    margin-top: var(--space-1);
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
</style>

<!-- JavaScript for form interactions -->
<script>
function updateRoomPrice() {
    const roomSelect = document.getElementById('room_id');
    const selectedOption = roomSelect.options[roomSelect.selectedIndex];
    const price = selectedOption.getAttribute('data-price') || 0;
    
    document.getElementById('room_rate').textContent = '₱' + parseFloat(price).toLocaleString('en-US', {minimumFractionDigits: 2});
    calculateTotal();
}

function calculateTotal() {
    const roomSelect = document.getElementById('room_id');
    const checkIn = document.getElementById('check_in_date').value;
    const checkOut = document.getElementById('check_out_date').value;
    
    if (!roomSelect.value || !checkIn || !checkOut) {
        document.getElementById('nights_count').textContent = '0';
        document.getElementById('total_display').textContent = '₱0.00';
        document.getElementById('total_amount').value = '0';
        return;
    }
    
    const selectedOption = roomSelect.options[roomSelect.selectedIndex];
    const pricePerNight = parseFloat(selectedOption.getAttribute('data-price')) || 0;
    
    // Calculate nights
    const checkInDate = new Date(checkIn);
    const checkOutDate = new Date(checkOut);
    const timeDiff = checkOutDate.getTime() - checkInDate.getTime();
    const nights = Math.ceil(timeDiff / (1000 * 3600 * 24));
    
    if (nights > 0) {
        const total = pricePerNight * nights;
        document.getElementById('nights_count').textContent = nights;
        document.getElementById('total_display').textContent = '₱' + total.toLocaleString('en-US', {minimumFractionDigits: 2});
        document.getElementById('total_amount').value = total;
    } else {
        document.getElementById('nights_count').textContent = '0';
        document.getElementById('total_display').textContent = '₱0.00';
        document.getElementById('total_amount').value = '0';
    }
}

// Set minimum checkout date when checkin changes
document.getElementById('check_in_date').addEventListener('change', function() {
    const checkInDate = this.value;
    const checkOutInput = document.getElementById('check_out_date');
    
    if (checkInDate) {
        const minCheckOut = new Date(checkInDate);
        minCheckOut.setDate(minCheckOut.getDate() + 1);
        checkOutInput.min = minCheckOut.toISOString().split('T')[0];
        
        // Clear checkout if it's before new minimum
        if (checkOutInput.value && checkOutInput.value <= checkInDate) {
            checkOutInput.value = '';
        }
    }
    
    calculateTotal();
});

// Initialize form
document.addEventListener('DOMContentLoaded', function() {
    updateRoomPrice();
    calculateTotal();
});
</script>

<?php include '../../includes/footer.php'; ?>
<?php
/**
 * Booking Step 1: Select Room
 * 
 * Room selection and date confirmation for booking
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

// Get room ID and booking details
$room_id = intval($_GET['room'] ?? 0);
$check_in = $_GET['check_in'] ?? '';
$check_out = $_GET['check_out'] ?? '';
$guests = intval($_GET['guests'] ?? 1);

if (!$room_id) {
    header('Location: ../rooms/');
    exit();
}

$room = null;
$amenities = [];
$room_images = [];
$total_nights = 0;
$total_price = 0;
$errors = [];

try {
    // Get room details
    $room_stmt = $conn->prepare("
        SELECT r.*, rt.type_name, rt.description as type_description, rt.max_occupancy, rt.base_price
        FROM rooms r
        LEFT JOIN room_types rt ON r.room_type_id = rt.id
        WHERE r.id = ? AND r.status = 'Available'
    ");
    $room_stmt->bind_param("i", $room_id);
    $room_stmt->execute();
    $room = $room_stmt->get_result()->fetch_assoc();
    
    if (!$room) {
        header('Location: ../rooms/');
        exit();
    }
    
    // Get room amenities
    $amenities_stmt = $conn->prepare("
        SELECT a.name, a.icon
        FROM amenities a
        INNER JOIN room_amenities ra ON a.id = ra.amenity_id
        WHERE ra.room_id = ? AND a.is_active = 1
        ORDER BY a.name
    ");
    $amenities_stmt->bind_param("i", $room_id);
    $amenities_stmt->execute();
    $amenities_result = $amenities_stmt->get_result();
    
    while ($amenity = $amenities_result->fetch_assoc()) {
        $amenities[] = $amenity;
    }
    
    // Validate and process dates
    if ($check_in && $check_out) {
        $check_in_date = new DateTime($check_in);
        $check_out_date = new DateTime($check_out);
        $today = new DateTime();
        
        // Validate dates
        if ($check_in_date < $today) {
            $errors[] = 'Check-in date cannot be in the past.';
        } elseif ($check_in_date >= $check_out_date) {
            $errors[] = 'Check-out date must be after check-in date.';
        } else {
            $total_nights = $check_in_date->diff($check_out_date)->days;
            $total_price = $total_nights * $room['price_per_night'];
            
            // Check room availability for selected dates
            $availability_stmt = $conn->prepare("
                SELECT COUNT(*) as booked_count
                FROM bookings
                WHERE room_id = ? 
                AND status NOT IN ('Cancelled', 'Rejected')
                AND (
                    (check_in_date <= ? AND check_out_date > ?) OR
                    (check_in_date < ? AND check_out_date >= ?) OR
                    (check_in_date >= ? AND check_out_date <= ?)
                )
            ");
            $availability_stmt->bind_param("issssss", 
                $room_id, $check_in, $check_in, $check_out, $check_out, $check_in, $check_out
            );
            $availability_stmt->execute();
            $availability_result = $availability_stmt->get_result()->fetch_assoc();
            
            if ($availability_result['booked_count'] > 0) {
                $errors[] = 'This room is not available for the selected dates.';
            }
        }
    }
    
    // Validate guest count
    if ($guests > $room['max_occupancy']) {
        $errors[] = 'Number of guests exceeds room capacity.';
    }
    
} catch (Exception $e) {
    error_log("Booking page error: " . $e->getMessage());
    $errors[] = 'An error occurred. Please try again.';
}

// Page configuration
$page_title = 'Select Room - Booking';
$page_description = 'Confirm your room selection and booking details';
$active_page = 'booking';

// Include header
include '../includes/header.php';
?>

<!-- Booking Progress -->
<section class="booking-progress">
    <div class="container">
        <div class="progress-steps">
            <div class="step active">
                <div class="step-number">1</div>
                <div class="step-label">Select Room</div>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <div class="step-label">Guest Details</div>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <div class="step-label">Review & Payment</div>
            </div>
            <div class="step">
                <div class="step-number">4</div>
                <div class="step-label">Confirmation</div>
            </div>
        </div>
    </div>
</section>

<section class="booking-container">
    <div class="container">
        <div class="booking-grid">
            <!-- Left Column: Room Details -->
            <div class="room-details-column">
                <div class="booking-section">
                    <h2>Room Details</h2>
                    
                    <div class="selected-room">
                        <div class="room-image">
                            <img src="../assets/images/room-placeholder.jpg" alt="<?php echo htmlspecialchars($room['type_name']); ?>">
                            <div class="room-badge"><?php echo htmlspecialchars($room['type_name']); ?></div>
                        </div>
                        
                        <div class="room-info">
                            <h3>Room <?php echo htmlspecialchars($room['room_number']); ?></h3>
                            <p class="room-type"><?php echo htmlspecialchars($room['type_name']); ?></p>
                            <p class="room-description"><?php echo htmlspecialchars($room['type_description']); ?></p>
                            
                            <div class="room-specs">
                                <div class="spec">
                                    <i class="fas fa-users"></i>
                                    <span>Up to <?php echo $room['max_occupancy']; ?> guests</span>
                                </div>
                                <div class="spec">
                                    <i class="fas fa-layer-group"></i>
                                    <span>Floor <?php echo $room['floor']; ?></span>
                                </div>
                                <div class="spec">
                                    <i class="fas fa-bed"></i>
                                    <span>King Size Bed</span>
                                </div>
                            </div>
                            
                            <?php if (!empty($amenities)): ?>
                                <div class="room-amenities">
                                    <h4>Included Amenities</h4>
                                    <div class="amenities-list">
                                        <?php foreach (array_slice($amenities, 0, 6) as $amenity): ?>
                                            <div class="amenity-item">
                                                <?php if ($amenity['icon']): ?>
                                                    <i class="<?php echo htmlspecialchars($amenity['icon']); ?>"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-check"></i>
                                                <?php endif; ?>
                                                <span><?php echo htmlspecialchars($amenity['name']); ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                        <?php if (count($amenities) > 6): ?>
                                            <div class="amenity-item">
                                                <i class="fas fa-plus"></i>
                                                <span><?php echo count($amenities) - 6; ?> more amenities</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Date Selection Form -->
                <div class="booking-section">
                    <h3>Select Your Dates</h3>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div>
                                <?php foreach ($errors as $error): ?>
                                    <div><?php echo htmlspecialchars($error); ?></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <form method="GET" class="date-selection-form">
                        <input type="hidden" name="room" value="<?php echo $room['id']; ?>">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="check_in">Check-in Date</label>
                                <input type="date" id="check_in" name="check_in" class="form-control" 
                                       value="<?php echo htmlspecialchars($check_in); ?>"
                                       min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="check_out">Check-out Date</label>
                                <input type="date" id="check_out" name="check_out" class="form-control" 
                                       value="<?php echo htmlspecialchars($check_out); ?>"
                                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="guests">Number of Guests</label>
                            <select id="guests" name="guests" class="form-control">
                                <?php for ($i = 1; $i <= $room['max_occupancy']; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $guests == $i ? 'selected' : ''; ?>>
                                        <?php echo $i; ?> <?php echo $i == 1 ? 'Guest' : 'Guests'; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-outline-primary">
                            <i class="fas fa-refresh"></i> Update Dates
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Right Column: Booking Summary -->
            <div class="booking-summary-column">
                <div class="booking-summary">
                    <h3>Booking Summary</h3>
                    
                    <?php if ($check_in && $check_out && empty($errors)): ?>
                        <div class="summary-details">
                            <div class="summary-row">
                                <span>Check-in</span>
                                <strong><?php echo date('M d, Y', strtotime($check_in)); ?></strong>
                            </div>
                            <div class="summary-row">
                                <span>Check-out</span>
                                <strong><?php echo date('M d, Y', strtotime($check_out)); ?></strong>
                            </div>
                            <div class="summary-row">
                                <span>Guests</span>
                                <strong><?php echo $guests; ?> <?php echo $guests == 1 ? 'Guest' : 'Guests'; ?></strong>
                            </div>
                            <div class="summary-row">
                                <span>Nights</span>
                                <strong><?php echo $total_nights; ?> <?php echo $total_nights == 1 ? 'Night' : 'Nights'; ?></strong>
                            </div>
                        </div>
                        
                        <div class="price-breakdown">
                            <div class="price-row">
                                <span><?php echo CURRENCY; ?><?php echo number_format($room['price_per_night'], 2); ?> × <?php echo $total_nights; ?> nights</span>
                                <strong><?php echo CURRENCY; ?><?php echo number_format($total_price, 2); ?></strong>
                            </div>
                            <div class="price-row subtotal">
                                <span>Subtotal</span>
                                <strong><?php echo CURRENCY; ?><?php echo number_format($total_price, 2); ?></strong>
                            </div>
                            <div class="price-row total">
                                <span>Total</span>
                                <strong><?php echo CURRENCY; ?><?php echo number_format($total_price, 2); ?></strong>
                            </div>
                        </div>
                        
                        <div class="booking-actions">
                            <a href="guest-details.php?room=<?php echo $room_id; ?>&check_in=<?php echo urlencode($check_in); ?>&check_out=<?php echo urlencode($check_out); ?>&guests=<?php echo $guests; ?>" 
                               class="btn btn-primary btn-block">
                                <i class="fas fa-arrow-right"></i> Continue to Guest Details
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="summary-placeholder">
                            <i class="fas fa-calendar"></i>
                            <p>Select your dates to see pricing</p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="booking-policies">
                        <h4>Booking Policies</h4>
                        <ul>
                            <li><i class="fas fa-check"></i> Free cancellation up to 24 hours before check-in</li>
                            <li><i class="fas fa-clock"></i> Check-in: 3:00 PM | Check-out: 12:00 PM</li>
                            <li><i class="fas fa-ban"></i> No smoking in rooms</li>
                            <li><i class="fas fa-paw"></i> Pets allowed (additional fee may apply)</li>
                        </ul>
                    </div>
                </div>
                
                <div class="help-section">
                    <h4>Need Help?</h4>
                    <p>Our booking specialists are here to assist you.</p>
                    <a href="tel:<?php echo str_replace([' ', '-', '(', ')'], '', SITE_PHONE); ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-phone"></i> <?php echo SITE_PHONE; ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Booking Progress */
.booking-progress {
    background: var(--gray-50);
    border-bottom: 1px solid var(--gray-200);
    padding: var(--space-8) 0;
}

.progress-steps {
    display: flex;
    justify-content: center;
    gap: var(--space-8);
    max-width: 800px;
    margin: 0 auto;
}

.step {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: var(--space-3);
    position: relative;
}

.step:not(:last-child)::after {
    content: '';
    position: absolute;
    top: 25px;
    left: 100%;
    width: var(--space-8);
    height: 2px;
    background: var(--gray-300);
    z-index: 1;
}

.step.active:not(:last-child)::after {
    background: var(--primary);
}

.step-number {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: var(--gray-300);
    color: var(--white);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: var(--font-weight-bold);
    position: relative;
    z-index: 2;
}

.step.active .step-number {
    background: var(--primary);
}

.step-label {
    font-size: var(--font-size-sm);
    color: var(--gray-600);
    font-weight: var(--font-weight-medium);
}

.step.active .step-label {
    color: var(--primary);
}

/* Booking Container */
.booking-container {
    padding: var(--space-12) 0;
}

.booking-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: var(--space-12);
}

.booking-section {
    background: var(--white);
    border: 1px solid var(--gray-200);
    border-radius: var(--border-radius-lg);
    padding: var(--space-8);
    margin-bottom: var(--space-8);
}

.booking-section h2,
.booking-section h3 {
    margin-bottom: var(--space-6);
    color: var(--gray-900);
}

/* Selected Room */
.selected-room {
    display: flex;
    gap: var(--space-6);
}

.room-image {
    position: relative;
    width: 200px;
    height: 150px;
    border-radius: var(--border-radius);
    overflow: hidden;
    flex-shrink: 0;
}

.room-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.room-badge {
    position: absolute;
    top: var(--space-2);
    left: var(--space-2);
    background: var(--primary);
    color: var(--white);
    padding: var(--space-1) var(--space-2);
    border-radius: var(--border-radius);
    font-size: var(--font-size-xs);
}

.room-info h3 {
    margin-bottom: var(--space-2);
    color: var(--gray-900);
}

.room-type {
    color: var(--primary);
    font-weight: var(--font-weight-medium);
    margin-bottom: var(--space-3);
}

.room-description {
    color: var(--gray-600);
    margin-bottom: var(--space-4);
    line-height: var(--line-height-relaxed);
}

.room-specs {
    display: flex;
    flex-wrap: wrap;
    gap: var(--space-4);
    margin-bottom: var(--space-6);
}

.spec {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    color: var(--gray-600);
    font-size: var(--font-size-sm);
}

.spec i {
    color: var(--primary);
    width: 16px;
}

.room-amenities h4 {
    margin-bottom: var(--space-3);
    color: var(--gray-900);
    font-size: var(--font-size-base);
}

.amenities-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: var(--space-2);
}

.amenity-item {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    color: var(--gray-600);
    font-size: var(--font-size-sm);
}

.amenity-item i {
    color: var(--success);
    width: 16px;
}

/* Date Selection Form */
.date-selection-form .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-4);
    margin-bottom: var(--space-6);
}

/* Booking Summary */
.booking-summary {
    background: var(--white);
    border: 1px solid var(--gray-200);
    border-radius: var(--border-radius-lg);
    padding: var(--space-8);
    position: sticky;
    top: calc(var(--navbar-height) + var(--space-4));
}

.booking-summary h3 {
    margin-bottom: var(--space-6);
    color: var(--gray-900);
}

.summary-details {
    margin-bottom: var(--space-6);
}

.summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: var(--space-3) 0;
    border-bottom: 1px solid var(--gray-100);
}

.summary-row:last-child {
    border-bottom: none;
}

.summary-row span {
    color: var(--gray-600);
}

.price-breakdown {
    border-top: 1px solid var(--gray-200);
    padding-top: var(--space-6);
    margin-bottom: var(--space-6);
}

.price-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--space-3);
}

.price-row.subtotal {
    border-top: 1px solid var(--gray-200);
    padding-top: var(--space-3);
}

.price-row.total {
    border-top: 2px solid var(--gray-300);
    padding-top: var(--space-3);
    font-size: var(--font-size-lg);
    font-weight: var(--font-weight-bold);
    color: var(--primary);
}

.summary-placeholder {
    text-align: center;
    padding: var(--space-8);
    color: var(--gray-500);
}

.summary-placeholder i {
    font-size: var(--font-size-4xl);
    margin-bottom: var(--space-4);
    color: var(--gray-400);
}

.booking-policies {
    border-top: 1px solid var(--gray-200);
    padding-top: var(--space-6);
    margin-top: var(--space-6);
}

.booking-policies h4 {
    margin-bottom: var(--space-4);
    color: var(--gray-900);
    font-size: var(--font-size-base);
}

.booking-policies ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.booking-policies li {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    margin-bottom: var(--space-2);
    font-size: var(--font-size-sm);
    color: var(--gray-600);
}

.booking-policies li i {
    color: var(--success);
    width: 16px;
}

.help-section {
    background: var(--gray-50);
    padding: var(--space-6);
    border-radius: var(--border-radius);
    text-align: center;
    margin-top: var(--space-6);
}

.help-section h4 {
    margin-bottom: var(--space-2);
    color: var(--gray-900);
}

.help-section p {
    margin-bottom: var(--space-4);
    color: var(--gray-600);
    font-size: var(--font-size-sm);
}

/* Alert */
.alert {
    display: flex;
    align-items: flex-start;
    gap: var(--space-3);
    padding: var(--space-4);
    border-radius: var(--border-radius);
    margin-bottom: var(--space-6);
}

.alert-danger {
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid #fecaca;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .booking-grid {
        grid-template-columns: 1fr;
        gap: var(--space-8);
    }
    
    .booking-summary {
        position: static;
    }
}

@media (max-width: 768px) {
    .progress-steps {
        gap: var(--space-4);
    }
    
    .step:not(:last-child)::after {
        width: var(--space-4);
    }
    
    .selected-room {
        flex-direction: column;
    }
    
    .room-image {
        width: 100%;
        height: 200px;
    }
    
    .date-selection-form .form-row {
        grid-template-columns: 1fr;
    }
    
    .amenities-list {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .progress-steps {
        flex-wrap: wrap;
        gap: var(--space-3);
    }
    
    .step:not(:last-child)::after {
        display: none;
    }
    
    .step-number {
        width: 40px;
        height: 40px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize date inputs
    const checkInInput = document.getElementById('check_in');
    const checkOutInput = document.getElementById('check_out');
    
    if (checkInInput && checkOutInput) {
        // Set minimum dates
        const today = new Date();
        const tomorrow = new Date(today);
        tomorrow.setDate(tomorrow.getDate() + 1);
        
        checkInInput.min = formatDate(today);
        checkOutInput.min = formatDate(tomorrow);
        
        // Update check-out minimum when check-in changes
        checkInInput.addEventListener('change', function() {
            const checkInDate = new Date(this.value);
            const nextDay = new Date(checkInDate);
            nextDay.setDate(nextDay.getDate() + 1);
            
            checkOutInput.min = formatDate(nextDay);
            
            // Clear check-out if it's before the new minimum
            if (checkOutInput.value && new Date(checkOutInput.value) <= checkInDate) {
                checkOutInput.value = '';
            }
        });
    }
    
    function formatDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }
});
</script>

<?php include '../includes/footer.php'; ?>
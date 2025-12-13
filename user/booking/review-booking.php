<?php
/**
 * Booking Step 3: Review & Payment
 * 
 * Review booking details and process payment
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

// Check if booking data exists in session
if (!isset($_SESSION['booking_data'])) {
    header('Location: ../rooms/');
    exit();
}

$booking_data = $_SESSION['booking_data'];
$room = null;
$amenities = [];
$errors = [];

try {
    // Get room details
    $room_stmt = $conn->prepare("
        SELECT r.*, rt.type_name, rt.description as type_description, rt.max_occupancy
        FROM rooms r
        LEFT JOIN room_types rt ON r.room_type_id = rt.id
        WHERE r.id = ? AND r.status = 'Available'
    ");
    $room_stmt->bind_param("i", $booking_data['room_id']);
    $room_stmt->execute();
    $room = $room_stmt->get_result()->fetch_assoc();
    
    if (!$room) {
        unset($_SESSION['booking_data']);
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
        LIMIT 8
    ");
    $amenities_stmt->bind_param("i", $booking_data['room_id']);
    $amenities_stmt->execute();
    $amenities_result = $amenities_stmt->get_result();
    
    while ($amenity = $amenities_result->fetch_assoc()) {
        $amenities[] = $amenity;
    }
    
} catch (Exception $e) {
    error_log("Review booking error: " . $e->getMessage());
    header('Location: ../rooms/');
    exit();
}

// Handle booking confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'] ?? '';
    $terms_agreed = isset($_POST['terms_agreed']);
    
    // Validate payment method and terms
    if (!$payment_method) {
        $errors[] = 'Please select a payment method.';
    }
    
    if (!$terms_agreed) {
        $errors[] = 'You must agree to the terms and conditions.';
    }
    
    // Double-check room availability
    if (empty($errors)) {
        try {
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
                $booking_data['room_id'], 
                $booking_data['check_in'], $booking_data['check_in'],
                $booking_data['check_out'], $booking_data['check_out'],
                $booking_data['check_in'], $booking_data['check_out']
            );
            $availability_stmt->execute();
            $availability_result = $availability_stmt->get_result()->fetch_assoc();
            
            if ($availability_result['booked_count'] > 0) {
                $errors[] = 'Sorry, this room is no longer available for the selected dates.';
            }
        } catch (Exception $e) {
            error_log("Availability check error: " . $e->getMessage());
            $errors[] = 'An error occurred while checking availability.';
        }
    }
    
    // Create booking if no errors
    if (empty($errors)) {
        try {
            $conn->begin_transaction();
            
            // Generate booking reference
            $booking_reference = 'BK' . date('Ymd') . sprintf('%04d', rand(1000, 9999));
            
            // Insert booking
            $booking_stmt = $conn->prepare("
                INSERT INTO bookings (
                    booking_reference, room_id, guest_name, guest_email, guest_phone,
                    check_in_date, check_out_date, guests, total_amount, payment_method,
                    guest_address, guest_city, guest_country, special_requests,
                    status, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Confirmed', NOW())
            ");
            
            $guest_name = $booking_data['guest_details']['first_name'] . ' ' . $booking_data['guest_details']['last_name'];
            $booking_stmt->bind_param("sissssiidssss",
                $booking_reference,
                $booking_data['room_id'],
                $guest_name,
                $booking_data['guest_details']['email'],
                $booking_data['guest_details']['phone'],
                $booking_data['check_in'],
                $booking_data['check_out'],
                $booking_data['guests'],
                $booking_data['total_price'],
                $payment_method,
                $booking_data['guest_details']['address'],
                $booking_data['guest_details']['city'],
                $booking_data['guest_details']['country'],
                $booking_data['guest_details']['special_requests']
            );
            
            if ($booking_stmt->execute()) {
                $booking_id = $conn->insert_id;
                
                // Update room status if needed (optional)
                // For now we'll keep the room as Available since multiple bookings can exist for different dates
                
                $conn->commit();
                
                // Store booking info in session for confirmation page
                $_SESSION['booking_confirmation'] = [
                    'booking_id' => $booking_id,
                    'booking_reference' => $booking_reference,
                    'room_number' => $room['room_number'],
                    'room_type' => $room['type_name'],
                    'check_in' => $booking_data['check_in'],
                    'check_out' => $booking_data['check_out'],
                    'guests' => $booking_data['guests'],
                    'total_amount' => $booking_data['total_price'],
                    'guest_name' => $guest_name,
                    'guest_email' => $booking_data['guest_details']['email']
                ];
                
                // Clear booking data from session
                unset($_SESSION['booking_data']);
                
                // Redirect to confirmation
                header('Location: confirmation.php');
                exit();
                
            } else {
                throw new Exception('Failed to create booking');
            }
            
        } catch (Exception $e) {
            $conn->rollback();
            error_log("Booking creation error: " . $e->getMessage());
            $errors[] = 'Failed to create booking. Please try again.';
        }
    }
}

// Page configuration
$page_title = 'Review Booking';
$page_description = 'Review your booking details and complete your reservation';
$active_page = 'booking';

// Include header
include '../includes/header.php';
?>

<!-- Booking Progress -->
<section class="booking-progress">
    <div class="container">
        <div class="progress-steps">
            <div class="step completed">
                <div class="step-number">
                    <i class="fas fa-check"></i>
                </div>
                <div class="step-label">Select Room</div>
            </div>
            <div class="step completed">
                <div class="step-number">
                    <i class="fas fa-check"></i>
                </div>
                <div class="step-label">Guest Details</div>
            </div>
            <div class="step active">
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
            <!-- Left Column: Booking Review -->
            <div class="review-column">
                <!-- Room Details Review -->
                <div class="booking-section">
                    <h2>Room Details</h2>
                    
                    <div class="room-review">
                        <div class="room-image">
                            <img src="../assets/images/room-placeholder.jpg" alt="<?php echo htmlspecialchars($room['type_name']); ?>">
                        </div>
                        
                        <div class="room-info">
                            <h3>Room <?php echo htmlspecialchars($room['room_number']); ?></h3>
                            <p class="room-type"><?php echo htmlspecialchars($room['type_name']); ?></p>
                            <p class="room-price"><?php echo CURRENCY; ?><?php echo number_format($room['price_per_night'], 2); ?> per night</p>
                            
                            <?php if (!empty($amenities)): ?>
                                <div class="amenities-preview">
                                    <strong>Included amenities:</strong>
                                    <?php 
                                    $amenity_names = array_column($amenities, 'name');
                                    echo htmlspecialchars(implode(', ', $amenity_names));
                                    ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Booking Details Review -->
                <div class="booking-section">
                    <h3>Booking Details</h3>
                    
                    <div class="booking-details-review">
                        <div class="detail-row">
                            <span class="label">Check-in:</span>
                            <span class="value"><?php echo date('l, F j, Y', strtotime($booking_data['check_in'])); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Check-out:</span>
                            <span class="value"><?php echo date('l, F j, Y', strtotime($booking_data['check_out'])); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Duration:</span>
                            <span class="value"><?php echo $booking_data['total_nights']; ?> <?php echo $booking_data['total_nights'] == 1 ? 'Night' : 'Nights'; ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Guests:</span>
                            <span class="value"><?php echo $booking_data['guests']; ?> <?php echo $booking_data['guests'] == 1 ? 'Guest' : 'Guests'; ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Guest Information Review -->
                <div class="booking-section">
                    <h3>Guest Information</h3>
                    
                    <div class="guest-info-review">
                        <div class="detail-row">
                            <span class="label">Name:</span>
                            <span class="value"><?php echo htmlspecialchars($booking_data['guest_details']['first_name'] . ' ' . $booking_data['guest_details']['last_name']); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Email:</span>
                            <span class="value"><?php echo htmlspecialchars($booking_data['guest_details']['email']); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Phone:</span>
                            <span class="value"><?php echo htmlspecialchars($booking_data['guest_details']['phone']); ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="label">Address:</span>
                            <span class="value">
                                <?php echo htmlspecialchars($booking_data['guest_details']['address']); ?><br>
                                <?php echo htmlspecialchars($booking_data['guest_details']['city'] . ', ' . $booking_data['guest_details']['country']); ?>
                            </span>
                        </div>
                        <?php if (!empty($booking_data['guest_details']['special_requests'])): ?>
                            <div class="detail-row">
                                <span class="label">Special Requests:</span>
                                <span class="value"><?php echo nl2br(htmlspecialchars($booking_data['guest_details']['special_requests'])); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="edit-links">
                        <a href="guest-details.php" class="edit-link">
                            <i class="fas fa-edit"></i> Edit Guest Information
                        </a>
                    </div>
                </div>
                
                <!-- Payment Method -->
                <div class="booking-section">
                    <h3>Payment Method</h3>
                    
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
                    
                    <form method="POST" class="payment-form" id="paymentForm">
                        <div class="payment-methods">
                            <div class="payment-option">
                                <input type="radio" id="credit_card" name="payment_method" value="Credit Card" required>
                                <label for="credit_card" class="payment-label">
                                    <div class="payment-icon">
                                        <i class="fas fa-credit-card"></i>
                                    </div>
                                    <div class="payment-details">
                                        <strong>Credit Card</strong>
                                        <small>Visa, MasterCard, American Express</small>
                                    </div>
                                </label>
                            </div>
                            
                            <div class="payment-option">
                                <input type="radio" id="debit_card" name="payment_method" value="Debit Card" required>
                                <label for="debit_card" class="payment-label">
                                    <div class="payment-icon">
                                        <i class="fas fa-money-check-alt"></i>
                                    </div>
                                    <div class="payment-details">
                                        <strong>Debit Card</strong>
                                        <small>Bank debit card payment</small>
                                    </div>
                                </label>
                            </div>
                            
                            <div class="payment-option">
                                <input type="radio" id="bank_transfer" name="payment_method" value="Bank Transfer" required>
                                <label for="bank_transfer" class="payment-label">
                                    <div class="payment-icon">
                                        <i class="fas fa-university"></i>
                                    </div>
                                    <div class="payment-details">
                                        <strong>Bank Transfer</strong>
                                        <small>Direct bank transfer</small>
                                    </div>
                                </label>
                            </div>
                            
                            <div class="payment-option">
                                <input type="radio" id="cash" name="payment_method" value="Cash" required>
                                <label for="cash" class="payment-label">
                                    <div class="payment-icon">
                                        <i class="fas fa-money-bill-wave"></i>
                                    </div>
                                    <div class="payment-details">
                                        <strong>Pay at Hotel</strong>
                                        <small>Cash payment upon check-in</small>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <div class="terms-section">
                            <div class="form-check">
                                <input type="checkbox" id="terms_agreed" name="terms_agreed" class="form-check-input" required>
                                <label for="terms_agreed" class="form-check-label">
                                    I agree to the <a href="../pages/terms.php" target="_blank">Terms & Conditions</a> 
                                    and <a href="../pages/privacy.php" target="_blank">Privacy Policy</a>
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <a href="guest-details.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left"></i> Back
                            </a>
                            <button type="submit" class="btn btn-primary btn-lg" id="confirmBtn">
                                <i class="fas fa-check-circle"></i> Confirm Booking
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Right Column: Price Summary -->
            <div class="booking-summary-column">
                <div class="booking-summary">
                    <h3>Price Summary</h3>
                    
                    <div class="price-breakdown">
                        <div class="price-row">
                            <span>Room rate (<?php echo $booking_data['total_nights']; ?> <?php echo $booking_data['total_nights'] == 1 ? 'night' : 'nights'; ?>)</span>
                            <strong><?php echo CURRENCY; ?><?php echo number_format($booking_data['total_price'], 2); ?></strong>
                        </div>
                        
                        <div class="price-row total">
                            <span>Total Amount</span>
                            <strong><?php echo CURRENCY; ?><?php echo number_format($booking_data['total_price'], 2); ?></strong>
                        </div>
                    </div>
                    
                    <div class="booking-note">
                        <i class="fas fa-info-circle"></i>
                        <span>No hidden fees. Free cancellation up to 24 hours before check-in.</span>
                    </div>
                </div>
                
                <div class="security-badges">
                    <h4>Secure Booking</h4>
                    <div class="badges">
                        <div class="badge">
                            <i class="fas fa-shield-alt"></i>
                            <span>SSL Encrypted</span>
                        </div>
                        <div class="badge">
                            <i class="fas fa-lock"></i>
                            <span>Secure Payment</span>
                        </div>
                        <div class="badge">
                            <i class="fas fa-user-shield"></i>
                            <span>Privacy Protected</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Room Review */
.room-review {
    display: flex;
    gap: var(--space-6);
    align-items: flex-start;
}

.room-review .room-image {
    width: 120px;
    height: 90px;
    border-radius: var(--border-radius);
    overflow: hidden;
    flex-shrink: 0;
}

.room-review .room-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.room-review .room-info h3 {
    margin-bottom: var(--space-2);
    color: var(--gray-900);
}

.room-type {
    color: var(--primary);
    font-weight: var(--font-weight-medium);
    margin-bottom: var(--space-2);
}

.room-price {
    font-size: var(--font-size-lg);
    font-weight: var(--font-weight-bold);
    color: var(--success);
    margin-bottom: var(--space-3);
}

.amenities-preview {
    color: var(--gray-600);
    font-size: var(--font-size-sm);
}

/* Detail Rows */
.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: var(--space-3) 0;
    border-bottom: 1px solid var(--gray-100);
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-row .label {
    font-weight: var(--font-weight-medium);
    color: var(--gray-700);
    flex: 0 0 30%;
}

.detail-row .value {
    color: var(--gray-900);
    text-align: right;
    flex: 1;
}

.edit-links {
    margin-top: var(--space-4);
    padding-top: var(--space-4);
    border-top: 1px solid var(--gray-200);
}

.edit-link {
    color: var(--primary);
    text-decoration: none;
    font-size: var(--font-size-sm);
    display: inline-flex;
    align-items: center;
    gap: var(--space-2);
}

.edit-link:hover {
    text-decoration: underline;
}

/* Payment Methods */
.payment-methods {
    margin-bottom: var(--space-6);
}

.payment-option {
    margin-bottom: var(--space-4);
}

.payment-option:last-child {
    margin-bottom: 0;
}

.payment-label {
    display: flex;
    align-items: center;
    gap: var(--space-4);
    padding: var(--space-4);
    border: 2px solid var(--gray-200);
    border-radius: var(--border-radius);
    cursor: pointer;
    transition: var(--transition);
}

.payment-option input[type="radio"] {
    display: none;
}

.payment-option input[type="radio"]:checked + .payment-label {
    border-color: var(--primary);
    background: var(--blue-50);
}

.payment-icon {
    font-size: var(--font-size-2xl);
    color: var(--gray-600);
    width: 40px;
    text-align: center;
}

.payment-option input[type="radio"]:checked + .payment-label .payment-icon {
    color: var(--primary);
}

.payment-details strong {
    display: block;
    margin-bottom: var(--space-1);
    color: var(--gray-900);
}

.payment-details small {
    color: var(--gray-600);
    font-size: var(--font-size-xs);
}

/* Terms Section */
.terms-section {
    padding: var(--space-6);
    background: var(--gray-50);
    border-radius: var(--border-radius);
    margin-bottom: var(--space-6);
}

.form-check {
    display: flex;
    align-items: flex-start;
    gap: var(--space-3);
}

.form-check-input {
    width: auto;
    margin: 0;
    margin-top: 2px;
}

.form-check-label {
    margin-bottom: 0;
    font-size: var(--font-size-sm);
    line-height: var(--line-height-normal);
}

.form-check-label a {
    color: var(--primary);
    text-decoration: none;
}

.form-check-label a:hover {
    text-decoration: underline;
}

/* Security Badges */
.security-badges {
    background: var(--gray-50);
    padding: var(--space-6);
    border-radius: var(--border-radius);
    margin-top: var(--space-6);
}

.security-badges h4 {
    margin-bottom: var(--space-4);
    text-align: center;
    color: var(--gray-900);
}

.badges {
    display: flex;
    flex-direction: column;
    gap: var(--space-3);
}

.badge {
    display: flex;
    align-items: center;
    gap: var(--space-3);
    color: var(--success);
    font-size: var(--font-size-sm);
}

.badge i {
    width: 20px;
}

/* Responsive Design */
@media (max-width: 768px) {
    .room-review {
        flex-direction: column;
    }
    
    .room-review .room-image {
        width: 100%;
        height: 150px;
    }
    
    .detail-row {
        flex-direction: column;
        align-items: stretch;
        gap: var(--space-1);
    }
    
    .detail-row .value {
        text-align: left;
    }
    
    .payment-label {
        flex-direction: column;
        text-align: center;
        gap: var(--space-2);
    }
    
    .form-actions {
        flex-direction: column;
        align-items: stretch;
    }
    
    .form-actions .btn {
        width: 100%;
        margin-bottom: var(--space-3);
    }
    
    .form-actions .btn:last-child {
        margin-bottom: 0;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('paymentForm');
    const confirmBtn = document.getElementById('confirmBtn');
    
    form.addEventListener('submit', function(e) {
        let isValid = true;
        
        // Check payment method selection
        const paymentMethods = form.querySelectorAll('input[name="payment_method"]');
        const paymentSelected = Array.from(paymentMethods).some(method => method.checked);
        
        if (!paymentSelected) {
            e.preventDefault();
            if (window.hotelApp) {
                window.hotelApp.showToast('Please select a payment method.', 'error');
            }
            isValid = false;
        }
        
        // Check terms agreement
        const termsCheckbox = document.getElementById('terms_agreed');
        if (!termsCheckbox.checked) {
            e.preventDefault();
            if (window.hotelApp) {
                window.hotelApp.showToast('Please agree to the terms and conditions.', 'error');
            }
            isValid = false;
        }
        
        if (isValid) {
            // Show loading state
            confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing Booking...';
            confirmBtn.disabled = true;
        }
    });
    
    // Add confirmation dialog for final booking
    confirmBtn.addEventListener('click', function(e) {
        if (!this.disabled) {
            const confirmed = confirm('Are you sure you want to confirm this booking? This action cannot be undone.');
            if (!confirmed) {
                e.preventDefault();
            }
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>
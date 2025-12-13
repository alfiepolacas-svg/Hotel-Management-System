<?php
/**
 * Booking Step 2: Guest Details
 * 
 * Collect guest information for booking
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

// Get booking parameters
$room_id = intval($_GET['room'] ?? 0);
$check_in = $_GET['check_in'] ?? '';
$check_out = $_GET['check_out'] ?? '';
$guests = intval($_GET['guests'] ?? 1);

// Validate required parameters
if (!$room_id || !$check_in || !$check_out) {
    header('Location: ../rooms/');
    exit();
}

$room = null;
$total_nights = 0;
$total_price = 0;
$errors = [];
$form_data = [];

try {
    // Get room details
    $room_stmt = $conn->prepare("
        SELECT r.*, rt.type_name, rt.description as type_description, rt.max_occupancy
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
    
    // Calculate pricing
    $check_in_date = new DateTime($check_in);
    $check_out_date = new DateTime($check_out);
    $total_nights = $check_in_date->diff($check_out_date)->days;
    $total_price = $total_nights * $room['price_per_night'];
    
} catch (Exception $e) {
    error_log("Guest details page error: " . $e->getMessage());
    header('Location: ../rooms/');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $special_requests = trim($_POST['special_requests'] ?? '');
    $newsletter = isset($_POST['newsletter']);
    
    // Store form data for redisplay
    $form_data = [
        'first_name' => $first_name,
        'last_name' => $last_name,
        'email' => $email,
        'phone' => $phone,
        'address' => $address,
        'city' => $city,
        'country' => $country,
        'special_requests' => $special_requests,
        'newsletter' => $newsletter
    ];
    
    // Validate form data
    if (empty($first_name)) {
        $errors[] = 'First name is required.';
    } elseif (strlen($first_name) < 2) {
        $errors[] = 'First name must be at least 2 characters.';
    }
    
    if (empty($last_name)) {
        $errors[] = 'Last name is required.';
    } elseif (strlen($last_name) < 2) {
        $errors[] = 'Last name must be at least 2 characters.';
    }
    
    if (empty($email)) {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    if (empty($phone)) {
        $errors[] = 'Phone number is required.';
    } elseif (!preg_match('/^[\+]?[\d\s\-\(\)]{10,}$/', $phone)) {
        $errors[] = 'Please enter a valid phone number.';
    }
    
    if (empty($address)) {
        $errors[] = 'Address is required.';
    }
    
    if (empty($city)) {
        $errors[] = 'City is required.';
    }
    
    if (empty($country)) {
        $errors[] = 'Country is required.';
    }
    
    // If no errors, proceed to review step
    if (empty($errors)) {
        // Store booking data in session
        $_SESSION['booking_data'] = [
            'room_id' => $room_id,
            'check_in' => $check_in,
            'check_out' => $check_out,
            'guests' => $guests,
            'guest_details' => $form_data,
            'total_nights' => $total_nights,
            'total_price' => $total_price
        ];
        
        // Redirect to review page
        header('Location: review-booking.php');
        exit();
    }
}

// Pre-fill form if user is logged in
if (isset($_SESSION['guest_id']) && empty($form_data)) {
    try {
        $guest_stmt = $conn->prepare("
            SELECT first_name, last_name, email, phone, address, city, country
            FROM guests WHERE id = ?
        ");
        $guest_stmt->bind_param("i", $_SESSION['guest_id']);
        $guest_stmt->execute();
        $guest_data = $guest_stmt->get_result()->fetch_assoc();
        
        if ($guest_data) {
            $form_data = $guest_data;
        }
    } catch (Exception $e) {
        error_log("Error fetching guest data: " . $e->getMessage());
    }
}

// Page configuration
$page_title = 'Guest Details - Booking';
$page_description = 'Enter guest information for your booking';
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
            <div class="step active">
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
            <!-- Left Column: Guest Details Form -->
            <div class="guest-details-column">
                <div class="booking-section">
                    <h2>Guest Information</h2>
                    <p>Please provide the details for the primary guest who will be checking in.</p>
                    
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
                    
                    <form method="POST" class="guest-form" novalidate>
                        <div class="form-section">
                            <h3>Personal Information</h3>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="first_name">First Name *</label>
                                    <input type="text" id="first_name" name="first_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($form_data['first_name'] ?? ''); ?>"
                                           placeholder="Enter your first name" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="last_name">Last Name *</label>
                                    <input type="text" id="last_name" name="last_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($form_data['last_name'] ?? ''); ?>"
                                           placeholder="Enter your last name" required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="email">Email Address *</label>
                                    <input type="email" id="email" name="email" class="form-control" 
                                           value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>"
                                           placeholder="Enter your email address" required>
                                    <small class="form-text">We'll send your booking confirmation to this email</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="phone">Phone Number *</label>
                                    <input type="tel" id="phone" name="phone" class="form-control" 
                                           value="<?php echo htmlspecialchars($form_data['phone'] ?? ''); ?>"
                                           placeholder="Enter your phone number" required>
                                    <small class="form-text">For booking confirmations and hotel contact</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3>Address Information</h3>
                            
                            <div class="form-group">
                                <label for="address">Street Address *</label>
                                <input type="text" id="address" name="address" class="form-control" 
                                       value="<?php echo htmlspecialchars($form_data['address'] ?? ''); ?>"
                                       placeholder="Enter your street address" required>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="city">City *</label>
                                    <input type="text" id="city" name="city" class="form-control" 
                                           value="<?php echo htmlspecialchars($form_data['city'] ?? ''); ?>"
                                           placeholder="Enter your city" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="country">Country *</label>
                                    <select id="country" name="country" class="form-control" required>
                                        <option value="">Select your country</option>
                                        <option value="Philippines" <?php echo ($form_data['country'] ?? '') === 'Philippines' ? 'selected' : ''; ?>>Philippines</option>
                                        <option value="United States" <?php echo ($form_data['country'] ?? '') === 'United States' ? 'selected' : ''; ?>>United States</option>
                                        <option value="Canada" <?php echo ($form_data['country'] ?? '') === 'Canada' ? 'selected' : ''; ?>>Canada</option>
                                        <option value="United Kingdom" <?php echo ($form_data['country'] ?? '') === 'United Kingdom' ? 'selected' : ''; ?>>United Kingdom</option>
                                        <option value="Australia" <?php echo ($form_data['country'] ?? '') === 'Australia' ? 'selected' : ''; ?>>Australia</option>
                                        <option value="Japan" <?php echo ($form_data['country'] ?? '') === 'Japan' ? 'selected' : ''; ?>>Japan</option>
                                        <option value="South Korea" <?php echo ($form_data['country'] ?? '') === 'South Korea' ? 'selected' : ''; ?>>South Korea</option>
                                        <option value="Singapore" <?php echo ($form_data['country'] ?? '') === 'Singapore' ? 'selected' : ''; ?>>Singapore</option>
                                        <option value="Malaysia" <?php echo ($form_data['country'] ?? '') === 'Malaysia' ? 'selected' : ''; ?>>Malaysia</option>
                                        <option value="Thailand" <?php echo ($form_data['country'] ?? '') === 'Thailand' ? 'selected' : ''; ?>>Thailand</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3>Additional Information</h3>
                            
                            <div class="form-group">
                                <label for="special_requests">Special Requests (Optional)</label>
                                <textarea id="special_requests" name="special_requests" class="form-control" 
                                          rows="4" placeholder="Any special requests or preferences..."><?php echo htmlspecialchars($form_data['special_requests'] ?? ''); ?></textarea>
                                <small class="form-text">Examples: Late check-in, room preferences, dietary restrictions, accessibility needs</small>
                            </div>
                            
                            <div class="form-check">
                                <input type="checkbox" id="newsletter" name="newsletter" class="form-check-input" 
                                       <?php echo ($form_data['newsletter'] ?? false) ? 'checked' : ''; ?>>
                                <label for="newsletter" class="form-check-label">
                                    Subscribe to our newsletter for exclusive offers and hotel updates
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <a href="select-room.php?room=<?php echo $room_id; ?>&check_in=<?php echo urlencode($check_in); ?>&check_out=<?php echo urlencode($check_out); ?>&guests=<?php echo $guests; ?>" 
                               class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Room Selection
                            </a>
                            <button type="submit" class="btn btn-primary" id="continueBtn">
                                <i class="fas fa-arrow-right"></i> Continue to Review
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Right Column: Booking Summary -->
            <div class="booking-summary-column">
                <div class="booking-summary">
                    <h3>Booking Summary</h3>
                    
                    <div class="selected-room-summary">
                        <div class="room-thumbnail">
                            <img src="../assets/images/room-placeholder.jpg" alt="<?php echo htmlspecialchars($room['type_name']); ?>">
                        </div>
                        <div class="room-summary-info">
                            <h4>Room <?php echo htmlspecialchars($room['room_number']); ?></h4>
                            <p><?php echo htmlspecialchars($room['type_name']); ?></p>
                        </div>
                    </div>
                    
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
                        <div class="price-row total">
                            <span>Total</span>
                            <strong><?php echo CURRENCY; ?><?php echo number_format($total_price, 2); ?></strong>
                        </div>
                    </div>
                </div>
                
                <div class="security-notice">
                    <div class="security-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="security-text">
                        <h4>Your data is secure</h4>
                        <p>All personal information is encrypted and protected according to industry standards.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Guest Details Specific Styles */
.guest-details-column {
    max-width: none;
}

.form-section {
    margin-bottom: var(--space-8);
    padding-bottom: var(--space-8);
    border-bottom: 1px solid var(--gray-200);
}

.form-section:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

.form-section h3 {
    color: var(--gray-900);
    margin-bottom: var(--space-6);
    font-size: var(--font-size-xl);
    border-bottom: 2px solid var(--primary);
    padding-bottom: var(--space-2);
    display: inline-block;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-4);
    margin-bottom: var(--space-6);
}

.form-group {
    margin-bottom: var(--space-6);
}

.form-group label {
    font-weight: var(--font-weight-medium);
    color: var(--gray-700);
    margin-bottom: var(--space-2);
    display: block;
}

.form-text {
    color: var(--gray-500);
    font-size: var(--font-size-xs);
    margin-top: var(--space-1);
    display: block;
}

.form-check {
    display: flex;
    align-items: flex-start;
    gap: var(--space-3);
    margin-bottom: var(--space-4);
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

.form-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: var(--space-4);
    margin-top: var(--space-8);
    padding-top: var(--space-8);
    border-top: 1px solid var(--gray-200);
}

/* Room Summary in Sidebar */
.selected-room-summary {
    display: flex;
    gap: var(--space-4);
    margin-bottom: var(--space-6);
    padding-bottom: var(--space-6);
    border-bottom: 1px solid var(--gray-200);
}

.room-thumbnail {
    width: 80px;
    height: 60px;
    border-radius: var(--border-radius);
    overflow: hidden;
    flex-shrink: 0;
}

.room-thumbnail img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.room-summary-info h4 {
    margin-bottom: var(--space-1);
    color: var(--gray-900);
    font-size: var(--font-size-base);
}

.room-summary-info p {
    color: var(--gray-600);
    font-size: var(--font-size-sm);
    margin: 0;
}

/* Security Notice */
.security-notice {
    display: flex;
    gap: var(--space-4);
    background: var(--success);
    color: var(--white);
    padding: var(--space-6);
    border-radius: var(--border-radius);
    margin-top: var(--space-6);
}

.security-icon {
    font-size: var(--font-size-2xl);
    flex-shrink: 0;
}

.security-text h4 {
    margin-bottom: var(--space-2);
    font-size: var(--font-size-base);
    color: var(--white);
}

.security-text p {
    font-size: var(--font-size-sm);
    margin: 0;
    opacity: 0.9;
}

/* Progress step completed state */
.step.completed .step-number {
    background: var(--success);
}

/* Responsive Design */
@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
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
    
    .security-notice {
        flex-direction: column;
        text-align: center;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const form = document.querySelector('.guest-form');
    const continueBtn = document.getElementById('continueBtn');
    
    form.addEventListener('submit', function(e) {
        let isValid = true;
        
        // Clear previous errors
        document.querySelectorAll('.form-error').forEach(error => error.remove());
        
        // Validate required fields
        const requiredFields = [
            { input: document.getElementById('first_name'), message: 'First name is required', minLength: 2 },
            { input: document.getElementById('last_name'), message: 'Last name is required', minLength: 2 },
            { input: document.getElementById('email'), message: 'Valid email is required', type: 'email' },
            { input: document.getElementById('phone'), message: 'Valid phone number is required', type: 'phone' },
            { input: document.getElementById('address'), message: 'Address is required' },
            { input: document.getElementById('city'), message: 'City is required' },
            { input: document.getElementById('country'), message: 'Country is required' }
        ];
        
        requiredFields.forEach(field => {
            const value = field.input.value.trim();
            
            if (!value) {
                showFieldError(field.input, field.message);
                isValid = false;
            } else if (field.minLength && value.length < field.minLength) {
                showFieldError(field.input, `Minimum ${field.minLength} characters required`);
                isValid = false;
            } else if (field.type === 'email' && !isValidEmail(value)) {
                showFieldError(field.input, 'Please enter a valid email address');
                isValid = false;
            } else if (field.type === 'phone' && !isValidPhone(value)) {
                showFieldError(field.input, 'Please enter a valid phone number');
                isValid = false;
            }
        });
        
        if (!isValid) {
            e.preventDefault();
        } else {
            // Show loading state
            continueBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            continueBtn.disabled = true;
        }
    });
    
    function showFieldError(input, message) {
        const error = document.createElement('div');
        error.className = 'form-error';
        error.style.color = 'var(--danger)';
        error.style.fontSize = 'var(--font-size-sm)';
        error.style.marginTop = 'var(--space-1)';
        error.textContent = message;
        
        input.parentNode.appendChild(error);
        input.style.borderColor = 'var(--danger)';
        
        // Clear error on input
        input.addEventListener('input', function() {
            if (error.parentNode) {
                error.remove();
            }
            input.style.borderColor = '';
        }, { once: true });
    }
    
    function isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    function isValidPhone(phone) {
        const re = /^[\+]?[\d\s\-\(\)]+$/;
        return re.test(phone) && phone.replace(/\D/g, '').length >= 10;
    }
});
</script>

<?php include '../includes/footer.php'; ?>
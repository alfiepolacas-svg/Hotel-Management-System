<?php
/**
 * Process Payment Page
 * 
 * Handle payment processing for reservations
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
$page_title = 'Process Payment';
$page_subtitle = 'Process payment for hotel reservation';
$page_css = [];

// Initialize variables
$errors = [];
$form_data = [
    'reservation_id' => '',
    'amount' => '',
    'payment_method' => '',
    'reference_number' => '',
    'notes' => '',
    'payment_date' => date('Y-m-d'),
    'payment_time' => date('H:i')
];

$reservation = null;
$guest = null;
$room = null;

// Get reservation if ID is provided
if (isset($_GET['reservation_id'])) {
    $reservation_id = intval($_GET['reservation_id']);
    $form_data['reservation_id'] = $reservation_id;
    
    // Fetch reservation details
    $reservation_query = "
        SELECT r.*, 
               CONCAT(g.first_name, ' ', g.last_name) as guest_name,
               g.email as guest_email,
               g.phone as guest_phone,
               rm.room_number,
               rt.type_name as room_type,
               rm.price_per_night,
               DATEDIFF(r.check_out_date, r.check_in_date) as nights,
               COALESCE(SUM(p.amount), 0) as paid_amount
        FROM reservations r
        LEFT JOIN guests g ON r.guest_id = g.id
        LEFT JOIN rooms rm ON r.room_id = rm.id
        LEFT JOIN room_types rt ON rm.room_type_id = rt.id
        LEFT JOIN payments p ON r.id = p.reservation_id AND p.status != 'Refunded'
        WHERE r.id = ?
        GROUP BY r.id, g.first_name, g.last_name, g.email, g.phone, rm.room_number, rt.type_name, rm.price_per_night
    ";
    
    $stmt = $conn->prepare($reservation_query);
    $stmt->bind_param("i", $reservation_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $reservation = $result->fetch_assoc();
        $form_data['amount'] = $reservation['total_amount'] - $reservation['paid_amount'];
    } else {
        setFlashMessage("Reservation not found.", 'error');
        header("Location: index.php");
        exit();
    }
    $stmt->close();
}

// Get all unpaid/partially paid reservations for dropdown
$reservations_query = "
    SELECT r.id,
           CONCAT(g.first_name, ' ', g.last_name) as guest_name,
           rm.room_number,
           rt.type_name as room_type,
           r.total_amount,
           COALESCE(SUM(p.amount), 0) as paid_amount,
           (r.total_amount - COALESCE(SUM(p.amount), 0)) as remaining_amount,
           r.check_in_date,
           r.check_out_date,
           r.status
    FROM reservations r
    LEFT JOIN guests g ON r.guest_id = g.id
    LEFT JOIN rooms rm ON r.room_id = rm.id
    LEFT JOIN room_types rt ON rm.room_type_id = rt.id
    LEFT JOIN payments p ON r.id = p.reservation_id AND p.status != 'Refunded'
    WHERE r.status IN ('Confirmed', 'Checked-In', 'Pending')
    GROUP BY r.id, g.first_name, g.last_name, rm.room_number, rt.type_name, r.total_amount, r.check_in_date, r.check_out_date, r.status, r.created_at
    HAVING remaining_amount > 0
    ORDER BY r.created_at DESC
";

$reservations_result = $conn->query($reservations_query);
$available_reservations = $reservations_result->fetch_all(MYSQLI_ASSOC);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize form data
    foreach ($form_data as $key => $default) {
        $form_data[$key] = isset($_POST[$key]) ? sanitize($_POST[$key]) : $default;
    }
    
    // Verify CSRF token
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($csrf_token)) {
        $errors[] = "Invalid form submission. Please try again.";
    }
    
    // Validation
    if (empty($form_data['reservation_id'])) {
        $errors[] = "Please select a reservation.";
    }
    
    if (empty($form_data['amount']) || $form_data['amount'] <= 0) {
        $errors[] = "Please enter a valid payment amount.";
    }
    
    if (empty($form_data['payment_method'])) {
        $errors[] = "Please select a payment method.";
    }
    
    if (empty($form_data['payment_date'])) {
        $errors[] = "Payment date is required.";
    }
    
    if (!empty($form_data['payment_date']) && strtotime($form_data['payment_date']) > time()) {
        $errors[] = "Payment date cannot be in the future.";
    }
    
    // Validate amount doesn't exceed remaining balance
    if (!empty($form_data['reservation_id']) && !empty($form_data['amount'])) {
        $balance_check = $conn->prepare("
            SELECT (r.total_amount - COALESCE(SUM(p.amount), 0)) as remaining_amount
            FROM reservations r
            LEFT JOIN payments p ON r.id = p.reservation_id AND p.status != 'Refunded'
            WHERE r.id = ?
            GROUP BY r.id
        ");
        $balance_check->bind_param("i", $form_data['reservation_id']);
        $balance_check->execute();
        $balance_result = $balance_check->get_result();
        
        if ($balance_result->num_rows > 0) {
            $balance_data = $balance_result->fetch_assoc();
            if ($form_data['amount'] > $balance_data['remaining_amount']) {
                $errors[] = "Payment amount cannot exceed remaining balance of ₱" . number_format($balance_data['remaining_amount'], 2);
            }
        }
        $balance_check->close();
    }
    
    // Generate reference number if not provided
    if (empty($form_data['reference_number'])) {
        $form_data['reference_number'] = strtoupper($form_data['payment_method'][0] . $form_data['payment_method'][1]) . '-' . date('Y') . '-' . str_pad($form_data['reservation_id'], 4, '0', STR_PAD_LEFT) . '-' . time();
    }
    
    // If no errors, process the payment
    if (empty($errors)) {
        // Combine date and time
        $payment_datetime = $form_data['payment_date'] . ' ' . $form_data['payment_time'] . ':00';
        
        $insert_stmt = $conn->prepare("
            INSERT INTO payments (
                reservation_id, amount, payment_method, payment_date,
                status, reference_number, notes
            ) VALUES (?, ?, ?, ?, 'Completed', ?, ?)
        ");
        
        $insert_stmt->bind_param(
            "idssss",
            $form_data['reservation_id'],
            $form_data['amount'],
            $form_data['payment_method'],
            $payment_datetime,
            $form_data['reference_number'],
            $form_data['notes']
        );
        
        if ($insert_stmt->execute()) {
            $payment_id = $insert_stmt->insert_id;
            $insert_stmt->close();
            
            // Check if reservation is fully paid
            $payment_check = $conn->prepare("
                SELECT (r.total_amount - COALESCE(SUM(p.amount), 0)) as remaining_amount
                FROM reservations r
                LEFT JOIN payments p ON r.id = p.reservation_id AND p.status != 'Refunded'
                WHERE r.id = ?
                GROUP BY r.id
            ");
            $payment_check->bind_param("i", $form_data['reservation_id']);
            $payment_check->execute();
            $check_result = $payment_check->get_result();
            $remaining = $check_result->fetch_assoc()['remaining_amount'];
            $payment_check->close();
            
            $status_message = "Payment processed successfully!";
            if ($remaining <= 0) {
                $status_message .= " Reservation is now fully paid.";
            } else {
                $status_message .= " Remaining balance: ₱" . number_format($remaining, 2);
            }
            
            // Redirect with success message
            setFlashMessage($status_message, 'success');
            header("Location: view.php?id={$payment_id}");
            exit();
        } else {
            $errors[] = "Failed to process payment. Please try again.";
            $insert_stmt->close();
        }
    }
}

// Generate CSRF token
$csrf_token = generateCSRFToken();

// Set header actions
$header_actions = '
    <a href="index.php" class="btn btn-outline">
        <i class="fas fa-arrow-left"></i> Back to Payments
    </a>
';

// Include header
include '../../includes/header.php';
?>

<!-- Page Content -->
<div style="padding: var(--space-8);">
    <div style="max-width: 800px; margin: 0 auto;">
        <!-- Payment Form -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-credit-card" style="color: var(--primary); margin-right: var(--space-2);"></i>
                    Process Payment
                </h3>
                <p class="card-subtitle">Record payment for hotel reservation</p>
            </div>
            
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <!-- Reservation Selection -->
                <div style="margin-bottom: var(--space-8);">
                    <h4 style="color: var(--gray-700); margin-bottom: var(--space-4); padding-bottom: var(--space-2); border-bottom: 1px solid var(--gray-200);">
                        <i class="fas fa-calendar-check" style="margin-right: var(--space-2);"></i>
                        Reservation Details
                    </h4>
                    
                    <?php if ($reservation): ?>
                        <!-- Existing Reservation Details -->
                        <input type="hidden" name="reservation_id" value="<?php echo $reservation['id']; ?>">
                        
                        <div style="background: var(--gray-50); padding: var(--space-6); border-radius: var(--radius-lg); margin-bottom: var(--space-6);">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6);">
                                <div>
                                    <h5 style="color: var(--gray-900); margin-bottom: var(--space-3);">Guest Information</h5>
                                    <div style="margin-bottom: var(--space-2);">
                                        <strong><?php echo htmlspecialchars($reservation['guest_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                        <?php echo htmlspecialchars($reservation['guest_email'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                        <?php echo htmlspecialchars($reservation['guest_phone'], ENT_QUOTES, 'UTF-8'); ?>
                                    </div>
                                </div>
                                
                                <div>
                                    <h5 style="color: var(--gray-900); margin-bottom: var(--space-3);">Reservation Details</h5>
                                    <div style="margin-bottom: var(--space-2);">
                                        Room <?php echo htmlspecialchars($reservation['room_number'], ENT_QUOTES, 'UTF-8'); ?> 
                                        (<?php echo htmlspecialchars($reservation['room_type'], ENT_QUOTES, 'UTF-8'); ?>)
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-600); margin-bottom: var(--space-1);">
                                        <?php echo formatDate($reservation['check_in_date'], 'M d') . ' - ' . formatDate($reservation['check_out_date'], 'M d, Y'); ?>
                                    </div>
                                    <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                        <?php echo $reservation['nights']; ?> night(s) × ₱<?php echo number_format($reservation['price_per_night'], 2); ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div style="margin-top: var(--space-4); padding-top: var(--space-4); border-top: 1px solid var(--gray-300);">
                                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: var(--space-4);">
                                    <div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-500);">Total Amount</div>
                                        <div style="font-size: var(--font-size-lg); font-weight: var(--font-weight-semibold);">
                                            ₱<?php echo number_format($reservation['total_amount'], 2); ?>
                                        </div>
                                    </div>
                                    <div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-500);">Paid Amount</div>
                                        <div style="font-size: var(--font-size-lg); font-weight: var(--font-weight-semibold); color: var(--success);">
                                            ₱<?php echo number_format($reservation['paid_amount'], 2); ?>
                                        </div>
                                    </div>
                                    <div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-500);">Remaining Balance</div>
                                        <div style="font-size: var(--font-size-lg); font-weight: var(--font-weight-semibold); color: var(--warning);">
                                            ₱<?php echo number_format($reservation['total_amount'] - $reservation['paid_amount'], 2); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Reservation Selection -->
                        <div class="form-group">
                            <label for="reservation_id" class="form-label">Select Reservation *</label>
                            <select id="reservation_id" name="reservation_id" class="form-select" required onchange="updateReservationDetails()">
                                <option value="">Choose a reservation to process payment</option>
                                <?php foreach ($available_reservations as $res): ?>
                                    <option value="<?php echo $res['id']; ?>" 
                                            data-amount="<?php echo $res['remaining_amount']; ?>"
                                            data-guest="<?php echo htmlspecialchars($res['guest_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                            data-room="Room <?php echo htmlspecialchars($res['room_number'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($res['room_type'], ENT_QUOTES, 'UTF-8'); ?>)"
                                            data-dates="<?php echo formatDate($res['check_in_date'], 'M d') . ' - ' . formatDate($res['check_out_date'], 'M d, Y'); ?>"
                                            <?php echo $form_data['reservation_id'] == $res['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($res['guest_name'], ENT_QUOTES, 'UTF-8'); ?> - 
                                        Room <?php echo htmlspecialchars($res['room_number'], ENT_QUOTES, 'UTF-8'); ?> 
                                        (Balance: ₱<?php echo number_format($res['remaining_amount'], 2); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Dynamic Reservation Details -->
                        <div id="reservationDetails" style="display: none; background: var(--gray-50); padding: var(--space-6); border-radius: var(--radius-lg); margin-top: var(--space-4);">
                            <h5 style="color: var(--gray-900); margin-bottom: var(--space-3);">Selected Reservation</h5>
                            <div id="reservationInfo"></div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Payment Information -->
                <div style="margin-bottom: var(--space-8);">
                    <h4 style="color: var(--gray-700); margin-bottom: var(--space-4); padding-bottom: var(--space-2); border-bottom: 1px solid var(--gray-200);">
                        <i class="fas fa-money-bill" style="margin-right: var(--space-2);"></i>
                        Payment Information
                    </h4>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6);">
                        <div class="form-group">
                            <label for="amount" class="form-label">Payment Amount (₱) *</label>
                            <input type="number" id="amount" name="amount" class="form-input" 
                                   value="<?php echo htmlspecialchars($form_data['amount'], ENT_QUOTES, 'UTF-8'); ?>" 
                                   placeholder="0.00" step="0.01" min="0" required>
                            <div class="form-help">Enter the amount being paid</div>
                        </div>
                        
                        <div class="form-group">
                            <label for="payment_method" class="form-label">Payment Method *</label>
                            <select id="payment_method" name="payment_method" class="form-select" required>
                                <option value="">Select Payment Method</option>
                                <option value="Cash" <?php echo $form_data['payment_method'] === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                                <option value="Credit Card" <?php echo $form_data['payment_method'] === 'Credit Card' ? 'selected' : ''; ?>>Credit Card</option>
                                <option value="Debit Card" <?php echo $form_data['payment_method'] === 'Debit Card' ? 'selected' : ''; ?>>Debit Card</option>
                                <option value="Online Transfer" <?php echo $form_data['payment_method'] === 'Online Transfer' ? 'selected' : ''; ?>>Online Transfer</option>
                                <option value="GCash" <?php echo $form_data['payment_method'] === 'GCash' ? 'selected' : ''; ?>>GCash</option>
                                <option value="PayPal" <?php echo $form_data['payment_method'] === 'PayPal' ? 'selected' : ''; ?>>PayPal</option>
                                <option value="Bank Transfer" <?php echo $form_data['payment_method'] === 'Bank Transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                                <option value="Other" <?php echo $form_data['payment_method'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6);">
                        <div class="form-group">
                            <label for="payment_date" class="form-label">Payment Date *</label>
                            <input type="date" id="payment_date" name="payment_date" class="form-input" 
                                   value="<?php echo htmlspecialchars($form_data['payment_date'], ENT_QUOTES, 'UTF-8'); ?>" 
                                   max="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="payment_time" class="form-label">Payment Time *</label>
                            <input type="time" id="payment_time" name="payment_time" class="form-input" 
                                   value="<?php echo htmlspecialchars($form_data['payment_time'], ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="reference_number" class="form-label">Reference Number</label>
                        <input type="text" id="reference_number" name="reference_number" class="form-input" 
                               value="<?php echo htmlspecialchars($form_data['reference_number'], ENT_QUOTES, 'UTF-8'); ?>" 
                               placeholder="Auto-generated if left empty">
                        <div class="form-help">Transaction reference, receipt number, or confirmation code</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea id="notes" name="notes" class="form-textarea" rows="3" 
                                  placeholder="Additional notes about the payment..."><?php echo htmlspecialchars($form_data['notes'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>
                </div>
                
                <!-- Form Actions -->
                <div class="card-footer">
                    <a href="index.php" class="btn btn-outline">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-credit-card"></i> Process Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- JavaScript for dynamic updates -->
<script>
function updateReservationDetails() {
    const select = document.getElementById('reservation_id');
    const detailsDiv = document.getElementById('reservationDetails');
    const infoDiv = document.getElementById('reservationInfo');
    const amountInput = document.getElementById('amount');
    
    if (select.value) {
        const option = select.options[select.selectedIndex];
        const amount = option.getAttribute('data-amount');
        const guest = option.getAttribute('data-guest');
        const room = option.getAttribute('data-room');
        const dates = option.getAttribute('data-dates');
        
        infoDiv.innerHTML = `
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-4);">
                <div>
                    <div style="font-weight: var(--font-weight-medium);">${guest}</div>
                    <div style="font-size: var(--font-size-sm); color: var(--gray-600);">${room}</div>
                </div>
                <div>
                    <div style="font-size: var(--font-size-sm); color: var(--gray-600);">${dates}</div>
                    <div style="font-weight: var(--font-weight-semibold); color: var(--warning);">
                        Balance: ₱${parseFloat(amount).toLocaleString('en-US', {minimumFractionDigits: 2})}
                    </div>
                </div>
            </div>
        `;
        
        detailsDiv.style.display = 'block';
        amountInput.value = amount;
        amountInput.max = amount;
    } else {
        detailsDiv.style.display = 'none';
        amountInput.value = '';
        amountInput.removeAttribute('max');
    }
}

// Initialize if reservation is pre-selected
document.addEventListener('DOMContentLoaded', function() {
    updateReservationDetails();
    
    // Focus amount input if reservation is already selected
    const reservationSelect = document.getElementById('reservation_id');
    const amountInput = document.getElementById('amount');
    
    if (reservationSelect.value) {
        amountInput.focus();
    }
});
</script>

<?php include '../../includes/footer.php'; ?>
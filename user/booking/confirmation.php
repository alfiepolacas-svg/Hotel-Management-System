<?php
/**
 * Booking Step 4: Confirmation
 * 
 * Display booking confirmation details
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

// Check if confirmation data exists
if (!isset($_SESSION['booking_confirmation'])) {
    header('Location: ../rooms/');
    exit();
}

$confirmation = $_SESSION['booking_confirmation'];

// Page configuration
$page_title = 'Booking Confirmed';
$page_description = 'Your booking has been confirmed successfully';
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
            <div class="step completed">
                <div class="step-number">
                    <i class="fas fa-check"></i>
                </div>
                <div class="step-label">Review & Payment</div>
            </div>
            <div class="step completed">
                <div class="step-number">
                    <i class="fas fa-check"></i>
                </div>
                <div class="step-label">Confirmation</div>
            </div>
        </div>
    </div>
</section>

<!-- Confirmation Content -->
<section class="confirmation-container">
    <div class="container">
        <div class="confirmation-content">
            <!-- Success Message -->
            <div class="success-header">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h1>Booking Confirmed!</h1>
                <p>Thank you for choosing <?php echo SITE_NAME; ?>. Your reservation has been successfully confirmed.</p>
            </div>
            
            <!-- Booking Details Card -->
            <div class="confirmation-card">
                <div class="card-header">
                    <h2>Booking Details</h2>
                    <div class="booking-ref">
                        <strong>Booking Reference: </strong>
                        <span class="reference-code"><?php echo htmlspecialchars($confirmation['booking_reference']); ?></span>
                    </div>
                </div>
                
                <div class="card-content">
                    <div class="details-grid">
                        <div class="detail-section">
                            <h3>Room Information</h3>
                            <div class="detail-item">
                                <span class="label">Room:</span>
                                <span class="value">Room <?php echo htmlspecialchars($confirmation['room_number']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="label">Type:</span>
                                <span class="value"><?php echo htmlspecialchars($confirmation['room_type']); ?></span>
                            </div>
                        </div>
                        
                        <div class="detail-section">
                            <h3>Stay Details</h3>
                            <div class="detail-item">
                                <span class="label">Check-in:</span>
                                <span class="value"><?php echo date('l, F j, Y', strtotime($confirmation['check_in'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="label">Check-out:</span>
                                <span class="value"><?php echo date('l, F j, Y', strtotime($confirmation['check_out'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="label">Guests:</span>
                                <span class="value"><?php echo $confirmation['guests']; ?> <?php echo $confirmation['guests'] == 1 ? 'Guest' : 'Guests'; ?></span>
                            </div>
                        </div>
                        
                        <div class="detail-section">
                            <h3>Guest Information</h3>
                            <div class="detail-item">
                                <span class="label">Name:</span>
                                <span class="value"><?php echo htmlspecialchars($confirmation['guest_name']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="label">Email:</span>
                                <span class="value"><?php echo htmlspecialchars($confirmation['guest_email']); ?></span>
                            </div>
                        </div>
                        
                        <div class="detail-section">
                            <h3>Payment Summary</h3>
                            <div class="detail-item total-amount">
                                <span class="label">Total Amount:</span>
                                <span class="value"><?php echo CURRENCY; ?><?php echo number_format($confirmation['total_amount'], 2); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Next Steps -->
            <div class="next-steps">
                <h2>What's Next?</h2>
                <div class="steps-grid">
                    <div class="step-item">
                        <div class="step-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="step-content">
                            <h4>Confirmation Email</h4>
                            <p>A confirmation email has been sent to <?php echo htmlspecialchars($confirmation['guest_email']); ?> with your booking details and voucher.</p>
                        </div>
                    </div>
                    
                    <div class="step-item">
                        <div class="step-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="step-content">
                            <h4>Check-in Information</h4>
                            <p>Check-in is at 3:00 PM. Please bring a valid ID and your booking reference number.</p>
                        </div>
                    </div>
                    
                    <div class="step-item">
                        <div class="step-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="step-content">
                            <h4>Need Assistance?</h4>
                            <p>Contact our front desk at <?php echo SITE_PHONE; ?> for any questions or special requests.</p>
                        </div>
                    </div>
                    
                    <div class="step-item">
                        <div class="step-icon">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div class="step-content">
                            <h4>Cancellation Policy</h4>
                            <p>Free cancellation up to 24 hours before check-in. After that, one night's stay will be charged.</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="confirmation-actions">
                <button onclick="window.print()" class="btn btn-outline-primary">
                    <i class="fas fa-print"></i> Print Confirmation
                </button>
                
                <a href="../rooms/" class="btn btn-outline-secondary">
                    <i class="fas fa-search"></i> Book Another Room
                </a>
                
                <a href="../" class="btn btn-primary">
                    <i class="fas fa-home"></i> Back to Homepage
                </a>
            </div>
            
            <!-- Hotel Information -->
            <div class="hotel-info">
                <h3><?php echo SITE_NAME; ?></h3>
                <div class="info-grid">
                    <div class="info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?php echo SITE_ADDRESS; ?></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-phone"></i>
                        <span><?php echo SITE_PHONE; ?></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-envelope"></i>
                        <span><?php echo SITE_EMAIL; ?></span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-globe"></i>
                        <span><?php echo SITE_URL; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Confirmation Page Styles */
.confirmation-container {
    padding: var(--space-12) 0;
    background: var(--gray-50);
}

.confirmation-content {
    max-width: 800px;
    margin: 0 auto;
}

/* Success Header */
.success-header {
    text-align: center;
    margin-bottom: var(--space-12);
    background: var(--white);
    padding: var(--space-12);
    border-radius: var(--border-radius-xl);
    box-shadow: var(--shadow-lg);
}

.success-icon {
    font-size: 4rem;
    color: var(--success);
    margin-bottom: var(--space-6);
}

.success-header h1 {
    color: var(--gray-900);
    margin-bottom: var(--space-4);
    font-size: var(--font-size-4xl);
}

.success-header p {
    color: var(--gray-600);
    font-size: var(--font-size-lg);
    margin: 0;
    max-width: 500px;
    margin: 0 auto;
}

/* Confirmation Card */
.confirmation-card {
    background: var(--white);
    border-radius: var(--border-radius-xl);
    box-shadow: var(--shadow-lg);
    margin-bottom: var(--space-12);
    overflow: hidden;
}

.card-header {
    background: var(--primary);
    color: var(--white);
    padding: var(--space-8);
    text-align: center;
}

.card-header h2 {
    margin-bottom: var(--space-4);
    color: var(--white);
}

.booking-ref {
    font-size: var(--font-size-lg);
}

.reference-code {
    font-family: 'Courier New', monospace;
    background: rgba(255, 255, 255, 0.2);
    padding: var(--space-2) var(--space-4);
    border-radius: var(--border-radius);
    font-weight: var(--font-weight-bold);
}

.card-content {
    padding: var(--space-8);
}

.details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: var(--space-8);
}

.detail-section h3 {
    color: var(--primary);
    margin-bottom: var(--space-4);
    font-size: var(--font-size-lg);
    border-bottom: 2px solid var(--primary);
    padding-bottom: var(--space-2);
}

.detail-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: var(--space-3) 0;
    border-bottom: 1px solid var(--gray-100);
}

.detail-item:last-child {
    border-bottom: none;
}

.detail-item .label {
    color: var(--gray-600);
    font-weight: var(--font-weight-medium);
}

.detail-item .value {
    color: var(--gray-900);
    font-weight: var(--font-weight-medium);
}

.detail-item.total-amount {
    font-size: var(--font-size-lg);
    font-weight: var(--font-weight-bold);
    color: var(--primary);
    border-bottom: none;
    padding-top: var(--space-4);
    border-top: 2px solid var(--primary);
}

/* Next Steps */
.next-steps {
    background: var(--white);
    border-radius: var(--border-radius-xl);
    box-shadow: var(--shadow-lg);
    padding: var(--space-8);
    margin-bottom: var(--space-12);
}

.next-steps h2 {
    text-align: center;
    margin-bottom: var(--space-8);
    color: var(--gray-900);
}

.steps-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: var(--space-6);
}

.step-item {
    display: flex;
    gap: var(--space-4);
    padding: var(--space-6);
    border: 1px solid var(--gray-200);
    border-radius: var(--border-radius-lg);
    background: var(--gray-50);
}

.step-icon {
    font-size: var(--font-size-2xl);
    color: var(--primary);
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.step-content h4 {
    color: var(--gray-900);
    margin-bottom: var(--space-2);
    font-size: var(--font-size-base);
}

.step-content p {
    color: var(--gray-600);
    font-size: var(--font-size-sm);
    margin: 0;
    line-height: var(--line-height-relaxed);
}

/* Action Buttons */
.confirmation-actions {
    display: flex;
    justify-content: center;
    gap: var(--space-4);
    margin-bottom: var(--space-12);
    flex-wrap: wrap;
}

.confirmation-actions .btn {
    min-width: 160px;
}

/* Hotel Information */
.hotel-info {
    background: var(--white);
    border-radius: var(--border-radius-xl);
    box-shadow: var(--shadow-lg);
    padding: var(--space-8);
    text-align: center;
}

.hotel-info h3 {
    color: var(--primary);
    margin-bottom: var(--space-6);
    font-size: var(--font-size-2xl);
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: var(--space-4);
}

.info-item {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: var(--space-2);
    color: var(--gray-600);
    font-size: var(--font-size-sm);
}

.info-item i {
    color: var(--primary);
    width: 16px;
}

/* Print Styles */
@media print {
    .booking-progress,
    .confirmation-actions,
    .navbar,
    .footer {
        display: none !important;
    }
    
    .confirmation-container {
        padding: 0;
        background: white;
    }
    
    .confirmation-content {
        max-width: none;
    }
    
    .confirmation-card,
    .next-steps,
    .hotel-info {
        box-shadow: none;
        border: 1px solid var(--gray-300);
        margin-bottom: var(--space-8);
        page-break-inside: avoid;
    }
    
    .steps-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .step-item {
        page-break-inside: avoid;
    }
}

/* Responsive Design */
@media (max-width: 768px) {
    .success-header {
        padding: var(--space-8) var(--space-6);
    }
    
    .success-header h1 {
        font-size: var(--font-size-3xl);
    }
    
    .details-grid {
        grid-template-columns: 1fr;
        gap: var(--space-6);
    }
    
    .steps-grid {
        grid-template-columns: 1fr;
    }
    
    .step-item {
        flex-direction: column;
        text-align: center;
    }
    
    .confirmation-actions {
        flex-direction: column;
        align-items: stretch;
    }
    
    .confirmation-actions .btn {
        width: 100%;
        min-width: auto;
        margin-bottom: var(--space-3);
    }
    
    .confirmation-actions .btn:last-child {
        margin-bottom: 0;
    }
    
    .info-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .confirmation-container {
        padding: var(--space-8) 0;
    }
    
    .success-header,
    .card-content,
    .next-steps,
    .hotel-info {
        padding: var(--space-6) var(--space-4);
    }
    
    .card-header {
        padding: var(--space-6) var(--space-4);
    }
    
    .reference-code {
        display: block;
        margin-top: var(--space-2);
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add confetti animation (if you want to add celebration effect)
    if (typeof confetti !== 'undefined') {
        setTimeout(() => {
            confetti({
                particleCount: 100,
                spread: 70,
                origin: { y: 0.6 }
            });
        }, 500);
    }
    
    // Auto-focus on print button for keyboard users
    const printBtn = document.querySelector('button[onclick*="print"]');
    if (printBtn) {
        printBtn.focus();
    }
    
    // Clear booking confirmation from session after 5 minutes to prevent refresh issues
    setTimeout(() => {
        fetch('clear-session.php', { method: 'POST' })
            .catch(err => console.log('Session cleanup failed:', err));
    }, 300000); // 5 minutes
});
</script>

<?php 
// Clear the confirmation data after display to prevent refresh issues
unset($_SESSION['booking_confirmation']);

include '../includes/footer.php'; 
?>
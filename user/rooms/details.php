<?php
/**
 * Room Details Page
 * 
 * Detailed view of a specific room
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

// Get room ID
$room_id = intval($_GET['id'] ?? 0);

if (!$room_id) {
    header('Location: index.php');
    exit();
}

$room = null;
$amenities = [];
$similar_rooms = [];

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
        header('Location: index.php');
        exit();
    }
    
    // Get room amenities
    $amenities_stmt = $conn->prepare("
        SELECT a.name, a.icon, a.description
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
    
    // Get similar rooms
    $similar_stmt = $conn->prepare("
        SELECT r.*, rt.type_name
        FROM rooms r
        LEFT JOIN room_types rt ON r.room_type_id = rt.id
        WHERE r.id != ? AND r.room_type_id = ? AND r.status = 'Available'
        ORDER BY ABS(r.price_per_night - ?) ASC
        LIMIT 3
    ");
    $similar_stmt->bind_param("iid", $room_id, $room['room_type_id'], $room['price_per_night']);
    $similar_stmt->execute();
    $similar_result = $similar_stmt->get_result();
    
    while ($similar = $similar_result->fetch_assoc()) {
        $similar_rooms[] = $similar;
    }
    
} catch (Exception $e) {
    error_log("Room details error: " . $e->getMessage());
    header('Location: index.php');
    exit();
}

// Page configuration
$page_title = 'Room ' . $room['room_number'] . ' - ' . $room['type_name'];
$page_description = $room['type_description'];
$active_page = 'rooms';

// Include header
include '../includes/header.php';
?>

<!-- Room Gallery Section -->
<section class="room-gallery">
    <div class="container">
        <div class="gallery-grid">
            <div class="main-image">
                <img src="../assets/images/room-main.jpg" alt="<?php echo htmlspecialchars($room['type_name']); ?>">
            </div>
            <div class="thumbnail-grid">
                <img src="../assets/images/room-1.jpg" alt="Room view 1">
                <img src="../assets/images/room-2.jpg" alt="Room view 2">
                <img src="../assets/images/room-3.jpg" alt="Room view 3">
                <img src="../assets/images/room-4.jpg" alt="Room view 4">
            </div>
        </div>
    </div>
</section>

<!-- Room Details Section -->
<section class="room-details">
    <div class="container">
        <div class="details-grid">
            <!-- Left Column - Room Info -->
            <div class="room-info">
                <div class="room-header">
                    <div class="breadcrumb">
                        <a href="index.php">All Rooms</a>
                        <span>/</span>
                        <span><?php echo htmlspecialchars($room['type_name']); ?></span>
                    </div>
                    
                    <h1>Room <?php echo htmlspecialchars($room['room_number']); ?></h1>
                    <h2 class="room-type"><?php echo htmlspecialchars($room['type_name']); ?></h2>
                    
                    <div class="room-rating">
                        <div class="stars">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <span class="rating-text">(4.8 out of 5 based on 127 reviews)</span>
                    </div>
                </div>
                
                <div class="room-description">
                    <h3>About This Room</h3>
                    <p><?php echo nl2br(htmlspecialchars($room['type_description'])); ?></p>
                    
                    <?php if ($room['description']): ?>
                        <p><?php echo nl2br(htmlspecialchars($room['description'])); ?></p>
                    <?php endif; ?>
                </div>
                
                <div class="room-specs">
                    <h3>Room Specifications</h3>
                    <div class="specs-grid">
                        <div class="spec-item">
                            <i class="fas fa-users"></i>
                            <div>
                                <strong>Max Occupancy</strong>
                                <span><?php echo $room['max_occupancy']; ?> guests</span>
                            </div>
                        </div>
                        
                        <div class="spec-item">
                            <i class="fas fa-layer-group"></i>
                            <div>
                                <strong>Floor</strong>
                                <span>Floor <?php echo $room['floor']; ?></span>
                            </div>
                        </div>
                        
                        <div class="spec-item">
                            <i class="fas fa-ruler-combined"></i>
                            <div>
                                <strong>Room Size</strong>
                                <span>35 m² / 377 ft²</span>
                            </div>
                        </div>
                        
                        <div class="spec-item">
                            <i class="fas fa-bed"></i>
                            <div>
                                <strong>Bed Type</strong>
                                <span>King Size Bed</span>
                            </div>
                        </div>
                        
                        <div class="spec-item">
                            <i class="fas fa-eye"></i>
                            <div>
                                <strong>View</strong>
                                <span>City/Garden View</span>
                            </div>
                        </div>
                        
                        <div class="spec-item">
                            <i class="fas fa-wifi"></i>
                            <div>
                                <strong>Internet</strong>
                                <span>Free High-Speed WiFi</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($amenities)): ?>
                <div class="room-amenities">
                    <h3>Room Amenities</h3>
                    <div class="amenities-grid">
                        <?php foreach ($amenities as $amenity): ?>
                            <div class="amenity-item">
                                <?php if ($amenity['icon']): ?>
                                    <i class="<?php echo htmlspecialchars($amenity['icon']); ?>"></i>
                                <?php else: ?>
                                    <i class="fas fa-check"></i>
                                <?php endif; ?>
                                <span><?php echo htmlspecialchars($amenity['name']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="room-policies">
                    <h3>Hotel Policies</h3>
                    <div class="policies-grid">
                        <div class="policy-item">
                            <i class="fas fa-clock"></i>
                            <div>
                                <strong>Check-in</strong>
                                <span>3:00 PM - 12:00 AM</span>
                            </div>
                        </div>
                        
                        <div class="policy-item">
                            <i class="fas fa-sign-out-alt"></i>
                            <div>
                                <strong>Check-out</strong>
                                <span>12:00 PM</span>
                            </div>
                        </div>
                        
                        <div class="policy-item">
                            <i class="fas fa-ban"></i>
                            <div>
                                <strong>Smoking</strong>
                                <span>Non-smoking room</span>
                            </div>
                        </div>
                        
                        <div class="policy-item">
                            <i class="fas fa-paw"></i>
                            <div>
                                <strong>Pets</strong>
                                <span>Pets allowed (fee may apply)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Column - Booking Card -->
            <div class="booking-sidebar">
                <div class="booking-card">
                    <div class="price-header">
                        <div class="price">
                            <span class="amount"><?php echo CURRENCY; ?><?php echo number_format($room['price_per_night'], 2); ?></span>
                            <span class="period">per night</span>
                        </div>
                        <div class="rating-badge">
                            <i class="fas fa-star"></i>
                            <span>4.8</span>
                        </div>
                    </div>
                    
                    <form class="booking-form" action="../booking/select-room.php" method="GET">
                        <input type="hidden" name="room" value="<?php echo $room['id']; ?>">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="check_in">Check-in</label>
                                <input type="date" id="check_in" name="check_in" class="form-control" 
                                       min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="check_out">Check-out</label>
                                <input type="date" id="check_out" name="check_out" class="form-control" 
                                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="guests">Guests</label>
                            <select id="guests" name="guests" class="form-control">
                                <?php for ($i = 1; $i <= $room['max_occupancy']; $i++): ?>
                                    <option value="<?php echo $i; ?>" <?php echo $i == 2 ? 'selected' : ''; ?>>
                                        <?php echo $i; ?> <?php echo $i == 1 ? 'Guest' : 'Guests'; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-calendar-check"></i> Reserve This Room
                        </button>
                    </form>
                    
                    <div class="booking-note">
                        <i class="fas fa-info-circle"></i>
                        <span>Free cancellation up to 24 hours before check-in</span>
                    </div>
                    
                    <div class="contact-info">
                        <p>Need help with your booking?</p>
                        <a href="tel:<?php echo str_replace([' ', '-', '(', ')'], '', SITE_PHONE); ?>" class="contact-link">
                            <i class="fas fa-phone"></i> <?php echo SITE_PHONE; ?>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Similar Rooms Section -->
<?php if (!empty($similar_rooms)): ?>
<section class="similar-rooms">
    <div class="container">
        <h2>Similar Rooms</h2>
        <div class="similar-grid">
            <?php foreach ($similar_rooms as $similar): ?>
                <div class="similar-card">
                    <div class="similar-image">
                        <img src="../assets/images/room-placeholder.jpg" alt="<?php echo htmlspecialchars($similar['type_name']); ?>">
                    </div>
                    <div class="similar-content">
                        <h4>Room <?php echo htmlspecialchars($similar['room_number']); ?></h4>
                        <p class="similar-type"><?php echo htmlspecialchars($similar['type_name']); ?></p>
                        <div class="similar-price">
                            <span><?php echo CURRENCY; ?><?php echo number_format($similar['price_per_night'], 2); ?></span>
                            <small>per night</small>
                        </div>
                        <a href="details.php?id=<?php echo $similar['id']; ?>" class="btn btn-outline-primary btn-sm">
                            View Details
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<style>
/* Room Gallery */
.room-gallery {
    padding: var(--space-8) 0;
}

.gallery-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: var(--space-4);
    max-height: 500px;
}

.main-image {
    border-radius: var(--border-radius-lg);
    overflow: hidden;
}

.main-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.thumbnail-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-4);
}

.thumbnail-grid img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: var(--border-radius);
    cursor: pointer;
    transition: var(--transition-transform);
}

.thumbnail-grid img:hover {
    transform: scale(1.05);
}

/* Room Details */
.room-details {
    padding: var(--space-12) 0;
}

.details-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: var(--space-12);
}

.room-info > div {
    margin-bottom: var(--space-8);
}

.breadcrumb {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    margin-bottom: var(--space-4);
    font-size: var(--font-size-sm);
    color: var(--gray-600);
}

.breadcrumb a {
    color: var(--primary);
    text-decoration: none;
}

.room-header h1 {
    font-size: var(--font-size-5xl);
    color: var(--gray-900);
    margin-bottom: var(--space-2);
}

.room-type {
    font-size: var(--font-size-2xl);
    color: var(--primary);
    margin-bottom: var(--space-4);
}

.room-rating {
    display: flex;
    align-items: center;
    gap: var(--space-3);
}

.stars {
    color: var(--warning);
    font-size: var(--font-size-lg);
}

.rating-text {
    color: var(--gray-600);
    font-size: var(--font-size-sm);
}

.room-description h3,
.room-specs h3,
.room-amenities h3,
.room-policies h3 {
    font-size: var(--font-size-xl);
    color: var(--gray-900);
    margin-bottom: var(--space-4);
    border-bottom: 2px solid var(--primary);
    padding-bottom: var(--space-2);
    display: inline-block;
}

.specs-grid,
.amenities-grid,
.policies-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: var(--space-4);
}

.spec-item,
.policy-item {
    display: flex;
    align-items: center;
    gap: var(--space-3);
    padding: var(--space-3);
    background: var(--gray-50);
    border-radius: var(--border-radius);
}

.spec-item i,
.policy-item i {
    color: var(--primary);
    font-size: var(--font-size-xl);
    width: 24px;
    flex-shrink: 0;
}

.spec-item div,
.policy-item div {
    display: flex;
    flex-direction: column;
}

.spec-item strong,
.policy-item strong {
    color: var(--gray-900);
    margin-bottom: var(--space-1);
}

.spec-item span,
.policy-item span {
    color: var(--gray-600);
    font-size: var(--font-size-sm);
}

.amenity-item {
    display: flex;
    align-items: center;
    gap: var(--space-3);
    padding: var(--space-3);
    background: var(--gray-50);
    border-radius: var(--border-radius);
}

.amenity-item i {
    color: var(--success);
    width: 20px;
    flex-shrink: 0;
}

/* Booking Sidebar */
.booking-card {
    position: sticky;
    top: calc(var(--navbar-height) + var(--space-4));
    background: var(--white);
    border: 1px solid var(--gray-200);
    border-radius: var(--border-radius-lg);
    padding: var(--space-6);
    box-shadow: var(--shadow-lg);
}

.price-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--space-6);
    padding-bottom: var(--space-4);
    border-bottom: 1px solid var(--gray-200);
}

.price .amount {
    font-size: var(--font-size-3xl);
    font-weight: var(--font-weight-bold);
    color: var(--primary);
}

.price .period {
    color: var(--gray-600);
    font-size: var(--font-size-base);
}

.rating-badge {
    display: flex;
    align-items: center;
    gap: var(--space-1);
    background: var(--warning);
    color: var(--white);
    padding: var(--space-2) var(--space-3);
    border-radius: var(--border-radius);
    font-weight: var(--font-weight-medium);
}

.booking-form .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--space-3);
    margin-bottom: var(--space-4);
}

.booking-form .form-group {
    margin-bottom: var(--space-4);
}

.booking-form label {
    font-weight: var(--font-weight-medium);
    color: var(--gray-700);
    margin-bottom: var(--space-2);
}

.btn-block {
    width: 100%;
    margin-bottom: var(--space-4);
    font-size: var(--font-size-base);
    padding: var(--space-4);
}

.booking-note {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    background: var(--success);
    color: var(--white);
    padding: var(--space-3);
    border-radius: var(--border-radius);
    font-size: var(--font-size-sm);
    margin-bottom: var(--space-4);
}

.contact-info {
    text-align: center;
    padding-top: var(--space-4);
    border-top: 1px solid var(--gray-200);
}

.contact-info p {
    margin-bottom: var(--space-2);
    color: var(--gray-600);
    font-size: var(--font-size-sm);
}

.contact-link {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: var(--space-2);
    color: var(--primary);
    text-decoration: none;
    font-weight: var(--font-weight-medium);
}

.contact-link:hover {
    text-decoration: underline;
}

/* Similar Rooms */
.similar-rooms {
    background: var(--gray-50);
    padding: var(--space-12) 0;
}

.similar-rooms h2 {
    text-align: center;
    margin-bottom: var(--space-8);
    color: var(--gray-900);
}

.similar-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: var(--space-6);
}

.similar-card {
    background: var(--white);
    border-radius: var(--border-radius-lg);
    overflow: hidden;
    box-shadow: var(--shadow);
    transition: var(--transition);
}

.similar-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

.similar-image {
    height: 200px;
    overflow: hidden;
}

.similar-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.similar-content {
    padding: var(--space-4);
}

.similar-content h4 {
    margin-bottom: var(--space-1);
    color: var(--gray-900);
}

.similar-type {
    color: var(--gray-600);
    margin-bottom: var(--space-3);
    font-size: var(--font-size-sm);
}

.similar-price {
    margin-bottom: var(--space-4);
}

.similar-price span {
    font-size: var(--font-size-xl);
    font-weight: var(--font-weight-bold);
    color: var(--primary);
}

.similar-price small {
    color: var(--gray-600);
    font-size: var(--font-size-sm);
    margin-left: var(--space-1);
}

/* Responsive Design */
@media (max-width: 1024px) {
    .details-grid {
        grid-template-columns: 1fr;
        gap: var(--space-8);
    }
    
    .booking-card {
        position: static;
    }
}

@media (max-width: 768px) {
    .gallery-grid {
        grid-template-columns: 1fr;
        max-height: auto;
    }
    
    .thumbnail-grid {
        grid-template-columns: repeat(4, 1fr);
    }
    
    .room-header h1 {
        font-size: var(--font-size-4xl);
    }
    
    .specs-grid,
    .amenities-grid,
    .policies-grid {
        grid-template-columns: 1fr;
    }
    
    .booking-form .form-row {
        grid-template-columns: 1fr;
    }
    
    .similar-grid {
        grid-template-columns: 1fr;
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
    
    // Gallery functionality
    const thumbnails = document.querySelectorAll('.thumbnail-grid img');
    const mainImage = document.querySelector('.main-image img');
    
    thumbnails.forEach(thumbnail => {
        thumbnail.addEventListener('click', function() {
            mainImage.src = this.src;
        });
    });
    
    function formatDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }
});
</script>

<?php include '../includes/footer.php'; ?>
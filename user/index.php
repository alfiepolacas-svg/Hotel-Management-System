<?php
/**
 * Hotel Management System - User Homepage
 * 
 * Main landing page for guests and visitors
 */

// Define access constant
define('USER_ACCESS', true);

// Load configuration
require_once 'config/constants.php';
require_once 'config/database.php';

// Page configuration
$page_title = 'Welcome to ' . SITE_NAME;
$page_description = SITE_TAGLINE;
$active_page = 'home';

// Fetch featured rooms (limit 6)
$featured_rooms_query = "
    SELECT r.*, rt.type_name, rt.description as type_description,
           COUNT(ra.amenity_id) as amenity_count
    FROM rooms r
    LEFT JOIN room_types rt ON r.room_type_id = rt.id
    LEFT JOIN room_amenities ra ON r.id = ra.room_id
    WHERE r.status = 'Available'
    GROUP BY r.id
    ORDER BY r.price_per_night DESC
    LIMIT 6
";
$featured_rooms = [];
if ($result = $conn->query($featured_rooms_query)) {
    while ($row = $result->fetch_assoc()) {
        $featured_rooms[] = $row;
    }
}

// Get room types for search filter
$room_types = [];
$types_query = "SELECT * FROM room_types ORDER BY type_name";
if ($result = $conn->query($types_query)) {
    while ($row = $result->fetch_assoc()) {
        $room_types[] = $row;
    }
}

// Include header
include 'includes/header.php';
?>

<!-- Hero Section with Booking Search -->
<section class="hero-section">
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <h1 class="hero-title">Welcome to <?php echo SITE_NAME; ?></h1>
        <p class="hero-subtitle"><?php echo SITE_TAGLINE; ?></p>
        
        <!-- Quick Booking Form -->
        <div class="booking-widget">
            <form action="rooms/search.php" method="GET" class="booking-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="check_in">Check-in</label>
                        <input type="date" id="check_in" name="check_in" 
                               min="<?php echo date('Y-m-d'); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="check_out">Check-out</label>
                        <input type="date" id="check_out" name="check_out" 
                               min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" 
                               required>
                    </div>
                    
                    <div class="form-group">
                        <label for="guests">Guests</label>
                        <select id="guests" name="guests">
                            <option value="1">1 Guest</option>
                            <option value="2" selected>2 Guests</option>
                            <option value="3">3 Guests</option>
                            <option value="4">4 Guests</option>
                            <option value="5+">5+ Guests</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-primary btn-search">
                            <i class="fas fa-search"></i> Check Availability
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- Featured Rooms Section -->
<section class="section featured-rooms">
    <div class="container">
        <h2 class="section-title">Featured Rooms</h2>
        <p class="section-subtitle">Discover our handpicked accommodations</p>
        
        <div class="rooms-grid">
            <?php foreach ($featured_rooms as $room): ?>
                <div class="room-card">
                    <div class="room-image">
                        <img src="<?php echo IMAGES_URL; ?>room-placeholder.jpg" 
                             alt="<?php echo htmlspecialchars($room['type_name']); ?>">
                        <div class="room-badge">
                            <?php echo htmlspecialchars($room['type_name']); ?>
                        </div>
                    </div>
                    <div class="room-details">
                        <h3 class="room-title">Room <?php echo htmlspecialchars($room['room_number']); ?></h3>
                        <p class="room-description">
                            <?php echo htmlspecialchars($room['type_description']); ?>
                        </p>
                        <div class="room-features">
                            <span class="feature">
                                <i class="fas fa-users"></i> 
                                Up to <?php echo $room['max_occupancy'] ?? 2; ?> guests
                            </span>
                            <span class="feature">
                                <i class="fas fa-layer-group"></i> 
                                Floor <?php echo $room['floor']; ?>
                            </span>
                            <?php if ($room['amenity_count'] > 0): ?>
                                <span class="feature">
                                    <i class="fas fa-star"></i> 
                                    <?php echo $room['amenity_count']; ?> amenities
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="room-footer">
                            <div class="room-price">
                                <span class="price-label">From</span>
                                <span class="price-amount">
                                    <?php echo CURRENCY; ?><?php echo number_format($room['price_per_night'], 2); ?>
                                </span>
                                <span class="price-period">per night</span>
                            </div>
                            <a href="rooms/details.php?id=<?php echo $room['id']; ?>" 
                               class="btn btn-outline-primary">View Details</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="section-footer">
            <a href="rooms/" class="btn btn-primary">
                <i class="fas fa-th"></i> View All Rooms
            </a>
        </div>
    </div>
</section>

<!-- Hotel Features Section -->
<section class="section hotel-features">
    <div class="container">
        <h2 class="section-title">Why Choose <?php echo SITE_NAME; ?>?</h2>
        <p class="section-subtitle">Experience luxury and comfort like never before</p>
        
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-wifi"></i>
                </div>
                <h3>Free High-Speed WiFi</h3>
                <p>Stay connected with complimentary high-speed internet throughout the hotel</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-swimming-pool"></i>
                </div>
                <h3>Swimming Pool & Spa</h3>
                <p>Relax and rejuvenate in our temperature-controlled pool and spa facilities</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-utensils"></i>
                </div>
                <h3>Fine Dining Restaurant</h3>
                <p>Savor exquisite cuisine prepared by our award-winning chefs</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-dumbbell"></i>
                </div>
                <h3>Fitness Center</h3>
                <p>State-of-the-art gym equipment available 24/7 for all guests</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-concierge-bell"></i>
                </div>
                <h3>24/7 Concierge</h3>
                <p>Our dedicated staff is always ready to assist with your needs</p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="fas fa-parking"></i>
                </div>
                <h3>Free Parking</h3>
                <p>Complimentary secure parking available for all our guests</p>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="section testimonials">
    <div class="container">
        <h2 class="section-title">What Our Guests Say</h2>
        <p class="section-subtitle">Real experiences from real guests</p>
        
        <div class="testimonials-grid">
            <div class="testimonial-card">
                <div class="testimonial-rating">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                </div>
                <p class="testimonial-text">
                    "Exceptional service and beautiful rooms! The staff went above and beyond to make our anniversary special."
                </p>
                <div class="testimonial-author">
                    <strong>John & Sarah M.</strong>
                    <span>Anniversary Celebration</span>
                </div>
            </div>
            
            <div class="testimonial-card">
                <div class="testimonial-rating">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                </div>
                <p class="testimonial-text">
                    "Perfect location and amazing amenities. The spa treatment was absolutely divine!"
                </p>
                <div class="testimonial-author">
                    <strong>Emily R.</strong>
                    <span>Weekend Getaway</span>
                </div>
            </div>
            
            <div class="testimonial-card">
                <div class="testimonial-rating">
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                    <i class="fas fa-star"></i>
                </div>
                <p class="testimonial-text">
                    "The business facilities are top-notch. Made my conference stay productive and comfortable."
                </p>
                <div class="testimonial-author">
                    <strong>David L.</strong>
                    <span>Business Travel</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="section cta">
    <div class="container">
        <div class="cta-content">
            <h2>Ready to Experience Luxury?</h2>
            <p>Book your stay today and enjoy our exclusive online rates</p>
            <a href="rooms/" class="btn btn-primary btn-lg">
                <i class="fas fa-calendar-check"></i> Book Now
            </a>
        </div>
    </div>
</section>

<!-- Inline styles for homepage -->
<style>
/* Hero Section */
.hero-section {
    position: relative;
    height: 600px;
    background: url('<?php echo IMAGES_URL; ?>hotel-hero.jpg') center/cover;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
}

.hero-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0, 0, 0, 0.5);
}

.hero-content {
    position: relative;
    z-index: 1;
    text-align: center;
    max-width: 800px;
    padding: 0 20px;
}

.hero-title {
    font-size: 3.5rem;
    margin-bottom: 1rem;
    font-weight: 700;
}

.hero-subtitle {
    font-size: 1.5rem;
    margin-bottom: 3rem;
    opacity: 0.9;
}

/* Booking Widget */
.booking-widget {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
}

.booking-form .form-row {
    display: flex;
    gap: 1rem;
    align-items: flex-end;
    flex-wrap: wrap;
    justify-content: center;
}

.booking-form .form-group {
    flex: 1;
    min-width: 150px;
}

.booking-form label {
    display: block;
    color: #333;
    margin-bottom: 0.5rem;
    font-weight: 500;
}

.booking-form input,
.booking-form select {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 1rem;
}

.btn-search {
    width: 100%;
    padding: 0.75rem 2rem;
    font-size: 1.1rem;
}

/* Sections */
.section {
    padding: 5rem 0;
}

.section-title {
    text-align: center;
    font-size: 2.5rem;
    margin-bottom: 0.5rem;
    color: #333;
}

.section-subtitle {
    text-align: center;
    font-size: 1.2rem;
    color: #666;
    margin-bottom: 3rem;
}

/* Rooms Grid */
.rooms-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 2rem;
    margin-bottom: 3rem;
}

.room-card {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s;
}

.room-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
}

.room-image {
    position: relative;
    height: 250px;
    overflow: hidden;
}

.room-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.room-badge {
    position: absolute;
    top: 1rem;
    right: 1rem;
    background: var(--primary);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 5px;
    font-size: 0.9rem;
}

.room-details {
    padding: 1.5rem;
}

.room-title {
    font-size: 1.5rem;
    margin-bottom: 0.5rem;
    color: #333;
}

.room-description {
    color: #666;
    margin-bottom: 1rem;
    line-height: 1.6;
}

.room-features {
    display: flex;
    gap: 1rem;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
}

.feature {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: #777;
    font-size: 0.9rem;
}

.room-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 1.5rem;
    border-top: 1px solid #eee;
}

.room-price {
    display: flex;
    flex-direction: column;
}

.price-label {
    font-size: 0.8rem;
    color: #999;
}

.price-amount {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--primary);
}

.price-period {
    font-size: 0.9rem;
    color: #666;
}

/* Features Grid */
.features-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
}

.feature-card {
    text-align: center;
    padding: 2rem;
}

.feature-icon {
    font-size: 3rem;
    color: var(--primary);
    margin-bottom: 1rem;
}

.feature-card h3 {
    font-size: 1.3rem;
    margin-bottom: 1rem;
    color: #333;
}

/* Testimonials */
.testimonials {
    background: #f8f9fa;
}

.testimonials-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 2rem;
}

.testimonial-card {
    background: white;
    padding: 2rem;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
}

.testimonial-rating {
    color: #ffc107;
    margin-bottom: 1rem;
}

.testimonial-text {
    font-style: italic;
    color: #666;
    margin-bottom: 1.5rem;
    line-height: 1.6;
}

.testimonial-author strong {
    display: block;
    color: #333;
    margin-bottom: 0.25rem;
}

.testimonial-author span {
    color: #999;
    font-size: 0.9rem;
}

/* CTA Section */
.cta {
    background: var(--primary);
    color: white;
    text-align: center;
}

.cta-content h2 {
    font-size: 2.5rem;
    margin-bottom: 1rem;
}

.cta-content p {
    font-size: 1.3rem;
    margin-bottom: 2rem;
    opacity: 0.9;
}

.btn-lg {
    padding: 1rem 2.5rem;
    font-size: 1.2rem;
}

/* Utility */
.section-footer {
    text-align: center;
    margin-top: 2rem;
}

/* Responsive */
@media (max-width: 768px) {
    .hero-title {
        font-size: 2.5rem;
    }
    
    .hero-subtitle {
        font-size: 1.2rem;
    }
    
    .booking-form .form-row {
        flex-direction: column;
    }
    
    .booking-form .form-group {
        width: 100%;
    }
    
    .rooms-grid,
    .features-grid,
    .testimonials-grid {
        grid-template-columns: 1fr;
    }
    
    .room-footer {
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }
}
</style>

<?php include 'includes/footer.php'; ?>
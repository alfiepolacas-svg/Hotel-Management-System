<?php
/**
 * Rooms Catalog Page
 * 
 * Browse all available hotel rooms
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

// Page configuration
$page_title = 'Our Rooms & Suites';
$page_description = 'Discover our luxurious accommodations designed for your comfort';
$active_page = 'rooms';

// Initialize variables
$rooms = [];
$room_types = [];
$amenities = [];
$total_rooms = 0;
$current_page = 1;
$rooms_per_page = ROOMS_PER_PAGE;

// Get filters
$filter_type = $_GET['type'] ?? '';
$filter_min_price = $_GET['min_price'] ?? '';
$filter_max_price = $_GET['max_price'] ?? '';
$filter_amenities = $_GET['amenities'] ?? [];
$filter_guests = $_GET['guests'] ?? '';
$sort_by = $_GET['sort'] ?? 'price_asc';
$current_page = max(1, intval($_GET['page'] ?? 1));

// Build WHERE conditions
$where_conditions = ["r.status = 'Available'"];
$params = [];
$param_types = "";

if ($filter_type) {
    $where_conditions[] = "rt.id = ?";
    $params[] = $filter_type;
    $param_types .= "i";
}

if ($filter_min_price) {
    $where_conditions[] = "r.price_per_night >= ?";
    $params[] = floatval($filter_min_price);
    $param_types .= "d";
}

if ($filter_max_price) {
    $where_conditions[] = "r.price_per_night <= ?";
    $params[] = floatval($filter_max_price);
    $param_types .= "d";
}

if ($filter_guests) {
    $where_conditions[] = "rt.max_occupancy >= ?";
    $params[] = intval($filter_guests);
    $param_types .= "i";
}

$where_clause = implode(" AND ", $where_conditions);

// Build ORDER BY
$order_by = "r.price_per_night ASC";
switch ($sort_by) {
    case 'price_desc':
        $order_by = "r.price_per_night DESC";
        break;
    case 'name_asc':
        $order_by = "rt.type_name ASC, r.room_number ASC";
        break;
    case 'name_desc':
        $order_by = "rt.type_name DESC, r.room_number DESC";
        break;
    default:
        $order_by = "r.price_per_night ASC";
}

try {
    // Get total count for pagination
    $count_query = "
        SELECT COUNT(DISTINCT r.id) as total
        FROM rooms r
        LEFT JOIN room_types rt ON r.room_type_id = rt.id
        WHERE $where_clause
    ";
    
    if ($params) {
        $count_stmt = $conn->prepare($count_query);
        $count_stmt->bind_param($param_types, ...$params);
        $count_stmt->execute();
        $total_rooms = $count_stmt->get_result()->fetch_assoc()['total'];
    } else {
        $total_rooms = $conn->query($count_query)->fetch_assoc()['total'];
    }
    
    // Calculate pagination
    $total_pages = ceil($total_rooms / $rooms_per_page);
    $offset = ($current_page - 1) * $rooms_per_page;
    
    // Get rooms with pagination
    $rooms_query = "
        SELECT r.*, rt.type_name, rt.description as type_description, rt.max_occupancy,
               COUNT(DISTINCT ra.amenity_id) as amenity_count,
               GROUP_CONCAT(DISTINCT a.name ORDER BY a.name) as amenity_names
        FROM rooms r
        LEFT JOIN room_types rt ON r.room_type_id = rt.id
        LEFT JOIN room_amenities ra ON r.id = ra.room_id
        LEFT JOIN amenities a ON ra.amenity_id = a.id
        WHERE $where_clause
        GROUP BY r.id
        ORDER BY $order_by
        LIMIT $rooms_per_page OFFSET $offset
    ";
    
    if ($params) {
        $rooms_stmt = $conn->prepare($rooms_query);
        $rooms_stmt->bind_param($param_types, ...$params);
        $rooms_stmt->execute();
        $rooms_result = $rooms_stmt->get_result();
    } else {
        $rooms_result = $conn->query($rooms_query);
    }
    
    while ($row = $rooms_result->fetch_assoc()) {
        $rooms[] = $row;
    }
    
    // Get room types for filter
    $types_result = $conn->query("SELECT * FROM room_types ORDER BY type_name");
    while ($row = $types_result->fetch_assoc()) {
        $room_types[] = $row;
    }
    
    // Get amenities for filter
    $amenities_result = $conn->query("SELECT * FROM amenities WHERE is_active = 1 ORDER BY name");
    while ($row = $amenities_result->fetch_assoc()) {
        $amenities[] = $row;
    }
    
} catch (Exception $e) {
    error_log("Rooms page error: " . $e->getMessage());
    $rooms = [];
}

// Include header
include '../includes/header.php';
?>

<!-- Page Hero -->
<section class="page-hero">
    <div class="container">
        <div class="hero-content">
            <h1>Our Rooms & Suites</h1>
            <p>Discover luxurious accommodations designed for your ultimate comfort and relaxation</p>
        </div>
    </div>
</section>

<!-- Filters Section -->
<section class="filters-section">
    <div class="container">
        <form method="GET" class="filters-form" id="filtersForm">
            <div class="filters-grid">
                <!-- Room Type Filter -->
                <div class="filter-group">
                    <label for="type">Room Type</label>
                    <select id="type" name="type" class="form-control">
                        <option value="">All Room Types</option>
                        <?php foreach ($room_types as $type): ?>
                            <option value="<?php echo $type['id']; ?>" 
                                    <?php echo $filter_type == $type['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['type_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Price Range -->
                <div class="filter-group">
                    <label for="min_price">Min Price (<?php echo CURRENCY; ?>)</label>
                    <input type="number" id="min_price" name="min_price" class="form-control" 
                           value="<?php echo $filter_min_price; ?>" placeholder="0" min="0" step="100">
                </div>
                
                <div class="filter-group">
                    <label for="max_price">Max Price (<?php echo CURRENCY; ?>)</label>
                    <input type="number" id="max_price" name="max_price" class="form-control" 
                           value="<?php echo $filter_max_price; ?>" placeholder="10000" min="0" step="100">
                </div>
                
                <!-- Guests -->
                <div class="filter-group">
                    <label for="guests">Max Guests</label>
                    <select id="guests" name="guests" class="form-control">
                        <option value="">Any Number</option>
                        <option value="1" <?php echo $filter_guests == '1' ? 'selected' : ''; ?>>1 Guest</option>
                        <option value="2" <?php echo $filter_guests == '2' ? 'selected' : ''; ?>>2 Guests</option>
                        <option value="3" <?php echo $filter_guests == '3' ? 'selected' : ''; ?>>3 Guests</option>
                        <option value="4" <?php echo $filter_guests == '4' ? 'selected' : ''; ?>>4+ Guests</option>
                    </select>
                </div>
                
                <!-- Sort -->
                <div class="filter-group">
                    <label for="sort">Sort By</label>
                    <select id="sort" name="sort" class="form-control">
                        <option value="price_asc" <?php echo $sort_by == 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_desc" <?php echo $sort_by == 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="name_asc" <?php echo $sort_by == 'name_asc' ? 'selected' : ''; ?>>Name: A to Z</option>
                        <option value="name_desc" <?php echo $sort_by == 'name_desc' ? 'selected' : ''; ?>>Name: Z to A</option>
                    </select>
                </div>
                
                <!-- Filter Actions -->
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Filter
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </div>
        </form>
    </div>
</section>

<!-- Results Section -->
<section class="results-section">
    <div class="container">
        <!-- Results Header -->
        <div class="results-header">
            <div class="results-info">
                <h3>Available Rooms</h3>
                <p>Showing <?php echo count($rooms); ?> of <?php echo $total_rooms; ?> rooms</p>
            </div>
            
            <div class="view-toggles">
                <button class="view-toggle active" data-view="grid">
                    <i class="fas fa-th-large"></i> Grid
                </button>
                <button class="view-toggle" data-view="list">
                    <i class="fas fa-list"></i> List
                </button>
            </div>
        </div>
        
        <!-- Rooms Grid -->
        <div class="rooms-container" id="roomsContainer">
            <?php if (!empty($rooms)): ?>
                <div class="rooms-grid">
                    <?php foreach ($rooms as $room): ?>
                        <div class="room-card">
                            <div class="room-image">
                                <img src="../assets/images/room-placeholder.jpg" 
                                     alt="<?php echo htmlspecialchars($room['type_name']); ?>">
                                <div class="room-badge">
                                    <?php echo htmlspecialchars($room['type_name']); ?>
                                </div>
                                <div class="room-gallery-btn">
                                    <i class="fas fa-images"></i>
                                </div>
                            </div>
                            
                            <div class="room-content">
                                <div class="room-header">
                                    <h3 class="room-title">Room <?php echo htmlspecialchars($room['room_number']); ?></h3>
                                    <div class="room-rating">
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                        <i class="fas fa-star"></i>
                                    </div>
                                </div>
                                
                                <p class="room-description">
                                    <?php echo htmlspecialchars($room['type_description']); ?>
                                </p>
                                
                                <div class="room-features">
                                    <div class="feature">
                                        <i class="fas fa-users"></i>
                                        <span>Up to <?php echo $room['max_occupancy']; ?> guests</span>
                                    </div>
                                    <div class="feature">
                                        <i class="fas fa-layer-group"></i>
                                        <span>Floor <?php echo $room['floor']; ?></span>
                                    </div>
                                    <?php if ($room['amenity_count'] > 0): ?>
                                        <div class="feature">
                                            <i class="fas fa-star"></i>
                                            <span><?php echo $room['amenity_count']; ?> amenities</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($room['amenity_names']): ?>
                                    <div class="room-amenities">
                                        <?php 
                                        $amenity_list = explode(',', $room['amenity_names']);
                                        $displayed_amenities = array_slice($amenity_list, 0, 3);
                                        foreach ($displayed_amenities as $amenity): 
                                        ?>
                                            <span class="amenity-tag"><?php echo htmlspecialchars($amenity); ?></span>
                                        <?php endforeach; ?>
                                        <?php if (count($amenity_list) > 3): ?>
                                            <span class="amenity-more">+<?php echo count($amenity_list) - 3; ?> more</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="room-footer">
                                    <div class="room-price">
                                        <span class="price-amount">
                                            <?php echo CURRENCY; ?><?php echo number_format($room['price_per_night'], 2); ?>
                                        </span>
                                        <span class="price-period">per night</span>
                                    </div>
                                    <div class="room-actions">
                                        <a href="details.php?id=<?php echo $room['id']; ?>" 
                                           class="btn btn-outline-primary btn-sm">View Details</a>
                                        <a href="../booking/select-room.php?room=<?php echo $room['id']; ?>" 
                                           class="btn btn-primary btn-sm">Book Now</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination-wrapper">
                        <nav class="pagination">
                            <?php
                            $query_params = $_GET;
                            unset($query_params['page']);
                            $base_url = 'index.php?' . http_build_query($query_params);
                            ?>
                            
                            <?php if ($current_page > 1): ?>
                                <a href="<?php echo $base_url; ?>&page=<?php echo $current_page - 1; ?>" 
                                   class="pagination-link pagination-prev">
                                    <i class="fas fa-chevron-left"></i> Previous
                                </a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $current_page - 2); $i <= min($total_pages, $current_page + 2); $i++): ?>
                                <a href="<?php echo $base_url; ?>&page=<?php echo $i; ?>" 
                                   class="pagination-link <?php echo $i == $current_page ? 'active' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                            
                            <?php if ($current_page < $total_pages): ?>
                                <a href="<?php echo $base_url; ?>&page=<?php echo $current_page + 1; ?>" 
                                   class="pagination-link pagination-next">
                                    Next <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </nav>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="no-results">
                    <div class="no-results-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h3>No rooms found</h3>
                    <p>Try adjusting your filters or <a href="index.php">view all rooms</a></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<style>
/* Page Hero */
.page-hero {
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    color: var(--white);
    padding: var(--space-16) 0 var(--space-12);
    text-align: center;
}

.hero-content h1 {
    font-size: var(--font-size-5xl);
    margin-bottom: var(--space-4);
    color: var(--white);
}

.hero-content p {
    font-size: var(--font-size-xl);
    opacity: 0.9;
    max-width: 600px;
    margin: 0 auto;
}

/* Filters Section */
.filters-section {
    background: var(--white);
    border-bottom: 1px solid var(--gray-200);
    padding: var(--space-8) 0;
}

.filters-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: var(--space-4);
    align-items: end;
}

.filter-group label {
    font-weight: var(--font-weight-medium);
    color: var(--gray-700);
    margin-bottom: var(--space-2);
    font-size: var(--font-size-sm);
}

.filter-actions {
    display: flex;
    gap: var(--space-3);
}

/* Results Section */
.results-section {
    padding: var(--space-8) 0;
}

.results-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: var(--space-8);
}

.results-info h3 {
    color: var(--gray-900);
    margin-bottom: var(--space-1);
}

.results-info p {
    color: var(--gray-600);
    margin: 0;
}

.view-toggles {
    display: flex;
    gap: var(--space-2);
}

.view-toggle {
    padding: var(--space-3) var(--space-4);
    background: var(--gray-100);
    border: none;
    border-radius: var(--border-radius);
    cursor: pointer;
    color: var(--gray-600);
    transition: var(--transition);
    font-size: var(--font-size-sm);
}

.view-toggle.active,
.view-toggle:hover {
    background: var(--primary);
    color: var(--white);
}

/* Rooms Grid */
.rooms-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: var(--space-8);
}

.room-card {
    background: var(--white);
    border-radius: var(--border-radius-lg);
    overflow: hidden;
    box-shadow: var(--shadow);
    transition: var(--transition);
}

.room-card:hover {
    transform: translateY(-5px);
    box-shadow: var(--shadow-lg);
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
    transition: var(--transition-transform);
}

.room-card:hover .room-image img {
    transform: scale(1.05);
}

.room-badge {
    position: absolute;
    top: var(--space-4);
    left: var(--space-4);
    background: var(--primary);
    color: var(--white);
    padding: var(--space-2) var(--space-3);
    border-radius: var(--border-radius);
    font-size: var(--font-size-sm);
    font-weight: var(--font-weight-medium);
}

.room-gallery-btn {
    position: absolute;
    top: var(--space-4);
    right: var(--space-4);
    width: 40px;
    height: 40px;
    background: rgba(0, 0, 0, 0.7);
    color: var(--white);
    border-radius: var(--border-radius);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: var(--transition);
}

.room-gallery-btn:hover {
    background: var(--primary);
}

.room-content {
    padding: var(--space-6);
}

.room-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: var(--space-3);
}

.room-title {
    font-size: var(--font-size-xl);
    color: var(--gray-900);
    margin: 0;
}

.room-rating {
    color: var(--warning);
    font-size: var(--font-size-sm);
}

.room-description {
    color: var(--gray-600);
    margin-bottom: var(--space-4);
    line-height: var(--line-height-relaxed);
}

.room-features {
    display: flex;
    flex-wrap: wrap;
    gap: var(--space-4);
    margin-bottom: var(--space-4);
}

.feature {
    display: flex;
    align-items: center;
    gap: var(--space-2);
    color: var(--gray-600);
    font-size: var(--font-size-sm);
}

.feature i {
    color: var(--primary);
}

.room-amenities {
    display: flex;
    flex-wrap: wrap;
    gap: var(--space-2);
    margin-bottom: var(--space-6);
}

.amenity-tag {
    background: var(--gray-100);
    color: var(--gray-700);
    padding: var(--space-1) var(--space-3);
    border-radius: var(--border-radius-full);
    font-size: var(--font-size-xs);
}

.amenity-more {
    background: var(--primary);
    color: var(--white);
    padding: var(--space-1) var(--space-3);
    border-radius: var(--border-radius-full);
    font-size: var(--font-size-xs);
}

.room-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: var(--space-4);
    border-top: 1px solid var(--gray-200);
}

.room-price {
    display: flex;
    flex-direction: column;
}

.price-amount {
    font-size: var(--font-size-2xl);
    font-weight: var(--font-weight-bold);
    color: var(--primary);
}

.price-period {
    font-size: var(--font-size-sm);
    color: var(--gray-600);
}

.room-actions {
    display: flex;
    gap: var(--space-2);
}

/* No Results */
.no-results {
    text-align: center;
    padding: var(--space-16);
    color: var(--gray-600);
}

.no-results-icon {
    font-size: var(--font-size-5xl);
    color: var(--gray-400);
    margin-bottom: var(--space-6);
}

.no-results h3 {
    color: var(--gray-700);
    margin-bottom: var(--space-3);
}

/* Pagination */
.pagination-wrapper {
    display: flex;
    justify-content: center;
    margin-top: var(--space-12);
}

.pagination {
    display: flex;
    gap: var(--space-2);
}

.pagination-link {
    padding: var(--space-3) var(--space-4);
    border: 1px solid var(--gray-300);
    border-radius: var(--border-radius);
    color: var(--gray-700);
    text-decoration: none;
    transition: var(--transition);
}

.pagination-link:hover,
.pagination-link.active {
    background: var(--primary);
    color: var(--white);
    border-color: var(--primary);
}

/* Responsive Design */
@media (max-width: 768px) {
    .hero-content h1 {
        font-size: var(--font-size-4xl);
    }
    
    .filters-grid {
        grid-template-columns: 1fr;
    }
    
    .filter-actions {
        grid-column: 1 / -1;
        justify-content: stretch;
    }
    
    .filter-actions .btn {
        flex: 1;
    }
    
    .results-header {
        flex-direction: column;
        gap: var(--space-4);
    }
    
    .rooms-grid {
        grid-template-columns: 1fr;
    }
    
    .room-footer {
        flex-direction: column;
        gap: var(--space-3);
        align-items: stretch;
    }
    
    .room-actions {
        justify-content: stretch;
    }
    
    .room-actions .btn {
        flex: 1;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // View toggle functionality
    const viewToggles = document.querySelectorAll('.view-toggle');
    const roomsContainer = document.getElementById('roomsContainer');
    
    viewToggles.forEach(toggle => {
        toggle.addEventListener('click', function() {
            viewToggles.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            
            const view = this.getAttribute('data-view');
            if (view === 'list') {
                roomsContainer.classList.add('list-view');
            } else {
                roomsContainer.classList.remove('list-view');
            }
        });
    });
    
    // Auto-submit form on filter change
    const filterForm = document.getElementById('filtersForm');
    const filterInputs = filterForm.querySelectorAll('select, input');
    
    filterInputs.forEach(input => {
        input.addEventListener('change', function() {
            // Small delay to allow user to finish typing for text inputs
            if (input.type === 'number') {
                setTimeout(() => filterForm.submit(), 500);
            } else {
                filterForm.submit();
            }
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
<?php
/**
 * VIP Guests Management
 * 
 * Manage VIP guests with special privileges, preferences, and personalized service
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
$page_title = 'VIP Guests';
$page_subtitle = 'Manage VIP guests with exclusive privileges and personalized service';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$vip_guests = [];
$total_vip_guests = 0;
$search = '';
$filter_tier = '';

// Handle search and filters
if (isset($_GET['search'])) {
    $search = sanitize($_GET['search']);
}

if (isset($_GET['filter_tier'])) {
    $filter_tier = sanitize($_GET['filter_tier']);
}

// Handle VIP status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($csrf_token)) {
        $errors[] = "Invalid security token. Please try again.";
    } else {
        try {
            $action = $_POST['action'] ?? '';
            
            if ($action === 'toggle_vip') {
                $guest_id = intval($_POST['guest_id']);
                $is_vip = intval($_POST['is_vip']);
                
                $update_stmt = $conn->prepare("UPDATE guests SET is_vip = ? WHERE id = ?");
                $update_stmt->bind_param("ii", $is_vip, $guest_id);
                
                if ($update_stmt->execute()) {
                    $status_text = $is_vip ? "granted VIP status" : "removed from VIP status";
                    $success = "Guest has been successfully {$status_text}.";
                } else {
                    throw new Exception("Failed to update VIP status.");
                }
                $update_stmt->close();
                
            } elseif ($action === 'update_preferences') {
                $guest_id = intval($_POST['guest_id']);
                $preferences = sanitize($_POST['preferences']);
                
                $update_stmt = $conn->prepare("UPDATE guests SET preferences = ? WHERE id = ?");
                $update_stmt->bind_param("si", $preferences, $guest_id);
                
                if ($update_stmt->execute()) {
                    $success = "VIP preferences updated successfully.";
                } else {
                    throw new Exception("Failed to update preferences.");
                }
                $update_stmt->close();
                
            } elseif ($action === 'update_tier') {
                $guest_id = intval($_POST['guest_id']);
                $tier = sanitize($_POST['tier']);
                
                // Update tier in preferences (stored as JSON)
                $get_preferences = $conn->prepare("SELECT preferences FROM guests WHERE id = ?");
                $get_preferences->bind_param("i", $guest_id);
                $get_preferences->execute();
                $result = $get_preferences->get_result();
                $current_preferences = $result->fetch_assoc()['preferences'];
                $get_preferences->close();
                
                $preferences_array = json_decode($current_preferences, true) ?: [];
                $preferences_array['vip_tier'] = $tier;
                $new_preferences = json_encode($preferences_array);
                
                $update_stmt = $conn->prepare("UPDATE guests SET preferences = ? WHERE id = ?");
                $update_stmt->bind_param("si", $new_preferences, $guest_id);
                
                if ($update_stmt->execute()) {
                    $success = "VIP tier updated successfully.";
                } else {
                    throw new Exception("Failed to update VIP tier.");
                }
                $update_stmt->close();
            }
            
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}

// Build search query
$where_conditions = ["g.is_vip = 1"];
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_conditions[] = "(g.first_name LIKE ? OR g.last_name LIKE ? OR g.email LIKE ? OR g.phone LIKE ?)";
    $search_term = "%{$search}%";
    $params = array_merge($params, [$search_term, $search_term, $search_term, $search_term]);
    $param_types .= 'ssss';
}

if (!empty($filter_tier)) {
    $where_conditions[] = "JSON_EXTRACT(g.preferences, '$.vip_tier') = ?";
    $params[] = $filter_tier;
    $param_types .= 's';
}

// Get pagination parameters
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = RECORDS_PER_PAGE ?? 20;
$offset = ($page - 1) * $limit;

// Build WHERE clause
$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

// Get total count for pagination
$count_query = "
    SELECT COUNT(*) as total 
    FROM guests g
    {$where_clause}
";

if (!empty($params)) {
    $count_stmt = $conn->prepare($count_query);
    if (!empty($param_types)) {
        $count_stmt->bind_param($param_types, ...$params);
    }
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $total_vip_guests = $count_result->fetch_assoc()['total'];
    $count_stmt->close();
} else {
    $count_result = $conn->query($count_query);
    $total_vip_guests = $count_result->fetch_assoc()['total'];
}

// Get VIP guests with reservation stats
$vip_guests_query = "
    SELECT g.*,
           COUNT(r.id) as total_reservations,
           SUM(CASE WHEN r.status IN ('Confirmed', 'Checked-In') THEN 1 ELSE 0 END) as active_reservations,
           SUM(CASE WHEN r.status = 'Checked-Out' THEN 1 ELSE 0 END) as completed_stays,
           SUM(CASE WHEN r.status = 'Checked-Out' THEN r.total_amount ELSE 0 END) as total_spent,
           MAX(r.check_out_date) as last_visit,
           MIN(r.check_in_date) as first_visit,
           JSON_EXTRACT(g.preferences, '$.vip_tier') as vip_tier
    FROM guests g
    LEFT JOIN reservations r ON g.id = r.guest_id
    {$where_clause}
    GROUP BY g.id
    ORDER BY 
        CASE JSON_EXTRACT(g.preferences, '$.vip_tier')
            WHEN 'Platinum' THEN 1
            WHEN 'Gold' THEN 2
            WHEN 'Silver' THEN 3
            ELSE 4
        END,
        g.total_stays DESC,
        g.created_at DESC
    LIMIT {$limit} OFFSET {$offset}
";

if (!empty($params)) {
    $vip_stmt = $conn->prepare($vip_guests_query);
    if (!empty($param_types)) {
        $vip_stmt->bind_param($param_types, ...$params);
    }
    $vip_stmt->execute();
    $vip_result = $vip_stmt->get_result();
    $vip_guests = $vip_result->fetch_all(MYSQLI_ASSOC);
    $vip_stmt->close();
} else {
    $vip_result = $conn->query($vip_guests_query);
    $vip_guests = $vip_result->fetch_all(MYSQLI_ASSOC);
}

// Get VIP statistics
$vip_stats = $conn->query("
    SELECT 
        COUNT(*) as total_vip_guests,
        SUM(CASE WHEN JSON_EXTRACT(preferences, '$.vip_tier') = 'Platinum' THEN 1 ELSE 0 END) as platinum_count,
        SUM(CASE WHEN JSON_EXTRACT(preferences, '$.vip_tier') = 'Gold' THEN 1 ELSE 0 END) as gold_count,
        SUM(CASE WHEN JSON_EXTRACT(preferences, '$.vip_tier') = 'Silver' THEN 1 ELSE 0 END) as silver_count,
        SUM(CASE WHEN JSON_EXTRACT(preferences, '$.vip_tier') IS NULL OR JSON_EXTRACT(preferences, '$.vip_tier') = '' THEN 1 ELSE 0 END) as untiered_count,
        AVG(total_stays) as avg_stays
    FROM guests 
    WHERE is_vip = 1
")->fetch_assoc();

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <a href="../guests/" class="btn btn-outline">
            <i class="fas fa-users"></i> All Guests
        </a>
        <button type="button" class="btn btn-primary" onclick="showVipBenefitsModal()">
            <i class="fas fa-star"></i> VIP Benefits
        </button>
        <button type="button" class="btn btn-success" onclick="showPromoteModal()">
            <i class="fas fa-user-plus"></i> Promote Guest
        </button>
    </div>
';

// Generate CSRF token
$csrf_token = generateCSRFToken();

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

    <!-- VIP Statistics -->
    <div class="stats-grid" style="margin-bottom: var(--space-8);">
        <div class="stat-card vip-stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($vip_stats['total_vip_guests']); ?></div>
                    <div class="stat-label">Total VIP Guests</div>
                </div>
                <div class="stat-icon vip-icon">
                    <i class="fas fa-crown"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card platinum-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($vip_stats['platinum_count']); ?></div>
                    <div class="stat-label">Platinum Members</div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-gem"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card gold-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($vip_stats['gold_count']); ?></div>
                    <div class="stat-label">Gold Members</div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-medal"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card silver-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($vip_stats['silver_count']); ?></div>
                    <div class="stat-label">Silver Members</div>
                </div>
                <div class="stat-icon">
                    <i class="fas fa-award"></i>
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-value"><?php echo number_format($vip_stats['avg_stays'], 1); ?></div>
                    <div class="stat-label">Avg. Stays</div>
                </div>
                <div class="stat-icon info">
                    <i class="fas fa-chart-line"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Search and Filters -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Search & Filter VIP Guests</h3>
        </div>
        <form method="GET" action="">
            <div style="display: grid; grid-template-columns: 2fr 1fr auto; gap: var(--space-4); align-items: end;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="search" class="form-label">Search</label>
                    <input type="text" id="search" name="search" class="form-input" 
                           value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" 
                           placeholder="Search by name, email, or phone...">
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="filter_tier" class="form-label">VIP Tier</label>
                    <select id="filter_tier" name="filter_tier" class="form-select">
                        <option value="">All Tiers</option>
                        <option value="Platinum" <?php echo $filter_tier === 'Platinum' ? 'selected' : ''; ?>>Platinum</option>
                        <option value="Gold" <?php echo $filter_tier === 'Gold' ? 'selected' : ''; ?>>Gold</option>
                        <option value="Silver" <?php echo $filter_tier === 'Silver' ? 'selected' : ''; ?>>Silver</option>
                        <option value="" <?php echo $filter_tier === '' && isset($_GET['filter_tier']) ? 'selected' : ''; ?>>Untiered</option>
                    </select>
                </div>
                
                <div style="display: flex; gap: var(--space-2);">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <?php if (!empty($search) || !empty($filter_tier)): ?>
                        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-outline">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- VIP Guests Table -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                <i class="fas fa-star" style="color: var(--warning); margin-right: var(--space-2);"></i>
                VIP Guests Directory
            </h3>
            <p class="card-subtitle">Manage exclusive guests with personalized service</p>
        </div>
        
        <div class="table-container">
            <?php if (empty($vip_guests)): ?>
                <div style="text-align: center; padding: var(--space-8); color: var(--gray-500);">
                    <i class="fas fa-star" style="font-size: var(--font-size-2xl); margin-bottom: var(--space-4); opacity: 0.5;"></i>
                    <h3>No VIP Guests Found</h3>
                    <p style="margin-bottom: var(--space-4);">No VIP guests match your search criteria.</p>
                    <a href="../guests/" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Promote Guests to VIP
                    </a>
                </div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Guest Information</th>
                            <th>VIP Tier</th>
                            <th>Stay History</th>
                            <th>Total Spent</th>
                            <th>Last Visit</th>
                            <th>Preferences</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vip_guests as $guest): ?>
                            <?php 
                            $tier = json_decode($guest['preferences'], true)['vip_tier'] ?? 'Untiered';
                            $tier_class = strtolower($tier);
                            $tier_icon = [
                                'Platinum' => 'fas fa-gem',
                                'Gold' => 'fas fa-medal', 
                                'Silver' => 'fas fa-award',
                                'Untiered' => 'fas fa-star'
                            ][$tier] ?? 'fas fa-star';
                            ?>
                            <tr class="vip-guest-row">
                                <td>
                                    <div class="guest-info">
                                        <div style="font-weight: var(--font-weight-semibold); color: var(--gray-900);">
                                            <?php echo htmlspecialchars($guest['first_name'] . ' ' . $guest['last_name'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                            <?php echo htmlspecialchars($guest['email'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                            <?php echo htmlspecialchars($guest['phone'], ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="vip-tier-badge <?php echo $tier_class; ?>-tier">
                                        <i class="<?php echo $tier_icon; ?>"></i>
                                        <?php echo $tier; ?>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <div style="font-weight: var(--font-weight-semibold);">
                                            <?php echo number_format($guest['completed_stays']); ?> completed stays
                                        </div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                            <?php echo number_format($guest['total_reservations']); ?> total reservations
                                        </div>
                                        <?php if ($guest['active_reservations'] > 0): ?>
                                            <div style="font-size: var(--font-size-sm); color: var(--primary);">
                                                <?php echo number_format($guest['active_reservations']); ?> active
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: var(--font-weight-semibold); font-size: var(--font-size-lg);">
                                        ₱<?php echo number_format($guest['total_spent'], 2); ?>
                                    </div>
                                    <?php if ($guest['completed_stays'] > 0): ?>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                            Avg: ₱<?php echo number_format($guest['total_spent'] / $guest['completed_stays'], 2); ?>/stay
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($guest['last_visit']): ?>
                                        <div><?php echo formatDate($guest['last_visit'], 'M d, Y'); ?></div>
                                        <div style="font-size: var(--font-size-sm); color: var(--gray-600);">
                                            <?php 
                                            $days_ago = (time() - strtotime($guest['last_visit'])) / (60 * 60 * 24);
                                            echo round($days_ago) . ' days ago';
                                            ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: var(--gray-500);">No visits yet</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline" 
                                            onclick="showPreferencesModal(<?php echo htmlspecialchars(json_encode($guest), ENT_QUOTES, 'UTF-8'); ?>)">
                                        <i class="fas fa-cog"></i> Preferences
                                    </button>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="../guests/view.php?id=<?php echo $guest['id']; ?>" 
                                           class="btn btn-sm btn-outline" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-primary" 
                                                onclick="showTierModal(<?php echo $guest['id']; ?>, '<?php echo $tier; ?>')" 
                                                title="Change Tier">
                                            <i class="fas fa-star"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger" 
                                                onclick="removeVipStatus(<?php echo $guest['id']; ?>, '<?php echo htmlspecialchars($guest['first_name'] . ' ' . $guest['last_name'], ENT_QUOTES, 'UTF-8'); ?>')" 
                                                title="Remove VIP Status">
                                            <i class="fas fa-user-minus"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($total_vip_guests > $limit): ?>
        <div style="margin-top: var(--space-6); text-align: center;">
            <?php
            $total_pages = ceil($total_vip_guests / $limit);
            $query_params = $_GET;
            ?>
            <div style="display: inline-flex; gap: var(--space-1);">
                <?php if ($page > 1): ?>
                    <?php $query_params['page'] = $page - 1; ?>
                    <a href="?<?php echo http_build_query($query_params); ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <?php $query_params['page'] = $i; ?>
                    <a href="?<?php echo http_build_query($query_params); ?>" 
                       class="btn btn-sm <?php echo $i === $page ? 'btn-primary' : 'btn-outline'; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <?php $query_params['page'] = $page + 1; ?>
                    <a href="?<?php echo http_build_query($query_params); ?>" class="btn btn-outline btn-sm">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
            
            <div style="margin-top: var(--space-4); font-size: var(--font-size-sm); color: var(--gray-500);">
                Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $total_vip_guests); ?> of <?php echo $total_vip_guests; ?> VIP guests
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- VIP Tier Modal -->
<div class="modal" id="tierModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Change VIP Tier</h3>
                <button type="button" class="modal-close" onclick="closeTierModal()">&times;</button>
            </div>
            <form method="POST" id="tierForm">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action" value="update_tier">
                    <input type="hidden" name="guest_id" id="tierGuestId">
                    
                    <div class="form-group">
                        <label for="tier" class="form-label">Select VIP Tier</label>
                        <select id="tier" name="tier" class="form-select" required>
                            <option value="">Select tier...</option>
                            <option value="Platinum">💎 Platinum - Ultimate luxury experience</option>
                            <option value="Gold">🥇 Gold - Premium service and benefits</option>
                            <option value="Silver">🥈 Silver - Enhanced service level</option>
                        </select>
                    </div>
                    
                    <div class="tier-benefits" id="tierBenefits">
                        <!-- Benefits will be populated by JavaScript -->
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeTierModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Tier</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Preferences Modal -->
<div class="modal" id="preferencesModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3>VIP Guest Preferences</h3>
                <button type="button" class="modal-close" onclick="closePreferencesModal()">&times;</button>
            </div>
            <form method="POST" id="preferencesForm">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action" value="update_preferences">
                    <input type="hidden" name="guest_id" id="preferencesGuestId">
                    
                    <div class="form-group">
                        <label for="preferences" class="form-label">Preferences (JSON format)</label>
                        <textarea id="preferences" name="preferences" class="form-textarea" rows="10" 
                                  placeholder='{"room_type": "suite", "floor": "high", "dietary": "vegetarian", "special_requests": "quiet room"}'></textarea>
                        <div class="form-help">
                            Store guest preferences in JSON format for personalized service
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closePreferencesModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Preferences</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- VIP Benefits Modal -->
<div class="modal" id="vipBenefitsModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h3>VIP Membership Benefits</h3>
                <button type="button" class="modal-close" onclick="closeVipBenefitsModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="benefits-grid">
                    <div class="benefit-tier platinum-tier">
                        <h4><i class="fas fa-gem"></i> Platinum Tier</h4>
                        <ul>
                            <li>Complimentary room upgrades (subject to availability)</li>
                            <li>24/7 personal concierge service</li>
                            <li>Priority reservations and check-in</li>
                            <li>Complimentary airport transfers</li>
                            <li>Access to exclusive lounge</li>
                            <li>Personalized welcome amenities</li>
                            <li>Late checkout until 6 PM</li>
                            <li>Complimentary laundry service</li>
                        </ul>
                    </div>
                    
                    <div class="benefit-tier gold-tier">
                        <h4><i class="fas fa-medal"></i> Gold Tier</h4>
                        <ul>
                            <li>Room upgrades based on availability</li>
                            <li>Priority customer service</li>
                            <li>Complimentary breakfast</li>
                            <li>Welcome fruit basket</li>
                            <li>Late checkout until 2 PM</li>
                            <li>Preferred room assignment</li>
                            <li>Special event invitations</li>
                        </ul>
                    </div>
                    
                    <div class="benefit-tier silver-tier">
                        <h4><i class="fas fa-award"></i> Silver Tier</h4>
                        <ul>
                            <li>Priority reservations</li>
                            <li>Welcome drinks upon arrival</li>
                            <li>Late checkout until 12 PM</li>
                            <li>Preferred customer service</li>
                            <li>Special occasion recognition</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" onclick="closeVipBenefitsModal()">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Promote Guest Modal -->
<div class="modal" id="promoteModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Promote Guest to VIP</h3>
                <button type="button" class="modal-close" onclick="closePromoteModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p>To promote a guest to VIP status, please go to the regular guests list and use the "Promote to VIP" action.</p>
                <div style="text-align: center; margin-top: var(--space-4);">
                    <a href="../guests/" class="btn btn-primary">
                        <i class="fas fa-users"></i> Go to All Guests
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Hidden forms for actions -->
<form method="POST" id="removeVipForm" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
    <input type="hidden" name="action" value="toggle_vip">
    <input type="hidden" name="guest_id" id="removeVipGuestId">
    <input type="hidden" name="is_vip" value="0">
</form>

<!-- Styles -->
<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: var(--space-6);
}

.vip-stat-card {
    background: linear-gradient(135deg, #ffd700, #ffed4e);
    color: #92400e;
}

.platinum-card {
    background: linear-gradient(135deg, #e5e7eb, #f3f4f6);
    color: #374151;
}

.gold-card {
    background: linear-gradient(135deg, #fbbf24, #f59e0b);
    color: #92400e;
}

.silver-card {
    background: linear-gradient(135deg, #9ca3af, #6b7280);
    color: #374151;
}

.vip-icon {
    background: #92400e;
    color: #ffd700;
}

.guest-info {
    display: flex;
    flex-direction: column;
    gap: var(--space-1);
}

.vip-tier-badge {
    display: inline-flex;
    align-items: center;
    gap: var(--space-2);
    padding: var(--space-2) var(--space-3);
    border-radius: var(--radius-full);
    font-weight: var(--font-weight-semibold);
    font-size: var(--font-size-sm);
}

.platinum-tier {
    background: linear-gradient(135deg, #e5e7eb, #f3f4f6);
    color: #374151;
    border: 1px solid #d1d5db;
}

.gold-tier {
    background: linear-gradient(135deg, #fef3c7, #fde68a);
    color: #92400e;
    border: 1px solid #f59e0b;
}

.silver-tier {
    background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
    color: #475569;
    border: 1px solid #94a3b8;
}

.untiered-tier {
    background: var(--gray-100);
    color: var(--gray-600);
    border: 1px solid var(--gray-300);
}

.action-buttons {
    display: flex;
    gap: var(--space-2);
}

.vip-guest-row:hover {
    background: linear-gradient(135deg, #fffbeb, #fef3c7);
}

.alert {
    padding: var(--space-4);
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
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

.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    z-index: 1000;
    padding: var(--space-4);
}

.modal.show {
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-dialog {
    background: var(--white);
    border-radius: var(--radius-lg);
    max-width: 500px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
}

.modal-lg {
    max-width: 800px;
}

.modal-header {
    padding: var(--space-6);
    border-bottom: 1px solid var(--gray-200);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.modal-header h3 {
    margin: 0;
    font-size: var(--font-size-xl);
    color: var(--gray-900);
}

.modal-close {
    background: none;
    border: none;
    font-size: var(--font-size-2xl);
    color: var(--gray-500);
    cursor: pointer;
    padding: 0;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-close:hover {
    color: var(--gray-700);
}

.modal-body {
    padding: var(--space-6);
}

.modal-footer {
    padding: var(--space-6);
    border-top: 1px solid var(--gray-200);
    display: flex;
    gap: var(--space-3);
    justify-content: flex-end;
}

.benefits-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: var(--space-6);
}

.benefit-tier {
    padding: var(--space-4);
    border-radius: var(--radius-lg);
    border: 2px solid;
}

.benefit-tier h4 {
    margin: 0 0 var(--space-3) 0;
    display: flex;
    align-items: center;
    gap: var(--space-2);
}

.benefit-tier ul {
    margin: 0;
    padding-left: var(--space-5);
    list-style-type: disc;
}

.benefit-tier li {
    margin-bottom: var(--space-2);
    font-size: var(--font-size-sm);
}

.tier-benefits {
    margin-top: var(--space-4);
    padding: var(--space-4);
    background: var(--gray-50);
    border-radius: var(--radius-md);
    display: none;
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .benefits-grid {
        grid-template-columns: 1fr;
    }
    
    .action-buttons {
        flex-direction: column;
    }
}
</style>

<!-- JavaScript -->
<script>
// Tier benefits data
const tierBenefits = {
    'Platinum': [
        'Complimentary room upgrades',
        '24/7 personal concierge service',
        'Priority reservations and check-in',
        'Complimentary airport transfers',
        'Access to exclusive lounge',
        'Personalized welcome amenities',
        'Late checkout until 6 PM',
        'Complimentary laundry service'
    ],
    'Gold': [
        'Room upgrades based on availability',
        'Priority customer service',
        'Complimentary breakfast',
        'Welcome fruit basket',
        'Late checkout until 2 PM',
        'Preferred room assignment',
        'Special event invitations'
    ],
    'Silver': [
        'Priority reservations',
        'Welcome drinks upon arrival',
        'Late checkout until 12 PM',
        'Preferred customer service',
        'Special occasion recognition'
    ]
};

function showTierModal(guestId, currentTier) {
    document.getElementById('tierGuestId').value = guestId;
    document.getElementById('tier').value = currentTier;
    document.getElementById('tierModal').classList.add('show');
    updateTierBenefits(currentTier);
}

function closeTierModal() {
    document.getElementById('tierModal').classList.remove('show');
}

function updateTierBenefits(tier) {
    const benefitsContainer = document.getElementById('tierBenefits');
    
    if (tier && tierBenefits[tier]) {
        let html = '<h4>Benefits for ' + tier + ' Tier:</h4><ul>';
        tierBenefits[tier].forEach(benefit => {
            html += '<li>' + benefit + '</li>';
        });
        html += '</ul>';
        benefitsContainer.innerHTML = html;
        benefitsContainer.style.display = 'block';
    } else {
        benefitsContainer.style.display = 'none';
    }
}

function showPreferencesModal(guest) {
    document.getElementById('preferencesGuestId').value = guest.id;
    document.getElementById('preferences').value = guest.preferences || '{}';
    document.getElementById('preferencesModal').classList.add('show');
}

function closePreferencesModal() {
    document.getElementById('preferencesModal').classList.remove('show');
}

function showVipBenefitsModal() {
    document.getElementById('vipBenefitsModal').classList.add('show');
}

function closeVipBenefitsModal() {
    document.getElementById('vipBenefitsModal').classList.remove('show');
}

function showPromoteModal() {
    document.getElementById('promoteModal').classList.add('show');
}

function closePromoteModal() {
    document.getElementById('promoteModal').classList.remove('show');
}

function removeVipStatus(guestId, guestName) {
    if (confirm(`Are you sure you want to remove VIP status from ${guestName}?`)) {
        document.getElementById('removeVipGuestId').value = guestId;
        document.getElementById('removeVipForm').submit();
    }
}

// Event listeners
document.getElementById('tier').addEventListener('change', function() {
    updateTierBenefits(this.value);
});

// Close modals when clicking outside
document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.remove('show');
        }
    });
});

// Close modals on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal.show').forEach(modal => {
            modal.classList.remove('show');
        });
    }
});
</script>

<?php include '../../includes/footer.php'; ?>
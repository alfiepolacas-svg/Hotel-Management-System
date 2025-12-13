<?php
/**
 * Navigation Configuration
 * 
 * Define the navigation menu structure with parent-child relationships
 */

// Prevent direct access
if (!defined('ADMIN_ACCESS')) {
    header('HTTP/1.0 403 Forbidden');
    exit('Direct access not permitted');
}

/**
 * Navigation menu structure
 * 
 * Each menu item can have:
 * - title: Display name
 * - icon: Font Awesome icon class
 * - url: Link URL (optional for parent menus)
 * - children: Sub-menu items (optional)
 * - badge: Badge text/count (optional)
 * - badge_type: Badge color class (optional)
 */
$navigation_menu = [
    'dashboard' => [
        'title' => 'Dashboard',
        'icon' => 'fas fa-chart-pie',
        'url' => MODULES_URL . 'dashboard/',
        'permission' => 'view_dashboard'
    ],
    
    'hotel_management' => [
        'title' => 'Hotel Management',
        'icon' => 'fas fa-building',
        'permission' => 'view_hotel_management',
        'children' => [
            'rooms' => [
                'title' => 'Rooms',
                'icon' => 'fas fa-bed',
                'url' => MODULES_URL . 'rooms/',
                'permission' => 'view_rooms'
            ],
            'room_types' => [
                'title' => 'Room Types',
                'icon' => 'fas fa-tags',
                'url' => MODULES_URL . 'room-types/',
                'permission' => 'view_room_types'
            ],
            'amenities' => [
                'title' => 'Amenities',
                'icon' => 'fas fa-concierge-bell',
                'url' => MODULES_URL . 'amenities/',
                'permission' => 'view_amenities'
            ]
        ]
    ],
    
    'bookings' => [
        'title' => 'Bookings',
        'icon' => 'fas fa-calendar-alt',
        'permission' => 'view_bookings',
        'children' => [
            'reservations' => [
                'title' => 'Reservations',
                'icon' => 'fas fa-calendar-check',
                'url' => MODULES_URL . 'reservations/',
                'badge' => 'new_reservations_count',
                'badge_type' => 'danger',
                'permission' => 'view_reservations'
            ],
            'check_in_out' => [
                'title' => 'Check In/Out',
                'icon' => 'fas fa-door-open',
                'url' => MODULES_URL . 'check-in-out/',
                'permission' => 'manage_checkin_checkout'
            ],
            'calendar' => [
                'title' => 'Calendar View',
                'icon' => 'fas fa-calendar',
                'url' => MODULES_URL . 'calendar/',
                'permission' => 'view_calendar'
            ]
        ]
    ],
    
    'customers' => [
        'title' => 'Customers',
        'icon' => 'fas fa-user-friends',
        'permission' => 'view_customers',
        'children' => [
            'guests' => [
                'title' => 'Guest List',
                'icon' => 'fas fa-users',
                'url' => MODULES_URL . 'guests/',
                'permission' => 'view_guests'
            ],
            'vip_guests' => [
                'title' => 'VIP Guests',
                'icon' => 'fas fa-star',
                'url' => MODULES_URL . 'vip-guests/',
                'permission' => 'view_vip_guests'
            ],
            'guest_history' => [
                'title' => 'Guest History',
                'icon' => 'fas fa-history',
                'url' => MODULES_URL . 'guest-history/',
                'permission' => 'view_guest_history'
            ]
        ]
    ],
    
    'financial' => [
        'title' => 'Financial',
        'icon' => 'fas fa-dollar-sign',
        'permission' => 'view_financial',
        'children' => [
            'payments' => [
                'title' => 'Payments',
                'icon' => 'fas fa-credit-card',
                'url' => MODULES_URL . 'payments/',
                'permission' => 'view_payments'
            ],
            'invoices' => [
                'title' => 'Invoices',
                'icon' => 'fas fa-file-invoice-dollar',
                'url' => MODULES_URL . 'invoices/',
                'permission' => 'view_invoices'
            ],
            'refunds' => [
                'title' => 'Refunds',
                'icon' => 'fas fa-hand-holding-usd',
                'url' => MODULES_URL . 'refunds/',
                'permission' => 'manage_refunds'
            ]
        ]
    ],
    
    'reports' => [
        'title' => 'Reports',
        'icon' => 'fas fa-chart-line',
        'url' => MODULES_URL . 'reports/',
        'permission' => 'view_reports'
    ],
    
    'settings' => [
        'title' => 'Settings',
        'icon' => 'fas fa-cog',
        'permission' => 'view_settings',
        'children' => [
            'general' => [
                'title' => 'General Settings',
                'icon' => 'fas fa-sliders-h',
                'url' => MODULES_URL . 'settings/general/',
                'permission' => 'manage_general_settings'
            ],
            'users' => [
                'title' => 'User Management',
                'icon' => 'fas fa-user-cog',
                'url' => MODULES_URL . 'settings/users/',
                'permission' => 'manage_users'
            ],
            'backup' => [
                'title' => 'Backup & Restore',
                'icon' => 'fas fa-hdd',
                'url' => MODULES_URL . 'settings/backup/',
                'permission' => 'manage_backup'
            ]
        ]
    ]
];

/**
 * User menu items (shown at bottom of sidebar)
 */
$user_menu = [
    'profile' => [
        'title' => 'My Profile',
        'icon' => 'fas fa-user',
        'url' => MODULES_URL . 'profile/',
        'permission' => 'view_own_profile'
    ],
    'logout' => [
        'title' => 'Logout',
        'icon' => 'fas fa-sign-out-alt',
        'url' => 'javascript:void(0)',
        'permission' => null, // No permission needed for logout
        'class' => 'text-danger logout-trigger', // Add logout-trigger class
        'onclick' => 'showLogoutModal()' // Add onclick handler
    ]
];

/**
 * Get badge count for dynamic badges
 * This is a placeholder function - implement based on your needs
 */
function getNavigationBadgeCount($badge_key) {
    global $conn;
    
    try {
        switch ($badge_key) {
            case 'new_reservations_count':
                // Example: Count today's pending reservations
                $result = @$conn->query("SELECT COUNT(*) as count FROM reservations WHERE status = 'Pending' AND DATE(created_at) = CURDATE()");
                if ($result === false) {
                    // Table doesn't exist or query failed
                    return null;
                }
                $count = $result->fetch_assoc()['count'];
                return $count > 0 ? $count : null;
                
            default:
                return null;
        }
    } catch (Exception $e) {
        // Log error but don't crash
        error_log("Navigation badge error: " . $e->getMessage());
        return null;
    }
}

/**
 * Check if a menu item should be shown based on permissions
 */
function canViewMenuItem($item) {
    // For now, return true for all items
    // In the future, implement role-based permission checking
    return true;
}
?>
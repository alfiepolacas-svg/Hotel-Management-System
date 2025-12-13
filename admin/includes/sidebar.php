<?php
/**
 * Sidebar Navigation with Collapsible Menus
 * 
 * Enhanced sidebar with parent-child navigation structure
 */

// Load navigation configuration
require_once CONFIG_PATH . 'navigation.php';

// Get current page for active menu highlighting
$current_url = $_SERVER['REQUEST_URI'];
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));

/**
 * Check if a menu item or its children are active
 */
function isMenuActive($menu_item, $current_url) {
    // Check if main item URL matches
    if (isset($menu_item['url']) && strpos($current_url, $menu_item['url']) !== false) {
        return true;
    }
    
    // Check if any child URL matches
    if (isset($menu_item['children'])) {
        foreach ($menu_item['children'] as $child) {
            if (isset($child['url']) && strpos($current_url, $child['url']) !== false) {
                return true;
            }
        }
    }
    
    return false;
}

/**
 * Generate menu HTML recursively
 */
function generateMenuItem($key, $item, $current_url, $is_child = false) {
    // Check permissions
    if (!canViewMenuItem($item)) {
        return '';
    }
    
    $has_children = isset($item['children']) && !empty($item['children']);
    $is_active = isMenuActive($item, $current_url);
    $item_class = $is_child ? 'nav-child-item' : 'nav-item';
    
    $html = '<li class="' . $item_class . '">';
    
    if ($has_children) {
        // Parent item with children
        $collapsed = $is_active ? '' : 'collapsed';
        $aria_expanded = $is_active ? 'true' : 'false';
        
        $html .= '<a href="#' . $key . 'Menu" class="nav-link has-dropdown ' . $collapsed . '" 
                     data-toggle="collapse" aria-expanded="' . $aria_expanded . '">';
        $html .= '<span class="nav-icon"><i class="' . $item['icon'] . '"></i></span>';
        $html .= '<span class="nav-text">' . $item['title'] . '</span>';
        $html .= '<span class="nav-arrow"><i class="fas fa-chevron-down"></i></span>';
        $html .= '</a>';
        
        // Children container
        $show = $is_active ? 'show' : '';
        $html .= '<div class="collapse ' . $show . '" id="' . $key . 'Menu">';
        $html .= '<ul class="nav-sub-menu">';
        
        foreach ($item['children'] as $child_key => $child) {
            $html .= generateMenuItem($child_key, $child, $current_url, true);
        }
        
        $html .= '</ul>';
        $html .= '</div>';
    } else {
        // Regular item without children
        $active_class = (isset($item['url']) && strpos($current_url, $item['url']) !== false) ? 'active' : '';
        $additional_class = isset($item['class']) ? ' ' . $item['class'] : '';
        
        $onclick = isset($item['onclick']) ? ' onclick="' . $item['onclick'] . '"' : '';
        $html .= '<a href="' . ($item['url'] ?? '#') . '" class="nav-link ' . $active_class . $additional_class . '"' . $onclick . '>';
        $html .= '<span class="nav-icon"><i class="' . $item['icon'] . '"></i></span>';
        $html .= '<span class="nav-text">' . $item['title'] . '</span>';
        
        // Add badge if exists
        if (isset($item['badge'])) {
            $badge_count = getNavigationBadgeCount($item['badge']);
            if ($badge_count) {
                $badge_type = $item['badge_type'] ?? 'primary';
                $html .= '<span class="nav-badge badge-' . $badge_type . '">' . $badge_count . '</span>';
            }
        }
        
        $html .= '</a>';
    }
    
    $html .= '</li>';
    
    return $html;
}
?>

<!-- Enhanced Sidebar Navigation -->
<aside class="sidebar" id="sidebar">
    <!-- Logo Section -->
    <div class="sidebar-header">
        <div class="logo">
           
            <span class="logo-text"><i class="fas fa-hotel"></i>Hotel Manager</span>
        </div>
        <!-- Sidebar Toggle for Mobile -->
        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>
    
    <!-- Search Box (Optional) -->
    <div class="sidebar-search">
        <div class="search-wrapper">
            <input type="text" class="search-input" placeholder="Search menu..." id="menuSearch">
            <i class="fas fa-search search-icon"></i>
        </div>
    </div>
    
    <!-- Main Navigation -->
    <nav class="sidebar-nav">
        <ul class="nav-menu" id="mainNavMenu">
            <?php foreach ($navigation_menu as $key => $item): ?>
                <?php echo generateMenuItem($key, $item, $current_url); ?>
            <?php endforeach; ?>
        </ul>
    </nav>
    
    <!-- User Section (Bottom) -->
    <div class="sidebar-footer">
        <!-- User Info -->
        <div class="user-info">
            <div class="user-avatar">
                <?php if (!empty($current_user['profile_picture']) && file_exists(ROOT_PATH . $current_user['profile_picture'])): ?>
                    <img src="<?php echo UPLOADS_URL . 'profiles/' . basename($current_user['profile_picture']); ?>" alt="Profile">
                <?php else: ?>
                    <i class="fas fa-user"></i>
                <?php endif; ?>
            </div>
            <div class="user-details">
                <span class="user-name"><?php echo htmlspecialchars($current_user['username'] ?? 'User', ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="user-role">Administrator</span>
            </div>
        </div>
        
        <!-- User Menu -->
        <ul class="nav-menu user-menu">
            <?php foreach ($user_menu as $key => $item): ?>
                <?php echo generateMenuItem($key, $item, $current_url); ?>
            <?php endforeach; ?>
        </ul>
    </div>
    
    <!-- Sidebar Collapse Button -->
    <div class="sidebar-collapse-btn">
        <button class="btn-collapse" id="sidebarCollapseBtn" title="Collapse Sidebar">
            <i class="fas fa-angle-double-left"></i>
        </button>
    </div>
</aside>

<!-- Overlay for mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
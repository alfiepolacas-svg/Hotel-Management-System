<?php
/**
 * Update Module Icons and Titles
 * Script to add icons and enhance page titles across all modules
 */

echo "<h3>Updating Module Icons and Titles...</h3>";

// Define module updates with icons and enhanced titles
$module_updates = [
    // Hotel Management Modules
    'admin/modules/room-types/index.php' => [
        'search' => '$page_title = \'Room Types\';',
        'replace' => '$page_title = \'🏷️ Room Types Management\';',
        'subtitle_search' => '$page_subtitle = \'Manage room types and their configurations\';',
        'subtitle_replace' => '$page_subtitle = \'Configure room categories, pricing, and amenities\';'
    ],
    'admin/modules/amenities/index.php' => [
        'search' => '$page_title = \'Amenities\';',
        'replace' => '$page_title = \'🛎️ Hotel Amenities\';',
        'subtitle_search' => '$page_subtitle = \'Manage hotel amenities and services\';',
        'subtitle_replace' => '$page_subtitle = \'Configure guest services and facility amenities\';'
    ],
    
    // Booking Modules
    'admin/modules/reservations/index.php' => [
        'search' => '$page_title = \'Reservations\';',
        'replace' => '$page_title = \'📋 Reservations Management\';',
        'subtitle_search' => '$page_subtitle = \'Manage hotel reservations and bookings\';',
        'subtitle_replace' => '$page_subtitle = \'View, manage, and track guest reservations\';'
    ],
    'admin/modules/check-in-out/index.php' => [
        'search' => '$page_title = \'Check In/Out\';',
        'replace' => '$page_title = \'🚪 Check-In / Check-Out\';',
        'subtitle_search' => '$page_subtitle = \'Manage guest check-in and check-out processes\';',
        'subtitle_replace' => '$page_subtitle = \'Process guest arrivals and departures efficiently\';'
    ],
    'admin/modules/calendar/index.php' => [
        'search' => '$page_title = \'Calendar\';',
        'replace' => '$page_title = \'📅 Booking Calendar\';',
        'subtitle_search' => '$page_subtitle = \'View bookings in calendar format\';',
        'subtitle_replace' => '$page_subtitle = \'Visual calendar overview of reservations and availability\';'
    ],
    
    // Customer Modules  
    'admin/modules/guests/index.php' => [
        'search' => '$page_title = \'Guests\';',
        'replace' => '$page_title = \'👥 Guest Management\';',
        'subtitle_search' => '$page_subtitle = \'Manage guest information and profiles\';',
        'subtitle_replace' => '$page_subtitle = \'Maintain comprehensive guest profiles and contact information\';'
    ],
    'admin/modules/vip-guests/index.php' => [
        'search' => '$page_title = \'VIP Guests\';',
        'replace' => '$page_title = \'⭐ VIP Guests\';',
        'subtitle_search' => '$page_subtitle = \'Manage VIP guest programs and benefits\';',
        'subtitle_replace' => '$page_subtitle = \'Exclusive management for premium guest experiences\';'
    ],
    'admin/modules/guest-history/index.php' => [
        'search' => '$page_title = \'Guest History\';',
        'replace' => '$page_title = \'📈 Guest History\';',
        'subtitle_search' => '$page_subtitle = \'View guest booking and activity history\';',
        'subtitle_replace' => '$page_subtitle = \'Comprehensive guest activity and booking timeline\';'
    ],
    
    // Financial Modules
    'admin/modules/payments/index.php' => [
        'search' => '$page_title = \'Payments\';',
        'replace' => '$page_title = \'💳 Payment Management\';',
        'subtitle_search' => '$page_subtitle = \'Manage payments and transactions\';',
        'subtitle_replace' => '$page_subtitle = \'Process and track guest payments and transactions\';'
    ],
    'admin/modules/invoices/index.php' => [
        'search' => '$page_title = \'Invoices\';',
        'replace' => '$page_title = \'🧾 Invoice Management\';',
        'subtitle_search' => '$page_subtitle = \'Generate and manage invoices\';',
        'subtitle_replace' => '$page_subtitle = \'Create, manage, and track guest invoicing\';'
    ],
    'admin/modules/refunds/index.php' => [
        'search' => '$page_title = \'Refunds\';',
        'replace' => '$page_title = \'🔄 Refund Management\';',
        'subtitle_search' => '$page_subtitle = \'Process refunds and cancellations\';',
        'subtitle_replace' => '$page_subtitle = \'Handle refund requests and payment reversals\';'
    ],
    
    // Reports Module
    'admin/modules/reports/index.php' => [
        'search' => '$page_title = \'Reports\';',
        'replace' => '$page_title = \'📊 Business Reports\';',
        'subtitle_search' => '$page_subtitle = \'Generate business reports and analytics\';',
        'subtitle_replace' => '$page_subtitle = \'Comprehensive analytics and business intelligence\';'
    ],
    
    // Settings Modules  
    'admin/modules/settings/general/index.php' => [
        'search' => '$page_title = \'General Settings\';',
        'replace' => '$page_title = \'⚙️ General Settings\';',
        'subtitle_search' => '$page_subtitle = \'Configure hotel and system settings\';',
        'subtitle_replace' => '$page_subtitle = \'Hotel configuration and operational preferences\';'
    ],
    'admin/modules/settings/users/index.php' => [
        'search' => '$page_title = \'User Management\';',
        'replace' => '$page_title = \'👨‍💼 User Management\';',
        'subtitle_search' => '$page_subtitle = \'Manage system users, roles, and permissions\';',
        'subtitle_replace' => '$page_subtitle = \'Control user accounts, roles, and system access\';'
    ],
    'admin/modules/settings/backup/index.php' => [
        'search' => '$page_title = \'Backup & Restore\';',
        'replace' => '$page_title = \'💾 Backup & Restore\';',
        'subtitle_search' => '$page_subtitle = \'Database backup, restore, and system maintenance\';',
        'subtitle_replace' => '$page_subtitle = \'Secure database management and system maintenance\';'
    ],
    
    // Profile Module
    'admin/modules/profile/index.php' => [
        'search' => '$page_title = \'My Profile\';',
        'replace' => '$page_title = \'👤 My Profile\';',
        'subtitle_search' => '$page_subtitle = \'Manage your personal information and account settings\';',
        'subtitle_replace' => '$page_subtitle = \'Personal account management and preferences\';'
    ]
];

$success_count = 0;
$error_count = 0;

foreach ($module_updates as $file_path => $updates) {
    $full_path = __DIR__ . '/' . $file_path;
    
    if (file_exists($full_path)) {
        $content = file_get_contents($full_path);
        $modified = false;
        
        // Update page title
        if (isset($updates['search']) && isset($updates['replace'])) {
            if (strpos($content, $updates['search']) !== false) {
                $content = str_replace($updates['search'], $updates['replace'], $content);
                $modified = true;
            }
        }
        
        // Update page subtitle if specified
        if (isset($updates['subtitle_search']) && isset($updates['subtitle_replace'])) {
            if (strpos($content, $updates['subtitle_search']) !== false) {
                $content = str_replace($updates['subtitle_search'], $updates['subtitle_replace'], $content);
                $modified = true;
            }
        }
        
        if ($modified) {
            if (file_put_contents($full_path, $content)) {
                echo "✅ Updated: " . basename(dirname($file_path)) . "/" . basename($file_path) . "<br>";
                $success_count++;
            } else {
                echo "❌ Failed to write: " . $file_path . "<br>";
                $error_count++;
            }
        } else {
            echo "ℹ️ No changes needed: " . basename(dirname($file_path)) . "/" . basename($file_path) . "<br>";
        }
    } else {
        echo "⚠️ File not found: " . $file_path . "<br>";
        $error_count++;
    }
}

echo "<br><h4>Update Summary:</h4>";
echo "✅ Successfully updated: <strong>{$success_count}</strong> modules<br>";
if ($error_count > 0) {
    echo "❌ Errors encountered: <strong>{$error_count}</strong><br>";
}

echo "<br><h4>Icon Meanings:</h4>";
echo "🏨 Dashboard - Main system overview<br>";
echo "🛏️ Rooms - Room management and availability<br>";
echo "🏷️ Room Types - Room categories and pricing<br>";
echo "🛎️ Amenities - Hotel services and facilities<br>";
echo "📋 Reservations - Booking management<br>";
echo "🚪 Check-In/Out - Guest arrival and departure<br>";
echo "📅 Calendar - Booking schedule overview<br>";
echo "👥 Guests - Guest profile management<br>";
echo "⭐ VIP Guests - Premium guest services<br>";
echo "📈 Guest History - Activity tracking<br>";
echo "💳 Payments - Financial transactions<br>";
echo "🧾 Invoices - Billing and invoicing<br>";
echo "🔄 Refunds - Payment reversals<br>";
echo "📊 Reports - Analytics and insights<br>";
echo "⚙️ General Settings - System configuration<br>";
echo "👨‍💼 User Management - User accounts and roles<br>";
echo "💾 Backup & Restore - Data management<br>";
echo "👤 Profile - Personal account settings<br>";

echo "<br><strong>All modules now have consistent icons and enhanced titles!</strong>";
?>
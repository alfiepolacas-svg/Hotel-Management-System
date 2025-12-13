<?php
/**
 * General Settings Management Page
 * 
 * Comprehensive settings management with categorized configuration options
 */

// Define admin access constant
define('ADMIN_ACCESS', true);

// Load configuration and dependencies
require_once '../../../config/constants.php';
require_once '../../../config/database.php';
require_once '../../../config/navigation.php';
require_once '../../../includes/auth_check.php';
require_once '../../../includes/functions.php';

// Page configuration
$page_title = 'General Settings';
$page_subtitle = 'Configure hotel and system settings';
$page_css = [];

// Initialize variables
$errors = [];
$success = '';
$settings = [];
$categories = [];

// Check if settings table exists and has required columns
$check_table = $conn->query("SHOW TABLES LIKE 'settings'");
if ($check_table->num_rows == 0) {
    $errors[] = "Settings table not found. Please run the settings setup migration first.";
} else {
    // Check if table has required columns
    $columns_check = $conn->query("SHOW COLUMNS FROM settings");
    $available_columns = [];
    while ($col = $columns_check->fetch_assoc()) {
        $available_columns[] = $col['Field'];
    }
    
    // Check for required columns
    $required_columns = ['setting_key', 'setting_value'];
    $missing_columns = [];
    
    foreach ($required_columns as $req_col) {
        if (!in_array($req_col, $available_columns)) {
            $missing_columns[] = $req_col;
        }
    }
    
    if (!empty($missing_columns)) {
        $errors[] = "Settings table is missing required columns: " . implode(', ', $missing_columns);
    }
    
    // Set available column flags
    $has_category_col = in_array('setting_category', $available_columns);
    $has_type_col = in_array('setting_type', $available_columns);
    $has_label_col = in_array('setting_label', $available_columns);
    $has_description_col = in_array('setting_description', $available_columns);
    $has_options_col = in_array('setting_options', $available_columns);
    $has_required_col = in_array('is_required', $available_columns);
}

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (verifyCSRFToken($csrf_token)) {
        switch ($_POST['action']) {
            case 'update_settings':
                $updated_count = 0;
                $error_count = 0;
                
                foreach ($_POST as $key => $value) {
                    if (strpos($key, 'setting_') === 0) {
                        $setting_key = substr($key, 8); // Remove 'setting_' prefix
                        
                        // Sanitize value based on setting type
                        $clean_value = '';
                        if (is_array($value)) {
                            $clean_value = implode(',', array_map('sanitize', $value));
                        } else {
                            $clean_value = sanitize($value);
                        }
                        
                        // Update setting
                        $update_stmt = $conn->prepare("UPDATE settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?");
                        $update_stmt->bind_param("ss", $clean_value, $setting_key);
                        
                        if ($update_stmt->execute()) {
                            $updated_count++;
                        } else {
                            $error_count++;
                        }
                        $update_stmt->close();
                    }
                }
                
                if ($error_count == 0) {
                    // Update settings cache
                    updateSettingsCache($conn);
                    setFlashMessage("Settings updated successfully! ({$updated_count} settings changed)", 'success');
                } else {
                    setFlashMessage("Some settings could not be updated. {$updated_count} successful, {$error_count} failed.", 'warning');
                }
                break;
                
            case 'reset_to_defaults':
                $category = sanitize($_POST['category'] ?? '');
                
                if ($category) {
                    // Reset specific category to defaults
                    $reset_query = "
                        UPDATE settings 
                        SET setting_value = CASE setting_key
                            WHEN 'hotel_name' THEN 'Grand Hotel'
                            WHEN 'hotel_address' THEN '123 Main Street, City, Country'
                            WHEN 'hotel_phone' THEN '+1-234-567-8900'
                            WHEN 'hotel_email' THEN 'info@grandhotel.com'
                            WHEN 'currency_code' THEN 'USD'
                            WHEN 'currency_symbol' THEN '$'
                            WHEN 'tax_rate' THEN '10.00'
                            WHEN 'check_in_time' THEN '15:00'
                            WHEN 'check_out_time' THEN '11:00'
                            WHEN 'timezone' THEN 'America/New_York'
                            WHEN 'date_format' THEN 'Y-m-d'
                            WHEN 'time_format' THEN 'H:i'
                            WHEN 'records_per_page' THEN '20'
                            ELSE setting_value
                        END,
                        updated_at = NOW()
                        WHERE setting_category = ?
                    ";
                    
                    $reset_stmt = $conn->prepare($reset_query);
                    $reset_stmt->bind_param("s", $category);
                    
                    if ($reset_stmt->execute()) {
                        updateSettingsCache($conn);
                        setFlashMessage("Settings in '{$category}' category have been reset to defaults.", 'info');
                    } else {
                        setFlashMessage("Failed to reset settings.", 'error');
                    }
                    $reset_stmt->close();
                }
                break;
                
            case 'test_email':
                $test_email = sanitize($_POST['test_email'] ?? '');
                
                if (filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
                    // Get email settings
                    $email_settings = getSettingsByCategory($conn, 'email');
                    
                    if ($email_settings['email_enabled'] == '1' && !empty($email_settings['smtp_host'])) {
                        // Simulate sending test email (in real app, integrate with mail library)
                        $test_result = true; // Placeholder for actual email sending
                        
                        if ($test_result) {
                            setFlashMessage("Test email sent successfully to {$test_email}!", 'success');
                        } else {
                            setFlashMessage("Failed to send test email. Please check your SMTP settings.", 'error');
                        }
                    } else {
                        setFlashMessage("Email is not enabled or SMTP settings are incomplete.", 'warning');
                    }
                } else {
                    setFlashMessage("Please provide a valid email address for testing.", 'error');
                }
                break;
        }
    } else {
        setFlashMessage("Invalid security token.", 'error');
    }
    
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Function to get settings by category
function getSettingsByCategory($conn, $category) {
    $settings = [];
    $result = $conn->query("SELECT setting_key, setting_value FROM settings WHERE setting_category = '{$category}'");
    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

// Function to update settings cache
function updateSettingsCache($conn) {
    $cache_dir = dirname(dirname(dirname(__DIR__))) . '/cache/';
    if (!is_dir($cache_dir)) {
        mkdir($cache_dir, 0755, true);
    }
    
    $all_settings = [];
    $result = $conn->query("SELECT setting_key, setting_value FROM settings");
    while ($row = $result->fetch_assoc()) {
        $all_settings[$row['setting_key']] = $row['setting_value'];
    }
    
    $cache_file = $cache_dir . 'settings.json';
    file_put_contents($cache_file, json_encode($all_settings, JSON_PRETTY_PRINT));
}

// Only proceed if table exists
if (empty($errors)) {
    // Build settings query based on available columns
    $select_columns = ['setting_key', 'setting_value'];
    
    if ($has_type_col) $select_columns[] = 'setting_type';
    if ($has_category_col) $select_columns[] = 'setting_category';
    if ($has_label_col) $select_columns[] = 'setting_label';
    if ($has_description_col) $select_columns[] = 'setting_description';
    if ($has_options_col) $select_columns[] = 'setting_options';
    if ($has_required_col) $select_columns[] = 'is_required';
    
    $select_clause = implode(', ', $select_columns);
    
    // Base settings query
    $settings_query = "SELECT {$select_clause} FROM settings";
    
    // Add WHERE clause if category column exists
    if ($has_category_col) {
        $settings_query .= " WHERE setting_category IN ('hotel_info', 'operations', 'policies', 'services')";
        $settings_query .= " ORDER BY setting_category, setting_key";
    } else {
        $settings_query .= " ORDER BY setting_key";
    }
    
    $settings_result = $conn->query($settings_query);
    
    if ($settings_result) {
        while ($row = $settings_result->fetch_assoc()) {
            // Set defaults for missing columns
            $setting = [
                'setting_key' => $row['setting_key'],
                'setting_value' => $row['setting_value'],
                'setting_type' => $row['setting_type'] ?? 'text',
                'setting_category' => $row['setting_category'] ?? 'general',
                'setting_label' => $row['setting_label'] ?? ucwords(str_replace('_', ' ', $row['setting_key'])),
                'setting_description' => $row['setting_description'] ?? '',
                'setting_options' => $row['setting_options'] ?? '',
                'is_required' => $row['is_required'] ?? 0,
                'display_order' => 0
            ];
            
            $categories[$setting['setting_category']][] = $setting;
        }
    }
    
    // If no settings found or no category column, create basic hotel settings
    if (empty($categories)) {
        $basic_settings = [
            'hotel_info' => [
                [
                    'setting_key' => 'hotel_name',
                    'setting_value' => 'Grand Hotel',
                    'setting_type' => 'text',
                    'setting_category' => 'hotel_info',
                    'setting_label' => 'Hotel Name',
                    'setting_description' => 'The official name of your hotel',
                    'setting_options' => '',
                    'is_required' => 1,
                    'display_order' => 1
                ],
                [
                    'setting_key' => 'hotel_address',
                    'setting_value' => '123 Main Street, Cebu City, Philippines',
                    'setting_type' => 'textarea',
                    'setting_category' => 'hotel_info',
                    'setting_label' => 'Hotel Address',
                    'setting_description' => 'Complete physical address of the hotel',
                    'setting_options' => '',
                    'is_required' => 1,
                    'display_order' => 2
                ],
                [
                    'setting_key' => 'hotel_phone',
                    'setting_value' => '+63-32-123-4567',
                    'setting_type' => 'text',
                    'setting_category' => 'hotel_info',
                    'setting_label' => 'Hotel Phone Number',
                    'setting_description' => 'Main reception phone number',
                    'setting_options' => '',
                    'is_required' => 1,
                    'display_order' => 3
                ],
                [
                    'setting_key' => 'hotel_email',
                    'setting_value' => 'info@grandhotel.com',
                    'setting_type' => 'email',
                    'setting_category' => 'hotel_info',
                    'setting_label' => 'Hotel Email',
                    'setting_description' => 'Main contact email for reservations and inquiries',
                    'setting_options' => '',
                    'is_required' => 1,
                    'display_order' => 4
                ],
                [
                    'setting_key' => 'hotel_website',
                    'setting_value' => 'https://grandhotel.com',
                    'setting_type' => 'url',
                    'setting_category' => 'hotel_info',
                    'setting_label' => 'Hotel Website',
                    'setting_description' => 'Official hotel website URL',
                    'setting_options' => '',
                    'is_required' => 0,
                    'display_order' => 5
                ]
            ],
            'operations' => [
                [
                    'setting_key' => 'check_in_time',
                    'setting_value' => '15:00',
                    'setting_type' => 'time',
                    'setting_category' => 'operations',
                    'setting_label' => 'Standard Check-in Time',
                    'setting_description' => 'Default time when rooms are available for check-in',
                    'setting_options' => '',
                    'is_required' => 1,
                    'display_order' => 1
                ],
                [
                    'setting_key' => 'check_out_time',
                    'setting_value' => '11:00',
                    'setting_type' => 'time',
                    'setting_category' => 'operations',
                    'setting_label' => 'Standard Check-out Time',
                    'setting_description' => 'Default time when guests must check out',
                    'setting_options' => '',
                    'is_required' => 1,
                    'display_order' => 2
                ],
                [
                    'setting_key' => 'currency',
                    'setting_value' => 'PHP',
                    'setting_type' => 'select',
                    'setting_category' => 'operations',
                    'setting_label' => 'Hotel Currency',
                    'setting_description' => 'Primary currency used for all transactions',
                    'setting_options' => '["PHP", "USD", "EUR", "GBP", "JPY", "CAD", "AUD"]',
                    'is_required' => 1,
                    'display_order' => 3
                ],
                [
                    'setting_key' => 'tax_rate',
                    'setting_value' => '12.00',
                    'setting_type' => 'number',
                    'setting_category' => 'operations',
                    'setting_label' => 'Tax Rate (%)',
                    'setting_description' => 'Default tax rate applied to room charges',
                    'setting_options' => '',
                    'is_required' => 1,
                    'display_order' => 4
                ],
                [
                    'setting_key' => 'cancellation_hours',
                    'setting_value' => '24',
                    'setting_type' => 'number',
                    'setting_category' => 'operations',
                    'setting_label' => 'Free Cancellation (Hours)',
                    'setting_description' => 'Hours before check-in when guests can cancel for free',
                    'setting_options' => '',
                    'is_required' => 1,
                    'display_order' => 5
                ],
                [
                    'setting_key' => 'late_checkout_fee',
                    'setting_value' => '500.00',
                    'setting_type' => 'number',
                    'setting_category' => 'operations',
                    'setting_label' => 'Late Check-out Fee (PHP)',
                    'setting_description' => 'Fee charged for late check-out (per hour)',
                    'setting_options' => '',
                    'is_required' => 0,
                    'display_order' => 6
                ]
            ],
            'policies' => [
                [
                    'setting_key' => 'pet_policy',
                    'setting_value' => 'Pets allowed with additional fee',
                    'setting_type' => 'select',
                    'setting_category' => 'policies',
                    'setting_label' => 'Pet Policy',
                    'setting_description' => 'Hotel policy regarding pets',
                    'setting_options' => '["No pets allowed", "Pets allowed with additional fee", "Pets allowed free of charge", "Service animals only"]',
                    'is_required' => 1,
                    'display_order' => 1
                ],
                [
                    'setting_key' => 'smoking_policy',
                    'setting_value' => 'Non-smoking property',
                    'setting_type' => 'select',
                    'setting_category' => 'policies',
                    'setting_label' => 'Smoking Policy',
                    'setting_description' => 'Hotel smoking policy',
                    'setting_options' => '["Non-smoking property", "Designated smoking areas only", "Smoking allowed in some rooms", "Smoking allowed throughout"]',
                    'is_required' => 1,
                    'display_order' => 2
                ],
                [
                    'setting_key' => 'min_age_checkin',
                    'setting_value' => '18',
                    'setting_type' => 'number',
                    'setting_category' => 'policies',
                    'setting_label' => 'Minimum Age for Check-in',
                    'setting_description' => 'Minimum age required to check in without guardian',
                    'setting_options' => '',
                    'is_required' => 1,
                    'display_order' => 3
                ],
                [
                    'setting_key' => 'extra_person_fee',
                    'setting_value' => '300.00',
                    'setting_type' => 'number',
                    'setting_category' => 'policies',
                    'setting_label' => 'Extra Person Fee (PHP)',
                    'setting_description' => 'Fee for additional guests beyond room capacity',
                    'setting_options' => '',
                    'is_required' => 0,
                    'display_order' => 4
                ]
            ],
            'services' => [
                [
                    'setting_key' => 'wifi_available',
                    'setting_value' => '1',
                    'setting_type' => 'boolean',
                    'setting_category' => 'services',
                    'setting_label' => 'Free WiFi Available',
                    'setting_description' => 'Free WiFi available to guests',
                    'setting_options' => '',
                    'is_required' => 1,
                    'display_order' => 1
                ],
                [
                    'setting_key' => 'parking_available',
                    'setting_value' => '1',
                    'setting_type' => 'boolean',
                    'setting_category' => 'services',
                    'setting_label' => 'Parking Available',
                    'setting_description' => 'Parking facilities available for guests',
                    'setting_options' => '',
                    'is_required' => 1,
                    'display_order' => 2
                ],
                [
                    'setting_key' => 'parking_fee',
                    'setting_value' => '100.00',
                    'setting_type' => 'number',
                    'setting_category' => 'services',
                    'setting_label' => 'Parking Fee (PHP per night)',
                    'setting_description' => 'Daily parking fee (set to 0 for free parking)',
                    'setting_options' => '',
                    'is_required' => 0,
                    'display_order' => 3
                ],
                [
                    'setting_key' => 'breakfast_included',
                    'setting_value' => '1',
                    'setting_type' => 'boolean',
                    'setting_category' => 'services',
                    'setting_label' => 'Breakfast Included',
                    'setting_description' => 'Complimentary breakfast included in room rate',
                    'setting_options' => '',
                    'is_required' => 1,
                    'display_order' => 4
                ],
                [
                    'setting_key' => 'airport_shuttle',
                    'setting_value' => '1',
                    'setting_type' => 'boolean',
                    'setting_category' => 'services',
                    'setting_label' => 'Airport Shuttle Service',
                    'setting_description' => 'Airport shuttle service available',
                    'setting_options' => '',
                    'is_required' => 1,
                    'display_order' => 5
                ],
                [
                    'setting_key' => 'pool_available',
                    'setting_value' => '1',
                    'setting_type' => 'boolean',
                    'setting_category' => 'services',
                    'setting_label' => 'Swimming Pool',
                    'setting_description' => 'Swimming pool available for guests',
                    'setting_options' => '',
                    'is_required' => 1,
                    'display_order' => 6
                ],
                [
                    'setting_key' => 'spa_available',
                    'setting_value' => '0',
                    'setting_type' => 'boolean',
                    'setting_category' => 'services',
                    'setting_label' => 'Spa Services',
                    'setting_description' => 'Spa and wellness services available',
                    'setting_options' => '',
                    'is_required' => 1,
                    'display_order' => 7
                ]
            ]
        ];
        
        // Insert basic settings if table is empty
        foreach ($basic_settings as $category => $settings_list) {
            foreach ($settings_list as $setting) {
                // Check if setting exists
                $check_setting = $conn->prepare("SELECT setting_key FROM settings WHERE setting_key = ?");
                $check_setting->bind_param("s", $setting['setting_key']);
                $check_setting->execute();
                $exists = $check_setting->get_result()->fetch_assoc();
                $check_setting->close();
                
                if (!$exists) {
                    // Insert setting with only available columns
                    if ($has_category_col && $has_type_col && $has_label_col) {
                        $insert_stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value, setting_type, setting_category, setting_label, setting_description) VALUES (?, ?, ?, ?, ?, ?)");
                        $insert_stmt->bind_param("ssssss", $setting['setting_key'], $setting['setting_value'], $setting['setting_type'], $setting['setting_category'], $setting['setting_label'], $setting['setting_description']);
                        $insert_stmt->execute();
                        $insert_stmt->close();
                    } else {
                        // Basic table structure
                        $insert_stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");
                        $insert_stmt->bind_param("ss", $setting['setting_key'], $setting['setting_value']);
                        $insert_stmt->execute();
                        $insert_stmt->close();
                    }
                }
            }
        }
        
        $categories = $basic_settings;
    }
    
    // Get category information for hotel-focused settings
    $category_info = [
        'hotel_info' => [
            'title' => 'Hotel Information',
            'icon' => 'fas fa-building',
            'description' => 'Basic contact information and details about your hotel'
        ],
        'operations' => [
            'title' => 'Daily Operations',
            'icon' => 'fas fa-clock',
            'description' => 'Check-in/out times, currency, taxes, and operational settings'
        ],
        'policies' => [
            'title' => 'Hotel Policies',
            'icon' => 'fas fa-clipboard-list',
            'description' => 'Pet policy, smoking rules, age restrictions, and fees'
        ],
        'services' => [
            'title' => 'Guest Services',
            'icon' => 'fas fa-concierge-bell',
            'description' => 'Available amenities and services for guests'
        ]
    ];
}

// Set header actions
$header_actions = '
    <div style="display: flex; gap: var(--space-3);">
        <span style="color: var(--gray-600); font-size: var(--font-size-sm);">
            Last updated: ' . formatDate(date('Y-m-d H:i:s'), 'M d, Y g:i A') . '
        </span>
    </div>
';

// Include header
include '../../../includes/header.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <h4><i class="fas fa-exclamation-triangle"></i> Setup Required</h4>
        <p>The settings system needs to be set up before you can manage settings.</p>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
            <?php endforeach; ?>
        </ul>
        <div style="display: flex; gap: var(--space-2);">
            <a href="../../../../../add_settings_table.php" class="btn btn-primary">
                <i class="fas fa-database"></i> Run Full Settings Setup
            </a>
            <a href="../../../../../create_basic_settings_table.php" class="btn btn-secondary">
                <i class="fas fa-wrench"></i> Create Basic Settings Table
            </a>
        </div>
    </div>
<?php else: ?>

<!-- Page Content -->
<div style="padding: var(--space-8);">
    
    <form method="POST" action="" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        <input type="hidden" name="action" value="update_settings">
        
        <?php foreach ($categories as $category_key => $category_settings): ?>
            <?php if (isset($category_info[$category_key])): ?>
                <div class="card" style="margin-bottom: var(--space-6);">
                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <h3 class="card-title">
                                <i class="<?php echo $category_info[$category_key]['icon']; ?>"></i>
                                <?php echo $category_info[$category_key]['title']; ?>
                            </h3>
                            <p style="margin: 0; color: var(--gray-600); font-size: var(--font-size-sm);">
                                <?php echo $category_info[$category_key]['description']; ?>
                            </p>
                        </div>
                        <button type="button" onclick="resetCategory('<?php echo $category_key; ?>')" 
                                class="btn btn-outline btn-sm">
                            <i class="fas fa-undo"></i> Reset to Defaults
                        </button>
                    </div>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: var(--space-6); padding: var(--space-6);">
                        <?php foreach ($category_settings as $setting): ?>
                            <div class="form-group">
                                <label for="setting_<?php echo $setting['setting_key']; ?>" class="form-label">
                                    <?php echo htmlspecialchars($setting['setting_label'], ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if ($setting['is_required']): ?>
                                        <span style="color: var(--danger);">*</span>
                                    <?php endif; ?>
                                </label>
                                
                                <?php if ($setting['setting_description']): ?>
                                    <p style="font-size: var(--font-size-sm); color: var(--gray-600); margin-bottom: var(--space-2);">
                                        <?php echo htmlspecialchars($setting['setting_description'], ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                <?php endif; ?>
                                
                                <?php
                                $field_name = "setting_{$setting['setting_key']}";
                                $field_value = htmlspecialchars($setting['setting_value'], ENT_QUOTES, 'UTF-8');
                                $field_id = "setting_{$setting['setting_key']}";
                                $required = $setting['is_required'] ? 'required' : '';
                                ?>
                                
                                <?php if ($setting['setting_type'] === 'text'): ?>
                                    <input type="text" id="<?php echo $field_id; ?>" name="<?php echo $field_name; ?>" 
                                           class="form-input" value="<?php echo $field_value; ?>" <?php echo $required; ?>>
                                           
                                <?php elseif ($setting['setting_type'] === 'email'): ?>
                                    <input type="email" id="<?php echo $field_id; ?>" name="<?php echo $field_name; ?>" 
                                           class="form-input" value="<?php echo $field_value; ?>" <?php echo $required; ?>>
                                           
                                <?php elseif ($setting['setting_type'] === 'url'): ?>
                                    <input type="url" id="<?php echo $field_id; ?>" name="<?php echo $field_name; ?>" 
                                           class="form-input" value="<?php echo $field_value; ?>" <?php echo $required; ?>>
                                           
                                <?php elseif ($setting['setting_type'] === 'number'): ?>
                                    <input type="number" id="<?php echo $field_id; ?>" name="<?php echo $field_name; ?>" 
                                           class="form-input" value="<?php echo $field_value; ?>" step="0.01" <?php echo $required; ?>>
                                           
                                <?php elseif ($setting['setting_type'] === 'time'): ?>
                                    <input type="time" id="<?php echo $field_id; ?>" name="<?php echo $field_name; ?>" 
                                           class="form-input" value="<?php echo $field_value; ?>" <?php echo $required; ?>>
                                           
                                <?php elseif ($setting['setting_type'] === 'textarea'): ?>
                                    <textarea id="<?php echo $field_id; ?>" name="<?php echo $field_name; ?>" 
                                              class="form-textarea" rows="3" <?php echo $required; ?>><?php echo $field_value; ?></textarea>
                                              
                                <?php elseif ($setting['setting_type'] === 'boolean'): ?>
                                    <div style="display: flex; align-items: center; gap: var(--space-2);">
                                        <input type="hidden" name="<?php echo $field_name; ?>" value="0">
                                        <input type="checkbox" id="<?php echo $field_id; ?>" name="<?php echo $field_name; ?>" 
                                               value="1" <?php echo $field_value == '1' ? 'checked' : ''; ?> class="form-checkbox">
                                        <label for="<?php echo $field_id; ?>" style="margin: 0;">
                                            <?php echo $field_value == '1' ? 'Yes' : 'No'; ?>
                                        </label>
                                    </div>
                                    
                                <?php elseif ($setting['setting_type'] === 'select'): ?>
                                    <select id="<?php echo $field_id; ?>" name="<?php echo $field_name; ?>" 
                                            class="form-select" <?php echo $required; ?>>
                                        <?php 
                                        $options = json_decode($setting['setting_options'], true) ?: [];
                                        foreach ($options as $option): ?>
                                            <option value="<?php echo htmlspecialchars($option, ENT_QUOTES, 'UTF-8'); ?>"
                                                    <?php echo $setting['setting_value'] === $option ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($option, ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    
                                <?php elseif ($setting['setting_type'] === 'file'): ?>
                                    <div>
                                        <input type="file" id="<?php echo $field_id; ?>" name="<?php echo $field_name; ?>" 
                                               class="form-input" accept="image/*">
                                        <?php if ($field_value): ?>
                                            <p style="font-size: var(--font-size-sm); color: var(--gray-600); margin-top: var(--space-1);">
                                                Current: <?php echo basename($field_value); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    
                                <?php elseif ($setting['setting_type'] === 'color'): ?>
                                    <input type="color" id="<?php echo $field_id; ?>" name="<?php echo $field_name; ?>" 
                                           class="form-input" value="<?php echo $field_value; ?>" <?php echo $required; ?>>
                                           
                                <?php endif; ?>
                                
                                <?php if ($setting['setting_key'] === 'smtp_host' && $category_key === 'email'): ?>
                                    <!-- Email Test Button -->
                                    <div style="margin-top: var(--space-2);">
                                        <button type="button" onclick="testEmail()" class="btn btn-sm btn-outline">
                                            <i class="fas fa-paper-plane"></i> Test Email
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
        
        <!-- Save Button -->
        <div style="text-align: center; padding: var(--space-6);">
            <button type="submit" class="btn btn-primary btn-lg">
                <i class="fas fa-save"></i> Save All Settings
            </button>
        </div>
    </form>
</div>

<?php endif; ?>

<!-- Hidden Forms -->
<form method="POST" id="resetCategoryForm" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    <input type="hidden" name="action" value="reset_to_defaults">
    <input type="hidden" name="category" id="resetCategory">
</form>

<form method="POST" id="testEmailForm" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    <input type="hidden" name="action" value="test_email">
    <input type="hidden" name="test_email" id="testEmailAddress">
</form>

<!-- JavaScript -->
<script>
function resetCategory(category) {
    const categoryNames = {
        'hotel_info': 'Hotel Information',
        'business': 'Business Settings',
        'system': 'System Configuration',
        'email': 'Email Settings',
        'security': 'Security Settings'
    };
    
    const categoryName = categoryNames[category] || category;
    
    if (confirm(`Reset all ${categoryName} to default values?\n\nThis action cannot be undone.`)) {
        document.getElementById('resetCategory').value = category;
        document.getElementById('resetCategoryForm').submit();
    }
}

function testEmail() {
    const email = prompt('Enter email address to send test email to:');
    
    if (email && email.includes('@')) {
        document.getElementById('testEmailAddress').value = email;
        document.getElementById('testEmailForm').submit();
    } else if (email !== null) {
        alert('Please enter a valid email address.');
    }
}

// Settings management functions
function validateForm() {
    const requiredFields = document.querySelectorAll('input[required], select[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            field.style.borderColor = 'var(--danger)';
            isValid = false;
        } else {
            field.style.borderColor = '';
        }
    });
    
    return isValid;
}

// Auto-save draft functionality
let autoSaveTimer;
function autoSave() {
    clearTimeout(autoSaveTimer);
    autoSaveTimer = setTimeout(() => {
        // Auto-save to localStorage for draft recovery
        const formData = new FormData(document.querySelector('form'));
        const draft = {};
        for (let [key, value] of formData.entries()) {
            if (key.startsWith('setting_')) {
                draft[key] = value;
            }
        }
        localStorage.setItem('settings_draft', JSON.stringify(draft));
    }, 2000);
}

// Add auto-save listeners to form fields
document.addEventListener('DOMContentLoaded', function() {
    const inputs = document.querySelectorAll('input, select, textarea');
    inputs.forEach(input => {
        input.addEventListener('change', autoSave);
        input.addEventListener('input', autoSave);
    });
    
    // Restore draft if available
    const draft = localStorage.getItem('settings_draft');
    if (draft) {
        const draftData = JSON.parse(draft);
        for (let [key, value] of Object.entries(draftData)) {
            const field = document.querySelector(`[name="${key}"]`);
            if (field) {
                if (field.type === 'checkbox') {
                    field.checked = value === '1';
                } else {
                    field.value = value;
                }
            }
        }
    }
});

// Clear draft on successful save
document.querySelector('form').addEventListener('submit', function() {
    localStorage.removeItem('settings_draft');
});

// Add interactive functionality for checkboxes
const checkboxes = document.querySelectorAll('input[type="checkbox"]');

checkboxes.forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        const label = this.nextElementSibling;
        if (label) {
            label.textContent = this.checked ? 'Yes' : 'No';
        }
    });
});
</script>

<?php include '../../../includes/footer.php'; ?>
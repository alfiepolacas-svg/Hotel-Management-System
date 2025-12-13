# Database Migration Guide for Hotel Management System

## Overview
This guide details all the necessary changes to migrate from the current database structure to the new comprehensive schema.

## Database Changes Summary

### 1. **Database Name Change**
- **Old**: `user_system`
- **New**: `hotel_management_system`

### 2. **Table Structure Changes**

#### A. Users Table (formerly `profile`)
**Changes Required:**
- Rename table from `profile` to `users`
- Add new columns:
  - `first_name` VARCHAR(50)
  - `last_name` VARCHAR(50)
  - `phone` VARCHAR(20)
  - `role` ENUM('admin', 'manager', 'staff')
  - `is_active` BOOLEAN
  - `last_login` DATETIME
  - `updated_at` TIMESTAMP

#### B. Rooms Table
**Changes Required:**
- Add `room_type_id` foreign key
- Add `floor` column
- Add `amenities` TEXT column for JSON data
- Add `last_cleaned` DATETIME
- Add indexes for better performance

#### C. Reservations Table
**Changes Required:**
- Add `reservation_number` unique column
- Add `actual_check_in` and `actual_check_out` columns
- Add `adults` and `children` count columns
- Add `paid_amount` for partial payments
- Add `cancelled_at`, `cancelled_by` columns
- Add `created_by` foreign key to users

#### D. Payments Table
**Changes Required:**
- Add `payment_number` unique column
- Add `card_last_digits` for card payments
- Add `processed_by` foreign key to users

#### E. New Tables to Create
- `room_types` - Categorize rooms
- `room_housekeeping` - Track cleaning schedules
- `services` - Additional hotel services
- `service_requests` - Track service orders
- `audit_logs` - Track all system changes
- `login_attempts` - Security tracking
- `settings` - System configuration

## Code Modifications Required

### 1. **Database Configuration File**
**File**: `/admin/config/database.php`

```php
// Change database name
$db_name = "hotel_management_system"; // was "user_system"
```

### 2. **Authentication System**
**Files to modify**:
- `/admin/auth/register.php`
- `/admin/auth/login.php`
- `/admin/includes/auth_check.php`

**Changes**:
```php
// Update table name in queries
FROM profile → FROM users

// Add role checking
if ($_SESSION['role'] !== 'admin') {
    // Redirect to appropriate page
}

// Track login attempts
$stmt = $conn->prepare("INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, ?)");

// Update last login
$stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
```

### 3. **Rooms Module**
**File**: `/admin/modules/rooms/index.php`, `add.php`, `edit.php`

**Changes**:
```php
// Add room type relationship
$query = "SELECT r.*, rt.type_name 
          FROM rooms r 
          LEFT JOIN room_types rt ON r.room_type_id = rt.id";

// Update INSERT/UPDATE queries to include new columns
$stmt = $conn->prepare("INSERT INTO rooms (room_number, room_type_id, floor, capacity, price_per_night, status, description, amenities) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

// Add amenities as JSON
$amenities = json_encode($_POST['amenities']);
```

### 4. **Reservations Module**
**Files**: `/admin/modules/reservations/*`

**Changes**:
```php
// Auto-generate reservation numbers (handled by trigger)
// Remove manual reservation number generation

// Update queries to include new columns
$stmt = $conn->prepare("INSERT INTO reservations (guest_id, room_id, check_in_date, check_out_date, adults, children, status, total_amount, special_requests, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

// Add created_by from session
$created_by = $_SESSION['user_id'];
```

### 5. **Payments Module**
**Changes**:
```php
// Update to include processed_by
$stmt = $conn->prepare("INSERT INTO payments (reservation_id, amount, payment_method, status, reference_number, processed_by) VALUES (?, ?, ?, ?, ?, ?)");

// Add payment validation
if ($payment_amount > $remaining_balance) {
    $errors[] = "Payment amount exceeds remaining balance";
}
```

### 6. **Dashboard Module**
**File**: `/admin/modules/dashboard/index.php`

**Changes**:
```php
// Use new views for statistics
$revenue = $conn->query("SELECT * FROM v_revenue_summary WHERE month = DATE_FORMAT(NOW(), '%Y-%m')")->fetch_assoc();

// Room occupancy from view
$occupancy = $conn->query("SELECT AVG(total_nights_booked) as avg_occupancy FROM v_room_occupancy")->fetch_assoc();
```

### 7. **New Features to Implement**

#### A. Role-Based Access Control
```php
// Add to auth_check.php
function checkPermission($required_role) {
    $role_hierarchy = ['staff' => 1, 'manager' => 2, 'admin' => 3];
    $user_level = $role_hierarchy[$_SESSION['role']] ?? 0;
    $required_level = $role_hierarchy[$required_role] ?? 0;
    
    return $user_level >= $required_level;
}

// Usage in modules
if (!checkPermission('manager')) {
    $_SESSION['error_message'] = "Access denied. Manager privileges required.";
    header("Location: " . MODULES_URL . "dashboard/");
    exit();
}
```

#### B. Audit Logging
```php
// Add to functions.php
function logAudit($action, $table, $record_id = null, $old_values = null, $new_values = null) {
    global $conn;
    
    $user_id = $_SESSION['user_id'];
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    
    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    
    $old_json = $old_values ? json_encode($old_values) : null;
    $new_json = $new_values ? json_encode($new_values) : null;
    
    $stmt->bind_param("ississss", $user_id, $action, $table, $record_id, $old_json, $new_json, $ip, $user_agent);
    $stmt->execute();
}

// Usage
logAudit('UPDATE', 'rooms', $room_id, $old_room_data, $new_room_data);
```

#### C. Service Management
```php
// New module structure
/admin/modules/services/
    ├── index.php     // List services
    ├── add.php       // Add service
    ├── requests.php  // Manage service requests
    └── process.php   // Process requests
```

### 8. **Security Enhancements**

#### A. Login Attempt Limiting
```php
// Add to login.php before authentication
$stmt = $conn->prepare("SELECT COUNT(*) as attempts FROM login_attempts WHERE email = ? AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

if ($result['attempts'] >= 5) {
    $errors[] = "Account temporarily locked due to multiple failed login attempts.";
    // Don't process login
}
```

#### B. Session Security
```php
// Add to auth_check.php
// Regenerate session ID periodically
if (!isset($_SESSION['last_regeneration'])) {
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 300) { // 5 minutes
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}
```

### 9. **Settings Management**
```php
// Create settings helper
function getSetting($key, $default = null) {
    global $conn;
    $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        return $row['setting_value'];
    }
    return $default;
}

// Usage
$tax_rate = getSetting('tax_rate', 12);
$hotel_name = getSetting('hotel_name', 'Hotel Management System');
```

## Migration Steps

1. **Backup Current Database**
   ```bash
   mysqldump -u root -p user_system > backup_user_system.sql
   ```

2. **Create New Database**
   ```bash
   mysql -u root -p < hotel_management_system.sql
   ```

3. **Migrate Existing Data**
   ```sql
   -- Migrate users
   INSERT INTO hotel_management_system.users (username, email, password, gender, created_at)
   SELECT username, email, password, gender, created_at 
   FROM user_system.profile;

   -- Migrate other tables similarly
   ```

4. **Update Configuration Files**
   - Change database name in `database.php`
   - Update all table references in queries

5. **Test All Modules**
   - Test authentication
   - Test CRUD operations
   - Verify foreign key constraints
   - Check triggers are working

6. **Deploy Updates**
   - Update production database
   - Deploy code changes
   - Monitor for errors

## Post-Migration Tasks

1. **Set up automated backups**
2. **Configure user roles and permissions**
3. **Import system settings**
4. **Test all payment gateways**
5. **Verify reporting accuracy**
6. **Train staff on new features**

## Rollback Plan

If migration fails:
1. Restore from backup: `mysql -u root -p user_system < backup_user_system.sql`
2. Revert code changes
3. Investigate issues before retry

## Support

For issues during migration:
- Check error logs in `/logs/`
- Verify foreign key constraints
- Ensure proper permissions on database user
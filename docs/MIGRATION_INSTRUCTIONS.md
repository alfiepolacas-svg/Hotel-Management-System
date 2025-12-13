# Migration Instructions: From user_system to hotel_management_system

## Quick Migration Steps

### 1. Create the New Database
Run the hotel_management_system.sql file in phpMyAdmin or command line:
```bash
mysql -u root -p < hotel_management_system.sql
```

### 2. Update Registration and Login Files

Since the hotel_management_system.sql already has the correct `users` table structure with all needed fields (first_name, last_name, phone, role), you only need to:

#### Option A: Update Existing Files (Recommended for New Installation)
1. Change database name in `/admin/config/database.php`:
   ```php
   $db_name = "hotel_management_system"; // was "user_system"
   ```

2. Update table name in `/admin/auth/register.php` line 101:
   ```php
   $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
   ```
   
3. Update table name in `/admin/auth/register.php` line 114:
   ```php
   $stmt = $conn->prepare("INSERT INTO users (username, first_name, last_name, email, phone, password, role, gender, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
   ```

4. Update table name in `/admin/auth/login.php` line 73:
   ```php
   $stmt = $conn->prepare("SELECT id, username, first_name, last_name, email, phone, password, role, gender, profile_picture FROM users WHERE email = ?");
   ```

#### Option B: Keep Both Databases (For Existing System)
If you want to keep the old system running while testing the new one:
1. Use `database_new.php` for new system
2. Keep original files unchanged
3. Create separate auth files for new system

### 3. Test the System

1. Access registration page: `http://localhost/3rd requirements/admin/auth/register.php`
2. Create a new account with:
   - First Name & Last Name
   - Username
   - Email
   - Phone
   - Password
   - Role selection
   - Accept terms

3. Login with the created account

### 4. Default Admin Account
The hotel_management_system already includes a default admin:
- Email: admin@hotel.com
- Password: admin123
- Role: admin

### 5. Important Notes

- The `users` table in hotel_management_system.sql already has all required fields
- Gender field is included but set to 'Other' by default from registration
- All indexes and constraints are properly set up
- The system supports roles: admin, manager, staff

### 6. Verification Queries

Run these queries to verify the setup:
```sql
-- Check users table structure
DESCRIBE hotel_management_system.users;

-- View existing users
SELECT id, username, first_name, last_name, email, role FROM hotel_management_system.users;

-- Check if admin exists
SELECT * FROM hotel_management_system.users WHERE role = 'admin';
```

### 7. Troubleshooting

If you get errors:
1. Check database exists: `SHOW DATABASES;`
2. Check table exists: `SHOW TABLES FROM hotel_management_system;`
3. Verify connection settings in database.php
4. Check PHP error logs for detailed messages
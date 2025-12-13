# Root Directory Cleanup Plan

## 🔍 Analysis Results

### Duplicate Files Found
The following files exist in both root and admin directories:

#### PHP Files (Already copied to admin/)
- ✅ `index.php` → `admin/auth/login.php`
- ✅ `register.php` → `admin/auth/register.php`
- ✅ `logout.php` → `admin/auth/logout.php`
- ✅ `Dashboard.php` → `admin/modules/dashboard/index.php`
- ✅ `rooms.php` → `admin/modules/rooms/index.php`
- ✅ `reservations.php` → `admin/modules/reservations/index.php`
- ✅ `profile.php` → `admin/modules/profile/index.php`
- ❌ `guests.php` → Empty file (1 line)
- ❌ `payments.php` → Empty file (1 line)
- ❌ `reports.php` → Empty file (1 line)

#### Assets (Already copied to admin/assets/)
- ✅ `styles/*` → `admin/assets/css/*`
- ✅ `script/*` → `admin/assets/js/*`
- ✅ `image.jpg` → `admin/assets/images/`
- ✅ `my photo.jpg` → `admin/assets/images/`

#### Configuration
- ⚠️ `config.php` → Replaced by `admin/config/database.php`

## 🗑️ Files to Remove from Root

### 1. **Duplicate PHP Files** (Safe to remove)
```bash
# These are now in admin folder
- Dashboard.php
- index.php
- register.php
- logout.php
- rooms.php
- reservations.php
- profile.php
- guests.php (empty)
- payments.php (empty)
- reports.php (empty)
```

### 2. **Duplicate Assets** (Safe to remove)
```bash
# Remove entire directories
- styles/
- script/
- image.jpg
- my photo.jpg
```

### 3. **Old Configuration** (Remove after verification)
```bash
- config.php (replaced by admin/config/database.php)
```

## 📁 Files to Keep in Root

### 1. **Database Script**
```bash
- Hotel.sql (Important for database setup)
```

### 2. **User Uploads** (Contains actual data)
```bash
- uploads/profiles/*.jpg (Move to admin/uploads/profiles/)
```

### 3. **Admin Folder**
```bash
- admin/ (This is our new organized structure)
```

## 🚀 Recommended Actions

### Step 1: Backup First
```bash
# Create a backup of the root directory
cp -r "/mnt/c/xampp/htdocs/3rd requirements" "/mnt/c/xampp/htdocs/3rd requirements_backup"
```

### Step 2: Move User Uploads
```bash
# Move existing profile pictures to admin folder
mv uploads/profiles/*.jpg admin/uploads/profiles/
```

### Step 3: Remove Duplicates
```bash
# Remove duplicate PHP files
rm Dashboard.php index.php register.php logout.php rooms.php 
rm reservations.php profile.php guests.php payments.php reports.php

# Remove old config
rm config.php

# Remove duplicate assets
rm -rf styles/ script/
rm image.jpg "my photo.jpg"

# Remove old uploads directory (after moving files)
rm -rf uploads/
```

### Step 4: Create Root Index
Create a new `index.php` in root that redirects to admin:
```php
<?php
// Redirect to admin panel
header("Location: admin/");
exit();
?>
```

## 📋 Final Root Structure

After cleanup, your root directory should look like:
```
3rd requirements/
├── admin/          # Main application directory
├── Hotel.sql       # Database setup script
├── index.php       # Simple redirect to admin/
├── CLEANUP_PLAN.md # This file (can be removed later)
└── .htaccess       # (Optional) For security and URL rewriting
```

## 🔒 Additional Recommendations

### 1. Create .htaccess for Security
```apache
# Prevent directory listing
Options -Indexes

# Protect sensitive files
<FilesMatch "\.(sql|log|md)$">
    Order allow,deny
    Deny from all
</FilesMatch>

# Redirect to admin
RewriteEngine On
RewriteRule ^$ admin/ [L]
```

### 2. Move Hotel.sql Outside Web Root
For security, consider moving `Hotel.sql` to a location outside the web root or into a protected directory.

### 3. Create a Public Entry Point
Consider creating a separate public-facing website in the root, with admin as a subdirectory.

## ⚡ Quick Cleanup Commands

Run these commands in sequence:
```bash
# 1. Move profile uploads
mv uploads/profiles/*.jpg admin/uploads/profiles/

# 2. Remove all duplicates at once
rm -f Dashboard.php index.php register.php logout.php rooms.php \
      reservations.php profile.php guests.php payments.php reports.php \
      config.php image.jpg "my photo.jpg"

# 3. Remove duplicate directories
rm -rf styles/ script/ uploads/

# 4. Create redirect index
echo '<?php header("Location: admin/"); exit(); ?>' > index.php
```

## ✅ Benefits After Cleanup

1. **No Duplicate Files**: Single source of truth
2. **Clear Structure**: Everything organized in admin/
3. **Better Security**: Sensitive files in protected directories
4. **Easier Maintenance**: Know exactly where everything is
5. **Professional Setup**: Follows industry standards
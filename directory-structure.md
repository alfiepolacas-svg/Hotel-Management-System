# Hotel Management System - Directory Structure

## 📁 Complete File Organization

```
hotel-management-system/
│
├── 📄 README.md                           # Project documentation
├── 🏠 index.php                          # Root index (redirects to admin)
├── 🧭 system-navigation.php              # System navigation hub
├── 📋 directory-structure.md             # This file
│
├── 🏢 admin/                              # Main Admin Application
│   ├── 📄 README.md                      # Admin documentation
│   ├── 🏠 index.php                      # Admin dashboard entry
│   ├── 💾 download_backup.php            # Backup download handler
│   │
│   ├── 🎨 assets/                        # Static Assets
│   │   ├── css/                          # Stylesheets
│   │   │   ├── dashboard.css
│   │   │   ├── flat-design-system.css    # Main design system
│   │   │   ├── flat-sidebar.css          # Sidebar styling
│   │   │   ├── logout.css
│   │   │   ├── profile.css
│   │   │   ├── reservations.css
│   │   │   ├── rooms.css
│   │   │   ├── sidebar-enhanced.css
│   │   │   └── sidebar.css
│   │   ├── 🖼️ images/                    # Images and logos
│   │   │   ├── image.jpg
│   │   │   ├── logo.svg                  # Main system logo
│   │   │   └── my photo.jpg
│   │   └── 🎬 js/                        # JavaScript files
│   │       ├── animations.js
│   │       ├── navigation.js
│   │       ├── reservations.js
│   │       └── rooms.js
│   │
│   ├── 🔐 auth/                          # Authentication System
│   │   ├── login.php                     # User login
│   │   ├── logout.php                    # User logout
│   │   └── register.php                  # User registration
│   │
│   ├── 💾 cache/                         # System Cache
│   │   └── settings.json                 # Cached settings
│   │
│   ├── ⚙️ config/                        # Configuration Files
│   │   ├── constants.php                 # System constants
│   │   ├── database.php                  # Database configuration
│   │   ├── database_new.php              # Alternative DB config
│   │   └── navigation.php                # Navigation structure
│   │
│   ├── 🔧 includes/                      # Common Includes
│   │   ├── auth_check.php                # Authentication check
│   │   ├── footer.php                    # Page footer
│   │   ├── functions.php                 # Common functions
│   │   ├── header.php                    # Page header
│   │   └── sidebar.php                   # Navigation sidebar
│   │
│   ├── 📦 modules/                       # Feature Modules
│   │   ├── 📊 dashboard/                 # System Dashboard
│   │   │   └── index.php
│   │   ├── 🛏️ rooms/                     # Room Management
│   │   │   └── index.php
│   │   ├── 🏷️ room-types/                # Room Type Management
│   │   │   ├── add.php
│   │   │   └── index.php
│   │   ├── 🛎️ amenities/                 # Hotel Amenities
│   │   │   └── index.php
│   │   ├── 📋 reservations/              # Booking Management
│   │   │   └── index.php
│   │   ├── 🚪 check-in-out/              # Check-in/Check-out
│   │   │   └── index.php
│   │   ├── 📅 calendar/                  # Booking Calendar
│   │   │   └── index.php
│   │   ├── 👥 guests/                    # Guest Management
│   │   │   ├── add.php
│   │   │   └── index.php
│   │   ├── ⭐ vip-guests/                # VIP Guest Management
│   │   │   └── index.php
│   │   ├── 📈 guest-history/             # Guest Activity History
│   │   │   └── index.php
│   │   ├── 💳 payments/                  # Payment Management
│   │   │   ├── add.php
│   │   │   └── index.php
│   │   ├── 🧾 invoices/                  # Invoice Management
│   │   │   └── index.php
│   │   ├── 🔄 refunds/                   # Refund Management
│   │   │   └── index.php
│   │   ├── 📊 reports/                   # Business Reports
│   │   │   └── index.php
│   │   ├── 👤 profile/                   # User Profile
│   │   │   └── index.php
│   │   └── ⚙️ settings/                  # System Settings
│   │       ├── general/                  # General Settings
│   │       │   └── index.php
│   │       ├── users/                    # User Management
│   │       │   └── index.php
│   │       └── backup/                   # Backup & Restore
│   │           └── index.php
│   │
│   └── 📤 uploads/                       # User Uploads
│       └── profiles/                     # Profile pictures
│           └── profile_1_1765600972.jpg
│
├── 💾 backups/                           # Database Backups
│   └── (backup files will be stored here)
│
├── 🗄️ cache/                             # System Cache Files
│   └── (temporary cache files)
│
├── 🗃️ database/                          # Database Management
│   ├── migrations/                       # Database Migration Scripts
│   │   ├── add_amenities_tables.php
│   │   ├── add_checkin_checkout_columns.php
│   │   ├── add_invoices_table.php
│   │   ├── add_refunds_table.php
│   │   ├── add_sample_data.php
│   │   ├── add_settings_table.php
│   │   ├── add_user_preferences_table.php
│   │   ├── create_basic_settings_table.php
│   │   └── create_complete_settings_table.php
│   ├── samples/                          # Sample Data Files
│   │   └── (sample data scripts)
│   └── schema/                           # Database Schema Files
│       ├── create_user_preferences.sql
│       └── hotel_management_system.sql
│
├── 📚 docs/                              # Project Documentation
│   ├── CLEANUP_PLAN.md                   # System cleanup plan
│   ├── CURRENT_ANALYSIS.md               # Current system analysis
│   ├── DATABASE_MIGRATION_GUIDE.md       # Database migration guide
│   └── MIGRATION_INSTRUCTIONS.md         # Migration instructions
│
├── 📝 logs/                              # System Logs
│   └── (log files will be stored here)
│
├── 🔧 scripts/                           # Utility Scripts
│   ├── database/                         # Database Utilities
│   │   ├── check_database.php
│   │   ├── check_fk_constraints.php
│   │   ├── check_invoice_schema.php
│   │   ├── check_refund_schema.php
│   │   ├── check_room_schema.php
│   │   ├── check_schema.php
│   │   ├── check_settings_schema.php
│   │   ├── check_settings_table_structure.php
│   │   ├── import_database.bat
│   │   └── setup_database.bat
│   └── utilities/                        # General Utilities
│       └── update_module_icons.php
│
└── 🧪 tests/                             # Test Suite
    ├── README.md                         # Test documentation
    ├── ui/                               # UI and Frontend Tests
    │   ├── test-buttons.html             # Button hover state testing
    │   └── debug_layout.html             # Sidebar layout debugging
    ├── database/                         # Database Tests
    │   └── test_columns.php              # Column structure validation
    └── unit/                             # Unit Tests (future)
```

## 📊 Directory Summary

| Directory | Purpose | File Count |
|-----------|---------|------------|
| `/admin/` | Main application | ~40 files |
| `/database/` | Database management | ~12 files |
| `/docs/` | Documentation | 4 files |
| `/scripts/` | Utility scripts | ~12 files |
| `/backups/` | Database backups | Variable |
| `/cache/` | System cache | Variable |
| `/logs/` | System logs | Variable |

## 🎯 Key Benefits of This Structure

### ✅ **Organization**
- Clear separation of concerns
- Logical grouping of related files
- Easy navigation and maintenance

### ✅ **Development**
- Dedicated folders for scripts and utilities
- Separated database operations
- Centralized documentation

### ✅ **Maintenance**
- Easy backup and restore
- Organized log management
- Clear migration path

### ✅ **Security**
- Sensitive files properly organized
- Clear access patterns
- Separated configuration files

## 🚀 Quick Navigation

- **Main System**: `/admin/`
- **Database Setup**: `/database/migrations/`
- **Documentation**: `/docs/`
- **Utilities**: `/scripts/`
- **System Navigation**: `/system-navigation.php`

---

*This structure provides a professional, maintainable codebase for the Hotel Management System.*
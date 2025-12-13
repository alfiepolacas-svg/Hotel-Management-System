# Hotel Management System

A comprehensive hotel management system built with PHP and MySQL, featuring modern design and full functionality for hotel operations.

## 📁 Project Structure

```
hotel-management-system/
├── admin/                          # Main admin application
│   ├── assets/                     # Static assets (CSS, JS, images)
│   ├── auth/                       # Authentication system
│   ├── config/                     # Configuration files
│   ├── includes/                   # Common includes and functions
│   ├── modules/                    # Feature modules
│   └── uploads/                    # User uploaded files
├── backups/                        # Database backups
├── cache/                          # System cache files
├── database/                       # Database related files
│   ├── migrations/                 # Database migration scripts
│   ├── schema/                     # Database schema files
│   └── samples/                    # Sample data files
├── docs/                           # Project documentation
├── logs/                           # System logs
└── scripts/                        # Utility scripts
    ├── database/                   # Database utility scripts
    └── utilities/                  # General utility scripts
```

## 🚀 Quick Start

1. **Database Setup**: Run the main schema file
   ```
   Import: database/schema/hotel_management_system.sql
   ```

2. **Settings Setup**: Create settings table
   ```
   Run: database/migrations/create_complete_settings_table.php
   ```

3. **User Preferences**: Add user preferences support
   ```
   Run: database/migrations/add_user_preferences_table.php
   ```

4. **Access System**: Navigate to admin panel
   ```
   URL: /admin/
   ```

## 📋 Main Features

### 🏨 **Hotel Management**
- **Rooms Management** - Room inventory and availability
- **Room Types** - Categories, pricing, and configurations
- **Amenities** - Hotel services and facilities

### 📅 **Booking System**
- **Reservations** - Guest booking management
- **Check-In/Out** - Guest arrival and departure processing
- **Calendar** - Visual booking overview

### 👥 **Customer Management**
- **Guests** - Customer profiles and information
- **VIP Guests** - Premium customer management
- **Guest History** - Activity and booking timeline

### 💰 **Financial Management**
- **Payments** - Transaction processing
- **Invoices** - Billing and invoicing system
- **Refunds** - Payment reversals and cancellations

### 📊 **Analytics & Reports**
- **Dashboard** - Key metrics and overview
- **Business Reports** - Comprehensive analytics

### ⚙️ **System Administration**
- **General Settings** - Hotel configuration
- **User Management** - Staff accounts and roles
- **Backup & Restore** - Data management and security

## 🛠️ Technical Details

- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Backend**: PHP 7.4+
- **Database**: MySQL/MariaDB
- **Architecture**: MVC-inspired modular structure
- **Security**: CSRF protection, input sanitization, role-based access

## 📁 Key Directories

### `/admin/modules/`
Contains all feature modules:
- `dashboard/` - System overview and analytics
- `rooms/` - Room management
- `reservations/` - Booking system
- `guests/` - Customer management
- `payments/` - Financial transactions
- `reports/` - Analytics and reporting
- `settings/` - System configuration

### `/database/`
Database related files:
- `schema/` - Database structure files
- `migrations/` - Database update scripts
- `samples/` - Sample data for testing

### `/scripts/`
Utility and maintenance scripts:
- `database/` - Database utilities and checks
- `utilities/` - General purpose scripts

## 🔧 Maintenance

### Database Backups
Automated backup system available in:
```
Admin Panel > Settings > Backup & Restore
```

### User Management
Manage system users and roles:
```
Admin Panel > Settings > User Management
```

### System Settings
Configure hotel operations:
```
Admin Panel > Settings > General Settings
```

## 📝 Documentation

Additional documentation available in `/docs/`:
- Database migration guide
- Cleanup and maintenance plans
- Development analysis and notes

## 🎨 Design System

The system uses a modern flat design with:
- Consistent iconography throughout
- Responsive layouts for all devices
- Professional color scheme
- Intuitive navigation structure

## 🔐 Security Features

- CSRF token protection on all forms
- Input validation and sanitization
- Session management and timeouts
- Role-based access control
- Secure file upload handling

---

**Hotel Management System** - Professional hotel operations management platform.
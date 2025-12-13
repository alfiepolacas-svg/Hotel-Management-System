# Hotel Management System - Admin Panel Structure

## Folder Organization

```
admin/
├── auth/                    # Authentication related files
│   ├── login.php           # Login page
│   ├── register.php        # Registration page
│   └── logout.php          # Logout handler
│
├── modules/                # Core application modules
│   ├── dashboard/         
│   │   └── index.php      # Dashboard main page
│   ├── rooms/
│   │   └── index.php      # Rooms management
│   ├── reservations/
│   │   └── index.php      # Reservations management
│   ├── guests/
│   │   └── index.php      # Guests management
│   ├── payments/
│   │   └── index.php      # Payments management
│   ├── reports/
│   │   └── index.php      # Reports and analytics
│   └── profile/
│       └── index.php      # User profile management
│
├── includes/              # Reusable components
│   ├── header.php        # Common header
│   ├── sidebar.php       # Navigation sidebar
│   ├── footer.php        # Common footer
│   └── auth_check.php    # Authentication middleware
│
├── config/               # Configuration files
│   ├── database.php     # Database configuration
│   └── constants.php    # Application constants
│
├── assets/              # Static resources
│   ├── css/            # Stylesheets
│   ├── js/             # JavaScript files
│   └── images/         # Images and icons
│
├── uploads/            # User uploaded files
│   └── profiles/       # Profile pictures
│
└── index.php          # Admin panel entry point
```

## Benefits of This Structure

1. **Modular Organization**: Each feature has its own directory
2. **Separation of Concerns**: Clear separation between auth, modules, and assets
3. **Reusability**: Common components in includes directory
4. **Security**: Config files separated from public access
5. **Scalability**: Easy to add new modules
6. **Maintainability**: Clear file organization
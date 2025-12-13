<?php
/**
 * Hotel Management System - Navigation Hub
 * 
 * Quick access to all system components and utilities
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Management System - Navigation Hub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem;
            color: #333;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            color: white;
            margin-bottom: 3rem;
        }
        
        .header h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        
        .card-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .card-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .card h3 {
            font-size: 1.3rem;
            font-weight: 600;
            color: #333;
        }
        
        .card p {
            color: #666;
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }
        
        .links {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .link {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            text-decoration: none;
            color: #333;
            font-weight: 500;
            transition: background 0.3s ease;
        }
        
        .link:hover {
            background: #e9ecef;
        }
        
        .link i {
            width: 20px;
            color: #667eea;
        }
        
        .footer {
            text-align: center;
            color: white;
            opacity: 0.8;
        }
        
        .footer a {
            color: white;
            text-decoration: none;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-hotel"></i> Hotel Management System</h1>
            <p>Professional Hotel Operations Platform - Navigation Hub</p>
        </div>
        
        <div class="grid">
            <!-- Main Application -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-home"></i>
                    </div>
                    <h3>Main Application</h3>
                </div>
                <p>Access the main hotel management system with all features and modules.</p>
                <div class="links">
                    <a href="admin/" class="link">
                        <i class="fas fa-chart-pie"></i>
                        Admin Dashboard
                    </a>
                    <a href="admin/auth/login.php" class="link">
                        <i class="fas fa-sign-in-alt"></i>
                        Login Portal
                    </a>
                    <a href="admin/auth/register.php" class="link">
                        <i class="fas fa-user-plus"></i>
                        Register Account
                    </a>
                </div>
            </div>
            
            <!-- Database Management -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-database"></i>
                    </div>
                    <h3>Database Setup</h3>
                </div>
                <p>Initialize and manage the hotel management database system.</p>
                <div class="links">
                    <a href="database/migrations/create_complete_settings_table.php" class="link">
                        <i class="fas fa-cog"></i>
                        Setup Settings Table
                    </a>
                    <a href="database/migrations/add_user_preferences_table.php" class="link">
                        <i class="fas fa-user-cog"></i>
                        User Preferences Setup
                    </a>
                    <a href="scripts/database/check_database.php" class="link">
                        <i class="fas fa-search"></i>
                        Check Database Status
                    </a>
                </div>
            </div>
            
            <!-- System Utilities -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-tools"></i>
                    </div>
                    <h3>System Utilities</h3>
                </div>
                <p>Utility scripts for maintenance and system management.</p>
                <div class="links">
                    <a href="scripts/utilities/update_module_icons.php" class="link">
                        <i class="fas fa-icons"></i>
                        Update Module Icons
                    </a>
                    <a href="scripts/database/check_schema.php" class="link">
                        <i class="fas fa-clipboard-check"></i>
                        Validate Database Schema
                    </a>
                    <a href="backups/" class="link">
                        <i class="fas fa-archive"></i>
                        View Backups
                    </a>
                </div>
            </div>
            
            <!-- Documentation -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <h3>Documentation</h3>
                </div>
                <p>Project documentation, guides, and reference materials.</p>
                <div class="links">
                    <a href="docs/DATABASE_MIGRATION_GUIDE.md" class="link">
                        <i class="fas fa-migration"></i>
                        Database Migration Guide
                    </a>
                    <a href="docs/CLEANUP_PLAN.md" class="link">
                        <i class="fas fa-broom"></i>
                        Cleanup Plan
                    </a>
                    <a href="docs/CURRENT_ANALYSIS.md" class="link">
                        <i class="fas fa-chart-bar"></i>
                        System Analysis
                    </a>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <h3>Quick Actions</h3>
                </div>
                <p>Common development and maintenance tasks.</p>
                <div class="links">
                    <a href="admin/modules/settings/general/" class="link">
                        <i class="fas fa-sliders-h"></i>
                        Configure Settings
                    </a>
                    <a href="admin/modules/settings/backup/" class="link">
                        <i class="fas fa-hdd"></i>
                        Backup & Restore
                    </a>
                    <a href="admin/modules/settings/users/" class="link">
                        <i class="fas fa-users-cog"></i>
                        Manage Users
                    </a>
                </div>
            </div>
            
            <!-- Development -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon">
                        <i class="fas fa-code"></i>
                    </div>
                    <h3>Development Tools</h3>
                </div>
                <p>Development utilities and debugging tools.</p>
                <div class="links">
                    <a href="scripts/utilities/debug_layout.html" class="link">
                        <i class="fas fa-bug"></i>
                        Layout Debugger
                    </a>
                    <a href="admin/cache/" class="link">
                        <i class="fas fa-memory"></i>
                        View Cache
                    </a>
                    <a href="logs/" class="link">
                        <i class="fas fa-file-alt"></i>
                        System Logs
                    </a>
                </div>
            </div>
        </div>
        
        <div class="footer">
            <p>Hotel Management System &copy; <?php echo date('Y'); ?> | 
            <a href="README.md">Documentation</a> | 
            <a href="admin/">Access System</a></p>
        </div>
    </div>
</body>
</html>
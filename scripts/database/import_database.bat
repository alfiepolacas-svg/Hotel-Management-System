@echo off
echo Creating and importing Hotel Management System database...
echo.

cd /d C:\xampp\mysql\bin

echo Step 1: Creating database...
mysql -u root -e "CREATE DATABASE IF NOT EXISTS hotel_management_system;"

echo.
echo Step 2: Importing tables...
mysql -u root hotel_management_system < "C:\xampp\htdocs\3rd requirements\hotel_management_system.sql"

echo.
echo Database import complete!
echo.
echo You can now login at: http://localhost/3rd requirements/admin/auth/login.php
echo Default credentials:
echo   Email: admin@hotel.com
echo   Password: admin123
echo.
pause
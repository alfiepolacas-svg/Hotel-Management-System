@echo off
echo Setting up Hotel Management System Database...
echo.

REM Change to the current directory
cd /d "%~dp0"

echo Creating database and tables...
mysql -u root -e "SOURCE hotel_management_system.sql;"

if %ERRORLEVEL% NEQ 0 (
    echo.
    echo Error: Failed to create database. 
    echo Make sure MySQL is running and you have the correct permissions.
    echo.
    echo If you have a password, use: mysql -u root -p ^< hotel_management_system.sql
    pause
    exit /b 1
)

echo.
echo Database setup completed successfully!
echo.
echo Default Admin Credentials:
echo Email: admin@hotel.com
echo Password: admin123
echo.
pause
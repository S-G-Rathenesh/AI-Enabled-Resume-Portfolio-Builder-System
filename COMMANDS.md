# 🛠️ Common Commands & Scripts

Quick reference for commonly used commands in Build-it Resume & Portfolio Builder.

## Table of Contents
- [Installation Commands](#installation-commands)
- [Database Commands](#database-commands)
- [Composer Commands](#composer-commands)
- [Git Commands](#git-commands)
- [Server Commands](#server-commands)
- [Maintenance Commands](#maintenance-commands)
- [Troubleshooting Commands](#troubleshooting-commands)

---

## Installation Commands

### Windows (XAMPP)

**Quick Setup:**
```batch
# Run automated setup
setup.bat
```

**Manual Setup:**
```batch
# Navigate to project
cd C:\xampp\htdocs\resume_builder

# Install dependencies
composer install

# Create database
mysql -u root -p
CREATE DATABASE resume_builder;
EXIT;

# Import schema
mysql -u root -p resume_builder < database\schema.sql
```

### Linux (LAMP)

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install required packages
sudo apt install apache2 mysql-server php php-mysql php-mbstring php-xml php-zip php-gd php-curl composer -y

# Clone repository
cd /var/www/html
sudo git clone https://github.com/yourusername/resume_builder.git
cd resume_builder

# Install dependencies
composer install

# Set permissions
sudo chown -R www-data:www-data .
sudo chmod -R 755 .
sudo chmod -R 775 uploads generated_resumes generated_portfolios logs

# Create database
sudo mysql -u root -p
CREATE DATABASE resume_builder;
EXIT;

# Import schema
mysql -u resume_user -p resume_builder < database/schema.sql
```

---

## Database Commands

### Create Database
```sql
CREATE DATABASE IF NOT EXISTS `resume_builder` 
  CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci;
```

### Create User
```sql
CREATE USER 'resume_user'@'localhost' IDENTIFIED BY 'your_password';
GRANT ALL PRIVILEGES ON resume_builder.* TO 'resume_user'@'localhost';
FLUSH PRIVILEGES;
```

### Import Schema
```bash
# Windows
mysql -u root -p resume_builder < database\schema.sql

# Linux/Mac
mysql -u root -p resume_builder < database/schema.sql
```

### Apply Migrations
```bash
# Apply all migrations
mysql -u root -p resume_builder < database/migrations/add_user_meta.sql
mysql -u root -p resume_builder < database/migrations/portfolio_schema.sql
```

### Backup Database
```bash
# Windows
mysqldump -u root -p resume_builder > backup_%date:~-4,4%%date:~-10,2%%date:~-7,2%.sql

# Linux/Mac
mysqldump -u root -p resume_builder > backup_$(date +%Y%m%d).sql
```

### Restore Database
```bash
mysql -u root -p resume_builder < backup_20251216.sql
```

### View Tables
```sql
USE resume_builder;
SHOW TABLES;
```

### Reset Database
```sql
DROP DATABASE IF EXISTS resume_builder;
CREATE DATABASE resume_builder CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE resume_builder;
SOURCE database/schema.sql;
```

---

## Composer Commands

### Install Dependencies
```bash
# Production
composer install --no-dev --optimize-autoloader

# Development
composer install
```

### Update Dependencies
```bash
# Update all
composer update

# Update specific package
composer update dompdf/dompdf
```

### Add New Package
```bash
composer require vendor/package
```

### Remove Package
```bash
composer remove vendor/package
```

### Check for Updates
```bash
composer outdated
```

### Validate composer.json
```bash
composer validate
```

### Dump Autoload
```bash
composer dump-autoload -o
```

### Clear Cache
```bash
composer clear-cache
```

---

## Git Commands

### Initial Setup
```bash
# Initialize repository
git init

# Add remote
git remote add origin https://github.com/yourusername/resume_builder.git

# Set branch to main
git branch -M main
```

### Basic Workflow
```bash
# Check status
git status

# Add files
git add .

# Commit changes
git commit -m "Your commit message"

# Push to GitHub
git push origin main

# Pull latest changes
git pull origin main
```

### Branching
```bash
# Create new branch
git checkout -b feature/new-feature

# Switch branch
git checkout main

# List branches
git branch -a

# Delete branch
git branch -d feature/old-feature

# Push branch to remote
git push origin feature/new-feature
```

### Tagging (Releases)
```bash
# Create tag
git tag -a v1.0.0 -m "Version 1.0.0"

# Push tag
git push origin v1.0.0

# List tags
git tag -l

# Delete tag
git tag -d v1.0.0
git push origin :refs/tags/v1.0.0
```

### Undoing Changes
```bash
# Discard changes in working directory
git checkout -- filename.php

# Unstage file
git reset HEAD filename.php

# Undo last commit (keep changes)
git reset --soft HEAD~1

# Undo last commit (discard changes)
git reset --hard HEAD~1
```

### View History
```bash
# View commit history
git log

# View compact history
git log --oneline

# View file history
git log --follow filename.php

# View changes
git diff
```

---

## Server Commands

### XAMPP (Windows)

**Start Services:**
```batch
# Via Control Panel
C:\xampp\xampp-control.exe

# Via Command Line
C:\xampp\apache\bin\httpd.exe
C:\xampp\mysql\bin\mysqld.exe
```

**Stop Services:**
```batch
# Via Control Panel - Click Stop buttons

# Via Command Line (taskkill)
taskkill /F /IM httpd.exe
taskkill /F /IM mysqld.exe
```

**Restart Apache:**
```batch
net stop Apache2.4
net start Apache2.4
```

**View Apache Logs:**
```batch
type C:\xampp\apache\logs\error.log
```

### Linux (Apache)

**Manage Apache:**
```bash
# Start
sudo systemctl start apache2

# Stop
sudo systemctl stop apache2

# Restart
sudo systemctl restart apache2

# Status
sudo systemctl status apache2

# Enable on boot
sudo systemctl enable apache2
```

**Manage MySQL:**
```bash
# Start
sudo systemctl start mysql

# Stop
sudo systemctl stop mysql

# Restart
sudo systemctl restart mysql

# Status
sudo systemctl status mysql
```

**View Logs:**
```bash
# Apache error log
sudo tail -f /var/log/apache2/error.log

# Apache access log
sudo tail -f /var/log/apache2/access.log

# MySQL error log
sudo tail -f /var/log/mysql/error.log
```

---

## Maintenance Commands

### Clear Application Logs
```bash
# Windows
del /F /Q logs\*.log

# Linux/Mac
rm -f logs/*.log
```

### Clean Upload Directory
```bash
# Windows (careful!)
rmdir /S /Q uploads\tmp
mkdir uploads\tmp

# Linux/Mac
rm -rf uploads/tmp/*
```

### Clear Generated Files
```bash
# Windows
del /F /Q generated_resumes\*
del /F /Q generated_portfolios\*

# Linux/Mac
rm -f generated_resumes/*
rm -f generated_portfolios/*
```

### Check Disk Space
```bash
# Windows
dir /s

# Linux/Mac
du -sh *
```

### Find Large Files
```bash
# Windows
forfiles /S /C "cmd /c if @fsize GEQ 10485760 echo @path @fsize"

# Linux/Mac
find . -type f -size +10M -exec ls -lh {} \;
```

---

## Troubleshooting Commands

### PHP Diagnostics
```bash
# Check PHP version
php --version

# Check PHP configuration
php --ini

# Test PHP syntax
php -l filename.php

# Run PHP file
php filename.php

# Check loaded extensions
php -m
```

### MySQL Diagnostics
```bash
# Check MySQL version
mysql --version

# Test MySQL connection
mysql -u root -p -e "SELECT 1;"

# Check MySQL status
mysqladmin -u root -p status

# Show MySQL processes
mysql -u root -p -e "SHOW PROCESSLIST;"

# Check database size
mysql -u root -p -e "SELECT table_schema AS 'Database', 
  ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'Size (MB)' 
  FROM information_schema.TABLES 
  GROUP BY table_schema;"
```

### Apache Diagnostics
```bash
# Test Apache configuration
apache2ctl -t

# Check Apache modules
apache2ctl -M

# Check Apache version
apache2 -v
```

### Network Diagnostics
```bash
# Check if port is in use (Windows)
netstat -ano | findstr :80
netstat -ano | findstr :3306

# Check if port is in use (Linux)
sudo netstat -tulpn | grep :80
sudo netstat -tulpn | grep :3306

# Test localhost connection
curl http://localhost/resume_builder/
```

### File Permissions (Linux/Mac)
```bash
# Check permissions
ls -la

# Fix ownership
sudo chown -R www-data:www-data /var/www/html/resume_builder

# Fix permissions
sudo chmod -R 755 /var/www/html/resume_builder
sudo chmod -R 775 uploads generated_resumes generated_portfolios logs
```

### Error Log Viewing
```bash
# Windows - PHP errors
type C:\xampp\php\logs\php_error_log

# Windows - Apache errors
type C:\xampp\apache\logs\error.log

# Linux - PHP errors
sudo tail -f /var/log/php_errors.log

# Linux - Apache errors
sudo tail -f /var/log/apache2/error.log

# Application logs
tail -f logs/app.log
```

### Test Database Connection
```bash
# Using PHP
php -r "new PDO('mysql:host=127.0.0.1;dbname=resume_builder', 'root', '');"
```

---

## Quick Fixes

### Fix "Database connection failed"
```bash
# Check MySQL is running
mysql -u root -p -e "SELECT 1;"

# Verify credentials in config/db.php
# Check database exists
mysql -u root -p -e "SHOW DATABASES LIKE 'resume_builder';"
```

### Fix "Permission denied"
```bash
# Windows
icacls uploads /grant Everyone:F /T
icacls logs /grant Everyone:F /T

# Linux
sudo chmod -R 775 uploads logs
sudo chown -R www-data:www-data uploads logs
```

### Fix "Composer not found"
```bash
# Download and install
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

### Fix "Port 80 already in use"
```bash
# Windows - Find process
netstat -ano | findstr :80
# Then kill process
taskkill /PID <process_id> /F

# Linux
sudo lsof -i :80
sudo kill -9 <process_id>

# Or change Apache port in httpd.conf
```

---

## Environment Variables

### Set Environment Variables

**Windows (Temporary):**
```batch
set GROQ_API_KEY=your_api_key_here
```

**Windows (Permanent):**
```batch
setx GROQ_API_KEY "your_api_key_here"
```

**Linux/Mac (Temporary):**
```bash
export GROQ_API_KEY=your_api_key_here
```

**Linux/Mac (Permanent):**
```bash
# Add to ~/.bashrc or ~/.zshrc
echo 'export GROQ_API_KEY=your_api_key_here' >> ~/.bashrc
source ~/.bashrc
```

### View Environment Variables
```bash
# Windows
set

# Linux/Mac
env

# Check specific variable
echo %GROQ_API_KEY%  # Windows
echo $GROQ_API_KEY    # Linux/Mac
```

---

## Performance Optimization

### Enable PHP OPcache
```ini
; In php.ini
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=8
opcache.max_accelerated_files=4000
opcache.revalidate_freq=60
```

### Enable Gzip Compression
```apache
# In .htaccess
<IfModule mod_deflate.c>
  AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript application/javascript
</IfModule>
```

### Clear OpCache
```php
<?php
opcache_reset();
echo "OpCache cleared!";
```

---

## Helpful Scripts

### Check All Services
```batch
@echo off
echo Checking services...
php --version
echo.
composer --version
echo.
mysql --version
echo.
echo Done!
pause
```

### Backup Script
```bash
#!/bin/bash
# backup.sh
DATE=$(date +%Y%m%d_%H%M%S)
mysqldump -u root -p resume_builder > backups/db_$DATE.sql
tar -czf backups/files_$DATE.tar.gz uploads/ generated_resumes/ generated_portfolios/
echo "Backup completed: $DATE"
```

---

## Resources

- **PHP Manual:** https://www.php.net/manual/
- **MySQL Documentation:** https://dev.mysql.com/doc/
- **Composer Documentation:** https://getcomposer.org/doc/
- **Git Documentation:** https://git-scm.com/doc

---

**Last Updated:** December 16, 2025

# 📦 Installation Guide - Build-it Resume & Portfolio Builder

Complete installation instructions for all platforms.

## Table of Contents
- [Windows Installation (XAMPP)](#windows-installation-xampp)
- [Linux Installation (LAMP)](#linux-installation-lamp)
- [macOS Installation (MAMP)](#macos-installation-mamp)
- [Docker Installation](#docker-installation)
- [Troubleshooting](#troubleshooting)

---

## Windows Installation (XAMPP)

### Prerequisites

1. **Download and Install XAMPP**
   - Download: https://www.apachefriends.org/download.html
   - Version: PHP 7.4+ recommended
   - Run installer with Administrator privileges
   - Install to default location: `C:\xampp`

2. **Download and Install Composer**
   - Download: https://getcomposer.org/download/
   - Run Composer-Setup.exe
   - Follow installation wizard
   - Restart terminal after installation

3. **Verify Installations**
   ```batch
   php --version
   composer --version
   ```

### Automated Installation

1. **Clone Repository**
   ```batch
   cd C:\xampp\htdocs
   git clone https://github.com/yourusername/resume_builder.git
   cd resume_builder
   ```

2. **Run Setup Script**
   ```batch
   setup.bat
   ```

3. **Follow Prompts**
   - Enter MySQL credentials (default: root / no password)
   - Optionally configure API keys
   - Choose to launch in browser

4. **Access Application**
   ```
   http://localhost/resume_builder/
   ```

### Manual Installation

#### Step 1: Clone Repository
```batch
cd C:\xampp\htdocs
git clone https://github.com/yourusername/resume_builder.git
cd resume_builder
```

#### Step 2: Install Dependencies
```batch
composer install
```

Expected output:
```
Loading composer repositories with package information
Installing dependencies from lock file
...
Package operations: X installs, 0 updates, 0 removals
...
```

#### Step 3: Start XAMPP Services
1. Open XAMPP Control Panel
2. Start Apache
3. Start MySQL

#### Step 4: Create Database
Open phpMyAdmin (http://localhost/phpmyadmin) or use command line:

```batch
mysql -u root -p
```

Then execute:
```sql
CREATE DATABASE IF NOT EXISTS `resume_builder` 
  CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci;
```

#### Step 5: Import Database Schema
```batch
mysql -u root -p resume_builder < database\schema.sql
```

If you have a password:
```batch
mysql -u root -pYourPassword resume_builder < database\schema.sql
```

#### Step 6: Apply Migrations (if any)
```batch
mysql -u root -p resume_builder < database\migrations\add_user_meta.sql
mysql -u root -p resume_builder < database\migrations\portfolio_schema.sql
```

#### Step 7: Configure Database Connection
Edit `config/db.php`:
```php
<?php
$DB_HOST = '127.0.0.1';
$DB_NAME = 'resume_builder';
$DB_USER = 'root';
$DB_PASS = ''; // Your MySQL password
```

#### Step 8: Set Directory Permissions
```batch
icacls uploads /grant Everyone:F /T
icacls generated_resumes /grant Everyone:F /T
icacls generated_portfolios /grant Everyone:F /T
icacls logs /grant Everyone:F /T
```

#### Step 9: Configure Environment (Optional)
```batch
copy .env.example .env
notepad .env
```

Update values in .env file:
```env
DB_HOST=127.0.0.1
DB_NAME=resume_builder
DB_USER=root
DB_PASS=

GROQ_API_KEY=your_api_key_here
```

#### Step 10: Test Installation
Open browser:
```
http://localhost/resume_builder/
```

---

## Linux Installation (LAMP)

### Prerequisites

1. **Update System**
   ```bash
   sudo apt update
   sudo apt upgrade -y
   ```

2. **Install Apache**
   ```bash
   sudo apt install apache2 -y
   sudo systemctl start apache2
   sudo systemctl enable apache2
   ```

3. **Install MySQL**
   ```bash
   sudo apt install mysql-server -y
   sudo mysql_secure_installation
   ```

4. **Install PHP**
   ```bash
   sudo apt install php php-mysql php-mbstring php-xml php-zip php-gd php-curl -y
   sudo systemctl restart apache2
   ```

5. **Install Composer**
   ```bash
   curl -sS https://getcomposer.org/installer | php
   sudo mv composer.phar /usr/local/bin/composer
   sudo chmod +x /usr/local/bin/composer
   ```

### Installation Steps

#### Step 1: Clone Repository
```bash
cd /var/www/html
sudo git clone https://github.com/yourusername/resume_builder.git
cd resume_builder
```

#### Step 2: Set Permissions
```bash
sudo chown -R www-data:www-data /var/www/html/resume_builder
sudo chmod -R 755 /var/www/html/resume_builder
sudo chmod -R 775 uploads generated_resumes generated_portfolios logs
```

#### Step 3: Install Dependencies
```bash
composer install --no-dev
```

#### Step 4: Create Database
```bash
sudo mysql -u root -p
```

```sql
CREATE DATABASE resume_builder CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'resume_user'@'localhost' IDENTIFIED BY 'your_password';
GRANT ALL PRIVILEGES ON resume_builder.* TO 'resume_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

#### Step 5: Import Schema
```bash
mysql -u resume_user -p resume_builder < database/schema.sql
```

#### Step 6: Configure Application
```bash
cp .env.example .env
nano .env
```

Update database credentials:
```env
DB_HOST=127.0.0.1
DB_NAME=resume_builder
DB_USER=resume_user
DB_PASS=your_password
```

#### Step 7: Configure Apache
Create virtual host (optional):
```bash
sudo nano /etc/apache2/sites-available/resume_builder.conf
```

```apache
<VirtualHost *:80>
    ServerName resume.local
    DocumentRoot /var/www/html/resume_builder
    
    <Directory /var/www/html/resume_builder>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/resume_builder_error.log
    CustomLog ${APACHE_LOG_DIR}/resume_builder_access.log combined
</VirtualHost>
```

Enable site:
```bash
sudo a2ensite resume_builder.conf
sudo a2enmod rewrite
sudo systemctl restart apache2
```

#### Step 8: Test Installation
```
http://localhost/resume_builder/
```
or
```
http://resume.local/
```

---

## macOS Installation (MAMP)

### Prerequisites

1. **Install MAMP**
   - Download: https://www.mamp.info/en/downloads/
   - Install MAMP (free version is sufficient)
   - Start MAMP servers

2. **Install Composer**
   ```bash
   curl -sS https://getcomposer.org/installer | php
   sudo mv composer.phar /usr/local/bin/composer
   chmod +x /usr/local/bin/composer
   ```

### Installation Steps

#### Step 1: Clone Repository
```bash
cd /Applications/MAMP/htdocs
git clone https://github.com/yourusername/resume_builder.git
cd resume_builder
```

#### Step 2: Install Dependencies
```bash
composer install
```

#### Step 3: Create Database
Open MAMP, click "Open WebStart page" → phpMyAdmin

Or use command line:
```bash
/Applications/MAMP/Library/bin/mysql -u root -p
```

```sql
CREATE DATABASE resume_builder CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

#### Step 4: Import Schema
```bash
/Applications/MAMP/Library/bin/mysql -u root -p resume_builder < database/schema.sql
```

#### Step 5: Configure Database
Edit `config/db.php`:
```php
$DB_HOST = 'localhost';
$DB_NAME = 'resume_builder';
$DB_USER = 'root';
$DB_PASS = 'root'; // MAMP default password
```

#### Step 6: Set Permissions
```bash
chmod -R 755 uploads generated_resumes generated_portfolios logs
```

#### Step 7: Access Application
```
http://localhost:8888/resume_builder/
```

---

## Docker Installation

### Prerequisites
- Docker installed
- Docker Compose installed

### Quick Start

#### Step 1: Clone Repository
```bash
git clone https://github.com/yourusername/resume_builder.git
cd resume_builder
```

#### Step 2: Create docker-compose.yml
```yaml
version: '3.8'

services:
  php-apache:
    build:
      context: .
      dockerfile: Dockerfile
    ports:
      - "8080:80"
    volumes:
      - .:/var/www/html
    depends_on:
      - mysql
    environment:
      - DB_HOST=mysql
      - DB_NAME=resume_builder
      - DB_USER=root
      - DB_PASS=rootpassword

  mysql:
    image: mysql:8.0
    ports:
      - "3306:3306"
    environment:
      MYSQL_ROOT_PASSWORD: rootpassword
      MYSQL_DATABASE: resume_builder
    volumes:
      - mysql_data:/var/lib/mysql
      - ./database/schema.sql:/docker-entrypoint-initdb.d/schema.sql

volumes:
  mysql_data:
```

#### Step 3: Create Dockerfile
```dockerfile
FROM php:8.0-apache

# Install dependencies
RUN apt-get update && apt-get install -y \
    libzip-dev \
    zip \
    unzip \
    git \
    && docker-php-ext-install pdo pdo_mysql mysqli zip

# Enable Apache modules
RUN a2enmod rewrite

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy application files
COPY . /var/www/html

# Install dependencies
RUN composer install --no-dev --optimize-autoloader

# Set permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

EXPOSE 80
```

#### Step 4: Run Docker
```bash
docker-compose up -d
```

#### Step 5: Access Application
```
http://localhost:8080/
```

---

## Troubleshooting

### Common Issues

#### Issue 1: Database Connection Failed
**Error:** `Database connection failed: Connection refused`

**Solutions:**
1. Check MySQL service is running
2. Verify credentials in `config/db.php`
3. Check MySQL port (default: 3306)
4. Ensure database exists: `SHOW DATABASES;`

#### Issue 2: Composer Install Fails
**Error:** `Your requirements could not be resolved`

**Solutions:**
```bash
# Clear cache
composer clear-cache

# Update Composer
composer self-update

# Try install again
composer install
```

#### Issue 3: Permission Denied
**Error:** `Permission denied` on uploads/logs

**Windows:**
```batch
icacls uploads /grant Everyone:F /T
```

**Linux/Mac:**
```bash
sudo chmod -R 775 uploads generated_resumes generated_portfolios logs
sudo chown -R www-data:www-data uploads generated_resumes generated_portfolios logs
```

#### Issue 4: PHP Extensions Missing
**Error:** `ext-zip is missing` or similar

**Windows (XAMPP):**
Edit `C:\xampp\php\php.ini`, uncomment:
```ini
extension=zip
extension=gd
extension=mbstring
```

**Linux:**
```bash
sudo apt install php-zip php-gd php-mbstring
sudo systemctl restart apache2
```

#### Issue 5: Apache Not Starting
**Windows:**
- Check if port 80 is in use (Skype, IIS, etc.)
- Change Apache port in XAMPP config
- Run XAMPP as Administrator

**Linux:**
```bash
sudo systemctl status apache2
sudo systemctl restart apache2
sudo tail -f /var/log/apache2/error.log
```

#### Issue 6: Blank Page / White Screen
**Solutions:**
1. Enable error reporting:
   ```php
   // Add to top of index.html or php files
   ini_set('display_errors', 1);
   error_reporting(E_ALL);
   ```

2. Check PHP error logs:
   - Windows: `C:\xampp\php\logs\php_error_log`
   - Linux: `/var/log/apache2/error.log`

3. Check file permissions

#### Issue 7: AI Features Not Working
**Solutions:**
1. Get API key from https://console.groq.com/
2. Set in `config/groq.php`:
   ```php
   'api_key' => 'your_actual_api_key'
   ```
3. Or set environment variable:
   ```bash
   export GROQ_API_KEY=your_api_key
   ```

### Getting Help

If you still have issues:

1. **Check Logs:**
   - PHP error log
   - Apache error log
   - Application logs in `logs/` directory

2. **Search Issues:**
   https://github.com/yourusername/resume_builder/issues

3. **Create New Issue:**
   Include:
   - Operating System
   - PHP version (`php --version`)
   - Error messages
   - Steps to reproduce

4. **Contact:**
   Email: ratheneshsg@gmail.com

---

## Post-Installation

### Security Checklist
- [ ] Change default MySQL password
- [ ] Set strong application passwords
- [ ] Configure firewall rules
- [ ] Set up SSL/HTTPS (production)
- [ ] Restrict file permissions
- [ ] Enable security headers

### Optimization
- [ ] Enable PHP OPcache
- [ ] Configure Apache performance
- [ ] Set up database indexes
- [ ] Enable gzip compression
- [ ] Configure caching

### Backup
- [ ] Set up database backups
- [ ] Backup uploaded files
- [ ] Version control configuration
- [ ] Document custom changes

---

**Congratulations! Your installation is complete.** 🎉

Next: [Quick Start Guide](QUICKSTART.md) | [Full Documentation](README.md)

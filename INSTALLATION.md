# Installation Guide - Workflow Management System

This guide provides step-by-step instructions for installing the Workflow Management System on various environments.

## System Requirements

### Minimum Requirements
- **Operating System**: Linux (Ubuntu 18.04+), Windows Server 2016+, or macOS 10.14+
- **Web Server**: Apache 2.4+ or Nginx 1.14+
- **PHP**: Version 7.4 or higher (8.0+ recommended)
- **Database**: MySQL 5.7+ or MariaDB 10.3+
- **Memory**: 512MB RAM minimum (1GB+ recommended)
- **Storage**: 100MB disk space minimum
- **Browser**: Modern browsers (Chrome 70+, Firefox 65+, Safari 12+, Edge 79+)

### Required PHP Extensions
- PDO
- PDO_MySQL
- mbstring
- openssl
- json
- session

## Installation Methods

### Method 1: Manual Installation

#### Step 1: Prepare the Environment

**On Ubuntu/Debian:**
```bash
# Update system packages
sudo apt update && sudo apt upgrade -y

# Install Apache, PHP, and MySQL
sudo apt install apache2 php php-mysql mysql-server php-mbstring php-json -y

# Start services
sudo systemctl start apache2
sudo systemctl start mysql
sudo systemctl enable apache2
sudo systemctl enable mysql
```

**On CentOS/RHEL:**
```bash
# Install EPEL repository
sudo yum install epel-release -y

# Install Apache, PHP, and MySQL
sudo yum install httpd php php-mysql mariadb-server php-mbstring php-json -y

# Start services
sudo systemctl start httpd
sudo systemctl start mariadb
sudo systemctl enable httpd
sudo systemctl enable mariadb
```

#### Step 2: Configure MySQL Database

```bash
# Secure MySQL installation
sudo mysql_secure_installation

# Create database and user
sudo mysql -u root -p
```

```sql
-- Create database
CREATE DATABASE workflow_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Create user with strong password
CREATE USER 'workflow_user'@'localhost' IDENTIFIED BY 'your_secure_password_here';

-- Grant privileges
GRANT ALL PRIVILEGES ON workflow_system.* TO 'workflow_user'@'localhost';

-- Apply changes
FLUSH PRIVILEGES;

-- Exit MySQL
EXIT;
```

#### Step 3: Deploy Application Files

```bash
# Navigate to web directory
cd /var/www/html

# Create application directory
sudo mkdir workflow_system

# Copy application files (assuming you have the files in ~/workflow_system)
sudo cp -r ~/workflow_system/* /var/www/html/workflow_system/

# Set proper ownership and permissions
sudo chown -R www-data:www-data /var/www/html/workflow_system
sudo chmod -R 755 /var/www/html/workflow_system
sudo chmod -R 777 /var/www/html/workflow_system/logs  # If logs directory exists
```

#### Step 4: Configure Application

Edit the database configuration file:
```bash
sudo nano /var/www/html/workflow_system/config/database.php
```

Update the database credentials:
```php
private $host = 'localhost';
private $db_name = 'workflow_system';
private $username = 'workflow_user';
private $password = 'your_secure_password_here';
```

#### Step 5: Initialize Database

```bash
# Navigate to application directory
cd /var/www/html/workflow_system

# Run database setup
sudo -u www-data php setup.php
```

#### Step 6: Configure Web Server

**For Apache:**
Create a virtual host configuration:
```bash
sudo nano /etc/apache2/sites-available/workflow.conf
```

Add the following configuration:
```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /var/www/html/workflow_system
    
    <Directory /var/www/html/workflow_system>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/workflow_error.log
    CustomLog ${APACHE_LOG_DIR}/workflow_access.log combined
</VirtualHost>
```

Enable the site:
```bash
sudo a2ensite workflow.conf
sudo a2enmod rewrite
sudo systemctl reload apache2
```

**For Nginx:**
Create a server block:
```bash
sudo nano /etc/nginx/sites-available/workflow
```

Add the following configuration:
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/html/workflow_system;
    index index.php index.html;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

Enable the site:
```bash
sudo ln -s /etc/nginx/sites-available/workflow /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

### Method 2: Docker Installation

#### Step 1: Create Docker Compose File

Create `docker-compose.yml`:
```yaml
version: '3.8'

services:
  web:
    image: php:7.4-apache
    ports:
      - "80:80"
    volumes:
      - ./workflow_system:/var/www/html
    depends_on:
      - db
    environment:
      - DB_HOST=db
      - DB_NAME=workflow_system
      - DB_USER=workflow_user
      - DB_PASS=secure_password

  db:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: root_password
      MYSQL_DATABASE: workflow_system
      MYSQL_USER: workflow_user
      MYSQL_PASSWORD: secure_password
    volumes:
      - mysql_data:/var/lib/mysql
    ports:
      - "3306:3306"

volumes:
  mysql_data:
```

#### Step 2: Deploy with Docker

```bash
# Start containers
docker-compose up -d

# Initialize database
docker-compose exec web php setup.php
```

## Post-Installation Configuration

### Step 1: Test Installation

1. Open your web browser
2. Navigate to `http://your-domain.com/workflow_system/`
3. You should see the login page

### Step 2: Login with Default Credentials

Use these default accounts to test the system:
- **Super Admin**: `superadmin` / `admin123`
- **Staff**: `staff1` / `admin123`

### Step 3: Change Default Passwords

**Important**: Immediately change all default passwords!

1. Login as Super Admin
2. Go to User Management
3. Update passwords for all default accounts
4. Create new user accounts as needed

### Step 4: Configure System Settings

1. **Email Configuration** (if applicable):
   - Update SMTP settings in `config/config.php`
   - Test email notifications

2. **File Upload Limits**:
   - Adjust PHP settings in `php.ini`:
   ```ini
   upload_max_filesize = 10M
   post_max_size = 10M
   max_execution_time = 300
   ```

3. **Session Configuration**:
   - Set appropriate session timeout
   - Configure session storage if needed

## Security Hardening

### Step 1: File Permissions

```bash
# Set restrictive permissions
sudo chmod 644 /var/www/html/workflow_system/config/*.php
sudo chmod 600 /var/www/html/workflow_system/config/database.php
```

### Step 2: Hide Sensitive Files

Create `.htaccess` file in the root directory:
```apache
# Deny access to sensitive files
<Files "*.sql">
    Deny from all
</Files>

<Files "*.md">
    Deny from all
</Files>

<FilesMatch "^(config|includes)/">
    Deny from all
</FilesMatch>
```

### Step 3: Enable HTTPS

**Using Let's Encrypt (recommended):**
```bash
# Install Certbot
sudo apt install certbot python3-certbot-apache -y

# Obtain SSL certificate
sudo certbot --apache -d your-domain.com

# Auto-renewal
sudo crontab -e
# Add: 0 12 * * * /usr/bin/certbot renew --quiet
```

### Step 4: Database Security

```sql
-- Remove test databases and users
DROP DATABASE IF EXISTS test;
DELETE FROM mysql.user WHERE User='';
DELETE FROM mysql.user WHERE User='root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');
FLUSH PRIVILEGES;
```

## Backup and Maintenance

### Database Backup Script

Create `backup.sh`:
```bash
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/var/backups/workflow_system"
DB_NAME="workflow_system"
DB_USER="workflow_user"
DB_PASS="your_password"

# Create backup directory
mkdir -p $BACKUP_DIR

# Backup database
mysqldump -u $DB_USER -p$DB_PASS $DB_NAME > $BACKUP_DIR/workflow_db_$DATE.sql

# Backup files
tar -czf $BACKUP_DIR/workflow_files_$DATE.tar.gz /var/www/html/workflow_system

# Remove backups older than 30 days
find $BACKUP_DIR -name "*.sql" -mtime +30 -delete
find $BACKUP_DIR -name "*.tar.gz" -mtime +30 -delete
```

Make it executable and schedule:
```bash
chmod +x backup.sh
sudo crontab -e
# Add: 0 2 * * * /path/to/backup.sh
```

## Troubleshooting

### Common Issues and Solutions

#### 1. Database Connection Failed
```bash
# Check MySQL service
sudo systemctl status mysql

# Check database credentials
mysql -u workflow_user -p workflow_system

# Review error logs
sudo tail -f /var/log/mysql/error.log
```

#### 2. Permission Denied Errors
```bash
# Fix file permissions
sudo chown -R www-data:www-data /var/www/html/workflow_system
sudo chmod -R 755 /var/www/html/workflow_system
```

#### 3. PHP Errors
```bash
# Check PHP error log
sudo tail -f /var/log/apache2/error.log

# Verify PHP extensions
php -m | grep -E "(pdo|mysql|mbstring)"
```

#### 4. Session Issues
```bash
# Check session directory permissions
ls -la /var/lib/php/sessions/
sudo chmod 733 /var/lib/php/sessions/
```

### Log Files Locations

- **Apache**: `/var/log/apache2/error.log`
- **Nginx**: `/var/log/nginx/error.log`
- **MySQL**: `/var/log/mysql/error.log`
- **PHP**: `/var/log/php_errors.log` (if configured)

## Performance Optimization

### PHP Configuration

Edit `/etc/php/7.4/apache2/php.ini`:
```ini
memory_limit = 256M
max_execution_time = 300
max_input_vars = 3000
opcache.enable = 1
opcache.memory_consumption = 128
```

### MySQL Optimization

Edit `/etc/mysql/mysql.conf.d/mysqld.cnf`:
```ini
[mysqld]
innodb_buffer_pool_size = 256M
query_cache_type = 1
query_cache_size = 32M
```

### Apache Optimization

Enable compression in `/etc/apache2/mods-available/deflate.conf`:
```apache
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript application/javascript
</IfModule>
```

## Upgrading

### Backup Before Upgrade
1. Create full database backup
2. Backup application files
3. Document current configuration

### Upgrade Process
1. Download new version
2. Replace application files (preserve config)
3. Run database migrations if needed
4. Test functionality
5. Update documentation

---

For additional support, please refer to the main README.md file or contact your system administrator.


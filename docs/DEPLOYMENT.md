# Essential CRM Deployment Guide

Complete guide for deploying Essential CRM to production.

## Table of Contents

1. [Server Requirements](#server-requirements)
2. [Installation](#installation)
3. [Configuration](#configuration)
4. [Security](#security)
5. [Performance Optimization](#performance-optimization)
6. [Backup Strategy](#backup-strategy)
7. [Maintenance](#maintenance)
8. [Troubleshooting](#troubleshooting)

---

## Server Requirements

### Minimum Requirements

**Software:**
- Apache 2.4+ or Nginx
- PHP 7.4+ (8.0+ recommended)
- MySQL 5.7+ or MariaDB 10.3+
- mod_rewrite (Apache) or equivalent

**PHP Extensions:**
- PDO
- pdo_mysql
- mbstring
- json
- fileinfo
- gd (for image handling)

**Server Resources:**
- 512 MB RAM minimum
- 1 GB disk space
- SSL certificate (recommended)

### Recommended Environment

**Production Server:**
- Ubuntu 20.04 LTS or CentOS 8
- Apache 2.4 with mod_rewrite
- PHP 8.1
- MySQL 8.0
- 2 GB RAM
- 5 GB disk space (with room for uploads)
- SSL certificate (Let's Encrypt)

### Hosting Options

**Compatible Hosts:**
- Shared hosting: Bluehost, SiteGround, HostGator
- VPS: DigitalOcean, Linode, Vultr
- Managed: Cloudways, Kinsta (if WP not required)
- On-premise: LAMP/WAMP/MAMP stack

---

## Installation

### Step 1: Download and Extract

```bash
# SSH into server
ssh user@your-server.com

# Navigate to web root
cd /var/www/html

# Clone or upload files
# If using Git:
git clone https://github.com/your-repo/essential-crm.git

# Or upload via FTP/SFTP to:
/var/www/html/essential-crm/

# Set ownership
sudo chown -R www-data:www-data essential-crm
```

### Step 2: Create Database

```bash
# Login to MySQL
mysql -u root -p

# Create database and user
CREATE DATABASE essential_crm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'crm_user'@'localhost' IDENTIFIED BY 'strong_password_here';
GRANT ALL PRIVILEGES ON essential_crm.* TO 'crm_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;

# Import schema
mysql -u crm_user -p essential_crm < database/schema.sql
```

### Step 3: Configure Application

```bash
# Copy config template
cd essential-crm
cp config/config.sample.php config/config.php

# Edit configuration
nano config/config.php
```

**Update these values:**
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'essential_crm');
define('DB_USER', 'crm_user');
define('DB_PASS', 'your_password_here');

define('APP_URL', 'https://your-domain.com/essential-crm');

// Email settings
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USER', 'your-email@domain.com');
define('SMTP_PASS', 'your-app-password');
```

### Step 4: Set Permissions

```bash
# Create upload directories
mkdir -p uploads documents logs

# Set permissions
chmod 755 uploads documents
chmod 644 config/config.php
chmod 666 logs/error.log

# Ensure Apache can write
sudo chown -R www-data:www-data uploads documents logs
```

### Step 5: Configure Web Server

#### Apache Configuration

**Option A: .htaccess (if mod_rewrite enabled)**

Create `/essential-crm/.htaccess`:
```apache
# Enable rewrite engine
RewriteEngine On
RewriteBase /essential-crm/

# Redirect to HTTPS
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Security headers
<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "SAMEORIGIN"
    Header set X-XSS-Protection "1; mode=block"
    Header set Referrer-Policy "strict-origin-when-cross-origin"
</IfModule>

# Prevent directory listing
Options -Indexes

# Protect sensitive files
<FilesMatch "^\.">
    Order allow,deny
    Deny from all
</FilesMatch>

<FilesMatch "(config\.php|\.sql)$">
    Order allow,deny
    Deny from all
</FilesMatch>
```

**Option B: VirtualHost Configuration**

Edit `/etc/apache2/sites-available/essential-crm.conf`:
```apache
<VirtualHost *:80>
    ServerName crm.your-domain.com
    DocumentRoot /var/www/html/essential-crm
    
    <Directory /var/www/html/essential-crm>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/essential-crm-error.log
    CustomLog ${APACHE_LOG_DIR}/essential-crm-access.log combined
</VirtualHost>

<VirtualHost *:443>
    ServerName crm.your-domain.com
    DocumentRoot /var/www/html/essential-crm
    
    SSLEngine on
    SSLCertificateFile /path/to/cert.pem
    SSLCertificateKeyFile /path/to/key.pem
    
    <Directory /var/www/html/essential-crm>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Enable site:
```bash
sudo a2ensite essential-crm
sudo a2enmod rewrite ssl headers
sudo systemctl restart apache2
```

#### Nginx Configuration

Edit `/etc/nginx/sites-available/essential-crm`:
```nginx
server {
    listen 80;
    listen [::]:80;
    server_name crm.your-domain.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name crm.your-domain.com;
    root /var/www/html/essential-crm;
    index index.php index.html;

    ssl_certificate /path/to/cert.pem;
    ssl_certificate_key /path/to/key.pem;

    # Security headers
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Deny access to sensitive files
    location ~ /config/ {
        deny all;
    }

    location ~ /\.ht {
        deny all;
    }

    location ~ \.(sql|log)$ {
        deny all;
    }
}
```

Enable and restart:
```bash
sudo ln -s /etc/nginx/sites-available/essential-crm /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl restart nginx
```

### Step 6: SSL Certificate (Let's Encrypt)

```bash
# Install Certbot
sudo apt install certbot python3-certbot-apache  # Apache
# OR
sudo apt install certbot python3-certbot-nginx   # Nginx

# Get certificate
sudo certbot --apache -d crm.your-domain.com     # Apache
# OR
sudo certbot --nginx -d crm.your-domain.com      # Nginx

# Auto-renewal is configured automatically
# Test renewal:
sudo certbot renew --dry-run
```

### Step 7: Verify Installation

1. Visit `https://your-domain.com/essential-crm`
2. Should see dashboard
3. Test adding a lead
4. Check error logs for issues

```bash
tail -f /var/log/apache2/essential-crm-error.log
# OR
tail -f /var/log/nginx/error.log
```

---

## Configuration

### Application Settings

Edit `config/config.php`:

#### Database Settings
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'essential_crm');
define('DB_USER', 'crm_user');
define('DB_PASS', 'strong_password');
define('DB_CHARSET', 'utf8mb4');
```

#### Application Settings
```php
define('APP_NAME', 'Essential CRM');
define('APP_URL', 'https://crm.your-domain.com');
define('TIMEZONE', 'America/New_York');
```

#### File Upload Settings
```php
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('DOCUMENT_DIR', __DIR__ . '/../documents/');
define('MAX_UPLOAD_SIZE', 5242880); // 5MB
```

#### Email Settings
```php
// Gmail example
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'app-specific-password');
define('SMTP_FROM', 'your-email@gmail.com');
define('SMTP_FROM_NAME', 'Essential CRM');

// For Gmail: Enable 2FA and create App Password
// https://myaccount.google.com/apppasswords
```

#### Debug Settings
```php
// Development
define('DEBUG_MODE', true);
define('LOG_ERRORS', true);

// Production
define('DEBUG_MODE', false);
define('LOG_ERRORS', true);
```

### PHP Configuration

Edit `php.ini` for optimal performance:

```ini
; File uploads
upload_max_filesize = 10M
post_max_size = 10M
max_execution_time = 300

; Memory
memory_limit = 256M

; Error handling (production)
display_errors = Off
display_startup_errors = Off
log_errors = On
error_log = /var/log/php/error.log

; Session
session.cookie_httponly = 1
session.cookie_secure = 1
session.cookie_samesite = "Strict"

; Timezone
date.timezone = "America/New_York"
```

Restart PHP:
```bash
sudo systemctl restart php8.1-fpm  # or apache2
```

### MySQL Optimization

Edit `/etc/mysql/mysql.conf.d/mysqld.cnf`:

```ini
[mysqld]
# Connection handling
max_connections = 100
connect_timeout = 10

# Buffer sizes
innodb_buffer_pool_size = 256M
innodb_log_file_size = 64M

# Query cache (MySQL 5.7)
query_cache_type = 1
query_cache_size = 32M

# Character set
character-set-server = utf8mb4
collation-server = utf8mb4_unicode_ci
```

Restart MySQL:
```bash
sudo systemctl restart mysql
```

---

## Security

### Essential Security Measures

#### 1. Database Security

```sql
-- Use strong passwords
ALTER USER 'crm_user'@'localhost' IDENTIFIED BY 'Very$trong!Pass123';

-- Restrict to localhost only
CREATE USER 'crm_user'@'localhost' IDENTIFIED BY 'password';
-- NOT: CREATE USER 'crm_user'@'%' ...

-- Minimum privileges
GRANT SELECT, INSERT, UPDATE, DELETE ON essential_crm.* TO 'crm_user'@'localhost';
```

#### 2. File Permissions

```bash
# Secure configuration
chmod 600 config/config.php
chown root:www-data config/config.php

# Protect sensitive directories
chmod 700 config database logs

# Upload directories (writable)
chmod 755 uploads documents
chown www-data:www-data uploads documents
```

#### 3. Input Validation

Already implemented via PDO prepared statements:
```php
// Safe from SQL injection
$stmt = $db->prepare("SELECT * FROM leads WHERE id = :id");
$stmt->execute(['id' => $userId]);
```

#### 4. XSS Prevention

Use built-in sanitization:
```php
// In helpers.php
echo htmlspecialchars($userInput, ENT_QUOTES, 'UTF-8');
```

#### 5. CSRF Protection (Recommended Addition)

Add to critical forms:
```php
// Generate token
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// In form
<input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

// Validate
if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    die('Invalid CSRF token');
}
```

#### 6. Rate Limiting (API)

Implement basic rate limiting:
```php
// In API endpoints
session_start();
$key = 'api_calls_' . $_SERVER['REMOTE_ADDR'];

if (!isset($_SESSION[$key])) {
    $_SESSION[$key] = ['count' => 0, 'time' => time()];
}

if (time() - $_SESSION[$key]['time'] > 60) {
    $_SESSION[$key] = ['count' => 0, 'time' => time()];
}

$_SESSION[$key]['count']++;

if ($_SESSION[$key]['count'] > 100) {
    http_response_code(429);
    die(json_encode(['error' => 'Too many requests']));
}
```

#### 7. Firewall Configuration

```bash
# UFW (Ubuntu)
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw allow 22/tcp  # SSH
sudo ufw enable

# Fail2ban (prevent brute force)
sudo apt install fail2ban
sudo systemctl enable fail2ban
```

---

## Performance Optimization

### 1. Enable OPcache

Edit `php.ini`:
```ini
[opcache]
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=8
opcache.max_accelerated_files=10000
opcache.revalidate_freq=2
opcache.fast_shutdown=1
```

### 2. Browser Caching

Add to `.htaccess`:
```apache
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/jpg "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/javascript "access plus 1 month"
</IfModule>
```

### 3. GZIP Compression

Apache:
```apache
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript application/javascript
</IfModule>
```

Nginx:
```nginx
gzip on;
gzip_types text/plain text/css application/json application/javascript text/xml application/xml;
```

### 4. Database Indexing

Already optimized in schema. Monitor with:
```sql
-- Check slow queries
SHOW FULL PROCESSLIST;

-- Analyze query performance
EXPLAIN SELECT * FROM leads WHERE stage = 'meeting';
```

### 5. CDN for Assets (Optional)

Use CDN for Bootstrap, jQuery, Font Awesome:
```html
<!-- Already using CDN in header.php -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
```

---

## Backup Strategy

### Automated Daily Backups

#### Database Backup Script

Create `/usr/local/bin/backup-crm-db.sh`:
```bash
#!/bin/bash

# Configuration
DB_NAME="essential_crm"
DB_USER="crm_user"
DB_PASS="your_password"
BACKUP_DIR="/backups/essential-crm/db"
DATE=$(date +%Y%m%d_%H%M%S)
RETENTION_DAYS=30

# Create backup directory
mkdir -p $BACKUP_DIR

# Backup database
mysqldump -u $DB_USER -p$DB_PASS $DB_NAME | gzip > $BACKUP_DIR/crm_db_$DATE.sql.gz

# Remove old backups
find $BACKUP_DIR -name "crm_db_*.sql.gz" -mtime +$RETENTION_DAYS -delete

# Log
echo "$(date): Database backup completed" >> /var/log/crm-backup.log
```

Make executable:
```bash
chmod +x /usr/local/bin/backup-crm-db.sh
```

#### Files Backup Script

Create `/usr/local/bin/backup-crm-files.sh`:
```bash
#!/bin/bash

# Configuration
SOURCE_DIR="/var/www/html/essential-crm"
BACKUP_DIR="/backups/essential-crm/files"
DATE=$(date +%Y%m%d_%H%M%S)
RETENTION_DAYS=30

# Create backup directory
mkdir -p $BACKUP_DIR

# Backup files (exclude vendor, logs)
tar -czf $BACKUP_DIR/crm_files_$DATE.tar.gz \
    --exclude='logs/*' \
    --exclude='vendor' \
    -C /var/www/html essential-crm

# Remove old backups
find $BACKUP_DIR -name "crm_files_*.tar.gz" -mtime +$RETENTION_DAYS -delete

# Log
echo "$(date): Files backup completed" >> /var/log/crm-backup.log
```

Make executable:
```bash
chmod +x /usr/local/bin/backup-crm-files.sh
```

#### Schedule with Cron

```bash
sudo crontab -e
```

Add:
```cron
# Daily database backup at 2 AM
0 2 * * * /usr/local/bin/backup-crm-db.sh

# Daily files backup at 3 AM
0 3 * * * /usr/local/bin/backup-crm-files.sh
```

### Off-site Backup

Sync to S3 or remote server:
```bash
# Install AWS CLI
sudo apt install awscli

# Configure
aws configure

# Add to cron (daily at 4 AM)
0 4 * * * aws s3 sync /backups/essential-crm s3://your-bucket/essential-crm-backups/
```

### Restore Procedure

#### Restore Database
```bash
gunzip < /backups/essential-crm/db/crm_db_20251007_020000.sql.gz | mysql -u crm_user -p essential_crm
```

#### Restore Files
```bash
cd /var/www/html
tar -xzf /backups/essential-crm/files/crm_files_20251007_030000.tar.gz
```

---

## Maintenance

### Regular Tasks

#### Daily
- Check error logs
- Monitor disk space
- Verify backups completed

```bash
# Daily check script
tail -100 /var/log/apache2/essential-crm-error.log
df -h
ls -lh /backups/essential-crm/db/ | tail -5
```

#### Weekly
- Review database size
- Check slow queries
- Update statistics
- Review security logs

```bash
# Database statistics
mysql -u crm_user -p essential_crm <<EOF
SELECT 
    table_name,
    ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'Size (MB)'
FROM information_schema.TABLES
WHERE table_schema = 'essential_crm'
ORDER BY (data_length + index_length) DESC;
EOF
```

#### Monthly
- Update PHP/MySQL if needed
- Review and archive old data
- Optimize database tables
- Check SSL certificate expiry

```bash
# Optimize database
mysql -u crm_user -p essential_crm <<EOF
OPTIMIZE TABLE leads, activities, tasks, documents;
EOF
```

### Monitoring

#### Setup Monitoring Script

Create `/usr/local/bin/monitor-crm.sh`:
```bash
#!/bin/bash

# Check if Apache/Nginx is running
if ! pgrep -x "apache2" > /dev/null; then
    echo "$(date): Apache is down!" | mail -s "CRM Alert" admin@domain.com
    systemctl restart apache2
fi

# Check if MySQL is running
if ! pgrep -x "mysqld" > /dev/null; then
    echo "$(date): MySQL is down!" | mail -s "CRM Alert" admin@domain.com
    systemctl restart mysql
fi

# Check disk space
USAGE=$(df -h / | tail -1 | awk '{print $5}' | sed 's/%//')
if [ $USAGE -gt 80 ]; then
    echo "$(date): Disk usage is ${USAGE}%" | mail -s "CRM Alert" admin@domain.com
fi
```

Run every 5 minutes:
```cron
*/5 * * * * /usr/local/bin/monitor-crm.sh
```

---

## Troubleshooting

### Common Issues

#### Issue: "Database connection failed"

**Solution:**
```bash
# Check MySQL is running
sudo systemctl status mysql

# Verify credentials
mysql -u crm_user -p

# Check config.php
cat config/config.php | grep DB_
```

#### Issue: "Permission denied" on uploads

**Solution:**
```bash
# Fix permissions
sudo chown -R www-data:www-data uploads documents
sudo chmod 755 uploads documents
```

#### Issue: "500 Internal Server Error"

**Solution:**
```bash
# Check error logs
tail -50 /var/log/apache2/essential-crm-error.log

# Check PHP errors
tail -50 /var/log/php/error.log

# Enable debug mode temporarily
nano config/config.php
# Set: define('DEBUG_MODE', true);
```

#### Issue: API not returning data

**Solution:**
```bash
# Check .htaccess is working
curl https://your-domain.com/essential-crm/api/leads.php?stats=1

# Verify mod_rewrite
sudo a2enmod rewrite
sudo systemctl restart apache2

# Check API logs
tail -f logs/error.log
```

### Performance Issues

#### Slow Queries

```sql
-- Enable slow query log
SET GLOBAL slow_query_log = 'ON';
SET GLOBAL long_query_time = 2;
SET GLOBAL slow_query_log_file = '/var/log/mysql/slow-query.log';

-- Review slow queries
cat /var/log/mysql/slow-query.log
```

#### High CPU Usage

```bash
# Check Apache processes
top -u www-data

# Reduce MaxRequestWorkers
sudo nano /etc/apache2/mods-available/mpm_prefork.conf

# Monitor
htop
```

### Debugging Tools

```bash
# PHP version
php -v

# Loaded extensions
php -m

# Apache modules
apache2ctl -M

# MySQL version
mysql --version

# Check ports
netstat -tulpn | grep :80
netstat -tulpn | grep :3306
```

---

## Upgrade Procedure

### Minor Updates

```bash
# Backup first!
/usr/local/bin/backup-crm-db.sh
/usr/local/bin/backup-crm-files.sh

# Pull updates
cd /var/www/html/essential-crm
git pull origin main

# Run any migrations
mysql -u crm_user -p essential_crm < database/migrations/latest.sql

# Clear cache
rm -rf logs/*.log

# Restart services
sudo systemctl restart apache2
```

### Major Version Upgrades

1. Review changelog
2. Test in staging environment
3. Backup production
4. Schedule downtime
5. Deploy new version
6. Run migrations
7. Verify functionality
8. Monitor for issues

---

## Support Checklist

- [ ] Server meets requirements
- [ ] Database created and configured
- [ ] Files uploaded and permissions set
- [ ] SSL certificate installed
- [ ] Config file updated
- [ ] Web server configured
- [ ] Application accessible
- [ ] Backups automated
- [ ] Monitoring enabled
- [ ] Documentation reviewed

---

*Last Updated: October 2025*
*Version: 1.0*

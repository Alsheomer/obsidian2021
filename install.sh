#!/bin/bash

###############################################################################
# Essential CRM Installation Script
# 
# Quick installer for Ubuntu/Debian systems
# Usage: sudo bash install.sh
###############################################################################

set -e

echo "======================================"
echo "Essential CRM Installation"
echo "======================================"
echo ""

# Check if running as root
if [ "$EUID" -ne 0 ]; then 
    echo "Please run as root (use sudo)"
    exit 1
fi

# Update system
echo "Updating system packages..."
apt update

# Install Apache
echo "Installing Apache..."
apt install -y apache2

# Install MySQL
echo "Installing MySQL..."
apt install -y mysql-server

# Install PHP and extensions
echo "Installing PHP and required extensions..."
apt install -y php libapache2-mod-php php-mysql php-mbstring php-json php-gd php-curl

# Enable Apache modules
echo "Enabling Apache modules..."
a2enmod rewrite
a2enmod headers
a2enmod ssl

# Create database
echo ""
echo "======================================"
echo "Database Setup"
echo "======================================"
read -p "Enter MySQL root password: " -s MYSQL_ROOT_PASS
echo ""
read -p "Enter new CRM database name [essential_crm]: " DB_NAME
DB_NAME=${DB_NAME:-essential_crm}
read -p "Enter new CRM database user [crm_user]: " DB_USER
DB_USER=${DB_USER:-crm_user}
read -p "Enter new CRM database password: " -s DB_PASS
echo ""

mysql -u root -p"$MYSQL_ROOT_PASS" <<EOF
CREATE DATABASE IF NOT EXISTS $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DB_USER'@'localhost' IDENTIFIED BY '$DB_PASS';
GRANT ALL PRIVILEGES ON $DB_NAME.* TO '$DB_USER'@'localhost';
FLUSH PRIVILEGES;
EOF

# Import schema
echo "Importing database schema..."
mysql -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" < database/schema.sql

# Create directories
echo "Creating directories..."
mkdir -p uploads documents logs
chmod 755 uploads documents
chmod 666 logs/error.log
chown -R www-data:www-data uploads documents logs

# Create config file
echo "Creating configuration file..."
cp config/config.sample.php config/config.php

# Update config with database credentials
sed -i "s/define('DB_NAME', 'essential_crm');/define('DB_NAME', '$DB_NAME');/" config/config.php
sed -i "s/define('DB_USER', 'root');/define('DB_USER', '$DB_USER');/" config/config.php
sed -i "s/define('DB_PASS', '');/define('DB_PASS', '$DB_PASS');/" config/config.php

read -p "Enter your domain/URL (e.g., https://crm.domain.com): " APP_URL
sed -i "s|define('APP_URL', 'http://localhost/essential-crm');|define('APP_URL', '$APP_URL');|" config/config.php

chmod 600 config/config.php

# Create Apache VirtualHost
echo "Creating Apache VirtualHost..."
INSTALL_DIR=$(pwd)

cat > /etc/apache2/sites-available/essential-crm.conf <<EOF
<VirtualHost *:80>
    DocumentRoot $INSTALL_DIR
    
    <Directory $INSTALL_DIR>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog \${APACHE_LOG_DIR}/essential-crm-error.log
    CustomLog \${APACHE_LOG_DIR}/essential-crm-access.log combined
</VirtualHost>
EOF

# Enable site
a2ensite essential-crm
a2dissite 000-default

# Restart Apache
systemctl restart apache2

# Install SSL (optional)
echo ""
read -p "Install SSL certificate with Let's Encrypt? (y/n): " INSTALL_SSL

if [ "$INSTALL_SSL" = "y" ]; then
    echo "Installing Certbot..."
    apt install -y certbot python3-certbot-apache
    
    read -p "Enter your domain name: " DOMAIN
    certbot --apache -d "$DOMAIN" --non-interactive --agree-tos --email "admin@$DOMAIN"
fi

# Setup cron for backups
echo "Setting up automated backups..."
cat > /usr/local/bin/backup-crm-db.sh <<'EOF'
#!/bin/bash
DB_NAME="essential_crm"
DB_USER="crm_user"
DB_PASS="your_password"
BACKUP_DIR="/backups/essential-crm/db"
DATE=$(date +%Y%m%d_%H%M%S)
mkdir -p $BACKUP_DIR
mysqldump -u $DB_USER -p$DB_PASS $DB_NAME | gzip > $BACKUP_DIR/crm_db_$DATE.sql.gz
find $BACKUP_DIR -name "crm_db_*.sql.gz" -mtime +30 -delete
EOF

sed -i "s/your_password/$DB_PASS/" /usr/local/bin/backup-crm-db.sh
chmod +x /usr/local/bin/backup-crm-db.sh

# Add to cron
(crontab -l 2>/dev/null; echo "0 2 * * * /usr/local/bin/backup-crm-db.sh") | crontab -

echo ""
echo "======================================"
echo "Installation Complete!"
echo "======================================"
echo ""
echo "Installation Summary:"
echo "- Database: $DB_NAME"
echo "- User: $DB_USER"
echo "- Install directory: $INSTALL_DIR"
echo "- URL: $APP_URL"
echo ""
echo "Next Steps:"
echo "1. Access your CRM at: $APP_URL"
echo "2. Review configuration in: config/config.php"
echo "3. Setup email settings for notifications"
echo "4. Upload template documents"
echo ""
echo "Documentation available in: docs/"
echo ""
echo "Automated database backups: Daily at 2 AM"
echo "Backup location: /backups/essential-crm/db/"
echo ""
echo "Thank you for using Essential CRM!"

<?php
/**
 * Essential CRM Configuration
 * Copy this file to config.php and update with your settings
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'essential_crm');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application Settings
define('APP_NAME', 'Essential CRM');
define('APP_URL', 'http://localhost/essential-crm');
define('TIMEZONE', 'America/New_York');

// File Upload Settings
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('DOCUMENT_DIR', __DIR__ . '/../documents/');
define('MAX_UPLOAD_SIZE', 5242880); // 5MB in bytes

// Email Settings (for sending pilot agreements, etc.)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-password');
define('SMTP_FROM', 'your-email@gmail.com');
define('SMTP_FROM_NAME', 'Essential CRM');

// Business Settings
define('DAILY_CONTACT_GOAL', 25);
define('MACHINE_WIDTH_FEET', 2.25);
define('DEFAULT_ROI_CONVERSION', 0.02); // 2% of foot traffic
define('DEFAULT_AVG_SALE', 15);

// Session Settings
define('SESSION_TIMEOUT', 3600); // 1 hour

// Debug Mode
define('DEBUG_MODE', true);
define('LOG_ERRORS', true);
define('ERROR_LOG_FILE', __DIR__ . '/../logs/error.log');

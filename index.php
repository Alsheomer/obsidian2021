<?php
/**
 * Essential CRM - Home Page
 * Redirects to dashboard
 */

require_once __DIR__ . '/config/config.php';

header('Location: ' . APP_URL . '/pages/dashboard.php');
exit;

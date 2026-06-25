<?php
// config/app.php

define('BASE_URL', getenv('BASE_URL') ?: 'http://localhost:8000');
define('UPLOAD_DIR', __DIR__ . '/../uploads');
define('EARNINGS_HOLD_PERIOD_DAYS', 0); // 0 means instantly available
define('MIN_PAYOUT_AMOUNT', 100.00); // Configurable minimum payout
define('APP_NAME', 'Vidora');

// SMTP Email Configuration
define('SMTP_HOST', 'smtp.gmail.com'); // Google SMTP server
define('SMTP_PORT', 587); // 587 for TLS
define('SMTP_USER', 'vidorateam.bussiness360@gmail.com'); // Your SMTP username
define('SMTP_PASS', 'jpdfvxajrfntkhrs'); // Your SMTP password
define('SMTP_FROM_EMAIL', 'vidorateam.bussiness360@gmail.com');
define('SMTP_FROM_NAME', 'Vidora Team');

// Global session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');
// Ensure session path exists if needed, or rely on system default.

function get_base_url() {
    return rtrim(BASE_URL, '/');
}

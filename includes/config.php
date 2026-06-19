<?php
// Start session (must be at the very top)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection
include_once __DIR__ . '/db.php';

// Site settings
define('SITE_NAME', 'StyleHub');
define('SITE_URL', 'http://localhost/clothing-store');
define('CURRENCY', 'Rs. ');
?>
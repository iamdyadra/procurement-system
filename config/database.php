<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'koperasi_pengadaan');

// Application configuration
define('BASE_URL', 'http://localhost/procurement-system/');
define('SITE_NAME', 'Sistem Pengadaan Koperasi');

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS

session_start();
?>
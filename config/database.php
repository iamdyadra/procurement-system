<?php
// Database configuration
// Bisa diganti lewat environment variable, bawaannya cocok untuk Laragon atau XAMPP.
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'koperasi_pengadaan');

// Application configuration
define('SITE_NAME', 'Sistem Pengadaan Koperasi');

date_default_timezone_set('Asia/Jakarta');

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.cookie_secure', empty($_SERVER['HTTPS']) ? 0 : 1);

session_start();

require_once __DIR__ . '/keamanan.php';

<?php
// General settings
define('APP_NAME', 'Ibrahim Boys Hostel');
date_default_timezone_set('Asia/Karachi');

// Set APP_DEBUG to false when the site goes online
define('APP_DEBUG', true);
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Strict',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

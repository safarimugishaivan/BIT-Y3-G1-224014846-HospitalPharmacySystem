<?php
declare(strict_types=1);

define('APP_NAME', 'Rwanda Hospital Pharmacy System');
define('BASE_URL', '/hospital-pharmacy-system/public');

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'hospital_pharmacy');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function formatRwf(float $amount): string
{
    return 'RWF ' . number_format($amount, 0, '.', ',');
}
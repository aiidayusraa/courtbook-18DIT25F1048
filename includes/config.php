<?php
/*
 * Full Name: NUR AIDA YUSRA BINTI ADIDAN
 * Student Reg. Number: 18DIT25F1048
 * Class: DIT4C
 * Track & Group: SOFTWARE SW4_G2
 * Course: DFP40443 - Full Stack Web Development
 * Assessment: Practical Work 1
 * Academic Session: Session II : 2026/2027
 */

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
define('LOG_FILE', BASE_PATH . '/logs/app.log');
define('SESSION_TIMEOUT', 600); // 10 minutes in seconds (shorten temporarily to test timeout)

// Configure PHP error logging to logs/app.log
ini_set('log_errors', '1');
ini_set('error_log', LOG_FILE);

// Set HttpOnly and SameSite attributes on the session cookie before starting session
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Autoloader for App\ namespace mapped to src/
spl_autoload_register(function (string $className): void {
    $prefix = 'App\\';
    $baseDir = BASE_PATH . '/src/';

    $len = strlen($prefix);
    if (strncmp($prefix, $className, $len) !== 0) {
        return;
    }

    $relativeClass = substr($className, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

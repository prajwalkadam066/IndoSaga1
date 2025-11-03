<?php
/**
 * Bootstrap file for IndoSaga API
 * Sets up paths, autoloader, and common configurations for cPanel hosting
 */

// Define base paths
define('BASE_PATH', dirname(__DIR__));
define('API_PATH', __DIR__);
define('STORAGE_PATH', API_PATH . '/storage');
define('CONFIG_PATH', API_PATH . '/config');
define('DATABASE_PATH', API_PATH . '/database');
define('TEMPLATES_PATH', API_PATH . '/templates');

// Autoload composer dependencies
if (file_exists(API_PATH . '/vendor/autoload.php')) {
    require_once API_PATH . '/vendor/autoload.php';
}

// Load environment variables if available
if (file_exists(BASE_PATH . '/.env')) {
    $lines = file(BASE_PATH . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        list($name, $value) = explode('=', $line, 2);
        $_ENV[trim($name)] = trim($value);
        putenv(trim($name) . '=' . trim($value));
    }
}

// Set error reporting for production
if ($_ENV['NODE_ENV'] === 'production' || getenv('NODE_ENV') === 'production') {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', STORAGE_PATH . '/logs/php_errors.log');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Common helper functions
function getEnvVar($key, $default = null) {
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

function logError($message, $context = []) {
    $logFile = STORAGE_PATH . '/logs/errors.log';
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = $context ? ' | Context: ' . json_encode($context) : '';
    file_put_contents($logFile, "[$timestamp] $message$contextStr\n", FILE_APPEND | LOCK_EX);
}

function sanitizePath($path) {
    // Prevent directory traversal
    $path = str_replace(['../', '..\\'], '', $path);
    return trim($path, '/\\');
}

// Create storage directories if they don't exist
$storageDirs = [
    STORAGE_PATH,
    STORAGE_PATH . '/data',
    STORAGE_PATH . '/logs', 
    STORAGE_PATH . '/uploads'
];

foreach ($storageDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Set timezone
date_default_timezone_set('Asia/Kolkata');

?>
<?php

/**
 * Entry Point - Aplikasi SIMAKU
 */

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
$logFile = dirname(__DIR__) . '/storage/logs/error_log';
ini_set('error_log', $logFile);

$writeLog = function (string $level, string $message, string $file = '', int $line = 0) use ($logFile) {
    $dir = dirname($logFile);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $date = date('d-M-Y H:i:s e');
    $location = $file !== '' ? " in {$file} on line {$line}" : '';
    @file_put_contents($logFile, "[{$date}] PHP {$level}: {$message}{$location}\n", FILE_APPEND);
};

set_error_handler(function (int $errno, string $errstr, string $errfile, int $errline) use ($writeLog) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    $writeLog('Error', $errstr, $errfile, $errline);
    return true;
});

set_exception_handler(function (\Throwable $e) use ($writeLog) {
    $writeLog('Uncaught ' . get_class($e), $e->getMessage() . "\n" . $e->getTraceAsString(), $e->getFile(), $e->getLine());
    if (PHP_SAPI !== 'cli') {
        http_response_code(500);
        echo 'Terjadi kesalahan pada server. Silakan coba beberapa saat lagi.';
    }
});

register_shutdown_function(function () use ($writeLog) {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        $writeLog('Fatal error', $error['message'], $error['file'], $error['line']);
    }
});

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Lax');
    if ($isHttps) {
        ini_set('session.cookie_secure', 1);
    }
    session_start();
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

spl_autoload_register(function ($class) {
    $class = str_replace('\\', '/', $class);
    $file = dirname(__DIR__) . '/app/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

require_once dirname(__DIR__) . '/app/Helpers/Security.php';

use Core\App;
use Core\Env;

// Load environment variables
Env::load(dirname(__DIR__) . '/.env');

$app = new App();

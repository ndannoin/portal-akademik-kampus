<?php
declare(strict_types=1);

$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if ($value !== '' && (($value[0] === '"' && str_ends_with($value, '"')) || ($value[0] === "'" && str_ends_with($value, "'")))) {
            $value = substr($value, 1, -1);
        }
        if ($key !== '') {
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
            }
            if (function_exists('putenv') && getenv($key) === false) {
                @putenv($key . '=' . $value);
            }
        }
    }
}

/**
 * Mengambil nilai environment dari getenv(), $_ENV, atau $_SERVER dengan fallback aman.
 */
function envValue(string $key, string $default = ''): string
{
    $val = getenv($key);
    if ($val === false) {
        $val = $_ENV[$key] ?? ($_SERVER[$key] ?? '');
    }
    $val = trim((string) $val);
    return $val !== '' ? $val : $default;
}

$appEnv = strtolower(envValue('APP_ENV', 'production'));
$appDebugRaw = getenv('APP_DEBUG');
if ($appDebugRaw === false) {
    $appDebugRaw = $_ENV['APP_DEBUG'] ?? ($_SERVER['APP_DEBUG'] ?? false);
}
$isDebug = $appDebugRaw !== false
    ? filter_var($appDebugRaw, FILTER_VALIDATE_BOOLEAN)
    : ($appEnv === 'local');

define('APP_DEBUG_MODE', $isDebug);

ini_set('display_errors', $isDebug ? '1' : '0');
ini_set('display_startup_errors', $isDebug ? '1' : '0');
ini_set('log_errors', '1');

/**
 * Memulai sesi PHP dengan parameter cookie yang aman.
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Koneksi database MySQL
require_once dirname(__DIR__) . '/database.php';

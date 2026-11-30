<?php
declare(strict_types=1);

// Ambil konfigurasi database dari environment (dimuat oleh includes/bootstrap.php)
$host = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? '127.0.0.1');
$dbname = trim((string)(getenv('DB_DATABASE') ?: ($_ENV['DB_DATABASE'] ?? 'akademikspace')));
$username = getenv('DB_USERNAME') ?: ($_ENV['DB_USERNAME'] ?? 'root');
$password = getenv('DB_PASSWORD');
if ($password === false) {
    $password = $_ENV['DB_PASSWORD'] ?? '';
}
$port = getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? '3306');

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        (string)$username,
        (string)$password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    error_log('Database connection error: ' . $e->getMessage());

    $debug = defined('APP_DEBUG_MODE') && APP_DEBUG_MODE;
    if (str_contains((string)($_SERVER['SCRIPT_NAME'] ?? ''), 'api.php')) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'message' => $debug ? 'Koneksi database gagal: ' . $e->getMessage() : 'Terjadi gangguan koneksi database server.'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    die($debug ? ('Koneksi database gagal: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')) : 'Sistem sedang mengalami gangguan koneksi database. Silakan hubungi administrator.');
}

<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Script ini hanya boleh dijalankan melalui Command Prompt/Terminal.\n");
}

require_once dirname(__DIR__) . '/includes/bootstrap.php';

function ask(string $label): string {
    fwrite(STDOUT, $label);
    return trim((string) fgets(STDIN));
}

$nama = ask('Nama admin: ');
$email = ask('Email admin: ');
fwrite(STDOUT, 'Password admin (minimal 8 karakter): ');
$password = trim((string) fgets(STDIN));

if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    fwrite(STDERR, "Data tidak valid. Nama wajib diisi, email harus valid, password minimal 8 karakter.\n");
    exit(1);
}

$stmt = $pdo->prepare('INSERT INTO admin_users (nama, email, password_hash) VALUES (?, ?, ?)');
try {
    $stmt->execute([$nama, strtolower($email), password_hash($password, PASSWORD_DEFAULT)]);
    fwrite(STDOUT, "Admin berhasil dibuat: {$email}\n");
} catch (PDOException $e) {
    $sqlState = (string)($e->errorInfo[0] ?? $e->getCode());
    if ($sqlState === '23000') {
        fwrite(STDERR, "Email tersebut sudah terdaftar sebagai admin.\n");
        exit(1);
    }
    throw $e;
}

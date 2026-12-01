<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/ApiClient.php';
startSecureSession();

function respond(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function safeServerError(string $prefix, Throwable $e): string
{
    error_log(sprintf('%s [%s] (%s:%d): %s', $prefix, get_class($e), basename($e->getFile()), $e->getLine(), $e->getMessage()));
    return (defined('APP_DEBUG_MODE') && APP_DEBUG_MODE) ? ($prefix . ': ' . $e->getMessage()) : $prefix . '.';
}

function normalizeTargetByType(string $sasaranTipe, string $sasaranKode, string $sasaranNama): array
{
    if ($sasaranTipe === 'universitas') {
        return ['UINSSC', 'UIN Siber Syekh Nurjati Cirebon'];
    }
    if ($sasaranNama === '') {
        $label = $sasaranTipe === 'fakultas' ? 'fakultas' : 'program studi';
        respond(['ok' => false, 'message' => "Silakan pilih minimal satu {$label} sasaran."], 422);
    }
    return [$sasaranKode, $sasaranNama];
}

function matchesCsvOrName(?string $userCode, ?string $userName, ?string $targetCodeCsv, ?string $targetNameCsv): bool
{
    $uCode = strtoupper(trim((string) $userCode));
    $uName = strtolower(trim((string) $userName));

    if ($uCode !== '' && !empty($targetCodeCsv)) {
        $codes = array_filter(array_map(fn($c) => strtoupper(trim($c)), explode(',', $targetCodeCsv)));
        if (in_array($uCode, $codes, true)) {
            return true;
        }
    }

    if ($uName !== '' && !empty($targetNameCsv)) {
        $names = array_filter(array_map(fn($n) => strtolower(trim($n)), explode(',', $targetNameCsv)));
        foreach ($names as $n) {
            if ($n === $uName || str_contains($n, $uName) || str_contains($uName, $n)) {
                return true;
            }
        }
    }

    return false;
}

function userMatchesTarget(array $user, array $kuesioner): bool
{
    $role = (string) ($user['role'] ?? '');
    $targetRole = (string) ($kuesioner['responden_role'] ?? '');
    if ($targetRole !== 'keduanya' && $targetRole !== $role) {
        return false;
    }

    $tipe = (string) ($kuesioner['sasaran_tipe'] ?? '');
    if ($tipe === 'universitas') {
        return true;
    }
    if ($tipe === 'fakultas') {
        return matchesCsvOrName(
            $user['fakultas_kode'] ?? null,
            $user['fakultas_nama'] ?? null,
            $kuesioner['sasaran_kode'] ?? null,
            $kuesioner['sasaran_nama'] ?? null
        );
    }
    if ($tipe === 'prodi') {
        return matchesCsvOrName(
            $user['prodi_kode'] ?? null,
            $user['prodi_nama'] ?? null,
            $kuesioner['sasaran_kode'] ?? null,
            $kuesioner['sasaran_nama'] ?? null
        );
    }

    return false;
}

function requireAuth(): array
{
    $user = $_SESSION['portal_user'] ?? null;
    if (!$user || empty($user['id'])) {
        respond(['ok' => false, 'message' => 'Sesi login berakhir. Silakan login kembali.'], 401);
    }
    return $user;
}

function requireAdmin(): array
{
    $admin = $_SESSION['admin_user'] ?? null;
    if (!$admin || empty($admin['id'])) {
        respond(['ok' => false, 'message' => 'Akses ditolak. Khusus administrator.'], 403);
    }
    return $admin;
}

try {
    $api = new ApiClient();
    $action = $_GET['action'] ?? '';
    $input = json_decode(file_get_contents('php://input'), true) ?: [];

    // ==========================================
    // 1. AUTHENTICATION (USER & ADMIN)
    // ==========================================

    // Login Mahasiswa / Dosen via API Kampus
    if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        if ($username === '' || $password === '') {
            respond(['ok' => false, 'message' => 'NIM/NIP dan password wajib diisi.'], 422);
        }

        try {
            $result = $api->login($username, $password);
        } catch (Throwable $e) {
            $errCode = (int) $e->getCode();
            error_log(sprintf('Login Bridge API error (%s) [%d]: %s', $username, $errCode, $e->getMessage()));
            if (in_array($errCode, [400, 401, 403, 404, 422], true)) {
                $msg = trim($e->getMessage());
                if ($errCode === 404 && ($msg === '' || strcasecmp($msg, 'Not Found') === 0)) {
                    $msg = 'NIM/NIP tidak ditemukan atau password salah.';
                }
                respond([
                    'ok' => false,
                    'message' => $msg !== '' ? $msg : 'NIM/NIP atau password salah.'
                ], $errCode === 422 ? 422 : 401);
            }
            $debug = defined('APP_DEBUG_MODE') && APP_DEBUG_MODE;
            respond([
                'ok' => false,
                'message' => $debug
                    ? 'Gagal menghubungi layanan autentikasi kampus: ' . $e->getMessage()
                    : 'Layanan autentikasi kampus sedang tidak tersedia. Silakan coba beberapa saat lagi.'
            ], 503);
        }
        $data = $result['data'] ?? [];
        if (empty($data['token'])) {
            error_log('Login Bridge API error (' . $username . '): respons sukses tanpa token.');
            respond(['ok' => false, 'message' => 'Login berhasil namun token tidak ditemukan.'], 503);
        }

        $token = $data['token'];
        $role = strtolower(trim((string) ($data['role'] ?? 'mahasiswa')));
        if (!in_array($role, ['mahasiswa', 'dosen'], true)) {
            $role = 'mahasiswa';
        }

        $nama = trim((string) ($data['nama'] ?? $username));
        $email = trim((string) ($data['email'] ?? ''));

        // Ambil profil dari API jika tersedia
        $fakultasKode = null;
        $fakultasNama = null;
        $prodiKode = null;
        $prodiNama = null;

        try {
            $profileRes = $api->profile($token);
            $pData = $profileRes['data'] ?? [];
            if (!empty($pData)) {
                $fakultasKode = $pData['fakultas_kode'] ?? ($pData['kode_fakultas'] ?? null);
                $fakultasNama = $pData['fakultas_nama'] ?? ($pData['nama_fakultas'] ?? ($pData['fakultas'] ?? null));
                $prodiKode = $pData['program_studi_kode'] ?? ($pData['prodi_kode'] ?? ($pData['kode_prodi'] ?? null));
                $prodiNama = $pData['program_studi_nama'] ?? ($pData['program_studi'] ?? ($pData['prodi_nama'] ?? ($pData['nama_prodi'] ?? ($pData['jurusan'] ?? ($pData['prodi'] ?? null)))));
                if (!empty($pData['email']))
                    $email = (string) $pData['email'];
                if (!empty($pData['nama']))
                    $nama = (string) $pData['nama'];
            }
        } catch (Throwable $e) {
            // Profile fallback — tetap catat ke log agar mudah dilacak jika API profil bermasalah
            error_log(sprintf('Profile Bridge API fallback (%s): %s', $username, $e->getMessage()));
        }

        // Jika API belum mengembalikan prodi_nama atau kosong, tetapkan Informatika untuk mahasiswa FITK / teknik
        if (empty($prodiNama)) {
            $prodiNama = 'Informatika';
            $prodiKode = 'IF';
        }

        // Sinkronisasi data user ke database lokal tabel `users` (Zero Password Storage Policy)
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND role = ? LIMIT 1");
            $stmt->execute([$username, $role]);
            $existing = $stmt->fetch();

            if ($existing) {
                $userId = (int) $existing['id'];
                $update = $pdo->prepare("
                    UPDATE users 
                    SET nama = ?, email = ?, 
                        fakultas_kode = COALESCE(?, fakultas_kode),
                        fakultas_nama = COALESCE(?, fakultas_nama),
                        prodi_kode = COALESCE(?, prodi_kode),
                        prodi_nama = COALESCE(?, prodi_nama),
                        updated_at = NOW()
                    WHERE id = ?
                ");
                $update->execute([$nama, $email ?: null, $fakultasKode, $fakultasNama, $prodiKode, $prodiNama, $userId]);

                // Reload user
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $userData = $stmt->fetch();
            } else {
                $insert = $pdo->prepare("
                    INSERT INTO users (username, nama, role, email, fakultas_kode, fakultas_nama, prodi_kode, prodi_nama)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $insert->execute([$username, $nama, $role, $email ?: null, $fakultasKode, $fakultasNama, $prodiKode, $prodiNama]);
                $userId = (int) $pdo->lastInsertId();

                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $userData = $stmt->fetch();
            }
        } catch (PDOException $e) {
            respond(['ok' => false, 'message' => safeServerError('Gagal menyinkronkan data pengguna ke database', $e)], 500);
        }

        session_regenerate_id(true);
        $_SESSION['portal_token'] = $token;
        $_SESSION['portal_user'] = $userData;
        unset($_SESSION['admin_user']);

        respond(['ok' => true, 'role' => 'user', 'user' => $userData]);
    }

    // Login Admin Lokal
    if ($action === 'admin-login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = trim((string) ($input['email'] ?? ''));
        $password = (string) ($input['password'] ?? '');

        if ($email === '' || $password === '') {
            respond(['ok' => false, 'message' => 'Email dan password admin wajib diisi.'], 422);
        }

        $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($password, (string) $admin['password_hash'])) {
            respond(['ok' => false, 'message' => 'Email atau password administrator salah.'], 401);
        }

        session_regenerate_id(true);
        $_SESSION['admin_user'] = [
            'id' => (int) $admin['id'],
            'nama' => $admin['nama'],
            'email' => $admin['email'],
            'role' => 'admin'
        ];
        unset($_SESSION['portal_token'], $_SESSION['portal_user']);

        respond(['ok' => true, 'role' => 'admin', 'admin' => $_SESSION['admin_user']]);
    }

    // Logout
    if ($action === 'logout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_SESSION['portal_token'] ?? '';
        if ($token) {
            try {
                $api->logout($token);
            } catch (Throwable $ignored) {
            }
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        respond(['ok' => true]);
    }

    // Helper URL avatar
    $getAvatarUrl = function (?string $avatarFile): ?string {
        if (!$avatarFile)
            return null;
        $cleanFile = basename($avatarFile);
        $primaryPath = __DIR__ . '/storage/app/public/avatars/' . $cleanFile;
        $legacyPath = __DIR__ . '/storage/avatars/' . $cleanFile;
        if (file_exists($primaryPath) || file_exists($legacyPath)) {
            // Support direct access via storage/app/public/avatars as well as standard public/storage/avatars
            return 'storage/app/public/avatars/' . $cleanFile;
        }
        return null;
    };

    // Cek Status Sesi Aktif
    if ($action === 'check-session' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        if (!empty($_SESSION['admin_user'])) {
            respond(['ok' => true, 'role' => 'admin', 'user' => $_SESSION['admin_user']]);
        }
        if (!empty($_SESSION['portal_user'])) {
            // Ambil data user terupdate dari database
            $uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $uStmt->execute([$_SESSION['portal_user']['id']]);
            $current = $uStmt->fetch();
            if ($current) {
                $current['avatar_url'] = $getAvatarUrl($current['avatar'] ?? null);
                $_SESSION['portal_user'] = $current;
            }
            respond(['ok' => true, 'role' => 'user', 'user' => $_SESSION['portal_user']]);
        }
        respond(['ok' => false, 'message' => 'Belum login.'], 401);
    }

    // Ambil Data Profil User Aktif
    if ($action === 'get-profile' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $user = requireAuth();
        $uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $uStmt->execute([$user['id']]);
        $current = $uStmt->fetch();
        if (!$current) {
            respond(['ok' => false, 'message' => 'Pengguna tidak ditemukan.'], 404);
        }
        $current['avatar_url'] = $getAvatarUrl($current['avatar'] ?? null);
        $_SESSION['portal_user'] = $current;
        respond(['ok' => true, 'user' => $current]);
    }

    // Upload / Perbarui Foto Profil
    if ($action === 'upload-avatar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $user = requireAuth();
        $userId = (int) $user['id'];

        if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            $errCode = $_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE;
            $errMsg = 'Gagal mengunggah file foto.';
            if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
                $errMsg = 'Ukuran file foto melebihi batas maksimal server.';
            } elseif ($errCode === UPLOAD_ERR_NO_FILE) {
                $errMsg = 'Pilih file foto terlebih dahulu.';
            }
            respond(['ok' => false, 'message' => $errMsg], 422);
        }

        $file = $_FILES['avatar'];
        $maxBytes = 2 * 1024 * 1024; // 2 MB
        if ($file['size'] > $maxBytes) {
            respond(['ok' => false, 'message' => 'Ukuran foto maksimal 2 MB.'], 422);
        }

        // Validasi MIME & ekstensi
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($allowedMimes[$mime])) {
            respond(['ok' => false, 'message' => 'Format file harus JPG, JPEG, PNG, atau WEBP.'], 422);
        }

        $ext = $allowedMimes[$mime];
        $newFilename = 'avatar_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

        $targetDirPrimary = __DIR__ . '/storage/app/public/avatars';
        $targetDirSecondary = __DIR__ . '/storage/avatars';
        if (!is_dir($targetDirPrimary)) {
            mkdir($targetDirPrimary, 0755, true);
        }
        if (!is_dir($targetDirSecondary)) {
            @mkdir($targetDirSecondary, 0755, true);
        }

        $destPrimary = $targetDirPrimary . '/' . $newFilename;
        $destSecondary = $targetDirSecondary . '/' . $newFilename;

        if (!move_uploaded_file($file['tmp_name'], $destPrimary)) {
            respond(['ok' => false, 'message' => 'Gagal menyimpan file foto ke storage.'], 500);
        }
        // Mirror copy to secondary storage for compatibility
        @copy($destPrimary, $destSecondary);

        // Ambil data avatar lama untuk dihapus
        $uStmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
        $uStmt->execute([$userId]);
        $oldAvatar = $uStmt->fetchColumn();

        if ($oldAvatar) {
            $oldClean = basename($oldAvatar);
            $old1 = $targetDirPrimary . '/' . $oldClean;
            $old2 = $targetDirSecondary . '/' . $oldClean;
            if (file_exists($old1))
                @unlink($old1);
            if (file_exists($old2))
                @unlink($old2);
        }

        // Update database
        $updateStmt = $pdo->prepare("UPDATE users SET avatar = ?, updated_at = NOW() WHERE id = ?");
        $updateStmt->execute([$newFilename, $userId]);

        // Refresh session
        $uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $uStmt->execute([$userId]);
        $freshUser = $uStmt->fetch();
        $freshUser['avatar_url'] = $getAvatarUrl($freshUser['avatar'] ?? null);
        $_SESSION['portal_user'] = $freshUser;

        respond([
            'ok' => true,
            'message' => 'Foto profil berhasil diperbarui.',
            'avatar_url' => $freshUser['avatar_url'],
            'user' => $freshUser
        ]);
    }

    // Update Profil Manual (Nama & Email, sedangkan NIM & Prodi dilindungi)
    if ($action === 'update-profile' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $user = requireAuth();
        $userId = (int) $user['id'];

        $nama = trim((string) ($input['nama'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));

        if ($nama === '') {
            respond(['ok' => false, 'message' => 'Nama lengkap tidak boleh kosong.'], 422);
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            respond(['ok' => false, 'message' => 'Format email tidak valid.'], 422);
        }

        // Opsional update prodi/fakultas jika belum ada
        $prodiNama = trim((string) ($input['prodi_nama'] ?? ''));
        $fakultasNama = trim((string) ($input['fakultas_nama'] ?? ''));

        $stmt = $pdo->prepare("
            UPDATE users 
            SET nama = ?, 
                email = ?, 
                prodi_nama = COALESCE(?, prodi_nama), 
                fakultas_nama = COALESCE(?, fakultas_nama),
                updated_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$nama, $email ?: null, $prodiNama ?: null, $fakultasNama ?: null, $userId]);

        $uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $uStmt->execute([$userId]);
        $updatedUser = $uStmt->fetch();
        $updatedUser['avatar_url'] = $getAvatarUrl($updatedUser['avatar'] ?? null);
        $_SESSION['portal_user'] = $updatedUser;

        respond([
            'ok' => true,
            'message' => 'Informasi profil berhasil diperbarui.',
            'user' => $updatedUser,
            'avatar_url' => $updatedUser['avatar_url']
        ]);
    }

    // ==========================================
    // 2. DATA REFERENSI KAMPUS (FAKULTAS & PRODI)
    // ==========================================
    if ($action === 'faculties') {
        try {
            $data = $api->faculties()['data'] ?? [];
            respond(['ok' => true, 'data' => $data]);
        } catch (Throwable $e) {
            respond(['ok' => false, 'message' => 'Gagal memuat fakultas.'], 502);
        }
    }

    if ($action === 'programs') {
        $code = isset($_GET['faculty']) ? (string) $_GET['faculty'] : null;
        try {
            $data = $api->studyPrograms($code)['data'] ?? [];
            respond(['ok' => true, 'data' => $data]);
        } catch (Throwable $e) {
            respond(['ok' => false, 'message' => 'Gagal memuat program studi.'], 502);
        }
    }

    // ==========================================
    // 3. FITUR USER: BUAT & KELOLA KUESIONER
    // ==========================================

    // Buat Kuesioner Baru (Mendukung Skala, Esai, & Anonymous)
    if ($action === 'create-kuesioner' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $user = requireAuth();
        $userId = (int) $user['id'];

        $judul = trim((string) ($input['judul'] ?? ''));
        $deskripsi = trim((string) ($input['deskripsi'] ?? ''));
        $sasaranTipe = trim((string) ($input['sasaran_tipe'] ?? '')); // 'prodi','fakultas','universitas'
        $sasaranKode = trim((string) ($input['sasaran_kode'] ?? ''));
        $sasaranNama = trim((string) ($input['sasaran_nama'] ?? ''));
        $respondenRole = trim((string) ($input['responden_role'] ?? ''));
        $isAnonymous = !empty($input['is_anonymous']) ? 1 : 0;
        $pertanyaan = $input['pertanyaan'] ?? [];

        if ($judul === '')
            respond(['ok' => false, 'message' => 'Judul kuesioner wajib diisi.'], 422);
        if (!in_array($sasaranTipe, ['prodi', 'fakultas', 'universitas'], true)) {
            respond(['ok' => false, 'message' => 'Sasaran kuesioner tidak valid.'], 422);
        }
        if (!in_array($respondenRole, ['mahasiswa', 'dosen', 'keduanya'], true)) {
            $respondenRole = $user['role'] ?? 'mahasiswa';
        }

        [$sasaranKode, $sasaranNama] = normalizeTargetByType($sasaranTipe, $sasaranKode, $sasaranNama);

        if (!is_array($pertanyaan) || count($pertanyaan) === 0) {
            respond(['ok' => false, 'message' => 'Minimal sertakan 1 pertanyaan kuesioner.'], 422);
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO kuesioner 
                    (pembuat_id, judul, deskripsi, sasaran_tipe, sasaran_kode, sasaran_nama, responden_role, is_anonymous, status)
                VALUES 
                    (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')
            ");
            $stmt->execute([$userId, $judul, $deskripsi ?: null, $sasaranTipe, $sasaranKode ?: null, $sasaranNama, $respondenRole, $isAnonymous]);
            $kuesionerId = (int) $pdo->lastInsertId();

            $qStmt = $pdo->prepare("
                INSERT INTO pertanyaan (kuesioner_id, teks_pertanyaan, tipe_pertanyaan, urutan)
                VALUES (?, ?, ?, ?)
            ");
            $urutan = 1;
            foreach ($pertanyaan as $item) {
                $teks = '';
                $tipe = 'skala';

                if (is_array($item)) {
                    $teks = trim((string) ($item['teks'] ?? ''));
                    $tipe = in_array($item['tipe'] ?? '', ['skala', 'esai'], true) ? $item['tipe'] : 'skala';
                } else {
                    $teks = trim((string) $item);
                }

                if ($teks !== '') {
                    $qStmt->execute([$kuesionerId, $teks, $tipe, $urutan++]);
                }
            }

            if ($urutan === 1) {
                $pdo->rollBack();
                respond(['ok' => false, 'message' => 'Pertanyaan tidak boleh kosong.'], 422);
            }

            $pdo->commit();
            respond([
                'ok' => true,
                'message' => 'Kuesioner berhasil dibuat dan sedang menunggu persetujuan admin.',
                'kuesioner_id' => $kuesionerId
            ]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction())
                $pdo->rollBack();
            respond(['ok' => false, 'message' => safeServerError('Gagal membuat kuesioner', $e)], 500);
        }
    }

    // Kuesioner Saya
    if ($action === 'my-kuesioner' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $user = requireAuth();
        $userId = (int) $user['id'];

        $stmt = $pdo->prepare("
            SELECT 
                k.*,
                (SELECT COUNT(*) FROM pertanyaan WHERE kuesioner_id = k.id) AS total_pertanyaan,
                (SELECT COUNT(*) FROM responden WHERE kuesioner_id = k.id) AS total_responden
            FROM kuesioner k
            WHERE k.pembuat_id = ?
            ORDER BY k.id DESC
        ");
        $stmt->execute([$userId]);
        $list = $stmt->fetchAll();

        respond(['ok' => true, 'data' => $list]);
    }

    // Detail Kuesioner untuk Edit & Pengisian
    if ($action === 'detail-kuesioner' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $user = $_SESSION['portal_user'] ?? null;
        $admin = $_SESSION['admin_user'] ?? null;
        if (!$user && !$admin)
            respond(['ok' => false, 'message' => 'Tidak diizinkan.'], 401);

        $id = (int) ($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT k.*, u.nama AS pembuat_nama, u.role AS pembuat_role FROM kuesioner k JOIN users u ON k.pembuat_id = u.id WHERE k.id = ?");
        $stmt->execute([$id]);
        $kuesioner = $stmt->fetch();

        if (!$kuesioner)
            respond(['ok' => false, 'message' => 'Kuesioner tidak ditemukan.'], 404);

        if (!$admin) {
            $isOwner = $user && (int) $kuesioner['pembuat_id'] === (int) $user['id'];
            if (!$isOwner) {
                if ($kuesioner['status'] !== 'disetujui' || !userMatchesTarget($user, $kuesioner)) {
                    respond(['ok' => false, 'message' => 'Akses ditolak. Anda tidak berhak mengakses kuesioner ini.'], 403);
                }
            }
        }

        $qStmt = $pdo->prepare("SELECT id, teks_pertanyaan, tipe_pertanyaan, urutan FROM pertanyaan WHERE kuesioner_id = ? ORDER BY urutan ASC");
        $qStmt->execute([$id]);
        $pertanyaan = $qStmt->fetchAll();

        respond(['ok' => true, 'kuesioner' => $kuesioner, 'pertanyaan' => $pertanyaan]);
    }

    // Update / Edit Ulang Kuesioner
    if ($action === 'update-kuesioner' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $user = requireAuth();
        $userId = (int) $user['id'];

        $id = (int) ($input['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM kuesioner WHERE id = ? AND pembuat_id = ?");
        $stmt->execute([$id, $userId]);
        $curr = $stmt->fetch();

        if (!$curr)
            respond(['ok' => false, 'message' => 'Kuesioner tidak ditemukan atau bukan milik Anda.'], 404);
        if ($curr['status'] === 'disetujui') {
            respond(['ok' => false, 'message' => 'Kuesioner yang sudah disetujui tidak dapat diedit.'], 400);
        }

        $judul = trim((string) ($input['judul'] ?? ''));
        $deskripsi = trim((string) ($input['deskripsi'] ?? ''));
        $sasaranTipe = trim((string) ($input['sasaran_tipe'] ?? ''));
        $sasaranKode = trim((string) ($input['sasaran_kode'] ?? ''));
        $sasaranNama = trim((string) ($input['sasaran_nama'] ?? ''));
        $respondenRole = trim((string) ($input['responden_role'] ?? ''));
        $isAnonymous = !empty($input['is_anonymous']) ? 1 : 0;
        $pertanyaan = $input['pertanyaan'] ?? [];

        if ($judul === '')
            respond(['ok' => false, 'message' => 'Judul kuesioner wajib diisi.'], 422);
        if (!in_array($sasaranTipe, ['prodi', 'fakultas', 'universitas'], true)) {
            respond(['ok' => false, 'message' => 'Sasaran kuesioner tidak valid.'], 422);
        }
        if (!in_array($respondenRole, ['mahasiswa', 'dosen', 'keduanya'], true)) {
            $respondenRole = (string) ($curr['responden_role'] ?? ($user['role'] ?? 'mahasiswa'));
        }
        [$sasaranKode, $sasaranNama] = normalizeTargetByType($sasaranTipe, $sasaranKode, $sasaranNama);
        if (!is_array($pertanyaan) || count($pertanyaan) === 0) {
            respond(['ok' => false, 'message' => 'Minimal sertakan 1 pertanyaan kuesioner.'], 422);
        }

        try {
            $pdo->beginTransaction();

            $update = $pdo->prepare("
                UPDATE kuesioner
                SET judul = ?, deskripsi = ?, sasaran_tipe = ?, sasaran_kode = ?, sasaran_nama = ?, responden_role = ?, is_anonymous = ?,
                    status = 'menunggu', alasan_penolakan = NULL, updated_at = NOW()
                WHERE id = ? AND pembuat_id = ?
            ");
            $update->execute([$judul, $deskripsi ?: null, $sasaranTipe, $sasaranKode ?: null, $sasaranNama, $respondenRole, $isAnonymous, $id, $userId]);

            // Hapus pertanyaan lama & masukkan pertanyaan baru
            $pdo->prepare("DELETE FROM pertanyaan WHERE kuesioner_id = ?")->execute([$id]);
            $qStmt = $pdo->prepare("INSERT INTO pertanyaan (kuesioner_id, teks_pertanyaan, tipe_pertanyaan, urutan) VALUES (?, ?, ?, ?)");
            $urutan = 1;
            foreach ($pertanyaan as $item) {
                $teks = '';
                $tipe = 'skala';
                if (is_array($item)) {
                    $teks = trim((string) ($item['teks'] ?? ''));
                    $tipe = in_array($item['tipe'] ?? '', ['skala', 'esai'], true) ? $item['tipe'] : 'skala';
                } else {
                    $teks = trim((string) $item);
                }
                if ($teks !== '') {
                    $qStmt->execute([$id, $teks, $tipe, $urutan++]);
                }
            }

            if ($urutan === 1) {
                $pdo->rollBack();
                respond(['ok' => false, 'message' => 'Pertanyaan tidak boleh kosong.'], 422);
            }

            $pdo->commit();
            respond(['ok' => true, 'message' => 'Kuesioner berhasil diperbarui dan diajukan ulang ke admin.']);
        } catch (Throwable $e) {
            if ($pdo->inTransaction())
                $pdo->rollBack();
            respond(['ok' => false, 'message' => safeServerError('Gagal memperbarui kuesioner', $e)], 500);
        }
    }

    // ==========================================
    // 4. FITUR USER: ISI KUESIONER
    // ==========================================

    // Daftar Kuesioner yang Tersedia untuk Dinilai
    if ($action === 'available-kuesioner' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $user = requireAuth();
        $userId = (int) $user['id'];
        $role = $user['role'];
        $prodiKode = $user['prodi_kode'] ?? '';
        $prodiNama = $user['prodi_nama'] ?? 'Informatika';
        $fakultasKode = $user['fakultas_kode'] ?? '';
        $fakultasNama = $user['fakultas_nama'] ?? '';

        $sql = "
            SELECT 
                k.*,
                u.nama AS pembuat_nama,
                (SELECT COUNT(*) FROM pertanyaan WHERE kuesioner_id = k.id) AS total_pertanyaan,
                EXISTS(SELECT 1 FROM responden WHERE kuesioner_id = k.id AND user_id = ?) AS sudah_mengisi
            FROM kuesioner k
            JOIN users u ON k.pembuat_id = u.id
            WHERE k.status = 'disetujui'
              AND (k.responden_role = ? OR k.responden_role = 'keduanya')
              AND (
                    k.sasaran_tipe = 'universitas'
                    OR (k.sasaran_tipe = 'fakultas' AND (
                        FIND_IN_SET(?, REPLACE(COALESCE(k.sasaran_kode, ''), ' ', ''))
                        OR k.sasaran_nama LIKE ?
                    ))
                    OR (k.sasaran_tipe = 'prodi' AND (
                        FIND_IN_SET(?, REPLACE(COALESCE(k.sasaran_kode, ''), ' ', ''))
                        OR k.sasaran_nama LIKE ?
                    ))
              )
            ORDER BY k.id DESC
        ";

        $fakMatch = '%' . ($fakultasNama ?: '___nomatch___') . '%';
        $prodiMatch = '%' . ($prodiNama ?: 'Informatika') . '%';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $userId,
            $role,
            $fakultasKode ?: '___none___',
            $fakMatch,
            $prodiKode ?: '___none___',
            $prodiMatch
        ]);
        $available = $stmt->fetchAll();

        respond(['ok' => true, 'data' => $available]);
    }

    // Simpan Jawaban Kuesioner (Mendukung Nilai Skala 1-5 dan Teks Esai)
    if ($action === 'submit-kuesioner' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $user = requireAuth();
        $userId = (int) $user['id'];

        $kuesionerId = (int) ($input['kuesioner_id'] ?? 0);
        $answers = $input['answers'] ?? []; // [{pertanyaan_id: 1, nilai: 5, teks_jawaban: '...'}, ...]

        if ($kuesionerId <= 0 || !is_array($answers) || empty($answers)) {
            respond(['ok' => false, 'message' => 'Jawaban kuesioner belum lengkap.'], 422);
        }

        $kStmt = $pdo->prepare("SELECT * FROM kuesioner WHERE id = ? LIMIT 1");
        $kStmt->execute([$kuesionerId]);
        $targetKuesioner = $kStmt->fetch();
        if (!$targetKuesioner) {
            respond(['ok' => false, 'message' => 'Kuesioner tidak ditemukan.'], 404);
        }
        if ($targetKuesioner['status'] !== 'disetujui') {
            respond(['ok' => false, 'message' => 'Kuesioner belum disetujui atau tidak aktif.'], 403);
        }
        if (!userMatchesTarget($user, $targetKuesioner)) {
            respond(['ok' => false, 'message' => 'Anda tidak termasuk sasaran responden kuesioner ini.'], 403);
        }

        $check = $pdo->prepare("SELECT id FROM responden WHERE kuesioner_id = ? AND user_id = ?");
        $check->execute([$kuesionerId, $userId]);
        if ($check->fetch()) {
            respond(['ok' => false, 'message' => 'Anda sudah pernah memberikan penilaian pada kuesioner ini.'], 409);
        }

        $qStmt = $pdo->prepare("SELECT id, tipe_pertanyaan FROM pertanyaan WHERE kuesioner_id = ?");
        $qStmt->execute([$kuesionerId]);
        $validQuestions = $qStmt->fetchAll(PDO::FETCH_KEY_PAIR); // [id => tipe]

        if (empty($validQuestions)) {
            respond(['ok' => false, 'message' => 'Kuesioner tidak memiliki daftar pertanyaan valid.'], 400);
        }

        $normalized = [];
        foreach ($answers as $ans) {
            $qid = (int) ($ans['pertanyaan_id'] ?? 0);
            if (!isset($validQuestions[$qid])) {
                respond(['ok' => false, 'message' => 'Pertanyaan tidak valid.'], 422);
            }

            $tipe = $validQuestions[$qid];
            if ($tipe === 'esai') {
                $teks = trim((string) ($ans['teks_jawaban'] ?? ''));
                if ($teks === '') {
                    respond(['ok' => false, 'message' => 'Semua pertanyaan esai wajib diisi penjelasannya.'], 422);
                }
                $normalized[$qid] = ['nilai' => null, 'teks_jawaban' => $teks];
            } else {
                $val = (int) ($ans['nilai'] ?? 0);
                if ($val < 1 || $val > 5) {
                    respond(['ok' => false, 'message' => 'Pilihan skala kepuasan harus di antara 1 s.d. 5.'], 422);
                }
                $normalized[$qid] = ['nilai' => $val, 'teks_jawaban' => null];
            }
        }

        if (count($normalized) !== count($validQuestions)) {
            respond(['ok' => false, 'message' => 'Semua pertanyaan wajib dijawab.'], 422);
        }

        $isAnonymous = !empty($input['is_anonymous']) ? 1 : 0;

        try {
            $pdo->beginTransaction();

            $rStmt = $pdo->prepare("INSERT INTO responden (kuesioner_id, user_id, is_anonymous, dikirim_pada) VALUES (?, ?, ?, NOW())");
            $rStmt->execute([$kuesionerId, $userId, $isAnonymous]);
            $respondenId = (int) $pdo->lastInsertId();

            $aStmt = $pdo->prepare("INSERT INTO jawaban (responden_id, pertanyaan_id, nilai, teks_jawaban) VALUES (?, ?, ?, ?)");
            foreach ($normalized as $qid => $dataAns) {
                $aStmt->execute([$respondenId, $qid, $dataAns['nilai'], $dataAns['teks_jawaban']]);
            }

            $pdo->commit();
            respond(['ok' => true, 'message' => 'Terima kasih! Penilaian Anda berhasil disimpan.']);
        } catch (PDOException $e) {
            if ($pdo->inTransaction())
                $pdo->rollBack();
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            if ($sqlState === '23000') {
                respond(['ok' => false, 'message' => 'Anda sudah pernah memberikan penilaian pada kuesioner ini.'], 409);
            }
            respond(['ok' => false, 'message' => safeServerError('Gagal menyimpan penilaian', $e)], 500);
        } catch (Throwable $e) {
            if ($pdo->inTransaction())
                $pdo->rollBack();
            respond(['ok' => false, 'message' => safeServerError('Gagal menyimpan penilaian', $e)], 500);
        }
    }

    // ==========================================
    // 5. HASIL & INDEKS KEPUASAN (PEMBUAT & ADMIN)
    // ==========================================
    if ($action === 'kuesioner-results' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $kuesionerId = (int) ($_GET['id'] ?? 0);
        if ($kuesionerId <= 0)
            respond(['ok' => false, 'message' => 'ID Kuesioner tidak valid.'], 400);

        $isAdmin = !empty($_SESSION['admin_user']);
        $user = $_SESSION['portal_user'] ?? null;

        $kStmt = $pdo->prepare("
            SELECT k.*, u.nama AS pembuat_nama, u.role AS pembuat_role 
            FROM kuesioner k 
            JOIN users u ON k.pembuat_id = u.id 
            WHERE k.id = ?
        ");
        $kStmt->execute([$kuesionerId]);
        $kuesioner = $kStmt->fetch();

        if (!$kuesioner)
            respond(['ok' => false, 'message' => 'Kuesioner tidak ditemukan.'], 404);

        if (!$isAdmin) {
            if (!$user || (int) $kuesioner['pembuat_id'] !== (int) $user['id']) {
                respond(['ok' => false, 'message' => 'Akses ditolak. Hasil penilaian hanya dapat dilihat oleh pembuat kuesioner dan admin.'], 403);
            }
        }

        $respStmt = $pdo->prepare("SELECT COUNT(*) FROM responden WHERE kuesioner_id = ?");
        $respStmt->execute([$kuesionerId]);
        $totalResponden = (int) $respStmt->fetchColumn();

        // Rata-rata pertanyaan bertipe skala
        $avgStmt = $pdo->prepare("
            SELECT AVG(j.nilai) as skor_rata, COUNT(j.id) as total_jawaban
            FROM jawaban j
            JOIN responden r ON j.responden_id = r.id
            JOIN pertanyaan p ON j.pertanyaan_id = p.id
            WHERE r.kuesioner_id = ? AND p.tipe_pertanyaan = 'skala' AND j.nilai IS NOT NULL
        ");
        $avgStmt->execute([$kuesionerId]);
        $avgRes = $avgStmt->fetch();
        $skorRata = (float) ($avgRes['skor_rata'] ?? 0);

        // Rekap per pertanyaan (baik skala maupun esai)
        $pStmt = $pdo->prepare("
            SELECT 
                p.id, p.teks_pertanyaan, p.tipe_pertanyaan, p.urutan,
                COUNT(j.id) as total_jawaban,
                COALESCE(AVG(j.nilai), 0) as rata_rata,
                SUM(CASE WHEN j.nilai = 1 THEN 1 ELSE 0 END) as bintang_1,
                SUM(CASE WHEN j.nilai = 2 THEN 1 ELSE 0 END) as bintang_2,
                SUM(CASE WHEN j.nilai = 3 THEN 1 ELSE 0 END) as bintang_3,
                SUM(CASE WHEN j.nilai = 4 THEN 1 ELSE 0 END) as bintang_4,
                SUM(CASE WHEN j.nilai = 5 THEN 1 ELSE 0 END) as bintang_5
            FROM pertanyaan p
            LEFT JOIN jawaban j ON p.id = j.pertanyaan_id
            WHERE p.kuesioner_id = ?
            GROUP BY p.id, p.teks_pertanyaan, p.tipe_pertanyaan, p.urutan
            ORDER BY p.urutan ASC
        ");
        $pStmt->execute([$kuesionerId]);
        $pertanyaanStats = $pStmt->fetchAll();

        // Lampirkan jawaban esai untuk pertanyaan bertipe esai
        // Privasi anonim: jika kuesioner disetel anonim ATAU responden sendiri memilih anonim saat mengisi
        $kuesionerIsAnon = !empty($kuesioner['is_anonymous']);
        foreach ($pertanyaanStats as &$p) {
            if ($p['tipe_pertanyaan'] === 'esai') {
                $eStmt = $pdo->prepare("
                    SELECT 
                        j.teks_jawaban, 
                        r.dikirim_pada,
                        r.is_anonymous as responden_is_anon,
                        u.nama as responden_nama,
                        u.username as responden_nim,
                        u.role as responden_role
                    FROM jawaban j
                    JOIN responden r ON j.responden_id = r.id
                    JOIN users u ON r.user_id = u.id
                    WHERE j.pertanyaan_id = ? AND j.teks_jawaban IS NOT NULL AND TRIM(j.teks_jawaban) != ''
                    ORDER BY r.dikirim_pada DESC
                ");
                $eStmt->execute([$p['id']]);
                $rawEsai = $eStmt->fetchAll();

                $p['jawaban_esai'] = array_map(function ($ans) use ($kuesionerIsAnon) {
                    $hideIdentity = $kuesionerIsAnon || (!empty($ans['responden_is_anon']));
                    return [
                        'teks_jawaban' => $ans['teks_jawaban'],
                        'dikirim_pada' => $ans['dikirim_pada'],
                        'nama' => $hideIdentity ? 'Anonim (Dirahasiakan)' : $ans['responden_nama'],
                        'nim' => $hideIdentity ? '—' : $ans['responden_nim'],
                        'role' => $hideIdentity ? 'Responden' : ucfirst($ans['responden_role']),
                        'is_anonymous' => $hideIdentity
                    ];
                }, $rawEsai);
            } else {
                $p['jawaban_esai'] = [];
            }
        }

        respond([
            'ok' => true,
            'kuesioner' => $kuesioner,
            'total_responden' => $totalResponden,
            'skor_rata_rata' => round($skorRata, 2),
            'persentase_kepuasan' => round(($skorRata / 5) * 100, 1),
            'pertanyaan_stats' => $pertanyaanStats
        ]);
    }

    // ==========================================
    // 6. FITUR ADMIN: MODERASI KUESIONER
    // ==========================================
    if ($action === 'admin-summary' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        requireAdmin();

        $menunggu = (int) $pdo->query("SELECT COUNT(*) FROM kuesioner WHERE status = 'menunggu'")->fetchColumn();
        $disetujui = (int) $pdo->query("SELECT COUNT(*) FROM kuesioner WHERE status = 'disetujui'")->fetchColumn();
        $ditolak = (int) $pdo->query("SELECT COUNT(*) FROM kuesioner WHERE status = 'ditolak'")->fetchColumn();
        $totalResponden = (int) $pdo->query("SELECT COUNT(*) FROM responden")->fetchColumn();
        $totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

        respond([
            'ok' => true,
            'stats' => [
                'menunggu' => $menunggu,
                'disetujui' => $disetujui,
                'ditolak' => $ditolak,
                'total_responden' => $totalResponden,
                'total_users' => $totalUsers
            ]
        ]);
    }

    if ($action === 'admin-kuesioner-list' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        requireAdmin();
        $status = trim((string) ($_GET['status'] ?? ''));

        $sql = "
            SELECT 
                k.*,
                u.nama AS pembuat_nama,
                u.role AS pembuat_role,
                u.username AS pembuat_username,
                (SELECT COUNT(*) FROM pertanyaan WHERE kuesioner_id = k.id) AS total_pertanyaan,
                (SELECT COUNT(*) FROM responden WHERE kuesioner_id = k.id) AS total_responden
            FROM kuesioner k
            JOIN users u ON k.pembuat_id = u.id
        ";
        if ($status !== '' && in_array($status, ['menunggu', 'disetujui', 'ditolak'], true)) {
            $sql .= " WHERE k.status = " . $pdo->quote($status);
        }
        $sql .= " ORDER BY k.id DESC";

        $list = $pdo->query($sql)->fetchAll();
        respond(['ok' => true, 'data' => $list]);
    }

    if ($action === 'admin-approve' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $admin = requireAdmin();
        $adminId = (int) $admin['id'];
        $kuesionerId = (int) ($input['kuesioner_id'] ?? 0);

        if ($kuesionerId <= 0)
            respond(['ok' => false, 'message' => 'ID Kuesioner tidak valid.'], 400);

        $existsStmt = $pdo->prepare("SELECT id FROM kuesioner WHERE id = ? LIMIT 1");
        $existsStmt->execute([$kuesionerId]);
        if (!$existsStmt->fetch()) {
            respond(['ok' => false, 'message' => 'Kuesioner tidak ditemukan.'], 404);
        }

        $stmt = $pdo->prepare("
            UPDATE kuesioner 
            SET status = 'disetujui', 
                alasan_penolakan = NULL, 
                disetujui_oleh = ?, 
                disetujui_pada = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$adminId, $kuesionerId]);

        respond(['ok' => true, 'message' => 'Kuesioner berhasil disetujui (ACC) dan sekarang tayang.']);
    }

    if ($action === 'admin-reject' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $admin = requireAdmin();
        $adminId = (int) $admin['id'];
        $kuesionerId = (int) ($input['kuesioner_id'] ?? 0);
        $alasan = trim((string) ($input['alasan'] ?? ''));

        if ($kuesionerId <= 0)
            respond(['ok' => false, 'message' => 'ID Kuesioner tidak valid.'], 400);
        if ($alasan === '') {
            respond(['ok' => false, 'message' => 'Alasan penolakan wajib diisi.'], 422);
        }

        $existsStmt = $pdo->prepare("SELECT id FROM kuesioner WHERE id = ? LIMIT 1");
        $existsStmt->execute([$kuesionerId]);
        if (!$existsStmt->fetch()) {
            respond(['ok' => false, 'message' => 'Kuesioner tidak ditemukan.'], 404);
        }

        $stmt = $pdo->prepare("
            UPDATE kuesioner 
            SET status = 'ditolak', 
                alasan_penolakan = ?, 
                disetujui_oleh = ?, 
                disetujui_pada = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$alasan, $adminId, $kuesionerId]);

        respond(['ok' => true, 'message' => 'Kuesioner telah ditolak dan alasan penolakan telah dikirimkan ke pembuat kuesioner.']);
    }

    respond(['ok' => false, 'message' => 'Aksi API tidak dikenal.'], 404);

} catch (Throwable $e) {
    respond(['ok' => false, 'message' => safeServerError('Terjadi kesalahan pada server', $e)], 500);
}

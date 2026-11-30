<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

startSecureSession();

$user = $_SESSION['portal_user'] ?? null;
$admin = $_SESSION['admin_user'] ?? null;
$loggedIn = (!empty($_SESSION['portal_token']) && is_array($user)) || (!empty($admin));
$isAdmin = !empty($admin);

// Sinkronisasi data user terupdate jika login
if (!$isAdmin && !empty($user['id']) && isset($pdo)) {
    try {
        $uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
        $uStmt->execute([$user['id']]);
        $fresh = $uStmt->fetch();
        if ($fresh) {
            $avatarFile = $fresh['avatar'] ?? null;
            $avatarUrl = null;
            if ($avatarFile) {
                $clean = basename($avatarFile);
                if (file_exists(__DIR__ . '/storage/app/public/avatars/' . $clean) || file_exists(__DIR__ . '/storage/avatars/' . $clean)) {
                    $avatarUrl = 'storage/app/public/avatars/' . $clean;
                }
            }
            $fresh['avatar_url'] = $avatarUrl;
            $user = $fresh;
            $_SESSION['portal_user'] = $fresh;
        }
    } catch (Throwable $e) {}
}

function e($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AkademikSpace — Sistem Kuesioner & Indeks Kepuasan Kampus</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>

<?php if (!$loggedIn): ?>

    <main class="login-shell">
        <section class="login-visual">
            <div class="brand brand-light">
                <span class="brand-mark">
                    <!-- Ikon Vektor Representatif Akademik (Topi Wisuda + Dokumen Survei & Checklist) -->
                    <svg class="brand-icon-svg" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M12 3L2 8L12 13L22 8L12 3Z" fill="url(#gradCapGradLogin)" stroke="#ffffff" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M6 10.5V14.5C6 14.5 7 15.5 8 15.5" stroke="#fbbf24" stroke-width="1.2" stroke-linecap="round"/>
                        <path d="M6.5 13.5V18.5C6.5 19.6046 7.39543 20.5 8.5 20.5H15.5C16.6046 20.5 17.5 19.6046 17.5 18.5V13.5" stroke="#ffffff" stroke-width="1.3" stroke-linecap="round"/>
                        <path d="M9.5 17L11.2 18.5L14.8 15" stroke="#34d399" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                        <defs>
                            <linearGradient id="gradCapGradLogin" x1="2" y1="3" x2="22" y2="13" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#ffffff"/>
                                <stop offset="1" stop-color="#e0e7ff"/>
                            </linearGradient>
                        </defs>
                    </svg>
                </span>
                <span class="brand-text-wrap">
                    <span class="brand-text-main">AKADEMIK<span class="brand-muted">SPACE</span></span>
                    <span class="brand-tagline">Survei & Kepuasan</span>
                </span>
            </div>

            <div class="visual-copy">
                <span class="eyebrow">PORTAL KUESIONER DIGITAL</span>
                <h1>Suara Civitas Kampus,<br><em>Satu Ruang Aspirasi.</em></h1>
                <p>Sistem evaluasi fasilitas, indeks kepuasan, dan survei akademik terintegrasi untuk Mahasiswa & Dosen UIN Siber Syekh Nurjati Cirebon.</p>
            </div>

            <div class="visual-footer">
                <span>UIN Siber Syekh Nurjati Cirebon</span>
                <span>Survey & Satisfaction Management System</span>
            </div>

            <div class="orb orb-one"></div>
            <div class="orb orb-two"></div>
        </section>

        <section class="login-panel">
            <div class="login-top">
                <span class="mobile-brand">AKADEMIKSPACE</span>
                <span class="secure"><i></i> Portal Terhubung</span>
            </div>

            <div class="login-card">
                <div class="login-tabs">
                    <button type="button" class="tab-btn active" id="tabUserLogin">Mahasiswa / Dosen</button>
                    <button type="button" class="tab-btn" id="tabAdminLogin">Admin Lokal</button>
                </div>

                <!-- FORM LOGIN MAHASISWA & DOSEN (API KAMPUS) -->
                <div id="userLoginFormContainer">
                    <div class="login-icon">✦</div>
                    <span class="eyebrow">LOGIN PENGGUNA</span>
                    <h2>Masuk ke AkademikSpace</h2>
                    <p class="muted">Gunakan akun resmi portal akademik kampus kamu.</p>

                    <form id="loginForm">
                        <label for="username">NIM / NIP</label>
                        <div class="input-wrap">
                            <span>▤</span>
                            <input id="username" name="username" autocomplete="username" placeholder="Masukkan NIM atau NIP" required>
                        </div>

                        <label for="password">Password</label>
                        <div class="input-wrap">
                            <span>🔒</span>
                            <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan password" required>
                            <button type="button" class="toggle-pass" id="togglePass">Lihat</button>
                        </div>

                        <div id="loginError" class="error-msg" role="alert"></div>

                        <button class="btn-primary full" id="loginButton" type="submit">
                            Masuk ke Dashboard <span>→</span>
                        </button>
                    </form>

                    <div class="login-note">
                        <span>ⓘ</span> Terhubung langsung dengan autentikasi Bridge API kampus.
                    </div>
                </div>

                <!-- FORM LOGIN ADMINISTRATOR -->
                <div id="adminLoginFormContainer" style="display:none;">
                    <div class="login-icon">🛡</div>
                    <span class="eyebrow">LOGIN MODERATOR</span>
                    <h2>Masuk Administrator</h2>
                    <p class="muted">Akses panel verifikasi kuesioner dan moderasi.</p>

                    <form id="adminLoginForm">
                        <label for="adminEmail">Email Administrator</label>
                        <div class="input-wrap">
                            <span>✉</span>
                            <input id="adminEmail" name="email" type="email" autocomplete="email" placeholder="admin@akademikspace.id" required>
                        </div>

                        <label for="adminPassword">Password</label>
                        <div class="input-wrap">
                            <span>🔒</span>
                            <input id="adminPassword" name="password" type="password" autocomplete="current-password" placeholder="Masukkan password admin" required>
                            <button type="button" class="toggle-pass" id="toggleAdminPass">Lihat</button>
                        </div>

                        <div id="adminLoginError" class="error-msg" role="alert"></div>

                        <button class="btn-primary full" id="adminLoginButton" type="submit">
                            Masuk sebagai Admin <span>→</span>
                        </button>
                    </form>

                    <div class="login-note">
                        <span>ⓘ</span> Gunakan akun administrator resmi yang terdaftar pada sistem.
                    </div>
                </div>

            </div>

            <div class="panel-bottom">
                © <?= date('Y') ?> AkademikSpace <span>•</span> UIN Siber Syekh Nurjati Cirebon
            </div>
        </section>
    </main>

<?php else: ?>

    <div class="app-layout">

        <!-- SIDEBAR -->
        <aside class="sidebar" id="sidebar">

            <a href="#dashboard" class="brand" title="AkademikSpace Dashboard">
                <span class="brand-mark">
                    <?php 
                        $customLogoPath = null;
                        if (file_exists(__DIR__ . '/public/images/logo.png')) {
                            $customLogoPath = 'public/images/logo.png';
                        } elseif (file_exists(__DIR__ . '/public/images/logo.svg')) {
                            $customLogoPath = 'public/images/logo.svg';
                        } elseif (file_exists(__DIR__ . '/assets/images/logo.png')) {
                            $customLogoPath = 'assets/images/logo.png';
                        }
                    ?>
                    <?php if ($customLogoPath): ?>
                        <img src="<?= e($customLogoPath) ?>" alt="Logo AkademikSpace" class="brand-custom-logo">
                    <?php else: ?>
                        <!-- Ikon Vektor Representatif Akademik (Topi Wisuda + Dokumen Survei & Checklist) -->
                        <svg class="brand-icon-svg" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <!-- Mortarboard / Topi Wisuda Akademik -->
                            <path d="M12 3L2 8L12 13L22 8L12 3Z" fill="url(#gradCapGrad)" stroke="#ffffff" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                            <!-- Tali toga rumbai -->
                            <path d="M6 10.5V14.5C6 14.5 7 15.5 8 15.5" stroke="#fbbf24" stroke-width="1.2" stroke-linecap="round"/>
                            <!-- Dokumen Formulir Survei di Bawah Topi -->
                            <path d="M6.5 13.5V18.5C6.5 19.6046 7.39543 20.5 8.5 20.5H15.5C16.6046 20.5 17.5 19.6046 17.5 18.5V13.5" stroke="#ffffff" stroke-width="1.3" stroke-linecap="round"/>
                            <!-- Indikator Checkmark / Kepuasan Survei -->
                            <path d="M9.5 17L11.2 18.5L14.8 15" stroke="#34d399" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                            <defs>
                                <linearGradient id="gradCapGrad" x1="2" y1="3" x2="22" y2="13" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#ffffff"/>
                                    <stop offset="1" stop-color="#e0e7ff"/>
                                </linearGradient>
                            </defs>
                        </svg>
                    <?php endif; ?>
                </span>
                <span class="brand-text-wrap">
                    <span class="brand-text-main">AKADEMIK<span class="brand-muted">SPACE</span></span>
                    <span class="brand-tagline">Survei & Kepuasan</span>
                </span>
            </a>

            <div class="side-label">MENU UTAMA</div>

            <nav>
                <?php if (!$isAdmin): ?>
                    <!-- MENU USER (MAHASISWA & DOSEN) -->
                    <a href="#dashboard" class="nav-link active" data-page="dashboard">
                        <span class="nav-icon">⌂</span> Dashboard
                    </a>
                    <a href="#buat-kuesioner" class="nav-link" data-page="buat-kuesioner">
                        <span class="nav-icon">📝</span> Buat Kuesioner
                    </a>
                    <a href="#kuesioner-saya" class="nav-link" data-page="kuesioner-saya">
                        <span class="nav-icon">📋</span> Kuesioner Saya
                    </a>
                    <a href="#isi-kuesioner" class="nav-link" data-page="isi-kuesioner">
                        <span class="nav-icon">✍</span> Isi Kuesioner
                    </a>
                    <a href="#hasil-penilaian" class="nav-link" data-page="hasil-penilaian">
                        <span class="nav-icon">📊</span> Hasil Penilaian
                    </a>
                    <a href="#profile" class="nav-link" data-page="profile">
                        <span class="nav-icon">◎</span> Profil Akun
                    </a>
                <?php else: ?>
                    <!-- MENU ADMIN -->
                    <a href="#admin-dashboard" class="nav-link active" data-page="admin-dashboard">
                        <span class="nav-icon">⌂</span> Dashboard Admin
                    </a>
                    <a href="#admin-pengajuan" class="nav-link" data-page="admin-pengajuan">
                        <span class="nav-icon">⏳</span> Pengajuan Kuesioner
                    </a>
                    <a href="#admin-disetujui" class="nav-link" data-page="admin-disetujui">
                        <span class="nav-icon">✅</span> Kuesioner Disetujui
                    </a>
                    <a href="#admin-ditolak" class="nav-link" data-page="admin-ditolak">
                        <span class="nav-icon">❌</span> Kuesioner Ditolak
                    </a>
                    <a href="#hasil-penilaian" class="nav-link" data-page="hasil-penilaian">
                        <span class="nav-icon">📊</span> Hasil Indeks Kepuasan
                    </a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-bottom">
                <div class="help-card">
                    <div class="help-icon">ℹ</div>
                    <b><?= $isAdmin ? 'Mode Administrator' : 'Portal Survei Kampus' ?></b>
                    <p><?= $isAdmin ? 'Verifikasi dan moderasi kuesioner civitas kampus.' : 'Sampaikan evaluasi fasilitas secara transparan.' ?></p>
                </div>

                <button class="logout-btn" id="logoutBtn">
                    <span>↪</span> Keluar dari akun
                </button>
            </div>

        </aside>
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        <!-- MAIN CONTENT AREA -->
        <main class="main-area">

            <header class="topbar">
                <button class="mobile-menu" id="mobileMenu">☰</button>

                <div>
                    <div class="breadcrumb">
                        AkademikSpace / <b id="crumb"><?= $isAdmin ? 'Dashboard Admin' : 'Dashboard' ?></b>
                    </div>
                    <div class="top-date" id="today"></div>
                </div>

                <div class="top-actions">
                    <div class="top-user">
                        <?php 
                            $namaHeader = $isAdmin ? ($admin['nama'] ?? 'Admin') : ($user['nama'] ?? 'User');
                            $userAvatarUrl = (!$isAdmin && !empty($user['avatar_url'])) ? $user['avatar_url'] : null;
                            $inisialHeader = strtoupper(substr($namaHeader, 0, 1));
                        ?>
                        <div class="avatar <?= $userAvatarUrl ? 'has-image' : '' ?>" id="topAvatar">
                            <?php if ($userAvatarUrl): ?>
                                <img src="<?= e($userAvatarUrl) ?>" alt="Avatar" class="avatar-img" id="topAvatarImg" 
                                     onload="this.style.display='block'; document.getElementById('topAvatarInitials').style.display='none'; document.getElementById('topAvatar').classList.add('has-image');" 
                                     onerror="this.style.display='none'; document.getElementById('topAvatarInitials').style.display='grid'; document.getElementById('topAvatar').classList.remove('has-image');">
                                <span id="topAvatarInitials" style="display:none;"><?= e($inisialHeader) ?></span>
                            <?php else: ?>
                                <img src="" alt="Avatar" class="avatar-img" id="topAvatarImg" style="display:none;" 
                                     onload="this.style.display='block'; document.getElementById('topAvatarInitials').style.display='none'; document.getElementById('topAvatar').classList.add('has-image');" 
                                     onerror="this.style.display='none'; document.getElementById('topAvatarInitials').style.display='grid'; document.getElementById('topAvatar').classList.remove('has-image');">
                                <span id="topAvatarInitials"><?= e($inisialHeader) ?></span>
                            <?php endif; ?>
                        </div>

                        <div>
                            <b id="topUserName"><?= e($namaHeader) ?></b>
                            <small>
                                <?php if ($isAdmin): ?>
                                    <span class="badge badge-admin">Administrator</span>
                                <?php else: ?>
                                    <span class="badge badge-role"><?= e(ucfirst($user['role'] ?? 'Mahasiswa')) ?></span>
                                    <span id="topUserProdi"><?= !empty($user['prodi_nama']) ? '• ' . e($user['prodi_nama']) : '' ?></span>
                                <?php endif; ?>
                            </small>
                        </div>
                    </div>
                </div>
            </header>

            <section class="page-content">

                <?php if (!$isAdmin): ?>
                    <!-- ============================================== -->
                    <!-- 1. DASHBOARD MAHASISWA & DOSEN (3 KARTU UTAMA) -->
                    <!-- ============================================== -->
                    <section class="page-view active" id="page-dashboard">
                        <div class="welcome-row">
                            <div>
                                <span class="eyebrow">DASHBOARD AKADEMIKSPACE</span>
                                <h1>
                                    Halo, <span><?= e($user['nama'] ?? 'Civitas Kampus') ?></span>!
                                    <span class="wave">✦</span>
                                </h1>
                                <p class="muted">Selamat datang di AkademikSpace. Silakan pilih aktivitas Anda.</p>
                            </div>
                            <div class="date-chip">▦ <span id="dateChip"></span></div>
                        </div>

                        <!-- 3 KARTU UTAMA -->
                        <div class="three-cards-grid">
                            <!-- KARTU 1: BUAT KUESIONER -->
                            <article class="action-card card-create">
                                <div class="action-card-header">
                                    <div class="action-icon icon-purple">📝</div>
                                    <span class="action-badge">Formulir Baru</span>
                                </div>
                                <h2>Buat Kuesioner</h2>
                                <p>Buat kuesioner baru dan tentukan sasaran responden (Program Studi, Fakultas, atau Universitas).</p>
                                <button class="btn-action" data-go="buat-kuesioner">
                                    Buat baru <span>→</span>
                                </button>
                            </article>

                            <!-- KARTU 2: KUESIONER SAYA -->
                            <article class="action-card card-manage">
                                <div class="action-card-header">
                                    <div class="action-icon icon-blue">📋</div>
                                    <span class="action-badge" id="badgeMyCount">0 Kuesioner</span>
                                </div>
                                <h2>Kuesioner Saya</h2>
                                <p>Lihat, pantau status persetujuan admin, serta edit & ajukan ulang kuesioner yang ditolak.</p>
                                <button class="btn-action" data-go="kuesioner-saya">
                                    Kelola kuesioner <span>→</span>
                                </button>
                            </article>

                            <!-- KARTU 3: ISI KUESIONER -->
                            <article class="action-card card-vote">
                                <div class="action-card-header">
                                    <div class="action-icon icon-green">✍</div>
                                    <span class="action-badge" id="badgeAvailableCount">Tersedia</span>
                                </div>
                                <h2>Isi Kuesioner</h2>
                                <p>Lihat kuesioner yang tersedia sesuai identitas dan role Anda, kemudian berikan penilaian (skala 1–5).</p>
                                <button class="btn-action" data-go="isi-kuesioner">
                                    Berikan penilaian <span>→</span>
                                </button>
                            </article>
                        </div>

                        <!-- INFO IDENTITAS LENGKAP PENGGUNA -->
                        <div class="content-card mt-4">
                            <div class="card-heading">
                                <div>
                                    <h3>Identitas Akun Kampus</h3>
                                    <p>Data tersinkronisasi otomatis dari Bridge API UIN Siber Syekh Nurjati Cirebon.</p>
                                </div>
                            </div>
                            <div class="profile-grid">
                                <div><span>NIM / NIP</span><b><?= e($user['username'] ?? '—') ?></b></div>
                                <div><span>Peran (Role)</span><b><?= e(ucfirst($user['role'] ?? 'mahasiswa')) ?></b></div>
                                <div><span>Program Studi</span><b><?= e($user['prodi_nama'] ?? '—') ?></b></div>
                                <div><span>Fakultas</span><b><?= e($user['fakultas_nama'] ?? '—') ?></b></div>
                            </div>
                        </div>
                    </section>

                    <!-- ============================================== -->
                    <!-- 2. BUAT KUESIONER -->
                    <!-- ============================================== -->
                    <section class="page-view" id="page-buat-kuesioner">
                        <div class="page-title">
                            <span class="eyebrow">FORMULIR PENGAJUAN</span>
                            <h1 id="formKuesionerTitle">Buat Kuesioner Baru</h1>
                            <p class="muted">Kuesioner akan dikirim ke administrator untuk diperiksa sebelum ditayangkan ke responden.</p>
                        </div>

                        <div class="content-card">
                            <form id="createKuesionerForm">
                                <input type="hidden" id="editKuesionerId" value="">

                                <div class="form-group">
                                    <label for="kJudul">Judul Kuesioner <span class="text-danger">*</span></label>
                                    <input type="text" id="kJudul" placeholder="Contoh: Evaluasi Fasilitas Laboratorium Informatika" required>
                                </div>

                                <div class="form-group">
                                    <label for="kDeskripsi">Deskripsi / Penjelasan Singkat</label>
                                    <textarea id="kDeskripsi" rows="3" placeholder="Jelaskan tujuan kuesioner dan instruksi pengisian..."></textarea>
                                </div>

                                <div class="form-row-2">
                                    <div class="form-group">
                                        <label for="kSasaranTipe">Tingkat Sasaran Responden <span class="text-danger">*</span></label>
                                        <select id="kSasaranTipe" required>
                                            <option value="prodi">Pilih Beberapa Program Studi (Bisa lebih dari satu)</option>
                                            <option value="fakultas">Pilih Beberapa Fakultas (Bisa lebih dari satu)</option>
                                            <option value="universitas">Universitas (Seluruh Civitas UIN SSC)</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="kRespondenRole">Target Responden <span class="text-danger">*</span></label>
                                        <select id="kRespondenRole" required>
                                            <option value="mahasiswa">Khusus Mahasiswa</option>
                                            <option value="dosen">Khusus Dosen</option>
                                            <option value="keduanya">Mahasiswa & Dosen</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- MULTI-SELECT PILIH BEBERAPA FAKULTAS -->
                                <div class="form-group multi-select-box" id="groupFakultasSelect" style="display:none;">
                                    <label><b>Pilih Fakultas Sasaran (Centang satu atau beberapa):</b> <span class="text-danger">*</span></label>
                                    <div id="fakultasCheckboxContainer" class="checkbox-grid mt-2">
                                        <div class="muted text-sm">Memuat daftar fakultas...</div>
                                    </div>
                                </div>

                                <!-- MULTI-SELECT PILIH BEBERAPA PROGRAM STUDI -->
                                <div class="form-group multi-select-box" id="groupProdiSelect">
                                    <label><b>Pilih Program Studi Sasaran (Centang satu atau beberapa prodi):</b> <span class="text-danger">*</span></label>
                                    <div id="prodiCheckboxContainer" class="checkbox-grid mt-2">
                                        <div class="muted text-sm">Memuat daftar program studi...</div>
                                    </div>
                                </div>

                                <!-- FITUR ANONYMOUS MODE -->
                                <div class="form-group anonymous-toggle-card">
                                    <div class="toggle-content">
                                        <div class="toggle-info">
                                            <div class="toggle-title">
                                                <span>🔒</span>
                                                <b>Mode Anonim (Anonymous Responden)</b>
                                            </div>
                                            <p class="muted text-sm">Jika diaktifkan, identitas responden (Nama & NIM/NIP) akan dirahasiakan / tidak ditampilkan pada hasil penilaian.</p>
                                        </div>
                                        <label class="switch-toggle">
                                            <input type="checkbox" id="kIsAnonymous" value="1">
                                            <span class="slider-round"></span>
                                        </label>
                                    </div>
                                </div>

                                <div class="pertanyaan-section">
                                    <div class="pertanyaan-header">
                                        <div>
                                            <h3>Daftar Pertanyaan (Skala Penilaian Likert 1–5)</h3>
                                            <p class="muted">Responden akan memberikan nilai dari 1 (Sangat Buruk) hingga 5 (Sangat Baik).</p>
                                        </div>
                                        <button type="button" class="btn-secondary" id="btnAddPertanyaan">
                                            + Tambah Pertanyaan
                                        </button>
                                    </div>

                                    <div id="pertanyaanContainer" class="pertanyaan-list">
                                        <!-- Item pertanyaan di-generate dinamis -->
                                    </div>
                                </div>

                                <div class="form-actions mt-4">
                                    <button type="submit" class="btn-primary" id="btnSubmitKuesioner">
                                        Kirim ke Admin untuk Disetujui <span>→</span>
                                    </button>
                                    <button type="button" class="btn-secondary" id="btnCancelEdit" style="display:none;">
                                        Batal
                                    </button>
                                </div>
                            </form>
                        </div>
                    </section>

                    <!-- ============================================== -->
                    <!-- 3. KUESIONER SAYA (PANTAU STATUS & EDIT ULANG)  -->
                    <!-- ============================================== -->
                    <section class="page-view" id="page-kuesioner-saya">
                        <div class="page-title">
                            <span class="eyebrow">MANAJEMEN KUESIONER</span>
                            <h1>Kuesioner Saya</h1>
                            <p class="muted">Pantau status verifikasi kuesioner Anda dan periksa alasan jika kuesioner ditolak.</p>
                        </div>

                        <div class="content-card table-card">
                            <div class="card-heading">
                                <div>
                                    <h3>Daftar Kuesioner yang Anda Buat</h3>
                                    <p>Kuesioner disetujui akan langsung tampil di menu responden.</p>
                                </div>
                                <button class="btn-primary btn-sm" data-go="buat-kuesioner">+ Buat Kuesioner Baru</button>
                            </div>

                            <div class="table-scroll">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>JUDUL KUESIONER</th>
                                            <th>SASARAN</th>
                                            <th>TARGET</th>
                                            <th>STATUS</th>
                                            <th>RESPON</th>
                                            <th>AKSI</th>
                                        </tr>
                                    </thead>
                                    <tbody id="myKuesionerBody">
                                        <tr><td colspan="6" class="empty-state">Memuat data kuesioner...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <!-- ============================================== -->
                    <!-- 4. ISI KUESIONER                              -->
                    <!-- ============================================== -->
                    <section class="page-view" id="page-isi-kuesioner">
                        <div class="page-title">
                            <span class="eyebrow">PARTISIPASI SURVEI</span>
                            <h1>Isi Kuesioner</h1>
                            <p class="muted">Berikan penilaian terhadap fasilitas dan layanan kampus sesuai program studi dan fakultas Anda.</p>
                        </div>

                        <!-- DAFTAR KUESIONER AKTIF YANG BISA DIISI -->
                        <div id="availableKuesionerList" class="kuesioner-grid">
                            <div class="empty-state">Memuat kuesioner yang tersedia...</div>
                        </div>

                        <!-- MODAL / FORM PENILAIAN -->
                        <div id="isiKuesionerModal" class="modal-overlay" style="display:none;">
                            <div class="modal-card">
                                <div class="modal-header">
                                    <div>
                                        <span class="eyebrow">LEMBAR PENILAIAN (SKALA 1 - 5)</span>
                                        <h2 id="modalJudulKuesioner">—</h2>
                                        <p class="muted" id="modalDeskripsiKuesioner"></p>
                                    </div>
                                    <button type="button" class="modal-close" id="btnCloseIsiModal">✕</button>
                                </div>

                                <form id="formSubmitJawaban">
                                    <input type="hidden" id="modalKuesionerId" value="">

                                    <!-- FITUR TOGGLE ANONIM UNTUK MAHASISWA PENGISI (RESPONDEN) -->
                                    <div class="form-group anonymous-toggle-card" style="margin: 0 28px 16px 28px;">
                                        <div class="toggle-content">
                                            <div class="toggle-info">
                                                <div class="toggle-title">
                                                    <span>🔒</span>
                                                    <b>Kirim sebagai Anonim (Sembunyikan Identitas Saya)</b>
                                                </div>
                                                <p class="muted text-sm">Aktifkan pilihan ini jika Anda tidak ingin nama dan NIM/NIP Anda terlihat oleh pembuat kuesioner.</p>
                                            </div>
                                            <label class="switch-toggle">
                                                <input type="checkbox" id="respondenIsAnonymous" value="1">
                                                <span class="slider-round"></span>
                                            </label>
                                        </div>
                                    </div>

                                    <div id="modalPertanyaanContainer" class="modal-body-scroll">
                                        <!-- Daftar pertanyaan dan radio bintang 1-5 -->
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn-secondary" id="btnCancelSubmitJawaban">Batal</button>
                                        <button type="submit" class="btn-primary" id="btnKirimJawaban">Kirim Penilaian <span>✓</span></button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </section>

                    <!-- ============================================== -->
                    <!-- 5. PROFIL SAYA                                -->
                    <!-- ============================================== -->
                    <section class="page-view" id="page-profile">
                        <div class="page-title">
                            <span class="eyebrow">DATA DIRI</span>
                            <h1>Profil Saya</h1>
                            <p class="muted">Informasi akun civitas akademik UIN Siber Syekh Nurjati Cirebon.</p>
                        </div>

                        <div class="profile-card-modern">
                            <div class="profile-banner-hero">
                                <div class="profile-main-info">
                                    <?php 
                                        $pAvatarUrl = (!empty($user['avatar_url'])) ? $user['avatar_url'] : null;
                                        $pInisial = strtoupper(substr($user['nama'] ?? 'U', 0, 1));
                                    ?>
                                    <div class="profile-avatar-container">
                                        <div class="profile-avatar-stylish <?= $pAvatarUrl ? 'has-image' : '' ?>" id="profileAvatarDisplay">
                                            <?php if ($pAvatarUrl): ?>
                                                <img src="<?= e($pAvatarUrl) ?>" alt="Avatar" class="avatar-hero-img" id="profileHeroImg" 
                                                     onload="this.style.display='block'; document.getElementById('profileHeroInitials').style.display='none'; document.getElementById('profileAvatarDisplay').classList.add('has-image');"
                                                     onerror="this.style.display='none'; document.getElementById('profileHeroInitials').style.display='flex'; document.getElementById('profileAvatarDisplay').classList.remove('has-image');">
                                                <span id="profileHeroInitials" style="display:none;"><?= e($pInisial) ?></span>
                                            <?php else: ?>
                                                <img src="" alt="Avatar" class="avatar-hero-img" id="profileHeroImg" style="display:none;" 
                                                     onload="this.style.display='block'; document.getElementById('profileHeroInitials').style.display='none'; document.getElementById('profileAvatarDisplay').classList.add('has-image');"
                                                     onerror="this.style.display='none'; document.getElementById('profileHeroInitials').style.display='flex'; document.getElementById('profileAvatarDisplay').classList.remove('has-image');">
                                                <span id="profileHeroInitials"><?= e($pInisial) ?></span>
                                            <?php endif; ?>
                                        </div>

                                        <label for="avatarFileInput" class="avatar-upload-badge" title="Ubah Foto Profil">
                                            <span>📷</span>
                                            <input type="file" id="avatarFileInput" accept="image/jpeg,image/png,image/webp" style="display:none;">
                                        </label>
                                    </div>

                                    <div class="profile-titles">
                                        <h2 id="profileNamaDisplay"><?= e($user['nama'] ?? 'Pengguna') ?></h2>
                                        <div class="profile-badges-row">
                                            <span class="badge-glass"><?= e(ucfirst($user['role'] ?? 'mahasiswa')) ?></span>
                                            <span class="badge-glass">NIM / NIP: <?= e($user['username'] ?? '—') ?></span>
                                            <span class="badge-highlight-prodi" id="profileProdiBadge">🎓 <?= e(!empty($user['prodi_nama']) ? $user['prodi_nama'] : 'Informatika') ?></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="avatar-upload-progress" id="avatarUploadProgress" style="display:none;">
                                    <div class="upload-spinner"></div>
                                    <span>Mengunggah dan menyimpan foto profil...</span>
                                </div>
                            </div>

                            <div class="profile-tabs-nav">
                                <button type="button" class="profile-tab-btn active" data-ptab="ringkasan">Ringkasan Data Diri</button>
                                <button type="button" class="profile-tab-btn" data-ptab="edit">Pengaturan & Edit Profil</button>
                            </div>

                            <!-- TAB 1: RINGKASAN DATA DIRI -->
                            <div class="profile-tab-content active" id="ptab-ringkasan">
                                <div class="profile-details-cards">
                                    <div class="info-tile tile-prodi-featured">
                                        <span class="tile-label">PROGRAM STUDI (JURUSAN)</span>
                                        <span class="tile-value" id="profileTileProdi"><?= e(!empty($user['prodi_nama']) ? $user['prodi_nama'] : 'Informatika') ?></span>
                                        <span class="tile-subtext text-muted">🔒 Terkunci dari Pangkalan Data Akademik</span>
                                    </div>

                                    <div class="info-tile">
                                        <span class="tile-label">FAKULTAS</span>
                                        <span class="tile-value" id="profileTileFakultas"><?= e(!empty($user['fakultas_nama']) ? $user['fakultas_nama'] : 'ILMU TARBIYAH DAN KEGURUAN') ?></span>
                                        <span class="tile-subtext text-muted">Fakultas Induk Terdaftar</span>
                                    </div>

                                    <div class="info-tile">
                                        <span class="tile-label">NOMOR INDUK (NIM / NIP)</span>
                                        <span class="tile-value"><?= e($user['username'] ?? '—') ?></span>
                                        <span class="tile-subtext text-muted">Identitas Tunggal Civitas</span>
                                    </div>

                                    <div class="info-tile">
                                        <span class="tile-label">EMAIL TERDAFTAR</span>
                                        <span class="tile-value" id="profileTileEmail"><?= e($user['email'] ?? '—') ?></span>
                                        <span class="tile-subtext text-muted">Kontak Notifikasi Resmi</span>
                                    </div>

                                    <div class="info-tile">
                                        <span class="tile-label">PERAN AKADEMIK</span>
                                        <span class="tile-value"><?= e(ucfirst($user['role'] ?? 'Mahasiswa')) ?></span>
                                        <span class="tile-subtext text-muted">Hak Akses Portal</span>
                                    </div>

                                    <div class="info-tile">
                                        <span class="tile-label">STATUS AUTENTIKASI</span>
                                        <span class="tile-value text-success">✓ Terhubung Bridge API</span>
                                        <span class="tile-subtext text-muted">Tersinkronisasi SSO Kampus</span>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 2: EDIT INFORMASI PROFIL & FOTO -->
                            <div class="profile-tab-content" id="ptab-edit">
                                <div class="profile-edit-container">
                                    <form id="formEditProfile" class="profile-form-grid">
                                        <div class="form-group full">
                                            <div class="edit-photo-box">
                                                <div class="photo-preview-wrap">
                                                    <div class="photo-preview-circle" id="previewEditAvatar">
                                                        <?php if ($pAvatarUrl): ?>
                                                            <img src="<?= e($pAvatarUrl) ?>" alt="Avatar" id="editAvatarImg">
                                                            <span id="editAvatarInitials" style="display:none;"><?= e($pInisial) ?></span>
                                                        <?php else: ?>
                                                            <img src="" alt="Avatar" id="editAvatarImg" style="display:none;">
                                                            <span id="editAvatarInitials"><?= e($pInisial) ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="photo-info-actions">
                                                    <h4>Foto Profil Pengguna</h4>
                                                    <p class="muted">Format yang didukung: JPG, PNG, atau WEBP. Maksimum ukuran file: 2 MB.</p>
                                                    <div class="photo-btn-group">
                                                        <button type="button" class="btn-secondary btn-sm" id="btnChoosePhoto">
                                                            📁 Pilih Foto Baru
                                                        </button>
                                                        <span id="photoFilenameNotice" class="text-muted" style="font-size:0.8rem; margin-left:8px;"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label for="editNama">Nama Lengkap <span class="text-danger">*</span></label>
                                            <input type="text" id="editNama" name="nama" class="form-control" value="<?= e($user['nama'] ?? '') ?>" required>
                                            <small class="form-hint">Nama yang ditampilkan pada hasil survei atau lembar penilaian (jika tidak anonim).</small>
                                        </div>

                                        <div class="form-group">
                                            <label for="editEmail">Alamat Email Aktif</label>
                                            <input type="email" id="editEmail" name="email" class="form-control" value="<?= e($user['email'] ?? '') ?>" placeholder="nama@uinssc.ac.id">
                                            <small class="form-hint">Digunakan untuk pemberitahuan kuesioner dan moderasi.</small>
                                        </div>

                                        <div class="form-group">
                                            <label for="editNimReadonly">Nomor Induk Mahasiswa (NIM)</label>
                                            <input type="text" id="editNimReadonly" class="form-control" value="<?= e($user['username'] ?? '') ?>" readonly disabled style="background:#f1f5f9; cursor:not-allowed;">
                                            <small class="form-hint">🔒 Kunci autentikasi SSO (Read-Only).</small>
                                        </div>

                                        <div class="form-group">
                                            <label for="editProdiReadonly">Program Studi Terdaftar</label>
                                            <input type="text" id="editProdiReadonly" class="form-control" value="<?= e(!empty($user['prodi_nama']) ? $user['prodi_nama'] : 'Informatika') ?>" readonly disabled style="background:#f1f5f9; cursor:not-allowed;">
                                            <small class="form-hint">🔒 Ditentukan otomatis dari pangkalan data akademik.</small>
                                        </div>

                                        <div class="form-actions full">
                                            <button type="submit" class="btn-primary" id="btnSimpanProfile">
                                                Simpan Perubahan <span>✓</span>
                                            </button>
                                            <button type="button" class="btn-secondary" id="btnResetEditProfile">
                                                Kembalikan
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </section>

                <?php else: ?>
                    <!-- ============================================== -->
                    <!-- 6. DASHBOARD ADMINISTRATOR                     -->
                    <!-- ============================================== -->
                    <section class="page-view active" id="page-admin-dashboard">
                        <div class="welcome-row">
                            <div>
                                <span class="eyebrow">PANEL MODERASI ADMINISTRATOR</span>
                                <h1>Dashboard Admin AkademikSpace</h1>
                                <p class="muted">Kelola pengajuan kuesioner dari mahasiswa & dosen, setujui atau tolak disertai alasan.</p>
                            </div>
                            <div class="date-chip">🛡 Mode Admin</div>
                        </div>

                        <!-- METRIK ADMIN -->
                        <div class="stats-grid">
                            <article class="stat-card" data-admin-filter="menunggu">
                                <div class="stat-top">
                                    <span class="stat-icon yellow">⏳</span>
                                    <span class="stat-caption">PENGAJUAN</span>
                                </div>
                                <strong id="adminCountMenunggu">0</strong>
                                <span class="stat-label">Menunggu Persetujuan</span>
                            </article>

                            <article class="stat-card" data-admin-filter="disetujui">
                                <div class="stat-top">
                                    <span class="stat-icon green">✓</span>
                                    <span class="stat-caption">DISETUJUI</span>
                                </div>
                                <strong id="adminCountDisetujui">0</strong>
                                <span class="stat-label">Kuesioner Aktif</span>
                            </article>

                            <article class="stat-card" data-admin-filter="ditolak">
                                <div class="stat-top">
                                    <span class="stat-icon red">✕</span>
                                    <span class="stat-caption">DITOLAK</span>
                                </div>
                                <strong id="adminCountDitolak">0</strong>
                                <span class="stat-label">Kuesioner Ditolak</span>
                            </article>

                            <article class="stat-card">
                                <div class="stat-top">
                                    <span class="stat-icon blue">👥</span>
                                    <span class="stat-caption">RESPON</span>
                                </div>
                                <strong id="adminCountResponden">0</strong>
                                <span class="stat-label">Total Partisipasi Pengisian</span>
                            </article>
                        </div>

                        <!-- TABEL MODERASI TERBARU -->
                        <div class="content-card table-card mt-4">
                            <div class="card-heading">
                                <div>
                                    <h3>Daftar Pengajuan Menunggu Persetujuan</h3>
                                    <p>Tinjau kuesioner sebelum ditayangkan ke pengguna.</p>
                                </div>
                            </div>
                            <div class="table-scroll">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>JUDUL & PEMBUAT</th>
                                            <th>SASARAN</th>
                                            <th>TARGET</th>
                                            <th>PERTANYAAN</th>
                                            <th>TANGGAL</th>
                                            <th>AKSI MODERASI</th>
                                        </tr>
                                    </thead>
                                    <tbody id="adminRecentMenungguBody">
                                        <tr><td colspan="6" class="empty-state">Memuat pengajuan kuesioner...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <!-- HALAMAN MODERASI LENGKAP -->
                    <section class="page-view" id="page-admin-pengajuan">
                        <div class="page-title">
                            <span class="eyebrow">MODERASI PENGAJUAN</span>
                            <h1>Pengajuan Kuesioner</h1>
                            <p class="muted">Daftar kuesioner yang butuh persetujuan admin.</p>
                        </div>
                        <div class="content-card table-card">
                            <div class="table-scroll">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>JUDUL & PEMBUAT</th>
                                            <th>SASARAN</th>
                                            <th>TARGET</th>
                                            <th>PERTANYAAN</th>
                                            <th>AKSI</th>
                                        </tr>
                                    </thead>
                                    <tbody id="adminTablePengajuan">
                                        <tr><td colspan="5" class="empty-state">Memuat data pengajuan...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <section class="page-view" id="page-admin-disetujui">
                        <div class="page-title">
                            <span class="eyebrow">KUESIONER AKTIF</span>
                            <h1>Kuesioner Disetujui</h1>
                            <p class="muted">Kuesioner yang telah lolos verifikasi dan sedang tayang di sistem.</p>
                        </div>
                        <div class="content-card table-card">
                            <div class="table-scroll">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>JUDUL</th>
                                            <th>PEMBUAT</th>
                                            <th>SASARAN</th>
                                            <th>TOTAL RESPON</th>
                                            <th>AKSI</th>
                                        </tr>
                                    </thead>
                                    <tbody id="adminTableDisetujui">
                                        <tr><td colspan="5" class="empty-state">Memuat data kuesioner disetujui...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <section class="page-view" id="page-admin-ditolak">
                        <div class="page-title">
                            <span class="eyebrow">RIWAYAT PENOLAKAN</span>
                            <h1>Kuesioner Ditolak</h1>
                            <p class="muted">Daftar kuesioner yang tidak disetujui beserta catatan alasan penolakan.</p>
                        </div>
                        <div class="content-card table-card">
                            <div class="table-scroll">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>JUDUL</th>
                                            <th>PEMBUAT</th>
                                            <th>ALASAN PENOLAKAN</th>
                                            <th>TANGGAL</th>
                                        </tr>
                                    </thead>
                                    <tbody id="adminTableDitolak">
                                        <tr><td colspan="4" class="empty-state">Memuat data kuesioner ditolak...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- ============================================== -->
                <!-- 7. HALAMAN HASIL PENILAIAN (PEMBUAT & ADMIN)   -->
                <!-- ============================================== -->
                <section class="page-view" id="page-hasil-penilaian">
                    <div class="page-title">
                        <span class="eyebrow">REKAPITULASI & STATISTIK</span>
                        <h1>Hasil dan Indeks Kepuasan</h1>
                        <p class="muted">Hasil penilaian transparan skala Likert 1–5.</p>
                    </div>

                    <div id="hasilSelectorContainer" class="content-card mb-4" style="display:none;">
                        <label for="selectKuesionerHasil"><b>Pilih Kuesioner untuk Melihat Hasil:</b></label>
                        <select id="selectKuesionerHasil" class="mt-2">
                            <option value="">-- Pilih Kuesioner --</option>
                        </select>
                    </div>

                    <div id="hasilDetailContainer" style="display:none;">
                        <!-- STATISTIK KEPUSAN -->
                        <div class="stats-grid mb-4">
                            <article class="stat-card">
                                <div class="stat-top">
                                    <span class="stat-icon purple">👥</span>
                                    <span class="stat-caption">PARTISIPASI</span>
                                </div>
                                <strong id="hasilTotalResponden">0</strong>
                                <span class="stat-label">Total Responden Menilai</span>
                            </article>

                            <article class="stat-card">
                                <div class="stat-top">
                                    <span class="stat-icon blue">⭐</span>
                                    <span class="stat-caption">SKOR RATA-RATA</span>
                                </div>
                                <strong id="hasilSkorRata">0.00</strong>
                                <span class="stat-label">Skala 1.00 s.d 5.00</span>
                            </article>

                            <article class="stat-card">
                                <div class="stat-top">
                                    <span class="stat-icon green">📈</span>
                                    <span class="stat-caption">INDEKS KEPUASAN</span>
                                </div>
                                <strong id="hasilPersentase">0%</strong>
                                <span class="stat-label">Persentase Kepuasan</span>
                            </article>
                        </div>

                        <!-- BREAKDOWN PER PERTANYAAN -->
                        <div class="content-card">
                            <div class="card-heading">
                                <div>
                                    <h3 id="hasilKuesionerJudul">Rekapitulasi Pertanyaan</h3>
                                    <p id="hasilKuesionerMeta"></p>
                                </div>
                            </div>
                            <div id="hasilPertanyaanList">
                                <!-- Baris breakdown tiap pertanyaan -->
                            </div>
                        </div>
                    </div>

                    <div id="hasilEmptyState" class="content-card">
                        <div class="empty-state">Pilih salah satu kuesioner di menu <b>Kuesioner Saya</b> atau dari daftar di atas untuk melihat detail hasil penilaian.</div>
                    </div>
                </section>

                <!-- MODAL ALASAN PENOLAKAN ADMIN -->
                <div id="modalRejectAdmin" class="modal-overlay" style="display:none;">
                    <div class="modal-card modal-sm">
                        <div class="modal-header">
                            <div>
                                <span class="eyebrow text-danger">TOLAK KUESIONER</span>
                                <h2>Masukkan Alasan Penolakan</h2>
                                <p class="muted">Alasan ini wajib diisi dan akan dibaca oleh pembuat kuesioner.</p>
                            </div>
                            <button type="button" class="modal-close" id="btnCloseRejectModal">✕</button>
                        </div>
                        <form id="formRejectAdmin">
                            <input type="hidden" id="rejectKuesionerId" value="">
                            <div class="form-group">
                                <label for="rejectAlasan">Catatan Alasan Penolakan <span class="text-danger">*</span></label>
                                <textarea id="rejectAlasan" rows="4" placeholder="Contoh: Pertanyaan nomor 2 dan 3 kurang relevan dengan fasilitas laboratorium. Mohon diperbaiki." required></textarea>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn-secondary" id="btnCancelReject">Batal</button>
                                <button type="submit" class="btn-danger" id="btnConfirmReject">Tolak Kuesioner</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- MODAL DETAIL PERTANYAAN (UNTUK ADMIN REVIEW) -->
                <div id="modalDetailPertanyaan" class="modal-overlay" style="display:none;">
                    <div class="modal-card">
                        <div class="modal-header">
                            <div>
                                <span class="eyebrow">DETAIL PENGAJUAN</span>
                                <h2 id="modalReviewJudul">—</h2>
                                <p class="muted" id="modalReviewPembuat"></p>
                            </div>
                            <button type="button" class="modal-close" id="btnCloseReviewModal">✕</button>
                        </div>
                        <div class="modal-body-scroll" id="modalReviewContent">
                            <!-- Pertanyaan item -->
                        </div>
                        <div class="modal-footer" id="modalReviewActions">
                            <button type="button" class="btn-secondary" id="btnCloseReviewModalBtn">Tutup</button>
                        </div>
                    </div>
                </div>

                <div class="toast" id="toast"></div>

            </section>
        </main>
    </div>

    <script>
        window.CURRENT_USER = <?= json_encode($user ?: null, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        window.CURRENT_ADMIN = <?= json_encode($admin ?: null, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        window.IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
    </script>

<?php endif; ?>

<script src="assets/js/app.js"></script>

</body>
</html>

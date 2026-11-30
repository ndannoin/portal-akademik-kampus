# Portal Akademik Kampus

Aplikasi portal akademik berbasis PHP native + HTML/CSS/JavaScript, dengan backend proxy PHP untuk menjaga token API v1 dan token sesi mahasiswa tetap berada di server.

## Fitur
- Login mahasiswa/dosen melalui `POST /api/v2/portal/login`
- Profil melalui `GET /api/v2/profil`
- Daftar fakultas melalui `GET /api/fakultas`
- Program studi melalui `GET /api/program_studi/{kode_fakultas}`
- KHS melalui `GET /api/akademik/transkrip?nim={nim}&semester={semester}`
- Logout melalui `POST /api/v2/logout`
- Dashboard responsif, sidebar, profil ringkas, IPK, dan tabel KHS.

## Persyaratan
- PHP 8.1 atau lebih baru
- Ekstensi PHP cURL dan OpenSSL aktif
- Koneksi internet ke `bridge.uinssc.ac.id`

## Menjalankan
1. Salin `.env.example` menjadi `.env`.
2. Periksa konfigurasi API di `.env`. Jangan unggah `.env` ke Git.
3. Jalankan dari folder proyek:

   ```bash
   php -S localhost:8000
   ```

4. Buka `http://localhost:8000`.

## Catatan API
- Login dan profil memakai API v2 dengan token Sanctum per pengguna.
- Fakultas, prodi, dan KHS memakai API v1 dengan bridge token.
- Dokumentasi v1 menampilkan URL KHS yang tidak konsisten pada bagian ringkasan. Implementasi mengikuti contoh cURL dan contoh kode JavaScript: `/api/akademik/transkrip` relatif terhadap `https://bridge.uinssc.ac.id/api`.
- Endpoint KHS memerlukan NIM dan semester format `YYYY1` (Gasal) atau `YYYY2` (Genap).
- Kredensial pada dokumentasi adalah contoh pengujian. Gunakan akun kampus milik sendiri.
- Jika API kampus membatasi CORS, aplikasi ini tetap melakukan request dari PHP server, bukan browser.

## Struktur
- `index.php` — UI dan routing halaman
- `api.php` — endpoint proxy internal aplikasi
- `includes/ApiClient.php` — komunikasi HTTP ke Bridge API
- `assets/css/app.css` — desain dashboard
- `assets/js/app.js` — interaksi UI

## Setup database AkademikSpace (XAMPP)
1. Pastikan Apache dan MySQL aktif di XAMPP.
2. Salin `.env.example` menjadi `.env` di folder utama project.
3. Buka phpMyAdmin (`http://localhost/phpmyadmin`).
4. Pilih menu **Import**, pilih `database/akademikspace.sql`, lalu klik **Import**.
5. Periksa nilai `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada `.env`.
6. Buat admin pertama melalui Command Prompt dari folder project:

   ```bash
   php scripts/create_admin.php
   ```

   Script ini hanya bisa dijalankan melalui CLI dan menyimpan password menggunakan `password_hash()`.

Database awal berisi tabel `admin_users`, `users`, `kuesioner`, `pertanyaan`, `responden`, dan `jawaban`. Login admin lokal dan alur kuesioner akan dihubungkan pada tahap implementasi berikutnya.

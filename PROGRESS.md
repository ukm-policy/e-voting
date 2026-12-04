# Progress Implementasi — E-Voting Kiosk

## Ringkasan Fase

| Fase | Status | Catatan |
|---|---|---|
| Phase 1 — Foundation & Admin Authentication | **Selesai** | Environment, MySQL, 4 tabel + relasi, seeder, command admin, dark layout, auth & proteksi route, test lulus |
| Phase 2 — Admin & Candidate Management | **Selesai** | Dashboard statistik & Chart.js lokal, CRUD kandidat + upload foto, buka/tutup voting, reset suara aman, roster lock, 24 test lulus |
| Phase 3 — Voting Kiosk | **Selesai** | Halaman kiosk tanpa login, card klik penuh, modal konfirmasi, submit atomik dengan `request_id` & `ballot_epoch`, sukses 3 detik, 31 test lulus |
| Phase 4 — QA, Hardening & Local Deployment | **Selesai** | Audit menyeluruh PRD, security headers, `APP_DEBUG=false`, uji reliabilitas & 500 suara sintetis, verifikasi backup/restore, 35 test lulus |

---

## Phase 1 — Foundation & Admin Authentication

### Yang Dikerjakan

1. **Verifikasi & Konfigurasi Environment**
   - Memverifikasi PHP 8.4.12, Laravel 13.44.1, Composer 2.8.11, Node v22.19.0, npm 10.9.3, dan MySQL 8.0.30.
   - Membuat database `evoting_db` (development) dan `evoting_test` (testing) dengan charset `utf8mb4` dan collation `utf8mb4_unicode_ci`.
   - Mengonfigurasi `.env`, `.env.example`, `phpunit.xml`, `config/database.php` (`engine => 'InnoDB'`), `config/evoting.php`, dan `vite.config.js` (`127.0.0.1`, tanpa font eksternal).
   - Menginstal dependensi npm dan membangun aset Vite secara lokal (`npm run build`).

2. **Database, Model & Seeder**
   - Migration:
     - `database/migrations/0001_01_01_000000_create_users_table.php` (`users` dengan `username` unique + `password` + `sessions`).
     - `database/migrations/2026_11_30_000001_create_candidates_table.php` (`candidates`).
     - `database/migrations/2026_11_30_000002_create_votes_table.php` (`votes` dengan `candidate_id` FK `ON DELETE RESTRICT`, `request_id` unique `CHAR(36)`, `created_at` tanpa `updated_at`).
     - `database/migrations/2026_11_30_000003_create_settings_table.php` (`settings` singleton dengan default `is_voting_open = false`, `ballot_epoch = 1`).
   - Model & Relasi:
     - `app/Models/User.php`
     - `app/Models/Candidate.php` (`hasMany(Vote::class)`)
     - `app/Models/Vote.php` (`belongsTo(Candidate::class)`, `UPDATED_AT = null`)
     - `app/Models/Setting.php` (`Setting::current()` untuk singleton ID 1)
   - Factory: `UserFactory`, `CandidateFactory`, `VoteFactory`.
   - Seeder & Command:
     - `database/seeders/SettingSeeder.php`
     - `database/seeders/AdminSeeder.php` (membaca `ADMIN_USERNAME` & `ADMIN_PASSWORD` dari `.env` lokal; tidak menanam password default di kode).
     - `database/seeders/DatabaseSeeder.php`
     - `app/Console/Commands/CreateAdminCommand.php` (`php artisan admin:create`) untuk pembuatan akun admin secara interaktif.

3. **Dark Mode Layout & Autentikasi Admin**
   - `resources/css/app.css`: konfigurasi tema dark mode (`#09090B`, `#18181B`, `#27272A`, `#6366F1`, `#818CF8`, `#FAFAFA`, `#A1A1AA`, `#22C55E`, `#EF4444`, `#EAB308`) dan font lokal/system sans-serif.
   - `resources/views/layouts/app.blade.php` dan `resources/views/layouts/admin.blade.php`.
   - `resources/views/voting/index.blade.php` (fondasi halaman publik tanpa link admin).
   - `resources/views/admin/login.blade.php` dan `resources/views/admin/dashboard.blade.php`.
   - `app/Http/Middleware/NoCacheHeaders.php` (`Cache-Control: no-store, no-cache, must-revalidate, max-age=0`).
   - `app/Http/Requests/Admin/LoginRequest.php`
   - `app/Http/Controllers/Admin/AuthController.php` (session regenerate saat login, invalidate + regenerate CSRF token saat logout).
   - `app/Http/Controllers/Admin/DashboardController.php`
   - `app/Providers/AppServiceProvider.php` (rate limiter `admin-login`: 5 percobaan/menit per username+IP).
   - `bootstrap/app.php` (alias `no-cache`, redirect guest ke `admin.login`, redirect authenticated user ke `admin.dashboard`).
   - `routes/web.php`.

### Hasil Pengujian

- `npm run build`: **Berhasil** (aset produksi Vite terbentuk di `public/build/`).
- `php artisan migrate --force` & `php artisan db:seed --class=SettingSeeder --force` pada `evoting_db`: **Berhasil**.
- `php artisan test` pada database testing `evoting_test` (MySQL):
  - **13 passed, 0 failed (52 assertions)**
  - `Tests\Unit\ExampleTest` (1 test)
  - `Tests\Feature\ExampleTest` (1 test)
  - `Tests\Feature\AdminAuthTest` (8 tests: redirect guest, proteksi logout guest, render login + `no-store`, login valid, login invalid, akses dashboard + redirect dari login, logout invalidate session + regenerate CSRF, rate limit 429)
  - `Tests\Feature\FoundationDatabaseTest` (3 tests: `SettingSeeder` default ditutup, relasi `Candidate`–`Vote` & `ON DELETE RESTRICT`, halaman `/` tanpa link admin + `no-store`)

### Blocker / Catatan

- Tidak ada blocker teknis.
- Catatan lingkungan Laragon: daemon MySQL lokal perlu berjalan agar koneksi `127.0.0.1:3306` aktif.
- Akun admin belum dibuat secara otomatis di database development karena sesuai PRD tidak ada password default yang ditanam di kode; jalankan `php artisan admin:create` sebelum login ke `/admin/login`.

### Langkah Berikutnya

Seluruh 4 fase implementasi (**Phase 1–4**) telah selesai. Aplikasi siap digunakan untuk operasional bilik voting lokal sesuai panduan pada `README.md`.

---

## Phase 4 — QA, Hardening & Local Deployment

### Hasil Audit & Perbaikan

1. **Audit Sistem & Aset Offline**
   - Memeriksa seluruh view Blade, CSS, dan JS: tidak ditemukan referensi CDN, font eksternal, atau `console.log` debug.
   - Memeriksa `storage/logs/laravel.log`: tidak ada error aplikasi.
   - Memastikan seluruh 15 Functional Requirements (`FR-01`–`FR-15`) dan route pada PRD telah terimplementasi.

2. **Security & Operational Hardening**
   - Mengatur `APP_DEBUG=false` pada `.env` dan `.env.example` agar stack trace tidak pernah terekspos pada operasional lokal.
   - Menambahkan header keamanan `X-Content-Type-Options: nosniff` dan `X-Frame-Options: SAMEORIGIN` bersama `Cache-Control: no-store, no-cache, must-revalidate, max-age=0` di `app/Http/Middleware/NoCacheHeaders.php`.
   - Memverifikasi proteksi auth, CSRF, rate limiter `admin-login` dan `admin-reset`, serta validasi upload foto lokal.

3. **Pengujian Reliabilitas & Skala (`VotingReliabilityAndScaleTest`)**
   - Menambahkan pengujian siklus penuh (buka → vote → tutup → buka ulang → reset → buka sesi baru) dan verifikasi penolakan `ballot_epoch` lama (`409`).
   - Menambahkan pengujian rate limiter reset suara (`429` setelah 5 percobaan password salah).
   - Menambahkan pengujian **500 suara sintetis** (`TC-23`): total `500`, distribusi `250 / 150 / 100` (`50,0% / 30,0% / 20,0%`), dan waktu respons dashboard `< 1 detik`.

4. **Verifikasi Backup/Restore & Build Produksi**
   - Menguji `mysqldump` dan restore ke `evoting_test` secara nyata: seluruh 11 tabel pulih dengan benar tanpa menyentuh `evoting_db`.
   - Menjalankan `npm run build` dan menghasilkan aset produksi lokal (`public/build/`).
   - Memperbarui `README.md` dengan seluruh 9 bagian panduan instalasi, konfigurasi, backup/restore, operasional hari pemilihan, dan troubleshooting.

### Hasil Pengujian Akhir

- `npm run build`: **Berhasil** (`public/build/assets/app-CFD4M3rK.css`, `public/build/assets/app-DJJJQ9Hy.js`).
- `php artisan test` pada database MySQL `evoting_test`:
  - **35 passed, 0 failed (239 assertions)**
  - Mencakup `ExampleTest`, `AdminAuthTest`, `FoundationDatabaseTest`, `AdminCandidateTest`, `AdminDashboardAndVotingControlTest`, `VotingKioskTest`, dan `VotingReliabilityAndScaleTest`.

### Catatan Uji Manual Browser / Kiosk

- Pengujian interaktif visual browser penuh (mode fullscreen `F11`, klik mouse/touchscreen, uji pemutusan Wi-Fi fisik, serta simulasi tombol Back browser setelah logout) disarankan diverifikasi langsung oleh petugas pada laptop bilik sebelum hari pemilihan sesuai checklist pada `README.md`.

### Blocker

- Tidak ada blocker.

---

## Phase 3 — Voting Kiosk

### Yang Dikerjakan

1. **Transaksi Suara, Idempotensi & Epoch (`VotingService::castVote`)**
   - `app/Services/VotingService.php` & `app/Exceptions/VotingRuleException.php`:
     - Mengunci baris singleton `settings` (`lockForUpdate()`) dalam transaksi MySQL.
     - Memvalidasi kesesuaian `ballot_epoch` (mengembalikan konflik `409` jika sesi voting ditutup/dibuka ulang/direset atau daftar kandidat berubah).
     - Idempotensi `request_id`: pengiriman ulang `request_id` yang sama untuk kandidat yang sama mengembalikan sukses tanpa insert baru; `request_id` yang sama untuk kandidat berbeda mengembalikan konflik `409`.
     - Menolak suara baru jika `is_voting_open === false` (`409`) atau kandidat tidak ditemukan (`422`), dengan perlindungan akhir dari unique index `request_id`.
   - `app/Http/Requests/CastVoteRequest.php`, `app/Http/Controllers/VoteController.php`, dan `routes/web.php` (`GET /`, `POST /vote` dengan CSRF + `no-cache`).

2. **UI Kiosk Publik & Interaksi (`voting/index.blade.php` & `resources/js/app.js`)**
   - Halaman `/` tanpa login, tanpa navigasi ke admin, dan tanpa menampilkan perolehan suara.
   - Menampilkan status `Voting Ditutup` atau empty state jika belum ada kandidat.
   - Grid responsif (2 kolom untuk 2 kandidat, hingga 3 kolom untuk ≥3 kandidat) dengan card tombol semantik (`<button type="button">`) berfoto rasio 4:5 dan dapat diakses keyboard.
   - Modal konfirmasi terpusat (fokus awal pada **Batalkan**, `Escape` menutup modal sebelum submit, fokus kembali ke card).
   - Tombol konfirmasi dinonaktifkan saat request diproses; jika sukses menampilkan ikon centang hijau dengan pesan `"Voting berhasil! Terima kasih telah menggunakan hak suara Anda."` tanpa nama kandidat, lalu kembali otomatis ke `/` setelah 3 detik dengan `request_id` baru.
   - Pada error jaringan/server, `request_id` yang sama dipertahankan untuk retry aman tanpa duplikasi suara.

### Hasil Pengujian

- `npm run build`: **Berhasil** (aset lokal terbundel di `public/build/`).
- `php artisan test` pada database testing `evoting_test` (MySQL):
  - **31 passed, 0 failed (188 assertions)**
  - Mencakup seluruh regression test Phase 1 & Phase 2 serta test Phase 3 (`VotingKioskTest`).

### Blocker / Catatan

- Tidak ada blocker teknis.

---

## Phase 2 — Admin & Candidate Management

### Yang Dikerjakan

1. **Service & Business Rules (`VotingService`)**
   - `app/Services/VotingService.php` & `app/Exceptions/VotingRuleException.php`:
     - Penguncian baris singleton `settings` (`lockForUpdate()`) dalam transaksi MySQL untuk seluruh mutasi kandidat, perubahan status voting, dan reset suara.
     - Perhitungan statistik dashboard aktual (`total_votes`, `total_candidates`, jumlah & persentase suara per kandidat, aman saat `total_votes = 0`, tanpa menetapkan pemenang saat seri).
     - Aturan **roster lock**: CRUD kandidat hanya diizinkan saat `is_voting_open === false` DAN `total_votes === 0`; menaikkan `ballot_epoch` pada setiap mutasi.
     - Pembukaan voting mewajibkan minimal 2 kandidat dengan file foto valid di disk `public`; perubahan status aktual menaikkan `ballot_epoch`.
     - Reset suara hanya saat voting ditutup; menggunakan `Vote::query()->delete()` dalam transaksi (tanpa `TRUNCATE`), menaikkan `ballot_epoch`, dan mempertahankan kandidat serta pengaturan.
     - Penanganan foto aman: simpan foto baru dengan nama UUID acak sebelum update DB, hapus foto lama hanya setelah transaksi berhasil, dan bersihkan foto baru jika transaksi gagal.

2. **Validasi, Controller & Routes**
   - Form Requests: `StoreCandidateRequest`, `UpdateCandidateRequest`, `UpdateVotingStatusRequest`, `ResetVotesRequest` (verifikasi `current_password` + checkbox `confirm_reset` accepted).
   - Controllers: `DashboardController`, `CandidateController`, `SettingController`.
   - Rate limiter `admin-reset` (5 percobaan/menit per user + IP) di `AppServiceProvider.php`.
   - Routes di `routes/web.php` untuk `/admin/candidates/*`, `PATCH /admin/voting/status`, dan `POST /admin/votes/reset`.
   - Menjalankan `php artisan storage:link` untuk melayani foto kandidat lokal dari `public/storage`.

3. **UI Admin Dark Mode & Aset Lokal**
   - Menginstal `chart.js` via npm dan membundel grafik batang serta preview upload foto lokal di `resources/js/app.js` (tanpa CDN).
   - Memperbarui `resources/views/layouts/admin.blade.php` dengan navigasi `Dashboard`, `Kandidat`, dan `Keluar`.
   - Memperbarui `resources/views/admin/dashboard.blade.php`: 3 summary cards, grafik batang Chart.js, tabel perolehan suara, kontrol buka/tutup voting dengan konfirmasi, serta area tindakan berbahaya untuk reset suara.
   - Membuat `resources/views/admin/candidates/{index,create,edit}.blade.php` dengan preview foto lokal, pesan validasi inline, dan banner/penonaktifan tombol saat roster terkunci.

### Hasil Pengujian

- `npm run build`: **Berhasil** (Chart.js dan aset CSS/JS terbundel lokal di `public/build/`).
- `php artisan test` pada database testing `evoting_test` (MySQL):
  - **24 passed, 0 failed (151 assertions)**
  - Mencakup seluruh regression test Phase 1 (`ExampleTest`, `AdminAuthTest`, `FoundationDatabaseTest`) serta test Phase 2 (`AdminCandidateTest`, `AdminDashboardAndVotingControlTest`).

### Blocker / Catatan

- Tidak ada blocker teknis.


## Patch 01 — Visi dan Misi Kandidat

Source patch dibuat dari e-voting-main.zip: migration tambahan, validasi, penyimpanan dalam transaksi roster lock, form admin, dialog publik, dan feature test baru. Status: menunggu pemasangan, build Vite, PHPUnit dan UAT di lingkungan pengguna.

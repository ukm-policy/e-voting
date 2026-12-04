# E-Voting Kiosk — Pemilihan Ketua Organisasi

Aplikasi web lokal untuk pemungutan suara pada satu laptop Windows 11 di bilik voting. Dibangun menggunakan Laravel, MySQL, Blade, Tailwind CSS, dan JavaScript vanilla dengan seluruh aset terbundel secara lokal (offline-ready).

## Status Implementasi

- **Phase 1 — Foundation & Admin Authentication:** Selesai
- **Phase 2 — Admin & Candidate Management:** Selesai
- **Phase 3 — Voting Kiosk:** Selesai
- **Phase 4 — QA, Hardening & Local Deployment:** Selesai

Lihat [PROGRESS.md](PROGRESS.md) untuk rincian audit, perubahan file, dan hasil pengujian.

## 1. Persyaratan Instalasi

- **OS:** Windows 11 (atau lingkungan Laragon lokal)
- **PHP:** `8.4.12` (ekstensi `pdo_mysql`, `fileinfo`, `gd`, `mbstring` aktif)
- **Laravel Framework:** `13.44.1`
- **MySQL:** `8.0.30` (InnoDB, `utf8mb4_unicode_ci`)
- **Composer:** `2.8.11`
- **Node.js / npm:** `v22.19.0` / `10.9.3`
- **Frontend Build:** Vite `8.4.0`, `@tailwindcss/vite` `^4.0.0`, `chart.js` (terbundel lokal tanpa CDN)
- **PHPUnit:** `12.5.45`

## 2. Konfigurasi Database

1. Jalankan layanan MySQL pada `127.0.0.1:3306` (jangan expose port MySQL ke jaringan publik/LAN).
2. Buat database utama dan database testing:
   ```sql
   CREATE DATABASE IF NOT EXISTS evoting_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE IF NOT EXISTS evoting_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Salin `.env.example` menjadi `.env` jika belum ada, lalu pastikan konfigurasi berikut:
   ```env
   APP_ENV=local
   APP_DEBUG=false
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=evoting_db
   DB_USERNAME=root
   DB_PASSWORD=

   SESSION_DRIVER=database
   SESSION_SECURE_COOKIE=false
   ```
4. Instal dependensi, hubungkan storage publik, build aset lokal, serta jalankan migration dan seeder pengaturan awal:
   ```powershell
   composer install
   npm install
   php artisan storage:link
   npm run build
   php artisan migrate
   php artisan db:seed --class=SettingSeeder
   ```

## 3. Cara Membuat Akun Admin

Aplikasi tidak menanam password default di dalam kode. Buat akun admin melalui salah satu cara berikut:

- **Cara interaktif (disarankan):**
  ```powershell
  php artisan admin:create
  ```
- **Melalui `.env` lokal:** isi `ADMIN_USERNAME` dan `ADMIN_PASSWORD` (minimal 8 karakter) pada `.env`, lalu jalankan:
  ```powershell
  php artisan db:seed --class=AdminSeeder
  ```

## 4. Cara Menjalankan Website

Jalankan server Laravel hanya pada alamat loopback `127.0.0.1` (tidak menerima koneksi dari perangkat lain di LAN/internet):

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Untuk menghentikan server, tekan `Ctrl + C` pada terminal. Data yang sudah tersimpan di MySQL tetap aman saat server dimatikan atau laptop di-restart.

## 5. Cara Mengakses Halaman Voting

- Buka browser pada laptop bilik menuju: `http://127.0.0.1:8000/`
- Tidak memerlukan login pemilih.
- Aktifkan mode layar penuh/kiosk browser (`F11` pada Chrome/Edge) sebelum pemilih pertama masuk ke bilik.

## 6. Cara Mengakses Dashboard Admin

- Buka `http://127.0.0.1:8000/admin/login` dan masuk menggunakan username & password admin.
- Setelah login, admin diarahkan ke `http://127.0.0.1:8000/admin/dashboard` untuk melihat statistik suara, grafik batang, membuka/menutup voting, mengelola kandidat (`/admin/candidates`), atau melakukan reset suara.
- **Penting:** Selalu klik tombol **Keluar** (Logout) sebelum menyerahkan laptop kepada pemilih.

## 7. Cara Backup dan Restore Database

### Backup Database & Foto Kandidat

Buat salinan database `evoting_db` dan folder `storage/app/public/candidates` sebelum pemilihan dimulai dan segera setelah pemilihan ditutup:

```powershell
mysqldump -u root evoting_db > backup_evoting.sql
Copy-Item -Recurse storage\app\public\candidates backup_candidates
```

### Restore Database

Untuk memulihkan database dari file backup di PowerShell:

```powershell
Get-Content backup_evoting.sql | mysql -u root evoting_db
```

## 8. Prosedur Operasional Hari Pemilihan

### Sebelum Pemilihan
1. Pastikan MySQL dan server Laravel (`127.0.0.1:8000`) berjalan, aset sudah dibuild (`npm run build`), dan `APP_DEBUG=false`.
2. Login admin, tambahkan kandidat resmi beserta foto, lalu periksa ejaan nama dan tampilan foto.
3. Lakukan simulasi latihan voting seperlunya; setelah selesai, tutup voting, backup jika perlu, lalu jalankan **Reset Seluruh Suara** dengan konfirmasi password.
4. Pastikan total suara `0` dan minimal `2` kandidat tersedia. Klik **Buka Voting**.
5. **Logout admin**, buka `http://127.0.0.1:8000/`, aktifkan mode fullscreen (`F11`), dan pastikan daftar hadir manual dijaga oleh petugas di luar bilik. Pastikan laptop terhubung ke charger dan mode sleep dinonaktifkan.

### Selama Pemilihan
1. Petugas memastikan setiap pemilih hanya masuk bilik satu kali berdasarkan daftar hadir manual dan menjaga kerahasiaan pilihan.
2. Jika pemilih mengalami gangguan koneksi/error sebelum konfirmasi sukses, jangan langsung meminta pemilih mengulang dari awal tanpa memeriksa total suara secara privat terlebih dahulu.
3. Jangan mengubah daftar kandidat atau mereset suara saat pemilihan berlangsung.

### Setelah Pemilihan
1. Hentikan antrean pemilih, buka `/admin/login`, login sebagai admin, dan klik **Tutup Voting**.
2. Periksa hasil perolehan suara pada Dashboard dan cocokkan total suara dengan daftar hadir manual (dokumentasikan jika ada selisih tanpa mengubah data suara secara manual).
3. Lakukan backup database (`mysqldump`) dan folder foto kandidat ke lokasi aman sebelum menghentikan server.

## 9. Troubleshooting

- **Tidak bisa terhubung ke MySQL (`ERROR 2003`):** Pastikan service MySQL di Laragon sudah dijalankan pada port `3306`.
- **Foto kandidat tidak tampil:** Jalankan `php artisan storage:link` dan pastikan folder `public/storage` terhubung ke `storage/app/public`.
- **Error `Unable to locate file in Vite manifest`:** Jalankan `npm run build` agar aset CSS/JS lokal terbentuk di `public/build/`.
- **Gagal membuka voting:** Pastikan minimal ada 2 kandidat terdaftar dan masing-masing memiliki file foto yang tersimpan valid.
- **Lupa menutup halaman admin sebelum pemilih masuk:** Segera klik **Keluar** di pojok kanan atas dan buka `http://127.0.0.1:8000/`.
- **Menjalankan Pengujian Otomatis:** Gunakan database testing terpisah (`evoting_test`) dengan menjalankan:
  ```powershell
  php artisan test
  ```


## Patch 01 — Visi dan Misi

Jalankan `php artisan migrate` dan `npm run build` setelah menyalin patch. Visi dan misi dapat diisi melalui tambah/edit kandidat ketika roster tidak terkunci. Pemilih membuka detail melalui tombol Lihat Visi & Misi tanpa memberikan suara.

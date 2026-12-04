# Product Requirements Document (PRD)
# E-Voting Kiosk — Pemilihan Ketua Organisasi

- Status: Final — siap diimplementasikan
- Target: aplikasi web lokal pada satu laptop Windows 11
- Metode implementasi: 4 fase berurutan
- Bahasa antarmuka: Bahasa Indonesia
- Nama sementara aplikasi: E-Voting Kiosk

## 1. Instruksi untuk Antigravity

Dokumen ini adalah sumber kebenaran utama untuk implementasi. Baca seluruh dokumen sebelum mengubah kode. Kerjakan hanya fase yang diminta pengguna. Jangan menambah fitur, mengganti stack, atau mengubah aturan bisnis tanpa persetujuan pengguna.

- Periksa struktur repository dan environment yang tersedia terlebih dahulu. Jangan menimpa proyek yang sudah ada atau membuat proyek bersarang tanpa alasan.
- Gunakan versi stabil Laravel, PHP, MySQL dan paket frontend yang kompatibel dengan environment aktual; catat versi yang dipilih di README. Jangan mengasumsikan versi tertentu sudah terinstal.
- Gunakan Laravel Blade, Eloquent, migration, form request atau validasi Laravel, middleware autentikasi, Tailwind CSS dan JavaScript sederhana. Tidak perlu SPA, REST API terpisah atau microservices.
- Gunakan kode yang benar-benar berjalan, bukan placeholder, pseudocode, atau simulasi untuk fitur produksi.
- Simpan semua aset frontend secara lokal; jangan menggunakan CDN, Google Fonts eksternal, atau API internet saat runtime.
- Jangan menyimpan kredensial asli di repository. Jangan menjalankan reset database, `migrate:fresh`, penghapusan data, atau perintah destruktif terhadap database aktual tanpa persetujuan eksplisit. Gunakan database khusus testing.
- Setelah setiap fase, jalankan pengujian relevan dan periksa error. Jika pengujian tidak dapat dijalankan, laporkan alasan dan jangan mengklaim berhasil.
- Perbarui `README.md` dan `PROGRESS.md` dengan status fase, file yang berubah, perintah setup, pengujian, hasil, blocker, dan langkah berikutnya. Hentikan pekerjaan setelah fase yang diminta selesai.
- Jika ada detail kecil yang belum ditentukan, gunakan default dalam PRD ini. Hanya ajukan pertanyaan jika ada blocker yang benar-benar tidak dapat diselesaikan tanpa keputusan pengguna.

## 2. Latar belakang dan tujuan

Aplikasi menggantikan surat suara kertas pada pemilihan ketua organisasi. Satu laptop ditempatkan di bilik voting. Pemilih datang secara bergantian, memilih kandidat melalui card, mengonfirmasi pilihan, lalu meninggalkan bilik. Petugas memeriksa daftar hadir di luar aplikasi untuk memastikan setiap orang hanya memilih sekali.

### Tujuan

- Mengurangi penggunaan kertas dan mempercepat rekapitulasi suara.
- Membuat proses voting mudah dipahami tanpa pelatihan khusus.
- Menyimpan suara secara konsisten dan menampilkan hasil hanya kepada admin.
- Tetap berfungsi tanpa koneksi internet setelah instalasi selesai.

### Batasan penting

Tidak ada identitas, akun, NIM, atau token per pemilih. Aplikasi tidak dapat membuktikan bahwa seseorang belum pernah memilih. Aturan satu orang satu suara ditegakkan oleh petugas secara manual. Mekanisme idempotensi hanya mencegah pengiriman suara ganda untuk satu permintaan, bukan pemilihan ulang oleh orang yang sama.

## 3. Scope

### In scope

- Halaman voting publik lokal tanpa login.
- Card kandidat berisi foto dan nama; jumlah kandidat dinamis.
- Modal konfirmasi, penyimpanan suara, pesan sukses dan kembali otomatis.
- Login/logout admin menggunakan username dan password.
- Dashboard total suara, jumlah kandidat, status voting, jumlah dan persentase suara per kandidat, serta grafik batang.
- CRUD kandidat dengan upload foto lokal.
- Buka/tutup voting dan reset suara dengan konfirmasi password admin.
- Pengujian, dokumentasi setup offline, dan prosedur operasional bilik.

### Out of scope

Registrasi, login pemilih, token pemilih, daftar hadir digital, pencatatan identitas pemilih, publikasi hasil, ekspor Excel/PDF, multi-event, multi-role, akses jaringan LAN/internet, cloud deployment, notifikasi eksternal, dan integrasi layanan pihak ketiga.

## 4. Stack dan arsitektur

| Komponen | Pilihan |
|---|---|
| OS | Windows 11 |
| Environment | Laragon (atau environment PHP/Composer/MySQL lokal yang sudah tersedia) |
| Backend | Laravel |
| Database | MySQL, InnoDB, utf8mb4 |
| Frontend | Blade + Tailwind CSS + JavaScript vanilla |
| Build | Vite / npm |
| Grafik | Chart.js, dibundel secara lokal |
| Font | Inter lokal jika tersedia; fallback system sans-serif |
| Auth | Laravel session authentication, username + password |
| Server | HTTP lokal, bind ke 127.0.0.1 |
| Database name | evoting_db |

Arsitektur monolith MVC: Browser → Laravel routes/middleware → controllers/services → Eloquent → MySQL. Gunakan service kecil untuk operasi voting dan reset/status bila membantu transaksi. Tidak perlu abstraksi repository yang berlebihan.

## 5. Role dan hak akses

| Aksi | Pemilih anonim | Admin terautentikasi |
|---|---|---|
| Melihat foto dan nama kandidat | Ya | Ya |
| Mengirim suara saat voting dibuka | Ya | Bisa melalui halaman publik, mengikuti prosedur pemilih |
| Melihat hasil suara | Tidak | Ya |
| CRUD kandidat | Tidak | Ya, hanya sebelum suara pertama atau setelah reset, saat voting ditutup |
| Buka/tutup voting | Tidak | Ya |
| Reset suara | Tidak | Ya, saat ditutup dan password benar |

Tidak ada registrasi admin melalui web. Buat akun admin awal lewat seeder atau command yang aman, dengan username unik dan password yang ditentukan melalui konfigurasi lokal atau input interaktif. Jangan menggunakan password default yang ditanam di kode.

## 6. User flow

### 6.1 Pemilih

1. Petugas memastikan pemilih belum memilih berdasarkan daftar hadir manual.
2. Pemilih masuk bilik dan melihat halaman `/`.
3. Jika voting ditutup, tampilkan status penutupan dan jangan izinkan submit.
4. Jika voting dibuka, tampilkan semua card kandidat dengan urutan tetap (ID ascending).
5. Pemilih mengklik salah satu card; modal menampilkan nama dan foto kandidat yang dipilih.
6. Pemilih memilih **Batalkan** (kembali ke daftar tanpa perubahan data) atau **Ya, saya yakin**.
7. Tombol konfirmasi dinonaktifkan selama request diproses. Backend memvalidasi dan menyimpan suara secara atomik.
8. Setelah respons sukses terkonfirmasi, tampilkan pesan “Voting berhasil! Terima kasih telah menggunakan hak suara Anda.” tanpa menyebut nama kandidat.
9. Setelah 3 detik, kembali ke daftar kandidat dalam keadaan bersih dengan request ID baru. Jangan menampilkan pilihan sebelumnya.
10. Jika request gagal atau status penyimpanan belum pasti, tampilkan pesan yang sesuai dan pertahankan request ID yang sama untuk retry. Jangan menampilkan sukses sebelum server mengonfirmasi commit.

### 6.2 Admin

1. Buka `/admin/login` dan login menggunakan username/password.
2. Tambah kandidat (nama dan foto), periksa daftar, edit/hapus bila diperlukan.
3. Buka voting setelah minimal dua kandidat tersedia.
4. Logout admin sebelum laptop diserahkan kepada pemilih.
5. Selama pemilihan, petugas mengawasi giliran di luar bilik.
6. Setelah selesai, admin login, tutup voting, lalu lihat hasil.
7. Reset hanya untuk latihan atau pemilihan baru setelah hasil lama diamankan dan password dikonfirmasi.

## 7. Functional requirements

| ID | Requirement | Acceptance criteria |
|---|---|---|
| FR-01 | Daftar kandidat | Card dinamis berisi nama dan foto; tidak mengandung jumlah suara; empty state tersedia. |
| FR-02 | Konfirmasi | Klik card membuka modal; batal tidak menyimpan data; konfirmasi menampilkan kandidat yang benar. |
| FR-03 | Submit voting | Satu request valid menghasilkan tepat satu baris votes saat voting dibuka. |
| FR-04 | Idempotensi | Pengiriman ulang request ID yang sama untuk kandidat yang sama tidak menambah suara; ID sama dengan kandidat berbeda ditolak. |
| FR-05 | Sukses dan reset UI | Sukses hanya setelah commit; redirect/reset setelah 3 detik; pilihan terdahulu tidak terlihat. |
| FR-06 | Status ditutup | Submit ditolak backend meskipun halaman lama masih terbuka. |
| FR-07 | Login admin | Username/password valid menghasilkan session login; kredensial salah ditolak. |
| FR-08 | Proteksi admin | Semua halaman dan aksi admin selain login membutuhkan autentikasi. |
| FR-09 | CRUD kandidat | Admin dapat tambah, lihat, edit, hapus kandidat dengan validasi; perubahan ditolak bila voting terbuka atau sudah ada suara. |
| FR-10 | Statistik | Total suara, kandidat, status, suara per kandidat, dan persentase akurat termasuk saat total nol. |
| FR-11 | Grafik | Grafik batang memakai data aktual yang sama dengan tabel hasil; tidak menetapkan pemenang jika seri. |
| FR-12 | Buka/tutup | Minimal dua kandidat untuk membuka; status persisten; penutupan segera berlaku pada backend. |
| FR-13 | Reset | Hanya ketika voting ditutup, password admin benar, dan konfirmasi eksplisit; seluruh suara terhapus atomik tanpa menghapus kandidat. |
| FR-14 | Logout | Session admin diinvalidasi dan CSRF token diregenerasi; halaman hasil tidak tersedia tanpa login. |
| FR-15 | Upload foto | JPG/JPEG/PNG valid, maksimal 2 MB; nama file unik, disimpan lokal; file lama dibersihkan secara aman. |

## 8. Database design

Empat tabel domain utama; tabel internal Laravel seperti sessions/cache diperbolehkan bila dibutuhkan. Gunakan migration dan foreign key, bukan pembuatan tabel manual.

### users

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT UNSIGNED | PK, auto increment |
| username | VARCHAR(100) | Unique, not null |
| password | VARCHAR(255) | Hash, not null |
| remember_token | VARCHAR(100) | Nullable, opsional untuk kompatibilitas model |
| created_at, updated_at | TIMESTAMP | Laravel timestamps |

### candidates

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| name | VARCHAR(150) | Required |
| photo | VARCHAR(255) | Required, path relatif pada disk public |
| created_at, updated_at | TIMESTAMP | Laravel timestamps |

### votes

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| candidate_id | BIGINT UNSIGNED | FK candidates.id, indexed, ON DELETE RESTRICT |
| request_id | CHAR(36) | UUID, unique, not null |
| created_at | TIMESTAMP | Waktu penyimpanan |

Jangan menyimpan nama pemilih, NIM, IP, fingerprint, atau session ID sebagai identitas suara. Timestamp hanya untuk kebutuhan internal; jangan tampilkan riwayat pilihan individual pada dashboard. Model Vote menggunakan created_at tanpa updated_at.

### settings

| Field | Type | Constraint |
|---|---|---|
| id | BIGINT UNSIGNED | PK; singleton dengan ID 1 |
| election_name | VARCHAR(150) | Default: Pemilihan Ketua Organisasi |
| is_voting_open | BOOLEAN | Default false |
| ballot_epoch | BIGINT UNSIGNED | Default 1; naik pada reset dan perubahan status/roster yang membatalkan form lama |
| created_at, updated_at | TIMESTAMP | Laravel timestamps |

`ballot_epoch` adalah detail teknis untuk menolak formulir dari putaran/status lama. Bukan token pemilih dan tidak mengidentifikasi orang. Server mengirim nilai epoch dan UUID request pada render halaman voting. Jangan mengandalkan JavaScript untuk penegakan aturan.

Relasi: Candidate hasMany Vote; Vote belongsTo Candidate. User dan Setting berdiri sendiri.

Statistik: `total_votes = COUNT(votes.id)`; `candidate_votes = COUNT(votes.id)` per kandidat, termasuk nol (left join atau withCount); `percentage = total_votes > 0 ? candidate_votes / total_votes * 100 : 0`. Tampilkan 1–2 desimal secara konsisten. Pembulatan dapat menyebabkan total persentase sedikit berbeda dari 100%.

## 9. Aturan transaksi dan keamanan data

### 9.1 Submit suara

- Gunakan POST dengan CSRF protection; validasi kandidat, format UUID request ID dan epoch.
- Dalam transaksi MySQL, kunci baris settings singleton dengan `lockForUpdate()` sebagai titik serialisasi untuk submit, buka/tutup, reset, dan mutasi kandidat.
- Tolak epoch yang tidak cocok. Periksa request ID yang sudah tercatat: jika kandidat cocok, kembalikan respons sukses idempoten tanpa insert baru; jika tidak cocok, kembalikan konflik. Untuk suara baru, pastikan status terbuka dan kandidat masih ada sebelum insert.
- Unique index request_id adalah perlindungan akhir; tangani konflik secara aman. Gunakan urutan lock yang konsisten pada seluruh operasi.
- Status ditutup dan reset tidak boleh berlomba dengan penyimpanan suara. Penutupan yang sudah commit harus mencegah setiap suara baru.
- Gunakan pola POST/Redirect/GET atau fetch POST dengan respons JSON yang tidak memuat hasil perolehan. Halaman publik menghapus state pilihan setelah sukses.
- Pada error jaringan, jangan membuat UUID baru untuk percobaan ulang yang sama. Jika status masih tidak pasti, minta petugas memeriksa total suara sebelum mengulang pemungutan.

### 9.2 Kandidat dan status

- CRUD kandidat hanya saat voting ditutup DAN total suara masih nol. Ini mencegah perubahan komposisi atau identitas kandidat setelah pemungutan dimulai, termasuk setelah voting ditutup sementara.
- Pembukaan memerlukan minimal dua kandidat valid dengan foto tersedia.
- Tutup voting tidak menghapus suara. Buka kembali mempertahankan suara yang sudah ada.
- Setiap perubahan status aktual atau roster kandidat menaikkan epoch; perubahan status yang sama tidak perlu menaikkannya.
- Validasi nama setelah trim, panjang 1–150 karakter. Escape output melalui Blade.
- Gunakan nama file acak dan validasi konten/MIME gambar. Simpan foto baru sebelum update; hapus foto lama hanya setelah perubahan database berhasil. Bersihkan foto baru jika transaksi gagal.

### 9.3 Reset suara

- Wajib voting ditutup, autentikasi admin, CSRF, konfirmasi eksplisit, serta verifikasi ulang password menggunakan Hash::check atau mekanisme Laravel yang setara.
- Tampilkan peringatan bahwa reset tidak dapat dibatalkan dari aplikasi. Sarankan backup sebelum reset.
- Dalam transaksi dengan lock settings, hapus data votes dan naikkan epoch. Jangan gunakan TRUNCATE dalam transaksi karena implicit commit MySQL.
- Kandidat, akun admin, dan nama pemilihan tetap tersimpan; voting tetap ditutup.

### 9.4 Admin dan localhost

- Password hashing dengan Laravel Hash; session regenerate saat login; invalidate saat logout.
- Rate limit percobaan login dan konfirmasi password reset. Jangan mengekspos stack trace atau kredensial di UI.
- Lindungi semua admin endpoints dengan auth middleware dan server-side authorization. Tidak ada endpoint hasil yang publik.
- Gunakan `Cache-Control: no-store` pada halaman voting dan admin sensitif; cegah hasil dashboard terlihat melalui cache setelah logout, termasuk uji tombol Back.
- Gunakan server yang hanya bind ke 127.0.0.1. Jangan expose port ke LAN atau internet; MySQL juga dibatasi lokal.
- Gunakan APP_DEBUG=false saat operasional; konfigurasi session cookie sesuai HTTP lokal (jangan memaksa secure cookie tanpa HTTPS). Jangan gunakan remember me.
- Kiosk/fullscreen bukan batas keamanan. Jalankan browser pada akun OS non-admin, tanpa akses mudah ke terminal/database, dan lakukan pengawasan fisik.

## 10. Routes

| Method | Path | Auth | Fungsi |
|---|---|---|---|
| GET | / | Public | Halaman voting |
| POST | /vote | Public + CSRF | Submit suara |
| GET | /admin/login | Guest | Form login |
| POST | /admin/login | Guest + throttle | Login |
| POST | /admin/logout | Admin | Logout |
| GET | /admin/dashboard | Admin | Hasil dan statistik |
| GET | /admin/candidates | Admin | Daftar kandidat |
| GET | /admin/candidates/create | Admin | Form tambah |
| POST | /admin/candidates | Admin | Simpan kandidat |
| GET | /admin/candidates/{candidate}/edit | Admin | Form edit |
| PUT/PATCH | /admin/candidates/{candidate} | Admin | Update kandidat |
| DELETE | /admin/candidates/{candidate} | Admin | Hapus kandidat |
| PATCH | /admin/voting/status | Admin | Buka/tutup |
| POST | /admin/votes/reset | Admin + throttle | Reset suara |

Gunakan named routes, route model binding, validasi, dan method spoofing untuk form Blade. Status voting tidak boleh dimodifikasi melalui GET.

## 11. UI/UX requirements

### 11.1 Design system

| Token | Value |
|---|---|
| Background | #09090B |
| Surface | #18181B |
| Border | #27272A |
| Primary | #6366F1 |
| Primary hover/focus | #818CF8 |
| Text | #FAFAFA |
| Secondary text | #A1A1AA |
| Success | #22C55E |
| Danger | #EF4444 |
| Warning | #EAB308 |

Modern minimalis dark mode. Gunakan spacing konsisten, radius 12–16 px, kontras teks memadai, animasi ringan, dan ikon lokal atau inline SVG. Tidak perlu dark/light toggle, gradient berlebihan, efek 3D, atau animasi berat.

### 11.2 Halaman pemilih

- Header sederhana berisi nama pemilihan dan status voting; tidak ada navigasi menuju admin atau hasil.
- Judul “Tentukan Pilihanmu” dan petunjuk singkat.
- Card foto rasio konsisten (misalnya 4:5, object-fit cover), nama kandidat, dan tombol/area pilih. Seluruh card dapat diakses lewat keyboard, gunakan elemen button yang semantik.
- Layout grid responsif, dua kolom untuk dua kandidat pada laptop, lebih banyak kandidat menyesuaikan lebar layar. Jangan hardcode kandidat A/B.
- Modal terpusat dengan foto/nama kandidat, pertanyaan “Apakah Anda yakin memilih kandidat ini?”, tombol Batalkan dan Ya, saya yakin. Fokus awal pada Batalkan; Escape menutup sebelum submit; fokus kembali ke card; cegah submit ganda.
- Sukses tampil dengan ikon centang hijau tanpa nama kandidat, kembali otomatis setelah 3 detik, tidak perlu klik tambahan.
- State: loading, kosong, ditutup, konfirmasi, sukses, gagal, dan konflik status. Pesan error jangan berisi detail internal.
- Target utama laptop 1366×768 dan 1920×1080; tetap usable saat layar lebih kecil. Browser dapat dijalankan fullscreen/kiosk oleh petugas.

### 11.3 Admin login

Form username, password, tombol Masuk, error generik untuk kredensial salah. Tidak ada registrasi, lupa password publik, atau login sosial.

### 11.4 Dashboard admin

- Navigasi Dashboard, Kandidat, Logout.
- Tiga summary cards: Total Suara, Total Kandidat, Status Voting.
- Grafik batang dan tabel nama kandidat, jumlah suara, persentase; gunakan data aktual tanpa dummy.
- Tombol buka/tutup voting dengan konfirmasi tindakan.
- Reset suara ditempatkan di area tindakan berbahaya, meminta password dan konfirmasi eksplisit.
- Hasil diperbarui ketika dashboard dimuat/refresh; tidak perlu WebSocket atau polling real-time.

### 11.5 Manajemen kandidat

Daftar kandidat dengan foto thumbnail, nama, tombol tambah/edit/hapus. Form nama dan upload foto dengan preview lokal, validasi inline, dan pesan sukses/error. Tombol CRUD disabled/tersembunyi saat roster terkunci, namun backend tetap wajib menolak request langsung.

## 12. Struktur folder yang disarankan

```text
e-voting/
├── app/
│   ├── Http/Controllers/
│   │   ├── VoteController.php
│   │   └── Admin/
│   │       ├── AuthController.php
│   │       ├── DashboardController.php
│   │       ├── CandidateController.php
│   │       └── SettingController.php
│   ├── Http/Requests/
│   ├── Models/{User,Candidate,Vote,Setting}.php
│   └── Services/VotingService.php
├── database/migrations/
├── database/seeders/
│   ├── AdminSeeder.php
│   └── SettingSeeder.php
├── resources/
│   ├── views/
│   │   ├── layouts/{app,admin}.blade.php
│   │   ├── voting/index.blade.php
│   │   └── admin/
│   │       ├── login.blade.php
│   │       ├── dashboard.blade.php
│   │       └── candidates/{index,create,edit}.blade.php
│   ├── css/app.css
│   └── js/app.js
├── routes/web.php
├── storage/app/public/candidates/
├── tests/Feature/
├── tests/Unit/
├── .env.example
├── README.md
├── PROGRESS.md
└── prd.md
```

Sesuaikan struktur dengan versi Laravel yang dipilih; jangan membuat folder atau file kosong hanya demi mengikuti contoh.

## 13. Non-functional requirements

- Reliability: suara dianggap berhasil hanya setelah commit database; refresh dan restart browser/server tidak menghilangkan suara yang sudah tersimpan.
- Performance: target respons lokal submit dan halaman di bawah 1 detik pada laptop normal dalam kondisi uji wajar; bukan jaminan tanpa pengukuran. Uji minimal 500 suara sintetis pada database testing.
- Usability: pemilih cukup klik kandidat dan konfirmasi; tombol besar, teks jelas, fokus keyboard terlihat.
- Privacy: tidak mengumpulkan identitas pemilih; hasil hanya untuk admin; tidak ada analytics atau tracking eksternal.
- Offline: seluruh fitur runtime, font, grafik dan aset berfungsi tanpa internet setelah dependensi terpasang dan frontend dibuild.
- Maintainability: migration, validation, named routes, kode terstruktur, dokumentasi setup, dan pengujian otomatis.
- Recovery: backup MySQL dan folder foto sebelum pemilihan serta setelah voting ditutup; simpan backup di lokasi terlindungi. Backup data tidak menggantikan pengawasan dan keamanan fisik laptop.

## 14. Testing dan acceptance checklist

Gunakan PHPUnit/Pest sesuai bawaan proyek. Gunakan database MySQL testing terpisah, misalnya `evoting_test`, khususnya untuk transaksi, constraint, dan race condition. SQLite dapat dipakai untuk tes tertentu, tetapi tidak menggantikan verifikasi perilaku locking MySQL.

| ID | Skenario | Hasil yang diharapkan |
|---|---|---|
| TC-01 | Login benar/salah, logout | Akses sesuai autentikasi; session lama invalid |
| TC-02 | Akses admin tanpa login, termasuk POST/PATCH/DELETE | Ditolak atau redirect login; data tidak berubah |
| TC-03 | CRUD kandidat valid dan foto invalid/terlalu besar | Valid berhasil; invalid ditolak |
| TC-04 | Buka voting dengan 0/1 kandidat | Ditolak |
| TC-05 | Buka voting dengan ≥2 kandidat | Berhasil |
| TC-06 | Batal modal | Tidak ada suara baru |
| TC-07 | Konfirmasi kandidat | Satu suara tersimpan pada kandidat yang benar |
| TC-08 | Klik cepat atau request paralel UUID sama | Tepat satu insert |
| TC-09 | UUID sama untuk kandidat berbeda | Konflik, tidak ada suara tambahan |
| TC-10 | Kandidat tidak ada, epoch lama, CSRF tidak valid | Ditolak |
| TC-11 | Submit ketika ditutup, termasuk dari halaman lama | Ditolak untuk suara baru |
| TC-12 | Submit bersamaan dengan penutupan/reset | Konsisten menurut urutan commit; tidak ada suara baru setelah penutupan commit |
| TC-13 | Refresh/back/retry setelah sukses | Tidak menambah suara dari request lama |
| TC-14 | Gangguan jaringan setelah commit | Retry UUID sama tidak membuat suara tambahan |
| TC-15 | Ubah kandidat ketika dibuka atau sudah ada suara | Ditolak backend |
| TC-16 | Dashboard nol suara dan distribusi contoh 75/45 | Tidak divide by zero; total 120; 62,5% dan 37,5% |
| TC-17 | Reset ketika terbuka atau password salah | Ditolak, data tetap |
| TC-18 | Reset valid saat ditutup | Suara nol, kandidat tetap, epoch berubah, status ditutup |
| TC-19 | Restart browser/server | Data suara yang commit tetap ada |
| TC-20 | Putus koneksi internet | Semua fungsi dan aset tetap bekerja |
| TC-21 | Sukses UI, kembali otomatis, pilihan sebelumnya hilang | Siap digunakan pemilih berikutnya |
| TC-22 | Logout dan tombol Back; inspeksi halaman publik | Hasil tidak dapat diakses dari halaman publik atau session logout |
| TC-23 | Uji 500 suara sintetis | Total dan jumlah per kandidat konsisten; ukur respons |

Untuk tes browser dan race condition yang tidak dapat diotomasi di environment yang tersedia, catat langkah uji manual dan status belum diuji; jangan menyatakan lulus tanpa bukti.

## 15. Roadmap implementasi — 4 fase

### Phase 1 — Foundation & Admin Authentication

**Scope:** setup environment, Laravel, MySQL, migration empat tabel, model/relasi, seeder settings dan admin, layout dark dasar, login/logout, route protection, dokumentasi setup.

**Definition of done:** aplikasi berjalan di localhost; migration dan seeder berhasil pada database development; setting default ditutup; login/logout bekerja; endpoint admin terproteksi; pengujian autentikasi lulus; kredensial tidak ter-commit.

### Phase 2 — Admin & Candidate Management

**Scope:** CRUD kandidat dengan upload foto, dashboard statistik dan grafik aktual, buka/tutup voting, reset suara, aturan roster lock, transaksi dan konfirmasi password. Terapkan seluruh UI admin dark mode.

**Definition of done:** kandidat dapat dikelola sesuai kondisi; validasi dan penyimpanan foto bekerja; pembukaan minimal dua kandidat; status tersimpan; dashboard menghitung data aktual termasuk nol; reset aman; tes admin dan business rules lulus. Gunakan fixtures testing untuk menguji hasil dan roster lock, bukan dummy pada database produksi.

### Phase 3 — Voting Kiosk

**Scope:** halaman utama, card kandidat dinamis, modal, validasi submit, transaksi dan idempotensi, epoch, status ditutup, retry, notifikasi sukses dan reset otomatis 3 detik. Integrasikan dengan dashboard dan selesaikan UI/UX publik.

**Definition of done:** alur pemilih lengkap berjalan; batal tidak menambah suara; satu UUID satu suara; request lama/invalid ditolak; jumlah suara di admin sesuai; pilihan sebelumnya tidak terlihat; pengujian voting relevan lulus.

### Phase 4 — QA, Hardening & Local Deployment

**Scope:** uji end-to-end seluruh fitur, race condition MySQL, akses admin, offline, performa, UI berbagai resolusi laptop, perbaikan bug, build production, backup/restore dan panduan operasional. Tidak menambah fitur baru di luar PRD.

**Definition of done:** checklist testing tercatat dengan hasil nyata; build frontend lokal berhasil; server hanya localhost; APP_DEBUG=false untuk operasional; backup/restore diuji pada database terpisah bila memungkinkan; README memuat setup/start/stop, reset, dan prosedur bilik. Semua blocker yang tersisa dilaporkan.

## 16. Prompt siap pakai untuk Antigravity

Jalankan satu prompt pada satu waktu. Simpan PRD di root repository. Setelah setiap fase, review hasil dan baru lanjutkan dengan prompt berikutnya.

### Prompt Phase 1

> Baca seluruh `prd.md`. Periksa repository dan environment Windows/Laragon yang tersedia. Implementasikan hanya Phase 1 — Foundation & Admin Authentication sesuai scope dan definition of done. Gunakan Laravel + MySQL + Blade + Tailwind, buat migration/model/seeder dan autentikasi admin username/password. Jangan menambah fitur atau mereset database aktual. Jalankan tes relevan, perbarui README.md dan PROGRESS.md, laporkan hasil serta blocker, lalu berhenti. Jangan lanjut ke Phase 2.

### Prompt Phase 2

> Baca `prd.md`, `PROGRESS.md`, dan kode yang sudah ada. Verifikasi Phase 1 terlebih dahulu. Implementasikan hanya Phase 2 — Admin & Candidate Management: CRUD kandidat dan foto, dashboard hasil aktual, kontrol buka/tutup dan reset suara aman. Terapkan aturan transaksi, roster lock, validasi dan dark UI dalam PRD. Jalankan tes relevan menggunakan database testing terpisah, perbarui dokumentasi/progres, laporkan hasil serta blocker, lalu berhenti. Jangan lanjut ke Phase 3.

### Prompt Phase 3

> Baca `prd.md`, `PROGRESS.md`, dan implementasi sebelumnya. Implementasikan hanya Phase 3 — Voting Kiosk. Buat halaman tanpa login, card foto/nama, modal konfirmasi, submit suara atomik dengan UUID idempotensi dan ballot_epoch, status ditutup, error/retry, serta sukses dan kembali otomatis 3 detik. Pastikan hasil hanya dapat diakses admin dan terintegrasi dengan dashboard. Uji seluruh alur dan duplikasi, perbarui dokumentasi/progres, laporkan hasil serta blocker, lalu berhenti. Jangan lanjut ke Phase 4.

### Prompt Phase 4

> Baca `prd.md` dan `PROGRESS.md`. Kerjakan Phase 4 — QA, Hardening & Local Deployment. Audit implementasi terhadap seluruh acceptance criteria dan checklist testing; uji MySQL locking, keamanan admin, offline, persistensi data, responsivitas dan performa. Perbaiki bug tanpa memperluas scope. Build aset lokal, siapkan konfigurasi localhost, dokumentasikan backup/restore dan langkah operasional Windows. Jangan menghapus database aktual. Laporkan tes yang benar-benar dijalankan, hasil, blocker dan status kesiapan akhir.

## 17. Panduan operasional yang wajib didokumentasikan

### Sebelum pemilihan

- Jalankan MySQL dan server Laravel pada loopback, pastikan aset sudah dibuild dan tidak ada error.
- Login admin, masukkan kandidat sebenarnya, periksa foto dan ejaan nama.
- Lakukan latihan voting sebelum acara; tutup voting, backup jika diperlukan, lalu reset suara latihan dengan konfirmasi password.
- Pastikan total suara nol dan minimal dua kandidat. Buka voting, logout admin, buka halaman publik, aktifkan fullscreen/kiosk browser.
- Siapkan daftar hadir manual di luar bilik, pastikan laptop terhubung ke daya dan tidak masuk sleep.

### Selama pemilihan

- Petugas memastikan setiap orang hanya masuk dan memilih satu kali; jaga kerahasiaan pilihan.
- Jika UI gagal atau status suara belum pasti, jangan menginstruksikan pemilih langsung membuat suara baru; tangani sesuai aturan retry/idempotensi dan periksa total secara privat.
- Jangan mengubah kandidat atau mereset suara selama pemilihan.

### Setelah pemilihan

- Hentikan antrean, login admin, tutup voting, periksa hasil, cocokkan total suara dengan jumlah pemilih yang telah menggunakan hak suara.
- Jika berbeda, dokumentasikan selisih; jangan mengubah suara secara manual agar cocok dengan daftar hadir.
- Backup database serta folder foto dan simpan hasil secara aman sebelum menghentikan server.
- Reset hanya jika memang akan memulai pemilihan baru dan hasil lama sudah diamankan.

## 18. Final definition of done

- Semua FR-01 sampai FR-15 terpenuhi.
- Seluruh tes penting lulus atau memiliki status keterbatasan yang eksplisit; blocker yang memengaruhi integritas suara harus diselesaikan sebelum penggunaan nyata.
- Website berjalan tanpa internet pada satu laptop, tidak menerima koneksi perangkat lain, dan tidak memerlukan login pemilih.
- Dashboard dan operasi admin terlindungi autentikasi, tidak menampilkan hasil ke pemilih.
- Suara tidak terduplikasi karena retry/klik ganda dan tetap tersimpan setelah restart.
- Dokumentasi cukup untuk menjalankan aplikasi tanpa bantuan pengembang pada hari pemilihan.

## 19. Keputusan teknis tambahan

Default yang ditetapkan untuk memperjelas implementasi: minimum dua kandidat, status awal ditutup, roster dikunci sejak suara pertama hingga reset, UUID request dan ballot_epoch, foto maksimal 2 MB, redirect 3 detik, hasil diperbarui saat dashboard dimuat, dan empat fase pengembangan. Ini bukan tambahan fitur untuk pemilih; keputusan tersebut menjaga integritas dan kesederhanaan sistem. Tidak ada jaminan satu orang satu suara secara otomatis karena tidak ada autentikasi atau identifikasi pemilih.


## Patch 01 — Visi dan Misi Kandidat

- Visi (maks. 2.000 karakter) dan misi (maks. 5.000 karakter) opsional, plain text, tersimpan di MySQL.
- Admin mengelola melalui form kandidat dengan roster lock yang sama.
- Pemilih melihat detail melalui dialog terpisah; tidak mengirim suara. Kandidat tanpa profil tetap dapat dipilih.
- Pertahankan idempotensi, ballot_epoch, aset lokal, dan kerahasiaan hasil.

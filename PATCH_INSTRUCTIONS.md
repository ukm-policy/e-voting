# Patch 01 — Visi & Misi Kandidat

Basis: e-voting-main.zip yang diberikan pengguna. ZIP ini hanya berisi file tambahan dan file yang diganti. Tidak berisi .env, database, vendor, node_modules, atau foto kandidat.

## Pemasangan (Windows / PowerShell)

1. Tutup voting. Hentikan server Laravel. Backup database development, foto dan source code. Jangan reset suara untuk memasang patch.
2. Ekstrak ZIP ini ke folder sementara. Salin seluruh isinya ke root project `D:\webukmpolicy\e-voting` (folder yang berisi artisan). Izinkan replace file. Jika source lokal lebih baru daripada ZIP referensi, bandingkan perubahan sebelum overwrite.
3. Aktifkan MySQL. Dari terminal project jalankan:

```powershell
cd D:\webukmpolicy\e-voting
php artisan optimize:clear
php artisan migrate
npm run build
php artisan test
php artisan serve --host=127.0.0.1 --port=8000
```

Pastikan phpunit.xml tetap menunjuk ke evoting_test, bukan evoting_db. Jika dependency frontend belum terpasang, jalankan `npm ci` sebelum build (membutuhkan akses registry/cache). Tidak ada dependency baru. Jika dependency PHP belum ada, jalankan `composer install`.

Jangan gunakan migrate:fresh, db:wipe, atau reset suara. Migration menambah dua kolom nullable dan mempertahankan baris lama. Jika build atau migration gagal, jangan mulai voting; periksa pesan error.

## Verifikasi
- Login admin. Saat roster tidak terkunci, isi visi dan misi dua kandidat berbeda dan simpan. Coba edit, kosongkan salah satu kolom dan cek validasi.
- Buka voting; klik Lihat Visi & Misi, baca teks, tekan Escape atau Tutup. Total suara tidak berubah. Coba keyboard Tab dan konten panjang.
- Klik foto/nama atau Pilih Kandidat; konfirmasi, periksa satu suara dan redirect tiga detik.
- Pastikan kandidat tanpa profil tetap bisa dipilih, dan admin tidak dapat mengedit profil saat roster terkunci.
- Jalankan regression test pada database testing dan cek offline.

## Status pengujian
PHP lint dan JavaScript syntax check dilakukan di lingkungan pembuat patch. PHPUnit, migration MySQL, Vite build dan browser UAT belum dijalankan di lingkungan tersebut karena dependency project dan database tidak tersedia. Jalankan perintah di atas sebelum penggunaan.

## Pemulihan
Jika perlu kembali ke versi lama, hentikan server dan pulihkan source backup. Kolom tambahan boleh dibiarkan karena nullable; jangan rollback migration secara sembarangan karena dapat menghapus visi/misi atau migration lain. Pulihkan database hanya sesuai prosedur backup, jangan menimpa suara aktual dengan backup lama.

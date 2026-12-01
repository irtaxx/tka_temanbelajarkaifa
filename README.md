# Try Out TKA SD & SMP – Teman Belajar Kaifa

Platform web untuk latihan dan Try Out TKA berbasis komputer (CBT): bank soal, mesin ujian dengan timer server, skoring otomatis, pembahasan, rapor capaian per Sub Materi, dan analitik untuk tentor.

> **Status: prototipe.** Matriks Materi/Sub Materi dan soal masih data dummy. Lampiran 1 resmi tinggal diinput lewat menu **Matriks** (admin).

## Fitur

| Modul | Peran | Isi |
|---|---|---|
| Akun | Admin | Kelola admin/tentor/siswa, import siswa dari Excel, reset password (admin & tentor) |
| Matriks Asesmen | Admin | Mata Uji → Materi → Sub Materi per jenjang |
| Bank Soal | Admin, Tentor | PG, PGK MCMA, PGK Kategori; soal tunggal & soal grup (stimulus bersama); editor dengan rumus LaTeX (KaTeX), tabel, gambar; import Excel |
| Paket | Admin | Try Out (1×, wajib timer) atau Latihan (boleh ulang, timer opsional); pilih Sub Materi & soal; acak soal/opsi; jadwal buka–tutup; assign siswa |
| CBT | Siswa | Timer dari jam server, autosave tiap jawaban + cadangan di perangkat, nomor soal & ragu-ragu, split-view untuk soal grup, auto-submit saat waktu habis |
| Penilaian | Sistem | All-or-nothing untuk semua tipe, bobot sama, nilai % benar (0–100, 2 desimal), kategori Istimewa/Baik/Memadai/Kurang + catatan IRT |
| Pembahasan | Tentor, Siswa | Latihan: langsung terbuka. Try Out: dibuka manual oleh tentor |
| Rapor & Analitik | Siswa, Tentor, Admin | Rapor per Sub Materi (web & PDF), tren antar-Try Out, kekuatan/kelemahan, peringkat (staf saja), analisis butir (p & D), ekspor Excel |

## Menjalankan di komputer (XAMPP)

Butuh PHP ≥ 8.2 dengan ekstensi `gd`, `zip`, `pdo_mysql`, `intl`, `mbstring`, `fileinfo`, Composer, dan Node.js (hanya untuk build aset).

```bash
composer install
npm install && npm run build
cp .env.example .env      # lalu set APP_ENV=local, APP_DEBUG=true, APP_URL=http://127.0.0.1:8000, DB_*
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Akun contoh dari seeder (**ganti setelah deploy**):

| Peran | Username | Password |
|---|---|---|
| Admin | `admin` | `admin12345` |
| Tentor | `tentor` | `tentor12345` |
| Siswa SD | `siswasd1`, `siswasd2` | `siswa12345` |
| Siswa SMP | `siswasmp1`, `siswasmp2` | `siswa12345` |

Tes otomatis (pakai database `tka_kaifa_test`):

```bash
php artisan test
```

## Deploy ke cPanel (shared hosting)

Aset frontend (`public/build`) sudah ikut di repository, jadi server **tidak perlu Node.js**.

1. **PHP**: cPanel → *MultiPHP Manager*, set subdomain ke PHP 8.2 atau lebih baru. Di *Select PHP Version → Extensions* pastikan `gd`, `zip`, `pdo_mysql`, `intl`, `mbstring`, `fileinfo` aktif.
2. **Database**: cPanel → *MySQL Databases*, buat database + user, beri user akses **ALL PRIVILEGES** ke database itu.
3. **Kode** (via *Terminal* atau SSH), letakkan di luar `public_html`:
   ```bash
   cd ~
   git clone https://github.com/irtaxx/tka_temanbelajarkaifa.git tka
   cd tka
   composer install --no-dev --optimize-autoloader
   cp .env.example .env        # isi DB_DATABASE, DB_USERNAME, DB_PASSWORD, APP_URL
   php artisan key:generate
   php artisan migrate --seed --force
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   chmod -R 775 storage bootstrap/cache
   mkdir -p public/uploads && chmod 775 public/uploads
   ```
   Jika `composer` tidak tersedia di server, jalankan `composer install --no-dev` di komputer lalu unggah folder `vendor/`.
4. **Subdomain**: cPanel → *Domains* → buat `tka.temanbelajarkaifa.id` dengan **Document Root** `tka/public`.
5. **SSL**: cPanel → *SSL/TLS Status* → *Run AutoSSL* untuk subdomain.
6. **Cron Job** (mengumpulkan otomatis sesi yang waktunya habis walaupun siswa menutup browser): cPanel → *Cron Jobs*, tiap menit:
   ```
   * * * * * cd /home/USERNAME_CPANEL/tka && php artisan schedule:run >> /dev/null 2>&1
   ```
   Jika `php` di cron bukan versi 8.2, pakai path lengkap, misalnya `/opt/cpanel/ea-php82/root/usr/bin/php`.
7. Login sebagai `admin`, **ganti semua password akun contoh**, lalu hapus/ubah data dummy.

### Deploy tanpa Terminal/SSH (Git Version Control + Cron Jobs)

Untuk hosting yang tidak menyediakan Terminal maupun SSH. Perintah `artisan` dijalankan lewat **Cron Jobs**, hasilnya ditulis ke file log yang dibaca lewat File Manager.

1. **Git Version Control → Create**: biarkan *Clone a Repository* menyala, isi *Clone URL* `https://github.com/irtaxx/tka_temanbelajarkaifa.git`, *Repository Path* `/home/USERNAME/tka`, *Repository Name* `tka`.
2. **File Manager**: unggah `vendor.zip` (hasil `composer install --no-dev` di komputer) ke folder `tka`, lalu *Extract*. Buat file `.env` di folder `tka` (isi dari `.env.example`, lengkapi `APP_KEY`, `DB_*`, `APP_URL`).
3. **MySQL Database Wizard**: buat database + user dengan ALL PRIVILEGES.
4. **Cron Jobs**, cek PHP (sekali jalan, hapus setelah file muncul):
   ```
   ls -d /opt/cpanel/ea-php*/root/usr/bin/php > /home/USERNAME/tka/storage/logs/php-check.log 2>&1; /usr/local/bin/php -v >> /home/USERNAME/tka/storage/logs/php-check.log 2>&1
   ```
5. **Cron Jobs**, deploy (sekali jalan, hapus setelah log berisi "Selesai"):
   ```
   cd /home/USERNAME/tka && /opt/cpanel/ea-php82/root/usr/bin/php artisan tka:deploy >> storage/logs/deploy.log 2>&1
   ```
   `tka:deploy` mengecek PHP & ekstensi, membuat folder yang dibutuhkan, menjalankan migrasi, mengisi data contoh **hanya jika database kosong**, dan membuat cache. Aman bila terjalankan berulang.
6. Subdomain dengan document root `tka/public`, PHP 8.2+, AutoSSL, lalu cron rutin `schedule:run` tiap menit (lihat langkah 6 di atas).

   **Jika cPanel mewajibkan document root di dalam `public_html`** (mis. `public_html/tka.domain.id`), biarkan document root itu dan tambahkan opsi `--publik` pada cron deploy:
   ```
   cd /home/USERNAME/tka && /opt/cpanel/ea-php82/root/usr/bin/php artisan tka:deploy --publik=/home/USERNAME/public_html/tka.domain.id >> storage/logs/deploy.log 2>&1
   ```
   Folder subdomain diisi `index.php` yang memanggil aplikasi di folder `tka` (kode, `.env`, dan `vendor` tetap di luar `public_html`), plus salinan aset publik. Gambar soal disimpan di `uploads` folder subdomain. Selalu sertakan `--publik` setiap menjalankan deploy agar aset hasil build ikut diperbarui.

Update berikutnya: **Git Version Control → Manage → Pull or Deploy → Update from Remote**, lalu jalankan cron `tka:deploy` sekali lagi. Jika `composer.lock` berubah, unggah ulang `vendor.zip`.

### Memperbarui aplikasi

```bash
cd ~/tka
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Sebelum `git push` dari komputer, jalankan `npm run build` supaya `public/build` ikut terbaru.

## Catatan teknis

- **Integritas ujian**: deadline disimpan di database saat sesi dimulai; klien hanya menampilkan hitung mundur dan disinkron tiap 30 detik. Jawaban yang tiba setelah deadline (+5 detik toleransi) ditolak. Kunci jawaban tidak pernah dikirim ke browser selama ujian. Soal tidak bisa diakses sebelum jadwal buka.
- **Soal grup** selalu tampil berurutan sebagai satu blok walaupun pengacakan soal aktif.
- **Mengubah soal** yang sudah dipakai tidak mengubah nilai sesi yang sudah dikumpulkan; id opsi dipertahankan supaya riwayat jawaban tetap terbaca. Soal yang sudah pernah dikerjakan tidak bisa dihapus.
- **Gambar** soal disimpan di `public/uploads` (tidak perlu symlink storage di shared hosting).
- Skala target: < 50 peserta serentak per sesi; autosave memakai request kecil per jawaban.

# Bank Sampah Sahabat Ibu

Aplikasi web untuk pengurus dan nasabah Bank Sampah Sahabat Ibu, Perumahan Taman Gading, Jember. Nasabah melihat saldo, riwayat setoran, harga sampah, dan mengajukan dan membatalkan penarikan. Pengurus mencatat setoran, mengelola nasabah, harga, penarikan, dan laporan.

Teknologi: Laravel 13, PHP 8.3, MySQL (atau SQLite), Blade, CSS, dan JavaScript biasa. Aplikasi tidak memakai Node.js atau npm, jadi tidak ada proses build frontend. Backend dan frontend berjalan dalam satu server Laravel.

## Role

| Role | Tugas | Cara mendapat akun |
| --- | --- | --- |
| Pengurus (admin) | Menyetujui pendaftar, mengelola nasabah, mencatat setoran, mengatur jenis dan harga sampah, menyetujui, menolak, dan mencairkan penarikan, mencetak dan mengekspor laporan | Dibuat `AdminSeeder` dari `ADMIN_EMAIL` dan `ADMIN_PASSWORD` |
| Nasabah | Melihat profil, saldo, dan riwayat setoran, melihat harga, mengajukan penarikan | Daftar sendiri (email, atau akun Google) lalu menunggu persetujuan pengurus, atau ditambahkan langsung oleh pengurus |

## Prasyarat

- PHP 8.3 atau lebih baru dengan ekstensi `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo`, `pdo_mysql` (atau `pdo_sqlite`), `tokenizer`, `xml`, dan `zip`.
- Composer 2.
- MySQL 8 atau MariaDB 10.6 atau lebih baru. SQLite juga bisa untuk percobaan cepat.
- Git.
- Akun Gmail dengan App Password bila email verifikasi harus terkirim sungguhan. Untuk percobaan lokal, email boleh ditulis ke berkas log (lihat langkah 3).

## Instalasi

### 1. Ambil kode dan pasang dependensi

```sh
git clone https://github.com/razshelia/BankSampah-SahabatIbu.git
cd BankSampah-SahabatIbu
composer install
```

Semua dependensi backend ada di Composer. Huruf, model 3D, dan `GLTFLoader.js` sudah tersimpan di folder `public/`. Library Three.js, GSAP, Lenis, dan Motion dimuat dari CDN (cdnjs dan jsDelivr), jadi komputer perlu terhubung ke internet saat membuka aplikasi.

### 2. Siapkan berkas `.env`

PowerShell Windows:

```powershell
Copy-Item .env.example .env
```

macOS atau Linux:

```sh
cp .env.example .env
php artisan key:generate
```

Di Windows, jalankan `php artisan key:generate` setelah menyalin berkas.

### 3. Isi konfigurasi di `.env`

**Database MySQL.** Buat database kosong, misalnya `bank_sampah`, lalu ubah blok database:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bank_sampah
DB_USERNAME=root
DB_PASSWORD=
```

**Database SQLite (alternatif).** Biarkan `DB_CONNECTION=sqlite`, lalu buat berkas kosong:

```sh
touch database/database.sqlite
```

Di PowerShell: `New-Item database/database.sqlite`.

**Akun pengurus pertama.** Kedua isian ini wajib. Kata sandi minimal 10 karakter dan memuat huruf serta angka.

```env
ADMIN_EMAIL=pengurus@example.test
ADMIN_PASSWORD=GantiSandi2026
```

**Email.** Pendaftar baru menerima tautan verifikasi lewat email, tautan berlaku 24 jam. Ada dua pilihan:

- Percobaan lokal tanpa SMTP: isi `MAIL_MAILER=log`. Tautan verifikasi tertulis di `storage/logs/laravel.log`.
- Gmail: aktifkan Verifikasi 2 Langkah, buat App Password, lalu isi `MAIL_USERNAME` dengan alamat Gmail dan `MAIL_PASSWORD` dengan App Password 16 karakter.

**Opsional.**

| Variabel | Fungsi |
| --- | --- |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Masuk dan daftar dengan Google. Alamat redirect: `http://localhost:8000/auth/google/callback`. Tanpa ini, tombol Google tidak berfungsi dan login email tetap jalan. |
| `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | Kotak Cloudflare Turnstile di halaman masuk dan daftar. Kosong berarti kotak mati. |
| `BATAS_PENARIKAN_UMUM` | Batas penarikan per pengajuan untuk nasabah umum. Bawaan Rp100.000, isi `0` untuk menonaktifkan. |
| `LOGIN_MAX_PER_EMAIL`, `LOGIN_MAX_PER_IP` | Batas percobaan login gagal. Bawaan 5 per email dan 20 per IP. |
| `ADMIN_WHATSAPP` | Nomor tombol "Hubungi Admin". |

Setelah mengubah `.env` pada aplikasi yang konfigurasinya sudah di-cache, jalankan `php artisan config:clear`.

### 4. Migrasi dan seeding

```sh
php artisan migrate
php artisan db:seed
```

`db:seed` membuat akun pengurus, jenis sampah Kertas, Botol Plastik, dan Logam, serta harga awal contoh. Seeder tidak menimpa admin atau harga yang sudah ada, jadi aman dijalankan ulang. Pengurus wajib mengganti kata sandi saat login pertama.

### 5. Jalankan aplikasi

```sh
php artisan serve
```

Buka `http://localhost:8000`. Backend dan frontend sudah ikut berjalan, tidak ada proses kedua. Email verifikasi dikirim langsung, jadi tidak ada queue worker yang perlu dijalankan.

## Akun untuk pengujian

Jalankan data demo setelah langkah 4:

```sh
php artisan db:seed --class=DemoSeeder
```

Seeder ini membuat 24 nasabah, 140 setoran selama sekitar 70 hari, dan 16 pengajuan penarikan dengan status beragam. Data yang sudah ada dilewati bila seeder dijalankan ulang, dan seeder menolak berjalan di production. Semua akun demo sudah terverifikasi emailnya.

| Role | Email | Kata sandi | Keterangan |
| --- | --- | --- | --- |
| Pengurus | nilai `ADMIN_EMAIL` | nilai `ADMIN_PASSWORD` | Aplikasi meminta ganti kata sandi saat login pertama |
| Nasabah | `jungkook.bts@example.test` | `Password123!` | Aktif, punya riwayat transaksi |
| Nasabah | `felix.straykids@example.test` | `Password123!` | Aktif, nasabah kategori umum (kena batas penarikan) |
| Nasabah | `hyein.newjeans@example.test` | `Password123!` | Menunggu persetujuan pengurus |
| Nasabah | `seokjin.bts@example.test` | `Password123!` | Nonaktif, saldo nol |

Alur lengkap untuk demonstrasi:

1. Daftar sebagai nasabah baru di `/register`, buka tautan verifikasi dari email, lalu lihat halaman status menunggu persetujuan.
2. Masuk sebagai pengurus, setujui pendaftar di menu nasabah, lalu catat setoran sampah.
3. Masuk sebagai nasabah, cek saldo dan riwayat, lalu ajukan penarikan.
4. Masuk lagi sebagai pengurus, proses penarikan, lalu buka laporan.

Jika hanya perlu sebagian data demo, jalankan `NasabahDemoSeeder`, lalu `SetoranDemoSeeder`, kemudian `PenarikanDemoSeeder`. Urutannya penting. Untuk mengulang dari database kosong:

```sh
php artisan migrate:fresh --seed
php artisan db:seed --class=DemoSeeder
```

`migrate:fresh` menghapus semua tabel beserta datanya. Pakai hanya pada database yang boleh dikosongkan.

## Pengujian

```sh
php artisan test
```

Tes memakai SQLite di memori, jadi tidak menyentuh database `.env`.

## Menjalankan di server (production)

- Isi `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` dengan alamat https lengkap.
- Bila HTTPS diakhiri di proxy atau Cloudflare, isi `TRUSTED_PROXIES=*` agar alamat IP dan skema terbaca benar.
- Pastikan `CACHE_STORE` bukan `array`, karena pembatas login memakai cache.
- Arahkan root web server ke folder `public/`.

## Struktur singkat

| Folder | Isi |
| --- | --- |
| `app/Http/Controllers` | Logika backend per fitur |
| `app/Models` | Model dan aturan saldo |
| `database/migrations` | Skema database |
| `database/seeders` | Seeder admin, harga, dan data demo |
| `resources/views` | Tampilan Blade |
| `public/assets` | CSS, JavaScript, huruf, dan model 3D |
| `tests` | Tes fitur dan unit |

## Kredit

Model 3D oleh Kenney.nl, lisensi CC0. Huruf Bricolage Grotesque dan Plus Jakarta Sans berlisensi OFL.

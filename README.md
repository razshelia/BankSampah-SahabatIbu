# Bank Sampah Sahabat Ibu

Aplikasi ini membantu pengurus dan nasabah Bank Sampah Sahabat Ibu di Perumahan Taman Gading, Jember. Dibangun dengan Laravel 13, PHP 8.3, MySQL, Blade, CSS, dan JavaScript.

## Menjalankan aplikasi

Pastikan PHP, Composer, MySQL, dan ekstensi PHP `bcmath` sudah tersedia. Buat database kosong, lalu pasang dependensi:

```sh
composer install
```

Salin `.env.example` menjadi `.env`. Di PowerShell Windows, jalankan:

```powershell
Copy-Item .env.example .env
```

Di macOS atau Linux, gunakan `cp .env.example .env`. Setelah itu, isi pengaturan `DB_*`, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` di `.env`, lalu jalankan:

```sh
php artisan key:generate
php artisan migrate
php artisan db:seed
```

Seeder awal membuat akun pengurus, jenis sampah Kertas, Botol Plastik, dan Logam, serta harga awal berupa contoh. Harga yang sudah ditetapkan pengurus tidak akan ditimpa saat seeder dijalankan lagi. Pengurus perlu mengganti kata sandi setelah login pertama.

Alamat email dan kata sandi pengurus berasal dari `ADMIN_EMAIL` dan `ADMIN_PASSWORD`. Batas penarikan nasabah umum diatur lewat `BATAS_PENARIKAN_UMUM`; nilai awalnya Rp100.000, dan isi `0` untuk menonaktifkannya. Pengaturan aplikasi ada di [config/app.php](./config/app.php). Kalau `.env` baru saja diubah setelah konfigurasi di-cache, jalankan `php artisan config:clear`.

## Mencoba dengan data demo

Untuk mengisi database dengan data uji, jalankan:

```sh
php artisan db:seed --class=DemoSeeder
```

Seeder ini membuat 24 nasabah, 140 setoran selama sekitar 70 hari, dan 16 pengajuan penarikan dengan status yang beragam. Nama akun demo mengambil tema K-pop. Data yang sudah ada akan dilewati saat seeder dijalankan ulang, dan seeder ini tidak bisa dijalankan di production.

Semua akun demo memakai kata sandi `Password123!`. Beberapa akun yang bisa dipakai:

- `jungkook.bts@example.test` — aktif, dengan riwayat transaksi.
- `hyein.newjeans@example.test` — menunggu verifikasi.
- `seokjin.bts@example.test` — nonaktif, saldo nol.
- `felix.straykids@example.test` — nasabah umum.

Jika hanya perlu sebagian data, jalankan `NasabahDemoSeeder`, lalu `SetoranDemoSeeder`, kemudian `PenarikanDemoSeeder`—urutannya penting. Untuk mengulang dari database kosong, jalankan:

```sh
php artisan migrate:fresh --seed
php artisan db:seed --class=DemoSeeder
```

**Perhatian:** `migrate:fresh` menghapus semua tabel beserta datanya. Gunakan hanya jika database tersebut memang boleh dikosongkan.

## Pengujian

Jalankan seluruh tes dengan:

```sh
php artisan test
```

Adegan 3D dibuat dengan Three.js. Aset 3D Mini Arcade dan Nature Kit oleh Kenney.nl digunakan di bawah lisensi CC0.

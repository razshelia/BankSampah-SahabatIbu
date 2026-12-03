# Panduan desain

Dokumen ini merangkum arah visual antarmuka Bank Sampah Sahabat Ibu. Gunakan sebagai acuan saat mengubah halaman atau menambah komponen agar pengalaman pengurus dan nasabah tetap konsisten.

## Karakter visual

Antarmuka terasa hangat, bersahabat, dan mudah dipahami. Nuansa hijau gelap dan permukaan kaca menghubungkan portal dengan simulasi garasi 3D, sementara panel alat dan tabel memakai warna krem agar informasi operasional mudah dibaca.

## Fondasi visual

### Warna

| Peran | Warna | Penggunaan |
|---|---|---|
| Latar utama | `#1b211e` | Latar halaman gelap |
| Teks utama | `#eef5f0` | Teks di atas latar gelap |
| Permukaan kaca | `#141c18a8` | Navigasi dan panel |
| Hijau utama | `#6fe0a2` | Aksi utama, pilihan aktif, dan keberhasilan |
| Hijau gelap | `#2f7d5b` | Bayangan tombol dan aksen |
| Kuning | `#f3c64f` | Peringatan, label, dan sorotan |
| Krem alat | `#f1ead8` | Badan alat interaktif |
| Kertas | `#f6f0df` | Tabel dan permukaan data |
| Merah | `#e5594b` | Aksi berisiko atau status bermasalah |

Pakai variabel CSS yang sudah tersedia, seperti `--ink`, `--glass`, `--line`, `--green`, dan `--yel`, sebelum menambahkan warna baru.

### Tipografi

Gunakan Rubik sebagai jenis huruf utama dengan fallback Segoe UI dan Trebuchet MS. Angka saldo, berat, dan nominal harus mudah dibedakan; utamakan ukuran responsif dan angka tabular bila tersedia.

## Tata letak dan komponen

- **Halaman tamu dan onboarding:** navigasi ringkas, panel kaca, serta latar garasi 3D bila sesuai. Halaman error menggunakan panel yang jelas dan tidak memuat latar 3D agar pesan mudah dibaca.
- **Portal setelah login:** header tetap di atas, navigasi samping yang dapat diciutkan, dan area konten yang menyesuaikan layar. Konten tetap menjadi fokus ketika latar 3D aktif.
- **Panel alat:** gunakan pola mesin krem dengan rangka gelap, layar LCD gelap, angka hijau muda, dan tombol tebal. Pertahankan pola ini pada formulir operasional.
- **Tabel:** tampilkan data seperti buku tabungan di atas permukaan kertas. Pada layar kecil, setiap baris berubah menjadi kartu agar tidak perlu menggulir tabel ke samping.
- **Status:** gunakan warna dan label teks secara bersamaan; jangan mengandalkan warna saja untuk menyampaikan status.

Komponen dan stylesheet yang menjadi acuan:

- [style.css](./public/assets/style.css) — fondasi warna, tipografi, navigasi, panel, dan tombol.
- [alat.css](./public/assets/alat.css) — panel alat, layar, formulir, dan tombol mesin.
- [visual.css](./public/assets/visual.css) — tab, dashboard, grafik, katalog, dan tabel.
- [layar-penuh.css](./public/assets/layar-penuh.css) — tata letak portal setelah login dan perilaku responsif.

## Responsif dan aksesibilitas

- Susun grid dengan kolom yang dapat menyusut; cegah teks, tabel, dan formulir memperlebar layar.
- Pertahankan area tekan yang nyaman, fokus keyboard yang terlihat, label formulir yang jelas, serta kontras teks yang memadai.
- Hormati preferensi `prefers-reduced-motion` untuk animasi.
- Pastikan komponen tetap dapat digunakan pada ponsel, bukan hanya mengecilkan tampilan desktop.

## Aturan implementasi

Gaya antarmuka dikelola dengan Blade, JavaScript, dan CSS biasa; Tailwind bukan bagian dari tumpukan desain saat ini. Letakkan gaya statis pada class stylesheet yang sesuai. Inline style hanya digunakan untuk nilai yang benar-benar dinamis, seperti nilai grafik atau progres.

<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Bank Sampah Sahabat Ibu · Perum. Taman Gading, Jember</title>
<meta name="description" content="Setorkan sampah terpilah, simpan hasilnya sebagai tabungan. Cek harga, saldo, dan riwayat setoran di Bank Sampah Sahabat Ibu, Jember.">
@include('partials.theme-init')
<link rel="preload" href="{{ asset('assets/fonts/bricolage-grotesque-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('assets/fonts/plus-jakarta-sans-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('assets/style.css') }}?v=24">
<link rel="stylesheet" href="{{ asset('assets/tampilan.css') }}?v=6">
<link rel="stylesheet" href="{{ asset('assets/onboarding.css') }}?v=12">
<link rel="stylesheet" href="{{ asset('assets/tema.css') }}?v=5">
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}"></head>
<body data-view="luar" class="onb-body">
@include('partials.icons')
@php
    $tujuan = auth()->check()
        ? (auth()->user()->role === 'admin'
            ? route('admin.dashboard')
            : (auth()->user()->hasVerifiedEmail() ? route('nasabah.dashboard') : route('verification.notice')))
        : null;
    $labelTujuan = auth()->check() && auth()->user()->role === 'nasabah' && ! auth()->user()->hasVerifiedEmail()
        ? 'Lanjutkan pendaftaran'
        : 'Buka dashboard';
@endphp
<header id="top" class="onb-top">
    <a class="top-brand" href="{{ url('/') }}" aria-label="Bank Sampah Sahabat Ibu">
        <img class="logo" src="{{ asset('assets/logo-mark.svg') }}" alt="" width="34" height="34">
        <span>Sahabat Ibu</span>
    </a>
    <nav class="onb-nav" aria-label="Navigasi halaman">
        <a href="#fitur-bagian">Layanan</a>
        <a href="#info">Info</a>
        <a href="#lokasi">Lokasi</a>
    </nav>
    <div class="right">
        @include('partials.theme-toggle')
        @include('partials.wa-admin')
        @if ($tujuan)
            <a class="g tl welcome-entry" href="{{ $tujuan }}"><svg class="i"><use href="#i-user"/></svg><span class="welcome-entry-label">{{ $labelTujuan }}</span></a>
        @else
            <a class="g tl welcome-entry" href="{{ route('login') }}"><svg class="i"><use href="#i-key"/></svg><span class="welcome-entry-label">Masuk / Daftar</span></a>
        @endif
    </div>
</header>
<div id="toast" role="status" aria-live="polite"></div>

<main class="onb">
    <h1 id="judul" class="onb-sr-only">Bank Sampah Sahabat Ibu</h1>

    <section class="onb-panggung" aria-label="Pengantar">
        <div class="onb-hero-teks">
            <p class="onb-judul-kecil" aria-hidden="true">Bank Sampah</p>
            <p class="onb-judul-tampil" aria-hidden="true">
                <span class="onb-judul-sahabat">Sahabat</span>
                <span class="onb-judul-ibu">Ibu</span>
            </p>
            <p class="onb-subjudul">Setorkan sampah terpilah, cek harga per kilogram, dan pantau saldo tabungan warga langsung dari ponsel.</p>
            <div class="onb-hero-aksi">
                @if ($tujuan)
                    <a class="btn" href="{{ $tujuan }}"><svg class="i" aria-hidden="true"><use href="#i-user"/></svg>{{ $labelTujuan }}</a>
                @else
                    <a class="btn" href="{{ route('login') }}"><svg class="i" aria-hidden="true"><use href="#i-key"/></svg>Masuk / Daftar</a>
                @endif
                <a class="btn o" href="#fitur-bagian"><svg class="i" aria-hidden="true"><use href="#i-tag"/></svg>Lihat layanan</a>
            </div>
            <ul class="onb-sorotan" aria-label="Ringkasan layanan">
                <li><strong>Terpilah</strong><span>Harga jelas per kg</span></li>
                <li><strong>Tercatat</strong><span>Saldo &amp; riwayat rapi</span></li>
                <li><strong>Mandiri</strong><span>Ajukan tarik kapan saja</span></li>
            </ul>
        </div>
        <div class="onb-hero" data-3d="hero" data-in role="button" tabindex="0" aria-label="Mesin arcade 3D bertuliskan Sahabat Ibu. Seret untuk memutar, klik atau tekan Enter atau Spasi untuk bermain.">
            <div class="onb-hero-marquee" aria-hidden="true"><div class="onb-hero-marquee-lajur"><span>BANK SAMPAH</span><span>SAHABAT IBU</span><span>BANK SAMPAH</span><span>SAHABAT IBU</span></div></div>
            <span class="onb-label">Seret untuk putar · klik mesin untuk main</span>
        </div>
    </section>

    <section class="onb-tengah" id="fitur-bagian" aria-label="Info singkat">
        <div class="onb-tanya">
            <div class="onb-tanya-kepala kaca" data-tanya-trigger>
                <button type="button" class="onb-tanda" id="tanda" aria-expanded="false" aria-controls="fitur" aria-label="Tampilkan atau sembunyikan fitur website">?</button>
                <div class="onb-tanya-teks">
                    <small class="kick">Layanan warga</small>
                    <h2 class="onb-tanda-ket">Apa saja yang bisa Ibu lakukan di sini?</h2>
                    <span class="onb-tanya-petunjuk" data-tanya-petunjuk>Klik untuk melihat 5 layanan utama</span>
                </div>
                <span class="onb-tanya-panah" aria-hidden="true"><svg class="i" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg></span>
            </div>
            <ul class="onb-fitur" id="fitur" role="list" hidden>
                <li class="onb-fitur-kartu kaca"><span class="ik"><svg class="i" aria-hidden="true"><use href="#i-tag"/></svg></span><b>Harga sampah</b><span>Lihat harga per kilogram untuk tiap jenis sampah.</span></li>
                <li class="onb-fitur-kartu kaca"><span class="ik"><svg class="i" aria-hidden="true"><use href="#i-cash"/></svg></span><b>Saldo tabungan</b><span>Cek saldo tersedia dari ponsel kapan saja.</span></li>
                <li class="onb-fitur-kartu kaca"><span class="ik"><svg class="i" aria-hidden="true"><use href="#i-scale"/></svg></span><b>Riwayat setoran</b><span>Buka catatan setoran dan berat tiap jenis sampah.</span></li>
                <li class="onb-fitur-kartu kaca"><span class="ik"><svg class="i" aria-hidden="true"><use href="#i-door"/></svg></span><b>Tarik dana</b><span>Ajukan penarikan, lalu pantau statusnya sampai pengurus memprosesnya.</span></li>
                <li class="onb-fitur-kartu kaca"><span class="ik"><svg class="i" aria-hidden="true"><use href="#i-shield"/></svg></span><b>Data terjaga</b><span>Ibu hanya melihat data akun sendiri. Pengurus mencatat setoran.</span></li>
            </ul>
        </div>
        <div class="onb-info-panggung" data-info-panggung>
            <div class="onb-sambung-wadah">
                <div class="onb-sambung" data-3d="sambung" role="button" tabindex="0" aria-label="Mesin info 3D bertuliskan Sahabat Ibu. Ketuk untuk mengeluarkan info, atau seret untuk memutar.">
                    <div class="onb-sambung-marquee" aria-hidden="true"><div class="onb-sambung-marquee-lajur"><span>TENTANG KAMI</span><span>TENTANG KAMI</span><span>TENTANG KAMI</span><span>TENTANG KAMI</span></div></div>
                </div>
                <button type="button" class="onb-sambung-tombol" data-info-buka aria-expanded="false" aria-controls="info">
                    <span class="onb-sambung-titik" aria-hidden="true"></span>
                    <span data-info-tombol-teks>Ketuk mesin untuk buka Info Sahabat Ibu</span>
                </button>
            </div>
            <article class="onb-info kaca" id="info">
            <div class="onb-info-kepala">
                <small class="kick">Tentang kami</small>
                <button type="button" class="onb-info-tutup" data-info-tutup aria-label="Simpan kembali ke mesin">Simpan info</button>
            </div>
            <h2>Berdaya bersama, <em>minim sampah</em></h2>
            <p><strong>Bank Sampah Sahabat Ibu</strong> adalah komunitas pengelolaan sampah di Tegal Besar, Kabupaten Jember. Kami berdiri sejak Oktober 2016. Nasabah melihat harga sampah, memantau saldo dan riwayat setoran, dan mengajukan penarikan lewat website ini. Pengurus mencatat setoran dan melayani nasabah.</p>
            <ul class="tentang-fokus" aria-label="Fokus kegiatan">
                <li>Sejak Oktober 2016</li>
                <li>Setoran sampah terpilah</li>
                <li>Harga, saldo, dan riwayat</li>
                <li>Ajukan penarikan</li>
            </ul>
            <div class="tentang-carousel onb-foto" data-tentang-carousel role="region" aria-roledescription="carousel" aria-label="Foto Bank Sampah Sahabat Ibu">
                <div class="tentang-foto">
<figure class="tentang-slide is-active" data-tentang-slide role="group" aria-roledescription="slide" aria-label="Foto 1 dari 5" aria-hidden="false">
                <img src="{{ asset('assets/img/tentang-kami/papan-sambutan.webp') }}" alt="Papan sambutan Bank Sampah Sahabat Ibu di depan lokasi" loading="lazy" decoding="async">
                <figcaption><b>Papan Sambutan</b><span>Papan nama menyambut warga di Bank Sampah Sahabat Ibu.</span></figcaption>
            </figure>
            <figure class="tentang-slide" data-tentang-slide role="group" aria-roledescription="slide" aria-label="Foto 2 dari 5" aria-hidden="true">
                <img data-src="{{ asset('assets/img/tentang-kami/tampak-depan.jpeg') }}" alt="Tampak depan Bank Sampah Sahabat Ibu dengan papan informasi layanan" loading="lazy" decoding="async">
                <figcaption><b>Tampak Depan</b><span>Area depan bank sampah dan papan informasi layanan.</span></figcaption>
            </figure>
            <figure class="tentang-slide" data-tentang-slide role="group" aria-roledescription="slide" aria-label="Foto 3 dari 5" aria-hidden="true">
                <img data-src="{{ asset('assets/img/tentang-kami/area-bank-sampah.webp') }}" alt="Area Bank Sampah Sahabat Ibu dengan tempat pengumpulan sampah" loading="lazy" decoding="async">
                <figcaption><b>Area Bank Sampah</b><span>Area penerimaan dan pengelolaan sampah yang dikumpulkan warga.</span></figcaption>
            </figure>
            <figure class="tentang-slide" data-tentang-slide role="group" aria-roledescription="slide" aria-label="Foto 4 dari 5" aria-hidden="true">
                <img data-src="{{ asset('assets/img/tentang-kami/sampah-terkumpul.webp') }}" alt="Sampah terkumpul di area bank sampah bersama poster ajakan menjaga lingkungan" loading="lazy" decoding="async">
                <figcaption><b>Sampah Terkumpul</b><span>Sampah warga terkumpul untuk dipilah dan dikelola lebih lanjut.</span></figcaption>
            </figure>
            <figure class="tentang-slide" data-tentang-slide role="group" aria-roledescription="slide" aria-label="Foto 5 dari 5" aria-hidden="true">
                <img class="potret" data-src="{{ asset('assets/img/tentang-kami/papan-edukasi.webp') }}" alt="Papan edukasi berisi contoh jenis sampah dan pemanfaatannya" loading="lazy" decoding="async">
                <figcaption><b>Papan Edukasi</b><span>Contoh jenis sampah dan bahan yang dapat dimanfaatkan kembali.</span></figcaption>
            </figure>
                            </div>
                <div class="tentang-kontrol">
                    <button type="button" data-tentang-sebelumnya aria-label="Foto sebelumnya"><svg class="i" aria-hidden="true" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></button>
                    <span data-tentang-status aria-live="polite" aria-atomic="true">Foto 1 dari 5</span>
                    <button type="button" data-tentang-berikutnya aria-label="Foto berikutnya"><svg class="i" aria-hidden="true" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg></button>
                </div>
            </div>
            </article>
        </div>
    </section>

    <section class="onb-lokasi kaca" id="lokasi" data-in aria-labelledby="judul-lokasi">
        <div class="onb-lokasi-teks">
            <small class="kick">Info lokasi</small>
            <h2 id="judul-lokasi">Lokasi kami</h2>
            <address>Jl. Perumahan Taman Gading, Tumpengsari, Tegal Besar, Kecamatan Kaliwates, Kabupaten Jember, Jawa Timur 68131</address>
            <a class="btn o" href="https://share.google/ijzkyY7dWiCSQ1ahh" target="_blank" rel="noopener noreferrer"><svg class="i" aria-hidden="true"><use href="#i-pin"/></svg>Buka di Google Maps</a>
        </div>
        <iframe class="lokasi-peta" title="Peta lokasi Bank Sampah Sahabat Ibu di Jember" src="https://www.google.com/maps?output=embed&amp;q=Bank+Sampah+Sahabat+Ibu" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
    </section>

    <section class="onb-ajak kaca" id="mulai" aria-labelledby="judul-ajak">
        <div class="onb-ajak-teks" data-in>
            <small class="kick">Siap bergabung</small>
            <h2 id="judul-ajak">Mulai menabung dari sampah rumah</h2>
            <p>Daftar sebagai nasabah dan tunggu persetujuan pengurus. Setelah itu Ibu setor sampah terpilah, dan saldonya tercatat di sini.</p>
        </div>
        <div class="onb-pintu kaca" data-3d="pintu" data-in role="button" tabindex="0" aria-label="Pintu 3D yang terbuka saat Ibu mendekati tombol Masuk. Seret untuk memutar, klik atau tekan Enter untuk membuka pintu."></div>
        <div class="onb-aksi" data-in>
            @if ($tujuan)
                <a class="btn" href="{{ $tujuan }}" data-pintu><svg class="i"><use href="#i-user"/></svg>{{ $labelTujuan }}</a>
            @else
                <a class="btn" href="{{ route('login') }}" data-pintu><svg class="i"><use href="#i-key"/></svg>Masuk</a>
                <a class="btn o" href="{{ route('register') }}" data-pintu><svg class="i"><use href="#i-doc"/></svg>Daftar jadi nasabah</a>
            @endif
        </div>
    </section>
</main>

<footer id="site-footer" class="onb-kaki">
    <div class="site-footer-main">
        <a class="site-footer-brand" href="{{ url('/') }}">
            <img src="{{ asset('assets/logo-mark.svg') }}" alt="" width="42" height="42">
            <span><strong>Bank Sampah Sahabat Ibu</strong><small>Perum. Taman Gading · Jember</small></span>
        </a>
        <nav class="site-footer-nav" aria-label="Navigasi footer">
            <a href="#judul">Beranda</a>
            <a href="#info">Info Sahabat Ibu</a>
            <a href="#lokasi">Lokasi</a>
            <a href="#mulai">Masuk dan daftar</a>
            <a href="{{ route('privacy.policy') }}">Kebijakan privasi</a>
        </nav>
    </div>
    <div class="site-footer-bottom">
        <span>© {{ date('Y') }} Bank Sampah Sahabat Ibu</span>
        <span>Komunitas pengelolaan sampah berbasis masyarakat di Jember</span>
    </div>
</footer>
<script defer src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js" integrity="sha384-CI3ELBVUz9XQO+97x6nwMDPosPR5XvsxW2ua7N1Xeygeh1IxtgqtCkGfQY9WWdHu" crossorigin="anonymous"></script>
<script>window.KIOS_BASE="{{ asset('components/models') }}/";</script>
<script defer src="{{ asset('assets/vendor/GLTFLoader.js') }}"></script>
<script defer src="{{ asset('assets/js/hiasan3d.js') }}?v=12"></script>
<script defer src="{{ asset('assets/js/tentang-carousel.js') }}?v=1"></script>
<script defer src="{{ asset('assets/js/kilau-kartu.js') }}?v=3"></script>
<script defer src="{{ asset('assets/js/onboarding.js') }}?v=11"></script>
<script defer src="{{ asset('assets/js/tema.js') }}?v=1"></script>
</body></html>

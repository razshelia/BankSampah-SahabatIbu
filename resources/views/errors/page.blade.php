<section class="box g error-page" aria-labelledby="error-title">
    <span class="error-page-code">{{ $code }}</span>
    <small class="kick">Bank Sampah Sahabat Ibu</small>
    <h1 id="error-title">{{ $title }}</h1>
    <p class="lead">{{ $message }}</p>
    <div class="error-page-actions">
        <a class="btn" href="{{ url('/') }}">Kembali ke beranda</a>
        <a class="btn o" href="{{ route('login') }}">Masuk ke akun</a>
    </div>
</section>

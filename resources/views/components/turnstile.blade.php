@if (\App\Rules\Turnstile::aktif())
    <div class="turnstile-kotak">
        <div data-turnstile data-sitekey="{{ config('services.turnstile.site_key') }}"></div>
        @error('cf-turnstile-response')<span class="err blade-d-block">{{ $message }}</span>@enderror
    </div>
    <script src="{{ asset('assets/js/turnstile.js') }}?v=1"></script>
@endif

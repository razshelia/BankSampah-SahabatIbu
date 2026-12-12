<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response
            ->assertSee('class="box g login-box"', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('assets/tema.css?v=6', false)
            ->assertSee('assets/js/tema.js?v=1', false)
            ->assertDontSee('data-3d="gerbang"', false)
            ->assertDontSee('three.min.js');
    }

    public function test_registration_page_uses_a_side_by_side_form_without_3d_assets(): void
    {
        $response = $this->get('/register');

        $response
            ->assertOk()
            ->assertSee('auth-register', false)
            ->assertSee('class="box g register-box"', false)
            ->assertSee('register-form', false)
            ->assertSee('assets/tampilan.css?v=7', false)
            ->assertSee('target="_blank" rel="noopener"', false)
            ->assertSee('assets/js/form-draft.js?v=1', false)
            ->assertDontSee('data-3d="gerbang"', false)
            ->assertDontSee('three.min.js')
            ->assertDontSee('assets/js/hiasan3d.js', false);
    }

    public function test_privacy_policy_omits_3d_assets_and_law_reference(): void
    {
        $this->get(route('privacy.policy'))
            ->assertOk()
            ->assertSee('Versi 1.0')
            ->assertDontSee('data-3d="gerbang"', false)
            ->assertDontSee('three.min.js')
            ->assertDontSee('assets/js/hiasan3d.js', false)
            ->assertDontSee('UU No. 27 Tahun 2022');
    }

    public function test_welcome_page_shows_the_bank_location_and_maps_link(): void
    {
        $response = $this->get('/');
        $this->assertExternalScriptsHaveIntegrity($response->getContent());
        $response
            ->assertOk()
            ->assertSee('id="lokasi"', false)
            ->assertSee('Lokasi kami')
            ->assertSee('Jl. Perumahan Taman Gading, Tumpengsari')
            ->assertSee('https://share.google/ijzkyY7dWiCSQ1ahh', false)
            ->assertSee('Peta lokasi Bank Sampah Sahabat Ibu di Jember')
            ->assertSee('maps?output=embed', false);
        $response
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString(
            "frame-src 'self' https://www.google.com",
            (string) $response->headers->get('Content-Security-Policy')
        );
    }

    public function test_https_requests_receive_hsts(): void
    {
        config([
            'app.env' => 'production',
            'app.url' => 'https://sahabatibu.web.id',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_welcome_page_shows_the_about_us_description(): void
    {
        $response = $this->get('/');
        $response
            ->assertOk()
            ->assertSee('id="info"', false)
            ->assertSee('Info Sahabat Ibu')
            ->assertSee('komunitas pengelolaan sampah')
            ->assertSee('berdiri sejak Oktober 2016')
            ->assertSee('memantau saldo dan riwayat setoran')
            ->assertSee('Pengurus mencatat setoran')
            ->assertSee('data-3d="hero"', false)
            ->assertSee('class="onb-sr-only">Bank Sampah Sahabat Ibu</h1>', false)
            ->assertSee('role="button" tabindex="0"', false)
            ->assertSee('class="onb-hero-marquee"', false)
            ->assertSee('BANK SAMPAH', false)
            ->assertSee('TENTANG KAMI', false)
            ->assertSee('onb-info-panggung', false)
            ->assertSee('id="tanda"', false)
            ->assertDontSee('class="onb-hero kaca"', false)
            ->assertDontSee('class="onb-sambung kaca"', false)
            ->assertDontSee('onb-jalur', false)
            ->assertDontSee('onb-kata', false)
            ->assertDontSee('onb-asap', false)
            ->assertSee('assets/onboarding.css?v=12', false)
            ->assertSee('assets/js/hiasan3d.js?v=12', false)
            ->assertSee('assets/js/onboarding.js?v=11', false)
            ->assertDontSee('garasi')
            ->assertDontSee('tabungan emas')
            ->assertDontSee('pelatihan daur ulang')
            ->assertSee('data-tentang-berikutnya', false)
            ->assertSee('assets/js/tentang-carousel.js?v=1', false);
        $this->assertSame(5, substr_count($response->getContent(), 'data-tentang-slide'));

        foreach ([
            'papan-sambutan.webp',
            'tampak-depan.jpeg',
            'area-bank-sampah.webp',
            'sampah-terkumpul.webp',
            'papan-edukasi.webp',
        ] as $foto) {
            $this->assertFileExists(public_path('assets/img/tentang-kami/'.$foto));
        }
    }

    public function test_garasi_route_is_gone(): void
    {
        $this->get('/garasi')->assertNotFound();
    }

    private function assertExternalScriptsHaveIntegrity(string $html): void
    {
        preg_match_all('/<script\b[^>]*>/i', $html, $matches);
        $externalScripts = array_filter(
            $matches[0],
            fn (string $tag): bool => preg_match('/\bsrc=["\']https:\/\/(?:cdnjs\.cloudflare\.com|cdn\.jsdelivr\.net)\//i', $tag) === 1
        );

        $this->assertNotEmpty($externalScripts);
        foreach ($externalScripts as $tag) {
            $this->assertMatchesRegularExpression('/\bintegrity=["\']sha384-[^"\']+["\']/i', $tag);
            $this->assertMatchesRegularExpression('/\bcrossorigin=["\']anonymous["\']/i', $tag);
        }
    }
}

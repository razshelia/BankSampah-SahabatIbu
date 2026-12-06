<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $this->assertExternalScriptsHaveIntegrity($response->getContent());
    }

    public function test_welcome_page_shows_the_bank_location_and_maps_link(): void
    {
        $response = $this->get('/');
        $this->assertExternalScriptsHaveIntegrity($response->getContent());
        $response
            ->assertOk()
            ->assertSee('id="lokasi"', false)
            ->assertSee('Lokasi Kami')
            ->assertSee('Jl. Perumahan Taman Gading, Tumpengsari')
            ->assertSee('https://share.google/ijzkyY7dWiCSQ1ahh', false)
            ->assertSee('Peta lokasi Bank Sampah Sahabat Ibu di Jember')
            ->assertSee('maps?output=embed', false);
        $this->assertStringContainsString(
            "frame-src 'self' https://www.google.com",
            (string) $response->headers->get('Content-Security-Policy')
        );
    }

    public function test_welcome_page_shows_the_about_us_description(): void
    {
        $response = $this->get('/');
        $response
            ->assertOk()
            ->assertSee('id="tentang"', false)
            ->assertSee('Tentang kami')
            ->assertSee('komunitas pengelolaan sampah berbasis masyarakat')
            ->assertSee('berdiri sejak Oktober 2016')
            ->assertSee('memantau saldo dan riwayat setoran')
            ->assertSee('Pengurus dapat mencatat setoran')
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

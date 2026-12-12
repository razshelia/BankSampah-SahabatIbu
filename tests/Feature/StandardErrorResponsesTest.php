<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StandardErrorResponsesTest extends TestCase
{
    public function test_not_found_error_uses_the_framework_response(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertDontSee('Halaman tidak ditemukan')
            ->assertDontSee('three.min.js')
            ->assertDontSee('Stack trace')
            ->assertDontSee('vendor/laravel')
            ->assertDontSee('C:\\laragon');
    }

    public function test_forbidden_error_uses_the_framework_response(): void
    {
        Route::get('/test-error-terlarang', fn () => abort(403));

        $this->get('/test-error-terlarang')
            ->assertForbidden()
            ->assertDontSee('Akun Ibu belum memiliki izin')
            ->assertDontSee('Stack trace')
            ->assertDontSee('vendor/laravel')
            ->assertDontSee('C:\\laragon');
    }

    public function test_server_error_uses_the_framework_response_without_exposing_details(): void
    {
        config(['app.debug' => false]);
        Route::get('/test-gangguan-server', fn () => abort(500, 'detail internal'));

        $this->get('/test-gangguan-server')
            ->assertStatus(500)
            ->assertDontSee('Ada gangguan sementara')
            ->assertDontSee('detail internal')
            ->assertDontSee('three.min.js');
    }

    public function test_get_on_a_post_only_mutation_route_returns_safe_method_not_allowed(): void
    {
        config(['app.env' => 'production', 'app.debug' => false]);
        $mutationRan = false;
        Route::post('/test-mutasi-km07', function () use (&$mutationRan) {
            $mutationRan = true;

            return response('changed');
        });

        $this->get('/test-mutasi-km07')
            ->assertStatus(405)
            ->assertDontSee('changed')
            ->assertDontSee('vendor/laravel')
            ->assertDontSee('app/Http');

        $this->assertFalse($mutationRan);
    }
}

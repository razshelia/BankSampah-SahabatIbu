<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CustomErrorPagesTest extends TestCase
{
    public function test_not_found_error_uses_the_custom_page(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('404')
            ->assertDontSee('three.min.js');
    }

    public function test_forbidden_error_uses_the_custom_page(): void
    {
        Route::get('/test-error-terlarang', fn () => abort(403));

        $this->get('/test-error-terlarang')
            ->assertForbidden()
            ->assertSee('Akun Ibu belum memiliki izin');
    }

    public function test_server_error_uses_the_custom_page_without_exposing_details(): void
    {
        config(['app.debug' => false]);
        Route::get('/test-gangguan-server', fn () => abort(500, 'detail internal'));

        $this->get('/test-gangguan-server')
            ->assertStatus(500)
            ->assertSee('Ada gangguan sementara')
            ->assertDontSee('detail internal')
            ->assertDontSee('three.min.js');
    }
}

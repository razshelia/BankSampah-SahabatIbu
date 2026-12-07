<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AdminContactVisibilityTest extends TestCase
{
    public function test_contact_button_is_hidden_for_admin_and_visible_for_nasabah(): void
    {
        $admin = new User;
        $admin->role = 'admin';

        $this->actingAs($admin)
            ->view('partials.wa-admin')
            ->assertDontSee('id="wa-admin"', false);

        $nasabah = new User;
        $nasabah->role = 'nasabah';

        config(['app.kontak.whatsapp' => '082337972133']);

        $this->actingAs($nasabah)
            ->view('partials.wa-admin')
            ->assertSee('id="wa-admin"', false)
            ->assertSee('href="https://wa.me/6282337972133?', false);
    }
}

<?php

namespace Tests\Feature;

use Tests\TestCase;

class GarasiRouteTest extends TestCase
{
    public function test_garasi_route_renders_the_component_view(): void
    {
        $this->get(route('garasi'))
            ->assertOk()
            ->assertSee('<title>Kios Arcade Bank Sampah 3D</title>', false);
    }
}

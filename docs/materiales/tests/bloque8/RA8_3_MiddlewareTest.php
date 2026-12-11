<?php

namespace Tests\Feature;

use App\Models\Cliente;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

/** 8.3: tras instalar Breeze con React, la API conserva el middleware de 7.5 y la sesión de 7.9. */
class RA8_3_MiddlewareTest extends FeatureTestCase
{
    public function test_los_dos_grupos_conservan_sus_middleware()
    {
        $grupos = app(\Illuminate\Foundation\Http\Kernel::class)->getMiddlewareGroups();

        $this->assertContains(\App\Http\Middleware\HandleInertiaRequests::class, $grupos['web'] ?? []);
        $this->assertContains(\App\Http\Middleware\ReactAdminResponse::class, $grupos['api'] ?? []);
        $this->assertContains(EnsureFrontendRequestsAreStateful::class, $grupos['api'] ?? []);
    }

    public function test_la_api_sigue_respondiendo_a_react_admin()
    {
        $this->actuarComo('jefe');
        Cliente::factory()->count(3)->create();

        $r = $this->getJson('/api/v1/clientes', ['X-Cliente' => 'react-admin'])->assertOk()->assertHeader('X-Total-Count', '3');

        $this->assertTrue(array_is_list($r->json()));
    }
}

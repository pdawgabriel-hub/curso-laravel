<?php

namespace Tests\Feature;

use App\Models\User;
use Laravel\Sanctum\Sanctum;

/** 7.2: el esqueleto de la API, CORS y las variables del frontend. */
class RA7_2_EsqueletoTest extends FeatureTestCase
{
    public function test_el_esqueleto_de_la_api()
    {
        $this->getJson('/api/v1/user')->assertUnauthorized();

        $user = User::factory()->create(['rol' => 'jefe']);
        Sanctum::actingAs($user);
        $this->getJson('/api/v1/user')->assertOk()->assertJsonPath('email', $user->email);
        $this->assertTrue(method_exists($user, 'createToken'), 'User necesita el trait HasApiTokens');
    }

    public function test_cors_solo_admite_el_frontend()
    {
        $this->assertFileExists(config_path('cors.php'), 'Publica la configuración con php artisan config:publish cors');
        $this->assertNotContains('*', config('cors.allowed_origins'), 'CORS no debe admitir cualquier origen');
        $this->assertTrue(config('cors.supports_credentials'), 'supports_credentials debe ser true');

        $origen = config('cors.allowed_origins')[0];
        $preflight = fn (string $origen) => $this->call('OPTIONS', '/api/v1/user', [], [], [], [
            'HTTP_ORIGIN' => $origen,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);

        $this->assertSame($origen, $preflight($origen)->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('http://malicioso.test', $preflight('http://malicioso.test')->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_las_variables_del_frontend_estan_en_env_example()
    {
        $ejemplo = file_get_contents(base_path('.env.example'));

        $this->assertStringContainsString('FRONTEND_URL=', $ejemplo);
        $this->assertStringContainsString('SANCTUM_STATEFUL_DOMAINS=', $ejemplo);
    }
}

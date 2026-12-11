<?php

namespace Tests\Feature;

use App\Models\User;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

/** 7.9: la API acepta la sesión de la web cuando la petición viene del propio dominio. */
class RA7_9_SesionesTest extends FeatureTestCase
{
    /** Cabeceras de una petición hecha desde una página de la aplicación. */
    private array $spa = ['Referer' => 'http://gestion-obras.test/clientes'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['gestion-obras.test']]);
    }

    public function test_la_api_tiene_activada_la_sesion()
    {
        $grupos = app(\Illuminate\Foundation\Http\Kernel::class)->getMiddlewareGroups();

        $this->assertContains(EnsureFrontendRequestsAreStateful::class, $grupos['api'] ?? [], 'Falta $middleware->statefulApi() en bootstrap/app.php');
    }

    public function test_solo_las_peticiones_del_dominio_llevan_sesion()
    {
        $this->actingAs(User::factory()->create(['rol' => 'jefe']));

        $this->getJson('/api/v1/user', $this->spa)->assertOk()->assertCookie('XSRF-TOKEN');
        $this->getJson('/api/v1/user')->assertOk()->assertCookieMissing('XSRF-TOKEN');
    }

    public function test_la_cookie_csrf()
    {
        $this->get('/sanctum/csrf-cookie', $this->spa)->assertNoContent()->assertCookie('XSRF-TOKEN');
    }

    public function test_login_en_json()
    {
        $user = User::factory()->create(['password' => 'secreto123', 'rol' => 'jefe']);

        $this->postJson('/login', ['email' => $user->email, 'password' => 'otra'], $this->spa)->assertUnprocessable();
        $this->assertGuest('web');

        $this->postJson('/login', ['email' => $user->email, 'password' => 'secreto123'], $this->spa)->assertNoContent();
        $this->assertAuthenticatedAs($user, 'web');
        $this->getJson('/api/v1/user', $this->spa)->assertOk()->assertJsonPath('email', $user->email);
    }

    public function test_logout_en_json()
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/logout', [], $this->spa)->assertNoContent();
        $this->assertGuest('web');
    }

    public function test_el_formulario_web_sigue_redirigiendo()
    {
        $user = User::factory()->create(['password' => 'secreto123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'secreto123'])->assertRedirect();
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest('web');
    }
}

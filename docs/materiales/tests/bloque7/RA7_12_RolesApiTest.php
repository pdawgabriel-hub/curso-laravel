<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Routing\Controllers\HasMiddleware;
use Tests\Feature\FeatureTestCase;

/** 7.12: los roles en el modelo User, la factory y el perfil de la API. */
class RA7_12_RolesApiTest extends FeatureTestCase
{
    public function test_los_metodos_de_los_roles_y_los_estados_de_la_factory()
    {
        $jefe = User::factory()->jefe()->create();
        $administrativa = User::factory()->administrativa()->create();
        $sinRol = User::factory()->create();

        $this->assertTrue($jefe->esJefe());
        $this->assertTrue($administrativa->esAdministrativa());
        $this->assertFalse($administrativa->esJefe());
        $this->assertTrue($jefe->tieneRol());
        $this->assertFalse($sinRol->tieneRol());
        $this->assertTrue($jefe->esPropietario((object) ['user_id' => $jefe->id]));
        $this->assertFalse($jefe->esPropietario((object) ['user_id' => $sinRol->id]));
    }

    public function test_perfil_del_administrador()
    {
        $this->actuarComoAdministrador();

        $this->getJson('/api/v1/user')->assertOk()->assertJsonPath('roles', ['administrador']);
    }

    public function test_perfil_de_jefe_y_de_administrativa()
    {
        $this->actuarComo('jefe');
        $this->getJson('/api/v1/user')->assertOk()->assertJsonPath('roles', ['jefe']);

        $this->actuarComo('administrativa');
        $this->getJson('/api/v1/user')->assertOk()->assertJsonPath('roles', ['administrativa']);
    }

    public function test_usuario_sin_rol_no_tiene_roles_ni_acceso()
    {
        $this->actuarComo(null);

        $this->getJson('/api/v1/user')->assertOk()->assertJsonPath('roles', []);
        $this->getJson('/api/v1/clientes')->assertForbidden();
    }

    public function test_el_middleware_de_los_tokens_esta_en_el_controlador()
    {
        $this->assertTrue(is_subclass_of('App\\Http\\Controllers\\API\\TokenController', HasMiddleware::class), 'TokenController debe implementar HasMiddleware');

        $this->deleteJson('/api/v1/tokens')->assertUnauthorized();
    }
}

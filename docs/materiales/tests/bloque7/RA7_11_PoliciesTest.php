<?php

namespace Tests\Feature;

use App\Models\Cliente;
use Illuminate\Support\Facades\Gate;

/** 7.11: Policies, con el ejemplo de clientes, y Gate::before para el administrador. */
class RA7_11_PoliciesTest extends FeatureTestCase
{
    private array $cliente = ['nombre' => 'Ana', 'direccion' => 'C/ Sol 1', 'telefono' => '600000000'];

    public function test_la_policy_de_clientes_hereda_de_la_base()
    {
        $this->assertInstanceOf('App\\Policies\\ClientePolicy', Gate::getPolicyFor(Cliente::class));
        $this->assertTrue(is_subclass_of('App\\Policies\\ClientePolicy', 'App\\Policies\\PolicyBase'), 'ClientePolicy debe heredar de PolicyBase');
    }

    public function test_un_usuario_sin_rol_no_accede()
    {
        $c = Cliente::factory()->create();
        $this->actuarComo(null);

        $this->getJson('/api/v1/clientes')->assertForbidden();
        $this->getJson("/api/v1/clientes/{$c->id}")->assertForbidden();
        $this->postJson('/api/v1/clientes', $this->cliente)->assertForbidden();
        $this->putJson("/api/v1/clientes/{$c->id}", ['telefono' => '611111111'])->assertForbidden();
        $this->assertDatabaseCount('clientes', 1);
    }

    public function test_la_administrativa_no_borra_y_el_jefe_si()
    {
        $c = Cliente::factory()->create();

        $this->actuarComo('administrativa');
        $this->getJson('/api/v1/clientes')->assertOk();
        $this->postJson('/api/v1/clientes', $this->cliente)->assertCreated();
        $this->putJson("/api/v1/clientes/{$c->id}", ['telefono' => '611111111'])->assertOk();
        $this->deleteJson("/api/v1/clientes/{$c->id}")->assertForbidden();
        $this->assertModelExists($c);

        $this->actuarComo('jefe');
        $this->deleteJson("/api/v1/clientes/{$c->id}")->assertNoContent();
    }

    public function test_el_administrador_pasa_por_gate_before()
    {
        $c = Cliente::factory()->create();
        $this->actuarComoAdministrador();

        $this->deleteJson("/api/v1/clientes/{$c->id}")->assertNoContent();
    }

    public function test_primero_se_valida_y_despues_se_autoriza()
    {
        $this->actuarComo(null);

        $this->postJson('/api/v1/clientes', [])->assertUnprocessable();
    }
}

<?php

namespace Tests\Feature;

use App\Http\Resources\ClienteResource;
use App\Models\Cliente;
use App\Models\Presupuesto;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\Feature\FeatureTestCase;

/** 7.4: el ejemplo completo de un controlador de recursos API, con su Resource y su Form Request. */
class RA7_4_ClientesApiTest extends FeatureTestCase
{
    private const CAMPOS = ['id', 'codigo', 'nombre', 'apellidos', 'nombre_completo', 'nif', 'direccion', 'cod_postal', 'telefono', 'created_at', 'updated_at'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->actuarComo('jefe');
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'nombre' => 'Juan',
            'apellidos' => 'Pérez López',
            'nif' => '12345678Z',
            'direccion' => 'Calle Mayor 1',
            'cod_postal' => '28001',
            'telefono' => '600111222',
        ], $cambios);
    }

    public function test_puede_listar_clientes()
    {
        Cliente::factory()->count(3)->create();

        $this->assertListado($this->getJson('/api/v1/clientes'), self::CAMPOS, 3);
    }

    public function test_puede_crear_un_cliente()
    {
        $response = $this->postJson('/api/v1/clientes', $this->datos());

        $response->assertCreated()
            ->assertJsonStructure(['data' => self::CAMPOS])
            ->assertJsonPath('data.codigo', 'CLI0001')
            ->assertJsonPath('data.nombre_completo', 'Juan Pérez López');
        $this->assertDatabaseHas('clientes', ['nif' => '12345678Z', 'codigo' => 'CLI0001']);
    }

    public function test_el_codigo_no_se_puede_fijar_desde_la_peticion()
    {
        $this->postJson('/api/v1/clientes', $this->datos(['codigo' => 'HACK999']))
            ->assertCreated()
            ->assertJsonPath('data.codigo', 'CLI0001');
    }

    public function test_valida_los_campos_obligatorios()
    {
        $this->postJson('/api/v1/clientes', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre', 'direccion', 'telefono']);
    }

    public function test_el_nif_es_unico()
    {
        Cliente::factory()->create(['nif' => '12345678Z']);

        $this->postJson('/api/v1/clientes', $this->datos())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nif');
    }

    public function test_puede_ver_un_cliente()
    {
        $cliente = Cliente::factory()->create();

        $this->getJson("/api/v1/clientes/{$cliente->id}")
            ->assertOk()
            ->assertJsonStructure(['data' => self::CAMPOS])
            ->assertJsonPath('data.id', $cliente->id);
    }

    public function test_cliente_inexistente_devuelve_404()
    {
        $this->getJson('/api/v1/clientes/999')->assertNotFound();
    }

    public function test_puede_actualizar_un_cliente()
    {
        $cliente = Cliente::factory()->create(['nif' => '11111111H']);

        $this->putJson("/api/v1/clientes/{$cliente->id}", $this->datos(['nif' => '11111111H', 'telefono' => '699000000']))
            ->assertOk()
            ->assertJsonPath('data.telefono', '699000000');
        $this->assertDatabaseHas('clientes', ['id' => $cliente->id, 'telefono' => '699000000']);
    }

    public function test_puede_borrar_un_cliente_sin_presupuestos()
    {
        $cliente = Cliente::factory()->create();

        $this->deleteJson("/api/v1/clientes/{$cliente->id}")->assertNoContent();
        $this->assertDatabaseMissing('clientes', ['id' => $cliente->id]);
    }

    public function test_no_se_borra_un_cliente_con_presupuestos()
    {
        $cliente = Cliente::factory()->create();
        Presupuesto::factory()->create(['cliente_id' => $cliente->id]);

        $this->deleteJson("/api/v1/clientes/{$cliente->id}")->assertStatus(409);
        $this->assertDatabaseHas('clientes', ['id' => $cliente->id]);
    }

    public function test_el_resource_devuelve_los_campos_del_contrato()
    {
        $datos = (new ClienteResource(Cliente::factory()->create()->fresh()))->response()->getData(true)['data'];

        foreach (self::CAMPOS as $campo) {
            $this->assertArrayHasKey($campo, $datos, "ClienteResource no devuelve «{$campo}»");
        }
    }

    public function test_un_listado_lleva_data_links_y_meta()
    {
        Cliente::factory()->count(3)->create();

        $json = ClienteResource::collection(Cliente::paginate(2))->response()->getData(true);

        $this->assertCount(2, $json['data']);
        $this->assertArrayHasKey('links', $json);
        $this->assertSame(3, $json['meta']['total']);
    }

    public function test_ordena_y_pagina_con_los_parametros_de_la_peticion()
    {
        foreach (['Beatriz', 'Andrés', 'Carmen'] as $nombre) {
            Cliente::factory()->create(['nombre' => $nombre]);
        }

        $this->assertSame('Carmen', $this->getJson('/api/v1/clientes?sort=nombre&order=desc')->json('data.0.nombre'));
        $this->assertPaginado($this->getJson('/api/v1/clientes?per_page=2'), 2, 3);
    }

    public function test_en_la_api_se_modifica_solo_lo_que_se_envia()
    {
        $cliente = Cliente::factory()->create();

        $this->postJson('/api/v1/clientes', ['telefono' => '600000000'])->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'direccion']);
        $this->putJson("/api/v1/clientes/{$cliente->id}", ['telefono' => '611111111'])->assertOk()->assertJsonPath('data.telefono', '611111111');
        $this->assertSame($cliente->nombre, $cliente->fresh()->nombre);
    }

    public function test_en_la_web_el_mismo_request_exige_todos_los_campos()
    {
        if (! Route::has('clientes.update')) {
            $this->markTestSkipped('Sin pantallas web (rama react-admin, 8.1)');
        }
        $cliente = Cliente::factory()->create(['telefono' => '611111111']);

        $this->actingAs(User::factory()->create(['rol' => 'jefe']));
        $this->put(route('clientes.update', $cliente->id), ['telefono' => '622222222'])->assertSessionHasErrors(['nombre', 'direccion']);
        $this->assertSame('611111111', $cliente->fresh()->telefono);
    }
}

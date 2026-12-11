<?php

namespace Tests\Feature;

use App\Models\Cliente;

/** 7.6: el helper de búsqueda, orden y paginación, con el ejemplo de clientes. */
class RA7_6_BusquedaTest extends FeatureTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actuarComo('jefe');
    }

    public function test_el_helper_y_los_campos_buscables()
    {
        $this->assertTrue(method_exists('App\\Helpers\\FilterHelper', 'applyFilter'), 'Falta App\\Helpers\\FilterHelper::applyFilter()');
        $this->assertSame(['codigo', 'nombre', 'apellidos', 'nif', 'telefono'], Cliente::BUSCABLES);
    }

    public function test_busqueda_multipalabra_en_columnas_distintas()
    {
        Cliente::factory()->create(['nombre' => 'Juan', 'apellidos' => 'Pérez López']);
        Cliente::factory()->create(['nombre' => 'Juan', 'apellidos' => 'García']);
        Cliente::factory()->create(['nombre' => 'Ana', 'apellidos' => 'Pérez']);

        $r = $this->getJson('/api/v1/clientes?search=' . urlencode('Juan Pérez'));

        $this->assertCount(1, $r->json('data'));
        $this->assertSame('Pérez López', $r->json('data.0.apellidos'));
    }

    public function test_ordena_por_un_campo_permitido_y_no_por_cualquiera()
    {
        Cliente::factory()->create(['nombre' => 'Beatriz']);
        Cliente::factory()->create(['nombre' => 'Andrés']);

        $this->assertSame('Andrés', $this->getJson('/api/v1/clientes?sort=nombre&order=asc')->json('data.0.nombre'));
        $this->assertSame('Beatriz', $this->getJson('/api/v1/clientes?sort=nombre&order=desc')->json('data.0.nombre'));
        $this->getJson('/api/v1/clientes?sort=password')->assertOk();
        $this->getJson('/api/v1/clientes?sort=no_existe')->assertOk();
    }

    public function test_pagina_con_per_page_y_conserva_los_parametros()
    {
        Cliente::factory()->count(25)->create();

        $r = $this->getJson('/api/v1/clientes?per_page=10&sort=nombre');

        $this->assertPaginado($r, 10, 25);
        $this->assertStringContainsString('sort=nombre', $r->json('links.next'));
    }

    public function test_react_admin_busca_con_q()
    {
        foreach (['Diego', 'Elena', 'Diana'] as $nombre) {
            Cliente::factory()->create(['nombre' => $nombre]);
        }

        $r = $this->getJson('/api/v1/clientes?q=Dieg', ['X-Cliente' => 'react-admin'])->assertOk();

        $this->assertSame(['Diego'], array_column($r->json(), 'nombre'));
    }

    public function test_x_total_count_cuenta_solo_los_filtrados()
    {
        Cliente::factory()->count(2)->create(['nombre' => 'Juan']);
        Cliente::factory()->count(3)->create(['nombre' => 'Ana']);

        $this->getJson('/api/v1/clientes?q=Juan&_start=0&_end=1', ['X-Cliente' => 'react-admin'])
            ->assertOk()
            ->assertHeader('X-Total-Count', '2');
    }
}

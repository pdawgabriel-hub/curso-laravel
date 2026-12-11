<?php

namespace Tests\Feature;

use App\Models\Cliente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * 7.3: PHP-CRUD-API en /api/records.
 * PHP-CRUD-API abre su propia conexión, así que no vería una base de datos SQLite en memoria:
 * este test trabaja sobre un fichero temporal.
 */
class RA7_3_CrudApiTest extends TestCase
{
    private string $fichero;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fichero = tempnam(sys_get_temp_dir(), 'crudapi');
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => $this->fichero]);
        DB::purge('sqlite');
        $this->artisan('migrate');

        // Desde 7.8 hace falta autenticarse, y desde 7.10, ser el administrador.
        $this->actuarComoAdministrador();
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        @unlink($this->fichero);

        parent::tearDown();
    }

    public function test_el_paquete_esta_instalado()
    {
        $this->assertTrue(class_exists('Tqdev\\PhpCrudApi\\Api'), 'Instala mevdschee/php-crud-api');
    }

    public function test_lista_una_tabla_con_el_total_en_la_cabecera()
    {
        Cliente::factory()->count(3)->create();

        $r = $this->getJson('/api/records/clientes')->assertOk()->assertHeader('X-Total-Count', '3');

        $this->assertTrue(array_is_list($r->json()), 'La respuesta debe ser directamente el array de registros');
        $this->assertCount(3, $r->json());
        $this->assertArrayHasKey('codigo', $r->json('0'));
    }

    public function test_inserta_sin_pasar_por_los_modelos()
    {
        $this->postJson('/api/records/clientes', [
            'codigo' => 'HACK999',
            'nombre' => 'Ana',
            'direccion' => 'C/ Sol 1',
            'telefono' => '600000000',
        ])->assertOk();

        // La API propia asignaría CLI0001: PHP-CRUD-API escribe lo que le llega.
        $this->assertDatabaseHas('clientes', ['codigo' => 'HACK999', 'nombre' => 'Ana']);
    }

    public function test_solo_publica_las_tablas_de_negocio()
    {
        $tablas = config('gestionobras.tablas_crud_api');

        $this->assertIsArray($tablas, 'Falta la clave tablas_crud_api en config/gestionobras.php');
        $this->assertContains('obras', $tablas);
        $this->assertNotContains('users', $tablas);
        $this->getJson('/api/records/users')->assertNotFound();
        $this->getJson('/api/records/personal_access_tokens')->assertNotFound();
    }

    public function test_no_captura_el_resto_de_la_api()
    {
        $comodines = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($ruta) => $ruta->uri())
            ->filter(fn ($uri) => str_contains($uri, '{any}'))
            ->values()
            ->all();

        $this->assertSame(['api/records/{any}'], $comodines, 'La ruta de PHP-CRUD-API debe ser records/{any}');
    }
}

<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

/** 7.15: la especificación OpenAPI documenta todas las rutas de la API, PHP-CRUD-API, la cabecera de React-Admin y la sesión. */
class RA7_15_OpenApiTest extends TestCase
{
    private function especificacion(): array
    {
        $fichero = storage_path('api-docs/gestion_obras_api.yaml');
        $this->assertFileExists($fichero);

        return Yaml::parseFile($fichero);
    }

    /** "/obras/{obra}/ingresos/{ingreso}" y "/obras/{o}/ingresos/{i}" son la misma ruta. */
    private static function normalizar(string $ruta): string
    {
        return preg_replace('/\{[^}]+\}/', '{}', '/' . ltrim($ruta, '/'));
    }

    public function test_documenta_todas_las_rutas_de_la_api()
    {
        $documentadas = [];
        foreach ($this->especificacion()['paths'] ?? [] as $ruta => $operaciones) {
            $documentadas[self::normalizar($ruta)] = array_map('strtoupper', array_keys($operaciones));
        }

        $faltan = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/v1/')) {
                continue;
            }
            $ruta = self::normalizar(substr($route->uri(), strlen('api/v1')));
            foreach (array_diff($route->methods(), ['HEAD', 'PATCH']) as $metodo) {
                if (! in_array($metodo, $documentadas[$ruta] ?? [])) {
                    $faltan[] = "{$metodo} {$ruta}";
                }
            }
        }

        $this->assertSame([], $faltan, "Rutas sin documentar:\n" . implode("\n", $faltan));
    }

    public function test_documenta_php_crud_api_con_su_servidor()
    {
        $paths = $this->especificacion()['paths'] ?? [];

        $this->assertArrayHasKey('/records/{tabla}', $paths);
        $this->assertArrayHasKey('get', $paths['/records/{tabla}']);
        $this->assertArrayHasKey('post', $paths['/records/{tabla}']);
        $this->assertArrayHasKey('/records/{tabla}/{id}', $paths);
        foreach (['get', 'put', 'delete'] as $metodo) {
            $this->assertArrayHasKey($metodo, $paths['/records/{tabla}/{id}']);
        }
        $this->assertStringEndsWith('/api', $paths['/records/{tabla}']['servers'][0]['url'] ?? '', 'PHP-CRUD-API necesita su propio servidor, terminado en /api');
    }

    public function test_documenta_la_cabecera_de_react_admin()
    {
        $parametros = $this->especificacion()['components']['parameters'] ?? [];

        $cabecera = collect($parametros)->first(fn ($p) => ($p['in'] ?? null) === 'header' && ($p['name'] ?? null) === 'X-Cliente');
        $this->assertNotNull($cabecera, 'Falta el parámetro X-Cliente en components.parameters');
    }

    public function test_documenta_la_sesion_ademas_del_token()
    {
        $spec = $this->especificacion();
        $esquemas = $spec['components']['securitySchemes'] ?? [];

        $this->assertArrayHasKey('bearerAuth', $esquemas);
        $sesion = collect($esquemas)->search(fn ($e) => ($e['type'] ?? null) === 'apiKey' && ($e['in'] ?? null) === 'cookie');
        $this->assertNotFalse($sesion, 'Falta un esquema de seguridad para la cookie de sesión');
        $this->assertContains([$sesion => []], $spec['security'] ?? [], 'La sesión debe aceptarse en security');
    }
}

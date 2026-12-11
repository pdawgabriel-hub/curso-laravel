# 7.3. Crear una API CRUD: _PHP-CRUD-API_

**Referencia teórica:** [PHP_CRUD_API](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/065_PHP_CRUD_API.html) · [mevdschee/php-crud-api](https://github.com/mevdschee/php-crud-api)

Todavía no hay ningún _endpoint_: si pruebas en _Swagger UI_ cualquiera de los de la especificación, responde **404**. Hay buenos tutoriales para escribir una API CRUD con _Laravel_, pero se limitan a una tabla, y habría que repetirlos para cada una. Si un _frontend_ necesita cuanto antes los datos de **todas** las tablas, hay una forma más rápida.

## _PHP-CRUD-API_

Es un _script_ PHP que añade una **API REST** a una base de datos _MySQL/MariaDB_, _PostgreSQL_, _SQL Server_ o _SQLite_ leyendo su estructura, sin escribir un controlador por tabla:

| Petición | Qué hace |
|---|---|
| `GET /api/records/clientes` | Lista la tabla `clientes` |
| `GET /api/records/clientes/3` | Un registro |
| `POST /api/records/clientes` | Inserta un registro y devuelve su `id` |
| `PUT /api/records/clientes/3` · `DELETE /api/records/clientes/3` | Modifica o borra |
| `?filter=nombre,cs,Juan` · `?order=nombre,desc` · `?page=1,10` | Filtra (`cs`: contiene), ordena y pagina |

Trabaja **directamente sobre las tablas**: no pasa por los modelos de _Eloquent_, ni por los _Form Request_, ni por las reglas de negocio.

## La ruta

La referencia teórica la añade al final de `routes/api.php` como `Route::any('/{any}', …)`. Aquí se cambian tres cosas:

- **`records/{any}` en lugar de `/{any}`.** Una ruta que acepta cualquier dirección y cualquier método captura también las que la aplicación no tiene. Laravel ya no respondería 404 a una dirección inexistente de la API, ni **405** a un método no permitido, como el `POST /api/v1/gastos` que exige el [contrato](./contrato-api.md). Las direcciones quedan como en la referencia: `/api/records/…`.
- **`config()` en lugar de `env()`.** Con `php artisan config:cache`, `env()` devuelve `null` fuera de `config/` ([6.7](./RA6_7_usuarios.md)). Además, la conexión se adapta sola: _MariaDB_ en el entorno y _SQLite_ en los tests.
- **Solo las tablas de negocio**, con la opción `tables`. Sin ella, `GET /api/records/users` enseñaría el _hash_ de las contraseñas a cualquiera.

```php
// routes/api.php, al principio
use Psr\Http\Message\ServerRequestInterface;
use Tqdev\PhpCrudApi\Api as CrudApi;
use Tqdev\PhpCrudApi\Config\Config;

// routes/api.php, al final, fuera del grupo v1
Route::any('records/{any}', function (ServerRequestInterface $request) {
    $conexion = config('database.connections.' . config('database.default'));
    $sqlite = $conexion['driver'] === 'sqlite';

    $config = new Config(array_filter([
        'driver' => $sqlite ? 'sqlite' : 'mysql',
        'address' => $sqlite ? $conexion['database'] : $conexion['host'],
        'port' => $sqlite ? null : $conexion['port'],
        'database' => $conexion['database'],
        'username' => $conexion['username'] ?? null,
        'password' => $conexion['password'] ?? null,
        'basePath' => '/api',
        'tables' => implode(',', config('gestionobras.tablas_crud_api')),
    ], fn ($valor) => $valor !== null));

    $response = (new CrudApi($config))->handle($request);

    // Un listado llega como { "records": [...] }: se devuelve el array, con el total en una cabecera.
    $cuerpo = (string) $response->getBody();
    $json = json_decode($cuerpo, true);
    if (isset($json['records'])) {
        return response()->json($json['records'], 200, ['X-Total-Count' => count($json['records'])]);
    }

    return response($cuerpo, $response->getStatusCode(), ['Content-Type' => 'application/json']);
})->where('any', '.*');
```

La clase `Api` se importa con el alias `CrudApi`: en [7.4](./RA7_4_controladores.md) se importará el espacio de nombres `App\Http\Controllers\API`, y en PHP los nombres de clase no distinguen mayúsculas, así que los dos `Api` chocarían.

La referencia lee el cuerpo con `getContents()` dentro de un `try` vacío. Aquí se usa `(string)`, que vuelve al principio del cuerpo, y si la respuesta no es un listado (un registro, un `id` o un error) se devuelve tal cual, con su código.

> **Aviso.** Tal como queda en este apartado, cualquiera puede leer y modificar las tablas publicadas. Se protege en dos pasos: en [7.8](./RA7_8_tokens.md) pasa a exigir autenticación, y en [7.10](./RA7_10_gates.md), ser el administrador.

## Ejercicios

1. **Instálala**, como en la referencia teórica:

    ```bash
    composer require symfony/psr-http-message-bridge
    composer require laminas/laminas-diactoros
    composer require mevdschee/php-crud-api
    ```

2. **La ruta y las tablas.** Añade la ruta a `routes/api.php` y, a `config/gestionobras.php`, la lista de tablas que se publican:

    ```php
    'tablas_crud_api' => [
        'clientes', 'trabajadores', 'faltas', 'proveedores', 'especialistas',
        'presupuestos', 'lineas_presupuesto', 'obras', 'gastos', 'ingresos',
        'partes_trabajo', 'lineas_parte_trabajo', 'partes_proveedor', 'partes_especialista',
    ],
    ```

3. **Pruébala** en el navegador o con `curl`:
    - `http://gestion-obras.test/api/records/obras` y la cabecera `X-Total-Count` (`curl -i`);
    - `?filter=descripcion,cs,baño`, `?order=codigo,desc` y `?page=1,2`;
    - `http://gestion-obras.test/api/records/users`: debe responder 404.

4. **Investiga.** Responde en tu _pull request_:
    - Crea un cliente con `POST /api/records/clientes` sin `codigo`. ¿Qué responde? Ahora envía `"codigo": "HACK999"`. ¿Qué código tiene el cliente? ¿Quién los asigna en la aplicación ([6.2](./RA6_2_modelos.md)) y por qué aquí no?
    - Borra una ficha de Gastos con `DELETE /api/records/gastos/{id}`, o crea un ingreso con un `cliente_id` distinto del de su obra. ¿Qué reglas de la aplicación te has saltado? ¿Por qué no se usaría esto en producción?
    - Con `?page=1,2`, ¿qué vale `X-Total-Count`: el total de la tabla o el de la página? ¿Qué problema tendría un _frontend_ que pagina con esa cabecera?
    - Cambia temporalmente la ruta a `Route::any('/{any}', …)` y pide `GET /api/v1/no-existe`. ¿Quién responde, Laravel o _PHP-CRUD-API_?

Por eso, a partir de [7.4](./RA7_4_controladores.md) la API se escribe con controladores propios, que validan, autorizan y respetan las reglas de negocio. _PHP-CRUD-API_ se queda en `/api/records` como herramienta del administrador.

## Comprueba tu solución automáticamente

_PHP-CRUD-API_ abre su propia conexión a la base de datos, así que no vería una base de datos _SQLite_ en memoria. Este test crea una en un fichero temporal.

```bash
cp /var/www/curso-laravel/docs/materiales/tests/bloque7/RA7_3_CrudApiTest.php tests/Feature/
php artisan test --filter=RA7_3_
```

Resultado esperado: `Tests: 5 passed`.

## Git

Rama `RA7_3`, commit `feat: API automática con PHP-CRUD-API`.

---

**Siguiente:** [7.4. Controladores de recursos](./RA7_4_controladores.md)

# 7.2. Esqueleto de la API

**Referencia teórica:** [Esqueleto de nuestra API](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/062_esqueleto_API.html) · [Laravel: API routes](https://laravel.com/docs/13.x/routing#api-routes) · [Laravel: CORS](https://laravel.com/docs/13.x/routing#cors)

La API envía y recibe datos, sin vistas. Antes de escribir ningún _endpoint_ se prepara su esqueleto: el fichero de rutas, _Sanctum_ para la seguridad y la configuración de _CORS_, que decide desde qué otros dominios se puede llamar a la API.

## Conceptos clave

- **`php artisan install:api`** instala _Sanctum_, publica `config/sanctum.php`, crea la migración de `personal_access_tokens` y el fichero `routes/api.php`, cuyas rutas llevan el prefijo `/api`. La referencia teórica usa `php artisan breeze:install api`, que además borra las vistas y _Vite_ porque allí la interfaz pasa a otro proyecto. Aquí la interfaz _Blade_ sigue en la rama principal, así que no se usa (en el [Bloque 8](./RA8_1_breezeApi.md) sí, en otra rama).
- **Versión y nombre de las rutas.** Todo va dentro de `Route::prefix('v1')->name('api.')`: la versión permite cambiar la API sin romper a quien ya la usa, y el prefijo del nombre evita que `clientes.index` de la API sustituya al de la web.
- **_CORS_ (_Cross-Origin Resource Sharing_).** El navegador solo deja que una página de otro dominio u otro puerto lea las respuestas de la API si esta lo permite con la cabecera `Access-Control-Allow-Origin`. `config/cors.php` dice qué orígenes se admiten. Con `'*'` se admite cualquiera, y además no se pueden enviar _cookies_.
- **Dominios con estado de _Sanctum_.** `SANCTUM_STATEFUL_DOMAINS` enumera los dominios cuyas peticiones se autentican con la sesión, y no con un _token_. Se usará en [7.9](./RA7_9_sesiones.md).
- Las variables que cambian entre instalaciones van al `.env` y, con un valor de ejemplo, a `.env.example`, como el correo del administrador en [6.7](./RA6_7_usuarios.md).

## Ejercicios

1. **Instala la API.**

    ```bash
    php artisan install:api
    ```

    Revisa con `git status` lo que ha creado y añade el _trait_ `HasApiTokens` al modelo `User`:

    ```php
    use Laravel\Sanctum\HasApiTokens;

    class User extends Authenticatable
    {
        use HasApiTokens, HasFactory, Notifiable;
    ```

2. **El fichero de rutas.** En `routes/api.php`, todo dentro de un grupo con prefijo y nombre:

    ```php
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Route;

    Route::prefix('v1')->name('api.')->group(function () {
        Route::middleware('auth:sanctum')->group(function () {
            Route::get('user', fn (Request $request) => $request->user());
            // los recursos, a partir de 7.4
        });
    });
    ```

    `GET /api/v1/user` devuelve el usuario autenticado, o **401** si no lo hay.

3. **_CORS_.** Publica la configuración y limita los orígenes al _frontend_:

    ```bash
    php artisan config:publish cors
    ```

    ```php
    // config/cors.php
    'allowed_origins' => [env('FRONTEND_URL', 'http://localhost:3000')],
    'supports_credentials' => true,
    ```

    `supports_credentials` deja que el navegador envíe la _cookie_ de sesión, que hará falta en [7.9](./RA7_9_sesiones.md).

4. **Las variables de entorno.** En `.env` y en `.env.example`:

    ```bash
    FRONTEND_URL=http://gestion-obras.test
    SANCTUM_STATEFUL_DOMAINS=gestion-obras.test
    ```

    De momento, el _frontend_ es la propia aplicación: _Swagger UI_ ([7.1](./RA7_1_swagger.md)) se sirve desde el mismo dominio.

5. **Investiga.** Responde en tu _pull request_:
    - Quita `->name('api.')` cuando tengas el primer recurso ([7.4](./RA7_4_controladores.md)) y ejecuta `php artisan route:list --name=clientes`. ¿Qué rutas comparten nombre? ¿Qué URL generaría `route('clientes.index')` en una vista?
    - Pide `/api/v1/user` con `curl -i -H 'Origin: http://otro-dominio.test'`. ¿Qué valor tiene `Access-Control-Allow-Origin`? ¿Quién impide que una página de `otro-dominio.test` lea la respuesta: el servidor o el navegador?
    - ¿Por qué `allowed_origins => ['*']` y `supports_credentials => true` no se pueden usar juntos?

## Comprueba tu solución automáticamente

Copia las clases base de los tests de la API (no son tests: aportan `actuarComo()`, `assertImporte()` y `assertListado()`) y el test del apartado:

```bash
E=/var/www/curso-laravel/evaluacion/tests
cp $E/TestCase.php tests/
cp $E/Feature/FeatureTestCase.php tests/Feature/
cp /var/www/curso-laravel/docs/materiales/tests/bloque7/RA7_2_EsqueletoTest.php tests/Feature/
php artisan test --filter=RA7_2_
```

Resultado esperado: `Tests: 3 passed`.

## Git

Rama `RA7_2`. Commits: `feat: esqueleto de la API`, `chore: CORS y variables del frontend`.

---

**Siguiente:** [7.3. _PHP-CRUD-API_](./RA7_3_phpCrudApi.md)

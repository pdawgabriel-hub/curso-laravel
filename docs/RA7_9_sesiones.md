# 7.9. Autenticación por sesiones

**Referencia teórica:** [Autenticación con sesiones en API](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/092_autenticacionSesionAPI.html) · [Laravel: Sanctum, SPA Authentication](https://laravel.com/docs/13.x/sanctum#spa-authentication) · [Laravel: CSRF](https://laravel.com/docs/13.x/csrf)

La norma en una API es el _token_ de [7.8](./RA7_8_tokens.md). Pero si la API la usa una página de **la misma aplicación**, quien ya ha iniciado sesión en la web no debería tener que pedir otro _token_: basta con su sesión. Así funcionará, por ejemplo, un _frontend_ servido desde el mismo dominio, como el del [Bloque 8](./RA8_2_reactAdmin.md).

## Conceptos clave

- **Sin sesión en la API.** Las rutas de `routes/api.php` no tienen los _middleware_ de la sesión (`EncryptCookies`, `StartSession`…): por eso la API no recordaba a quien entraba por la web.
- **La referencia teórica** los añade a mano al grupo `api` en `bootstrap/app.php`. _Laravel_ 13 lo hace con una línea, `$middleware->statefulApi()`, que añade al grupo `api` el _middleware_ `EnsureFrontendRequestsAreStateful` de _Sanctum_: si la petición viene de uno de los dominios de `SANCTUM_STATEFUL_DOMAINS` ([7.2](./RA7_2_esqueleto.md)), le activa la sesión, las _cookies_ y la protección CSRF. Las demás peticiones (`curl`, una aplicación móvil, los tests) siguen igual, con su _token_.
- **¿Cómo sabe de dónde viene?** Por las cabeceras `Origin` o `Referer`, que el navegador añade solo.
- **CSRF.** Con sesión, el navegador envía la _cookie_ en cualquier petición, también en las que provoque otra web. Por eso las peticiones con estado que modifican datos (POST, PUT, DELETE) deben llevar la cabecera `X-XSRF-TOKEN` con el valor de la _cookie_ `XSRF-TOKEN`, que se obtiene con `GET /sanctum/csrf-cookie`. _Axios_ la envía automáticamente.
- **El _login_ y el _logout_.** Son los de _Breeze_ ([5.7](./RA5_7_breeze.md)), y responden con una redirección, que tiene sentido para un formulario pero no para un programa. La referencia teórica cambia `destroy` para que responda siempre JSON, y quita `/logout` de la protección CSRF. Aquí la web _Blade_ sigue usándolos: responden JSON **solo si la petición lo pide** (`$request->expectsJson()`), y la protección CSRF se mantiene.

## Ejercicios

1. **Activa la sesión en la API.** En `bootstrap/app.php`:

    ```php
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->api(prepend: [
            \App\Http\Middleware\ReactAdminResponse::class,
        ]);
    })
    ```

2. **El _login_ y el _logout_ en JSON.** En `app/Http/Controllers/Auth/AuthenticatedSessionController.php`:

    ```php
    use Illuminate\Http\Response;

    public function store(LoginRequest $request): RedirectResponse|Response
    {
        $request->authenticate();
        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function destroy(Request $request): RedirectResponse|Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson() ? response()->noContent() : redirect('/');
    }
    ```

    Deja el resto del método como lo tengas: lo único nuevo son las dos respuestas JSON y los tipos que devuelven.

3. **Pruébalo desde el navegador.** Inicia sesión en <http://gestion-obras.test> y, en la consola de las herramientas de desarrollador (F12), en cualquier página de la aplicación:

    ```js
    fetch('/api/v1/user', { headers: { Accept: 'application/json' } }).then(r => r.json()).then(console.log)
    ```

    Responde con tu usuario, sin ningún _token_. Si tu `resources/js/bootstrap.js` deja _Axios_ en `window.axios`, como lo instala _Breeze_, prueba también a crear un cliente con `axios.post('/api/v1/clientes', { nombre: 'Ana', direccion: 'C/ Sol 1', telefono: '600000000' })`.

    > **_Swagger UI_ y CSRF.** `/api/documentation` es del mismo dominio: sus peticiones son ahora con estado, y las que modifican datos pueden responder **419** (CSRF) aunque lleven _token_. Para probar con _token_, usa `curl` o el _Swagger UI_ de _Laradock_ ([7.1](./RA7_1_swagger.md)), en `localhost:5555`, que es otro origen.

4. **Investiga.** Responde en tu _pull request_:
    - Repite el `fetch` desde <http://localhost:5555> o desde la consola de otra web. ¿Qué responde y por qué?
    - Quita temporalmente `gestion-obras.test` de `SANCTUM_STATEFUL_DOMAINS` y repite el `fetch` desde la aplicación. ¿Qué cambia?
    - La referencia teórica quita `/logout` de la protección CSRF. ¿Qué podría hacer otra web con eso? ¿Y si quitara `/api/*`?
    - _Token_ en `localStorage` o sesión en una _cookie_: ¿cuál puede leer un _script_ de la página? ¿Cuál necesita protección CSRF?

## Comprueba tu solución automáticamente

```bash
cp /var/www/curso-laravel/docs/materiales/tests/bloque7/RA7_9_SesionesTest.php tests/Feature/
php artisan test --filter=RA7_9_
php artisan test
```

Resultado esperado: `Tests: 6 passed`, y los tests de _Breeze_ (`tests/Feature/Auth`) siguen en verde.

## Git

Rama `RA7_9`. Commits: `feat: sesión de la web en la API`, `feat: login y logout en JSON`.

---

**Siguiente:** [7.10. _Gates_](./RA7_10_gates.md)

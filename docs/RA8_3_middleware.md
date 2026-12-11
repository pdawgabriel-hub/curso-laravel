# 8.3. Middleware para React-Admin

**Referencia teórica:** [Middleware para adaptar la respuesta](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/072_middlewareReactAdmin.html) · [Laravel: Middleware](https://laravel.com/docs/13.x/middleware#middleware-groups)

El _middleware_ `ReactAdminResponse` se escribió en [7.5](./RA7_5_middleware.md), y la sesión de la web en la API se activó en [7.9](./RA7_9_sesiones.md). En esta rama, `breeze:install react` ([8.2](./RA8_2_reactAdmin.md)) ha cambiado `bootstrap/app.php` para añadir los _middleware_ de _Inertia_. Antes de conectar React-Admin, hay que comprobar que no se ha perdido nada.

## Conceptos clave

- `bootstrap/app.php` tiene ahora dos grupos con _middleware_ propios: `web`, con los de _Inertia_ que añade _Breeze_, y `api`, con los del Bloque 7.
- El _middleware_ solo actúa con la cabecera `X-Cliente: react-admin`, que enviará el _dataProvider_ en [8.4](./RA8_4_proveedores.md). Sin ella, la API sigue respondiendo con `data`, `links` y `meta`, y la batería de [evaluación](./evaluacion.md) sigue pasando en esta rama.

## Ejercicios

1. **Revisa `bootstrap/app.php`.** Debe quedar así:

    ```php
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->statefulApi();
        $middleware->api(prepend: [
            \App\Http\Middleware\ReactAdminResponse::class,
        ]);
    })
    ```

    Si _Breeze_ lo ha sobrescrito, recupera tus líneas con `git diff bootstrap/app.php`.

2. **Pruébalo desde el panel.** Inicia sesión, abre `/dashboard` y, en la consola del navegador:

    ```js
    fetch('/api/v1/clientes?_start=0&_end=5', { headers: { Accept: 'application/json', 'X-Cliente': 'react-admin' } })
        .then((r) => { console.log(r.headers.get('X-Total-Count')); return r.json(); })
        .then(console.log)
    ```

    Responde un array y el total, sin ningún _token_: la sesión de la web basta.

3. **Investiga.** Responde en tu _pull request_: repite el `fetch` sin la cabecera `X-Cliente`. ¿Qué cambia? ¿Por qué no se activa el _middleware_ siempre, como en la referencia teórica?

## Comprueba tu solución automáticamente

```bash
cp /var/www/curso-laravel/docs/materiales/tests/bloque8/RA8_3_MiddlewareTest.php tests/Feature/
php artisan test --filter=RA8_3
php artisan test --filter=RA7_5_
```

Resultado esperado: `Tests: 2 passed` en el primero y `Tests: 6 passed` en el segundo.

## Git

Rama `react-admin`, commit `fix: middleware de la API tras instalar Breeze` (si has tenido que recuperar algo).

---

**Siguiente:** [8.4. dataProvider y authProvider](./RA8_4_proveedores.md)

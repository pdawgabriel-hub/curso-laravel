# 7.8. Autenticación por _tokens_

**Referencia teórica:** [Autenticación](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/09_autenticacion.html) · [Por tokens](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/091_autenticacionTokens.html) · [Laravel: Authentication](https://laravel.com/docs/13.x/authentication) · [Laravel: Sanctum](https://laravel.com/docs/13.x/sanctum)

Hasta ahora, las pruebas de la API se autenticaban "por dentro" (`Sanctum::actingAs()` en los tests). Ahora un cliente externo (una aplicación móvil, otro sistema o un _frontend_ separado) obtiene un _token_ con su correo y su contraseña, y lo envía en cada petición.

## Conceptos clave

### _Guards_ y proveedores

`config/auth.php` define **cómo** se autentica cada petición (_guard_) y **de dónde** salen los usuarios (_provider_). _Laravel_ 13 trae un solo _guard_, `web`, con el _driver_ `session`, y el proveedor `users`, que usa el modelo `App\Models\User` con _Eloquent_. La referencia teórica muestra además un _guard_ `api` con el _driver_ `token`, de versiones anteriores: hoy ese papel lo hace _Sanctum_ con su propio _guard_, `sanctum`.

### Dos formas de autenticarse

| | Sesión (_cookie_) | _Token_ |
|---|---|---|
| Cómo se identifica | Formulario de _login_; el usuario queda guardado en la sesión del servidor | El cliente envía el _token_ en cada petición |
| Qué viaja | La _cookie_ con el id de sesión | La cabecera `Authorization: Bearer …` |
| Para quién | Un navegador, en el mismo dominio | Clientes sin navegador, o de otro dominio |
| En este proyecto | La web _Blade_, y la API desde la misma web ([7.9](./RA7_9_sesiones.md)) | La API desde fuera |

### _Passport_ y _Sanctum_

- **_Passport_** implementa _OAuth2_ completo: lo necesita, por ejemplo, quien quiere que otras aplicaciones se identifiquen con sus usuarios, como "Iniciar sesión con Google".
- **_Sanctum_** es más sencillo y sirve para los dos casos de la tabla: _tokens_ para la API y sesión para una SPA del mismo dominio. Es el que se usa aquí. _Passport_ queda como ampliación.

### Los _tokens_ de _Sanctum_

- `$user->createToken('nombre')->plainTextToken` crea el _token_ y lo devuelve en claro **una sola vez**; en la tabla `personal_access_tokens` se guarda solo su _hash_ SHA-256.
- `auth:sanctum` acepta el _token_ `Bearer` y también la sesión de la web ([7.9](./RA7_9_sesiones.md)).
- En los tests, `Sanctum::actingAs($user)` autentica sin _token_.

## Ejercicios

1. **`API\TokenController`**, como en la referencia teórica:
    - `store` valida `email` y `password`. Si no coinciden, lanza una `ValidationException` en `email`; si coinciden, responde `{ "token_type": "Bearer", "access_token": "…" }`.
    - `destroy` borra `currentAccessToken()` y responde **204**.

2. **Las rutas.** `POST /api/v1/tokens`, pública, y `DELETE /api/v1/tokens`, dentro del grupo `auth:sanctum`.

3. **`GET /api/v1/user`** devuelve el usuario. En [7.12](./RA7_12_roles.md) le añadirás sus `roles`.

4. **Protege _PHP-CRUD-API_.** La ruta `records/{any}` de [7.3](./RA7_3_phpCrudApi.md) estaba abierta a cualquiera: ponle `->middleware('auth:sanctum')`. Sigue fuera del grupo `v1`.

5. **Prueba el flujo completo** con `curl`:

    ```bash
    TOKEN=$(curl -s -X POST http://gestion-obras.test/api/v1/tokens \
      -H 'Accept: application/json' -d email=jefe@gestion-obras.test -d password=password | jq -r .access_token)
    curl -s http://gestion-obras.test/api/v1/obras -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' | jq '.meta.total'
    curl -s -X DELETE http://gestion-obras.test/api/v1/tokens -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' -i
    ```

    Repite la segunda petición después de borrar el _token_. ¿Qué responde?

6. **Investiga.** Responde en tu _pull request_:
    - Mira la tabla `personal_access_tokens` en phpMyAdmin. ¿Coincide el valor guardado con el que recibiste? ¿Qué pasa si se filtra la base de datos?
    - Autentícate en _Swagger UI_ con _Authorize_ y prueba una ruta. ¿Qué cabecera añade a la petición?
    - Pide `/api/v1/clientes` sin _token_ y sin la cabecera `Accept: application/json`. ¿Qué responde? ¿Por qué un cliente de la API debe enviar siempre esa cabecera?

## Comprueba tu solución automáticamente

```bash
cp /var/www/curso-laravel/docs/materiales/tests/bloque7/RA7_8_TokensApiTest.php tests/Feature/
php artisan test --filter=RA7_8_
```

Resultado esperado: `Tests: 6 passed`.

## Git

Rama `RA7_8`. Commits: `feat: emisión y revocación de tokens con Sanctum`, `fix: PHP-CRUD-API exige autenticación`.

---

**Siguiente:** [7.9. Autenticación por sesiones](./RA7_9_sesiones.md)

# 7.15. Documentación del servicio web (OpenAPI)

**Referencia teórica:** [Introducción a API y REST](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/06_crearAPI.html) · [OpenAPI Specification](https://swagger.io/specification/) · [L5-Swagger](https://github.com/DarkaOnLine/L5-Swagger)

Un servicio web que otros van a usar necesita documentación, y tiene que coincidir con lo que la API hace de verdad. El fichero de [7.1](./RA7_1_swagger.md) describía la API antes de programarla. Durante el bloque han aparecido rutas, cabeceras y formas de autenticarse que no recoge: en este apartado se completa, y un test comprueba que no falta ninguna ruta.

## Conceptos clave

- **Estructura de un fichero OpenAPI 3:**
    - `info`: título, descripción y versión;
    - `servers`: las URL base. Una ruta puede tener las suyas, en lugar de las generales;
    - `paths`: una entrada por ruta y, dentro, una por método (`get`, `post`…), con sus `parameters`, su `requestBody` y sus `responses`;
    - `components`: piezas que se reutilizan con `$ref`, como `schemas` (los modelos), `parameters` y `securitySchemes`;
    - `security`: los esquemas de autenticación que se aceptan. Una lista de varios significa "cualquiera de ellos".
- **Diseño primero o código primero.** Aquí el fichero se escribió antes que la API (_design-first_) y se mantiene a mano. La alternativa (_code-first_) es escribir anotaciones en los controladores con los atributos de `swagger-php` (`#[OA\Get(path: '/clientes')]`) y generar el fichero con `php artisan l5-swagger:generate`. La documentación queda junto al código, pero los controladores se llenan de anotaciones.
- **Comprobarlo con un test.** `Route::getRoutes()` enumera las rutas reales de la aplicación. Si se comparan con las `paths` del fichero, cualquier ruta sin documentar hace fallar el test, y la documentación no se queda atrás.

```yaml
components:
  parameters:
    XCliente:
      name: X-Cliente
      in: header
      required: false
      description: Con el valor react-admin, la respuesta se adapta a React-Admin (7.5)
      schema:
        type: string
        enum: [react-admin]
```

## Ejercicios

Todo en `storage/api-docs/gestion_obras_api.yaml`. Comprueba cada cambio en <http://gestion-obras.test/api/documentation>.

1. **Todas las rutas de `/api/v1`.** Enuméralas con `php artisan route:list --path=api/v1` y documenta las que faltan, con sus parámetros y sus respuestas: las rutas extra de obras, trabajadores, proveedores y especialistas ([7.7](./RA7_7_ejercicios.md)), las bitácoras, los adjuntos y su descarga, y `/user/observaciones` ([7.14](./RA7_14_ficheros.md)). No hace falta documentar `PATCH` si ya está `PUT`.

2. **_PHP-CRUD-API_.** Documenta `/records/{tabla}` (`get` y `post`) y `/records/{tabla}/{id}` (`get`, `put` y `delete`), de [7.3](./RA7_3_phpCrudApi.md), con su propio servidor, porque no están en `/api/v1`:

    ```yaml
      /records/{tabla}:
        servers:
          - url: http://gestion-obras.test/api
    ```

    Añade una descripción que diga que solo la usa el administrador ([7.10](./RA7_10_gates.md)).

3. **El middleware de React-Admin.** Añade el parámetro `XCliente` de los conceptos clave a `components.parameters`, y úsalo (`$ref: '#/components/parameters/XCliente'`) al menos en `GET /clientes`, junto con la cabecera de su respuesta `X-Total-Count` ([7.5](./RA7_5_middleware.md)).

4. **La sesión.** Añade a `securitySchemes` un esquema para la sesión de [7.9](./RA7_9_sesiones.md), y acepta los dos en `security`:

    ```yaml
    security:
      - bearerAuth: []
      - sesion: []
    components:
      securitySchemes:
        sesion:
          type: apiKey
          in: cookie
          name: gestion-obras-session
    ```

    El nombre de la _cookie_ es el de `config('session.cookie')`.

5. **Investiga.** Responde en tu _pull request_:
    - Prueba en _Swagger UI_ una de las rutas que has documentado. ¿Coincide la respuesta con lo documentado?
    - ¿Qué ventajas e inconvenientes tiene documentar con anotaciones en el código frente a este fichero?
    - El test comprueba que están todas las rutas, pero no que sus respuestas sean correctas. ¿Cómo se podría comprobar eso?

## Comprueba tu solución automáticamente

```bash
cp /var/www/curso-laravel/docs/materiales/tests/bloque7/RA7_15_OpenApiTest.php tests/Feature/
php artisan test --filter=RA7_15_
```

Resultado esperado: `Tests: 4 passed`. Si falta alguna ruta, el mensaje del test enumera las que no están documentadas.

Al terminar el bloque, ejecuta todos sus tests:

```bash
php artisan test --filter=RA7_
```

## Git

Rama `RA7_15`, commit `docs: documentación completa de la API`. Al fusionar: `git tag -a bloque-7 -m "Bloque 7: servicios web" && git push --tags`, y empieza la [evaluación](./evaluacion.md).

---

**Siguiente:** [8.1. Una rama sin vistas](./RA8_1_breezeApi.md)

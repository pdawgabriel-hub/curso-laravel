# 7.14. Manejo de ficheros en la API

**Referencia teórica:** [Manejar ficheros en la API](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/11_manejarFicheros.html) · [Utilizar ficheros](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/0476_utilizarFicheros.html) · [Laravel: File Uploads](https://laravel.com/docs/13.x/requests#files) · [Laravel: File Storage](https://laravel.com/docs/13.x/filesystem)

En [6.14](./RA6_14_bitacoras.md), la web ya permitía añadir observaciones, incidencias y adjuntos a cualquier entidad. Ahora lo hace también la API, con rutas genéricas `/{tipo}/{id}/observaciones|incidencias|archivos` que resuelven el registro padre con el mapa polimórfico.

## Conceptos clave

- **Recibir un fichero.** En una API, el fichero no viaja en JSON sino en una petición `multipart/form-data`, como desde un formulario con `enctype="multipart/form-data"`. `$request->file('archivo')` lo recupera, y se valida como cualquier campo: `['required', 'file', 'max:10240']` (en KB). La referencia teórica limita además el tipo con `mimes:zip,rar,7z`.
- **Guardarlo.** `$request->file('archivo')->store("archivos/{$tipo}")` lo guarda con un nombre único y devuelve su ruta, que es lo que se guarda en la base de datos.
- **¿Qué disco?** La referencia teórica usa el disco `public` (`storage/app/public`), accesible desde la web a través del enlace `public/storage`. Con _Docker_, ese enlace se crea a mano, como ya viste en 6.14. Aquí los adjuntos son contratos y facturas, así que se guardan en el disco privado (`storage/app/private`) y la descarga pasa por un controlador que comprueba los permisos.
- **Modificar con un fichero.** `PUT` con `multipart/form-data` no lo interpreta PHP. Por eso la referencia envía un `POST` con el campo `_method=PUT`. Aquí no hace falta, porque los adjuntos se crean con `POST` y no se modifican.
- **Las rutas genéricas:**
    - `Route::get('{tipo}/{id}/archivos', …)->whereIn('tipo', ArchivoController::TIPOS)->whereNumber('id')`: un tipo fuera de la lista no coincide con la ruta y da 404.
    - `Relation::getMorphedModel($tipo)::findOrFail($id)` obtiene el modelo padre a partir del segmento de la URL.
- El autor de una observación se toma de `$request->user()`, nunca de la petición.

## Ejercicios

1. **Las bitácoras.** `API\BitacoraController`, con `index`, `store` y el borrado de observaciones e incidencias, para las entidades del [contrato](./contrato-api.md).

2. **Los adjuntos.** `API\ArchivoController`, con `index`, `store`, `descarga` y `destroy`. Clasifica cada adjunto por su MIME: `image/*` → `imagen`, `application/pdf` → `pdf`, el resto → `otro`.

3. **Los permisos.** Con las _Policies_ de [7.13](./RA7_13_ejerciciosAutorizacion.md): ver un adjunto o una nota exige poder ver su registro; escribir una nota, tener rol y poder verlo; subir o borrar un adjunto exige poder modificar su registro. La administrativa no sube adjuntos a una obra, pero sí a un parte suyo.

4. **Mis observaciones.** `GET /api/v1/user/observaciones`, con las observaciones del usuario autenticado, de cualquier entidad.

5. **Pruébalo** con `curl`. `-F` envía la petición como `multipart/form-data`:

    ```bash
    curl -s -X POST http://gestion-obras.test/api/v1/obras/1/archivos \
      -H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' -F archivo=@licencia.pdf | jq
    ```

6. **Investiga.** Responde en tu _pull request_:
    - Intenta descargar un adjunto por su ruta en `storage/`. ¿Por qué no funciona? ¿Qué aporta que la descarga pase por un controlador?
    - Sube el mismo fichero dos veces. ¿Qué nombre tiene cada uno en el disco? ¿Y en la respuesta? ¿Por qué _Laravel_ no conserva el nombre original al guardarlo?
    - ¿Qué responde la API si envías el fichero en JSON, sin `-F`?

## Comprueba tu solución automáticamente

```bash
cp /var/www/curso-laravel/docs/materiales/tests/bloque7/RA7_14_ArchivosApiTest.php tests/Feature/
php artisan test --filter=RA7_14_
```

Resultado esperado: `Tests: 8 passed`.

## Git

Rama `RA7_14`, commit `feat: bitácoras y adjuntos en la API`.

---

**Siguiente:** [7.15. Documentación del servicio web](./RA7_15_openapi.md)

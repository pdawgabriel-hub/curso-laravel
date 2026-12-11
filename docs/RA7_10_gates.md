# 7.10. Gates

**Referencia teórica:** [Autorización](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/10_autorizacion.html) · [Gates](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/101_gates.html) · [Laravel: Gates](https://laravel.com/docs/13.x/authorization#gates)

Hasta ahora, las rutas impedían el paso a quien no se había **autenticado**. Pero casi siempre lo que se permite depende de **quién** es el usuario, y a veces de **de quién** es el registro: eso es la **autorización**. _Laravel_ ofrece dos formas de gestionarla:

- **_Gates_:** reglas sueltas, cada una una función. Sencillas, para algo puntual.
- **_Policies_** ([7.11](./RA7_11_policies.md)): clases que agrupan las reglas de un modelo. Son las que usa la mayoría de las aplicaciones, y las que se usarán para casi todo en este proyecto.

## Conceptos clave

- Un _Gate_ se define en el método `boot()` de `app/Providers/AppServiceProvider.php`, con un nombre y una función que recibe el usuario autenticado (y, si hace falta, un modelo) y devuelve `true` o `false`:

    ```php
    Gate::define('modificar-parte', fn (User $user, ParteTrabajo $parte) => $user->id === $parte->user_id);
    ```

- Formas de usarlo:
    - `Gate::allows('modificar-parte', $parte)` y `Gate::denies(…)` devuelven un booleano: `abort_if(Gate::denies(…), 403)`;
    - `Gate::authorize('modificar-parte', $parte)` lanza la excepción que se convierte en **403**;
    - en una ruta, el _middleware_ `can:nombre-del-gate`;
    - en una vista, `@can('modificar-parte', $parte)`.
- Si no hay usuario autenticado, el _Gate_ deniega sin llamar a la función. Por eso la ruta debe estar también dentro de `auth:sanctum`: así responde 401, y no 403.

## Ejercicios

1. **El administrador.** Como en la referencia teórica, un método en el modelo `User` que lo identifica por su correo ([6.7](./RA6_7_usuarios.md)):

    ```php
    public function esAdmin(): bool
    {
        return $this->email === config('app.admin.email');
    }
    ```

2. **_PHP-CRUD-API_, solo para el administrador.** Es una regla que no pertenece a ningún modelo: un buen caso para un _Gate_.

    ```php
    // AppServiceProvider::boot()
    Gate::define('usar-crud-api', fn (User $user) => $user->esAdmin());

    // routes/api.php
    Route::any('records/{any}', function (ServerRequestInterface $request) {
        // …
    })->where('any', '.*')->middleware(['auth:sanctum', 'can:usar-crud-api']);
    ```

3. **Cada uno modifica sus partes.** Como el ejemplo de la referencia teórica con los currículos: define el _Gate_ `modificar-parte` de los conceptos clave y compruébalo al empezar el `update()` de `API\ParteTrabajoController`:

    ```php
    public function update(ParteTrabajoRequest $request, Obra $obra, ParteTrabajo $parteTrabajo)
    {
        abort_if(Gate::denies('modificar-parte', $parteTrabajo), 403);
        // …
    }
    ```

    En [7.13](./RA7_13_ejerciciosAutorizacion.md) lo sustituirás por la _Policy_ de los partes, y borrarás el _Gate_.

4. **Investiga.** Responde en tu _pull request_:
    - Pide `/api/records/clientes` con el _token_ del jefe y con el del administrador. ¿Qué responde cada uno? ¿Y sin _token_?
    - Con `modificar-parte`, ¿puede el jefe modificar el parte de otra persona? ¿Qué tendría que cambiar el _Gate_? ¿Cuántos _Gates_ harían falta para todas las acciones de todos los modelos?

## Comprueba tu solución automáticamente

```bash
cp /var/www/curso-laravel/docs/materiales/tests/bloque7/RA7_10_GatesTest.php tests/Feature/
php artisan test --filter=RA7_10_
```

Resultado esperado: `Tests: 3 passed`.

## Git

Rama `RA7_10`. Commits: `feat: PHP-CRUD-API solo para el administrador`, `feat: gate para modificar partes`.

---

**Siguiente:** [7.11. _Policies_](./RA7_11_policies.md)

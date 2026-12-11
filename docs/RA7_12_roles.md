# 7.12. Roles y permisos

**Referencia teórica:** [Roles y permisos](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/103_roles.html) · [Laravel: Controller middleware](https://laravel.com/docs/13.x/controllers#controller-middleware) · [spatie/laravel-permission](https://spatie.be/docs/laravel-permission)

Muchas aplicaciones combinan la autenticación con **roles** y sus **permisos**. Hay librerías que lo gestionan todo, como _laravel-permission_, pero, como en la referencia teórica, aquí se combinan las _Policies_ con los tipos de usuario del proyecto:

- **usuario sin rol:** puede iniciar sesión, pero no accede a nada;
- **administrador:** el usuario cuyo correo coincide con `ADMIN_EMAIL`, que puede con todo;
- **jefe** y **administrativa:** la columna `rol` de [6.7](./RA6_7_usuarios.md);
- **propietario de un recurso:** el usuario de su `user_id`.

En la referencia teórica, los roles salen del dominio del correo (docentes y estudiantes). Aquí, de la columna `rol`. La idea es la misma: un método en `User` por rol, para que las _Policies_ no repitan la regla.

## Conceptos clave

- **Un método por rol** en el modelo `User`. Si mañana cambia cómo se reconoce a un jefe, se cambia en un solo sitio.
- **Estados en la _factory_.** `User::factory()->jefe()->create()` se lee mejor que `create(['rol' => 'jefe'])`, igual que los `docente()` y `estudiante()` de la referencia.
- **Acceso anónimo.** La referencia teórica deja ver listados sin autenticarse, y para eso enseña dos soluciones: sacar las rutas `index` y `show` del grupo `auth:sanctum`, o llevar el _middleware_ al controlador. En este proyecto nadie sin rol ve nada, pero la segunda solución sirve para cualquier controlador con métodos públicos y privados. El controlador implementa `HasMiddleware`:

    ```php
    use Illuminate\Routing\Controllers\HasMiddleware;
    use Illuminate\Routing\Controllers\Middleware;

    class TokenController extends Controller implements HasMiddleware
    {
        public static function middleware(): array
        {
            return [
                new Middleware('auth:sanctum', only: ['destroy']),
            ];
        }
    ```

## Ejercicios

1. **Los roles.** En `User`, junto a `esAdmin()` de [7.10](./RA7_10_gates.md):

    ```php
    public function esJefe(): bool { return $this->rol === 'jefe'; }
    public function esAdministrativa(): bool { return $this->rol === 'administrativa'; }
    public function esPropietario($recurso, string $propiedad = 'user_id'): bool { return $recurso->{$propiedad} === $this->id; }
    public function tieneRol(): bool { return $this->esAdmin() || $this->esJefe() || $this->esAdministrativa(); }
    public function roles(): array { return $this->esAdmin() ? ['administrador'] : array_values(array_filter([$this->rol])); }
    ```

2. **Estados en la _factory_.** Añade a `UserFactory` los estados `jefe()` y `administrativa()`:

    ```php
    public function jefe(): static
    {
        return $this->state(fn (array $attributes) => ['rol' => 'jefe']);
    }
    ```

    Y úsalos en `UsersTableSeeder`.

3. **Las _Policies_, con los roles.** Como en la referencia teórica, cambia `PolicyBase` ([7.11](./RA7_11_policies.md)) para que use los métodos:

    ```diff
    -    public function viewAny(User $user): bool { return $user->rol !== null; }
    +    public function viewAny(User $user): bool { return $user->tieneRol(); }
    …
    -    public function delete(User $user, $modelo): bool { return $user->rol === 'jefe'; }
    +    public function delete(User $user, $modelo): bool { return $user->esJefe(); }
    ```

4. **El perfil.** `GET /api/v1/user` devuelve también `roles`, para que un _frontend_ sepa qué mostrar:

    ```php
    Route::get('user', fn (Request $request) => [...$request->user()->toArray(), 'roles' => $request->user()->roles()]);
    ```

5. **El _middleware_ en el controlador.** Lleva el `auth:sanctum` de `DELETE /tokens` ([7.8](./RA7_8_tokens.md)) a `TokenController` con `HasMiddleware`, como en los conceptos clave, y saca las dos rutas de _tokens_ del grupo `auth:sanctum`.

6. **Investiga.** Responde en tu _pull request_:
    - ¿Por qué el administrador se identifica por su correo y no con un tercer valor del `enum`? ¿Qué devuelve `tieneRol()` para él?
    - ¿Qué ventaja tiene `HasMiddleware` frente a sacar rutas del grupo `auth:sanctum` cuando hay muchos controladores?
    - ¿Qué aportaría _laravel-permission_ si la empresa quisiera crear roles nuevos sin tocar el código?

## Comprueba tu solución automáticamente

```bash
cp /var/www/curso-laravel/docs/materiales/tests/bloque7/RA7_12_RolesApiTest.php tests/Feature/
php artisan test --filter=RA7_12_
```

Resultado esperado: `Tests: 5 passed`.

## Git

Rama `RA7_12`. Commits: `feat: roles de usuario`, `refactor: policies con los roles`, `refactor: middleware de los tokens en el controlador`.

---

**Siguiente:** [7.13. Ejercicios de autorización](./RA7_13_ejerciciosAutorizacion.md)

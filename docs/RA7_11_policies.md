# 7.11. Policies

**Referencia teórica:** [Policies](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/102_policies.html) · [Laravel: Policies](https://laravel.com/docs/13.x/authorization#creating-policies)

Una **_Policy_** es una clase que organiza la autorización de un modelo: un método por acción (`viewAny`, `view`, `create`, `update`, `delete`…), que recibe el usuario y, si hace falta, el registro, y devuelve `true` o `false`. Se empieza con los clientes; en [7.13](./RA7_13_ejerciciosAutorizacion.md) se completa el resto de modelos.

## Conceptos clave

- **Generarla:** `php artisan make:policy ClientePolicy --model=Cliente` crea `app/Policies/ClientePolicy.php` con los métodos de todas las acciones.
- **Registrarla:** si el modelo y la _Policy_ siguen las convenciones de nombres (`App\Models\Cliente` → `App\Policies\ClientePolicy`), _Laravel_ la encuentra solo. También se puede registrar a mano en `AppServiceProvider::boot()` con `Gate::policy(Cliente::class, ClientePolicy::class)`.
- **Métodos sin modelo.** `viewAny` y `create` solo reciben el usuario, porque no hay ningún registro concreto. Al autorizarlos se pasa la clase: `Gate::authorize('create', Cliente::class)`.
- **Autorizar.** Hay dos formas, como en la referencia teórica:
    - desde el usuario: `$request->user()->can('update', $cliente)` o `cannot(…)`, con `abort_if(…, 403)`;
    - desde la fachada `Gate`: `Gate::authorize('update', $cliente)` lanza la excepción que se convierte en **403**. Es la que se usa aquí.
- **Filtros.** `Gate::before` se ejecuta antes que cualquier _Gate_ o _Policy_. Si devuelve `true`, autoriza sin preguntar; si devuelve `null`, deja que decida la _Policy_. Se usa para el administrador:

    ```php
    Gate::before(fn (User $user) => $user->esAdmin() ? true : null);
    ```

- **Una clase base.** Cuando varias _Policies_ son iguales, una clase abstracta evita repetir código, igual que `GestionRequest` en [7.4](./RA7_4_controladores.md).
- **Validar o autorizar primero.** El _Form Request_ valida **antes** de que empiece el método del controlador, y `Gate::authorize()` se comprueba después. Quien no tiene permiso recibe 403 si sus datos son válidos, y 422 si no lo son.

## El ejemplo: clientes

Los roles de [6.7](./RA6_7_usuarios.md), de momento, se leen directamente de la columna `rol`:

- **usuario sin rol:** no accede a nada;
- **jefe** y **administrativa:** ven, crean y modifican; solo el jefe borra;
- **administrador** (`esAdmin()`, de [7.10](./RA7_10_gates.md)): todo, por `Gate::before`.

```php
namespace App\Policies;

use App\Models\User;

abstract class PolicyBase
{
    public function viewAny(User $user): bool { return $user->rol !== null; }
    public function view(User $user, $modelo): bool { return $user->rol !== null; }
    public function create(User $user): bool { return $user->rol !== null; }
    public function update(User $user, $modelo): bool { return $user->rol !== null; }
    public function delete(User $user, $modelo): bool { return $user->rol === 'jefe'; }
}
```

```php
namespace App\Policies;

class ClientePolicy extends PolicyBase {}
```

Y cada acción de `ClienteController` autoriza al empezar:

```php
public function index(Request $request)
{
    Gate::authorize('viewAny', Cliente::class);
    // …
}

public function store(ClienteRequest $request)
{
    Gate::authorize('create', Cliente::class);
    $cliente = Cliente::create($request->validated());

    return new ClienteResource($cliente->refresh());
}

public function update(ClienteRequest $request, Cliente $cliente)
{
    Gate::authorize('update', $cliente);
    // …
}
```

## Ejercicios

1. **El filtro del administrador.** Añade `Gate::before` a `AppServiceProvider::boot()`.
2. **La _Policy_ de clientes.** Crea `PolicyBase` y `ClientePolicy`, y autoriza las cinco acciones de `API\ClienteController`. Comprueba con _Swagger_ o con `curl` que la administrativa no puede borrar un cliente y el jefe sí.
3. **Investiga.** Responde en tu _pull request_:
    - Mueve el `Gate::authorize('create', Cliente::class)` al método `authorize()` de `ClienteRequest` (`return $this->user()->can('create', Cliente::class)`). ¿Qué responde ahora un usuario sin rol que envía un cliente sin nombre? ¿Qué problema tiene hacerlo así en `update`, con la web usando `{id}` y la API `{cliente}`?
    - El administrador no tiene rol. ¿Qué devuelve `ClientePolicy::delete()` para él? ¿Por qué puede borrar igualmente?

## Comprueba tu solución automáticamente

```bash
cp /var/www/curso-laravel/docs/materiales/tests/bloque7/RA7_11_PoliciesTest.php tests/Feature/
php artisan test --filter=RA7_11_
```

Resultado esperado: `Tests: 5 passed`.

## Git

Rama `RA7_11`. Commits: `feat: Gate::before para el administrador`, `feat: policy de clientes`.

---

**Siguiente:** [7.12. Roles y permisos](./RA7_12_roles.md)

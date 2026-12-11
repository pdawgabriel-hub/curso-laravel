# 7.4. Controladores de recursos: clientes
<!-- {% raw %} -->

**Referencia teórica:** [Controladores de recursos](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/07_resourceController.html) · [Controlador de recursos de ciclos](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/071_resourceControlerCiclos.html) · [Laravel: Resource controllers](https://laravel.com/docs/13.x/controllers#api-resource-routes) · [Laravel: API Resources](https://laravel.com/docs/13.x/eloquent-resources)

La API de [7.3](./RA7_3_phpCrudApi.md) se escribía sola, pero se saltaba la validación y las reglas de negocio. Ahora cada recurso tiene su **controlador de recursos API**, que responde con un **API Resource** y valida con **los mismos _Form Request_ de la web** (Bloque 6). En este apartado se hace el ejemplo completo con clientes, como la referencia teórica lo hace con ciclos; el resto de recursos son los [ejercicios de 7.7](./RA7_7_ejercicios.md).

## Conceptos clave

- Un **controlador de recursos API** tiene cinco métodos, uno por operación CRUD: `index` (GET, listar), `store` (POST, crear), `show` (GET, ver uno), `update` (PUT o PATCH, modificar) y `destroy` (DELETE, borrar). No tiene `create` ni `edit`, porque una API no muestra formularios. `php artisan make:controller API/ClienteController --api --model=Cliente` los genera, y `Route::apiResource('clientes', …)` crea sus rutas.
- Un **API Resource** transforma un modelo en JSON y decide qué campos salen. `parent::toArray($request)` devuelve todas sus columnas, y se le añaden los campos calculados del [contrato](./contrato-api.md):
    - `new ClienteResource($cliente)` produce `{ "data": { … } }`;
    - `ClienteResource::collection($clientes->paginate())` produce `{ "data": [ … ], "links": { … }, "meta": { … } }`.
- **Códigos de respuesta:** un Resource devuelto desde `store` responde **201**; `destroy` responde **204** con `response()->noContent()`; un error de validación, **422** (lo hace el Form Request); una regla de negocio, **409**, con la `ReglaNegocioException` de [6.12](./RA6_12_transacciones.md).
- Al crear se devuelve `$modelo->refresh()`: sin él faltarían en la respuesta las columnas que no venían en la petición, como `codigo`.
- **Reutilizar los Form Request:** la referencia teórica lee el cuerpo con `json_decode($request->getContent(), true)` y lo pasa a `create()` sin validar. Aquí, `store(ClienteRequest $request)` valida igual que en la web y, si falla, responde **422** en JSON. Las reglas viven en un solo sitio, y `$request->validated()` devuelve solo los campos validados.
- **Modificación parcial:** en la API, `update` admite enviar solo lo que cambia, así que los obligatorios pasan a `sometimes`, `required`; en la web, el formulario envía todo y siguen siendo `required`. Lo decide un método común, `obligatorio()`, en una clase base de la que heredan todos los Request.
- **Nombres de la ruta:** la web usa `{id}` (`/clientes/update/{id}`) y la API, el modelo (`/clientes/{cliente}`). En un Request, `$this->route('cliente') ?? $this->route('id')` sirve para las dos.
- **Orden y paginación,** como en la referencia teórica: `index` lee `sort`, `order` y `per_page` de la petición. En [7.6](./RA7_6_busqueda.md) se pasará a un _helper_ común, y se corregirá un problema de seguridad que tiene esta versión.

## El ejemplo: clientes

El Resource:

```bash
php artisan make:resource ClienteResource
```

```php
namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClienteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'nombre_completo' => $this->nombre_completo,
        ]);
    }
}
```

Pruébalo en `tinker`:

```php
(new App\Http\Resources\ClienteResource(App\Models\Cliente::first()))->response()->getData(true);
```

La clase base de los Request, `app/Http/Requests/GestionRequest.php`:

```php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Base de los Request que comparten la web y la API. */
abstract class GestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // Los permisos se comprueban en el controlador (7.11)
    }

    /** En la web y al crear, obligatorio. Al modificar desde la API, solo si se envía. */
    protected function obligatorio(): array
    {
        return $this->esApi() && ! $this->isMethod('POST') ? ['sometimes', 'required'] : ['required'];
    }

    protected function esApi(): bool
    {
        return $this->is('api/*');
    }
}
```

`obligatorio()` devuelve un array y se usa con `...`: dentro de un array de reglas, cada elemento es **una** regla, y `'sometimes|required'` no funcionaría.

`ClienteRequest` (el de [6.6](./RA6_6_maestros.md)) pasa a heredar de `GestionRequest`. Su método `authorize()` sobra y se quita; `attributes()` se queda como estaba:

```php
namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class ClienteRequest extends GestionRequest
{
    public function rules(): array
    {
        return [
            'nombre' => [...$this->obligatorio(), 'string', 'max:255'],
            'apellidos' => ['nullable', 'string', 'max:255'],
            'nif' => ['nullable', 'string', 'max:20', Rule::unique('clientes')->ignore($this->route('cliente') ?? $this->route('id'))],
            'direccion' => [...$this->obligatorio(), 'string', 'max:255'],
            'cod_postal' => ['nullable', 'string', 'max:10'],
            'telefono' => [...$this->obligatorio(), 'string', 'max:20'],
        ];
    }
}
```

El controlador:

```bash
php artisan make:controller API/ClienteController --api --model=Cliente
```

```php
namespace App\Http\Controllers\API;

use App\Exceptions\ReglaNegocioException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ClienteRequest;
use App\Http\Resources\ClienteResource;
use App\Models\Cliente;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        return ClienteResource::collection(
            Cliente::orderBy($request->sort ?? 'id', $request->order ?? 'asc')
                ->paginate($request->per_page)
        );
    }

    public function store(ClienteRequest $request)
    {
        $cliente = Cliente::create($request->validated());

        return new ClienteResource($cliente->refresh());
    }

    public function show(Cliente $cliente)
    {
        return new ClienteResource($cliente);
    }

    public function update(ClienteRequest $request, Cliente $cliente)
    {
        $cliente->update($request->validated());

        return new ClienteResource($cliente);
    }

    public function destroy(Cliente $cliente)
    {
        if ($cliente->presupuestos()->exists()) {
            throw new ReglaNegocioException('El cliente tiene presupuestos y no se puede borrar.');
        }
        $cliente->delete();

        return response()->noContent();
    }
}
```

Y su ruta:

```php
// routes/api.php, dentro del grupo auth:sanctum de 7.2
use App\Http\Controllers\API;

Route::apiResource('clientes', API\ClienteController::class)->parameters(['clientes' => 'cliente']);
```

> **Aviso.** La autorización (`Gate::authorize()`) se añade en [7.11](./RA7_11_policies.md): mientras no existan las _Policies_, Laravel deniega cualquier comprobación y todas las rutas responderían 403.

### Recursos anidados

Un recurso que solo existe dentro de otro se anida con un punto: `apiResource('obras.ingresos', …)` crea `/obras/{obra}/ingresos/{ingreso}`, y cada método del controlador recibe primero el padre:

```php
public function index(Request $request, Obra $obra)
{
    return IngresoResource::collection($obra->ingresos()->paginate($request->per_page));
}
```

Con `->scoped()`, Laravel comprueba que el hijo pertenece al padre si encuentra la relación por el nombre del parámetro (`ingreso` → `$obra->ingresos()`). Si el nombre no coincide (`parteTrabajo` → `partesTrabajo`), se comprueba en el controlador: `abort_if($parte->obra_id !== $obra->id, 404)`. Los usarás en [7.7](./RA7_7_ejercicios.md).

## Ejercicios

1. **El Resource.** Crea `ClienteResource` y pruébalo en `tinker`.
2. **Los Request.** Crea `GestionRequest` y adapta `ClienteRequest`. Comprueba que el formulario web de clientes sigue validando igual.
3. **El controlador y su ruta.** Escribe `ClienteController` y su ruta, y prueba las cinco operaciones en _Swagger UI_ ([7.1](./RA7_1_swagger.md)), incluido el 409 al borrar un cliente con presupuestos.
4. **Investiga.** Responde en tu _pull request_:
    - Compara en `tinker` `App\Models\Cliente::first()->toArray()` con lo que devuelve su Resource. ¿Qué aporta el Resource?
    - Haz `PUT /api/v1/clientes/1` con solo `{ "telefono": "600000000" }`. ¿Qué responde? ¿Y el formulario web si dejas el nombre vacío? ¿Qué parte de `GestionRequest` marca la diferencia?
    - Quita `refresh()` en `store` y crea un cliente sin apellidos. ¿Qué campos faltan en la respuesta?
    - Crea con la API un cliente enviando `"codigo": "HACK999"`, y compáralo con lo que pasó en [7.3](./RA7_3_phpCrudApi.md). ¿Quién lo impide ahora?

## Comprueba tu solución automáticamente

```bash
cp /var/www/curso-laravel/docs/materiales/tests/bloque7/RA7_4_ClientesApiTest.php tests/Feature/
php artisan test --filter=RA7_4_
```

Resultado esperado: `Tests: 15 passed`.

## Git

Rama `RA7_4`. Commits: `refactor: Form Request comunes a la web y la API`, `feat: API de clientes`.

---

**Siguiente:** [7.5. _Middleware_ para adaptar la respuesta](./RA7_5_middleware.md)
<!-- {% endraw %} -->

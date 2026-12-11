# 7.6. Helper para la búsqueda

**Referencia teórica:** [Helper para la búsqueda](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/073_helperBusqueda.html) · [Laravel: Pagination](https://laravel.com/docs/13.x/pagination)

Un _frontend_ tiene un cuadro de búsqueda para filtrar los registros, pero la API todavía no usa ese parámetro. Primero se busca en `ClienteController`; después, como la misma búsqueda hará falta en todos los controladores, se lleva a un **_helper_** que aplique a todos los listados la búsqueda, el orden, la paginación y los filtros por igualdad.

## Conceptos clave

- **El parámetro.** Este proyecto busca con `search`. _React-Admin_ envía `q`, pero el middleware de [7.5](./RA7_5_middleware.md) ya lo traduce: es la ventaja de haberlo hecho así.
- **Agrupar los `orWhere`.** `orWhere` sueltos se mezclarían con cualquier otra condición de la consulta (`WHERE obra_id = 3 OR nombre LIKE …` devolvería registros de otras obras). Se meten en un `where(function ($q) { … })`, que los encierra entre paréntesis.
- **Búsqueda multipalabra:** se divide `search` en palabras; cada palabra se exige con `AND` y debe aparecer en **alguno** de los campos buscables (`OR`). Así, "Juan Pérez" encuentra a un cliente con `nombre = Juan` y `apellidos = Pérez López`.
- **El orden, solo por campos permitidos.** El `index()` de [7.4](./RA7_4_controladores.md) pasaba `sort` directamente a `orderBy()`. Cualquiera podía ordenar por una columna que no debe ver, o provocar un error 500 con una que no existe. El _helper_ lo comprueba contra una lista.
- `withQueryString()` conserva los parámetros en los enlaces de `links`.
- **El total filtrado.** El tercer ejercicio de la referencia teórica pide que `X-Total-Count` cuente solo los registros filtrados. Como el middleware de 7.5 lo toma de `meta.total`, que calcula el paginador sobre la consulta ya filtrada, sale así sin hacer nada más.

## Paso 1: buscar en `ClienteController`

Como en la referencia teórica, primero un `orWhere` por cada campo, recorriendo un array:

```php
public function index(Request $request)
{
    $query = Cliente::query();
    if ($request->filled('search')) {
        $query->where(function ($q) use ($request) {
            foreach (['codigo', 'nombre', 'apellidos', 'nif', 'telefono'] as $campo) {
                $q->orWhere($campo, 'like', "%{$request->search}%");
            }
        });
    }

    return ClienteResource::collection(
        $query->orderBy($request->sort ?? 'id', $request->order ?? 'asc')->paginate($request->per_page)
    );
}
```

## Paso 2: el _helper_

```php
namespace App\Helpers;

use Illuminate\Http\Request;

class FilterHelper
{
    public static function applyFilter($query, Request $request, array $buscables, array $filtros = [])
    {
        foreach ($filtros as $filtro) {
            if ($request->filled($filtro)) {
                $query->where($filtro, $request->input($filtro));
            }
        }

        if ($request->filled('search')) {
            foreach (preg_split('/\s+/', trim($request->search)) as $palabra) {
                $query->where(function ($q) use ($buscables, $palabra) {
                    foreach ($buscables as $campo) {
                        $q->orWhere($campo, 'like', "%{$palabra}%");
                    }
                });
            }
        }

        $permitidos = array_merge(['id', 'codigo', 'created_at'], $query->getModel()->getFillable());
        $sort = in_array($request->sort, $permitidos) ? $request->sort : 'id';

        return $query->orderBy($sort, $request->order === 'desc' ? 'desc' : 'asc')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();
    }
}
```

Los campos buscables se declaran en el modelo, y el controlador se queda en una línea:

```php
// Cliente
public const BUSCABLES = ['codigo', 'nombre', 'apellidos', 'nif', 'telefono'];

// ClienteController
public function index(Request $request)
{
    return ClienteResource::collection(FilterHelper::applyFilter(Cliente::query(), $request, Cliente::BUSCABLES));
}
```

La referencia teórica crea la consulta dentro del _helper_ a partir de `$modelclass`. Aquí se le pasa la consulta, porque en los recursos anidados la consulta de partida es la del padre: `FilterHelper::applyFilter($obra->ingresos(), …)`.

## Ejercicios

1. **La búsqueda en clientes.** Haz el paso 1 en el `index()` de `ClienteController` y pruébalo con `?search=`.
2. **El _helper_.** Refactoriza al _helper_ del paso 2, en `app/Helpers/FilterHelper.php`, con la constante `BUSCABLES` en `Cliente`. El resto de los controladores lo usarán desde el principio en [7.7](./RA7_7_ejercicios.md).
3. **También en la web.** Añade un buscador al listado web de clientes, con el mismo _helper_ y un `<x-campo name="search">` en un formulario `GET`.
4. **El total filtrado.** Pide `/api/v1/clientes?q=Juan` con la cabecera `X-Cliente: react-admin` y comprueba que `X-Total-Count` cuenta solo los clientes encontrados.
5. **Investiga.** Responde en tu _pull request_:
    - Pide `/api/v1/clientes?sort=password` antes y después del _helper_. ¿Qué pasaba en 7.4 si `sort` llegaba directamente a `orderBy()`?
    - Mira `links` en la respuesta con `?per_page=2&search=a`. ¿Qué conserva `withQueryString()`?
    - Quita el `where(function …)` que agrupa los `orWhere` y busca en los ingresos de una obra (en 7.7). ¿Qué registros aparecen?

## Comprueba tu solución automáticamente

```bash
cp /var/www/curso-laravel/docs/materiales/tests/bloque7/RA7_6_BusquedaTest.php tests/Feature/
php artisan test --filter=RA7_6_
```

Resultado esperado: `Tests: 6 passed`.

## Git

Rama `RA7_6`, commit `feat: búsqueda multipalabra, orden y paginación comunes`.

---

**Siguiente:** [7.7. Ejercicios de controladores de recursos](./RA7_7_ejercicios.md)

# 7.7. Ejercicios de controladores de recursos

**Referencia teórica:** [Ejercicios de controladores de recursos](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/074_ejerciciosControladoresRecursos.html)

La API tiene que responder a todas las peticiones de los recursos del [contrato](./contrato-api.md), no solo a las de clientes. Para cada uno, lo mismo que en [7.4](./RA7_4_controladores.md): su **Resource**, su **Form Request** compartido con la web y su **controlador**, cuyo `index()` usa el _helper_ de [7.6](./RA7_6_busqueda.md). Las tablas y los datos de prueba ya existen desde el Bloque 6.

## Ejercicios

1. **Los Resources.** Uno por modelo, con `parent::toArray()` y estos campos añadidos:

    Resource | Campos que se añaden
    -----|----
    `TrabajadorResource` | `nombre_completo`, `horas_totales`, `total_euros` ([6.13](./RA6_13_calculos.md))
    `FaltaResource` | `dias`
    `ProveedorResource`, `EspecialistaResource` | —
    `PresupuestoResource` | `anio`, `base_imponible`, `cuota_iva`, `total`, `proveedor_ids` y `especialista_ids` (arrays de ids, con `pluck('id')`)
    `LineaPresupuestoResource` | `total_linea`
    `ObraResource` | los indicadores de `ResumenFinanciero` ([6.13](./RA6_13_calculos.md)) con los nombres del contrato (`total`, `horas_totales`, `coste_moo`, `estado_pago`, `gastos_totales`, `beneficio`, `pendiente_cobro`, `margen_proyectado`, `porcentaje_cobrado`, `salud`) y `gasto_id`
    `GastoResource` | `horas_trabajadas`, `coste_moo`, `coste_hora`, `coste_proveedores`, `coste_especialistas`, `gastos`, `ingresos`, `beneficio_real`, `debe`, `estado`
    `IngresoResource` | `anio`, `total_ingresos` (todos los ingresos de su obra) y `debe`
    `ParteTrabajoResource` | `horas_totales`, `coste_total` y `lineas` (un Resource puede incluir otro: `LineaParteTrabajoResource::collection($this->lineas)`)
    `LineaParteTrabajoResource` | `coste_subtotal`, y la `fecha` y el `obra_id` de su parte
    `ParteProveedorResource`, `ParteEspecialistaResource` | —

    Las fechas salen con formato `Y-m-d`, gracias a los _casts_ de [6.2](./RA6_2_modelos.md).

2. **Los Request.** Todos los de la web pasan a heredar de `GestionRequest`, con `...$this->obligatorio()` donde decían `required`, y `$this->route('modelo') ?? $this->route('id')` donde usaban el id de la ruta. Además:

    | Request | Cambio para la API |
    |:--|:--|
    | `ObraRequest` | `descripcion`: obligatoria en la web, opcional en la API, como dice el contrato (`$this->esApi() ? 'nullable' : 'required'`). En `after()`: el cliente no se puede cambiar si la obra tiene presupuestos o ingresos de otro cliente (422 en `cliente_id`) |
    | `PresupuestoRequest`, `IngresoRequest`, `GastoRequest` | En `after()`, si el campo no llega (modificación parcial), compara con el valor del registro: `$this->input('cliente_id', $presupuesto?->cliente_id)` |
    | `LineaParteTrabajoRequest` (nuevo, solo API) | `trabajador_id`: obligatorio, `exists:trabajadores,id`; `horas`: obligatorio, `numeric`, `between:0,24`; `coste_hora`: `nullable`, `numeric`, `min:0` |
    | `LoteLineasRequest` (nuevo, solo API) | `trabajador_ids`: `required`, `array`, `min:1`, `'max:' . config('gestionobras.max_lineas_lote')`; `trabajador_ids.*`: `exists:trabajadores,id`, `distinct`; `horas`: `required`, `numeric`, `between:0,24` |

    Las rutas web siguen funcionando con los mismos Request: los tests del Bloque 6 deben pasar igual.

3. **Los campos buscables y los filtros.** Cada modelo declara su constante `BUSCABLES`, y cada `index` de la API usa el _helper_ con sus filtros:

    Modelo | `BUSCABLES` | Filtros
    -----|-----|----
    `Trabajador` | `codigo, nombre, apellido` | —
    `Proveedor` | `codigo, nombre` | —
    `Especialista` | `codigo, nombre, tipo` | —
    `Presupuesto` | `codigo, nombre_cliente` | `obra_id`, `cliente_id`, `estado`
    `Obra` | `codigo, descripcion` | `cliente_id`
    `Gasto` | `codigo, direccion_obra` | `obra_id`
    `Ingreso` | `codigo, nombre_obra, tipo` | —
    `Falta` | `motivo` | `tipo`
    `ParteTrabajo` | `descripcion` | —
    `ParteProveedor`, `ParteEspecialista` | `descripcion, documento` | `proveedor_id` o `especialista_id`, `estado_pago`

    En los recursos anidados, la consulta de partida es la del padre: `FilterHelper::applyFilter($obra->ingresos(), …)`. Añade también el buscador a los listados web de obras y presupuestos, como hiciste con clientes en 7.6.

4. **Los maestros.** `TrabajadorController`, `ProveedorController` y `EspecialistaController`, con la misma forma que `ClienteController`: su Request en `store` y `update`, y las reglas de borrado (**409**) del [contrato](./contrato-api.md#maestros). `->parameters(['trabajadores' => 'trabajador'])`: Laravel singulariza en inglés (`trabajadore`), así que conviene fijar los nombres de los parámetros.

5. **Presupuestos y obras.** Con `PresupuestoRequest`, `ObraRequest`, `GastoRequest` y `VincularPresupuestoRequest`.
    - `PresupuestoController`: `proveedor_ids` y `especialista_ids` se guardan con `sync`; el cliente debe ser el de su obra (**422** en `cliente_id`).
    - `ObraController`: crea y borra con `ObraService` ([6.12](./RA6_12_transacciones.md)). La regla del cliente ya la comprueba `ObraRequest`.
    - `GastoController`: solo `index`, `show` y `update` (`apiResource(...)->only([...])`). Crear o borrar responde **405**.

6. **Los recursos anidados.** Con su Request (`FaltaRequest`, `LineaPresupuestoRequest`, `IngresoRequest`, `ParteTrabajoRequest`, `ParteProveedorRequest`, `ParteEspecialistaRequest`, `LineaParteTrabajoRequest`), el padre en la URL, el `user_id` del usuario autenticado y un 404 si el hijo es de otro padre ([7.4](./RA7_4_controladores.md#recursos-anidados)):

    Recurso | Rutas
    -----|----
    `FaltaController` | `apiResource('trabajadores.faltas')->scoped()`
    `LineaPresupuestoController` | `apiResource('presupuestos.lineas')->scoped()`
    `IngresoController` | `apiResource('obras.ingresos')`
    `ParteTrabajoController` | `apiResource('obras.partes-trabajo')`; la cabecera y sus `lineas` se crean en una transacción
    `ParteProveedorController`, `ParteEspecialistaController` | `apiResource('obras.partes-proveedor')` y `apiResource('obras.partes-especialista')`
    `LineaParteTrabajoController` | `apiResource('partes-trabajo.lineas')->scoped()`

7. **Rutas extra.** Según el contrato:
    - Obras: `presupuestos-disponibles`, `vincular-presupuesto` y los participantes `trabajadores`, `proveedores` y `especialistas`.
    - `GET /trabajadores/{trabajador}/obras` y `/lineas-trabajo`, y `GET /proveedores/{proveedor}/obras` y `/especialistas/{especialista}/obras`.
    - Alta de líneas por lote: `POST /partes-trabajo/{parteTrabajo}/lineas/lote`. Añade la clave `max_lineas_lote` a `config/gestionobras.php`, valida con `LoteLineasRequest` y crea las líneas en una transacción. Para responder 201 con una colección: `LineaParteTrabajoResource::collection($lineas)->response()->setStatusCode(201)`.

8. **Estadísticas y calendario.** `GET /estadisticas` y `GET /calendario` con el formato del contrato. La lógica va en servicios (`App\Services\Estadisticas` y `App\Services\Calendario`), que reutilizará la web en el Bloque 9.

9. **Investiga.** Responde en tu _pull request_:
    - Compara en `tinker` `App\Models\Obra::first()->toArray()` con lo que devuelve su Resource. ¿Qué aporta el Resource?
    - Pide `/api/v1/obras/1/ingresos/7` con un ingreso de otra obra. ¿Quién responde 404: `scoped()` o tu código?
    - Pide `/api/v1/obras/1/ingresos` con la cabecera `X-Cliente: react-admin`. ¿De dónde sale `X-Total-Count`? ¿Cuánto valdría con el `$modelo::count()` de la referencia teórica?
    - Prueba cada ruta desde _Swagger UI_: ¿responde lo que dice la especificación?

## Comprueba tu solución automáticamente

```bash
cp /var/www/curso-laravel/docs/materiales/tests/bloque7/RA7_7_*.php tests/Feature/
php artisan test --filter=RA7_7_
```

Resultado esperado: `Tests: 96 passed`. `RA7_7_RecursosTest` comprueba los campos de cada Resource, y `RA7_7_ControladoresTest`, los 13 recursos: listar, ver, crear (201 con el registro completo), validar (422), modificar, borrar (204), el 404 con otro padre, la ficha de Gastos, las reglas de negocio (409), las rutas extra, el lote, las estadísticas, el calendario, la búsqueda y los filtros.

## Git

Rama `RA7_7`, con un commit por grupo: `feat: API Resources`, `refactor: Form Request de todos los recursos`, `feat: API de los maestros`, `feat: API de presupuestos y obras`, `feat: recursos anidados`, `feat: rutas extra`.

---

**Siguiente:** [7.8. Autenticación por _tokens_](./RA7_8_tokens.md)

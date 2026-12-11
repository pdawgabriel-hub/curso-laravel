# 7.13. Ejercicios de autorización

**Referencia teórica:** [Ejercicios de autorización](https://2daw-carlosiii.github.io/marcapersonalFP_REA/documentos/0613_Servidor/104_ejerciciosAutorizacion.html) · [Laravel: Authorization](https://laravel.com/docs/13.x/authorization)

Con los _Gates_ ([7.10](./RA7_10_gates.md)), las _Policies_ ([7.11](./RA7_11_policies.md)) y los roles ([7.12](./RA7_12_roles.md)), falta aplicar la tabla de permisos a todos los modelos, en la API y en la web.

## Tabla de permisos

| Recurso | Ver | Crear | Modificar | Borrar |
|---|---|---|---|---|
| Clientes, proveedores, especialistas, trabajadores | con rol | con rol | con rol | jefe |
| Presupuestos | con rol | con rol | con rol; aprobar o retirar la aprobación, solo jefe | jefe |
| Líneas de presupuesto | con rol | con rol | con rol | con rol |
| Obras | con rol | jefe | jefe | jefe |
| Partes, faltas | con rol | con rol | propietario o jefe | propietario o jefe |
| Líneas de parte | con rol | como su parte | como su parte | como su parte |
| Ingresos, ficha de Gastos, estadísticas | jefe | jefe (Gastos no se crean) | jefe | jefe (Gastos no se borran) |
| Observaciones, incidencias | si puede ver su registro | con rol, si puede ver su registro | — | propietario o jefe |
| Adjuntos | si puede ver su registro | si puede modificar su registro | — | si puede modificar su registro |

El administrador puede con todo (`Gate::before`). El calendario se ve con rol, pero a quien no es jefe no le aparecen los ingresos.

## Ejercicios

1. **Los maestros.** `TrabajadorPolicy`, `ProveedorPolicy` y `EspecialistaPolicy` heredan de `PolicyBase` sin más, como `ClientePolicy`. Autoriza sus controladores de la API.

2. **El resto de la tabla.** Crea una _Policy_ por modelo, y autoriza cada acción de su controlador:
    - `ObraPolicy`: `create` y `update`, solo jefe. `vincular-presupuesto` es modificar la obra.
    - `ParteTrabajoPolicy`, `ParteProveedorPolicy`, `ParteEspecialistaPolicy` y `FaltaPolicy`: `update` y `delete`, jefe o propietario (`esPropietario()`). Sustituye el _Gate_ `modificar-parte` de 7.10 por `Gate::authorize('update', $parteTrabajo)`, y borra el _Gate_.
    - `LineaParteTrabajoPolicy`: lo que diga la _Policy_ de su parte (`$user->can('update', $linea->parte)`). Crear una línea, o un lote, es modificar el parte.
    - `IngresoPolicy` y `GastoPolicy`: todo, solo jefe. Las estadísticas usan `viewAny` de `Gasto`.
    - `ObservacionPolicy`, `IncidenciaPolicy` y `ArchivoPolicy`, para las bitácoras y los adjuntos de [6.14](./RA6_14_bitacoras.md): `delete` de las notas, jefe o propietario; ver y borrar un adjunto, según su registro (`$user->can('view', $archivo->archivable)`). Sus rutas de la API llegan en [7.14](./RA7_14_ficheros.md).

3. **Aprobar.** Método `aprobar` en `PresupuestoPolicy`, solo jefe. En `store` y `update`, si el estado cambia a `aprobado` o deja de serlo, `Gate::authorize('aprobar', Presupuesto::class)`.

4. **El propietario.** Como en la referencia teórica, al crear un registro con propietario se asigna el usuario autenticado. En la API, igual que en la web de [6.9](./RA6_9_obras.md) y [6.11](./RA6_11_partes.md): `user_id` es siempre el usuario autenticado, y lo que venga en la petición se ignora. Inclúyelo en la respuesta de partes y faltas.

5. **Las pantallas.** Una regla que solo está en la API no protege nada: quien entra por la web pasaría igual. Añade `Gate::authorize()` a los controladores web, con las mismas _Policies_, y usa `@can` para mostrar solo los botones permitidos. A quien no es jefe no se le muestra Gastos en el menú ni la pestaña *Ingresos* en el detalle de la obra: quítala de `$pestanas` con `Arr::except(self::PESTANAS, 'ingresos')` cuando `Gate::denies('viewAny', Ingreso::class)`. Así, pedir `?pestana=ingresos` por URL muestra el resumen.

6. **El calendario.** `GET /calendario` omite los ingresos a quien no puede verlos.

7. **Investiga.** Responde en tu _pull request_:
    - ¿Dónde está mejor comprobar el permiso de aprobar: en la _Policy_, en el _Form Request_ o en la vista? ¿Por qué?
    - Entra como administrativa y pide por URL el detalle de una ficha de Gastos. ¿Qué pasa? ¿Y si quitas `Gate::authorize` y dejas solo el `@can`?
    - ¿Qué devuelve `$user->can('delete', $parte)` para el administrador? ¿Quién lo decide?
    - Compara los tests de este apartado con los de la referencia teórica. ¿Qué comprueban los dos para cada rol?

## Comprueba tu solución automáticamente

```bash
cp /var/www/curso-laravel/docs/materiales/tests/bloque7/RA7_13_*.php tests/Feature/
php artisan test --filter=RA7_13_
```

Resultado esperado: `Tests: 29 passed`. Comprueban la tabla de permisos entera en la API (maestros, presupuestos, obras, partes y sus líneas, faltas, ingresos, gastos y estadísticas) y en las pantallas.

## Git

Rama `RA7_13`. Commits: `feat: policies de todos los modelos`, `feat: autorización en las pantallas`.

---

**Siguiente:** [7.14. Manejo de ficheros en la API](./RA7_14_ficheros.md)

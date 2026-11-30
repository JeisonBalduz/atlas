# PLAN — Gestión de Usuarios, Explorador de Archivos y Estandarización de Estatus (ATLAS)

> Estado: **COMPLETADO** (todas las tareas implementadas).
> Reglas globales para TODA tarea:
> - **NO** escribir, generar ni ejecutar pruebas unitarias, tests ni scripts de testing. Verificar cambios PHP únicamente con `composer analyse` (PHPStan nivel 8).
> - **NO compilar, modificar ni alterar bajo ninguna circunstancia `resources/css/output.css` ni `resources/css/input.css`** (la fuente predeterminada es Inter y la configuración Tailwind debe permanecer intacta). Usar exclusivamente utilidades ya presentes en `resources/css/output.css`.
> - **NO** tocar `resources/views/layouts/app.blade.php`, `resources/views/layouts/header.blade.php` ni `resources/js/class/GestorDataTable.js`.
> - **NO** usar `Flight::` ni `$_ENV`/superglobales en controladores/servicios. Vistas = **BladeOne** (`resources/views/*.blade.php`), datos = **Eloquent** (`App\Model\...`).

---

## 1. Resumen de Auditoría Real

### 1.1 Infraestructura
| Elemento | Ruta real | Notas |
|---|---|---|
| Rutas web | `app/router/web.php` | Rutas protegidas con `->addMiddleware(SesionMiddleware::class)` (`/` y `/autenticacion` públicas) |
| Rutas API | `app/router/api.php` | Grupo `/api` con `SesionMiddleware` (`/api/autenticacion` pública) |
| Controlador base | `app/Controller/BaseController.php` | `renderVista()`, `jsonOk()`, `jsonError()`, `idPositivo()` |
| Inputs | `app/Http/LimpiarInputs.php` | `validar([...])`, `get()` |
| DI | `app/config/services.php` | Substitutions Dice: `CatalogosService`, `GestorDocumentos`, `BeneficiosService` compartidos |
| Middleware permisos | `app/Middleware/PermisosMidleware.php` | Existe; no se aplicará en estas tareas (se mantiene solo `SesionMiddleware`) |
| Tokens Tailwind | `resources/css/input.css` | `bg-marca` = `#052659`, escala `marca-10…950`. `output.css` NO se recompila |

### 1.2 Usuarios / Roles / Permisos (BD PostgreSQL `talento_humano`, verificado por `information_schema`)
| Tabla/Vista | Columnas | Datos |
|---|---|---|
| `usuarios` | usuario_id, rol_id, empleado_id, nombre_usuario, contrasena, pin?, estatus (smallint), intentos | 5 filas: `estatus 1 = 4`, `estatus 3 = 1` |
| `rol` | rol_id, rol | Administrador, Jefatura, Analista, Especialista, Empleado |
| `permisos` | permisos_id, permiso, descripcion? | 63 permisos |
| `rol_permiso` | rol_permiso_id, rol_id, permiso_id | Plantilla de permisos del rol |
| **`usuario_permisos`** | usuario_id, permiso_id (PK compuesta) | Ya existe. `fn_obtener_datos_usuario` (login) lee de aquí |
| `vw_usuarios` | usuario_id, nombre_usuario, estatus_texto, empleado_id, nombre_completo, correo, rol_id, rol | No trae cédula |

Código existente a reutilizar:
- `app/Controller/UsuariosController.php`: `render()`, `listar()`, `store()`, `update()`, `cambiarEstatus()`, `permisos()`, `actualizarPermisos()`.
- `app/Services/UsuariosService.php`: `resumenSeguridad()`, `opcionesRoles()`, `catalogoPermisosAgrupados()`, `listarUsuariosGestion()`, `crearUsuario()` (Argon2id vía `ManejadorClave::hash`), `listarRolesConDetalle()`.
- Modelos: `app/Model/Seguridad/{UsuariosModel,RolModel,PermisosModel,RolPermisoModel,UsuarioPermisosModel}.php`.
- Rutas: web `GET /usuarios`; API `GET/POST /api/usuarios`, `PUT /api/usuarios/@id`, `POST /api/usuarios/@id/estatus`, `GET/PUT /api/usuarios/@id/permisos`, `GET /api/roles`.
- JS: `resources/js/usuarios.js` (se reescribe al flujo modal); `resources/js/templates/tabla_usuarios.js` y `resources/views/usuarios.blade.php` se crean desde cero.

### 1.3 Empleados y Nomenclatura de `estatus_actual`
- `empleados`: `estatus_actual` (actualmente en BD: `1 = 536`, `0 = 517`, `3 = 1`).
- **Nomenclatura confirmada**:
  - `1`: Contratado (activo / completo).
  - `2`: Contratado con documentos pendientes (antes usaba `3`).
  - `3`: Registrado pero no contratado aún (sin contrato y notificación cargados).
  - `0`: Inactivo / Baja.
- Archivos auditados con `3` o `[1, 3]`: `RegistrarEmpleadoController.php`, `EditarEmpleadoController.php`, `RegistrarFamiliarController.php`, `RegistrosEmpleadosController.php`, `CatalogosService.php`, `editar_empleado.blade.php`, `registros_empleados.blade.php`, `tabla_empleados.js`.
- **Foto**: sin columna en BD; archivos en `app/storage/photos/{cedula}.webp`, servidos por `GET /photo/*` (`app/router/admin.php`).

### 1.4 Documentos
- Tabla `documentos`: `documentos_id`, `tipo_documento_id`, `persona_id`, `codigo`, `ruta`, `estatus_documento` (`Vigente` = 19 / `No vigente` = 1), `nombre_original`, `tamano`, `formato`, `fecha_subida`.
- Física: `app/storage/DocumentosInces/` (20 registros ↔ 20 archivos, 0 faltantes). Estructura de `GestorDocumentos::construirDestino()`:
  - `{NAC}{cedula}-E{empleado_id}/personales/{NN-tipo-slug}/{archivo}`
  - `{NAC}{cedula}-E{empleado_id}/familiares/{NAC}{cedula}-P{persona_id}/{NN-tipo-slug}/{archivo}`
- Ver/descargar seguro existente: `GET /documentos/@id` (inline) y `GET /documentos/@id?descargar=1` (attachment) en `RegistrosEmpleadosController::descargarDocumento` + `GestorDocumentos::rutaAbsoluta()`.
- Menú lateral (`resources/views/layouts/menu_lateral.blade.php` L281-282): enlace **Archivos** con `href="#"`.

### 1.5 Componentes de referencia obligatorios
- **Select de empleados**: `registrar_familiar.blade.php` L50-61 (`@component('components.select', ... 'remoteUrl' => '/api/select/empleados?incluir_pendientes=1')`) + `registrar_familiar.js` L307.
- **Filtro segmentado**: `registro_ausencia.blade.php` L262-268 + `registro_ausencia.js` L455-467 (`inline-flex rounded-xl border border-slate-200 bg-white p-1`, botón activo `bg-marca text-white`).
- **Cards bento**: `roles_permisos.blade.php` L31-86 (`bg-zinc-950 border-zinc-900 rounded-3xl`).
- **Tabla y columnas**: `components/contenedor_tabla.blade.php`, `GestorDataTable.js`, `templates/tabla_roles.js` (`crearBadge`, `crearBotonAccion`, `crearGrupoBotones`).
- **Modales**: `components/modal.blade.php` + `Modal.js`; confirmación rojo/verde en `registro_beneficios.blade.php` L307-348 + `registro_beneficios.js` L338-415.
- **Alertas/HTTP/Iconos**: `alerta.js`, `toast.js`, `Solicitud.js`, Lucide (`data-lucide`).

---

## 2. Decisiones Confirmadas

1. **Archivos base de Usuarios**: Crear `resources/views/usuarios.blade.php` y `resources/js/templates/tabla_usuarios.js`; reescribir `resources/js/usuarios.js` al flujo con modales.
2. **Permisos personalizados al crear usuario**: Solo se permite **desmarcar** permisos dentro de los que ya pertenecen al rol seleccionado (no añadir permisos de fuera del rol).
3. **Definición de "Desactivados"**: Únicamente `estatus = 0` (`resumenSeguridad()['inactivos']` y filtro `Desactivado` en tabla).
4. **Select de empleados al crear usuario**: Añadir parámetro `sin_usuario=1` a `GET /api/select/empleados`.
5. **Rutas y clases de Archivos**: Web `GET /archivos` (enlazado en menú lateral), API `GET /api/archivos/raices` y `GET /api/archivos/empleado/@id`; crear `App\Controller\ArchivosController` y `App\Services\ExploradorArchivosService`.
6. **Foto del trabajador**: Buscar `{cedula}.webp` por defecto en `app/storage/photos`, dejando los demás formatos (`jpg`, `jpeg`, `png`) como opción comentada.
7. **Modo "Todos" en Archivos y `estatus_actual`**:
   - Mostrar **todos los empleados** en modo "Todos" aunque aún no tengan documentos cargados. Mostrar también documentos `No vigente` con badge indicador.
   - Estandarizar `empleados.estatus_actual` en todo el proyecto: `1` = Contratado, `2` = Contratado con documentos pendientes (reemplaza el antiguo `3` en registros y filtros `[1, 2]`), `3` = Registrado sin contratar aún, `0` = Inactivo.
   - *Nota de datos existentes:* Hay 1 empleado en BD actualmente con `estatus_actual = 3`; si corresponde a documentos pendientes, actualizarlo manualmente en BD a `2` (`UPDATE empleados SET estatus_actual = 2 WHERE estatus_actual = 3;`).
8. **Permisos de rutas y validación**: Mantener solo `SesionMiddleware` (sin `PermisosMidleware` ni permisos nuevos aún). Validar cambios PHP solo con `composer analyse` (sin tests).

---

## 3. Plan Maestro Paso a Paso

### Fase 0 — Estandarización de `estatus_actual` (1 / 2 / 3 / 0)

#### Tarea 00A — Actualizar registro y auto-activación de empleados (`estatus_actual = 2`)
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Registrar nuevos empleados con `estatus_actual = 2` (contratado con documentos pendientes) y activar a `1` desde `2` al completar recaudos obligatorios.
- **Archivos de referencia a leer antes de editar:** `app/Controller/RegistrarEmpleadoController.php`, `app/Controller/EditarEmpleadoController.php`.
- **Archivos a modificar:** `app/Controller/RegistrarEmpleadoController.php`, `app/Controller/EditarEmpleadoController.php`.
- **Especificación técnica:**
  - En `RegistrarEmpleadoController::store()`: cambiar `'estatus_actual' => 3` por `'estatus_actual' => 2` al crear el registro (L200) y en el arreglo `$resultado` (L259). Actualizar el mensaje de respuesta si dice "Pendiente" a `'Trabajador registrado con documentos pendientes (estatus 2). Complete sus documentos en la vista de edición.'` (o mantener coherencia).
  - En `EditarEmpleadoController::update()`: cambiar `(int) $empleado->estatus_actual === 3` por `(int) $empleado->estatus_actual === 2` en la condición de activación automática (L377).
- **Restricciones:** No tocar validaciones de campos ni subida de documentos. Sin tests.
- **Criterio de terminado:**
  - [x] `RegistrarEmpleadoController::store()` guarda `estatus_actual = 2`.
  - [x] `EditarEmpleadoController::update()` promueve de `2` a `1` cuando `recaudosObligatoriosCompletosEmpleado()` es true.
  - [x] `composer analyse` sin errores nuevos.

```text
Tarea 00A de PLAN_USUARIOS_Y_ARCHIVOS.md (proyecto c:\laragon\www\atlas).
Lee primero: AGENTS.md, app/Controller/RegistrarEmpleadoController.php (líneas 190-270), app/Controller/EditarEmpleadoController.php (líneas 340-405).
Edita SOLO: app/Controller/RegistrarEmpleadoController.php y app/Controller/EditarEmpleadoController.php.
1) En RegistrarEmpleadoController::store(): cambia 'estatus_actual' => 3 por 'estatus_actual' => 2 tanto al crear EmpleadosModel como en el array de retorno.
2) En EditarEmpleadoController::update(): cambia (int) $empleado->estatus_actual === 3 por (int) $empleado->estatus_actual === 2 en la activación automática al completar recaudos.
PROHIBIDO: crear tests o scripts de prueba, tocar otros archivos o métodos.
Ejecuta `composer analyse` y corrige solo errores introducidos por ti.
Al terminar marca [x] los checkboxes de la Tarea 00A en PLAN_USUARIOS_Y_ARCHIVOS.md.
```

#### Tarea 00B — Actualizar consultas y selects de empleados (`[1, 2]`)
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Cambiar los filtros `[1, 3]` y bandera `pendiente` a `[1, 2]` y `=== 2` en controladores y servicios.
- **Archivos de referencia a leer antes de editar:** `app/Services/CatalogosService.php`, `app/Controller/RegistrarFamiliarController.php`, `app/Controller/RegistrosEmpleadosController.php`.
- **Archivos a modificar:** `app/Services/CatalogosService.php`, `app/Controller/RegistrarFamiliarController.php`, `app/Controller/RegistrosEmpleadosController.php`.
- **Especificación técnica:**
  - En `CatalogosService::buscarEmpleadosActivosParaSelect()` (L523): cambiar `$incluirPendientes ? [1, 3] : [1]` por `$incluirPendientes ? [1, 2] : [1]`.
  - En `RegistrarFamiliarController::render()` (L45): cambiar `->whereIn('estatus_actual', [1, 3])` por `->whereIn('estatus_actual', [1, 2])`.
  - En `RegistrosEmpleadosController::datatable()` (L251): cambiar `'pendiente' => (int) $empleado->estatus_actual === 3` por `'pendiente' => (int) $empleado->estatus_actual === 2`.
- **Restricciones:** No cambiar firmas ni otros métodos. Sin tests.
- **Criterio de terminado:**
  - [x] Ninguna consulta sigue usando `[1, 3]` para incluir empleados con documentos pendientes.
  - [x] `composer analyse` OK.

```text
Tarea 00B de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee primero: AGENTS.md, app/Services/CatalogosService.php (líneas 515-535), app/Controller/RegistrarFamiliarController.php (líneas 35-55), app/Controller/RegistrosEmpleadosController.php (líneas 245-260).
Edita SOLO esas tres líneas:
- CatalogosService::buscarEmpleadosActivosParaSelect(): usa [1, 2] en lugar de [1, 3].
- RegistrarFamiliarController::render(): usa [1, 2] en lugar de [1, 3].
- RegistrosEmpleadosController::datatable(): 'pendiente' => (int) $empleado->estatus_actual === 2.
PROHIBIDO: tests, tocar otros métodos o archivos. Ejecuta `composer analyse`. Marca [x] los checkboxes de la Tarea 00B.
```

#### Tarea 00C — Actualizar vistas y tabla JS de empleados (`2` pendiente / `3` sin contratar)
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Alinear etiquetas, opciones de filtro y badges de `estatus_actual` en las vistas y template de empleados.
- **Archivos de referencia a leer antes de editar:** `resources/views/editar_empleado.blade.php`, `resources/views/registros_empleados.blade.php`, `resources/js/templates/tabla_empleados.js`.
- **Archivos a modificar:** `resources/views/editar_empleado.blade.php`, `resources/views/registros_empleados.blade.php`, `resources/js/templates/tabla_empleados.js`.
- **Especificación técnica:**
  - En `editar_empleado.blade.php`:
    - Header badge (L98-104): `=== 2` → `Pendiente de Documentos`, `=== 3` → `Sin Contratar`, `=== 1` → `Activo en Nómina`, `else` → `Inactivo`.
    - Select `estatus_actual` (L339): `'options' => ['1' => 'Activo / Contratado (1)', '2' => 'Pendiente de documentos (2)', '3' => 'Registrado sin contratar (3)', '0' => 'Inactivo (0)']`.
  - En `registros_empleados.blade.php` (L121-126): `'options' => ['todos' => 'Todos los estados', '1' => 'Solo activos (1)', '2' => 'Docs. pendientes (2)', '3' => 'Sin contratar (3)', '0' => 'Solo inactivos (0)']`.
  - En `resources/js/templates/tabla_empleados.js`:
    - `renderEstatus`, `renderAcciones` y `renderAccionesDropdown`: cambiar `Number(fila.estatus_actual) === 3` por `Number(fila.estatus_actual) === 2`. Además, en `renderEstatus`, si `Number(fila.estatus_actual) === 3` devolver `crearBadge('Sin contratar', 'neutro')`.
- **Restricciones:** No recompilar ni modificar CSS. Sin tests.
- **Criterio de terminado:**
  - [x] `editar_empleado.blade.php`, `registros_empleados.blade.php` y `tabla_empleados.js` usan `2` para documentos pendientes y `3` para sin contratar.

```text
Tarea 00C de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee primero: resources/views/editar_empleado.blade.php (líneas 90-110 y 330-345), resources/views/registros_empleados.blade.php (líneas 115-130), resources/js/templates/tabla_empleados.js (líneas 35-120).
Edita SOLO esos tres archivos según la especificación de la Tarea 00C:
- editar_empleado.blade.php: badge (2=Pendiente de Documentos, 3=Sin Contratar, 1=Activo en Nómina, else=Inactivo) y options ['1'=>'Activo / Contratado (1)', '2'=>'Pendiente de documentos (2)', '3'=>'Registrado sin contratar (3)', '0'=>'Inactivo (0)'].
- registros_empleados.blade.php: filtro opciones ['todos'=>'Todos los estados','1'=>'Solo activos (1)','2'=>'Docs. pendientes (2)','3'=>'Sin contratar (3)','0'=>'Solo inactivos (0)'].
- tabla_empleados.js: reemplaza === 3 por === 2 en renderEstatus, renderAcciones y renderAccionesDropdown; en renderEstatus agrega badge 'Sin contratar' ('neutro') cuando sea === 3.
PROHIBIDO: tests, tocar CSS. Marca [x] los checkboxes de la Tarea 00C.
```

---

### Fase 1 — Backend Usuarios

#### Tarea 01 — Aceptar permisos del rol personalizados al crear usuario (servicio)
- **Complejidad sugerida:** `[Neon/Sonnet]`
- **Objetivo único:** Que `UsuariosService::crearUsuario()` acepte `permiso_ids` opcionales, limitándolos estrictamente a los permisos que pertenecen al rol asignado.
- **Archivos de referencia a leer antes de editar:** `app/Services/UsuariosService.php` (métodos `crearUsuario`, `actualizarPermisosUsuario`).
- **Archivos a modificar:** `app/Services/UsuariosService.php`.
- **Especificación técnica:**
  - Firma: `crearUsuario(int $empleadoId, int $rolId, string $nombreUsuario, string $clavePlana, ?int $pin = null, ?array $permisoIds = null): UsuariosModel` (`@param list<int>|null $permisoIds`).
  - Obtener `$permisosDelRol = RolPermisoModel::query()->where('rol_id', $rolId)->pluck('permiso_id')->map(static fn ($id): int => (int) $id)->all();`.
  - Si `$permisoIds === null` → usar `$permisosDelRol` (comportamiento actual).
  - Si `$permisoIds !== null` → intersectar `array_values(array_unique($permisoIds))` con `$permisosDelRol` usando `array_values(array_intersect($permisosDelRol, $permisoIds))`. Si el resultado queda vacío → lanzar `InvalidArgumentException('Debe mantener al menos un permiso habilitado para el usuario.', 422)` **antes** de abrir la transacción.
  - En la transacción: `$creado->permisos()->sync($permisosAsignar);`.
- **Restricciones:** No permitir insertar permisos ajenos al rol. No cambiar hash ni otras validaciones. Sin tests.
- **Criterio de terminado:**
  - [x] Firma compatible con llamadas existentes (`?array $permisoIds = null`).
  - [x] Solo permite desmarcar permisos del rol (cualquier ID fuera del rol es descartado).
  - [x] `composer analyse` OK.

```text
Tarea 01 de PLAN_USUARIOS_Y_ARCHIVOS.md (proyecto c:\laragon\www\atlas).
Lee primero: AGENTS.md, app/Services/UsuariosService.php (métodos crearUsuario y actualizarPermisosUsuario).
Edita SOLO: app/Services/UsuariosService.php.
En crearUsuario() añade un 6to parámetro opcional `?array $permisoIds = null` (PHPDoc `@param list<int>|null $permisoIds`).
Obtén los IDs permitidos del rol desde RolPermisoModel. Si $permisoIds === null, sincroniza todos los del rol (igual que hoy). Si $permisoIds es array, quédate únicamente con la intersección entre $permisosDelRol y array_unique($permisoIds); si queda vacío lanza InvalidArgumentException('Debe mantener al menos un permiso habilitado para el usuario.', 422) antes de la transacción. Dentro de la transacción ejecuta $creado->permisos()->sync($permisosAsignar).
PROHIBIDO: crear tests o scripts de prueba, tocar otros archivos o métodos.
Ejecuta `composer analyse` y corrige solo errores introducidos por ti.
Al terminar marca [x] los checkboxes de la Tarea 01 en PLAN_USUARIOS_Y_ARCHIVOS.md.
```

#### Tarea 02 — Leer `permiso_ids` en `UsuariosController::store`
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Pasar `permiso_ids` del payload JSON al servicio al crear un usuario.
- **Archivos de referencia a leer antes de editar:** `app/Controller/AGENTS.md`, `app/Controller/UsuariosController.php` (`store` y `actualizarPermisos`).
- **Archivos a modificar:** `app/Controller/UsuariosController.php`.
- **Especificación técnica:**
  - Entrada `POST /api/usuarios`: `{ empleado_id:int, nombre_usuario:string, contrasena:string, rol_id:int, pin?:int|null, permiso_ids?: int[] }`.
  - Leer `$datos = $this->app->request()->data->getData();`. Si `array_key_exists('permiso_ids', $datos) && is_array($datos['permiso_ids'])`, filtrar enteros positivos a `$permisoIds` (`list<int>`); si no se envía la clave `permiso_ids`, dejar `$permisoIds = null`.
  - Pasar `$permisoIds` como 6.º argumento a `$this->usuariosService->crearUsuario(...)`.
  - Salida sin cambios: `201 {ok:true, message, data:{usuario_id}}`.
- **Restricciones:** No tocar otros métodos ni rutas. Sin tests.
- **Criterio de terminado:**
  - [x] `permiso_ids` ausente → `null`.
  - [x] `permiso_ids` presente (incluso vacío `[]`) → se pasa array de enteros positivos al servicio.
  - [x] `composer analyse` OK.

```text
Tarea 02 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee primero: AGENTS.md, app/Controller/AGENTS.md, app/Controller/UsuariosController.php, app/Services/UsuariosService.php (firma crearUsuario).
Edita SOLO: app/Controller/UsuariosController.php, método store().
Lee `$datos = $this->app->request()->data->getData();`: si existe la clave `permiso_ids` y es array, normaliza enteros positivos a `$permisoIds` (como en actualizarPermisos()); si no existe, `$permisoIds = null`. Pásalo como 6to argumento a crearUsuario().
PROHIBIDO: tests, scripts de prueba, Flight::, superglobales, tocar otros métodos/archivos.
Ejecuta `composer analyse`. Al terminar marca [x] los checkboxes de la Tarea 02 en el plan.
```

#### Tarea 03 — Listado de usuarios optimizado con cédula y estatus exacto (sin N+1)
- **Complejidad sugerida:** `[Neon/Sonnet]`
- **Objetivo único:** Reescribir `UsuariosService::listarUsuariosGestion()` en máximo 2 consultas SQL, incluyendo cédula y estatus coherente (`0 = Desactivado`).
- **Archivos de referencia a leer antes de editar:** `app/Services/UsuariosService.php`, `app/Services/CatalogosService.php` (`buscarEmpleadosActivosParaSelect` y `formatearNombre`).
- **Archivos a modificar:** `app/Services/UsuariosService.php`.
- **Especificación técnica:**
  - Consulta única principal: `UsuariosModel::query()->join('empleados','empleados.empleado_id','=','usuarios.empleado_id')->join('personas','personas.persona_id','=','empleados.persona_id')->leftJoin('rol','rol.rol_id','=','usuarios.rol_id')->select([...])->orderByDesc('usuarios.usuario_id')->toBase()->get()` (sin límite 300).
  - Conteo de permisos: mantener el `DB::table('usuario_permisos')->selectRaw('usuario_id, COUNT(*) AS total')->groupBy('usuario_id')->get()`.
  - Por fila devolver: `usuario_id, empleado_id, rol_id, rol, nombre_usuario, nombre_completo, cedula ("V-12345678"), cedula_numero, correo, estatus, activo (estatus === 1), estatus_texto (1 → 'Activo', 0 → 'Desactivado', otro → 'Desconocido'), total_permisos`.
- **Restricciones:** No modificar `listarUsuarios()` ni otros métodos. Sin tests.
- **Criterio de terminado:**
  - [x] Máximo 2 consultas SQL (cero N+1).
  - [x] Incluye `cedula` formateada y `estatus_texto = 'Desactivado'` únicamente cuando `estatus === 0`.
  - [x] `composer analyse` OK.

```text
Tarea 03 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee primero: AGENTS.md, app/Services/UsuariosService.php, app/Services/CatalogosService.php (buscarEmpleadosActivosParaSelect y formatearNombre).
Edita SOLO el método listarUsuariosGestion() de app/Services/UsuariosService.php.
Usa una sola query con join empleados, join personas, leftJoin rol (toBase()->get()), sin límite, orden usuarios.usuario_id desc, más el conteo agrupado de usuario_permisos existente.
Devuelve por fila: usuario_id, empleado_id, rol_id, rol, nombre_usuario, nombre_completo, cedula ("NAC-cedula"), cedula_numero, correo, estatus, activo (estatus===1), estatus_texto (1=>'Activo', 0=>'Desactivado', otro=>'Desconocido'), total_permisos.
PROHIBIDO: tests, tocar otros métodos/archivos. Ejecuta `composer analyse`. Marca [x] los checkboxes de la Tarea 03.
```

#### Tarea 04 — Contador de desactivados exacto (`estatus = 0`)
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Hacer que `resumenSeguridad()['inactivos']` cuente únicamente `estatus = 0`.
- **Archivos de referencia a leer antes de editar:** `app/Services/UsuariosService.php` (`resumenSeguridad`).
- **Archivos a modificar:** `app/Services/UsuariosService.php`.
- **Especificación técnica:** En `resumenSeguridad()`, cambiar `->where('estatus', '!=', 1)->count()` por `->where('estatus', 0)->count()`. No renombrar ninguna clave del array retornado.
- **Restricciones:** Solo esa línea. Sin tests.
- **Criterio de terminado:**
  - [x] Clave `inactivos` cuenta estrictamente `estatus = 0`.
  - [x] `composer analyse` OK.

```text
Tarea 04 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: app/Services/UsuariosService.php (método resumenSeguridad).
Edita SOLO la línea de 'inactivos' en resumenSeguridad() para usar `where('estatus', 0)->count()` en vez de `where('estatus', '!=', 1)->count()`. No renombres claves.
PROHIBIDO: tests u otros cambios. Ejecuta `composer analyse`. Marca [x] los checkboxes de la Tarea 04.
```

#### Tarea 05 — Filtro `sin_usuario` en select remoto de empleados
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Permitir excluir empleados que ya tienen cuenta de usuario registrada cuando se pase `?sin_usuario=1`.
- **Archivos de referencia a leer antes de editar:** `app/Controller/RegistrosEmpleadosController.php` (`buscarParaSelect`), `app/Services/CatalogosService.php` (`buscarEmpleadosActivosParaSelect`).
- **Archivos a modificar:** `app/Services/CatalogosService.php`, `app/Controller/RegistrosEmpleadosController.php`.
- **Especificación técnica:**
  - En `CatalogosService::buscarEmpleadosActivosParaSelect`: añadir último parámetro `bool $sinUsuario = false`. Si `$sinUsuario` es true, aplicar al `$baseQuery`:
    `->whereNotExists(static function (QueryBuilder $q): void { $q->selectRaw('1')->from('usuarios')->whereColumn('usuarios.empleado_id', 'empleados.empleado_id'); })`.
  - En `RegistrosEmpleadosController::buscarParaSelect`: leer `$sinUsuario = in_array((string) ($query['sin_usuario'] ?? ''), ['1', 'true'], true);` y pasarlo como 4.º argumento.
- **Restricciones:** Valor por defecto `false` no afecta a las demás vistas. Sin tests.
- **Criterio de terminado:**
  - [x] Sin `sin_usuario`, resultados idénticos a antes.
  - [x] Con `sin_usuario=1`, excluye empleados presentes en `usuarios`.
  - [x] `composer analyse` OK.

```text
Tarea 05 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: AGENTS.md, app/Controller/RegistrosEmpleadosController.php (buscarParaSelect), app/Services/CatalogosService.php (buscarEmpleadosActivosParaSelect).
Edita SOLO esos dos métodos: añade `bool $sinUsuario = false` al servicio (whereNotExists sobre usuarios.empleado_id = empleados.empleado_id) y léelo en el controlador desde el query param `sin_usuario` ('1' o 'true'), igual que incluir_pendientes.
PROHIBIDO: tests, cambiar otros métodos. Ejecuta `composer analyse`. Marca [x] los checkboxes de la Tarea 05.
```

---

### Fase 2 — Vista y JS Usuarios

> Nota de Tailwind: Todas las clases listadas en esta fase han sido verificadas en `resources/css/output.css`.

#### Tarea 06 — Crear `usuarios.blade.php` con las 3 cards superiores
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Crear el esqueleto de la vista `usuarios.blade.php` con las 3 cards bento superiores.
- **Archivos de referencia a leer antes de editar:** `resources/views/roles_permisos.blade.php` (L1-87), `app/Controller/UsuariosController.php` (`render`).
- **Archivos a crear:** `resources/views/usuarios.blade.php`.
- **Especificación técnica:**
  - Estructura idéntica a `roles_permisos.blade.php`: `@extends('layouts.app')`, `@section('titulo', 'Gestión de Usuarios')`, `@push('styles') @include('components.datatables_assets') @endpush`, mismo `main_class`, `menu_lateral`, `header`.
  - `@php $resSeg = $resumen_seguridad ?? ['total_usuarios' => 0, 'activos' => 0, 'inactivos' => 0, 'total_roles' => 0, 'total_permisos' => 0]; @endphp`.
  - Grid: `<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">`.
  - **Card 1 (Hero oscura)**: `<header class="col-span-full lg:col-span-6 rounded-3xl border border-zinc-900 bg-zinc-950 p-6 sm:p-7 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between gap-4">` con chip `shield-check` ("Seguridad del Sistema"), `<h1>` "Gestión de Usuarios", párrafo de bienvenida al módulo, y botón `id="btn-crear-usuario"` (`bg-marca hover:bg-marca-500 text-white rounded-xl px-5 py-2.5 text-sm font-medium ...`) con icono `user-plus` y texto **"Crear"**.
  - **Card 2 (Total creados)**: `<article class="col-span-full sm:col-span-6 lg:col-span-3 rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">` con etiqueta "Usuarios Creados", icono `users` (`rounded-2xl bg-marca-50 border border-marca-200 text-marca-800`), contador `<p id="resumen-usuarios-totales" class="text-4xl font-bold tracking-tight text-zinc-900">{{ $resSeg['total_usuarios'] ?? 0 }}</p>`.
  - **Card 3 (Desactivados)**: `<article class="col-span-full sm:col-span-6 lg:col-span-3 rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">` con etiqueta "Usuarios Desactivados", icono `user-x` (`rounded-2xl bg-red-50 border border-red-200 text-red-800`), contador `<p id="resumen-usuarios-desactivados" class="text-4xl font-bold tracking-tight text-zinc-900">{{ $resSeg['inactivos'] ?? 0 }}</p>`.
  - Marcadores `{{-- TABLA (Tarea 07) --}}` y `{{-- MODALES (Tareas 08-09) --}}`, script `<script type="module" src="/js/usuarios.js"></script>`.
- **Restricciones:** No tocar layouts, controlador ni CSS. Sin tests.
- **Criterio de terminado:**
  - [x] `/usuarios` renderiza las 3 cards sin errores.
  - [x] Clases existen en `output.css`.

```text
Tarea 06 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee primero: resources/views/roles_permisos.blade.php (líneas 1-87) y app/Controller/UsuariosController.php (render).
Crea SOLO resources/views/usuarios.blade.php imitando roles_permisos.blade.php:
- 3 cards en grid `md:grid-cols-12`: Card 1 oscura (`bg-zinc-950`, bienvenida + botón `id="btn-crear-usuario"` `bg-marca` texto "Crear" icono `user-plus`); Card 2 blanca ("Usuarios Creados", `id="resumen-usuarios-totales"` con `$resSeg['total_usuarios']`); Card 3 blanca ("Usuarios Desactivados", `id="resumen-usuarios-desactivados"` con `$resSeg['inactivos']`, icono `user-x` en caja `bg-red-50 border-red-200 text-red-800`).
- Incluye `datatables_assets` en `@push('styles')` y `/js/usuarios.js` en `@push('scripts')`.
- Deja comentarios `{{-- TABLA (Tarea 07) --}}` y `{{-- MODALES (Tareas 08-09) --}}`.
PROHIBIDO: tests, tocar layouts, modificar CSS. Marca [x] los checkboxes de la Tarea 06.
```

#### Tarea 07 — Tabla de usuarios con búsqueda y filtro segmentado
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Insertar en `usuarios.blade.php` el contenedor de tabla con buscador y botones segmentados.
- **Archivos de referencia a leer antes de editar:** `resources/views/registro_ausencia.blade.php` (L255-285), `resources/views/components/contenedor_tabla.blade.php`, `resources/views/usuarios.blade.php`.
- **Archivos a modificar:** `resources/views/usuarios.blade.php`.
- **Especificación técnica:**
  - `@component('components.contenedor_tabla', ['colSpan' => 'col-span-full', 'idTitulo' => 'titulo-tabla-usuarios', 'icono' => 'users', 'titulo' => 'Usuarios del Sistema', 'subtitulo' => 'Busca por trabajador, cédula o usuario y filtra por estado.'])`.
  - `@slot('filtros')`: `<div class="flex flex-col sm:flex-row sm:items-center gap-3">` con:
    - `<input id="buscar-usuarios" type="search" placeholder="Buscar por trabajador, cédula o usuario..." class="w-full sm:w-64 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-zinc-900 outline-none focus:border-black" />`
    - `<div class="inline-flex rounded-xl border border-slate-200 bg-white p-1" role="group" aria-label="Filtrar por estado">` con botones `.btn-filtro-usuario`:
      - `data-filtro-estado="todos"` (activo por defecto: `rounded-lg bg-marca px-3 py-1.5 text-xs font-medium text-white transition-all cursor-pointer`) → **Todos**
      - `data-filtro-estado="Activo"` (`rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-500 transition-all hover:text-zinc-900 cursor-pointer`) → **Activos**
      - `data-filtro-estado="Desactivado"` (`rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-500 transition-all hover:text-zinc-900 cursor-pointer`) → **Desactivados**
  - `<table id="tabla-usuarios" class="w-full text-sm text-left">` con `<thead>`: Cédula · Trabajador · Usuario · Rol · Estado (center) · Permisos (center) · Acciones (right).
- **Restricciones:** Solo clases presentes en `output.css` (`sm:w-64`, `sm:items-center`, etc.). Sin tests.
- **Criterio de terminado:**
  - [x] 7 columnas en orden (columna Estado = índice `4`).
  - [x] Botón "Todos" activo por defecto con `bg-marca`.

```text
Tarea 07 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: resources/views/registro_ausencia.blade.php (líneas 255-285), resources/views/components/contenedor_tabla.blade.php, resources/views/usuarios.blade.php.
Edita SOLO resources/views/usuarios.blade.php en `{{-- TABLA (Tarea 07) --}}`:
Inserta `@component('components.contenedor_tabla')` (colSpan `col-span-full`, idTitulo `titulo-tabla-usuarios`, icono `users`) con `@slot('filtros')` incluyendo `input#buscar-usuarios` (`w-full sm:w-64`) y el grupo segmentado `.btn-filtro-usuario` (`data-filtro-estado` = `todos` / `Activo` / `Desactivado` con textos Todos, Activos, Desactivados; Todos activo con `bg-marca text-white`).
Tabla `id="tabla-usuarios"` con `thead`: Cédula, Trabajador, Usuario, Rol, Estado, Permisos, Acciones.
PROHIBIDO: tests, tocar CSS u otros archivos. Marca [x] los checkboxes de la Tarea 07.
```

#### Tarea 08 — Modal 1 "Crear usuario" y modales auxiliares (markup)
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Añadir el Modal 1 (`xl`) con el formulario + contenedor dinámico de permisos del rol, más los modales de edición/permisos/estatus usados por `usuarios.js`.
- **Archivos de referencia a leer antes de editar:** `resources/views/registro_beneficios.blade.php` (L269-305), `resources/views/registrar_familiar.blade.php` (L50-61), `resources/views/roles_permisos.blade.php` (L121-128), `resources/views/components/{modal,input,select,alerta_formulario}.blade.php`.
- **Archivos a modificar:** `resources/views/usuarios.blade.php`.
- **Especificación técnica:**
  - `@component('components.modal', ['id' => 'modal-crear-usuario', 'titulo' => 'Crear usuario', 'subtitulo' => 'Selecciona un trabajador, asigna su rol y personaliza sus permisos.', 'tamano' => 'xl', 'textoCancelar' => 'Cancelar', 'textoConfirmar' => 'Crear usuario', 'varianteConfirmar' => 'marca'])`:
    - `<form id="form-crear-usuario" class="grid grid-cols-1 md:grid-cols-12 gap-6" data-catalogo-permisos="{{ htmlspecialchars(json_encode($catalogo_permisos ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') }}" novalidate>`
    - `@component('components.alerta_formulario') @endcomponent`
    - Columna izquierda (`col-span-full lg:col-span-5 space-y-4`):
      - `@component('components.select', ['id' => 'crear_empleado_id', 'name' => 'empleado_id', 'label' => 'Empleado titular', 'placeholder' => 'Buscar empleado por nombre o cédula...', 'required' => true, 'search' => true, 'remoteUrl' => '/api/select/empleados?incluir_pendientes=1&sin_usuario=1', 'options' => []])`
      - `@component('components.input', ['id' => 'crear_nombre_usuario', 'name' => 'nombre_usuario', 'label' => 'Nombre de usuario', 'placeholder' => 'Ej: jperez', 'maxlength' => 30, 'leftIcon' => 'at-sign', 'required' => true])`
      - `@component('components.input', ['id' => 'crear_contrasena', 'name' => 'contrasena', 'label' => 'Contraseña', 'type' => 'password', 'placeholder' => 'Mínimo 6 caracteres', 'leftIcon' => 'lock', 'required' => true])`
      - `@component('components.select', ['id' => 'crear_rol_id', 'name' => 'rol_id', 'label' => 'Rol del sistema', 'placeholder' => 'Seleccionar rol...', 'required' => true, 'options' => $roles ?? []])`
    - Columna derecha (`col-span-full lg:col-span-7 space-y-3`):
      - Cabecera con título "Permisos del rol asignado" y botones `data-marcar-permisos="1"` ("Todos") y `"0"` ("Ninguno") con estilos de `roles_permisos.blade.php` L122-127.
      - `<div id="contenedor-permisos-usuario" class="grid grid-cols-1 md:grid-cols-2 gap-3 max-h-[56vh] overflow-y-auto pr-1">` con placeholder inicial "Selecciona un rol para desplegar sus permisos.".
  - Además añadir debajo dos modales vacíos reutilizados por `usuarios.js`:
    - `modal-gestion-usuario` (`tamano => 'lg'`, `textoCancelar => 'Cancelar'`, `textoConfirmar => 'Guardar'`, `varianteConfirmar => 'marca'`)
    - `modal-estatus-usuario` (`tamano => 'sm'`, `textoCancelar => 'Cancelar'`, `textoConfirmar => 'Confirmar'`, `varianteConfirmar => 'red'`)
- **Restricciones:** Usar `md:grid-cols-12`, `max-h-[56vh]` (verificadas en `output.css`). No tocar `components/modal.blade.php`. Sin tests.
- **Criterio de terminado:**
  - [x] Modal `xl` con todos los IDs exactos y `data-catalogo-permisos`.
  - [x] `remoteUrl` incluye `&sin_usuario=1`.

```text
Tarea 08 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: resources/views/registro_beneficios.blade.php (269-305), registrar_familiar.blade.php (50-61), roles_permisos.blade.php (121-128), components/modal.blade.php, input.blade.php, select.blade.php, resources/views/usuarios.blade.php.
Edita SOLO resources/views/usuarios.blade.php en `{{-- MODALES (Tareas 08-09) --}}`:
1) `@component('components.modal')` id `modal-crear-usuario`, tamano `xl`, textoCancelar `Cancelar`, textoConfirmar `Crear usuario`, varianteConfirmar `marca`. Dentro `<form id="form-crear-usuario" class="grid grid-cols-1 md:grid-cols-12 gap-6" data-catalogo-permisos="{{ htmlspecialchars(json_encode($catalogo_permisos ?? [], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') }}" novalidate>`, `@component('components.alerta_formulario')`, col izquierda `col-span-full lg:col-span-5 space-y-4` (`crear_empleado_id` remoto `/api/select/empleados?incluir_pendientes=1&sin_usuario=1`, `crear_nombre_usuario`, `crear_contrasena`, `crear_rol_id` con `$roles ?? []`), col derecha `col-span-full lg:col-span-7 space-y-3` (botones `data-marcar-permisos="1"` y `"0"`, contenedor `#contenedor-permisos-usuario` con `max-h-[56vh] overflow-y-auto pr-1`).
2) Dos `@component('components.modal')` vacíos: `modal-gestion-usuario` (`tamano => 'lg'`) y `modal-estatus-usuario` (`tamano => 'sm'`).
PROHIBIDO: tests, tocar componentes o CSS. Marca [x] los checkboxes de la Tarea 08.
```

#### Tarea 09 — Modal 2: Confirmación de creación de usuario (markup)
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Añadir el `<dialog>` de confirmación rojo/verde encima del Modal 1.
- **Archivos de referencia a leer antes de editar:** `resources/views/registro_beneficios.blade.php` (L307-348), `resources/views/usuarios.blade.php`.
- **Archivos a modificar:** `resources/views/usuarios.blade.php`.
- **Especificación técnica:** Copiar el `<dialog>` de `registro_beneficios.blade.php` cambiando IDs a: `modal-confirmar-crear-usuario` (`-titulo`, `-descripcion`), título `"Confirmar creación de usuario"`, mensaje exacto **`"¿Estás seguro de crear este usuario?"`** en caja `bg-yellow-50 border border-yellow-200 text-yellow-900`, botón rojo `id="btn-cancelar-crear-usuario"` (`Cancelar`) y botón verde `id="btn-aceptar-crear-usuario"` (`Aceptar`). Mantener `z-60`.
- **Restricciones:** Sin tests.
- **Criterio de terminado:**
  - [x] Mensaje exacto `"¿Estás seguro de crear este usuario?"`.
  - [x] Botones rojo `Cancelar` y verde `Aceptar`.

```text
Tarea 09 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: resources/views/registro_beneficios.blade.php (líneas 307-348) y resources/views/usuarios.blade.php.
Edita SOLO resources/views/usuarios.blade.php: añade al final de `@section('contenido')` el `<dialog id="modal-confirmar-crear-usuario" role="alertdialog" ...>` copiando la estructura y clases exactas de registro_beneficios.blade.php, con título "Confirmar creación de usuario", mensaje exacto "¿Estás seguro de crear este usuario?", botón rojo `id="btn-cancelar-crear-usuario"` ("Cancelar") y botón verde `id="btn-aceptar-crear-usuario"` ("Aceptar").
PROHIBIDO: tests, tocar CSS u otros archivos. Marca [x] los checkboxes de la Tarea 09.
```

#### Tarea 10 — Template de columnas `tabla_usuarios.js`
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Crear el módulo JS de columnas DataTables para la tabla de usuarios.
- **Archivos de referencia a leer antes de editar:** `resources/js/templates/tabla_roles.js`, `resources/js/templates/tabla_ausencias.js`, `resources/js/usuarios.js`, `resources/views/usuarios.blade.php` (`thead`).
- **Archivos a crear:** `resources/js/templates/tabla_usuarios.js`.
- **Especificación técnica:**
  - Exportar `columnasTablaUsuarios = () => [...]` con 7 columnas en orden:
    1. `cedula` (searchable: true, nowrap)
    2. `nombre_completo` (searchable: true)
    3. `nombre_usuario` (searchable: true, render `@usuario`)
    4. `rol` (`crearBadge(v || 'Sin rol', 'marca')`)
    5. `estatus_texto` (`className: 'text-center'`, render `crearBadge(v, fila.activo ? 'green' : (Number(fila.estatus) === 0 ? 'red' : 'yellow'))`)
    6. `total_permisos` (`className: 'text-center'`, `crearBadge(\`${v ?? 0}\`, 'neutro')`)
    7. `data: null, orderable: false, searchable: false, className: 'text-right'` → `crearGrupoBotones([permisos (key-round, marca), editar (pencil, zinc), fila.activo ? desactivar (user-x, red) : activar (user-check, green)])`.
- **Restricciones:** Sin tests.
- **Criterio de terminado:**
  - [x] Exporta `columnasTablaUsuarios`.
  - [x] 7 columnas alineadas exactamente con `#tabla-usuarios`.

```text
Tarea 10 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: resources/js/templates/tabla_roles.js, resources/js/templates/tabla_ausencias.js, resources/js/usuarios.js, resources/views/usuarios.blade.php (thead).
Crea SOLO resources/js/templates/tabla_usuarios.js exportando `columnasTablaUsuarios()` con las 7 columnas indicadas en la Tarea 10 (cedula, nombre_completo, nombre_usuario, rol, estatus_texto, total_permisos, acciones permisos/editar/activar|desactivar).
PROHIBIDO: tests u otros archivos. Marca [x] los checkboxes de la Tarea 10.
```

#### Tarea 11 — `usuarios.js`: tabla, contadores, búsqueda y filtro segmentado
- **Complejidad sugerida:** `[Neon/Sonnet]`
- **Objetivo único:** Adaptar la inicialización de `usuarios.js` a la nueva vista (tabla, cards, buscador, botones segmentados) manteniendo editar/permisos/estatus.
- **Archivos de referencia a leer antes de editar:** `resources/js/usuarios.js`, `resources/js/registro_ausencia.js` (L440-467), `resources/js/class/GestorDataTable.js`, `resources/views/usuarios.blade.php`.
- **Archivos a modificar:** `resources/js/usuarios.js`.
- **Especificación técnica:**
  - Leer `catalogoPermisos` desde `#form-crear-usuario[data-catalogo-permisos]`. Construir `rolesMapa` desde las opciones del select `#crear_rol_id` (descartando valor vacío).
  - `actualizarResumenCards(resumen)`: `#resumen-usuarios-totales` = `resumen.total_usuarios ?? 0`, `#resumen-usuarios-desactivados` = `resumen.inactivos ?? 0`.
  - `let filtroEstadoActual = 'todos';`
  - Búsqueda `#buscar-usuarios` evento `input` → `tabla.obtenerInstancia()?.search(e.target.value).draw()`.
  - Filtro segmentado `.btn-filtro-usuario`: al hacer clic, actualizar `filtroEstadoActual = btn.dataset.filtroEstado || 'todos'`, alternar `bg-marca`, `text-white`, `text-zinc-500`, y filtrar columna `4` con regex exacto (`filtroEstadoActual === 'todos' ? '' : '^' + filtroEstadoActual + '$'`) vía `tabla.obtenerInstancia()?.column(4).search(patron, true, false).draw()` (reaplicar también al final de `cargarUsuarios()`).
  - Eliminar el bloque del antiguo `#formulario-usuarios` submit y `#filtro-estatus-usuario`.
  - Conservar `abrirModalPermisosUsuario`, `abrirModalEditarUsuario`, `confirmarCambioEstatus`.
- **Restricciones:** No tocar `GestorDataTable.js`. Sin tests.
- **Criterio de terminado:**
  - [x] Carga la tabla y actualiza los contadores de las cards.
  - [x] Buscador y 3 botones (`Todos`, `Activos`, `Desactivados`) funcionan.
  - [x] Acciones de fila (`permisos`, `editar`, `activar`, `desactivar`) siguen intactas.

```text
Tarea 11 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee primero: resources/js/usuarios.js, resources/js/registro_ausencia.js (líneas 440-467), resources/js/class/GestorDataTable.js (NO editar), resources/views/usuarios.blade.php.
Edita SOLO resources/js/usuarios.js:
- Reemplaza la lectura de `#formulario-usuarios` por `#form-crear-usuario` (catalogoPermisos) y `#crear_rol_id` (rolesMapa).
- Actualiza `actualizarResumenCards` para escribir en `#resumen-usuarios-totales` y `#resumen-usuarios-desactivados`.
- Implementa búsqueda con `#buscar-usuarios` y filtro segmentado `.btn-filtro-usuario` sobre columna 4 con coincidencia exacta (`^Activo$` / `^Desactivado$`).
- Elimina el antiguo listener de `#formulario-usuarios` submit y `#filtro-estatus-usuario`. Mantén `abrirModalPermisosUsuario`, `abrirModalEditarUsuario` y `confirmarCambioEstatus`.
PROHIBIDO: tests, editar GestorDataTable.js u otros archivos. Marca [x] los checkboxes de la Tarea 11.
```

#### Tarea 12 — `usuarios.js`: Modal 1 y permisos dinámicos del rol (solo desmarcar)
- **Complejidad sugerida:** `[Neon/Sonnet]`
- **Objetivo único:** Abrir Modal 1 y desplegar los permisos propios del rol seleccionado para permitir desmarcar acciones específicas.
- **Archivos de referencia a leer antes de editar:** `resources/js/usuarios.js` (`renderMatrizPermisosModal`), `resources/js/components/modal/Modal.js`, `resources/js/components/select/selectPersonalizado.js` (`actualizarOpcionesSelect` o reset), `resources/views/usuarios.blade.php`.
- **Archivos a modificar:** `resources/js/usuarios.js`.
- **Especificación técnica:**
  - `const modalCrear = new Modal('#modal-crear-usuario');` y `const formCrear = document.getElementById('form-crear-usuario');`.
  - Caché `let permisosPorRol = new Map();`: al abrir Modal 1 (o al cambiar rol si el Map está vacío), consultar `GET /api/roles` y guardar `rol_id -> Set(permiso_ids)`.
  - Al pulsar `#btn-crear-usuario`: `formCrear?.reset()`, limpiar select personalizado (`#crear_empleado_id` y `#crear_rol_id` disparando reset visual si aplica), `limpiarAlertaFormulario(formCrear)`, restaurar placeholder en `#contenedor-permisos-usuario`, y `modalCrear.abrir({ mostrarConfirmar: true, textoConfirmar: 'Crear usuario', varianteConfirmar: 'marca', alConfirmar: manejarCrearUsuario })`.
  - Al cambiar `#crear_rol_id`: filtrar `catalogoPermisos` para incluir **únicamente** los permisos cuyo `id` esté en el `Set` del rol seleccionado; renderizar agrupados por módulo con todos los checkboxes (`name="permiso_ids[]" class="check-permiso-crear ..."`) **marcados por defecto** (`checked`). Si el rol no tiene permisos configurados, mostrar aviso claro.
  - Botones `[data-marcar-permisos]` dentro de `#form-crear-usuario`: marcan/desmarcan todos los checkboxes visibles.
  - Crear `manejarCrearUsuario` como stub temporal que retorne `false` (se completa en Tarea 13).
- **Restricciones:** Mostrar solo permisos pertenecientes al rol seleccionado. Sin tests.
- **Criterio de terminado:**
  - [x] Al elegir un rol se despliegan sus permisos marcados.
  - [x] Cambiar de rol actualiza la lista al instante.
  - [x] Se pueden desmarcar permisos individuales.

```text
Tarea 12 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: resources/js/usuarios.js, resources/js/components/modal/Modal.js, resources/views/usuarios.blade.php.
Edita SOLO resources/js/usuarios.js:
- Conecta `#btn-crear-usuario` para abrir `new Modal('#modal-crear-usuario')` reseteando `#form-crear-usuario`, limpiando alertas y restaurando el placeholder de `#contenedor-permisos-usuario`.
- Carga una vez `GET /api/roles` para mapear `rol_id -> Set(permiso_ids)`.
- Al evento `change` de `#crear_rol_id`, filtra `catalogoPermisos` dejando SOLO los permisos incluidos en ese rol y renderízalos en `#contenedor-permisos-usuario` agrupados por módulo con `checked` por defecto (`name="permiso_ids[]"`). Implementa los botones `[data-marcar-permisos]` ("1" / "0").
- Define `manejarCrearUsuario` retornando `false` temporalmente (se implementa en Tarea 13).
PROHIBIDO: tests u otros archivos. Marca [x] los checkboxes de la Tarea 12.
```

#### Tarea 13 — `usuarios.js`: validación, Modal 2 confirmación y envío
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Validar el formulario de creación, pedir confirmación en Modal 2 y enviar `POST /api/usuarios`.
- **Archivos de referencia a leer antes de editar:** `resources/js/registro_beneficios.js` (L338-389), `resources/js/usuarios.js`, `resources/views/usuarios.blade.php`.
- **Archivos a modificar:** `resources/js/usuarios.js`.
- **Especificación técnica:**
  - Implementar `solicitarConfirmacionCrearUsuario()` sobre `#modal-confirmar-crear-usuario`, `#btn-cancelar-crear-usuario` y `#btn-aceptar-crear-usuario` usando Promise + `dialog.returnValue === 'aceptar'` (mismo patrón exacto de `registro_beneficios.js` L346-388, con fallback `closedBy`).
  - Completar `manejarCrearUsuario()`:
    - Leer `empleado_id`, `nombre_usuario` (`trim`), `contrasena`, `rol_id`, y `permiso_ids` marcados (`Array.from(...checked).map(Number)`).
    - Validar: empleado obligatorio, usuario obligatorio (3-30 chars), contraseña ≥ 6 chars, rol obligatorio, y `permiso_ids.length >= 1`. Si falla → `notificarErrorFormulario(formCrear, msg)` y `return false`.
    - `const confirmado = await solicitarConfirmacionCrearUsuario(); if (!confirmado) return false;`
    - `const res = await Solicitud.post('/api/usuarios', { empleado_id, nombre_usuario, contrasena, rol_id, permiso_ids });`
    - Si falla → `notificarErrorFormulario(formCrear, res.message || 'No se pudo crear el usuario.')` y `return false`.
    - Si éxito → `notificarExitoFormulario(formCrear, res.data.message || 'Usuario creado correctamente.')`, `await cargarUsuarios()` (actualiza tabla y cards), `return true` (cierra Modal 1).
- **Restricciones:** Sin tests.
- **Criterio de terminado:**
  - [x] Modal 2 solo abre si la validación pasa.
  - [x] Botón rojo `Cancelar` cierra Modal 2 sin cerrar Modal 1 ni enviar petición.
  - [x] Botón verde `Aceptar` crea el usuario con sus permisos marcados y actualiza tabla y cards.

```text
Tarea 13 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: resources/js/registro_beneficios.js (líneas 338-389), resources/js/usuarios.js, resources/views/usuarios.blade.php.
Edita SOLO resources/js/usuarios.js:
Implementa `solicitarConfirmacionCrearUsuario()` usando `#modal-confirmar-crear-usuario`, `#btn-cancelar-crear-usuario` y `#btn-aceptar-crear-usuario` (patrón Promise + returnValue 'aceptar' de registro_beneficios.js).
Completa `manejarCrearUsuario()`: valida empleado, usuario (3-30), contraseña (>=6), rol y >=1 permiso marcado (si falla usa `notificarErrorFormulario` y `return false`); pide confirmación; envía `Solicitud.post('/api/usuarios', { empleado_id, nombre_usuario, contrasena, rol_id, permiso_ids })`; si ok llama `notificarExitoFormulario`, `await cargarUsuarios()` y `return true`.
PROHIBIDO: tests u otros archivos. Marca [x] los checkboxes de la Tarea 13.
```

---

### Fase 3 — Backend Archivos + Seguridad de Storage

#### Tarea 14 — Servicio `ExploradorArchivosService`: árbol de un empleado desde BD
- **Complejidad sugerida:** `[Neon/Sonnet]`
- **Objetivo único:** Construir la estructura de carpetas y archivos de un empleado desde `documentos` contrastada con disco.
- **Archivos de referencia a leer antes de editar:** `AGENTS.md`, `app/Controller/RegistrosEmpleadosController.php` (`listarDocumentos`, `formatearDocumento`), `app/Services/GestorDocumentos.php` (`construirDestino`, `rutaAbsoluta`), `app/Model/Personas/{EmpleadosModel,PersonasModel,DocumentosModel,FamiliaresModel}.php`.
- **Archivos a crear:** `app/Services/ExploradorArchivosService.php` (`final class`, namespace `App\Services`).
- **Especificación técnica:**
  - Constructor: `__construct(private GestorDocumentos $gestor, private string $raizFotos = '')`.
  - Método `arbolEmpleado(int $empleadoId): array`:
    - Cargar `EmpleadosModel::with(['persona.documentos.tipoDocumento', 'familiares.persona.documentos.tipoDocumento', 'familiares.tipoParentesco'])->find($empleadoId)`. Si no existe → lanzar `InvalidArgumentException('Trabajador no encontrado.', 404)`.
    - Reunir documentos del titular y de cada familiar (incluyendo tanto `Vigente` como `No vigente`).
    - Por cada `DocumentosModel`: partir `(string) $doc->ruta` por `'/'`, descartar el primer segmento (carpeta raíz del empleado) y el último (archivo físico), e insertar los segmentos intermedios como carpetas anidadas.
    - Nodo carpeta: `['tipo' => 'carpeta', 'nombre' => string, 'etiqueta' => string, 'hijos' => list<array>]`. Etiquetas legibles: `'personales'` → `'Documentos personales'`, `'familiares'` → `'Familiares'`, carpeta de familiar (`*-P*`) → nombre del familiar + parentesco, carpeta de tipo (`NN-slug`) → `$doc->tipoDocumento?->tipo_documentos`.
    - Nodo archivo: `['tipo' => 'archivo', 'documentos_id' => int, 'nombre' => string, 'formato' => string, 'tamano' => int, 'fecha_subida' => ?string, 'estatus_documento' => string, 'existe' => bool, 'url_ver' => '/documentos/' . $id, 'url_descargar' => '/documentos/' . $id . '?descargar=1']`.
    - Verificar `existe` llamando a `$this->gestor->rutaAbsoluta($doc)` dentro de `try/catch (Throwable)`.
    - **Nunca** exponer la propiedad `ruta` ni rutas del servidor en la respuesta.
- **Restricciones:** No usar `scandir` ni `glob` sobre `DocumentosInces`. Sin tests.
- **Criterio de terminado:**
  - [x] Carga sin N+1 (eager loading).
  - [x] Ningún nodo contiene `ruta` física.
  - [x] `composer analyse` OK.

```text
Tarea 14 de PLAN_USUARIOS_Y_ARCHIVOS.md (proyecto c:\laragon\www\atlas).
Lee primero: AGENTS.md, app/Controller/RegistrosEmpleadosController.php (listarDocumentos, formatearDocumento), app/Services/GestorDocumentos.php, app/Model/Personas/{EmpleadosModel,PersonasModel,DocumentosModel,FamiliaresModel}.php.
Crea SOLO app/Services/ExploradorArchivosService.php (`final class`, namespace `App\Services`, constructor `(private GestorDocumentos $gestor, private string $raizFotos = '')`).
Implementa `arbolEmpleado(int $empleadoId): array`: carga empleado + documentos propios y de familiares (Vigente y No vigente) con eager loading; arma árbol anidado desde `documentos.ruta` descartando raíz y archivo; etiqueta carpetas legiblemente; cada archivo incluye `documentos_id, nombre, formato, tamano, fecha_subida, estatus_documento, existe (vía gestor->rutaAbsoluta), url_ver, url_descargar`. NUNCA devuelvas `ruta` ni escanees disco.
PROHIBIDO: tests, Flight::, tocar otros archivos. Ejecuta `composer analyse`. Marca [x] los checkboxes de la Tarea 14.
```

#### Tarea 15 — Servicio: carpetas raíz de todos los empleados (Modo "Todos")
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Listar las carpetas raíz de todos los empleados registrados (tengan o no documentos).
- **Archivos de referencia a leer antes de editar:** `app/Services/ExploradorArchivosService.php`, `app/Services/CatalogosService.php` (`formatearNombre`, `buscarEmpleadosActivosParaSelect`).
- **Archivos a modificar:** `app/Services/ExploradorArchivosService.php`.
- **Especificación técnica:**
  - Método `raices(): array` — una sola consulta sobre `empleados` join `personas`:
    - Seleccionar `empleado_id`, `nacionalidad`, `cedula`, `primer_nombre`, `segundo_nombre`, `primer_apellido`, `segundo_apellido`, `estatus_actual`.
    - Subconsulta `total_documentos` (documentos donde `persona_id = empleados.persona_id` O `persona_id IN (SELECT persona_id FROM familiares WHERE familiares.empleado_id = empleados.empleado_id)`).
    - Ordenar por `primer_apellido`, `primer_nombre`.
    - Devolver `list<array{empleado_id: int, nombre_completo: string, cedula: string, estatus_actual: int, total_documentos: int}>`.
- **Restricciones:** Una sola consulta (sin N+1). Sin tests.
- **Criterio de terminado:**
  - [x] Lista todos los empleados incluso con `total_documentos = 0`.
  - [x] `composer analyse` OK.

```text
Tarea 15 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: app/Services/ExploradorArchivosService.php, app/Services/CatalogosService.php (formatearNombre).
Edita SOLO ExploradorArchivosService.php añadiendo `raices(): array`: una sola consulta Eloquent (`empleados` join `personas`, `toBase()->get()`, orden por apellido/nombre) que devuelva todos los empleados con `empleado_id, nombre_completo, cedula ("NAC-num"), estatus_actual, total_documentos` (subconsulta sumando documentos del titular + sus familiares).
PROHIBIDO: tests u otros archivos. Ejecuta `composer analyse`. Marca [x] los checkboxes de la Tarea 15.
```

#### Tarea 16 — Servicio: perfil del trabajador y foto `.webp`
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Obtener los datos de la tarjeta de perfil de un empleado y resolver su foto `.webp`.
- **Archivos de referencia a leer antes de editar:** `app/Controller/RegistrosEmpleadosController.php` (`show`), `app/router/admin.php` (`/photo/*`), `app/Services/ExploradorArchivosService.php`.
- **Archivos a modificar:** `app/Services/ExploradorArchivosService.php`.
- **Especificación técnica:**
  - Método `perfilEmpleado(int $empleadoId): array`: cargar `EmpleadosModel::with(['persona', 'cargo', 'departamento', 'dependencia', 'estatus'])->find($empleadoId)`. Si no existe → `InvalidArgumentException('Trabajador no encontrado.', 404)`.
  - Devolver: `empleado_id, nombres, apellidos, nombre_completo, cedula ("V-123"), cargo, estatus (texto catálogo), estatus_actual (int), departamento, dependencia, foto_url (?string)`.
  - Helper privado `resolverFotoUrl(int $cedula): ?string`: si `$this->raizFotos !== '' && $cedula > 0`, comprobar `{$cedula}.webp` en `$this->raizFotos` (`is_file`) y devolver `"/photo/{$cedula}.webp"`; dejar **comentado** un array/comentario explícito con las demás extensiones (`// ['webp', 'jpg', 'jpeg', 'png']`) para futura habilitación. Si no existe, retornar `null`.
- **Restricciones:** Nunca aceptar nombres de archivo desde el cliente. Sin tests.
- **Criterio de terminado:**
  - [x] Busca `.webp` por cédula y deja las demás extensiones comentadas.
  - [x] Devuelve `null` si no existe foto.
  - [x] `composer analyse` OK.

```text
Tarea 16 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: app/Controller/RegistrosEmpleadosController.php (show), app/router/admin.php, app/Services/ExploradorArchivosService.php.
Edita SOLO app/Services/ExploradorArchivosService.php añadiendo `perfilEmpleado(int $empleadoId): array` y `resolverFotoUrl(int $cedula): ?string`.
Devuelve: `empleado_id, nombres, apellidos, nombre_completo, cedula, cargo, estatus, estatus_actual, departamento, dependencia, foto_url`.
En `resolverFotoUrl` busca únicamente `{$cedula}.webp` en `$this->raizFotos` (retornando `/photo/{$cedula}.webp` o `null`), dejando comentada la opción de extender a `jpg, jpeg, png`.
PROHIBIDO: tests u otros archivos. Ejecuta `composer analyse`. Marca [x] los checkboxes de la Tarea 16.
```

#### Tarea 17 — Registrar `ExploradorArchivosService` en el contenedor Dice
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Inyectar `$gestorDocumentos` y la ruta de fotos al servicio en `services.php`.
- **Archivos de referencia a leer antes de editar:** `app/config/AGENTS.md`, `app/config/services.php` (L129-165), `app/Services/ExploradorArchivosService.php`.
- **Archivos a modificar:** `app/config/services.php`.
- **Especificación técnica:** Tras instanciar `$gestorDocumentos`, crear `$exploradorArchivos = new ExploradorArchivosService($gestorDocumentos, $projectRoot . $ds . 'app' . $ds . 'storage' . $ds . 'photos');`, agregar `ExploradorArchivosService::class => $exploradorArchivos` a `$substitutions`, y `$container = $container->addRule(ExploradorArchivosService::class, ['shared' => true]);`.
- **Restricciones:** No reordenar el resto de `services.php`. Sin tests.
- **Criterio de terminado:**
  - [x] Servicio registrado como compartido.
  - [x] `composer analyse` OK.

```text
Tarea 17 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: app/config/AGENTS.md, app/config/services.php (líneas 125-170), app/Services/ExploradorArchivosService.php.
Edita SOLO app/config/services.php: importa e instancia `ExploradorArchivosService($gestorDocumentos, $projectRoot . $ds . 'app' . $ds . 'storage' . $ds . 'photos')`, agrégalo a `$substitutions` y como regla `shared => true` reasignando `$container`.
PROHIBIDO: tests u otros cambios. Ejecuta `composer analyse`. Marca [x] los checkboxes de la Tarea 17.
```

#### Tarea 18 — `ArchivosController` y rutas web/API
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Exponer `/archivos`, `/api/archivos/raices` y `/api/archivos/empleado/@id`.
- **Archivos de referencia a leer antes de editar:** `app/Controller/AGENTS.md`, `app/Controller/BaseController.php`, `app/Controller/RolesPermisosController.php`, `app/router/web.php`, `app/router/api.php`.
- **Archivos a crear/modificar:** crear `app/Controller/ArchivosController.php`; modificar `app/router/web.php` y `app/router/api.php`.
- **Especificación técnica:**
  - `final class ArchivosController extends BaseController` con constructor `(Engine $app, Config $config, ExploradorArchivosService $explorador)`.
  - `render(): void` → `$this->renderVista('archivos', []);`.
  - `raices(): void` → `$this->jsonOk(['carpetas' => $this->explorador->raices()]);`.
  - `empleado(string $id): void` → validar `$empleadoId = $this->idPositivo($id, 'empleado')`, devolver `$this->jsonOk(['perfil' => $this->explorador->perfilEmpleado($empleadoId), 'arbol' => $this->explorador->arbolEmpleado($empleadoId)])`; manejar `Throwable` devolviendo códigos 4xx cuando aplique.
  - Rutas en `web.php`: `$router->get('/archivos', [ArchivosController::class, 'render'])->addMiddleware(SesionMiddleware::class);`.
  - Rutas en `api.php` (dentro del grupo con `SesionMiddleware`): `$router->get('/archivos/raices', [ArchivosController::class, 'raices']);` y `$router->get('/archivos/empleado/@id:[0-9]+', [ArchivosController::class, 'empleado']);`.
- **Restricciones:** Solo `SesionMiddleware` (sin `PermisosMidleware`). No modificar `/documentos/@id`. Sin tests.
- **Criterio de terminado:**
  - [x] `/archivos` renderiza y API devuelve JSON `{ok:true, data:{...}}`.
  - [x] `composer analyse` OK.

```text
Tarea 18 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: app/Controller/AGENTS.md, app/Controller/BaseController.php, app/Controller/RolesPermisosController.php, app/router/web.php, app/router/api.php, app/Services/ExploradorArchivosService.php.
Crea app/Controller/ArchivosController.php (`render`, `raices`, `empleado`) y registra `GET /archivos` en web.php (con SesionMiddleware) y `GET /archivos/raices`, `GET /archivos/empleado/@id:[0-9]+` dentro del grupo `/api` en api.php.
PROHIBIDO: tests, Flight::, PermisosMidleware, tocar otras rutas. Ejecuta `composer analyse`. Marca [x] los checkboxes de la Tarea 18.
```

#### Tarea 19 — Endurecer cabeceras y MIME en descarga/vista previa de documentos
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Limitar los tipos MIME servidos y evitar caché de documentos privados en `/documentos/@id`.
- **Archivos de referencia a leer antes de editar:** `SECURITY.md`, `app/Controller/RegistrosEmpleadosController.php` (`descargarDocumento`), `app/Services/GestorDocumentos.php`.
- **Archivos a modificar:** `app/Controller/RegistrosEmpleadosController.php`.
- **Especificación técnica:** En `descargarDocumento()`, verificar que `$mime` esté en `['application/pdf', 'image/jpeg', 'image/png', 'image/webp']`; si no, `$this->app->halt(415, 'Tipo de archivo no permitido.'); return;`. Añadir `header('Cache-Control: private, no-store');`.
- **Restricciones:** No cambiar URL ni query param `?descargar=1`. Sin tests.
- **Criterio de terminado:**
  - [x] Solo sirve PDF/JPG/PNG/WEBP con `Cache-Control: private, no-store` y `X-Content-Type-Options: nosniff`.
  - [x] `composer analyse` OK.

```text
Tarea 19 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: SECURITY.md, app/Controller/RegistrosEmpleadosController.php (descargarDocumento), app/Services/GestorDocumentos.php.
Edita SOLO `descargarDocumento()` en app/Controller/RegistrosEmpleadosController.php: valida `$mime` contra `['application/pdf', 'image/jpeg', 'image/png', 'image/webp']` (si no coincide usa `$this->app->halt(415, 'Tipo de archivo no permitido.'); return;`) y añade `header('Cache-Control: private, no-store');`. No cambies la URL ni `?descargar=1`.
PROHIBIDO: tests u otros cambios. Ejecuta `composer analyse`. Marca [x] los checkboxes de la Tarea 19.
```

---

### Fase 4 — Vista y JS Archivos

> Nota de Tailwind: Todas las clases listadas en esta fase han sido verificadas en `resources/css/output.css`. El degradado de marca usa `@push('styles')` con `nonce="{{ $csp_nonce }}"` sobre `#tarjeta-perfil-trabajador` para no tocar ni recompilar `output.css`.

#### Tarea 20 — Vista `archivos.blade.php` (barra superior) y enlace del menú lateral
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Crear el esqueleto de la vista `archivos.blade.php` con select de empleado y botón "Todos", y conectar el enlace "Archivos" del menú lateral.
- **Archivos de referencia a leer antes de editar:** `resources/views/roles_permisos.blade.php`, `resources/views/registrar_familiar.blade.php` (L50-61), `resources/views/layouts/menu_lateral.blade.php` (L260-286).
- **Archivos a crear/modificar:** crear `resources/views/archivos.blade.php`; modificar `resources/views/layouts/menu_lateral.blade.php`.
- **Especificación técnica:**
  - En `menu_lateral.blade.php` L281-282: cambiar `href="#"` de "Archivos" a `href="/archivos"`.
  - En `archivos.blade.php`: `@extends('layouts.app')`, `@section('titulo', 'Explorador de Archivos')`, `main_class`, `menu_lateral`, `header`.
  - Grid `w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada`.
  - Hero oscura `col-span-full rounded-3xl border border-zinc-900 bg-zinc-950 p-6 sm:p-7 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)]`: chip `folder-open` ("Archivo Institucional"), `<h1>` "Explorador de Archivos".
  - Barra de selección `<section id="barra-explorador" class="col-span-full rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col lg:flex-row lg:items-center gap-4">`:
    - `<div class="flex-1">` con `@component('components.select', ['id' => 'explorador_empleado_id', 'name' => 'empleado_id', 'label' => 'Buscar trabajador', 'placeholder' => 'Buscar empleado por nombre o cédula...', 'search' => true, 'remoteUrl' => '/api/select/empleados?incluir_pendientes=1', 'options' => []])`
    - `<button type="button" id="btn-explorador-todos" class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all hover:bg-marca-700 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">` con icono `folders` y texto **"Todos"**.
  - Marcadores `{{-- TARJETA PERFIL (Tarea 21) --}}` y `{{-- ARBOL Y MODAL (Tarea 22) --}}`, script `/js/archivos.js`.
- **Restricciones:** No tocar otras opciones del menú lateral ni CSS compilado. Sin tests.
- **Criterio de terminado:**
  - [x] `/archivos` renderiza correctamente.
  - [x] Enlace "Archivos" del sidebar apunta a `/archivos`.

```text
Tarea 20 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: resources/views/roles_permisos.blade.php, registrar_familiar.blade.php (50-61), layouts/menu_lateral.blade.php (260-286).
1) En menu_lateral.blade.php cambia SOLO el `href="#"` de "Archivos" a `href="/archivos"`.
2) Crea resources/views/archivos.blade.php: hero oscura `bg-zinc-950` "Explorador de Archivos", sección `#barra-explorador` (`flex flex-col lg:flex-row lg:items-center gap-4`) con `<div class="flex-1">` conteniendo `@component('components.select')` (`id="explorador_empleado_id"`, `remoteUrl="/api/select/empleados?incluir_pendientes=1"`, `search => true`) y el botón `#btn-explorador-todos` (`bg-marca`, icono `folders`, texto "Todos"). Deja comentarios `{{-- TARJETA PERFIL (Tarea 21) --}}` y `{{-- ARBOL Y MODAL (Tarea 22) --}}`, e incluye `/js/archivos.js` en `@push('scripts')`.
PROHIBIDO: tests, tocar CSS u otros enlaces. Marca [x] los checkboxes de la Tarea 20.
```

#### Tarea 21 — Tarjeta de perfil del trabajador con degradado de marca
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Añadir en `archivos.blade.php` la tarjeta de perfil oculta por defecto con degradado suave de colores de marca.
- **Archivos de referencia a leer antes de editar:** `resources/views/registrar_familiar.blade.php` (L63-83), `resources/views/archivos.blade.php`, `resources/views/layouts/menu_lateral.blade.php` (L1-54 para patrón `@push('styles')`).
- **Archivos a modificar:** `resources/views/archivos.blade.php`.
- **Especificación técnica:**
  - En `@push('styles')`: `<style nonce="{{ $csp_nonce }}"> #tarjeta-perfil-trabajador { background: linear-gradient(135deg, var(--color-marca-50) 0%, #ffffff 55%, var(--color-marca-100) 100%); } </style>`.
  - En `{{-- TARJETA PERFIL (Tarea 21) --}}`: `<article id="tarjeta-perfil-trabajador" class="hidden col-span-full rounded-3xl border border-marca-200 p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)]">` con:
    - Avatar: `<img id="perfil-foto" alt="Foto del trabajador" class="hidden h-16 w-16 rounded-2xl object-cover ring-4 ring-white shrink-0" />` y fallback `<div id="perfil-iniciales" class="flex h-16 w-16 items-center justify-center rounded-2xl bg-marca text-xl font-bold text-white ring-4 ring-white shrink-0"></div>`.
    - Nombre y cédula: `<h2 id="perfil-nombre" class="text-xl font-bold text-zinc-900"></h2>`, `<p id="perfil-cedula" class="text-sm font-medium text-marca-700"></p>`.
    - `<dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm">`:
      - Cargo (`dd#perfil-cargo`), Estatus (`dd#perfil-estatus`), Departamento (`dd#perfil-departamento`), Dependencia (`dd#perfil-dependencia`), cada tarjeta interna `rounded-xl border border-slate-200 bg-white p-3`.
- **Restricciones:** No usar clases inexistentes en `output.css` (`h-24`, `from-marca-50`, etc.). Sin tests.
- **Criterio de terminado:**
  - [x] Degradado usa tokens `--color-marca-50` y `--color-marca-100` con `nonce`.
  - [x] Muestra foto o iniciales, nombre, apellido, cédula, cargo, estatus, departamento y dependencia.

```text
Tarea 21 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: resources/views/registrar_familiar.blade.php (63-83), resources/views/layouts/menu_lateral.blade.php (1-54), resources/views/archivos.blade.php.
Edita SOLO resources/views/archivos.blade.php:
1) Añade `@push('styles')` con `<style nonce="{{ $csp_nonce }}"> #tarjeta-perfil-trabajador { background: linear-gradient(135deg, var(--color-marca-50) 0%, #ffffff 55%, var(--color-marca-100) 100%); } </style>`.
2) En `{{-- TARJETA PERFIL (Tarea 21) --}}` inserta `<article id="tarjeta-perfil-trabajador" class="hidden col-span-full rounded-3xl border border-marca-200 p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)]">` con `#perfil-foto` (`hidden h-16 w-16 rounded-2xl object-cover ring-4 ring-white`), `#perfil-iniciales` (`flex h-16 w-16 items-center justify-center rounded-2xl bg-marca text-xl font-bold text-white ring-4 ring-white`), `#perfil-nombre`, `#perfil-cedula`, y grilla `<dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm">` con `#perfil-cargo`, `#perfil-estatus`, `#perfil-departamento`, `#perfil-dependencia`.
PROHIBIDO: tests, editar CSS. Marca [x] los checkboxes de la Tarea 21.
```

#### Tarea 22 — Contenedor de carpetas y modal de confirmación de descarga
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Añadir el área de carpetas/archivos y el `<dialog>` de confirmación de descarga en `archivos.blade.php`.
- **Archivos de referencia a leer antes de editar:** `resources/views/registro_beneficios.blade.php` (L307-348), `resources/views/archivos.blade.php`.
- **Archivos a modificar:** `resources/views/archivos.blade.php`.
- **Especificación técnica:**
  - En `{{-- ARBOL Y MODAL (Tarea 22) --}}`:
    - `<section id="seccion-carpetas" class="col-span-full rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)] space-y-4">`: header `<h2 id="titulo-carpetas" class="text-lg font-semibold text-zinc-900">Carpetas</h2>` + `<div id="arbol-carpetas" class="space-y-2">` con mensaje inicial "Selecciona un trabajador o pulsa Todos para explorar las carpetas.".
    - `<dialog id="modal-confirmar-descarga" role="alertdialog" ...>` copiando el patrón de `registro_beneficios.blade.php` L308-348: título `"Confirmar descarga"`, mensaje exacto **`"¿Estás seguro de descargar este archivo?"`**, `<p id="descarga-nombre-archivo" class="mt-1 font-semibold"></p>`, botón rojo `id="btn-cancelar-descarga"` (`Cancelar`) y botón verde `id="btn-aceptar-descarga"` (`Aceptar`).
- **Restricciones:** Sin tests.
- **Criterio de terminado:**
  - [x] Mensaje exacto `"¿Estás seguro de descargar este archivo?"`.
  - [x] Botones rojo `Cancelar` y verde `Aceptar`.

```text
Tarea 22 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: resources/views/registro_beneficios.blade.php (líneas 307-348), resources/views/archivos.blade.php.
Edita SOLO resources/views/archivos.blade.php en `{{-- ARBOL Y MODAL (Tarea 22) --}}`:
Añade `<section id="seccion-carpetas">` (`col-span-full rounded-3xl border border-slate-200 bg-white p-6`) con `h2#titulo-carpetas` y `div#arbol-carpetas`, más el `<dialog id="modal-confirmar-descarga">` copiando el patrón de registro_beneficios.blade.php con mensaje exacto "¿Estás seguro de descargar este archivo?", `<p id="descarga-nombre-archivo" class="mt-1 font-semibold"></p>`, botón rojo `#btn-cancelar-descarga` ("Cancelar") y botón verde `#btn-aceptar-descarga` ("Aceptar").
PROHIBIDO: tests, tocar CSS. Marca [x] los checkboxes de la Tarea 22.
```

#### Tarea 23 — `archivos.js`: Modos A (Trabajador) y B (Todos)
- **Complejidad sugerida:** `[Neon/Sonnet]`
- **Objetivo único:** Orquestar la selección de un trabajador o modo "Todos" y cargar sus carpetas desde la API.
- **Archivos de referencia a leer antes de editar:** `resources/js/registrar_familiar.js` (L251-310), `resources/js/class/Solicitud.js`, `resources/js/components/toast/toast.js`, `resources/views/archivos.blade.php`, `app/Controller/ArchivosController.php`.
- **Archivos a crear:** `resources/js/archivos.js`.
- **Especificación técnica:**
  - Helper `escaparHtml(texto)` para insertar nombres/metadatos de forma segura.
  - Helper `pintarPerfil(perfil)`:
    - Mostrar `#tarjeta-perfil-trabajador`, asignar `textContent` en `#perfil-nombre` (`${perfil.nombres} ${perfil.apellidos}`), `#perfil-cedula`, `#perfil-cargo`, `#perfil-estatus`, `#perfil-departamento`, `#perfil-dependencia`.
    - Si `perfil.foto_url`: asignar `src`, mostrar `#perfil-foto`, ocultar `#perfil-iniciales`; con `onerror` hacer fallback a iniciales. Si no: calcular iniciales y mostrar `#perfil-iniciales`.
  - **Modo A** (`change` en `#explorador_empleado_id`): `GET /api/archivos/empleado/${id}` (`claveCancelacion: 'explorador-emp'`), llamar `pintarPerfil(data.perfil)` y `renderArbol(data.arbol, contArbol)` (stub temporal si aún no está Tarea 24).
  - **Modo B** (`click` en `#btn-explorador-todos`): ocultar `#tarjeta-perfil-trabajador`, `GET /api/archivos/raices` (`claveCancelacion: 'explorador-todos'`), renderizar cada empleado como `<details data-empleado-id="${r.empleado_id}" class="rounded-2xl border border-slate-200 bg-white">` con `<summary class="flex items-center justify-between gap-3 px-4 py-3 cursor-pointer hover:bg-slate-50">` mostrando icono `folder` (`text-marca-600`), nombre completo, cédula y badge con `${r.total_documentos} archivos` (`crearBadge`), y `<div class="contenido-raiz px-4 pb-4 space-y-2">`.
  - Evento `toggle` en `<details[data-empleado-id]>`: cuando `open` es true y aún no se ha cargado (`!dataset.cargado`), hacer `GET /api/archivos/empleado/${id}` y llamar `renderArbol(res.data.data.arbol, contenedorHijo)` (caché en `Map` y `dataset.cargado = '1'`).
  - Llamar `window.lucide?.createIcons()` tras cada render.
- **Restricciones:** Usar `text-marca-600` (no `text-marca-500`). Sin tests.
- **Criterio de terminado:**
  - [x] Modo A muestra tarjeta de perfil y carpetas del trabajador.
  - [x] Modo B oculta tarjeta, lista todos los empleados con icono de carpeta + nombre + cédula, y carga subcarpetas al expandir.

```text
Tarea 23 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee primero: resources/js/registrar_familiar.js (251-310), resources/js/class/Solicitud.js, resources/js/components/toast/toast.js, resources/js/components/badge/crearBadge.js, resources/views/archivos.blade.php, app/Controller/ArchivosController.php.
Crea SOLO resources/js/archivos.js:
- Inicializa `inicializarSelectsPersonalizados()`.
- Implementa `escaparHtml`, `pintarPerfil(perfil)` (foto `.webp` con `onerror` a iniciales), Modo A (`change` de `#explorador_empleado_id` -> `GET /api/archivos/empleado/{id}`) y Modo B (`click` de `#btn-explorador-todos` -> oculta `#tarjeta-perfil-trabajador`, `GET /api/archivos/raices`, `<details data-empleado-id>` con icono `folder` `text-marca-600`, nombre, cédula y carga lazy en `toggle`).
- Define `renderArbol(nodos, contenedor)` temporal mostrando un mensaje si está vacío (se completa en Tarea 24).
PROHIBIDO: tests u otros archivos. Marca [x] los checkboxes de la Tarea 23.
```

#### Tarea 24 — `archivos.js`: Renderizado de subcarpetas y archivos con iconos por tipo
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Implementar `renderArbol()` para pintar subcarpetas anidadas e ítems de archivo con icono según formato y botones Ver/Descargar.
- **Archivos de referencia a leer antes de editar:** `resources/js/archivos.js`, `resources/js/components/botones/crearBotonAccion.js`, `resources/js/components/badge/crearBadge.js`.
- **Archivos a modificar:** `resources/js/archivos.js`.
- **Especificación técnica:**
  - Si `!nodos.length` → pintar caja dashed `"Este trabajador aún no tiene documentos cargados."`.
  - Nodo `carpeta` → `<details class="rounded-xl border border-slate-200 bg-slate-50/70">` con `<summary class="flex items-center gap-2 px-4 py-2.5 cursor-pointer text-sm font-semibold text-zinc-900">` (icono `folder` `text-marca-600` + `escaparHtml(nodo.etiqueta)`) y contenedor hijo `<div class="pl-4 pr-3 pb-3 space-y-2">`.
  - Nodo `archivo` → fila `flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5`:
    - Icono por formato: `pdf` → `file-text` (`text-red-600`), `jpg`/`jpeg`/`png`/`webp` → `file-image` (`text-marca-600`), otro → `file` (`text-zinc-600`).
    - Nombre (`escaparHtml(nodo.nombre)`), metadatos (`FORMATO · tamaño legible · fecha`), y badge `crearBadge('No vigente', 'yellow')` si `nodo.estatus_documento === 'No vigente'`.
    - Acciones: `crearGrupoBotones` con `crearBotonAccion({ accion: 'ver', id: nodo.documentos_id, etiqueta: 'Ver', icono: 'eye', variante: 'marca', deshabilitado: !nodo.existe })` y `crearBotonAccion({ accion: 'descargar', id: nodo.documentos_id, etiqueta: 'Descargar', icono: 'download', variante: 'zinc', deshabilitado: !nodo.existe })`, añadiendo `data-nombre` o leyendo el nombre desde un `Map(documentos_id -> nombre)` en JS (más limpio y seguro).
  - Llamar `window.lucide?.createIcons()`.
- **Restricciones:** Usar solo clases presentes en `output.css`. Sin tests.
- **Criterio de terminado:**
  - [x] Carpetas expandibles y archivos con su icono según tipo.
  - [x] Botones `Ver` y `Descargar` visibles y deshabilitados si `existe === false`.

```text
Tarea 24 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: resources/js/archivos.js, resources/js/components/botones/crearBotonAccion.js, resources/js/components/badge/crearBadge.js.
Edita SOLO resources/js/archivos.js: implementa `renderArbol(nodos, contenedor)` de forma recursiva con `<details>`/`<summary>` para carpetas (`text-marca-600`, `pl-4`), filas de archivo con icono según formato (`file-text` para pdf, `file-image` para imágenes, `file` para otros), metadatos, badge `No vigente` cuando aplique, mapa `nombresArchivos` por `documentos_id`, y botones `Ver`/`Descargar` vía `crearBotonAccion` (`deshabilitado: !nodo.existe`). Llama a `window.lucide?.createIcons()`.
PROHIBIDO: tests u otros archivos. Marca [x] los checkboxes de la Tarea 24.
```

#### Tarea 25 — `archivos.js`: Acciones Ver y Descargar con modal de confirmación
- **Complejidad sugerida:** `[Hydrogen]`
- **Objetivo único:** Conectar los botones `Ver` y `Descargar` mediante delegación de eventos en `#arbol-carpetas`.
- **Archivos de referencia a leer antes de editar:** `resources/js/registro_beneficios.js` (L338-389), `resources/js/archivos.js`, `resources/views/archivos.blade.php`.
- **Archivos a modificar:** `resources/js/archivos.js`.
- **Especificación técnica:**
  - Implementar `solicitarConfirmacionDescarga()` sobre `#modal-confirmar-descarga`, `#btn-cancelar-descarga` y `#btn-aceptar-descarga` (patrón Promise + `returnValue === 'aceptar'`, fallback `closedBy`).
  - Listener delegado en `#arbol-carpetas` para `button[data-accion]`:
    - Validar `id` con `/^\d+$/`.
    - `accion === 'ver'` → `window.open(\`/documentos/${id}\`, '_blank', 'noopener')`.
    - `accion === 'descargar'` → escribir el nombre desde `nombresArchivos.get(Number(id))` en `#descarga-nombre-archivo.textContent`, `const ok = await solicitarConfirmacionDescarga();`, si `ok` → crear `<a href="/documentos/${id}?descargar=1" download>` temporal, anexar, hacer `click()` y removerlo.
  - Nunca usar rutas físicas para construir URLs, solo `documentos_id`.
- **Restricciones:** Sin tests.
- **Criterio de terminado:**
  - [x] Botón `Ver` abre el archivo de forma segura en nueva pestaña.
  - [x] Botón `Descargar` abre modal rojo/verde `"¿Estás seguro de descargar este archivo?"`.
  - [x] `Cancelar` aborta; `Aceptar` ejecuta la descarga segura.

```text
Tarea 25 de PLAN_USUARIOS_Y_ARCHIVOS.md (c:\laragon\www\atlas).
Lee: resources/js/registro_beneficios.js (líneas 338-389), resources/js/archivos.js, resources/views/archivos.blade.php (modal-confirmar-descarga).
Edita SOLO resources/js/archivos.js:
Implementa `solicitarConfirmacionDescarga()` con `#modal-confirmar-descarga`, `#btn-cancelar-descarga` y `#btn-aceptar-descarga`.
Agrega delegación de eventos en `#arbol-carpetas` sobre `button[data-accion]`: valida `id` numérico; si es `'ver'` abre `/documentos/${id}` con `window.open(..., '_blank', 'noopener')`; si es `'descargar'` asigna `#descarga-nombre-archivo.textContent`, solicita confirmación y, si acepta, dispara la descarga desde `/documentos/${id}?descargar=1`.
PROHIBIDO: tests u otros archivos. Marca [x] los checkboxes de la Tarea 25.
```

---

## 4. Orden de ejecución y dependencias

1. **Fase 0 (Estandarización de estatus):** `00A` → `00B` → `00C`
2. **Fase 1 (Backend Usuarios):** `01 → 02`, `03 → 04`, `05`
3. **Fase 2 (Vista y JS Usuarios):** `06 → 07 → 08 → 09 → 10 → 11 → 12 → 13` (depende de Fase 1)
4. **Fase 3 (Backend Archivos):** `14 → 15 → 16 → 17 → 18 → 19`
5. **Fase 4 (Vista y JS Archivos):** `20 → 21 → 22 → 23 → 24 → 25` (depende de Fase 3)

# Plan de Acción Técnico — Asistencia Empleados, Auditoría y Base de Datos

> **Modo de elaboración:** Auditoría de solo lectura sobre el código fuente real y PostgreSQL (`talento_humano`).  
> **Ejecutor destino:** **Hydrogen** para implementación; **Neon** para las pruebas de cierre de cada fase.  
> **Estándar de comentarios obligatorio:** En cada función, bloque lógico y validación implementada, Hydrogen debe añadir comentarios concisos con **palabras clave** descriptivas (ej. `// [ESTADO_ASISTENCIA]`, `// [VALIDACION_SALIDA_PENDIENTE]`, `// [FILTROS_AUDITORIA]`, `// [RESPALDO_PG_DUMP]`, `// [RESTAURACION_PG]`).

---

## Reglas de Control de Ejecución (OBLIGATORIAS)

1. **Secuencia estricta:** Ejecutar las microtareas en orden dentro de cada fase (`1.1 → 1.2 → ...`).
2. **Pausa obligatoria al cierre de cada Fase:** Al concluir la última microtarea de implementación de una fase, **Hydrogen DEBE DETENERSE** y preguntar explícitamente al usuario:
   > *"He completado la implementación de la Fase X. ¿Puedo iniciar las pruebas? (Puedes cambiar ahora el modelo de Hydrogen a Neon)."*
3. **Aprobación antes de avanzar:** No iniciar la **Fase 2** hasta que el usuario apruebe la **Fase 1**; no iniciar la **Fase 3** hasta que el usuario apruebe la **Fase 2**.
4. **Reutilización visual y técnica:** Mantener la simetría Bento Grid (`rounded-3xl`, `bg-zinc-950`, `bg-marca`, `bg-white`, `border-slate-200`), colores sólidos en badges (`crearBadge` / `crearBadgeEstatus` de `resources/js/components/variantes.js`), `components.contenedor_tabla`, `components.select`, `GestorDataTable`, `renderColumnaTrabajador`, `Solicitud`, `mostrarToast`, `leerFiltros`, `inicializarRangoFechasDobleFormato` y `vincularBotonRefrescarTabla`.

---

## Hallazgos Clave de Auditoría (Verificados en Código y BD)

- **Sesión del usuario autenticado:** `App\Services\ContextoSesion::todo()` y `App\config\ClavesSesion` exponen `usuario_id`, `empleado_id`, `nombre_usuario`, `empleado_nombre` y `rol`.
- **Asistencia (`public.detalle_asistencia`):** Columnas verificadas: `dtasistencia_id`, `empleado_id`, `turno`, `fecha`, `hora_entrada`, `hora_salida`, `fecha_salida`. **Hallazgo crítico:** `AsistenciaService::registrarEntrada()` (líneas 313–317) actualmente solo valida jornadas abiertas del día actual (`whereDate('fecha', $dia)`). Para cumplir la regla estricta de negocio debe consultar el **último registro global** del empleado (`ORDER BY fecha DESC, dtasistencia_id DESC LIMIT 1`) y bloquear una nueva entrada siempre que `hora_salida IS NULL`.
- **Menú lateral:**
  - Versión expandida (HTML): `resources/views/layouts/menu_lateral.blade.php` — bloque `asistencias` (líneas 256–278) y bloque `administrador` (líneas 337–360, ya tiene enlaces placeholder `href="#"` para **Base de datos** y **Auditoria**).
  - Versión recogida/colapsada (JS burbuja): `resources/js/menuLateral.js` — `menusData.asistencias` (línea 24) y `menusData.administrador` (líneas 34–37, placeholders `url: '#'`).
- **Auditoría (`public.auditoria`):** 5.000 registros reales, 15 columnas verificadas: `auditoria_id`, `usuario_id` (FK `usuarios`), `codigo`, `accion_realizada` (`INSERT`, `UPDATE`, `DELETE`), `navegador`, `sistema_operativo`, `ip`, `fecha_creacion`, `descripcion`, `datos_usuario` (`jsonb`), `tabla_afectada`, `registro_id`, `datos_anteriores` (`jsonb`), `datos_nuevos` (`jsonb`), `campos_modificados` (`text[]`). Modelo existente: `app/Model/Seguridad/AuditoriaModel.php`. Permiso existente: `auditoria.ver` (`permisos_id = 61`).
- **Respaldo y Restauración (`public.historial_respaldos`):** Tabla **ya existe** en PostgreSQL con columnas `id`, `usuario_id` (FK `usuarios`), `tipo_operacion` (`CHECK IN ('RESPALDO', 'RESTAURACION')`), `formato` (`CHECK IN ('.backup', '.sql')`), `nombre_archivo`, `tamano_bytes`, `creado_en`. Binarios PostgreSQL verificados en `C:\Program Files\PostgreSQL\18\bin\` (`pg_dump.exe`, `pg_restore.exe`, `psql.exe`). Permisos existentes: `respaldoBaseDatos.ver` (`62`) y `restauracionBaseDatos.ver` (`63`).

---

# FASE 1 — Vista Alternativa de Asistencia para Empleados

### Microtarea 1.1: Agregar consulta de estado estricto de marcaje y bloqueo global de salida pendiente en `AsistenciaService`
- **Archivo exacto:** `app/Services/AsistenciaService.php`
- **Bloques / Líneas reutilizadas o tocadas:** `registrarEntrada()` (líneas 279–338) y `registrarSalida()` (líneas 343–374).
- **Cambio exacto:**
  1. En `registrarEntrada()` (líneas 313–325), cambiar la consulta `$abierta` para verificar **cualquier jornada abierta sin salida** del empleado (eliminando `whereDate('fecha', $dia)` y ordenando por `fecha DESC, dtasistencia_id DESC`), impidiendo marcar entrada si el último registro no tiene `hora_salida`.
  2. Agregar el método público `obtenerEstadoMarcajePersonal(int $empleadoId): array` (comentado con `// [ESTADO_ASISTENCIA_EMPLEADO]`):
     - Busca el **último registro** en `detalle_asistencia` del empleado (`ORDER BY fecha DESC, dtasistencia_id DESC LIMIT 1`).
     - Evalúa `$tieneSalidaPendiente = $ultimo !== null && ($ultimo->hora_salida === null || trim((string) $ultimo->hora_salida) === '');`.
     - Verifica también si el empleado posee reposo médico activo hoy (`obtenerReposoActivoEnFecha($empleadoId, date('Y-m-d'))`).
     - Retorna `accion_disponible` (`'SALIDA'` si `$tieneSalidaPendiente`, `'ENTRADA'` en caso contrario), `tiene_salida_pendiente`, `en_reposo`, `reposo`, `ultimo_registro` (fecha visual, hora entrada/salida 12h, turno) y datos básicos del empleado.

### Microtarea 1.2: Agregar endpoints y render de Marcaje Personal en `AsistenciaController` y routers
- **Archivos exactos:**
  - `app/Controller/AsistenciaController.php`
  - `app/router/web.php`
  - `app/router/api.php`
- **Bloques reutilizados:** `BaseController::usuarioActual()`, `ContextoSesion::obtener(ClavesSesion::EMPLEADO_ID)`, `AsistenciaService::registrarEntrada()`, `AsistenciaService::registrarSalida()`.
- **Cambio exacto:**
  1. En `AsistenciaController.php`, agregar 3 métodos comentados con palabras clave (`// [MARCAJE_EMPLEADO]`):
     - `renderMarcajeEmpleado(): void`: obtiene `empleado_id` del usuario autenticado (`ContextoSesion::obtener(ClavesSesion::EMPLEADO_ID)`), consulta `obtenerEstadoMarcajePersonal($empleadoId)` y renderiza `asistencia_empleado`.
     - `estadoMarcajeEmpleado(): void`: `[GET]` devuelve JSON con `obtenerEstadoMarcajePersonal($empleadoId)` del usuario autenticado.
     - `marcarPersonal(): void`: `[POST]` lee el estado real en BD del usuario autenticado:
       - Si `$estado['tiene_salida_pendiente']` es `true`, ejecuta `registrarSalida($empleadoId, date('Y-m-d'), date('H:i:s'))`.
       - Si es `false`, ejecuta `registrarEntrada($empleadoId, 'Diurno', date('Y-m-d'), date('H:i:s'))`.
       - Devuelve el nuevo estado actualizado (`obtenerEstadoMarcajePersonal($empleadoId)`) para transición inmediata del botón.
  2. En `app/router/web.php` (junto a `/asistencia`, línea 97), registrar:
     - `$router->get('/asistencia/empleado', [AsistenciaController::class, 'renderMarcajeEmpleado'])->addMiddleware(SesionMiddleware::class);`
  3. En `app/router/api.php` (bloque Asistencia Diaria, líneas 110–114), registrar:
     - `$router->get('/asistencia/mi-estado', [AsistenciaController::class, 'estadoMarcajeEmpleado']);`
     - `$router->post('/asistencia/marcar', [AsistenciaController::class, 'marcarPersonal']);`

### Microtarea 1.3: Crear la vista minimalista `resources/views/asistencia_empleado.blade.php`
- **Archivo exacto:** `resources/views/asistencia_empleado.blade.php` (nuevo)
- **Componentes reutilizados:** `layouts.app`, `layouts.menu_lateral`, `layouts.header`, tokens de color sólido (`bg-green-600`, `bg-red-600`, `bg-zinc-950`).
- **Cambio exacto:**
  1. Diseñar una vista minimalista centrada en pantalla con:
     - Encabezado compacto con nombre del empleado autenticado, fecha/reloj en tiempo real y badge sólido de estado actual (`En jornada` / `Fuera de jornada`).
     - **Un único botón grande central** (`#btn-marcar-asistencia-empleado`, ej. `h-44 w-44 sm:h-52 sm:w-52 rounded-full` o botón hero de gran formato) cuyo texto y color sólido reflejen el estado real de BD:
       - Si `accion_disponible === 'ENTRADA'`: fondo sólido verde (`bg-green-600 hover:bg-green-700 text-white`), texto **"ENTRADA"**.
       - Si `accion_disponible === 'SALIDA'`: fondo sólido rojo (`bg-red-600 hover:bg-red-700 text-white`), texto **"SALIDA"**.
     - Alerta informativa si tiene reposo médico activo (bloqueando el botón de ENTRADA) y resumen discreto de la última marca (fecha y hora).
  2. Cargar `<script type="module" src="/js/asistencia_empleado.js"></script>` en `@push('scripts')`.

### Microtarea 1.4: Crear `resources/js/asistencia_empleado.js`
- **Archivo exacto:** `resources/js/asistencia_empleado.js` (nuevo)
- **Helpers reutilizados:** `Solicitud` (`/js/class/Solicitud.js`), `mostrarToast` (`/js/components/toast/toast.js`), `crearBadge` (`/js/components/badge/crearBadge.js`).
- **Cambio exacto:**
  1. Implementar reloj en vivo y función `aplicarEstadoMarcaje(estado)` (`// [SINCRONIZAR_BOTON_MARCAJE]`) que actualice texto (`ENTRADA` / `SALIDA`), clases sólidas del botón, badge de estado, bloqueo por reposo y detalle del último marcaje.
  2. Al cargar el DOM, consultar `GET /api/asistencia/mi-estado` para asegurar sincronización real con BD.
  3. Al pulsar `#btn-marcar-asistencia-empleado` (`// [EJECUTAR_MARCAJE]`), deshabilitar temporalmente el botón (evitar doble clic), enviar `POST /api/asistencia/marcar`, mostrar toast de confirmación y aplicar inmediatamente el nuevo estado devuelto (cambiando de **ENTRADA** a **SALIDA** o viceversa).

### Microtarea 1.5: Agregar acceso en el menú lateral (versión normal y recogida)
- **Archivos exactos:**
  - `resources/views/layouts/menu_lateral.blade.php` (bloque `asistencias`, líneas 270–275)
  - `resources/js/menuLateral.js` (`menusData.asistencias`, línea 24)
- **Cambio exacto:**
  1. En `menu_lateral.blade.php` dentro del bloque `data-menu="asistencias"`, agregar el enlace `<a href="/asistencia/empleado" class="py-2 pl-5 text-sm transition-colors text-zinc-400 hover:text-white">Marcar Asistencia</a>`.
  2. En `resources/js/menuLateral.js` línea 24, actualizar `asistencias`:
     ```js
     asistencias: [
       { label: 'Gestionar Asistencias', url: '/asistencia' },
       { label: 'Marcar Asistencia', url: '/asistencia/empleado' },
     ],
     ```

### Microtarea 1.6 — PAUSA OBLIGATORIA (Cambio a Neon) y Pruebas de Fase 1
- **Regla estricta:** Al terminar la Microtarea 1.5, **Hydrogen DEBE DETENERSE** y preguntar al usuario si puede iniciar las pruebas de la Fase 1 (para cambiar el modelo a **Neon**).
- **Pruebas a ejecutar tras la confirmación (en Neon):**
  1. Verificar que un empleado sin salida pendiente visualiza únicamente el botón **"ENTRADA"** y al pulsarlo registra la entrada en `detalle_asistencia` cambiando de inmediato a **"SALIDA"**.
  2. Verificar que si el empleado tiene una asistencia previa (del día actual o de un día anterior) con `hora_salida IS NULL`, la vista muestra exclusivamente **"SALIDA"** y el endpoint bloquea cualquier intento de registrar nueva entrada.
  3. Verificar que al marcar **"SALIDA"**, se actualiza `hora_salida`/`fecha_salida` y el botón vuelve a **"ENTRADA"**.
  4. Verificar navegación desde menú lateral tanto expandido como colapsado (burbuja JS) y ejecutar `composer test`.
- **Gate:** Esperar aprobación explícita del usuario antes de iniciar la **Fase 2**.

---

# FASE 2 — Vista de Auditoría del Sistema

> *Iniciar únicamente después de que la Fase 1 sea probada y aprobada por el usuario.*

### Microtarea 2.1: Actualizar `AuditoriaModel` y crear `app/Services/AuditoriaService.php`
- **Archivos exactos:**
  - `app/Model/Seguridad/AuditoriaModel.php` (actualizar `$fillable` y `$casts` para incluir las columnas verificadas `datos_usuario`, `tabla_afectada`, `registro_id`, `datos_anteriores`, `datos_nuevos`, `campos_modificados`).
  - `app/Services/AuditoriaService.php` (nuevo)
- **Componentes reutilizados:** `DB::table('auditoria')`, `CatalogosService::formatearNombre()`, `CatalogosService::formatearCedula()`, `ExploradorArchivosService::resolverFotoPorCedula()`, `FechaHelper`.
- **Cambio exacto:**
  1. Implementar `resumenMetricas(): array` (`// [METRICAS_AUDITORIA]`): devuelve total de eventos, total `INSERT`, total `UPDATE`, total `DELETE` y eventos de hoy.
  2. Implementar `catalogosFiltros(): array` (`// [CATALOGOS_FILTROS_AUDITORIA]`): devuelve listas de usuarios con nombre de usuario + nombre del empleado (`usuarios` + `empleados` + `personas`), acciones distintas (`INSERT`, `UPDATE`, `DELETE`) y tablas afectadas distintas (`SELECT DISTINCT tabla_afectada`).
  3. Implementar `listarDatatable(array $entrada): array` (`// [DATATABLE_AUDITORIA]`):
     - Consulta Server-Side paginada (5.000+ filas) sobre `auditoria` con `LEFT JOIN usuarios`, `LEFT JOIN empleados`, `LEFT JOIN personas`, `LEFT JOIN nivel_academicos`.
     - Aplica filtros combinables: `usuario_id` (incluyendo opción `'sistema'` para `usuario_id IS NULL`), `accion_realizada`, `tabla_afectada`, `fecha_inicio`, `fecha_fin` y buscador global (`codigo`, `descripcion`, `ip`, `navegador`, `sistema_operativo`, `tabla_afectada`, `registro_id`, `nombre_usuario`, cédula/nombre del empleado).
     - Devuelve **los 15 campos completos de `auditoria`** más los campos del empleado (`empleado_nombre`, `empleado_cedula`, `nivel_academico`, `foto_url`, `nombre_usuario`) para renderizar la columna del empleado con el estándar del sistema.

### Microtarea 2.2: Crear `app/Controller/AuditoriaController.php` y registrar rutas
- **Archivos exactos:**
  - `app/Controller/AuditoriaController.php` (nuevo)
  - `app/router/web.php`
  - `app/router/api.php`
- **Componentes reutilizados:** `BaseController::renderVista()`, `BaseController::responderDataTable()`, `BaseController::jsonOk()`.
- **Cambio exacto:**
  1. Crear `AuditoriaController` con:
     - `render(): void`: pasa `resumen_auditoria` y `filtros_auditoria` (usuarios, acciones, tablas) a `resources/views/auditoria.blade.php`.
     - `datatable(): void`: procesa DataTables Server-Side vía `responderDataTable(...)` adjuntando métricas actualizadas.
     - `show(string $id): void`: devuelve el detalle completo (incluyendo `datos_usuario`, `datos_anteriores`, `datos_nuevos`, `campos_modificados`) para inspección ampliada en modal.
  2. Registrar en `app/router/web.php`:
     - `$router->get('/auditoria', [AuditoriaController::class, 'render'])->addMiddleware(SesionMiddleware::class);`
  3. Registrar en `app/router/api.php`:
     - `$router->post('/auditoria/datatable', [AuditoriaController::class, 'datatable']);`
     - `$router->get('/auditoria/datatable', [AuditoriaController::class, 'datatable']);`
     - `$router->get('/auditoria/@id:[0-9]+', [AuditoriaController::class, 'show']);`

### Microtarea 2.3: Crear la vista `resources/views/auditoria.blade.php`
- **Archivo exacto:** `resources/views/auditoria.blade.php` (nuevo)
- **Componentes reutilizados:** `layouts.app`, `components.datatables_assets`, `components.contenedor_tabla`, `components.select`, `components.modal_detalle`.
- **Cambio exacto:**
  1. **Cards superiores (Bento Grid 12 cols)** respetando simetría y paleta del sistema:
     - Card 1 (`lg:col-span-6`, Hero Oscura `bg-zinc-950`): título **Auditoría del Sistema INCES** y subtítulo descriptivo.
     - Card 2 (`sm:col-span-6 lg:col-span-3`, Marca `bg-marca`): Total de Eventos Auditados + conteo de hoy.
     - Card 3 (`sm:col-span-6 lg:col-span-3`, Blanca `bg-white`): Desglose con badges sólidos (`INSERT` verde, `UPDATE` amarillo, `DELETE` rojo).
  2. **Contenedor de tabla (`components.contenedor_tabla`)** con botón **Refrescar** intacto y barra de filtros variados:
     - `#filtro-auditoria-usuario` (`components.select` con búsqueda: Todos, Sistema/BD, y cada usuario).
     - `#filtro-auditoria-accion` (`components.select`: Todas las acciones, `INSERT`, `UPDATE`, `DELETE`).
     - `#filtro-auditoria-tabla` (`components.select` con búsqueda: Todas las tablas afectadas).
     - `#filtro-auditoria-fecha-inicio` y `#filtro-auditoria-fecha-fin` (rango de fechas doble formato).
  3. **Tabla `#tabla-auditoria`** mostrando **todos los campos de `public.auditoria` + columna de Empleado**:
     - `ID` (`auditoria_id`), `Empleado` (estándar `renderColumnaTrabajador`), `Usuario` (`usuario_id` / `nombre_usuario`), `Fecha` (`fecha_creacion`), `Acción` (`accion_realizada`, badge sólido), `Código` (`codigo`), `Tabla` (`tabla_afectada`), `Reg. ID` (`registro_id`), `Descripción` (`descripcion`), `Campos Mod.` (`campos_modificados`), `IP` (`ip`), `Navegador` (`navegador`), `S.O.` (`sistema_operativo`), `Datos Usuario` (`datos_usuario`), `Datos Ant. / Nuevos` (`datos_anteriores` / `datos_nuevos` con botón negro para inspeccionar JSON completo en `#modal-detalle-auditoria`).
  4. Incluir `@component('components.modal_detalle', ['id' => 'modal-detalle-auditoria', ...])` y cargar `/js/auditoria.js`.

### Microtarea 2.4: Crear `resources/js/templates/tabla_auditoria.js`, `resources/js/auditoria.js` y descriptores en `filtrosTabla.js`
- **Archivos exactos:**
  - `resources/js/utils/filtrosTabla.js` (agregar descriptores `usuarioAuditoria`, `accionAuditoria`, `tablaAuditoria`)
  - `resources/js/templates/tabla_auditoria.js` (nuevo)
  - `resources/js/auditoria.js` (nuevo)
- **Helpers reutilizados:** `GestorDataTable`, `renderColumnaTrabajador`, `crearBadge` (sólido: `INSERT`→`'green'`, `UPDATE`→`'yellow'`, `DELETE`→`'red'`), `crearBotonAccion`, `inicializarSelectsPersonalizados`, `inicializarRangoFechasDobleFormato`, `vincularBotonRefrescarTabla`, `Modal`, `escaparHtml`.
- **Cambio exacto:**
  1. Configurar columnas de `tabla_auditoria.js` (`// [COLUMNAS_AUDITORIA]`) renderizando la columna **Empleado** con `renderColumnaTrabajador` (o badge `'Sistema / BD'` cuando `usuario_id` sea `null`) y todos los campos de `public.auditoria` con formato legible y seguro contra XSS (`escaparHtml`).
  2. Conectar en `auditoria.js` (`// [FILTROS_AUDITORIA]`) todos los filtros, recarga Server-Side, limpieza con **Refrescar** y apertura del modal JSON formateado (`JSON.stringify(..., null, 2)`) para `datos_usuario`, `datos_anteriores` y `datos_nuevos`.

### Microtarea 2.5: Conectar acceso a Auditoría en el menú lateral (HTML y JS)
- **Archivos exactos:**
  - `resources/views/layouts/menu_lateral.blade.php` (línea 355–356: cambiar `href="#"` por `href="/auditoria"` en **Auditoria**)
  - `resources/js/menuLateral.js` (línea 36: cambiar `{ label: 'Auditoria', url: '#' }` por `{ label: 'Auditoría', url: '/auditoria' }`)

### Microtarea 2.6 — PAUSA OBLIGATORIA (Cambio a Neon) y Pruebas de Fase 2
- **Regla estricta:** Al terminar la Microtarea 2.5, **Hydrogen DEBE DETENERSE** y preguntar al usuario si puede iniciar las pruebas de la Fase 2 (para cambiar el modelo a **Neon**).
- **Pruebas a ejecutar tras la confirmación (en Neon):**
  1. Verificar carga Server-Side de `GET/POST /api/auditoria/datatable` con los 5.000+ registros, paginación y buscador.
  2. Verificar filtrado combinado e individual por usuario, tipo de cambio (`INSERT`/`UPDATE`/`DELETE`), tabla afectada y rango de fechas.
  3. Verificar que se muestren todos los campos de `auditoria`, la columna **Empleado** con `renderColumnaTrabajador`, badges sólidos y modal de JSON.
  4. Verificar acceso desde menú lateral expandido y colapsado, y ejecutar `composer test`.
- **Gate:** Esperar aprobación explícita del usuario antes de iniciar la **Fase 3**.

---

# FASE 3 — Vista de Base de Datos (Respaldo y Restauración)

> *Iniciar únicamente después de que la Fase 2 sea probada y aprobada por el usuario.*

### Microtarea 3.1: Crear `app/Services/BaseDatosService.php` (pg_dump, pg_restore/psql e historial)
- **Archivo exacto:** `app/Services/BaseDatosService.php` (nuevo)
- **Tabla verificada reutilizada:** `public.historial_respaldos` (`id`, `usuario_id`, `tipo_operacion`, `formato`, `nombre_archivo`, `tamano_bytes`, `creado_en`).
- **Configuración reutilizada:** `App\Utils\Config` (`database.host`, `database.port`, `database.dbname`, `database.user`, `database.password`).
- **Cambio exacto:**
  1. Implementar resolución segura de binarios PostgreSQL (`// [RESOLVER_BINARIO_PG]`): buscar `pg_dump`, `pg_restore`, `psql` en PATH y en rutas Windows estándar (`C:\Program Files\PostgreSQL\18\bin\`, `17`, `16`, `C:\laragon\bin\postgresql\...`), pasando credenciales vía variable de entorno `PGPASSWORD` en `proc_open` (nunca en línea de comandos visible).
  2. Implementar `generarRespaldo(int $usuarioId, string $formato = '.sql'): array` (`// [RESPALDO_PG_DUMP]`):
     - Valida `$formato` (`'.sql'` o `'.backup'`, respetando `CHECK` de `historial_respaldos`).
     - Genera archivo temporal en `app/storage/respaldos/` con nombre `atlas_talento_humano_YYYYMMDD_HHMMSS{.sql|.backup}` usando `pg_dump` (`--format=plain` para `.sql` o `--format=custom` para `.backup`, con `--clean --if-exists --no-owner --no-privileges`).
     - Registra la operación en `public.historial_respaldos` (`tipo_operacion = 'RESPALDO'`, `formato`, `nombre_archivo`, `tamano_bytes`, `usuario_id`).
     - Retorna ruta temporal y metadatos para descarga HTTP inmediata.
  3. Implementar `restaurarRespaldo(int $usuarioId, array $archivoSubido): array` (`// [RESTAURACION_PG]`):
     - Valida extensión (`.sql` o `.backup`), tamaño permitido y archivo temporal válido.
     - Ejecuta `psql -v ON_ERROR_STOP=1` (para `.sql`) o `pg_restore --clean --if-exists --no-owner --no-privileges` (para `.backup`).
     - Registra la operación en `public.historial_respaldos` (`tipo_operacion = 'RESTAURACION'`, `formato`, `nombre_archivo`, `tamano_bytes`, `usuario_id`).
  4. Implementar `listarHistorial(array $filtros = []): array` y `resumenOperaciones(): array` (`// [HISTORIAL_RESPALDOS]`):
     - Consulta `historial_respaldos` con `LEFT JOIN usuarios`, `LEFT JOIN empleados`, `LEFT JOIN personas`, `LEFT JOIN nivel_academicos`.
     - Soporta filtros por `tipo_operacion` (`RESPALDO`/`RESTAURACION`), `formato` (`.sql`/`.backup`), `usuario_id`, `fecha_inicio`, `fecha_fin`.

### Microtarea 3.2: Crear `app/Controller/BaseDatosController.php` y registrar rutas
- **Archivos exactos:**
  - `app/Controller/BaseDatosController.php` (nuevo)
  - `app/router/web.php`
  - `app/router/api.php`
- **Componentes reutilizados:** `BaseController`, `ContextoSesion::id()`.
- **Cambio exacto:**
  1. Crear `BaseDatosController` con:
     - `render(): void`: pasa `resumen_bd` y `usuarios_bd` a `resources/views/base_datos.blade.php`.
     - `listarHistorial(): void`: `[GET]` devuelve historial filtrado y métricas.
     - `descargarRespaldo(): void`: `[POST]` o `[GET]` ejecuta `generarRespaldo()` y envía el archivo con cabeceras `Content-Type: application/octet-stream` y `Content-Disposition: attachment; filename="..."`.
     - `restaurar(): void`: `[POST]` recibe `$_FILES['archivo_respaldo']`, ejecuta `restaurarRespaldo()` y devuelve JSON estándar.
  2. Registrar en `app/router/web.php`:
     - `$router->get('/base-datos', [BaseDatosController::class, 'render'])->addMiddleware(SesionMiddleware::class);`
  3. Registrar en `app/router/api.php`:
     - `$router->get('/base-datos/historial', [BaseDatosController::class, 'listarHistorial']);`
     - `$router->post('/base-datos/respaldo', [BaseDatosController::class, 'descargarRespaldo']);`
     - `$router->post('/base-datos/restaurar', [BaseDatosController::class, 'restaurar']);`

### Microtarea 3.3: Crear la vista `resources/views/base_datos.blade.php`
- **Archivo exacto:** `resources/views/base_datos.blade.php` (nuevo)
- **Componentes reutilizados:** `layouts.app`, `components.datatables_assets`, `components.contenedor_tabla`, `components.select`, `components.modal_alerta_confirmacion`, `components.alerta_formulario`.
- **Cambio exacto:**
  1. **Cards superiores (Bento Grid 12 cols):**
     - Card 1 (`lg:col-span-6`, Hero Oscura `bg-zinc-950`): título **Base de Datos · Respaldo y Restauración** y subtítulo técnico PostgreSQL.
     - Card 2 (`sm:col-span-6 lg:col-span-3`, Marca `bg-marca`): Total de Respaldos realizados + último respaldo.
     - Card 3 (`sm:col-span-6 lg:col-span-3`, Blanca `bg-white`): Total de Restauraciones + total de operaciones.
  2. **Bloque de acciones principales (2 tarjetas o panel izquierdo `lg:col-span-4`):**
     - **Realizar / Descargar respaldo:** selector de formato (`.sql` / `.backup`) y botón sólido `bg-marca` **Generar y descargar respaldo**.
     - **Cargar y restaurar respaldo:** input de archivo (`accept=".sql,.backup"`) y botón sólido `bg-zinc-900` **Restaurar base de datos** protegido por `@component('components.modal_alerta_confirmacion', ['id' => 'modal-confirmar-restauracion-bd', 'variante' => 'red', ...])`.
  3. **Tabla de historial (`lg:col-span-8`, `components.contenedor_tabla`)** con botón **Refrescar** intacto y filtros:
     - `#filtro-bd-tipo` (`RESPALDO` / `RESTAURACION`), `#filtro-bd-formato` (`.sql` / `.backup`), `#filtro-bd-usuario`, `#filtro-bd-fecha-inicio`, `#filtro-bd-fecha-fin`.
     - Columnas de `#tabla-historial-bd`: `Fecha y Hora`, `Usuario / Empleado` (`renderColumnaTrabajador`), `Operación` (badge sólido: `RESPALDO` `'sky'` / `RESTAURACION` `'yellow'`), `Formato` (badge sólido `'marca'` / `'neutro'`), `Archivo`, `Tamaño`.
  4. Cargar `/js/base_datos.js`.

### Microtarea 3.4: Crear `resources/js/templates/tabla_base_datos.js` y `resources/js/base_datos.js`
- **Archivos exactos:**
  - `resources/js/templates/tabla_base_datos.js` (nuevo)
  - `resources/js/base_datos.js` (nuevo)
- **Helpers reutilizados:** `GestorDataTable`, `Solicitud`, `crearBadge`, `renderColumnaTrabajador`, `crearConfirmadorDialogo`, `mostrarToast`, `inicializarSelectsPersonalizados`, `inicializarRangoFechasDobleFormato`, `vincularBotonRefrescarTabla`.
- **Cambio exacto:**
  1. En `tabla_base_datos.js`, definir las columnas con badges sólidos y formateo legible de `tamano_bytes` (`KB` / `MB`) y `creado_en`.
  2. En `base_datos.js`:
     - Flujo de **Respaldo** (`// [DESCARGAR_RESPALDO]`): `fetch('/api/base-datos/respaldo', { method: 'POST', ... })` → descarga automática del `Blob` con nombre desde `Content-Disposition` → toast de éxito → recarga de historial y métricas.
     - Flujo de **Restauración** (`// [RESTAURAR_RESPALDO]`): validar archivo `.sql`/`.backup` → confirmar con `crearConfirmadorDialogo('#modal-confirmar-restauracion-bd')` → `Solicitud.post('/api/base-datos/restaurar', formData)` → toast + recarga de historial y métricas.
     - Conectar todos los filtros y el botón **Refrescar**.

### Microtarea 3.5: Conectar acceso a Base de Datos en el menú lateral (HTML y JS)
- **Archivos exactos:**
  - `resources/views/layouts/menu_lateral.blade.php` (líneas 353–354: cambiar `href="#"` por `href="/base-datos"` en **Base de datos**)
  - `resources/js/menuLateral.js` (línea 35: cambiar `{ label: 'Base de datos', url: '#' }` por `{ label: 'Base de datos', url: '/base-datos' }`)

### Microtarea 3.6 — PAUSA OBLIGATORIA (Cambio a Neon) y Pruebas de Fase 3
- **Regla estricta:** Al terminar la Microtarea 3.5, **Hydrogen DEBE DETENERSE** y preguntar al usuario si puede iniciar las pruebas de la Fase 3 (para cambiar el modelo a **Neon**).
- **Pruebas a ejecutar tras la confirmación (en Neon):**
  1. Verificar generación y descarga real de respaldo (`.sql` y `.backup`) y registro automático en `public.historial_respaldos`.
  2. Verificar validación de archivo y flujo seguro de restauración (y registro `RESTAURACION` en `public.historial_respaldos`, cuidando no destruir datos de producción — validar preferiblemente con prueba controlada o archivo de respaldo recién generado).
  3. Verificar filtros de la tabla de historial (tipo de operación, formato, usuario y fechas), botón **Refrescar**, menú lateral expandido/colapsado y `composer test`.
- **Gate:** Esperar aprobación final del usuario.

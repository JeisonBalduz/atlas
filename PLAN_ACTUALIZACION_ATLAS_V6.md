# PLAN DE ACTUALIZACIÓN ATLAS V6

> **Propósito:** Plan maestro de ejecución secuencial para **Hydrogen** con micropasos atómicos, verificables y sin pérdida de contexto.
> **Estado:** Listo para ejecución paso a paso (marcar cada `- [ ]` como `- [x]` al completar y verificar).

---

## REGLAS OBLIGATORIAS DE EJECUCIÓN

1. **Zonas prohibidas (ESTRICTO):**
   - **NO tocar** ningún archivo dentro de la carpeta `config/` ni archivos compilados de Tailwind CSS (`public/css/output.css` o equivalentes compilados).
   - **NO crear ni ejecutar** pruebas unitarias ni tests de ningún tipo (ni PHPUnit, ni Pest, ni suites automatizadas).
2. **DRY, SOLID y Cero Sobreingeniería (Pragmatismo):**
   - Antes de crear cualquier clase, método o helper nuevo, verificar si ya existe en `app/Services/`, `app/Utils/`, `app/Controller/` o `resources/js/utils/`.
   - **Eliminación de duplicados reales:** Unificar métodos y funciones que ejecutan la misma lógica con distinto nombre en un archivo o método reutilizable, eliminando las versiones duplicadas.
   - Mantener archivos pequeños y enfocados con una responsabilidad clara, sin abstracciones innecesarias ni capas redundantes.
3. **Nomenclatura y Comentarios:**
   - **Prohibido** usar letras sueltas en parámetros, callbacks o bucles (nada de `(e)`, `(i)`, `(v)`). Usar siempre identificadores descriptivos (`(evento)`, `(empleado)`, `(periodoItem)`, `(fechaInicio)`).
   - Comentar brevemente cada método o función creada o modificada en PHP y JS.
4. **Estética y Formatos Tailwind CSS v4 (Estricto):**
   - Paleta del sistema: `marca` (`#052659`), `green`, `red`, `yellow`, `sky`, `slate-50`, `text-zinc-900`, `text-zinc-500`.
   - Sombras obligatorias en tarjetas/contenedores: `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`.
   - Badges y alertas bajo la regla **`50/200/800`**:
     - **Pendiente / Reposo (amarillo):** `bg-yellow-50 border-yellow-200 text-yellow-800` (o `text-yellow-900` para máxima legibilidad).
     - **Terminado / Bloqueado / Error (rojo):** `bg-red-50 border-red-200 text-red-800`.
     - **Éxito / Activo (verde):** `bg-green-50 border-green-200 text-green-800`.
     - **Informativo / Colectiva (sky):** `bg-sky-50 border-sky-200 text-sky-800`.

---

## HALLAZGOS DE AUDITORÍA DEL REPOSITORIO

### 1. Objetos PostgreSQL y Referencias de Estatus `"Abiertas"` / `"Terminadas"`

| Objeto / Archivo | Ubicación | Comportamiento actual | Impacto en V6 |
|---|---|---|---|
| Vista `public.vw_resumen_vacaciones` | `migrations/20261130130000_vacaciones_colectivas_soporte.pgsql.sql` (L24) | Filtra `pv.estado_vacaciones = 'Abiertas'` | Actualizar a `'Pendiente'` (respetando separación con precarga). |
| Índice parcial `idx_periodo_vacaciones_abiertas` | `migrations/20261202110000_vacaciones_semana_santa_soporte.pgsql.sql` | `WHERE estado_vacaciones = 'Abiertas'` | Recrear índice parcial filtrando `'Pendiente'`. |
| Vista `public.vw_solicitudes_vacaciones` | `migrations/20261202140000_vacaciones_estatus_7_suspendida.pgsql.sql` (L12) | Mapea `estatus = 0` a `'Terminada'` | Estandarizar a `'Terminado'`. |
| Función `public.fn_obtener_historial_vacacion` | `migrations/20261202140000_vacaciones_estatus_7_suspendida.pgsql.sql` (L40) | Mapea `estatus = 0` a `'Terminada'` | Estandarizar a `'Terminado'`. |
| Trigger `public.tg_procesar_descuento_vacaciones` | `migrations/20261202140000_vacaciones_estatus_7_suspendida.pgsql.sql` (L119, L138) | Busca `estado_vacaciones = 'Abiertas'` y al agotar días asigna `'Cerrado'` | Buscar `'Pendiente'` y al llegar a `dias_pendientes = 0` asignar `'Terminado'`. |
| `PeriodoVacacionesModel.php` | `app/Model/Vacaciones/PeriodoVacacionesModel.php` | Constantes `ESTADO_ABIERTAS = 'Abiertas'`, `ESTADO_TERMINADAS = 'Terminadas'`, `ESTADO_PENDIENTE = 'Pendiente'` (usado por precarga) | Separar `ESTADO_PRECARGA = 'Precarga'` para precarga colectiva, dejar `ESTADO_PENDIENTE = 'Pendiente'` para períodos activos con días disponibles y `ESTADO_TERMINADO = 'Terminado'` para períodos finalizados. |
| `VacacionesService::resolverEstatusSolicitudDetalle()` | `app/Services/VacacionesService.php` (L2115-2146) | Retorna `'Abiertas'` si `fecha_final >= hoy` y `'Terminadas'` si `fecha_final < hoy` | Retornar `'Pendiente'` y `'Terminado'`. |
| `VacacionesService::historialIndividualEmpleado()` | `app/Services/VacacionesService.php` (L2160-2195) | No selecciona `fecha_inicio` ni `fecha_fin` de `periodo_vacaciones` | Incluir `pv.fecha_inicio` y `pv.fecha_fin` en el `SELECT` para mostrarlas bajo el año en el modal. |
| `detalles_vacaciones.blade.php` | `resources/views/detalles_vacaciones.blade.php` (L228) | Título `<h4>Historial Vertical por Año</h4>` | Cambiar a `<h4>Historial por año</h4>`. |
| `detalles_vacaciones.js` | `resources/js/detalles_vacaciones.js` (L50-114) | Fallbacks `'Abiertas'` y sin fechas bajo el año en la tarjeta de período | Fallbacks `'Pendiente'`, mostrar `fecha_inicio` y `fecha_fin` en `text-xs text-zinc-500` debajo de `Año XXXX`. |
| `tabla_detalles_vacaciones.js` | `resources/js/templates/tabla_detalles_vacaciones.js` (L72, L96, L136) | Fallbacks `'Abiertas'` | Reemplazar por `'Pendiente'`. |
| `crearBadgeEstatus.js` | `resources/js/components/badge/crearBadgeEstatus.js` | Ya mapea `'pendiente'` -> `'yellow'` y `'terminad'` -> `'red'` | Verificar compatibilidad exacta con `'Pendiente'` y `'Terminado'`. |

> **Nota crítica de integridad en BD (`periodo_vacaciones.estado_vacaciones`):**
> Actualmente la precarga colectiva usa `'Pendiente'` en `periodo_vacaciones.estado_vacaciones` (`listarPrecargaColectiva`, `aprobarPrecargaColectiva`, `resumenColectivasAnio`). Al renombrar `'Abiertas'` -> `'Pendiente'`, si no se distingue la precarga, los registros en borrador de precarga se mezclarían con los períodos activos. Por ello, en Fase 1 y Fase 2 se debe usar `'Precarga'` exclusivamente para los registros aún no aprobados de precarga colectiva, `'Pendiente'` para los períodos vigentes con días disponibles y `'Terminado'` para los culminados.

### 2. Inventario de `app/Utils/` Actual
Archivos existentes:
- `app/Utils/Config.php`
- `app/Utils/DatabaseFactory.php`
- `app/Utils/Env.php`
- `app/Utils/PatronesValidacion.php`
- `app/Utils/Vite.php`

**Conclusión:** No existe ningún validador de disponibilidad de empleados ni helper centralizado de fechas en `app/Utils/`.

### 3. Código Duplicado Real Detectado (PHP y JS)

#### Duplicados en PHP
1. **Consultas repetidas de reposo activo y disponibilidad del empleado:**
   - `AsistenciaService::buscarReposoActivo()` (`app/Services/AsistenciaService.php` L529) es un wrapper privado redundante de `AusenciasRepososService::obtenerReposoActivoEnFecha()`.
   - `AusenciasRepososService::obtenerReposoActivoEnFecha()` (L61) y `AusenciasRepososService::obtenerReposoBloqueanteParaVacaciones()` (L531) consultan las mismas tablas (`ausencia_justificada` + `detalle_reposo` + `tipo_reposos`) con la misma lógica base de rango de fechas.
   - `VacacionesService::obtenerVacacionVigenteBloqueante()` (L224), `empleadoEstaDeVacaciones()` (L286), `empleadoEstaDeVacacionesEntreFechas()` (L295) y `buscarVacacionesActivasSolapadas()` (L1490) repiten consultas similares sobre `solicitud_vacaciones`.
   - **Solución pragmática:** Centralizar las consultas de disponibilidad en `app/Utils/ValidadorDisponibilidadEmpleado.php` y hacer que `VacacionesService`, `AusenciasRepososService` y `AsistenciaService` deleguen allí sin duplicar SQL.
2. **Formateo de fechas repetido en múltiples servicios:**
   - `AsistenciaService::formatearFechaVisual()` (L516), `AusenciasRepososService::formatearFechaIso()` (L98) y conversiones manuales `date('d-m-Y', strtotime(...))` / `substr((string) ..., 0, 10)` en `VacacionesService.php` y `AusenciasRepososService.php`.
   - **Solución pragmática:** Crear `app/Utils/FechaHelper.php` con dos métodos estáticos simples (`aIso(?string $fecha): ?string` y `aVisual(?string $fecha): string`) y reutilizarlos.
3. **Validación de rango de fechas repetida:**
   - `VacacionesService::normalizarRangoFechasPeriodo()` (L1006), `RegistroVacacionesController::validarRangoFechasInput()` (L640) y comparaciones inline `$fechaFinal < $fechaInicio` en `registrarSolicitudVacaciones()` (L406) y `actualizarSolicitud()` (L586).
   - **Solución pragmática:** Unificar validación de rango en `FechaHelper::validarRangoFechas()` (retornando fechas normalizadas o error claro) y eliminar los métodos redundantes.

#### Duplicados en JavaScript
1. **Tres utilidades distintas para calcular edad:**
   - `resources/js/utils/calcularEdad.js` (`calcularEdad(ano, mes, dia)` — usada únicamente en `resources/js/registroEmpleado.js` L15 y L123).
   - `resources/js/utils/edadHelpers.js` (`calcularEdadTexto(fechaValor)` — usada en `editar_empleado.js`, `editar_familiar.js`, `registrar_familiar.js`).
   - `resources/js/utils/reglasFamiliar.js` (`calcularEdadDesdeIso(fechaTexto)` — L5 y L76).
   - **Solución pragmática:** Unificar en `resources/js/utils/edadHelpers.js` exportando `calcularEdadAnios(fechaValor)` y `calcularEdadTexto(fechaValor)`, actualizar los imports en `registroEmpleado.js` y `reglasFamiliar.js`, y eliminar `resources/js/utils/calcularEdad.js`.

---

## FASE 1: Preparación y Actualización de PostgreSQL (Funciones, Triggers, Vistas y Datos)

### 1.1 Verificación previa en PostgreSQL
- [ ] Ejecutar una consulta de inspección en PostgreSQL (vía `psql` o script temporal sin modificar `config/`) para confirmar la definición vigente en la base de datos activa de:
  - `public.vw_resumen_vacaciones`
  - `public.vw_solicitudes_vacaciones`
  - `public.fn_obtener_historial_vacacion`
  - `public.tg_procesar_descuento_vacaciones`
  - Índice `idx_periodo_vacaciones_abiertas`
- [ ] Verificar los valores distintos actuales en `periodo_vacaciones.estado_vacaciones` (`SELECT estado_vacaciones, es_colectiva, COUNT(*) FROM periodo_vacaciones GROUP BY 1, 2;`) para asegurar que los registros en precarga no se confundan con períodos activos.

### 1.2 Actualización de datos y objetos SQL en PostgreSQL
- [ ] Migrar en PostgreSQL los registros existentes de precarga colectiva aún no aprobados de `'Pendiente'` a `'Precarga'` (solo aquellos que correspondan a borradores de precarga colectiva).
- [ ] Migrar en PostgreSQL los registros existentes de `periodo_vacaciones` con `estado_vacaciones = 'Abiertas'` a `'Pendiente'`, y los registros con `estado_vacaciones IN ('Cerrado', 'Terminadas', 'Terminada')` a `'Terminado'`.
- [ ] Actualizar la vista `public.vw_resumen_vacaciones` para filtrar `pv.estado_vacaciones = 'Pendiente'`.
- [ ] Eliminar el índice parcial `idx_periodo_vacaciones_abiertas` y crear el índice equivalente `idx_periodo_vacaciones_pendientes` sobre `periodo_vacaciones` filtrando `WHERE estado_vacaciones = 'Pendiente'`.
- [ ] Actualizar la vista `public.vw_solicitudes_vacaciones` para que el caso `estatus = 0` retorne `'Terminado'` en lugar de `'Terminada'`.
- [ ] Actualizar la función `public.fn_obtener_historial_vacacion` para que el caso `estatus = 0` retorne `'Terminado'` en lugar de `'Terminada'`.
- [ ] Actualizar el trigger `public.tg_procesar_descuento_vacaciones` para que:
  - Busque períodos con `estado_vacaciones = 'Pendiente'` (en vez de `'Abiertas'`).
  - Cuando `dias_pendientes` llegue a `0`, actualice `estado_vacaciones = 'Terminado'` (en vez de `'Cerrado'`).
- [ ] Verificar en PostgreSQL que `SELECT * FROM public.vw_resumen_vacaciones LIMIT 5;` y `SELECT * FROM public.vw_solicitudes_vacaciones LIMIT 5;` se ejecutan sin errores.

---

## FASE 2: Cambio de Estatus `"Abiertas"` -> `"Pendiente"` / `"Terminado"` y Ajustes en `detalles_vacaciones.blade.php` + Modal Historial Individual

### 2.1 Modelos y constantes PHP
- [ ] En `app/Model/Vacaciones/PeriodoVacacionesModel.php`:
  - Definir/normalizar constantes claras:
    - `ESTADO_PRECARGA = 'Precarga'` (borradores de precarga colectiva).
    - `ESTADO_PENDIENTE = 'Pendiente'` (período activo con días pendientes > 0).
    - `ESTADO_TERMINADO = 'Terminado'` (período culminado con días pendientes = 0).
  - Eliminar o marcar obsoletas las constantes `'Abiertas'` y `'Terminadas'` tras reemplazar todas sus referencias.
- [ ] En `app/Model/Vacaciones/SolicitudVacacionesModel.php`:
  - Revisar cualquier constante o texto que devuelva `'Abiertas'` o `'Terminadas'`/`'Terminada'` y estandarizar a `'Pendiente'` y `'Terminado'`.

### 2.2 Servicios y Controladores PHP
- [ ] En `app/Services/VacacionesService.php`:
  - Buscar todas las ocurrencias de `'Abiertas'`, `ESTADO_ABIERTAS`, `'Terminadas'`, `ESTADO_TERMINADAS` y `'Cerrado'` y reemplazarlas por `PeriodoVacacionesModel::ESTADO_PENDIENTE` (`'Pendiente'`) y `PeriodoVacacionesModel::ESTADO_TERMINADO` (`'Terminado'`).
  - En los métodos de precarga colectiva (`listarPrecargaColectiva()`, `aprobarPrecargaColectiva()`, `resumenColectivasAnio()`, `generarPrecargaColectiva()`), actualizar el estado de borrador a `PeriodoVacacionesModel::ESTADO_PRECARGA` (`'Precarga'`) y al aprobar cambiar a `PeriodoVacacionesModel::ESTADO_PENDIENTE` (`'Pendiente'`).
  - En `resolverEstatusSolicitudDetalle()` (L2115-2146): retornar `'Pendiente'` cuando la solicitud aún no termina (`fecha_final >= hoy`) y `'Terminado'` cuando ya culminó (`fecha_final < hoy`). Agregar comentario breve explicando la regla.
  - En `historialIndividualEmpleado()` (L2160-2195): incluir `pv.fecha_inicio` y `pv.fecha_fin` en el `SELECT` de los períodos anuales del trabajador para que lleguen al frontend.
- [ ] En `app/Controller/RegistroVacacionesController.php` (y cualquier otro controlador que filtre o devuelva estatus de vacaciones):
  - Verificar que los filtros por estatus y textos de respuesta usen `'Pendiente'` y `'Terminado'`, sin referencias residuales a `'Abiertas'` o `'Terminadas'`.

### 2.3 Vista `detalles_vacaciones.blade.php` y JavaScript asociado
- [ ] En `resources/views/detalles_vacaciones.blade.php`:
  - Línea 228: cambiar `<h4 class="text-sm font-semibold uppercase tracking-wider text-zinc-700">Historial Vertical por Año</h4>` a `<h4 class="text-sm font-semibold uppercase tracking-wider text-zinc-700">Historial por año</h4>`.
  - Revisar si existe algún filtro `<select>` o etiqueta visible con el texto `"Abiertas"` o `"Terminadas"` en la vista y actualizar a `"Pendiente"` y `"Terminado"`.
- [ ] En `resources/js/detalles_vacaciones.js`:
  - En `renderListaVerticalHistorial()` (L50-78):
    - Reemplazar el fallback `'Abiertas'` en línea 63 por `'Pendiente'`.
    - Justo debajo del bloque donde se renderiza `Año ${escaparHtml(String(periodoItem.periodo ?? '—'))}`, mostrar en texto pequeño (`<p class="text-xs text-zinc-500">...</p>`) la `fecha_inicio` y la `fecha_fin` del período formateadas con `formatearFecha()` (ej. `Del 01/08/2025 al 22/08/2025`, y si ambas son nulas mostrar `Fechas sin definir` o no romper el layout).
    - Reemplazar el fallback `'Abiertas'` en línea 107 (lista de solicitudes) por `'Pendiente'`.
    - Verificar que no existan parámetros de una sola letra y comentar brevemente la función modificada.
- [ ] En `resources/js/templates/tabla_detalles_vacaciones.js`:
  - Líneas 72, 96 y 136: reemplazar los fallbacks `'Abiertas'` por `'Pendiente'`.
  - Verificar que las columnas y badges de estatus deleguen en `crearBadgeEstatus()` para que `"Pendiente"` se pinte en **amarillo** (`bg-yellow-50 border-yellow-200 text-yellow-800`) y `"Terminado"` en **rojo** (`bg-red-50 border-red-200 text-red-800`).
- [ ] En `resources/js/components/badge/crearBadgeEstatus.js`:
  - Confirmar que `'pendiente'` retorna la variante amarilla (`yellow` con texto oscuro `text-yellow-800`/`text-yellow-900` según regla `50/200/800`) y `'terminado'` retorna la variante roja (`red`). Ajustar si alguna variante no cumple estrictamente la regla `50/200/800`.

---

## FASE 3: Validador Modular de Disponibilidad del Empleado (`app/Utils/ValidadorDisponibilidadEmpleado.php`)

### 3.1 Diseño y creación de `app/Utils/ValidadorDisponibilidadEmpleado.php`
- [ ] Crear el archivo `app/Utils/ValidadorDisponibilidadEmpleado.php` en namespace `App\Utils`, inyectando `SimplePdo $db` en el constructor (sin `Flight::`, sin `$_ENV`, limpio y enfocado).
- [ ] Implementar y comentar brevemente los métodos atómicos de consulta:
  - `obtenerReposoActivo(int $empleadoId, ?string $fechaReferencia = null, ?string $fechaFinRango = null): ?array`
    - Consulta `ausencia_justificada` (`tipo_ausencia = 2`, `estatus = 1` / activo) + `detalle_reposo` + `tipo_reposos`.
    - Detecta si el empleado tiene un reposo médico vigente hoy (`fecha_inicio <= hoy <= fecha_fin`) o solapado con el rango solicitado.
  - `obtenerVacacionIndividualActiva(int $empleadoId, ?string $fechaReferencia = null, ?string $fechaFinRango = null, ?int $excluirSolicitudId = null): ?array`
    - Consulta `solicitud_vacaciones` excluyendo estatus inactivos/cancelados/suspendidos/reposo (`estatus NOT IN (0, 6, 7)` o los códigos vigentes de `SolicitudVacacionesModel`).
    - Detecta si el empleado está disfrutando vacaciones individuales hoy (`fecha_hoy <= fecha_final`) o si existe solapamiento con las fechas solicitadas.
  - `obtenerVacacionColectivaActiva(int $empleadoId, ?string $fechaReferencia = null, ?string $fechaFinRango = null): ?array`
    - Consulta `periodo_vacaciones` con `es_colectiva = true` y `estado_vacaciones = 'Pendiente'` (excluyendo `'Precarga'` y `'Terminado'`).
    - Detecta si el empleado está actualmente dentro de una vacación colectiva (`fecha_inicio <= hoy <= fecha_fin`) o si el rango solicitado colisiona con `fecha_inicio..fecha_fin` de la colectiva.
  - `obtenerPermisoSolapado(int $empleadoId, string $fechaInicio, string $fechaFinal): ?array`
    - Consulta `ausencia_justificada` con `tipo_ausencia = 1` (Permiso) y estatus activo (`estatus = 1`).
    - **Regla estricta:** Solo bloquea si las fechas del permiso **se solapan** con `[$fechaInicio, $fechaFinal]` (`fecha_inicio <= $fechaFinal AND fecha_fin >= $fechaInicio`). Si el empleado tiene un permiso en fechas distintas que no coinciden, retorna `null` (permitido).
- [ ] Implementar el método orquestador principal `validarDisponibilidadParaVacaciones(int $empleadoId, string $fechaInicio, string $fechaFinal, ?int $excluirSolicitudId = null): array`:
  - Evalúa en orden las 4 reglas obligatorias:
    1. **Reposo médico activo** -> retorna `['disponible' => false, 'motivo' => 'reposo_activo', 'mensaje' => 'No se puede registrar la solicitud: el trabajador se encuentra de reposo médico activo hasta el DD-MM-YYYY.', 'detalle' => ...]`.
    2. **Vacaciones individuales activas** -> retorna `['disponible' => false, 'motivo' => 'vacaciones_individuales_activas', 'mensaje' => 'No se puede registrar la solicitud: el trabajador posee vacaciones individuales en curso hasta el DD-MM-YYYY.', 'detalle' => ...]`.
    3. **Vacaciones colectivas activas** -> retorna `['disponible' => false, 'motivo' => 'vacaciones_colectivas_activas', 'mensaje' => 'No se puede registrar la solicitud: el trabajador se encuentra en vacaciones colectivas del DD-MM-YYYY al DD-MM-YYYY.', 'detalle' => ...]`.
    4. **Permiso solapado en fechas** -> retorna `['disponible' => false, 'motivo' => 'permiso_solapado', 'mensaje' => 'No se puede registrar la solicitud: las fechas seleccionadas coinciden con un permiso registrado del DD-MM-YYYY al DD-MM-YYYY.', 'detalle' => ...]`.
  - Si pasa las 4 reglas, retorna `['disponible' => true, 'motivo' => null, 'mensaje' => null, 'detalle' => null]`.

### 3.2 Integración en Backend (Service y Controller)
- [ ] Registrar o inyectar `ValidadorDisponibilidadEmpleado` en `VacacionesService` (instanciándolo con `$this->db` o por inyección de dependencias sin tocar `config/`).
- [ ] En `VacacionesService::registrarSolicitudVacaciones()` y `VacacionesService::actualizarSolicitud()`:
  - Reemplazar las llamadas dispersas de validación de reposo/vacación vigente/solapamiento por una sola invocación a `$this->validadorDisponibilidad->validarDisponibilidadParaVacaciones(...)`.
  - Si `disponible === false`, retornar `['ok' => false, 'mensaje' => $resultado['mensaje'], 'motivo' => $resultado['motivo'], 'detalle' => $resultado['detalle']]` (sin duplicar esta validación en el controlador).
- [ ] En `VacacionesService::obtenerSaldoEmpleado()` (usado por `RegistroVacacionesController::saldo()`):
  - Consultar el estado de disponibilidad inmediata del empleado (reposo activo, vacaciones individuales activas, vacaciones colectivas activas) mediante `ValidadorDisponibilidadEmpleado` y exponerlo en la respuesta JSON (`bloqueo_disponibilidad`) para que el frontend muestre la alerta proactiva al seleccionar al trabajador.
- [ ] En `RegistroVacacionesController.php`:
  - Verificar que el controlador delegue al servicio y retorne el `mensaje` específico con código HTTP `422` cuando `disponible === false`.

### 3.3 Integración en Frontend (`registro_vacaciones.blade.php` y `registro_vacaciones.js`)
- [ ] En `resources/views/registro_vacaciones.blade.php`:
  - Verificar que el contenedor de alerta de disponibilidad/bloqueo del formulario siga la regla Tailwind v4 `50/200/800` (`bg-red-50 border-red-200 text-red-800` para bloqueos o `bg-yellow-50 border-yellow-200 text-yellow-800` para advertencias).
- [ ] En `resources/js/registro_vacaciones.js`:
  - Al recibir la respuesta de `/api/vacaciones/saldo`, si viene `bloqueo_disponibilidad` activo (reposo, vacaciones individuales o vacaciones colectivas), mostrar el mensaje específico en la alerta del formulario y deshabilitar el botón de envío.
  - Al enviar el formulario (`POST /api/vacaciones` o edición), si el backend responde con error `422` (incluyendo solapamiento con permiso), mostrar el mensaje exacto devuelto por el servidor mediante `notificarErrorFormulario()` sin mensajes genéricos.
  - Comentar brevemente las funciones modificadas y usar nombres de parámetros descriptivos.

---

## FASE 4: Limpieza de Duplicados Reales y Optimización Global (PHP y JS)

### 4.1 Unificación de Helpers de Fechas en PHP
- [ ] Crear `app/Utils/FechaHelper.php` (namespace `App\Utils`) con 3 métodos estáticos concisos y comentados:
  - `aIso(?string $fecha): ?string` (normaliza a `YYYY-MM-DD`).
  - `aVisual(?string $fecha, string $formato = 'd-m-Y'): string` (formatea para UI/mensajes).
  - `validarRango(string $fechaInicio, string $fechaFinal): array` (valida formato ISO y que `fechaFinal >= fechaInicio`).
- [ ] En `app/Services/AsistenciaService.php`:
  - Eliminar el método privado `formatearFechaVisual()` (L516) y reemplazar sus llamadas por `FechaHelper::aVisual()`.
- [ ] En `app/Services/AusenciasRepososService.php`:
  - Eliminar el método privado `formatearFechaIso()` (L98) y reemplazar sus llamadas y los bloques manuales `date('d-m-Y', strtotime(...))` por `FechaHelper::aIso()` y `FechaHelper::aVisual()`.
- [ ] En `app/Services/VacacionesService.php` y `app/Controller/RegistroVacacionesController.php`:
  - Reemplazar las validaciones duplicadas de rango (`normalizarRangoFechasPeriodo`, `validarRangoFechasInput` y chequeos inline) por `FechaHelper::validarRango()` y eliminar los métodos privados redundantes.

### 4.2 Unificación de Validaciones de Disponibilidad en Servicios PHP
- [ ] En `app/Services/AsistenciaService.php`:
  - Eliminar el wrapper privado `buscarReposoActivo()` (L529) y delegar directamente en `ValidadorDisponibilidadEmpleado::obtenerReposoActivo()` (o en `AusenciasRepososService`).
- [ ] En `app/Services/AusenciasRepososService.php`:
  - Unificar `obtenerReposoActivoEnFecha()` (L61) y `obtenerReposoBloqueanteParaVacaciones()` (L531) delegando en `ValidadorDisponibilidadEmpleado::obtenerReposoActivo()` para evitar dos consultas SQL casi idénticas.
  - Mantener la validación de permisos (no emitir permiso si el empleado está de vacaciones) delegando en `ValidadorDisponibilidadEmpleado`.
- [ ] En `app/Services/VacacionesService.php`:
  - Simplificar `empleadoEstaDeVacaciones()` y `empleadoEstaDeVacacionesEntreFechas()` para que deleguen en `ValidadorDisponibilidadEmpleado`, eliminando el SQL duplicado de `obtenerVacacionVigenteBloqueante()` y `buscarVacacionesActivasSolapadas()`.

### 4.3 Unificación de Utilidades de Edad en JavaScript
- [ ] En `resources/js/utils/edadHelpers.js`:
  - Exportar `calcularEdadAnios(fechaValor)` (acepta `YYYY-MM-DD`, `DD/MM/YYYY` o `(anio, mes, dia)` normalizado) y mantener `calcularEdadTexto(fechaValor)` reutilizando `calcularEdadAnios()`.
  - Comentar brevemente ambas funciones y verificar que no haya variables de una sola letra.
- [ ] En `resources/js/registroEmpleado.js`:
  - Reemplazar el import de `/js/utils/calcularEdad.js` (L15) por `calcularEdadAnios` desde `/js/utils/edadHelpers.js` y actualizar su invocación (L123).
- [ ] En `resources/js/utils/reglasFamiliar.js`:
  - Eliminar la función local duplicada `calcularEdadDesdeIso()` (L5) y reutilizar `calcularEdadAnios` importada desde `/js/utils/edadHelpers.js`.
- [ ] Verificar con búsqueda global en `resources/js/` que ningún otro archivo importe `calcularEdad.js` y eliminar `resources/js/utils/calcularEdad.js`.

### 4.4 Revisión de Nomenclatura y Comentarios
- [ ] Revisar todos los archivos PHP y JS tocados en Fases 2, 3 y 4 para confirmar:
  - Cero parámetros o variables de bucle de una sola letra (`(e)`, `(i)`, `(v)`).
  - Todos los métodos y funciones creados o modificados tienen un comentario breve y claro.

---

## FASE 5: Verificación Funcional y de Integridad (Sin Tests Unitarios)

### 5.1 Verificación de Sintaxis Estática (PHP y JS)
- [ ] Ejecutar `php -l` sobre todos los archivos PHP creados o modificados (`app/Utils/ValidadorDisponibilidadEmpleado.php`, `app/Utils/FechaHelper.php`, `app/Model/Vacaciones/PeriodoVacacionesModel.php`, `app/Model/Vacaciones/SolicitudVacacionesModel.php`, `app/Services/VacacionesService.php`, `app/Services/AusenciasRepososService.php`, `app/Services/AsistenciaService.php`, `app/Controller/RegistroVacacionesController.php`).
- [ ] Ejecutar `node --input-type=module --check` (o verificación de sintaxis ESM) sobre todos los archivos JS modificados (`detalles_vacaciones.js`, `tabla_detalles_vacaciones.js`, `registro_vacaciones.js`, `edadHelpers.js`, `reglasFamiliar.js`, `registroEmpleado.js`).

### 5.2 Verificación Funcional en Navegador (UI + Red + Consola)
- [ ] Abrir `detalles_vacaciones.blade.php` y comprobar:
  - Los períodos y solicitudes activas muestran el badge **"Pendiente"** en **amarillo** (`bg-yellow-50 border-yellow-200 text-yellow-800`).
  - Los períodos y solicitudes finalizadas muestran el badge **"Terminado"** en **rojo** (`bg-red-50 border-red-200 text-red-800`).
  - No aparece el texto `"Abiertas"` ni `"Terminadas"` en badges ni filtros.
- [ ] Abrir el modal **"Historial Individual"** en `detalles_vacaciones.blade.php`, seleccionar un trabajador y comprobar:
  - El encabezado dice exactamente **"Historial por año"** (no `"Historial Vertical por Año"`).
  - Debajo de cada año (`Año 2025`, etc.) aparece la `fecha_inicio` y `fecha_fin` en texto pequeño (`text-xs text-zinc-500`).
  - Los badges del historial respetan amarillo (**Pendiente**) y rojo (**Terminado**).
- [ ] Abrir `registro_vacaciones.blade.php` y probar las 4 validaciones de disponibilidad:
  1. Empleado con **reposo médico activo** -> bloqueado con mensaje específico en alerta `50/200/800`.
  2. Empleado con **vacaciones individuales activas** -> bloqueado con mensaje específico.
  3. Empleado en **vacaciones colectivas activas** -> bloqueado con mensaje específico.
  4. Empleado con **permiso registrado**:
     - Si las fechas de la nueva vacación **coinciden/se solapan** con el permiso -> bloqueado con mensaje específico.
     - Si las fechas **no coinciden** con el permiso -> permitido normalmente.
- [ ] Verificar en DevTools del navegador:
  - **0 errores** en la consola de JavaScript.
  - **0 respuestas HTTP 404 o 500** en la pestaña Network al navegar por Detalles de Vacaciones, Historial Individual, Registro de Vacaciones y Registro de Empleado.

### 5.3 Verificación de Zonas Prohibidas
- [ ] Ejecutar `git status` y confirmar que:
  - Ningún archivo dentro de `config/` fue modificado.
  - Ningún archivo compilado de Tailwind CSS fue modificado.
  - No se crearon archivos de pruebas unitarias ni tests.

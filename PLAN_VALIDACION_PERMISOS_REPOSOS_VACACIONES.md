# PLAN_VALIDACION_PERMISOS_REPOSOS_VACACIONES.md

> **Documento ejecutable paso a paso para Gemini 4 Hydrogen (modo High).**  
> Ejecutar **secuencialmente**, marcando cada checkbox (`- [x]`) solo al completar y verificar el micropaso correspondiente.

---

## REGLAS OBLIGATORIAS DE ARQUITECTURA, DISEÑO Y CÓDIGO

1. **Auditar antes de modificar (Cero duplicación):**
   - Toda la lógica ya existente en PostgreSQL, Services, Controllers y JS fue auditada en la **Fase 1**. Reutiliza y ajusta las piezas existentes (`AusenciasRepososService`, `VacacionesService`, `fn_reintegrar_vacaciones_por_reposo`, `Modal.js`, `crearAlertaConfirmacion`). **NO dupliques** reglas ni consultas que ya existen.
2. **Zonas estrictamente prohibidas:**
   - **NO tocar** `app/config/` (ni `config/`) ni archivos compilados de Tailwind CSS (`resources/css/output.css`, `public/build/*`, `public/css/output.css`).
   - **NO crear** pruebas unitarias, archivos de tests ni archivos de migraciones SQL.
3. **DRY, SOLID y código limpio (PHP y JS):**
   - Centraliza todas las reglas de validación cruzada en `app/Services/` (`AusenciasRepososService` y `VacacionesService`). Los controladores únicamente coordinan request/response y delegan al Service.
   - Todas las consultas a PostgreSQL deben estar **parametrizadas** y optimizadas (seleccionar columnas explícitas, evitar `SELECT *` y consultas N+1).
   - **Nomenclatura estricta:** Prohibido usar iniciales sueltas en parámetros, callbacks o bucles (nada de `(e)`, `(i)`, `(v)`, `(el)`, `$r`, `$id` genérico donde sea ambiguo). Usa nombres descriptivos en español (`(evento)`, `(empleado)`, `(reposoActivo)`, `(solicitudVacacion)`, `(indice)`).
   - **Comentarios obligatorios:** Todo método o función creada o modificada en PHP y JS debe incluir un comentario breve y claro explicando qué acción realiza.
4. **Estética Tailwind Flux (modales, alertas y botones):**
   - Paleta del proyecto: `marca` (`#052659`), `green`, `red`, `yellow`, `sky`, fondo `slate-50`, texto principal `text-zinc-900`, secundario `text-zinc-500`.
   - Sombras obligatorias en tarjetas/botones elevados: `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`.
   - Botones sólidos con el hover unificado del sistema (`transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2`).
   - Alertas con la regla estricta **`50/200/800`** (ej. `bg-red-50 border-red-200 text-red-800` o `bg-yellow-50 border-yellow-200 text-yellow-800`).

---

## FASE 1: Auditoría Completa del Estado Actual (Referencia de No-Duplicación)

Esta sección documenta lo encontrado en el repositorio antes de cualquier edición para evitar duplicar lógica o romper flujos existentes.

### 1.1 Inventario de lo que YA existe en PostgreSQL, PHP y JS

| Área | Ubicación exacta | Qué hace hoy | Decisión en este plan |
|---|---|---|---|
| Reposo activo por fecha | `app/Services/AusenciasRepososService.php` (`obtenerReposoActivoEnFecha`, L53–85) | Consulta `ausencia_justificada` (`tipo_ausencia = 2`) + `detalle_reposo` + `tipo_reposos` para una fecha puntual. Solo lo usa `AsistenciaService`. | **Reutilizar y ampliar** con un método que cubra reposo vigente (`fecha_fin >= hoy`) o solapado con un rango de vacaciones. |
| Registro de solicitud de vacaciones | `public.fn_registrar_solicitud_vacaciones` (PostgreSQL) + `app/Services/VacacionesService.php` (`registrarSolicitudVacaciones`, L330–351) | Valida solo `dias_solicitados > 0` y saldo en `periodo_vacaciones`. **NO valida reposos activos.** | **Ajustar en `VacacionesService`** (y en `actualizarSolicitud`, L492) para bloquear si existe reposo vigente/solapado. |
| Saldo de vacaciones al seleccionar empleado | `app/Controller/RegistroVacacionesController.php` (`saldo`, L284–315) + `resources/js/registro_vacaciones.js` (`consultarSaldoEmpleado`, L300–336) | Devuelve `dias_pendientes`, `periodos_pendientes` y `resumen_periodos`. **NO informa si el empleado tiene reposo activo.** | **Ampliar respuesta JSON** con `reposo_activo` y mostrar alerta roja (`50/200/800`) + bloqueo de envío en frontend. |
| Botón y flujo "Reanudar" en Permisos y Reposos | `resources/js/templates/tabla_ausencias.js` (L74–82), `resources/js/registro_ausencia.js` (L185–210, L390–428, L437), `resources/views/registro_ausencia.blade.php` (L299, L395–415), `app/router/api.php` (L73), `app/Controller/RegistroAusenciaController.php` (L379–404), `app/Services/AusenciasRepososService.php` (L341–426) | Permite acortar ausencias e intenta devolver días o suspender vacaciones desde el botón "Reanudar". | **Eliminar completamente** (regla de negocio: al finalizar un permiso o reposo no se descuentan ni devuelven días). |
| Reintegro de vacaciones por reposo (Cláusula 61) | `public.fn_reintegrar_vacaciones_por_reposo` (PostgreSQL) + `AusenciasRepososService::reintegrarVacacionesPorReposo` + `RegistroAusenciaController::store` (L298–304) y `AusenciasRepososService::actualizarAusencia` (L322–328) | Busca `solicitud_vacaciones` con `estatus IN (2, 4)` solapadas con el reposo, devuelve días a `periodo_vacaciones` (reabre `'Cerrado'` a `'Abiertas'`), cambia estatus a `6` (disparando `tg_procesar_descuento_vacaciones` → `historial_vacaciones`) e inserta en `detalle_solicitud_reposo`. | **Conservar y blindar:** hoy corre **en silencio sin confirmación del usuario** y sin guardia de idempotencia si se edita un reposo ya vinculado en `detalle_solicitud_reposo`. |
| Trigger de descuento e historial | `public.tg_procesar_descuento_vacaciones` (AFTER UPDATE en `solicitud_vacaciones`) | Registra `historial_vacaciones` al cambiar estatus (incluyendo `6`: *"Vacación suspendida / interrumpida por reposo médico"*) y descuenta días al aprobar (`estatus = 2` sin gerencia o `estatus = 4` con gerencia). | **No modificar.** Respetar su flujo al pasar a `estatus = 6`. |

### 1.2 Checklist de confirmación de estado inicial

- [x] **1.2.1** Confirmar que `app/Services/AusenciasRepososService.php` contiene `obtenerReposoActivoEnFecha` (L53–85) y `reanudarAusencia` (L341–426).
- [x] **1.2.2** Confirmar que `app/Services/VacacionesService.php` contiene `registrarSolicitudVacaciones` (L330–351) y `actualizarSolicitud` (L492–613).
- [x] **1.2.3** Confirmar que `app/Controller/RegistroAusenciaController.php` invoca `reintegrarVacacionesPorReposo` en `store()` (L298–304) y tiene `reanudar()` (L379–404).
- [x] **1.2.4** Confirmar que `app/router/api.php` tiene la ruta `POST /ausencias/reanudar/@id:[0-9]+` (L73).

---

## FASE 2: Validación Estricta de Reposo Activo → Solicitud de Vacaciones

**Regla de negocio:** Un trabajador con un **reposo médico activo** (cuya `fecha_fin` aún no ha culminado respecto a la fecha actual, o que se solape con el período vacacional solicitado) **NO puede solicitar ni registrar vacaciones** hasta que el reposo haya culminado. El sistema debe bloquear el registro tanto en backend como en frontend e informar claramente la **fecha de culminación del reposo**.

### 2.1 Backend — Método centralizado en `AusenciasRepososService`

- [x] **2.1.1** Abrir `app/Services/AusenciasRepososService.php` y ubicar el método `obtenerReposoActivoEnFecha` (L53–85).
- [x] **2.1.2** Inmediatamente debajo de `obtenerReposoActivoEnFecha`, crear el método público documentado `obtenerReposoBloqueanteParaVacaciones(int $empleadoId, ?string $fechaInicioVacacion = null, ?string $fechaFinVacacion = null): ?array` que:
  - Retorne `null` si `$empleadoId <= 0`.
  - Calcule `$fechaHoy = date('Y-m-d')`.
  - Consulte `ausencia_justificada` (`tipo_ausencia = 2`, `empleado_id = $empleadoId`) con `leftJoin` a `detalle_reposo` y `tipo_reposos`, seleccionando únicamente: `ausencia_justificada.ausencia_id`, `ausencia_justificada.fecha_inicio`, `ausencia_justificada.fecha_fin`, `tipo_reposos.reposo`.
  - Aplique la condición agrupada (`where(function ($consulta) ...)`):
    1. Reposo actualmente activo o aún no culminado: `ausencia_justificada.fecha_fin >= $fechaHoy` (y `ausencia_justificada.fecha_inicio <= $fechaHoy` para reposo en curso; o si `$fechaInicioVacacion` y `$fechaFinVacacion` vienen informados, también cualquier reposo cuya `fecha_fin >= $fechaHoy` o cuyo rango solape con `[$fechaInicioVacacion, $fechaFinVacacion]`: `fecha_inicio <= $fechaFinVacacion AND fecha_fin >= $fechaInicioVacacion`).
  - Ordene por `ausencia_justificada.fecha_fin DESC` y tome el primer registro (`first(...)`).
  - Si existe, retorne el arreglo tipado:
    ```php
    [
        'activo' => true,
        'ausencia_id' => (int) $reposoEncontrado->ausencia_id,
        'fecha_inicio' => substr((string) $reposoEncontrado->fecha_inicio, 0, 10),
        'fecha_fin' => substr((string) $reposoEncontrado->fecha_fin, 0, 10),
        'fecha_fin_visual' => date('d-m-Y', strtotime(substr((string) $reposoEncontrado->fecha_fin, 0, 10))),
        'tipo_reposo' => (string) ($reposoEncontrado->reposo ?? 'Reposo médico'),
    ]
    ```
- [x] **2.1.3** Agregar en `app/Services/AusenciasRepososService.php` un método auxiliar estático o de instancia `construirMensajeBloqueoVacacionesPorReposo(array $reposoActivo): string` con comentario descriptivo que devuelva un mensaje claro en español:
  `"El trabajador posee un reposo médico activo ({$reposoActivo['tipo_reposo']}) vigente hasta el {$reposoActivo['fecha_fin_visual']}. No puede solicitar ni registrar vacaciones hasta que culmine su reposo."`

### 2.2 Backend — Bloqueo en `VacacionesService` y reporte en `RegistroVacacionesController`

- [x] **2.2.1** Abrir `app/Services/VacacionesService.php` y verificar las propiedades e inyección del constructor (o si no tiene constructor, agregar `private AusenciasRepososService $ausenciasRepososService` con valor por defecto `new AusenciasRepososService()` o inyectado vía Dice para mantener compatibilidad total con los controladores existentes).
- [x] **2.2.2** En `VacacionesService::registrarSolicitudVacaciones(...)` (L330–351), **antes** de ejecutar `public.fn_registrar_solicitud_vacaciones(...)`:
  - Invocar `$reposoActivo = $this->ausenciasRepososService->obtenerReposoBloqueanteParaVacaciones($empleadoId, $fechaInicio, $fechaFinal);`.
  - Si `$reposoActivo !== null`, lanzar `new InvalidArgumentException($this->ausenciasRepososService->construirMensajeBloqueoVacacionesPorReposo($reposoActivo), 422);`.
- [x] **2.2.3** En `VacacionesService::actualizarSolicitud(...)` (L492–506), **antes** de abrir la transacción:
  - Invocar `$reposoActivo = $this->ausenciasRepososService->obtenerReposoBloqueanteParaVacaciones($empleadoId, $fechaInicio, $fechaFinal);`.
  - Si `$reposoActivo !== null`, lanzar `new InvalidArgumentException($this->ausenciasRepososService->construirMensajeBloqueoVacacionesPorReposo($reposoActivo), 422);`.
- [x] **2.2.4** Abrir `app/Controller/RegistroVacacionesController.php`:
  - Verificar si ya inyecta `AusenciasRepososService` en su constructor; si no, agregarlo como parámetro opcional/inyectado (`?AusenciasRepososService $ausenciasRepososService = null`, inicializando `$this->ausenciasRepososService = $ausenciasRepososService ?? new AusenciasRepososService()`).
  - En el método `saldo(string $empleadoId)` (L284–315): consultar `$reposoActivo = $this->ausenciasRepososService->obtenerReposoBloqueanteParaVacaciones($id);` e incluir en el `jsonOk([...])`:
    - `'reposo_activo' => $reposoActivo`
    - `'mensaje_bloqueo_reposo' => $reposoActivo !== null ? $this->ausenciasRepososService->construirMensajeBloqueoVacacionesPorReposo($reposoActivo) : null`
  - En el método `store()` (L388–440): verificar que el `catch (InvalidArgumentException $excepcionValidacion)` retorne HTTP `422` con `$excepcionValidacion->getMessage()` (ya existente; confirmar que no sea sobreescrito por un mensaje genérico).

### 2.3 Frontend — Alerta visual y bloqueo en el formulario de vacaciones

- [x] **2.3.1** Abrir `resources/views/registro_vacaciones.blade.php` y ubicar `#tarjeta-saldo-vacaciones` (L100–111).
- [x] **2.3.2** Debajo de `</article>` (`#tarjeta-saldo-vacaciones`, L111), agregar un contenedor de alerta oculto por defecto con estética Tailwind Flux `50/200/800`:
  ```blade
  {{-- Alerta de bloqueo por reposo médico activo --}}
  <article
      id="alerta-reposo-activo-vacaciones"
      role="alert"
      class="hidden rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-[0_15px_30px_rgba(0,0,0,0.05)]"
  >
      <div class="flex items-start gap-3">
          <i data-lucide="shield-alert" class="mt-0.5 h-5 w-5 shrink-0 text-red-600" aria-hidden="true"></i>
          <div class="space-y-1">
              <p class="font-semibold text-red-800">Solicitud bloqueada por reposo médico activo</p>
              <p id="texto-alerta-reposo-vacaciones" class="text-xs leading-relaxed text-red-800"></p>
          </div>
      </div>
  </article>
  ```
- [x] **2.3.3** Abrir `resources/js/registro_vacaciones.js`:
  - Declarar las referencias DOM: `const alertaReposoActivo = document.getElementById('alerta-reposo-activo-vacaciones');`, `const textoAlertaReposo = document.getElementById('texto-alerta-reposo-vacaciones');`, y el estado `let reposoActivoEmpleado = null;`.
  - Crear una función flecha documentada `actualizarEstadoBloqueoReposo = (reposoActivo, mensajeBloqueo = '') => { ... }` que:
    - Guarde `reposoActivoEmpleado = reposoActivo || null;`.
    - Obtenga el botón submit de `#formulario-vacaciones`.
    - Si `reposoActivoEmpleado` existe: muestre `alertaReposoActivo` (`classList.remove('hidden')`), asigne el texto informativo con la fecha de culminación (`mensajeBloqueo || ...`) en `textoAlertaReposo`, deshabilite el botón submit (`disabled = true`) y aplique clases visuales de estado deshabilitado (`opacity-60 cursor-not-allowed`).
    - Si no existe: oculte `alertaReposoActivo`, limpie `textoAlertaReposo`, habilite el botón submit y restaure las clases normales.
  - Invocar `actualizarEstadoBloqueoReposo(null)` al inicio de `consultarSaldoEmpleado` (L300) y cuando se limpie/resetee el formulario (L766–779).
  - Dentro de `consultarSaldoEmpleado` (L321–336), leer `saldo.reposo_activo` y `saldo.mensaje_bloqueo_reposo` e invocar `actualizarEstadoBloqueoReposo(saldo.reposo_activo, saldo.mensaje_bloqueo_reposo)`.
  - En el handler `submit` de `#formulario-vacaciones` (L701–746), agregar una validación inmediata antes de enviar la petición: si `reposoActivoEmpleado` existe, invocar `notificarErrorFormulario(formulario, textoAlertaReposo?.textContent || 'El trabajador posee un reposo médico activo y no puede solicitar vacaciones hasta su culminación.')` y hacer `return;`.
- [x] **2.3.4** Verificación rápida de Fase 2:
  - Revisar sintaxis PHP (`php -l app/Services/AusenciasRepososService.php app/Services/VacacionesService.php app/Controller/RegistroVacacionesController.php`).
  - Comprobar que seleccionar un empleado con reposo vigente muestra `#alerta-reposo-activo-vacaciones` con la fecha de culminación y bloquea el botón de envío.

---

## FASE 3: Limpieza del Botón "Reanudar" en Permisos y Reposos

**Regla de negocio:** En el módulo de **Permisos y Reposos**, al finalizar un permiso o reposo **NO se descuentan ni devuelven días**. Se elimina por completo el botón `"Reanudar"` y todo código muerto asociado en frontend, vistas, rutas, controlador y servicio.

### 3.1 Frontend — Eliminar botón, modal y listeners de "Reanudar"

- [x] **3.1.1** Abrir `resources/js/templates/tabla_ausencias.js` (L58–83) y **eliminar** el objeto `crearBotonAccion({ accion: 'reanudar', ... })` (L74–82), dejando únicamente los botones `Ver` (`mostrar`) y `Editar` (`editar`).
- [x] **3.1.2** Abrir `resources/js/registro_ausencia.js`:
  - Eliminar la función `construirNodoReanudarAusencia` (L184–210).
  - Eliminar la función `abrirModalReanudarAusencia` (L390–428).
  - En `alAccionar` de `GestorDataTable` (L434–438), eliminar la línea `if (accion === 'reanudar') return abrirModalReanudarAusencia(registro);`.
  - Mantener el import de `crearAlertaConfirmacion` (L4), ya que se reutilizará en la **Fase 4** para el modal de confirmación de choque de reposo con vacaciones.
- [x] **3.1.3** Abrir `resources/views/registro_ausencia.blade.php`:
  - Actualizar el comentario (L295) y el subtítulo del componente `#modal-accion-ausencia` (L299) de `'Edita o reanuda anticipadamente la ausencia seleccionada.'` a `'Edita los datos de la ausencia seleccionada.'`.
  - Eliminar completamente el bloque `<template id="tpl-form-reanudar-ausencia">...</template>` (L395–415).

### 3.2 Backend — Eliminar ruta, endpoint de controlador y lógica en servicio

- [x] **3.2.1** Abrir `app/router/api.php` y eliminar la línea 73: `$router->post('/ausencias/reanudar/@id:[0-9]+', [RegistroAusenciaController::class, 'reanudar']);`.
- [x] **3.2.2** Abrir `app/Controller/RegistroAusenciaController.php` y eliminar el método `public function reanudar(string $id): void` (L379–404).
- [x] **3.2.3** Abrir `app/Services/AusenciasRepososService.php`:
  - Eliminar el método `public function reanudarAusencia(...)` (L341–426).
  - Actualizar el docblock de la clase (L15) removiendo la palabra `reanudación`.
  - Verificar que no queden `use` sin utilizar en el encabezado del archivo.
- [x] **3.2.4** Buscar en todo el repositorio (`resources/` y `app/`) cualquier referencia residual a `reanudar-fecha`, `form-reanudar-ausencia`, `tpl-form-reanudar-ausencia`, `abrirModalReanudarAusencia`, `reanudarAusencia` o `/api/ausencias/reanudar` y confirmar que el resultado sea **0 coincidencias**.
- [x] **3.2.5** Verificar sintaxis PHP (`php -l app/router/api.php app/Controller/RegistroAusenciaController.php app/Services/AusenciasRepososService.php`).

---

## FASE 4: Flujo de Choque de Reposo Médico con Vacaciones Activas (Cláusula 61 INCES)

**Regla de negocio:** Al registrar (o editar fechas de) un **reposo médico** (`tipo_ausencia = 2`) cuyas fechas coincidan o se solapen con **vacaciones activas** (`solicitud_vacaciones` en `estatus IN (2, 4)`), el sistema debe:
1. **Detectar el cruce previamente** y mostrar un **modal de confirmación claro** indicando los datos de las vacaciones afectadas.
2. **Si el usuario confirma:**
   - Registrar/actualizar el reposo médico.
   - Suspender/interrumpir las vacaciones afectadas (`estatus = 6`) y devolver los días no disfrutados al saldo del trabajador en `periodo_vacaciones` reutilizando `fn_reintegrar_vacaciones_por_reposo` con **guardia de idempotencia** (nunca duplicar devoluciones si ese reposo o solicitud ya fue procesado en `detalle_solicitud_reposo`).
3. **Si el usuario cancela:**
   - Abortar la operación sin modificar las vacaciones ni crear/modificar el reposo médico.

### 4.1 Backend — Detección de vacaciones solapadas e idempotencia en Services

- [x] **4.1.1** Abrir `app/Services/VacacionesService.php` y agregar el método público documentado `buscarVacacionesActivasSolapadas(int $empleadoId, string $fechaInicioReposo, string $fechaFinReposo): array`:
  - Validar que `$empleadoId > 0`, `$fechaInicioReposo !== ''`, `$fechaFinReposo !== ''` y `$fechaFinReposo >= $fechaInicioReposo`; si no, retornar `[]`.
  - Consultar `solicitud_vacaciones` con columnas explícitas (`solicitud_vacaciones_id`, `estatus`, `fecha_inicio`, `fecha_final`, `dias_solicitado`, `dias_afectados`) donde:
    - `empleado_id = $empleadoId`
    - `estatus IN (2, 4)` (vacaciones aprobadas por RRHH o Gerencia)
    - `fecha_inicio <= $fechaFinReposo`
    - `fecha_final >= $fechaInicioReposo`
  - Ordenar por `fecha_inicio ASC`.
  - Para cada solicitud encontrada, calcular el rango de cruce (`max(fecha_inicio_vacacion, fecha_inicio_reposo)` hasta `min(fecha_final_vacacion, fecha_fin_reposo)`) y retornar un arreglo estructurado con:
    - `solicitud_vacaciones_id` (int)
    - `estatus` (int)
    - `estatus_texto` (`'Aprobada por RRHH'` si 2, `'Aprobada por Gerencia'` si 4)
    - `fecha_inicio` (ISO `YYYY-MM-DD`) y `fecha_inicio_visual` (`DD-MM-YYYY`)
    - `fecha_final` (ISO `YYYY-MM-DD`) y `fecha_final_visual` (`DD-MM-YYYY`)
    - `dias_solicitado` (int)
    - `inicio_cruce_visual` (`DD-MM-YYYY`) y `fin_cruce_visual` (`DD-MM-YYYY`)
- [x] **4.1.2** Abrir `app/Services/VacacionesService.php` (`reintegrarVacacionesPorReposo`) y ubicar `reintegrarVacacionesPorReposo(int $empleadoId, string $fechaInicioReposo, string $fechaFinReposo, int $detalleReposoId): string`:
  - Agregar **guardia de idempotencia** al inicio del método: consultar si ya existe un registro en `detalle_solicitud_reposo` para `dtreposo_id = $detalleReposoId`:
    ```php
    $yaProcesado = DB::table('detalle_solicitud_reposo')
        ->where('dtreposo_id', $detalleReposoId)
        ->exists();
    if ($yaProcesado) {
        return 'Este reposo médico ya aplicó previamente el reintegro de vacaciones; no se duplicó la devolución de días.';
    }
    ```
  - Agregar comentario claro explicando que esta guardia evita devoluciones duplicadas al editar un reposo ya vinculado.
- [x] **4.1.3** En `AusenciasRepososService::actualizarAusencia(...)` (L320–330):
  - Agregar un parámetro opcional `bool $confirmarInterrupcionVacaciones = false` (manteniendo compatibilidad).
  - Si es un reposo (`$tipoActual === 2`), verificar con `VacacionesService::buscarVacacionesActivasSolapadas(...)` si las nuevas fechas cruzan con vacaciones activas que aún no hayan sido vinculadas a este `dtreposo_id`.
  - Si hay cruce y `$confirmarInterrupcionVacaciones === false`, lanzar una excepción controlada (o retornar estado que el controlador convierta en HTTP `409` con `requiere_confirmacion: true` y el listado de `vacaciones_afectadas`) **antes** de actualizar la ausencia.
  - Si `$confirmarInterrupcionVacaciones === true` (o no hay cruce), ejecutar la actualización dentro de la transacción y, si hubo cruce, invocar `reintegrarVacacionesPorReposo(...)`.

### 4.2 Backend — Endpoint de pre-verificación y blindaje en `RegistroAusenciaController`

- [x] **4.2.1** Abrir `app/router/api.php` y registrar la ruta de pre-verificación antes de las rutas con `@id`:
  ```php
  $router->get('/ausencias/verificar-cruce-vacaciones', [RegistroAusenciaController::class, 'verificarCruceVacaciones']);
  ```
- [x] **4.2.2** Abrir `app/Controller/RegistroAusenciaController.php`:
  - Asegurar que el controlador tenga acceso a `VacacionesService` (inyectado en el constructor con default `new VacacionesService()`).
  - Crear el método público documentado `public function verificarCruceVacaciones(): void`:
    - Leer `empleado_id`, `fecha_inicio`, `fecha_fin` de `$this->app->request()->query`.
    - Validar `empleado_id > 0` y fechas válidas con `fecha_fin >= fecha_inicio`; si faltan o son inválidas, responder `422`.
    - Invocar `$vacacionesAfectadas = $this->vacacionesService->buscarVacacionesActivasSolapadas($empleadoId, $fechaInicio, $fechaFin);`.
    - Responder con `jsonOk(['tiene_cruce' => $vacacionesAfectadas !== [], 'vacaciones_afectadas' => $vacacionesAfectadas])`.
- [x] **4.2.3** Blindar `RegistroAusenciaController::store()` (L175–315):
  - Leer la bandera booleana `$confirmarInterrupcion = filter_var($datos['confirmar_interrupcion_vacaciones'] ?? false, FILTER_VALIDATE_BOOLEAN);`.
  - Cuando `$tipoAusencia === 2` (Reposo médico), **antes** de iniciar la transacción que registra la ausencia:
    - Invocar `$vacacionesAfectadas = $this->vacacionesService->buscarVacacionesActivasSolapadas($empleadoId, $fechaInicio, $fechaFin);`.
    - Si `$vacacionesAfectadas !== [] && !$confirmarInterrupcion`:
      - Responder con HTTP `409`:
        ```php
        $this->app->json([
            'ok' => false,
            'requiere_confirmacion' => true,
            'message' => 'El trabajador posee vacaciones activas que se cruzan con este reposo médico. Confirma si deseas suspender las vacaciones, devolver los días no disfrutados y registrar el reposo.',
            'vacaciones_afectadas' => $vacacionesAfectadas,
        ], 409);
        return;
        ```
  - Si no hay cruce o `$confirmarInterrupcion === true`:
    - Ejecutar el registro de la ausencia, `detalle_reposo` y, **solo si `$vacacionesAfectadas !== []`**, invocar `$this->vacacionesService->reintegrarVacacionesPorReposo(...)` dentro de la misma transacción `DB::connection()->transaction(...)` para garantizar atomicidad total (si falla el reintegro, se revierte también el reposo).
    - Devolver en el JSON de éxito `'vacaciones_suspendidas' => count($vacacionesAfectadas)` y un mensaje claro indicando si se suspendieron vacaciones y se reintegraron días.
- [x] **4.2.4** Blindar `RegistroAusenciaController::update(string $id)` de la misma forma:
  - Leer `confirmar_interrupcion_vacaciones` del body JSON y pasarlo a `actualizarAusencia(...)`.
  - Si la actualización detecta cruce sin confirmación, devolver HTTP `409` con `requiere_confirmacion: true` y `vacaciones_afectadas`, sin modificar ni la ausencia ni las vacaciones.

### 4.3 Frontend — Modal de confirmación de cruce en `registro_ausencia.js`

- [x] **4.3.1** Abrir `resources/js/registro_ausencia.js` y agregar una función flecha auxiliar documentada `construirHtmlConfirmacionCruceVacaciones = (nombreTrabajador, vacacionesAfectadas) => { ... }` que:
  - Construya una lista HTML limpia (estética Tailwind Flux `border-slate-200 bg-slate-50 rounded-xl`) con cada solicitud afectada mostrando: rango (`fecha_inicio_visual` al `fecha_final_visual`), estatus (`estatus_texto`) y período de cruce (`inicio_cruce_visual` al `fin_cruce_visual`).
  - Envuelva el encabezado con `crearAlertaConfirmacion({ variante: 'yellow', icono: 'alert-triangle', mensajeHtml: ... })` (regla `50/200/800`) indicando explícitamente que al confirmar se:
    1. Suspenderán/interrumpirán las vacaciones activas afectadas.
    2. Devolverán los días no disfrutados al saldo de períodos del trabajador.
    3. Registrará el reposo médico.
- [x] **4.3.2** En `resources/js/registro_ausencia.js`, agregar la función flecha asíncrona documentada `solicitarConfirmacionCruceVacaciones = (nombreTrabajador, vacacionesAfectadas) => new Promise((resolver) => { ... })` usando `modalAccion`:
  - Abrir `modalAccion.abrir({ ... })` con:
    - `titulo`: `'Choque de reposo médico con vacaciones activas'`
    - `subtitulo`: `'Cláusula 61 INCES · Interrupción y devolución de días'`
    - `contenidoHtml`: `construirHtmlConfirmacionCruceVacaciones(nombreTrabajador, vacacionesAfectadas)`
    - `mostrarConfirmar`: `true`
    - `textoConfirmar`: `'Confirmar, suspender y registrar'`
    - `varianteConfirmar`: `'marca'` (variante válida en `VARIANTES_BOTON_MODAL` de `variantes.js`)
    - `alConfirmar`: resolver `true` y retornar `true` para cerrar el modal.
    - Evento `close` en `modalAccion.dialogo`: si no se confirmó, resolver `false` (garantizando que cerrar con ESC, clic fuera o botón Cancelar aborte la operación sin efectos secundarios).
- [x] **4.3.3** Integrar la pre-verificación en el `submit` de `#formulario-ausencia` (L477–546):
  - Cuando `tipo === 2` (Reposo médico), antes de llamar a `Solicitud.post('/api/ausencias', payload)`:
    - Consultar `Solicitud.get('/api/ausencias/verificar-cruce-vacaciones', { params: { empleado_id: empleadoId, fecha_inicio: inicio, fecha_fin: fin }, claveCancelacion: 'verificar-cruce-vacaciones' })`.
    - Si `resCruce.ok && resCruce.data?.data?.tiene_cruce`:
      - Obtener el nombre visible del empleado seleccionado en `#empleado_id`.
      - Esperar `const confirmado = await solicitarConfirmacionCruceVacaciones(nombreEmpleado, resCruce.data.data.vacaciones_afectadas);`.
      - Si `!confirmado`: hacer `return;` inmediatamente (no se envía el `POST`, no se modifican vacaciones ni se crea el reposo).
      - Si `confirmado`: asignar `payload.confirmar_interrupcion_vacaciones = true;`.
  - Si por cualquier razón el `POST /api/ausencias` respondiera `409` con `requiere_confirmacion: true`, manejarlo mostrando el mismo modal de confirmación y reintentando con `confirmar_interrupcion_vacaciones: true` solo si el usuario confirma.
- [x] **4.3.4** Integrar el mismo resguardo en `abrirModalEditarAusencia` (L354–386) cuando `detalle.tipo_texto === 'Reposo'`:
  - Al recibir `409` con `requiere_confirmacion: true`, solicitar confirmación explícita en bloque inline dentro del modal de edición antes de reenviar con `confirmar_interrupcion_vacaciones: true`.
- [x] **4.3.5** Verificar sintaxis PHP (`php -l app/router/api.php app/Controller/RegistroAusenciaController.php app/Services/AusenciasRepososService.php app/Services/VacacionesService.php`).

---

## FASE 5: Verificación Funcional Integral

Ejecutar cada prueba en el navegador (con DevTools abierto en pestañas **Console** y **Network**) y verificar la persistencia en PostgreSQL.

### 5.1 Escenario 1 — Reposo activo bloquea solicitud de vacaciones

- [ ] **5.1.1** Seleccionar en `Registro de Vacaciones` a un trabajador que posea un reposo médico vigente (cuya `fecha_fin >= hoy`).
- [ ] **5.1.2** Confirmar en **Network** que `GET /api/vacaciones/saldo/{empleadoId}` responde HTTP `200` con `reposo_activo` poblado y `mensaje_bloqueo_reposo`.
- [ ] **5.1.3** Confirmar en la UI que aparece `#alerta-reposo-activo-vacaciones` (estilo `red-50/200/800`) indicando la **fecha de culminación** del reposo y que el botón de envío permanece bloqueado.
- [ ] **5.1.4** Probar un envío directo a `POST /api/vacaciones` para ese empleado (simulando bypass de frontend) y confirmar que el backend responde HTTP `422` con el mensaje de bloqueo y no inserta ninguna solicitud en `solicitud_vacaciones`.
- [ ] **5.1.5** Seleccionar un trabajador cuyo reposo ya culminó (`fecha_fin < hoy`) o sin reposos, y confirmar que la alerta permanece oculta y permite registrar vacaciones normalmente.

### 5.2 Escenario 2 — Eliminación total de "Reanudar" en Permisos y Reposos

- [ ] **5.2.1** Abrir `Permisos y Reposos` (`registro_ausencia.blade.php`) y confirmar que la columna `Acciones` de la tabla muestra únicamente **Ver** y **Editar** (sin botón **Reanudar**).
- [ ] **5.2.2** Probar los botones **Ver** (incluyendo convalidación de reposo si aplica) y **Editar** en permisos y reposos, verificando que siguen operando sin errores en consola.
- [ ] **5.2.3** Confirmar que no existen errores `404` ni referencias rotas en la consola del navegador.

### 5.3 Escenario 3 — Choque de Reposo Médico con Vacaciones Activas (Cláusula 61)

- [ ] **5.3.1** Tener un trabajador con una solicitud de vacaciones aprobada (`estatus IN (2, 4)`) y anotar su saldo actual de `dias_pendientes` en `periodo_vacaciones`.
- [ ] **5.3.2** En `Permisos y Reposos`, llenar el formulario con `Reposo médico` para ese trabajador en fechas que se solapen con sus vacaciones y pulsar **Registrar Ausencia**.
- [ ] **5.3.3** Confirmar que se abre el **modal de confirmación** mostrando las fechas de las vacaciones activas afectadas y la advertencia de suspensión + devolución de días.
- [ ] **5.3.4** **Prueba de cancelación:** Pulsar **Cancelar** (o cerrar con ESC). Confirmar que:
  - No se envía `POST /api/ausencias`.
  - El reposo NO fue creado.
  - La solicitud de vacaciones sigue en su estatus aprobado original y el saldo en `periodo_vacaciones` sigue intacto.
- [ ] **5.3.5** **Prueba de confirmación:** Pulsar nuevamente **Registrar Ausencia** y esta vez **Confirmar**. Confirmar que:
  - `POST /api/ausencias` responde HTTP `200`/`201` sin errores.
  - El reposo médico queda registrado y visible en la tabla de ausencias.
  - La solicitud de vacaciones cambia a `estatus = 6` (Suspendida/Interrumpida) con traza en `historial_vacaciones` y vínculo único en `detalle_solicitud_reposo`.
  - Los días no disfrutados regresan exactamente una vez al saldo `dias_pendientes` en `periodo_vacaciones`.
- [ ] **5.3.6** **Prueba de idempotencia:** Editar la descripción médica de ese mismo reposo recién creado y guardar. Confirmar que **NO se vuelven a devolver días** en `periodo_vacaciones` ni se duplica el registro en `detalle_solicitud_reposo`.
- [ ] **5.3.7** Revisar consola JS y pestaña Network en ambas vistas (`registro_ausencia` y `registro_vacaciones`): **0 errores de JS, 0 respuestas HTTP 500/404**.

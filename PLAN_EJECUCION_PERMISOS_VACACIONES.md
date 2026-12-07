# Plan de Ejecución Atómico — Permisos y Vacaciones (Hydrogen Medium)

> **Alcance:** Plan determinista dividido Tarea por Tarea y Acción por Acción para ser ejecutado por **Hydrogen Medium** sin ambigüedades.
> **Restricción de seguridad:** **PROHIBIDO** leer, modificar o incluir cualquier archivo dentro de `config/`.
> **Estado de Tarea 3 (Auditoría previa):** La validación de cruce de fechas entre Vacaciones y Permisos/Reposos **ya está implementada y operativa** en el sistema (ver sección de auditoría al final), por lo que **NO** incluye acciones de código en este plan.

---

## TAREA 1: Límite mensual personalizable de permisos y alerta (`registro_ausencia.blade.php`)

### Diagnóstico y decisión arquitectónica de Base de Datos
1. **Situación actual:** No existe control de tope mensual de permisos en `AusenciasRepososService.php`, `RegistroAusenciaController.php` ni `registro_ausencia.js`.
2. **Decisión de BD (robusta y sin tocar `config/`):**
   - **NO** se agrega una columna contadora mutable en `empleados` (un contador almacenado se desincroniza al cambiar de mes, editar fechas o eliminar registros).
   - **Conteo real por consulta SQL:** Se cuenta dinámicamente en `ausencia_justificada` (`tipo_ausencia = 1`) dentro del rango calendario `[YYYY-MM-01, YYYY-MM-t]` del mes correspondiente a la fecha solicitada (o del mes actual en pre-verificación). Esta consulta (`whereBetween`) es 100% compatible con PostgreSQL y SQLite (PHPUnit).
   - **Parámetro personalizable en BD:** Se crea la tabla `public.parametros_sistema` mediante migración PostgreSQL con el registro semilla `clave = 'limite_permisos_mensuales'` y `valor = '4'`, y se expone en **Tablas Maestras** (`tabla_maestra.blade.php` + `TablasMaestrasService.php`) para poder aumentar o modificar el límite desde la interfaz sin editar código fuente ni `config/`.
   - **Mensaje obligatorio:** Tanto la alerta visual en interfaz como el rechazo HTTP `422` en backend deben mostrar exactamente: **`culmino sus permisos del mes`**.

---

### Acción 1.1 — Crear y aplicar migración PostgreSQL `public.parametros_sistema`
- **Archivo exacto a crear:** `migrations/20261207090000_create_parametros_sistema.pgsql.sql`
- **Contenido exacto:**
  ```sql
  -- Tabla de parámetros configurables de RRHH (sin dependencias de config/)
  CREATE TABLE IF NOT EXISTS public.parametros_sistema (
      parametro_id SERIAL PRIMARY KEY,
      clave VARCHAR(100) NOT NULL UNIQUE,
      nombre VARCHAR(150) NOT NULL,
      valor VARCHAR(255) NOT NULL,
      descripcion VARCHAR(255) NULL,
      actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
  );

  INSERT INTO public.parametros_sistema (clave, nombre, valor, descripcion)
  VALUES (
      'limite_permisos_mensuales',
      'Límite mensual de permisos por empleado',
      '4',
      'Cantidad máxima de permisos administrativos permitidos por trabajador en un mismo mes calendario.'
  )
  ON CONFLICT (clave) DO NOTHING;
  ```
- **Ejecución:** Aplicar la migración sobre la base de datos PostgreSQL activa del proyecto.
- **Criterio de verificación rápida:** Consultar `SELECT clave, valor FROM public.parametros_sistema WHERE clave = 'limite_permisos_mensuales';` y confirmar que retorna exactamente `4`.

---

### Acción 1.2 — Crear modelo Eloquent `ParametroSistemaModel`
- **Archivo exacto a crear:** `app/Model/Catalogos/ParametroSistemaModel.php`
- **Contenido exacto:**
  ```php
  <?php

  declare(strict_types=1);

  namespace App\Model\Catalogos;

  use Illuminate\Database\Eloquent\Model;

  /**
   * Modelo Eloquent de la tabla `parametros_sistema`.
   *
   * @property int $parametro_id
   * @property string $clave
   * @property string $nombre
   * @property string $valor
   * @property string|null $descripcion
   */
  class ParametroSistemaModel extends Model
  {
      /** @var string */
      protected $table = 'parametros_sistema';

      /** @var string */
      protected $primaryKey = 'parametro_id';

      /** @var string */
      protected $keyType = 'int';

      /** @var bool */
      public $incrementing = true;

      /** @var bool */
      public $timestamps = false;

      /** @var list<string> */
      protected $fillable = [
          'clave',
          'nombre',
          'valor',
          'descripcion',
      ];

      /** @var array<string, string> */
      protected $casts = [
          'parametro_id' => 'integer',
          'clave' => 'string',
          'nombre' => 'string',
          'valor' => 'string',
          'descripcion' => 'string',
      ];
  }
  ```
- **Criterio de verificación rápida:** Ejecutar `php -l app/Model/Catalogos/ParametroSistemaModel.php` sin errores.

---

### Acción 1.3 — Registrar `parametros_sistema` en Tablas Maestras para edición desde UI
- **Archivo 1:** `app/Services/TablasMaestrasService.php`
  - **Bloque a buscar (líneas 15–35):** Importaciones `use App\Model\Catalogos\...;`. Agregar:
    ```php
    use App\Model\Catalogos\ParametroSistemaModel;
    ```
  - **Bloque a buscar (líneas 68–70):** Fin de `private const DEFINICIONES = [ ... ];`. Agregar después de `'dias_feriados'`:
    ```php
        'parametros_sistema' => ['modelo' => ParametroSistemaModel::class, 'campo' => 'nombre', 'limite' => 150, 'tiene_activo' => false],
    ```
  - **Bloque a buscar (en `construirPayload()`, líneas 298–395):** Agregar validación específica para `$tipo === 'parametros_sistema'` antes de `return $payload;`:
    ```php
        if ($tipo === 'parametros_sistema') {
            $clavePorDefecto = $esCreacion ? '' : (string) $registro->getAttribute('clave');
            $clave = strtolower(trim((string) ($input->get('clave') ?? $clavePorDefecto)));
            if ($clave === '' || !preg_match('/^[a-z0-9_]+$/', $clave)) {
                throw new InvalidArgumentException("El campo 'clave' es obligatorio y solo admite letras minúsculas, números y guion bajo.", 422);
            }

            $valorPorDefecto = $esCreacion ? '' : (string) $registro->getAttribute('valor');
            $valorParam = trim((string) ($input->get('valor') ?? $valorPorDefecto));
            if ($valorParam === '') {
                throw new InvalidArgumentException("El campo 'valor' es obligatorio.", 422);
            }

            if ($clave === 'limite_permisos_mensuales') {
                if (!ctype_digit($valorParam) || (int) $valorParam < 1) {
                    throw new InvalidArgumentException('El límite mensual de permisos debe ser un número entero mayor o igual a 1.', 422);
                }
            }

            $payload['clave'] = substr($clave, 0, 100);
            $payload['valor'] = substr($valorParam, 0, 255);
            $descripcionParam = $input->get('descripcion');
            if ($descripcionParam !== null) {
                $payload['descripcion'] = substr(trim((string) $descripcionParam), 0, 255);
            }
        }
    ```
- **Archivo 2:** `resources/views/tabla_maestra.blade.php`
  - **Bloque a buscar (líneas 143–148):** Botón de pestaña `data-catalogo="dias_feriados"`. Insertar inmediatamente después:
    ```blade
            <button type="button" role="tab" data-catalogo="parametros_sistema" aria-selected="false"
                class="pestana-catalogo rounded-xl bg-white px-3 py-2 text-xs sm:text-sm font-medium text-zinc-500 transition-all hover:bg-slate-100 hover:text-zinc-900 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">
                Parámetros del Sistema
            </button>
    ```
- **Archivo 3:** `resources/js/templates/tabla_catalogo.js`
  - **Bloque a buscar (líneas 293–296):** Cierre de `dias_feriados` dentro de `construirConfigCatalogos`. Agregar inmediatamente después:
    ```js
      parametros_sistema: {
        titulo: 'Tabla Maestra de Parámetros del Sistema',
        claveId: 'parametro_id',
        tieneActivo: false,
        filtros: {},
        campos: [
          { nombre: 'nombre', etiqueta: 'Parámetro', tipo: 'text', requerido: true, maximo: 150 },
          { nombre: 'clave', etiqueta: 'Clave interna', tipo: 'text', requerido: true, maximo: 100 },
          { nombre: 'valor', etiqueta: 'Valor configurado', tipo: 'text', requerido: true, maximo: 255 },
          { nombre: 'descripcion', etiqueta: 'Descripción', tipo: 'textarea', requerido: false, maximo: 255 },
        ],
      },
    ```
- **Criterio de verificación rápida:** Abrir `/tablas-maestras`, pulsar la pestaña **Parámetros del Sistema**, editar `limite_permisos_mensuales` cambiando `valor` de `4` a `5` (y luego de vuelta a `4`) y comprobar que persiste en BD sin errores.

---

### Acción 1.4 — Implementar lectura de límite y conteo mensual en `app/Services/AusenciasRepososService.php`
- **Archivo exacto:** `app/Services/AusenciasRepososService.php`
- **Bloque a buscar (líneas 30–34):** Constantes de clase (`MAX_EXTENSIONES_REPOSO`, `MAX_TOTAL_REPOSOS`, `UMBRAL_EXPEDIENTE_MEDICO`).
- **Cambio exacto a aplicar:** Agregar constantes y tres métodos públicos:
  ```php
      public const CLAVE_LIMITE_PERMISOS_MENSUALES = 'limite_permisos_mensuales';
      public const LIMITE_PERMISOS_MENSUALES_DEFAULT = 4;
      public const MENSAJE_LIMITE_PERMISOS_MES = 'culmino sus permisos del mes';

      /**
       * Obtiene el límite mensual configurable de permisos desde `parametros_sistema` (respaldo: 4).
       */
      public function obtenerLimitePermisosMensuales(): int
      {
          try {
              $valor = DB::table('parametros_sistema')
                  ->where('clave', self::CLAVE_LIMITE_PERMISOS_MENSUALES)
                  ->value('valor');

              if (is_numeric($valor) && (int) $valor >= 1) {
                  return (int) $valor;
              }
          } catch (\Throwable) {
              // Respaldo seguro si la tabla aún no existe en entornos aislados
          }

          return self::LIMITE_PERMISOS_MENSUALES_DEFAULT;
      }

      /**
       * Cuenta cuántos permisos (`tipo_ausencia = 1`) tiene registrados un trabajador en el mes
       * calendario correspondiente a `$fechaReferencia` (o el mes actual si se omite).
       */
      public function contarPermisosMensualesEmpleado(
          int $empleadoId,
          ?string $fechaReferencia = null,
          ?int $excluirAusenciaId = null
      ): int {
          if ($empleadoId <= 0) {
              return 0;
          }

          $fechaIso = FechaHelper::aIso($fechaReferencia);
          $fechaBase = $fechaIso !== ''
              ? DateTimeImmutable::createFromFormat('!Y-m-d', $fechaIso)
              : new DateTimeImmutable('today');

          if (!$fechaBase instanceof DateTimeImmutable) {
              $fechaBase = new DateTimeImmutable('today');
          }

          $inicioMes = $fechaBase->format('Y-m-01');
          $finMes = $fechaBase->format('Y-m-t');

          $consulta = DB::table('ausencia_justificada')
              ->where('empleado_id', $empleadoId)
              ->where('tipo_ausencia', AusenciaJustificadaModel::TIPO_PERMISO)
              ->whereBetween('fecha_inicio', [$inicioMes, $finMes]);

          if ($excluirAusenciaId !== null && $excluirAusenciaId > 0) {
              $consulta->where('ausencia_id', '!=', $excluirAusenciaId);
          }

          return (int) $consulta->count();
      }

      /**
       * Evalúa el estado mensual de permisos de un trabajador frente al límite configurable.
       *
       * @return array{
       *     usados: int,
       *     limite: int,
       *     restantes: int,
       *     alcanzado: bool,
       *     mes: string,
       *     mensaje: string
       * }
       */
      public function obtenerEstadoLimitePermisosMensuales(
          int $empleadoId,
          ?string $fechaReferencia = null,
          ?int $excluirAusenciaId = null
      ): array {
          $fechaIso = FechaHelper::aIso($fechaReferencia);
          $fechaBase = $fechaIso !== ''
              ? DateTimeImmutable::createFromFormat('!Y-m-d', $fechaIso)
              : new DateTimeImmutable('today');

          if (!$fechaBase instanceof DateTimeImmutable) {
              $fechaBase = new DateTimeImmutable('today');
          }

          $limite = $this->obtenerLimitePermisosMensuales();
          $usados = $this->contarPermisosMensualesEmpleado($empleadoId, $fechaBase->format('Y-m-d'), $excluirAusenciaId);
          $alcanzado = $usados >= $limite;

          return [
              'usados' => $usados,
              'limite' => $limite,
              'restantes' => max(0, $limite - $usados),
              'alcanzado' => $alcanzado,
              'mes' => $fechaBase->format('Y-m'),
              'mensaje' => self::MENSAJE_LIMITE_PERMISOS_MES,
          ];
      }
  ```
- **Criterio de verificación rápida:** Ejecutar `php -l app/Services/AusenciasRepososService.php` sin errores.

---

### Acción 1.5 — Exponer endpoint de consulta y bloquear en `RegistroAusenciaController` (`store` y `update`)
- **Archivo 1:** `app/router/api.php`
  - **Bloque a buscar (líneas 74–85):** Grupo `// --- Ausencias Justificadas (Permisos y Reposos Médicos) ---`. Agregar inmediatamente después de `/ausencias/familiares-empleado/@empleadoId:[0-9]+`:
    ```php
        $router->get('/ausencias/estado-permisos/@empleadoId:[0-9]+', [RegistroAusenciaController::class, 'estadoPermisosEmpleado']);
    ```
- **Archivo 2:** `app/Controller/RegistroAusenciaController.php`
  - **Cambio 1 (nuevo método después de `familiaresEmpleado()`, línea 159):**
    ```php
        /**
         * [GET] Devuelve el conteo de permisos usados en el mes y si el empleado alcanzó el límite mensual.
         */
        public function estadoPermisosEmpleado(string $empleadoId): void
        {
            $id = $this->idPositivo($empleadoId, 'empleado');
            if ($id === null) {
                return;
            }

            $query = $this->app->request()->query;
            $fecha = is_string($query['fecha'] ?? null) ? trim($query['fecha']) : null;

            try {
                $this->jsonOk($this->ausenciasService->obtenerEstadoLimitePermisosMensuales($id, $fecha));
            } catch (Throwable) {
                $this->jsonError('No se pudo consultar el límite mensual de permisos del trabajador.', 500);
            }
        }
    ```
  - **Cambio 2 (en `store()`, inmediatamente después del bloqueo por vacaciones vigentes en líneas 249–256):**
    ```php
                    // Regla de negocio: límite mensual configurable de permisos por empleado
                    $estadoLimite = $this->ausenciasService->obtenerEstadoLimitePermisosMensuales($empleadoId, $fechaInicio);
                    if ($estadoLimite['alcanzado']) {
                        throw new InvalidArgumentException(AusenciasRepososService::MENSAJE_LIMITE_PERMISOS_MES, 422);
                    }
    ```
  - **Cambio 3 (en `update()`, antes de llamar a `$this->ausenciasService->actualizarAusencia(...)` en línea 536):** Verificar que si el registro que se edita es `tipo_ausencia === 1`, al moverlo a otro mes no exceda el límite (excluyendo `$ausenciaId`):
    ```php
                $ausenciaActual = AusenciaJustificadaModel::query()->find($ausenciaId);
                if ($ausenciaActual instanceof AusenciaJustificadaModel && (int) $ausenciaActual->tipo_ausencia === AusenciaJustificadaModel::TIPO_PERMISO) {
                    $estadoLimite = $this->ausenciasService->obtenerEstadoLimitePermisosMensuales(
                        (int) $ausenciaActual->empleado_id,
                        $fechaInicio,
                        $ausenciaId
                    );
                    if ($estadoLimite['alcanzado']) {
                        throw new InvalidArgumentException(AusenciasRepososService::MENSAJE_LIMITE_PERMISOS_MES, 422);
                    }
                }
    ```
- **Criterio de verificación rápida:** Enviar 4 permisos en el mismo mes para un trabajador y al intentar el 5.º mediante `POST /api/ausencias` confirmar respuesta HTTP `422` con mensaje exacto `"culmino sus permisos del mes"`.

---

### Acción 1.6 — Mostrar alerta en tiempo real y bloquear envío en `registro_ausencia.blade.php` y `registro_ausencia.js`
- **Archivo 1:** `resources/views/registro_ausencia.blade.php`
  - **Bloque a buscar (líneas 102–116):** Cierre de `<article id="alerta-permiso-vacacion-vigente" ...>...</article>`.
  - **Cambio exacto a aplicar:** Insertar inmediatamente después:
    ```blade
            {{-- Alerta de bloqueo cuando el trabajador alcanza el límite mensual de permisos --}}
            <article
                id="alerta-limite-permisos-mes"
                role="alert"
                class="hidden rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-[0_15px_30px_rgba(0,0,0,0.05)]"
            >
                <div class="flex items-start gap-3">
                    <i data-lucide="shield-alert" class="mt-0.5 h-5 w-5 shrink-0 text-red-600" aria-hidden="true"></i>
                    <div class="space-y-1">
                        <p class="font-semibold text-red-800">culmino sus permisos del mes</p>
                        <p id="texto-alerta-limite-permisos" class="text-xs leading-relaxed text-red-700"></p>
                    </div>
                </div>
            </article>
    ```
- **Archivo 2:** `resources/js/registro_ausencia.js`
  - **Bloque 1 a buscar (líneas 398–454):** Variables `alertaPermisoVacacion`, `vacacionVigenteAusencia`, funciones `sincronizarAlertaVacacionPermiso()` y `consultarVacacionesVigentesEmpleado()`.
  - **Cambio exacto 1:**
    1. Agregar referencias DOM y estado:
       ```js
       const alertaLimitePermisos = document.getElementById('alerta-limite-permisos-mes');
       const textoAlertaLimitePermisos = document.getElementById('texto-alerta-limite-permisos');
       let estadoLimitePermisosMes = null;
       ```
    2. Actualizar `sincronizarAlertaVacacionPermiso()` (o renombrarla internamente manteniendo la llamada) para evaluar **ambos** bloqueos cuando `tipoActual === 1`:
       - `const bloquearPorVacaciones = tipoActual === 1 && Boolean(vacacionVigenteAusencia);`
       - `const bloquearPorLimite = tipoActual === 1 && Boolean(estadoLimitePermisosMes?.alcanzado);`
       - Si `bloquearPorLimite` es `true`, mostrar `#alerta-limite-permisos-mes` y escribir en `#texto-alerta-limite-permisos`: `El trabajador ya registró ${estadoLimitePermisosMes.usados} de ${estadoLimitePermisosMes.limite} permisos permitidos en el mes (${estadoLimitePermisosMes.mes}).`
       - Si es `false`, ocultar `#alerta-limite-permisos-mes`.
       - `const bloquear = bloquearPorVacaciones || bloquearPorLimite;` y aplicar `botonSubmit.disabled = bloquear` + clases de bloqueo.
    3. Agregar función `consultarEstadoPermisosEmpleado(empleadoId, fechaIso = '')`:
       ```js
       const consultarEstadoPermisosEmpleado = async (empleadoId, fechaIso = '') => {
         estadoLimitePermisosMes = null;
         sincronizarAlertaVacacionPermiso();
         if (!empleadoId) return;

         const res = await Solicitud.get(`/api/ausencias/estado-permisos/${empleadoId}`, {
           params: fechaIso ? { fecha: fechaIso } : {},
           claveCancelacion: 'estado-permisos-mes',
         });
         if (res.aborted) return;

         estadoLimitePermisosMes = res.ok && res.data?.ok ? res.data.data || null : null;
         sincronizarAlertaVacacionPermiso();
       };
       ```
  - **Bloque 2 a buscar (líneas 523–534):** Listeners de `selectEmpleadoPrincipal` y `rangoFechas` / `inputInicio`.
  - **Cambio exacto 2:**
    - En `selectEmpleadoPrincipal.addEventListener('change', ...)`: invocar también `consultarEstadoPermisosEmpleado(empId, rangoFechas?.inicio?.obtenerIso() || '');`.
    - En `actualizarDias()` (o al cambiar `fecha_inicio`): cuando cambie el mes de `inicioIso` y exista un `empleadoId` seleccionado, volver a invocar `consultarEstadoPermisosEmpleado(empId, inicioIso)`.
  - **Bloque 3 a buscar (líneas 1156–1164 y 1299–1306):** Validación en el `submit` handler y limpieza post-registro.
  - **Cambio exacto 3:**
    - Inmediatamente después de `if (tipo === 1 && vacacionVigenteAusencia) { ... }`, agregar:
      ```js
      if (tipo === 1 && estadoLimitePermisosMes?.alcanzado) {
        notificarErrorFormulario(formulario, 'culmino sus permisos del mes');
        return;
      }
      ```
    - En la limpieza post-registro (`L1300`), añadir `estadoLimitePermisosMes = null;`.
- **Criterio de verificación rápida:**
  1. Seleccionar en `/ausencias` un trabajador con 4 permisos en el mes actual (con radio **Permiso** activo): aparece la alerta roja con **`culmino sus permisos del mes`** y el botón de envío queda deshabilitado.
  2. Cambiar el radio a **Reposo**: la alerta desaparece y permite registrar un reposo médico normalmente.
  3. Aumentar el límite en **Tablas Maestras → Parámetros del Sistema** de `4` a `5`, volver a `/ausencias` y seleccionar al mismo trabajador: la alerta desaparece y permite registrar el 5.º permiso.

---

## TAREA 2: Menú "Opciones" y acción "Suspender" en Vacaciones (`registro_vacaciones.blade.php`)

### Diagnóstico de estado actual y BD
1. **Botones actuales en `resources/views/registro_vacaciones.blade.php` (líneas 245–292):**
   - Botón desplegable `#btn-dropdown-colectivas` con texto **`Colectivas`** y menú `#menu-dropdown-colectivas` conteniendo **Colectivas** (`#opcion-vacaciones-colectivas`) y **Semana Santa** (`#opcion-vacaciones-semana-santa`).
   - Botón negro independiente `<a href="/vacaciones/detalles" id="btn-detalles-vacaciones">` con texto **`Detalles`**.
2. **Auditoría de BD y Backend para Suspensión:**
   - **El estado `Suspendida` YA EXISTE en BD y backend:** `SolicitudVacacionesModel::ESTATUS_SUSPENDIDA = 7`, con etiqueta `'Suspendida'`.
   - El endpoint `POST /api/vacaciones/estatus/@id:[0-9]+` (`RegistroVacacionesController::cambiarEstatus()` → `VacacionesService::procesarCambioEstatus()`) **ya implementa** el cambio a estatus `7`, validación de `fecha_corte` dentro de `[fecha_inicio, fecha_final]`, cálculo de `dias_disfrutados`, reintegro automático de días no disfrutados a `periodo_vacaciones` y registro en `historial_vacaciones`.
   - **No se requiere migración de BD.** Solo falta:
     1. Reorganizar la cabecera de acciones en `registro_vacaciones.blade.php` (**Colectivas** → **Opciones**, mover **Detalles** adentro y eliminar el botón negro externo, añadir **Suspender** adentro).
     2. Agregar un endpoint ligero `GET /api/vacaciones/suspendibles` que devuelva las solicitudes activas/aprobadas/pendientes aptas para suspensión (`estatus IN (1, 2, 4)`).
     3. Conectar la opción **Suspender** del menú **Opciones** a un modal selector de solicitud/trabajador que reutilice el formulario y cálculo de suspensión (`fecha_corte`, `dias_disfrutados`, `dias_reintegrar`, `observacion`) y dispare `POST /api/vacaciones/estatus/{id}` con `estatus: 7`.

---

### Acción 2.1 — Agregar endpoint `GET /api/vacaciones/suspendibles` para listar solicitudes suspendibles
- **Archivo 1:** `app/router/api.php`
  - **Bloque a buscar (líneas 87–106):** Grupo `// --- Vacaciones y Colectivas ---`. Agregar inmediatamente antes de `$router->get('/vacaciones/@id:[0-9]+', ...)`:
    ```php
        $router->get('/vacaciones/suspendibles', [RegistroVacacionesController::class, 'listarSuspendibles']);
    ```
- **Archivo 2:** `app/Controller/RegistroVacacionesController.php`
  - **Bloque a buscar (líneas 300–304):** Cierre del método `listar()`.
  - **Cambio exacto a aplicar:** Agregar inmediatamente después el método `listarSuspendibles()`:
    ```php
        /**
         * [GET] Lista solicitudes de vacaciones aptas para suspensión (Pendiente = 1, Aprobada RRHH = 2, Aprobada Gerencia = 4).
         */
        public function listarSuspendibles(): void
        {
            try {
                $this->vacacionesService->sincronizarVacacionesTerminadas();
                $filas = $this->vacacionesService->listarSolicitudesVacaciones(['limite' => 250]);

                $datos = [];
                foreach ($filas as $filaObj) {
                    $fila = (array) $filaObj;
                    $estatus = isset($fila['estatus']) ? (int) $fila['estatus'] : 0;
                    if (!in_array($estatus, [
                        SolicitudVacacionesModel::ESTATUS_PENDIENTE,
                        SolicitudVacacionesModel::ESTATUS_APROBADA_TH,
                        SolicitudVacacionesModel::ESTATUS_APROBADA_GERENCIA,
                    ], true)) {
                        continue;
                    }

                    $datos[] = [
                        'solicitud_vacaciones_id' => (int) ($fila['solicitud_vacaciones_id'] ?? 0),
                        'empleado_id' => (int) ($fila['empleado_id'] ?? 0),
                        'cedula' => (string) ($fila['cedula'] ?? '—'),
                        'nombre_completo' => (string) ($fila['nombre_completo'] ?? '—'),
                        'dias_solicitado' => (int) ($fila['dias_solicitado'] ?? 0),
                        'fecha_inicio' => (string) ($fila['fecha_inicio'] ?? ''),
                        'fecha_final' => (string) ($fila['fecha_final'] ?? ''),
                        'estatus' => $estatus,
                        'estatus_descripcion' => (string) ($fila['estatus_descripcion'] ?? 'Pendiente'),
                    ];
                }

                $this->jsonOk($datos);
            } catch (Throwable) {
                $this->jsonError('No se pudieron consultar las solicitudes de vacaciones suspendibles.', 500);
            }
        }
    ```
- **Criterio de verificación rápida:** Consultar `GET /api/vacaciones/suspendibles` y verificar HTTP `200` con solo solicitudes en estatus `1`, `2` o `4` (nunca `0`, `3`, `5`, `6` ni `7`).

---

### Acción 2.2 — Reemplazar botón "Colectivas" por menú "Opciones", eliminar botón negro "Detalles" y añadir "Suspender" en `resources/views/registro_vacaciones.blade.php`
- **Archivo exacto:** `resources/views/registro_vacaciones.blade.php`
- **Bloque 1 a buscar (líneas 245–292):** Contenedor `#contenedor-dropdown-colectivas` y enlace negro `<a href="/vacaciones/detalles" id="btn-detalles-vacaciones">...</a>`.
- **Cambio exacto 1:** Reemplazar todo el bloque (líneas 245–291) por el menú **Opciones** conteniendo **Colectivas**, **Semana Santa**, **Detalles** y **Suspender** (eliminando el botón negro externo de Detalles):
  ```blade
            <div id="contenedor-dropdown-colectivas" class="relative z-40 w-full sm:w-auto">
                <button
                    type="button"
                    id="btn-dropdown-colectivas"
                    aria-haspopup="menu"
                    aria-expanded="false"
                    class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-marca px-4 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
                >
                    <i data-lucide="sliders-horizontal" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span>Opciones</span>
                    <i data-lucide="chevron-down" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                </button>

                <div
                    id="menu-dropdown-colectivas"
                    role="menu"
                    class="hidden absolute right-0 mt-2 w-56 origin-top-right rounded-xl border border-slate-200 bg-white py-1.5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] z-50"
                >
                    <button
                        type="button"
                        id="opcion-vacaciones-colectivas"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors cursor-pointer"
                    >
                        <i data-lucide="users" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                        <span>Colectivas</span>
                    </button>
                    <button
                        type="button"
                        id="opcion-vacaciones-semana-santa"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors cursor-pointer"
                    >
                        <i data-lucide="sun" class="h-4 w-4 text-yellow-600 shrink-0" aria-hidden="true"></i>
                        <span>Semana Santa</span>
                    </button>
                    <a
                        href="/vacaciones/detalles"
                        id="opcion-detalles-vacaciones"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors border-t border-slate-100 mt-1 pt-2"
                    >
                        <i data-lucide="calendar-search" class="h-4 w-4 text-zinc-700 shrink-0" aria-hidden="true"></i>
                        <span>Detalles</span>
                    </a>
                    <button
                        type="button"
                        id="opcion-suspender-vacaciones"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-yellow-800 hover:bg-yellow-50 transition-colors cursor-pointer"
                    >
                        <i data-lucide="pause-circle" class="h-4 w-4 text-yellow-600 shrink-0" aria-hidden="true"></i>
                        <span>Suspender</span>
                    </button>
                </div>
            </div>
  ```
- **Bloque 2 a buscar (líneas 620–675):** `<template id="tpl-form-suspender-vacaciones">`.
- **Cambio exacto 2:** Insertar inmediatamente después del cierre `</template>` la plantilla del modal selector global de suspensión:
  ```blade
  {{-- Plantilla HTML para seleccionar y suspender vacaciones desde el menú global Opciones --}}
  <template id="tpl-form-suspender-vacaciones-global">
      <form id="form-suspender-vacaciones-global" class="space-y-4" novalidate>
          @component('components.alerta_formulario')
          @endcomponent

          <div id="susp-global-slot-select"></div>

          <div id="susp-global-estado-vacio" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-4 text-center text-xs text-zinc-500">
              No existen solicitudes de vacaciones activas o pendientes disponibles para suspender.
          </div>

          <div id="susp-global-detalle-campos" class="hidden space-y-4">
              <div data-slot-alerta-suspender></div>
              <div>
                  <label for="susp-global-fecha-corte" class="block text-sm font-medium text-zinc-900 mb-1.5">Fecha hasta donde disfrutó</label>
                  <div class="relative">
                      <input
                          id="susp-global-fecha-corte"
                          type="text"
                          placeholder="Fecha"
                          autocomplete="off"
                          class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
                      />
                      <input type="hidden" id="susp-global-fecha-corte-iso" name="fecha_corte" />
                  </div>
                  <p id="susp-global-fecha-corte-error" class="mt-1 text-xs text-red-600 hidden"></p>
                  <p data-susp-rango-ayuda class="mt-1 text-xs text-zinc-500"></p>
              </div>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                      <label for="susp-global-dias-disfrutados" class="block text-sm font-medium text-zinc-900 mb-1.5">Días disfrutados</label>
                      <input
                          id="susp-global-dias-disfrutados"
                          name="dias_disfrutados"
                          type="text"
                          readonly
                          value="0"
                          class="w-full rounded-lg border border-slate-300 bg-slate-100 px-3 py-2.5 text-sm font-semibold text-zinc-700 cursor-not-allowed outline-none"
                      />
                  </div>
                  <div>
                      <label for="susp-global-dias-reintegrar" class="block text-sm font-medium text-zinc-900 mb-1.5">Días a reintegrar</label>
                      <input
                          id="susp-global-dias-reintegrar"
                          name="dias_reintegrar"
                          type="text"
                          readonly
                          class="w-full rounded-lg border border-slate-300 bg-slate-100 px-3 py-2.5 text-sm font-semibold text-green-800 cursor-not-allowed outline-none"
                      />
                  </div>
              </div>
              <div>
                  <label for="susp-global-observacion" class="block text-sm font-medium text-zinc-900 mb-1.5">Motivo de suspensión</label>
                  <input
                      id="susp-global-observacion"
                      name="observacion"
                      type="text"
                      maxlength="200"
                      placeholder="Motivo de la suspensión"
                      class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white"
                  />
              </div>
          </div>
      </form>
  </template>
  ```
- **Criterio de verificación rápida:** Al abrir `/vacaciones`, el botón azul dice **Opciones**, no existe el botón negro **Detalles** afuera, y al abrir **Opciones** aparecen **Colectivas**, **Semana Santa**, **Detalles** y **Suspender**.

---

### Acción 2.3 — Conectar la acción "Suspender" del menú "Opciones" en `resources/js/registro_vacaciones.js`
- **Archivo exacto:** `resources/js/registro_vacaciones.js`
- **Bloque 1 a buscar (línea 13):** Importación de `selectPersonalizado.js`.
  - **Cambio exacto 1:** Importar también `crearMarkupSelectPersonalizado`:
    ```js
    import {
      crearMarkupSelectPersonalizado,
      inicializarSelectsPersonalizados,
    } from '/js/components/select/selectPersonalizado.js';
    ```
- **Bloque 2 a buscar (líneas 1058–1065):** Referencias del dropdown (`opcionColectivas`, `opcionSemanaSanta`).
  - **Cambio exacto 2:** Agregar referencia:
    ```js
    const opcionSuspenderGlobal = document.getElementById('opcion-suspender-vacaciones');
    ```
- **Bloque 3 a buscar (inmediatamente antes de `cargarFeriadosLocales();` en línea 1376):**
  - **Cambio exacto 3:** Registrar el listener `opcionSuspenderGlobal?.addEventListener('click', async () => { ... })` que:
    1. Cierra el dropdown (`alternarDropdownColectivas(false)`).
    2. Consulta `GET /api/vacaciones/suspendibles`.
    3. Abre `modalAccion` con título `'Suspender vacaciones de un trabajador'`, clonando `#tpl-form-suspender-vacaciones-global`.
    4. Si no hay solicitudes suspendibles, muestra `#susp-global-estado-vacio` y oculta el botón confirmar (`mostrarConfirmar: false`).
    5. Si hay solicitudes suspendibles, inyecta en `#susp-global-slot-select` un select personalizado (`crearMarkupSelectPersonalizado` con `buscador: true`, `id: 'susp-global-solicitud-id'`, `nombre: 'solicitud_vacaciones_id'`) listando cada solicitud como `"{nombre_completo} ({cedula}) · {fecha_inicio} al {fecha_final} [{estatus_descripcion}]"` e inicializa `inicializarSelectsPersonalizados(dlg)`.
    6. Al cambiar el select, revela `#susp-global-detalle-campos`, actualiza la alerta informativa, inicializa `inicializarCampoFechaDobleFormato` sobre `#susp-global-fecha-corte` con `minDate = fechaInicioSol` y `maxDate = fechaFinalSol`, y recalcula en vivo `#susp-global-dias-disfrutados` y `#susp-global-dias-reintegrar` con `calcularDiasDisfrutadosHastaCorte()`.
    7. Al confirmar (`alConfirmar`), valida solicitud seleccionada y `fecha_corte` en rango, envía `POST /api/vacaciones/estatus/${solicitudId}` con `{ estatus: 7, fecha_corte: fechaCorte, dias_disfrutados: disfrutados, observacion }`, muestra `notificarErrorFormulario` si falla o `mostrarToast('success', ...)` y ejecuta `await refrescarTablaYSaldo()` si tiene éxito.
- **Criterio de verificación rápida:**
  1. Abrir **Opciones → Detalles**: navega correctamente a `/vacaciones/detalles`.
  2. Abrir **Opciones → Colectivas** y **Opciones → Semana Santa**: siguen abriendo sus modales sin regresión.
  3. Abrir **Opciones → Suspender**: permite buscar un trabajador con solicitud activa/aprobada/pendiente, elegir fecha de corte, ver días disfrutados/reintegrados y al confirmar cambia el registro a estatus **Suspendida** (`7`) en la tabla y reintegra los días al saldo del trabajador.

---

## TAREA 3: Auditoría de cruce de fechas (Vacaciones vs. Permisos/Reposos) — `[YA IMPLEMENTADA]`

- **Resultado de auditoría (sin acciones pendientes):**
  - La validación de solapamiento de rangos (`fecha_inicio_nueva <= fecha_fin_existente AND fecha_fin_nueva >= fecha_inicio_existente`) **ya existe y está operativa** en `app/Utils/ValidadorDisponibilidadEmpleado.php`:
    - `obtenerReposoActivo()` (líneas 58–63): bloquea si el empleado tiene reposo vigente hoy o cualquier reposo solapado (`ausencia_justificada.fecha_inicio <= $finRango AND ausencia_justificada.fecha_fin >= $inicioRango`).
    - `obtenerPermisoSolapado()` (líneas 250–284): bloquea si el empleado tiene un permiso (`tipo_ausencia = 1`) solapado (`fecha_inicio <= $finalIso AND fecha_fin >= $inicioIso`).
    - `validarDisponibilidadParaVacaciones()` (líneas 295–361): ejecuta ambas comprobaciones y devuelve mensajes detallados con las fechas en conflicto.
  - Se invoca obligatoriamente tanto al **crear** (`VacacionesService::registrarSolicitudVacaciones()`, líneas 500–507) como al **editar** (`VacacionesService::actualizarSolicitud()`, líneas 729–737), respondiendo HTTP `422` y mostrándose en el frontend mediante `notificarErrorFormulario()` en `resources/js/registro_vacaciones.js` (líneas 833–836 y 1030–1033).

---

## VERIFICACIÓN FINAL DEL PLAN (Obligatoria tras ejecutar Tareas 1 y 2)
1. **Pruebas unitarias (`tests/Unit/TareasPlanEjecucionTest.php`):**
   - Agregar prueba para límite mensual configurable de permisos: verificar lectura del límite desde `parametros_sistema` (default `4`), bloqueo al 5.º permiso en el mismo mes con mensaje exacto **`culmino sus permisos del mes`**, permiso exitoso al aumentar el parámetro en `parametros_sistema` a `5`, y que los reposos (`tipo_ausencia = 2`) no se ven bloqueados por el límite de permisos.
   - Agregar prueba para suspensión de vacaciones (`procesarCambioEstatus` a estatus `7`) y filtrado de `listarSuspendibles` (solo estatus `1, 2, 4`).
2. **Chequeos de sintaxis y pruebas:**
   - `php -l` sobre todos los archivos PHP creados/editados.
   - `node --input-type=module --check` sobre `resources/js/registro_ausencia.js`, `resources/js/registro_vacaciones.js` y `resources/js/templates/tabla_catalogo.js`.
   - `vendor\bin\phpunit tests\Unit\TareasPlanEjecucionTest.php` (todos los tests en verde).

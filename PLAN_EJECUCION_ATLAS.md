# PLAN DE EJECUCIÓN — SISTEMA ATLAS (RRHH INCES)

> **Propósito:** Plan maestro paso a paso basado en auditoría directa del repositorio y del esquema real de PostgreSQL (`talento_humano`). Diseñado para ser ejecutado de forma secuencial y atómica por **Gemini 4 Hydrogen (modo High)**.
> **Instrucción de ejecución:** Marca cada checkbox `- [x]` después de completar cada micropaso. **NO crear pruebas unitarias ni ejecutar comandos de test/análisis/chequeo (`composer test`, `composer analyse`, `composer check`, PHPUnit, PHPStan, etc.) para ahorrar tokens.**

---

## 1. RESUMEN Y REGLAS GLOBALES OBLIGATORIAS

### 1.1 Stack Tecnológico Real del Proyecto
- **Backend:** PHP 8.x + **FlightPHP v3** (`flight\Engine` + Dice DI en `app/config/services.php`, **prohibido usar fachada estática `Flight::` en la capa `app/`** y **prohibido usar `$_ENV` fuera de bootstrap**).
- **ORM / Base de Datos:** **PostgreSQL** (`public` schema) con **Eloquent ORM Standalone** (`Illuminate\Database\Capsule\Manager`) para modelos/consultas y `SimplePdo` para migraciones/utilidades.
- **Motor de Vistas:** **BladeOne** (`resources/views/*.blade.php`, componentes en `resources/views/components/`).
- **Frontend:** **Tailwind CSS v4** (compilado vía Vite/Tailwind CLI sin editar manualmente `input.css` ni `output.css`), **Vanilla JS ES Modules** (`resources/js/`), **DataTables 3.1.5** (`GestorDataTable.js`), **Lucide Icons** (`window.lucide?.createIcons()`), **Flatpickr** (`calendario.js`).

### 1.2 Reglas Obligatorias de Arquitectura y Código
1. **Auditar antes de crear:** Verifica siempre si ya existe un controlador, modelo, servicio, función SQL, vista parcial o helper JS reutilizable. **NO inventes ni dupliques lógica existente.**
2. **Cero sobreingeniería:** Aplica SOLID y DRY de forma pragmática y limpia. Código directo, legible y mantenible, sin abstracciones innecesarias.
3. **Documentación en código:** Todo archivo PHP y JS nuevo o modificado debe incluir comentarios breves y claros explicando qué hace cada bloque, método o acción.
4. **Creación de archivos:** Crea únicamente las vistas `.blade.php`, controladores, servicios, modelos, migraciones `.pgsql.sql` y archivos `.js` estrictamente necesarios respetando las convenciones del proyecto (`App\Controller`, `App\Services`, `App\Model\...`, `resources/views/`, `resources/js/`, `resources/js/templates/`).
5. **Estética y Tailwind CSS v4 (Estricto):**
   - **Paleta única permitida:** `marca` (`#052659` y escala `marca-50`..`marca-950`), `green`, `red`, `yellow` (texto `yellow-900`), `sky`, fondo base `slate-50`, texto principal `text-zinc-900`, texto secundario `text-zinc-500`. Prohibido inventar colores fuera de esta paleta.
   - **Sombras obligatorias:** Usar **únicamente** `shadow-[0_15px_30px_rgba(0,0,0,0.05)]` en tarjetas, modales y botones principales. **Prohibido usar `shadow-md`, `shadow-lg` o `shadow-xl`.**
   - **Layout Bento Grid:** Contenedor principal `grid grid-cols-1 md:grid-cols-12 gap-6`, tarjetas con `rounded-2xl` o `rounded-3xl`.
   - **HTML semántico:** Usar `<header>`, `<main>`, `<section>`, `<article>`, `<form>`, `<dialog>`, `<nav>`, `<fieldset>` en lugar de exceso de `<div>`.
   - **Botones:** `w-full sm:w-auto transition-all text-sm font-medium focus:outline-none focus:ring-2 focus:ring-offset-2` (más `cursor-pointer`).
   - **Badges y alertas (Regla 50/200/800):** Fondo `50`, borde `200`, texto `800`/`900` (ej. `bg-green-50 border border-green-200 text-green-800`, `bg-yellow-50 border border-yellow-200 text-yellow-900`, `bg-red-50 border border-red-200 text-red-800`).
   - **CSS específico por vista (Estricto):** No escribir CSS personalizado si se puede resolver con clases de Tailwind CSS v4. **PROHIBIDO agregar reglas CSS a `resources/css/input.css` ni a `resources/css/output.css`.** Si una vista necesita estrictamente CSS propio, crear un archivo independiente en `resources/css/{nombre_vista}.css` con el mismo nombre exacto de la vista (ej. `resources/css/precarga_beneficios.css`) y cargarlo únicamente en esa vista con `@push('styles')`.
6. **Rutas con ID al final:** Toda ruta nueva creada desde la Fase 1 en adelante debe colocar el parámetro `@id` **siempre al final** (ej. `/api/empleados/familiares-persona/@personaId:[0-9]+`). En la Fase 5 se estandarizan todas las rutas heredadas.
7. **Estándar PostgreSQL:** Usar sentencias preparadas/parámetros Eloquent, transacciones explícitas (`DB::connection()->transaction(...)`) en operaciones masivas, e índices parciales donde aplique.
8. **Ahorro de tokens (Sin tests ni chequeos automáticos):** **NO** crear ni modificar archivos de pruebas en `tests/`. **NO** ejecutar `composer test`, `composer analyse`, `composer check`, PHPUnit, PHPStan ni scripts/comandos de prueba o chequeo automatizados. Enfócate únicamente en escribir el código limpio y correcto.

---

## 2. HALLAZGOS DE AUDITORÍA (ESTADO ACTUAL REAL)

### 2.1 Base de Datos PostgreSQL (`talento_humano`) — Hallazgos Críticos
- **`detalle_beneficio` (5,082 registros actuales):**
  - Columnas existentes: `dtbeneficio_id` (int PK), `persona_id` (int NOT NULL FK → `personas`), `beneficio_id` (int NOT NULL FK → `tipo_beneficios`), `fecha_solicitud` (date NOT NULL), `fecha_aprobada` (date **NULLABLE**).
  - **Atención:** El nombre real de la columna es `fecha_aprobada` (NO `fecha_aprobacion`).
  - **Falta:** Columna `estatus SMALLINT` (`1 = Aprobado`, `2 = Pendiente`, `3 = Negado`). Requiere backfill de los 5,082 registros existentes (`CASE WHEN fecha_aprobada IS NOT NULL THEN 1 ELSE 2 END`).
- **`periodo_vacaciones` (602 registros actuales):**
  - Columnas existentes: `periodo_vacaciones_id`, `empleado_id`, `periodo` (int), `estado_vacaciones` (varchar sin `CHECK`; valores actuales: `'Abiertas'` y `'Cerrado'`), `dias_pendientes`, `dias_disfrutados`, `dias_correspondientes`.
  - **Falta:** Columna booleana `es_colectiva BOOLEAN NOT NULL DEFAULT FALSE` para identificar de forma inequívoca la carga de vacaciones colectivas por año y aislar la precarga pendiente (`estado_vacaciones = 'Pendiente'`).
- **BUG CRÍTICO DETECTADO en `public.vw_resumen_vacaciones`:**
  - Definición actual filtra únicamente `WHERE (pv.dias_pendientes > 0)` **SIN filtrar `pv.estado_vacaciones = 'Abiertas'`**. Si se insertan períodos con `estado_vacaciones = 'Pendiente'`, esta vista los sumaría erróneamente al saldo disponible del empleado. **Debe corregirse en la migración de Fase 2.**
- **Funciones/Triggers de Vacaciones verificados como seguros frente a `'Pendiente'`:**
  - `public.fn_registrar_solicitud_vacaciones(...)`: ya filtra `WHERE empleado_id = p_empleado_id AND estado_vacaciones = 'Abiertas'`.
  - `public.tg_procesar_descuento_vacaciones()`: ya filtra `WHERE empleado_id = NEW.empleado_id AND estado_vacaciones = 'Abiertas' AND dias_pendientes > 0`.
  - `public.fn_reintegrar_vacaciones_por_reposo(...)`: solo opera sobre filas ya vinculadas en `detalle_vacaciones`.
  - `VacacionesService::obtenerDiasDisponibles()` y `actualizarSolicitud()`: ya filtran `estado_vacaciones = 'Abiertas'`.
- **HALLAZGO CRÍTICO sobre elegibilidad en `empleados`:**
  - En BD existen **45 empleados con `estatus_actual = 1` (Activo) Y `estatus_id = 6` (`Jubilado`)** (además de `estatus_actual = 0` inactivos y `estatus_actual = 3` pendientes).
  - Por lo tanto, para Vacaciones Colectivas **NO basta** filtrar `estatus_actual = 1`: se debe filtrar **`estatus_actual = 1` Y excluir jubilados (`estatus_id != 6` y `LOWER(estatus.estatus) NOT LIKE '%jubilad%'`)**.
- **Función SQL reutilizable ya existente para Ficha Técnica (Fase 3):**
  - `public.fn_obtener_ficha_tecnica_empleado(p_empleado_id integer)` **YA EXISTE** en PostgreSQL y devuelve un JSON completo del empleado (datos personales, teléfonos, dirección, cargo, dependencia, departamento, estatus, fecha ingreso y carga familiar).
  - `public.fn_calcular_edad(fecha_nacimiento date)` **YA EXISTE** y está envuelta en `App\Services\UtilidadesService::expresionSql()`.
- **Tablas Catálogo / `tipo_*` en PostgreSQL vs `TablasMaestrasController` (Fase 4.3):**
  - Actualmente en UI (`tabla_maestra.blade.php` y `tabla_catalogo.js`): **12 pestañas** (`estatus`, `dependencias`, `departamentos`, `cargo`, `nivel_academicos`, `carrera`, `estados`, `municipios`, `parroquias`, `estado_civil`, `tipo_permisos`, `tipo_reposos`).
  - Ya en `TablasMaestrasController::CATALOGOS` pero **faltantes en UI**: `tipo_documentos`, `tipo_parentesco` (**2 tablas**).
  - **Faltantes en Controlador y UI (11 tablas)** — todas con identidad/secuencia automática verificada en PG:
    1. `ciudades` (`ciudad_id` SERIAL, `estado_id` FK, `ciudad` varchar(200), `capital` bool) — Modelo existe: `App\Model\Ubicacion\CiudadesModel`.
    2. `grado_discapacidad` (`gradodisca_id` IDENTITY, `nombre_gradodis` varchar(100), `porcentaje_min` numeric, `porcentaje_max` numeric) — Modelo existe: `App\Model\Beneficios\GradoDiscapacidadModel`.
    3. `tipo_beneficios` (`tpbeneficio_id` IDENTITY, `tipo_beneficio` varchar(100)) — Modelo existe: `App\Model\Beneficios\TipoBeneficiosModel`.
    4. `tipo_discapacidad` (`tpdiscapacidad_id` IDENTITY, `tipo_discapacidad` varchar(100)) — Modelo existe: `App\Model\Beneficios\TipoDiscapacidadModel`.
    5. `tipo_egresos` (`tpegreso_id` IDENTITY, `tipo_egreso` varchar(200), `descripcion` text) — Modelo existe: `App\Model\Movimientos\TipoEgresosModel`.
    6. `tipo_institucion_emisora` (`tpinstitucion_emisora_id` IDENTITY, `institucion` varchar(100)) — Modelo existe: `App\Model\Asistencia\TipoInstitucionEmisoraModel`.
    7. `tipo_movimientos` (`tpmovimiento_id` IDENTITY, `tipo_movimiento` varchar(100)) — Modelo existe: `App\Model\Movimientos\TipoMovimientosModel`.
    8. `tipo_patologias` (`tppatologia_id` IDENTITY, `tipo_patologia` varchar(100)) — Modelo existe: `App\Model\Beneficios\TipoPatologiasModel`.
    9. `tipo_sanciones` (`tpsanciones_id` IDENTITY, `tipo_sancion` varchar(100)) — Modelo existe: `App\Model\Movimientos\TipoSancionesModel`.
    10. `tipo_tramite` (`tptramite_id` IDENTITY, `tipo_tramite` varchar(100)) — Modelo existe: `App\Model\Tramites\TipoTramiteModel`.
    11. `dias_feriados` (`feriado_id` SERIAL, `fecha` date, `mes` smallint, `dia` smallint, `tipo` varchar(30), `descripcion` varchar(150), `es_recurrente` bool, `activo` bool) — **Requiere crear `App\Model\Vacaciones\DiasFeriadosModel`.**
  - **Nota importante:** `tabla_catalogo.js` asume actualmente que todos los catálogos tienen columna `activo` (muestra "Desactivar"). Debe adaptarse para soportar `tiene_activo: false` mostrando botón "Eliminar" (coincidiendo con `TablasMaestrasController::destroy()`).

### 2.2 Componentes, Servicios y Assets Existentes Reutilizables
- **Fotos de trabajadores:** Servidas por `App\Http\StaticAssetResponder` y `app/router/admin.php` desde `app/storage/photos/{cedula}.webp` en la URL `/photo/{cedula}.webp`. Imagen de respaldo existente: `/assets/icons/usuarioPrueba.webp`.
  - `ExploradorArchivosService::resolverFotoUrl(int $cedula): ?string` ya verifica existencia de `{cedula}.webp` en disco; basta reutilizarlo en `ExploradorArchivosService::raices()` (Fase 4.1) y en `FichaTecnicaController` (Fase 3).
- **Menú lateral:** `resources/views/layouts/menu_lateral.blade.php` (línea 277) y `resources/js/menuLateral.js` (línea 19) ya tienen el ítem `"Ficha técnica"` bajo el menú `"Archivo"` con `href="#"` listo para enlazar a `/ficha-tecnica`.
- **Asistencia (Fase 4.2):** En `resources/views/registro_asistencia.blade.php` línea 76, al `<section>` de *"Registrar Entrada o Salida"* le faltan las clases `self-start h-fit` (que sí tiene `registro_beneficios.blade.php` línea 63).
- **Rutas con ID en medio (Fase 5):** Se identificaron exactamente **17 rutas en `app/router/api.php`** con `@id` en medio de la URL (ninguna en `app/router/web.php`).
- **Duplicación JS/HTML detectada (Fase 6):**
  - 3 copias idénticas de `<dialog role="alertdialog">` + lógica Promise/backdrop/returnValue en `registro_beneficios`, `archivos` y `usuarios` (que crecerían a 5+ con las precargas).
  - `Modal.js` no ejecuta `opciones.alAbrir` (usado en `registro_vacaciones.js` línea 424) ni soporta cambio dinámico de `tamano`.
  - Formulario de discapacidad CONAPDIS duplicado entre `registros_empleados.js` y `registros_familiares.js`.
  - Funciones utilitarias duplicadas (`escaparHtml`, `obtenerIniciales`) y bloques extensos de HTML-en-JS en `registro_vacaciones.js`, `registro_ausencia.js`, `usuarios.js`, `catalogo.js` y `roles_permisos.js`.

---

## FASE 1: Módulo de Beneficios y Precarga Masiva

### Tarea 1.1: Migración PostgreSQL y Modelo `DetalleBeneficioModel`
- [ ] **1.1.1** Crear y aplicar en PostgreSQL el archivo de migración `migrations/20261130120000_alter_detalle_beneficio_estatus.pgsql.sql` con SQL idempotente:
  - Agregar columna `estatus SMALLINT` si no existe.
  - Backfill de registros existentes: `UPDATE public.detalle_beneficio SET estatus = CASE WHEN fecha_aprobada IS NOT NULL THEN 1 ELSE 2 END WHERE estatus IS NULL;`.
  - Establecer `NOT NULL`, `DEFAULT 2` y constraint `chk_detalle_beneficio_estatus CHECK (estatus IN (1, 2, 3))` (`1 = Aprobado`, `2 = Pendiente`, `3 = Negado`).
  - Confirmar que `fecha_aprobada` es nullable (`ALTER COLUMN fecha_aprobada DROP NOT NULL`).
  - Crear índice parcial `CREATE INDEX IF NOT EXISTS idx_detalle_beneficio_estatus_pendiente ON public.detalle_beneficio (estatus, beneficio_id) WHERE estatus = 2;`.
- [ ] **1.1.2** Editar `app/Model/Beneficios/DetalleBeneficioModel.php`:
  - Declarar constantes `public const ESTATUS_APROBADO = 1;`, `public const ESTATUS_PENDIENTE = 2;`, `public const ESTATUS_NEGADO = 3;`.
  - Agregar el campo `'estatus'` a `$fillable` y `'estatus' => 'integer'` a `$casts`.
  - **Dejar comentario explícito en el PHPDoc del modelo y junto a `$fillable`/constantes** indicando claramente la convención de valores de `estatus`: **`1 = Aprobado`, `2 = Pendiente`, `3 = Negado`** (ej. `@property int $estatus Estatus del beneficio: 1 = Aprobado, 2 = Pendiente, 3 = Negado`).

### Tarea 1.2: Backend de Beneficios (Solo Empleados, Familiares, Estatus y Carga Masiva Pendiente)
- [ ] **1.2.1** Editar `app/Services/CatalogosService.php`:
  - Actualizar `buscarPersonasParaSelect(string $busqueda = '', int $limite = 30, bool $soloEmpleados = false): array` (manteniendo compatibilidad hacia atrás con default `false`).
  - Cuando `$soloEmpleados === true`, usar `INNER JOIN empleados` (filtrando `empleados.estatus_actual = 1`) en lugar de `LEFT JOIN`, devolviendo `value => (string) persona_id`, `label => nombre completo`, `sublabel => 'V-12345678 · Titular'`.
- [ ] **1.2.2** Editar `app/Controller/RegistroBeneficiosController.php` (`buscarPersonasParaSelect`) y `app/Controller/RegistrosEmpleadosController.php`:
  - En `RegistroBeneficiosController::buscarPersonasParaSelect()`, leer query `solo_empleados` (`in_array(..., ['1', 'true'], true)`) y pasarlo a `CatalogosService::buscarPersonasParaSelect()`.
  - En `RegistrosEmpleadosController`, agregar método `familiaresPorPersona(string $personaId): void` que busque `EmpleadosModel::where('persona_id', $id)` y reutilice la lógica existente de `familiares()` para devolver la lista de familiares con su `persona_id`, `nombre_completo`, `cedula`, `parentesco` y `edad`.
  - Registrar ruta en `app/router/api.php` (ID al final): `$router->get('/empleados/familiares-persona/@personaId:[0-9]+', [RegistrosEmpleadosController::class, 'familiaresPorPersona']);`.
- [ ] **1.2.3** Editar `app/Services/BeneficiosService.php`:
  - En `listar()`: seleccionar `detalle_beneficio.estatus` y `familiares.empleado_id AS familiar_empleado_id` (y `empleado_titular.persona_id AS empleado_persona_id` vía `leftJoin` si el beneficiario es familiar, para soportar edición). Mapear `estatus_codigo => (int) $fila['estatus']` y `estatus => match ($cod) { 1 => 'Aprobado', 3 => 'Negado', default => 'Pendiente' }`. Mostrar registros Aprobados (`1`) y Pendientes (`2`) (y Negados `3` si se filtran).
  - En `registrar()` y `actualizar()`: aceptar parámetro opcional `?int $estatus = null`; si es `null`, asignar `1` cuando `$fechaAprobada !== null` y `2` cuando `$fechaAprobada === null`. Guardar `'estatus' => $estatusFinal`.
  - En `aprobar()`: actualizar `'fecha_aprobada' => $fechaFinal` **y** `'estatus' => DetalleBeneficioModel::ESTATUS_APROBADO`.
  - En `validarPeriodicidadContractual()`: agregar `->where('estatus', '!=', DetalleBeneficioModel::ESTATUS_NEGADO)` para no contar solicitudes negadas.
  - Agregar método `contarPendientes(): int` (`DetalleBeneficioModel::where('estatus', 2)->count()`).
- [ ] **1.2.4** Editar `app/Controller/RegistroBeneficiosController.php`:
  - En `render()`: pasar `'total_pendientes' => $this->beneficiosService->contarPendientes()` a la vista.
  - En `cargaMasiva()`: cambiar `'fecha_aprobada' => $hoy` por `'fecha_aprobada' => null, 'estatus' => DetalleBeneficioModel::ESTATUS_PENDIENTE` (estatus `2`). Evitar duplicar personas que ya tengan ese beneficio pendiente (`where('estatus', 2)` o mismo día). Devolver en `jsonOk` `'insertados' => $total` y `'url_precarga' => '/beneficios/precarga'`.

### Tarea 1.3: Actualización de `registro_beneficios.blade.php`, `registro_beneficios.js` y `tabla_beneficios.js`
- [ ] **1.3.1** Editar `resources/views/registro_beneficios.blade.php`:
  - Cambiar el select `#persona_id` para usar `'label' => 'Empleado titular'`, `'placeholder' => 'Buscar empleado por nombre o cédula...'` y `'remoteUrl' => '/api/select/personas?solo_empleados=1'`.
  - Debajo de `#persona_id`, agregar un control semántico (checkbox estilizado dentro de `<label>` con paleta Tailwind estricta) `#es_familiar` ("¿Asignar este beneficio a un familiar del empleado?").
  - Agregar contenedor `#bloque-familiar-beneficio` (`hidden`) con:
    - Aviso 50/200/800 `#aviso-sin-familiares` (`hidden bg-yellow-50 border border-yellow-200 text-yellow-900 rounded-xl p-3 text-xs`) indicando que el empleado no posee familiares registrados y bloqueando el envío.
    - Select `#familiar_persona_id` (`@component('components.select', ...)`) para elegir al familiar del empleado.
  - En el `@slot('filtros')` de la tabla principal:
    - Agregar opción `'Negado' => 'Negado'` al filtro de estatus (manteniendo `'todos'`, `'Aprobado'`, `'Pendiente'`).
    - Agregar botón/enlace **"Revisar Pendientes"** (`href="/beneficios/precarga"`) en estilo Tailwind v4 con contador visual (`id="badge-pendientes-beneficio"`) junto al botón **"Carga masiva"**.
- [ ] **1.3.2** Editar `resources/js/registro_beneficios.js`:
  - Al cambiar `#persona_id` o activar `#es_familiar`: si `#es_familiar` está marcado y hay empleado seleccionado, consultar `GET /api/empleados/familiares-persona/${personaIdEmpleado}`.
  - Si el arreglo de familiares viene vacío: mostrar `#aviso-sin-familiares`, limpiar `#familiar_persona_id` y **deshabilitar el botón submit** (y bloquear también en el listener `submit`).
  - Si tiene familiares: ocultar el aviso, poblar `#familiar_persona_id` con `actualizarOpcionesSelect` usando el `persona_id` del familiar como `value` y `nombre_completo (parentesco)` como `label`, y habilitar submit.
  - Crear función `obtenerPersonaIdDestino()` que devuelva el `persona_id` del familiar cuando `#es_familiar.checked` o el `persona_id` del empleado en caso contrario. Usar esta función tanto en `consultarVigenciaPrevio()` como al construir el `FormData` en `submit` (`formData.set('persona_id', String(personaIdDestino))`).
  - Al terminar `cargaMasiva` con éxito, actualizar el contador del botón "Revisar Pendientes" y mostrar toast con aviso de ir a `/beneficios/precarga` (o redirigir si el usuario confirma).
- [ ] **1.3.3** Editar `resources/js/templates/tabla_beneficios.js`:
  - Actualizar la columna `estatus` para aplicar badges 50/200/800 estrictos: `Aprobado` → `'green'`, `Pendiente` → `'yellow'`, `Negado` → `'red'`.

### Tarea 1.4: Backend de Precarga de Beneficios Masivos
- [ ] **1.4.1** Editar `app/Services/BeneficiosService.php` agregando métodos limpios para la precarga (`estatus = 2`):
  - `listarPrecarga(?string $tipoPersona = null, ?int $beneficioId = null): array`: consulta `detalle_beneficio` con `estatus = 2`, `JOIN personas`, `JOIN tipo_beneficios`, `LEFT JOIN empleados`, `LEFT JOIN familiares`, `LEFT JOIN tipo_parentesco`, calculando edad con `UtilidadesService::expresionSql('personas.fecha_nacimiento')`. Permite filtrar por `tipoPersona` (`'empleado'` | `'familiar'` | `'todos'`) y `beneficioId`. Devuelve `dtbeneficio_id`, `persona_id`, `beneficio_id`, `tipo_beneficio`, `nombre_completo`, `cedula`, `edad`, `es_empleado`, `rol_parentesco`.
  - `agregarAPrecarga(int $personaId, int $beneficioId): DetalleBeneficioModel`: valida persona y beneficio, evita duplicado pendiente para misma persona+beneficio, inserta con `fecha_solicitud = date('Y-m-d')`, `fecha_aprobada = null`, `estatus = 2`.
  - `actualizarPrecarga(array $idsExcluidos): int`: dentro de transacción, elimina los `dtbeneficio_id` en `$idsExcluidos` que tengan `estatus = 2`.
  - `aprobarPrecarga(array $idsExcluidos = []): int`: dentro de transacción, elimina primero los `$idsExcluidos` (si el usuario desmarcó filas sin pulsar "Actualizar" antes) y actualiza todos los restantes `WHERE estatus = 2` estableciendo `estatus = 1` y `fecha_aprobada = date('Y-m-d')`.
  - `cancelarPrecarga(): int`: dentro de transacción, elimina todos los registros `WHERE estatus = 2`.
- [ ] **1.4.2** Editar `app/Controller/RegistroBeneficiosController.php`, `app/router/web.php` y `app/router/api.php`:
  - Agregar métodos en `RegistroBeneficiosController`: `renderPrecarga()`, `listarPrecarga()`, `agregarPrecarga()`, `actualizarPrecarga()`, `aprobarPrecarga()`, `cancelarPrecarga()`.
  - Registrar en `app/router/web.php`: `$router->get('/beneficios/precarga', [RegistroBeneficiosController::class, 'renderPrecarga'])->addMiddleware(SesionMiddleware::class);`.
  - Registrar en `app/router/api.php` (todas sin ID intermedio):
    - `GET /api/beneficios/precarga`
    - `POST /api/beneficios/precarga/agregar`
    - `POST /api/beneficios/precarga/actualizar`
    - `POST /api/beneficios/precarga/aprobar`
    - `POST /api/beneficios/precarga/cancelar`

### Tarea 1.5: Vista y JS de Precarga de Beneficios Masivos
- [ ] **1.5.1** Crear `resources/views/precarga_beneficios.blade.php` siguiendo estrictamente Bento Grid 12 columnas y Tailwind CSS v4:
  - **Header (2 cards):**
    - Card 1 (`col-span-full lg:col-span-8 bg-marca text-white rounded-3xl p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)]`): Título `<h1>` **"PRECARGA de beneficios masivos"** + subtítulo descriptivo + botón regresar a `/beneficios`.
    - Card 2 (`col-span-full lg:col-span-4 bg-white border border-slate-200 rounded-3xl p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)]`): Contador en tiempo real (`id="contador-precarga-beneficios"`) mostrando cantidad total de personas (empleados + familiares) activas en la precarga.
  - **Barra de Filtros y Acción Agregar:**
    - Filtros con `@component('components.select')`: Tipo de beneficiario (`Todos`, `Empleados`, `Familiares`) y Tipo de beneficio (`Todos` + `$tipos_beneficio`).
    - Botón **"Agregar persona"** (`id="btn-agregar-persona-precarga"`) que abre modal para añadir manualmente un empleado o familiar (`remoteUrl => '/api/select/personas'`) + tipo de beneficio.
  - **Tabla principal (`<section>` con `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`):**
    - Columnas: `Checkbox` (con checkbox maestro seleccionar/deseleccionar visibles), `Nombre y Apellido`, `Cédula`, `Edad` (y sub-etiqueta de beneficio/rol).
  - **3 Botones inferiores (`<footer>` semántico):**
    1. **Actualizar cambios** (`id="btn-actualizar-precarga"`, variante `marca`/neutro).
    2. **Aceptar** (`id="btn-aceptar-precarga"`, `bg-green-600 hover:bg-green-700 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)]`).
    3. **Cancelar** (`id="btn-cancelar-precarga"`, `bg-red-600 hover:bg-red-700 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)]`).
  - **Modales:**
    - Modal Agregar persona (`@component('components.modal')`).
    - Modal Confirmar Aceptar (`<dialog role="alertdialog">`): *"¿Estás seguro de realizar/generar esta carga masiva?"* con botón **Cancelar (rojo)** y **Aceptar (verde)**.
    - Modal Confirmar Cancelar (`<dialog role="alertdialog">`): *"Al cancelar estas asignaciones no hay vuelta atrás, se cancelarán en su totalidad y deberá generar otra"* con botón Cancelar y Confirmar eliminación.
- [ ] **1.5.2** Crear `resources/js/templates/tabla_precarga_beneficios.js` y `resources/js/precarga_beneficios.js`:
  - Mantener un `Set` de `idsExcluidos` para persistir exclusiones al paginar/filtrar la tabla.
  - Al desmarcar o marcar un checkbox, actualizar `idsExcluidos`, atenuar visualmente la fila desmarcada (`opacity-50`) y recalcular `#contador-precarga-beneficios` en tiempo real (`totalCargados - idsExcluidos.size`).
  - Conectar filtros (`Empleados`, `Familiares`, `Tipo de beneficio`) para recargar/filtrar la tabla sin perder estado.
  - Conectar modal "Agregar persona" → `POST /api/beneficios/precarga/agregar` y recargar lista/contador.
  - Conectar los 3 botones inferiores a `/api/beneficios/precarga/actualizar`, `/api/beneficios/precarga/aprobar` (tras modal rojo/verde) y `/api/beneficios/precarga/cancelar` (tras modal irreversible), mostrando toasts y redirigiendo a `/beneficios` al aprobar/cancelar.

---

## FASE 2: Módulo de Vacaciones Colectivas (Patrón Precarga)

### Tarea 2.1: Migración PostgreSQL y Corrección de Vistas/Funciones de Vacaciones
- [ ] **2.1.1** Crear y aplicar en PostgreSQL el archivo de migración `migrations/20261130130000_vacaciones_colectivas_soporte.pgsql.sql`:
  - Agregar columna `es_colectiva BOOLEAN NOT NULL DEFAULT FALSE` a `public.periodo_vacaciones`.
  - Crear índice parcial `CREATE INDEX IF NOT EXISTS idx_periodo_vacaciones_colectiva_anio ON public.periodo_vacaciones (periodo, estado_vacaciones) WHERE es_colectiva = TRUE;`.
  - **Corregir `public.vw_resumen_vacaciones`** con `CREATE OR REPLACE VIEW public.vw_resumen_vacaciones AS ... WHERE (pv.dias_pendientes > 0 AND pv.estado_vacaciones = 'Abiertas')` para garantizar que los registros `'Pendiente'` de precarga colectiva **NO** se sumen al saldo disponible antes de aprobarse.
  - Verificar (sin romper firma) que `fn_registrar_solicitud_vacaciones` y `tg_procesar_descuento_vacaciones` ya filtran `estado_vacaciones = 'Abiertas'`.
- [ ] **2.1.2** Editar `app/Model/Vacaciones/PeriodoVacacionesModel.php`:
  - Agregar constantes `ESTADO_ABIERTAS = 'Abiertas'`, `ESTADO_CERRADO = 'Cerrado'`, `ESTADO_PENDIENTE = 'Pendiente'`.
  - Agregar `'es_colectiva'` a `$fillable` y `'es_colectiva' => 'boolean'` a `$casts`, actualizando el PHPDoc.

### Tarea 2.2: Backend de Vacaciones Colectivas y Precarga
- [ ] **2.2.1** Editar `app/Services/VacacionesService.php` agregando la lógica de negocio INCES (Cláusula 29):
  - Constantes `DIAS_ANUALES_INCES = 30`, `DIAS_COLECTIVOS_DEFAULT = 17`, `CLAUSULA_VACACIONES_COLECTIVAS = 'Cláusula 29 — Convención Colectiva de Trabajo INCES'`.
  - `contarElegiblesColectivas(): int` y `obtenerEmpleadosElegiblesColectivas()`: consultar `empleados` con `estatus_actual = 1` **Y** excluyendo jubilados (`LEFT JOIN estatus` donde `empleados.estatus_id != 6` y `LOWER(COALESCE(estatus.estatus, '')) NOT LIKE '%jubilad%'`).
  - `resumenColectivasAnio(?int $anio = null): array`: retorna `anio`, `clausula`, `descripcion_clausula`, `dias_anuales` (30), `dias_defecto` (17), `total_elegibles`, `ya_generada_anio` (`bool`: existe registro `periodo = $anio AND es_colectiva = TRUE`), `tiene_precarga_pendiente` (`bool`: existe `estado_vacaciones = 'Pendiente' AND es_colectiva = TRUE`), `total_precarga_pendiente` (`int`).
  - `generarPrecargaColectiva(int $diasColectivos = 17, ?int $anio = null): array`:
    - Validar `$diasColectivos >= 1 && $diasColectivos <= 30`.
    - **Validación anual estricta:** si ya existe cualquier registro en `periodo_vacaciones` para `$anio` con `es_colectiva = TRUE`, lanzar `InvalidArgumentException("Ya existe una carga de vacaciones colectivas para el año {$anio}. Solo se permite una por año.", 422)`.
    - Calcular `$diasPendientes = self::DIAS_ANUALES_INCES - $diasColectivos` (ej. `30 - 17 = 13`).
    - Insertar en lotes de 500 dentro de una transacción en `periodo_vacaciones` para todos los empleados elegibles: `empleado_id`, `periodo => $anio`, `estado_vacaciones => 'Pendiente'`, `dias_correspondientes => 30`, `dias_disfrutados => $diasColectivos`, `dias_pendientes => $diasPendientes`, `es_colectiva => true`.
  - Métodos de gestión de precarga colectiva:
    - `listarPrecargaColectiva(?int $anio = null): array` (con `periodo_vacaciones_id`, `empleado_id`, `nombre_completo`, `cedula`, `edad` vía `fn_calcular_edad`, `dias_disfrutados`, `dias_pendientes`, `dias_correspondientes`, `periodo`).
    - `agregarEmpleadoPrecargaColectiva(int $empleadoId, int $diasColectivos, ?int $anio = null): PeriodoVacacionesModel` (valida que sea nómina activa no jubilada y no duplicado en el período).
    - `actualizarPrecargaColectiva(array $idsExcluidos): int` (elimina `periodo_vacaciones_id` excluidos con `estado_vacaciones = 'Pendiente' AND es_colectiva = TRUE`).
    - `aprobarPrecargaColectiva(array $idsExcluidos = []): int` (en transacción: elimina excluidos y actualiza los restantes `Pendiente` + `es_colectiva = TRUE` a `estado_vacaciones = CASE WHEN dias_pendientes = 0 THEN 'Cerrado' ELSE 'Abiertas' END`).
    - `cancelarPrecargaColectiva(): int` (en transacción: elimina todos los registros `estado_vacaciones = 'Pendiente' AND es_colectiva = TRUE`, permitiendo volver a generar la carga del año).
- [ ] **2.2.2** Editar `app/Controller/RegistroVacacionesController.php`, `app/router/web.php` y `app/router/api.php`:
  - En `render()`: pasar `'info_colectivas' => $this->vacacionesService->resumenColectivasAnio()` a `registro_vacaciones.blade.php`.
  - Agregar métodos: `infoColectivas()`, `generarColectivas()`, `renderPrecargaColectivas()`, `listarPrecargaColectivas()`, `agregarPrecargaColectivas()`, `actualizarPrecargaColectivas()`, `aprobarPrecargaColectivas()`, `cancelarPrecargaColectivas()`.
  - Registrar en `app/router/web.php`: `$router->get('/vacaciones/colectivas/precarga', [RegistroVacacionesController::class, 'renderPrecargaColectivas'])->addMiddleware(SesionMiddleware::class);`.
  - Registrar en `app/router/api.php` (ID al final / sin ID intermedio):
    - `GET /api/vacaciones/colectivas/info`
    - `POST /api/vacaciones/colectivas/generar`
    - `GET /api/vacaciones/colectivas/precarga`
    - `POST /api/vacaciones/colectivas/precarga/agregar`
    - `POST /api/vacaciones/colectivas/precarga/actualizar`
    - `POST /api/vacaciones/colectivas/precarga/aprobar`
    - `POST /api/vacaciones/colectivas/precarga/cancelar`

### Tarea 2.3: Botón "Colectivas" y Modal Previo en `registro_vacaciones.blade.php` y `registro_vacaciones.js`
- [ ] **2.3.1** Editar `resources/views/registro_vacaciones.blade.php`:
  - En el `@slot('filtros')` de la tabla de solicitudes (junto al filtro de estatus), agregar:
    - Botón **"Colectivas"** (`id="btn-vacaciones-colectivas"`, `bg-marca text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)]`).
    - Botón/enlace condicional **"Revisar Precarga Colectiva"** (`href="/vacaciones/colectivas/precarga"`, visible si hay precarga pendiente).
  - Agregar modal `@component('components.modal', ['id' => 'modal-vacaciones-colectivas', ...])` con:
    - Bloque informativo de la **Cláusula 29** (30 días anuales = días colectivos + días acumulados restantes).
    - Indicador de **trabajadores elegibles** (solo nómina activa, excluyendo jubilados e inactivos).
    - Alerta bloqueante `bg-red-50 border-red-200 text-red-800` si ya se generó la carga de vacaciones colectivas del año en curso.
    - Input numérico editable `#colectivas_dias` (`type="number"`, `min="1"`, `max="30"`, `value="17"`) y texto dinámico calculando los días que quedarán acumulados (`30 - días`, por defecto `13 días`).
- [ ] **2.3.2** Editar `resources/js/registro_vacaciones.js`:
  - Al pulsar `#btn-vacaciones-colectivas`, consultar `GET /api/vacaciones/colectivas/info`, poblar el modal, bloquear el botón confirmar si `ya_generada_anio === true` (mostrando aviso y enlace a precarga si está pendiente).
  - Actualizar el texto de días acumulados al modificar `#colectivas_dias`.
  - Al confirmar, enviar `POST /api/vacaciones/colectivas/generar` con `{ dias_colectivos }` y redirigir a `/vacaciones/colectivas/precarga`.

### Tarea 2.4: Vista y JS de Precarga de Vacaciones Colectivas
- [ ] **2.4.1** Crear `resources/views/precarga_vacaciones.blade.php` replicando exactamente el patrón visual de `precarga_beneficios.blade.php`:
  - **Header (2 cards):**
    - Card 1 (`bg-marca text-white rounded-3xl shadow-[0_15px_30px_rgba(0,0,0,0.05)]`): Título **"PRECARGA de vacaciones colectivas"** + subtítulo con año y días aplicados/acumulados + botón regresar a `/vacaciones`.
    - Card 2 (`bg-white border border-slate-200 rounded-3xl shadow-[0_15px_30px_rgba(0,0,0,0.05)]`): Contador en tiempo real de trabajadores incluidos en la precarga (`id="contador-precarga-vacaciones"`).
  - **Tabla:** Columnas `Checkbox`, `Nombre y Apellido`, `Cédula`, `Edad`, `Días Colectivos / Acumulados`.
  - **Botón/Modal "Agregar empleado"** para sumar manualmente otro trabajador elegible.
  - **3 Botones inferiores:** `Actualizar cambios`, `Aceptar` (modal rojo/verde: *"¿Estás seguro de realizar/generar esta carga masiva?"*) y `Cancelar` (modal irreversible: *"Al cancelar estas asignaciones no hay vuelta atrás, se cancelarán en su totalidad y deberá generar otra"*).
- [ ] **2.4.2** Crear `resources/js/templates/tabla_precarga_vacaciones.js` y `resources/js/precarga_vacaciones.js`:
  - Implementar exactamente el mismo manejo en tiempo real de checkboxes (`Set` de `idsExcluidos`), actualización del contador, modal agregar empleado y los 3 botones inferiores conectados a `/api/vacaciones/colectivas/precarga/*`.

---

## FASE 3: Nueva Vista "Ficha Técnica" (`ficha_tecnica`)

### Tarea 3.1: Backend de Ficha Técnica
- [ ] **3.1.1** Crear `app/Controller/FichaTecnicaController.php` (heredando de `BaseController`, con DI de `Engine`, `Config`, `UtilidadesService`, y ruta de fotos `app/storage/photos` inyectada o resuelta como en `ExploradorArchivosService`):
  - `render(): void`: calcular cantidad **total general de empleados** (`EmpleadosModel::query()->count()`, incluyendo activos, jubilados, pendientes e inactivos) y renderizar `ficha_tecnica` pasando `'total_empleados' => $total`.
  - `datatable(): void`: reutilizar `DataTableEloquent::procesar()` sobre `EmpleadosModel::query()` (SIN filtrar por `estatus_actual`, listando **todos** los empleados) con eager loading `persona`, `dependencia`, `departamento`, `cargo`, `estatus` y subconsulta de edad vía `UtilidadesService::expresionSql('personas.fecha_nacimiento')`.
  - Para cada fila devolver: `empleado_id`, `cedula`, `cedula_numero`, `foto_url` (`/photo/{cedula}.webp` si existe el archivo en `app/storage/photos/`, o `null`), `nombre_completo`, `dependencia`, `departamento`, `cargo`, `estatus`, `estatus_actual`, `edad_texto`, `correo` (o `''`).
  - *(Opcional preparado para futuro PDF)*: dejar método documentado `obtenerDatosFicha(string $id): void` que invoque `public.fn_obtener_ficha_tecnica_empleado($empleadoId)` para cuando se conecte la librería PDF.
- [ ] **3.1.2** Registrar rutas en `app/router/web.php` y `app/router/api.php` (ID al final):
  - Web: `$router->get('/ficha-tecnica', [FichaTecnicaController::class, 'render'])->addMiddleware(SesionMiddleware::class);`
  - API: `POST /api/ficha-tecnica/datatable`, `GET /api/ficha-tecnica/datatable`, y `GET /api/ficha-tecnica/empleado/@id:[0-9]+`.

### Tarea 3.2: Frontend de Ficha Técnica y Navegación
- [ ] **3.2.1** Crear `resources/views/ficha_tecnica.blade.php`:
  - **Header (1 única card/indicador):** Card Bento con título **"Ficha Técnica del Personal"** y el contador destacado de la **cantidad total de empleados en general** (`{{ $total_empleados ?? 0 }}`, incluyendo activos, jubilados e inactivos), usando `rounded-3xl shadow-[0_15px_30px_rgba(0,0,0,0.05)]`.
  - **Tabla (`@component('components.contenedor_tabla')`):** Columnas: `Foto`, `Nombre y Apellido`, `Dependencia`, `Departamento`, `Cargo`, `Estatus`, `Edad`, `Correo`, `Acción`.
- [ ] **3.2.2** Crear `resources/js/templates/tabla_ficha_tecnica.js` y `resources/js/ficha_tecnica.js`:
  - Columna `Foto`: `<img src="/photo/${cedula_numero}.webp" alt="..." class="h-10 w-10 rounded-full object-cover border border-slate-200" onerror="this.onerror=null;this.src='/assets/icons/usuarioPrueba.webp';" />` (o fallback si `foto_url` es `null`, evitando peticiones 404 innecesarias cuando el backend ya informa `foto_url: null`).
  - Columna `Correo`: mostrar correo o `<span class="text-zinc-500 italic">Sin correo registrado</span>`.
  - Columna `Acción`: botón **"Descargar Ficha Técnica"** en color `bg-marca hover:bg-marca-700 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)]` con `data-accion="descargar-ficha"` y `data-id="${fila.empleado_id}"`. Al pulsar, mostrar toast informativo indicando que la generación de PDF quedará habilitada al instalar la librería, manteniendo el `empleado_id` listo.
- [ ] **3.2.3** Enlazar en el menú lateral:
  - Editar `resources/views/layouts/menu_lateral.blade.php` (línea 277): cambiar `href="#"` por `href="/ficha-tecnica"` en `"Ficha técnica"`.
  - Editar `resources/js/menuLateral.js` (línea 19): cambiar `url: '#'` por `url: '/ficha-tecnica'` en `{ label: 'Ficha técnica', url: '/ficha-tecnica' }`.

---

## FASE 4: Ajustes Puntuales en Vistas Existentes

### Tarea 4.1: Vista Archivos — Foto Circular del Trabajador en Modo "Todos"
- [ ] **4.1.1** Editar `app/Services/ExploradorArchivosService.php` (`raices()`, líneas 37–79):
  - Incluir en cada elemento devuelto `'foto_url' => $this->resolverFotoUrl((int) ($fila->cedula ?? 0))` y `'cedula_numero' => (int) ($fila->cedula ?? 0)` (reutilizando `resolverFotoUrl()` ya existente en la línea 330).
- [ ] **4.1.2** Editar `resources/js/archivos.js` (`cargarModoTodos()`, líneas 280–301):
  - Al lado izquierdo del icono de carpeta / nombre en `<summary>`, renderizar la foto circular (`h-10 w-10 rounded-full object-cover border border-slate-200 shrink-0`) apuntando a `r.foto_url || '/assets/icons/usuarioPrueba.webp'` con `onerror` al fallback `/assets/icons/usuarioPrueba.webp`.

### Tarea 4.2: Vista Asistencia — Ajuste de Altura de "Registrar Entrada o Salida"
- [ ] **4.2.1** Editar `resources/views/registro_asistencia.blade.php` (línea 76):
  - Agregar `self-start h-fit` al `<section>` del bloque *"Registrar Entrada o Salida"*:
    ```html
    <section class="col-span-full lg:col-span-5 xl:col-span-4 self-start h-fit rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)]">
    ```

### Tarea 4.3: Vista Tabla Maestra — Integración Completa de Tablas `tipo_*` y Catálogos Faltantes
- [ ] **4.3.1** Crear modelo `app/Model/Vacaciones/DiasFeriadosModel.php` para `public.dias_feriados` (`$primaryKey = 'feriado_id'`, `$timestamps = false`, `$fillable`: `fecha`, `mes`, `dia`, `tipo`, `descripcion`, `es_recurrente`, `activo`, con sus `$casts`).
- [ ] **4.3.2** Editar `app/Controller/TablasMaestrasController.php`:
  - Registrar en `self::CATALOGOS` las **11 tablas faltantes** (sumadas a las 14 ya existentes = **25 catálogos totales**):
    - `ciudades` (`CiudadesModel`, campo `ciudad`, límite 200, `tiene_activo: false`, relación `estado`, filtro `estado_id`, campo extra `capital` boolean).
    - `grado_discapacidad` (`GradoDiscapacidadModel`, campo `nombre_gradodis`, límite 100, `tiene_activo: false`, campos extra `porcentaje_min`, `porcentaje_max` numéricos 0–100 con validación `porcentaje_min <= porcentaje_max`).
    - `tipo_beneficios` (`TipoBeneficiosModel`, campo `tipo_beneficio`, límite 100, `tiene_activo: false`).
    - `tipo_discapacidad` (`TipoDiscapacidadModel`, campo `tipo_discapacidad`, límite 100, `tiene_activo: false`).
    - `tipo_egresos` (`TipoEgresosModel`, campo `tipo_egreso`, límite 200, `tiene_activo: false`, campo extra `descripcion` obligatorio).
    - `tipo_institucion_emisora` (`TipoInstitucionEmisoraModel`, campo `institucion`, límite 100, `tiene_activo: false`).
    - `tipo_movimientos` (`TipoMovimientosModel`, campo `tipo_movimiento`, límite 100, `tiene_activo: false`).
    - `tipo_patologias` (`TipoPatologiasModel`, campo `tipo_patologia`, límite 100, `tiene_activo: false`).
    - `tipo_sanciones` (`TipoSancionesModel`, campo `tipo_sancion`, límite 100, `tiene_activo: false`).
    - `tipo_tramite` (`TipoTramiteModel`, campo `tipo_tramite`, límite 100, `tiene_activo: false`).
    - `dias_feriados` (`DiasFeriadosModel`, campo `descripcion`, límite 150, `tiene_activo: true`, campos extra `tipo`, `es_recurrente`, `fecha`, `mes`, `dia` respetando `chk_dias_feriados_modalidad`).
  - Agregar `'ciudades' => ['estado']` en `self::RELACIONES`, incluir `'ciudades'` en el filtro por `estado_id` de `aplicarFiltros()`, y extender `construirPayload()` para validar los campos extra de `ciudades`, `grado_discapacidad`, `tipo_egresos` y `dias_feriados`.
- [ ] **4.3.3** Editar `resources/views/tabla_maestra.blade.php`:
  - Actualizar el contador de texto en la Card 1 (`25 Tablas Maestras institucionales conectadas`).
  - Agregar las **13 pestañas faltantes** en `#pestanas-catalogo` (incluyendo `tipo_documentos` y `tipo_parentesco` que ya estaban en backend pero faltaban en HTML) con diseño responsivo limpio (`grid-cols-2 sm:grid-cols-3 lg:grid-cols-4` o selector agrupado manteniendo estética Tailwind v4).
- [ ] **4.3.4** Editar `resources/js/templates/tabla_catalogo.js` y `resources/js/catalogo.js`:
  - Agregar las 13 configuraciones en `construirConfigCatalogos(estadosMapa)` marcando `tieneActivo: false` en los catálogos sin columna `activo`.
  - Soportar tipos de campo `textarea` (para `descripcion` de `tipo_egresos`), `date` (para `dias_feriados`), y checkboxes booleanos distintos de `activo` (ej. `capital` en `ciudades` y `es_recurrente` en `dias_feriados`, mostrando badge `Sí`/`No` en lugar de `Activo`/`Inactivo`).
  - En `construirColumnasCatalogo()` y `abrirModalEstadoCatalogo()`: cuando `config.tieneActivo === false`, mostrar botón **"Eliminar"** (icono `trash-2`, variante `red`) con mensaje de eliminación definitiva y manejo de error `409` si está en uso por otra tabla.

---

## FASE 5: Estandarización Global de Rutas (ID siempre al final)

### Tarea 5.1: Refactorizar las 17 Rutas en `app/router/api.php`
- [ ] **5.1.1** Actualizar `app/router/api.php` colocando `@id` siempre como último segmento (respetando precedencia: registrar rutas estáticas/específicas ANTES de rutas genéricas `/@id:[0-9]+`):
  1. `GET /empleados/@id:[0-9]+/familiares` → `GET /empleados/familiares/@id:[0-9]+`
  2. `GET /empleados/@id:[0-9]+/documentos` → `GET /empleados/documentos/@id:[0-9]+`
  3. `GET /empleados/@id:[0-9]+/recaudos` → `GET /empleados/recaudos/@id:[0-9]+`
  4. `POST /empleados/@id:[0-9]+/activar` → `POST /empleados/activar/@id:[0-9]+` (manteniendo `POST /empleados/activar` debajo si se usa con body)
  5. `POST /empleados/@id:[0-9]+/discapacidad` → `POST /empleados/discapacidad/@id:[0-9]+`
  6. `GET /familiares/@id:[0-9]+/recaudos` → `GET /familiares/recaudos/@id:[0-9]+`
  7. `POST /familiares/@id:[0-9]+/discapacidad` → `POST /familiares/discapacidad/@id:[0-9]+`
  8. `POST /ausencias/@id:[0-9]+/reanudar` → `POST /ausencias/reanudar/@id:[0-9]+`
  9. `POST /ausencias/reposos/@id:[0-9]+/validar` → `POST /ausencias/reposos/validar/@id:[0-9]+`
  10. `POST /vacaciones/@id:[0-9]+/estatus` → `POST /vacaciones/estatus/@id:[0-9]+`
  11. `POST /beneficios/@id:[0-9]+/aprobar` → `POST /beneficios/aprobar/@id:[0-9]+`
  12. `POST /usuarios/@id:[0-9]+/estatus` → `POST /usuarios/estatus/@id:[0-9]+`
  13. `GET /usuarios/@id:[0-9]+/permisos` → `GET /usuarios/permisos/@id:[0-9]+`
  14. `PUT /usuarios/@id:[0-9]+/permisos` → `PUT /usuarios/permisos/@id:[0-9]+`
  15. `PUT /roles/@id:[0-9]+/permisos` → `PUT /roles/permisos/@id:[0-9]+`
  16. `POST /documentos/@id:[0-9]+/reemplazar` → `POST /documentos/reemplazar/@id:[0-9]+`
  17. `POST /catalogos/@tipo/@id:[0-9]+/activar` → `POST /catalogos/@tipo/activar/@id:[0-9]+` (registrar antes de `PUT/DELETE /catalogos/@tipo/@id:[0-9]+`)

### Tarea 5.2: Sincronizar Todas las Llamadas `Solicitud.*` / `fetch` en JS
- [ ] **5.2.1** Actualizar endpoints en módulos de Empleados y Familiares:
  - `resources/js/components/modal/abrirModalFamiliaresEmpleado.js` (línea 50): `/api/empleados/familiares/${empleado.empleado_id}`
  - `resources/js/editar_empleado.js` (línea 634): `/api/empleados/recaudos/${empleadoId}`
  - `resources/js/registros_empleados.js` (línea 265): `/api/empleados/discapacidad/${empleado.empleado_id}`
  - `resources/js/editar_familiar.js` (línea 220): `/api/familiares/recaudos/${familiaId}`
  - `resources/js/registros_familiares.js` (línea 231): `/api/familiares/discapacidad/${familiar.familia_id}`
- [ ] **5.2.2** Actualizar endpoints en Ausencias, Vacaciones y Beneficios:
  - `resources/js/registro_ausencia.js` (líneas 308 y 405): `/api/ausencias/reposos/validar/${detalle.dtreposo_id}` y `/api/ausencias/reanudar/${registro.ausencia_id}`
  - `resources/js/registro_vacaciones.js` (líneas 379 y 488): `/api/vacaciones/estatus/${id}`
  - `resources/js/registro_beneficios.js` (línea 216): `/api/beneficios/aprobar/${registro.dtbeneficio_id}`
- [ ] **5.2.3** Actualizar endpoints en Usuarios, Roles y Catálogos:
  - `resources/js/usuarios.js` (líneas 259, 280, 360): `/api/usuarios/permisos/${usuario.usuario_id}` y `/api/usuarios/estatus/${usuario.usuario_id}`
  - `resources/js/roles_permisos.js` (línea 151): `/api/roles/permisos/${rolSeleccionado.rol_id}`
  - `resources/js/catalogo.js` (línea 352): `/api/catalogos/${catalogoActivo}/activar/${id}`

### Tarea 5.3: Revisión de Rutas
- [ ] **5.3.1** Ejecutar búsqueda regex sobre `resources/js/`, `resources/views/` y `app/` buscando patrones `/api/[^'"`]+/\$\{[^}]+\}/` y `/@[a-zA-Z0-9_]+:[0-9]+/` para asegurar **0 coincidencias** con IDs intermedios.

---

## FASE 6: Auditoría y Refactorización DRY de JS y Plantillas HTML

### Tarea 6.1: Unificar Modales de Confirmación (`<dialog role="alertdialog">`)
- [ ] **6.1.1** Crear componente Blade único `resources/views/components/modal_alerta_confirmacion.blade.php` (reutilizando paleta Tailwind v4, alerta 50/200/800 `yellow`/`red` configurable, sombra `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`, botón cancelar rojo y botón aceptar verde/rojo configurables).
- [ ] **6.1.2** Crear helper JS único `resources/js/components/modal/confirmarAccion.js` exportando `crearConfirmadorDialogo(selector)` (o `confirmarDialogo(selector, opciones)`):
  - Encapsula `showModal()`, promesa con `returnValue`, fallback para navegadores sin `closedBy`, actualización dinámica de título/mensaje/submensaje y cierre limpio.
- [ ] **6.1.3** Reemplazar los `<dialog role="alertdialog">` manuales y sus bloques JS duplicados (~45 líneas repetidas en cada archivo) por `components.modal_alerta_confirmacion` + `confirmarAccion.js` en:
  - `resources/views/registro_beneficios.blade.php` + `resources/js/registro_beneficios.js`
  - `resources/views/precarga_beneficios.blade.php` + `resources/js/precarga_beneficios.js`
  - `resources/views/precarga_vacaciones.blade.php` + `resources/js/precarga_vacaciones.js`
  - `resources/views/archivos.blade.php` + `resources/js/archivos.js`
  - `resources/views/usuarios.blade.php` + `resources/js/usuarios.js`

### Tarea 6.2: Mejorar `Modal.js` y Centralizar Helpers HTML/Avatar Duplicados
- [ ] **6.2.1** Editar `resources/js/components/modal/Modal.js`:
  - Soportar `opciones.tamano` (`sm` | `md` | `lg` | `xl`) alternando `max-w-md` / `max-w-xl` / `max-w-3xl` / `max-w-5xl` dinámicamente.
  - Soportar `opciones.textoCancelar` para actualizar el botón `[data-modal-cerrar]`.
  - Invocar `if (typeof opciones.alAbrir === 'function') opciones.alAbrir(this.dialogo);` después de inyectar contenido y abrir el diálogo (corrigiendo el bug detectado en `registro_vacaciones.js`).
- [ ] **6.2.2** Crear `resources/js/utils/html.js` centralizando utilidades repetidas:
  - `escaparHtml(texto)`
  - `obtenerIniciales(nombreCompletoOPrimero, apellidoOpcional)`
  - `renderAvatarCircular({ fotoUrl, nombre, fallbackUrl = '/assets/icons/usuarioPrueba.webp', tamanoClase = 'h-10 w-10' })`
  - Reemplazar definiciones locales en `archivos.js`, `inicio.js`, `ficha_tecnica.js` y `tabla_ficha_tecnica.js`.

### Tarea 6.3: Extraer Formularios y Plantillas HTML Repetitivas Construidas en JS
- [ ] **6.3.1** Unificar formulario de discapacidad CONAPDIS duplicado:
  - Crear partial Blade `<template id="tpl-form-discapacidad">` en `resources/views/components/templates/form_discapacidad.blade.php` (o helper compartido `resources/js/components/modal/modalDiscapacidad.js` clonando `<template>`).
  - Reutilizarlo en `resources/js/registros_empleados.js` y `resources/js/registros_familiares.js`, eliminando `renderFormularioDiscapacidad` y `renderFormularioDiscapacidadFamiliar`.
- [ ] **6.3.2** Extraer bloques HTML estáticos de modales a `<template>` en sus respectivas vistas Blade (evitando concatenar bloques largos de Tailwind en strings JS):
  - `resources/views/registro_vacaciones.blade.php` + `resources/js/registro_vacaciones.js`: `<template id="tpl-form-editar-vacaciones">` y `<template id="tpl-form-suspender-vacaciones">`.
  - `resources/views/registro_ausencia.blade.php` + `resources/js/registro_ausencia.js`: `<template>` para edición/reanudación de ausencias.
  - `resources/views/roles_permisos.blade.php` + `resources/js/roles_permisos.js`: `<template id="tpl-form-rol">`.
  - `resources/views/usuarios.blade.php` + `resources/js/usuarios.js`: `<template id="tpl-form-editar-usuario">`.

### Tarea 6.4: Cierre
- [ ] **6.4.1** Confirmar que no se agregó CSS a `resources/css/input.css` ni a `resources/css/output.css` (cualquier CSS específico de una vista debe vivir en `resources/css/{nombre_vista}.css`).
- [ ] **6.4.2** Entregar resumen final conciso de archivos creados/modificados sin ejecutar pruebas ni chequeos automatizados.

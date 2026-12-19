# Plan Técnico de Implementación — Nuevos Módulos Atlas INCES

> **Modo Planificación (Arquitecto Senior → Ejecución por Hydrogen)**
> Este documento contiene la especificación exacta, atómica y verificada contra el repositorio real (`c:\laragon\www\atlas`) y la base de datos PostgreSQL activa (`talento_humano`).
> **Regla de ejecución para Hydrogen:** Ejecutar **estrictamente una fase y sub-paso a la vez**, reutilizar todos los componentes/servicios listados en la Sección 1, no inventar clases ni tablas fuera de este plan y ejecutar `composer check` (PHPUnit + PHPStan nivel 8) al cerrar cada fase de backend.

---

## 1. Resumen de Auditoría (Hechos Verificados en Repositorio y BD)

### 1.1 Stack Real y Convenciones del Proyecto
- **Framework / DI:** FlightPHP v3 (`flightphp/core` ^3.18) + Dice DI (`level-2/dice` ^4.0) configurado en `app/config/services.php`.
- **ORM / BD:** **Eloquent ORM Standalone** (`illuminate/database` ^13.40 via `Capsule`) conectado a **PostgreSQL** (`schema: public`, BD `talento_humano`). *(Nota: Aunque el `AGENTS.md` raíz menciona Twig/ActiveRecord del skeleton genérico, el proyecto real usa **BladeOne + Eloquent ORM + PostgreSQL**).*
- **Motor de Vistas:** **BladeOne** (`eftec/bladeone` ^5.0) con plantillas en `resources/views/*.blade.php` y componentes en `resources/views/components/*.blade.php`.
- **CSS / Build:** **Tailwind CSS v4.3.3** (`@tailwindcss/cli`, `resources/css/input.css` → `resources/css/output.css`, color de marca `--color-marca: #052659`, escala `marca-10` a `marca-950`) + `resources/css/app.css` + **Lucide Icons** (`/lib/js/lucideIcons/lucide.min.js`) + **Flatpickr** (CDN `es.js`) + **DataTables 3.1.5**.
- **Reglas UI obligatorias del proyecto:**
  - Contenedor principal Bento Grid: `grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada`.
  - **Card 1 (Hero / KPI principal) SIEMPRE oscura/negra:** `rounded-3xl border border-zinc-900 bg-zinc-950 p-6 sm:p-7 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)]`.
  - **Card 2:** `bg-marca border-marca text-white`; **Cards 3+:** `bg-white border-slate-200` con iconos en contenedores suaves (`bg-green-100 text-green-800`, `bg-yellow-100 text-yellow-800`, `bg-sky-100 text-sky-800`, `bg-red-100 text-red-800`).
  - **Sombra estricta:** `shadow-[0_15px_30px_rgba(0,0,0,0.05)]` (prohibido `shadow-md`, `shadow-lg`, `shadow-xl`).
  - **Fondo principal:** `bg-slate-50`.
- **Calidad:** `composer test` (PHPUnit), `composer analyse` (PHPStan nivel 8), `composer check` (ambos).

### 1.2 Arquitectura Backend, Rutas, Permisos y Sesiones Existentes
| Archivo Real | Rol / Convención | Qué se reutiliza |
|---|---|---|
| `app/Controller/BaseController.php` | Controlador padre abstracto | `renderVista()`, `jsonOk()`, `jsonError()`, `responderDataTable()`, `idPositivo()`, `entradaDataTable()`, `responderExcepcion()`, `parsearListaIdsEnteros()`, `archivoSubido()`. |
| `app/router/web.php` | Vistas BladeOne protegidas | Patrón `$router->get('/ruta', [Ctrl::class, 'render'])->addMiddleware(SesionMiddleware::class)->addMiddleware(PermisosMidleware::permiso('...'))`. |
| `app/router/api.php` | Endpoints JSON bajo `/api` | Grupo `/api` envuelto en `SesionMiddleware::class` + `PermisosMidleware::permiso(...)` / `PermisosMidleware::alguno([...])`. |
| `app/Middleware/SesionMiddleware.php` | Sesión y contexto PostgreSQL | **YA propaga automáticamente** `app.current_user_id`, `app.current_ip`, `app.current_browser` y `app.current_os` en PostgreSQL mediante `set_config(...)`. Los nuevos triggers de historial leerán `current_setting('app.current_user_id', true)` sin código extra en controladores. |
| `app/Middleware/PermisosMidleware.php` | Control de acceso granular | Verifica `ContextoSesion::tieneAlgunPermiso(...)` y devuelve 403 JSON en `/api/*` o vista `layouts.permiso_acceso` en web. |
| `app/Services/ContextoSesion.php` | Lectura de sesión | `id()`, `empleadoId()`, `role()`, `esAdministrador()` (**bypass automático para rol `Administrador`**), `tienePermiso()`, `tieneAlgunPermiso()`, `hasRole()`. |
| `app/Services/GestorDocumentos.php` | Gestión documental y Expediente | `subir($archivo, $tipoDocumentoId, $empleadoId, $familiaId = null)` y `reemplazar(...)`. Valida MIME/extensiones, guarda en `app/storage/DocumentosInces/{V\|E}{cedula}-E{empleado_id}/`, marca versión anterior como `'No vigente'` y crea registro `'Vigente'` en `public.documentos`. |
| `app/Services/CatalogosService.php` | Catálogos con caché en memoria | `estatus()`, `estadosCiviles()`, `cargos()`, `departamentos()`, `dependencias()`, `nivelesAcademicos()`, `carreras()`, `tiposParentesco()`, `tiposDocumentos()`, `estados()`, `municipiosPorEstado()`, `parroquiasPorMunicipio()`, `buscarEmpleadosActivosParaSelect()`, `recaudosParaEmpleado()`, `formatearNombre()`, `formatearCedula()`. |
| `app/Services/VacacionesService.php` | Motor de vacaciones INCES | `obtenerDiasDisponibles()`, `historialIndividualEmpleado()`, `listarSolicitudesVacaciones()`, `registrarSolicitudVacaciones()`, `calcularFechaFinYReincorporacion()`, `obtenerCatalogoFeriados()`. |
| `app/Services/AusenciasRepososService.php` | Motor de permisos y reposos | `obtenerEstadoLimitePermisosMensuales()`, `listarHistorialAusencia()`, `mapaHistorialPorAusencias()`, consultas sobre `ausencia_justificada`, `detalle_permiso`, `detalle_reposo`. |
| `app/Services/EmpleadoExpedienteService.php` | Alta/Edición de empleados | `registrar()`, `actualizar()`, `obtenerTelefonosNormalizados()`, `normalizarTipoVivienda()`. Maneja auto-activación `estatus_actual = 2` → `1` al completar recaudos. |
| `app/Services/FamiliaresService.php` | Alta/Edición de familiares | `registrar()`, `actualizar()`, `esParentescoHijo()`, `esMenorDeNueve()`, `generarCedulaTemporalUnica()`. |
| `app/Services/DataTableEloquent.php` | DataTables Server-Side | Paginación, ordenamiento, búsqueda y bloque `resumen` reactivo para las KPI cards. |
| `app/Controller/AsistenciaController.php` | Referencia de autogestión | Patrón ya existente para empleado logueado (`/asistencia/empleado` usando `ContextoSesion::empleadoId()`). |
| `app/Controller/HcmController.php` + `app/Services/HcmService.php` | Referencia de módulo moderno | Patrón exacto de Bento Grid + KPIs reactivas + tabla agrupada + modal de historial + carga de documentos al expediente. |

### 1.3 Componentes Frontend (Blade y JS) Existentes a Reutilizar
| Archivo Real | Uso Obligatorio |
|---|---|
| `resources/views/layouts/app.blade.php` | Layout base (carga Lucide, Flatpickr `es.js`, `app.css`, `output.css`, `animaciones.js`, `dropdownOpciones.js`). |
| `resources/views/layouts/menu_lateral.blade.php` | Sidebar HTML tradicional (acordeones + `data-menu`). **Requiere agregar control de visibilidad por permisos/rol y los nuevos enlaces.** |
| `resources/js/menuLateral.js` | Sidebar JS (`menusData` para burbuja colapsada). **Requiere sincronizar `menusData` y respetar permisos renderizados en DOM.** |
| `resources/views/components/contenedor_tabla.blade.php` | Contenedor Bento de tabla con cabecera, icono, botón refrescar (`boton_refrescar_tabla`) y slot `acciones`. |
| `resources/views/components/select.blade.php` + `resources/js/components/select/selectPersonalizado.js` | Select personalizado con buscador y soporte `remoteUrl` (`/api/select/empleados`, `/api/select/usuarios-jefatura`). |
| `resources/views/components/input.blade.php` | Input estándar con manejo de errores (`#{id}-error`). |
| `resources/views/components/file.blade.php` | Input file estilizado con botón negro (`file:bg-zinc-900`). |
| `resources/views/components/tarjeta_recaudo.blade.php` + `resources/js/components/recaudos/gestorRecaudosDirectos.js` | Tarjetas de recaudos con estado Vigente/Obligatorio/Opcional y subida directa. |
| `resources/views/components/modal.blade.php` + `resources/js/components/modal/Modal.js` | Modales nativos `<dialog>` accesibles con animación de apertura/cierre. |
| `resources/views/components/modal_confirmacion.blade.php` + `resources/js/components/modal/confirmarAccion.js` | Confirmaciones de acciones críticas (aprobar/rechazar lotes, desactivar/egresar). |
| `resources/views/components/alerta_formulario.blade.php` + `resources/js/components/alerta/alerta.js` | Alertas inline en formularios (`notificarErrorFormulario`, `notificarExitoFormulario`, `limpiarAlertaFormulario`). |
| `resources/views/components/boton.blade.php` | Botones sólidos (`variante`: `marca`, `negro`, `green`, `red`, `yellow`, `sky`, `secundario`). |
| `resources/views/components/dropdown_opciones.blade.php` + `resources/js/components/dropdown/dropdownOpciones.js` | Botón dropdown **fuera de tablas** con portal en `document.body`. *(Se agregará prop opcional `'variante' => 'negro'` para renderizarlo en `bg-zinc-900 text-white` sin romper vistas previas).* |
| `resources/js/components/dropdown/crearDropdownAcciones.js` | **Botón dropdown negro dentro de tablas** (`variante: 'zinc'` → `bg-zinc-900 text-white hover:bg-zinc-800`). |
| `resources/js/class/GestorDataTable.js` | Wrapper de DataTables 3.1.5 con `obtenerFiltros`, `alCargar`, `alFiltrar`, `alAccionar`, animación escalonada de filas (`animarFilasTabla`) y re-renderizado de Lucide. |
| `resources/js/class/Solicitud.js` | Cliente HTTP `fetch` con soporte JSON y `FormData`, cancelación y manejo automático de 401. |
| `resources/js/utils/animaciones.js` | Animación de entrada de cards (`atlas-vista-entrada`) y **`animarValorMetrica(selector, valor)`** para actualización reactiva de KPIs. |
| `resources/js/utils/formatearFecha.js` | `formatearFecha()`, `formatearHora12h()`, `inicializarCampoFechaDobleFormato()` e **`inicializarRangoFechasDobleFormato(inputInicio, inputFin, { alCambiarRango })`** (soporta solo fecha inicio, solo fecha fin o ambas). |
| `resources/js/utils/filtrosTabla.js` | **`leerFiltros({...})`** centralizado (`fechaInicio`, `fechaFin`, `departamento`, `dependencia`, `nivelAcademico`, `carrera`, `estatusTexto`, etc.). |
| `resources/js/utils/refrescarTabla.js` | `vincularBotonRefrescarTabla()`. |
| `resources/js/utils/calcularDiasHabiles.js` | Cálculo de días hábiles excluyendo fines de semana y feriados INCES. |
| `resources/js/utils/ubicacionSelects.js` | Selects en cascada Estado → Municipio → Parroquia. |
| `resources/js/components/badge/crearBadge.js` | Badges sólidos semánticos (`green`, `red`, `yellow`, `sky`, `marca`, `zinc`). |
| `resources/js/components/perfil/renderColumnaTrabajador.js` | Columna estándar de trabajador (nombre + cédula + cargo/nivel). |
| `resources/js/components/toast/toast.js` | Notificaciones toast (`mostrarToast('success'|'error'|'warning'|'info', mensaje)`). |
| `resources/js/components/ausencias/renderHistorialAusencia.js` | Render de línea de tiempo de permisos/reposos. |

### 1.4 Auditoría Real de Base de Datos (PostgreSQL `talento_humano`)
- **Roles existentes (`public.rol`):** `1` `Administrador` · `2` `Jefatura` (usuarios activos: `jefatura_user1` ID 8, `jefatura_user2` ID 9) · `3` `Analista` · `4` `Especialista` · `5` `Empleado` (usuarios activos: `andres789` ID 5, `empleado_user1` ID 14, `empleado_user2` ID 15).
- **Valores reales de `empleados.estatus_actual`:** `1` Activo (534 filas) · `2` En espera / Documentos pendientes · `3` Sin contratar · `0` Inactivo / Egresado (517 filas). Total: 1.051 empleados.
- **Estatus laboral (`public.estatus`):** `1` Contratado · `4` Empleado · `6` **Jubilado** (89 empleados) · `8` Obrero · `9` Pasante · `10` Tributo · `11` Vigilancia.
- **Niveles académicos (`public.nivel_academicos`):** `1` Primaria (`jerarquia=1`) · `2` Secundaria (`2`) · `3` Técnico Medio (`3`) · `4` TSU (`4`) · `5` Licenciatura (`5`) · `6` Ingeniería (`6`) · `7` Especialización (`7`) · `8` Maestría (`8`) · `9` Doctorado (`9`) · `10` Postdoctorado (`10`).
- **Carreras (`public.carrera`):** 6 registros activos. **Departamentos:** 46. **Dependencias (centros/sedes):** 47. **Cargos:** 9.
- **Tipos de movimiento (`public.tipo_movimientos`):** `1` Ingreso de Personal · `2` Cambio de Departamento · `3` Cambio de Dependencia y Sede Regional · `7` Traslado de Personal · `9` Otorgamiento de Jubilación Ordinaria y Especial · `10` Pase a Condición de Pensionado · `15` Egreso, Retiro y Culminación de Relación Laboral.
- **Tipos de egreso (`public.tipo_egresos`):** `1` Renuncia Voluntaria · `2` Jubilación Ordinaria · `3` Jubilación Especial · `4` Culminación de Contrato · `5` Pase a Condición de Pensionado · `6` Incapacidad Absoluta y Permanente · `7` Destitución por Procedimiento Administrativo · `8` Fallecimiento del Trabajador · `9` Retiro por Reconvención Laboral · `10` Vencimiento de Período de Prueba.
- **Tablas existentes aprovechables:**
  - `public.detalle_movimiento` (1.490 filas), `public.detalle_ingreso` (1.000 filas), `public.detalle_egreso` (200 filas — **NO truncar; extender con `ALTER TABLE ... ADD COLUMN IF NOT EXISTS`**), `public.detalle_traslado` (0 filas — **extender con `ALTER TABLE`**).
  - `public.documentos` (nota: `estatus_documento` es `VARCHAR(10)`, usa `'Vigente'` y `'No vigente'`), `public.tipo_documentos` (IDs 1..23 existentes).
  - `public.permisos` (IDs 1..98; **ya existen** `ingresos.ver/crear/editar`, `egresos.ver/crear/editar`, `movilizacion.ver/crear/editar`, `postulantes.ver/crear/editar`, pero no estaban en uso en rutas).
- **Decisión arquitectónica para Ingresos (Postulantes):**
  - La tabla legacy `public.postulacion` (0 filas) exige `persona_id NOT NULL`, `cargo_id NOT NULL`, `departamento_id NOT NULL`, `dependencia_id NOT NULL`, y `public.personas` exige `cedula`, `fecha_nacimiento`, `segundo_nombre`, `segundo_apellido`, `genero`, `nacionalidad` NOT NULL.
  - En la Etapa 1 del Módulo de Ingresos solo se capturan **primer nombre, primer apellido, teléfono, nivel académico y carrera**. Por ello se crean `public.ingresos_postulantes` y `public.ingresos_postulantes_documentos` (dedicadas, limpias, relacionadas con `nivel_academicos`, `carrera`, `usuarios` y `tipo_documentos`). Al formalizar (Etapa 5), el candidato se promueve transaccionalmente a `personas` + `telefono_personas` + `empleados` (`estatus_actual = 2`) + `detalle_movimiento` + `detalle_ingreso` + `documentos` (vía `GestorDocumentos`).

---

## 2. Fase 1: Base de Datos (PostgreSQL)

### Paso 1.1 — Crear archivo de migración
Crear el archivo exacto:
`migrations/20261219120000_modulos_autogestion_jubilados_movimientos.pgsql.sql`

> **Importante:** Seguir el formato de migración del proyecto (`-- +migrate Up` / `-- +migrate Down` o sentencias idempotentes `IF NOT EXISTS` compatibles con `php runway migrate`). Ejecutar `php runway migrate` al finalizar.

```sql
-- ============================================================================
-- Migración: Portal Empleado, Jubilados, Ingresos (Postulantes), Egresos,
--            Traslados e Historial Unificado de Movimientos con Triggers.
-- ============================================================================
-- +migrate Up

-- ----------------------------------------------------------------------------
-- 1. TABLA DEDICADA: public.ingresos_postulantes (Flujo completo de Ingresos)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.ingresos_postulantes (
    ingreso_postulante_id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    primer_nombre         VARCHAR(100) NOT NULL,
    primer_apellido       VARCHAR(100) NOT NULL,
    telefono              VARCHAR(20)  NOT NULL,
    nivel_academico_id    INTEGER      NOT NULL REFERENCES public.nivel_academicos(nivel_academico_id),
    carrera_id            INTEGER      NULL     REFERENCES public.carrera(carrera_id),
    nacionalidad          VARCHAR(2)   NULL,
    cedula                INTEGER      NULL,
    correo                VARCHAR(255) NULL,
    estatus               VARCHAR(30)  NOT NULL DEFAULT 'EN_ESPERA',
    usuario_jefatura_id   INTEGER      NULL     REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    usuario_registro_id   INTEGER      NULL     REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    fecha_asignacion_jefe TIMESTAMPTZ  NULL,
    fecha_decision_jefe   TIMESTAMPTZ  NULL,
    fecha_entrevista      TIMESTAMPTZ  NULL,
    fecha_formalizacion   TIMESTAMPTZ  NULL,
    observaciones         TEXT         NULL,
    persona_id            INTEGER      NULL     REFERENCES public.personas(persona_id) ON DELETE SET NULL,
    empleado_id           INTEGER      NULL     REFERENCES public.empleados(empleado_id) ON DELETE SET NULL,
    creado_en             TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en        TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_ingresos_postulantes_estatus CHECK (
        estatus IN (
            'EN_ESPERA',
            'ASIGNADO_JEFATURA',
            'ENTREVISTA',
            'RECHAZADO',
            'SELECCIONADO',
            'PENDIENTE',
            'FORMALIZADO'
        )
    )
);

CREATE INDEX IF NOT EXISTS idx_ingresos_post_estatus       ON public.ingresos_postulantes (estatus);
CREATE INDEX IF NOT EXISTS idx_ingresos_post_nivel_carrera ON public.ingresos_postulantes (nivel_academico_id, carrera_id);
CREATE INDEX IF NOT EXISTS idx_ingresos_post_jefatura      ON public.ingresos_postulantes (usuario_jefatura_id, estatus);
CREATE INDEX IF NOT EXISTS idx_ingresos_post_creado_en     ON public.ingresos_postulantes (creado_en DESC);

-- ----------------------------------------------------------------------------
-- 2. TABLA: public.ingresos_postulantes_documentos (Títulos, Cursos, Recaudos)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.ingresos_postulantes_documentos (
    ingreso_doc_id        INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    ingreso_postulante_id INTEGER      NOT NULL REFERENCES public.ingresos_postulantes(ingreso_postulante_id) ON DELETE CASCADE,
    tipo_documento_id     INTEGER      NOT NULL REFERENCES public.tipo_documentos(tpdocumentos_id),
    categoria             VARCHAR(30)  NOT NULL,
    etiqueta_detalle      VARCHAR(180) NULL,
    ruta                  VARCHAR(255) NOT NULL,
    nombre_original       VARCHAR(255) NOT NULL,
    tamano                INTEGER      NOT NULL,
    formato               VARCHAR(10)  NOT NULL,
    documento_id          INTEGER      NULL REFERENCES public.documentos(documentos_id) ON DELETE SET NULL,
    usuario_subida_id     INTEGER      NULL REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    fecha_subida          TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_ingresos_docs_categoria CHECK (
        categoria IN ('TITULO', 'CURSO', 'RECAUDO_BASE', 'NOTIFICACION', 'CONTRATO')
    )
);

CREATE INDEX IF NOT EXISTS idx_ingresos_docs_postulante ON public.ingresos_postulantes_documentos (ingreso_postulante_id, categoria);

-- ----------------------------------------------------------------------------
-- 3. TABLA: public.jubilados_registros (Jubilaciones INCES y Fe de Vida)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.jubilados_registros (
    jubilado_id                 INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empleado_id                 INTEGER      NOT NULL UNIQUE REFERENCES public.empleados(empleado_id) ON DELETE RESTRICT,
    tipo_jubilacion             VARCHAR(30)  NOT NULL,
    subtipo_especial            VARCHAR(40)  NULL,
    aprobacion_gerencia_general BOOLEAN      NOT NULL DEFAULT FALSE,
    anos_servicio               SMALLINT     NULL,
    edad_al_jubilar             SMALLINT     NULL,
    fecha_jubilacion            DATE         NOT NULL DEFAULT CURRENT_DATE,
    numero_resolucion           VARCHAR(50)  NULL,
    fe_vida_vigente             BOOLEAN      NOT NULL DEFAULT FALSE,
    fe_vida_fecha_ultima        DATE         NULL,
    fe_vida_fecha_vencimiento   DATE         NULL,
    reside_exterior             BOOLEAN      NOT NULL DEFAULT FALSE,
    pais_residencia             VARCHAR(100) NULL,
    exposicion_motivos_exterior TEXT         NULL,
    estatus                     VARCHAR(30)  NOT NULL DEFAULT 'ACTIVO',
    observaciones               TEXT         NULL,
    usuario_registro_id         INTEGER      NULL REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    creado_en                   TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en              TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_jubilados_tipo CHECK (
        tipo_jubilacion IN ('REGLAMENTARIA', 'ESPECIAL', 'RECONVENCION_LABORAL')
    ),
    CONSTRAINT chk_jubilados_subtipo_especial CHECK (
        subtipo_especial IS NULL OR subtipo_especial IN ('COMPENSACION_EDAD', 'SALUD_INCAPACIDAD', 'MERITO')
    ),
    CONSTRAINT chk_jubilados_estatus CHECK (
        estatus IN ('EN_TRAMITE', 'ACTIVO', 'SUSPENDIDO_FE_VIDA', 'FALLECIDO')
    )
);

CREATE INDEX IF NOT EXISTS idx_jubilados_tipo_estatus ON public.jubilados_registros (tipo_jubilacion, estatus);
CREATE INDEX IF NOT EXISTS idx_jubilados_fecha        ON public.jubilados_registros (fecha_jubilacion DESC);
CREATE INDEX IF NOT EXISTS idx_jubilados_fe_vida      ON public.jubilados_registros (fe_vida_vigente, fe_vida_fecha_vencimiento);

-- ----------------------------------------------------------------------------
-- 4. EXTENSIÓN SEGURA: public.detalle_egreso (Preserva las 200 filas actuales)
-- ----------------------------------------------------------------------------
ALTER TABLE public.detalle_egreso
    ADD COLUMN IF NOT EXISTS categoria_egreso       VARCHAR(40)  NULL,
    ADD COLUMN IF NOT EXISTS subtipo_egreso         VARCHAR(60)  NULL,
    ADD COLUMN IF NOT EXISTS estatus_flujo          VARCHAR(40)  NOT NULL DEFAULT 'CERRADO_ENVIADO_CARACAS',
    ADD COLUMN IF NOT EXISTS documento_principal_id INTEGER      NULL REFERENCES public.documentos(documentos_id) ON DELETE SET NULL,
    ADD COLUMN IF NOT EXISTS observacion_etapa      TEXT         NULL,
    ADD COLUMN IF NOT EXISTS usuario_registro_id    INTEGER      NULL REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    ADD COLUMN IF NOT EXISTS actualizado_en         TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE public.detalle_egreso
    DROP CONSTRAINT IF EXISTS chk_detalle_egreso_estatus_flujo;

ALTER TABLE public.detalle_egreso
    ADD CONSTRAINT chk_detalle_egreso_estatus_flujo CHECK (
        estatus_flujo IN (
            'SOLICITUD',
            'REVISION_JEFA_RRHH',
            'APROBACION_REGIONAL',
            'CERRADO_ENVIADO_CARACAS',
            'RECHAZADO'
        )
    );

ALTER TABLE public.detalle_egreso
    DROP CONSTRAINT IF EXISTS chk_detalle_egreso_categoria;

ALTER TABLE public.detalle_egreso
    ADD CONSTRAINT chk_detalle_egreso_categoria CHECK (
        categoria_egreso IS NULL OR categoria_egreso IN (
            'JUBILACION',
            'PRESTACION_SERVICIOS',
            'PENSION',
            'FALLECIMIENTO'
        )
    );

CREATE INDEX IF NOT EXISTS idx_detalle_egreso_flujo ON public.detalle_egreso (estatus_flujo, fecha DESC);
CREATE INDEX IF NOT EXISTS idx_detalle_egreso_cat   ON public.detalle_egreso (categoria_egreso, tpegreso_id);

-- ----------------------------------------------------------------------------
-- 5. EXTENSIÓN SEGURA: public.detalle_traslado
-- ----------------------------------------------------------------------------
ALTER TABLE public.detalle_traslado
    ADD COLUMN IF NOT EXISTS tipo_traslado       VARCHAR(40)  NOT NULL DEFAULT 'INTERNO_DEPARTAMENTO',
    ADD COLUMN IF NOT EXISTS ente_externo        VARCHAR(180) NULL,
    ADD COLUMN IF NOT EXISTS fecha_fin_comision  DATE         NULL,
    ADD COLUMN IF NOT EXISTS numero_memorando    VARCHAR(50)  NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS documento_id        INTEGER      NULL REFERENCES public.documentos(documentos_id) ON DELETE SET NULL,
    ADD COLUMN IF NOT EXISTS estatus_traslado    VARCHAR(30)  NOT NULL DEFAULT 'EJECUTADO',
    ADD COLUMN IF NOT EXISTS usuario_registro_id INTEGER      NULL REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    ADD COLUMN IF NOT EXISTS creado_en           TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE public.detalle_traslado
    DROP CONSTRAINT IF EXISTS chk_detalle_traslado_tipo;

ALTER TABLE public.detalle_traslado
    ADD CONSTRAINT chk_detalle_traslado_tipo CHECK (
        tipo_traslado IN ('INTERNO_DEPARTAMENTO', 'OTRO_CENTRO_SEDE', 'COMISION_SERVICIO')
    );

ALTER TABLE public.detalle_traslado
    DROP CONSTRAINT IF EXISTS chk_detalle_traslado_estatus;

ALTER TABLE public.detalle_traslado
    ADD CONSTRAINT chk_detalle_traslado_estatus CHECK (
        estatus_traslado IN ('PENDIENTE', 'EJECUTADO', 'FINALIZADO', 'ANULADO')
    );

CREATE INDEX IF NOT EXISTS idx_detalle_traslado_tipo_fecha ON public.detalle_traslado (tipo_traslado, fecha_notificacion DESC);
CREATE INDEX IF NOT EXISTS idx_detalle_traslado_mov        ON public.detalle_traslado (dtmovimiento_id);

-- ----------------------------------------------------------------------------
-- 6. TABLA INMUTABLE: public.historial_movimientos_empleado (Auditoría Total)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.historial_movimientos_empleado (
    historial_movimiento_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    modulo                  VARCHAR(30)  NOT NULL,
    entidad_tabla           VARCHAR(60)  NOT NULL,
    entidad_id              INTEGER      NOT NULL,
    empleado_id             INTEGER      NULL REFERENCES public.empleados(empleado_id) ON DELETE SET NULL,
    ingreso_postulante_id   INTEGER      NULL REFERENCES public.ingresos_postulantes(ingreso_postulante_id) ON DELETE CASCADE,
    accion                  VARCHAR(60)  NOT NULL,
    estatus_anterior        VARCHAR(60)  NULL,
    estatus_nuevo           VARCHAR(60)  NOT NULL,
    motivo_detalle          TEXT         NULL,
    datos_extra             JSONB        NULL,
    usuario_id              INTEGER      NULL REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    fecha_evento            TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_hist_mov_modulo CHECK (
        modulo IN ('INGRESO', 'EGRESO', 'TRASLADO', 'JUBILACION')
    )
);

CREATE INDEX IF NOT EXISTS idx_hist_mov_empleado_fecha   ON public.historial_movimientos_empleado (empleado_id, fecha_evento DESC);
CREATE INDEX IF NOT EXISTS idx_hist_mov_postulante_fecha ON public.historial_movimientos_empleado (ingreso_postulante_id, fecha_evento DESC);
CREATE INDEX IF NOT EXISTS idx_hist_mov_modulo_fecha     ON public.historial_movimientos_empleado (modulo, fecha_evento DESC);
CREATE INDEX IF NOT EXISTS idx_hist_mov_entidad          ON public.historial_movimientos_empleado (entidad_tabla, entidad_id);

-- ----------------------------------------------------------------------------
-- 7. FUNCIÓN AUXILIAR: resolver usuario autenticado desde sesión PostgreSQL
-- ----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION public.fn_resolver_usuario_sesion(p_fallback_usuario_id INTEGER DEFAULT NULL)
RETURNS INTEGER
LANGUAGE plpgsql
AS $function$
DECLARE
    v_txt TEXT := NULLIF(TRIM(current_setting('app.current_user_id', true)), '');
    v_uid INTEGER := NULL;
BEGIN
    IF v_txt ~ '^\d+$' THEN
        v_uid := v_txt::INTEGER;
    ELSE
        v_uid := p_fallback_usuario_id;
    END IF;

    IF v_uid IS NOT NULL AND EXISTS (SELECT 1 FROM public.usuarios WHERE usuario_id = v_uid) THEN
        RETURN v_uid;
    END IF;

    RETURN NULL;
END;
$function$;

-- ----------------------------------------------------------------------------
-- 8. TRIGGERS AUTOMÁTICOS DE HISTORIAL DE MOVIMIENTOS
-- ----------------------------------------------------------------------------

-- 8A. Trigger para INGRESOS (Postulantes -> Empleado)
CREATE OR REPLACE FUNCTION public.tg_hist_mov_ingresos_postulantes()
RETURNS trigger
LANGUAGE plpgsql
AS $function$
DECLARE
    v_uid INTEGER := public.fn_resolver_usuario_sesion(NEW.usuario_registro_id);
    v_accion VARCHAR(60);
    v_detalle TEXT;
BEGIN
    IF TG_OP = 'INSERT' THEN
        INSERT INTO public.historial_movimientos_empleado (
            modulo, entidad_tabla, entidad_id, empleado_id, ingreso_postulante_id,
            accion, estatus_anterior, estatus_nuevo, motivo_detalle, datos_extra, usuario_id
        ) VALUES (
            'INGRESO', 'ingresos_postulantes', NEW.ingreso_postulante_id, NEW.empleado_id, NEW.ingreso_postulante_id,
            'REGISTRO_POSTULANTE', NULL, NEW.estatus,
            COALESCE(NULLIF(TRIM(NEW.observaciones), ''), 'Registro inicial de posible ingreso.'),
            jsonb_build_object(
                'nombre', NEW.primer_nombre || ' ' || NEW.primer_apellido,
                'telefono', NEW.telefono,
                'nivel_academico_id', NEW.nivel_academico_id,
                'carrera_id', NEW.carrera_id
            ),
            v_uid
        );
        RETURN NEW;
    END IF;

    -- Backfill automático de empleado_id en el historial previo del postulante al formalizar
    IF OLD.empleado_id IS NULL AND NEW.empleado_id IS NOT NULL THEN
        UPDATE public.historial_movimientos_empleado
           SET empleado_id = NEW.empleado_id
         WHERE ingreso_postulante_id = NEW.ingreso_postulante_id
           AND empleado_id IS NULL;
    END IF;

    IF (OLD.estatus IS DISTINCT FROM NEW.estatus)
       OR (OLD.usuario_jefatura_id IS DISTINCT FROM NEW.usuario_jefatura_id)
       OR (OLD.empleado_id IS DISTINCT FROM NEW.empleado_id) THEN

        v_accion := CASE
            WHEN NEW.estatus = 'ASIGNADO_JEFATURA' THEN 'ASIGNACION_JEFATURA'
            WHEN NEW.estatus = 'ENTREVISTA'        THEN 'APROBACION_JEFATURA'
            WHEN NEW.estatus = 'RECHAZADO'         THEN 'RECHAZO_CANDIDATO'
            WHEN NEW.estatus = 'SELECCIONADO'      THEN 'SELECCION_ENTREVISTA'
            WHEN NEW.estatus = 'PENDIENTE'         THEN 'EXPEDIENTE_COMPLETADO'
            WHEN NEW.estatus = 'FORMALIZADO'       THEN 'FORMALIZACION_EMPLEADO'
            ELSE 'CAMBIO_ESTATUS'
        END;

        v_detalle := COALESCE(
            NULLIF(TRIM(NEW.observaciones), ''),
            'Transición de ingreso: ' || COALESCE(OLD.estatus, 'N/A') || ' → ' || NEW.estatus
        );

        INSERT INTO public.historial_movimientos_empleado (
            modulo, entidad_tabla, entidad_id, empleado_id, ingreso_postulante_id,
            accion, estatus_anterior, estatus_nuevo, motivo_detalle, datos_extra, usuario_id
        ) VALUES (
            'INGRESO', 'ingresos_postulantes', NEW.ingreso_postulante_id, NEW.empleado_id, NEW.ingreso_postulante_id,
            v_accion, OLD.estatus, NEW.estatus, v_detalle,
            jsonb_build_object(
                'usuario_jefatura_id', NEW.usuario_jefatura_id,
                'empleado_id', NEW.empleado_id
            ),
            v_uid
        );
    END IF;

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS tg_hist_mov_ingresos_postulantes ON public.ingresos_postulantes;
CREATE TRIGGER tg_hist_mov_ingresos_postulantes
AFTER INSERT OR UPDATE ON public.ingresos_postulantes
FOR EACH ROW EXECUTE FUNCTION public.tg_hist_mov_ingresos_postulantes();

-- 8B. Trigger para EGRESOS
CREATE OR REPLACE FUNCTION public.tg_hist_mov_detalle_egreso()
RETURNS trigger
LANGUAGE plpgsql
AS $function$
DECLARE
    v_uid         INTEGER := public.fn_resolver_usuario_sesion(NEW.usuario_registro_id);
    v_empleado_id INTEGER;
    v_tipo_nombre TEXT;
BEGIN
    SELECT dm.empleado_id INTO v_empleado_id
      FROM public.detalle_movimiento dm
     WHERE dm.dtmovimiento_id = NEW.dtmovimiento_id;

    SELECT te.tipo_egreso INTO v_tipo_nombre
      FROM public.tipo_egresos te
     WHERE te.tpegreso_id = NEW.tpegreso_id;

    IF TG_OP = 'INSERT' THEN
        INSERT INTO public.historial_movimientos_empleado (
            modulo, entidad_tabla, entidad_id, empleado_id,
            accion, estatus_anterior, estatus_nuevo, motivo_detalle, datos_extra, usuario_id
        ) VALUES (
            'EGRESO', 'detalle_egreso', NEW.dtegreso_id, v_empleado_id,
            'REGISTRO_EGRESO', NULL, NEW.estatus_flujo,
            COALESCE(NULLIF(TRIM(NEW.observacion_etapa), ''), NULLIF(TRIM(NEW.descripcion), ''), 'Solicitud de egreso registrada.'),
            jsonb_build_object(
                'categoria_egreso', NEW.categoria_egreso,
                'subtipo_egreso', NEW.subtipo_egreso,
                'tipo_egreso', v_tipo_nombre,
                'num_resolucion_egreso', NEW.num_resolucion_egreso,
                'fecha_notificacion', NEW.fecha_notificacion
            ),
            v_uid
        );
        RETURN NEW;
    END IF;

    IF OLD.estatus_flujo IS DISTINCT FROM NEW.estatus_flujo THEN
        INSERT INTO public.historial_movimientos_empleado (
            modulo, entidad_tabla, entidad_id, empleado_id,
            accion, estatus_anterior, estatus_nuevo, motivo_detalle, datos_extra, usuario_id
        ) VALUES (
            'EGRESO', 'detalle_egreso', NEW.dtegreso_id, v_empleado_id,
            'CAMBIO_ETAPA_EGRESO', OLD.estatus_flujo, NEW.estatus_flujo,
            COALESCE(NULLIF(TRIM(NEW.observacion_etapa), ''), 'Cambio de etapa en flujo de egreso.'),
            jsonb_build_object(
                'categoria_egreso', NEW.categoria_egreso,
                'subtipo_egreso', NEW.subtipo_egreso,
                'tipo_egreso', v_tipo_nombre,
                'num_resolucion_egreso', NEW.num_resolucion_egreso
            ),
            v_uid
        );
    END IF;

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS tg_hist_mov_detalle_egreso ON public.detalle_egreso;
CREATE TRIGGER tg_hist_mov_detalle_egreso
AFTER INSERT OR UPDATE ON public.detalle_egreso
FOR EACH ROW EXECUTE FUNCTION public.tg_hist_mov_detalle_egreso();

-- 8C. Trigger para TRASLADOS
CREATE OR REPLACE FUNCTION public.tg_hist_mov_detalle_traslado()
RETURNS trigger
LANGUAGE plpgsql
AS $function$
DECLARE
    v_uid         INTEGER := public.fn_resolver_usuario_sesion(NEW.usuario_registro_id);
    v_empleado_id INTEGER;
    v_dep_orig    TEXT;
    v_dep_dest    TEXT;
    v_sede_orig   TEXT;
    v_sede_dest   TEXT;
BEGIN
    SELECT dm.empleado_id INTO v_empleado_id
      FROM public.detalle_movimiento dm
     WHERE dm.dtmovimiento_id = NEW.dtmovimiento_id;

    SELECT departamento INTO v_dep_orig  FROM public.departamentos WHERE departamento_id = NEW.departamento_actual_id;
    SELECT departamento INTO v_dep_dest  FROM public.departamentos WHERE departamento_id = NEW.departamento_destino_id;
    SELECT dependencia  INTO v_sede_orig FROM public.dependencias  WHERE dependencia_id  = NEW.dependencia_actual_id;
    SELECT dependencia  INTO v_sede_dest FROM public.dependencias  WHERE dependencia_id  = NEW.dependencia_destino_id;

    IF TG_OP = 'INSERT' OR (OLD.estatus_traslado IS DISTINCT FROM NEW.estatus_traslado) THEN
        INSERT INTO public.historial_movimientos_empleado (
            modulo, entidad_tabla, entidad_id, empleado_id,
            accion, estatus_anterior, estatus_nuevo, motivo_detalle, datos_extra, usuario_id
        ) VALUES (
            'TRASLADO', 'detalle_traslado', NEW.dttraslado_id, v_empleado_id,
            CASE WHEN TG_OP = 'INSERT' THEN 'REGISTRO_TRASLADO' ELSE 'CAMBIO_ESTATUS_TRASLADO' END,
            CASE WHEN TG_OP = 'INSERT' THEN NULL ELSE OLD.estatus_traslado END,
            NEW.estatus_traslado,
            NEW.motivo_traslado,
            jsonb_build_object(
                'tipo_traslado', NEW.tipo_traslado,
                'numero_memorando', NEW.numero_memorando,
                'departamento_origen', v_dep_orig,
                'departamento_destino', v_dep_dest,
                'sede_origen', v_sede_orig,
                'sede_destino', v_sede_dest,
                'ente_externo', NEW.ente_externo,
                'fecha_efectiva', NEW.fecha_efectiva,
                'fecha_fin_comision', NEW.fecha_fin_comision
            ),
            v_uid
        );
    END IF;

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS tg_hist_mov_detalle_traslado ON public.detalle_traslado;
CREATE TRIGGER tg_hist_mov_detalle_traslado
AFTER INSERT OR UPDATE ON public.detalle_traslado
FOR EACH ROW EXECUTE FUNCTION public.tg_hist_mov_detalle_traslado();

-- 8D. Trigger para JUBILADOS
CREATE OR REPLACE FUNCTION public.tg_hist_mov_jubilados()
RETURNS trigger
LANGUAGE plpgsql
AS $function$
DECLARE
    v_uid INTEGER := public.fn_resolver_usuario_sesion(NEW.usuario_registro_id);
BEGIN
    IF TG_OP = 'INSERT'
       OR (OLD.estatus IS DISTINCT FROM NEW.estatus)
       OR (OLD.fe_vida_vigente IS DISTINCT FROM NEW.fe_vida_vigente) THEN
        INSERT INTO public.historial_movimientos_empleado (
            modulo, entidad_tabla, entidad_id, empleado_id,
            accion, estatus_anterior, estatus_nuevo, motivo_detalle, datos_extra, usuario_id
        ) VALUES (
            'JUBILACION', 'jubilados_registros', NEW.jubilado_id, NEW.empleado_id,
            CASE
                WHEN TG_OP = 'INSERT' THEN 'REGISTRO_JUBILACION'
                WHEN OLD.fe_vida_vigente IS DISTINCT FROM NEW.fe_vida_vigente THEN 'ACTUALIZACION_FE_VIDA'
                ELSE 'CAMBIO_ESTATUS_JUBILACION'
            END,
            CASE WHEN TG_OP = 'INSERT' THEN NULL ELSE OLD.estatus END,
            NEW.estatus,
            COALESCE(NULLIF(TRIM(NEW.observaciones), ''), 'Actualización de registro de jubilación (' || NEW.tipo_jubilacion || ').'),
            jsonb_build_object(
                'tipo_jubilacion', NEW.tipo_jubilacion,
                'subtipo_especial', NEW.subtipo_especial,
                'fe_vida_vigente', NEW.fe_vida_vigente,
                'reside_exterior', NEW.reside_exterior,
                'numero_resolucion', NEW.numero_resolucion
            ),
            v_uid
        );
    END IF;

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS tg_hist_mov_jubilados ON public.jubilados_registros;
CREATE TRIGGER tg_hist_mov_jubilados
AFTER INSERT OR UPDATE ON public.jubilados_registros
FOR EACH ROW EXECUTE FUNCTION public.tg_hist_mov_jubilados();

-- ----------------------------------------------------------------------------
-- 9. TRIGGERS GLOBALES DE AUDITORÍA EN TABLAS NUEVAS (Reutiliza tg_registrar_auditoria)
-- ----------------------------------------------------------------------------
DROP TRIGGER IF EXISTS tg_auditoria_ingresos_postulantes ON public.ingresos_postulantes;
CREATE TRIGGER tg_auditoria_ingresos_postulantes
AFTER INSERT OR DELETE OR UPDATE ON public.ingresos_postulantes
FOR EACH ROW EXECUTE FUNCTION public.tg_registrar_auditoria();

DROP TRIGGER IF EXISTS tg_auditoria_ingresos_postulantes_documentos ON public.ingresos_postulantes_documentos;
CREATE TRIGGER tg_auditoria_ingresos_postulantes_documentos
AFTER INSERT OR DELETE OR UPDATE ON public.ingresos_postulantes_documentos
FOR EACH ROW EXECUTE FUNCTION public.tg_registrar_auditoria();

DROP TRIGGER IF EXISTS tg_auditoria_jubilados_registros ON public.jubilados_registros;
CREATE TRIGGER tg_auditoria_jubilados_registros
AFTER INSERT OR DELETE OR UPDATE ON public.jubilados_registros
FOR EACH ROW EXECUTE FUNCTION public.tg_registrar_auditoria();

-- ----------------------------------------------------------------------------
-- 10. CATÁLOGO DE TIPOS DE DOCUMENTOS FALTANTES (Idempotente)
-- ----------------------------------------------------------------------------
INSERT INTO public.tipo_documentos (tipo_documentos)
SELECT nombre
FROM (VALUES
    ('Registro de Información Fiscal (RIF)'),
    ('Referencia Bancaria'),
    ('Constancia de Trabajos Anteriores'),
    ('Título de Bachiller'),
    ('Certificado de Curso / Formación'),
    ('Notificación de Ingreso / Contrato'),
    ('Contrato Laboral Firmado'),
    ('Carta de Solicitud de Jubilación'),
    ('Planilla de Fe de Vida'),
    ('Exposición de Motivos (Residencia en el Exterior)'),
    ('Cómputo de Años de Servicio'),
    ('Informe de Perfil Técnico / Evaluación de Desempeño'),
    ('Acta de Aceptación de Reconvención Laboral'),
    ('Carta de Renuncia u Oficio de No Renovación'),
    ('Formato de Entrega de Puesto e Inventario'),
    ('Constancia de No Adeudo Institucional'),
    ('Certificación Médica IVSS / Ente Oficial (Pensión)'),
    ('Historial de Cargos'),
    ('Acta de Defunción'),
    ('Memorando de Traslado / Comisión de Servicio')
) AS nuevos(nombre)
WHERE NOT EXISTS (
    SELECT 1 FROM public.tipo_documentos td WHERE LOWER(td.tipo_documentos) = LOWER(nuevos.nombre)
);

-- ----------------------------------------------------------------------------
-- 11. PERMISOS GRANULARES Y ASIGNACIÓN POR ROL (Idempotente)
--     Roles reales: 1=Administrador, 2=Jefatura, 3=Analista, 4=Especialista, 5=Empleado
-- ----------------------------------------------------------------------------
INSERT INTO public.permisos (permiso, descripcion)
SELECT p.permiso, p.descripcion
FROM (VALUES
    -- Portal de Autogestión (Rol Empleado)
    ('portalEmpleado.ver',        'Acceder al Portal de Autogestión del Empleado'),
    ('portalEmpleado.vacaciones', 'Consultar saldo, historial y solicitar vacaciones propias'),
    ('portalEmpleado.ausencias',  'Consultar historial propio de permisos y reposos'),
    ('portalEmpleado.perfil',     'Visualizar y editar datos personales permitidos'),
    ('portalEmpleado.familiares', 'Visualizar y gestionar la carga familiar propia'),
    -- Jubilados
    ('jubilados.ver',             'Consultar registro y listado de jubilados INCES'),
    ('jubilados.crear',           'Registrar expedientes de jubilados y Fe de Vida'),
    ('jubilados.editar',          'Actualizar datos y Fe de Vida de jubilados'),
    -- Ingresos (complementa ingresos.ver/crear/editar ya existentes IDs 46-48)
    ('ingresos.jefatura',         'Revisar, aprobar o rechazar postulantes asignados a Jefatura'),
    ('ingresos.formalizar',       'Cargar notificación/contrato y promover postulante a empleado'),
    -- Egresos (complementa egresos.ver/crear/editar ya existentes IDs 43-45)
    ('egresos.aprobar',           'Avanzar etapas de aprobación y cierre de egresos'),
    -- Traslados (se reutilizan movilizacion.ver/crear/editar IDs 49-51 + alias opcional)
    -- Historial de Movimientos
    ('movimientosHistorial.ver',  'Consultar línea de tiempo e historial unificado de movimientos')
) AS p(permiso, descripcion)
WHERE NOT EXISTS (
    SELECT 1 FROM public.permisos ex WHERE ex.permiso = p.permiso
);

-- Asignar permisos de Portal Empleado al rol 5 (Empleado)
INSERT INTO public.rol_permiso (rol_id, permiso_id)
SELECT 5, p.permisos_id
FROM public.permisos p
WHERE p.permiso IN (
    'portalEmpleado.ver', 'portalEmpleado.vacaciones', 'portalEmpleado.ausencias',
    'portalEmpleado.perfil', 'portalEmpleado.familiares',
    'asistenciaEmpleado.ver', 'asistenciaEmpleado.crear'
)
AND NOT EXISTS (
    SELECT 1 FROM public.rol_permiso rp WHERE rp.rol_id = 5 AND rp.permiso_id = p.permisos_id
);

-- Asignar permisos de Jefatura (rol 2)
INSERT INTO public.rol_permiso (rol_id, permiso_id)
SELECT 2, p.permisos_id
FROM public.permisos p
WHERE p.permiso IN (
    'ingresos.jefatura', 'movimientosHistorial.ver', 'egresos.ver', 'egresos.aprobar',
    'movilizacion.ver', 'jubilados.ver'
)
AND NOT EXISTS (
    SELECT 1 FROM public.rol_permiso rp WHERE rp.rol_id = 2 AND rp.permiso_id = p.permisos_id
);

-- Asignar permisos administrativos a rol 1 (Administrador) y rol 3 (Analista RRHH)
INSERT INTO public.rol_permiso (rol_id, permiso_id)
SELECT r.rol_id, p.permisos_id
FROM public.rol r
JOIN public.permisos p ON p.permiso IN (
    'jubilados.ver', 'jubilados.crear', 'jubilados.editar',
    'ingresos.ver', 'ingresos.crear', 'ingresos.editar', 'ingresos.jefatura', 'ingresos.formalizar',
    'egresos.ver', 'egresos.crear', 'egresos.editar', 'egresos.aprobar',
    'movilizacion.ver', 'movilizacion.crear', 'movilizacion.editar',
    'movimientosHistorial.ver',
    'portalEmpleado.ver', 'portalEmpleado.vacaciones', 'portalEmpleado.ausencias',
    'portalEmpleado.perfil', 'portalEmpleado.familiares'
)
WHERE r.rol_id IN (1, 3)
AND NOT EXISTS (
    SELECT 1 FROM public.rol_permiso rp WHERE rp.rol_id = r.rol_id AND rp.permiso_id = p.permisos_id
);

-- Sincronizar nuevos permisos a usuarios existentes según su rol_id
INSERT INTO public.usuario_permisos (usuario_id, permiso_id)
SELECT u.usuario_id, rp.permiso_id
FROM public.usuarios u
JOIN public.rol_permiso rp ON rp.rol_id = u.rol_id
WHERE NOT EXISTS (
    SELECT 1 FROM public.usuario_permisos up
    WHERE up.usuario_id = u.usuario_id AND up.permiso_id = rp.permiso_id
);

-- +migrate Down
DROP TRIGGER IF EXISTS tg_auditoria_jubilados_registros ON public.jubilados_registros;
DROP TRIGGER IF EXISTS tg_auditoria_ingresos_postulantes_documentos ON public.ingresos_postulantes_documentos;
DROP TRIGGER IF EXISTS tg_auditoria_ingresos_postulantes ON public.ingresos_postulantes;
DROP TRIGGER IF EXISTS tg_hist_mov_jubilados ON public.jubilados_registros;
DROP TRIGGER IF EXISTS tg_hist_mov_detalle_traslado ON public.detalle_traslado;
DROP TRIGGER IF EXISTS tg_hist_mov_detalle_egreso ON public.detalle_egreso;
DROP TRIGGER IF EXISTS tg_hist_mov_ingresos_postulantes ON public.ingresos_postulantes;
DROP FUNCTION IF EXISTS public.tg_hist_mov_jubilados();
DROP FUNCTION IF EXISTS public.tg_hist_mov_detalle_traslado();
DROP FUNCTION IF EXISTS public.tg_hist_mov_detalle_egreso();
DROP FUNCTION IF EXISTS public.tg_hist_mov_ingresos_postulantes();
DROP FUNCTION IF EXISTS public.fn_resolver_usuario_sesion(INTEGER);
DROP TABLE IF EXISTS public.historial_movimientos_empleado;
DROP TABLE IF EXISTS public.jubilados_registros;
DROP TABLE IF EXISTS public.ingresos_postulantes_documentos;
DROP TABLE IF EXISTS public.ingresos_postulantes;
```

### Paso 1.2 — Aplicar y Verificar Migración
1. Ejecutar: `php runway migrate`
2. Verificar en PostgreSQL que existen las 4 tablas nuevas, las columnas agregadas en `detalle_egreso` y `detalle_traslado`, y los 4 triggers `tg_hist_mov_*`.

---

## 3. Fase 2: Modelos Eloquent y Servicios Backend (SOLID / DRY)

> **Reglas estrictas para todos los archivos PHP de esta fase:**
> - `declare(strict_types=1);` al inicio.
> - Tipado estricto y PHPDoc completo compatible con **PHPStan nivel 8**.
> - Prohibido usar fachada `Flight::` o superglobales `$_ENV` / `$_FILES` / `$_POST`.
> - Toda operación multi-tabla envuelta en transacción Eloquent (`DB::connection()->transaction(...)`).

### Paso 2.1 — Nuevos Modelos Eloquent y Actualización de Existentes
1. **Crear `app/Model/Movimientos/IngresoPostulanteModel.php`**
   - `$table = 'ingresos_postulantes'`, `$primaryKey = 'ingreso_postulante_id'`, `$timestamps = false`.
   - Constantes de estatus: `ESTATUS_EN_ESPERA = 'EN_ESPERA'`, `ESTATUS_ASIGNADO_JEFATURA = 'ASIGNADO_JEFATURA'`, `ESTATUS_ENTREVISTA = 'ENTREVISTA'`, `ESTATUS_RECHAZADO = 'RECHAZADO'`, `ESTATUS_SELECCIONADO = 'SELECCIONADO'`, `ESTATUS_PENDIENTE = 'PENDIENTE'`, `ESTATUS_FORMALIZADO = 'FORMALIZADO'`, y `ESTATUS_VALIDOS`.
   - Relaciones: `nivelAcademico()`, `carrera()`, `usuarioJefatura()`, `usuarioRegistro()`, `empleado()`, `persona()`, `documentos()` (`HasMany` a `IngresoPostulanteDocumentoModel`).
2. **Crear `app/Model/Movimientos/IngresoPostulanteDocumentoModel.php`**
   - `$table = 'ingresos_postulantes_documentos'`, `$primaryKey = 'ingreso_doc_id'`, `$timestamps = false`.
   - Constantes de categoría: `CAT_TITULO`, `CAT_CURSO`, `CAT_RECAUDO_BASE`, `CAT_NOTIFICACION`, `CAT_CONTRATO`.
   - Relaciones: `postulante()`, `tipoDocumento()`, `documentoExpediente()`.
3. **Crear `app/Model/Movimientos/JubiladoRegistroModel.php`**
   - `$table = 'jubilados_registros'`, `$primaryKey = 'jubilado_id'`, `$timestamps = false`.
   - Constantes: `TIPO_REGLAMENTARIA`, `TIPO_ESPECIAL`, `TIPO_RECONVENCION`, `ESTATUS_VALIDOS`.
   - Relación `empleado()`.
4. **Crear `app/Model/Movimientos/HistorialMovimientoEmpleadoModel.php`**
   - `$table = 'historial_movimientos_empleado'`, `$primaryKey = 'historial_movimiento_id'`, `$timestamps = false`.
   - Casts: `'datos_extra' => 'array'`, `'fecha_evento' => 'immutable_datetime'`.
   - Relaciones: `empleado()`, `postulante()`, `usuario()`.
5. **Actualizar `app/Model/Movimientos/DetalleEgresoModel.php`**
   - Agregar a `$fillable` y `$casts`: `categoria_egreso`, `subtipo_egreso`, `estatus_flujo`, `documento_principal_id`, `observacion_etapa`, `usuario_registro_id`, `actualizado_en`.
   - Agregar constantes: `ESTATUS_SOLICITUD`, `ESTATUS_REVISION_JEFA_RRHH`, `ESTATUS_APROBACION_REGIONAL`, `ESTATUS_CERRADO_ENVIADO_CARACAS`, `ESTATUS_RECHAZADO`, y categorías `CAT_JUBILACION`, `CAT_PRESTACION_SERVICIOS`, `CAT_PENSION`, `CAT_FALLECIMIENTO`.
   - Agregar relación `documentoPrincipal()`.
6. **Actualizar `app/Model/Movimientos/DetalleTrasladoModel.php`**
   - Agregar a `$fillable` y `$casts`: `tipo_traslado`, `ente_externo`, `fecha_fin_comision`, `numero_memorando`, `documento_id`, `estatus_traslado`, `usuario_registro_id`, `creado_en`.
   - Agregar constantes: `TIPO_INTERNO_DEPARTAMENTO`, `TIPO_OTRO_CENTRO_SEDE`, `TIPO_COMISION_SERVICIO`, y `ESTATUS_VALIDOS`.
   - Agregar relación `documento()`.

### Paso 2.2 — Extensiones Pequeñas en Servicios Existentes (DRY)
1. **Actualizar `app/Services/CatalogosService.php`:**
   - Agregar `tiposEgreso(): array` (retorna `TipoEgresosModel::query()->orderBy('tpegreso_id')->pluck('tipo_egreso', 'tpegreso_id')->all()`).
   - Agregar `usuariosConRolJefatura(string $busqueda = ''): array` (consulta `usuarios` + `rol` donde `LOWER(rol.rol) = 'jefatura'` y `usuarios.estatus = 1`, haciendo join con `empleados`/`personas` para devolver `[{value, label, sublabel}]` compatible con `components.select` remoto).
2. **Actualizar `app/Services/GestorDocumentos.php`:**
   - Agregar `subirParaPostulante(array $archivo, int $ingresoPostulanteId, string $categoria, bool $esSubidaHttp = true): array`: valida el archivo reutilizando el método privado `validarArchivo()`, lo guarda en `app/storage/DocumentosInces/postulantes/P{ingresoPostulanteId}/` y retorna `['ruta', 'nombre_original', 'tamano', 'formato']`.
   - Agregar `transferirPostulanteAExpediente(string $rutaRelativaPostulante, string $nombreOriginal, int $tipoDocumentoId, int $empleadoId): DocumentosModel`: copia el archivo físico ya validado hacia la carpeta oficial del empleado `{V|E}{cedula}-E{empleado_id}/` y registra la fila `'Vigente'` en `public.documentos`. (Si la categoría es `'CURSO'`, permitir múltiples cursos vigentes sin desactivar otros cursos del mismo `tipo_documento_id`, o usar bandera `bool $permitirMultiplesVigentes = false`).

### Paso 2.3 — Creación de los 6 Servicios Nuevos
1. **Crear `app/Services/PortalEmpleadoService.php`**
   - **Seguridad IDOR:** Todos sus métodos reciben explícitamente `int $empleadoId` (resuelto exclusivamente desde `ContextoSesion::empleadoId()` en el controlador).
   - Métodos:
     - `obtenerResumenVacacionesYHistorial(int $empleadoId, array $filtros = []): array` → reutiliza `VacacionesService::historialIndividualEmpleado($empleadoId)` y filtra solicitudes por `estatus`, `fecha_inicio` y `fecha_fin` (soportando solo inicio, solo fin o ambos).
     - `solicitarVacacionesPropias(int $empleadoId, string $fechaInicio, int $diasSolicitados): array` → delega validaciones y creación a `VacacionesService::registrarSolicitudVacaciones(...)` (excluye fines de semana, feriados INCES y bloqueos por reposo/vacación vigente).
     - `listarAusenciasPropias(int $empleadoId, array $filtros = []): array` → consulta `ausencia_justificada` + `detalle_permiso` + `detalle_reposo` del `$empleadoId`, con filtros `tipo_ausencia` (1=Permiso, 2=Reposo), `remunerable` (`1`/`0`), `fecha_inicio`, `fecha_fin`, más KPIs (`total`, `permisos_remunerados`, `permisos_no_remunerados`, `reposos`, `estado_limite_mensual`) y el historial de cada ausencia (`AusenciasRepososService::mapaHistorialPorAusencias`).
     - `obtenerPerfilPropio(int $empleadoId): array` → retorna ficha personal, datos laborales (solo lectura), teléfonos, dirección, tallas (`talla_personas`) y recaudos vigentes (`CatalogosService::recaudosParaEmpleado`).
     - `actualizarPerfilPropio(int $empleadoId, LimpiarInputs $input): array` → **whitelist estricta**: solo permite editar `correo`, `estado_civil_id`, `telefonos` (principal y emergencia), `direccion` (`parroquia_id`, `vivienda`, `calle`, `nombre_urb`, `piso_edificio`, `numero_vivienda`, `descripcion`) y `tallas` (`talla_camisa`, `talla_pantalon`, `talla_calzado`, `talla_franela`). **Prohíbe** modificar `cedula`, `cargo_id`, `departamento_id`, `dependencia_id`, `estatus_id`, `estatus_actual`.
     - `listarFamiliaresPropios(int $empleadoId, array $filtros = []): array` → consulta familiares del `$empleadoId` con filtros `parentesco_id`, `genero`, `fecha_inicio`, `fecha_fin` (sobre `fecha_nacimiento`) y métricas reactivas.
     - `guardarFamiliarPropio(int $empleadoId, ?int $familiaId, LimpiarInputs $input, array $archivos): array` → si `$familiaId !== null`, valida primero que `FamiliaresModel` pertenezca exactamente a `$empleadoId` (si no, lanza `InvalidArgumentException(..., 403)`), luego inyecta `empleado_id = $empleadoId` y delega en `FamiliaresService::registrar()` o `FamiliaresService::actualizar()`.

2. **Crear `app/Services/JubiladosService.php`** (Estructura base + reglas INCES)
   - Constantes de reglas INCES:
     - `REGLAMENTARIA`: Mujer (`edad >= 55 && anos_servicio >= 15`), Hombre (`edad >= 60 && anos_servicio >= 25`), o cualquier género con `anos_servicio >= 35`. Recaudos: Cédula (`1`), Partida de nacimiento (`2`), Carta de solicitud de jubilación, Última constancia de trabajo INCES (`15`).
     - `ESPECIAL`: subtipos `COMPENSACION_EDAD`, `SALUD_INCAPACIDAD`, `MERITO` (requiere flag `aprobacion_gerencia_general = true`). Recaudos: Partida de nacimiento (`2`), Carta de solicitud, Última constancia de trabajo (`15`), y si `SALUD_INCAPACIDAD`: Informe médico IVSS (`11`) + Constancia/Historial médico (`12`).
     - `RECONVENCION_LABORAL`: Recaudos: Cédula (`1`), Cómputo de años de servicio, Informe de perfil técnico/evaluación de desempeño, Acta de aceptación del trabajador.
     - `FE_DE_VIDA`: Planilla de Fe de Vida, Cédula (`1`), RIF, y si `reside_exterior = true`: Exposición de motivos (residencia en el exterior).
   - Métodos:
     - `listar(array $filtros = []): array` → consulta `jubilados_registros` + `empleados` + `personas` + `departamentos` + `dependencias` con filtros `tipo_jubilacion`, `estatus`, `fe_vida_vigente`, `fecha_inicio`, `fecha_fin` (sobre `fecha_jubilacion`), retornando `['data' => ..., 'resumen' => ['total', 'reglamentaria', 'especial', 'reconvencion', 'fe_vida_pendiente']]`.
     - `evaluarRequisitosEmpleado(int $empleadoId): array` → calcula edad exacta desde `personas.fecha_nacimiento`, antigüedad desde `detalle_ingreso.fecha_ingreso`, sugiere tipo de jubilación elegible y verifica qué recaudos ya existen vigentes en `documentos`.
     - `registrarBase(array $datos, array $archivos, ?int $usuarioId, ?GestorDocumentos $gestor): array` → guarda registro base en `jubilados_registros` + sube recaudos adjuntos al expediente del empleado (si aplica).

3. **Crear `app/Services/IngresosService.php`**
   - Métodos del flujo de 5 etapas:
     1. `listar(array $filtros = [], ?int $soloJefaturaUsuarioId = null): array` → filtra por `nivel_academico_id`, `carrera_id`, `estatus`, `usuario_jefatura_id`, `fecha_inicio`, `fecha_fin` (sobre `creado_en::date`). Si `$soloJefaturaUsuarioId !== null`, agrega `WHERE usuario_jefatura_id = $soloJefaturaUsuarioId` (aislamiento estricto por jefe). Retorna `['data' => ..., 'resumen' => ['total', 'en_espera', 'asignados', 'entrevista', 'pendientes', 'formalizados', 'rechazados']]`.
     2. `registrarPosibleIngreso(array $datos, ?int $usuarioId): IngresoPostulanteModel` → valida `primer_nombre`, `primer_apellido`, `telefono`, `nivel_academico_id`, `carrera_id` (opcional si nivel <= 3). Inserta con `estatus = 'EN_ESPERA'`.
     3. `asignarAJefatura(array $ids, int $usuarioJefaturaId, ?string $observaciones = null): array` → valida que `$usuarioJefaturaId` exista, esté activo (`estatus = 1`) y tenga rol `Jefatura` (`rol_id = 2`); actualiza los postulantes en `EN_ESPERA` a `ASIGNADO_JEFATURA`, asigna `usuario_jefatura_id` y `fecha_asignacion_jefe = now()`.
     4. `decisionJefaturaLote(array $ids, string $decision, int $usuarioJefaturaId, bool $esAdmin, ?string $observaciones = null): array` → `$decision` en `['APROBAR', 'RECHAZAR']`. Si `!$esAdmin`, exige `usuario_jefatura_id === $usuarioJefaturaId` en todos los IDs (bloquea acceso cruzado entre jefes). Si `APROBAR` → pasa a `ENTREVISTA`; si `RECHAZAR` → pasa a `RECHAZADO`.
     5. `aprobarEntrevistaLote(array $ids, string $decision, ?string $observaciones = null): array` → mueve postulantes en `ENTREVISTA` a `SELECCIONADO` (o `RECHAZADO`).
     6. `recaudosRequeridosPostulante(int $ingresoPostulanteId): array` → determina dinámicamente según `nivel_academicos.jerarquia`:
        - `jerarquia 2..3`: Título de Bachiller obligatorio.
        - `jerarquia 4`: Título de Bachiller + Título TSU obligatorios.
        - `jerarquia 5..6`: Título de Bachiller + Título Universitario obligatorios.
        - `jerarquia >= 7`: Título Universitario + Título de Postgrado (Especialización/Maestría/Doctorado) obligatorios.
        - Recaudos base obligatorios: Cédula de Identidad, RIF, Referencia Bancaria, Constancias de Trabajos Anteriores (opcional/condicional).
        - Cursos realizados: carga múltiple dinámica (`0..N` archivos con `etiqueta_detalle` nombre del curso).
     7. `cargarExpedientePostulante(int $ingresoPostulanteId, array $datos, array $archivos, ?int $usuarioId, GestorDocumentos $gestor): array` → guarda cada título, recaudo base y arreglo dinámico `cursos[]` (`cursos_archivos[]` + `cursos_titulos[]`) en `ingresos_postulantes_documentos`. Al validar que los títulos requeridos y recaudos base obligatorios están cargados, actualiza `estatus = 'PENDIENTE'` (esperando notificación y contrato).
     8. `formalizarAEmpleado(int $ingresoPostulanteId, array $datos, array $archivos, ?int $usuarioId, GestorDocumentos $gestor): array` → **exige obligatoriamente** archivo `notificacion` y archivo `contrato` + datos mínimos obligatorios para `personas`/`empleados` (`nacionalidad`, `cedula`, `fecha_nacimiento`, `genero`, `dependencia_id`, `departamento_id`, `cargo_id`, `estatus_id`, `numero_contrato`, `tiempo_contrato`, `fecha_ingreso`). En transacción:
        - Crea `PersonasModel`, `TelefonoPersonasModel`, `EmpleadosModel` con **`estatus_actual = 2`** (`En espera` — falta completar ficha definitiva).
        - Crea `DetalleMovimientoModel` (`tpmovimiento_id = 1` "Ingreso de Personal") + `DetalleIngresoModel`.
        - Transfiere todos los archivos de `ingresos_postulantes_documentos` + la notificación + el contrato a `public.documentos` vía `GestorDocumentos::transferirPostulanteAExpediente(...)`.
        - Actualiza `ingresos_postulantes` con `estatus = 'FORMALIZADO'`, `persona_id`, `empleado_id`, `fecha_formalizacion = now()`. (El trigger PostgreSQL automáticamente registra el evento y enlaza el historial previo con `empleado_id`).

4. **Crear `app/Services/EgresosService.php`**
   - Mapa de recaudos obligatorios por `categoria_egreso`:
     - `JUBILACION`: Cédula (`1`), Partida de nacimiento (`2`), Carta de solicitud de jubilación, Última constancia de trabajo INCES (`15`).
     - `PRESTACION_SERVICIOS` (subtipos `RENUNCIA_VOLUNTARIA`, `NO_RENOVACION_CONTRATO`, `DESPIDO_DESTITUCION`): Carta de renuncia / oficio de no renovación, Formato de entrega de puesto/inventario, Constancia de no adeudo.
     - `PENSION` (subtipos `VEJEZ`, `INVALIDEZ`, `INCAPACIDAD`): Certificación médica IVSS/ente oficial, Cédula (`1`), Historial de cargos.
     - `FALLECIMIENTO`: Acta de defunción, Cédula del fallecido (`1`), Acta de matrimonio/unión estable (`4` o `5`, condicional si aplica), Partida de nacimiento de hijos beneficiarios (`3`, condicional si tiene hijos).
   - Métodos:
     - `listar(array $filtros = []): array` → consulta `detalle_egreso` + `detalle_movimiento` + `empleados` + `personas` + `tipo_egresos` + `departamentos` con filtros `categoria_egreso`, `tpegreso_id`, `estatus_flujo`, `departamento_id`, `fecha_inicio`, `fecha_fin` (sobre `detalle_egreso.fecha`), retornando `data` + `resumen` (`total`, `en_solicitud`, `en_revision`, `aprobacion_regional`, `cerrados`).
     - `registrarSolicitudEgreso(array $datos, array $archivos, ?int $usuarioId, GestorDocumentos $gestor): array` → valida empleado activo (`estatus_actual != 0`), valida recaudos obligatorios (verifica si ya existen vigentes en `documentos` o exige subirlos en el formulario), crea `detalle_movimiento` (`tpmovimiento_id = 15`, o `9` si jubilación, `10` si pensión) + `detalle_egreso` con `estatus_flujo = 'SOLICITUD'`, y sube los recaudos al Expediente del empleado.
     - `avanzarEtapaFlujo(int $dtegresoId, string $nuevoEstatus, ?string $observacion, ?int $usuarioId): array` → valida transición estricta (`SOLICITUD` → `REVISION_JEFA_RRHH` → `APROBACION_REGIONAL` → `CERRADO_ENVIADO_CARACAS`, o `RECHAZADO`). Al llegar a **`CERRADO_ENVIADO_CARACAS`**:
       - **Desactivación lógica obligatoria (NUNCA DELETE):** actualiza `empleados.estatus_actual = 0` (si `JUBILACION`, actualiza también `empleados.estatus_id = 6`). Si es `PRESTACION_SERVICIOS` o `FALLECIMIENTO`, desactiva usuario asociado (`usuarios.estatus = 0`).

5. **Crear `app/Services/TrasladosService.php`**
   - Métodos:
     - `listar(array $filtros = []): array` → consulta `detalle_traslado` + `detalle_movimiento` + `empleados` + `personas` + departamentos/dependencias origen y destino, con filtros `tipo_traslado`, `departamento_id`, `dependencia_id`, `estatus_traslado`, `fecha_inicio`, `fecha_fin` (sobre `fecha_notificacion`), retornando `data` + `resumen` (`total`, `internos`, `otras_sedes`, `comision_servicio`).
     - `registrarTraslado(array $datos, array $archivos, ?int $usuarioId, GestorDocumentos $gestor): array` → exige archivo `documento_memorando` obligatorio + `numero_memorando` + `motivo_traslado` + `fecha_notificacion`.
       - Si `INTERNO_DEPARTAMENTO`: valida `departamento_destino_id != empleado.departamento_id`, mantiene `dependencia_destino_id = empleado.dependencia_id`, usa `tpmovimiento_id = 2`, y actualiza `empleados.departamento_id = departamento_destino_id`.
       - Si `OTRO_CENTRO_SEDE`: valida `dependencia_destino_id != empleado.dependencia_id`, usa `tpmovimiento_id = 3`, y actualiza `empleados.dependencia_id` y `empleados.departamento_id`.
       - Si `COMISION_SERVICIO`: exige `ente_externo` y `fecha_efectiva` (opcional `fecha_fin_comision`), usa `tpmovimiento_id = 7`, mantiene intacta la adscripción interna del empleado y registra la comisión temporal.
       - Sube el memorando a `public.documentos` (`Memorando de Traslado / Comisión de Servicio`) y vincula `documento_id`.

6. **Crear `app/Services/HistorialMovimientosService.php`**
   - Métodos:
     - `listarPorEmpleado(int $empleadoId, array $filtros = []): array` → consulta `historial_movimientos_empleado` + `usuarios` (+ empleado/persona del usuario ejecutor), ordenado por `fecha_evento DESC`, filtrable por `modulo`, `fecha_inicio`, `fecha_fin`.
     - `listarGeneral(array $filtros = []): array` → consulta general de movimientos (todos los empleados/postulantes) con filtros `modulo`, `empleado_id`, `usuario_id`, `fecha_inicio`, `fecha_fin` y métricas reactivas (`total`, `ingresos`, `egresos`, `traslados`, `jubilaciones`).

---

## 4. Fase 3: Controladores, Rutas y Permisos

### Paso 3.1 — Crear los 6 Controladores (todos extienden `BaseController`)
1. **`app/Controller/PortalEmpleadoController.php`**
   - Vistas: `renderVacaciones()`, `renderAusencias()`, `renderPerfil()`, `renderFamiliares()`.
   - API: `datosVacaciones()`, `solicitarVacaciones()`, `datosAusencias()`, `datosPerfil()`, `actualizarPerfil()`, `datosFamiliares()`, `guardarFamiliar()`.
   - **Helper privado obligatorio:** `resolverEmpleadoPropio(): ?int` → lee `ContextoSesion::empleadoId()`. Si es `<= 0`, responde `403` JSON o renderiza aviso en vista. **Nunca** lee `empleado_id` de `$request`.
2. **`app/Controller/JubiladosController.php`**
   - Vista: `render()` → `jubilados.blade.php` (pasa `resumen_jubilados`, `departamentos`, `dependencias`).
   - API: `listar()`, `evaluarEmpleado(string $id)`, `store()`.
3. **`app/Controller/IngresosController.php`**
   - Vistas: `render()` → `ingresos.blade.php` (RRHH/Admin), `renderJefatura()` → `ingresos_jefatura.blade.php` (Jefatura).
   - API: `listar()`, `listarJefatura()`, `store()`, `asignarJefatura()`, `decisionJefatura()`, `decisionEntrevista()`, `recaudos(string $id)`, `cargarExpediente(string $id)`, `formalizar(string $id)`, `usuariosJefaturaSelect()`.
4. **`app/Controller/EgresosController.php`**
   - Vista: `render()` → `egresos.blade.php`.
   - API: `listar()`, `recaudosEmpleado(string $id)`, `store()`, `avanzarEtapa(string $id)`.
5. **`app/Controller/TrasladosController.php`**
   - Vista: `render()` → `traslados.blade.php`.
   - API: `listar()`, `store()`, `finalizarComision(string $id)`.
6. **`app/Controller/HistorialMovimientosController.php`**
   - Vista: `render()` → `historial_movimientos.blade.php`.
   - API: `listar()`, `porEmpleado(string $id)`, `porPostulante(string $id)`.

### Paso 3.2 — Registrar Rutas Web en `app/router/web.php`
Agregar con `SesionMiddleware::class` + `PermisosMidleware`:
| Método y Ruta | Controlador y Método | Permiso Requerido |
|---|---|---|
| `GET /mi-portal/vacaciones` | `[PortalEmpleadoController::class, 'renderVacaciones']` | `portalEmpleado.vacaciones` |
| `GET /mi-portal/ausencias` | `[PortalEmpleadoController::class, 'renderAusencias']` | `portalEmpleado.ausencias` |
| `GET /mi-portal/perfil` | `[PortalEmpleadoController::class, 'renderPerfil']` | `portalEmpleado.perfil` |
| `GET /mi-portal/familiares` | `[PortalEmpleadoController::class, 'renderFamiliares']` | `portalEmpleado.familiares` |
| `GET /jubilados` | `[JubiladosController::class, 'render']` | `jubilados.ver` |
| `GET /ingresos` | `[IngresosController::class, 'render']` | `ingresos.ver` |
| `GET /ingresos/jefatura` | `[IngresosController::class, 'renderJefatura']` | `ingresos.jefatura` |
| `GET /egresos` | `[EgresosController::class, 'render']` | `egresos.ver` |
| `GET /traslados` | `[TrasladosController::class, 'render']` | `movilizacion.ver` |
| `GET /movimientos/historial` | `[HistorialMovimientosController::class, 'render']` | `movimientosHistorial.ver` |

### Paso 3.3 — Registrar Rutas API en `app/router/api.php` (dentro del grupo `/api`)
| Método y Ruta | Controlador y Método | Permiso Requerido |
|---|---|---|
| `GET /api/portal-empleado/vacaciones` | `[PortalEmpleadoController::class, 'datosVacaciones']` | `portalEmpleado.vacaciones` |
| `POST /api/portal-empleado/vacaciones` | `[PortalEmpleadoController::class, 'solicitarVacaciones']` | `portalEmpleado.vacaciones` |
| `GET /api/portal-empleado/ausencias` | `[PortalEmpleadoController::class, 'datosAusencias']` | `portalEmpleado.ausencias` |
| `GET /api/portal-empleado/perfil` | `[PortalEmpleadoController::class, 'datosPerfil']` | `portalEmpleado.perfil` |
| `POST /api/portal-empleado/perfil` | `[PortalEmpleadoController::class, 'actualizarPerfil']` | `portalEmpleado.perfil` |
| `GET /api/portal-empleado/familiares` | `[PortalEmpleadoController::class, 'datosFamiliares']` | `portalEmpleado.familiares` |
| `POST /api/portal-empleado/familiares` | `[PortalEmpleadoController::class, 'guardarFamiliar']` | `portalEmpleado.familiares` |
| `POST /api/portal-empleado/familiares/@id:[0-9]+` | `[PortalEmpleadoController::class, 'guardarFamiliar']` | `portalEmpleado.familiares` |
| `GET /api/jubilados` | `[JubiladosController::class, 'listar']` | `jubilados.ver` |
| `GET /api/jubilados/evaluar/@id:[0-9]+` | `[JubiladosController::class, 'evaluarEmpleado']` | `jubilados.ver` |
| `POST /api/jubilados` | `[JubiladosController::class, 'store']` | `jubilados.crear` |
| `GET /api/select/usuarios-jefatura` | `[IngresosController::class, 'usuariosJefaturaSelect']` | `ingresos.ver` |
| `GET /api/ingresos` | `[IngresosController::class, 'listar']` | `ingresos.ver` |
| `POST /api/ingresos` | `[IngresosController::class, 'store']` | `ingresos.crear` |
| `POST /api/ingresos/asignar-jefatura` | `[IngresosController::class, 'asignarJefatura']` | `ingresos.editar` |
| `GET /api/ingresos/jefatura` | `[IngresosController::class, 'listarJefatura']` | `ingresos.jefatura` |
| `POST /api/ingresos/jefatura/decision` | `[IngresosController::class, 'decisionJefatura']` | `ingresos.jefatura` |
| `POST /api/ingresos/entrevista/decision` | `[IngresosController::class, 'decisionEntrevista']` | `ingresos.editar` |
| `GET /api/ingresos/@id:[0-9]+/recaudos` | `[IngresosController::class, 'recaudos']` | `ingresos.ver` |
| `POST /api/ingresos/@id:[0-9]+/expediente` | `[IngresosController::class, 'cargarExpediente']` | `ingresos.editar` |
| `POST /api/ingresos/@id:[0-9]+/formalizar` | `[IngresosController::class, 'formalizar']` | `ingresos.formalizar` |
| `GET /api/egresos` | `[EgresosController::class, 'listar']` | `egresos.ver` |
| `GET /api/egresos/recaudos/@id:[0-9]+` | `[EgresosController::class, 'recaudosEmpleado']` | `egresos.ver` |
| `POST /api/egresos` | `[EgresosController::class, 'store']` | `egresos.crear` |
| `POST /api/egresos/etapa/@id:[0-9]+` | `[EgresosController::class, 'avanzarEtapa']` | `egresos.aprobar` |
| `GET /api/traslados` | `[TrasladosController::class, 'listar']` | `movilizacion.ver` |
| `POST /api/traslados` | `[TrasladosController::class, 'store']` | `movilizacion.crear` |
| `POST /api/traslados/finalizar/@id:[0-9]+` | `[TrasladosController::class, 'finalizarComision']` | `movilizacion.editar` |
| `GET /api/movimientos/historial` | `[HistorialMovimientosController::class, 'listar']` | `movimientosHistorial.ver` |
| `GET /api/movimientos/historial/empleado/@id:[0-9]+` | `[HistorialMovimientosController::class, 'porEmpleado']` | `movimientosHistorial.ver` |
| `GET /api/movimientos/historial/postulante/@id:[0-9]+` | `[HistorialMovimientosController::class, 'porPostulante']` | `ingresos.ver` |

> **Nota sobre Acceso de Administrador:** `ContextoSesion::tienePermiso()` ya tiene bypass automático para `esAdministrador()`, por lo que **todos** los usuarios con rol `Administrador` podrán acceder a las vistas administrativas sin restricciones adicionales.

---

## 5. Fase 4: Navegación (Sidebars) y Utilidades UI Compartidas

### Paso 4.1 — Actualizar `resources/views/layouts/menu_lateral.blade.php`
1. Agregar bloque `@php` superior utilizando `App\Services\ContextoSesion`:
   - Evaluar `ContextoSesion::tienePermiso(...)` y `ContextoSesion::tieneAlgunPermiso([...])` para cada bloque y cada `<a>` hijo, de modo que:
     - **Rol Empleado** vea: `Inicio`, **`Mi Portal`** (Mis Vacaciones, Mis Permisos y Reposos, Mi Perfil, Mi Carga Familiar) y `Asistencias` → `Marcar Asistencia`.
     - **Rol Jefatura** vea sus módulos permitidos incluyendo **`Movimientos`** → `Preselección Jefatura` (`/ingresos/jefatura`), `Egresos`, `Traslados`, `Historial de Movimientos`.
     - **Rol Administrador** vea todos los módulos administrativos (y `Mi Portal` si tiene `empleado_id` asociado).
2. Agregar las **2 nuevas secciones** (o extender `Nómina` para Jubilados y crear `Movimientos` + `Mi Portal`):
   - **Sección `mi_portal`** (Icono Lucide: `user-round-cog`, etiqueta `Mi Portal`):
     - `/mi-portal/vacaciones` → `Mis Vacaciones` (`portalEmpleado.vacaciones`)
     - `/mi-portal/ausencias` → `Mis Permisos y Reposos` (`portalEmpleado.ausencias`)
     - `/mi-portal/perfil` → `Mi Perfil` (`portalEmpleado.perfil`)
     - `/mi-portal/familiares` → `Mi Carga Familiar` (`portalEmpleado.familiares`)
   - **Dentro de sección `nomina`** (Icono existente `users`):
     - Agregar `<a href="/jubilados">Registro de Jubilados</a>` (protegido con `jubilados.ver`).
   - **Nueva sección `movimientos`** (Icono Lucide: `arrow-left-right`, etiqueta `Movimientos`):
     - `/ingresos` → `Ingresos (Postulantes)` (`ingresos.ver`)
     - `/ingresos/jefatura` → `Revisión Jefatura` (`ingresos.jefatura`)
     - `/egresos` → `Egresos` (`egresos.ver`)
     - `/traslados` → `Traslados` (`movilizacion.ver`)
     - `/movimientos/historial` → `Historial de Movimientos` (`movimientosHistorial.ver`)

### Paso 4.2 — Actualizar `resources/js/menuLateral.js`
1. Actualizar `menusData` con las nuevas claves y enlaces exactos:
   - Agregar `{ label: 'Registro de Jubilados', url: '/jubilados' }` en `menusData.nomina`.
   - Agregar `mi_portal`:
     ```js
     mi_portal: [
       { label: 'Mis Vacaciones', url: '/mi-portal/vacaciones' },
       { label: 'Mis Permisos y Reposos', url: '/mi-portal/ausencias' },
       { label: 'Mi Perfil', url: '/mi-portal/perfil' },
       { label: 'Mi Carga Familiar', url: '/mi-portal/familiares' },
     ],
     ```
   - Agregar `movimientos`:
     ```js
     movimientos: [
       { label: 'Ingresos (Postulantes)', url: '/ingresos' },
       { label: 'Revisión Jefatura', url: '/ingresos/jefatura' },
       { label: 'Egresos', url: '/egresos' },
       { label: 'Traslados', url: '/traslados' },
       { label: 'Historial de Movimientos', url: '/movimientos/historial' },
     ],
     ```
2. **Mejora de seguridad en `mostrarBurbujaMenu(btn, menuKey)`:** Filtrar `menusData[menuKey]` dejando únicamente los enlaces cuyo `url` exista renderizado dentro del `.accordion-content` del mismo `.menu-item-container` en el DOM. Así la burbuja del sidebar colapsado **respeta exactamente los permisos del usuario**.

### Paso 4.3 — Habilitar Variante Negra en Dropdown Fuera de Tablas
- En `resources/views/components/dropdown_opciones.blade.php`:
  - Agregar parámetro opcional `$variante = $variante ?? 'marca';`.
  - Si `$variante === 'negro'`, aplicar `bg-zinc-900 text-white hover:bg-zinc-800 focus:ring-zinc-900`; si no, mantener `bg-marca text-white hover:bg-marca-700 focus:ring-marca-500` (100% retrocompatible).

### Paso 4.4 — Agregar Nuevos Descriptores en `resources/js/utils/filtrosTabla.js`
Agregar en `DESCRIPTORES_FILTROS`:
- `usuarioJefatura: { parametro: 'usuario_jefatura_id', lector: (el) => normalizarValorFiltro(el) }`
- `tipoJubilacion: { parametro: 'tipo_jubilacion', lector: (el) => normalizarValorFiltro(el) }`
- `feVidaVigente: { parametro: 'fe_vida_vigente', lector: (el) => normalizarValorFiltro(el) }`
- `categoriaEgreso: { parametro: 'categoria_egreso', lector: (el) => normalizarValorFiltro(el) }`
- `tipoEgreso: { parametro: 'tpegreso_id', lector: (el) => normalizarValorFiltro(el) }`
- `estatusFlujo: { parametro: 'estatus_flujo', lector: (el) => normalizarValorFiltro(el) }`
- `tipoTraslado: { parametro: 'tipo_traslado', lector: (el) => normalizarValorFiltro(el) }`
- `moduloMovimiento: { parametro: 'modulo', lector: (el) => normalizarValorFiltro(el) }`
- `remunerable: { parametro: 'remunerable', lector: (el) => normalizarValorFiltro(el) }`

### Paso 4.5 — Recompilar Tailwind CSS
- Ejecutar `npx @tailwindcss/cli -i ./resources/css/input.css -o ./resources/css/output.css` cada vez que se agreguen vistas nuevas (o correr `npm run dev:all` durante desarrollo).

---

## 6. Fase 5: Vistas Frontend (Paso a Paso por Módulo)

> **Patrón Obligatorio para TODAS las vistas de esta fase:**
> 1. `@extends('layouts.app')` + `@section('main_class', 'ml-64 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6 bg-slate-50')`.
> 2. Grid principal: `<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">`.
> 3. **Card 1 Negra (`bg-zinc-950`)** + **Card 2 Marca (`bg-marca`)** + **Cards KPI Blancas (`bg-white`)** actualizadas con `animarValorMetrica('#id-kpi', valor)` en cada carga/filtrado de tabla.
> 4. **Rango de fechas (`fecha_inicio` / `fecha_fin`)** en todas las tablas principales inicializado con `inicializarRangoFechasDobleFormato(...)` funcionando con **solo inicio**, **solo fin** o **ambas**.
> 5. **Dropdowns negros:** `@component('components.dropdown_opciones', ['variante' => 'negro', ...])` en cabeceras de tabla y `crearDropdownAcciones({ variante: 'zinc', ... })` en filas de DataTables.

### 5.1 Portal de Autogestión del Empleado
1. **Mis Vacaciones**
   - Archivos: `resources/views/portal_empleado_vacaciones.blade.php`, `resources/js/portal_empleado_vacaciones.js`, `resources/js/templates/tabla_portal_vacaciones.js`.
   - Bento Grid:
     - Card 1 (`xl:col-span-4`, negra `bg-zinc-950`): Cabecera "Mis Vacaciones".
     - Sub-grid KPIs (`xl:col-span-8`, 4 cards): Días Disponibles (`bg-marca`), Días Disfrutados (`bg-white`), Períodos Pendientes (`bg-white`), Solicitudes Registradas (`bg-white`).
     - Columna izquierda (`lg:col-span-4`): Formulario de **Nueva Solicitud de Vacaciones** (sin select de empleado; incluye `fecha_inicio` con `soloHabiles: true` vía `calendario.js`, `dias_solicitado`, cálculo automático de `fecha_final` y `fecha_reincorporacion` usando `calcularDiasHabiles.js`, y alertas de bloqueo si tiene reposo o vacación vigente).
     - Columna derecha (`lg:col-span-8`):
       - Sub-card de **Períodos Vacacionales** (tabla limpia de períodos con días correspondientes, disfrutados, pendientes y estado).
       - `@component('components.contenedor_tabla')`: Tabla de **Historial de Solicitudes** con filtros (Estatus + `fecha_inicio` + `fecha_fin`), dropdown negro en cabecera (ir a Mis Ausencias / Mi Perfil) y `crearDropdownAcciones` por fila (`Ver seguimiento`).
2. **Mis Permisos y Reposos**
   - Archivos: `resources/views/portal_empleado_ausencias.blade.php`, `resources/js/portal_empleado_ausencias.js`, `resources/js/templates/tabla_portal_ausencias.js`.
   - Bento Grid:
     - Card 1 negra (`xl:col-span-4`) + 4 KPIs reactivas (`xl:col-span-8`): Total Ausencias (`bg-marca`), Permisos Remunerados, Permisos No Remunerados, Reposos Médicos (+ badge de límite mensual `usados / limite`).
     - Tabla `col-span-full`: Filtros `tipo_ausencia` (Todos / Permiso / Reposo), `remunerable` (Todos / Remunerado / No remunerado), `fecha_inicio`, `fecha_fin`. Dropdown negro en fila (`Ver historial` → abre `@component('components.modal')` usando `renderHistorialAusencia.js`).
3. **Mi Perfil (Data Personal y de Empleado)**
   - Archivos: `resources/views/portal_empleado_perfil.blade.php`, `resources/js/portal_empleado_perfil.js`.
   - Bento Grid:
     - Card 1 negra (`lg:col-span-5`): Resumen institucional de **solo lectura** (Nombre completo, Cédula, Código de empleado, Cargo, Departamento, Dependencia/Sede, Estatus laboral).
     - Cards resumen (`lg:col-span-7`): Estado de expediente (recaudos obligatorios vigentes), teléfonos activos, tallas registradas.
     - Card Formulario editable (`lg:col-span-8`): Correo, estado civil, teléfonos (principal + emergencia), tallas (`camisa`, `pantalon`, `calzado`, `franela`) y dirección en cascada (`Estado` → `Municipio` → `Parroquia` con `ubicacionSelects.js`). Envío vía `Solicitud.post('/api/portal-empleado/perfil', ...)`.
     - Card Recaudos (`lg:col-span-4`): Lista de recaudos vigentes en Expediente (`components.tarjeta_recaudo` en modo lectura/descarga segura `/documentos/{id}`).
4. **Mi Carga Familiar**
   - Archivos: `resources/views/portal_empleado_familiares.blade.php`, `resources/js/portal_empleado_familiares.js`, `resources/js/templates/tabla_portal_familiares.js`.
   - Bento Grid:
     - Card 1 negra (`xl:col-span-4`) + 4 KPIs reactivas (`xl:col-span-8`): Total Familiares (`bg-marca`), Hijos/Hijas, Cónyuge/Padres, Con Discapacidad.
     - Tabla `col-span-full`: Filtros `parentesco_id`, `genero`, `fecha_inicio`, `fecha_fin`. Botón negro/dropdown en cabecera (`+ Registrar Familiar` abre `@component('components.modal')`). Dropdown negro por fila (`Ver detalle`, `Editar familiar`). El modal reutiliza `reglasFamiliar.js` (tomo/folio para hijos, cédula opcional menores de 9 años).

### 5.2 Vista de Registro de Jubilados (Vista y Estructura Base)
- Archivos: `resources/views/jubilados.blade.php`, `resources/js/jubilados.js`, `resources/js/templates/tabla_jubilados.js`.
- Bento Grid:
  - Card 1 negra (`xl:col-span-4`): Cabecera "Registro de Jubilados INCES" (normativa Reglamentaria, Especial, Reconvención Laboral y Fe de Vida).
  - Sub-grid 4 KPIs reactivas (`xl:col-span-8`): Total Jubilados (`bg-marca`), Reglamentaria, Especial / Reconvención, Fe de Vida Pendiente/Vencida (`text-red-800`).
  - Tabla `col-span-full` (`components.contenedor_tabla`):
    - Cabecera con `@component('components.dropdown_opciones', ['id' => 'opciones-jubilados', 'variante' => 'negro'])` (acciones: `Nuevo Registro de Jubilado`, `Ir a Egresos`, `Ir a Historial`).
    - Filtros: `tipo_jubilacion` (Reglamentaria / Especial / Reconvención Laboral), `fe_vida_vigente` (Vigente / Pendiente), `estatus`, `fecha_inicio`, `fecha_fin`.
    - Columnas: Trabajador (`renderColumnaTrabajador`), Tipo de Jubilación (badge), Años Servicio / Edad, Fecha Jubilación, Fe de Vida (badge + indicador exterior), Estatus, Acciones (`crearDropdownAcciones` negro: `Ver Detalle / Recaudos`, `Control Fe de Vida`, `Ver Historial`).
  - Modal `@component('components.modal', ['id' => 'modal-registrar-jubilado', 'tamano' => 'lg'])`:
    - Select remoto de empleado (`/api/select/empleados?incluir_pendientes=1`) → al seleccionar llama a `GET /api/jubilados/evaluar/@id` y muestra edad actual, años de servicio y validación automática INCES (Mujeres 55/15, Hombres 60/25, o 35 años servicio).
    - Select de `tipo_jubilacion` (`REGLAMENTARIA`, `ESPECIAL`, `RECONVENCION_LABORAL`) que muestra dinámicamente:
      - Subtipo especial + checkbox `Aprobación Gerencia General` (si `ESPECIAL`).
      - Lista dinámica de recaudos (`components.file`) según tipo seleccionado (incluyendo informe IVSS/sanidad + historial médico si es por salud, o cómputo + perfil técnico + acta de aceptación si es Reconvención).
      - Sección **Fe de Vida** (vigencia, última fecha, vencimiento, checkbox `Reside fuera del país` → muestra `pais_residencia` y `exposicion_motivos_exterior` + soporte).

### 5.3 Módulo de Ingresos + Vista de Jefatura
1. **Vista RRHH / Admin (`ingresos.blade.php` + `ingresos.js` + `tabla_ingresos.js`)**
   - Bento Grid:
     - Card 1 negra (`xl:col-span-4`) + 4 KPIs reactivas (`xl:col-span-8`): Total Postulantes (`bg-marca`), En Espera, En Jefatura / Entrevista, Pendientes / Formalizados.
     - Columna izquierda (`lg:col-span-4`): Formulario **Registrar Posible Ingreso** (Primer nombre, Primer apellido, Teléfono, Nivel académico `components.select`, Carrera/Especialidad `components.select`, Observaciones). Guarda en estatus `EN_ESPERA`.
     - Columna derecha (`lg:col-span-8`): Tabla de Postulantes con **columna de checkboxes** para selección individual o por lote.
       - Filtros: `nivel_academico_id`, `carrera_id`, `estatus`, `usuario_jefatura_id`, `fecha_inicio`, `fecha_fin`.
       - Cabecera con `@component('components.dropdown_opciones', ['id' => 'opciones-ingresos', 'variante' => 'negro'])`:
         - `Asignar seleccionados a Jefatura` (abre modal con `select` remoto `/api/select/usuarios-jefatura` y precarga el lote seleccionado).
         - `Aprobar / Rechazar Entrevista (lote)`.
         - `Ver Historial General`.
       - Dropdown negro por fila (`crearDropdownAcciones`): `Asignar a Jefatura` (si `EN_ESPERA`), `Resultado Entrevista` (si `ENTREVISTA`), `Cargar Expediente (Títulos y Cursos)` (si `SELECCIONADO` o `PENDIENTE`), `Formalizar a Empleado (Notificación y Contrato)` (si `PENDIENTE`), `Ver Historial`.
     - **Modal Carga de Expediente (`#modal-expediente-postulante`):**
       - Carga dinámica desde `GET /api/ingresos/@id/recaudos`:
         - Bloque **Títulos Académicos** según jerarquía del nivel (Bachiller, TSU, Universitario, Postgrado).
         - Bloque **Cursos Realizados** con botón **`+ Agregar otro curso`** (clona dinámicamente par input texto nombre del curso + input file `cursos_archivos[]`, con botón quitar).
         - Bloque **Recaudos Base** (Cédula, RIF, Referencia Bancaria, Constancias de Trabajos Anteriores).
       - Al guardar completo → cambia automáticamente a `PENDIENTE`.
     - **Modal Formalización a Empleado (`#modal-formalizar-ingreso`):**
       - Campos mínimos de ingreso a nómina (Nacionalidad, Cédula, Fecha nacimiento, Género, Dependencia, Departamento, Cargo, Estatus laboral, N° Contrato, Tiempo de contrato, Fecha de ingreso) + **2 inputs obligatorios `components.file`**: **Notificación** y **Contrato Laboral**.
       - Al confirmar → promueve a `empleados` con **`estatus_actual = 2` (`En espera`)** y muestra enlace directo `/empleado/editar/{empleado_id}` para terminar de completar su ficha definitiva.

2. **Vista Exclusiva de Jefatura (`ingresos_jefatura.blade.php` + `ingresos_jefatura.js` + `tabla_ingresos_jefatura.js`)**
   - Bento Grid:
     - Card 1 negra (`xl:col-span-4`): "Evaluación de Candidatos — Jefatura".
     - 4 KPIs reactivas (`xl:col-span-8`): Asignados a mí (`bg-marca`), Pendientes de Decisión, Aprobados a Entrevista, Rechazados.
     - Tabla `col-span-full` alimentada por `GET /api/ingresos/jefatura` (el backend garantiza que cada jefe **solo ve los candidatos asignados a su `usuario_id`**).
     - Incluye **checkboxes por fila + checkbox seleccionar todos** + barra de acción por lote con botones sólidos `Aprobar seleccionados (→ Entrevista)` (`bg-green-600`) y `Rechazar seleccionados` (`bg-red-600`) + dropdown negro por fila (`Aprobar`, `Rechazar`, `Ver historial`).
     - Filtros: `nivel_academico_id`, `carrera_id`, `estatus`, `fecha_inicio`, `fecha_fin`.

### 5.4 Egresos + Traslados + Historial de Movimientos
1. **Egresos (`egresos.blade.php` + `egresos.js` + `tabla_egresos.js`)**
   - Bento Grid:
     - Card 1 negra (`xl:col-span-4`) + 4 KPIs reactivas (`xl:col-span-8`): Total Egresos (`bg-marca`), En Solicitud, En Revisión / Gerencia, Cerrados / Enviados a Caracas.
     - Columna izquierda (`lg:col-span-4`): Formulario **Registrar Solicitud de Egreso**:
       - Select remoto empleado (`/api/select/empleados?incluir_pendientes=1`).
       - Select `categoria_egreso` (`JUBILACION`, `PRESTACION_SERVICIOS`, `PENSION`, `FALLECIMIENTO`) + select dinámico `subtipo_egreso` + `tpegreso_id`, `num_resolucion_egreso`, `fecha_notificacion`, `descripcion`.
       - Bloque dinámico de **recaudos obligatorios según categoría** (consulta `GET /api/egresos/recaudos/@id` para marcar con check verde los ya vigentes en Expediente y exigir carga con `components.file` de los faltantes).
     - Columna derecha (`lg:col-span-8`): Tabla con filtros (`categoria_egreso`, `estatus_flujo`, `departamento_id`, `fecha_inicio`, `fecha_fin`), dropdown negro en cabecera (`variante => 'negro'`) y `crearDropdownAcciones` por fila (`Avanzar Etapa de Validación` → modal con stepper visual `Solicitud → Revisión Jefa RRHH → Aprobación Regional → Cierre/Envío a Caracas`, `Ver Historial del Empleado`).
2. **Traslados (`traslados.blade.php` + `traslados.js` + `tabla_traslados.js`)**
   - Bento Grid:
     - Card 1 negra (`xl:col-span-4`) + 4 KPIs reactivas (`xl:col-span-8`): Total Traslados (`bg-marca`), Cambios de Departamento, Otros Centros/Sedes, Comisiones de Servicio.
     - Columna izquierda (`lg:col-span-4`): Formulario **Registrar Traslado / Comisión de Servicio**:
       - Select remoto empleado (muestra automáticamente su departamento y sede actual como solo lectura).
       - Select `tipo_traslado`:
         - `INTERNO_DEPARTAMENTO`: muestra select `departamento_destino_id`.
         - `OTRO_CENTRO_SEDE`: muestra select `dependencia_destino_id` + `departamento_destino_id`.
         - `COMISION_SERVICIO`: muestra `ente_externo`, `fecha_efectiva` y `fecha_fin_comision`.
       - Campos comunes: `numero_memorando`, `fecha_notificacion`, `fecha_efectiva`, `motivo_traslado` y **`documento_memorando` obligatorio** (`components.file`).
     - Columna derecha (`lg:col-span-8`): Tabla con filtros (`tipo_traslado`, `departamento_id`, `dependencia_id`, `estatus_traslado`, `fecha_inicio`, `fecha_fin`) y dropdown negro por fila (`Ver Memorando`, `Finalizar Comisión` si aplica, `Ver Historial del Empleado`).
3. **Historial de Movimientos (`historial_movimientos.blade.php` + `historial_movimientos.js` + `tabla_historial_movimientos.js` + Helper reutilizable `resources/js/components/modal/abrirModalHistorialMovimientos.js`)**
   - **Helper modal reutilizable (`abrirModalHistorialMovimientos.js`):** Invocable desde el dropdown negro de **Empleados**, **Ingresos**, **Egresos**, **Traslados** y **Jubilados**. Llama a `GET /api/movimientos/historial/empleado/@id` (o `/postulante/@id`) y renderiza una línea de tiempo vertical con fecha, hora exacta (`dd/mm/yyyy hh:mm AM/PM`), módulo (badge), estatus anterior → estatus nuevo, usuario ejecutor y motivo/detalle.
   - **Vista dedicada (`/movimientos/historial`):** Bento Hero negra + 4 KPIs reactivas (Total Eventos, Ingresos, Egresos, Traslados/Jubilaciones) + Tabla con filtros (`modulo`, `empleado_id`, `fecha_inicio`, `fecha_fin`) y modal de detalle JSON/extra.

---

## 7. Fase 6: Checklist de Verificación y Pruebas

### 6.1 Pruebas Automatizadas y Análisis Estático (Obligatorio)
- [ ] Agregar pruebas PHPUnit en `tests/Unit/`:
  - `PortalEmpleadoServiceTest.php` (validar bloqueo IDOR, whitelist de edición de perfil, solicitud de vacaciones propias y pertenencia de familiares).
  - `IngresosServiceTest.php` (validar flujo completo de 5 etapas, aislamiento por `usuario_jefatura_id`, recaudos dinámicos por nivel académico y promoción a `empleados` con `estatus_actual = 2`).
  - `EgresosTrasladosJubiladosTest.php` (validar recaudos por tipo de egreso, desactivación lógica `estatus_actual = 0`, reglas de jubilación INCES y actualización de departamento/sede en traslados).
- [ ] Ejecutar `composer test` → **0 errores / 100% pass**.
- [ ] Ejecutar `composer analyse` (PHPStan nivel 8) → **0 errores**.
- [ ] Ejecutar `npx @tailwindcss/cli -i ./resources/css/input.css -o ./resources/css/output.css` → compilación limpia.

### 6.2 Verificación en Base de Datos y Triggers PostgreSQL
- [ ] Verificar que `php runway migrate` finaliza sin errores y preserva las 200 filas previas de `detalle_egreso`.
- [ ] Ejecutar un flujo de prueba en Ingresos (`EN_ESPERA` → `ASIGNADO_JEFATURA` → `ENTREVISTA` → `SELECCIONADO` → `PENDIENTE` → `FORMALIZADO`) y confirmar en `public.historial_movimientos_empleado` que:
  - Cada transición generó una fila automática con `fecha_evento` (fecha y hora exacta), `usuario_id`, `estatus_anterior` y `estatus_nuevo`.
  - Al formalizar, los eventos previos del postulante quedaron automáticamente enlazados al `empleado_id` recién creado.
- [ ] Ejecutar un Egreso hasta `CERRADO_ENVIADO_CARACAS` y verificar:
  - El empleado **NO fue borrado** (`empleados.estatus_actual = 0`).
  - Cada etapa quedó registrada en `historial_movimientos_empleado`.
- [ ] Ejecutar un Traslado y verificar actualización de `empleados.departamento_id` / `dependencia_id` + evento automático en `historial_movimientos_empleado` con origen y destino en `datos_extra`.

### 6.3 Verificación Funcional Frontend y Permisos por Rol
- [ ] **HTTP 200 y Consola JS en 0 errores** en todas las vistas nuevas:
  - `/mi-portal/vacaciones`, `/mi-portal/ausencias`, `/mi-portal/perfil`, `/mi-portal/familiares`
  - `/jubilados`
  - `/ingresos`, `/ingresos/jefatura`
  - `/egresos`, `/traslados`, `/movimientos/historial`
- [ ] **Diseño Bento Grid y Reactividad:** Confirmar en cada vista que la Card 1 es negra (`bg-zinc-950`), las sombras son estrictamente `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`, las KPIs se animan (`animarValorMetrica`) al filtrar la tabla, y los botones dropdown negros funcionan tanto dentro como fuera de tablas.
- [ ] **Filtros de Rango de Fechas:** En cada tabla probar los 4 escenarios:
  1. Sin fechas (carga total).
  2. Solo `fecha_inicio` (registros `>= fecha_inicio`).
  3. Solo `fecha_fin` (registros `<= fecha_fin`).
  4. Ambas `fecha_inicio` + `fecha_fin` combinadas con filtros select múltiples.
- [ ] **Matriz de Seguridad por Rol:**
  - **Administrador (`jei30012`):** Accede a todas las vistas administrativas (`/jubilados`, `/ingresos`, `/ingresos/jefatura`, `/egresos`, `/traslados`, `/movimientos/historial`).
  - **Jefatura (`jefatura_user1` vs `jefatura_user2`):** Accede a `/ingresos/jefatura` y **solo ve los postulantes asignados a su propio `usuario_id`**; si intenta aprobar/rechazar un postulante asignado al otro jefe recibe `403`.
  - **Empleado (`empleado_user1`):** Accede a `/mi-portal/*` y `/asistencia/empleado`; recibe `403` en `/ingresos`, `/egresos`, `/traslados`, `/jubilados` y `/empleado/registros`. El sidebar (normal y colapsado JS) solo muestra sus módulos permitidos.

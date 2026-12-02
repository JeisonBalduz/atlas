# PLAN DE ACTUALIZACIÓN — ATLAS V4 (Ejecución Secuencial por Hydrogen)

> **Propósito:** Plan maestro de arquitectura, refactorización y evolución funcional de **Atlas V4**, estructurado en **micropasos atómicos, verificables y secuenciales** basados en la auditoría exhaustiva del repositorio real (`c:\laragon\www\atlas`).  
> **Modo de ejecución:** Ejecutar secuencialmente de arriba hacia abajo. **No marcar `[x]`** en un micropaso hasta comprobar explícitamente su **Criterio de verificación**.

---

## REGLAS OBLIGATORIAS DE ARQUITECTURA, DISEÑO Y CÓDIGO

1. **Zonas estrictamente prohibidas:**
   - **NO tocar** ningún archivo dentro de `app/config/` (ni `config/`) ni los archivos compilados de Tailwind CSS (`resources/css/output.css` o builds generados).
   - Usar únicamente utilidades Tailwind CSS v4 ya disponibles en el proyecto (`resources/css/input.css` y `resources/css/app.css`).
2. **Auditoría obligatoria antes de actuar (Cero reinvención):**
   - Antes de crear cualquier función, servicio, helper o componente, verificar si ya existe uno reutilizable en `app/Services/`, `app/Utils/`, `resources/views/components/` o `resources/js/`.
   - Si se detectan métodos repetidos aplicados a distintas tablas/acciones, **unificarlos** en un único método o módulo global y eliminar los duplicados.
3. **Arquitectura DRY y SOLID (Backend PHP y Frontend JS):**
   - Dividir responsabilidades mediante **interfaces**, **clases abstractas**, `Services/` y `Utils/` evitando controladores y servicios monolíticos ("God Classes").
   - Si una responsabilidad amerita su propio archivo en `app/Services/`, `app/Utils/`, `resources/js/components/` o `resources/js/utils/`, crearlo para mantener cohesión.
   - **Nomenclatura descriptiva estricta** en PHP, Blade y JS: prohibido usar iniciales sueltas en parámetros o bucles (`(e)`, `(i)`, `$x`). Usar nombres claros (`evento`, `indice`, `fila`, `registro`, `documento`).
   - **Comentarios obligatorios:** Todo método/función en PHP y JS (nuevo o modificado) debe incluir un comentario breve y claro (PHPDoc / JSDoc) explicando qué acción realiza.
   - Respetar el patrón FlightPHP del proyecto: sin llamadas a `Flight::` en la capa `app/` (inyectar `flight\Engine` y servicios), sin `$_ENV` fuera de bootstrap.
4. **Estética, Patrones de Diseño y Tailwind CSS v4 (Estricto):**
   - Mantener intactos la identidad visual Bento y la paleta institucional:
     - Marca: `marca` (`#052659`, escala `marca-10` a `marca-950`).
     - Estados: `green`, `red`, `yellow`, `sky`.
     - Superficies y tipografía: fondo `bg-slate-50`, tarjetas `bg-white border border-slate-200 rounded-3xl`, texto principal `text-zinc-900`, secundario `text-zinc-500`, sombra `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`, alertas `50/200/800`.
   - **Limpieza de Tailwind:** Auditar y eliminar en cada `.blade.php` y `.js` tocado las clases Tailwind muertas, conflictivas (`hidden` junto a `flex`/`grid`/`inline-flex`) o redundantes (`z-50`/`z-60` en elementos Top Layer `popover`/`<dialog>`).
   - **Regla de Dropdowns:** Cuando existan múltiples acciones en una tabla o múltiples acciones agrupables en una vista, agruparlas siempre en un **dropdown** (en tablas, siempre **dropdown negro** vía `crearDropdownAcciones.js`).
   - **Regla de Colores en Modales:** En **todos** los modales del sistema, el botón **Cancelar** es siempre **rojo (`red`)** y los botones de acción (**Agregar**, **Asignar**, **Actualizar**, **Guardar**) son siempre **verde (`green`)**.
   - **Regla de Botones en Formularios:** Sin iconos junto al texto en botones de formularios; mostrar únicamente texto limpio.
5. **Verificación obligatoria tras cambios PHP:**
   - Al completar fases con cambios en PHP, ejecutar `composer test` y `composer analyse` (PHPStan nivel 8) y corregir cualquier error antes de continuar.

---

## FASE 0: AUDITORÍA INTEGRAL DEL REPOSITORIO (INVENTARIO Y DIAGNÓSTICO)

### 0.1 Inventario Actual de Carpetas y Archivos Relevantes

| Capa | Ruta | Archivos Clave Auditados |
|---|---|---|
| **Controladores (20)** | `app/Controller/` | `BaseController.php`, `ArchivosController.php`, `AsistenciaController.php`, `DetallesVacacionesController.php`, `DocumentosController.php`, `EditarEmpleadoController.php`, `EditarFamiliarController.php`, `FichaTecnicaController.php`, `InicioController.php`, `RegistrarEmpleadoController.php`, `RegistrarFamiliarController.php`, `RegistroAusenciaController.php`, `RegistroBeneficiosController.php`, `RegistrosEmpleadosController.php`, `RegistrosFamiliaresController.php`, `RegistroVacacionesController.php`, `RolesPermisosController.php`, `SesionController.php`, `TablasMaestrasController.php`, `UsuariosController.php` |
| **Servicios (24)** | `app/Services/` | `AbstractPrecargaService.php`, `AsistenciaService.php`, `AusenciasRepososService.php`, `BaseVistaService.php`, `BeneficiosService.php`, `CatalogosService.php`, `DashboardService.php`, `DataTableEloquent.php`, `DiscapacidadService.php`, `ElegibilidadBeneficiosService.php`, `EmpleadoDataTableService.php`, `EmpleadoExpedienteService.php`, `EmpleadosService.php`, `ExploradorArchivosService.php`, `FamiliaresService.php`, `GestorDocumentos.php`, `SancionesService.php`, `TablasMaestrasService.php`, `UsuariosService.php`, `UtilidadesService.php`, `VacacionesService.php` |
| **Modelos (45)** | `app/Model/` | `Asistencia/` (`AusenciaJustificadaModel`, `DetalleAsistenciaModel`, `DetallePermisoModel`, `DetalleReposoModel`, `DetalleReposoValidadosModel`, `TipoInstitucionEmisoraModel`, `TipoPermisosModel`, `TipoRepososModel`), `Beneficios/` (`DetalleBeneficioModel`, `TipoBeneficiosModel`, `DetalleDiscapacidadModel`, ...), `Vacaciones/` (`PeriodoVacacionesModel`, `SolicitudVacacionesModel`, `DetalleVacacionesModel`, `HistorialVacacionesModel`, `DiasFeriadosModel`, `DetalleSolicitudReposoModel`), `Personas/` (`DocumentosModel`, `EmpleadosModel`, `FamiliaresModel`, `PersonasModel`), `Catalogos/` (`TipoDocumentosModel`, `TipoParentescoModel`, `CargoModel`, `DepartamentosModel`, `DependenciasModel`, ...) |
| **Rutas** | `app/router/` | `web.php`, `api.php`, `admin.php` |
| **Migraciones PGSQL** | `migrations/` | `20261125120000_create_dias_feriados.pgsql.sql`, `20261130120000_alter_detalle_beneficio_estatus.pgsql.sql`, `20261130130000_vacaciones_colectivas_soporte.pgsql.sql` |
| **Vistas Blade (20)** | `resources/views/` | `archivos`, `autenticacion`, `detalles_vacaciones`, `editar_empleado`, `editar_familiar`, `ficha_tecnica`, `inicio`, `precarga_beneficios`, `precarga_vacaciones`, `registrar_empleado`, `registrar_familiar`, `registros_empleados`, `registros_familiares`, `registro_asistencia`, `registro_ausencia`, `registro_beneficios`, `registro_vacaciones`, `roles_permisos`, `tabla_maestra`, `usuarios` |
| **Componentes Blade** | `resources/views/components/` | `alerta_formulario`, `badge_estatus`, `boton`, `contenedor_tabla`, `datatables_assets`, `file`, `input`, `modal`, `modal_alerta_confirmacion`, `modal_confirmacion`, `modal_detalle`, `perfil_trabajador_card`, `select`, `tarjeta_recaudo` + `templates/` (7 plantillas) |
| **Layouts** | `resources/views/layouts/` | `app`, `footer`, `header`, `menu_lateral`, `permiso_acceso` |
| **JS Páginas (20)** | `resources/js/` | Un script por vista + `menuLateral.js` |
| **JS Clases / Componentes** | `resources/js/class/`, `resources/js/components/` | `GestorDataTable.js`, `Solicitud.js`, `Modal.js`, `confirmarAccion.js`, `crearDropdownAcciones.js`, `selectPersonalizado.js`, `calendario.js`, `crearBadgeEstatus.js`, `renderTarjetaRecaudo.js`, `pintarPerfilTrabajador.js`, `modalDiscapacidad.js`, `modalElegibilidadBeneficios.js` |
| **JS Tablas (13)** | `resources/js/templates/` | `tabla_asistencia`, `tabla_ausencias`, `tabla_beneficios`, `tabla_catalogo`, `tabla_detalles_vacaciones`, `tabla_empleados`, `tabla_familiares`, `tabla_ficha_tecnica`, `tabla_precarga_beneficios`, `tabla_precarga_vacaciones`, `tabla_roles`, `tabla_usuarios`, `tabla_vacaciones` |
| **JS Utilidades (13)** | `resources/js/utils/` | `filtrosTabla.js`, `formatearFecha.js`, `gestorPrecarga.js`, `domHelpers.js`, `html.js`, `reglasFamiliar.js`, `ubicacionSelects.js`, `calcularDiasEntreFechas.js`, `calcularDiasHabiles.js`, `calcularEdad.js`, `edadHelpers.js`, `aTitulo.js`, `alternarClave.js` |

---

### 0.2 Métodos Duplicados y Deuda SOLID/DRY Detectada (Candidatos a Unificación)

| # | Duplicación / Problema Detectado | Ubicaciones Exactas | Unificación Propuesta |
|---|---|---|---|
| D1 | Formateo de cédula `strtoupper(nac) . '-' . cedula` repetido **14+ veces** en 9 servicios | `AsistenciaService.php:148,200`, `BeneficiosService.php:343,493`, `CatalogosService.php:1227,1242`, `DashboardService.php:127`, `ElegibilidadBeneficiosService.php:560,641`, `ExploradorArchivosService.php:126,204`, `UsuariosService.php:196`, `VacacionesService.php:856,1323` | Centralizar en `CatalogosService::formatearCedula(?string $nacionalidad, int\|string\|null $cedula): string` |
| D2 | Patrón `datatable()` con `entradaDataTable()` + `try/catch` repetido en 4 controladores | `FichaTecnicaController:53-114`, `RegistrosEmpleadosController:95-256`, `RegistrosFamiliaresController:61-291`, `RegistroBeneficiosController:128-140` | Extraer `BaseController::responderDataTable(callable $resolver, string $mensajeError): void` |
| D3 | Llamadas directas `$this->app->json(['ok' => true, ...])` por falta de `$extra` en `BaseController::jsonOk()` | 10 controladores (`Asistencia`, `DetallesVacaciones`, `Documentos`, `RegistroAusencia`, `RegistroBeneficios`, `RegistrosEmpleados`, `RegistroVacaciones`, `RolesPermisos`, `TablasMaestras`, `Usuarios`) + `SesionController` sin heredar `BaseController` | Agregar `array $extra = []` a `BaseController::jsonOk()` y hacer que `SesionController` herede `BaseController` |
| D4 | Mapeo de estatus de beneficio (`1 => Aprobado`, `3 => Negado`, `default => Pendiente`) duplicado | `BeneficiosService.php:353-357`, `ElegibilidadBeneficiosService.php:704-708` | Centralizar en `DetalleBeneficioModel::etiquetaEstatus(int $codigo): string` |
| D5 | Subconsulta LATERAL `emp_info`/`fam_info` y mapeo de filas duplicados en `BeneficiosService` | `BeneficiosService::construirConsultaBeneficios()` (L281-318) vs `listarPrecarga()` (L409-442); `aprobarPrecarga()` (L571-576) no usa `AbstractPrecargaService::ejecutarEnLotesDe500()` | Extraer helper compartido de joins/mapeo y reusar `ejecutarEnLotesDe500()` |
| D6 | Bucle LIFO de reintegro de días de vacaciones duplicado | `VacacionesService::procesarCambioEstatus()` (L436-484) y `actualizarSolicitud()` (L565-596) | Extraer `VacacionesService::reintegrarDiasADetalles(int $solicitudId, int $diasPorDevolver): void` |
| D7 | Normalización de `excluidos` y validación de rango de fechas duplicadas en `RegistroVacacionesController` | `actualizarPrecargaColectivas()` (L143-147), `aprobarPrecargaColectivas()` (L167-171), `store()` (L407-415), `update()` (L474-482) | Reusar `AbstractPrecargaService::normalizarIdsExcluidos()` y extraer helper privado `validarRangoFechas()` |
| D8 | Formateo de fecha ISO y respuesta `409 requiere_confirmacion` duplicados en Ausencias | `RegistroAusenciaController.php:335,540,617-622,647` y `AusenciasRepososService.php:703-708` | Extraer `formatearFechaIso()` en `AusenciasRepososService` y `responderConflictoVacaciones()` en `RegistroAusenciaController` |
| D9 | Regla de vigencia en `GestorDocumentos::subir()` vs `reemplazar()` duplicada | `GestorDocumentos.php:72-89` y `140-157` | Extraer `GestorDocumentos::registrarVersionVigente(...)` |
| D10 | `resolverFecha()` y `resolverHora()` repetidos 4 y 3 veces en `AsistenciaService` | `AsistenciaService.php:53,172,227,228,288,289,334` | Extraer helpers privados en `AsistenciaService` |
| D11 | `renderAcciones` legado sin uso exportado junto a `renderAccionesDropdown` | `tabla_empleados.js:85`, `tabla_familiares.js:48` | Eliminar exports muertos tras verificar cero importaciones |
| D12 | Funciones locales duplicadas de fecha en `registroEmpleado.js` y `ESTATUS_OPCIONES` triplicado en `registro_beneficios.js` | `registroEmpleado.js:22-30` (duplica `formatearFecha.js`), `registro_beneficios.js:180,228,335` | Reutilizar `formatearFecha.js` y extraer constante `ESTATUS_BENEFICIO_OPCIONES` |
| D13 | Lógica de subida directa de recaudos y contadores embebida en `editar_empleado.js` | `editar_empleado.js:114-136,564-606` | Extraer a `resources/js/components/recaudos/gestorRecaudosDirectos.js` para reutilizar en la nueva vista de Carga de Archivos |

---

### 0.3 Hallazgos Críticos / Bugs Previos Detectados en Auditoría

1. **Menú lateral con etiquetas y enlaces rotos (`resources/views/layouts/menu_lateral.blade.php` y `resources/js/menuLateral.js`):**
   - `menu_lateral.blade.php:126-149` (`data-menu="tablasmaestras"`): dice `"Usuarios"` en el botón y enlaza a `href="/asistencia"` en lugar de `/tablasmaestras`.
   - `menu_lateral.blade.php:246-268` (`data-menu="asistencias"`): dice `"Usuarios"` en lugar de `"Asistencias"`.
   - `menu_lateral.blade.php:317` y `menuLateral.js:20`: `"Cargar archivos"` apunta a `#`.
   - `menuLateral.js:11`: `vacaciones` omite `{ label: 'Detalles generales', url: '/vacaciones/detalles' }`.
2. **Propiedad inexistente en `DocumentosController::formatearDocumento()` (L227):** lee `$documento->mime_type` cuando la columna real en `DocumentosModel` es `formato`.
3. **Color de badge `"Terminadas"` en `resources/js/components/badge/crearBadgeEstatus.js:34-37`:** `texto.includes('terminad')` retorna `'marca'` (azul) en lugar de `'red'` (rojo).
4. **Join incompleto en `VacacionesService::listarDetallesGenerales()` (L1261):** ejecuta `leftJoin('dependencias', ...)` sin seleccionar `dependencias.dependencia` ni los IDs de `cargo_id`, `departamento_id`, `dependencia_id`.
5. **Vista SQL `vw_detalle_reposos` con `INNER JOIN`:** descarta reposos cuyo `tipo_institucion_emisora_id` sea `NULL`; además `vw_ausencias_justificadas` devuelve `fecha_inicio`/`fecha_fin` como texto `DD-MM-YYYY`, impidiendo filtros SQL de rango. Las consultas de Ausencias deben operar sobre `ausencia_justificada` (`DATE`).
6. **Select nativo fuera de estándar:** `resources/views/registro_ausencia.blade.php:114-120` usa `<select id="familia_id">` nativo en lugar de `@component('components.select')`.

---

### 0.4 Ajustes de Base de Datos (PostgreSQL) Requeridos

| # | Archivo de Migración a Crear | Tabla Afectada | Cambio SQL Exacto |
|---|---|---|---|
| DB-1 | `migrations/20261202100000_alter_tipo_beneficios_destinatario.pgsql.sql` | `public.tipo_beneficios` | Agregar columna `destinatario VARCHAR(20) NOT NULL DEFAULT 'ambos'` con `CHECK (destinatario IN ('empleado', 'familiar', 'ambos'))`. Backfill de los 37 registros según `reglas.md`: `'ambos'` (`19,20,21,32`), `'familiar'` (`24..31`), `'empleado'` (`1..18,22,23,33..37`). |
| DB-2 | `migrations/20261202110000_vacaciones_semana_santa_soporte.pgsql.sql` | `public.periodo_vacaciones` | Agregar columna `es_semana_santa BOOLEAN NOT NULL DEFAULT FALSE` + índice parcial `idx_periodo_vacaciones_semana_santa_anio (periodo, estado_vacaciones) WHERE es_semana_santa = TRUE`, e índice parcial `idx_periodo_vacaciones_abiertas (estado_vacaciones) WHERE estado_vacaciones = 'Abiertas'` para optimizar la transición a `'Terminadas'`. |
| DB-3 | `migrations/20261202120000_alter_detalle_asistencia_fecha_salida.pgsql.sql` | `public.detalle_asistencia` | Agregar columna `fecha_salida DATE NULL` (retrocompatible con `fecha`, `hora_entrada` y `hora_salida` en `TIME` 24h) + backfill `UPDATE public.detalle_asistencia SET fecha_salida = fecha WHERE hora_salida IS NOT NULL AND fecha_salida IS NULL`. |

---

### 0.5 Clases Tailwind Muertas / Conflictivas Detectadas

- `resources/views/components/select.blade.php:38,50`: doble espacio donde se comentó `bg-slate-50`, y `z-50` redundante sobre `popover="manual"`.
- `resources/views/components/modal_alerta_confirmacion.blade.php:31`: `z-60` redundante sobre `<dialog>` en Top Layer.
- `resources/views/components/templates/form_discapacidad.blade.php:76`: conflicto `hidden` + `flex`.
- `resources/views/components/templates/estados_modal.blade.php:38`: conflicto `hidden` + `inline-flex`.
- `resources/views/registro_vacaciones.blade.php:362`: conflicto `hidden` + `inline-flex`.
- `resources/views/editar_familiar.blade.php:159,183`: conflicto `hidden` + `grid` al renderizar condicionalmente.
- `resources/views/registrar_familiar.blade.php:293`: `hidden` con `grid-cols-1` sin `grid` o en conflicto al alternar.
- `resources/views/tabla_maestra.blade.php:168`: conflicto `grid` + `hidden`.

---

## FASE 1: ESTANDARIZACIÓN GLOBAL DE UI, COMPONENTES Y COMPORTAMIENTO

### 1.1 Botones de Formularios, Colores de Modales, Reset Automático y Placeholders

#### A. Refactorización Base de Componentes Modal y Reset Automático Global
- [x] **Archivo:** `resources/views/components/modal.blade.php`  
  **Acción:** Cambiar los colores por defecto del pie del modal: botón cancelar (`[data-modal-cerrar]` en el footer) siempre rojo (`bg-red-600 text-white hover:bg-red-700 focus:ring-red-500`) y variante por defecto del botón confirmar (`[data-modal-confirmar]`) a verde (`green` → `bg-green-600 text-white hover:bg-green-700 focus:ring-green-500`). Documentar las clases en el bloque de comentario superior.  
  **Verificación:** Renderizar cualquier modal que use `components.modal` y comprobar que Cancelar es rojo y la acción principal es verde.

- [x] **Archivo:** `resources/views/components/modal_confirmacion.blade.php`  
  **Acción:** Mantener botón cancelar en rojo (heredado de `components.modal`) y asegurar que cuando el botón confirmar represente una acción positiva (`Agregar`, `Asignar`, `Actualizar`, `Guardar`, `Activar`, `Confirmar`) use variante `green` por defecto (permitiendo `red` solo si es eliminación destructiva explícita cuando aplique, o unificar según la regla global verde/rojo).  
  **Verificación:** Abrir un modal de confirmación y comprobar contraste, foco y colores rojo/verde.

- [x] **Archivo:** `resources/views/components/modal_alerta_confirmacion.blade.php`  
  **Acción:** Eliminar la clase redundante `z-60` en el `<dialog>` (L31) y forzar que `[data-confirmar-cancelar]` sea siempre rojo (`bg-red-600 hover:bg-red-700 text-white`) eliminando la variante neutra gris en cancelaciones.  
  **Verificación:** Abrir `#modal-confirmar-carga-masiva` y los modales de precarga; verificar que Cancelar/Volver es rojo y Aceptar es verde.

- [x] **Archivo:** `resources/js/components/modal/Modal.js`  
  **Acción:** Agregar listener global en el evento `close` del `<dialog>` (en el constructor de `Modal`, con JSDoc descriptivo) que ejecute un método privado `limpiarEstadoInterno()`:  
  1. Recorre todos los `<form>` dentro del modal y llama a `formulario.reset()`.  
  2. Limpia manualmente inputs `hidden`, `text`, `number`, `date`, `file`, `textarea` y desmarca checkboxes/radios fuera o dentro de formularios.  
  3. Sincroniza cada `[data-custom-select]` interno disparando su reset visual (reestableciendo placeholder y deseleccionando ítems).  
  4. Limpia instancias Flatpickr (`_flatpickr?.clear()`), alertas visibles (`[data-alerta-formulario]`, clases de error de `InputValidador`) y botones en estado `cargando`.  
  5. Permite una opción opcional `reiniciarAlCerrar = true` (activa por defecto en todos los modales).  
  **Verificación:** Abrir cualquier modal con formulario (Crear Usuario, Carga Masiva, Agregar Persona, Colectivas, Editar Ausencia, Discapacidad), escribir datos, seleccionar opciones en selects/calendarios, cerrar con `X`, botón Cancelar o tecla `Escape`, volver a abrir y confirmar que todos los campos están en blanco.

- [x] **Archivo:** `resources/js/components/select/selectPersonalizado.js`  
  **Acción:** Exportar una función documentada `reiniciarSelectPersonalizado(elementoSelect)` que limpie el `<select>` nativo (`value = ''`), restaure el placeholder en `.custom-select-display`, limpie el buscador `.custom-select-search`, oculte todos los `.custom-select-check` y remueva `bg-zinc-100` de ítems seleccionados. Invocarla automáticamente desde `Modal.js` y desde el listener `reset` del `<form>`.  
  **Verificación:** Ejecutar `formulario.reset()` o cerrar un modal con un `select` seleccionado y confirmar que el texto vuelve al placeholder original.

#### B. Ajuste de Colores en Todos los Modales Existentes (Vistas y JS)
- [x] **Archivo:** `resources/views/precarga_beneficios.blade.php` (L182, L234) y `resources/views/precarga_vacaciones.blade.php` (L139, L190)  
  **Acción:** Cambiar `varianteConfirmar => 'green'` en `#modal-agregar-persona-precarga` y `#modal-agregar-empleado-precarga-vac`; quitar `'varianteCancelar' => 'neutro'` en los modales de cancelación de precarga para que Cancelar sea rojo.  
  **Verificación:** Abrir los modales en ambas vistas de precarga y confirmar botones Cancelar (rojo) y Acción (verde).

- [x] **Archivo:** `resources/views/registros_empleados.blade.php` (L211), `resources/views/registros_familiares.blade.php` (L188), `resources/views/registro_ausencia.blade.php` (L354), `resources/views/registro_beneficios.blade.php` (L336), `resources/views/registro_vacaciones.blade.php` (L312, L324), `resources/views/roles_permisos.blade.php` (L177), `resources/views/tabla_maestra.blade.php` (L217), `resources/views/usuarios.blade.php` (L129, L219)  
  **Acción:** Cambiar `varianteConfirmar => 'marca'` por `varianteConfirmar => 'green'` en todos estos modales de creación/edición/asignación.  
  **Verificación:** Inspeccionar cada vista y confirmar que ningún modal de acción conserva `varianteConfirmar => 'marca'`.

- [x] **Archivo:** `resources/js/registro_ausencia.js` (L622), `resources/js/registro_beneficios.js` (L486), `resources/js/registro_vacaciones.js` (L560-715), `resources/js/roles_permisos.js` (L58), `resources/js/catalogo.js` (L328), `resources/js/usuarios.js` (L224, L263), `resources/js/components/modal/modalDiscapacidad.js` (L137)  
  **Acción:** Actualizar cualquier llamada `modal.abrir({ varianteConfirmar: 'marca' })` a `varianteConfirmar: 'green'` cuando el botón sea Agregar, Asignar, Actualizar o Guardar.  
  **Verificación:** Abrir cada modal vía JS y comprobar que el botón principal se renderiza en `bg-green-600` y Cancelar en `bg-red-600`.

#### C. Quitar Iconos en Botones de Formularios (Solo Texto)
- [x] **Archivo:** `resources/views/autenticacion.blade.php` (L78), `resources/views/registrar_empleado.blade.php` (L381, L389), `resources/views/editar_empleado.blade.php` (L458, L696), `resources/views/registrar_familiar.blade.php` (L283, L399), `resources/views/editar_familiar.blade.php` (L172, L321)  
  **Acción:** Eliminar las etiquetas `<i data-lucide="..."></i>` y clases `gap-2` innecesarias dentro de todos los botones de formulario (`Iniciar Sesión`, `Anterior`, `Siguiente`, `Agregar teléfono`, `Actualizar Empleado`, `Asignar discapacidad`, `Guardar Familiar`, `Actualizar Familiar`), dejando únicamente el texto.  
  **Verificación:** Verificar visualmente cada formulario y confirmar que sus botones muestran solo texto centrado sin iconos.

- [x] **Archivo:** `resources/views/registro_asistencia.blade.php` (L169, L178), `resources/views/registro_ausencia.blade.php` (L301), `resources/views/registro_beneficios.blade.php` (L240, L248), `resources/views/registro_vacaciones.blade.php` (L214), `resources/views/roles_permisos.blade.php` (L163)  
  **Acción:** Eliminar los `<i data-lucide="..."></i>` dentro de los botones de formulario (`Entrada`, `Salida`, `Registrar Ausencia`, `Registrar Beneficio`, `Cancelar edición`, `Registrar Solicitud`, `Guardar Permisos del Rol`), dejando únicamente el texto.  
  **Verificación:** Verificar que no queden iconos en ningún botón dentro de etiquetas `<form>` en estas vistas.

- [x] **Archivo:** `resources/views/precarga_beneficios.blade.php` (L151, L160, L169) y `resources/views/precarga_vacaciones.blade.php` (L108, L117, L126)  
  **Acción:** Retirar los iconos junto al texto en los botones de acción del formulario de precarga (`Actualizar cambios`, `Aceptar`, `Cancelar`) para mantener coherencia de botones de formulario solo texto.  
  **Verificación:** Comprobar ambas vistas de precarga en navegador.

#### D. Estandarización Global de Placeholders (`"Fecha"`, `"1"`, y eliminación de `"Ej."` / `"ejemplo"`)
- [x] **Archivo:** `resources/js/utils/formatearFecha.js` (L158), `resources/js/components/calendario/calendario.js`, `resources/js/registroEmpleado.js` (L177), `resources/js/registro_ausencia.js` (L158)  
  **Acción:** Cambiar el placeholder por defecto de todos los calendarios de `'dd-mm-yyyy'` / `'Seleccionar fecha...'` a `'Fecha'`.  
  **Verificación:** Buscar `"dd-mm-yyyy"` en `resources/js/` y confirmar `0` coincidencias.

- [x] **Archivo:** `resources/views/editar_empleado.blade.php` (L193, L597, L624), `resources/views/editar_familiar.blade.php` (L122, L239, L266), `resources/views/registrar_empleado.blade.php` (L113, L271), `resources/views/registrar_familiar.blade.php` (L186, L336, L362), `resources/views/registro_asistencia.blade.php` (L124, L203), `resources/views/registro_ausencia.blade.php` (L136, L164, L375, L389), `resources/views/registro_beneficios.blade.php` (L181, L209), `resources/views/registro_vacaciones.blade.php` (L139, L179, L400, L429, L454), `resources/views/components/templates/form_discapacidad.blade.php` (L42, L56)  
  **Acción:** Reemplazar todos los placeholders `dd-mm-yyyy` y `Filtrar fecha (dd-mm-yyyy)` por `"Fecha"`.  
  **Verificación:** Ejecutar búsqueda de `dd-mm-yyyy` en `resources/views/` y confirmar `0` coincidencias en atributos `placeholder`.

- [x] **Archivo:** `resources/views/registro_vacaciones.blade.php` (L162), `resources/views/registro_ausencia.blade.php` (L188) y cualquier otro input de cantidad de días  
  **Acción:** Reemplazar `'placeholder' => 'Ej. 5'` y `'placeholder' => '0'` en inputs de días por `'placeholder' => '1'`.  
  **Verificación:** Inspeccionar `#dias_solicitado` en vacaciones y `#dias_ausencia` en ausencias y confirmar placeholder `"1"`.

- [x] **Archivo:** `resources/views/detalles_vacaciones.blade.php` (L122), `resources/views/editar_empleado.blade.php` (L566), `resources/views/editar_familiar.blade.php` (L208), `resources/views/registrar_empleado.blade.php` (L45, L65, L99, L148, L224), `resources/views/registrar_familiar.blade.php` (L124, L140, L150, L160, L170, L254, L267, L314), `resources/views/registro_ausencia.blade.php` (L211, L267, L276), `resources/views/registro_vacaciones.blade.php` (L493), `resources/views/roles_permisos.blade.php` (L197), `resources/views/usuarios.blade.php` (L163, L288), `resources/views/components/templates/form_discapacidad.blade.php` (L18), `resources/js/utils/reglasFamiliar.js` (L86), `resources/js/registro_ausencia.js` (L164)  
  **Acción:** Eliminar todos los prefijos `"Ej."`, `"Ej:"` o `"ejemplo"` y sustituir por placeholders descriptivos limpios (ej.: `"Número de cédula"`, `"Primer nombre"`, `"Primer apellido"`, `"Edad"`, `"Dirección de habitación"`, `"Número de carnet CONAPDIS"`, `"Motivo del permiso"`, `"Nombre del médico tratante"`, `"Diagnóstico o descripción"`, `"Motivo de la suspensión"`, `"Nombre del rol"`, `"Nombre de usuario"`, `"Número de extensión"`, `"Observación de la prórroga"`).  
  **Verificación:** Buscar `(Ej\.|Ej:|ejemplo)` (case-insensitive) en `resources/views/` y `resources/js/` y confirmar `0` coincidencias.

---

### 1.2 Selects Unificados, Dropdowns Negros en Tablas y Componente Global "Refrescar"

#### A. Unificación de Todos los `<select>` al Estilo de Editar Empleado (Barra Negra)
- [x] **Archivo:** `resources/views/components/select.blade.php` (L35-51)  
  **Acción:** Restaurar fondo limpio `bg-white` en `.custom-select-trigger` (L38), eliminar el comentario obsoleto `bg-slate-50` y espacios dobles, y eliminar `z-50` redundante en `.custom-select-dropdown` (L50). Confirmar que mantiene el estilo de `editar_empleado.blade.php` (`border border-slate-300 rounded-lg hover:border-zinc-400 focus:border-black focus:ring-2 focus:ring-black focus:ring-offset-2`).  
  **Verificación:** Comprobar en `editar_empleado.blade.php` y en un modal que el disparador tiene fondo blanco, borde sutil y anillo negro al enfocar.

- [x] **Archivo:** `resources/views/registro_ausencia.blade.php` (L114-120) y `resources/js/registro_ausencia.js`  
  **Acción:** Reemplazar el `<select id="familia_id">` nativo por `@component('components.select', ['id' => 'familia_id', 'name' => 'familia_id', 'label' => 'Familiar vinculado', 'placeholder' => 'Seleccionar familiar...', 'search' => true, 'options' => []]) @endcomponent`. En `registro_ausencia.js`, poblar sus opciones mediante `actualizarOpcionesSelect('#familia_id', opciones)` en vez de manipular `innerHTML` del `<select>` directamente.  
  **Verificación:** Seleccionar un empleado con familiares en `registro_ausencia.blade.php` y confirmar que `#familia_id` renderiza con el componente personalizado de barra negra y buscador.

- [x] **Archivo:** `resources/js/components/select/selectPersonalizado.js` (L480-520)  
  **Acción:** Verificar que `crearMarkupSelectPersonalizado()` y `crearMarkupSelectLongitud()` compartan exactamente las mismas clases de foco negro (`focus:border-black focus:ring-2 focus:ring-black focus:ring-offset-2`) y sin clases muertas (`z-50`).  
  **Verificación:** Inspeccionar selects generados dinámicamente en `tabla_maestra`, `modalDiscapacidad` y selector de longitud de DataTables; confirmar apariencia idéntica.

#### B. Conversión de Acciones de TODAS las Tablas a Dropdown Negro Unificado
- [x] **Archivo:** `resources/js/components/dropdown/crearDropdownAcciones.js`  
  **Acción:** Verificar comentarios JSDoc y confirmar que la variante por defecto sea `'zinc'` (botón negro `bg-zinc-900 text-white hover:bg-zinc-800`), que soporte ítems `disabled`, enlaces `href`, e iconos Lucide, y que su menú popover nunca quede recortado dentro de tablas con `overflow-x-auto`.  
  **Verificación:** Abrir un dropdown en la última fila de una tabla y confirmar que se posiciona en Top Layer sin recortarse.

- [x] **Archivo:** `resources/js/templates/tabla_beneficios.js`  
  **Acción:** Reemplazar `crearGrupoBotones` por `crearDropdownAcciones` (dropdown negro) con opciones: `Ver` (`mostrar`), `Editar` (`editar`) y condicional `Aprobar` (`aprobar`, si `estatus === 'Pendiente'`). Documentar con JSDoc.  
  **Verificación:** Cargar `/beneficios`, abrir el dropdown negro en una fila Pendiente y otra Aprobada, y probar las 3 acciones.

- [x] **Archivo:** `resources/js/templates/tabla_ausencias.js`  
  **Acción:** Reemplazar `crearGrupoBotones` por `crearDropdownAcciones` (dropdown negro) con opciones: `Ver` (`mostrar`), `Editar` (`editar`) y preparar espacio para `Historial` (`historial`, que se conectará en Fase 4).  
  **Verificación:** Cargar `/ausencia` y comprobar el dropdown negro con Ver y Editar operativos.

- [x] **Archivo:** `resources/js/templates/tabla_vacaciones.js`  
  **Acción:** Reemplazar `crearGrupoBotones` por `crearDropdownAcciones` (dropdown negro) con las 5 opciones exactas: `Ver` (`mostrar`), `Editar` (`editar`), `Aprobar (Gerencia)` (`aprobar-gerencia`), `Aprobar (Recursos Humanos)` (`aprobar-rrhh`) y `Suspender` (`suspender`), respetando deshabilitado según estatus actual.  
  **Verificación:** Cargar `/vacaciones` y probar las 5 opciones desde el dropdown negro.

- [x] **Archivo:** `resources/js/templates/tabla_catalogo.js`  
  **Acción:** Reemplazar `crearGrupoBotones` por `crearDropdownAcciones` (dropdown negro) con `Editar` (`editar`) y `Eliminar` / `Activar` / `Desactivar` según `tieneActivo` y estado del registro.  
  **Verificación:** Cargar `/tablasmaestras`, abrir dropdown negro en una tabla con `activo` y otra sin `activo`, y probar Editar y Activar/Desactivar.

- [x] **Archivo:** `resources/js/templates/tabla_roles.js`  
  **Acción:** Reemplazar `crearGrupoBotones` por `crearDropdownAcciones` (dropdown negro) con `Permisos` (`configurar-permisos`) y `Editar` (`editar`).  
  **Verificación:** Cargar `/roles-permisos` y ejecutar ambas acciones desde el dropdown negro.

- [x] **Archivo:** `resources/js/templates/tabla_usuarios.js`  
  **Acción:** Reemplazar `crearGrupoBotones` por `crearDropdownAcciones` (dropdown negro) con `Permisos` (`permisos`), `Editar` (`editar`) y `Desactivar` / `Activar` (`desactivar` / `activar`).  
  **Verificación:** Cargar `/usuarios` y probar las 3 acciones desde el dropdown negro.

- [x] **Archivo:** `resources/js/templates/tabla_empleados.js` (L85) y `resources/js/templates/tabla_familiares.js` (L48)  
  **Acción:** Eliminar las funciones legadas no usadas `renderAcciones` que aún importaban `crearGrupoBotones`, y verificar que `tabla_empleados.js` use dropdown negro en todas las filas (evaluar consistencia de variante negra también en estatus pendiente si aplica).  
  **Verificación:** Confirmar que no existen imports muertos de `crearGrupoBotones` en estos dos archivos.

#### C. Componente Global "Refrescar" en TODAS las Tablas (Vistas Principales y Modales)
- [x] **Archivo (Nuevo):** `resources/views/components/boton_refrescar_tabla.blade.php`  
  **Acción:** Crear componente Blade reutilizable para el botón **Refrescar** (recibe `id`, `tablaId`, `titulo` opcional) con estilo institucional (`inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-700 hover:bg-slate-100 hover:text-zinc-900 transition cursor-pointer`, icono `refresh-cw` con animación `animate-spin` durante la recarga y texto `Refrescar`).  
  **Verificación:** Incluir el componente en `contenedor_tabla.blade.php` y comprobar su renderizado limpio.

- [x] **Archivo:** `resources/views/components/contenedor_tabla.blade.php`  
  **Acción:** Integrar opcionalmente el componente `components.boton_refrescar_tabla` en la cabecera de toda tabla (activado por defecto con `$mostrarRefrescar = true`, `$idRefrescar` derivado del `$tablaId` o explícito) junto al slot `acciones`.  
  **Verificación:** Comprobar que todas las vistas que usan `@component('components.contenedor_tabla')` muestran automáticamente el botón **Refrescar** alineado en la cabecera.

- [x] **Archivo (Nuevo):** `resources/js/utils/refrescarTabla.js`  
  **Acción:** Crear utilitario DRY `vincularBotonRefrescarTabla({ boton, tabla, filtros, alLimpiar, recargar })` con JSDoc completo que:  
  1. Limpia el buscador global de DataTables (`instancia.search('')`) y filtros por columna (`instancia.columns().search('')`).  
  2. Restablece todos los controles registrados en `filtros` (inputs de texto/fecha, instancias Flatpickr, checkboxes/pills y `selectPersonalizado` vía `reiniciarSelectPersonalizado()`).  
  3. Ejecuta el callback `alLimpiar()` si el módulo mantiene estado local (ej. pills de tipo de ausencia).  
  4. Anima el icono `refresh-cw` mientras ejecuta `recargar()` (o `tabla.recargar()`), regresando la tabla a página 1 sin recargar la página completa.  
  **Verificación:** Probar el helper con filtros activos y búsqueda escrita; al pulsar Refrescar, todos los filtros vuelven a su valor inicial y la tabla muestra los datos completos en la página 1.

- [x] **Archivo:** `resources/js/registros_empleados.js`, `resources/js/registros_familiares.js`, `resources/js/registro_beneficios.js`, `resources/js/precarga_beneficios.js`, `resources/js/registro_vacaciones.js`, `resources/js/detalles_vacaciones.js`, `resources/js/precarga_vacaciones.js`, `resources/js/registro_ausencia.js`, `resources/js/registro_asistencia.js`, `resources/js/ficha_tecnica.js`, `resources/js/catalogo.js`, `resources/js/roles_permisos.js`, `resources/js/usuarios.js`  
  **Acción:** Conectar `vincularBotonRefrescarTabla(...)` en los 13 módulos existentes con sus respectivos mapas de filtros y método de recarga.  
  **Verificación:** En cada una de las 13 vistas, aplicar al menos un filtro + búsqueda, pulsar **Refrescar** y confirmar que los filtros se limpian y la tabla se restablece sin recargar el navegador.

- [x] **Archivo:** `resources/views/components/templates/modal_tabla_familiares.blade.php`, `resources/js/components/modal/abrirModalFamiliaresEmpleado.js`, `resources/views/detalles_vacaciones.blade.php` (modal historial) y `resources/js/detalles_vacaciones.js`  
  **Acción:** Agregar el botón **Refrescar** (`components.boton_refrescar_tabla`) también en las tablas embebidas dentro de modales (tabla de familiares del empleado y tabla de historial individual de vacaciones) conectado a `vincularBotonRefrescarTabla` para recargar sus datos por AJAX sin cerrar el modal.  
  **Verificación:** Abrir ambos modales, pulsar **Refrescar** y confirmar que vuelven a consultar su endpoint y repintan la tabla.

---

### 1.3 Saneamiento Global DRY/SOLID Backend y Navegación (Base para Fases 2–6)

- [x] **Archivo:** `app/Services/CatalogosService.php`  
  **Acción:** Agregar método público documentado `formatearCedula(?string $nacionalidad, int|string|null $cedula): string` y reemplazar las 14+ ocurrencias duplicadas en `AsistenciaService`, `BeneficiosService`, `CatalogosService`, `DashboardService`, `ElegibilidadBeneficiosService`, `ExploradorArchivosService`, `UsuariosService` y `VacacionesService`.  
  **Verificación:** Ejecutar `composer check` y confirmar que todas las cédulas se renderizan en formato `V-12345678`.

- [x] **Archivo:** `app/Controller/BaseController.php` y `app/Controller/SesionController.php`  
  **Acción:** Agregar parámetro opcional `array $extra = []` en `BaseController::jsonOk(...)` y nuevo método protegido `responderDataTable(callable $resolver, string $mensajeError): void` con PHPDoc. Hacer que `SesionController` extienda `BaseController` y reemplace sus llamadas directas a `$this->app->json(...)`.  
  **Verificación:** Probar login/logout y los endpoints DataTable de Empleados, Familiares, Ficha Técnica y Beneficios; ejecutar `composer check`.

- [x] **Archivo:** `resources/views/layouts/menu_lateral.blade.php` (L126-149, L246-268) y `resources/js/menuLateral.js` (L10-21)  
  **Acción:** Corregir los bugs de navegación detectados en Fase 0:  
  1. En `data-menu="tablasmaestras"`: cambiar texto del botón de `"Usuarios"` a `"Tablas Maestras"` y corregir enlace de `/asistencia` a `/tablasmaestras`.  
  2. En `data-menu="asistencias"`: cambiar texto del botón de `"Usuarios"` a `"Asistencias"`.  
  3. En `menuLateral.js`: agregar `{ label: 'Detalles generales', url: '/vacaciones/detalles' }` en `menusData.vacaciones`.  
  **Verificación:** Navegar con el menú lateral expandido y colapsado (burbujas flotantes) y comprobar que todas las etiquetas y rutas corresponden a sus módulos.

---

## FASE 2: MÓDULO DE BENEFICIOS (`registro_beneficios.blade.php` Y `precarga_beneficios.blade.php`)

### 2.1 Base de Datos, Modelo y Tabla Maestra (`destinatario`: `empleado` | `familiar` | `ambos`)

- [x] **Archivo (Nuevo):** `migrations/20261202100000_alter_tipo_beneficios_destinatario.pgsql.sql`  
  **Acción:** Crear migración PostgreSQL idempotente que agregue `destinatario VARCHAR(20) NOT NULL DEFAULT 'ambos'`, restricción `CHECK (destinatario IN ('empleado', 'familiar', 'ambos'))` e índice `idx_tipo_beneficios_destinatario`, y ejecute `UPDATE` para clasificar los 37 beneficios actuales según `reglas.md` (`ambos`: `19, 20, 21, 32` incluyendo Fiesta de Fin de Año `#32`; `familiar`: `24..31`; `empleado`: `1..18, 22, 23, 33..37`).  
  **Verificación:** Ejecutar `php runway migrate` y consultar `SELECT tpbeneficio_id, tipo_beneficio, destinatario FROM tipo_beneficios ORDER BY tpbeneficio_id;` verificando los 37 valores correctos.

- [x] **Archivo:** `app/Model/Beneficios/TipoBeneficiosModel.php`  
  **Acción:** Declarar constantes `DESTINATARIO_EMPLEADO = 'empleado'`, `DESTINATARIO_FAMILIAR = 'familiar'`, `DESTINATARIO_AMBOS = 'ambos'` y `DESTINATARIOS_VALIDOS`. Agregar `'destinatario'` a `$fillable`, `$casts` (`'string'`) y PHPDoc. Agregar método `esAplicableA(string $tipoDestinatario): bool` documentado.  
  **Verificación:** Ejecutar `composer analyse` y confirmar cero errores de PHPStan en `TipoBeneficiosModel`.

- [x] **Archivo:** `app/Model/Beneficios/DetalleBeneficioModel.php`  
  **Acción:** Agregar método estático documentado `etiquetaEstatus(int $codigo): string` y reemplazar las duplicaciones en `BeneficiosService.php:353-357` y `ElegibilidadBeneficiosService.php:704-708`.  
  **Verificación:** Ejecutar `composer check`.

- [x] **Archivo:** `app/Services/TablasMaestrasService.php` (L267-406)  
  **Acción:** En `construirPayload()` agregar manejo para `$tipo === 'tipo_beneficios'` validando que `destinatario` pertenezca a `TipoBeneficiosModel::DESTINATARIOS_VALIDOS` (con mensaje claro en caso contrario). Incluir `destinatario` en el listado devuelto para `tipo_beneficios`.  
  **Verificación:** Crear y editar un registro de prueba en `tipo_beneficios` vía `/api/tablasmaestras/tipo_beneficios` y verificar persistencia de `destinatario`.

- [x] **Archivo:** `resources/js/templates/tabla_catalogo.js` (L175-183, L330)  
  **Acción:** Agregar el campo `destinatario` (`tipo: 'select'`, requerido, opciones `{ empleado: 'Solo Empleados', familiar: 'Solo Familiares', ambos: 'Ambos (Empleado y Familiar)' }`) en la configuración de `tipo_beneficios`, y renderizar su etiqueta legible con badge en `construirColumnasCatalogo()`.  
  **Verificación:** Abrir `/tablasmaestras`, seleccionar `Tipos de Beneficio`, verificar columna `Destinatario` y probar el select de destinatario al crear/editar.

- [x] **Archivo:** `app/Services/CatalogosService.php` y `app/Services/BeneficiosService.php`  
  **Acción:**  
  1. En `CatalogosService`: agregar `tiposBeneficioConDestinatario(): array` (retorna `tpbeneficio_id`, `tipo_beneficio`, `destinatario`).  
  2. En `BeneficiosService`: incluir `destinatario` (leído desde BD `tipo_beneficios`) dentro de `obtenerReglasParaCliente()`, validar compatibilidad de `destinatario` en `registrar()`, `actualizar()`, `generarCargaMasiva()` y `agregarAPrecarga()`, y unificar la subconsulta LATERAL duplicada entre `construirConsultaBeneficios()` y `listarPrecarga()`, usando `ejecutarEnLotesDe500()` en `aprobarPrecarga()`.  
  **Verificación:** Intentar asignar un beneficio exclusivo de `familiar` a un `empleado` (y viceversa) vía API y confirmar rechazo controlado `422`; asignar `#32 Fiesta de Fin de Año` (`ambos`) a ambos tipos y confirmar éxito.

---

### 2.2 Filtros Avanzados en `registro_beneficios.blade.php`

- [x] **Archivo:** `app/Controller/RegistroBeneficiosController.php` (`render`, L41-53)  
  **Acción:** Pasar `tipos_parentesco` (`$this->catalogos->tiposParentesco()`) y `tipos_beneficio_meta` (`$this->catalogos->tiposBeneficioConDestinatario()`) a la vista `registro_beneficios.blade.php`.  
  **Verificación:** Inspeccionar el HTML renderizado de `/beneficios` y confirmar que ambos conjuntos de datos llegan sin errores.

- [x] **Archivo:** `app/Services/BeneficiosService.php` (`listarDatatable` L182-231 y `construirConsultaBeneficios` L281-318)  
  **Acción:**  
  1. Seleccionar `fam.parentesco_id` en el `LATERAL` de `fam_info`.  
  2. Agregar soporte de filtros en `listarDatatable()`:  
     - `parentesco_id`: si es `'titular'`, filtrar `whereNotNull('emp_info.empleado_id')`; si es entero `> 0`, filtrar `where('fam_info.parentesco_id', $parentescoId)`.  
     - `beneficio_id`: ya soportado, verificar integración con `$huboFiltro`.  
     - `fecha_inicio`: `whereDate('detalle_beneficio.fecha_solicitud', '>=', $fechaInicio)`.  
     - `fecha_fin`: `whereDate('detalle_beneficio.fecha_solicitud', '<=', $fechaFin)`.  
  **Verificación:** Probar `POST /api/beneficios/datatable` combinando `parentesco_id`, `beneficio_id`, `fecha_inicio` y `fecha_fin` y verificar `recordsFiltered` exacto.

- [x] **Archivo:** `resources/js/utils/filtrosTabla.js`  
  **Acción:** Agregar en `DESCRIPTORES_FILTROS` los descriptores globales `fechaInicio` (`parametro: 'fecha_inicio'`), `fechaFin` (`parametro: 'fecha_fin'`) y `parentescoBeneficio` (`parametro: 'parentesco_id'`, aceptando `'titular'` o ID numérico) con comentarios JSDoc.  
  **Verificación:** Confirmar que `leerFiltros(...)` emite `fecha_inicio`, `fecha_fin` y `parentesco_id` limpios cuando tienen valor y los omite cuando están vacíos o en `'todos'`.

- [x] **Archivo:** `resources/views/registro_beneficios.blade.php` (L288-304)  
  **Acción:** Ampliar la barra de filtros sobre `#tabla-beneficios` (grid responsivo Bento) agregando:  
  1. `#filtro-parentesco-beneficio` (`components.select` con `todos` = Todos, `titular` = Empleado Titular, más `$tipos_parentesco`).  
  2. `#filtro-tipo-beneficio` (`components.select` con buscador y `$tipos_beneficio`).  
  3. `#filtro-fecha-inicio-beneficio` y `#filtro-fecha-fin-beneficio` (componentes de fecha doble formato con placeholder `"Fecha"`).  
  4. Mantener `#filtro-estatus-beneficio` y el botón **Refrescar** de la Fase 1.  
  **Verificación:** Abrir `/beneficios` y verificar que los 5 filtros se ven alineados, con estilo de barra negra en selects y placeholder `"Fecha"` en calendarios.

- [x] **Archivo:** `resources/js/registro_beneficios.js`  
  **Acción:** Inicializar los calendarios `#filtro-fecha-inicio-beneficio` y `#filtro-fecha-fin-beneficio` con `inicializarRangoFechasDobleFormato(...)`, cablear los eventos `change` de los 5 filtros a `tabla.recargar()`, incluirlos en `obtenerFiltros` y en `vincularBotonRefrescarTabla(...)`, y extraer la constante `ESTATUS_BENEFICIO_OPCIONES` para eliminar las 3 duplicaciones inline.  
  **Verificación:** Filtrar por Parentesco, Tipo de beneficio, Fecha inicio/fin y Estatus, y luego pulsar **Refrescar** para comprobar retorno al estado inicial.

---

### 2.3 Validación Dinámica de Destinatario y Beneficios (Formulario, Carga Masiva y Precarga)

- [x] **Archivo (Nuevo):** `resources/js/utils/filtroBeneficiosDestinatario.js`  
  **Acción:** Crear helper DRY `filtrarOpcionesBeneficiosPorDestinatario(catalogoBeneficios, destinatario)` con JSDoc que filtre la lista de beneficios según `destinatario` (`'empleado'` → incluye `empleado` y `ambos`; `'familiar'` → incluye `familiar` y `ambos`) y actualice un `selectPersonalizado` mediante `actualizarOpcionesSelect(...)`.  
  **Verificación:** Probar en consola que para `'empleado'` incluye Fiesta de Fin de Año (`#32`, `ambos`) y excluye `#24..#31` (`familiar`); para `'familiar'` incluye `#32` y excluye `#1..#18`.

- [x] **Archivo:** `resources/js/registro_beneficios.js` (Formulario **Asignar Beneficio**)  
  **Acción:** Al iniciar la página (modo empleado por defecto) y cada vez que cambie el checkbox `#es_familiar`, invocar `filtrarOpcionesBeneficiosPorDestinatario(...)` sobre `#beneficio_id` para mostrar solo los beneficios aplicables al destinatario actual (si el beneficio previamente seleccionado ya no aplica, limpiarlo y ocultar `#panel-regla-beneficio`).  
  **Verificación:** Alternar `#es_familiar` en `/beneficios` y confirmar que `#beneficio_id` muestra solo beneficios de empleado+ambos cuando está desmarcado, y solo familiar+ambos (incluyendo Fiesta de Fin de Año) cuando está marcado.

- [x] **Archivo:** `resources/views/registro_beneficios.blade.php` (Modal `#modal-carga-masiva-beneficio`, L336-385)  
  **Acción:**  
  1. Reordenar los campos del modal para que el usuario seleccione **primero el destinatario** (`Empleado` o `Familiar`) y **debajo** aparezca el selector `#masivo_beneficio_id` (inicialmente deshabilitado hasta elegir destinatario, o cargado dinámicamente al elegir).  
  2. Configurar botones del modal: `textoConfirmar => 'Asignar beneficio'`, `varianteConfirmar => 'green'`, `textoCancelar => 'Cancelar'` (rojo por defecto).  
  **Verificación:** Abrir el modal "Carga masiva" y comprobar el orden visual (1. Destinatario → 2. Beneficio) y colores verde/rojo de botones.

- [x] **Archivo:** `resources/js/registro_beneficios.js` (Lógica de `#modal-carga-masiva-beneficio`, L469-528)  
  **Acción:** Al seleccionar `Empleado` o `Familiar` en el modal de carga masiva, habilitar `#masivo_beneficio_id` y poblarlo dinámicamente usando `filtrarOpcionesBeneficiosPorDestinatario(...)` (incluyendo los de ámbito `ambos` como Fiesta de Fin de Año). Asegurar que el reset automático del modal deje el select limpio y deshabilitado al reabrir.  
  **Verificación:** Abrir Carga masiva, marcar Familiar, confirmar que solo aparecen beneficios de familiar + mixtos (Fiesta de Fin de Año); cambiar a Empleado y confirmar actualización inmediata; cerrar y reabrir verificando reset completo.

- [x] **Archivo:** `app/Controller/RegistroBeneficiosController.php` (`renderPrecarga`, `buscarPersonasParaSelect`) y `resources/views/precarga_beneficios.blade.php` (Modal `#modal-agregar-persona-precarga`, L182-218)  
  **Acción:**  
  1. Pasar `tipos_beneficio_meta` (`tiposBeneficioConDestinatario()`) a `precarga_beneficios.blade.php`.  
  2. Asegurar que `/api/select/personas` incluya `tipo_persona` (`'empleado'` o `'familiar'`) en cada opción devuelta.  
  3. En `#modal-agregar-persona-precarga`, cambiar `textoConfirmar => 'Asignar beneficio'`, `varianteConfirmar => 'green'`, `textoCancelar => 'Cancelar'` (rojo).  
  **Verificación:** Abrir `/beneficios/precarga` → "Agregar persona" y verificar botones "Asignar beneficio" (verde) y "Cancelar" (rojo).

- [x] **Archivo:** `resources/js/precarga_beneficios.js` y `resources/js/utils/gestorPrecarga.js`  
  **Acción:** Al seleccionar una persona en `#precarga_persona_id`, detectar si es `empleado` o `familiar` y filtrar dinámicamente `#precarga_beneficio_id` usando `filtrarOpcionesBeneficiosPorDestinatario(...)` (mostrando también los mixtos `ambos`).  
  **Verificación:** Seleccionar un empleado y luego un familiar en "Agregar persona" y comprobar que la lista de beneficios se actualiza automáticamente en cada caso.

---

## FASE 3: MÓDULO DE VACACIONES (`registro_vacaciones.blade.php` Y `detalles_vacaciones.blade.php`)

### 3.1 Dropdown "Colectivas / Semana Santa" y Modal de Semana Santa

- [x] **Archivo (Nuevo):** `migrations/20261202110000_vacaciones_semana_santa_soporte.pgsql.sql`  
  **Acción:** Crear migración PostgreSQL idempotente que:  
  1. Agregue `es_semana_santa BOOLEAN NOT NULL DEFAULT FALSE` a `public.periodo_vacaciones`.  
  2. Cree índice parcial `idx_periodo_vacaciones_semana_santa_anio (periodo, estado_vacaciones) WHERE es_semana_santa = TRUE`.  
  3. Cree índice parcial `idx_periodo_vacaciones_abiertas (estado_vacaciones) WHERE estado_vacaciones = 'Abiertas'` para acelerar el chequeo inteligente de Fase 3.3.  
  **Verificación:** Ejecutar `php runway migrate` y comprobar las nuevas columnas e índices en `periodo_vacaciones`.

- [x] **Archivo:** `app/Model/Vacaciones/PeriodoVacacionesModel.php`  
  **Acción:** Agregar `'es_semana_santa'` a `$fillable`, `$casts` (`'boolean'`) y PHPDoc; agregar constante `ESTADO_TERMINADAS = 'Terminadas'`.  
  **Verificación:** Ejecutar `composer analyse`.

- [x] **Archivo:** `app/Services/VacacionesService.php`  
  **Acción:**  
  1. Extraer helper privado `reintegrarDiasADetalles(int $solicitudId, int $diasPorDevolver): void` para eliminar el bucle LIFO duplicado entre `procesarCambioEstatus()` y `actualizarSolicitud()`.  
  2. Agregar constantes `DIAS_SEMANA_SANTA_MIN = 1`, `DIAS_SEMANA_SANTA_MAX = 3`, `DIAS_SEMANA_SANTA_DEFAULT = 3`.  
  3. Crear método `resumenSemanaSantaAnio(?int $anio = null): array` que retorne `anio`, `total_elegibles` (trabajadores activos elegibles con saldo disponible), `ya_generada_anio` (`PeriodoVacacionesModel::where('periodo', $anio)->where('es_semana_santa', true)->exists()`), `dias_defecto: 3`.  
  4. Crear método `generarSemanaSanta(int $dias = 3, ?int $anio = null): array` que valide `1 <= $dias <= 3`, bloquee con `409` si ya fue cargada en `$anio` (regla 1 vez al año idéntica a Colectivas), y dentro de transacción registre el descuento de `$dias` en el período vacacional correspondiente de cada trabajador elegible marcando `es_semana_santa = true`.  
  **Verificación:** Probar vía test unitario/API que acepta `1`, `2` o `3` días, rechaza `0` o `4` días (`422`), y bloquea un segundo intento en el mismo año (`409`).

- [x] **Archivo:** `app/Controller/RegistroVacacionesController.php` y `app/router/api.php`  
  **Acción:**  
  1. En `RegistroVacacionesController`: agregar `infoSemanaSanta(): void` y `generarSemanaSanta(): void` con PHPDoc; además extraer `validarRangoFechas()` y reusar `normalizarIdsExcluidos()` para eliminar duplicaciones detectadas en Fase 0.  
  2. En `app/router/api.php`: registrar `GET /api/vacaciones/semana-santa/info` y `POST /api/vacaciones/semana-santa/generar`.  
  **Verificación:** Consultar `GET /api/vacaciones/semana-santa/info` y verificar respuesta JSON `{ ok: true, data: { anio, total_elegibles, ya_generada_anio, dias_defecto: 3 } }`.

- [x] **Archivo:** `resources/views/registro_vacaciones.blade.php` (L245-252 y modales)  
  **Acción:**  
  1. Reemplazar el botón `#btn-vacaciones-colectivas` por un **dropdown** (`Colectivas` con chevron) que despliegue 2 opciones: **Colectivas** (`#opcion-vacaciones-colectivas`) y **Semana Santa** (`#opcion-vacaciones-semana-santa`).  
  2. Agregar modal `#modal-vacaciones-semana-santa` (usando `components.modal`, Cancelar rojo, Confirmar verde `"Cargar Semana Santa"`) que muestre: **Trabajadores elegibles** (`#semana-santa-total-elegibles`), **Período anual** (`#semana-santa-anio`), alerta de bloqueo si ya se cargó este año (`#semana-santa-alerta-bloqueo`), e input numérico `#semana_santa_dias` (`min="1"`, `max="3"`, `value="3"`, `placeholder="1"`).  
  **Verificación:** Abrir `/vacaciones`, desplegar el dropdown y verificar apertura independiente de Colectivas y Semana Santa con los 3 datos visibles.

- [x] **Archivo:** `resources/js/registro_vacaciones.js`  
  **Acción:**  
  1. Extraer helper `refrescarTablaYSaldo()` eliminando las 3 repeticiones de `Promise.all(...)`.  
  2. Implementar apertura del dropdown Colectivas/Semana Santa (cierre al hacer clic fuera o con Escape).  
  3. Implementar flujo de `#modal-vacaciones-semana-santa`: consultar `GET /api/vacaciones/semana-santa/info`, pintar elegibles y período anual, bloquear botón confirmar si `ya_generada_anio === true`, validar rango `1..3` y enviar `POST /api/vacaciones/semana-santa/generar`.  
  **Verificación:** Ejecutar la carga de Semana Santa con `3` días, confirmar actualización de saldos/tabla y comprobar que al reabrir el modal muestra la alerta de bloqueo anual.

---

### 3.2 Filtros en `registro_vacaciones.blade.php` (Fecha Inicio, Fecha Fin y Estatus)

- [x] **Archivo:** `app/Services/VacacionesService.php` (`listarSolicitudesVacaciones`, L274-297) y `app/Controller/RegistroVacacionesController.php` (`listar`)  
  **Acción:** Aceptar parámetros opcionales `fecha_inicio`, `fecha_fin` y `estatus` en `GET /api/vacaciones` y aplicar filtros SQL sobre `solicitud_vacaciones.fecha_inicio`, `solicitud_vacaciones.fecha_final` y `estatus`.  
  **Verificación:** Consultar `GET /api/vacaciones?fecha_inicio=2026-01-01&fecha_fin=2026-12-31&estatus=2` y confirmar filtrado preciso.

- [x] **Archivo:** `resources/views/registro_vacaciones.blade.php` (L264-284) y `resources/js/registro_vacaciones.js`  
  **Acción:** Agregar los campos de fecha `#filtro-vac-fecha-inicio` y `#filtro-vac-fecha-fin` (placeholder `"Fecha"`) junto a `#filtro-estatus-vacaciones`. Inicializarlos con `inicializarRangoFechasDobleFormato(...)`, enviar los filtros al recargar `GET /api/vacaciones` y vincularlos a `vincularBotonRefrescarTabla(...)`.  
  **Verificación:** Filtrar por rango de fechas + estatus en `/vacaciones` y pulsar **Refrescar** para comprobar limpieza total.

---

### 3.3 `detalles_vacaciones.blade.php`: Filtros, Actualización Inteligente de Estatus y "Historial Individual"

- [x] **Archivo:** `app/Services/VacacionesService.php` (`sincronizarVacacionesTerminadas`, `listarDetallesGenerales`, `historialIndividualEmpleado`)  
  **Acción:**  
  1. Crear método `sincronizarVacacionesTerminadas(): int` con optimización estricta:  
     - **Paso 1 (consulta liviana):** Verificar con `exists()` si existen registros con `estado_vacaciones = 'Abiertas'` (en `periodo_vacaciones` vinculados a solicitudes vencidas) o solicitudes aprobadas (`estatus IN (2, 4)`) con `fecha_final < CURRENT_DATE`.  
     - **Paso 2 (salida temprana):** Si `exists()` retorna `false`, retornar `0` inmediatamente **sin ejecutar ningún `UPDATE`**.  
     - **Paso 3 (actualización única):** Solo si existen, ejecutar un único `UPDATE` masivo marcándolos como `'Terminadas'`.  
  2. En `listarDetallesGenerales()` (L1256-1283): seleccionar `dependencias.dependencia`, `empleados.cargo_id`, `empleados.departamento_id`, `empleados.dependencia_id` y `periodo_vacaciones.es_semana_santa`; aceptar filtros `modalidad` (`individual` | `colectiva` | `semana_santa`), `cargo_id`, `departamento_id`, `dependencia_id`.  
  3. En `historialIndividualEmpleado()` (L1376-1425): incluir además del listado de `periodo_vacaciones`, el historial completo de `solicitud_vacaciones` del trabajador (fechas inicio/fin, días solicitados, estatus, reposos vinculados).  
  **Verificación:** Comprobar en logs/tests que cuando no hay registros `'Abiertas'` vencidos no se ejecuta ningún `UPDATE`, y cuando sí hay, pasan a `'Terminadas'` automáticamente.

- [x] **Archivo:** `app/Controller/DetallesVacacionesController.php`  
  **Acción:** Inyectar `CatalogosService` vía constructor (DI) para pasar `cargos`, `departamentos` y `dependencias` a `detalles_vacaciones.blade.php`. Invocar `$this->vacacionesService->sincronizarVacacionesTerminadas()` antes de consultar en `listar()` y pasar los nuevos filtros (`modalidad`, `cargo_id`, `departamento_id`, `dependencia_id`).  
  **Verificación:** Cargar `/vacaciones/detalles` y `GET /api/vacaciones/detalles` verificando que llegan los 3 catálogos y los nuevos filtros responden correctamente.

- [x] **Archivo:** `resources/js/components/badge/crearBadgeEstatus.js` (L34-37)  
  **Acción:** Cambiar el mapeo de `'terminad'` (`Terminadas` / `Terminada`) para que devuelva la variante `'red'` (rojo) en lugar de `'marca'`, manteniendo `'Abiertas'` en `'green'` (verde).  
  **Verificación:** Renderizar filas con estatus `'Abiertas'` y `'Terminadas'` y comprobar badge verde para Abiertas y rojo para Terminadas.

- [x] **Archivo:** `resources/views/detalles_vacaciones.blade.php` (L93-136) y `resources/js/detalles_vacaciones.js`  
  **Acción:**  
  1. Cambiar el botón `#btn-abrir-historial-vacaciones`: texto `"Ver"` → `"Historial Individual"` e icono `eye` → `history`.  
  2. Agregar filtros en la barra superior: `#filtro-modalidad-vacaciones` (`Todos`, `Individual`, `Colectiva`, `Semana Santa`), `#filtro-cargo-vacaciones`, `#filtro-departamento-vacaciones` y `#filtro-dependencia-vacaciones` (todos con `components.select`).  
  3. En `detalles_vacaciones.js`, cablear los 4 nuevos filtros al endpoint y a `vincularBotonRefrescarTabla(...)`, y actualizar el renderizado del modal `#modal-historial-empleado-vacaciones` para mostrar tanto períodos como solicitudes completas del trabajador.  
  **Verificación:** Probar los 4 filtros, pulsar "Historial Individual", seleccionar un trabajador y comprobar que se listan todos sus períodos y solicitudes históricas.

---

## FASE 4: MÓDULO DE AUSENCIAS (`registro_ausencia.blade.php` Y NUEVA VISTA DETALLE DE AUSENCIAS)

### 4.1 Filtros por Fecha, Extensión con `fecha_inicio` + `fecha_fin`, Tabla de Vigentes e Historial Editable

- [x] **Archivo:** `app/Model/Asistencia/AusenciaJustificadaModel.php`  
  **Acción:** Agregar relación `familiar(): BelongsTo` apuntando a `FamiliaresModel` (`familia_id`), documentada con PHPDoc.  
  **Verificación:** Ejecutar `composer analyse`.

- [x] **Archivo:** `app/Services/AusenciasRepososService.php`  
  **Acción:** Refactorizar aplicando SRP/DRY:  
  1. Extraer helper `formatearFechaIso(mixed $fecha): string` eliminando duplicaciones.  
  2. Mover la lógica de listado y consulta de detalle desde `RegistroAusenciaController` (`listar`, `show`) hacia `AusenciasRepososService`:  
     - `listarVigentesPorTrabajador(array $filtros)`: consulta directa sobre `ausencia_justificada` (sin depender de `vw_ausencias_justificadas` en texto `DD-MM-YYYY` ni del `INNER JOIN` de `vw_detalle_reposos`), aplicando `DISTINCT ON (aj.empleado_id)` ordenado por `aj.empleado_id, aj.fecha_fin DESC, aj.ausencia_id DESC` para devolver **únicamente el registro más actual por trabajador** (incluyendo total de registros históricos `total_historial`, `fecha_inicio_iso`, `fecha_fin_iso`, y datos del familiar si existe), filtrable por `tipo_ausencia`, `fecha_inicio` y `fecha_fin`.  
     - `obtenerHistorialPorEmpleado(int $empleadoId): array`: devuelve todos los permisos y reposos históricos del trabajador ordenados cronológicamente (con detalle de permiso/reposo, familiar y eventos de `historial_ausencias` + documentos).  
  3. Actualizar `extenderReposo(...)` para aceptar y validar **`nueva_fecha_inicio`** y **`nueva_fecha_fin`** (`nueva_fecha_fin >= nueva_fecha_inicio`), recalcular días, actualizar la vigencia actual en `ausencia_justificada` (`fecha_inicio`, `fecha_fin`, `dias_ausencia`) y guardar el registro completo de la extensión (`nueva_fecha_inicio`, `nueva_fecha_fin`, `dias_ausencia`, `observacion`, `documento_id`) en `historial_ausencias` (`EVENTO_EXTENSION`).  
  **Verificación:** Extender un reposo con nueva `fecha_inicio` y `fecha_fin`, confirmar que `historial_ausencias` guarda el nuevo tramo y que `listarVigentesPorTrabajador()` muestra solo el registro más actual del trabajador.

- [x] **Archivo:** `app/Controller/RegistroAusenciaController.php` y `app/router/api.php`  
  **Acción:**  
  1. Extraer helper privado `responderConflictoVacaciones(...)` eliminando la triple repetición de respuestas `409`.  
  2. Delegar `listar()` y `show()` a los nuevos métodos de `AusenciasRepososService`, pasando `tipo_ausencia`, `fecha_inicio` y `fecha_fin`.  
  3. Actualizar `extenderReposo()` para leer y validar `nueva_fecha_inicio` junto a `nueva_fecha_fin`.  
  4. Agregar método `historialEmpleado(string $empleadoId): void` y registrar `GET /api/ausencias/historial-empleado/@empleadoId:[0-9]+` en `app/router/api.php`.  
  **Verificación:** Probar `GET /api/ausencias?fecha_inicio=...&fecha_fin=...`, `POST /api/ausencias/extender/@id` con ambas fechas y `GET /api/ausencias/historial-empleado/@empleadoId`.

- [x] **Archivo (Nuevo):** `resources/js/components/ausencias/renderHistorialAusencia.js`  
  **Acción:** Extraer `renderHistorialAusencia()` desde `registro_ausencia.js` (L39-88) a un módulo compartido con JSDoc para reutilizarlo en el modal Ver, el modal Historial por trabajador y la nueva vista Detalle de Ausencias (Fase 5).  
  **Verificación:** Importar el módulo en `registro_ausencia.js` y confirmar que el historial documental en el modal Ver se renderiza idéntico.

- [x] **Archivo:** `resources/views/registro_ausencia.blade.php`  
  **Acción:**  
  1. Agregar inputs de filtro `#filtro-aus-fecha-inicio` y `#filtro-aus-fecha-fin` (placeholder `"Fecha"`) junto a los botones `Todos | Permiso | Reposo` y el botón **Refrescar**.  
  2. Agregar modal `#modal-historial-ausencias-empleado` (`components.modal_detalle`, `tamano => 'xl'`) para listar todos los permisos y reposos históricos de un trabajador con botón **Refrescar** y acción **Editar** por cada registro.  
  **Verificación:** Verificar visualmente los filtros de fecha y la estructura del nuevo modal de historial.

- [x] **Archivo:** `resources/js/templates/tabla_ausencias.js` y `resources/js/registro_ausencia.js`  
  **Acción:**  
  1. En `tabla_ausencias.js`: activar en el dropdown negro la opción `Historial` (`data-accion="historial"`, icono `history`) junto a `Ver` y `Editar`.  
  2. En `registro_ausencia.js`:  
     - Cablear `#filtro-aus-fecha-inicio` y `#filtro-aus-fecha-fin` con `inicializarRangoFechasDobleFormato(...)`, consulta a `GET /api/ausencias` y `vincularBotonRefrescarTabla(...)`.  
     - En `#form-extender-reposo` (modal Ver): agregar el campo `#ext-reposo-fecha-inicio` (placeholder `"Fecha"`, inicializado con `inicializarRangoFechasDobleFormato`) junto a `#ext-reposo-fecha-fin` y enviar ambos en `POST /api/ausencias/extender/@id`.  
     - Implementar `abrirHistorialEmpleadoAusencias(empleadoId)`: consulta `GET /api/ausencias/historial-empleado/{empleadoId}`, lista uno por uno todos los permisos y reposos del trabajador con su timeline de extensiones y un botón **Editar** por registro que abre `abrirModalEditarAusencia(item)` (y al guardar refresca tanto el modal de historial como la tabla principal).  
     - Extraer helper compartido para el bloque HTML de confirmación `409` de solapamiento de vacaciones (eliminando la duplicación en L485-491 y L579-585).  
  **Verificación:**  
  - Comprobar que la tabla principal muestra 1 fila vigente por trabajador.  
  - Probar "Extender reposo" ingresando nueva fecha inicio y fecha fin.  
  - Abrir "Historial" de un trabajador con múltiples ausencias y editar un registro anterior verificando que se actualiza correctamente.

---

### 4.2 Nueva Vista: Detalle de Ausencias

- [x] **Archivo (Nuevo):** `app/Controller/DetallesAusenciasController.php`  
  **Acción:** Crear controlador que extienda `BaseController`, inyecte `AusenciasRepososService` y `CatalogosService`, e implemente:  
  - `render(): void`: carga catálogos (`tipos_permiso`, `tipos_reposo`, `departamentos`, `dependencias`, `cargos`, `tipos_parentesco`) y renderiza `detalles_ausencias.blade.php`.  
  - `listar(): void`: invoca `AusenciasRepososService::listarDetallesGenerales(array $filtros)` filtrando por `tipo_ausencia` (Permiso/Reposo), `tppermiso_id` / `tpreposo_id`, `por_familiar` (`todos` | `titular` | `familiar`), `parentesco_id`, `fecha_inicio`, `fecha_fin`, `departamento_id`, `dependencia_id`, `cargo_id`, `cedula` y `nombre`.  
  **Verificación:** Ejecutar `composer analyse` y probar `GET /api/ausencias/detalles?por_familiar=familiar`.

- [x] **Archivo:** `app/Services/AusenciasRepososService.php`  
  **Acción:** Agregar `listarDetallesGenerales(array $filtros): array` que devuelva los datos agrupados por empleado (fila padre = Empleado con resumen de permisos/reposos, y arreglo hijo `registros` con cada permiso/reposo, su indicador `es_familiar`, `familiar_nombre`, `familiar_parentesco`, `historial` y documentos, precargados en lote sin N+1).  
  **Verificación:** Verificar con `EXPLAIN` o conteo de consultas que no existe problema N+1 y que el filtro `por_familiar` separa correctamente ausencias del titular vs por familiar.

- [x] **Archivo:** `app/router/web.php`, `app/router/api.php`, `resources/views/layouts/menu_lateral.blade.php` (L235-241) y `resources/js/menuLateral.js` (L12)  
  **Acción:** Registrar:  
  - Web: `GET /ausencia/detalles` → `[DetallesAusenciasController::class, 'render']` con `SesionMiddleware`.  
  - API: `GET /api/ausencias/detalles` → `[DetallesAusenciasController::class, 'listar']`.  
  - Menú lateral (ambos archivos): agregar enlace `"Detalles generales"` → `/ausencia/detalles` bajo Ausencias.  
  **Verificación:** Abrir el menú lateral (expandido y colapsado) y navegar a `/ausencia/detalles`.

- [x] **Archivo (Nuevo):** `resources/views/detalles_ausencias.blade.php`  
  **Acción:** Crear vista Bento siguiendo el patrón de `detalles_vacaciones.blade.php`: Hero institucional + tarjetas KPI + `components.contenedor_tabla` (con botón **Refrescar**) + barra de filtros completos: Tipo (`Todos` / `Permiso` / `Reposo`), **¿Por familiar?** (`Todos` / `Solo titular` / `Por familiar`), Parentesco, Fecha inicio, Fecha fin, Departamento, Dependencia y Cargo (todos con `components.select` y calendarios placeholder `"Fecha"`).  
  **Verificación:** Cargar `/ausencia/detalles` y comprobar estética Bento, filtros completos y cero errores en consola.

---

## FASE 5: PATRÓN UNIFICADO DE VISTAS DE DETALLE (FILAS DESPLEGABLES DRY)

### 5.1 Componente JS Reutilizable para Filas Desplegables (Padre = Empleado, Hijo = Sub-tabla Historial)

- [x] **Archivo (Nuevo):** `resources/js/components/tabla/filaDesplegable.js`  
  **Acción:** Crear helper DRY documentado con JSDoc que exporte:  
  1. `crearColumnaDespliegue()`: define la columna 0 con botón circular/cuadrado con icono `chevron-right` (`data-accion="desplegar-fila"`, `aria-expanded="false"`), que rota 90° (`rotate-90`) al expandirse.  
  2. `vincularFilasDesplegables({ tabla, renderSubtabla })`: escucha clics en `button[data-accion="desplegar-fila"]`, obtiene `instancia.row(tr)` de DataTables, alterna `filaDt.child(renderSubtabla(datosFila)).show()` / `.hide()`, actualiza `aria-expanded`, rota el chevron y ejecuta `lucide.createIcons()` dentro del contenedor hijo.  
  3. `construirSubtablaHistorial({ columnas, filas, mensajeVacio })`: genera el HTML estandarizado de la sub-tabla interna con estilo Atlas (`bg-slate-50/80 border border-slate-200 rounded-2xl p-4`, cabecera `text-[11px] uppercase text-zinc-500`, filas limpias `bg-white`).  
  **Verificación:** Verificar con un dataset de prueba que al pulsar el chevron se expande y contrae la sub-tabla sin romper paginación ni búsqueda de DataTables.

### 5.2 Aplicar Patrón Desplegable a Detalle de Vacaciones

- [x] **Archivo:** `app/Services/VacacionesService.php` (`listarDetallesGenerales`)  
  **Acción:** Agrupar la respuesta por empleado (fila padre: datos del trabajador, cargo, departamento, dependencia, total de períodos, saldo pendiente total, estatus general) e incluir en cada empleado el arreglo `historial` con sus períodos y solicitudes (año, modalidad, fecha inicio, fecha fin, días correspondientes, disfrutados, pendientes, estatus `Abiertas` verde / `Terminadas` rojo).  
  **Verificación:** Consultar `GET /api/vacaciones/detalles` y comprobar estructura `{ empleado, ..., historial: [...] }`.

- [x] **Archivo:** `resources/js/templates/tabla_detalles_vacaciones.js` y `resources/js/detalles_vacaciones.js`  
  **Acción:** Integrar `crearColumnaDespliegue()`, `vincularFilasDesplegables(...)` y `construirSubtablaHistorial(...)` para que cada fila principal muestre al **Empleado** y al desplegar muestre su sub-tabla completa de vacaciones (con estatus `Abiertas`/`Terminadas` y acceso rápido al modal Historial Individual).  
  **Verificación:** Abrir `/vacaciones/detalles`, expandir 2 empleados distintos y confirmar despliegue fluido, badges verde/rojo y filtros operativos.

### 5.3 Aplicar Patrón Desplegable a Detalle de Ausencias

- [x] **Archivo (Nuevo):** `resources/js/templates/tabla_detalles_ausencias.js` y `resources/js/detalles_ausencias.js`  
  **Acción:** Configurar DataTable usando `crearColumnaDespliegue()`, `vincularFilasDesplegables(...)` y `construirSubtablaHistorial(...)`. Fila padre = Empleado (nombre, cédula, cargo, departamento, total permisos, total reposos, total por familiar). Sub-tabla hija = historial detallado de permisos y reposos (tipo, subtipo, fechas inicio/fin, días, indicador **Familiar + parentesco** o **Titular**, historial de extensiones vía `renderHistorialAusencia.js`). Conectar todos los filtros y `vincularBotonRefrescarTabla(...)`.  
  **Verificación:** Abrir `/ausencia/detalles`, filtrar por `Por familiar`, desplegar un empleado y comprobar que la sub-tabla muestra el familiar vinculado y el historial de extensiones.

### 5.4 Nueva Vista: Detalle de Beneficios (con Patrón Desplegable)

- [x] **Archivo (Nuevo):** `app/Controller/DetallesBeneficiosController.php` y `app/Services/BeneficiosService.php`  
  **Acción:**  
  1. En `BeneficiosService`: crear `listarDetallesGenerales(array $filtros): array` agrupado por empleado titular (fila padre = Empleado con cargo, departamento, dependencia, total beneficios propios y de familiares), incluyendo arreglo hijo `historial` con cada beneficio asignado (destinatario titular/familiar + parentesco, tipo de beneficio, fecha solicitud, fecha aprobada, estatus). Soportar filtros: `beneficio_id`, `parentesco_id` (`todos`/`titular`/ID), `estatus`, `fecha_inicio`, `fecha_fin`, `departamento_id`, `dependencia_id`, `cargo_id`.  
  2. Crear `DetallesBeneficiosController` (`render()` y `listar()`) extendiendo `BaseController` e inyectando `BeneficiosService` y `CatalogosService`.  
  **Verificación:** Ejecutar `composer analyse` y probar `GET /api/beneficios/detalles`.

- [x] **Archivo:** `app/router/web.php`, `app/router/api.php`, `resources/views/layouts/menu_lateral.blade.php` (L166-190) y `resources/js/menuLateral.js` (L10)  
  **Acción:** Registrar:  
  - Web: `GET /beneficios/detalles` → `[DetallesBeneficiosController::class, 'render']` con `SesionMiddleware`.  
  - API: `GET /api/beneficios/detalles` → `[DetallesBeneficiosController::class, 'listar']`.  
  - Menú lateral (ambos archivos): agregar `"Detalles generales"` → `/beneficios/detalles` bajo Beneficios.  
  **Verificación:** Navegar desde el menú lateral (expandido y colapsado) a `/beneficios/detalles`.

- [x] **Archivo (Nuevo):** `resources/views/detalles_beneficios.blade.php`, `resources/js/templates/tabla_detalles_beneficios.js` y `resources/js/detalles_beneficios.js`  
  **Acción:** Crear la vista Bento con Hero, KPIs, `components.contenedor_tabla` (con botón **Refrescar**), filtros completos (Tipo de beneficio, Parentesco/Destinatario, Estatus, Fecha inicio, Fecha fin, Departamento, Dependencia, Cargo) y tabla desplegable reutilizando `filaDesplegable.js` (fila padre = Empleado, sub-tabla hija = historial de beneficios propios y familiares).  
  **Verificación:** Abrir `/beneficios/detalles`, aplicar filtros, expandir filas y pulsar **Refrescar** verificando comportamiento idéntico a Vacaciones y Ausencias.

---

## FASE 6: ASISTENCIA (`registro_asistencia.blade.php`) Y NUEVA VISTA DE CARGA DE ARCHIVOS

### 6.1 Asistencia: Columnas Inicio / Fin y Formato 12 Horas (AM / PM)

- [x] **Archivo (Nuevo):** `migrations/20261202120000_alter_detalle_asistencia_fecha_salida.pgsql.sql`  
  **Acción:** Crear migración PostgreSQL idempotente que agregue `fecha_salida DATE NULL` a `public.detalle_asistencia` y ejecute backfill `UPDATE public.detalle_asistencia SET fecha_salida = fecha WHERE hora_salida IS NOT NULL AND fecha_salida IS NULL`.  
  **Verificación:** Ejecutar `php runway migrate` y comprobar que `detalle_asistencia` tiene `fecha`, `hora_entrada`, `fecha_salida` y `hora_salida`.

- [x] **Archivo:** `app/Model/Asistencia/DetalleAsistenciaModel.php`  
  **Acción:** Agregar `'fecha_salida'` a `$fillable`, `$casts` (`'date'`), PHPDoc y constante/helper de formato si aplica.  
  **Verificación:** Ejecutar `composer analyse`.

- [x] **Archivo:** `app/Services/AsistenciaService.php` y `app/Controller/AsistenciaController.php`  
  **Acción:**  
  1. Extraer helpers privados `resolverFecha(?string $fecha)` y `resolverHora(?string $hora)` (DRY) y helper `formatearHora12h(?string $hora): ?string` (convierte `HH:MM:SS` → `hh:mm AM` / `hh:mm PM`).  
  2. En `registrarSalida()` y `finalizarPorId()`: guardar `fecha_salida` junto a `hora_salida` (soportando entrada en formato 12h o 24h normalizado internamente a `HH:MM:SS` para comparaciones SQL).  
  3. En `listarRegistrosDetallados()` y `consultarEstadoEmpleado()`: devolver `fecha_inicio` (`DD-MM-YYYY`), `hora_entrada_12h` (`hh:mm AM/PM`), `inicio_completo` (`DD-MM-YYYY · hh:mm AM/PM`), `fecha_fin` (`DD-MM-YYYY` o `null`), `hora_salida_12h` (`hh:mm AM/PM` o `null`) y `fin_completo` (`DD-MM-YYYY · hh:mm AM/PM` o `null`). Actualizar los mensajes de respuesta para mostrar horas en formato 12h AM/PM.  
  **Verificación:** Registrar entrada y salida vía API y confirmar que la respuesta incluye `inicio_completo`, `fin_completo` y horas en formato `hh:mm AM/PM`.

- [x] **Archivo:** `resources/js/utils/formatearFecha.js`  
  **Acción:** Agregar y exportar helpers documentados `formatearHora12h(horaTexto)` (convierte `HH:MM[:SS]` a `hh:mm AM/PM`) y `convertirHora12hA24h(hora12, minutos, periodo)` para reutilización global.  
  **Verificación:** Probar conversiones límite (`00:15` → `12:15 AM`, `12:00` → `12:00 PM`, `16:30` → `04:30 PM`, `23:59` → `11:59 PM`).

- [x] **Archivo:** `resources/views/registro_asistencia.blade.php` (L142-150 y tabla)  
  **Acción:**  
  1. Cambiar la captura de hora en el formulario para trabajar en **formato 12 horas (AM / PM)** (ej. selector/inputs de hora `01–12`, minutos `00–59` y `AM`/`PM` con estilo estándar, eliminando la etiqueta `"Hora en formato 24 horas"`).  
  2. En la cabecera `<thead>` de `#tabla-asistencia`: reemplazar la columna única `Fecha` y las columnas separadas por las columnas **Inicio** (fecha + hora entrada AM/PM) y **Fin** (fecha + hora salida AM/PM).  
  **Verificación:** Abrir `/asistencia` y comprobar que el formulario pide hora en formato 12h AM/PM y la tabla muestra columnas **Inicio** y **Fin**.

- [x] **Archivo:** `resources/js/templates/tabla_asistencia.js` y `resources/js/registro_asistencia.js`  
  **Acción:**  
  1. En `tabla_asistencia.js`: renderizar columna **Inicio** (`fecha_inicio` + `hora_entrada_12h`) y columna **Fin** (`fecha_fin` + `hora_salida_12h` o badge `"En jornada"` si está abierta).  
  2. En `registro_asistencia.js`: convertir la hora 12h AM/PM del formulario a `HH:MM:SS` al enviar, mostrar horas en 12h AM/PM en la tarjeta de estado del empleado, el modal de detalle y los toasts, y agregar JSDoc a todas las funciones internas.  
  **Verificación:** Marcar entrada y finalizar jornada en `/asistencia`; comprobar que tabla, tarjeta, modal y toasts muestran formato `12h AM/PM` y columnas Inicio/Fin correctas.

---

### 6.2 Nueva Vista: Carga de Archivos (Expediente Digital por Empleado)

- [x] **Archivo:** `app/Services/GestorDocumentos.php` y `app/Controller/DocumentosController.php`  
  **Acción:**  
  1. En `GestorDocumentos`: extraer método privado `registrarVersionVigente(...)` para eliminar la duplicación entre `subir()` y `reemplazar()`.  
  2. En `DocumentosController::formatearDocumento()` (L227): corregir bug `$documento->mime_type` → `$documento->formato`.  
  3. En `DocumentosController::subirDocumento()`: tras subir el documento, verificar mediante `CatalogosService::recaudosObligatoriosCompletosEmpleado(...)` si un empleado en estatus `2` (Pendiente) completó todos sus recaudos obligatorios para activarlo automáticamente (`estatus_actual = 1`), devolviendo en JSON `activado_automaticamente` y `resumen` actualizado de recaudos.  
  **Verificación:** Subir un documento individual a un empleado vía `POST /api/documentos` y verificar respuesta con `formato` correcto y `resumen` actualizado.

- [x] **Archivo:** `app/Controller/ArchivosController.php` y `app/Services/ExploradorArchivosService.php`  
  **Acción:**  
  1. Agregar en `ArchivosController`:  
     - `renderCarga(): void`: renderiza `cargar_archivos.blade.php`.  
     - `expedienteEmpleado(string $empleadoId): void`: devuelve perfil del trabajador (`ExploradorArchivosService::perfilEmpleado`), listado completo de recaudos requeridos/opcionales (`CatalogosService::recaudosParaEmpleado`) indicando cuáles están **Cargados (Vigente)** y cuáles **Faltan**, resumen numérico (`resumenRecaudos`) y catálogo de `tiposDocumentos`.  
  **Verificación:** Consultar `GET /api/archivos/expediente/{empleadoId}` y comprobar que devuelve perfil, recaudos con estado cargado/faltante y resumen.

- [x] **Archivo:** `app/router/web.php`, `app/router/api.php`, `resources/views/layouts/menu_lateral.blade.php` (L317) y `resources/js/menuLateral.js` (L20)  
  **Acción:**  
  1. Registrar `GET /archivos/cargar` → `[ArchivosController::class, 'renderCarga']` con `SesionMiddleware`.  
  2. Registrar `GET /api/archivos/expediente/@id:[0-9]+` → `[ArchivosController::class, 'expedienteEmpleado']`.  
  3. Reemplazar los enlaces muertos `href="#"` / `url: '#'` de `"Cargar archivos"` en `menu_lateral.blade.php` y `menuLateral.js` por `/archivos/cargar`.  
  **Verificación:** Hacer clic en `Archivo → Cargar archivos` desde el menú expandido y colapsado y comprobar acceso a `/archivos/cargar`.

- [x] **Archivo (Nuevo):** `resources/js/components/recaudos/gestorRecaudosDirectos.js` y `resources/js/editar_empleado.js`  
  **Acción:** Extraer desde `editar_empleado.js` (L114-136, L564-606) la lógica compartida de actualización de contadores de recaudos y subida/reemplazo individual vía `POST /api/documentos` a `gestorRecaudosDirectos.js` (DRY), e importarla en `editar_empleado.js` para no duplicar código.  
  **Verificación:** Probar la carga individual de un documento en `editar_empleado.blade.php` y confirmar que sigue funcionando igual.

- [x] **Archivo (Nuevo):** `resources/views/cargar_archivos.blade.php` y `resources/js/cargar_archivos.js`  
  **Acción:**  
  1. Diseñar `cargar_archivos.blade.php` siguiendo fielmente la estética Bento de `archivos.blade.php` + tarjetas de recaudos de `editar_empleado.blade.php`:  
     - Buscador remoto de empleado (`components.select` apuntando a `/api/select/empleados?incluir_pendientes=1`, estilo barra negra).  
     - Tarjeta de perfil del trabajador (`components.perfil_trabajador_card`).  
     - Barra de resumen de cumplimiento (badges `green` para **Cargados / Vigentes** y `yellow`/`red` para **Faltantes obligatorios**).  
     - Grid de documentos requeridos renderizado con `renderTarjetaRecaudo.js` (`mostrarBotonDirecto: true`), diferenciando claramente **Cargado** (verde + botón "Ver" + botón "Actualizar") y **Faltante** (amarillo/neutro + botón "Cargar"), permitiendo subir/actualizar cada documento individualmente sin recargar la página.  
  2. Crear `resources/js/cargar_archivos.js` reutilizando `pintarPerfilTrabajador.js`, `renderTarjetaRecaudo.js` y `gestorRecaudosDirectos.js`, con comentarios JSDoc y nomenclatura descriptiva.  
  **Verificación:** Seleccionar un empleado con documentos pendientes y otro completo en `/archivos/cargar`, subir un documento faltante, reemplazar uno existente y confirmar actualización inmediata de badges y botón "Ver".

---

## FASE 7: LIMPIEZA FINAL, OPTIMIZACIÓN TAILWIND Y VERIFICACIÓN INTEGRAL

### 7.1 Limpieza de Clases Tailwind Muertas/Conflictivas, Comentarios y Nomenclatura

- [x] **Archivo:** `resources/views/components/templates/form_discapacidad.blade.php` (L76), `resources/views/components/templates/estados_modal.blade.php` (L38), `resources/views/registro_vacaciones.blade.php` (L362), `resources/views/editar_familiar.blade.php` (L159, L183), `resources/views/registrar_familiar.blade.php` (L293), `resources/views/tabla_maestra.blade.php` (L168)  
  **Acción:** Resolver todos los conflictos de clases `hidden` + `flex`/`inline-flex`/`grid` (aplicando `hidden` de forma excluyente o alternando ambas clases desde JS/Blade) y eliminar clases Tailwind sin uso detectadas durante las fases 1–6.  
  **Verificación:** Confirmar que ningún elemento oculto inicialmente se renderiza visible por colisión de especificidad en Tailwind v4.

- [x] **Archivo:** `resources/js/registroEmpleado.js` (L22-30), `resources/js/archivos.js`, `resources/js/menuLateral.js`, `resources/js/editar_empleado.js` y todos los `.js` nuevos/modificados  
  **Acción:**  
  1. Eliminar `obtenerFechaHoyIso()` y `parsearFechaNacimiento()` duplicados en `registroEmpleado.js` y reutilizar `formatearFecha.js`.  
  2. Verificar que **todas** las funciones y métodos en PHP y JS modificados o creados tengan comentarios breves y claros (PHPDoc / JSDoc).  
  3. Verificar que no exista ningún parámetro de una sola letra (`(e)`, `(i)`, etc.) ni clases Tailwind sin uso en strings HTML dentro de `.js`.  
  **Verificación:** Revisión de diff completo (`git diff`) en `app/` y `resources/`.

### 7.2 Pruebas Automatizadas, Análisis Estático y Checklist E2E

- [ ] **Archivo:** `tests/Unit/`  
  **Acción:** Agregar o actualizar pruebas PHPUnit para cubrir:  
  - Validación de `tipo_beneficios.destinatario` (`empleado`, `familiar`, `ambos` incluyendo `#32`).  
  - Regla 1x/año y rango `1..3` días de `VacacionesService::generarSemanaSanta()`.  
  - Optimización de `VacacionesService::sincronizarVacacionesTerminadas()` (sin `UPDATE` si no hay `'Abiertas'` vencidas).  
  - Extensión de reposo con `nueva_fecha_inicio` + `nueva_fecha_fin` y consulta de vigentes/historial en `AusenciasRepososService`.  
  - Formato 12h AM/PM y `fecha_salida` en `AsistenciaService`.  
  **Verificación:** Ejecutar `composer check` (`composer test` + `composer analyse` PHPStan nivel 8) con **0 errores y 0 fallos**.

- [ ] **Verificación Manual Integral (Checklist Final antes de cerrar Atlas V4):**
  - [x] Ningún archivo en `app/config/` ni CSS compilado de Tailwind fue modificado (`git status`).
  - [ ] Todos los botones de formularios muestran solo texto (sin iconos).
  - [ ] Todos los modales tienen Cancelar en rojo, acción principal en verde y limpian todos sus campos al cerrarse por cualquier vía.
  - [ ] Todos los calendarios tienen placeholder `"Fecha"`, inputs de días `"1"`, y no queda ningún `"Ej."`/`"ejemplo"`.
  - [ ] Todos los selects usan el estilo de barra negra de Editar Empleado.
  - [ ] Todas las tablas usan **dropdown negro** para acciones y disponen del botón **Refrescar** funcional (en vistas principales y en modales).
  - [ ] Beneficios: filtros completos, validación dinámica por destinatario (incluyendo Fiesta de Fin de Año como `ambos`) en formulario, carga masiva y precarga.
  - [ ] Vacaciones: dropdown Colectivas/Semana Santa, modal Semana Santa (1–3 días, 1x/año), dropdown negro con 5 acciones, filtros completos, actualización inteligente `Abiertas` (verde) → `Terminadas` (rojo), y botón `Historial Individual`.
  - [ ] Ausencias: filtros de fecha, extensión de reposo con nueva fecha inicio + fin, tabla principal solo vigente más actual, historial editable por trabajador y nueva vista Detalle de Ausencias con filtro por familiar.
  - [ ] Vistas de Detalle (Vacaciones, Ausencias y Beneficios): patrón unificado de filas desplegables (Padre = Empleado, Hijo = Sub-tabla historial) usando el mismo helper `filaDesplegable.js`.
  - [ ] Asistencia: columnas Inicio y Fin separadas con horas en formato 12h AM/PM.
  - [ ] Carga de Archivos (`/archivos/cargar`): buscador de empleado, estado cargado/faltante claro y carga/actualización individual por documento.

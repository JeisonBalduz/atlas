# Reporte Técnico de Auditoría y Optimización — Atlas INCES V2

> **Alcance:** Auditoría integral de rendimiento SQL / Eloquent (PostgreSQL), endpoints PHP, capa HTTP Frontend (`Solicitud.js`), componentes UI (`selectPersonalizado.js`) y configuración DataTables 3.1.5 (`GestorDataTable.js` y 13 plantillas `tabla_*.js`), ejecutada cumpliendo estrictamente las restricciones de seguridad y alcance del plan `PLAN_ACTUALIZACION_ATLAS_V2.md`.

---

## 1. Resumen Ejecutivo

La auditoría detectó tres fuentes principales de latencia y sobreconsumo en el sistema:

1. **Multiplicación de consultas SQL y escaneos completos en PostgreSQL:** subconsultas correlacionadas dobles $O(N \times M)$, `COUNT(*)` duplicados o triples por petición, `SELECT *` sobre múltiples relaciones con históricos completos de documentos, ausencia de `WHERE` en consultas auxiliares y bucles N+1 en roles/permisos.
2. **Doble carga inicial y peticiones repetitivas en Frontend:** renderizado SSR duplicado con petición AJAX inmediata en `/inicio`, llamadas secuenciales bloqueantes (`await` encadenados donde cabía `Promise.all`), condiciones de carrera al alternar checkboxes y recarga innecesaria de catálogos estáticos o fichas titulares ya consultadas.
3. **Sobrecarga de DOM y memoria en UI/DataTables:** listeners permanentes en `document` por cada instancia de selector personalizado, re-renderizados dobles, `scroll` sin `requestAnimationFrame`, descargas masivas sin paginación server-side en `#tabla-beneficios`, re-transformación repetitiva del selector de longitud en cada `draw` y escaneo global `lucide.createIcons()` sobre todo el `document`.

### Impacto Arquitectónico Logrado (Medido por Consulta / Roundtrip / DOM)

| Dimensión | Estado Previo | Estado Optimizado |
|---|---|---|
| Subconsultas correlacionadas en Explorador de Archivos | Doble subconsulta correlacionada por cada empleado | **2 agregaciones `GROUP BY` acotadas** (`documentos` + `familiares`) |
| Conteo en vista de precarga de beneficios (`/beneficios/precarga`) | Descargaba toda la lista `listarPrecarga()` solo para `count()` | **1 `COUNT(*)` directo** (`contarPendientes()`) |
| Multiplicación cartesiana en Beneficios | `LEFT JOIN familiares` + deduplicación `$vistos` en PHP | **`LEFT JOIN LATERAL (... LIMIT 1)`** 1:1 en PostgreSQL |
| Carga de tabla `#tabla-beneficios` | Descarga completa cliente vía `GET /api/beneficios` | **Paginación real `serverSide: true`** (`POST /api/beneficios/datatable`) |
| Inicio (`/inicio` + `inicio.js`) | ~15 queries en SSR **+ otras ~15 queries** AJAX inmediatas al cargar | **1 sola ronda SSR** (`DashboardService`), `GET /api/inicio/datos` bajo demanda + caché `30s` |
| Conteos en `DataTableEloquent` sin filtro | **2 `COUNT(*)`** completos por petición + `CAST` antes de entero | **1 `COUNT(*)`** cuando SQL/bindings no cambian + `where(col, int)` indexado primero |
| Relaciones de Empleados y Ficha Técnica (`datatable`) | `SELECT *` en 7–9 relaciones + todos los documentos históricos | **Proyección estricta de columnas** + `documentos` filtrado en SQL (`tipo = 10`, `'Vigente'`) |
| Integridad referencial al eliminar familiar | **9 queries `EXISTS`** secuenciales | **1 única query** `SELECT EXISTS(...), EXISTS(...)` |
| Roles y permisos (`listarRolesConDetalle`) | **1 + N** consultas `RolPermisoModel::where(...)` en bucle | **2 consultas totales** (`RolModel::withCount` + `RolPermisoModel::get()->groupBy('rol_id')`) |
| Inicio de sesión (`SesionController::autentecacion`) | **4 roundtrips** (`existe`, `clave`, `id`, `fn_obtener_datos_usuario`) | **2 roundtrips** (`obtenerCredencialPorUsuario` + `fn_obtener_datos_usuario` post-validación) |

---

## 2. Ranking de Consultas y Vistas MÁS LENTAS (Antes vs. Después)

| Puesto | Vista / Endpoint | Cuello de Botella Detectado (Antes) | Optimización Exacta Aplicada (Después) | Archivo(s) Intervenido(s) |
|---|---|---|---|---|
| **#1** | `GET /api/archivos/raices` | Subconsulta correlacionada doble `O(N×M)` sobre `documentos` y `familiares` sin `LIMIT` ni búsqueda; comprobación de fotos sin caché unificada en rutas sin `scandir`. | Reemplazada por 2 consultas agrupadas `GROUP BY` filtradas con `whereIn` a los IDs visibles, soporte opcional de búsqueda/límite (`limite`, `offset`, `busqueda`) y resolución de foto `O(1)` vía caché `scandir()` en `ExploradorArchivosService::resolverFotoPorCedula()`. | [ExploradorArchivosService.php](app/Services/ExploradorArchivosService.php) |
| **#2** | `GET /api/beneficios`, `POST /api/beneficios/datatable` y `GET /beneficios/precarga` | `renderPrecarga()` ejecutaba `listarPrecarga()` completo solo para `count()`. `listar()` sufría producto cartesiano por `LEFT JOIN familiares` deduplicado luego en PHP y descargaba toda la tabla al navegador. `listarPrecarga()` usaba función almacenada fila por fila para edad. | `renderPrecarga()` usa `contarPendientes()`. `listar()`, `listarDatatable()` y `listarPrecarga()` usan `LEFT JOIN LATERAL (... LIMIT 1)`. `listarPrecarga()` calcula edad con expresión nativa PostgreSQL `EXTRACT(YEAR FROM age(current_date, ...))::int`. `#tabla-beneficios` migra a `serverSide: true` con `POST /api/beneficios/datatable`. | [BeneficiosService.php](app/Services/BeneficiosService.php), [RegistroBeneficiosController.php](app/Controller/RegistroBeneficiosController.php), [api.php](app/router/api.php), [registro_beneficios.js](resources/js/registro_beneficios.js) |
| **#3** | `GET /inicio` y `GET /api/inicio/datos` | Al abrir `/inicio`, el SSR ejecutaba las métricas y justo después `inicio.js` volvía a pedir `/api/inicio/datos`; además descargaba toda la tabla `empleados` en RAM, hacía 3 `COUNT(*)` separados en `ausencia_justificada` y traía todas las fechas de `documentos` de 6 meses para agrupar en PHP. | `DashboardService` unifica los 3 conteos de `ausencia_justificada` con `COUNT(*) FILTER (WHERE ...)`, acota la consulta de departamentos/fotos con `whereIn('empleados.empleado_id', $idsEmpleadosUsuarios)` solo para los 25 usuarios listados y agrupa documentos en SQL con `to_char(fecha_subida, 'YYYY-MM') ... GROUP BY`. `inicio.js` consume el DOM y `data-serie` SSR sin disparo AJAX inicial automático y carga `/api/inicio/datos` bajo demanda con `cacheTtlMs: 30000`. | [DashboardService.php](app/Services/DashboardService.php), [InicioController.php](app/Controller/InicioController.php), [inicio.blade.php](resources/views/inicio.blade.php), [inicio.js](resources/js/inicio.js) |
| **#4** | `POST /api/empleados/datatable` | Doble `COUNT(*)` en `DataTableEloquent`, `COUNT(*)` extra de `resumen` en cada paginación, `SELECT *` en 9 relaciones y descarga de todos los documentos históricos por persona para filtrar `tipo_documento_id = 10` en PHP. | `DataTableEloquent` omite el segundo `COUNT(*)` si el SQL/bindings no cambian e indexa dígitos exactos antes del `ILIKE`. `EmpleadoDataTableService` proyecta solo 11 columnas de `empleados`; `RegistrosEmpleadosController` aplica proyección exacta en sus relaciones, filtra `persona.documentos` en SQL (`tipo_documento_id = 10`, `'Vigente'`) y calcula `resumen` solo en `draw === 1` o cambio explícito. | [DataTableEloquent.php](app/Services/DataTableEloquent.php), [EmpleadoDataTableService.php](app/Services/EmpleadoDataTableService.php), [RegistrosEmpleadosController.php](app/Controller/RegistrosEmpleadosController.php) |
| **#5** | `POST /api/familiares/datatable` y `DELETE /api/familiares/@id` | Doble `COUNT(*)`, `SELECT *` en 6 relaciones (incluyendo `empleado.cargo` que jamás se usaba en `transformar()`), descarga completa de `documentos` y 9 consultas `EXISTS` separadas al validar eliminación. | Se elimina `'empleado.cargo'`, se proyectan columnas exactas en todas las relaciones y se filtra `persona.documentos` en SQL (`tipo = 10`, `'Vigente'`). `FamiliaresService::verificarRelacionesPersonaExternas()` consolida las 9 verificaciones referenciales en **1 sola consulta SQL** `SELECT EXISTS(...)`. | [RegistrosFamiliaresController.php](app/Controller/RegistrosFamiliaresController.php), [FamiliaresService.php](app/Services/FamiliaresService.php) |
| **#6** | `GET /api/vacaciones` | Descargaba toda la tabla `solicitud_vacaciones` sin cláusula `WHERE` para mapear estatus/gerencia y ejecutaba 4 `COUNT(*)` separados en `resumenConteos()`. | `RegistroVacacionesController::listar()` filtra estrictamente con `whereIn('solicitud_vacaciones_id', $idsSolicitudes)` sobre los registros visibles. `VacacionesService::resumenConteos()` fusiona los 4 conteos en **1 sola consulta** con `COUNT(*) FILTER (WHERE ...)`. | [RegistroVacacionesController.php](app/Controller/RegistroVacacionesController.php), [VacacionesService.php](app/Services/VacacionesService.php) |
| **#7** | `GET /api/ausencias` | Consultaba las 3 vistas (`vw_ausencias_justificadas`, `vw_detalle_permisos`, `vw_detalle_reposos`) con `limite = 250` independiente (riesgo de desalineación y filas sobrantes) + 3 `COUNT(*)` separados. | `RegistroAusenciaController::listar()` recolecta los IDs por tipo y filtra `vw_detalle_permisos` y `vw_detalle_reposos` con `ausencia_ids` (`whereIn('ausencia_id', ...)`) únicamente cuando existen IDs. `AusenciasRepososService::resumenConteos()` fusiona los 3 `COUNT(*)` en **1 consulta `FILTER`**. | [RegistroAusenciaController.php](app/Controller/RegistroAusenciaController.php), [AusenciasRepososService.php](app/Services/AusenciasRepososService.php) |

---

## 3. Ranking de Consultas y Vistas MÁS RÁPIDAS (Antes vs. Después)

| Puesto | Endpoint / Operación | Base Inicial | Optimización Aplicada para Máxima Eficiencia | Archivo(s) |
|---|---|---|---|---|
| **#1** | `GET /api/archivos/empleado/@id` y `GET /api/ficha-tecnica/empleado/@id` | Lookup por PK / función PL/pgSQL directa | En `perfilEmpleado()`, proyección estricta de columnas en `empleados` y 5 relaciones; en frontend (`archivos.js`), caché dual `cachePerfiles` + `cacheArboles` + `cacheTtlMs: 30000`. En `FichaTecnicaController`, delegación única a `EmpleadosService::obtenerFichaTecnica()`. | [ExploradorArchivosService.php](app/Services/ExploradorArchivosService.php), [FichaTecnicaController.php](app/Controller/FichaTecnicaController.php), [archivos.js](resources/js/archivos.js) |
| **#2** | `GET /api/ubicacion/*` y `GET /api/vacaciones/feriados` | Consultas pequeñas de catálogos por FK / año | Respuestas HTTP con cabecera `Cache-Control: private, max-age=60` en `municipios()`, `parroquias()` y `feriados()`, sumado a caché en memoria JS en `ubicacionSelects.js`. | [RegistrarEmpleadoController.php](app/Controller/RegistrarEmpleadoController.php), [RegistroVacacionesController.php](app/Controller/RegistroVacacionesController.php), [ubicacionSelects.js](resources/js/utils/ubicacionSelects.js) |
| **#3** | `GET /api/select/empleados` y `GET /api/select/personas` | `toBase()` sin hidratación Eloquent + `LIMIT` | Lógica `ILIKE` unificada en `CatalogosService::aplicarFiltroBusquedaPersona()` priorizando coincidencia exacta indexada `personas.cedula = (int) $termino` cuando el término es numérico, eliminando además dos métodos huérfanos sin uso que cargaban tablas completas (`empleadosActivosParaSelect` y `personasParaSelect`). Caché de términos en `selectPersonalizado.js`. | [CatalogosService.php](app/Services/CatalogosService.php), [selectPersonalizado.js](resources/js/components/select/selectPersonalizado.js) |
| **#4** | `GET /api/asistencia` y `resumenDia()` | Consultas directas sobre tabla diaria | Eliminación de todos los `whereDate('fecha', ...)` que bloqueaban el índice B-tree de la columna `DATE`, reemplazados por `where('fecha', ...)`. Fusión de 3 `COUNT(*)` de `detalle_asistencia` en 1 query `FILTER`, formato unificado vía `CatalogosService::formatearNombre()` y delegación de reposo activo en `AusenciasRepososService::obtenerReposoActivoEnFecha()`. | [AsistenciaService.php](app/Services/AsistenciaService.php), [AusenciasRepososService.php](app/Services/AusenciasRepososService.php) |
| **#5** | `GET /api/usuarios` y `GET /api/roles` | Listados administrativos ligeros | Eliminación de consulta N+1 en `UsuariosService::listarRolesConDetalle()` agrupando `rol_permiso` en 1 query; fusión de 3 `COUNT(*)` de `usuarios` en 1 query `FILTER` en `resumenSeguridad()`; deduplicación in-flight de `/api/roles` en `usuarios.js`. | [UsuariosService.php](app/Services/UsuariosService.php), [usuarios.js](resources/js/usuarios.js) |
| **#6** | `POST /api/ficha-tecnica/datatable` | Paginación server-side | Consulta base compartida desde `EmpleadoDataTableService`, proyección explícita en 7 relaciones, resolución de foto `O(1)` y ahorro de `COUNT(*)` sin filtros. | [FichaTecnicaController.php](app/Controller/FichaTecnicaController.php), [EmpleadoDataTableService.php](app/Services/EmpleadoDataTableService.php) |
| **#7** | `POST /api/autenticacion` | Verificación secuencial de acceso | Consolidación de 3 queries de existencia/contraseña/ID en 1 sola consulta `UsuarioModel::obtenerCredencialPorUsuario()` y ejecución de `fn_obtener_datos_usuario` solo tras validar la contraseña. | [UsuarioModel.php](app/Model/UsuarioModel.php), [SesionController.php](app/Controller/SesionController.php) |
| **#8** | Carga de catálogos y Tablas Maestras | Consultas cacheadas en `$memo` por petición | Reutilización de `cargos(false)` para resolver `cargos(true)` en memoria sin segunda query SQL, y carga ansiosa acotada por columna en `TablasMaestrasService::RELACIONES`. | [CatalogosService.php](app/Services/CatalogosService.php), [TablasMaestrasService.php](app/Services/TablasMaestrasService.php) |

---

## 4. Optimizaciones de Frontend (`Solicitud.js`, `selectPersonalizado.js` y Scripts de Página)

- **`Solicitud.js`:**
  - Combinación segura de `signalExterna`, `claveCancelacion` y `timeoutMs` (`25000ms` por defecto) mediante `AbortSignal.any()` con fallback de listener compuesto limpio.
  - Caché temporal configurable (`cacheTtlMs`) con invalidación por prefijo (`Solicitud.invalidarCache()`) y mapa `peticionesEnVuelo` para deduplicar automáticamente llamadas `GET` simultáneas idénticas.
  - Soporte de `opciones` compartidas en `Solicitud.all(urls, opciones)` y eliminación de `console.error` suelto.
- **`selectPersonalizado.js`:**
  - Sustitución de listeners `document.addEventListener('click', ...)` por instancia por un **único listener global delegado** (`asegurarListenerClickGlobalSelect`), eliminando retención en memoria al regenerar modales o selects dinámicos.
  - Eliminación del doble renderizado DOM en selección y en `actualizarOpcionesSelect()`, delegando la actualización visual en el flujo único del evento `change`.
  - Inserción batch de nodos `<option>` mediante `document.createDocumentFragment()` en un solo reflow.
  - Reposicionamiento de dropdowns en `scroll` y `resize` regulado por `requestAnimationFrame` (`programarReposicion`).
  - Caché LRU acotado (25 términos) por instancia remota y contador incremental `secuenciaRemota` para descartar respuestas fuera de orden.
- **Scripts de página:**
  - `archivos.js`: caché de perfiles y árboles en memoria (`cachePerfiles`, `cacheArboles`) + `cacheTtlMs: 30000` en raíces/empleados.
  - `registro_beneficios.js`: guarda `cargandoFormularioEdicion` para suprimir llamadas redundantes al editar, espera secuencial correcta (`await cargarFamiliaresEmpleado()`) antes de validar soporte al marcar familiar y `cacheTtlMs: 60000` al consultar familiares del titular.
  - `registro_vacaciones.js` y `catalogo.js`: paralelización con `Promise.all` en recargas de tabla + saldo/municipios.
  - `usuarios.js`: deduplicación de promesa en vuelo `promesaPermisosPorRol` al abrir/crear usuarios.
  - `registro_ausencia.js`: `claveCancelacion` en detalle/edición/listado y recarga automática `await cargarAusencias()` tras convalidar reposo médico.
  - `editar_familiar.js` y `registrar_familiar.js`: `cacheTtlMs: 60000` al consultar datos del empleado titular (`/api/empleados/${empleadoId}`).

---

## 5. Optimizaciones de DataTables (`GestorDataTable.js` y 13 Plantillas `tabla_*.js`)

- **`GestorDataTable.js`:**
  - `deferRender: true` habilitado en tablas cliente para instanciar nodos DOM únicamente de la página visible.
  - `processing: true` y `searchDelay: 400` configurados en modo `serverSide: true` para evitar peticiones `POST` por cada pulsación de tecla.
  - Limpieza del indicador `processing(false)` cuando la última solicitud activa fue abortada.
  - Vinculación del listener delegado `alAccionar` mediante `AbortController` liberado explícitamente en `destruir()`.
  - Transformación única del selector de longitud (`longitudTransformada`) sin repetir trabajo DOM en cada `draw`, y acotamiento estricto de `window.lucide?.createIcons({ root: tablaElemento })` únicamente al árbol de la tabla en cada `draw`.
- **13 plantillas `resources/js/templates/tabla_*.js`:**
  - Marcado consistente de `orderable: false, searchable: false` en columnas de control (checkboxes de precarga, avatares/fotos, columnas calculadas no ordenables y acciones).
  - Definición uniforme de `defaultContent` (`'—'`, `'0'`, `'Sin asignar'`, etc.) en columnas de datos simples para prevenir excepciones visuales ante valores nulos.
- **Paginación Server-Side:**
  - `#tabla-beneficios` conectado a `POST /api/beneficios/datatable` (`BeneficiosService::listarDatatable()`), actualizando tarjetas de resumen y conteo pendiente directamente desde la respuesta paginada.

---

## 6. Verificación de Restricciones Cumplidas

1. **Carpeta `app/config/` intacta:** Cero archivos creados o modificados dentro de `app/config/`. Los servicios adicionales (`DashboardService`, `EmpleadoDataTableService`, `FamiliaresService`, `EmpleadoExpedienteService`, `TablasMaestrasService`, `DiscapacidadService`, `AbstractPrecargaService`) conservan resolución automática por Dice / constructores sin argumentos obligatorios sin alterar `app/config/services.php`.
2. **Cero pruebas unitarias ni de sanidad:** No se crearon ni ejecutaron tests ni suites de pruebas (`phpunit` / `composer test`).
3. **Cero migraciones:** No se creó ni ejecutó ningún archivo de migración de base de datos.
4. **Nomenclatura descriptiva:** Limpieza verificada de identificadores de una sola letra y abreviaturas (`(e)`, `(v)`, `el`, `ev`, `op`, `_d`, `_t`, `$e`, `$q`, `$f`, `$p`, `$r`, `$u`, `$a`–`$m`, etc.) en PHP, Blade (`inicio.blade.php`) y JavaScript.
5. **Estética Tailwind CSS v4 y arquitectura SOLID/DRY:** Aplicación consistente de la paleta permitida, sombra única `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`, hover unificado, badges/alertas `50/200/800`, extracción de plantillas Blade reutilizables (`components/badge_estatus.blade.php`, `components/perfil_trabajador_card.blade.php`, `components/templates/*`) y adelgazamiento modular de controladores y servicios.

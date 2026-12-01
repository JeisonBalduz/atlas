# PLAN DE ACTUALIZACIÓN ATLAS V2 — GUÍA DE EJECUCIÓN ATÓMICA

> **Ejecutor objetivo:** Gemini 4 Hydrogen (modo High)  
> **Proyecto:** Sistema de Gestión de Talento Humano **Atlas — INCES** (FlightPHP + Eloquent ORM Standalone + BladeOne + Tailwind CSS v4 + Vite + PostgreSQL + DataTables 3.1.5)  
> **Instrucción de ejecución:** Ejecutar **estrictamente en orden secuencial**, marcando `- [x]` únicamente después de completar la verificación rápida de cada micropaso. **No saltar pasos ni agrupar cambios no verificados.**

---

## REGLAS OBLIGATORIAS E INNEGOCIABLES (LEER ANTES DE CADA FASE)

### 1. Zonas Prohibidas
- **PROHIBIDO tocar archivos dentro de `app/config/` (o cualquier carpeta `config/`):** No editar `bootstrap.php`, `config.php`, `config_sample.php`, `routes.php`, `server.php`, `services.php` ni `ClavesSesion.php`.
  - *Nota técnica:* `app/config/routes.php` ya incluye `app/router/web.php`, `app/router/api.php` y `app/router/admin.php`. Toda nueva ruta se registra en `app/router/`.
  - *Nota DI:* `Dice` en `app/config/services.php` autowirea automáticamente cualquier nueva clase concreta (`Services`, `Http`, `Utils`, sub-controladores) cuyas dependencias de constructor ya estén registradas (`Engine`, `Config`, `BladeOne`, `Session`, `ConnectionInterface`, `CatalogosService`, `BeneficiosService`, `GestorDocumentos`, `ExploradorArchivosService`, `SimplePdo`) o sin parámetros obligatorios. **No se necesita tocar `services.php`.**
- **PROHIBIDO crear o ejecutar pruebas unitarias, pruebas sanitarias o tests de ningún tipo:** No crear archivos en `tests/`, no editar tests existentes, no ejecutar `phpunit`, `composer test` ni scripts de test.
- **PROHIBIDO crear o ejecutar archivos de migraciones de base de datos:** No crear archivos en `migrations/` ni ejecutar `php runway migrate`. Todo cambio debe trabajar con el esquema PostgreSQL ya existente.

### 2. Nomenclatura Estricta (PHP, Blade y JS)
- **PROHIBIDO usar letras sueltas o iniciales** como parámetros de funciones, funciones anónimas/flecha, bloques `catch`, callbacks de colección o variables de bucles.
  - Prohibido: `(e)`, `(i)`, `(v)`, `(r)`, `(p)`, `(c)`, `(d)`, `(h)`, `(m)`, `(u)`, `(q)`, `(f)`, `(a, b)`, `(_d, _t)`, `for (let i = 0; ...)`, `catch (Throwable $e)`, `foreach ($lista as $k => $v)`, `$el`, `$ev`, `$op`.
  - Obligatorio: Palabras descriptivas completas en español coherentes con el dominio: `(evento)`, `(indiceFila)`, `(valorCelda)`, `(filaRegistro)`, `(permisoItem)`, `(consulta)`, `(documento)`, `(excepcion)`, `(empleadoItem)`, `(beneficioItem)`, `(periodoItem)`, `(solicitudItem)`, `(columnaOrden)`, `(tipoRender)`.

### 3. Arquitectura DRY y SOLID sin Sobreingeniería
- **Reutilizar antes de crear:** Comprobar si el componente, helper, servicio o consulta ya existe antes de crear uno nuevo. Si existe pero está desactualizado o mal optimizado, optimizarlo en su lugar.
- **Controladores limpios (SRP):** Ningún controlador debe contener SQL complejo, validaciones extensas de entrada HTTP ni lógica de negocio duplicada. Extraer hacia `app/Services/`, `app/Utils/`, `app/http/` (validadores/extractores HTTP) o sub-controladores dedicados.
- **Uso pragmático de OOP:** Emplear clases `abstract`, clases `final` e `interface` **únicamente** donde reduzcan duplicación real y mejoren la claridad (sin capas vacías ni patrones innecesarios).
- **Documentación concisa:** Comentar brevemente en español cada acción o bloque relevante que se agregue o modifique en PHP y JS.

### 4. Estética y Tailwind CSS v4 (Estricto — Estilo Atlas / Flux)
- **Paleta única permitida:**
  - Marca: `marca` (`#052659`, escala `marca-10` a `marca-950` definida en `resources/css/input.css`).
  - Semánticos nativos: `green`, `red`, `yellow` (texto `text-yellow-900` sobre fondos claros), `sky`.
  - Neutros estructurales: fondo principal `slate-50`, bordes `slate-200`/`slate-300`, texto principal `text-zinc-900`, texto secundario `text-zinc-500`, fondos oscuros `bg-zinc-950`/`bg-zinc-900`/`bg-zinc-800`, superficies blancas `bg-white`.
  - **PROHIBIDO usar:** `emerald`, `rose`, `amber`, `indigo`, `purple`, `violet`, `blue`, `teal`, `cyan`, `orange`, `gray`, `neutral`, `stone` (tanto en clases Tailwind como en valores hex/rgba en JS).
- **Sombras obligatorias:**
  - Única sombra permitida para elevación: `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`.
  - **PROHIBIDO:** `shadow-sm`, `shadow-md`, `shadow-lg`, `shadow-xl`, `shadow-2xl`, o variantes con opacidad distinta como `rgba(0,0,0,0.08)`.
- **HTML semántico obligatorio:** Usar `<header>`, `<nav>`, `<main>`, `<section>`, `<article>`, `<aside>`, `<footer>`, `<form>`, `<dialog>`, `<fieldset>`, `<dl>` según corresponda; evitar `div-soup`.
- **Botones sólidos con hover unificado:**
  - Todos los botones de acción deben ser **sólidos** (sin fondos traslúcidos como `bg-white/10`, `bg-white/5`, ni fondos pastel `bg-yellow-50`, `bg-red-50`, ni botones fantasma con borde blanco).
  - Base obligatoria para botones CTA:
    `inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-medium shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2 cursor-pointer`
  - **Estándar unificado de variantes sólidas y hover idéntico** (todas usan `transition-all duration-200 hover:-translate-y-0.5` + oscurecimiento/aclarado sólido uniforme, eliminando `active:scale-[0.98]` inconsistente):
    - **Marca:** `bg-marca text-white hover:bg-marca-700 focus:ring-marca-500`
    - **Negro / Neutro oscuro:** `bg-zinc-900 text-white hover:bg-zinc-800 focus:ring-zinc-900` *(sobre fondos `bg-zinc-950`, usar `bg-zinc-800 text-white hover:bg-zinc-700 focus:ring-zinc-500` para contraste sólido visible)*
    - **Secundario sólido (Cancelar / Limpiar / Anterior):** `bg-slate-200 text-zinc-900 hover:bg-slate-300 focus:ring-marca-500`
    - **Éxito (Verde):** `bg-green-600 text-white hover:bg-green-700 focus:ring-green-500`
    - **Peligro (Rojo):** `bg-red-600 text-white hover:bg-red-700 focus:ring-red-500`
    - **Advertencia (Amarillo — ej. Revisar Pendientes):** `bg-yellow-400 text-zinc-900 hover:bg-yellow-500 focus:ring-yellow-500`
    - **Información (Sky):** `bg-sky-600 text-white hover:bg-sky-700 focus:ring-sky-500`
- **Badges y alertas (Regla estricta `50/200/800`):**
  - Verde: `bg-green-50 border border-green-200 text-green-800`
  - Rojo: `bg-red-50 border border-red-200 text-red-800`
  - Amarillo: `bg-yellow-50 border border-yellow-200 text-yellow-900`
  - Sky: `bg-sky-50 border border-sky-200 text-sky-800`
  - Marca: `bg-marca-50 border border-marca-200 text-marca-800`
  - Neutro: `bg-slate-50 border border-slate-200 text-zinc-800`

---

## AUDITORÍA INICIAL DEL REPOSITORIO

### A. Vistas Blade Principales (`resources/views/`) — 18 existentes + 1 nueva
| Archivo | Hallazgos clave a intervenir |
|---|---|
| `resources/views/inicio.blade.php` | Hero oscura sin `INCES` rojo y con punto final; 2 cards `bg-marca` con icono `bg-white/10`; tabla usuarios no usa diseño `registros_empleados` ni título con `INCES` rojo; botón "Asignar Familiar" es blanco outline; variables Blade `$m`, `$u`; avatares con iniciales en vez de foto del trabajador. |
| `resources/views/registros_empleados.blade.php` | Referencia de diseño de tabla; hero oscura con icono en pill, `bg-white/10`, punto final, `INCES` sin `text-red-600`; botón "Ver Carga Familiar" traslúcido `bg-white/5`; botón "Registrar Empleado" usa `hover:bg-marca-500`; cards 2/3/4 e icono de tabla con fondos traslúcidos (`bg-white/10`, `bg-green-400/20`, `bg-red-400/20`, `bg-marca-400/20`); paréntesis en Card 3 y opciones de filtro; falta tilde en `Nomina`; faltan 4 filtros avanzados (Cargo, Dependencia, Departamento, Nivel Académico, Carrera), quitar columna Código e incluir foto. |
| `resources/views/registros_familiares.blade.php` | Hero oscura con icono, `bg-white/10`, punto final, sin `INCES` rojo; botón "Directorio de Empleados" traslúcido `bg-white/5`; "Registrar Familiar" usa `hover:bg-marca-500`; Card 2 con `bg-white/10`; tabla usa `bg-slate-50 text-zinc-500` y título sin `INCES` rojo; solo tiene filtro Parentesco. |
| `resources/views/ficha_tecnica.blade.php` | Hero `bg-marca` con paréntesis y `bg-white/10`; tabla usa `bg-slate-50 text-zinc-500` y título sin `INCES` rojo; faltan columnas `Nivel Académico` y `Carrera`. |
| `resources/views/registro_vacaciones.blade.php` | Hero oscura con icono, `bg-white/10`, punto final, `INCES` sin `text-red-600`; Card 2 con `bg-white/10` y paréntesis; formulario sin `self-start h-fit` y ocupa `lg:col-span-5 xl:col-span-4` (hay que ampliar tabla); botón "Revisar Precarga Colectiva" pastel `bg-yellow-50`; falta botón negro a `/vacaciones/detalles`; tabla usa `bg-slate-50 text-zinc-500`, título sin `INCES` rojo y sin avatar; `text-emerald-700` en L457 (color prohibido); paréntesis en labels/modal. |
| `resources/views/precarga_vacaciones.blade.php` | Botón "Regresar a Vacaciones" traslúcido `bg-white/10`; paréntesis en subtítulo y modal; tabla usa `bg-slate-50 text-zinc-500`, título sin `INCES` rojo y sin avatar circular. |
| `resources/views/registro_ausencia.blade.php` | Hero oscura con icono, `bg-white/10`, punto final, sin `INCES` rojo; Card 2 con `bg-white/10`; `<section>` "Nueva Ausencia Justificada" (L70) carece de `self-start h-fit` (se estira al alto de la tabla); paréntesis en label L165; bloques internos `bg-sky-50/40` y `bg-yellow-50/50`; tabla usa `bg-slate-50 text-zinc-500`, título sin `INCES` rojo y sin avatar. |
| `resources/views/registro_asistencia.blade.php` | Hero oscura con icono, `bg-white/10`, punto final, sin `INCES` rojo; Card 2 con `bg-white/10`; paréntesis en L144 y L160; botón "Ver todas" outline; tabla usa `bg-slate-50 text-zinc-500`, título sin `INCES` rojo y sin avatar. |
| `resources/views/registro_beneficios.blade.php` | Hero oscura con icono, `bg-white/10`, punto final, paréntesis, `INCES` sin `text-red-600`; Card 2 con `bg-white/10`; botón "Revisar Pendientes" es pastel `bg-yellow-50 border-yellow-200`; botón "Cancelar edición" outline; paréntesis en L148, L193, L325; tabla usa `bg-slate-50 text-zinc-500`, título sin `INCES` rojo y sin avatar. |
| `resources/views/precarga_beneficios.blade.php` | Botón "Regresar a Beneficios" traslúcido `bg-white/10`; paréntesis en L175; tabla usa `bg-slate-50 text-zinc-500`, título sin `INCES` rojo y sin avatar mixto (foto empleado / iniciales `marca` familiar). |
| `resources/views/tabla_maestra.blade.php` | Hero oscura con icono, `bg-white/10`, punto final, sin `INCES` rojo; concordancias "Tabla Maestras" / "al Tabla Maestra seleccionado" / "del Tabla Maestra"; botón "Nuevo Registro" usa `hover:bg-marca-500`; tabla usa `bg-slate-50 text-zinc-500` y título sin `INCES` rojo. |
| `resources/views/usuarios.blade.php` | Hero oscura con icono, `bg-white/10`, punto final, sin `INCES` rojo; botón "Roles y Permisos" traslúcido `bg-white/10`; botón "Crear" usa `hover:bg-marca-500`; botones "Todos"/"Ninguno" outline; paréntesis en L276, L286; tabla usa `bg-slate-50 text-zinc-500`, título sin `INCES` rojo y sin avatar. |
| `resources/views/roles_permisos.blade.php` | Hero oscura con icono, `bg-white/10`, punto final, sin `INCES` rojo; botón "Ir a Usuarios" traslúcido `bg-white/10`; botón "Nuevo Rol" usa `hover:bg-marca-500`; Card 2 con `bg-white/10`; botones "Todos"/"Ninguno" outline; tabla usa `bg-slate-50 text-zinc-500` y título sin `INCES` rojo. |
| `resources/views/archivos.blade.php` | Hero oscura con icono, `bg-white/10`, punto final, sin `INCES` rojo; tarjeta perfil trabajador reutilizable para modal de vacaciones. |
| `resources/views/editar_empleado.blade.php` | Hero oscura con icono, `bg-white/10`, punto final, sin `INCES` rojo; botón "Volver a Empleados" traslúcido `bg-white/10`; botón "Familiares" usa `hover:bg-marca-500`; botón eliminar teléfono pastel `bg-red-50`; Card 2 con `bg-white/10`; paréntesis en L118, L341, L660; fondos traslúcidos en L474, L667. |
| `resources/views/editar_familiar.blade.php` | Hero oscura con icono, `bg-white/10`, punto final, sin `INCES` rojo; botón "Volver a Familiares" traslúcido `bg-white/10`; botón discapacidad activo pastel `bg-red-50`; Card 2 con `bg-white/10`; paréntesis en L170. |
| `resources/views/registrar_empleado.blade.php` | Botón "Anterior" outline blanco; botones paso faltan `cursor-pointer` y hover unificado. |
| `resources/views/registrar_familiar.blade.php` | Botones "Volver al listado" y "Limpiar" outline blanco; paréntesis en L251, L264, L280. |
| `resources/views/autenticacion.blade.php` | Botón "Iniciar Sesión" usa `shadow-sm` y `focus-visible:outline`. |
| *(NUEVA)* `resources/views/detalles_vacaciones.blade.php` | Nueva vista general de Detalles de Vacaciones (individuales + colectivas), filtros por Año, Cédula y Nombre, botón "Ver" color `marca` fuera de tabla y modal grande de historial por empleado. |

### B. Componentes y Layouts Blade (`resources/views/components/` y `resources/views/layouts/`)
- `resources/views/components/contenedor_tabla.blade.php` — Estandarizar fondo de header (`bg-slate-50` sólido en vez de `bg-slate-50/70`) y caja de icono sólida (`rounded-xl bg-marca-100 text-marca-800`).
- `resources/views/components/modal.blade.php` — Unificar botones (sólidos + hover unificado) y pie `bg-slate-50` sólido.
- `resources/views/components/modal_alerta_confirmacion.blade.php` — Unificar botones sólidos + hover unificado.
- `resources/views/components/tarjeta_recaudo.blade.php` — Quitar paréntesis (L52), reemplazar fondos traslúcidos (`bg-*-50/40`, `bg-*-400/20`), agregar focus ring y hover unificado al botón (L63-68).
- `resources/views/components/templates/form_discapacidad.blade.php` — Quitar paréntesis (L89).
- `resources/views/layouts/menu_lateral.blade.php` — Agregar enlace a `/vacaciones/detalles` bajo Vacaciones.
- `resources/views/layouts/permiso_acceso.blade.php` — Reemplazar `shadow-sm`, `transition-colors` y agregar focus ring al botón "Regresar".
- *(NUEVOS)* `resources/views/components/badge_estatus.blade.php`, `resources/views/components/perfil_trabajador_card.blade.php`, y plantillas `<template>` estáticas en `resources/views/components/templates/` (`estados_modal.blade.php`, `form_validar_reposo.blade.php`, `modal_familiares_empleado.blade.php`, `detalle_vacaciones.blade.php`, `grupos_permisos.blade.php`, `fila_telefono_empleado.blade.php`, `tarjeta_recaudo_dinamica.blade.php`).

### C. Scripts, Templates y Componentes JS (`resources/js/`)
- **Core / Clases (`resources/js/class/`):** `GestorDataTable.js` (falta `deferRender`, `searchDelay`, listener leak en `destruir()`, triple llamada global a `lucide.createIcons()`), `Solicitud.js` (falta caché TTL, deduplicación in-flight, `AbortSignal.any`, timeout), `validator/InputUI.js` (color prohibido `emerald-500`).
- **Componentes UI (`resources/js/components/`):** `variantes.js` (badges traslúcidos `400/20`, falta variante `sky` en `VARIANTES_BOTON_ACCION`, hover sin unificar), `badge/crearBadge.js` (regla 50/200/800 + escape HTML), `botones/crearBotonAccion.js` (`shadow-sm`, `active:scale-[0.98]`), `dropdown/crearDropdownAcciones.js` (`active:scale-[0.98]`, trigger outline), `modal/Modal.js` (doble `createIcons`), `modal/confirmarAccion.js` (bug de closure `resolverActual` al reutilizar), `modal/abrirModalFamiliaresEmpleado.js` (`shadow-sm`, HTML inline), `select/selectPersonalizado.js` (leak de listener `document`, doble render, scroll sin rAF, `0.08` shadow, variables `q`/`el`/`ev`/`op`), `toast/toast.js` & `toastConfig.js` (colores prohibidos `emerald`/`rose`/`amber`/`indigo` y shadow `0.08`), `cargando.js` (strings hardcodeados e inline `style`), `pasoMultiple/pasoMultiple.js` (`window.alert`), `alerta/alerta.js` (`createIcons` innecesario).
- **Utils (`resources/js/utils/`):** `html.js` (ampliar con `renderAvatarTrabajador`, `renderAvatarInicialesFamiliar`, `renderAvatarPersona`, quitar `p`/`p1`/`p2`), `calcularDiasHabiles.js` (variables de 1 letra `a`..`m`), `calcularDiasEntreFechas.js` (`f1`/`f2`), `formatearFecha.js` (`dd`/`mm`). *(Nuevos: `gestorPrecarga.js`, `ubicacionSelects.js`, `edadHelpers.js`, `domHelpers.js`, `crearBadgeEstatus.js` en `components/badge/`).*
- **Templates DataTables (`resources/js/templates/` — 12 existentes + 1 nuevo):** `tabla_empleados.js`, `tabla_ficha_tecnica.js`, `tabla_familiares.js`, `tabla_vacaciones.js`, `tabla_precarga_vacaciones.js`, `tabla_ausencias.js`, `tabla_asistencia.js`, `tabla_beneficios.js`, `tabla_precarga_beneficios.js`, `tabla_catalogo.js` (25 títulos "Catálogo de ..."), `tabla_usuarios.js`, `tabla_roles.js`, y *(NUEVO)* `tabla_detalles_vacaciones.js`.
- **Scripts de página (`resources/js/*.js` — 20 existentes + 1 nuevo):** Especial foco en `registro_beneficios.js` (bug de cierre de modal masivo + llamadas redundantes), `registros_empleados.js` (6 filtros + orden), `registros_familiares.js` (nuevos filtros), `catalogo.js` (textos "catálogo" + paralelización), `registro_vacaciones.js` (paralelización + limpieza paréntesis), `archivos.js` (caché + perfil compartido), `inicio.js` (evitar doble carga SSR+AJAX), `usuarios.js`, `menuLateral.js`, `precarga_beneficios.js`, `precarga_vacaciones.js`, `registro_ausencia.js`, `editar_empleado.js`, `editar_familiar.js`, `registrar_familiar.js`, `registroEmpleado.js`, `roles_permisos.js`, y *(NUEVO)* `detalles_vacaciones.js`.

### D. Backend PHP (`app/`) — Sin tocar `app/config/`
- **Routers:** `app/router/web.php` (agregar `GET /vacaciones/detalles`), `app/router/api.php` (agregar endpoints de detalles de vacaciones e historial individual, y delegar documentos si se extrae sub-controlador).
- **Controladores críticos a adelgazar (`app/Controller/`):**
  - `EditarEmpleadoController.php` (843 líneas) -> extraer a `EmpleadoExpedienteService`, `DiscapacidadService`, `ValidadorDireccionHttp`, `ValidadorTelefonoHttp`.
  - `RegistrosEmpleadosController.php` (803 líneas) -> extraer documentos a `DocumentosController`, discapacidad a `DiscapacidadService`, DataTable compartido a `EmpleadoDataTableService`; agregar 3 nuevos filtros y pasar 3 catálogos en `render()`.
  - `RegistroVacacionesController.php` (557 líneas) -> extraer precarga/detalles o agregar acciones limpias delegadas a `VacacionesService` (y/o sub-controlador `DetallesVacacionesController`).
  - `TablasMaestrasController.php` (499 líneas) -> extraer a `TablasMaestrasService`, eliminar hack `$_POST` en `limpiarQuery()`, reemplazar 15 mensajes `"catálogo"` por `"Tabla Maestra"`.
  - `EditarFamiliarController.php` (492 líneas) & `RegistrarFamiliarController.php` (382 líneas) -> extraer lógica duplicada a `FamiliaresService` y `DiscapacidadService`.
  - `RegistrosFamiliaresController.php` (463 líneas) -> agregar nuevos filtros en `datatable()` y `render()`, eliminar `empleado.cargo` no usado, delegar discapacidad e integridad referencial a servicios.
  - `RegistroBeneficiosController.php` (440 líneas) -> mover `cargaMasiva()` a `BeneficiosService`, eliminar `$_FILES` directo, optimizar `renderPrecarga()`.
  - `RegistroAusenciaController.php` (425 líneas) -> mover cruces/transacciones a `AusenciasRepososService`, corregir desalineación >250.
  - `InicioController.php` (251 líneas) -> extraer consultas optimizadas a `DashboardService`.
  - `FichaTecnicaController.php` (192 líneas) -> agregar `nivelAcademico` y `carrera` en `datatable()`, reutilizar `EmpleadoDataTableService` y `EmpleadosService::obtenerFichaTecnica()`.
  - `BaseController.php` (122 líneas) -> añadir `responderExcepcion()`, `parsearListaIdsEnteros()`, `archivoSubido()`.
  - `SesionController.php` (135 líneas) -> consolidar 4 roundtrips de login.
- **Servicios y Utilidades (`app/Services/`, `app/http/`, `app/Utils/`):** `DataTableEloquent.php`, `BeneficiosService.php`, `VacacionesService.php`, `ExploradorArchivosService.php`, `AusenciasRepososService.php`, `AsistenciaService.php`, `UsuariosService.php`, `CatalogosService.php`, `EmpleadosService.php`, `AutentecionSesion.php`, `ContextoSesion.php`, `app/http/LimpiarInputs.php`, `app/Utils/Config.php`.

---

## FASE 1: ESTANDARIZACIÓN VISUAL GLOBAL (BOTONES, CARDS, TABLAS Y BADGES)

### 1.1 Botones Sólidos, Hover Unificado y Limpieza de Sombras/Colores Prohibidos

- [x] **1.1.1 — Crear componente Blade reutilizable de botón sólido estándar**
  - **Archivo:** `resources/views/components/boton.blade.php` *(crear)*
  - **Acción:** Crear componente parametrizable (`tipo` = `'button'|'submit'|'reset'|'link'`, `href`, `id`, `variante` = `'marca'|'negro'|'oscuro'|'secundario'|'green'|'red'|'yellow'|'sky'`, `icono`, `texto`, `clasesExtra`, `atributos`) que aplique siempre `inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-medium shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2 cursor-pointer` con el mapa de variantes sólidas definido en la Cabecera.
  - **Verificación:** Confirmar que no usa `shadow-sm`/`shadow-md`/`shadow-lg`, ni fondos traslúcidos, ni colores fuera de la paleta.

- [x] **1.1.2 — Estandarizar variantes de botones y badges en `variantes.js`**
  - **Archivo:** `resources/js/components/variantes.js` (L5-45)
  - **Acción:** Actualizar `VARIANTES_BOTON_MODAL` y `VARIANTES_BOTON_ACCION` para agregar la variante faltante `sky` (`bg-sky-600 hover:bg-sky-700 text-white focus:ring-sky-500`), agregar variante `secundario` (`bg-slate-200 hover:bg-slate-300 text-zinc-900 focus:ring-marca-500`), cambiar `focus-visible:outline-*` por `focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-*`, y unificar `hover:-translate-y-0.5` en todas las variantes.
  - **Verificación:** Verificar que `VARIANTES_BOTON_ACCION` contiene exactamente `marca`, `zinc`, `red`, `green`, `yellow`, `sky` y `secundario`, todas con fondo sólido y el mismo efecto hover.

- [x] **1.1.3 — Eliminar `shadow-sm` y `active:scale-[0.98]` en `crearBotonAccion.js`**
  - **Archivo:** `resources/js/components/botones/crearBotonAccion.js` (L19-28)
  - **Acción:** Reemplazar `shadow-sm` por `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`, quitar `active:scale-[0.98]`, aplicar `transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2`, y cambiar el pill contador `bg-white/20` (L27) por un fondo sólido de alto contraste (`bg-zinc-900 text-white` en variante `yellow`, y `bg-marca-900 text-white` / `bg-zinc-950 text-white` en variantes oscuras).
  - **Verificación:** Inspeccionar el archivo y confirmar 0 ocurrencias de `shadow-sm`, `bg-white/20` o `active:scale-[0.98]`.

- [x] **1.1.4 — Convertir el trigger de `crearDropdownAcciones.js` a botón sólido con hover unificado**
  - **Archivo:** `resources/js/components/dropdown/crearDropdownAcciones.js` (L109-125)
  - **Acción:** Cambiar el botón trigger de outline blanco (`border-slate-300 bg-white text-zinc-900 hover:bg-slate-50`) a botón sólido (`bg-zinc-900 text-white hover:bg-zinc-800` para variante por defecto, `bg-yellow-400 text-zinc-900 hover:bg-yellow-500` para variante `yellow`), quitar `active:scale-[0.98]` y añadir `transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2`.
  - **Verificación:** Confirmar que el trigger conserva `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`, es completamente sólido y tiene `hover:-translate-y-0.5`.

- [x] **1.1.5 — Unificar botones de `components/modal.blade.php`**
  - **Archivo:** `resources/views/components/modal.blade.php` (L26-30, L70-85)
  - **Acción:** Cambiar el botón cancelar (L73) de outline blanco (`border border-slate-300 bg-white ... hover:bg-slate-100`) a secundario sólido (`bg-slate-200 text-zinc-900 shadow-[0_15px_30px_rgba(0,0,0,0.05)] hover:bg-slate-300 hover:-translate-y-0.5`), y agregar `duration-200 hover:-translate-y-0.5` al botón confirmar (L82) y variante `negro` en `$variantesConfirmar`.
  - **Verificación:** Comprobar que ambos botones del footer de todos los modales son sólidos con el mismo hover.

- [x] **1.1.6 — Unificar botones de `components/modal_alerta_confirmacion.blade.php`**
  - **Archivo:** `resources/views/components/modal_alerta_confirmacion.blade.php` (L14-21, L51-66)
  - **Acción:** Cambiar la variante `neutro` del botón cancelar (L15) de `border border-slate-300 bg-white` a `bg-slate-200 text-zinc-900 shadow-[0_15px_30px_rgba(0,0,0,0.05)] hover:bg-slate-300 focus:ring-marca-500` y añadir `duration-200 hover:-translate-y-0.5` a ambos botones (L55, L63).
  - **Verificación:** Revisar líneas 14-66 y confirmar botones sólidos y hover unificado.

- [x] **1.1.7 — Convertir "Revisar Pendientes" a botón sólido amarillo en `registro_beneficios.blade.php`**
  - **Archivo:** `resources/views/registro_beneficios.blade.php` (L230-245, L274-290)
  - **Acción:** En `#btn-revisar-pendientes-beneficio` (L274-282), reemplazar `border border-yellow-200 bg-yellow-50 text-yellow-900 hover:bg-yellow-100` por botón sólido `bg-yellow-400 text-zinc-900 hover:bg-yellow-500 hover:-translate-y-0.5 duration-200` y el badge contador `#badge-pendientes-beneficio` (L281) a `bg-zinc-900 text-white`. En `#btn-cancelar-edicion-beneficio` (L241), pasar a `bg-slate-200 text-zinc-900 hover:bg-slate-300 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2`. En submit (L232) y `#btn-carga-masiva-beneficio` (L286), quitar `active:scale-[0.98]` y añadir `duration-200 hover:-translate-y-0.5`.
  - **Verificación:** Comprobar visualmente en el markup que los 4 botones de la vista son sólidos y comparten `hover:-translate-y-0.5`.

- [x] **1.1.8 — Estandarizar botones de `registros_empleados.blade.php` ("Registrar Empleado" y "Ver Carga Familiar")**
  - **Archivo:** `resources/views/registros_empleados.blade.php` (L34-48)
  - **Acción:** En "Ver Carga Familiar" (L36), reemplazar `border border-white/15 bg-white/5 hover:bg-white/10` por sólido `bg-zinc-800 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-zinc-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-zinc-500 focus:ring-offset-2 focus:ring-offset-zinc-950`. En "Registrar Empleado" (L44), cambiar `hover:bg-marca-500 active:scale-[0.98]` por el hover unificado `duration-200 hover:bg-marca-700 hover:-translate-y-0.5`.
  - **Verificación:** Verificar que ningún botón en la cabecera oscura es traslúcido y que "Registrar Empleado" usa exactamente `hover:bg-marca-700 hover:-translate-y-0.5`.

- [x] **1.1.9 — Estandarizar botones de `registros_familiares.blade.php`**
  - **Archivo:** `resources/views/registros_familiares.blade.php` (L34-48)
  - **Acción:** En "Directorio de Empleados" (L36), cambiar `border-white/15 bg-white/5 hover:bg-white/10` por sólido `bg-zinc-800 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-zinc-700 hover:-translate-y-0.5 focus:ring-zinc-500`. En "Registrar Familiar" (L44), reemplazar `hover:bg-marca-500 active:scale-[0.98]` por `duration-200 hover:bg-marca-700 hover:-translate-y-0.5`.
  - **Verificación:** Confirmar 0 clases `bg-white/5` y hover unificado.

- [x] **1.1.10 — Estandarizar botones de `registro_vacaciones.blade.php`**
  - **Archivo:** `resources/views/registro_vacaciones.blade.php` (L200-206, L240-258)
  - **Acción:** En `#btn-revisar-precarga-colectivas` (L243), cambiar `border-yellow-200 bg-yellow-50 text-yellow-900 hover:bg-yellow-100` a sólido `bg-yellow-400 text-zinc-900 hover:bg-yellow-500 hover:-translate-y-0.5 duration-200` (badge interior `bg-zinc-900 text-white`). En submit (L202) y `#btn-vacaciones-colectivas` (L254), reemplazar `active:scale-[0.98]` por `duration-200 hover:-translate-y-0.5`.
  - **Verificación:** Confirmar botones sólidos y hover idéntico al resto del sistema.

- [x] **1.1.11 — Estandarizar botones en `precarga_beneficios.blade.php`**
  - **Archivo:** `resources/views/precarga_beneficios.blade.php` (L34-40, L89-96, L130-155)
  - **Acción:** Cambiar "Regresar a Beneficios" (L36) de traslúcido `border-white/20 bg-white/10 hover:bg-white/20` a sólido `bg-zinc-900 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-zinc-800 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-marca`. Añadir `duration-200 hover:-translate-y-0.5` a `#btn-agregar-persona-precarga`, `#btn-actualizar-precarga`, `#btn-aceptar-precarga` y `#btn-cancelar-precarga`.
  - **Verificación:** Confirmar 0 botones con `bg-white/10` en `precarga_beneficios.blade.php`.

- [x] **1.1.12 — Estandarizar botones en `precarga_vacaciones.blade.php`**
  - **Archivo:** `resources/views/precarga_vacaciones.blade.php` (L43-49, L75-82, L108-133)
  - **Acción:** Cambiar "Regresar a Vacaciones" (L45) de `bg-white/10` a sólido `bg-zinc-900 text-white hover:bg-zinc-800 hover:-translate-y-0.5 duration-200`. Añadir `duration-200 hover:-translate-y-0.5` a `#btn-agregar-empleado-precarga-vac`, `#btn-actualizar-precarga-vac`, `#btn-aceptar-precarga-vac` y `#btn-cancelar-precarga-vac`.
  - **Verificación:** Confirmar 0 botones con `bg-white/10` en `precarga_vacaciones.blade.php`.

- [x] **1.1.13 — Estandarizar botones en `editar_empleado.blade.php`**
  - **Archivo:** `resources/views/editar_empleado.blade.php` (L60-75, L459-464, L499-504, L693-701)
  - **Acción:** Cambiar "Familiares" (L66) `hover:bg-marca-500` -> `duration-200 hover:bg-marca-700 hover:-translate-y-0.5`; cambiar "Volver a Empleados" (L72) `bg-white/10` -> sólido `bg-zinc-800 hover:bg-zinc-700 hover:-translate-y-0.5`; añadir `w-full sm:w-auto duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2` a `#btn-agregar-telefono` (L462); cambiar botón eliminar teléfono (L501) a sólido `bg-red-600 text-white transition-all duration-200 hover:bg-red-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2`; cambiar "Cancelar" (L695) a sólido `bg-slate-200 text-zinc-900 hover:bg-slate-300 hover:-translate-y-0.5`; en "Actualizar Empleado" (L699) cambiar `active:scale-[0.98]` por `duration-200 hover:-translate-y-0.5`.
  - **Verificación:** Confirmar todos los botones de `editar_empleado.blade.php` sólidos con hover unificado.

- [x] **1.1.14 — Estandarizar botón eliminar teléfono generado dinámicamente en `editar_empleado.js`**
  - **Archivo:** `resources/js/editar_empleado.js` (L127)
  - **Acción:** Cambiar el botón eliminar teléfono de `border-red-200 bg-red-50 text-red-700 hover:bg-red-100` a sólido `bg-red-600 text-white transition-all duration-200 hover:bg-red-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2`.
  - **Verificación:** Confirmar paridad exacta entre la fila inicial Blade y las filas dinámicas JS.

- [x] **1.1.15 — Estandarizar botones en `editar_familiar.blade.php` y su toggle en `editar_familiar.js`**
  - **Archivo:** `resources/views/editar_familiar.blade.php` (L38-44, L173-178, L316-328) y `resources/js/editar_familiar.js`
  - **Acción:** Cambiar "Volver a Familiares" (L40) a sólido `bg-zinc-800 hover:bg-zinc-700 hover:-translate-y-0.5`; en `#btn-toggle-discapacidad-familiar` (L176 y su toggle JS) cambiar estado activo `bg-red-50 text-red-700` a sólido `bg-red-600 text-white hover:bg-red-700` con `duration-200 hover:-translate-y-0.5`; cambiar "Cancelar" (L318) a sólido `bg-slate-200 text-zinc-900 hover:bg-slate-300 hover:-translate-y-0.5`; en "Actualizar Familiar" (L324) cambiar `active:scale-[0.98]` por `duration-200 hover:-translate-y-0.5`.
  - **Verificación:** Confirmar 0 botones pastel ni traslúcidos en `editar_familiar`.

- [x] **1.1.16 — Estandarizar botones en `registrar_familiar.blade.php`**
  - **Archivo:** `resources/views/registrar_familiar.blade.php` (L29-35, L283-288, L392-405)
  - **Acción:** Pasar "Volver al listado" (L31) y "Limpiar" (L394) de outline blanco a sólido `bg-slate-200 text-zinc-900 hover:bg-slate-300 hover:-translate-y-0.5 duration-200`; añadir `duration-200 hover:-translate-y-0.5` (sin `active:scale-[0.98]`) a `#btn-toggle-discapacidad-familiar` (L286) y "Guardar Familiar" (L401).
  - **Verificación:** Confirmar todos los botones de `registrar_familiar.blade.php` sólidos y con hover unificado.

- [x] **1.1.17 — Estandarizar botones en `registrar_empleado.blade.php`**
  - **Archivo:** `resources/views/registrar_empleado.blade.php` (L381-393)
  - **Acción:** Cambiar "Anterior" (L382) a sólido `bg-slate-200 text-zinc-900 hover:bg-slate-300 hover:-translate-y-0.5 duration-200 cursor-pointer`; en "Siguiente" (L390) quitar `active:scale-[0.98]` y añadir `duration-200 hover:-translate-y-0.5 cursor-pointer`.
  - **Verificación:** Confirmar ambos botones sólidos con `cursor-pointer` y `hover:-translate-y-0.5`.

- [x] **1.1.18 — Estandarizar botones en `registro_asistencia.blade.php`**
  - **Archivo:** `resources/views/registro_asistencia.blade.php` (L170-186, L210-216)
  - **Acción:** En "Entrada" (L173) y "Salida" (L182) reemplazar `active:scale-[0.98]` por `duration-200 hover:-translate-y-0.5`; cambiar "Ver todas" (L213) a sólido `w-full sm:w-auto bg-zinc-900 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] hover:bg-zinc-800 hover:-translate-y-0.5 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-zinc-900 focus:ring-offset-2`.
  - **Verificación:** Confirmar los 3 botones de asistencia sólidos y con hover unificado.

- [x] **1.1.19 — Estandarizar botones en `registro_ausencia.blade.php`**
  - **Archivo:** `resources/views/registro_ausencia.blade.php` (L244-250, L264-266)
  - **Acción:** En submit "Registrar Ausencia" (L246) cambiar `active:scale-[0.98]` por `duration-200 hover:-translate-y-0.5`; en los 3 filtros `.btn-filtro-ausencia` (L264-266) añadir `focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2`.
  - **Verificación:** Confirmar hover unificado y focus ring en todos los botones de `registro_ausencia.blade.php`.

- [x] **1.1.20 — Estandarizar botones en `usuarios.blade.php` y `usuarios.js`**
  - **Archivo:** `resources/views/usuarios.blade.php` (L43-56, L107-109, L203-208) y `resources/js/usuarios.js` (L107-108)
  - **Acción:** Cambiar "Roles y Permisos" (L44) a sólido `bg-zinc-800 hover:bg-zinc-700 hover:-translate-y-0.5`; "Crear" (L52) `hover:bg-marca-500` -> `duration-200 hover:bg-marca-700 hover:-translate-y-0.5`; añadir focus ring a `.btn-filtro-usuario` (L107-109); pasar "Todos"/"Ninguno" (L203-208 y `usuarios.js:107-108`) a sólido `bg-slate-200 text-zinc-900 hover:bg-slate-300 hover:-translate-y-0.5 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2`.
  - **Verificación:** Confirmar 0 botones traslúcidos ni outline en `usuarios.blade.php` y `usuarios.js`.

- [x] **1.1.21 — Estandarizar botones en `roles_permisos.blade.php`**
  - **Archivo:** `resources/views/roles_permisos.blade.php` (L43-56, L122-127, L164-171)
  - **Acción:** Cambiar "Ir a Usuarios" (L44) a sólido `bg-zinc-800 hover:bg-zinc-700 hover:-translate-y-0.5`; "Nuevo Rol" (L52) `hover:bg-marca-500` -> `duration-200 hover:bg-marca-700 hover:-translate-y-0.5`; "Todos"/"Ninguno" (L122-127) a sólido `bg-slate-200 text-zinc-900 hover:bg-slate-300 hover:-translate-y-0.5 transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2`; "Guardar Permisos del Rol" (L167) quitar `active:scale-[0.98]` y añadir `duration-200 hover:-translate-y-0.5`.
  - **Verificación:** Confirmar 0 botones traslúcidos ni outline en `roles_permisos.blade.php`.

- [x] **1.1.22 — Estandarizar botones en `tabla_maestra.blade.php` y `archivos.blade.php`**
  - **Archivo:** `resources/views/tabla_maestra.blade.php` (L35-42) y `resources/views/archivos.blade.php` (L51-58)
  - **Acción:** En `tabla_maestra.blade.php:38` cambiar `#btn-nuevo-catalogo` de `hover:bg-marca-500 active:scale-[0.98]` a `duration-200 hover:bg-marca-700 hover:-translate-y-0.5`. En `archivos.blade.php:54` añadir `duration-200 hover:-translate-y-0.5` a `#btn-explorador-todos`.
  - **Verificación:** Confirmar hover unificado en ambos botones principales.

- [x] **1.1.23 — Estandarizar botones en `inicio.blade.php`**
  - **Archivo:** `resources/views/inicio.blade.php` (L33-41, L197-199, L226-228)
  - **Acción:** Cambiar "Asignar Familiar" (L34) de blanco outline a sólido `bg-zinc-900 text-white hover:bg-zinc-800 hover:-translate-y-0.5 duration-200`; añadir `duration-200 hover:-translate-y-0.5` a "Registrar Empleado" (L38); convertir "Ver bitácora" (L197) y "Ver todos" (L226) en botones sólidos compactos (`bg-slate-200 text-zinc-900 hover:bg-slate-300 hover:-translate-y-0.5 px-3 py-1.5 rounded-lg transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2`).
  - **Verificación:** Confirmar los 4 botones de `inicio.blade.php` sólidos con hover unificado.

- [x] **1.1.24 — Estandarizar botones en `autenticacion.blade.php`, `layouts/permiso_acceso.blade.php` y `components/tarjeta_recaudo.blade.php`**
  - **Archivo:** `resources/views/autenticacion.blade.php` (L78-82), `resources/views/layouts/permiso_acceso.blade.php` (L79-82), `resources/views/components/tarjeta_recaudo.blade.php` (L63-68)
  - **Acción:** En `autenticacion.blade.php:78` reemplazar `shadow-sm active:scale-[0.98] focus-visible:outline*` por `shadow-[0_15px_30px_rgba(0,0,0,0.05)] hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-zinc-900 focus:ring-offset-2 cursor-pointer`. En `permiso_acceso.blade.php:79` añadir `type="button"`, reemplazar `shadow-sm transition-colors` por `shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-zinc-900 focus:ring-offset-2`. En `tarjeta_recaudo.blade.php:65` añadir `duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2`.
  - **Verificación:** Confirmar 0 `shadow-sm` en los 3 archivos.

- [x] **1.1.25 — Estandarizar botones inline en `tabla_ficha_tecnica.js`, `tabla_empleados.js` y `abrirModalFamiliaresEmpleado.js`**
  - **Archivo:** `resources/js/templates/tabla_ficha_tecnica.js` (L71-81), `resources/js/templates/tabla_empleados.js` (L260, L277), `resources/js/components/modal/abrirModalFamiliaresEmpleado.js` (L25)
  - **Acción:** En `tabla_ficha_tecnica.js:71-81` reemplazar el `<button>` manual por llamada a `crearBotonAccion(...)`. En `tabla_empleados.js:260,277` y `abrirModalFamiliaresEmpleado.js:25`, reemplazar `shadow-sm active:scale-[0.98]` por `shadow-[0_15px_30px_rgba(0,0,0,0.05)] hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2`.
  - **Verificación:** Buscar `shadow-sm`, `shadow-md`, `shadow-lg`, `shadow-xl` en todo `resources/` y confirmar 0 coincidencias.

- [x] **1.1.26 — Eliminar color prohibido `emerald` en `InputUI.js` y `registro_vacaciones.blade.php`**
  - **Archivo:** `resources/js/class/validator/InputUI.js` (L8) y `resources/views/registro_vacaciones.blade.php` (L457)
  - **Acción:** Cambiar `border-emerald-500`, `focus:border-emerald-500`, `focus:ring-emerald-500` por `border-green-500`, `focus:border-green-500`, `focus:ring-green-500` en `InputUI.js`; cambiar `text-emerald-700` por `text-green-800` en `registro_vacaciones.blade.php:457`.
  - **Verificación:** Buscar `emerald` en `resources/` y confirmar 0 coincidencias.

- [x] **1.1.27 — Alinear colores y sombra de `toastConfig.js`, `toast.js` y `selectPersonalizado.js` a la paleta estricta**
  - **Archivo:** `resources/js/components/toast/toastConfig.js` (L6, L13, L21, L29), `resources/js/components/toast/toast.js` (L25), `resources/js/components/select/selectPersonalizado.js` (L463, L493)
  - **Acción:** En `toastConfig.js` reemplazar hex de emerald/rose/amber/indigo por los tonos oficiales Tailwind `green-600` (`#16a34a`), `red-600` (`#dc2626`), `yellow-500` (`#eab308`) y `sky-600` (`#0284c7`). En `toast.js:25` y `selectPersonalizado.js:463,493`, cambiar `rgba(0,0,0,0.08)` por `rgba(0,0,0,0.05)`.
  - **Verificación:** Buscar `0.08)` y `#059669|#e11d48|#d97706|#4f46e5` en `resources/js/` y confirmar 0 coincidencias.

---

### 1.2 Fondos Sólidos en Iconos de Cards y Tablas

- [x] **1.2.1 — Reemplazar fondo traslúcido en componente global `contenedor_tabla.blade.php`**
  - **Archivo:** `resources/views/components/contenedor_tabla.blade.php` (L3, L12)
  - **Acción:** Cambiar `$iconoCaja` default (L3) a `'rounded-xl bg-marca-100 text-marca-800'` (fondo sólido sin transparencia) y cambiar el header (L12) `bg-slate-50/70` a `bg-slate-50` sólido.
  - **Verificación:** Confirmar 0 clases con opacidad `/` en `contenedor_tabla.blade.php`.

- [x] **1.2.2 — Reemplazar fondos traslúcidos de iconos en `registros_empleados.blade.php`**
  - **Archivo:** `resources/views/registros_empleados.blade.php` (L56, L70, L84, L98)
  - **Acción:**
    - Card 2 (`bg-marca`, L56): cambiar `bg-white/10 text-marca-100` -> `bg-marca-700 text-white`.
    - Card 3 (L70): cambiar `bg-green-400/20 text-green-800` -> `bg-green-100 text-green-800`.
    - Card 4 (L84): cambiar `bg-red-400/20 text-red-800` -> `bg-red-100 text-red-800` (y alinear contador L89 `text-yellow-900` -> `text-red-800`).
    - Tabla (L98): quitar override `bg-marca-400/20` (usar default sólido `rounded-xl bg-marca-100 text-marca-800`).
  - **Verificación:** Buscar `/10` y `/20` en `registros_empleados.blade.php` y confirmar 0 resultados en iconos.

- [x] **1.2.3 — Reemplazar fondos traslúcidos de iconos en `inicio.blade.php`**
  - **Archivo:** `resources/views/inicio.blade.php` (L52, L62, L72, L82, L92, L102, L144, L178, L204)
  - **Acción:** En las 2 cards `bg-marca` (L144 y L178), reemplazar `bg-white/10 text-marca-200` por sólido `bg-marca-700 text-white`. En las 6 cards métricas (L52..L102), cambiar `bg-zinc-50 text-zinc-700` por `bg-slate-100 text-marca-800` para contraste sólido consistente. En tabla usuarios (L232, L242), reemplazar `bg-zinc-50/50` por `bg-slate-50`.
  - **Verificación:** Confirmar 0 `bg-white/10` en contenedores de iconos de `inicio.blade.php`.

- [x] **1.2.4 — Reemplazar fondos traslúcidos de iconos en `registro_vacaciones.blade.php`, `registro_ausencia.blade.php`, `registro_asistencia.blade.php` y `registro_beneficios.blade.php`**
  - **Archivo:** `resources/views/registro_vacaciones.blade.php` (L52, L66), `resources/views/registro_ausencia.blade.php` (L41, L57, L176, L204), `resources/views/registro_asistencia.blade.php` (L47, L63), `resources/views/registro_beneficios.blade.php` (L38, L52)
  - **Acción:**
    - En todas las Card 2 (`bg-marca`): cambiar `bg-white/10 text-marca-100` por sólido `bg-marca-700 text-white` (`rounded-xl`).
    - En todas las Card 3 (blancas): usar fondos sólidos `bg-sky-100 text-sky-800` (vacaciones L66), `bg-yellow-100 text-yellow-900` (ausencias L57 y asistencia L63), `bg-green-100 text-green-800` (beneficios L52), todos `rounded-xl`.
    - En `registro_ausencia.blade.php` L176 y L204: cambiar `bg-sky-50/40` -> `bg-sky-50` y `bg-yellow-50/50` -> `bg-yellow-50` (y `registro_ausencia.js:88` `bg-yellow-50/50` -> `bg-yellow-50`).
  - **Verificación:** Confirmar 0 fondos traslúcidos en iconos y bloques de las 4 vistas.

- [x] **1.2.5 — Reemplazar fondos traslúcidos de iconos en `registros_familiares.blade.php`, `roles_permisos.blade.php`, `usuarios.blade.php`, `precarga_beneficios.blade.php`, `precarga_vacaciones.blade.php`, `archivos.blade.php` y `ficha_tecnica.blade.php`**
  - **Archivo:** `resources/views/registros_familiares.blade.php` (L56, L70), `resources/views/roles_permisos.blade.php` (L64, L78, L136), `resources/views/usuarios.blade.php` (L64, L78), `resources/views/precarga_beneficios.blade.php` (L25, L48), `resources/views/precarga_vacaciones.blade.php` (L32, L57), `resources/views/archivos.blade.php` (L105), `resources/views/ficha_tecnica.blade.php` (L25, L33)
  - **Acción:**
    - `registros_familiares.blade.php`: L56 `bg-white/10` -> `rounded-xl bg-marca-700 text-white`; L70 `bg-sky-50` -> `rounded-xl bg-sky-100 text-sky-800`.
    - `roles_permisos.blade.php`: L64 `bg-white/10` -> `rounded-xl bg-marca-700 text-white`; L78 `bg-green-50` -> `rounded-xl bg-green-100 text-green-800`; L136 `bg-slate-50/70` -> `bg-slate-50`.
    - `usuarios.blade.php`: L64 -> `rounded-xl bg-marca-100 text-marca-800`; L78 -> `rounded-xl bg-red-100 text-red-800`.
    - `precarga_beneficios.blade.php`: L25 `bg-white/10` -> `bg-marca-700 text-white`; L48 -> `rounded-xl bg-sky-100 text-sky-800`.
    - `precarga_vacaciones.blade.php`: L32 `bg-white/10` -> `bg-marca-700 text-white`; L57 -> `rounded-xl bg-sky-100 text-sky-800`.
    - `archivos.blade.php`: L105 -> `rounded-xl bg-marca-100 text-marca-800`.
    - `ficha_tecnica.blade.php`: L25 `bg-white/10` -> `bg-marca-700 text-white`; L33 subcard `bg-white/10 border-white/15` -> `bg-marca-700 border-marca-600`.
  - **Verificación:** Confirmar 0 iconos con `bg-white/10` en todas estas vistas.

- [x] **1.2.6 — Reemplazar fondos traslúcidos en `editar_empleado.blade.php`, `editar_familiar.blade.php`, `registrar_familiar.blade.php`, `components/tarjeta_recaudo.blade.php` y JS de recaudos**
  - **Archivo:** `resources/views/editar_empleado.blade.php` (L83, L97, L474, L667), `resources/views/editar_familiar.blade.php` (L58, L63, L184), `resources/views/registrar_familiar.blade.php` (L293), `resources/views/components/tarjeta_recaudo.blade.php` (L6-7, L19-23), `resources/js/editar_empleado.js` (L108, L148-151, L224-226, L575-577), `resources/js/editar_familiar.js` (L64-67), `resources/js/registrar_familiar.js` (L73), `resources/js/archivos.js` (L83), `resources/js/registros_empleados.js` (L44), `resources/js/usuarios.js` (L87)
  - **Acción:** Cambiar `bg-white/10` en Card 2 de `editar_empleado` (L83, L97) y `editar_familiar` (L58, L63) a `bg-marca-700 text-white` sólido. Reemplazar todos los `bg-green-50/40`, `bg-yellow-50/40`, `bg-slate-50/40`, `bg-slate-50/70`, `bg-marca-50/40`, `bg-marca-50/50`, `bg-green-400/20`, `bg-yellow-400/20`, `bg-slate-200/70` por sus tonos sólidos exactos (`bg-green-50`, `bg-yellow-50`, `bg-slate-50`, `bg-marca-50`, `bg-green-100`, `bg-yellow-100`, `bg-slate-200`).
  - **Verificación:** Comprobar en los archivos modificados que no queda ningún fondo traslúcido en iconos ni cards (exceptuando el `backdrop:bg-zinc-900/50` del `<dialog>`).

---

### 1.3 Estandarización de Cards Negras (Bento Hero Oscura) en Todas las Vistas

> **Estándar obligatorio para TODAS las cards negras (`bg-zinc-950`):**
> 1. Quitar el `<i data-lucide="...">` superior dentro del pill de etiqueta (solo texto).
> 2. Ajustar el contenedor de la etiqueta para que ocupe **solo el ancho del texto**: `inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-zinc-200`.
> 3. Eliminar **todos los puntos (`.`)** de todos los textos dentro de la card negra.
> 4. Incluir la palabra **`INCES`** resaltada en rojo: `<span class="text-red-600 font-bold">INCES</span>`.

- [x] **1.3.1 — Actualizar Bento Hero Oscura en `registros_empleados.blade.php`**
  - **Archivo:** `resources/views/registros_empleados.blade.php` (L23-31)
  - **Acción:** Quitar `<i data-lucide="briefcase-business" ...>` (L26); cambiar el `<span>` (L25) a `inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-zinc-200`; escribir `Gestión de Personal <span class="text-red-600 font-bold">INCES</span>` (sin punto medio ni punto final); eliminar el punto final en `<p>` (L30).
  - **Verificación:** Confirmar 0 `<i data-lucide>` en el pill, presencia de `w-fit`, 0 puntos `.` en los textos del `<header>` y presencia de `<span class="text-red-600 font-bold">INCES</span>`.

- [x] **1.3.2 — Actualizar Bento Hero Oscura en `registros_familiares.blade.php`**
  - **Archivo:** `resources/views/registros_familiares.blade.php` (L23-31)
  - **Acción:** Quitar `<i data-lucide="heart-handshake" ...>` (L26); aplicar `inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-zinc-200`; escribir `Filiación y Carga Familiar <span class="text-red-600 font-bold">INCES</span>`; eliminar el punto final en `<p>` (L30).
  - **Verificación:** Confirmar sin icono en pill, `w-fit`, sin puntos `.`, y `INCES` en `text-red-600`.

- [x] **1.3.3 — Actualizar Bento Hero Oscura en `registro_vacaciones.blade.php`**
  - **Archivo:** `resources/views/registro_vacaciones.blade.php` (L37-46)
  - **Acción:** Quitar `<i data-lucide="palmtree" ...>` (L40); aplicar `inline-flex w-fit ... bg-zinc-800`; escribir `Períodos y Disfrute Vacacional <span class="text-red-600 font-bold">INCES</span>`; eliminar el punto final en `<p>` (L44) y resaltar también `INCES` en rojo si aparece en el párrafo o mantenerlo limpio en la etiqueta.
  - **Verificación:** Confirmar sin icono en pill, `w-fit`, 0 puntos `.` en el `<header>` y `INCES` en rojo.

- [x] **1.3.4 — Actualizar Bento Hero Oscura en `registro_ausencia.blade.php`**
  - **Archivo:** `resources/views/registro_ausencia.blade.php` (L26-35)
  - **Acción:** Quitar `<i data-lucide="clipboard-check" ...>` (L29); aplicar `inline-flex w-fit ... bg-zinc-800`; escribir `Control de Ausencias <span class="text-red-600 font-bold">INCES</span>`; eliminar el punto final en `<p>` (L33).
  - **Verificación:** Confirmar sin icono en pill, `w-fit`, 0 puntos `.` y `INCES` en rojo.

- [x] **1.3.5 — Actualizar Bento Hero Oscura en `registro_asistencia.blade.php`**
  - **Archivo:** `resources/views/registro_asistencia.blade.php` (L32-41)
  - **Acción:** Quitar `<i data-lucide="calendar-check-2" ...>` (L35); aplicar `inline-flex w-fit ... bg-zinc-800`; escribir `Jornada Laboral <span class="text-red-600 font-bold">INCES</span>`; eliminar el punto final en `<p>` (L39).
  - **Verificación:** Confirmar sin icono en pill, `w-fit`, 0 puntos `.` y `INCES` en rojo.

- [x] **1.3.6 — Actualizar Bento Hero Oscura en `registro_beneficios.blade.php`**
  - **Archivo:** `resources/views/registro_beneficios.blade.php` (L23-32)
  - **Acción:** Quitar `<i data-lucide="gift" ...>` (L26); aplicar `inline-flex w-fit ... bg-zinc-800`; escribir `Bienestar Social <span class="text-red-600 font-bold">INCES</span>`; en `<p>` (L30) eliminar los paréntesis y el punto final (`Asignación con validación de periodicidad contractual para entregas múltiples y control de recaudos obligatorios`).
  - **Verificación:** Confirmar sin icono en pill, `w-fit`, 0 puntos `.`, 0 paréntesis y `INCES` en rojo.

- [x] **1.3.7 — Actualizar Bento Hero Oscura en `tabla_maestra.blade.php`**
  - **Archivo:** `resources/views/tabla_maestra.blade.php` (L23-31)
  - **Acción:** Quitar `<i data-lucide="layers" ...>` (L26); aplicar `inline-flex w-fit ... bg-zinc-800`; escribir `Configuración Maestra <span class="text-red-600 font-bold">INCES</span>`; actualizar `<h1>` a `Gestión de Tablas Maestras`; eliminar el punto final en `<p>` (L30).
  - **Verificación:** Confirmar sin icono en pill, `w-fit`, 0 puntos `.` y `INCES` en rojo.

- [x] **1.3.8 — Actualizar Bento Hero Oscura en `usuarios.blade.php`**
  - **Archivo:** `resources/views/usuarios.blade.php` (L32-40)
  - **Acción:** Quitar `<i data-lucide="shield-check" ...>` (L35); aplicar `inline-flex w-fit ... bg-zinc-800`; escribir `Seguridad del Sistema <span class="text-red-600 font-bold">INCES</span>`; eliminar el punto final en `<p>` (L39).
  - **Verificación:** Confirmar sin icono en pill, `w-fit`, 0 puntos `.` y `INCES` en rojo.

- [x] **1.3.9 — Actualizar Bento Hero Oscura en `roles_permisos.blade.php`**
  - **Archivo:** `resources/views/roles_permisos.blade.php` (L32-40)
  - **Acción:** Quitar `<i data-lucide="shield-check" ...>` (L35); aplicar `inline-flex w-fit ... bg-zinc-800`; escribir `Matriz RBAC <span class="text-red-600 font-bold">INCES</span>`; eliminar el punto final en `<p>` (L39).
  - **Verificación:** Confirmar sin icono en pill, `w-fit`, 0 puntos `.` y `INCES` en rojo.

- [x] **1.3.10 — Actualizar Bento Hero Oscura en `archivos.blade.php`**
  - **Archivo:** `resources/views/archivos.blade.php` (L27-34)
  - **Acción:** Quitar `<i data-lucide="folder-open" ...>` (L29); cambiar `bg-white/10` a `bg-zinc-800` manteniendo `inline-flex w-fit`; escribir `Archivo Institucional <span class="text-red-600 font-bold">INCES</span>`; eliminar el punto final en `<p>` (L33).
  - **Verificación:** Confirmar sin icono en pill, `w-fit`, 0 puntos `.` y `INCES` en rojo.

- [x] **1.3.11 — Actualizar Bento Hero Oscura en `editar_empleado.blade.php`**
  - **Archivo:** `resources/views/editar_empleado.blade.php` (L47-57)
  - **Acción:** Quitar `<i data-lucide="user-cog" ...>` (L50); aplicar `inline-flex w-fit ... bg-zinc-800`; escribir `Actualización de Expediente <span class="text-red-600 font-bold">INCES</span>`; eliminar el punto final en `<p>` (L55).
  - **Verificación:** Confirmar sin icono en pill, `w-fit`, 0 puntos `.` y `INCES` en rojo.

- [x] **1.3.12 — Actualizar Bento Hero Oscura en `editar_familiar.blade.php`**
  - **Archivo:** `resources/views/editar_familiar.blade.php` (L28-36)
  - **Acción:** Quitar `<i data-lucide="heart-handshake" ...>` (L31); aplicar `inline-flex w-fit ... bg-zinc-800`; escribir `Carga Familiar <span class="text-red-600 font-bold">INCES</span>`; eliminar el punto final en `<p>` (L35).
  - **Verificación:** Confirmar sin icono en pill, `w-fit`, 0 puntos `.` y `INCES` en rojo.

- [x] **1.3.13 — Actualizar Card Negra de Bienvenida (`#welcome-card`) en `inicio.blade.php`**
  - **Archivo:** `resources/views/inicio.blade.php` (L122-137)
  - **Acción:** Agregar pill superior sin icono con `inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 mb-3 text-xs font-semibold uppercase tracking-wider text-zinc-200` diciendo `Talento Humano <span class="text-red-600 font-bold">INCES</span>`; en `<p id="welcome-text">` (L134) eliminar el punto final.
  - **Verificación:** Confirmar presencia de etiqueta `w-fit` sin icono, `INCES` en rojo y 0 puntos `.` dentro de `#welcome-card`.

---

### 1.4 Limpieza Global de Paréntesis `(...)` en Cards, Etiquetas, Opciones y Alertas

- [x] **1.4.1 — Quitar paréntesis en `registros_empleados.blade.php`**
  - **Archivo:** `resources/views/registros_empleados.blade.php` (L76, L123-126)
  - **Acción:** Cambiar `Nómina activa (estatus 1)` -> `Nómina activa en estatus 1`; en las opciones de `#filtro-activo-empleado`, cambiar `'Solo activos (1)'` -> `'Solo activos'`, `'Docs. pendientes (2)'` -> `'Documentos pendientes'`, `'Sin contratar (3)'` -> `'Sin contratar'`, `'Solo inactivos (0)'` -> `'Solo inactivos'`.
  - **Verificación:** Buscar `(` en textos visibles de `registros_empleados.blade.php` y confirmar 0 ocurrencias.

- [x] **1.4.2 — Quitar paréntesis en `ficha_tecnica.blade.php`, `precarga_beneficios.blade.php` y `precarga_vacaciones.blade.php`**
  - **Archivo:** `resources/views/ficha_tecnica.blade.php` (L30), `resources/views/precarga_beneficios.blade.php` (L175), `resources/views/precarga_vacaciones.blade.php` (L38, L142)
  - **Acción:**
    - `ficha_tecnica.blade.php:30`: cambiar `...registrados (activos, jubilados, pendientes e inactivos).` -> `...registrados activos, jubilados, pendientes e inactivos.`
    - `precarga_beneficios.blade.php:175`: cambiar `'Persona (Empleado o Familiar)'` -> `'Empleado o Familiar'`.
    - `precarga_vacaciones.blade.php:38`: cambiar `Revisa la nómina activa incluida ({{ ... }} días colectivos descontados · {{ ... }} días acumulados por trabajador).` -> `Revisa la nómina activa incluida con {{ $infoCol['dias_precarga_aplicados'] }} días colectivos descontados y {{ $infoCol['dias_precarga_acumulados'] }} días acumulados por trabajador.`
    - `precarga_vacaciones.blade.php:142`: cambiar `'Solo trabajadores activos en nómina (sin jubilados).'` -> `'Solo trabajadores activos en nómina sin jubilados.'`
  - **Verificación:** Confirmar 0 paréntesis en textos visibles de las 3 vistas.

- [x] **1.4.3 — Quitar paréntesis en `registro_vacaciones.blade.php`, `registro_ausencia.blade.php`, `registro_asistencia.blade.php` y `registro_beneficios.blade.php`**
  - **Archivo:** `resources/views/registro_vacaciones.blade.php` (L58, L159, L325, L400), `resources/views/registro_ausencia.blade.php` (L165), `resources/views/registro_asistencia.blade.php` (L144, L160), `resources/views/registro_beneficios.blade.php` (L148, L193, L325)
  - **Acción:**
    - `registro_vacaciones.blade.php`: L58 `Nómina activa excluyendo jubilados`; L159 `Fecha final último día hábil`; L325 `Solo nómina activa sin jubilados ni inactivos`; L400 `Fecha final último día hábil *`.
    - `registro_ausencia.blade.php:165`: `'Días de ausencia con cálculo automático'`.
    - `registro_asistencia.blade.php`: L144 `'Hora en formato 24 horas'`; L160 `'Diurno de 7:30 a.m. a 4:00 p.m.'`.
    - `registro_beneficios.blade.php`: L148 `Soporte documental PDF, JPG o PNG máximo 5 MB`; L193 `Fecha de aprobación opcional`; L325 `'Carga masiva de beneficio en precarga'`.
  - **Verificación:** Confirmar 0 paréntesis en textos visibles de las 4 vistas.

- [x] **1.4.4 — Quitar paréntesis en `editar_empleado.blade.php`, `editar_familiar.blade.php`, `registrar_familiar.blade.php`, `usuarios.blade.php`, `tarjeta_recaudo.blade.php` y `form_discapacidad.blade.php`**
  - **Archivo:** `resources/views/editar_empleado.blade.php` (L118, L341, L660), `resources/views/editar_familiar.blade.php` (L170), `resources/views/registrar_familiar.blade.php` (L251, L264, L280), `resources/views/usuarios.blade.php` (L276, L286), `resources/views/components/tarjeta_recaudo.blade.php` (L52), `resources/views/components/templates/form_discapacidad.blade.php` (L89)
  - **Acción:** Reescribir cada texto eliminando paréntesis de forma natural:
    - `editar_empleado.blade.php`: L118 `Identificación civil del trabajador que define los documentos requeridos.`; L341 `'Activo / Contratado'`, `'Pendiente de documentos'`, `'Registrado sin contratar'`, `'Inactivo'`; L660 `Evaluación automática según cargo, nivel académico y estado civil conforme al Contrato Colectivo INCES.`
    - `editar_familiar.blade.php:170` y `registrar_familiar.blade.php:280`: `Discapacidad opcional`.
    - `registrar_familiar.blade.php`: L251 `'Tomo del Acta'`; L264 `'Folio del Acta'`.
    - `usuarios.blade.php`: L276 `Nueva contraseña opcional`; L286 `PIN opcional`.
    - `tarjeta_recaudo.blade.php:52`: `'Actualizar archivo reemplaza el vigente'` / `'Adjuntar archivo PDF, JPG o PNG'`.
    - `form_discapacidad.blade.php:89`: `Certificado CONAPDIS o Informe Médico IVSS en PDF o imagen opcional`.
  - **Verificación:** Confirmar 0 paréntesis en textos visibles de estos 6 archivos Blade.

- [x] **1.4.5 — Quitar paréntesis en textos dinámicos de cards, alertas y toasts en archivos JS**
  - **Archivo:** `resources/js/editar_empleado.js` (L86, L188, L313, L368, L698, L731), `resources/js/editar_familiar.js` (L90), `resources/js/registrar_familiar.js` (L61), `resources/js/ficha_tecnica.js` (L26), `resources/js/registros_familiares.js` (L14), `resources/js/registro_asistencia.js` (L104, L118), `resources/js/registro_ausencia.js` (L65, L89, L214, L274, L290, L394), `resources/js/registro_beneficios.js` (L259), `resources/js/registro_vacaciones.js` (L67, L82, L113, L136, L161, L209, L221, L384, L387, L615, L631, L698), `resources/js/usuarios.js` (L207)
  - **Acción:** Reescribir cada cadena de alerta, subtítulo o tarjeta dinámica quitando los paréntesis `(...)` y sustituyéndolos por redacción fluida con separadores naturales (`·`, `,` o `—`). Ejemplo: `Editando ficha de ${primerNombre} ${primerApellido} · ${codigo}`, `Solo puedes marcar un teléfono de emergencia`, `La fecha de inicio debe ser un día hábil laborable de lunes a viernes no feriado`, `Aprobar ${etiquetaNivel}`.
  - **Verificación:** Revisar todas las líneas listadas y confirmar que ninguna alerta o card generada desde JS contiene paréntesis `(...)`.

---

### 1.5 Títulos y Diseño Global de Tablas (Réplica Exacta de `registros_empleados.blade.php`)

> **Diseño de referencia (`registros_empleados.blade.php`):**
> - Título dentro de `contenedor_tabla.blade.php`: texto oscuro `text-zinc-900` con la palabra **`INCES`** en rojo `<span class="text-red-600">INCES</span>`.
> - `<table>`: `class="w-full text-sm text-left"`
> - `<thead>`: `class="text-xs font-semibold uppercase tracking-wider text-zinc-700"` (**sin `bg-slate-50`**, **sin `text-zinc-500`**)
> - `<tbody>`: `class="divide-y divide-slate-100 text-zinc-700"`

- [x] **1.5.1 — Corregir acento en título de tabla de `registros_empleados.blade.php`**
  - **Archivo:** `resources/views/registros_empleados.blade.php` (L99, L133)
  - **Acción:** Cambiar `'Nomina de los trabajadores <span class="text-red-600">INCES</span>'` -> `'Nómina de los trabajadores <span class="text-red-600">INCES</span>'` y limpiar espacios extra en `<thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">`.
  - **Verificación:** Confirmar tilde correcta y clases limpias en `<thead>`.

- [x] **1.5.2 — Estandarizar título y diseño de tabla en `registros_familiares.blade.php`**
  - **Archivo:** `resources/views/registros_familiares.blade.php` (L84, L102)
  - **Acción:** Cambiar `'titulo'` a `'Carga familiar de los trabajadores <span class="text-red-600">INCES</span>'` y cambiar `<thead class="text-xs font-semibold uppercase tracking-wider text-zinc-500 bg-slate-50">` a `<thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">`.
  - **Verificación:** Confirmar `INCES` en rojo y `<thead>` sin background.

- [x] **1.5.3 — Estandarizar título y diseño de tabla en `ficha_tecnica.blade.php`**
  - **Archivo:** `resources/views/ficha_tecnica.blade.php` (L48, L52)
  - **Acción:** Cambiar `'titulo'` a `'Ficha técnica de los trabajadores <span class="text-red-600">INCES</span>'` y cambiar `<thead>` a `class="text-xs font-semibold uppercase tracking-wider text-zinc-700"`.
  - **Verificación:** Confirmar `INCES` en rojo y `<thead>` sin background.

- [x] **1.5.4 — Estandarizar título y diseño de tabla en `registro_vacaciones.blade.php` y `precarga_vacaciones.blade.php`**
  - **Archivo:** `resources/views/registro_vacaciones.blade.php` (L215, L262) y `resources/views/precarga_vacaciones.blade.php` (L71, L86)
  - **Acción:** En `registro_vacaciones.blade.php`, cambiar título a `'Solicitudes de vacaciones de los trabajadores <span class="text-red-600">INCES</span>'` y `<thead>` a `text-xs font-semibold uppercase tracking-wider text-zinc-700`. En `precarga_vacaciones.blade.php`, cambiar título a `'Precarga de vacaciones colectivas <span class="text-red-600">INCES</span>'` y `<thead>` sin `bg-slate-50`.
  - **Verificación:** Confirmar ambas tablas sin background en `<thead>` y con `INCES` en rojo.

- [x] **1.5.5 — Estandarizar título y diseño de tabla en `registro_ausencia.blade.php` y `registro_asistencia.blade.php`**
  - **Archivo:** `resources/views/registro_ausencia.blade.php` (L259, L271) y `resources/views/registro_asistencia.blade.php` (L196, L221)
  - **Acción:** En `registro_ausencia.blade.php`, cambiar título a `'Ausencias justificadas de los trabajadores <span class="text-red-600">INCES</span>'` y `<thead>` sin `bg-slate-50` con `text-zinc-700`. En `registro_asistencia.blade.php`, cambiar título a `'Asistencia diaria de los trabajadores <span class="text-red-600">INCES</span>'` y `<thead>` sin `bg-slate-50` con `text-zinc-700`.
  - **Verificación:** Confirmar ambas vistas alineadas al patrón exacto de `registros_empleados.blade.php`.

- [x] **1.5.6 — Estandarizar título y diseño de tabla en `registro_beneficios.blade.php` y `precarga_beneficios.blade.php`**
  - **Archivo:** `resources/views/registro_beneficios.blade.php` (L255, L294) y `resources/views/precarga_beneficios.blade.php` (L105, L109)
  - **Acción:** En `registro_beneficios.blade.php`, cambiar título a `'Beneficios de los trabajadores <span class="text-red-600">INCES</span>'` y `<thead>` sin `bg-slate-50` con `text-zinc-700`. En `precarga_beneficios.blade.php`, cambiar título a `'Precarga de beneficios masivos <span class="text-red-600">INCES</span>'` y `<thead>` sin `bg-slate-50` con `text-zinc-700`.
  - **Verificación:** Confirmar ambas tablas alineadas al estándar.

- [x] **1.5.7 — Estandarizar título y diseño de tabla en `tabla_maestra.blade.php` y `tabla_catalogo.js`**
  - **Archivo:** `resources/views/tabla_maestra.blade.php` (L165, L213) y `resources/js/templates/tabla_catalogo.js` (L388-390) y `resources/js/catalogo.js` (L288-291)
  - **Acción:** En `tabla_maestra.blade.php`, cambiar título inicial a `'Tabla Maestra de Estatus <span class="text-red-600">INCES</span>'` y `<thead>` a `text-xs font-semibold uppercase tracking-wider text-zinc-700`. En `tabla_catalogo.js:389` (`renderTablaVaciaCatalogo`), cambiar `<thead class="text-xs font-semibold uppercase tracking-wider text-zinc-500 bg-slate-50">` a `<thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">`. En `catalogo.js`, al actualizar `#titulo-tabla-catalogo`, usar `innerHTML` con texto escapado + ` <span class="text-red-600">INCES</span>`.
  - **Verificación:** Confirmar que al cambiar de pestaña en Tablas Maestras el título siempre conserva `INCES` en rojo y el `<thead>` no tiene fondo gris.

- [x] **1.5.8 — Estandarizar título y diseño de tablas en `usuarios.blade.php`, `roles_permisos.blade.php`, `inicio.blade.php` y modal de familiares**
  - **Archivo:** `resources/views/usuarios.blade.php` (L93, L115), `resources/views/roles_permisos.blade.php` (L93, L97), `resources/views/inicio.blade.php` (L220-274), `resources/js/templates/tabla_empleados.js` (L285)
  - **Acción:**
    - `usuarios.blade.php`: título `'Usuarios del sistema <span class="text-red-600">INCES</span>'`; `<thead>` a `text-xs font-semibold uppercase tracking-wider text-zinc-700`.
    - `roles_permisos.blade.php`: título `'Roles del sistema <span class="text-red-600">INCES</span>'`; `<thead>` a `text-xs font-semibold uppercase tracking-wider text-zinc-700`.
    - `inicio.blade.php`: migrar el bloque `Guía de Usuarios Activos` (L220-274) para usar `@component('components.contenedor_tabla', ...)` con título `'Usuarios activos del sistema <span class="text-red-600">INCES</span>'`, `<thead>` sin background (`text-zinc-700`) y bordes `border-b border-slate-200` coherentes con `app.css`.
    - `tabla_empleados.js:285`: en la tabla del modal de familiares, quitar `bg-slate-50` del `<thead>` y usar `text-xs font-semibold uppercase tracking-wider text-zinc-700 border-b border-slate-200`.
  - **Verificación:** Buscar `bg-slate-50` en todos los `<thead>` de `resources/views/` y `resources/js/` y confirmar 0 coincidencias.

---

### 1.6 Componente / Template Global de Estatus de Empleados (Paleta `ficha_tecnica` + Regla 50/200/800)

> **Paleta global unificada (basada en `ficha_tecnica` con regla estricta `50/200/800`):**
> - **Activo / Contratado / Aprobado / Completada** → `green`: `bg-green-50 border border-green-200 text-green-800`
> - **Inactivo / Egresado / Baja / Negado / Desactivado** (`estatus_actual === 0`) → `red`: `bg-red-50 border border-red-200 text-red-800`
> - **Pendiente / Pendiente de documentos / En jornada** (`estatus_actual === 2`) → `yellow`: `bg-yellow-50 border border-yellow-200 text-yellow-900`
> - **Jubilado / Reposo / Suspendida** → `sky`: `bg-sky-50 border border-sky-200 text-sky-800`
> - **Sin contratar / Neutro** (`estatus_actual === 3`) → `neutro`: `bg-slate-50 border border-slate-200 text-zinc-800`
> - **Institucional / Terminada / Parentesco** → `marca`: `bg-marca-50 border border-marca-200 text-marca-800`

- [x] **1.6.1 — Migrar `ESTILOS_BADGE` y `crearBadge.js` a la regla estricta `50/200/800`**
  - **Archivo:** `resources/js/components/variantes.js` (L5-12) y `resources/js/components/badge/crearBadge.js` (L1-15)
  - **Acción:** Reemplazar en `ESTILOS_BADGE` todos los `bg-*-400/20` traslúcidos por las clases `50/200/800` sólidas con borde (`bg-green-50 border border-green-200 text-green-800`, `bg-red-50 border border-red-200 text-red-800`, `bg-yellow-50 border border-yellow-200 text-yellow-900`, `bg-sky-50 border border-sky-200 text-sky-800`, `bg-marca-50 border border-marca-200 text-marca-800`, `bg-slate-50 border border-slate-200 text-zinc-800`). En `crearBadge.js`, quitar `border-none` y escapar `texto` con `escaparHtml`.
  - **Verificación:** Confirmar que `crearBadge` genera badges con fondo `50`, borde `200` y texto `800`/`900`.

- [x] **1.6.2 — Crear componente Blade reutilizable `components/badge_estatus.blade.php`**
  - **Archivo:** `resources/views/components/badge_estatus.blade.php` *(crear)*
  - **Acción:** Crear componente Blade que reciba `$estatusTexto` y `$estatusActual` (opcional), resuelva la variante exactamente con las reglas de `ficha_tecnica` (`0` o inactivo/negado/desactivado -> `red`, `jubilad`/`reposo`/`suspendid` -> `sky`, `2` o `pendiente` -> `yellow`, `3` o `sin contratar` -> `neutro`, resto/activo/aprobado -> `green`) y renderice `<span class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-medium whitespace-nowrap {{ $claseEstatus }}">{{ $etiqueta }}</span>`.
  - **Verificación:** Probar visualmente los 5 casos lógicos en PHP (0, 1, 2, 3, Jubilado).

- [x] **1.6.3 — Crear helper JS centralizado `components/badge/crearBadgeEstatus.js`**
  - **Archivo:** `resources/js/components/badge/crearBadgeEstatus.js` *(crear)*
  - **Acción:** Exportar `resolverVarianteEstatusEmpleado(estatusTexto, estatusActual = null)` y `crearBadgeEstatusEmpleado({ estatus, estatusActual = null, textoAlternativo = 'Sin definir' })` usando exactamente la misma tabla de colores de `ficha_tecnica` y delegando en `crearBadge(...)`. Incluir comentarios breves descriptivos y nombres de parámetros completos.
  - **Verificación:** Confirmar que devuelve exactamente `green` para Activo, `red` para Inactivo/`0`, `sky` para Jubilado/Reposo/Suspendida, `yellow` para Pendiente/`2`, `neutro` para Sin contratar/`3`.

- [x] **1.6.4 — Reemplazar lógica local de estatus en `tabla_ficha_tecnica.js` y `tabla_empleados.js`**
  - **Archivo:** `resources/js/templates/tabla_ficha_tecnica.js` (L4-11, L48-53) y `resources/js/templates/tabla_empleados.js` (L37-50, L203-208)
  - **Acción:** Eliminar `variantePorEstatus` local de `tabla_ficha_tecnica.js` y `renderEstatus` divergente de `tabla_empleados.js` (que usaba `'marca'` para activo y duplicaba badge rojo); importar y usar `crearBadgeEstatusEmpleado` en ambas tablas para que un trabajador muestre exactamente el mismo color en Ficha Técnica y en Registros de Empleados.
  - **Verificación:** Confirmar que ambos archivos importan `crearBadgeEstatusEmpleado` y que un empleado "Activo" se muestra verde (`green`) y un "Jubilado" celeste (`sky`) en ambas vistas.

- [x] **1.6.5 — Aplicar `crearBadgeEstatusEmpleado` y `badge_estatus.blade.php` en las demás tablas y vistas**
  - **Archivo:** `resources/js/templates/tabla_vacaciones.js` (L6-18, L99-103), `resources/js/templates/tabla_beneficios.js` (L48-55), `resources/js/templates/tabla_usuarios.js` (L22-29), `resources/js/templates/tabla_asistencia.js` (L38-42), `resources/js/templates/tabla_catalogo.js` (L279-293), `resources/views/inicio.blade.php` (L255-263), `resources/js/inicio.js` (L91-93), `resources/views/editar_empleado.blade.php` (L96-107)
  - **Acción:** Integrar `crearBadgeEstatusEmpleado` (o `resolverVarianteEstatusEmpleado`) en cada tabla JS y `@component('components.badge_estatus', ...)` en `inicio.blade.php` y `editar_empleado.blade.php`, garantizando homogeneidad total de colores en todo el sistema.
  - **Verificación:** Verificar que ningún archivo conserva mapeos duplicados de colores para Activo/Inactivo/Pendiente/Jubilado.

---

### 1.7 Avatares Circulares en Todas las Tablas (Foto del Trabajador / Iniciales `marca` para Familiares)

> **Regla estricta:**
> - **Trabajadores:** Imagen circular `/photo/{cedulaNumerica}.webp` (priorizando `foto_url` del servidor si viene informada, o construyendo `/photo/${soloDigitos(cedula)}.webp`) con `onerror` automático hacia `/assets/icons/usuarioPrueba.webp`.
> - **Familiares (excepción obligatoria):** Sin foto. Mostrar círculo sólido `bg-marca text-white font-semibold` con las **iniciales de su nombre y apellido** tanto en `tabla_familiares.js` como en tablas mixtas (`tabla_precarga_beneficios.js`, `tabla_beneficios.js`).

- [x] **1.7.1 — Ampliar `resources/js/utils/html.js` con helpers unificados de avatar circular e iniciales**
  - **Archivo:** `resources/js/utils/html.js` (L1-57)
  - **Acción:**
    - Renombrar parámetros `p1`, `p2`, `p` (L26-32) a `inicialNombre`, `inicialApellido`, `segmentoNombre`.
    - Agregar `construirUrlFotoCedula(cedula, fotoUrl = null)`: si `fotoUrl` es válida la retorna; si `cedula` contiene dígitos, extrae los dígitos y retorna `/photo/${soloDigitos}.webp`; si no, retorna `FOTO_TRABAJADOR_FALLBACK`.
    - Agregar `renderAvatarInicialesFamiliar({ nombre = 'Familiar', apellidos = '', claseTamano = 'h-10 w-10' })`: renderiza `<span class="${claseTamano} inline-flex items-center justify-center rounded-full bg-marca text-xs font-semibold text-white shrink-0" aria-hidden="true">${iniciales}</span>`.
    - Agregar `renderAvatarPersona({ fotoUrl = null, cedula = null, nombre = 'Trabajador', apellidos = '', esFamiliar = false, claseTamano = 'h-10 w-10' })`: si `esFamiliar` es `true`, delega a `renderAvatarInicialesFamiliar`; si es trabajador, delega a `renderAvatarCircular` usando `construirUrlFotoCedula(cedula, fotoUrl)`.
  - **Verificación:** Revisar `html.js` y confirmar que soporta trabajadores con fallback automático y familiares con círculo `bg-marca` + iniciales, sin variables de 1 letra.

- [x] **1.7.2 — Integrar foto circular del trabajador en `tabla_empleados.js` y `RegistrosEmpleadosController.php`**
  - **Archivo:** `app/Controller/RegistrosEmpleadosController.php` (L245-260), `resources/js/templates/tabla_empleados.js` (L9-12, L182-186)
  - **Acción:** En `RegistrosEmpleadosController::datatable()`, añadir `'foto_url' => $this->exploradorArchivos->resolverFotoUrl($cedulaNumero)` (o construir `/photo/{cedula}.webp` en `transformar`). En `tabla_empleados.js`, renderizar `renderAvatarPersona({ fotoUrl: filaRegistro.foto_url, cedula: filaRegistro.cedula, nombre: filaRegistro.nombre_completo, esFamiliar: false })` junto al bloque de nombre completo en la celda `nombre_completo` (o en columna dedicada de Foto según diseño de Fase 2.1 — mantenerlo integrado en `<div class="flex items-center gap-3">` con el nombre completo para aprovechar mejor el ancho tras eliminar la columna Código).
  - **Verificación:** Confirmar que cada fila de `tabla-empleados` muestra la foto circular `/photo/{cedula}.webp` con fallback a `/assets/icons/usuarioPrueba.webp`.

- [x] **1.7.3 — Integrar círculo `marca` con iniciales en `tabla_familiares.js` y modal de familiares**
  - **Archivo:** `resources/js/templates/tabla_familiares.js` (L7-12) y `resources/js/templates/tabla_empleados.js` (L231)
  - **Acción:** En `tabla_familiares.js:renderNombreFamiliar`, envolver el contenido con `<div class="flex items-center gap-3 min-w-52">${renderAvatarInicialesFamiliar({ nombre: valorCelda || 'Familiar' })}<div>...</div></div>` (SIN foto). Replicar el mismo círculo `bg-marca` con iniciales en la celda `nombre_completo` de `renderFilaTablaFamiliaresModal` (`tabla_empleados.js:231`).
  - **Verificación:** Confirmar que la tabla de familiares nunca intenta cargar `/photo/...` y siempre muestra el círculo `bg-marca` con iniciales.

- [x] **1.7.4 — Integrar avatares circulares mixtos en `tabla_precarga_beneficios.js` y `tabla_beneficios.js`**
  - **Archivo:** `resources/js/templates/tabla_precarga_beneficios.js` (L28-45) y `resources/js/templates/tabla_beneficios.js` (L28-31) y `app/Services/BeneficiosService.php` (L214-230, L325-336)
  - **Acción:** En `BeneficiosService::listar()`, incluir el campo booleano `'es_empleado' => $esEmpleado` en cada fila (ya existe en `listarPrecarga()`). En `tabla_precarga_beneficios.js` y `tabla_beneficios.js`, usar `renderAvatarPersona({ cedula: filaRegistro.cedula, nombre: nombreBeneficiario, esFamiliar: !filaRegistro.es_empleado })` en la celda del nombre/beneficiario: foto circular para trabajador y círculo `bg-marca` con iniciales para familiar.
  - **Verificación:** Confirmar que empleados muestran `/photo/{cedula}.webp` y familiares muestran exactamente el mismo círculo `bg-marca` de `tabla_familiares.js`.

- [x] **1.7.5 — Integrar foto circular del trabajador en `tabla_precarga_vacaciones.js`, `tabla_vacaciones.js`, `tabla_ausencias.js`, `tabla_asistencia.js`, `tabla_usuarios.js` e `inicio`**
  - **Archivo:** `resources/js/templates/tabla_precarga_vacaciones.js` (L28-36), `resources/js/templates/tabla_vacaciones.js` (L78-81), `resources/js/templates/tabla_ausencias.js` (L12-16), `resources/js/templates/tabla_asistencia.js` (L10-13), `resources/js/templates/tabla_usuarios.js` (L10-13), `resources/views/inicio.blade.php` (L243-250), `resources/js/inicio.js` (L95-110), `app/Controller/InicioController.php` (L130-150)
  - **Acción:** En cada una de estas tablas (todas muestran trabajadores), envolver la celda de nombre con `<div class="flex items-center gap-3">${renderAvatarPersona({ cedula: filaRegistro.cedula, nombre: valorCelda, esFamiliar: false })}...</div>`. En `InicioController.php` incluir `'cedula'` en `usuarios_activos` para que `inicio.blade.php` e `inicio.js` rendericen `<img src="/photo/{cedula}.webp" onerror="this.onerror=null;this.src='/assets/icons/usuarioPrueba.webp';" ...>` en lugar de iniciales.
  - **Verificación:** Confirmar que TODAS las tablas de personal del sistema renderizan la foto circular del trabajador con fallback genérico, excepto la tabla de familiares (y filas de familiares en precarga/beneficios) que muestran iniciales en círculo `marca`.

---

## FASE 2: ACTUALIZACIONES POR MÓDULO Y VISTAS

### 2.1 `registros_empleados.blade.php` — Filtros Avanzados, Fusión de Código, Badge Académico y Foto Circular

- [x] **2.1.1 — Enviar catálogos de Cargo, Nivel Académico y Carrera desde `RegistrosEmpleadosController::render()`**
  - **Archivo:** `app/Controller/RegistrosEmpleadosController.php` (L47-68)
  - **Acción:** Agregar al arreglo enviado a `renderVista('registros_empleados', [...])` las claves `'cargos' => $this->catalogos->cargos(true)`, `'niveles_academicos' => $this->catalogos->nivelesAcademicos(true)` y `'carreras' => $this->catalogos->carreras(true)` (manteniendo los existentes `estatus_catalogo`, `dependencias` y `departamentos`).
  - **Verificación:** Confirmar que las 6 listas de filtros (`estatus_catalogo`, `dependencias`, `departamentos`, `cargos`, `niveles_academicos`, `carreras`) llegan definidas a la vista.

- [x] **2.1.2 — Agregar soporte de filtros `cargo_id`, `nivel_academico_id` y `carrera_id` en `RegistrosEmpleadosController::datatable()`**
  - **Archivo:** `app/Controller/RegistrosEmpleadosController.php` (L125-171, L262-275)
  - **Acción:**
    - En `aplicarFiltros`: agregar las 3 condiciones `where('empleados.cargo_id', $cargoId)`, `where('empleados.nivel_academico_id', $nivelAcademicoId)` y `where('empleados.carrera_id', $carreraId)` cuando vengan como enteros positivos en `$entrada`.
    - En `columnasBuscables`: incluir `'nivelAcademico.nivel_academico'` y `'carrera.carrera'` para que la búsqueda global también encuentre por formación académica.
    - En `columnasOrdenables`: agregar entradas `'nivel_academico'` y `'carrera'`.
  - **Verificación:** Revisar el bloque `aplicarFiltros` y comprobar que soporta los 7 parámetros (`estatus_id`, `estatus_actual`, `dependencia_id`, `departamento_id`, `cargo_id`, `nivel_academico_id`, `carrera_id`) usando `$consulta` (nunca `$q`).

- [x] **2.1.3 — Agregar los 6 selects de filtros avanzados en `registros_empleados.blade.php`**
  - **Archivo:** `resources/views/registros_empleados.blade.php` (L102-131)
  - **Acción:** Ampliar la barra de filtros encima de `#tabla-empleados` usando una grilla responsiva (`grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 mb-5`) que incluya los componentes `@component('components.select', ...)` buscables (`search => true`) para:
    1. `#filtro-estatus-empleado` (`estatus_catalogo`, ya existente)
    2. `#filtro-activo-empleado` (estado en nómina, ya existente)
    3. `#filtro-cargo-empleado` (`name => 'filtro_cargo_empleado'`, `options => ['todos' => 'Todos los cargos'] + ($cargos ?? [])`)
    4. `#filtro-dependencia-empleado` (`name => 'filtro_dependencia_empleado'`, `options => ['todos' => 'Todas las dependencias'] + ($dependencias ?? [])`)
    5. `#filtro-departamento-empleado` (`name => 'filtro_departamento_empleado'`, `options => ['todos' => 'Todos los departamentos'] + ($departamentos ?? [])`)
    6. `#filtro-nivel-academico-empleado` (`name => 'filtro_nivel_academico_empleado'`, `options => ['todos' => 'Todos los niveles académicos'] + ($niveles_academicos ?? [])`)
    7. `#filtro-carrera-empleado` (`name => 'filtro_carrera_empleado'`, `options => ['todos' => 'Todas las carreras'] + ($carreras ?? [])`)
  - **Verificación:** Confirmar que los 6 filtros solicitados (Cargo, Estatus, Dependencia, Departamento, Nivel Académico y Carrera) + estado en nómina tienen IDs únicos y `selected => 'todos'`.

- [x] **2.1.4 — Enlazar los nuevos filtros en `resources/js/registros_empleados.js`**
  - **Archivo:** `resources/js/registros_empleados.js` (L64-80, L137-156)
  - **Acción:**
    - Capturar referencias DOM a `#filtro-cargo-empleado`, `#filtro-dependencia-empleado`, `#filtro-departamento-empleado`, `#filtro-nivel-academico-empleado` y `#filtro-carrera-empleado`.
    - En `leerFiltros()`, incluir `cargo_id`, `dependencia_id`, `departamento_id`, `nivel_academico_id` y `carrera_id` cuando su valor exista y sea distinto de `'todos'`.
    - Registrar el listener `change` sobre todos los selects de filtro para invocar `tabla?.recargar(false)`.
    - Ajustar `ordenInicial` de `[[2, 'asc']]` a `[[1, 'asc']]` porque al eliminar la columna independiente `Código`, la columna `nombre_completo` pasa del índice `2` al índice `1`.
  - **Verificación:** Confirmar que al cambiar cualquiera de los 6 filtros se envía el parámetro correcto al endpoint `/api/empleados/datatable` y la tabla se ordena inicialmente por `nombre_completo`.

- [x] **2.1.5 — Eliminar columna independiente `Código` en `registros_empleados.blade.php`**
  - **Archivo:** `resources/views/registros_empleados.blade.php` (L132-146)
  - **Acción:** Quitar `<th>Código</th>` (L135) de `#tabla-empleados`, dejando exactamente 9 encabezados: `Cédula`, `Nombre completo`, `Edad`, `Cargo`, `Departamento`, `Dependencia`, `Discapacidad`, `Estatus`, `Acciones`.
  - **Verificación:** Contar exactamente 9 etiquetas `<th>` en `registros_empleados.blade.php` y confirmar que coinciden 1 a 1 con `columnasTablaEmpleados()`.

- [x] **2.1.6 — Integrar Foto Circular, Código en texto oscuro y Badge de Nivel Académico + Carrera en `tabla_empleados.js`**
  - **Archivo:** `resources/js/templates/tabla_empleados.js` (L9-12, L182-216)
  - **Acción:**
    - Eliminar la columna `{ data: 'codigo_empleado', ... }` (L183) de `columnasTablaEmpleados()`.
    - Crear helper `formatearBadgeAcademico(filaRegistro)`: combinar `filaRegistro.nivel_academico` y `filaRegistro.carrera` (limpiando valores vacíos o `'Sin especificar'`/`'No aplica'`, ej. `${nivel} ${carrera}` -> `TSU Sistemas`, `Doctorado Administración`). Si existe al menos uno, renderizarlo con `crearBadge(etiquetaAcademica, 'sky')` (regla `50/200/800`).
    - Reescribir `renderNombre(nombreCompleto, filaRegistro)` para renderizar en una sola celda:
      1. Izquierda: avatar circular del trabajador con `renderAvatarPersona({ fotoUrl: filaRegistro.foto_url, cedula: filaRegistro.cedula, nombre: nombreCompleto, esFamiliar: false })`.
      2. Derecha:
         - Línea 1: `<span class="font-semibold text-zinc-900">${escaparHtml(nombreCompleto || '—')}</span>` seguido del código del empleado con texto oscuro `text-zinc-900` (ej. `<span class="block text-xs font-semibold text-zinc-900">${escaparHtml(filaRegistro.codigo_empleado)}</span>` si existe código).
         - Línea 2: correo en `text-xs text-zinc-500` si existe.
         - Línea 3 (debajo del correo): badge de Nivel Académico + Carrera (`<div class="mt-1">${badgeAcademico}</div>`).
  - **Verificación:** Confirmar exactamente 9 objetos en `columnasTablaEmpleados()`, código visible en `text-zinc-900`, badge académico debajo del correo y foto circular con fallback `/assets/icons/usuarioPrueba.webp`.

---

### 2.2 Módulo de Vacaciones (Ampliar Tabla, Botón Negro, Nueva Vista "Detalles de Vacaciones" y Modal Historial)

- [x] **2.2.1 — Ampliar espacio de la tabla en `registro_vacaciones.blade.php` y agregar `self-start h-fit` al formulario**
  - **Archivo:** `resources/views/registro_vacaciones.blade.php` (L79, L114, L212)
  - **Acción:**
    - En `<section>` del formulario (L79), cambiar `col-span-full lg:col-span-5 xl:col-span-4` por `col-span-full lg:col-span-4 xl:col-span-3 self-start h-fit`.
    - En la grilla interna de Fecha de inicio + Días a disfrutar (L114), cambiar `grid-cols-1 gap-4 sm:grid-cols-2` a `grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-1 2xl:grid-cols-2` para que los campos respiren cómodamente dentro de las 3/4 columnas.
    - En `@component('components.contenedor_tabla', ...)` (L212), ampliar `'colSpan'` de `'col-span-full lg:col-span-7 xl:col-span-8'` a `'col-span-full lg:col-span-8 xl:col-span-9'` (suma 4+8=12 en `lg`, 3+9=12 en `xl`).
  - **Verificación:** Verificar que las columnas suman exactamente 12 en `lg` y `xl`, que la tabla gana 1 columna completa de ancho y el formulario no se estira innecesariamente.

- [x] **2.2.2 — Agregar botón negro "Detalles de Vacaciones" en `registro_vacaciones.blade.php` y enlace en `menu_lateral.blade.php`**
  - **Archivo:** `resources/views/registro_vacaciones.blade.php` (L238-259) y `resources/views/layouts/menu_lateral.blade.php` (L183-188)
  - **Acción:**
    - En `@slot('filtros')` de `registro_vacaciones.blade.php`, junto a `#btn-vacaciones-colectivas`, agregar un enlace sólido negro `<a href="/vacaciones/detalles" id="btn-ir-detalles-vacaciones" class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-zinc-900 px-4 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-zinc-800 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-zinc-900 focus:ring-offset-2"><i data-lucide="calendar-range" class="h-4 w-4 shrink-0" aria-hidden="true"></i><span>Detalles de Vacaciones</span></a>`.
    - En `menu_lateral.blade.php`, dentro del submenú `Vacaciones` (debajo de `/vacaciones`), agregar `<a href="/vacaciones/detalles" class="py-2 pl-5 text-sm transition-colors text-zinc-400 hover:text-white">Detalles de vacaciones</a>`.
  - **Verificación:** Confirmar que el botón negro aparece en la vista Solicitudes de Vacaciones y apunta a `/vacaciones/detalles`.

- [x] **2.2.3 — Implementar métodos de consulta general e historial individual en `VacacionesService.php`**
  - **Archivo:** `app/Services/VacacionesService.php`
  - **Acción:** Agregar 3 métodos públicos documentados con comentarios breves y nombres descriptivos:
    1. `obtenerAniosDisponibles(): array`: devuelve lista ordenada descendente de años únicos (`int[]`) combinando `periodo_vacaciones.periodo` y `EXTRACT(YEAR FROM solicitud_vacaciones.fecha_inicio)::int`, incluyendo siempre el año actual si está vacía.
    2. `listarDetallesGenerales(array $filtros = []): array`: consulta unificada de **todas** las vacaciones (tanto solicitudes individuales desde `solicitud_vacaciones` + sus períodos descontados en `detalle_vacaciones`/`periodo_vacaciones`, como vacaciones colectivas desde `periodo_vacaciones` donde `es_colectiva = true` y `estado_vacaciones != 'Pendiente'`), unidas con `empleados` y `personas` (seleccionando únicamente las columnas necesarias). Soporta filtros: `anio` (`int`), `cedula` (`string`, búsqueda exacta si es numérica o parcial por texto), `nombre` (`string`, `ILIKE` sobre nombres y apellidos). Devuelve `['registros' => [...], 'resumen' => ['total' => ..., 'individuales' => ..., 'colectivas' => ...]]`, incluyendo en cada fila `empleado_id`, `cedula`, `nombre_completo`, `foto_url`, `tipo_vacacion` (`'Individual'` | `'Colectiva'`), `anio`, `dias_otorgados`, `dias_pendientes`, `fecha_inicio`, `fecha_final`, `estatus_descripcion`, `estatus_actual`, `detalle_periodos`.
    3. `obtenerHistorialPorEmpleado(int $empleadoId): array`: consulta `PeriodoVacacionesModel::query()->where('empleado_id', $empleadoId)->where('estado_vacaciones', '!=', PeriodoVacacionesModel::ESTADO_PENDIENTE)->orderByDesc('periodo')->get(['periodo_vacaciones_id', 'periodo', 'dias_correspondientes', 'dias_disfrutados', 'dias_pendientes', 'estado_vacaciones', 'es_colectiva'])` y devuelve el arreglo vertical por año junto con el resumen total de días pendientes y disfrutados del trabajador.
  - **Verificación:** Revisar los 3 métodos confirmando proyecciones explícitas de columnas, 0 `SELECT *` y 0 variables de 1 letra.

- [x] **2.2.4 — Crear sub-controlador `DetallesVacacionesController.php` para mantener limpio `RegistroVacacionesController.php`**
  - **Archivo:** `app/Controller/DetallesVacacionesController.php` *(crear)*
  - **Acción:** Crear `final class DetallesVacacionesController extends BaseController implements RenderInterfaces` inyectando `Engine`, `VacacionesService` y `ExploradorArchivosService` (autowireados por Dice sin tocar `app/config/services.php`). Implementar 3 métodos limpios:
    1. `render(): void`: pasa `anios_disponibles => $this->vacacionesService->obtenerAniosDisponibles()` y `resumen_vacaciones => $this->vacacionesService->resumenConteos()` a la vista `'detalles_vacaciones'`.
    2. `listar(): void`: lee filtros `anio`, `cedula` y `nombre` del query string, delega a `$this->vacacionesService->listarDetallesGenerales($filtros)` y responde con `$this->jsonOk(...)`.
    3. `historialEmpleado(string $empleadoId): void`: valida `$idEmpleado = $this->idPositivo($empleadoId)`, obtiene el perfil con `$this->exploradorArchivos->perfilEmpleado($idEmpleado)` (exactamente la misma estructura usada por `ArchivosController`) y el historial con `$this->vacacionesService->obtenerHistorialPorEmpleado($idEmpleado)`, respondiendo `$this->jsonOk(['perfil' => $perfil, 'historial' => $historial['periodos'], 'resumen' => $historial['resumen']])`.
  - **Verificación:** Confirmar que el controlador es `final`, no excede ~120 líneas, no tiene SQL directo y usa `responderExcepcion`.

- [x] **2.2.5 — Registrar las rutas web y API de Detalles de Vacaciones en `app/router/`**
  - **Archivo:** `app/router/web.php` (después de L78) y `app/router/api.php` (después de L87)
  - **Acción:**
    - En `app/router/web.php`: importar `App\Controller\DetallesVacacionesController` y registrar `$router->get('/vacaciones/detalles', [DetallesVacacionesController::class, 'render'])->addMiddleware(SesionMiddleware::class);`.
    - En `app/router/api.php`: importar `App\Controller\DetallesVacacionesController` y registrar (ANTES de `/vacaciones/@id:[0-9]+` para evitar colisión de ruta):
      - `$router->get('/vacaciones/detalles', [DetallesVacacionesController::class, 'listar']);`
      - `$router->get('/vacaciones/historial-empleado/@empleadoId:[0-9]+', [DetallesVacacionesController::class, 'historialEmpleado']);`
  - **Verificación:** Confirmar que las rutas se agregaron exclusivamente en `app/router/web.php` y `app/router/api.php` (sin tocar `app/config/`) y que `/vacaciones/detalles` queda antes de `/vacaciones/@id:[0-9]+`.

- [x] **2.2.6 — Crear componente reutilizable de encabezado de perfil del trabajador (`perfil_trabajador_card.blade.php`)**
  - **Archivo:** `resources/views/components/perfil_trabajador_card.blade.php` *(crear)*
  - **Acción:** Extraer el bloque del encabezado de perfil de `resources/views/archivos.blade.php` (L62-99) a un componente parametrizable (`prefijoId`, `claseContenedor`, `inicialmenteOculto`) con:
    - Avatar circular (`rounded-full h-16 w-16 object-cover ring-4 ring-white shrink-0`) para `/photo/{cedula}.webp` con `onerror` al fallback `/assets/icons/usuarioPrueba.webp` (sin mostrar iniciales sobre la foto del trabajador, usando la imagen genérica de fallback tal como exige la regla).
    - Nombre completo, cédula, y grilla `<dl>` de 4 tarjetas blancas: **Cargo**, **Estatus** (renderizado con badge global de estatus), **Departamento** y **Dependencia**.
    - Aplicar el fondo con clases Tailwind (`bg-linear-to-br from-marca-50 via-white to-marca-100`) para eliminar el `<style>` inline que tenía `archivos.blade.php:6-10`.
  - **Verificación:** Confirmar que el componente no usa `<style>` personalizado, usa HTML semántico (`<article>`, `<dl>`, `<dt>`, `<dd>`) y la sombra exacta `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`.

- [x] **2.2.7 — Crear la nueva vista `resources/views/detalles_vacaciones.blade.php`**
  - **Archivo:** `resources/views/detalles_vacaciones.blade.php` *(crear)*
  - **Acción:** Construir la vista siguiendo estrictamente el patrón Bento Grid 12 columnas + todas las reglas de Fase 1:
    1. **Card 1 (Bento Hero Oscura):** Sin icono en la etiqueta superior (`inline-flex w-fit ... bg-zinc-800`), sin puntos `.`, con `<span class="text-red-600 font-bold">INCES</span>`, título `Detalles de Vacaciones`, y botón sólido para regresar a `/vacaciones`.
    2. **Cards 2 y 3 (Métricas):** Total registros mostrados (card `bg-marca` con icono `bg-marca-700 text-white`) y desglose Individuales / Colectivas (card blanca con icono `bg-sky-100 text-sky-800`).
    3. **Sección de Filtros y Botón "Ver" FUERA de la tabla:** `<section class="col-span-full rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)]">` con grilla de filtros:
       - Select **Año** (`#filtro-detalle-vac-anio`, opciones `todos` + `$anios_disponibles`)
       - Input **Cédula** (`#filtro-detalle-vac-cedula`, búsqueda por cédula)
       - Input **Nombre** (`#filtro-detalle-vac-nombre`, búsqueda por nombre)
       - **Botón "Ver"** color `marca` sólido con icono `eye` (`#btn-ver-historial-vacaciones`), ubicado **fuera de la tabla** (`bg-marca text-white hover:bg-marca-700 hover:-translate-y-0.5`).
    4. **Contenedor de tabla (`components.contenedor_tabla`):** Título `'Detalles de vacaciones de los trabajadores <span class="text-red-600">INCES</span>'`, `<thead>` sin background (`text-zinc-700`) con columnas: `Trabajador`, `Cédula`, `Tipo`, `Año`, `Días`, `Inicio / Fin`, `Estatus`, `Detalle`.
    5. **Modal grande (`components.modal` con `'tamano' => 'xl'`, `id => 'modal-historial-vacaciones-empleado'`, sin botón confirmar):**
       - Select remoto buscable de todos los empleados (`#historial_vac_empleado_id`, `remoteUrl => '/api/select/empleados?incluir_pendientes=1'`, `search => true`).
       - `@component('components.perfil_trabajador_card', ['prefijoId' => 'historial-vac-perfil', 'inicialmenteOculto' => true])`
       - Contenedor vertical (`#historial-vac-lista-vertical`, `space-y-3 mt-5`) para listar cronológicamente por año los días correspondientes, disfrutados y pendientes del trabajador seleccionado.
    6. Cargar `<script type="module" src="/js/detalles_vacaciones.js"></script>`.
  - **Verificación:** Confirmar que el botón "Ver" está fuera de `<table>`, es color `marca` con icono `eye`, el modal es `xl`, y la vista cumple al 100% las reglas visuales de Fase 1.

- [x] **2.2.8 — Crear template de columnas `resources/js/templates/tabla_detalles_vacaciones.js`**
  - **Archivo:** `resources/js/templates/tabla_detalles_vacaciones.js` *(crear)*
  - **Acción:** Exportar `columnasTablaDetallesVacaciones()` con nombres de parámetros descriptivos (`valorCelda`, `tipoRender`, `filaRegistro`), mostrando:
    - `nombre_completo`: foto circular con `renderAvatarPersona({ fotoUrl: filaRegistro.foto_url, cedula: filaRegistro.cedula, nombre: valorCelda, esFamiliar: false })` + nombre en `text-zinc-900`.
    - `cedula`: texto `whitespace-nowrap`.
    - `tipo_vacacion`: badge `crearBadge(valorCelda, valorCelda === 'Colectiva' ? 'marca' : 'sky')`.
    - `anio`: centrado `font-semibold text-zinc-900`.
    - `dias_otorgados`: badge/texto con días otorgados y pendientes.
    - `rango_fechas`: `formatearFecha(fecha_inicio)` y `formatearFecha(fecha_final)` (o `'Período colectivo'` si es colectiva).
    - `estatus_descripcion`: `crearBadgeEstatusEmpleado({ estatus: valorCelda, estatusActual: filaRegistro.estatus_actual })`.
    - `detalle_periodos`: resumen legible de períodos o nota de cláusula.
  - **Verificación:** Confirmar 0 variables de 1 letra, uso de `renderAvatarPersona` y `crearBadgeEstatusEmpleado`.

- [x] **2.2.9 — Crear controlador JS `resources/js/detalles_vacaciones.js`**
  - **Archivo:** `resources/js/detalles_vacaciones.js` *(crear)*
  - **Acción:** Implementar con comentarios breves y nombres descriptivos:
    - Inicializar `GestorDataTable('#tabla-detalles-vacaciones', { columnas: columnasTablaDetallesVacaciones(), ordenInicial: [[3, 'desc']] })` con carga inicial vía `Solicitud.get('/api/vacaciones/detalles', { params, claveCancelacion: 'listar-detalles-vacaciones' })`.
    - Enlazar filtro `#filtro-detalle-vac-anio` (`change`) y buscadores `#filtro-detalle-vac-cedula` y `#filtro-detalle-vac-nombre` (`input` con debounce de 300ms) para consultar el backend y refrescar la tabla y tarjetas resumen.
    - Al hacer clic en `#btn-ver-historial-vacaciones`, abrir `modalHistorial = new Modal('#modal-historial-vacaciones-empleado')` y reinicializar selects personalizados si aplica.
    - Al seleccionar un empleado en `#historial_vac_empleado_id`, consultar `Solicitud.get('/api/vacaciones/historial-empleado/' + empleadoId, { claveCancelacion: 'historial-vac-empleado' })`:
      - Poblar el encabezado de perfil (foto circular `/photo/{cedula}.webp` con fallback `/assets/icons/usuarioPrueba.webp`, nombre completo, cédula, cargo, estatus con `crearBadgeEstatusEmpleado`, departamento y dependencia).
      - Renderizar debajo en `#historial-vac-lista-vertical` una lista **vertical** (`<ol class="space-y-3">`) donde cada `<li class="rounded-2xl border border-slate-200 bg-white p-4 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">` muestre el **Año** (`Período ${periodoItem.periodo}`), los **días correspondientes** (`${periodoItem.dias_correspondientes} días correspondientes`), días disfrutados, días pendientes y badge de estado (`Abiertas`/`Cerrado` + etiqueta `Colectiva` si aplica).
  - **Verificación:** Confirmar que no existen variables de 1 letra, que la lista de historial se apila verticalmente año por año y que la foto tiene fallback automático.

---

### 2.3 Ver Familiares — Filtros Útiles Adicionales

- [x] **2.3.1 — Ampliar `RegistrosFamiliaresController::datatable()` con filtros de género, rango de edad, discapacidad, estatus del titular y empleado titular**
  - **Archivo:** `app/Controller/RegistrosFamiliaresController.php` (L215-225)
  - **Acción:** En `aplicarFiltros` (manteniendo `parentesco_id` y `empleado_id`), agregar soporte para:
    - `genero`: `'Masculino'` | `'Femenino'` filtrando sobre `personas.genero` (o fallback `familiares.genero`).
    - `rango_edad`: `'menores_9'` (`fecha_nacimiento > hoy - 9 años`, útil para cédula temporal), `'menores_18'` (`fecha_nacimiento > hoy - 18 años`), `'18_25'` (rango becas/estudios), `'26_27'` (límite HCM 27 años), `'mayores_27'` (`fecha_nacimiento <= hoy - 28 años`), aplicando comparaciones directas sobre `personas.fecha_nacimiento` para aprovechar índices B-tree en PostgreSQL.
    - `discapacidad`: `'con'` (`whereHas('persona.detallesDiscapacidad')`) | `'sin'` (`whereDoesntHave('persona.detallesDiscapacidad')`).
    - `estatus_titular`: `'1'` (titular activo) | `'0'` (titular inactivo) sobre `whereHas('empleado', ...)`.
  - **Verificación:** Comprobar que cada filtro se aplica únicamente cuando el parámetro viene presente y distinto de `'todos'`, sin variables de 1 letra.

- [x] **2.3.2 — Agregar los nuevos controles de filtro en `registros_familiares.blade.php`**
  - **Archivo:** `resources/views/registros_familiares.blade.php` (L87-99)
  - **Acción:** Mover los filtros a una barra en grilla encima de `#tabla-familiares` (igual que `registros_empleados.blade.php`) con 5 selects:
    1. `#filtro-parentesco` (existente)
    2. `#filtro-titular-familiar` (select remoto buscable `remoteUrl => '/api/select/empleados?incluir_pendientes=1'`, placeholder `'Todos los titulares'`)
    3. `#filtro-genero-familiar` (`todos`, `Masculino`, `Femenino`)
    4. `#filtro-rango-edad-familiar` (`todos`, `menores_9` => `'Menores de 9 años'`, `menores_18` => `'Menores de 18 años'`, `18_25` => `'De 18 a 25 años'`, `26_27` => `'De 26 a 27 años'`, `mayores_27` => `'Mayores de 27 años'`)
    5. `#filtro-discapacidad-familiar` (`todos`, `con` => `'Con discapacidad'`, `sin` => `'Sin discapacidad'`)
    6. `#filtro-estatus-titular-familiar` (`todos`, `1` => `'Titular activo'`, `0` => `'Titular inactivo'`)
  - **Verificación:** Confirmar que todos los selects usan `@component('components.select', ...)` y no contienen paréntesis en sus etiquetas.

- [x] **2.3.3 — Conectar los nuevos filtros en `resources/js/registros_familiares.js`**
  - **Archivo:** `resources/js/registros_familiares.js` (L83, L102-127)
  - **Acción:** Leer los 6 selects en `obtenerFiltros` (`parentesco_id`, `empleado_id`, `genero`, `rango_edad`, `discapacidad`, `estatus_titular`) y enlazar el evento `change` de cada uno para llamar `tabla.recargar(false)`. Agregar además un botón sólido secundario `#btn-limpiar-filtros-familiares` para resetear todos los filtros de un clic.
  - **Verificación:** Confirmar que al cambiar cualquier filtro se envía al endpoint `/api/familiares/datatable` y la tabla se recarga desde la página 1.

---

### 2.4 Permisos y Reposos — Alto Dinámico de "Nueva Ausencia Justificada"

- [x] **2.4.1 — Corregir alto del contenedor "Nueva Ausencia Justificada" en `registro_ausencia.blade.php`**
  - **Archivo:** `resources/views/registro_ausencia.blade.php` (L70)
  - **Acción:** En `<section class="col-span-full lg:col-span-5 xl:col-span-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)]">`, agregar exactamente `self-start h-fit` (igual que ya tienen `registro_beneficios.blade.php:63` y `registro_asistencia.blade.php:76`) para impedir que CSS Grid estire el formulario verticalmente al alto de la tabla adyacente y permitir que crezca o encoja dinámicamente al alternar entre Permiso y Reposo.
  - **Verificación:** Inspeccionar L70 y confirmar la presencia de `self-start h-fit` y ausencia de `h-full` o `h-screen`.

---

### 2.5 Ficha Técnica (`ficha_tecnica`) — Columnas de Nivel Académico y Carrera

- [x] **2.5.1 — Incluir `nivelAcademico` y `carrera` en `FichaTecnicaController::datatable()`**
  - **Archivo:** `app/Controller/FichaTecnicaController.php` (L69-150)
  - **Acción:**
    - Agregar `'nivelAcademico:nivel_academico_id,nivel_academico'` y `'carrera:carrera_id,carrera'` al arreglo `with([...])` (L69-75).
    - Agregar `'nivel_academico'` y `'carrera'` a `columnasOrdenables` (subconsultas sobre `nivel_academicos` y `carrera` usando `$consulta`) y `'nivelAcademico.nivel_academico'`, `'carrera.carrera'` a `columnasBuscables`.
    - En `transformar`, agregar al payload devuelto: `'nivel_academico' => $empleado->nivelAcademico instanceof NivelAcademicosModel ? (string) $empleado->nivelAcademico->nivel_academico : 'Sin asignar'` y `'carrera' => $empleado->carrera instanceof CarreraModel ? (string) $empleado->carrera->carrera : 'No aplica'`.
  - **Verificación:** Confirmar que la respuesta JSON de `/api/ficha-tecnica/datatable` incluye las claves `nivel_academico` y `carrera`.

- [x] **2.5.2 — Agregar encabezados `Nivel Académico` y `Carrera` en `ficha_tecnica.blade.php`**
  - **Archivo:** `resources/views/ficha_tecnica.blade.php` (L51-65)
  - **Acción:** Insertar `<th>Nivel Académico</th>` y `<th>Carrera</th>` en `<thead><tr>` (después de `<th>Cargo</th>` y antes de `<th class="text-center">Estatus</th>`), pasando de 9 a 11 columnas.
  - **Verificación:** Contar exactamente 11 etiquetas `<th>` en `ficha_tecnica.blade.php`.

- [x] **2.5.3 — Agregar columnas `nivel_academico` y `carrera` en `tabla_ficha_tecnica.js`**
  - **Archivo:** `resources/js/templates/tabla_ficha_tecnica.js` (L44-53)
  - **Acción:** Insertar después de `{ data: 'cargo', ... }` las columnas `{ data: 'nivel_academico', render: (valorCelda) => ... }` y `{ data: 'carrera', render: (valorCelda) => ... }` con texto `text-zinc-700` y fallback `'Sin asignar'` / `'No aplica'`.
  - **Verificación:** Contar exactamente 11 definiciones en `columnasTablaFichaTecnica()` alineadas 1 a 1 con `ficha_tecnica.blade.php`.

---

### 2.6 Beneficios Masivos — Cierre Inmediato del Primer Modal al Confirmar

- [x] **2.6.1 — Corregir bug de cierre tardío del primer modal de beneficios masivos en `registro_beneficios.js`**
  - **Archivo:** `resources/js/registro_beneficios.js` (L463-544)
  - **Acción:**
    - Antes de invocar `confirmarCargaMasiva()` (L487), validar completamente el formulario `#form-carga-masiva-beneficio` (que `#masivo_beneficio_id` tenga valor seleccionado y que se haya marcado exactamente uno de `#masivo_empleados` o `#masivo_familiares`, mostrando `notificarErrorFormulario` si falta algo y deteniendo el flujo antes de abrir el segundo modal).
    - Reemplazar el patrón de clic sintético `btnAsignarMasivo.click()` (que dejaba el primer modal abierto esperando `Modal.ejecutarConfirmacion()` -> `await Solicitud.post(...)` -> `await cargarBeneficios()`) por ejecución directa tras `if (!confirmado) return;`:
      1. **Llamar inmediatamente `modalCargaMasiva.cerrar()`** en la línea siguiente a `if (!confirmado) return;` para que el primer modal desaparezca al instante y el usuario vea de inmediato las notificaciones/alertas.
      2. Ejecutar `Solicitud.post('/api/beneficios/carga-masiva', payload)` mostrando toast informativo breve o resultado inmediato (`mostrarToast({ tipo: 'success', ... })`), resetear el formulario y refrescar la tabla con `cargarBeneficios()`.
      3. Si la petición falla en el servidor, mostrar `mostrarToast({ tipo: 'error', titulo: 'Error en carga masiva', mensaje })`.
  - **Verificación:** Confirmar en `registro_beneficios.js` que `modalCargaMasiva.cerrar()` se ejecuta **antes** del `await Solicitud.post('/api/beneficios/carga-masiva', ...)` y que ya no depende de `confirmacionMasivaAutorizada` ni de `btnAsignarMasivo.click()`.

- [x] **2.6.2 — Corregir bug de closure reutilizable en `confirmarAccion.js`**
  - **Archivo:** `resources/js/components/modal/confirmarAccion.js` (L18-55)
  - **Acción:** Guardar la referencia del resolver activo en un `WeakMap` indexado por el nodo `<dialog>` (en lugar de una variable local `resolverActual` atrapada en la primera clausura), de modo que si cualquier módulo invoca `crearConfirmadorDialogo` o `confirmarDialogo` múltiples veces sobre el mismo selector `<dialog>`, la promesa siempre se resuelva correctamente.
  - **Verificación:** Comprobar que `WeakMap` gestiona el estado por elemento `<dialog>` sin fugas de memoria ni promesas colgadas.

---

### 2.7 Gestión de Tablas Maestras — Reemplazo Total de "Catálogo(s)" por "Tablas Maestras" / "Tabla Maestra"

- [x] **2.7.1 — Corregir textos y concordancias en `resources/views/tabla_maestra.blade.php`**
  - **Archivo:** `resources/views/tabla_maestra.blade.php` (L3, L29, L47, L50, L159, L166, L219, L223, L235)
  - **Acción:**
    - L3: `@section('titulo', 'Tablas Maestras del Sistema')`
    - L29: `Gestión de Tablas Maestras`
    - L47: `aria-label="Selector de Tablas Maestras"`
    - L50: `Módulos de Tablas Maestras`
    - L166: `Los encabezados y el formulario se adaptan automáticamente a la Tabla Maestra seleccionada.`
    - L223: `Completa los campos de la Tabla Maestra seleccionada.`
    - L235: `Confirma la operación sobre el registro de la Tabla Maestra.`
    - Actualizar comentarios Blade (L22, L159, L219) a `Tablas Maestras` / `Tabla Maestra`.
  - **Verificación:** Confirmar que no queda ningún texto `"Catálogo"` ni errores de concordancia `"al Tabla Maestra"` / `"del Tabla Maestra"` / `"Tabla Maestras"`.

- [x] **2.7.2 — Reemplazar los 25 títulos `'Catálogo de ...'` en `resources/js/templates/tabla_catalogo.js`**
  - **Archivo:** `resources/js/templates/tabla_catalogo.js` (L7, L11, L21, L33, L43, L53, L64, L74, L84, L95, L107, L118, L128, L138, L148, L157, L166, L175, L184, L193, L204, L213, L223, L232, L241, L250)
  - **Acción:** Cambiar TODOS y cada uno de los 25 valores `titulo: 'Catálogo de ...'` por `titulo: 'Tabla Maestra de ...'` (ej. `'Tabla Maestra de Estatus'`, `'Tabla Maestra de Dependencias'`, `'Tabla Maestra de Departamentos'`, `'Tabla Maestra de Cargos'`, `'Tabla Maestra de Niveles Académicos'`, `'Tabla Maestra de Carreras'`, `'Tabla Maestra de Estados'`, `'Tabla Maestra de Municipios'`, `'Tabla Maestra de Parroquias'`, `'Tabla Maestra de Ciudades'`, `'Tabla Maestra de Estado Civil'`, `'Tabla Maestra de Tipos de Permiso'`, `'Tabla Maestra de Tipos de Reposo'`, `'Tabla Maestra de Instituciones Emisoras'`, `'Tabla Maestra de Tipos de Documento'`, `'Tabla Maestra de Tipos de Parentesco'`, `'Tabla Maestra de Tipos de Beneficio'`, `'Tabla Maestra de Tipos de Discapacidad'`, `'Tabla Maestra de Grados de Discapacidad'`, `'Tabla Maestra de Tipos de Patología'`, `'Tabla Maestra de Tipos de Egreso'`, `'Tabla Maestra de Tipos de Movimiento'`, `'Tabla Maestra de Tipos de Sanción'`, `'Tabla Maestra de Tipos de Trámite'`, `'Tabla Maestra de Días Feriados'`). Actualizar también el comentario de L7.
  - **Verificación:** Buscar `Catálogo` (case-insensitive) en `tabla_catalogo.js` y confirmar 0 coincidencias en strings visibles.

- [x] **2.7.3 — Reemplazar textos `"catálogo"` en `resources/js/catalogo.js`**
  - **Archivo:** `resources/js/catalogo.js` (L278, L362 y cualquier mensaje de toast/alerta)
  - **Acción:**
    - L278: cambiar `'No se pudo consultar el catálogo.'` -> `'No se pudo consultar la Tabla Maestra.'`
    - L362: cambiar `'Completa todos los campos obligatorios del catálogo.'` -> `'Completa todos los campos obligatorios de la Tabla Maestra.'`
    - Revisar subtítulos dinámicos de modales de crear/editar/eliminar en `catalogo.js` para asegurar que siempre mencionan `Tabla Maestra`.
  - **Verificación:** Revisar todos los literales de cadena visibles al usuario en `catalogo.js` y confirmar 0 apariciones de `catálogo` / `catálogos`.

- [x] **2.7.4 — Reemplazar los 15 mensajes JSON con `"catálogo"` en `app/Controller/TablasMaestrasController.php`**
  - **Archivo:** `app/Controller/TablasMaestrasController.php` (L42, L103, L137, L154, L156, L164, L177, L193, L195, L203, L216, L225, L230, L240, L253, L262, L264)
  - **Acción:** Cambiar todos los mensajes de respuesta JSON:
    - `'Catálogo no reconocido.'` -> `'Tabla Maestra no reconocida.'`
    - `'Catálogo no reconocido o sin soporte de activación.'` -> `'Tabla Maestra no reconocida o sin soporte de activación.'`
    - `'Registro de catálogo creado correctamente.'` -> `'Registro de Tabla Maestra creado correctamente.'`
    - `'No se pudo crear el registro en el catálogo.'` -> `'No se pudo crear el registro en la Tabla Maestra.'`
    - `'Registro de catálogo no encontrado.'` -> `'Registro de Tabla Maestra no encontrado.'`
    - `'Registro de catálogo actualizado correctamente.'` -> `'Registro de Tabla Maestra actualizado correctamente.'`
    - `'No se pudo actualizar el registro del catálogo.'` -> `'No se pudo actualizar el registro de la Tabla Maestra.'`
    - `'Registro de catálogo desactivado correctamente.'` -> `'Registro de Tabla Maestra desactivado correctamente.'`
    - `'Registro de catálogo eliminado correctamente.'` -> `'Registro de Tabla Maestra eliminado correctamente.'`
    - `'Registro de catálogo activado correctamente.'` -> `'Registro de Tabla Maestra activado correctamente.'`
    - `'No se pudo activar el registro del catálogo.'` -> `'No se pudo activar el registro de la Tabla Maestra.'`
    - *(Nota técnica: conservar la clave JSON `'catalogo' => $tipo` en L128 o añadir alias `'tabla_maestra' => $tipo` si se mantiene compatibilidad con clientes existentes.)*
  - **Verificación:** Buscar `catálogo` (case-insensitive) en mensajes de usuario de `TablasMaestrasController.php` y confirmar 0 ocurrencias.

---

## FASE 3: REFACTORIZACIÓN DRY DE PLANTILLAS HTML, COMPONENTES Y BACKEND

### 3.1 Plantillas Estáticas Blade y Componentes Frontend Reutilizables

- [x] **3.1.1 — Reemplazar encabezado de perfil en `archivos.blade.php` por `components.perfil_trabajador_card`**
  - **Archivo:** `resources/views/archivos.blade.php` (L5-11, L61-99) y `resources/js/archivos.js` (L33-75)
  - **Acción:** Eliminar el bloque `<style nonce="...">` de `archivos.blade.php:6-10` y reemplazar el bloque manual `#tarjeta-perfil-trabajador` (L62-99) con `@component('components.perfil_trabajador_card', ['prefijoId' => 'perfil', 'inicialmenteOculto' => true])`. En `archivos.js`, usar un helper compartido `resources/js/components/perfil/pintarPerfilTrabajador.js` que pinte el perfil con foto circular `/photo/{cedula}.webp` + fallback `/assets/icons/usuarioPrueba.webp` y `crearBadgeEstatusEmpleado` (y reutilizar exactamente el mismo helper en `detalles_vacaciones.js`).
  - **Verificación:** Confirmar 0 bloques `<style>` en `archivos.blade.php` y que tanto `archivos.js` como `detalles_vacaciones.js` consumen `pintarPerfilTrabajador.js`.

- [x] **3.1.2 — Crear plantilla Blade estática de estados de carga, vacío y error para modales y paneles**
  - **Archivo:** `resources/views/components/templates/estados_modal.blade.php` *(crear)* y `resources/js/components/modal/estadosModal.js` *(crear)*
  - **Acción:** Definir 3 etiquetas `<template>` estáticas (`#tpl-estado-cargando`, `#tpl-estado-vacio`, `#tpl-estado-error`) incluidas desde `resources/views/layouts/app.blade.php`, y crear helper JS `clonarEstadoCargando(mensaje)`, `clonarEstadoVacio({ icono, titulo, descripcion })` y `clonarEstadoError({ mensaje, accionReintento })` que clonen dichos `<template>` y llenen sus nodos vía `textContent`. Reemplazar el HTML inline en `abrirModalFamiliaresEmpleado.js:4-30`, `archivos.js:154-175,201-218,283`, `registro_ausencia.js:275,281`, `registro_vacaciones.js:616,622`, `usuarios.js:170-199` y `registros_empleados.js:28-36`.
  - **Verificación:** Confirmar que los 6 módulos JS ya no concatenan strings de spinners/errores manualmente y usan `estadosModal.js`.

- [x] **3.1.3 — Extraer formulario de convalidación IVSS desde `registro_ausencia.js` hacia plantilla Blade estática**
  - **Archivo:** `resources/views/components/templates/form_validar_reposo.blade.php` *(crear)*, `resources/views/registro_ausencia.blade.php` y `resources/js/registro_ausencia.js` (L85-118)
  - **Acción:** Mover el `<form id="form-validar-reposo">` completo (6 campos + select de institución emisora) fuera de `registro_ausencia.js` hacia `<template id="tpl-form-validar-reposo">`, incluirlo en `registro_ausencia.blade.php` y clonarlo con `content.cloneNode(true)` en `registro_ausencia.js` (siguiendo exactamente el patrón de `tpl-form-editar-ausencia`).
  - **Verificación:** Confirmar reducción de ~35 líneas de HTML embebido en `registro_ausencia.js` y comportamiento idéntico al abrir detalle de reposo.

- [x] **3.1.4 — Extraer tabla modal de familiares desde `tabla_empleados.js` hacia plantilla Blade estática**
  - **Archivo:** `resources/views/components/templates/modal_tabla_familiares.blade.php` *(crear)*, `resources/views/registros_empleados.blade.php`, `resources/views/editar_empleado.blade.php` y `resources/js/templates/tabla_empleados.js` (L218-301)
  - **Acción:** Crear `<template id="tpl-modal-familiares-vacio">` y `<template id="tpl-modal-familiares-tabla">` (con `<thead>` sin background, botones sólidos con hover unificado y sin `shadow-sm`). Incluir el parcial en `registros_empleados.blade.php` y `editar_empleado.blade.php`, y refactorizar `renderTablaFamiliaresEmpleado()` en `tabla_empleados.js` para clonar dichas plantillas.
  - **Verificación:** Confirmar eliminación de ~75 líneas de HTML en `tabla_empleados.js` y 0 `shadow-sm`.

- [x] **3.1.5 — Extraer bloques HTML repetitivos de `registro_vacaciones.js`, `usuarios.js`, `editar_empleado.js`, `editar_familiar.js`, `registrar_familiar.js` y `catalogo.js`**
  - **Archivo:**
    - `resources/views/components/templates/detalle_vacaciones.blade.php` *(crear)* + `resources/views/registro_vacaciones.blade.php` + `resources/js/registro_vacaciones.js` (L123-169)
    - `resources/views/components/templates/grupos_permisos.blade.php` *(crear)* + `resources/views/usuarios.blade.php` + `resources/js/usuarios.js` (L74-113)
    - `resources/views/components/templates/fila_telefono_empleado.blade.php` *(crear)* + `resources/views/editar_empleado.blade.php` + `resources/js/editar_empleado.js` (L107-141)
    - `resources/js/components/recaudos/renderTarjetaRecaudo.js` *(crear)* + `resources/js/editar_empleado.js` (L144-207), `resources/js/editar_familiar.js` (L60-115), `resources/js/registrar_familiar.js` (L50-90)
    - `resources/views/components/templates/form_tabla_maestra.blade.php` *(crear)* + `resources/views/tabla_maestra.blade.php` + `resources/js/catalogo.js` (L70-113)
  - **Acción:** Extraer cada bloque repetitivo en su propia plantilla `<template>` o subcomponente pequeño y unificar las 3 funciones duplicadas de renderizado de tarjetas de recaudo (`renderTarjetaRecaudoEmpleado`, `renderTarjetaRecaudoFamiliarEdicion`, `renderTarjetaRecaudoFamiliar`) en una sola función parametrizable `renderTarjetaRecaudo.js`.
  - **Verificación:** Confirmar que los 3 módulos de recaudos importan `renderTarjetaRecaudo.js` y que las plantillas estáticas se clonan sin concatenar HTML gigante.

- [x] **3.1.6 — Refactorizar `cargando.js` y eliminar `window.alert` en `pasoMultiple.js`**
  - **Archivo:** `resources/js/components/cargando.js` (L1-25) y `resources/js/components/pasoMultiple/pasoMultiple.js` (L48)
  - **Acción:**
    - En `cargando.js`: eliminar `style="width: ..."` inline (usar clases Tailwind `h-4 w-4 animate-spin`), parametrizar el texto de carga (`textoCargando = 'Procesando...'`, `textoOriginal` guardado en `boton.dataset.textoOriginal`) en lugar de hardcodear `'Verificando...'` / `'Iniciar Sesión'`, y cambiar `lucide.createIcons()` por `window.lucide?.createIcons({ root: boton })`.
    - En `pasoMultiple.js:48`: reemplazar `window.alert(...)` por `mostrarToast({ tipo: 'warning', titulo: 'Campos incompletos', mensaje: ... })` (o `notificarErrorFormulario`).
  - **Verificación:** Confirmar 0 llamadas a `window.alert` y 0 `style="..."` en `cargando.js`.

- [x] **3.1.7 — Extraer utilidades JS compartidas DRY (`gestorPrecarga.js`, `ubicacionSelects.js`, `edadHelpers.js`, `domHelpers.js`)**
  - **Archivo:**
    - `resources/js/utils/gestorPrecarga.js` *(crear)* -> consumir en `resources/js/precarga_beneficios.js` y `resources/js/precarga_vacaciones.js` (elimina ~85% de código duplicado de exclusiones, contador, checkbox maestro, atenuado de filas y acciones Actualizar/Aceptar/Cancelar).
    - `resources/js/utils/ubicacionSelects.js` *(crear)* -> consumir en `resources/js/registroEmpleado.js`, `resources/js/editar_empleado.js` y `resources/js/catalogo.js` (centraliza cascada Estado -> Municipio -> Parroquia con caché en memoria `Map`).
    - `resources/js/utils/edadHelpers.js` *(crear)* -> unificar `calcularEdadTexto`, `formatearEdadFamiliar` y `parsearFechaFlexible` duplicados en `editar_empleado.js:26-57`, `editar_familiar.js:18-49`, `registrar_familiar.js:18-41` y `registroEmpleado.js:26-92`.
    - `resources/js/utils/domHelpers.js` *(crear)* -> unificar `leerJsonDataset`, `leerMapaOpcionesSelect` y `actualizarGrupoBotonesFiltro` duplicados en `catalogo.js`, `registrar_familiar.js`, `registro_beneficios.js`, `usuarios.js`, `registro_ausencia.js`.
  - **Verificación:** Confirmar que no existen copias duplicadas de `calcularEdadTexto`, `cargarMunicipios` ni lógica de precarga entre archivos JS.

---

### 3.2 Refactorización de Backend, Controladores Limpios y Eliminación de Duplicación

- [x] **3.2.1 — Fortalecer `BaseController.php` y marcar `final` en todos los controladores hoja**
  - **Archivo:** `app/Controller/BaseController.php` (L1-122) y los 10 controladores hoja sin `final` (`EditarFamiliarController.php`, `FichaTecnicaController.php`, `RegistrarEmpleadoController.php`, `RegistrarFamiliarController.php`, `RegistroAusenciaController.php`, `RegistroBeneficiosController.php`, `RegistrosEmpleadosController.php`, `RegistrosFamiliaresController.php`, `RegistroVacacionesController.php`, `TablasMaestrasController.php`)
  - **Acción:**
    - Agregar en `BaseController.php` 3 métodos `protected` reutilizables:
      1. `responderExcepcion(Throwable $excepcion, string $mensajeGenerico, int $codigoPorDefecto = 500): void` (unifica los 35+ bloques `catch` idénticos).
      2. `parsearListaIdsEnteros(mixed $valorCrudo): array` (unifica parseo de `permiso_ids` y `excluidos`).
      3. `archivoSubido(string $nombreCampo): ?array` (lee `$this->app->request()->files->getData()` eliminando todo acceso directo a `$_FILES`).
    - Marcar `final class` en los 10 controladores hoja que no son heredados.
  - **Verificación:** Confirmar 0 usos de `$_FILES` en controladores y reducción de código repetitivo en bloques `catch`.

- [x] **3.2.2 — Mejorar `app/http/LimpiarInputs.php` y crear validadores HTTP dedicados en `app/http/`**
  - **Archivo:** `app/http/LimpiarInputs.php`, `app/interfaces/ValidadorEntradaInterface.php` *(crear)*, `app/http/ValidadorDireccionHttp.php` *(crear)*, `app/http/ValidadorTelefonoHttp.php` *(crear)*, `app/http/ValidadorDiscapacidadHttp.php` *(crear)*
  - **Acción:**
    - En `LimpiarInputs.php`: añadir fábrica estática `desdeArray(array $datosCrudos): self` (para eliminar el hack de mutar `$_POST` y `$_SERVER` en `TablasMaestrasController::limpiarQuery()`) y helpers tipados `entero()`, `enteroPositivoONulo()`, `booleano()`, `fechaIso()`, `cadena()`.
    - Crear `ValidadorEntradaInterface` con `public function validar(array $datosEntrada): array;`.
    - Crear `ValidadorDireccionHttp` (usando `App\Utils\PatronesValidacion` en vez de regex hardcodeados), `ValidadorTelefonoHttp` (extracción, división y validación de teléfonos de emergencia) y `ValidadorDiscapacidadHttp` (validación unificada de tipo, grado, carnet CONAPDIS, fechas emisión <= vencimiento y certificado).
  - **Verificación:** Confirmar que `TablasMaestrasController` ya no muta `$_POST`/`$_SERVER` y que las regex viven únicamente en `PatronesValidacion.php`.

- [x] **3.2.3 — Crear `App\Services\DiscapacidadService` y eliminar las 5 copias duplicadas en controladores**
  - **Archivo:** `app/Services/DiscapacidadService.php` *(crear)*, `app/Controller/RegistrosEmpleadosController.php` (L693-781), `app/Controller/RegistrosFamiliaresController.php` (L330-424), `app/Controller/EditarEmpleadoController.php` (L771-842), `app/Controller/EditarFamiliarController.php` (L428-491), `app/Controller/RegistrarFamiliarController.php` (L343-381)
  - **Acción:** Implementar `final class DiscapacidadService` inyectando `ValidadorDiscapacidadHttp` y `GestorDocumentos`, exponiendo `validarDatosOpcional()`, `guardarParaPersona()` y `asignarConDocumento()`. Reemplazar las 5 implementaciones duplicadas en los 5 controladores por llamadas al servicio (corrigiendo de paso la validación faltante de `fechaVencimiento < fechaEmision` en empleados).
  - **Verificación:** Confirmar eliminación de ~260 líneas duplicadas entre los 5 controladores.

- [x] **3.2.4 — Extraer sub-controlador `DocumentosController.php` desde `RegistrosEmpleadosController.php`**
  - **Archivo:** `app/Controller/DocumentosController.php` *(crear)*, `app/Controller/RegistrosEmpleadosController.php` (L528-692, L786-803), `app/router/web.php` (L114), `app/router/api.php` (L46, L132-133)
  - **Acción:** Mover `listarDocumentos`, `subirDocumento`, `reemplazarDocumento`, `descargarDocumento` y `formatearDocumento` a `final class DocumentosController extends BaseController` y apuntar las 4 rutas de documentos en `app/router/web.php` y `app/router/api.php` hacia `DocumentosController`.
  - **Verificación:** Confirmar que `RegistrosEmpleadosController.php` baja de ~803 líneas a menos de ~380 líneas y mantiene las mismas rutas HTTP exactas.

- [x] **3.2.5 — Extraer `App\Services\EmpleadoExpedienteService` para adelgazar `EditarEmpleadoController.php` y `RegistrarEmpleadoController.php`**
  - **Archivo:** `app/Services/EmpleadoExpedienteService.php` *(crear)*, `app/Controller/EditarEmpleadoController.php` (843 líneas), `app/Controller/RegistrarEmpleadoController.php` (298 líneas)
  - **Acción:** Mover la lógica transaccional de creación y actualización de empleado (`PersonasModel`, `EmpleadosModel`, `DireccionModel`, sincronización de `TelefonoPersonasModel`, carga de recaudos y regla de auto-activación de estatus `2 -> 1`) a `EmpleadoExpedienteService`, inyectando `ValidadorDireccionHttp`, `ValidadorTelefonoHttp`, `DiscapacidadService` y `GestorDocumentos`. Dejar ambos controladores enfocados únicamente en leer entrada HTTP, invocar el servicio y devolver respuesta HTTP/JSON.
  - **Verificación:** Confirmar que `EditarEmpleadoController.php` se reduce de 843 líneas a ~220 líneas sin perder ninguna validación ni campo.

- [x] **3.2.6 — Extraer `App\Services\FamiliaresService` para adelgazar los 3 controladores de familiares**
  - **Archivo:** `app/Services/FamiliaresService.php` *(crear)*, `app/Controller/RegistrarFamiliarController.php` (382 líneas), `app/Controller/EditarFamiliarController.php` (492 líneas), `app/Controller/RegistrosFamiliaresController.php` (463 líneas)
  - **Acción:** Centralizar en `final class FamiliaresService` los métodos duplicados exactamente entre `RegistrarFamiliarController` y `EditarFamiliarController` (`esParentescoHijo`, `esMenorDeNueve`, `generarCedulaTemporalUnica`, transacciones de alta/edición y subida de acta) más `verificarRelacionesPersonaExternas()` y eliminación segura desde `RegistrosFamiliaresController`.
  - **Verificación:** Confirmar 0 duplicación entre los 3 controladores de familiares.

- [x] **3.2.7 — Extraer `App\Services\TablasMaestrasService` desde `TablasMaestrasController.php`**
  - **Archivo:** `app/Services/TablasMaestrasService.php` *(crear)* y `app/Controller/TablasMaestrasController.php` (499 líneas)
  - **Acción:** Mover el catálogo de definiciones de las 25 Tablas Maestras, la aplicación de filtros SQL, la construcción/validación de payloads y las operaciones CRUD hacia `final class TablasMaestrasService`. Usar `LimpiarInputs::desdeArray($queryParams)` en lugar de `limpiarQuery()` que mutaba superglobales.
  - **Verificación:** Confirmar que `TablasMaestrasController.php` queda debajo de ~160 líneas y tiene 0 mutaciones de `$_POST` o `$_SERVER`.

- [x] **3.2.8 — Crear `App\Services\AbstractPrecargaService` y mover `cargaMasiva()` de `RegistroBeneficiosController` a `BeneficiosService`**
  - **Archivo:** `app/Services/AbstractPrecargaService.php` *(crear)*, `app/Services/BeneficiosService.php`, `app/Services/VacacionesService.php`, `app/Controller/RegistroBeneficiosController.php` (L156-238)
  - **Acción:** Extraer a `abstract class AbstractPrecargaService` los helpers comunes de manejo de lotes de precarga (normalización de `excluidos`, chunks de 500 IDs en transacción y validación de pendientes) extendida por `BeneficiosService` y `VacacionesService` (o composición limpia si no altera constructores de Dice — **verificar que `services.php` instancia `new BeneficiosService()` sin argumentos, por lo tanto el constructor de `AbstractPrecargaService` debe ser sin argumentos obligatorios**). Mover `cargaMasiva()` desde `RegistroBeneficiosController` hacia `BeneficiosService::generarCargaMasiva()`.
  - **Verificación:** Confirmar que `new BeneficiosService()` sigue funcionando con 0 argumentos (compatibilidad total con `app/config/services.php:128` sin tocarlo) y que `RegistroBeneficiosController` ya no ejecuta queries directas.

- [x] **3.2.9 — Centralizar consultas repetidas de personal (`EmpleadoDataTableService`, `DashboardService`, `CatalogosService`, `AusenciasRepososService`, `AsistenciaService`, `FichaTecnicaController`)**
  - **Archivo:** `app/Services/EmpleadoDataTableService.php` *(crear)*, `app/Services/DashboardService.php` *(crear)*, `app/Controller/RegistrosEmpleadosController.php`, `app/Controller/FichaTecnicaController.php`, `app/Controller/InicioController.php`, `app/Controller/RegistroAusenciaController.php`, `app/Services/CatalogosService.php`, `app/Services/AsistenciaService.php`, `app/Services/BeneficiosService.php`
  - **Acción:**
    - `EmpleadoDataTableService`: centralizar el query base de `EmpleadosModel`, subconsultas de ordenamiento y búsqueda global compartidos entre `RegistrosEmpleadosController::datatable()` y `FichaTecnicaController::datatable()`.
    - `FichaTecnicaController::obtenerDatosFicha()` (L174-177): delegar en `EmpleadosService::obtenerFichaTecnica()` ya existente en vez de duplicar el `DB::selectOne`.
    - `DashboardService`: extraer `consultarDatosReales()`, `construirSerieMensualVacia()` y `consultarSerieArchivosReales()` desde `InicioController.php` (dejando el controlador en ~60 líneas).
    - `AsistenciaService::listarRegistrosDetallados()` (L129-138) y `BeneficiosService::listar()` (L198-207): reemplazar formateo manual de nombres por `CatalogosService::formatearNombre(...)`.
    - `AsistenciaService::buscarReposoActivo()` (L320-347): delegar en `AusenciasRepososService::obtenerReposoActivoEnFecha()` para tener una sola fuente de verdad.
    - `CatalogosService`: unificar la lógica de filtro `ILIKE` compartida entre `buscarEmpleadosActivosParaSelect()` (L518) y `buscarPersonasParaSelect()` (L614) en un método privado `aplicarFiltroBusquedaPersona()`, y eliminar o deprecar los métodos sin uso que cargan tablas completas en RAM (`empleadosActivosParaSelect` L583 y `personasParaSelect` L686 si no tienen referencias).
  - **Verificación:** Confirmar que cada consulta de personal, ficha técnica, reposo activo y formateo de nombre existe en un único punto del backend.

---

### 3.3 Limpieza Total de Nomenclatura (Cero Letras Sueltas en PHP, Blade y JS)

- [x] **3.3.1 — Limpiar variables de 1 letra en `archivos.js` y `catalogo.js`**
  - **Archivo:** `resources/js/archivos.js` (L225, L256) y `resources/js/catalogo.js` (L215)
  - **Acción:** Renombrar `r` -> `raizEmpleado` y `e` -> `evento` en `archivos.js`; renombrar `m` -> `municipioItem` en `catalogo.js`.
  - **Verificación:** Confirmar 0 letras sueltas en ambos archivos.

- [x] **3.3.2 — Limpiar variables de 1 letra en `inicio.js` y `menuLateral.js`**
  - **Archivo:** `resources/js/inicio.js` (L60, L69, L72, L89) y `resources/js/menuLateral.js` (L73, L140, L158, L166-169, L178-180)
  - **Acción:** En `inicio.js`: `v` -> `valorEje`, `m` -> `metricas`, `el` -> `elementoMetrica`, `u` -> `usuarioItem`. En `menuLateral.js`: `el` -> `elementoTexto`, todos los `e` -> `evento`.
  - **Verificación:** Confirmar 0 letras sueltas ni `el` en ambos archivos.

- [x] **3.3.3 — Limpiar variables de 1 letra en `precarga_beneficios.js`, `precarga_vacaciones.js`, `registro_ausencia.js` y `registro_beneficios.js`**
  - **Archivo:** `resources/js/precarga_beneficios.js` (L53, L90), `resources/js/precarga_vacaciones.js` (L51, L77), `resources/js/registro_ausencia.js` (L256), `resources/js/registro_beneficios.js` (L286)
  - **Acción:** Renombrar `c` -> `casilla`, `r` -> `registroPrecarga` (o `radioTipo` en `registro_ausencia.js`), `d` -> `documentoRegla`.
  - **Verificación:** Confirmar 0 letras sueltas en los 4 archivos.

- [x] **3.3.4 — Limpiar variables de 1 letra en `registro_vacaciones.js`, `roles_permisos.js` y `usuarios.js`**
  - **Archivo:** `resources/js/registro_vacaciones.js` (L123, L134, L145), `resources/js/roles_permisos.js` (L111, L134), `resources/js/usuarios.js` (L66, L72, L214, L233, L339, L421, L425)
  - **Acción:** Renombrar `p` -> `periodoItem` / `permisoItem`, `r` -> `reposoItem` / `rolItem`, `h` -> `historialItem`, `c` -> `casillaPermiso`, `e` -> `evento`.
  - **Verificación:** Ejecutar búsqueda regex `\([a-z]\)|\b(el|ev)\b` en `resources/js/*.js` y confirmar 0 coincidencias.

- [x] **3.3.5 — Limpiar `(v)`, `_t`, `_d` en `tabla_asistencia.js`, `tabla_ausencias.js`, `tabla_beneficios.js` y `tabla_vacaciones.js`**
  - **Archivo:** `resources/js/templates/tabla_asistencia.js`, `tabla_ausencias.js`, `tabla_beneficios.js`, `tabla_vacaciones.js`
  - **Acción:** Reemplazar todos los `(v)` por `(valorCelda)` y `(_d, _t, fila)` por `(valorCelda, tipoRender, filaRegistro)`.
  - **Verificación:** Confirmar 0 coincidencias de `\(v\)|_t|_d` en los 4 archivos.

- [x] **3.3.6 — Limpiar `(v)`, `_t`, `_d` en `tabla_empleados.js`, `tabla_familiares.js`, `tabla_ficha_tecnica.js`, `tabla_precarga_beneficios.js`, `tabla_precarga_vacaciones.js`, `tabla_roles.js` y `tabla_usuarios.js`**
  - **Archivo:** `resources/js/templates/tabla_empleados.js`, `tabla_familiares.js`, `tabla_ficha_tecnica.js`, `tabla_precarga_beneficios.js`, `tabla_precarga_vacaciones.js`, `tabla_roles.js`, `tabla_usuarios.js`
  - **Acción:** Reemplazar todos los `(v)`, `(_d, _t, fila)` y `(valor, _t, fila)` por `(valorCelda, tipoRender, filaRegistro)`.
  - **Verificación:** Buscar `\(v\)|_t|_d` en todo `resources/js/templates/` y confirmar 0 coincidencias.

- [x] **3.3.7 — Limpiar variables de 1 o 2 letras en `calendario.js`, `crearDropdownAcciones.js` y `selectPersonalizado.js`**
  - **Archivo:** `resources/js/components/calendario/calendario.js` (L62, L291, L297), `resources/js/components/dropdown/crearDropdownAcciones.js` (L175), `resources/js/components/select/selectPersonalizado.js` (L170, L184, L248, L383, L400, L431)
  - **Acción:** Renombrar `f` -> `fechaBloqueada`, `_f, _s` -> `fechasSeleccionadas, fechaTexto`, `ev` -> `evento`, `el` -> `elementoOpcion`, `q` -> `terminoConsulta`, `op` -> `opcionItem`.
  - **Verificación:** Confirmar 0 letras sueltas ni `el`/`ev`/`op` en los 3 componentes.

- [x] **3.3.8 — Limpiar variables de 1 o 2 letras en `calcularDiasHabiles.js`, `calcularDiasEntreFechas.js` y `formatearFecha.js`**
  - **Archivo:** `resources/js/utils/calcularDiasHabiles.js` (L59-70, L141-142), `resources/js/utils/calcularDiasEntreFechas.js` (L10-11), `resources/js/utils/formatearFecha.js` (L36-37, L80-81, L101-102)
  - **Acción:** Renombrar `a`..`m` en cálculo de Pascua por nombres descriptivos (`cicloMetonico`, `siglo`, `anioSiglo`, `bisiestosSiglo`, `restoSiglo`, `correccionLunar`, `ajusteOrbital`, `epacta`, `bisiestosAnio`, `restoAnio`, `diaSemanaPascua`, `ajusteMes`), `a` -> `anioIterado`, `f` -> `fechaFeriado`, `f1, f2` -> `fechaInicioObj, fechaFinObj`, `dd, mm` -> `diaTexto, mesTexto`.
  - **Verificación:** Revisar la aritmética de fechas y confirmar 0 letras sueltas en `resources/js/utils/`.

- [x] **3.3.9 — Renombrar variables de 1 letra en `inicio.blade.php`**
  - **Archivo:** `resources/views/inicio.blade.php` (L47 `$m`, L158 `$idx => $ua`, L241 `$u`)
  - **Acción:** Renombrar `$m` -> `$metricasInicio`, `$idx => $ua` -> `$indiceUsuario => $usuarioActivo`, `$u` -> `$usuarioFila`.
  - **Verificación:** Buscar `\$[a-z]\b` en `resources/views/` y confirmar 0 coincidencias.

- [x] **3.3.10 — Limpiar variables de 1 letra en todos los controladores PHP (`app/Controller/*.php`)**
  - **Archivo:** `app/Controller/FichaTecnicaController.php` (`$q`), `InicioController.php` (`$i`), `RegistroAusenciaController.php` (`$p`, `$r`), `RegistroBeneficiosController.php` (`$q`), `RegistrosEmpleadosController.php` (`$q`, `$d`), `RegistrosFamiliaresController.php` (`$q`, `$d`), `TablasMaestrasController.php` (`$m`, `$q`), `UsuariosController.php` (L184-191), y todos los `catch (Throwable $e)` en `app/Controller/*.php`
  - **Acción:** Renombrar `$e` -> `$excepcion` (delegando en `$this->responderExcepcion(...)`), `$q` -> `$consulta`, `$d` -> `$documento`, `$i` -> `$mesesAtras`, `$p` -> `$permisoItem`, `$r` -> `$reposoItem`, `$m` -> `$modelo`.
  - **Verificación:** Buscar `\$[a-z]\b` en `app/Controller/` y confirmar 0 coincidencias.

- [x] **3.3.11 — Limpiar variables de 1 letra en servicios y utilidades PHP (`app/Services/*.php` y `app/Utils/Config.php`)**
  - **Archivo:** `app/Services/AsistenciaService.php` (`$f` -> `$filaAsistencia`), `CatalogosService.php` (`$q` -> `$subconsulta`, `$op` -> `$operadorLike`, `$a, $b` -> `$empleadoPrimero, $empleadoSegundo`), `ExploradorArchivosService.php` (`$s` -> `$segmentoRuta`), `GestorDocumentos.php` (`$e` -> `$excepcion`), `UsuariosService.php` (`$p` -> `$permisoModelo`, `$r` -> `$conteoFila`/`$rolModelo`, `$f` -> `$filaUsuario`, `$u` -> `$usuarioModelo`), `VacacionesService.php` (`$q` -> `$consultaFeriado`, `$a`..`$m` -> nombres descriptivos de cálculo de Pascua), `app/Utils/Config.php` (`$i` -> `$indiceSegmento`)
  - **Acción:** Renombrar cada variable de 1 letra en los 7 archivos PHP preservando comportamiento exacto.
  - **Verificación:** Ejecutar búsqueda regex `\$[a-z]\b` en `app/Services/`, `app/http/` y `app/Utils/` y confirmar 0 coincidencias.

---

## FASE 4 (ÚLTIMA): AUDITORÍA Y OPTIMIZACIÓN DE RENDIMIENTO (BD, BACKEND, FRONTEND Y DATATABLES)

> **Diagnóstico base de rendimiento previo a optimizar (verificado en auditoría inicial):**
> - **Consultas / Vistas MÁS LENTAS:**
>   1. `GET /api/archivos/raices` (`ExploradorArchivosService::raices`): sin `LIMIT`, subconsulta correlacionada doble O(N×M) en `documentos` + `familiares`, y `is_file()` por cada empleado.
>   2. `GET /api/beneficios`, `GET /api/beneficios/precarga` y `GET /beneficios/precarga`: sin `LIMIT` ni paginación server-side, 6 JOINs que multiplican filas deduplicadas en PHP, `fn_calcular_edad` fila por fila, y `renderPrecarga()` cargando toda la lista solo para contarla.
>   3. `GET /inicio` + `GET /api/inicio/datos`: ~15 queries ejecutadas **dos veces** (SSR + AJAX inmediato), descarga toda la tabla `empleados` en RAM para `pluck` de departamentos, y descarga todas las fechas de `documentos` de 6 meses para agrupar en PHP.
>   4. `POST /api/empleados/datatable`: 3 `COUNT(*)` por petición, `SELECT *` en 9 relaciones incluyendo TODOS los documentos históricos para filtrar tipo 10 en PHP, `CAST(cedula AS TEXT) ILIKE` y `whereHas` en búsqueda.
>   5. `POST /api/familiares/datatable`: doble `COUNT(*)`, `SELECT *` en 6 relaciones (incluyendo `empleado.cargo` sin usar y TODOS los documentos), subconsultas con `JOIN` en `ORDER BY`.
>   6. `GET /api/vacaciones`: descarga **toda** la tabla `solicitud_vacaciones` en memoria (sin `whereIn`), más 4 `COUNT(*)` separados.
>   7. `GET /api/ausencias`: 3 vistas de 250 filas independientes + 3 `COUNT(*)` (con riesgo de desalineación >250).
> - **Consultas / Vistas MÁS RÁPIDAS (también se optimizarán para llevarlas al máximo nivel):**
>   1. `GET /api/archivos/empleado/@id` y `GET /api/ficha-tecnica/empleado/@id` (lookup por PK / PL/pgSQL directo).
>   2. `GET /api/ubicacion/municipios/@estadoId`, `GET /api/ubicacion/parroquias/@municipioId`, `GET /api/vacaciones/feriados`.
>   3. `GET /api/select/empleados` y `GET /api/select/personas` (`toBase()`, `LIMIT 30`, sin hidratación Eloquent).
>   4. `GET /api/asistencia`, `GET /api/usuarios`, `GET /api/roles` y `POST /api/ficha-tecnica/datatable`.

---

### 4.1 Optimización de Consultas SQL / Eloquent en PostgreSQL (Sin Migraciones)

- [x] **4.1.1 — Optimizar `ExploradorArchivosService::raices()` (Rank #1 más lenta)**
  - **Archivo:** `app/Services/ExploradorArchivosService.php` (L37-82)
  - **Acción:**
    - Reemplazar la subconsulta correlacionada doble O(N×M) (L52-54) por 2 agregaciones SQL independientes o `LEFT JOIN` agregados (`SELECT persona_id, COUNT(*) AS total FROM documentos GROUP BY persona_id` y conteo agrupado por `familiares.empleado_id`), sumando totales en O(N).
    - Agregar proyección estricta de columnas y límite/paginación opcional (`limite`, `offset` o búsqueda por término).
    - Evitar `is_file()` repetitivo en bucle escaneando el directorio `app/storage/photos` una sola vez con `scandir()` y construyendo un mapa `array_flip($archivosFotos)` en O(1) por empleado.
  - **Verificación:** Confirmar eliminación total de la subconsulta correlacionada y reducción de llamadas `is_file()` de N a 1 lectura de directorio.

- [x] **4.1.2 — Optimizar `BeneficiosService::listar()`, `listarPrecarga()` y `RegistroBeneficiosController::renderPrecarga()` (Rank #2 más lenta)**
  - **Archivo:** `app/Services/BeneficiosService.php` (L154-247, L264-342) y `app/Controller/RegistroBeneficiosController.php` (L57-65)
  - **Acción:**
    - En `RegistroBeneficiosController::renderPrecarga()` (L59-63): reemplazar `$this->beneficiosService->listarPrecarga()` + `count()` por `$this->beneficiosService->contarPendientes()` (1 simple `COUNT(*)` en vez de descargar todos los registros).
    - En `BeneficiosService::listar()`: eliminar la multiplicación cartesiana producida por `LEFT JOIN familiares` usando `LEFT JOIN LATERAL (... LIMIT 1)` o subconsulta por `persona_id` en PostgreSQL, seleccionar únicamente las columnas requeridas, y exponer soporte de paginación server-side (`listarPaginado()` compatible con `DataTableEloquent` o parámetros `start`/`length`/`search`/`estatus`).
    - En `BeneficiosService::listarPrecarga()`: reemplazar `fn_calcular_edad(...)` por cálculo nativo `EXTRACT(YEAR FROM age(current_date, personas.fecha_nacimiento))::int` en PostgreSQL y añadir proyección mínima de columnas.
  - **Verificación:** Confirmar que `renderPrecarga()` ya no descarga registros y que `listar()` no necesita deduplicación manual `$vistos[$dtId]` por filas duplicadas.

- [x] **4.1.3 — Optimizar `InicioController` / `DashboardService` y eliminar doble carga inicial en `inicio.js` (Rank #3 más lenta)**
  - **Archivo:** `app/Services/DashboardService.php` (o `app/Controller/InicioController.php` L65-250), `resources/views/inicio.blade.php` y `resources/js/inicio.js` (L135-145)
  - **Acción:**
    - Unificar los 3 `COUNT(*)` sobre `ausencia_justificada` en 1 sola consulta PostgreSQL con `COUNT(*) FILTER (WHERE tipo_ausencia = 1) AS permisos`, `COUNT(*) FILTER (WHERE tipo_ausencia = 2) AS reposos`, `COUNT(*) FILTER (WHERE fecha_inicio <= ? AND fecha_fin >= ?) AS ausencias_hoy`.
    - En la resolución de departamentos de `usuarios_activos`: filtrar `->whereIn('empleados.empleado_id', $empleadoIds)` en lugar de cargar toda la tabla `empleados` con `pluck()`.
    - En `consultarSerieArchivosReales()`: reemplazar `pluck('fecha_subida')` + bucle PHP por `SELECT to_char(fecha_subida, 'YYYY-MM') AS clave_mes, COUNT(*) AS total FROM documentos WHERE fecha_subida >= ? GROUP BY 1`.
    - En `inicio.js`: eliminar la petición AJAX automática inmediata a `GET /api/inicio/datos` al cargar la página cuando los datos iniciales ya vienen renderizados vía SSR en el DOM (mantener el endpoint para recargas bajo demanda o modal "Ver todos"/"Ver bitácora").
  - **Verificación:** Confirmar que abrir `/inicio` ejecuta 1 sola ronda de queries optimizadas (no 2) y que no se descarga la tabla completa `empleados` ni todas las fechas de `documentos`.

- [x] **4.1.4 — Optimizar `DataTableEloquent.php` eliminando `COUNT(*)` redundante y mejorando búsqueda numérica**
  - **Archivo:** `app/Services/DataTableEloquent.php` (L40-70, L185-225)
  - **Acción:**
    - Evitar el segundo `contarRegistros()` cuando `$busqueda === ''` y el callback `$aplicarFiltros` no modificó la consulta (comparando el SQL/bindings antes y después de aplicar filtros y búsqueda, o pasando bandera `$tieneFiltrosActivos`): si no hay filtros ni búsqueda, asignar `$recordsFiltered = $recordsTotal` directamente (ahorra 1 `COUNT(*)` completo en cada página).
    - En `aplicarBusqueda()`: cuando `$termino` sea puramente numérico (`ctype_digit($termino)`) y la columna sea `cedula` o `persona.cedula`, añadir condición exacta `where('cedula', (int) $termino)` (o usar rango/índice) antes del fallback `ILIKE` para habilitar búsqueda indexada en PostgreSQL.
  - **Verificación:** Confirmar que una consulta DataTables sin filtros ejecuta 1 solo `COUNT(*)` en vez de 2.

- [x] **4.1.5 — Optimizar `RegistrosEmpleadosController::datatable()` / `EmpleadoDataTableService` (Rank #4 más lenta)**
  - **Archivo:** `app/Controller/RegistrosEmpleadosController.php` / `app/Services/EmpleadoDataTableService.php`
  - **Acción:**
    - Reemplazar todos los `with([...])` sin proyección por relaciones con columnas exactas (`persona:persona_id,primer_nombre,segundo_nombre,primer_apellido,segundo_apellido,cedula,nacionalidad,fecha_nacimiento,genero`, `cargo:cargo_id,cargo`, `departamento:departamento_id,departamento`, `dependencia:dependencia_id,dependencia`, `estatus:estatus_id,estatus`, `nivelAcademico:nivel_academico_id,nivel_academico`, `carrera:carrera_id,carrera`, `persona.telefonos:telefono_id,persona_id,numero_telefono,emergencia`, `persona.detallesDiscapacidad:dtdiscapacidad_id,persona_id,grado_discapacidad_id,carnet_conapdis,fecha_emision,fecha_vencimiento`, `persona.detallesDiscapacidad.gradoDiscapacidad:grado_discapacidad_id,grado_discapacidad`).
    - Restringir eager load de `persona.documentos` directamente en SQL con cierre: `->select(['documento_id', 'persona_id', 'tipo_documento_id', 'nombre_original', 'estatus_documento'])->where('tipo_documento_id', 10)->where('estatus_documento', 'Vigente')` para dejar de descargar todos los documentos históricos de cada empleado.
    - Calcular el resumen `activos`/`inactivos` únicamente cuando `$draw === 1` o cuando cambie un filtro (o en una única consulta condicional) en lugar de repetir `COUNT(*)` extra en cada paginación.
  - **Verificación:** Confirmar 0 `SELECT *` en las relaciones eager-loaded y que `persona.documentos` solo consulta tipo 10 Vigente.

- [x] **4.1.6 — Optimizar `RegistrosFamiliaresController::datatable()` y `destroy()` (Rank #5 más lenta)**
  - **Archivo:** `app/Controller/RegistrosFamiliaresController.php` (L52-233, L431-462) / `app/Services/FamiliaresService.php`
  - **Acción:**
    - Eliminar `'empleado.cargo'` de `with([...])` (se cargaba sin usarse en `transformar()`).
    - Especificar columnas exactas en `persona`, `tipoParentesco`, `empleado`, `empleado.persona`, `persona.detallesDiscapacidad` y filtrar `persona.documentos` en SQL por `tipo_documento_id = 10` y `estatus_documento = 'Vigente'`.
    - En `verificarRelacionesPersonaExternas()`: consolidar las 9 consultas `EXISTS` secuenciales en 1 sola consulta PostgreSQL `SELECT EXISTS(...) AS rel_1, EXISTS(...) AS rel_2, ...` (de 9 roundtrips a 1 solo roundtrip).
  - **Verificación:** Confirmar que `empleado.cargo` fue removido, `persona.documentos` está filtrado en SQL y la verificación de integridad referencial usa 1 sola consulta.

- [x] **4.1.7 — Optimizar `RegistroVacacionesController::listar()` y `VacacionesService::resumenConteos()` (Rank #6 más lenta)**
  - **Archivo:** `app/Controller/RegistroVacacionesController.php` (L210-249) y `app/Services/VacacionesService.php` (L205-217)
  - **Acción:**
    - En `RegistroVacacionesController::listar()` (L216): filtrar `SolicitudVacacionesModel::query()->whereIn('solicitud_vacaciones_id', $idsSolicitudes)->get(['solicitud_vacaciones_id', 'estatus', 'gerencia'])` en lugar de descargar toda la tabla `solicitud_vacaciones` sin `WHERE`.
    - En `VacacionesService::resumenConteos()` (L205-217): fusionar los 4 `COUNT(*)` separados en 1 sola consulta `SELECT COUNT(*) AS total, COUNT(*) FILTER (WHERE estatus = 1) AS pendientes, COUNT(*) FILTER (WHERE estatus IN (2, 4)) AS aprobadas, COUNT(*) FILTER (WHERE estatus = 6) AS suspendidas FROM solicitud_vacaciones`.
  - **Verificación:** Confirmar eliminación del full-table scan en L216 y reducción de 4 queries a 1 en `resumenConteos()`.

- [x] **4.1.8 — Optimizar `RegistroAusenciaController::listar()` y `AusenciasRepososService::resumenConteos()` (Rank #7 más lenta)**
  - **Archivo:** `app/Controller/RegistroAusenciaController.php` (L51-104) y `app/Services/AusenciasRepososService.php` (L30-36)
  - **Acción:**
    - Tras obtener los IDs de `vw_ausencias_justificadas`, filtrar `vw_detalle_permisos` y `vw_detalle_reposos` con `whereIn('ausencia_id', $idsAusencias)` (elimina el bug de desalineación cuando hay >250 registros y evita leer filas innecesarias).
    - Fusionar los 3 `COUNT(*)` de `AusenciasRepososService::resumenConteos()` en 1 sola consulta con `COUNT(*) FILTER (WHERE ...)`.
  - **Verificación:** Confirmar 1 sola query de resumen y filtrado exacto por `$idsAusencias`.

- [x] **4.1.9 — Optimizar `FichaTecnicaController::datatable()` (proyecciones explícitas y mapa de fotos)**
  - **Archivo:** `app/Controller/FichaTecnicaController.php` (L69-160)
  - **Acción:** Especificar columnas exactas en todos los `with([...])` (`persona`, `dependencia`, `departamento`, `cargo`, `estatus`, `nivelAcademico`, `carrera`) y resolver `foto_url` con mapa de directorio en memoria en lugar de `is_file()` por cada fila.
  - **Verificación:** Confirmar 0 `SELECT *` en las relaciones cargadas por `FichaTecnicaController`.

- [x] **4.1.10 — Optimizar `AsistenciaService.php` (habilitar índice B-tree en `fecha` y fusionar `COUNT(*)`)**
  - **Archivo:** `app/Services/AsistenciaService.php` (L45-86, L122, L190, L254, L290)
  - **Acción:** Reemplazar todas las llamadas `whereDate('fecha', $dia)` sobre la columna `DATE` por `where('fecha', $dia)` para permitir uso de índices en PostgreSQL, y fusionar los 3 `COUNT(*)` de `detalle_asistencia` en `resumenDia()` en 1 sola consulta con `COUNT(*) FILTER (WHERE ...)`.
  - **Verificación:** Confirmar 0 usos de `whereDate('fecha', ...)` y reducción de 5 a 3 consultas en `resumenDia()`.

- [x] **4.1.11 — Eliminar consulta N+1 en `UsuariosService::listarRolesConDetalle()` y fusionar conteos de `resumenSeguridad()`**
  - **Archivo:** `app/Services/UsuariosService.php` (L73-92, L409-438)
  - **Acción:** Reemplazar el `RolPermisoModel::where('rol_id', ...)` dentro del `foreach` (L417-435) por 1 sola query `RolPermisoModel::query()->get(['rol_id', 'permiso_id'])->groupBy('rol_id')`. En `resumenSeguridad()`, unificar los 3 `COUNT(*)` de `usuarios` en 1 consulta con `COUNT(*) FILTER (WHERE estatus = 1)`.
  - **Verificación:** Confirmar eliminación del N+1 y reducción de 5 a 3 consultas en `resumenSeguridad()`.

- [x] **4.1.12 — Optimizar caché de `CatalogosService`, proyecciones de `TablasMaestrasService` y consolidar login en `SesionController`**
  - **Archivo:** `app/Services/CatalogosService.php`, `app/Services/TablasMaestrasService.php` (o `TablasMaestrasController.php`), `app/Controller/SesionController.php` (L60-93)
  - **Acción:** En `CatalogosService::cargos()`, evitar doble consulta cuando `EditarEmpleadoController::render()` solicita `cargos(false)` y `cargos(true)` en el mismo ciclo filtrando en memoria sobre el `$memo`. En `TablasMaestrasService`, seleccionar solo las columnas necesarias por tabla (especialmente en `parroquias` y `municipios`). En `SesionController::autentecacion()`, consolidar los 4 roundtrips de autenticación en 1 consulta sobre `usuarios` + 1 consulta a `fn_obtener_datos_usuario` solo tras verificar la contraseña.
  - **Verificación:** Confirmar reducción de 4 a 2 roundtrips en login y proyección de columnas en Tablas Maestras.

- [x] **4.1.13 — Optimizar las consultas más rápidas (`/api/select/empleados`, `/api/select/personas`, `/api/ubicacion/*`, `/api/vacaciones/feriados`, `/api/archivos/empleado/@id`)**
  - **Archivo:** `app/Services/CatalogosService.php` (L518-681), `app/Controller/RegistrarEmpleadoController.php` (L279-297), `app/Controller/RegistroVacacionesController.php` (L254-273), `app/Services/ExploradorArchivosService.php` (L101-145)
  - **Acción:** En `CatalogosService::buscarEmpleadosActivosParaSelect()` y `buscarPersonasParaSelect()`, cuando `$termino` sea puramente numérico (`ctype_digit($termino)`), ejecutar coincidencia directa `personas.cedula = (int) $termino` antes del fallback `ILIKE` para explotar índice B-tree en PostgreSQL. En `municipios()`, `parroquias()` y `feriados()`, añadir header HTTP `Cache-Control: private, max-age=60` para evitar recargas repetidas desde el navegador. En `ExploradorArchivosService::perfilEmpleado()`, proyectar estrictamente las columnas usadas.
  - **Verificación:** Confirmar búsqueda numérica indexada en selects remotos y headers de caché en ubicación/feriados.

---

### 4.2 Optimización de Peticiones `fetch` / `Solicitud` y Rendimiento Frontend JS

- [x] **4.2.1 — Agregar caché TTL opcional, deduplicación in-flight, timeout y `AbortSignal.any` en `Solicitud.js`**
  - **Archivo:** `resources/js/class/Solicitud.js` (L34-141)
  - **Acción:**
    - Combinar `signalExterna` con el `AbortController` interno de `claveCancelacion` mediante `AbortSignal.any(...)` (con fallback seguro si el entorno no lo soporta) para no descartar señales externas.
    - Añadir soporte de `cacheTtlMs` opcional en `Solicitud.get(url, { cacheTtlMs: 60000 })` y un `Map` de promesas en vuelo (`peticionesEnVuelo`) para deduplicar peticiones `GET` idénticas simultáneas (resuelve el race condition de `obtenerCatalogosDiscapacidad()` y `asegurarPermisosPorRol()`).
    - Agregar timeout configurable (default `25000ms`) para evitar spinners colgados.
    - Permitir reenviar `opciones` en `Solicitud.all(urls, opciones)` y eliminar `console.error` suelto en producción.
  - **Verificación:** Confirmar que 2 llamadas simultáneas a `Solicitud.get(mismaUrl)` disparan 1 solo `fetch`.

- [x] **4.2.2 — Optimizar `selectPersonalizado.js` (eliminar memory leak, doble render y layout thrashing)**
  - **Archivo:** `resources/js/components/select/selectPersonalizado.js` (L88-127, L162-259, L318-340, L386-411)
  - **Acción:**
    - Reemplazar el `document.addEventListener('click', ...)` creado por cada instancia (L325-329) por un **único listener global delegado** en `document` (igual que `crearDropdownAcciones.js`), eliminando fugas de memoria al destruir modales o tablas.
    - Eliminar el doble render en selección (L319-320) y en `actualizarOpcionesSelect` (L401-411).
    - Envolver `posicionarDropdown` en `scroll` y `resize` (L246-254) con `requestAnimationFrame` throttle.
    - Usar `DocumentFragment` en `actualizarOpcionesSelect` (L386-394) para insertar todas las `<option>` en un solo reflow.
    - Cachear respuestas remotas por término (`Map` por URL + término) y generar `claveRemota` con contador incremental único en vez de `indice` reiniciable.
  - **Verificación:** Confirmar que solo se registra 1 listener global de `click` en `document` sin importar cuántos selects existan.

- [x] **4.2.3 — Activar caché de perfiles/árboles en `archivos.js`**
  - **Archivo:** `resources/js/archivos.js` (L178-281)
  - **Acción:** Consultar `cachePerfiles` y `cacheArboles` antes de invocar `Solicitud.get('/api/archivos/empleado/' + empleadoId)`, y usar `cacheTtlMs: 30000` en `/api/archivos/raices` con invalidación explícita al pulsar recargar.
  - **Verificación:** Confirmar que seleccionar dos veces al mismo empleado dispara 1 sola petición de red.

- [x] **4.2.4 — Eliminar llamadas redundantes y race condition en `registro_beneficios.js`**
  - **Archivo:** `resources/js/registro_beneficios.js` (L125-318)
  - **Acción:** Suprimir la doble invocación a `consultarVigenciaPrevio()` y `cargarFamiliaresEmpleado()` dentro de `cargarBeneficioEnFormulario`, hacer `await cargarFamiliaresEmpleado()` antes de `consultarVigenciaPrevio()` al cambiar `chkEsFamiliar`, y activar `cacheTtlMs: 60000` al listar familiares del titular.
  - **Verificación:** Confirmar 1 sola consulta documental al editar un beneficio y 0 race conditions al activar checkbox de familiar.

- [x] **4.2.5 — Paralelizar cargas con `Promise.all` en `registro_vacaciones.js` y `catalogo.js`**
  - **Archivo:** `resources/js/registro_vacaciones.js` (L368-369, L483-484, L604-605) y `resources/js/catalogo.js` (L207, L454-456)
  - **Acción:** En `registro_vacaciones.js`, ejecutar `await Promise.all([cargarSolicitudes(), selectEmpleado?.value ? consultarSaldoEmpleado(selectEmpleado.value) : Promise.resolve()])` en los 3 puntos secuenciales. En `catalogo.js`, ejecutar `await Promise.all([cargarMunicipiosSelect(..., 'todos', true), cargarCatalogo(catalogoActivo)])` al cambiar de estado.
  - **Verificación:** Confirmar ejecución paralela sin esperas secuenciales innecesarias en ambos archivos.

- [x] **4.2.6 — Optimizar peticiones en `usuarios.js`, `registro_ausencia.js`, `editar_familiar.js` y `registrar_familiar.js`**
  - **Archivo:** `resources/js/usuarios.js` (L154-177), `resources/js/registro_ausencia.js` (L279, L312, L331, L443), `resources/js/editar_familiar.js` (L247), `resources/js/registrar_familiar.js` (L257)
  - **Acción:** En `usuarios.js`, deduplicar la promesa en vuelo de `asegurarPermisosPorRol()`. En `registro_ausencia.js`, añadir `claveCancelacion` a los GET de detalle/edición/listado e invocar `await cargarAusencias()` tras convalidar un reposo (L312). En `editar_familiar.js` y `registrar_familiar.js`, activar `cacheTtlMs: 60000` en `GET /api/empleados/${empleadoId}`.
  - **Verificación:** Confirmar que `registro_ausencia.js` actualiza la tabla al convalidar y los endpoints repetitivos usan caché/cancelación.

---

### 4.3 Optimización de DataTables (`https://datatables.net/`)

- [x] **4.3.1 — Aplicar opciones oficiales de rendimiento en `GestorDataTable.js`**
  - **Archivo:** `resources/js/class/GestorDataTable.js` (L39-208)
  - **Acción:**
    - Habilitar `deferRender: true` en modo client-side (L159-161) para crear nodos DOM únicamente de la página visible (siguiendo documentación oficial de DataTables).
    - Habilitar `processing: true` en modo `serverSide` y agregar `searchDelay: 400` (opción oficial DataTables) para evitar disparar un `POST` al servidor en cada pulsación de tecla.
    - Corregir el bug de `if (res.aborted) return;` (L148) manteniendo `processing` limpio si no hay otra solicitud pendiente.
    - Corregir el memory leak en `destruir()` (L170-182, L197-208) vinculando el listener `click` de `alAccionar` con un `AbortController` que se aborte en `destruir()`.
    - Optimizar `transformarSelectLongitud` y `lucide.createIcons`: ejecutar `transformarSelectLongitud` **una sola vez** en `init` (no en cada `draw` ni triplicado en constructor+init+draw), y en el evento `draw` invocar `window.lucide?.createIcons({ root: tablaElemento })` acotado estrictamente al `<tbody>` / `tablaElemento` en vez de escanear todo el `document`.
  - **Verificación:** Comprobar en `GestorDataTable.js` la presencia de `deferRender: true`, `searchDelay: 400`, `AbortController` en `destruir()`, y `createIcons({ root: ... })` acotado.

- [x] **4.3.2 — Optimizar definiciones de columnas en todos los `resources/js/templates/tabla_*.js`**
  - **Archivo:** Todos los archivos en `resources/js/templates/tabla_*.js` (13 archivos incluyendo `tabla_detalles_vacaciones.js`)
  - **Acción:**
    - Asegurar `orderable: false, searchable: false` en todas las columnas no ordenables/buscables (fotos, checkboxes, botones de discapacidad, acciones).
    - Definir `defaultContent: '—'` en columnas simples para simplificar renderers y evitar excepciones cuando un campo llegue `null` o `undefined`.
    - En columnas de acciones, evitar lógica pesada o creación de regex en cada render de celda.
  - **Verificación:** Revisar los 13 archivos de `resources/js/templates/` confirmando `orderable: false, searchable: false` en columnas de control/avatar y `defaultContent` consistente.

- [x] **4.3.3 — Evaluar y habilitar carga paginada `serverSide: true` en tablas de crecimiento continuo**
  - **Archivo:** `resources/js/registro_beneficios.js`, `app/Controller/RegistroBeneficiosController.php`, `app/router/api.php`, `resources/js/detalles_vacaciones.js`, `app/Controller/DetallesVacacionesController.php`
  - **Acción:** Conectar `#tabla-beneficios` (y opcionalmente `#tabla-detalles-vacaciones` si supera 250 filas) a un endpoint server-side (`/api/beneficios/datatable` con `GestorDataTable` en modo `serverSide: true`, `processing: true`, `searchDelay: 400`) en lugar de descargar toda la tabla `detalle_beneficio` en memoria del navegador; mantener `deferRender: true` en tablas acotadas (`tabla-usuarios`, `tabla-roles`, `tabla-catalogo`, `tabla-precarga-*`).
  - **Verificación:** Confirmar que `#tabla-beneficios` pagina desde PostgreSQL sin descargar toda la tabla en un solo JSON.

---

### 4.4 Entregable Obligatorio al Finalizar la Fase 4: `REPORTE_OPTIMIZACION.md`

- [x] **4.4.1 — Medir y documentar el estado inicial vs final y generar `REPORTE_OPTIMIZACION.md`**
  - **Archivo:** `REPORTE_OPTIMIZACION.md` *(crear en la raíz del proyecto)*
  - **Acción:** Redactar el reporte técnico completo estructurado con las siguientes secciones obligatorias:
    1. **Resumen Ejecutivo:** Impacto global en número de consultas SQL por vista, reducción de transferencia de datos, eliminación de N+1 y mejoras de renderizado en navegador/DataTables.
    2. **Ranking de Consultas y Vistas MÁS LENTAS (Antes vs. Después):** Tabla comparativa detallando cada vista/endpoint más lento (`GET /api/archivos/raices`, `GET /api/beneficios` y `/beneficios/precarga`, `GET /inicio`, `POST /api/empleados/datatable`, `POST /api/familiares/datatable`, `GET /api/vacaciones`, `GET /api/ausencias`), el cuello de botella exacto detectado antes (N+1, `SELECT *`, subconsultas correlacionadas, sin `LIMIT`, doble `COUNT(*)`, doble carga SSR+AJAX) y la optimización exacta aplicada para acelerar cada una.
    3. **Ranking de Consultas y Vistas MÁS RÁPIDAS (Antes vs. Después):** Tabla detallando las consultas que ya eran rápidas (`GET /api/archivos/empleado/@id`, `GET /api/ficha-tecnica/empleado/@id`, `GET /api/ubicacion/*`, `GET /api/vacaciones/feriados`, `GET /api/select/empleados`, `GET /api/select/personas`, `GET /api/asistencia`, `GET /api/usuarios`, `GET /api/roles`, `POST /api/ficha-tecnica/datatable`, `POST /api/autenticacion`) y las optimizaciones exactas aplicadas para volverlas aún más eficientes (búsqueda indexada por cédula numérica, `where()` en vez de `whereDate()`, caché HTTP/JS, proyección de columnas, consolidación de login y eliminación de N+1 en roles).
    4. **Optimizaciones de Frontend (`Solicitud.js`, `selectPersonalizado.js` y Scripts de Página):** Detalle de caché TTL, deduplicación in-flight, paralelización `Promise.all`, eliminación de memory leaks y rAF throttle.
    5. **Optimizaciones de DataTables (`GestorDataTable.js` y `tabla_*.js`):** Detalle de `deferRender: true`, `processing: true`, `searchDelay: 400`, migración `serverSide` y acotamiento de `lucide.createIcons({ root })`.
    6. **Verificación de Restricciones Cumplidas:** Confirmación explícita de que `app/config/` no fue tocado, no se crearon ni ejecutaron tests, no se crearon migraciones, y se eliminó el 100% de variables de una letra en los archivos intervenidos.
  - **Verificación:** Confirmar que `REPORTE_OPTIMIZACION.md` existe en la raíz del proyecto y documenta tanto las consultas/vistas más lentas como las más rápidas con su optimización exacta aplicada.

- [x] **4.4.2 — Compilar activos CSS/JS con Tailwind CSS v4 / Vite y revisión visual final**
  - **Archivo:** `resources/css/output.css` (generado vía build de Tailwind/Vite, sin ejecutar tests)
  - **Acción:** Ejecutar `npm run build` (o compilar Tailwind CSS v4 según `package.json`: `npx @tailwindcss/cli -i ./resources/css/input.css -o ./resources/css/output.css`) para regenerar todas las utilidades nuevas usadas en las Fases 1 a 4 (como `bg-zinc-800`, `bg-marca-700`, `bg-yellow-400`, `hover:-translate-y-0.5`, `self-start`, `h-fit`, `w-fit`, `xl:col-span-9`, etc.). Verificar con `git status` que ningún archivo bajo `app/config/`, `tests/` ni `migrations/` fue modificado o creado.
  - **Verificación:** Confirmar que la compilación CSS termina sin errores y que `git status` respeta al 100% todas las zonas prohibidas.

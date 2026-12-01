# PLAN DE ACTUALIZACIÓN ATLAS V3 — GUÍA DE EJECUCIÓN ATÓMICA

> **Ejecutor objetivo:** Gemini 4 Hydrogen (modo High)  
> **Proyecto:** Sistema de Gestión de Talento Humano **Atlas — INCES** (FlightPHP + Eloquent ORM Standalone + BladeOne + Tailwind CSS v4 + Vite + PostgreSQL + DataTables 3.1.5)  
> **Documento complementario obligatorio:** [reglas.md](reglas.md) (Matriz de Elegibilidad de los 37 beneficios del Contrato Colectivo INCES).  
> **Instrucción de ejecución:** Ejecutar **estrictamente en orden secuencial**, marcando `- [x]` únicamente después de completar cada micropaso. **No saltar pasos ni agrupar cambios sin verificar.**

---

## REGLAS OBLIGATORIAS DE ARQUITECTURA, DISEÑO Y CÓDIGO (LEER ANTES DE CADA FASE)

### 1. Zonas Protegidas (PROHIBIDO TOCAR)
- **NO tocar** archivos compilados de Tailwind CSS (`resources/css/output.css`, `public/build/*`, ni `app/config/` o cualquier carpeta `config/`).
  - *Nota técnica:* Toda ruta nueva se registra en `app/router/api.php` o `app/router/web.php`. Dice autowirea automáticamente nuevos servicios en `app/Services/` cuyas dependencias ya estén registradas.
- **NO modificar la columna de nombre** de `resources/views/registros_empleados.blade.php` ni la función `renderNombre` en `resources/js/templates/tabla_empleados.js`. Esa tabla es la **referencia visual intocable** para todas las demás tablas del sistema.

### 2. Estética Bento y Tailwind CSS v4 (Estricto)
- **Paleta única permitida:** `marca` (`#052659`, escala `marca-50` a `marca-950`), `green`, `red`, `yellow` (`text-yellow-900` en fondos claros), `sky`, fondo base `slate-50`, bordes `slate-200`/`slate-300`, texto principal `text-zinc-900`, texto secundario `text-zinc-500`, superficies oscuras `bg-zinc-950`/`bg-zinc-900`/`bg-zinc-800` y blancas `bg-white`.
- **Sombras obligatorias:** Utilizar únicamente `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`. Prohibido `shadow-sm`, `shadow-md`, `shadow-lg`, `shadow-xl`, `shadow-2xl`.
- **HTML semántico obligatorio:** `<header>`, `<main>`, `<section>`, `<article>`, `<form>`, `<dialog>`, `<footer>`, `<nav>`, `<fieldset>`. Evitar `div-soup`.
- **Badges (Regla 50/200/800):** `bg-{color}-50 border border-{color}-200 text-{color}-800` (o `text-yellow-900` para `yellow`).
- **Botones sólidos con hover unificado:** `transition-all duration-200 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-offset-2 cursor-pointer`.

### 3. DRY, SOLID y Modularidad (PHP y JS)
- Auditar redundancias en controladores, servicios y scripts JS; extraer a servicios reutilizables (`app/Services/`), componentes UI (`resources/js/components/`) y utilidades globales (`resources/js/utils/`).
- **Consultas SQL/Eloquent optimizadas:** Siempre con `select([...])` explícito (sin `SELECT *` innecesarios), bien parametrizadas y sin consultas N+1 (usar `LEFT JOIN`, `LEFT JOIN LATERAL` o `whereIn` en lote).
- **Comentarios obligatorios:** Todo método/función agregado o modificado en PHP y JS debe incluir un comentario claro en español explicando qué acción realiza.
- **Nombres descriptivos estrictos:** Prohibido usar letras sueltas en parámetros, callbacks, `catch` o bucles (`(e)`, `(i)`, `(v)`, `(r)`, `(el)`, `for (let i = 0; ...)`). Usar `(evento)`, `(empleado)`, `(filtroElemento)`, `(filaRegistro)`, `(indiceFila)`, `(excepcion)`, etc.

### 4. Verificación Obligatoria por Fase
- Cada fase cierra con pasos concretos de verificación: respuestas HTTP/JSON en Network, consola del navegador sin errores ni warnings, validación visual responsiva y pruebas funcionales del flujo completo.

---

## AUDITORÍA INICIAL DEL REPOSITORIO (HALLAZGOS REALES)

### A. Filtros mal ubicados dentro de `<header>` (vía `@slot('filtros')` de `components/contenedor_tabla.blade.php`)
| Vista Blade | Qué tiene actualmente en `<header>` | Acción en Fase 1 / 2 |
|---|---|---|
| `resources/views/tabla_maestra.blade.php` (L168–209) | `#filtros-tabla-catalogo` (Estado, Municipio, Activo) | Mover al interior de `envoltura-tabla-catalogo` arriba de `#tabla-catalogo`. |
| `resources/views/registro_asistencia.blade.php` (L198–217) | `#filtro-fecha-asistencia` + botón `#btn-limpiar-filtro-asistencia` ("Ver todas") | Eliminar botón "Ver todas" y mover `#filtro-fecha-asistencia` al cuerpo de la tabla. |
| `resources/views/registro_ausencia.blade.php` (L261–267) | Grupo segmentado `.btn-filtro-ausencia` (Todos / Permiso / Reposo) | Mover al cuerpo de la tabla arriba de `#tabla-ausencias`. |
| `resources/views/registro_vacaciones.blade.php` (L217–267) | Mezcla `#filtro-estatus-vacaciones` + 3 botones CTA | Mover `#filtro-estatus-vacaciones` al cuerpo de la tabla; dejar solo los 3 botones en `@slot('acciones')`. |
| `resources/views/usuarios.blade.php` (L95–111) | `#buscar-usuarios` + grupo `.btn-filtro-usuario` (Todos / Activos / Desactivados) | Mover al cuerpo de la tabla arriba de `#tabla-usuarios`. |
| `resources/views/precarga_beneficios.blade.php` (L58–99) | `<section>` externa con 2 filtros + botón "Agregar persona" | Mover botón al `@slot('acciones')` del header, mover 2 filtros + 2 nuevos (Departamento, Dependencia) al interior de la tabla y eliminar la `<section>` externa. |
| `resources/views/registro_beneficios.blade.php` (L257–292) | Botones `Pendientes` y `Carga masiva` en `@slot('filtros')`; `#filtro-estatus-beneficio` ya en cuerpo (sin `mb-4`) | Migrar botones a `@slot('acciones')`, agregar `mb-4` al filtro, cambiar `Pendientes` a negro sólido con contador blanco centrado, y agregar botón "Consultar Beneficios y Elegibilidad". |
| `resources/views/detalles_vacaciones.blade.php` (L92–101) | Botón `Ver` en `@slot('filtros')`; 3 filtros ya en cuerpo | Renombrar slot del botón a `@slot('acciones')`. |
| `resources/views/precarga_vacaciones.blade.php` (L74–83) | Botón `Agregar empleado` en `@slot('filtros')` | Renombrar slot del botón a `@slot('acciones')`. |
| `resources/views/inicio.blade.php` (L230–234) | Botón `Ver todos` en `@slot('filtros')` | Renombrar slot del botón a `@slot('acciones')`. |

> **Hallazgo clave sobre el botón "Pendiente(s)":** En la auditoría se verificó que `registro_asistencia.blade.php` no posee un botón "Pendiente" con contador circular; dicho botón con círculo contador existe en `registro_beneficios.blade.php` (`#btn-revisar-pendientes-beneficio` + `#badge-pendientes-beneficio`, actualmente amarillo `bg-yellow-400` con círculo negro) y su equivalente en `registro_vacaciones.blade.php` (`#btn-revisar-precarga-colectivas`). En la Fase 2.1 se aplicará el cambio a **negro sólido + círculo contador blanco perfectamente centrado** en `#btn-revisar-pendientes-beneficio` (y se unificará `#btn-revisar-precarga-colectivas` por coherencia visual).

### B. Servicios PHP que alimentan tablas de trabajadores sin `nivel_academico`
Para que el componente reutilizable `renderColumnaTrabajador` muestre siempre **Foto + Nombre + Cédula + Badge de Nivel Académico**, los siguientes servicios deben agregar `LEFT JOIN nivel_academicos` en sus consultas (respetando `empleados.nivel_academico_id`):
1. `app/Services/AsistenciaService.php` (`listarRegistrosDetallados`)
2. `app/Services/BeneficiosService.php` (`construirConsultaBeneficios` y `listarPrecarga`)
3. `app/Services/AusenciasRepososService.php` (`listarAusenciasJustificadas`)
4. `app/Services/VacacionesService.php` (`listarSolicitudesVacaciones`, `listarPrecargaColectiva`, `listarDetallesGenerales`)
5. `app/Services/UsuariosService.php` (`listarUsuariosGestion`)
6. `app/Controller/RegistrosFamiliaresController.php` (`datatable` — para el empleado titular)
7. `app/Services/DashboardService.php` (usuarios activos en `inicio.blade.php`)

---

## FASE 1: Reubicación Global de Filtros y Estructura Unificada de Tablas

### 1.1 Estandarizar `contenedor_tabla.blade.php` y mover todos los filtros fuera de `<header>`

- [x] **1.1.1** Abrir `resources/views/components/contenedor_tabla.blade.php` y actualizar el slot del `<header>` (líneas 25–27) para soportar `@slot('acciones')` (manteniendo respaldo temporal de `$filtros` solo si aún queda alguno durante la transición, o reemplazando directamente por `$acciones` una vez migradas todas las vistas en este bloque):
  - En `<header>` (L25–27), renderizar `$acciones` dentro de `<div class="flex flex-wrap items-center gap-2.5">` únicamente cuando `!empty($acciones) && trim((string) $acciones) !== ''`.
- [x] **1.1.2** Editar `resources/views/tabla_maestra.blade.php`:
  - Eliminar el bloque `@slot('filtros') ... @endslot` (L168–209) del `<header>` de `contenedor_tabla`.
  - Insertar el bloque `<div id="filtros-tabla-catalogo" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 mb-4 hidden">` directamente dentro del cuerpo de `@component('components.contenedor_tabla', ...)` (que corresponde a `#envoltura-tabla-catalogo`), inmediatamente antes de `<table id="tabla-catalogo">`.
  - Mantener intactos los IDs `#envoltura-filtro-estado`, `#filtro-catalogo-estado`, `#envoltura-filtro-municipio`, `#filtro-catalogo-municipio`, `#envoltura-filtro-activo`, `#filtro-catalogo-activo` y ajustar sus clases de ancho de `w-full sm:w-52` a `w-full` dentro del grid responsivo.
- [x] **1.1.3** Editar `resources/views/registro_asistencia.blade.php`:
  - Eliminar el bloque `@slot('filtros') ... @endslot` (L198–217) del `<header>` de `contenedor_tabla`.
  - Insertar el filtro de fecha `#filtro-fecha-asistencia` dentro del cuerpo de la tabla (justo antes de `<table id="tabla-asistencia">`) envuelto en `<div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-4 gap-2.5 mb-4">`.
  - *(Nota: el botón `#btn-limpiar-filtro-asistencia` "Ver todas" NO se traslada; se elimina en Fase 2.1).*
- [x] **1.1.4** Editar `resources/views/registro_ausencia.blade.php`:
  - Eliminar `@slot('filtros') ... @endslot` (L261–267).
  - Mover el grupo segmentado `.btn-filtro-ausencia` (`Todos`, `Permiso`, `Reposo`) al cuerpo de la tabla, justo antes de `<table id="tabla-ausencias">`, envuelto en `<div class="flex flex-wrap items-center justify-between gap-2.5 mb-4">`.
- [x] **1.1.5** Editar `resources/views/registro_vacaciones.blade.php`:
  - Cambiar `@slot('filtros')` (L217) por `@slot('acciones')` y dejar dentro del `<header>` **únicamente** los botones de acción (`#btn-revisar-precarga-colectivas`, `#btn-vacaciones-colectivas`, `#btn-detalles-vacaciones`).
  - Mover el bloque `<div class="w-full sm:w-64">` que contiene `#filtro-estatus-vacaciones` (L218–236) al cuerpo de la tabla, inmediatamente antes de `<table id="tabla-vacaciones">`, dentro de `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 mb-4">`.
- [x] **1.1.6** Editar `resources/views/usuarios.blade.php`:
  - Eliminar `@slot('filtros') ... @endslot` (L95–111).
  - Mover `#buscar-usuarios` y el grupo `.btn-filtro-usuario` (`Todos`, `Activos`, `Desactivados`) al cuerpo de la tabla, inmediatamente antes de `<table id="tabla-usuarios">`, dentro de `<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 mb-4">`.
- [x] **1.1.7** Editar `resources/views/registro_beneficios.blade.php`:
  - Cambiar `@slot('filtros')` (L257) por `@slot('acciones')`.
  - Envolver el filtro `#filtro-estatus-beneficio` (L278–292) en `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 mb-4">` para consistencia con `registros_empleados.blade.php`.
- [x] **1.1.8** Migrar el nombre del slot de botones del `<header>` de `@slot('filtros')` a `@slot('acciones')` en:
  - `resources/views/detalles_vacaciones.blade.php` (L92)
  - `resources/views/precarga_vacaciones.blade.php` (L74)
  - `resources/views/inicio.blade.php` (L230)
- [x] **1.1.9** Confirmar mediante búsqueda global en `resources/views/` que **cero** archivos conserven `@slot('filtros')` y que ningún `<header>` contenga inputs/selects/botones de filtrado de tabla.

### 1.2 Componente Reutilizable de Columna de Trabajador y Estandarización de Tablas

- [x] **1.2.1** Crear el módulo reutilizable `resources/js/components/perfil/renderColumnaTrabajador.js` con comentario JSDoc claro y nombres descriptivos:
  - Importar `crearBadge` de `/js/components/badge/crearBadge.js`, y `escaparHtml`, `renderAvatarPersona` de `/js/utils/html.js`.
  - Exportar la función flecha `renderColumnaTrabajador(opciones)` aceptando:
    - `nombre` (string), `cedula` (string|null), `nivelAcademico` (string|null), `carrera` (string|null), `fotoUrl` (string|null), `tieneFotoUrlExplicita` (boolean), `esFamiliar` (boolean, default `false`), `subtituloExtra` (string|null, opcional para rol/parentesco o período en precargas), `badgeExtraHtml` (string, opcional).
  - Estructura HTML exacta replicando `registros_empleados.blade.php`:
    - Contenedor: `<div class="flex items-start gap-3 min-w-56">`.
    - Izquierda: `renderAvatarPersona({ esFamiliar, src: fotoUrl, tieneFotoUrlExplicita, cedula, nombre, claseTamano: 'h-9 w-9' })`.
    - Derecha (`<div class="min-w-0">`):
      1. `<span class="block font-semibold text-zinc-900">${escaparHtml(nombre || '—')}</span>`
      2. Si existe `cedula`: `<span class="block text-sm text-zinc-700 whitespace-nowrap">${escaparHtml(cedula)}</span>`
      3. Si existe `nivelAcademico` (y no es familiar): `<div class="mt-1">${crearBadge(textoNivel, 'marca')}</div>` (combinando `nivelAcademico` y `carrera` si está disponible, o solo `nivelAcademico`).
      4. Si existe `badgeExtraHtml` o `subtituloExtra` (ej. en tablas mixtas de precarga o familiares): renderizarlo debajo en `<div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-zinc-500">`.
- [x] **1.2.2** Enriquecer el backend PHP para que cada endpoint de tabla devuelva `nivel_academico` (y `foto_url` cuando falte) con consultas parametrizadas y `select` explícito:
  - `app/Services/AsistenciaService.php` (`listarRegistrosDetallados`): agregar `->leftJoin('nivel_academicos', 'nivel_academicos.nivel_academico_id', '=', 'empleados.nivel_academico_id')`, seleccionar `'nivel_academicos.nivel_academico'` y devolver `'nivel_academico' => (string) ($fila['nivel_academico'] ?? '')` en cada elemento.
  - `app/Services/BeneficiosService.php` (`construirConsultaBeneficios` y `listarPrecarga`): ampliar el `LEFT JOIN LATERAL` de `emp_info` para incluir `LEFT JOIN nivel_academicos na ON na.nivel_academico_id = emp.nivel_academico_id` trayendo `na.nivel_academico`, `emp.departamento_id` y `emp.dependencia_id`; incluir `'nivel_academico' => $esTitular ? (string) ($fila['nivel_academico'] ?? '') : ''` en el mapeo.
  - `app/Services/AusenciasRepososService.php` (`listarAusenciasJustificadas`): agregar `LEFT JOIN nivel_academicos` (vía `empleados.nivel_academico_id`) y devolver `'nivel_academico'` y `'foto_url'`.
  - `app/Services/VacacionesService.php` (`listarSolicitudesVacaciones`, `listarPrecargaColectiva`, `listarDetallesGenerales`): agregar `LEFT JOIN nivel_academicos` en las 3 consultas y devolver `'nivel_academico'` en cada fila.
  - `app/Services/UsuariosService.php` (`listarUsuariosGestion`): agregar `LEFT JOIN nivel_academicos` (vía `empleados.nivel_academico_id`) y devolver `'nivel_academico'`.
  - `app/Controller/RegistrosFamiliaresController.php` (`datatable`): asegurar eager loading de `empleado.nivelAcademico:nivel_academico_id,nivel_academico` y devolver `'nivel_academico_titular'` y `'foto_url_titular'` para la columna `empleado_titular`.
  - `app/Services/DashboardService.php`: incluir `'cedula'` y `'nivel_academico'` en la consulta de `usuarios_activos`.
- [x] **1.2.3** Aplicar `renderColumnaTrabajador` en todas las plantillas DataTables de trabajadores (**NO tocar `tabla_empleados.js`**):
  - `resources/js/templates/tabla_asistencia.js`: actualizar columna `nombre_completo` para usar `renderColumnaTrabajador({ nombre: valorCelda, cedula: filaRegistro.cedula, nivelAcademico: filaRegistro.nivel_academico, fotoUrl: filaRegistro.foto_url, tieneFotoUrlExplicita: 'foto_url' in filaRegistro })`.
  - `resources/js/templates/tabla_beneficios.js`: actualizar columna `beneficiario` para usar `renderColumnaTrabajador` con `esFamiliar: Boolean(filaRegistro.es_familiar)`, `cedula: filaRegistro.cedula`, `nivelAcademico: filaRegistro.nivel_academico`.
  - `resources/js/templates/tabla_precarga_beneficios.js`: actualizar columna `nombre_completo` para usar `renderColumnaTrabajador` con `esFamiliar: !filaRegistro.es_empleado`, `cedula: filaRegistro.cedula`, `nivelAcademico: filaRegistro.nivel_academico`, `badgeExtraHtml: badgeRol`, `subtituloExtra: filaRegistro.tipo_beneficio`.
  - `resources/js/templates/tabla_vacaciones.js`: actualizar columna `nombre_completo` con `renderColumnaTrabajador`.
  - `resources/js/templates/tabla_precarga_vacaciones.js`: actualizar columna `nombre_completo` con `renderColumnaTrabajador` (incluyendo `subtituloExtra: 'Período ' + (filaRegistro.periodo || '')`).
  - `resources/js/templates/tabla_detalles_vacaciones.js`: actualizar columna `nombre_completo` con `renderColumnaTrabajador`.
  - `resources/js/templates/tabla_ausencias.js`: actualizar columna `nombre_completo` con `renderColumnaTrabajador`.
  - `resources/js/templates/tabla_familiares.js`: actualizar columna `empleado_titular` con `renderColumnaTrabajador` usando `cedula: filaRegistro.cedula_titular`, `nivelAcademico: filaRegistro.nivel_academico_titular`, `fotoUrl: filaRegistro.foto_url_titular`.
  - `resources/js/templates/tabla_ficha_tecnica.js`: actualizar columna `nombre_completo` con `renderColumnaTrabajador` (eliminando duplicidad visual del avatar separado si se unifica o manteniendo sincronizado el `<thead>` de `ficha_tecnica.blade.php` para que coincida exacto en número de columnas).
  - `resources/js/templates/tabla_usuarios.js`: actualizar columna `nombre_completo` con `renderColumnaTrabajador`.
  - `resources/views/inicio.blade.php` y `resources/js/inicio.js`: actualizar la celda de usuario en "Guía de Usuarios Activos" para mostrar foto circular + nombre (`font-semibold text-zinc-900`) + cédula (`text-sm text-zinc-700`) + badge de nivel académico.
- [x] **1.2.4** Auditar el HTML `<table>`, `<thead>` (`text-xs font-semibold uppercase tracking-wider text-zinc-700`, sin fondo `bg-slate-50`) y `<tbody>` (`divide-y divide-slate-100 text-zinc-700`) en las 12 vistas con tabla para garantizar estructura idéntica a `registros_empleados.blade.php`.

### Verificación de Fase 1
- [ ] **V1.1** Abrir en navegador `tabla_maestra`, `registro_asistencia`, `registro_ausencia`, `registro_vacaciones`, `usuarios`, `registro_beneficios`, `registros_familiares`, `detalles_vacaciones`, `ficha_tecnica` y `inicio`: confirmar que ningún `<header>` de tabla contiene filtros.
- [x] **V1.2** Verificar en `registros_empleados.blade.php` que la columna de nombre permanece **100% intacta**.
- [ ] **V1.3** Verificar en todas las demás tablas que cada trabajador muestra foto circular a la izquierda y, a la derecha apilados verticalmente: Nombre completo, Cédula y Badge de nivel académico (y iniciales `marca` si es familiar).
- [ ] **V1.4** Confirmar en DevTools (Network y Console) respuestas HTTP `200` con `nivel_academico` presente y **0 errores JS**.

---

## FASE 2: Ajustes Específicos en Asistencia y Precarga de Beneficios

### 2.1 Vista `registro_asistencia.blade.php` + Backend/JS de Asistencia + Botón "Pendiente"

- [x] **2.1.1** Agregar método de finalización por ID de asistencia en `app/Services/AsistenciaService.php`:
  - Crear método documentado `public function finalizarPorId(int $dtAsistenciaId, ?string $hora = null): DetalleAsistenciaModel`.
  - Validar que el registro exista en `detalle_asistencia` (`404` si no existe) y que `hora_salida` sea `null` (`409` si ya fue finalizada).
  - Capturar la hora recibida en formato `HH:ii:ss` (o `date('H:i:s')` si viene vacía), validar que no sea anterior a `hora_entrada` (cuando es el mismo día), guardar `hora_salida` y retornar el modelo actualizado.
- [x] **2.1.2** Agregar acción `finalizar(string $id)` en `app/Controller/AsistenciaController.php`:
  - Validar `$id` con `$this->idPositivo($id, 'asistencia')`.
  - Leer `hora` opcional vía `LimpiarInputs` (si viene vacía usar `date('H:i:s')`).
  - Delegar a `$this->asistenciaService->finalizarPorId($dtId, $hora)` y responder con `$this->jsonOk(['dtasistencia_id' => ..., 'hora_salida' => ...], 'Jornada laboral finalizada correctamente.')`.
- [x] **2.1.3** Registrar la nueva ruta en `app/router/api.php` dentro del bloque `Asistencia Diaria`:
  - `$router->post('/asistencia/finalizar/@id:[0-9]+', [AsistenciaController::class, 'finalizar']);`
- [x] **2.1.4** Reemplazar la columna Acciones en `resources/js/templates/tabla_asistencia.js`:
  - Importar `crearDropdownAcciones` desde `/js/components/dropdown/crearDropdownAcciones.js` y eliminar el import no usado de `crearBotonAccion`.
  - Crear función flecha documentada `renderAccionesAsistencia(filaRegistro)` que construya un dropdown **negro sólido** (`variante: 'zinc'`, `etiqueta: 'Acciones'`, `icono: 'ellipsis-vertical'`) con:
    1. Opción **"Ver"**: `{ accion: 'mostrar', id: filaRegistro.dtasistencia_id, etiqueta: 'Ver', icono: 'eye', variante: 'marca', titulo: ... }`.
    2. Opción **"Finalizar"** *(CONDICIÓN ESTRICTA: incluir SOLO si `!filaRegistro.hora_salida`)*: `{ accion: 'finalizar', id: filaRegistro.dtasistencia_id, etiqueta: 'Finalizar', icono: 'log-out', variante: 'green', separadorSuperior: true, titulo: ... }`.
  - Verificar que cuando `filaRegistro.hora_salida` tiene valor, el arreglo `items` contiene únicamente `"Ver"` (jamás renderizar `"Finalizar"`).
- [x] **2.1.5** Actualizar `resources/js/registro_asistencia.js`:
  - Importar e invocar `inicializarDropdownsAcciones()` al iniciar `DOMContentLoaded`.
  - Crear función flecha documentada `obtenerHoraActualTiempoReal()` que formatee la hora local actual en `HH:mm:ss` (`String(ahora.getHours()).padStart(2, '0')` + minutos + segundos).
  - Crear función flecha documentada `finalizarJornadaDesdeTabla(registroAsistencia)`:
    - Si `registroAsistencia.hora_salida` ya existe, salir inmediatamente.
    - Capturar `horaActual = obtenerHoraActualTiempoReal()`.
    - Enviar `Solicitud.post('/api/asistencia/finalizar/' + registroAsistencia.dtasistencia_id, { hora: horaActual })`.
    - Al responder `ok`, mostrar toast de éxito con la hora registrada y ejecutar `await Promise.all([cargarAsistencias(), consultarEstadoEmpleado()])`.
  - Conectar `if (accion === 'finalizar') return finalizarJornadaDesdeTabla(registro);` dentro de `alAccionar` de `GestorDataTable`.
- [x] **2.1.6** Eliminar completamente **"Ver todas"** y todo su código muerto:
  - Confirmar que `#btn-limpiar-filtro-asistencia` fue eliminado de `resources/views/registro_asistencia.blade.php` (en 1.1.3).
  - Eliminar en `resources/js/registro_asistencia.js`:
    - `const btnLimpiarFiltro = document.getElementById('btn-limpiar-filtro-asistencia');` (L38).
    - El listener `btnLimpiarFiltro?.addEventListener('click', ...)` (L189–192).
  - Verificar con búsqueda global que `btn-limpiar-filtro-asistencia` y `"Ver todas"` no aparezcan en ningún archivo del módulo de asistencia ni en controladores/servicios/rutas.
- [x] **2.1.7** Actualizar estilo del botón **"Pendiente(s)"** y su círculo contador:
  - En `resources/views/registro_beneficios.blade.php` (L259–267):
    - Cambiar las clases de `#btn-revisar-pendientes-beneficio` de `bg-yellow-400 ... text-zinc-900 ... hover:bg-yellow-500 ... focus:ring-yellow-500` a **negro sólido**: `bg-zinc-900 text-white hover:bg-zinc-800 focus:ring-zinc-900`.
    - Cambiar las clases de `#badge-pendientes-beneficio` a círculo contador blanco perfectamente centrado: `inline-flex min-w-5 h-5 items-center justify-center rounded-full bg-white px-1.5 text-xs font-bold leading-none text-zinc-900`.
  - En `resources/views/registro_vacaciones.blade.php` (L239–247): aplicar el mismo estándar negro sólido + contador blanco centrado en `#btn-revisar-precarga-colectivas` para mantener coherencia visual en todo el sistema.

### 2.2 Vista `precarga_beneficios.blade.php` + Filtros Departamento y Dependencia

- [x] **2.2.1** Actualizar `app/Controller/RegistroBeneficiosController.php`:
  - En `renderPrecarga()` (L54–60), inyectar también `'departamentos' => $this->catalogos->departamentos()` y `'dependencias' => $this->catalogos->dependencias()`.
  - En `listarPrecarga()` (L262–280), leer los nuevos query params opcionales `departamento_id` y `dependencia_id` (enteros positivos o `null`) y pasarlos a `$this->beneficiosService->listarPrecarga($tipoPersona, $beneficioId, $departamentoId, $dependenciaId)`.
- [x] **2.2.2** Actualizar `app/Services/BeneficiosService.php` (`listarPrecarga`, L400–488):
  - Ampliar la firma: `public function listarPrecarga(?string $tipoPersona = null, ?int $beneficioId = null, ?int $departamentoId = null, ?int $dependenciaId = null): array`.
  - En el `LEFT JOIN LATERAL` de `emp_info`, seleccionar `emp.empleado_id, emp.departamento_id, emp.dependencia_id, na.nivel_academico`.
  - Aplicar filtros parametrizados **solo cuando correspondan a trabajadores**:
    - Si `$departamentoId !== null && $departamentoId > 0`: `$query->where('emp_info.departamento_id', $departamentoId);`
    - Si `$dependenciaId !== null && $dependenciaId > 0`: `$query->where('emp_info.dependencia_id', $dependenciaId);`
  - Mantener las mismas columnas de salida (NO agregar columnas nuevas a la tabla visual).
- [x] **2.2.3** Reorganizar el layout en `resources/views/precarga_beneficios.blade.php`:
  - **Eliminar completamente** la `<section>` de filtros y botón (L58–99).
  - En `@component('components.contenedor_tabla', ['idTitulo' => 'titulo-tabla-precarga-beneficios', ...])`:
    - Agregar `@slot('acciones')` conteniendo el botón `#btn-agregar-persona-precarga` ("Agregar persona").
    - Dentro del cuerpo de la tabla (justo antes de `<table id="tabla-precarga-beneficios">`), agregar el grid de 4 filtros:
      `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 mb-4">` con:
      1. `#filtro-tipo-persona-precarga` (Beneficiario: Todos / Solo Empleados / Solo Familiares)
      2. `#filtro-beneficio-precarga` (Tipo de beneficio)
      3. **NUEVO** `#filtro-departamento-precarga` (`name="departamento_id"`, `placeholder="Todos los departamentos"`, `search=true`, `options=['todos' => 'Todos los departamentos'] + ($departamentos ?? [])`)
      4. **NUEVO** `#filtro-dependencia-precarga` (`name="dependencia_id"`, `placeholder="Todas las dependencias"`, `search=true`, `options=['todos' => 'Todas las dependencias'] + ($dependencias ?? [])`)
  - Verificar que `<table id="tabla-precarga-beneficios">` conserva exactamente las mismas 4 columnas (checkbox, Nombre y Apellido, Cédula, Edad).
- [x] **2.2.4** Actualizar `resources/js/precarga_beneficios.js`:
  - Capturar las 2 nuevas constantes DOM: `filtroDepartamento` (`#filtro-departamento-precarga`) y `filtroDependencia` (`#filtro-dependencia-precarga`).
  - Enviar `departamento_id` y `dependencia_id` en `obtenerParamsFiltro` (en Fase 3 se conectará al utilitario global `leerFiltros`).
  - Registrar listeners `change` para ambos selects dentro de `registrarFiltros`.

### Verificación de Fase 2
- [ ] **V2.1** En `/asistencia`: abrir el dropdown negro de una fila sin hora de salida -> verificar opciones "Ver" (azul `marca`) y "Finalizar" (verde). Pulsar "Finalizar" -> confirmar `POST /api/asistencia/finalizar/{id}` devuelve `200`, guarda hora actual en tiempo real, recarga fila y al volver a abrir el dropdown **ya NO aparece "Finalizar"**.
- [ ] **V2.2** En `/asistencia`: confirmar que el botón "Ver todas" no existe en el DOM ni en consola/JS.
- [ ] **V2.3** En `/beneficios`: confirmar que el botón "Pendientes" es negro sólido y su círculo contador es blanco con texto negro perfectamente centrado.
- [ ] **V2.4** En `/beneficios/precarga`: confirmar que la `<section>` antigua fue eliminada, el botón "Agregar persona" está en el header `titulo-tabla-precarga-beneficios`, los 4 filtros están en la parte superior interna de la tabla, la tabla NO tiene columnas nuevas, y filtrar por Departamento / Dependencia filtra correctamente los trabajadores en precarga.

---

## FASE 3: Utilidad Global de Filtros (`leerFiltros`) en JS

### Inventario Completo de Filtros del Sistema (Auditoría)
| Vista JS | Constante DOM / ID | Parámetro Backend / Filtro | Valor por defecto |
|---|---|---|---|
| `registros_empleados.js` | `filtroCargo` (`#filtro-cargo-empleado`) | `cargo_id` | `'todos'` |
| `registros_empleados.js` | `filtroEstatus` (`#filtro-estatus-empleado`) | `estatus_id` | `'todos'` |
| `registros_empleados.js` | `filtroDependencia` (`#filtro-dependencia-empleado`) | `dependencia_id` | `'todos'` |
| `registros_empleados.js` | `filtroDepartamento` (`#filtro-departamento-empleado`) | `departamento_id` | `'todos'` |
| `registros_empleados.js` | `filtroNivelAcademico` (`#filtro-nivel-academico-empleado`) | `nivel_academico_id` | `'todos'` |
| `registros_empleados.js` | `filtroCarrera` (`#filtro-carrera-empleado`) | `carrera_id` | `'todos'` |
| `registros_empleados.js` | `filtroActivo` (`#filtro-activo-empleado`) | `estatus_actual` | `'todos'` |
| `registros_familiares.js` | `filtroEmpleado` (`#filtro-empleado-familiar`) | `empleado_id` | `''` |
| `registros_familiares.js` | `filtroParentesco` (`#filtro-parentesco`) | `parentesco_id` | `'todos'` |
| `registros_familiares.js` | `filtroGenero` (`#filtro-genero-familiar`) | `genero` | `'todos'` |
| `registros_familiares.js` | `filtroEdad` (`#filtro-edad-familiar`) | `rango_edad` | `'todos'` |
| `registros_familiares.js` | `filtroDiscapacidad` (`#filtro-discapacidad-familiar`) | `con_discapacidad` | `'todos'` |
| `precarga_beneficios.js` | `filtroTipoPersona` (`#filtro-tipo-persona-precarga`) | `tipo_persona` | `'todos'` |
| `precarga_beneficios.js` | `filtroBeneficio` (`#filtro-beneficio-precarga`) | `beneficio_id` | `'todos'` |
| `precarga_beneficios.js` | `filtroDepartamento` (`#filtro-departamento-precarga`) | `departamento_id` | `'todos'` |
| `precarga_beneficios.js` | `filtroDependencia` (`#filtro-dependencia-precarga`) | `dependencia_id` | `'todos'` |
| `catalogo.js` | `filtroEstado` (`#filtro-catalogo-estado`) | `estado_id` | `'todos'` |
| `catalogo.js` | `filtroMunicipio` (`#filtro-catalogo-municipio`) | `municipio_id` | `'todos'` |
| `catalogo.js` | `filtroActivo` (`#filtro-catalogo-activo`) | `activo` | `'todos'` |
| `registro_asistencia.js` | `ctrlFiltroFecha` (`#filtro-fecha-asistencia`) | `fecha` | `''` |
| `registro_beneficios.js` | `filtroEstatus` (`#filtro-estatus-beneficio`) | `estatus` | `'todos'` |
| `registro_vacaciones.js` | `filtroEstatus` (`#filtro-estatus-vacaciones`) | `estatus` | `'todos'` |
| `detalles_vacaciones.js` | `filtroAnio` (`#filtro-anio-vacaciones`) | `anio` | `'todos'` |
| `detalles_vacaciones.js` | `filtroCedula` (`#filtro-cedula-vacaciones`) | `cedula` | `''` |
| `detalles_vacaciones.js` | `filtroNombre` (`#filtro-nombre-vacaciones`) | `nombre` | `''` |
| `registro_ausencia.js` | `.btn-filtro-ausencia` (botón activo `data-filtro-tipo`) | `tipo_ausencia` | `'todos'` |
| `usuarios.js` | `inputBuscar` (`#buscar-usuarios`) + `.btn-filtro-usuario` | `busqueda`, `estado_usuario` | `''`, `'todos'` |

### Micropasos de Implementación

- [x] **3.1** Crear el módulo global `resources/js/utils/filtrosTabla.js` con comentarios JSDoc en español en cada función y cero parámetros de una letra:
  - Crear helper interno `normalizarValorFiltro = (elementoFiltro, valorIgnorado = 'todos') => ...` que lea `elementoFiltro?.value` (o `elementoFiltro.obtenerIso()` si es un controlador de fecha doble formato, o `elementoFiltro.dataset?.filtroTipo` / `elementoFiltro.dataset?.filtroEstado` si es botón activo), haga `.trim()` y retorne `null` si está vacío o coincide con `valorIgnorado`.
  - Exportar **una función flecha individual por cada filtro del sistema**:
    - `obtenerFiltroCargo = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroEstatus = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroDependencia = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroDepartamento = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroNivelAcademico = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroCarrera = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroActivo = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroActivoCatalogo = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroEmpleado = (elementoSelect) => normalizarValorFiltro(elementoSelect, '')`
    - `obtenerFiltroParentesco = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroGenero = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroEdad = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroDiscapacidad = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroTipoPersona = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroBeneficio = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroEstadoGeografico = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroMunicipio = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroFecha = (controladorFecha) => normalizarValorFiltro(controladorFecha, '')`
    - `obtenerFiltroEstatusTexto = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroAnio = (elementoSelect) => normalizarValorFiltro(elementoSelect)`
    - `obtenerFiltroCedula = (elementoInput) => normalizarValorFiltro(elementoInput, '')`
    - `obtenerFiltroNombre = (elementoInput) => normalizarValorFiltro(elementoInput, '')`
    - `obtenerFiltroTipoAusencia = (valorActual) => (valorActual && valorActual !== 'todos' ? String(valorActual).trim() : null)`
    - `obtenerFiltroBusquedaTexto = (elementoInput) => normalizarValorFiltro(elementoInput, '')`
    - `obtenerFiltroEstadoUsuario = (valorActual) => (valorActual && valorActual !== 'todos' ? String(valorActual).trim() : null)`
  - Definir mapa interno `DESCRIPTORES_FILTROS` asociando cada clave lógica (`cargo`, `estatus`, `dependencia`, `departamento`, `nivelAcademico`, `carrera`, `estatusActual`, `activo`, `empleado`, `parentesco`, `genero`, `edad`, `discapacidad`, `tipoPersona`, `beneficio`, `estado`, `municipio`, `fecha`, `estatusTexto`, `anio`, `cedula`, `nombre`, `tipoAusencia`, `busqueda`, `estadoUsuario`) con `{ parametro: '...', lector: obtenerFiltro... }`.
  - Exportar la función flecha global `leerFiltros = (mapaElementos = {}) => { ... }` que recorra `Object.entries(mapaElementos)`, ejecute el lector correspondiente para cada clave presente y retorne un objeto limpio solo con los parámetros activos (no nulos).
- [x] **3.2** Refactorizar `resources/js/registros_empleados.js`:
  - Importar `leerFiltros` desde `/js/utils/filtrosTabla.js`.
  - Eliminar la función local `leerFiltros` (L75–85).
  - Pasar `obtenerFiltros: () => leerFiltros({ cargo: filtroCargo, estatus: filtroEstatus, dependencia: filtroDependencia, departamento: filtroDepartamento, nivelAcademico: filtroNivelAcademico, carrera: filtroCarrera, estatusActual: filtroActivo })` a `GestorDataTable`.
- [x] **3.3** Refactorizar `resources/js/registros_familiares.js`:
  - Importar `leerFiltros` desde `/js/utils/filtrosTabla.js`.
  - Eliminar la función local `obtenerFiltros` (L106–114).
  - Pasar `obtenerFiltros: () => leerFiltros({ empleado: filtroEmpleado, parentesco: filtroParentesco, genero: filtroGenero, edad: filtroEdad, discapacidad: filtroDiscapacidad })` a `GestorDataTable`.
- [x] **3.4** Refactorizar `resources/js/precarga_beneficios.js`:
  - Importar `leerFiltros` desde `/js/utils/filtrosTabla.js`.
  - Reemplazar `obtenerParamsFiltro` local por `() => leerFiltros({ tipoPersona: filtroTipoPersona, beneficio: filtroBeneficio, departamento: filtroDepartamento, dependencia: filtroDependencia })`.
- [x] **3.5** Refactorizar `resources/js/catalogo.js`:
  - Importar `leerFiltros` desde `/js/utils/filtrosTabla.js`.
  - Reemplazar el cuerpo de `obtenerParametrosFiltro(config)` para delegar en `leerFiltros` pasando solo las claves habilitadas por `config.filtros` (`estado`, `municipio`, `activo`).
- [x] **3.6** Refactorizar `resources/js/registro_asistencia.js`:
  - Importar `leerFiltros` desde `/js/utils/filtrosTabla.js`.
  - En `cargarAsistencias()`, reemplazar la lectura manual de `ctrlFiltroFecha` por `const params = leerFiltros({ fecha: ctrlFiltroFecha });`.
- [x] **3.7** Refactorizar `resources/js/registro_beneficios.js`, `resources/js/registro_vacaciones.js`, `resources/js/detalles_vacaciones.js`, `resources/js/registro_ausencia.js` y `resources/js/usuarios.js`:
  - Importar `leerFiltros` desde `/js/utils/filtrosTabla.js` en cada archivo y reemplazar las lecturas locales de filtros (`filtroEstatus`, `filtroAnio`/`filtroCedula`/`filtroNombre`, `filtroTipoActual`, `inputBuscar`/`filtroEstadoActual`) usando `leerFiltros(...)`.

### Verificación de Fase 3
- [x] **V3.1** Buscar en `resources/js/` definiciones locales duplicadas de `const leerFiltros =` o `const obtenerFiltros =`: confirmar que solo existe la exportación global en `resources/js/utils/filtrosTabla.js`.
- [ ] **V3.2** Probar filtros combinados en `registros_empleados`, `registros_familiares`, `precarga_beneficios`, `tabla_maestra`, `registro_asistencia`, `registro_beneficios`, `registro_vacaciones`, `detalles_vacaciones`, `registro_ausencia` y `usuarios`: verificar en DevTools Network que los parámetros enviados coinciden exactamente con los esperados por el backend y las tablas filtran sin errores en consola.

---

## FASE 4: Reglas de Elegibilidad del Contrato Colectivo INCES + Modal de Consulta en `registro_beneficios.blade.php`

### 4.1 Motor de Elegibilidad en Backend (`app/Services/ElegibilidadBeneficiosService.php`)

- [x] **4.1.1** Crear `app/Services/ElegibilidadBeneficiosService.php` siguiendo estrictamente la matriz documentada en [reglas.md](reglas.md) y los **37 IDs reales** de `tipo_beneficios`:
  - Definir constantes tipadas de configuración `REGLAS_ELEGIBILIDAD` indexadas por `tpbeneficio_id` (`1` a `37`), cada una especificando:
    - `ambito`: `'empleado' | 'familiar' | 'ambos'`
    - `clausula`: string (ej. `'Cláusula 54'`)
    - `regla_empleado`: array|null (`solo_jubilado_pensionado`, `permite_jubilado_pensionado`, `requiere_activo`, `requiere_estado_civil_union`, `jerarquia_academica_minima`, `antiguedad_meses_minima`, `antiguedad_anios_minima`, `requiere_area_riesgo`, `nota_elegibilidad`)
    - `regla_familiar`: array|null (`parentescos_permitidos`, `edad_minima`, `edad_maxima`, `exime_edad_por_discapacidad`, `requiere_discapacidad`, `parentescos_sin_limite_edad`, `nota_elegibilidad`)
  - Mapeo exacto verificado contra PostgreSQL (`tipo_beneficios`):
    - **Mixtos (`ambos`):** `#19` (Cl. 39 / 60), `#20` (Cl. 40: empleado activo/contratado/jubilado/pensionado; familiar cónyuge/padres sin límite, hijos ≤ 25 o discapacidad sin límite), `#21` (Cl. 41: empleado titular sin límite; familiar cónyuge/padres sin límite, hijos ≤ 27 o discapacidad sin límite), `#32` (Cl. 54 Actividades Fin de Año: empleado activo/contratado/maestro/jubilado/pensionado; familiar hijos/hijas ≤ 12 años).
    - **Exclusivos Empleado (`empleado`):** `#1`–`#18`, `#22`, `#23` (Cl. 45 validando `estado_civil_id` en `[2, 5]` Casado / Estado de derecho), `#33` (Cl. 59 Suministro de leche), `#34`, `#35` (Cl. 67), `#36` (Cl. 68), `#37` (Cl. 87–89 exclusivo Jubilado/Pensionado: `estatus_id = 6` o texto normalizado con `jubilado`/`pensionado`).
    - **Exclusivos Familiar (`familiar`):** `#24` (Cl. 46 Nacimiento/Adopción: hijo/hija ≤ 1 año), `#25` (Cl. 47 Preescolar: hijo/hija ≤ 6 años), `#26` (Cl. 48 Prima por Hijos: hijo/hija ≤ 6 años), `#27` (Cl. 49 Discapacidad: hijo/hija/hermano con discapacidad certificada en `detalle_discapacidad`, sin límite de edad), `#28` (Cl. 50 Útiles Escolares: hijo/hija ≤ 25 años diferenciando tramo Escolar ≤ 17 / Universitario 18–25), `#29` (Cl. 51 Becas: hijo/hija ≤ 25 años), `#30` (Cl. 52 Juguetes y Día del Niño: hijo/hija ≤ 12 años), `#31` (Cl. 53 Plan Vacacional: hijo/hija entre 3 y 15 años).
- [x] **4.1.2** Implementar métodos privados bien documentados y sin N+1 en `ElegibilidadBeneficiosService`:
  - `calcularEdadExacta(?string $fechaNacimiento): ?int`
  - `calcularAntiguedad(?string $fechaIngreso): array` (`['anios' => int, 'meses' => int, 'texto' => string]`)
  - `esEstatusJubiladoOPensionado(string $nombreEstatus, int $estatusId): bool`
  - `evaluarBeneficiosParaEmpleado(array $datosEmpleado, array $catalogoBeneficios, array $asignadosPorBeneficio): array`
  - `evaluarBeneficiosParaFamiliar(array $datosFamiliar, array $catalogoBeneficios, array $asignadosPorBeneficio): array`
- [x] **4.1.3** Implementar el método público principal `public function consultarElegibilidadIntegral(int $empleadoId): array`:
  - **Consulta 1 (Empleado + Persona + Catálogos + Fecha de Ingreso más antigua + Discapacidad):** una sola consulta optimizada con `LEFT JOIN` a `personas`, `cargo`, `estatus`, `estado_civil`, `nivel_academicos`, `carrera`, `departamentos`, `dependencias`, `detalle_discapacidad` y subconsulta lateral para `MIN(detalle_ingreso.fecha_ingreso)`. Si no existe, lanzar `InvalidArgumentException('Trabajador no encontrado.', 404)`.
  - **Consulta 2 (Familiares del empleado):** una sola consulta con `JOIN personas`, `LEFT JOIN tipo_parentesco`, `LEFT JOIN detalle_discapacidad` filtrando por `familiares.empleado_id = $empleadoId`.
  - **Consulta 3 (Beneficios ya asignados de titular + todos sus familiares):** una sola consulta a `detalle_beneficio JOIN tipo_beneficios` usando `whereIn('detalle_beneficio.persona_id', $todasPersonasIds)` ordenada por `fecha_solicitud DESC`.
  - **Consulta 4 (Catálogo `tipo_beneficios`):** `SELECT tpbeneficio_id, tipo_beneficio FROM tipo_beneficios ORDER BY tpbeneficio_id`.
  - Retornar estructura JSON limpia:
    - `empleado`: `{ empleado_id, persona_id, foto_url, nombre_completo, cedula, cargo, estatus, estatus_actual, estado_civil, nivel_academico, carrera, departamento, dependencia, edad, antiguedad_texto, tiene_discapacidad }`
    - `titular`: `{ asignados: [...], elegibles: [...] }` (cada elegible incluye `beneficio_id`, `tipo_beneficio`, `clausula`, `ambito`, `motivo`, `ya_asignado`, `estatus_asignacion`)
    - `familiares`: lista de tarjetas, cada una con `{ familia_id, persona_id, nombre_completo, cedula, parentesco, edad, tiene_discapacidad, asignados: [...], elegibles: [...] }`.
- [x] **4.1.4** Exponer el endpoint en `app/router/api.php` y `app/Controller/RegistroBeneficiosController.php`:
  - En `app/router/api.php` (sección Beneficios): agregar `$router->get('/beneficios/elegibilidad/@empleadoId:[0-9]+', [RegistroBeneficiosController::class, 'elegibilidadEmpleado']);`.
  - En `app/Controller/RegistroBeneficiosController.php`: inyectar `?ElegibilidadBeneficiosService $elegibilidadService = null` en el constructor y crear método documentado `public function elegibilidadEmpleado(string $empleadoId): void` que valide ID positivo y devuelva `$this->jsonOk($this->elegibilidadService->consultarElegibilidadIntegral($id))`.

### 4.2 Nuevo Botón y Modal de Consulta Integral en `registro_beneficios.blade.php`

- [x] **4.2.1** Editar `resources/views/registro_beneficios.blade.php`:
  - En el `<header>` (Card 1 Hero oscura, L23–31), agregar barra inferior con el botón sólido `#btn-abrir-consulta-elegibilidad` ("Consultar Beneficios y Elegibilidad", icono `search-check`, variante `marca` con hover unificado y `focus:ring-offset-zinc-950`).
  - Al final de `@section('contenido')`, agregar el modal grande reutilizable:
    ```blade
    @component('components.modal_detalle', [
        'id' => 'modal-elegibilidad-beneficios',
        'titulo' => 'Consulta Integral de Beneficios y Elegibilidad',
        'subtitulo' => 'Evalúa beneficios asignados y elegibles del trabajador titular y su carga familiar según el Contrato Colectivo INCES.',
        'tamano' => 'xl',
    ])
    @endcomponent
    ```
  - Incluir dentro del cuerpo del modal (o como `<template>` en `resources/views/components/templates/modal_elegibilidad_beneficios.blade.php` para mantener HTML limpio y semántico):
    - Buscador remoto de empleado (`@component('components.select', ['id' => 'select-elegibilidad-empleado', 'remoteUrl' => '/api/select/empleados?incluir_pendientes=1', 'search' => true, ...])`).
    - Contenedores de estado: `#elegibilidad-estado-vacio`, `#elegibilidad-cargando`, `#elegibilidad-contenido` (oculto hasta seleccionar empleado).
    - Dentro de `#elegibilidad-contenido`:
      1. `<article id="elegibilidad-cabecera-empleado">` (tarjeta Bento con foto circular `/photo/{cedula}.webp` con fallback, nombre completo, cédula, cargo, estatus, estado civil, nivel académico, departamento, dependencia y antigüedad).
      2. `<section id="elegibilidad-bloque-titular">` con 2 subbloques en grid (`grid-cols-1 lg:grid-cols-2 gap-4`):
         - **Beneficios ya asignados al empleado** (nombre, fecha solicitud/aprobación y badge de estatus).
         - **Beneficios a los que opta el empleado** (exclusivos y mixtos, cláusula, motivo breve de calificación y badge `"Ya asignado"` verde o `"Disponible"` sky/marca).
      3. `<section id="elegibilidad-bloque-familiares">` con tarjetas Bento individuales por cada familiar:
         - Cabecera de tarjeta: círculo `marca` con iniciales, nombre completo, badge de parentesco, edad exacta y badge rojo/sky si tiene discapacidad certificada.
         - Subbloque izquierdo: **Beneficios ya asignados a este familiar** (con fecha y badge estatus).
         - Subbloque derecho: **Beneficios a los que opta este familiar** (exclusivos y mixtos donde califique, ej. Fiesta de Fin de Año si hijo ≤ 12 años, con motivo de calificación y estado de asignación).
- [x] **4.2.2** Crear módulo JS dedicado `resources/js/components/modal/modalElegibilidadBeneficios.js` (con comentarios claros y nombres descriptivos):
  - Exportar `inicializarModalElegibilidadBeneficios({ modal, selectorSelectEmpleado })`.
  - Al cambiar el select de empleado, consultar `Solicitud.get('/api/beneficios/elegibilidad/' + empleadoId, { claveCancelacion: 'consulta-elegibilidad-beneficios' })`.
  - Renderizar con `escaparHtml`, `renderAvatarCircular`, `renderAvatarInicialesFamiliar`, `crearBadge`, `crearBadgeEstatus` y `formatearFecha` cada sección (cabecera empleado, titular asignados/elegibles, tarjetas de carga familiar).
  - Invocar `window.lucide?.createIcons()` acotado al contenedor del modal tras renderizar.
- [x] **4.2.3** Conectar en `resources/js/registro_beneficios.js`:
  - Importar `inicializarModalElegibilidadBeneficios` desde `/js/components/modal/modalElegibilidadBeneficios.js`.
  - Instanciar `const modalElegibilidad = new Modal('#modal-elegibilidad-beneficios');`.
  - Vincular el click de `#btn-abrir-consulta-elegibilidad` para abrir el modal y enfocar el buscador de empleado.

### Verificación de Fase 4
- [ ] **V4.1** Abrir `/beneficios`, pulsar **"Consultar Beneficios y Elegibilidad"** y seleccionar un empleado **Activo, Casado, con nivel TSU/Universitario e hijos de distintas edades** (ej. uno ≤ 6 años, uno entre 7 y 12 años, uno con discapacidad si existe):
  - Verificar en Network `GET /api/beneficios/elegibilidad/{id}` -> HTTP `200`, payload completo sin errores SQL.
  - Confirmar en cabecera: foto circular, nombre, cédula, cargo, estatus, estado civil, nivel académico, departamento y dependencia.
  - Confirmar en bloque Titular: aparecen beneficios exclusivos de empleado (ej. Prima de Profesionalización Cl. 24, Matrimonio Cl. 45, Alimentación Cl. 32) **y** beneficios mixtos (Actividades Fin de Año Cl. 54, HCM Cl. 41, Tratamientos Correctivos Cl. 40), diferenciando los ya asignados de los disponibles.
  - Confirmar en bloque Familiares: cada familiar muestra su tarjeta con edad, parentesco, indicador de discapacidad, beneficios ya asignados y beneficios a los que opta (ej. hijo ≤ 12 años incluye Juguetes Cl. 52 y Fiesta Fin de Año Cl. 54; hijo ≤ 6 incluye Preescolar Cl. 47 y Prima Hijos Cl. 48; cónyuge/padres incluyen HCM Cl. 41 y Tratamientos Cl. 40 sin límite de edad).
- [ ] **V4.2** Probar con un empleado **Jubilado** (`estatus_id = 6`): confirmar que califica a Cl. 87–89 (`#37`), Comedor (`#14`), Caja de Ahorros (`#15`), HCM (`#21`), Tratamientos (`#20`) y Fiesta Fin de Año (`#32`), y NO a beneficios exclusivos de activos como Uniformes (`#1`) o Alimentación (`#13`).

---

## FASE 5: Auditoría DRY/SOLID, Optimización SQL/Eloquent y Estándar de Código (PHP y JS)

- [x] **5.1** Eliminar duplicación en `app/Controller/RegistroBeneficiosController.php`:
  - Extraer método privado `private function extraerDatosFormularioBeneficio(LimpiarInputs $input): array` y `private function resolverGestorDocumentos(): GestorDocumentos` para eliminar el código repetido entre `store()` y `update()`.
- [x] **5.2** Eliminar duplicación en `app/Services/BeneficiosService.php`:
  - Extraer método privado `private function validarYNormalizarSolicitud(int $personaId, int $beneficioId, string $fechaSolicitud, ?string $fechaAprobada, ?int $estatus): array` compartido entre `registrar()` y `actualizar()`.
  - Sincronizar constantes contractuales con `ElegibilidadBeneficiosService` para evitar reglas divergentes.
- [x] **5.3** Auditar todas las consultas SQL/Eloquent modificadas en Fases 1, 2 y 4:
  - Verificar ausencia de `SELECT *` innecesarios.
  - Verificar ausencia de consultas N+1 (especialmente en `ElegibilidadBeneficiosService::consultarElegibilidadIntegral`, `BeneficiosService::listarPrecarga` y `AsistenciaService::listarRegistrosDetallados`).
  - Confirmar que todos los parámetros externos van enlazados con bindings parametrizados.
- [x] **5.4** Auditar todos los archivos PHP y JS creados o modificados en Fases 1–4:
  - Confirmar que **todo método/función** tiene un comentario descriptivo en español.
  - Confirmar que **no existen parámetros ni variables de bucles de una sola letra** (`(e)`, `(i)`, `(v)`, `(r)`, `(el)`, `catch (Throwable $e)`).
  - Confirmar cumplimiento estricto de Tailwind CSS v4 (paleta permitida, `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`, HTML semántico).
- [x] **5.5** Verificar integridad de zonas protegidas mediante `git status` y `git diff --stat`:
  - Confirmar **0 cambios** en `app/config/`, `resources/css/output.css`, `public/build/*`, y en `renderNombre` de `resources/js/templates/tabla_empleados.js`.

---

## FASE 6: Verificación Integral End-to-End y Cierre

- [x] **6.1** Ejecutar verificación de sintaxis PHP en todos los archivos modificados/creados (`php -l app/Services/ElegibilidadBeneficiosService.php`, `php -l app/Services/AsistenciaService.php`, `php -l app/Services/BeneficiosService.php`, `php -l app/Controller/AsistenciaController.php`, `php -l app/Controller/RegistroBeneficiosController.php`, etc.).
- [ ] **6.2** Verificar carga sin errores de consola JS y HTTP `200` en todas las rutas clave del sistema:
  - `/empleado/registros` (verificar columna nombre intacta + 7 filtros funcionando con `leerFiltros` global)
  - `/empleado/registros/familiar` (verificar columna titular estandarizada + 5 filtros con `leerFiltros`)
  - `/tablas-maestras` (verificar filtros en `envoltura-tabla-catalogo` + cambio de pestañas)
  - `/asistencia` (verificar filtro fecha en cuerpo, sin "Ver todas", dropdown negro con "Ver" y "Finalizar" condicional en tiempo real)
  - `/ausencias` (verificar filtros segmentados en cuerpo + columna trabajador)
  - `/vacaciones` y `/vacaciones/detalles` y `/vacaciones/colectivas/precarga` (verificar filtros en cuerpo + columna trabajador)
  - `/beneficios` (verificar botón "Pendientes" negro sólido con contador blanco centrado + modal de consulta de elegibilidad integral empleado + familiares)
  - `/beneficios/precarga` (verificar botón "Agregar persona" en header, 4 filtros incluyendo Departamento y Dependencia en interior de tabla, `<section>` antigua eliminada)
  - `/usuarios` y `/ficha-tecnica` y `/inicio` (verificar filtros en cuerpo + columna trabajador estandarizada)
- [ ] **6.3** Validar diseño responsivo en escritorio (`1440px`), tablet (`768px`) y móvil (`375px`): confirmar que los grids de filtros, tablas con `overflow-x-auto`, dropdowns con `popover="manual"` y el modal grande de elegibilidad se visualizan sin desbordamientos horizontales ni textos cortados.
- [x] **6.4** Marcar todas las casillas completadas y entregar resumen técnico final de los archivos creados, modificados y verificados.

# Plan de Acción Técnico — Beneficios, Vacaciones y Usuarios

> **Modo de elaboración:** Auditoría de solo lectura sobre el código fuente real y la base de datos PostgreSQL (`talento_humano`).  
> **Ejecutor destino:** Hydrogen (ejecución secuencial tarea por tarea, respetando dependencias).  
> **Alcance:** Exclusivamente los 5 requerimientos solicitados, en orden estricto. Sin pruebas automatizadas ni refactors fuera de alcance.

---

## Hallazgos Clave de Auditoría (Verificados en Código y BD)

1. **Patrón existente de Dropdown `"Opciones"`:** Ya existe e implementa exactamente este patrón visual y de comportamiento en `resources/views/registro_vacaciones.blade.php` (líneas 245–295) y `resources/js/registro_vacaciones.js` (líneas 1061–1097). Se reutilizará esa misma estructura HTML/Tailwind/ARIA y lógica JS.
2. **Botón `"Refrescar"` intacto:** En las 3 vistas de beneficios, el botón **Refrescar** es renderizado automáticamente por `resources/views/components/contenedor_tabla.blade.php` (líneas 28–40) antes de `{!! $acciones ?? '' !!}` mediante `components.boton_refrescar_tabla`. Al colocar el dropdown `"Opciones"` exclusivamente dentro de `@slot('acciones')`, el botón **Refrescar** queda intacto.
3. **Filtro por rango de edad en beneficios:** `resources/views/detalles_beneficios.blade.php` (217 líneas) y `resources/js/detalles_beneficios.js` (125 líneas) **no contienen actualmente** inputs de rango de edad; sí contienen el patrón de rango de 2 campos con `leerFiltros()` (`resources/js/utils/filtrosTabla.js`). Las reglas reales de edad por beneficio (`edad_minima` y `edad_maxima`) viven en `app/Services/ElegibilidadBeneficiosService.php` (`REGLAS_ELEGIBILIDAD`, beneficios IDs `20, 21, 24, 25, 26, 28, 29, 30, 31, 32`), y el cálculo SQL de edad en PostgreSQL ya existe en `app/Services/BeneficiosService.php` línea 530 (`EXTRACT(YEAR FROM age(current_date, personas.fecha_nacimiento))::int`).
4. **Solapamiento Vacaciones vs. Permisos/Reposos:**
   - La tabla `public.ausencia_justificada` no posee columna `estatus`; todo registro en esa tabla representa una ausencia registrada (`tipo_ausencia = 1` Permiso, `tipo_ausencia = 2` Reposo) con `fecha_inicio` y `fecha_fin` (`date NOT NULL`).
   - En PHP, `app/Utils/ValidadorDisponibilidadEmpleado.php` ya valida `obtenerReposoActivo()` y `obtenerPermisoSolapado()` al llamar a `registrarSolicitudVacaciones()` y `actualizarSolicitud()`, pero:
     - `public.fn_registrar_solicitud_vacaciones` en PostgreSQL **no valida** solapamiento con `ausencia_justificada`.
     - `RegistroVacacionesController::saldo()` llama a `validarDisponibilidadEmpleado($id)` sin aceptar `fecha_inicio` / `fecha_final` por query string, por lo que `resources/js/registro_vacaciones.js` no bloquea ni alerta al usuario en tiempo real cuando el rango de fechas elegido cruza un permiso o un reposo futuro, y `actualizarBloqueosSolicitud()` no contempla el motivo `permiso_solapado`.
     - `ValidadorDisponibilidadEmpleado::obtenerReposoActivo()` no incluye `fecha_inicio_visual` en su respuesta/mensaje cuando el cruce es por rango futuro.
5. **Nombres reales de tablas de seguridad en PostgreSQL (verificados):**
   - `public.usuarios` (`usuario_id` `GENERATED ALWAYS AS IDENTITY`, FK `rol_id -> rol(rol_id)`, FK `empleado_id -> empleados(empleado_id)`, `estatus smallint NOT NULL`, `intentos smallint NOT NULL DEFAULT 0`, `pin integer NULL`).
   - `public.rol` (5 roles existentes: `1=Administrador`, `2=Jefatura`, `3=Analista`, `4=Especialista`, `5=Empleado`).
   - `public.rol_permiso` (**singular**, no `rol_permisos`): columnas `rol_permiso_id`, `rol_id`, `permiso_id`. Conteo actual: rol `1` = **0** permisos, rol `2` = 19, rol `3` = 21, rol `4` = 16, rol `5` = 19.
   - `public.usuario_permisos` (**no** `permisos_usuarios`): columnas `usuario_id`, `permiso_id` (PK compuesta `(usuario_id, permiso_id)`).
   - Contraseñas nuevas deben generarse con `App\Utils\ManejadorClave::hash()` (como hace `app/Services/UsuariosService.php` línea 287). Existen 1.049 empleados sin usuario; hay más de 10 empleados activos (`estatus_actual = 1`) disponibles sin cuenta.

---

## REQUERIMIENTO 1 — Dropdown `"Opciones"` en `registro_beneficios.blade.php`

### Tarea 1.1: Reubicar acciones en dropdown `"Opciones"` en `resources/views/registro_beneficios.blade.php`
- **Archivo exacto:** `resources/views/registro_beneficios.blade.php`
- **Bloques / Líneas afectadas:**
  - Card 1 (Bento Hero Oscura): líneas 22–42 (específicamente el contenedor del botón `#btn-abrir-consulta-elegibilidad` en líneas 32–41).
  - Bloque 2 (`@component('components.contenedor_tabla')`, `@slot('acciones')`): líneas 267–285 (`#btn-revisar-pendientes-beneficio` y `#btn-carga-masiva-beneficio`).
- **Componentes existentes reutilizados:**
  - `resources/views/components/contenedor_tabla.blade.php` (mantiene intacto `components.boton_refrescar_tabla`).
  - Patrón visual/ARIA de dropdown de `resources/views/registro_vacaciones.blade.php` líneas 245–295.
- **Dependencias:** Ninguna.
- **Cambios exactos paso a paso:**
  1. En **Card 1 (líneas 32–41)**, eliminar el bloque `<div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-800 pt-4"> ... <button id="btn-abrir-consulta-elegibilidad"> ... </button> </div>`. Dejar intacto el `<div class="space-y-2">` con badge, `<h1>` y `<p>`.
  2. En **Bloque 2 `@slot('acciones')` (líneas 267–285)**, reemplazar el enlace `#btn-revisar-pendientes-beneficio` y el botón `#btn-carga-masiva-beneficio` por un único dropdown `"Opciones"`:
     - Contenedor: `<div id="contenedor-dropdown-opciones-beneficios" class="relative z-40 w-full sm:w-auto">`
     - Botón disparador: `<button type="button" id="btn-dropdown-opciones-beneficios" aria-haspopup="menu" aria-expanded="false" class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-marca px-4 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer">` con `<i data-lucide="sliders-horizontal" class="h-4 w-4 shrink-0" aria-hidden="true"></i>`, `<span>Opciones</span>`, `<i data-lucide="chevron-down" class="h-4 w-4 shrink-0" aria-hidden="true"></i>`.
     - Menú desplegable: `<div id="menu-dropdown-opciones-beneficios" role="menu" class="hidden absolute right-0 mt-2 w-72 origin-top-right rounded-xl border border-slate-200 bg-white py-1.5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] z-50">` conteniendo las 3 opciones preservando sus `id` originales:
       1. `<a href="/beneficios/precarga" id="btn-revisar-pendientes-beneficio" role="menuitem" class="flex w-full items-center justify-between gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors">` con icono `clipboard-check`, texto `Pendientes` y el `<span id="badge-pendientes-beneficio" class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-zinc-900 px-1.5 text-xs font-bold leading-none text-white">{{ $total_pendientes ?? 0 }}</span>`.
       2. `<button type="button" id="btn-carga-masiva-beneficio" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors cursor-pointer">` con icono `users` (`text-marca`) y texto `Carga masiva`.
       3. `<button type="button" id="btn-abrir-consulta-elegibilidad" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors border-t border-slate-100 mt-1 pt-2 cursor-pointer">` con icono `search-check` (`text-zinc-700`) y texto `Consultar Beneficios y Elegibilidad`.
  3. **No modificar** la configuración de `components.contenedor_tabla` ni el botón **Refrescar**.

---

### Tarea 1.2: Conectar comportamiento del dropdown `"Opciones"` en `resources/js/registro_beneficios.js`
- **Archivo exacto:** `resources/js/registro_beneficios.js`
- **Bloques / Líneas afectadas:** Líneas 61–63 (`#btn-abrir-consulta-elegibilidad`) y líneas 566–615 (`#btn-carga-masiva-beneficio`).
- **Patrón reutilizado:** `resources/js/registro_vacaciones.js` líneas 1061–1097 (`alternarDropdownColectivas`).
- **Dependencias:** Tarea 1.1.
- **Cambios exactos paso a paso:**
  1. Obtener referencias a `#contenedor-dropdown-opciones-beneficios`, `#btn-dropdown-opciones-beneficios` y `#menu-dropdown-opciones-beneficios`.
  2. Definir `alternarDropdownOpciones(forzarEstado)` que alterne `hidden` en el menú y actualice `aria-expanded` en el botón.
  3. Registrar listeners:
     - `click` en `#btn-dropdown-opciones-beneficios`: `evento.stopPropagation(); alternarDropdownOpciones();`.
     - `click` en `document`: si `!contenedorDropdownOpciones.contains(evento.target)`, llamar `alternarDropdownOpciones(false)`.
     - `keydown` en `document`: si `evento.key === 'Escape'`, llamar `alternarDropdownOpciones(false)`.
  4. Dentro de los listeners existentes de `#btn-abrir-consulta-elegibilidad` (línea 61) y `#btn-carga-masiva-beneficio` (línea 566), llamar a `alternarDropdownOpciones(false)` antes de abrir cada modal.
  5. Mantener intacta la actualización del contador `#badge-pendientes-beneficio` en `actualizarResumenBeneficios()` (línea 408) y tras carga masiva (línea 609).

---

## REQUERIMIENTO 2 — Filtro por Rango de Edad en `registro_beneficios.blade.php`

### Tarea 2.1: Exponer metadatos de rango de edad por beneficio desde backend
- **Archivos exactos:**
  - `app/Services/ElegibilidadBeneficiosService.php`
  - `app/Services/BeneficiosService.php`
- **Bloques / Líneas afectadas:**
  - `ElegibilidadBeneficiosService.php`: `REGLAS_ELEGIBILIDAD` (líneas 23–433).
  - `BeneficiosService.php`: `obtenerReglasParaCliente()` (líneas 124–152).
- **Dependencias:** Ninguna.
- **Cambios exactos paso a paso:**
  1. En `app/Services/ElegibilidadBeneficiosService.php`, agregar un método público estático `obtenerRangosEdadPorBeneficio(): array` que recorra `self::REGLAS_ELEGIBILIDAD` y retorne, para cada `beneficioId` cuya clave `'familiar'` posea `'edad_minima'` o `'edad_maxima'`, un arreglo:
     ```php
     [
         'aplica_edad' => true,
         'edad_minima' => isset($familiar['edad_minima']) ? (int) $familiar['edad_minima'] : 0,
         'edad_maxima' => isset($familiar['edad_maxima']) ? (int) $familiar['edad_maxima'] : null,
     ]
     ```
     (Esto cubre exactamente los IDs `20, 21, 24, 25, 26, 28, 29, 30, 31, 32` sin duplicar las reglas).
  2. En `app/Services/BeneficiosService.php::obtenerReglasParaCliente()` (líneas 124–152):
     - Llamar a `$rangosEdad = ElegibilidadBeneficiosService::obtenerRangosEdadPorBeneficio();`.
     - Incorporar en `$salida[$beneficioId]` las 3 claves:
       - `'aplica_edad' => isset($rangosEdad[$beneficioId])`,
       - `'edad_minima' => $rangosEdad[$beneficioId]['edad_minima'] ?? null`,
       - `'edad_maxima' => $rangosEdad[$beneficioId]['edad_maxima'] ?? null`.
     - Esto se inyecta automáticamente en `data-reglas` de `#formulario-beneficios` en `registro_beneficios.blade.php` (línea 81) sin cambiar `RegistroBeneficiosController::render()`.

---

### Tarea 2.2: Agregar filtrado SQL por `edad_min` y `edad_max` en `BeneficiosService::listarDatatable()`
- **Archivo exacto:** `app/Services/BeneficiosService.php`
- **Bloques / Líneas afectadas:** `listarDatatable()` líneas 261–328.
- **Patrón reutilizado:** Cálculo de edad PostgreSQL de `BeneficiosService::listarPrecarga()` línea 530 (`EXTRACT(YEAR FROM age(current_date, personas.fecha_nacimiento))::int`).
- **Dependencias:** Ninguna.
- **Cambios exactos paso a paso:**
  1. En `listarDatatable()` (después del bloque de `fecha_fin`, alrededor de línea 288), leer y validar:
     - `$edadMinRaw = trim((string) ($entrada['edad_min'] ?? ''));`
     - `$edadMaxRaw = trim((string) ($entrada['edad_max'] ?? ''));`
     - `$tieneEdadMin = $edadMinRaw !== '' && is_numeric($edadMinRaw) && (int) $edadMinRaw >= 0;`
     - `$tieneEdadMax = $edadMaxRaw !== '' && is_numeric($edadMaxRaw) && (int) $edadMaxRaw >= 0;`
  2. Si `$tieneEdadMin` o `$tieneEdadMax`:
     - Exigir `$consulta->whereNotNull('personas.fecha_nacimiento')`.
     - Si `$tieneEdadMin`: `$consulta->whereRaw('EXTRACT(YEAR FROM age(current_date, personas.fecha_nacimiento))::int >= ?', [(int) $edadMinRaw]);`
     - Si `$tieneEdadMax`: `$consulta->whereRaw('EXTRACT(YEAR FROM age(current_date, personas.fecha_nacimiento))::int <= ?', [(int) $edadMaxRaw]);`
  3. Actualizar `$huboFiltro` (líneas 319–324) añadiendo `|| $tieneEdadMin || $tieneEdadMax` para que `recordsFiltered` sea exacto.

---

### Tarea 2.3: Registrar descriptores `edadMin` y `edadMax` en `resources/js/utils/filtrosTabla.js`
- **Archivo exacto:** `resources/js/utils/filtrosTabla.js`
- **Bloques / Líneas afectadas:** `DESCRIPTORES_FILTROS` (líneas 104–132).
- **Dependencias:** Ninguna.
- **Cambios exactos paso a paso:**
  1. Añadir en `DESCRIPTORES_FILTROS`:
     - `edadMin: { parametro: 'edad_min', lector: (elementoInput) => normalizarValorFiltro(elementoInput, '') },`
     - `edadMax: { parametro: 'edad_max', lector: (elementoInput) => normalizarValorFiltro(elementoInput, '') },`

---

### Tarea 2.4: Agregar los 2 controles de rango de edad condicionales en `registro_beneficios.blade.php` y `registro_beneficios.js`
- **Archivos exactos:**
  - `resources/views/registro_beneficios.blade.php`
  - `resources/js/registro_beneficios.js`
- **Bloques / Líneas afectadas:**
  - `registro_beneficios.blade.php`: barra de filtros del Bloque 2 (líneas 287–350).
  - `registro_beneficios.js`: lectura de filtros (líneas 64–71), `obtenerFiltros` de `GestorDataTable` (líneas 413–423), listeners de filtros (líneas 437–441) y `vincularBotonRefrescarTabla` (líneas 443–451).
- **Dependencias:** Tareas 2.1, 2.2 y 2.3.
- **Cambios exactos paso a paso:**
  1. En `resources/views/registro_beneficios.blade.php`, inmediatamente después del `</div>` de cierre de la grilla de filtros (línea 350) — o dentro de la barra de filtros en una fila condicional dedicada — agregar un contenedor oculto por defecto:
     ```html
     <div id="contenedor-filtro-rango-edad-beneficio" class="hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 mb-4 items-end">
       <div>
         <label for="filtro-edad-min-beneficio" class="block text-xs font-medium text-zinc-600 mb-1">Edad mínima (años)</label>
         <input id="filtro-edad-min-beneficio" type="number" min="0" max="120" step="1" placeholder="Mín." aria-label="Filtrar beneficios desde edad mínima" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 px-3 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white" />
       </div>
       <div>
         <label for="filtro-edad-max-beneficio" class="block text-xs font-medium text-zinc-600 mb-1">Edad máxima (años)</label>
         <input id="filtro-edad-max-beneficio" type="number" min="0" max="120" step="1" placeholder="Máx." aria-label="Filtrar beneficios hasta edad máxima" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 px-3 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white" />
       </div>
       <p id="texto-rango-edad-beneficio" class="sm:col-span-2 text-xs text-zinc-500 pb-2.5"></p>
     </div>
     ```
  2. En `resources/js/registro_beneficios.js`:
     - Obtener referencias a `#contenedor-filtro-rango-edad-beneficio`, `#filtro-edad-min-beneficio`, `#filtro-edad-max-beneficio` y `#texto-rango-edad-beneficio`.
     - Crear función `sincronizarFiltroRangoEdadBeneficio()`:
       - Consultar `const regla = reglasPorBeneficio[String(filtroBeneficio?.value || '')];`.
       - Si `regla?.aplica_edad`:
         - Mostrar `#contenedor-filtro-rango-edad-beneficio` (`classList.remove('hidden')`).
         - Actualizar atributos `min`/`max` y placeholders de ambos inputs con `regla.edad_minima` (default `0`) y `regla.edad_maxima`.
         - Prellenar `filtroEdadMin.value = String(regla.edad_minima ?? 0)` y `filtroEdadMax.value = regla.edad_maxima !== null && regla.edad_maxima !== undefined ? String(regla.edad_maxima) : ''`.
         - Mostrar en `#texto-rango-edad-beneficio` el texto informativo (ej. `Rango contractual del beneficio: ${regla.edad_minima ?? 0} a ${regla.edad_maxima} años.`).
       - Si **no** `regla?.aplica_edad` (incluyendo `'todos'`):
         - Ocultar `#contenedor-filtro-rango-edad-beneficio` (`classList.add('hidden')`).
         - Limpiar `filtroEdadMin.value = ''`, `filtroEdadMax.value = ''` y `#texto-rango-edad-beneficio.textContent = ''`.
     - Incluir `edadMin: filtroEdadMin` y `edadMax: filtroEdadMax` en `leerFiltros({...})` dentro de `obtenerFiltros` de `GestorDataTable` (líneas 416–423).
     - En el evento `change` de `filtroBeneficio`: ejecutar `sincronizarFiltroRangoEdadBeneficio()` antes de `tabla.recargar(false)`.
     - En `input` / `change` de `filtroEdadMin` y `filtroEdadMax`: recargar dinámicamente `tabla.recargar(false)` (usando debounce breve de 250 ms en `input` para evitar ráfagas de peticiones).
     - En `vincularBotonRefrescarTabla` (líneas 443–451): añadir `filtroEdadMin` y `filtroEdadMax` a `filtros` y llamar a `sincronizarFiltroRangoEdadBeneficio()` dentro de `alLimpiar`.

---

## REQUERIMIENTO 3 — Estandarización de Dropdown `"Opciones"` en Otras Vistas de Beneficios

### Tarea 3.1: Aplicar dropdown `"Opciones"` en `resources/views/detalles_beneficios.blade.php` y `resources/js/detalles_beneficios.js`
- **Archivos exactos:**
  - `resources/views/detalles_beneficios.blade.php`
  - `resources/js/detalles_beneficios.js`
- **Bloques / Líneas afectadas:**
  - `detalles_beneficios.blade.php`: `@slot('acciones')` líneas 76–82 (enlace `Volver a Asignar Beneficios`).
  - `detalles_beneficios.js`: bloque `DOMContentLoaded` líneas 35–125.
- **Dependencias:** Tarea 1.1 (para mantener consistencia exacta de clases y estructura).
- **Cambios exactos paso a paso:**
  1. En `resources/views/detalles_beneficios.blade.php` líneas 76–82, reemplazar el `<a href="/beneficios">` directo dentro de `@slot('acciones')` por el dropdown `"Opciones"` estándar:
     - Contenedor `#contenedor-dropdown-opciones-detalles-beneficios` (`relative z-40 w-full sm:w-auto`).
     - Botón `#btn-dropdown-opciones-detalles-beneficios` (`bg-marca`, iconos `sliders-horizontal` y `chevron-down`, texto `Opciones`).
     - Menú `#menu-dropdown-opciones-detalles-beneficios` (`hidden absolute right-0 mt-2 w-64 origin-top-right rounded-xl border border-slate-200 bg-white py-1.5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] z-50`) con el ítem:
       - `<a href="/beneficios" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors">` con icono `arrow-left` y texto `Volver a Asignar Beneficios`.
  2. **No tocar** el botón **Refrescar** (renderizado por `components.contenedor_tabla`).
  3. En `resources/js/detalles_beneficios.js`, agregar la lógica de apertura/cierre del dropdown (`click` en botón, `click` fuera del contenedor y tecla `Escape`), siguiendo el mismo patrón de Tarea 1.2.

---

### Tarea 3.2: Aplicar dropdown `"Opciones"` en `resources/views/precarga_beneficios.blade.php` y `resources/js/precarga_beneficios.js`
- **Archivos exactos:**
  - `resources/views/precarga_beneficios.blade.php`
  - `resources/js/precarga_beneficios.js`
- **Bloques / Líneas afectadas:**
  - `precarga_beneficios.blade.php`: `@slot('acciones')` líneas 58–74 (`Regresar a Beneficios` y `#btn-agregar-persona-precarga`).
  - `precarga_beneficios.js`: `DOMContentLoaded` líneas 21–260 (donde `inicializarGestorPrecarga` en línea 244 enlaza `idBtnAgregar: 'btn-agregar-persona-precarga'`).
- **Dependencias:** Tarea 1.1.
- **Cambios exactos paso a paso:**
  1. En `resources/views/precarga_beneficios.blade.php` líneas 58–74, reemplazar el `<a href="/beneficios">` y el `<button id="btn-agregar-persona-precarga">` dentro de `@slot('acciones')` por el dropdown `"Opciones"` estándar:
     - Contenedor `#contenedor-dropdown-opciones-precarga-beneficios`.
     - Botón `#btn-dropdown-opciones-precarga-beneficios` (`bg-marca`, `sliders-horizontal`, `Opciones`, `chevron-down`).
     - Menú `#menu-dropdown-opciones-precarga-beneficios` (`w-60`) con los 2 ítems preservando el `id` exacto del botón:
       1. `<button type="button" id="btn-agregar-persona-precarga" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors cursor-pointer">` con icono `user-plus` (`text-marca`) y texto `Agregar persona`.
       2. `<a href="/beneficios" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors border-t border-slate-100 mt-1 pt-2">` con icono `arrow-left` (`text-zinc-700`) y texto `Regresar a Beneficios`.
  2. **No tocar** el botón **Refrescar** (renderizado por `components.contenedor_tabla`) ni el `<footer>` inferior (líneas 151–175) de confirmación de precarga (`Actualizar cambios`, `Aceptar`, `Cancelar`).
  3. En `resources/js/precarga_beneficios.js`, agregar la lógica de toggle del dropdown (`click` en botón, `click` fuera, tecla `Escape`) y cerrar el menú al hacer clic en `#btn-agregar-persona-precarga` (manteniendo intacto el listener de `inicializarGestorPrecarga`).

---

## REQUERIMIENTO 4 — Validación de Solapamiento: Vacaciones vs. Permisos/Reposos

### Tarea 4.1: Reforzar mensajes y fechas visuales de solapamiento en `app/Utils/ValidadorDisponibilidadEmpleado.php`
- **Archivo exacto:** `app/Utils/ValidadorDisponibilidadEmpleado.php`
- **Bloques / Líneas afectadas:**
  - `obtenerReposoActivo()` (líneas 28–87).
  - `validarDisponibilidadParaVacaciones()` (líneas 295–361).
- **Dependencias:** Ninguna.
- **Cambios exactos paso a paso:**
  1. En `obtenerReposoActivo()` (líneas 77–86), agregar `'fecha_inicio_visual' => FechaHelper::aVisual(FechaHelper::aIso($filaReposo->fecha_inicio))` al arreglo retornado.
  2. En `validarDisponibilidadParaVacaciones()` (líneas 304–312):
     - Si el reposo encontrado es vigente hoy (`$reposo['fecha_inicio'] <= $hoy && $reposo['fecha_fin'] >= $hoy`), mantener el mensaje actual con `fecha_fin_visual`.
     - Si el reposo **no** está vigente hoy pero se solapa con el rango solicitado (`$fechaInicio !== '' && $fechaFinal !== ''`), devolver `'motivo' => 'reposo_solapado'` y un mensaje explícito de solapamiento:
       `"No se puede registrar la solicitud: las fechas seleccionadas se solapan con un reposo médico ({$reposo['tipo_reposo']}) del {$reposo['fecha_inicio_visual']} al {$reposo['fecha_fin_visual']}."`
  3. Verificar que `obtenerPermisoSolapado()` (líneas 250–284) y el bloque 4 de `validarDisponibilidadParaVacaciones()` (líneas 342–353) sigan validando todo solapamiento (`fecha_inicio <= $finalIso AND fecha_fin >= $inicioIso`) sobre `ausencia_justificada` (`tipo_ausencia = 1`).

---

### Tarea 4.2: Reforzar la validación en PostgreSQL (`public.fn_registrar_solicitud_vacaciones`)
- **Objeto en Base de Datos:** Función `public.fn_registrar_solicitud_vacaciones(p_empleado_id integer, p_dias_solicitados integer, p_fecha_inicio date, p_fecha_final date, p_gerencia boolean)` en PostgreSQL (`talento_humano`).
- **Archivo de respaldo/migración (si aplica):** Ejecutar `CREATE OR REPLACE FUNCTION` en PostgreSQL preservando exactamente la firma y `RETURNS TABLE(descripcion text, disponibles integer, solicitados integer)`.
- **Dependencias:** Ninguna.
- **Cambios exactos paso a paso:**
  1. Antes del `INSERT INTO solicitud_vacaciones` en `public.fn_registrar_solicitud_vacaciones`, agregar una verificación contra `public.ausencia_justificada`:
     ```sql
     IF EXISTS (
         SELECT 1
         FROM public.ausencia_justificada aj
         WHERE aj.empleado_id = p_empleado_id
           AND aj.tipo_ausencia IN (1, 2)
           AND aj.fecha_inicio <= p_fecha_final
           AND aj.fecha_fin >= p_fecha_inicio
     ) THEN
         descripcion := 'Error: el trabajador posee un permiso o reposo médico registrado que se solapa con el rango de fechas solicitado.';
         disponibles := v_dias_disponibles_total;
         solicitados := p_dias_solicitados;
         RETURN NEXT;
         RETURN;
     END IF;
     ```
  2. Notar que el prefijo `'Error: ...'` es compatible con el chequeo existente en `RegistroVacacionesController::store()` línea 521 (`str_contains(strtolower($desc), 'error')`), garantizando doble defensa (PHP + BD).

---

### Tarea 4.3: Permitir pre-validación por rango de fechas en `RegistroVacacionesController::saldo()` y `resources/js/registro_vacaciones.js`
- **Archivos exactos:**
  - `app/Controller/RegistroVacacionesController.php`
  - `resources/js/registro_vacaciones.js`
- **Bloques / Líneas afectadas:**
  - `RegistroVacacionesController.php`: `saldo()` (líneas 369–412) y `store()` (líneas 529–531).
  - `registro_vacaciones.js`: `actualizarBloqueosSolicitud()` (líneas 385–440), `consultarSaldoEmpleado()` (líneas 442–486) y `recalcularPrincipal()` (alrededor de líneas 355–370).
- **Dependencias:** Tarea 4.1 y Tarea 4.2.
- **Cambios exactos paso a paso:**
  1. En `app/Controller/RegistroVacacionesController.php::saldo()` (líneas 369–412):
     - Leer opcionalmente `fecha_inicio` y `fecha_final` desde `$this->app->request()->query`.
     - Pasarlos a `$this->vacacionesService->validarDisponibilidadEmpleado($id, $fechaInicio, $fechaFinal)` (línea 390).
  2. En `app/Controller/RegistroVacacionesController.php::store()` (línea 529–531):
     - Usar `$this->responderExcepcion($excepcion, 'No se pudo registrar la solicitud de vacaciones.', 422);` (mismo estándar que `update()` línea 581) para devolver el mensaje limpio de `InvalidArgumentException` sin prefijo redundante cuando el bloqueo venga de `ValidadorDisponibilidadEmpleado`.
  3. En `resources/js/registro_vacaciones.js`:
     - En `actualizarBloqueosSolicitud()` (líneas 385–440): además de `reposoActivoEmpleado`, `vacacionVigenteEmpleado` y `vacaciones_colectivas_activas`, reconocer los motivos `'permiso_solapado'` y `'reposo_solapado'` dentro de `bloqueoDisponibilidad`:
       - Mostrar la alerta en `#alerta-reposo-activo-vacaciones` (`textoAlertaReposo.textContent = bloqueoDisponibilidad.mensaje`) y marcar `estaBloqueado = true` para deshabilitar el botón submit.
     - En `consultarSaldoEmpleado(empleadoId)` (líneas 442–486): enviar `params: { fecha_inicio: inputInicioIso?.value || '', fecha_final: inputFinIso?.value || '' }` cuando ambas fechas ISO estén presentes.
     - Al cambiar las fechas calculadas en `recalcularPrincipal()` (cuando `selectEmpleado?.value`, `inputInicioIso?.value` e `inputFinIso?.value` tengan valor válido y el rango cambie respecto al último consultado), disparar `consultarSaldoEmpleado(selectEmpleado.value)` (con `claveCancelacion: 'saldo-vacaciones'` ya existente) para reflejar en tiempo real cualquier solapamiento con permisos o reposos.

---

## REQUERIMIENTO 5 — Creación de Usuarios por Rol con Permisos Aleatorios (ÚLTIMA TAREA)

> **IMPORTANTE:** Ejecutar esta tarea **al final**, únicamente después de completar las tareas 1.1 a 4.3.  
> **Límite estricto:** Solo insertar los registros en BD. No agregar validaciones adicionales en esta fase.

### Tarea 5.1: Insertar 2 usuarios nuevos por cada rol existente con permisos aleatorios en `public.usuarios` y `public.usuario_permisos`
- **Tablas exactas en PostgreSQL (`talento_humano`):**
  - Lectura: `public.rol`, `public.rol_permiso`, `public.empleados`, `public.personas`, `public.usuarios`.
  - Escritura: `public.usuarios`, `public.usuario_permisos`.
- **Estructura verificada de tablas destino:**
  - `public.usuarios`:
    - `usuario_id`: `integer NOT NULL GENERATED ALWAYS AS IDENTITY` (no pasar en `INSERT`, secuencia actual `public.usuarios_usuario_id_seq` en `5`).
    - `rol_id`: `integer NOT NULL` (FK -> `public.rol(rol_id)`).
    - `empleado_id`: `integer NOT NULL` (FK -> `public.empleados(empleado_id)` — debe ser un empleado sin usuario existente).
    - `nombre_usuario`: `varchar(100) NOT NULL` (único en minúsculas).
    - `contrasena`: `varchar(255) NOT NULL` (hash bcrypt vía `App\Utils\ManejadorClave::hash()`).
    - `pin`: `integer NULL` (6 dígitos aleatorios entre `100000` y `999999`).
    - `estatus`: `smallint NOT NULL` (`1` = activo).
    - `intentos`: `smallint NOT NULL DEFAULT 0` (`0`).
  - `public.usuario_permisos`:
    - `usuario_id`: `integer NOT NULL` (FK -> `public.usuarios(usuario_id)`).
    - `permiso_id`: `integer NOT NULL` (FK -> `public.permisos(permisos_id)`).
    - PK compuesta `(usuario_id, permiso_id)`.
- **Roles existentes verificados (5 roles → 10 usuarios nuevos en total):**
  1. `rol_id = 1` (`Administrador`): actualmente **0** permisos en `rol_permiso`.
  2. `rol_id = 2` (`Jefatura`): 19 permisos en `rol_permiso` (`1,2,3,7,8,9,10,11,12,13,14,15,22,23,24,25,26,27,63`).
  3. `rol_id = 3` (`Analista`): 21 permisos en `rol_permiso` (`1,2,3,4,5,6,7,8,9,19,20,21,22,23,24,40,41,42,49,50,51`).
  4. `rol_id = 4` (`Especialista`): 16 permisos en `rol_permiso` (`1,2,3,19,20,21,22,23,24,40,41,42,43,44,45,62`).
  5. `rol_id = 5` (`Empleado`): 19 permisos en `rol_permiso` (`1,2,3,13,14,15,16,17,18,25,26,27,31,32,33,40,41,42,63`).
- **Empleados activos disponibles verificados (`estatus_actual = 1` y sin registro en `usuarios`):**
  - `empleado_id`: `13, 16, 18, 21, 22, 25, 26, 27, 28, 31` (10 empleados disponibles exactos; verificar dinámicamente con `LEFT JOIN usuarios u ON u.empleado_id = e.empleado_id WHERE u.usuario_id IS NULL AND e.estatus_actual = 1` al ejecutar).
- **Dependencias:** Tareas 1.1 a 4.3 completadas.
- **Procedimiento exacto paso a paso (ejecución transaccional en PHP usando la conexión del proyecto):**
  1. Cargar el autoload y configuración de BD del proyecto (`vendor/autoload.php`, `Env::load('.env')`, `Config::mergeEnv(...)`) y abrir una transacción PDO/DB.
  2. Consultar todos los roles en `SELECT rol_id, rol FROM public.rol ORDER BY rol_id`.
  3. Consultar `count($roles) * 2` empleados activos sin usuario en `public.empleados` (`WHERE estatus_actual = 1 AND NOT EXISTS (SELECT 1 FROM public.usuarios u WHERE u.empleado_id = empleados.empleado_id) ORDER BY empleado_id LIMIT :n`).
  4. Para cada rol (`rol_id`) y cada iteración `i = 1, 2`:
     - Tomar el siguiente `empleado_id` disponible.
     - Construir `nombre_usuario` único y descriptivo en minúsculas (ej. `admin_user1`, `admin_user2`, `jefatura_user1`, `jefatura_user2`, `analista_user1`, `analista_user2`, `especialista_user1`, `especialista_user2`, `empleado_user1`, `empleado_user2`), verificando que no exista en `public.usuarios`.
     - Generar hash de contraseña usando `App\Utils\ManejadorClave::hash('Atlas2026*')` (o contraseña estándar documentada en el reporte final) y `pin = random_int(100000, 999999)`.
     - Insertar en `public.usuarios (rol_id, empleado_id, nombre_usuario, contrasena, pin, estatus, intentos)` con `estatus = 1`, `intentos = 0`, recuperando `RETURNING usuario_id`.
     - Consultar los permisos pertenecientes a ese rol: `SELECT permiso_id FROM public.rol_permiso WHERE rol_id = :rol_id`.
     - Si el rol posee permisos en `rol_permiso` (`count($permisosRol) > 0`):
       - Mezclar con `shuffle($permisosRol)` y tomar una cantidad aleatoria `$cantidad = random_int(1, count($permisosRol))` (subconjunto estricto de `rol_permiso`).
       - Insertar cada `(usuario_id, permiso_id)` seleccionado en `public.usuario_permisos`.
     - Si el rol no posee filas en `rol_permiso` (caso actual de `rol_id = 1` `Administrador`), no insertar filas en `usuario_permisos` y reportarlo explícitamente al finalizar.
  5. Confirmar transacción (`COMMIT`) y mostrar en consola el resumen de los 10 usuarios creados (`usuario_id`, `rol`, `empleado_id`, `nombre_usuario`, contraseña plana asignada, `pin`, y cantidad/IDs de permisos asignados).

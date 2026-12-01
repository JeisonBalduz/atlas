# PLAN DE IMPLEMENTACIÓN: BOTÓN REUTILIZABLE DE RESETEO DE FILTROS Y TABLAS — ATLAS

> **Ejecutor objetivo:** Gemini 4 Hydrogen (modo High)  
> **Proyecto:** Sistema de Gestión de Talento Humano **Atlas — INCES** (FlightPHP + BladeOne + Tailwind CSS v4 + DataTables 3.1.5)  
> **Objetivo:** Agregar un botón reutilizable **"Limpiar filtros"** en todas las tablas con DataTables del sistema para restablecer únicamente los filtros, búsqueda y paginación de esa tabla **sin recargar la página completa**.  
> **Instrucción de ejecución:** Ejecutar **estrictamente en orden secuencial**, marcando `- [x]` únicamente después de completar cada micropaso.

---

## REGLAS OBLIGATORIAS E INNEGOCIABLES (LEER ANTES DE CADA FASE)

1. **Zonas protegidas:** **NO tocar** `app/config/` (ni ninguna carpeta `config/`) ni archivos compilados de Tailwind CSS (`resources/css/output.css`, `public/build/*`).
2. **Sin tests ni migraciones:** **NO crear** archivos de test ni archivos de migraciones de base de datos.
3. **Nomenclatura estricta:** Prohibido usar iniciales sueltas en parámetros, callbacks o bucles (`(e)`, `(i)`, `(v)`, `(el)`). Usar palabras descriptivas completas en español (`(evento)`, `(elementoFiltro)`, `(instanciaTabla)`, `(botonSegmento)`, `(opcionElemento)`).
4. **DRY y Modularidad:**
   - Un único componente Blade reutilizable para el botón: `resources/views/components/boton_reset_filtros.blade.php`.
   - Una única función utilitaria global en JS: `vincularResetTabla(...)` en `resources/js/utils/filtrosTabla.js`.
   - Un único evento de sincronización visual silenciosa (`atlas:sync-select`) en `resources/js/components/select/selectPersonalizado.js`.
5. **Integridad estricta de los filtros:** Al limpiar filtros, **NUNCA** usar `innerHTML = ''` ni destruir las `<option>` cargadas desde la base de datos. Solo restablecer valores (`.value = ''`, `'todos'` o `.selectedIndex = 0`) conservando intactos `<select>`, `<input>`, `placeholder` y listeners.
6. **Estética Tailwind CSS v4 (Flux / Bento):**
   - Paleta permitida: `slate-200`/`slate-300`, `zinc-900`, `marca`, `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`.
   - Botón sólido con hover unificado: `inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-slate-200 px-4 py-2.5 text-sm font-medium text-zinc-900 shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-slate-300 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer`.
   - Icono Lucide: `rotate-ccw` (`h-4 w-4 shrink-0`, `aria-hidden="true"`).
   - Ubicación obligatoria: **dentro del contenedor de filtros/cuerpo de la tabla** (NUNCA en el `<header>` principal de la sección).
7. **Comentarios obligatorios:** Documentar brevemente en español cada función o bloque agregado/modificado en JS y Blade.

---

## INVENTARIO DE TABLAS DATATABLES AUDITADAS (13 VISTAS)

| # | Vista Blade (`resources/views/`) | Script JS (`resources/js/`) | ID de Tabla | Modo de Carga | Filtros Asociados |
|---:|---|---|---|---|---|
| 1 | `registros_empleados.blade.php` | `registros_empleados.js` | `#tabla-empleados` | **AJAX Server-Side** (`ajax.reload`) | 7 selects: `#filtro-cargo-empleado`, `#filtro-estatus-empleado`, `#filtro-dependencia-empleado`, `#filtro-departamento-empleado`, `#filtro-nivel-academico-empleado`, `#filtro-carrera-empleado`, `#filtro-activo-empleado` (default `'todos'`) |
| 2 | `registros_familiares.blade.php` | `registros_familiares.js` | `#tabla-familiares` | **AJAX Server-Side** (`ajax.reload`) | 5 selects: `#filtro-empleado-familiar` *(remoto, default `''`)*, `#filtro-parentesco`, `#filtro-genero-familiar`, `#filtro-edad-familiar`, `#filtro-discapacidad-familiar` (default `'todos'`) |
| 3 | `registro_beneficios.blade.php` | `registro_beneficios.js` | `#tabla-beneficios` | **AJAX Server-Side** (`ajax.reload`) | 1 select: `#filtro-estatus-beneficio` (default `'todos'`) |
| 4 | `ficha_tecnica.blade.php` | `ficha_tecnica.js` | `#tabla-ficha-tecnica` | **AJAX Server-Side** (`ajax.reload`) | Buscador nativo DataTables + paginación |
| 5 | `precarga_beneficios.blade.php` | `precarga_beneficios.js` + `utils/gestorPrecarga.js` | `#tabla-precarga-beneficios` | **Cliente + recarga GET** (`cargarPrecarga`) | 4 selects: `#filtro-tipo-persona-precarga`, `#filtro-beneficio-precarga`, `#filtro-departamento-precarga`, `#filtro-dependencia-precarga` (default `'todos'`) |
| 6 | `precarga_vacaciones.blade.php` | `precarga_vacaciones.js` + `utils/gestorPrecarga.js` | `#tabla-precarga-vacaciones` | **Cliente + recarga GET** (`cargarPrecarga`) | Buscador nativo DataTables + paginación |
| 7 | `tabla_maestra.blade.php` | `catalogo.js` | `#tabla-catalogo` | **Cliente + recarga GET** (`cargarCatalogo`) | 3 selects condicionales por pestaña: `#filtro-catalogo-estado`, `#filtro-catalogo-municipio`, `#filtro-catalogo-activo` (default `'todos'`) |
| 8 | `registro_asistencia.blade.php` | `registro_asistencia.js` | `#tabla-asistencia` | **Cliente + recarga GET** (`cargarAsistencias`) | 1 fecha con `calendario.js`: `#filtro-fecha-asistencia` (`ctrlFiltroFecha.limpiar()`) |
| 9 | `registro_ausencia.blade.php` | `registro_ausencia.js` | `#tabla-ausencias` | **Cliente** (`draw`) | Grupo segmentado `.btn-filtro-ausencia` (`Todos` / `Permiso` / `Reposo`) + búsqueda DataTables |
| 10 | `registro_vacaciones.blade.php` | `registro_vacaciones.js` | `#tabla-vacaciones` | **Cliente** (`draw`) | 1 select: `#filtro-estatus-vacaciones` (default `'todos'`) + búsqueda DataTables |
| 11 | `detalles_vacaciones.blade.php` | `detalles_vacaciones.js` | `#tabla-detalles-vacaciones` | **Cliente** (`draw`) | 1 select (`#filtro-anio-vacaciones`, default `'todos'`) + 2 inputs texto (`#filtro-cedula-vacaciones`, `#filtro-nombre-vacaciones`) |
| 12 | `usuarios.blade.php` | `usuarios.js` | `#tabla-usuarios` | **Cliente** (`draw`) | 1 input búsqueda (`#buscar-usuarios`) + grupo segmentado `.btn-filtro-usuario` (`Todos` / `Activos` / `Desactivados`) |
| 13 | `roles_permisos.blade.php` | `roles_permisos.js` | `#tabla-roles` | **Cliente** (`draw`) | Buscador nativo DataTables + paginación |

---

## FASE 1: Auditoría y Preparación de Sincronización Silenciosa de Selects

> **Hallazgo crítico de arquitectura:** En `resources/js/components/select/selectPersonalizado.js` (L363–372), la interfaz visual del select personalizado se actualiza al recibir el evento nativo `change`. Si al restablecer se disparara `change`, cada `<select>` ejecutaría su listener de filtrado provocando **peticiones AJAX duplicadas**. Por ello se agrega un evento dedicado `atlas:sync-select` que sincroniza solo el aspecto visual sin disparar `change` ni alterar las `<option>`.

- [ ] **1.1** Abrir `resources/js/components/select/selectPersonalizado.js` y localizar `selectNativo.addEventListener('change', ...)` (L363–372).
- [ ] **1.2** Extraer la lógica de sincronización visual a una función flecha local documentada `sincronizarDesdeSelectNativo = () => { ... }` dentro de `vincularSelectIndividual`:
  - Leer `const opcionSeleccionada = selectNativo.options[selectNativo.selectedIndex];`.
  - Si no existe `opcionSeleccionada`, llamar `actualizarInterfaz('', '')`.
  - Si existe, llamar `actualizarInterfaz(opcionSeleccionada.value, opcionSeleccionada.value ? opcionSeleccionada.text : '', opcionSeleccionada.dataset.sublabel || '', opcionSeleccionada.dataset.icon || '')`.
  - Si existe `campoBusqueda`, limpiar `campoBusqueda.value = ''` y si no es remoto invocar `filtrarElementosLocales(menuDesplegable, '')`.
- [ ] **1.3** Conectar tanto `selectNativo.addEventListener('change', sincronizarDesdeSelectNativo)` como `selectNativo.addEventListener('atlas:sync-select', sincronizarDesdeSelectNativo)`.
- [ ] **1.4** Verificar que `sincronizarDesdeSelectNativo` **nunca** modifique `selectNativo.innerHTML` ni borre nodos `<option>`.

---

## FASE 2: Componente Visual Reutilizable y Utilidad Global JS (`vincularResetTabla`)

### 2.1 Componente Blade reutilizable `boton_reset_filtros.blade.php`

- [ ] **2.1.1** Crear `resources/views/components/boton_reset_filtros.blade.php` con comentario Blade explicando sus parámetros (`id`, `texto`, `titulo`, `claseExtra`):
  ```blade
  {{--
      Componente: Botón reutilizable para limpiar filtros y restablecer tablas DataTables.
      Parámetros:
      - id (string, requerido): ID único del botón en el DOM (ej. 'btn-reset-filtros-empleados').
      - texto (string, opcional): Etiqueta visible (default: 'Limpiar filtros').
      - titulo (string, opcional): Atributo title accesible (default: 'Restablecer filtros y paginación de la tabla').
      - claseExtra (string, opcional): Clases utilitarias adicionales de alineación/layout.
  --}}
  <button
      type="button"
      id="{{ $id }}"
      title="{{ $titulo ?? 'Restablecer filtros y paginación de la tabla' }}"
      class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-slate-200 px-4 py-2.5 text-sm font-medium text-zinc-900 shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-slate-300 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer whitespace-nowrap {{ $claseExtra ?? '' }}"
  >
      <i data-lucide="rotate-ccw" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
      <span>{{ $texto ?? 'Limpiar filtros' }}</span>
  </button>
  ```
- [ ] **2.1.2** Verificar que el componente cumpla la estética Tailwind Flux (botón sólido `bg-slate-200`, texto `text-zinc-900`, sombra exacta `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`, responsivo `w-full sm:w-auto`, `transition-all`, `focus:ring-2`, icono `rotate-ccw`).

### 2.2 Utilidad global `vincularResetTabla` en `resources/js/utils/filtrosTabla.js`

- [ ] **2.2.1** Abrir `resources/js/utils/filtrosTabla.js` y agregar la función auxiliar documentada `restablecerElementoFiltro = (elementoFiltro) => { ... }`:
  - Si `!elementoFiltro`, retornar sin hacer nada.
  - **Caso 1 — Controlador personalizado con método `.limpiar()`** (ej. `ctrlFiltroFecha` de `inicializarCampoFechaDobleFormato` / `calendario.js`): invocar `elementoFiltro.limpiar()` (que limpia `.value = ''`, `inputIso.value = ''` y `cal.clear(false)` sin destruir el calendario ni perder el `placeholder`).
  - **Caso 2 — `<select>` (`elementoFiltro instanceof HTMLSelectElement`):**
    - Comprobar si existe una `<option>` con `value === 'todos'` usando `Array.from(elementoFiltro.options).some((opcionElemento) => opcionElemento.value === 'todos')`.
    - Si existe `'todos'`, asignar `elementoFiltro.value = 'todos'`; en caso contrario asignar `elementoFiltro.selectedIndex = 0` (conservando **intactas** todas las `<option>`).
    - Despachar únicamente `elementoFiltro.dispatchEvent(new CustomEvent('atlas:sync-select'))` para sincronizar el componente visual sin disparar `change` ni peticiones AJAX duplicadas.
  - **Caso 3 — `<input>` o `<textarea>` (`elementoFiltro instanceof HTMLInputElement || elementoFiltro instanceof HTMLTextAreaElement`):**
    - Asignar `elementoFiltro.value = ''` (conservando intactos `placeholder` y listeners).
- [ ] **2.2.2** Agregar y exportar en `resources/js/utils/filtrosTabla.js` la función flecha global documentada:
  ```js
  export const vincularResetTabla = ({
    botonReset,
    elementosFiltro = [],
    instanciaTabla = null,
    callbackExtra = null,
    recargarRemoto = false,
  } = {}) => { ... };
  ```
  - Resolver el botón si se pasó string CSS o elemento DOM (`const elementoBoton = typeof botonReset === 'string' ? document.querySelector(botonReset) : botonReset;`). Si no existe, retornar.
  - Al hacer clic en `elementoBoton`:
    1. Recorrer `elementosFiltro` con `.forEach((elementoFiltro) => restablecerElementoFiltro(elementoFiltro))`.
    2. Resolver la instancia DataTables real aceptando:
       - Función getter (`typeof instanciaTabla === 'function' ? instanciaTabla() : instanciaTabla`),
       - Wrapper `GestorDataTable` (si tiene `.obtenerInstancia()`, llamar `.obtenerInstancia()`),
       - O instancia directa de DataTables.
    3. Si existe `tablaDt`:
       - Limpiar búsqueda global y por columnas: `tablaDt.search('').columns().search('')`.
       - Limpiar también visualmente el input `.dt-search input` si existe en el contenedor `.dt-container`.
       - Si `typeof callbackExtra === 'function'`, ejecutarlo **antes o en lugar** de la recarga cuando `recargarRemoto === true` (para vistas cuya recarga se hace mediante `Solicitud.get(...)` como asistencia, precargas o catálogo).
       - Si `recargarRemoto` es `false`:
         - Detectar si usa AJAX server-side (`typeof tablaDt.ajax?.url === 'function' && tablaDt.settings?.()?.[0]?.ajax`): ejecutar **una sola llamada** `tablaDt.ajax.reload(null, true)` (vuelve a página 1 con los filtros ya limpios).
         - En caso contrario (datos en cliente): ejecutar `tablaDt.page('first').draw(false)`.
    4. Si `recargarRemoto === false` y existe `callbackExtra`, ejecutar `callbackExtra()` al finalizar.
- [ ] **2.2.3** Verificar con `node --input-type=module --check` que `selectPersonalizado.js` y `filtrosTabla.js` tienen sintaxis ES module válida y cero parámetros de una sola letra.

---

## FASE 3: Integración en Todas las Vistas con Tablas (13 Vistas)

### 3.1 `registros_empleados.blade.php` + `registros_empleados.js` (AJAX Server-Side)
- [ ] **3.1.1** En `resources/views/registros_empleados.blade.php` (L101–190), añadir el botón `@component('components.boton_reset_filtros', ['id' => 'btn-reset-filtros-empleados']) @endcomponent` junto a los 7 selects dentro de la barra de filtros del cuerpo de la tabla (por ejemplo en una fila superior/alineada a la derecha o columna final del grid de filtros, sin tocar `<header>` ni la columna de nombre).
- [ ] **3.1.2** En `resources/js/registros_empleados.js`, importar `vincularResetTabla` desde `/js/utils/filtrosTabla.js` y llamarlo tras crear `tabla`:
  - `botonReset: '#btn-reset-filtros-empleados'`
  - `elementosFiltro: [filtroCargo, filtroEstatus, filtroDependencia, filtroDepartamento, filtroNivelAcademico, filtroCarrera, filtroActivo]`
  - `instanciaTabla: tabla`

### 3.2 `registros_familiares.blade.php` + `registros_familiares.js` (AJAX Server-Side)
- [ ] **3.2.1** En `resources/views/registros_familiares.blade.php` (L86–157), añadir `@component('components.boton_reset_filtros', ['id' => 'btn-reset-filtros-familiares']) @endcomponent` junto a los 5 selects dentro del contenedor de filtros de la tabla.
- [ ] **3.2.2** En `resources/js/registros_familiares.js`, importar `vincularResetTabla` y vincular:
  - `botonReset: '#btn-reset-filtros-familiares'`
  - `elementosFiltro: [filtroEmpleado, filtroParentesco, filtroGenero, filtroEdad, filtroDiscapacidad]`
  - `instanciaTabla: tabla`

### 3.3 `registro_beneficios.blade.php` + `registro_beneficios.js` (AJAX Server-Side)
- [ ] **3.3.1** En `resources/views/registro_beneficios.blade.php` (L289–305), añadir `@component('components.boton_reset_filtros', ['id' => 'btn-reset-filtros-beneficios']) @endcomponent` en el mismo contenedor flex/grid que `#filtro-estatus-beneficio`.
- [ ] **3.3.2** En `resources/js/registro_beneficios.js`, importar `vincularResetTabla` y vincular:
  - `botonReset: '#btn-reset-filtros-beneficios'`
  - `elementosFiltro: [filtroEstatus]`
  - `instanciaTabla: tabla`

### 3.4 `ficha_tecnica.blade.php` + `ficha_tecnica.js` (AJAX Server-Side)
- [ ] **3.4.1** En `resources/views/ficha_tecnica.blade.php` (antes de `<table id="tabla-ficha-tecnica">`), añadir barra compacta `<div class="flex justify-end mb-4">` con `@component('components.boton_reset_filtros', ['id' => 'btn-reset-filtros-ficha-tecnica', 'texto' => 'Restablecer tabla']) @endcomponent`.
- [ ] **3.4.2** En `resources/js/ficha_tecnica.js`, importar `vincularResetTabla` desde `/js/utils/filtrosTabla.js` y vincular `botonReset: '#btn-reset-filtros-ficha-tecnica'`, `elementosFiltro: []`, `instanciaTabla: tabla`.

### 3.5 `precarga_beneficios.blade.php` & `precarga_vacaciones.blade.php` + `utils/gestorPrecarga.js`
- [ ] **3.5.1** En `resources/js/utils/gestorPrecarga.js`, importar `vincularResetTabla` desde `/js/utils/filtrosTabla.js` y soportar las opciones `idBtnReset` y `obtenerElementosFiltroReset` (función que devuelve el arreglo de elementos DOM de filtros):
  - Cuando `config.idBtnReset` esté definido, llamar `vincularResetTabla({ botonReset: '#' + config.idBtnReset, elementosFiltro: config.obtenerElementosFiltroReset?.() || [], instanciaTabla: tabla, recargarRemoto: true, callbackExtra: () => cargarPrecarga() })`.
- [ ] **3.5.2** En `resources/views/precarga_beneficios.blade.php`, añadir `@component('components.boton_reset_filtros', ['id' => 'btn-reset-filtros-precarga-beneficios']) @endcomponent` junto al grid de los 4 filtros (`tipo_persona`, `beneficio_id`, `departamento_id`, `dependencia_id`).
- [ ] **3.5.3** En `resources/js/precarga_beneficios.js`, pasar `idBtnReset: 'btn-reset-filtros-precarga-beneficios'` y `obtenerElementosFiltroReset: () => [filtroTipoPersona, filtroBeneficio, filtroDepartamento, filtroDependencia]` a `inicializarGestorPrecarga(...)`.
- [ ] **3.5.4** En `resources/views/precarga_vacaciones.blade.php` (antes de `<table id="tabla-precarga-vacaciones">`), añadir `<div class="flex justify-end mb-4">` con `@component('components.boton_reset_filtros', ['id' => 'btn-reset-filtros-precarga-vacaciones', 'texto' => 'Restablecer tabla']) @endcomponent`.
- [ ] **3.5.5** En `resources/js/precarga_vacaciones.js`, pasar `idBtnReset: 'btn-reset-filtros-precarga-vacaciones'` a `inicializarGestorPrecarga(...)`.

### 3.6 `tabla_maestra.blade.php` + `catalogo.js` (Cliente + recarga GET por pestaña)
- [ ] **3.6.1** En `resources/views/tabla_maestra.blade.php` (dentro de `#envoltura-tabla-catalogo`, junto a `#filtros-tabla-catalogo` y antes de `#tabla-catalogo`), añadir `@component('components.boton_reset_filtros', ['id' => 'btn-reset-filtros-catalogo']) @endcomponent` en una barra visible para todas las pestañas.
- [ ] **3.6.2** En `resources/js/catalogo.js`, importar `vincularResetTabla` y vincular:
  - `botonReset: '#btn-reset-filtros-catalogo'`
  - `elementosFiltro: [filtroEstado, filtroMunicipio, filtroActivo]`
  - `instanciaTabla: () => tablaActual`
  - `recargarRemoto: true`
  - `callbackExtra: () => cargarCatalogo(catalogoActivo)` (si `catalogoActivo === 'parroquias'`, reiniciar también las opciones de municipio a `'todos'` sin destruir el select).

### 3.7 `registro_asistencia.blade.php` + `registro_asistencia.js` (Cliente + recarga GET + `calendario.js`)
- [ ] **3.7.1** En `resources/views/registro_asistencia.blade.php`, añadir `@component('components.boton_reset_filtros', ['id' => 'btn-reset-filtros-asistencia']) @endcomponent` junto al input `#filtro-fecha-asistencia` dentro del contenedor de filtros de la tabla.
- [ ] **3.7.2** En `resources/js/registro_asistencia.js`, importar `vincularResetTabla` y vincular:
  - `botonReset: '#btn-reset-filtros-asistencia'`
  - `elementosFiltro: [ctrlFiltroFecha]` *(usa `.limpiar()` nativo de `inicializarCampoFechaDobleFormato`, limpiando fecha y manteniendo `placeholder`)*
  - `instanciaTabla: tabla`
  - `recargarRemoto: true`
  - `callbackExtra: () => cargarAsistencias()`

### 3.8 `registro_ausencia.blade.php` + `registro_ausencia.js` (Cliente `draw` + botones segmentados)
- [ ] **3.8.1** En `resources/views/registro_ausencia.blade.php`, añadir `@component('components.boton_reset_filtros', ['id' => 'btn-reset-filtros-ausencias']) @endcomponent` dentro del contenedor `flex flex-wrap items-center justify-between gap-2.5 mb-4` junto a `.btn-filtro-ausencia`.
- [ ] **3.8.2** En `resources/js/registro_ausencia.js`, importar `vincularResetTabla` y vincular:
  - `botonReset: '#btn-reset-filtros-ausencias'`
  - `elementosFiltro: []`
  - `instanciaTabla: tabla`
  - `callbackExtra`: restablecer `filtroTipoActual = 'todos'` y marcar visualmente activo el botón `[data-filtro-tipo="todos"]` en `.btn-filtro-ausencia`.

### 3.9 `registro_vacaciones.blade.php` + `registro_vacaciones.js` (Cliente `draw`)
- [ ] **3.9.1** En `resources/views/registro_vacaciones.blade.php`, añadir `@component('components.boton_reset_filtros', ['id' => 'btn-reset-filtros-vacaciones']) @endcomponent` junto a `#filtro-estatus-vacaciones` dentro del contenedor de filtros de la tabla.
- [ ] **3.9.2** En `resources/js/registro_vacaciones.js`, importar `vincularResetTabla` y vincular:
  - `botonReset: '#btn-reset-filtros-vacaciones'`
  - `elementosFiltro: [filtroEstatus]`
  - `instanciaTabla: tabla`

### 3.10 `detalles_vacaciones.blade.php` + `detalles_vacaciones.js` (Cliente `draw`)
- [ ] **3.10.1** En `resources/views/detalles_vacaciones.blade.php` (L103–136), ajustar el contenedor de filtros (`#filtro-anio-vacaciones`, `#filtro-cedula-vacaciones`, `#filtro-nombre-vacaciones`) para incluir `@component('components.boton_reset_filtros', ['id' => 'btn-reset-filtros-detalles-vacaciones']) @endcomponent` alineado a la base (`items-end`).
- [ ] **3.10.2** En `resources/js/detalles_vacaciones.js`, importar `vincularResetTabla` y vincular:
  - `botonReset: '#btn-reset-filtros-detalles-vacaciones'`
  - `elementosFiltro: [filtroAnio, filtroCedula, filtroNombre]`
  - `instanciaTabla: tabla`

### 3.11 `usuarios.blade.php` + `usuarios.js` (Cliente `draw` + input + botones segmentados)
- [ ] **3.11.1** En `resources/views/usuarios.blade.php`, añadir `@component('components.boton_reset_filtros', ['id' => 'btn-reset-filtros-usuarios']) @endcomponent` dentro del contenedor de filtros junto a `#buscar-usuarios` y `.btn-filtro-usuario`.
- [ ] **3.11.2** En `resources/js/usuarios.js`, importar `vincularResetTabla` y vincular:
  - `botonReset: '#btn-reset-filtros-usuarios'`
  - `elementosFiltro: [inputBuscar]`
  - `instanciaTabla: tabla`
  - `callbackExtra`: restablecer `filtroEstadoActual = 'todos'` y marcar visualmente activo el botón `[data-filtro-estado="todos"]` en `.btn-filtro-usuario`.

### 3.12 `roles_permisos.blade.php` + `roles_permisos.js` (Cliente `draw`)
- [ ] **3.12.1** En `resources/views/roles_permisos.blade.php` (antes de `<table id="tabla-roles">`), añadir `<div class="flex justify-end mb-4">` con `@component('components.boton_reset_filtros', ['id' => 'btn-reset-filtros-roles', 'texto' => 'Restablecer tabla']) @endcomponent`.
- [ ] **3.12.2** En `resources/js/roles_permisos.js`, importar `vincularResetTabla` desde `/js/utils/filtrosTabla.js` y vincular `botonReset: '#btn-reset-filtros-roles'`, `elementosFiltro: []`, `instanciaTabla: tabla`.

---

## FASE 4: Verificación Funcional y de Calidad

- [ ] **4.1** Validar sintaxis ES module (`node --input-type=module --check`) en `selectPersonalizado.js`, `filtrosTabla.js`, `gestorPrecarga.js` y los 12 archivos JS de vista modificados.
- [ ] **4.2** Confirmar mediante `git status` que **no se modificó** `app/config/`, archivos compilados de Tailwind CSS ni se crearon tests o migraciones.
- [ ] **4.3** Confirmar que ningún archivo contiene parámetros o variables de bucles de una sola letra (`(e)`, `(i)`, `(v)`, `(el)`) y que todas las funciones nuevas tienen comentarios breves en español.
- [ ] **4.4** Probar en navegador cada una de las 13 vistas con DataTables:
  - Aplicar combinaciones de filtros (`<select>`, `<input>`, fecha con `calendario.js`, botones segmentados), escribir texto en el buscador de DataTables y avanzar a la página 2+.
  - Pulsar el botón **"Limpiar filtros"** / **"Restablecer tabla"** y verificar:
    1. Todos los `<select>` conservan **todas sus `<option>`** cargadas de BD y regresan visual y lógicamente a su opción por defecto (`'todos'` o índice `0`).
    2. Todos los `<input>` (texto, búsqueda y `calendario.js`) limpian su valor manteniendo su `placeholder` intacto y siguen respondiendo a nuevas selecciones.
    3. La tabla regresa a la **página 1** con todos los registros iniciales **sin recargar la página completa**.
    4. En DevTools → **Network**, se dispara **como máximo 1 sola petición** de recarga por clic (cero peticiones duplicadas).
    5. En DevTools → **Console**, existen **0 errores ni advertencias**.

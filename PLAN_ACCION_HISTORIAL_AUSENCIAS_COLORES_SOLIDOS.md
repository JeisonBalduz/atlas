# Plan de Acción Técnico — Historial en Detalles de Ausencias y Estandarización Global de Colores Sólidos

> **Modo de elaboración:** Auditoría de solo lectura sobre todas las vistas `.blade.php` y archivos `.js` del proyecto.  
> **Ejecutor destino:** Hydrogen (ejecución secuencial tarea por tarea, respetando dependencias).  
> **Alcance:** Exclusivamente los 3 requerimientos solicitados, en orden estricto. Sin pruebas automatizadas ni refactors fuera de alcance.

---

## Paleta Institucional de Colores Sólidos (Referencia Única para Todo el Plan)

Basada directamente en los tokens sólidos ya existentes en `resources/js/components/variantes.js` (`VARIANTES_BOTON_ACCION`, líneas 41–49) y `resources/views/components/boton.blade.php` (línea 25):

| Variante | Clases anteriores (pastel) | Clases sólidas estándar (alto contraste) |
|---|---|---|
| `green` | `bg-green-50 border border-green-200 text-green-800` | `bg-green-600 border border-green-600 text-white` |
| `red` | `bg-red-50 border border-red-200 text-red-800` | `bg-red-600 border border-red-600 text-white` |
| `yellow` | `bg-yellow-50 border border-yellow-200 text-yellow-800` | `bg-yellow-400 border border-yellow-400 text-zinc-900` |
| `sky` | `bg-sky-50 border border-sky-200 text-sky-800` | `bg-sky-600 border border-sky-600 text-white` |
| `marca` | `bg-marca-50 border border-marca-200 text-marca-800` | `bg-marca border border-marca text-white` |
| `neutro` | `bg-slate-50 border border-slate-200 text-zinc-800` | `bg-zinc-700 border border-zinc-700 text-white` |

> **Nota arquitectónica verificada:** `ESTILOS_BADGE` en `resources/js/components/variantes.js` controla centralmente **todas** las llamadas a `crearBadge()` y `crearBadgeEstatus()` en el proyecto, y `resources/views/components/badge_estatus.blade.php` controla **todos** los badges de estatus renderizados en Blade.

---

## REQUERIMIENTO 1 — Ajustes de `"Historial"` en `detalles_ausencias.blade.php` y su JS asociado

### Tarea 1.1: Agregar el modal de historial en `resources/views/detalles_ausencias.blade.php`
- **Archivo exacto:** `resources/views/detalles_ausencias.blade.php`
- **Bloques / Líneas afectadas:** Cierre de `@section('contenido')` (líneas 239–241).
- **Componentes existentes reutilizados:** `resources/views/components/modal_detalle.blade.php` (mismo componente usado en `resources/views/registro_ausencia.blade.php` líneas 508–513).
- **Dependencias:** Ninguna.
- **Cambios exactos paso a paso:**
  1. Antes de `@endsection` (después de `</div>` en línea 240), agregar el componente `@component('components.modal_detalle', [...])`:
     ```blade
     @component('components.modal_detalle', [
         'id' => 'modal-historial-ausencia-detalle',
         'titulo' => 'Historial',
         'subtitulo' => 'Trazabilidad cronológica completa del permiso o reposo seleccionado.',
         'tamano' => 'lg',
         'textoCancelar' => 'Cerrar',
     ])
         <div id="contenido-modal-historial-ausencia" class="space-y-3"></div>
     @endcomponent
     ```

---

### Tarea 1.2: Cambiar encabezado a `"Historial"` y reemplazar `"Ver trazabilidad (N)"` por botón negro `"Historial"` en `resources/js/templates/tabla_detalles_ausencias.js`
- **Archivo exacto:** `resources/js/templates/tabla_detalles_ausencias.js`
- **Bloques / Líneas afectadas:**
  - Imports (líneas 1–9).
  - `renderSubtablaHistorialAusencias()` (líneas 88–127): específicamente `historialEventos` (líneas 98–100) y la columna `{ etiqueta: 'Historial y Prórrogas' }` (línea 122).
- **Componentes existentes reutilizados:** `crearBotonAccion` de `/js/components/botones/crearBotonAccion.js` (variante `'zinc'` → `bg-zinc-900 hover:bg-zinc-800 text-white focus:ring-zinc-900`, estándar oficial de botones negros del proyecto).
- **Dependencias:** Ninguna.
- **Cambios exactos paso a paso:**
  1. Importar `crearBotonAccion` desde `'/js/components/botones/crearBotonAccion.js'` y eliminar el import no usado de `renderHistorialAusencia` (se moverá a `detalles_ausencias.js` donde se renderiza dentro del modal).
  2. En la línea 122, cambiar `{ etiqueta: 'Historial y Prórrogas' }` por `{ etiqueta: 'Historial', clase: 'text-center' }`.
  3. Reemplazar líneas 98–100 (`<details><summary>Ver trazabilidad (...)</summary>...</details>`) por un botón negro estándar con texto exacto `"Historial"` que identifique la ausencia mediante `data-accion="ver-historial-ausencia"` y `data-id="${Number(ausenciaItem.ausencia_id ?? 0)}"`:
     ```js
     const tieneHistorial = Array.isArray(ausenciaItem.historial) && ausenciaItem.historial.length > 0;
     const historialEventos = tieneHistorial
       ? crearBotonAccion({
           accion: 'ver-historial-ausencia',
           id: String(ausenciaItem.ausencia_id ?? ''),
           etiqueta: 'Historial',
           icono: 'history',
           variante: 'zinc',
           titulo: 'Ver historial completo',
         })
       : '<span class="text-xs text-zinc-400">Sin eventos</span>';
     ```
     *(Si se prefiere mostrar el botón siempre habilitado incluso cuando `historial` venga vacío para abrir el modal con el mensaje estándar `'Sin eventos registrados en historial.'`, renderizar `crearBotonAccion` directamente con `data-id="${Number(ausenciaItem.ausencia_id ?? 0)}"` y dejar el fallback en `renderHistorialAusencia`).*

---

### Tarea 1.3: Conectar la apertura del modal con el historial completo en `resources/js/detalles_ausencias.js`
- **Archivo exacto:** `resources/js/detalles_ausencias.js`
- **Bloques / Líneas afectadas:**
  - Imports (líneas 1–12).
  - `cargarDetallesAusencias()` (líneas 99–112) y delegación de eventos sobre `#tabla-detalles-ausencias`.
- **Componentes existentes reutilizados:**
  - `Modal` de `'/js/components/modal/Modal.js'`.
  - `renderHistorialAusencia` de `'/js/components/ausencias/renderHistorialAusencia.js'` (ya renderiza todos los eventos de `ausenciaItem.historial` con badges, fechas, observaciones y enlaces a documentos adjuntos).
- **Dependencias:** Tareas 1.1 y 1.2.
- **Cambios exactos paso a paso:**
  1. Importar `renderHistorialAusencia` desde `'/js/components/ausencias/renderHistorialAusencia.js'` y `Modal` desde `'/js/components/modal/Modal.js'`.
  2. Instanciar `const modalHistorial = new Modal('#modal-historial-ausencia-detalle');` y mantener un `Map` en memoria (`const mapaAusenciasPorId = new Map();`) actualizado dentro de `cargarDetallesAusencias()` recorriendo cada empleado y sus `registros`:
     ```js
     mapaAusenciasPorId.clear();
     listaEmpleados.forEach((emp) => {
       (Array.isArray(emp.registros) ? emp.registros : []).forEach((reg) => {
         if (reg?.ausencia_id) {
           mapaAusenciasPorId.set(String(reg.ausencia_id), {
             empleado: emp.nombre_completo || 'Trabajador',
             cedula: emp.cedula || '',
             ausencia: reg,
           });
         }
       });
     });
     ```
  3. Registrar un listener delegado de `click` en `document.getElementById('tabla-detalles-ausencias')` que capture `evento.target.closest('button[data-accion="ver-historial-ausencia"]')`:
     - Leer `const ausenciaId = boton.dataset.id;`.
     - Buscar en `mapaAusenciasPorId.get(ausenciaId)`.
     - Renderizar el contenido con `renderHistorialAusencia(entry.ausencia.historial || [], { tipoTexto: entry.ausencia.tipo_texto || 'Permiso' })`.
     - Abrir el modal con `modalHistorial.abrir({ titulo: \`Historial · ${entry.ausencia.tipo_texto || 'Ausencia'}\`, subtitulo: \`${entry.empleado}${entry.cedula ? ' · ' + entry.cedula : ''} · ${entry.ausencia.tipo_catalogo || ''}\`, contenidoHtml })`.
     - Llamar `window.lucide?.createIcons()` para renderizar los iconos dentro del modal.

---

## REQUERIMIENTO 2 — Colores Sólidos en `detalles_ausencias.blade.php` y su JS

### Tarea 2.1: Actualizar la definición central de badges sólidos (`ESTILOS_BADGE` y `badge_estatus.blade.php`)
> **Impacto directo en Requerimiento 2 y base del Requerimiento 3:** En `tabla_detalles_ausencias.js`, las columnas **Permisos** (L49, `crearBadge(..., 'sky')`), **Reposos** (L55, `crearBadge(..., 'yellow')`), **Por Familiar** (L64, `crearBadge(..., 'green')`) y todos los badges dentro de **Ausencias registradas** (L95 `'yellow'`, L96 `'neutro'`, L103 `'sky'`/`'yellow'`) usan `crearBadge()`. Al migrar `ESTILOS_BADGE` a colores sólidos, todos pasan automáticamente a colores sólidos de alto contraste.

- **Archivos exactos:**
  - `resources/js/components/variantes.js`
  - `resources/views/components/badge_estatus.blade.php`
- **Bloques / Líneas afectadas:**
  - `resources/js/components/variantes.js`: `ESTILOS_BADGE` (líneas 5–12).
  - `resources/views/components/badge_estatus.blade.php`: `$clasesVariante` (líneas 27–34).
- **Dependencias:** Ninguna.
- **Cambios exactos paso a paso:**
  1. En `resources/js/components/variantes.js` líneas 5–12, reemplazar `ESTILOS_BADGE` por:
     ```js
     export const ESTILOS_BADGE = {
       green: 'bg-green-600 border border-green-600 text-white font-semibold',
       red: 'bg-red-600 border border-red-600 text-white font-semibold',
       yellow: 'bg-yellow-400 border border-yellow-400 text-zinc-900 font-semibold',
       sky: 'bg-sky-600 border border-sky-600 text-white font-semibold',
       marca: 'bg-marca border border-marca text-white font-semibold',
       neutro: 'bg-zinc-700 border border-zinc-700 text-white font-semibold',
     };
     ```
  2. En `resources/views/components/badge_estatus.blade.php` líneas 27–34, reemplazar `$clasesVariante` con exactamente las mismas 6 variantes sólidas (`bg-green-600 ... text-white`, `bg-red-600 ... text-white`, `bg-yellow-400 ... text-zinc-900`, `bg-sky-600 ... text-white`, `bg-marca ... text-white`, `bg-zinc-700 ... text-white`) y fallback `'bg-zinc-700 border border-zinc-700 text-white font-semibold'`.

---

### Tarea 2.2: Verificar y ajustar el indicador de cero / contadores en `resources/js/templates/tabla_detalles_ausencias.js` y `resources/js/components/ausencias/renderHistorialAusencia.js`
- **Archivos exactos:**
  - `resources/js/templates/tabla_detalles_ausencias.js`
  - `resources/js/components/ausencias/renderHistorialAusencia.js`
- **Bloques / Líneas afectadas:**
  - `tabla_detalles_ausencias.js`: líneas 46–67 (`total_permisos`, `total_reposos`, `total_por_familiar`) y líneas 91–110 (`Ausencias registradas`).
  - `renderHistorialAusencia.js`: enlaces-pill de documento adjunto en líneas 55, 68 y 117 (`border-marca-200 bg-marca-50 text-marca-800 hover:bg-marca-100`).
- **Dependencias:** Tarea 2.1.
- **Cambios exactos paso a paso:**
  1. En `resources/js/templates/tabla_detalles_ausencias.js`, verificar que:
     - Columna **Permisos** (L49) use `crearBadge(\`${Number(valorCelda ?? 0)}\`, 'sky')` → ahora sólido `bg-sky-600 text-white`.
     - Columna **Reposos** (L55) use `crearBadge(\`${Number(valorCelda ?? 0)}\`, 'yellow')` → ahora sólido `bg-yellow-400 text-zinc-900`.
     - Subtabla **Ausencias registradas** (L95, L96, L103): `Por familiar` (`yellow` sólido), `Titular` (`neutro` sólido), `Permiso` (`sky` sólido), `Reposo` (`yellow` sólido).
  2. En `resources/js/components/ausencias/renderHistorialAusencia.js` líneas 55, 68 y 117, reemplazar las clases pastel de los enlaces-etiqueta de documento (`border border-marca-200 bg-marca-50 ... text-marca-800 ... hover:bg-marca-100`) por el color sólido institucional (`bg-marca text-white hover:bg-marca-700`).

---

## REQUERIMIENTO 3 — Estandarización Global de Colores Sólidos en TODAS las Vistas `.blade.php` y Archivos `.js`

> **Cobertura automática por Tarea 2.1:** Todas las tablas DataTables y subtablas que ya usan `crearBadge()` / `crearBadgeEstatus()` quedan estandarizadas automáticamente al completar la Tarea 2.1:
> - `tabla_asistencia.js`, `tabla_ausencias.js`, `tabla_beneficios.js`, `tabla_catalogo.js`, `tabla_detalles_ausencias.js`, `tabla_detalles_beneficios.js`, `tabla_detalles_vacaciones.js`, `tabla_empleados.js`, `tabla_familiares.js`, `tabla_ficha_tecnica.js`, `tabla_precarga_beneficios.js`, `tabla_precarga_vacaciones.js`, `tabla_roles.js`, `tabla_usuarios.js`, `tabla_vacaciones.js`, `archivos.js`, `detalles_vacaciones.js`, `inicio.js`, `registro_asistencia.js`, `registro_vacaciones.js`.
>
> Las siguientes tareas cubren **todos los badges, contadores y etiquetas con clases pastel escritas manualmente** detectados en la auditoría completa del proyecto, agrupados por módulo/vista.

---

### Tarea 3.1: Componentes UI compartidos (`crearDropdownAcciones.js` y `tarjeta_recaudo.blade.php`)
- **Archivos exactos:**
  - `resources/js/components/dropdown/crearDropdownAcciones.js`
  - `resources/views/components/tarjeta_recaudo.blade.php`
- **Bloques / Líneas afectadas:**
  - `crearDropdownAcciones.js`: `BADGE_ITEM_DROPDOWN` (líneas 10–17).
  - `tarjeta_recaudo.blade.php`: badges de estado del recaudo (líneas 19, 21 y 23).
- **Dependencias:** Tarea 2.1.
- **Cambios exactos paso a paso:**
  1. En `resources/js/components/dropdown/crearDropdownAcciones.js` líneas 10–17, reemplazar `BADGE_ITEM_DROPDOWN` (contadores numéricos dentro de ítems de menú) por colores sólidos:
     ```js
     const BADGE_ITEM_DROPDOWN = {
       marca: 'bg-marca text-white',
       zinc: 'bg-zinc-900 text-white',
       sky: 'bg-sky-600 text-white',
       green: 'bg-green-600 text-white',
       yellow: 'bg-yellow-400 text-zinc-900',
       red: 'bg-red-600 text-white',
     };
     ```
  2. En `resources/views/components/tarjeta_recaudo.blade.php`:
     - Línea 19 (`Vigente`): cambiar `border border-green-200 bg-green-100 ... text-green-800` por `bg-green-600 text-white`.
     - Línea 21 (`Obligatorio`): cambiar `border border-yellow-200 bg-yellow-100 ... text-yellow-900` por `bg-yellow-400 text-zinc-900`.
     - Línea 23 (`Opcional`): cambiar `border border-slate-300 bg-slate-200 ... text-zinc-800` por `bg-zinc-700 text-white`.

---

### Tarea 3.2: Módulo Beneficios (`registro_beneficios`, `precarga_beneficios`)
- **Archivos exactos:**
  - `resources/views/registro_beneficios.blade.php`
  - `resources/views/precarga_beneficios.blade.php`
  - `resources/js/precarga_beneficios.js`
- **Bloques / Líneas afectadas:**
  - `registro_beneficios.blade.php`: `#regla-clausula` (línea 136).
  - `precarga_beneficios.blade.php`: `#badge-estatus-precarga-beneficios` (línea 40) y `#precarga-regla-clausula` (línea 261).
  - `precarga_beneficios.js`: `actualizarBadgeEstatusPrecarga()` (líneas 84–91).
- **Dependencias:** Tarea 2.1.
- **Cambios exactos paso a paso:**
  1. En `resources/views/registro_beneficios.blade.php` línea 136 (`#regla-clausula`), reemplazar `bg-marca-50 border border-marca-200 ... text-marca` por `bg-marca text-white`.
  2. En `resources/views/precarga_beneficios.blade.php`:
     - Línea 40 (`#badge-estatus-precarga-beneficios`): reemplazar `'border-yellow-200 bg-yellow-50 text-yellow-800'` por `'border-yellow-400 bg-yellow-400 text-zinc-900'` y `'border-slate-200 bg-slate-50 text-zinc-700'` por `'border-zinc-700 bg-zinc-700 text-white'`.
     - Línea 261 (`#precarga-regla-clausula`): reemplazar `bg-marca-50 border border-marca-200 ... text-marca` por `bg-marca text-white`.
  3. En `resources/js/precarga_beneficios.js` líneas 88–90 (`actualizarBadgeEstatusPrecarga`), reemplazar:
     - `'... border-yellow-200 bg-yellow-50 text-yellow-800'` → `'... border-yellow-400 bg-yellow-400 text-zinc-900'`
     - `'... border-slate-200 bg-slate-50 text-zinc-700'` → `'... border-zinc-700 bg-zinc-700 text-white'`

---

### Tarea 3.3: Módulo Ausencias (`registro_ausencia.js`)
- **Archivo exacto:** `resources/js/registro_ausencia.js`
- **Bloques / Líneas afectadas:** Línea 148 (badge de límite máximo alcanzado `5/5`).
- **Dependencias:** Tarea 2.1.
- **Cambios exactos paso a paso:**
  1. En `resources/js/registro_ausencia.js` línea 148, reemplazar:
     `border border-red-200 bg-red-50 px-3 py-1 text-xs font-semibold text-red-800`
     por:
     `bg-red-600 px-3 py-1 text-xs font-semibold text-white`
     (o usar directamente `crearBadge('Límite máximo alcanzado (5/5)', 'red')`).

---

### Tarea 3.4: Módulo Documentos y Expedientes (`cargar_archivos.blade.php`, `editar_empleado.blade.php`, `gestorRecaudosDirectos.js`)
- **Archivos exactos:**
  - `resources/views/cargar_archivos.blade.php`
  - `resources/views/editar_empleado.blade.php`
  - `resources/js/components/recaudos/gestorRecaudosDirectos.js`
- **Bloques / Líneas afectadas:**
  - `cargar_archivos.blade.php`: badges contadores de recaudos en líneas 87, 90 y 93.
  - `editar_empleado.blade.php`: etiqueta informativa/badge en línea 531, badge de recaudos obligatorios en línea 665 y badge contador total en línea 671.
  - `gestorRecaudosDirectos.js`: `actualizarResumenRecaudos()` líneas 41–48.
- **Dependencias:** Tarea 2.1.
- **Cambios exactos paso a paso:**
  1. En `resources/views/cargar_archivos.blade.php`:
     - Línea 87 (`#badge-contador-obligatorios`): reemplazar `border border-yellow-200 bg-yellow-50 ... text-yellow-800` por `border border-yellow-400 bg-yellow-400 ... text-zinc-900`.
     - Línea 90 (contador cargados): reemplazar `border border-green-200 bg-green-50 ... text-green-800` por `border border-green-600 bg-green-600 ... text-white`.
     - Línea 93 (contador faltantes): reemplazar `border border-red-200 bg-red-50 ... text-red-800` por `border border-red-600 bg-red-600 ... text-white`.
  2. En `resources/js/components/recaudos/gestorRecaudosDirectos.js` líneas 41–48, actualizar los `classList.toggle` de `badgeObligatoriosEl` para que coincidan con las clases sólidas:
     ```js
     if (badgeObligatoriosEl) {
       badgeObligatoriosEl.classList.toggle('border-green-600', completos);
       badgeObligatoriosEl.classList.toggle('bg-green-600', completos);
       badgeObligatoriosEl.classList.toggle('text-white', completos);
       badgeObligatoriosEl.classList.toggle('border-yellow-400', !completos);
       badgeObligatoriosEl.classList.toggle('bg-yellow-400', !completos);
       badgeObligatoriosEl.classList.toggle('text-zinc-900', !completos);
     }
     ```
  3. En `resources/views/editar_empleado.blade.php`:
     - Línea 531: reemplazar `border border-sky-200 bg-sky-50 ... text-sky-800` por `bg-sky-600 ... text-white`.
     - Línea 665: reemplazar `'border-green-200 bg-green-50 text-green-800'` por `'border-green-600 bg-green-600 text-white'` y `'border-yellow-200 bg-yellow-50 text-yellow-900'` por `'border-yellow-400 bg-yellow-400 text-zinc-900'`.
     - Línea 671: reemplazar `bg-slate-100 ... text-zinc-700` por `bg-zinc-700 ... text-white`.

---

### Tarea 3.5: Módulo Inicio y Seguridad (`inicio.blade.php` y `layouts/permiso_acceso.blade.php`)
- **Archivos exactos:**
  - `resources/views/inicio.blade.php`
  - `resources/views/layouts/permiso_acceso.blade.php`
- **Bloques / Líneas afectadas:**
  - `inicio.blade.php`: etiqueta `nivel_academico` (línea 264).
  - `layouts/permiso_acceso.blade.php`: etiquetas de rol/permiso requerido (líneas 57 y 65).
- **Dependencias:** Tarea 2.1.
- **Cambios exactos paso a paso:**
  1. En `resources/views/inicio.blade.php` línea 264, reemplazar `border border-marca-200 bg-marca-50 px-2.5 py-0.5 text-xs font-semibold text-marca-800` por `bg-marca px-2.5 py-0.5 text-xs font-semibold text-white`.
  2. En `resources/views/layouts/permiso_acceso.blade.php`:
     - Línea 57: reemplazar `bg-zinc-100 text-zinc-600 border border-zinc-200` por `bg-zinc-700 text-white border border-zinc-700`.
     - Línea 65: reemplazar `bg-red-50 text-red-800 border border-red-200` por `bg-red-600 text-white border border-red-600`.

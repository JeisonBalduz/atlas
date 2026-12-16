import { escaparHtml } from '/js/utils/html.js';
import { animarFilasTabla } from '/js/utils/animaciones.js';

/**
 * Define la columna 0 estándar con botón chevron para expandir o contraer el historial hijo de cada fila.
 *
 * @returns {Object} Configuración de columna compatible con DataTables 3.1.5
 */
export const crearColumnaDespliegue = () => ({
  data: null,
  orderable: false,
  searchable: false,
  className: 'w-10 text-center align-middle',
  defaultContent: '',
  render: () => `
    <button
      type="button"
      data-accion="desplegar-fila"
      aria-expanded="false"
      title="Desplegar historial del trabajador"
      class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-zinc-700 hover:bg-slate-100 hover:text-zinc-900 transition-colors cursor-pointer"
    >
      <i data-lucide="chevron-down" data-chevron-despliegue class="h-4 w-4 transition-transform duration-200" aria-hidden="true"></i>
    </button>
  `,
});

/**
 * Vincula el evento de clic en la columna de despliegue sobre un `GestorDataTable` para mostrar/ocultar
 * sub-tablas hijas sin afectar paginación, búsqueda ni redibujado.
 *
 * @param {Object} configuracion
 * @param {import('/js/class/GestorDataTable.js').GestorDataTable} configuracion.tabla
 * @param {(datosFila: Object) => string} configuracion.renderSubtabla
 * @returns {void}
 */
export const vincularFilasDesplegables = ({ tabla, renderSubtabla } = {}) => {
  const tablaElemento = tabla?.tablaElemento;
  if (!tablaElemento || typeof renderSubtabla !== 'function') return;
  if (tablaElemento.dataset.filasDesplegablesVinculadas === '1') return;
  tablaElemento.dataset.filasDesplegablesVinculadas = '1';

  tablaElemento.addEventListener('click', (evento) => {
    const boton = evento.target.closest('button[data-accion="desplegar-fila"]');
    if (!boton) return;

    const filaTr = boton.closest('tr');
    const instancia = tabla.obtenerInstancia?.();
    if (!filaTr || !instancia) return;

    const filaDt = instancia.row(filaTr);
    if (!filaDt) return;

    const chevron = boton.querySelector('[data-chevron-despliegue]');
    if (filaDt.child.isShown()) {
      filaDt.child.hide();
      filaTr.classList.remove('bg-slate-50');
      boton.setAttribute('aria-expanded', 'false');
      chevron?.classList.remove('rotate-180');
      return;
    }

    const htmlSubtabla = renderSubtabla(filaDt.data() || {});
    filaDt.child(htmlSubtabla).show();
    filaTr.classList.add('bg-slate-50');
    boton.setAttribute('aria-expanded', 'true');
    chevron?.classList.add('rotate-180');

    const filaHija = filaTr.nextElementSibling;
    if (filaHija) {
      window.lucide?.createIcons({ root: filaHija });
      animarFilasTabla(filaHija);
    }
  });
};

/**
 * Construye el HTML estandarizado de una sub-tabla de historial dentro del patrón Bento Atlas.
 *
 * @param {Object} opciones
 * @param {string} [opciones.titulo='']
 * @param {string} [opciones.accionesHtml='']
 * @param {Array<{ etiqueta: string, clase?: string }>} [opciones.columnas=[]]
 * @param {Array<Array<string>>} [opciones.filas=[]]
 * @param {string} [opciones.mensajeVacio='Sin registros históricos disponibles.']
 * @returns {string}
 */
export const construirSubtablaHistorial = ({
  titulo = '',
  accionesHtml = '',
  columnas = [],
  filas = [],
  mensajeVacio = 'Sin registros históricos disponibles.',
} = {}) => {
  const cabeceraHtml =
    titulo || accionesHtml
      ? `
        <div class="flex flex-wrap items-center justify-between gap-2">
          ${titulo ? `<h5 class="text-xs font-semibold uppercase tracking-wider text-zinc-700">${escaparHtml(titulo)}</h5>` : '<span></span>'}
          ${accionesHtml || ''}
        </div>
      `
      : '';

  if (!Array.isArray(filas) || filas.length === 0) {
    return `
      <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
        ${cabeceraHtml}
        <p class="rounded-xl border border-dashed border-slate-300 bg-white px-4 py-4 text-center text-xs text-zinc-500">
          ${escaparHtml(mensajeVacio)}
        </p>
      </div>
    `;
  }

  const thsHtml = columnas
    .map(
      (col) =>
        `<th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500 ${col.clase || ''}">${escaparHtml(col.etiqueta || '')}</th>`
    )
    .join('');

  const rowsHtml = filas
    .map(
      (celdas) => `
        <tr class="hover:bg-slate-50 transition-colors">
          ${celdas.map((htmlCelda, indice) => `<td class="px-3 py-2.5 text-xs text-zinc-700 align-top ${columnas[indice]?.clase || ''}">${htmlCelda}</td>`).join('')}
        </tr>
      `
    )
    .join('');

  return `
    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
      ${cabeceraHtml}
      <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-left border-collapse">
          <thead class="border-b border-slate-200 bg-slate-50">
            <tr>${thsHtml}</tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            ${rowsHtml}
          </tbody>
        </table>
      </div>
    </div>
  `;
};

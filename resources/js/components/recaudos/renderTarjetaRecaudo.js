import { crearBadge } from '/js/components/badge/crearBadge.js';
import { escaparHtml } from '/js/utils/html.js';

/**
 * Clases Tailwind CSS v4 estándar para inputs de archivo (input blanco + botón negro),
 * alineadas con `components/file.blade.php` y las vistas de Editar Trabajador / Carga de Archivos.
 */
export const CLASES_INPUT_ARCHIVO_ESTANDAR =
  'w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-zinc-700 outline-none transition duration-200 focus:border-black focus:ring-2 focus:ring-black focus:ring-offset-2 file:mr-2.5 file:rounded-lg file:border-0 file:bg-zinc-900 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-white hover:file:bg-zinc-800 cursor-pointer';

/**
 * Renderiza de forma unificada una tarjeta de recaudo documental (empleado o familiar, creación o edición).
 *
 * @param {object} recaudo
 * @param {{
 *   prefijoId?: string,
 *   claseInput?: string,
 *   esEdicion?: boolean,
 *   mostrarBotonDirecto?: boolean,
 *   mensajeTitular?: string
 * }} [opciones]
 * @returns {string}
 */
export const renderTarjetaRecaudo = (recaudo, opciones = {}) => {
  const {
    prefijoId = 'doc-emp',
    claseInput = 'atlas-doc-input',
    esEdicion = true,
    mostrarBotonDirecto = false,
    mensajeTitular = 'Este documento se verifica directamente en el expediente del trabajador titular.',
  } = opciones;

  const tipoId = recaudo.tipo_documento_id;
  const cargado = esEdicion && Boolean(recaudo.cargado);
  const obligatorio = Boolean(recaudo.obligatorio);

  const bordeClase = cargado
    ? 'border-green-200 bg-green-50'
    : obligatorio
      ? 'border-yellow-200 bg-yellow-50'
      : 'border-slate-200 bg-slate-50';

  const badgeHtml = cargado
    ? crearBadge('Vigente', 'green')
    : crearBadge(obligatorio ? 'Obligatorio' : 'Opcional', obligatorio ? 'yellow' : 'neutro');

  const enlaceActual =
    cargado && recaudo.url_descarga
      ? `
        <div class="flex items-center justify-between gap-2 pt-1 text-xs">
          <span class="truncate text-zinc-700 font-medium" title="${escaparHtml(recaudo.nombre_original || '')}">${escaparHtml(recaudo.nombre_original || 'Archivo vigente')}</span>
          <a href="${escaparHtml(recaudo.url_descarga)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 font-semibold text-marca hover:underline whitespace-nowrap">
            <i data-lucide="external-link" class="h-3.5 w-3.5" aria-hidden="true"></i>
            <span>Ver</span>
          </a>
        </div>`
      : '';

  const etiquetaInput = cargado
    ? 'Actualizar archivo, el anterior pasa a No vigente'
    : 'Adjuntar archivo en formato PDF, JPG o PNG';

  const botonDirectoHtml = mostrarBotonDirecto
    ? `
      <button type="button"
        data-subir-documento-directo="${tipoId}"
        class="hidden w-full items-center justify-center gap-1.5 rounded-lg bg-marca px-3 py-1.5 text-xs font-semibold text-white transition-all hover:bg-marca-700 cursor-pointer">
        <i data-lucide="upload-cloud" class="h-3.5 w-3.5" aria-hidden="true"></i>
        <span>${cargado ? 'Actualizar vigencia ahora' : 'Cargar documento ahora'}</span>
      </button>`
    : '';

  const controlHtml = recaudo.es_titular
    ? `<p class="rounded-lg bg-sky-50 px-3 py-2 text-xs text-sky-800">${escaparHtml(mensajeTitular)}</p>`
    : `
      <div class="space-y-2">
        <div>
          <label for="${prefijoId}-${tipoId}" class="block text-[11px] font-medium text-zinc-600 mb-1">${etiquetaInput}</label>
          <input id="${prefijoId}-${tipoId}"
            name="documentos[${tipoId}]"
            data-tipo-documento="${tipoId}"
            type="file"
            accept=".pdf,.jpg,.jpeg,.png,.webp"
            class="${claseInput} ${CLASES_INPUT_ARCHIVO_ESTANDAR}" />
        </div>
        ${botonDirectoHtml}
      </div>`;

  return `
    <article data-recaudo-card data-tipo-documento-id="${tipoId}" class="rounded-2xl border ${bordeClase} p-4 flex flex-col justify-between gap-3 transition-colors">
      <div class="space-y-1.5">
        <div class="flex items-start justify-between gap-2">
          <h3 class="text-sm font-semibold text-zinc-900">${escaparHtml(recaudo.etiqueta || '')}</h3>
          <div class="flex items-center gap-1.5 shrink-0">${badgeHtml}</div>
        </div>
        ${recaudo.motivo ? `<p class="text-xs text-zinc-500">${escaparHtml(recaudo.motivo)}</p>` : ''}
        ${enlaceActual}
      </div>
      ${controlHtml}
    </article>
  `;
};

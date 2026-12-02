import { crearBadge } from '/js/components/badge/crearBadge.js';
import { escaparHtml } from '/js/utils/html.js';

const MAPA_VARIANTES_EVENTO = {
  REGISTRO: 'sky',
  EXTENSION: 'yellow',
  CONVALIDACION: 'green',
  MODIFICACION: 'neutro',
};

/**
 * Renderiza la línea de tiempo cronológica del historial de permisos/reposos con enlaces a documentos.
 *
 * @param {Array<Object>} [historial=[]]
 * @returns {string}
 */
export const renderHistorialAusencia = (historial = []) => {
  if (!Array.isArray(historial) || historial.length === 0) {
    return '<p class="text-xs text-zinc-500">Sin eventos registrados en historial.</p>';
  }

  const elementosHtml = historial
    .map((eventoHistorial) => {
      const tipoEvento = String(eventoHistorial.tipo_evento || 'REGISTRO');
      const variante = MAPA_VARIANTES_EVENTO[tipoEvento] || 'neutro';
      const enlaceDocumento = eventoHistorial.url_documento
        ? `
          <div class="pt-1">
            <a
              href="${escaparHtml(String(eventoHistorial.url_documento))}"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 rounded-lg border border-marca-200 bg-marca-50 px-2.5 py-1 text-xs font-semibold text-marca-800 transition-colors hover:bg-marca-100"
            >
              <i data-lucide="file-text" class="h-3.5 w-3.5" aria-hidden="true"></i>
              <span>${escaparHtml(String(eventoHistorial.documento_nombre || 'Ver documento adjunto'))}</span>
              <i data-lucide="external-link" class="h-3 w-3" aria-hidden="true"></i>
            </a>
          </div>`
        : '';

      return `
        <li class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-1.5">
          <div class="flex flex-wrap items-center justify-between gap-2">
            ${crearBadge(escaparHtml(tipoEvento), variante)}
            <span class="text-[11px] font-medium text-zinc-500">${escaparHtml(String(eventoHistorial.fecha_registro_visual || '—'))}</span>
          </div>
          <p class="text-xs font-semibold text-zinc-900">
            ${escaparHtml(String(eventoHistorial.fecha_inicio_visual || '—'))} al ${escaparHtml(String(eventoHistorial.fecha_fin_visual || '—'))} · ${Number(eventoHistorial.dias_ausencia ?? 0)} días
          </p>
          ${eventoHistorial.observacion ? `<p class="text-xs text-zinc-600">${escaparHtml(String(eventoHistorial.observacion))}</p>` : ''}
          ${enlaceDocumento}
        </li>
      `;
    })
    .join('');

  return `<ul class="space-y-2 max-h-60 overflow-y-auto pr-1">${elementosHtml}</ul>`;
};

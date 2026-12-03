import { crearBadge } from '/js/components/badge/crearBadge.js';
import { escaparHtml } from '/js/utils/html.js';

const MAPA_VARIANTES_EVENTO = {
  REGISTRO: 'sky',
  EXTENSION: 'yellow',
  CONVALIDACION: 'green',
  MODIFICACION: 'neutro',
};

/**
 * Renderiza la línea de tiempo descendente del historial de permisos/reposos con enlaces a documentos.
 * Cuando `permitirAdjuntar` es true (modal Historial), muestra dentro de cada evento el estado de
 * la Constancia IVSS (Cargado o Pendiente) y, en la última extensión de un reposo con Expediente Médico
 * abierto, también la Forma 14-08 (Cargado o Pendiente) en el mismo bloque.
 *
 * @param {Array<Object>} [historial=[]]
 * @param {{ permitirAdjuntar?: boolean, tipoTexto?: string, expedienteMedico?: Object|null, empleadoId?: number }} [opciones={}]
 * @returns {string}
 */
export const renderHistorialAusencia = (historial = [], opciones = {}) => {
  if (!Array.isArray(historial) || historial.length === 0) {
    return '<p class="text-xs text-zinc-500">Sin eventos registrados en historial.</p>';
  }

  const permitirAdjuntar = Boolean(opciones?.permitirAdjuntar);
  const esReposo = String(opciones?.tipoTexto || 'Reposo') === 'Reposo';
  const nombreRequisito = esReposo ? 'Constancia de Reposo IVSS' : 'Documento justificativo';
  const expMedico = opciones?.expedienteMedico || null;
  const empleadoId = Number(opciones?.empleadoId || 0);
  const tieneExtensionEnLista = historial.some((ev) => String(ev.tipo_evento || '') === 'EXTENSION');
  const mostrar1408EnUltimaExt = permitirAdjuntar && esReposo && (Boolean(expMedico?.abierto) || (expMedico !== null && tieneExtensionEnLista));
  let yaMostroBloque1408 = false;

  const elementosHtml = historial
    .map((eventoHistorial) => {
      const tipoEvento = String(eventoHistorial.tipo_evento || 'REGISTRO');
      const variante = MAPA_VARIANTES_EVENTO[tipoEvento] || 'neutro';
      const histId = Number(eventoHistorial.historial_ausencia_id || 0);
      const admiteSoporte = tipoEvento === 'REGISTRO' || tipoEvento === 'EXTENSION';

      let bloqueDocumento = '';
      if (eventoHistorial.url_documento) {
        bloqueDocumento = permitirAdjuntar
          ? `
            <div class="rounded-xl border border-green-200 bg-white p-2.5 space-y-1.5">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-semibold text-zinc-900">${escaparHtml(nombreRequisito)}</span>
                ${crearBadge('Cargado', 'green')}
              </div>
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
          : `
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
            </div>`;
      } else if (permitirAdjuntar && histId > 0 && admiteSoporte) {
        bloqueDocumento = `
          <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-2.5 space-y-2" data-bloque-adjuntar-historial="${histId}">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="text-xs font-semibold text-yellow-900">Falta: ${escaparHtml(nombreRequisito)}</span>
              ${crearBadge('Pendiente', 'yellow')}
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
              <input
                type="file"
                accept=".pdf,.jpg,.jpeg,.png,.webp"
                data-input-adjuntar-historial="${histId}"
                class="block w-full text-xs text-zinc-700 file:mr-2 file:rounded-lg file:border-0 file:bg-zinc-900 file:px-2.5 file:py-1 file:text-xs file:font-medium file:text-white hover:file:bg-zinc-800 cursor-pointer"
              />
              <button
                type="button"
                data-btn-adjuntar-historial="${histId}"
                class="inline-flex shrink-0 items-center justify-center gap-1 rounded-lg bg-marca px-3 py-1.5 text-xs font-medium text-white hover:bg-marca-700 transition cursor-pointer"
              >
                <i data-lucide="upload" class="h-3.5 w-3.5" aria-hidden="true"></i>
                <span>Cargar</span>
              </button>
            </div>
          </div>`;
      }

      // En la extensión más reciente (o evento más reciente si ya tiene Expediente Médico abierto), mostrar también la Forma 14-08
      let bloqueForma1408 = '';
      const esEventoPara1408 = tipoEvento === 'EXTENSION' || (Boolean(expMedico?.abierto) && admiteSoporte);
      if (mostrar1408EnUltimaExt && !yaMostroBloque1408 && esEventoPara1408) {
        yaMostroBloque1408 = true;
        const doc1408 = expMedico?.documento_14_08 || null;
        const docApertura = expMedico?.documento_apertura || null;
        bloqueForma1408 = `
          <div class="rounded-xl border ${doc1408 ? 'border-green-200 bg-white' : 'border-yellow-200 bg-yellow-50'} p-2.5 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="text-xs font-semibold ${doc1408 ? 'text-zinc-900' : 'text-yellow-900'}">${doc1408 ? 'Forma 14-08 (IVSS)' : 'Falta: Forma 14-08 (IVSS · opcional)'}</span>
              ${crearBadge(doc1408 ? 'Cargado' : 'Pendiente', doc1408 ? 'green' : 'yellow')}
            </div>
            <div class="flex flex-wrap items-center gap-2">
              ${
                doc1408
                  ? `<a href="${escaparHtml(String(doc1408.url_documento))}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-lg border border-marca-200 bg-marca-50 px-2.5 py-1 text-xs font-semibold text-marca-800 hover:bg-marca-100"><i data-lucide="file-text" class="h-3.5 w-3.5" aria-hidden="true"></i><span>${escaparHtml(String(doc1408.nombre_original || 'Ver Forma 14-08'))}</span><i data-lucide="external-link" class="h-3 w-3" aria-hidden="true"></i></a>`
                  : ''
              }
              ${
                docApertura
                  ? `<a href="${escaparHtml(String(docApertura.url_documento))}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-medium text-zinc-700 hover:bg-slate-100"><i data-lucide="folder-open" class="h-3.5 w-3.5" aria-hidden="true"></i><span>Ver Expediente Médico</span></a>`
                  : ''
              }
            </div>
            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
              <input
                type="file"
                accept=".pdf,.jpg,.jpeg,.png,.webp"
                id="input-hist-forma-1408"
                class="block w-full text-xs text-zinc-700 file:mr-2 file:rounded-lg file:border-0 file:bg-zinc-900 file:px-2.5 file:py-1 file:text-xs file:font-medium file:text-white hover:file:bg-zinc-800 cursor-pointer"
              />
              <button
                type="button"
                data-btn-hist-subir-1408="${empleadoId}"
                class="inline-flex shrink-0 items-center justify-center gap-1 rounded-lg bg-marca px-3 py-1.5 text-xs font-medium text-white hover:bg-marca-700 transition cursor-pointer"
              >
                <i data-lucide="upload" class="h-3.5 w-3.5" aria-hidden="true"></i>
                <span>${doc1408 ? 'Reemplazar 14-08' : 'Cargar 14-08'}</span>
              </button>
            </div>
          </div>`;
      }

      const seccionDocumentos =
        bloqueDocumento || bloqueForma1408
          ? `<div class="pt-1.5 space-y-2">${bloqueDocumento}${bloqueForma1408}</div>`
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
          ${seccionDocumentos}
        </li>
      `;
    })
    .join('');

  return `<ul class="space-y-2 max-h-80 overflow-y-auto pr-1">${elementosHtml}</ul>`;
};

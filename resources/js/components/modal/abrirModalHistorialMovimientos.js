import { Solicitud } from '/js/class/Solicitud.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { Modal } from '/js/components/modal/Modal.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { formatearFecha, formatearHora12h } from '/js/utils/formatearFecha.js';
import { escaparHtml } from '/js/utils/html.js';

const VARIANTES_MODULO = {
  INGRESO: 'green',
  EGRESO: 'red',
  TRASLADO: 'sky',
  JUBILACION: 'marca',
};

const formatearFechaHora = (valor) => {
  if (!valor) return '—';
  const limpio = String(valor).trim();
  const fechaParte = limpio.slice(0, 10);
  const horaMatch = /[\sT](\d{2}:\d{2}(?::\d{2})?)/.exec(limpio);
  const fecha = formatearFecha(fechaParte);
  const hora = horaMatch ? formatearHora12h(horaMatch[1]) : '';
  return hora ? `${fecha} · ${hora}` : fecha;
};

/**
 * Renderiza una línea de tiempo vertical con los movimientos auditados.
 *
 * @param {Array<Object>} eventos
 * @returns {string}
 */
export const renderTimelineMovimientos = (eventos = []) => {
  if (!Array.isArray(eventos) || eventos.length === 0) {
    return `
      <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center">
        <i data-lucide="history" class="mx-auto mb-2 h-8 w-8 text-zinc-300" aria-hidden="true"></i>
        <p class="text-sm font-semibold text-zinc-700">Sin movimientos registrados</p>
        <p class="mt-1 text-xs text-zinc-500">Aún no existen eventos de ingreso, egreso, traslado o jubilación para este registro.</p>
      </div>
    `;
  }

  const itemsHtml = eventos
    .map((ev) => {
      const varianteMod = VARIANTES_MODULO[ev.modulo] || 'zinc';
      const transicion = ev.estatus_anterior
        ? `<span class="text-zinc-500">${escaparHtml(ev.estatus_anterior)}</span> <span class="mx-1 text-zinc-400">→</span> <strong class="text-zinc-900">${escaparHtml(ev.estatus_nuevo)}</strong>`
        : `<strong class="text-zinc-900">${escaparHtml(ev.estatus_nuevo)}</strong>`;

      return `
        <li class="relative pl-6 pb-5 last:pb-0">
          <span class="absolute left-0 top-1.5 h-3 w-3 rounded-full border-2 border-white bg-zinc-900 shadow-sm"></span>
          <div class="rounded-2xl border border-slate-200 bg-white p-4 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex flex-wrap items-center gap-2">
                ${crearBadge(ev.modulo || 'MOVIMIENTO', varianteMod)}
                <span class="text-xs font-semibold text-zinc-900">${escaparHtml(ev.accion || '')}</span>
              </div>
              <time class="text-xs font-medium text-zinc-500">${escaparHtml(formatearFechaHora(ev.fecha_evento))}</time>
            </div>
            <p class="text-xs text-zinc-700">Estatus: ${transicion}</p>
            ${ev.motivo_detalle ? `<p class="text-xs text-zinc-600 bg-slate-50 rounded-lg px-3 py-2 border border-slate-100">${escaparHtml(ev.motivo_detalle)}</p>` : ''}
            <p class="text-[11px] text-zinc-500">Ejecutado por: <strong class="text-zinc-800">${escaparHtml(ev.usuario_ejecutor || ev.nombre_usuario || 'Sistema')}</strong></p>
          </div>
        </li>
      `;
    })
    .join('');

  return `<ol class="relative border-l-2 border-slate-200 ml-1.5">${itemsHtml}</ol>`;
};

/**
 * Abre un modal reutilizable mostrando el historial completo de un empleado o postulante.
 *
 * @param {{ modalSelector?: string, tipo?: 'empleado'|'postulante', id: number, titulo?: string, subtitulo?: string }} opciones
 */
export const abrirModalHistorialMovimientos = async ({
  modalSelector = '#modal-historial-movimientos',
  tipo = 'empleado',
  id,
  titulo = 'Historial de Movimientos',
  subtitulo = 'Línea de tiempo auditada con fecha, hora exacta y usuario responsable.',
}) => {
  const modalEl = document.querySelector(modalSelector);
  if (!modalEl) {
    mostrarToast('error', 'No se encontró el modal de historial de movimientos en esta vista.');
    return;
  }

  const url = tipo === 'postulante'
    ? `/api/movimientos/historial/postulante/${encodeURIComponent(id)}`
    : `/api/movimientos/historial/empleado/${encodeURIComponent(id)}`;

  const modal = new Modal(modalEl);
  modal.abrir({
    titulo,
    subtitulo,
    tamano: 'lg',
    contenidoHtml: '<div class="py-10 text-center text-xs text-zinc-500">Cargando línea de tiempo...</div>',
  });

  const res = await Solicitud.get(url);
  if (!res.ok || !res.data?.ok) {
    modal.establecerContenido(
      `<div class="rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-red-800">${escaparHtml(res.message || 'No se pudo cargar el historial.')}</div>`
    );
    return;
  }

  modal.establecerContenido(renderTimelineMovimientos(res.data.data || []));
  window.lucide?.createIcons({ root: modalEl });
};

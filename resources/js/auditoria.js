import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { Modal } from '/js/components/modal/Modal.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { columnasTablaAuditoria } from '/js/templates/tabla_auditoria.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { inicializarRangoFechasDobleFormato } from '/js/utils/formatearFecha.js';
import { escaparHtml } from '/js/utils/html.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

/**
 * [METRICAS_UI_AUDITORIA] Sincroniza las tarjetas superiores de resumen tras cada carga Server-Side.
 *
 * @param {Object} respuesta
 * @returns {void}
 */
const actualizarTarjetasResumen = (respuesta) => {
  const resumen = respuesta?.resumen;
  if (!resumen) return;
  const totalEl = document.getElementById('resumen-auditoria-total');
  const hoyEl = document.getElementById('resumen-auditoria-hoy');
  const insEl = document.getElementById('resumen-auditoria-inserts');
  const updEl = document.getElementById('resumen-auditoria-updates');
  const delEl = document.getElementById('resumen-auditoria-deletes');

  if (totalEl && resumen.total !== undefined) totalEl.textContent = String(resumen.total);
  if (hoyEl && resumen.hoy !== undefined) hoyEl.textContent = String(resumen.hoy);
  if (insEl && resumen.inserts !== undefined) insEl.textContent = String(resumen.inserts);
  if (updEl && resumen.updates !== undefined) updEl.textContent = String(resumen.updates);
  if (delEl && resumen.deletes !== undefined) delEl.textContent = String(resumen.deletes);
};

/**
 * [RENDER_CAMPOS_AUDITORIA] Renderiza la tabla afectada y los campos modificados en formato legible.
 *
 * @param {Object} registro
 * @returns {string}
 */
const renderContenidoModalCampos = (registro) => {
  const campos = Array.isArray(registro.campos_modificados) ? registro.campos_modificados : [];
  const badgesCampos = campos.length > 0
    ? campos.map((campo) => crearBadge(campo, 'marca')).join('')
    : '<span class="text-xs text-zinc-500">Sin campos modificados registrados.</span>';

  return `
    <div class="space-y-4">
      <section class="rounded-2xl border border-slate-200 bg-slate-50 p-4 flex flex-wrap items-center justify-between gap-2">
        <span class="text-xs font-bold uppercase tracking-wider text-zinc-600">Tabla afectada</span>
        ${registro.tabla_afectada ? crearBadge(registro.tabla_afectada, 'sky') : '<span class="text-xs text-zinc-500">—</span>'}
      </section>
      <section class="rounded-2xl border border-slate-200 bg-white p-4 space-y-2.5">
        <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-700">Campos modificados (${campos.length})</h3>
        <div class="flex flex-wrap gap-2">${badgesCampos}</div>
      </section>
    </div>
  `;
};

/**
 * [RENDER_JSON_AUDITORIA] Formatea cada bloque JSON en tabla clave/valor organizada sobre fondo claro.
 *
 * @param {Object} registro
 * @returns {string}
 */
const renderContenidoModalAuditoria = (registro) => {
  const formatearValor = (val) => {
    if (val === null || val === undefined) return '<span class="text-zinc-400 italic">null</span>';
    if (typeof val === 'boolean') return crearBadge(val ? 'true' : 'false', val ? 'green' : 'red');
    if (typeof val === 'object') {
      return `<pre class="whitespace-pre-wrap break-all font-mono text-xs text-zinc-800">${escaparHtml(JSON.stringify(val, null, 2))}</pre>`;
    }
    return `<span class="break-all text-zinc-900">${escaparHtml(String(val))}</span>`;
  };

  const bloque = (titulo, obj) => {
    if (!obj || typeof obj !== 'object' || Object.keys(obj).length === 0) {
      return `
        <section class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-1.5">
          <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-700">${escaparHtml(titulo)}</h3>
          <p class="text-xs text-zinc-500">Sin datos registrados.</p>
        </section>
      `;
    }

    const filas = Object.entries(obj)
      .map(
        ([clave, valor]) => `
          <tr class="border-t border-slate-100">
            <td class="w-48 px-3 py-2 align-top font-mono text-xs font-semibold text-zinc-700 bg-slate-50">${escaparHtml(clave)}</td>
            <td class="px-3 py-2 align-top text-xs bg-white">${formatearValor(valor)}</td>
          </tr>
        `
      )
      .join('');

    return `
      <section class="rounded-2xl border border-slate-200 bg-white overflow-hidden">
        <header class="border-b border-slate-200 bg-slate-50 px-4 py-2.5">
          <h3 class="text-xs font-bold uppercase tracking-wider text-zinc-700">${escaparHtml(titulo)}</h3>
        </header>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <tbody>${filas}</tbody>
          </table>
        </div>
      </section>
    `;
  };

  return `
    <div class="space-y-4">
      ${bloque('Datos de Usuario', registro.datos_usuario)}
      ${bloque('Datos Anteriores', registro.datos_anteriores)}
      ${bloque('Datos Nuevos', registro.datos_nuevos)}
    </div>
  `;
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const filtroUsuario = document.getElementById('filtro-auditoria-usuario');
  const filtroAccion = document.getElementById('filtro-auditoria-accion');
  const filtroTabla = document.getElementById('filtro-auditoria-tabla');
  const filtroFechaInicio = document.getElementById('filtro-auditoria-fecha-inicio');
  const filtroFechaFin = document.getElementById('filtro-auditoria-fecha-fin');
  const modalAuditoria = new Modal('#modal-detalle-auditoria');

  const rangoFechas = inicializarRangoFechasDobleFormato(filtroFechaInicio, filtroFechaFin, {
    alCambiarRango: () => tabla?.recargar(false),
  });

  // [DATATABLE_AUDITORIA_JS] Inicializa tabla Server-Side con todos los filtros activos
  const tabla = new GestorDataTable('#tabla-auditoria', {
    url: '/api/auditoria/datatable',
    ordenInicial: [[0, 'desc']],
    obtenerFiltros: () =>
      leerFiltros({
        usuarioAuditoria: filtroUsuario,
        accionAuditoria: filtroAccion,
        tablaAuditoria: filtroTabla,
        fechaInicio: rangoFechas?.inicio,
        fechaFin: rangoFechas?.fin,
      }),
    columnas: columnasTablaAuditoria(),
    alCargar: actualizarTarjetasResumen,
    alAccionar: (accion, registro) => {
      if (accion === 'ver-campos-auditoria') {
        modalAuditoria.abrir({
          titulo: `Campos · Auditoría #${registro.auditoria_id}`,
          subtitulo: `${registro.codigo || ''} · ${registro.fecha_creacion_visual || ''}`,
          contenidoHtml: renderContenidoModalCampos(registro),
        });
        return;
      }
      if (accion !== 'ver-json-auditoria') return;
      modalAuditoria.abrir({
        titulo: `Auditoría #${registro.auditoria_id} · ${registro.accion_realizada || ''}`,
        subtitulo: `${registro.codigo || ''} · ${registro.tabla_afectada || 'Sistema'} · ${registro.fecha_creacion_visual || ''}`,
        contenidoHtml: renderContenidoModalAuditoria(registro),
      });
    },
  });

  // [FILTROS_AUDITORIA] Recarga al cambiar cualquier selector
  [filtroUsuario, filtroAccion, filtroTabla].forEach((control) => {
    control?.addEventListener('change', () => tabla.recargar(false));
  });

  vincularBotonRefrescarTabla({
    tabla,
    filtros: [filtroUsuario, filtroAccion, filtroTabla, filtroFechaInicio, filtroFechaFin],
    alLimpiar: () => {
      rangoFechas?.inicio?.limpiar();
      rangoFechas?.fin?.limpiar();
      rangoFechas?.fin?.cal?.set?.('minDate', '1930-01-01');
    },
  });
});

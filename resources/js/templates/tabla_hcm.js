import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearDropdownAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';
import { escaparHtml } from '/js/utils/html.js';

const MAPA_ESTATUS_HCM = {
  INCORPORADO: { texto: 'Incorporado', variante: 'green' },
  PENDIENTE_INCORPORACION: { texto: 'Pendiente Incorporación', variante: 'yellow' },
  PENDIENTE_EXCLUSION: { texto: 'Pendiente Exclusión', variante: 'sky' },
  EXCLUIDO: { texto: 'Excluido', variante: 'red' },
};

/**
 * Renderiza el badge sólido oficial según la palabra clave de estatus HCM.
 *
 * @param {string} estatus
 * @returns {string}
 */
export const renderBadgeEstatusHcm = (estatus) => {
  const clave = String(estatus || '').toUpperCase();
  const cfg = MAPA_ESTATUS_HCM[clave] || { texto: estatus || 'Sin estatus', variante: 'zinc' };
  return crearBadge(cfg.texto, cfg.variante);
};

/**
 * Columnas DataTables para la tabla principal de Empleados en Póliza HCM.
 * Reutiliza `renderColumnaTrabajador` y el botón dropdown negro `crearDropdownAcciones`.
 *
 * @returns {Array<Object>}
 */
export const columnasTablaHcm = () => [
  {
    data: 'nombre_completo',
    defaultContent: '—',
    render: (valor, _tipo, fila) =>
      renderColumnaTrabajador({
        nombre: valor || 'Trabajador',
        cedula: fila.cedula || '',
        nivelAcademico: fila.nivel_academico || fila.cargo || '',
      }),
  },
  {
    data: 'total_familiares',
    className: 'text-center',
    defaultContent: '0',
    render: (valor) => {
      const cantidad = Number(valor ?? 0);
      return cantidad > 0
        ? crearBadge(`${cantidad} ${cantidad === 1 ? 'familiar' : 'familiares'}`, 'marca')
        : '<span class="text-xs text-zinc-400">Sin familiares</span>';
    },
  },
  {
    data: 'estatus',
    className: 'text-center',
    defaultContent: '—',
    render: (valor) => renderBadgeEstatusHcm(valor),
  },
  {
    data: 'fecha_ingreso',
    className: 'text-center',
    defaultContent: '—',
    render: (valor, tipo) => {
      if (tipo === 'sort' || tipo === 'type') return valor || '';
      return `<span class="text-xs font-medium text-zinc-700 whitespace-nowrap">${formatearFecha(valor)}</span>`;
    },
  },
  {
    data: null,
    orderable: false,
    searchable: false,
    className: 'text-right',
    render: (_valor, _tipo, fila) =>
      crearDropdownAcciones({
        etiqueta: 'Acciones',
        variante: 'zinc',
        items: [
          {
            accion: 'ver-familiares',
            etiqueta: 'Ver Familiares / Detalle',
            icono: 'users',
            variante: 'marca',
            id: fila.empleado_id,
            contador: Number(fila.total_familiares ?? 0),
          },
          {
            accion: 'cambiar-estatus',
            etiqueta: 'Respuesta Caracas / Estatus',
            icono: 'file-check-2',
            variante: 'green',
            id: fila.dthcm_id || fila.empleado_id,
          },
          {
            accion: 'ver-historial',
            etiqueta: 'Ver Historial HCM',
            icono: 'history',
            variante: 'sky',
            id: fila.empleado_id,
          },
          {
            accion: 'excluir-titular',
            etiqueta: 'Solicitar Exclusión',
            icono: 'user-minus',
            variante: 'red',
            id: fila.dthcm_id || fila.empleado_id,
            separadorSuperior: true,
          },
        ],
      }),
  },
];

/**
 * Construye el HTML del modal de familiares incorporados bajo un trabajador titular en HCM.
 * Incluye parentesco, estatus actual y botón de Exclusión por cada familiar.
 *
 * @param {Object} registro
 * @returns {string}
 */
export const renderModalFamiliaresHcm = (registro) => {
  const familiares = Array.isArray(registro?.familiares_hcm) ? registro.familiares_hcm : [];

  const resumenTitular = `
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
      <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Trabajador Titular</p>
        <p class="text-sm font-bold text-zinc-900">${escaparHtml(registro?.nombre_completo || 'Trabajador')}</p>
        <p class="text-xs text-zinc-500">${escaparHtml(registro?.cedula || '')} · ${escaparHtml(registro?.cargo || '')}</p>
      </div>
      <div class="flex items-center gap-2">
        ${renderBadgeEstatusHcm(registro?.estatus)}
      </div>
    </div>
  `;

  if (familiares.length === 0) {
    return `
      ${resumenTitular}
      <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-8 text-center">
        <i data-lucide="users" class="mx-auto h-8 w-8 text-zinc-300 mb-2" aria-hidden="true"></i>
        <p class="text-sm font-semibold text-zinc-700">Sin familiares registrados en HCM</p>
        <p class="mt-1 text-xs text-zinc-500">Este trabajador aún no tiene dependientes incorporados en la póliza.</p>
      </div>
    `;
  }

  const filasHtml = familiares
    .map(
      (fam) => `
        <tr class="hover:bg-slate-50/80 transition-colors">
          <td class="px-4 py-3">
            <p class="text-sm font-semibold text-zinc-900">${escaparHtml(fam.nombre_completo || 'Familiar')}</p>
            <p class="text-xs text-zinc-500">${escaparHtml(fam.cedula || 'Sin cédula')}</p>
          </td>
          <td class="px-4 py-3 text-center">
            ${crearBadge(fam.parentesco || 'Familiar', 'marca')}
          </td>
          <td class="px-4 py-3 text-center">
            ${renderBadgeEstatusHcm(fam.estatus)}
          </td>
          <td class="px-4 py-3 text-right">
            <button
              type="button"
              data-accion="excluir-familiar-hcm"
              data-dthcm-id="${Number(fam.dthcm_id || 0)}"
              data-nombre="${escaparHtml(fam.nombre_completo || 'Familiar')}"
              data-parentesco="${escaparHtml(fam.parentesco || '')}"
              class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-red-700 transition-all cursor-pointer"
            >
              <i data-lucide="user-minus" class="h-3.5 w-3.5" aria-hidden="true"></i>
              <span>Exclusión</span>
            </button>
          </td>
        </tr>
      `,
    )
    .join('');

  return `
    ${resumenTitular}
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
      <table class="w-full text-left border-collapse">
        <thead class="border-b border-slate-200 bg-slate-50">
          <tr>
            <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-zinc-500">Familiar</th>
            <th class="px-4 py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-zinc-500">Parentesco</th>
            <th class="px-4 py-2.5 text-center text-xs font-semibold uppercase tracking-wider text-zinc-500">Estatus HCM</th>
            <th class="px-4 py-2.5 text-right text-xs font-semibold uppercase tracking-wider text-zinc-500">Acción</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          ${filasHtml}
        </tbody>
      </table>
    </div>
  `;
};

/**
 * Construye el HTML de la tabla cronológica del Historial HCM (Fase 3).
 *
 * @param {Array<Object>} eventos
 * @returns {string}
 */
export const renderModalHistorialHcm = (eventos = []) => {
  if (!Array.isArray(eventos) || eventos.length === 0) {
    return `
      <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
        <i data-lucide="history" class="mx-auto h-8 w-8 text-zinc-300 mb-2" aria-hidden="true"></i>
        <p class="text-sm font-semibold text-zinc-700">Sin movimientos registrados</p>
        <p class="mt-1 text-xs text-zinc-500">Aún no existen eventos en el historial HCM de este trabajador.</p>
      </div>
    `;
  }

  const filasHtml = eventos
    .map((ev) => {
      const transicion = ev.estatus_anterior
        ? `${renderBadgeEstatusHcm(ev.estatus_anterior)} <span class="mx-1 text-zinc-400">→</span> ${renderBadgeEstatusHcm(ev.estatus_nuevo)}`
        : renderBadgeEstatusHcm(ev.estatus_nuevo);

      const docHtml = ev.documento
        ? `<a href="${escaparHtml(ev.documento.url_descarga)}" target="_blank" rel="noopener"
              class="inline-flex items-center gap-1 rounded-lg bg-marca px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-marca-700 transition-colors">
              <i data-lucide="file-down" class="h-3.5 w-3.5" aria-hidden="true"></i>
              <span>Ver soporte</span>
           </a>`
        : '<span class="text-xs text-zinc-400">—</span>';

      return `
        <tr class="hover:bg-slate-50/80 transition-colors">
          <td class="px-3 py-3 text-xs text-zinc-600 whitespace-nowrap">${escaparHtml(ev.fecha_evento || '—')}</td>
          <td class="px-3 py-3">
            <p class="text-xs font-semibold text-zinc-900">${escaparHtml(ev.afiliado_nombre || '—')}</p>
            <p class="text-[11px] text-zinc-500">${escaparHtml(ev.tipo_afiliacion || '')}${ev.lote_codigo ? ' · ' + escaparHtml(ev.lote_codigo) : ''}</p>
          </td>
          <td class="px-3 py-3 whitespace-nowrap">${transicion}</td>
          <td class="px-3 py-3 text-xs text-zinc-700 max-w-xs">
            <p class="font-medium text-zinc-900">${escaparHtml(ev.motivo || ev.accion || '—')}</p>
            ${ev.observaciones ? `<p class="mt-0.5 text-[11px] text-zinc-500">${escaparHtml(ev.observaciones)}</p>` : ''}
            <p class="mt-0.5 text-[11px] text-zinc-400">Por: ${escaparHtml(ev.usuario || 'Sistema')}</p>
          </td>
          <td class="px-3 py-3 text-right whitespace-nowrap">${docHtml}</td>
        </tr>
      `;
    })
    .join('');

  return `
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
      <table class="w-full text-left border-collapse">
        <thead class="border-b border-slate-200 bg-slate-50">
          <tr>
            <th class="px-3 py-2.5 text-xs font-semibold uppercase tracking-wider text-zinc-500">Fecha</th>
            <th class="px-3 py-2.5 text-xs font-semibold uppercase tracking-wider text-zinc-500">Afiliado</th>
            <th class="px-3 py-2.5 text-xs font-semibold uppercase tracking-wider text-zinc-500">Transición</th>
            <th class="px-3 py-2.5 text-xs font-semibold uppercase tracking-wider text-zinc-500">Motivo / Responsable</th>
            <th class="px-3 py-2.5 text-right text-xs font-semibold uppercase tracking-wider text-zinc-500">Documento</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          ${filasHtml}
        </tbody>
      </table>
    </div>
  `;
};

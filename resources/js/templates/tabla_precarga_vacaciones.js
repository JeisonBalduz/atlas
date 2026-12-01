import { crearBadge } from '/js/components/badge/crearBadge.js';
import { renderAvatarCircular } from '/js/utils/html.js';

/**
 * Construye las columnas de DataTables para la tabla de Precarga de Vacaciones Colectivas.
 *
 * @param {Set<number>} idsExcluidos Conjunto de periodo_vacaciones_id desmarcados en tiempo real.
 */
export const columnasTablaPrecargaVacaciones = (idsExcluidos) => [
  {
    data: 'periodo_vacaciones_id',
    orderable: false,
    searchable: false,
    className: 'text-center',
    render: (id) => {
      const numId = Number(id || 0);
      const checked = !idsExcluidos.has(numId) ? 'checked' : '';
      return `
        <input
          type="checkbox"
          class="chk-fila-precarga-vac h-4 w-4 rounded border-slate-300 text-marca focus:ring-2 focus:ring-marca-500 cursor-pointer"
          data-id="${numId}"
          ${checked}
          aria-label="Incluir trabajador #${numId}"
        />
      `;
    },
  },
  {
    data: 'nombre_completo',
    defaultContent: '—',
    render: (valorCelda, _tipoRender, filaRegistro) => `
      <div class="flex items-center gap-3 min-w-44">
        ${renderAvatarCircular({
          src: filaRegistro.foto_url || null,
          cedula: 'foto_url' in filaRegistro ? null : filaRegistro.cedula,
          nombre: valorCelda || 'Trabajador',
          claseTamano: 'h-9 w-9',
        })}
        <div class="space-y-0.5">
          <span class="block font-medium text-zinc-900">${valorCelda || '—'}</span>
          <span class="text-xs text-zinc-500">Período ${filaRegistro.periodo || ''}</span>
        </div>
      </div>
    `,
  },
  {
    data: 'cedula',
    defaultContent: '—',
    render: (valorCelda) => `<span class="font-medium text-zinc-900 whitespace-nowrap">${valorCelda || '—'}</span>`,
  },
  {
    data: 'edad',
    defaultContent: '—',
    render: (valorCelda) => `<span class="whitespace-nowrap text-zinc-700">${valorCelda || '—'}</span>`,
  },
  {
    data: 'dias_disfrutados',
    className: 'text-center',
    defaultContent: '0',
    render: (_valorCelda, _tipoRender, filaRegistro) => `
      <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
        ${crearBadge(`${filaRegistro.dias_disfrutados ?? 17} d colectivos`, 'sky')}
        ${crearBadge(`${filaRegistro.dias_pendientes ?? 13} d acumulados`, 'green')}
      </div>
    `,
  },
];

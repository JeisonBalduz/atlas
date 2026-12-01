import { crearBadge } from '/js/components/badge/crearBadge.js';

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
    render: (valor, _t, fila) => `
      <div class="space-y-0.5">
        <span class="block font-medium text-zinc-900">${valor || '—'}</span>
        <span class="text-xs text-zinc-500">Período ${fila.periodo || ''}</span>
      </div>
    `,
  },
  {
    data: 'cedula',
    render: (valor) => `<span class="font-medium text-zinc-900 whitespace-nowrap">${valor || '—'}</span>`,
  },
  {
    data: 'edad',
    render: (valor) => `<span class="whitespace-nowrap text-zinc-700">${valor || '—'}</span>`,
  },
  {
    data: 'dias_disfrutados',
    className: 'text-center',
    render: (_valor, _t, fila) => `
      <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
        ${crearBadge(`${fila.dias_disfrutados ?? 17} d colectivos`, 'sky')}
        ${crearBadge(`${fila.dias_pendientes ?? 13} d acumulados`, 'green')}
      </div>
    `,
  },
];

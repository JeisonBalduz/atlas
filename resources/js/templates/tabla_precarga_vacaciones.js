import { crearBadge } from '/js/components/badge/crearBadge.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';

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
    render: (valorCelda, _tipoRender, filaRegistro) =>
      renderColumnaTrabajador({
        nombre: valorCelda || 'Trabajador',
        cedula: filaRegistro.cedula,
        nivelAcademico: filaRegistro.nivel_academico,
        fotoUrl: filaRegistro.foto_url || null,
        tieneFotoUrlExplicita: 'foto_url' in filaRegistro,
        subtituloExtra: filaRegistro.fecha_inicio && filaRegistro.fecha_fin
          ? `Período ${filaRegistro.periodo || ''} · ${formatearFecha(filaRegistro.fecha_inicio)} al ${formatearFecha(filaRegistro.fecha_fin)}`
          : `Período ${filaRegistro.periodo || ''}`,
      }),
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

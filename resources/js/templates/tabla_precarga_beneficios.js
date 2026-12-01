import { crearBadge } from '/js/components/badge/crearBadge.js';

/**
 * Construye las columnas de DataTables para la tabla de Precarga de Beneficios Masivos.
 *
 * @param {Set<number>} idsExcluidos Conjunto de dtbeneficio_id desmarcados en tiempo real.
 */
export const columnasTablaPrecargaBeneficios = (idsExcluidos) => [
  {
    data: 'dtbeneficio_id',
    orderable: false,
    searchable: false,
    className: 'text-center',
    render: (id) => {
      const numId = Number(id || 0);
      const checked = !idsExcluidos.has(numId) ? 'checked' : '';
      return `
        <input
          type="checkbox"
          class="chk-fila-precarga h-4 w-4 rounded border-slate-300 text-marca focus:ring-2 focus:ring-marca-500 cursor-pointer"
          data-id="${numId}"
          ${checked}
          aria-label="Incluir beneficiario #${numId}"
        />
      `;
    },
  },
  {
    data: 'nombre_completo',
    render: (valor, _t, fila) => {
      const badgeRol = crearBadge(
        fila.rol_parentesco || 'Titular',
        fila.es_empleado ? 'sky' : 'yellow',
      );
      return `
        <div class="space-y-0.5">
          <span class="block font-medium text-zinc-900">${valor || '—'}</span>
          <div class="flex flex-wrap items-center gap-1.5 text-xs text-zinc-500">
            ${badgeRol}
            <span>${fila.tipo_beneficio || ''}</span>
          </div>
        </div>
      `;
    },
  },
  {
    data: 'cedula',
    render: (valor) => `<span class="font-medium text-zinc-900 whitespace-nowrap">${valor || '—'}</span>`,
  },
  {
    data: 'edad',
    render: (valor) => `<span class="whitespace-nowrap text-zinc-700">${valor || '—'}</span>`,
  },
];

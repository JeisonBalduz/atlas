import { crearBadge } from '/js/components/badge/crearBadge.js';
import { renderAvatarPersona } from '/js/utils/html.js';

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
    defaultContent: '—',
    render: (valorCelda, _tipoRender, filaRegistro) => {
      const badgeRol = crearBadge(
        filaRegistro.rol_parentesco || 'Titular',
        filaRegistro.es_empleado ? 'sky' : 'yellow',
      );
      const avatarHtml = renderAvatarPersona({
        esFamiliar: !filaRegistro.es_empleado,
        src: filaRegistro.foto_url || null,
        tieneFotoUrlExplicita: 'foto_url' in filaRegistro,
        cedula: filaRegistro.cedula,
        nombre: valorCelda || 'Beneficiario',
        claseTamano: 'h-9 w-9',
      });
      return `
        <div class="flex items-center gap-3 min-w-48">
          ${avatarHtml}
          <div class="space-y-0.5 min-w-0">
            <span class="block font-medium text-zinc-900">${valorCelda || '—'}</span>
            <div class="flex flex-wrap items-center gap-1.5 text-xs text-zinc-500">
              ${badgeRol}
              <span>${filaRegistro.tipo_beneficio || ''}</span>
            </div>
          </div>
        </div>
      `;
    },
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
];

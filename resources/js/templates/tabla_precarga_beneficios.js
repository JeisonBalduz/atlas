import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import { escaparHtml } from '/js/utils/html.js';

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
      return renderColumnaTrabajador({
        nombre: valorCelda || 'Beneficiario',
        cedula: filaRegistro.cedula,
        nivelAcademico: filaRegistro.nivel_academico,
        esFamiliar: !filaRegistro.es_empleado,
        fotoUrl: filaRegistro.foto_url || null,
        tieneFotoUrlExplicita: 'foto_url' in filaRegistro,
        badgeExtraHtml: badgeRol,
      });
    },
  },
  {
    data: 'tipo_beneficio',
    defaultContent: '—',
    render: (valorCelda) =>
      `<span class="font-medium text-zinc-900">${escaparHtml(valorCelda || '—')}</span>`,
  },
  {
    data: 'edad',
    defaultContent: '—',
    render: (valorCelda) => `<span class="whitespace-nowrap text-zinc-700">${escaparHtml(valorCelda || '—')}</span>`,
  },
  {
    data: 'estatus_texto',
    className: 'text-center',
    defaultContent: 'Pendiente',
    render: (valorCelda, _tipoRender, filaRegistro) =>
      crearBadgeEstatus(valorCelda || 'Pendiente', { estatusActual: filaRegistro.estatus ?? 2 }),
  },
];

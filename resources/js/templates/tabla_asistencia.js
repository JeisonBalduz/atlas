import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { crearBotonAccion } from '/js/components/botones/crearBotonAccion.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';
import { renderAvatarCircular } from '/js/utils/html.js';

export const columnasTablaAsistencia = () => [
  {
    data: 'cedula',
    defaultContent: '—',
    render: (valorCelda) => `<span class="font-medium text-zinc-900 whitespace-nowrap">${valorCelda || '—'}</span>`,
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
        <span class="font-medium text-zinc-900">${valorCelda || '—'}</span>
      </div>
    `,
  },
  {
    data: 'departamento',
    defaultContent: '—',
    render: (valorCelda) => `<span class="text-zinc-600">${valorCelda || '—'}</span>`,
  },
  {
    data: 'turno',
    className: 'text-center',
    defaultContent: 'Diurno',
    render: (valorCelda) => crearBadge(valorCelda || 'Diurno', 'sky'),
  },
  {
    data: 'fecha',
    defaultContent: '—',
    render: (valorCelda) => `<span class="whitespace-nowrap">${formatearFecha(valorCelda)}</span>`,
  },
  {
    data: 'hora_entrada',
    className: 'text-center',
    defaultContent: '—',
    render: (valorCelda) => `<span class="font-semibold text-zinc-900">${valorCelda || '—'}</span>`,
  },
  {
    data: 'hora_salida',
    className: 'text-center',
    defaultContent: '',
    render: (valorCelda) =>
      valorCelda
        ? `<span class="font-semibold text-zinc-900">${valorCelda}</span>`
        : '<span class="text-xs text-zinc-400">Pendiente</span>',
  },
  {
    data: 'estado_jornada',
    className: 'text-center',
    defaultContent: 'En jornada',
    render: (valorCelda) => crearBadgeEstatus(valorCelda || 'En jornada'),
  },
  {
    data: null,
    orderable: false,
    searchable: false,
    className: 'text-right',
    render: (_valorCelda, _tipoRender, filaRegistro) =>
      crearBotonAccion({
        accion: 'mostrar',
        id: filaRegistro.dtasistencia_id,
        etiqueta: 'Ver',
        icono: 'eye',
        variante: 'marca',
      }),
  },
];

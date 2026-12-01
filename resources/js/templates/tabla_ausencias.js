import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBotonAccion } from '/js/components/botones/crearBotonAccion.js';
import { crearGrupoBotones } from '/js/components/botones/crearGrupoBotones.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';
import { renderAvatarCircular } from '/js/utils/html.js';

export const columnasTablaAusencias = () => [
  {
    data: 'cedula',
    name: 'cedula',
    defaultContent: '—',
    render: (valorCelda) => `<span class="font-medium text-zinc-900 whitespace-nowrap">${valorCelda || '—'}</span>`,
  },
  {
    data: 'nombre_completo',
    name: 'nombre_completo',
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
    data: 'tipo_texto',
    name: 'tipo_ausencia_descripcion',
    className: 'text-center',
    defaultContent: 'Permiso',
    render: (valorCelda) => crearBadge(valorCelda || 'Permiso', valorCelda === 'Permiso' ? 'sky' : 'yellow'),
  },
  {
    data: 'detalle',
    name: 'detalle',
    orderable: false,
    defaultContent: '—',
    render: (valorCelda) => valorCelda || '—',
  },
  {
    data: 'fecha_inicio',
    name: 'fecha_inicio',
    defaultContent: '—',
    render: (valorCelda) => `<span class="whitespace-nowrap">${formatearFecha(valorCelda)}</span>`,
  },
  {
    data: 'fecha_fin',
    name: 'fecha_fin',
    defaultContent: '—',
    render: (valorCelda) => `<span class="whitespace-nowrap">${formatearFecha(valorCelda)}</span>`,
  },
  {
    data: 'dias_ausencia',
    name: 'dias_ausencia',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => `<span class="font-semibold text-zinc-900">${valorCelda ?? 0}</span>`,
  },
  {
    data: null,
    orderable: false,
    searchable: false,
    className: 'text-right',
    render: (_valorCelda, _tipoRender, filaRegistro) =>
      crearGrupoBotones([
        crearBotonAccion({
          accion: 'mostrar',
          id: filaRegistro.ausencia_id,
          etiqueta: 'Ver',
          icono: 'eye',
          variante: 'marca',
        }),
        crearBotonAccion({
          accion: 'editar',
          id: filaRegistro.ausencia_id,
          etiqueta: 'Editar',
          icono: 'pencil',
          variante: 'zinc',
        }),
        crearBotonAccion({
          accion: 'reanudar',
          id: filaRegistro.ausencia_id,
          etiqueta: 'Reanudar',
          titulo: 'Reanudar labores y devolver días no disfrutados',
          icono: 'rotate-ccw',
          variante: 'green',
          deshabilitado: Number(filaRegistro.dias_ausencia || 0) <= 0,
        }),
      ]),
  },
];

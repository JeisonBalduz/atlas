import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBotonAccion } from '/js/components/botones/crearBotonAccion.js';
import { crearGrupoBotones } from '/js/components/botones/crearGrupoBotones.js';

export const columnasTablaUsuarios = () => [
  {
    data: 'cedula',
    render: (v) => `<span class="font-medium text-zinc-900 whitespace-nowrap">${v || '—'}</span>`,
  },
  {
    data: 'nombre_completo',
    render: (v) => `<span class="font-medium text-zinc-900">${v || '—'}</span>`,
  },
  {
    data: 'nombre_usuario',
    render: (v) => `<span class="font-semibold text-zinc-900">@${v || '—'}</span>`,
  },
  {
    data: 'rol',
    render: (v) => crearBadge(v || 'Sin rol', 'marca'),
  },
  {
    data: 'estatus_texto',
    className: 'text-center',
    render: (v, _t, fila) => {
      const variante = fila.activo ? 'green' : Number(fila.estatus) === 0 ? 'red' : 'yellow';
      return crearBadge(v || 'Desactivado', variante);
    },
  },
  {
    data: 'total_permisos',
    className: 'text-center',
    render: (v) => crearBadge(`${v ?? 0}`, 'neutro'),
  },
  {
    data: null,
    orderable: false,
    searchable: false,
    className: 'text-right',
    render: (_d, _t, fila) =>
      crearGrupoBotones([
        crearBotonAccion({
          accion: 'permisos',
          id: fila.usuario_id,
          etiqueta: 'Permisos',
          icono: 'key-round',
          variante: 'marca',
        }),
        crearBotonAccion({
          accion: 'editar',
          id: fila.usuario_id,
          etiqueta: 'Editar',
          icono: 'pencil',
          variante: 'zinc',
        }),
        fila.activo
          ? crearBotonAccion({
              accion: 'desactivar',
              id: fila.usuario_id,
              etiqueta: 'Desactivar',
              icono: 'user-x',
              variante: 'red',
            })
          : crearBotonAccion({
              accion: 'activar',
              id: fila.usuario_id,
              etiqueta: 'Activar',
              icono: 'user-check',
              variante: 'green',
            }),
      ]),
  },
];

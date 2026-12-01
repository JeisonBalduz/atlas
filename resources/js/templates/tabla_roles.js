import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBotonAccion } from '/js/components/botones/crearBotonAccion.js';
import { crearGrupoBotones } from '/js/components/botones/crearGrupoBotones.js';

export const columnasTablaRoles = () => [
  {
    data: 'rol',
    defaultContent: '—',
    render: (valorCelda) => `<span class="font-semibold text-zinc-900">${valorCelda || '—'}</span>`,
  },
  {
    data: 'usuarios_count',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => crearBadge(`${valorCelda ?? 0}`, 'neutro'),
  },
  {
    data: 'permisos_count',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => crearBadge(`${valorCelda ?? 0}`, 'marca'),
  },
  {
    data: null,
    orderable: false,
    searchable: false,
    className: 'text-right',
    render: (_valorCelda, _tipoRender, filaRegistro) =>
      crearGrupoBotones([
        crearBotonAccion({
          accion: 'configurar-permisos',
          id: filaRegistro.rol_id,
          etiqueta: 'Permisos',
          icono: 'key-round',
          variante: 'marca',
        }),
        crearBotonAccion({
          accion: 'editar',
          id: filaRegistro.rol_id,
          etiqueta: 'Editar',
          icono: 'pencil',
          variante: 'zinc',
        }),
      ]),
  },
];

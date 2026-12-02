import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearDropdownAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';

/**
 * Define las columnas DataTables para la gestión de roles y permisos.
 * @returns {Array<Object>}
 */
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
      crearDropdownAcciones({
        etiqueta: 'Acciones',
        items: [
          {
            accion: 'configurar-permisos',
            id: filaRegistro.rol_id,
            etiqueta: 'Permisos',
            icono: 'key-round',
            variante: 'marca',
          },
          {
            accion: 'editar',
            id: filaRegistro.rol_id,
            etiqueta: 'Editar',
            icono: 'pencil',
            variante: 'zinc',
          },
        ],
      }),
  },
];

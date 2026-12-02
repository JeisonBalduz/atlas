import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { crearDropdownAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';

/**
 * Define las columnas DataTables para la administración de usuarios del sistema.
 * @returns {Array<Object>}
 */
export const columnasTablaUsuarios = () => [
  {
    data: 'cedula',
    defaultContent: '—',
    render: (valorCelda) => `<span class="font-medium text-zinc-900 whitespace-nowrap">${valorCelda || '—'}</span>`,
  },
  {
    data: 'nombre_completo',
    defaultContent: '—',
    render: (valorCelda, _tipoRender, filaRegistro) =>
      renderColumnaTrabajador({
        nombre: valorCelda || 'Usuario',
        cedula: filaRegistro.cedula,
        nivelAcademico: filaRegistro.nivel_academico,
        fotoUrl: filaRegistro.foto_url || null,
        tieneFotoUrlExplicita: 'foto_url' in filaRegistro,
      }),
  },
  {
    data: 'nombre_usuario',
    defaultContent: '—',
    render: (valorCelda) => `<span class="font-semibold text-zinc-900">@${valorCelda || '—'}</span>`,
  },
  {
    data: 'rol',
    defaultContent: 'Sin rol',
    render: (valorCelda) => crearBadge(valorCelda || 'Sin rol', 'marca'),
  },
  {
    data: 'estatus_texto',
    className: 'text-center',
    defaultContent: 'Desactivado',
    render: (valorCelda, _tipoRender, filaRegistro) =>
      crearBadgeEstatus(valorCelda || 'Desactivado', {
        estatusActual: filaRegistro.activo ? 1 : Number(filaRegistro.estatus) === 0 ? 0 : 2,
      }),
  },
  {
    data: 'total_permisos',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => crearBadge(`${valorCelda ?? 0}`, 'neutro'),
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
            accion: 'permisos',
            id: filaRegistro.usuario_id,
            etiqueta: 'Permisos',
            icono: 'key-round',
            variante: 'marca',
          },
          {
            accion: 'editar',
            id: filaRegistro.usuario_id,
            etiqueta: 'Editar',
            icono: 'pencil',
            variante: 'zinc',
          },
          filaRegistro.activo
            ? {
                accion: 'desactivar',
                id: filaRegistro.usuario_id,
                etiqueta: 'Desactivar',
                icono: 'user-x',
                variante: 'red',
                separadorSuperior: true,
              }
            : {
                accion: 'activar',
                id: filaRegistro.usuario_id,
                etiqueta: 'Activar',
                icono: 'user-check',
                variante: 'green',
                separadorSuperior: true,
              },
        ],
      }),
  },
];

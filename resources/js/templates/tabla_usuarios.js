import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { crearBotonAccion } from '/js/components/botones/crearBotonAccion.js';
import { crearGrupoBotones } from '/js/components/botones/crearGrupoBotones.js';
import { renderAvatarCircular } from '/js/utils/html.js';

export const columnasTablaUsuarios = () => [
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
          cedula: 'foto_url' in filaRegistro ? null : filaRegistro.cedula_numero || filaRegistro.cedula,
          nombre: valorCelda || 'Usuario',
          claseTamano: 'h-9 w-9',
        })}
        <span class="font-medium text-zinc-900">${valorCelda || '—'}</span>
      </div>
    `,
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
      crearGrupoBotones([
        crearBotonAccion({
          accion: 'permisos',
          id: filaRegistro.usuario_id,
          etiqueta: 'Permisos',
          icono: 'key-round',
          variante: 'marca',
        }),
        crearBotonAccion({
          accion: 'editar',
          id: filaRegistro.usuario_id,
          etiqueta: 'Editar',
          icono: 'pencil',
          variante: 'zinc',
        }),
        filaRegistro.activo
          ? crearBotonAccion({
              accion: 'desactivar',
              id: filaRegistro.usuario_id,
              etiqueta: 'Desactivar',
              icono: 'user-x',
              variante: 'red',
            })
          : crearBotonAccion({
              accion: 'activar',
              id: filaRegistro.usuario_id,
              etiqueta: 'Activar',
              icono: 'user-check',
              variante: 'green',
            }),
      ]),
  },
];

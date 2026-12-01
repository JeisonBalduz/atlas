import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { crearBotonAccion } from '/js/components/botones/crearBotonAccion.js';
import { renderAvatarCircular } from '/js/utils/html.js';

/**
 * Define las columnas DataTables Server-Side para la vista Ficha Técnica.
 */
export const columnasTablaFichaTecnica = () => [
  {
    data: 'foto_url',
    orderable: false,
    searchable: false,
    render: (fotoUrl, _tipoRender, filaRegistro) =>
      renderAvatarCircular({
        src: fotoUrl,
        nombre: filaRegistro.nombre_completo || 'Trabajador',
      }),
  },
  {
    data: 'nombre_completo',
    defaultContent: '—',
    render: (valorCelda, _tipoRender, filaRegistro) => `
      <div class="space-y-0.5">
        <span class="block font-medium text-zinc-900">${valorCelda || '—'}</span>
        <span class="block text-xs text-zinc-500">${filaRegistro.cedula || '—'}</span>
      </div>
    `,
  },
  {
    data: 'dependencia',
    defaultContent: 'Sin asignar',
    render: (valorCelda) => `<span class="text-zinc-700">${valorCelda || 'Sin asignar'}</span>`,
  },
  {
    data: 'departamento',
    defaultContent: 'Sin asignar',
    render: (valorCelda) => `<span class="text-zinc-700">${valorCelda || 'Sin asignar'}</span>`,
  },
  {
    data: 'cargo',
    defaultContent: 'Sin asignar',
    render: (valorCelda) => `<span class="text-zinc-700">${valorCelda || 'Sin asignar'}</span>`,
  },
  {
    data: 'nivel_academico',
    defaultContent: 'Sin registrar',
    render: (valorCelda) => `<span class="text-zinc-700">${valorCelda || 'Sin registrar'}</span>`,
  },
  {
    data: 'carrera',
    defaultContent: 'Sin registrar',
    render: (valorCelda) => `<span class="text-zinc-700">${valorCelda || 'Sin registrar'}</span>`,
  },
  {
    data: 'estatus',
    className: 'text-center',
    defaultContent: 'Sin definir',
    render: (valorCelda, _tipoRender, filaRegistro) =>
      crearBadgeEstatus(valorCelda || 'Sin definir', { estatusActual: filaRegistro.estatus_actual }),
  },
  {
    data: 'edad_texto',
    className: 'text-center',
    defaultContent: '—',
    render: (valorCelda) => `<span class="whitespace-nowrap text-zinc-700">${valorCelda || '—'}</span>`,
  },
  {
    data: 'correo',
    defaultContent: 'Sin correo registrado',
    render: (valorCelda) =>
      valorCelda
        ? `<span class="text-zinc-900 break-all">${valorCelda}</span>`
        : '<span class="text-zinc-500 italic">Sin correo registrado</span>',
  },
  {
    data: null,
    orderable: false,
    searchable: false,
    className: 'text-right',
    render: (valorCelda, tipoRender, filaRegistro) =>
      crearBotonAccion({
        accion: 'descargar-ficha',
        id: Number(filaRegistro.empleado_id || 0),
        etiqueta: 'Descargar Ficha Técnica',
        icono: 'file-down',
        variante: 'marca',
        titulo: `Descargar Ficha Técnica de ${filaRegistro.nombre_completo || 'trabajador'}`,
      }),
  },
];

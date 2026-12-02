import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { crearDropdownAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';

/**
 * Define las columnas DataTables Server-Side para la vista Ficha Técnica.
 */
export const columnasTablaFichaTecnica = () => [
  {
    data: 'nombre_completo',
    defaultContent: '—',
    render: (valorCelda, _tipoRender, filaRegistro) =>
      renderColumnaTrabajador({
        nombre: valorCelda || 'Trabajador',
        cedula: filaRegistro.cedula,
        nivelAcademico: filaRegistro.nivel_academico,
        fotoUrl: filaRegistro.foto_url || null,
        tieneFotoUrlExplicita: 'foto_url' in filaRegistro,
      }),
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
    render: (_valorCelda, _tipoRender, filaRegistro) =>
      crearDropdownAcciones({
        etiqueta: 'Acciones',
        items: [
          {
            accion: 'descargar-ficha',
            id: Number(filaRegistro.empleado_id || 0),
            etiqueta: 'Descargar Ficha Técnica',
            icono: 'file-down',
            variante: 'marca',
            titulo: `Descargar Ficha Técnica de ${filaRegistro.nombre_completo || 'trabajador'}`,
          },
        ],
      }),
  },
];

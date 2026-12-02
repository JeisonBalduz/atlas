import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearDropdownAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';

/**
 * Construye el dropdown negro de acciones para la tabla de ausencias justificadas.
 * @param {Object} filaRegistro
 * @returns {string}
 */
const renderAccionesAusencia = (filaRegistro) =>
  crearDropdownAcciones({
    etiqueta: 'Acciones',
    items: [
      {
        accion: 'mostrar',
        id: filaRegistro.ausencia_id,
        etiqueta: 'Ver',
        icono: 'eye',
        variante: 'marca',
        titulo: `Ver detalle de ${filaRegistro.nombre_completo || 'trabajador'}`,
      },
      {
        accion: 'editar',
        id: filaRegistro.ausencia_id,
        etiqueta: 'Editar',
        icono: 'pencil',
        variante: 'zinc',
        titulo: `Editar ausencia de ${filaRegistro.nombre_completo || 'trabajador'}`,
      },
      {
        accion: 'historial',
        id: filaRegistro.empleado_id,
        etiqueta: 'Historial',
        icono: 'history',
        variante: 'sky',
        separadorSuperior: true,
        titulo: `Ver historial completo de ${filaRegistro.nombre_completo || 'trabajador'}`,
      },
    ],
  });

/**
 * Devuelve la configuración de columnas DataTables para la tabla principal de ausencias.
 * @returns {Array<Object>}
 */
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
    data: 'tipo_texto',
    name: 'tipo_ausencia_descripcion',
    className: 'text-center',
    defaultContent: 'Permiso',
    render: (valorCelda, _tipoRender, filaRegistro) => {
      const badgeHtml = crearBadge(valorCelda || 'Permiso', valorCelda === 'Permiso' ? 'sky' : 'yellow');
      if (!filaRegistro?.familiar_nombre) {
        return badgeHtml;
      }

      return `<div class="flex flex-col items-center gap-1">${badgeHtml}<span class="text-[11px] font-medium text-zinc-500">Familiar: ${filaRegistro.familiar_nombre}</span></div>`;
    },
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
    render: (_valorCelda, _tipoRender, filaRegistro) => renderAccionesAusencia(filaRegistro),
  },
];

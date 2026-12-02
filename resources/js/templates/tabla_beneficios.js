import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { crearDropdownAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';

/**
 * Construye el dropdown negro de acciones para cada fila de beneficios asignados.
 * @param {Object} fila
 * @returns {string}
 */
const renderAccionesBeneficio = (fila) =>
  crearDropdownAcciones({
    etiqueta: 'Acciones',
    items: [
      {
        accion: 'mostrar',
        id: fila.dtbeneficio_id,
        etiqueta: 'Ver',
        icono: 'eye',
        variante: 'marca',
        titulo: `Ver detalle de ${fila.beneficiario || 'beneficiario'}`,
      },
      {
        accion: 'editar',
        id: fila.dtbeneficio_id,
        etiqueta: 'Editar',
        icono: 'pencil',
        variante: 'zinc',
        titulo: `Editar beneficio de ${fila.beneficiario || 'beneficiario'}`,
      },
      fila.estatus === 'Pendiente'
        ? {
            accion: 'aprobar',
            id: fila.dtbeneficio_id,
            etiqueta: 'Aprobar',
            icono: 'check',
            variante: 'green',
            separadorSuperior: true,
            titulo: `Aprobar beneficio de ${fila.beneficiario || 'beneficiario'}`,
          }
        : null,
    ],
  });

export const columnasTablaBeneficios = () => [
  {
    data: 'cedula',
    defaultContent: '—',
    render: (valorCelda) => `<span class="font-medium text-zinc-900 whitespace-nowrap">${valorCelda || '—'}</span>`,
  },
  {
    data: 'beneficiario',
    defaultContent: '—',
    render: (valorCelda, _tipoRender, filaRegistro) =>
      renderColumnaTrabajador({
        nombre: valorCelda || 'Beneficiario',
        cedula: filaRegistro.cedula,
        nivelAcademico: filaRegistro.nivel_academico,
        esFamiliar: Boolean(filaRegistro.es_familiar),
        fotoUrl: filaRegistro.foto_url || null,
        tieneFotoUrlExplicita: 'foto_url' in filaRegistro,
      }),
  },
  {
    data: 'rol_parentesco',
    defaultContent: '—',
    render: (valorCelda) => valorCelda || '—',
  },
  {
    data: 'tipo_beneficio',
    defaultContent: '—',
    render: (valorCelda) => valorCelda || '—',
  },
  {
    data: 'fecha_solicitud',
    defaultContent: '—',
    render: (valorCelda) => `<span class="whitespace-nowrap">${formatearFecha(valorCelda)}</span>`,
  },
  {
    data: 'fecha_aprobada',
    defaultContent: 'Por aprobar',
    render: (valorCelda) => `<span class="whitespace-nowrap">${valorCelda ? formatearFecha(valorCelda) : 'Por aprobar'}</span>`,
  },
  {
    data: 'estatus',
    className: 'text-center',
    defaultContent: 'Pendiente',
    render: (valorCelda) => crearBadgeEstatus(valorCelda || 'Pendiente'),
  },
  {
    data: null,
    orderable: false,
    searchable: false,
    className: 'text-right',
    render: (_valorCelda, _tipoRender, filaRegistro) => renderAccionesBeneficio(filaRegistro),
  },
];

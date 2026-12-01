import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { crearBotonAccion } from '/js/components/botones/crearBotonAccion.js';
import { crearGrupoBotones } from '/js/components/botones/crearGrupoBotones.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';

// Recibe una fila de beneficio asignado; construye los botones de acción (Ver, Editar y Aprobar si está pendiente).
const renderAccionesBeneficio = (fila) =>
  crearGrupoBotones([
    crearBotonAccion({ accion: 'mostrar', id: fila.dtbeneficio_id, etiqueta: 'Ver', icono: 'eye', variante: 'marca' }),
    crearBotonAccion({
      accion: 'editar',
      id: fila.dtbeneficio_id,
      etiqueta: 'Editar',
      icono: 'pencil',
      variante: 'zinc',
      titulo: `Editar beneficio de ${fila.beneficiario || 'beneficiario'}`,
    }),
    fila.estatus === 'Pendiente'
      ? crearBotonAccion({ accion: 'aprobar', id: fila.dtbeneficio_id, etiqueta: 'Aprobar', icono: 'check', variante: 'green' })
      : '',
  ]);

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

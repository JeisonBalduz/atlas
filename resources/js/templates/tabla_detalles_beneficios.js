import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import {
  construirSubtablaHistorial,
  crearColumnaDespliegue,
} from '/js/components/tabla/filaDesplegable.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';
import { escaparHtml } from '/js/utils/html.js';

/**
 * Columnas DataTables para la vista agrupada de Detalles de Beneficios (fila padre = Titular).
 *
 * @returns {Array<Object>}
 */
export const columnasTablaDetallesBeneficios = () => [
  crearColumnaDespliegue(),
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
    data: 'cedula',
    defaultContent: '—',
    render: (valorCelda) => `<span class="font-medium text-zinc-900 whitespace-nowrap">${escaparHtml(valorCelda || '—')}</span>`,
  },
  {
    data: 'cargo',
    defaultContent: 'Sin asignar',
    render: (valorCelda, _tipoRender, filaRegistro) => `
      <div class="min-w-44">
        <span class="block text-zinc-900">${escaparHtml(valorCelda || 'Sin asignar')}</span>
        <span class="block text-xs text-zinc-500">${escaparHtml(filaRegistro.departamento || 'Sin asignar')} · ${escaparHtml(filaRegistro.dependencia || 'Sin asignar')}</span>
      </div>
    `,
  },
  {
    data: 'total_propios',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => crearBadge(`${Number(valorCelda ?? 0)}`, 'marca'),
  },
  {
    data: 'total_familiares',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => {
      const cantidad = Number(valorCelda ?? 0);
      return cantidad > 0
        ? crearBadge(`${cantidad}`, 'sky')
        : '<span class="text-xs text-zinc-400">0</span>';
    },
  },
  {
    data: 'total_aprobados',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => crearBadge(`${Number(valorCelda ?? 0)}`, 'green'),
  },
  {
    data: 'total_pendientes',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => {
      const cantidad = Number(valorCelda ?? 0);
      return cantidad > 0
        ? crearBadge(`${cantidad}`, 'yellow')
        : '<span class="text-xs text-zinc-400">0</span>';
    },
  },
  {
    data: 'ultima_solicitud',
    defaultContent: '—',
    render: (valorCelda) => `<span class="whitespace-nowrap">${formatearFecha(valorCelda)}</span>`,
  },
];

/**
 * Renderiza la sub-tabla desplegable con el historial completo de beneficios propios y familiares del trabajador.
 *
 * @param {Object} registroEmpleado
 * @returns {string}
 */
export const renderSubtablaHistorialBeneficios = (registroEmpleado = {}) => {
  const historial = Array.isArray(registroEmpleado.historial) ? registroEmpleado.historial : [];

  const filas = historial.map((item) => {
    const destinatarioHtml = item.es_familiar
      ? `<div><p class="font-semibold text-zinc-900">${escaparHtml(item.beneficiario || 'Familiar')}</p><p class="text-[11px] text-zinc-500">${escaparHtml(item.rol_parentesco || 'Familiar')} · ${escaparHtml(item.beneficiario_cedula || '')}</p></div>`
      : `<div>${crearBadge('Titular', 'neutro')}</div>`;

    return [
      `<span class="font-semibold text-zinc-900">${escaparHtml(item.tipo_beneficio || '—')}</span>`,
      destinatarioHtml,
      `<span class="whitespace-nowrap">${formatearFecha(item.fecha_solicitud)}</span>`,
      `<span class="whitespace-nowrap">${item.fecha_aprobada ? formatearFecha(item.fecha_aprobada) : '—'}</span>`,
      crearBadgeEstatus(item.estatus || 'Pendiente'),
    ];
  });

  return construirSubtablaHistorial({
    titulo: `Beneficios asignados (${historial.length})`,
    columnas: [
      { etiqueta: 'Beneficio' },
      { etiqueta: 'Destinatario / Parentesco' },
      { etiqueta: 'Fecha solicitud' },
      { etiqueta: 'Fecha aprobación' },
      { etiqueta: 'Estatus', clase: 'text-center' },
    ],
    filas,
    mensajeVacio: 'El titular no posee asignaciones bajo los filtros seleccionados.',
  });
};

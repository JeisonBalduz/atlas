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
 * Columnas DataTables para la vista general agrupada por empleado de Detalles de Vacaciones.
 *
 * @returns {Array<Object>}
 */
export const columnasTablaDetallesVacaciones = () => [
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
    data: 'total_periodos',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => `<span class="font-bold text-zinc-900 whitespace-nowrap">${Number(valorCelda ?? 0)}</span>`,
  },
  {
    data: 'dias_correspondientes',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => `<span class="font-semibold text-zinc-900">${Number(valorCelda ?? 0)} días</span>`,
  },
  {
    data: 'dias_disfrutados',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => `<span class="font-medium text-zinc-700">${Number(valorCelda ?? 0)}</span>`,
  },
  {
    data: 'dias_pendientes',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => `<span class="font-semibold text-marca-800">${Number(valorCelda ?? 0)}</span>`,
  },
  {
    data: 'estado_vacaciones',
    className: 'text-center',
    defaultContent: 'Abiertas',
    render: (valorCelda) => crearBadgeEstatus(valorCelda || 'Abiertas'),
  },
];

/**
 * Renderiza la sub-tabla desplegable con el historial de períodos vacacionales y solicitudes del empleado.
 *
 * @param {Object} registroEmpleado
 * @returns {string}
 */
export const renderSubtablaHistorialVacaciones = (registroEmpleado = {}) => {
  const periodos = Array.isArray(registroEmpleado.historial) ? registroEmpleado.historial : [];
  const solicitudes = Array.isArray(registroEmpleado.solicitudes) ? registroEmpleado.solicitudes : [];

  const filasPeriodos = periodos.map((periodoItem) => {
    const modalidad = periodoItem.modalidad || (periodoItem.es_colectiva ? 'Colectiva' : periodoItem.es_semana_santa ? 'Semana Santa' : 'Individual');
    const varianteModalidad = modalidad === 'Colectiva' ? 'sky' : modalidad === 'Semana Santa' ? 'yellow' : 'marca';
    const fechaInicioTexto = periodoItem.fecha_inicio ? formatearFecha(periodoItem.fecha_inicio) : '—';
    const fechaFinTexto = periodoItem.fecha_fin ? formatearFecha(periodoItem.fecha_fin) : '—';
    return [
      `<span class="font-bold text-zinc-900">${escaparHtml(String(periodoItem.periodo ?? '—'))}</span>`,
      crearBadge(modalidad, varianteModalidad),
      `<span class="whitespace-nowrap text-zinc-700">${escaparHtml(fechaInicioTexto)}</span>`,
      `<span class="whitespace-nowrap text-zinc-700">${escaparHtml(fechaFinTexto)}</span>`,
      `<span class="font-semibold text-zinc-900">${Number(periodoItem.dias_correspondientes ?? 0)} días</span>`,
      `<span>${Number(periodoItem.dias_disfrutados ?? 0)} días</span>`,
      `<span class="font-semibold text-marca-800">${Number(periodoItem.dias_pendientes ?? 0)} días</span>`,
      crearBadgeEstatus(periodoItem.estatus_disfrute || periodoItem.estado_vacaciones || 'Abiertas'),
    ];
  });

  const btnHistorialIndividual = `
    <button
      type="button"
      data-abrir-historial-emp="${Number(registroEmpleado.empleado_id ?? 0)}"
      class="inline-flex items-center gap-1.5 rounded-lg bg-zinc-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-zinc-800 transition-colors cursor-pointer"
    >
      <i data-lucide="history" class="h-3.5 w-3.5" aria-hidden="true"></i>
      <span>Historial Individual</span>
    </button>
  `;

  const subtablaPeriodos = construirSubtablaHistorial({
    titulo: `Períodos vacacionales (${periodos.length})`,
    accionesHtml: btnHistorialIndividual,
    columnas: [
      { etiqueta: 'Año', clase: 'text-center' },
      { etiqueta: 'Modalidad', clase: 'text-center' },
      { etiqueta: 'Fecha inicio' },
      { etiqueta: 'Fecha fin' },
      { etiqueta: 'Correspondientes', clase: 'text-center' },
      { etiqueta: 'Disfrutados', clase: 'text-center' },
      { etiqueta: 'Pendientes', clase: 'text-center' },
      { etiqueta: 'Estatus', clase: 'text-center' },
    ],
    filas: filasPeriodos,
    mensajeVacio: 'Sin períodos vacacionales registrados bajo los filtros actuales.',
  });

  if (solicitudes.length === 0) {
    return subtablaPeriodos;
  }

  const filasSolicitudes = solicitudes.map((solItem) => [
    `<span class="font-semibold text-zinc-900">#${Number(solItem.solicitud_vacaciones_id ?? 0)}</span>`,
    `<span class="whitespace-nowrap">${formatearFecha(solItem.fecha_inicio)}</span>`,
    `<span class="whitespace-nowrap">${formatearFecha(solItem.fecha_final)}</span>`,
    `<span class="font-medium text-zinc-900">${Number(solItem.dias_solicitado ?? 0)} días</span>`,
    crearBadgeEstatus(solItem.estatus_aprobacion || solItem.estatus_descripcion || 'Pendiente'),
    crearBadgeEstatus(solItem.estatus_disfrute || 'Abiertas'),
  ]);

  const subtablaSolicitudes = construirSubtablaHistorial({
    titulo: `Solicitudes individuales (${solicitudes.length})`,
    columnas: [
      { etiqueta: 'Solicitud' },
      { etiqueta: 'Fecha inicio' },
      { etiqueta: 'Fecha fin' },
      { etiqueta: 'Días', clase: 'text-center' },
      { etiqueta: 'Estatus aprobación', clase: 'text-center' },
      { etiqueta: 'Estatus disfrute', clase: 'text-center' },
    ],
    filas: filasSolicitudes,
  });

  return `<div class="space-y-3">${subtablaPeriodos}${subtablaSolicitudes}</div>`;
};

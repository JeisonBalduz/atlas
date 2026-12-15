import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBotonAccion } from '/js/components/botones/crearBotonAccion.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import {
  construirSubtablaHistorial,
  crearColumnaDespliegue,
} from '/js/components/tabla/filaDesplegable.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';
import { escaparHtml } from '/js/utils/html.js';

/**
 * Columnas DataTables para la vista agrupada de Detalles de Ausencias (fila padre = Empleado).
 *
 * @returns {Array<Object>}
 */
export const columnasTablaDetallesAusencias = () => [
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
    data: 'total_permisos',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => crearBadge(`${Number(valorCelda ?? 0)}`, 'sky'),
  },
  {
    data: 'total_reposos',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => crearBadge(`${Number(valorCelda ?? 0)}`, 'yellow'),
  },
  {
    data: 'total_por_familiar',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => {
      const cantidad = Number(valorCelda ?? 0);
      return cantidad > 0
        ? crearBadge(`${cantidad} fam.`, 'green')
        : '<span class="text-xs text-zinc-400">0</span>';
    },
  },
  {
    data: 'total_dias',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => `<span class="font-semibold text-zinc-900">${Number(valorCelda ?? 0)} d</span>`,
  },
  {
    data: 'ultima_fecha_fin',
    defaultContent: '—',
    render: (valorCelda) => `<span class="whitespace-nowrap">${formatearFecha(valorCelda)}</span>`,
  },
];

/**
 * Renderiza la sub-tabla desplegable con el historial completo de permisos, reposos,
 * indicador de familiar + parentesco y línea temporal de extensiones del empleado.
 *
 * @param {Object} registroEmpleado
 * @returns {string}
 */
export const renderSubtablaHistorialAusencias = (registroEmpleado = {}) => {
  const registros = Array.isArray(registroEmpleado.registros) ? registroEmpleado.registros : [];

  const filas = registros.map((ausenciaItem) => {
    const esPermiso = ausenciaItem.tipo_texto === 'Permiso';
    const destinatarioHtml =
      ausenciaItem.es_familiar && ausenciaItem.familiar
        ? `<div class="space-y-0.5">${crearBadge('Por familiar', 'yellow')}<p class="text-[11px] font-medium text-zinc-700">${escaparHtml(ausenciaItem.familiar.nombre_completo || 'Familiar')} (${escaparHtml(ausenciaItem.familiar.parentesco || 'Familiar')})</p></div>`
        : crearBadge('Titular', 'neutro');

    const tieneHistorial = Array.isArray(ausenciaItem.historial) && ausenciaItem.historial.length > 0;
    const historialEventos = tieneHistorial
      ? crearBotonAccion({
          accion: 'ver-historial-ausencia',
          id: String(ausenciaItem.ausencia_id ?? ''),
          etiqueta: 'Historial',
          icono: 'history',
          variante: 'zinc',
          titulo: 'Ver historial completo',
        })
      : '<span class="text-xs text-zinc-400">Sin eventos</span>';

    return [
      crearBadge(escaparHtml(ausenciaItem.tipo_texto || 'Permiso'), esPermiso ? 'sky' : 'yellow'),
      `<div class="min-w-40"><p class="font-semibold text-zinc-900">${escaparHtml(ausenciaItem.tipo_catalogo || '—')}</p>${ausenciaItem.detalle ? `<p class="text-[11px] text-zinc-500">${escaparHtml(ausenciaItem.detalle)}</p>` : ''}</div>`,
      destinatarioHtml,
      `<span class="whitespace-nowrap">${formatearFecha(ausenciaItem.fecha_inicio)}</span>`,
      `<span class="whitespace-nowrap">${formatearFecha(ausenciaItem.fecha_fin)}</span>`,
      `<span class="font-semibold text-zinc-900">${Number(ausenciaItem.dias_ausencia ?? 0)}</span>`,
      historialEventos,
    ];
  });

  return construirSubtablaHistorial({
    titulo: `Ausencias registradas (${registros.length})`,
    columnas: [
      { etiqueta: 'Tipo', clase: 'text-center' },
      { etiqueta: 'Categoría y Detalle' },
      { etiqueta: 'Alcance / Familiar' },
      { etiqueta: 'Inicio' },
      { etiqueta: 'Fin' },
      { etiqueta: 'Días', clase: 'text-center' },
      { etiqueta: 'Historial', clase: 'text-center' },
    ],
    filas,
    mensajeVacio: 'El trabajador no posee ausencias bajo los filtros seleccionados.',
  });
};

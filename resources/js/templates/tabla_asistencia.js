import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { crearDropdownAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import { formatearFecha, formatearHora12h } from '/js/utils/formatearFecha.js';

/**
 * Construye el dropdown negro sólido de acciones para cada fila de asistencia.
 * Incluye "Ver" siempre y "Finalizar" únicamente si la jornada aún no tiene hora de salida.
 */
const renderAccionesAsistencia = (filaRegistro) => {
  const yaFinalizo = Boolean(String(filaRegistro.hora_salida || '').trim());
  const opciones = [
    {
      accion: 'mostrar',
      id: filaRegistro.dtasistencia_id,
      etiqueta: 'Ver',
      icono: 'eye',
      variante: 'marca',
      titulo: `Ver detalle de jornada de ${filaRegistro.nombre_completo || 'trabajador'}`,
    },
  ];

  if (!yaFinalizo) {
    opciones.push({
      accion: 'finalizar',
      id: filaRegistro.dtasistencia_id,
      etiqueta: 'Finalizar',
      icono: 'log-out',
      variante: 'green',
      separadorSuperior: true,
      titulo: `Finalizar jornada actual de ${filaRegistro.nombre_completo || 'trabajador'}`,
    });
  }

  return crearDropdownAcciones({
    etiqueta: 'Acciones',
    icono: 'ellipsis-vertical',
    variante: 'zinc',
    items: opciones,
  });
};

export const columnasTablaAsistencia = () => [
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
        nombre: valorCelda || 'Trabajador',
        cedula: filaRegistro.cedula,
        nivelAcademico: filaRegistro.nivel_academico,
        fotoUrl: filaRegistro.foto_url || null,
        tieneFotoUrlExplicita: 'foto_url' in filaRegistro,
      }),
  },
  {
    data: 'departamento',
    defaultContent: '—',
    render: (valorCelda) => `<span class="text-zinc-600">${valorCelda || '—'}</span>`,
  },
  {
    data: 'turno',
    className: 'text-center',
    defaultContent: 'Diurno',
    render: (valorCelda) => crearBadge(valorCelda || 'Diurno', 'sky'),
  },
  {
    data: 'fecha',
    defaultContent: '—',
    render: (valorCelda, tipoRender, filaRegistro) => {
      // [ORDEN_DESC_ASISTENCIA] Ordenar por ID descendente para que el último registro creado sea siempre el primero
      if (tipoRender === 'sort' || tipoRender === 'type') {
        return Number(filaRegistro.dtasistencia_id ?? 0);
      }
      const fechaTexto = filaRegistro.fecha_inicio || formatearFecha(valorCelda);
      const hora12 = filaRegistro.hora_entrada_12h || formatearHora12h(filaRegistro.hora_entrada);
      return `
        <div class="whitespace-nowrap">
          <span class="block text-xs font-medium text-zinc-500">${fechaTexto}</span>
          <span class="block text-sm font-semibold text-zinc-900">${hora12}</span>
        </div>
      `;
    },
  },
  {
    data: 'hora_salida',
    defaultContent: '',
    render: (valorCelda, _tipoRender, filaRegistro) => {
      if (!valorCelda) {
        return '<span class="text-xs text-zinc-400">Pendiente</span>';
      }
      const fechaTexto = filaRegistro.fecha_fin || formatearFecha(filaRegistro.fecha_salida || filaRegistro.fecha);
      const hora12 = filaRegistro.hora_salida_12h || formatearHora12h(valorCelda);
      return `
        <div class="whitespace-nowrap">
          <span class="block text-xs font-medium text-zinc-500">${fechaTexto}</span>
          <span class="block text-sm font-semibold text-zinc-900">${hora12}</span>
        </div>
      `;
    },
  },
  {
    data: 'estado_jornada',
    className: 'text-center',
    defaultContent: 'En jornada',
    render: (valorCelda) => crearBadgeEstatus(valorCelda || 'En jornada'),
  },
  {
    data: null,
    orderable: false,
    searchable: false,
    className: 'text-right',
    render: (_valorCelda, _tipoRender, filaRegistro) => renderAccionesAsistencia(filaRegistro),
  },
];

import { crearBadgeEstatus, resolverVarianteEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { crearDropdownAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import { formatearFecha, parsearFechaFlexible } from '/js/utils/formatearFecha.js';

/**
 * Resuelve la variante de color del badge de estatus vacacional.
 * @param {string} estatus
 * @returns {string}
 */
export const varianteEstatusVacaciones = (estatus) => resolverVarianteEstatus(estatus);

/**
 * Construye el dropdown negro de acciones para cada solicitud de vacaciones.
 * @param {Object} fila
 * @param {boolean} [esAdmin=false]
 * @returns {string}
 */
const renderAccionesVacaciones = (fila, esAdmin = false) => {
  const id = fila.solicitud_vacaciones_id;
  const estatusNum = Number(fila.estatus);
  const requiereGerencia = Boolean(fila.requiere_gerencia ?? fila.gerencia);
  const items = [
    {
      accion: 'mostrar',
      id,
      etiqueta: 'Ver',
      icono: 'eye',
      variante: 'marca',
      titulo: `Ver detalle de solicitud #${id}`,
    },
  ];

  if (!esAdmin) {
    return crearDropdownAcciones({ etiqueta: 'Acciones', items });
  }

  items.push({
    accion: 'editar',
    id,
    etiqueta: 'Editar',
    icono: 'pencil',
    variante: 'zinc',
    titulo: `Editar solicitud #${id}`,
  });

  items.push({
    accion: 'aprobar-rrhh',
    id,
    etiqueta: 'Aprobar (Recursos Humanos)',
    icono: 'check',
    variante: 'green',
    separadorSuperior: true,
    deshabilitado: estatusNum === 2 || estatusNum === 4 || estatusNum === 0 || estatusNum === 6 || estatusNum === 7,
    titulo: 'Aprobar solicitud por Recursos Humanos',
  });

  if (requiereGerencia) {
    const habilitadoGerencia = estatusNum === 2;
    items.push({
      accion: 'aprobar-gerencia',
      id,
      etiqueta: 'Aprobar (Gerencia)',
      icono: 'shield-check',
      variante: 'sky',
      deshabilitado: !habilitadoGerencia,
      titulo: habilitadoGerencia
        ? 'Aprobar solicitud por Gerencia'
        : 'Disponible después de la aprobación de Recursos Humanos',
    });
  }

  items.push({
    accion: 'negar-rrhh',
    id,
    etiqueta: 'Negar (Recursos Humanos)',
    icono: 'x',
    variante: 'red',
    separadorSuperior: true,
    deshabilitado: estatusNum === 3 || estatusNum === 0 || estatusNum === 6 || estatusNum === 7,
    titulo: 'Negar solicitud por Recursos Humanos',
  });

  if (requiereGerencia) {
    const puedeNegarGerencia = estatusNum === 2 || estatusNum === 4;
    items.push({
      accion: 'negar-gerencia',
      id,
      etiqueta: 'Negar (Gerencia)',
      icono: 'shield-x',
      variante: 'red',
      deshabilitado: !puedeNegarGerencia,
      titulo: puedeNegarGerencia
        ? 'Negar solicitud por Gerencia'
        : 'Disponible después de la aprobación de Recursos Humanos',
    });
  }

  items.push({
    accion: 'suspender',
    id,
    etiqueta: 'Suspender',
    icono: 'pause-circle',
    variante: 'yellow',
    separadorSuperior: true,
    deshabilitado: estatusNum === 6 || estatusNum === 7 || estatusNum === 0,
    titulo: 'Suspender vacaciones y reintegrar días',
  });

  return crearDropdownAcciones({ etiqueta: 'Acciones', items });
};

export const columnasTablaVacaciones = (esAdmin = false) => [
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
    render: (valorCelda) => `<span class="font-medium text-zinc-900 whitespace-nowrap">${valorCelda || '—'}</span>`,
  },
  {
    data: 'dias_solicitado',
    className: 'text-center',
    defaultContent: '0',
    render: (valorCelda) => `<span class="font-semibold text-zinc-900">${valorCelda ?? 0}</span>`,
  },
  {
    data: 'fecha_inicio',
    defaultContent: '—',
    render: (valorCelda, tipoRender) => {
      if (tipoRender === 'sort' || tipoRender === 'type') {
        return parsearFechaFlexible(valorCelda)?.iso || String(valorCelda || '');
      }
      return `<span class="whitespace-nowrap">${formatearFecha(valorCelda)}</span>`;
    },
  },
  {
    data: 'fecha_final',
    defaultContent: '—',
    render: (valorCelda, tipoRender) => {
      if (tipoRender === 'sort' || tipoRender === 'type') {
        return parsearFechaFlexible(valorCelda)?.iso || String(valorCelda || '');
      }
      return `<span class="whitespace-nowrap">${formatearFecha(valorCelda)}</span>`;
    },
  },
  {
    data: 'estatus_descripcion',
    className: 'text-center',
    defaultContent: 'Pendiente',
    render: (valorCelda) => crearBadgeEstatus(valorCelda || 'Pendiente'),
  },
  {
    data: null,
    orderable: false,
    searchable: false,
    className: 'text-right',
    render: (_valorCelda, _tipoRender, filaRegistro) => renderAccionesVacaciones(filaRegistro, esAdmin),
  },
];

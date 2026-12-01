import { crearBadgeEstatus, resolverVarianteEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { crearBotonAccion } from '/js/components/botones/crearBotonAccion.js';
import { crearGrupoBotones } from '/js/components/botones/crearGrupoBotones.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';
import { renderAvatarCircular } from '/js/utils/html.js';

export const varianteEstatusVacaciones = (estatus) => resolverVarianteEstatus(estatus);

const renderAccionesVacaciones = (fila, esAdmin = false) => {
  const id = fila.solicitud_vacaciones_id;
  const estatusNum = Number(fila.estatus);
  const botones = [
    crearBotonAccion({
      accion: 'mostrar',
      id,
      etiqueta: 'Ver',
      icono: 'eye',
      variante: 'marca',
    }),
  ];

  if (!esAdmin) {
    return crearGrupoBotones(botones);
  }

  botones.push(
    crearBotonAccion({
      accion: 'aprobar-rrhh',
      id,
      etiqueta: 'RRHH',
      titulo: 'Aprobar (Recursos Humanos)',
      icono: 'check',
      variante: 'green',
      deshabilitado: estatusNum === 2 || estatusNum === 4,
    }),
    crearBotonAccion({
      accion: 'aprobar-gerencia',
      id,
      etiqueta: 'Gerencia',
      titulo: 'Aprobar (Gerencia)',
      icono: 'shield-check',
      variante: 'sky',
      deshabilitado: estatusNum === 4,
    }),
    crearBotonAccion({
      accion: 'suspender',
      id,
      etiqueta: 'Suspender',
      titulo: 'Suspender vacaciones y reintegrar días',
      icono: 'pause-circle',
      variante: 'yellow',
      deshabilitado: estatusNum === 6 || estatusNum === 0,
    }),
    crearBotonAccion({
      accion: 'editar',
      id,
      etiqueta: 'Editar',
      icono: 'pencil',
      variante: 'zinc',
    })
  );

  return crearGrupoBotones(botones);
};

export const columnasTablaVacaciones = (esAdmin = false) => [
  {
    data: 'nombre_completo',
    defaultContent: '—',
    render: (valorCelda, _tipoRender, filaRegistro) => `
      <div class="flex items-center gap-3 min-w-44">
        ${renderAvatarCircular({
          src: filaRegistro.foto_url || null,
          cedula: 'foto_url' in filaRegistro ? null : filaRegistro.cedula,
          nombre: valorCelda || 'Trabajador',
          claseTamano: 'h-9 w-9',
        })}
        <span class="font-medium text-zinc-900">${valorCelda || '—'}</span>
      </div>
    `,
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
    render: (valorCelda) => `<span class="whitespace-nowrap">${formatearFecha(valorCelda)}</span>`,
  },
  {
    data: 'fecha_final',
    defaultContent: '—',
    render: (valorCelda) => `<span class="whitespace-nowrap">${formatearFecha(valorCelda)}</span>`,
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

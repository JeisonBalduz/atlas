import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import { escaparHtml } from '/js/utils/html.js';

/**
 * Columnas DataTables para la vista general de Detalles de Vacaciones y Colectivas.
 */
export const columnasTablaDetallesVacaciones = () => [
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
        <span class="block text-xs text-zinc-500">${escaparHtml(filaRegistro.departamento || 'Sin asignar')}</span>
      </div>
    `,
  },
  {
    data: 'periodo',
    className: 'text-center',
    defaultContent: '—',
    render: (valorCelda) => `<span class="font-bold text-zinc-900 whitespace-nowrap">${escaparHtml(String(valorCelda ?? '—'))}</span>`,
  },
  {
    data: 'es_colectiva',
    className: 'text-center',
    defaultContent: 'Individual',
    render: (esColectiva) =>
      crearBadge(esColectiva ? 'Colectiva' : 'Individual', esColectiva ? 'sky' : 'marca'),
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

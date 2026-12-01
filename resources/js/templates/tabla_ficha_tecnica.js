import { crearBadge } from '/js/components/badge/crearBadge.js';
import { renderAvatarCircular } from '/js/utils/html.js';

// Resuelve la variante visual del badge según el estatus laboral o actual del trabajador.
const variantePorEstatus = (estatusTexto, estatusActual) => {
  const texto = String(estatusTexto || '').toLowerCase();
  if (Number(estatusActual) === 0) return 'red';
  if (texto.includes('jubilad')) return 'sky';
  if (texto.includes('pendiente')) return 'yellow';
  return 'green';
};

/**
 * Define las columnas DataTables Server-Side para la vista Ficha Técnica.
 */
export const columnasTablaFichaTecnica = () => [
  {
    data: 'foto_url',
    orderable: false,
    searchable: false,
    render: (fotoUrl, _t, fila) =>
      renderAvatarCircular({
        src: fotoUrl,
        nombre: fila.nombre_completo || 'Trabajador',
      }),
  },
  {
    data: 'nombre_completo',
    render: (valor, _t, fila) => `
      <div class="space-y-0.5">
        <span class="block font-medium text-zinc-900">${valor || '—'}</span>
        <span class="block text-xs text-zinc-500">${fila.cedula || '—'}</span>
      </div>
    `,
  },
  {
    data: 'dependencia',
    render: (valor) => `<span class="text-zinc-700">${valor || 'Sin asignar'}</span>`,
  },
  {
    data: 'departamento',
    render: (valor) => `<span class="text-zinc-700">${valor || 'Sin asignar'}</span>`,
  },
  {
    data: 'cargo',
    render: (valor) => `<span class="text-zinc-700">${valor || 'Sin asignar'}</span>`,
  },
  {
    data: 'estatus',
    className: 'text-center',
    render: (valor, _t, fila) =>
      crearBadge(valor || 'Sin definir', variantePorEstatus(valor, fila.estatus_actual)),
  },
  {
    data: 'edad_texto',
    className: 'text-center',
    render: (valor) => `<span class="whitespace-nowrap text-zinc-700">${valor || '—'}</span>`,
  },
  {
    data: 'correo',
    render: (valor) =>
      valor
        ? `<span class="text-zinc-900 break-all">${valor}</span>`
        : '<span class="text-zinc-500 italic">Sin correo registrado</span>',
  },
  {
    data: null,
    orderable: false,
    searchable: false,
    className: 'text-right',
    render: (_d, _t, fila) => `
      <button
        type="button"
        data-accion="descargar-ficha"
        data-id="${Number(fila.empleado_id || 0)}"
        class="inline-flex w-full sm:w-auto items-center justify-center gap-1.5 rounded-xl bg-marca px-3.5 py-2 text-xs font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all hover:bg-marca-700 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 whitespace-nowrap cursor-pointer"
      >
        <i data-lucide="file-down" class="h-3.5 w-3.5 shrink-0" aria-hidden="true"></i>
        <span>Descargar Ficha Técnica</span>
      </button>
    `,
  },
];

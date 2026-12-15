/**
 * Mapas de clases compartidos de la paleta institucional Atlas para todos los componentes UI.
 */

export const ESTILOS_BADGE = {
  green: 'bg-green-600 border border-green-600 text-white font-semibold',
  red: 'bg-red-600 border border-red-600 text-white font-semibold',
  yellow: 'bg-yellow-400 border border-yellow-400 text-zinc-900 font-semibold',
  sky: 'bg-sky-600 border border-sky-600 text-white font-semibold',
  marca: 'bg-marca border border-marca text-white font-semibold',
  neutro: 'bg-zinc-700 border border-zinc-700 text-white font-semibold',
};

export const ESTILOS_BADGE_SUAVE = {
  green: 'bg-green-50 border border-green-200 text-green-800',
  red: 'bg-red-50 border border-red-200 text-red-800',
  yellow: 'bg-yellow-50 border border-yellow-200 text-yellow-800',
  sky: 'bg-sky-50 border border-sky-200 text-sky-800',
  marca: 'bg-marca-50 border border-marca-200 text-marca-800',
  neutro: 'bg-slate-50 border border-slate-200 text-zinc-800',
};

export const ESTILOS_ALERTA = {
  red: {
    caja: 'border-red-200 bg-red-50 text-red-800',
    icono: 'text-red-700',
  },
  green: {
    caja: 'border-green-200 bg-green-50 text-green-800',
    icono: 'text-green-700',
  },
  yellow: {
    caja: 'border-yellow-200 bg-yellow-50 text-yellow-900',
    icono: 'text-yellow-800',
  },
  sky: {
    caja: 'border-sky-200 bg-sky-50 text-sky-800',
    icono: 'text-sky-700',
  },
};

export const VARIANTES_BOTON_MODAL = {
  marca: ['bg-marca', 'text-white', 'hover:bg-marca-700', 'hover:-translate-y-0.5', 'focus:ring-marca-500'],
  negro: ['bg-zinc-900', 'text-white', 'hover:bg-zinc-800', 'hover:-translate-y-0.5', 'focus:ring-zinc-900'],
  red: ['bg-red-600', 'text-white', 'hover:bg-red-700', 'hover:-translate-y-0.5', 'focus:ring-red-500'],
  green: ['bg-green-600', 'text-white', 'hover:bg-green-700', 'hover:-translate-y-0.5', 'focus:ring-green-500'],
  secundario: ['bg-slate-200', 'text-zinc-900', 'hover:bg-slate-300', 'hover:-translate-y-0.5', 'focus:ring-marca-500'],
};

export const VARIANTES_BOTON_ACCION = {
  zinc: 'bg-zinc-900 hover:bg-zinc-800 text-white focus:ring-zinc-900',
  marca: 'bg-marca hover:bg-marca-700 text-white focus:ring-marca-500',
  red: 'bg-red-600 hover:bg-red-700 text-white focus:ring-red-500',
  green: 'bg-green-600 hover:bg-green-700 text-white focus:ring-green-500',
  yellow: 'bg-yellow-400 hover:bg-yellow-500 text-zinc-900 focus:ring-yellow-500',
  sky: 'bg-sky-600 hover:bg-sky-700 text-white focus:ring-sky-500',
  secundario: 'bg-slate-200 hover:bg-slate-300 text-zinc-900 focus:ring-marca-500',
};

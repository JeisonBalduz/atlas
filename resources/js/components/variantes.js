/**
 * Mapas de clases compartidos de la paleta institucional Atlas para todos los componentes UI.
 */

export const ESTILOS_BADGE = {
  green: 'bg-green-600 text-white font-semibold',
  red: 'bg-red-600 text-white font-semibold',
  yellow: 'bg-yellow-600 text-white font-semibold',
  sky: 'bg-sky-600 text-white font-semibold',
  marca: 'bg-marca text-white font-semibold',
  neutro: 'bg-grafito-800 text-white font-semibold',
};

export const ESTILOS_BADGE_SUAVE = {
  green: 'bg-green-50 border border-green-200 text-green-800 font-semibold',
  red: 'bg-red-50 border border-red-200 text-red-800 font-semibold',
  yellow: 'bg-yellow-50 border border-yellow-200 text-yellow-900 font-semibold',
  sky: 'bg-sky-50 border border-sky-200 text-sky-800 font-semibold',
  marca: 'bg-marca-50 border border-marca-200 text-marca-800 font-semibold',
  neutro: 'bg-slate-50 border border-slate-200 text-zinc-700 font-semibold',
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
  marca: ['bg-marca', 'text-white', 'hover:bg-marca-700', 'hover:-translate-y-0.5', 'active:scale-[0.975]', 'focus:ring-marca-500'],
  negro: ['bg-grafito-950', 'text-white', 'hover:bg-grafito-800', 'hover:-translate-y-0.5', 'active:scale-[0.975]', 'focus:ring-grafito-700'],
  red: ['bg-red-600', 'text-white', 'hover:bg-red-700', 'hover:-translate-y-0.5', 'active:scale-[0.975]', 'focus:ring-red-500'],
  green: ['bg-green-600', 'text-white', 'hover:bg-green-700', 'hover:-translate-y-0.5', 'active:scale-[0.975]', 'focus:ring-green-500'],
  secundario: ['bg-white', 'border', 'border-slate-200', 'text-zinc-700', 'hover:bg-slate-100', 'hover:text-zinc-900', 'active:scale-[0.975]', 'focus:ring-marca-500'],
};

export const VARIANTES_BOTON_ACCION = {
  zinc: 'bg-grafito-950 hover:bg-grafito-800 text-white focus:ring-grafito-700',
  marca: 'bg-marca hover:bg-marca-700 text-white focus:ring-marca-500',
  red: 'bg-red-600 hover:bg-red-700 text-white focus:ring-red-500',
  green: 'bg-green-600 hover:bg-green-700 text-white focus:ring-green-500',
  yellow: 'bg-yellow-600 hover:bg-yellow-700 text-white focus:ring-yellow-600',
  sky: 'bg-sky-600 hover:bg-sky-700 text-white focus:ring-sky-500',
  secundario: 'bg-white border border-slate-200 hover:bg-slate-100 text-zinc-700 focus:ring-marca-500',
};

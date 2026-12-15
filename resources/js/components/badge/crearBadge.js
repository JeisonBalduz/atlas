import { ESTILOS_BADGE, ESTILOS_BADGE_SUAVE } from '/js/components/variantes.js';
import { escaparHtml } from '/js/utils/html.js';

/**
 * Genera un badge semántico siguiendo la paleta institucional de Atlas.
 * Por defecto usa colores sólidos; con `{ solido: false }` usa la regla suave 50/200/800.
 * @param {string} texto
 * @param {'green'|'red'|'yellow'|'sky'|'marca'|'neutro'} [variante='neutro']
 * @param {{ solido?: boolean }} [opciones={}]
 * @returns {string}
 */
export const crearBadge = (texto, variante = 'neutro', opciones = {}) => {
  const mapa = opciones?.solido === false ? ESTILOS_BADGE_SUAVE : ESTILOS_BADGE;
  const clase = mapa[variante] || mapa.neutro;
  return `<span class="inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-medium whitespace-nowrap ${clase}">${escaparHtml(texto ?? '')}</span>`;
};

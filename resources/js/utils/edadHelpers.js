import { parsearFechaFlexible } from '/js/utils/formatearFecha.js';

/**
 * Calcula la edad exacta cumplida en años a partir de dd-mm-yyyy, YYYY-MM-DD
 * o un objeto `{ anio, mes, dia }`. Retorna `null` si la fecha es inválida o futura.
 *
 * @param {string|{anio: number, mes: number, dia: number}|null|undefined} fechaValor
 * @returns {number|null}
 */
export const calcularEdadAnios = (fechaValor) => {
  const parsed =
    fechaValor && typeof fechaValor === 'object' && 'anio' in fechaValor
      ? fechaValor
      : parsearFechaFlexible(fechaValor);
  if (!parsed) return null;

  const { anio, mes, dia } = parsed;
  const hoy = new Date();
  const anioHoy = hoy.getFullYear();
  const mesHoy = hoy.getMonth() + 1;
  const diaHoy = hoy.getDate();

  const esFutura =
    anio > anioHoy ||
    (anio === anioHoy && (mes > mesHoy || (mes === mesHoy && dia > diaHoy)));
  if (esFutura) return null;

  let anios = anioHoy - anio;
  if (mesHoy < mes || (mesHoy === mes && diaHoy < dia)) {
    anios -= 1;
  }

  return anios >= 0 && anios <= 130 ? anios : null;
};

/**
 * Calcula texto legible de edad ("32 años", "5 meses") a partir de dd-mm-yyyy o YYYY-MM-DD.
 * Retorna cadena vacía si la fecha es inválida o futura.
 *
 * @param {string|null|undefined} fechaValor
 * @returns {string}
 */
export const calcularEdadTexto = (fechaValor) => {
  const anios = calcularEdadAnios(fechaValor);
  if (anios === null) return '';
  if (anios >= 1) {
    return `${anios} ${anios === 1 ? 'año' : 'años'}`;
  }

  const parsed = parsearFechaFlexible(fechaValor);
  if (!parsed) return '';

  const hoy = new Date();
  let meses = (hoy.getFullYear() - parsed.anio) * 12 + (hoy.getMonth() + 1 - parsed.mes);
  if (hoy.getDate() < parsed.dia) {
    meses -= 1;
  }
  meses = Math.max(0, meses);
  return `${meses} ${meses === 1 ? 'mes' : 'meses'}`;
};

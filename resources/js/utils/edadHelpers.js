import { parsearFechaFlexible } from '/js/utils/formatearFecha.js';

/**
 * Calcula texto legible de edad ("32 años", "5 meses") a partir de dd-mm-yyyy o YYYY-MM-DD.
 * Retorna cadena vacía si la fecha es inválida o futura.
 */
export const calcularEdadTexto = (fechaValor) => {
  const parsed = parsearFechaFlexible(fechaValor);
  if (!parsed) return '';

  const { anio, mes, dia } = parsed;
  const hoy = new Date();
  const anioHoy = hoy.getFullYear();
  const mesHoy = hoy.getMonth() + 1;
  const diaHoy = hoy.getDate();

  const esFutura =
    anio > anioHoy ||
    (anio === anioHoy && (mes > mesHoy || (mes === mesHoy && dia > diaHoy)));
  if (esFutura) return '';

  let anios = anioHoy - anio;
  if (mesHoy < mes || (mesHoy === mes && diaHoy < dia)) {
    anios -= 1;
  }

  if (anios < 0 || anios > 130) return '';
  if (anios >= 1) {
    return `${anios} ${anios === 1 ? 'año' : 'años'}`;
  }

  let meses = (anioHoy - anio) * 12 + (mesHoy - mes);
  if (diaHoy < dia) {
    meses -= 1;
  }
  meses = Math.max(0, meses);
  return `${meses} ${meses === 1 ? 'mes' : 'meses'}`;
};

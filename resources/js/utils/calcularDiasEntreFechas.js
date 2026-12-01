import { parsearFechaFlexible } from '/js/utils/formatearFecha.js';

/**
 * Calcula los días inclusive entre dos fechas (`YYYY-MM-DD` o `dd-mm-yyyy`) usando parseo numérico.
 * @param {string} inicio
 * @param {string} fin
 * @returns {number}
 */
export const calcularDiasEntreFechas = (inicio, fin) => {
  const fechaInicioObj = parsearFechaFlexible(inicio);
  const fechaFinObj = parsearFechaFlexible(fin);
  if (!fechaInicioObj || !fechaFinObj || fechaFinObj.date < fechaInicioObj.date) return 0;

  const utcInicio = Date.UTC(fechaInicioObj.anio, fechaInicioObj.mes - 1, fechaInicioObj.dia);
  const utcFin = Date.UTC(fechaFinObj.anio, fechaFinObj.mes - 1, fechaFinObj.dia);
  return Math.max(0, Math.round((utcFin - utcInicio) / 86400000) + 1);
};

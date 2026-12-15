import { crearBadge } from '/js/components/badge/crearBadge.js';

/**
 * Resuelve la variante visual unificada (regla 50/200/800) según la paleta
 * estandarizada en Ficha Técnica para estatus laborales y de módulo.
 */
export const resolverVarianteEstatus = (estatusTexto, opciones = {}) => {
  const { estatusActual = null, varianteExplicita = null } = opciones;
  if (varianteExplicita) {
    return varianteExplicita;
  }

  if (estatusActual !== null && estatusActual !== undefined && estatusActual !== '') {
    const estatusNumero = Number(estatusActual);
    if (estatusNumero === 0) return 'red';
    if (estatusNumero === 2) return 'yellow';
    if (estatusNumero === 3) return 'neutro';
  }

  const texto = String(estatusTexto || '').trim().toLowerCase();
  if (!texto) return 'neutro';
  if (texto.includes('jubilad') || texto.includes('permiso') || texto.includes('suspendid')) {
    return 'sky';
  }
  if (texto.includes('pendiente') || texto.includes('en jornada') || texto.includes('reposo')) {
    return 'yellow';
  }
  if (texto.includes('inactivo') || texto.includes('negad') || texto.includes('desactiv') || texto.includes('egres')) {
    return 'red';
  }
  if (texto.includes('sin contratar')) {
    return 'neutro';
  }
  if (texto.includes('terminad') || texto.includes('cerrad')) {
    return 'red';
  }
  return 'green';
};

/**
 * Genera el badge HTML estándar de estatus en el sistema.
 */
export const crearBadgeEstatus = (estatusTexto, opciones = {}) => {
  const etiqueta = estatusTexto || opciones.etiquetaFallback || 'Sin definir';
  const variante = resolverVarianteEstatus(etiqueta, opciones);
  return crearBadge(etiqueta, variante, { solido: opciones.solido ?? true });
};

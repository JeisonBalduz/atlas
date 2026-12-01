export const FOTO_TRABAJADOR_FALLBACK = '/assets/icons/usuarioPrueba.webp';

/**
 * Escapa caracteres especiales para inserción segura en HTML dinámico.
 * @param {*} texto
 * @returns {string}
 */
export const escaparHtml = (texto) =>
  String(texto ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');

/**
 * Obtiene iniciales de 1 o 2 caracteres a partir de nombre y apellido opcional.
 * @param {string} nombres
 * @param {string} [apellidos='']
 * @param {string} [fallback='TR']
 * @returns {string}
 */
export const obtenerIniciales = (nombres, apellidos = '', fallback = 'TR') => {
  const ape = String(apellidos || '').trim();
  if (ape) {
    const p1 = String(nombres || '').trim().charAt(0);
    const p2 = ape.charAt(0);
    return `${p1}${p2}`.toUpperCase() || fallback;
  }

  const partes = String(nombres || '').trim().split(/\s+/).filter(Boolean);
  return partes.slice(0, 2).map((p) => p[0]?.toUpperCase() || '').join('') || fallback;
};

/**
 * Renderiza una foto circular de trabajador con fallback automático si falla la carga.
 * @param {{ src?: string|null, nombre?: string, claseTamano?: string }} [opciones]
 * @returns {string}
 */
export const renderAvatarCircular = ({
  src = null,
  nombre = 'Trabajador',
  claseTamano = 'h-10 w-10',
} = {}) => {
  const urlSegura = escaparHtml(src || FOTO_TRABAJADOR_FALLBACK);
  const nombreSeguro = escaparHtml(nombre || 'Trabajador');

  return `
    <img
      src="${urlSegura}"
      alt="Foto de ${nombreSeguro}"
      loading="lazy"
      onerror="this.onerror=null;this.src='${FOTO_TRABAJADOR_FALLBACK}';"
      class="${claseTamano} rounded-full object-cover border border-slate-200 bg-slate-50 shrink-0"
    />
  `;
};

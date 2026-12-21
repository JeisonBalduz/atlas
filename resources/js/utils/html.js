export const FOTO_TRABAJADOR_FALLBACK = '';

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
 * Construye la ruta pública `/photo/{cedula}.webp` limpiando prefijos de nacionalidad o guiones.
 * @param {string|number|null} cedula
 * @returns {string}
 */
export const construirUrlFotoCedula = (cedula) => {
  const digitos = String(cedula ?? '').replace(/\D+/g, '');
  return digitos ? `/photo/${digitos}.webp` : '';
};

/**
 * Obtiene iniciales de 1 o 2 caracteres a partir de nombre y apellido opcional.
 * @param {string} nombres
 * @param {string} [apellidos='']
 * @param {string} [fallback='TR']
 * @returns {string}
 */
export const obtenerIniciales = (nombres, apellidos = '', fallback = 'TR') => {
  const apellidoLimpio = String(apellidos || '').trim();
  if (apellidoLimpio) {
    const inicialNombre = String(nombres || '').trim().charAt(0);
    const inicialApellido = apellidoLimpio.charAt(0);
    return `${inicialNombre}${inicialApellido}`.toUpperCase() || fallback;
  }

  const partes = String(nombres || '').trim().split(/\s+/).filter(Boolean);
  if (partes.length >= 3) {
    return `${partes[0]?.[0] || ''}${partes[2]?.[0] || ''}`.toUpperCase() || fallback;
  }
  return partes.slice(0, 2).map((particula) => particula[0]?.toUpperCase() || '').join('') || fallback;
};

/**
 * Renderiza una foto circular de trabajador con fallback a círculo azul color marca e iniciales.
 * @param {{ src?: string|null, cedula?: string|number|null, nombre?: string, apellido?: string, claseTamano?: string }} [opciones]
 * @returns {string}
 */
export const renderAvatarCircular = ({
  src = null,
  cedula = null,
  nombre = 'Trabajador',
  apellido = '',
  claseTamano = 'h-10 w-10',
} = {}) => {
  const rutaResuelta = src || (cedula ? construirUrlFotoCedula(cedula) : '');
  const iniciales = escaparHtml(obtenerIniciales(nombre, apellido, 'TR'));
  const nombreSeguro = escaparHtml(nombre || 'Trabajador');

  if (!rutaResuelta) {
    return `<span class="inline-flex ${claseTamano} shrink-0 items-center justify-center rounded-full bg-marca text-xs font-bold text-white shadow-atlas-card" aria-hidden="true">${iniciales}</span>`;
  }

  const urlSegura = escaparHtml(rutaResuelta);

  return `
    <span class="relative inline-flex ${claseTamano} shrink-0 items-center justify-center overflow-hidden rounded-full bg-marca text-xs font-bold text-white shadow-atlas-card">
      <span aria-hidden="true">${iniciales}</span>
      <img
        src="${urlSegura}"
        alt="Foto de ${nombreSeguro}"
        loading="lazy"
        decoding="async"
        onerror="this.remove();"
        class="absolute inset-0 h-full w-full rounded-full object-cover object-top"
      />
    </span>
  `;
};

/**
 * Renderiza un círculo sólido color `marca` con iniciales blancas para familiares o registros sin foto.
 * @param {{ nombre?: string, apellido?: string, claseTamano?: string, fallback?: string }} [opciones]
 * @returns {string}
 */
export const renderAvatarInicialesFamiliar = ({
  nombre = '',
  apellido = '',
  claseTamano = 'h-9 w-9',
  fallback = 'FM',
} = {}) => {
  const iniciales = escaparHtml(obtenerIniciales(nombre, apellido, fallback));
  return `<span class="inline-flex ${claseTamano} shrink-0 items-center justify-center rounded-full bg-marca text-xs font-bold text-white shadow-atlas-card" aria-hidden="true">${iniciales}</span>`;
};

/**
 * Renderiza avatar circular de trabajador (`/photo/{cedula}.webp` con fallback a iniciales en círculo marca) o círculo de iniciales si es familiar.
 * @param {{ esFamiliar?: boolean, src?: string|null, tieneFotoUrlExplicita?: boolean, cedula?: string|number|null, nombre?: string, apellido?: string, claseTamano?: string }} [opciones]
 * @returns {string}
 */
export const renderAvatarPersona = ({
  esFamiliar = false,
  src = null,
  tieneFotoUrlExplicita = false,
  cedula = null,
  nombre = 'Trabajador',
  apellido = '',
  claseTamano = 'h-9 w-9',
} = {}) => {
  if (esFamiliar) {
    return renderAvatarInicialesFamiliar({ nombre, apellido, claseTamano });
  }
  const srcEfectivo = tieneFotoUrlExplicita ? (src || '') : src;
  return renderAvatarCircular({
    src: srcEfectivo,
    cedula: tieneFotoUrlExplicita ? null : cedula,
    nombre,
    apellido,
    claseTamano,
  });
};

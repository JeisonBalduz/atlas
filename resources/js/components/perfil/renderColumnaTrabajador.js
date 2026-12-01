import { crearBadge } from '/js/components/badge/crearBadge.js';
import { escaparHtml, renderAvatarPersona } from '/js/utils/html.js';

/**
 * Renderiza la columna estandarizada de trabajador o beneficiario replicando el patrón visual
 * de `registros_empleados`: avatar circular a la izquierda y bloque apilado a la derecha con
 * nombre completo, cédula y badge de nivel académico (o datos equivalentes en tablas mixtas).
 *
 * @param {object} [opciones]
 * @param {string} [opciones.nombre='—'] Nombre completo a mostrar.
 * @param {string|null} [opciones.cedula=null] Cédula formateada (ej. V-12345678).
 * @param {string|null} [opciones.nivelAcademico=null] Nivel académico del trabajador.
 * @param {string|null} [opciones.carrera=null] Carrera académica opcional del trabajador.
 * @param {string|null} [opciones.fotoUrl=null] URL explícita de fotografía.
 * @param {boolean} [opciones.tieneFotoUrlExplicita=false] Indica si el payload trae `foto_url`.
 * @param {boolean} [opciones.esFamiliar=false] Si es familiar, muestra círculo marca con iniciales.
 * @param {string|null} [opciones.subtituloExtra=null] Línea secundaria opcional (ej. período o beneficio).
 * @param {string} [opciones.badgeExtraHtml=''] Badge HTML adicional opcional (ej. rol o parentesco).
 * @returns {string}
 */
export const renderColumnaTrabajador = ({
  nombre = '—',
  cedula = null,
  nivelAcademico = null,
  carrera = null,
  fotoUrl = null,
  tieneFotoUrlExplicita = false,
  esFamiliar = false,
  subtituloExtra = null,
  badgeExtraHtml = '',
} = {}) => {
  const avatarHtml = renderAvatarPersona({
    esFamiliar,
    src: fotoUrl,
    tieneFotoUrlExplicita,
    cedula,
    nombre: nombre || 'Trabajador',
    claseTamano: 'h-9 w-9',
  });

  const cedulaLimpia = String(cedula || '').trim();
  const cedulaHtml = cedulaLimpia && cedulaLimpia !== '—'
    ? `<span class="block text-sm text-zinc-700 whitespace-nowrap">${escaparHtml(cedulaLimpia)}</span>`
    : '';

  const textoAcademico = !esFamiliar
    ? [nivelAcademico, carrera]
        .map((parte) => String(parte || '').trim())
        .filter(Boolean)
        .join(' ')
    : '';

  const badgeAcademicoHtml = textoAcademico
    ? `<div class="mt-1">${crearBadge(textoAcademico, 'marca')}</div>`
    : '';

  const subtituloLimpio = String(subtituloExtra || '').trim();
  const bloqueExtraHtml = badgeExtraHtml || subtituloLimpio
    ? `
      <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-zinc-500">
        ${badgeExtraHtml}
        ${subtituloLimpio ? `<span>${escaparHtml(subtituloLimpio)}</span>` : ''}
      </div>
    `
    : '';

  return `
    <div class="flex items-start gap-3 min-w-56">
      ${avatarHtml}
      <div class="min-w-0">
        <span class="block font-semibold text-zinc-900">${escaparHtml(nombre || '—')}</span>
        ${cedulaHtml}
        ${badgeAcademicoHtml}
        ${bloqueExtraHtml}
      </div>
    </div>
  `;
};

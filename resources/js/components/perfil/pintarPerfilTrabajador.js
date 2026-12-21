import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { obtenerIniciales } from '/js/utils/html.js';

/**
 * Rellena cualquier instancia de `components/perfil_trabajador_card.blade.php`
 * identificada por su `prefijo` ('perfil', 'historial-vac', etc.).
 *
 * @param {object|null} perfil
 * @param {{ prefijo?: string, tarjeta?: HTMLElement|null }} [opciones]
 */
export const pintarPerfilTrabajador = (perfil, opciones = {}) => {
  const prefijo = opciones.prefijo || 'perfil';
  const tarjeta = opciones.tarjeta || document.getElementById(`${prefijo}-tarjeta-trabajador`);
  if (!perfil || !tarjeta) return;

  const nodoFoto = document.getElementById(`${prefijo}-foto`);
  const nodoIniciales = document.getElementById(`${prefijo}-iniciales`);
  const nodoNombre = document.getElementById(`${prefijo}-nombre`);
  const nodoCedula = document.getElementById(`${prefijo}-cedula`);
  const nodoCargo = document.getElementById(`${prefijo}-cargo`);
  const nodoEstatus = document.getElementById(`${prefijo}-estatus`);
  const nodoDepto = document.getElementById(`${prefijo}-departamento`);
  const nodoDep = document.getElementById(`${prefijo}-dependencia`);

  const nombreCompleto =
    perfil.nombre_completo ||
    `${perfil.nombres || ''} ${perfil.apellidos || ''}`.trim() ||
    'Trabajador';

  if (nodoIniciales) {
    nodoIniciales.textContent = obtenerIniciales(
      perfil.nombres || nombreCompleto,
      perfil.apellidos || '',
      'TR',
    );
  }

  if (nodoFoto) {
    const fotoUrl = String(perfil.foto_url || '').trim();
    if (fotoUrl !== '') {
      nodoFoto.onerror = () => {
        nodoFoto.onerror = null;
        nodoFoto.removeAttribute('src');
        nodoFoto.classList.add('hidden');
      };
      nodoFoto.src = fotoUrl;
      nodoFoto.alt = `Foto de ${nombreCompleto}`;
      nodoFoto.classList.remove('hidden');
    } else {
      nodoFoto.onerror = null;
      nodoFoto.removeAttribute('src');
      nodoFoto.classList.add('hidden');
    }
  }

  if (nodoNombre) nodoNombre.textContent = nombreCompleto;
  if (nodoCedula) nodoCedula.textContent = perfil.cedula || '—';
  if (nodoCargo) nodoCargo.textContent = perfil.cargo || 'Sin asignar';
  if (nodoEstatus) {
    nodoEstatus.innerHTML = crearBadgeEstatus(perfil.estatus || 'Sin definir', {
      estatusActual: perfil.estatus_actual,
    });
  }
  if (nodoDepto) nodoDepto.textContent = perfil.departamento || 'Sin asignar';
  if (nodoDep) nodoDep.textContent = perfil.dependencia || 'Sin asignar';

  tarjeta.classList.remove('hidden');
};

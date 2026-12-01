import { Solicitud } from '/js/class/Solicitud.js';
import { actualizarOpcionesSelect } from '/js/components/select/selectPersonalizado.js';

const cacheMunicipios = new Map();
const cacheParroquias = new Map();

/**
 * Carga los municipios de un estado (con caché en memoria) y actualiza el selector indicado.
 */
export const cargarMunicipiosSelect = async ({
  selector = '#municipio',
  estadoId,
  valorSeleccionado = '',
  incluirTodos = false,
  etiquetaTodos = 'Todos los municipios',
} = {}) => {
  const claveEstado = String(estadoId || '').trim();
  const base = incluirTodos ? { todos: etiquetaTodos } : {};

  if (!claveEstado || claveEstado === 'todos') {
    actualizarOpcionesSelect(selector, base, incluirTodos ? 'todos' : '');
    return {};
  }

  let mapaMunicipios = cacheMunicipios.get(claveEstado);
  if (!mapaMunicipios) {
    const res = await Solicitud.get(`/api/ubicacion/municipios/${encodeURIComponent(claveEstado)}`, {
      claveCancelacion: `ubicacion-mun:${selector}`,
      cacheTtlMs: 300000,
    });
    if (res.aborted) return null;

    const datos = res.ok && res.data?.ok ? res.data.data : {};
    mapaMunicipios = {};
    if (Array.isArray(datos)) {
      datos.forEach((municipioItem) => {
        mapaMunicipios[String(municipioItem.municipio_id)] = municipioItem.municipio;
      });
    } else if (datos && typeof datos === 'object') {
      Object.entries(datos).forEach(([claveId, nombre]) => {
        mapaMunicipios[String(claveId)] = String(nombre);
      });
    }
    cacheMunicipios.set(claveEstado, mapaMunicipios);
  }

  actualizarOpcionesSelect(selector, { ...base, ...mapaMunicipios }, valorSeleccionado);
  return mapaMunicipios;
};

/**
 * Carga las parroquias de un municipio (con caché en memoria) y actualiza el selector indicado.
 */
export const cargarParroquiasSelect = async ({
  selector = '#parroquia',
  municipioId,
  valorSeleccionado = '',
} = {}) => {
  const claveMunicipio = String(municipioId || '').trim();
  if (!claveMunicipio) {
    actualizarOpcionesSelect(selector, {}, '');
    return {};
  }

  let mapaParroquias = cacheParroquias.get(claveMunicipio);
  if (!mapaParroquias) {
    const res = await Solicitud.get(`/api/ubicacion/parroquias/${encodeURIComponent(claveMunicipio)}`, {
      claveCancelacion: `ubicacion-par:${selector}`,
      cacheTtlMs: 300000,
    });
    if (res.aborted) return null;

    const datos = res.ok && res.data?.ok ? res.data.data : {};
    mapaParroquias = {};
    if (datos && typeof datos === 'object') {
      Object.entries(datos).forEach(([claveId, nombre]) => {
        mapaParroquias[String(claveId)] = String(nombre);
      });
    }
    cacheParroquias.set(claveMunicipio, mapaParroquias);
  }

  actualizarOpcionesSelect(selector, mapaParroquias, valorSeleccionado);
  return mapaParroquias;
};

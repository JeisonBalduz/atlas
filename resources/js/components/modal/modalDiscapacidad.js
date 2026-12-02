import { Solicitud } from '/js/class/Solicitud.js';
import {
  notificarErrorFormulario,
  notificarExitoFormulario,
} from '/js/components/alerta/alerta.js';
import { crearMarkupSelectPersonalizado } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import {
  fechaIsoAVisual,
  inicializarRangoFechasDobleFormato,
  obtenerFechaHoyLocalIso,
  parsearFechaFlexible,
} from '/js/utils/formatearFecha.js';

let cacheCatalogosDiscapacidad = null;

/**
 * Obtiene y memoriza los catálogos de tipos y grados de discapacidad.
 * @returns {Promise<{ tipos: Object, grados: Object }>}
 */
export const obtenerCatalogosDiscapacidad = async () => {
  if (cacheCatalogosDiscapacidad) return cacheCatalogosDiscapacidad;

  const res = await Solicitud.get('/api/discapacidad/catalogos');
  if (!res.ok || !res.data?.ok) {
    mostrarToast('error', res.message || 'No se pudieron cargar los catálogos de discapacidad.');
    return { tipos: {}, grados: {} };
  }

  cacheCatalogosDiscapacidad = res.data.data || { tipos: {}, grados: {} };
  return cacheCatalogosDiscapacidad;
};

/**
 * Clona <template id="tpl-form-discapacidad"> y rellena los campos de manera segura vía DOM.
 * @param {{ tipos: Object, grados: Object }} catalogos
 * @param {Object|null} [existente=null]
 * @returns {DocumentFragment}
 */
export const construirNodoFormularioDiscapacidad = (catalogos, existente = null) => {
  const plantilla = document.getElementById('tpl-form-discapacidad');
  if (!plantilla) {
    throw new Error('No se encontró #tpl-form-discapacidad en el DOM.');
  }

  const fragmento = plantilla.content.cloneNode(true);
  const hoy = obtenerFechaHoyLocalIso();
  const baseHoy = parsearFechaFlexible(hoy);
  const enCincoAnios = baseHoy
    ? `${String(baseHoy.anio + 5).padStart(4, '0')}-${String(baseHoy.mes).padStart(2, '0')}-${String(baseHoy.dia).padStart(2, '0')}`
    : hoy;
  const emisionIso = parsearFechaFlexible(existente?.fecha_emision_carnet)?.iso || hoy;
  const vencimientoIso = parsearFechaFlexible(existente?.fecha_vencimiento_carnet)?.iso || enCincoAnios;

  const mapaTipos = {};
  Object.values(catalogos?.tipos || {}).forEach((nombre) => {
    mapaTipos[String(nombre)] = String(nombre);
  });

  const slotTipo = fragmento.querySelector('[data-slot-tipo]');
  if (slotTipo) {
    slotTipo.innerHTML = crearMarkupSelectPersonalizado({
      id: 'disc-tipo',
      nombre: 'tipo_discapacidad',
      etiqueta: 'Tipo de discapacidad',
      opciones: mapaTipos,
      valorSeleccionado: existente?.tipo || '',
      placeholder: 'Seleccionar tipo...',
    });
  }

  const slotGrado = fragmento.querySelector('[data-slot-grado]');
  if (slotGrado) {
    slotGrado.innerHTML = crearMarkupSelectPersonalizado({
      id: 'disc-grado',
      nombre: 'grado_discapacidad_id',
      etiqueta: 'Grado de discapacidad *',
      opciones: catalogos?.grados || {},
      valorSeleccionado: existente?.grado_discapacidad_id ? String(existente.grado_discapacidad_id) : '',
      placeholder: 'Seleccionar grado...',
      requerido: true,
    });
  }

  const inputCarnet = fragmento.querySelector('#disc-carnet');
  const inputEntidad = fragmento.querySelector('#disc-entidad');
  const inputEmision = fragmento.querySelector('#disc-emision');
  const inputEmisionIso = fragmento.querySelector('#disc-emision-iso');
  const inputVencimiento = fragmento.querySelector('#disc-vencimiento');
  const inputVencimientoIso = fragmento.querySelector('#disc-vencimiento-iso');
  const inputDescripcion = fragmento.querySelector('#disc-descripcion');

  if (inputCarnet) inputCarnet.value = existente?.numero_carnet || '';
  if (inputEntidad) inputEntidad.value = existente?.entidad_emisora || 'CONAPDIS';
  if (inputEmision) inputEmision.value = fechaIsoAVisual(emisionIso);
  if (inputEmisionIso) inputEmisionIso.value = emisionIso;
  if (inputVencimiento) inputVencimiento.value = fechaIsoAVisual(vencimientoIso);
  if (inputVencimientoIso) inputVencimientoIso.value = vencimientoIso;
  if (inputDescripcion) inputDescripcion.value = existente?.descripcion || '';

  const slotDoc = fragmento.querySelector('[data-slot-documento]');
  if (slotDoc && existente?.documento?.url_descarga) {
    slotDoc.classList.remove('hidden');
    slotDoc.classList.add('flex');
    const nodoNombre = slotDoc.querySelector('[data-doc-nombre]');
    const nodoEnlace = slotDoc.querySelector('[data-doc-enlace]');
    if (nodoNombre) {
      nodoNombre.textContent = `Documento vigente: ${existente.documento.nombre_original || 'Soporte cargado'}`;
    }
    if (nodoEnlace) {
      nodoEnlace.href = existente.documento.url_descarga;
    }
  }

  return fragmento;
};

/**
 * Abre el modal compartido para asignar o actualizar la discapacidad de un empleado o familiar.
 */
export const abrirModalFormularioDiscapacidad = async ({
  modal,
  existente = null,
  endpoint,
  tituloEntidad,
  subtitulo = '',
  mensajeError = 'No se pudo guardar la discapacidad.',
  alGuardar,
}) => {
  const catalogos = await obtenerCatalogosDiscapacidad();

  modal.abrir({
    titulo: existente
      ? `Discapacidad registrada · ${tituloEntidad}`
      : `Asignar discapacidad · ${tituloEntidad}`,
    subtitulo,
    contenidoNodo: construirNodoFormularioDiscapacidad(catalogos, existente),
    textoConfirmar: existente ? 'Actualizar discapacidad' : 'Guardar discapacidad',
    textoCargando: 'Guardando...',
    alAbrir: () => {
      inicializarRangoFechasDobleFormato('#disc-emision', '#disc-vencimiento');
    },
    alConfirmar: async (dialogo) => {
      const form = dialogo.querySelector('#form-asignar-discapacidad');
      const grado = form?.elements?.grado_discapacidad_id?.value;
      const carnet = form?.elements?.numero_carnet?.value?.trim();
      const entidad = form?.elements?.entidad_emisora?.value?.trim();
      const emision = form?.elements?.fecha_emision_carnet?.value?.trim();
      const vencimiento = form?.elements?.fecha_vencimiento_carnet?.value?.trim();

      if (!grado || !carnet || !entidad) {
        notificarErrorFormulario(form, 'Completa el grado de discapacidad, número de carnet y entidad emisora.');
        return false;
      }
      if (emision && vencimiento && vencimiento < emision) {
        notificarErrorFormulario(form, 'La fecha de vencimiento del carnet no puede ser menor que la fecha de emisión.');
        return false;
      }

      const res = await Solicitud.post(endpoint, new FormData(form));
      if (!res.ok || !res.data?.ok) {
        notificarErrorFormulario(form, res.message || mensajeError);
        return false;
      }

      notificarExitoFormulario(form, res.data.message || 'Discapacidad guardada correctamente.');
      if (typeof alGuardar === 'function') alGuardar(res);
      return true;
    },
  });
};

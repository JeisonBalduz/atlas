import { Solicitud } from '/js/class/Solicitud.js';
import { mostrarToast } from '/js/components/toast/toast.js';

/**
 * Actualiza de forma uniforme los badges de conteo de recaudos obligatorios y totales.
 *
 * @param {Object} opciones
 * @param {{ obligatorios_cargados?: number, obligatorios_total?: number, cargados_total?: number, total?: number, completos?: boolean }|null} opciones.resumen
 * @param {HTMLElement|null} [opciones.badgeObligatoriosEl]
 * @param {HTMLElement|null} [opciones.textoObligatoriosEl]
 * @param {HTMLElement|null} [opciones.textoTotalesEl]
 * @param {HTMLElement|null} [opciones.textoFaltantesEl]
 * @returns {void}
 */
export const actualizarBadgesContadoresRecaudos = ({
  resumen,
  badgeObligatoriosEl = null,
  textoObligatoriosEl = null,
  textoTotalesEl = null,
  textoFaltantesEl = null,
} = {}) => {
  if (!resumen) return;

  const obligCargados = Number(resumen.obligatorios_cargados ?? 0);
  const obligTotal = Number(resumen.obligatorios_total ?? 0);
  const cargadosTotal = Number(resumen.cargados_total ?? 0);
  const total = Number(resumen.total ?? 0);
  const faltantes = Math.max(0, total - cargadosTotal);
  const completos = Boolean(resumen.completos);

  if (textoObligatoriosEl) {
    textoObligatoriosEl.textContent = `Obligatorios vigentes: ${obligCargados} / ${obligTotal}`;
  }
  if (textoTotalesEl) {
    textoTotalesEl.textContent = `Cargados totales: ${cargadosTotal} / ${total}`;
  }
  if (textoFaltantesEl) {
    textoFaltantesEl.textContent = `Faltantes: ${faltantes}`;
  }

  if (badgeObligatoriosEl) {
    badgeObligatoriosEl.classList.toggle('border-green-600', completos);
    badgeObligatoriosEl.classList.toggle('bg-green-600', completos);
    badgeObligatoriosEl.classList.toggle('border-yellow-600', !completos);
    badgeObligatoriosEl.classList.toggle('bg-yellow-600', !completos);
    badgeObligatoriosEl.classList.add('text-white');
    badgeObligatoriosEl.classList.remove('text-zinc-900', 'border-yellow-400', 'bg-yellow-400');
  }
};

/**
 * Vincula sobre un contenedor de tarjetas de recaudo la habilitación dinámica del botón
 * directo al seleccionar archivo y la subida individual inmediata vía `POST /api/documentos`.
 *
 * @param {Object} configuracion
 * @param {HTMLElement|null} configuracion.contenedor
 * @param {() => number|string} configuracion.obtenerEmpleadoId
 * @param {string} [configuracion.claseInput='.atlas-doc-input']
 * @param {(payload: Object) => Promise<void>|void} [configuracion.alCompletar]
 * @returns {void}
 */
export const vincularGestorRecaudosDirectos = ({
  contenedor,
  obtenerEmpleadoId,
  claseInput = '.atlas-doc-input',
  alCompletar = null,
} = {}) => {
  if (!contenedor || typeof obtenerEmpleadoId !== 'function') return;
  if (contenedor.dataset.gestorRecaudosVinculado === '1') return;
  contenedor.dataset.gestorRecaudosVinculado = '1';

  contenedor.addEventListener('change', (evento) => {
    const inputDoc = evento.target.closest(claseInput);
    if (!inputDoc) return;
    const card = inputDoc.closest('[data-recaudo-card]');
    const btnDirecto = card?.querySelector('[data-subir-documento-directo]');
    if (!btnDirecto) return;
    const tieneArchivo = Boolean(inputDoc.files && inputDoc.files.length > 0);
    btnDirecto.classList.toggle('hidden', !tieneArchivo);
    btnDirecto.classList.toggle('inline-flex', tieneArchivo);
  });

  contenedor.addEventListener('click', async (evento) => {
    const btnDirecto = evento.target.closest('[data-subir-documento-directo]');
    const empleadoId = Number(obtenerEmpleadoId() || 0);
    if (!btnDirecto || !empleadoId) return;

    const tipoId = btnDirecto.dataset.subirDocumentoDirecto;
    const card = btnDirecto.closest('[data-recaudo-card]');
    const inputDoc = card?.querySelector(claseInput);
    const archivo = inputDoc?.files?.[0];
    if (!archivo || !tipoId) return;

    btnDirecto.disabled = true;
    const formData = new FormData();
    formData.append('empleado_id', String(empleadoId));
    formData.append('tipo_documento_id', String(tipoId));
    formData.append('archivo', archivo);

    try {
      const res = await Solicitud.post('/api/documentos', formData);
      if (!res.ok || !res.data?.ok) {
        mostrarToast('error', res.message || 'No se pudo cargar el documento.');
        return;
      }

      const payload = res.data.data || {};
      const mensajeExito = payload.activado_automaticamente
        ? 'Documento cargado como Vigente. Recaudos obligatorios completos: trabajador activado en nómina.'
        : 'Documento actualizado como Vigente; el anterior pasó a No vigente.';
      mostrarToast('success', mensajeExito);

      if (typeof alCompletar === 'function') {
        await alCompletar(payload);
      }
    } finally {
      btnDirecto.disabled = false;
    }
  });
};

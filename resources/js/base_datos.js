import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import {
  limpiarAlertaFormulario,
  notificarErrorFormulario,
} from '/js/components/alerta/alerta.js';
import { crearConfirmadorDialogo } from '/js/components/modal/confirmarAccion.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast, removeToast, updateToast } from '/js/components/toast/toast.js';
import { columnasTablaBaseDatos } from '/js/templates/tabla_base_datos.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { inicializarRangoFechasDobleFormato } from '/js/utils/formatearFecha.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

/**
 * [RESUMEN_UI_BD] Actualiza las tarjetas superiores con métricas reales de `historial_respaldos`.
 *
 * @param {Object} resumen
 * @returns {void}
 */
const actualizarTarjetasResumen = (resumen) => {
  if (!resumen) return;
  const ultEl = document.getElementById('resumen-bd-ultimo');

  if (resumen.total_respaldos !== undefined) animarValorMetrica('#resumen-bd-respaldos', resumen.total_respaldos);
  if (ultEl) {
    ultEl.textContent = resumen.ultimo_respaldo ? `Último: ${resumen.ultimo_respaldo}` : 'Sin respaldos registrados';
  }
  if (resumen.total_restauraciones !== undefined) {
    animarValorMetrica('#resumen-bd-restauraciones', resumen.total_restauraciones);
  }
  if (resumen.total_operaciones !== undefined) {
    animarValorMetrica('#resumen-bd-total', resumen.total_operaciones);
  }
};

/**
 * [EXTRAER_FILENAME] Obtiene el nombre del archivo desde la cabecera Content-Disposition.
 *
 * @param {string|null} header
 * @param {string} fallback
 * @returns {string}
 */
const extraerNombreArchivo = (header, fallback) => {
  if (!header) return fallback;
  const match = /filename="?([^";]+)"?/i.exec(header);
  return match?.[1] || fallback;
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const formRespaldo = document.getElementById('form-respaldo-bd');
  const alertaExitoRespaldo = document.getElementById('alerta-exito-respaldo-bd');
  const selectFormato = document.getElementById('formato_respaldo_bd');
  const btnRespaldo = document.getElementById('btn-descargar-respaldo-bd');
  const textoBtnRespaldo = document.getElementById('texto-btn-respaldo-bd');

  const formRestauracion = document.getElementById('form-restauracion-bd');
  const inputArchivo = document.getElementById('archivo_respaldo_bd');
  const btnRestaurar = document.getElementById('btn-restaurar-bd');
  const textoBtnRestaurar = document.getElementById('texto-btn-restaurar-bd');
  const confirmarRestauracion = crearConfirmadorDialogo('#modal-confirmar-restauracion-bd');

  const filtroTipo = document.getElementById('filtro-bd-tipo');
  const filtroFormato = document.getElementById('filtro-bd-formato');
  const filtroUsuario = document.getElementById('filtro-bd-usuario');
  const filtroFechaInicio = document.getElementById('filtro-bd-fecha-inicio');
  const filtroFechaFin = document.getElementById('filtro-bd-fecha-fin');

  const tabla = new GestorDataTable('#tabla-historial-bd', {
    datos: [],
    ordenInicial: [[0, 'desc']],
    columnas: columnasTablaBaseDatos(),
    alFiltrar: (filas) => {
      const respaldos = filas.filter((f) => String(f.tipo_operacion || '').toUpperCase() === 'RESPALDO');
      const restauraciones = filas.length - respaldos.length;
      const ultimoRespaldo = respaldos[0]?.creado_en_visual || respaldos[0]?.creado_en || null;
      actualizarTarjetasResumen({
        total_respaldos: respaldos.length,
        total_restauraciones: restauraciones,
        total_operaciones: filas.length,
        ultimo_respaldo: ultimoRespaldo,
      });
    },
  });

  /**
   * [CARGAR_HISTORIAL_BD] Consulta el historial filtrado de respaldos y restauraciones.
   *
   * @returns {Promise<void>}
   */
  const cargarHistorial = async () => {
    const params = leerFiltros({
      tipoOperacionBd: filtroTipo,
      formatoBd: filtroFormato,
      usuarioAuditoria: filtroUsuario,
      fechaInicio: rangoFechas?.inicio,
      fechaFin: rangoFechas?.fin,
    });

    const res = await Solicitud.get('/api/base-datos/historial', {
      params,
      claveCancelacion: 'historial-bd',
    });

    if (res.aborted) return;
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo consultar el historial de base de datos.');
      return;
    }

    actualizarTarjetasResumen(res.data.resumen);
    tabla.actualizarDatos(Array.isArray(res.data.data) ? res.data.data : []);
  };

  const rangoFechas = inicializarRangoFechasDobleFormato(filtroFechaInicio, filtroFechaFin, {
    alCambiarRango: cargarHistorial,
  });

  [filtroTipo, filtroFormato, filtroUsuario].forEach((control) => {
    control?.addEventListener('change', cargarHistorial);
  });

  vincularBotonRefrescarTabla({
    tabla,
    filtros: [filtroTipo, filtroFormato, filtroUsuario, filtroFechaInicio, filtroFechaFin],
    alLimpiar: () => {
      rangoFechas?.inicio?.limpiar();
      rangoFechas?.fin?.limpiar();
      rangoFechas?.fin?.cal?.set?.('minDate', '1930-01-01');
    },
    recargar: cargarHistorial,
  });

  // [DESCARGAR_RESPALDO] Genera respaldo PostgreSQL y dispara descarga directa del Blob
  let descargando = false;
  formRespaldo?.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    if (descargando) return;

    const formato = selectFormato?.value || '.sql';
    descargando = true;
    if (alertaExitoRespaldo) {
      alertaExitoRespaldo.classList.add('hidden');
      alertaExitoRespaldo.textContent = '';
    }
    if (btnRespaldo) btnRespaldo.disabled = true;
    if (textoBtnRespaldo) textoBtnRespaldo.textContent = 'Generando respaldo...';
    const toastId = mostrarToast('loading', 'Generando y descargando respaldo de la base de datos...');

    try {
      const formData = new FormData();
      formData.set('formato', formato);

      const respuesta = await fetch('/api/base-datos/respaldo', {
        method: 'POST',
        body: formData,
        credentials: 'same-origin',
      });

      if (!respuesta.ok) {
        let mensaje = 'No se pudo generar el respaldo.';
        try {
          const json = await respuesta.json();
          if (json?.message) mensaje = json.message;
        } catch {
          // Ignorar si no es JSON
        }
        updateToast(toastId, 'error', mensaje);
        return;
      }

      const blob = await respuesta.blob();
      const nombre = extraerNombreArchivo(
        respuesta.headers.get('Content-Disposition'),
        `atlas_respaldo${formato}`
      );
      const urlBlob = URL.createObjectURL(blob);
      const enlace = document.createElement('a');
      enlace.href = urlBlob;
      enlace.download = nombre;
      document.body.appendChild(enlace);
      enlace.click();
      enlace.remove();
      URL.revokeObjectURL(urlBlob);

      if (alertaExitoRespaldo) {
        alertaExitoRespaldo.textContent = `Respaldo ${nombre} generado y descargado correctamente.`;
        alertaExitoRespaldo.classList.remove('hidden');
      }
      updateToast(toastId, 'success', `Respaldo ${nombre} descargado correctamente.`);
      await cargarHistorial();
    } catch {
      updateToast(toastId, 'error', 'Error de conexión al generar el respaldo.');
    } finally {
      descargando = false;
      if (btnRespaldo) btnRespaldo.disabled = false;
      if (textoBtnRespaldo) textoBtnRespaldo.textContent = 'Generar y descargar respaldo';
    }
  });

  // [RESTAURAR_RESPALDO] Valida extensión, solicita confirmación crítica y ejecuta restauración
  let restaurando = false;
  formRestauracion?.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    if (restaurando) return;
    limpiarAlertaFormulario(formRestauracion);

    const archivo = inputArchivo?.files?.[0];
    if (!archivo) {
      notificarErrorFormulario(formRestauracion, 'Selecciona un archivo .sql o .backup para restaurar.');
      return;
    }

    const nombreLower = archivo.name.toLowerCase();
    if (!nombreLower.endsWith('.sql') && !nombreLower.endsWith('.backup')) {
      notificarErrorFormulario(formRestauracion, 'Solo se admiten respaldos con extensión .sql o .backup.');
      return;
    }

    const confirmado = await confirmarRestauracion();
    if (!confirmado) return;

    restaurando = true;
    if (btnRestaurar) btnRestaurar.disabled = true;
    if (textoBtnRestaurar) textoBtnRestaurar.textContent = 'Restaurando BD...';
    const toastId = mostrarToast('loading', 'Restaurando la base de datos, por favor espera...');

    try {
      const formData = new FormData();
      formData.append('archivo_respaldo', archivo);

      const res = await Solicitud.post('/api/base-datos/restaurar', formData);
      if (!res.ok || !res.data?.ok) {
        const msgError = res.message || 'No se pudo restaurar la base de datos.';
        removeToast(toastId);
        notificarErrorFormulario(formRestauracion, msgError);
        return;
      }

      const msgOk = res.data.message || 'Base de datos restaurada correctamente.';
      limpiarAlertaFormulario(formRestauracion);
      updateToast(toastId, 'success', msgOk);
      formRestauracion.reset();
      await cargarHistorial();
    } catch {
      updateToast(toastId, 'error', 'Error de conexión al restaurar la base de datos.');
    } finally {
      restaurando = false;
      if (btnRestaurar) btnRestaurar.disabled = false;
      if (textoBtnRestaurar) textoBtnRestaurar.textContent = 'Cargar y restaurar respaldo';
    }
  });

  cargarHistorial();
});

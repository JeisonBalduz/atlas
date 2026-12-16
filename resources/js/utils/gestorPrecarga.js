import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import {
  limpiarAlertaFormulario,
  notificarErrorFormulario,
} from '/js/components/alerta/alerta.js';
import { crearConfirmadorDialogo } from '/js/components/modal/confirmarAccion.js';
import { Modal } from '/js/components/modal/Modal.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

/**
 * Orquestador compartido DRY para las vistas de Precarga Masiva (Beneficios y Vacaciones Colectivas).
 */
export const inicializarGestorPrecarga = (config) => {
  inicializarSelectsPersonalizados();

  const nodoContador = document.getElementById(config.idContador);
  const chkMaestro = document.getElementById(config.idChkMaestro);
  const tablaElemento = document.getElementById(config.idTabla);

  const btnAgregar = document.getElementById(config.idBtnAgregar);
  const btnActualizar = document.getElementById(config.idBtnActualizar);
  const btnAceptar = document.getElementById(config.idBtnAceptar);
  const btnCancelar = document.getElementById(config.idBtnCancelar);

  const modalAgregar = new Modal(config.selectorModalAgregar);
  const formAgregar = document.getElementById(config.idFormAgregar);
  const confirmarAceptar = crearConfirmadorDialogo(config.selectorModalConfirmarAceptar);
  const confirmarCancelar = crearConfirmadorDialogo(config.selectorModalConfirmarCancelar);

  const idsExcluidos = new Set();
  let totalGlobalPendientes = Number(nodoContador?.textContent || 0);

  const actualizarContador = (filasFiltradas = null) => {
    const activos = Array.isArray(filasFiltradas)
      ? filasFiltradas.filter((r) => !idsExcluidos.has(Number(r[config.campoIdFila]))).length
      : Math.max(0, totalGlobalPendientes - idsExcluidos.size);
    if (nodoContador) {
      animarValorMetrica(nodoContador, activos);
    }
    config.alActualizarContador?.(activos, totalGlobalPendientes);
  };

  const sincronizarEstadoFilas = () => {
    const checks = Array.from(tablaElemento?.querySelectorAll(config.selectorChkFila) || []);
    checks.forEach((casilla) => {
      const id = Number(casilla.dataset.id || 0);
      const excluido = idsExcluidos.has(id);
      casilla.checked = !excluido;
      casilla.closest('tr')?.classList.toggle('opacity-50', excluido);
    });

    if (chkMaestro) {
      chkMaestro.checked = checks.length > 0 && checks.every((casilla) => casilla.checked);
    }
  };

  const tabla = new GestorDataTable(`#${config.idTabla}`, {
    datos: [],
    ordenInicial: [[1, 'asc']],
    columnas: config.crearColumnas(idsExcluidos),
    alFiltrar: (filas) => {
      sincronizarEstadoFilas();
      actualizarContador(filas);
    },
  });

  const cargarPrecarga = async () => {
    const params = typeof config.obtenerParamsFiltro === 'function' ? config.obtenerParamsFiltro() : {};
    const res = await Solicitud.get(config.urlListar, {
      params,
      claveCancelacion: config.claveCancelacion,
    });

    if (res.aborted) return;
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || config.mensajeErrorListar);
      return;
    }

    const lista = Array.isArray(res.data.data) ? res.data.data : [];
    totalGlobalPendientes = Number(res.data.total_pendientes ?? lista.length);

    if (!params || Object.keys(params).length === 0) {
      const vigentes = new Set(lista.map((registro) => Number(registro[config.campoIdFila])));
      Array.from(idsExcluidos).forEach((idExcluido) => {
        if (!vigentes.has(idExcluido)) idsExcluidos.delete(idExcluido);
      });
    }

    tabla.actualizarDatos(lista);
    sincronizarEstadoFilas();
    actualizarContador();
  };

  tablaElemento?.addEventListener('change', (evento) => {
    const casilla = evento.target.closest(config.selectorChkFila);
    if (!casilla) return;
    const id = Number(casilla.dataset.id || 0);
    if (!id) return;

    if (casilla.checked) idsExcluidos.delete(id);
    else idsExcluidos.add(id);

    sincronizarEstadoFilas();
    actualizarContador();
  });

  chkMaestro?.addEventListener('change', () => {
    const marcar = chkMaestro.checked;
    tablaElemento?.querySelectorAll(config.selectorChkFila).forEach((casilla) => {
      const id = Number(casilla.dataset.id || 0);
      if (!id) return;
      if (marcar) idsExcluidos.delete(id);
      else idsExcluidos.add(id);
    });
    sincronizarEstadoFilas();
    actualizarContador();
  });

  if (typeof config.registrarFiltros === 'function') {
    config.registrarFiltros(cargarPrecarga);
  }

  vincularBotonRefrescarTabla({
    tabla,
    filtros: config.filtros || [],
    alLimpiar: config.alLimpiarFiltros || null,
    recargar: cargarPrecarga,
  });

  btnAgregar?.addEventListener('click', () => {
    limpiarAlertaFormulario(formAgregar);
    if (config.resetearAlAbrirAgregar) {
      formAgregar?.reset();
    }
    config.alAbrirAgregar?.(formAgregar);
    modalAgregar.abrir({
      alConfirmar: async () => {
        const validacion = config.validarAgregar(formAgregar);
        if (!validacion.valido) {
          notificarErrorFormulario(formAgregar, validacion.error);
          return false;
        }

        const res = await Solicitud.post(config.urlAgregar, validacion.payload);
        if (!res.ok || !res.data?.ok) {
          notificarErrorFormulario(formAgregar, res.message || config.mensajeErrorAgregar);
          return false;
        }

        mostrarToast('success', res.data.message || config.mensajeOkAgregar);
        await cargarPrecarga();
        return true;
      },
    });
  });

  btnActualizar?.addEventListener('click', async () => {
    btnActualizar.disabled = true;
    try {
      const res = await Solicitud.post(config.urlActualizar, {
        excluidos: Array.from(idsExcluidos),
      });

      if (!res.ok || !res.data?.ok) {
        mostrarToast('error', res.message || config.mensajeErrorActualizar);
        return;
      }

      idsExcluidos.clear();
      mostrarToast('success', res.data.message || config.mensajeOkActualizar);
      await cargarPrecarga();
    } finally {
      btnActualizar.disabled = false;
    }
  });

  btnAceptar?.addEventListener('click', async () => {
    if (totalGlobalPendientes - idsExcluidos.size <= 0) {
      mostrarToast('warning', config.mensajeSinSeleccion);
      return;
    }

    const confirmado = await confirmarAceptar();
    if (!confirmado) return;

    btnAceptar.disabled = true;
    try {
      const res = await Solicitud.post(config.urlAprobar, {
        excluidos: Array.from(idsExcluidos),
      });

      if (!res.ok || !res.data?.ok) {
        mostrarToast('error', res.message || config.mensajeErrorAprobar);
        return;
      }

      mostrarToast('success', res.data.message || config.mensajeOkAprobar);
      window.location.href = config.urlRetorno;
    } finally {
      btnAceptar.disabled = false;
    }
  });

  btnCancelar?.addEventListener('click', async () => {
    const confirmado = await confirmarCancelar();
    if (!confirmado) return;

    btnCancelar.disabled = true;
    try {
      const res = await Solicitud.post(config.urlCancelar, {});
      if (!res.ok || !res.data?.ok) {
        mostrarToast('error', res.message || config.mensajeErrorCancelar);
        return;
      }

      mostrarToast('success', res.data.message || config.mensajeOkCancelar);
      window.location.href = config.urlRetorno;
    } finally {
      btnCancelar.disabled = false;
    }
  });

  cargarPrecarga();
};

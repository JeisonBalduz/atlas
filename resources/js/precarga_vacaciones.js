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
import { columnasTablaPrecargaVacaciones } from '/js/templates/tabla_precarga_vacaciones.js';

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const nodoContador = document.getElementById('contador-precarga-vacaciones');
  const chkMaestro = document.getElementById('chk-maestro-precarga-vacaciones');
  const tablaEl = document.getElementById('tabla-precarga-vacaciones');

  const btnAgregar = document.getElementById('btn-agregar-empleado-precarga-vac');
  const btnActualizar = document.getElementById('btn-actualizar-precarga-vac');
  const btnAceptar = document.getElementById('btn-aceptar-precarga-vac');
  const btnCancelar = document.getElementById('btn-cancelar-precarga-vac');

  const modalAgregar = new Modal('#modal-agregar-empleado-precarga-vac');
  const formAgregar = document.getElementById('form-agregar-empleado-precarga-vac');
  const confirmarAceptar = crearConfirmadorDialogo('#modal-confirmar-aceptar-precarga-vac');
  const confirmarCancelar = crearConfirmadorDialogo('#modal-confirmar-cancelar-precarga-vac');

  const idsExcluidos = new Set();
  let totalGlobalPendientes = Number(nodoContador?.textContent || 0);

  // Recalcula en tiempo real la cantidad de trabajadores activos en la precarga.
  const actualizarContador = () => {
    if (!nodoContador) return;
    const activos = Math.max(0, totalGlobalPendientes - idsExcluidos.size);
    nodoContador.textContent = String(activos);
  };

  // Sincroniza opacidad visual de las filas desmarcadas y estado del checkbox maestro.
  const sincronizarEstadoFilas = () => {
    const checks = Array.from(tablaEl?.querySelectorAll('.chk-fila-precarga-vac') || []);
    checks.forEach((chk) => {
      const id = Number(chk.dataset.id || 0);
      const excluido = idsExcluidos.has(id);
      chk.checked = !excluido;
      chk.closest('tr')?.classList.toggle('opacity-50', excluido);
    });

    if (chkMaestro) {
      chkMaestro.checked = checks.length > 0 && checks.every((c) => c.checked);
    }
  };

  const tabla = new GestorDataTable('#tabla-precarga-vacaciones', {
    datos: [],
    ordenInicial: [[1, 'asc']],
    columnas: columnasTablaPrecargaVacaciones(idsExcluidos),
  });
  tabla.obtenerInstancia()?.on('draw', sincronizarEstadoFilas);

  // Consulta al backend los registros de precarga colectiva pendiente.
  const cargarPrecarga = async () => {
    const res = await Solicitud.get('/api/vacaciones/colectivas/precarga', {
      claveCancelacion: 'listar-precarga-vacaciones',
    });

    if (res.aborted) return;
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo consultar la precarga colectiva.');
      return;
    }

    const lista = Array.isArray(res.data.data) ? res.data.data : [];
    totalGlobalPendientes = Number(res.data.total_pendientes ?? lista.length);

    const vigentes = new Set(lista.map((r) => Number(r.periodo_vacaciones_id)));
    Array.from(idsExcluidos).forEach((id) => {
      if (!vigentes.has(id)) idsExcluidos.delete(id);
    });

    tabla.actualizarDatos(lista);
    sincronizarEstadoFilas();
    actualizarContador();
  };

  // Manejo de checkbox individual en tiempo real
  tablaEl?.addEventListener('change', (evento) => {
    const chk = evento.target.closest('.chk-fila-precarga-vac');
    if (!chk) return;
    const id = Number(chk.dataset.id || 0);
    if (!id) return;

    if (chk.checked) {
      idsExcluidos.delete(id);
    } else {
      idsExcluidos.add(id);
    }

    sincronizarEstadoFilas();
    actualizarContador();
  });

  // Manejo de checkbox maestro para filas visibles
  chkMaestro?.addEventListener('change', () => {
    const marcar = chkMaestro.checked;
    tablaEl?.querySelectorAll('.chk-fila-precarga-vac').forEach((chk) => {
      const id = Number(chk.dataset.id || 0);
      if (!id) return;
      if (marcar) idsExcluidos.delete(id);
      else idsExcluidos.add(id);
    });
    sincronizarEstadoFilas();
    actualizarContador();
  });

  // Abrir modal para agregar manualmente un trabajador activo elegible
  btnAgregar?.addEventListener('click', () => {
    limpiarAlertaFormulario(formAgregar);
    modalAgregar.abrir({
      alConfirmar: async () => {
        const empleadoId = Number(formAgregar?.elements?.empleado_id?.value || 0);
        const diasColectivos = Number(formAgregar?.elements?.dias_colectivos?.value || 0);

        if (!empleadoId) {
          notificarErrorFormulario(formAgregar, 'Selecciona un empleado activo elegible.');
          return false;
        }
        if (!Number.isInteger(diasColectivos) || diasColectivos < 1 || diasColectivos > 30) {
          notificarErrorFormulario(formAgregar, 'Ingresa una cantidad válida entre 1 y 30 días.');
          return false;
        }

        const res = await Solicitud.post('/api/vacaciones/colectivas/precarga/agregar', {
          empleado_id: empleadoId,
          dias_colectivos: diasColectivos,
        });

        if (!res.ok || !res.data?.ok) {
          notificarErrorFormulario(formAgregar, res.message || 'No se pudo agregar al trabajador.');
          return false;
        }

        mostrarToast('success', res.data.message || 'Trabajador agregado a la precarga colectiva.');
        await cargarPrecarga();
        return true;
      },
    });
  });

  // Botón 1: Actualizar cambios (elimina definitivamente los desmarcados)
  btnActualizar?.addEventListener('click', async () => {
    btnActualizar.disabled = true;
    try {
      const res = await Solicitud.post('/api/vacaciones/colectivas/precarga/actualizar', {
        excluidos: Array.from(idsExcluidos),
      });

      if (!res.ok || !res.data?.ok) {
        mostrarToast('error', res.message || 'No se pudieron guardar los cambios.');
        return;
      }

      idsExcluidos.clear();
      mostrarToast('success', res.data.message || 'Precarga colectiva actualizada.');
      await cargarPrecarga();
    } finally {
      btnActualizar.disabled = false;
    }
  });

  // Botón 2: Aceptar carga colectiva (pasa los períodos de 'Pendiente' a 'Abiertas')
  btnAceptar?.addEventListener('click', async () => {
    if (totalGlobalPendientes - idsExcluidos.size <= 0) {
      mostrarToast('warning', 'No hay trabajadores seleccionados en la precarga para aprobar.');
      return;
    }

    const confirmado = await confirmarAceptar();
    if (!confirmado) return;

    btnAceptar.disabled = true;
    try {
      const res = await Solicitud.post('/api/vacaciones/colectivas/precarga/aprobar', {
        excluidos: Array.from(idsExcluidos),
      });

      if (!res.ok || !res.data?.ok) {
        mostrarToast('error', res.message || 'No se pudo aprobar la carga colectiva.');
        return;
      }

      mostrarToast('success', res.data.message || 'Vacaciones colectivas aprobadas correctamente.');
      window.location.href = '/vacaciones';
    } finally {
      btnAceptar.disabled = false;
    }
  });

  // Botón 3: Cancelar totalidad de la precarga colectiva (irreversible)
  btnCancelar?.addEventListener('click', async () => {
    const confirmado = await confirmarCancelar();
    if (!confirmado) return;

    btnCancelar.disabled = true;
    try {
      const res = await Solicitud.post('/api/vacaciones/colectivas/precarga/cancelar', {});
      if (!res.ok || !res.data?.ok) {
        mostrarToast('error', res.message || 'No se pudo cancelar la precarga colectiva.');
        return;
      }

      mostrarToast('success', res.data.message || 'Precarga colectiva cancelada en su totalidad.');
      window.location.href = '/vacaciones';
    } finally {
      btnCancelar.disabled = false;
    }
  });

  cargarPrecarga();
});

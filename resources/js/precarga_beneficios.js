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
import { columnasTablaPrecargaBeneficios } from '/js/templates/tabla_precarga_beneficios.js';

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const nodoContador = document.getElementById('contador-precarga-beneficios');
  const filtroTipoPersona = document.getElementById('filtro-tipo-persona-precarga');
  const filtroBeneficio = document.getElementById('filtro-beneficio-precarga');
  const chkMaestro = document.getElementById('chk-maestro-precarga-beneficios');
  const tablaEl = document.getElementById('tabla-precarga-beneficios');

  const btnAgregar = document.getElementById('btn-agregar-persona-precarga');
  const btnActualizar = document.getElementById('btn-actualizar-precarga');
  const btnAceptar = document.getElementById('btn-aceptar-precarga');
  const btnCancelar = document.getElementById('btn-cancelar-precarga');

  const modalAgregar = new Modal('#modal-agregar-persona-precarga');
  const formAgregar = document.getElementById('form-agregar-persona-precarga');
  const confirmarAceptar = crearConfirmadorDialogo('#modal-confirmar-aceptar-precarga');
  const confirmarCancelar = crearConfirmadorDialogo('#modal-confirmar-cancelar-precarga');

  const idsExcluidos = new Set();
  let totalGlobalPendientes = Number(nodoContador?.textContent || 0);

  // Recalcula en tiempo real el contador descontando las personas desmarcadas.
  const actualizarContador = () => {
    if (!nodoContador) return;
    const activos = Math.max(0, totalGlobalPendientes - idsExcluidos.size);
    nodoContador.textContent = String(activos);
  };

  // Sincroniza opacidad visual de las filas desmarcadas y estado del checkbox maestro.
  const sincronizarEstadoFilas = () => {
    const checks = Array.from(tablaEl?.querySelectorAll('.chk-fila-precarga') || []);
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

  const tabla = new GestorDataTable('#tabla-precarga-beneficios', {
    datos: [],
    ordenInicial: [[1, 'asc']],
    columnas: columnasTablaPrecargaBeneficios(idsExcluidos),
  });
  tabla.obtenerInstancia()?.on('draw', sincronizarEstadoFilas);

  // Consulta al backend los registros de precarga aplicando los filtros activos.
  const cargarPrecarga = async () => {
    const params = {};
    if (filtroTipoPersona?.value && filtroTipoPersona.value !== 'todos') {
      params.tipo_persona = filtroTipoPersona.value;
    }
    if (filtroBeneficio?.value && filtroBeneficio.value !== 'todos') {
      params.beneficio_id = filtroBeneficio.value;
    }

    const res = await Solicitud.get('/api/beneficios/precarga', {
      params,
      claveCancelacion: 'listar-precarga-beneficios',
    });

    if (res.aborted) return;
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo consultar la precarga de beneficios.');
      return;
    }

    const lista = Array.isArray(res.data.data) ? res.data.data : [];
    totalGlobalPendientes = Number(res.data.total_pendientes ?? lista.length);

    // Depura exclusiones de IDs que ya no existen en el servidor
    if (Object.keys(params).length === 0) {
      const vigentes = new Set(lista.map((r) => Number(r.dtbeneficio_id)));
      Array.from(idsExcluidos).forEach((id) => {
        if (!vigentes.has(id)) idsExcluidos.delete(id);
      });
    }

    tabla.actualizarDatos(lista);
    sincronizarEstadoFilas();
    actualizarContador();
  };

  // Manejo de checkbox individual en tiempo real
  tablaEl?.addEventListener('change', (evento) => {
    const chk = evento.target.closest('.chk-fila-precarga');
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

  // Manejo de checkbox maestro para las filas visibles
  chkMaestro?.addEventListener('change', () => {
    const marcar = chkMaestro.checked;
    tablaEl?.querySelectorAll('.chk-fila-precarga').forEach((chk) => {
      const id = Number(chk.dataset.id || 0);
      if (!id) return;
      if (marcar) idsExcluidos.delete(id);
      else idsExcluidos.add(id);
    });
    sincronizarEstadoFilas();
    actualizarContador();
  });

  filtroTipoPersona?.addEventListener('change', cargarPrecarga);
  filtroBeneficio?.addEventListener('change', cargarPrecarga);

  // Abrir modal para agregar manualmente una persona a la precarga
  btnAgregar?.addEventListener('click', () => {
    limpiarAlertaFormulario(formAgregar);
    formAgregar?.reset();
    modalAgregar.abrir({
      alConfirmar: async () => {
        const personaId = Number(formAgregar?.elements?.persona_id?.value || 0);
        const beneficioId = Number(formAgregar?.elements?.beneficio_id?.value || 0);

        if (!personaId || !beneficioId) {
          notificarErrorFormulario(formAgregar, 'Selecciona una persona y un tipo de beneficio.');
          return false;
        }

        const res = await Solicitud.post('/api/beneficios/precarga/agregar', {
          persona_id: personaId,
          beneficio_id: beneficioId,
        });

        if (!res.ok || !res.data?.ok) {
          notificarErrorFormulario(formAgregar, res.message || 'No se pudo agregar a la precarga.');
          return false;
        }

        mostrarToast('success', res.data.message || 'Persona agregada a la precarga.');
        await cargarPrecarga();
        return true;
      },
    });
  });

  // Botón 1: Actualizar cambios (elimina definitivamente las filas desmarcadas)
  btnActualizar?.addEventListener('click', async () => {
    btnActualizar.disabled = true;
    try {
      const res = await Solicitud.post('/api/beneficios/precarga/actualizar', {
        excluidos: Array.from(idsExcluidos),
      });

      if (!res.ok || !res.data?.ok) {
        mostrarToast('error', res.message || 'No se pudieron guardar los cambios.');
        return;
      }

      idsExcluidos.clear();
      mostrarToast('success', res.data.message || 'Precarga actualizada correctamente.');
      await cargarPrecarga();
    } finally {
      btnActualizar.disabled = false;
    }
  });

  // Botón 2: Aceptar carga masiva (cambia a estatus = 1 y asigna fecha de aprobación)
  btnAceptar?.addEventListener('click', async () => {
    if (totalGlobalPendientes - idsExcluidos.size <= 0) {
      mostrarToast('warning', 'No hay personas seleccionadas en la precarga para aprobar.');
      return;
    }

    const confirmado = await confirmarAceptar();
    if (!confirmado) return;

    btnAceptar.disabled = true;
    try {
      const res = await Solicitud.post('/api/beneficios/precarga/aprobar', {
        excluidos: Array.from(idsExcluidos),
      });

      if (!res.ok || !res.data?.ok) {
        mostrarToast('error', res.message || 'No se pudo aprobar la carga masiva.');
        return;
      }

      mostrarToast('success', res.data.message || 'Carga masiva aprobada correctamente.');
      window.location.href = '/beneficios';
    } finally {
      btnAceptar.disabled = false;
    }
  });

  // Botón 3: Cancelar totalidad de la precarga (irreversible)
  btnCancelar?.addEventListener('click', async () => {
    const confirmado = await confirmarCancelar();
    if (!confirmado) return;

    btnCancelar.disabled = true;
    try {
      const res = await Solicitud.post('/api/beneficios/precarga/cancelar', {});
      if (!res.ok || !res.data?.ok) {
        mostrarToast('error', res.message || 'No se pudo cancelar la precarga.');
        return;
      }

      mostrarToast('success', res.data.message || 'Precarga cancelada en su totalidad.');
      window.location.href = '/beneficios';
    } finally {
      btnCancelar.disabled = false;
    }
  });

  cargarPrecarga();
});

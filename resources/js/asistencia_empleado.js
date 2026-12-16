import { Solicitud } from '/js/class/Solicitud.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { escaparHtml } from '/js/utils/html.js';

/**
 * [RELOJ_VIVO] Actualiza la hora y fecha local en pantalla cada segundo.
 *
 * @param {HTMLElement|null} nodoHora
 * @param {HTMLElement|null} nodoFecha
 * @returns {void}
 */
const actualizarReloj = (nodoHora, nodoFecha) => {
  const ahora = new Date();
  if (nodoHora) {
    nodoHora.textContent = ahora.toLocaleTimeString('es-VE', {
      hour: '2-digit',
      minute: '2-digit',
      second: '2-digit',
      hour12: true,
    });
  }
  if (nodoFecha) {
    nodoFecha.textContent = ahora.toLocaleDateString('es-VE', {
      weekday: 'long',
      year: 'numeric',
      month: 'long',
      day: 'numeric',
    });
  }
};

document.addEventListener('DOMContentLoaded', () => {
  const btnMarcar = document.getElementById('btn-marcar-asistencia-empleado');
  const badgeEstado = document.getElementById('badge-estado-marcaje');
  const alertaBloqueo = document.getElementById('alerta-marcaje-bloqueo');
  const resumenUltimaMarca = document.getElementById('resumen-ultima-marca');
  const nodoNombre = document.getElementById('marcaje-nombre-empleado');
  const nodoCargo = document.getElementById('marcaje-cargo-empleado');
  const nodoHora = document.getElementById('marcaje-reloj-hora');
  const nodoFecha = document.getElementById('marcaje-reloj-fecha');

  actualizarReloj(nodoHora, nodoFecha);
  setInterval(() => actualizarReloj(nodoHora, nodoFecha), 1000);

  let procesando = false;

  /**
   * [SINCRONIZAR_BOTON_MARCAJE] Aplica el estado real de BD sobre el botón único (ENTRADA / SALIDA).
   *
   * @param {Object} estado
   * @returns {void}
   */
  const aplicarEstadoMarcaje = (estado) => {
    if (!estado || !btnMarcar) return;

    const salidaPendiente = Boolean(estado.tiene_salida_pendiente);
    const completadaHoy = !salidaPendiente && Boolean(estado.jornada_completada_hoy);
    const accion = salidaPendiente ? 'SALIDA' : 'ENTRADA';
    const bloqueadoPorReposo = !salidaPendiente && Boolean(estado.en_reposo);
    const estaBloqueado = bloqueadoPorReposo || completadaHoy;

    if (nodoNombre && estado.nombre_completo) {
      nodoNombre.textContent = estado.nombre_completo;
    }
    if (nodoCargo && estado.cedula) {
      nodoCargo.textContent = `${estado.cedula} · ${estado.cargo || ''}`;
    }

    if (badgeEstado) {
      badgeEstado.textContent = salidaPendiente
        ? 'En jornada'
        : completadaHoy
          ? 'Jornada completada hoy'
          : 'Fuera de jornada';
      badgeEstado.className = salidaPendiente
        ? 'inline-flex items-center rounded-md px-2.5 py-1 text-xs font-semibold bg-yellow-400 text-zinc-900'
        : completadaHoy
          ? 'inline-flex items-center rounded-md px-2.5 py-1 text-xs font-semibold bg-green-600 text-white'
          : 'inline-flex items-center rounded-md px-2.5 py-1 text-xs font-semibold bg-zinc-700 text-white';
    }

    btnMarcar.dataset.accionActual = accion;
    btnMarcar.disabled = estaBloqueado;
    btnMarcar.classList.toggle('bg-red-600', salidaPendiente);
    btnMarcar.classList.toggle('hover:bg-red-700', salidaPendiente);
    btnMarcar.classList.toggle('focus:ring-red-500', salidaPendiente);
    btnMarcar.classList.toggle('bg-green-600', !salidaPendiente);
    btnMarcar.classList.toggle('hover:bg-green-700', !salidaPendiente);
    btnMarcar.classList.toggle('focus:ring-green-500', !salidaPendiente);

    btnMarcar.innerHTML = `
      <i data-lucide="${salidaPendiente ? 'log-out' : 'log-in'}" class="h-10 w-10 shrink-0" aria-hidden="true"></i>
      <span id="texto-btn-marcaje">${accion}</span>
    `;
    window.lucide?.createIcons();

    if (alertaBloqueo) {
      if (bloqueadoPorReposo && estado.reposo) {
        alertaBloqueo.className = 'w-full rounded-xl bg-red-600 px-4 py-3 text-xs font-semibold text-white';
        alertaBloqueo.textContent = `Posees un reposo médico vigente (${estado.reposo.tipo_reposo || 'Reposo'}) hasta el ${estado.reposo.fecha_fin || ''}.`;
        alertaBloqueo.classList.remove('hidden');
      } else if (completadaHoy) {
        alertaBloqueo.className = 'w-full rounded-xl bg-sky-600 px-4 py-3 text-xs font-semibold text-white';
        alertaBloqueo.textContent = 'Ya completaste tu jornada laboral de hoy. Podrás registrar una nueva entrada a partir de mañana.';
        alertaBloqueo.classList.remove('hidden');
      } else {
        alertaBloqueo.textContent = '';
        alertaBloqueo.classList.add('hidden');
      }
    }

    if (resumenUltimaMarca) {
      const ult = estado.ultimo_registro;
      if (!ult) {
        resumenUltimaMarca.textContent = 'Sin registros previos de asistencia.';
      } else if (salidaPendiente) {
        resumenUltimaMarca.innerHTML = `Entrada abierta el <strong class="text-zinc-900">${escaparHtml(ult.fecha_entrada || '')}</strong> a las <strong class="text-zinc-900">${escaparHtml(ult.hora_entrada_12h || '')}</strong>. Debes marcar salida para completar la jornada.`;
      } else {
        resumenUltimaMarca.innerHTML = `Última jornada: <strong class="text-zinc-900">${escaparHtml(ult.fecha_entrada || '')}</strong> (${escaparHtml(ult.hora_entrada_12h || '')} — ${escaparHtml(ult.hora_salida_12h || '')}).`;
      }
    }
  };

  /**
   * [CONSULTAR_MI_ESTADO] Sincroniza el botón con la BD al iniciar la vista.
   *
   * @returns {Promise<void>}
   */
  const consultarMiEstado = async () => {
    const res = await Solicitud.get('/api/asistencia/mi-estado', {
      claveCancelacion: 'mi-estado-asistencia',
    });
    if (res.aborted || !res.ok || !res.data?.ok) return;
    aplicarEstadoMarcaje(res.data.data);
  };

  // [EJECUTAR_MARCAJE] Registra ENTRADA o SALIDA y cambia inmediatamente el botón según respuesta real
  btnMarcar?.addEventListener('click', async () => {
    if (procesando || btnMarcar.disabled) return;
    procesando = true;
    btnMarcar.disabled = true;

    try {
      const res = await Solicitud.post('/api/asistencia/marcar', {});
      if (!res.ok || !res.data?.ok) {
        mostrarToast('error', res.message || 'No se pudo registrar el marcaje de asistencia.');
        await consultarMiEstado();
        return;
      }

      mostrarToast('success', res.data.message || 'Asistencia registrada correctamente.');
      aplicarEstadoMarcaje(res.data.data);
    } finally {
      procesando = false;
      if (btnMarcar.dataset.accionActual === 'SALIDA' || alertaBloqueo?.classList.contains('hidden')) {
        btnMarcar.disabled = false;
      }
    }
  });

  consultarMiEstado();
});

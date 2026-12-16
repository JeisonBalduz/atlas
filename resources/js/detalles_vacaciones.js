import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import {
  limpiarAlertaFormulario,
  notificarErrorFormulario,
} from '/js/components/alerta/alerta.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { Modal } from '/js/components/modal/Modal.js';
import { pintarPerfilTrabajador } from '/js/components/perfil/pintarPerfilTrabajador.js';
import {
  actualizarOpcionesSelect,
  inicializarSelectsPersonalizados,
} from '/js/components/select/selectPersonalizado.js';
import { vincularFilasDesplegables } from '/js/components/tabla/filaDesplegable.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import {
  columnasTablaDetallesVacaciones,
  renderSubtablaHistorialVacaciones,
} from '/js/templates/tabla_detalles_vacaciones.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';
import { escaparHtml } from '/js/utils/html.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

const actualizarTarjetasResumen = (resumen) => {
  if (!resumen) return;
  if (resumen.total_periodos !== undefined) animarValorMetrica('#resumen-detalles-total', resumen.total_periodos);
  if (resumen.total_colectivas !== undefined) animarValorMetrica('#resumen-detalles-colectivas', resumen.total_colectivas);
  if (resumen.total_pendientes !== undefined) animarValorMetrica('#resumen-detalles-pendientes', resumen.total_pendientes);
};

// Construye la lista vertical año por año (con fechas del período) y las solicitudes del trabajador seleccionado.
const renderListaVerticalHistorial = (periodos = [], resumen = {}, solicitudes = []) => {
  const nodoLista = document.getElementById('lista-historial-anual-vacaciones');
  const nodoTotales = document.getElementById('historial-vac-resumen-totales');
  const nodoSolicitudes = document.getElementById('lista-historial-solicitudes-vacaciones');
  const nodoTotalSol = document.getElementById('historial-vac-resumen-solicitudes');
  if (!nodoLista) return;

  if (nodoTotales) {
    nodoTotales.textContent =
      `${resumen.total_anios ?? periodos.length} períodos · ${resumen.total_correspondientes ?? 0} días corresp. · ${resumen.total_pendientes ?? 0} pendientes`;
  }

  if (!Array.isArray(periodos) || periodos.length === 0) {
    nodoLista.innerHTML = `
      <li class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-zinc-500">
        Este trabajador aún no posee períodos vacacionales registrados.
      </li>
    `;
  } else {
    nodoLista.innerHTML = periodos
      .map((periodoItem) => {
        const badgeModalidad = periodoItem.es_colectiva
          ? crearBadge('Vacación Colectiva', 'marca')
          : periodoItem.es_semana_santa
            ? crearBadge('Semana Santa', 'marca')
            : crearBadge('Vacación Individual', 'marca');
        const tieneFechas = Boolean(periodoItem.fecha_inicio || periodoItem.fecha_fin);
        const textoFechas = tieneFechas
          ? `Del ${escaparHtml(formatearFecha(periodoItem.fecha_inicio) || '—')} al ${escaparHtml(formatearFecha(periodoItem.fecha_fin) || '—')}`
          : 'Sin fechas definidas';
        return `
          <li class="rounded-2xl border border-slate-200 bg-white p-4 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-1">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-base font-bold text-zinc-900">Año ${escaparHtml(String(periodoItem.periodo ?? '—'))}</span>
                ${badgeModalidad}
                ${crearBadgeEstatus(periodoItem.estado_vacaciones || periodoItem.estatus_disfrute || 'Pendiente')}
              </div>
              <p class="text-xs text-zinc-500">${textoFechas}</p>
              <p class="text-xs text-zinc-500">
                Disfrutados: <strong class="text-red-600">${Number(periodoItem.dias_disfrutados ?? 0)} días</strong> ·
                Pendientes: <strong class="text-green-600">${Number(periodoItem.dias_pendientes ?? 0)} días</strong>
              </p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-left sm:text-right shrink-0">
              <span class="block text-xs font-medium text-zinc-500">Días correspondientes</span>
              <span class="text-lg font-bold text-zinc-900">${Number(periodoItem.dias_correspondientes ?? 0)} días</span>
            </div>
          </li>
        `;
      })
      .join('');
  }

  if (nodoTotalSol) {
    nodoTotalSol.textContent = `${solicitudes.length} solicitud(es)`;
  }

  if (nodoSolicitudes) {
    if (!Array.isArray(solicitudes) || solicitudes.length === 0) {
      nodoSolicitudes.innerHTML = `
        <li class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-center text-xs text-zinc-500">
          No hay solicitudes individuales registradas para este trabajador.
        </li>
      `;
    } else {
      nodoSolicitudes.innerHTML = solicitudes
        .map(
          (solItem) => `
            <li class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 flex flex-wrap items-center justify-between gap-2">
              <div class="space-y-0.5">
                <p class="text-xs font-semibold text-zinc-900">
                  Solicitud #${Number(solItem.solicitud_vacaciones_id ?? 0)} · ${formatearFecha(solItem.fecha_inicio)} al ${formatearFecha(solItem.fecha_final)}
                </p>
                <p class="text-[11px] text-zinc-500">
                  Días solicitados: <strong>${Number(solItem.dias_solicitado ?? 0)}</strong> · Disfrutados/afectados: <strong>${Number(solItem.dias_afectados ?? 0)}</strong>
                </p>
              </div>
              <div class="flex flex-wrap items-center gap-1.5">
                ${crearBadgeEstatus(solItem.estatus_aprobacion || solItem.estatus_descripcion || 'Pendiente')}
                ${crearBadgeEstatus(solItem.estatus_disfrute || 'Pendiente')}
              </div>
            </li>
          `
        )
        .join('');
    }
  }
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const filtroAnio = document.getElementById('filtro-anio-vacaciones');
  const filtroModalidad = document.getElementById('filtro-modalidad-vacaciones');
  const filtroCargo = document.getElementById('filtro-cargo-vacaciones');
  const filtroDepartamento = document.getElementById('filtro-departamento-vacaciones');
  const filtroDependencia = document.getElementById('filtro-dependencia-vacaciones');
  const btnAbrirHistorial = document.getElementById('btn-abrir-historial-vacaciones');
  const selectHistorialEmpleado = document.getElementById('select-historial-empleado');

  const estadoVacio = document.getElementById('historial-vac-estado-vacio');
  const estadoCargando = document.getElementById('historial-vac-cargando');
  const bloqueContenido = document.getElementById('historial-vac-contenido');
  const btnAbrirAjusteDias = document.getElementById('btn-abrir-ajuste-dias-vacaciones');

  const formAjustarDias = document.getElementById('form-ajustar-dias-vacaciones');
  const selectAjustePeriodo = document.getElementById('ajuste-vac-periodo');
  const selectAjusteOperacion = document.getElementById('ajuste-vac-operacion');
  const inputAjusteDias = document.getElementById('ajuste-vac-dias');
  const textareaAjusteMotivo = document.getElementById('ajuste-vac-motivo');
  const nodoSaldoCorresp = document.getElementById('ajuste-vac-saldo-corresp');
  const nodoSaldoDisf = document.getElementById('ajuste-vac-saldo-disf');
  const nodoSaldoPend = document.getElementById('ajuste-vac-saldo-pend');
  const nodoVistaPrevia = document.getElementById('ajuste-vac-vista-previa');

  const modalHistorial = new Modal('#modal-historial-empleado-vacaciones');
  const modalAjustarDias = new Modal('#modal-ajustar-dias-vacaciones');

  let empleadoHistorialActualId = 0;
  let periodosHistorialActual = [];

  const obtenerPeriodoSeleccionadoAjuste = () => {
    const idSel = Number(selectAjustePeriodo?.value || 0);
    if (!idSel) return null;
    return periodosHistorialActual.find((p) => Number(p.periodo_vacaciones_id) === idSel) || null;
  };

  const actualizarVistaPreviaAjuste = () => {
    const periodo = obtenerPeriodoSeleccionadoAjuste();
    const corresp = Number(periodo?.dias_correspondientes ?? 0);
    const disf = Number(periodo?.dias_disfrutados ?? 0);
    const pend = Number(periodo?.dias_pendientes ?? 0);

    if (nodoSaldoCorresp) nodoSaldoCorresp.textContent = String(corresp);
    if (nodoSaldoDisf) nodoSaldoDisf.textContent = String(disf);
    if (nodoSaldoPend) nodoSaldoPend.textContent = String(pend);

    const operacion = selectAjusteOperacion?.value || 'sumar';
    const maximoSumable = Math.max(0, corresp - pend);
    if (inputAjusteDias) {
      inputAjusteDias.max = String(operacion === 'quitar' ? Math.max(0, pend) : maximoSumable);
    }

    if (!nodoVistaPrevia) return;
    const dias = Number.parseInt(String(inputAjusteDias?.value || ''), 10);
    if (!periodo || !Number.isInteger(dias) || dias <= 0) {
      nodoVistaPrevia.classList.add('hidden');
      nodoVistaPrevia.textContent = '';
      return;
    }

    nodoVistaPrevia.classList.remove('hidden', 'border-red-200', 'bg-red-50', 'text-red-800', 'border-slate-200', 'bg-slate-50', 'text-zinc-700');

    if (operacion === 'quitar' && dias > pend) {
      nodoVistaPrevia.classList.add('border-red-200', 'bg-red-50', 'text-red-800');
      nodoVistaPrevia.textContent = `No puedes quitar ${dias} día(s) al año ${periodo.periodo}: solo dispone de ${pend} día(s).`;
      return;
    }

    if (operacion === 'sumar' && dias > maximoSumable) {
      nodoVistaPrevia.classList.add('border-red-200', 'bg-red-50', 'text-red-800');
      nodoVistaPrevia.textContent = maximoSumable <= 0
        ? `El año ${periodo.periodo} ya alcanzó el máximo de ${corresp} día(s) disponibles.`
        : `No puedes sumar ${dias} día(s) al año ${periodo.periodo}: solo faltan ${maximoSumable} día(s) para el máximo de ${corresp}.`;
      return;
    }

    const nuevoPend = operacion === 'sumar' ? pend + dias : pend - dias;
    nodoVistaPrevia.classList.add('border-slate-200', 'bg-slate-50', 'text-zinc-700');
    nodoVistaPrevia.textContent = `Resultado para el año ${periodo.periodo}: ${corresp} días correspondientes · ${nuevoPend} días disponibles.`;
  };

  const poblarSelectPeriodosAjuste = () => {
    if (!selectAjustePeriodo) return;

    const opciones = periodosHistorialActual.map((p) => {
      const modalidad = p.es_colectiva
        ? 'Colectiva'
        : p.es_semana_santa
          ? 'Semana Santa'
          : 'Individual';
      return {
        value: String(p.periodo_vacaciones_id),
        label: `Año ${p.periodo} · ${modalidad}`,
        sublabel: `${Number(p.dias_pendientes ?? 0)} disponibles · ${Number(p.dias_correspondientes ?? 0)} corresp.`,
      };
    });

    const primerValor = opciones[0]?.value ?? '';
    actualizarOpcionesSelect(selectAjustePeriodo, opciones, primerValor);
    actualizarVistaPreviaAjuste();
  };

  [selectAjustePeriodo, selectAjusteOperacion, inputAjusteDias].forEach((campo) => {
    campo?.addEventListener('change', actualizarVistaPreviaAjuste);
    campo?.addEventListener('input', actualizarVistaPreviaAjuste);
  });

  formAjustarDias?.addEventListener('submit', (evento) => {
    evento.preventDefault();
    modalAjustarDias.ejecutarConfirmacion();
  });

  const tabla = new GestorDataTable('#tabla-detalles-vacaciones', {
    datos: [],
    ordenInicial: [],
    columnas: columnasTablaDetallesVacaciones(),
    alFiltrar: (filas) => {
      let totalPeriodos = 0;
      let totalColectivas = 0;
      let totalPendientes = 0;

      filas.forEach((emp) => {
        const historial = Array.isArray(emp.historial) ? emp.historial : [];
        if (historial.length > 0) {
          totalPeriodos += historial.length;
          historial.forEach((p) => {
            if (p.es_colectiva || String(p.modalidad || '').toLowerCase() === 'colectiva') {
              totalColectivas += 1;
            }
            if (Number(p.dias_pendientes ?? 0) > 0 || String(p.estado_vacaciones || '').toLowerCase() === 'pendiente') {
              totalPendientes += 1;
            }
          });
        } else {
          totalPeriodos += Number(emp.total_periodos ?? 0);
        }
      });

      actualizarTarjetasResumen({
        total_periodos: totalPeriodos,
        total_colectivas: totalColectivas,
        total_pendientes: totalPendientes,
      });
    },
  });

  vincularFilasDesplegables({
    tabla,
    renderSubtabla: renderSubtablaHistorialVacaciones,
  });

  /**
   * Consulta los detalles de vacaciones enviando los filtros de servidor activos.
   *
   * @returns {Promise<void>}
   */
  const cargarDetallesVacaciones = async () => {
    const params = leerFiltros({
      anio: filtroAnio,
      modalidad: filtroModalidad,
      cargo: filtroCargo,
      departamento: filtroDepartamento,
      dependencia: filtroDependencia,
    });

    const res = await Solicitud.get('/api/vacaciones/detalles', { params });
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron consultar los detalles de vacaciones.');
      return;
    }

    actualizarTarjetasResumen(res.data.resumen);
    tabla.actualizarDatos(Array.isArray(res.data.data) ? res.data.data : []);
  };

  [filtroAnio, filtroModalidad, filtroCargo, filtroDepartamento, filtroDependencia].forEach((controlFiltro) => {
    controlFiltro?.addEventListener('change', cargarDetallesVacaciones);
  });

  vincularBotonRefrescarTabla({
    tabla,
    filtros: [
      filtroAnio,
      filtroModalidad,
      filtroCargo,
      filtroDepartamento,
      filtroDependencia,
    ],
    recargar: cargarDetallesVacaciones,
  });

  btnAbrirHistorial?.addEventListener('click', () => {
    modalHistorial.abrir();
  });

  const consultarHistorialEmpleado = async (empleadoId) => {
    empleadoHistorialActualId = Number(empleadoId || 0);
    periodosHistorialActual = [];
    btnAbrirAjusteDias?.classList.add('hidden');

    if (!empleadoHistorialActualId) {
      estadoVacio?.classList.remove('hidden');
      estadoCargando?.classList.add('hidden');
      bloqueContenido?.classList.add('hidden');
      return;
    }

    estadoVacio?.classList.add('hidden');
    bloqueContenido?.classList.add('hidden');
    estadoCargando?.classList.remove('hidden');

    const res = await Solicitud.get(`/api/vacaciones/historial-empleado/${empleadoHistorialActualId}`, {
      claveCancelacion: 'vacaciones-historial-empleado',
    });

    if (res.aborted) return;
    estadoCargando?.classList.add('hidden');

    if (!res.ok || !res.data?.ok) {
      estadoVacio?.classList.remove('hidden');
      mostrarToast('error', res.message || 'No se pudo cargar el historial del trabajador.');
      return;
    }

    const payload = res.data.data || {};
    periodosHistorialActual = Array.isArray(payload.periodos) ? payload.periodos : [];
    btnAbrirAjusteDias?.classList.toggle('hidden', periodosHistorialActual.length === 0);

    if (payload.perfil) {
      pintarPerfilTrabajador(payload.perfil, { prefijo: 'historial-vac' });
    }
    renderListaVerticalHistorial(periodosHistorialActual, payload.resumen || {}, payload.solicitudes || []);
    bloqueContenido?.classList.remove('hidden');
    window.lucide?.createIcons();
  };

  btnAbrirAjusteDias?.addEventListener('click', () => {
    if (!empleadoHistorialActualId || periodosHistorialActual.length === 0) {
      mostrarToast('error', 'El trabajador no tiene períodos vacacionales disponibles para ajustar.');
      return;
    }

    limpiarAlertaFormulario(formAjustarDias);
    poblarSelectPeriodosAjuste();
    if (selectAjusteOperacion) {
      selectAjusteOperacion.value = 'sumar';
      selectAjusteOperacion.dispatchEvent(new Event('change', { bubbles: true }));
    }
    if (inputAjusteDias) inputAjusteDias.value = '';
    if (textareaAjusteMotivo) textareaAjusteMotivo.value = '';
    actualizarVistaPreviaAjuste();

    modalAjustarDias.abrir({
      textoConfirmar: 'Aplicar ajuste',
      textoCargando: 'Aplicando...',
      varianteConfirmar: 'green',
      alConfirmar: async () => {
        limpiarAlertaFormulario(formAjustarDias);

        const periodo = obtenerPeriodoSeleccionadoAjuste();
        if (!periodo) {
          notificarErrorFormulario(formAjustarDias, 'Debes seleccionar un año vacacional válido.');
          return false;
        }

        const operacion = selectAjusteOperacion?.value || '';
        if (operacion !== 'sumar' && operacion !== 'quitar') {
          notificarErrorFormulario(formAjustarDias, 'Debes indicar si deseas sumar o quitar días.');
          return false;
        }

        const dias = Number.parseInt(String(inputAjusteDias?.value || ''), 10);
        if (!Number.isInteger(dias) || dias <= 0) {
          notificarErrorFormulario(formAjustarDias, 'Ingresa una cantidad válida de días (mínimo 1).');
          inputAjusteDias?.focus();
          return false;
        }

        const disponibles = Number(periodo.dias_pendientes ?? 0);
        const correspondientes = Number(periodo.dias_correspondientes ?? 0);
        if (operacion === 'quitar') {
          if (disponibles <= 0) {
            notificarErrorFormulario(
              formAjustarDias,
              `El período ${periodo.periodo} no tiene días disponibles para quitar.`
            );
            return false;
          }
          if (dias > disponibles) {
            notificarErrorFormulario(
              formAjustarDias,
              `No puedes quitar ${dias} día(s) al año ${periodo.periodo} porque solo tiene ${disponibles} día(s) disponibles.`
            );
            inputAjusteDias?.focus();
            return false;
          }
        } else {
          const maximoSumable = Math.max(0, correspondientes - disponibles);
          if (maximoSumable <= 0) {
            notificarErrorFormulario(
              formAjustarDias,
              `El período ${periodo.periodo} ya alcanzó el máximo de ${correspondientes} día(s) disponibles.`
            );
            return false;
          }
          if (dias > maximoSumable) {
            notificarErrorFormulario(
              formAjustarDias,
              `No puedes sumar ${dias} día(s) al año ${periodo.periodo} porque solo faltan ${maximoSumable} día(s) para alcanzar el máximo de ${correspondientes} días.`
            );
            inputAjusteDias?.focus();
            return false;
          }
        }

        const motivo = String(textareaAjusteMotivo?.value || '').trim();
        if (motivo.length < 5) {
          notificarErrorFormulario(
            formAjustarDias,
            'El motivo del ajuste es obligatorio (mínimo 5 caracteres).'
          );
          textareaAjusteMotivo?.focus();
          return false;
        }

        const res = await Solicitud.post(
          `/api/vacaciones/historial-empleado/${empleadoHistorialActualId}/ajustar-dias`,
          {
            periodo_vacaciones_id: Number(periodo.periodo_vacaciones_id),
            operacion,
            dias,
            motivo,
          }
        );

        if (!res.ok || !res.data?.ok) {
          notificarErrorFormulario(
            formAjustarDias,
            res.message || res.data?.message || 'No se pudo aplicar el ajuste de días.'
          );
          return false;
        }

        mostrarToast('success', res.data?.message || 'Ajuste de días aplicado correctamente.');
        await Promise.all([
          consultarHistorialEmpleado(empleadoHistorialActualId),
          cargarDetallesVacaciones(),
        ]);
        return true;
      },
    });
  });

  selectHistorialEmpleado?.addEventListener('change', (evento) => {
    const empleadoId = Number(evento.target.value || 0);
    consultarHistorialEmpleado(empleadoId);
  });

  vincularBotonRefrescarTabla({
    boton: '#btn-refrescar-historial-vacaciones',
    recargar: () => {
      const empleadoId = empleadoHistorialActualId || Number(selectHistorialEmpleado?.value || 0);
      return consultarHistorialEmpleado(empleadoId);
    },
  });

  document.getElementById('tabla-detalles-vacaciones')?.addEventListener('click', (evento) => {
    const botonEmp = evento.target.closest('button[data-abrir-historial-emp]');
    if (!botonEmp) return;
    const empId = Number(botonEmp.dataset.abrirHistorialEmp || 0);
    if (!empId) return;
    modalHistorial.abrir();
    consultarHistorialEmpleado(empId);
  });

  cargarDetallesVacaciones();
});

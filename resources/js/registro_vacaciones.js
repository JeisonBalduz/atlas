import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import {
  crearAlertaConfirmacion,
  limpiarAlertaFormulario,
  notificarErrorFormulario,
  notificarExitoFormulario,
} from '/js/components/alerta/alerta.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { refrescarReglasCalendario } from '/js/components/calendario/calendario.js';
import { clonarEstadoCargando, clonarEstadoError } from '/js/components/modal/estadosModal.js';
import { Modal } from '/js/components/modal/Modal.js';
import {
  crearMarkupSelectPersonalizado,
  inicializarSelectsPersonalizados,
} from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import {
  columnasTablaVacaciones,
  varianteEstatusVacaciones,
} from '/js/templates/tabla_vacaciones.js';
import {
  calcularDiasDisfrutadosPorCorte,
  calcularDiasHabiles,
  calcularFechaFinalHabiles,
  esDiaHabilInces,
  esFechaIsoValida,
  establecerFeriadosRemotos,
} from '/js/utils/calcularDiasHabiles.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import {
  fechaIsoAVisual,
  fechaVisualAIso,
  formatearFecha,
  inicializarCampoFechaDobleFormato,
  inicializarRangoFechasDobleFormato,
  parsearFechaFlexible,
} from '/js/utils/formatearFecha.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

const toggleMensajeCampo = (nodoError, mensaje = '') => {
  if (!nodoError) return;
  if (mensaje) {
    nodoError.textContent = mensaje;
    nodoError.classList.remove('hidden');
  } else {
    nodoError.textContent = '';
    nodoError.classList.add('hidden');
  }
};

const actualizarCalculoVacaciones = ({
  inputInicio,
  inputInicioIso = null,
  inputDias,
  inputFin,
  inputFinIso = null,
  nodoReincorporacion,
  nodoErrorInicio,
  nodoErrorDias,
  saldoMaximo = null,
}) => {
  const inicioTexto = String(inputInicio?.value || '').trim();
  const inicio = fechaVisualAIso(inputInicioIso?.value || inicioTexto);
  const diasTexto = String(inputDias?.value || '').trim();

  toggleMensajeCampo(nodoErrorInicio, '');
  toggleMensajeCampo(nodoErrorDias, '');

  let hayError = false;

  if (inicioTexto !== '' && (!inicio || !esFechaIsoValida(inicio) || !esDiaHabilInces(inicio))) {
    toggleMensajeCampo(
      nodoErrorInicio,
      'La fecha de inicio debe ser un día hábil laborable de lunes a viernes, no feriado.'
    );
    hayError = true;
  }

  let dias = 0;
  if (diasTexto !== '') {
    if (!/^\d+$/.test(diasTexto) || Number(diasTexto) < 1) {
      toggleMensajeCampo(nodoErrorDias, 'Ingresa una cantidad entera de días mayor o igual a 1.');
      hayError = true;
    } else {
      dias = Number(diasTexto);
      if (saldoMaximo !== null && dias > saldoMaximo) {
        toggleMensajeCampo(
          nodoErrorDias,
          `Los días ingresados, ${dias}, superan el saldo disponible de ${saldoMaximo} días.`
        );
        hayError = true;
      }
    }
  }

  if (hayError || inicio === '' || dias < 1) {
    if (inputFin) inputFin.value = '';
    if (inputFinIso) inputFinIso.value = '';
    if (nodoReincorporacion) {
      nodoReincorporacion.textContent = '';
      nodoReincorporacion.classList.add('hidden');
    }
    return { valido: false, inicio, dias, fechaFinal: '', fechaReincorporacion: '' };
  }

  const { fechaFinal, fechaReincorporacion } = calcularFechaFinalHabiles(inicio, dias);
  if (!fechaFinal) {
    if (inputFin) inputFin.value = '';
    if (inputFinIso) inputFinIso.value = '';
    if (nodoReincorporacion) {
      nodoReincorporacion.textContent = '';
      nodoReincorporacion.classList.add('hidden');
    }
    return { valido: false, inicio, dias, fechaFinal: '', fechaReincorporacion: '' };
  }

  if (inputFin) inputFin.value = fechaIsoAVisual(fechaFinal);
  if (inputFinIso) inputFinIso.value = fechaFinal;
  if (nodoReincorporacion && fechaReincorporacion) {
    nodoReincorporacion.textContent = `Reincorporación estimada: ${formatearFecha(fechaReincorporacion)}, siguiente día hábil`;
    nodoReincorporacion.classList.remove('hidden');
  }

  return { valido: true, inicio, dias, fechaFinal, fechaReincorporacion };
};

const renderDetalleVacaciones = (detalle) => {
  const filasPeriodos = (detalle.periodos_descontados || [])
    .map(
      (periodoItem) => `
        <li class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm">
          <span class="font-medium text-zinc-900">Período ${periodoItem.periodo}</span>
          <span class="font-semibold text-marca-700">${periodoItem.dias_descontados ?? periodoItem.dia_descontados ?? 0} días descontados</span>
        </li>
      `
    )
    .join('');

  const filasReposos = (detalle.reposos_afectados || [])
    .map(
      (reposoItem) => `
        <li class="flex items-center justify-between rounded-lg border border-sky-200 bg-sky-50 px-3.5 py-2 text-xs text-sky-900">
          <span>Reposo: ${reposoItem.tipo_reposo || 'Médico'} · ${formatearFecha(reposoItem.fecha_inicio_reposo)} al ${formatearFecha(reposoItem.fecha_fin_reposo)}</span>
          <span class="font-semibold">${reposoItem.dias_afectados} días reintegrados</span>
        </li>
      `
    )
    .join('');

  const filasHistorial = (detalle.historial || [])
    .map(
      (historialItem) => `
        <li class="rounded-lg border border-slate-200 bg-white p-3 text-sm">
          <div class="flex flex-wrap items-center justify-between gap-2">
            ${crearBadge(historialItem.estatus_descripcion || historialItem.estatus || 'Movimiento', varianteEstatusVacaciones(historialItem.estatus_descripcion || historialItem.estatus))}
            <span class="text-xs text-zinc-500">${formatearFecha(historialItem.fecha_registro)}</span>
          </div>
          <p class="mt-1.5 text-xs text-zinc-700">${historialItem.observacion || 'Sin observación'}</p>
        </li>
      `
    )
    .join('');

  const plantilla = document.getElementById('tpl-detalle-vacaciones');
  if (plantilla instanceof HTMLTemplateElement) {
    const fragmento = plantilla.content.cloneNode(true);
    const listaPeriodos = fragmento.querySelector('[data-lista-periodos]');
    const seccionReposos = fragmento.querySelector('[data-seccion-reposos]');
    const listaReposos = fragmento.querySelector('[data-lista-reposos]');
    const listaHistorial = fragmento.querySelector('[data-lista-historial]');

    if (listaPeriodos) {
      listaPeriodos.innerHTML =
        filasPeriodos || '<li class="text-xs text-zinc-500">Sin desglose registrado aún; se aplica al aprobar.</li>';
    }
    if (filasReposos && seccionReposos && listaReposos) {
      seccionReposos.classList.remove('hidden');
      listaReposos.innerHTML = filasReposos;
    }
    if (listaHistorial) {
      listaHistorial.innerHTML = filasHistorial || '<li class="text-xs text-zinc-500">Sin movimientos registrados.</li>';
    }
    return fragmento;
  }

  return '';
};

// Clona <template id="tpl-form-editar-vacaciones"> y precarga fechas, días y firma de gerencia.
const construirNodoEdicionVacaciones = (registro) => {
  const tpl = document.getElementById('tpl-form-editar-vacaciones');
  const frag = tpl.content.cloneNode(true);
  const editInicioIso = parsearFechaFlexible(registro.fecha_inicio)?.iso || '';
  const editFinIso = parsearFechaFlexible(registro.fecha_final)?.iso || '';
  const esTerminada =
    Number(registro.estatus) === 0 ||
    String(registro.estatus_descripcion || '').trim().toLowerCase() === 'terminada';

  const inpInicio = frag.querySelector('#edit-vac-inicio');
  const inpInicioIso = frag.querySelector('#edit-vac-inicio-iso');
  const inpDias = frag.querySelector('#edit-vac-dias');
  const inpFin = frag.querySelector('#edit-vac-fin');
  const inpFinIso = frag.querySelector('#edit-vac-fin-iso');
  const inpReinc = frag.querySelector('#edit-vac-reincorporacion');
  const chkGerencia = frag.querySelector('input[name="gerencia"]');

  if (inpInicio) inpInicio.value = fechaIsoAVisual(editInicioIso);
  if (inpInicioIso) inpInicioIso.value = editInicioIso;
  if (inpDias) inpDias.value = String(registro.dias_solicitado || 1);
  if (inpFin) inpFin.value = fechaIsoAVisual(editFinIso);
  if (inpFinIso) inpFinIso.value = editFinIso;
  if (chkGerencia) chkGerencia.checked = Boolean(registro.requiere_gerencia);

  if (esTerminada) {
    if (inpInicio) {
      inpInicio.readOnly = true;
      inpInicio.disabled = true;
      inpInicio.classList.remove('bg-slate-50', 'focus:bg-white');
      inpInicio.classList.add('bg-slate-100', 'font-semibold', 'text-zinc-700', 'cursor-not-allowed');
    }
    if (inpDias) {
      inpDias.readOnly = true;
      inpDias.disabled = true;
      inpDias.classList.remove('bg-slate-50', 'focus:bg-white');
      inpDias.classList.add('bg-slate-100', 'font-semibold', 'text-zinc-700', 'cursor-not-allowed');
    }
    if (inpFin) {
      inpFin.disabled = true;
    }
    if (inpReinc) {
      inpReinc.textContent = 'Vacación terminada: las fechas de inicio y fin no pueden editarse.';
      inpReinc.classList.remove('hidden');
    }
  }

  return frag;
};

/**
 * Calcula los días hábiles disfrutados hasta `fechaCorte` manteniendo coherencia
 * con el rango original de la solicitud (sea exclusivo desde inicio+1 o inclusivo).
 *
 * @param {string} fechaInicioIso
 * @param {string} fechaFinalIso
 * @param {string} fechaCorteIso
 * @param {number} totalSolicitado
 * @returns {number}
 */
const calcularDiasDisfrutadosHastaCorte = (fechaInicioIso, fechaFinalIso, fechaCorteIso, totalSolicitado) => {
  const esRangoInclusivo =
    calcularDiasHabiles(fechaInicioIso, fechaFinalIso) === totalSolicitado;

  const contados = esRangoInclusivo
    ? calcularDiasHabiles(fechaInicioIso, fechaCorteIso)
    : calcularDiasDisfrutadosPorCorte(fechaInicioIso, fechaCorteIso);

  return Math.max(0, Math.min(totalSolicitado, contados));
};

// Clona <template id="tpl-form-suspender-vacaciones"> y asigna la alerta, rango válido y días totales.
const construirNodoSuspenderVacaciones = (registro) => {
  const tpl = document.getElementById('tpl-form-suspender-vacaciones');
  const frag = tpl.content.cloneNode(true);
  const fechaInicio = parsearFechaFlexible(registro.fecha_inicio)?.iso || '';
  const fechaFinal = parsearFechaFlexible(registro.fecha_final)?.iso || '';
  const totalDias = Number(registro.dias_solicitado || 0);

  const slotAlerta = frag.querySelector('[data-slot-alerta-suspender]');
  if (slotAlerta) {
    slotAlerta.innerHTML = crearAlertaConfirmacion({
      variante: 'yellow',
      icono: 'pause-circle',
      mensajeHtml: `Al suspender la solicitud de <strong>${registro.nombre_completo}</strong> por ${totalDias} días hábiles del <strong>${formatearFecha(fechaInicio)}</strong> al <strong>${formatearFecha(fechaFinal)}</strong>, los días no disfrutados se reintegrarán automáticamente a sus períodos abiertos.`,
    });
  }

  const inpCorte = frag.querySelector('#susp-fecha-corte');
  const inpCorteIso = frag.querySelector('#susp-fecha-corte-iso');
  const txtAyuda = frag.querySelector('[data-susp-rango-ayuda]');
  const inpDisfrutados = frag.querySelector('#susp-dias-disfrutados');
  const inpReintegrar = frag.querySelector('#susp-dias-reintegrar');

  const disfrutadosIniciales = fechaInicio
    ? calcularDiasDisfrutadosHastaCorte(fechaInicio, fechaFinal, fechaInicio, totalDias)
    : 0;
  const reintegrarIniciales = Math.max(0, totalDias - disfrutadosIniciales);

  if (inpCorte) inpCorte.value = fechaIsoAVisual(fechaInicio);
  if (inpCorteIso) inpCorteIso.value = fechaInicio;
  if (txtAyuda) {
    txtAyuda.textContent = `Rango válido: ${formatearFecha(fechaInicio)} al ${formatearFecha(fechaFinal)}. Indica la fecha hasta donde disfrutó; los días restantes se reintegrarán al saldo.`;
  }
  if (inpDisfrutados) inpDisfrutados.value = String(disfrutadosIniciales);
  if (inpReintegrar) inpReintegrar.value = String(reintegrarIniciales);

  return frag;
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const nodoTabla = document.getElementById('tabla-vacaciones');
  const esAdmin = nodoTabla?.dataset?.esAdmin === '1';
  const modalDetalle = new Modal('#modal-detalle-vacaciones');
  const modalAccion = new Modal('#modal-accion-vacaciones');

  const selectEmpleado = document.getElementById('empleado_id');
  const tarjetaSaldo = document.getElementById('tarjeta-saldo-vacaciones');
  const alertaReposoActivo = document.getElementById('alerta-reposo-activo-vacaciones');
  const textoAlertaReposo = document.getElementById('texto-alerta-reposo-vacaciones');
  const alertaVacacionVigente = document.getElementById('alerta-vacacion-vigente');
  const textoAlertaVacacion = document.getElementById('texto-alerta-vacacion-vigente');
  const nodoDiasPendientes = document.getElementById('saldo-dias-pendientes');
  const nodoPeriodosActivos = document.getElementById('saldo-periodos-activos');
  const inputInicio = document.getElementById('fecha_inicio');
  const inputInicioIso = document.getElementById('fecha_inicio_iso');
  const inputDias = document.getElementById('dias_solicitado');
  const inputFin = document.getElementById('fecha_final');
  const inputFinIso = document.getElementById('fecha_final_iso');
  const nodoReincorporacion = document.getElementById('texto-reincorporacion-vacaciones');
  const nodoErrorInicio = document.getElementById('fecha_inicio-error');
  const nodoErrorDias = document.getElementById('dias_solicitado-error');
  const filtroVacFechaInicio = document.getElementById('filtro-vac-fecha-inicio');
  const filtroVacFechaFin = document.getElementById('filtro-vac-fecha-fin');
  const filtroEstatus = document.getElementById('filtro-estatus-vacaciones');

  const rangoFiltroFechas = inicializarRangoFechasDobleFormato(filtroVacFechaInicio, filtroVacFechaFin, {
    alCambiarRango: () => cargarSolicitudes(),
  });

  let saldoActualEmpleado = null;
  let reposoActivoEmpleado = null;
  let vacacionVigenteEmpleado = null;
  let ultimoRangoDisponibilidadConsultado = '';
  let calEditInicioActivo = null;
  let recalcularEditActivo = null;

  if (inputDias) {
    inputDias.min = '1';
    inputDias.step = '1';
    inputDias.inputMode = 'numeric';
  }
  if (inputFin) {
    inputFin.readOnly = true;
    inputFin.classList.remove('bg-slate-50');
    inputFin.classList.add('bg-slate-100', 'font-semibold', 'text-zinc-700', 'cursor-not-allowed');
  }

  const actualizarResumenCards = (resumen) => {
    if (!resumen) return;
    if (resumen.aprobadas !== undefined) {
      animarValorMetrica('#resumen-vacaciones-aprobadas', resumen.aprobadas);
    }
    animarValorMetrica(
      '#resumen-vacaciones-pendientes',
      `${resumen.pendientes ?? 0} pendientes · ${resumen.suspendidas ?? 0} suspendidas / reposo`,
    );
  };

  const recalcularPrincipal = () => {
    const resultado = actualizarCalculoVacaciones({
      inputInicio,
      inputInicioIso,
      inputDias,
      inputFin,
      inputFinIso,
      nodoReincorporacion,
      nodoErrorInicio,
      nodoErrorDias,
      saldoMaximo: saldoActualEmpleado,
    });

    const empId = selectEmpleado?.value || '';
    const fIni = inputInicioIso?.value || '';
    const fFin = inputFinIso?.value || '';
    const claveRango = `${empId}|${fIni}|${fFin}`;
    if (empId && fIni && fFin && claveRango !== ultimoRangoDisponibilidadConsultado) {
      ultimoRangoDisponibilidadConsultado = claveRango;
      consultarSaldoEmpleado(empId);
    }

    return resultado;
  };

  /**
   * Sincroniza las alertas de bloqueo (reposo médico activo, vacaciones individuales
   * o vacaciones colectivas en curso) y habilita o deshabilita el botón de envío.
   *
   * @param {{
   *   reposoActivo?: Object|null,
   *   mensajeReposo?: string,
   *   vacacionVigente?: Object|null,
   *   mensajeVacacion?: string,
   *   bloqueoDisponibilidad?: Object|null
   * }} [estado]
   * @returns {void}
   */
  const actualizarBloqueosSolicitud = ({
    reposoActivo = null,
    mensajeReposo = '',
    vacacionVigente = null,
    mensajeVacacion = '',
    bloqueoDisponibilidad = null,
  } = {}) => {
    reposoActivoEmpleado = reposoActivo || null;
    vacacionVigenteEmpleado = vacacionVigente || null;
    const formularioVacaciones = document.getElementById('formulario-vacaciones');
    const botonSubmit = formularioVacaciones?.querySelector('button[type="submit"]');

    const bloqueoColectiva =
      bloqueoDisponibilidad && bloqueoDisponibilidad.motivo === 'vacaciones_colectivas_activas'
        ? bloqueoDisponibilidad
        : null;

    const bloqueoAusenciaSolapada =
      bloqueoDisponibilidad &&
      (bloqueoDisponibilidad.motivo === 'permiso_solapado' ||
        bloqueoDisponibilidad.motivo === 'reposo_solapado')
        ? bloqueoDisponibilidad
        : null;

    if (reposoActivoEmpleado || bloqueoAusenciaSolapada) {
      const textoFinalReposo = reposoActivoEmpleado
        ? mensajeReposo ||
          `El trabajador posee un reposo médico activo (${reposoActivoEmpleado.tipo_reposo || 'Reposo médico'}) vigente hasta el ${
            reposoActivoEmpleado.fecha_fin_visual || formatearFecha(reposoActivoEmpleado.fecha_fin)
          }. No puede solicitar vacaciones hasta que culmine.`
        : bloqueoAusenciaSolapada.mensaje ||
          'El trabajador posee un permiso o reposo que se solapa con el rango de fechas solicitado.';

      if (textoAlertaReposo) textoAlertaReposo.textContent = textoFinalReposo;
      alertaReposoActivo?.classList.remove('hidden');
    } else {
      if (textoAlertaReposo) textoAlertaReposo.textContent = '';
      alertaReposoActivo?.classList.add('hidden');
    }

    if (vacacionVigenteEmpleado || bloqueoColectiva) {
      const textoFinalVacacion = vacacionVigenteEmpleado
        ? mensajeVacacion ||
          `El trabajador posee vacaciones vigentes en curso hasta el ${
            vacacionVigenteEmpleado.fecha_final_visual || formatearFecha(vacacionVigenteEmpleado.fecha_final)
          }. No puede registrar una nueva solicitud hasta culminarlas (salvo suspensión o interrupción por reposo médico).`
        : bloqueoColectiva.mensaje ||
          'El trabajador se encuentra actualmente en período de vacaciones colectivas.';

      if (textoAlertaVacacion) textoAlertaVacacion.textContent = textoFinalVacacion;
      alertaVacacionVigente?.classList.remove('hidden');
    } else {
      if (textoAlertaVacacion) textoAlertaVacacion.textContent = '';
      alertaVacacionVigente?.classList.add('hidden');
    }

    const estaBloqueado = Boolean(
      reposoActivoEmpleado || vacacionVigenteEmpleado || bloqueoColectiva || bloqueoAusenciaSolapada
    );
    if (estaBloqueado) {
      window.lucide?.createIcons();
    }
    if (botonSubmit) {
      botonSubmit.disabled = estaBloqueado;
      botonSubmit.classList.toggle('opacity-60', estaBloqueado);
      botonSubmit.classList.toggle('cursor-not-allowed', estaBloqueado);
    }
  };

  const consultarSaldoEmpleado = async (empleadoId) => {
    saldoActualEmpleado = null;
    actualizarBloqueosSolicitud();
    if (inputDias) inputDias.removeAttribute('max');

    if (!empleadoId) {
      ultimoRangoDisponibilidadConsultado = '';
      tarjetaSaldo?.classList.add('hidden');
      recalcularPrincipal();
      return;
    }

    const fechaInicio = inputInicioIso?.value || '';
    const fechaFinal = inputFinIso?.value || '';
    ultimoRangoDisponibilidadConsultado = `${empleadoId}|${fechaInicio}|${fechaFinal}`;
    const paramsSaldo = fechaInicio && fechaFinal ? { fecha_inicio: fechaInicio, fecha_final: fechaFinal } : {};

    const res = await Solicitud.get(`/api/vacaciones/saldo/${empleadoId}`, {
      params: paramsSaldo,
      claveCancelacion: 'saldo-vacaciones',
    });

    if (res.aborted) return;
    if (!res.ok || !res.data?.ok) {
      tarjetaSaldo?.classList.add('hidden');
      recalcularPrincipal();
      return;
    }

    const saldo = res.data.data || {};
    const diasPendientes = Number(saldo.dias_pendientes || 0);
    saldoActualEmpleado = diasPendientes;
    const periodosTexto = saldo.resumen_periodos || 'Sin períodos abiertos';

    if (inputDias && diasPendientes > 0) {
      inputDias.max = String(diasPendientes);
    }
    if (nodoDiasPendientes) {
      nodoDiasPendientes.textContent = `${diasPendientes} días`;
      nodoDiasPendientes.dataset.dias = String(diasPendientes);
    }
    if (nodoPeriodosActivos) nodoPeriodosActivos.textContent = periodosTexto;
    tarjetaSaldo?.classList.remove('hidden');
    actualizarBloqueosSolicitud({
      reposoActivo: saldo.reposo_activo || null,
      mensajeReposo: saldo.mensaje_bloqueo_reposo || '',
      vacacionVigente: saldo.vacacion_vigente || null,
      mensajeVacacion: saldo.mensaje_bloqueo_vacacion || '',
      bloqueoDisponibilidad: saldo.bloqueo_disponibilidad || null,
    });
    recalcularPrincipal();
  };

  selectEmpleado?.addEventListener('change', () => consultarSaldoEmpleado(selectEmpleado.value));

  const ctrlInicio = inicializarCampoFechaDobleFormato(inputInicio, {
    inputIso: inputInicioIso,
    soloHabiles: true,
    alSeleccionar: recalcularPrincipal,
  });
  const calInicio = ctrlInicio?.cal || null;

  inputInicio?.addEventListener('input', recalcularPrincipal);
  inputInicio?.addEventListener('change', recalcularPrincipal);
  inputDias?.addEventListener('input', recalcularPrincipal);
  inputDias?.addEventListener('change', recalcularPrincipal);

  const cargarFeriadosLocales = async () => {
    const anioActual = new Date().getFullYear();
    const res = await Solicitud.get('/api/vacaciones/feriados', {
      params: { anio_inicio: anioActual - 1, anio_fin: anioActual + 2 },
      claveCancelacion: 'feriados-vacaciones',
    });

    if (!res.ok || !res.data?.ok) return;
    const fechas = Array.isArray(res.data.data?.fechas) ? res.data.data.fechas : [];
    if (fechas.length === 0) return;

    establecerFeriadosRemotos(fechas);
    refrescarReglasCalendario(calInicio);
    if (ctrlInicioColectivas?.cal) {
      refrescarReglasCalendario(ctrlInicioColectivas.cal);
    }
    if (calEditInicioActivo) {
      refrescarReglasCalendario(calEditInicioActivo);
    }
    recalcularPrincipal();
    recalcularColectivas();
    recalcularEditActivo?.();
  };

  const ejecutarCambioEstatus = async (id, payload) => {
    const res = await Solicitud.post(`/api/vacaciones/estatus/${id}`, payload);
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo actualizar la solicitud de vacaciones.');
      return false;
    }

    mostrarToast('success', res.data.message || 'Solicitud de vacaciones actualizada.');
    await refrescarTablaYSaldo();
    return true;
  };

  const abrirConfirmacionAprobacion = (registro, porGerencia) => {
    const id = registro.solicitud_vacaciones_id;
    const etiquetaNivel = porGerencia ? 'Gerencia' : 'Recursos Humanos';
    const nuevoEstatus = porGerencia ? 4 : 2;
    const requiereGerencia = Boolean(registro.requiere_gerencia ?? registro.gerencia);
    const notaDescuento = !porGerencia && requiereGerencia
      ? 'Tras esta aprobación de Recursos Humanos, se habilitará la aprobación final por Gerencia para descontar los días.'
      : 'Los días se descontarán desde los períodos abiertos más antiguos.';

    modalAccion.abrir({
      titulo: `Aprobar por ${etiquetaNivel}`,
      subtitulo: `Solicitud #${id} · ${registro.nombre_completo}`,
      contenidoHtml: crearAlertaConfirmacion({
        variante: 'green',
        icono: 'check-circle',
        mensajeHtml: `¿Confirmas aprobar por <strong>${etiquetaNivel}</strong> los <strong>${registro.dias_solicitado} días hábiles</strong> del ${formatearFecha(registro.fecha_inicio)} al ${formatearFecha(registro.fecha_final)}? ${notaDescuento}`,
      }),
      mostrarConfirmar: true,
      textoConfirmar: `Aprobar por ${etiquetaNivel}`,
      varianteConfirmar: 'green',
      alConfirmar: () => ejecutarCambioEstatus(id, { estatus: nuevoEstatus }),
    });
  };

  /**
   * Abre el diálogo de confirmación para negar una solicitud por Recursos Humanos (3) o Gerencia (5).
   *
   * @param {Object} registro
   * @param {boolean} porGerencia
   * @returns {void}
   */
  const abrirConfirmacionNegacion = (registro, porGerencia) => {
    const id = registro.solicitud_vacaciones_id;
    const etiquetaNivel = porGerencia ? 'Gerencia' : 'Recursos Humanos';
    const nuevoEstatus = porGerencia ? 5 : 3;

    modalAccion.abrir({
      titulo: `Negar por ${etiquetaNivel}`,
      subtitulo: `Solicitud #${id} · ${registro.nombre_completo}`,
      contenidoHtml: crearAlertaConfirmacion({
        variante: 'red',
        icono: 'shield-x',
        mensajeHtml: `¿Confirmas negar por <strong>${etiquetaNivel}</strong> la solicitud de <strong>${registro.dias_solicitado} días hábiles</strong> del ${formatearFecha(registro.fecha_inicio)} al ${formatearFecha(registro.fecha_final)}? Si tenía días descontados serán reintegrados al saldo.`,
      }),
      mostrarConfirmar: true,
      textoConfirmar: `Negar por ${etiquetaNivel}`,
      varianteConfirmar: 'green',
      alConfirmar: () => ejecutarCambioEstatus(id, { estatus: nuevoEstatus }),
    });
  };

  const abrirModalSuspender = (registro) => {
    const id = registro.solicitud_vacaciones_id;
    const fechaInicioSol = parsearFechaFlexible(registro.fecha_inicio)?.iso || '';
    const fechaFinalSol = parsearFechaFlexible(registro.fecha_final)?.iso || '';
    const totalSolicitado = Math.max(0, Number(registro.dias_solicitado || 0));
    let ctrlCorteModal = null;

    modalAccion.abrir({
      titulo: `Suspender vacaciones · #${id}`,
      subtitulo: `${registro.nombre_completo} · ${formatearFecha(fechaInicioSol)} al ${formatearFecha(fechaFinalSol)}`,
      contenidoNodo: construirNodoSuspenderVacaciones(registro),
      mostrarConfirmar: true,
      textoConfirmar: 'Suspender y reintegrar',
      varianteConfirmar: 'green',
      alAbrir: (dlg) => {
        const inputCorte = dlg.querySelector('#susp-fecha-corte');
        const inputCorteIso = dlg.querySelector('#susp-fecha-corte-iso');
        const inputDisfrutados = dlg.querySelector('#susp-dias-disfrutados');
        const inputReintegrar = dlg.querySelector('#susp-dias-reintegrar');
        const nodoErrorCorte = dlg.querySelector('#susp-fecha-corte-error');

        const recalcularSuspension = () => {
          const fechaCorte =
            ctrlCorteModal?.obtenerIso() ||
            parsearFechaFlexible(inputCorteIso?.value || inputCorte?.value)?.iso ||
            '';
          toggleMensajeCampo(nodoErrorCorte, '');

          if (!esFechaIsoValida(fechaCorte) || fechaCorte < fechaInicioSol || fechaCorte > fechaFinalSol) {
            if (inputDisfrutados) inputDisfrutados.value = '0';
            if (inputReintegrar) inputReintegrar.value = String(totalSolicitado);
            toggleMensajeCampo(
              nodoErrorCorte,
              `La fecha debe estar entre ${formatearFecha(fechaInicioSol)} y ${formatearFecha(fechaFinalSol)}.`
            );
            return false;
          }

          const disfrutados = calcularDiasDisfrutadosHastaCorte(
            fechaInicioSol,
            fechaFinalSol,
            fechaCorte,
            totalSolicitado
          );
          const reintegrar = Math.max(0, totalSolicitado - disfrutados);

          if (inputDisfrutados) inputDisfrutados.value = String(disfrutados);
          if (inputReintegrar) inputReintegrar.value = String(reintegrar);
          return true;
        };

        ctrlCorteModal = inicializarCampoFechaDobleFormato(inputCorte, {
          inputIso: inputCorteIso,
          soloHabiles: true,
          minDate: fechaInicioSol,
          maxDate: fechaFinalSol,
          alSeleccionar: recalcularSuspension,
        });

        inputCorte?.addEventListener('input', recalcularSuspension);
        inputCorte?.addEventListener('change', recalcularSuspension);
        recalcularSuspension();
      },
      alConfirmar: async (dlg) => {
        const form = dlg.querySelector('#form-suspender-vacaciones');
        const inputCorte = dlg.querySelector('#susp-fecha-corte');
        const inputCorteIso = dlg.querySelector('#susp-fecha-corte-iso');
        const fechaCorte =
          ctrlCorteModal?.obtenerIso() ||
          parsearFechaFlexible(inputCorteIso?.value || inputCorte?.value || form?.elements?.fecha_corte?.value)?.iso ||
          '';
        const observacion = form?.elements?.observacion?.value?.trim() || '';

        if (!esFechaIsoValida(fechaCorte) || fechaCorte < fechaInicioSol || fechaCorte > fechaFinalSol) {
          notificarErrorFormulario(
            form,
            `La fecha hasta donde disfrutó debe estar entre ${formatearFecha(fechaInicioSol)} y ${formatearFecha(fechaFinalSol)}.`
          );
          return false;
        }

        const disfrutados = calcularDiasDisfrutadosHastaCorte(
          fechaInicioSol,
          fechaFinalSol,
          fechaCorte,
          totalSolicitado
        );

        const res = await Solicitud.post(`/api/vacaciones/estatus/${id}`, {
          estatus: 7,
          fecha_corte: fechaCorte,
          dias_disfrutados: disfrutados,
          observacion,
        });

        if (!res.ok || !res.data?.ok) {
          notificarErrorFormulario(form, res.message || 'No se pudo suspender la vacación.');
          return false;
        }

        notificarExitoFormulario(form, res.data.message || 'Vacación suspendida y días reintegrados.');
        await refrescarTablaYSaldo();
        return true;
      },
    });
  };

  const abrirModalEditar = (registro) => {
    const id = registro.solicitud_vacaciones_id;
    const esTerminada =
      Number(registro.estatus) === 0 ||
      String(registro.estatus_descripcion || '').trim().toLowerCase() === 'terminada';
    let saldoEditMaximo = null;

    modalAccion.abrir({
      titulo: `Editar solicitud #${id}`,
      subtitulo: `${registro.nombre_completo} · ${registro.cedula}`,
      contenidoNodo: construirNodoEdicionVacaciones(registro),
      mostrarConfirmar: true,
      textoConfirmar: 'Guardar cambios',
      varianteConfirmar: 'green',
      alAbrir: (dlg) => {
        if (esTerminada) {
          calEditInicioActivo = null;
          recalcularEditActivo = null;
          return;
        }

        const editInicio = dlg.querySelector('#edit-vac-inicio');
        const editInicioIso = dlg.querySelector('#edit-vac-inicio-iso');
        const editDias = dlg.querySelector('#edit-vac-dias');
        const editFin = dlg.querySelector('#edit-vac-fin');
        const editFinIso = dlg.querySelector('#edit-vac-fin-iso');
        const editReinc = dlg.querySelector('#edit-vac-reincorporacion');
        const editErrIni = dlg.querySelector('#edit-vac-inicio-error');
        const editErrDias = dlg.querySelector('#edit-vac-dias-error');

        const recalcularEdit = () =>
          actualizarCalculoVacaciones({
            inputInicio: editInicio,
            inputInicioIso: editInicioIso,
            inputDias: editDias,
            inputFin: editFin,
            inputFinIso: editFinIso,
            nodoReincorporacion: editReinc,
            nodoErrorInicio: editErrIni,
            nodoErrorDias: editErrDias,
            saldoMaximo: saldoEditMaximo,
          });

        recalcularEditActivo = recalcularEdit;
        const ctrlEditInicio = inicializarCampoFechaDobleFormato(editInicio, {
          inputIso: editInicioIso,
          soloHabiles: true,
          alSeleccionar: recalcularEdit,
        });
        calEditInicioActivo = ctrlEditInicio?.cal || null;

        editInicio?.addEventListener('input', recalcularEdit);
        editInicio?.addEventListener('change', recalcularEdit);
        editDias?.addEventListener('input', recalcularEdit);
        editDias?.addEventListener('change', recalcularEdit);

        recalcularEdit();

        if (registro.empleado_id) {
          Solicitud.get(`/api/vacaciones/saldo/${registro.empleado_id}`, {
            claveCancelacion: 'saldo-vacaciones-editar',
          }).then((resSaldo) => {
            if (resSaldo.aborted || !resSaldo.ok || !resSaldo.data?.ok) return;
            const disponibles = Number(resSaldo.data.data?.dias_pendientes || 0);
            const estatusNum = Number(registro.estatus);
            const requiereGerencia = Boolean(registro.requiere_gerencia ?? registro.gerencia);
            const yaDescontada = estatusNum === 4 || (estatusNum === 2 && !requiereGerencia);
            saldoEditMaximo = yaDescontada
              ? disponibles + Number(registro.dias_solicitado || 0)
              : disponibles;
            if (editDias && saldoEditMaximo > 0) {
              editDias.max = String(saldoEditMaximo);
            }
            recalcularEdit();
          });
        }
      },
      alConfirmar: async (dlg) => {
        const form = dlg.querySelector('#form-editar-vacaciones');
        const gerencia = Boolean(form?.elements?.gerencia?.checked);

        if (esTerminada) {
          const inicioOrig = parsearFechaFlexible(registro.fecha_inicio)?.iso || '';
          const finOrig = parsearFechaFlexible(registro.fecha_final)?.iso || '';
          const diasOrig = Number(registro.dias_solicitado || 1);

          const res = await Solicitud.put(`/api/vacaciones/${id}`, {
            fecha_inicio: inicioOrig,
            fecha_final: finOrig,
            dias_solicitados: diasOrig,
            gerencia,
          });

          if (!res.ok || !res.data?.ok) {
            notificarErrorFormulario(form, res.message || 'No se pudo actualizar la solicitud.');
            return false;
          }

          notificarExitoFormulario(form, res.data.message || 'Solicitud actualizada correctamente.');
          await refrescarTablaYSaldo();
          return true;
        }

        const editInicio = dlg.querySelector('#edit-vac-inicio');
        const editInicioIso = dlg.querySelector('#edit-vac-inicio-iso');
        const editDias = form?.elements?.dias_solicitados;
        const editFin = dlg.querySelector('#edit-vac-fin');
        const editFinIso = dlg.querySelector('#edit-vac-fin-iso');
        const editReinc = dlg.querySelector('#edit-vac-reincorporacion');
        const editErrIni = dlg.querySelector('#edit-vac-inicio-error');
        const editErrDias = dlg.querySelector('#edit-vac-dias-error');

        const calculo = actualizarCalculoVacaciones({
          inputInicio: editInicio,
          inputInicioIso: editInicioIso,
          inputDias: editDias,
          inputFin: editFin,
          inputFinIso: editFinIso,
          nodoReincorporacion: editReinc,
          nodoErrorInicio: editErrIni,
          nodoErrorDias: editErrDias,
          saldoMaximo: saldoEditMaximo,
        });

        if (!calculo.valido) {
          const msg =
            editErrIni?.textContent ||
            editErrDias?.textContent ||
            'Verifica la fecha de inicio hábil y la cantidad de días a disfrutar.';
          notificarErrorFormulario(form, msg);
          return false;
        }

        const res = await Solicitud.put(`/api/vacaciones/${id}`, {
          fecha_inicio: calculo.inicio,
          fecha_final: calculo.fechaFinal,
          dias_solicitados: calculo.dias,
          gerencia,
        });

        if (!res.ok || !res.data?.ok) {
          notificarErrorFormulario(form, res.message || 'No se pudo actualizar la solicitud.');
          return false;
        }

        notificarExitoFormulario(form, res.data.message || 'Solicitud actualizada correctamente.');
        await refrescarTablaYSaldo();
        return true;
      },
    });
  };

  const verDetalleSolicitud = async (registro) => {
    const id = registro.solicitud_vacaciones_id;
    modalDetalle.abrir({
      titulo: `Solicitud #${id} · ${registro.nombre_completo || 'Trabajador'}`,
      subtitulo: `${formatearFecha(registro.fecha_inicio)} al ${formatearFecha(registro.fecha_final)} · ${registro.dias_solicitado} días hábiles`,
      contenidoNodo: clonarEstadoCargando('Consultando períodos e historial...'),
      mostrarConfirmar: false,
    });

    const res = await Solicitud.get(`/api/vacaciones/${id}`);
    if (!res.ok || !res.data?.ok) {
      modalDetalle.establecerContenido(
        clonarEstadoError({ mensaje: 'No se pudo cargar el detalle de la solicitud.' })
      );
      return;
    }

    const detalle = res.data.data || {};
    const estatusNum = Number(registro.estatus);
    const requiereGerencia = Boolean(registro.requiere_gerencia ?? registro.gerencia);
    const esPendiente = estatusNum === 1 || registro.estatus_descripcion === 'Pendiente';
    const esperaGerencia = estatusNum === 2 && requiereGerencia;
    const puedeAprobarEnDetalle = esAdmin && (esPendiente || esperaGerencia);
    const contenidoDetalle = renderDetalleVacaciones(detalle);

    modalDetalle.abrir({
      titulo: `Solicitud #${id} · ${registro.nombre_completo || 'Trabajador'}`,
      subtitulo: `${formatearFecha(registro.fecha_inicio)} al ${formatearFecha(registro.fecha_final)} · ${registro.dias_solicitado} días hábiles`,
      ...(contenidoDetalle instanceof Node
        ? { contenidoNodo: contenidoDetalle }
        : { contenidoHtml: contenidoDetalle }),
      mostrarConfirmar: puedeAprobarEnDetalle,
      textoConfirmar: esperaGerencia ? 'Aprobar por Gerencia' : 'Aprobar por RRHH',
      varianteConfirmar: 'green',
      alConfirmar: puedeAprobarEnDetalle
        ? () => ejecutarCambioEstatus(id, { estatus: esperaGerencia ? 4 : 2 })
        : null,
    });
  };

  const tabla = new GestorDataTable('#tabla-vacaciones', {
    datos: [],
    ordenInicial: [],
    columnas: columnasTablaVacaciones(esAdmin),
    alFiltrar: (filas) => {
      let aprobadas = 0;
      let pendientes = 0;
      let suspendidas = 0;

      filas.forEach((f) => {
        const codigo = Number(f.estatus_codigo ?? f.estatus ?? 0);
        const texto = String(f.estatus_texto || f.estatus_label || '').toLowerCase();
        if (codigo === 4 || (texto.includes('aprobada') && !texto.includes('rrhh'))) {
          aprobadas += 1;
        } else if (codigo === 6 || texto.includes('suspend')) {
          suspendidas += 1;
        } else if (codigo === 1 || codigo === 2 || texto.includes('pendiente') || texto.includes('rrhh')) {
          pendientes += 1;
        }
      });

      actualizarResumenCards({ aprobadas, pendientes, suspendidas });
    },
    alAccionar: (accion, registro) => {
      if (accion === 'mostrar') return verDetalleSolicitud(registro);
      if (accion === 'aprobar-rrhh') return abrirConfirmacionAprobacion(registro, false);
      if (accion === 'aprobar-gerencia') return abrirConfirmacionAprobacion(registro, true);
      if (accion === 'negar-rrhh') return abrirConfirmacionNegacion(registro, false);
      if (accion === 'negar-gerencia') return abrirConfirmacionNegacion(registro, true);
      if (accion === 'suspender') return abrirModalSuspender(registro);
      if (accion === 'editar') return abrirModalEditar(registro);
    },
  });

  /**
   * Consulta las solicitudes de vacaciones aplicando los filtros activos (fecha inicio, fecha fin y estatus).
   *
   * @returns {Promise<void>}
   */
  const cargarSolicitudes = async () => {
    const params = leerFiltros({
      fechaInicio: rangoFiltroFechas?.inicio,
      fechaFin: rangoFiltroFechas?.fin,
      estatusTexto: filtroEstatus,
    });

    const res = await Solicitud.get('/api/vacaciones', {
      params,
      claveCancelacion: 'vacaciones:listar',
    });
    if (res.aborted) return;
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron consultar las solicitudes de vacaciones.');
      return;
    }

    const lista = Array.isArray(res.data.data) ? res.data.data : [];
    actualizarResumenCards(res.data.resumen);
    tabla.actualizarDatos(lista);
  };

  /**
   * Recarga en paralelo la tabla de solicitudes y el saldo del trabajador actualmente seleccionado.
   *
   * @returns {Promise<void>}
   */
  const refrescarTablaYSaldo = async () => {
    await Promise.all([
      cargarSolicitudes(),
      selectEmpleado?.value ? consultarSaldoEmpleado(selectEmpleado.value) : Promise.resolve(),
    ]);
  };

  filtroEstatus?.addEventListener('change', () => {
    cargarSolicitudes();
  });

  vincularBotonRefrescarTabla({
    tabla,
    filtros: [filtroVacFechaInicio, filtroVacFechaFin, filtroEstatus],
    alLimpiar: () => {
      rangoFiltroFechas?.inicio?.limpiar();
      rangoFiltroFechas?.fin?.limpiar();
      rangoFiltroFechas?.fin?.cal?.set?.('minDate', '1930-01-01');
    },
    recargar: cargarSolicitudes,
  });

  const formulario = document.getElementById('formulario-vacaciones');
  let enviando = false;

  formulario?.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    if (enviando) return;

    const empleadoId = Number(selectEmpleado?.value || 0);
    const gerencia = Boolean(document.getElementById('gerencia')?.checked);

    if (!empleadoId) {
      notificarErrorFormulario(formulario, 'Debes seleccionar el trabajador solicitante.');
      return;
    }

    if (reposoActivoEmpleado) {
      notificarErrorFormulario(
        formulario,
        textoAlertaReposo?.textContent ||
          'El trabajador posee un reposo médico activo y no puede solicitar vacaciones hasta su culminación.'
      );
      return;
    }

    if (vacacionVigenteEmpleado) {
      notificarErrorFormulario(
        formulario,
        textoAlertaVacacion?.textContent ||
          'El trabajador tiene vacaciones en curso y no puede solicitar nuevas hasta culminarlas.'
      );
      return;
    }

    const calculo = recalcularPrincipal();
    if (!calculo.inicio) {
      notificarErrorFormulario(formulario, 'Selecciona una fecha de inicio válida.');
      return;
    }

    if (!esFechaIsoValida(calculo.inicio) || !esDiaHabilInces(calculo.inicio)) {
      notificarErrorFormulario(
        formulario,
        'La fecha de inicio debe ser un día hábil laborable de lunes a viernes, no feriado.'
      );
      return;
    }

    const diasRaw = String(inputDias?.value || '').trim();
    if (!/^\d+$/.test(diasRaw) || Number(diasRaw) < 1) {
      notificarErrorFormulario(formulario, 'Ingresa una cantidad entera de días mayor o igual a 1.');
      return;
    }

    const dias = Number(diasRaw);
    if (saldoActualEmpleado !== null && saldoActualEmpleado < dias) {
      notificarErrorFormulario(
        formulario,
        `El trabajador dispone de ${saldoActualEmpleado} días pendientes y está solicitando ${dias} días hábiles.`
      );
      return;
    }

    if (!calculo.valido || !calculo.fechaFinal) {
      notificarErrorFormulario(formulario, 'No se pudo calcular la fecha final de vacaciones.');
      return;
    }

    enviando = true;
    const btnSubmit = formulario.querySelector('button[type="submit"]');
    if (btnSubmit) btnSubmit.disabled = true;

    try {
      const res = await Solicitud.post('/api/vacaciones', {
        empleado_id: empleadoId,
        dias_solicitados: dias,
        fecha_inicio: calculo.inicio,
        fecha_final: calculo.fechaFinal,
        gerencia,
      });

      if (!res.ok || !res.data?.ok) {
        notificarErrorFormulario(formulario, res.message || 'No se pudo registrar la solicitud de vacaciones.');
        return;
      }

      notificarExitoFormulario(formulario, res.data.message || 'Solicitud de vacaciones registrada correctamente.');
      formulario.reset();
      ctrlInicio?.limpiar();
      if (inputFin) inputFin.value = '';
      if (inputFinIso) inputFinIso.value = '';
      if (inputDias) inputDias.removeAttribute('max');
      if (nodoReincorporacion) {
        nodoReincorporacion.textContent = '';
        nodoReincorporacion.classList.add('hidden');
      }
      toggleMensajeCampo(nodoErrorInicio, '');
      toggleMensajeCampo(nodoErrorDias, '');
      limpiarAlertaFormulario(formulario);
      tarjetaSaldo?.classList.add('hidden');
      saldoActualEmpleado = null;
      actualizarBloqueosSolicitud();
      await cargarSolicitudes();
    } finally {
      enviando = false;
      if (btnSubmit) btnSubmit.disabled = false;
    }
  });

  // Dropdown de Colectivas y Semana Santa + Modales anuales
  const contenedorDropdownColectivas = document.getElementById('contenedor-dropdown-colectivas');
  const btnDropdownColectivas = document.getElementById('btn-dropdown-colectivas');
  const menuDropdownColectivas = document.getElementById('menu-dropdown-colectivas');
  const opcionColectivas = document.getElementById('opcion-vacaciones-colectivas');
  const opcionSemanaSanta = document.getElementById('opcion-vacaciones-semana-santa');
  const opcionSuspenderGlobal = document.getElementById('opcion-suspender-vacaciones');

  /**
   * Alterna la visibilidad del menú desplegable Colectivas / Semana Santa.
   *
   * @param {boolean} [forzarEstado]
   * @returns {void}
   */
  const alternarDropdownColectivas = (forzarEstado) => {
    if (!menuDropdownColectivas || !btnDropdownColectivas) return;
    const abrir = typeof forzarEstado === 'boolean' ? forzarEstado : menuDropdownColectivas.classList.contains('hidden');
    menuDropdownColectivas.classList.toggle('hidden', !abrir);
    btnDropdownColectivas.setAttribute('aria-expanded', abrir ? 'true' : 'false');
  };

  btnDropdownColectivas?.addEventListener('click', (evento) => {
    evento.stopPropagation();
    alternarDropdownColectivas();
  });

  document.addEventListener('click', (evento) => {
    if (contenedorDropdownColectivas && !contenedorDropdownColectivas.contains(evento.target)) {
      alternarDropdownColectivas(false);
    }
  });

  document.addEventListener('keydown', (evento) => {
    if (evento.key === 'Escape') {
      alternarDropdownColectivas(false);
    }
  });

  // Gestión de Vacaciones Colectivas Anuales (Cláusula 29)
  const modalColectivas = document.getElementById('modal-vacaciones-colectivas')
    ? new Modal('#modal-vacaciones-colectivas')
    : null;
  const formColectivas = document.getElementById('form-vacaciones-colectivas');
  const inputDiasColectivas = document.getElementById('colectivas_dias');
  const inputInicioColectivas = document.getElementById('colectivas_fecha_inicio');
  const inputInicioColectivasIso = document.getElementById('colectivas_fecha_inicio_iso');
  const inputFinColectivas = document.getElementById('colectivas_fecha_fin');
  const inputFinColectivasIso = document.getElementById('colectivas_fecha_fin_iso');
  const nodoRemanenteColectivas = document.getElementById('colectivas-resumen-remanente');
  const nodoTotalElegibles = document.getElementById('colectivas-total-elegibles');
  const nodoAnioColectivas = document.getElementById('colectivas-anio');
  const nodoAlertaBloqueo = document.getElementById('colectivas-alerta-bloqueo');
  const nodoMensajeBloqueo = document.getElementById('colectivas-mensaje-bloqueo');
  const nodoEnlacePrecarga = document.getElementById('colectivas-enlace-precarga');

  /**
   * Calcula automáticamente la fecha fin de Vacaciones Colectivas a partir de la fecha de inicio
   * hábil y los días ingresados, manteniendo el campo fecha fin de solo lectura.
   *
   * @returns {{ inicio: string, fin: string, dias: number }}
   */
  const recalcularColectivas = () => {
    const inicioTexto = String(inputInicioColectivas?.value || '').trim();
    const inicioIso =
      ctrlInicioColectivas?.obtenerIso?.() ||
      parsearFechaFlexible(inputInicioColectivasIso?.value || inicioTexto)?.iso ||
      '';
    const dias = Number(inputDiasColectivas?.value || 0);

    if (
      !inicioIso
      || !esFechaIsoValida(inicioIso)
      || !esDiaHabilInces(inicioIso)
      || !Number.isInteger(dias)
      || dias < 1
      || dias > 30
    ) {
      if (inputFinColectivas) inputFinColectivas.value = '';
      if (inputFinColectivasIso) inputFinColectivasIso.value = '';
      return { inicio: inicioIso, fin: '', dias };
    }

    const { fechaFinal } = calcularFechaFinalHabiles(inicioIso, dias);
    if (!fechaFinal) {
      if (inputFinColectivas) inputFinColectivas.value = '';
      if (inputFinColectivasIso) inputFinColectivasIso.value = '';
      return { inicio: inicioIso, fin: '', dias };
    }

    if (inputFinColectivas) inputFinColectivas.value = fechaIsoAVisual(fechaFinal);
    if (inputFinColectivasIso) inputFinColectivasIso.value = fechaFinal;
    return { inicio: inicioIso, fin: fechaFinal, dias };
  };

  const ctrlInicioColectivas = inicializarCampoFechaDobleFormato(inputInicioColectivas, {
    inputIso: inputInicioColectivasIso,
    soloHabiles: true,
    alSeleccionar: recalcularColectivas,
  });

  // Actualiza en vivo el resumen de días descontados vs días acumulados por año (30 - D).
  const actualizarResumenDiasColectivas = () => {
    const raw = Number(inputDiasColectivas?.value || 0);
    const dias = Number.isInteger(raw) && raw >= 1 && raw <= 30 ? raw : 0;
    const acumulados = Math.max(0, 30 - dias);

    if (!nodoRemanenteColectivas) return;
    if (dias <= 0) {
      nodoRemanenteColectivas.textContent = 'Ingresa un valor entero entre 1 y 30 días hábiles.';
      return;
    }

    nodoRemanenteColectivas.innerHTML = `De 30 días anuales, se descontarán <strong>${dias}</strong> días colectivos y cada trabajador acumulará <strong>${acumulados}</strong> días pendientes.`;
  };

  inputInicioColectivas?.addEventListener('input', recalcularColectivas);
  inputInicioColectivas?.addEventListener('change', recalcularColectivas);
  inputDiasColectivas?.addEventListener('input', () => {
    actualizarResumenDiasColectivas();
    recalcularColectivas();
  });
  inputDiasColectivas?.addEventListener('change', () => {
    actualizarResumenDiasColectivas();
    recalcularColectivas();
  });

  opcionColectivas?.addEventListener('click', async () => {
    alternarDropdownColectivas(false);
    if (!modalColectivas) return;
    limpiarAlertaFormulario(formColectivas);

    const resInfo = await Solicitud.get('/api/vacaciones/colectivas/info', {
      claveCancelacion: 'info-colectivas',
    });

    if (resInfo.aborted) return;
    const info = resInfo.ok && resInfo.data?.ok ? resInfo.data.data || {} : {};
    const bloqueado = Boolean(info.ya_generada_anio);

    if (nodoTotalElegibles && info.total_elegibles !== undefined) {
      nodoTotalElegibles.textContent = String(info.total_elegibles);
    }
    if (nodoAnioColectivas && info.anio !== undefined) {
      nodoAnioColectivas.textContent = String(info.anio);
    }
    if (inputDiasColectivas) {
      inputDiasColectivas.value = String(info.dias_defecto ?? 17);
      inputDiasColectivas.disabled = bloqueado;
    }
    if (inputInicioColectivas) inputInicioColectivas.disabled = bloqueado;
    if (inputFinColectivas) {
      inputFinColectivas.readOnly = true;
      inputFinColectivas.value = '';
    }
    if (inputFinColectivasIso) inputFinColectivasIso.value = '';
    ctrlInicioColectivas?.limpiar();
    actualizarResumenDiasColectivas();

    nodoAlertaBloqueo?.classList.toggle('hidden', !bloqueado);
    if (bloqueado && nodoMensajeBloqueo) {
      nodoMensajeBloqueo.textContent = info.tiene_precarga_pendiente
        ? `Ya existe una precarga de vacaciones colectivas pendiente para el año ${info.anio}. Revísala o cancélala antes de generar otra.`
        : `Ya se registró la carga de vacaciones colectivas del año ${info.anio}. Solo se permite una carga colectiva por año.`;
      nodoEnlacePrecarga?.classList.toggle('hidden', !info.tiene_precarga_pendiente);
      nodoEnlacePrecarga?.classList.toggle('inline-flex', Boolean(info.tiene_precarga_pendiente));
    }

    modalColectivas.abrir({
      mostrarConfirmar: !bloqueado,
      textoConfirmar: 'Generar precarga colectiva',
      varianteConfirmar: 'green',
      alConfirmar: async () => {
        const calculo = recalcularColectivas();
        const dias = calculo.dias;
        const fechaInicio = calculo.inicio;
        const fechaFin = calculo.fin;

        if (!esFechaIsoValida(fechaInicio) || !esDiaHabilInces(fechaInicio)) {
          notificarErrorFormulario(formColectivas, 'Debes indicar una fecha de inicio hábil válida.');
          return false;
        }
        if (!Number.isInteger(dias) || dias < 1 || dias > 30) {
          notificarErrorFormulario(formColectivas, 'Ingresa una cantidad entera válida entre 1 y 30 días.');
          return false;
        }
        if (!esFechaIsoValida(fechaFin) || fechaFin < fechaInicio) {
          notificarErrorFormulario(formColectivas, 'No se pudo calcular la fecha fin de las vacaciones colectivas.');
          return false;
        }

        const res = await Solicitud.post('/api/vacaciones/colectivas/generar', {
          dias_colectivos: dias,
          fecha_inicio: fechaInicio,
          fecha_fin: fechaFin,
        });

        if (!res.ok || !res.data?.ok) {
          notificarErrorFormulario(formColectivas, res.message || 'No se pudo generar la precarga colectiva.');
          return false;
        }

        mostrarToast('success', res.data.message || 'Precarga colectiva generada correctamente.');
        window.location.href = res.data.data?.url_precarga || '/vacaciones/colectivas/precarga';
        return true;
      },
    });
  });

  // Gestión de Semana Santa Anual (1 a 3 días descontados al trabajador, 1 carga al año)
  const modalSemanaSanta = document.getElementById('modal-vacaciones-semana-santa')
    ? new Modal('#modal-vacaciones-semana-santa')
    : null;
  const formSemanaSanta = document.getElementById('form-vacaciones-semana-santa');
  const inputDiasSemanaSanta = document.getElementById('semana_santa_dias');
  const inputInicioSemanaSanta = document.getElementById('semana_santa_fecha_inicio');
  const inputFinSemanaSanta = document.getElementById('semana_santa_fecha_fin');
  const nodoElegiblesSemanaSanta = document.getElementById('semana-santa-total-elegibles');
  const nodoAnioSemanaSanta = document.getElementById('semana-santa-anio');
  const nodoAlertaSemanaSanta = document.getElementById('semana-santa-alerta-bloqueo');
  const nodoMensajeSemanaSanta = document.getElementById('semana-santa-mensaje-bloqueo');

  const rangoFechasSemanaSanta = inicializarRangoFechasDobleFormato(
    inputInicioSemanaSanta,
    inputFinSemanaSanta,
    {
      soloHabiles: true,
      alCambiarRango: (rangoActual) => {
        if (rangoActual.inicioIso && !rangoActual.finIso) {
          const dias = Number(inputDiasSemanaSanta?.value || 0);
          if (Number.isInteger(dias) && dias >= 1 && dias <= 3) {
            const calculoFin = calcularFechaFinalHabiles(rangoActual.inicioIso, dias);
            if (calculoFin?.fechaFinal) {
              rangoFechasSemanaSanta?.fin?.fijarIso?.(calculoFin.fechaFinal);
            }
          }
        }
      },
    }
  );

  /**
   * Abre el modal de Semana Santa consultando elegibles y estado de bloqueo anual.
   *
   * @returns {Promise<void>}
   */
  opcionSemanaSanta?.addEventListener('click', async () => {
    alternarDropdownColectivas(false);
    if (!modalSemanaSanta) return;
    limpiarAlertaFormulario(formSemanaSanta);

    const resInfo = await Solicitud.get('/api/vacaciones/semana-santa/info', {
      claveCancelacion: 'info-semana-santa',
    });

    if (resInfo.aborted) return;
    const info = resInfo.ok && resInfo.data?.ok ? resInfo.data.data || {} : {};

    if (nodoElegiblesSemanaSanta && info.total_elegibles !== undefined) {
      nodoElegiblesSemanaSanta.textContent = String(info.total_elegibles);
    }
    if (nodoAnioSemanaSanta && info.anio !== undefined) {
      nodoAnioSemanaSanta.textContent = String(info.anio);
    }

    const bloqueado = Boolean(info.ya_generada_anio);
    if (inputDiasSemanaSanta) {
      inputDiasSemanaSanta.value = String(info.dias_defecto ?? 3);
      inputDiasSemanaSanta.disabled = bloqueado;
    }
    if (inputInicioSemanaSanta) inputInicioSemanaSanta.disabled = bloqueado;
    if (inputFinSemanaSanta) inputFinSemanaSanta.disabled = bloqueado;
    rangoFechasSemanaSanta?.inicio?.limpiar();
    rangoFechasSemanaSanta?.fin?.limpiar();

    nodoAlertaSemanaSanta?.classList.toggle('hidden', !bloqueado);
    if (bloqueado && nodoMensajeSemanaSanta) {
      nodoMensajeSemanaSanta.textContent = `Ya se registró la carga de Semana Santa del año ${info.anio}. Solo se permite una carga anual.`;
    }

    modalSemanaSanta.abrir({
      mostrarConfirmar: !bloqueado,
      textoConfirmar: 'Cargar Semana Santa',
      varianteConfirmar: 'green',
      alConfirmar: async () => {
        const dias = Number(inputDiasSemanaSanta?.value || 0);
        const fechaInicio = rangoFechasSemanaSanta?.inicio?.obtenerIso() || '';
        const fechaFin = rangoFechasSemanaSanta?.fin?.obtenerIso() || '';

        if (!esFechaIsoValida(fechaInicio) || !esFechaIsoValida(fechaFin)) {
          notificarErrorFormulario(formSemanaSanta, 'Debes indicar la fecha de inicio y la fecha fin de Semana Santa.');
          return false;
        }
        if (fechaFin < fechaInicio) {
          notificarErrorFormulario(formSemanaSanta, 'La fecha fin no puede ser menor que la fecha de inicio.');
          return false;
        }
        if (!Number.isInteger(dias) || dias < 1 || dias > 3) {
          notificarErrorFormulario(formSemanaSanta, 'Ingresa una cantidad entera entre 1 y 3 días hábiles.');
          return false;
        }

        const res = await Solicitud.post('/api/vacaciones/semana-santa/generar', {
          dias_semana_santa: dias,
          fecha_inicio: fechaInicio,
          fecha_fin: fechaFin,
        });

        if (!res.ok || !res.data?.ok) {
          notificarErrorFormulario(formSemanaSanta, res.message || 'No se pudo procesar Semana Santa.');
          return false;
        }

        mostrarToast('success', res.data.message || 'Semana Santa aplicada correctamente.');
        await refrescarTablaYSaldo();
        return true;
      },
    });
  });

  /**
   * Abre el modal global de suspensión desde el menú Opciones, cargando las solicitudes
   * suspendibles y permitiendo elegir al trabajador y la fecha de corte.
   */
  opcionSuspenderGlobal?.addEventListener('click', async () => {
    alternarDropdownColectivas(false);

    const resLista = await Solicitud.get('/api/vacaciones/suspendibles', {
      claveCancelacion: 'vacaciones-suspendibles',
    });

    if (resLista.aborted) return;
    if (!resLista.ok || !resLista.data?.ok) {
      mostrarToast('error', resLista.message || 'No se pudieron consultar las vacaciones suspendibles.');
      return;
    }

    const lista = Array.isArray(resLista.data.data) ? resLista.data.data : [];
    const tpl = document.getElementById('tpl-form-suspender-vacaciones-global');
    if (!(tpl instanceof HTMLTemplateElement)) return;

    const frag = tpl.content.cloneNode(true);
    const mapaRegistros = new Map();
    const opcionesSelect = {};
    lista.forEach((item) => {
      const clave = String(item.solicitud_vacaciones_id);
      mapaRegistros.set(clave, item);
      opcionesSelect[clave] = `${item.nombre_completo} (${item.cedula}) · ${formatearFecha(item.fecha_inicio)} al ${formatearFecha(item.fecha_final)} [${item.estatus_descripcion}]`;
    });

    let ctrlCorteGlobal = null;
    let registroActivo = null;

    modalAccion.abrir({
      titulo: 'Suspender vacaciones de un trabajador',
      subtitulo: 'Selecciona una solicitud activa o pendiente y define la fecha hasta donde disfrutó.',
      contenidoNodo: frag,
      mostrarConfirmar: lista.length > 0,
      textoConfirmar: 'Suspender y reintegrar',
      varianteConfirmar: 'green',
      alAbrir: (dlg) => {
        const slotSelect = dlg.querySelector('#susp-global-slot-select');
        const estadoVacio = dlg.querySelector('#susp-global-estado-vacio');
        const bloqueDetalle = dlg.querySelector('#susp-global-detalle-campos');
        const slotAlerta = dlg.querySelector('[data-slot-alerta-suspender]');
        const inputCorte = dlg.querySelector('#susp-global-fecha-corte');
        const inputCorteIso = dlg.querySelector('#susp-global-fecha-corte-iso');
        const txtAyuda = dlg.querySelector('[data-susp-rango-ayuda]');
        const inputDisfrutados = dlg.querySelector('#susp-global-dias-disfrutados');
        const inputReintegrar = dlg.querySelector('#susp-global-dias-reintegrar');
        const nodoErrorCorte = dlg.querySelector('#susp-global-fecha-corte-error');

        if (lista.length === 0) {
          estadoVacio?.classList.remove('hidden');
          return;
        }

        if (slotSelect) {
          slotSelect.innerHTML = crearMarkupSelectPersonalizado({
            id: 'susp-global-solicitud-id',
            nombre: 'solicitud_vacaciones_id',
            etiqueta: 'Trabajador y solicitud de vacaciones *',
            opciones: opcionesSelect,
            placeholder: 'Buscar trabajador por nombre o cédula...',
            requerido: true,
            buscador: true,
          });
          inicializarSelectsPersonalizados(dlg);
        }

        const selectSolicitud = dlg.querySelector('#susp-global-solicitud-id');

        const recalcularSuspensionGlobal = () => {
          if (!registroActivo) return false;
          const fechaInicioSol = parsearFechaFlexible(registroActivo.fecha_inicio)?.iso || '';
          const fechaFinalSol = parsearFechaFlexible(registroActivo.fecha_final)?.iso || '';
          const totalSolicitado = Math.max(0, Number(registroActivo.dias_solicitado || 0));
          const fechaCorte =
            ctrlCorteGlobal?.obtenerIso() ||
            parsearFechaFlexible(inputCorteIso?.value || inputCorte?.value)?.iso ||
            '';

          toggleMensajeCampo(nodoErrorCorte, '');

          if (!esFechaIsoValida(fechaCorte) || fechaCorte < fechaInicioSol || fechaCorte > fechaFinalSol) {
            if (inputDisfrutados) inputDisfrutados.value = '0';
            if (inputReintegrar) inputReintegrar.value = String(totalSolicitado);
            toggleMensajeCampo(
              nodoErrorCorte,
              `La fecha debe estar entre ${formatearFecha(fechaInicioSol)} y ${formatearFecha(fechaFinalSol)}.`
            );
            return false;
          }

          const disfrutados = calcularDiasDisfrutadosHastaCorte(
            fechaInicioSol,
            fechaFinalSol,
            fechaCorte,
            totalSolicitado
          );
          const reintegrar = Math.max(0, totalSolicitado - disfrutados);

          if (inputDisfrutados) inputDisfrutados.value = String(disfrutados);
          if (inputReintegrar) inputReintegrar.value = String(reintegrar);
          return true;
        };

        inputCorte?.addEventListener('input', recalcularSuspensionGlobal);
        inputCorte?.addEventListener('change', recalcularSuspensionGlobal);

        selectSolicitud?.addEventListener('change', () => {
          const elegido = mapaRegistros.get(String(selectSolicitud.value || '')) || null;
          registroActivo = elegido;

          if (!elegido) {
            bloqueDetalle?.classList.add('hidden');
            return;
          }

          const fechaInicioSol = parsearFechaFlexible(elegido.fecha_inicio)?.iso || '';
          const fechaFinalSol = parsearFechaFlexible(elegido.fecha_final)?.iso || '';
          const totalDias = Number(elegido.dias_solicitado || 0);

          if (slotAlerta) {
            slotAlerta.innerHTML = crearAlertaConfirmacion({
              variante: 'yellow',
              icono: 'pause-circle',
              mensajeHtml: `Al suspender la solicitud de <strong>${elegido.nombre_completo}</strong> por ${totalDias} días hábiles del <strong>${formatearFecha(fechaInicioSol)}</strong> al <strong>${formatearFecha(fechaFinalSol)}</strong>, los días no disfrutados se reintegrarán automáticamente a sus períodos abiertos.`,
            });
          }

          if (txtAyuda) {
            txtAyuda.textContent = `Rango válido: ${formatearFecha(fechaInicioSol)} al ${formatearFecha(fechaFinalSol)}. Indica la fecha hasta donde disfrutó; los días restantes se reintegrarán al saldo.`;
          }

          if (inputCorte) inputCorte.value = fechaIsoAVisual(fechaInicioSol);
          if (inputCorteIso) inputCorteIso.value = fechaInicioSol;

          ctrlCorteGlobal?.cal?.destroy?.();
          ctrlCorteGlobal = inicializarCampoFechaDobleFormato(inputCorte, {
            inputIso: inputCorteIso,
            soloHabiles: true,
            minDate: fechaInicioSol,
            maxDate: fechaFinalSol,
            alSeleccionar: recalcularSuspensionGlobal,
          });

          bloqueDetalle?.classList.remove('hidden');
          recalcularSuspensionGlobal();
          window.lucide?.createIcons();
        });
      },
      alConfirmar: async (dlg) => {
        const form = dlg.querySelector('#form-suspender-vacaciones-global');
        const selectSolicitud = dlg.querySelector('#susp-global-solicitud-id');
        const solicitudId = Number(selectSolicitud?.value || 0);

        if (!solicitudId || !registroActivo) {
          notificarErrorFormulario(form, 'Selecciona un trabajador y su solicitud de vacaciones a suspender.');
          return false;
        }

        const fechaInicioSol = parsearFechaFlexible(registroActivo.fecha_inicio)?.iso || '';
        const fechaFinalSol = parsearFechaFlexible(registroActivo.fecha_final)?.iso || '';
        const totalSolicitado = Math.max(0, Number(registroActivo.dias_solicitado || 0));
        const inputCorte = dlg.querySelector('#susp-global-fecha-corte');
        const inputCorteIso = dlg.querySelector('#susp-global-fecha-corte-iso');
        const fechaCorte =
          ctrlCorteGlobal?.obtenerIso() ||
          parsearFechaFlexible(inputCorteIso?.value || inputCorte?.value)?.iso ||
          '';
        const observacion = form?.elements?.observacion?.value?.trim() || '';

        if (!esFechaIsoValida(fechaCorte) || fechaCorte < fechaInicioSol || fechaCorte > fechaFinalSol) {
          notificarErrorFormulario(
            form,
            `La fecha hasta donde disfrutó debe estar entre ${formatearFecha(fechaInicioSol)} y ${formatearFecha(fechaFinalSol)}.`
          );
          return false;
        }

        const disfrutados = calcularDiasDisfrutadosHastaCorte(
          fechaInicioSol,
          fechaFinalSol,
          fechaCorte,
          totalSolicitado
        );

        const res = await Solicitud.post(`/api/vacaciones/estatus/${solicitudId}`, {
          estatus: 7,
          fecha_corte: fechaCorte,
          dias_disfrutados: disfrutados,
          observacion,
        });

        if (!res.ok || !res.data?.ok) {
          notificarErrorFormulario(form, res.message || 'No se pudo suspender la vacación.');
          return false;
        }

        mostrarToast('success', res.data.message || 'Vacación suspendida y días reintegrados.');
        await refrescarTablaYSaldo();
        return true;
      },
    });
  });

  cargarFeriadosLocales();
  cargarSolicitudes();
});

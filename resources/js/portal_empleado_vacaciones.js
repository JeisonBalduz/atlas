import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { limpiarAlertaFormulario, notificarErrorFormulario, notificarExitoFormulario } from '/js/components/alerta/alerta.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { calcularFechaFinalHabiles, establecerFeriadosRemotos } from '/js/utils/calcularDiasHabiles.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { formatearFecha, inicializarCampoFechaDobleFormato, inicializarRangoFechasDobleFormato } from '/js/utils/formatearFecha.js';
import { escaparHtml } from '/js/utils/html.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

const BADGE_ESTATUS = {
  0: ['Terminado', 'zinc'],
  1: ['Pendiente', 'yellow'],
  2: ['Aprobado RRHH', 'green'],
  3: ['Negado RRHH', 'red'],
  4: ['Aprobado Gerencia', 'green'],
  5: ['Negado Gerencia', 'red'],
  6: ['Suspendida (Reposo)', 'sky'],
  7: ['Suspendida (Reintegro)', 'sky'],
};

const renderPeriodos = (periodos = []) => {
  const tbody = document.getElementById('tbody-portal-periodos');
  if (!tbody) return;
  if (!Array.isArray(periodos) || periodos.length === 0) {
    tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-xs text-zinc-500">Sin períodos vacacionales registrados.</td></tr>';
    return;
  }

  tbody.innerHTML = periodos
    .map((p) => {
      const tipo = p.es_colectiva ? 'Colectiva' : p.es_semana_santa ? 'Semana Santa' : 'Individual';
      const estVar = String(p.estado_vacaciones || '').toLowerCase() === 'pendiente' ? 'yellow' : 'green';
      return `
        <tr class="hover:bg-slate-50 transition-colors">
          <td class="py-2.5 px-3 font-semibold text-zinc-900">${escaparHtml(p.periodo)}</td>
          <td class="py-2.5 px-3 text-center text-zinc-700">${Number(p.dias_correspondientes ?? 0)}</td>
          <td class="py-2.5 px-3 text-center text-zinc-700">${Number(p.dias_disfrutados ?? 0)}</td>
          <td class="py-2.5 px-3 text-center font-bold text-marca">${Number(p.dias_pendientes ?? 0)}</td>
          <td class="py-2.5 px-3 text-center">${crearBadge(tipo, p.es_colectiva ? 'marca' : 'sky')}</td>
          <td class="py-2.5 px-3 text-center">${crearBadge(p.estado_vacaciones || '—', estVar)}</td>
        </tr>
      `;
    })
    .join('');
};

const actualizarKpis = (resumen) => {
  if (!resumen) return;
  const disponibles = Number(resumen.dias_disponibles ?? 0);
  const periodosPend = Number(resumen.periodos_pendientes ?? 0);
  animarValorMetrica('#kpi-portal-vac-disponibles', disponibles);
  animarValorMetrica('#kpi-portal-vac-disfrutados', resumen.dias_disfrutados ?? 0);
  animarValorMetrica('#kpi-portal-vac-periodos', periodosPend);
  animarValorMetrica('#kpi-portal-vac-solicitudes', resumen.total_solicitudes ?? 0);

  const saldoEl = document.getElementById('saldo-dias-pendientes-portal');
  if (saldoEl) {
    saldoEl.dataset.dias = String(disponibles);
    saldoEl.textContent = `${disponibles} día${disponibles === 1 ? '' : 's'}`;
  }
  const perEl = document.getElementById('saldo-periodos-activos-portal');
  if (perEl) {
    perEl.textContent = `${periodosPend} período${periodosPend === 1 ? '' : 's'} activo${periodosPend === 1 ? '' : 's'}`;
  }
};

document.addEventListener('DOMContentLoaded', async () => {
  inicializarSelectsPersonalizados();
  const promesaFeriados = Solicitud.get('/api/vacaciones/feriados', { cacheTtlMs: 300000 })
    .then((resFeriados) => {
      if (resFeriados.ok && resFeriados.data?.ok && Array.isArray(resFeriados.data.data?.fechas)) {
        establecerFeriadosRemotos(resFeriados.data.data.fechas);
      }
    })
    .catch(() => {
      // Continuar con feriados locales por defecto
    });

  const tablaEl = document.getElementById('tabla-portal-vacaciones');
  if (!tablaEl) {
    await promesaFeriados;
    return;
  }

  const filtroEstatus = document.getElementById('filtro-pv-estatus');
  const form = document.getElementById('form-portal-vacaciones');
  const inputDias = document.getElementById('pv_dias_solicitado');
  const inputFinal = document.getElementById('pv_fecha_final');
  const inputFinalIso = document.getElementById('pv_fecha_final_iso');
  const textoReincorporacion = document.getElementById('texto-reincorporacion-portal');
  const nodoErrorDias = document.getElementById('pv_dias_solicitado-error');

  let saldoDisponible = Number(document.getElementById('saldo-dias-pendientes-portal')?.dataset.dias ?? 0);
  let tabla = null;

  const toggleErrorDias = (mensaje = '') => {
    if (!nodoErrorDias) return;
    if (mensaje) {
      nodoErrorDias.textContent = mensaje;
      nodoErrorDias.classList.remove('hidden');
    } else {
      nodoErrorDias.textContent = '';
      nodoErrorDias.classList.add('hidden');
    }
  };

  const sincronizarLimiteDias = (disponibles) => {
    saldoDisponible = Math.max(0, Number(disponibles ?? 0));
    if (inputDias) {
      inputDias.min = '1';
      inputDias.step = '1';
      inputDias.inputMode = 'numeric';
      inputDias.max = String(saldoDisponible);
    }
  };

  sincronizarLimiteDias(saldoDisponible);

  if (inputFinal) {
    inputFinal.readOnly = true;
    inputFinal.classList.remove('bg-slate-50');
    inputFinal.classList.add('bg-slate-100', 'font-semibold', 'text-zinc-700', 'cursor-not-allowed');
  }

  const validarDiasContraSaldo = () => {
    const raw = String(inputDias?.value || '').trim();
    if (!raw) {
      toggleErrorDias('');
      return { valido: false, dias: 0 };
    }
    const dias = Number(raw);
    if (!Number.isInteger(dias) || dias < 1) {
      toggleErrorDias('Ingresa una cantidad entera de al menos 1 día.');
      return { valido: false, dias: 0 };
    }
    if (saldoDisponible <= 0) {
      toggleErrorDias('No cuentas con días disponibles acumulados para solicitar vacaciones.');
      return { valido: false, dias };
    }
    if (dias > saldoDisponible) {
      toggleErrorDias(`Los días ingresados, ${dias}, superan el saldo disponible de ${saldoDisponible} días.`);
      return { valido: false, dias };
    }
    toggleErrorDias('');
    return { valido: true, dias };
  };

  const actualizarPrevisualizacion = () => {
    const iso = campoInicio?.obtenerIso() || '';
    const { valido, dias } = validarDiasContraSaldo();
    if (!iso || !valido || dias < 1) {
      if (inputFinal) inputFinal.value = '';
      if (inputFinalIso) inputFinalIso.value = '';
      textoReincorporacion?.classList.add('hidden');
      return;
    }
    const res = calcularFechaFinalHabiles(iso, dias);
    if (res?.fechaFinal) {
      if (inputFinal) inputFinal.value = formatearFecha(res.fechaFinal);
      if (inputFinalIso) inputFinalIso.value = res.fechaFinal;
      if (textoReincorporacion) {
        const reinc = formatearFecha(res.fechaReincorporacion || res.fechaFinal);
        textoReincorporacion.textContent = `Reincorporación estimada: ${reinc}`;
        textoReincorporacion.classList.remove('hidden');
      }
    } else {
      if (inputFinal) inputFinal.value = '';
      if (inputFinalIso) inputFinalIso.value = '';
      textoReincorporacion?.classList.add('hidden');
    }
  };

  const campoInicio = inicializarCampoFechaDobleFormato('#pv_fecha_inicio', {
    inputIso: document.getElementById('pv_fecha_inicio_iso'),
    soloHabiles: true,
    alSeleccionar: actualizarPrevisualizacion,
  });

  inputDias?.addEventListener('input', actualizarPrevisualizacion);
  inputDias?.addEventListener('change', actualizarPrevisualizacion);

  const rango = inicializarRangoFechasDobleFormato('#filtro-pv-inicio', '#filtro-pv-fin', {
    alCambiarRango: () => cargarDatos(),
  });

  const cargarDatos = async () => {
    const params = leerFiltros({
      estatusTexto: filtroEstatus,
      fechaInicio: rango?.inicio,
      fechaFin: rango?.fin,
    });
    const res = await Solicitud.get('/api/portal-empleado/vacaciones', {
      params,
      claveCancelacion: 'portal-vacaciones:listar',
    });
    if (res.aborted) return;
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron cargar tus vacaciones.');
      return;
    }
    actualizarKpis(res.data.resumen);
    sincronizarLimiteDias(res.data.resumen?.dias_disponibles ?? 0);
    actualizarPrevisualizacion();
    renderPeriodos(res.data.periodos || []);
    const filas = Array.isArray(res.data.data) ? res.data.data : [];

    if (!tabla) {
      tabla = new GestorDataTable('#tabla-portal-vacaciones', {
        datos: filas,
        ordenInicial: [[0, 'desc']],
        columnas: [
          { data: 'fecha_inicio', render: (v, t) => (t === 'sort' || t === 'type' ? v || '' : formatearFecha(v)) },
          { data: 'fecha_final', render: (v, t) => (t === 'sort' || t === 'type' ? v || '' : formatearFecha(v)) },
          { data: 'dias_solicitado', className: 'text-center', render: (v) => `<strong>${Number(v ?? 0)}</strong>` },
          {
            data: 'estatus',
            className: 'text-center',
            render: (v, _t, row) => {
              const cfg = BADGE_ESTATUS[Number(v)] || [row.estatus_descripcion || '—', 'zinc'];
              return crearBadge(cfg[0], cfg[1]);
            },
          },
          {
            data: 'estatus_disfrute',
            className: 'text-center',
            render: (v) => `<span class="text-xs text-zinc-600">${escaparHtml(v || '—')}</span>`,
          },
        ],
      });
    } else {
      tabla.reemplazarDatos(filas);
    }
  };

  filtroEstatus?.addEventListener('change', cargarDatos);

  form?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    limpiarAlertaFormulario(form);
    const fechaInicio = campoInicio?.obtenerIso() || '';
    const { valido, dias } = validarDiasContraSaldo();
    if (!fechaInicio) {
      notificarErrorFormulario(form, 'Debes indicar una fecha de inicio hábil.');
      return;
    }
    if (!valido || dias < 1) {
      const msg =
        saldoDisponible <= 0
          ? 'No cuentas con días disponibles acumulados para solicitar vacaciones.'
          : dias > saldoDisponible
            ? `Los días ingresados, ${dias}, superan el saldo disponible de ${saldoDisponible} días.`
            : 'Debes indicar una cantidad válida de días a disfrutar.';
      notificarErrorFormulario(form, msg);
      return;
    }

    const btn = document.getElementById('btn-enviar-portal-vacaciones');
    if (btn) btn.disabled = true;
    try {
      const fd = new FormData(form);
      fd.set('fecha_inicio', fechaInicio);
      const res = await Solicitud.post('/api/portal-empleado/vacaciones', fd);
      if (!res.ok || !res.data?.ok) {
        notificarErrorFormulario(form, res.message || 'No se pudo enviar la solicitud.');
        return;
      }
      notificarExitoFormulario(form, res.data.message || 'Solicitud enviada correctamente.');
      mostrarToast('success', res.data.message || 'Solicitud enviada.');
      form.reset();
      campoInicio?.limpiar();
      if (inputFinal) inputFinal.value = '';
      if (inputFinalIso) inputFinalIso.value = '';
      textoReincorporacion?.classList.add('hidden');
      await Promise.all([promesaFeriados, cargarDatos()]);
  actualizarPrevisualizacion();
    } finally {
      if (btn) btn.disabled = false;
    }
  });

  await Promise.all([promesaFeriados, cargarDatos()]);
  actualizarPrevisualizacion();

  vincularBotonRefrescarTabla({
    tabla,
    filtros: [filtroEstatus, rango?.inicio, rango?.fin],
    recargar: cargarDatos,
  });
});

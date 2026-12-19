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
  animarValorMetrica('#kpi-portal-vac-disponibles', resumen.dias_disponibles ?? 0);
  animarValorMetrica('#kpi-portal-vac-disfrutados', resumen.dias_disfrutados ?? 0);
  animarValorMetrica('#kpi-portal-vac-periodos', resumen.periodos_pendientes ?? 0);
  animarValorMetrica('#kpi-portal-vac-solicitudes', resumen.total_solicitudes ?? 0);
};

document.addEventListener('DOMContentLoaded', async () => {
  inicializarSelectsPersonalizados();
  try {
    const resFeriados = await Solicitud.get('/api/vacaciones/feriados');
    if (resFeriados.ok && resFeriados.data?.ok && Array.isArray(resFeriados.data.data?.fechas)) {
      establecerFeriadosRemotos(resFeriados.data.data.fechas);
    }
  } catch {
    // Continuar con feriados locales por defecto
  }

  const tablaEl = document.getElementById('tabla-portal-vacaciones');
  if (!tablaEl) return;

  const filtroEstatus = document.getElementById('filtro-pv-estatus');
  const form = document.getElementById('form-portal-vacaciones');
  const inputDias = document.getElementById('pv_dias_solicitado');
  const boxPrev = document.getElementById('pv-resumen-calculo');
  const nodoFinPrev = document.getElementById('pv-fecha-fin-prev');
  const nodoReincPrev = document.getElementById('pv-fecha-reinc-prev');

  let tabla = null;

  const actualizarPrevisualizacion = () => {
    const iso = campoInicio?.obtenerIso() || '';
    const dias = Number(inputDias?.value || 0);
    if (!iso || dias < 1) {
      boxPrev?.classList.add('hidden');
      return;
    }
    const res = calcularFechaFinalHabiles(iso, dias);
    if (res?.fechaFinal) {
      if (nodoFinPrev) nodoFinPrev.textContent = formatearFecha(res.fechaFinal);
      if (nodoReincPrev) nodoReincPrev.textContent = formatearFecha(res.fechaReincorporacion || res.fechaFinal);
      boxPrev?.classList.remove('hidden');
    } else {
      boxPrev?.classList.add('hidden');
    }
  };

  const campoInicio = inicializarCampoFechaDobleFormato('#pv_fecha_inicio', {
    inputIso: document.getElementById('pv_fecha_inicio_iso'),
    soloHabiles: true,
    alSeleccionar: actualizarPrevisualizacion,
  });

  inputDias?.addEventListener('input', actualizarPrevisualizacion);

  const rango = inicializarRangoFechasDobleFormato('#filtro-pv-inicio', '#filtro-pv-fin', {
    alCambiarRango: () => cargarDatos(),
  });

  const cargarDatos = async () => {
    const params = leerFiltros({
      estatusTexto: filtroEstatus,
      fechaInicio: rango?.inicio,
      fechaFin: rango?.fin,
    });
    const res = await Solicitud.get('/api/portal-empleado/vacaciones', { params });
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron cargar tus vacaciones.');
      return;
    }
    actualizarKpis(res.data.resumen);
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
  vincularBotonRefrescarTabla(document.getElementById('btn-refrescar-tabla-portal-vacaciones'), cargarDatos);

  form?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    limpiarAlertaFormulario(form);
    const fechaInicio = campoInicio?.obtenerIso() || '';
    const dias = Number(inputDias?.value || 0);
    if (!fechaInicio || dias < 1) {
      notificarErrorFormulario(form, 'Debes indicar una fecha de inicio hábil y la cantidad de días a disfrutar.');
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
      boxPrev?.classList.add('hidden');
      await cargarDatos();
    } finally {
      if (btn) btn.disabled = false;
    }
  });

  await cargarDatos();
});

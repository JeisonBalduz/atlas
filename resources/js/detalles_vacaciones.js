import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { Modal } from '/js/components/modal/Modal.js';
import { pintarPerfilTrabajador } from '/js/components/perfil/pintarPerfilTrabajador.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { vincularFilasDesplegables } from '/js/components/tabla/filaDesplegable.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import {
  columnasTablaDetallesVacaciones,
  renderSubtablaHistorialVacaciones,
} from '/js/templates/tabla_detalles_vacaciones.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';
import { escaparHtml } from '/js/utils/html.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

const actualizarTarjetasResumen = (resumen) => {
  if (!resumen) return;
  const totalEl = document.getElementById('resumen-detalles-total');
  const colectivasEl = document.getElementById('resumen-detalles-colectivas');
  const pendientesEl = document.getElementById('resumen-detalles-pendientes');

  if (totalEl && resumen.total_periodos !== undefined) totalEl.textContent = String(resumen.total_periodos);
  if (colectivasEl && resumen.total_colectivas !== undefined) colectivasEl.textContent = String(resumen.total_colectivas);
  if (pendientesEl && resumen.total_pendientes !== undefined) pendientesEl.textContent = String(resumen.total_pendientes);
};

// Construye la lista vertical año por año y las solicitudes del trabajador seleccionado.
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
          ? crearBadge('Vacación Colectiva', 'sky')
          : periodoItem.es_semana_santa
            ? crearBadge('Semana Santa', 'yellow')
            : crearBadge('Vacación Individual', 'marca');
        const fechasTexto = (periodoItem.fecha_inicio || periodoItem.fecha_fin)
          ? `<p class="text-xs text-zinc-500">Inicio: <strong class="text-zinc-900">${escaparHtml(periodoItem.fecha_inicio ? formatearFecha(periodoItem.fecha_inicio) : '—')}</strong> · Fin: <strong class="text-zinc-900">${escaparHtml(periodoItem.fecha_fin ? formatearFecha(periodoItem.fecha_fin) : '—')}</strong></p>`
          : '';
        return `
          <li class="rounded-2xl border border-slate-200 bg-white p-4 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-1">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-base font-bold text-zinc-900">Año ${escaparHtml(String(periodoItem.periodo ?? '—'))}</span>
                ${badgeModalidad}
                ${crearBadgeEstatus(periodoItem.estatus_disfrute || periodoItem.estado_vacaciones || 'Abiertas')}
              </div>
              <p class="text-xs text-zinc-500">
                Disfrutados: <strong class="text-zinc-900">${Number(periodoItem.dias_disfrutados ?? 0)} días</strong> ·
                Pendientes: <strong class="text-marca-800">${Number(periodoItem.dias_pendientes ?? 0)} días</strong>
              </p>
              ${fechasTexto}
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
                ${crearBadgeEstatus(solItem.estatus_disfrute || 'Abiertas')}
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

  const modalHistorial = new Modal('#modal-historial-empleado-vacaciones');

  const tabla = new GestorDataTable('#tabla-detalles-vacaciones', {
    datos: [],
    ordenInicial: [[1, 'asc']],
    columnas: columnasTablaDetallesVacaciones(),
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
    if (!empleadoId) {
      estadoVacio?.classList.remove('hidden');
      estadoCargando?.classList.add('hidden');
      bloqueContenido?.classList.add('hidden');
      return;
    }

    estadoVacio?.classList.add('hidden');
    bloqueContenido?.classList.add('hidden');
    estadoCargando?.classList.remove('hidden');

    const res = await Solicitud.get(`/api/vacaciones/historial-empleado/${empleadoId}`, {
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
    if (payload.perfil) {
      pintarPerfilTrabajador(payload.perfil, { prefijo: 'historial-vac' });
    }
    renderListaVerticalHistorial(payload.periodos || [], payload.resumen || {}, payload.solicitudes || []);
    bloqueContenido?.classList.remove('hidden');
  };

  selectHistorialEmpleado?.addEventListener('change', (evento) => {
    const empleadoId = Number(evento.target.value || 0);
    consultarHistorialEmpleado(empleadoId);
  });

  vincularBotonRefrescarTabla({
    boton: '#btn-refrescar-historial-vacaciones',
    recargar: () => {
      const empleadoId = Number(selectHistorialEmpleado?.value || 0);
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

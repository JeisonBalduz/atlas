import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { Modal } from '/js/components/modal/Modal.js';
import { pintarPerfilTrabajador } from '/js/components/perfil/pintarPerfilTrabajador.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { columnasTablaDetallesVacaciones } from '/js/templates/tabla_detalles_vacaciones.js';
import { escaparHtml } from '/js/utils/html.js';

const actualizarTarjetasResumen = (resumen) => {
  if (!resumen) return;
  const totalEl = document.getElementById('resumen-detalles-total');
  const colectivasEl = document.getElementById('resumen-detalles-colectivas');
  const pendientesEl = document.getElementById('resumen-detalles-pendientes');

  if (totalEl && resumen.total_periodos !== undefined) totalEl.textContent = String(resumen.total_periodos);
  if (colectivasEl && resumen.total_colectivas !== undefined) colectivasEl.textContent = String(resumen.total_colectivas);
  if (pendientesEl && resumen.total_pendientes !== undefined) pendientesEl.textContent = String(resumen.total_pendientes);
};

// Construye la lista vertical año por año del trabajador seleccionado.
const renderListaVerticalHistorial = (periodos = [], resumen = {}) => {
  const nodoLista = document.getElementById('lista-historial-anual-vacaciones');
  const nodoTotales = document.getElementById('historial-vac-resumen-totales');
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
    return;
  }

  nodoLista.innerHTML = periodos
    .map(
      (periodoItem) => `
        <li class="rounded-2xl border border-slate-200 bg-white p-4 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
              <span class="text-base font-bold text-zinc-900">Año ${escaparHtml(String(periodoItem.periodo ?? '—'))}</span>
              ${crearBadge(periodoItem.es_colectiva ? 'Vacación Colectiva' : 'Vacación Individual', periodoItem.es_colectiva ? 'sky' : 'marca')}
              ${crearBadgeEstatus(periodoItem.estado_vacaciones || 'Abiertas')}
            </div>
            <p class="text-xs text-zinc-500">
              Disfrutados: <strong class="text-zinc-900">${Number(periodoItem.dias_disfrutados ?? 0)} días</strong> ·
              Pendientes: <strong class="text-marca-800">${Number(periodoItem.dias_pendientes ?? 0)} días</strong>
            </p>
          </div>

          <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-left sm:text-right shrink-0">
            <span class="block text-xs font-medium text-zinc-500">Días correspondientes</span>
            <span class="text-lg font-bold text-zinc-900">${Number(periodoItem.dias_correspondientes ?? 0)} días</span>
          </div>
        </li>
      `
    )
    .join('');
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const filtroAnio = document.getElementById('filtro-anio-vacaciones');
  const filtroCedula = document.getElementById('filtro-cedula-vacaciones');
  const filtroNombre = document.getElementById('filtro-nombre-vacaciones');
  const btnAbrirHistorial = document.getElementById('btn-abrir-historial-vacaciones');
  const selectHistorialEmpleado = document.getElementById('select-historial-empleado');

  const estadoVacio = document.getElementById('historial-vac-estado-vacio');
  const estadoCargando = document.getElementById('historial-vac-cargando');
  const bloqueContenido = document.getElementById('historial-vac-contenido');

  const modalHistorial = new Modal('#modal-historial-empleado-vacaciones');

  const tabla = new GestorDataTable('#tabla-detalles-vacaciones', {
    datos: [],
    ordenInicial: [[3, 'desc']],
    columnas: columnasTablaDetallesVacaciones(),
  });

  const aplicarFiltrosTabla = () => {
    const instancia = tabla.obtenerInstancia?.();
    if (!instancia) return;

    const valorAnio = String(filtroAnio?.value || 'todos').trim();
    const valorCedula = String(filtroCedula?.value || '').trim();
    const valorNombre = String(filtroNombre?.value || '').trim();

    instancia.column(0).search(valorNombre, false, true);
    instancia.column(1).search(valorCedula, false, true);
    if (valorAnio && valorAnio !== 'todos') {
      instancia.column(3).search(`^${valorAnio}$`, true, false);
    } else {
      instancia.column(3).search('', false, false);
    }
    instancia.draw();
  };

  const cargarDetallesVacaciones = async () => {
    const res = await Solicitud.get('/api/vacaciones/detalles');
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron consultar los detalles de vacaciones.');
      return;
    }

    actualizarTarjetasResumen(res.data.resumen);
    tabla.actualizarDatos(Array.isArray(res.data.data) ? res.data.data : []);
    aplicarFiltrosTabla();
  };

  filtroAnio?.addEventListener('change', aplicarFiltrosTabla);
  filtroCedula?.addEventListener('input', aplicarFiltrosTabla);
  filtroNombre?.addEventListener('input', aplicarFiltrosTabla);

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
    renderListaVerticalHistorial(payload.periodos || [], payload.resumen || {});
    bloqueContenido?.classList.remove('hidden');
  };

  selectHistorialEmpleado?.addEventListener('change', (evento) => {
    const empleadoId = Number(evento.target.value || 0);
    consultarHistorialEmpleado(empleadoId);
  });

  cargarDetallesVacaciones();
});

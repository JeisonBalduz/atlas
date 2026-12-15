import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { vincularFilasDesplegables } from '/js/components/tabla/filaDesplegable.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import {
  columnasTablaDetallesBeneficios,
  renderSubtablaHistorialBeneficios,
} from '/js/templates/tabla_detalles_beneficios.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { inicializarRangoFechasDobleFormato } from '/js/utils/formatearFecha.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

/**
 * Actualiza los contadores KPI superiores de Detalles de Beneficios.
 *
 * @param {Object} resumen
 * @returns {void}
 */
const actualizarTarjetasResumen = (resumen) => {
  if (!resumen) return;
  const empleadosEl = document.getElementById('resumen-ben-det-empleados');
  const totalEl = document.getElementById('resumen-ben-det-total');
  const aprobadosEl = document.getElementById('resumen-ben-det-aprobados');
  const propiosEl = document.getElementById('resumen-ben-det-propios');
  const familiaresEl = document.getElementById('resumen-ben-det-familiares');

  if (empleadosEl && resumen.total_empleados !== undefined) empleadosEl.textContent = String(resumen.total_empleados);
  if (totalEl && resumen.total_beneficios !== undefined) totalEl.textContent = String(resumen.total_beneficios);
  if (aprobadosEl && resumen.total_aprobados !== undefined) aprobadosEl.textContent = String(resumen.total_aprobados);
  if (propiosEl && resumen.total_propios !== undefined) propiosEl.textContent = String(resumen.total_propios);
  if (familiaresEl && resumen.total_familiares !== undefined) familiaresEl.textContent = String(resumen.total_familiares);
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const contenedorDropdownOpciones = document.getElementById('contenedor-dropdown-opciones-detalles-beneficios');
  const btnDropdownOpciones = document.getElementById('btn-dropdown-opciones-detalles-beneficios');
  const menuDropdownOpciones = document.getElementById('menu-dropdown-opciones-detalles-beneficios');

  const alternarDropdownOpciones = (forzarEstado) => {
    if (!menuDropdownOpciones || !btnDropdownOpciones) return;
    const abrir = typeof forzarEstado === 'boolean' ? forzarEstado : menuDropdownOpciones.classList.contains('hidden');
    menuDropdownOpciones.classList.toggle('hidden', !abrir);
    btnDropdownOpciones.setAttribute('aria-expanded', abrir ? 'true' : 'false');
  };

  btnDropdownOpciones?.addEventListener('click', (evento) => {
    evento.stopPropagation();
    alternarDropdownOpciones();
  });

  document.addEventListener('click', (evento) => {
    if (contenedorDropdownOpciones && !contenedorDropdownOpciones.contains(evento.target)) {
      alternarDropdownOpciones(false);
    }
  });

  document.addEventListener('keydown', (evento) => {
    if (evento.key === 'Escape') {
      alternarDropdownOpciones(false);
    }
  });

  const filtroBeneficio = document.getElementById('filtro-ben-det-beneficio');
  const filtroParentesco = document.getElementById('filtro-ben-det-parentesco');
  const filtroEstatus = document.getElementById('filtro-ben-det-estatus');
  const filtroFechaInicio = document.getElementById('filtro-ben-det-fecha-inicio');
  const filtroFechaFin = document.getElementById('filtro-ben-det-fecha-fin');
  const filtroCargo = document.getElementById('filtro-ben-det-cargo');
  const filtroDepartamento = document.getElementById('filtro-ben-det-departamento');
  const filtroDependencia = document.getElementById('filtro-ben-det-dependencia');

  const tabla = new GestorDataTable('#tabla-detalles-beneficios', {
    datos: [],
    ordenInicial: [[1, 'asc']],
    columnas: columnasTablaDetallesBeneficios(),
  });

  vincularFilasDesplegables({
    tabla,
    renderSubtabla: renderSubtablaHistorialBeneficios,
  });

  /**
   * Consulta el detalle general de beneficios agrupado por trabajador titular.
   *
   * @returns {Promise<void>}
   */
  const cargarDetallesBeneficios = async () => {
    const params = leerFiltros({
      beneficio: filtroBeneficio,
      parentescoBeneficio: filtroParentesco,
      estatusTexto: filtroEstatus,
      fechaInicio: rangoFechas?.inicio,
      fechaFin: rangoFechas?.fin,
      cargo: filtroCargo,
      departamento: filtroDepartamento,
      dependencia: filtroDependencia,
    });

    const res = await Solicitud.get('/api/beneficios/detalles', {
      params,
      claveCancelacion: 'beneficios-detalles',
    });
    if (res.aborted) return;
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo consultar el detalle general de beneficios.');
      return;
    }

    actualizarTarjetasResumen(res.data.resumen);
    tabla.actualizarDatos(Array.isArray(res.data.data) ? res.data.data : []);
  };

  const rangoFechas = inicializarRangoFechasDobleFormato(filtroFechaInicio, filtroFechaFin, {
    alCambiarRango: cargarDetallesBeneficios,
  });

  [
    filtroBeneficio,
    filtroParentesco,
    filtroEstatus,
    filtroCargo,
    filtroDepartamento,
    filtroDependencia,
  ].forEach((controlFiltro) => {
    controlFiltro?.addEventListener('change', cargarDetallesBeneficios);
  });

  vincularBotonRefrescarTabla({
    tabla,
    filtros: [
      filtroBeneficio,
      filtroParentesco,
      filtroEstatus,
      filtroFechaInicio,
      filtroFechaFin,
      filtroCargo,
      filtroDepartamento,
      filtroDependencia,
    ],
    alLimpiar: () => {
      rangoFechas?.inicio?.limpiar();
      rangoFechas?.fin?.limpiar();
      rangoFechas?.fin?.cal?.set?.('minDate', '1930-01-01');
    },
    recargar: cargarDetallesBeneficios,
  });

  cargarDetallesBeneficios();
});

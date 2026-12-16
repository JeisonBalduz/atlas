import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { renderHistorialAusencia } from '/js/components/ausencias/renderHistorialAusencia.js';
import { Modal } from '/js/components/modal/Modal.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { vincularFilasDesplegables } from '/js/components/tabla/filaDesplegable.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import {
  columnasTablaDetallesAusencias,
  renderSubtablaHistorialAusencias,
} from '/js/templates/tabla_detalles_ausencias.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { inicializarRangoFechasDobleFormato } from '/js/utils/formatearFecha.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

/**
 * Actualiza los contadores KPI superiores de Detalles de Ausencias.
 *
 * @param {Object} resumen
 * @returns {void}
 */
const actualizarTarjetasResumen = (resumen) => {
  if (!resumen) return;
  if (resumen.total_empleados !== undefined) animarValorMetrica('#resumen-aus-det-empleados', resumen.total_empleados);
  if (resumen.total_ausencias !== undefined) animarValorMetrica('#resumen-aus-det-total', resumen.total_ausencias);
  if (resumen.total_por_familiar !== undefined) animarValorMetrica('#resumen-aus-det-familiar', resumen.total_por_familiar);
  if (resumen.total_permisos !== undefined) animarValorMetrica('#resumen-aus-det-permisos', resumen.total_permisos);
  if (resumen.total_reposos !== undefined) animarValorMetrica('#resumen-aus-det-reposos', resumen.total_reposos);
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const filtroTipo = document.getElementById('filtro-aus-det-tipo');
  const filtroPorFamiliar = document.getElementById('filtro-aus-det-por-familiar');
  const filtroParentesco = document.getElementById('filtro-aus-det-parentesco');
  const filtroTpPermiso = document.getElementById('filtro-aus-det-tppermiso');
  const filtroTpReposo = document.getElementById('filtro-aus-det-tpreposo');
  const filtroFechaInicio = document.getElementById('filtro-aus-det-fecha-inicio');
  const filtroFechaFin = document.getElementById('filtro-aus-det-fecha-fin');
  const filtroCargo = document.getElementById('filtro-aus-det-cargo');
  const filtroDepartamento = document.getElementById('filtro-aus-det-departamento');
  const filtroDependencia = document.getElementById('filtro-aus-det-dependencia');

  const modalHistorial = new Modal('#modal-historial-ausencia-detalle');
  const mapaAusenciasPorId = new Map();

  const tabla = new GestorDataTable('#tabla-detalles-ausencias', {
    datos: [],
    ordenInicial: [[1, 'asc']],
    columnas: columnasTablaDetallesAusencias(),
    alFiltrar: (filas) => {
      let totalPermisos = 0;
      let totalReposos = 0;
      let totalPorFamiliar = 0;
      let totalAusencias = 0;

      filas.forEach((f) => {
        const permisos = Number(f.total_permisos ?? 0);
        const reposos = Number(f.total_reposos ?? 0);
        totalPermisos += permisos;
        totalReposos += reposos;
        totalPorFamiliar += Number(f.total_por_familiar ?? 0);
        totalAusencias += Number(f.total_ausencias ?? (permisos + reposos));
      });

      actualizarTarjetasResumen({
        total_empleados: filas.length,
        total_ausencias: totalAusencias,
        total_por_familiar: totalPorFamiliar,
        total_permisos: totalPermisos,
        total_reposos: totalReposos,
      });
    },
  });

  vincularFilasDesplegables({
    tabla,
    renderSubtabla: renderSubtablaHistorialAusencias,
  });

  document.getElementById('tabla-detalles-ausencias')?.addEventListener('click', (evento) => {
    const botonHistorial = evento.target.closest('button[data-accion="ver-historial-ausencia"]');
    if (!botonHistorial) return;

    const ausenciaId = String(botonHistorial.dataset.id || '');
    const entrada = mapaAusenciasPorId.get(ausenciaId);
    if (!entrada) return;

    const { empleado, cedula, ausencia } = entrada;
    const contenidoHtml = renderHistorialAusencia(ausencia.historial || [], {
      tipoTexto: ausencia.tipo_texto || 'Permiso',
    });

    modalHistorial.abrir({
      titulo: `Historial · ${ausencia.tipo_texto || 'Ausencia'}`,
      subtitulo: `${empleado}${cedula ? ' · ' + cedula : ''}${ausencia.tipo_catalogo ? ' · ' + ausencia.tipo_catalogo : ''}`,
      contenidoHtml,
    });
    window.lucide?.createIcons();
  });

  /**
   * Construye los parámetros activos para consultar `GET /api/ausencias/detalles`.
   *
   * @returns {Record<string, string>}
   */
  const construirParametrosConsulta = () => {
    const params = leerFiltros({
      tipoAusencia: filtroTipo,
      parentesco: filtroParentesco,
      fechaInicio: rangoFechas?.inicio,
      fechaFin: rangoFechas?.fin,
      cargo: filtroCargo,
      departamento: filtroDepartamento,
      dependencia: filtroDependencia,
    });

    const valPorFamiliar = String(filtroPorFamiliar?.value || 'todos').trim();
    if (valPorFamiliar && valPorFamiliar !== 'todos') {
      params.por_familiar = valPorFamiliar;
    }

    const valTpPermiso = String(filtroTpPermiso?.value || 'todos').trim();
    if (valTpPermiso && valTpPermiso !== 'todos') {
      params.tppermiso_id = valTpPermiso;
    }

    const valTpReposo = String(filtroTpReposo?.value || 'todos').trim();
    if (valTpReposo && valTpReposo !== 'todos') {
      params.tpreposo_id = valTpReposo;
    }

    return params;
  };

  /**
   * Consulta el detalle general de ausencias agrupado por trabajador.
   *
   * @returns {Promise<void>}
   */
  const cargarDetallesAusencias = async () => {
    const res = await Solicitud.get('/api/ausencias/detalles', {
      params: construirParametrosConsulta(),
      claveCancelacion: 'ausencias-detalles',
    });
    if (res.aborted) return;
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo consultar el detalle general de ausencias.');
      return;
    }

    const listaEmpleados = Array.isArray(res.data.data) ? res.data.data : [];
    mapaAusenciasPorId.clear();
    listaEmpleados.forEach((emp) => {
      (Array.isArray(emp.registros) ? emp.registros : []).forEach((reg) => {
        if (reg?.ausencia_id) {
          mapaAusenciasPorId.set(String(reg.ausencia_id), {
            empleado: emp.nombre_completo || 'Trabajador',
            cedula: emp.cedula || '',
            ausencia: reg,
          });
        }
      });
    });

    actualizarTarjetasResumen(res.data.resumen);
    tabla.actualizarDatos(listaEmpleados);
  };

  const rangoFechas = inicializarRangoFechasDobleFormato(filtroFechaInicio, filtroFechaFin, {
    alCambiarRango: cargarDetallesAusencias,
  });

  [
    filtroTipo,
    filtroPorFamiliar,
    filtroParentesco,
    filtroTpPermiso,
    filtroTpReposo,
    filtroCargo,
    filtroDepartamento,
    filtroDependencia,
  ].forEach((controlFiltro) => {
    controlFiltro?.addEventListener('change', cargarDetallesAusencias);
  });

  vincularBotonRefrescarTabla({
    tabla,
    filtros: [
      filtroTipo,
      filtroPorFamiliar,
      filtroParentesco,
      filtroTpPermiso,
      filtroTpReposo,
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
    recargar: cargarDetallesAusencias,
  });

  cargarDetallesAusencias();
});

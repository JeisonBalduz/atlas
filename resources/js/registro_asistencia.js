import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import {
  limpiarAlertaFormulario,
  notificarErrorFormulario,
  notificarExitoFormulario,
} from '/js/components/alerta/alerta.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { inicializarDropdownsAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { crearListaDetalle, Modal } from '/js/components/modal/Modal.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { columnasTablaAsistencia } from '/js/templates/tabla_asistencia.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import {
  convertirHora12hA24h,
  formatearFecha,
  formatearHora12h,
  inicializarCampoFechaDobleFormato,
  inicializarRangoFechasDobleFormato,
} from '/js/utils/formatearFecha.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

/**
 * Captura la hora actual del reloj del sistema en formato HH:MM:SS.
 * @returns {string}
 */
const obtenerHoraActualTiempoReal = () => {
  const ahora = new Date();
  const horas = String(ahora.getHours()).padStart(2, '0');
  const minutos = String(ahora.getMinutes()).padStart(2, '0');
  const segundos = String(ahora.getSeconds()).padStart(2, '0');
  return `${horas}:${minutos}:${segundos}`;
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();
  inicializarDropdownsAcciones();

  const modalDetalle = new Modal('#modal-detalle-asistencia');
  const formulario = document.getElementById('formulario-asistencia');
  const selectEmpleado = document.getElementById('empleado_id');
  const inputFecha = document.getElementById('fecha_asistencia');
  const inputFechaIso = document.getElementById('fecha_asistencia_iso');
  const inputHora12 = document.getElementById('hora_asistencia_hora');
  const inputMinuto12 = document.getElementById('hora_asistencia_minuto');
  const selectPeriodo12 = document.getElementById('hora_asistencia_periodo');
  const inputHoraHidden = document.getElementById('hora_asistencia');
  const selectTurno = document.getElementById('turno');
  const btnEntrada = document.getElementById('btn-marcar-entrada');
  const btnSalida = document.getElementById('btn-marcar-salida');

  const tarjetaEstado = document.getElementById('tarjeta-estado-empleado-asistencia');
  const nodoNombre = document.getElementById('asis-emp-nombre');
  const nodoBadge = document.getElementById('asis-emp-badge');
  const nodoMeta = document.getElementById('asis-emp-meta');
  const nodoAviso = document.getElementById('asis-emp-aviso');

  const filtroDepartamento = document.getElementById('filtro-asistencia-departamento');
  const filtroTurno = document.getElementById('filtro-asistencia-turno');
  const inputFiltroFechaInicio = document.getElementById('filtro-asistencia-fecha-inicio');
  const inputFiltroFechaFin = document.getElementById('filtro-asistencia-fecha-fin');

  let estadoActualTrabajador = null;
  let procesando = false;

  /**
   * Lee los campos de captura 12 horas (hora, minuto, AM/PM) y devuelve la cadena `HH:MM:SS`
   * sincronizando el campo oculto `#hora_asistencia`.
   *
   * @returns {string}
   */
  const obtenerHoraDesdeFormulario24h = () => {
    const horaStr = convertirHora12hA24h(
      inputHora12?.value || '',
      inputMinuto12?.value || '0',
      selectPeriodo12?.value || 'AM'
    );
    if (inputHoraHidden) inputHoraHidden.value = horaStr;
    return horaStr;
  };

  const ctrlFechaJornada = inicializarCampoFechaDobleFormato(inputFecha, {
    inputIso: inputFechaIso,
  });
  const rangoFechasFiltro = inicializarRangoFechasDobleFormato(inputFiltroFechaInicio, inputFiltroFechaFin, {
    alCambiarRango: () => cargarAsistencias(),
  });

  let ultimoResumenServidor = { en_reposo_hoy: 0, nomina_activa: 0 };

  const actualizarResumenCards = (resumen) => {
    if (!resumen) return;
    if (resumen.en_reposo_hoy !== undefined) ultimoResumenServidor.en_reposo_hoy = resumen.en_reposo_hoy;
    if (resumen.nomina_activa !== undefined) ultimoResumenServidor.nomina_activa = resumen.nomina_activa;

    animarValorMetrica('#resumen-asistencia-presentes', resumen.presentes_hoy ?? 0);
    animarValorMetrica(
      '#resumen-asistencia-jornada',
      `${resumen.en_jornada_hoy ?? 0} en jornada · ${resumen.cerradas_hoy ?? 0} salidas marcadas`,
    );
    animarValorMetrica('#resumen-asistencia-reposos', resumen.en_reposo_hoy ?? ultimoResumenServidor.en_reposo_hoy ?? 0);
    animarValorMetrica(
      '#resumen-asistencia-nomina',
      `Bloqueados para marcar entrada · ${resumen.nomina_activa ?? ultimoResumenServidor.nomina_activa ?? 0} activos en nómina`,
    );
  };

  const consultarEstadoEmpleado = async () => {
    estadoActualTrabajador = null;
    limpiarAlertaFormulario(formulario);

    const empleadoId = Number(selectEmpleado?.value || 0);
    const fecha = ctrlFechaJornada?.obtenerIso() || '';

    if (!empleadoId || !fecha) {
      tarjetaEstado?.classList.add('hidden');
      if (btnEntrada) btnEntrada.disabled = false;
      if (btnSalida) btnSalida.disabled = false;
      return;
    }

    const res = await Solicitud.get(`/api/asistencia/empleado/${empleadoId}`, {
      params: { fecha },
      claveCancelacion: 'estado-asistencia-empleado',
    });

    if (res.aborted || !res.ok || !res.data?.ok) {
      tarjetaEstado?.classList.add('hidden');
      return;
    }

    const info = res.data.data || {};
    estadoActualTrabajador = info;

    if (nodoNombre) nodoNombre.textContent = info.nombre_completo || 'Trabajador';
    if (nodoMeta) {
      nodoMeta.textContent = [info.codigo_empleado, info.cedula, info.cargo, info.departamento].filter(Boolean).join(' · ');
    }

    if (info.en_reposo && info.reposo) {
      tarjetaEstado.className = 'rounded-2xl border border-red-200 bg-red-50 p-4 space-y-2 text-xs';
      if (nodoBadge) nodoBadge.innerHTML = crearBadge('En Reposo Médico', 'red');
      if (nodoAviso) {
        nodoAviso.className = 'font-semibold text-red-800';
        nodoAviso.textContent = `Bloqueado hasta el ${formatearFecha(info.reposo.fecha_fin)} · ${info.reposo.tipo_reposo}. Solo podrá marcar asistencia después de esa fecha.`;
      }
      if (btnEntrada) btnEntrada.disabled = true;
      if (btnSalida) btnSalida.disabled = true;
      return;
    }

    tarjetaEstado.className = 'rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2 text-xs';
    const asis = info.asistencia_hoy;

    if (asis && !asis.hora_salida) {
      const entradaMostrar = asis.hora_entrada_12h || formatearHora12h(asis.hora_entrada);
      if (nodoBadge) nodoBadge.innerHTML = crearBadge('En jornada', 'yellow');
      if (nodoAviso) {
        nodoAviso.className = 'font-medium text-zinc-700';
        nodoAviso.textContent = `Entrada marcada a las ${entradaMostrar} · ${asis.turno}. Listo para marcar salida.`;
      }
      if (btnEntrada) btnEntrada.disabled = true;
      if (btnSalida) btnSalida.disabled = false;
    } else if (asis && asis.hora_salida) {
      const entradaMostrar = asis.hora_entrada_12h || formatearHora12h(asis.hora_entrada);
      const salidaMostrar = asis.hora_salida_12h || formatearHora12h(asis.hora_salida);
      if (nodoBadge) nodoBadge.innerHTML = crearBadge('Jornada completada', 'green');
      if (nodoAviso) {
        nodoAviso.className = 'font-medium text-green-800';
        nodoAviso.textContent = `Inicio: ${asis.fecha_inicio || formatearFecha(info.fecha)} · ${entradaMostrar} — Fin: ${asis.fecha_fin || formatearFecha(info.fecha)} · ${salidaMostrar}.`;
      }
      if (btnEntrada) btnEntrada.disabled = false;
      if (btnSalida) btnSalida.disabled = true;
    } else {
      if (nodoBadge) nodoBadge.innerHTML = crearBadge('Habilitado', 'green');
      if (nodoAviso) {
        nodoAviso.className = 'font-medium text-zinc-600';
        nodoAviso.textContent = 'Sin marcaje en la fecha seleccionada. Habilitado para registrar entrada.';
      }
      if (btnEntrada) btnEntrada.disabled = false;
      if (btnSalida) btnSalida.disabled = true;
    }
  };

  selectEmpleado?.addEventListener('change', consultarEstadoEmpleado);
  inputFecha?.addEventListener('change', consultarEstadoEmpleado);

  /**
   * Abre el modal con el detalle completo (Inicio / Fin en formato 12h AM/PM) de una jornada laboral.
   *
   * @param {Object} registro
   * @returns {void}
   */
  const verDetalleJornada = (registro) => {
    const inicioTexto = registro.inicio_completo || `${registro.fecha_inicio || formatearFecha(registro.fecha)} · ${registro.hora_entrada_12h || formatearHora12h(registro.hora_entrada)}`;
    const finTexto = registro.hora_salida
      ? (registro.fin_completo || `${registro.fecha_fin || formatearFecha(registro.fecha_salida || registro.fecha)} · ${registro.hora_salida_12h || formatearHora12h(registro.hora_salida)}`)
      : 'Pendiente por marcar';

    modalDetalle.abrir({
      titulo: `${registro.nombre_completo || 'Trabajador'}`,
      subtitulo: `${registro.codigo_empleado || ''} · ${registro.cedula || ''}`,
      contenidoHtml: crearListaDetalle([
        { etiqueta: 'Cargo', valorHtml: registro.cargo || '—' },
        { etiqueta: 'Departamento', valorHtml: registro.departamento || '—' },
        { etiqueta: 'Turno', valorHtml: crearBadge(registro.turno || 'Diurno', 'sky') },
        { etiqueta: 'Estado', valorHtml: crearBadge(registro.estado_jornada || 'En jornada', registro.hora_salida ? 'green' : 'yellow') },
        { etiqueta: 'Inicio (Entrada)', valorHtml: `<span class="font-semibold">${inicioTexto}</span>` },
        { etiqueta: 'Fin (Salida)', valorHtml: `<span class="font-semibold">${finTexto}</span>` },
      ]),
    });
  };

  /**
   * Captura la hora actual en tiempo real y registra la salida del registro de asistencia indicado.
   *
   * @param {object} registroAsistencia
   * @returns {Promise<void>}
   */
  const finalizarJornadaDesdeTabla = async (registroAsistencia) => {
    if (!registroAsistencia?.dtasistencia_id || String(registroAsistencia.hora_salida || '').trim()) {
      return;
    }

    const horaActual = obtenerHoraActualTiempoReal();
    const respuesta = await Solicitud.post(`/api/asistencia/finalizar/${registroAsistencia.dtasistencia_id}`, {
      hora: horaActual,
    });

    if (!respuesta.ok || !respuesta.data?.ok) {
      mostrarToast('error', respuesta.message || 'No se pudo finalizar la jornada laboral.');
      return;
    }

    const hora12 = respuesta.data?.data?.hora_salida_12h || formatearHora12h(respuesta.data?.data?.hora_salida || horaActual);
    mostrarToast('success', `Jornada finalizada a las ${hora12}.`);
    await Promise.all([cargarAsistencias(), consultarEstadoEmpleado()]);
  };

  const tabla = new GestorDataTable('#tabla-asistencia', {
    datos: [],
    ordenInicial: [[4, 'desc']],
    columnas: columnasTablaAsistencia(),
    alFiltrar: (filas) => {
      const cerradas = filas.filter((f) => Boolean(f.hora_salida)).length;
      const enJornada = filas.length - cerradas;
      actualizarResumenCards({
        presentes_hoy: filas.length,
        en_jornada_hoy: enJornada,
        cerradas_hoy: cerradas,
        en_reposo_hoy: ultimoResumenServidor.en_reposo_hoy,
        nomina_activa: ultimoResumenServidor.nomina_activa,
      });
    },
    alAccionar: (accion, registro) => {
      if (accion === 'mostrar') verDetalleJornada(registro);
      if (accion === 'finalizar') finalizarJornadaDesdeTabla(registro);
    },
  });

  const cargarAsistencias = async () => {
    const params = leerFiltros({
      departamento: filtroDepartamento,
      turno: filtroTurno,
      fechaInicio: rangoFechasFiltro?.inicio,
      fechaFin: rangoFechasFiltro?.fin,
    });

    const res = await Solicitud.get('/api/asistencia', {
      params,
      claveCancelacion: 'listar-asistencia',
    });

    if (res.aborted) return;
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron consultar las asistencias.');
      return;
    }

    const lista = Array.isArray(res.data.data) ? res.data.data : [];
    actualizarResumenCards(res.data.resumen);
    tabla.actualizarDatos(lista);
  };

  filtroDepartamento?.addEventListener('change', cargarAsistencias);
  filtroTurno?.addEventListener('change', cargarAsistencias);

  /**
   * Ejecuta el registro de Entrada o Salida enviando la hora normalizada desde el selector 12h AM/PM.
   *
   * @param {'entrada'|'salida'} tipoMarcaje
   * @returns {Promise<void>}
   */
  const ejecutarMarcaje = async (tipoMarcaje) => {
    if (procesando) return;

    const empleadoId = Number(selectEmpleado?.value || 0);
    const fecha = ctrlFechaJornada?.obtenerIso() || '';
    const hora = obtenerHoraDesdeFormulario24h();
    const turno = selectTurno?.value || 'Diurno';

    if (!empleadoId || !fecha || !hora) {
      notificarErrorFormulario(
        formulario,
        'Selecciona el trabajador, la fecha e indica una hora válida en formato 12 horas (01-12).'
      );
      return;
    }

    if (tipoMarcaje === 'entrada' && estadoActualTrabajador?.en_reposo) {
      const finRep = formatearFecha(estadoActualTrabajador.reposo?.fecha_fin);
      notificarErrorFormulario(
        formulario,
        `El trabajador debe permanecer de reposo médico hasta el ${finRep}. Solo podrá registrar asistencia después de esa fecha.`
      );
      return;
    }

    procesando = true;
    if (btnEntrada) btnEntrada.disabled = true;
    if (btnSalida) btnSalida.disabled = true;

    try {
      const url = tipoMarcaje === 'entrada' ? '/api/asistencia/entrada' : '/api/asistencia/salida';
      const res = await Solicitud.post(url, {
        empleado_id: empleadoId,
        fecha,
        hora,
        turno,
      });

      if (!res.ok || !res.data?.ok) {
        notificarErrorFormulario(formulario, res.message || 'No se pudo registrar el marcaje de asistencia.');
        return;
      }

      notificarExitoFormulario(formulario, res.data.message || 'Asistencia registrada correctamente.');
      await Promise.all([cargarAsistencias(), consultarEstadoEmpleado()]);
    } finally {
      procesando = false;
      if (!estadoActualTrabajador) {
        if (btnEntrada) btnEntrada.disabled = false;
        if (btnSalida) btnSalida.disabled = false;
      }
    }
  };

  btnEntrada?.addEventListener('click', () => ejecutarMarcaje('entrada'));
  btnSalida?.addEventListener('click', () => ejecutarMarcaje('salida'));

  vincularBotonRefrescarTabla({
    tabla,
    filtros: [
      filtroDepartamento,
      filtroTurno,
      inputFiltroFechaInicio,
      inputFiltroFechaFin,
    ],
    alLimpiar: () => {
      rangoFechasFiltro?.inicio?.limpiar();
      rangoFechasFiltro?.fin?.limpiar();
      rangoFechasFiltro?.fin?.cal?.set?.('minDate', '1930-01-01');
    },
    recargar: cargarAsistencias,
  });

  cargarAsistencias();
});

import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import {
  crearAlertaConfirmacion,
  limpiarAlertaFormulario,
  notificarErrorFormulario,
  notificarExitoFormulario,
} from '/js/components/alerta/alerta.js';
import { renderHistorialAusencia } from '/js/components/ausencias/renderHistorialAusencia.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { validarRangoFechas } from '/js/components/calendario/calendario.js';
import { crearListaDetalle, Modal } from '/js/components/modal/Modal.js';
import { pintarPerfilTrabajador } from '/js/components/perfil/pintarPerfilTrabajador.js';
import { CLASES_INPUT_ARCHIVO_ESTANDAR } from '/js/components/recaudos/renderTarjetaRecaudo.js';
import {
  actualizarOpcionesSelect,
  crearMarkupSelectPersonalizado,
  inicializarSelectsPersonalizados,
  reiniciarSelectPersonalizado,
} from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { columnasTablaAusencias } from '/js/templates/tabla_ausencias.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { calcularDiasEntreFechas } from '/js/utils/calcularDiasEntreFechas.js';
import { calcularFechaReincorporacionDesdeFin } from '/js/utils/calcularDiasHabiles.js';
import { leerMapaOpcionesSelect } from '/js/utils/domHelpers.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { escaparHtml } from '/js/utils/html.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';
import {
  fechaIsoAVisual,
  formatearFecha,
  inicializarRangoFechasDobleFormato,
  parsearFechaFlexible,
} from '/js/utils/formatearFecha.js';

// Calcula la fecha siguiente (`YYYY-MM-DD`) a una fecha ISO dada para establecer mínimos en calendarios de prórroga.
const sumarDiasIso = (fechaCruda, dias = 1) => {
  const iso = parsearFechaFlexible(fechaCruda)?.iso || '';
  if (!iso) return '';
  const [anio, mes, dia] = iso.split('-').map(Number);
  const fechaUtc = new Date(Date.UTC(anio, mes - 1, dia + Number(dias)));
  return fechaUtc.toISOString().slice(0, 10);
};
const sumarUnDiaIso = (fechaCruda) => sumarDiasIso(fechaCruda, 1);

const renderDetalleAusencia = (detalle, mensajeExito = '') => {
  const alertaExitoHtml = mensajeExito
    ? crearAlertaConfirmacion({
        variante: 'green',
        icono: 'check-circle-2',
        mensajeHtml: escaparHtml(mensajeExito),
      })
    : '';
  const familiarItem = detalle.familiar
    ? [
        {
          etiqueta: 'Familiar vinculado',
          valorHtml: `${detalle.familiar.nombre_completo || 'Familiar'} (${detalle.familiar.parentesco || 'Familiar'})`,
          anchoCompleto: true,
        },
      ]
    : [];

  if (detalle.tipo_texto === 'Permiso') {
    return `
      <div class="space-y-4">
        ${alertaExitoHtml}
        ${crearListaDetalle([
          ...familiarItem,
          { etiqueta: 'Tipo de permiso', valorHtml: detalle.tipo_catalogo || 'Permiso administrativo' },
          {
            etiqueta: 'Remunerable',
            valorHtml: crearBadge(detalle.remunerable ? 'Sí' : 'No', detalle.remunerable ? 'green' : 'red'),
          },
          { etiqueta: 'Departamento', valorHtml: detalle.departamento || '—' },
          { etiqueta: 'Fecha de solicitud', valorHtml: formatearFecha(detalle.fecha_solicitud) },
          { etiqueta: 'Motivo', valorHtml: detalle.motivo || '—', anchoCompleto: true },
        ])}
      </div>
    `;
  }

  const fechaFinActualIso = parsearFechaFlexible(detalle.fecha_fin)?.iso || '';
  const reincorporacionActualIso = calcularFechaReincorporacionDesdeFin(fechaFinActualIso);

  const baseItems = [
    ...familiarItem,
    { etiqueta: 'Tipo de reposo', valorHtml: detalle.tipo_catalogo || 'Reposo médico' },
    { etiqueta: 'Institución emisora', valorHtml: detalle.institucion || 'No especificada' },
    { etiqueta: 'Médico tratante', valorHtml: detalle.doctor || 'No especificado' },
    { etiqueta: 'Fecha de solicitud', valorHtml: formatearFecha(detalle.fecha_solicitud) },
    {
      etiqueta: 'Fecha de reincorporación',
      valorHtml: reincorporacionActualIso
        ? `${formatearFecha(reincorporacionActualIso)} <span class="text-xs text-zinc-500">(siguiente día hábil)</span>`
        : '—',
    },
    { etiqueta: 'Descripción médica', valorHtml: detalle.descripcion || '—', anchoCompleto: true },
  ];

  const resumenReposo = detalle.resumen_reposo || {};
  const extensionesActuales = Number(resumenReposo.extensiones_actuales ?? 0);
  const maxExtensiones = Number(resumenReposo.max_extensiones ?? 4);
  const totalRepososCaso = Number(resumenReposo.total_reposos_caso ?? (1 + extensionesActuales));
  const maxTotalReposos = Number(resumenReposo.max_total_reposos ?? 5);
  const puedeExtender = resumenReposo.puede_extender !== false && extensionesActuales < maxExtensiones;
  const totalRepososEmpleado = Number(resumenReposo.total_reposos_empleado ?? totalRepososCaso);
  const expedienteAbierto = Boolean(resumenReposo.expediente_medico_abierto);
  const mostraraForma1408EnExtension = totalRepososEmpleado + 1 >= 4;

  const bloqueExpedienteMedicoHtml = expedienteAbierto
    ? `
      <div class="rounded-2xl border border-yellow-200 bg-yellow-50 p-4 flex flex-wrap items-center justify-between gap-2">
        <div>
          <p class="text-xs font-semibold uppercase tracking-wider text-yellow-900">Expediente Médico Abierto</p>
          <p class="text-xs text-yellow-800">El trabajador alcanzó <strong>${totalRepososEmpleado}</strong> reposos. Puedes gestionar sus documentos desde el <strong>Historial</strong> o el Explorador.</p>
        </div>
        <a href="/archivos" class="inline-flex items-center gap-1.5 rounded-xl bg-zinc-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-zinc-800 transition">
          <i data-lucide="folder-open" class="h-3.5 w-3.5" aria-hidden="true"></i>
          <span>Ver en Expediente</span>
        </a>
      </div>
    `
    : '';

  const bloqueExtensionHtml = `
    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <p class="text-xs font-semibold uppercase tracking-wider text-zinc-700">Prórroga del reposo médico</p>
          <p class="text-xs text-zinc-500">
            Culminación actual: <strong>${formatearFecha(detalle.fecha_fin)}</strong> ·
            Reposo <strong>${totalRepososCaso} de ${maxTotalReposos}</strong> (${extensionesActuales}/${maxExtensiones} extensiones)
          </p>
        </div>
        ${
          puedeExtender
            ? `
              <button
                type="button"
                id="btn-toggle-extender-reposo"
                class="inline-flex items-center gap-1.5 rounded-xl bg-zinc-900 px-3.5 py-2 text-xs font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-zinc-800 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-zinc-900 focus:ring-offset-2 cursor-pointer"
              >
                <i data-lucide="calendar-plus" class="h-3.5 w-3.5" aria-hidden="true"></i>
                <span>Extender reposo</span>
              </button>
            `
            : `<span class="inline-flex items-center rounded-full bg-red-600 px-3 py-1 text-xs font-semibold text-white">Límite máximo alcanzado (5/5)</span>`
        }
      </div>

      ${
        puedeExtender
          ? `
            <form id="form-extender-reposo" class="hidden space-y-3 pt-2 border-t border-slate-200" enctype="multipart/form-data" novalidate>
              <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                  <label for="ext-reposo-fecha-inicio" class="block text-xs font-medium text-zinc-900 mb-1">Nueva fecha inicio *</label>
                  <div class="relative">
                    <input id="ext-reposo-fecha-inicio" type="text" placeholder="Fecha" autocomplete="off" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
                    <input type="hidden" id="ext-reposo-fecha-inicio-iso" name="nueva_fecha_inicio" />
                  </div>
                </div>
                <div>
                  <label for="ext-reposo-fecha-fin" class="block text-xs font-medium text-zinc-900 mb-1">Nueva fecha fin *</label>
                  <div class="relative">
                    <input id="ext-reposo-fecha-fin" type="text" placeholder="Fecha" autocomplete="off" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
                    <input type="hidden" id="ext-reposo-fecha-fin-iso" name="nueva_fecha_fin" />
                  </div>
                </div>
                <div>
                  <label for="ext-reposo-dias" class="block text-xs font-medium text-zinc-900 mb-1">Días de prórroga *</label>
                  <input id="ext-reposo-dias" type="number" min="1" max="365" placeholder="Días" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
                </div>
                <div id="ext-reposo-reincorporacion" class="hidden sm:col-span-3 rounded-xl border border-sky-200 bg-sky-50 px-3 py-2 text-xs font-medium text-sky-800"></div>
                <div class="sm:col-span-3">
                  <label for="ext-reposo-observacion" class="block text-xs font-medium text-zinc-900 mb-1">Motivo de prórroga *</label>
                  <input id="ext-reposo-observacion" name="observacion" type="text" maxlength="255" required placeholder="Observación de la prórroga" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
                </div>
              </div>
              <div>
                <label for="ext-reposo-documento-ivss" class="block text-xs font-medium text-zinc-900 mb-1">Constancia del IVSS de la prórroga (opcional)</label>
                <input id="ext-reposo-documento-ivss" name="documento_ivss" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="${CLASES_INPUT_ARCHIVO_ESTANDAR}" />
                <p class="mt-1 text-[11px] text-zinc-500">Opcional (PDF o imagen, máx. 5 MB).</p>
              </div>
              ${
                mostraraForma1408EnExtension
                  ? `
                    <div class="rounded-xl border border-yellow-200 bg-yellow-50 p-3 space-y-1.5">
                      <label for="ext-reposo-documento-1408" class="block text-xs font-semibold text-yellow-900">Forma 14-08 del IVSS — Expediente Médico (opcional)</label>
                      <input id="ext-reposo-documento-1408" name="documento_14_08" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="${CLASES_INPUT_ARCHIVO_ESTANDAR}" />
                      <p class="text-[11px] text-yellow-800">Con esta extensión se abrirá el Expediente Médico del trabajador. Puedes adjuntar la Forma 14-08 de forma opcional.</p>
                    </div>
                  `
                  : ''
              }
              <div data-slot-cruce-extender class="hidden space-y-2"></div>
              <div class="flex justify-end">
                <button
                  type="button"
                  id="btn-confirmar-extension-reposo"
                  class="inline-flex items-center rounded-xl bg-green-600 px-4 py-2 text-xs font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-green-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 cursor-pointer"
                >
                  Confirmar extensión
                </button>
              </div>
            </form>
          `
          : ''
      }
    </div>
  `;

  return `
    <div class="space-y-4">
      ${alertaExitoHtml}
      ${crearListaDetalle(baseItems)}
      ${bloqueExpedienteMedicoHtml}
      ${bloqueExtensionHtml}
    </div>
  `;
};

// Clona <template id="tpl-form-editar-ausencia"> y habilita el bloque de permiso o reposo.
const construirNodoEditarAusencia = (detalle, permisosMapa, repososMapa) => {
  const tpl = document.getElementById('tpl-form-editar-ausencia');
  const frag = tpl.content.cloneNode(true);
  const esPermiso = detalle.tipo_texto === 'Permiso';

  const editInicioIso = parsearFechaFlexible(detalle.fecha_inicio)?.iso || '';
  const editFinIso = parsearFechaFlexible(detalle.fecha_fin)?.iso || '';

  const inpIni = frag.querySelector('#edit-aus-inicio');
  const inpIniIso = frag.querySelector('#edit-aus-inicio-iso');
  const inpFin = frag.querySelector('#edit-aus-fin');
  const inpFinIso = frag.querySelector('#edit-aus-fin-iso');
  const inpDias = frag.querySelector('#edit-aus-dias');

  if (inpIni) inpIni.value = fechaIsoAVisual(editInicioIso);
  if (inpIniIso) inpIniIso.value = editInicioIso;
  if (inpFin) inpFin.value = fechaIsoAVisual(editFinIso);
  if (inpFinIso) inpFinIso.value = editFinIso;
  if (inpDias) inpDias.value = String(detalle.dias_ausencia || 1);

  const bloquePermiso = frag.querySelector('[data-bloque-permiso]');
  const bloqueReposo = frag.querySelector('[data-bloque-reposo]');

  if (esPermiso && bloquePermiso) {
    bloquePermiso.classList.remove('hidden');
    const slotTp = bloquePermiso.querySelector('[data-slot-tppermiso]');
    if (slotTp) {
      slotTp.innerHTML = crearMarkupSelectPersonalizado({
        id: 'edit-aus-tppermiso',
        nombre: 'tppermiso_id',
        etiqueta: 'Tipo de permiso',
        opciones: permisosMapa,
        valorSeleccionado: detalle.tppermiso_id || '',
        buscador: true,
      });
    }
    const inpMotivo = bloquePermiso.querySelector('#edit-aus-motivo');
    const chkRem = bloquePermiso.querySelector('input[name="remunerable"]');
    if (inpMotivo) {
      inpMotivo.value = detalle.motivo || '';
      inpMotivo.required = true;
    }
    if (chkRem) chkRem.checked = Boolean(detalle.remunerable);
  } else if (bloqueReposo) {
    bloqueReposo.classList.remove('hidden');
    const slotTr = bloqueReposo.querySelector('[data-slot-tpreposo]');
    if (slotTr) {
      slotTr.innerHTML = crearMarkupSelectPersonalizado({
        id: 'edit-aus-tpreposo',
        nombre: 'tpreposo_id',
        etiqueta: 'Tipo de reposo',
        opciones: repososMapa,
        valorSeleccionado: detalle.tpreposo_id || '',
        buscador: true,
      });
    }
    const inpDoctor = bloqueReposo.querySelector('#edit-aus-doctor');
    const inpDesc = bloqueReposo.querySelector('#edit-aus-descripcion');
    if (inpDoctor) {
      inpDoctor.value = detalle.doctor && detalle.doctor !== 'No especificado' ? detalle.doctor : '';
    }
    if (inpDesc) {
      inpDesc.value = detalle.descripcion || '';
      inpDesc.required = true;
    }
  }

  return frag;
};

// Construye el HTML de advertencia y listado de vacaciones activas que serán suspendidas por el reposo.
const construirHtmlConfirmacionCruceVacaciones = (nombreTrabajador, vacacionesAfectadas = []) => {
  const tarjetasVacaciones = vacacionesAfectadas
    .map((vacacion) => `
      <li class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <span class="font-semibold text-zinc-900">${vacacion.fecha_inicio_visual || formatearFecha(vacacion.fecha_inicio)} al ${vacacion.fecha_final_visual || formatearFecha(vacacion.fecha_final)}</span>
          ${crearBadge(vacacion.estatus_texto || 'Aprobada', 'sky')}
        </div>
        <p class="mt-1 text-xs text-zinc-500">
          Días solicitados: <strong class="text-zinc-900">${vacacion.dias_solicitado ?? 0}</strong> · Período en choque: <strong class="text-zinc-900">${vacacion.inicio_cruce_visual || '—'} al ${vacacion.fin_cruce_visual || '—'}</strong>
        </p>
      </li>
    `)
    .join('');

  return `
    <div class="space-y-4">
      ${crearAlertaConfirmacion({
        variante: 'yellow',
        icono: 'alert-triangle',
        mensajeHtml: `<strong>${nombreTrabajador}</strong> posee vacaciones activas cuyas fechas se cruzan con este reposo médico. Si confirmas, el sistema realizará automáticamente lo siguiente:<br><span class="mt-1.5 block text-xs">1. Suspender/interrumpir las vacaciones activas afectadas.<br>2. Devolver los días no disfrutados al saldo de períodos del trabajador.<br>3. Registrar el reposo médico.</span>`,
      })}
      <div class="space-y-2">
        <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Vacaciones activas afectadas (${vacacionesAfectadas.length})</p>
        <ul class="space-y-2 max-h-56 overflow-y-auto pr-1">${tarjetasVacaciones}</ul>
      </div>
    </div>
  `;
};

/**
 * Genera el bloque HTML compartido con advertencia 409 de cruce de vacaciones y checkbox de confirmación.
 *
 * @param {Object} opciones
 * @returns {string}
 */
const construirBloqueConfirmacionCruceHtml = ({
  nombreTrabajador,
  vacacionesAfectadas = [],
  checkboxId,
  textoCheckbox,
}) => `
  ${construirHtmlConfirmacionCruceVacaciones(nombreTrabajador || 'El trabajador', vacacionesAfectadas)}
  <label class="flex items-start gap-2.5 rounded-xl border border-yellow-200 bg-yellow-50 p-3 text-xs font-medium text-yellow-800 cursor-pointer">
    <input id="${checkboxId}" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500" />
    <span>${escaparHtml(textoCheckbox)}</span>
  </label>
`;

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const modalDetalle = new Modal('#modal-detalle-ausencia');
  const modalAccion = new Modal('#modal-accion-ausencia');
  const modalHistorialEmpleado = new Modal('#modal-historial-ausencias-empleado');
  const filtroFechaInicio = document.getElementById('filtro-aus-fecha-inicio');
  const filtroFechaFin = document.getElementById('filtro-aus-fecha-fin');
  const bloquePermiso = document.getElementById('bloque-campos-permiso');
  const bloqueReposo = document.getElementById('bloque-campos-reposo');
  const inputInicio = document.getElementById('fecha_inicio');
  const inputFin = document.getElementById('fecha_fin');
  const inputDias = document.getElementById('dias_ausencia');
  const nodoTabla = document.getElementById('tabla-ausencias');

  const permisosMapa = leerMapaOpcionesSelect('tppermiso_id');
  const repososMapa = leerMapaOpcionesSelect('tpreposo_id');

  let filtroTipoActual = 'todos';

  const actualizarResumenCards = (resumen) => {
    if (!resumen) return;
    const totalTiposRep = nodoTabla?.dataset?.totalTiposReposo || '0';

    animarValorMetrica('#resumen-permisos-registrados', `${resumen.permisos_total ?? 0} permisos mostrados`);
    animarValorMetrica('#resumen-reposos-registrados', resumen.reposos_total ?? 0);
    animarValorMetrica(
      '#resumen-reposos-vigentes',
      `${resumen.reposos_vigentes_hoy ?? 0} activos hoy · ${totalTiposRep} tipos habilitados`,
    );
  };

  const alternarBloques = () => {
    const tipo = document.querySelector('input[name="tipo_ausencia"]:checked')?.value || '1';
    const esPermiso = tipo === '1';
    bloquePermiso?.classList.toggle('hidden', !esPermiso);
    bloqueReposo?.classList.toggle('hidden', esPermiso);
    sincronizarAlertaVacacionPermiso();
  };
  document.querySelectorAll('input[name="tipo_ausencia"]').forEach((radioTipo) => radioTipo.addEventListener('change', alternarBloques));

  const actualizarDias = () => {
    const inicioIso = rangoFechas?.inicio?.obtenerIso() || '';
    const finIso = rangoFechas?.fin?.obtenerIso() || '';
    const dias = calcularDiasEntreFechas(inicioIso, finIso);
    if (inputDias) inputDias.value = dias > 0 ? String(dias) : '';

    const empId = Number(selectEmpleadoPrincipal?.value || 0);
    const mesInicio = inicioIso ? inicioIso.slice(0, 7) : '';
    if (empId > 0 && mesInicio && mesInicio !== ultimoMesConsultadoPermisos) {
      consultarEstadoPermisosEmpleado(empId, inicioIso);
    }
  };

  const selectEmpleadoPrincipal = document.getElementById('empleado_id');
  const checkPorFamiliar = document.getElementById('es_por_familiar');
  const contenedorFamiliar = document.getElementById('contenedor-familiar-ausencia');
  const selectFamiliar = document.getElementById('familia_id');
  const ayudaFamiliar = document.getElementById('ayuda-familiar-ausencia');
  const alertaPermisoVacacion = document.getElementById('alerta-permiso-vacacion-vigente');
  const textoAlertaPermisoVacacion = document.getElementById('texto-alerta-permiso-vacacion');
  const alertaLimitePermisos = document.getElementById('alerta-limite-permisos-mes');
  const textoAlertaLimitePermisos = document.getElementById('texto-alerta-limite-permisos');
  let vacacionVigenteAusencia = null;
  let estadoLimitePermisosMes = null;
  let ultimoMesConsultadoPermisos = '';

  /**
   * Muestra u oculta las alertas de bloqueo (vacaciones vigentes y límite mensual de permisos)
   * cuando la modalidad seleccionada es Permiso (tipo 1); los reposos médicos sí se permiten.
   *
   * @returns {void}
   */
  const sincronizarAlertaVacacionPermiso = () => {
    const tipoActual = Number(document.querySelector('input[name="tipo_ausencia"]:checked')?.value || 1);
    const formularioAusencia = document.getElementById('formulario-ausencia');
    const botonSubmit = formularioAusencia?.querySelector('button[type="submit"]');
    const bloquearPorVacaciones = tipoActual === 1 && Boolean(vacacionVigenteAusencia);
    const bloquearPorLimite = tipoActual === 1 && Boolean(estadoLimitePermisosMes?.alcanzado);
    const bloquear = bloquearPorVacaciones || bloquearPorLimite;

    if (bloquearPorVacaciones) {
      const fechaFinVisual = vacacionVigenteAusencia.fecha_final_visual || formatearFecha(vacacionVigenteAusencia.fecha_final);
      if (textoAlertaPermisoVacacion) {
        textoAlertaPermisoVacacion.textContent =
          `El trabajador se encuentra de vacaciones hasta el ${fechaFinVisual}. No es posible emitir permisos hasta que culmine (solo reposos médicos).`;
      }
      alertaPermisoVacacion?.classList.remove('hidden');
      window.lucide?.createIcons();
    } else {
      if (textoAlertaPermisoVacacion) textoAlertaPermisoVacacion.textContent = '';
      alertaPermisoVacacion?.classList.add('hidden');
    }

    if (bloquearPorLimite) {
      const mesMatch = String(estadoLimitePermisosMes.mes || '').match(/^(\d{4})-(\d{2})$/);
      const mesTexto = mesMatch ? `${mesMatch[2]}-${mesMatch[1]}` : String(estadoLimitePermisosMes.mes || '');
      if (textoAlertaLimitePermisos) {
        textoAlertaLimitePermisos.textContent =
          `El trabajador ya registró ${estadoLimitePermisosMes.usados} de ${estadoLimitePermisosMes.limite} permisos permitidos en el mes (${mesTexto}).`;
      }
      alertaLimitePermisos?.classList.remove('hidden');
      window.lucide?.createIcons();
    } else {
      if (textoAlertaLimitePermisos) textoAlertaLimitePermisos.textContent = '';
      alertaLimitePermisos?.classList.add('hidden');
    }

    if (botonSubmit && !enviando) {
      botonSubmit.disabled = bloquear;
      botonSubmit.classList.toggle('opacity-60', bloquear);
      botonSubmit.classList.toggle('cursor-not-allowed', bloquear);
    }
  };

  /**
   * Consulta si el trabajador seleccionado alcanzó su límite mensual de permisos.
   *
   * @param {number} empleadoId
   * @param {string} [fechaIso='']
   * @returns {Promise<void>}
   */
  const consultarEstadoPermisosEmpleado = async (empleadoId, fechaIso = '') => {
    estadoLimitePermisosMes = null;
    ultimoMesConsultadoPermisos = fechaIso ? fechaIso.slice(0, 7) : new Date().toISOString().slice(0, 7);
    sincronizarAlertaVacacionPermiso();
    if (!empleadoId) return;

    const respuesta = await Solicitud.get(`/api/ausencias/estado-permisos/${empleadoId}`, {
      params: fechaIso ? { fecha: fechaIso } : {},
      claveCancelacion: 'estado-permisos-mes',
    });
    if (respuesta.aborted) return;

    estadoLimitePermisosMes = respuesta.ok && respuesta.data?.ok ? respuesta.data.data || null : null;
    sincronizarAlertaVacacionPermiso();
  };

  /**
   * Consulta si el trabajador seleccionado posee vacaciones vigentes para bloquear permisos en el UI.
   *
   * @param {number} empleadoId
   * @returns {Promise<void>}
   */
  const consultarVacacionesVigentesEmpleado = async (empleadoId) => {
    vacacionVigenteAusencia = null;
    sincronizarAlertaVacacionPermiso();
    if (!empleadoId) return;

    const respuesta = await Solicitud.get(`/api/vacaciones/saldo/${empleadoId}`, {
      claveCancelacion: 'vacaciones-vigentes-ausencia',
    });
    if (respuesta.aborted) return;

    vacacionVigenteAusencia =
      respuesta.ok && respuesta.data?.ok ? respuesta.data.data?.vacacion_vigente || null : null;
    sincronizarAlertaVacacionPermiso();
  };

  /**
   * Habilita o deshabilita el select personalizado de familiar y sincroniza su estado visual.
   * @param {boolean} deshabilitado
   */
  const alternarEstadoSelectFamiliar = (deshabilitado) => {
    if (!selectFamiliar) return;
    selectFamiliar.disabled = deshabilitado;
    const triggerFamiliar = document.getElementById('familia_id-trigger');
    if (triggerFamiliar) {
      triggerFamiliar.disabled = deshabilitado;
      triggerFamiliar.classList.toggle('opacity-60', deshabilitado);
      triggerFamiliar.classList.toggle('cursor-not-allowed', deshabilitado);
    }
  };

  /**
   * Carga los familiares del empleado seleccionado para vincular opcionalmente la ausencia a un familiar.
   * @param {number} empleadoId
   */
  const cargarFamiliaresEmpleado = async (empleadoId) => {
    if (!selectFamiliar) return;
    if (!empleadoId) {
      selectFamiliar.setAttribute('data-placeholder', 'Selecciona primero un trabajador...');
      actualizarOpcionesSelect(selectFamiliar, [], '');
      alternarEstadoSelectFamiliar(true);
      return;
    }

    selectFamiliar.setAttribute('data-placeholder', 'Cargando familiares...');
    actualizarOpcionesSelect(selectFamiliar, [], '');
    alternarEstadoSelectFamiliar(true);

    const respuesta = await Solicitud.get(`/api/ausencias/familiares-empleado/${empleadoId}`, {
      claveCancelacion: 'familiares-ausencia',
    });
    if (respuesta.aborted) return;

    const listaFamiliares = respuesta.ok && Array.isArray(respuesta.data?.data) ? respuesta.data.data : [];
    if (listaFamiliares.length === 0) {
      selectFamiliar.setAttribute('data-placeholder', 'Sin familiares registrados para este trabajador');
      actualizarOpcionesSelect(selectFamiliar, [], '');
      alternarEstadoSelectFamiliar(true);
      if (ayudaFamiliar) {
        ayudaFamiliar.textContent = 'Este trabajador no posee familiares registrados en su expediente.';
      }
      return;
    }

    const opciones = listaFamiliares.map((familiar) => ({
      valor: familiar.familia_id,
      etiqueta: familiar.etiqueta,
    }));
    selectFamiliar.setAttribute('data-placeholder', 'Seleccionar familiar...');
    actualizarOpcionesSelect(selectFamiliar, opciones, '');
    alternarEstadoSelectFamiliar(false);
    if (ayudaFamiliar) {
      ayudaFamiliar.textContent = 'El documento de soporte se archivará automáticamente en la carpeta del familiar seleccionado.';
    }
  };

  checkPorFamiliar?.addEventListener('change', () => {
    const activo = Boolean(checkPorFamiliar.checked);
    contenedorFamiliar?.classList.toggle('hidden', !activo);
    if (!activo && selectFamiliar) {
      reiniciarSelectPersonalizado(selectFamiliar, { dispararCambio: false });
    }
  });

  selectEmpleadoPrincipal?.addEventListener('change', () => {
    const empId = Number(selectEmpleadoPrincipal.value || 0);
    cargarFamiliaresEmpleado(empId);
    consultarVacacionesVigentesEmpleado(empId);
    consultarEstadoPermisosEmpleado(empId, rangoFechas?.inicio?.obtenerIso() || '');
  });

  const rangoFechas = inicializarRangoFechasDobleFormato(inputInicio, inputFin, {
    alCambiarRango: actualizarDias,
  });
  inputInicio?.addEventListener('change', actualizarDias);
  inputFin?.addEventListener('change', actualizarDias);

  const verDetalleAusencia = async (registro, mensajeExito = '') => {
    modalDetalle.abrir({
      titulo: `${registro.tipo_texto || 'Ausencia'} · ${registro.nombre_completo || 'Trabajador'}`,
      subtitulo: `${formatearFecha(registro.fecha_inicio)} al ${formatearFecha(registro.fecha_fin)} · ${registro.dias_ausencia} días`,
      contenidoHtml: '<p class="py-8 text-center text-sm text-zinc-500">Consultando detalle...</p>',
      mostrarConfirmar: false,
    });

    const res = await Solicitud.get(`/api/ausencias/${registro.ausencia_id}`, {
      claveCancelacion: 'ausencia-detalle',
    });
    if (res.aborted) return;
    if (!res.ok || !res.data?.ok) {
      modalDetalle.establecerContenido('<p class="py-6 text-center text-sm text-red-600">No se pudo cargar el detalle de la ausencia.</p>');
      return;
    }

    const detalle = res.data.data;

    modalDetalle.abrir({
      titulo: `${detalle.tipo_texto} · ${detalle.nombre_completo}`,
      subtitulo: `${formatearFecha(detalle.fecha_inicio)} al ${formatearFecha(detalle.fecha_fin)} · ${detalle.dias_ausencia} días`,
      contenidoHtml: renderDetalleAusencia(detalle, mensajeExito),
      mostrarConfirmar: false,
      alConfirmar: null,
    });

    if (detalle.tipo_texto === 'Reposo' && modalDetalle.dialogo) {
      const botonToggleExtender = modalDetalle.dialogo.querySelector('#btn-toggle-extender-reposo');
      const formExtender = modalDetalle.dialogo.querySelector('#form-extender-reposo');
      const inputNuevaFechaInicio = modalDetalle.dialogo.querySelector('#ext-reposo-fecha-inicio');
      const inputNuevaFechaFin = modalDetalle.dialogo.querySelector('#ext-reposo-fecha-fin');
      const inputDiasExtension = modalDetalle.dialogo.querySelector('#ext-reposo-dias');
      const nodoReincorporacionExt = modalDetalle.dialogo.querySelector('#ext-reposo-reincorporacion');
      const botonConfirmarExtender = modalDetalle.dialogo.querySelector('#btn-confirmar-extension-reposo');
      const slotCruceExtender = modalDetalle.dialogo.querySelector('[data-slot-cruce-extender]');
      const fechaMinimaExtension = sumarUnDiaIso(detalle.fecha_fin);

      // Actualiza el aviso de reincorporación (siguiente día hábil) reutilizando calcularFechaReincorporacionDesdeFin.
      const actualizarReincorporacionExtension = (fechaFinIso) => {
        if (!nodoReincorporacionExt) return;
        const fechaReinc = fechaFinIso ? calcularFechaReincorporacionDesdeFin(fechaFinIso) : '';
        if (!fechaReinc) {
          nodoReincorporacionExt.textContent = '';
          nodoReincorporacionExt.classList.add('hidden');
          return;
        }
        nodoReincorporacionExt.textContent = `Reincorporación estimada: ${formatearFecha(fechaReinc)} (siguiente día hábil)`;
        nodoReincorporacionExt.classList.remove('hidden');
      };

      const rangoExtension =
        inputNuevaFechaInicio && inputNuevaFechaFin
          ? inicializarRangoFechasDobleFormato(inputNuevaFechaInicio, inputNuevaFechaFin, {
              minDate: fechaMinimaExtension || undefined,
              alCambiarRango: (iniIso, finIso) => {
                if (inputDiasExtension) {
                  const diasCalc = calcularDiasEntreFechas(iniIso, finIso);
                  inputDiasExtension.value = diasCalc > 0 ? String(diasCalc) : '';
                }
                actualizarReincorporacionExtension(finIso);
              },
            })
          : null;
      if (fechaMinimaExtension && rangoExtension?.inicio) {
        rangoExtension.inicio.establecerIso(fechaMinimaExtension);
      }

      // Al escribir los días de prórroga, calcula automáticamente la nueva fecha fin y la fecha de reincorporación.
      inputDiasExtension?.addEventListener('input', () => {
        const diasNum = Number(inputDiasExtension.value || 0);
        const inicioIso = rangoExtension?.inicio?.obtenerIso() || fechaMinimaExtension;
        if (!Number.isInteger(diasNum) || diasNum < 1 || !inicioIso) {
          actualizarReincorporacionExtension('');
          return;
        }
        const nuevaFinIso = sumarDiasIso(inicioIso, diasNum - 1);
        rangoExtension?.fin?.establecerIso(nuevaFinIso, false);
        actualizarReincorporacionExtension(nuevaFinIso);
      });

      botonToggleExtender?.addEventListener('click', () => {
        formExtender?.classList.toggle('hidden');
      });

      formExtender?.addEventListener('submit', (evento) => {
        evento.preventDefault();
        botonConfirmarExtender?.click();
      });

      // Ejecuta la extensión del reposo con soporte documental estrictamente opcional.
      botonConfirmarExtender?.addEventListener('click', async () => {
        if (!formExtender) return;
        const nuevaFechaInicioIso = rangoExtension?.inicio?.obtenerIso() || '';
        const nuevaFechaFinIso = rangoExtension?.fin?.obtenerIso() || '';
        const observacionExt = modalDetalle.dialogo.querySelector('#ext-reposo-observacion')?.value?.trim() || '';
        const inputArchivoIvss = modalDetalle.dialogo.querySelector('#ext-reposo-documento-ivss');
        const archivoIvss = inputArchivoIvss?.files?.[0] || null;
        const inputArchivo1408 = modalDetalle.dialogo.querySelector('#ext-reposo-documento-1408');
        const archivo1408 = inputArchivo1408?.files?.[0] || null;
        const confirmarCruceExt = Boolean(modalDetalle.dialogo.querySelector('#confirmar-cruce-extender')?.checked);
        const fechaFinActualIso = parsearFechaFlexible(detalle.fecha_fin)?.iso || '';

        if (!nuevaFechaInicioIso || !nuevaFechaFinIso || !validarRangoFechas(nuevaFechaInicioIso, nuevaFechaFinIso)) {
          notificarErrorFormulario(formExtender, 'Indica una nueva fecha inicio y fecha fin válidas (fin >= inicio).');
          return;
        }
        if (nuevaFechaFinIso <= fechaFinActualIso) {
          notificarErrorFormulario(formExtender, 'La nueva fecha fin debe ser posterior a la culminación actual del reposo.');
          return;
        }
        if (!observacionExt) {
          notificarErrorFormulario(formExtender, 'Indica el motivo o detalle médico de la extensión del reposo.');
          return;
        }
        if (archivoIvss && archivoIvss.size > 5 * 1024 * 1024) {
          notificarErrorFormulario(formExtender, 'La Constancia del IVSS supera el tamaño máximo permitido de 5 MB.');
          return;
        }
        if (archivo1408 && archivo1408.size > 5 * 1024 * 1024) {
          notificarErrorFormulario(formExtender, 'La Forma 14-08 supera el tamaño máximo permitido de 5 MB.');
          return;
        }

        const datosExtension = new FormData();
        datosExtension.append('nueva_fecha_inicio', nuevaFechaInicioIso);
        datosExtension.append('nueva_fecha_fin', nuevaFechaFinIso);
        datosExtension.append('observacion', observacionExt);
        if (archivoIvss) {
          datosExtension.append('documento_ivss', archivoIvss);
        }
        if (archivo1408) {
          datosExtension.append('documento_14_08', archivo1408);
        }
        if (confirmarCruceExt) {
          datosExtension.append('confirmar_interrupcion_vacaciones', '1');
        }

        botonConfirmarExtender.disabled = true;
        try {
          const respuestaExt = await Solicitud.post(`/api/ausencias/extender/${detalle.ausencia_id}`, datosExtension);

          if (respuestaExt.status === 409 && respuestaExt.data?.requiere_confirmacion && slotCruceExtender) {
            slotCruceExtender.innerHTML = construirBloqueConfirmacionCruceHtml({
              nombreTrabajador: detalle.nombre_completo,
              vacacionesAfectadas: respuestaExt.data.vacaciones_afectadas || [],
              checkboxId: 'confirmar-cruce-extender',
              textoCheckbox: 'Confirmo suspender las vacaciones activas afectadas, devolver los días no disfrutados y extender este reposo médico.',
            });
            slotCruceExtender.classList.remove('hidden');
            window.lucide?.createIcons();
            notificarErrorFormulario(formExtender, 'Confirma la interrupción de vacaciones activas antes de aplicar la extensión.');
            return;
          }

          if (!respuestaExt.ok || !respuestaExt.data?.ok) {
            notificarErrorFormulario(formExtender, respuestaExt.message || 'No se pudo extender el reposo médico.');
            return;
          }

          const mensajeExitoExt = respuestaExt.data.message || 'Reposo médico extendido correctamente.';
          await cargarAusencias();
          await verDetalleAusencia(
            {
              ...registro,
              fecha_inicio: nuevaFechaInicioIso,
              fecha_fin: nuevaFechaFinIso,
              dias_ausencia: respuestaExt.data?.data?.dias_ausencia ?? registro.dias_ausencia,
            },
            mensajeExitoExt
          );
          mostrarToast('success', mensajeExitoExt);
        } finally {
          botonConfirmarExtender.disabled = false;
        }
      });
    }
  };

  // Abre el modal de edición de ausencia leyendo fechas directamente del controlador de rango y previniendo submit nativo.
  const abrirModalEditarAusencia = async (registro, opcionesEdicion = {}) => {
    const res = await Solicitud.get(`/api/ausencias/${registro.ausencia_id}`, {
      claveCancelacion: 'ausencia-editar',
    });
    if (res.aborted) return;
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo cargar la ausencia para editar.');
      return;
    }

    const detalle = res.data.data;
    let rangoEditar = null;

    modalAccion.abrir({
      titulo: `Editar ${detalle.tipo_texto} · ${detalle.nombre_completo}`,
      subtitulo: `Cédula ${detalle.cedula}`,
      contenidoNodo: construirNodoEditarAusencia(detalle, permisosMapa, repososMapa),
      mostrarConfirmar: true,
      textoConfirmar: 'Guardar cambios',
      varianteConfirmar: 'green',
      alAbrir: (dlg) => {
        const editIni = dlg.querySelector('#edit-aus-inicio');
        const editFin = dlg.querySelector('#edit-aus-fin');
        const editDias = dlg.querySelector('#edit-aus-dias');
        const formEditar = dlg.querySelector('#form-editar-ausencia');

        rangoEditar = inicializarRangoFechasDobleFormato(editIni, editFin, {
          alCambiarRango: (ini, fn) => {
            if (editDias) editDias.value = String(calcularDiasEntreFechas(ini, fn));
          },
        });

        formEditar?.addEventListener('submit', (evento) => {
          evento.preventDefault();
          modalAccion.ejecutarConfirmacion();
        });
      },
      alConfirmar: async (dlg) => {
        const form = dlg.querySelector('#form-editar-ausencia');
        const inicio = rangoEditar?.inicio?.obtenerIso() || form?.elements?.fecha_inicio?.value || '';
        const fin = rangoEditar?.fin?.obtenerIso() || form?.elements?.fecha_fin?.value || '';
        const dias = calcularDiasEntreFechas(inicio, fin);

        if (!validarRangoFechas(inicio, fin) || dias <= 0) {
          notificarErrorFormulario(form, 'La fecha fin debe ser mayor o igual a la fecha de inicio.');
          return false;
        }

        const esPermiso = detalle.tipo_texto === 'Permiso';
        const motivoEditado = form?.elements?.motivo?.value?.trim() || '';
        const descripcionEditada = form?.elements?.descripcion?.value?.trim() || '';

        if (esPermiso && !motivoEditado) {
          notificarErrorFormulario(form, 'Indica el motivo del permiso antes de guardar.');
          return false;
        }
        if (!esPermiso && !descripcionEditada) {
          notificarErrorFormulario(form, 'Indica la descripción médica del reposo antes de guardar.');
          return false;
        }

        const payload = {
          fecha_inicio: inicio,
          fecha_fin: fin,
          dias_ausencia: dias,
          tppermiso_id: form?.elements?.tppermiso_id?.value || null,
          motivo: motivoEditado,
          remunerable: Boolean(form?.elements?.remunerable?.checked),
          tpreposo_id: form?.elements?.tpreposo_id?.value || null,
          doctor: form?.elements?.doctor?.value?.trim() || '',
          descripcion: descripcionEditada,
          confirmar_interrupcion_vacaciones: Boolean(dlg.querySelector('#confirmar-cruce-editar')?.checked),
        };

        const resUpd = await Solicitud.put(`/api/ausencias/${registro.ausencia_id}`, payload);
        if (resUpd.status === 409 && resUpd.data?.requiere_confirmacion) {
          let bloqueConfirmacion = dlg.querySelector('[data-bloque-cruce-editar]');
          if (!bloqueConfirmacion) {
            bloqueConfirmacion = document.createElement('div');
            bloqueConfirmacion.setAttribute('data-bloque-cruce-editar', '');
            bloqueConfirmacion.className = 'space-y-3';
            form?.appendChild(bloqueConfirmacion);
          }

          bloqueConfirmacion.innerHTML = construirBloqueConfirmacionCruceHtml({
            nombreTrabajador: detalle.nombre_completo,
            vacacionesAfectadas: resUpd.data.vacaciones_afectadas || [],
            checkboxId: 'confirmar-cruce-editar',
            textoCheckbox: 'Confirmo suspender las vacaciones activas afectadas, devolver los días no disfrutados y guardar este reposo médico.',
          });
          window.lucide?.createIcons();
          notificarErrorFormulario(form, 'Confirma la interrupción de vacaciones activas en la casilla inferior antes de guardar.');
          return false;
        }

        if (!resUpd.ok || !resUpd.data?.ok) {
          notificarErrorFormulario(form, resUpd.message || 'No se pudo actualizar la ausencia.');
          return false;
        }

        notificarExitoFormulario(form, resUpd.data.message || 'Ausencia actualizada correctamente.');
        await cargarAusencias();
        if (typeof opcionesEdicion.alGuardar === 'function') {
          await opcionesEdicion.alGuardar();
        }
        return true;
      },
    });
  };

  // Abre el modal de confirmación cuando un reposo médico coincide con vacaciones activas del trabajador.
  const solicitarConfirmacionCruceVacaciones = (nombreTrabajador, vacacionesAfectadas = []) =>
    new Promise((resolver) => {
      let fueConfirmado = false;

      const alCerrarModal = () => {
        if (!fueConfirmado) {
          resolver(false);
        }
      };

      modalAccion.dialogo.addEventListener('close', alCerrarModal, { once: true });

      modalAccion.abrir({
        titulo: 'Choque de reposo médico con vacaciones activas',
        subtitulo: 'Cláusula 61 INCES · Interrupción y devolución de días',
        contenidoHtml: construirHtmlConfirmacionCruceVacaciones(nombreTrabajador, vacacionesAfectadas),
        mostrarConfirmar: true,
        textoCancelar: 'Cancelar',
        textoConfirmar: 'Confirmar, suspender y registrar',
        varianteConfirmar: 'green',
        alConfirmar: () => {
          fueConfirmado = true;
          resolver(true);
          return true;
        },
      });
    });

  let empleadoIdHistorialActivo = 0;
  let nombreHistorialActivo = '';
  let registrosHistorialCache = [];

  /**
   * Consulta y renderiza el historial completo de permisos y reposos de un trabajador,
   * permitiendo editar individualmente cualquier registro pasado o vigente.
   *
   * @param {number} empleadoId
   * @param {string} [nombreTrabajador='Trabajador']
   * @returns {Promise<void>}
   */
  const abrirHistorialEmpleadoAusencias = async (empleadoId, nombreTrabajador = 'Trabajador') => {
    if (!empleadoId) return;
    empleadoIdHistorialActivo = empleadoId;
    nombreHistorialActivo = nombreTrabajador;

    const nodoCargando = document.getElementById('hist-aus-estado-cargando');
    const nodoContenido = document.getElementById('hist-aus-contenido');
    const nodoLista = document.getElementById('lista-historial-ausencias-empleado');
    const nodoConteo = document.getElementById('hist-aus-resumen-conteo');

    modalHistorialEmpleado.abrir({
      titulo: `Historial de Ausencias · ${nombreTrabajador}`,
      subtitulo: 'Consulta completa de permisos y reposos históricos con opción de edición por registro.',
      mostrarConfirmar: false,
    });

    nodoContenido?.classList.add('hidden');
    nodoCargando?.classList.remove('hidden');

    const res = await Solicitud.get(`/api/ausencias/historial-empleado/${empleadoId}`, {
      claveCancelacion: 'ausencias-historial-empleado',
    });

    if (res.aborted) return;
    nodoCargando?.classList.add('hidden');

    if (!res.ok || !res.data?.ok) {
      if (nodoLista) {
        nodoLista.innerHTML = '<li class="rounded-xl border border-red-200 bg-red-50 p-4 text-center text-xs text-red-700">No se pudo cargar el historial del trabajador.</li>';
      }
      nodoContenido?.classList.remove('hidden');
      return;
    }

    const payload = res.data.data || {};
    if (payload.perfil) {
      pintarPerfilTrabajador(payload.perfil, { prefijo: 'hist-aus' });
    }

    const registros = Array.isArray(payload.registros) ? payload.registros : [];
    const expMedico = payload.expediente_medico || null;
    registrosHistorialCache = registros;
    if (nodoConteo) {
      nodoConteo.textContent = `${registros.length} registro(s) en historial`;
    }

    if (nodoLista) {
      if (registros.length === 0) {
        nodoLista.innerHTML = '<li class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-zinc-500">El trabajador no posee permisos ni reposos registrados.</li>';
      } else {
        let expedienteMostrado = false;
        nodoLista.innerHTML = registros
          .map((itemHistorial) => {
            const esPermiso = itemHistorial.tipo_texto === 'Permiso';
            const badgeFamiliar = itemHistorial.es_familiar && itemHistorial.familiar
              ? crearBadge(`Familiar: ${escaparHtml(itemHistorial.familiar.nombre_completo || 'Familiar')}`, 'yellow')
              : '';
            const tieneExtension = Array.isArray(itemHistorial.historial) && itemHistorial.historial.some((ev) => ev.tipo_evento === 'EXTENSION');
            const pasarExpediente = !esPermiso && !expedienteMostrado && (Boolean(expMedico?.abierto) || tieneExtension);
            if (pasarExpediente) {
              expedienteMostrado = true;
            }
            return `
              <li class="rounded-2xl border border-slate-200 bg-white p-4 shadow-[0_15px_30px_rgba(0,0,0,0.05)] space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                  <div class="flex flex-wrap items-center gap-2">
                    ${crearBadge(escaparHtml(itemHistorial.tipo_texto || 'Permiso'), esPermiso ? 'sky' : 'yellow')}
                    ${badgeFamiliar}
                    <span class="text-sm font-semibold text-zinc-900">${escaparHtml(itemHistorial.tipo_catalogo || itemHistorial.detalle || '')}</span>
                  </div>
                  <button
                    type="button"
                    data-editar-ausencia-id="${Number(itemHistorial.ausencia_id || 0)}"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-zinc-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-zinc-800 transition cursor-pointer"
                  >
                    <i data-lucide="pencil" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    <span>Editar</span>
                  </button>
                </div>
                <p class="text-xs text-zinc-600">
                  Período: <strong class="text-zinc-900">${formatearFecha(itemHistorial.fecha_inicio)} al ${formatearFecha(itemHistorial.fecha_fin)}</strong> ·
                  Duración: <strong class="text-zinc-900">${Number(itemHistorial.dias_ausencia ?? 0)} días</strong>
                </p>
                ${itemHistorial.detalle ? `<p class="text-xs text-zinc-500">${escaparHtml(itemHistorial.detalle)}</p>` : ''}
                ${renderHistorialAusencia(itemHistorial.historial || [], {
                  permitirAdjuntar: true,
                  tipoTexto: itemHistorial.tipo_texto,
                  expedienteMedico: pasarExpediente ? expMedico : null,
                  empleadoId,
                })}
              </li>
            `;
          })
          .join('');
      }
    }

    nodoContenido?.classList.remove('hidden');
    window.lucide?.createIcons();
  };

  document.getElementById('lista-historial-ausencias-empleado')?.addEventListener('click', async (evento) => {
    const botonEditar = evento.target.closest('button[data-editar-ausencia-id]');
    if (botonEditar) {
      const ausenciaId = Number(botonEditar.dataset.editarAusenciaId || 0);
      const registroObjetivo = registrosHistorialCache.find((item) => Number(item.ausencia_id) === ausenciaId);
      if (!registroObjetivo) return;

      abrirModalEditarAusencia(registroObjetivo, {
        alGuardar: () => abrirHistorialEmpleadoAusencias(empleadoIdHistorialActivo, nombreHistorialActivo),
      });
      return;
    }

    // Carga posterior de soporte documental (IVSS / justificativo) en un evento del historial
    const botonAdjuntar = evento.target.closest('button[data-btn-adjuntar-historial]');
    if (botonAdjuntar) {
      const histId = Number(botonAdjuntar.dataset.btnAdjuntarHistorial || 0);
      const inputArchivo = document.querySelector(`[data-input-adjuntar-historial="${histId}"]`);
      const archivo = inputArchivo?.files?.[0] || null;
      if (!histId || !archivo) {
        mostrarToast('error', 'Selecciona un archivo (PDF o imagen) para adjuntar como soporte.');
        return;
      }
      if (archivo.size > 5 * 1024 * 1024) {
        mostrarToast('error', 'El archivo supera el tamaño máximo permitido de 5 MB.');
        return;
      }

      const datosSoporte = new FormData();
      datosSoporte.append('documento_soporte', archivo);

      botonAdjuntar.disabled = true;
      try {
        const respuestaSoporte = await Solicitud.post(`/api/ausencias/historial-documento/${histId}`, datosSoporte);
        if (!respuestaSoporte.ok || !respuestaSoporte.data?.ok) {
          mostrarToast('error', respuestaSoporte.message || 'No se pudo cargar el soporte documental.');
          return;
        }
        mostrarToast('success', respuestaSoporte.data.message || 'Soporte documental cargado correctamente.');
        await abrirHistorialEmpleadoAusencias(empleadoIdHistorialActivo, nombreHistorialActivo);
      } finally {
        botonAdjuntar.disabled = false;
      }
      return;
    }

    // Carga o reemplazo de la Forma 14-08 dentro del Expediente Médico desde el modal Historial
    const botonSubir1408 = evento.target.closest('button[data-btn-hist-subir-1408]');
    if (botonSubir1408) {
      const empIdTarget = Number(botonSubir1408.dataset.btnHistSubir1408 || empleadoIdHistorialActivo);
      const input1408 = document.getElementById('input-hist-forma-1408');
      const archivo1408 = input1408?.files?.[0] || null;
      if (!empIdTarget || !archivo1408) {
        mostrarToast('error', 'Selecciona el archivo de la Forma 14-08 para cargarlo.');
        return;
      }
      if (archivo1408.size > 5 * 1024 * 1024) {
        mostrarToast('error', 'La Forma 14-08 supera el tamaño máximo permitido de 5 MB.');
        return;
      }

      const datos1408 = new FormData();
      datos1408.append('documento_14_08', archivo1408);

      botonSubir1408.disabled = true;
      try {
        const res1408 = await Solicitud.post(`/api/ausencias/expediente-medico/${empIdTarget}`, datos1408);
        if (!res1408.ok || !res1408.data?.ok) {
          mostrarToast('error', res1408.message || 'No se pudo cargar la Forma 14-08.');
          return;
        }
        mostrarToast('success', res1408.data.message || 'Forma 14-08 cargada correctamente en el Expediente Médico.');
        await abrirHistorialEmpleadoAusencias(empleadoIdHistorialActivo, nombreHistorialActivo);
      } finally {
        botonSubir1408.disabled = false;
      }
    }
  });

  vincularBotonRefrescarTabla({
    boton: '#btn-refrescar-historial-ausencias',
    recargar: () => abrirHistorialEmpleadoAusencias(empleadoIdHistorialActivo, nombreHistorialActivo),
  });

  const tabla = new GestorDataTable('#tabla-ausencias', {
    datos: [],
    ordenInicial: [[3, 'desc']],
    columnas: columnasTablaAusencias(),
    alFiltrar: (filas) => {
      const hoyIso = new Date().toISOString().slice(0, 10);
      let permisosTotal = 0;
      let repososTotal = 0;
      let repososVigentesHoy = 0;

      filas.forEach((f) => {
        const esReposo = Number(f.tipo_ausencia ?? 0) === 2 || String(f.tipo_texto || '').toLowerCase() === 'reposo';
        if (esReposo) {
          repososTotal += 1;
          const ini = String(f.fecha_inicio || '').slice(0, 10);
          const fin = String(f.fecha_fin || '').slice(0, 10);
          if (ini && fin && ini <= hoyIso && fin >= hoyIso) {
            repososVigentesHoy += 1;
          }
        } else {
          permisosTotal += 1;
        }
      });

      actualizarResumenCards({
        permisos_total: permisosTotal,
        reposos_total: repososTotal,
        reposos_vigentes_hoy: repososVigentesHoy,
      });
    },
    alAccionar: (accion, registro) => {
      if (accion === 'mostrar') return verDetalleAusencia(registro);
      if (accion === 'editar') return abrirModalEditarAusencia(registro);
      if (accion === 'historial') {
        return abrirHistorialEmpleadoAusencias(Number(registro.empleado_id || 0), registro.nombre_completo || 'Trabajador');
      }
    },
  });

  const rangoFiltroFechas = inicializarRangoFechasDobleFormato(filtroFechaInicio, filtroFechaFin, {
    alCambiarRango: () => cargarAusencias(),
  });

  /**
   * Consulta el registro vigente más actual por trabajador filtrando por tipo y rango de fechas.
   *
   * @returns {Promise<void>}
   */
  const cargarAusencias = async () => {
    const params = leerFiltros({
      tipoAusencia: filtroTipoActual,
      fechaInicio: rangoFiltroFechas?.inicio,
      fechaFin: rangoFiltroFechas?.fin,
    });

    const res = await Solicitud.get('/api/ausencias', {
      params,
      claveCancelacion: 'lista-ausencias',
    });
    if (res.aborted) return;
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron cargar las ausencias justificadas.');
      return;
    }

    const lista = Array.isArray(res.data.data) ? res.data.data : [];
    actualizarResumenCards(res.data.resumen);
    tabla.actualizarDatos(lista);
  };

  const botonesFiltro = document.querySelectorAll('.btn-filtro-ausencia');
  const actualizarPillsTipoAusencia = (valorActivo) => {
    filtroTipoActual = valorActivo;
    botonesFiltro.forEach((btn) => {
      const activo = (btn.dataset.filtroTipo || 'todos') === valorActivo;
      btn.classList.toggle('bg-marca', activo);
      btn.classList.toggle('text-white', activo);
      btn.classList.toggle('text-zinc-500', !activo);
    });
  };

  botonesFiltro.forEach((boton) => {
    boton.addEventListener('click', () => {
      const filtros = leerFiltros({ tipoAusencia: boton });
      actualizarPillsTipoAusencia(filtros.tipo_ausencia || 'todos');
      cargarAusencias();
    });
  });

  vincularBotonRefrescarTabla({
    tabla,
    filtros: [filtroFechaInicio, filtroFechaFin],
    alLimpiar: () => {
      actualizarPillsTipoAusencia('todos');
      rangoFiltroFechas?.inicio?.limpiar();
      rangoFiltroFechas?.fin?.limpiar();
      rangoFiltroFechas?.fin?.cal?.set?.('minDate', '1930-01-01');
    },
    recargar: cargarAusencias,
  });

  const formulario = document.getElementById('formulario-ausencia');
  let enviando = false;

  formulario?.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    if (enviando) return;

    const tipo = Number(document.querySelector('input[name="tipo_ausencia"]:checked')?.value || 1);
    const empleadoId = Number(document.getElementById('empleado_id')?.value || 0);
    const esPorFamiliar = Boolean(checkPorFamiliar?.checked);
    const familiaId = esPorFamiliar ? Number(selectFamiliar?.value || 0) : 0;
    const inicio = rangoFechas?.inicio?.obtenerIso() || '';
    const fin = rangoFechas?.fin?.obtenerIso() || '';
    const dias = calcularDiasEntreFechas(inicio, fin);

    if (!empleadoId) {
      notificarErrorFormulario(formulario, 'Selecciona el trabajador para registrar la ausencia.');
      return;
    }

    if (esPorFamiliar && !familiaId) {
      notificarErrorFormulario(formulario, 'Selecciona el familiar al cual corresponde esta ausencia.');
      return;
    }

    if (!validarRangoFechas(inicio, fin) || dias <= 0) {
      notificarErrorFormulario(formulario, 'La fecha fin debe ser mayor o igual a la fecha de inicio.');
      return;
    }

    if (tipo === 1 && vacacionVigenteAusencia) {
      notificarErrorFormulario(
        formulario,
        textoAlertaPermisoVacacion?.textContent ||
          'No se puede emitir un permiso porque el trabajador se encuentra de vacaciones.'
      );
      return;
    }

    if (tipo === 1 && estadoLimitePermisosMes?.alcanzado) {
      notificarErrorFormulario(formulario, 'culmino sus permisos del mes');
      return;
    }

    const datosFormulario = new FormData();
    datosFormulario.append('tipo_ausencia', String(tipo));
    datosFormulario.append('empleado_id', String(empleadoId));
    datosFormulario.append('fecha_inicio', inicio);
    datosFormulario.append('fecha_fin', fin);
    datosFormulario.append('dias_ausencia', String(dias));
    if (familiaId > 0) {
      datosFormulario.append('familia_id', String(familiaId));
    }

    const limiteBytes = 5 * 1024 * 1024;

    if (tipo === 1) {
      const tpPermisoId = Number(document.getElementById('tppermiso_id')?.value || 0);
      const motivoTexto = document.getElementById('motivo')?.value.trim() || '';
      const esRemunerable = Boolean(document.getElementById('remunerable')?.checked);
      const archivoSoporte = document.getElementById('documento_soporte')?.files?.[0] || null;
      const tipoDocSoporteId = Number(document.getElementById('tipo_documento_soporte_id')?.value || 15);

      if (!tpPermisoId || !motivoTexto) {
        notificarErrorFormulario(formulario, 'Selecciona el tipo de permiso e indica el motivo.');
        return;
      }

      if (archivoSoporte && archivoSoporte.size > limiteBytes) {
        notificarErrorFormulario(formulario, 'El documento justificativo del permiso supera el límite de 5 MB.');
        return;
      }

      datosFormulario.append('tppermiso_id', String(tpPermisoId));
      datosFormulario.append('motivo', motivoTexto);
      datosFormulario.append('remunerable', esRemunerable ? '1' : '0');
      if (archivoSoporte) {
        datosFormulario.append('tipo_documento_soporte_id', String(tipoDocSoporteId));
        datosFormulario.append('documento_soporte', archivoSoporte);
      }
    } else {
      const tpReposoId = Number(document.getElementById('tpreposo_id')?.value || 0);
      const instEmisoraId = Number(document.getElementById('tipo_institucion_emisora_id')?.value || 0);
      const medicoTratante = document.getElementById('doctor')?.value.trim() || '';
      const descripcionMedica = document.getElementById('descripcion')?.value.trim() || '';
      const archivoIvss = document.getElementById('documento_ivss')?.files?.[0] || null;
      const archivoInforme = document.getElementById('documento_informe_medico')?.files?.[0] || null;

      if (!tpReposoId || !descripcionMedica) {
        notificarErrorFormulario(formulario, 'Selecciona el tipo de reposo e indica la descripción médica.');
        return;
      }

      if (archivoIvss && archivoIvss.size > limiteBytes) {
        notificarErrorFormulario(formulario, 'La Constancia de Reposo Médico IVSS supera el límite de 5 MB.');
        return;
      }

      if (archivoInforme && archivoInforme.size > limiteBytes) {
        notificarErrorFormulario(formulario, 'El informe médico adjunto supera el límite de 5 MB.');
        return;
      }

      datosFormulario.append('tpreposo_id', String(tpReposoId));
      if (instEmisoraId > 0) {
        datosFormulario.append('tipo_institucion_emisora_id', String(instEmisoraId));
      }
      datosFormulario.append('doctor', medicoTratante);
      datosFormulario.append('descripcion', descripcionMedica);
      if (archivoIvss) {
        datosFormulario.append('documento_ivss', archivoIvss);
      }
      if (archivoInforme) {
        datosFormulario.append('documento_informe_medico', archivoInforme);
      }
    }

    enviando = true;
    const btnSubmit = formulario.querySelector('button[type="submit"]');
    if (btnSubmit) btnSubmit.disabled = true;

    try {
      const nombreTrabajador =
        selectEmpleadoPrincipal?.options?.[selectEmpleadoPrincipal.selectedIndex]?.textContent?.trim() ||
        'El trabajador seleccionado';

      // Pre-verificar si el reposo médico coincide con vacaciones activas antes de enviarlo
      if (tipo === 2) {
        const resCruce = await Solicitud.get('/api/ausencias/verificar-cruce-vacaciones', {
          params: {
            empleado_id: empleadoId,
            fecha_inicio: inicio,
            fecha_fin: fin,
          },
          claveCancelacion: 'verificar-cruce-vacaciones',
        });

        if (resCruce.aborted) return;

        if (resCruce.ok && resCruce.data?.data?.tiene_cruce) {
          const vacacionesAfectadas = Array.isArray(resCruce.data.data.vacaciones_afectadas)
            ? resCruce.data.data.vacaciones_afectadas
            : [];
          const confirmado = await solicitarConfirmacionCruceVacaciones(nombreTrabajador, vacacionesAfectadas);
          if (!confirmado) {
            return;
          }
          datosFormulario.append('confirmar_interrupcion_vacaciones', '1');
        }
      }

      let res = await Solicitud.post('/api/ausencias', datosFormulario);

      // Respaldo defensivo en caso de respuesta HTTP 409 desde el backend
      if (res.status === 409 && res.data?.requiere_confirmacion) {
        const vacacionesBackend = Array.isArray(res.data.vacaciones_afectadas)
          ? res.data.vacaciones_afectadas
          : [];
        const confirmadoBackend = await solicitarConfirmacionCruceVacaciones(nombreTrabajador, vacacionesBackend);
        if (!confirmadoBackend) {
          return;
        }
        datosFormulario.set('confirmar_interrupcion_vacaciones', '1');
        res = await Solicitud.post('/api/ausencias', datosFormulario);
      }

      if (!res.ok || !res.data?.ok) {
        notificarErrorFormulario(formulario, res.message || 'No se pudo registrar la ausencia justificada.');
        return;
      }

      notificarExitoFormulario(formulario, res.data.message || 'Ausencia justificada registrada correctamente.');
      formulario.reset();
      contenedorFamiliar?.classList.add('hidden');
      if (selectFamiliar) {
        selectFamiliar.innerHTML = '<option value="">Selecciona primero un trabajador...</option>';
        selectFamiliar.disabled = true;
      }
      limpiarAlertaFormulario(formulario);
      vacacionVigenteAusencia = null;
      estadoLimitePermisosMes = null;
      ultimoMesConsultadoPermisos = '';
      alternarBloques();
      await cargarAusencias();
    } finally {
      enviando = false;
      sincronizarAlertaVacacionPermiso();
    }
  });

  cargarAusencias();
});

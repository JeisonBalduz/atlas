import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import {
  crearAlertaConfirmacion,
  limpiarAlertaFormulario,
  notificarErrorFormulario,
  notificarExitoFormulario,
} from '/js/components/alerta/alerta.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { validarRangoFechas } from '/js/components/calendario/calendario.js';
import { crearListaDetalle, Modal } from '/js/components/modal/Modal.js';
import {
  crearMarkupSelectPersonalizado,
  inicializarSelectsPersonalizados,
} from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { columnasTablaAusencias } from '/js/templates/tabla_ausencias.js';
import { calcularDiasEntreFechas } from '/js/utils/calcularDiasEntreFechas.js';
import { leerMapaOpcionesSelect } from '/js/utils/domHelpers.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import {
  fechaIsoAVisual,
  formatearFecha,
  inicializarCampoFechaDobleFormato,
  inicializarRangoFechasDobleFormato,
  parsearFechaFlexible,
} from '/js/utils/formatearFecha.js';

// Calcula la fecha siguiente (`YYYY-MM-DD`) a una fecha ISO dada para establecer mínimos en calendarios de prórroga.
const sumarUnDiaIso = (fechaCruda) => {
  const iso = parsearFechaFlexible(fechaCruda)?.iso || '';
  if (!iso) return '';
  const [anio, mes, dia] = iso.split('-').map(Number);
  const fechaUtc = new Date(Date.UTC(anio, mes - 1, dia + 1));
  return fechaUtc.toISOString().slice(0, 10);
};

// Renderiza la línea de tiempo cronológica del historial de permisos/reposos con enlaces a documentos.
const renderHistorialAusencia = (historial = []) => {
  if (!Array.isArray(historial) || historial.length === 0) {
    return '<p class="text-xs text-zinc-500">Sin eventos registrados en historial.</p>';
  }

  const mapaVariantesEvento = {
    REGISTRO: 'sky',
    EXTENSION: 'yellow',
    CONVALIDACION: 'green',
    MODIFICACION: 'neutro',
  };

  const elementosHtml = historial
    .map((eventoHistorial) => {
      const tipoEvento = eventoHistorial.tipo_evento || 'REGISTRO';
      const variante = mapaVariantesEvento[tipoEvento] || 'neutro';
      const enlaceDocumento = eventoHistorial.url_documento
        ? `
          <div class="pt-1">
            <a
              href="${eventoHistorial.url_documento}"
              target="_blank"
              rel="noopener noreferrer"
              class="inline-flex items-center gap-1.5 rounded-lg border border-marca-200 bg-marca-50 px-2.5 py-1 text-xs font-semibold text-marca-800 transition-colors hover:bg-marca-100"
            >
              <i data-lucide="file-text" class="h-3.5 w-3.5" aria-hidden="true"></i>
              <span>${eventoHistorial.documento_nombre || 'Ver documento adjunto'}</span>
              <i data-lucide="external-link" class="h-3 w-3" aria-hidden="true"></i>
            </a>
          </div>`
        : '';

      return `
        <li class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-1.5">
          <div class="flex flex-wrap items-center justify-between gap-2">
            ${crearBadge(tipoEvento, variante)}
            <span class="text-[11px] font-medium text-zinc-500">${eventoHistorial.fecha_registro_visual || '—'}</span>
          </div>
          <p class="text-xs font-semibold text-zinc-900">
            ${eventoHistorial.fecha_inicio_visual || '—'} al ${eventoHistorial.fecha_fin_visual || '—'} · ${eventoHistorial.dias_ausencia ?? 0} días
          </p>
          ${eventoHistorial.observacion ? `<p class="text-xs text-zinc-600">${eventoHistorial.observacion}</p>` : ''}
          ${enlaceDocumento}
        </li>
      `;
    })
    .join('');

  return `<ul class="space-y-2 max-h-60 overflow-y-auto pr-1">${elementosHtml}</ul>`;
};

const renderDetalleAusencia = (detalle) => {
  const familiarItem = detalle.familiar
    ? [
        {
          etiqueta: 'Familiar vinculado',
          valorHtml: `${detalle.familiar.nombre_completo || 'Familiar'} (${detalle.familiar.parentesco || 'Familiar'})`,
          anchoCompleto: true,
        },
      ]
    : [];

  const historialSeccion = `
    <div class="space-y-2 pt-1">
      <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Historial y soportes documentales</p>
      ${renderHistorialAusencia(detalle.historial)}
    </div>
  `;

  if (detalle.tipo_texto === 'Permiso') {
    return `
      <div class="space-y-4">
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
        ${historialSeccion}
      </div>
    `;
  }

  const baseItems = [
    ...familiarItem,
    { etiqueta: 'Tipo de reposo', valorHtml: detalle.tipo_catalogo || 'Reposo médico' },
    { etiqueta: 'Institución emisora', valorHtml: detalle.institucion || 'No especificada' },
    { etiqueta: 'Médico tratante', valorHtml: detalle.doctor || 'No especificado' },
    { etiqueta: 'Fecha de solicitud', valorHtml: formatearFecha(detalle.fecha_solicitud) },
    { etiqueta: 'Descripción médica', valorHtml: detalle.descripcion || '—', anchoCompleto: true },
  ];

  const bloqueExtensionHtml = `
    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <p class="text-xs font-semibold uppercase tracking-wider text-zinc-700">Prórroga del reposo médico</p>
          <p class="text-xs text-zinc-500">Culminación actual: <strong>${formatearFecha(detalle.fecha_fin)}</strong></p>
        </div>
        <button
          type="button"
          id="btn-toggle-extender-reposo"
          class="inline-flex items-center gap-1.5 rounded-xl bg-zinc-900 px-3.5 py-2 text-xs font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-zinc-800 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-zinc-900 focus:ring-offset-2 cursor-pointer"
        >
          <i data-lucide="calendar-plus" class="h-3.5 w-3.5" aria-hidden="true"></i>
          <span>Extender reposo</span>
        </button>
      </div>

      <form id="form-extender-reposo" class="hidden space-y-3 pt-2 border-t border-slate-200" enctype="multipart/form-data" novalidate>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="ext-reposo-fecha-fin" class="block text-xs font-medium text-zinc-900 mb-1">Nueva fecha fin *</label>
            <div class="relative">
              <input id="ext-reposo-fecha-fin" type="text" placeholder="dd-mm-yyyy" autocomplete="off" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
              <input type="hidden" id="ext-reposo-fecha-fin-iso" name="nueva_fecha_fin" />
            </div>
          </div>
          <div>
            <label for="ext-reposo-observacion" class="block text-xs font-medium text-zinc-900 mb-1">Motivo de prórroga *</label>
            <input id="ext-reposo-observacion" name="observacion" type="text" maxlength="255" required placeholder="Ej. Extensión por orden médica" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
          </div>
        </div>
        <div>
          <label for="ext-reposo-documento-ivss" class="block text-xs font-medium text-zinc-900 mb-1">Constancia del IVSS de la prórroga *</label>
          <input id="ext-reposo-documento-ivss" name="documento_ivss" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" required class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-white text-xs text-zinc-600 file:mr-3 file:cursor-pointer file:border-0 file:border-r file:border-slate-300 file:bg-slate-50 file:px-3 file:py-2 file:text-xs file:font-medium file:text-zinc-900 hover:file:bg-slate-100" />
          <p class="mt-1 text-[11px] text-zinc-500">Obligatorio para registrar la extensión (PDF o imagen, máx. 5 MB).</p>
        </div>
        <div data-slot-cruce-extender class="hidden space-y-2"></div>
        <div class="flex justify-end">
          <button
            type="button"
            id="btn-confirmar-extension-reposo"
            class="inline-flex items-center gap-1.5 rounded-xl bg-marca px-4 py-2 text-xs font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
          >
            <i data-lucide="check" class="h-3.5 w-3.5" aria-hidden="true"></i>
            <span>Confirmar extensión</span>
          </button>
        </div>
      </form>
    </div>
  `;

  return `
    <div class="space-y-4">
      ${crearListaDetalle(baseItems)}
      ${bloqueExtensionHtml}
      ${historialSeccion}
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

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const modalDetalle = new Modal('#modal-detalle-ausencia');
  const modalAccion = new Modal('#modal-accion-ausencia');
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
    const permEl = document.getElementById('resumen-permisos-registrados');
    const repTotalEl = document.getElementById('resumen-reposos-registrados');
    const repVigEl = document.getElementById('resumen-reposos-vigentes');
    const totalTiposRep = nodoTabla?.dataset?.totalTiposReposo || '0';

    if (permEl) permEl.textContent = `${resumen.permisos_total ?? 0} permisos registrados en BD`;
    if (repTotalEl) repTotalEl.textContent = String(resumen.reposos_total ?? 0);
    if (repVigEl) repVigEl.textContent = `${resumen.reposos_vigentes_hoy ?? 0} activos hoy · ${totalTiposRep} tipos habilitados`;
  };

  const alternarBloques = () => {
    const tipo = document.querySelector('input[name="tipo_ausencia"]:checked')?.value || '1';
    const esPermiso = tipo === '1';
    bloquePermiso?.classList.toggle('hidden', !esPermiso);
    bloqueReposo?.classList.toggle('hidden', esPermiso);
  };
  document.querySelectorAll('input[name="tipo_ausencia"]').forEach((radioTipo) => radioTipo.addEventListener('change', alternarBloques));

  const actualizarDias = () => {
    const inicioIso = rangoFechas?.inicio?.obtenerIso() || '';
    const finIso = rangoFechas?.fin?.obtenerIso() || '';
    const dias = calcularDiasEntreFechas(inicioIso, finIso);
    if (inputDias) inputDias.value = dias > 0 ? String(dias) : '';
  };

  const selectEmpleadoPrincipal = document.getElementById('empleado_id');
  const checkPorFamiliar = document.getElementById('es_por_familiar');
  const contenedorFamiliar = document.getElementById('contenedor-familiar-ausencia');
  const selectFamiliar = document.getElementById('familia_id');
  const ayudaFamiliar = document.getElementById('ayuda-familiar-ausencia');

  // Carga los familiares del empleado seleccionado para vincular opcionalmente la ausencia a un familiar.
  const cargarFamiliaresEmpleado = async (empleadoId) => {
    if (!selectFamiliar) return;
    if (!empleadoId) {
      selectFamiliar.innerHTML = '<option value="">Selecciona primero un trabajador...</option>';
      selectFamiliar.disabled = true;
      return;
    }

    selectFamiliar.innerHTML = '<option value="">Cargando familiares...</option>';
    selectFamiliar.disabled = true;

    const respuesta = await Solicitud.get(`/api/ausencias/familiares-empleado/${empleadoId}`, {
      claveCancelacion: 'familiares-ausencia',
    });
    if (respuesta.aborted) return;

    const listaFamiliares = respuesta.ok && Array.isArray(respuesta.data?.data) ? respuesta.data.data : [];
    if (listaFamiliares.length === 0) {
      selectFamiliar.innerHTML = '<option value="">Sin familiares registrados para este trabajador</option>';
      if (ayudaFamiliar) {
        ayudaFamiliar.textContent = 'Este trabajador no posee familiares registrados en su expediente.';
      }
      return;
    }

    const opcionesHtml = listaFamiliares
      .map((familiar) => `<option value="${familiar.familia_id}">${familiar.etiqueta}</option>`)
      .join('');
    selectFamiliar.innerHTML = `<option value="">Seleccionar familiar...</option>${opcionesHtml}`;
    selectFamiliar.disabled = false;
    if (ayudaFamiliar) {
      ayudaFamiliar.textContent = 'El documento de soporte se archivará automáticamente en la carpeta del familiar seleccionado.';
    }
  };

  checkPorFamiliar?.addEventListener('change', () => {
    const activo = Boolean(checkPorFamiliar.checked);
    contenedorFamiliar?.classList.toggle('hidden', !activo);
    if (!activo && selectFamiliar) {
      selectFamiliar.value = '';
    }
  });

  selectEmpleadoPrincipal?.addEventListener('change', () => {
    cargarFamiliaresEmpleado(Number(selectEmpleadoPrincipal.value || 0));
  });

  const rangoFechas = inicializarRangoFechasDobleFormato(inputInicio, inputFin, {
    alCambiarRango: actualizarDias,
  });
  inputInicio?.addEventListener('change', actualizarDias);
  inputFin?.addEventListener('change', actualizarDias);

  const verDetalleAusencia = async (registro) => {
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
      contenidoHtml: renderDetalleAusencia(detalle),
      mostrarConfirmar: false,
      alConfirmar: null,
    });

    if (detalle.tipo_texto === 'Reposo' && modalDetalle.dialogo) {
      const botonToggleExtender = modalDetalle.dialogo.querySelector('#btn-toggle-extender-reposo');
      const formExtender = modalDetalle.dialogo.querySelector('#form-extender-reposo');
      const inputNuevaFechaFin = modalDetalle.dialogo.querySelector('#ext-reposo-fecha-fin');
      const inputNuevaFechaFinIso = modalDetalle.dialogo.querySelector('#ext-reposo-fecha-fin-iso');
      const botonConfirmarExtender = modalDetalle.dialogo.querySelector('#btn-confirmar-extension-reposo');
      const slotCruceExtender = modalDetalle.dialogo.querySelector('[data-slot-cruce-extender]');
      const fechaMinimaExtension = sumarUnDiaIso(detalle.fecha_fin);

      inicializarCampoFechaDobleFormato(inputNuevaFechaFin, {
        inputIso: inputNuevaFechaFinIso,
        minDate: fechaMinimaExtension || undefined,
      });

      botonToggleExtender?.addEventListener('click', () => {
        formExtender?.classList.toggle('hidden');
      });

      botonConfirmarExtender?.addEventListener('click', async () => {
        if (!formExtender) return;
        const nuevaFechaFinIso = inputNuevaFechaFinIso?.value?.trim() || '';
        const observacionExt = modalDetalle.dialogo.querySelector('#ext-reposo-observacion')?.value?.trim() || '';
        const inputArchivoIvss = modalDetalle.dialogo.querySelector('#ext-reposo-documento-ivss');
        const archivoIvss = inputArchivoIvss?.files?.[0] || null;
        const confirmarCruceExt = Boolean(modalDetalle.dialogo.querySelector('#confirmar-cruce-extender')?.checked);

        if (!nuevaFechaFinIso || nuevaFechaFinIso <= (parsearFechaFlexible(detalle.fecha_fin)?.iso || '')) {
          notificarErrorFormulario(formExtender, 'La nueva fecha fin debe ser posterior a la culminación actual del reposo.');
          return;
        }
        if (!observacionExt) {
          notificarErrorFormulario(formExtender, 'Indica el motivo o detalle médico de la extensión del reposo.');
          return;
        }
        if (!archivoIvss) {
          notificarErrorFormulario(formExtender, 'Para extender el reposo debes adjuntar la Constancia del IVSS correspondiente.');
          return;
        }
        if (archivoIvss.size > 5 * 1024 * 1024) {
          notificarErrorFormulario(formExtender, 'La Constancia del IVSS supera el tamaño máximo permitido de 5 MB.');
          return;
        }

        const datosExtension = new FormData();
        datosExtension.append('nueva_fecha_fin', nuevaFechaFinIso);
        datosExtension.append('observacion', observacionExt);
        datosExtension.append('documento_ivss', archivoIvss);
        if (confirmarCruceExt) {
          datosExtension.append('confirmar_interrupcion_vacaciones', '1');
        }

        botonConfirmarExtender.disabled = true;
        try {
          const respuestaExt = await Solicitud.post(`/api/ausencias/extender/${detalle.ausencia_id}`, datosExtension);

          if (respuestaExt.status === 409 && respuestaExt.data?.requiere_confirmacion && slotCruceExtender) {
            slotCruceExtender.innerHTML = `
              ${construirHtmlConfirmacionCruceVacaciones(detalle.nombre_completo || 'El trabajador', respuestaExt.data.vacaciones_afectadas || [])}
              <label class="flex items-start gap-2.5 rounded-xl border border-yellow-200 bg-yellow-50 p-3 text-xs font-medium text-yellow-800 cursor-pointer">
                <input id="confirmar-cruce-extender" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500" />
                <span>Confirmo suspender las vacaciones activas afectadas, devolver los días no disfrutados y extender este reposo médico.</span>
              </label>
            `;
            slotCruceExtender.classList.remove('hidden');
            window.lucide?.createIcons();
            notificarErrorFormulario(formExtender, 'Confirma la interrupción de vacaciones activas antes de aplicar la extensión.');
            return;
          }

          if (!respuestaExt.ok || !respuestaExt.data?.ok) {
            notificarErrorFormulario(formExtender, respuestaExt.message || 'No se pudo extender el reposo médico.');
            return;
          }

          notificarExitoFormulario(formExtender, respuestaExt.data.message || 'Reposo médico extendido correctamente.');
          await cargarAusencias();
          await verDetalleAusencia({
            ...registro,
            fecha_fin: nuevaFechaFinIso,
            dias_ausencia: respuestaExt.data?.data?.dias_ausencia ?? registro.dias_ausencia,
          });
        } finally {
          botonConfirmarExtender.disabled = false;
        }
      });
    }
  };

  const abrirModalEditarAusencia = async (registro) => {
    const res = await Solicitud.get(`/api/ausencias/${registro.ausencia_id}`, {
      claveCancelacion: 'ausencia-editar',
    });
    if (res.aborted) return;
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo cargar la ausencia para editar.');
      return;
    }

    const detalle = res.data.data;
    modalAccion.abrir({
      titulo: `Editar ${detalle.tipo_texto} · ${detalle.nombre_completo}`,
      subtitulo: `Cédula ${detalle.cedula}`,
      contenidoNodo: construirNodoEditarAusencia(detalle, permisosMapa, repososMapa),
      mostrarConfirmar: true,
      textoConfirmar: 'Guardar cambios',
      varianteConfirmar: 'marca',
      alAbrir: (dlg) => {
        const editIni = dlg.querySelector('#edit-aus-inicio');
        const editFin = dlg.querySelector('#edit-aus-fin');
        const editDias = dlg.querySelector('#edit-aus-dias');
        inicializarRangoFechasDobleFormato(editIni, editFin, {
          alCambiarRango: (ini, fn) => {
            if (editDias) editDias.value = String(calcularDiasEntreFechas(ini, fn));
          },
        });
      },
      alConfirmar: async (dlg) => {
        const form = dlg.querySelector('#form-editar-ausencia');
        const inicio = form?.elements?.fecha_inicio?.value || '';
        const fin = form?.elements?.fecha_fin?.value || '';
        const dias = calcularDiasEntreFechas(inicio, fin);

        if (!validarRangoFechas(inicio, fin) || dias <= 0) {
          notificarErrorFormulario(form, 'La fecha fin debe ser mayor o igual a la fecha de inicio.');
          return false;
        }

        const payload = {
          fecha_inicio: inicio,
          fecha_fin: fin,
          dias_ausencia: dias,
          tppermiso_id: form?.elements?.tppermiso_id?.value || null,
          motivo: form?.elements?.motivo?.value?.trim() || '',
          remunerable: Boolean(form?.elements?.remunerable?.checked),
          tpreposo_id: form?.elements?.tpreposo_id?.value || null,
          doctor: form?.elements?.doctor?.value?.trim() || '',
          descripcion: form?.elements?.descripcion?.value?.trim() || '',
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

          bloqueConfirmacion.innerHTML = `
            ${construirHtmlConfirmacionCruceVacaciones(detalle.nombre_completo || 'El trabajador', resUpd.data.vacaciones_afectadas || [])}
            <label class="flex items-start gap-2.5 rounded-xl border border-yellow-200 bg-yellow-50 p-3 text-xs font-medium text-yellow-800 cursor-pointer">
              <input id="confirmar-cruce-editar" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500" />
              <span>Confirmo suspender las vacaciones activas afectadas, devolver los días no disfrutados y guardar este reposo médico.</span>
            </label>
          `;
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
        varianteConfirmar: 'marca',
        alConfirmar: () => {
          fueConfirmado = true;
          resolver(true);
          return true;
        },
      });
    });

  const tabla = new GestorDataTable('#tabla-ausencias', {
    datos: [],
    ordenInicial: [[3, 'desc']],
    columnas: columnasTablaAusencias(),
    alAccionar: (accion, registro) => {
      if (accion === 'mostrar') return verDetalleAusencia(registro);
      if (accion === 'editar') return abrirModalEditarAusencia(registro);
    },
  });

  const cargarAusencias = async () => {
    const res = await Solicitud.get('/api/ausencias', {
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
    if (filtroTipoActual !== 'todos') {
      tabla.filtrarColumna(2, filtroTipoActual);
    }
  };

  const botonesFiltro = document.querySelectorAll('.btn-filtro-ausencia');
  botonesFiltro.forEach((boton) => {
    boton.addEventListener('click', () => {
      const filtros = leerFiltros({ tipoAusencia: boton });
      filtroTipoActual = filtros.tipo_ausencia || 'todos';
      botonesFiltro.forEach((btn) => {
        const activo = btn === boton;
        btn.classList.toggle('bg-marca', activo);
        btn.classList.toggle('text-white', activo);
        btn.classList.toggle('text-zinc-500', !activo);
      });
      tabla.filtrarColumna(2, filtroTipoActual);
    });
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

      if (!archivoIvss) {
        notificarErrorFormulario(
          formulario,
          'Para registrar un reposo médico es obligatorio adjuntar la Constancia de Reposo Médico IVSS / MPPS.'
        );
        return;
      }

      if (archivoIvss.size > limiteBytes) {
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
      datosFormulario.append('documento_ivss', archivoIvss);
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
      alternarBloques();
      await cargarAusencias();
    } finally {
      enviando = false;
      if (btnSubmit) btnSubmit.disabled = false;
    }
  });

  cargarAusencias();
});

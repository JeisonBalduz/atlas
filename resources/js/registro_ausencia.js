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
  obtenerFechaHoyLocalIso,
  parsearFechaFlexible,
} from '/js/utils/formatearFecha.js';

const renderDetalleAusencia = (detalle, institucionesMapa = {}) => {
  if (detalle.tipo_texto === 'Permiso') {
    return crearListaDetalle([
      { etiqueta: 'Tipo de permiso', valorHtml: detalle.tipo_catalogo || 'Permiso administrativo' },
      {
        etiqueta: 'Remunerable',
        valorHtml: crearBadge(detalle.remunerable ? 'Sí' : 'No', detalle.remunerable ? 'green' : 'red'),
      },
      { etiqueta: 'Departamento', valorHtml: detalle.departamento || '—' },
      { etiqueta: 'Fecha de solicitud', valorHtml: formatearFecha(detalle.fecha_solicitud) },
      { etiqueta: 'Motivo', valorHtml: detalle.motivo || '—', anchoCompleto: true },
    ]);
  }

  const baseItems = [
    { etiqueta: 'Tipo de reposo', valorHtml: detalle.tipo_catalogo || 'Reposo médico' },
    { etiqueta: 'Institución emisora', valorHtml: detalle.institucion || 'No especificada' },
    { etiqueta: 'Médico tratante', valorHtml: detalle.doctor || 'No especificado' },
    { etiqueta: 'Fecha de solicitud', valorHtml: formatearFecha(detalle.fecha_solicitud) },
    { etiqueta: 'Descripción médica', valorHtml: detalle.descripcion || '—', anchoCompleto: true },
  ];

  const validado = detalle.reposo_validado;
  if (validado) {
    baseItems.push({
      etiqueta: 'Validación IVSS / Aseguradora',
      valorHtml: `${crearBadge('Validado', 'green')} · Código ${validado.codigo || '—'}`,
      subvalorHtml: `${validado.institucion_emisora || ''} · Expedido ${formatearFecha(validado.fecha_expide)} · Médico ${validado.medico || '—'}`,
      anchoCompleto: true,
    });
    return crearListaDetalle(baseItems);
  }

  if (!detalle.dtreposo_id) {
    return crearListaDetalle(baseItems);
  }

  const hoy = obtenerFechaHoyLocalIso();
  const selectInstHtml = crearMarkupSelectPersonalizado({
    id: 'val-reposo-institucion',
    nombre: 'tpinstitucion_emisora_id',
    etiqueta: 'Institución convalidadora',
    opciones: institucionesMapa,
    placeholder: 'Seleccionar institución...',
    requerido: true,
  });

  return `
    <div class="space-y-4">
      ${crearListaDetalle(baseItems)}
      <form id="form-validar-reposo" class="rounded-2xl border border-yellow-200 bg-yellow-50 p-4 space-y-3" novalidate>
        <p class="text-xs font-semibold uppercase tracking-wider text-yellow-900">Convalidar reposo médico IVSS</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>${selectInstHtml}</div>
          <div>
            <label for="val-reposo-codigo" class="block text-sm font-medium text-zinc-900 mb-1.5">Código de reposo *</label>
            <input id="val-reposo-codigo" name="codigo" type="text" maxlength="50" required placeholder="Ej. IVSS-2026-01" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
          </div>
          <div>
            <label for="val-reposo-aseg" class="block text-sm font-medium text-zinc-900 mb-1.5">N.° Aseguradora *</label>
            <input id="val-reposo-aseg" name="num_aseguradora" type="number" min="1" required placeholder="Ej. 10452" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
          </div>
          <div>
            <label for="val-reposo-clave" class="block text-sm font-medium text-zinc-900 mb-1.5">Clave *</label>
            <input id="val-reposo-clave" name="clave" type="number" min="1" required placeholder="Ej. 8812" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
          </div>
          <div>
            <label for="val-reposo-fecha" class="block text-sm font-medium text-zinc-900 mb-1.5">Fecha expedición *</label>
            <div class="relative">
              <input id="val-reposo-fecha" type="text" value="${fechaIsoAVisual(hoy)}" placeholder="dd-mm-yyyy" autocomplete="off" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
              <input type="hidden" id="val-reposo-fecha-iso" name="fecha_expide" value="${hoy}" />
            </div>
          </div>
          <div>
            <label for="val-reposo-medico" class="block text-sm font-medium text-zinc-900 mb-1.5">Médico aval *</label>
            <input id="val-reposo-medico" name="medico" type="text" maxlength="100" value="${detalle.doctor || ''}" required placeholder="Nombre del médico" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none focus:border-black" />
          </div>
        </div>
      </form>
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

// Clona <template id="tpl-form-reanudar-ausencia"> y carga alerta informativa y fecha límite.
const construirNodoReanudarAusencia = (registro) => {
  const tpl = document.getElementById('tpl-form-reanudar-ausencia');
  const frag = tpl.content.cloneNode(true);
  const inicioIso = parsearFechaFlexible(registro.fecha_inicio)?.iso || '';

  const slotAlerta = frag.querySelector('[data-slot-alerta-reanudar]');
  if (slotAlerta) {
    slotAlerta.innerHTML = crearAlertaConfirmacion({
      variante: 'green',
      icono: 'rotate-ccw',
      mensajeHtml: `Usa esta opción si <strong>${registro.nombre_completo}</strong> retomó labores antes del <strong>${formatearFecha(registro.fecha_fin)}</strong> o no llegó a tomar la ausencia. Los días restantes serán devueltos.`,
    });
  }

  const inpRean = frag.querySelector('#reanudar-fecha');
  const inpReanIso = frag.querySelector('#reanudar-fecha-iso');
  const txtAyuda = frag.querySelector('[data-reanudar-ayuda]');

  if (inpRean) inpRean.value = fechaIsoAVisual(inicioIso);
  if (inpReanIso) inpReanIso.value = inicioIso;
  if (txtAyuda) {
    txtAyuda.textContent = `Si seleccionas la misma fecha de inicio, ${formatearFecha(registro.fecha_inicio)}, se devolverán los ${registro.dias_ausencia} días.`;
  }

  return frag;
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

  const institucionesMapa = leerMapaOpcionesSelect('tipo_institucion_emisora_id');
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
    const puedeConvalidar = detalle.tipo_texto === 'Reposo' && detalle.dtreposo_id && !detalle.reposo_validado;

    modalDetalle.abrir({
      titulo: `${detalle.tipo_texto} · ${detalle.nombre_completo}`,
      subtitulo: `${formatearFecha(detalle.fecha_inicio)} al ${formatearFecha(detalle.fecha_fin)} · ${detalle.dias_ausencia} días`,
      contenidoHtml: renderDetalleAusencia(detalle, institucionesMapa),
      mostrarConfirmar: Boolean(puedeConvalidar),
      textoConfirmar: 'Guardar convalidación',
      varianteConfirmar: 'marca',
      alConfirmar: puedeConvalidar
        ? async (dlg) => {
            const formVal = dlg.querySelector('#form-validar-reposo');
            const payloadVal = {
              tpinstitucion_emisora_id: Number(formVal?.elements?.tpinstitucion_emisora_id?.value || 0),
              codigo: formVal?.elements?.codigo?.value?.trim() || '',
              num_aseguradora: Number(formVal?.elements?.num_aseguradora?.value || 0),
              clave: Number(formVal?.elements?.clave?.value || 0),
              fecha_expide: formVal?.elements?.fecha_expide?.value || '',
              medico: formVal?.elements?.medico?.value?.trim() || '',
            };

            if (!payloadVal.tpinstitucion_emisora_id || !payloadVal.codigo || !payloadVal.num_aseguradora || !payloadVal.clave || !payloadVal.medico) {
              notificarErrorFormulario(formVal, 'Completa todos los datos de convalidación del reposo.');
              return false;
            }

            const resVal = await Solicitud.post(`/api/ausencias/reposos/validar/${detalle.dtreposo_id}`, payloadVal);
            if (!resVal.ok || !resVal.data?.ok) {
              notificarErrorFormulario(formVal, resVal.message || 'No se pudo convalidar el reposo médico.');
              return false;
            }

            notificarExitoFormulario(formVal, resVal.data.message || 'Reposo médico convalidado.');
            await cargarAusencias();
            return true;
          }
        : null,
    });

    if (puedeConvalidar && modalDetalle.dialogo) {
      const inputExpide = modalDetalle.dialogo.querySelector('#val-reposo-fecha');
      inicializarCampoFechaDobleFormato(inputExpide);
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
        };

        const resUpd = await Solicitud.put(`/api/ausencias/${registro.ausencia_id}`, payload);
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

  const abrirModalReanudarAusencia = (registro) => {
    modalAccion.abrir({
      titulo: `Reanudar labores · ${registro.nombre_completo}`,
      subtitulo: `${registro.tipo_texto} · ${formatearFecha(registro.fecha_inicio)} al ${formatearFecha(registro.fecha_fin)}`,
      contenidoNodo: construirNodoReanudarAusencia(registro),
      mostrarConfirmar: true,
      textoConfirmar: 'Reanudar y devolver días',
      varianteConfirmar: 'green',
      alAbrir: (dlg) => {
        const inputRean = dlg.querySelector('#reanudar-fecha');
        inicializarCampoFechaDobleFormato(inputRean, {
          minDate: registro.fecha_inicio || undefined,
          maxDate: registro.fecha_fin || undefined,
        });
      },
      alConfirmar: async (dlg) => {
        const form = dlg.querySelector('#form-reanudar-ausencia');
        const fechaReincorp = form?.elements?.fecha_reincorporacion?.value || '';

        if (!fechaReincorp) {
          notificarErrorFormulario(form, 'Indica la fecha efectiva de reincorporación.');
          return false;
        }

        const resRean = await Solicitud.post(`/api/ausencias/reanudar/${registro.ausencia_id}`, {
          fecha_reincorporacion: fechaReincorp,
        });

        if (!resRean.ok || !resRean.data?.ok) {
          notificarErrorFormulario(form, resRean.message || 'No se pudo procesar la reanudación.');
          return false;
        }

        notificarExitoFormulario(form, resRean.data.message || 'Ausencia reanudada correctamente.');
        await cargarAusencias();
        return true;
      },
    });
  };

  const tabla = new GestorDataTable('#tabla-ausencias', {
    datos: [],
    ordenInicial: [[4, 'desc']],
    columnas: columnasTablaAusencias(),
    alAccionar: (accion, registro) => {
      if (accion === 'mostrar') return verDetalleAusencia(registro);
      if (accion === 'editar') return abrirModalEditarAusencia(registro);
      if (accion === 'reanudar') return abrirModalReanudarAusencia(registro);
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
    const inicio = rangoFechas?.inicio?.obtenerIso() || '';
    const fin = rangoFechas?.fin?.obtenerIso() || '';
    const dias = calcularDiasEntreFechas(inicio, fin);

    if (!empleadoId) {
      notificarErrorFormulario(formulario, 'Selecciona el trabajador para registrar la ausencia.');
      return;
    }

    if (!validarRangoFechas(inicio, fin) || dias <= 0) {
      notificarErrorFormulario(formulario, 'La fecha fin debe ser mayor o igual a la fecha de inicio.');
      return;
    }

    const payload = {
      tipo_ausencia: tipo,
      empleado_id: empleadoId,
      fecha_inicio: inicio,
      fecha_fin: fin,
      dias_ausencia: dias,
    };

    if (tipo === 1) {
      payload.tppermiso_id = Number(document.getElementById('tppermiso_id')?.value || 0);
      payload.motivo = document.getElementById('motivo')?.value.trim() || '';
      payload.remunerable = Boolean(document.getElementById('remunerable')?.checked);

      if (!payload.tppermiso_id || !payload.motivo) {
        notificarErrorFormulario(formulario, 'Selecciona el tipo de permiso e indica el motivo.');
        return;
      }
    } else {
      payload.tpreposo_id = Number(document.getElementById('tpreposo_id')?.value || 0);
      payload.tipo_institucion_emisora_id = Number(document.getElementById('tipo_institucion_emisora_id')?.value || 0);
      payload.doctor = document.getElementById('doctor')?.value.trim() || '';
      payload.descripcion = document.getElementById('descripcion')?.value.trim() || '';

      if (!payload.tpreposo_id || !payload.descripcion) {
        notificarErrorFormulario(formulario, 'Selecciona el tipo de reposo e indica la descripción médica.');
        return;
      }
    }

    enviando = true;
    const btnSubmit = formulario.querySelector('button[type="submit"]');
    if (btnSubmit) btnSubmit.disabled = true;

    try {
      const res = await Solicitud.post('/api/ausencias', payload);
      if (!res.ok || !res.data?.ok) {
        notificarErrorFormulario(formulario, res.message || 'No se pudo registrar la ausencia justificada.');
        return;
      }

      notificarExitoFormulario(formulario, res.data.message || 'Ausencia justificada registrada correctamente.');
      formulario.reset();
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

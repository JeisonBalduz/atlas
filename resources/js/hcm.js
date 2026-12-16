import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import {
  limpiarAlertaFormulario,
  notificarErrorFormulario,
  notificarExitoFormulario,
} from '/js/components/alerta/alerta.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { inicializarDropdownsAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { Modal } from '/js/components/modal/Modal.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import {
  columnasTablaHcm,
  renderBadgeEstatusHcm,
  renderModalFamiliaresHcm,
  renderModalHistorialHcm,
} from '/js/templates/tabla_hcm.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { escaparHtml } from '/js/utils/html.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

/**
 * Actualiza las 4 cards superiores de métricas HCM con animación suave.
 *
 * @param {{ incorporados?: number, pendientes_incorporacion?: number, pendientes_exclusion?: number, excluidos?: number }} resumen
 */
const actualizarCardsResumenHcm = (resumen) => {
  if (!resumen) return;
  animarValorMetrica('#resumen-hcm-incorporados', resumen.incorporados ?? 0);
  animarValorMetrica('#resumen-hcm-pend-inc', resumen.pendientes_incorporacion ?? 0);
  animarValorMetrica('#resumen-hcm-pend-exc', resumen.pendientes_exclusion ?? 0);
  animarValorMetrica('#resumen-hcm-excluidos', resumen.excluidos ?? 0);
};

const ETIQUETAS_DOC_EXCLUSION = {
  DIVORCIO: { visible: true, texto: 'Acta de Divorcio' },
  DISOLUCION_UNION_ESTABLE: { visible: true, texto: 'Documento de Disolución de Unión Estable de Hecho' },
  JUBILACION: { visible: true, texto: 'Resolución o Constancia de Jubilación' },
  FAMILIAR: { visible: false, texto: '' },
  OTRO: { visible: false, texto: '' },
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();
  inicializarDropdownsAcciones();

  const formularioLote = document.getElementById('formulario-hcm-lote');
  const selectEmpleadoLote = document.getElementById('hcm_empleado_id');
  const bloqueLote = document.getElementById('hcm-bloque-lote');
  const badgeContadorLote = document.getElementById('hcm-badge-contador-lote');
  const chkTitular = document.getElementById('hcm_incluir_titular');
  const nodoTitularNombre = document.getElementById('hcm-titular-nombre');
  const nodoTitularDetalle = document.getElementById('hcm-titular-detalle');
  const nodoTitularBadgeEstado = document.getElementById('hcm-titular-badge-estado');
  const listaFamiliaresLote = document.getElementById('hcm-lista-familiares-lote');
  const btnMarcarTodosFam = document.getElementById('btn-hcm-seleccionar-todos-fam');
  const btnRegistrarLote = document.getElementById('btn-registrar-hcm-lote');
  const inputDocSoporte = document.getElementById('hcm_documento_soporte');
  const inputObservaciones = document.getElementById('hcm_observaciones');
  const contenedorRecaudos = document.getElementById('hcm-contenedor-documentos-dinamicos');
  const listaRecaudosDinamicos = document.getElementById('hcm-lista-recaudos-dinamicos');

  const filtroEmpleado = document.getElementById('filtro-hcm-empleado');
  const filtroParentesco = document.getElementById('filtro-hcm-parentesco');
  const filtroEstatus = document.getElementById('filtro-hcm-estatus');

  const modalFamiliares = new Modal('#modal-hcm-familiares');
  const modalCaracas = new Modal('#modal-hcm-caracas');
  const modalHistorial = new Modal('#modal-hcm-historial');
  const modalExclusion = new Modal('#modal-hcm-exclusion');

  const formCaracas = document.getElementById('form-hcm-caracas');
  const selectCaracasRegistro = document.getElementById('caracas_dthcm_id');
  const nodoCaracasResumen = document.getElementById('caracas-resumen-transicion');
  const wrapCaracasLote = document.getElementById('caracas-wrap-lote');
  const chkCaracasLote = document.getElementById('caracas_aplicar_lote');
  const inputCaracasDoc = document.getElementById('caracas_documento');
  const inputCaracasObs = document.getElementById('caracas_observaciones');

  const formExclusion = document.getElementById('form-hcm-exclusion');
  const inputExclusionId = document.getElementById('exclusion_dthcm_id');
  const nodoExclusionInfo = document.getElementById('exclusion-info-persona');
  const selectExclusionMotivo = document.getElementById('exclusion_motivo');
  const wrapExclusionDoc = document.getElementById('exclusion-wrap-doc-respaldo');
  const labelExclusionDoc = document.getElementById('exclusion-label-doc-respaldo');
  const inputExclusionDocRespaldo = document.getElementById('exclusion_doc_respaldo');
  const inputExclusionTexto = document.getElementById('exclusion_exposicion_texto');
  const inputExclusionDocExp = document.getElementById('exclusion_doc_exposicion');

  /** @type {{ titular: Object|null, familiares: Array<Object> } | null} */
  let fichaLoteActual = null;
  /** @type {Array<Object>} */
  let registrosPendientesCaracasActual = [];

  /**
   * Fase 6: Renderiza dinámicamente los recaudos de los integrantes seleccionados,
   * mostrando check verde si ya existen en Expediente o input de carga si faltan.
   */
  const renderizarRecaudosDinamicosLote = () => {
    if (!contenedorRecaudos || !listaRecaudosDinamicos || !fichaLoteActual) return;

    const recaudosMapa = new Map();

    if (chkTitular && !chkTitular.disabled && chkTitular.checked && fichaLoteActual.titular) {
      (fichaLoteActual.titular.recaudos || []).forEach((rec) => {
        recaudosMapa.set(rec.clave, { ...rec, propietario: fichaLoteActual.titular.nombre_completo });
      });
    }

    const famIdsSeleccionados = new Set(
      Array.from(document.querySelectorAll('.chk-hcm-familiar-lote:checked:not(:disabled)')).map((c) => Number(c.value)),
    );

    (fichaLoteActual.familiares || []).forEach((fam) => {
      if (!famIdsSeleccionados.has(Number(fam.familia_id))) return;
      (fam.recaudos || []).forEach((rec) => {
        if (!recaudosMapa.has(rec.clave)) {
          recaudosMapa.set(rec.clave, {
            ...rec,
            propietario: rec.para_titular ? fichaLoteActual.titular?.nombre_completo : fam.nombre_completo,
          });
        }
      });
    });

    const lista = Array.from(recaudosMapa.values());
    if (lista.length === 0) {
      contenedorRecaudos.classList.add('hidden');
      listaRecaudosDinamicos.innerHTML = '';
      return;
    }

    contenedorRecaudos.classList.remove('hidden');
    listaRecaudosDinamicos.innerHTML = lista
      .map((rec) => {
        if (rec.cargado) {
          return `
            <div class="flex items-center justify-between gap-2 rounded-xl border border-green-200 bg-green-50/70 px-3 py-2">
              <div class="min-w-0">
                <p class="text-xs font-semibold text-zinc-900">${escaparHtml(rec.etiqueta)}</p>
                <p class="text-[11px] text-zinc-500 truncate">${escaparHtml(rec.propietario || '')} · ${escaparHtml(rec.nombre_archivo || 'Cargado en Expediente')}</p>
              </div>
              <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-green-600 px-2.5 py-0.5 text-[11px] font-semibold text-white">
                <i data-lucide="check" class="h-3 w-3" aria-hidden="true"></i>
                Verificado
              </span>
            </div>
          `;
        }

        return `
          <div class="rounded-xl border border-yellow-300 bg-white p-3 space-y-2">
            <div class="flex items-center justify-between gap-2">
              <div>
                <p class="text-xs font-semibold text-zinc-900">${escaparHtml(rec.etiqueta)}</p>
                <p class="text-[11px] text-zinc-500">Faltante para: ${escaparHtml(rec.propietario || '')}</p>
              </div>
              <span class="inline-flex shrink-0 items-center rounded-full bg-yellow-600 px-2 py-0.5 text-[11px] font-semibold text-white">Requerido</span>
            </div>
            <input
              type="file"
              data-recaudo-clave="${escaparHtml(rec.clave)}"
              accept=".pdf,.jpg,.jpeg,.png,.webp"
              class="input-hcm-recaudo-faltante block w-full rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[11px] text-zinc-700 file:mr-2 file:rounded-md file:border-0 file:bg-marca file:px-2.5 file:py-1 file:text-[11px] file:font-semibold file:text-white cursor-pointer"
            >
          </div>
        `;
      })
      .join('');

    window.lucide?.createIcons({ root: contenedorRecaudos });
  };

  const actualizarContadorLote = () => {
    const titularMarcado = chkTitular && !chkTitular.disabled && chkTitular.checked ? 1 : 0;
    const famMarcados = document.querySelectorAll('.chk-hcm-familiar-lote:checked:not(:disabled)').length;
    const total = titularMarcado + famMarcados;
    if (badgeContadorLote) {
      badgeContadorLote.textContent = `${total} ${total === 1 ? 'seleccionado' : 'seleccionados'}`;
    }
    renderizarRecaudosDinamicosLote();
  };

  /**
   * Carga el titular y los familiares registrados con evaluación de reglas y documentos previos.
   */
  const cargarFamiliaresParaLote = async () => {
    const empleadoId = Number(selectEmpleadoLote?.value || 0);
    if (!empleadoId) {
      fichaLoteActual = null;
      bloqueLote?.classList.add('hidden');
      contenedorRecaudos?.classList.add('hidden');
      if (listaFamiliaresLote) listaFamiliaresLote.innerHTML = '';
      actualizarContadorLote();
      return;
    }

    bloqueLote?.classList.remove('hidden');
    if (listaFamiliaresLote) {
      listaFamiliaresLote.innerHTML = '<p class="text-xs text-zinc-500 text-center py-3">Consultando familiares y recaudos en Expediente...</p>';
    }

    const res = await Solicitud.get(`/api/hcm/empleado/${empleadoId}/familiares`, {
      claveCancelacion: 'hcm-familiares-lote',
    });
    if (res.aborted) return;

    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron consultar los familiares del trabajador.');
      return;
    }

    fichaLoteActual = res.data.data || null;
    const { titular, familiares = [] } = fichaLoteActual || {};

    if (titular) {
      if (nodoTitularNombre) nodoTitularNombre.textContent = titular.nombre_completo || 'Trabajador';
      if (nodoTitularDetalle) {
        nodoTitularDetalle.textContent = `Titular · ${titular.cedula || ''}${titular.estado_civil ? ' · ' + titular.estado_civil : ''}${titular.es_jubilado ? ' · Jubilado' : ''}`;
      }
      const titularBloqueado = Boolean(titular.hcm_estatus);
      if (chkTitular) {
        chkTitular.disabled = titularBloqueado;
        chkTitular.checked = !titularBloqueado;
      }
      if (nodoTitularBadgeEstado) {
        nodoTitularBadgeEstado.innerHTML = titularBloqueado ? renderBadgeEstatusHcm(titular.hcm_estatus) : '';
      }
    }

    if (listaFamiliaresLote) {
      if (!Array.isArray(familiares) || familiares.length === 0) {
        listaFamiliaresLote.innerHTML =
          '<p class="rounded-xl border border-dashed border-slate-300 bg-white px-3 py-3 text-center text-xs text-zinc-500">Este trabajador no tiene familiares registrados aún.</p>';
      } else {
        listaFamiliaresLote.innerHTML = familiares
          .map((fam) => {
            const bloqueadoHcm = Boolean(fam.hcm_estatus);
            const bloqueadoRegla = Boolean(fam.bloqueado_regla);
            const bloqueado = bloqueadoHcm || bloqueadoRegla;
            const edadTxt = fam.edad !== null && fam.edad !== undefined ? ` · ${fam.edad} años` : '';
            const badgeDerecha = bloqueadoHcm
              ? renderBadgeEstatusHcm(fam.hcm_estatus)
              : bloqueadoRegla
                ? crearBadge('No elegible', 'red')
                : crearBadge(fam.parentesco || 'Familiar', 'marca');

            return `
              <label class="flex items-start gap-3 rounded-xl border ${bloqueadoRegla ? 'border-red-200 bg-red-50/40' : 'border-slate-200 bg-white'} p-3 ${bloqueado ? 'opacity-70 cursor-not-allowed' : 'cursor-pointer hover:border-marca-300'} transition-colors">
                <input
                  type="checkbox"
                  name="familiares_ids[]"
                  value="${Number(fam.familia_id)}"
                  class="chk-hcm-familiar-lote mt-0.5 h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500 ${bloqueado ? 'cursor-not-allowed' : 'cursor-pointer'}"
                  ${bloqueado ? 'disabled' : ''}
                >
                <div class="min-w-0 flex-1">
                  <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-semibold text-zinc-900">${escaparHtml(fam.nombre_completo || 'Familiar')}</span>
                    ${badgeDerecha}
                  </div>
                  <p class="mt-0.5 text-[11px] text-zinc-500">${escaparHtml(fam.parentesco || '')}${escaparHtml(edadTxt)}${fam.cedula ? ' · ' + escaparHtml(fam.cedula) : ''}</p>
                  ${bloqueadoRegla && fam.motivo_bloqueo ? `<p class="mt-1 text-[11px] font-medium text-red-700">${escaparHtml(fam.motivo_bloqueo)}</p>` : ''}
                </div>
              </label>
            `;
          })
          .join('');
      }
    }

    actualizarContadorLote();
  };

  selectEmpleadoLote?.addEventListener('change', cargarFamiliaresParaLote);
  chkTitular?.addEventListener('change', actualizarContadorLote);
  listaFamiliaresLote?.addEventListener('change', actualizarContadorLote);

  btnMarcarTodosFam?.addEventListener('click', () => {
    const disponibles = Array.from(document.querySelectorAll('.chk-hcm-familiar-lote:not(:disabled)'));
    const marcar = disponibles.some((chk) => !chk.checked);
    disponibles.forEach((chk) => {
      chk.checked = marcar;
    });
    actualizarContadorLote();
  });

  // Fase 2 + Fase 6: Registro por lote con validación documental y sincronización Expediente
  formularioLote?.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    limpiarAlertaFormulario(formularioLote);

    const empleadoId = Number(selectEmpleadoLote?.value || 0);
    if (!empleadoId) {
      notificarErrorFormulario(formularioLote, 'Debes seleccionar un trabajador titular para registrar el lote HCM.');
      return;
    }

    const incluirTitular = Boolean(chkTitular && !chkTitular.disabled && chkTitular.checked);
    const familiaresIds = Array.from(document.querySelectorAll('.chk-hcm-familiar-lote:checked:not(:disabled)'))
      .map((chk) => Number(chk.value))
      .filter((id) => id > 0);

    if (!incluirTitular && familiaresIds.length === 0) {
      notificarErrorFormulario(
        formularioLote,
        'Marca al titular y/o al menos un familiar elegible para incorporar al HCM.',
      );
      return;
    }

    const formData = new FormData();
    formData.append('empleado_id', String(empleadoId));
    formData.append('incluir_titular', incluirTitular ? '1' : '0');
    familiaresIds.forEach((id) => formData.append('familiares_ids[]', String(id)));

    const obs = (inputObservaciones?.value || '').trim();
    if (obs) formData.append('observaciones', obs);

    const archivo = inputDocSoporte?.files?.[0];
    if (archivo) {
      formData.append('documento_soporte', archivo);
    }

    // Adjuntar recaudos obligatorios faltantes (Fase 6)
    document.querySelectorAll('.input-hcm-recaudo-faltante').forEach((inputRec) => {
      const clave = inputRec.dataset.recaudoClave;
      const arch = inputRec.files?.[0];
      if (clave && arch) {
        formData.append(`recaudo_${clave}`, arch);
      }
    });

    const textoOriginal = btnRegistrarLote?.textContent?.trim() || 'Registrar Solicitud HCM';
    if (btnRegistrarLote) {
      btnRegistrarLote.disabled = true;
      btnRegistrarLote.textContent = 'Registrando lote...';
    }

    try {
      const res = await Solicitud.post('/api/hcm', formData);
      if (!res.ok || !res.data?.ok) {
        notificarErrorFormulario(
          formularioLote,
          res.data?.message || res.message || 'No se pudo registrar la solicitud HCM.',
        );
        return;
      }

      notificarExitoFormulario(
        formularioLote,
        res.data.message || 'Solicitud de incorporación HCM registrada correctamente.',
      );
      if (inputObservaciones) inputObservaciones.value = '';
      if (inputDocSoporte) inputDocSoporte.value = '';

      await Promise.all([cargarTablaHcm(), cargarFamiliaresParaLote()]);
    } finally {
      if (btnRegistrarLote) {
        btnRegistrarLote.disabled = false;
        btnRegistrarLote.textContent = textoOriginal;
      }
    }
  });

  // --- Fase 3: Modal de Confirmación de Caracas ---
  const actualizarResumenCaracas = () => {
    const idSel = Number(selectCaracasRegistro?.value || 0);
    const item = registrosPendientesCaracasActual.find((r) => Number(r.dthcm_id) === idSel);
    if (!item || !nodoCaracasResumen) return;

    const esPendInc = item.estatus === 'PENDIENTE_INCORPORACION';
    const destino = esPendInc ? 'INCORPORADO' : 'EXCLUIDO';
    nodoCaracasResumen.innerHTML = `
      <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="font-semibold text-zinc-900">Transición a confirmar:</span>
        <span class="inline-flex items-center gap-1.5">
          ${renderBadgeEstatusHcm(item.estatus)}
          <span class="text-zinc-400">→</span>
          ${renderBadgeEstatusHcm(destino)}
        </span>
      </div>
    `;

    const mismosEnLote = item.lote_codigo
      ? registrosPendientesCaracasActual.filter(
          (r) => r.lote_codigo === item.lote_codigo && r.estatus === item.estatus,
        ).length
      : 0;

    if (wrapCaracasLote) {
      wrapCaracasLote.classList.toggle('hidden', mismosEnLote <= 1);
    }
  };

  selectCaracasRegistro?.addEventListener('change', actualizarResumenCaracas);

  const abrirModalCaracas = (registro) => {
    const pendientes = (registro.todos_registros || []).filter(
      (r) => r.estatus === 'PENDIENTE_INCORPORACION' || r.estatus === 'PENDIENTE_EXCLUSION',
    );
    if (pendientes.length === 0) {
      mostrarToast('info', 'Este trabajador y sus familiares no tienen trámites pendientes de confirmación de Caracas.');
      return;
    }

    registrosPendientesCaracasActual = pendientes;
    if (selectCaracasRegistro) {
      selectCaracasRegistro.innerHTML = pendientes
        .map(
          (p) =>
            `<option value="${Number(p.dthcm_id)}">${escaparHtml(p.nombre_completo)} · ${escaparHtml(p.tipo_afiliacion)} (${escaparHtml(p.estatus_label)})</option>`,
        )
        .join('');
    }
    if (inputCaracasDoc) inputCaracasDoc.value = '';
    if (inputCaracasObs) inputCaracasObs.value = '';
    if (chkCaracasLote) chkCaracasLote.checked = true;
    limpiarAlertaFormulario(formCaracas);
    actualizarResumenCaracas();

    modalCaracas.abrir({
      titulo: `Respuesta Caracas · ${registro.nombre_completo || 'Trabajador'}`,
      subtitulo: 'Se exige obligatoriamente el documento oficial de Caracas para confirmar el cambio.',
      reiniciarAlCerrar: false,
      alConfirmar: async () => {
        limpiarAlertaFormulario(formCaracas);
        const idSel = Number(selectCaracasRegistro?.value || 0);
        const item = registrosPendientesCaracasActual.find((r) => Number(r.dthcm_id) === idSel);
        if (!item) return false;

        const archivo = inputCaracasDoc?.files?.[0];
        if (!archivo) {
          notificarErrorFormulario(formCaracas, 'Debes adjuntar obligatoriamente el documento oficial enviado por Caracas.');
          return false;
        }

        const nuevoEstatus = item.estatus === 'PENDIENTE_INCORPORACION' ? 'INCORPORADO' : 'EXCLUIDO';
        const formData = new FormData();
        formData.append('estatus', nuevoEstatus);
        formData.append('documento_caracas', archivo);
        formData.append('aplicar_lote', chkCaracasLote && !wrapCaracasLote?.classList.contains('hidden') && chkCaracasLote.checked ? '1' : '0');
        const obs = (inputCaracasObs?.value || '').trim();
        if (obs) formData.append('observaciones', obs);

        const res = await Solicitud.post(`/api/hcm/estatus/${idSel}`, formData);
        if (!res.ok || !res.data?.ok) {
          notificarErrorFormulario(formCaracas, res.data?.message || res.message || 'No se pudo actualizar el estatus.');
          return false;
        }

        mostrarToast('success', res.data.message || 'Estatus confirmado con documento de Caracas.');
        await Promise.all([cargarTablaHcm(), cargarFamiliaresParaLote()]);
        return true;
      },
    });
  };

  // --- Fase 3: Modal de Historial HCM ---
  const abrirModalHistorial = async (registro) => {
    const empId = Number(registro.empleado_id || 0);
    if (!empId) return;

    modalHistorial.abrir({
      titulo: `Historial HCM · ${registro.nombre_completo || 'Trabajador'}`,
      subtitulo: `${registro.cedula || ''} · Trazabilidad de incorporaciones, Caracas y exclusiones`,
      contenidoHtml: '<p class="py-8 text-center text-sm text-zinc-500">Cargando historial HCM...</p>',
    });

    const res = await Solicitud.get(`/api/hcm/empleado/${empId}/historial`);
    if (!res.ok || !res.data?.ok) {
      modalHistorial.establecerContenido(
        `<p class="py-6 text-center text-sm text-red-600">${escaparHtml(res.message || 'No se pudo cargar el historial.')}</p>`,
      );
      return;
    }

    modalHistorial.establecerContenido(renderModalHistorialHcm(res.data.data || []));
  };

  // --- Fase 4: Modal de Exclusión ---
  const sincronizarCamposMotivoExclusion = () => {
    const motivo = selectExclusionMotivo?.value || 'FAMILIAR';
    const cfg = ETIQUETAS_DOC_EXCLUSION[motivo] || ETIQUETAS_DOC_EXCLUSION.FAMILIAR;
    if (wrapExclusionDoc) {
      wrapExclusionDoc.classList.toggle('hidden', !cfg.visible);
    }
    if (labelExclusionDoc && cfg.visible) {
      labelExclusionDoc.innerHTML = `${escaparHtml(cfg.texto)} <span class="text-red-600 font-semibold">(obligatorio)</span>`;
    }
  };

  selectExclusionMotivo?.addEventListener('change', sincronizarCamposMotivoExclusion);

  const abrirModalExclusion = ({ dthcmId, nombre, parentesco, estatus }) => {
    if (!dthcmId) {
      mostrarToast('info', 'No existe un registro HCM activo para solicitar exclusión.');
      return;
    }
    if (estatus === 'PENDIENTE_EXCLUSION' || estatus === 'EXCLUIDO') {
      mostrarToast('info', `Este integrante ya se encuentra en estatus ${estatus === 'EXCLUIDO' ? 'Excluido' : 'Pendiente Exclusión'}.`);
      return;
    }

    if (inputExclusionId) inputExclusionId.value = String(dthcmId);
    if (nodoExclusionInfo) {
      nodoExclusionInfo.innerHTML = `
        <p class="font-semibold text-zinc-900">${escaparHtml(nombre || 'Afiliado')}</p>
        <p class="text-zinc-500">${escaparHtml(parentesco || 'Titular Principal')}</p>
      `;
    }
    if (selectExclusionMotivo) {
      const parLower = String(parentesco || '').toLowerCase();
      selectExclusionMotivo.value = parLower.includes('cónyuge') || parLower.includes('conyuge')
        ? 'DIVORCIO'
        : parLower.includes('titular')
          ? 'JUBILACION'
          : 'FAMILIAR';
    }
    if (inputExclusionDocRespaldo) inputExclusionDocRespaldo.value = '';
    if (inputExclusionTexto) inputExclusionTexto.value = '';
    if (inputExclusionDocExp) inputExclusionDocExp.value = '';
    limpiarAlertaFormulario(formExclusion);
    sincronizarCamposMotivoExclusion();

    modalExclusion.abrir({
      titulo: `Solicitar Exclusión · ${nombre || 'Afiliado'}`,
      subtitulo: 'El registro pasará a Pendiente Exclusión a la espera de confirmación de Caracas.',
      reiniciarAlCerrar: false,
      alConfirmar: async () => {
        limpiarAlertaFormulario(formExclusion);
        const formData = new FormData();
        formData.append('motivo_exclusion', selectExclusionMotivo?.value || 'FAMILIAR');
        formData.append('exposicion_motivos', (inputExclusionTexto?.value || '').trim());

        const docRespaldo = inputExclusionDocRespaldo?.files?.[0];
        if (docRespaldo) formData.append('documento_respaldo', docRespaldo);

        const docExp = inputExclusionDocExp?.files?.[0];
        if (docExp) formData.append('documento_exposicion', docExp);

        const res = await Solicitud.post(`/api/hcm/excluir/${dthcmId}`, formData);
        if (!res.ok || !res.data?.ok) {
          notificarErrorFormulario(formExclusion, res.data?.message || res.message || 'No se pudo registrar la solicitud de exclusión.');
          return false;
        }

        mostrarToast('success', res.data.message || 'Solicitud de exclusión registrada correctamente.');
        modalFamiliares.cerrar();
        await Promise.all([cargarTablaHcm(), cargarFamiliaresParaLote()]);
        return true;
      },
    });
  };

  const tabla = new GestorDataTable('#tabla-hcm', {
    datos: [],
    ordenInicial: [[0, 'asc']],
    columnas: columnasTablaHcm(),
    alFiltrar: (filas) => {
      let incorporados = 0;
      let pendInc = 0;
      let pendExc = 0;
      let excluidos = 0;

      filas.forEach((f) => {
        const c = f.conteo_estatus;
        if (c) {
          incorporados += Number(c.incorporados ?? 0);
          pendInc += Number(c.pendientes_incorporacion ?? 0);
          pendExc += Number(c.pendientes_exclusion ?? 0);
          excluidos += Number(c.excluidos ?? 0);
        }
      });

      actualizarCardsResumenHcm({
        incorporados,
        pendientes_incorporacion: pendInc,
        pendientes_exclusion: pendExc,
        excluidos,
      });
    },
    alAccionar: (accion, registro) => {
      if (accion === 'ver-familiares') {
        modalFamiliares.abrir({
          titulo: `Familiares en HCM · ${registro.nombre_completo || 'Trabajador'}`,
          subtitulo: `${registro.cedula || ''} · ${registro.total_familiares ?? 0} dependientes afiliados`,
          contenidoHtml: renderModalFamiliaresHcm(registro),
        });
        return;
      }

      if (accion === 'cambiar-estatus') return abrirModalCaracas(registro);
      if (accion === 'ver-historial') return abrirModalHistorial(registro);

      if (accion === 'excluir-titular') {
        const regTitular = (registro.todos_registros || []).find((r) => r.familia_id === null);
        return abrirModalExclusion({
          dthcmId: regTitular?.dthcm_id || registro.dthcm_id,
          nombre: registro.nombre_completo,
          parentesco: 'Titular Principal',
          estatus: regTitular?.estatus || registro.estatus,
        });
      }
    },
  });

  // Botón de Exclusión por cada familiar dentro del modal de Familiares en HCM (Fase 4)
  modalFamiliares.dialogo.addEventListener('click', (evento) => {
    const btnExcluirFam = evento.target.closest('button[data-accion="excluir-familiar-hcm"]');
    if (!btnExcluirFam) return;
    abrirModalExclusion({
      dthcmId: Number(btnExcluirFam.dataset.dthcmId || 0),
      nombre: btnExcluirFam.dataset.nombre || 'Familiar',
      parentesco: btnExcluirFam.dataset.parentesco || 'Familiar',
      estatus: '',
    });
  });

  const cargarTablaHcm = async () => {
    const params = leerFiltros({
      empleado: filtroEmpleado,
      parentesco: filtroParentesco,
      estatusTexto: filtroEstatus,
    });

    const res = await Solicitud.get('/api/hcm', {
      params,
      claveCancelacion: 'listar-hcm',
    });
    if (res.aborted) return;

    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron consultar los registros de Póliza HCM.');
      return;
    }

    actualizarCardsResumenHcm(res.data.resumen);
    tabla.actualizarDatos(Array.isArray(res.data.data) ? res.data.data : []);
  };

  [filtroEmpleado, filtroParentesco, filtroEstatus].forEach((control) => {
    control?.addEventListener('change', cargarTablaHcm);
  });

  vincularBotonRefrescarTabla({
    tabla,
    filtros: [filtroEmpleado, filtroParentesco, filtroEstatus],
    recargar: cargarTablaHcm,
  });

  cargarTablaHcm();
});

import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import {
  limpiarAlertaFormulario,
  notificarErrorFormulario,
  notificarExitoFormulario,
} from '/js/components/alerta/alerta.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearConfirmadorDialogo } from '/js/components/modal/confirmarAccion.js';
import { crearListaDetalle, Modal } from '/js/components/modal/Modal.js';
import { inicializarModalElegibilidadBeneficios } from '/js/components/modal/modalElegibilidadBeneficios.js';
import {
  actualizarOpcionesSelect,
  crearMarkupSelectPersonalizado,
  inicializarSelectsPersonalizados,
} from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { columnasTablaBeneficios } from '/js/templates/tabla_beneficios.js';
import { leerJsonDataset } from '/js/utils/domHelpers.js';
import { aplicarFiltroDestinatarioASelect } from '/js/utils/filtroBeneficiosDestinatario.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import {
  formatearFecha,
  inicializarRangoFechasDobleFormato,
  parsearFechaFlexible,
} from '/js/utils/formatearFecha.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

const ESTATUS_BENEFICIO_OPCIONES = {
  1: 'Aprobado',
  2: 'Pendiente',
  3: 'Negado',
};

const renderDetalleBeneficio = (registro) => {
  const varianteEstatus = registro.estatus === 'Aprobado' ? 'green' : registro.estatus === 'Negado' ? 'red' : 'yellow';
  return crearListaDetalle([
    { etiqueta: 'Cédula', valorHtml: `<span class="font-semibold">${registro.cedula || '—'}</span>` },
    { etiqueta: 'Parentesco', valorHtml: registro.rol_parentesco || 'Beneficiario' },
    { etiqueta: 'Base contractual', valorHtml: registro.clausula || 'Contrato Colectivo' },
    { etiqueta: 'Periodicidad', valorHtml: registro.periodicidad || 'Según cláusula' },
    { etiqueta: 'Estatus actual', valorHtml: crearBadge(registro.estatus, varianteEstatus) },
    { etiqueta: 'Fecha de solicitud', valorHtml: formatearFecha(registro.fecha_solicitud) },
    {
      etiqueta: 'Fecha de aprobación',
      valorHtml: registro.fecha_aprobada ? formatearFecha(registro.fecha_aprobada) : 'Pendiente por aprobar',
      anchoCompleto: true,
    },
  ]);
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const modalDetalle = new Modal('#modal-detalle-beneficio');
  const modalElegibilidad = new Modal('#modal-elegibilidad-beneficios');
  const gestorElegibilidad = inicializarModalElegibilidadBeneficios({
    modal: modalElegibilidad,
    selectorSelectEmpleado: '#select-elegibilidad-empleado',
  });
  const contenedorDropdownOpciones = document.getElementById('contenedor-dropdown-opciones-beneficios');
  const btnDropdownOpciones = document.getElementById('btn-dropdown-opciones-beneficios');
  const menuDropdownOpciones = document.getElementById('menu-dropdown-opciones-beneficios');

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

  document.getElementById('btn-abrir-consulta-elegibilidad')?.addEventListener('click', () => {
    alternarDropdownOpciones(false);
    gestorElegibilidad.abrirConsulta();
  });
  const filtroParentesco = document.getElementById('filtro-parentesco-beneficio');
  const filtroBeneficio = document.getElementById('filtro-tipo-beneficio');
  const filtroFechaInicio = document.getElementById('filtro-fecha-inicio-beneficio');
  const filtroFechaFin = document.getElementById('filtro-fecha-fin-beneficio');
  const filtroEstatus = document.getElementById('filtro-estatus-beneficio');
  const contenedorFiltroEdad = document.getElementById('contenedor-filtro-rango-edad-beneficio');
  const filtroEdadMin = document.getElementById('filtro-edad-min-beneficio');
  const filtroEdadMax = document.getElementById('filtro-edad-max-beneficio');
  const textoRangoEdad = document.getElementById('texto-rango-edad-beneficio');
  const formulario = document.getElementById('formulario-beneficios');
  const reglasPorBeneficio = leerJsonDataset(formulario, 'reglas', {});
  const catalogoBeneficiosMeta = leerJsonDataset(formulario, 'beneficiosMeta', []);

  const selectPersona = document.getElementById('persona_id');
  const chkEsFamiliar = document.getElementById('es_familiar');
  const bloqueFamiliar = document.getElementById('bloque-familiar-beneficio');
  const avisoSinFamiliares = document.getElementById('aviso-sin-familiares');
  const selectFamiliar = document.getElementById('familiar_persona_id');
  const selectBeneficio = document.getElementById('beneficio_id');
  const selectEstatus = document.getElementById('estatus_beneficio');
  const inputDtBeneficioId = document.getElementById('dtbeneficio_id');
  const inputSolicitud = document.getElementById('fecha_solicitud');
  const inputAprobada = document.getElementById('fecha_aprobada');
  const inputArchivo = document.getElementById('archivo_soporte');
  const tituloForm = document.getElementById('titulo-form-beneficio');
  const textoBtnSubmit = document.getElementById('texto-btn-submit-beneficio');
  const btnCancelarEdicion = document.getElementById('btn-cancelar-edicion-beneficio');
  const btnSubmitPrincipal = formulario?.querySelector('button[type="submit"]');
  const badgePendientes = document.getElementById('badge-pendientes-beneficio');

  const panelRegla = document.getElementById('panel-regla-beneficio');
  const nodoClausula = document.getElementById('regla-clausula');
  const nodoBadgeDoc = document.getElementById('regla-badge-doc');
  const nodoPeriodicidad = document.getElementById('regla-periodicidad');
  const nodoNota = document.getElementById('regla-nota');
  const bloqueDoc = document.getElementById('bloque-documento-beneficio');
  const nodoDocVigente = document.getElementById('estado-doc-vigente');
  const contenedorTipoDoc = document.getElementById('contenedor-select-tipo-doc');

  let tieneDocumentoVigentePrevio = false;
  let bloqueadoSinFamiliares = false;
  let cargandoFormularioEdicion = false;
  const rangoFechas = inicializarRangoFechasDobleFormato(inputSolicitud, inputAprobada);
  const rangoFiltroFechas = inicializarRangoFechasDobleFormato(filtroFechaInicio, filtroFechaFin, {
    alCambiarRango: () => tabla?.recargar(false),
  });

  /**
   * Actualiza las opciones visibles en el select principal de beneficios según el ámbito de destinatario.
   *
   * @param {string} [valorPreseleccionado='']
   * @returns {void}
   */
  const actualizarBeneficiosSegunDestinatario = (valorPreseleccionado = '') => {
    const destinatario = chkEsFamiliar?.checked ? 'familiar' : 'empleado';
    aplicarFiltroDestinatarioASelect({
      select: selectBeneficio,
      catalogo: catalogoBeneficiosMeta,
      destinatario,
      placeholder: 'Seleccionar beneficio...',
      valorPreseleccionado,
    });
  };

  // Devuelve el persona_id destino real (del familiar si la casilla está activa, o del empleado titular).
  const obtenerPersonaIdDestino = () => {
    if (chkEsFamiliar?.checked) {
      return Number(selectFamiliar?.value || 0);
    }
    return Number(selectPersona?.value || 0);
  };

  // Actualiza el estado de bloqueo del formulario cuando se elige asignar a familiar sin cargas registradas.
  const actualizarEstadoBloqueoFamiliar = (sinFamiliares) => {
    bloqueadoSinFamiliares = Boolean(sinFamiliares && chkEsFamiliar?.checked);
    avisoSinFamiliares?.classList.toggle('hidden', !bloqueadoSinFamiliares);
    if (btnSubmitPrincipal) {
      btnSubmitPrincipal.disabled = bloqueadoSinFamiliares;
      btnSubmitPrincipal.classList.toggle('opacity-50', bloqueadoSinFamiliares);
      btnSubmitPrincipal.classList.toggle('cursor-not-allowed', bloqueadoSinFamiliares);
    }
  };

  // Carga los familiares del empleado seleccionado en el select de familiares.
  const cargarFamiliaresEmpleado = async (familiarPreseleccionado = '') => {
    if (!chkEsFamiliar?.checked) {
      bloqueFamiliar?.classList.add('hidden');
      actualizarEstadoBloqueoFamiliar(false);
      actualizarOpcionesSelect('#familiar_persona_id', [], '');
      return;
    }

    bloqueFamiliar?.classList.remove('hidden');
    const personaTitularId = Number(selectPersona?.value || 0);

    if (!personaTitularId) {
      actualizarEstadoBloqueoFamiliar(false);
      actualizarOpcionesSelect('#familiar_persona_id', [], '');
      return;
    }

    const res = await Solicitud.get(`/api/empleados/familiares-persona/${personaTitularId}`, {
      claveCancelacion: 'familiares-beneficio',
      cacheTtlMs: 60000,
    });

    if (res.aborted) return;
    const lista = res.ok && Array.isArray(res.data?.data) ? res.data.data : [];

    if (lista.length === 0) {
      actualizarOpcionesSelect('#familiar_persona_id', [], '');
      actualizarEstadoBloqueoFamiliar(true);
      return;
    }

    const opciones = lista.map((fam) => ({
      value: String(fam.persona_id),
      label: fam.nombre_completo || `Familiar #${fam.persona_id}`,
      sublabel: [fam.cedula, fam.parentesco].filter(Boolean).join(' · '),
    }));

    actualizarEstadoBloqueoFamiliar(false);
    actualizarOpcionesSelect('#familiar_persona_id', opciones, String(familiarPreseleccionado || ''));
  };

  // Recibe el id de persona y su etiqueta; inyecta la opción en el select remoto y sincroniza la UI.
  const seleccionarPersonaRemota = (personaId, nombre, subetiqueta = '') => {
    if (!selectPersona || !personaId) return;
    const valor = String(personaId);
    let opcion = Array.from(selectPersona.options).find((opcionItem) => opcionItem.value === valor);
    if (!opcion) {
      opcion = document.createElement('option');
      opcion.value = valor;
      opcion.textContent = nombre || `Persona #${valor}`;
      if (subetiqueta) opcion.dataset.sublabel = subetiqueta;
      selectPersona.appendChild(opcion);
    }
    selectPersona.value = valor;
    selectPersona.dispatchEvent(new Event('change', { bubbles: true }));
  };

  // Limpia el estado de edición y restaura el formulario de beneficios al modo de creación.
  const salirModoEdicion = () => {
    if (inputDtBeneficioId) inputDtBeneficioId.value = '';
    if (tituloForm) tituloForm.textContent = 'Asignar Beneficio';
    if (textoBtnSubmit) textoBtnSubmit.textContent = 'Registrar Beneficio';
    btnCancelarEdicion?.classList.remove('inline-flex');
    btnCancelarEdicion?.classList.add('hidden');
    formulario?.reset();
    if (chkEsFamiliar) chkEsFamiliar.checked = false;
    bloqueFamiliar?.classList.add('hidden');
    actualizarEstadoBloqueoFamiliar(false);
    actualizarOpcionesSelect('#familiar_persona_id', [], '');
    actualizarBeneficiosSegunDestinatario('');
    actualizarOpcionesSelect('#estatus_beneficio', ESTATUS_BENEFICIO_OPCIONES, '2');
    rangoFechas?.inicio?.limpiar();
    rangoFechas?.fin?.limpiar();
    rangoFechas?.fin?.cal?.set?.('minDate', '1930-01-01');
    limpiarAlertaFormulario(formulario);
    panelRegla?.classList.add('hidden');
    tieneDocumentoVigentePrevio = false;
  };

  // Recibe el registro seleccionado en la tabla; carga todos sus valores en el formulario para editarlo.
  const cargarBeneficioEnFormulario = async (registro) => {
    if (!registro?.dtbeneficio_id) return;

    cargandoFormularioEdicion = true;
    try {
      limpiarAlertaFormulario(formulario);
      if (inputDtBeneficioId) inputDtBeneficioId.value = String(registro.dtbeneficio_id);
      if (tituloForm) tituloForm.textContent = 'Editar Beneficio';
      if (textoBtnSubmit) textoBtnSubmit.textContent = 'Actualizar Beneficio';
      btnCancelarEdicion?.classList.remove('hidden');
      btnCancelarEdicion?.classList.add('inline-flex');

      const idTitular = registro.es_familiar && registro.titular_persona_id
        ? registro.titular_persona_id
        : registro.persona_id;
      const subetiqueta = registro.es_familiar
        ? 'Empleado titular'
        : [registro.cedula, registro.rol_parentesco].filter(Boolean).join(' · ');

      seleccionarPersonaRemota(idTitular, registro.es_familiar ? `Titular de ${registro.beneficiario}` : registro.beneficiario, subetiqueta);

      if (chkEsFamiliar) {
        chkEsFamiliar.checked = Boolean(registro.es_familiar);
      }
      actualizarBeneficiosSegunDestinatario(String(registro.beneficio_id || ''));
      if (registro.es_familiar) {
        await cargarFamiliaresEmpleado(String(registro.persona_id || ''));
      } else {
        bloqueFamiliar?.classList.add('hidden');
        actualizarEstadoBloqueoFamiliar(false);
      }

      if (selectBeneficio) {
        selectBeneficio.value = String(registro.beneficio_id || '');
        selectBeneficio.dispatchEvent(new Event('change', { bubbles: true }));
      }

      if (selectEstatus) {
        const codEstatus = String(registro.estatus_codigo || (registro.fecha_aprobada ? '1' : '2'));
        actualizarOpcionesSelect('#estatus_beneficio', ESTATUS_BENEFICIO_OPCIONES, codEstatus);
      }

      rangoFechas?.inicio?.establecerIso(registro.fecha_solicitud || '');
      const parsedSolicitud = parsearFechaFlexible(registro.fecha_solicitud || '');
      rangoFechas?.fin?.cal?.set?.('minDate', parsedSolicitud ? parsedSolicitud.date : '1930-01-01');
      rangoFechas?.fin?.establecerIso(registro.fecha_aprobada || '');
      if (inputArchivo) inputArchivo.value = '';

      formulario?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } finally {
      cargandoFormularioEdicion = false;
    }
  };

  btnCancelarEdicion?.addEventListener('click', salirModoEdicion);

  const consultarVigenciaPrevio = async () => {
    tieneDocumentoVigentePrevio = false;
    if (!nodoDocVigente) return;
    nodoDocVigente.classList.add('hidden');
    nodoDocVigente.innerHTML = '';

    const personaId = obtenerPersonaIdDestino();
    const beneficioId = Number(selectBeneficio?.value || 0);
    const regla = reglasPorBeneficio[String(beneficioId)];

    if (!personaId || !beneficioId || !regla?.requiere_documento) return;

    const res = await Solicitud.get('/api/beneficios/estado-documental', {
      params: { persona_id: personaId, beneficio_id: beneficioId },
      claveCancelacion: 'doc-beneficio',
    });

    if (res.aborted || !res.ok || !res.data?.ok) return;
    const info = res.data.data || {};
    tieneDocumentoVigentePrevio = Boolean(info.tiene_vigente);

    if (tieneDocumentoVigentePrevio && Array.isArray(info.documentos_vigentes) && info.documentos_vigentes[0]) {
      const doc = info.documentos_vigentes[0];
      nodoDocVigente.innerHTML = `Documento <strong>Vigente</strong> ya cargado en expediente: ${doc.nombre_original}. Puedes conservarlo o subir una nueva versión.`;
      nodoDocVigente.classList.remove('hidden');
    }
  };

  const actualizarPanelRegla = () => {
    const beneficioId = String(selectBeneficio?.value || '');
    const regla = reglasPorBeneficio[beneficioId];

    if (!regla || !panelRegla) {
      panelRegla?.classList.add('hidden');
      return;
    }

    if (nodoClausula) nodoClausula.textContent = regla.clausula || 'Contrato Colectivo';
    if (nodoPeriodicidad) nodoPeriodicidad.textContent = `Periodicidad: ${regla.etiqueta_periodicidad}`;
    if (nodoNota) nodoNota.textContent = regla.nota || '';
    if (nodoBadgeDoc) {
      nodoBadgeDoc.innerHTML = regla.requiere_documento
        ? crearBadge('Documento obligatorio', 'yellow')
        : crearBadge('Sin documento requerido', 'green');
    }

    if (regla.requiere_documento && Array.isArray(regla.documentos) && regla.documentos.length > 0) {
      bloqueDoc?.classList.remove('hidden');
      if (contenedorTipoDoc) {
        const opcionesDoc = {};
        regla.documentos.forEach((documentoRegla) => {
          opcionesDoc[String(documentoRegla.id)] = documentoRegla.nombre;
        });
        contenedorTipoDoc.innerHTML = crearMarkupSelectPersonalizado({
          id: 'tipo_documento_id',
          nombre: 'tipo_documento_id',
          etiqueta: 'Tipo de soporte exigido',
          opciones: opcionesDoc,
          valorSeleccionado: String(regla.documentos[0].id),
        });
        inicializarSelectsPersonalizados(contenedorTipoDoc);
      }
      consultarVigenciaPrevio();
    } else {
      bloqueDoc?.classList.add('hidden');
      if (contenedorTipoDoc) contenedorTipoDoc.innerHTML = '';
      if (inputArchivo) inputArchivo.value = '';
    }

    panelRegla.classList.remove('hidden');
  };

  selectBeneficio?.addEventListener('change', actualizarPanelRegla);
  selectPersona?.addEventListener('change', async () => {
    if (cargandoFormularioEdicion) return;
    if (chkEsFamiliar?.checked) {
      await cargarFamiliaresEmpleado();
    }
    consultarVigenciaPrevio();
  });
  chkEsFamiliar?.addEventListener('change', async () => {
    if (cargandoFormularioEdicion) return;
    actualizarBeneficiosSegunDestinatario();
    actualizarPanelRegla();
    await cargarFamiliaresEmpleado();
    consultarVigenciaPrevio();
  });
  selectFamiliar?.addEventListener('change', () => {
    if (!cargandoFormularioEdicion) consultarVigenciaPrevio();
  });
  inputAprobada?.addEventListener('change', () => {
    const tieneFecha = Boolean(rangoFechas?.fin?.obtenerIso());
    actualizarOpcionesSelect('#estatus_beneficio', ESTATUS_BENEFICIO_OPCIONES, tieneFecha ? '1' : '2');
  });

  actualizarBeneficiosSegunDestinatario();

  const aprobarBeneficio = async (registro) => {
    const res = await Solicitud.post(`/api/beneficios/aprobar/${registro.dtbeneficio_id}`);
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo aprobar el beneficio.');
      return false;
    }

    mostrarToast('success', res.data.message || `Beneficio aprobado para ${registro.beneficiario}.`);
    await cargarBeneficios();
    return true;
  };

  const abrirModalBeneficio = (registro) => {
    const esPendiente = registro.estatus === 'Pendiente';

    modalDetalle.abrir({
      titulo: registro.tipo_beneficio || 'Beneficio socioeconómico',
      subtitulo: `${registro.beneficiario || ''} · ${registro.rol_parentesco || ''}`,
      contenidoHtml: renderDetalleBeneficio(registro),
      mostrarConfirmar: esPendiente,
      textoConfirmar: 'Aprobar hoy',
      varianteConfirmar: 'green',
      alConfirmar: esPendiente ? () => aprobarBeneficio(registro) : null,
    });
  };

  const actualizarResumenBeneficios = (respuesta) => {
    const totalFiltrado = respuesta?.recordsFiltered ?? respuesta?.recordsTotal;
    if (totalFiltrado !== undefined) {
      animarValorMetrica('#resumen-beneficios-otorgados', `${totalFiltrado} asignaciones mostradas`);
    }
    if (badgePendientes && respuesta?.total_pendientes !== undefined) {
      animarValorMetrica(badgePendientes, respuesta.total_pendientes);
    }
  };

  const tabla = new GestorDataTable('#tabla-beneficios', {
    url: '/api/beneficios/datatable',
    ordenInicial: [[4, 'desc']],
    obtenerFiltros: () =>
      leerFiltros({
        parentescoBeneficio: filtroParentesco,
        beneficio: filtroBeneficio,
        fechaInicio: rangoFiltroFechas?.inicio,
        fechaFin: rangoFiltroFechas?.fin,
        estatusTexto: filtroEstatus,
        edadMin: filtroEdadMin,
        edadMax: filtroEdadMax,
      }),
    columnas: columnasTablaBeneficios(),
    alCargar: actualizarResumenBeneficios,
    alAccionar: (accion, registro) => {
      if (accion === 'editar') return cargarBeneficioEnFormulario(registro);
      if (accion === 'aprobar') return aprobarBeneficio(registro);
      abrirModalBeneficio(registro);
    },
  });

  const cargarBeneficios = async () => {
    tabla.recargar(true);
  };

  const sincronizarFiltroRangoEdadBeneficio = () => {
    const beneficioId = String(filtroBeneficio?.value || '');
    const regla = reglasPorBeneficio[beneficioId];

    if (regla?.aplica_edad) {
      const edadMin = regla.edad_minima ?? 0;
      const edadMax = regla.edad_maxima ?? null;

      contenedorFiltroEdad?.classList.remove('hidden');
      if (filtroEdadMin) {
        filtroEdadMin.min = String(edadMin);
        filtroEdadMin.max = edadMax !== null ? String(edadMax) : '120';
        filtroEdadMin.placeholder = `Mín. (${edadMin})`;
        filtroEdadMin.value = String(edadMin);
      }
      if (filtroEdadMax) {
        filtroEdadMax.min = String(edadMin);
        filtroEdadMax.max = edadMax !== null ? String(edadMax) : '120';
        filtroEdadMax.placeholder = edadMax !== null ? `Máx. (${edadMax})` : 'Máx.';
        filtroEdadMax.value = edadMax !== null ? String(edadMax) : '';
      }
      if (textoRangoEdad) {
        textoRangoEdad.textContent = edadMax !== null
          ? `Rango contractual del beneficio: ${edadMin} a ${edadMax} años.`
          : `Rango contractual del beneficio: desde ${edadMin} años.`;
      }
      return;
    }

    contenedorFiltroEdad?.classList.add('hidden');
    if (filtroEdadMin) filtroEdadMin.value = '';
    if (filtroEdadMax) filtroEdadMax.value = '';
    if (textoRangoEdad) textoRangoEdad.textContent = '';
  };

  filtroBeneficio?.addEventListener('change', () => {
    sincronizarFiltroRangoEdadBeneficio();
    tabla.recargar(false);
  });

  [filtroParentesco, filtroEstatus].forEach((controlFiltro) => {
    controlFiltro?.addEventListener('change', () => {
      tabla.recargar(false);
    });
  });

  let timerFiltroEdad = null;
  [filtroEdadMin, filtroEdadMax].forEach((inputEdad) => {
    inputEdad?.addEventListener('input', () => {
      if (timerFiltroEdad) clearTimeout(timerFiltroEdad);
      timerFiltroEdad = setTimeout(() => tabla.recargar(false), 250);
    });
    inputEdad?.addEventListener('change', () => {
      if (timerFiltroEdad) clearTimeout(timerFiltroEdad);
      tabla.recargar(false);
    });
  });

  vincularBotonRefrescarTabla({
    tabla,
    filtros: [
      filtroParentesco,
      filtroBeneficio,
      filtroFechaInicio,
      filtroFechaFin,
      filtroEstatus,
      filtroEdadMin,
      filtroEdadMax,
    ],
    alLimpiar: () => {
      rangoFiltroFechas?.inicio?.limpiar();
      rangoFiltroFechas?.fin?.limpiar();
      rangoFiltroFechas?.fin?.cal?.set?.('minDate', '1930-01-01');
      sincronizarFiltroRangoEdadBeneficio();
    },
  });

  let enviando = false;

  formulario?.addEventListener('submit', async (evento) => {
    evento.preventDefault();
    if (enviando) return;

    const dtBeneficioId = Number(inputDtBeneficioId?.value || 0);
    const esEdicion = dtBeneficioId > 0;
    const personaTitularId = Number(selectPersona?.value || 0);
    const personaId = obtenerPersonaIdDestino();
    const beneficioId = Number(selectBeneficio?.value || 0);
    const fechaSolicitud = rangoFechas?.inicio?.obtenerIso() || '';
    const fechaAprobada = rangoFechas?.fin?.obtenerIso() || '';
    const estatusSeleccionado = Number(selectEstatus?.value || (fechaAprobada ? 1 : 2));
    const regla = reglasPorBeneficio[String(beneficioId)];

    if (bloqueadoSinFamiliares) {
      notificarErrorFormulario(formulario, 'El empleado seleccionado no tiene familiares registrados.');
      return;
    }

    if (!personaTitularId || !beneficioId || !fechaSolicitud) {
      notificarErrorFormulario(formulario, 'Selecciona empleado titular, tipo de beneficio y fecha de solicitud.');
      return;
    }

    if (chkEsFamiliar?.checked && !personaId) {
      notificarErrorFormulario(formulario, 'Selecciona el familiar beneficiario del empleado.');
      return;
    }

    if (fechaAprobada && fechaAprobada < fechaSolicitud) {
      notificarErrorFormulario(formulario, 'La fecha de aprobación no puede ser menor que la fecha de solicitud.');
      return;
    }

    const tieneArchivoAdjunto = Boolean(inputArchivo?.files && inputArchivo.files.length > 0);
    if (regla?.requiere_documento && !tieneArchivoAdjunto && !tieneDocumentoVigentePrevio) {
      notificarErrorFormulario(
        formulario,
        `Según ${regla.clausula}, este beneficio exige adjuntar el soporte documental obligatorio.`
      );
      return;
    }

    enviando = true;
    const btnSubmit = formulario.querySelector('button[type="submit"]');
    if (btnSubmit) btnSubmit.disabled = true;

    try {
      const formData = new FormData(formulario);
      // Si se asigna a familiar, enviar el persona_id del familiar y no el del empleado titular
      formData.set('persona_id', String(personaId));
      formData.set('estatus', String(estatusSeleccionado));
      const endpoint = esEdicion ? `/api/beneficios/${dtBeneficioId}` : '/api/beneficios';
      const res = await Solicitud.post(endpoint, formData);

      if (!res.ok || !res.data?.ok) {
        notificarErrorFormulario(formulario, res.message || 'No se pudo guardar el beneficio.');
        return;
      }

      notificarExitoFormulario(
        formulario,
        res.data.message || (esEdicion ? 'Beneficio actualizado correctamente.' : 'Beneficio asignado correctamente.')
      );
      salirModoEdicion();
      await cargarBeneficios();
    } finally {
      enviando = false;
      if (btnSubmit) btnSubmit.disabled = false;
    }
  });

  const modalCargaMasiva = new Modal('#modal-carga-masiva-beneficio');
  const formMasivo = document.getElementById('form-carga-masiva-beneficio');
  const chkEmpleados = document.getElementById('masivo_empleados');
  const chkFamiliares = document.getElementById('masivo_familiares');
  const selectMasivoBeneficio = document.getElementById('masivo_beneficio_id');
  const confirmarCargaMasiva = crearConfirmadorDialogo('#modal-confirmar-carga-masiva');

  /**
   * Filtra el catálogo de beneficios del modal masivo según el destinatario seleccionado.
   *
   * @returns {void}
   */
  const sincronizarBeneficiosMasivo = () => {
    const empleados = Boolean(chkEmpleados?.checked);
    const familiares = Boolean(chkFamiliares?.checked);
    const destinatario = empleados && !familiares ? 'empleado' : familiares && !empleados ? 'familiar' : '';
    const catalogoMasivo = catalogoBeneficiosMeta.filter(
      (item) => reglasPorBeneficio[String(item.tpbeneficio_id)]?.permite_masivo !== false
    );

    aplicarFiltroDestinatarioASelect({
      select: selectMasivoBeneficio,
      catalogo: catalogoMasivo,
      destinatario,
      placeholder: destinatario
        ? 'Seleccionar beneficio aplicable...'
        : 'Selecciona primero un destinatario...',
    });
  };

  chkEmpleados?.addEventListener('change', () => {
    if (chkEmpleados.checked && chkFamiliares) chkFamiliares.checked = false;
    sincronizarBeneficiosMasivo();
  });
  chkFamiliares?.addEventListener('change', () => {
    if (chkFamiliares.checked && chkEmpleados) chkEmpleados.checked = false;
    sincronizarBeneficiosMasivo();
  });

  document.getElementById('btn-carga-masiva-beneficio')?.addEventListener('click', () => {
    alternarDropdownOpciones(false);
    limpiarAlertaFormulario(formMasivo);
    if (chkEmpleados) chkEmpleados.checked = false;
    if (chkFamiliares) chkFamiliares.checked = false;
    sincronizarBeneficiosMasivo();
    modalCargaMasiva.abrir({
      mostrarConfirmar: true,
      textoConfirmar: 'Asignar beneficio',
      alConfirmar: async () => {
        const beneficioId = Number(formMasivo?.elements?.beneficio_id?.value || 0);
        const empleados = Boolean(chkEmpleados?.checked);
        const familiares = Boolean(chkFamiliares?.checked);

        if (!beneficioId) {
          notificarErrorFormulario(formMasivo, 'Selecciona un tipo de beneficio.');
          return false;
        }
        if (empleados === familiares) {
          notificarErrorFormulario(formMasivo, 'Marca solo una opción: empleados o familiar.');
          return false;
        }

        const confirmado = await confirmarCargaMasiva();
        if (!confirmado) {
          return false;
        }

        // Cierra de inmediato el modal principal al confirmar en el segundo diálogo.
        modalCargaMasiva.cerrar();

        const res = await Solicitud.post('/api/beneficios/carga-masiva', {
          beneficio_id: beneficioId,
          tipo_asignacion: empleados ? 'empleado' : 'familiar',
        });

        if (!res.ok || !res.data?.ok) {
          mostrarToast('error', res.message || 'No se pudo generar la precarga masiva.');
          return true;
        }

        mostrarToast('success', res.data.message || 'Precarga masiva generada en estado Pendiente.');
        formMasivo?.reset();
        await cargarBeneficios();
        if (badgePendientes && res.data.data?.total_pendientes !== undefined) {
          badgePendientes.textContent = String(res.data.data.total_pendientes);
        }
        return true;
      },
    });
  });
});

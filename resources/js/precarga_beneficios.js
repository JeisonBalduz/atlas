import { Solicitud } from '/js/class/Solicitud.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import {
  actualizarOpcionesSelect,
  crearMarkupSelectPersonalizado,
  inicializarSelectsPersonalizados,
  reiniciarSelectPersonalizado,
} from '/js/components/select/selectPersonalizado.js';
import { columnasTablaPrecargaBeneficios } from '/js/templates/tabla_precarga_beneficios.js';
import { leerJsonDataset } from '/js/utils/domHelpers.js';
import { aplicarFiltroDestinatarioASelect } from '/js/utils/filtroBeneficiosDestinatario.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { inicializarGestorPrecarga } from '/js/utils/gestorPrecarga.js';

const OPCIONES_TIPO_BENEFICIARIO_PRECARGA = {
  todos: 'Empleados y Familiares',
  empleado: 'Solo Empleados',
  familiar: 'Solo Familiares',
};

document.addEventListener('DOMContentLoaded', () => {
  const contenedorDropdownOpciones = document.getElementById('contenedor-dropdown-opciones-precarga-beneficios');
  const btnDropdownOpciones = document.getElementById('btn-dropdown-opciones-precarga-beneficios');
  const menuDropdownOpciones = document.getElementById('menu-dropdown-opciones-precarga-beneficios');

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

  document.getElementById('btn-agregar-persona-precarga')?.addEventListener('click', () => {
    alternarDropdownOpciones(false);
  });

  const filtroTipoPersona = document.getElementById('filtro-tipo-persona-precarga');
  const filtroBeneficio = document.getElementById('filtro-beneficio-precarga');
  const filtroDepartamento = document.getElementById('filtro-departamento-precarga');
  const filtroDependencia = document.getElementById('filtro-dependencia-precarga');
  const formAgregarPersona = document.getElementById('form-agregar-persona-precarga');
  const selectTipoPersonaPrecarga = document.getElementById('precarga_tipo_persona');
  const selectPersonaPrecarga = document.getElementById('precarga_persona_id');
  const selectBeneficioPrecarga = document.getElementById('precarga_beneficio_id');
  const inputArchivoSoporte = document.getElementById('precarga_archivo_soporte');
  const panelRegla = document.getElementById('precarga-panel-regla-beneficio');
  const nodoClausula = document.getElementById('precarga-regla-clausula');
  const nodoBadgeDoc = document.getElementById('precarga-regla-badge-doc');
  const nodoPeriodicidad = document.getElementById('precarga-regla-periodicidad');
  const nodoNota = document.getElementById('precarga-regla-nota');
  const bloqueDoc = document.getElementById('precarga-bloque-documento-beneficio');
  const nodoDocVigente = document.getElementById('precarga-estado-doc-vigente');
  const contenedorTipoDoc = document.getElementById('precarga-contenedor-select-tipo-doc');
  const badgeEstatusPrecarga = document.getElementById('badge-estatus-precarga-beneficios');

  const reglasPorBeneficio = leerJsonDataset(formAgregarPersona, 'reglas', {});
  const catalogoBeneficiosMeta = leerJsonDataset(formAgregarPersona, 'beneficiosMeta', []);
  let tieneDocumentoVigentePrevio = false;

  /**
   * Sincroniza la etiqueta visual del estatus de la precarga en la tarjeta superior.
   *
   * @param {number} _activos
   * @param {number} totalPendientes
   * @returns {void}
   */
  const actualizarBadgeEstatusPrecarga = (_activos, totalPendientes) => {
    if (!badgeEstatusPrecarga) return;
    const tienePendientes = Number(totalPendientes || 0) > 0;
    badgeEstatusPrecarga.textContent = tienePendientes ? 'Pendiente' : 'Sin precarga activa';
    badgeEstatusPrecarga.className = tienePendientes
      ? 'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold border-yellow-200 bg-yellow-50 text-yellow-800'
      : 'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold border-slate-200 bg-slate-50 text-zinc-700';
  };

  /**
   * Resuelve el ámbito efectivo de destinatario según la persona elegida o el filtro del modal.
   *
   * @returns {'empleado'|'familiar'|''}
   */
  const obtenerDestinatarioModal = () => {
    const filtro = String(selectTipoPersonaPrecarga?.value || 'todos');
    if (filtro === 'empleado' || filtro === 'familiar') {
      return filtro;
    }

    const opcionSeleccionada = selectPersonaPrecarga?.options[selectPersonaPrecarga.selectedIndex];
    const tipoPersona = opcionSeleccionada?.value ? (opcionSeleccionada.dataset?.tipoPersona || '') : '';
    return tipoPersona === 'familiar' ? 'familiar' : tipoPersona === 'empleado' ? 'empleado' : '';
  };

  /**
   * Consulta al backend si la persona seleccionada ya posee un soporte documental 'Vigente'.
   *
   * @returns {Promise<void>}
   */
  const consultarVigenciaPrevio = async () => {
    tieneDocumentoVigentePrevio = false;
    if (!nodoDocVigente) return;
    nodoDocVigente.classList.add('hidden');
    nodoDocVigente.innerHTML = '';

    const personaId = Number(selectPersonaPrecarga?.value || 0);
    const beneficioId = Number(selectBeneficioPrecarga?.value || 0);
    const regla = reglasPorBeneficio[String(beneficioId)];

    if (!personaId || !beneficioId || !regla?.requiere_documento) return;

    const res = await Solicitud.get('/api/beneficios/estado-documental', {
      params: { persona_id: personaId, beneficio_id: beneficioId },
      claveCancelacion: 'precarga-doc-beneficio',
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

  /**
   * Actualiza la tarjeta informativa contractual y el bloque de soporte documental en el modal.
   *
   * @returns {void}
   */
  const actualizarPanelRegla = () => {
    const beneficioId = String(selectBeneficioPrecarga?.value || '');
    const regla = reglasPorBeneficio[beneficioId];

    if (!regla || !panelRegla) {
      panelRegla?.classList.add('hidden');
      tieneDocumentoVigentePrevio = false;
      if (nodoDocVigente) {
        nodoDocVigente.classList.add('hidden');
        nodoDocVigente.innerHTML = '';
      }
      if (contenedorTipoDoc) contenedorTipoDoc.innerHTML = '';
      if (inputArchivoSoporte) inputArchivoSoporte.value = '';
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
          id: 'precarga_tipo_documento_id',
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
      tieneDocumentoVigentePrevio = false;
      if (nodoDocVigente) {
        nodoDocVigente.classList.add('hidden');
        nodoDocVigente.innerHTML = '';
      }
      if (contenedorTipoDoc) contenedorTipoDoc.innerHTML = '';
      if (inputArchivoSoporte) inputArchivoSoporte.value = '';
    }

    panelRegla.classList.remove('hidden');
  };

  /**
   * Actualiza la URL remota del buscador de personas y el placeholder según el filtro de Empleado/Familiar.
   *
   * @returns {void}
   */
  const actualizarFiltroBuscadorPersonas = () => {
    const contenedorPersona = selectPersonaPrecarga?.closest('[data-custom-select]');
    if (!contenedorPersona || !selectPersonaPrecarga) return;

    const filtro = String(selectTipoPersonaPrecarga?.value || 'todos');
    contenedorPersona.dataset.remoteUrl =
      filtro === 'empleado' || filtro === 'familiar'
        ? `/api/select/personas?tipo_persona=${encodeURIComponent(filtro)}`
        : '/api/select/personas';

    const placeholder =
      filtro === 'empleado'
        ? 'Buscar empleado por nombre o cédula...'
        : filtro === 'familiar'
          ? 'Buscar familiar por nombre o cédula...'
          : 'Buscar empleado o familiar por nombre o cédula...';

    selectPersonaPrecarga.setAttribute('data-placeholder', placeholder);

    const opcionActual = selectPersonaPrecarga.options[selectPersonaPrecarga.selectedIndex];
    const tipoActual = opcionActual?.dataset?.tipoPersona || '';
    if (!opcionActual?.value || (filtro !== 'todos' && tipoActual !== filtro)) {
      reiniciarSelectPersonalizado(selectPersonaPrecarga, {
        dispararCambio: false,
        limpiarBuscador: true,
      });
    }
  };

  /**
   * Actualiza los beneficios disponibles en el modal de precarga según el tipo de persona elegida.
   *
   * @returns {void}
   */
  const sincronizarBeneficiosPorPersona = () => {
    const destinatario = obtenerDestinatarioModal();

    aplicarFiltroDestinatarioASelect({
      select: selectBeneficioPrecarga,
      catalogo: catalogoBeneficiosMeta,
      destinatario,
      placeholder: destinatario
        ? 'Seleccionar beneficio...'
        : 'Selecciona primero empleado o familiar...',
    });
  };

  selectTipoPersonaPrecarga?.addEventListener('change', () => {
    actualizarFiltroBuscadorPersonas();
    sincronizarBeneficiosPorPersona();
    consultarVigenciaPrevio();
  });

  selectPersonaPrecarga?.addEventListener('change', () => {
    sincronizarBeneficiosPorPersona();
    consultarVigenciaPrevio();
  });

  selectBeneficioPrecarga?.addEventListener('change', actualizarPanelRegla);

  actualizarFiltroBuscadorPersonas();
  sincronizarBeneficiosPorPersona();

  inicializarGestorPrecarga({
    idContador: 'contador-precarga-beneficios',
    idChkMaestro: 'chk-maestro-precarga-beneficios',
    idTabla: 'tabla-precarga-beneficios',
    selectorChkFila: '.chk-fila-precarga',
    idBtnAgregar: 'btn-agregar-persona-precarga',
    idBtnActualizar: 'btn-actualizar-precarga',
    idBtnAceptar: 'btn-aceptar-precarga',
    idBtnCancelar: 'btn-cancelar-precarga',
    selectorModalAgregar: '#modal-agregar-persona-precarga',
    idFormAgregar: 'form-agregar-persona-precarga',
    selectorModalConfirmarAceptar: '#modal-confirmar-aceptar-precarga',
    selectorModalConfirmarCancelar: '#modal-confirmar-cancelar-precarga',
    crearColumnas: columnasTablaPrecargaBeneficios,
    urlListar: '/api/beneficios/precarga',
    urlAgregar: '/api/beneficios/precarga/agregar',
    urlActualizar: '/api/beneficios/precarga/actualizar',
    urlAprobar: '/api/beneficios/precarga/aprobar',
    urlCancelar: '/api/beneficios/precarga/cancelar',
    urlRetorno: '/beneficios',
    claveCancelacion: 'listar-precarga-beneficios',
    campoIdFila: 'dtbeneficio_id',
    resetearAlAbrirAgregar: false,
    alAbrirAgregar: () => {
      if (selectTipoPersonaPrecarga) {
        actualizarOpcionesSelect(
          selectTipoPersonaPrecarga,
          OPCIONES_TIPO_BENEFICIARIO_PRECARGA,
          'todos'
        );
      }
      reiniciarSelectPersonalizado(selectPersonaPrecarga, {
        dispararCambio: false,
        limpiarBuscador: true,
      });
      if (inputArchivoSoporte) inputArchivoSoporte.value = '';
      tieneDocumentoVigentePrevio = false;
      actualizarFiltroBuscadorPersonas();
      sincronizarBeneficiosPorPersona();
      actualizarPanelRegla();
    },
    alActualizarContador: actualizarBadgeEstatusPrecarga,
    filtros: [filtroTipoPersona, filtroBeneficio, filtroDepartamento, filtroDependencia],
    obtenerParamsFiltro: () =>
      leerFiltros({
        tipoPersona: filtroTipoPersona,
        beneficio: filtroBeneficio,
        departamento: filtroDepartamento,
        dependencia: filtroDependencia,
      }),
    registrarFiltros: (recargar) => {
      filtroTipoPersona?.addEventListener('change', recargar);
      filtroBeneficio?.addEventListener('change', recargar);
      filtroDepartamento?.addEventListener('change', recargar);
      filtroDependencia?.addEventListener('change', recargar);
    },
    validarAgregar: (formAgregar) => {
      const personaId = Number(formAgregar?.elements?.persona_id?.value || 0);
      const beneficioId = Number(formAgregar?.elements?.beneficio_id?.value || 0);
      const tipoFiltro = String(formAgregar?.elements?.tipo_persona?.value || 'todos');
      const opcionSeleccionada = selectPersonaPrecarga?.options[selectPersonaPrecarga.selectedIndex];
      const tipoPersonaReal = opcionSeleccionada?.dataset?.tipoPersona || '';

      if (!personaId || !beneficioId) {
        return { valido: false, error: 'Selecciona una persona y un tipo de beneficio.' };
      }

      if (
        (tipoFiltro === 'empleado' || tipoFiltro === 'familiar') &&
        tipoPersonaReal &&
        tipoPersonaReal !== tipoFiltro
      ) {
        return {
          valido: false,
          error:
            tipoFiltro === 'empleado'
              ? 'La persona seleccionada no corresponde a un empleado titular.'
              : 'La persona seleccionada no corresponde a un familiar registrado.',
        };
      }

      const regla = reglasPorBeneficio[String(beneficioId)];
      const tieneArchivoAdjunto = Boolean(inputArchivoSoporte?.files && inputArchivoSoporte.files.length > 0);
      if (regla?.requiere_documento && !tieneArchivoAdjunto && !tieneDocumentoVigentePrevio) {
        return {
          valido: false,
          error: `Según ${regla.clausula}, este beneficio exige adjuntar el soporte documental obligatorio.`,
        };
      }

      const tipoEnviar =
        tipoFiltro === 'empleado' || tipoFiltro === 'familiar'
          ? tipoFiltro
          : tipoPersonaReal === 'empleado' || tipoPersonaReal === 'familiar'
            ? tipoPersonaReal
            : '';

      if (tieneArchivoAdjunto && formAgregar) {
        const formData = new FormData(formAgregar);
        formData.set('persona_id', String(personaId));
        formData.set('beneficio_id', String(beneficioId));
        if (tipoEnviar) {
          formData.set('tipo_persona', tipoEnviar);
        } else {
          formData.delete('tipo_persona');
        }
        return {
          valido: true,
          payload: formData,
        };
      }

      const payload = { persona_id: personaId, beneficio_id: beneficioId };
      if (tipoEnviar) {
        payload.tipo_persona = tipoEnviar;
      }

      return {
        valido: true,
        payload,
      };
    },
    mensajeErrorListar: 'No se pudo consultar la precarga de beneficios.',
    mensajeErrorAgregar: 'No se pudo agregar a la precarga.',
    mensajeOkAgregar: 'Persona agregada a la precarga.',
    mensajeErrorActualizar: 'No se pudieron guardar los cambios.',
    mensajeOkActualizar: 'Precarga actualizada correctamente.',
    mensajeSinSeleccion: 'No hay personas seleccionadas en la precarga para aprobar.',
    mensajeErrorAprobar: 'No se pudo aprobar la carga masiva.',
    mensajeOkAprobar: 'Carga masiva aprobada correctamente.',
    mensajeErrorCancelar: 'No se pudo cancelar la precarga.',
    mensajeOkCancelar: 'Precarga cancelada en su totalidad.',
  });
});

import { Solicitud } from "/js/class/Solicitud.js";
import { InputUI } from "/js/class/validator/InputUI.js";
import { InputValidador } from "/js/class/validator/InputValidador.js";
import {
  notificarErrorFormulario,
  notificarExitoFormulario,
} from "/js/components/alerta/alerta.js";
import { crearBadge } from "/js/components/badge/crearBadge.js";
import { abrirModalFamiliaresEmpleado } from "/js/components/modal/abrirModalFamiliaresEmpleado.js";
import { Modal } from "/js/components/modal/Modal.js";
import { renderTarjetaRecaudo } from "/js/components/recaudos/renderTarjetaRecaudo.js";
import {
  actualizarOpcionesSelect,
  crearMarkupSelectPersonalizado,
  inicializarSelectsPersonalizados,
} from "/js/components/select/selectPersonalizado.js";
import { mostrarToast } from "/js/components/toast/toast.js";
import { calcularEdadTexto } from "/js/utils/edadHelpers.js";
import {
  fechaVisualAIso,
  inicializarCampoFechaDobleFormato,
  inicializarRangoFechasDobleFormato,
  obtenerFechaHoyLocalIso,
  parsearFechaFlexible,
} from "/js/utils/formatearFecha.js";
import {
  cargarMunicipiosSelect,
  cargarParroquiasSelect,
} from "/js/utils/ubicacionSelects.js";

const OPERADORAS_TELEFONO = {
  "0412": "0412",
  "0416": "0416",
  "0424": "0424",
  "0422": "0422",
  "0414": "0414",
  "0243": "0243",
};

const REGEX_SOLO_TEXTO = /^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s]+$/;
const REGEX_TEXTO_NUMEROS = /^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ0-9\s]+$/;
let contadorFilasTelefono = 100;

// Recibe ninguno; sincroniza subtítulo y tarjeta de encabezado con nombre y código actuales.
const actualizarSubtituloEdicion = () => {
  const codigo = document.getElementById("codigo_empleado")?.value || "";
  const primerNombre = document.getElementById("primer_nombre")?.value || "";
  const primerApellido =
    document.getElementById("primer_apellido")?.value || "";
  const subtitulo = document.getElementById("subtitulo-editar-empleado");
  const codigoHeader = document.getElementById("codigo-empleado-header");

  if (codigoHeader) {
    codigoHeader.textContent = codigo.trim() || "SIN-COD";
  }
  if (subtitulo && (primerNombre || codigo)) {
    subtitulo.textContent =
      `Editando ficha de ${primerNombre} ${primerApellido} · Código ${codigo}.`.trim();
  }
};

// Recibe operadora, dígitos (7) y marca de emergencia; genera el HTML de una fila de teléfono dividida.
const crearFilaTelefonoHtml = (
  operadora = "",
  digitos = "",
  esEmergencia = false,
) => {
  contadorFilasTelefono += 1;
  const idSelect = `tel-operadora-din-${contadorFilasTelefono}`;
  const selectOperadoraHtml = crearMarkupSelectPersonalizado({
    id: idSelect,
    nombre: "telefonos_operadora[]",
    opciones: OPERADORAS_TELEFONO,
    valorSeleccionado: operadora,
    placeholder: "Cód.",
  });
  const completo = operadora && digitos ? `${operadora}-${digitos}` : "";
  const plantillaTelefono = document.getElementById("tpl-fila-telefono-empleado");

  if (plantillaTelefono instanceof HTMLTemplateElement) {
    const contenedorTemporal = document.createElement("div");
    contenedorTemporal.appendChild(plantillaTelefono.content.cloneNode(true));
    const fila = contenedorTemporal.querySelector("[data-fila-telefono]");
    const slotOperadora = contenedorTemporal.querySelector("[data-slot-select-operadora]");
    const inputDigitos = contenedorTemporal.querySelector(".input-telefono-digitos");
    const hiddenCompleto = contenedorTemporal.querySelector("[data-hidden-telefono-completo]");
    const hiddenEmergencia = contenedorTemporal.querySelector("[data-hidden-emergencia]");
    const checkEmergencia = contenedorTemporal.querySelector("[data-check-emergencia]");

    if (fila && esEmergencia) {
      fila.classList.remove("border-slate-200", "bg-slate-50");
      fila.classList.add("border-marca-200", "bg-marca-50");
    }
    if (slotOperadora) slotOperadora.innerHTML = selectOperadoraHtml;
    if (inputDigitos) inputDigitos.setAttribute("value", digitos);
    if (hiddenCompleto) hiddenCompleto.setAttribute("value", completo);
    if (hiddenEmergencia) hiddenEmergencia.setAttribute("value", esEmergencia ? "1" : "0");
    if (checkEmergencia && esEmergencia) checkEmergencia.setAttribute("checked", "");

    return contenedorTemporal.innerHTML;
  }

  return "";
};

const renderTarjetaRecaudoEmpleado = (recaudo) =>
  renderTarjetaRecaudo(recaudo, {
    prefijoId: "doc-emp",
    claseInput: "atlas-doc-input",
    esEdicion: true,
    mostrarBotonDirecto: true,
  });

const actualizarBadgesContadores = (resumen) => {
  if (!resumen) return;

  const badgeOblig = document.getElementById("badge-contador-obligatorios");
  const textoOblig = document.getElementById("texto-contador-obligatorios");
  const textoTotal = document.getElementById("texto-contador-totales");
  const completos = Boolean(resumen.completos);

  if (textoOblig) {
    textoOblig.textContent = `Obligatorios vigentes: ${resumen.obligatorios_cargados} / ${resumen.obligatorios_total}`;
  }
  if (textoTotal) {
    textoTotal.textContent = `Cargados totales: ${resumen.cargados_total} / ${resumen.total}`;
  }
  if (badgeOblig) {
    badgeOblig.classList.toggle("border-green-200", completos);
    badgeOblig.classList.toggle("bg-green-50", completos);
    badgeOblig.classList.toggle("text-green-800", completos);
    badgeOblig.classList.toggle("border-yellow-200", !completos);
    badgeOblig.classList.toggle("bg-yellow-50", !completos);
    badgeOblig.classList.toggle("text-yellow-900", !completos);
  }
};

// Recibe un input de dígitos telefónicos; restringe la entrada a máximo 7 dígitos numéricos.
const normalizarDigitosTelefono = (input) => {
  input.value = input.value.replace(/[^0-9]/g, "").slice(0, 7);
};

// Recibe una fila de teléfono; concatena operadora y dígitos con guion en el input oculto.
const sincronizarTelefonoFila = (fila) => {
  if (!fila) return;
  const selectOp = fila.querySelector('select[name="telefonos_operadora[]"]');
  const inputDig = fila.querySelector(".input-telefono-digitos");
  const hiddenCompleto = fila.querySelector("[data-hidden-telefono-completo]");
  if (!hiddenCompleto) return;

  const operadora = String(selectOp?.value || "").trim();
  const dig = String(inputDig?.value || "").trim();
  hiddenCompleto.value = operadora && dig ? `${operadora}-${dig}` : "";
};

// Recibe ninguno; configura las validaciones en vivo de datos personales, dirección y archivos.
const configurarValidaciones = () => {
  InputValidador.soloLetras(
    "#primer_nombre, #segundo_nombre, #primer_apellido, #segundo_apellido",
    {
      minimo: 2,
      limite: 100,
      requerido: true,
    },
  );
  InputValidador.soloNumeros("#cedula", {
    minimo: 6,
    limite: 9,
    requerido: true,
  });
  InputValidador.soloLetras("#nombre_urb", {
    minimo: 2,
    limite: 100,
    permitirNumeros: false,
    mensajeError: "Solo se permite texto en urbanización / sector",
  });
  InputValidador.soloLetras("#descripcion", {
    limite: 255,
    permitirNumeros: false,
    mensajeError: "Solo se permite texto en el punto de referencia",
  });
  InputValidador.soloLetras("#calle", {
    minimo: 2,
    limite: 30,
    permitirNumeros: true,
    requerido: true,
    mensajeError: "Solo se permiten letras y números en calle / avenida",
  });
  InputValidador.soloLetras("#piso_edificio", {
    minimo: 1,
    limite: 10,
    permitirNumeros: true,
    mensajeError: "Solo se permiten letras y números en piso / edificio",
  });
  InputValidador.soloLetras("#numero_vivienda", {
    minimo: 1,
    limite: 10,
    permitirNumeros: true,
    requerido: false,
    mensajeError: "Solo se permiten letras y números en número de vivienda",
  });
  InputValidador.correoElectronico("#correo");
  InputValidador.requerido("#formulario-editar-empleado select");
  InputValidador.archivo(".atlas-doc-input", { tamanoMaximoMB: 5 });
};

// Recibe el formulario de edición; valida dirección, teléfonos divididos y card de discapacidad antes de enviar.
const validarFormularioAntesDeEnviar = (formulario, listaTelefonos) => {
  const inputCodigo = document.getElementById("codigo_empleado");
  if (!String(inputCodigo?.value || "").trim()) {
    InputUI.establecerInvalido(inputCodigo, "El código de empleado es obligatorio");
    notificarErrorFormulario(formulario, "El código de empleado es obligatorio.");
    return false;
  }

  const selectVivienda = document.getElementById("vivienda");
  const tipoVivienda = String(selectVivienda?.value || "").trim();
  if (tipoVivienda !== "Casa" && tipoVivienda !== "Departamento") {
    InputUI.establecerInvalido(selectVivienda, "Seleccione Casa o Departamento");
    notificarErrorFormulario(formulario, "Selecciona un tipo de vivienda válido: Casa o Departamento.");
    return false;
  }

  const inputCalle = document.getElementById("calle");
  const calleVal = String(inputCalle?.value || "").trim();
  if (!calleVal || !REGEX_TEXTO_NUMEROS.test(calleVal)) {
    InputUI.establecerInvalido(inputCalle, "Solo texto y números");
    notificarErrorFormulario(formulario, "Calle / Avenida es obligatoria y solo permite texto y números.");
    return false;
  }

  const inputNumViv = document.getElementById("numero_vivienda");
  const numVivVal = String(inputNumViv?.value || "").trim();
  if (!numVivVal || !REGEX_TEXTO_NUMEROS.test(numVivVal)) {
    InputUI.establecerInvalido(inputNumViv, "Solo texto y números");
    notificarErrorFormulario(formulario, "Número de vivienda es obligatorio y solo permite texto y números.");
    return false;
  }

  if (tipoVivienda === "Departamento") {
    const inputUrb = document.getElementById("nombre_urb");
    const urbVal = String(inputUrb?.value || "").trim();
    if (!urbVal || !REGEX_SOLO_TEXTO.test(urbVal)) {
      InputUI.establecerInvalido(inputUrb, "Solo texto");
      notificarErrorFormulario(formulario, "Nombre de la urbanización es obligatorio para Departamento y solo permite texto.");
      return false;
    }

    const inputPiso = document.getElementById("piso_edificio");
    const pisoVal = String(inputPiso?.value || "").trim();
    if (!pisoVal || !REGEX_TEXTO_NUMEROS.test(pisoVal)) {
      InputUI.establecerInvalido(inputPiso, "Solo texto y números");
      notificarErrorFormulario(formulario, "Piso / Edificio es obligatorio para Departamento y solo permite texto y números.");
      return false;
    }
  }

  const inputDesc = document.getElementById("descripcion");
  const descVal = String(inputDesc?.value || "").trim();
  if (descVal && !REGEX_TEXTO_NUMEROS.test(descVal)) {
    InputUI.establecerInvalido(inputDesc, "Solo texto");
    notificarErrorFormulario(formulario, "El Punto de referencia / Descripción solo permite texto.");
    return false;
  }

  let errorTelefono = "";
  listaTelefonos?.querySelectorAll("[data-fila-telefono]").forEach((fila) => {
    sincronizarTelefonoFila(fila);
    const selectOp = fila.querySelector('select[name="telefonos_operadora[]"]');
    const inputDig = fila.querySelector(".input-telefono-digitos");
    const operadora = String(selectOp?.value || "").trim();
    const dig = String(inputDig?.value || "").trim();
    if (!operadora && !dig) return;
    if (!OPERADORAS_TELEFONO[operadora]) {
      errorTelefono = "Selecciona una operadora válida: 0412, 0416, 0424, 0422, 0414 o 0243.";
      if (selectOp) InputUI.establecerInvalido(selectOp, "Operadora requerida");
      return;
    }
    if (!/^\d{7}$/.test(dig)) {
      errorTelefono = "Cada teléfono debe tener exactamente 7 dígitos numéricos.";
      if (inputDig) InputUI.establecerInvalido(inputDig, "Debe tener 7 dígitos");
    }
  });
  if (errorTelefono) {
    notificarErrorFormulario(formulario, errorTelefono);
    return false;
  }

  if (document.getElementById("discapacidad_activa")?.value === "1") {
    const grado = String(document.getElementById("grado_discapacidad_id")?.value || "").trim();
    const carnet = String(document.getElementById("numero_carnet")?.value || "").trim();
    const entidad = String(document.getElementById("entidad_emisora")?.value || "").trim();
    const emision = fechaVisualAIso(
      document.getElementById("fecha_emision_carnet_iso")?.value ||
        document.getElementById("fecha_emision_carnet")?.value ||
        "",
    );
    const vencimiento = fechaVisualAIso(
      document.getElementById("fecha_vencimiento_carnet_iso")?.value ||
        document.getElementById("fecha_vencimiento_carnet")?.value ||
        "",
    );

    if (!grado || !carnet || !entidad) {
      notificarErrorFormulario(
        formulario,
        "Completa el grado de discapacidad, número de carnet CONAPDIS y entidad emisora.",
      );
      return false;
    }
    if (emision && vencimiento && vencimiento < emision) {
      notificarErrorFormulario(
        formulario,
        "La fecha de vencimiento del carnet no puede ser menor que la fecha de emisión.",
      );
      return false;
    }
  }

  return true;
};

document.addEventListener("DOMContentLoaded", () => {
  inicializarSelectsPersonalizados();
  const inputFechaNac = document.getElementById("fecha_nacimiento");
  const inputFechaNacIso = document.getElementById("fecha_nacimiento_iso");
  const inputEdadVisual = document.getElementById("edad_visual");

  // Recibe fecha opcional; recalcula y muestra la edad visual sin incluirla en el envío.
  const actualizarEdadVisual = (fechaOpcional = null) => {
    if (!inputEdadVisual) return;
    const valor =
      fechaOpcional !== null
        ? fechaOpcional
        : inputFechaNac
          ? inputFechaNac.value
          : inputFechaNacIso?.value || "";
    inputEdadVisual.value = calcularEdadTexto(valor);
  };

  inicializarCampoFechaDobleFormato(inputFechaNac || "#fecha_nacimiento", {
    inputIso: inputFechaNacIso,
    maxDate: obtenerFechaHoyLocalIso(),
    alSeleccionar: (fechaIso) => actualizarEdadVisual(fechaIso),
  });
  inputFechaNac?.addEventListener("change", () => actualizarEdadVisual());
  inputFechaNac?.addEventListener("input", () => actualizarEdadVisual());
  inputFechaNacIso?.addEventListener("change", () =>
    actualizarEdadVisual(inputFechaNacIso.value),
  );
  inicializarRangoFechasDobleFormato(
    "#fecha_emision_carnet",
    "#fecha_vencimiento_carnet",
  );
  actualizarSubtituloEdicion();
  configurarValidaciones();

  const formulario = document.getElementById("formulario-editar-empleado");
  const empleadoId = formulario?.dataset?.empleadoId;
  const btnVerFamiliares = document.getElementById(
    "btn-ver-familiares-empleado",
  );
  const nodoModalFamiliares = document.getElementById(
    "modal-familiares-empleado",
  );
  const modalFamiliares = nodoModalFamiliares
    ? new Modal(nodoModalFamiliares)
    : null;

  const obtenerDatosEmpleadoHeader = () => ({
    empleado_id: empleadoId,
    codigo_empleado:
      document.getElementById("codigo_empleado")?.value ||
      btnVerFamiliares?.dataset?.codigoEmpleado ||
      "",
    cedula: btnVerFamiliares?.dataset?.cedulaEmpleado || "",
    nombre_completo:
      [
        document.getElementById("primer_nombre")?.value,
        document.getElementById("segundo_nombre")?.value,
        document.getElementById("primer_apellido")?.value,
        document.getElementById("segundo_apellido")?.value,
      ]
        .filter(Boolean)
        .join(" ") ||
      btnVerFamiliares?.dataset?.nombreEmpleado ||
      "Trabajador",
  });

  btnVerFamiliares?.addEventListener("click", () => {
    if (modalFamiliares && empleadoId) {
      abrirModalFamiliaresEmpleado(
        modalFamiliares,
        obtenerDatosEmpleadoHeader(),
      );
    }
  });

  nodoModalFamiliares?.addEventListener("click", (evento) => {
    if (
      evento.target.closest("[data-reintentar-familiares]") &&
      modalFamiliares &&
      empleadoId
    ) {
      abrirModalFamiliaresEmpleado(
        modalFamiliares,
        obtenerDatosEmpleadoHeader(),
      );
    }
  });
  const selectEstado = document.getElementById("estado");
  const selectMunicipio = document.getElementById("municipio");
  const selectVivienda = document.getElementById("vivienda");
  const inputCodigoEmpleado = document.getElementById("codigo_empleado");
  const selectEstadoCivil = document.getElementById("estado_civil_id");
  const selectNivelAcademico = document.getElementById("nivel_academico_id");
  const selectCargo = document.getElementById("cargo_id");
  const listaTelefonos = document.getElementById("lista-telefonos-empleado");
  const btnAgregarTelefono = document.getElementById("btn-agregar-telefono");
  const contenedorRecaudos = document.getElementById(
    "contenedor-recaudos-empleado",
  );

  inputCodigoEmpleado?.addEventListener("input", actualizarSubtituloEdicion);

  // Recibe ninguno; muestra u oculta urbanización y piso/edificio según tipo de vivienda.
  const sincronizarCamposVivienda = () => {
    const esDepto = String(selectVivienda?.value || "").trim() === "Departamento";
    const camposDepto = document.querySelectorAll("[data-campo-departamento]");
    camposDepto.forEach((bloque) => {
      bloque.classList.toggle("hidden", !esDepto);
      const input = bloque.querySelector("input");
      if (!input) return;
      input.required = esDepto;
      if (!esDepto) {
        InputUI.establecerNeutral(input);
      }
    });
  };

  selectVivienda?.addEventListener("change", sincronizarCamposVivienda);
  sincronizarCamposVivienda();

  // --- Ubicación geográfica activa ---
  selectEstado?.addEventListener("change", async () => {
    const estadoId = selectEstado.value;
    actualizarOpcionesSelect("#parroquia_id", {});
    await cargarMunicipiosSelect({
      selector: "#municipio",
      estadoId,
      valorSeleccionado: "",
    });
  });

  selectMunicipio?.addEventListener("change", async () => {
    await cargarParroquiasSelect({
      selector: "#parroquia_id",
      municipioId: selectMunicipio.value,
      valorSeleccionado: "",
    });
  });

  // --- Gestión de múltiples teléfonos con máximo 1 de emergencia ---
  const sincronizarEstilosEmergencia = (checkActivo = null) => {
    listaTelefonos?.querySelectorAll("[data-fila-telefono]").forEach((fila) => {
      const check = fila.querySelector("[data-check-emergencia]");
      const hidden = fila.querySelector("[data-hidden-emergencia]");
      if (!check || !hidden) return;

      if (checkActivo && check !== checkActivo && checkActivo.checked) {
        check.checked = false;
      }

      const marcado = Boolean(check.checked);
      hidden.value = marcado ? "1" : "0";
      fila.classList.toggle("border-marca-200", marcado);
      fila.classList.toggle("bg-marca-50", marcado);
      fila.classList.toggle("border-slate-200", !marcado);
      fila.classList.toggle("bg-slate-50", !marcado);
    });
  };

  btnAgregarTelefono?.addEventListener("click", () => {
    if (!listaTelefonos) return;
    listaTelefonos.insertAdjacentHTML(
      "beforeend",
      crearFilaTelefonoHtml("", "", false),
    );
    const nuevaFila = listaTelefonos.lastElementChild;
    if (nuevaFila) inicializarSelectsPersonalizados(nuevaFila);
    window.lucide?.createIcons();
  });

  listaTelefonos?.addEventListener("input", (evento) => {
    const inputDig = evento.target.closest(".input-telefono-digitos");
    if (!inputDig) return;
    normalizarDigitosTelefono(inputDig);
    sincronizarTelefonoFila(inputDig.closest("[data-fila-telefono]"));
  });

  listaTelefonos?.addEventListener("change", (evento) => {
    const checkEmg = evento.target.closest("[data-check-emergencia]");
    if (checkEmg) sincronizarEstilosEmergencia(checkEmg);

    const selectOp = evento.target.closest('select[name="telefonos_operadora[]"]');
    if (selectOp) sincronizarTelefonoFila(selectOp.closest("[data-fila-telefono]"));
  });

  listaTelefonos?.addEventListener("click", (evento) => {
    const btnEliminar = evento.target.closest("[data-eliminar-telefono]");
    if (!btnEliminar || !listaTelefonos) return;

    const filas = listaTelefonos.querySelectorAll("[data-fila-telefono]");
    const fila = btnEliminar.closest("[data-fila-telefono]");
    if (!fila) return;

    if (filas.length <= 1) {
      const selectOp = fila.querySelector('select[name="telefonos_operadora[]"]');
      const inputDig = fila.querySelector(".input-telefono-digitos");
      const check = fila.querySelector("[data-check-emergencia]");
      if (selectOp) actualizarOpcionesSelect(selectOp, OPERADORAS_TELEFONO, "");
      if (inputDig) inputDig.value = "";
      if (check) check.checked = false;
      sincronizarTelefonoFila(fila);
      sincronizarEstilosEmergencia();
      return;
    }

    fila.remove();
  });

  // --- Re-evaluación dinámica de recaudos y subida con regla de vigencia ---
  const refrescarRecaudosEmpleado = async () => {
    if (!empleadoId || !contenedorRecaudos) return;

    const res = await Solicitud.get(`/api/empleados/recaudos/${empleadoId}`, {
      params: {
        estado_civil_id: selectEstadoCivil?.value || "",
        nivel_academico_id: selectNivelAcademico?.value || "",
        cargo_id: selectCargo?.value || "",
      },
      claveCancelacion: "recaudos-editar-empleado",
    });

    if (res.aborted || !res.ok || !res.data?.ok) return;

    const lista = Array.isArray(res.data.data?.recaudos)
      ? res.data.data.recaudos
      : [];
    const resumen = res.data.data?.resumen;

    contenedorRecaudos.innerHTML = lista
      .map(renderTarjetaRecaudoEmpleado)
      .join("");
    actualizarBadgesContadores(resumen);
    InputValidador.archivo(".atlas-doc-input", { tamanoMaximoMB: 5 });
    window.lucide?.createIcons();
  };

  selectEstadoCivil?.addEventListener("change", refrescarRecaudosEmpleado);
  selectNivelAcademico?.addEventListener("change", refrescarRecaudosEmpleado);
  selectCargo?.addEventListener("change", refrescarRecaudosEmpleado);

  contenedorRecaudos?.addEventListener("change", (evento) => {
    const inputDoc = evento.target.closest(".atlas-doc-input");
    if (!inputDoc) return;
    const card = inputDoc.closest("[data-recaudo-card]");
    const btnDirecto = card?.querySelector("[data-subir-documento-directo]");
    if (!btnDirecto) return;
    const tieneArchivo = Boolean(inputDoc.files && inputDoc.files.length > 0);
    btnDirecto.classList.toggle("hidden", !tieneArchivo);
    btnDirecto.classList.toggle("inline-flex", tieneArchivo);
  });

  contenedorRecaudos?.addEventListener("click", async (evento) => {
    const btnDirecto = evento.target.closest("[data-subir-documento-directo]");
    if (!btnDirecto || !empleadoId) return;

    const tipoId = btnDirecto.dataset.subirDocumentoDirecto;
    const card = btnDirecto.closest("[data-recaudo-card]");
    const inputDoc = card?.querySelector(".atlas-doc-input");
    const archivo = inputDoc?.files?.[0];
    if (!archivo || !tipoId) return;

    btnDirecto.disabled = true;
    const formData = new FormData();
    formData.append("empleado_id", empleadoId);
    formData.append("tipo_documento_id", tipoId);
    formData.append("archivo", archivo);

    try {
      const res = await Solicitud.post("/api/documentos", formData);
      if (!res.ok || !res.data?.ok) {
        mostrarToast("error", res.message || "No se pudo cargar el documento.");
        return;
      }

      mostrarToast(
        "success",
        "Documento actualizado como Vigente; el anterior pasó a No vigente.",
      );
      await refrescarRecaudosEmpleado();
    } finally {
      btnDirecto.disabled = false;
    }
  });

  // --- Envío general del formulario ---
  let enviando = false;

  formulario?.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    if (enviando) return;

    if (!empleadoId) {
      notificarErrorFormulario(
        formulario,
        "No se encontró el identificador del trabajador a actualizar.",
      );
      return;
    }

    if (!validarFormularioAntesDeEnviar(formulario, listaTelefonos)) {
      return;
    }

    const marcadosEmergencia =
      listaTelefonos?.querySelectorAll("[data-check-emergencia]:checked")
        ?.length || 0;
    if (marcadosEmergencia > 1) {
      notificarErrorFormulario(
        formulario,
        "Solo puedes marcar 1 teléfono de emergencia.",
      );
      return;
    }

    const btnSubmit = formulario.querySelector('button[type="submit"]');
    const textoSpan = btnSubmit?.querySelector("span");
    const textoOriginal = textoSpan?.textContent || "Actualizar Empleado";

    enviando = true;
    if (btnSubmit) btnSubmit.disabled = true;
    if (textoSpan) textoSpan.textContent = "Guardando...";

    try {
      const res = await Solicitud.post(
        `/api/empleados/${empleadoId}`,
        new FormData(formulario),
      );
      if (!res.ok || !res.data?.ok) {
        notificarErrorFormulario(
          formulario,
          res.message || "No se pudo actualizar el trabajador.",
        );
        return;
      }

      notificarExitoFormulario(
        formulario,
        res.data.message || "Datos del trabajador actualizados correctamente.",
      );
      setTimeout(() => {
        window.location.reload();
      }, 650);
    } finally {
      enviando = false;
      if (btnSubmit) btnSubmit.disabled = false;
      if (textoSpan) textoSpan.textContent = textoOriginal;
    }
  });
});

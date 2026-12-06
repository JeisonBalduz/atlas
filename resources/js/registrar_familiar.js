import { Solicitud } from "/js/class/Solicitud.js";
import { InputUI } from "/js/class/validator/InputUI.js";
import { InputValidador } from "/js/class/validator/InputValidador.js";
import {
  limpiarAlertaFormulario,
  notificarErrorFormulario,
  notificarExitoFormulario,
} from "/js/components/alerta/alerta.js";
import { crearBadge } from "/js/components/badge/crearBadge.js";
import { renderTarjetaRecaudo } from "/js/components/recaudos/renderTarjetaRecaudo.js";
import {
  inicializarSelectsPersonalizados,
  reiniciarSelectPersonalizado,
} from "/js/components/select/selectPersonalizado.js";
import { calcularEdadTexto } from "/js/utils/edadHelpers.js";
import {
  inicializarCampoFechaDobleFormato,
  inicializarRangoFechasDobleFormato,
  obtenerFechaHoyLocalIso,
  parsearFechaFlexible,
} from "/js/utils/formatearFecha.js";
import {
  esParentescoHijoSeleccionado,
  filtrarRecaudosPorDiscapacidad,
  filtrarRecaudosPorNivelEducativo,
  sincronizarBloqueNivelEducativo,
  sincronizarGeneroConParentesco,
  sincronizarPanelDiscapacidad,
  sincronizarReglaCedulaMenor,
  sincronizarVisibilidadTomoFolio,
  validarBloqueDiscapacidadFamiliar,
  validarConcordanciaGeneroParentesco,
} from "/js/utils/reglasFamiliar.js";

const renderTarjetaRecaudoFamiliar = (recaudo) =>
  renderTarjetaRecaudo(recaudo, {
    prefijoId: "doc-fam",
    claseInput: "atlas-doc-fam-input",
    esEdicion: false,
    mostrarBotonDirecto: false,
  });

const renderRecaudosFamiliar = (lista) => {
  if (!Array.isArray(lista) || lista.length === 0) {
    return `
      <p class="col-span-full rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-zinc-500">
        Selecciona un parentesco arriba para cargar los campos de documentos correspondientes.
      </p>`;
  }
  return lista.map(renderTarjetaRecaudoFamiliar).join("");
};

const leerMapaRecaudos = (formulario) => {
  if (!formulario?.dataset?.recaudosParentesco) return {};
  try {
    return JSON.parse(formulario.dataset.recaudosParentesco) || {};
  } catch {
    return {};
  }
};

// Recibe el formulario; lee el descriptor JSON del recaudo único de discapacidad desde data-recaudo-discapacidad.
const leerRecaudoDiscapacidadBase = (formulario) => {
  if (!formulario?.dataset?.recaudoDiscapacidad) return null;
  try {
    return JSON.parse(formulario.dataset.recaudoDiscapacidad) || null;
  } catch {
    return null;
  }
};

// Recibe el formulario; valida campos obligatorios visibles, concordancia género-parentesco y discapacidad.
const validarCamposRequeridos = (formulario, generoTitular = "") => {
  let valido = true;
  formulario.querySelectorAll("[required]").forEach((campo) => {
    if (campo.closest(".hidden")) return;
    if (!String(campo.value || "").trim()) {
      InputUI.establecerInvalido(campo, "Este campo es obligatorio");
      valido = false;
    }
  });

  if (!valido) {
    notificarErrorFormulario(
      formulario,
      "Completa todos los campos obligatorios del familiar.",
    );
    return false;
  }

  const selectParentesco = formulario.querySelector("#parentesco_id");
  const selectGenero = formulario.querySelector("#genero");
  const errorGenero = validarConcordanciaGeneroParentesco(
    selectParentesco,
    selectGenero,
    generoTitular,
  );
  if (errorGenero) {
    InputUI.establecerInvalido(selectGenero, errorGenero);
    notificarErrorFormulario(formulario, errorGenero);
    return false;
  }

  const errorDisc = validarBloqueDiscapacidadFamiliar(formulario);
  if (errorDisc) {
    notificarErrorFormulario(formulario, errorDisc);
    return false;
  }

  return true;
};

// Recibe ninguno; configura las validaciones en tiempo real de nombre, cédula, tomo y folio.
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
    requerido: false,
  });
  InputValidador.soloNumeros("#tomo, #folio", {
    minimo: 1,
    limite: 6,
    requerido: false,
  });
  InputValidador.requerido(
    "#formulario-registrar-familiar select, #fecha_nacimiento",
  );
};

document.addEventListener("DOMContentLoaded", () => {
  inicializarSelectsPersonalizados();
  configurarValidaciones();

  const selectEmpleado = document.getElementById("empleado_id");
  const selectParentesco = document.getElementById("parentesco_id");
  const selectGenero = document.getElementById("genero");
  const inputFechaNac = document.getElementById("fecha_nacimiento");
  const inputFechaNacIso = document.getElementById("fecha_nacimiento_iso");
  const inputEdadVisual = document.getElementById("edad_familiar");
  const inputCedula = document.getElementById("cedula");
  const avisoCedulaMenor = document.getElementById("aviso-cedula-menor");
  const inputTomo = document.getElementById("tomo");
  const inputFolio = document.getElementById("folio");
  const bloquesTomoFolio = Array.from(
    document.querySelectorAll("[data-bloque-tomo-folio]"),
  );
  const bloqueParentesco = document.querySelector("[data-bloque-parentesco]");
  const bloqueNivelEducativo = document.querySelector("[data-bloque-nivel-educativo]");
  const selectNivelEducativo = document.getElementById("nivel_educativo");
  const btnToggleDisc = document.getElementById("btn-toggle-discapacidad-familiar");
  const inputTieneDisc = document.getElementById("tiene_discapacidad");
  const panelDisc = document.getElementById("panel-discapacidad-familiar");
  const camposRequeridosDisc = [
    document.getElementById("grado_discapacidad_id"),
    document.getElementById("numero_carnet"),
    document.getElementById("entidad_emisora"),
  ];
  const contenedorRecaudos = document.getElementById(
    "contenedor-recaudos-familiar",
  );
  const tarjetaTitular = document.getElementById("tarjeta-resumen-titular");
  const formulario = document.getElementById("formulario-registrar-familiar");
  const recaudosPorParentesco = leerMapaRecaudos(formulario);
  const recaudoDiscapacidadBase = leerRecaudoDiscapacidadBase(formulario);
  let generoTitularActual = "";

  // Recibe el ID de parentesco; renderiza los recaudos filtrando el documento de discapacidad según estado activo.
  const actualizarRecaudos = (parentescoId) => {
    if (!contenedorRecaudos) return;
    const base = recaudosPorParentesco[String(parentescoId || "")] || [];
    const tieneDiscapacidad = inputTieneDisc?.value === "1";
    const conDiscapacidad =
      base.length > 0
        ? filtrarRecaudosPorDiscapacidad(
            base,
            tieneDiscapacidad,
            recaudoDiscapacidadBase,
          )
        : [];
    const lista = filtrarRecaudosPorNivelEducativo(
      conDiscapacidad,
      esParentescoHijoSeleccionado(selectParentesco),
      selectNivelEducativo?.value || "",
    );
    contenedorRecaudos.innerHTML = renderRecaudosFamiliar(lista);
    if (Array.isArray(lista) && lista.length > 0) {
      InputValidador.archivo(".atlas-doc-fam-input", { tamanoMaximoMB: 5 });
    }
  };

  const actualizarEdadVisual = () => {
    if (!inputEdadVisual) return;
    inputEdadVisual.value = calcularEdadTexto(
      inputFechaNacIso?.value || inputFechaNac?.value || "",
    );
  };

  // Recibe ninguno; aplica regla de cédula para < 9 años, edad visual, visibilidad de tomo/folio y recaudos.
  const sincronizarReglasDinamicas = () => {
    actualizarEdadVisual();
    sincronizarReglaCedulaMenor({
      inputFecha: inputFechaNacIso || inputFechaNac,
      inputCedula,
      avisoCedula: avisoCedulaMenor,
    });
    sincronizarVisibilidadTomoFolio({
      selectParentesco,
      bloquesTomoFolio,
      inputTomo,
      inputFolio,
    });
    sincronizarBloqueNivelEducativo({
      selectParentesco,
      bloqueParentesco,
      bloqueNivelEducativo,
      selectNivelEducativo,
      alOcultar: () => reiniciarSelectPersonalizado(selectNivelEducativo),
    });
    sincronizarGeneroConParentesco({
      selectParentesco,
      selectGenero,
      generoTitular: generoTitularActual,
    });
  };

  inicializarCampoFechaDobleFormato(inputFechaNac, {
    inputIso: inputFechaNacIso,
    maxDate: obtenerFechaHoyLocalIso(),
    alSeleccionar: sincronizarReglasDinamicas,
  });
  inicializarRangoFechasDobleFormato(
    "#fecha_emision_carnet",
    "#fecha_vencimiento_carnet",
  );

  const cargarResumenTitular = async (empleadoId) => {
    if (!empleadoId) {
      generoTitularActual = "";
      tarjetaTitular?.classList.add("hidden");
      sincronizarGeneroConParentesco({
        selectParentesco,
        selectGenero,
        generoTitular: generoTitularActual,
      });
      return;
    }

    const res = await Solicitud.get(`/api/empleados/${empleadoId}`, {
      claveCancelacion: "resumen-titular",
      cacheTtlMs: 60000,
    });

    if (res.aborted) return;
    if (!res.ok || !res.data?.ok || !res.data?.data) {
      generoTitularActual = "";
      tarjetaTitular?.classList.add("hidden");
      sincronizarGeneroConParentesco({
        selectParentesco,
        selectGenero,
        generoTitular: generoTitularActual,
      });
      return;
    }

    const emp = res.data.data;
    const persona = emp.persona || {};
    generoTitularActual = String(persona.genero || "");
    const cedula =
      persona.nacionalidad && persona.cedula
        ? `${String(persona.nacionalidad).toUpperCase()}-${persona.cedula}`
        : "—";

    document.getElementById("titular-nombre").textContent =
      emp.nombre_completo || `Empleado #${empleadoId}`;
    document.getElementById("titular-cedula").textContent = cedula;
    document.getElementById("titular-codigo").textContent =
      emp.codigo_empleado || "—";
    document.getElementById("titular-cargo").textContent =
      [emp.cargo, emp.departamento].filter(Boolean).join(" · ") ||
      "Sin asignar";
    tarjetaTitular?.classList.remove("hidden");
    sincronizarGeneroConParentesco({
      selectParentesco,
      selectGenero,
      generoTitular: generoTitularActual,
    });
  };

  selectParentesco?.addEventListener("change", () => {
    sincronizarReglasDinamicas();
    actualizarRecaudos(selectParentesco.value);
  });
  selectNivelEducativo?.addEventListener("change", () => {
    actualizarRecaudos(selectParentesco?.value);
  });
  inputFechaNac?.addEventListener("change", sincronizarReglasDinamicas);
  inputFechaNac?.addEventListener("input", sincronizarReglasDinamicas);

  btnToggleDisc?.addEventListener("click", () => {
    const proximo = inputTieneDisc?.value !== "1";
    sincronizarPanelDiscapacidad({
      activo: proximo,
      inputHiddenActivo: inputTieneDisc,
      panelDiscapacidad: panelDisc,
      botonToggle: btnToggleDisc,
      camposRequeridos: camposRequeridosDisc,
    });
    actualizarRecaudos(selectParentesco?.value);
  });

  sincronizarReglasDinamicas();
  if (selectParentesco?.value) actualizarRecaudos(selectParentesco.value);

  selectEmpleado?.addEventListener("change", () =>
    cargarResumenTitular(selectEmpleado.value),
  );
  if (selectEmpleado?.value) cargarResumenTitular(selectEmpleado.value);

  let enviando = false;

  formulario?.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    if (enviando || !validarCamposRequeridos(formulario, generoTitularActual)) return;

    const btnSubmit = formulario.querySelector('button[type="submit"]');
    const textoSpan = btnSubmit?.querySelector("span");
    const textoOriginal = textoSpan?.textContent || "Guardar Familiar";

    enviando = true;
    if (btnSubmit) btnSubmit.disabled = true;
    if (textoSpan) textoSpan.textContent = "Guardando...";

    try {
      const res = await Solicitud.post(
        "/api/familiares",
        new FormData(formulario),
      );
      if (!res.ok || !res.data?.ok) {
        notificarErrorFormulario(
          formulario,
          res.message || "No se pudo registrar el familiar.",
        );
        return;
      }

      notificarExitoFormulario(
        formulario,
        res.data.message || "Familiar registrado correctamente.",
      );
      setTimeout(() => {
        window.location.href = "/empleado/registros/familiar";
      }, 650);
    } finally {
      enviando = false;
      if (btnSubmit) btnSubmit.disabled = false;
      if (textoSpan) textoSpan.textContent = textoOriginal;
    }
  });

  document
    .getElementById("btn-limpiar-familiar")
    ?.addEventListener("click", () => {
      limpiarAlertaFormulario(formulario);
      generoTitularActual = "";
      if (inputEdadVisual) inputEdadVisual.value = "";
      tarjetaTitular?.classList.add("hidden");
      sincronizarPanelDiscapacidad({
        activo: false,
        inputHiddenActivo: inputTieneDisc,
        panelDiscapacidad: panelDisc,
        botonToggle: btnToggleDisc,
        camposRequeridos: camposRequeridosDisc,
      });
      setTimeout(() => {
        reiniciarSelectPersonalizado(selectNivelEducativo);
        sincronizarReglasDinamicas();
        actualizarRecaudos(selectParentesco?.value);
      }, 0);
    });
});

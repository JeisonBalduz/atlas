import { InputUI } from "/js/class/validator/InputUI.js";
import { actualizarOpcionesSelect } from "/js/components/select/selectPersonalizado.js";
import { calcularEdadAnios } from "/js/utils/edadHelpers.js";
import { fechaVisualAIso } from "/js/utils/formatearFecha.js";

// Recibe un elemento <select> de parentesco; retorna true solo si corresponde a Hijo o Hija.
export const esParentescoHijo = (selectParentesco) => {
  if (!selectParentesco) return true;
  const valor = String(selectParentesco.value || "").trim();
  if (!valor) return true;

  const opcion = selectParentesco.options?.[selectParentesco.selectedIndex];
  const etiqueta = String(opcion?.textContent || "").trim().toLowerCase();
  if (etiqueta) {
    if (/^hij[oa]\b/.test(etiqueta)) return true;
    if (/(padre|madre|cónyuge|conyuge|espos|pareja|herman|abuel|t[ií]o|suegr)/.test(etiqueta)) {
      return false;
    }
  }

  return valor === "3" || valor === "4";
};

// Recibe los recaudos del parentesco, estado de discapacidad y recaudo base ID 10; filtra u agrega el recaudo de discapacidad.
export const filtrarRecaudosPorDiscapacidad = (
  listaRecaudos,
  tieneDiscapacidad,
  recaudoDiscapacidadBase = null,
) => {
  const base = Array.isArray(listaRecaudos) ? listaRecaudos : [];
  const sinDiscapacidad = base.filter((rec) => Number(rec.tipo_documento_id) !== 10);

  if (!tieneDiscapacidad) {
    return sinDiscapacidad;
  }

  const existenteEnLista = base.find((rec) => Number(rec.tipo_documento_id) === 10);
  const recaudoDisc = existenteEnLista || recaudoDiscapacidadBase || {
    tipo_documento_id: 10,
    etiqueta: "Certificado CONAPDIS / Informe Médico IVSS",
    obligatorio: false,
    motivo: "Opcional · Soporte único de discapacidad registrada CONAPDIS o IVSS",
    es_titular: false,
    cargado: false,
  };

  return [
    ...sinDiscapacidad,
    {
      ...recaudoDisc,
      etiqueta: "Certificado CONAPDIS / Informe Médico IVSS",
      obligatorio: false,
    },
  ];
};

// Recibe el input de fecha y los nodos de cédula; hace opcional la cédula para menores de 9 años.
export const sincronizarReglaCedulaMenor = ({ inputFecha, inputCedula, avisoCedula }) => {
  if (!inputCedula) return false;
  const edad = calcularEdadAnios(inputFecha?.value);
  const esMenorDeNueve = edad !== null && edad < 9;

  inputCedula.required = !esMenorDeNueve;
  if (esMenorDeNueve) {
    inputCedula.placeholder = "Opcional para menores de 9 años: se genera por Tomo/Folio";
    if (!String(inputCedula.value || "").trim()) {
      InputUI.establecerNeutral(inputCedula);
    }
  } else {
    inputCedula.placeholder = "Número de cédula";
  }

  avisoCedula?.classList.toggle("hidden", !esMenorDeNueve);
  return esMenorDeNueve;
};

// Recibe el select de parentesco y bloques de tomo/folio; oculta y desactiva obligatoriedad para no hijos.
export const sincronizarVisibilidadTomoFolio = ({
  selectParentesco,
  bloquesTomoFolio,
  inputTomo,
  inputFolio,
}) => {
  const mostrar = esParentescoHijo(selectParentesco);

  bloquesTomoFolio.forEach((nodo) => {
    nodo?.classList.toggle("grid", mostrar);
    nodo?.classList.toggle("hidden", !mostrar);
  });
  [inputTomo, inputFolio].forEach((campo) => {
    if (!campo) return;
    campo.required = mostrar;
    if (!mostrar) {
      InputUI.establecerNeutral(campo);
    }
  });

  return mostrar;
};

// Recibe los elementos del apartado de discapacidad; alterna visibilidad, estado oculto y obligatoriedad.
export const sincronizarPanelDiscapacidad = ({
  activo,
  inputHiddenActivo,
  panelDiscapacidad,
  botonToggle,
  camposRequeridos = [],
}) => {
  const estaActivo = Boolean(activo);
  if (inputHiddenActivo) inputHiddenActivo.value = estaActivo ? "1" : "0";
  panelDiscapacidad?.classList.toggle("grid", estaActivo);
  panelDiscapacidad?.classList.toggle("hidden", !estaActivo);

  if (botonToggle) {
    const spanTexto = botonToggle.querySelector("[data-texto-toggle-disc]");
    if (spanTexto) {
      spanTexto.textContent = estaActivo ? "Ocultar discapacidad" : "Asignar discapacidad";
    }
    botonToggle.classList.toggle("bg-marca", !estaActivo);
    botonToggle.classList.toggle("hover:bg-marca-700", !estaActivo);
    botonToggle.classList.toggle("focus:ring-marca-500", !estaActivo);
    botonToggle.classList.toggle("bg-red-600", estaActivo);
    botonToggle.classList.toggle("hover:bg-red-700", estaActivo);
    botonToggle.classList.toggle("focus:ring-red-500", estaActivo);
    botonToggle.classList.add("text-white");
  }

  camposRequeridos.forEach((campo) => {
    if (!campo) return;
    campo.required = estaActivo;
    if (!estaActivo) {
      InputUI.establecerNeutral(campo);
    }
  });

  return estaActivo;
};

// Recibe el formulario del familiar; valida los campos de discapacidad cuando está activada.
export const validarBloqueDiscapacidadFamiliar = (formulario) => {
  if (formulario?.querySelector("#tiene_discapacidad")?.value !== "1") {
    return null;
  }

  const grado = String(formulario.querySelector("#grado_discapacidad_id")?.value || "").trim();
  const carnet = String(formulario.querySelector("#numero_carnet")?.value || "").trim();
  const entidad = String(formulario.querySelector("#entidad_emisora")?.value || "").trim();
  const emision = fechaVisualAIso(
    formulario.querySelector("#fecha_emision_carnet_iso")?.value ||
      formulario.querySelector("#fecha_emision_carnet")?.value ||
      "",
  );
  const vencimiento = fechaVisualAIso(
    formulario.querySelector("#fecha_vencimiento_carnet_iso")?.value ||
      formulario.querySelector("#fecha_vencimiento_carnet")?.value ||
      "",
  );

  if (!grado || !carnet || !entidad) {
    return "Completa el grado de discapacidad, número de carnet CONAPDIS y entidad emisora.";
  }
  if (emision && vencimiento && vencimiento < emision) {
    return "La fecha de vencimiento del carnet no puede ser menor que la fecha de emisión.";
  }

  return null;
};

const METADATA_NIVEL_EDUCATIVO = {
  Primaria: {
    etiqueta: "Constancia de Estudio — Primaria",
    motivo: "Opcional · Constancia de estudio o inscripción de educación primaria.",
  },
  Secundaria: {
    etiqueta: "Constancia de Estudio — Secundaria",
    motivo: "Opcional · Constancia de estudio o inscripción de educación secundaria/media.",
  },
  Universidad: {
    etiqueta: "Constancia de Estudio — Universidad",
    motivo: "Opcional · Constancia de estudio o inscripción universitaria (hasta 27 años).",
  },
};

// Retorna true únicamente si el usuario seleccionó explícitamente Hijo o Hija.
export const esParentescoHijoSeleccionado = (selectParentesco) => {
  if (!selectParentesco) return false;
  const valor = String(selectParentesco.value || "").trim();
  if (!valor) return false;
  return esParentescoHijo(selectParentesco);
};

// Muestra u oculta el selector de Nivel Educativo solo cuando el parentesco es Hijo o Hija.
export const sincronizarBloqueNivelEducativo = ({
  selectParentesco,
  bloqueParentesco = null,
  bloqueNivelEducativo,
  selectNivelEducativo,
  alOcultar = null,
}) => {
  const mostrar = esParentescoHijoSeleccionado(selectParentesco);
  bloqueNivelEducativo?.classList.toggle("hidden", !mostrar);
  bloqueParentesco?.classList.toggle("sm:col-span-2", !mostrar);

  if (selectNivelEducativo) {
    selectNivelEducativo.required = mostrar;
    selectNivelEducativo.disabled = !mostrar;
    if (!mostrar) {
      if (selectNivelEducativo.value) {
        selectNivelEducativo.value = "";
        if (typeof alOcultar === "function") alOcultar();
      }
      InputUI.establecerNeutral(selectNivelEducativo);
    }
  }

  return mostrar;
};

// Filtra/personaliza el recaudo de Constancia de Estudio (tipo_documento_id = 6) según el nivel educativo elegido.
// Siempre garantiza obligatorio: false. Si es 'Ninguno' o vacío, oculta el campo de documento de estudio.
export const filtrarRecaudosPorNivelEducativo = (
  listaRecaudos,
  esHijo,
  nivelEducativo,
) => {
  const base = Array.isArray(listaRecaudos) ? listaRecaudos : [];
  const sinEstudio = base.filter((rec) => Number(rec.tipo_documento_id) !== 6);

  if (!esHijo) {
    return base;
  }

  const nivel = String(nivelEducativo || "").trim();
  const meta = METADATA_NIVEL_EDUCATIVO[nivel];
  if (!meta) {
    // 'Ninguno' o sin seleccionar: no muestra campo de documento escolar
    return sinEstudio;
  }

  const existente = base.find((rec) => Number(rec.tipo_documento_id) === 6);
  const recaudoEstudio = {
    ...(existente || {
      tipo_documento_id: 6,
      nombre: "Constancia de Estudio",
      grupo: "familiar",
      es_titular: false,
      cargado: false,
    }),
    tipo_documento_id: 6,
    etiqueta: meta.etiqueta,
    motivo: meta.motivo,
    condicion: meta.motivo,
    obligatorio: false,
  };

  return [...sinEstudio, recaudoEstudio];
};

// Normaliza valores de género ('M'/'Masculino' -> 'Masculino', 'F'/'Femenino' -> 'Femenino').
export const normalizarGeneroTexto = (genero) => {
  const limpio = String(genero || "").trim().toLowerCase();
  if (limpio === "m" || limpio === "masculino") return "Masculino";
  if (limpio === "f" || limpio === "femenino") return "Femenino";
  return "";
};

// Determina el género obligatorio según el parentesco seleccionado y, en Cónyuge, el género del titular.
export const resolverGeneroEsperadoParentesco = (selectParentesco, generoTitular = "") => {
  if (!selectParentesco) return { esperado: "", etiqueta: "", motivo: "" };
  const valor = String(selectParentesco.value || "").trim();
  if (!valor) return { esperado: "", etiqueta: "", motivo: "" };

  const opcion = selectParentesco.options?.[selectParentesco.selectedIndex];
  const etiqueta = String(opcion?.textContent || "").trim();
  const clave = etiqueta.toLowerCase();

  if (/^(madre|hija|hermana)$/i.test(clave) || ["1", "4", "7"].includes(valor)) {
    return {
      esperado: "Femenino",
      etiqueta: etiqueta || "seleccionado",
      motivo: `El género debe ser Femenino cuando el parentesco es ${etiqueta || "seleccionado"}.`,
    };
  }

  if (/^(padre|hijo|hermano)$/i.test(clave) || ["2", "3", "5"].includes(valor)) {
    return {
      esperado: "Masculino",
      etiqueta: etiqueta || "seleccionado",
      motivo: `El género debe ser Masculino cuando el parentesco es ${etiqueta || "seleccionado"}.`,
    };
  }

  if (clave.includes("nyug") || valor === "6") {
    const titularNorm = normalizarGeneroTexto(generoTitular);
    if (titularNorm === "Masculino") {
      return {
        esperado: "Femenino",
        etiqueta: etiqueta || "Cónyuge",
        motivo: "Para un trabajador de género Masculino, el cónyuge debe ser Femenino.",
      };
    }
    if (titularNorm === "Femenino") {
      return {
        esperado: "Masculino",
        etiqueta: etiqueta || "Cónyuge",
        motivo: "Para una trabajadora de género Femenino, el cónyuge debe ser Masculino.",
      };
    }
  }

  return { esperado: "", etiqueta, motivo: "" };
};

// Sincroniza las opciones y selección del select #genero según el parentesco y género del trabajador titular.
export const sincronizarGeneroConParentesco = ({
  selectParentesco,
  selectGenero,
  generoTitular = "",
}) => {
  if (!selectGenero) return "";
  const { esperado } = resolverGeneroEsperadoParentesco(selectParentesco, generoTitular);

  if (esperado === "Femenino" || esperado === "Masculino") {
    actualizarOpcionesSelect(selectGenero, { [esperado]: esperado }, esperado);
    InputUI.establecerValido(selectGenero);
    return esperado;
  }

  actualizarOpcionesSelect(
    selectGenero,
    { Masculino: "Masculino", Femenino: "Femenino" },
    "",
  );
  InputUI.establecerNeutral(selectGenero);
  return "";
};

// Valida que el género seleccionado concuerde con el parentesco y el género del trabajador titular.
export const validarConcordanciaGeneroParentesco = (
  selectParentesco,
  selectGenero,
  generoTitular = "",
) => {
  if (!selectGenero) return null;
  const { esperado, motivo } = resolverGeneroEsperadoParentesco(selectParentesco, generoTitular);
  if (!esperado) return null;

  const actual = normalizarGeneroTexto(selectGenero.value);
  if (actual !== esperado) {
    return motivo;
  }
  return null;
};

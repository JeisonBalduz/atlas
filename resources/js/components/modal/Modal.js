import { inicializarCalendariosContenedor } from "/js/components/calendario/calendario.js";
import {
  inicializarSelectsPersonalizados,
  reiniciarSelectPersonalizado,
} from "/js/components/select/selectPersonalizado.js";
import { VARIANTES_BOTON_MODAL } from "/js/components/variantes.js";
import {
  animarAperturaDialogo,
  animarCierreDialogo,
  animarFilasTabla,
} from "/js/utils/animaciones.js";

/**
 * Genera una grilla <dl> de tarjetas de detalle estático para el cuerpo del modal.
 * @param {Array<{ etiqueta: string, valorHtml: string, subvalorHtml?: string, anchoCompleto?: boolean }>} items
 * @param {number} [columnas=2]
 * @returns {string}
 */
export const crearListaDetalle = (items = [], columnas = 2) => {
  const claseCols = columnas === 2 ? "sm:grid-cols-2" : "sm:grid-cols-1";
  const tarjetas = items
    .map(
      ({ etiqueta, valorHtml, subvalorHtml = "", anchoCompleto = false }) => `
        <div class="${anchoCompleto ? "sm:col-span-2 " : ""}rounded-xl border border-slate-200 bg-slate-50 p-3.5">
          <dt class="text-xs font-medium text-zinc-500">${etiqueta}</dt>
          <dd class="mt-1 font-medium text-zinc-900">${valorHtml}</dd>
          ${subvalorHtml ? `<dd class="text-xs text-zinc-500">${subvalorHtml}</dd>` : ""}
        </div>
      `,
    )
    .join("");

  return `<dl class="grid grid-cols-1 gap-3 ${claseCols} text-sm">${tarjetas}</dl>`;
};

const TAMANOS_MODAL = {
  sm: "max-w-md",
  md: "max-w-xl",
  lg: "max-w-3xl",
  xl: "max-w-5xl",
  "2xl": "max-w-6xl",
};

/**
 * Componente único y reutilizable de ventana modal sobre `<dialog>` (`components/modal.blade.php`).
 * Recibe cualquier contenido dinámico: tablas, detalle estático o formularios.
 */
export class Modal {
  /**
   * @param {string|HTMLDialogElement} selector
   */
  constructor(selector) {
    this.dialogo =
      typeof selector === "string"
        ? document.querySelector(selector)
        : selector;
    if (!this.dialogo) {
      throw new Error("Modal: no se encontró el elemento <dialog> indicado.");
    }

    this.nodoTitulo = this.dialogo.querySelector("[data-modal-titulo]");
    this.nodoSubtitulo = this.dialogo.querySelector("[data-modal-subtitulo]");
    this.nodoCuerpo = this.dialogo.querySelector("[data-modal-cuerpo]");
    this.botonCancelar = this.dialogo.querySelector("[data-modal-pie] [data-modal-cerrar]");
    this.botonConfirmar = this.dialogo.querySelector("[data-modal-confirmar]");
    this.textoCancelarDefecto = this.botonCancelar?.textContent?.trim() || "Cerrar";
    this.textoConfirmarDefecto = this.botonConfirmar?.textContent?.trim() || "";
    this.accionConfirmarActual = null;
    this.textoCargandoActual = "Procesando...";
    this.reiniciarAlCerrar = true;

    this.vincularEventos();
  }

  /**
   * Abre el modal configurando contenido, tamaño, botones y callbacks.
   * @param {Object} [opciones={}]
   */
  abrir(opciones = {}) {
    this.reiniciarAlCerrar = opciones.reiniciarAlCerrar !== false;

    if (opciones.tamano && TAMANOS_MODAL[opciones.tamano]) {
      Object.values(TAMANOS_MODAL).forEach((clase) => {
        this.dialogo.classList.remove(clase);
      });
      this.dialogo.classList.add(TAMANOS_MODAL[opciones.tamano]);
    }

    if (opciones.titulo !== undefined && this.nodoTitulo) {
      this.nodoTitulo.textContent = opciones.titulo;
    }

    if (opciones.subtitulo !== undefined && this.nodoSubtitulo) {
      this.nodoSubtitulo.textContent = opciones.subtitulo;
      this.nodoSubtitulo.classList.toggle("hidden", !opciones.subtitulo);
    }

    if (this.botonCancelar) {
      this.botonCancelar.textContent =
        opciones.textoCancelar || this.textoCancelarDefecto;
    }

    if (opciones.contenidoNodo instanceof Node) {
      this.establecerContenido(opciones.contenidoNodo);
    } else if (opciones.contenidoHtml !== undefined) {
      this.establecerContenido(opciones.contenidoHtml);
    }

    this.configurarBotonConfirmar(opciones);

    if (!this.dialogo.open) {
      animarAperturaDialogo(this.dialogo, {
        disparador: opciones.disparador || null,
      });
    }

    if (typeof opciones.alAbrir === "function") {
      opciones.alAbrir(this.dialogo);
    }

    if (this.nodoCuerpo) {
      animarFilasTabla(this.nodoCuerpo, { retrasoInicial: 170 });
    }

    window.lucide?.createIcons({ root: this.dialogo });
  }

  /**
   * Cierra el modal con animación fluida de retorno hacia su disparador.
   */
  cerrar() {
    if (this.dialogo.open) {
      animarCierreDialogo(this.dialogo);
    }
  }

  /**
   * Limpia formularios, inputs ocultos, selects personalizados, calendarios, alertas y validaciones del modal.
   */
  limpiarEstadoInterno() {
    const formularios = this.dialogo.querySelectorAll("form");
    formularios.forEach((formulario) => formulario.reset());

    this.dialogo
      .querySelectorAll("input, textarea, select")
      .forEach((campo) => {
        if (campo.dataset.conservarAlCerrar === "1") return;
        if (campo._flatpickr) {
          campo._flatpickr.clear(false);
        }
        if (campo.type === "checkbox" || campo.type === "radio") {
          campo.checked = false;
        } else if (campo.tagName === "SELECT") {
          campo.value = "";
          if (campo.options.length > 0) {
            campo.selectedIndex = 0;
          }
        } else if (campo.type !== "button" && campo.type !== "submit" && campo.type !== "reset") {
          campo.value = "";
        }
      });

    this.dialogo
      .querySelectorAll("[data-custom-select]")
      .forEach((contenedorSelect) => {
        reiniciarSelectPersonalizado(contenedorSelect, {
          dispararCambio: false,
          limpiarBuscador: true,
        });
      });

    this.dialogo
      .querySelectorAll(".input-error-msg")
      .forEach((nodoError) => {
        nodoError.textContent = "";
        nodoError.classList.add("hidden");
      });

    this.dialogo
      .querySelectorAll("[data-alerta-formulario]")
      .forEach((nodoAlerta) => {
        nodoAlerta.classList.add("hidden");
      });

    this.dialogo
      .querySelectorAll(".border-red-500, .ring-red-500, .focus\\:border-red-500, .focus\\:ring-red-500")
      .forEach((nodoCampo) => {
        nodoCampo.classList.remove(
          "border-red-500",
          "ring-red-500",
          "focus:border-red-500",
          "focus:ring-red-500",
        );
      });

    if (this.botonConfirmar) {
      this.botonConfirmar.disabled = false;
    }
    this.accionConfirmarActual = null;
  }

  establecerContenido(contenido) {
    if (!this.nodoCuerpo) return;
    this.ignorandoMutacionTabla = true;
    if (contenido instanceof Node) {
      this.nodoCuerpo.replaceChildren(contenido);
    } else {
      this.nodoCuerpo.innerHTML = contenido;
    }
    inicializarSelectsPersonalizados(this.nodoCuerpo);
    inicializarCalendariosContenedor(this.nodoCuerpo);
    if (this.dialogo.open) {
      animarFilasTabla(this.nodoCuerpo, { retrasoInicial: 80 });
    }
    window.lucide?.createIcons({ root: this.dialogo });
    window.requestAnimationFrame(() => {
      this.ignorandoMutacionTabla = false;
    });
  }

  configurarBotonConfirmar(opciones) {
    if (!this.botonConfirmar) return;

    if (
      opciones.varianteConfirmar &&
      VARIANTES_BOTON_MODAL[opciones.varianteConfirmar]
    ) {
      Object.values(VARIANTES_BOTON_MODAL).forEach((clases) => {
        this.botonConfirmar.classList.remove(...clases);
      });
      this.botonConfirmar.classList.add(
        ...VARIANTES_BOTON_MODAL[opciones.varianteConfirmar],
      );
    }

    if (opciones.mostrarConfirmar !== undefined) {
      this.botonConfirmar.classList.toggle(
        "hidden",
        !opciones.mostrarConfirmar,
      );
    }

    if (opciones.textoConfirmar) {
      this.botonConfirmar.textContent = opciones.textoConfirmar;
    } else if (this.textoConfirmarDefecto) {
      this.botonConfirmar.textContent = this.textoConfirmarDefecto;
    }

    this.textoCargandoActual = opciones.textoCargando || "Procesando...";
    this.accionConfirmarActual =
      typeof opciones.alConfirmar === "function" ? opciones.alConfirmar : null;
  }

  async ejecutarConfirmacion() {
    if (typeof this.accionConfirmarActual !== "function") return;

    const resultado = this.accionConfirmarActual(this.dialogo);
    if (typeof resultado?.then !== "function") {
      if (resultado !== false) this.cerrar();
      return;
    }

    const textoOriginal = this.botonConfirmar.textContent;
    this.botonConfirmar.disabled = true;
    this.botonConfirmar.textContent = this.textoCargandoActual;

    try {
      const resultadoFinal = await resultado;
      if (resultadoFinal !== false) {
        this.cerrar();
      }
    } finally {
      this.botonConfirmar.disabled = false;
      this.botonConfirmar.textContent = textoOriginal;
    }
  }

  /**
   * Registra los eventos de cierre, confirmación, respaldo de backdrop y limpieza automática al cerrar.
   */
  vincularEventos() {
    this.dialogo.addEventListener("cancel", (evento) => {
      evento.preventDefault();
      this.cerrar();
    });

    this.dialogo.addEventListener("close", () => {
      if (this.reiniciarAlCerrar) {
        this.limpiarEstadoInterno();
      }
      this.reiniciarAlCerrar = true;
    });

    if (this.nodoCuerpo && typeof MutationObserver === "function") {
      let framePendiente = null;
      const observadorTablas = new MutationObserver((mutaciones) => {
        if (!this.dialogo.open || this.ignorandoMutacionTabla) return;
        const hayFilasNuevas = mutaciones.some((m) =>
          Array.from(m.addedNodes).some(
            (nodo) =>
              nodo instanceof HTMLElement &&
              (nodo.tagName === "TR" || nodo.tagName === "TABLE" || nodo.querySelector?.("tbody tr")),
          ),
        );
        if (!hayFilasNuevas) return;
        if (framePendiente) window.cancelAnimationFrame(framePendiente);
        framePendiente = window.requestAnimationFrame(() => {
          framePendiente = null;
          animarFilasTabla(this.nodoCuerpo);
        });
      });
      observadorTablas.observe(this.nodoCuerpo, { childList: true, subtree: true });
    }

    this.dialogo.addEventListener("click", (evento) => {
      if (evento.target.closest("[data-modal-cerrar]")) {
        this.cerrar();
      }
    });

    this.botonConfirmar?.addEventListener("click", () =>
      this.ejecutarConfirmacion(),
    );

    if (!("closedBy" in HTMLDialogElement.prototype)) {
      this.dialogo.addEventListener("click", (evento) => {
        if (evento.target !== this.dialogo) return;
        const rect = this.dialogo.getBoundingClientRect();
        const dentro =
          rect.top <= evento.clientY &&
          evento.clientY <= rect.top + rect.height &&
          rect.left <= evento.clientX &&
          evento.clientX <= rect.left + rect.width;
        if (!dentro) this.cerrar();
      });
    }
  }
}

export const ControladorModal = Modal;

/**
 * Motor central de animaciones fluidas de Atlas.
 *
 * Provee:
 * - Rastreo ligero del último botón/disparador interactivo pulsado (incluso dentro de dropdowns).
 * - Apertura y cierre suave de diálogos `<dialog>` emergiendo y recogiéndose hacia el botón origen.
 * - Micro-animación elegante para menús desplegables y popovers.
 * - Respeto automático de `prefers-reduced-motion: reduce`.
 */

const SELECTOR_DISPARADOR =
  'button, a[href], [role="button"], [role="menuitem"], [data-dropdown-item], [data-accion]';

const DURACION_APERTURA_MODAL = 360;
const DURACION_CIERRE_MODAL = 380;
const CURVA_ENTRADA_SUAVE = 'cubic-bezier(0.22, 1, 0.36, 1)';
const CURVA_SALIDA_SUAVE = 'cubic-bezier(0.32, 0.72, 0, 1)';
const VENTANA_VALIDEZ_DISPARADOR_MS = 2200;

/** @type {{ elemento: HTMLElement, rect: DOMRect, timestamp: number } | null} */
let ultimoDisparadorGlobal = null;
let rastreadorInicializado = false;

/** @type {WeakMap<HTMLDialogElement, { elemento: HTMLElement|null, rect: DOMRect|null }>} */
const disparadoresPorDialogo = new WeakMap();

/** @type {WeakSet<HTMLDialogElement>} */
const dialogosCerrando = new WeakSet();

/** @type {WeakMap<Element, { tiempo: number, primeraFila: Element|null, cantidad: number }>} */
const estadoAnimacionTabla = new WeakMap();
let observadorTablasGlobalInicializado = false;

/**
 * Indica si el usuario prefiere movimiento reducido a nivel de sistema.
 * @returns {boolean}
 */
export const prefiereMovimientoReducido = () =>
  window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

const SELECTOR_DISPARADOR_VOLATIL = '[role="menuitem"], [data-dropdown-item]';

/**
 * Registra el elemento interactivo pulsado sin forzar layout en clics normales.
 * Solo mide el rectángulo de inmediato cuando el origen es un ítem de menú desplegable
 * que podría ocultarse antes de que el modal calcule su vector de origen.
 * @param {Event} evento
 */
const registrarDisparadorDesdeEvento = (evento) => {
  const objetivo = evento.target instanceof Element ? evento.target : null;
  if (!objetivo) return;

  // Ignorar clics dentro de un <dialog> abierto para no sobrescribir el disparador original
  if (objetivo.closest('dialog[open]')) return;

  const disparador = objetivo.closest(SELECTOR_DISPARADOR);
  if (!(disparador instanceof HTMLElement)) return;

  let rect = null;
  const medido = disparador.getBoundingClientRect();
  if (medido.width > 0 || medido.height > 0) {
    rect = medido;
  }

  ultimoDisparadorGlobal = {
    elemento: disparador,
    rect,
    timestamp: performance.now(),
  };
};

/**
 * Inicializa el rastreador global de botones disparadores una sola vez.
 */
export const inicializarRastreadorDisparadores = () => {
  if (rastreadorInicializado) return;
  rastreadorInicializado = true;

  document.addEventListener('pointerdown', registrarDisparadorDesdeEvento, {
    capture: true,
    passive: true,
  });
};

/**
 * Obtiene el disparador y rectángulo de origen para un modal.
 * @param {HTMLElement|null} [disparadorExplicito]
 * @returns {{ elemento: HTMLElement|null, rect: DOMRect|null }}
 */
const resolverDisparadorOrigen = (disparadorExplicito = null) => {
  if (disparadorExplicito instanceof HTMLElement) {
    const rect = disparadorExplicito.getBoundingClientRect();
    return {
      elemento: disparadorExplicito,
      rect: rect.width > 0 || rect.height > 0 ? rect : null,
    };
  }

  if (
    ultimoDisparadorGlobal &&
    performance.now() - ultimoDisparadorGlobal.timestamp <= VENTANA_VALIDEZ_DISPARADOR_MS
  ) {
    return {
      elemento: ultimoDisparadorGlobal.elemento,
      rect: ultimoDisparadorGlobal.rect,
    };
  }

  return { elemento: null, rect: null };
};

/**
 * Calcula el vector exacto entre el centro del botón disparador y el centro
 * final del modal para que el diálogo se despliegue y se recoja sobre el botón.
 *
 * @param {HTMLDialogElement} dialogo
 * @param {{ elemento: HTMLElement|null, rect: DOMRect|null } | undefined} origen
 * @returns {{ dx: number, dy: number, tieneOrigen: boolean }}
 */
const calcularVectorOrigenModal = (dialogo, origen) => {
  let rectOrigen = origen?.rect || null;

  if (origen?.elemento && origen.elemento.isConnected) {
    const rectActual = origen.elemento.getBoundingClientRect();
    if (rectActual.width > 0 || rectActual.height > 0) {
      rectOrigen = rectActual;
    }
  }

  if (!rectOrigen) {
    return { dx: 0, dy: 12, tieneOrigen: false };
  }

  const rectDialogo = dialogo.getBoundingClientRect();
  if (rectDialogo.width === 0 && rectDialogo.height === 0) {
    return { dx: 0, dy: 12, tieneOrigen: false };
  }

  const centroOrigenX = rectOrigen.left + rectOrigen.width / 2;
  const centroOrigenY = rectOrigen.top + rectOrigen.height / 2;
  const centroDialogoX = rectDialogo.left + rectDialogo.width / 2;
  const centroDialogoY = rectDialogo.top + rectDialogo.height / 2;

  return {
    dx: Math.round(centroOrigenX - centroDialogoX),
    dy: Math.round(centroOrigenY - centroDialogoY),
    tieneOrigen: true,
  };
};

/**
 * Abre un `<dialog>` con una transición suave y elegante que emerge desde
 * la dirección del botón disparador hacia el centro de la pantalla.
 *
 * @param {HTMLDialogElement} dialogo
 * @param {{ disparador?: HTMLElement|null }} [opciones={}]
 */
export const animarAperturaDialogo = (dialogo, opciones = {}) => {
  if (!(dialogo instanceof HTMLDialogElement)) return;

  inicializarRastreadorDisparadores();
  dialogosCerrando.delete(dialogo);
  dialogo.classList.add('atlas-modal-animado');
  delete dialogo.dataset.modalEstado;

  const origen = resolverDisparadorOrigen(opciones.disparador || null);
  if (origen.elemento && !origen.rect && origen.elemento.isConnected) {
    const rectFresco = origen.elemento.getBoundingClientRect();
    if (rectFresco.width > 0 || rectFresco.height > 0) {
      origen.rect = rectFresco;
    }
  }
  disparadoresPorDialogo.set(dialogo, origen);

  if (!dialogo.open) {
    dialogo.showModal();
  }

  if (prefiereMovimientoReducido() || typeof dialogo.animate !== 'function') {
    if (typeof dialogo.animate === 'function') {
      dialogo.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 160, easing: 'ease' });
    }
    return;
  }

  // Cancelar animaciones previas en curso sobre el mismo diálogo
  dialogo.getAnimations().forEach((animacion) => animacion.cancel());

  const { dx, dy, tieneOrigen } = calcularVectorOrigenModal(dialogo, origen);

  dialogo.animate(
    [
      {
        opacity: 0,
        transform: tieneOrigen
          ? `translate3d(${dx}px, ${dy}px, 0) scale(0.12, 0.1)`
          : 'translate3d(0, 14px, 0) scale(0.92)',
      },
      {
        offset: 0.3,
        opacity: 1,
      },
      {
        opacity: 1,
        transform: 'translate3d(0, 0, 0) scale(1, 1)',
      },
    ],
    {
      duration: DURACION_APERTURA_MODAL,
      easing: CURVA_ENTRADA_SUAVE,
    },
  );

  animarFilasTabla(dialogo, { retrasoInicial: 200 });
};

/**
 * Cierra un `<dialog>` con una transición fluida de retorno hacia el botón
 * que lo abrió, y ejecuta `dialogo.close(valorRetorno)` al finalizar.
 *
 * @param {HTMLDialogElement} dialogo
 * @param {string} [valorRetorno]
 * @returns {Promise<void>}
 */
export const animarCierreDialogo = (dialogo, valorRetorno) => {
  if (!(dialogo instanceof HTMLDialogElement) || !dialogo.open) {
    return Promise.resolve();
  }

  if (dialogosCerrando.has(dialogo)) {
    return Promise.resolve();
  }

  const finalizarCierre = () => {
    dialogosCerrando.delete(dialogo);
    delete dialogo.dataset.modalEstado;
    if (dialogo.open) {
      if (valorRetorno !== undefined) {
        dialogo.close(valorRetorno);
      } else {
        dialogo.close();
      }
    }
  };

  if (prefiereMovimientoReducido() || typeof dialogo.animate !== 'function') {
    finalizarCierre();
    return Promise.resolve();
  }

  dialogosCerrando.add(dialogo);
  dialogo.classList.add('atlas-modal-animado');
  dialogo.dataset.modalEstado = 'cerrando';

  dialogo.getAnimations().forEach((animacion) => animacion.cancel());

  const origen = disparadoresPorDialogo.get(dialogo);
  const { dx, dy, tieneOrigen } = calcularVectorOrigenModal(dialogo, origen);

  const animacion = dialogo.animate(
    [
      {
        opacity: 1,
        transform: 'translate3d(0, 0, 0) scale(1, 1)',
      },
      {
        offset: 0.45,
        opacity: 0.96,
        transform: tieneOrigen
          ? `translate3d(${Math.round(dx * 0.42)}px, ${Math.round(dy * 0.42)}px, 0) scale(0.56, 0.52)`
          : 'translate3d(0, 8px, 0) scale(0.95)',
      },
      {
        offset: 0.78,
        opacity: 0.85,
        transform: tieneOrigen
          ? `translate3d(${Math.round(dx * 0.84)}px, ${Math.round(dy * 0.84)}px, 0) scale(0.2, 0.16)`
          : 'translate3d(0, 14px, 0) scale(0.9)',
      },
      {
        opacity: 0,
        transform: tieneOrigen
          ? `translate3d(${dx}px, ${dy}px, 0) scale(0.08, 0.06)`
          : 'translate3d(0, 18px, 0) scale(0.86)',
      },
    ],
    {
      duration: DURACION_CIERRE_MODAL,
      easing: CURVA_SALIDA_SUAVE,
      fill: 'forwards',
    },
  );

  return animacion.finished
    .catch(() => {
      // Ignorar cancelaciones por re-apertura inmediata
    })
    .finally(() => {
      animacion.cancel();
      finalizarCierre();
    });
};

/**
 * Aplica una micro-animación suave de entrada a menús desplegables o popovers.
 *
 * @param {HTMLElement} elemento
 * @param {{ abrirArriba?: boolean }} [opciones={}]
 */
export const animarEntradaElementoPop = (elemento, opciones = {}) => {
  if (
    !(elemento instanceof HTMLElement) ||
    prefiereMovimientoReducido() ||
    typeof elemento.animate !== 'function'
  ) {
    return;
  }

  elemento.getAnimations().forEach((animacion) => animacion.cancel());

  const desplazamientoY = opciones.abrirArriba ? 6 : -6;
  elemento.style.transformOrigin = opciones.abrirArriba ? 'bottom' : 'top';
  elemento.animate(
    [
      {
        opacity: 0,
        transform: `translate3d(0, ${desplazamientoY}px, 0) scale(0.95)`,
      },
      {
        opacity: 1,
        transform: 'translate3d(0, 0, 0) scale(1)',
      },
    ],
    {
      duration: 160,
      easing: CURVA_ENTRADA_SUAVE,
    },
  );
};

/**
 * Recolecta las cards principales de la vista activa dentro de `#main-content`,
 * expandiendo sub-grids de tarjetas KPI para que cada card entre de forma individual.
 *
 * @param {HTMLElement} mainContent
 * @returns {HTMLElement[]}
 */
const recolectarCardsVista = (raiz) => {
  const candidatos = [];
  const agregados = new Set();

  const registrar = (el) => {
    if (
      !(el instanceof HTMLElement) ||
      agregados.has(el) ||
      el.closest('dialog') ||
      el.classList.contains('hidden')
    ) {
      return;
    }
    agregados.add(el);
    candidatos.push(el);
  };

  const contenedores = raiz.querySelectorAll(
    ':scope > .atlas-vista-entrada, :scope > .grid, :scope > form, :scope > section, :scope > div',
  );

  contenedores.forEach((contenedor) => {
    if (!(contenedor instanceof HTMLElement) || contenedor.closest('dialog')) return;
    if (contenedor.hasAttribute('data-bento-shell')) return;

    const esCardUnica =
      contenedor.tagName === 'SECTION' &&
      (contenedor.classList.contains('rounded-3xl') || contenedor.classList.contains('rounded-2xl'));
    if (esCardUnica) {
      registrar(contenedor);
      return;
    }

    Array.from(contenedor.children).forEach((hijo) => {
      if (!(hijo instanceof HTMLElement)) return;
      if (hijo.tagName === 'DIALOG' || hijo.tagName === 'TEMPLATE' || hijo.tagName === 'SCRIPT') return;

      const esSubGridContenedor =
        hijo.tagName === 'DIV' &&
        hijo.classList.contains('grid') &&
        !hijo.classList.contains('bg-white') &&
        !hijo.classList.contains('bg-zinc-950') &&
        !hijo.classList.contains('bg-grafito-950') &&
        !hijo.classList.contains('bg-marca');

      if (esSubGridContenedor) {
        Array.from(hijo.children).forEach((subCard) => registrar(subCard));
      } else {
        registrar(hijo);
      }
    });
  });

  raiz.querySelectorAll('[data-animar-card]').forEach((el) => registrar(el));

  return candidatos;
};

/**
 * Orquesta la aparición en cascada de las cards dentro de `[data-bento-shell]` (o `#main-content`)
 * y su revelado suave al hacer scroll mediante `IntersectionObserver`.
 */
export const inicializarAnimacionCards = () => {
  if (prefiereMovimientoReducido()) return;

  const mainContent = document.getElementById('main-content');
  if (!mainContent) return;

  const raiz = mainContent.querySelector('[data-bento-shell]') || mainContent;
  const cards = recolectarCardsVista(raiz);
  if (cards.length === 0) return;

  const rectContenedor = mainContent.getBoundingClientRect();
  const limiteVisibleInferior = Math.max(window.innerHeight, rectContenedor.bottom) + 40;

  const cardsVisibles = [];
  const cardsScroll = [];

  cards.forEach((card) => {
    const rect = card.getBoundingClientRect();
    if (rect.width === 0 && rect.height === 0) return;

    if (rect.top <= limiteVisibleInferior) {
      cardsVisibles.push(card);
    } else {
      cardsScroll.push(card);
    }
  });

  cardsVisibles.forEach((card, indice) => {
    if (typeof card.animate !== 'function') return;
    const retraso = 50 + Math.min(indice * 75, 520);

    card.animate(
      [
        {
          opacity: 0,
          transform: 'translate3d(0, 18px, 0) scale(0.98)',
        },
        {
          opacity: 1,
          transform: 'translate3d(0, 0, 0) scale(1)',
        },
      ],
      {
        duration: 560,
        delay: retraso,
        easing: CURVA_ENTRADA_SUAVE,
        fill: 'backwards',
      },
    );
  });

  if (cardsScroll.length === 0 || typeof IntersectionObserver !== 'function') {
    return;
  }

  cardsScroll.forEach((card) => {
    card.classList.add('atlas-card-scroll-pendiente');
  });

  const observador = new IntersectionObserver(
    (entradas) => {
      let indiceLote = 0;
      entradas.forEach((entrada) => {
        if (!entrada.isIntersecting) return;
        const card = entrada.target;
        observador.unobserve(card);

        const retraso = Math.min(indiceLote * 75, 300);
        indiceLote += 1;

        window.setTimeout(() => {
          card.classList.add('atlas-card-scroll-visible');
          card.classList.remove('atlas-card-scroll-pendiente');

          window.setTimeout(() => {
            card.classList.remove('atlas-card-scroll-visible');
          }, 640);
        }, retraso);
      });
    },
    {
      root: mainContent,
      threshold: 0.06,
      rootMargin: '0px 0px -20px 0px',
    },
  );

  cardsScroll.forEach((card) => observador.observe(card));
};

/**
 * Editorial Text Veil Reveal: aparición limpia y escalonada de encabezados y subtítulos.
 */
export const inicializarAnimacionTextos = () => {
  if (prefiereMovimientoReducido()) return;

  const raiz =
    document.querySelector('[data-bento-shell]') ||
    document.getElementById('main-content') ||
    document.body;
  if (!raiz) return;

  const selectores = [
    '[data-animar-texto]',
    'header h1',
    'header h2',
    'header h1 + p',
    'header h2 + p',
  ].join(', ');

  const vistos = new Set();
  const textos = [];

  raiz.querySelectorAll(selectores).forEach((el) => {
    if (
      !(el instanceof HTMLElement) ||
      vistos.has(el) ||
      el.closest('dialog') ||
      el.closest('table') ||
      el.closest('#sidebar')
    ) {
      return;
    }
    vistos.add(el);
    textos.push(el);
  });

  textos.forEach((el, indice) => {
    if (typeof el.animate !== 'function') return;
    el.animate(
      [
        { opacity: 0, transform: 'translate3d(0, 12px, 0)' },
        { opacity: 1, transform: 'translate3d(0, 0, 0)' },
      ],
      {
        duration: 460,
        delay: Math.min(indice * 90, 320),
        easing: CURVA_ENTRADA_SUAVE,
        fill: 'backwards',
      },
    );
  });
};

/**
 * Aplica una animación Staggered Fade-In fila por fila a las tablas dentro de
 * un contenedor (DataTables, sub-tablas desplegables, tablas estáticas o dentro de modales).
 * Evita ejecuciones duplicadas en el mismo fotograma y limita el escalonamiento
 * para mantener fluidez incluso con 50 o 100 registros.
 *
 * @param {HTMLElement|Document|null} contenedor
 * @param {{ retrasoInicial?: number, pasoMs?: number, maxFilasEscalonadas?: number }} [opciones={}]
 */
export const animarFilasTabla = (contenedor, opciones = {}) => {
  if (!contenedor || prefiereMovimientoReducido()) return;

  const {
    retrasoInicial = 0,
    pasoMs = 95,
    maxFilasEscalonadas = 24,
  } = opciones;

  /** @type {HTMLElement[]} */
  let cuerpos = [];

  if (contenedor instanceof HTMLTableSectionElement && contenedor.tagName === 'TBODY') {
    cuerpos = [contenedor];
  } else if (contenedor instanceof HTMLTableElement) {
    cuerpos = Array.from(contenedor.tBodies);
  } else if (contenedor instanceof HTMLElement || contenedor instanceof Document) {
    cuerpos = Array.from(contenedor.querySelectorAll('table tbody'));
  }

  const ahora = performance.now();

  cuerpos.forEach((tbody) => {
    const dialogoContenedor = tbody.closest('dialog');
    if (dialogoContenedor && !dialogoContenedor.open) return;

    const filas = Array.from(tbody.children).filter(
      (nodo) =>
        nodo instanceof HTMLTableRowElement &&
        !nodo.classList.contains('hidden') &&
        !nodo.querySelector('.dt-empty') &&
        typeof nodo.animate === 'function',
    );
    if (filas.length === 0) return;

    const primeraFila = filas[0];
    const previo = estadoAnimacionTabla.get(tbody);
    // Deduplicar solo cuando coincide la misma tanda de filas dentro de la misma ventana de pintado
    if (
      previo &&
      previo.primeraFila === primeraFila &&
      previo.cantidad === filas.length &&
      ahora - previo.tiempo < 120
    ) {
      return;
    }

    estadoAnimacionTabla.set(tbody, { tiempo: ahora, primeraFila, cantidad: filas.length });

    filas.forEach((fila, indice) => {
      fila.getAnimations().forEach((animacion) => animacion.cancel());

      const esEscalonada = indice < maxFilasEscalonadas;
      const retraso = esEscalonada
        ? retrasoInicial + Math.min(indice * pasoMs, 1900)
        : retrasoInicial;

      fila.animate(
        [
          {
            opacity: 0,
            transform: 'translate3d(0, 18px, 0) scale(0.99)',
          },
          {
            opacity: 1,
            transform: 'translate3d(0, 0, 0) scale(1)',
          },
        ],
        {
          duration: esEscalonada ? 620 : 340,
          delay: retraso,
          easing: CURVA_ENTRADA_SUAVE,
          fill: 'backwards',
        },
      );
    });
  });
};

/**
 * Anima todas las tablas visibles presentes al cargar la vista.
 */
const inicializarAnimacionTablasEstaticas = () => {
  if (prefiereMovimientoReducido()) return;
  const mainContent = document.getElementById('main-content') || document.body;
  if (!mainContent) return;

  mainContent.querySelectorAll('table').forEach((tabla) => {
    const dialogo = tabla.closest('dialog');
    if (dialogo && !dialogo.open) return;
    animarFilasTabla(tabla, { retrasoInicial: 140 });
  });
};

/**
 * Observador global agrupado por requestAnimationFrame que garantiza la animación
 * escalonada fila por fila en TODAS las tablas del sistema (DataTables, sub-tablas
 * desplegables, tablas rellenadas vía fetch/innerHTML y tablas dentro de modales).
 */
const inicializarObservadorTablasGlobal = () => {
  if (
    observadorTablasGlobalInicializado ||
    prefiereMovimientoReducido() ||
    typeof MutationObserver !== 'function' ||
    !document.body
  ) {
    return;
  }
  observadorTablasGlobalInicializado = true;

  /** @type {Set<HTMLTableSectionElement>} */
  const tbodiesPendientes = new Set();
  let rafId = 0;

  const procesarPendientes = () => {
    rafId = 0;
    const lista = Array.from(tbodiesPendientes);
    tbodiesPendientes.clear();
    lista.forEach((tbody) => {
      if (!tbody.isConnected) return;
      animarFilasTabla(tbody);
    });
  };

  const registrarTbody = (tbody) => {
    if (!(tbody instanceof HTMLTableSectionElement) || tbody.tagName !== 'TBODY') return;
    const dialogo = tbody.closest('dialog');
    if (dialogo && !dialogo.open) return;
    tbodiesPendientes.add(tbody);
    if (!rafId) {
      rafId = window.requestAnimationFrame(procesarPendientes);
    }
  };

  const observador = new MutationObserver((mutaciones) => {
    for (const mutacion of mutaciones) {
      if (mutacion.addedNodes.length === 0) continue;

      if (mutacion.target instanceof HTMLTableSectionElement && mutacion.target.tagName === 'TBODY') {
        registrarTbody(mutacion.target);
        continue;
      }

      for (const nodo of mutacion.addedNodes) {
        if (!(nodo instanceof HTMLElement)) continue;
        if (nodo.tagName === 'TR' && nodo.parentElement instanceof HTMLTableSectionElement) {
          registrarTbody(nodo.parentElement);
        } else if (nodo.tagName === 'TBODY') {
          registrarTbody(nodo);
        } else if (nodo.tagName === 'TABLE') {
          Array.from(nodo.tBodies).forEach(registrarTbody);
        } else if (nodo.childElementCount > 0 && nodo.querySelector('tbody tr')) {
          nodo.querySelectorAll('table tbody').forEach(registrarTbody);
        }
      }
    }
  });

  observador.observe(document.body, { childList: true, subtree: true });
};

/**
 * Revela carpetas de forma horizontal escalonada (izquierda -> derecha) usando
 * únicamente propiedades compuestas en GPU (`transform` y `opacity`, 60fps).
 *
 * @param {HTMLElement|null} contenedor
 * @param {string} [selector='[data-carpeta-animada]']
 * @param {{ pasoMs?: number, duracionMs?: number, maxEscalonadas?: number }} [opciones]
 */
export const animarCarpetasHorizontalmente = (
  contenedor,
  selector = '[data-carpeta-animada]',
  opciones = {},
) => {
  if (!(contenedor instanceof HTMLElement)) return;
  if (prefiereMovimientoReducido()) return;

  const elementos = Array.from(contenedor.querySelectorAll(selector));
  if (elementos.length === 0) return;

  const pasoMs = Number(opciones.pasoMs ?? 70);
  const duracionMs = Number(opciones.duracionMs ?? 500);
  const maxEscalonadas = Number(opciones.maxEscalonadas ?? 24);

  elementos.forEach((el, indice) => {
    if (!(el instanceof HTMLElement) || typeof el.animate !== 'function') return;
    el.getAnimations().forEach((a) => a.cancel());

    const delay = indice < maxEscalonadas ? indice * pasoMs : maxEscalonadas * pasoMs;
    el.animate(
      [
        {
          opacity: 0,
          transform: 'translate3d(-26px, 0, 0) scale(0.97)',
        },
        {
          opacity: 1,
          transform: 'translate3d(0, 0, 0) scale(1)',
        },
      ],
      {
        duration: duracionMs,
        delay,
        easing: CURVA_ENTRADA_SUAVE,
        fill: 'both',
      },
    );
  });
};

/**
 * Actualiza el texto de un contador o métrica dentro de una card con una
 * micro-animación suave (solo cuando el valor realmente cambia).
 *
 * @param {HTMLElement|string|null} objetivo - Elemento DOM o selector CSS.
 * @param {string|number} nuevoValor
 */
export const animarValorMetrica = (objetivo, nuevoValor) => {
  const elemento =
    typeof objetivo === 'string' ? document.querySelector(objetivo) : objetivo;
  if (!(elemento instanceof HTMLElement)) return;

  const textoNuevo = String(nuevoValor ?? 0);
  const textoAnterior = (elemento.textContent || '').trim();
  if (textoAnterior === textoNuevo) return;

  elemento.textContent = textoNuevo;

  if (prefiereMovimientoReducido() || typeof elemento.animate !== 'function') {
    return;
  }

  elemento.getAnimations().forEach((animacion) => animacion.cancel());
  elemento.animate(
    [
      {
        opacity: 0.3,
        transform: 'translate3d(0, 8px, 0) scale(0.96)',
      },
      {
        opacity: 1,
        transform: 'translate3d(0, 0, 0) scale(1)',
      },
    ],
    {
      duration: 380,
      easing: CURVA_ENTRADA_SUAVE,
    },
  );
};

// Auto-inicialización al cargar el módulo en el navegador
if (typeof document !== 'undefined') {
  inicializarRastreadorDisparadores();

  const iniciarAlCargar = () => {
    inicializarAnimacionTextos();
    inicializarAnimacionCards();
    inicializarAnimacionTablasEstaticas();
    inicializarObservadorTablasGlobal();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciarAlCargar, {
      once: true,
    });
  } else {
    iniciarAlCargar();
  }
}

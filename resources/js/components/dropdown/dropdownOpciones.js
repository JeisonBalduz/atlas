/**
 * Controlador global delegado para el componente Blade `components.dropdown_opciones`
 * y soporte de portal (`document.body` + `position: fixed; z-index: 9999`) para todos
 * los dropdowns "Opciones" del sistema.
 *
 * Al abrir un menú, se mueve temporalmente a `document.body` con posicionamiento fijo
 * calculado respecto al botón disparador. Esto evita que cualquier `overflow`,
 * `transform`, animación (`cascade-enter`) o contexto de apilamiento padre lo oculte
 * detrás de tarjetas, filtros o tablas.
 */

import { animarEntradaElementoPop } from '/js/utils/animaciones.js';

const SELECTOR_CONTENEDOR = '[data-dropdown-opciones]';
const SELECTOR_TRIGGER = '[data-dropdown-trigger]';
const SELECTOR_MENU = '[data-dropdown-menu]';
const SELECTOR_CHEVRON = '[data-dropdown-chevron]';
const MARGEN_VIEWPORT = 8;
const SEPARACION_TRIGGER = 8;

/** @type {WeakMap<HTMLElement, { contenedor: HTMLElement, trigger: HTMLElement, siguienteHermano: ChildNode|null, gestionadoPorPortal: boolean }>} */
const registroPortales = new WeakMap();

/** @type {Set<HTMLElement>} */
const menusAbiertos = new Set();

/**
 * Calcula y aplica las coordenadas fijas del menú respecto a su botón disparador,
 * garantizando que nunca se salga del viewport ni quede debajo de otros elementos.
 *
 * @param {HTMLElement} menu
 * @param {HTMLElement} trigger
 */
function posicionarMenuFijo(menu, trigger) {
  // Leer geometría antes de mutar estilos para evitar layout thrashing (read-write-read)
  const rectTrigger = trigger.getBoundingClientRect();
  const rectMenu = menu.getBoundingClientRect();
  const anchoViewport = window.innerWidth;
  const altoViewport = window.innerHeight;
  const anchoMenu = rectMenu.width || menu.offsetWidth || 288;
  const altoMenu = rectMenu.height || menu.offsetHeight || 160;

  const alineacion = menu.dataset.dropdownAlineacion === 'left' ? 'left' : 'right';
  let left = alineacion === 'left'
    ? rectTrigger.left
    : rectTrigger.right - anchoMenu;

  left = Math.max(MARGEN_VIEWPORT, Math.min(left, anchoViewport - anchoMenu - MARGEN_VIEWPORT));

  const espacioAbajo = altoViewport - rectTrigger.bottom - SEPARACION_TRIGGER;
  const espacioArriba = rectTrigger.top - SEPARACION_TRIGGER;
  const abrirArriba = espacioAbajo < altoMenu && espacioArriba > espacioAbajo;

  let top = abrirArriba
    ? rectTrigger.top - altoMenu - SEPARACION_TRIGGER
    : rectTrigger.bottom + SEPARACION_TRIGGER;

  top = Math.max(MARGEN_VIEWPORT, Math.min(top, altoViewport - altoMenu - MARGEN_VIEWPORT));

  menu.style.position = 'fixed';
  menu.style.zIndex = '9999';
  menu.style.marginTop = '0px';
  menu.style.right = 'auto';
  menu.style.bottom = 'auto';
  menu.style.left = `${Math.round(left)}px`;
  menu.style.top = `${Math.round(top)}px`;
  menu.dataset.dropdownAbrirArriba = abrirArriba ? '1' : '0';
}

/**
 * Mueve el menú al `document.body` en capa superior (`z-index: 9999`) y lo posiciona.
 *
 * @param {HTMLElement} menu
 * @param {HTMLElement} trigger
 * @param {HTMLElement} contenedor
 */
function activarPortalMenu(menu, trigger, contenedor) {
  if (!registroPortales.has(menu)) {
    registroPortales.set(menu, {
      contenedor,
      trigger,
      siguienteHermano: menu.nextSibling,
      gestionadoPorPortal: true,
    });
  }

  if (menu.parentElement !== document.body) {
    document.body.appendChild(menu);
  }

  menusAbiertos.add(menu);
  posicionarMenuFijo(menu, trigger);
}

/**
 * Restaura el menú a su contenedor original y limpia estilos inline de portal.
 *
 * @param {HTMLElement} menu
 */
function restaurarPortalMenu(menu) {
  menusAbiertos.delete(menu);
  menu.style.position = '';
  menu.style.zIndex = '';
  menu.style.top = '';
  menu.style.left = '';
  menu.style.right = '';
  menu.style.bottom = '';
  menu.style.marginTop = '';

  const info = registroPortales.get(menu);
  if (info && info.contenedor && info.contenedor.isConnected && menu.parentElement === document.body) {
    if (info.siguienteHermano && info.siguienteHermano.parentNode === info.contenedor) {
      info.contenedor.insertBefore(menu, info.siguienteHermano);
    } else {
      info.contenedor.appendChild(menu);
    }
  }
}

/**
 * Obtiene el menú asociado a un contenedor `[data-dropdown-opciones]`,
 * incluso cuando está temporalmente montado en `document.body`.
 *
 * @param {HTMLElement} contenedor
 * @returns {HTMLElement|null}
 */
function obtenerMenuDeContenedor(contenedor) {
  const interno = contenedor.querySelector(SELECTOR_MENU);
  if (interno instanceof HTMLElement) return interno;

  for (const menu of menusAbiertos) {
    const info = registroPortales.get(menu);
    if (info && info.contenedor === contenedor) {
      return menu;
    }
  }

  return null;
}

/**
 * Cierra un dropdown específico actualizando atributos ARIA, portal y rotación del ícono.
 *
 * @param {HTMLElement} contenedor
 */
function cerrarDropdown(contenedor) {
  const trigger = contenedor.querySelector(SELECTOR_TRIGGER);
  const menu = obtenerMenuDeContenedor(contenedor);
  const chevron = contenedor.querySelector(SELECTOR_CHEVRON);

  if (menu) {
    menu.classList.add('hidden');
    restaurarPortalMenu(menu);
  }
  if (trigger) trigger.setAttribute('aria-expanded', 'false');
  if (chevron) chevron.classList.remove('rotate-180');
}

/**
 * Cierra todos los dropdowns abiertos excepto el indicado (opcional).
 *
 * @param {HTMLElement|null} excepcion
 */
function cerrarTodosLosDropdowns(excepcion = null) {
  document.querySelectorAll(SELECTOR_CONTENEDOR).forEach((contenedor) => {
    if (contenedor !== excepcion && contenedor instanceof HTMLElement) {
      cerrarDropdown(contenedor);
    }
  });
}

/**
 * Alterna la visibilidad del menú de un dropdown.
 *
 * @param {HTMLElement} contenedor
 */
function alternarDropdown(contenedor) {
  const trigger = contenedor.querySelector(SELECTOR_TRIGGER);
  const menu = obtenerMenuDeContenedor(contenedor);
  const chevron = contenedor.querySelector(SELECTOR_CHEVRON);

  if (!(menu instanceof HTMLElement) || !(trigger instanceof HTMLElement)) return;

  const estabaAbierto = !menu.classList.contains('hidden');
  cerrarTodosLosDropdowns(contenedor);

  if (estabaAbierto) {
    cerrarDropdown(contenedor);
    return;
  }

  menu.classList.remove('hidden');
  activarPortalMenu(menu, trigger, contenedor);
  animarEntradaElementoPop(menu, {
    abrirArriba: menu.dataset.dropdownAbrirArriba === '1',
  });
  trigger.setAttribute('aria-expanded', 'true');
  if (chevron) chevron.classList.add('rotate-180');
}

/**
 * Reposiciona los menús abiertos al hacer scroll o redimensionar la ventana.
 * Si el botón disparador sale por completo de la pantalla, cierra el menú.
 */
function sincronizarPosicionMenusAbiertos() {
  if (menusAbiertos.size === 0) return;

  menusAbiertos.forEach((menu) => {
    const info = registroPortales.get(menu);
    if (!info || !info.trigger.isConnected || menu.classList.contains('hidden')) {
      restaurarPortalMenu(menu);
      return;
    }

    const rect = info.trigger.getBoundingClientRect();
    const fueraDeVista = rect.bottom < 0 || rect.top > window.innerHeight || rect.right < 0 || rect.left > window.innerWidth;
    if (fueraDeVista) {
      if (info.contenedor.matches(SELECTOR_CONTENEDOR)) {
        cerrarDropdown(info.contenedor);
      } else {
        menu.classList.add('hidden');
        info.trigger.setAttribute('aria-expanded', 'false');
        restaurarPortalMenu(menu);
      }
      return;
    }

    posicionarMenuFijo(menu, info.trigger);
  });
}

/**
 * Aplica soporte automático de portal a dropdowns legacy con IDs propios
 * (`menu-dropdown-opciones-*` y `menu-dropdown-colectivas`) que alternan `.hidden`
 * desde sus scripts de módulo.
 */
function observarDropdownsExistentes() {
  const menusLegacy = document.querySelectorAll('[id^="menu-dropdown-"]:not([data-dropdown-menu])');

  menusLegacy.forEach((menu) => {
    if (!(menu instanceof HTMLElement)) return;
    const contenedor = menu.parentElement;
    if (!contenedor) return;

    const trigger = contenedor.querySelector('button[aria-haspopup="menu"]');
    if (!(trigger instanceof HTMLElement)) return;

    const observador = new MutationObserver(() => {
      const estaAbierto = !menu.classList.contains('hidden');
      if (estaAbierto) {
        activarPortalMenu(menu, trigger, contenedor);
      } else {
        restaurarPortalMenu(menu);
      }
    });

    observador.observe(menu, { attributes: true, attributeFilter: ['class'] });
  });
}

/**
 * Registra los listeners delegados una sola vez en el documento.
 */
function inicializarDropdownsOpciones() {
  if (document.documentElement.dataset.dropdownOpcionesInit === '1') return;
  document.documentElement.dataset.dropdownOpcionesInit = '1';

  observarDropdownsExistentes();

  document.addEventListener('click', (evento) => {
    const objetivo = evento.target instanceof Element ? evento.target : null;
    if (!objetivo) return;

    const trigger = objetivo.closest(SELECTOR_TRIGGER);
    if (trigger) {
      const contenedor = trigger.closest(SELECTOR_CONTENEDOR);
      if (contenedor instanceof HTMLElement) {
        evento.preventDefault();
        evento.stopPropagation();
        alternarDropdown(contenedor);
      }
      return;
    }

    const menuContenedor = objetivo.closest(SELECTOR_MENU);
    const itemMenu = objetivo.closest('[role="menuitem"]');
    if (menuContenedor instanceof HTMLElement && itemMenu) {
      const info = registroPortales.get(menuContenedor);
      const contenedor = info?.contenedor ?? menuContenedor.closest(SELECTOR_CONTENEDOR);
      if (contenedor instanceof HTMLElement) {
        cerrarDropdown(contenedor);
      }
      return;
    }

    if (!objetivo.closest(SELECTOR_CONTENEDOR) && !objetivo.closest(SELECTOR_MENU)) {
      cerrarTodosLosDropdowns();
    }
  });

  document.addEventListener('keydown', (evento) => {
    if (evento.key !== 'Escape') return;

    const abiertos = Array.from(document.querySelectorAll(SELECTOR_CONTENEDOR)).filter((contenedor) => {
      if (!(contenedor instanceof HTMLElement)) return false;
      const menu = obtenerMenuDeContenedor(contenedor);
      return menu && !menu.classList.contains('hidden');
    });

    if (abiertos.length === 0) return;

    abiertos.forEach((contenedor) => {
      if (!(contenedor instanceof HTMLElement)) return;
      const trigger = contenedor.querySelector(SELECTOR_TRIGGER);
      cerrarDropdown(contenedor);
      if (trigger instanceof HTMLElement) {
        trigger.focus();
      }
    });
  });

  let rafSincronizacion = 0;
  const programarSincronizacionMenus = () => {
    if (menusAbiertos.size === 0 || rafSincronizacion) return;
    rafSincronizacion = window.requestAnimationFrame(() => {
      rafSincronizacion = 0;
      sincronizarPosicionMenusAbiertos();
    });
  };

  window.addEventListener('scroll', programarSincronizacionMenus, { capture: true, passive: true });
  window.addEventListener('resize', programarSincronizacionMenus, { passive: true });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', inicializarDropdownsOpciones);
} else {
  inicializarDropdownsOpciones();
}

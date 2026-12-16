/**
 * Controlador global delegado para el componente Blade `components.dropdown_opciones`.
 *
 * Permite que cualquier vista con `[data-dropdown-opciones]` despliegue/cierre su menú
 * sin duplicar lógica de eventos en cada archivo JS de módulo.
 * Soporta clic en disparador, clic fuera, clic en `menuitem` y tecla `Escape`.
 */

const SELECTOR_CONTENEDOR = '[data-dropdown-opciones]';
const SELECTOR_TRIGGER = '[data-dropdown-trigger]';
const SELECTOR_MENU = '[data-dropdown-menu]';
const SELECTOR_CHEVRON = '[data-dropdown-chevron]';

/**
 * Cierra un dropdown específico actualizando atributos ARIA y rotación del ícono.
 *
 * @param {HTMLElement} contenedor
 */
function cerrarDropdown(contenedor) {
  const trigger = contenedor.querySelector(SELECTOR_TRIGGER);
  const menu = contenedor.querySelector(SELECTOR_MENU);
  const chevron = contenedor.querySelector(SELECTOR_CHEVRON);

  if (menu) menu.classList.add('hidden');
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
    if (contenedor !== excepcion) {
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
  const menu = contenedor.querySelector(SELECTOR_MENU);
  const chevron = contenedor.querySelector(SELECTOR_CHEVRON);

  if (!menu || !trigger) return;

  const estabaAbierto = !menu.classList.contains('hidden');
  cerrarTodosLosDropdowns(contenedor);

  if (estabaAbierto) {
    cerrarDropdown(contenedor);
    return;
  }

  menu.classList.remove('hidden');
  trigger.setAttribute('aria-expanded', 'true');
  if (chevron) chevron.classList.add('rotate-180');
}

/**
 * Registra los listeners delegados una sola vez en el documento.
 */
function inicializarDropdownsOpciones() {
  if (document.documentElement.dataset.dropdownOpcionesInit === '1') return;
  document.documentElement.dataset.dropdownOpcionesInit = '1';

  document.addEventListener('click', (evento) => {
    const objetivo = evento.target instanceof Element ? evento.target : null;
    if (!objetivo) return;

    const trigger = objetivo.closest(SELECTOR_TRIGGER);
    if (trigger) {
      const contenedor = trigger.closest(SELECTOR_CONTENEDOR);
      if (contenedor) {
        evento.preventDefault();
        evento.stopPropagation();
        alternarDropdown(contenedor);
      }
      return;
    }

    const itemMenu = objetivo.closest(`${SELECTOR_CONTENEDOR} [role="menuitem"]`);
    if (itemMenu) {
      const contenedor = itemMenu.closest(SELECTOR_CONTENEDOR);
      if (contenedor) {
        cerrarDropdown(contenedor);
      }
      return;
    }

    if (!objetivo.closest(SELECTOR_CONTENEDOR)) {
      cerrarTodosLosDropdowns();
    }
  });

  document.addEventListener('keydown', (evento) => {
    if (evento.key !== 'Escape') return;

    const abiertos = Array.from(document.querySelectorAll(SELECTOR_CONTENEDOR)).filter((contenedor) => {
      const menu = contenedor.querySelector(SELECTOR_MENU);
      return menu && !menu.classList.contains('hidden');
    });

    if (abiertos.length === 0) return;

    abiertos.forEach((contenedor) => {
      const trigger = contenedor.querySelector(SELECTOR_TRIGGER);
      cerrarDropdown(contenedor);
      if (trigger instanceof HTMLElement) {
        trigger.focus();
      }
    });
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', inicializarDropdownsOpciones);
} else {
  inicializarDropdownsOpciones();
}

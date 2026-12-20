import { reiniciarSelectPersonalizado } from '/js/components/select/selectPersonalizado.js';

/**
 * Resuelve el botón Refrescar a partir de un selector, elemento HTML o contenedor de tabla asociado.
 * @param {string|HTMLElement|null} boton
 * @param {import('/js/class/GestorDataTable.js').GestorDataTable|null} tabla
 * @returns {HTMLButtonElement|null}
 */
const resolverBotonRefrescar = (boton, tabla) => {
  if (typeof boton === 'string') {
    return document.querySelector(boton);
  }
  if (boton instanceof HTMLElement) {
    return boton;
  }
  const nodoTabla = tabla?.tablaElemento || tabla?.obtenerInstancia?.()?.table?.()?.node?.();
  return nodoTabla?.closest?.('[data-contenedor-tabla]')?.querySelector('[data-btn-refrescar-tabla]') || null;
};

/**
 * Limpia el valor visual e interno de un control de filtro (select personalizado, calendario, input o checkbox).
 * @param {HTMLElement|{ input?: HTMLElement, limpiar?: Function }|null} elemento
 */
const reiniciarControlFiltro = (elemento) => {
  if (!elemento) return;

  if (typeof elemento.limpiar === 'function') {
    elemento.limpiar();
    return;
  }

  const nodo = elemento.input instanceof HTMLElement ? elemento.input : elemento;
  if (!(nodo instanceof HTMLElement)) return;

  if (nodo.matches?.('[data-custom-select]') || nodo.closest?.('[data-custom-select]')) {
    reiniciarSelectPersonalizado(nodo, { dispararCambio: false, limpiarBuscador: true });
    return;
  }

  if (nodo._flatpickr) {
    nodo._flatpickr.clear(false);
    const hiddenIso = nodo.parentElement?.querySelector('input[type="hidden"]');
    if (hiddenIso) hiddenIso.value = '';
  }

  if (nodo instanceof HTMLInputElement) {
    if (nodo.type === 'checkbox' || nodo.type === 'radio') {
      nodo.checked = false;
    } else {
      nodo.value = '';
    }
    return;
  }

  if (nodo instanceof HTMLSelectElement) {
    nodo.value = '';
    if (nodo.options.length > 0) {
      nodo.selectedIndex = 0;
    }
    return;
  }

  if (nodo instanceof HTMLTextAreaElement) {
    nodo.value = '';
  }
};

/**
 * Vincula el botón global "Refrescar" de una tabla (vista principal o modal) para limpiar filtros activos,
 * reiniciar la búsqueda y regresar la tabla a su estado inicial sin recargar la página completa.
 *
 * @param {Object} opciones
 * @param {string|HTMLElement|null} [opciones.boton=null] Selector o botón Refrescar; si se omite, se detecta desde la tabla.
 * @param {import('/js/class/GestorDataTable.js').GestorDataTable|null} [opciones.tabla=null] Instancia de GestorDataTable.
 * @param {Array<HTMLElement|string|null>|Object<string, HTMLElement|string|null>} [opciones.filtros=[]] Controles de filtro a restablecer.
 * @param {Function|null} [opciones.alLimpiar=null] Callback opcional para restablecer pills o variables de estado local.
 * @param {Function|null} [opciones.recargar=null] Función asíncrona personalizada de recarga; por defecto recarga DataTable.
 */
export const vincularBotonRefrescarTabla = ({
  boton = null,
  tabla = null,
  filtros = [],
  alLimpiar = null,
  recargar = null,
} = {}) => {
  const nodoBoton = resolverBotonRefrescar(boton, tabla);
  if (!nodoBoton || nodoBoton.dataset.refrescarVinculado === '1') return;
  nodoBoton.dataset.refrescarVinculado = '1';

  nodoBoton.addEventListener('click', async () => {
    if (nodoBoton.disabled) return;

    const listaFiltros = Array.isArray(filtros) ? filtros : Object.values(filtros || {});
    listaFiltros.forEach((item) => {
      const elemento = typeof item === 'string' ? document.querySelector(item) : item;
      reiniciarControlFiltro(elemento);
    });

    if (typeof alLimpiar === 'function') {
      alLimpiar();
    }

    const instanciaDt = tabla?.obtenerInstancia?.();
    if (instanciaDt) {
      instanciaDt.search('');
      instanciaDt.columns().search('');
      instanciaDt.page('first');
    }

    const icono = nodoBoton.querySelector('[data-icono-refrescar], svg');
    nodoBoton.disabled = true;
    icono?.classList.add('atlas-refrescar-girando');

    try {
      if (typeof recargar === 'function') {
        await recargar();
      } else if (tabla && typeof tabla.recargar === 'function') {
        tabla.recargar(false);
      } else if (instanciaDt) {
        instanciaDt.draw();
      }
    } finally {
      nodoBoton.disabled = false;
      icono?.classList.remove('atlas-refrescar-girando');
    }
  });
};

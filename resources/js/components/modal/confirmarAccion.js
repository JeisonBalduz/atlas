import {
  animarAperturaDialogo,
  animarCierreDialogo,
} from '/js/utils/animaciones.js';

const resolutoresPorDialogo = new WeakMap();

/**
 * Controlador único para diálogos `<dialog role="alertdialog">` (`components/modal_alerta_confirmacion.blade.php`).
 * Encapsula apertura, promesa booleana (aceptar/cancelar), cierre por backdrop y actualización dinámica de textos.
 *
 * @param {string|HTMLDialogElement} selector
 * @returns {(opciones?: { titulo?: string, mensaje?: string, submensaje?: string }) => Promise<boolean>}
 */
export const crearConfirmadorDialogo = (selector) => {
  const dialogo = typeof selector === 'string' ? document.querySelector(selector) : selector;
  if (!dialogo) {
    return () => Promise.resolve(true);
  }

  const nodoTitulo = dialogo.querySelector('[data-confirmar-titulo]');
  const nodoMensaje = dialogo.querySelector('[data-confirmar-mensaje]');
  const nodoSubmensaje = dialogo.querySelector('[data-confirmar-submensaje]');
  const btnCancelar = dialogo.querySelector('[data-confirmar-cancelar]');
  const btnAceptar = dialogo.querySelector('[data-confirmar-aceptar]');

  if (!dialogo.dataset.confirmadorVinculado) {
    dialogo.dataset.confirmadorVinculado = '1';

    dialogo.addEventListener('cancel', (evento) => {
      evento.preventDefault();
      animarCierreDialogo(dialogo, 'cancelar');
    });

    dialogo.addEventListener('close', () => {
      const aceptado = dialogo.returnValue === 'aceptar';
      dialogo.returnValue = '';
      const resolver = resolutoresPorDialogo.get(dialogo);
      resolutoresPorDialogo.delete(dialogo);
      if (typeof resolver === 'function') {
        resolver(aceptado);
      }
    });

    if (!('closedBy' in HTMLDialogElement.prototype)) {
      dialogo.addEventListener('click', (evento) => {
        if (evento.target !== dialogo) return;
        const rect = dialogo.getBoundingClientRect();
        const dentro =
          rect.top <= evento.clientY &&
          evento.clientY <= rect.top + rect.height &&
          rect.left <= evento.clientX &&
          evento.clientX <= rect.left + rect.width;
        if (!dentro) animarCierreDialogo(dialogo, 'cancelar');
      });
    }

    btnCancelar?.addEventListener('click', () => animarCierreDialogo(dialogo, 'cancelar'));
    btnAceptar?.addEventListener('click', () => animarCierreDialogo(dialogo, 'aceptar'));
  }

  return (opciones = {}) => {
    if (resolutoresPorDialogo.has(dialogo) || dialogo.open) {
      return Promise.resolve(false);
    }

    if (opciones.titulo !== undefined && nodoTitulo) {
      nodoTitulo.textContent = opciones.titulo;
    }
    if (opciones.mensaje !== undefined && nodoMensaje) {
      nodoMensaje.textContent = opciones.mensaje;
    }
    if (opciones.submensaje !== undefined && nodoSubmensaje) {
      nodoSubmensaje.textContent = opciones.submensaje;
      nodoSubmensaje.classList.toggle('hidden', !opciones.submensaje);
    }

    return new Promise((resolve) => {
      resolutoresPorDialogo.set(dialogo, resolve);
      dialogo.returnValue = '';
      animarAperturaDialogo(dialogo, {
        disparador: opciones.disparador || null,
      });
    });
  };
};

/**
 * Ejecuta una confirmación puntual sobre un diálogo existente sin mantener instancia manual.
 */
export const confirmarDialogo = (selector, opciones = {}) => crearConfirmadorDialogo(selector)(opciones);

import {
  actualizarOpcionesSelect,
  reiniciarSelectPersonalizado,
} from '/js/components/select/selectPersonalizado.js';

/**
 * Filtra el catálogo de tipos de beneficio según el destinatario ('empleado' o 'familiar'),
 * incluyendo siempre los beneficios mixtos (`ambos`, como Fiesta de Fin de Año).
 *
 * @param {Array<{ tpbeneficio_id: number|string, tipo_beneficio: string, destinatario?: string }>} catalogo
 * @param {'empleado'|'familiar'|''|null} destinatario
 * @returns {Array<{ value: string, label: string }>}
 */
export const filtrarBeneficiosPorDestinatario = (catalogo = [], destinatario = '') => {
  const ambitoBuscado = String(destinatario || '').trim().toLowerCase();
  if (!ambitoBuscado) {
    return [];
  }

  return (Array.isArray(catalogo) ? catalogo : [])
    .filter((beneficio) => {
      const ambito = String(beneficio?.destinatario || 'ambos').trim().toLowerCase();
      return ambito === 'ambos' || ambito === ambitoBuscado;
    })
    .map((beneficio) => ({
      value: String(beneficio.tpbeneficio_id),
      label: String(beneficio.tipo_beneficio || ''),
    }));
};

/**
 * Habilita/deshabilita y actualiza dinámicamente un select de beneficios según el destinatario elegido.
 *
 * @param {Object} opciones
 * @param {HTMLSelectElement|string|null} opciones.select
 * @param {Array<{ tpbeneficio_id: number|string, tipo_beneficio: string, destinatario?: string }>} opciones.catalogo
 * @param {'empleado'|'familiar'|''|null} opciones.destinatario
 * @param {string} [opciones.placeholder='Seleccionar beneficio...']
 * @param {string} [opciones.valorPreseleccionado='']
 */
export const aplicarFiltroDestinatarioASelect = ({
  select,
  catalogo = [],
  destinatario = '',
  placeholder = 'Seleccionar beneficio...',
  valorPreseleccionado = '',
} = {}) => {
  const elemento = typeof select === 'string' ? document.querySelector(select) : select;
  if (!elemento) return;

  const opcionesFiltradas = filtrarBeneficiosPorDestinatario(catalogo, destinatario);
  const deshabilitar = !destinatario || opcionesFiltradas.length === 0;
  const valorObjetivo = String(valorPreseleccionado || elemento.value || '');
  const sigueValido = opcionesFiltradas.some((opcion) => opcion.value === valorObjetivo);

  elemento.setAttribute('data-placeholder', placeholder);
  elemento.disabled = deshabilitar;

  const contenedor = elemento.closest('[data-custom-select]');
  const trigger = contenedor?.querySelector('.custom-select-trigger');
  if (trigger) {
    trigger.disabled = deshabilitar;
    trigger.classList.toggle('opacity-60', deshabilitar);
    trigger.classList.toggle('cursor-not-allowed', deshabilitar);
  }

  if (deshabilitar) {
    actualizarOpcionesSelect(elemento, [], '');
    reiniciarSelectPersonalizado(elemento, { dispararCambio: false, limpiarBuscador: true });
    return;
  }

  actualizarOpcionesSelect(elemento, opcionesFiltradas, sigueValido ? valorObjetivo : '');
};

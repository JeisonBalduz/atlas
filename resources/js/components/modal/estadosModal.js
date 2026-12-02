/**
 * Helpers DRY que clonan las plantillas globales de `components/templates/estados_modal.blade.php`
 * evitando HTML inline repetitivo en modales y contenedores asíncronos.
 */

const crearNodoDesdeTemplate = (idTemplate) => {
  const template = document.getElementById(idTemplate);
  if (!(template instanceof HTMLTemplateElement)) {
    return null;
  }
  return template.content.cloneNode(true);
};

export const clonarEstadoCargando = (mensaje = 'Consultando información...', subtitulo = '') => {
  const fragmento = crearNodoDesdeTemplate('tpl-estado-cargando');
  if (!fragmento) {
    const parrafo = document.createElement('p');
    parrafo.className = 'py-8 text-center text-sm text-zinc-500';
    parrafo.textContent = mensaje;
    return parrafo;
  }

  const nodoMensaje = fragmento.querySelector('[data-estado-mensaje]');
  const nodoSubtitulo = fragmento.querySelector('[data-estado-subtitulo]');
  if (nodoMensaje) nodoMensaje.textContent = mensaje;
  if (nodoSubtitulo && subtitulo) {
    nodoSubtitulo.textContent = subtitulo;
    nodoSubtitulo.classList.remove('hidden');
  }

  return fragmento;
};

export const clonarEstadoVacio = ({
  icono = 'inbox',
  titulo = 'Sin registros disponibles',
  descripcion = '',
} = {}) => {
  const fragmento = crearNodoDesdeTemplate('tpl-estado-vacio');
  if (!fragmento) {
    const parrafo = document.createElement('p');
    parrafo.className = 'rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-zinc-500';
    parrafo.textContent = titulo;
    return parrafo;
  }

  const nodoIcono = fragmento.querySelector('[data-estado-icono]');
  const nodoTitulo = fragmento.querySelector('[data-estado-titulo]');
  const nodoDescripcion = fragmento.querySelector('[data-estado-descripcion]');

  if (nodoIcono) nodoIcono.setAttribute('data-lucide', icono);
  if (nodoTitulo) nodoTitulo.textContent = titulo;
  if (nodoDescripcion && descripcion) {
    nodoDescripcion.textContent = descripcion;
    nodoDescripcion.classList.remove('hidden');
  }

  return fragmento;
};

export const clonarEstadoError = ({
  titulo = 'No se pudo cargar la información',
  mensaje = 'Ocurrió un error al consultar los datos.',
  atributoReintento = '',
  textoReintento = 'Reintentar',
} = {}) => {
  const fragmento = crearNodoDesdeTemplate('tpl-estado-error');
  if (!fragmento) {
    const parrafo = document.createElement('p');
    parrafo.className = 'py-6 text-center text-sm text-red-600';
    parrafo.textContent = mensaje;
    return parrafo;
  }

  const nodoTitulo = fragmento.querySelector('[data-estado-titulo]');
  const nodoMensaje = fragmento.querySelector('[data-estado-mensaje]');
  const botonReintentar = fragmento.querySelector('[data-estado-reintentar]');
  const textoBoton = fragmento.querySelector('[data-estado-reintentar-texto]');

  if (nodoTitulo) nodoTitulo.textContent = titulo;
  if (nodoMensaje) nodoMensaje.textContent = mensaje;
  if (botonReintentar && atributoReintento) {
    botonReintentar.classList.remove('hidden');
    botonReintentar.classList.add('inline-flex');
    botonReintentar.setAttribute(atributoReintento, '1');
    if (textoBoton) textoBoton.textContent = textoReintento;
  }

  return fragmento;
};

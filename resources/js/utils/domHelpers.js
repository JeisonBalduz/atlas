/**
 * Lectura segura de datasets JSON, mapas de selects estáticos y sincronización visual
 * de botones de filtro rápidos compartidos entre módulos.
 */

export const leerJsonDataset = (nodo, clave, fallback = []) => {
  if (!nodo?.dataset?.[clave]) return fallback;
  try {
    return JSON.parse(nodo.dataset[clave]);
  } catch {
    return fallback;
  }
};

export const leerMapaOpcionesSelect = (idSelect) => {
  const nodo = document.getElementById(idSelect);
  const mapa = {};
  if (!nodo) return mapa;

  Array.from(nodo.options || []).forEach((opcion) => {
    if (opcion.value !== '') {
      mapa[opcion.value] = opcion.textContent.trim();
    }
  });
  return mapa;
};

export const actualizarGrupoBotonesFiltro = (selectorBotones, valorActivo, atributoDato = 'data-filtro') => {
  document.querySelectorAll(selectorBotones).forEach((boton) => {
    const activo = boton.getAttribute(atributoDato) === valorActivo;
    boton.classList.toggle('bg-marca', activo);
    boton.classList.toggle('text-white', activo);
    boton.classList.toggle('border-marca', activo);
    boton.classList.toggle('bg-white', !activo);
    boton.classList.toggle('text-zinc-700', !activo);
    boton.classList.toggle('border-slate-200', !activo);
  });
};

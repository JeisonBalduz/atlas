import { Solicitud } from '/js/class/Solicitud.js';
import { inicializarDropdownsAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import {
  crearMarkupSelectLongitud,
  inicializarSelectsPersonalizados,
} from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { animarFilasTabla } from '/js/utils/animaciones.js';

export const IDIOMA_ES = {
  processing: 'Procesando registros...',
  search: 'Buscar:',
  searchPlaceholder: 'Filtrar registros...',
  lengthMenu: 'Mostrar _MENU_ registros',
  info: 'Mostrando _START_ al _END_ de _TOTAL_ registros',
  infoEmpty: 'Mostrando 0 registros',
  infoFiltered: '(filtrado de _MAX_ registros totales)',
  loadingRecords: 'Cargando datos...',
  zeroRecords: 'No se encontraron registros que coincidan con la búsqueda.',
  emptyTable: 'No hay registros disponibles en esta tabla.',
  paginate: {
    first: 'Primero',
    previous: 'Anterior',
    next: 'Siguiente',
    last: 'Último',
  },
  aria: {
    sortAscending: ': activar para ordenar ascendentemente',
    sortDescending: ': activar para ordenar descendentemente',
  },
};

// Recibe un select nativo de DataTables; lo oculta de forma estricta para que no reaparezca por cascada CSS.
const ocultarSelectNativo = (selectLongitud) => {
  selectLongitud.hidden = true;
  selectLongitud.className = 'custom-select-native hidden pointer-events-none';
  selectLongitud.setAttribute('tabindex', '-1');
  selectLongitud.setAttribute('aria-hidden', 'true');
};

const transformarSelectLongitud = (tablaElemento) => {
  const contenedorDt = tablaElemento.closest('.dt-container');
  if (!contenedorDt) return;

  const selectsLongitud = contenedorDt.querySelectorAll('.dt-length select');
  selectsLongitud.forEach((selectLongitud) => {
    ocultarSelectNativo(selectLongitud);

    const envolturaExistente = selectLongitud.closest('[data-custom-select]');
    if (envolturaExistente) {
      inicializarSelectsPersonalizados(envolturaExistente.parentElement || contenedorDt);
      return;
    }

    const valorActual = String(selectLongitud.value || '10');
    const opciones = [...selectLongitud.options].map((opcionElemento) => ({
      valor: String(opcionElemento.value),
      texto: String(opcionElemento.textContent || opcionElemento.value).trim(),
    }));

    const envoltura = document.createElement('div');
    envoltura.className = 'inline-block w-24 align-middle mx-1';
    envoltura.setAttribute('data-custom-select', '');

    const relativo = document.createElement('div');
    relativo.className = 'relative';
    envoltura.appendChild(relativo);

    selectLongitud.parentNode?.insertBefore(envoltura, selectLongitud);
    selectLongitud.setAttribute('data-placeholder', valorActual);
    relativo.appendChild(selectLongitud);

    relativo.insertAdjacentHTML('beforeend', crearMarkupSelectLongitud(opciones, valorActual));

    const botonTrigger = relativo.querySelector('.custom-select-trigger');
    if (selectLongitud.id && botonTrigger) {
      if (!botonTrigger.id) {
        botonTrigger.id = `${selectLongitud.id}-trigger`;
      }
      const labelExterna = contenedorDt.querySelector(`.dt-length label[for="${selectLongitud.id}"]`);
      if (labelExterna && !labelExterna.dataset.triggerVinculado) {
        labelExterna.dataset.triggerVinculado = '1';
        labelExterna.setAttribute('for', botonTrigger.id);
        labelExterna.addEventListener('click', (evento) => {
          if (evento.target.closest('[data-custom-select]')) return;
          evento.preventDefault();
          botonTrigger.click();
          botonTrigger.focus();
        });
      }
    }

    inicializarSelectsPersonalizados(envoltura.parentElement || contenedorDt);
  });

  window.lucide?.createIcons({ root: contenedorDt.querySelector('.dt-length') || contenedorDt });
};

export class GestorDataTable {
  constructor(
    selector,
    {
      url = null,
      datos = [],
      columnas,
      ordenInicial = [[0, 'asc']],
      obtenerFiltros = null,
      longitudPagina = 10,
      alCargar = null,
      alFiltrar = null,
      alAccionar = null,
      selectorDelegacion = null,
      retrasoBusquedaMs = 400,
    } = {}
  ) {
    this.instancia = null;
    this.controladorClick = null;
    this.selector = selector;
    const tablaElemento = document.querySelector(selector);
    this.tablaElemento = tablaElemento;
    if (!tablaElemento) return;

    if (typeof window.DataTable !== 'function') {
      mostrarToast('error', 'No se pudo cargar la librería DataTables 3.1.5.');
      return;
    }

    inicializarDropdownsAcciones();

    if (window.DataTable.ext) {
      window.DataTable.ext.errMode = 'none';
    }

    let longitudTransformada = false;
    const asegurarSelectLongitud = () => {
      if (longitudTransformada) return;
      if (tablaElemento.closest('.dt-container')?.querySelector('.dt-length select')) {
        longitudTransformada = true;
        transformarSelectLongitud(tablaElemento);
      }
    };

    const renderizarIconosTabla = () => {
      asegurarSelectLongitud();
      window.lucide?.createIcons({ root: tablaElemento });
      animarFilasTabla(tablaElemento);
      if (typeof alFiltrar === 'function' && this.instancia) {
        const filasFiltradas = this.instancia.rows({ search: 'applied' }).data().toArray();
        alFiltrar(filasFiltradas, this.instancia);
      }
    };

    const configuracion = {
      autoWidth: false,
      pageLength: longitudPagina,
      lengthMenu: [
        [10, 25, 50, 100],
        [10, 25, 50, 100],
      ],
      language: IDIOMA_ES,
      order: ordenInicial,
      columns: columnas,
      drawCallback: renderizarIconosTabla,
    };

    if (url) {
      let solicitudActiva = 0;
      configuracion.serverSide = true;
      configuracion.processing = true;
      configuracion.searchDelay = retrasoBusquedaMs;
      configuracion.ajax = async (datosSolicitud, callback) => {
        const numeroSolicitud = ++solicitudActiva;
        const filtros = typeof obtenerFiltros === 'function' ? obtenerFiltros() : {};
        const res = await Solicitud.post(
          url,
          { ...datosSolicitud, ...filtros },
          { claveCancelacion: `dt:${selector}` }
        );

        if (res.aborted) {
          if (numeroSolicitud === solicitudActiva) {
            this.instancia?.processing?.(false);
          }
          return;
        }

        if (!res.ok || !res.data || res.data.error) {
          mostrarToast('error', res.data?.error || res.message || 'Error al cargar los registros.');
          callback({ draw: datosSolicitud.draw, recordsTotal: 0, recordsFiltered: 0, data: [] });
          return;
        }

        if (typeof alCargar === 'function') alCargar(res.data);
        callback(res.data);
      };
    } else {
      configuracion.deferRender = true;
      configuracion.data = datos;
    }

    this.instancia = new window.DataTable(tablaElemento, configuracion);
    this.instancia.on('init', asegurarSelectLongitud);
    if (!url) {
      renderizarIconosTabla();
    }

    if (typeof alAccionar === 'function') {
      const contenedor = selectorDelegacion ? document.querySelector(selectorDelegacion) : tablaElemento;
      if (contenedor) {
        this.controladorClick = new AbortController();
        contenedor.addEventListener(
          'click',
          (evento) => {
            const boton = evento.target.closest('button[data-accion]');
            if (!boton || boton.disabled) return;

            const filaDom = boton.closest('tr');
            const registro = filaDom ? this.instancia?.row(filaDom).data() : null;
            if (!registro) return;

            alAccionar(boton.dataset.accion, registro, boton);
          },
          { signal: this.controladorClick.signal }
        );
      }
    }
  }

  recargar(mantenerPagina = true) {
    this.instancia?.ajax.reload(null, !mantenerPagina);
  }

  actualizarDatos(nuevosDatos) {
    this.instancia?.clear().rows.add(nuevosDatos).draw();
  }

  reemplazarDatos(nuevosDatos) {
    this.actualizarDatos(nuevosDatos);
  }

  filtrarColumna(indice, valor) {
    this.instancia?.column(indice).search(valor === 'todos' ? '' : valor).draw();
  }

  destruir() {
    this.controladorClick?.abort();
    this.controladorClick = null;
    const contenedorDt = this.instancia?.table()?.node()?.closest('.dt-container');
    contenedorDt?.querySelectorAll('.dt-length [data-custom-select]').forEach((wrapper) => {
      const selectNativo = wrapper.querySelector('select.custom-select-native');
      if (selectNativo && wrapper.parentNode) {
        wrapper.parentNode.insertBefore(selectNativo, wrapper);
      }
      wrapper.remove();
    });
    this.instancia?.destroy();
    this.instancia = null;
  }

  obtenerInstancia() {
    return this.instancia;
  }
}

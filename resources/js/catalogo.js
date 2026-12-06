import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import {
  crearAlertaConfirmacion,
  notificarErrorFormulario,
  notificarExitoFormulario,
} from '/js/components/alerta/alerta.js';
import { crearCheck } from '/js/components/check/crearCheck.js';
import { Modal } from '/js/components/modal/Modal.js';
import {
  actualizarOpcionesSelect,
  crearMarkupSelectPersonalizado,
  inicializarSelectsPersonalizados,
} from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import {
  construirColumnasCatalogo,
  construirConfigCatalogos,
  renderTablaVaciaCatalogo,
} from '/js/templates/tabla_catalogo.js';
import { leerJsonDataset } from '/js/utils/domHelpers.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';
import { cargarMunicipiosSelect } from '/js/utils/ubicacionSelects.js';

const renderCampoFormularioCatalogo = (campo, registroEditar) => {
  let valorActual = registroEditar ? (registroEditar[campo.nombre] ?? '') : '';
  if (campo.tipo === 'date' && valorActual) {
    valorActual = String(valorActual).slice(0, 10);
  }
  const idCampo = `modal-catalogo-${campo.nombre}`;

  if (campo.tipo === 'checkbox') {
    const marcado =
      registroEditar && valorActual !== ''
        ? Number(valorActual) === 1 || valorActual === true || valorActual === 'true'
        : (campo.valorDefecto ?? true);
    return crearCheck({
      id: idCampo,
      nombre: campo.nombre,
      etiqueta: campo.etiqueta,
      descripcion:
        campo.nombre === 'activo' || campo.nombre === 'estatus'
          ? 'Define si este registro aparece habilitado en los selectores de formularios.'
          : campo.descripcionCheck || 'Disponible inmediatamente en los formularios de Atlas.',
      marcado,
    });
  }

  if (campo.tipo === 'select') {
    return crearMarkupSelectPersonalizado({
      id: idCampo,
      nombre: campo.nombre,
      etiqueta: campo.etiqueta,
      opciones: campo.opciones || {},
      valorSeleccionado: valorActual,
      placeholder: 'Seleccionar opción...',
      requerido: Boolean(campo.requerido),
      buscador: true,
    });
  }

  const esTextarea = campo.tipo === 'textarea';
  const plantilla = document.getElementById(esTextarea ? 'tpl-campo-textarea-catalogo' : 'tpl-campo-input-catalogo');
  if (plantilla instanceof HTMLTemplateElement) {
    const wrapper = document.createElement('div');
    wrapper.appendChild(plantilla.content.cloneNode(true));
    const etiqueta = wrapper.querySelector('label');
    const control = wrapper.querySelector(esTextarea ? 'textarea' : 'input');

    if (etiqueta) {
      etiqueta.setAttribute('for', idCampo);
      etiqueta.textContent = campo.etiqueta;
    }
    if (control) {
      control.id = idCampo;
      control.name = campo.nombre;
      if (campo.maximo) control.maxLength = Number(campo.maximo);
      if (campo.requerido) control.required = true;
      if (esTextarea) {
        control.textContent = String(valorActual);
      } else {
        control.type = campo.tipo;
        control.setAttribute('value', String(valorActual));
        if (campo.min !== undefined) control.min = String(campo.min);
        if (campo.max !== undefined) control.max = String(campo.max);
        if (campo.step !== undefined) control.step = String(campo.step);
      }
    }
    return wrapper.innerHTML;
  }

  return '';
};

const renderFormularioCatalogo = (config, registroEditar) => {
  const plantillaForm = document.getElementById('tpl-form-modal-catalogo');
  if (plantillaForm instanceof HTMLTemplateElement) {
    const fragmento = plantillaForm.content.cloneNode(true);
    const formulario = fragmento.querySelector('#form-modal-catalogo');
    if (formulario) {
      formulario.innerHTML = config.campos.map((campo) => renderCampoFormularioCatalogo(campo, registroEditar)).join('');
    }
    return fragmento;
  }
  return '';
};

const leerPayloadFormulario = (formulario, campos) => {
  const payload = {};
  let valido = true;

  campos.forEach((campo) => {
    if (campo.soloFiltroModal) return;

    const control = formulario.elements[campo.nombre];
    if (!control) return;

    if (campo.tipo === 'checkbox') {
      payload[campo.nombre] = Boolean(control.checked);
      return;
    }

    const valorTexto = String(control.value || '').trim();
    if (campo.requerido && !valorTexto) valido = false;

    const esNumerico = campo.tipo === 'number' || campo.nombre.endsWith('_id');
    if (valorTexto === '') {
      payload[campo.nombre] = null;
    } else {
      payload[campo.nombre] = esNumerico ? Number(valorTexto) : valorTexto;
    }
  });

  return valido ? payload : null;
};

const actualizarPestanaActiva = (botones, activoBtn) => {
  botones.forEach((btn) => {
    const activo = btn === activoBtn;
    btn.setAttribute('aria-selected', String(activo));
    btn.classList.toggle('bg-marca', activo);
    btn.classList.toggle('text-white', activo);
    btn.classList.toggle('bg-white', !activo);
    btn.classList.toggle('text-zinc-500', !activo);
  });
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const contenedorTabla = document.getElementById('contenedor-tabla-catalogo');
  const tituloTabla = document.getElementById('titulo-tabla-catalogo');
  const envolturaTabla = document.getElementById('envoltura-tabla-catalogo');
  const botonesPestana = document.querySelectorAll('.pestana-catalogo');
  const btnNuevo = document.getElementById('btn-nuevo-catalogo');

  const barraFiltros = document.getElementById('filtros-tabla-catalogo');
  const envolturaFiltroEstado = document.getElementById('envoltura-filtro-estado');
  const envolturaFiltroMunicipio = document.getElementById('envoltura-filtro-municipio');
  const envolturaFiltroActivo = document.getElementById('envoltura-filtro-activo');
  const filtroEstado = document.getElementById('filtro-catalogo-estado');
  const filtroMunicipio = document.getElementById('filtro-catalogo-municipio');
  const filtroActivo = document.getElementById('filtro-catalogo-activo');

  const estadosMapa = leerJsonDataset(contenedorTabla, 'estados', {});
  const configCatalogos = construirConfigCatalogos(estadosMapa);
  const modalFormulario = new Modal('#modal-formulario-catalogo');
  const modalEliminar = new Modal('#modal-eliminar-catalogo');

  let catalogoActivo = 'estatus';
  let tablaActual = null;
  let sincronizandoFiltros = false;

  const actualizarMapaEstados = (listaEstados) => {
    Object.keys(estadosMapa).forEach((clave) => delete estadosMapa[clave]);
    listaEstados.forEach((item) => {
      if (item?.estado_id && item?.estado) {
        estadosMapa[String(item.estado_id)] = item.estado;
      }
    });

    sincronizandoFiltros = true;
    actualizarOpcionesSelect(
      '#filtro-catalogo-estado',
      { todos: 'Todos los estados', ...estadosMapa },
      filtroEstado?.value || 'todos'
    );
    sincronizandoFiltros = false;
  };

  const cargarMunicipiosSelectFiltro = async (selector, estadoId, valorSeleccionado = '', incluirTodos = false) => {
    sincronizandoFiltros = incluirTodos;
    await cargarMunicipiosSelect({
      selector,
      estadoId,
      valorSeleccionado,
      incluirTodos,
    });
    sincronizandoFiltros = false;
  };

  const configurarVisibilidadFiltros = (config) => {
    const filtros = config?.filtros || {};
    const hayFiltros = Boolean(filtros.estado || filtros.municipio || filtros.activo);

    barraFiltros?.classList.toggle('grid', hayFiltros);
    barraFiltros?.classList.toggle('hidden', !hayFiltros);
    envolturaFiltroEstado?.classList.toggle('hidden', !filtros.estado);
    envolturaFiltroMunicipio?.classList.toggle('hidden', !filtros.municipio);
    envolturaFiltroActivo?.classList.toggle('hidden', !filtros.activo);
  };

  const reiniciarFiltros = () => {
    sincronizandoFiltros = true;
    actualizarOpcionesSelect('#filtro-catalogo-estado', { todos: 'Todos los estados', ...estadosMapa }, 'todos');
    actualizarOpcionesSelect('#filtro-catalogo-municipio', { todos: 'Todos los municipios' }, 'todos');
    actualizarOpcionesSelect(
      '#filtro-catalogo-activo',
      { todos: 'Todos', 1: 'Solo activos', 0: 'Solo inactivos' },
      'todos'
    );
    sincronizandoFiltros = false;
  };

  const obtenerParametrosFiltro = (config) => {
    const filtros = config?.filtros || {};
    const mapa = {};
    if (filtros.estado) mapa.estado = filtroEstado;
    if (filtros.municipio) mapa.municipio = filtroMunicipio;
    if (filtros.activo) mapa.activo = filtroActivo;
    return leerFiltros(mapa);
  };

  const cargarCatalogo = async (claveCatalogo) => {
    const config = configCatalogos[claveCatalogo];
    if (!config) return;
    if (tituloTabla) {
      tituloTabla.innerHTML = `${config.titulo} <span class="text-red-600">INCES</span>`;
    }

    configurarVisibilidadFiltros(config);
    const params = obtenerParametrosFiltro(config);

    const res = await Solicitud.get(`/api/catalogos/${claveCatalogo}`, {
      params,
      claveCancelacion: 'catalogo-lista',
    });

    if (res.aborted) return;
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo consultar la tabla maestra.');
      return;
    }

    const datos = Array.isArray(res.data.data) ? res.data.data : [];
    if (claveCatalogo === 'estados' && Object.keys(params).length === 0) {
      actualizarMapaEstados(datos);
    }

    const columnas = construirColumnasCatalogo(config, estadosMapa);

    tablaActual?.destruir();
    if (envolturaTabla) envolturaTabla.innerHTML = renderTablaVaciaCatalogo(columnas);

    tablaActual = new GestorDataTable('#tabla-catalogo', {
      datos,
      columnas,
      ordenInicial: [[0, 'asc']],
    });
  };

  const vincularSelectsModal = (dialogo, registroEditar) => {
    const selectEstadoModal = dialogo.querySelector('#modal-catalogo-estado_id');
    const selectMunicipioModal = dialogo.querySelector('#modal-catalogo-municipio_id');

    if (catalogoActivo === 'dias_feriados') {
      const chkRecurrente = dialogo.querySelector('#modal-catalogo-es_recurrente');
      const wrapFecha = dialogo.querySelector('#modal-catalogo-fecha')?.closest('div');
      const wrapMes = dialogo.querySelector('#modal-catalogo-mes')?.closest('div');
      const wrapDia = dialogo.querySelector('#modal-catalogo-dia')?.closest('div');

      const alternarModalidadFeriado = () => {
        const recurrente = Boolean(chkRecurrente?.checked);
        wrapFecha?.classList.toggle('hidden', recurrente);
        wrapMes?.classList.toggle('hidden', !recurrente);
        wrapDia?.classList.toggle('hidden', !recurrente);
      };

      chkRecurrente?.addEventListener('change', alternarModalidadFeriado);
      alternarModalidadFeriado();
      return;
    }

    if (catalogoActivo === 'parroquias' && selectEstadoModal && selectMunicipioModal) {
      const estadoInicial = registroEditar
        ? String(registroEditar?.municipio?.estado_id || '')
        : filtroEstado?.value && filtroEstado.value !== 'todos'
          ? filtroEstado.value
          : '';

      const municipioInicial = registroEditar
        ? String(registroEditar.municipio_id || '')
        : filtroMunicipio?.value && filtroMunicipio.value !== 'todos'
          ? filtroMunicipio.value
          : '';

      if (estadoInicial) {
        actualizarOpcionesSelect('#modal-catalogo-estado_id', estadosMapa, estadoInicial);
        cargarMunicipiosSelectFiltro('#modal-catalogo-municipio_id', estadoInicial, municipioInicial);
      }

      selectEstadoModal.addEventListener('change', () => {
        cargarMunicipiosSelectFiltro('#modal-catalogo-municipio_id', selectEstadoModal.value, '');
      });
      return;
    }

    if (!registroEditar && selectEstadoModal && filtroEstado?.value && filtroEstado.value !== 'todos') {
      actualizarOpcionesSelect('#modal-catalogo-estado_id', estadosMapa, filtroEstado.value);
    }
  };

  const abrirModalRegistro = (registroEditar = null) => {
    const config = configCatalogos[catalogoActivo];
    const nodoFormulario = renderFormularioCatalogo(config, registroEditar);
    modalFormulario.abrir({
      titulo: registroEditar ? `Editar en ${config.titulo}` : `Nuevo en ${config.titulo}`,
      subtitulo: 'Los cambios se guardan directamente en la base de datos.',
      ...(nodoFormulario instanceof Node
        ? { contenidoNodo: nodoFormulario }
        : { contenidoHtml: nodoFormulario }),
      textoConfirmar: registroEditar ? 'Actualizar' : 'Guardar',
      textoCargando: 'Guardando...',
      alConfirmar: async (dlg) => {
        const formulario = dlg.querySelector('#form-modal-catalogo');
        const payload = formulario ? leerPayloadFormulario(formulario, config.campos) : null;
        if (!payload) {
          notificarErrorFormulario(formulario, 'Completa todos los campos obligatorios de la tabla maestra.');
          return false;
        }

        const res = registroEditar
          ? await Solicitud.put(`/api/catalogos/${catalogoActivo}/${registroEditar[config.claveId]}`, payload)
          : await Solicitud.post(`/api/catalogos/${catalogoActivo}`, payload);

        if (!res.ok || !res.data?.ok) {
          notificarErrorFormulario(formulario, res.message || 'No se pudo guardar el registro.');
          return false;
        }

        notificarExitoFormulario(formulario, res.data.message || 'Registro guardado correctamente.');
        cargarCatalogo(catalogoActivo);
        return true;
      },
    });

    if (modalFormulario.dialogo) vincularSelectsModal(modalFormulario.dialogo, registroEditar);
  };

  const abrirModalEstadoCatalogo = (registro, activar) => {
    const config = configCatalogos[catalogoActivo];
    const id = registro[config.claveId];
    const campoPrincipal = config.campos[0]?.nombre;
    const etiquetaItem = campoPrincipal && registro[campoPrincipal] ? registro[campoPrincipal] : `#${id}`;
    const esEliminacionFisica = config.tieneActivo === false;

    const titulo = esEliminacionFisica
      ? 'Confirmar eliminación de registro'
      : activar
        ? 'Confirmar activación de registro'
        : 'Confirmar desactivación de registro';

    const mensajeHtml = esEliminacionFisica
      ? `¿Estás seguro de eliminar <strong>${etiquetaItem}</strong> de <strong>${config.titulo}</strong>? Esta acción no podrá completarse si está asociado a otros registros.`
      : activar
        ? `¿Estás seguro de que deseas activar <strong>${etiquetaItem}</strong> en <strong>${config.titulo}</strong>? Volverá a aparecer en los selectores de formularios.`
        : `¿Deseas desactivar <strong>${etiquetaItem}</strong> en <strong>${config.titulo}</strong>? Dejará de mostrarse en los selectores de formularios, pero se mantendrá en el historial.`;

    const textoConfirmar = esEliminacionFisica
      ? 'Eliminar registro'
      : activar
        ? 'Activar registro'
        : 'Desactivar registro';

    modalEliminar.abrir({
      titulo,
      subtitulo: config.titulo,
      contenidoHtml: crearAlertaConfirmacion({
        variante: activar ? 'green' : 'red',
        icono: esEliminacionFisica ? 'trash-2' : activar ? 'check-circle' : 'ban',
        mensajeHtml,
      }),
      textoConfirmar,
      varianteConfirmar: activar ? 'green' : 'red',
      textoCargando: 'Procesando...',
      alConfirmar: async () => {
        const res = activar
          ? await Solicitud.post(`/api/catalogos/${catalogoActivo}/activar/${id}`, {})
          : await Solicitud.delete(`/api/catalogos/${catalogoActivo}/${id}`);

        if (!res.ok || !res.data?.ok) {
          mostrarToast('error', res.message || 'No se pudo procesar el registro.');
          return false;
        }

        mostrarToast(
          'success',
          res.data.message || (esEliminacionFisica ? 'Registro eliminado correctamente.' : activar ? 'Registro activado correctamente.' : 'Registro desactivado correctamente.')
        );
        cargarCatalogo(catalogoActivo);
        return true;
      },
    });
  };

  envolturaTabla?.addEventListener('click', (evento) => {
    const boton = evento.target.closest('button[data-accion]');
    if (!boton || !tablaActual) return;
    const registro = tablaActual.obtenerInstancia()?.row(boton.closest('tr')).data();
    if (!registro) return;

    if (boton.dataset.accion === 'editar') abrirModalRegistro(registro);
    if (boton.dataset.accion === 'activar') abrirModalEstadoCatalogo(registro, true);
    if (boton.dataset.accion === 'eliminar') abrirModalEstadoCatalogo(registro, false);
  });

  filtroEstado?.addEventListener('change', async () => {
    if (sincronizandoFiltros) return;
    if (catalogoActivo === 'parroquias') {
      await Promise.all([
        cargarMunicipiosSelectFiltro('#filtro-catalogo-municipio', filtroEstado.value, 'todos', true),
        cargarCatalogo(catalogoActivo),
      ]);
      return;
    }
    cargarCatalogo(catalogoActivo);
  });

  filtroMunicipio?.addEventListener('change', () => {
    if (sincronizandoFiltros) return;
    cargarCatalogo(catalogoActivo);
  });

  filtroActivo?.addEventListener('change', () => {
    if (sincronizandoFiltros) return;
    cargarCatalogo(catalogoActivo);
  });

  botonesPestana.forEach((boton) => {
    boton.addEventListener('click', () => {
      catalogoActivo = boton.dataset.catalogo;
      actualizarPestanaActiva(botonesPestana, boton);
      reiniciarFiltros();
      cargarCatalogo(catalogoActivo);
    });
  });

  vincularBotonRefrescarTabla({
    boton: envolturaTabla?.closest('[data-contenedor-tabla]')?.querySelector('[data-btn-refrescar-tabla]') || null,
    alLimpiar: () => reiniciarFiltros(),
    recargar: () => cargarCatalogo(catalogoActivo),
  });

  btnNuevo?.addEventListener('click', () => abrirModalRegistro(null));
  cargarCatalogo(catalogoActivo);
});

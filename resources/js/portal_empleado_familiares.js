import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { limpiarAlertaFormulario, notificarErrorFormulario } from '/js/components/alerta/alerta.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearDropdownAcciones, inicializarDropdownsAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { Modal } from '/js/components/modal/Modal.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';

const seleccionarValorCustomSelect = (selector, valor) => {
  const select = document.querySelector(selector);
  if (!select) return;
  const valorTexto = String(valor ?? '');
  select.value = valorTexto;
  const wrap = select.closest('[data-custom-select]');
  const item = wrap?.querySelector(`[data-select-item][data-value="${valorTexto}"]`);
  if (item instanceof HTMLElement) {
    item.click();
  } else {
    select.dispatchEvent(new Event('change', { bubbles: true }));
  }
};
import { mostrarToast } from '/js/components/toast/toast.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { formatearFecha, inicializarCampoFechaDobleFormato, inicializarRangoFechasDobleFormato } from '/js/utils/formatearFecha.js';
import { escaparHtml } from '/js/utils/html.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

document.addEventListener('DOMContentLoaded', async () => {
  inicializarSelectsPersonalizados();
  inicializarDropdownsAcciones();
  if (!document.getElementById('tabla-portal-familiares')) return;

  const filtroParentesco = document.getElementById('filtro-pf-parentesco');
  const filtroGenero = document.getElementById('filtro-pf-genero');
  const modal = new Modal('#modal-familiar-portal');
  const form = document.getElementById('form-familiar-portal');
  const inputFamiliaId = document.getElementById('pf_familia_id');
  const campoFechaNac = inicializarCampoFechaDobleFormato('#pf_fecha_nacimiento', {
    inputIso: document.getElementById('pf_fecha_nacimiento_iso'),
    maxDate: new Date(),
  });

  let tabla = null;
  const rango = inicializarRangoFechasDobleFormato('#filtro-pf-inicio', '#filtro-pf-fin', {
    alCambiarRango: () => cargar(),
  });

  const abrirNuevo = () => {
    form.reset();
    limpiarAlertaFormulario(form);
    inputFamiliaId.value = '';
    campoFechaNac?.limpiar();
    modal.abrir({ titulo: 'Registrar Familiar', subtitulo: 'Se vinculará automáticamente a tu expediente.' });
  };

  const abrirEditar = (row) => {
    form.reset();
    limpiarAlertaFormulario(form);
    inputFamiliaId.value = String(row.familia_id);
    seleccionarValorCustomSelect('#pf_parentesco_id', row.parentesco_id);
    seleccionarValorCustomSelect('#pf_genero', row.genero);
    seleccionarValorCustomSelect('#pf_nacionalidad', row.nacionalidad);
    document.getElementById('pf_primer_nombre').value = row.primer_nombre || '';
    document.getElementById('pf_segundo_nombre').value = row.segundo_nombre || '';
    document.getElementById('pf_primer_apellido').value = row.primer_apellido || '';
    document.getElementById('pf_segundo_apellido').value = row.segundo_apellido || '';
    document.getElementById('pf_cedula').value = row.cedula_num || '';
    document.getElementById('pf_tomo').value = row.tomo || 1;
    document.getElementById('pf_folio').value = row.folio || 1;
    campoFechaNac?.establecerIso(row.fecha_nacimiento || '');
    modal.abrir({ titulo: 'Editar Familiar', subtitulo: row.nombre_completo });
  };

  const cargar = async () => {
    const params = leerFiltros({
      parentesco: filtroParentesco,
      genero: filtroGenero,
      fechaInicio: rango?.inicio,
      fechaFin: rango?.fin,
    });
    const res = await Solicitud.get('/api/portal-empleado/familiares', { params });
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo cargar tu carga familiar.');
      return;
    }

    const r = res.data.resumen || {};
    animarValorMetrica('#kpi-pf-total', r.total ?? 0);
    animarValorMetrica('#kpi-pf-hijos', r.hijos ?? 0);
    animarValorMetrica('#kpi-pf-padres', r.conyuge_padres ?? 0);
    animarValorMetrica('#kpi-pf-disc', r.con_discapacidad ?? 0);

    const filas = Array.isArray(res.data.data) ? res.data.data : [];
    if (!tabla) {
      tabla = new GestorDataTable('#tabla-portal-familiares', {
        datos: filas,
        ordenInicial: [[0, 'asc']],
        columnas: [
          {
            data: 'nombre_completo',
            render: (v, _t, row) => `<div><p class="font-semibold text-zinc-900">${escaparHtml(v)}</p><p class="text-xs text-zinc-500">${escaparHtml(row.cedula || '')}</p></div>`,
          },
          { data: 'parentesco', className: 'text-center', render: (v) => crearBadge(v, 'marca') },
          { data: 'genero', className: 'text-center' },
          { data: 'fecha_nacimiento', render: (v, t) => (t === 'sort' || t === 'type' ? v || '' : formatearFecha(v)) },
          { data: null, className: 'text-center', render: (_v, _t, row) => `<span class="text-xs text-zinc-600">${row.tomo ?? 0} / ${row.folio ?? 0}</span>` },
          { data: 'con_discapacidad', className: 'text-center', render: (v) => (v ? crearBadge('Sí', 'sky') : '<span class="text-xs text-zinc-400">No</span>') },
          {
            data: null,
            orderable: false,
            searchable: false,
            className: 'text-right',
            render: (_v, _t, row) =>
              crearDropdownAcciones({
                etiqueta: 'Acciones',
                variante: 'zinc',
                items: [{ accion: 'editar', etiqueta: 'Editar Familiar', icono: 'pencil', variante: 'marca', id: row.familia_id }],
              }),
          },
        ],
        alAccionar: (accion, row) => {
          if (accion === 'editar') abrirEditar(row);
        },
      });
    } else {
      tabla.reemplazarDatos(filas);
    }
  };

  document.getElementById('btn-nuevo-familiar-portal')?.addEventListener('click', abrirNuevo);
  document.getElementById('btn-cancelar-pf')?.addEventListener('click', () => modal.cerrar());
  filtroParentesco?.addEventListener('change', cargar);
  filtroGenero?.addEventListener('change', cargar);
  vincularBotonRefrescarTabla(document.getElementById('btn-refrescar-tabla-portal-familiares'), cargar);

  form?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    limpiarAlertaFormulario(form);
    const fd = new FormData(form);
    const fNac = campoFechaNac?.obtenerIso() || '';
    if (!fNac) {
      notificarErrorFormulario(form, 'La fecha de nacimiento es obligatoria.');
      return;
    }
    fd.set('fecha_nacimiento', fNac);

    const famId = inputFamiliaId.value.trim();
    const url = famId ? `/api/portal-empleado/familiares/${famId}` : '/api/portal-empleado/familiares';
    const res = await Solicitud.post(url, fd);
    if (!res.ok || !res.data?.ok) {
      notificarErrorFormulario(form, res.message || 'No se pudo guardar el familiar.');
      return;
    }
    mostrarToast('success', res.data.message || 'Familiar guardado.');
    modal.cerrar();
    await cargar();
  });

  await cargar();
});

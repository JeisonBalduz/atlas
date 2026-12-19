import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { limpiarAlertaFormulario, notificarErrorFormulario } from '/js/components/alerta/alerta.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearDropdownAcciones, inicializarDropdownsAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { Modal } from '/js/components/modal/Modal.js';
import { abrirModalHistorialMovimientos } from '/js/components/modal/abrirModalHistorialMovimientos.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { formatearFecha, inicializarCampoFechaDobleFormato, inicializarRangoFechasDobleFormato } from '/js/utils/formatearFecha.js';
import { escaparHtml } from '/js/utils/html.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

const VARIANTES_TIPO = {
  REGLAMENTARIA: 'green',
  ESPECIAL: 'sky',
  RECONVENCION_LABORAL: 'yellow',
};

document.addEventListener('DOMContentLoaded', async () => {
  inicializarSelectsPersonalizados();
  inicializarDropdownsAcciones();

  const filtroTipo = document.getElementById('filtro-jub-tipo');
  const filtroFeVida = document.getElementById('filtro-jub-fevida');
  const filtroEstatus = document.getElementById('filtro-jub-estatus');
  const modal = new Modal('#modal-registrar-jubilado');
  const form = document.getElementById('form-jubilado');
  const selectEmp = document.getElementById('jub_empleado_id');
  const selectTipo = document.getElementById('jub_tipo');
  const selectSubtipo = document.getElementById('jub_subtipo');
  const chkExterior = document.getElementById('jub_reside_exterior');

  const campoFechaJub = inicializarCampoFechaDobleFormato('#jub_fecha', {
    inputIso: document.getElementById('jub_fecha_iso'),
  });
  const rango = inicializarRangoFechasDobleFormato('#filtro-jub-inicio', '#filtro-jub-fin', {
    alCambiarRango: () => cargar(),
  });

  const actualizarSeccionesModal = () => {
    const tipo = selectTipo?.value || '';
    const subtipo = selectSubtipo?.value || '';
    document.getElementById('jub-wrap-subtipo')?.classList.toggle('hidden', tipo !== 'ESPECIAL');
    document.getElementById('jub-wrap-aprob-gerencia')?.classList.toggle('hidden', tipo !== 'ESPECIAL');
    document.getElementById('jub-recaudos-salud')?.classList.toggle('hidden', !(tipo === 'ESPECIAL' && subtipo === 'SALUD_INCAPACIDAD'));
    document.getElementById('jub-recaudos-reconvencion')?.classList.toggle('hidden', tipo !== 'RECONVENCION_LABORAL');
    document.getElementById('jub-wrap-exterior')?.classList.toggle('hidden', !chkExterior?.checked);
  };

  selectTipo?.addEventListener('change', actualizarSeccionesModal);
  selectSubtipo?.addEventListener('change', actualizarSeccionesModal);
  chkExterior?.addEventListener('change', actualizarSeccionesModal);

  selectEmp?.addEventListener('change', async () => {
    const id = Number(selectEmp.value || 0);
    const panel = document.getElementById('jub-panel-evaluacion');
    const txt = document.getElementById('jub-eval-detalle');
    if (!id) {
      panel?.classList.add('hidden');
      return;
    }
    const res = await Solicitud.get(`/api/jubilados/evaluar/${id}`);
    if (res.ok && res.data?.ok && res.data.data) {
      const ev = res.data.data;
      if (txt) {
        txt.innerHTML = `Edad: <strong>${ev.edad} años</strong> · Servicio: <strong>${ev.anos_servicio} años</strong> · ${escaparHtml(ev.motivo_evaluacion || '')}`;
      }
      panel?.classList.remove('hidden');
    }
  });

  let tabla = null;
  const cargar = async () => {
    const params = leerFiltros({
      tipoJubilacion: filtroTipo,
      feVidaVigente: filtroFeVida,
      estatusTexto: filtroEstatus,
      fechaInicio: rango?.inicio,
      fechaFin: rango?.fin,
    });
    const res = await Solicitud.get('/api/jubilados', { params });
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo cargar el padrón de jubilados.');
      return;
    }

    const r = res.data.resumen || {};
    animarValorMetrica('#kpi-jub-total', r.total ?? 0);
    animarValorMetrica('#kpi-jub-reg', r.reglamentaria ?? 0);
    animarValorMetrica('#kpi-jub-esp', Number(r.especial ?? 0) + Number(r.reconvencion ?? 0));
    animarValorMetrica('#kpi-jub-fevida', r.fe_vida_pendiente ?? 0);

    const filas = Array.isArray(res.data.data) ? res.data.data : [];
    if (!tabla) {
      tabla = new GestorDataTable('#tabla-jubilados', {
        datos: filas,
        ordenInicial: [[3, 'desc']],
        columnas: [
          {
            data: 'nombre_completo',
            render: (v, _t, row) => renderColumnaTrabajador({ nombre: v, cedula: row.cedula, nivelAcademico: row.cargo }),
          },
          {
            data: 'tipo_label',
            className: 'text-center',
            render: (v, _t, row) => crearBadge(v, VARIANTES_TIPO[row.tipo_jubilacion] || 'zinc'),
          },
          {
            data: null,
            className: 'text-center',
            render: (_v, _t, row) => `<span class="text-xs text-zinc-700">${row.edad_al_jubilar ?? '—'} años / ${row.anos_servicio ?? '—'} serv.</span>`,
          },
          { data: 'fecha_jubilacion', render: (v, t) => (t === 'sort' || t === 'type' ? v || '' : formatearFecha(v)) },
          {
            data: 'fe_vida_vigente',
            className: 'text-center',
            render: (v, _t, row) => crearBadge(v ? 'Vigente' : 'Pendiente', v ? 'green' : 'red') + (row.reside_exterior ? ' ' + crearBadge('Exterior', 'sky') : ''),
          },
          { data: 'estatus', className: 'text-center', render: (v) => crearBadge(v || '—', v === 'ACTIVO' ? 'marca' : 'zinc') },
          {
            data: null,
            orderable: false,
            searchable: false,
            className: 'text-right',
            render: (_v, _t, row) =>
              crearDropdownAcciones({
                etiqueta: 'Acciones',
                variante: 'zinc',
                items: [
                  { accion: 'historial', etiqueta: 'Ver Historial', icono: 'history', variante: 'sky', id: row.empleado_id },
                ],
              }),
          },
        ],
        alAccionar: (accion, row) => {
          if (accion === 'historial') {
            abrirModalHistorialMovimientos({ tipo: 'empleado', id: row.empleado_id, titulo: `Historial · ${row.nombre_completo}` });
          }
        },
      });
    } else {
      tabla.reemplazarDatos(filas);
    }
  };

  document.getElementById('btn-abrir-modal-jubilado')?.addEventListener('click', () => {
    form.reset();
    limpiarAlertaFormulario(form);
    document.getElementById('jub-panel-evaluacion')?.classList.add('hidden');
    actualizarSeccionesModal();
    modal.abrir();
  });
  document.getElementById('btn-cancelar-jub')?.addEventListener('click', () => modal.cerrar());
  filtroTipo?.addEventListener('change', cargar);
  filtroFeVida?.addEventListener('change', cargar);
  filtroEstatus?.addEventListener('change', cargar);
  vincularBotonRefrescarTabla(document.getElementById('btn-refrescar-tabla-jubilados'), cargar);

  form?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    limpiarAlertaFormulario(form);
    const fd = new FormData(form);
    const fIso = campoFechaJub?.obtenerIso() || '';
    if (fIso) fd.set('fecha_jubilacion', fIso);

    const res = await Solicitud.post('/api/jubilados', fd);
    if (!res.ok || !res.data?.ok) {
      notificarErrorFormulario(form, res.message || 'No se pudo guardar el registro.');
      return;
    }
    mostrarToast('success', res.data.message || 'Registro de jubilación guardado.');
    modal.cerrar();
    await cargar();
  });

  await cargar();
});

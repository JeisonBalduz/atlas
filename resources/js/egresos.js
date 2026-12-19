import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { limpiarAlertaFormulario, notificarErrorFormulario, notificarExitoFormulario } from '/js/components/alerta/alerta.js';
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

const VARIANTES_FLUJO = {
  SOLICITUD: 'yellow',
  REVISION_JEFA_RRHH: 'sky',
  APROBACION_REGIONAL: 'marca',
  CERRADO_ENVIADO_CARACAS: 'green',
  RECHAZADO: 'red',
};

const ETIQUETAS_ETAPA = {
  REVISION_JEFA_RRHH: 'Avanzar a Revisión Jefa RRHH',
  APROBACION_REGIONAL: 'Avanzar a Aprobación Regional / Gerencia',
  CERRADO_ENVIADO_CARACAS: 'Cerrar y Enviar a Caracas (Desactivar empleado)',
  RECHAZADO: 'Rechazar solicitud',
};

document.addEventListener('DOMContentLoaded', async () => {
  inicializarSelectsPersonalizados();
  inicializarDropdownsAcciones();

  const selectEmp = document.getElementById('egr_empleado_id');
  const selectCat = document.getElementById('egr_categoria');
  const selectSub = document.getElementById('egr_subtipo');
  const boxRecaudos = document.getElementById('egr-recaudos-dinamicos');
  const form = document.getElementById('form-nuevo-egreso');

  const modalEtapa = new Modal('#modal-etapa-egreso');
  const formEtapa = document.getElementById('form-etapa-egreso');

  const filtroCat = document.getElementById('filtro-egr-cat');
  const filtroFlujo = document.getElementById('filtro-egr-flujo');
  const filtroDepto = document.getElementById('filtro-egr-depto');

  const campoFechaNotif = inicializarCampoFechaDobleFormato('#egr_fecha_notif', { inputIso: document.getElementById('egr_fecha_notif_iso') });
  const rango = inicializarRangoFechasDobleFormato('#filtro-egr-inicio', '#filtro-egr-fin', { alCambiarRango: () => cargar() });

  const actualizarSubtiposYRecaudos = async () => {
    const cat = selectCat?.value || '';
    const subtipos = (window.ATLAS_SUBTIPOS_EGRESO || {})[cat] || [];
    if (selectSub) {
      selectSub.innerHTML = `<option value="">Seleccionar subtipo...</option>` +
        subtipos.map((s) => `<option value="${escaparHtml(s)}">${escaparHtml(s)}</option>`).join('');
      const wrap = selectSub.closest('[data-custom-select]');
      if (wrap) {
        const list = wrap.querySelector('.custom-select-options');
        if (list) {
          list.innerHTML = subtipos.map((s) => `<div data-select-item data-value="${escaparHtml(s)}" data-label="${escaparHtml(s)}" data-search="${escaparHtml(s.toLowerCase())}" class="flex items-center justify-between px-3 py-2 rounded-lg hover:bg-zinc-100 cursor-pointer text-xs"><span class="font-semibold text-zinc-900">${escaparHtml(s)}</span></div>`).join('');
        }
      }
    }

    const empId = Number(selectEmp?.value || 0);
    if (!empId || !cat) {
      boxRecaudos?.classList.add('hidden');
      if (boxRecaudos) boxRecaudos.innerHTML = '';
      return;
    }

    const res = await Solicitud.get(`/api/egresos/recaudos/${empId}`, { params: { categoria: cat } });
    if (!res.ok || !res.data?.ok) {
      boxRecaudos?.classList.add('hidden');
      return;
    }
    const lista = Array.isArray(res.data.data) ? res.data.data : [];
    if (!lista.length) {
      boxRecaudos?.classList.add('hidden');
      return;
    }
    boxRecaudos.classList.remove('hidden');
    boxRecaudos.innerHTML = `<p class="text-xs font-bold uppercase tracking-wider text-zinc-600">Recaudos requeridos</p>` +
      lista.map((r) => `
        <div class="rounded-xl border ${r.cargado ? 'border-green-200 bg-green-50' : 'border-yellow-200 bg-white'} p-2.5 space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold text-zinc-900">${escaparHtml(r.etiqueta)}${r.obligatorio ? ' *' : ''}</span>
            ${r.cargado ? crearBadge('En expediente', 'green') : crearBadge(r.obligatorio ? 'Requerido' : 'Opcional', r.obligatorio ? 'yellow' : 'zinc')}
          </div>
          <input type="file" name="${escaparHtml(r.clave)}" accept=".pdf,.jpg,.jpeg,.png,.webp"
            class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs file:mr-2 file:rounded file:border-0 file:bg-zinc-900 file:px-2 file:py-1 file:text-xs file:text-white cursor-pointer" />
        </div>
      `).join('');
  };

  selectEmp?.addEventListener('change', actualizarSubtiposYRecaudos);
  selectCat?.addEventListener('change', actualizarSubtiposYRecaudos);

  let tabla = null;
  const cargar = async () => {
    const params = leerFiltros({
      categoriaEgreso: filtroCat,
      estatusFlujo: filtroFlujo,
      departamento: filtroDepto,
      fechaInicio: rango?.inicio,
      fechaFin: rango?.fin,
    });
    const res = await Solicitud.get('/api/egresos', { params });
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron cargar los egresos.');
      return;
    }
    const r = res.data.resumen || {};
    animarValorMetrica('#kpi-egr-total', r.total ?? 0);
    animarValorMetrica('#kpi-egr-solicitud', r.en_solicitud ?? 0);
    animarValorMetrica('#kpi-egr-revision', Number(r.en_revision ?? 0) + Number(r.aprobacion_regional ?? 0));
    animarValorMetrica('#kpi-egr-cerrados', r.cerrados ?? 0);

    const filas = Array.isArray(res.data.data) ? res.data.data : [];
    if (!tabla) {
      tabla = new GestorDataTable('#tabla-egresos', {
        datos: filas,
        ordenInicial: [[4, 'desc']],
        columnas: [
          {
            data: 'nombre_completo',
            render: (v, _t, row) => renderColumnaTrabajador({ nombre: v, cedula: row.cedula, nivelAcademico: row.cargo }),
          },
          {
            data: 'categoria_label',
            render: (v, _t, row) => `<div><p class="text-xs font-semibold text-zinc-900">${escaparHtml(v)}</p><p class="text-[11px] text-zinc-500">${escaparHtml(row.subtipo_egreso || row.tipo_egreso)}</p></div>`,
          },
          { data: 'num_resolucion_egreso', render: (v) => `<span class="text-xs font-mono text-zinc-700">${escaparHtml(v)}</span>` },
          { data: 'estatus_flujo', className: 'text-center', render: (v, _t, row) => crearBadge(row.estatus_flujo_label || v, VARIANTES_FLUJO[v] || 'zinc') },
          { data: 'fecha', render: (v, t) => (t === 'sort' || t === 'type' ? v || '' : formatearFecha(v)) },
          {
            data: null,
            orderable: false,
            searchable: false,
            className: 'text-right',
            render: (_v, _t, row) => {
              const items = [];
              if (Array.isArray(row.siguientes_etapas) && row.siguientes_etapas.length > 0) {
                items.push({ accion: 'etapa', etiqueta: 'Avanzar Etapa', icono: 'arrow-right-circle', variante: 'marca', id: row.dtegreso_id });
              }
              items.push({ accion: 'historial', etiqueta: 'Ver Historial', icono: 'history', variante: 'sky', id: row.empleado_id, separadorSuperior: items.length > 0 });
              return crearDropdownAcciones({ etiqueta: 'Acciones', variante: 'zinc', items });
            },
          },
        ],
        alAccionar: (accion, row) => {
          if (accion === 'etapa') {
            document.getElementById('etapa_dtegreso_id').value = String(row.dtegreso_id);
            document.getElementById('etapa-info-empleado').innerHTML = `<strong>${escaparHtml(row.nombre_completo)}</strong> · Etapa actual: <strong>${escaparHtml(row.estatus_flujo_label)}</strong>`;
            const sel = document.getElementById('etapa_nuevo_estatus');
            sel.innerHTML = (row.siguientes_etapas || []).map((st) => `<option value="${st}">${escaparHtml(ETIQUETAS_ETAPA[st] || st)}</option>`).join('');
            limpiarAlertaFormulario(formEtapa);
            modalEtapa.abrir();
          } else if (accion === 'historial') {
            abrirModalHistorialMovimientos({ tipo: 'empleado', id: row.empleado_id, titulo: `Historial · ${row.nombre_completo}` });
          }
        },
      });
    } else {
      tabla.reemplazarDatos(filas);
    }
  };

  [filtroCat, filtroFlujo, filtroDepto].forEach((el) => el?.addEventListener('change', cargar));
  document.getElementById('btn-cancelar-etapa')?.addEventListener('click', () => modalEtapa.cerrar());
  vincularBotonRefrescarTabla(document.getElementById('btn-refrescar-tabla-egresos'), cargar);

  form?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    limpiarAlertaFormulario(form);
    const fd = new FormData(form);
    if (campoFechaNotif?.obtenerIso()) fd.set('fecha_notificacion', campoFechaNotif.obtenerIso());

    const res = await Solicitud.post('/api/egresos', fd);
    if (!res.ok || !res.data?.ok) {
      notificarErrorFormulario(form, res.message || 'No se pudo registrar el egreso.');
      return;
    }
    notificarExitoFormulario(form, res.data.message || 'Egreso registrado.');
    mostrarToast('success', 'Solicitud de egreso creada.');
    form.reset();
    boxRecaudos?.classList.add('hidden');
    await cargar();
  });

  formEtapa?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    limpiarAlertaFormulario(formEtapa);
    const id = document.getElementById('etapa_dtegreso_id').value;
    const res = await Solicitud.post(`/api/egresos/etapa/${id}`, {
      estatus_flujo: document.getElementById('etapa_nuevo_estatus').value,
      observacion_etapa: document.getElementById('etapa_observacion').value,
    });
    if (!res.ok || !res.data?.ok) {
      notificarErrorFormulario(formEtapa, res.message || 'No se pudo avanzar la etapa.');
      return;
    }
    mostrarToast('success', res.data.message || 'Etapa actualizada.');
    modalEtapa.cerrar();
    await cargar();
  });

  await cargar();
});

import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { limpiarAlertaFormulario, notificarErrorFormulario, notificarExitoFormulario } from '/js/components/alerta/alerta.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearDropdownAcciones, inicializarDropdownsAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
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
  INTERNO_DEPARTAMENTO: 'marca',
  OTRO_CENTRO_SEDE: 'sky',
  COMISION_SERVICIO: 'yellow',
};

document.addEventListener('DOMContentLoaded', async () => {
  inicializarSelectsPersonalizados();
  inicializarDropdownsAcciones();

  const form = document.getElementById('form-nuevo-traslado');
  const selectEmp = document.getElementById('tr_empleado_id');
  const selectTipo = document.getElementById('tr_tipo');

  const filtroTipo = document.getElementById('filtro-tr-tipo');
  const filtroDepto = document.getElementById('filtro-tr-depto');
  const filtroSede = document.getElementById('filtro-tr-sede');

  const campoNotif = inicializarCampoFechaDobleFormato('#tr_fecha_notif', { inputIso: document.getElementById('tr_fecha_notif_iso') });
  const campoEfect = inicializarCampoFechaDobleFormato('#tr_fecha_efectiva', { inputIso: document.getElementById('tr_fecha_efectiva_iso') });
  const campoFinCom = inicializarCampoFechaDobleFormato('#tr_fecha_fin_comision', { inputIso: document.getElementById('tr_fecha_fin_comision_iso') });
  const rango = inicializarRangoFechasDobleFormato('#filtro-tr-inicio', '#filtro-tr-fin', { alCambiarRango: () => cargar() });

  const actualizarCamposTipo = () => {
    const t = selectTipo?.value || '';
    document.getElementById('tr-wrap-sede')?.classList.toggle('hidden', t !== 'OTRO_CENTRO_SEDE');
    document.getElementById('tr-wrap-depto')?.classList.toggle('hidden', t === 'COMISION_SERVICIO');
    document.getElementById('tr-wrap-comision')?.classList.toggle('hidden', t !== 'COMISION_SERVICIO');
  };
  selectTipo?.addEventListener('change', actualizarCamposTipo);
  actualizarCamposTipo();

  selectEmp?.addEventListener('change', async () => {
    const id = Number(selectEmp.value || 0);
    const info = document.getElementById('tr-info-actual');
    if (!id) {
      info?.classList.add('hidden');
      return;
    }
    const res = await Solicitud.get(`/api/empleados/${id}`);
    if (res.ok && res.data?.ok && res.data.data) {
      const e = res.data.data;
      info.innerHTML = `Adscripción actual: <strong>${escaparHtml(e.departamento || '—')}</strong> · ${escaparHtml(e.dependencia || '—')}`;
      info.classList.remove('hidden');
    }
  });

  let tabla = null;
  const cargar = async () => {
    const params = leerFiltros({
      tipoTraslado: filtroTipo,
      departamento: filtroDepto,
      dependencia: filtroSede,
      fechaInicio: rango?.inicio,
      fechaFin: rango?.fin,
    });
    const res = await Solicitud.get('/api/traslados', { params });
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron cargar los traslados.');
      return;
    }
    const r = res.data.resumen || {};
    animarValorMetrica('#kpi-tr-total', r.total ?? 0);
    animarValorMetrica('#kpi-tr-internos', r.internos ?? 0);
    animarValorMetrica('#kpi-tr-sedes', r.otras_sedes ?? 0);
    animarValorMetrica('#kpi-tr-comision', r.comision_servicio ?? 0);

    const filas = Array.isArray(res.data.data) ? res.data.data : [];
    if (!tabla) {
      tabla = new GestorDataTable('#tabla-traslados', {
        datos: filas,
        ordenInicial: [[4, 'desc']],
        columnas: [
          {
            data: 'nombre_completo',
            render: (v, _t, row) => renderColumnaTrabajador({ nombre: v, cedula: row.cedula }),
          },
          { data: 'tipo_label', className: 'text-center', render: (v, _t, row) => crearBadge(v, VARIANTES_TIPO[row.tipo_traslado] || 'zinc') },
          {
            data: null,
            render: (_v, _t, row) => {
              if (row.tipo_traslado === 'COMISION_SERVICIO') {
                return `<span class="text-xs text-zinc-700">${escaparHtml(row.departamento_origen)} → <strong>${escaparHtml(row.ente_externo || 'Ente público')}</strong></span>`;
              }
              return `<div class="text-xs"><p class="text-zinc-500">${escaparHtml(row.departamento_origen)} (${escaparHtml(row.sede_origen)})</p><p class="font-semibold text-zinc-900">→ ${escaparHtml(row.departamento_destino)} (${escaparHtml(row.sede_destino)})</p></div>`;
            },
          },
          { data: 'numero_memorando', render: (v) => `<span class="text-xs font-mono text-zinc-700">${escaparHtml(v)}</span>` },
          { data: 'fecha_notificacion', render: (v, t) => (t === 'sort' || t === 'type' ? v || '' : formatearFecha(v)) },
          { data: 'estatus_traslado', className: 'text-center', render: (v) => crearBadge(v, v === 'FINALIZADO' ? 'green' : 'marca') },
          {
            data: null,
            orderable: false,
            searchable: false,
            className: 'text-right',
            render: (_v, _t, row) => {
              const items = [];
              if (row.documento_id) {
                items.push({ accion: 'memo', etiqueta: 'Ver Memorando', icono: 'file-text', variante: 'marca', href: `/documentos/${row.documento_id}` });
              }
              if (row.tipo_traslado === 'COMISION_SERVICIO' && row.estatus_traslado === 'EJECUTADO') {
                items.push({ accion: 'finalizar', etiqueta: 'Finalizar Comisión', icono: 'check-circle-2', variante: 'green', id: row.dttraslado_id });
              }
              items.push({ accion: 'historial', etiqueta: 'Ver Historial', icono: 'history', variante: 'sky', id: row.empleado_id, separadorSuperior: items.length > 0 });
              return crearDropdownAcciones({ etiqueta: 'Acciones', variante: 'zinc', items });
            },
          },
        ],
        alAccionar: async (accion, row) => {
          if (accion === 'finalizar') {
            const resFin = await Solicitud.post(`/api/traslados/finalizar/${row.dttraslado_id}`, {});
            if (!resFin.ok || !resFin.data?.ok) {
              mostrarToast('error', resFin.message || 'No se pudo finalizar.');
              return;
            }
            mostrarToast('success', resFin.data.message || 'Comisión finalizada.');
            await cargar();
          } else if (accion === 'historial') {
            abrirModalHistorialMovimientos({ tipo: 'empleado', id: row.empleado_id, titulo: `Historial · ${row.nombre_completo}` });
          }
        },
      });
    } else {
      tabla.reemplazarDatos(filas);
    }
  };

  [filtroTipo, filtroDepto, filtroSede].forEach((el) => el?.addEventListener('change', cargar));
  vincularBotonRefrescarTabla(document.getElementById('btn-refrescar-tabla-traslados'), cargar);

  form?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    limpiarAlertaFormulario(form);
    const fd = new FormData(form);
    if (campoNotif?.obtenerIso()) fd.set('fecha_notificacion', campoNotif.obtenerIso());
    if (campoEfect?.obtenerIso()) fd.set('fecha_efectiva', campoEfect.obtenerIso());
    if (campoFinCom?.obtenerIso()) fd.set('fecha_fin_comision', campoFinCom.obtenerIso());

    const res = await Solicitud.post('/api/traslados', fd);
    if (!res.ok || !res.data?.ok) {
      notificarErrorFormulario(form, res.message || 'No se pudo registrar el traslado.');
      return;
    }
    notificarExitoFormulario(form, res.data.message || 'Traslado registrado.');
    mostrarToast('success', 'Traslado ejecutado y memorando guardado en Expediente.');
    form.reset();
    document.getElementById('tr-info-actual')?.classList.add('hidden');
    actualizarCamposTipo();
    await cargar();
  });

  await cargar();
});

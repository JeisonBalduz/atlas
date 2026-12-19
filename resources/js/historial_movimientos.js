import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearDropdownAcciones, inicializarDropdownsAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { abrirModalHistorialMovimientos } from '/js/components/modal/abrirModalHistorialMovimientos.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { formatearFecha, formatearHora12h, inicializarRangoFechasDobleFormato } from '/js/utils/formatearFecha.js';
import { escaparHtml } from '/js/utils/html.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

const VARIANTES_MOD = {
  INGRESO: 'green',
  EGRESO: 'red',
  TRASLADO: 'sky',
  JUBILACION: 'marca',
};

const fmtFechaHora = (val) => {
  if (!val) return '—';
  const s = String(val);
  const f = formatearFecha(s.slice(0, 10));
  const m = /[\sT](\d{2}:\d{2}(?::\d{2})?)/.exec(s);
  return m ? `${f} · ${formatearHora12h(m[1])}` : f;
};

document.addEventListener('DOMContentLoaded', async () => {
  inicializarSelectsPersonalizados();
  inicializarDropdownsAcciones();

  const filtroModulo = document.getElementById('filtro-hm-modulo');
  const filtroEmp = document.getElementById('filtro-hm-empleado');
  const rango = inicializarRangoFechasDobleFormato('#filtro-hm-inicio', '#filtro-hm-fin', { alCambiarRango: () => cargar() });

  let tabla = null;
  const cargar = async () => {
    const params = leerFiltros({
      moduloMovimiento: filtroModulo,
      empleado: filtroEmp,
      fechaInicio: rango?.inicio,
      fechaFin: rango?.fin,
    });
    const res = await Solicitud.get('/api/movimientos/historial', { params });
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo cargar el historial.');
      return;
    }
    const r = res.data.resumen || {};
    animarValorMetrica('#kpi-hm-total', r.total ?? 0);
    animarValorMetrica('#kpi-hm-ingresos', r.ingresos ?? 0);
    animarValorMetrica('#kpi-hm-egresos', r.egresos ?? 0);
    animarValorMetrica('#kpi-hm-otros', Number(r.traslados ?? 0) + Number(r.jubilaciones ?? 0));

    const filas = Array.isArray(res.data.data) ? res.data.data : [];
    if (!tabla) {
      tabla = new GestorDataTable('#tabla-historial-movimientos', {
        datos: filas,
        ordenInicial: [[0, 'desc']],
        columnas: [
          { data: 'fecha_evento', render: (v, t) => (t === 'sort' || t === 'type' ? v || '' : `<span class="text-xs font-medium text-zinc-700 whitespace-nowrap">${fmtFechaHora(v)}</span>`) },
          { data: 'modulo', className: 'text-center', render: (v) => crearBadge(v, VARIANTES_MOD[v] || 'zinc') },
          {
            data: 'nombre_persona',
            render: (v, _t, row) => `<div><p class="font-semibold text-zinc-900 text-xs">${escaparHtml(v)}</p><p class="text-[11px] text-zinc-500">${escaparHtml(row.identificacion || '')}</p></div>`,
          },
          {
            data: null,
            render: (_v, _t, row) =>
              `<div class="text-xs"><p class="font-semibold text-zinc-900">${escaparHtml(row.estatus_anterior ? `${row.estatus_anterior} → ${row.estatus_nuevo}` : row.estatus_nuevo)}</p><p class="text-[11px] text-zinc-500">${escaparHtml(row.accion)}</p></div>`,
          },
          { data: 'motivo_detalle', render: (v) => `<span class="text-xs text-zinc-600 line-clamp-2">${escaparHtml(v || '—')}</span>` },
          { data: 'usuario_ejecutor', render: (v) => `<span class="text-xs text-zinc-800">${escaparHtml(v)}</span>` },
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
                  {
                    accion: 'timeline',
                    etiqueta: 'Ver Línea de Tiempo',
                    icono: 'history',
                    variante: 'sky',
                    id: row.empleado_id || row.ingreso_postulante_id || row.entidad_id,
                  },
                ],
              }),
          },
        ],
        alAccionar: (accion, row) => {
          if (accion !== 'timeline') return;
          abrirModalHistorialMovimientos({
            tipo: row.empleado_id ? 'empleado' : 'postulante',
            id: row.empleado_id || row.ingreso_postulante_id,
            titulo: `Línea de Tiempo · ${row.nombre_persona}`,
          });
        },
      });
    } else {
      tabla.reemplazarDatos(filas);
    }
  };

  filtroModulo?.addEventListener('change', cargar);
  filtroEmp?.addEventListener('change', cargar);
  vincularBotonRefrescarTabla(document.getElementById('btn-refrescar-tabla-historial-movimientos'), cargar);

  await cargar();
});

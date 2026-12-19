import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { renderHistorialAusencia } from '/js/components/ausencias/renderHistorialAusencia.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearDropdownAcciones, inicializarDropdownsAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { Modal } from '/js/components/modal/Modal.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { formatearFecha, inicializarRangoFechasDobleFormato } from '/js/utils/formatearFecha.js';
import { escaparHtml } from '/js/utils/html.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

document.addEventListener('DOMContentLoaded', async () => {
  inicializarSelectsPersonalizados();
  inicializarDropdownsAcciones();

  if (!document.getElementById('tabla-portal-ausencias')) return;

  const filtroTipo = document.getElementById('filtro-pa-tipo');
  const filtroRem = document.getElementById('filtro-pa-remunerable');
  const modalHist = new Modal('#modal-pa-historial');
  let tabla = null;

  const rango = inicializarRangoFechasDobleFormato('#filtro-pa-inicio', '#filtro-pa-fin', {
    alCambiarRango: () => cargar(),
  });

  const cargar = async () => {
    const params = leerFiltros({
      tipoAusencia: filtroTipo,
      remunerable: filtroRem,
      fechaInicio: rango?.inicio,
      fechaFin: rango?.fin,
    });
    const res = await Solicitud.get('/api/portal-empleado/ausencias', { params });
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron cargar tus ausencias.');
      return;
    }

    const r = res.data.resumen || {};
    animarValorMetrica('#kpi-pa-total', r.total ?? 0);
    animarValorMetrica('#kpi-pa-rem', r.permisos_remunerados ?? 0);
    animarValorMetrica('#kpi-pa-norem', r.permisos_no_remunerados ?? 0);
    animarValorMetrica('#kpi-pa-reposos', r.reposos ?? 0);

    const filas = Array.isArray(res.data.data) ? res.data.data : [];
    if (!tabla) {
      tabla = new GestorDataTable('#tabla-portal-ausencias', {
        datos: filas,
        ordenInicial: [[3, 'desc']],
        columnas: [
          {
            data: 'tipo_label',
            render: (v, _t, row) => crearBadge(v, Number(row.tipo_ausencia) === 1 ? 'sky' : 'red'),
          },
          {
            data: 'subtipo',
            render: (v, _t, row) => `
              <div>
                <p class="font-semibold text-zinc-900 text-xs">${escaparHtml(v || '—')}</p>
                <p class="text-[11px] text-zinc-500 line-clamp-1">${escaparHtml(row.motivo || '')}</p>
              </div>`,
          },
          {
            data: 'remunerable',
            className: 'text-center',
            render: (v, _t, row) => {
              if (Number(row.tipo_ausencia) !== 1) return crearBadge('Reposo', 'zinc');
              return v ? crearBadge('Remunerado', 'green') : crearBadge('No remunerado', 'yellow');
            },
          },
          { data: 'fecha_inicio', render: (v, t) => (t === 'sort' || t === 'type' ? v || '' : formatearFecha(v)) },
          { data: 'fecha_fin', render: (v, t) => (t === 'sort' || t === 'type' ? v || '' : formatearFecha(v)) },
          { data: 'dias_ausencia', className: 'text-center', render: (v) => `<strong>${Number(v ?? 0)}</strong>` },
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
                  { accion: 'ver-historial', etiqueta: 'Ver Historial', icono: 'history', variante: 'sky', id: row.ausencia_id },
                ],
              }),
          },
        ],
        alAccionar: (accion, row) => {
          if (accion !== 'ver-historial') return;
          const html = typeof renderHistorialAusencia === 'function'
            ? renderHistorialAusencia(row.historial || [])
            : '<p class="text-xs text-zinc-500">Sin historial.</p>';
          modalHist.abrir({
            titulo: `${row.tipo_label} · ${row.subtipo}`,
            subtitulo: `${formatearFecha(row.fecha_inicio)} al ${formatearFecha(row.fecha_fin)}`,
            contenidoHtml: html,
          });
        },
      });
    } else {
      tabla.reemplazarDatos(filas);
    }
  };

  filtroTipo?.addEventListener('change', cargar);
  filtroRem?.addEventListener('change', cargar);
  vincularBotonRefrescarTabla(document.getElementById('btn-refrescar-tabla-portal-ausencias'), cargar);
  await cargar();
});

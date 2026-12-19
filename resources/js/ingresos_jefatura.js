import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearDropdownAcciones, inicializarDropdownsAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { abrirModalHistorialMovimientos } from '/js/components/modal/abrirModalHistorialMovimientos.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { formatearFecha, inicializarRangoFechasDobleFormato } from '/js/utils/formatearFecha.js';
import { escaparHtml } from '/js/utils/html.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

const VARIANTES = {
  ASIGNADO_JEFATURA: 'yellow',
  ENTREVISTA: 'green',
  RECHAZADO: 'red',
  SELECCIONADO: 'marca',
  PENDIENTE: 'sky',
  FORMALIZADO: 'green',
};

document.addEventListener('DOMContentLoaded', async () => {
  inicializarSelectsPersonalizados();
  inicializarDropdownsAcciones();

  const filtroNivel = document.getElementById('filtro-jef-nivel');
  const filtroCarrera = document.getElementById('filtro-jef-carrera');
  const filtroEstatus = document.getElementById('filtro-jef-estatus');
  const rango = inicializarRangoFechasDobleFormato('#filtro-jef-inicio', '#filtro-jef-fin', { alCambiarRango: () => cargar() });

  let tabla = null;
  const seleccionados = () => Array.from(document.querySelectorAll('.chk-jef-fila:checked')).map((c) => Number(c.value)).filter((n) => n > 0);

  const decidir = async (ids, decision) => {
    if (!ids.length) {
      mostrarToast('warning', 'Selecciona al menos un candidato.');
      return;
    }
    const res = await Solicitud.post('/api/ingresos/jefatura/decision', { ids, decision });
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo procesar tu decisión.');
      return;
    }
    mostrarToast('success', res.data.message || 'Decisión aplicada.');
    await cargar();
  };

  const cargar = async () => {
    const params = leerFiltros({
      nivelAcademico: filtroNivel,
      carrera: filtroCarrera,
      estatusTexto: filtroEstatus,
      fechaInicio: rango?.inicio,
      fechaFin: rango?.fin,
    });
    const res = await Solicitud.get('/api/ingresos/jefatura', { params });
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron cargar los candidatos.');
      return;
    }
    const r = res.data.resumen || {};
    animarValorMetrica('#kpi-jef-total', r.total ?? 0);
    animarValorMetrica('#kpi-jef-pendientes', r.asignados ?? 0);
    animarValorMetrica('#kpi-jef-entrevista', r.entrevista ?? 0);
    animarValorMetrica('#kpi-jef-rechazados', r.rechazados ?? 0);

    const filas = Array.isArray(res.data.data) ? res.data.data : [];
    if (!tabla) {
      tabla = new GestorDataTable('#tabla-ingresos-jefatura', {
        datos: filas,
        ordenInicial: [[6, 'desc']],
        columnas: [
          {
            data: 'ingreso_postulante_id',
            orderable: false,
            searchable: false,
            render: (id, _t, row) =>
              `<input type="checkbox" class="chk-jef-fila h-4 w-4 rounded border-slate-300 cursor-pointer" value="${id}" ${row.estatus !== 'ASIGNADO_JEFATURA' ? 'disabled' : ''}>`,
          },
          { data: 'nombre_completo', render: (v) => `<strong class="text-zinc-900">${escaparHtml(v)}</strong>` },
          { data: 'telefono', render: (v) => `<span class="text-xs text-zinc-700">${escaparHtml(v)}</span>` },
          { data: 'nivel_academico', render: (v) => `<span class="text-xs font-medium text-zinc-800">${escaparHtml(v)}</span>` },
          { data: 'carrera', render: (v) => `<span class="text-xs text-zinc-600">${escaparHtml(v)}</span>` },
          { data: 'estatus', className: 'text-center', render: (v, _t, row) => crearBadge(row.estatus_label || v, VARIANTES[v] || 'zinc') },
          { data: 'creado_en', render: (v, t) => (t === 'sort' || t === 'type' ? v || '' : formatearFecha(v)) },
          {
            data: null,
            orderable: false,
            searchable: false,
            className: 'text-right',
            render: (_v, _t, row) => {
              const items = [];
              if (row.estatus === 'ASIGNADO_JEFATURA') {
                items.push({ accion: 'aprobar', etiqueta: 'Aprobar (→ Entrevista)', icono: 'check', variante: 'green', id: row.ingreso_postulante_id });
                items.push({ accion: 'rechazar', etiqueta: 'Rechazar', icono: 'x', variante: 'red', id: row.ingreso_postulante_id });
              }
              items.push({ accion: 'historial', etiqueta: 'Ver Historial', icono: 'history', variante: 'sky', id: row.ingreso_postulante_id, separadorSuperior: items.length > 0 });
              return crearDropdownAcciones({ etiqueta: 'Acciones', variante: 'zinc', items });
            },
          },
        ],
        alAccionar: (accion, row) => {
          if (accion === 'aprobar') decidir([row.ingreso_postulante_id], 'APROBAR');
          else if (accion === 'rechazar') decidir([row.ingreso_postulante_id], 'RECHAZAR');
          else if (accion === 'historial') abrirModalHistorialMovimientos({ tipo: 'postulante', id: row.ingreso_postulante_id, titulo: `Historial · ${row.nombre_completo}` });
        },
      });
    } else {
      tabla.reemplazarDatos(filas);
    }
    const chkTodos = document.getElementById('chk-jef-todos');
    if (chkTodos) chkTodos.checked = false;
  };

  document.getElementById('chk-jef-todos')?.addEventListener('change', (ev) => {
    document.querySelectorAll('.chk-jef-fila:not(:disabled)').forEach((c) => { c.checked = ev.target.checked; });
  });
  document.getElementById('btn-jef-aprobar-lote')?.addEventListener('click', () => decidir(seleccionados(), 'APROBAR'));
  document.getElementById('btn-jef-rechazar-lote')?.addEventListener('click', () => decidir(seleccionados(), 'RECHAZAR'));
  [filtroNivel, filtroCarrera, filtroEstatus].forEach((el) => el?.addEventListener('change', cargar));
  vincularBotonRefrescarTabla(document.getElementById('btn-refrescar-tabla-ingresos-jefatura'), cargar);

  await cargar();
});

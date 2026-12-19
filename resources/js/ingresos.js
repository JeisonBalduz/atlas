import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { limpiarAlertaFormulario, notificarErrorFormulario, notificarExitoFormulario } from '/js/components/alerta/alerta.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearDropdownAcciones, inicializarDropdownsAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { Modal } from '/js/components/modal/Modal.js';
import { abrirModalHistorialMovimientos } from '/js/components/modal/abrirModalHistorialMovimientos.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { formatearFecha, inicializarCampoFechaDobleFormato, inicializarRangoFechasDobleFormato } from '/js/utils/formatearFecha.js';
import { escaparHtml } from '/js/utils/html.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

const VARIANTES_ESTATUS = {
  EN_ESPERA: 'zinc',
  ASIGNADO_JEFATURA: 'yellow',
  ENTREVISTA: 'sky',
  SELECCIONADO: 'marca',
  PENDIENTE: 'yellow',
  FORMALIZADO: 'green',
  RECHAZADO: 'red',
};

document.addEventListener('DOMContentLoaded', async () => {
  inicializarSelectsPersonalizados();
  inicializarDropdownsAcciones();

  const formNuevo = document.getElementById('form-nuevo-ingreso');
  const modalAsignar = new Modal('#modal-asignar-jefatura');
  const formAsignar = document.getElementById('form-asignar-jefatura');
  const modalExp = new Modal('#modal-expediente-postulante');
  const formExp = document.getElementById('form-expediente-postulante');
  const modalForm = new Modal('#modal-formalizar-ingreso');
  const formFormalizar = document.getElementById('form-formalizar-ingreso');

  const filtroNivel = document.getElementById('filtro-ing-nivel');
  const filtroCarrera = document.getElementById('filtro-ing-carrera');
  const filtroEstatus = document.getElementById('filtro-ing-estatus');
  const filtroJefatura = document.getElementById('filtro-ing-jefatura');

  const campoFNac = inicializarCampoFechaDobleFormato('#f_fecha_nac', { inputIso: document.getElementById('f_fecha_nac_iso'), maxDate: new Date() });
  const campoFIng = inicializarCampoFechaDobleFormato('#f_fecha_ingreso', { inputIso: document.getElementById('f_fecha_ingreso_iso') });
  const rango = inicializarRangoFechasDobleFormato('#filtro-ing-inicio', '#filtro-ing-fin', { alCambiarRango: () => cargar() });

  let idsAsignarActual = [];
  let tabla = null;

  const obtenerSeleccionados = () =>
    Array.from(document.querySelectorAll('.chk-ing-fila:checked')).map((el) => Number(el.value)).filter((n) => n > 0);

  const abrirModalAsignacion = (ids) => {
    if (!ids.length) {
      mostrarToast('warning', 'Selecciona al menos un postulante usando los checkboxes.');
      return;
    }
    idsAsignarActual = ids;
    limpiarAlertaFormulario(formAsignar);
    const lbl = document.getElementById('lbl-asignar-cantidad');
    if (lbl) lbl.textContent = `${ids.length} candidato(s) serán asignados a la Jefatura seleccionada.`;
    modalAsignar.abrir();
  };

  const abrirModalExpediente = async (id) => {
    document.getElementById('exp_postulante_id').value = String(id);
    limpiarAlertaFormulario(formExp);
    document.getElementById('exp-lista-cursos-nuevos').innerHTML = '';
    const contenedor = document.getElementById('exp-contenedor-dinamico');
    const cursosCargados = document.getElementById('exp-cursos-cargados');
    contenedor.innerHTML = '<p class="text-xs text-zinc-500">Cargando requisitos...</p>';
    modalExp.abrir();

    const res = await Solicitud.get(`/api/ingresos/${id}/recaudos`);
    if (!res.ok || !res.data?.ok) {
      contenedor.innerHTML = `<p class="text-xs text-red-700">${escaparHtml(res.message || 'Error al cargar recaudos.')}</p>`;
      return;
    }

    const { postulante, titulos = [], recaudos_base = [], cursos = [] } = res.data.data;
    const renderBloque = (titulo, items) => `
      <fieldset class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-2.5">
        <legend class="px-2 text-xs font-bold uppercase tracking-wider text-zinc-600">${escaparHtml(titulo)}</legend>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          ${items.map((it) => `
            <div class="rounded-xl border ${it.cargado ? 'border-green-200 bg-green-50' : 'border-slate-200 bg-white'} p-3 space-y-1.5">
              <div class="flex items-center justify-between gap-2">
                <label class="text-xs font-semibold text-zinc-900">${escaparHtml(it.etiqueta)}${it.obligatorio ? ' *' : ''}</label>
                ${it.cargado ? crearBadge('Cargado', 'green') : crearBadge(it.obligatorio ? 'Requerido' : 'Opcional', it.obligatorio ? 'yellow' : 'zinc')}
              </div>
              <input type="file" name="${escaparHtml(it.clave)}" accept=".pdf,.jpg,.jpeg,.png,.webp"
                class="w-full rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs file:mr-2 file:rounded file:border-0 file:bg-zinc-900 file:px-2 file:py-1 file:text-xs file:text-white cursor-pointer" />
            </div>
          `).join('')}
        </div>
      </fieldset>`;

    contenedor.innerHTML = `
      <div class="rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2.5 text-xs text-sky-900">
        <strong>${escaparHtml(postulante.nombre_completo)}</strong> · ${escaparHtml(postulante.nivel_academico)} · ${escaparHtml(postulante.carrera)}
      </div>
      ${renderBloque('Títulos Académicos Requeridos', titulos)}
      ${renderBloque('Recaudos Base', recaudos_base)}
    `;

    cursosCargados.innerHTML = cursos.length
      ? cursos.map((c) => `<div class="flex items-center justify-between rounded-lg border border-green-200 bg-green-50 px-3 py-1.5 text-xs"><span>${escaparHtml(c.etiqueta_detalle || 'Curso')}</span><span class="text-green-800 font-semibold">${escaparHtml(c.nombre_original)}</span></div>`).join('')
      : '<p class="text-xs text-zinc-500">Sin cursos adjuntos todavía. Usa "+ Agregar otro curso".</p>';
    window.lucide?.createIcons();
  };

  document.getElementById('btn-agregar-curso')?.addEventListener('click', () => {
    const cont = document.getElementById('exp-lista-cursos-nuevos');
    const fila = document.createElement('div');
    fila.className = 'grid grid-cols-1 sm:grid-cols-12 gap-2 items-center rounded-xl border border-slate-200 bg-white p-2.5';
    fila.innerHTML = `
      <input type="text" name="cursos_titulos[]" placeholder="Nombre del curso / certificación" class="sm:col-span-5 rounded-lg border border-slate-300 px-3 py-1.5 text-xs" required />
      <input type="file" name="cursos_archivos[]" accept=".pdf,.jpg,.jpeg,.png,.webp" class="sm:col-span-6 rounded-lg border border-slate-300 px-2 py-1 text-xs file:mr-2 file:rounded file:border-0 file:bg-zinc-900 file:px-2 file:py-1 file:text-xs file:text-white cursor-pointer" required />
      <button type="button" class="sm:col-span-1 rounded-lg bg-red-600 px-2 py-1.5 text-xs font-semibold text-white hover:bg-red-700 cursor-pointer" data-quitar-curso>X</button>`;
    fila.querySelector('[data-quitar-curso]')?.addEventListener('click', () => fila.remove());
    cont.appendChild(fila);
  });

  const procesarEntrevista = async (ids, decision) => {
    if (!ids.length) {
      mostrarToast('warning', 'Selecciona al menos un candidato en etapa Entrevista.');
      return;
    }
    const res = await Solicitud.post('/api/ingresos/entrevista/decision', { ids, decision });
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo procesar la decisión.');
      return;
    }
    mostrarToast('success', res.data.message || 'Actualizado correctamente.');
    await cargar();
  };

  const cargar = async () => {
    const params = leerFiltros({
      nivelAcademico: filtroNivel,
      carrera: filtroCarrera,
      estatusTexto: filtroEstatus,
      usuarioJefatura: filtroJefatura,
      fechaInicio: rango?.inicio,
      fechaFin: rango?.fin,
    });
    const res = await Solicitud.get('/api/ingresos', { params });
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'Error al cargar postulantes.');
      return;
    }
    const r = res.data.resumen || {};
    animarValorMetrica('#kpi-ing-total', r.total ?? 0);
    animarValorMetrica('#kpi-ing-espera', r.en_espera ?? 0);
    animarValorMetrica('#kpi-ing-entrevista', Number(r.asignados ?? 0) + Number(r.entrevista ?? 0));
    animarValorMetrica('#kpi-ing-formalizados', Number(r.pendientes ?? 0) + Number(r.formalizados ?? 0));

    const filas = Array.isArray(res.data.data) ? res.data.data : [];
    if (!tabla) {
      tabla = new GestorDataTable('#tabla-ingresos', {
        datos: filas,
        ordenInicial: [[5, 'desc']],
        columnas: [
          {
            data: 'ingreso_postulante_id',
            orderable: false,
            searchable: false,
            render: (id) => `<input type="checkbox" class="chk-ing-fila h-4 w-4 rounded border-slate-300 cursor-pointer" value="${id}">`,
          },
          {
            data: 'nombre_completo',
            render: (v, _t, row) => `<div><p class="font-semibold text-zinc-900">${escaparHtml(v)}</p><p class="text-xs text-zinc-500">${escaparHtml(row.telefono)}</p></div>`,
          },
          {
            data: 'nivel_academico',
            render: (v, _t, row) => `<div><p class="text-xs font-semibold text-zinc-800">${escaparHtml(v)}</p><p class="text-[11px] text-zinc-500">${escaparHtml(row.carrera)}</p></div>`,
          },
          { data: 'jefatura_nombre', render: (v) => `<span class="text-xs text-zinc-700">${escaparHtml(v)}</span>` },
          {
            data: 'estatus',
            className: 'text-center',
            render: (v, _t, row) => crearBadge(row.estatus_label || v, VARIANTES_ESTATUS[v] || 'zinc'),
          },
          { data: 'creado_en', render: (v, t) => (t === 'sort' || t === 'type' ? v || '' : formatearFecha(v)) },
          {
            data: null,
            orderable: false,
            searchable: false,
            className: 'text-right',
            render: (_v, _t, row) => {
              const items = [];
              if (row.estatus === 'EN_ESPERA' || row.estatus === 'ASIGNADO_JEFATURA') {
                items.push({ accion: 'asignar', etiqueta: 'Asignar a Jefatura', icono: 'send', variante: 'marca', id: row.ingreso_postulante_id });
              }
              if (row.estatus === 'ENTREVISTA') {
                items.push({ accion: 'seleccionar', etiqueta: 'Aprobar Entrevista', icono: 'check', variante: 'green', id: row.ingreso_postulante_id });
                items.push({ accion: 'rechazar', etiqueta: 'Rechazar Entrevista', icono: 'x', variante: 'red', id: row.ingreso_postulante_id });
              }
              if (row.estatus === 'SELECCIONADO' || row.estatus === 'PENDIENTE') {
                items.push({ accion: 'expediente', etiqueta: 'Cargar Títulos y Cursos', icono: 'folder-up', variante: 'marca', id: row.ingreso_postulante_id });
              }
              if (row.estatus === 'PENDIENTE') {
                items.push({ accion: 'formalizar', etiqueta: 'Formalizar a Empleado', icono: 'user-check', variante: 'green', id: row.ingreso_postulante_id });
              }
              if (row.empleado_id) {
                items.push({ accion: 'editar-emp', etiqueta: 'Completar Ficha Empleado', icono: 'pencil', variante: 'marca', href: `/empleado/editar/${row.empleado_id}` });
              }
              items.push({ accion: 'historial', etiqueta: 'Ver Historial', icono: 'history', variante: 'sky', id: row.ingreso_postulante_id, separadorSuperior: items.length > 0 });
              return crearDropdownAcciones({ etiqueta: 'Acciones', variante: 'zinc', items });
            },
          },
        ],
        alAccionar: (accion, row) => {
          if (accion === 'asignar') abrirModalAsignacion([row.ingreso_postulante_id]);
          else if (accion === 'seleccionar') procesarEntrevista([row.ingreso_postulante_id], 'SELECCIONAR');
          else if (accion === 'rechazar') procesarEntrevista([row.ingreso_postulante_id], 'RECHAZAR');
          else if (accion === 'expediente') abrirModalExpediente(row.ingreso_postulante_id);
          else if (accion === 'formalizar') {
            formFormalizar.reset();
            limpiarAlertaFormulario(formFormalizar);
            document.getElementById('form_postulante_id').value = String(row.ingreso_postulante_id);
            modalForm.abrir({ subtitulo: `${row.nombre_completo} · ${row.nivel_academico}` });
          } else if (accion === 'historial') {
            abrirModalHistorialMovimientos({
              tipo: row.empleado_id ? 'empleado' : 'postulante',
              id: row.empleado_id || row.ingreso_postulante_id,
              titulo: `Historial · ${row.nombre_completo}`,
            });
          }
        },
      });
    } else {
      tabla.reemplazarDatos(filas);
    }
    const chkTodos = document.getElementById('chk-ing-todos');
    if (chkTodos) chkTodos.checked = false;
  };

  document.getElementById('chk-ing-todos')?.addEventListener('change', (ev) => {
    document.querySelectorAll('.chk-ing-fila').forEach((c) => { c.checked = ev.target.checked; });
  });
  document.getElementById('btn-lote-asignar-jefatura')?.addEventListener('click', () => abrirModalAsignacion(obtenerSeleccionados()));
  document.getElementById('btn-lote-aprobar-entrevista')?.addEventListener('click', () => procesarEntrevista(obtenerSeleccionados(), 'SELECCIONAR'));
  document.getElementById('btn-lote-rechazar-entrevista')?.addEventListener('click', () => procesarEntrevista(obtenerSeleccionados(), 'RECHAZAR'));
  document.getElementById('btn-cancelar-asig')?.addEventListener('click', () => modalAsignar.cerrar());
  document.getElementById('btn-cancelar-exp')?.addEventListener('click', () => modalExp.cerrar());
  document.getElementById('btn-cancelar-form-ing')?.addEventListener('click', () => modalForm.cerrar());

  [filtroNivel, filtroCarrera, filtroEstatus, filtroJefatura].forEach((el) => el?.addEventListener('change', cargar));
  vincularBotonRefrescarTabla(document.getElementById('btn-refrescar-tabla-ingresos'), cargar);

  formNuevo?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    limpiarAlertaFormulario(formNuevo);
    const res = await Solicitud.post('/api/ingresos', new FormData(formNuevo));
    if (!res.ok || !res.data?.ok) {
      notificarErrorFormulario(formNuevo, res.message || 'No se pudo registrar el postulante.');
      return;
    }
    notificarExitoFormulario(formNuevo, res.data.message || 'Postulante registrado.');
    mostrarToast('success', 'Posible ingreso guardado en estatus En espera.');
    formNuevo.reset();
    await cargar();
  });

  formAsignar?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    limpiarAlertaFormulario(formAsignar);
    const usuarioJefeId = Number(document.getElementById('asig_usuario_jefatura_id')?.value || 0);
    const res = await Solicitud.post('/api/ingresos/asignar-jefatura', {
      ids: idsAsignarActual,
      usuario_jefatura_id: usuarioJefeId,
      observaciones: document.getElementById('asig_observaciones')?.value || '',
    });
    if (!res.ok || !res.data?.ok) {
      notificarErrorFormulario(formAsignar, res.message || 'No se pudo asignar.');
      return;
    }
    mostrarToast('success', res.data.message || 'Candidatos asignados.');
    modalAsignar.cerrar();
    await cargar();
  });

  formExp?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    limpiarAlertaFormulario(formExp);
    const id = document.getElementById('exp_postulante_id').value;
    const res = await Solicitud.post(`/api/ingresos/${id}/expediente`, new FormData(formExp));
    if (!res.ok || !res.data?.ok) {
      notificarErrorFormulario(formExp, res.message || 'No se pudieron guardar los documentos.');
      return;
    }
    mostrarToast('success', res.data.message || 'Expediente actualizado.');
    modalExp.cerrar();
    await cargar();
  });

  formFormalizar?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    limpiarAlertaFormulario(formFormalizar);
    const id = document.getElementById('form_postulante_id').value;
    const fd = new FormData(formFormalizar);
    if (campoFNac?.obtenerIso()) fd.set('fecha_nacimiento', campoFNac.obtenerIso());
    if (campoFIng?.obtenerIso()) fd.set('fecha_ingreso', campoFIng.obtenerIso());

    const res = await Solicitud.post(`/api/ingresos/${id}/formalizar`, fd);
    if (!res.ok || !res.data?.ok) {
      notificarErrorFormulario(formFormalizar, res.message || 'No se pudo formalizar el ingreso.');
      return;
    }
    mostrarToast('success', res.data.message || 'Empleado creado en estatus En espera.');
    modalForm.cerrar();
    await cargar();
  });

  await cargar();
});

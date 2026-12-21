import { Solicitud } from '/js/class/Solicitud.js';
import { Modal } from '/js/components/modal/Modal.js';
import { crearConfirmadorDialogo } from '/js/components/modal/confirmarAccion.js';
import { clonarEstadoCargando, clonarEstadoError, clonarEstadoVacio } from '/js/components/modal/estadosModal.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import {
  animarCarpetasHorizontalmente,
  animarValorMetrica,
} from '/js/utils/animaciones.js';
import {
  escaparHtml,
  renderAvatarCircular,
} from '/js/utils/html.js';

const LOTE_CARPETAS = 48;

const formatearTamano = (bytes) => {
  const num = Number(bytes || 0);
  if (num < 1024) return `${num} B`;
  if (num < 1048576) return `${(num / 1024).toFixed(1)} KB`;
  if (num < 1073741824) return `${(num / 1048576).toFixed(2)} MB`;
  return `${(num / 1073741824).toFixed(2)} GB`;
};

const COLORES_CARPETA = {
  marca: { tab: 'bg-marca', badge: 'bg-marca text-white' },
  grafito: { tab: 'bg-grafito-900', badge: 'bg-grafito-900 text-white' },
  sky: { tab: 'bg-sky-600', badge: 'bg-sky-600 text-white' },
  green: { tab: 'bg-green-600', badge: 'bg-green-600 text-white' },
  yellow: { tab: 'bg-yellow-600', badge: 'bg-yellow-600 text-white' },
  red: { tab: 'bg-red-600', badge: 'bg-red-600 text-white' },
};

const inicialesDe = (nombre) => {
  const partes = String(nombre || 'T').trim().split(/\s+/).filter(Boolean);
  if (partes.length === 0) return 'T';
  if (partes.length === 1) return partes[0].slice(0, 2).toUpperCase();
  return `${partes[0][0]}${partes[1][0]}`.toUpperCase();
};

const envolverEstadoFull = (nodo) => {
  const wrapper = document.createElement('div');
  wrapper.className = 'col-span-full';
  wrapper.appendChild(nodo);
  return wrapper;
};

document.addEventListener('DOMContentLoaded', () => {
  const app = document.getElementById('explorador-archivos-app');
  if (!app) return;

  const puedeCrear = app.dataset.puedeCrear === '1';
  const puedeEditar = app.dataset.puedeEditar === '1';
  const carpetaInicialRaw = app.dataset.carpetaInicial || '';

  const inputBuscar = document.getElementById('buscador-archivos-general');
  const btnTodos = document.getElementById('btn-explorador-todos');
  const btnNuevaCarpeta = document.getElementById('btn-nueva-carpeta-general');
  const btnRefrescar = document.getElementById('btn-refrescar-general');
  const breadcrumbsEl = document.getElementById('breadcrumbs-general');
  const zonaSacarGrupo = document.getElementById('zona-sacar-grupo');
  const gridCarpetas = document.getElementById('grid-carpetas-generales');
  const barraPaginacion = document.getElementById('paginacion-carpetas-generales');
  const contadorVisibles = document.getElementById('contador-carpetas-visibles');
  const btnCargarMas = document.getElementById('btn-cargar-mas-carpetas');

  const kpiTrabajadores = document.getElementById('kpi-archivos-trabajadores');
  const kpiGrupos = document.getElementById('kpi-archivos-grupos');
  const kpiPeso = document.getElementById('kpi-archivos-peso');
  const kpiDocs = document.getElementById('kpi-archivos-docs');

  // Modales
  const modalCarpeta = new Modal('#modal-carpeta-archivo');
  const modalAgrupar = new Modal('#modal-agrupar-carpeta');
  const confirmarEliminarCarpeta = crearConfirmadorDialogo('#modal-confirmar-eliminar-carpeta');

  // Campos modal carpeta
  const inputModo = document.getElementById('carpeta-form-modo');
  const inputCarpetaId = document.getElementById('carpeta-form-id');
  const inputPadreId = document.getElementById('carpeta-form-padre-id');
  const inputEmpleadosIniciales = document.getElementById('carpeta-form-empleados-iniciales');
  const inputNombreCarpeta = document.getElementById('carpeta-form-nombre');
  const wrapColores = document.getElementById('carpeta-form-colores-wrap');
  const errorCarpeta = document.getElementById('carpeta-form-error');

  // Campos modal agrupar
  const agruparResumen = document.getElementById('agrupar-trabajador-resumen');
  const agruparDestinos = document.getElementById('agrupar-lista-destinos');
  const agruparNuevoNombre = document.getElementById('agrupar-nuevo-nombre');
  const agruparError = document.getElementById('agrupar-error');

  const estado = {
    carpetaActualId: /^\d+$/.test(carpetaInicialRaw) ? Number(carpetaInicialRaw) : null,
    busqueda: '',
    grupos: [],
    trabajadores: [],
    todosGrupos: [],
    breadcrumbs: [],
    trabajadoresRenderizados: 0,
    arrastre: null,
  };

  let timerBusqueda = null;
  let trabajadorParaAgrupar = null;

  const sincronizarUrl = () => {
    const url = new URL(window.location.href);
    if (estado.carpetaActualId) {
      url.searchParams.set('carpeta', String(estado.carpetaActualId));
    } else {
      url.searchParams.delete('carpeta');
    }
    window.history.replaceState({}, '', url.toString());
  };

  const renderBreadcrumbs = () => {
    if (!breadcrumbsEl) return;
    const partes = [
      `<button type="button" data-nav-carpeta="" data-drop-carpeta="raiz" class="${!estado.carpetaActualId ? 'text-zinc-900' : 'text-zinc-500 hover:text-marca'} transition-colors cursor-pointer">
        Archivos Generales
      </button>`,
    ];

    estado.breadcrumbs.forEach((crumb, idx) => {
      const esUltimo = idx === estado.breadcrumbs.length - 1;
      partes.push('<span class="text-zinc-400 font-normal select-none">/</span>');
      partes.push(
        `<button type="button" data-nav-carpeta="${Number(crumb.carpeta_id)}" data-drop-carpeta="${Number(crumb.carpeta_id)}" class="${esUltimo ? 'text-marca' : 'text-zinc-500 hover:text-marca'} transition-colors cursor-pointer">
          ${escaparHtml(crumb.nombre)}
        </button>`
      );
    });

    breadcrumbsEl.innerHTML = partes.join('');
    zonaSacarGrupo?.classList.toggle('hidden', !estado.carpetaActualId || Boolean(estado.busqueda));
  };

  const renderPreviewAndroid = (previews = []) => {
    const items = [];
    for (let i = 0; i < 4; i++) {
      const item = previews[i];
      if (!item) {
        items.push('<div class="h-7 w-7 rounded-lg bg-slate-100/80"></div>');
      } else if (item.tipo === 'grupo') {
        items.push(
          '<div class="flex h-7 w-7 items-center justify-center rounded-lg bg-marca-100 text-marca"><i data-lucide="folder" class="h-3.5 w-3.5" aria-hidden="true"></i></div>'
        );
      } else {
        const iniciales = escaparHtml(inicialesDe(item.nombre));
        if (item.foto_url) {
          items.push(
            `<span class="relative flex h-7 w-7 items-center justify-center overflow-hidden rounded-lg bg-marca text-[10px] font-bold text-white">
              <span aria-hidden="true">${iniciales}</span>
              <img src="${escaparHtml(item.foto_url)}" alt="" loading="lazy" onerror="this.remove();" class="absolute inset-0 h-full w-full object-cover object-top" />
            </span>`
          );
        } else {
          items.push(
            `<div class="flex h-7 w-7 items-center justify-center rounded-lg bg-marca text-[10px] font-bold text-white">${iniciales}</div>`
          );
        }
      }
    }
    return `<div class="grid grid-cols-2 gap-1 rounded-xl bg-slate-100/90 p-1.5 w-17 h-17 shrink-0">${items.join('')}</div>`;
  };

  const renderCardGrupo = (grupo) => {
    const cid = Number(grupo.carpeta_id);
    const paleta = COLORES_CARPETA[grupo.color] || COLORES_CARPETA.marca;
    const pesoFmt = formatearTamano(grupo.peso_total_bytes || 0);
    const totalEl = Number(grupo.total_elementos || 0);
    const totalDocs = Number(grupo.total_documentos || 0);
    const autor = grupo.creado_por ? `Por @${grupo.creado_por}` : 'Grupo institucional';

    const accionesHtml = puedeEditar
      ? `
        <div class="flex items-center gap-1" data-no-navegar="1">
          <button type="button" data-accion-grupo="renombrar" data-carpeta-id="${cid}" title="Renombrar carpeta" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-zinc-600 hover:bg-marca hover:text-white transition-colors cursor-pointer">
            <i data-lucide="pencil" class="h-3.5 w-3.5" aria-hidden="true"></i>
          </button>
          <button type="button" data-accion-grupo="eliminar" data-carpeta-id="${cid}" title="Eliminar carpeta" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-zinc-600 hover:bg-red-600 hover:text-white transition-colors cursor-pointer">
            <i data-lucide="trash-2" class="h-3.5 w-3.5" aria-hidden="true"></i>
          </button>
        </div>
      `
      : '';

    return `
      <article
        data-carpeta-animada
        data-lote-nuevo="1"
        data-tipo-card="grupo"
        data-carpeta-id="${cid}"
        draggable="${puedeEditar ? 'true' : 'false'}"
        class="atlas-carpeta-card group relative flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-slate-50/70 p-4 shadow-atlas-card cursor-pointer hover:border-marca-300 hover:bg-white"
      >
        <div class="absolute top-0 left-5 h-1.5 w-14 rounded-b-full ${paleta.tab}"></div>

        <div class="flex items-start justify-between gap-3 pt-1">
          ${renderPreviewAndroid(grupo.previews || [])}
          <div class="flex flex-col items-end gap-1.5">
            <span class="inline-flex items-center gap-1 rounded-md ${paleta.badge} px-2.5 py-0.5 text-[11px] font-semibold tabular-nums">
              <i data-lucide="hard-drive" class="h-3 w-3" aria-hidden="true"></i>
              ${escaparHtml(pesoFmt)}
            </span>
            ${accionesHtml}
          </div>
        </div>

        <div class="mt-4 space-y-1">
          <div class="flex items-center gap-1.5">
            <i data-lucide="folder" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
            <h3 class="text-sm sm:text-[15px] font-bold text-zinc-900 truncate" title="${escaparHtml(grupo.nombre)}">
              ${escaparHtml(grupo.nombre)}
            </h3>
          </div>
          <p class="text-xs text-zinc-500 tabular-nums">
            ${totalEl} ${totalEl === 1 ? 'carpeta' : 'carpetas'} · ${totalDocs} ${totalDocs === 1 ? 'archivo' : 'archivos'}
          </p>
        </div>

        <div class="mt-3 pt-2.5 border-t border-slate-200/70 flex items-center justify-between gap-2 text-[11px] text-zinc-500">
          <span class="truncate">${escaparHtml(autor)}</span>
          <span class="inline-flex items-center gap-0.5 font-semibold text-marca group-hover:translate-x-0.5 transition-transform">
            Abrir <i data-lucide="chevron-right" class="h-3.5 w-3.5" aria-hidden="true"></i>
          </span>
        </div>
      </article>
    `;
  };

  const renderCardTrabajador = (trab) => {
    const empId = Number(trab.empleado_id);
    const pesoFmt = formatearTamano(trab.peso_total_bytes || 0);
    const totalDocs = Number(trab.total_documentos || 0);
    const avatarHtml = renderAvatarCircular({
      src: trab.foto_url,
      nombre: trab.nombre_completo,
      claseTamano: 'h-12 w-12',
    });

    const badgeGrupo = trab.carpeta_nombre && estado.busqueda
      ? `<span class="inline-flex items-center gap-1 rounded-md bg-marca-50 px-2 py-0.5 text-[11px] font-semibold text-marca truncate max-w-full">
          <i data-lucide="folder" class="h-3 w-3 shrink-0" aria-hidden="true"></i>
          <span class="truncate">${escaparHtml(trab.carpeta_nombre)}</span>
        </span>`
      : '';

    const botonZip = `
      <a href="/archivos/empleado/${empId}/zip" title="Descargar expediente comprimido (.zip)" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-zinc-600 hover:bg-green-600 hover:text-white transition-colors cursor-pointer" data-no-navegar="1">
        <i data-lucide="archive" class="h-3.5 w-3.5" aria-hidden="true"></i>
      </a>
    `;

    const botonAgrupar = (puedeCrear || puedeEditar)
      ? `<button type="button" data-accion-trabajador="agrupar" data-empleado-id="${empId}" title="Agrupar / Mover carpeta" class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-zinc-600 hover:bg-marca hover:text-white transition-colors cursor-pointer" data-no-navegar="1">
          <i data-lucide="folder-input" class="h-3.5 w-3.5" aria-hidden="true"></i>
        </button>`
      : '';

    return `
      <article
        data-carpeta-animada
        data-lote-nuevo="1"
        data-tipo-card="trabajador"
        data-empleado-id="${empId}"
        draggable="${(puedeCrear || puedeEditar) ? 'true' : 'false'}"
        class="atlas-carpeta-card group relative flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-4 shadow-atlas-card cursor-pointer hover:border-marca-300"
      >
        <div class="flex items-start justify-between gap-3">
          <div class="relative flex items-center">
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-marca-50 text-marca shrink-0">
              <i data-lucide="folder" class="h-6 w-6" aria-hidden="true"></i>
            </div>
            <div class="-ml-3 ring-2 ring-white rounded-full">
              ${avatarHtml}
            </div>
          </div>

          <div class="flex flex-col items-end gap-1.5">
            <span class="inline-flex items-center gap-1 rounded-md ${totalDocs > 0 ? 'bg-marca text-white' : 'bg-zinc-600 text-white'} px-2.5 py-0.5 text-[11px] font-semibold tabular-nums">
              ${escaparHtml(pesoFmt)}
            </span>
            <div class="flex items-center gap-1" data-no-navegar="1">
              ${botonZip}
              ${botonAgrupar}
            </div>
          </div>
        </div>

        <div class="mt-4 space-y-1 min-w-0">
          <h3 class="text-sm sm:text-[15px] font-bold text-zinc-900 leading-snug line-clamp-2" title="${escaparHtml(trab.nombre_completo)}">
            ${escaparHtml(trab.nombre_completo)}
          </h3>
          <p class="text-xs font-semibold text-marca-700 tabular-nums">
            ${escaparHtml(trab.cedula)}
          </p>
          ${badgeGrupo}
        </div>

        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2 text-xs text-zinc-500">
          <span class="tabular-nums">${totalDocs} ${totalDocs === 1 ? 'archivo' : 'archivos'}</span>
          <a
            href="/archivos/empleado/${empId}"
            class="inline-flex items-center gap-0.5 font-semibold text-marca hover:underline"
          >
            Ver carpeta <i data-lucide="arrow-up-right" class="h-3.5 w-3.5" aria-hidden="true"></i>
          </a>
        </div>
      </article>
    `;
  };

  const actualizarBarraPaginacion = () => {
    if (!barraPaginacion) return;
    const total = estado.trabajadores.length;
    const mostrados = estado.trabajadoresRenderizados;

    if (total === 0) {
      barraPaginacion.classList.add('hidden');
      return;
    }

    barraPaginacion.classList.remove('hidden');
    if (contadorVisibles) {
      contadorVisibles.textContent = `Mostrando ${mostrados} de ${total} carpetas de trabajadores`;
    }
    if (btnCargarMas) {
      const restantes = total - mostrados;
      btnCargarMas.classList.toggle('hidden', restantes <= 0);
      const spanTexto = btnCargarMas.querySelector('span');
      if (spanTexto && restantes > 0) {
        spanTexto.textContent = `Cargar más (${Math.min(LOTE_CARPETAS, restantes)} de ${restantes} restantes)`;
      }
    }
  };

  const anexarSiguienteLote = (esInicial = false) => {
    if (!gridCarpetas) return;

    if (esInicial) {
      estado.trabajadoresRenderizados = 0;
      const totalElementos = estado.grupos.length + estado.trabajadores.length;
      if (totalElementos === 0) {
        gridCarpetas.replaceChildren(
          envolverEstadoFull(
            clonarEstadoVacio({
              icono: estado.busqueda ? 'search-x' : 'folder-open',
              titulo: estado.busqueda
                ? `No se encontraron carpetas ni trabajadores para «${estado.busqueda}».`
                : 'Esta carpeta todavía está vacía. Arrastra trabajadores aquí o crea una subcarpeta.',
            })
          )
        );
        barraPaginacion?.classList.add('hidden');
        window.lucide?.createIcons({ root: gridCarpetas });
        return;
      }

      const lote = estado.trabajadores.slice(0, LOTE_CARPETAS);
      estado.trabajadoresRenderizados = lote.length;
      gridCarpetas.innerHTML = estado.grupos.map(renderCardGrupo).join('') + lote.map(renderCardTrabajador).join('');
    } else {
      const inicio = estado.trabajadoresRenderizados;
      const lote = estado.trabajadores.slice(inicio, inicio + LOTE_CARPETAS);
      if (lote.length === 0) return;

      gridCarpetas.querySelectorAll('[data-lote-nuevo="1"]').forEach((el) => el.removeAttribute('data-lote-nuevo'));
      gridCarpetas.insertAdjacentHTML('beforeend', lote.map(renderCardTrabajador).join(''));
      estado.trabajadoresRenderizados += lote.length;
    }

    window.lucide?.createIcons({ root: gridCarpetas });
    animarCarpetasHorizontalmente(gridCarpetas, '[data-lote-nuevo="1"]', {
      pasoMs: 55,
      duracionMs: 460,
      maxEscalonadas: 20,
    });
    actualizarBarraPaginacion();
  };

  const cargarVistaGeneral = async (forzar = false) => {
    if (!gridCarpetas) return;
    if (forzar) {
      Solicitud.invalidarCache('/api/archivos/raices');
    }

    gridCarpetas.replaceChildren(
      envolverEstadoFull(clonarEstadoCargando('Cargando carpetas del archivo...'))
    );
    barraPaginacion?.classList.add('hidden');
    window.lucide?.createIcons({ root: gridCarpetas });

    const params = {};
    if (estado.carpetaActualId) params.carpeta_id = estado.carpetaActualId;
    if (estado.busqueda) params.q = estado.busqueda;

    const res = await Solicitud.get('/api/archivos/raices', {
      params,
      claveCancelacion: 'explorador-general',
      cacheTtlMs: forzar ? 0 : 10000,
    });
    if (res.aborted) return;

    if (!res.ok || !res.data?.ok || !res.data?.data) {
      gridCarpetas.replaceChildren(
        envolverEstadoFull(
          clonarEstadoError({
            mensaje: res.message || 'No se pudieron cargar las carpetas.',
          })
        )
      );
      window.lucide?.createIcons({ root: gridCarpetas });
      return;
    }

    const d = res.data.data;
    estado.grupos = Array.isArray(d.grupos) ? d.grupos : [];
    estado.trabajadores = Array.isArray(d.trabajadores) ? d.trabajadores : [];
    estado.todosGrupos = Array.isArray(d.todos_grupos) ? d.todos_grupos : [];
    estado.breadcrumbs = Array.isArray(d.breadcrumbs) ? d.breadcrumbs : [];

    const resumen = d.resumen || {};
    animarValorMetrica(kpiTrabajadores, resumen.total_trabajadores ?? 0);
    animarValorMetrica(kpiGrupos, resumen.total_grupos ?? 0);
    animarValorMetrica(kpiPeso, formatearTamano(resumen.peso_total_bytes ?? 0));
    if (kpiDocs) {
      const totalDocs = Number(resumen.total_documentos ?? 0);
      kpiDocs.textContent = `${totalDocs} ${totalDocs === 1 ? 'archivo registrado' : 'archivos registrados'}`;
    }

    sincronizarUrl();
    renderBreadcrumbs();
    anexarSiguienteLote(true);
  };

  // --- Modal Crear / Renombrar Carpeta ---
  const abrirModalCarpeta = ({ modo = 'crear', carpeta = null, empleadosIniciales = [], titulo = null, disparador = null }) => {
    errorCarpeta?.classList.add('hidden');
    if (inputModo) inputModo.value = modo;
    if (inputCarpetaId) inputCarpetaId.value = carpeta ? String(carpeta.carpeta_id) : '';
    if (inputPadreId) inputPadreId.value = estado.carpetaActualId ? String(estado.carpetaActualId) : '';
    if (inputEmpleadosIniciales) inputEmpleadosIniciales.value = empleadosIniciales.join(',');
    if (inputNombreCarpeta) inputNombreCarpeta.value = carpeta ? String(carpeta.nombre || '') : '';
    wrapColores?.classList.toggle('hidden', modo === 'renombrar');

    const colorRadio = document.querySelector(`input[name="color_carpeta"][value="${carpeta?.color || 'marca'}"]`);
    if (colorRadio instanceof HTMLInputElement) colorRadio.checked = true;

    modalCarpeta.abrir({
      disparador,
      reiniciarAlCerrar: false,
      titulo: titulo || (modo === 'renombrar' ? 'Renombrar carpeta' : empleadosIniciales.length > 0 ? 'Crear grupo de carpetas' : 'Nueva carpeta'),
      subtitulo: empleadosIniciales.length > 0
        ? `Se agruparán ${empleadosIniciales.length} carpetas de trabajadores dentro de este nuevo grupo.`
        : 'Organiza el Archivo General con carpetas personalizadas.',
      textoConfirmar: modo === 'renombrar' ? 'Guardar cambios' : 'Crear carpeta',
      alAbrir: () => {
        setTimeout(() => inputNombreCarpeta?.focus(), 60);
      },
      alConfirmar: async () => {
        const nombre = (inputNombreCarpeta?.value || '').trim();
        if (!nombre) {
          if (errorCarpeta) {
            errorCarpeta.textContent = 'Escribe un nombre válido para la carpeta.';
            errorCarpeta.classList.remove('hidden');
          }
          return false;
        }

        const colorSel = document.querySelector('input[name="color_carpeta"]:checked')?.value || 'marca';
        const emps = (inputEmpleadosIniciales?.value || '').split(',').map(Number).filter((n) => n > 0);
        let res;

        if (modo === 'renombrar' && carpeta) {
          res = await Solicitud.request(`/api/archivos/carpetas/${carpeta.carpeta_id}`, {
            method: 'PATCH',
            body: { nombre },
          });
        } else if (emps.length > 0) {
          res = await Solicitud.post('/api/archivos/agrupar', {
            empleado_ids: emps,
            nombre_grupo: nombre,
            carpeta_padre_id: estado.carpetaActualId,
          });
        } else {
          res = await Solicitud.post('/api/archivos/carpetas', {
            nombre,
            ambito: 'general',
            carpeta_padre_id: estado.carpetaActualId,
            color: colorSel,
          });
        }

        if (!res.ok || !res.data?.ok) {
          if (errorCarpeta) {
            errorCarpeta.textContent = res.message || 'No se pudo guardar la carpeta.';
            errorCarpeta.classList.remove('hidden');
          }
          return false;
        }

        mostrarToast('exito', res.data.message || 'Carpeta guardada correctamente.');
        await cargarVistaGeneral(true);
        return true;
      },
    });
  };

  // --- Modal Agrupar / Mover Trabajador ---
  const abrirModalAgrupar = (trab, disparador = null) => {
    trabajadorParaAgrupar = trab;
    agruparError?.classList.add('hidden');
    if (agruparNuevoNombre) agruparNuevoNombre.value = '';
    if (agruparResumen) {
      agruparResumen.innerHTML = `
        <div class="flex items-center justify-between gap-2">
          <div>
            <p class="font-bold text-zinc-900">${escaparHtml(trab.nombre_completo)}</p>
            <p class="text-xs text-zinc-500">${escaparHtml(trab.cedula)} · ${formatearTamano(trab.peso_total_bytes || 0)}</p>
          </div>
          <span class="rounded-md bg-marca-50 px-2.5 py-1 text-xs font-semibold text-marca">
            ${trab.carpeta_nombre ? `En: ${escaparHtml(trab.carpeta_nombre)}` : 'En raíz'}
          </span>
        </div>
      `;
    }

    if (agruparDestinos) {
      const actualId = trab.carpeta_id ? Number(trab.carpeta_id) : 0;
      const opciones = [
        `<label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3 py-2.5 cursor-pointer hover:border-marca-300">
          <input type="radio" name="destino_grupo_id" value="" ${actualId === 0 ? 'checked' : ''} class="accent-marca" />
          <i data-lucide="hard-drive" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
          <span class="text-sm font-medium text-zinc-900">Archivo General (Raíz sin grupo)</span>
        </label>`,
        ...estado.todosGrupos.map((g) => {
          const pad = Math.min(Number(g.nivel || 0) * 16, 64);
          return `
            <label class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5 cursor-pointer hover:border-marca-300" style="margin-left:${pad}px">
              <span class="flex items-center gap-2.5 min-w-0">
                <input type="radio" name="destino_grupo_id" value="${Number(g.carpeta_id)}" ${actualId === Number(g.carpeta_id) ? 'checked' : ''} class="accent-marca" />
                <i data-lucide="folder" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                <span class="text-sm font-medium text-zinc-900 truncate">${escaparHtml(g.nombre)}</span>
              </span>
              <span class="text-[11px] font-semibold text-zinc-500 tabular-nums shrink-0">${formatearTamano(g.peso_total_bytes || 0)}</span>
            </label>
          `;
        }),
      ];
      agruparDestinos.innerHTML = opciones.join('');
      window.lucide?.createIcons({ root: agruparDestinos });
    }

    modalAgrupar.abrir({
      disparador,
      reiniciarAlCerrar: false,
      alConfirmar: async () => {
        if (!trabajadorParaAgrupar) return true;
        const nuevoNombre = (agruparNuevoNombre?.value || '').trim();
        const radioSel = document.querySelector('input[name="destino_grupo_id"]:checked');
        const destinoVal = radioSel instanceof HTMLInputElement ? radioSel.value : '';

        const payload = {
          empleado_ids: [Number(trabajadorParaAgrupar.empleado_id)],
          carpeta_padre_id: estado.carpetaActualId,
        };
        if (nuevoNombre !== '') {
          payload.nombre_grupo = nuevoNombre;
        } else {
          payload.carpeta_id = destinoVal !== '' ? Number(destinoVal) : null;
        }

        const res = await Solicitud.post('/api/archivos/agrupar', payload);
        if (!res.ok || !res.data?.ok) {
          if (agruparError) {
            agruparError.textContent = res.message || 'No se pudo mover la carpeta.';
            agruparError.classList.remove('hidden');
          }
          return false;
        }

        mostrarToast('exito', res.data.message || 'Ubicación actualizada.');
        await cargarVistaGeneral(true);
        return true;
      },
    });
  };

  // --- Eventos de barra superior ---
  inputBuscar?.addEventListener('input', () => {
    clearTimeout(timerBusqueda);
    timerBusqueda = setTimeout(() => {
      estado.busqueda = (inputBuscar.value || '').trim();
      cargarVistaGeneral(false);
    }, 240);
  });

  btnTodos?.addEventListener('click', () => {
    estado.carpetaActualId = null;
    estado.busqueda = '';
    if (inputBuscar) inputBuscar.value = '';
    cargarVistaGeneral(true);
  });

  btnNuevaCarpeta?.addEventListener('click', (e) => {
    abrirModalCarpeta({ modo: 'crear', disparador: e.currentTarget });
  });

  btnRefrescar?.addEventListener('click', () => cargarVistaGeneral(true));
  btnCargarMas?.addEventListener('click', () => anexarSiguienteLote(false));

  // --- Navegación en breadcrumbs ---
  breadcrumbsEl?.addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-nav-carpeta]');
    if (!btn) return;
    const val = btn.dataset.navCarpeta || '';
    estado.carpetaActualId = val !== '' ? Number(val) : null;
    estado.busqueda = '';
    if (inputBuscar) inputBuscar.value = '';
    cargarVistaGeneral(false);
  });

  // --- Clics en Grid de Carpetas ---
  gridCarpetas?.addEventListener('click', async (e) => {
    const btnGrupo = e.target.closest('button[data-accion-grupo]');
    if (btnGrupo) {
      e.stopPropagation();
      const cid = Number(btnGrupo.dataset.carpetaId || 0);
      const grupo = estado.grupos.find((g) => Number(g.carpeta_id) === cid);
      if (!grupo) return;

      if (btnGrupo.dataset.accionGrupo === 'renombrar') {
        abrirModalCarpeta({ modo: 'renombrar', carpeta: grupo, disparador: btnGrupo });
        return;
      }
      if (btnGrupo.dataset.accionGrupo === 'eliminar') {
        const confirmado = await confirmarEliminarCarpeta({ submensaje: `«${grupo.nombre}»` });
        if (!confirmado) return;
        const res = await Solicitud.delete(`/api/archivos/carpetas/${cid}`);
        if (!res.ok || !res.data?.ok) {
          mostrarToast('error', res.message || 'No se pudo eliminar la carpeta.');
          return;
        }
        mostrarToast('exito', res.data.message || 'Carpeta eliminada.');
        await cargarVistaGeneral(true);
      }
      return;
    }

    const btnTrab = e.target.closest('button[data-accion-trabajador="agrupar"]');
    if (btnTrab) {
      e.stopPropagation();
      const empId = Number(btnTrab.dataset.empleadoId || 0);
      const trab = estado.trabajadores.find((t) => Number(t.empleado_id) === empId);
      if (trab) abrirModalAgrupar(trab, btnTrab);
      return;
    }

    if (e.target.closest('[data-no-navegar="1"]')) return;

    const card = e.target.closest('article[data-tipo-card]');
    if (!card) return;

    if (card.dataset.tipoCard === 'grupo') {
      estado.carpetaActualId = Number(card.dataset.carpetaId || 0) || null;
      estado.busqueda = '';
      if (inputBuscar) inputBuscar.value = '';
      cargarVistaGeneral(false);
      return;
    }

    if (card.dataset.tipoCard === 'trabajador') {
      const empId = Number(card.dataset.empleadoId || 0);
      if (empId > 0) {
        window.location.href = `/archivos/empleado/${empId}`;
      }
    }
  });

  // --- Drag & Drop estilo Android ---
  const limpiarHighlightsDrop = () => {
    document.querySelectorAll('.atlas-drop-target-activo').forEach((el) => el.classList.remove('atlas-drop-target-activo'));
  };

  gridCarpetas?.addEventListener('dragstart', (e) => {
    const card = e.target.closest('article[data-tipo-card]');
    if (!card) return;
    estado.arrastre = {
      tipo: card.dataset.tipoCard,
      id: Number(card.dataset.tipoCard === 'grupo' ? card.dataset.carpetaId : card.dataset.empleadoId),
    };
    card.classList.add('atlas-carpeta-arrastrando');
    e.dataTransfer?.setData('text/plain', JSON.stringify(estado.arrastre));
    if (e.dataTransfer) e.dataTransfer.effectAllowed = 'move';
  });

  gridCarpetas?.addEventListener('dragend', () => {
    document.querySelectorAll('.atlas-carpeta-arrastrando').forEach((el) => el.classList.remove('atlas-carpeta-arrastrando'));
    limpiarHighlightsDrop();
    estado.arrastre = null;
  });

  gridCarpetas?.addEventListener('dragover', (e) => {
    const targetCard = e.target.closest('article[data-tipo-card]');
    if (!targetCard || !estado.arrastre) return;
    const targetId = Number(targetCard.dataset.tipoCard === 'grupo' ? targetCard.dataset.carpetaId : targetCard.dataset.empleadoId);
    if (targetCard.dataset.tipoCard === estado.arrastre.tipo && targetId === estado.arrastre.id) return;
    e.preventDefault();
    limpiarHighlightsDrop();
    targetCard.classList.add('atlas-drop-target-activo');
  });

  gridCarpetas?.addEventListener('drop', async (e) => {
    const targetCard = e.target.closest('article[data-tipo-card]');
    if (!targetCard || !estado.arrastre) return;
    e.preventDefault();
    const origen = estado.arrastre;
    limpiarHighlightsDrop();

    const targetTipo = targetCard.dataset.tipoCard;
    const targetId = Number(targetTipo === 'grupo' ? targetCard.dataset.carpetaId : targetCard.dataset.empleadoId);
    if (targetTipo === origen.tipo && targetId === origen.id) return;

    // 1. Trabajador soltado sobre otro Trabajador -> Crear nuevo grupo estilo Android
    if (origen.tipo === 'trabajador' && targetTipo === 'trabajador') {
      abrirModalCarpeta({
        modo: 'crear',
        empleadosIniciales: [targetId, origen.id],
        titulo: 'Crear grupo estilo Android',
        disparador: targetCard,
      });
      return;
    }

    // 2. Trabajador soltado sobre un Grupo -> Incorporarlo al grupo
    if (origen.tipo === 'trabajador' && targetTipo === 'grupo') {
      const res = await Solicitud.post('/api/archivos/agrupar', {
        empleado_ids: [origen.id],
        carpeta_id: targetId,
      });
      if (!res.ok || !res.data?.ok) {
        mostrarToast('error', res.message || 'No se pudo mover al grupo.');
        return;
      }
      mostrarToast('exito', 'Carpeta agrupada correctamente.');
      await cargarVistaGeneral(true);
      return;
    }

    // 3. Grupo soltado sobre otro Grupo -> Anidar subgrupo
    if (origen.tipo === 'grupo' && targetTipo === 'grupo') {
      const res = await Solicitud.request(`/api/archivos/carpetas/${origen.id}`, {
        method: 'PATCH',
        body: { carpeta_padre_id: targetId },
      });
      if (!res.ok || !res.data?.ok) {
        mostrarToast('error', res.message || 'No se pudo mover el grupo.');
        return;
      }
      mostrarToast('exito', 'Subcarpeta reubicada.');
      await cargarVistaGeneral(true);
    }
  });

  // Soltar en zona "sacar del grupo"
  if (zonaSacarGrupo) {
    zonaSacarGrupo.addEventListener('dragover', (e) => {
      if (!estado.arrastre) return;
      e.preventDefault();
      zonaSacarGrupo.classList.add('atlas-drop-target-activo');
    });
    zonaSacarGrupo.addEventListener('dragleave', () => {
      zonaSacarGrupo.classList.remove('atlas-drop-target-activo');
    });
    zonaSacarGrupo.addEventListener('drop', async (e) => {
      if (!estado.arrastre) return;
      e.preventDefault();
      zonaSacarGrupo.classList.remove('atlas-drop-target-activo');
      const origen = estado.arrastre;

      if (origen.tipo === 'trabajador') {
        const res = await Solicitud.post('/api/archivos/agrupar', {
          empleado_ids: [origen.id],
          carpeta_id: null,
        });
        if (!res.ok || !res.data?.ok) {
          mostrarToast('error', res.message || 'No se pudo sacar la carpeta.');
          return;
        }
        mostrarToast('exito', 'Carpeta devuelta al Archivo General.');
        await cargarVistaGeneral(true);
      } else if (origen.tipo === 'grupo') {
        const res = await Solicitud.request(`/api/archivos/carpetas/${origen.id}`, {
          method: 'PATCH',
          body: { carpeta_padre_id: null },
        });
        if (!res.ok || !res.data?.ok) {
          mostrarToast('error', res.message || 'No se pudo mover la carpeta.');
          return;
        }
        mostrarToast('exito', 'Carpeta devuelta al Archivo General.');
        await cargarVistaGeneral(true);
      }
    });
  }

  // Carga inicial
  cargarVistaGeneral(false);
});

import { Solicitud } from '/js/class/Solicitud.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBotonAccion } from '/js/components/botones/crearBotonAccion.js';
import { crearGrupoBotones } from '/js/components/botones/crearGrupoBotones.js';
import { Modal } from '/js/components/modal/Modal.js';
import { crearConfirmadorDialogo } from '/js/components/modal/confirmarAccion.js';
import { clonarEstadoCargando, clonarEstadoError, clonarEstadoVacio } from '/js/components/modal/estadosModal.js';
import { pintarPerfilTrabajador } from '/js/components/perfil/pintarPerfilTrabajador.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import {
  animarCarpetasHorizontalmente,
  animarValorMetrica,
} from '/js/utils/animaciones.js';
import { escaparHtml } from '/js/utils/html.js';

const formatearTamano = (bytes) => {
  const num = Number(bytes || 0);
  if (num < 1024) return `${num} B`;
  if (num < 1048576) return `${(num / 1024).toFixed(1)} KB`;
  if (num < 1073741824) return `${(num / 1048576).toFixed(2)} MB`;
  return `${(num / 1073741824).toFixed(2)} GB`;
};

const iconoPorFormato = (formato) => {
  const ext = String(formato || '').toLowerCase();
  if (ext === 'pdf') return { icono: 'file-text', clase: 'text-red-600' };
  if (['jpg', 'jpeg', 'png', 'webp'].includes(ext)) return { icono: 'file-image', clase: 'text-marca-600' };
  return { icono: 'file', clase: 'text-zinc-600' };
};

const formatearFechaCorta = (iso) => {
  if (!iso) return '';
  const fecha = new Date(String(iso).replace(' ', 'T'));
  if (Number.isNaN(fecha.getTime())) return String(iso);
  return fecha.toLocaleString('es-VE', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
};

document.addEventListener('DOMContentLoaded', () => {
  const app = document.getElementById('expediente-drive-app');
  if (!app) return;

  const empleadoId = Number(app.dataset.empleadoId || 0);
  if (!empleadoId) return;

  const puedeCrear = app.dataset.puedeCrear === '1';
  const puedeEditar = app.dataset.puedeEditar === '1';

  const tarjetaPerfil = document.getElementById('perfil-tarjeta-trabajador');
  const kpiPeso = document.getElementById('kpi-emp-peso');
  const kpiResumen = document.getElementById('kpi-emp-resumen');
  const contArbol = document.getElementById('arbol-carpetas-empleado');
  const inputFiltro = document.getElementById('buscador-archivos-empleado');
  const btnNuevaCarpeta = document.getElementById('btn-nueva-carpeta-empleado');
  const btnRefrescar = document.getElementById('btn-refrescar-expediente');
  const btnExpandirTodas = document.getElementById('btn-expandir-todas');
  const btnContraerTodas = document.getElementById('btn-contraer-todas');

  // Modales
  const modalCarpeta = new Modal('#modal-carpeta-empleado');
  const modalMover = new Modal('#modal-mover-archivo');
  const confirmarDescarga = crearConfirmadorDialogo('#modal-confirmar-descarga');
  const confirmarEliminar = crearConfirmadorDialogo('#modal-confirmar-eliminar-carpeta');

  // Campos modal carpeta
  const inputModo = document.getElementById('emp-carpeta-modo');
  const inputCarpetaId = document.getElementById('emp-carpeta-id');
  const inputPadreId = document.getElementById('emp-carpeta-padre-id');
  const infoUbicacion = document.getElementById('emp-carpeta-ubicacion-info');
  const inputNombre = document.getElementById('emp-carpeta-nombre');
  const errorCarpeta = document.getElementById('emp-carpeta-error');

  // Campos modal mover archivo
  const moverResumen = document.getElementById('mover-archivo-resumen');
  const moverArbol = document.getElementById('mover-arbol-destinos');
  const moverError = document.getElementById('mover-archivo-error');
  const btnCrearSubcarpetaMover = document.getElementById('btn-crear-subcarpeta-desde-mover');
  const inlineWrap = document.getElementById('mover-inline-nueva-carpeta');
  const inlineNombre = document.getElementById('mover-inline-nombre');
  const btnConfirmarInline = document.getElementById('btn-confirmar-inline-carpeta');

  let estado = {
    arbol: [],
    destinos: [],
    filtro: '',
    carpetasPorId: new Map(),
    archivosPorId: new Map(),
    archivoEnMovimiento: null,
    destinoSeleccionadoId: '',
  };

  const filtrarNodos = (nodos, termino) => {
    if (!termino) return nodos;
    const q = termino.toLowerCase();
    const salida = [];
    for (const nodo of nodos) {
      if (nodo.tipo === 'carpeta') {
        const nombreCoincide = String(nodo.etiqueta || nodo.nombre || '').toLowerCase().includes(q);
        const hijosFiltrados = filtrarNodos(nodo.hijos || [], termino);
        if (nombreCoincide || hijosFiltrados.length > 0) {
          salida.push({
            ...nodo,
            hijos: nombreCoincide ? (nodo.hijos || []) : hijosFiltrados,
            _abrirPorFiltro: true,
          });
        }
      } else {
        const match = String(nodo.nombre || '').toLowerCase().includes(q)
          || String(nodo.tipo_documento || '').toLowerCase().includes(q)
          || String(nodo.formato || '').toLowerCase().includes(q);
        if (match) salida.push(nodo);
      }
    }
    return salida;
  };

  const construirHtmlNodos = (nodos, nivel = 0) =>
    nodos
      .map((nodo) => {
        if (nodo.tipo === 'carpeta') {
          const esCustom = Boolean(nodo.es_personalizada && nodo.carpeta_id);
          const cid = esCustom ? Number(nodo.carpeta_id) : 0;
          if (esCustom) {
            estado.carpetasPorId.set(cid, nodo);
          }

          const pesoFmt = formatearTamano(nodo.peso_total_bytes || 0);
          const totalArch = Number(nodo.total_archivos || 0);
          const hijosHtml = construirHtmlNodos(nodo.hijos || [], nivel + 1);
          const etiqueta = nodo.etiqueta || nodo.nombre || 'Carpeta';
          const badgeTipo = esCustom
            ? '<span class="rounded-md bg-marca-50 px-2 py-0.5 text-[11px] font-semibold text-marca">Personalizada</span>'
            : '';
          const metaAutor = esCustom && nodo.creado_por
            ? `<span class="text-[11px] text-zinc-400 hidden sm:inline">Creada por @${escaparHtml(nodo.creado_por)}</span>`
            : '';

          const controlesCustom = esCustom && (puedeCrear || puedeEditar)
            ? `
              <div class="flex items-center gap-1" data-no-toggle="1">
                <button type="button" data-carpeta-accion="subcarpeta" data-carpeta-id="${cid}" title="Crear subcarpeta aquí" class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-white text-zinc-600 shadow-xs hover:bg-marca hover:text-white transition-colors cursor-pointer">
                  <i data-lucide="folder-plus" class="h-3.5 w-3.5" aria-hidden="true"></i>
                </button>
                ${puedeEditar ? `
                  <button type="button" data-carpeta-accion="renombrar" data-carpeta-id="${cid}" title="Renombrar carpeta" class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-white text-zinc-600 shadow-xs hover:bg-marca hover:text-white transition-colors cursor-pointer">
                    <i data-lucide="pencil" class="h-3.5 w-3.5" aria-hidden="true"></i>
                  </button>
                  <button type="button" data-carpeta-accion="eliminar" data-carpeta-id="${cid}" title="Eliminar carpeta" class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-white text-zinc-600 shadow-xs hover:bg-red-600 hover:text-white transition-colors cursor-pointer">
                    <i data-lucide="trash-2" class="h-3.5 w-3.5" aria-hidden="true"></i>
                  </button>
                ` : ''}
              </div>
            `
            : '';

          const abierto = nodo._abrirPorFiltro || nivel === 0 ? 'open' : '';
          const animAttr = nivel === 0 ? 'data-carpeta-animada' : '';

          return `
            <details ${animAttr} ${abierto} class="rounded-2xl border ${esCustom ? 'border-marca-200 bg-marca-10/60' : 'border-slate-200 bg-slate-50/70'} overflow-hidden">
              <summary class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 cursor-pointer hover:bg-white/80 transition-colors select-none">
                <div class="flex items-center gap-2.5 min-w-0">
                  <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl ${esCustom ? 'bg-marca text-white' : 'bg-marca-50 text-marca'}">
                    <i data-lucide="${esCustom ? 'folder-kanban' : 'folder'}" class="h-4 w-4" aria-hidden="true"></i>
                  </span>
                  <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                      <span class="text-sm font-bold text-zinc-900 truncate">${escaparHtml(etiqueta)}</span>
                      ${badgeTipo}
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs text-zinc-500">
                      <span class="tabular-nums">${totalArch} ${totalArch === 1 ? 'archivo' : 'archivos'}</span>
                      ${metaAutor}
                    </div>
                  </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                  <span class="inline-flex items-center rounded-md ${totalArch > 0 ? 'bg-marca text-white' : 'bg-zinc-600 text-white'} px-2.5 py-0.5 text-[11px] font-semibold tabular-nums">
                    ${escaparHtml(pesoFmt)}
                  </span>
                  ${controlesCustom}
                </div>
              </summary>

              <div class="border-t border-slate-200/70 bg-white/60 px-4 py-3 space-y-2">
                ${hijosHtml || '<p class="text-xs text-zinc-500 px-2 py-1.5">Carpeta vacía. Puedes mover archivos aquí usando el botón «Mover».</p>'}
              </div>
            </details>
          `;
        }

        // Archivo
        const docId = Number(nodo.documentos_id || 0);
        const nombreSeguro = String(nodo.nombre || 'Documento');
        estado.archivosPorId.set(docId, nodo);

        const iconoInfo = iconoPorFormato(nodo.formato);
        const metaPartes = [
          String(nodo.formato || '').toUpperCase(),
          formatearTamano(nodo.tamano),
          nodo.fecha_subida ? formatearFechaCorta(nodo.fecha_subida) : '',
        ].filter(Boolean);

        const trazabilidadTexto = [
          nodo.subido_por ? `Subido por ${nodo.subido_por}` : '',
          nodo.actualizado_por && nodo.actualizado_por !== nodo.subido_por ? `Editado por ${nodo.actualizado_por}` : '',
        ]
          .filter(Boolean)
          .join(' · ');

        const badgeVigencia = nodo.estatus_documento === 'No vigente' ? crearBadge('No vigente', 'yellow') : '';
        const badgeFaltante = nodo.existe === false ? crearBadge('No disponible en disco', 'red') : '';

        const botones = [
          crearBotonAccion({
            accion: 'ver',
            id: docId,
            etiqueta: 'Ver',
            icono: 'eye',
            variante: 'marca',
            deshabilitado: nodo.existe === false,
          }),
          crearBotonAccion({
            accion: 'descargar',
            id: docId,
            etiqueta: 'Descargar',
            icono: 'download',
            variante: 'zinc',
            deshabilitado: nodo.existe === false,
          }),
        ];

        if (puedeEditar) {
          botones.push(
            crearBotonAccion({
              accion: 'mover',
              id: docId,
              etiqueta: 'Mover',
              icono: 'folder-input',
              variante: 'sky',
            })
          );
        }

        return `
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-3 hover:border-marca-200 transition-colors">
            <div class="flex items-start gap-3 min-w-0">
              <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-50">
                <i data-lucide="${iconoInfo.icono}" class="h-5 w-5 ${iconoInfo.clase}" aria-hidden="true"></i>
              </span>
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="text-sm font-semibold text-zinc-900 wrap-break-word">${escaparHtml(nombreSeguro)}</span>
                  ${badgeVigencia}
                  ${badgeFaltante}
                </div>
                <p class="text-xs text-zinc-500 mt-0.5 tabular-nums">${escaparHtml(metaPartes.join(' · '))}</p>
                ${trazabilidadTexto ? `<p class="text-[11px] text-marca-700 mt-0.5">${escaparHtml(trazabilidadTexto)}</p>` : ''}
              </div>
            </div>
            <div class="shrink-0">${crearGrupoBotones(botones)}</div>
          </div>
        `;
      })
      .join('');

  const renderArbol = () => {
    if (!contArbol) return;
    estado.carpetasPorId.clear();
    estado.archivosPorId.clear();

    const nodosVisibles = filtrarNodos(estado.arbol, estado.filtro);
    if (!Array.isArray(nodosVisibles) || nodosVisibles.length === 0) {
      contArbol.replaceChildren(
        clonarEstadoVacio({
          icono: estado.filtro ? 'search-x' : 'folder-open',
          titulo: estado.filtro
            ? `No hay coincidencias para «${estado.filtro}».`
            : 'Este trabajador aún no tiene documentos ni carpetas creadas.',
        })
      );
      window.lucide?.createIcons({ root: contArbol });
      return;
    }

    contArbol.innerHTML = construirHtmlNodos(nodosVisibles, 0);
    window.lucide?.createIcons({ root: contArbol });
    animarCarpetasHorizontalmente(contArbol, '[data-carpeta-animada]', {
      pasoMs: 65,
      duracionMs: 460,
      maxEscalonadas: 20,
    });
  };

  const cargarExpediente = async (forzar = false) => {
    if (forzar) {
      Solicitud.invalidarCache(`/api/archivos/empleado/${empleadoId}`);
    }
    if (contArbol) {
      contArbol.replaceChildren(clonarEstadoCargando('Cargando carpetas y documentos del trabajador...'));
      window.lucide?.createIcons({ root: contArbol });
    }

    const res = await Solicitud.get(`/api/archivos/empleado/${empleadoId}`, {
      claveCancelacion: 'expediente-drive-emp',
      cacheTtlMs: forzar ? 0 : 15000,
    });
    if (res.aborted) return;

    if (!res.ok || !res.data?.ok || !res.data?.data) {
      if (contArbol) {
        contArbol.replaceChildren(
          clonarEstadoError({
            mensaje: res.message || 'No se pudo cargar el expediente del trabajador.',
          })
        );
        window.lucide?.createIcons({ root: contArbol });
      }
      return;
    }

    const d = res.data.data;
    if (d.perfil) {
      pintarPerfilTrabajador(d.perfil, { prefijo: 'perfil', tarjeta: tarjetaPerfil });
    }
    estado.arbol = Array.isArray(d.arbol) ? d.arbol : [];
    estado.destinos = Array.isArray(d.destinos_movimiento) ? d.destinos_movimiento : [];

    const resumen = d.resumen || {};
    animarValorMetrica(kpiPeso, formatearTamano(resumen.peso_total_bytes ?? 0));
    if (kpiResumen) {
      const nArch = Number(resumen.total_archivos ?? 0);
      const nCarp = Number(resumen.total_carpetas ?? 0);
      kpiResumen.textContent = `${nArch} ${nArch === 1 ? 'archivo' : 'archivos'} · ${nCarp} ${nCarp === 1 ? 'carpeta' : 'carpetas'}`;
    }

    renderArbol();
  };

  // --- Modal Crear / Renombrar Carpeta del Trabajador ---
  const abrirModalCarpetaEmpleado = ({ modo = 'crear', carpeta = null, padre = null, disparador = null }) => {
    errorCarpeta?.classList.add('hidden');
    if (inputModo) inputModo.value = modo;
    if (inputCarpetaId) inputCarpetaId.value = carpeta ? String(carpeta.carpeta_id) : '';
    if (inputPadreId) inputPadreId.value = padre ? String(padre.carpeta_id) : '';
    if (inputNombre) inputNombre.value = carpeta ? String(carpeta.nombre || '') : '';

    if (infoUbicacion) {
      if (padre) {
        infoUbicacion.textContent = `Se creará como subcarpeta dentro de «${padre.etiqueta || padre.nombre}».`;
        infoUbicacion.classList.remove('hidden');
      } else {
        infoUbicacion.classList.add('hidden');
      }
    }

    modalCarpeta.abrir({
      disparador,
      reiniciarAlCerrar: false,
      titulo: modo === 'renombrar' ? 'Renombrar carpeta' : padre ? 'Nueva subcarpeta' : 'Nueva carpeta en el expediente',
      textoConfirmar: modo === 'renombrar' ? 'Guardar nombre' : 'Crear carpeta',
      alAbrir: () => setTimeout(() => inputNombre?.focus(), 60),
      alConfirmar: async () => {
        const nombre = (inputNombre?.value || '').trim();
        if (!nombre) {
          if (errorCarpeta) {
            errorCarpeta.textContent = 'Debes indicar un nombre para la carpeta.';
            errorCarpeta.classList.remove('hidden');
          }
          return false;
        }

        let res;
        if (modo === 'renombrar' && carpeta) {
          res = await Solicitud.request(`/api/archivos/carpetas/${carpeta.carpeta_id}`, {
            method: 'PATCH',
            body: { nombre },
          });
        } else {
          res = await Solicitud.post('/api/archivos/carpetas', {
            nombre,
            ambito: 'empleado',
            empleado_id: empleadoId,
            carpeta_padre_id: padre ? Number(padre.carpeta_id) : null,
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
        await cargarExpediente(true);
        return true;
      },
    });
  };

  // --- Modal Mover Archivo (Árbol de carpetas y subcarpetas estilo Drive) ---
  const renderOpcionesArbolMover = (nodos, nivel = 0, seleccion = '') =>
    nodos
      .map((n) => {
        const cid = String(n.carpeta_id);
        const pad = Math.min(nivel * 20, 80);
        const activa = seleccion === cid;
        const hijos = renderOpcionesArbolMover(n.subcarpetas || [], nivel + 1, seleccion);
        return `
          <label class="flex items-center gap-2.5 rounded-lg px-3 py-2 cursor-pointer transition-colors ${activa ? 'bg-marca text-white font-semibold' : 'bg-white text-zinc-800 hover:bg-marca-50'}" style="margin-left:${pad}px">
            <input type="radio" name="mover_destino_carpeta" value="${cid}" ${activa ? 'checked' : ''} class="sr-only" />
            <i data-lucide="${nivel > 0 ? 'corner-down-right' : 'folder'}" class="h-4 w-4 shrink-0 ${activa ? 'text-white' : 'text-marca'}" aria-hidden="true"></i>
            <span class="text-sm truncate">${escaparHtml(n.nombre)}</span>
          </label>
          ${hijos}
        `;
      })
      .join('');

  const pintarArbolDestinosMover = () => {
    if (!moverArbol) return;
    const sel = estado.destinoSeleccionadoId;
    const raizActiva = sel === '';

    const htmlRaiz = `
      <label class="flex items-center gap-2.5 rounded-lg px-3 py-2 cursor-pointer transition-colors ${raizActiva ? 'bg-marca text-white font-semibold' : 'bg-white text-zinc-800 hover:bg-marca-50'}">
        <input type="radio" name="mover_destino_carpeta" value="" ${raizActiva ? 'checked' : ''} class="sr-only" />
        <i data-lucide="folder-root" class="h-4 w-4 shrink-0 ${raizActiva ? 'text-white' : 'text-marca'}" aria-hidden="true"></i>
        <span class="text-sm">Carpeta automática por tipo de documento (Raíz)</span>
      </label>
    `;

    const htmlCustom = renderOpcionesArbolMover(estado.destinos, 0, sel);
    moverArbol.innerHTML = htmlRaiz + (htmlCustom || '<p class="px-3 py-2 text-xs text-zinc-500">Aún no has creado carpetas personalizadas. Usa «Nueva carpeta aquí» para crear una.</p>');
    window.lucide?.createIcons({ root: moverArbol });
  };

  const abrirModalMoverArchivo = (doc, disparador = null) => {
    estado.archivoEnMovimiento = doc;
    estado.destinoSeleccionadoId = doc.carpeta_id ? String(doc.carpeta_id) : '';
    moverError?.classList.add('hidden');
    inlineWrap?.classList.add('hidden');
    if (inlineNombre) inlineNombre.value = '';

    if (moverResumen) {
      const ico = iconoPorFormato(doc.formato);
      moverResumen.innerHTML = `
        <i data-lucide="${ico.icono}" class="h-5 w-5 ${ico.clase} shrink-0" aria-hidden="true"></i>
        <div class="min-w-0">
          <p class="truncate font-semibold text-zinc-900">${escaparHtml(doc.nombre)}</p>
          <p class="text-xs text-zinc-500">${escaparHtml(formatearTamano(doc.tamano))}</p>
        </div>
      `;
      window.lucide?.createIcons({ root: moverResumen });
    }

    pintarArbolDestinosMover();

    modalMover.abrir({
      disparador,
      reiniciarAlCerrar: false,
      alConfirmar: async () => {
        if (!estado.archivoEnMovimiento) return true;
        const destinoId = estado.destinoSeleccionadoId !== '' ? Number(estado.destinoSeleccionadoId) : null;

        const res = await Solicitud.request(`/api/archivos/documentos/${estado.archivoEnMovimiento.documentos_id}/mover`, {
          method: 'PATCH',
          body: { carpeta_id: destinoId },
        });
        if (!res.ok || !res.data?.ok) {
          if (moverError) {
            moverError.textContent = res.message || 'No se pudo mover el archivo.';
            moverError.classList.remove('hidden');
          }
          return false;
        }

        mostrarToast('exito', res.data.message || 'Archivo movido correctamente.');
        await cargarExpediente(true);
        return true;
      },
    });
  };

  // Cambio de selección dentro del árbol del modal Mover
  moverArbol?.addEventListener('change', (e) => {
    const input = e.target;
    if (input instanceof HTMLInputElement && input.name === 'mover_destino_carpeta') {
      estado.destinoSeleccionadoId = input.value;
      pintarArbolDestinosMover();
    }
  });

  // Crear nueva subcarpeta directamente desde el modal Mover
  btnCrearSubcarpetaMover?.addEventListener('click', () => {
    inlineWrap?.classList.toggle('hidden');
    if (!inlineWrap?.classList.contains('hidden')) {
      setTimeout(() => inlineNombre?.focus(), 40);
    }
  });

  btnConfirmarInline?.addEventListener('click', async () => {
    const nombre = (inlineNombre?.value || '').trim();
    if (!nombre) return;
    moverError?.classList.add('hidden');
    const padreId = estado.destinoSeleccionadoId !== '' ? Number(estado.destinoSeleccionadoId) : null;

    const res = await Solicitud.post('/api/archivos/carpetas', {
      nombre,
      ambito: 'empleado',
      empleado_id: empleadoId,
      carpeta_padre_id: padreId,
    });
    if (!res.ok || !res.data?.ok) {
      if (moverError) {
        moverError.textContent = res.message || 'No se pudo crear la carpeta.';
        moverError.classList.remove('hidden');
      }
      return;
    }

    const nuevaId = String(res.data.data?.carpeta_id || '');
    if (inlineNombre) inlineNombre.value = '';
    inlineWrap?.classList.add('hidden');
    mostrarToast('exito', 'Carpeta creada y seleccionada.');
    await cargarExpediente(true);
    estado.destinoSeleccionadoId = nuevaId;
    pintarArbolDestinosMover();
  });

  // --- Eventos barra superior y botones ---
  inputFiltro?.addEventListener('input', () => {
    estado.filtro = (inputFiltro.value || '').trim();
    renderArbol();
  });

  btnNuevaCarpeta?.addEventListener('click', (e) => {
    abrirModalCarpetaEmpleado({ modo: 'crear', disparador: e.currentTarget });
  });

  btnRefrescar?.addEventListener('click', () => cargarExpediente(true));

  btnExpandirTodas?.addEventListener('click', () => {
    contArbol?.querySelectorAll('details').forEach((d) => { d.open = true; });
  });

  btnContraerTodas?.addEventListener('click', () => {
    contArbol?.querySelectorAll('details').forEach((d) => { d.open = false; });
  });

  // --- Delegación de clics en carpetas y archivos ---
  contArbol?.addEventListener('click', async (e) => {
    // Acciones sobre carpetas personalizadas
    const btnCarp = e.target.closest('button[data-carpeta-accion]');
    if (btnCarp) {
      e.preventDefault();
      e.stopPropagation();
      const cid = Number(btnCarp.dataset.carpetaId || 0);
      const carp = estado.carpetasPorId.get(cid);
      if (!carp) return;

      const acc = btnCarp.dataset.carpetaAccion;
      if (acc === 'subcarpeta') {
        abrirModalCarpetaEmpleado({ modo: 'crear', padre: carp, disparador: btnCarp });
        return;
      }
      if (acc === 'renombrar') {
        abrirModalCarpetaEmpleado({ modo: 'renombrar', carpeta: carp, disparador: btnCarp });
        return;
      }
      if (acc === 'eliminar') {
        const confirmado = await confirmarEliminar({ submensaje: `«${carp.nombre}»` });
        if (!confirmado) return;
        const res = await Solicitud.delete(`/api/archivos/carpetas/${cid}`);
        if (!res.ok || !res.data?.ok) {
          mostrarToast('error', res.message || 'No se pudo eliminar la carpeta.');
          return;
        }
        mostrarToast('exito', res.data.message || 'Carpeta eliminada.');
        await cargarExpediente(true);
      }
      return;
    }

    // Acciones sobre archivos (Ver, Descargar, Mover)
    const btnDoc = e.target.closest('button[data-accion]');
    if (!btnDoc || btnDoc.disabled) return;

    const accion = btnDoc.dataset.accion;
    const id = Number(btnDoc.dataset.id || 0);
    if (!id) return;

    if (accion === 'ver') {
      window.open(`/documentos/${id}`, '_blank', 'noopener');
      return;
    }

    if (accion === 'descargar') {
      const doc = estado.archivosPorId.get(id);
      const confirmado = await confirmarDescarga({
        submensaje: doc?.nombre || `Documento #${id}`,
      });
      if (!confirmado) return;

      const enlace = document.createElement('a');
      enlace.href = `/documentos/${id}?descargar=1`;
      enlace.download = '';
      document.body.appendChild(enlace);
      enlace.click();
      enlace.remove();
      return;
    }

    if (accion === 'mover') {
      const doc = estado.archivosPorId.get(id);
      if (doc) abrirModalMoverArchivo(doc, btnDoc);
    }
  });

  // Carga inicial
  cargarExpediente(false);
});

import { Solicitud } from '/js/class/Solicitud.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBotonAccion } from '/js/components/botones/crearBotonAccion.js';
import { crearGrupoBotones } from '/js/components/botones/crearGrupoBotones.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';

const escaparHtml = (texto) =>
  String(texto ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#39;');

const formatearTamano = (bytes) => {
  const num = Number(bytes || 0);
  if (num < 1024) return `${num} B`;
  if (num < 1048576) return `${(num / 1024).toFixed(1)} KB`;
  return `${(num / 1048576).toFixed(2)} MB`;
};

const iconoPorFormato = (formato) => {
  const ext = String(formato || '').toLowerCase();
  if (ext === 'pdf') return { icono: 'file-text', clase: 'text-red-600' };
  if (['jpg', 'jpeg', 'png', 'webp'].includes(ext)) return { icono: 'file-image', clase: 'text-marca-600' };
  return { icono: 'file', clase: 'text-zinc-600' };
};

const obtenerIniciales = (nombres, apellidos) => {
  const p1 = String(nombres || '').trim().charAt(0);
  const p2 = String(apellidos || '').trim().charAt(0);
  return `${p1}${p2}`.toUpperCase() || 'TR';
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const selectEmpleado = document.getElementById('explorador_empleado_id');
  const btnTodos = document.getElementById('btn-explorador-todos');
  const tarjetaPerfil = document.getElementById('tarjeta-perfil-trabajador');
  const perfilFoto = document.getElementById('perfil-foto');
  const perfilIniciales = document.getElementById('perfil-iniciales');
  const tituloCarpetas = document.getElementById('titulo-carpetas');
  const contArbol = document.getElementById('arbol-carpetas');

  const dialogDescarga = document.getElementById('modal-confirmar-descarga');
  const descargaNombreEl = document.getElementById('descarga-nombre-archivo');
  const btnCancelarDescarga = document.getElementById('btn-cancelar-descarga');
  const btnAceptarDescarga = document.getElementById('btn-aceptar-descarga');

  const cacheArboles = new Map();
  const nombresArchivos = new Map();
  let resolverConfirmacionDescarga = null;

  const solicitarConfirmacionDescarga = () => {
    if (!dialogDescarga) return Promise.resolve(true);
    if (resolverConfirmacionDescarga || dialogDescarga.open) {
      return Promise.resolve(false);
    }

    return new Promise((resolve) => {
      resolverConfirmacionDescarga = resolve;
      dialogDescarga.returnValue = '';
      dialogDescarga.showModal();
    });
  };

  dialogDescarga?.addEventListener('close', () => {
    const aceptado = dialogDescarga.returnValue === 'aceptar';
    dialogDescarga.returnValue = '';
    if (typeof resolverConfirmacionDescarga === 'function') {
      const resolver = resolverConfirmacionDescarga;
      resolverConfirmacionDescarga = null;
      resolver(aceptado);
    }
  });

  if (dialogDescarga && !('closedBy' in HTMLDialogElement.prototype)) {
    dialogDescarga.addEventListener('click', (evento) => {
      if (evento.target !== dialogDescarga) return;
      const rect = dialogDescarga.getBoundingClientRect();
      const dentro =
        rect.top <= evento.clientY &&
        evento.clientY <= rect.top + rect.height &&
        rect.left <= evento.clientX &&
        evento.clientX <= rect.left + rect.width;
      if (!dentro) dialogDescarga.close('cancelar');
    });
  }

  btnCancelarDescarga?.addEventListener('click', () => {
    dialogDescarga?.close('cancelar');
  });

  btnAceptarDescarga?.addEventListener('click', () => {
    dialogDescarga?.close('aceptar');
  });

  const mostrarFallbackIniciales = (nombres, apellidos) => {
    if (perfilFoto) {
      perfilFoto.classList.add('hidden');
      perfilFoto.removeAttribute('src');
    }
    if (perfilIniciales) {
      perfilIniciales.textContent = obtenerIniciales(nombres, apellidos);
      perfilIniciales.classList.remove('hidden');
    }
  };

  const pintarPerfil = (perfil) => {
    if (!tarjetaPerfil || !perfil) return;

    document.getElementById('perfil-nombre').textContent = `${perfil.nombres || ''} ${perfil.apellidos || ''}`.trim();
    document.getElementById('perfil-cedula').textContent = perfil.cedula || '—';
    document.getElementById('perfil-cargo').textContent = perfil.cargo || 'Sin asignar';
    document.getElementById('perfil-estatus').textContent = perfil.estatus || 'Sin definir';
    document.getElementById('perfil-departamento').textContent = perfil.departamento || 'Sin asignar';
    document.getElementById('perfil-dependencia').textContent = perfil.dependencia || 'Sin asignar';

    if (perfil.foto_url && perfilFoto) {
      perfilFoto.onerror = () => mostrarFallbackIniciales(perfil.nombres, perfil.apellidos);
      perfilFoto.src = perfil.foto_url;
      perfilFoto.classList.remove('hidden');
      perfilIniciales?.classList.add('hidden');
    } else {
      mostrarFallbackIniciales(perfil.nombres, perfil.apellidos);
    }

    tarjetaPerfil.classList.remove('hidden');
  };

  const construirHtmlNodos = (nodos) =>
    nodos
      .map((nodo) => {
        if (nodo.tipo === 'carpeta') {
          const hijosHtml = construirHtmlNodos(nodo.hijos || []);
          return `
            <details class="rounded-xl border border-slate-200 bg-slate-50/70">
              <summary class="flex items-center gap-2 px-4 py-2.5 cursor-pointer text-sm font-semibold text-zinc-900 select-none">
                <i data-lucide="folder" class="h-4 w-4 text-marca-600 shrink-0" aria-hidden="true"></i>
                <span>${escaparHtml(nodo.etiqueta || nodo.nombre)}</span>
              </summary>
              <div class="pl-4 pr-3 pb-3 space-y-2">
                ${hijosHtml || '<p class="text-xs text-zinc-500 px-2 py-1">Carpeta vacía.</p>'}
              </div>
            </details>
          `;
        }

        const docId = Number(nodo.documentos_id || 0);
        const nombreSeguro = String(nodo.nombre || 'Documento');
        nombresArchivos.set(docId, nombreSeguro);

        const iconoInfo = iconoPorFormato(nodo.formato);
        const meta = [
          String(nodo.formato || '').toUpperCase(),
          formatearTamano(nodo.tamano),
          nodo.fecha_subida || '',
        ]
          .filter(Boolean)
          .join(' · ');

        const badgeVigencia =
          nodo.estatus_documento === 'No vigente' ? crearBadge('No vigente', 'yellow') : '';
        const badgeFaltante =
          nodo.existe === false ? crearBadge('No disponible en disco', 'red') : '';

        const acciones = crearGrupoBotones([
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
        ]);

        return `
          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5">
            <div class="flex items-start gap-3 min-w-0">
              <i data-lucide="${iconoInfo.icono}" class="mt-0.5 h-5 w-5 shrink-0 ${iconoInfo.clase}" aria-hidden="true"></i>
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                  <span class="text-sm font-medium text-zinc-900 break-words">${escaparHtml(nombreSeguro)}</span>
                  ${badgeVigencia}
                  ${badgeFaltante}
                </div>
                <p class="text-xs text-zinc-500">${escaparHtml(meta)}</p>
              </div>
            </div>
            <div class="shrink-0">${acciones}</div>
          </div>
        `;
      })
      .join('');

  const renderArbol = (nodos, contenedor) => {
    if (!contenedor) return;
    if (!Array.isArray(nodos) || nodos.length === 0) {
      contenedor.innerHTML =
        '<p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-zinc-500">Este trabajador aún no tiene documentos cargados.</p>';
      return;
    }

    contenedor.innerHTML = construirHtmlNodos(nodos);
    window.lucide?.createIcons();
  };

  const cargarEmpleado = async (empleadoId) => {
    if (!empleadoId) {
      tarjetaPerfil?.classList.add('hidden');
      if (tituloCarpetas) tituloCarpetas.textContent = 'Carpetas';
      if (contArbol) {
        contArbol.innerHTML =
          '<p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-zinc-500">Selecciona un trabajador o pulsa <strong>Todos</strong> para explorar las carpetas.</p>';
      }
      return;
    }

    if (contArbol) {
      contArbol.innerHTML = '<p class="py-6 text-center text-sm text-zinc-500">Cargando expediente documental...</p>';
    }

    const res = await Solicitud.get(`/api/archivos/empleado/${empleadoId}`, {
      claveCancelacion: 'explorador-emp',
    });
    if (res.aborted) return;

    if (!res.ok || !res.data?.ok || !res.data?.data) {
      mostrarToast('error', res.message || 'No se pudo consultar el expediente del trabajador.');
      return;
    }

    const { perfil, arbol } = res.data.data;
    cacheArboles.set(Number(empleadoId), arbol || []);
    pintarPerfil(perfil);
    if (tituloCarpetas) {
      tituloCarpetas.textContent = `Carpetas de ${perfil?.nombre_completo || 'trabajador'}`;
    }
    renderArbol(arbol || [], contArbol);
  };

  const cargarModoTodos = async () => {
    tarjetaPerfil?.classList.add('hidden');
    if (tituloCarpetas) tituloCarpetas.textContent = 'Todos los trabajadores';
    if (contArbol) {
      contArbol.innerHTML = '<p class="py-6 text-center text-sm text-zinc-500">Cargando carpetas del personal...</p>';
    }

    const res = await Solicitud.get('/api/archivos/raices', {
      claveCancelacion: 'explorador-todos',
    });
    if (res.aborted) return;

    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron consultar las carpetas.');
      return;
    }

    const carpetas = Array.isArray(res.data.data?.carpetas) ? res.data.data.carpetas : [];
    if (carpetas.length === 0) {
      if (contArbol) {
        contArbol.innerHTML =
          '<p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-zinc-500">No hay trabajadores registrados.</p>';
      }
      return;
    }

    if (contArbol) {
      contArbol.innerHTML = carpetas
        .map((r) => {
          const badgeDocs = crearBadge(`${r.total_documentos ?? 0} archivos`, Number(r.total_documentos) > 0 ? 'marca' : 'neutro');
          return `
            <details data-empleado-id="${Number(r.empleado_id)}" class="rounded-2xl border border-slate-200 bg-white">
              <summary class="flex items-center justify-between gap-3 px-4 py-3 cursor-pointer hover:bg-slate-50 select-none">
                <div class="flex items-center gap-3 min-w-0">
                  <i data-lucide="folder" class="h-5 w-5 text-marca-600 shrink-0" aria-hidden="true"></i>
                  <div class="min-w-0">
                    <span class="block text-sm font-semibold text-zinc-900 truncate">${escaparHtml(r.nombre_completo)}</span>
                    <span class="block text-xs text-zinc-500">${escaparHtml(r.cedula)}</span>
                  </div>
                </div>
                <div class="shrink-0">${badgeDocs}</div>
              </summary>
              <div class="contenido-raiz px-4 pb-4 space-y-2">
                <p class="text-xs text-zinc-500">Cargando subcarpetas...</p>
              </div>
            </details>
          `;
        })
        .join('');

      window.lucide?.createIcons();
    }
  };

  selectEmpleado?.addEventListener('change', (e) => {
    cargarEmpleado(e.target.value);
  });

  btnTodos?.addEventListener('click', () => {
    cargarModoTodos();
  });

  contArbol?.addEventListener(
    'toggle',
    async (evento) => {
      const detalle = evento.target;
      if (!(detalle instanceof HTMLDetailsElement) || !detalle.dataset.empleadoId || !detalle.open) return;
      if (detalle.dataset.cargado === '1') return;

      const empleadoId = Number(detalle.dataset.empleadoId);
      const contenedorHijo = detalle.querySelector('.contenido-raiz');
      if (!empleadoId || !contenedorHijo) return;

      if (cacheArboles.has(empleadoId)) {
        detalle.dataset.cargado = '1';
        renderArbol(cacheArboles.get(empleadoId), contenedorHijo);
        return;
      }

      const res = await Solicitud.get(`/api/archivos/empleado/${empleadoId}`);
      if (!res.ok || !res.data?.ok || !res.data?.data) {
        contenedorHijo.innerHTML = '<p class="text-xs text-red-600">No se pudieron cargar las subcarpetas.</p>';
        return;
      }

      const arbol = res.data.data.arbol || [];
      cacheArboles.set(empleadoId, arbol);
      detalle.dataset.cargado = '1';
      renderArbol(arbol, contenedorHijo);
    },
    true
  );

  contArbol?.addEventListener('click', async (evento) => {
    const boton = evento.target.closest('button[data-accion]');
    if (!boton || boton.disabled) return;

    const accion = boton.dataset.accion;
    const id = String(boton.dataset.id || '');
    if (!/^\d+$/.test(id)) return;

    if (accion === 'ver') {
      window.open(`/documentos/${id}`, '_blank', 'noopener');
      return;
    }

    if (accion === 'descargar') {
      if (descargaNombreEl) {
        descargaNombreEl.textContent = nombresArchivos.get(Number(id)) || `Documento #${id}`;
      }
      const confirmado = await solicitarConfirmacionDescarga();
      if (!confirmado) return;

      const enlace = document.createElement('a');
      enlace.href = `/documentos/${id}?descargar=1`;
      enlace.download = '';
      document.body.appendChild(enlace);
      enlace.click();
      enlace.remove();
    }
  });
});

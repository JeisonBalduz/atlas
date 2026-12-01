import { Solicitud } from '/js/class/Solicitud.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBotonAccion } from '/js/components/botones/crearBotonAccion.js';
import { crearGrupoBotones } from '/js/components/botones/crearGrupoBotones.js';
import { crearConfirmadorDialogo } from '/js/components/modal/confirmarAccion.js';
import { clonarEstadoCargando, clonarEstadoError, clonarEstadoVacio } from '/js/components/modal/estadosModal.js';
import { pintarPerfilTrabajador } from '/js/components/perfil/pintarPerfilTrabajador.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import {
  escaparHtml,
  renderAvatarCircular,
} from '/js/utils/html.js';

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

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const selectEmpleado = document.getElementById('explorador_empleado_id');
  const btnTodos = document.getElementById('btn-explorador-todos');
  const tarjetaPerfil = document.getElementById('perfil-tarjeta-trabajador');
  const tituloCarpetas = document.getElementById('titulo-carpetas');
  const contArbol = document.getElementById('arbol-carpetas');

  const confirmarDescarga = crearConfirmadorDialogo('#modal-confirmar-descarga');

  const cachePerfiles = new Map();
  const cacheArboles = new Map();
  const nombresArchivos = new Map();

  const pintarPerfil = (perfil) => {
    pintarPerfilTrabajador(perfil, { prefijo: 'perfil', tarjeta: tarjetaPerfil });
  };

  const construirHtmlNodos = (nodos) =>
    nodos
      .map((nodo) => {
        if (nodo.tipo === 'carpeta') {
          const hijosHtml = construirHtmlNodos(nodo.hijos || []);
          return `
            <details class="rounded-xl border border-slate-200 bg-slate-50">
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
                  <span class="text-sm font-medium text-zinc-900 wrap-break-word">${escaparHtml(nombreSeguro)}</span>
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
      contenedor.replaceChildren(
        clonarEstadoVacio({
          icono: 'folder-open',
          titulo: 'Este trabajador aún no tiene documentos cargados.',
        })
      );
      window.lucide?.createIcons({ root: contenedor });
      return;
    }

    contenedor.innerHTML = construirHtmlNodos(nodos);
    window.lucide?.createIcons({ root: contenedor });
  };

  const cargarEmpleado = async (empleadoId) => {
    if (!empleadoId) {
      tarjetaPerfil?.classList.add('hidden');
      if (tituloCarpetas) tituloCarpetas.textContent = 'Carpetas';
      if (contArbol) {
        contArbol.replaceChildren(
          clonarEstadoVacio({
            icono: 'folder-search',
            titulo: 'Selecciona un trabajador o pulsa Todos para explorar las carpetas.',
          })
        );
        window.lucide?.createIcons({ root: contArbol });
      }
      return;
    }

    const empIdNum = Number(empleadoId);
    if (cachePerfiles.has(empIdNum) && cacheArboles.has(empIdNum)) {
      const perfilCacheado = cachePerfiles.get(empIdNum);
      pintarPerfil(perfilCacheado);
      if (tituloCarpetas) {
        tituloCarpetas.textContent = `Carpetas de ${perfilCacheado?.nombre_completo || 'trabajador'}`;
      }
      renderArbol(cacheArboles.get(empIdNum) || [], contArbol);
      return;
    }

    if (contArbol) {
      contArbol.replaceChildren(clonarEstadoCargando('Cargando expediente documental...'));
      window.lucide?.createIcons({ root: contArbol });
    }

    const res = await Solicitud.get(`/api/archivos/empleado/${empleadoId}`, {
      claveCancelacion: 'explorador-emp',
      cacheTtlMs: 30000,
    });
    if (res.aborted) return;

    if (!res.ok || !res.data?.ok || !res.data?.data) {
      if (contArbol) {
        contArbol.replaceChildren(
          clonarEstadoError({
            mensaje: res.message || 'No se pudo consultar el expediente del trabajador.',
          })
        );
        window.lucide?.createIcons({ root: contArbol });
      }
      mostrarToast('error', res.message || 'No se pudo consultar el expediente del trabajador.');
      return;
    }

    const { perfil, arbol } = res.data.data;
    cachePerfiles.set(empIdNum, perfil);
    cacheArboles.set(empIdNum, arbol || []);
    pintarPerfil(perfil);
    if (tituloCarpetas) {
      tituloCarpetas.textContent = `Carpetas de ${perfil?.nombre_completo || 'trabajador'}`;
    }
    renderArbol(arbol || [], contArbol);
  };

  const cargarModoTodos = async (forzarRecarga = false) => {
    tarjetaPerfil?.classList.add('hidden');
    if (tituloCarpetas) tituloCarpetas.textContent = 'Todos los trabajadores';
    if (forzarRecarga) {
      Solicitud.invalidarCache('/api/archivos/raices');
    }
    if (contArbol) {
      contArbol.replaceChildren(clonarEstadoCargando('Cargando carpetas del personal...'));
      window.lucide?.createIcons({ root: contArbol });
    }

    const res = await Solicitud.get('/api/archivos/raices', {
      claveCancelacion: 'explorador-todos',
      cacheTtlMs: forzarRecarga ? 0 : 30000,
    });
    if (res.aborted) return;

    if (!res.ok || !res.data?.ok) {
      if (contArbol) {
        contArbol.replaceChildren(
          clonarEstadoError({
            mensaje: res.message || 'No se pudieron consultar las carpetas.',
          })
        );
        window.lucide?.createIcons({ root: contArbol });
      }
      mostrarToast('error', res.message || 'No se pudieron consultar las carpetas.');
      return;
    }

    const carpetas = Array.isArray(res.data.data?.carpetas) ? res.data.data.carpetas : [];
    if (carpetas.length === 0) {
      if (contArbol) {
        contArbol.replaceChildren(
          clonarEstadoVacio({
            icono: 'users',
            titulo: 'No hay trabajadores registrados.',
          })
        );
        window.lucide?.createIcons({ root: contArbol });
      }
      return;
    }

    if (contArbol) {
      contArbol.innerHTML = carpetas
        .map((raizEmpleado) => {
          const badgeDocs = crearBadge(`${raizEmpleado.total_documentos ?? 0} archivos`, Number(raizEmpleado.total_documentos) > 0 ? 'marca' : 'neutro');
          const avatarHtml = renderAvatarCircular({
            src: raizEmpleado.foto_url,
            nombre: raizEmpleado.nombre_completo,
          });
          return `
            <details data-empleado-id="${Number(raizEmpleado.empleado_id)}" class="rounded-2xl border border-slate-200 bg-white">
              <summary class="flex items-center justify-between gap-3 px-4 py-3 cursor-pointer hover:bg-slate-50 select-none">
                <div class="flex items-center gap-3 min-w-0">
                  ${avatarHtml}
                  <i data-lucide="folder" class="h-5 w-5 text-marca-600 shrink-0" aria-hidden="true"></i>
                  <div class="min-w-0">
                    <span class="block text-sm font-semibold text-zinc-900 truncate">${escaparHtml(raizEmpleado.nombre_completo)}</span>
                    <span class="block text-xs text-zinc-500">${escaparHtml(raizEmpleado.cedula)}</span>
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

  selectEmpleado?.addEventListener('change', (evento) => {
    cargarEmpleado(evento.target.value);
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
      const confirmado = await confirmarDescarga({
        submensaje: nombresArchivos.get(Number(id)) || `Documento #${id}`,
      });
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

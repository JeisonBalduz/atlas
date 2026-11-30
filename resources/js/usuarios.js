import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import {
  crearAlertaConfirmacion,
  limpiarAlertaFormulario,
  notificarErrorFormulario,
  notificarExitoFormulario,
} from '/js/components/alerta/alerta.js';
import { Modal } from '/js/components/modal/Modal.js';
import {
  crearMarkupSelectPersonalizado,
  inicializarSelectsPersonalizados,
} from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { columnasTablaUsuarios } from '/js/templates/tabla_usuarios.js';

const leerJsonDataset = (nodo, clave, fallback) => {
  if (!nodo?.dataset?.[clave]) return fallback;
  try {
    return JSON.parse(nodo.dataset[clave]) || fallback;
  } catch {
    return fallback;
  }
};

const leerMapaSelect = (selectEl) => {
  const mapa = {};
  if (!selectEl) return mapa;
  Array.from(selectEl.options).forEach((opt) => {
    if (opt.value) {
      mapa[String(opt.value)] = String(opt.textContent || opt.value).trim();
    }
  });
  return mapa;
};

const renderFormularioEditarUsuario = (usuario, rolesMapa) => `
  <form id="form-editar-usuario" class="space-y-4" novalidate>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label for="edit-usr-nombre" class="block text-sm font-medium text-zinc-900 mb-1.5">Nombre de usuario *</label>
        <input id="edit-usr-nombre" name="nombre_usuario" type="text" maxlength="30" value="${usuario.nombre_usuario || ''}" required class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white" />
      </div>
      <div>
        ${crearMarkupSelectPersonalizado({
          id: 'edit-usr-rol',
          nombre: 'rol_id',
          etiqueta: 'Rol asignado *',
          opciones: rolesMapa,
          valorSeleccionado: String(usuario.rol_id || ''),
          requerido: true,
        })}
      </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label for="edit-usr-clave" class="block text-sm font-medium text-zinc-900 mb-1.5">Nueva contraseña (opcional)</label>
        <input id="edit-usr-clave" name="contrasena" type="password" placeholder="Dejar vacío para mantener" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white" />
      </div>
      <div>
        <label for="edit-usr-pin" class="block text-sm font-medium text-zinc-900 mb-1.5">PIN (opcional)</label>
        <input id="edit-usr-pin" name="pin" type="number" placeholder="Ej: 1234" class="w-full rounded-lg border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white" />
      </div>
    </div>
    <label class="flex items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 cursor-pointer">
      <div>
        <span class="block text-sm font-medium text-zinc-900">Restablecer permisos base del rol</span>
        <span class="block text-xs text-zinc-500">Sincroniza los permisos de este usuario con la plantilla de su rol.</span>
      </div>
      <input type="checkbox" name="heredar_permisos_rol" class="h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500" />
    </label>
  </form>
`;

const renderGruposPermisos = (catalogo, idsActivos, soloPermitidos = false) => {
  const setActivos = new Set((idsActivos || []).map(Number));

  const bloques = (catalogo || [])
    .map((grupo) => {
      const items = soloPermitidos
        ? (grupo.permisos || []).filter((p) => setActivos.has(Number(p.id)))
        : grupo.permisos || [];

      if (items.length === 0) return '';

      const checks = items
        .map((p) => {
          const marcado = setActivos.has(Number(p.id)) ? 'checked' : '';
          return `
            <label class="flex items-start gap-2.5 rounded-lg border border-slate-200 bg-white p-2.5 text-xs hover:bg-slate-50 cursor-pointer">
              <input type="checkbox" name="permiso_ids[]" value="${p.id}" ${marcado} class="mt-0.5 h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500" />
              <span class="min-w-0">
                <strong class="block text-zinc-900">${p.codigo}</strong>
                <span class="block text-zinc-500">${p.descripcion}</span>
              </span>
            </label>
          `;
        })
        .join('');

      return `
        <section class="rounded-2xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2.5">
          <h4 class="text-xs font-bold uppercase tracking-wider text-zinc-600">Módulo: ${grupo.modulo}</h4>
          <div class="grid grid-cols-1 gap-2">${checks}</div>
        </section>
      `;
    })
    .filter(Boolean)
    .join('');

  return bloques;
};

const renderMatrizPermisosModal = (catalogo, idsActivos) => {
  const bloques = renderGruposPermisos(catalogo, idsActivos, false);

  return `
    <form id="form-permisos-usuario" class="space-y-3 max-h-[60vh] overflow-y-auto pr-1" novalidate>
      <div class="flex items-center justify-between gap-2 pb-1">
        <span class="text-xs font-medium text-zinc-500">Marca o desmarca los permisos específicos de esta cuenta.</span>
        <div class="flex items-center gap-2">
          <button type="button" data-marcar-todos="1" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 hover:bg-slate-100 cursor-pointer">Marcar todos</button>
          <button type="button" data-marcar-todos="0" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 hover:bg-slate-100 cursor-pointer">Ninguno</button>
        </div>
      </div>
      ${bloques}
    </form>
  `;
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const formCrear = document.getElementById('form-crear-usuario');
  const selectCrearRol = document.getElementById('crear_rol_id');
  const contenedorPermisosCrear = document.getElementById('contenedor-permisos-usuario');
  const catalogoPermisos = leerJsonDataset(formCrear, 'catalogoPermisos', []);
  const rolesMapa = leerMapaSelect(selectCrearRol);

  const inputBuscar = document.getElementById('buscar-usuarios');
  const botonesFiltro = document.querySelectorAll('.btn-filtro-usuario');

  const modalCrear = new Modal('#modal-crear-usuario');
  const modalGestion = new Modal('#modal-gestion-usuario');
  const modalEstatus = new Modal('#modal-estatus-usuario');

  const dialogConfirmarCrear = document.getElementById('modal-confirmar-crear-usuario');
  const btnCancelarConfirmarCrear = document.getElementById('btn-cancelar-crear-usuario');
  const btnAceptarConfirmarCrear = document.getElementById('btn-aceptar-crear-usuario');

  let filtroEstadoActual = 'todos';
  let permisosPorRol = new Map();
  let resolverConfirmacionCrear = null;

  const solicitarConfirmacionCrearUsuario = () => {
    if (!dialogConfirmarCrear) return Promise.resolve(true);
    if (resolverConfirmacionCrear || dialogConfirmarCrear.open) {
      return Promise.resolve(false);
    }

    return new Promise((resolve) => {
      resolverConfirmacionCrear = resolve;
      dialogConfirmarCrear.returnValue = '';
      dialogConfirmarCrear.showModal();
    });
  };

  dialogConfirmarCrear?.addEventListener('close', () => {
    const aceptado = dialogConfirmarCrear.returnValue === 'aceptar';
    dialogConfirmarCrear.returnValue = '';
    if (typeof resolverConfirmacionCrear === 'function') {
      const resolver = resolverConfirmacionCrear;
      resolverConfirmacionCrear = null;
      resolver(aceptado);
    }
  });

  if (dialogConfirmarCrear && !('closedBy' in HTMLDialogElement.prototype)) {
    dialogConfirmarCrear.addEventListener('click', (evento) => {
      if (evento.target !== dialogConfirmarCrear) return;
      const rect = dialogConfirmarCrear.getBoundingClientRect();
      const dentro =
        rect.top <= evento.clientY &&
        evento.clientY <= rect.top + rect.height &&
        rect.left <= evento.clientX &&
        evento.clientX <= rect.left + rect.width;
      if (!dentro) dialogConfirmarCrear.close('cancelar');
    });
  }

  btnCancelarConfirmarCrear?.addEventListener('click', () => {
    dialogConfirmarCrear?.close('cancelar');
  });

  btnAceptarConfirmarCrear?.addEventListener('click', () => {
    dialogConfirmarCrear?.close('aceptar');
  });

  const actualizarResumenCards = (resumen) => {
    if (!resumen) return;
    const totEl = document.getElementById('resumen-usuarios-totales');
    const desEl = document.getElementById('resumen-usuarios-desactivados');

    if (totEl) totEl.textContent = String(resumen.total_usuarios ?? 0);
    if (desEl) desEl.textContent = String(resumen.inactivos ?? 0);
  };

  const aplicarFiltroEstado = () => {
    const instancia = tabla.obtenerInstancia();
    if (!instancia) return;
    const patron = filtroEstadoActual === 'todos' ? '' : `^${filtroEstadoActual}$`;
    instancia.column(4).search(patron, true, false).draw();
  };

  const asegurarPermisosPorRol = async () => {
    if (permisosPorRol.size > 0) return;
    const res = await Solicitud.get('/api/roles');
    if (!res.ok || !res.data?.ok || !Array.isArray(res.data.data)) return;

    const nuevoMapa = new Map();
    res.data.data.forEach((rol) => {
      nuevoMapa.set(Number(rol.rol_id), new Set((rol.permiso_ids || []).map(Number)));
    });
    permisosPorRol = nuevoMapa;
  };

  const pintarPermisosDelRolEnCrear = async (rolId) => {
    if (!contenedorPermisosCrear) return;
    const id = Number(rolId || 0);
    if (!id) {
      contenedorPermisosCrear.innerHTML =
        '<p class="col-span-full rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-zinc-500">Selecciona un rol para desplegar sus permisos.</p>';
      return;
    }

    contenedorPermisosCrear.innerHTML =
      '<p class="col-span-full py-6 text-center text-sm text-zinc-500">Cargando permisos del rol...</p>';

    await asegurarPermisosPorRol();
    const idsRol = Array.from(permisosPorRol.get(id) || []);

    if (idsRol.length === 0) {
      contenedorPermisosCrear.innerHTML =
        '<p class="col-span-full rounded-xl border border-dashed border-yellow-200 bg-yellow-50 px-4 py-6 text-center text-sm text-yellow-900">Este rol no tiene permisos asignados todavía.</p>';
      return;
    }

    contenedorPermisosCrear.innerHTML = renderGruposPermisos(catalogoPermisos, idsRol, true);
  };

  const abrirModalPermisosUsuario = async (usuario) => {
    modalGestion.abrir({
      titulo: `Permisos asignados · @${usuario.nombre_usuario}`,
      subtitulo: `${usuario.nombre_completo} · Rol ${usuario.rol}`,
      contenidoHtml: '<p class="py-8 text-center text-sm text-zinc-500">Consultando permisos asignados...</p>',
      mostrarConfirmar: false,
    });

    const res = await Solicitud.get(`/api/usuarios/${usuario.usuario_id}/permisos`);
    if (!res.ok || !res.data?.ok) {
      modalGestion.establecerContenido('<p class="py-6 text-center text-sm text-red-600">No se pudieron cargar los permisos del usuario.</p>');
      return;
    }

    const idsActivos = res.data.data?.permiso_ids || [];

    modalGestion.abrir({
      titulo: `Permisos asignados · @${usuario.nombre_usuario}`,
      subtitulo: `${usuario.nombre_completo} · Rol ${usuario.rol} (${idsActivos.length} permisos actuales)`,
      contenidoHtml: renderMatrizPermisosModal(catalogoPermisos, idsActivos),
      mostrarConfirmar: true,
      textoConfirmar: 'Guardar permisos',
      varianteConfirmar: 'marca',
      alConfirmar: async (dlg) => {
        const form = dlg.querySelector('#form-permisos-usuario');
        const seleccionados = Array.from(form?.querySelectorAll('input[name="permiso_ids[]"]:checked') || []).map((c) =>
          Number(c.value)
        );

        const resSave = await Solicitud.put(`/api/usuarios/${usuario.usuario_id}/permisos`, {
          permiso_ids: seleccionados,
        });

        if (!resSave.ok || !resSave.data?.ok) {
          notificarErrorFormulario(form, resSave.message || 'No se pudieron actualizar los permisos.');
          return false;
        }

        notificarExitoFormulario(form, resSave.data.message || 'Permisos actualizados correctamente.');
        await cargarUsuarios();
        return true;
      },
    });

    modalGestion.dialogo?.querySelector('#form-permisos-usuario')?.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-marcar-todos]');
      if (!btn) return;
      const marcar = btn.dataset.marcarTodos === '1';
      modalGestion.dialogo
        ?.querySelectorAll('#form-permisos-usuario input[name="permiso_ids[]"]')
        .forEach((chk) => (chk.checked = marcar));
    });
  };

  const abrirModalEditarUsuario = (usuario) => {
    modalGestion.abrir({
      titulo: `Editar cuenta · @${usuario.nombre_usuario}`,
      subtitulo: usuario.nombre_completo || '',
      contenidoHtml: renderFormularioEditarUsuario(usuario, rolesMapa),
      mostrarConfirmar: true,
      textoConfirmar: 'Actualizar cuenta',
      varianteConfirmar: 'marca',
      alConfirmar: async (dlg) => {
        const form = dlg.querySelector('#form-editar-usuario');
        const nombre = form?.elements?.nombre_usuario?.value?.trim() || '';
        const rolId = Number(form?.elements?.rol_id?.value || 0);
        const clave = form?.elements?.contrasena?.value || '';
        const pin = form?.elements?.pin?.value?.trim() || '';
        const heredar = Boolean(form?.elements?.heredar_permisos_rol?.checked);

        if (!nombre || !rolId) {
          notificarErrorFormulario(form, 'El nombre de usuario y el rol son obligatorios.');
          return false;
        }

        const res = await Solicitud.put(`/api/usuarios/${usuario.usuario_id}`, {
          nombre_usuario: nombre,
          rol_id: rolId,
          contrasena: clave || null,
          pin: pin || null,
          heredar_permisos_rol: heredar,
        });

        if (!res.ok || !res.data?.ok) {
          notificarErrorFormulario(form, res.message || 'No se pudo actualizar el usuario.');
          return false;
        }

        notificarExitoFormulario(form, res.data.message || 'Usuario actualizado correctamente.');
        await cargarUsuarios();
        return true;
      },
    });
  };

  const confirmarCambioEstatus = (usuario, activar) => {
    modalEstatus.abrir({
      titulo: activar ? 'Activar cuenta de usuario' : 'Desactivar cuenta de usuario',
      subtitulo: `@${usuario.nombre_usuario} · ${usuario.nombre_completo}`,
      contenidoHtml: crearAlertaConfirmacion({
        variante: activar ? 'green' : 'red',
        icono: activar ? 'user-check' : 'user-x',
        mensajeHtml: activar
          ? `¿Confirmas reactivar la cuenta <strong>@${usuario.nombre_usuario}</strong>? El trabajador volverá a tener acceso al sistema.`
          : `¿Deseas desactivar la cuenta <strong>@${usuario.nombre_usuario}</strong>? Su estatus cambiará a Desactivado y no podrá iniciar sesión.`,
      }),
      textoConfirmar: activar ? 'Activar usuario' : 'Desactivar usuario',
      varianteConfirmar: activar ? 'green' : 'red',
      alConfirmar: async () => {
        const res = await Solicitud.post(`/api/usuarios/${usuario.usuario_id}/estatus`, {
          estatus: activar ? 1 : 0,
        });

        if (!res.ok || !res.data?.ok) {
          mostrarToast('error', res.message || 'No se pudo actualizar el estatus del usuario.');
          return false;
        }

        mostrarToast('success', res.data.message || 'Estatus actualizado correctamente.');
        await cargarUsuarios();
        return true;
      },
    });
  };

  const tabla = new GestorDataTable('#tabla-usuarios', {
    datos: [],
    ordenInicial: [[2, 'asc']],
    columnas: columnasTablaUsuarios(),
    alAccionar: (accion, registro) => {
      if (accion === 'permisos') return abrirModalPermisosUsuario(registro);
      if (accion === 'editar') return abrirModalEditarUsuario(registro);
      if (accion === 'activar') return confirmarCambioEstatus(registro, true);
      if (accion === 'desactivar') return confirmarCambioEstatus(registro, false);
    },
  });

  const cargarUsuarios = async () => {
    const res = await Solicitud.get('/api/usuarios');
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron consultar los usuarios.');
      return;
    }

    const lista = Array.isArray(res.data.data) ? res.data.data : [];
    actualizarResumenCards(res.data.resumen);
    tabla.actualizarDatos(lista);
    aplicarFiltroEstado();
  };

  inputBuscar?.addEventListener('input', (e) => {
    tabla.obtenerInstancia()?.search(e.target.value || '').draw();
  });

  botonesFiltro.forEach((boton) => {
    boton.addEventListener('click', () => {
      filtroEstadoActual = boton.dataset.filtroEstado || 'todos';
      botonesFiltro.forEach((btn) => {
        const activo = btn === boton;
        btn.classList.toggle('bg-marca', activo);
        btn.classList.toggle('text-white', activo);
        btn.classList.toggle('text-zinc-500', !activo);
      });
      aplicarFiltroEstado();
    });
  });

  const manejarCrearUsuario = async () => {
    const empleadoId = Number(document.getElementById('crear_empleado_id')?.value || 0);
    const nombreUsuario = document.getElementById('crear_nombre_usuario')?.value?.trim() || '';
    const contrasena = document.getElementById('crear_contrasena')?.value || '';
    const rolId = Number(document.getElementById('crear_rol_id')?.value || 0);
    const permisoIds = Array.from(
      contenedorPermisosCrear?.querySelectorAll('input[name="permiso_ids[]"]:checked') || []
    ).map((chk) => Number(chk.value));

    if (!empleadoId || !nombreUsuario || !contrasena || !rolId) {
      notificarErrorFormulario(formCrear, 'Completa el empleado titular, nombre de usuario, contraseña y rol.');
      return false;
    }

    if (nombreUsuario.length < 3 || nombreUsuario.length > 30) {
      notificarErrorFormulario(formCrear, 'El nombre de usuario debe tener entre 3 y 30 caracteres.');
      return false;
    }

    if (contrasena.length < 6) {
      notificarErrorFormulario(formCrear, 'La contraseña debe contener al menos 6 caracteres.');
      return false;
    }

    if (permisoIds.length === 0) {
      notificarErrorFormulario(formCrear, 'Debes mantener al menos un permiso habilitado para el usuario.');
      return false;
    }

    const confirmado = await solicitarConfirmacionCrearUsuario();
    if (!confirmado) return false;

    const res = await Solicitud.post('/api/usuarios', {
      empleado_id: empleadoId,
      nombre_usuario: nombreUsuario,
      contrasena,
      rol_id: rolId,
      permiso_ids: permisoIds,
    });

    if (!res.ok || !res.data?.ok) {
      notificarErrorFormulario(formCrear, res.message || 'No se pudo crear el usuario.');
      return false;
    }

    notificarExitoFormulario(formCrear, res.data.message || 'Usuario creado correctamente.');
    formCrear?.reset();
    limpiarAlertaFormulario(formCrear);
    await cargarUsuarios();
    return true;
  };

  document.getElementById('btn-crear-usuario')?.addEventListener('click', () => {
    formCrear?.reset();
    limpiarAlertaFormulario(formCrear);
    pintarPermisosDelRolEnCrear(0);
    asegurarPermisosPorRol();
    modalCrear.abrir({
      mostrarConfirmar: true,
      textoConfirmar: 'Crear usuario',
      varianteConfirmar: 'marca',
      alConfirmar: manejarCrearUsuario,
    });
  });

  selectCrearRol?.addEventListener('change', (e) => {
    pintarPermisosDelRolEnCrear(e.target.value);
  });

  formCrear?.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-marcar-permisos]');
    if (!btn) return;
    const marcar = btn.dataset.marcarPermisos === '1';
    contenedorPermisosCrear
      ?.querySelectorAll('input[name="permiso_ids[]"]')
      .forEach((chk) => (chk.checked = marcar));
  });

  cargarUsuarios();
});

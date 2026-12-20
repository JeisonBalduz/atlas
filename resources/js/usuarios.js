import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import {
  crearAlertaConfirmacion,
  limpiarAlertaFormulario,
  notificarErrorFormulario,
  notificarExitoFormulario,
} from '/js/components/alerta/alerta.js';
import { crearConfirmadorDialogo } from '/js/components/modal/confirmarAccion.js';
import {
  clonarEstadoCargando,
  clonarEstadoError,
  clonarEstadoVacio,
} from '/js/components/modal/estadosModal.js';
import { Modal } from '/js/components/modal/Modal.js';
import {
  crearMarkupSelectPersonalizado,
  inicializarSelectsPersonalizados,
} from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { columnasTablaUsuarios } from '/js/templates/tabla_usuarios.js';
import { leerJsonDataset } from '/js/utils/domHelpers.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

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

// Clona <template id="tpl-form-editar-usuario"> y puebla sus campos de manera segura en DOM.
const construirNodoEditarUsuario = (usuario, rolesMapa) => {
  const tpl = document.getElementById('tpl-form-editar-usuario');
  const frag = tpl.content.cloneNode(true);
  const inputNombre = frag.querySelector('#edit-usr-nombre');
  const slotRol = frag.querySelector('[data-slot-rol]');

  if (inputNombre) inputNombre.value = usuario.nombre_usuario || '';
  if (slotRol) {
    slotRol.innerHTML = crearMarkupSelectPersonalizado({
      id: 'edit-usr-rol',
      nombre: 'rol_id',
      etiqueta: 'Rol asignado *',
      opciones: rolesMapa,
      valorSeleccionado: String(usuario.rol_id || ''),
      requerido: true,
    });
  }

  return frag;
};

const renderGruposPermisos = (catalogo, idsActivos, soloPermitidos = false) => {
  const setActivos = new Set((idsActivos || []).map(Number));
  const plantillaGrupo = document.getElementById('tpl-grupo-permisos');
  const plantillaItem = document.getElementById('tpl-item-permiso');

  if (plantillaGrupo instanceof HTMLTemplateElement && plantillaItem instanceof HTMLTemplateElement) {
    const contenedor = document.createElement('div');
    contenedor.className = 'space-y-3';

    (catalogo || []).forEach((grupo) => {
      const items = soloPermitidos
        ? (grupo.permisos || []).filter((permisoItem) => setActivos.has(Number(permisoItem.id)))
        : grupo.permisos || [];
      if (items.length === 0) return;

      const fragGrupo = plantillaGrupo.content.cloneNode(true);
      const nodoTitulo = fragGrupo.querySelector('[data-grupo-titulo]');
      const nodoChecks = fragGrupo.querySelector('[data-grupo-checks]');
      if (nodoTitulo) nodoTitulo.textContent = `Módulo: ${grupo.modulo || ''}`;

      items.forEach((permisoItem) => {
        const fragItem = plantillaItem.content.cloneNode(true);
        const checkbox = fragItem.querySelector('input[type="checkbox"]');
        const nodoCodigo = fragItem.querySelector('[data-permiso-codigo]');
        const nodoDescripcion = fragItem.querySelector('[data-permiso-descripcion]');

        if (checkbox) {
          checkbox.value = String(permisoItem.id);
          if (setActivos.has(Number(permisoItem.id))) checkbox.setAttribute('checked', '');
        }
        if (nodoCodigo) nodoCodigo.textContent = permisoItem.codigo || '';
        if (nodoDescripcion) nodoDescripcion.textContent = permisoItem.descripcion || '';
        nodoChecks?.appendChild(fragItem);
      });

      contenedor.appendChild(fragGrupo);
    });

    return contenedor.innerHTML;
  }

  return '';
};

const renderMatrizPermisosModal = (catalogo, idsActivos) => {
  const plantillaForm = document.getElementById('tpl-form-permisos-usuario');
  const bloques = renderGruposPermisos(catalogo, idsActivos, false);
  if (plantillaForm instanceof HTMLTemplateElement) {
    const fragmento = plantillaForm.content.cloneNode(true);
    const slotGrupos = fragmento.querySelector('[data-slot-grupos-permisos]');
    if (slotGrupos) slotGrupos.innerHTML = bloques;
    return fragmento;
  }
  return '';
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const formCrear = document.getElementById('form-crear-usuario');
  const selectCrearRol = document.getElementById('crear_rol_id');
  const contenedorPermisosCrear = document.getElementById('contenedor-permisos-usuario');
  const catalogoPermisos = leerJsonDataset(formCrear, 'catalogoPermisos', []);
  const rolesMapa = leerMapaSelect(selectCrearRol);

  const botonesFiltro = document.querySelectorAll('.btn-filtro-usuario');

  const modalCrear = new Modal('#modal-crear-usuario');
  const modalGestion = new Modal('#modal-gestion-usuario');
  const modalEstatus = new Modal('#modal-estatus-usuario');

  const confirmarCrearUsuario = crearConfirmadorDialogo('#modal-confirmar-crear-usuario');

  let filtroEstadoActual = 'todos';
  let permisosPorRol = new Map();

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

  let promesaPermisosPorRol = null;
  const asegurarPermisosPorRol = async (forzar = false) => {
    if (!forzar && permisosPorRol.size > 0) return true;
    if (promesaPermisosPorRol) return promesaPermisosPorRol;

    promesaPermisosPorRol = (async () => {
      const res = await Solicitud.get('/api/roles', {
        cacheTtlMs: forzar ? 0 : 60000,
      });
      if (!res.ok || !res.data?.ok || !Array.isArray(res.data.data)) {
        return false;
      }

      const nuevoMapa = new Map();
      res.data.data.forEach((rol) => {
        nuevoMapa.set(Number(rol.rol_id), new Set((rol.permiso_ids || []).map(Number)));
      });
      permisosPorRol = nuevoMapa;
      return true;
    })().finally(() => {
      promesaPermisosPorRol = null;
    });

    return promesaPermisosPorRol;
  };

  const actualizarBotonesMarcarPermisos = (habilitados) => {
    formCrear?.querySelectorAll('[data-marcar-permisos]').forEach((boton) => {
      boton.disabled = !habilitados;
      boton.classList.toggle('opacity-50', !habilitados);
      boton.classList.toggle('cursor-not-allowed', !habilitados);
      boton.classList.toggle('cursor-pointer', habilitados);
    });
  };

  const pintarPermisosDelRolEnCrear = async (rolId) => {
    if (!contenedorPermisosCrear) return;
    const id = Number(rolId || 0);
    if (!id) {
      actualizarBotonesMarcarPermisos(false);
      contenedorPermisosCrear.replaceChildren(
        clonarEstadoVacio({
          icono: 'key-round',
          titulo: 'Selecciona un rol para desplegar sus permisos.',
        })
      );
      contenedorPermisosCrear.firstElementChild?.classList.add('col-span-full');
      window.lucide?.createIcons({ root: contenedorPermisosCrear });
      return;
    }

    actualizarBotonesMarcarPermisos(false);
    contenedorPermisosCrear.replaceChildren(clonarEstadoCargando('Cargando permisos del rol...'));
    contenedorPermisosCrear.firstElementChild?.classList.add('col-span-full');

    const okCarga = await asegurarPermisosPorRol();
    if (Number(selectCrearRol?.value || 0) !== id) return;

    if (!okCarga) {
      contenedorPermisosCrear.replaceChildren(
        clonarEstadoError({
          titulo: 'No se pudieron consultar los permisos del rol',
          mensaje: 'Intenta seleccionar nuevamente el rol o recargar la página.',
        })
      );
      contenedorPermisosCrear.firstElementChild?.classList.add('col-span-full');
      window.lucide?.createIcons({ root: contenedorPermisosCrear });
      return;
    }

    const idsRol = Array.from(permisosPorRol.get(id) || []);

    if (idsRol.length === 0) {
      contenedorPermisosCrear.replaceChildren(
        clonarEstadoVacio({
          icono: 'shield-alert',
          titulo: 'Este rol no tiene permisos asignados todavía.',
        })
      );
      contenedorPermisosCrear.firstElementChild?.classList.add('col-span-full');
      window.lucide?.createIcons({ root: contenedorPermisosCrear });
      return;
    }

    contenedorPermisosCrear.innerHTML = renderGruposPermisos(catalogoPermisos, idsRol, true);
    actualizarBotonesMarcarPermisos(true);
  };

  const abrirModalPermisosUsuario = async (usuario) => {
    modalGestion.abrir({
      titulo: `Permisos asignados · ${usuario.nombre_usuario}`,
      subtitulo: `${usuario.nombre_completo} · Rol ${usuario.rol}`,
      contenidoNodo: clonarEstadoCargando('Consultando permisos asignados...'),
      mostrarConfirmar: false,
    });

    const res = await Solicitud.get(`/api/usuarios/permisos/${usuario.usuario_id}`);
    if (!res.ok || !res.data?.ok) {
      modalGestion.establecerContenido(
        clonarEstadoError({ mensaje: 'No se pudieron cargar los permisos del usuario.' })
      );
      return;
    }

    const idsActivos = res.data.data?.permiso_ids || [];

    modalGestion.abrir({
      titulo: `Permisos asignados · ${usuario.nombre_usuario}`,
      subtitulo: `${usuario.nombre_completo} · Rol ${usuario.rol} · ${idsActivos.length} permisos actuales`,
      contenidoNodo: renderMatrizPermisosModal(catalogoPermisos, idsActivos),
      mostrarConfirmar: true,
      textoConfirmar: 'Guardar permisos',
      varianteConfirmar: 'green',
      alConfirmar: async (dlg) => {
        const form = dlg.querySelector('#form-permisos-usuario');
        const seleccionados = Array.from(form?.querySelectorAll('input[name="permiso_ids[]"]:checked') || []).map((casillaPermiso) =>
          Number(casillaPermiso.value)
        );

        const resSave = await Solicitud.put(`/api/usuarios/permisos/${usuario.usuario_id}`, {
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

    modalGestion.dialogo?.querySelector('#form-permisos-usuario')?.addEventListener('click', (evento) => {
      const btn = evento.target.closest('[data-marcar-todos]');
      if (!btn) return;
      const marcar = btn.dataset.marcarTodos === '1';
      modalGestion.dialogo
        ?.querySelectorAll('#form-permisos-usuario input[name="permiso_ids[]"]')
        .forEach((chk) => (chk.checked = marcar));
    });
  };

  const abrirModalEditarUsuario = (usuario) => {
    modalGestion.abrir({
      titulo: `Editar cuenta · ${usuario.nombre_usuario}`,
      subtitulo: usuario.nombre_completo || '',
      contenidoNodo: construirNodoEditarUsuario(usuario, rolesMapa),
      mostrarConfirmar: true,
      textoConfirmar: 'Actualizar cuenta',
      varianteConfirmar: 'green',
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
      subtitulo: `${usuario.nombre_usuario} · ${usuario.nombre_completo}`,
      contenidoHtml: crearAlertaConfirmacion({
        variante: activar ? 'green' : 'red',
        icono: activar ? 'user-check' : 'user-x',
        mensajeHtml: activar
          ? `¿Confirmas reactivar la cuenta <strong>${usuario.nombre_usuario}</strong>? El trabajador volverá a tener acceso al sistema.`
          : `¿Deseas desactivar la cuenta <strong>${usuario.nombre_usuario}</strong>? Su estatus cambiará a Desactivado y no podrá iniciar sesión.`,
      }),
      textoConfirmar: activar ? 'Activar usuario' : 'Desactivar usuario',
      varianteConfirmar: activar ? 'green' : 'red',
      alConfirmar: async () => {
        const res = await Solicitud.post(`/api/usuarios/estatus/${usuario.usuario_id}`, {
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
    alFiltrar: (filas) => {
      const inactivos = filas.filter((u) => Number(u.estatus ?? 1) === 0).length;
      animarValorMetrica('#resumen-usuarios-totales', filas.length);
      animarValorMetrica('#resumen-usuarios-desactivados', inactivos);
    },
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

  const actualizarPillsEstadoUsuario = (valorActivo) => {
    filtroEstadoActual = valorActivo;
    botonesFiltro.forEach((btn) => {
      const activo = (btn.dataset.filtroEstado || 'todos') === valorActivo;
      btn.classList.toggle('bg-marca', activo);
      btn.classList.toggle('text-white', activo);
      btn.classList.toggle('text-zinc-500', !activo);
    });
  };

  botonesFiltro.forEach((boton) => {
    boton.addEventListener('click', () => {
      const filtros = leerFiltros({ estadoUsuario: boton });
      actualizarPillsEstadoUsuario(filtros.estado_usuario || 'todos');
      aplicarFiltroEstado();
    });
  });

  vincularBotonRefrescarTabla({
    tabla,
    filtros: [],
    alLimpiar: () => actualizarPillsEstadoUsuario('todos'),
    recargar: cargarUsuarios,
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

    const confirmado = await confirmarCrearUsuario();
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
    asegurarPermisosPorRol(true);
    modalCrear.abrir({
      mostrarConfirmar: true,
      textoConfirmar: 'Crear usuario',
      varianteConfirmar: 'green',
      alConfirmar: manejarCrearUsuario,
    });
  });

  selectCrearRol?.addEventListener('change', (evento) => {
    pintarPermisosDelRolEnCrear(evento.target.value);
  });

  formCrear?.addEventListener('click', (evento) => {
    const btn = evento.target.closest('[data-marcar-permisos]');
    if (!btn || btn.disabled) return;
    const marcar = btn.dataset.marcarPermisos === '1';
    contenedorPermisosCrear
      ?.querySelectorAll('input[name="permiso_ids[]"]')
      .forEach((chk) => {
        chk.checked = marcar;
      });
  });

  cargarUsuarios();
});

import { Solicitud } from '/js/class/Solicitud.js';
import { InputValidador } from '/js/class/validator/InputValidador.js';
import { pintarPerfilTrabajador } from '/js/components/perfil/pintarPerfilTrabajador.js';
import {
  actualizarBadgesContadoresRecaudos,
  vincularGestorRecaudosDirectos,
} from '/js/components/recaudos/gestorRecaudosDirectos.js';
import { renderTarjetaRecaudo } from '/js/components/recaudos/renderTarjetaRecaudo.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();

  const selectEmpleado = document.getElementById('carga_archivos_empleado_id');
  const estadoVacio = document.getElementById('carga-archivos-estado-vacio');
  const estadoCargando = document.getElementById('carga-archivos-cargando');
  const cardPerfil = document.getElementById('carga-emp-card');
  const panelRecaudos = document.getElementById('panel-carga-recaudos');
  const contenedorRecaudos = document.getElementById('contenedor-recaudos-carga');

  const badgeObligatorios = document.getElementById('badge-contador-obligatorios');
  const textoObligatorios = document.getElementById('texto-contador-obligatorios');
  const textoTotales = document.getElementById('texto-contador-totales');
  const textoFaltantes = document.getElementById('texto-contador-faltantes');

  const botonesFiltro = document.querySelectorAll('.btn-filtro-recaudo');

  let empleadoIdActual = 0;
  let recaudosActuales = [];
  let filtroEstadoActual = 'todos';

  /**
   * Actualiza los estilos visuales de las píldoras de filtro (`todos` | `faltantes` | `cargados`).
   *
   * @param {'todos'|'faltantes'|'cargados'} valorActivo
   * @returns {void}
   */
  const actualizarPillsFiltro = (valorActivo) => {
    filtroEstadoActual = valorActivo;
    botonesFiltro.forEach((boton) => {
      const activo = (boton.dataset.filtroRecaudo || 'todos') === valorActivo;
      boton.classList.toggle('bg-marca', activo);
      boton.classList.toggle('text-white', activo);
      boton.classList.toggle('text-zinc-500', !activo);
    });
  };

  /**
   * Renderiza las tarjetas de recaudos filtradas según el estado elegido (`todos`, `faltantes`, `cargados`).
   *
   * @returns {void}
   */
  const renderizarRecaudos = () => {
    if (!contenedorRecaudos) return;

    const filtrados = recaudosActuales.filter((recaudoItem) => {
      if (filtroEstadoActual === 'cargados') return Boolean(recaudoItem.cargado);
      if (filtroEstadoActual === 'faltantes') return !recaudoItem.cargado;
      return true;
    });

    if (filtrados.length === 0) {
      contenedorRecaudos.innerHTML = `
        <p class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-zinc-500">
          No hay documentos en esta categoría para el trabajador seleccionado.
        </p>
      `;
      return;
    }

    contenedorRecaudos.innerHTML = filtrados
      .map((recaudoItem) =>
        renderTarjetaRecaudo(recaudoItem, {
          prefijoId: 'doc-carga',
          claseInput: 'atlas-doc-input-carga',
          esEdicion: true,
          mostrarBotonDirecto: true,
        })
      )
      .join('');

    InputValidador.archivo('.atlas-doc-input-carga', { tamanoMaximoMB: 5 });
    window.lucide?.createIcons({ root: contenedorRecaudos });
  };

  /**
   * Consulta el expediente digital y lista de recaudos cargados/faltantes de un trabajador.
   *
   * @param {number} empleadoId
   * @returns {Promise<void>}
   */
  const cargarExpedienteEmpleado = async (empleadoId) => {
    empleadoIdActual = Number(empleadoId || 0);
    if (!empleadoIdActual) {
      cardPerfil?.classList.add('hidden');
      panelRecaudos?.classList.add('hidden');
      estadoCargando?.classList.add('hidden');
      estadoVacio?.classList.remove('hidden');
      recaudosActuales = [];
      return;
    }

    estadoVacio?.classList.add('hidden');
    cardPerfil?.classList.add('hidden');
    panelRecaudos?.classList.add('hidden');
    estadoCargando?.classList.remove('hidden');

    const res = await Solicitud.get(`/api/archivos/expediente/${empleadoIdActual}`, {
      claveCancelacion: 'expediente-carga-archivos',
    });

    if (res.aborted) return;
    estadoCargando?.classList.add('hidden');

    if (!res.ok || !res.data?.ok) {
      estadoVacio?.classList.remove('hidden');
      mostrarToast('error', res.message || 'No se pudo consultar el expediente documental.');
      return;
    }

    const payload = res.data.data || {};
    if (payload.perfil) {
      pintarPerfilTrabajador(payload.perfil, { prefijo: 'carga-emp' });
      cardPerfil?.classList.remove('hidden');
    }

    recaudosActuales = Array.isArray(payload.recaudos) ? payload.recaudos : [];
    actualizarBadgesContadoresRecaudos({
      resumen: payload.resumen,
      badgeObligatoriosEl: badgeObligatorios,
      textoObligatoriosEl: textoObligatorios,
      textoTotalesEl: textoTotales,
      textoFaltantesEl: textoFaltantes,
    });
    renderizarRecaudos();
    panelRecaudos?.classList.remove('hidden');
  };

  vincularGestorRecaudosDirectos({
    contenedor: contenedorRecaudos,
    obtenerEmpleadoId: () => empleadoIdActual,
    claseInput: '.atlas-doc-input-carga',
    alCompletar: () => cargarExpedienteEmpleado(empleadoIdActual),
  });

  botonesFiltro.forEach((boton) => {
    boton.addEventListener('click', () => {
      actualizarPillsFiltro(boton.dataset.filtroRecaudo || 'todos');
      renderizarRecaudos();
    });
  });

  selectEmpleado?.addEventListener('change', (evento) => {
    const seleccionadoId = Number(evento.target.value || 0);
    cargarExpedienteEmpleado(seleccionadoId);
  });

  vincularBotonRefrescarTabla({
    boton: '#btn-refrescar-carga-expediente',
    alLimpiar: () => actualizarPillsFiltro('todos'),
    recargar: () => cargarExpedienteEmpleado(empleadoIdActual),
  });
});

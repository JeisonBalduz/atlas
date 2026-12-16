import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { inicializarDropdownsAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { Modal } from '/js/components/modal/Modal.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import {
  columnasTablaHcm,
  renderBadgeEstatusHcm,
  renderModalFamiliaresHcm,
} from '/js/templates/tabla_hcm.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { escaparHtml } from '/js/utils/html.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

/**
 * Actualiza las 4 cards superiores de métricas HCM con animación suave.
 *
 * @param {{ incorporados?: number, pendientes_incorporacion?: number, pendientes_exclusion?: number, excluidos?: number }} resumen
 */
const actualizarCardsResumenHcm = (resumen) => {
  if (!resumen) return;
  animarValorMetrica('#resumen-hcm-incorporados', resumen.incorporados ?? 0);
  animarValorMetrica('#resumen-hcm-pend-inc', resumen.pendientes_incorporacion ?? 0);
  animarValorMetrica('#resumen-hcm-pend-exc', resumen.pendientes_exclusion ?? 0);
  animarValorMetrica('#resumen-hcm-excluidos', resumen.excluidos ?? 0);
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();
  inicializarDropdownsAcciones();

  const formularioLote = document.getElementById('formulario-hcm-lote');
  const selectEmpleadoLote = document.getElementById('hcm_empleado_id');
  const bloqueLote = document.getElementById('hcm-bloque-lote');
  const badgeContadorLote = document.getElementById('hcm-badge-contador-lote');
  const chkTitular = document.getElementById('hcm_incluir_titular');
  const nodoTitularNombre = document.getElementById('hcm-titular-nombre');
  const nodoTitularDetalle = document.getElementById('hcm-titular-detalle');
  const nodoTitularBadgeEstado = document.getElementById('hcm-titular-badge-estado');
  const listaFamiliaresLote = document.getElementById('hcm-lista-familiares-lote');
  const btnMarcarTodosFam = document.getElementById('btn-hcm-seleccionar-todos-fam');

  const filtroEmpleado = document.getElementById('filtro-hcm-empleado');
  const filtroParentesco = document.getElementById('filtro-hcm-parentesco');
  const filtroEstatus = document.getElementById('filtro-hcm-estatus');

  const modalFamiliares = new Modal('#modal-hcm-familiares');

  const actualizarContadorLote = () => {
    const titularMarcado = chkTitular && !chkTitular.disabled && chkTitular.checked ? 1 : 0;
    const famMarcados = document.querySelectorAll('.chk-hcm-familiar-lote:checked:not(:disabled)').length;
    const total = titularMarcado + famMarcados;
    if (badgeContadorLote) {
      badgeContadorLote.textContent = `${total} ${total === 1 ? 'seleccionado' : 'seleccionados'}`;
    }
  };

  /**
   * Carga el titular y los familiares registrados del empleado seleccionado en el formulario de lote.
   */
  const cargarFamiliaresParaLote = async () => {
    const empleadoId = Number(selectEmpleadoLote?.value || 0);
    if (!empleadoId) {
      bloqueLote?.classList.add('hidden');
      if (listaFamiliaresLote) listaFamiliaresLote.innerHTML = '';
      actualizarContadorLote();
      return;
    }

    bloqueLote?.classList.remove('hidden');
    if (listaFamiliaresLote) {
      listaFamiliaresLote.innerHTML = '<p class="text-xs text-zinc-500 text-center py-3">Consultando familiares registrados...</p>';
    }

    const res = await Solicitud.get(`/api/hcm/empleado/${empleadoId}/familiares`, {
      claveCancelacion: 'hcm-familiares-lote',
    });
    if (res.aborted) return;

    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron consultar los familiares del trabajador.');
      return;
    }

    const { titular, familiares = [] } = res.data.data || {};
    if (titular) {
      if (nodoTitularNombre) nodoTitularNombre.textContent = titular.nombre_completo || 'Trabajador';
      if (nodoTitularDetalle) {
        nodoTitularDetalle.textContent = `Titular · ${titular.cedula || ''}${titular.estado_civil ? ' · ' + titular.estado_civil : ''}`;
      }
      const titularBloqueado = Boolean(titular.hcm_estatus);
      if (chkTitular) {
        chkTitular.disabled = titularBloqueado;
        chkTitular.checked = !titularBloqueado;
      }
      if (nodoTitularBadgeEstado) {
        nodoTitularBadgeEstado.innerHTML = titularBloqueado ? renderBadgeEstatusHcm(titular.hcm_estatus) : '';
      }
    }

    if (listaFamiliaresLote) {
      if (!Array.isArray(familiares) || familiares.length === 0) {
        listaFamiliaresLote.innerHTML =
          '<p class="rounded-xl border border-dashed border-slate-300 bg-white px-3 py-3 text-center text-xs text-zinc-500">Este trabajador no tiene familiares registrados aún.</p>';
      } else {
        listaFamiliaresLote.innerHTML = familiares
          .map((fam) => {
            const bloqueado = Boolean(fam.hcm_estatus);
            const edadTxt = fam.edad !== null && fam.edad !== undefined ? ` · ${fam.edad} años` : '';
            return `
              <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-3 ${bloqueado ? 'opacity-65 cursor-not-allowed' : 'cursor-pointer hover:border-marca-300'} transition-colors">
                <input
                  type="checkbox"
                  name="familiares_ids[]"
                  value="${Number(fam.familia_id)}"
                  class="chk-hcm-familiar-lote mt-0.5 h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500 ${bloqueado ? 'cursor-not-allowed' : 'cursor-pointer'}"
                  ${bloqueado ? 'disabled' : ''}
                >
                <div class="min-w-0 flex-1">
                  <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-semibold text-zinc-900">${escaparHtml(fam.nombre_completo || 'Familiar')}</span>
                    ${bloqueado ? renderBadgeEstatusHcm(fam.hcm_estatus) : crearBadge(fam.parentesco || 'Familiar', 'marca')}
                  </div>
                  <p class="mt-0.5 text-[11px] text-zinc-500">${escaparHtml(fam.parentesco || '')}${escaparHtml(edadTxt)}${fam.cedula ? ' · ' + escaparHtml(fam.cedula) : ''}</p>
                </div>
              </label>
            `;
          })
          .join('');
      }
    }

    actualizarContadorLote();
  };

  selectEmpleadoLote?.addEventListener('change', cargarFamiliaresParaLote);
  chkTitular?.addEventListener('change', actualizarContadorLote);
  listaFamiliaresLote?.addEventListener('change', actualizarContadorLote);

  btnMarcarTodosFam?.addEventListener('click', () => {
    const disponibles = Array.from(document.querySelectorAll('.chk-hcm-familiar-lote:not(:disabled)'));
    const marcar = disponibles.some((chk) => !chk.checked);
    disponibles.forEach((chk) => {
      chk.checked = marcar;
    });
    actualizarContadorLote();
  });

  // En Fase 1 la UI está lista; el guardado real por lote se activa en Fase 2.
  formularioLote?.addEventListener('submit', (evento) => {
    evento.preventDefault();
    mostrarToast('info', 'La lógica de registro por lote y sincronización con Expediente se activará en la Fase 2.');
  });

  const tabla = new GestorDataTable('#tabla-hcm', {
    datos: [],
    ordenInicial: [[0, 'asc']],
    columnas: columnasTablaHcm(),
    alFiltrar: (filas) => {
      let incorporados = 0;
      let pendInc = 0;
      let pendExc = 0;
      let excluidos = 0;

      filas.forEach((f) => {
        const c = f.conteo_estatus;
        if (c) {
          incorporados += Number(c.incorporados ?? 0);
          pendInc += Number(c.pendientes_incorporacion ?? 0);
          pendExc += Number(c.pendientes_exclusion ?? 0);
          excluidos += Number(c.excluidos ?? 0);
        }
      });

      actualizarCardsResumenHcm({
        incorporados,
        pendientes_incorporacion: pendInc,
        pendientes_exclusion: pendExc,
        excluidos,
      });
    },
    alAccionar: (accion, registro) => {
      if (accion === 'ver-familiares') {
        modalFamiliares.abrir({
          titulo: `Familiares en HCM · ${registro.nombre_completo || 'Trabajador'}`,
          subtitulo: `${registro.cedula || ''} · ${registro.total_familiares ?? 0} dependientes afiliados`,
          contenidoHtml: renderModalFamiliaresHcm(registro),
        });
        return;
      }

      if (accion === 'cambiar-estatus' || accion === 'ver-historial') {
        mostrarToast('info', 'El flujo de confirmación Caracas y el Historial HCM se activarán en la Fase 3.');
        return;
      }

      if (accion === 'excluir-titular') {
        mostrarToast('info', 'El módulo completo de Exclusión con recaudos obligatorios se activará en la Fase 4.');
      }
    },
  });

  // Botón de Exclusión dentro del modal de familiares (preparado para Fase 4)
  modalFamiliares.dialogo.addEventListener('click', (evento) => {
    const btnExcluirFam = evento.target.closest('button[data-accion="excluir-familiar-hcm"]');
    if (!btnExcluirFam) return;
    mostrarToast('info', 'La exclusión individual de familiares con recaudos se activará en la Fase 4.');
  });

  const cargarTablaHcm = async () => {
    const params = leerFiltros({
      empleado: filtroEmpleado,
      parentesco: filtroParentesco,
      estatusTexto: filtroEstatus,
    });

    const res = await Solicitud.get('/api/hcm', {
      params,
      claveCancelacion: 'listar-hcm',
    });
    if (res.aborted) return;

    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudieron consultar los registros de Póliza HCM.');
      return;
    }

    actualizarCardsResumenHcm(res.data.resumen);
    tabla.actualizarDatos(Array.isArray(res.data.data) ? res.data.data : []);
  };

  [filtroEmpleado, filtroParentesco, filtroEstatus].forEach((control) => {
    control?.addEventListener('change', cargarTablaHcm);
  });

  vincularBotonRefrescarTabla({
    tabla,
    filtros: [filtroEmpleado, filtroParentesco, filtroEstatus],
    recargar: cargarTablaHcm,
  });

  cargarTablaHcm();
});

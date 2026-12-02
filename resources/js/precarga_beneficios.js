import { columnasTablaPrecargaBeneficios } from '/js/templates/tabla_precarga_beneficios.js';
import { leerJsonDataset } from '/js/utils/domHelpers.js';
import { aplicarFiltroDestinatarioASelect } from '/js/utils/filtroBeneficiosDestinatario.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { inicializarGestorPrecarga } from '/js/utils/gestorPrecarga.js';

document.addEventListener('DOMContentLoaded', () => {
  const filtroTipoPersona = document.getElementById('filtro-tipo-persona-precarga');
  const filtroBeneficio = document.getElementById('filtro-beneficio-precarga');
  const filtroDepartamento = document.getElementById('filtro-departamento-precarga');
  const filtroDependencia = document.getElementById('filtro-dependencia-precarga');
  const formAgregarPersona = document.getElementById('form-agregar-persona-precarga');
  const selectPersonaPrecarga = document.getElementById('precarga_persona_id');
  const selectBeneficioPrecarga = document.getElementById('precarga_beneficio_id');
  const badgeEstatusPrecarga = document.getElementById('badge-estatus-precarga-beneficios');
  const catalogoBeneficiosMeta = leerJsonDataset(formAgregarPersona, 'beneficiosMeta', []);

  /**
   * Sincroniza la etiqueta visual del estatus de la precarga en la tarjeta superior.
   *
   * @param {number} _activos
   * @param {number} totalPendientes
   * @returns {void}
   */
  const actualizarBadgeEstatusPrecarga = (_activos, totalPendientes) => {
    if (!badgeEstatusPrecarga) return;
    const tienePendientes = Number(totalPendientes || 0) > 0;
    badgeEstatusPrecarga.textContent = tienePendientes ? 'Pendiente' : 'Sin precarga activa';
    badgeEstatusPrecarga.className = tienePendientes
      ? 'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold border-yellow-200 bg-yellow-50 text-yellow-800'
      : 'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold border-slate-200 bg-slate-50 text-zinc-700';
  };

  /**
   * Actualiza los beneficios disponibles en el modal de precarga según el tipo de persona elegida.
   *
   * @returns {void}
   */
  const sincronizarBeneficiosPorPersona = () => {
    const opcionSeleccionada = selectPersonaPrecarga?.options[selectPersonaPrecarga.selectedIndex];
    const tipoPersona = opcionSeleccionada?.dataset?.tipoPersona || '';
    const destinatario = tipoPersona === 'familiar' ? 'familiar' : tipoPersona === 'empleado' ? 'empleado' : '';

    aplicarFiltroDestinatarioASelect({
      select: selectBeneficioPrecarga,
      catalogo: catalogoBeneficiosMeta,
      destinatario,
      placeholder: destinatario
        ? 'Seleccionar beneficio...'
        : 'Selecciona primero empleado o familiar...',
    });
  };

  selectPersonaPrecarga?.addEventListener('change', sincronizarBeneficiosPorPersona);
  sincronizarBeneficiosPorPersona();

  inicializarGestorPrecarga({
    idContador: 'contador-precarga-beneficios',
    idChkMaestro: 'chk-maestro-precarga-beneficios',
    idTabla: 'tabla-precarga-beneficios',
    selectorChkFila: '.chk-fila-precarga',
    idBtnAgregar: 'btn-agregar-persona-precarga',
    idBtnActualizar: 'btn-actualizar-precarga',
    idBtnAceptar: 'btn-aceptar-precarga',
    idBtnCancelar: 'btn-cancelar-precarga',
    selectorModalAgregar: '#modal-agregar-persona-precarga',
    idFormAgregar: 'form-agregar-persona-precarga',
    selectorModalConfirmarAceptar: '#modal-confirmar-aceptar-precarga',
    selectorModalConfirmarCancelar: '#modal-confirmar-cancelar-precarga',
    crearColumnas: columnasTablaPrecargaBeneficios,
    urlListar: '/api/beneficios/precarga',
    urlAgregar: '/api/beneficios/precarga/agregar',
    urlActualizar: '/api/beneficios/precarga/actualizar',
    urlAprobar: '/api/beneficios/precarga/aprobar',
    urlCancelar: '/api/beneficios/precarga/cancelar',
    urlRetorno: '/beneficios',
    claveCancelacion: 'listar-precarga-beneficios',
    campoIdFila: 'dtbeneficio_id',
    resetearAlAbrirAgregar: true,
    alAbrirAgregar: () => {
      sincronizarBeneficiosPorPersona();
    },
    alActualizarContador: actualizarBadgeEstatusPrecarga,
    filtros: [filtroTipoPersona, filtroBeneficio, filtroDepartamento, filtroDependencia],
    obtenerParamsFiltro: () =>
      leerFiltros({
        tipoPersona: filtroTipoPersona,
        beneficio: filtroBeneficio,
        departamento: filtroDepartamento,
        dependencia: filtroDependencia,
      }),
    registrarFiltros: (recargar) => {
      filtroTipoPersona?.addEventListener('change', recargar);
      filtroBeneficio?.addEventListener('change', recargar);
      filtroDepartamento?.addEventListener('change', recargar);
      filtroDependencia?.addEventListener('change', recargar);
    },
    validarAgregar: (formAgregar) => {
      const personaId = Number(formAgregar?.elements?.persona_id?.value || 0);
      const beneficioId = Number(formAgregar?.elements?.beneficio_id?.value || 0);
      if (!personaId || !beneficioId) {
        return { valido: false, error: 'Selecciona una persona y un tipo de beneficio.' };
      }
      return {
        valido: true,
        payload: { persona_id: personaId, beneficio_id: beneficioId },
      };
    },
    mensajeErrorListar: 'No se pudo consultar la precarga de beneficios.',
    mensajeErrorAgregar: 'No se pudo agregar a la precarga.',
    mensajeOkAgregar: 'Persona agregada a la precarga.',
    mensajeErrorActualizar: 'No se pudieron guardar los cambios.',
    mensajeOkActualizar: 'Precarga actualizada correctamente.',
    mensajeSinSeleccion: 'No hay personas seleccionadas en la precarga para aprobar.',
    mensajeErrorAprobar: 'No se pudo aprobar la carga masiva.',
    mensajeOkAprobar: 'Carga masiva aprobada correctamente.',
    mensajeErrorCancelar: 'No se pudo cancelar la precarga.',
    mensajeOkCancelar: 'Precarga cancelada en su totalidad.',
  });
});

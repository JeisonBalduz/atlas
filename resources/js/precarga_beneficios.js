import { columnasTablaPrecargaBeneficios } from '/js/templates/tabla_precarga_beneficios.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { inicializarGestorPrecarga } from '/js/utils/gestorPrecarga.js';

document.addEventListener('DOMContentLoaded', () => {
  const filtroTipoPersona = document.getElementById('filtro-tipo-persona-precarga');
  const filtroBeneficio = document.getElementById('filtro-beneficio-precarga');
  const filtroDepartamento = document.getElementById('filtro-departamento-precarga');
  const filtroDependencia = document.getElementById('filtro-dependencia-precarga');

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

import { columnasTablaPrecargaVacaciones } from '/js/templates/tabla_precarga_vacaciones.js';
import { inicializarGestorPrecarga } from '/js/utils/gestorPrecarga.js';

document.addEventListener('DOMContentLoaded', () => {
  inicializarGestorPrecarga({
    idContador: 'contador-precarga-vacaciones',
    idChkMaestro: 'chk-maestro-precarga-vacaciones',
    idTabla: 'tabla-precarga-vacaciones',
    selectorChkFila: '.chk-fila-precarga-vac',
    idBtnAgregar: 'btn-agregar-empleado-precarga-vac',
    idBtnActualizar: 'btn-actualizar-precarga-vac',
    idBtnAceptar: 'btn-aceptar-precarga-vac',
    idBtnCancelar: 'btn-cancelar-precarga-vac',
    selectorModalAgregar: '#modal-agregar-empleado-precarga-vac',
    idFormAgregar: 'form-agregar-empleado-precarga-vac',
    selectorModalConfirmarAceptar: '#modal-confirmar-aceptar-precarga-vac',
    selectorModalConfirmarCancelar: '#modal-confirmar-cancelar-precarga-vac',
    crearColumnas: columnasTablaPrecargaVacaciones,
    urlListar: '/api/vacaciones/colectivas/precarga',
    urlAgregar: '/api/vacaciones/colectivas/precarga/agregar',
    urlActualizar: '/api/vacaciones/colectivas/precarga/actualizar',
    urlAprobar: '/api/vacaciones/colectivas/precarga/aprobar',
    urlCancelar: '/api/vacaciones/colectivas/precarga/cancelar',
    urlRetorno: '/vacaciones',
    claveCancelacion: 'listar-precarga-vacaciones',
    campoIdFila: 'periodo_vacaciones_id',
    resetearAlAbrirAgregar: false,
    validarAgregar: (formAgregar) => {
      const empleadoId = Number(formAgregar?.elements?.empleado_id?.value || 0);
      const diasColectivos = Number(formAgregar?.elements?.dias_colectivos?.value || 0);
      if (!empleadoId) {
        return { valido: false, error: 'Selecciona un empleado activo elegible.' };
      }
      if (!Number.isInteger(diasColectivos) || diasColectivos < 1 || diasColectivos > 30) {
        return { valido: false, error: 'Ingresa una cantidad válida entre 1 y 30 días.' };
      }
      return {
        valido: true,
        payload: { empleado_id: empleadoId, dias_colectivos: diasColectivos },
      };
    },
    mensajeErrorListar: 'No se pudo consultar la precarga colectiva.',
    mensajeErrorAgregar: 'No se pudo agregar al trabajador.',
    mensajeOkAgregar: 'Trabajador agregado a la precarga colectiva.',
    mensajeErrorActualizar: 'No se pudieron guardar los cambios.',
    mensajeOkActualizar: 'Precarga colectiva actualizada.',
    mensajeSinSeleccion: 'No hay trabajadores seleccionados en la precarga para aprobar.',
    mensajeErrorAprobar: 'No se pudo aprobar la carga colectiva.',
    mensajeOkAprobar: 'Vacaciones colectivas aprobadas correctamente.',
    mensajeErrorCancelar: 'No se pudo cancelar la precarga colectiva.',
    mensajeOkCancelar: 'Precarga colectiva cancelada en su totalidad.',
  });
});

import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { crearAlertaConfirmacion } from '/js/components/alerta/alerta.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { inicializarDropdownsAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { abrirModalFamiliaresEmpleado } from '/js/components/modal/abrirModalFamiliaresEmpleado.js';
import { clonarEstadoVacio } from '/js/components/modal/estadosModal.js';
import { Modal } from '/js/components/modal/Modal.js';
import { abrirModalFormularioDiscapacidad } from '/js/components/modal/modalDiscapacidad.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { columnasTablaEmpleados } from '/js/templates/tabla_empleados.js';

const actualizarContadores = (resumen) => {
  if (!resumen) return;

  const totalEl = document.getElementById('resumen-total-empleados');
  const activosEl = document.getElementById('resumen-empleados-activos');
  const inactivosEl = document.getElementById('resumen-empleados-inactivos');

  if (totalEl && resumen.total !== undefined) totalEl.textContent = String(resumen.total);
  if (activosEl && resumen.activos !== undefined) activosEl.textContent = String(resumen.activos);
  if (inactivosEl && resumen.inactivos !== undefined) inactivosEl.textContent = String(resumen.inactivos);
};

// Recibe el arreglo de teléfonos del empleado; construye la lista compacta para el modal de Teléfonos.
const renderListaTelefonosModal = (telefonos = []) => {
  if (!Array.isArray(telefonos) || telefonos.length === 0) {
    return clonarEstadoVacio({
      icono: 'phone-off',
      titulo: 'Sin teléfonos registrados',
      descripcion: 'Puedes registrar líneas de contacto desde la vista de edición del trabajador.',
    });
  }

  const lista = document.createElement('ul');
  lista.className = 'space-y-2.5';
  lista.innerHTML = telefonos
    .map(
      (tel) => `
        <li class="flex items-center justify-between gap-3 rounded-xl border ${tel.emergencia ? 'border-marca-200 bg-marca-50' : 'border-slate-200 bg-slate-50'} px-4 py-3">
          <div class="flex items-center gap-2.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg ${tel.emergencia ? 'bg-marca text-white' : 'bg-white border border-slate-200 text-zinc-700'}">
              <i data-lucide="phone" class="h-4 w-4" aria-hidden="true"></i>
            </span>
            <span class="text-sm font-semibold text-zinc-900 tracking-wide">${tel.numero_telefono}</span>
          </div>
          ${crearBadge(tel.emergencia ? 'Emergencia' : 'Personal', tel.emergencia ? 'marca' : 'neutro')}
        </li>
      `
    )
    .join('');
  return lista;
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();
  inicializarDropdownsAcciones();

  const filtroCargo = document.getElementById('filtro-cargo-empleado');
  const filtroEstatus = document.getElementById('filtro-estatus-empleado');
  const filtroDependencia = document.getElementById('filtro-dependencia-empleado');
  const filtroDepartamento = document.getElementById('filtro-departamento-empleado');
  const filtroNivelAcademico = document.getElementById('filtro-nivel-academico-empleado');
  const filtroCarrera = document.getElementById('filtro-carrera-empleado');
  const filtroActivo = document.getElementById('filtro-activo-empleado');
  const modalFamiliares = new Modal('#modal-familiares-empleado');
  const modalTelefonos = new Modal('#modal-telefonos-empleado');
  const modalEstado = new Modal('#modal-eliminar-empleado');
  const modalDiscapacidad = new Modal('#modal-discapacidad-empleado');

  let ultimaFilaFamiliares = null;
  let tabla = null;

  const leerFiltros = () => {
    const filtros = {};
    if (filtroCargo?.value && filtroCargo.value !== 'todos') filtros.cargo_id = filtroCargo.value;
    if (filtroEstatus?.value && filtroEstatus.value !== 'todos') filtros.estatus_id = filtroEstatus.value;
    if (filtroDependencia?.value && filtroDependencia.value !== 'todos') filtros.dependencia_id = filtroDependencia.value;
    if (filtroDepartamento?.value && filtroDepartamento.value !== 'todos') filtros.departamento_id = filtroDepartamento.value;
    if (filtroNivelAcademico?.value && filtroNivelAcademico.value !== 'todos') filtros.nivel_academico_id = filtroNivelAcademico.value;
    if (filtroCarrera?.value && filtroCarrera.value !== 'todos') filtros.carrera_id = filtroCarrera.value;
    if (filtroActivo?.value && filtroActivo.value !== 'todos') filtros.estatus_actual = filtroActivo.value;
    return filtros;
  };

  const verFamiliares = async (empleado) => {
    ultimaFilaFamiliares = empleado;
    await abrirModalFamiliaresEmpleado(modalFamiliares, empleado);
  };

  const confirmarCambioEstado = (empleado, activar) => {
    modalEstado.abrir({
      titulo: activar ? 'Confirmar activación de empleado' : 'Confirmar baja de empleado',
      subtitulo: `${empleado.codigo_empleado || ''} · ${empleado.cedula || ''}`,
      contenidoHtml: crearAlertaConfirmacion({
        variante: activar ? 'green' : 'red',
        icono: activar ? 'user-check' : '',
        mensajeHtml: activar
          ? `¿Estás seguro de que deseas activar a <strong>${empleado.nombre_completo}</strong>? El trabajador volverá a figurar como <strong>Activo</strong> en nómina.`
          : `¿Deseas marcar como <strong>Inactivo</strong> a <strong>${empleado.nombre_completo}</strong>? El trabajador permanecerá en el historial con estatus inactivo.`,
      }),
      textoConfirmar: activar ? 'Activar empleado' : 'Desactivar empleado',
      varianteConfirmar: activar ? 'green' : 'red',
      alConfirmar: async () => {
        const res = activar
          ? await Solicitud.post('/api/empleados/activar', { empleado_id: empleado.empleado_id })
          : await Solicitud.delete(`/api/empleados/${empleado.empleado_id}`);

        if (!res.ok || !res.data?.ok) {
          mostrarToast('error', res.message || 'No se pudo actualizar el estado del trabajador.');
          return false;
        }

        mostrarToast('success', res.data.message || 'Estado actualizado correctamente.');
        tabla?.recargar(true);
        return true;
      },
    });
  };

  // Recibe el registro de empleado; despliega el modal compacto con sus teléfonos de contacto.
  const verTelefonos = (empleado) => {
    modalTelefonos.abrir({
      titulo: `Teléfonos · ${empleado.nombre_completo || 'Trabajador'}`,
      subtitulo: `${empleado.codigo_empleado || ''} · ${empleado.cedula || ''}`,
      contenidoNodo: renderListaTelefonosModal(empleado.telefonos || []),
    });
  };

  // Recibe el empleado; abre el modal compartido de discapacidad vacío (Asignar) o precargado (Ver/Actualizar).
  const abrirModalDiscapacidad = (empleado) =>
    abrirModalFormularioDiscapacidad({
      modal: modalDiscapacidad,
      existente: empleado.discapacidad && typeof empleado.discapacidad === 'object' ? empleado.discapacidad : null,
      endpoint: `/api/empleados/discapacidad/${empleado.empleado_id}`,
      tituloEntidad: empleado.nombre_completo || 'Trabajador',
      subtitulo: `${empleado.codigo_empleado || ''} · ${empleado.cedula || ''}`,
      mensajeError: 'No se pudo asignar la discapacidad.',
      alGuardar: () => tabla?.recargar(true),
    });

  tabla = new GestorDataTable('#tabla-empleados', {
    url: '/api/empleados/datatable',
    ordenInicial: [[1, 'asc']],
    obtenerFiltros: leerFiltros,
    alCargar: (json) => actualizarContadores(json?.resumen),
    columnas: columnasTablaEmpleados(),
    alAccionar: (accion, empleado) => {
      if (accion === 'familiares') return verFamiliares(empleado);
      if (accion === 'telefonos') return verTelefonos(empleado);
      if (accion === 'asignar-discapacidad' || accion === 'ver-discapacidad') {
        return abrirModalDiscapacidad(empleado);
      }
      if (accion === 'activar') return confirmarCambioEstado(empleado, true);
      if (accion === 'eliminar') return confirmarCambioEstado(empleado, false);
    },
  });

  [
    filtroCargo,
    filtroEstatus,
    filtroDependencia,
    filtroDepartamento,
    filtroNivelAcademico,
    filtroCarrera,
    filtroActivo,
  ].forEach((selectorFiltro) => {
    selectorFiltro?.addEventListener('change', () => tabla.recargar(false));
  });

  document.getElementById('modal-familiares-empleado')?.addEventListener('click', (evento) => {
    if (evento.target.closest('[data-reintentar-familiares]') && ultimaFilaFamiliares) {
      verFamiliares(ultimaFilaFamiliares);
    }
  });
});

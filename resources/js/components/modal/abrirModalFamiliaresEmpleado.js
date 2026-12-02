import { Solicitud } from '/js/class/Solicitud.js';
import { clonarEstadoCargando, clonarEstadoError } from '/js/components/modal/estadosModal.js';
import { renderTablaFamiliaresEmpleado } from '/js/templates/tabla_empleados.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

/**
 * Abre el modal reutilizable de carga familiar de un empleado consultando `/api/empleados/familiares/{id}`.
 * Reutilizado sin duplicar código en `registros_empleados.js` y `editar_empleado.js`.
 *
 * @param {import('/js/components/modal/Modal.js').Modal} modalFamiliares
 * @param {{ empleado_id: number|string, nombre_completo?: string, codigo_empleado?: string, cedula?: string, cargo?: string }} empleado
 */
export const abrirModalFamiliaresEmpleado = async (modalFamiliares, empleado) => {
  if (!modalFamiliares || !empleado?.empleado_id) return;

  const subtituloPartes = [empleado.codigo_empleado, empleado.cedula, empleado.cargo].filter(Boolean);

  modalFamiliares.abrir({
    titulo: `Carga familiar · ${empleado.nombre_completo || 'Trabajador'}`,
    subtitulo: subtituloPartes.join(' · '),
    contenidoNodo: clonarEstadoCargando(
      'Consultando carga familiar...',
      'Obteniendo familiares vinculados desde la base de datos.'
    ),
  });

  const cargarFamiliaresModal = async () => {
    const res = await Solicitud.get(`/api/empleados/familiares/${empleado.empleado_id}`);
    if (!res.ok || !res.data?.ok) {
      modalFamiliares.establecerContenido(
        clonarEstadoError({
          mensaje: res.message || 'No se pudo consultar la carga familiar.',
          atributoReintento: 'data-reintentar-familiares',
        })
      );
      window.lucide?.createIcons();
      return;
    }

    modalFamiliares.establecerContenido(renderTablaFamiliaresEmpleado(res.data, empleado.empleado_id));
    vincularBotonRefrescarTabla({
      boton: modalFamiliares.dialogo?.querySelector('[data-btn-refrescar-tabla]') || null,
      recargar: cargarFamiliaresModal,
    });
  };

  await cargarFamiliaresModal();
};

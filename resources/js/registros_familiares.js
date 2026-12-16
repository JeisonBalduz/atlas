import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { crearAlertaConfirmacion } from '/js/components/alerta/alerta.js';
import { inicializarDropdownsAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { crearListaDetalle, Modal } from '/js/components/modal/Modal.js';
import { abrirModalFormularioDiscapacidad } from '/js/components/modal/modalDiscapacidad.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { columnasTablaFamiliares } from '/js/templates/tabla_familiares.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

const abrirDetalleFamiliar = (modalDetalle, registro) => {
  const edadTexto =
    registro.edad !== null && registro.edad !== undefined ? ` · ${registro.edad} años` : '';
  const actaTexto =
    Number(registro.tomo || 0) > 0 || Number(registro.folio || 0) > 0
      ? `Tomo ${registro.tomo} · Folio ${registro.folio}`
      : 'Acta no requerida';

  modalDetalle.abrir({
    titulo: registro.nombre_familiar || 'Familiar',
    subtitulo: `${registro.parentesco || ''} de ${registro.empleado_titular || ''}`,
    contenidoHtml: crearListaDetalle([
      {
        etiqueta: 'Empleado titular',
        valorHtml: `<span class="font-semibold">${registro.empleado_titular || '—'}</span>`,
        subvalorHtml: registro.cedula_titular || '—',
      },
      {
        etiqueta: 'Cédula del familiar',
        valorHtml: `<span class="font-semibold">${registro.cedula_familiar || '—'}</span>`,
      },
      {
        etiqueta: 'Fecha de nacimiento y edad',
        valorHtml: `${formatearFecha(registro.fecha_nacimiento)}${edadTexto}`,
      },
      {
        etiqueta: 'Datos de acta y género',
        valorHtml: `${actaTexto} · ${registro.genero || '—'}`,
      },
    ]),
  });
};

const confirmarEliminarFamiliar = ({ modalEliminar, registro, recargarTabla }) => {
  modalEliminar.abrir({
    titulo: 'Eliminar carga familiar',
    subtitulo: `${registro.parentesco || ''} · ${registro.cedula_familiar || ''}`,
    contenidoHtml: crearAlertaConfirmacion({
      variante: 'red',
      mensajeHtml: `¿Deseas eliminar el vínculo familiar de <strong>${registro.nombre_familiar}</strong>?`,
    }),
    textoConfirmar: 'Eliminar registro',
    textoCargando: 'Eliminando...',
    alConfirmar: async (dlg) => {
      const res = await Solicitud.delete(`/api/familiares/${registro.familia_id}`);
      if (!res.ok || !res.data?.ok) {
        const msg = res.message || 'No se pudo eliminar el registro familiar.';
        const cuerpo = dlg.querySelector('[data-modal-cuerpo]');
        if (cuerpo) {
          cuerpo.innerHTML = crearAlertaConfirmacion({
            variante: 'red',
            icono: 'shield-alert',
            mensajeHtml: `<strong>Eliminación bloqueada:</strong> ${msg}`,
          });
          window.lucide?.createIcons();
        }
        mostrarToast('error', msg);
        return false;
      }

      mostrarToast('success', res.data.message || 'Carga familiar eliminada correctamente.');
      recargarTabla();
      return true;
    },
  });
};

document.addEventListener('DOMContentLoaded', () => {
  inicializarSelectsPersonalizados();
  inicializarDropdownsAcciones();

  const filtroEmpleado = document.getElementById('filtro-empleado-familiar');
  const filtroParentesco = document.getElementById('filtro-parentesco');
  const filtroGenero = document.getElementById('filtro-genero-familiar');
  const filtroEdad = document.getElementById('filtro-edad-familiar');
  const filtroDiscapacidad = document.getElementById('filtro-discapacidad-familiar');
  const modalDetalle = new Modal('#modal-detalle-familiar');
  const modalEliminar = new Modal('#modal-eliminar-familiar');
  const modalDiscapacidad = new Modal('#modal-discapacidad-familiar');

  let tabla = null;

  // Recibe el registro de familiar; abre el modal compartido para asignar o actualizar su discapacidad.
  const abrirModalDiscapacidadFamiliar = (familiar) =>
    abrirModalFormularioDiscapacidad({
      modal: modalDiscapacidad,
      existente: familiar.discapacidad && typeof familiar.discapacidad === 'object' ? familiar.discapacidad : null,
      endpoint: `/api/familiares/discapacidad/${familiar.familia_id}`,
      tituloEntidad: familiar.nombre_familiar || 'Familiar',
      subtitulo: `${familiar.parentesco || ''} · ${familiar.cedula_familiar || ''}`,
      mensajeError: 'No se pudo guardar la discapacidad del familiar.',
      alGuardar: () => tabla?.recargar(true),
    });

  tabla = new GestorDataTable('#tabla-familiares', {
    url: '/api/familiares/datatable',
    ordenInicial: [[3, 'asc']],
    obtenerFiltros: () =>
      leerFiltros({
        empleado: filtroEmpleado,
        parentesco: filtroParentesco,
        genero: filtroGenero,
        edad: filtroEdad,
        discapacidad: filtroDiscapacidad,
      }),
    alCargar: (respuesta) => {
      const total = respuesta?.recordsFiltered ?? respuesta?.recordsTotal;
      if (total !== undefined) animarValorMetrica('#resumen-total-familiares', total);
    },
    columnas: columnasTablaFamiliares(),
    alAccionar: (accion, registro) => {
      if (accion === 'mostrar') return abrirDetalleFamiliar(modalDetalle, registro);
      if (accion === 'asignar-discapacidad' || accion === 'ver-discapacidad') {
        return abrirModalDiscapacidadFamiliar(registro);
      }
      if (accion === 'eliminar') {
        confirmarEliminarFamiliar({
          modalEliminar,
          registro,
          recargarTabla: () => tabla.recargar(true),
        });
      }
    },
  });

  [filtroEmpleado, filtroParentesco, filtroGenero, filtroEdad, filtroDiscapacidad].forEach((selectorFiltro) => {
    selectorFiltro?.addEventListener('change', () => tabla.recargar(false));
  });

  vincularBotonRefrescarTabla({
    tabla,
    filtros: [filtroEmpleado, filtroParentesco, filtroGenero, filtroEdad, filtroDiscapacidad],
  });
});

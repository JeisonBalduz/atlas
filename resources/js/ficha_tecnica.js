import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { columnasTablaFichaTecnica } from '/js/templates/tabla_ficha_tecnica.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

document.addEventListener('DOMContentLoaded', () => {
  const nodoTotal = document.getElementById('total-empleados-ficha-tecnica');

  const tabla = new GestorDataTable('#tabla-ficha-tecnica', {
    url: '/api/ficha-tecnica/datatable',
    ordenInicial: [[0, 'asc']],
    columnas: columnasTablaFichaTecnica(),
    alCargar: (respuesta) => {
      const totalFiltrado = respuesta?.recordsFiltered ?? respuesta?.recordsTotal;
      if (nodoTotal && totalFiltrado !== undefined) {
        animarValorMetrica(nodoTotal, totalFiltrado);
      }
    },
    alAccionar: (accion, registro) => {
      if (accion !== 'descargar-ficha') return;

      const empleadoId = Number(registro?.empleado_id || 0);
      if (!empleadoId) return;

      // Preparado con empleado_id para conectar la generación PDF cuando se instale la librería.
      mostrarToast(
        'info',
        `Ficha Técnica de ${registro.nombre_completo || 'empleado'} #${empleadoId} lista. La exportación a PDF se habilitará al instalar la librería.`
      );
    },
  });

  vincularBotonRefrescarTabla({ tabla });

  tabla.obtenerInstancia()?.on('draw', () => {
    window.lucide?.createIcons();
  });
});

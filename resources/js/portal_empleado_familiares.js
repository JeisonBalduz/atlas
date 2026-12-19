import { GestorDataTable } from '/js/class/GestorDataTable.js';
import { Solicitud } from '/js/class/Solicitud.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import { inicializarSelectsPersonalizados } from '/js/components/select/selectPersonalizado.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { animarValorMetrica } from '/js/utils/animaciones.js';
import { leerFiltros } from '/js/utils/filtrosTabla.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';
import { renderAvatarInicialesFamiliar } from '/js/utils/html.js';
import { vincularBotonRefrescarTabla } from '/js/utils/refrescarTabla.js';

const renderNombreFamiliar = (valor, fila) => {
  const fechaHtml = fila.fecha_nacimiento
    ? `<span class="block text-xs text-zinc-500">Nac: ${formatearFecha(fila.fecha_nacimiento)}</span>`
    : '';
  return `
    <div class="flex items-center gap-3 min-w-48">
      ${renderAvatarInicialesFamiliar({ nombre: valor, claseTamano: 'h-9 w-9' })}
      <div class="min-w-0">
        <span class="block font-semibold text-zinc-900">${valor || '—'}</span>
        ${fechaHtml}
      </div>
    </div>
  `;
};

document.addEventListener('DOMContentLoaded', async () => {
  inicializarSelectsPersonalizados();
  if (!document.getElementById('tabla-portal-familiares')) return;

  const filtroParentesco = document.getElementById('filtro-parentesco');
  const filtroGenero = document.getElementById('filtro-genero-familiar');
  const filtroEdad = document.getElementById('filtro-edad-familiar');
  const filtroDiscapacidad = document.getElementById('filtro-discapacidad-familiar');

  let tabla = null;

  const cargar = async () => {
    const params = leerFiltros({
      parentesco: filtroParentesco,
      genero: filtroGenero,
      edad: filtroEdad,
      discapacidad: filtroDiscapacidad,
    });
    const res = await Solicitud.get('/api/portal-empleado/familiares', { params });
    if (!res.ok || !res.data?.ok) {
      mostrarToast('error', res.message || 'No se pudo cargar tu carga familiar.');
      return;
    }

    const filas = Array.isArray(res.data.data) ? res.data.data : [];
    const total = res.data.resumen?.total ?? filas.length;
    animarValorMetrica('#resumen-total-familiares', total);

    if (!tabla) {
      tabla = new GestorDataTable('#tabla-portal-familiares', {
        datos: filas,
        ordenInicial: [[3, 'asc']],
        columnas: [
          {
            data: 'cedula_titular',
            defaultContent: '—',
            render: (v) => `<span class="font-medium text-zinc-900 whitespace-nowrap">${v || '—'}</span>`,
          },
          {
            data: 'empleado_titular',
            defaultContent: '—',
            render: (v, _t, row) =>
              renderColumnaTrabajador({
                nombre: v || 'Titular',
                cedula: row.cedula_titular,
                nivelAcademico: row.nivel_academico_titular,
                fotoUrl: row.foto_url_titular || null,
                tieneFotoUrlExplicita: 'foto_url_titular' in row,
              }),
          },
          {
            data: 'cedula_familiar',
            defaultContent: '—',
            render: (v) => `<span class="font-medium text-zinc-900 whitespace-nowrap">${v || '—'}</span>`,
          },
          {
            data: 'nombre_familiar',
            defaultContent: '—',
            render: (v, _t, row) => renderNombreFamiliar(v, row),
          },
          {
            data: 'parentesco',
            defaultContent: 'Sin definir',
            render: (v) => crearBadge(v || 'Sin definir', 'marca'),
          },
          {
            data: 'edad_texto',
            className: 'text-center',
            defaultContent: '—',
            render: (v) => `<span class="text-zinc-900 whitespace-nowrap">${v || '—'}</span>`,
          },
          {
            data: 'genero',
            className: 'text-center',
            defaultContent: '—',
            render: (v) => `<span class="whitespace-nowrap">${v || '—'}</span>`,
          },
          {
            data: 'tomo_folio',
            orderable: false,
            searchable: false,
            className: 'text-center',
            defaultContent: '—',
            render: (v) => `<span class="font-medium text-zinc-900 whitespace-nowrap">${v || '—'}</span>`,
          },
          {
            data: 'con_discapacidad',
            orderable: false,
            searchable: false,
            className: 'text-center',
            render: (v) =>
              v
                ? crearBadge('Con discapacidad', 'sky')
                : '<span class="text-xs text-zinc-400 whitespace-nowrap">Sin discapacidad</span>',
          },
        ],
      });
    } else {
      tabla.reemplazarDatos(filas);
    }
  };

  [filtroParentesco, filtroGenero, filtroEdad, filtroDiscapacidad].forEach((sel) => {
    sel?.addEventListener('change', cargar);
  });

  await cargar();

  vincularBotonRefrescarTabla({
    tabla,
    filtros: [filtroParentesco, filtroGenero, filtroEdad, filtroDiscapacidad],
    recargar: cargar,
  });
});

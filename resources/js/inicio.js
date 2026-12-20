import { Solicitud } from '/js/class/Solicitud.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { Modal } from '/js/components/modal/Modal.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';

let graficoArchivos = null;

const renderizarGraficoEstadistico = (serieDatos) => {
  const nodoChart = document.querySelector('#chart');
  if (!nodoChart || typeof window.ApexCharts === 'undefined') return;

  let etiquetas = Array.isArray(serieDatos?.etiquetas) ? serieDatos.etiquetas : [];
  let valores = Array.isArray(serieDatos?.valores) ? serieDatos.valores : [];

  if (!etiquetas.length && nodoChart.dataset.serie) {
    try {
      const inicial = JSON.parse(nodoChart.dataset.serie);
      etiquetas = Array.isArray(inicial?.etiquetas) ? inicial.etiquetas : [];
      valores = Array.isArray(inicial?.valores) ? inicial.valores : [];
    } catch {
      etiquetas = [];
      valores = [];
    }
  }

  if (graficoArchivos) {
    graficoArchivos.updateOptions({ xaxis: { categories: etiquetas } });
    graficoArchivos.updateSeries([{ name: 'Documentos cargados', data: valores }]);
    return;
  }

  graficoArchivos = new window.ApexCharts(nodoChart, {
    series: [{ name: 'Documentos cargados', data: valores }],
    chart: {
      type: 'area',
      height: 290,
      fontFamily: 'Inter, sans-serif',
      toolbar: { show: false },
      zoom: { enabled: false },
    },
    grid: { borderColor: '#f1f5f9', strokeDashArray: 4 },
    dataLabels: { enabled: false },
    colors: ['#052659'],
    stroke: { curve: 'smooth', width: 2.5 },
    fill: {
      type: 'gradient',
      gradient: { shadeIntensity: 1, opacityFrom: 0.25, opacityTo: 0.02 },
    },
    xaxis: {
      categories: etiquetas,
      axisBorder: { show: false },
      axisTicks: { show: false },
      labels: { style: { colors: '#71717a', fontSize: '11px' } },
    },
    yaxis: {
      min: 0,
      forceNiceScale: true,
      labels: {
        formatter: (valorEje) => String(Math.round(valorEje)),
        style: { colors: '#71717a', fontSize: '11px' },
      },
    },
  });

  graficoArchivos.render();
};

const actualizarMetricasDom = (metricas) => {
  if (!metricas) return;
  const asignar = (id, valor) => {
    const elementoMetrica = document.getElementById(id);
    if (elementoMetrica && valor !== undefined) elementoMetrica.textContent = String(valor);
  };

  asignar('metrica-vacaciones', metricas.vacaciones);
  asignar('metrica-permisos', metricas.permisos);
  asignar('metrica-reposos', metricas.reposos);
  asignar('metrica-beneficios', metricas.beneficios);
  asignar('metrica-expedientes', metricas.expedientes);
  asignar('metrica-familiares', metricas.familiares);
  asignar('metrica-nomina-activa', metricas.nomina_activa);
  asignar('metrica-usuarios-activos', metricas.usuarios_activos);
  asignar('metrica-asistencia-porcentaje', metricas.porcentaje_asistencia_hoy);
  asignar('metrica-asistencia-detalle', `${metricas.presentes_hoy ?? 0} / ${metricas.nomina_activa ?? 0} presentes`);
  asignar('metrica-ausencias-hoy', `${metricas.ausencias_hoy ?? 0} ausencias activas hoy`);
};

const renderFilaUsuario = (usuario) => {
  const activo = Boolean(usuario.activo);
  const badgeHtml = crearBadgeEstatus(activo ? 'Activo' : 'Inactivo', {
    estatusActual: activo ? 1 : 0,
  });

  return `
    <tr class="transition-colors hover:bg-slate-50">
      <td class="px-5 sm:px-6 py-3.5 sm:py-4 whitespace-nowrap">
        ${renderColumnaTrabajador({
          nombre: usuario.nombre_mostrar || usuario.nombre_usuario,
          cedula: usuario.cedula || null,
          nivelAcademico: usuario.nivel_academico || null,
          fotoUrl: usuario.foto_url || null,
          tieneFotoUrlExplicita: 'foto_url' in usuario,
        })}
      </td>
      <td class="px-5 sm:px-6 py-3.5 sm:py-4 whitespace-nowrap">${crearBadge(usuario.rol || 'Usuario', 'marca')}</td>
      <td class="px-5 sm:px-6 py-3.5 sm:py-4 whitespace-nowrap text-zinc-600">${usuario.departamento || 'Sin asignar'}</td>
      <td class="px-5 sm:px-6 py-3.5 sm:py-4 whitespace-nowrap">${badgeHtml}</td>
    </tr>
  `;
};

const renderItemActividad = (item, indice = 0) => `
  <div class="flex items-center gap-3.5 py-3 first:pt-1 last:pb-0">
    <span class="font-display text-xs font-bold text-marca/60 tabular-nums w-6 shrink-0">
      ${String(indice + 1).padStart(2, '0')}
    </span>
    <div class="w-9 h-9 rounded-full bg-marca-50 flex items-center justify-center shrink-0 text-marca">
      <i data-lucide="${item.icono || 'activity'}" class="w-4 h-4"></i>
    </div>
    <div class="min-w-0 flex-1">
      <p class="text-sm font-semibold text-zinc-900 truncate">${item.titulo}</p>
      <p class="text-xs text-zinc-500 mt-0.5 leading-relaxed line-clamp-1">${item.descripcion}</p>
    </div>
    <span class="text-[11px] font-medium text-zinc-400 shrink-0 hidden sm:inline">${item.fecha ? formatearFecha(item.fecha) : 'Reciente'}</span>
  </div>
`;

document.addEventListener('DOMContentLoaded', () => {
  renderizarGraficoEstadistico(null);

  const cuerpoUsuarios = document.getElementById('inicio-tabla-usuarios');
  const listaActividad = document.getElementById('inicio-lista-actividad');
  const btnBitacora = document.getElementById('btn-ver-bitacora');
  const btnTodosUsuarios = document.getElementById('btn-ver-usuarios');
  const nodoDialogo = document.getElementById('modal-inicio-detalle');
  const modalInicio = nodoDialogo ? new Modal(nodoDialogo) : null;

  let cacheDatosInicio = null;

  const obtenerDatosInicio = async () => {
    if (cacheDatosInicio) return cacheDatosInicio;

    const res = await Solicitud.get('/api/inicio/datos', { cacheTtlMs: 30000 });
    if (!res.ok || !res.data?.ok) return null;

    cacheDatosInicio = res.data.data || {};
    actualizarMetricasDom(cacheDatosInicio.metricas);
    if (cacheDatosInicio.serie_archivos) {
      renderizarGraficoEstadistico(cacheDatosInicio.serie_archivos);
    }

    const usuarios = Array.isArray(cacheDatosInicio.usuarios) ? cacheDatosInicio.usuarios : [];
    const actividades = Array.isArray(cacheDatosInicio.actividades) ? cacheDatosInicio.actividades : [];

    if (cuerpoUsuarios && usuarios.length > 0) {
      cuerpoUsuarios.innerHTML = usuarios.slice(0, 6).map(renderFilaUsuario).join('');
    }
    if (listaActividad && actividades.length > 0) {
      listaActividad.innerHTML = actividades.slice(0, 4).map(renderItemActividad).join('');
      window.lucide?.createIcons({ root: listaActividad });
    }

    return cacheDatosInicio;
  };

  btnBitacora?.addEventListener('click', async () => {
    if (!modalInicio) return;
    modalInicio.abrir({
      titulo: 'Bitácora reciente del sistema',
      subtitulo: 'Últimos movimientos registrados en las tablas operativas y de auditoría.',
      contenidoHtml: '<p class="py-6 text-center text-sm text-zinc-500">Cargando bitácora...</p>',
    });

    const datos = await obtenerDatosInicio();
    const actividades = Array.isArray(datos?.actividades) ? datos.actividades : [];
    modalInicio.establecerContenido(
      `<div class="space-y-4">${actividades.length ? actividades.map(renderItemActividad).join('') : '<p class="text-sm text-zinc-500">Sin registros recientes.</p>'}</div>`
    );
    window.lucide?.createIcons({ root: modalInicio.dialogo });
  });

  btnTodosUsuarios?.addEventListener('click', async () => {
    if (!modalInicio) return;
    modalInicio.abrir({
      titulo: 'Usuarios registrados en Atlas',
      subtitulo: 'Consultando cuentas registradas...',
      contenidoHtml: '<p class="py-6 text-center text-sm text-zinc-500">Cargando listado de usuarios...</p>',
    });

    const datos = await obtenerDatosInicio();
    const usuarios = Array.isArray(datos?.usuarios) ? datos.usuarios : [];
    modalInicio.establecerSubtitulo?.(`${usuarios.length} cuentas consultadas en el sistema.`);
    modalInicio.establecerContenido(`
      <div class="overflow-x-auto rounded-xl border border-slate-200">
        <table class="w-full text-sm text-left">
          <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
            <tr>
              <th class="px-5 py-3">Usuario</th>
              <th class="px-5 py-3">Rol</th>
              <th class="px-5 py-3">Departamento</th>
              <th class="px-5 py-3">Estado</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 bg-white">${usuarios.map(renderFilaUsuario).join('')}</tbody>
        </table>
      </div>
    `);
  });
});

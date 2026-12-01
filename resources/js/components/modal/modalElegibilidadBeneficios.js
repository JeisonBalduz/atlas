import { Solicitud } from '/js/class/Solicitud.js';
import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { mostrarToast } from '/js/components/toast/toast.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';
import {
  escaparHtml,
  renderAvatarCircular,
  renderAvatarInicialesFamiliar,
} from '/js/utils/html.js';

/**
 * Construye la cabecera Bento con foto circular y ficha laboral completa del trabajador titular.
 * @param {object} empleado
 * @returns {string}
 */
const renderCabeceraEmpleado = (empleado) => {
  const cedulaHtml = escaparHtml(empleado.cedula || '—');
  const nombreHtml = escaparHtml(empleado.nombre_completo || 'Trabajador');
  const cargoHtml = escaparHtml(empleado.cargo || 'Sin cargo');
  const estatusHtml = escaparHtml(empleado.estatus || 'Sin estatus');
  const estadoCivilHtml = escaparHtml(empleado.estado_civil || 'Sin definir');
  const nivelAcademicoHtml = escaparHtml(
    [empleado.nivel_academico, empleado.carrera].filter(Boolean).join(' · ') || 'Sin registrar'
  );
  const departamentoHtml = escaparHtml(empleado.departamento || 'Sin asignar');
  const dependenciaHtml = escaparHtml(empleado.dependencia || 'Sin asignar');
  const antiguedadHtml = escaparHtml(empleado.antiguedad_texto || 'Sin antigüedad');

  return `
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-200 pb-4">
      <div class="flex items-center gap-3.5 min-w-0">
        ${renderAvatarCircular({
          src: empleado.foto_url || null,
          tieneFotoUrlExplicita: 'foto_url' in empleado,
          cedula: empleado.cedula,
          nombre: empleado.nombre_completo || 'Trabajador',
          claseTamano: 'h-14 w-14',
        })}
        <div class="min-w-0">
          <h3 class="text-base font-bold text-zinc-900 truncate">${nombreHtml}</h3>
          <p class="text-sm font-medium text-zinc-700">${cedulaHtml}</p>
          <p class="text-xs text-zinc-500">${cargoHtml}</p>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-1.5">
        ${crearBadgeEstatus(empleado.estatus_actual_texto || estatusHtml, { estatusActual: empleado.estatus_actual })}
        ${crearBadge(estatusHtml, 'marca')}
        ${empleado.tiene_discapacidad ? crearBadge('Con discapacidad', 'red') : ''}
      </div>
    </div>

    <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-4 text-xs">
      <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
        <dt class="font-semibold uppercase tracking-wider text-zinc-500">Estado civil</dt>
        <dd class="mt-0.5 font-semibold text-zinc-900">${estadoCivilHtml}</dd>
      </div>
      <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
        <dt class="font-semibold uppercase tracking-wider text-zinc-500">Nivel académico</dt>
        <dd class="mt-0.5 font-semibold text-zinc-900">${nivelAcademicoHtml}</dd>
      </div>
      <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
        <dt class="font-semibold uppercase tracking-wider text-zinc-500">Departamento</dt>
        <dd class="mt-0.5 font-semibold text-zinc-900">${departamentoHtml}</dd>
      </div>
      <div class="rounded-xl border border-slate-200 bg-white px-3 py-2.5">
        <dt class="font-semibold uppercase tracking-wider text-zinc-500">Dependencia · Antigüedad</dt>
        <dd class="mt-0.5 font-semibold text-zinc-900">${dependenciaHtml} · ${antiguedadHtml}</dd>
      </div>
    </dl>
  `;
};

/**
 * Renderiza la lista de beneficios ya asignados (titular o familiar) con fecha y badge de estatus.
 * @param {Array<object>} asignados
 * @param {string} mensajeVacio
 * @returns {string}
 */
const renderListaAsignados = (asignados = [], mensajeVacio = 'Sin beneficios asignados.') => {
  if (!Array.isArray(asignados) || asignados.length === 0) {
    return `<p class="rounded-xl border border-dashed border-slate-200 bg-white px-3.5 py-4 text-xs text-zinc-500 text-center">${escaparHtml(mensajeVacio)}</p>`;
  }

  return `
    <ul class="space-y-2 max-h-72 overflow-y-auto pr-1">
      ${asignados
        .map((itemAsignado) => {
          const fechaTexto = itemAsignado.fecha_aprobada
            ? `Aprobado: ${formatearFecha(itemAsignado.fecha_aprobada)}`
            : `Solicitado: ${formatearFecha(itemAsignado.fecha_solicitud)}`;

          return `
            <li class="flex items-start justify-between gap-2.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5">
              <div class="min-w-0">
                <p class="text-xs font-semibold text-zinc-900">${escaparHtml(itemAsignado.tipo_beneficio || 'Beneficio')}</p>
                <p class="mt-0.5 text-[11px] text-zinc-500">${escaparHtml(itemAsignado.clausula || '')} · ${escaparHtml(fechaTexto)}</p>
              </div>
              <div class="shrink-0">
                ${crearBadgeEstatus(itemAsignado.estatus || 'Pendiente')}
              </div>
            </li>
          `;
        })
        .join('')}
    </ul>
  `;
};

/**
 * Renderiza los beneficios elegibles (exclusivos y mixtos) con motivo y resaltado de disponibilidad.
 * @param {Array<object>} elegibles
 * @param {string} mensajeVacio
 * @returns {string}
 */
const renderListaElegibles = (elegibles = [], mensajeVacio = 'No cumple requisitos para beneficios adicionales.') => {
  if (!Array.isArray(elegibles) || elegibles.length === 0) {
    return `<p class="rounded-xl border border-dashed border-slate-200 bg-white px-3.5 py-4 text-xs text-zinc-500 text-center">${escaparHtml(mensajeVacio)}</p>`;
  }

  return `
    <ul class="space-y-2 max-h-72 overflow-y-auto pr-1">
      ${elegibles
        .map((itemElegible) => {
          const esMixto = itemElegible.ambito === 'ambos';
          const badgeAmbito = esMixto
            ? crearBadge('Mixto', 'marca')
            : '';
          const badgeEstado = itemElegible.ya_asignado
            ? crearBadge(`Asignado (${itemElegible.estatus_asignacion || 'Registrado'})`, 'green')
            : crearBadge('Disponible', 'sky');
          const claseBorde = itemElegible.ya_asignado
            ? 'border-slate-200 bg-white'
            : 'border-sky-200 bg-sky-50/40';

          return `
            <li class="flex flex-col gap-1.5 rounded-xl border px-3.5 py-2.5 ${claseBorde}">
              <div class="flex items-start justify-between gap-2">
                <p class="text-xs font-semibold text-zinc-900">${escaparHtml(itemElegible.tipo_beneficio || 'Beneficio')}</p>
                <div class="flex flex-wrap items-center justify-end gap-1 shrink-0">
                  ${badgeAmbito}
                  ${badgeEstado}
                </div>
              </div>
              <p class="text-[11px] text-zinc-600">
                <strong class="text-marca">${escaparHtml(itemElegible.clausula || '')}:</strong>
                ${escaparHtml(itemElegible.motivo || '')}
              </p>
            </li>
          `;
        })
        .join('')}
    </ul>
  `;
};

/**
 * Construye una tarjeta Bento individual para cada familiar con sus asignaciones y elegibilidad.
 * @param {object} familiarItem
 * @returns {string}
 */
const renderTarjetaFamiliar = (familiarItem) => {
  const badgeDiscapacidad = familiarItem.tiene_discapacidad
    ? crearBadge(
        familiarItem.discapacidad_detalle
          ? `Discapacidad: ${familiarItem.discapacidad_detalle}`
          : 'Discapacidad certificada',
        'red'
      )
    : '';

  return `
    <article class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
      <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
        <div class="flex items-center gap-3 min-w-0">
          ${renderAvatarInicialesFamiliar({ nombre: familiarItem.nombre_completo || 'Familiar', claseTamano: 'h-10 w-10' })}
          <div class="min-w-0">
            <h4 class="text-sm font-bold text-zinc-900 truncate">${escaparHtml(familiarItem.nombre_completo || 'Familiar')}</h4>
            <p class="text-xs text-zinc-500">${escaparHtml(familiarItem.cedula || 'Sin cédula')}</p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
          ${crearBadge(familiarItem.parentesco || 'Familiar', 'marca')}
          ${crearBadge(familiarItem.edad_texto || 'Sin edad', 'neutro')}
          ${badgeDiscapacidad}
        </div>
      </header>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-3">
        <div class="space-y-2">
          <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500">
            Beneficios ya asignados (${(familiarItem.asignados || []).length})
          </p>
          ${renderListaAsignados(familiarItem.asignados, 'Sin beneficios asignados a este familiar.')}
        </div>

        <div class="space-y-2">
          <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500">
            Beneficios a los que opta (${(familiarItem.elegibles || []).length})
          </p>
          ${renderListaElegibles(familiarItem.elegibles, 'No califica a beneficios familiares según edad o parentesco.')}
        </div>
      </div>
    </article>
  `;
};

/**
 * Inicializa los eventos y renderizado del modal de Consulta Integral de Beneficios y Elegibilidad.
 *
 * @param {object} opciones
 * @param {Modal} opciones.modal Instancia del modal grande de elegibilidad.
 * @param {string} opciones.selectorSelectEmpleado Selector CSS del select remoto de empleado.
 */
export const inicializarModalElegibilidadBeneficios = ({ modal, selectorSelectEmpleado }) => {
  const selectEmpleado = document.querySelector(selectorSelectEmpleado);
  const estadoVacio = document.getElementById('elegibilidad-estado-vacio');
  const estadoCargando = document.getElementById('elegibilidad-cargando');
  const bloqueContenido = document.getElementById('elegibilidad-contenido');
  const nodoCabecera = document.getElementById('elegibilidad-cabecera-empleado');
  const nodoTitularAsignados = document.getElementById('elegibilidad-titular-asignados');
  const nodoTitularElegibles = document.getElementById('elegibilidad-titular-elegibles');
  const nodoConteoTitularAsignados = document.getElementById('elegibilidad-conteo-titular-asignados');
  const nodoConteoTitularElegibles = document.getElementById('elegibilidad-conteo-titular-elegibles');
  const nodoFamiliaresLista = document.getElementById('elegibilidad-familiares-lista');
  const nodoConteoFamiliares = document.getElementById('elegibilidad-conteo-familiares');

  const mostrarEstadoVacio = () => {
    estadoVacio?.classList.remove('hidden');
    estadoCargando?.classList.add('hidden');
    bloqueContenido?.classList.add('hidden');
  };

  const consultarElegibilidad = async (empleadoId) => {
    const idNumerico = Number(empleadoId || 0);
    if (!idNumerico) {
      mostrarEstadoVacio();
      return;
    }

    estadoVacio?.classList.add('hidden');
    bloqueContenido?.classList.add('hidden');
    estadoCargando?.classList.remove('hidden');

    const respuesta = await Solicitud.get(`/api/beneficios/elegibilidad/${idNumerico}`, {
      claveCancelacion: 'consulta-elegibilidad-beneficios',
    });

    if (respuesta.aborted) return;
    estadoCargando?.classList.add('hidden');

    if (!respuesta.ok || !respuesta.data?.ok) {
      mostrarEstadoVacio();
      mostrarToast('error', respuesta.message || 'No se pudo consultar la elegibilidad de beneficios.');
      return;
    }

    const payload = respuesta.data.data || {};
    const empleado = payload.empleado || {};
    const titular = payload.titular || {};
    const familiares = Array.isArray(payload.familiares) ? payload.familiares : [];

    if (nodoCabecera) {
      nodoCabecera.innerHTML = renderCabeceraEmpleado(empleado);
    }

    const asignadosTitular = Array.isArray(titular.asignados) ? titular.asignados : [];
    const elegiblesTitular = Array.isArray(titular.elegibles) ? titular.elegibles : [];

    if (nodoConteoTitularAsignados) nodoConteoTitularAsignados.textContent = String(asignadosTitular.length);
    if (nodoConteoTitularElegibles) nodoConteoTitularElegibles.textContent = String(elegiblesTitular.length);

    if (nodoTitularAsignados) {
      nodoTitularAsignados.innerHTML = renderListaAsignados(
        asignadosTitular,
        'El trabajador no posee beneficios asignados registrados.'
      );
    }
    if (nodoTitularElegibles) {
      nodoTitularElegibles.innerHTML = renderListaElegibles(
        elegiblesTitular,
        'El trabajador no cumple requisitos activos para beneficios de titular.'
      );
    }

    if (nodoConteoFamiliares) {
      nodoConteoFamiliares.textContent = String(familiares.length);
    }
    if (nodoFamiliaresLista) {
      nodoFamiliaresLista.innerHTML = familiares.length > 0
        ? familiares.map(renderTarjetaFamiliar).join('')
        : '<p class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-6 text-center text-xs text-zinc-500">Este trabajador no tiene carga familiar registrada.</p>';
    }

    bloqueContenido?.classList.remove('hidden');
    window.lucide?.createIcons();
  };

  selectEmpleado?.addEventListener('change', (evento) => {
    consultarElegibilidad(evento.target.value);
  });

  return {
    abrirConsulta: () => {
      modal.abrir({
        alAbrir: () => {
          window.lucide?.createIcons();
        },
      });
    },
  };
};

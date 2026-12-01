import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { crearBotonAccion } from '/js/components/botones/crearBotonAccion.js';
import { crearGrupoBotones } from '/js/components/botones/crearGrupoBotones.js';
import { crearDropdownAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';
import { formatearFecha } from '/js/utils/formatearFecha.js';
import { escaparHtml, renderAvatarCircular, renderAvatarInicialesFamiliar } from '/js/utils/html.js';

const renderTextoSimple = (valor) => `<span class="font-medium text-zinc-900 whitespace-nowrap">${valor || '—'}</span>`;

const renderNombre = (nombre, fila) => {
  const avatarHtml = renderAvatarCircular({
    src: fila.foto_url || null,
    cedula: 'foto_url' in fila ? null : fila.cedula_numero || fila.cedula,
    nombre: nombre || 'Trabajador',
    claseTamano: 'h-9 w-9',
  });
  const codigoHtml = fila.codigo_empleado
    ? `<span class="block text-xs font-medium text-zinc-900">${escaparHtml(fila.codigo_empleado)}</span>`
    : '';
  const correoHtml = fila.correo
    ? `<span class="block text-xs text-zinc-500">${escaparHtml(fila.correo)}</span>`
    : '';
  const textoAcademico = [fila.nivel_academico, fila.carrera]
    .map((parte) => String(parte || '').trim())
    .filter(Boolean)
    .join(' ');
  const badgeAcademicoHtml = textoAcademico
    ? `<div class="mt-1">${crearBadge(textoAcademico, 'marca')}</div>`
    : '';

  return `
    <div class="flex items-start gap-3 min-w-60">
      ${avatarHtml}
      <div class="min-w-0">
        <span class="block font-semibold text-zinc-900">${escaparHtml(nombre || '—')}</span>
        ${codigoHtml}
        ${correoHtml}
        ${badgeAcademicoHtml}
      </div>
    </div>
  `;
};

// Recibe el objeto discapacidad y la fila; renderiza botón "Ver" si ya tiene discapacidad o "Asignar" si no.
const renderDiscapacidad = (discapacidad, fila) => {
  if (discapacidad && typeof discapacidad === 'object') {
    return crearBotonAccion({
      accion: 'ver-discapacidad',
      id: fila.empleado_id,
      etiqueta: 'Ver',
      icono: 'eye',
      variante: 'marca',
      titulo: `Ver discapacidad registrada de ${fila.nombre_completo || 'empleado'}`,
    });
  }

  return crearBotonAccion({
    accion: 'asignar-discapacidad',
    id: fila.empleado_id,
    etiqueta: 'Asignar',
    icono: 'accessibility',
    variante: 'zinc',
    titulo: `Asignar discapacidad a ${fila.nombre_completo || 'empleado'}`,
  });
};

const renderEstatus = (fila) => {
  if (Number(fila.estatus_actual) === 2) {
    return `<div class="inline-flex flex-wrap items-center justify-center gap-1">${crearBadgeEstatus('Pendiente', { estatusActual: 2 })}</div>`;
  }
  if (Number(fila.estatus_actual) === 3) {
    return `<div class="inline-flex flex-wrap items-center justify-center gap-1">${crearBadgeEstatus('Sin contratar', { estatusActual: 3 })}</div>`;
  }

  const badgePrincipal = crearBadgeEstatus(fila.estatus || 'Sin estatus', {
    estatusActual: fila.activo ? fila.estatus_actual : 0,
  });
  const badgeInactivo = fila.activo ? '' : ` ${crearBadgeEstatus('Inactivo', { estatusActual: 0 })}`;

  return `<div class="inline-flex flex-wrap items-center justify-center gap-1">${badgePrincipal}${badgeInactivo}</div>`;
};

// Función original preservada: genera los botones individuales de acciones por fila sin eliminarlos.
export const renderAcciones = (fila) => {
  if (Number(fila.estatus_actual) === 2) {
    return crearGrupoBotones([
      crearBotonAccion({
        etiqueta: 'Pendiente',
        icono: 'clock',
        variante: 'yellow',
        href: `/empleado/editar/${fila.empleado_id}`,
        titulo: `Completar documentos pendientes de ${fila.nombre_completo || 'empleado'}`,
      }),
    ]);
  }

  const btnFamiliares = crearBotonAccion({
    accion: 'familiares',
    id: fila.empleado_id,
    etiqueta: 'Familiares',
    icono: 'users',
    variante: 'marca',
    contador: fila.total_familiares ?? 0,
    titulo: `Ver familiares de ${fila.nombre_completo || 'empleado'}`,
  });

  const btnEditar = crearBotonAccion({
    etiqueta: 'Editar',
    icono: 'pencil',
    variante: 'zinc',
    href: `/empleado/editar/${fila.empleado_id}`,
    titulo: `Editar ficha de ${fila.nombre_completo || 'empleado'}`,
  });

  const btnEstado = fila.activo
    ? crearBotonAccion({
        accion: 'eliminar',
        id: fila.empleado_id,
        etiqueta: 'Eliminar',
        icono: 'trash-2',
        variante: 'red',
        titulo: `Desactivar a ${fila.nombre_completo || 'empleado'}`,
      })
    : crearBotonAccion({
        accion: 'activar',
        id: fila.empleado_id,
        etiqueta: 'Activar',
        icono: 'user-check',
        variante: 'green',
        titulo: `Activar a ${fila.nombre_completo || 'empleado'}`,
      });

  return crearGrupoBotones([btnFamiliares, btnEditar, btnEstado]);
};

// Recibe los datos de fila del empleado; genera el nuevo Dropdown con Familiares (con badge), Teléfonos, Editar y Eliminar/Activar.
const renderAccionesDropdown = (fila) => {
  if (Number(fila.estatus_actual) === 2) {
    return crearDropdownAcciones({
      etiqueta: 'Pendiente',
      icono: 'clock',
      variante: 'yellow',
      items: [
        {
          etiqueta: 'Completar expediente',
          icono: 'file-check',
          variante: 'yellow',
          href: `/empleado/editar/${fila.empleado_id}`,
          titulo: `Completar documentos pendientes de ${fila.nombre_completo || 'empleado'}`,
        },
        {
          accion: 'telefonos',
          id: fila.empleado_id,
          etiqueta: 'Teléfonos',
          icono: 'phone',
          variante: 'sky',
          titulo: `Ver teléfonos de contacto de ${fila.nombre_completo || 'empleado'}`,
        },
      ],
    });
  }

  return crearDropdownAcciones({
    etiqueta: 'Acciones',
    items: [
      {
        accion: 'familiares',
        id: fila.empleado_id,
        etiqueta: 'Familiares',
        icono: 'users',
        variante: 'marca',
        contador: fila.total_familiares ?? 0,
        titulo: `Ver familiares de ${fila.nombre_completo || 'empleado'}`,
      },
      {
        accion: 'telefonos',
        id: fila.empleado_id,
        etiqueta: 'Teléfonos',
        icono: 'phone',
        variante: 'sky',
        titulo: `Ver teléfonos de contacto de ${fila.nombre_completo || 'empleado'}`,
      },
      {
        etiqueta: 'Editar',
        icono: 'pencil',
        variante: 'zinc',
        href: `/empleado/editar/${fila.empleado_id}`,
        titulo: `Editar ficha de ${fila.nombre_completo || 'empleado'}`,
      },
      fila.activo
        ? {
            accion: 'eliminar',
            id: fila.empleado_id,
            etiqueta: 'Eliminar',
            icono: 'trash-2',
            variante: 'red',
            separadorSuperior: true,
            titulo: `Desactivar a ${fila.nombre_completo || 'empleado'}`,
          }
        : {
            accion: 'activar',
            id: fila.empleado_id,
            etiqueta: 'Activar',
            icono: 'user-check',
            variante: 'green',
            separadorSuperior: true,
            titulo: `Activar a ${fila.nombre_completo || 'empleado'}`,
          },
    ],
  });
};

export const columnasTablaEmpleados = () => [
  { data: 'cedula', name: 'cedula', defaultContent: '—', render: (valorCelda) => renderTextoSimple(valorCelda) },
  {
    data: 'nombre_completo',
    name: 'nombre_completo',
    defaultContent: '—',
    render: (valorCelda, _tipoRender, filaRegistro) => renderNombre(valorCelda, filaRegistro),
  },
  {
    data: 'edad_texto',
    name: 'edad_texto',
    className: 'text-center',
    defaultContent: '—',
    render: (valorCelda) => `<span class="text-zinc-900 whitespace-nowrap">${valorCelda || '—'}</span>`,
  },
  { data: 'cargo', name: 'cargo', defaultContent: '—', render: (valorCelda) => valorCelda || '—' },
  { data: 'departamento', name: 'departamento', defaultContent: '—', render: (valorCelda) => valorCelda || '—' },
  { data: 'dependencia', name: 'dependencia', defaultContent: '—', render: (valorCelda) => valorCelda || '—' },
  {
    data: 'discapacidad',
    name: 'discapacidad',
    orderable: false,
    searchable: false,
    className: 'text-center',
    defaultContent: '—',
    render: (valorCelda, _tipoRender, filaRegistro) => renderDiscapacidad(valorCelda, filaRegistro),
  },
  {
    data: 'estatus_actual',
    name: 'estatus_actual',
    className: 'text-center',
    defaultContent: 'Pendiente',
    render: (_valorCelda, _tipoRender, filaRegistro) => renderEstatus(filaRegistro),
  },
  {
    data: null,
    orderable: false,
    searchable: false,
    className: 'text-right',
    render: (_valorCelda, _tipoRender, filaRegistro) => renderAccionesDropdown(filaRegistro),
  },
];

const renderFilaTablaFamiliaresModal = (fam) => {
  const edadTexto = fam.edad !== null && fam.edad !== undefined ? `${fam.edad} años` : '—';
  const editarBtn = crearBotonAccion({
    etiqueta: 'Editar',
    icono: 'pencil',
    variante: 'zinc',
    href: `/empleado/familiar/editar/${fam.familia_id}`,
    titulo: `Editar a ${fam.nombre_completo || 'familiar'}`,
  });

  return `
    <tr class="hover:bg-slate-50/70 transition-colors">
      <td class="px-3.5 py-2.5 font-medium text-zinc-900 whitespace-nowrap">${fam.cedula || '—'}</td>
      <td class="px-3.5 py-2.5 font-medium text-zinc-900">
        <div class="flex items-center gap-2.5">
          ${renderAvatarInicialesFamiliar({ nombre: fam.nombre_completo, claseTamano: 'h-8 w-8' })}
          <span>${fam.nombre_completo || '—'}</span>
        </div>
      </td>
      <td class="px-3.5 py-2.5 whitespace-nowrap">${crearBadge(fam.parentesco || 'Sin definir', 'marca')}</td>
      <td class="px-3.5 py-2.5 whitespace-nowrap text-zinc-600">
        <span>${formatearFecha(fam.fecha_nacimiento)}</span>
        <span class="block text-xs text-zinc-400">${edadTexto}</span>
      </td>
      <td class="px-3.5 py-2.5 text-center whitespace-nowrap text-zinc-700">${fam.genero || '—'}</td>
      <td class="px-3.5 py-2.5 text-center whitespace-nowrap font-medium text-zinc-700">T-${fam.tomo} / F-${fam.folio}</td>
      <td class="px-3.5 py-2.5 text-right whitespace-nowrap">${editarBtn}</td>
    </tr>
  `;
};

export const renderTablaFamiliaresEmpleado = (payload, empleadoIdFallback) => {
  const empleado = payload?.empleado || {};
  const empleadoId = empleado.empleado_id || empleadoIdFallback;
  const lista = Array.isArray(payload?.data) ? payload.data : [];

  if (lista.length === 0) {
    const plantillaVacio = document.getElementById('tpl-modal-familiares-vacio');
    if (plantillaVacio instanceof HTMLTemplateElement) {
      const fragmento = plantillaVacio.content.cloneNode(true);
      const enlace = fragmento.querySelector('[data-enlace-asignar-familiar]');
      if (enlace) {
        enlace.setAttribute('href', `/empleado/registrar/familiar?empleado=${empleadoId}`);
      }
      return fragmento;
    }
    return '<p class="py-6 text-center text-sm text-zinc-500">Este trabajador no tiene familiares registrados.</p>';
  }

  const plantillaTabla = document.getElementById('tpl-modal-familiares-tabla');
  if (plantillaTabla instanceof HTMLTemplateElement) {
    const fragmento = plantillaTabla.content.cloneNode(true);
    const nodoTotal = fragmento.querySelector('[data-total-familiares]');
    const enlaceAgregar = fragmento.querySelector('[data-enlace-agregar-familiar]');
    const nodoBody = fragmento.querySelector('[data-tbody-familiares]');

    if (nodoTotal) {
      const textoDepartamento = empleado.departamento ? ` · ${empleado.departamento}` : '';
      const etiquetaRegistro = lista.length === 1 ? 'familiar registrado' : 'familiares registrados';
      nodoTotal.textContent = `${lista.length} ${etiquetaRegistro}${textoDepartamento}`;
    }
    if (enlaceAgregar) {
      enlaceAgregar.setAttribute('href', `/empleado/registrar/familiar?empleado=${empleadoId}`);
    }
    if (nodoBody) {
      nodoBody.innerHTML = lista.map(renderFilaTablaFamiliaresModal).join('');
    }
    return fragmento;
  }

  return '';
};

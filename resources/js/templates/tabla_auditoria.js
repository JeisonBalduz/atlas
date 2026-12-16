import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBotonAccion } from '/js/components/botones/crearBotonAccion.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import { escaparHtml } from '/js/utils/html.js';

const MAPA_VARIANTE_ACCION = {
  INSERT: 'green',
  UPDATE: 'yellow',
  DELETE: 'red',
};

/**
 * [COLUMNAS_AUDITORIA] Define todas las columnas reales de `public.auditoria` más la columna Empleado.
 *
 * @returns {Array<Object>}
 */
export const columnasTablaAuditoria = () => [
  {
    data: 'auditoria_id',
    defaultContent: '—',
    render: (valor) => `<span class="font-semibold text-zinc-900 whitespace-nowrap">#${Number(valor ?? 0)}</span>`,
  },
  {
    data: 'empleado_nombre',
    defaultContent: 'Sistema / BD',
    render: (valor, _tipo, fila) => {
      if (!valor) {
        return crearBadge('Sistema / BD', 'neutro');
      }
      return renderColumnaTrabajador({
        nombre: valor,
        cedula: fila.empleado_cedula || '',
        nivelAcademico: fila.nivel_academico || '',
        fotoUrl: fila.foto_url || null,
        tieneFotoUrlExplicita: 'foto_url' in fila,
      });
    },
  },
  {
    data: 'usuario_id',
    defaultContent: '—',
    render: (valor, _tipo, fila) => {
      if (!valor) {
        return '<span class="text-xs text-zinc-400">NULL</span>';
      }
      return `
        <div class="whitespace-nowrap">
          <span class="block text-xs font-semibold text-zinc-900">${escaparHtml(fila.nombre_usuario || `Usuario #${valor}`)}</span>
          <span class="block text-[11px] text-zinc-500">ID: ${Number(valor)}</span>
        </div>
      `;
    },
  },
  {
    data: 'fecha_creacion',
    defaultContent: '—',
    render: (valor, tipo, fila) => {
      if (tipo === 'sort' || tipo === 'type') return valor || '';
      return `<span class="text-xs font-medium text-zinc-700 whitespace-nowrap">${escaparHtml(fila.fecha_creacion_visual || valor || '—')}</span>`;
    },
  },
  {
    data: 'accion_realizada',
    className: 'text-center',
    defaultContent: '—',
    render: (valor) => {
      const accion = String(valor || '').toUpperCase();
      return crearBadge(accion || '—', MAPA_VARIANTE_ACCION[accion] || 'neutro');
    },
  },
  {
    data: 'codigo',
    defaultContent: '—',
    render: (valor) => `<span class="font-mono text-xs text-zinc-800 whitespace-nowrap">${escaparHtml(valor || '—')}</span>`,
  },
  {
    data: 'tabla_afectada',
    defaultContent: '—',
    render: (valor) => (valor ? crearBadge(valor, 'sky') : '<span class="text-xs text-zinc-400">—</span>'),
  },
  {
    data: 'campos_modificados',
    orderable: false,
    className: 'text-center',
    defaultContent: '—',
    render: (valor, _tipo, fila) => {
      const lista = Array.isArray(valor) ? valor : [];
      if (lista.length === 0) return '<span class="text-xs text-zinc-400">Sin campos</span>';
      return crearBotonAccion({
        accion: 'ver-campos-auditoria',
        id: String(fila.auditoria_id ?? ''),
        etiqueta: 'Ver campos',
        icono: 'columns-3',
        variante: 'zinc',
        titulo: `Ver campos modificados en auditoría #${fila.auditoria_id}`,
      });
    },
  },
  {
    data: 'ip',
    defaultContent: '—',
    render: (valor) => `<span class="font-mono text-xs text-zinc-700 whitespace-nowrap">${escaparHtml(valor || '—')}</span>`,
  },
  {
    data: 'navegador',
    defaultContent: '—',
    render: (valor) => `<span class="text-xs text-zinc-700 whitespace-nowrap">${escaparHtml(valor || '—')}</span>`,
  },
  {
    data: 'sistema_operativo',
    defaultContent: '—',
    render: (valor) => `<span class="text-xs text-zinc-600 whitespace-nowrap">${escaparHtml(valor || '—')}</span>`,
  },
  {
    data: null,
    orderable: false,
    searchable: false,
    className: 'text-right',
    render: (_valor, _tipo, fila) => {
      const tienePayload = Boolean(fila.datos_anteriores || fila.datos_nuevos || fila.datos_usuario);
      if (!tienePayload) return '<span class="text-xs text-zinc-400">Sin JSON</span>';
      return crearBotonAccion({
        accion: 'ver-json-auditoria',
        id: String(fila.auditoria_id ?? ''),
        etiqueta: 'Ver JSON',
        icono: 'code-2',
        variante: 'zinc',
        titulo: `Ver payloads completos de auditoría #${fila.auditoria_id}`,
      });
    },
  },
];

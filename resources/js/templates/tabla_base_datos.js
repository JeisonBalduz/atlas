import { crearBadge } from '/js/components/badge/crearBadge.js';
import { renderColumnaTrabajador } from '/js/components/perfil/renderColumnaTrabajador.js';
import { escaparHtml } from '/js/utils/html.js';

/**
 * [FORMATEAR_TAMANO] Convierte bytes a KB o MB legible.
 *
 * @param {number} bytes
 * @returns {string}
 */
const formatearTamano = (bytes) => {
  const num = Number(bytes || 0);
  if (num <= 0) return '0 B';
  if (num < 1024) return `${num} B`;
  const kb = num / 1024;
  if (kb < 1024) return `${kb.toFixed(1)} KB`;
  return `${(kb / 1024).toFixed(2)} MB`;
};

/**
 * [COLUMNAS_HISTORIAL_BD] Columnas DataTables para `public.historial_respaldos`.
 *
 * @returns {Array<Object>}
 */
export const columnasTablaBaseDatos = () => [
  {
    data: 'creado_en',
    defaultContent: '—',
    render: (valor, tipo, fila) => {
      if (tipo === 'sort' || tipo === 'type') return valor || '';
      return `<span class="text-xs font-medium text-zinc-800 whitespace-nowrap">${escaparHtml(fila.creado_en_visual || valor || '—')}</span>`;
    },
  },
  {
    data: 'nombre_completo',
    defaultContent: 'Sistema',
    render: (valor, _tipo, fila) =>
      renderColumnaTrabajador({
        nombre: valor || fila.nombre_usuario || 'Sistema',
        cedula: fila.cedula || fila.nombre_usuario || '',
        nivelAcademico: fila.nivel_academico || '',
        fotoUrl: fila.foto_url || null,
        tieneFotoUrlExplicita: 'foto_url' in fila,
      }),
  },
  {
    data: 'tipo_operacion',
    className: 'text-center',
    defaultContent: 'RESPALDO',
    render: (valor) => {
      const esRespaldo = String(valor || '').toUpperCase() === 'RESPALDO';
      return crearBadge(esRespaldo ? 'RESPALDO' : 'RESTAURACIÓN', esRespaldo ? 'sky' : 'yellow');
    },
  },
  {
    data: 'formato',
    className: 'text-center',
    defaultContent: '.sql',
    render: (valor) => {
      const esSql = String(valor || '').toLowerCase() === '.sql';
      return crearBadge(valor || '.sql', esSql ? 'marca' : 'neutro');
    },
  },
  {
    data: 'nombre_archivo',
    defaultContent: '—',
    render: (valor) => `<span class="font-mono text-xs text-zinc-700 break-all">${escaparHtml(valor || '—')}</span>`,
  },
  {
    data: 'tamano_bytes',
    className: 'text-right',
    defaultContent: '0 B',
    render: (valor, tipo) => {
      if (tipo === 'sort' || tipo === 'type') return Number(valor || 0);
      return `<span class="text-xs font-semibold text-zinc-900 whitespace-nowrap">${formatearTamano(valor)}</span>`;
    },
  },
];

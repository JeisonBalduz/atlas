import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBotonAccion } from '/js/components/botones/crearBotonAccion.js';
import { crearGrupoBotones } from '/js/components/botones/crearGrupoBotones.js';

/**
 * Define la configuración de columnas, filtros y campos del formulario modal
 * para los 25 catálogos de Tabla Maestra.
 */
export const construirConfigCatalogos = (estadosMapa) => ({
  estatus: {
    titulo: 'Catálogo de Estatus',
    claveId: 'estatus_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'estatus', etiqueta: 'Nombre del estatus', tipo: 'text', requerido: true, maximo: 50 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  dependencias: {
    titulo: 'Catálogo de Dependencias',
    claveId: 'dependencia_id',
    tieneActivo: true,
    filtros: { estado: true, activo: true },
    campos: [
      { nombre: 'dependencia', etiqueta: 'Nombre de la dependencia', tipo: 'text', requerido: true, maximo: 100 },
      { nombre: 'codigo', etiqueta: 'Código', tipo: 'text', requerido: true, maximo: 20 },
      { nombre: 'estado_id', etiqueta: 'Estado', tipo: 'select', opciones: estadosMapa, requerido: true },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  departamentos: {
    titulo: 'Catálogo de Departamentos',
    claveId: 'departamento_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'departamento', etiqueta: 'Nombre del departamento', tipo: 'text', requerido: true, maximo: 100 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  cargo: {
    titulo: 'Catálogo de Cargos',
    claveId: 'cargo_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'cargo', etiqueta: 'Nombre del cargo', tipo: 'text', requerido: true, maximo: 50 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  nivel_academicos: {
    titulo: 'Catálogo de Niveles Académicos',
    claveId: 'nivel_academico_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'nivel_academico', etiqueta: 'Nivel académico', tipo: 'text', requerido: true, maximo: 100 },
      { nombre: 'jerarquia', etiqueta: 'Jerarquía (número entero)', tipo: 'number', requerido: true },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  carrera: {
    titulo: 'Catálogo de Carreras',
    claveId: 'carrera_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'carrera', etiqueta: 'Nombre de la carrera', tipo: 'text', requerido: true, maximo: 150 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  estados: {
    titulo: 'Catálogo de Estados',
    claveId: 'estado_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'estado', etiqueta: 'Nombre del estado', tipo: 'text', requerido: true, maximo: 100 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  municipios: {
    titulo: 'Catálogo de Municipios',
    claveId: 'municipio_id',
    tieneActivo: true,
    filtros: { estado: true, activo: true },
    campos: [
      { nombre: 'municipio', etiqueta: 'Nombre del municipio', tipo: 'text', requerido: true, maximo: 100 },
      { nombre: 'estado_id', etiqueta: 'Estado', tipo: 'select', opciones: estadosMapa, requerido: true },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  parroquias: {
    titulo: 'Catálogo de Parroquias',
    claveId: 'parroquia_id',
    tieneActivo: true,
    filtros: { estado: true, municipio: true, activo: true },
    campos: [
      { nombre: 'parroquia', etiqueta: 'Nombre de la parroquia', tipo: 'text', requerido: true, maximo: 100 },
      { nombre: 'estado_id', etiqueta: 'Estado', tipo: 'select', opciones: estadosMapa, requerido: false, soloFiltroModal: true },
      { nombre: 'municipio_id', etiqueta: 'Municipio', tipo: 'select', opciones: {}, requerido: true },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  ciudades: {
    titulo: 'Catálogo de Ciudades',
    claveId: 'ciudad_id',
    tieneActivo: false,
    filtros: { estado: true },
    campos: [
      { nombre: 'ciudad', etiqueta: 'Nombre de la ciudad', tipo: 'text', requerido: true, maximo: 200 },
      { nombre: 'estado_id', etiqueta: 'Estado', tipo: 'select', opciones: estadosMapa, requerido: true },
      { nombre: 'capital', etiqueta: '¿Es capital?', tipo: 'checkbox', requerido: false, valorDefecto: false, textoActivo: 'Capital', textoInactivo: 'No' },
    ],
  },
  estado_civil: {
    titulo: 'Catálogo de Estado Civil',
    claveId: 'estado_civil_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'estado_civil', etiqueta: 'Estado civil', tipo: 'text', requerido: true, maximo: 50 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  tipo_permisos: {
    titulo: 'Catálogo de Tipos de Permiso',
    claveId: 'tppermiso_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'permiso', etiqueta: 'Tipo de permiso', tipo: 'text', requerido: true, maximo: 100 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  tipo_reposos: {
    titulo: 'Catálogo de Tipos de Reposo',
    claveId: 'tpreposo_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'reposo', etiqueta: 'Tipo de reposo médico', tipo: 'text', requerido: true, maximo: 100 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  tipo_institucion_emisora: {
    titulo: 'Catálogo de Instituciones Emisoras',
    claveId: 'tpinstitucion_emisora_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'institucion', etiqueta: 'Nombre de la institución', tipo: 'text', requerido: true, maximo: 100 },
    ],
  },
  tipo_documentos: {
    titulo: 'Catálogo de Tipos de Documento',
    claveId: 'tpdocumentos_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'tipo_documentos', etiqueta: 'Tipo de documento', tipo: 'text', requerido: true, maximo: 150 },
    ],
  },
  tipo_parentesco: {
    titulo: 'Catálogo de Tipos de Parentesco',
    claveId: 'parentesco_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'parentesco', etiqueta: 'Nombre del parentesco', tipo: 'text', requerido: true, maximo: 50 },
    ],
  },
  tipo_beneficios: {
    titulo: 'Catálogo de Tipos de Beneficio',
    claveId: 'tpbeneficio_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'tipo_beneficio', etiqueta: 'Nombre del beneficio', tipo: 'text', requerido: true, maximo: 100 },
    ],
  },
  tipo_discapacidad: {
    titulo: 'Catálogo de Tipos de Discapacidad',
    claveId: 'tpdiscapacidad_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'tipo_discapacidad', etiqueta: 'Tipo de discapacidad', tipo: 'text', requerido: true, maximo: 100 },
    ],
  },
  grado_discapacidad: {
    titulo: 'Catálogo de Grados de Discapacidad',
    claveId: 'gradodisca_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'nombre_gradodis', etiqueta: 'Grado de discapacidad', tipo: 'text', requerido: true, maximo: 100 },
      { nombre: 'porcentaje_min', etiqueta: 'Porcentaje mínimo (%)', tipo: 'number', requerido: true, min: 0, max: 100, step: '0.01' },
      { nombre: 'porcentaje_max', etiqueta: 'Porcentaje máximo (%)', tipo: 'number', requerido: true, min: 0, max: 100, step: '0.01' },
    ],
  },
  tipo_patologias: {
    titulo: 'Catálogo de Tipos de Patología',
    claveId: 'tppatologia_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'tipo_patologia', etiqueta: 'Nombre de la patología', tipo: 'text', requerido: true, maximo: 100 },
    ],
  },
  tipo_egresos: {
    titulo: 'Catálogo de Tipos de Egreso',
    claveId: 'tpegreso_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'tipo_egreso', etiqueta: 'Tipo de egreso', tipo: 'text', requerido: true, maximo: 200 },
      { nombre: 'descripcion', etiqueta: 'Descripción', tipo: 'textarea', requerido: true },
    ],
  },
  tipo_movimientos: {
    titulo: 'Catálogo de Tipos de Movimiento',
    claveId: 'tpmovimiento_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'tipo_movimiento', etiqueta: 'Tipo de movimiento', tipo: 'text', requerido: true, maximo: 100 },
    ],
  },
  tipo_sanciones: {
    titulo: 'Catálogo de Tipos de Sanción',
    claveId: 'tpsanciones_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'tipo_sancion', etiqueta: 'Tipo de sanción', tipo: 'text', requerido: true, maximo: 100 },
    ],
  },
  tipo_tramite: {
    titulo: 'Catálogo de Tipos de Trámite',
    claveId: 'tptramite_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'tipo_tramite', etiqueta: 'Tipo de trámite', tipo: 'text', requerido: true, maximo: 100 },
    ],
  },
  dias_feriados: {
    titulo: 'Catálogo de Días Feriados',
    claveId: 'feriado_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'descripcion', etiqueta: 'Descripción', tipo: 'text', requerido: true, maximo: 150 },
      {
        nombre: 'tipo',
        etiqueta: 'Tipo',
        tipo: 'select',
        requerido: true,
        opciones: {
          Nacional: 'Nacional',
          'Contractual INCES': 'Contractual INCES',
          Móvil: 'Móvil',
          Regional: 'Regional',
        },
      },
      { nombre: 'es_recurrente', etiqueta: '¿Es recurrente cada año?', tipo: 'checkbox', requerido: false, valorDefecto: false, textoActivo: 'Recurrente', textoInactivo: 'Fecha única' },
      { nombre: 'fecha', etiqueta: 'Fecha específica', tipo: 'date', requerido: false },
      { nombre: 'mes', etiqueta: 'Mes (1-12)', tipo: 'number', requerido: false, min: 1, max: 12 },
      { nombre: 'dia', etiqueta: 'Día (1-31)', tipo: 'number', requerido: false, min: 1, max: 31 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
});

export const construirColumnasCatalogo = (config, estadosMapa) => {
  const cols = config.campos.map((campo) => {
    if (campo.tipo === 'checkbox') {
      const esActivoCol = campo.nombre === 'activo';
      const etiquetaCol = esActivoCol ? 'Estado' : campo.etiqueta;
      const textoSi = campo.textoActivo || 'Activo';
      const textoNo = campo.textoInactivo || 'Inactivo';
      const varSi = esActivoCol ? 'green' : 'sky';
      const varNo = esActivoCol ? 'red' : 'neutro';

      return {
        data: campo.nombre,
        title: etiquetaCol,
        className: 'text-center',
        render: (valor) => crearBadge(valor ? textoSi : textoNo, valor ? varSi : varNo),
      };
    }

    if (campo.nombre === 'municipio_id') {
      return {
        data: null,
        title: 'Municipio',
        render: (_valor, _tipo, fila) => fila?.municipio?.municipio || 'Sin asignar',
      };
    }

    if (campo.nombre === 'estado_id') {
      return {
        data: null,
        title: 'Estado',
        render: (_valor, _tipo, fila) =>
          fila?.estado?.estado ||
          fila?.municipio?.estado?.estado ||
          estadosMapa[String(fila?.estado_id)] ||
          'Sin asignar',
      };
    }

    if (campo.tipo === 'date') {
      return {
        data: campo.nombre,
        title: campo.etiqueta,
        render: (valor) => (valor ? String(valor).slice(0, 10) : '—'),
      };
    }

    return {
      data: campo.nombre,
      title: campo.etiqueta,
      render: (valor) => valor ?? '—',
    };
  });

  cols.push({
    data: null,
    title: 'Acciones',
    orderable: false,
    searchable: false,
    className: 'text-right',
    render: (_datos, _tipo, fila) => {
      let botonAccionSecundaria = '';

      if (config.tieneActivo === false) {
        botonAccionSecundaria = crearBotonAccion({
          accion: 'eliminar',
          id: fila[config.claveId],
          etiqueta: 'Eliminar',
          icono: 'trash-2',
          variante: 'red',
        });
      } else {
        const esInactivo = fila.activo === false;
        botonAccionSecundaria = esInactivo
          ? crearBotonAccion({
              accion: 'activar',
              id: fila[config.claveId],
              etiqueta: 'Activar',
              icono: 'check-circle',
              variante: 'green',
            })
          : crearBotonAccion({
              accion: 'eliminar',
              id: fila[config.claveId],
              etiqueta: 'Desactivar',
              icono: 'ban',
              variante: 'red',
            });
      }

      return crearGrupoBotones([
        crearBotonAccion({
          accion: 'editar',
          id: fila[config.claveId],
          etiqueta: 'Editar',
          icono: 'pencil',
          variante: 'zinc',
        }),
        botonAccionSecundaria,
      ]);
    },
  });

  return cols;
};

export const renderTablaVaciaCatalogo = (columnas) => {
  const encabezadosHtml = columnas
    .map((col) => `<th class="${col.className || ''}">${col.title}</th>`)
    .join('');

  return `
    <table id="tabla-catalogo" class="w-full text-sm text-left">
      <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-500 bg-slate-50">
        <tr>${encabezadosHtml}</tr>
      </thead>
      <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
    </table>
  `;
};

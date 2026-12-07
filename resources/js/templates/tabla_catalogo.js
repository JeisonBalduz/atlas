import { crearBadge } from '/js/components/badge/crearBadge.js';
import { crearBadgeEstatus } from '/js/components/badge/crearBadgeEstatus.js';
import { crearDropdownAcciones } from '/js/components/dropdown/crearDropdownAcciones.js';

/**
 * Define la configuración de columnas, filtros y campos del formulario modal
 * para las 25 tablas maestras institucionales.
 */
export const construirConfigCatalogos = (estadosMapa) => ({
  estatus: {
    titulo: 'Tabla Maestra de Estatus',
    claveId: 'estatus_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'estatus', etiqueta: 'Nombre del estatus', tipo: 'text', requerido: true, maximo: 50 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  dependencias: {
    titulo: 'Tabla Maestra de Dependencias',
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
    titulo: 'Tabla Maestra de Departamentos',
    claveId: 'departamento_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'departamento', etiqueta: 'Nombre del departamento', tipo: 'text', requerido: true, maximo: 100 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  cargo: {
    titulo: 'Tabla Maestra de Cargos',
    claveId: 'cargo_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'cargo', etiqueta: 'Nombre del cargo', tipo: 'text', requerido: true, maximo: 50 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  nivel_academicos: {
    titulo: 'Tabla Maestra de Niveles Académicos',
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
    titulo: 'Tabla Maestra de Carreras',
    claveId: 'carrera_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'carrera', etiqueta: 'Nombre de la carrera', tipo: 'text', requerido: true, maximo: 150 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  estados: {
    titulo: 'Tabla Maestra de Estados',
    claveId: 'estado_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'estado', etiqueta: 'Nombre del estado', tipo: 'text', requerido: true, maximo: 100 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  municipios: {
    titulo: 'Tabla Maestra de Municipios',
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
    titulo: 'Tabla Maestra de Parroquias',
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
    titulo: 'Tabla Maestra de Ciudades',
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
    titulo: 'Tabla Maestra de Estado Civil',
    claveId: 'estado_civil_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'estado_civil', etiqueta: 'Estado civil', tipo: 'text', requerido: true, maximo: 50 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  tipo_permisos: {
    titulo: 'Tabla Maestra de Tipos de Permiso',
    claveId: 'tppermiso_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'permiso', etiqueta: 'Tipo de permiso', tipo: 'text', requerido: true, maximo: 100 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  tipo_reposos: {
    titulo: 'Tabla Maestra de Tipos de Reposo',
    claveId: 'tpreposo_id',
    tieneActivo: true,
    filtros: { activo: true },
    campos: [
      { nombre: 'reposo', etiqueta: 'Tipo de reposo médico', tipo: 'text', requerido: true, maximo: 100 },
      { nombre: 'activo', etiqueta: 'Registro activo', tipo: 'checkbox', requerido: false, valorDefecto: true },
    ],
  },
  tipo_institucion_emisora: {
    titulo: 'Tabla Maestra de Instituciones Emisoras',
    claveId: 'tpinstitucion_emisora_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'institucion', etiqueta: 'Nombre de la institución', tipo: 'text', requerido: true, maximo: 100 },
    ],
  },
  tipo_documentos: {
    titulo: 'Tabla Maestra de Tipos de Documento',
    claveId: 'tpdocumentos_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'tipo_documentos', etiqueta: 'Tipo de documento', tipo: 'text', requerido: true, maximo: 150 },
    ],
  },
  tipo_parentesco: {
    titulo: 'Tabla Maestra de Tipos de Parentesco',
    claveId: 'parentesco_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'parentesco', etiqueta: 'Nombre del parentesco', tipo: 'text', requerido: true, maximo: 50 },
    ],
  },
  tipo_beneficios: {
    titulo: 'Tabla Maestra de Tipos de Beneficio',
    claveId: 'tpbeneficio_id',
    tieneActivo: true,
    campoActivo: 'estatus',
    filtros: { activo: true },
    campos: [
      { nombre: 'tipo_beneficio', etiqueta: 'Nombre del beneficio', tipo: 'text', requerido: true, maximo: 100 },
      {
        nombre: 'destinatario',
        etiqueta: 'Destinatario',
        tipo: 'select',
        requerido: true,
        opciones: {
          empleado: 'Solo Empleados',
          familiar: 'Solo Familiares',
          ambos: 'Ambos (Empleado y Familiar)',
        },
      },
      {
        nombre: 'estatus',
        etiqueta: 'Registro activo',
        tituloColumna: 'Estatus',
        tipo: 'checkbox',
        requerido: false,
        valorDefecto: true,
      },
    ],
  },
  tipo_discapacidad: {
    titulo: 'Tabla Maestra de Tipos de Discapacidad',
    claveId: 'tpdiscapacidad_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'tipo_discapacidad', etiqueta: 'Tipo de discapacidad', tipo: 'text', requerido: true, maximo: 100 },
    ],
  },
  grado_discapacidad: {
    titulo: 'Tabla Maestra de Grados de Discapacidad',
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
    titulo: 'Tabla Maestra de Tipos de Patología',
    claveId: 'tppatologia_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'tipo_patologia', etiqueta: 'Nombre de la patología', tipo: 'text', requerido: true, maximo: 100 },
    ],
  },
  tipo_egresos: {
    titulo: 'Tabla Maestra de Tipos de Egreso',
    claveId: 'tpegreso_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'tipo_egreso', etiqueta: 'Tipo de egreso', tipo: 'text', requerido: true, maximo: 200 },
      { nombre: 'descripcion', etiqueta: 'Descripción', tipo: 'textarea', requerido: true },
    ],
  },
  tipo_movimientos: {
    titulo: 'Tabla Maestra de Tipos de Movimiento',
    claveId: 'tpmovimiento_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'tipo_movimiento', etiqueta: 'Tipo de movimiento', tipo: 'text', requerido: true, maximo: 100 },
    ],
  },
  tipo_sanciones: {
    titulo: 'Tabla Maestra de Tipos de Sanción',
    claveId: 'tpsanciones_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'tipo_sancion', etiqueta: 'Tipo de sanción', tipo: 'text', requerido: true, maximo: 100 },
    ],
  },
  tipo_tramite: {
    titulo: 'Tabla Maestra de Tipos de Trámite',
    claveId: 'tptramite_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'tipo_tramite', etiqueta: 'Tipo de trámite', tipo: 'text', requerido: true, maximo: 100 },
    ],
  },
  dias_feriados: {
    titulo: 'Tabla Maestra de Días Feriados',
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
  parametros_sistema: {
    titulo: 'Tabla Maestra de Parámetros del Sistema',
    claveId: 'parametro_id',
    tieneActivo: false,
    filtros: {},
    campos: [
      { nombre: 'nombre', etiqueta: 'Parámetro', tipo: 'text', requerido: true, maximo: 150 },
      { nombre: 'clave', etiqueta: 'Clave interna', tipo: 'text', requerido: true, maximo: 100 },
      { nombre: 'valor', etiqueta: 'Valor configurado', tipo: 'text', requerido: true, maximo: 255 },
      { nombre: 'descripcion', etiqueta: 'Descripción', tipo: 'textarea', requerido: false, maximo: 255 },
    ],
  },
});

export const construirColumnasCatalogo = (config, estadosMapa) => {
  const cols = config.campos.map((campo) => {
    if (campo.tipo === 'checkbox') {
      const esActivoCol = campo.nombre === 'activo' || campo.nombre === 'estatus';
      const etiquetaCol = campo.tituloColumna || (esActivoCol ? (campo.nombre === 'estatus' ? 'Estatus' : 'Estado') : campo.etiqueta);
      const textoSi = campo.textoActivo || 'Activo';
      const textoNo = campo.textoInactivo || 'Inactivo';
      const varSi = esActivoCol ? 'green' : 'sky';
      const varNo = esActivoCol ? 'red' : 'neutro';

      return {
        data: campo.nombre,
        title: etiquetaCol,
        className: 'text-center',
        defaultContent: esActivoCol ? crearBadgeEstatus(textoSi, { estatusActual: 1 }) : crearBadge(textoNo, varNo),
        render: (valor) => {
          const marcado =
            esActivoCol && (valor === undefined || valor === null)
              ? true
              : Number(valor) === 1 || valor === true || valor === 'true';
          return esActivoCol
            ? crearBadgeEstatus(marcado ? textoSi : textoNo, { estatusActual: marcado ? 1 : 0 })
            : crearBadge(marcado ? textoSi : textoNo, marcado ? varSi : varNo);
        },
      };
    }

    if (campo.nombre === 'municipio_id') {
      return {
        data: null,
        title: 'Municipio',
        defaultContent: 'Sin asignar',
        render: (_valorCelda, _tipoRender, filaRegistro) => filaRegistro?.municipio?.municipio || 'Sin asignar',
      };
    }

    if (campo.nombre === 'estado_id') {
      return {
        data: null,
        title: 'Estado',
        defaultContent: 'Sin asignar',
        render: (_valorCelda, _tipoRender, filaRegistro) =>
          filaRegistro?.estado?.estado ||
          filaRegistro?.municipio?.estado?.estado ||
          estadosMapa[String(filaRegistro?.estado_id)] ||
          'Sin asignar',
      };
    }

    if (campo.tipo === 'date') {
      return {
        data: campo.nombre,
        title: campo.etiqueta,
        defaultContent: '—',
        render: (valorCelda) => (valorCelda ? String(valorCelda).slice(0, 10) : '—'),
      };
    }

    if (campo.nombre === 'destinatario') {
      const etiquetasDestinatario = {
        empleado: { texto: 'Solo Empleados', variante: 'marca' },
        familiar: { texto: 'Solo Familiares', variante: 'sky' },
        ambos: { texto: 'Ambos', variante: 'green' },
      };
      return {
        data: campo.nombre,
        title: campo.etiqueta,
        className: 'text-center',
        defaultContent: 'ambos',
        render: (valorCelda) => {
          const clave = String(valorCelda || 'ambos').toLowerCase();
          const meta = etiquetasDestinatario[clave] || { texto: clave, variante: 'neutro' };
          return crearBadge(meta.texto, meta.variante);
        },
      };
    }

    return {
      data: campo.nombre,
      title: campo.etiqueta,
      defaultContent: '—',
      render: (valorCelda) => valorCelda ?? '—',
    };
  });

  cols.push({
    data: null,
    title: 'Acciones',
    orderable: false,
    searchable: false,
    className: 'text-right',
    render: (_datos, _tipo, fila) => {
      let itemAccionSecundaria = null;

      if (config.tieneActivo === false) {
        itemAccionSecundaria = {
          accion: 'eliminar',
          id: fila[config.claveId],
          etiqueta: 'Eliminar',
          icono: 'trash-2',
          variante: 'red',
          separadorSuperior: true,
        };
      } else {
        const campoActivo = config.campoActivo || 'activo';
        const valorActivo = fila[campoActivo];
        const esInactivo = valorActivo === false || Number(valorActivo) === 0;
        itemAccionSecundaria = esInactivo
          ? {
              accion: 'activar',
              id: fila[config.claveId],
              etiqueta: 'Activar',
              icono: 'check-circle',
              variante: 'green',
              separadorSuperior: true,
            }
          : {
              accion: 'eliminar',
              id: fila[config.claveId],
              etiqueta: 'Desactivar',
              icono: 'ban',
              variante: 'red',
              separadorSuperior: true,
            };
      }

      return crearDropdownAcciones({
        etiqueta: 'Acciones',
        items: [
          {
            accion: 'editar',
            id: fila[config.claveId],
            etiqueta: 'Editar',
            icono: 'pencil',
            variante: 'zinc',
          },
          itemAccionSecundaria,
        ],
      });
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
      <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
        <tr>${encabezadosHtml}</tr>
      </thead>
      <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
    </table>
  `;
};

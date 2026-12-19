/**
 * Normaliza el valor crudo de un elemento de filtro (select, input o controlador de fecha doble).
 * Retorna `null` si está vacío o coincide con el valor por defecto ignorado.
 *
 * @param {HTMLElement|{ obtenerIso?: Function }|string|null} elementoFiltro
 * @param {string} [valorIgnorado='todos']
 * @returns {string|null}
 */
const normalizarValorFiltro = (elementoFiltro, valorIgnorado = 'todos') => {
  if (!elementoFiltro) return null;

  let valorCrudo = '';
  if (typeof elementoFiltro === 'string') {
    valorCrudo = elementoFiltro;
  } else if (typeof elementoFiltro.obtenerIso === 'function') {
    valorCrudo = elementoFiltro.obtenerIso();
  } else {
    valorCrudo = elementoFiltro.value ?? '';
  }

  const valorLimpio = String(valorCrudo ?? '').trim();
  if (!valorLimpio || (valorIgnorado !== '' && valorLimpio === valorIgnorado)) {
    return null;
  }
  return valorLimpio;
};

/** Lee y normaliza el filtro de cargo de empleados. */
export const obtenerFiltroCargo = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro de estatus laboral del empleado. */
export const obtenerFiltroEstatus = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro de dependencia administrativa. */
export const obtenerFiltroDependencia = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro de departamento administrativo. */
export const obtenerFiltroDepartamento = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro de nivel académico. */
export const obtenerFiltroNivelAcademico = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro de carrera académica. */
export const obtenerFiltroCarrera = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro de estado en nómina (estatus_actual) del empleado. */
export const obtenerFiltroActivo = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro booleano activo/inactivo de Tablas Maestras. */
export const obtenerFiltroActivoCatalogo = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro de empleado titular en carga familiar. */
export const obtenerFiltroEmpleado = (elementoSelect) => normalizarValorFiltro(elementoSelect, '');

/** Lee y normaliza el filtro de parentesco en carga familiar. */
export const obtenerFiltroParentesco = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro de género en carga familiar. */
export const obtenerFiltroGenero = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro por rango de edad en carga familiar. */
export const obtenerFiltroEdad = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro de condición de discapacidad en carga familiar. */
export const obtenerFiltroDiscapacidad = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro por tipo de beneficiario en precarga de beneficios. */
export const obtenerFiltroTipoPersona = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro por tipo de beneficio en precarga de beneficios. */
export const obtenerFiltroBeneficio = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro geográfico por estado en Tablas Maestras. */
export const obtenerFiltroEstadoGeografico = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro geográfico por municipio en Tablas Maestras. */
export const obtenerFiltroMunicipio = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro de fecha en formato ISO (ej. control de asistencia). */
export const obtenerFiltroFecha = (controladorFecha) => normalizarValorFiltro(controladorFecha, '');

/** Lee y normaliza el filtro de estatus textual (ej. beneficios y vacaciones). */
export const obtenerFiltroEstatusTexto = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro por año en detalles de vacaciones. */
export const obtenerFiltroAnio = (elementoSelect) => normalizarValorFiltro(elementoSelect);

/** Lee y normaliza el filtro de tipo de ausencia (Permiso / Reposo) desde un valor o botón activo. */
export const obtenerFiltroTipoAusencia = (elementoOValor) => {
  const valor = typeof elementoOValor === 'object' && elementoOValor !== null
    ? elementoOValor.dataset?.filtroTipo ?? elementoOValor.value ?? ''
    : elementoOValor;
  return normalizarValorFiltro(String(valor ?? ''));
};

/** Lee y normaliza el filtro de estado de cuenta de usuario (Activo / Desactivado). */
export const obtenerFiltroEstadoUsuario = (elementoOValor) => {
  const valor = typeof elementoOValor === 'object' && elementoOValor !== null
    ? elementoOValor.dataset?.filtroEstado ?? elementoOValor.value ?? ''
    : elementoOValor;
  return normalizarValorFiltro(String(valor ?? ''));
};

const DESCRIPTORES_FILTROS = {
  cargo: { parametro: 'cargo_id', lector: obtenerFiltroCargo },
  estatus: { parametro: 'estatus_id', lector: obtenerFiltroEstatus },
  dependencia: { parametro: 'dependencia_id', lector: obtenerFiltroDependencia },
  departamento: { parametro: 'departamento_id', lector: obtenerFiltroDepartamento },
  nivelAcademico: { parametro: 'nivel_academico_id', lector: obtenerFiltroNivelAcademico },
  carrera: { parametro: 'carrera_id', lector: obtenerFiltroCarrera },
  estatusActual: { parametro: 'estatus_actual', lector: obtenerFiltroActivo },
  activo: { parametro: 'activo', lector: obtenerFiltroActivoCatalogo },
  empleado: { parametro: 'empleado_id', lector: obtenerFiltroEmpleado },
  parentesco: { parametro: 'parentesco_id', lector: obtenerFiltroParentesco },
  genero: { parametro: 'genero', lector: obtenerFiltroGenero },
  edad: { parametro: 'rango_edad', lector: obtenerFiltroEdad },
  discapacidad: { parametro: 'con_discapacidad', lector: obtenerFiltroDiscapacidad },
  tipoPersona: { parametro: 'tipo_persona', lector: obtenerFiltroTipoPersona },
  beneficio: { parametro: 'beneficio_id', lector: obtenerFiltroBeneficio },
  estado: { parametro: 'estado_id', lector: obtenerFiltroEstadoGeografico },
  municipio: { parametro: 'municipio_id', lector: obtenerFiltroMunicipio },
  fecha: { parametro: 'fecha', lector: obtenerFiltroFecha },
  fechaInicio: { parametro: 'fecha_inicio', lector: obtenerFiltroFecha },
  fechaFin: { parametro: 'fecha_fin', lector: obtenerFiltroFecha },
  parentescoBeneficio: { parametro: 'parentesco_id', lector: obtenerFiltroParentesco },
  estatusTexto: { parametro: 'estatus', lector: obtenerFiltroEstatusTexto },
  anio: { parametro: 'anio', lector: obtenerFiltroAnio },
  modalidad: { parametro: 'modalidad', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  turno: { parametro: 'turno', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  tipoAusencia: { parametro: 'tipo_ausencia', lector: obtenerFiltroTipoAusencia },
  estadoUsuario: { parametro: 'estado_usuario', lector: obtenerFiltroEstadoUsuario },
  edadMin: { parametro: 'edad_min', lector: (elementoInput) => normalizarValorFiltro(elementoInput, '') },
  edadMax: { parametro: 'edad_max', lector: (elementoInput) => normalizarValorFiltro(elementoInput, '') },
  usuarioAuditoria: { parametro: 'usuario_id', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  accionAuditoria: { parametro: 'accion_realizada', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  tablaAuditoria: { parametro: 'tabla_afectada', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  tipoOperacionBd: { parametro: 'tipo_operacion', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  formatoBd: { parametro: 'formato', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  usuarioJefatura: { parametro: 'usuario_jefatura_id', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  tipoJubilacion: { parametro: 'tipo_jubilacion', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  feVidaVigente: { parametro: 'fe_vida_vigente', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  categoriaEgreso: { parametro: 'categoria_egreso', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  tipoEgreso: { parametro: 'tpegreso_id', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  estatusFlujo: { parametro: 'estatus_flujo', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  tipoTraslado: { parametro: 'tipo_traslado', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  estatusTraslado: { parametro: 'estatus_traslado', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  moduloMovimiento: { parametro: 'modulo', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
  remunerable: { parametro: 'remunerable', lector: (elementoSelect) => normalizarValorFiltro(elementoSelect) },
};

/**
 * Lee y normaliza en un único objeto limpio todos los filtros activos que utiliza una vista.
 * Recibe un mapa con únicamente las constantes DOM o valores de los filtros presentes en esa vista.
 *
 * @param {Record<string, unknown>} [mapaElementos={}]
 * @returns {Record<string, string>}
 */
export const leerFiltros = (mapaElementos = {}) => {
  const filtrosActivos = {};

  Object.entries(mapaElementos).forEach(([claveFiltro, elementoFiltro]) => {
    const descriptor = DESCRIPTORES_FILTROS[claveFiltro];
    if (!descriptor) return;

    const valorNormalizado = descriptor.lector(elementoFiltro);
    if (valorNormalizado !== null) {
      filtrosActivos[descriptor.parametro] = valorNormalizado;
    }
  });

  return filtrosActivos;
};

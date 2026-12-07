-- Capa 2A: Tablas independientes — Catálogos maestros
-- +migrate Up

-- Tabla: cargo
CREATE TABLE IF NOT EXISTS public.cargo (
    cargo_id INTEGER GENERATED ALWAYS AS IDENTITY,
    cargo VARCHAR(50) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT true,
    CONSTRAINT cargo_pkey PRIMARY KEY (cargo_id),
    CONSTRAINT cargo_activo_not_null NOT NULL activo,
    CONSTRAINT cargo_cargo_not_null NOT NULL cargo,
    CONSTRAINT cargo_id_cargo_not_null NOT NULL cargo_id
);

-- Tabla: carrera
CREATE TABLE IF NOT EXISTS public.carrera (
    carrera_id INTEGER GENERATED ALWAYS AS IDENTITY,
    carrera VARCHAR(150) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT true,
    CONSTRAINT carrera_pkey PRIMARY KEY (carrera_id),
    CONSTRAINT carrera_nombre_key UNIQUE (carrera),
    CONSTRAINT carrera_activo_not_null NOT NULL activo,
    CONSTRAINT carrera_carrera_id_not_null NOT NULL carrera_id,
    CONSTRAINT carrera_nombre_not_null NOT NULL carrera
);

-- Tabla: departamentos
CREATE TABLE IF NOT EXISTS public.departamentos (
    departamento_id INTEGER GENERATED ALWAYS AS IDENTITY,
    departamento VARCHAR(100) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT true,
    CONSTRAINT departamento_pkey PRIMARY KEY (departamento_id),
    CONSTRAINT departamento_activo_not_null NOT NULL activo,
    CONSTRAINT departamento_departamento_not_null NOT NULL departamento,
    CONSTRAINT departamento_id_departamento_not_null NOT NULL departamento_id
);

-- Tabla: dias_feriados
CREATE TABLE IF NOT EXISTS public.dias_feriados (
    feriado_id SERIAL NOT NULL,
    fecha DATE,
    mes SMALLINT,
    dia SMALLINT,
    tipo VARCHAR(30) NOT NULL DEFAULT 'Nacional'::character varying,
    descripcion VARCHAR(150) NOT NULL,
    es_recurrente BOOLEAN NOT NULL DEFAULT false,
    activo BOOLEAN NOT NULL DEFAULT true,
    CONSTRAINT dias_feriados_pkey PRIMARY KEY (feriado_id),
    CONSTRAINT chk_dias_feriados_modalidad CHECK (es_recurrente = true AND mes IS NOT NULL AND dia IS NOT NULL AND fecha IS NULL OR es_recurrente = false AND fecha IS NOT NULL),
    CONSTRAINT dias_feriados_dia_check CHECK (dia >= 1 AND dia <= 31),
    CONSTRAINT dias_feriados_mes_check CHECK (mes >= 1 AND mes <= 12),
    CONSTRAINT dias_feriados_activo_not_null NOT NULL activo,
    CONSTRAINT dias_feriados_descripcion_not_null NOT NULL descripcion,
    CONSTRAINT dias_feriados_es_recurrente_not_null NOT NULL es_recurrente,
    CONSTRAINT dias_feriados_feriado_id_not_null NOT NULL feriado_id,
    CONSTRAINT dias_feriados_tipo_not_null NOT NULL tipo
);
CREATE INDEX IF NOT EXISTS idx_dias_feriados_activo ON public.dias_feriados USING btree (activo);
CREATE UNIQUE INDEX IF NOT EXISTS uq_dias_feriados_fecha ON public.dias_feriados USING btree (fecha) WHERE ((es_recurrente = false) AND (fecha IS NOT NULL));
CREATE UNIQUE INDEX IF NOT EXISTS uq_dias_feriados_recurrente ON public.dias_feriados USING btree (mes, dia) WHERE (es_recurrente = true);

-- Tabla: estado_civil
CREATE TABLE IF NOT EXISTS public.estado_civil (
    estado_civil_id INTEGER GENERATED ALWAYS AS IDENTITY,
    estado_civil VARCHAR(50) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT true,
    CONSTRAINT estadocivil_pkey PRIMARY KEY (estado_civil_id),
    CONSTRAINT estadocivil_estado_civil_key UNIQUE (estado_civil),
    CONSTRAINT estado_civil_activo_not_null NOT NULL activo,
    CONSTRAINT estadocivil_civil_id_not_null NOT NULL estado_civil_id,
    CONSTRAINT estadocivil_estado_civil_not_null NOT NULL estado_civil
);

-- Tabla: estados
CREATE TABLE IF NOT EXISTS public.estados (
    estado_id INTEGER GENERATED ALWAYS AS IDENTITY,
    estado VARCHAR(50) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT true,
    CONSTRAINT estado_pkey PRIMARY KEY (estado_id),
    CONSTRAINT estado_estado_id_not_null NOT NULL estado_id,
    CONSTRAINT estado_estado_not_null NOT NULL estado,
    CONSTRAINT estados_activo_not_null NOT NULL activo
);

-- Tabla: estatus
CREATE TABLE IF NOT EXISTS public.estatus (
    estatus_id INTEGER GENERATED ALWAYS AS IDENTITY,
    estatus VARCHAR(50) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT true,
    CONSTRAINT estatus_pkey PRIMARY KEY (estatus_id),
    CONSTRAINT estatus_activo_not_null NOT NULL activo,
    CONSTRAINT estatus_estatus_not_null NOT NULL estatus,
    CONSTRAINT estatus_id_estatus_not_null NOT NULL estatus_id
);

-- Tabla: grado_discapacidad
CREATE TABLE IF NOT EXISTS public.grado_discapacidad (
    gradodisca_id INTEGER GENERATED ALWAYS AS IDENTITY,
    nombre_gradodis VARCHAR(100) NOT NULL,
    porcentaje_min NUMERIC(5,2) NOT NULL,
    porcentaje_max NUMERIC(5,2) NOT NULL,
    CONSTRAINT grado_discapacidad_pkey PRIMARY KEY (gradodisca_id),
    CONSTRAINT grado_discapacidad_gradodisca_id_not_null NOT NULL gradodisca_id,
    CONSTRAINT grado_discapacidad_nombre_gradodis_not_null NOT NULL nombre_gradodis,
    CONSTRAINT grado_discapacidad_porcentaje_max_not_null NOT NULL porcentaje_max,
    CONSTRAINT grado_discapacidad_porcentaje_min_not_null NOT NULL porcentaje_min
);

-- Tabla: nivel_academicos
CREATE TABLE IF NOT EXISTS public.nivel_academicos (
    nivel_academico_id INTEGER GENERATED ALWAYS AS IDENTITY,
    nivel_academico VARCHAR(100) NOT NULL,
    jerarquia INTEGER NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT true,
    CONSTRAINT nivel_academico_pkey PRIMARY KEY (nivel_academico_id),
    CONSTRAINT nivel_academico_jerarquia_key UNIQUE (jerarquia),
    CONSTRAINT nivel_academico_nombre_key UNIQUE (nivel_academico),
    CONSTRAINT nivel_academico_jerarquia_not_null NOT NULL jerarquia,
    CONSTRAINT nivel_academico_nivel_academico_id_not_null NOT NULL nivel_academico_id,
    CONSTRAINT nivel_academico_nombre_not_null NOT NULL nivel_academico,
    CONSTRAINT nivel_academicos_activo_not_null NOT NULL activo
);

-- Tabla: tipo_beneficios
CREATE TABLE IF NOT EXISTS public.tipo_beneficios (
    tpbeneficio_id INTEGER GENERATED ALWAYS AS IDENTITY,
    tipo_beneficio VARCHAR(100) NOT NULL,
    destinatario VARCHAR(20) NOT NULL DEFAULT 'ambos'::character varying,
    estatus SMALLINT NOT NULL DEFAULT 1,
    CONSTRAINT tipo_beneficio_pkey PRIMARY KEY (tpbeneficio_id),
    CONSTRAINT chk_tipo_beneficios_destinatario CHECK (destinatario::text = ANY (ARRAY['empleado'::character varying, 'familiar'::character varying, 'ambos'::character varying]::text[])),
    CONSTRAINT chk_tipo_beneficios_estatus CHECK (estatus = ANY (ARRAY[0, 1])),
    CONSTRAINT tipo_beneficio_tipo_beneficio_not_null NOT NULL tipo_beneficio,
    CONSTRAINT tipo_beneficio_tpbeneficio_id_not_null NOT NULL tpbeneficio_id,
    CONSTRAINT tipo_beneficios_destinatario_not_null NOT NULL destinatario,
    CONSTRAINT tipo_beneficios_estatus_not_null NOT NULL estatus
);
CREATE INDEX IF NOT EXISTS idx_tipo_beneficios_destinatario ON public.tipo_beneficios USING btree (destinatario);
CREATE INDEX IF NOT EXISTS idx_tipo_beneficios_estatus ON public.tipo_beneficios USING btree (estatus);

-- Tabla: tipo_discapacidad
CREATE TABLE IF NOT EXISTS public.tipo_discapacidad (
    tpdiscapacidad_id INTEGER GENERATED ALWAYS AS IDENTITY,
    tipo_discapacidad VARCHAR(100) NOT NULL,
    CONSTRAINT tipo_discapacidad_pkey PRIMARY KEY (tpdiscapacidad_id),
    CONSTRAINT tipo_discapacidad_tipo_discapacidad_not_null NOT NULL tipo_discapacidad,
    CONSTRAINT tipo_discapacidad_tpdiscapacidad_id_not_null NOT NULL tpdiscapacidad_id
);

-- Tabla: tipo_documentos
CREATE TABLE IF NOT EXISTS public.tipo_documentos (
    tpdocumentos_id INTEGER GENERATED ALWAYS AS IDENTITY,
    tipo_documentos VARCHAR(100) NOT NULL,
    CONSTRAINT tipo_documentos_pkey PRIMARY KEY (tpdocumentos_id),
    CONSTRAINT tipo_documentos_tipo_documentos_not_null NOT NULL tipo_documentos,
    CONSTRAINT tipo_documentos_tpdocumentos_id_not_null NOT NULL tpdocumentos_id
);

-- Tabla: tipo_egresos
CREATE TABLE IF NOT EXISTS public.tipo_egresos (
    tpegreso_id INTEGER GENERATED ALWAYS AS IDENTITY,
    tipo_egreso VARCHAR(200) NOT NULL,
    descripcion TEXT NOT NULL,
    CONSTRAINT tipo_egresos_pkey PRIMARY KEY (tpegreso_id),
    CONSTRAINT tipo_egresos_descripcion_not_null NOT NULL descripcion,
    CONSTRAINT tipo_egresos_tipo_egreso_not_null NOT NULL tipo_egreso,
    CONSTRAINT tipo_egresos_tpegreso_id_not_null NOT NULL tpegreso_id
);

-- Tabla: tipo_institucion_emisora
CREATE TABLE IF NOT EXISTS public.tipo_institucion_emisora (
    tpinstitucion_emisora_id INTEGER GENERATED ALWAYS AS IDENTITY,
    institucion VARCHAR(100) NOT NULL,
    CONSTRAINT tipo_institucion_emisora_pkey PRIMARY KEY (tpinstitucion_emisora_id),
    CONSTRAINT tipo_institucion_emisora_institucion_not_null NOT NULL institucion,
    CONSTRAINT tipo_institucion_emisora_tpinstitucion_emisora_id_not_null NOT NULL tpinstitucion_emisora_id
);

-- Tabla: tipo_movimientos
CREATE TABLE IF NOT EXISTS public.tipo_movimientos (
    tpmovimiento_id INTEGER GENERATED ALWAYS AS IDENTITY,
    tipo_movimiento VARCHAR(100) NOT NULL,
    CONSTRAINT tipo_movimiento_pkey PRIMARY KEY (tpmovimiento_id),
    CONSTRAINT tipo_movimiento_movimiento_not_null NOT NULL tipo_movimiento,
    CONSTRAINT tipo_movimiento_tpmovimiento_id_not_null NOT NULL tpmovimiento_id
);

-- Tabla: tipo_parentesco
CREATE TABLE IF NOT EXISTS public.tipo_parentesco (
    parentesco_id INTEGER GENERATED ALWAYS AS IDENTITY,
    parentesco VARCHAR(50) NOT NULL,
    CONSTRAINT parentesco_pkey PRIMARY KEY (parentesco_id),
    CONSTRAINT parentesco_parentesco_key UNIQUE (parentesco),
    CONSTRAINT parentesco_parentesco_id_not_null NOT NULL parentesco_id,
    CONSTRAINT parentesco_parentesco_not_null NOT NULL parentesco
);

-- Tabla: tipo_patologias
CREATE TABLE IF NOT EXISTS public.tipo_patologias (
    tppatologia_id INTEGER GENERATED ALWAYS AS IDENTITY,
    tipo_patologia VARCHAR(100) NOT NULL,
    CONSTRAINT tipo_patologia_pkey PRIMARY KEY (tppatologia_id),
    CONSTRAINT tipo_patologia_tipo_patologia_not_null NOT NULL tipo_patologia,
    CONSTRAINT tipo_patologia_tppatologiad_id_not_null NOT NULL tppatologia_id
);

-- Tabla: tipo_permisos
CREATE TABLE IF NOT EXISTS public.tipo_permisos (
    tppermiso_id INTEGER GENERATED ALWAYS AS IDENTITY,
    permiso VARCHAR(100) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT true,
    CONSTRAINT tipo_permiso_pkey PRIMARY KEY (tppermiso_id),
    CONSTRAINT tipo_permiso_nombre_permiso_not_null NOT NULL permiso,
    CONSTRAINT tipo_permiso_tppermiso_id_not_null NOT NULL tppermiso_id,
    CONSTRAINT tipo_permisos_activo_not_null NOT NULL activo
);

-- Tabla: tipo_reposos
CREATE TABLE IF NOT EXISTS public.tipo_reposos (
    tpreposo_id INTEGER GENERATED ALWAYS AS IDENTITY,
    reposo VARCHAR(100) NOT NULL,
    activo BOOLEAN NOT NULL DEFAULT true,
    CONSTRAINT tipo_reposo_pkey PRIMARY KEY (tpreposo_id),
    CONSTRAINT tipo_reposo_nombre_reposo_not_null NOT NULL reposo,
    CONSTRAINT tipo_reposo_tpreposo_id_not_null NOT NULL tpreposo_id,
    CONSTRAINT tipo_reposos_activo_not_null NOT NULL activo
);

-- Tabla: tipo_sanciones
CREATE TABLE IF NOT EXISTS public.tipo_sanciones (
    tpsanciones_id INTEGER GENERATED ALWAYS AS IDENTITY,
    tipo_sancion VARCHAR(100) NOT NULL,
    CONSTRAINT tipo_sanciones_pkey PRIMARY KEY (tpsanciones_id),
    CONSTRAINT tipo_sanciones_nombre_sanciones_not_null NOT NULL tipo_sancion,
    CONSTRAINT tipo_sanciones_tpsanciones_id_not_null NOT NULL tpsanciones_id
);

-- Tabla: tipo_tramite
CREATE TABLE IF NOT EXISTS public.tipo_tramite (
    tptramite_id INTEGER GENERATED ALWAYS AS IDENTITY,
    tipo_tramite VARCHAR(100) NOT NULL,
    CONSTRAINT tipo_tramite_pkey PRIMARY KEY (tptramite_id),
    CONSTRAINT tipo_tramite_tptramite_id_not_null NOT NULL tptramite_id,
    CONSTRAINT tipo_tramite_tramite_not_null NOT NULL tipo_tramite
);

-- +migrate Down

DROP TABLE IF EXISTS public.tipo_tramite;
DROP TABLE IF EXISTS public.tipo_sanciones;
DROP TABLE IF EXISTS public.tipo_reposos;
DROP TABLE IF EXISTS public.tipo_permisos;
DROP TABLE IF EXISTS public.tipo_patologias;
DROP TABLE IF EXISTS public.tipo_parentesco;
DROP TABLE IF EXISTS public.tipo_movimientos;
DROP TABLE IF EXISTS public.tipo_institucion_emisora;
DROP TABLE IF EXISTS public.tipo_egresos;
DROP TABLE IF EXISTS public.tipo_documentos;
DROP TABLE IF EXISTS public.tipo_discapacidad;
DROP TABLE IF EXISTS public.tipo_beneficios;
DROP TABLE IF EXISTS public.nivel_academicos;
DROP TABLE IF EXISTS public.grado_discapacidad;
DROP TABLE IF EXISTS public.estatus;
DROP TABLE IF EXISTS public.estados;
DROP TABLE IF EXISTS public.estado_civil;
DROP TABLE IF EXISTS public.dias_feriados;
DROP TABLE IF EXISTS public.departamentos;
DROP TABLE IF EXISTS public.carrera;
DROP TABLE IF EXISTS public.cargo;

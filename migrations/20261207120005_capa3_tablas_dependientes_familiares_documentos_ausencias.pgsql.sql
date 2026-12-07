-- Capa 3B: Tablas dependientes — Familiares, documentos, asistencia y ausencias
-- +migrate Up

-- Tabla: documentos
CREATE TABLE IF NOT EXISTS public.documentos (
    documentos_id INTEGER GENERATED ALWAYS AS IDENTITY,
    tipo_documento_id INTEGER NOT NULL,
    persona_id INTEGER NOT NULL,
    codigo VARCHAR(10),
    ruta VARCHAR(255) NOT NULL,
    estatus_documento VARCHAR(10),
    nombre_original VARCHAR(255) NOT NULL,
    tamano INTEGER NOT NULL,
    formato VARCHAR(10) NOT NULL,
    fecha_subida TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT documentos_pkey PRIMARY KEY (documentos_id),
    CONSTRAINT documentos_persona_id_fkey FOREIGN KEY (persona_id) REFERENCES personas(persona_id),
    CONSTRAINT documentos_tipo_documento_id_fkey FOREIGN KEY (tipo_documento_id) REFERENCES tipo_documentos(tpdocumentos_id),
    CONSTRAINT documentos_documentos_id_not_null NOT NULL documentos_id,
    CONSTRAINT documentos_formato_not_null NOT NULL formato,
    CONSTRAINT documentos_nombre_original_not_null NOT NULL nombre_original,
    CONSTRAINT documentos_persona_id_not_null NOT NULL persona_id,
    CONSTRAINT documentos_ruta_not_null NOT NULL ruta,
    CONSTRAINT documentos_tamano_not_null NOT NULL tamano,
    CONSTRAINT documentos_tipo_documento_id_not_null NOT NULL tipo_documento_id
);

-- Tabla: familiares
CREATE TABLE IF NOT EXISTS public.familiares (
    familia_id INTEGER GENERATED ALWAYS AS IDENTITY,
    empleado_id INTEGER NOT NULL,
    persona_id INTEGER NOT NULL,
    parentesco_id INTEGER NOT NULL,
    tomo INTEGER NOT NULL,
    folio INTEGER NOT NULL,
    genero VARCHAR(15),
    CONSTRAINT familiares_pkey PRIMARY KEY (familia_id),
    CONSTRAINT familiares_empleado_id_fkey FOREIGN KEY (empleado_id) REFERENCES empleados(empleado_id),
    CONSTRAINT familiares_persona_id_fkey FOREIGN KEY (persona_id) REFERENCES personas(persona_id),
    CONSTRAINT fk_familiares_parentesco FOREIGN KEY (parentesco_id) REFERENCES tipo_parentesco(parentesco_id) ON DELETE CASCADE,
    CONSTRAINT familiares_empleado_id_not_null NOT NULL empleado_id,
    CONSTRAINT familiares_familia_id_not_null NOT NULL familia_id,
    CONSTRAINT familiares_folio_not_null NOT NULL folio,
    CONSTRAINT familiares_parentesco_not_null NOT NULL parentesco_id,
    CONSTRAINT familiares_persona_id_not_null NOT NULL persona_id,
    CONSTRAINT familiares_tomo_not_null NOT NULL tomo
);
CREATE INDEX IF NOT EXISTS idx_empleado_familiar_emp ON public.familiares USING btree (empleado_id);
CREATE INDEX IF NOT EXISTS idx_empleado_familiar_per ON public.familiares USING btree (persona_id);

-- Tabla: detalle_asistencia
CREATE TABLE IF NOT EXISTS public.detalle_asistencia (
    dtasistencia_id INTEGER GENERATED ALWAYS AS IDENTITY,
    empleado_id INTEGER NOT NULL,
    turno VARCHAR(50) NOT NULL,
    fecha DATE NOT NULL DEFAULT CURRENT_DATE,
    hora_entrada TIME WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIME,
    hora_salida TIME WITHOUT TIME ZONE,
    fecha_salida DATE,
    CONSTRAINT detalle_asistencia_pkey PRIMARY KEY (dtasistencia_id),
    CONSTRAINT detalle_asistencia_empleado_id_fkey FOREIGN KEY (empleado_id) REFERENCES empleados(empleado_id),
    CONSTRAINT detalle_asistencia_asistencia_id_not_null NOT NULL dtasistencia_id,
    CONSTRAINT detalle_asistencia_empleado_id_not_null NOT NULL empleado_id,
    CONSTRAINT detalle_asistencia_fecha_not_null NOT NULL fecha,
    CONSTRAINT detalle_asistencia_hora_entrada_not_null NOT NULL hora_entrada,
    CONSTRAINT detalle_asistencia_turno_not_null NOT NULL turno
);
CREATE INDEX IF NOT EXISTS idx_asistencia_empleado_id ON public.detalle_asistencia USING btree (empleado_id);

-- Tabla: sanciones_disciplinarias
CREATE TABLE IF NOT EXISTS public.sanciones_disciplinarias (
    sanciones_disciplinaria_id INTEGER GENERATED ALWAYS AS IDENTITY,
    tpsanciones_id INTEGER NOT NULL,
    empleado_id INTEGER NOT NULL,
    motivo VARCHAR(255) NOT NULL,
    fecha_incidente DATE NOT NULL,
    fecha_sancion DATE NOT NULL,
    num_memorandum VARCHAR(30) NOT NULL,
    CONSTRAINT sanciones_disciplinaria_pkey PRIMARY KEY (sanciones_disciplinaria_id),
    CONSTRAINT sanciones_disciplinaria_empleado_id_fkey FOREIGN KEY (empleado_id) REFERENCES empleados(empleado_id),
    CONSTRAINT sanciones_disciplinaria_tpsanciones_id_fkey FOREIGN KEY (tpsanciones_id) REFERENCES tipo_sanciones(tpsanciones_id),
    CONSTRAINT sanciones_disciplinaria_empleado_id_not_null NOT NULL empleado_id,
    CONSTRAINT sanciones_disciplinaria_fecha_incidente_not_null NOT NULL fecha_incidente,
    CONSTRAINT sanciones_disciplinaria_fecha_sancion_not_null NOT NULL fecha_sancion,
    CONSTRAINT sanciones_disciplinaria_motivo_not_null NOT NULL motivo,
    CONSTRAINT sanciones_disciplinaria_num_memorandum_not_null NOT NULL num_memorandum,
    CONSTRAINT sanciones_disciplinaria_sanciones_disciplinaria_id_not_null NOT NULL sanciones_disciplinaria_id,
    CONSTRAINT sanciones_disciplinaria_tpsanciones_id_not_null NOT NULL tpsanciones_id
);

-- Tabla: ausencia_justificada
CREATE TABLE IF NOT EXISTS public.ausencia_justificada (
    ausencia_id INTEGER GENERATED ALWAYS AS IDENTITY,
    empleado_id INTEGER NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    dias_ausencia SMALLINT NOT NULL,
    tipo_ausencia SMALLINT NOT NULL,
    familia_id INTEGER,
    CONSTRAINT ausencia_justificada_pkey PRIMARY KEY (ausencia_id),
    CONSTRAINT ausencia_justificada_empleado_id_fkey FOREIGN KEY (empleado_id) REFERENCES empleados(empleado_id),
    CONSTRAINT ausencia_justificada_familia_id_fkey FOREIGN KEY (familia_id) REFERENCES familiares(familia_id) ON DELETE SET NULL,
    CONSTRAINT ausencia_justificada_ausencia_id_not_null NOT NULL ausencia_id,
    CONSTRAINT ausencia_justificada_dias_ausencia_not_null NOT NULL dias_ausencia,
    CONSTRAINT ausencia_justificada_empleado_id_not_null NOT NULL empleado_id,
    CONSTRAINT ausencia_justificada_fecha_fin_not_null NOT NULL fecha_fin,
    CONSTRAINT ausencia_justificada_fecha_inicio_not_null NOT NULL fecha_inicio,
    CONSTRAINT ausencia_justificada_tipo_ausencia_not_null NOT NULL tipo_ausencia
);

-- Tabla: historial_ausencias
CREATE TABLE IF NOT EXISTS public.historial_ausencias (
    historial_ausencia_id SERIAL NOT NULL,
    ausencia_id INTEGER NOT NULL,
    tipo_evento VARCHAR(30) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    dias_ausencia SMALLINT NOT NULL,
    observacion TEXT,
    documento_id INTEGER,
    fecha_registro TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT historial_ausencias_pkey PRIMARY KEY (historial_ausencia_id),
    CONSTRAINT historial_ausencias_ausencia_id_fkey FOREIGN KEY (ausencia_id) REFERENCES ausencia_justificada(ausencia_id) ON DELETE CASCADE,
    CONSTRAINT historial_ausencias_documento_id_fkey FOREIGN KEY (documento_id) REFERENCES documentos(documentos_id) ON DELETE SET NULL,
    CONSTRAINT historial_ausencias_ausencia_id_not_null NOT NULL ausencia_id,
    CONSTRAINT historial_ausencias_dias_ausencia_not_null NOT NULL dias_ausencia,
    CONSTRAINT historial_ausencias_fecha_fin_not_null NOT NULL fecha_fin,
    CONSTRAINT historial_ausencias_fecha_inicio_not_null NOT NULL fecha_inicio,
    CONSTRAINT historial_ausencias_fecha_registro_not_null NOT NULL fecha_registro,
    CONSTRAINT historial_ausencias_historial_ausencia_id_not_null NOT NULL historial_ausencia_id,
    CONSTRAINT historial_ausencias_tipo_evento_not_null NOT NULL tipo_evento
);
CREATE INDEX IF NOT EXISTS idx_historial_ausencias_ausencia_id ON public.historial_ausencias USING btree (ausencia_id);

-- Tabla: detalle_permiso
CREATE TABLE IF NOT EXISTS public.detalle_permiso (
    dtpermiso_id INTEGER GENERATED ALWAYS AS IDENTITY,
    ausencia_id INTEGER NOT NULL,
    tppermiso_id INTEGER NOT NULL,
    motivo VARCHAR(255) NOT NULL,
    remunerable BOOLEAN NOT NULL,
    fecha_solicitud TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT detalle_permiso_pkey PRIMARY KEY (dtpermiso_id),
    CONSTRAINT detalle_permiso_ausencia_id_fkey FOREIGN KEY (ausencia_id) REFERENCES ausencia_justificada(ausencia_id),
    CONSTRAINT detalle_permiso_tppermiso_id_fkey FOREIGN KEY (tppermiso_id) REFERENCES tipo_permisos(tppermiso_id),
    CONSTRAINT detalle_permiso_ausencia_id_not_null NOT NULL ausencia_id,
    CONSTRAINT detalle_permiso_dtpermiso_id_not_null NOT NULL dtpermiso_id,
    CONSTRAINT detalle_permiso_fecha_solicitud_not_null NOT NULL fecha_solicitud,
    CONSTRAINT detalle_permiso_motivo_not_null NOT NULL motivo,
    CONSTRAINT detalle_permiso_remunerable_not_null NOT NULL remunerable,
    CONSTRAINT detalle_permiso_tppermiso_id_not_null NOT NULL tppermiso_id
);

-- Tabla: detalle_reposo
CREATE TABLE IF NOT EXISTS public.detalle_reposo (
    dtreposo_id INTEGER GENERATED ALWAYS AS IDENTITY,
    ausencia_id INTEGER NOT NULL,
    tpreposo_id INTEGER NOT NULL,
    descripcion VARCHAR(255) NOT NULL,
    tipo_institucion_emisora_id INTEGER,
    fecha_solicitud TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    doctor VARCHAR(100),
    CONSTRAINT detalle_reposo_pkey PRIMARY KEY (dtreposo_id),
    CONSTRAINT detalle_reposo_ausencia_id_fkey FOREIGN KEY (ausencia_id) REFERENCES ausencia_justificada(ausencia_id),
    CONSTRAINT detalle_reposo_tpreposo_id_fkey FOREIGN KEY (tpreposo_id) REFERENCES tipo_reposos(tpreposo_id),
    CONSTRAINT fk_detalle_reposo_tipo_institucion FOREIGN KEY (tipo_institucion_emisora_id) REFERENCES tipo_institucion_emisora(tpinstitucion_emisora_id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT detalle_reposo_ausencia_id_not_null NOT NULL ausencia_id,
    CONSTRAINT detalle_reposo_dtreposo_id_not_null NOT NULL dtreposo_id,
    CONSTRAINT detalle_reposo_fecha_solicitud_not_null NOT NULL fecha_solicitud,
    CONSTRAINT detalle_reposo_motivo_not_null NOT NULL descripcion,
    CONSTRAINT detalle_reposo_tpreposo_id_not_null NOT NULL tpreposo_id
);

-- Tabla: detalle_reposo_validados
CREATE TABLE IF NOT EXISTS public.detalle_reposo_validados (
    detalle_reposo_validado_id INTEGER GENERATED ALWAYS AS IDENTITY,
    dtreposo_id INTEGER,
    tpinstitucion_emisora_id INTEGER,
    codigo VARCHAR(20),
    num_aseguradora INTEGER,
    fecha_expide DATE,
    medico VARCHAR(200),
    clave INTEGER,
    CONSTRAINT detalle_reposo_validados_pkey PRIMARY KEY (detalle_reposo_validado_id),
    CONSTRAINT fk_detalle_reposo FOREIGN KEY (dtreposo_id) REFERENCES detalle_reposo(dtreposo_id) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_reposo_validado_institucion FOREIGN KEY (tpinstitucion_emisora_id) REFERENCES tipo_institucion_emisora(tpinstitucion_emisora_id),
    CONSTRAINT detalle_reposo_validados_detalle_reposo_validado_id_not_null NOT NULL detalle_reposo_validado_id
);

-- +migrate Down

DROP TABLE IF EXISTS public.detalle_reposo_validados;
DROP TABLE IF EXISTS public.detalle_reposo;
DROP TABLE IF EXISTS public.detalle_permiso;
DROP TABLE IF EXISTS public.historial_ausencias;
DROP TABLE IF EXISTS public.ausencia_justificada;
DROP TABLE IF EXISTS public.sanciones_disciplinarias;
DROP TABLE IF EXISTS public.detalle_asistencia;
DROP TABLE IF EXISTS public.familiares;
DROP TABLE IF EXISTS public.documentos;

-- Capa 3D: Tablas dependientes — Movimientos, postulación y trámites
-- +migrate Up

-- Tabla: postulacion
CREATE TABLE IF NOT EXISTS public.postulacion (
    postulacion_id INTEGER GENERATED ALWAYS AS IDENTITY,
    persona_id INTEGER NOT NULL,
    cargo_id INTEGER NOT NULL,
    departamento_id INTEGER NOT NULL,
    dependencia_id INTEGER NOT NULL,
    motivo TEXT,
    fecha_postulacion TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estatus VARCHAR(100) NOT NULL,
    CONSTRAINT postulacion_pkey PRIMARY KEY (postulacion_id),
    CONSTRAINT postulacion_cargo_id_fkey FOREIGN KEY (cargo_id) REFERENCES cargo(cargo_id),
    CONSTRAINT postulacion_departamento_id_fkey FOREIGN KEY (departamento_id) REFERENCES departamentos(departamento_id),
    CONSTRAINT postulacion_dependencia_id_fkey FOREIGN KEY (dependencia_id) REFERENCES dependencias(dependencia_id),
    CONSTRAINT postulacion_persona_id_fkey FOREIGN KEY (persona_id) REFERENCES personas(persona_id),
    CONSTRAINT postulacion_cargo_id_not_null NOT NULL cargo_id,
    CONSTRAINT postulacion_departamento_id_not_null NOT NULL departamento_id,
    CONSTRAINT postulacion_dependencia_id_not_null NOT NULL dependencia_id,
    CONSTRAINT postulacion_estatus_not_null NOT NULL estatus,
    CONSTRAINT postulacion_fecha_postulacion_not_null NOT NULL fecha_postulacion,
    CONSTRAINT postulacion_persona_id_not_null NOT NULL persona_id,
    CONSTRAINT postulacion_postulacion_id_not_null NOT NULL postulacion_id
);

-- Tabla: tramite
CREATE TABLE IF NOT EXISTS public.tramite (
    tramite_id INTEGER GENERATED ALWAYS AS IDENTITY,
    persona_id INTEGER NOT NULL,
    tipo_tramite_id INTEGER NOT NULL,
    estatus_global VARCHAR(50) NOT NULL,
    fecha TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT tramite_pkey PRIMARY KEY (tramite_id),
    CONSTRAINT tramite_persona_id_fkey FOREIGN KEY (persona_id) REFERENCES personas(persona_id),
    CONSTRAINT tramite_tipo_tramite_id_fkey FOREIGN KEY (tipo_tramite_id) REFERENCES tipo_tramite(tptramite_id),
    CONSTRAINT tramite_estatus_global_not_null NOT NULL estatus_global,
    CONSTRAINT tramite_fecha_not_null NOT NULL fecha,
    CONSTRAINT tramite_persona_id_not_null NOT NULL persona_id,
    CONSTRAINT tramite_tipo_tramite_id_not_null NOT NULL tipo_tramite_id,
    CONSTRAINT tramite_tramite_id_not_null NOT NULL tramite_id
);

-- Tabla: detalle_movimiento
CREATE TABLE IF NOT EXISTS public.detalle_movimiento (
    dtmovimiento_id INTEGER GENERATED ALWAYS AS IDENTITY,
    empleado_id INTEGER NOT NULL,
    tpmovimiento_id INTEGER NOT NULL,
    codigo VARCHAR(10),
    CONSTRAINT detalle_movimiento_pkey PRIMARY KEY (dtmovimiento_id),
    CONSTRAINT detalle_movimiento_empleado_id_fkey FOREIGN KEY (empleado_id) REFERENCES empleados(empleado_id),
    CONSTRAINT detalle_movimiento_movimiento_id_fkey FOREIGN KEY (tpmovimiento_id) REFERENCES tipo_movimientos(tpmovimiento_id),
    CONSTRAINT detalle_movimiento_detalle_movimiento_id_not_null NOT NULL dtmovimiento_id,
    CONSTRAINT detalle_movimiento_empleado_id_not_null NOT NULL empleado_id,
    CONSTRAINT detalle_movimiento_movimiento_id_not_null NOT NULL tpmovimiento_id
);
CREATE INDEX IF NOT EXISTS idx_detalle_movimiento_emp_tipo ON public.detalle_movimiento USING btree (empleado_id, tpmovimiento_id);
CREATE INDEX IF NOT EXISTS idx_detalle_movimiento_ingreso ON public.detalle_movimiento USING btree (empleado_id) WHERE (tpmovimiento_id = 14);

-- Tabla: tramite_documento
CREATE TABLE IF NOT EXISTS public.tramite_documento (
    tramite_id INTEGER NOT NULL,
    documento_id INTEGER NOT NULL,
    CONSTRAINT pk_tramite_documento PRIMARY KEY (tramite_id, documento_id),
    CONSTRAINT fk_td_documento FOREIGN KEY (documento_id) REFERENCES documentos(documentos_id),
    CONSTRAINT fk_td_tramite FOREIGN KEY (tramite_id) REFERENCES tramite(tramite_id),
    CONSTRAINT tramite_documento_documento_id_not_null NOT NULL documento_id,
    CONSTRAINT tramite_documento_tramite_id_not_null NOT NULL tramite_id
);

-- Tabla: acceso_postulacion
CREATE TABLE IF NOT EXISTS public.acceso_postulacion (
    acceso_postulacion_id INTEGER GENERATED ALWAYS AS IDENTITY,
    postulacion_id INTEGER NOT NULL,
    usuario_id INTEGER NOT NULL,
    visibilidad SMALLINT NOT NULL DEFAULT 0,
    fecha_acceso TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT acceso_postulacion_pkey PRIMARY KEY (acceso_postulacion_id),
    CONSTRAINT acceso_postulacion_postulacion_id_fkey FOREIGN KEY (postulacion_id) REFERENCES postulacion(postulacion_id),
    CONSTRAINT acceso_postulacion_usuario_id_fkey FOREIGN KEY (usuario_id) REFERENCES usuarios(usuario_id),
    CONSTRAINT acceso_postulacion_acceso_postulacion_id_not_null NOT NULL acceso_postulacion_id,
    CONSTRAINT acceso_postulacion_fecha_acceso_not_null NOT NULL fecha_acceso,
    CONSTRAINT acceso_postulacion_postulacion_id_not_null NOT NULL postulacion_id,
    CONSTRAINT acceso_postulacion_usuario_id_not_null NOT NULL usuario_id,
    CONSTRAINT acceso_postulacion_visibilidad_not_null NOT NULL visibilidad
);

-- Tabla: detalle_egreso
CREATE TABLE IF NOT EXISTS public.detalle_egreso (
    dtegreso_id INTEGER GENERATED ALWAYS AS IDENTITY,
    dtmovimiento_id INTEGER NOT NULL,
    fecha_notificacion DATE NOT NULL,
    num_resolucion_egreso VARCHAR(30) NOT NULL,
    descripcion TEXT,
    tpegreso_id INTEGER NOT NULL,
    fecha DATE NOT NULL,
    hora TIME WITHOUT TIME ZONE NOT NULL,
    CONSTRAINT detalle_egreso_pkey PRIMARY KEY (dtegreso_id),
    CONSTRAINT detalle_egreso_dtmovimiento_id_fkey FOREIGN KEY (dtmovimiento_id) REFERENCES detalle_movimiento(dtmovimiento_id),
    CONSTRAINT fk_detalle_egreso_tipo FOREIGN KEY (tpegreso_id) REFERENCES tipo_egresos(tpegreso_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT detalle_egreso_dtegreso_id_not_null NOT NULL dtegreso_id,
    CONSTRAINT detalle_egreso_dtmovimiento_id_not_null NOT NULL dtmovimiento_id,
    CONSTRAINT detalle_egreso_fecha_not_null NOT NULL fecha,
    CONSTRAINT detalle_egreso_fecha_notificacion_not_null NOT NULL fecha_notificacion,
    CONSTRAINT detalle_egreso_hora_not_null NOT NULL hora,
    CONSTRAINT detalle_egreso_motivo_egreso_not_null NOT NULL tpegreso_id,
    CONSTRAINT detalle_egreso_num_resolucion_egreso_not_null NOT NULL num_resolucion_egreso
);

-- Tabla: detalle_ingreso
CREATE TABLE IF NOT EXISTS public.detalle_ingreso (
    dtingreso_id INTEGER GENERATED ALWAYS AS IDENTITY,
    dtmovimiento_id INTEGER NOT NULL,
    tiempo_contrato VARCHAR(30) NOT NULL,
    periodo_prueba BOOLEAN,
    numero_contrato VARCHAR(30) NOT NULL,
    fecha_ingreso DATE NOT NULL,
    CONSTRAINT detalle_ingreso_pkey PRIMARY KEY (dtingreso_id),
    CONSTRAINT detalle_ingreso_dtmovimiento_id_fkey FOREIGN KEY (dtmovimiento_id) REFERENCES detalle_movimiento(dtmovimiento_id),
    CONSTRAINT detalle_ingreso_dtingres_id_not_null NOT NULL dtingreso_id,
    CONSTRAINT detalle_ingreso_dtmovimiento_id_not_null NOT NULL dtmovimiento_id,
    CONSTRAINT detalle_ingreso_fecha_ingreso_not_null NOT NULL fecha_ingreso,
    CONSTRAINT detalle_ingreso_numero_contrato_not_null NOT NULL numero_contrato,
    CONSTRAINT detalle_ingreso_tiempo_contrato_not_null NOT NULL tiempo_contrato
);
CREATE INDEX IF NOT EXISTS idx_detalle_ingreso_fecha ON public.detalle_ingreso USING btree (fecha_ingreso);
CREATE INDEX IF NOT EXISTS idx_detalle_ingreso_movimiento ON public.detalle_ingreso USING btree (dtmovimiento_id);

-- Tabla: detalle_traslado
CREATE TABLE IF NOT EXISTS public.detalle_traslado (
    dttraslado_id INTEGER GENERATED ALWAYS AS IDENTITY,
    dtmovimiento_id INTEGER NOT NULL,
    departamento_actual_id INTEGER NOT NULL,
    departamento_destino_id INTEGER NOT NULL,
    dependencia_actual_id INTEGER NOT NULL,
    dependencia_destino_id INTEGER NOT NULL,
    motivo_traslado TEXT NOT NULL,
    fecha_notificacion DATE NOT NULL,
    fecha_efectiva DATE,
    CONSTRAINT detalle_traslado_pkey PRIMARY KEY (dttraslado_id),
    CONSTRAINT detalle_traslado_departamento_actual_id_fkey FOREIGN KEY (departamento_actual_id) REFERENCES departamentos(departamento_id),
    CONSTRAINT detalle_traslado_departamento_destino_id_fkey FOREIGN KEY (departamento_destino_id) REFERENCES departamentos(departamento_id),
    CONSTRAINT detalle_traslado_dependencia_actual_id_fkey FOREIGN KEY (dependencia_actual_id) REFERENCES dependencias(dependencia_id),
    CONSTRAINT detalle_traslado_dependencia_destino_id_fkey FOREIGN KEY (dependencia_destino_id) REFERENCES dependencias(dependencia_id),
    CONSTRAINT detalle_traslado_dtmovimiento_id_fkey FOREIGN KEY (dtmovimiento_id) REFERENCES detalle_movimiento(dtmovimiento_id),
    CONSTRAINT detalle_traslado_departamento_actual_id_not_null NOT NULL departamento_actual_id,
    CONSTRAINT detalle_traslado_departamento_destino_id_not_null NOT NULL departamento_destino_id,
    CONSTRAINT detalle_traslado_dependencia_actual_id_not_null NOT NULL dependencia_actual_id,
    CONSTRAINT detalle_traslado_dependencia_destino_id_not_null NOT NULL dependencia_destino_id,
    CONSTRAINT detalle_traslado_dtmovimiento_id_not_null NOT NULL dtmovimiento_id,
    CONSTRAINT detalle_traslado_dttraslado_id_not_null NOT NULL dttraslado_id,
    CONSTRAINT detalle_traslado_fecha_notificacion_not_null NOT NULL fecha_notificacion,
    CONSTRAINT detalle_traslado_motivo_traslado_not_null NOT NULL motivo_traslado
);

-- Tabla: seguimiento_tramite
CREATE TABLE IF NOT EXISTS public.seguimiento_tramite (
    seguimiento_id INTEGER GENERATED ALWAYS AS IDENTITY,
    tramite_id INTEGER NOT NULL,
    usuario_ejecutador_id INTEGER NOT NULL,
    usuario_aprobador_id INTEGER NOT NULL,
    estatus_tramite VARCHAR(50) NOT NULL,
    descripcion TEXT,
    fecha_tramite TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT seguimiento_tramite_pkey PRIMARY KEY (seguimiento_id),
    CONSTRAINT seguimiento_tramite_tramite_id_fkey FOREIGN KEY (tramite_id) REFERENCES tramite(tramite_id),
    CONSTRAINT seguimiento_tramite_usuario_aprobador_id_fkey FOREIGN KEY (usuario_aprobador_id) REFERENCES usuarios(usuario_id),
    CONSTRAINT seguimiento_tramite_usuario_ejecutador_id_fkey FOREIGN KEY (usuario_ejecutador_id) REFERENCES usuarios(usuario_id),
    CONSTRAINT seguimiento_tramite_estatus_tramite_not_null NOT NULL estatus_tramite,
    CONSTRAINT seguimiento_tramite_fecha_tramite_not_null NOT NULL fecha_tramite,
    CONSTRAINT seguimiento_tramite_seguimiento_id_not_null NOT NULL seguimiento_id,
    CONSTRAINT seguimiento_tramite_tramite_id_not_null NOT NULL tramite_id,
    CONSTRAINT seguimiento_tramite_usuario_aprobador_id_not_null NOT NULL usuario_aprobador_id,
    CONSTRAINT seguimiento_tramite_usuario_ejecutador_id_not_null NOT NULL usuario_ejecutador_id
);

-- +migrate Down

DROP TABLE IF EXISTS public.seguimiento_tramite;
DROP TABLE IF EXISTS public.detalle_traslado;
DROP TABLE IF EXISTS public.detalle_ingreso;
DROP TABLE IF EXISTS public.detalle_egreso;
DROP TABLE IF EXISTS public.acceso_postulacion;
DROP TABLE IF EXISTS public.tramite_documento;
DROP TABLE IF EXISTS public.detalle_movimiento;
DROP TABLE IF EXISTS public.tramite;
DROP TABLE IF EXISTS public.postulacion;

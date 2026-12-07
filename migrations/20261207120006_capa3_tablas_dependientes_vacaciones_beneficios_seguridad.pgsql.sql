-- Capa 3C: Tablas dependientes — Vacaciones, beneficios, usuarios y auditoría
-- +migrate Up

-- Tabla: detalle_beneficio
CREATE TABLE IF NOT EXISTS public.detalle_beneficio (
    dtbeneficio_id INTEGER GENERATED ALWAYS AS IDENTITY,
    persona_id INTEGER NOT NULL,
    beneficio_id INTEGER NOT NULL,
    fecha_solicitud DATE NOT NULL,
    fecha_aprobada DATE,
    estatus SMALLINT NOT NULL DEFAULT 2,
    CONSTRAINT detalle_beneficio_pkey PRIMARY KEY (dtbeneficio_id),
    CONSTRAINT chk_detalle_beneficio_estatus CHECK (estatus = ANY (ARRAY[1, 2, 3])),
    CONSTRAINT detalle_beneficio_beneficio_id_fkey FOREIGN KEY (beneficio_id) REFERENCES tipo_beneficios(tpbeneficio_id),
    CONSTRAINT detalle_beneficio_persona_id_fkey FOREIGN KEY (persona_id) REFERENCES personas(persona_id),
    CONSTRAINT detalle_beneficio_beneficio_id_not_null NOT NULL beneficio_id,
    CONSTRAINT detalle_beneficio_dtbeneficio_id_not_null NOT NULL dtbeneficio_id,
    CONSTRAINT detalle_beneficio_estatus_not_null NOT NULL estatus,
    CONSTRAINT detalle_beneficio_fecha_solicitud_not_null NOT NULL fecha_solicitud,
    CONSTRAINT detalle_beneficio_persona_id_not_null NOT NULL persona_id
);
CREATE INDEX IF NOT EXISTS idx_detalle_beneficio_estatus_pendiente ON public.detalle_beneficio USING btree (estatus, beneficio_id) WHERE (estatus = 2);

-- Tabla: detalle_discapacidad
CREATE TABLE IF NOT EXISTS public.detalle_discapacidad (
    dt_discapacidad_id INTEGER GENERATED ALWAYS AS IDENTITY,
    persona_id INTEGER NOT NULL,
    grado_discapacidad_id INTEGER NOT NULL,
    numero_carnet VARCHAR(30) NOT NULL,
    entidad_emisora VARCHAR(100) NOT NULL,
    descripcion TEXT,
    dirigido VARCHAR(30),
    fecha_emision_carnet DATE NOT NULL,
    fecha_vencimiento_carnet DATE NOT NULL,
    CONSTRAINT detalle_discapacidad_pkey PRIMARY KEY (dt_discapacidad_id),
    CONSTRAINT detalle_discapacidad_grado_discapacidad_id_fkey FOREIGN KEY (grado_discapacidad_id) REFERENCES grado_discapacidad(gradodisca_id),
    CONSTRAINT detalle_discapacidad_persona_id_fkey FOREIGN KEY (persona_id) REFERENCES personas(persona_id),
    CONSTRAINT detalle_discapacidad_dt_discapacidad_id_not_null NOT NULL dt_discapacidad_id,
    CONSTRAINT detalle_discapacidad_entidad_emisora_not_null NOT NULL entidad_emisora,
    CONSTRAINT detalle_discapacidad_fecha_emision_carnet_not_null NOT NULL fecha_emision_carnet,
    CONSTRAINT detalle_discapacidad_fecha_vencimiento_carnet_not_null NOT NULL fecha_vencimiento_carnet,
    CONSTRAINT detalle_discapacidad_grado_discapacidad_id_not_null NOT NULL grado_discapacidad_id,
    CONSTRAINT detalle_discapacidad_numero_carnet_not_null NOT NULL numero_carnet,
    CONSTRAINT detalle_discapacidad_persona_id_not_null NOT NULL persona_id
);

-- Tabla: detalle_hcm
CREATE TABLE IF NOT EXISTS public.detalle_hcm (
    dthcm_id INTEGER GENERATED ALWAYS AS IDENTITY,
    persona_id INTEGER NOT NULL,
    tppatologia_id INTEGER NOT NULL,
    estatus VARCHAR(20) NOT NULL,
    fecha_ingreso DATE NOT NULL,
    tipo_afiliacion VARCHAR(30),
    CONSTRAINT detalle_hcm_pkey PRIMARY KEY (dthcm_id),
    CONSTRAINT detalle_hcm_patologia_id_fkey FOREIGN KEY (tppatologia_id) REFERENCES tipo_patologias(tppatologia_id),
    CONSTRAINT detalle_hcm_persona_id_fkey FOREIGN KEY (persona_id) REFERENCES personas(persona_id),
    CONSTRAINT fk_detalle_hcm_tppatologia FOREIGN KEY (tppatologia_id) REFERENCES tipo_patologias(tppatologia_id),
    CONSTRAINT detalle_hcm_dthcm_id_not_null NOT NULL dthcm_id,
    CONSTRAINT detalle_hcm_estatus_not_null NOT NULL estatus,
    CONSTRAINT detalle_hcm_fecha_ingreso_not_null NOT NULL fecha_ingreso,
    CONSTRAINT detalle_hcm_patologia_id_not_null NOT NULL tppatologia_id,
    CONSTRAINT detalle_hcm_persona_id_not_null NOT NULL persona_id
);

-- Tabla: periodo_vacaciones
CREATE TABLE IF NOT EXISTS public.periodo_vacaciones (
    periodo_vacaciones_id INTEGER GENERATED ALWAYS AS IDENTITY,
    empleado_id INTEGER NOT NULL,
    periodo INTEGER NOT NULL,
    estado_vacaciones VARCHAR(30) NOT NULL,
    dias_pendientes INTEGER NOT NULL,
    dias_disfrutados INTEGER NOT NULL,
    dias_correspondientes INTEGER NOT NULL,
    es_colectiva BOOLEAN NOT NULL DEFAULT false,
    es_semana_santa BOOLEAN NOT NULL DEFAULT false,
    fecha_inicio DATE,
    fecha_fin DATE,
    CONSTRAINT periodo_vacaciones_pkey PRIMARY KEY (periodo_vacaciones_id),
    CONSTRAINT periodo_vacaciones_empleado_id_fkey FOREIGN KEY (empleado_id) REFERENCES empleados(empleado_id),
    CONSTRAINT periodo_vacaciones_dias_correspondientes_not_null NOT NULL dias_correspondientes,
    CONSTRAINT periodo_vacaciones_dias_disfrutados_not_null NOT NULL dias_disfrutados,
    CONSTRAINT periodo_vacaciones_dias_pendientes_not_null NOT NULL dias_pendientes,
    CONSTRAINT periodo_vacaciones_empleado_id_not_null NOT NULL empleado_id,
    CONSTRAINT periodo_vacaciones_es_colectiva_not_null NOT NULL es_colectiva,
    CONSTRAINT periodo_vacaciones_es_semana_santa_not_null NOT NULL es_semana_santa,
    CONSTRAINT periodo_vacaciones_estado_vacaciones_not_null NOT NULL estado_vacaciones,
    CONSTRAINT periodo_vacaciones_periodo_not_null NOT NULL periodo,
    CONSTRAINT periodo_vacaciones_periodo_vacaciones_id_not_null NOT NULL periodo_vacaciones_id
);
CREATE INDEX IF NOT EXISTS idx_periodo_vacaciones_colectiva_anio ON public.periodo_vacaciones USING btree (periodo, estado_vacaciones) WHERE (es_colectiva = true);
CREATE INDEX IF NOT EXISTS idx_periodo_vacaciones_pendientes ON public.periodo_vacaciones USING btree (estado_vacaciones, dias_pendientes) WHERE ((estado_vacaciones)::text = 'Pendiente'::text);
CREATE INDEX IF NOT EXISTS idx_periodo_vacaciones_semana_santa_anio ON public.periodo_vacaciones USING btree (periodo, estado_vacaciones) WHERE (es_semana_santa = true);

-- Tabla: solicitud_vacaciones
CREATE TABLE IF NOT EXISTS public.solicitud_vacaciones (
    solicitud_vacaciones_id INTEGER GENERATED ALWAYS AS IDENTITY,
    dias_solicitado SMALLINT NOT NULL,
    dias_afectados SMALLINT NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_final DATE NOT NULL,
    estatus SMALLINT DEFAULT 1,
    empleado_id INTEGER,
    gerencia BOOLEAN DEFAULT false,
    CONSTRAINT solicitud_vacaciones_pkey PRIMARY KEY (solicitud_vacaciones_id),
    CONSTRAINT fk_empleado_id FOREIGN KEY (empleado_id) REFERENCES empleados(empleado_id),
    CONSTRAINT solicitud_vacaciones_dias_afectados_not_null NOT NULL dias_afectados,
    CONSTRAINT solicitud_vacaciones_dias_solicitado_not_null NOT NULL dias_solicitado,
    CONSTRAINT solicitud_vacaciones_fecha_final_not_null NOT NULL fecha_final,
    CONSTRAINT solicitud_vacaciones_fecha_inicio_not_null NOT NULL fecha_inicio,
    CONSTRAINT solicitud_vacaciones_solicitud_vacaciones_id_not_null NOT NULL solicitud_vacaciones_id
);

-- Tabla: detalle_solicitud_reposo
CREATE TABLE IF NOT EXISTS public.detalle_solicitud_reposo (
    dtsolicitud_reposo_id INTEGER GENERATED ALWAYS AS IDENTITY,
    solicitud_vacaciones_id INTEGER NOT NULL,
    dtreposo_id INTEGER NOT NULL,
    dias_afectados INTEGER NOT NULL,
    fecha_registro TIMESTAMP DEFAULT now(),
    CONSTRAINT detalle_solicitud_reposo_pkey PRIMARY KEY (dtsolicitud_reposo_id),
    CONSTRAINT fk_detalle_reposo FOREIGN KEY (dtreposo_id) REFERENCES detalle_reposo(dtreposo_id) ON DELETE CASCADE,
    CONSTRAINT fk_solicitud_vacaciones FOREIGN KEY (solicitud_vacaciones_id) REFERENCES solicitud_vacaciones(solicitud_vacaciones_id) ON DELETE CASCADE,
    CONSTRAINT detalle_solicitud_reposo_detalle_solicitud_reposo_id_not_null NOT NULL dtsolicitud_reposo_id,
    CONSTRAINT detalle_solicitud_reposo_dias_afectados_not_null NOT NULL dias_afectados,
    CONSTRAINT detalle_solicitud_reposo_dtreposo_id_not_null NOT NULL dtreposo_id,
    CONSTRAINT detalle_solicitud_reposo_solicitud_vacaciones_id_not_null NOT NULL solicitud_vacaciones_id
);

-- Tabla: usuarios
CREATE TABLE IF NOT EXISTS public.usuarios (
    usuario_id INTEGER GENERATED ALWAYS AS IDENTITY,
    rol_id INTEGER NOT NULL,
    empleado_id INTEGER NOT NULL,
    nombre_usuario VARCHAR(100) NOT NULL,
    contrasena VARCHAR(255) NOT NULL,
    pin INTEGER,
    estatus SMALLINT NOT NULL,
    intentos SMALLINT NOT NULL DEFAULT 0,
    CONSTRAINT usuarios_pkey PRIMARY KEY (usuario_id),
    CONSTRAINT usuarios_empleado_id_fkey FOREIGN KEY (empleado_id) REFERENCES empleados(empleado_id),
    CONSTRAINT usuarios_rol_id_fkey FOREIGN KEY (rol_id) REFERENCES rol(rol_id),
    CONSTRAINT usuarios_contrasena_not_null NOT NULL contrasena,
    CONSTRAINT usuarios_empleado_id_not_null NOT NULL empleado_id,
    CONSTRAINT usuarios_estatus_not_null NOT NULL estatus,
    CONSTRAINT usuarios_intentos_not_null NOT NULL intentos,
    CONSTRAINT usuarios_nombre_usuario_not_null NOT NULL nombre_usuario,
    CONSTRAINT usuarios_rol_id_not_null NOT NULL rol_id,
    CONSTRAINT usuarios_usuario_id_not_null NOT NULL usuario_id
);

-- Tabla: auditoria
CREATE TABLE IF NOT EXISTS public.auditoria (
    auditoria_id INTEGER GENERATED ALWAYS AS IDENTITY,
    usuario_id INTEGER,
    codigo VARCHAR(60) NOT NULL DEFAULT 'SYS'::character varying,
    accion_realizada VARCHAR(150) NOT NULL,
    navegador VARCHAR(150) NOT NULL DEFAULT 'Sistema/DB'::character varying,
    sistema_operativo VARCHAR(150),
    ip VARCHAR(40) NOT NULL DEFAULT '127.0.0.1'::character varying,
    fecha_creacion TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    descripcion TEXT,
    datos_usuario JSONB,
    tabla_afectada VARCHAR(63),
    registro_id VARCHAR(64),
    datos_anteriores JSONB,
    datos_nuevos JSONB,
    campos_modificados TEXT[],
    CONSTRAINT auditoria_pkey PRIMARY KEY (auditoria_id),
    CONSTRAINT auditoria_usuario_id_fkey FOREIGN KEY (usuario_id) REFERENCES usuarios(usuario_id),
    CONSTRAINT auditoria_accion_realizada_not_null NOT NULL accion_realizada,
    CONSTRAINT auditoria_auditoria_id_not_null NOT NULL auditoria_id,
    CONSTRAINT auditoria_codigo_not_null NOT NULL codigo,
    CONSTRAINT auditoria_fecha_creacion_not_null NOT NULL fecha_creacion,
    CONSTRAINT auditoria_ip_not_null NOT NULL ip,
    CONSTRAINT auditoria_navegador_not_null NOT NULL navegador
);
CREATE INDEX IF NOT EXISTS idx_auditoria_fecha_creacion ON public.auditoria USING btree (fecha_creacion DESC);
CREATE INDEX IF NOT EXISTS idx_auditoria_tabla_accion ON public.auditoria USING btree (tabla_afectada, accion_realizada);
CREATE INDEX IF NOT EXISTS idx_auditoria_usuario_id ON public.auditoria USING btree (usuario_id);

-- Tabla: detalle_vacaciones
CREATE TABLE IF NOT EXISTS public.detalle_vacaciones (
    dt_vacaciones_id INTEGER GENERATED ALWAYS AS IDENTITY,
    solicitud_vacaciones_id INTEGER NOT NULL,
    periodo_vacaciones_id INTEGER NOT NULL,
    dia_descontados SMALLINT NOT NULL,
    CONSTRAINT detalle_vacaciones_pkey PRIMARY KEY (dt_vacaciones_id),
    CONSTRAINT detalle_vacaciones_dia_descontados_check CHECK (dia_descontados > 0),
    CONSTRAINT fk_detalle_periodo FOREIGN KEY (periodo_vacaciones_id) REFERENCES periodo_vacaciones(periodo_vacaciones_id) ON DELETE RESTRICT,
    CONSTRAINT fk_detalle_solicitud FOREIGN KEY (solicitud_vacaciones_id) REFERENCES solicitud_vacaciones(solicitud_vacaciones_id) ON DELETE CASCADE,
    CONSTRAINT detalle_vacaciones_dia_descontados_not_null NOT NULL dia_descontados,
    CONSTRAINT detalle_vacaciones_dt_vacaciones_id_not_null NOT NULL dt_vacaciones_id,
    CONSTRAINT detalle_vacaciones_periodo_vacaciones_id_not_null NOT NULL periodo_vacaciones_id,
    CONSTRAINT detalle_vacaciones_solicitud_vacaciones_id_not_null NOT NULL solicitud_vacaciones_id
);

-- Tabla: historial_respaldos
CREATE TABLE IF NOT EXISTS public.historial_respaldos (
    id BIGINT GENERATED ALWAYS AS IDENTITY,
    usuario_id INTEGER,
    tipo_operacion VARCHAR(20) NOT NULL,
    formato VARCHAR(10) NOT NULL,
    nombre_archivo VARCHAR(255) NOT NULL,
    tamano_bytes BIGINT NOT NULL DEFAULT 0,
    creado_en TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT historial_respaldos_pkey PRIMARY KEY (id),
    CONSTRAINT historial_respaldos_formato_check CHECK (formato::text = ANY (ARRAY['.backup'::character varying, '.sql'::character varying]::text[])),
    CONSTRAINT historial_respaldos_tipo_operacion_check CHECK (tipo_operacion::text = ANY (ARRAY['RESPALDO'::character varying, 'RESTAURACION'::character varying]::text[])),
    CONSTRAINT historial_respaldos_usuario_id_fkey FOREIGN KEY (usuario_id) REFERENCES usuarios(usuario_id) ON DELETE SET NULL,
    CONSTRAINT historial_respaldos_creado_en_not_null NOT NULL creado_en,
    CONSTRAINT historial_respaldos_formato_not_null NOT NULL formato,
    CONSTRAINT historial_respaldos_id_not_null NOT NULL id,
    CONSTRAINT historial_respaldos_nombre_archivo_not_null NOT NULL nombre_archivo,
    CONSTRAINT historial_respaldos_tamano_bytes_not_null NOT NULL tamano_bytes,
    CONSTRAINT historial_respaldos_tipo_operacion_not_null NOT NULL tipo_operacion
);
CREATE INDEX IF NOT EXISTS idx_historial_respaldos_creado_en ON public.historial_respaldos USING btree (creado_en DESC);

-- Tabla: historial_vacaciones
CREATE TABLE IF NOT EXISTS public.historial_vacaciones (
    historial_id INTEGER GENERATED ALWAYS AS IDENTITY,
    solicitud_vacaciones_id INTEGER NOT NULL,
    estatus_id SMALLINT NOT NULL,
    fecha_registro TIMESTAMP DEFAULT now(),
    observacion TEXT,
    CONSTRAINT historial_vacaciones_pkey PRIMARY KEY (historial_id),
    CONSTRAINT fk_historial_solicitud FOREIGN KEY (solicitud_vacaciones_id) REFERENCES solicitud_vacaciones(solicitud_vacaciones_id) ON DELETE CASCADE,
    CONSTRAINT historial_vacaciones_estatus_id_not_null NOT NULL estatus_id,
    CONSTRAINT historial_vacaciones_historial_id_not_null NOT NULL historial_id,
    CONSTRAINT historial_vacaciones_solicitud_vacaciones_id_not_null NOT NULL solicitud_vacaciones_id
);

-- Tabla: usuario_permisos
CREATE TABLE IF NOT EXISTS public.usuario_permisos (
    usuario_id INTEGER NOT NULL,
    permiso_id INTEGER NOT NULL,
    CONSTRAINT usuario_permiso_pkey PRIMARY KEY (usuario_id, permiso_id),
    CONSTRAINT usuario_permiso_permiso_id_fkey FOREIGN KEY (permiso_id) REFERENCES permisos(permisos_id),
    CONSTRAINT usuario_permiso_usuario_id_fkey FOREIGN KEY (usuario_id) REFERENCES usuarios(usuario_id),
    CONSTRAINT usuario_permiso_permiso_id_not_null NOT NULL permiso_id,
    CONSTRAINT usuario_permiso_usuario_id_not_null NOT NULL usuario_id
);

-- +migrate Down

DROP TABLE IF EXISTS public.usuario_permisos;
DROP TABLE IF EXISTS public.historial_vacaciones;
DROP TABLE IF EXISTS public.historial_respaldos;
DROP TABLE IF EXISTS public.detalle_vacaciones;
DROP TABLE IF EXISTS public.auditoria;
DROP TABLE IF EXISTS public.usuarios;
DROP TABLE IF EXISTS public.detalle_solicitud_reposo;
DROP TABLE IF EXISTS public.solicitud_vacaciones;
DROP TABLE IF EXISTS public.periodo_vacaciones;
DROP TABLE IF EXISTS public.detalle_hcm;
DROP TABLE IF EXISTS public.detalle_discapacidad;
DROP TABLE IF EXISTS public.detalle_beneficio;

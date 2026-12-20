-- +migrate Up
-- =============================================================================
-- Migración de optimización de consultas: índices B-Tree y parciales en FKs,
-- columnas de filtrado frecuente, fechas y ordenamientos de DataTables/Dashboard.
-- =============================================================================

-- Empleados y Personas
CREATE INDEX IF NOT EXISTS idx_empleados_estatus_actual
    ON public.empleados USING btree (estatus_actual);
CREATE INDEX IF NOT EXISTS idx_empleados_codigo_empleado
    ON public.empleados USING btree (codigo_empleado);
CREATE INDEX IF NOT EXISTS idx_personas_apellidos_nombres
    ON public.personas USING btree (primer_apellido, primer_nombre);
CREATE INDEX IF NOT EXISTS idx_personas_fecha_nacimiento
    ON public.personas USING btree (fecha_nacimiento);

-- Documentos (acelera eager loading en DataTables y serie mensual del Dashboard)
CREATE INDEX IF NOT EXISTS idx_documentos_persona_tipo_estatus
    ON public.documentos USING btree (persona_id, tipo_documento_id, estatus_documento, documentos_id DESC);
CREATE INDEX IF NOT EXISTS idx_documentos_fecha_subida
    ON public.documentos USING btree (fecha_subida DESC);
CREATE INDEX IF NOT EXISTS idx_documentos_vigentes_fecha
    ON public.documentos USING btree (fecha_subida DESC)
    WHERE ((estatus_documento)::text = 'Vigente'::text);

-- Discapacidad (acelera eager loading de persona.detallesDiscapacidad)
CREATE INDEX IF NOT EXISTS idx_detalle_discapacidad_persona_id
    ON public.detalle_discapacidad USING btree (persona_id, dt_discapacidad_id DESC);

-- Asistencia diaria
CREATE INDEX IF NOT EXISTS idx_detalle_asistencia_fecha_empleado
    ON public.detalle_asistencia USING btree (fecha DESC, empleado_id);

-- Ausencias justificadas, permisos y reposos
CREATE INDEX IF NOT EXISTS idx_ausencia_justificada_empleado_fin
    ON public.ausencia_justificada USING btree (empleado_id, fecha_fin DESC);
CREATE INDEX IF NOT EXISTS idx_ausencia_justificada_tipo_fechas
    ON public.ausencia_justificada USING btree (tipo_ausencia, fecha_inicio, fecha_fin);
CREATE INDEX IF NOT EXISTS idx_ausencia_justificada_fechas
    ON public.ausencia_justificada USING btree (fecha_inicio, fecha_fin);
CREATE INDEX IF NOT EXISTS idx_ausencia_justificada_familia_id
    ON public.ausencia_justificada USING btree (familia_id)
    WHERE (familia_id IS NOT NULL);
CREATE INDEX IF NOT EXISTS idx_detalle_permiso_ausencia_id
    ON public.detalle_permiso USING btree (ausencia_id);
CREATE INDEX IF NOT EXISTS idx_detalle_permiso_tppermiso_id
    ON public.detalle_permiso USING btree (tppermiso_id);
CREATE INDEX IF NOT EXISTS idx_detalle_reposo_ausencia_id
    ON public.detalle_reposo USING btree (ausencia_id);
CREATE INDEX IF NOT EXISTS idx_detalle_reposo_tpreposo_id
    ON public.detalle_reposo USING btree (tpreposo_id);
CREATE INDEX IF NOT EXISTS idx_detalle_reposo_validados_dtreposo_id
    ON public.detalle_reposo_validados USING btree (dtreposo_id);

-- Vacaciones
CREATE INDEX IF NOT EXISTS idx_solicitud_vacaciones_empleado_id
    ON public.solicitud_vacaciones USING btree (empleado_id);
CREATE INDEX IF NOT EXISTS idx_solicitud_vacaciones_estatus_fecha_final
    ON public.solicitud_vacaciones USING btree (estatus, fecha_final);
CREATE INDEX IF NOT EXISTS idx_periodo_vacaciones_empleado_periodo
    ON public.periodo_vacaciones USING btree (empleado_id, periodo DESC);
CREATE INDEX IF NOT EXISTS idx_detalle_vacaciones_solicitud_id
    ON public.detalle_vacaciones USING btree (solicitud_vacaciones_id);
CREATE INDEX IF NOT EXISTS idx_detalle_vacaciones_periodo_id
    ON public.detalle_vacaciones USING btree (periodo_vacaciones_id);
CREATE INDEX IF NOT EXISTS idx_historial_vacaciones_solicitud_id
    ON public.historial_vacaciones USING btree (solicitud_vacaciones_id);
CREATE INDEX IF NOT EXISTS idx_detalle_solicitud_reposo_solicitud
    ON public.detalle_solicitud_reposo USING btree (solicitud_vacaciones_id);
CREATE INDEX IF NOT EXISTS idx_detalle_solicitud_reposo_reposo
    ON public.detalle_solicitud_reposo USING btree (dtreposo_id);

-- Beneficios
CREATE INDEX IF NOT EXISTS idx_detalle_beneficio_persona_id
    ON public.detalle_beneficio USING btree (persona_id);
CREATE INDEX IF NOT EXISTS idx_detalle_beneficio_beneficio_id
    ON public.detalle_beneficio USING btree (beneficio_id);
CREATE INDEX IF NOT EXISTS idx_detalle_beneficio_fecha_solicitud
    ON public.detalle_beneficio USING btree (fecha_solicitud DESC, dtbeneficio_id DESC);

-- Seguridad y usuarios
CREATE INDEX IF NOT EXISTS idx_usuarios_empleado_id
    ON public.usuarios USING btree (empleado_id);
CREATE INDEX IF NOT EXISTS idx_usuarios_rol_id
    ON public.usuarios USING btree (rol_id);
CREATE INDEX IF NOT EXISTS idx_usuarios_estatus
    ON public.usuarios USING btree (estatus);
CREATE INDEX IF NOT EXISTS idx_rol_permiso_rol_permiso
    ON public.rol_permiso USING btree (rol_id, permiso_id);

-- Relaciones complementarias (familiares, ubicación, dirección, tallas, sanciones, egresos)
CREATE INDEX IF NOT EXISTS idx_familiares_parentesco_id
    ON public.familiares USING btree (parentesco_id);
CREATE INDEX IF NOT EXISTS idx_direccion_empleado_id
    ON public.direccion USING btree (empleado_id);
CREATE INDEX IF NOT EXISTS idx_direccion_parroquia_id
    ON public.direccion USING btree (parroquia_id);
CREATE INDEX IF NOT EXISTS idx_talla_personas_persona_id
    ON public.talla_personas USING btree (persona_id);
CREATE INDEX IF NOT EXISTS idx_sanciones_disciplinarias_empleado_id
    ON public.sanciones_disciplinarias USING btree (empleado_id);
CREATE INDEX IF NOT EXISTS idx_detalle_egreso_dtmovimiento_id
    ON public.detalle_egreso USING btree (dtmovimiento_id);
CREATE INDEX IF NOT EXISTS idx_municipios_estado_id
    ON public.municipios USING btree (estado_id);
CREATE INDEX IF NOT EXISTS idx_parroquias_municipio_id
    ON public.parroquias USING btree (municipio_id);
CREATE INDEX IF NOT EXISTS idx_ciudades_estado_id
    ON public.ciudades USING btree (estado_id);
CREATE INDEX IF NOT EXISTS idx_dependencias_estado_id
    ON public.dependencias USING btree (estado_id);

-- +migrate Down
DROP INDEX IF EXISTS public.idx_dependencias_estado_id;
DROP INDEX IF EXISTS public.idx_ciudades_estado_id;
DROP INDEX IF EXISTS public.idx_parroquias_municipio_id;
DROP INDEX IF EXISTS public.idx_municipios_estado_id;
DROP INDEX IF EXISTS public.idx_detalle_egreso_dtmovimiento_id;
DROP INDEX IF EXISTS public.idx_sanciones_disciplinarias_empleado_id;
DROP INDEX IF EXISTS public.idx_talla_personas_persona_id;
DROP INDEX IF EXISTS public.idx_direccion_parroquia_id;
DROP INDEX IF EXISTS public.idx_direccion_empleado_id;
DROP INDEX IF EXISTS public.idx_familiares_parentesco_id;
DROP INDEX IF EXISTS public.idx_rol_permiso_rol_permiso;
DROP INDEX IF EXISTS public.idx_usuarios_estatus;
DROP INDEX IF EXISTS public.idx_usuarios_rol_id;
DROP INDEX IF EXISTS public.idx_usuarios_empleado_id;
DROP INDEX IF EXISTS public.idx_detalle_beneficio_fecha_solicitud;
DROP INDEX IF EXISTS public.idx_detalle_beneficio_beneficio_id;
DROP INDEX IF EXISTS public.idx_detalle_beneficio_persona_id;
DROP INDEX IF EXISTS public.idx_detalle_solicitud_reposo_reposo;
DROP INDEX IF EXISTS public.idx_detalle_solicitud_reposo_solicitud;
DROP INDEX IF EXISTS public.idx_historial_vacaciones_solicitud_id;
DROP INDEX IF EXISTS public.idx_detalle_vacaciones_periodo_id;
DROP INDEX IF EXISTS public.idx_detalle_vacaciones_solicitud_id;
DROP INDEX IF EXISTS public.idx_periodo_vacaciones_empleado_periodo;
DROP INDEX IF EXISTS public.idx_solicitud_vacaciones_estatus_fecha_final;
DROP INDEX IF EXISTS public.idx_solicitud_vacaciones_empleado_id;
DROP INDEX IF EXISTS public.idx_detalle_reposo_validados_dtreposo_id;
DROP INDEX IF EXISTS public.idx_detalle_reposo_tpreposo_id;
DROP INDEX IF EXISTS public.idx_detalle_reposo_ausencia_id;
DROP INDEX IF EXISTS public.idx_detalle_permiso_tppermiso_id;
DROP INDEX IF EXISTS public.idx_detalle_permiso_ausencia_id;
DROP INDEX IF EXISTS public.idx_ausencia_justificada_familia_id;
DROP INDEX IF EXISTS public.idx_ausencia_justificada_fechas;
DROP INDEX IF EXISTS public.idx_ausencia_justificada_tipo_fechas;
DROP INDEX IF EXISTS public.idx_ausencia_justificada_empleado_fin;
DROP INDEX IF EXISTS public.idx_detalle_asistencia_fecha_empleado;
DROP INDEX IF EXISTS public.idx_detalle_discapacidad_persona_id;
DROP INDEX IF EXISTS public.idx_documentos_vigentes_fecha;
DROP INDEX IF EXISTS public.idx_documentos_fecha_subida;
DROP INDEX IF EXISTS public.idx_documentos_persona_tipo_estatus;
DROP INDEX IF EXISTS public.idx_personas_fecha_nacimiento;
DROP INDEX IF EXISTS public.idx_personas_apellidos_nombres;
DROP INDEX IF EXISTS public.idx_empleados_codigo_empleado;
DROP INDEX IF EXISTS public.idx_empleados_estatus_actual;

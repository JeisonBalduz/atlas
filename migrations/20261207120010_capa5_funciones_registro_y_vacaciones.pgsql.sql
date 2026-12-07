-- Capa 5B: Funciones de registro y gestión de vacaciones/ausencias
-- +migrate Up

-- Función: fn_registrar_ausencia_justificada(p_empleado_id integer, p_fecha_inicio date, p_fecha_fin date, p_dias_ausencia smallint, p_tipo_ausencia smallint)
CREATE OR REPLACE FUNCTION public.fn_registrar_ausencia_justificada(p_empleado_id integer, p_fecha_inicio date, p_fecha_fin date, p_dias_ausencia smallint, p_tipo_ausencia smallint)
 RETURNS integer
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_nuevo_id INTEGER;
BEGIN
    INSERT INTO ausencia_justificada (
        empleado_id, 
        fecha_inicio, 
        fecha_fin, 
        dias_ausencia, 
        tipo_ausencia
    )
    VALUES (
        p_empleado_id, 
        p_fecha_inicio, 
        p_fecha_fin, 
        p_dias_ausencia, 
        p_tipo_ausencia
    )
    RETURNING ausencia_id INTO v_nuevo_id;

    RETURN v_nuevo_id;
END;
$function$;

-- Función: fn_registrar_detalle_permiso(p_ausencia_id integer, p_tppermiso_id integer, p_motivo character varying, p_remunerable boolean, p_fecha_solicitud timestamp with time zone)
CREATE OR REPLACE FUNCTION public.fn_registrar_detalle_permiso(p_ausencia_id integer, p_tppermiso_id integer, p_motivo character varying, p_remunerable boolean, p_fecha_solicitud timestamp with time zone)
 RETURNS text
 LANGUAGE plpgsql
AS $function$
BEGIN
    INSERT INTO detalle_permiso(
        ausencia_id,
        tppermiso_id,
        motivo,
        remunerable,
        fecha_solicitud
    )
    VALUES (
        p_ausencia_id,
        p_tppermiso_id,
        p_motivo,
        p_remunerable,
        p_fecha_solicitud
    );

    RETURN 'Registro de permisos asignado con exito';

EXCEPTION WHEN OTHERS THEN
    RETURN 'Error al registrar el permiso: ' || SQLERRM;
END;
$function$;

-- Función: fn_registrar_detalle_reposo(p_ausencia_id integer, p_tpreposo_id integer, p_descripcion character varying, p_tipo_institucion_emisora_id integer, p_fecha_solicitud timestamp with time zone, p_doctor character varying)
CREATE OR REPLACE FUNCTION public.fn_registrar_detalle_reposo(p_ausencia_id integer, p_tpreposo_id integer, p_descripcion character varying, p_tipo_institucion_emisora_id integer, p_fecha_solicitud timestamp with time zone, p_doctor character varying)
 RETURNS integer
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_nuevo_id INTEGER;
BEGIN
    INSERT INTO detalle_reposo (
        ausencia_id,
        tpreposo_id,
        descripcion,
        tipo_institucion_emisora_id,
        fecha_solicitud,
        doctor
    )
    VALUES (
        p_ausencia_id,
        p_tpreposo_id,
        p_descripcion,
        p_tipo_institucion_emisora_id,
        p_fecha_solicitud,
        p_doctor
    )
    RETURNING dtreposo_id INTO v_nuevo_id;

    RETURN v_nuevo_id;
END;
$function$;

-- Función: fn_registrar_detalle_reposo_valido(p_dtreposo_id integer, p_tpinstitucion_emisora_id integer, p_codigo character varying, p_num_aseguradora integer, p_fecha_expide date, p_medico character varying, p_clave integer)
CREATE OR REPLACE FUNCTION public.fn_registrar_detalle_reposo_valido(p_dtreposo_id integer, p_tpinstitucion_emisora_id integer, p_codigo character varying, p_num_aseguradora integer, p_fecha_expide date, p_medico character varying, p_clave integer)
 RETURNS integer
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_nuevo_id INTEGER;
BEGIN
    INSERT INTO detalle_reposo_validados (
        dtreposo_id,
        tpinstitucion_emisora_id,
        codigo,
        num_aseguradora,
        fecha_expide,
        medico,
        clave
    )
    VALUES (
        p_dtreposo_id,
        p_tpinstitucion_emisora_id,
        p_codigo,
        p_num_aseguradora,
        p_fecha_expide,
        p_medico,
        p_clave
    )
    RETURNING detalle_reposo_validado_id INTO v_nuevo_id;

    RETURN v_nuevo_id;
END;
$function$;

-- Función: fn_registrar_detalle_solicitud_reposo(p_solicitud_vacaciones_id integer, p_dtreposo_id integer, p_dias_afectados integer)
CREATE OR REPLACE FUNCTION public.fn_registrar_detalle_solicitud_reposo(p_solicitud_vacaciones_id integer, p_dtreposo_id integer, p_dias_afectados integer)
 RETURNS text
 LANGUAGE plpgsql
AS $function$
BEGIN
    -- Inserta directamente los valores proporcionados junto con la fecha actual limpia
    INSERT INTO detalle_solicitud_reposo (
        solicitud_vacaciones_id, 
        dtreposo_id, 
        dias_afectados, 
        fecha_registro
    )
    VALUES (
        p_solicitud_vacaciones_id, 
        p_dtreposo_id, 
        p_dias_afectados, 
        NOW()
    );

    RETURN 'Registro guardado con éxito';

EXCEPTION WHEN OTHERS THEN
    RETURN 'Error al registrar: ' || SQLERRM;
END;
$function$;

-- Función: fn_registrar_solicitud_vacaciones(p_empleado_id integer, p_dias_solicitados integer, p_fecha_inicio date, p_fecha_final date, p_gerencia boolean)
CREATE OR REPLACE FUNCTION public.fn_registrar_solicitud_vacaciones(p_empleado_id integer, p_dias_solicitados integer, p_fecha_inicio date, p_fecha_final date, p_gerencia boolean)
 RETURNS TABLE(descripcion text, disponibles integer, solicitados integer)
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_dias_disponibles_total INTEGER;
BEGIN
    -- VALIDACIÓN 1: No se puede registrar 0 días o negativos
    IF p_dias_solicitados <= 0 THEN
        descripcion := 'No se puede registrar 0 días o negativos de vacaciones.';
        disponibles := NULL;
        solicitados := NULL;
        RETURN NEXT;
        RETURN;
    END IF;

    -- Validar el total de días disponibles en períodos pendientes con saldo positivo
    SELECT SUM(dias_pendientes) INTO v_dias_disponibles_total
    FROM periodo_vacaciones
    WHERE empleado_id = p_empleado_id
      AND estado_vacaciones = 'Pendiente'
      AND dias_pendientes > 0;

    v_dias_disponibles_total := COALESCE(v_dias_disponibles_total, 0);

    -- VALIDACIÓN 2: Si no tiene suficientes días totales acumulados
    IF v_dias_disponibles_total < p_dias_solicitados THEN
        descripcion := 'El empleado no tiene suficientes días de vacaciones acumulados.';
        disponibles := v_dias_disponibles_total;
        solicitados := p_dias_solicitados;
        RETURN NEXT;
        RETURN;
    END IF;

    -- Registrar la solicitud (el estatus toma por defecto '1' y guardamos el empleado_id)
    INSERT INTO solicitud_vacaciones (empleado_id, dias_solicitado, dias_afectados, fecha_inicio, fecha_final, gerencia)
    VALUES (p_empleado_id, p_dias_solicitados, p_dias_solicitados, p_fecha_inicio, p_fecha_final, p_gerencia);

    -- Retorno exitoso indicando que la solicitud fue creada
    descripcion := 'Solicitud de vacaciones registrada con éxito y en espera de aprobación.';
    disponibles := v_dias_disponibles_total;
    solicitados := p_dias_solicitados;
    RETURN NEXT;
    RETURN;
END;
$function$;

-- Función: fn_registrar_tramite_seguimiento(p_persona_id integer, p_tipo_tramite_id integer, p_estatus_global character varying, p_usuario_ejecutador_id integer, p_usuario_aprobador_id integer, p_descripcion text, p_tramite_id integer, p_documento_id integer)
CREATE OR REPLACE FUNCTION public.fn_registrar_tramite_seguimiento(p_persona_id integer, p_tipo_tramite_id integer, p_estatus_global character varying, p_usuario_ejecutador_id integer, p_usuario_aprobador_id integer, p_descripcion text DEFAULT NULL::text, p_tramite_id integer DEFAULT NULL::integer, p_documento_id integer DEFAULT NULL::integer)
 RETURNS integer
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_tramite_id INTEGER := p_tramite_id;
BEGIN
    IF v_tramite_id IS NULL THEN
        INSERT INTO public.tramite (persona_id, tipo_tramite_id, estatus_global)
        VALUES (p_persona_id, p_tipo_tramite_id, p_estatus_global)
        RETURNING tramite_id INTO v_tramite_id;
    ELSE
        UPDATE public.tramite
        SET estatus_global = p_estatus_global
        WHERE tramite_id = v_tramite_id;
    END IF;

    INSERT INTO public.seguimiento_tramite (
        tramite_id, usuario_ejecutador_id, usuario_aprobador_id, estatus_tramite, descripcion
    ) VALUES (
        v_tramite_id, p_usuario_ejecutador_id, p_usuario_aprobador_id, p_estatus_global, p_descripcion
    );

    IF p_documento_id IS NOT NULL THEN
        INSERT INTO public.tramite_documento (tramite_id, documento_id)
        VALUES (v_tramite_id, p_documento_id)
        ON CONFLICT DO NOTHING;
    END IF;

    RETURN v_tramite_id;
END;
$function$;

-- Función: fn_reintegrar_vacaciones_por_reposo(p_empleado_id integer, p_fecha_inicio_reposo date, p_fecha_fin_reposo date, p_dtreposo_id integer)
CREATE OR REPLACE FUNCTION public.fn_reintegrar_vacaciones_por_reposo(p_empleado_id integer, p_fecha_inicio_reposo date, p_fecha_fin_reposo date, p_dtreposo_id integer)
 RETURNS text
 LANGUAGE plpgsql
AS $function$
DECLARE
    r_solicitud RECORD;
    v_inicio_cruce DATE;
    v_fin_cruce DATE;
    v_indice_inicio_vacacion INTEGER;
    v_indice_fin_vacacion INTEGER;
    
    r_detalle RECORD;
    v_inicio_bloque INTEGER;
    v_fin_bloque INTEGER;
    v_interseccion_inicio INTEGER;
    v_interseccion_fin INTEGER;
    v_dias_a_devolver INTEGER;
    v_total_dias_afectados INTEGER := 0;
    v_contador_encontradas INTEGER := 0;
BEGIN
    RAISE NOTICE '--- INICIANDO REINTEGRO PARA EMPLEADO: %, REPOSO: % al % ---', p_empleado_id, p_fecha_inicio_reposo, p_fecha_fin_reposo;

    -- 1. Buscar solicitudes aprobadas que crucen con el reposo (incluyendo estatus 2 y 4)
    FOR r_solicitud IN 
        SELECT solicitud_vacaciones_id, estatus, fecha_inicio, fecha_final
        FROM solicitud_vacaciones
        WHERE empleado_id = p_empleado_id
          AND estatus IN (2, 4) -- Abarca los estatus aprobados según tu base de datos
          AND (fecha_inicio <= p_fecha_fin_reposo AND fecha_final >= p_fecha_inicio_reposo)
    LOOP
        v_contador_encontradas := v_contador_encontradas + 1;
        RAISE NOTICE '¡Solicitud encontrada! ID: %, Estatus: %, Desde: %, Hasta: %', 
            r_solicitud.solicitud_vacaciones_id, r_solicitud.estatus, r_solicitud.fecha_inicio, r_solicitud.fecha_final;

        v_inicio_cruce := GREATEST(r_solicitud.fecha_inicio, p_fecha_inicio_reposo);
        v_fin_cruce := LEAST(r_solicitud.fecha_final, p_fecha_fin_reposo);

        IF v_inicio_cruce <= v_fin_cruce THEN
            v_indice_inicio_vacacion := (v_inicio_cruce - r_solicitud.fecha_inicio) + 1;
            v_indice_fin_vacacion := (v_fin_cruce - r_solicitud.fecha_inicio) + 1;

            v_inicio_bloque := 1;
            v_total_dias_afectados := 0;
            
            FOR r_detalle IN 
                SELECT dv.dt_vacaciones_id, dv.periodo_vacaciones_id, dv.dia_descontados
                FROM detalle_vacaciones dv
                WHERE dv.solicitud_vacaciones_id = r_solicitud.solicitud_vacaciones_id
                ORDER BY dv.dt_vacaciones_id ASC
            LOOP
                v_fin_bloque := v_inicio_bloque + r_detalle.dia_descontados - 1;

                v_interseccion_inicio := GREATEST(v_inicio_bloque, v_indice_inicio_vacacion);
                v_interseccion_fin := LEAST(v_fin_bloque, v_indice_fin_vacacion);

                IF v_interseccion_inicio <= v_interseccion_fin THEN
                    v_dias_a_devolver := (v_interseccion_fin - v_interseccion_inicio) + 1;

                    IF v_dias_a_devolver > 0 THEN
                        v_total_dias_afectados := v_total_dias_afectados + v_dias_a_devolver;
                        RAISE NOTICE '-> Devolviendo % días al periodo ID: %', v_dias_a_devolver, r_detalle.periodo_vacaciones_id;

                        -- Actualizar periodo de vacaciones devolviendo días y reabriéndolo a 'Pendiente' si estaba terminado/cerrado
                        UPDATE periodo_vacaciones
                        SET dias_pendientes = dias_pendientes + v_dias_a_devolver,
                            dias_disfrutados = GREATEST(0, dias_disfrutados - v_dias_a_devolver),
                            estado_vacaciones = CASE 
                                WHEN (estado_vacaciones IN ('Terminado', 'Terminadas', 'Cerrado') OR estado_vacaciones ILIKE '%cerrad%')
                                     AND (dias_pendientes + v_dias_a_devolver) > 0 
                                THEN 'Pendiente' 
                                ELSE estado_vacaciones 
                            END
                        WHERE periodo_vacaciones_id = r_detalle.periodo_vacaciones_id;
                    END IF;
                END IF;

                v_inicio_bloque := v_fin_bloque + 1;
            END LOOP;

            -- 2. Si hubo afectación, actualizamos a estatus 6 y registramos en la tabla puente
            IF v_total_dias_afectados > 0 THEN
                UPDATE solicitud_vacaciones
                SET estatus = 6
                WHERE solicitud_vacaciones_id = r_solicitud.solicitud_vacaciones_id;

                -- Usamos dtreposo_id que es el nombre real de tu columna
                INSERT INTO detalle_solicitud_reposo (solicitud_vacaciones_id, dtreposo_id, dias_afectados)
                VALUES (r_solicitud.solicitud_vacaciones_id, p_dtreposo_id, v_total_dias_afectados);
                
                RAISE NOTICE 'Actualizado con éxito';
            ELSE
                RAISE NOTICE 'Se encontró la solicitud pero el total de días afectados es de 0';
            END IF;
        END IF;
    END LOOP;

    IF v_contador_encontradas = 0 THEN
        RAISE NOTICE 'AVISO: No se encontró ninguna solicitud de vacaciones con estatus válido que cruce con esas fechas para el empleado';
    END IF;

    RETURN 'Proceso de interrupción finalizado con éxito.';
    
EXCEPTION WHEN OTHERS THEN
    RETURN 'Error al procesar: ' || SQLERRM;
END;
$function$;

-- +migrate Down

DROP FUNCTION IF EXISTS public.fn_registrar_ausencia_justificada(p_empleado_id integer, p_fecha_inicio date, p_fecha_fin date, p_dias_ausencia smallint, p_tipo_ausencia smallint);
DROP FUNCTION IF EXISTS public.fn_registrar_detalle_permiso(p_ausencia_id integer, p_tppermiso_id integer, p_motivo character varying, p_remunerable boolean, p_fecha_solicitud timestamp with time zone);
DROP FUNCTION IF EXISTS public.fn_registrar_detalle_reposo(p_ausencia_id integer, p_tpreposo_id integer, p_descripcion character varying, p_tipo_institucion_emisora_id integer, p_fecha_solicitud timestamp with time zone, p_doctor character varying);
DROP FUNCTION IF EXISTS public.fn_registrar_detalle_reposo_valido(p_dtreposo_id integer, p_tpinstitucion_emisora_id integer, p_codigo character varying, p_num_aseguradora integer, p_fecha_expide date, p_medico character varying, p_clave integer);
DROP FUNCTION IF EXISTS public.fn_registrar_detalle_solicitud_reposo(p_solicitud_vacaciones_id integer, p_dtreposo_id integer, p_dias_afectados integer);
DROP FUNCTION IF EXISTS public.fn_registrar_solicitud_vacaciones(p_empleado_id integer, p_dias_solicitados integer, p_fecha_inicio date, p_fecha_final date, p_gerencia boolean);
DROP FUNCTION IF EXISTS public.fn_registrar_tramite_seguimiento(p_persona_id integer, p_tipo_tramite_id integer, p_estatus_global character varying, p_usuario_ejecutador_id integer, p_usuario_aprobador_id integer, p_descripcion text, p_tramite_id integer, p_documento_id integer);
DROP FUNCTION IF EXISTS public.fn_reintegrar_vacaciones_por_reposo(p_empleado_id integer, p_fecha_inicio_reposo date, p_fecha_fin_reposo date, p_dtreposo_id integer);

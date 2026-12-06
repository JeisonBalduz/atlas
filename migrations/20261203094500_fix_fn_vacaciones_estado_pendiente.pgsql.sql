-- Atlas V4: Alinear estado_vacaciones ('Pendiente' / 'Terminado') en funciones de vacaciones
-- Corrige el filtro obsoleto 'Abiertas' en fn_registrar_solicitud_vacaciones y la reapertura
-- a 'Abiertas' / '%cerrado%' en fn_reintegrar_vacaciones_por_reposo.

CREATE OR REPLACE FUNCTION public.fn_registrar_solicitud_vacaciones(
    p_empleado_id integer,
    p_dias_solicitados integer,
    p_fecha_inicio date,
    p_fecha_final date,
    p_gerencia boolean
)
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

CREATE OR REPLACE FUNCTION public.fn_reintegrar_vacaciones_por_reposo(
    p_empleado_id integer,
    p_fecha_inicio_reposo date,
    p_fecha_fin_reposo date,
    p_dtreposo_id integer
)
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

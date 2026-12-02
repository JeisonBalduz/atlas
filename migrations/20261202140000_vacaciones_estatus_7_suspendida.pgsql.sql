-- Atlas V4: Separación de estatus 6 (Reposo) y estatus 7 (Suspendida manualmente) en Vacaciones
CREATE OR REPLACE VIEW public.vw_solicitudes_vacaciones AS
 SELECT slv.solicitud_vacaciones_id,
    e.empleado_id,
    ((upper((p.nacionalidad)::text) || '-'::text) || p.cedula) AS cedula,
    TRIM(BOTH FROM concat(p.primer_nombre, ' ', COALESCE(p.segundo_nombre, ''::character varying), ' ', p.primer_apellido, ' ', COALESCE(p.segundo_apellido, ''::character varying))) AS nombre_completo,
    slv.dias_solicitado,
    slv.dias_afectados,
    to_char((slv.fecha_inicio)::timestamp with time zone, 'DD-MM-YYYY'::text) AS fecha_inicio,
    to_char((slv.fecha_final)::timestamp with time zone, 'DD-MM-YYYY'::text) AS fecha_final,
        CASE
            WHEN (slv.estatus = 0) THEN 'Terminada'::text
            WHEN (slv.estatus = 1) THEN 'Pendiente'::text
            WHEN (slv.estatus = 2) THEN 'Aprobada por Talento Humano'::text
            WHEN (slv.estatus = 3) THEN 'Aprobación negada por Talento Humano'::text
            WHEN (slv.estatus = 4) THEN 'Aprobada por Gerencia'::text
            WHEN (slv.estatus = 5) THEN 'Aprobación negada por Gerencia'::text
            WHEN (slv.estatus = 6) THEN 'Reposo'::text
            WHEN (slv.estatus = 7) THEN 'Suspendida'::text
            ELSE 'Desconocido'::text
        END AS estatus_descripcion
   FROM ((solicitud_vacaciones slv
     JOIN empleados e ON ((slv.empleado_id = e.empleado_id)))
     JOIN personas p ON ((e.persona_id = p.persona_id)));

CREATE OR REPLACE FUNCTION public.fn_obtener_historial_vacacion(p_solicitud_id integer)
 RETURNS json
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_resultado JSON;
BEGIN
    SELECT json_build_object(
        'historial_solicitud', COALESCE((
            SELECT json_agg(
                json_build_object(
                    'historial_id', h.historial_id,
                    'estatus_id', h.estatus_id,
                    'estatus_texto', CASE h.estatus_id
                        WHEN 0 THEN 'Terminada'
                        WHEN 1 THEN 'Pendiente'
                        WHEN 2 THEN 'Aprobada por Talento Humano'
                        WHEN 3 THEN 'Negada por Talento Humano'
                        WHEN 4 THEN 'Aprobada por Gerencia'
                        WHEN 5 THEN 'Negada por Gerencia'
                        WHEN 6 THEN 'Reposo'
                        WHEN 7 THEN 'Suspendida'
                        ELSE 'Desconocido'
                    END,
                    'fecha', TO_CHAR(h.fecha_registro, 'DD-MM-YYYY'),
                    'hora', TO_CHAR(h.fecha_registro, 'HH12:MI:SS AM'),
                    'observacion', h.observacion
                ) ORDER BY h.fecha_registro ASC
            )
            FROM historial_vacaciones h
            WHERE h.solicitud_vacaciones_id = p_solicitud_id
        ), '[]'::json)
    ) INTO v_resultado;

    RETURN v_resultado;
END;
$function$;

CREATE OR REPLACE FUNCTION public.tg_procesar_descuento_vacaciones()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_periodo RECORD;
    v_dias_por_descontar INTEGER;
    v_dias_a_restar INTEGER;
    v_contador INT := 0;
    v_observacion TEXT := NULL;
BEGIN
    RAISE NOTICE '--- INICIANDO TRIGGER PARA SOLICITUD ID: % ---', NEW.solicitud_vacaciones_id;
    RAISE NOTICE 'Estatus anterior: %, Estatus nuevo: %, Gerencia: %', OLD.estatus, NEW.estatus, NEW.gerencia;

    -- 1. Registrar en el historial si el estatus cambió bajo las reglas correctas
    IF (OLD.estatus IS DISTINCT FROM NEW.estatus) THEN
        
        IF NEW.estatus = 0 THEN
            v_observacion := 'Vacaciones terminadas';
        ELSIF NEW.estatus = 1 THEN
            v_observacion := 'Vacaciones pendientes por aprobar';
        ELSIF NEW.estatus = 2 THEN
            v_observacion := 'Aprobado por el departamento de recursos humanos';
        ELSIF NEW.estatus = 3 THEN
            v_observacion := 'Aprobacion negada por la división de talento humano';
        ELSIF NEW.estatus = 4 AND NEW.gerencia = TRUE THEN
            v_observacion := 'Aprobado por la Gerencia Regional';
        ELSIF NEW.estatus = 5 AND NEW.gerencia = TRUE THEN
            v_observacion := 'Aprobacion negada por la Gerencia Regional';
        ELSIF NEW.estatus = 6 THEN
            v_observacion := 'Vacación suspendida / interrumpida por reposo médico';
        ELSIF NEW.estatus = 7 THEN
            v_observacion := 'Vacación suspendida manualmente con reintegro de días';
        END IF;

        IF v_observacion IS NOT NULL THEN
            INSERT INTO historial_vacaciones (solicitud_vacaciones_id, estatus_id, observacion)
            VALUES (NEW.solicitud_vacaciones_id, NEW.estatus, v_observacion);
            
            RAISE NOTICE 'Historial registrado exitosamente para el estatus: %', NEW.estatus;
        END IF;
    END IF;

    -- 2. Procesar el descuento de días usando exactamente tu lógica probada (de atrás hacia adelante)
    IF (OLD.estatus IS DISTINCT FROM NEW.estatus) AND (
       (NEW.estatus = 4 AND NEW.gerencia = TRUE) OR  
       (NEW.estatus = 2 AND NEW.gerencia = FALSE)
    ) THEN
        
        RAISE NOTICE '¡Condición de aprobación cumplida (Estatus/Gerencia)! Procesando descuento de días...';
        v_dias_por_descontar := NEW.dias_solicitado;

        FOR v_periodo IN  
            SELECT periodo_vacaciones_id, periodo, dias_pendientes
            FROM periodo_vacaciones
            WHERE empleado_id = NEW.empleado_id AND estado_vacaciones = 'Abiertas' AND dias_pendientes > 0
            ORDER BY periodo ASC
        LOOP
            v_contador := v_contador + 1;
            RAISE NOTICE 'Procesando período ID: %, Año: %, Días pendientes: %', v_periodo.periodo_vacaciones_id, v_periodo.periodo, v_periodo.dias_pendientes;
            
            EXIT WHEN v_dias_por_descontar <= 0;

            IF v_periodo.dias_pendientes >= v_dias_por_descontar THEN
                v_dias_a_restar := v_dias_por_descontar;
                v_dias_por_descontar := 0;
            ELSE
                v_dias_a_restar := v_periodo.dias_pendientes;
                v_dias_por_descontar := v_dias_por_descontar - v_periodo.dias_pendientes;
            END IF;

            UPDATE periodo_vacaciones
            SET dias_pendientes = dias_pendientes - v_dias_a_restar,
                dias_disfrutados = dias_disfrutados + v_dias_a_restar,
                estado_vacaciones = CASE WHEN (dias_pendientes - v_dias_a_restar) = 0 THEN 'Cerrado' ELSE estado_vacaciones END
            WHERE periodo_vacaciones_id = v_periodo.periodo_vacaciones_id;

            INSERT INTO detalle_vacaciones (solicitud_vacaciones_id, periodo_vacaciones_id, dia_descontados)
            VALUES (NEW.solicitud_vacaciones_id, v_periodo.periodo_vacaciones_id, v_dias_a_restar);
            
        END LOOP;
        
        RAISE NOTICE 'Total de períodos descontados: %', v_contador;
    ELSE
        RAISE NOTICE 'El trigger se disparó, pero no cumplió con la combinación requerida para el descuento de días.';
    END IF;

    RETURN NEW;
END;
$function$;

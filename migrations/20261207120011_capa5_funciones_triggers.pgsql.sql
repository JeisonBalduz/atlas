-- Capa 5C: Funciones de triggers (auditoría y vacaciones)
-- +migrate Up

-- Función: tg_procesar_descuento_vacaciones()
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
                END IF;
            END IF;

            IF (OLD.estatus IS DISTINCT FROM NEW.estatus) AND (
                (NEW.estatus = 4 AND NEW.gerencia = TRUE) OR
                (NEW.estatus = 2 AND NEW.gerencia = FALSE)
            ) THEN
                v_dias_por_descontar := NEW.dias_solicitado;

                FOR v_periodo IN
                    SELECT periodo_vacaciones_id, periodo, dias_pendientes
                    FROM periodo_vacaciones
                    WHERE empleado_id = NEW.empleado_id AND estado_vacaciones = 'Pendiente' AND dias_pendientes > 0
                    ORDER BY periodo ASC
                LOOP
                    v_contador := v_contador + 1;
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
                        estado_vacaciones = CASE WHEN (dias_pendientes - v_dias_a_restar) = 0 THEN 'Terminado' ELSE estado_vacaciones END
                    WHERE periodo_vacaciones_id = v_periodo.periodo_vacaciones_id;

                    INSERT INTO detalle_vacaciones (solicitud_vacaciones_id, periodo_vacaciones_id, dia_descontados)
                    VALUES (NEW.solicitud_vacaciones_id, v_periodo.periodo_vacaciones_id, v_dias_a_restar);
                END LOOP;
            END IF;

            RETURN NEW;
        END;
        $function$;

-- Función: tg_registrar_auditoria()
CREATE OR REPLACE FUNCTION public.tg_registrar_auditoria()
 RETURNS trigger
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_usuario_txt       TEXT := NULLIF(TRIM(current_setting('app.current_user_id', true)), '');
    v_usuario_id        INTEGER := CASE WHEN v_usuario_txt ~ '^\d+$' THEN v_usuario_txt::INTEGER ELSE NULL END;
    v_ip                TEXT := COALESCE(NULLIF(TRIM(current_setting('app.current_ip', true)), ''), '127.0.0.1');
    v_navegador         TEXT := COALESCE(NULLIF(TRIM(current_setting('app.current_browser', true)), ''), 'Sistema/DB');
    v_so                TEXT := NULLIF(TRIM(current_setting('app.current_os', true)), '');
    v_datos_anteriores  JSONB := NULL;
    v_datos_nuevos      JSONB := NULL;
    v_datos_ref         JSONB := NULL;
    v_campos_modif      TEXT[] := NULL;
    v_registro_id       TEXT := NULL;
    v_codigo            TEXT := UPPER(TG_OP) || '_' || UPPER(TG_TABLE_NAME);
    v_datos_usuario     JSONB := NULL;
BEGIN
    IF TG_OP = 'INSERT' THEN
        v_datos_nuevos := to_jsonb(NEW);
    ELSIF TG_OP = 'UPDATE' THEN
        v_datos_anteriores := to_jsonb(OLD);
        v_datos_nuevos := to_jsonb(NEW);
        SELECT ARRAY_AGG(clave)
          INTO v_campos_modif
          FROM (
              SELECT clave
              FROM jsonb_object_keys(v_datos_nuevos) AS clave
              WHERE (v_datos_anteriores -> clave) IS DISTINCT FROM (v_datos_nuevos -> clave)
          ) AS diff;

        -- Evitar registrar eventos vacíos cuando el UPDATE no modificó ningún campo
        IF v_campos_modif IS NULL OR array_length(v_campos_modif, 1) = 0 THEN
            RETURN NEW;
        END IF;
    ELSIF TG_OP = 'DELETE' THEN
        v_datos_anteriores := to_jsonb(OLD);
    END IF;

    v_datos_ref := COALESCE(v_datos_nuevos, v_datos_anteriores);

    -- Extraer identificador del registro afectado (claves conocidas + respaldo dinámico *_id para futuras tablas)
    v_registro_id := COALESCE(
        (v_datos_ref ->> (TG_TABLE_NAME || '_id')),
        (v_datos_ref ->> 'id'),
        (v_datos_ref ->> 'ausencia_id'),
        (v_datos_ref ->> 'empleado_id'),
        (v_datos_ref ->> 'persona_id'),
        (v_datos_ref ->> 'solicitud_vacaciones_id'),
        (v_datos_ref ->> 'periodo_vacaciones_id'),
        (v_datos_ref ->> 'documentos_id'),
        (v_datos_ref ->> 'usuario_id'),
        (v_datos_ref ->> 'tramite_id'),
        (v_datos_ref ->> 'seguimiento_id'),
        (v_datos_ref ->> 'familia_id'),
        (
            SELECT v_datos_ref ->> clave_id
            FROM jsonb_object_keys(v_datos_ref) AS clave_id
            WHERE clave_id LIKE '%_id'
              AND NULLIF(TRIM(v_datos_ref ->> clave_id), '') IS NOT NULL
            LIMIT 1
        )
    );

    -- Enriquecer snapshot del usuario autenticado y validar existencia para proteger la FK
    IF v_usuario_id IS NOT NULL THEN
        SELECT jsonb_build_object(
            'usuario_id', u.usuario_id,
            'usuario', u.nombre_usuario,
            'rol', r.rol
        )
        INTO v_datos_usuario
        FROM public.usuarios u
        LEFT JOIN public.rol r ON r.rol_id = u.rol_id
        WHERE u.usuario_id = v_usuario_id;

        IF NOT FOUND THEN
            v_usuario_id := NULL;
            v_datos_usuario := NULL;
        END IF;
    END IF;

    INSERT INTO public.auditoria (
        usuario_id, codigo, accion_realizada, navegador, sistema_operativo, ip,
        descripcion, datos_usuario, tabla_afectada, registro_id,
        datos_anteriores, datos_nuevos, campos_modificados
    ) VALUES (
        v_usuario_id,
        LEFT(v_codigo, 60),
        LEFT(TG_OP, 150),
        LEFT(v_navegador, 150),
        LEFT(v_so, 150),
        LEFT(v_ip, 40),
        TG_OP || ' en tabla ' || TG_TABLE_NAME || COALESCE(' (ID: ' || LEFT(v_registro_id, 64) || ')', ''),
        v_datos_usuario,
        LEFT(TG_TABLE_NAME, 63),
        LEFT(v_registro_id, 64),
        v_datos_anteriores,
        v_datos_nuevos,
        v_campos_modif
    );

    RETURN COALESCE(NEW, OLD);
END;
$function$;

-- +migrate Down

DROP FUNCTION IF EXISTS public.tg_procesar_descuento_vacaciones();
DROP FUNCTION IF EXISTS public.tg_registrar_auditoria();

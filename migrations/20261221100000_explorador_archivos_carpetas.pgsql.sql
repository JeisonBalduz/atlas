-- +migrate Up
-- =============================================================================
-- Explorador de Archivos (Google Drive + Agrupación estilo Android)
-- Tablas: public.carpetas_archivo, public.carpeta_empleado
-- Columnas en public.documentos: carpeta_id, subido_por_usuario_id,
--   actualizado_por_usuario_id, fecha_actualizacion
-- Funciones PL/pgSQL + Triggers sincronizados con public.tg_registrar_auditoria()
-- =============================================================================

-- 1. Tabla de carpetas personalizadas (Vista General / Grupos Android + Carpetas/Subcarpetas de Empleado)
CREATE TABLE IF NOT EXISTS public.carpetas_archivo (
    carpeta_id                 INTEGER GENERATED ALWAYS AS IDENTITY,
    nombre                     VARCHAR(120) NOT NULL,
    ambito                     VARCHAR(20) NOT NULL DEFAULT 'general',
    empleado_id                INTEGER NULL,
    carpeta_padre_id           INTEGER NULL,
    color                      VARCHAR(24) NOT NULL DEFAULT 'marca',
    creado_por_usuario_id      INTEGER NULL,
    actualizado_por_usuario_id INTEGER NULL,
    fecha_creacion             TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion        TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT carpetas_archivo_pkey PRIMARY KEY (carpeta_id),
    CONSTRAINT carpetas_archivo_ambito_chk CHECK (ambito IN ('general', 'empleado')),
    CONSTRAINT carpetas_archivo_ambito_empleado_chk CHECK (
        (ambito = 'general' AND empleado_id IS NULL) OR
        (ambito = 'empleado' AND empleado_id IS NOT NULL)
    ),
    CONSTRAINT carpetas_archivo_no_autopadre_chk CHECK (
        carpeta_padre_id IS NULL OR carpeta_padre_id <> carpeta_id
    ),
    CONSTRAINT carpetas_archivo_empleado_id_fkey FOREIGN KEY (empleado_id)
        REFERENCES public.empleados(empleado_id) ON DELETE CASCADE,
    CONSTRAINT carpetas_archivo_padre_id_fkey FOREIGN KEY (carpeta_padre_id)
        REFERENCES public.carpetas_archivo(carpeta_id) ON DELETE CASCADE,
    CONSTRAINT carpetas_archivo_creado_por_fkey FOREIGN KEY (creado_por_usuario_id)
        REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    CONSTRAINT carpetas_archivo_actualizado_por_fkey FOREIGN KEY (actualizado_por_usuario_id)
        REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_carpetas_archivo_ambito_padre
    ON public.carpetas_archivo USING btree (ambito, carpeta_padre_id);
CREATE INDEX IF NOT EXISTS idx_carpetas_archivo_empleado_padre
    ON public.carpetas_archivo USING btree (empleado_id, carpeta_padre_id)
    WHERE (empleado_id IS NOT NULL);
CREATE INDEX IF NOT EXISTS idx_carpetas_archivo_creado_por
    ON public.carpetas_archivo USING btree (creado_por_usuario_id)
    WHERE (creado_por_usuario_id IS NOT NULL);

-- Evitar carpetas con nombre duplicado (insensible a mayúsculas/espacios) dentro del mismo padre y ámbito
CREATE UNIQUE INDEX IF NOT EXISTS uq_carpetas_archivo_general_raiz
    ON public.carpetas_archivo (LOWER(BTRIM(nombre)))
    WHERE (ambito = 'general' AND carpeta_padre_id IS NULL);
CREATE UNIQUE INDEX IF NOT EXISTS uq_carpetas_archivo_general_hijo
    ON public.carpetas_archivo (carpeta_padre_id, LOWER(BTRIM(nombre)))
    WHERE (ambito = 'general' AND carpeta_padre_id IS NOT NULL);
CREATE UNIQUE INDEX IF NOT EXISTS uq_carpetas_archivo_empleado_raiz
    ON public.carpetas_archivo (empleado_id, LOWER(BTRIM(nombre)))
    WHERE (ambito = 'empleado' AND carpeta_padre_id IS NULL);
CREATE UNIQUE INDEX IF NOT EXISTS uq_carpetas_archivo_empleado_hijo
    ON public.carpetas_archivo (empleado_id, carpeta_padre_id, LOWER(BTRIM(nombre)))
    WHERE (ambito = 'empleado' AND carpeta_padre_id IS NOT NULL);

-- 2. Tabla de agrupación de carpetas de trabajadores dentro de grupos generales (estilo Android)
CREATE TABLE IF NOT EXISTS public.carpeta_empleado (
    carpeta_empleado_id     INTEGER GENERATED ALWAYS AS IDENTITY,
    carpeta_id              INTEGER NOT NULL,
    empleado_id             INTEGER NOT NULL,
    orden                   INTEGER NOT NULL DEFAULT 0,
    asignado_por_usuario_id INTEGER NULL,
    fecha_asignacion        TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT carpeta_empleado_pkey PRIMARY KEY (carpeta_empleado_id),
    CONSTRAINT uq_carpeta_empleado_unico UNIQUE (empleado_id),
    CONSTRAINT carpeta_empleado_carpeta_id_fkey FOREIGN KEY (carpeta_id)
        REFERENCES public.carpetas_archivo(carpeta_id) ON DELETE CASCADE,
    CONSTRAINT carpeta_empleado_empleado_id_fkey FOREIGN KEY (empleado_id)
        REFERENCES public.empleados(empleado_id) ON DELETE CASCADE,
    CONSTRAINT carpeta_empleado_asignado_por_fkey FOREIGN KEY (asignado_por_usuario_id)
        REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_carpeta_empleado_carpeta_id
    ON public.carpeta_empleado USING btree (carpeta_id, orden);

-- 3. Extensión no destructiva en public.documentos (ubicación lógica + trazabilidad de usuario)
ALTER TABLE public.documentos
    ADD COLUMN IF NOT EXISTS carpeta_id INTEGER NULL,
    ADD COLUMN IF NOT EXISTS subido_por_usuario_id INTEGER NULL,
    ADD COLUMN IF NOT EXISTS actualizado_por_usuario_id INTEGER NULL,
    ADD COLUMN IF NOT EXISTS fecha_actualizacion TIMESTAMPTZ NULL;

DO $do$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint WHERE conname = 'documentos_carpeta_id_fkey'
    ) THEN
        ALTER TABLE public.documentos
            ADD CONSTRAINT documentos_carpeta_id_fkey
            FOREIGN KEY (carpeta_id) REFERENCES public.carpetas_archivo(carpeta_id) ON DELETE SET NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint WHERE conname = 'documentos_subido_por_fkey'
    ) THEN
        ALTER TABLE public.documentos
            ADD CONSTRAINT documentos_subido_por_fkey
            FOREIGN KEY (subido_por_usuario_id) REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint WHERE conname = 'documentos_actualizado_por_fkey'
    ) THEN
        ALTER TABLE public.documentos
            ADD CONSTRAINT documentos_actualizado_por_fkey
            FOREIGN KEY (actualizado_por_usuario_id) REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL;
    END IF;
END
$do$;

CREATE INDEX IF NOT EXISTS idx_documentos_carpeta_id
    ON public.documentos USING btree (carpeta_id)
    WHERE (carpeta_id IS NOT NULL);

-- 4. Función trigger: validar jerarquía sin ciclos + autocompletar auditoría de usuario en carpetas_archivo
CREATE OR REPLACE FUNCTION public.fn_validar_jerarquia_carpeta()
RETURNS trigger
LANGUAGE plpgsql
AS $function$
DECLARE
    v_usuario_txt TEXT := NULLIF(TRIM(current_setting('app.current_user_id', true)), '');
    v_usuario_id  INTEGER := CASE WHEN v_usuario_txt ~ '^\d+$' THEN v_usuario_txt::INTEGER ELSE NULL END;
    v_padre       RECORD;
    v_hay_ciclo   BOOLEAN := FALSE;
BEGIN
    NEW.nombre := BTRIM(COALESCE(NEW.nombre, ''));
    IF NEW.nombre = '' THEN
        RAISE EXCEPTION 'El nombre de la carpeta no puede estar vacío.';
    END IF;

    IF NEW.carpeta_padre_id IS NOT NULL THEN
        SELECT carpeta_id, ambito, empleado_id
          INTO v_padre
          FROM public.carpetas_archivo
         WHERE carpeta_id = NEW.carpeta_padre_id;

        IF NOT FOUND THEN
            RAISE EXCEPTION 'La carpeta padre #% no existe.', NEW.carpeta_padre_id;
        END IF;

        IF v_padre.ambito IS DISTINCT FROM NEW.ambito OR v_padre.empleado_id IS DISTINCT FROM NEW.empleado_id THEN
            RAISE EXCEPTION 'La carpeta padre debe pertenecer al mismo ámbito y trabajador.';
        END IF;

        IF TG_OP = 'UPDATE' AND NEW.carpeta_id IS NOT NULL THEN
            WITH RECURSIVE ancestros AS (
                SELECT carpeta_id, carpeta_padre_id
                  FROM public.carpetas_archivo
                 WHERE carpeta_id = NEW.carpeta_padre_id
                UNION ALL
                SELECT c.carpeta_id, c.carpeta_padre_id
                  FROM public.carpetas_archivo c
                  INNER JOIN ancestros a ON a.carpeta_padre_id = c.carpeta_id
            )
            SELECT EXISTS (SELECT 1 FROM ancestros WHERE carpeta_id = NEW.carpeta_id)
              INTO v_hay_ciclo;

            IF v_hay_ciclo THEN
                RAISE EXCEPTION 'No se puede mover una carpeta dentro de una de sus propias subcarpetas.';
            END IF;
        END IF;
    END IF;

    IF TG_OP = 'INSERT' THEN
        IF NEW.creado_por_usuario_id IS NULL THEN
            NEW.creado_por_usuario_id := v_usuario_id;
        END IF;
        IF NEW.actualizado_por_usuario_id IS NULL THEN
            NEW.actualizado_por_usuario_id := COALESCE(NEW.creado_por_usuario_id, v_usuario_id);
        END IF;
        NEW.fecha_creacion := COALESCE(NEW.fecha_creacion, CURRENT_TIMESTAMP);
        NEW.fecha_actualizacion := CURRENT_TIMESTAMP;
    ELSIF TG_OP = 'UPDATE' THEN
        NEW.actualizado_por_usuario_id := COALESCE(v_usuario_id, NEW.actualizado_por_usuario_id);
        NEW.fecha_actualizacion := CURRENT_TIMESTAMP;
    END IF;

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS tg_validar_jerarquia_carpeta ON public.carpetas_archivo;
CREATE TRIGGER tg_validar_jerarquia_carpeta
    BEFORE INSERT OR UPDATE ON public.carpetas_archivo
    FOR EACH ROW EXECUTE FUNCTION public.fn_validar_jerarquia_carpeta();

-- 5. Función trigger: autocompletar usuario asignador en carpeta_empleado
CREATE OR REPLACE FUNCTION public.fn_trazabilidad_carpeta_empleado()
RETURNS trigger
LANGUAGE plpgsql
AS $function$
DECLARE
    v_usuario_txt TEXT := NULLIF(TRIM(current_setting('app.current_user_id', true)), '');
    v_usuario_id  INTEGER := CASE WHEN v_usuario_txt ~ '^\d+$' THEN v_usuario_txt::INTEGER ELSE NULL END;
    v_ambito      VARCHAR(20);
BEGIN
    SELECT ambito INTO v_ambito FROM public.carpetas_archivo WHERE carpeta_id = NEW.carpeta_id;
    IF v_ambito IS DISTINCT FROM 'general' THEN
        RAISE EXCEPTION 'Solo se pueden agrupar trabajadores dentro de carpetas de ámbito general.';
    END IF;

    NEW.asignado_por_usuario_id := COALESCE(NEW.asignado_por_usuario_id, v_usuario_id);
    NEW.fecha_asignacion := CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS tg_trazabilidad_carpeta_empleado ON public.carpeta_empleado;
CREATE TRIGGER tg_trazabilidad_carpeta_empleado
    BEFORE INSERT OR UPDATE ON public.carpeta_empleado
    FOR EACH ROW EXECUTE FUNCTION public.fn_trazabilidad_carpeta_empleado();

-- 6. Función trigger: autocompletar trazabilidad de usuario en public.documentos
CREATE OR REPLACE FUNCTION public.tg_documentos_trazabilidad()
RETURNS trigger
LANGUAGE plpgsql
AS $function$
DECLARE
    v_usuario_txt TEXT := NULLIF(TRIM(current_setting('app.current_user_id', true)), '');
    v_usuario_id  INTEGER := CASE WHEN v_usuario_txt ~ '^\d+$' THEN v_usuario_txt::INTEGER ELSE NULL END;
BEGIN
    IF TG_OP = 'INSERT' THEN
        IF NEW.subido_por_usuario_id IS NULL THEN
            NEW.subido_por_usuario_id := v_usuario_id;
        END IF;
        IF NEW.actualizado_por_usuario_id IS NULL THEN
            NEW.actualizado_por_usuario_id := COALESCE(NEW.subido_por_usuario_id, v_usuario_id);
        END IF;
    ELSIF TG_OP = 'UPDATE' THEN
        NEW.actualizado_por_usuario_id := COALESCE(v_usuario_id, NEW.actualizado_por_usuario_id);
        NEW.fecha_actualizacion := CURRENT_TIMESTAMP;
    END IF;

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS tg_documentos_trazabilidad ON public.documentos;
CREATE TRIGGER tg_documentos_trazabilidad
    BEFORE INSERT OR UPDATE ON public.documentos
    FOR EACH ROW EXECUTE FUNCTION public.tg_documentos_trazabilidad();

-- 7. Funciones SQL STABLE para cálculo eficiente de peso (bytes) y conteo de archivos
CREATE OR REPLACE FUNCTION public.fn_peso_carpeta_empleado(p_empleado_id INTEGER)
RETURNS TABLE(total_archivos BIGINT, peso_total_bytes BIGINT)
LANGUAGE sql
STABLE
AS $function$
    WITH personas_relacionadas AS (
        SELECT e.persona_id
          FROM public.empleados e
         WHERE e.empleado_id = p_empleado_id
        UNION
        SELECT f.persona_id
          FROM public.familiares f
         WHERE f.empleado_id = p_empleado_id
    )
    SELECT
        COUNT(d.documentos_id)::BIGINT AS total_archivos,
        COALESCE(SUM(d.tamano), 0)::BIGINT AS peso_total_bytes
      FROM public.documentos d
      INNER JOIN personas_relacionadas pr ON pr.persona_id = d.persona_id;
$function$;

CREATE OR REPLACE FUNCTION public.fn_peso_carpeta_archivo(p_carpeta_id INTEGER)
RETURNS TABLE(total_archivos BIGINT, peso_total_bytes BIGINT)
LANGUAGE sql
STABLE
AS $function$
    WITH RECURSIVE subcarpetas AS (
        SELECT carpeta_id, ambito
          FROM public.carpetas_archivo
         WHERE carpeta_id = p_carpeta_id
        UNION ALL
        SELECT c.carpeta_id, c.ambito
          FROM public.carpetas_archivo c
          INNER JOIN subcarpetas sc ON c.carpeta_padre_id = sc.carpeta_id
    ),
    docs_directos AS (
        SELECT d.documentos_id, d.tamano
          FROM public.documentos d
          INNER JOIN subcarpetas sc ON sc.carpeta_id = d.carpeta_id
    ),
    docs_empleados_agrupados AS (
        SELECT DISTINCT d.documentos_id, d.tamano
          FROM public.carpeta_empleado ce
          INNER JOIN subcarpetas sc ON sc.carpeta_id = ce.carpeta_id
          INNER JOIN public.empleados e ON e.empleado_id = ce.empleado_id
          LEFT JOIN public.familiares f ON f.empleado_id = ce.empleado_id
          INNER JOIN public.documentos d ON d.persona_id = e.persona_id OR d.persona_id = f.persona_id
    ),
    todos_docs AS (
        SELECT documentos_id, tamano FROM docs_directos
        UNION
        SELECT documentos_id, tamano FROM docs_empleados_agrupados
    )
    SELECT
        COUNT(documentos_id)::BIGINT AS total_archivos,
        COALESCE(SUM(tamano), 0)::BIGINT AS peso_total_bytes
      FROM todos_docs;
$function$;

-- 8. Actualizar tg_registrar_auditoria() para reconocer explícitamente carpeta_id y carpeta_empleado_id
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

        IF v_campos_modif IS NULL OR array_length(v_campos_modif, 1) = 0 THEN
            RETURN NEW;
        END IF;
    ELSIF TG_OP = 'DELETE' THEN
        v_datos_anteriores := to_jsonb(OLD);
    END IF;

    v_datos_ref := COALESCE(v_datos_nuevos, v_datos_anteriores);

    v_registro_id := COALESCE(
        (v_datos_ref ->> (TG_TABLE_NAME || '_id')),
        (v_datos_ref ->> 'id'),
        (v_datos_ref ->> 'carpeta_id'),
        (v_datos_ref ->> 'carpeta_empleado_id'),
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

-- 9. Conectar las tablas nuevas al trigger global de auditoría
DROP TRIGGER IF EXISTS tg_auditoria_carpetas_archivo ON public.carpetas_archivo;
CREATE TRIGGER tg_auditoria_carpetas_archivo
    AFTER INSERT OR DELETE OR UPDATE ON public.carpetas_archivo
    FOR EACH ROW EXECUTE FUNCTION public.tg_registrar_auditoria();

DROP TRIGGER IF EXISTS tg_auditoria_carpeta_empleado ON public.carpeta_empleado;
CREATE TRIGGER tg_auditoria_carpeta_empleado
    AFTER INSERT OR DELETE OR UPDATE ON public.carpeta_empleado
    FOR EACH ROW EXECUTE FUNCTION public.tg_registrar_auditoria();

-- +migrate Down
DROP TRIGGER IF EXISTS tg_auditoria_carpeta_empleado ON public.carpeta_empleado;
DROP TRIGGER IF EXISTS tg_auditoria_carpetas_archivo ON public.carpetas_archivo;
DROP TRIGGER IF EXISTS tg_documentos_trazabilidad ON public.documentos;
DROP TRIGGER IF EXISTS tg_trazabilidad_carpeta_empleado ON public.carpeta_empleado;
DROP TRIGGER IF EXISTS tg_validar_jerarquia_carpeta ON public.carpetas_archivo;

DROP FUNCTION IF EXISTS public.fn_peso_carpeta_archivo(INTEGER);
DROP FUNCTION IF EXISTS public.fn_peso_carpeta_empleado(INTEGER);
DROP FUNCTION IF EXISTS public.tg_documentos_trazabilidad();
DROP FUNCTION IF EXISTS public.fn_trazabilidad_carpeta_empleado();
DROP FUNCTION IF EXISTS public.fn_validar_jerarquia_carpeta();

DROP INDEX IF EXISTS public.idx_documentos_carpeta_id;
ALTER TABLE public.documentos
    DROP CONSTRAINT IF EXISTS documentos_actualizado_por_fkey,
    DROP CONSTRAINT IF EXISTS documentos_subido_por_fkey,
    DROP CONSTRAINT IF EXISTS documentos_carpeta_id_fkey,
    DROP COLUMN IF EXISTS fecha_actualizacion,
    DROP COLUMN IF EXISTS actualizado_por_usuario_id,
    DROP COLUMN IF EXISTS subido_por_usuario_id,
    DROP COLUMN IF EXISTS carpeta_id;

DROP TABLE IF EXISTS public.carpeta_empleado;
DROP TABLE IF EXISTS public.carpetas_archivo;

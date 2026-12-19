-- ============================================================================
-- Migración: Portal Empleado, Jubilados, Ingresos (Postulantes), Egresos,
--            Traslados e Historial Unificado de Movimientos con Triggers.
-- ============================================================================
-- +migrate Up

-- ----------------------------------------------------------------------------
-- 1. TABLA DEDICADA: public.ingresos_postulantes (Flujo completo de Ingresos)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.ingresos_postulantes (
    ingreso_postulante_id INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    primer_nombre         VARCHAR(100) NOT NULL,
    primer_apellido       VARCHAR(100) NOT NULL,
    telefono              VARCHAR(20)  NOT NULL,
    nivel_academico_id    INTEGER      NOT NULL REFERENCES public.nivel_academicos(nivel_academico_id),
    carrera_id            INTEGER      NULL     REFERENCES public.carrera(carrera_id),
    nacionalidad          VARCHAR(2)   NULL,
    cedula                INTEGER      NULL,
    correo                VARCHAR(255) NULL,
    estatus               VARCHAR(30)  NOT NULL DEFAULT 'EN_ESPERA',
    usuario_jefatura_id   INTEGER      NULL     REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    usuario_registro_id   INTEGER      NULL     REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    fecha_asignacion_jefe TIMESTAMPTZ  NULL,
    fecha_decision_jefe   TIMESTAMPTZ  NULL,
    fecha_entrevista      TIMESTAMPTZ  NULL,
    fecha_formalizacion   TIMESTAMPTZ  NULL,
    observaciones         TEXT         NULL,
    persona_id            INTEGER      NULL     REFERENCES public.personas(persona_id) ON DELETE SET NULL,
    empleado_id           INTEGER      NULL     REFERENCES public.empleados(empleado_id) ON DELETE SET NULL,
    creado_en             TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en        TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_ingresos_postulantes_estatus CHECK (
        estatus IN (
            'EN_ESPERA',
            'ASIGNADO_JEFATURA',
            'ENTREVISTA',
            'RECHAZADO',
            'SELECCIONADO',
            'PENDIENTE',
            'FORMALIZADO'
        )
    )
);

CREATE INDEX IF NOT EXISTS idx_ingresos_post_estatus       ON public.ingresos_postulantes (estatus);
CREATE INDEX IF NOT EXISTS idx_ingresos_post_nivel_carrera ON public.ingresos_postulantes (nivel_academico_id, carrera_id);
CREATE INDEX IF NOT EXISTS idx_ingresos_post_jefatura      ON public.ingresos_postulantes (usuario_jefatura_id, estatus);
CREATE INDEX IF NOT EXISTS idx_ingresos_post_creado_en     ON public.ingresos_postulantes (creado_en DESC);

-- ----------------------------------------------------------------------------
-- 2. TABLA: public.ingresos_postulantes_documentos (Títulos, Cursos, Recaudos)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.ingresos_postulantes_documentos (
    ingreso_doc_id        INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    ingreso_postulante_id INTEGER      NOT NULL REFERENCES public.ingresos_postulantes(ingreso_postulante_id) ON DELETE CASCADE,
    tipo_documento_id     INTEGER      NOT NULL REFERENCES public.tipo_documentos(tpdocumentos_id),
    categoria             VARCHAR(30)  NOT NULL,
    etiqueta_detalle      VARCHAR(180) NULL,
    ruta                  VARCHAR(255) NOT NULL,
    nombre_original       VARCHAR(255) NOT NULL,
    tamano                INTEGER      NOT NULL,
    formato               VARCHAR(10)  NOT NULL,
    documento_id          INTEGER      NULL REFERENCES public.documentos(documentos_id) ON DELETE SET NULL,
    usuario_subida_id     INTEGER      NULL REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    fecha_subida          TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_ingresos_docs_categoria CHECK (
        categoria IN ('TITULO', 'CURSO', 'RECAUDO_BASE', 'NOTIFICACION', 'CONTRATO')
    )
);

CREATE INDEX IF NOT EXISTS idx_ingresos_docs_postulante ON public.ingresos_postulantes_documentos (ingreso_postulante_id, categoria);

-- ----------------------------------------------------------------------------
-- 3. TABLA: public.jubilados_registros (Jubilaciones INCES y Fe de Vida)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.jubilados_registros (
    jubilado_id                 INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    empleado_id                 INTEGER      NOT NULL UNIQUE REFERENCES public.empleados(empleado_id) ON DELETE RESTRICT,
    tipo_jubilacion             VARCHAR(30)  NOT NULL,
    subtipo_especial            VARCHAR(40)  NULL,
    aprobacion_gerencia_general BOOLEAN      NOT NULL DEFAULT FALSE,
    anos_servicio               SMALLINT     NULL,
    edad_al_jubilar             SMALLINT     NULL,
    fecha_jubilacion            DATE         NOT NULL DEFAULT CURRENT_DATE,
    numero_resolucion           VARCHAR(50)  NULL,
    fe_vida_vigente             BOOLEAN      NOT NULL DEFAULT FALSE,
    fe_vida_fecha_ultima        DATE         NULL,
    fe_vida_fecha_vencimiento   DATE         NULL,
    reside_exterior             BOOLEAN      NOT NULL DEFAULT FALSE,
    pais_residencia             VARCHAR(100) NULL,
    exposicion_motivos_exterior TEXT         NULL,
    estatus                     VARCHAR(30)  NOT NULL DEFAULT 'ACTIVO',
    observaciones               TEXT         NULL,
    usuario_registro_id         INTEGER      NULL REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    creado_en                   TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en              TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_jubilados_tipo CHECK (
        tipo_jubilacion IN ('REGLAMENTARIA', 'ESPECIAL', 'RECONVENCION_LABORAL')
    ),
    CONSTRAINT chk_jubilados_subtipo_especial CHECK (
        subtipo_especial IS NULL OR subtipo_especial IN ('COMPENSACION_EDAD', 'SALUD_INCAPACIDAD', 'MERITO')
    ),
    CONSTRAINT chk_jubilados_estatus CHECK (
        estatus IN ('EN_TRAMITE', 'ACTIVO', 'SUSPENDIDO_FE_VIDA', 'FALLECIDO')
    )
);

CREATE INDEX IF NOT EXISTS idx_jubilados_tipo_estatus ON public.jubilados_registros (tipo_jubilacion, estatus);
CREATE INDEX IF NOT EXISTS idx_jubilados_fecha        ON public.jubilados_registros (fecha_jubilacion DESC);
CREATE INDEX IF NOT EXISTS idx_jubilados_fe_vida      ON public.jubilados_registros (fe_vida_vigente, fe_vida_fecha_vencimiento);

-- ----------------------------------------------------------------------------
-- 4. EXTENSIÓN SEGURA: public.detalle_egreso (Preserva las 200 filas actuales)
-- ----------------------------------------------------------------------------
ALTER TABLE public.detalle_egreso
    ADD COLUMN IF NOT EXISTS categoria_egreso       VARCHAR(40)  NULL,
    ADD COLUMN IF NOT EXISTS subtipo_egreso         VARCHAR(60)  NULL,
    ADD COLUMN IF NOT EXISTS estatus_flujo          VARCHAR(40)  NOT NULL DEFAULT 'CERRADO_ENVIADO_CARACAS',
    ADD COLUMN IF NOT EXISTS documento_principal_id INTEGER      NULL REFERENCES public.documentos(documentos_id) ON DELETE SET NULL,
    ADD COLUMN IF NOT EXISTS observacion_etapa      TEXT         NULL,
    ADD COLUMN IF NOT EXISTS usuario_registro_id    INTEGER      NULL REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    ADD COLUMN IF NOT EXISTS actualizado_en         TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE public.detalle_egreso
    DROP CONSTRAINT IF EXISTS chk_detalle_egreso_estatus_flujo;

ALTER TABLE public.detalle_egreso
    ADD CONSTRAINT chk_detalle_egreso_estatus_flujo CHECK (
        estatus_flujo IN (
            'SOLICITUD',
            'REVISION_JEFA_RRHH',
            'APROBACION_REGIONAL',
            'CERRADO_ENVIADO_CARACAS',
            'RECHAZADO'
        )
    );

ALTER TABLE public.detalle_egreso
    DROP CONSTRAINT IF EXISTS chk_detalle_egreso_categoria;

ALTER TABLE public.detalle_egreso
    ADD CONSTRAINT chk_detalle_egreso_categoria CHECK (
        categoria_egreso IS NULL OR categoria_egreso IN (
            'JUBILACION',
            'PRESTACION_SERVICIOS',
            'PENSION',
            'FALLECIMIENTO'
        )
    );

CREATE INDEX IF NOT EXISTS idx_detalle_egreso_flujo ON public.detalle_egreso (estatus_flujo, fecha DESC);
CREATE INDEX IF NOT EXISTS idx_detalle_egreso_cat   ON public.detalle_egreso (categoria_egreso, tpegreso_id);

-- ----------------------------------------------------------------------------
-- 5. EXTENSIÓN SEGURA: public.detalle_traslado
-- ----------------------------------------------------------------------------
ALTER TABLE public.detalle_traslado
    ADD COLUMN IF NOT EXISTS tipo_traslado       VARCHAR(40)  NOT NULL DEFAULT 'INTERNO_DEPARTAMENTO',
    ADD COLUMN IF NOT EXISTS ente_externo        VARCHAR(180) NULL,
    ADD COLUMN IF NOT EXISTS fecha_fin_comision  DATE         NULL,
    ADD COLUMN IF NOT EXISTS numero_memorando    VARCHAR(50)  NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS documento_id        INTEGER      NULL REFERENCES public.documentos(documentos_id) ON DELETE SET NULL,
    ADD COLUMN IF NOT EXISTS estatus_traslado    VARCHAR(30)  NOT NULL DEFAULT 'EJECUTADO',
    ADD COLUMN IF NOT EXISTS usuario_registro_id INTEGER      NULL REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    ADD COLUMN IF NOT EXISTS creado_en           TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE public.detalle_traslado
    DROP CONSTRAINT IF EXISTS chk_detalle_traslado_tipo;

ALTER TABLE public.detalle_traslado
    ADD CONSTRAINT chk_detalle_traslado_tipo CHECK (
        tipo_traslado IN ('INTERNO_DEPARTAMENTO', 'OTRO_CENTRO_SEDE', 'COMISION_SERVICIO')
    );

ALTER TABLE public.detalle_traslado
    DROP CONSTRAINT IF EXISTS chk_detalle_traslado_estatus;

ALTER TABLE public.detalle_traslado
    ADD CONSTRAINT chk_detalle_traslado_estatus CHECK (
        estatus_traslado IN ('PENDIENTE', 'EJECUTADO', 'FINALIZADO', 'ANULADO')
    );

CREATE INDEX IF NOT EXISTS idx_detalle_traslado_tipo_fecha ON public.detalle_traslado (tipo_traslado, fecha_notificacion DESC);
CREATE INDEX IF NOT EXISTS idx_detalle_traslado_mov        ON public.detalle_traslado (dtmovimiento_id);

-- ----------------------------------------------------------------------------
-- 6. TABLA INMUTABLE: public.historial_movimientos_empleado (Auditoría Total)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.historial_movimientos_empleado (
    historial_movimiento_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    modulo                  VARCHAR(30)  NOT NULL,
    entidad_tabla           VARCHAR(60)  NOT NULL,
    entidad_id              INTEGER      NOT NULL,
    empleado_id             INTEGER      NULL REFERENCES public.empleados(empleado_id) ON DELETE SET NULL,
    ingreso_postulante_id   INTEGER      NULL REFERENCES public.ingresos_postulantes(ingreso_postulante_id) ON DELETE CASCADE,
    accion                  VARCHAR(60)  NOT NULL,
    estatus_anterior        VARCHAR(60)  NULL,
    estatus_nuevo           VARCHAR(60)  NOT NULL,
    motivo_detalle          TEXT         NULL,
    datos_extra             JSONB        NULL,
    usuario_id              INTEGER      NULL REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    fecha_evento            TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_hist_mov_modulo CHECK (
        modulo IN ('INGRESO', 'EGRESO', 'TRASLADO', 'JUBILACION')
    )
);

CREATE INDEX IF NOT EXISTS idx_hist_mov_empleado_fecha   ON public.historial_movimientos_empleado (empleado_id, fecha_evento DESC);
CREATE INDEX IF NOT EXISTS idx_hist_mov_postulante_fecha ON public.historial_movimientos_empleado (ingreso_postulante_id, fecha_evento DESC);
CREATE INDEX IF NOT EXISTS idx_hist_mov_modulo_fecha     ON public.historial_movimientos_empleado (modulo, fecha_evento DESC);
CREATE INDEX IF NOT EXISTS idx_hist_mov_entidad          ON public.historial_movimientos_empleado (entidad_tabla, entidad_id);

-- ----------------------------------------------------------------------------
-- 7. FUNCIÓN AUXILIAR: resolver usuario autenticado desde sesión PostgreSQL
-- ----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION public.fn_resolver_usuario_sesion(p_fallback_usuario_id INTEGER DEFAULT NULL)
RETURNS INTEGER
LANGUAGE plpgsql
AS $function$
DECLARE
    v_txt TEXT := NULLIF(TRIM(current_setting('app.current_user_id', true)), '');
    v_uid INTEGER := NULL;
BEGIN
    IF v_txt ~ '^\d+$' THEN
        v_uid := v_txt::INTEGER;
    ELSE
        v_uid := p_fallback_usuario_id;
    END IF;

    IF v_uid IS NOT NULL AND EXISTS (SELECT 1 FROM public.usuarios WHERE usuario_id = v_uid) THEN
        RETURN v_uid;
    END IF;

    RETURN NULL;
END;
$function$;

-- ----------------------------------------------------------------------------
-- 8. TRIGGERS AUTOMÁTICOS DE HISTORIAL DE MOVIMIENTOS
-- ----------------------------------------------------------------------------

-- 8A. Trigger para INGRESOS (Postulantes -> Empleado)
CREATE OR REPLACE FUNCTION public.tg_hist_mov_ingresos_postulantes()
RETURNS trigger
LANGUAGE plpgsql
AS $function$
DECLARE
    v_uid INTEGER := public.fn_resolver_usuario_sesion(NEW.usuario_registro_id);
    v_accion VARCHAR(60);
    v_detalle TEXT;
BEGIN
    IF TG_OP = 'INSERT' THEN
        INSERT INTO public.historial_movimientos_empleado (
            modulo, entidad_tabla, entidad_id, empleado_id, ingreso_postulante_id,
            accion, estatus_anterior, estatus_nuevo, motivo_detalle, datos_extra, usuario_id
        ) VALUES (
            'INGRESO', 'ingresos_postulantes', NEW.ingreso_postulante_id, NEW.empleado_id, NEW.ingreso_postulante_id,
            'REGISTRO_POSTULANTE', NULL, NEW.estatus,
            COALESCE(NULLIF(TRIM(NEW.observaciones), ''), 'Registro inicial de posible ingreso.'),
            jsonb_build_object(
                'nombre', NEW.primer_nombre || ' ' || NEW.primer_apellido,
                'telefono', NEW.telefono,
                'nivel_academico_id', NEW.nivel_academico_id,
                'carrera_id', NEW.carrera_id
            ),
            v_uid
        );
        RETURN NEW;
    END IF;

    -- Backfill automático de empleado_id en el historial previo del postulante al formalizar
    IF OLD.empleado_id IS NULL AND NEW.empleado_id IS NOT NULL THEN
        UPDATE public.historial_movimientos_empleado
           SET empleado_id = NEW.empleado_id
         WHERE ingreso_postulante_id = NEW.ingreso_postulante_id
           AND empleado_id IS NULL;
    END IF;

    IF (OLD.estatus IS DISTINCT FROM NEW.estatus)
       OR (OLD.usuario_jefatura_id IS DISTINCT FROM NEW.usuario_jefatura_id)
       OR (OLD.empleado_id IS DISTINCT FROM NEW.empleado_id) THEN

        v_accion := CASE
            WHEN NEW.estatus = 'ASIGNADO_JEFATURA' THEN 'ASIGNACION_JEFATURA'
            WHEN NEW.estatus = 'ENTREVISTA'        THEN 'APROBACION_JEFATURA'
            WHEN NEW.estatus = 'RECHAZADO'         THEN 'RECHAZO_CANDIDATO'
            WHEN NEW.estatus = 'SELECCIONADO'      THEN 'SELECCION_ENTREVISTA'
            WHEN NEW.estatus = 'PENDIENTE'         THEN 'EXPEDIENTE_COMPLETADO'
            WHEN NEW.estatus = 'FORMALIZADO'       THEN 'FORMALIZACION_EMPLEADO'
            ELSE 'CAMBIO_ESTATUS'
        END;

        v_detalle := COALESCE(
            NULLIF(TRIM(NEW.observaciones), ''),
            'Transición de ingreso: ' || COALESCE(OLD.estatus, 'N/A') || ' → ' || NEW.estatus
        );

        INSERT INTO public.historial_movimientos_empleado (
            modulo, entidad_tabla, entidad_id, empleado_id, ingreso_postulante_id,
            accion, estatus_anterior, estatus_nuevo, motivo_detalle, datos_extra, usuario_id
        ) VALUES (
            'INGRESO', 'ingresos_postulantes', NEW.ingreso_postulante_id, NEW.empleado_id, NEW.ingreso_postulante_id,
            v_accion, OLD.estatus, NEW.estatus, v_detalle,
            jsonb_build_object(
                'usuario_jefatura_id', NEW.usuario_jefatura_id,
                'empleado_id', NEW.empleado_id
            ),
            v_uid
        );
    END IF;

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS tg_hist_mov_ingresos_postulantes ON public.ingresos_postulantes;
CREATE TRIGGER tg_hist_mov_ingresos_postulantes
AFTER INSERT OR UPDATE ON public.ingresos_postulantes
FOR EACH ROW EXECUTE FUNCTION public.tg_hist_mov_ingresos_postulantes();

-- 8B. Trigger para EGRESOS
CREATE OR REPLACE FUNCTION public.tg_hist_mov_detalle_egreso()
RETURNS trigger
LANGUAGE plpgsql
AS $function$
DECLARE
    v_uid         INTEGER := public.fn_resolver_usuario_sesion(NEW.usuario_registro_id);
    v_empleado_id INTEGER;
    v_tipo_nombre TEXT;
BEGIN
    SELECT dm.empleado_id INTO v_empleado_id
      FROM public.detalle_movimiento dm
     WHERE dm.dtmovimiento_id = NEW.dtmovimiento_id;

    SELECT te.tipo_egreso INTO v_tipo_nombre
      FROM public.tipo_egresos te
     WHERE te.tpegreso_id = NEW.tpegreso_id;

    IF TG_OP = 'INSERT' THEN
        INSERT INTO public.historial_movimientos_empleado (
            modulo, entidad_tabla, entidad_id, empleado_id,
            accion, estatus_anterior, estatus_nuevo, motivo_detalle, datos_extra, usuario_id
        ) VALUES (
            'EGRESO', 'detalle_egreso', NEW.dtegreso_id, v_empleado_id,
            'REGISTRO_EGRESO', NULL, NEW.estatus_flujo,
            COALESCE(NULLIF(TRIM(NEW.observacion_etapa), ''), NULLIF(TRIM(NEW.descripcion), ''), 'Solicitud de egreso registrada.'),
            jsonb_build_object(
                'categoria_egreso', NEW.categoria_egreso,
                'subtipo_egreso', NEW.subtipo_egreso,
                'tipo_egreso', v_tipo_nombre,
                'num_resolucion_egreso', NEW.num_resolucion_egreso,
                'fecha_notificacion', NEW.fecha_notificacion
            ),
            v_uid
        );
        RETURN NEW;
    END IF;

    IF OLD.estatus_flujo IS DISTINCT FROM NEW.estatus_flujo THEN
        INSERT INTO public.historial_movimientos_empleado (
            modulo, entidad_tabla, entidad_id, empleado_id,
            accion, estatus_anterior, estatus_nuevo, motivo_detalle, datos_extra, usuario_id
        ) VALUES (
            'EGRESO', 'detalle_egreso', NEW.dtegreso_id, v_empleado_id,
            'CAMBIO_ETAPA_EGRESO', OLD.estatus_flujo, NEW.estatus_flujo,
            COALESCE(NULLIF(TRIM(NEW.observacion_etapa), ''), 'Cambio de etapa en flujo de egreso.'),
            jsonb_build_object(
                'categoria_egreso', NEW.categoria_egreso,
                'subtipo_egreso', NEW.subtipo_egreso,
                'tipo_egreso', v_tipo_nombre,
                'num_resolucion_egreso', NEW.num_resolucion_egreso
            ),
            v_uid
        );
    END IF;

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS tg_hist_mov_detalle_egreso ON public.detalle_egreso;
CREATE TRIGGER tg_hist_mov_detalle_egreso
AFTER INSERT OR UPDATE ON public.detalle_egreso
FOR EACH ROW EXECUTE FUNCTION public.tg_hist_mov_detalle_egreso();

-- 8C. Trigger para TRASLADOS
CREATE OR REPLACE FUNCTION public.tg_hist_mov_detalle_traslado()
RETURNS trigger
LANGUAGE plpgsql
AS $function$
DECLARE
    v_uid         INTEGER := public.fn_resolver_usuario_sesion(NEW.usuario_registro_id);
    v_empleado_id INTEGER;
    v_dep_orig    TEXT;
    v_dep_dest    TEXT;
    v_sede_orig   TEXT;
    v_sede_dest   TEXT;
BEGIN
    SELECT dm.empleado_id INTO v_empleado_id
      FROM public.detalle_movimiento dm
     WHERE dm.dtmovimiento_id = NEW.dtmovimiento_id;

    SELECT departamento INTO v_dep_orig  FROM public.departamentos WHERE departamento_id = NEW.departamento_actual_id;
    SELECT departamento INTO v_dep_dest  FROM public.departamentos WHERE departamento_id = NEW.departamento_destino_id;
    SELECT dependencia  INTO v_sede_orig FROM public.dependencias  WHERE dependencia_id  = NEW.dependencia_actual_id;
    SELECT dependencia  INTO v_sede_dest FROM public.dependencias  WHERE dependencia_id  = NEW.dependencia_destino_id;

    IF TG_OP = 'INSERT' OR (OLD.estatus_traslado IS DISTINCT FROM NEW.estatus_traslado) THEN
        INSERT INTO public.historial_movimientos_empleado (
            modulo, entidad_tabla, entidad_id, empleado_id,
            accion, estatus_anterior, estatus_nuevo, motivo_detalle, datos_extra, usuario_id
        ) VALUES (
            'TRASLADO', 'detalle_traslado', NEW.dttraslado_id, v_empleado_id,
            CASE WHEN TG_OP = 'INSERT' THEN 'REGISTRO_TRASLADO' ELSE 'CAMBIO_ESTATUS_TRASLADO' END,
            CASE WHEN TG_OP = 'INSERT' THEN NULL ELSE OLD.estatus_traslado END,
            NEW.estatus_traslado,
            NEW.motivo_traslado,
            jsonb_build_object(
                'tipo_traslado', NEW.tipo_traslado,
                'numero_memorando', NEW.numero_memorando,
                'departamento_origen', v_dep_orig,
                'departamento_destino', v_dep_dest,
                'sede_origen', v_sede_orig,
                'sede_destino', v_sede_dest,
                'ente_externo', NEW.ente_externo,
                'fecha_efectiva', NEW.fecha_efectiva,
                'fecha_fin_comision', NEW.fecha_fin_comision
            ),
            v_uid
        );
    END IF;

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS tg_hist_mov_detalle_traslado ON public.detalle_traslado;
CREATE TRIGGER tg_hist_mov_detalle_traslado
AFTER INSERT OR UPDATE ON public.detalle_traslado
FOR EACH ROW EXECUTE FUNCTION public.tg_hist_mov_detalle_traslado();

-- 8D. Trigger para JUBILADOS
CREATE OR REPLACE FUNCTION public.tg_hist_mov_jubilados()
RETURNS trigger
LANGUAGE plpgsql
AS $function$
DECLARE
    v_uid INTEGER := public.fn_resolver_usuario_sesion(NEW.usuario_registro_id);
BEGIN
    IF TG_OP = 'INSERT'
       OR (OLD.estatus IS DISTINCT FROM NEW.estatus)
       OR (OLD.fe_vida_vigente IS DISTINCT FROM NEW.fe_vida_vigente) THEN
        INSERT INTO public.historial_movimientos_empleado (
            modulo, entidad_tabla, entidad_id, empleado_id,
            accion, estatus_anterior, estatus_nuevo, motivo_detalle, datos_extra, usuario_id
        ) VALUES (
            'JUBILACION', 'jubilados_registros', NEW.jubilado_id, NEW.empleado_id,
            CASE
                WHEN TG_OP = 'INSERT' THEN 'REGISTRO_JUBILACION'
                WHEN OLD.fe_vida_vigente IS DISTINCT FROM NEW.fe_vida_vigente THEN 'ACTUALIZACION_FE_VIDA'
                ELSE 'CAMBIO_ESTATUS_JUBILACION'
            END,
            CASE WHEN TG_OP = 'INSERT' THEN NULL ELSE OLD.estatus END,
            NEW.estatus,
            COALESCE(NULLIF(TRIM(NEW.observaciones), ''), 'Actualización de registro de jubilación (' || NEW.tipo_jubilacion || ').'),
            jsonb_build_object(
                'tipo_jubilacion', NEW.tipo_jubilacion,
                'subtipo_especial', NEW.subtipo_especial,
                'fe_vida_vigente', NEW.fe_vida_vigente,
                'reside_exterior', NEW.reside_exterior,
                'numero_resolucion', NEW.numero_resolucion
            ),
            v_uid
        );
    END IF;

    RETURN NEW;
END;
$function$;

DROP TRIGGER IF EXISTS tg_hist_mov_jubilados ON public.jubilados_registros;
CREATE TRIGGER tg_hist_mov_jubilados
AFTER INSERT OR UPDATE ON public.jubilados_registros
FOR EACH ROW EXECUTE FUNCTION public.tg_hist_mov_jubilados();

-- ----------------------------------------------------------------------------
-- 9. TRIGGERS GLOBALES DE AUDITORÍA EN TABLAS NUEVAS (Reutiliza tg_registrar_auditoria)
-- ----------------------------------------------------------------------------
DROP TRIGGER IF EXISTS tg_auditoria_ingresos_postulantes ON public.ingresos_postulantes;
CREATE TRIGGER tg_auditoria_ingresos_postulantes
AFTER INSERT OR DELETE OR UPDATE ON public.ingresos_postulantes
FOR EACH ROW EXECUTE FUNCTION public.tg_registrar_auditoria();

DROP TRIGGER IF EXISTS tg_auditoria_ingresos_postulantes_documentos ON public.ingresos_postulantes_documentos;
CREATE TRIGGER tg_auditoria_ingresos_postulantes_documentos
AFTER INSERT OR DELETE OR UPDATE ON public.ingresos_postulantes_documentos
FOR EACH ROW EXECUTE FUNCTION public.tg_registrar_auditoria();

DROP TRIGGER IF EXISTS tg_auditoria_jubilados_registros ON public.jubilados_registros;
CREATE TRIGGER tg_auditoria_jubilados_registros
AFTER INSERT OR DELETE OR UPDATE ON public.jubilados_registros
FOR EACH ROW EXECUTE FUNCTION public.tg_registrar_auditoria();

-- ----------------------------------------------------------------------------
-- 10. CATÁLOGO DE TIPOS DE DOCUMENTOS FALTANTES (Idempotente)
-- ----------------------------------------------------------------------------
INSERT INTO public.tipo_documentos (tipo_documentos)
SELECT nombre
FROM (VALUES
    ('Registro de Información Fiscal (RIF)'),
    ('Referencia Bancaria'),
    ('Constancia de Trabajos Anteriores'),
    ('Título de Bachiller'),
    ('Certificado de Curso / Formación'),
    ('Notificación de Ingreso / Contrato'),
    ('Contrato Laboral Firmado'),
    ('Carta de Solicitud de Jubilación'),
    ('Planilla de Fe de Vida'),
    ('Exposición de Motivos (Residencia en el Exterior)'),
    ('Cómputo de Años de Servicio'),
    ('Informe de Perfil Técnico / Evaluación de Desempeño'),
    ('Acta de Aceptación de Reconvención Laboral'),
    ('Carta de Renuncia u Oficio de No Renovación'),
    ('Formato de Entrega de Puesto e Inventario'),
    ('Constancia de No Adeudo Institucional'),
    ('Certificación Médica IVSS / Ente Oficial (Pensión)'),
    ('Historial de Cargos'),
    ('Acta de Defunción'),
    ('Memorando de Traslado / Comisión de Servicio')
) AS nuevos(nombre)
WHERE NOT EXISTS (
    SELECT 1 FROM public.tipo_documentos td WHERE LOWER(td.tipo_documentos) = LOWER(nuevos.nombre)
);

-- ----------------------------------------------------------------------------
-- 11. PERMISOS GRANULARES Y ASIGNACIÓN POR ROL (Idempotente)
--     Roles reales: 1=Administrador, 2=Jefatura, 3=Analista, 4=Especialista, 5=Empleado
-- ----------------------------------------------------------------------------
INSERT INTO public.permisos (permiso, descripcion)
SELECT p.permiso, p.descripcion
FROM (VALUES
    -- Portal de Autogestión (Rol Empleado)
    ('portalEmpleado.ver',        'Acceder al Portal de Autogestión del Empleado'),
    ('portalEmpleado.vacaciones', 'Consultar saldo, historial y solicitar vacaciones propias'),
    ('portalEmpleado.ausencias',  'Consultar historial propio de permisos y reposos'),
    ('portalEmpleado.perfil',     'Visualizar y editar datos personales permitidos'),
    ('portalEmpleado.familiares', 'Visualizar y gestionar la carga familiar propia'),
    -- Jubilados
    ('jubilados.ver',             'Consultar registro y listado de jubilados INCES'),
    ('jubilados.crear',           'Registrar expedientes de jubilados y Fe de Vida'),
    ('jubilados.editar',          'Actualizar datos y Fe de Vida de jubilados'),
    -- Ingresos (complementa ingresos.ver/crear/editar ya existentes IDs 46-48)
    ('ingresos.jefatura',         'Revisar, aprobar o rechazar postulantes asignados a Jefatura'),
    ('ingresos.formalizar',       'Cargar notificación/contrato y promover postulante a empleado'),
    -- Egresos (complementa egresos.ver/crear/editar ya existentes IDs 43-45)
    ('egresos.aprobar',           'Avanzar etapas de aprobación y cierre de egresos'),
    -- Historial de Movimientos
    ('movimientosHistorial.ver',  'Consultar línea de tiempo e historial unificado de movimientos')
) AS p(permiso, descripcion)
WHERE NOT EXISTS (
    SELECT 1 FROM public.permisos ex WHERE ex.permiso = p.permiso
);

-- Asignar permisos de Portal Empleado al rol 5 (Empleado)
INSERT INTO public.rol_permiso (rol_id, permiso_id)
SELECT 5, p.permisos_id
FROM public.permisos p
WHERE p.permiso IN (
    'portalEmpleado.ver', 'portalEmpleado.vacaciones', 'portalEmpleado.ausencias',
    'portalEmpleado.perfil', 'portalEmpleado.familiares',
    'asistenciaEmpleado.ver', 'asistenciaEmpleado.crear'
)
AND NOT EXISTS (
    SELECT 1 FROM public.rol_permiso rp WHERE rp.rol_id = 5 AND rp.permiso_id = p.permisos_id
);

-- Asignar permisos de Jefatura (rol 2)
INSERT INTO public.rol_permiso (rol_id, permiso_id)
SELECT 2, p.permisos_id
FROM public.permisos p
WHERE p.permiso IN (
    'ingresos.jefatura', 'movimientosHistorial.ver', 'egresos.ver', 'egresos.aprobar',
    'movilizacion.ver', 'jubilados.ver'
)
AND NOT EXISTS (
    SELECT 1 FROM public.rol_permiso rp WHERE rp.rol_id = 2 AND rp.permiso_id = p.permisos_id
);

-- Asignar permisos administrativos a rol 1 (Administrador) y rol 3 (Analista RRHH)
INSERT INTO public.rol_permiso (rol_id, permiso_id)
SELECT r.rol_id, p.permisos_id
FROM public.rol r
JOIN public.permisos p ON p.permiso IN (
    'jubilados.ver', 'jubilados.crear', 'jubilados.editar',
    'ingresos.ver', 'ingresos.crear', 'ingresos.editar', 'ingresos.jefatura', 'ingresos.formalizar',
    'egresos.ver', 'egresos.crear', 'egresos.editar', 'egresos.aprobar',
    'movilizacion.ver', 'movilizacion.crear', 'movilizacion.editar',
    'movimientosHistorial.ver',
    'portalEmpleado.ver', 'portalEmpleado.vacaciones', 'portalEmpleado.ausencias',
    'portalEmpleado.perfil', 'portalEmpleado.familiares'
)
WHERE r.rol_id IN (1, 3)
AND NOT EXISTS (
    SELECT 1 FROM public.rol_permiso rp WHERE rp.rol_id = r.rol_id AND rp.permiso_id = p.permisos_id
);

-- Sincronizar nuevos permisos a usuarios existentes según su rol_id
INSERT INTO public.usuario_permisos (usuario_id, permiso_id)
SELECT u.usuario_id, rp.permiso_id
FROM public.usuarios u
JOIN public.rol_permiso rp ON rp.rol_id = u.rol_id
WHERE NOT EXISTS (
    SELECT 1 FROM public.usuario_permisos up
    WHERE up.usuario_id = u.usuario_id AND up.permiso_id = rp.permiso_id
);

-- +migrate Down
DROP TRIGGER IF EXISTS tg_auditoria_jubilados_registros ON public.jubilados_registros;
DROP TRIGGER IF EXISTS tg_auditoria_ingresos_postulantes_documentos ON public.ingresos_postulantes_documentos;
DROP TRIGGER IF EXISTS tg_auditoria_ingresos_postulantes ON public.ingresos_postulantes;
DROP TRIGGER IF EXISTS tg_hist_mov_jubilados ON public.jubilados_registros;
DROP TRIGGER IF EXISTS tg_hist_mov_detalle_traslado ON public.detalle_traslado;
DROP TRIGGER IF EXISTS tg_hist_mov_detalle_egreso ON public.detalle_egreso;
DROP TRIGGER IF EXISTS tg_hist_mov_ingresos_postulantes ON public.ingresos_postulantes;
DROP FUNCTION IF EXISTS public.tg_hist_mov_jubilados();
DROP FUNCTION IF EXISTS public.tg_hist_mov_detalle_traslado();
DROP FUNCTION IF EXISTS public.tg_hist_mov_detalle_egreso();
DROP FUNCTION IF EXISTS public.tg_hist_mov_ingresos_postulantes();
DROP FUNCTION IF EXISTS public.fn_resolver_usuario_sesion(INTEGER);
DROP TABLE IF EXISTS public.historial_movimientos_empleado;
DROP TABLE IF EXISTS public.jubilados_registros;
DROP TABLE IF EXISTS public.ingresos_postulantes_documentos;
DROP TABLE IF EXISTS public.ingresos_postulantes;

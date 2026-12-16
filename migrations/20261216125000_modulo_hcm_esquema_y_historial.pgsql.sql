-- ============================================================================
-- Fase 0: Módulo HCM (Hospitalización, Cirugía y Maternidad)
-- - Limpieza de esquema en public.detalle_hcm (elimina tppatologia_id y datos legacy)
-- - Creación de tabla inmutable public.hcm_historial
-- - Incorporación de tipos documentales requeridos para HCM
-- - Registro y asignación de permisos del módulo HCM
-- ============================================================================

-- 1. Limpiar registros de prueba legacy en detalle_hcm sin cargar datos ficticios
TRUNCATE TABLE public.detalle_hcm RESTART IDENTITY CASCADE;

-- 2. Eliminar columna y llaves foráneas innecesarias (tppatologia_id)
ALTER TABLE public.detalle_hcm
    DROP CONSTRAINT IF EXISTS detalle_hcm_patologia_id_fkey,
    DROP CONSTRAINT IF EXISTS fk_detalle_hcm_tppatologia,
    DROP COLUMN IF EXISTS tppatologia_id;

-- 3. Asegurar valores por defecto en fecha_ingreso y estatus (dthcm_id ya es columna IDENTITY)
ALTER TABLE public.detalle_hcm
    ALTER COLUMN fecha_ingreso SET DEFAULT CURRENT_DATE,
    ALTER COLUMN estatus SET DEFAULT 'PENDIENTE_INCORPORACION';

-- 4. Agregar columnas estructuradas para lotes, titularidad, exclusión y vínculo con expediente
ALTER TABLE public.detalle_hcm
    ADD COLUMN IF NOT EXISTS empleado_id INTEGER NOT NULL REFERENCES public.empleados(empleado_id) ON DELETE CASCADE,
    ADD COLUMN IF NOT EXISTS familia_id INTEGER NULL REFERENCES public.familiares(familia_id) ON DELETE SET NULL,
    ADD COLUMN IF NOT EXISTS lote_codigo VARCHAR(40) NULL,
    ADD COLUMN IF NOT EXISTS documento_id INTEGER NULL REFERENCES public.documentos(documentos_id) ON DELETE SET NULL,
    ADD COLUMN IF NOT EXISTS motivo_exclusion VARCHAR(100) NULL,
    ADD COLUMN IF NOT EXISTS observaciones TEXT NULL,
    ADD COLUMN IF NOT EXISTS usuario_registro_id INTEGER NULL REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    ADD COLUMN IF NOT EXISTS creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD COLUMN IF NOT EXISTS actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- 5. Restricción CHECK para palabras clave de estatus HCM
ALTER TABLE public.detalle_hcm
    DROP CONSTRAINT IF EXISTS chk_detalle_hcm_estatus;

ALTER TABLE public.detalle_hcm
    ADD CONSTRAINT chk_detalle_hcm_estatus
    CHECK (estatus IN ('PENDIENTE_INCORPORACION', 'INCORPORADO', 'PENDIENTE_EXCLUSION', 'EXCLUIDO'));

-- 6. Índices operativos en detalle_hcm
CREATE INDEX IF NOT EXISTS idx_detalle_hcm_empleado_id ON public.detalle_hcm (empleado_id);
CREATE INDEX IF NOT EXISTS idx_detalle_hcm_persona_estatus ON public.detalle_hcm (persona_id, estatus);
CREATE INDEX IF NOT EXISTS idx_detalle_hcm_lote_codigo ON public.detalle_hcm (lote_codigo);
CREATE INDEX IF NOT EXISTS idx_detalle_hcm_estatus ON public.detalle_hcm (estatus);

-- 7. Tabla inmutable de trazabilidad / historial HCM
CREATE TABLE IF NOT EXISTS public.hcm_historial (
    hcm_historial_id SERIAL PRIMARY KEY,
    dthcm_id INTEGER NOT NULL REFERENCES public.detalle_hcm(dthcm_id) ON DELETE CASCADE,
    empleado_id INTEGER NOT NULL REFERENCES public.empleados(empleado_id) ON DELETE CASCADE,
    persona_id INTEGER NOT NULL REFERENCES public.personas(persona_id) ON DELETE CASCADE,
    estatus_anterior VARCHAR(40) NULL,
    estatus_nuevo VARCHAR(40) NOT NULL,
    accion VARCHAR(60) NOT NULL,
    motivo TEXT NULL,
    observaciones TEXT NULL,
    documento_id INTEGER NULL REFERENCES public.documentos(documentos_id) ON DELETE SET NULL,
    usuario_id INTEGER NULL REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
    fecha_evento TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_hcm_historial_dthcm ON public.hcm_historial (dthcm_id);
CREATE INDEX IF NOT EXISTS idx_hcm_historial_empleado ON public.hcm_historial (empleado_id);
CREATE INDEX IF NOT EXISTS idx_hcm_historial_fecha ON public.hcm_historial (fecha_evento DESC);

-- 8. Tipos documentales adicionales requeridos para el flujo HCM (idempotente)
INSERT INTO public.tipo_documentos (tipo_documentos)
SELECT nombre
FROM (VALUES
    ('Confirmación de Incorporación HCM (Caracas)'),
    ('Notificación de Exclusión HCM (Caracas)'),
    ('Acta de Divorcio'),
    ('Documento de Disolución de Unión Estable de Hecho'),
    ('Exposición de Motivos (Exclusión HCM)'),
    ('Resolución o Constancia de Jubilación')
) AS nuevos(nombre)
WHERE NOT EXISTS (
    SELECT 1 FROM public.tipo_documentos td WHERE LOWER(td.tipo_documentos) = LOWER(nuevos.nombre)
);

-- 9. Permisos del módulo HCM (idempotente) y sincronización con roles 1 (Admin), 2 (Jefatura), 3 (Analista)
INSERT INTO public.permisos (permiso, descripcion)
SELECT p.permiso, p.descripcion
FROM (VALUES
    ('hcm.ver', 'Consultar vista, listado y detalle del módulo HCM'),
    ('hcm.crear', 'Registrar solicitudes de incorporación por lote al HCM'),
    ('hcm.aprobar', 'Confirmar incorporaciones y exclusiones HCM con documento de Caracas'),
    ('hcm.excluir', 'Solicitar exclusiones de titulares o familiares en el HCM'),
    ('hcm.historial', 'Consultar el historial de movimientos y documentos HCM')
) AS p(permiso, descripcion)
WHERE NOT EXISTS (
    SELECT 1 FROM public.permisos ex WHERE ex.permiso = p.permiso
);

INSERT INTO public.rol_permiso (rol_id, permiso_id)
SELECT r.rol_id, p.permisos_id
FROM public.rol r
JOIN public.permisos p ON p.permiso IN ('hcm.ver', 'hcm.crear', 'hcm.aprobar', 'hcm.excluir', 'hcm.historial')
WHERE r.rol_id IN (1, 2, 3)
  AND NOT EXISTS (
      SELECT 1 FROM public.rol_permiso rp
      WHERE rp.rol_id = r.rol_id AND rp.permiso_id = p.permisos_id
  );

INSERT INTO public.usuario_permisos (usuario_id, permiso_id)
SELECT u.usuario_id, rp.permiso_id
FROM public.usuarios u
JOIN public.rol_permiso rp ON rp.rol_id = u.rol_id
JOIN public.permisos p ON p.permisos_id = rp.permiso_id
WHERE p.permiso IN ('hcm.ver', 'hcm.crear', 'hcm.aprobar', 'hcm.excluir', 'hcm.historial')
  AND NOT EXISTS (
      SELECT 1 FROM public.usuario_permisos up
      WHERE up.usuario_id = u.usuario_id AND up.permiso_id = rp.permiso_id
  );

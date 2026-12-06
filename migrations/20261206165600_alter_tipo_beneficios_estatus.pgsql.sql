-- Migración PostgreSQL: Agrega columna `estatus` (1 = Activo, 0 = Desactivado) a `public.tipo_beneficios`
-- Mantiene activos (estatus = 1) únicamente los beneficios definidos en `beneficios.txt`
-- y desactiva (estatus = 0) todos los demás beneficios.

ALTER TABLE public.tipo_beneficios
    DROP COLUMN IF EXISTS activo,
    ADD COLUMN IF NOT EXISTS estatus SMALLINT NOT NULL DEFAULT 1;

ALTER TABLE public.tipo_beneficios
    DROP CONSTRAINT IF EXISTS chk_tipo_beneficios_estatus,
    ADD CONSTRAINT chk_tipo_beneficios_estatus
        CHECK (estatus IN (0, 1));

CREATE INDEX IF NOT EXISTS idx_tipo_beneficios_estatus
    ON public.tipo_beneficios (estatus);

UPDATE public.tipo_beneficios
SET estatus = CASE
    WHEN tpbeneficio_id IN (1, 4, 14, 17, 19, 21, 25, 31, 32, 33, 34) THEN 1
    ELSE 0
END;

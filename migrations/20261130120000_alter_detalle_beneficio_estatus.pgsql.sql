-- Migración PostgreSQL: Agrega columna `estatus` a `public.detalle_beneficio`
-- Valores de `estatus`:
--   1 = Aprobado
--   2 = Pendiente
--   3 = Negado
-- Idempotente y segura sobre registros existentes.

ALTER TABLE public.detalle_beneficio
    ADD COLUMN IF NOT EXISTS estatus SMALLINT;

-- Backfill de registros existentes según si ya poseen fecha_aprobada
UPDATE public.detalle_beneficio
SET estatus = CASE WHEN fecha_aprobada IS NOT NULL THEN 1 ELSE 2 END
WHERE estatus IS NULL;

ALTER TABLE public.detalle_beneficio
    ALTER COLUMN estatus SET NOT NULL,
    ALTER COLUMN estatus SET DEFAULT 2,
    ALTER COLUMN fecha_aprobada DROP NOT NULL;

ALTER TABLE public.detalle_beneficio
    DROP CONSTRAINT IF EXISTS chk_detalle_beneficio_estatus,
    ADD CONSTRAINT chk_detalle_beneficio_estatus CHECK (estatus IN (1, 2, 3));

-- Índice parcial para acelerar las consultas de precarga masiva (estatus = 2)
CREATE INDEX IF NOT EXISTS idx_detalle_beneficio_estatus_pendiente
    ON public.detalle_beneficio (estatus, beneficio_id)
    WHERE estatus = 2;

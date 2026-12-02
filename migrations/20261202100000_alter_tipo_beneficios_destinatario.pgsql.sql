-- Migración PostgreSQL: Agrega columna `destinatario` a `public.tipo_beneficios`
-- Valores permitidos:
--   'empleado' = Beneficio exclusivo del trabajador titular
--   'familiar' = Beneficio exclusivo de carga familiar
--   'ambos'    = Beneficio mixto aplicable a empleado y familiar (ej. Fiesta de Fin de Año #32)
-- Idempotente y segura sobre registros existentes.

ALTER TABLE public.tipo_beneficios
    ADD COLUMN IF NOT EXISTS destinatario VARCHAR(20) NOT NULL DEFAULT 'ambos';

ALTER TABLE public.tipo_beneficios
    DROP CONSTRAINT IF EXISTS chk_tipo_beneficios_destinatario,
    ADD CONSTRAINT chk_tipo_beneficios_destinatario
        CHECK (destinatario IN ('empleado', 'familiar', 'ambos'));

CREATE INDEX IF NOT EXISTS idx_tipo_beneficios_destinatario
    ON public.tipo_beneficios (destinatario);

-- Clasificación contractual de los 37 beneficios INCES (reglas.md)
UPDATE public.tipo_beneficios
SET destinatario = 'ambos'
WHERE tpbeneficio_id IN (19, 20, 21, 32);

UPDATE public.tipo_beneficios
SET destinatario = 'familiar'
WHERE tpbeneficio_id IN (24, 25, 26, 27, 28, 29, 30, 31);

UPDATE public.tipo_beneficios
SET destinatario = 'empleado'
WHERE tpbeneficio_id IN (
    1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18,
    22, 23, 33, 34, 35, 36, 37
);

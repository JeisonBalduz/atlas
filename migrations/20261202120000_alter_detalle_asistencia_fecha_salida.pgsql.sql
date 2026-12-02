-- Migración PostgreSQL: Agrega columna `fecha_salida` a `public.detalle_asistencia`
-- para registrar con exactitud el inicio (fecha + hora_entrada) y fin (fecha_salida + hora_salida).

ALTER TABLE public.detalle_asistencia
    ADD COLUMN IF NOT EXISTS fecha_salida DATE NULL;

UPDATE public.detalle_asistencia
SET fecha_salida = fecha
WHERE hora_salida IS NOT NULL
  AND fecha_salida IS NULL;

-- Migración PostgreSQL: Soporte para Semana Santa (descuento anual 1-3 días) y estado Terminadas
-- 1. Agrega columna `es_semana_santa` en `periodo_vacaciones` para controlar 1 carga anual.
-- 2. Crea índices parciales para `es_semana_santa` y `estado_vacaciones = 'Abiertas'`.

ALTER TABLE public.periodo_vacaciones
    ADD COLUMN IF NOT EXISTS es_semana_santa BOOLEAN NOT NULL DEFAULT FALSE;

CREATE INDEX IF NOT EXISTS idx_periodo_vacaciones_semana_santa_anio
    ON public.periodo_vacaciones (periodo, estado_vacaciones)
    WHERE es_semana_santa = TRUE;

CREATE INDEX IF NOT EXISTS idx_periodo_vacaciones_abiertas
    ON public.periodo_vacaciones (estado_vacaciones, dias_pendientes)
    WHERE estado_vacaciones = 'Abiertas';

-- Migración PostgreSQL: Soporte de Vacaciones Colectivas y Precarga Pendiente en `periodo_vacaciones`
-- 1. Agrega columna `es_colectiva` para identificar cargas colectivas anuales (1 por año).
-- 2. Corrige `public.vw_resumen_vacaciones` para filtrar `pv.estado_vacaciones = 'Abiertas'`
--    evitando sumar períodos en estado 'Pendiente' antes de su aprobación.

ALTER TABLE public.periodo_vacaciones
    ADD COLUMN IF NOT EXISTS es_colectiva BOOLEAN NOT NULL DEFAULT FALSE;

CREATE INDEX IF NOT EXISTS idx_periodo_vacaciones_colectiva_anio
    ON public.periodo_vacaciones (periodo, estado_vacaciones)
    WHERE es_colectiva = TRUE;

CREATE OR REPLACE VIEW public.vw_resumen_vacaciones AS
SELECT
    e.empleado_id,
    ((upper((p.nacionalidad)::text) || '-'::text) || p.cedula) AS cedula,
    fn_calcular_edad(p.fecha_nacimiento) AS edad,
    initcap(TRIM(BOTH FROM (((((((COALESCE(p.primer_nombre, ''::character varying))::text || ' '::text) || (COALESCE(p.segundo_nombre, ''::character varying))::text) || ' '::text) || (COALESCE(p.primer_apellido, ''::character varying))::text) || ' '::text) || (COALESCE(p.segundo_apellido, ''::character varying))::text))) AS nombre_completo,
    sum(pv.dias_pendientes) AS total_dias_pendientes,
    count(pv.periodo_vacaciones_id) AS total_periodos_pendientes
FROM ((public.periodo_vacaciones pv
    JOIN public.empleados e ON ((pv.empleado_id = e.empleado_id)))
    JOIN public.personas p ON ((e.persona_id = p.persona_id)))
WHERE (pv.dias_pendientes > 0 AND pv.estado_vacaciones::text = 'Abiertas'::text)
GROUP BY
    e.empleado_id,
    p.nacionalidad,
    p.cedula,
    p.primer_nombre,
    p.segundo_nombre,
    p.primer_apellido,
    p.fecha_nacimiento,
    p.segundo_apellido;

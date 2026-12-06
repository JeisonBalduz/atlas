-- Migración PostgreSQL: Agrega 'Hermana' a `public.tipo_parentesco`
-- Idempotente y segura sobre registros existentes.

SELECT setval(
    pg_get_serial_sequence('public.tipo_parentesco', 'parentesco_id'),
    COALESCE((SELECT MAX(parentesco_id) FROM public.tipo_parentesco), 1),
    true
);

INSERT INTO public.tipo_parentesco (parentesco)
SELECT 'Hermana'
WHERE NOT EXISTS (
    SELECT 1
    FROM public.tipo_parentesco
    WHERE LOWER(TRIM(parentesco)) = 'hermana'
);

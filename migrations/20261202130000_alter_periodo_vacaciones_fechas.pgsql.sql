-- Atlas V4: Fechas de inicio y fin en períodos vacacionales (individuales, colectivas y Semana Santa)
ALTER TABLE public.periodo_vacaciones
    ADD COLUMN IF NOT EXISTS fecha_inicio DATE NULL,
    ADD COLUMN IF NOT EXISTS fecha_fin DATE NULL;

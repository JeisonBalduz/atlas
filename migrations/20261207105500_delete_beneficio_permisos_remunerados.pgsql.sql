-- Elimina el beneficio #4 (Permisos Remunerados) porque ya cuenta con su módulo propio de solicitudes (Ausencias / Permisos).
DELETE FROM public.tipo_beneficios
WHERE tpbeneficio_id = 4
  AND NOT EXISTS (
      SELECT 1 FROM public.detalle_beneficio WHERE beneficio_id = 4
  );

UPDATE public.tipo_beneficios
SET estatus = 0
WHERE tpbeneficio_id = 4;

-- Elimina los permisos redundantes de solicitudes (solicitudesVacaciones.*, solicitudesReposos.*, solicitudesPermisosLaborales.*)
BEGIN;

DELETE FROM public.usuario_permisos
WHERE permiso_id IN (
    SELECT permisos_id
    FROM public.permisos
    WHERE permiso LIKE 'solicitudesVacaciones.%'
       OR permiso LIKE 'solicitudesReposos.%'
       OR permiso LIKE 'solicitudesPermisosLaborales.%'
);

DELETE FROM public.rol_permiso
WHERE permiso_id IN (
    SELECT permisos_id
    FROM public.permisos
    WHERE permiso LIKE 'solicitudesVacaciones.%'
       OR permiso LIKE 'solicitudesReposos.%'
       OR permiso LIKE 'solicitudesPermisosLaborales.%'
);

DELETE FROM public.permisos
WHERE permiso LIKE 'solicitudesVacaciones.%'
   OR permiso LIKE 'solicitudesReposos.%'
   OR permiso LIKE 'solicitudesPermisosLaborales.%';

COMMIT;

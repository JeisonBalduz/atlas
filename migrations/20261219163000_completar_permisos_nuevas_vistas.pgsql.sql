-- +migrate Up
-- ============================================================================
-- Completa permisos CRUD (.ver, .crear, .editar) para las vistas nuevas
-- (Portal Empleado, Revisión Jefatura, Historial de Movimientos y Póliza HCM)
-- y los asigna de forma idempotente a los roles y usuarios existentes.
-- ============================================================================

INSERT INTO public.permisos (permiso, descripcion)
SELECT p.permiso, p.descripcion
FROM (VALUES
    ('portalEmpleado.crear',       'Crear solicitudes y registros propios en el Portal de Autogestión'),
    ('portalEmpleado.editar',      'Editar datos personales y carga familiar en el Portal de Autogestión'),
    ('ingresosJefatura.ver',       'Consultar la bandeja de postulantes asignados a Revisión Jefatura'),
    ('ingresosJefatura.crear',     'Registrar observaciones o acciones en Revisión Jefatura'),
    ('ingresosJefatura.editar',    'Aprobar o rechazar postulantes en Revisión Jefatura'),
    ('movimientosHistorial.crear', 'Registrar notas o entradas manuales en el Historial de Movimientos'),
    ('movimientosHistorial.editar','Actualizar observaciones en el Historial de Movimientos'),
    ('hcm.editar',                 'Editar, cambiar estatus o gestionar registros en el módulo Póliza HCM')
) AS p(permiso, descripcion)
WHERE NOT EXISTS (
    SELECT 1 FROM public.permisos ex WHERE ex.permiso = p.permiso
);

-- Asegurar permisos completos en rol 1 (Administrador) y rol 3 (Analista RRHH)
INSERT INTO public.rol_permiso (rol_id, permiso_id)
SELECT r.rol_id, p.permisos_id
FROM public.rol r
JOIN public.permisos p ON p.permiso IN (
    'portalEmpleado.crear', 'portalEmpleado.editar',
    'ingresosJefatura.ver', 'ingresosJefatura.crear', 'ingresosJefatura.editar',
    'movimientosHistorial.crear', 'movimientosHistorial.editar',
    'hcm.editar'
)
WHERE r.rol_id IN (1, 3)
AND NOT EXISTS (
    SELECT 1 FROM public.rol_permiso rp WHERE rp.rol_id = r.rol_id AND rp.permiso_id = p.permisos_id
);

-- Asegurar permisos de Revisión Jefatura en rol 2 (Jefatura)
INSERT INTO public.rol_permiso (rol_id, permiso_id)
SELECT 2, p.permisos_id
FROM public.permisos p
WHERE p.permiso IN ('ingresosJefatura.ver', 'ingresosJefatura.editar')
AND NOT EXISTS (
    SELECT 1 FROM public.rol_permiso rp WHERE rp.rol_id = 2 AND rp.permiso_id = p.permisos_id
);

-- Asegurar permisos de creación y edición en el Portal para rol 5 (Empleado)
INSERT INTO public.rol_permiso (rol_id, permiso_id)
SELECT 5, p.permisos_id
FROM public.permisos p
WHERE p.permiso IN ('portalEmpleado.crear', 'portalEmpleado.editar')
AND NOT EXISTS (
    SELECT 1 FROM public.rol_permiso rp WHERE rp.rol_id = 5 AND rp.permiso_id = p.permisos_id
);

-- Sincronizar nuevos permisos a usuarios existentes según su rol_id
INSERT INTO public.usuario_permisos (usuario_id, permiso_id)
SELECT u.usuario_id, rp.permiso_id
FROM public.usuarios u
JOIN public.rol_permiso rp ON rp.rol_id = u.rol_id
JOIN public.permisos p ON p.permisos_id = rp.permiso_id
WHERE p.permiso IN (
    'portalEmpleado.crear', 'portalEmpleado.editar',
    'ingresosJefatura.ver', 'ingresosJefatura.crear', 'ingresosJefatura.editar',
    'movimientosHistorial.crear', 'movimientosHistorial.editar',
    'hcm.editar'
)
AND NOT EXISTS (
    SELECT 1 FROM public.usuario_permisos up
    WHERE up.usuario_id = u.usuario_id AND up.permiso_id = rp.permiso_id
);

-- Ampliar columna detalle_hcm.estatus para admitir PENDIENTE_INCORPORACION (23 caracteres)
ALTER TABLE public.detalle_hcm ALTER COLUMN estatus TYPE character varying(40);

-- +migrate Down
DELETE FROM public.usuario_permisos
WHERE permiso_id IN (
    SELECT permisos_id FROM public.permisos
    WHERE permiso IN (
        'portalEmpleado.crear', 'portalEmpleado.editar',
        'ingresosJefatura.ver', 'ingresosJefatura.crear', 'ingresosJefatura.editar',
        'movimientosHistorial.crear', 'movimientosHistorial.editar',
        'hcm.editar'
    )
);

DELETE FROM public.rol_permiso
WHERE permiso_id IN (
    SELECT permisos_id FROM public.permisos
    WHERE permiso IN (
        'portalEmpleado.crear', 'portalEmpleado.editar',
        'ingresosJefatura.ver', 'ingresosJefatura.crear', 'ingresosJefatura.editar',
        'movimientosHistorial.crear', 'movimientosHistorial.editar',
        'hcm.editar'
    )
);

DELETE FROM public.permisos
WHERE permiso IN (
    'portalEmpleado.crear', 'portalEmpleado.editar',
    'ingresosJefatura.ver', 'ingresosJefatura.crear', 'ingresosJefatura.editar',
    'movimientosHistorial.crear', 'movimientosHistorial.editar',
    'hcm.editar'
);

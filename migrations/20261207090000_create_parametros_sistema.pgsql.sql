-- Tabla de parámetros configurables de RRHH (sin dependencias de config/)
CREATE TABLE IF NOT EXISTS public.parametros_sistema (
    parametro_id SERIAL PRIMARY KEY,
    clave VARCHAR(100) NOT NULL UNIQUE,
    nombre VARCHAR(150) NOT NULL,
    valor VARCHAR(255) NOT NULL,
    descripcion VARCHAR(255) NULL,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO public.parametros_sistema (clave, nombre, valor, descripcion)
VALUES (
    'limite_permisos_mensuales',
    'Límite mensual de permisos por empleado',
    '4',
    'Cantidad máxima de permisos administrativos permitidos por trabajador en un mismo mes calendario.'
)
ON CONFLICT (clave) DO NOTHING;

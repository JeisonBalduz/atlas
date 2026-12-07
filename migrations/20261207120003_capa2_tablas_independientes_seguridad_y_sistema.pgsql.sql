-- Capa 2B: Tablas independientes — Seguridad y parámetros del sistema
-- +migrate Up

-- Tabla: parametros_sistema
CREATE TABLE IF NOT EXISTS public.parametros_sistema (
    parametro_id SERIAL NOT NULL,
    clave VARCHAR(100) NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    valor VARCHAR(255) NOT NULL,
    descripcion VARCHAR(255),
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT parametros_sistema_pkey PRIMARY KEY (parametro_id),
    CONSTRAINT parametros_sistema_clave_key UNIQUE (clave),
    CONSTRAINT parametros_sistema_actualizado_en_not_null NOT NULL actualizado_en,
    CONSTRAINT parametros_sistema_clave_not_null NOT NULL clave,
    CONSTRAINT parametros_sistema_nombre_not_null NOT NULL nombre,
    CONSTRAINT parametros_sistema_parametro_id_not_null NOT NULL parametro_id,
    CONSTRAINT parametros_sistema_valor_not_null NOT NULL valor
);

-- Tabla: permisos
CREATE TABLE IF NOT EXISTS public.permisos (
    permisos_id INTEGER GENERATED ALWAYS AS IDENTITY,
    permiso VARCHAR(50) NOT NULL,
    descripcion TEXT,
    CONSTRAINT permisos_pkey PRIMARY KEY (permisos_id),
    CONSTRAINT permisos_permisos_id_not_null NOT NULL permisos_id,
    CONSTRAINT permisos_permisos_not_null NOT NULL permiso
);

-- Tabla: rol
CREATE TABLE IF NOT EXISTS public.rol (
    rol_id INTEGER GENERATED ALWAYS AS IDENTITY,
    rol VARCHAR(50) NOT NULL,
    CONSTRAINT rol_pkey PRIMARY KEY (rol_id),
    CONSTRAINT rol_rol_id_not_null NOT NULL rol_id,
    CONSTRAINT rol_rol_not_null NOT NULL rol
);

-- Datos iniciales requeridos
INSERT INTO public.parametros_sistema (clave, nombre, valor, descripcion)
VALUES ('limite_permisos_mensuales', 'Límite mensual de permisos', '4', 'Límite máximo mensual de permisos por empleado')
ON CONFLICT (clave) DO NOTHING;

-- +migrate Down

DROP TABLE IF EXISTS public.rol;
DROP TABLE IF EXISTS public.permisos;
DROP TABLE IF EXISTS public.parametros_sistema;

-- Capa 3A: Tablas dependientes — Ubicación, personas, roles y empleados
-- +migrate Up

-- Tabla: ciudades
CREATE TABLE IF NOT EXISTS public.ciudades (
    ciudad_id SERIAL NOT NULL,
    estado_id INTEGER NOT NULL,
    ciudad VARCHAR(200) NOT NULL,
    capital BOOLEAN NOT NULL DEFAULT false,
    CONSTRAINT ciudades_pkey PRIMARY KEY (ciudad_id),
    CONSTRAINT fk_estado FOREIGN KEY (estado_id) REFERENCES estados(estado_id) ON DELETE CASCADE,
    CONSTRAINT ciudades_capital_not_null NOT NULL capital,
    CONSTRAINT ciudades_ciudad_id_not_null NOT NULL ciudad_id,
    CONSTRAINT ciudades_ciudad_not_null NOT NULL ciudad,
    CONSTRAINT ciudades_estado_id_not_null NOT NULL estado_id
);

-- Tabla: dependencias
CREATE TABLE IF NOT EXISTS public.dependencias (
    dependencia_id INTEGER GENERATED ALWAYS AS IDENTITY,
    dependencia VARCHAR(100) NOT NULL,
    codigo VARCHAR(20) NOT NULL,
    activo BOOLEAN DEFAULT true,
    estado_id INTEGER NOT NULL,
    CONSTRAINT dependencia_pkey PRIMARY KEY (dependencia_id),
    CONSTRAINT fk_dependencia_estados FOREIGN KEY (estado_id) REFERENCES estados(estado_id),
    CONSTRAINT dependencia_codigo_not_null NOT NULL codigo,
    CONSTRAINT dependencia_dependenica_not_null NOT NULL dependencia,
    CONSTRAINT dependencia_estado_id_not_null NOT NULL estado_id,
    CONSTRAINT dependencia_id_dependencia_not_null NOT NULL dependencia_id
);

-- Tabla: municipios
CREATE TABLE IF NOT EXISTS public.municipios (
    municipio_id INTEGER GENERATED ALWAYS AS IDENTITY,
    estado_id INTEGER NOT NULL,
    municipio VARCHAR(100),
    activo BOOLEAN NOT NULL DEFAULT true,
    CONSTRAINT municipio_pkey PRIMARY KEY (municipio_id),
    CONSTRAINT municipio_estado_id_fkey FOREIGN KEY (estado_id) REFERENCES estados(estado_id),
    CONSTRAINT municipio_estado_id_not_null NOT NULL estado_id,
    CONSTRAINT municipio_municipio_id_not_null NOT NULL municipio_id,
    CONSTRAINT municipios_activo_not_null NOT NULL activo
);

-- Tabla: personas
CREATE TABLE IF NOT EXISTS public.personas (
    persona_id INTEGER GENERATED ALWAYS AS IDENTITY,
    primer_nombre VARCHAR(100) NOT NULL,
    segundo_nombre VARCHAR(100) NOT NULL,
    primer_apellido VARCHAR(100) NOT NULL,
    segundo_apellido VARCHAR(100) NOT NULL,
    genero VARCHAR(15) NOT NULL,
    cedula INTEGER NOT NULL,
    nacionalidad VARCHAR(50) NOT NULL,
    fecha_nacimiento DATE NOT NULL,
    estado_civil_id INTEGER,
    CONSTRAINT persona_pkey PRIMARY KEY (persona_id),
    CONSTRAINT fk_persona_estado_civil FOREIGN KEY (estado_civil_id) REFERENCES estado_civil(estado_civil_id),
    CONSTRAINT persona_cedula_not_null NOT NULL cedula,
    CONSTRAINT persona_fecha_nacimiento_not_null NOT NULL fecha_nacimiento,
    CONSTRAINT persona_genero_not_null NOT NULL genero,
    CONSTRAINT persona_id_not_null NOT NULL persona_id,
    CONSTRAINT persona_nacionalidad_not_null NOT NULL nacionalidad,
    CONSTRAINT persona_primer_apellido_not_null NOT NULL primer_apellido,
    CONSTRAINT persona_primer_nombre_not_null NOT NULL primer_nombre,
    CONSTRAINT persona_segundo_apellido_not_null NOT NULL segundo_apellido,
    CONSTRAINT persona_segundo_nombre_not_null NOT NULL segundo_nombre
);
CREATE INDEX IF NOT EXISTS idx_personas_cedula ON public.personas USING btree (cedula);

-- Tabla: rol_permiso
CREATE TABLE IF NOT EXISTS public.rol_permiso (
    rol_permiso_id INTEGER GENERATED ALWAYS AS IDENTITY,
    rol_id INTEGER NOT NULL,
    permiso_id INTEGER NOT NULL,
    CONSTRAINT rol_permiso_pkey PRIMARY KEY (rol_permiso_id),
    CONSTRAINT rol_permiso_permiso_id_fkey FOREIGN KEY (permiso_id) REFERENCES permisos(permisos_id) ON DELETE CASCADE,
    CONSTRAINT rol_permiso_rol_id_fkey FOREIGN KEY (rol_id) REFERENCES rol(rol_id) ON DELETE CASCADE,
    CONSTRAINT rol_permiso_permiso_id_not_null NOT NULL permiso_id,
    CONSTRAINT rol_permiso_rol_id_not_null NOT NULL rol_id,
    CONSTRAINT rol_permiso_rol_permiso_id_not_null NOT NULL rol_permiso_id
);

-- Tabla: parroquias
CREATE TABLE IF NOT EXISTS public.parroquias (
    parroquia_id INTEGER GENERATED ALWAYS AS IDENTITY,
    municipio_id INTEGER NOT NULL,
    parroquia VARCHAR(100),
    activo BOOLEAN NOT NULL DEFAULT true,
    CONSTRAINT parroquia_pkey PRIMARY KEY (parroquia_id),
    CONSTRAINT parroquia_municipio_id_fkey FOREIGN KEY (municipio_id) REFERENCES municipios(municipio_id),
    CONSTRAINT parroquia_municipio_id_not_null NOT NULL municipio_id,
    CONSTRAINT parroquia_parroquia_id_not_null NOT NULL parroquia_id,
    CONSTRAINT parroquias_activo_not_null NOT NULL activo
);

-- Tabla: empleados
CREATE TABLE IF NOT EXISTS public.empleados (
    empleado_id INTEGER GENERATED ALWAYS AS IDENTITY,
    persona_id INTEGER NOT NULL,
    dependencia_id INTEGER NOT NULL,
    departamento_id INTEGER NOT NULL,
    estatus_id INTEGER NOT NULL,
    cargo_id INTEGER NOT NULL,
    nivel_academico_id INTEGER NOT NULL,
    carrera_id INTEGER,
    codigo_empleado VARCHAR(10),
    estatus_actual SMALLINT NOT NULL DEFAULT 1,
    correo VARCHAR(255),
    CONSTRAINT empleado_pkey PRIMARY KEY (empleado_id),
    CONSTRAINT empleado_cargo_id_fkey FOREIGN KEY (cargo_id) REFERENCES cargo(cargo_id),
    CONSTRAINT empleado_carrera_id_fkey FOREIGN KEY (carrera_id) REFERENCES carrera(carrera_id),
    CONSTRAINT empleado_departamento_id_fkey FOREIGN KEY (departamento_id) REFERENCES departamentos(departamento_id),
    CONSTRAINT empleado_dependencia_id_fkey FOREIGN KEY (dependencia_id) REFERENCES dependencias(dependencia_id),
    CONSTRAINT empleado_estatus_id_fkey FOREIGN KEY (estatus_id) REFERENCES estatus(estatus_id),
    CONSTRAINT empleado_nivel_academico_id_fkey FOREIGN KEY (nivel_academico_id) REFERENCES nivel_academicos(nivel_academico_id),
    CONSTRAINT empleado_persona_id_fkey FOREIGN KEY (persona_id) REFERENCES personas(persona_id),
    CONSTRAINT empleado_cargo_id_not_null NOT NULL cargo_id,
    CONSTRAINT empleado_departamento_id_not_null NOT NULL departamento_id,
    CONSTRAINT empleado_dependencia_id_not_null NOT NULL dependencia_id,
    CONSTRAINT empleado_empleado_id_not_null NOT NULL empleado_id,
    CONSTRAINT empleado_estatus_actual_not_null NOT NULL estatus_actual,
    CONSTRAINT empleado_estatus_id_not_null NOT NULL estatus_id,
    CONSTRAINT empleado_nivel_academico_id_not_null NOT NULL nivel_academico_id,
    CONSTRAINT empleado_persona_id_not_null NOT NULL persona_id
);
CREATE INDEX IF NOT EXISTS idx_empleados_cargo ON public.empleados USING btree (cargo_id);
CREATE INDEX IF NOT EXISTS idx_empleados_carrera ON public.empleados USING btree (carrera_id);
CREATE INDEX IF NOT EXISTS idx_empleados_dependencia ON public.empleados USING btree (dependencia_id);
CREATE INDEX IF NOT EXISTS idx_empleados_depto ON public.empleados USING btree (departamento_id);
CREATE INDEX IF NOT EXISTS idx_empleados_estatus ON public.empleados USING btree (estatus_id);
CREATE INDEX IF NOT EXISTS idx_empleados_nivel ON public.empleados USING btree (nivel_academico_id);
CREATE INDEX IF NOT EXISTS idx_empleados_persona_id ON public.empleados USING btree (persona_id);

-- Tabla: talla_personas
CREATE TABLE IF NOT EXISTS public.talla_personas (
    talla_persona_id INTEGER GENERATED ALWAYS AS IDENTITY,
    persona_id INTEGER NOT NULL,
    talla_camisa VARCHAR(10),
    talla_pantalon VARCHAR(10),
    talla_calzado VARCHAR(10),
    talla_franela VARCHAR(10),
    descripcion TEXT,
    CONSTRAINT tallas_persona_pkey PRIMARY KEY (talla_persona_id),
    CONSTRAINT tallas_persona_persona_id_fkey FOREIGN KEY (persona_id) REFERENCES personas(persona_id),
    CONSTRAINT tallas_persona_persona_id_not_null NOT NULL persona_id,
    CONSTRAINT tallas_persona_talla_persona_id_not_null NOT NULL talla_persona_id
);

-- Tabla: telefono_personas
CREATE TABLE IF NOT EXISTS public.telefono_personas (
    telefono_id SERIAL NOT NULL,
    persona_id INTEGER NOT NULL,
    numero_telefono VARCHAR(20) NOT NULL,
    emergencia BOOLEAN DEFAULT false,
    CONSTRAINT telefonos_empleado_pkey PRIMARY KEY (telefono_id),
    CONSTRAINT fk_persona_telefono FOREIGN KEY (persona_id) REFERENCES personas(persona_id) ON DELETE CASCADE,
    CONSTRAINT telefonos_empleado_empleado_id_not_null NOT NULL persona_id,
    CONSTRAINT telefonos_empleado_numero_telefono_not_null NOT NULL numero_telefono,
    CONSTRAINT telefonos_empleado_telefono_id_not_null NOT NULL telefono_id
);
CREATE INDEX IF NOT EXISTS idx_telefono_personas_persona_id ON public.telefono_personas USING btree (persona_id);

-- Tabla: direccion
CREATE TABLE IF NOT EXISTS public.direccion (
    direccion_id INTEGER GENERATED ALWAYS AS IDENTITY,
    empleado_id INTEGER NOT NULL,
    parroquia_id INTEGER NOT NULL,
    vivienda VARCHAR(30) NOT NULL,
    calle VARCHAR(30) NOT NULL,
    nombre_urb VARCHAR(100) NOT NULL,
    piso_edificio VARCHAR(10) NOT NULL,
    numero_vivienda VARCHAR(10) NOT NULL,
    descripcion TEXT,
    CONSTRAINT direccion_pkey PRIMARY KEY (direccion_id),
    CONSTRAINT direccion_empleado_id_fkey FOREIGN KEY (empleado_id) REFERENCES empleados(empleado_id),
    CONSTRAINT direccion_parroquia_id_fkey FOREIGN KEY (parroquia_id) REFERENCES parroquias(parroquia_id),
    CONSTRAINT direccion_calle_not_null NOT NULL calle,
    CONSTRAINT direccion_direccion_id_not_null NOT NULL direccion_id,
    CONSTRAINT direccion_empleado_id_not_null NOT NULL empleado_id,
    CONSTRAINT direccion_nombre_urb_not_null NOT NULL nombre_urb,
    CONSTRAINT direccion_numero_vivienda_not_null NOT NULL numero_vivienda,
    CONSTRAINT direccion_parroquia_id_not_null NOT NULL parroquia_id,
    CONSTRAINT direccion_piso_edificio_not_null NOT NULL piso_edificio,
    CONSTRAINT direccion_vivienda_not_null NOT NULL vivienda
);

-- +migrate Down

DROP TABLE IF EXISTS public.direccion;
DROP TABLE IF EXISTS public.telefono_personas;
DROP TABLE IF EXISTS public.talla_personas;
DROP TABLE IF EXISTS public.empleados;
DROP TABLE IF EXISTS public.parroquias;
DROP TABLE IF EXISTS public.rol_permiso;
DROP TABLE IF EXISTS public.personas;
DROP TABLE IF EXISTS public.municipios;
DROP TABLE IF EXISTS public.dependencias;
DROP TABLE IF EXISTS public.ciudades;

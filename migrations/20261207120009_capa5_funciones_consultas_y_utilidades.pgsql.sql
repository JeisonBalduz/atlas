-- Capa 5A: Funciones de consulta, cálculo y utilidades
-- +migrate Up

-- Función: fn_calcular_edad(fecha_nacimiento date)
CREATE OR REPLACE FUNCTION public.fn_calcular_edad(fecha_nacimiento date)
 RETURNS text
 LANGUAGE plpgsql
AS $function$
DECLARE
    intervalo INTERVAL;
    anos INT;
    meses INT;
    dias INT;
    resultado TEXT := '';
BEGIN
    -- Calculamos la diferencia exacta con la fecha actual
    intervalo := AGE(CURRENT_DATE, fecha_nacimiento);
    
    anos := EXTRACT(YEAR FROM intervalo);
    meses := EXTRACT(MONTH FROM intervalo);
    dias := EXTRACT(DAY FROM intervalo);
    
    -- Evaluamos de forma exclusiva para devolver una sola unidad clara
    IF anos > 0 THEN
        resultado := anos || ' años';
    ELSIF meses > 0 THEN
        resultado := meses || ' meses';
    ELSE
        resultado := dias || ' días';
    END IF;

    RETURN resultado;
END;
$function$;

-- Función: fn_evaluar_reposos_empleado(p_empleado_id integer)
CREATE OR REPLACE FUNCTION public.fn_evaluar_reposos_empleado(p_empleado_id integer)
 RETURNS jsonb
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_total_reposos        INTEGER := 0;
    v_reposos_medico_norm  INTEGER := 0;
    v_reposos_ente_norm    INTEGER := 0;
BEGIN
    SELECT
        COUNT(*) AS total,
        COUNT(*) FILTER (WHERE dr.tipo_institucion_emisora_id IS NULL) AS medico_normal,
        COUNT(*) FILTER (WHERE dr.tipo_institucion_emisora_id IS NOT NULL) AS ente_normal
    INTO v_total_reposos, v_reposos_medico_norm, v_reposos_ente_norm
    FROM public.ausencia_justificada aj
    LEFT JOIN public.detalle_reposo dr ON dr.ausencia_id = aj.ausencia_id
    WHERE aj.empleado_id = p_empleado_id
      AND aj.tipo_ausencia = 2;

    RETURN jsonb_build_object(
        'empleado_id', p_empleado_id,
        'total_reposos', v_total_reposos,
        'reposos_medico_normal', v_reposos_medico_norm,
        'reposos_ente_normal', v_reposos_ente_norm,
        'limite_medico_normal', 1,
        'limite_ente_normal', 4,
        'puede_registrar_medico_normal', (v_reposos_medico_norm < 1),
        'puede_registrar_ente_normal', (v_reposos_ente_norm < 4),
        'requiere_expediente_medico', (v_total_reposos >= 4)
    );
END;
$function$;

-- Función: fn_obtener_datos_usuario(u_usuario_id integer)
CREATE OR REPLACE FUNCTION public.fn_obtener_datos_usuario(u_usuario_id integer)
 RETURNS json
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_resultado JSON;
BEGIN
    SELECT json_build_object(
        'usuario_id', u.usuario_id,
        'nombre_usuario', u.nombre_usuario,
        'estatus', CASE u.estatus 
            WHEN 1 THEN 'Activo' 
            WHEN 0 THEN 'Desactivado' 
            ELSE 'Desconocido' 
        END,
        -- Objeto anidado con los datos del empleado y su desglose personal desde la tabla personas
        'empleado', json_build_object(
            'empleado_id', e.empleado_id,
            -- Campo de nombre completo con formato INITCAP y TRIM
            'nombre_completo', INITCAP(
                TRIM(
                    COALESCE(p.primer_nombre, '') || ' ' || 
                    COALESCE(p.segundo_nombre, '') || ' ' || 
                    COALESCE(p.primer_apellido, '') || ' ' || 
                    COALESCE(p.segundo_apellido, '')
                )
            ), -- <-- AQUÍ FALTABA CERRAR EL PARÉNTESIS DE INITCAP Y PONER SU COMA
            
            'correo', e.correo
        ),
        
        -- Rol del usuario
        'rol', r.rol,
        
        -- Arreglo JSON con todos los permisos específicos
        'permisos', COALESCE(
            (
                SELECT json_agg(
                    json_build_object(
                        'permiso_id', per.permisos_id,
                        'nombre_permiso', per.permiso
                    )
                )
                FROM usuario_permisos up
                INNER JOIN permisos per ON per.permisos_id = up.permiso_id
                WHERE up.usuario_id = u.usuario_id
            ), 
            '[]'::json
        )
    ) INTO v_resultado
    FROM usuarios u
    INNER JOIN empleados e ON e.empleado_id = u.empleado_id
    INNER JOIN personas p ON p.persona_id = e.persona_id
    LEFT JOIN rol r ON r.rol_id = u.rol_id
    WHERE u.usuario_id = u_usuario_id;

    RETURN v_resultado;
END;
$function$;

-- Función: fn_obtener_detalle_solicitud_reposo(p_solicitud_id integer)
CREATE OR REPLACE FUNCTION public.fn_obtener_detalle_solicitud_reposo(p_solicitud_id integer)
 RETURNS json
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_resultado JSON;
BEGIN
    SELECT json_build_object(
        'detalle_solicitud_reposo', COALESCE((
            SELECT json_agg(
                json_build_object(
                    'detalle_solicitud_reposo_id', dsr.dtsolicitud_reposo_id,
                    'dias_afectados', dsr.dias_afectados,
                    'fecha_registro_puente', TO_CHAR(dsr.fecha_registro, 'YYYY-MM-DD HH24:MI:SS'),
                    'fecha_registro', TO_CHAR(dsr.fecha_registro, 'DD-MM-YYYY'),
                    'hora_registro', TO_CHAR(dsr.fecha_registro, 'HH12:MI:SS AM'),
                    
                    -- Datos de la tabla detalle_reposo (resumidos o principales)
                    'reposo', json_build_object(
                        'descripcion', dr.descripcion,
                        'doctor', dr.doctor
                    ),
                    
                    -- Indicador resumido de si está validado o no
                    'esta_validado', CASE 
                        WHEN drv.detalle_reposo_validado_id IS NOT NULL THEN TRUE
                        ELSE FALSE
                    END,
                    'estatus_validado_texto', CASE 
                        WHEN drv.detalle_reposo_validado_id IS NOT NULL THEN 'Este reposo está validado'
                        ELSE 'No está validado'
                    END
                ) ORDER BY dsr.fecha_registro ASC
            )
            FROM detalle_solicitud_reposo dsr
            JOIN detalle_reposo dr ON dsr.dtreposo_id = dr.dtreposo_id
            LEFT JOIN detalle_reposo_validados drv ON dr.dtreposo_id = drv.dtreposo_id
            WHERE dsr.solicitud_vacaciones_id = p_solicitud_id
        ), '[]'::json)
    ) INTO v_resultado;

    RETURN v_resultado;
END;
$function$;

-- Función: fn_obtener_detalle_vacacion(p_solicitud_id integer)
CREATE OR REPLACE FUNCTION public.fn_obtener_detalle_vacacion(p_solicitud_id integer)
 RETURNS json
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_resultado JSON;
BEGIN
    SELECT json_build_object(
        'detalle_solicitud', COALESCE((
            SELECT json_agg(
                json_build_object(
                    'detalle_id', dv.dt_vacaciones_id,
                    'periodo_vacaciones_id', dv.periodo_vacaciones_id,
                    'periodo_anio', pv.periodo,
                    'dias_descontados', dv.dia_descontados
                )
            )
            FROM detalle_vacaciones dv
            JOIN periodo_vacaciones pv ON dv.periodo_vacaciones_id = pv.periodo_vacaciones_id
            WHERE dv.solicitud_vacaciones_id = p_solicitud_id
        ), '[]'::json)
    ) INTO v_resultado;

    RETURN v_resultado;
END;
$function$;

-- Función: fn_obtener_direccion_empleado(p_empleado_id integer)
CREATE OR REPLACE FUNCTION public.fn_obtener_direccion_empleado(p_empleado_id integer)
 RETURNS json
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_resultado JSON;
BEGIN
    -- La consulta vive dentro de la función de manera independiente
    SELECT json_build_object(
        'direccion_id', dir.direccion_id,
        'vivienda', dir.vivienda,
        'numero_vivienda', dir.numero_vivienda,
        'calle', dir.calle,
        'nombre_urb', dir.nombre_urb,
        'piso_edificio', dir.piso_edificio,
        'parroquia', par.parroquia,
        'ciudad', cd.ciudad,
        'municipio', mun.municipio,
        'estado', est.estado,
        'direccion_completa', TRIM(
            COALESCE(dir.vivienda, '') || ' ' || 
            COALESCE(dir.numero_vivienda, '') || ', Calle ' || 
            COALESCE(dir.calle, '') || ', Urb/Sector ' || 
            COALESCE(dir.nombre_urb, '') || 
            CASE WHEN dir.piso_edificio <> 'N/A' AND dir.piso_edificio IS NOT NULL THEN ', ' || dir.piso_edificio ELSE '' END || 
            ', Parroquia ' || COALESCE(par.parroquia, '') || 
            ', Ciudad ' || COALESCE(cd.ciudad, '') || 
            ', Municipio ' || COALESCE(mun.municipio, '') || 
            ', Estado ' || COALESCE(est.estado, '')
        )
    ) INTO v_resultado
    FROM empleados e
    LEFT JOIN direccion dir ON dir.empleado_id = e.empleado_id
    LEFT JOIN parroquias par ON par.parroquia_id = dir.parroquia_id
    LEFT JOIN municipios mun ON mun.municipio_id = par.municipio_id
    LEFT JOIN estados est ON est.estado_id = mun.estado_id
    LEFT JOIN ciudades cd ON cd.estado_id = est.estado_id
    WHERE e.empleado_id = p_empleado_id;

    -- Retorna el JSON o un mensaje controlado si no existe
    RETURN COALESCE(v_resultado, json_build_object('mensaje', 'El empleado no posee una dirección registrada o el ID no existe.'));
END;
$function$;

-- Función: fn_obtener_familiares_empleado(p_empleado_id integer)
CREATE OR REPLACE FUNCTION public.fn_obtener_familiares_empleado(p_empleado_id integer)
 RETURNS json
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_resultado JSON;
BEGIN
    -- Construimos un objeto JSON que envuelve el arreglo bajo la clave 'lista_familiares'
    SELECT json_build_object(
        'lista_familiares', COALESCE(
            (
                SELECT json_agg(
                    json_build_object(
                        'familia_id', f.familia_id,
                        'parentesco', tpp.parentesco,
                        -- Datos personales del familiar cruzando con la tabla personas
                        'datos_familiar', json_build_object(
                            'persona_id', p_fam.persona_id,
                            'cedula', UPPER(p_fam.nacionalidad) || '-' || p_fam.cedula,
                            'nombre_completo', INITCAP(
                                TRIM(
                                    COALESCE(p_fam.primer_nombre, '') || ' ' || 
                                    COALESCE(p_fam.segundo_nombre, '') || ' ' || 
                                    COALESCE(p_fam.primer_apellido, '') || ' ' || 
                                    COALESCE(p_fam.segundo_apellido, '')
                                )
                            )
                        ),
                        'tomo', f.tomo,
                        'folio', f.folio
                    )
                )
                FROM familiares f
                INNER JOIN personas p_fam ON p_fam.persona_id = f.persona_id
                INNER JOIN tipo_parentesco tpp ON tpp.parentesco_id = f.parentesco_id
                WHERE f.empleado_id = p_empleado_id
            ), 
            '[]'::json -- Si no tiene familiares, devuelve un arreglo vacío limpio dentro de la clave
        )
    ) INTO v_resultado;

    RETURN v_resultado;
END;
$function$;

-- Función: fn_obtener_ficha_tecnica_empleado(p_empleado_id integer)
CREATE OR REPLACE FUNCTION public.fn_obtener_ficha_tecnica_empleado(p_empleado_id integer)
 RETURNS json
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_ficha JSON;
BEGIN
    SELECT json_build_object(
        'empleado_id', e.empleado_id,
        'codigo_empleado', e.codigo_empleado,
        'estado_civil', etc.estado_civil,
        'correo', e.correo,
        'departamento', dep.departamento,
        'dependencia', dpn.dependencia,
        'cargo', carg.cargo,
        'estatus', estt.estatus,
        'nivel_academico', na.nivel_academico,
        'carrera', car.carrera,
        'fecha_ingreso', TO_CHAR(dting.fecha_ingreso, 'DD-MM-YYYY'),
        'estatus_empleado',
            CASE
                WHEN e.estatus_actual = 1 THEN 'Activo'
                WHEN e.estatus_actual = 2 THEN 'Jubilado'
                WHEN e.estatus_actual = 3 THEN 'Pendiente'
                ELSE 'Desactivado'
            END,
        'telefonos', (
            SELECT COALESCE(
                json_agg(
                    json_build_object(
                        'telefono_id', tlp.telefono_id,
                        'telefono', tlp.numero_telefono,
                        'emergencia', tlp.emergencia
                    )
                    ORDER BY tlp.emergencia ASC, tlp.telefono_id ASC
                ),
                '[]'::json
            )
            FROM public.telefono_personas tlp
            WHERE tlp.persona_id = p.persona_id
        ),
        'datos_personales', json_build_object(
            'cedula', UPPER(p.nacionalidad) || '-' || p.cedula,
            'primer_nombre', INITCAP(COALESCE(p.primer_nombre, '')),
            'segundo_nombre', INITCAP(COALESCE(p.segundo_nombre, '')),
            'primer_apellido', INITCAP(COALESCE(p.primer_apellido, '')),
            'segundo_apellido', INITCAP(COALESCE(p.segundo_apellido, '')),
            'nombre_completo', INITCAP(
                TRIM(
                    COALESCE(p.primer_nombre, '') || ' ' ||
                    COALESCE(p.segundo_nombre, '') || ' ' ||
                    COALESCE(p.primer_apellido, '') || ' ' ||
                    COALESCE(p.segundo_apellido, '')
                )
            ),
            'genero', p.genero,
            'fecha_nacimiento', TO_CHAR(p.fecha_nacimiento, 'DD-MM-YYYY')
        ),
        'direccion', json_build_object(
            'vivienda', dir.vivienda,
            'numero_vivienda', dir.numero_vivienda,
            'calle', dir.calle,
            'nombre_urb', dir.nombre_urb,
            'piso_edificio', dir.piso_edificio,
            'parroquia', par.parroquia,
            'ciudad', cd.ciudad,
            'municipio', mun.municipio,
            'estado', est.estado,
            'direccion_completa', TRIM(
                COALESCE(dir.vivienda, '') || ' ' ||
                COALESCE(dir.numero_vivienda, '') || ', Calle ' ||
                COALESCE(dir.calle, '') || ', Urb/Sector ' ||
                COALESCE(dir.nombre_urb, '') ||
                CASE WHEN dir.piso_edificio <> 'N/A' AND dir.piso_edificio IS NOT NULL THEN ', ' || dir.piso_edificio ELSE '' END ||
                ', Parroquia ' || COALESCE(par.parroquia, '') ||
                ', Ciudad ' || COALESCE(cd.ciudad, '') ||
                ', Municipio ' || COALESCE(mun.municipio, '') ||
                ', Estado ' || COALESCE(est.estado, '')
            )
        ),
        'carga_familiar', (
            SELECT COALESCE(
                json_agg(
                    json_build_object(
                        'familia_id', f.familia_id,
                        'nombre_completo', INITCAP(pf.primer_nombre || ' ' || pf.primer_apellido),
                        'parentesco', tp.parentesco,
                        'cedula', pf.cedula,
                        'genero',
                            CASE
                                WHEN pf.genero IN ('M', 'Masculino') THEN 'Masculino'
                                WHEN pf.genero IN ('F', 'Femenino') THEN 'Femenino'
                                ELSE COALESCE(pf.genero, 'Sin genero')
                            END,
                        'fecha_nacimiento', TO_CHAR(pf.fecha_nacimiento, 'DD-MM-YYYY')
                    )
                ),
                '[]'::json
            )
            FROM public.familiares f
            INNER JOIN public.personas pf ON pf.persona_id = f.persona_id
            INNER JOIN public.tipo_parentesco tp ON tp.parentesco_id = f.parentesco_id
            WHERE f.empleado_id = e.empleado_id
        )
    ) INTO v_ficha
    FROM public.empleados e
    JOIN public.personas p ON p.persona_id = e.persona_id
    LEFT JOIN public.estado_civil etc ON etc.estado_civil_id = p.estado_civil_id
    LEFT JOIN public.direccion dir ON dir.empleado_id = e.empleado_id
    LEFT JOIN public.parroquias par ON par.parroquia_id = dir.parroquia_id
    LEFT JOIN public.municipios mun ON mun.municipio_id = par.municipio_id
    LEFT JOIN public.estados est ON est.estado_id = mun.estado_id
    LEFT JOIN LATERAL (
        SELECT c.ciudad
        FROM public.ciudades c
        WHERE c.estado_id = est.estado_id
        ORDER BY c.ciudad_id ASC
        LIMIT 1
    ) cd ON true
    LEFT JOIN LATERAL (
        SELECT di.fecha_ingreso
        FROM public.detalle_movimiento dtmv
        INNER JOIN public.detalle_ingreso di ON di.dtmovimiento_id = dtmv.dtmovimiento_id
        WHERE dtmv.empleado_id = e.empleado_id AND dtmv.tpmovimiento_id = 14
        ORDER BY di.fecha_ingreso DESC
        LIMIT 1
    ) dting ON true
    LEFT JOIN public.departamentos dep ON dep.departamento_id = e.departamento_id
    LEFT JOIN public.dependencias dpn ON dpn.dependencia_id = e.dependencia_id
    LEFT JOIN public.cargo carg ON carg.cargo_id = e.cargo_id
    LEFT JOIN public.estatus estt ON estt.estatus_id = e.estatus_id
    LEFT JOIN public.nivel_academicos na ON na.nivel_academico_id = e.nivel_academico_id
    LEFT JOIN public.carrera car ON car.carrera_id = e.carrera_id
    WHERE e.empleado_id = p_empleado_id;

    RETURN COALESCE(v_ficha, json_build_object('error', 'El empleado especificado no existe.'));
END;
$function$;

-- Función: fn_obtener_historial_vacacion(p_solicitud_id integer)
CREATE OR REPLACE FUNCTION public.fn_obtener_historial_vacacion(p_solicitud_id integer)
 RETURNS json
 LANGUAGE plpgsql
AS $function$
        DECLARE
            v_resultado JSON;
        BEGIN
            SELECT json_build_object(
                'historial_solicitud', COALESCE((
                    SELECT json_agg(
                        json_build_object(
                            'historial_id', h.historial_id,
                            'estatus_id', h.estatus_id,
                            'estatus_texto', CASE h.estatus_id
                                WHEN 0 THEN 'Terminado'
                                WHEN 1 THEN 'Pendiente'
                                WHEN 2 THEN 'Aprobada por Talento Humano'
                                WHEN 3 THEN 'Negada por Talento Humano'
                                WHEN 4 THEN 'Aprobada por Gerencia'
                                WHEN 5 THEN 'Negada por Gerencia'
                                WHEN 6 THEN 'Reposo'
                                WHEN 7 THEN 'Suspendida'
                                ELSE 'Desconocido'
                            END,
                            'fecha', TO_CHAR(h.fecha_registro, 'DD-MM-YYYY'),
                            'hora', TO_CHAR(h.fecha_registro, 'HH12:MI:SS AM'),
                            'observacion', h.observacion
                        ) ORDER BY h.fecha_registro ASC
                    )
                    FROM historial_vacaciones h
                    WHERE h.solicitud_vacaciones_id = p_solicitud_id
                ), '[]'::json)
            ) INTO v_resultado;

            RETURN v_resultado;
        END;
        $function$;

-- Función: fn_obtener_reposo_validado(p_dtreposo_id integer)
CREATE OR REPLACE FUNCTION public.fn_obtener_reposo_validado(p_dtreposo_id integer)
 RETURNS json
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_resultado JSON;
BEGIN
    -- Seleccionamos y armamos el objeto JSON con los datos exactos de la tabla
    SELECT json_build_object(
        'detalle_reposo_validado_id', drv.detalle_reposo_validado_id,
        'dtreposo_id', drv.dtreposo_id,
        'institucion_validadora', tpints.institucion,
        'codigo', drv.codigo,
        'num_aseguradora', drv.num_aseguradora,
        'fecha_expide', drv.fecha_expide,
        'medico', drv.medico,
        'clave', drv.clave
    ) INTO v_resultado
    FROM detalle_reposo_validados drv
	INNER JOIN tipo_institucion_emisora tpints ON tpints.tpinstitucion_emisora_id = drv.tpinstitucion_emisora_id
    WHERE drv.dtreposo_id = p_dtreposo_id;

    -- Retorna el JSON estructurado o un mensaje de error controlado si no existe
    RETURN COALESCE(
        v_resultado, 
        json_build_object('mensaje', 'No existe información de validación registrada para este reposo.')
    );
END;
$function$;

-- Función: fn_obtener_tallas_persona(p_persona_id integer)
CREATE OR REPLACE FUNCTION public.fn_obtener_tallas_persona(p_persona_id integer)
 RETURNS json
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_resultado JSON;
BEGIN
    SELECT COALESCE(
        json_build_object(
            'talla_persona_id', tp.talla_persona_id,
            'persona_id', tp.persona_id,
            'tallas', json_build_object(
                'talla_camisa', tp.talla_camisa,
                'talla_pantalon', tp.talla_pantalon,
                'talla_calzado', tp.talla_calzado,
                'talla_franela', tp.talla_franela
            ),
            'descripcion', tp.descripcion
        ),
        -- Si la persona no tiene tallas registradas, devuelve un JSON vacío o estructurado limpio
        json_build_object(
            'status', 'not_found',
            'mensaje', 'La persona no posee tallas registradas en el sistema.'
        )
    ) INTO v_resultado
    FROM talla_personas tp
    WHERE tp.persona_id = p_persona_id;

    RETURN v_resultado;
END;
$function$;

-- Función: fn_obtener_telefonos_empleado(p_empleado_id integer)
CREATE OR REPLACE FUNCTION public.fn_obtener_telefonos_empleado(p_empleado_id integer)
 RETURNS json
 LANGUAGE plpgsql
AS $function$
DECLARE
    v_resultado JSON;
BEGIN
    SELECT json_build_object(

        'lista_telefonos', (
            SELECT COALESCE(
                json_agg(
                    json_build_object(
                        'numero_telefono', tp.numero_telefono,
                        'emergencia', CASE WHEN tp.emergencia = TRUE THEN 'Sí' ELSE 'No' END
                    )
                ), 
                '[]'::json
            )
            FROM telefono_personas tp
            WHERE tp.persona_id = p.persona_id
        )
    ) INTO v_resultado
    FROM empleados e
    INNER JOIN personas p ON p.persona_id = e.persona_id
    WHERE e.empleado_id = p_empleado_id;

    -- Retorna el JSON o un mensaje controlado si no existe el empleado
    RETURN COALESCE(v_resultado, json_build_object('mensaje', 'El empleado no existe o no tiene teléfonos registrados.'));
END;
$function$;

-- +migrate Down

-- fn_calcular_edad(date) se revierte en Capa 4 tras eliminar las vistas dependientes.
DROP FUNCTION IF EXISTS public.fn_evaluar_reposos_empleado(p_empleado_id integer);
DROP FUNCTION IF EXISTS public.fn_obtener_datos_usuario(u_usuario_id integer);
DROP FUNCTION IF EXISTS public.fn_obtener_detalle_solicitud_reposo(p_solicitud_id integer);
DROP FUNCTION IF EXISTS public.fn_obtener_detalle_vacacion(p_solicitud_id integer);
DROP FUNCTION IF EXISTS public.fn_obtener_direccion_empleado(p_empleado_id integer);
DROP FUNCTION IF EXISTS public.fn_obtener_familiares_empleado(p_empleado_id integer);
DROP FUNCTION IF EXISTS public.fn_obtener_ficha_tecnica_empleado(p_empleado_id integer);
DROP FUNCTION IF EXISTS public.fn_obtener_historial_vacacion(p_solicitud_id integer);
DROP FUNCTION IF EXISTS public.fn_obtener_reposo_validado(p_dtreposo_id integer);
DROP FUNCTION IF EXISTS public.fn_obtener_tallas_persona(p_persona_id integer);
DROP FUNCTION IF EXISTS public.fn_obtener_telefonos_empleado(p_empleado_id integer);

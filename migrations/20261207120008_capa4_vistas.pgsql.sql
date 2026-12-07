-- Capa 4: Vistas del sistema (y función utilitaria fn_calcular_edad requerida por vistas)
-- +migrate Up

-- Función prerequisito para vistas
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

CREATE OR REPLACE VIEW public.vw_asistencia_empleados AS
SELECT e.empleado_id,
    fn_calcular_edad(p.fecha_nacimiento) AS edad,
    ((upper((p.nacionalidad)::text) || '-'::text) || p.cedula) AS cedula,
    initcap(TRIM(BOTH FROM (((((((COALESCE(p.primer_nombre, ''::character varying))::text || ' '::text) || (COALESCE(p.segundo_nombre, ''::character varying))::text) || ' '::text) || (COALESCE(p.primer_apellido, ''::character varying))::text) || ' '::text) || (COALESCE(p.segundo_apellido, ''::character varying))::text))) AS nombre_completo,
    dep.departamento,
    ast.turno,
    to_char((ast.fecha)::timestamp with time zone, 'DD-MM-YYYY'::text) AS fecha,
    ast.hora_entrada,
    ast.hora_salida
   FROM ((((personas p
     JOIN empleados e ON ((e.persona_id = p.persona_id)))
     LEFT JOIN departamentos dep ON ((dep.departamento_id = e.departamento_id)))
     JOIN detalle_movimiento dtmv ON (((dtmv.empleado_id = e.empleado_id) AND (dtmv.tpmovimiento_id = 14))))
     JOIN detalle_asistencia ast ON ((ast.empleado_id = e.empleado_id)));

CREATE OR REPLACE VIEW public.vw_ausencias_justificadas AS
SELECT a.ausencia_id,
    a.empleado_id,
    ((upper((p.nacionalidad)::text) || '-'::text) || p.cedula) AS cedula,
    initcap(TRIM(BOTH FROM (((((((COALESCE(p.primer_nombre, ''::character varying))::text || ' '::text) || (COALESCE(p.segundo_nombre, ''::character varying))::text) || ' '::text) || (COALESCE(p.primer_apellido, ''::character varying))::text) || ' '::text) || (COALESCE(p.segundo_apellido, ''::character varying))::text))) AS nombre_completo,
    to_char((a.fecha_inicio)::timestamp with time zone, 'DD-MM-YYYY'::text) AS fecha_inicio,
    to_char((a.fecha_fin)::timestamp with time zone, 'DD-MM-YYYY'::text) AS fecha_fin,
    a.dias_ausencia,
        CASE
            WHEN (a.tipo_ausencia = 1) THEN 'Permiso'::text
            WHEN (a.tipo_ausencia = 2) THEN 'Reposo'::text
            ELSE 'No especificado'::text
        END AS tipo_ausencia_descripcion
   FROM ((ausencia_justificada a
     JOIN empleados e ON ((a.empleado_id = e.empleado_id)))
     JOIN personas p ON ((e.persona_id = p.persona_id)));

CREATE OR REPLACE VIEW public.vw_balance_vacaciones AS
SELECT ((upper((p.nacionalidad)::text) || '-'::text) || p.cedula) AS cedula,
    e.empleado_id,
    fn_calcular_edad(p.fecha_nacimiento) AS edad,
    initcap(TRIM(BOTH FROM (((((((COALESCE(p.primer_nombre, ''::character varying))::text || ' '::text) || (COALESCE(p.segundo_nombre, ''::character varying))::text) || ' '::text) || (COALESCE(p.primer_apellido, ''::character varying))::text) || ' '::text) || (COALESCE(p.segundo_apellido, ''::character varying))::text))) AS nombre_completo,
    pv.periodo_vacaciones_id,
    pv.periodo,
    pv.estado_vacaciones,
    pv.dias_correspondientes,
    pv.dias_disfrutados,
    pv.dias_pendientes
   FROM (((empleados e
     JOIN personas p ON ((p.persona_id = e.persona_id)))
     JOIN detalle_ingreso dting ON ((dting.dtmovimiento_id = e.empleado_id)))
     JOIN periodo_vacaciones pv ON ((pv.empleado_id = e.empleado_id)))
  ORDER BY pv.periodo DESC;

CREATE OR REPLACE VIEW public.vw_detalle_permisos AS
SELECT dp.dtpermiso_id,
    dp.ausencia_id,
    aj.empleado_id,
    ((upper((p.nacionalidad)::text) || '-'::text) || p.cedula) AS cedula,
    initcap(TRIM(BOTH FROM (((((((COALESCE(p.primer_nombre, ''::character varying))::text || ' '::text) || (COALESCE(p.segundo_nombre, ''::character varying))::text) || ' '::text) || (COALESCE(p.primer_apellido, ''::character varying))::text) || ' '::text) || (COALESCE(p.segundo_apellido, ''::character varying))::text))) AS nombre_completo,
    tp.permiso,
    dp.motivo,
        CASE
            WHEN (dp.remunerable = true) THEN 'Sí'::text
            ELSE 'No'::text
        END AS remunerable_descripcion,
    to_char(dp.fecha_solicitud, 'DD-MM-YYYY HH24:MI'::text) AS fecha_solicitud,
    to_char((aj.fecha_inicio)::timestamp with time zone, 'DD-MM-YYYY'::text) AS fecha_inicio_permiso,
    to_char((aj.fecha_fin)::timestamp with time zone, 'DD-MM-YYYY'::text) AS fecha_fin_permiso,
    aj.dias_ausencia
   FROM ((((detalle_permiso dp
     JOIN ausencia_justificada aj ON ((dp.ausencia_id = aj.ausencia_id)))
     JOIN empleados e ON ((aj.empleado_id = e.empleado_id)))
     JOIN personas p ON ((e.persona_id = p.persona_id)))
     LEFT JOIN tipo_permisos tp ON ((dp.tppermiso_id = tp.tppermiso_id)));

CREATE OR REPLACE VIEW public.vw_detalle_reposos AS
SELECT dr.dtreposo_id,
    dr.ausencia_id,
    aj.empleado_id,
    ((upper((p.nacionalidad)::text) || '-'::text) || p.cedula) AS cedula,
    initcap(TRIM(BOTH FROM (((((((COALESCE(p.primer_nombre, ''::character varying))::text || ' '::text) || (COALESCE(p.segundo_nombre, ''::character varying))::text) || ' '::text) || (COALESCE(p.primer_apellido, ''::character varying))::text) || ' '::text) || (COALESCE(p.segundo_apellido, ''::character varying))::text))) AS nombre_completo,
    tr.reposo AS tipo_reposo,
    dr.descripcion AS motivo_reposo,
    tpints.institucion AS institucion_emisora,
    to_char(dr.fecha_solicitud, 'DD-MM-YYYY HH24:MI'::text) AS fecha_solicitud,
    dr.doctor,
    to_char((aj.fecha_inicio)::timestamp with time zone, 'DD-MM-YYYY'::text) AS fecha_inicio_reposo,
    to_char((aj.fecha_fin)::timestamp with time zone, 'DD-MM-YYYY'::text) AS fecha_fin_reposo,
    aj.dias_ausencia
   FROM (((((detalle_reposo dr
     JOIN ausencia_justificada aj ON ((dr.ausencia_id = aj.ausencia_id)))
     JOIN empleados e ON ((aj.empleado_id = e.empleado_id)))
     JOIN personas p ON ((e.persona_id = p.persona_id)))
     JOIN tipo_reposos tr ON ((dr.tpreposo_id = tr.tpreposo_id)))
     JOIN tipo_institucion_emisora tpints ON ((tpints.tpinstitucion_emisora_id = dr.tipo_institucion_emisora_id)));

CREATE OR REPLACE VIEW public.vw_direccion_empleados AS
SELECT e.empleado_id,
    ((upper((p.nacionalidad)::text) || '-'::text) || p.cedula) AS cedula,
    initcap(TRIM(BOTH FROM (((((((COALESCE(p.primer_nombre, ''::character varying))::text || ' '::text) || (COALESCE(p.segundo_nombre, ''::character varying))::text) || ' '::text) || (COALESCE(p.primer_apellido, ''::character varying))::text) || ' '::text) || (COALESCE(p.segundo_apellido, ''::character varying))::text))) AS nombre_completo,
    dir.vivienda,
    dir.numero_vivienda,
    dir.calle,
    dir.nombre_urb,
    dir.piso_edificio,
    par.parroquia,
    cd.ciudad,
    mun.municipio,
    est.estado,
    TRIM(BOTH FROM ((((((((((((((((COALESCE(dir.vivienda, ''::character varying))::text || ' '::text) || (COALESCE(dir.numero_vivienda, ''::character varying))::text) || ', Calle '::text) || (COALESCE(dir.calle, ''::character varying))::text) || ', Urb/Sector '::text) || (COALESCE(dir.nombre_urb, ''::character varying))::text) ||
        CASE
            WHEN (((dir.piso_edificio)::text <> 'N/A'::text) AND (dir.piso_edificio IS NOT NULL)) THEN (', '::text || (dir.piso_edificio)::text)
            ELSE ''::text
        END) || ', Parroquia '::text) || (COALESCE(par.parroquia, ''::character varying))::text) || ', Ciudad '::text) || (COALESCE(cd.ciudad, ''::character varying))::text) || ', Municipio '::text) || (COALESCE(mun.municipio, ''::character varying))::text) || ', Estado '::text) || (COALESCE(est.estado, ''::character varying))::text)) AS direccion_completa
   FROM ((((((empleados e
     JOIN personas p ON ((p.persona_id = e.persona_id)))
     LEFT JOIN direccion dir ON ((dir.empleado_id = e.empleado_id)))
     LEFT JOIN parroquias par ON ((par.parroquia_id = dir.parroquia_id)))
     LEFT JOIN municipios mun ON ((mun.municipio_id = par.municipio_id)))
     LEFT JOIN estados est ON ((est.estado_id = mun.estado_id)))
     LEFT JOIN ciudades cd ON ((cd.estado_id = est.estado_id)));

CREATE OR REPLACE VIEW public.vw_empleados AS
SELECT p.persona_id,
    e.empleado_id,
    e.codigo_empleado,
    ((upper((p.nacionalidad)::text) || '-'::text) || p.cedula) AS cedula,
    initcap(TRIM(BOTH FROM (((((((COALESCE(p.primer_nombre, ''::character varying))::text || ' '::text) || (COALESCE(p.segundo_nombre, ''::character varying))::text) || ' '::text) || (COALESCE(p.primer_apellido, ''::character varying))::text) || ' '::text) || (COALESCE(p.segundo_apellido, ''::character varying))::text))) AS nombre_completo,
    to_char((p.fecha_nacimiento)::timestamp with time zone, 'DD-MM-YYYY'::text) AS fecha_nacimiento,
    etc.estado_civil,
    p.genero,
    e.correo,
    dep.departamento,
    dpn.dependencia,
    carg.cargo,
    est.estatus,
    na.nivel_academico,
    car.carrera,
    string_agg((
        CASE
            WHEN (tlp.emergencia = false) THEN tlp.numero_telefono
            ELSE NULL::character varying
        END)::text, ' / '::text) AS telefonos_normales,
    COALESCE(NULLIF(string_agg((
        CASE
            WHEN (tlp.emergencia = true) THEN tlp.numero_telefono
            ELSE NULL::character varying
        END)::text, ' / '::text), ''::text), 'Sin telefono de emergencia asignado'::text) AS telefono_emergencia,
    to_char((dting.fecha_ingreso)::timestamp with time zone, 'DD-MM-YYYY'::text) AS fecha_ingreso
   FROM (((((((((((personas p
     JOIN estado_civil etc ON ((etc.estado_civil_id = p.estado_civil_id)))
     LEFT JOIN empleados e ON ((e.persona_id = p.persona_id)))
     LEFT JOIN telefono_personas tlp ON ((tlp.persona_id = p.persona_id)))
     LEFT JOIN departamentos dep ON ((dep.departamento_id = e.departamento_id)))
     LEFT JOIN dependencias dpn ON ((dpn.dependencia_id = e.dependencia_id)))
     LEFT JOIN cargo carg ON ((carg.cargo_id = e.cargo_id)))
     LEFT JOIN estatus est ON ((est.estatus_id = e.estatus_id)))
     LEFT JOIN nivel_academicos na ON ((na.nivel_academico_id = e.nivel_academico_id)))
     LEFT JOIN carrera car ON ((car.carrera_id = e.carrera_id)))
     JOIN detalle_movimiento dtmv ON (((dtmv.empleado_id = e.empleado_id) AND (dtmv.tpmovimiento_id = 14))))
     JOIN detalle_ingreso dting ON ((dting.dtmovimiento_id = dtmv.dtmovimiento_id)))
  GROUP BY p.persona_id, e.empleado_id, p.nacionalidad, p.cedula, e.codigo_empleado, (initcap(TRIM(BOTH FROM (((((((COALESCE(p.primer_nombre, ''::character varying))::text || ' '::text) || (COALESCE(p.segundo_nombre, ''::character varying))::text) || ' '::text) || (COALESCE(p.primer_apellido, ''::character varying))::text) || ' '::text) || (COALESCE(p.segundo_apellido, ''::character varying))::text)))), p.fecha_nacimiento, etc.estado_civil, p.genero, e.correo, dep.departamento, dpn.dependencia, carg.cargo, est.estatus, na.nivel_academico, car.carrera, dting.fecha_ingreso;

CREATE OR REPLACE VIEW public.vw_familiares AS
SELECT ef.empleado_id,
    initcap(TRIM(BOTH FROM (((((((COALESCE(pe.primer_nombre, ''::character varying))::text || ' '::text) || (COALESCE(pe.primer_apellido, ''::character varying))::text) || ' '::text) || (COALESCE(pe.segundo_nombre, ''::character varying))::text) || ' '::text) || (COALESCE(pe.segundo_apellido, ''::character varying))::text))) AS empleado_nombre,
    pf.persona_id AS familiar_persona_id,
    pf.cedula AS familiar_cedula,
    pf.nacionalidad AS familiar_nacionalidad,
    initcap(TRIM(BOTH FROM (((((((COALESCE(pf.primer_nombre, ''::character varying))::text || ' '::text) || (COALESCE(pf.segundo_nombre, ''::character varying))::text) || ' '::text) || (COALESCE(pf.primer_apellido, ''::character varying))::text) || ' '::text) || (COALESCE(pf.segundo_apellido, ''::character varying))::text))) AS familiar_nombre_completo,
    fn_calcular_edad(pf.fecha_nacimiento) AS edad,
    pf.fecha_nacimiento AS familiar_fecha_nacimiento,
    pf.genero AS familiar_genero,
    tp.parentesco
   FROM ((((familiares ef
     JOIN empleados e ON ((e.empleado_id = ef.empleado_id)))
     JOIN personas pe ON ((pe.persona_id = e.persona_id)))
     JOIN personas pf ON ((pf.persona_id = ef.persona_id)))
     JOIN tipo_parentesco tp ON ((tp.parentesco_id = ef.parentesco_id)));

CREATE OR REPLACE VIEW public.vw_resumen_vacaciones AS
SELECT e.empleado_id,
    ((upper((p.nacionalidad)::text) || '-'::text) || p.cedula) AS cedula,
    fn_calcular_edad(p.fecha_nacimiento) AS edad,
    initcap(TRIM(BOTH FROM (((((((COALESCE(p.primer_nombre, ''::character varying))::text || ' '::text) || (COALESCE(p.segundo_nombre, ''::character varying))::text) || ' '::text) || (COALESCE(p.primer_apellido, ''::character varying))::text) || ' '::text) || (COALESCE(p.segundo_apellido, ''::character varying))::text))) AS nombre_completo,
    sum(pv.dias_pendientes) AS total_dias_pendientes,
    count(pv.periodo_vacaciones_id) AS total_periodos_pendientes
   FROM ((periodo_vacaciones pv
     JOIN empleados e ON ((pv.empleado_id = e.empleado_id)))
     JOIN personas p ON ((e.persona_id = p.persona_id)))
  WHERE ((pv.dias_pendientes > 0) AND ((pv.estado_vacaciones)::text = 'Pendiente'::text))
  GROUP BY e.empleado_id, p.nacionalidad, p.cedula, p.primer_nombre, p.segundo_nombre, p.primer_apellido, p.fecha_nacimiento, p.segundo_apellido;

CREATE OR REPLACE VIEW public.vw_sanciones_empleados AS
SELECT sd.sanciones_disciplinaria_id,
    e.empleado_id,
    e.codigo_empleado,
    p.cedula,
    p.nacionalidad,
    initcap(TRIM(BOTH FROM (((((((COALESCE(p.primer_nombre, ''::character varying))::text || ' '::text) || (COALESCE(p.segundo_nombre, ''::character varying))::text) || ' '::text) || (COALESCE(p.primer_apellido, ''::character varying))::text) || ' '::text) || (COALESCE(p.segundo_apellido, ''::character varying))::text))) AS nombre_completo,
    tp.tipo_sancion,
    sd.motivo,
    sd.fecha_incidente,
    sd.fecha_sancion,
    sd.num_memorandum
   FROM (((sanciones_disciplinarias sd
     JOIN tipo_sanciones tp ON ((tp.tpsanciones_id = sd.tpsanciones_id)))
     JOIN empleados e ON ((e.empleado_id = sd.empleado_id)))
     JOIN personas p ON ((p.persona_id = e.persona_id)));

CREATE OR REPLACE VIEW public.vw_solicitudes_vacaciones AS
SELECT slv.solicitud_vacaciones_id,
    e.empleado_id,
    ((upper((p.nacionalidad)::text) || '-'::text) || p.cedula) AS cedula,
    TRIM(BOTH FROM concat(p.primer_nombre, ' ', COALESCE(p.segundo_nombre, ''::character varying), ' ', p.primer_apellido, ' ', COALESCE(p.segundo_apellido, ''::character varying))) AS nombre_completo,
    slv.dias_solicitado,
    slv.dias_afectados,
    to_char((slv.fecha_inicio)::timestamp with time zone, 'DD-MM-YYYY'::text) AS fecha_inicio,
    to_char((slv.fecha_final)::timestamp with time zone, 'DD-MM-YYYY'::text) AS fecha_final,
        CASE
            WHEN (slv.estatus = 0) THEN 'Terminado'::text
            WHEN (slv.estatus = 1) THEN 'Pendiente'::text
            WHEN (slv.estatus = 2) THEN 'Aprobada por Talento Humano'::text
            WHEN (slv.estatus = 3) THEN 'Aprobación negada por Talento Humano'::text
            WHEN (slv.estatus = 4) THEN 'Aprobada por Gerencia'::text
            WHEN (slv.estatus = 5) THEN 'Aprobación negada por Gerencia'::text
            WHEN (slv.estatus = 6) THEN 'Reposo'::text
            WHEN (slv.estatus = 7) THEN 'Suspendida'::text
            ELSE 'Desconocido'::text
        END AS estatus_descripcion
   FROM ((solicitud_vacaciones slv
     JOIN empleados e ON ((slv.empleado_id = e.empleado_id)))
     JOIN personas p ON ((e.persona_id = p.persona_id)));

CREATE OR REPLACE VIEW public.vw_usuarios AS
SELECT u.usuario_id,
    u.nombre_usuario,
        CASE u.estatus
            WHEN 1 THEN 'Activo'::text
            WHEN 0 THEN 'Desactivado'::text
            ELSE 'Desconocido'::text
        END AS estatus_texto,
    e.empleado_id,
    initcap(TRIM(BOTH FROM (((((((COALESCE(p.primer_nombre, ''::character varying))::text || ' '::text) || (COALESCE(p.segundo_nombre, ''::character varying))::text) || ' '::text) || (COALESCE(p.primer_apellido, ''::character varying))::text) || ' '::text) || (COALESCE(p.segundo_apellido, ''::character varying))::text))) AS nombre_completo,
    e.correo,
    r.rol_id,
    r.rol
   FROM (((usuarios u
     JOIN empleados e ON ((e.empleado_id = u.empleado_id)))
     JOIN personas p ON ((p.persona_id = e.persona_id)))
     LEFT JOIN rol r ON ((r.rol_id = u.rol_id)));

CREATE OR REPLACE VIEW public.vw_usuarios_permisos AS
SELECT u.usuario_id,
    u.nombre_usuario,
    TRIM(BOTH FROM concat(p.primer_nombre, ' ', COALESCE(p.segundo_nombre, ''::character varying), ' ', p.primer_apellido, ' ', COALESCE(p.segundo_apellido, ''::character varying))) AS nombre_completo,
    per.permisos_id,
    per.permiso,
    per.descripcion AS descripcion_permiso
   FROM ((((usuarios u
     JOIN empleados e ON ((u.empleado_id = e.empleado_id)))
     JOIN personas p ON ((e.persona_id = p.persona_id)))
     JOIN usuario_permisos up ON ((u.usuario_id = up.usuario_id)))
     JOIN permisos per ON ((up.permiso_id = per.permisos_id)));

-- +migrate Down

DROP VIEW IF EXISTS public.vw_usuarios_permisos;
DROP VIEW IF EXISTS public.vw_usuarios;
DROP VIEW IF EXISTS public.vw_solicitudes_vacaciones;
DROP VIEW IF EXISTS public.vw_sanciones_empleados;
DROP VIEW IF EXISTS public.vw_resumen_vacaciones;
DROP VIEW IF EXISTS public.vw_familiares;
DROP VIEW IF EXISTS public.vw_empleados;
DROP VIEW IF EXISTS public.vw_direccion_empleados;
DROP VIEW IF EXISTS public.vw_detalle_reposos;
DROP VIEW IF EXISTS public.vw_detalle_permisos;
DROP VIEW IF EXISTS public.vw_balance_vacaciones;
DROP VIEW IF EXISTS public.vw_ausencias_justificadas;
DROP VIEW IF EXISTS public.vw_asistencia_empleados;
DROP FUNCTION IF EXISTS public.fn_calcular_edad(date);

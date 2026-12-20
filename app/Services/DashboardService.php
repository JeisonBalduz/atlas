<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as DB;
use Throwable;

/**
 * Servicio centralizado para consultar métricas reales, serie histórica documental,
 * usuarios recientes y bitácora de actividad del panel principal (`inicio`).
 */
final class DashboardService
{
    private UsuariosService $usuariosService;
    private EmpleadosService $empleadosService;
    private VacacionesService $vacacionesService;

    public function __construct(
        ?UsuariosService $usuariosService = null,
        ?EmpleadosService $empleadosService = null,
        ?VacacionesService $vacacionesService = null,
    ) {
        $this->usuariosService = $usuariosService ?? new UsuariosService();
        $this->empleadosService = $empleadosService ?? new EmpleadosService();
        $this->vacacionesService = $vacacionesService ?? new VacacionesService();
    }

    /**
     * Consulta los indicadores consolidados del dashboard evitando barridos completos innecesarios.
     *
     * @return array{
     *   metricas: array<string, int>,
     *   serie_archivos: array{etiquetas: list<string>, valores: list<int>},
     *   usuarios: list<array<string, mixed>>,
     *   actividades: list<array<string, string>>
     * }
     */
    public function consultarDatosReales(): array
    {
        $hoy = date('Y-m-d');
        $metricas = [
            'vacaciones' => 0,
            'permisos' => 0,
            'reposos' => 0,
            'beneficios' => 0,
            'expedientes' => 0,
            'familiares' => 0,
            'nomina_activa' => 0,
            'usuarios_activos' => 0,
            'presentes_hoy' => 0,
            'porcentaje_asistencia_hoy' => 0,
            'ausencias_hoy' => 0,
        ];
        $serieArchivos = $this->construirSerieMensualVacia();
        $usuarios = [];
        $actividades = [];

        try {
            // Consolida todos los indicadores numéricos del dashboard en un único round-trip SQL
            $resumenSql = DB::connection()->selectOne(
                "SELECT "
                . "(SELECT COUNT(*) FROM empleados WHERE estatus_actual = 1) AS nomina_activa, "
                . "(SELECT COUNT(DISTINCT empleado_id) FROM detalle_asistencia WHERE fecha = ?) AS presentes_hoy, "
                . "(SELECT COUNT(*) FROM solicitud_vacaciones) AS total_vacaciones, "
                . "(SELECT COUNT(*) FROM detalle_beneficio) AS total_beneficios, "
                . "(SELECT COUNT(*) FROM documentos WHERE estatus_documento = 'Vigente') AS total_expedientes, "
                . "(SELECT COUNT(*) FROM familiares) AS total_familiares, "
                . "(SELECT COUNT(*) FROM usuarios WHERE estatus = 1) AS usuarios_activos, "
                . "aj.total_permisos, aj.total_reposos, aj.total_ausencias_hoy "
                . "FROM ("
                . "SELECT "
                . "COALESCE(SUM(CASE WHEN tipo_ausencia = 1 THEN 1 ELSE 0 END), 0) AS total_permisos, "
                . "COALESCE(SUM(CASE WHEN tipo_ausencia = 2 THEN 1 ELSE 0 END), 0) AS total_reposos, "
                . "COALESCE(SUM(CASE WHEN fecha_inicio <= ? AND fecha_fin >= ? THEN 1 ELSE 0 END), 0) AS total_ausencias_hoy "
                . "FROM ausencia_justificada"
                . ") AS aj",
                [$hoy, $hoy, $hoy]
            );

            $nominaActiva = (int) ($resumenSql->nomina_activa ?? 0);
            $presentesHoy = (int) ($resumenSql->presentes_hoy ?? 0);

            $metricas = [
                'vacaciones' => (int) ($resumenSql->total_vacaciones ?? 0),
                'permisos' => (int) ($resumenSql->total_permisos ?? 0),
                'reposos' => (int) ($resumenSql->total_reposos ?? 0),
                'beneficios' => (int) ($resumenSql->total_beneficios ?? 0),
                'expedientes' => (int) ($resumenSql->total_expedientes ?? 0),
                'familiares' => (int) ($resumenSql->total_familiares ?? 0),
                'nomina_activa' => $nominaActiva,
                'usuarios_activos' => (int) ($resumenSql->usuarios_activos ?? 0),
                'presentes_hoy' => $presentesHoy,
                'porcentaje_asistencia_hoy' => $nominaActiva > 0
                    ? min(100, (int) round(($presentesHoy / $nominaActiva) * 100))
                    : 0,
                'ausencias_hoy' => (int) ($resumenSql->total_ausencias_hoy ?? 0),
            ];

            $serieArchivos = $this->consultarSerieArchivosReales();

            $usuariosCrudos = $this->usuariosService->listarUsuarios(['limite' => 25]);
            $idsEmpleadosUsuarios = [];
            foreach ($usuariosCrudos as $usuarioCrudo) {
                $empleadoId = isset($usuarioCrudo->empleado_id) ? (int) $usuarioCrudo->empleado_id : 0;
                if ($empleadoId > 0) {
                    $idsEmpleadosUsuarios[$empleadoId] = $empleadoId;
                }
            }

            $datosPorEmpleado = [];
            if ($idsEmpleadosUsuarios !== []) {
                $filasEmpleados = DB::table('empleados')
                    ->leftJoin('departamentos', 'departamentos.departamento_id', '=', 'empleados.departamento_id')
                    ->leftJoin('nivel_academicos', 'nivel_academicos.nivel_academico_id', '=', 'empleados.nivel_academico_id')
                    ->join('personas', 'personas.persona_id', '=', 'empleados.persona_id')
                    ->whereIn('empleados.empleado_id', array_values($idsEmpleadosUsuarios))
                    ->select([
                        'empleados.empleado_id',
                        'departamentos.departamento',
                        'nivel_academicos.nivel_academico',
                        'personas.nacionalidad',
                        'personas.cedula',
                    ])
                    ->get();

                foreach ($filasEmpleados as $filaEmpleado) {
                    $cedulaNumero = (string) ($filaEmpleado->cedula ?? '');
                    $datosPorEmpleado[(int) $filaEmpleado->empleado_id] = [
                        'departamento' => (string) ($filaEmpleado->departamento ?? 'Talento Humano'),
                        'nivel_academico' => (string) ($filaEmpleado->nivel_academico ?? ''),
                        'cedula' => $cedulaNumero !== ''
                            ? CatalogosService::formatearCedula($filaEmpleado->nacionalidad ?? 'V', $cedulaNumero)
                            : '',
                        'foto_url' => ExploradorArchivosService::resolverFotoPorCedula((int) ($filaEmpleado->cedula ?? 0)),
                    ];
                }
            }

            foreach ($usuariosCrudos as $filaUsuario) {
                $empleadoId = isset($filaUsuario->empleado_id) ? (int) $filaUsuario->empleado_id : 0;
                $nombreCompleto = trim((string) ($filaUsuario->nombre_completo ?? ''));
                $nombreUsuario = trim((string) ($filaUsuario->nombre_usuario ?? 'usuario'));
                $estatusTexto = strtolower(trim((string) ($filaUsuario->estatus_texto ?? 'Activo')));
                $metaEmpleado = $datosPorEmpleado[$empleadoId] ?? [
                    'departamento' => 'Talento Humano',
                    'nivel_academico' => '',
                    'cedula' => '',
                    'foto_url' => null,
                ];

                $usuarios[] = [
                    'usuario_id' => (int) ($filaUsuario->usuario_id ?? 0),
                    'nombre_usuario' => $nombreUsuario,
                    'nombre_mostrar' => $nombreCompleto !== '' ? $nombreCompleto : $nombreUsuario,
                    'cedula' => $metaEmpleado['cedula'],
                    'nivel_academico' => $metaEmpleado['nivel_academico'],
                    'rol' => (string) ($filaUsuario->rol ?? 'Usuario'),
                    'departamento' => $metaEmpleado['departamento'],
                    'foto_url' => $metaEmpleado['foto_url'],
                    'estatus_texto' => (string) ($filaUsuario->estatus_texto ?? 'Activo'),
                    'activo' => $estatusTexto === 'activo',
                ];
            }

            $auditorias = DB::table('auditoria')
                ->orderByDesc('auditoria_id')
                ->limit(6)
                ->get(['accion_realizada', 'descripcion', 'tabla_afectada', 'fecha_creacion']);

            foreach ($auditorias as $auditoriaItem) {
                $actividades[] = [
                    'icono' => 'shield-check',
                    'titulo' => (string) ($auditoriaItem->accion_realizada ?? 'Movimiento de auditoría'),
                    'descripcion' => (string) ($auditoriaItem->descripcion ?? ('Tabla ' . ($auditoriaItem->tabla_afectada ?? 'sistema'))),
                    'fecha' => substr((string) ($auditoriaItem->fecha_creacion ?? ''), 0, 10),
                ];
            }

            if ($actividades === []) {
                foreach ($this->vacacionesService->listarSolicitudesVacaciones(['limite' => 3]) as $vacacionItem) {
                    $actividades[] = [
                        'icono' => 'palmtree',
                        'titulo' => 'Solicitud de Vacaciones #' . (string) ($vacacionItem->solicitud_vacaciones_id ?? ''),
                        'descripcion' => sprintf(
                            '%s · %d días · %s',
                            (string) ($vacacionItem->nombre_completo ?? 'Trabajador'),
                            (int) ($vacacionItem->dias_solicitado ?? 0),
                            (string) ($vacacionItem->estatus_descripcion ?? 'Registrada')
                        ),
                        'fecha' => (string) ($vacacionItem->fecha_inicio ?? ''),
                    ];
                }

                foreach ($this->empleadosService->listarEmpleados(['limite' => 3, 'orden_por' => 'empleado_id', 'direccion' => 'desc']) as $empleadoItem) {
                    $actividades[] = [
                        'icono' => 'user-check',
                        'titulo' => 'Ficha de Personal · ' . (string) ($empleadoItem->codigo_empleado ?? ''),
                        'descripcion' => sprintf(
                            '%s registrado en %s.',
                            (string) ($empleadoItem->nombre_completo ?? 'Trabajador'),
                            (string) ($empleadoItem->departamento ?? 'Nómina general')
                        ),
                        'fecha' => '',
                    ];
                }
            }
        } catch (Throwable) {
            // Mantiene valores reales en cero si la base de datos no responde
        }

        return [
            'metricas' => $metricas,
            'serie_archivos' => $serieArchivos,
            'usuarios' => $usuarios,
            'actividades' => $actividades,
        ];
    }

    /**
     * @return array{etiquetas: list<string>, valores: list<int>}
     */
    private function construirSerieMensualVacia(): array
    {
        $mesesNombres = [
            1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
            5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
        ];
        $base = new DateTimeImmutable('first day of this month');
        $etiquetas = [];
        $valores = [];

        for ($desplazamiento = 5; $desplazamiento >= 0; $desplazamiento--) {
            $mesFecha = $base->modify("-{$desplazamiento} months");
            $mesNum = (int) $mesFecha->format('n');
            $etiquetas[] = $mesesNombres[$mesNum] . ' ' . $mesFecha->format('Y');
            $valores[] = 0;
        }

        return ['etiquetas' => $etiquetas, 'valores' => $valores];
    }

    /**
     * @return array{etiquetas: list<string>, valores: list<int>}
     */
    private function consultarSerieArchivosReales(): array
    {
        $mesesNombres = [
            1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
            5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
            9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
        ];

        $base = new DateTimeImmutable('first day of this month');
        $inicioRango = $base->modify('-5 months')->format('Y-m-01');

        $conteosPorClave = [];
        $totalesMensuales = DB::table('documentos')
            ->where('fecha_subida', '>=', $inicioRango)
            ->selectRaw("to_char(fecha_subida, 'YYYY-MM') AS periodo_mes, COUNT(*) AS total_registros")
            ->groupByRaw("to_char(fecha_subida, 'YYYY-MM')")
            ->get();

        foreach ($totalesMensuales as $filaMensual) {
            $clave = (string) ($filaMensual->periodo_mes ?? '');
            if ($clave !== '') {
                $conteosPorClave[$clave] = (int) ($filaMensual->total_registros ?? 0);
            }
        }

        $etiquetas = [];
        $valores = [];
        for ($desplazamiento = 5; $desplazamiento >= 0; $desplazamiento--) {
            $mesFecha = $base->modify("-{$desplazamiento} months");
            $clave = $mesFecha->format('Y-m');
            $mesNum = (int) $mesFecha->format('n');
            $etiquetas[] = $mesesNombres[$mesNum] . ' ' . $mesFecha->format('Y');
            $valores[] = (int) ($conteosPorClave[$clave] ?? 0);
        }

        return ['etiquetas' => $etiquetas, 'valores' => $valores];
    }
}

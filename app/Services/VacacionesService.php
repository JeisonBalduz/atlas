<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Personas\EmpleadosModel;
use App\Model\Vacaciones\PeriodoVacacionesModel;
use App\Model\Vacaciones\SolicitudVacacionesModel;
use App\Utils\FechaHelper;
use App\Utils\ValidadorDisponibilidadEmpleado;
use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Query\Builder as QueryBuilder;
use InvalidArgumentException;

/**
 * Servicio para consultas, validaciones INCES y funciones PL/pgSQL de Vacaciones e Interrupciones por Reposo.
 */
final class VacacionesService extends AbstractPrecargaService
{
    public const DIAS_ANUALES_INCES = 30;
    public const DIAS_COLECTIVOS_DEFAULT = 17;
    public const DIAS_SEMANA_SANTA_MIN = 1;
    public const DIAS_SEMANA_SANTA_MAX = 3;
    public const DIAS_SEMANA_SANTA_DEFAULT = 3;
    public const CLAUSULA_VACACIONES_COLECTIVAS = 'Cláusula 29 — Convención Colectiva de Trabajo INCES';

    private UtilidadesService $utilidades;
    private AusenciasRepososService $ausenciasRepososService;
    private ValidadorDisponibilidadEmpleado $validadorDisponibilidad;

    /** @var array<int, list<string>> */
    private array $feriadosPorAnioCache = [];

    public function __construct(
        ?UtilidadesService $utilidades = null,
        ?AusenciasRepososService $ausenciasRepososService = null,
        ?ValidadorDisponibilidadEmpleado $validadorDisponibilidad = null,
    ) {
        $this->utilidades = $utilidades ?? new UtilidadesService();
        $this->ausenciasRepososService = $ausenciasRepososService ?? new AusenciasRepososService();
        $this->validadorDisponibilidad = $validadorDisponibilidad ?? new ValidadorDisponibilidadEmpleado();
    }

    private const FERIADOS_FIJOS_MM_DD = [
        '01-01',
        '03-19',
        '04-19',
        '05-01',
        '06-24',
        '07-05',
        '07-24',
        '10-12',
        '11-20',
        '12-17',
        '12-24',
        '12-25',
        '12-31',
    ];

    /**
     * Indica si una fecha `YYYY-MM-DD` es día hábil laborable según normativa INCES (lunes a viernes no feriado).
     */
    public function esDiaHabilInces(string $fecha): bool
    {
        $fechaObj = DateTimeImmutable::createFromFormat('!Y-m-d', trim($fecha));
        if (!$fechaObj instanceof DateTimeImmutable) {
            return false;
        }

        if ((int) $fechaObj->format('N') > 5) {
            return false;
        }

        $anio = (int) $fechaObj->format('Y');
        $feriados = $this->feriadosIncesPorAnio($anio);

        return !in_array($fechaObj->format('Y-m-d'), $feriados, true);
    }

    /**
     * Calcula la fecha final (último día hábil de disfrute inclusive) y la fecha de reincorporación
     * (siguiente día hábil) a partir de una fecha de inicio hábil y una cantidad de días hábiles >= 1.
     *
     * @return array{fecha_final: string, fecha_reincorporacion: string}
     */
    public function calcularFechaFinYReincorporacion(string $fechaInicio, int $diasHabiles): array
    {
        $cursor = DateTimeImmutable::createFromFormat('!Y-m-d', trim($fechaInicio));
        if (!$cursor instanceof DateTimeImmutable || $diasHabiles < 1 || !$this->esDiaHabilInces($cursor->format('Y-m-d'))) {
            return [
                'fecha_final' => '',
                'fecha_reincorporacion' => '',
            ];
        }

        $contados = 0;
        while ($contados < $diasHabiles) {
            $cursor = $cursor->modify('+1 day');
            if ($this->esDiaHabilInces($cursor->format('Y-m-d'))) {
                $contados++;
            }
        }

        $fechaFinal = $cursor->format('Y-m-d');

        $reincorporacion = $cursor->modify('+1 day');
        while (!$this->esDiaHabilInces($reincorporacion->format('Y-m-d'))) {
            $reincorporacion = $reincorporacion->modify('+1 day');
        }

        return [
            'fecha_final' => $fechaFinal,
            'fecha_reincorporacion' => $reincorporacion->format('Y-m-d'),
        ];
    }

    /**
     * Devuelve los feriados aplicables (desde `dias_feriados` con respaldo offline) para un rango de años.
     *
     * @return array{
     *     fechas: list<string>,
     *     detalle: list<array{fecha: string, tipo: string, descripcion: string}>
     * }
     */
    public function obtenerCatalogoFeriados(int $anioInicio, int $anioFin): array
    {
        $desde = max(1930, min($anioInicio, $anioFin));
        $hasta = min($desde + 5, max($anioInicio, $anioFin));

        $mapaDetalle = [];
        for ($anio = $desde; $anio <= $hasta; $anio++) {
            foreach ($this->feriadosDetalladosPorAnio($anio) as $item) {
                $mapaDetalle[$item['fecha']] = $item;
            }
        }

        ksort($mapaDetalle);
        $fechas = array_keys($mapaDetalle);

        return [
            'fechas' => $fechas,
            'detalle' => array_values($mapaDetalle),
        ];
    }

    /**
     * Calcula los días hábiles INCES (Cláusulas 6, 7 y 29) entre dos fechas `YYYY-MM-DD`.
     */
    public function calcularDiasHabilesInces(string $fechaInicio, string $fechaFinal): int
    {
        $inicio = DateTimeImmutable::createFromFormat('!Y-m-d', trim($fechaInicio));
        $fin = DateTimeImmutable::createFromFormat('!Y-m-d', trim($fechaFinal));

        if (!$inicio instanceof DateTimeImmutable || !$fin instanceof DateTimeImmutable || $fin < $inicio) {
            return 0;
        }

        $feriadosCache = [];
        $habiles = 0;
        $cursor = $inicio;

        while ($cursor <= $fin) {
            $diaSemana = (int) $cursor->format('N'); // 1 (Lun) .. 7 (Dom)
            if ($diaSemana <= 5) {
                $anio = (int) $cursor->format('Y');
                if (!isset($feriadosCache[$anio])) {
                    $feriadosCache[$anio] = $this->feriadosIncesPorAnio($anio);
                }
                if (!in_array($cursor->format('Y-m-d'), $feriadosCache[$anio], true)) {
                    $habiles++;
                }
            }
            $cursor = $cursor->modify('+1 day');
        }

        return $habiles;
    }

    /**
     * Calcula los días hábiles INCES efectivamente disfrutados desde `fechaInicio` hasta `fechaCorte`,
     * siendo consistente con `calcularFechaFinYReincorporacion` (donde `fecha_inicio + N hábiles = fecha_final`).
     */
    public function calcularDiasDisfrutadosPorCorte(string $fechaInicio, string $fechaCorte): int
    {
        $inicio = DateTimeImmutable::createFromFormat('!Y-m-d', trim($fechaInicio));
        $corte = DateTimeImmutable::createFromFormat('!Y-m-d', trim($fechaCorte));

        if (!$inicio instanceof DateTimeImmutable || !$corte instanceof DateTimeImmutable || $corte <= $inicio) {
            return 0;
        }

        return $this->calcularDiasHabilesInces($inicio->modify('+1 day')->format('Y-m-d'), $corte->format('Y-m-d'));
    }

    /**
     * Devuelve el total de días disponibles acumulados en períodos pendientes para un empleado.
     */
    public function obtenerDiasDisponibles(int $empleadoId): int
    {
        if ($empleadoId <= 0) {
            return 0;
        }

        return (int) DB::table('periodo_vacaciones')
            ->where('empleado_id', $empleadoId)
            ->where('estado_vacaciones', PeriodoVacacionesModel::ESTADO_PENDIENTE)
            ->sum('dias_pendientes');
    }

    /**
     * Busca si el trabajador posee vacaciones aprobadas vigentes (`fecha_hoy <= fecha_final`)
     * que bloqueen el registro de una nueva solicitud; excluye las suspendidas (7) o en reposo (6).
     *
     * @return array<string, mixed>|null
     */
    public function obtenerVacacionVigenteBloqueante(int $empleadoId, ?string $fechaReferencia = null): ?array
    {
        return $this->validadorDisponibilidad->obtenerVacacionIndividualActiva($empleadoId, $fechaReferencia);
    }

    /**
     * Evalúa la disponibilidad integral del trabajador (reposo, vacaciones individuales,
     * vacaciones colectivas y permisos solapados) delegando en `ValidadorDisponibilidadEmpleado`.
     *
     * @return array{disponible: bool, motivo: ?string, mensaje: ?string, detalle: ?array<string, mixed>}
     */
    public function validarDisponibilidadEmpleado(
        int $empleadoId,
        string $fechaInicio = '',
        string $fechaFinal = '',
        ?int $excluirSolicitudId = null
    ): array {
        return $this->validadorDisponibilidad->validarDisponibilidadParaVacaciones(
            $empleadoId,
            $fechaInicio,
            $fechaFinal,
            $excluirSolicitudId
        );
    }

    /**
     * Construye el mensaje estándar de bloqueo cuando el trabajador tiene vacaciones en curso.
     *
     * @param array{fecha_final_visual?: string, fecha_final?: string} $vacacionVigente
     */
    public function construirMensajeBloqueoVacacionVigente(array $vacacionVigente): string
    {
        $fechaFinVisual = (string) ($vacacionVigente['fecha_final_visual'] ?? $vacacionVigente['fecha_final'] ?? '');

        return "El trabajador posee vacaciones vigentes en curso hasta el {$fechaFinVisual}. No puede registrar una nueva solicitud hasta culminarlas (salvo suspensión o interrupción por reposo médico).";
    }

    /**
     * Indica si el trabajador se encuentra actualmente de vacaciones aprobadas vigentes
     * (`estatus` 2 o 4 con `fecha_final >= fechaReferencia`), excluyendo Suspendida (7) y Reposo (6).
     */
    public function empleadoEstaDeVacaciones(int $empleadoId, ?string $fechaReferencia = null): bool
    {
        return $this->obtenerVacacionVigenteBloqueante($empleadoId, $fechaReferencia) !== null;
    }

    /**
     * Indica si el trabajador posee vacaciones aprobadas activas (`estatus` 2 o 4)
     * cuyo rango de disfrute se cruza entre las dos fechas indicadas.
     */
    public function empleadoEstaDeVacacionesEntreFechas(
        int $empleadoId,
        string $fechaInicio,
        string $fechaFin,
        ?int $detalleReposoIdExcluir = null
    ): bool {
        return $this->buscarVacacionesActivasSolapadas(
            $empleadoId,
            $fechaInicio,
            $fechaFin,
            $detalleReposoIdExcluir
        ) !== [];
    }

    /**
     * Construye el mensaje de bloqueo al intentar emitir un permiso mientras el trabajador está de vacaciones.
     *
     * @param array{fecha_final_visual?: string, fecha_final?: string} $vacacionVigente
     */
    public function construirMensajeBloqueoPermisoPorVacaciones(array $vacacionVigente): string
    {
        $fechaFinVisual = (string) ($vacacionVigente['fecha_final_visual'] ?? $vacacionVigente['fecha_final'] ?? '');

        return $fechaFinVisual !== ''
            ? "No se puede emitir un permiso porque el trabajador se encuentra de vacaciones hasta el {$fechaFinVisual}."
            : 'No se puede emitir un permiso porque el trabajador se encuentra de vacaciones.';
    }

    /**
     * Resumen real de conteos de solicitudes de vacaciones para las cards de la vista.
     *
     * @return array{pendientes: int, aprobadas: int, suspendidas: int, total: int}
     */
    public function resumenConteos(): array
    {
        try {
            $conteos = DB::table('solicitud_vacaciones')
                ->selectRaw(
                    'COUNT(*) AS total, '
                    . 'COUNT(*) FILTER (WHERE estatus = 1) AS pendientes, '
                    . 'COUNT(*) FILTER (WHERE estatus IN (2, 4)) AS aprobadas, '
                    . 'COUNT(*) FILTER (WHERE estatus IN (6, 7)) AS suspendidas'
                )
                ->first();

            return [
                'pendientes' => (int) ($conteos->pendientes ?? 0),
                'aprobadas' => (int) ($conteos->aprobadas ?? 0),
                'suspendidas' => (int) ($conteos->suspendidas ?? 0),
                'total' => (int) ($conteos->total ?? 0),
            ];
        } catch (\Throwable) {
            return ['pendientes' => 0, 'aprobadas' => 0, 'suspendidas' => 0, 'total' => 0];
        }
    }

    /**
     * Consulta la vista de solo lectura `public.vw_balance_vacaciones`.
     *
     * @return list<object>
     */
    public function listarBalanceVacaciones(?int $empleadoId = null, ?string $estadoVacaciones = null): array
    {
        $query = DB::table('public.vw_balance_vacaciones');
        $this->aplicarFiltros(
            $query,
            [
                'empleado_id' => $empleadoId,
                'estado_vacaciones' => $estadoVacaciones,
            ],
            camposExactos: ['estado_vacaciones'],
            camposEnteros: ['empleado_id'],
        );

        return $query->orderBy('empleado_id', 'asc')->orderBy('periodo', 'asc')->get()->all();
    }

    /**
     * Consulta la vista de solo lectura `public.vw_resumen_vacaciones`.
     *
     * @return list<object>
     */
    public function listarResumenVacaciones(?int $empleadoId = null): array
    {
        $query = DB::table('public.vw_resumen_vacaciones');
        if ($empleadoId !== null) {
            $query->where('empleado_id', $empleadoId);
        }

        return $query->orderBy('empleado_id', 'asc')->get()->all();
    }

    /**
     * Consulta la vista `public.vw_solicitudes_vacaciones` unida a `solicitud_vacaciones` para soportar
     * filtros exactos por rango de fechas y estatus.
     *
     * @param array<string, mixed> $filtros
     * @return list<object>
     */
    public function listarSolicitudesVacaciones(array $filtros = []): array
    {
        $query = DB::table('public.vw_solicitudes_vacaciones as vw')
            ->join('solicitud_vacaciones as slv', 'slv.solicitud_vacaciones_id', '=', 'vw.solicitud_vacaciones_id')
            ->select([
                'vw.solicitud_vacaciones_id',
                'vw.empleado_id',
                'vw.cedula',
                'vw.nombre_completo',
                'vw.dias_solicitado',
                'vw.dias_afectados',
                'vw.fecha_inicio',
                'vw.fecha_final',
                'slv.fecha_final AS fecha_final_iso',
                'vw.estatus_descripcion',
                'slv.estatus',
                'slv.gerencia',
            ]);

        if (!empty($filtros['cedula'])) {
            $terminoCedula = trim((string) $filtros['cedula']);
            $query->where('vw.cedula', 'ILIKE', "%{$terminoCedula}%");
        }
        if (!empty($filtros['nombre_completo'])) {
            $terminoNombre = trim((string) $filtros['nombre_completo']);
            $query->where('vw.nombre_completo', 'ILIKE', "%{$terminoNombre}%");
        }
        if (!empty($filtros['fecha_inicio'])) {
            $query->whereDate('slv.fecha_inicio', '>=', (string) $filtros['fecha_inicio']);
        }
        if (!empty($filtros['fecha_fin'])) {
            $query->whereDate('slv.fecha_final', '<=', (string) $filtros['fecha_fin']);
        }
        if (isset($filtros['estatus']) && $filtros['estatus'] !== '' && $filtros['estatus'] !== 'todos') {
            if (is_numeric($filtros['estatus'])) {
                $query->where('slv.estatus', (int) $filtros['estatus']);
            } else {
                $mapaEstatusTexto = [
                    'Terminada' => SolicitudVacacionesModel::ESTATUS_TERMINADA,
                    'Pendiente' => SolicitudVacacionesModel::ESTATUS_PENDIENTE,
                    'Aprobada por Talento Humano' => SolicitudVacacionesModel::ESTATUS_APROBADA_TH,
                    'Negada por Talento Humano' => SolicitudVacacionesModel::ESTATUS_NEGADA_TH,
                    'Aprobación negada por Talento Humano' => SolicitudVacacionesModel::ESTATUS_NEGADA_TH,
                    'Aprobada por Gerencia' => SolicitudVacacionesModel::ESTATUS_APROBADA_GERENCIA,
                    'Negada por Gerencia' => SolicitudVacacionesModel::ESTATUS_NEGADA_GERENCIA,
                    'Aprobación negada por Gerencia' => SolicitudVacacionesModel::ESTATUS_NEGADA_GERENCIA,
                    'Reposo' => SolicitudVacacionesModel::ESTATUS_REPOSO,
                    'Suspendida' => SolicitudVacacionesModel::ESTATUS_SUSPENDIDA,
                ];
                $valorTexto = trim((string) $filtros['estatus']);
                if (isset($mapaEstatusTexto[$valorTexto])) {
                    $query->where('slv.estatus', $mapaEstatusTexto[$valorTexto]);
                } else {
                    $query->where('vw.estatus_descripcion', $valorTexto);
                }
            }
        } elseif (!empty($filtros['estatus_descripcion']) && $filtros['estatus_descripcion'] !== 'todos') {
            $query->where('vw.estatus_descripcion', (string) $filtros['estatus_descripcion']);
        }

        if (!empty($filtros['solicitud_vacaciones_id'])) {
            $query->where('vw.solicitud_vacaciones_id', (int) $filtros['solicitud_vacaciones_id']);
        }
        if (!empty($filtros['empleado_id'])) {
            $query->where('vw.empleado_id', (int) $filtros['empleado_id']);
        }

        $limite = max(1, min(1000, (int) ($filtros['limite'] ?? 250)));
        $filas = $query
            ->orderByDesc('vw.solicitud_vacaciones_id')
            ->limit($limite)
            ->get()
            ->all();

        $mapaNivel = EmpleadosService::mapaNivelAcademicoPorEmpleados(
            array_map(static fn (object $filaItem): int => (int) ($filaItem->empleado_id ?? 0), $filas)
        );
        foreach ($filas as $registro) {
            $empId = (int) ($registro->empleado_id ?? 0);
            $registro->foto_url = ExploradorArchivosService::resolverFotoPorCedula((string) ($registro->cedula ?? ''));
            $registro->nivel_academico = $mapaNivel[$empId] ?? '';
        }

        return $filas;
    }

    /**
     * Ejecuta `public.fn_obtener_detalle_vacacion(p_solicitud_id)`.
     *
     * @return array<int|string, mixed>
     */
    public function obtenerDetalleVacacion(int $solicitudId): array
    {
        return $this->ejecutarFuncionJson('public.fn_obtener_detalle_vacacion', $solicitudId);
    }

    /**
     * Ejecuta `public.fn_obtener_historial_vacacion(p_solicitud_id)`.
     *
     * @return array<int|string, mixed>
     */
    public function obtenerHistorialVacacion(int $solicitudId): array
    {
        return $this->ejecutarFuncionJson('public.fn_obtener_historial_vacacion', $solicitudId);
    }

    /**
     * Ejecuta `public.fn_obtener_detalle_solicitud_reposo(p_solicitud_id)`.
     *
     * @return array<int|string, mixed>
     */
    public function obtenerDetalleSolicitudReposo(int $solicitudId): array
    {
        return $this->ejecutarFuncionJson('public.fn_obtener_detalle_solicitud_reposo', $solicitudId);
    }

    /**
     * Ejecuta `public.fn_registrar_solicitud_vacaciones(...)` previa validación de rango de fechas
     * y disponibilidad integral del trabajador mediante `ValidadorDisponibilidadEmpleado`.
     *
     * @return array{descripcion: string, disponibles: int, solicitados: int}
     */
    public function registrarSolicitudVacaciones(
        int $empleadoId,
        int $diasSolicitados,
        string $fechaInicio,
        string $fechaFinal,
        bool $gerencia
    ): array {
        $fechasValidas = FechaHelper::validarRango($fechaInicio, $fechaFinal, true);
        $fechaInicioIso = (string) $fechasValidas['fecha_inicio'];
        $fechaFinalIso = (string) $fechasValidas['fecha_fin'];

        $disponibilidad = $this->validadorDisponibilidad->validarDisponibilidadParaVacaciones(
            $empleadoId,
            $fechaInicioIso,
            $fechaFinalIso
        );
        if (!$disponibilidad['disponible']) {
            throw new InvalidArgumentException((string) $disponibilidad['mensaje'], 422);
        }

        $row = DB::connection()->selectOne(
            'SELECT * FROM public.fn_registrar_solicitud_vacaciones(?, ?, ?, ?, ?)',
            [$empleadoId, $diasSolicitados, $fechaInicioIso, $fechaFinalIso, $gerencia]
        );

        return [
            'descripcion' => (string) ($row->descripcion ?? ''),
            'disponibles' => (int) ($row->disponibles ?? 0),
            'solicitados' => (int) ($row->solicitados ?? 0),
        ];
    }

    /**
     * Procesa el cambio de estatus (Aprobar RRHH = 2, Aprobar Gerencia = 4, Suspender = 6, Negar = 3/5)
     * respetando el trigger `tg_procesar_descuento_vacaciones` y reintegrando días al suspender.
     */
    public function procesarCambioEstatus(
        SolicitudVacacionesModel $solicitud,
        int $nuevoEstatus,
        int $diasDisfrutados = 0,
        string $observacionExtra = ''
    ): void {
        $estatusActual = (int) $solicitud->estatus;
        $solicitudId = (int) $solicitud->solicitud_vacaciones_id;
        $empleadoId = (int) $solicitud->empleado_id;
        $diasSolicitados = (int) $solicitud->dias_solicitado;

        if (
            in_array($estatusActual, [
                SolicitudVacacionesModel::ESTATUS_REPOSO,
                SolicitudVacacionesModel::ESTATUS_SUSPENDIDA,
            ], true)
            && in_array($nuevoEstatus, [
                SolicitudVacacionesModel::ESTATUS_APROBADA_TH,
                SolicitudVacacionesModel::ESTATUS_NEGADA_TH,
                SolicitudVacacionesModel::ESTATUS_APROBADA_GERENCIA,
                SolicitudVacacionesModel::ESTATUS_NEGADA_GERENCIA,
            ], true)
        ) {
            throw new InvalidArgumentException(
                'No se puede aprobar ni negar una solicitud de vacaciones que se encuentra en Reposo o Suspendida.',
                422
            );
        }

        if ($nuevoEstatus === SolicitudVacacionesModel::ESTATUS_APROBADA_GERENCIA) {
            if (!(bool) $solicitud->gerencia) {
                throw new InvalidArgumentException(
                    'Esta solicitud no requiere aprobación de Gerencia.',
                    422
                );
            }
            if ($estatusActual !== SolicitudVacacionesModel::ESTATUS_APROBADA_TH) {
                throw new InvalidArgumentException(
                    'La solicitud debe ser aprobada primero por Recursos Humanos antes de aprobarse por Gerencia.',
                    422
                );
            }
        }

        if (
            $nuevoEstatus === SolicitudVacacionesModel::ESTATUS_NEGADA_GERENCIA
            && (bool) $solicitud->gerencia
            && !in_array($estatusActual, [
                SolicitudVacacionesModel::ESTATUS_APROBADA_TH,
                SolicitudVacacionesModel::ESTATUS_APROBADA_GERENCIA,
            ], true)
        ) {
            throw new InvalidArgumentException(
                'La solicitud debe pasar primero por Recursos Humanos antes de ser evaluada por Gerencia.',
                422
            );
        }

        DB::connection()->transaction(function () use (
            $solicitud,
            $estatusActual,
            $nuevoEstatus,
            $solicitudId,
            $empleadoId,
            $diasSolicitados,
            $diasDisfrutados,
            $observacionExtra
        ): void {
            $yaTieneDescuento = DB::table('detalle_vacaciones')
                ->where('solicitud_vacaciones_id', $solicitudId)
                ->exists();

            // Aprobación por RRHH (estatus 2) o por Gerencia (estatus 4)
            if (in_array($nuevoEstatus, [2, 4], true)) {
                if (!$yaTieneDescuento) {
                    $disponibles = $this->obtenerDiasDisponibles($empleadoId);
                    if ($disponibles < $diasSolicitados) {
                        throw new InvalidArgumentException(
                            "Días disponibles insuficientes ({$disponibles} disponibles vs. {$diasSolicitados} solicitados).",
                            422
                        );
                    }
                    // Preservar `gerencia`: si es true, RRHH (2) no descuenta aún y deja el descuento al aprobar Gerencia (4)
                    if ($nuevoEstatus === SolicitudVacacionesModel::ESTATUS_APROBADA_GERENCIA) {
                        $solicitud->gerencia = true;
                    }
                } else {
                    // Ya fue descontada previamente (ej. pasa de Aprobada RRHH a Aprobada Gerencia): evitar doble descuento del trigger
                    if ($nuevoEstatus === 4) {
                        DB::table('solicitud_vacaciones')
                            ->where('solicitud_vacaciones_id', $solicitudId)
                            ->update(['estatus' => 4]);

                        DB::table('historial_vacaciones')->insert([
                            'solicitud_vacaciones_id' => $solicitudId,
                            'estatus_id' => 4,
                            'observacion' => 'Ratificado / Aprobado por la Gerencia Regional',
                        ]);

                        $solicitud->estatus = 4;
                        return;
                    }
                }

                $solicitud->estatus = $nuevoEstatus;
                $solicitud->save();
                return;
            }

            // Suspensión manual (estatus 7) o interrupción por reposo (estatus 6): devolver días no disfrutados a `periodo_vacaciones`
            if (in_array($nuevoEstatus, [
                SolicitudVacacionesModel::ESTATUS_REPOSO,
                SolicitudVacacionesModel::ESTATUS_SUSPENDIDA,
            ], true)) {
                $totalDescontado = (int) DB::table('detalle_vacaciones')
                    ->where('solicitud_vacaciones_id', $solicitudId)
                    ->sum('dia_descontados');

                $consumidos = max(0, min($diasDisfrutados, $totalDescontado));
                $porDevolver = max(0, $totalDescontado - $consumidos);

                if ($porDevolver > 0) {
                    $this->reintegrarDiasADetalles($solicitudId, $porDevolver);
                }

                $solicitud->dias_afectados = $consumidos;
                $solicitud->estatus = $nuevoEstatus;
                $solicitud->save();

                if ($observacionExtra !== '' && $estatusActual !== $nuevoEstatus) {
                    DB::table('historial_vacaciones')->insert([
                        'solicitud_vacaciones_id' => $solicitudId,
                        'estatus_id' => $nuevoEstatus,
                        'observacion' => $observacionExtra,
                    ]);
                }

                return;
            }

            // Negación por Recursos Humanos (3) o Gerencia (5): reintegrar si ya tenía días descontados
            if (in_array($nuevoEstatus, [
                SolicitudVacacionesModel::ESTATUS_NEGADA_TH,
                SolicitudVacacionesModel::ESTATUS_NEGADA_GERENCIA,
            ], true)) {
                $totalDescontado = (int) DB::table('detalle_vacaciones')
                    ->where('solicitud_vacaciones_id', $solicitudId)
                    ->sum('dia_descontados');

                if ($totalDescontado > 0) {
                    $this->reintegrarDiasADetalles($solicitudId, $totalDescontado);
                }

                if ($nuevoEstatus === SolicitudVacacionesModel::ESTATUS_NEGADA_GERENCIA) {
                    $solicitud->gerencia = true;
                }
                $solicitud->dias_afectados = 0;
                $solicitud->estatus = $nuevoEstatus;
                $solicitud->save();
                return;
            }

            $solicitud->estatus = $nuevoEstatus;
            $solicitud->save();
        });
    }

    /**
     * Edita fechas y días hábiles de una solicitud de vacaciones validando disponibilidad y saldo.
     */
    public function actualizarSolicitud(
        SolicitudVacacionesModel $solicitud,
        string $fechaInicio,
        string $fechaFinal,
        int $diasSolicitados,
        bool $gerencia
    ): SolicitudVacacionesModel {
        $fechasValidas = FechaHelper::validarRango($fechaInicio, $fechaFinal, true);
        $fechaInicio = (string) $fechasValidas['fecha_inicio'];
        $fechaFinal = (string) $fechasValidas['fecha_fin'];

        if ($diasSolicitados <= 0) {
            throw new InvalidArgumentException('La solicitud debe contemplar al menos un (1) día hábil.', 422);
        }

        if ((int) $solicitud->estatus === SolicitudVacacionesModel::ESTATUS_TERMINADA) {
            $inicioActual = $solicitud->fecha_inicio?->format('Y-m-d') ?? '';
            $finalActual = $solicitud->fecha_final?->format('Y-m-d') ?? '';
            if (
                $fechaInicio !== $inicioActual
                || $fechaFinal !== $finalActual
                || $diasSolicitados !== (int) $solicitud->dias_solicitado
            ) {
                throw new InvalidArgumentException(
                    'No se pueden modificar las fechas de inicio, fin ni los días de una vacación terminada.',
                    422
                );
            }
        }

        $solicitudId = (int) $solicitud->solicitud_vacaciones_id;
        $empleadoId = (int) $solicitud->empleado_id;

        // Validar disponibilidad integral excluyendo la solicitud que se está editando
        $disponibilidad = $this->validadorDisponibilidad->validarDisponibilidadParaVacaciones(
            $empleadoId,
            $fechaInicio,
            $fechaFinal,
            $solicitudId
        );
        if (!$disponibilidad['disponible']) {
            throw new InvalidArgumentException((string) $disponibilidad['mensaje'], 422);
        }

        DB::connection()->transaction(function () use (
            $solicitud,
            $solicitudId,
            $empleadoId,
            $fechaInicio,
            $fechaFinal,
            $diasSolicitados,
            $gerencia
        ): void {
            $yaDescontados = (int) DB::table('detalle_vacaciones')
                ->where('solicitud_vacaciones_id', $solicitudId)
                ->sum('dia_descontados');

            $disponibles = $this->obtenerDiasDisponibles($empleadoId) + $yaDescontados;
            if ($disponibles < $diasSolicitados) {
                throw new InvalidArgumentException(
                    "El trabajador solo dispone de {$disponibles} días acumulables para ajustar esta solicitud.",
                    422
                );
            }

            // Si ya tenía descuentos previos y cambian los días, devolvemos el diferencial o descontamos el faltante
            if ($yaDescontados > 0 && $yaDescontados !== $diasSolicitados) {
                if ($diasSolicitados < $yaDescontados) {
                    $this->reintegrarDiasADetalles($solicitudId, $yaDescontados - $diasSolicitados);
                } else {
                    $porDescontar = $diasSolicitados - $yaDescontados;
                    $periodos = DB::table('periodo_vacaciones')
                        ->where('empleado_id', $empleadoId)
                        ->where('estado_vacaciones', PeriodoVacacionesModel::ESTADO_PENDIENTE)
                        ->where('dias_pendientes', '>', 0)
                        ->orderBy('periodo', 'asc')
                        ->get();

                    foreach ($periodos as $per) {
                        if ($porDescontar <= 0) {
                            break;
                        }
                        $restar = min($porDescontar, (int) $per->dias_pendientes);
                        $nuevosPend = (int) $per->dias_pendientes - $restar;

                        DB::table('periodo_vacaciones')
                            ->where('periodo_vacaciones_id', (int) $per->periodo_vacaciones_id)
                            ->update([
                                'dias_pendientes' => $nuevosPend,
                                'dias_disfrutados' => ((int) $per->dias_disfrutados) + $restar,
                                'estado_vacaciones' => $nuevosPend === 0
                                    ? PeriodoVacacionesModel::ESTADO_TERMINADO
                                    : PeriodoVacacionesModel::ESTADO_PENDIENTE,
                            ]);

                        DB::table('detalle_vacaciones')->insert([
                            'solicitud_vacaciones_id' => $solicitudId,
                            'periodo_vacaciones_id' => (int) $per->periodo_vacaciones_id,
                            'dia_descontados' => $restar,
                        ]);

                        $porDescontar -= $restar;
                    }
                }
            }

            $estatusSiguiente = (int) $solicitud->estatus;
            if ($estatusSiguiente === 0 && trim($fechaFinal) >= date('Y-m-d')) {
                $estatusSiguiente = $gerencia ? 4 : 2;
            }

            $solicitud->fill([
                'fecha_inicio' => $fechaInicio,
                'fecha_final' => $fechaFinal,
                'dias_solicitado' => $diasSolicitados,
                'dias_afectados' => $diasSolicitados,
                'gerencia' => $gerencia,
                'estatus' => $estatusSiguiente,
            ]);
            $solicitud->save();
        });

        $this->sincronizarVacacionesTerminadas();

        return $solicitud;
    }

    /**
     * Devuelve en orden LIFO una cantidad específica de días descontados hacia `periodo_vacaciones`.
     */
    private function reintegrarDiasADetalles(int $solicitudId, int $diasPorDevolver): void
    {
        if ($diasPorDevolver <= 0) {
            return;
        }

        $detalles = DB::table('detalle_vacaciones')
            ->where('solicitud_vacaciones_id', $solicitudId)
            ->orderByDesc('dt_vacaciones_id')
            ->get();

        $porDevolver = $diasPorDevolver;
        foreach ($detalles as $detalle) {
            if ($porDevolver <= 0) {
                break;
            }
            $descontadoFila = (int) $detalle->dia_descontados;
            $devolverAqui = min($porDevolver, $descontadoFila);
            if ($devolverAqui <= 0) {
                continue;
            }

            $periodoActual = DB::table('periodo_vacaciones')
                ->where('periodo_vacaciones_id', (int) $detalle->periodo_vacaciones_id)
                ->first(['dias_pendientes', 'dias_disfrutados']);

            if ($periodoActual !== null) {
                DB::table('periodo_vacaciones')
                    ->where('periodo_vacaciones_id', (int) $detalle->periodo_vacaciones_id)
                    ->update([
                        'dias_pendientes' => ((int) $periodoActual->dias_pendientes) + $devolverAqui,
                        'dias_disfrutados' => max(0, ((int) $periodoActual->dias_disfrutados) - $devolverAqui),
                        'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_PENDIENTE,
                    ]);
            }

            $restanteFila = $descontadoFila - $devolverAqui;
            if ($restanteFila <= 0) {
                DB::table('detalle_vacaciones')
                    ->where('dt_vacaciones_id', (int) $detalle->dt_vacaciones_id)
                    ->delete();
            } else {
                DB::table('detalle_vacaciones')
                    ->where('dt_vacaciones_id', (int) $detalle->dt_vacaciones_id)
                    ->update(['dia_descontados' => $restanteFila]);
            }

            $porDevolver -= $devolverAqui;
        }
    }

    /**
     * Construye la consulta base de trabajadores en nómina activa, excluyendo jubilados e inactivos.
     */
    private function consultaElegiblesColectivas(): QueryBuilder
    {
        return DB::table('empleados')
            ->leftJoin('estatus', 'estatus.estatus_id', '=', 'empleados.estatus_id')
            ->where('empleados.estatus_actual', 1)
            ->where('empleados.estatus_id', '!=', 6)
            ->whereRaw("LOWER(COALESCE(estatus.estatus, '')) NOT LIKE '%jubilad%'");
    }

    /**
     * Cuenta los trabajadores activos elegibles para vacaciones colectivas (excluye jubilados e inactivos).
     */
    public function contarElegiblesColectivas(): int
    {
        return $this->consultaElegiblesColectivas()->count();
    }

    /**
     * Devuelve los IDs de los empleados elegibles para vacaciones colectivas.
     *
     * @return list<int>
     */
    public function obtenerEmpleadosElegiblesColectivas(): array
    {
        return $this->consultaElegiblesColectivas()
            ->pluck('empleados.empleado_id')
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Devuelve la información contractual, conteo de elegibles y estado anual de vacaciones colectivas.
     *
     * @return array{
     *     anio: int,
     *     clausula: string,
     *     descripcion_clausula: string,
     *     dias_anuales: int,
     *     dias_defecto: int,
     *     total_elegibles: int,
     *     ya_generada_anio: bool,
     *     tiene_precarga_pendiente: bool,
     *     total_precarga_pendiente: int,
     *     dias_precarga_aplicados: int,
     *     dias_precarga_acumulados: int
     * }
     */
    public function resumenColectivasAnio(?int $anio = null): array
    {
        $anioObjetivo = $anio ?? (int) date('Y');

        $yaGeneradaAnio = PeriodoVacacionesModel::query()
            ->where('periodo', $anioObjetivo)
            ->where('es_colectiva', true)
            ->exists();

        $pendientesQuery = PeriodoVacacionesModel::query()
            ->where('estado_vacaciones', PeriodoVacacionesModel::ESTADO_PRECARGA)
            ->where('es_colectiva', true);

        $totalPendientes = (clone $pendientesQuery)->count();
        $ejemploPendiente = $totalPendientes > 0
            ? (clone $pendientesQuery)->first(['dias_disfrutados', 'dias_pendientes'])
            : null;

        return [
            'anio' => $anioObjetivo,
            'clausula' => self::CLAUSULA_VACACIONES_COLECTIVAS,
            'descripcion_clausula' => 'Base anual de 30 días hábiles: se descuentan los días de disfrute colectivo configurados y se acumulan los días restantes para cada trabajador activo.',
            'dias_anuales' => self::DIAS_ANUALES_INCES,
            'dias_defecto' => self::DIAS_COLECTIVOS_DEFAULT,
            'total_elegibles' => $this->contarElegiblesColectivas(),
            'ya_generada_anio' => $yaGeneradaAnio,
            'tiene_precarga_pendiente' => $totalPendientes > 0,
            'total_precarga_pendiente' => $totalPendientes,
            'dias_precarga_aplicados' => $ejemploPendiente !== null ? (int) $ejemploPendiente->dias_disfrutados : self::DIAS_COLECTIVOS_DEFAULT,
            'dias_precarga_acumulados' => $ejemploPendiente !== null ? (int) $ejemploPendiente->dias_pendientes : (self::DIAS_ANUALES_INCES - self::DIAS_COLECTIVOS_DEFAULT),
        ];
    }

    /**
     * Normaliza y valida un rango opcional de fechas ISO (`YYYY-MM-DD`) asegurando `fecha_fin >= fecha_inicio`.
     *
     * @return array{fecha_inicio: ?string, fecha_fin: ?string}
     */
    private function normalizarRangoFechasPeriodo(?string $fechaInicio, ?string $fechaFin): array
    {
        return FechaHelper::validarRango($fechaInicio, $fechaFin);
    }

    /**
     * Genera la precarga masiva de vacaciones colectivas en estado `'Pendiente'` (1 carga permitida por año),
     * guardando opcionalmente las fechas de inicio y fin de la jornada colectiva.
     *
     * @return array{anio: int, insertados: int, dias_colectivos: int, dias_acumulados: int, fecha_inicio: ?string, fecha_fin: ?string}
     */
    public function generarPrecargaColectiva(
        int $diasColectivos = self::DIAS_COLECTIVOS_DEFAULT,
        ?int $anio = null,
        ?string $fechaInicio = null,
        ?string $fechaFin = null
    ): array {
        $anioObjetivo = $anio ?? (int) date('Y');
        if ($diasColectivos < 1 || $diasColectivos > self::DIAS_ANUALES_INCES) {
            throw new InvalidArgumentException('Los días de vacaciones colectivas deben estar entre 1 y 30.', 422);
        }

        $fechas = $this->normalizarRangoFechasPeriodo($fechaInicio, $fechaFin);

        $yaExisteAnio = PeriodoVacacionesModel::query()
            ->where('periodo', $anioObjetivo)
            ->where('es_colectiva', true)
            ->exists();

        if ($yaExisteAnio) {
            throw new InvalidArgumentException(
                "Ya existe una carga de vacaciones colectivas para el año {$anioObjetivo}. Solo se permite una por año.",
                422
            );
        }

        $elegibles = $this->obtenerEmpleadosElegiblesColectivas();
        if ($elegibles === []) {
            throw new InvalidArgumentException('No hay trabajadores elegibles en nómina activa para generar vacaciones colectivas.', 422);
        }

        $diasAcumulados = self::DIAS_ANUALES_INCES - $diasColectivos;

        // Excluir empleados que ya tengan registro para ese período para respetar integridad
        $existentesEnPeriodo = PeriodoVacacionesModel::query()
            ->where('periodo', $anioObjetivo)
            ->whereIn('empleado_id', $elegibles)
            ->pluck('empleado_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $nuevosIds = array_values(array_diff($elegibles, $existentesEnPeriodo));
        if ($nuevosIds === []) {
            throw new InvalidArgumentException("Todos los trabajadores elegibles ya poseen el período {$anioObjetivo} registrado.", 422);
        }

        $filas = array_map(static fn (int $empId): array => [
            'empleado_id' => $empId,
            'periodo' => $anioObjetivo,
            'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_PRECARGA,
            'dias_correspondientes' => self::DIAS_ANUALES_INCES,
            'dias_disfrutados' => $diasColectivos,
            'dias_pendientes' => $diasAcumulados,
            'es_colectiva' => true,
            'fecha_inicio' => $fechas['fecha_inicio'],
            'fecha_fin' => $fechas['fecha_fin'],
        ], $nuevosIds);

        DB::connection()->transaction(static function () use ($filas): void {
            foreach (array_chunk($filas, 500) as $lote) {
                PeriodoVacacionesModel::query()->insert($lote);
            }
        });

        return [
            'anio' => $anioObjetivo,
            'insertados' => count($filas),
            'dias_colectivos' => $diasColectivos,
            'dias_acumulados' => $diasAcumulados,
            'fecha_inicio' => $fechas['fecha_inicio'],
            'fecha_fin' => $fechas['fecha_fin'],
        ];
    }

    /**
     * Lista los trabajadores en precarga de vacaciones colectivas (`estado_vacaciones = 'Pendiente'`).
     *
     * @return list<array<string, mixed>>
     */
    public function listarPrecargaColectiva(?int $anio = null): array
    {
        $query = DB::table('periodo_vacaciones as pv')
            ->join('empleados as e', 'e.empleado_id', '=', 'pv.empleado_id')
            ->join('personas as p', 'p.persona_id', '=', 'e.persona_id')
            ->leftJoin('nivel_academicos as na', 'na.nivel_academico_id', '=', 'e.nivel_academico_id')
            ->where('pv.estado_vacaciones', PeriodoVacacionesModel::ESTADO_PRECARGA)
            ->where('pv.es_colectiva', true)
            ->select([
                'pv.periodo_vacaciones_id',
                'pv.empleado_id',
                'pv.periodo',
                'pv.dias_correspondientes',
                'pv.dias_disfrutados',
                'pv.dias_pendientes',
                'pv.fecha_inicio',
                'pv.fecha_fin',
                'p.nacionalidad',
                'p.cedula',
                'p.primer_nombre',
                'p.segundo_nombre',
                'p.primer_apellido',
                'p.segundo_apellido',
                'na.nivel_academico',
            ])
            ->selectRaw($this->utilidades->expresionSql('p.fecha_nacimiento', 'edad'));

        if ($anio !== null && $anio > 0) {
            $query->where('pv.periodo', $anio);
        }

        $filas = $query
            ->orderBy('p.primer_apellido')
            ->orderBy('p.primer_nombre')
            ->orderBy('pv.periodo_vacaciones_id')
            ->get();

        $salida = [];
        foreach ($filas as $filaObj) {
            /** @var array<string, mixed> $fila */
            $fila = (array) $filaObj;
            $nombre = CatalogosService::formatearNombre(
                (string) ($fila['primer_nombre'] ?? ''),
                (string) ($fila['segundo_nombre'] ?? ''),
                (string) ($fila['primer_apellido'] ?? ''),
                (string) ($fila['segundo_apellido'] ?? '')
            );

            $fechaInicio = !empty($fila['fecha_inicio']) ? substr((string) $fila['fecha_inicio'], 0, 10) : null;
            $fechaFin = !empty($fila['fecha_fin']) ? substr((string) $fila['fecha_fin'], 0, 10) : null;

            $salida[] = [
                'periodo_vacaciones_id' => (int) ($fila['periodo_vacaciones_id'] ?? 0),
                'empleado_id' => (int) ($fila['empleado_id'] ?? 0),
                'periodo' => (int) ($fila['periodo'] ?? date('Y')),
                'nombre_completo' => $nombre,
                'nivel_academico' => (string) ($fila['nivel_academico'] ?? ''),
                'cedula' => CatalogosService::formatearCedula($fila['nacionalidad'] ?? 'V', $fila['cedula'] ?? ''),
                'foto_url' => ExploradorArchivosService::resolverFotoPorCedula((string) ($fila['cedula'] ?? '')),
                'edad' => (string) ($fila['edad'] ?? '—'),
                'dias_correspondientes' => (int) ($fila['dias_correspondientes'] ?? self::DIAS_ANUALES_INCES),
                'dias_disfrutados' => (int) ($fila['dias_disfrutados'] ?? self::DIAS_COLECTIVOS_DEFAULT),
                'dias_pendientes' => (int) ($fila['dias_pendientes'] ?? 0),
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
            ];
        }

        return $salida;
    }

    /**
     * Agrega manualmente un trabajador activo (no jubilado) a la precarga colectiva pendiente.
     */
    public function agregarEmpleadoPrecargaColectiva(
        int $empleadoId,
        ?int $diasColectivos = null,
        ?int $anio = null
    ): PeriodoVacacionesModel {
        if ($empleadoId <= 0) {
            throw new InvalidArgumentException('Selecciona un trabajador válido.', 422);
        }

        $esElegible = $this->consultaElegiblesColectivas()
            ->where('empleados.empleado_id', $empleadoId)
            ->exists();

        if (!$esElegible) {
            throw new InvalidArgumentException('El trabajador debe pertenecer a nómina activa y no estar jubilado.', 422);
        }

        $ejemploPendiente = PeriodoVacacionesModel::query()
            ->where('estado_vacaciones', PeriodoVacacionesModel::ESTADO_PRECARGA)
            ->where('es_colectiva', true)
            ->first(['periodo', 'dias_disfrutados', 'fecha_inicio', 'fecha_fin']);

        $anioObjetivo = $anio ?? ($ejemploPendiente !== null ? (int) $ejemploPendiente->periodo : (int) date('Y'));
        $diasAplicados = $diasColectivos ?? ($ejemploPendiente !== null ? (int) $ejemploPendiente->dias_disfrutados : self::DIAS_COLECTIVOS_DEFAULT);

        if ($diasAplicados < 1 || $diasAplicados > self::DIAS_ANUALES_INCES) {
            throw new InvalidArgumentException('Los días colectivos deben estar entre 1 y 30.', 422);
        }

        $yaExistePeriodo = PeriodoVacacionesModel::query()
            ->where('empleado_id', $empleadoId)
            ->where('periodo', $anioObjetivo)
            ->exists();

        if ($yaExistePeriodo) {
            throw new InvalidArgumentException("El trabajador ya tiene un registro en el período {$anioObjetivo}.", 422);
        }

        /** @var PeriodoVacacionesModel $registro */
        $registro = PeriodoVacacionesModel::query()->create([
            'empleado_id' => $empleadoId,
            'periodo' => $anioObjetivo,
            'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_PRECARGA,
            'dias_correspondientes' => self::DIAS_ANUALES_INCES,
            'dias_disfrutados' => $diasAplicados,
            'dias_pendientes' => self::DIAS_ANUALES_INCES - $diasAplicados,
            'es_colectiva' => true,
            'fecha_inicio' => $ejemploPendiente?->fecha_inicio?->format('Y-m-d'),
            'fecha_fin' => $ejemploPendiente?->fecha_fin?->format('Y-m-d'),
        ]);

        return $registro;
    }

    /**
     * Elimina los trabajadores desmarcados de la precarga colectiva pendiente.
     *
     * @param list<int> $idsExcluidos
     */
    public function actualizarPrecargaColectiva(array $idsExcluidos): int
    {
        $ids = $this->normalizarIdsExcluidos($idsExcluidos);

        return $this->ejecutarEnLotesDe500(
            $ids,
            static fn (array $lote): int => PeriodoVacacionesModel::query()
                ->where('estado_vacaciones', PeriodoVacacionesModel::ESTADO_PRECARGA)
                ->where('es_colectiva', true)
                ->whereIn('periodo_vacaciones_id', $lote)
                ->delete()
        );
    }

    /**
     * Confirma la precarga colectiva: elimina excluidos y pasa los períodos en precarga a `'Pendiente'` (o `'Terminado'` si remanente=0).
     *
     * @param list<int> $idsExcluidos
     */
    public function aprobarPrecargaColectiva(array $idsExcluidos = []): int
    {
        $ids = $this->normalizarIdsExcluidos($idsExcluidos);

        return (int) DB::connection()->transaction(static function () use ($ids): int {
            foreach (array_chunk($ids, 500) as $lote) {
                PeriodoVacacionesModel::query()
                    ->where('estado_vacaciones', PeriodoVacacionesModel::ESTADO_PRECARGA)
                    ->where('es_colectiva', true)
                    ->whereIn('periodo_vacaciones_id', $lote)
                    ->delete();
            }

            $pendientes = PeriodoVacacionesModel::query()
                ->where('estado_vacaciones', PeriodoVacacionesModel::ESTADO_PRECARGA)
                ->where('es_colectiva', true)
                ->where('dias_pendientes', '>', 0)
                ->update(['estado_vacaciones' => PeriodoVacacionesModel::ESTADO_PENDIENTE]);

            $terminados = PeriodoVacacionesModel::query()
                ->where('estado_vacaciones', PeriodoVacacionesModel::ESTADO_PRECARGA)
                ->where('es_colectiva', true)
                ->where('dias_pendientes', '<=', 0)
                ->update(['estado_vacaciones' => PeriodoVacacionesModel::ESTADO_TERMINADO]);

            return $pendientes + $terminados;
        });
    }

    /**
     * Cancela de forma irreversible la precarga colectiva pendiente (permite volver a generar la carga del año).
     */
    public function cancelarPrecargaColectiva(): int
    {
        return (int) DB::connection()->transaction(static fn (): int => PeriodoVacacionesModel::query()
            ->where('estado_vacaciones', PeriodoVacacionesModel::ESTADO_PRECARGA)
            ->where('es_colectiva', true)
            ->delete());
    }

    /**
     * Devuelve el resumen de elegibles, rango permitido (1-3 días) y bloqueo anual de Semana Santa.
     *
     * @return array{
     *     anio: int,
     *     clausula: string,
     *     dias_min: int,
     *     dias_max: int,
     *     dias_defecto: int,
     *     total_elegibles: int,
     *     ya_generada_anio: bool
     * }
     */
    public function resumenSemanaSantaAnio(?int $anio = null): array
    {
        $anioObjetivo = $anio ?? (int) date('Y');
        $yaGeneradaAnio = PeriodoVacacionesModel::query()
            ->where('periodo', $anioObjetivo)
            ->where('es_semana_santa', true)
            ->exists();

        return [
            'anio' => $anioObjetivo,
            'clausula' => self::CLAUSULA_VACACIONES_COLECTIVAS,
            'dias_min' => self::DIAS_SEMANA_SANTA_MIN,
            'dias_max' => self::DIAS_SEMANA_SANTA_MAX,
            'dias_defecto' => self::DIAS_SEMANA_SANTA_DEFAULT,
            'total_elegibles' => $this->contarElegiblesColectivas(),
            'ya_generada_anio' => $yaGeneradaAnio,
        ];
    }

    /**
     * Descuenta los días configurados de Semana Santa (1 a 3 días) con fecha de inicio y fin a todos los trabajadores elegibles.
     * Solo se permite ejecutar una (1) carga de Semana Santa por año.
     *
     * @return array{anio: int, procesados: int, actualizados: int, creados: int, dias_descontados: int, fecha_inicio: ?string, fecha_fin: ?string}
     */
    public function generarSemanaSanta(
        int $dias = self::DIAS_SEMANA_SANTA_DEFAULT,
        ?int $anio = null,
        ?string $fechaInicio = null,
        ?string $fechaFin = null
    ): array {
        $anioObjetivo = $anio ?? (int) date('Y');
        if ($dias < self::DIAS_SEMANA_SANTA_MIN || $dias > self::DIAS_SEMANA_SANTA_MAX) {
            throw new InvalidArgumentException(
                'Los días de Semana Santa deben estar entre 1 y 3 días hábiles.',
                422
            );
        }

        $fechas = $this->normalizarRangoFechasPeriodo($fechaInicio, $fechaFin);

        $yaExisteAnio = PeriodoVacacionesModel::query()
            ->where('periodo', $anioObjetivo)
            ->where('es_semana_santa', true)
            ->exists();

        if ($yaExisteAnio) {
            throw new InvalidArgumentException(
                "Ya existe una carga de Semana Santa para el año {$anioObjetivo}. Solo se permite una por año.",
                409
            );
        }

        $elegibles = $this->obtenerEmpleadosElegiblesColectivas();
        if ($elegibles === []) {
            throw new InvalidArgumentException(
                'No hay trabajadores elegibles en nómina activa para aplicar Semana Santa.',
                422
            );
        }

        return DB::connection()->transaction(function () use ($elegibles, $anioObjetivo, $dias, $fechas): array {
            /** @var array<int, PeriodoVacacionesModel> $mapaPeriodosAnio */
            $mapaPeriodosAnio = [];
            foreach (array_chunk($elegibles, 500) as $loteIds) {
                $registrosLote = PeriodoVacacionesModel::query()
                    ->where('periodo', $anioObjetivo)
                    ->whereIn('empleado_id', $loteIds)
                    ->get();

                foreach ($registrosLote as $periodoModelo) {
                    $mapaPeriodosAnio[(int) $periodoModelo->empleado_id] = $periodoModelo;
                }
            }

            $filasNuevas = [];
            $actualizados = 0;

            foreach ($elegibles as $empleadoId) {
                $periodoAnio = $mapaPeriodosAnio[$empleadoId] ?? null;

                if ($periodoAnio instanceof PeriodoVacacionesModel) {
                    $pendientesActual = max(0, (int) $periodoAnio->dias_pendientes);
                    $descuentoDirecto = min($dias, $pendientesActual);
                    $nuevoPendiente = $pendientesActual - $descuentoDirecto;

                    $periodoAnio->dias_disfrutados = ((int) $periodoAnio->dias_disfrutados) + $descuentoDirecto;
                    $periodoAnio->dias_pendientes = $nuevoPendiente;
                    $periodoAnio->es_semana_santa = true;
                    if ($fechas['fecha_inicio'] !== null && $fechas['fecha_fin'] !== null) {
                        $periodoAnio->fecha_inicio = $fechas['fecha_inicio'];
                        $periodoAnio->fecha_fin = $fechas['fecha_fin'];
                    }
                    if (
                        $nuevoPendiente <= 0
                        && $periodoAnio->estado_vacaciones !== PeriodoVacacionesModel::ESTADO_PRECARGA
                    ) {
                        $periodoAnio->estado_vacaciones = PeriodoVacacionesModel::ESTADO_TERMINADO;
                    }
                    $periodoAnio->save();

                    // Si el período del año actual no tenía saldo suficiente, descontar el faltante en FIFO
                    $restantePorDescontar = $dias - $descuentoDirecto;
                    if ($restantePorDescontar > 0) {
                        $periodosAbiertos = PeriodoVacacionesModel::query()
                            ->where('empleado_id', $empleadoId)
                            ->where('estado_vacaciones', PeriodoVacacionesModel::ESTADO_PENDIENTE)
                            ->where('dias_pendientes', '>', 0)
                            ->orderBy('periodo', 'asc')
                            ->get();

                        foreach ($periodosAbiertos as $periodoAbierto) {
                            if ($restantePorDescontar <= 0) {
                                break;
                            }
                            $descuentoExtra = min($restantePorDescontar, (int) $periodoAbierto->dias_pendientes);
                            $nuevoSaldoExtra = (int) $periodoAbierto->dias_pendientes - $descuentoExtra;
                            $periodoAbierto->dias_pendientes = $nuevoSaldoExtra;
                            $periodoAbierto->dias_disfrutados = ((int) $periodoAbierto->dias_disfrutados) + $descuentoExtra;
                            if ($nuevoSaldoExtra <= 0) {
                                $periodoAbierto->estado_vacaciones = PeriodoVacacionesModel::ESTADO_TERMINADO;
                            }
                            $periodoAbierto->save();
                            $restantePorDescontar -= $descuentoExtra;
                        }
                    }

                    $actualizados++;
                    continue;
                }

                $filasNuevas[] = [
                    'empleado_id' => $empleadoId,
                    'periodo' => $anioObjetivo,
                    'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_PENDIENTE,
                    'dias_correspondientes' => self::DIAS_ANUALES_INCES,
                    'dias_disfrutados' => $dias,
                    'dias_pendientes' => self::DIAS_ANUALES_INCES - $dias,
                    'es_colectiva' => false,
                    'es_semana_santa' => true,
                    'fecha_inicio' => $fechas['fecha_inicio'],
                    'fecha_fin' => $fechas['fecha_fin'],
                ];
            }

            foreach (array_chunk($filasNuevas, 500) as $loteNuevas) {
                PeriodoVacacionesModel::query()->insert($loteNuevas);
            }

            return [
                'anio' => $anioObjetivo,
                'procesados' => count($elegibles),
                'actualizados' => $actualizados,
                'creados' => count($filasNuevas),
                'dias_descontados' => $dias,
                'fecha_inicio' => $fechas['fecha_inicio'],
                'fecha_fin' => $fechas['fecha_fin'],
            ];
        });
    }

    /**
     * Ejecuta `public.fn_registrar_detalle_solicitud_reposo(...)`.
     */
    public function registrarDetalleSolicitudReposo(
        int $solicitudVacacionesId,
        int $detalleReposoId,
        int $diasAfectados
    ): string {
        $row = DB::connection()->selectOne(
            'SELECT public.fn_registrar_detalle_solicitud_reposo(?, ?, ?) AS resultado',
            [$solicitudVacacionesId, $detalleReposoId, $diasAfectados]
        );

        return (string) ($row->resultado ?? '');
    }

    /**
     * Busca las solicitudes de vacaciones aprobadas activas (`estatus` 2 o 4) de un trabajador
     * cuyo rango de disfrute se cruce con el período de un reposo médico.
     *
     * @return list<array{
     *     solicitud_vacaciones_id: int,
     *     estatus: int,
     *     estatus_texto: string,
     *     fecha_inicio: string,
     *     fecha_inicio_visual: string,
     *     fecha_final: string,
     *     fecha_final_visual: string,
     *     dias_solicitado: int,
     *     inicio_cruce_visual: string,
     *     fin_cruce_visual: string
     * }>
     */
    public function buscarVacacionesActivasSolapadas(
        int $empleadoId,
        string $fechaInicioReposo,
        string $fechaFinReposo,
        ?int $detalleReposoIdExcluir = null
    ): array {
        $inicioReposo = trim($fechaInicioReposo);
        $finReposo = trim($fechaFinReposo);

        if ($empleadoId <= 0 || $inicioReposo === '' || $finReposo === '' || $finReposo < $inicioReposo) {
            return [];
        }

        $consultaSolicitudes = DB::table('solicitud_vacaciones')
            ->where('empleado_id', $empleadoId)
            ->whereIn('estatus', [2, 4])
            ->where('fecha_inicio', '<=', $finReposo)
            ->where('fecha_final', '>=', $inicioReposo);

        if ($detalleReposoIdExcluir !== null && $detalleReposoIdExcluir > 0) {
            $consultaSolicitudes->whereNotExists(static function ($subconsulta) use ($detalleReposoIdExcluir): void {
                $subconsulta->select(DB::raw('1'))
                    ->from('detalle_solicitud_reposo')
                    ->whereColumn('detalle_solicitud_reposo.solicitud_vacaciones_id', 'solicitud_vacaciones.solicitud_vacaciones_id')
                    ->where('detalle_solicitud_reposo.dtreposo_id', $detalleReposoIdExcluir);
            });
        }

        $solicitudes = $consultaSolicitudes
            ->orderBy('fecha_inicio', 'asc')
            ->get([
                'solicitud_vacaciones_id',
                'estatus',
                'fecha_inicio',
                'fecha_final',
                'dias_solicitado',
            ]);

        $resultado = [];
        foreach ($solicitudes as $solicitudVacacion) {
            $fechaInicioVac = substr((string) ($solicitudVacacion->fecha_inicio ?? ''), 0, 10);
            $fechaFinalVac = substr((string) ($solicitudVacacion->fecha_final ?? ''), 0, 10);
            if ($fechaInicioVac === '' || $fechaFinalVac === '') {
                continue;
            }

            $estatus = (int) ($solicitudVacacion->estatus ?? 0);
            $inicioCruce = $fechaInicioVac >= $inicioReposo ? $fechaInicioVac : $inicioReposo;
            $finCruce = $fechaFinalVac <= $finReposo ? $fechaFinalVac : $finReposo;

            $resultado[] = [
                'solicitud_vacaciones_id' => (int) ($solicitudVacacion->solicitud_vacaciones_id ?? 0),
                'estatus' => $estatus,
                'estatus_texto' => $estatus === 4 ? 'Aprobada por Gerencia' : 'Aprobada por RRHH',
                'fecha_inicio' => $fechaInicioVac,
                'fecha_inicio_visual' => date('d-m-Y', strtotime($fechaInicioVac)),
                'fecha_final' => $fechaFinalVac,
                'fecha_final_visual' => date('d-m-Y', strtotime($fechaFinalVac)),
                'dias_solicitado' => (int) ($solicitudVacacion->dias_solicitado ?? 0),
                'inicio_cruce_visual' => date('d-m-Y', strtotime($inicioCruce)),
                'fin_cruce_visual' => date('d-m-Y', strtotime($finCruce)),
            ];
        }

        return $resultado;
    }

    /**
     * Ejecuta `public.fn_reintegrar_vacaciones_por_reposo(...)` garantizando idempotencia para evitar
     * devoluciones duplicadas si un mismo detalle de reposo ya fue procesado.
     */
    public function reintegrarVacacionesPorReposo(
        int $empleadoId,
        string $fechaInicioReposo,
        string $fechaFinReposo,
        int $detalleReposoId
    ): string {
        if ($detalleReposoId <= 0) {
            return '';
        }

        // Verificar si aún existen solicitudes aprobadas no vinculadas a este reposo (permite reintegrar en prórrogas)
        $solicitudesPendientes = $this->buscarVacacionesActivasSolapadas(
            $empleadoId,
            $fechaInicioReposo,
            $fechaFinReposo,
            $detalleReposoId
        );
        if ($solicitudesPendientes === []) {
            return 'Este reposo médico ya aplicó previamente el reintegro de vacaciones; no se duplicó la devolución de días.';
        }

        $row = DB::connection()->selectOne(
            'SELECT public.fn_reintegrar_vacaciones_por_reposo(?, ?, ?, ?) AS resultado',
            [$empleadoId, $fechaInicioReposo, $fechaFinReposo, $detalleReposoId]
        );

        return (string) ($row->resultado ?? '');
    }

    /**
     * @return list<string>
     */
    private function feriadosIncesPorAnio(int $anio): array
    {
        if (isset($this->feriadosPorAnioCache[$anio])) {
            return $this->feriadosPorAnioCache[$anio];
        }

        $fechas = array_map(
            static fn (array $item): string => $item['fecha'],
            $this->feriadosDetalladosPorAnio($anio)
        );

        return $this->feriadosPorAnioCache[$anio] = array_values(array_unique($fechas));
    }

    /**
     * Consulta `dias_feriados` para un año específico (recurrentes + fechas específicas),
     * manteniendo cálculo local de respaldo si la tabla aún no existe en entornos de prueba.
     *
     * @return list<array{fecha: string, tipo: string, descripcion: string}>
     */
    private function feriadosDetalladosPorAnio(int $anio): array
    {
        $items = [];
        $tieneMovilesEnTabla = false;

        try {
            $filas = DB::table('dias_feriados')
                ->where('activo', true)
                ->where(static function ($consultaFeriado) use ($anio): void {
                    $consultaFeriado->where('es_recurrente', true)
                        ->orWhere(static function ($subconsulta) use ($anio): void {
                            $subconsulta->where('es_recurrente', false)
                                ->where('fecha', '>=', sprintf('%04d-01-01', $anio))
                                ->where('fecha', '<=', sprintf('%04d-12-31', $anio));
                        });
                })
                ->get(['fecha', 'mes', 'dia', 'tipo', 'descripcion', 'es_recurrente']);

            foreach ($filas as $fila) {
                $esRecurrente = (bool) ($fila->es_recurrente ?? false);
                if ($esRecurrente) {
                    $mes = (int) ($fila->mes ?? 0);
                    $dia = (int) ($fila->dia ?? 0);
                    if ($mes < 1 || $mes > 12 || $dia < 1 || $dia > 31) {
                        continue;
                    }
                    $fechaIso = sprintf('%04d-%02d-%02d', $anio, $mes, $dia);
                } else {
                    $fechaRaw = substr((string) ($fila->fecha ?? ''), 0, 10);
                    if ($fechaRaw === '') {
                        continue;
                    }
                    $fechaIso = $fechaRaw;
                    $tieneMovilesEnTabla = true;
                }

                $items[$fechaIso] = [
                    'fecha' => $fechaIso,
                    'tipo' => (string) ($fila->tipo ?? 'Nacional'),
                    'descripcion' => (string) ($fila->descripcion ?? 'Día feriado'),
                ];
            }
        } catch (\Throwable) {
            $items = [];
        }

        if ($items === []) {
            foreach (self::FERIADOS_FIJOS_MM_DD as $mmdd) {
                $fechaIso = sprintf('%04d-%s', $anio, $mmdd);
                $items[$fechaIso] = [
                    'fecha' => $fechaIso,
                    'tipo' => 'Fijo',
                    'descripcion' => 'Día feriado INCES',
                ];
            }
        }

        if (!$tieneMovilesEnTabla) {
            $pascua = $this->calcularDomingoPascua($anio);
            $moviles = [
                -48 => 'Lunes de Carnaval',
                -47 => 'Martes de Carnaval',
                -3 => 'Jueves Santo',
                -2 => 'Viernes Santo',
            ];
            foreach ($moviles as $offset => $desc) {
                $fechaIso = $pascua->modify("{$offset} days")->format('Y-m-d');
                if (!isset($items[$fechaIso])) {
                    $items[$fechaIso] = [
                        'fecha' => $fechaIso,
                        'tipo' => 'Móvil',
                        'descripcion' => $desc,
                    ];
                }
            }
        }

        ksort($items);

        return array_values($items);
    }

    private function calcularDomingoPascua(int $anio): DateTimeImmutable
    {
        $cicloMeton = $anio % 19;
        $siglo = intdiv($anio, 100);
        $anioSiglo = $anio % 100;
        $bisiestosSiglo = intdiv($siglo, 4);
        $restoSiglo = $siglo % 4;
        $correccionLunar = intdiv($siglo + 8, 25);
        $ajusteEpacta = intdiv($siglo - $correccionLunar + 1, 3);
        $epacta = (19 * $cicloMeton + $siglo - $bisiestosSiglo - $ajusteEpacta + 15) % 30;
        $bisiestosAnio = intdiv($anioSiglo, 4);
        $restoAnio = $anioSiglo % 4;
        $correccionDominical = (32 + 2 * $restoSiglo + 2 * $bisiestosAnio - $epacta - $restoAnio) % 7;
        $ajusteMes = intdiv($cicloMeton + 11 * $epacta + 22 * $correccionDominical, 451);
        $mes = intdiv($epacta + $correccionDominical - 7 * $ajusteMes + 114, 31);
        $dia = (($epacta + $correccionDominical - 7 * $ajusteMes + 114) % 31) + 1;

        return new DateTimeImmutable(sprintf('%04d-%02d-%02d', $anio, $mes, $dia));
    }

    /**
     * Calcula y actualiza de forma inteligente el estatus de las solicitudes de vacaciones según su fecha final
     * y garantiza consistencia en `periodo_vacaciones` (mantiene 'Pendiente' mientras `dias_pendientes > 0`
     * y asigna 'Terminado' cuando `dias_pendientes <= 0`, preservando 'Precarga').
     * Optimización obligatoria: verifica primero con `exists()` antes de emitir `UPDATE`.
     */
    public function sincronizarVacacionesTerminadas(?string $fechaReferencia = null): int
    {
        $hoy = $fechaReferencia !== null && trim($fechaReferencia) !== ''
            ? substr(trim($fechaReferencia), 0, 10)
            : date('Y-m-d');
        $totalActualizados = 0;

        // 1. Solicitudes aprobadas cuya fecha_final ya venció (< hoy) -> estatus 0 ('Terminado')
        $haySolicitudesPorTerminar = SolicitudVacacionesModel::query()
            ->whereIn('estatus', [2, 4])
            ->where('fecha_final', '<', $hoy)
            ->exists();

        if ($haySolicitudesPorTerminar) {
            $totalActualizados += SolicitudVacacionesModel::query()
                ->whereIn('estatus', [2, 4])
                ->where('fecha_final', '<', $hoy)
                ->update(['estatus' => 0]);
        }

        // 2. Solicitudes en estatus 0 cuya fecha_final vuelva a ser >= hoy (ej. por edición) -> reactivar en bloque
        $haySolicitudesReactivables = SolicitudVacacionesModel::query()
            ->where('estatus', 0)
            ->where('fecha_final', '>=', $hoy)
            ->exists();

        if ($haySolicitudesReactivables) {
            $totalActualizados += SolicitudVacacionesModel::query()
                ->where('estatus', 0)
                ->where('fecha_final', '>=', $hoy)
                ->where('gerencia', true)
                ->update(['estatus' => 4]);

            $totalActualizados += SolicitudVacacionesModel::query()
                ->where('estatus', 0)
                ->where('fecha_final', '>=', $hoy)
                ->where(static function ($consulta): void {
                    $consulta->where('gerencia', false)->orWhereNull('gerencia');
                })
                ->update(['estatus' => 2]);
        }

        // 3. Períodos con días pendientes > 0 que hayan quedado marcados como 'Terminado' o legados -> 'Pendiente'
        $consultaPeriodosReabrir = PeriodoVacacionesModel::query()
            ->whereIn('estado_vacaciones', [
                PeriodoVacacionesModel::ESTADO_TERMINADO,
                'Cerrado',
                'Terminadas',
                'Abiertas',
            ])
            ->where('dias_pendientes', '>', 0);

        if ($consultaPeriodosReabrir->exists()) {
            $totalActualizados += $consultaPeriodosReabrir->update([
                'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_PENDIENTE,
            ]);
        }

        // 4. Períodos agotados (dias_pendientes <= 0) marcados como 'Pendiente' o legados -> 'Terminado'
        $consultaPeriodosCerrar = PeriodoVacacionesModel::query()
            ->whereIn('estado_vacaciones', [
                PeriodoVacacionesModel::ESTADO_PENDIENTE,
                'Abiertas',
                'Cerrado',
                'Terminadas',
            ])
            ->where('dias_pendientes', '<=', 0);

        if ($consultaPeriodosCerrar->exists()) {
            $totalActualizados += $consultaPeriodosCerrar->update([
                'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_TERMINADO,
            ]);
        }

        return $totalActualizados;
    }

    /**
     * Consulta los períodos y solicitudes vacacionales agrupados por trabajador (fila padre = Empleado,
     * arreglo hijo `historial` = períodos y solicitudes) con soporte para filtros de vista Detalles.
     *
     * @param array{modalidad?: ?string, cargo_id?: ?int, departamento_id?: ?int, dependencia_id?: ?int} $filtros
     * @return array{
     *     registros: list<array<string, mixed>>,
     *     anios: list<int>,
     *     resumen: array{total_empleados: int, total_periodos: int, total_colectivas: int, total_pendientes: int}
     * }
     */
    public function listarDetallesGenerales(?int $anio = null, array $filtros = []): array
    {
        $query = DB::table('periodo_vacaciones as pv')
            ->join('empleados as emp', 'emp.empleado_id', '=', 'pv.empleado_id')
            ->join('personas as per', 'per.persona_id', '=', 'emp.persona_id')
            ->leftJoin('cargo', 'cargo.cargo_id', '=', 'emp.cargo_id')
            ->leftJoin('departamentos', 'departamentos.departamento_id', '=', 'emp.departamento_id')
            ->leftJoin('dependencias', 'dependencias.dependencia_id', '=', 'emp.dependencia_id')
            ->leftJoin('nivel_academicos as na', 'na.nivel_academico_id', '=', 'emp.nivel_academico_id')
            ->select([
                'pv.periodo_vacaciones_id',
                'pv.empleado_id',
                'pv.periodo',
                'pv.estado_vacaciones',
                'pv.dias_pendientes',
                'pv.dias_disfrutados',
                'pv.dias_correspondientes',
                'pv.es_colectiva',
                'pv.es_semana_santa',
                'pv.fecha_inicio',
                'pv.fecha_fin',
                'emp.codigo_empleado',
                'emp.estatus_actual',
                'emp.cargo_id',
                'emp.departamento_id',
                'emp.dependencia_id',
                'per.nacionalidad',
                'per.cedula',
                'per.primer_nombre',
                'per.segundo_nombre',
                'per.primer_apellido',
                'per.segundo_apellido',
                'cargo.cargo',
                'departamentos.departamento',
                'dependencias.dependencia',
                'na.nivel_academico',
            ]);

        if ($anio !== null && $anio > 0) {
            $query->where('pv.periodo', $anio);
        }

        $modalidad = strtolower(trim((string) ($filtros['modalidad'] ?? '')));
        if ($modalidad === 'colectiva') {
            $query->where('pv.es_colectiva', true);
        } elseif ($modalidad === 'semana_santa') {
            $query->where('pv.es_semana_santa', true);
        } elseif ($modalidad === 'individual') {
            $query->where('pv.es_colectiva', false)->where('pv.es_semana_santa', false);
        }

        foreach (['cargo_id' => 'emp.cargo_id', 'departamento_id' => 'emp.departamento_id', 'dependencia_id' => 'emp.dependencia_id'] as $claveFiltro => $columnaSql) {
            $valorId = isset($filtros[$claveFiltro]) ? (int) $filtros[$claveFiltro] : 0;
            if ($valorId > 0) {
                $query->where($columnaSql, $valorId);
            }
        }

        $filas = $query
            ->orderBy('pv.empleado_id', 'asc')
            ->orderBy('pv.periodo', 'asc')
            ->orderBy('pv.periodo_vacaciones_id', 'asc')
            ->get();

        $empleadoIds = [];
        foreach ($filas as $filaTmp) {
            $empIdTmp = (int) ($filaTmp->empleado_id ?? 0);
            if ($empIdTmp > 0) {
                $empleadoIds[$empIdTmp] = $empIdTmp;
            }
        }

        $hoy = date('Y-m-d');

        // Precargar en lote las solicitudes de los empleados consultados (sin consultas N+1).
        $solicitudesPorEmpleado = [];
        if ($empleadoIds !== []) {
            $filasSol = DB::table('public.vw_solicitudes_vacaciones as vw')
                ->join('solicitud_vacaciones as slv', 'slv.solicitud_vacaciones_id', '=', 'vw.solicitud_vacaciones_id')
                ->whereIn('vw.empleado_id', array_values($empleadoIds))
                ->orderByDesc('slv.fecha_inicio')
                ->orderByDesc('vw.solicitud_vacaciones_id')
                ->get([
                    'vw.solicitud_vacaciones_id',
                    'vw.empleado_id',
                    'vw.fecha_inicio',
                    'vw.fecha_final',
                    'slv.fecha_final AS fecha_final_iso',
                    'vw.dias_solicitado',
                    'vw.dias_afectados',
                    'vw.estatus_descripcion',
                    'slv.estatus',
                    'slv.gerencia',
                ]);

            foreach ($filasSol as $solObj) {
                $empIdSol = (int) ($solObj->empleado_id ?? 0);
                $estatusSol = isset($solObj->estatus) ? (int) $solObj->estatus : 1;
                $estatusDescSol = (string) ($solObj->estatus_descripcion ?? 'Pendiente');
                $gerenciaSol = (bool) ($solObj->gerencia ?? false);
                $fechaFinalIso = substr((string) ($solObj->fecha_final_iso ?? ''), 0, 10);
                $estadosSol = $this->resolverEstatusSolicitudDetalle(
                    $estatusSol,
                    $estatusDescSol,
                    $gerenciaSol,
                    $fechaFinalIso,
                    $hoy
                );

                $solicitudesPorEmpleado[$empIdSol][] = [
                    'solicitud_vacaciones_id' => (int) ($solObj->solicitud_vacaciones_id ?? 0),
                    'fecha_inicio' => (string) ($solObj->fecha_inicio ?? ''),
                    'fecha_final' => (string) ($solObj->fecha_final ?? ''),
                    'dias_solicitado' => (int) ($solObj->dias_solicitado ?? 0),
                    'dias_afectados' => (int) ($solObj->dias_afectados ?? 0),
                    'estatus_descripcion' => $estatusDescSol,
                    'estatus_aprobacion' => $estadosSol['estatus_aprobacion'],
                    'estatus_disfrute' => $estadosSol['estatus_disfrute'],
                    'estatus' => $estatusSol,
                ];
            }
        }

        $grupos = [];
        $aniosMapa = [];
        $totalPeriodos = 0;
        $totalColectivas = 0;
        $totalPendientes = 0;

        foreach ($filas as $filaObj) {
            /** @var array<string, mixed> $fila */
            $fila = (array) $filaObj;
            $empId = (int) ($fila['empleado_id'] ?? 0);
            $periodoAnio = (int) ($fila['periodo'] ?? 0);
            if ($periodoAnio > 0) {
                $aniosMapa[$periodoAnio] = true;
            }
            $esColectiva = (bool) ($fila['es_colectiva'] ?? false);
            $esSemanaSanta = (bool) ($fila['es_semana_santa'] ?? false);
            $estadoTexto = (string) ($fila['estado_vacaciones'] ?? PeriodoVacacionesModel::ESTADO_PENDIENTE);
            $totalPeriodos++;
            if ($esColectiva) {
                $totalColectivas++;
            }
            if ($estadoTexto === PeriodoVacacionesModel::ESTADO_PRECARGA) {
                $totalPendientes++;
            }

            $modalidadEtiqueta = $esColectiva
                ? 'Colectiva'
                : ($esSemanaSanta ? 'Semana Santa' : 'Individual');

            $corresp = (int) ($fila['dias_correspondientes'] ?? 0);
            $disfrutados = (int) ($fila['dias_disfrutados'] ?? 0);
            $pendientes = (int) ($fila['dias_pendientes'] ?? 0);

            if (!isset($grupos[$empId])) {
                $cedulaNum = (string) ($fila['cedula'] ?? '');
                $grupos[$empId] = [
                    'empleado_id' => $empId,
                    'codigo_empleado' => (string) ($fila['codigo_empleado'] ?? ''),
                    'cedula_numero' => $cedulaNum !== '' ? (int) $cedulaNum : null,
                    'cedula' => CatalogosService::formatearCedula($fila['nacionalidad'] ?? 'V', $cedulaNum),
                    'foto_url' => ExploradorArchivosService::resolverFotoPorCedula($cedulaNum),
                    'nombre_completo' => CatalogosService::formatearNombre(
                        (string) ($fila['primer_nombre'] ?? ''),
                        (string) ($fila['segundo_nombre'] ?? ''),
                        (string) ($fila['primer_apellido'] ?? ''),
                        (string) ($fila['segundo_apellido'] ?? '')
                    ),
                    'nivel_academico' => (string) ($fila['nivel_academico'] ?? ''),
                    'cargo_id' => isset($fila['cargo_id']) ? (int) $fila['cargo_id'] : null,
                    'cargo' => (string) ($fila['cargo'] ?? 'Sin asignar'),
                    'departamento_id' => isset($fila['departamento_id']) ? (int) $fila['departamento_id'] : null,
                    'departamento' => (string) ($fila['departamento'] ?? 'Sin asignar'),
                    'dependencia_id' => isset($fila['dependencia_id']) ? (int) $fila['dependencia_id'] : null,
                    'dependencia' => (string) ($fila['dependencia'] ?? 'Sin asignar'),
                    'ultimo_periodo' => $periodoAnio,
                    'total_periodos' => 0,
                    'dias_correspondientes' => 0,
                    'dias_disfrutados' => 0,
                    'dias_pendientes' => 0,
                    'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_TERMINADO,
                    'tiene_pendiente' => false,
                    'tiene_precarga' => false,
                    'historial' => [],
                    'solicitudes' => $solicitudesPorEmpleado[$empId] ?? [],
                ];
            }

            $periodoId = (int) ($fila['periodo_vacaciones_id'] ?? 0);
            $estatusPeriodo = $this->resolverEstatusPeriodo($pendientes, $estadoTexto);

            $grupos[$empId]['total_periodos']++;
            $grupos[$empId]['dias_correspondientes'] += $corresp;
            $grupos[$empId]['dias_disfrutados'] += $disfrutados;
            $grupos[$empId]['dias_pendientes'] += $pendientes;
            if ($periodoAnio > $grupos[$empId]['ultimo_periodo']) {
                $grupos[$empId]['ultimo_periodo'] = $periodoAnio;
            }
            if ($estatusPeriodo === PeriodoVacacionesModel::ESTADO_PENDIENTE) {
                $grupos[$empId]['tiene_pendiente'] = true;
            }
            if ($estatusPeriodo === PeriodoVacacionesModel::ESTADO_PRECARGA) {
                $grupos[$empId]['tiene_precarga'] = true;
            }

            $grupos[$empId]['historial'][] = [
                'periodo_vacaciones_id' => $periodoId,
                'periodo' => $periodoAnio,
                'es_colectiva' => $esColectiva,
                'es_semana_santa' => $esSemanaSanta,
                'modalidad' => $modalidadEtiqueta,
                'estado_vacaciones' => $estatusPeriodo,
                'estatus_disfrute' => $estatusPeriodo,
                'dias_correspondientes' => $corresp,
                'dias_disfrutados' => $disfrutados,
                'dias_pendientes' => $pendientes,
                'fecha_inicio' => !empty($fila['fecha_inicio']) ? substr((string) $fila['fecha_inicio'], 0, 10) : null,
                'fecha_fin' => !empty($fila['fecha_fin']) ? substr((string) $fila['fecha_fin'], 0, 10) : null,
            ];
        }

        $registros = [];
        foreach ($grupos as $grupoEmp) {
            if ($grupoEmp['tiene_pendiente'] || $grupoEmp['dias_pendientes'] > 0) {
                $grupoEmp['estado_vacaciones'] = PeriodoVacacionesModel::ESTADO_PENDIENTE;
            } elseif ($grupoEmp['tiene_precarga']) {
                $grupoEmp['estado_vacaciones'] = PeriodoVacacionesModel::ESTADO_PRECARGA;
            } else {
                $grupoEmp['estado_vacaciones'] = PeriodoVacacionesModel::ESTADO_TERMINADO;
            }
            unset($grupoEmp['tiene_pendiente'], $grupoEmp['tiene_precarga']);
            $registros[] = $grupoEmp;
        }

        $hayFiltros = $anio !== null || $modalidad !== ''
            || (int) ($filtros['cargo_id'] ?? 0) > 0
            || (int) ($filtros['departamento_id'] ?? 0) > 0
            || (int) ($filtros['dependencia_id'] ?? 0) > 0;

        if ($hayFiltros) {
            $aniosDisponibles = DB::table('periodo_vacaciones')
                ->distinct()
                ->orderByDesc('periodo')
                ->pluck('periodo')
                ->map(static fn (mixed $valorAnio): int => (int) $valorAnio)
                ->filter(static fn (int $valorAnio): bool => $valorAnio > 0)
                ->values()
                ->all();
        } else {
            $aniosDisponibles = array_keys($aniosMapa);
            rsort($aniosDisponibles);
        }

        return [
            'registros' => $registros,
            'anios' => $aniosDisponibles,
            'resumen' => [
                'total_empleados' => count($registros),
                'total_periodos' => $totalPeriodos,
                'total_colectivas' => $totalColectivas,
                'total_pendientes' => $totalPendientes,
            ],
        ];
    }

    /**
     * Resuelve el estatus del período vacacional según la regla de base de datos:
     * conserva `'Precarga'` durante la precarga colectiva, mantiene `'Pendiente'` siempre que `dias_pendientes > 0`
     * y asigna `'Terminado'` cuando `dias_pendientes <= 0`.
     */
    private function resolverEstatusPeriodo(int $diasPendientes, string $estadoDb): string
    {
        if ($estadoDb === PeriodoVacacionesModel::ESTADO_PRECARGA) {
            return PeriodoVacacionesModel::ESTADO_PRECARGA;
        }

        if ($diasPendientes > 0) {
            return PeriodoVacacionesModel::ESTADO_PENDIENTE;
        }

        return PeriodoVacacionesModel::ESTADO_TERMINADO;
    }

    /**
     * Separa para Detalles de Vacaciones la etapa de aprobación administrativa (`estatus_aprobacion`)
     * del estado de disfrute temporal por fecha final (`estatus_disfrute`: Pendiente / Terminado).
     *
     * @return array{estatus_aprobacion: string, estatus_disfrute: string}
     */
    public function resolverEstatusSolicitudDetalle(
        int $estatusCodigo,
        string $estatusDesc,
        bool $gerencia,
        string $fechaFinalIso,
        ?string $fechaReferencia = null
    ): array {
        $hoy = $fechaReferencia !== null && trim($fechaReferencia) !== ''
            ? substr(trim($fechaReferencia), 0, 10)
            : date('Y-m-d');

        $estatusAprobacion = $estatusCodigo === 0
            ? ($gerencia ? 'Aprobada por Gerencia' : 'Aprobada por Talento Humano')
            : (trim($estatusDesc) !== '' ? trim($estatusDesc) : 'Pendiente');

        if ($estatusCodigo === 3 || $estatusCodigo === 5) {
            $estatusDisfrute = 'Negada';
        } elseif ($estatusCodigo === 6) {
            $estatusDisfrute = 'Reposo';
        } elseif ($estatusCodigo === 7) {
            $estatusDisfrute = 'Suspendida';
        } elseif ($fechaFinalIso !== '' && $fechaFinalIso < $hoy) {
            $estatusDisfrute = PeriodoVacacionesModel::ESTADO_TERMINADO;
        } else {
            $estatusDisfrute = PeriodoVacacionesModel::ESTADO_PENDIENTE;
        }

        return [
            'estatus_aprobacion' => $estatusAprobacion,
            'estatus_disfrute' => $estatusDisfrute,
        ];
    }

    /**
     * Consulta todo el historial vertical de períodos vacacionales y solicitudes de un trabajador,
     * incluyendo `fecha_inicio` y `fecha_fin` de cada período para el modal de Historial Individual.
     *
     * @return array{
     *     periodos: list<array<string, mixed>>,
     *     solicitudes: list<array<string, mixed>>,
     *     resumen: array{total_anios: int, total_correspondientes: int, total_disfrutados: int, total_pendientes: int, total_solicitudes: int}
     * }
     */
    public function historialIndividualEmpleado(int $empleadoId): array
    {
        $hoy = date('Y-m-d');
        $filas = PeriodoVacacionesModel::query()
            ->where('empleado_id', $empleadoId)
            ->orderBy('periodo', 'asc')
            ->orderBy('periodo_vacaciones_id', 'asc')
            ->get([
                'periodo_vacaciones_id',
                'periodo',
                'estado_vacaciones',
                'dias_pendientes',
                'dias_disfrutados',
                'dias_correspondientes',
                'es_colectiva',
                'es_semana_santa',
                'fecha_inicio',
                'fecha_fin',
            ]);

        $periodos = [];
        $totalCorresp = 0;
        $totalDisf = 0;
        $totalPend = 0;

        foreach ($filas as $periodoModel) {
            $periodoId = (int) $periodoModel->periodo_vacaciones_id;
            $corresp = (int) $periodoModel->dias_correspondientes;
            $disf = (int) $periodoModel->dias_disfrutados;
            $pend = (int) $periodoModel->dias_pendientes;
            $totalCorresp += $corresp;
            $totalDisf += $disf;
            $totalPend += $pend;
            $estadoPeriodoDb = (string) $periodoModel->estado_vacaciones;
            $estatusPeriodo = $this->resolverEstatusPeriodo($pend, $estadoPeriodoDb);

            $periodos[] = [
                'periodo_vacaciones_id' => $periodoId,
                'periodo' => (int) $periodoModel->periodo,
                'estado_vacaciones' => $estatusPeriodo,
                'estatus_disfrute' => $estatusPeriodo,
                'dias_correspondientes' => $corresp,
                'dias_disfrutados' => $disf,
                'dias_pendientes' => $pend,
                'es_colectiva' => (bool) $periodoModel->es_colectiva,
                'es_semana_santa' => (bool) ($periodoModel->es_semana_santa ?? false),
                'fecha_inicio' => $periodoModel->fecha_inicio?->format('Y-m-d'),
                'fecha_fin' => $periodoModel->fecha_fin?->format('Y-m-d'),
            ];
        }

        $solicitudesRows = $this->listarSolicitudesVacaciones([
            'empleado_id' => $empleadoId,
            'limite' => 250,
        ]);
        $solicitudes = array_map(function (object $filaSolicitud) use ($hoy): array {
            $estatusSol = isset($filaSolicitud->estatus) ? (int) $filaSolicitud->estatus : 1;
            $estatusDescSol = (string) ($filaSolicitud->estatus_descripcion ?? 'Pendiente');
            $gerenciaSol = (bool) ($filaSolicitud->gerencia ?? false);
            $fechaFinalIso = substr((string) ($filaSolicitud->fecha_final_iso ?? $filaSolicitud->fecha_final ?? ''), 0, 10);
            $estadosSol = $this->resolverEstatusSolicitudDetalle(
                $estatusSol,
                $estatusDescSol,
                $gerenciaSol,
                $fechaFinalIso,
                $hoy
            );

            return [
                'solicitud_vacaciones_id' => (int) ($filaSolicitud->solicitud_vacaciones_id ?? 0),
                'fecha_inicio' => (string) ($filaSolicitud->fecha_inicio ?? ''),
                'fecha_final' => (string) ($filaSolicitud->fecha_final ?? ''),
                'dias_solicitado' => (int) ($filaSolicitud->dias_solicitado ?? 0),
                'dias_afectados' => (int) ($filaSolicitud->dias_afectados ?? 0),
                'estatus' => $estatusSol,
                'estatus_descripcion' => $estatusDescSol,
                'estatus_aprobacion' => $estadosSol['estatus_aprobacion'],
                'estatus_disfrute' => $estadosSol['estatus_disfrute'],
                'gerencia' => $gerenciaSol,
            ];
        }, $solicitudesRows);

        return [
            'periodos' => $periodos,
            'solicitudes' => $solicitudes,
            'resumen' => [
                'total_anios' => count($periodos),
                'total_correspondientes' => $totalCorresp,
                'total_disfrutados' => $totalDisf,
                'total_pendientes' => $totalPend,
                'total_solicitudes' => count($solicitudes),
            ],
        ];
    }

    /**
     * Valida y calcula el nuevo balance de un período vacacional tras un ajuste manual (sumar o quitar días).
     *
     * Reglas estrictas:
     * - Operación válida: 'sumar' o 'quitar'.
     * - Cantidad de días entera positiva (>= 1).
     * - Motivo obligatorio (mínimo 5 y máximo 500 caracteres).
     * - Al quitar días, nunca se pueden descontar más días de los pendientes/disponibles del período.
     *
     * @return array{
     *     operacion: 'sumar'|'quitar',
     *     dias_correspondientes: int,
     *     dias_disfrutados: int,
     *     dias_pendientes: int,
     *     estado_vacaciones: string,
     *     motivo: string
     * }
     */
    public static function calcularAjusteDiasPeriodo(
        int $diasCorrespondientes,
        int $diasDisfrutados,
        int $diasPendientes,
        string $estadoActual,
        int $anio,
        string $operacion,
        int $dias,
        string $motivo
    ): array {
        $opNormalizada = strtolower(trim($operacion));
        if (!in_array($opNormalizada, ['sumar', 'quitar'], true)) {
            throw new InvalidArgumentException('Debes indicar si deseas sumar o quitar días de vacaciones.');
        }

        if ($dias <= 0) {
            throw new InvalidArgumentException('La cantidad de días debe ser un número entero mayor o igual a 1.');
        }

        $motivoLimpio = trim($motivo);
        if ($motivoLimpio === '' || mb_strlen($motivoLimpio) < 5) {
            throw new InvalidArgumentException('El motivo del ajuste es obligatorio y debe tener al menos 5 caracteres.');
        }
        if (mb_strlen($motivoLimpio) > 500) {
            throw new InvalidArgumentException('El motivo del ajuste no puede superar los 500 caracteres.');
        }

        if ($opNormalizada === 'quitar') {
            if ($diasPendientes <= 0) {
                throw new InvalidArgumentException(
                    "El período {$anio} no tiene días disponibles para quitar."
                );
            }
            if ($dias > $diasPendientes) {
                throw new InvalidArgumentException(
                    "No puedes quitar {$dias} día(s) al año {$anio} porque solo tiene {$diasPendientes} día(s) disponibles."
                );
            }

            $nuevoPendientes = $diasPendientes - $dias;
            $nuevoEstado = ($nuevoPendientes === 0 && $estadoActual !== PeriodoVacacionesModel::ESTADO_PRECARGA)
                ? PeriodoVacacionesModel::ESTADO_TERMINADO
                : $estadoActual;
        } else {
            $maximoSumable = max(0, $diasCorrespondientes - $diasPendientes);
            if ($maximoSumable <= 0) {
                throw new InvalidArgumentException(
                    "El período {$anio} ya alcanzó el máximo de {$diasCorrespondientes} día(s) disponibles."
                );
            }
            if ($dias > $maximoSumable) {
                throw new InvalidArgumentException(
                    "No puedes sumar {$dias} día(s) al año {$anio} porque solo faltan {$maximoSumable} día(s) para alcanzar el máximo de {$diasCorrespondientes} días."
                );
            }

            $nuevoPendientes = $diasPendientes + $dias;
            $nuevoEstado = ($estadoActual === PeriodoVacacionesModel::ESTADO_TERMINADO && $nuevoPendientes > 0)
                ? PeriodoVacacionesModel::ESTADO_PENDIENTE
                : $estadoActual;
        }

        return [
            'operacion' => $opNormalizada,
            'dias_correspondientes' => $diasCorrespondientes,
            'dias_disfrutados' => $diasDisfrutados,
            'dias_pendientes' => $nuevoPendientes,
            'estado_vacaciones' => $nuevoEstado,
            'motivo' => $motivoLimpio,
        ];
    }

    /**
     * Aplica un ajuste manual (sumar o quitar días) a un período vacacional del trabajador
     * y registra el motivo obligatorio en la auditoría del sistema.
     *
     * @return array{
     *     periodo_vacaciones_id: int,
     *     empleado_id: int,
     *     periodo: int,
     *     operacion: string,
     *     dias_ajustados: int,
     *     dias_correspondientes: int,
     *     dias_disfrutados: int,
     *     dias_pendientes: int,
     *     estado_vacaciones: string,
     *     motivo: string
     * }
     */
    public function ajustarDiasPeriodo(
        int $empleadoId,
        int $periodoVacacionesId,
        string $operacion,
        int $dias,
        string $motivo
    ): array {
        if ($empleadoId <= 0 || $periodoVacacionesId <= 0) {
            throw new InvalidArgumentException('Identificador de trabajador o período vacacional inválido.');
        }

        return DB::transaction(function () use ($empleadoId, $periodoVacacionesId, $operacion, $dias, $motivo): array {
            $periodo = PeriodoVacacionesModel::query()
                ->where('periodo_vacaciones_id', $periodoVacacionesId)
                ->where('empleado_id', $empleadoId)
                ->lockForUpdate()
                ->first();

            if ($periodo === null) {
                throw new InvalidArgumentException('El período vacacional seleccionado no pertenece al trabajador o no existe.');
            }

            $anio = (int) $periodo->periodo;
            $calculo = self::calcularAjusteDiasPeriodo(
                (int) $periodo->dias_correspondientes,
                (int) $periodo->dias_disfrutados,
                (int) $periodo->dias_pendientes,
                (string) $periodo->estado_vacaciones,
                $anio,
                $operacion,
                $dias,
                $motivo
            );

            $periodo->dias_pendientes = $calculo['dias_pendientes'];
            $periodo->estado_vacaciones = $calculo['estado_vacaciones'];
            $periodo->save();

            // Enriquecer el registro de auditoría recién generado por el trigger con el motivo obligatorio.
            try {
                $signo = $calculo['operacion'] === 'sumar' ? '+' : '-';
                $descripcionMotivo = sprintf(
                    'Ajuste manual de vacaciones (%s%d días) en período %d. Motivo: %s',
                    $signo,
                    $dias,
                    $anio,
                    $calculo['motivo']
                );

                $ultimaAuditoriaId = DB::table('auditoria')
                    ->where('tabla_afectada', 'periodo_vacaciones')
                    ->where('registro_id', (string) $periodoVacacionesId)
                    ->orderByDesc('auditoria_id')
                    ->value('auditoria_id');

                if ($ultimaAuditoriaId !== null) {
                    DB::table('auditoria')
                        ->where('auditoria_id', (int) $ultimaAuditoriaId)
                        ->update(['descripcion' => $descripcionMotivo]);
                }
            } catch (\Throwable) {
                // No bloquear la transacción si el esquema de auditoría no está disponible en entornos de prueba.
            }

            return [
                'periodo_vacaciones_id' => $periodoVacacionesId,
                'empleado_id' => $empleadoId,
                'periodo' => $anio,
                'operacion' => $calculo['operacion'],
                'dias_ajustados' => $dias,
                'dias_correspondientes' => $calculo['dias_correspondientes'],
                'dias_disfrutados' => $calculo['dias_disfrutados'],
                'dias_pendientes' => $calculo['dias_pendientes'],
                'estado_vacaciones' => $this->resolverEstatusPeriodo($calculo['dias_pendientes'], $calculo['estado_vacaciones']),
                'motivo' => $calculo['motivo'],
            ];
        });
    }
}

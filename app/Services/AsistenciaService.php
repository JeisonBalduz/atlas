<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Asistencia\DetalleAsistenciaModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\PersonasModel;
use App\Utils\FechaHelper;
use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as DB;
use InvalidArgumentException;
use Throwable;

/**
 * Servicio de consulta y registro de Asistencia Diaria (Entrada/Salida) con bloqueo obligatorio por reposo médico.
 */
final class AsistenciaService extends BaseVistaService
{
    private AusenciasRepososService $ausenciasService;

    public function __construct(?AusenciasRepososService $ausenciasService = null)
    {
        $this->ausenciasService = $ausenciasService ?? new AusenciasRepososService();
    }
    /**
     * Consulta la vista de solo lectura `public.vw_asistencia_empleados`.
     *
     * @param array<string, mixed> $filtros
     * @return list<object>
     */
    public function listarAsistencias(array $filtros = []): array
    {
        $query = DB::table('public.vw_asistencia_empleados');
        $this->aplicarFiltros(
            $query,
            $filtros,
            camposTexto: ['cedula', 'nombre_completo', 'departamento'],
            camposExactos: ['turno', 'fecha'],
            camposEnteros: ['empleado_id'],
        );
        $this->aplicarOrdenYLimites($query, $filtros, 'empleado_id');

        return $query->get()->all();
    }

    /**
     * Métricas reales del día consultadas desde PostgreSQL.
     *
     * @return array{presentes_hoy: int, en_jornada_hoy: int, cerradas_hoy: int, en_reposo_hoy: int, nomina_activa: int}
     */
    public function resumenDia(?string $fecha = null): array
    {
        $dia = $fecha !== null && trim($fecha) !== '' ? trim($fecha) : date('Y-m-d');
        $diaSiguiente = self::sumarUnDia($dia);

        try {
            // Consolida métricas del día en un único round-trip SQL con comparaciones SARGables
            $fila = DB::connection()->selectOne(
                "SELECT "
                . "(SELECT COUNT(*) FROM empleados WHERE estatus_actual = 1) AS nomina_activa, "
                . "(SELECT COUNT(DISTINCT empleado_id) FROM ausencia_justificada WHERE tipo_ausencia = 2 AND fecha_inicio < ? AND fecha_fin >= ?) AS en_reposo_hoy, "
                . "da.presentes_hoy, da.en_jornada_hoy, da.cerradas_hoy "
                . "FROM ("
                . "SELECT "
                . "COUNT(DISTINCT empleado_id) AS presentes_hoy, "
                . "COALESCE(SUM(CASE WHEN hora_salida IS NULL THEN 1 ELSE 0 END), 0) AS en_jornada_hoy, "
                . "COALESCE(SUM(CASE WHEN hora_salida IS NOT NULL THEN 1 ELSE 0 END), 0) AS cerradas_hoy "
                . "FROM detalle_asistencia WHERE fecha >= ? AND fecha < ?"
                . ") AS da",
                [$diaSiguiente, $dia, $dia, $diaSiguiente]
            );

            return [
                'presentes_hoy' => (int) ($fila->presentes_hoy ?? 0),
                'en_jornada_hoy' => (int) ($fila->en_jornada_hoy ?? 0),
                'cerradas_hoy' => (int) ($fila->cerradas_hoy ?? 0),
                'en_reposo_hoy' => (int) ($fila->en_reposo_hoy ?? 0),
                'nomina_activa' => (int) ($fila->nomina_activa ?? 0),
            ];
        } catch (Throwable) {
            return [
                'presentes_hoy' => 0,
                'en_jornada_hoy' => 0,
                'cerradas_hoy' => 0,
                'en_reposo_hoy' => 0,
                'nomina_activa' => 0,
            ];
        }
    }

    /**
     * Lista registros reales de `detalle_asistencia` enriquecidos con datos del trabajador para DataTables,
     * con soporte de filtros por fecha exacta, rango de fechas (`fecha_inicio`/`fecha_fin`), departamento y turno.
     *
     * @param array{departamento_id?: ?int, turno?: ?string, fecha_inicio?: ?string, fecha_fin?: ?string} $filtros
     * @return list<array<string, mixed>>
     */
    public function listarRegistrosDetallados(?string $fecha = null, int $limite = 250, array $filtros = []): array
    {
        $query = DB::table('detalle_asistencia')
            ->join('empleados', 'empleados.empleado_id', '=', 'detalle_asistencia.empleado_id')
            ->join('personas', 'personas.persona_id', '=', 'empleados.persona_id')
            ->leftJoin('departamentos', 'departamentos.departamento_id', '=', 'empleados.departamento_id')
            ->leftJoin('cargo', 'cargo.cargo_id', '=', 'empleados.cargo_id')
            ->leftJoin('nivel_academicos', 'nivel_academicos.nivel_academico_id', '=', 'empleados.nivel_academico_id')
            ->select([
                'detalle_asistencia.dtasistencia_id',
                'detalle_asistencia.empleado_id',
                'detalle_asistencia.turno',
                'detalle_asistencia.fecha',
                'detalle_asistencia.hora_entrada',
                'detalle_asistencia.fecha_salida',
                'detalle_asistencia.hora_salida',
                'empleados.codigo_empleado',
                'personas.nacionalidad',
                'personas.cedula',
                'personas.primer_nombre',
                'personas.segundo_nombre',
                'personas.primer_apellido',
                'personas.segundo_apellido',
                'departamentos.departamento',
                'cargo.cargo',
                'nivel_academicos.nivel_academico',
            ])
            ->orderByDesc('detalle_asistencia.dtasistencia_id')
            ->limit(max(1, min($limite, 500)));

        if (!empty($filtros['departamento_id']) && (int) $filtros['departamento_id'] > 0) {
            $query->where('empleados.departamento_id', (int) $filtros['departamento_id']);
        }

        $turnoFiltro = trim((string) ($filtros['turno'] ?? ''));
        if ($turnoFiltro !== '' && strtolower($turnoFiltro) !== 'todos') {
            $query->where('detalle_asistencia.turno', $turnoFiltro);
        }

        if (!empty($filtros['fecha_inicio'])) {
            $query->where('detalle_asistencia.fecha', '>=', trim((string) $filtros['fecha_inicio']));
        }
        if (!empty($filtros['fecha_fin'])) {
            $query->where('detalle_asistencia.fecha', '<', self::sumarUnDia(trim((string) $filtros['fecha_fin'])));
        }

        if ($fecha !== null && trim($fecha) !== '' && empty($filtros['fecha_inicio']) && empty($filtros['fecha_fin'])) {
            $diaExacto = trim($fecha);
            $query->where('detalle_asistencia.fecha', '>=', $diaExacto)
                ->where('detalle_asistencia.fecha', '<', self::sumarUnDia($diaExacto));
        }

        $salida = [];
        foreach ($query->get() as $filaObj) {
            /** @var array<string, mixed> $fila */
            $fila = (array) $filaObj;
            $nombreMostrar = CatalogosService::formatearNombre(
                (string) ($fila['primer_nombre'] ?? ''),
                (string) ($fila['segundo_nombre'] ?? ''),
                (string) ($fila['primer_apellido'] ?? ''),
                (string) ($fila['segundo_apellido'] ?? '')
            );

            $fechaIso = substr((string) ($fila['fecha'] ?? ''), 0, 10);
            $horaEntrada24 = substr((string) ($fila['hora_entrada'] ?? ''), 0, 5);
            $horaEntrada12h = self::formatearHora12h((string) ($fila['hora_entrada'] ?? '')) ?? $horaEntrada24;
            $fechaInicioVisual = FechaHelper::aVisual($fechaIso);
            $fechaInicioVisual = $fechaInicioVisual !== '' ? $fechaInicioVisual : '—';

            $horaSalidaRaw = (string) ($fila['hora_salida'] ?? '');
            $tieneSalida = trim($horaSalidaRaw) !== '';
            $horaSalida24 = $tieneSalida ? substr($horaSalidaRaw, 0, 5) : '';
            $horaSalida12h = $tieneSalida ? self::formatearHora12h($horaSalidaRaw) : null;

            $fechaSalidaIso = $tieneSalida
                ? substr((string) (($fila['fecha_salida'] ?? '') !== '' ? $fila['fecha_salida'] : $fechaIso), 0, 10)
                : null;
            $fechaFinVisual = $fechaSalidaIso !== null ? FechaHelper::aVisual($fechaSalidaIso) : null;

            $salida[] = [
                'dtasistencia_id' => (int) ($fila['dtasistencia_id'] ?? 0),
                'empleado_id' => (int) ($fila['empleado_id'] ?? 0),
                'codigo_empleado' => (string) ($fila['codigo_empleado'] ?? '—'),
                'cedula' => CatalogosService::formatearCedula($fila['nacionalidad'] ?? 'V', $fila['cedula'] ?? ''),
                'foto_url' => ExploradorArchivosService::resolverFotoPorCedula((string) ($fila['cedula'] ?? '')),
                'nombre_completo' => $nombreMostrar,
                'nivel_academico' => (string) ($fila['nivel_academico'] ?? ''),
                'departamento' => (string) ($fila['departamento'] ?? 'Sin asignar'),
                'cargo' => (string) ($fila['cargo'] ?? 'Sin cargo'),
                'turno' => (string) ($fila['turno'] ?? 'Diurno'),
                'fecha' => $fechaIso,
                'fecha_inicio' => $fechaInicioVisual,
                'fecha_salida' => $fechaSalidaIso,
                'fecha_fin' => $fechaFinVisual,
                'hora_entrada' => $horaEntrada24,
                'hora_entrada_12h' => $horaEntrada12h,
                'inicio_completo' => "{$fechaInicioVisual} · {$horaEntrada12h}",
                'hora_salida' => $horaSalida24,
                'hora_salida_12h' => $horaSalida12h,
                'fin_completo' => $horaSalida12h !== null && $fechaFinVisual !== null
                    ? "{$fechaFinVisual} · {$horaSalida12h}"
                    : null,
                'estado_jornada' => $tieneSalida ? 'Completada' : 'En jornada',
            ];
        }

        return $salida;
    }

    /**
     * Consulta la ficha del trabajador, si tiene reposo médico vigente en la fecha y su asistencia abierta/cerrada.
     *
     * @return array<string, mixed>
     */
    public function consultarEstadoEmpleado(int $empleadoId, ?string $fecha = null): array
    {
        $dia = $this->resolverFecha($fecha);

        $empleado = EmpleadosModel::query()
            ->with(['persona', 'cargo', 'departamento'])
            ->find($empleadoId);

        if (!$empleado instanceof EmpleadosModel) {
            throw new InvalidArgumentException('Trabajador no encontrado.', 404);
        }

        $persona = $empleado->getRelationValue('persona');
        if (!$persona instanceof PersonasModel) {
            throw new InvalidArgumentException('Trabajador no encontrado.', 404);
        }

        $cargoRel = $empleado->getRelationValue('cargo');
        $depRel = $empleado->getRelationValue('departamento');

        $reposo = $this->ausenciasService->obtenerReposoActivoEnFecha($empleadoId, $dia);
        $diaSiguiente = self::sumarUnDia($dia);
        $asistenciaDia = DetalleAsistenciaModel::query()
            ->where('empleado_id', $empleadoId)
            ->where('fecha', '>=', $dia)
            ->where('fecha', '<', $diaSiguiente)
            ->orderByDesc('dtasistencia_id')
            ->first();

        $asistenciaHoy = null;
        if ($asistenciaDia instanceof DetalleAsistenciaModel) {
            $fechaIniVis = FechaHelper::aVisual($asistenciaDia->fecha);
            $horaEnt12 = self::formatearHora12h((string) $asistenciaDia->hora_entrada) ?? substr((string) $asistenciaDia->hora_entrada, 0, 5);
            $tieneSalida = $asistenciaDia->hora_salida !== null && trim((string) $asistenciaDia->hora_salida) !== '';
            $horaSal12 = $tieneSalida ? self::formatearHora12h((string) $asistenciaDia->hora_salida) : null;
            $fechaFinRaw = $asistenciaDia->fecha_salida !== null ? substr((string) $asistenciaDia->fecha_salida, 0, 10) : substr((string) $asistenciaDia->fecha, 0, 10);
            $fechaFinVis = $tieneSalida ? FechaHelper::aVisual($fechaFinRaw) : null;

            $asistenciaHoy = [
                'dtasistencia_id' => (int) $asistenciaDia->dtasistencia_id,
                'turno' => (string) $asistenciaDia->turno,
                'fecha_inicio' => $fechaIniVis,
                'hora_entrada' => substr((string) $asistenciaDia->hora_entrada, 0, 5),
                'hora_entrada_12h' => $horaEnt12,
                'inicio_completo' => "{$fechaIniVis} · {$horaEnt12}",
                'fecha_fin' => $fechaFinVis,
                'hora_salida' => $tieneSalida ? substr((string) $asistenciaDia->hora_salida, 0, 5) : null,
                'hora_salida_12h' => $horaSal12,
                'fin_completo' => $horaSal12 !== null && $fechaFinVis !== null ? "{$fechaFinVis} · {$horaSal12}" : null,
            ];
        }

        return [
            'empleado_id' => (int) $empleado->empleado_id,
            'codigo_empleado' => (string) ($empleado->codigo_empleado ?? ''),
            'cedula' => CatalogosService::formatearCedula($persona->nacionalidad, $persona->cedula),
            'nombre_completo' => CatalogosService::nombreCompletoPersona($persona),
            'cargo' => $cargoRel instanceof \App\Model\Catalogos\CargoModel ? (string) $cargoRel->cargo : 'Sin cargo',
            'departamento' => $depRel instanceof \App\Model\Catalogos\DepartamentosModel ? (string) $depRel->departamento : 'Sin departamento',
            'fecha' => $dia,
            'en_reposo' => $reposo !== null,
            'reposo' => $reposo,
            'asistencia_hoy' => $asistenciaHoy,
        ];
    }

    /**
     * Registra la Entrada de un trabajador bloqueando obligatoriamente si tiene un reposo médico activo.
     */
    public function registrarEntrada(
        int $empleadoId,
        string $turno = 'Diurno',
        ?string $fecha = null,
        ?string $hora = null
    ): DetalleAsistenciaModel {
        $dia = $this->resolverFecha($fecha);
        $horaMarca = $this->resolverHora($hora);
        $turnoLimpio = trim($turno) !== '' ? substr(trim($turno), 0, 30) : 'Diurno';

        $empleado = EmpleadosModel::query()->find($empleadoId);
        if (!$empleado instanceof EmpleadosModel) {
            throw new InvalidArgumentException('El trabajador seleccionado no existe.', 404);
        }

        if ((int) $empleado->estatus_actual !== 1) {
            throw new InvalidArgumentException('Solo el personal activo en nómina puede registrar asistencia.', 422);
        }

        // REGLA OBLIGATORIA: Bloquear asistencia si el trabajador tiene un reposo médico activo en la fecha
        $reposoActivo = $this->ausenciasService->obtenerReposoActivoEnFecha($empleadoId, $dia);
        if ($reposoActivo !== null) {
            throw new InvalidArgumentException(
                sprintf(
                    'Registro bloqueado: el trabajador posee un reposo médico vigente (%s) del %s al %s. Debe cumplir su reposo y solo podrá marcar asistencia después del %s.',
                    $reposoActivo['tipo_reposo'],
                    $reposoActivo['fecha_inicio'],
                    $reposoActivo['fecha_fin'],
                    $reposoActivo['fecha_fin']
                ),
                409
            );
        }

        // [VALIDACION_SALIDA_PENDIENTE] Bloquear nueva entrada si existe cualquier jornada previa sin hora de salida
        $abierta = DetalleAsistenciaModel::query()
            ->where('empleado_id', $empleadoId)
            ->whereNull('hora_salida')
            ->orderByDesc('dtasistencia_id')
            ->first();

        if ($abierta instanceof DetalleAsistenciaModel) {
            $fechaAbierta = substr((string) $abierta->fecha, 0, 10);
            $horaAbierta12h = self::formatearHora12h((string) $abierta->hora_entrada) ?? substr((string) $abierta->hora_entrada, 0, 5);
            throw new InvalidArgumentException(
                'El trabajador posee una entrada pendiente de salida del día ' . FechaHelper::aVisual($fechaAbierta) . ' a las ' . $horaAbierta12h . '. Debe marcar salida primero.',
                409
            );
        }

        // [VALIDACION_JORNADA_COMPLETADA_HOY] Bloquear nueva entrada si ya entró y salió el mismo día (fecha = fecha_salida = hoy)
        // Si cerró hoy una salida olvidada de un día anterior (fecha < fecha_salida), sí permite marcar la entrada de hoy.
        $completadaMismoDia = $this->obtenerJornadaCompletadaEnFecha($empleadoId, $dia);
        if ($completadaMismoDia instanceof DetalleAsistenciaModel) {
            throw new InvalidArgumentException(
                'Ya completaste tu jornada laboral del día ' . FechaHelper::aVisual($dia) . '. No puedes registrar otra asistencia hasta mañana.',
                409
            );
        }

        /** @var DetalleAsistenciaModel $creada */
        $creada = DetalleAsistenciaModel::query()->create([
            'empleado_id' => $empleadoId,
            'turno' => $turnoLimpio,
            'fecha' => $dia,
            'hora_entrada' => $horaMarca,
            'fecha_salida' => null,
            'hora_salida' => null,
        ]);

        return $creada;
    }

    /**
     * Registra la Salida de la jornada abierta del trabajador guardando fecha y hora de salida.
     */
    public function registrarSalida(
        int $empleadoId,
        ?string $fecha = null,
        ?string $hora = null
    ): DetalleAsistenciaModel {
        $fechaSalida = $this->resolverFecha($fecha);
        $horaMarca = $this->resolverHora($hora);

        $abierta = DetalleAsistenciaModel::query()
            ->where('empleado_id', $empleadoId)
            ->whereNull('hora_salida')
            ->orderByDesc('dtasistencia_id')
            ->first();

        if (!$abierta instanceof DetalleAsistenciaModel) {
            throw new InvalidArgumentException(
                'El trabajador no tiene una jornada abierta para registrar salida.',
                422
            );
        }

        $this->validarCronologiaSalida($abierta, $fechaSalida, $horaMarca);

        $abierta->fill([
            'fecha_salida' => $fechaSalida,
            'hora_salida' => $horaMarca,
        ]);
        $abierta->save();

        return $abierta;
    }

    /**
     * Finaliza una jornada abierta por su identificador `dtasistencia_id` capturando fecha y hora de salida.
     */
    public function finalizarPorId(int $dtAsistenciaId, ?string $hora = null, ?string $fechaSalida = null): DetalleAsistenciaModel
    {
        $registro = DetalleAsistenciaModel::query()->find($dtAsistenciaId);
        if (!$registro instanceof DetalleAsistenciaModel) {
            throw new InvalidArgumentException('El registro de asistencia seleccionado no existe.', 404);
        }

        if ($registro->hora_salida !== null && trim((string) $registro->hora_salida) !== '') {
            throw new InvalidArgumentException('Esta jornada laboral ya fue finalizada anteriormente.', 409);
        }

        $fechaFin = $this->resolverFecha($fechaSalida);
        $horaMarca = $this->resolverHora($hora);

        $this->validarCronologiaSalida($registro, $fechaFin, $horaMarca);

        $registro->fill([
            'fecha_salida' => $fechaFin,
            'hora_salida' => $horaMarca,
        ]);
        $registro->save();

        return $registro;
    }

    /**
     * [ESTADO_ASISTENCIA_EMPLEADO] Consulta el último registro global de asistencia del empleado
     * para determinar estrictamente si debe marcar ENTRADA o SALIDA.
     *
     * @return array<string, mixed>
     */
    public function obtenerEstadoMarcajePersonal(int $empleadoId): array
    {
        $empleado = EmpleadosModel::query()
            ->with(['persona', 'cargo', 'departamento'])
            ->find($empleadoId);

        if (!$empleado instanceof EmpleadosModel) {
            throw new InvalidArgumentException('Trabajador no encontrado.', 404);
        }

        $persona = $empleado->getRelationValue('persona');
        if (!$persona instanceof PersonasModel) {
            throw new InvalidArgumentException('Datos personales del trabajador no encontrados.', 404);
        }

        $cargoRel = $empleado->getRelationValue('cargo');
        $depRel = $empleado->getRelationValue('departamento');
        $hoy = date('Y-m-d');

        // [REPOSO_MEDICO] Verificar si el trabajador tiene reposo médico vigente hoy
        $reposo = $this->ausenciasService->obtenerReposoActivoEnFecha($empleadoId, $hoy);

        // [ULTIMA_ASISTENCIA] Priorizar cualquier jornada abierta sin salida; si no existe, tomar el último registro por ID
        $abierta = DetalleAsistenciaModel::query()
            ->where('empleado_id', $empleadoId)
            ->whereNull('hora_salida')
            ->orderByDesc('dtasistencia_id')
            ->first();

        $ultimo = $abierta instanceof DetalleAsistenciaModel
            ? $abierta
            : DetalleAsistenciaModel::query()
                ->where('empleado_id', $empleadoId)
                ->orderByDesc('dtasistencia_id')
                ->first();

        $tieneSalidaPendiente = $abierta instanceof DetalleAsistenciaModel;

        // [VALIDACION_JORNADA_COMPLETADA_HOY] Verifica si ya entró y salió hoy mismo (fecha = fecha_salida = hoy)
        $jornadaCompletadaHoy = !$tieneSalidaPendiente
            && $this->obtenerJornadaCompletadaEnFecha($empleadoId, $hoy) instanceof DetalleAsistenciaModel;

        $ultimoRegistro = null;
        if ($ultimo instanceof DetalleAsistenciaModel) {
            $fechaIso = substr((string) $ultimo->fecha, 0, 10);
            $fechaVis = FechaHelper::aVisual($fechaIso);
            $horaEnt12 = self::formatearHora12h((string) $ultimo->hora_entrada) ?? substr((string) $ultimo->hora_entrada, 0, 5);
            $tieneSalida = !$tieneSalidaPendiente;
            $horaSal12 = $tieneSalida
                ? (self::formatearHora12h((string) $ultimo->hora_salida) ?? substr((string) $ultimo->hora_salida, 0, 5))
                : null;
            $fechaSalVis = $tieneSalida
                ? FechaHelper::aVisual($ultimo->fecha_salida !== null ? substr((string) $ultimo->fecha_salida, 0, 10) : $fechaIso)
                : null;

            $ultimoRegistro = [
                'dtasistencia_id' => (int) $ultimo->dtasistencia_id,
                'turno' => (string) $ultimo->turno,
                'fecha_entrada' => $fechaVis,
                'hora_entrada_12h' => $horaEnt12,
                'fecha_salida' => $fechaSalVis,
                'hora_salida_12h' => $horaSal12,
            ];
        }

        return [
            'empleado_id' => (int) $empleado->empleado_id,
            'estatus_actual' => (int) $empleado->estatus_actual,
            'nombre_completo' => CatalogosService::nombreCompletoPersona($persona),
            'cedula' => CatalogosService::formatearCedula($persona->nacionalidad, $persona->cedula),
            'cargo' => $cargoRel instanceof \App\Model\Catalogos\CargoModel ? (string) $cargoRel->cargo : 'Sin cargo',
            'departamento' => $depRel instanceof \App\Model\Catalogos\DepartamentosModel ? (string) $depRel->departamento : 'Sin departamento',
            'tiene_salida_pendiente' => $tieneSalidaPendiente,
            'jornada_completada_hoy' => $jornadaCompletadaHoy,
            'accion_disponible' => $tieneSalidaPendiente ? 'SALIDA' : ($jornadaCompletadaHoy ? 'COMPLETADA' : 'ENTRADA'),
            'en_reposo' => $reposo !== null,
            'reposo' => $reposo,
            'ultimo_registro' => $ultimoRegistro,
        ];
    }

    /**
     * [JORNADA_COMPLETADA_MISMO_DIA] Retorna un registro cerrado donde la entrada y la salida ocurrieron
     * en la misma fecha `$dia` (`fecha = fecha_salida = $dia`). Excluye cierres tardíos de días previos (`fecha < fecha_salida`).
     */
    private function obtenerJornadaCompletadaEnFecha(int $empleadoId, string $dia): ?DetalleAsistenciaModel
    {
        $diaSiguiente = self::sumarUnDia($dia);
        /** @var DetalleAsistenciaModel|null $registro */
        $registro = DetalleAsistenciaModel::query()
            ->where('empleado_id', $empleadoId)
            ->where('fecha', '>=', $dia)
            ->where('fecha', '<', $diaSiguiente)
            ->whereNotNull('hora_salida')
            ->where(static function ($consulta) use ($dia, $diaSiguiente): void {
                $consulta->whereNull('fecha_salida')
                    ->orWhere(static function ($sub) use ($dia, $diaSiguiente): void {
                        $sub->where('fecha_salida', '>=', $dia)
                            ->where('fecha_salida', '<', $diaSiguiente);
                    });
            })
            ->orderByDesc('dtasistencia_id')
            ->first();

        return $registro;
    }

    /**
     * Retorna el día ISO siguiente (`YYYY-MM-DD`) para construir rangos SARGables `[dia, dia+1)`.
     */
    private static function sumarUnDia(string $fechaIso): string
    {
        try {
            return (new DateTimeImmutable(substr($fechaIso, 0, 10)))->modify('+1 day')->format('Y-m-d');
        } catch (Throwable) {
            return $fechaIso;
        }
    }

    /**
     * Convierte una hora en formato 24h (`HH:MM` o `HH:MM:SS`) a formato legible 12 horas (`hh:mm AM/PM`).
     */
    public static function formatearHora12h(?string $hora): ?string
    {
        $limpia = trim((string) ($hora ?? ''));
        if ($limpia === '' || !preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $limpia, $coincidencias)) {
            return null;
        }

        $horas = (int) $coincidencias[1];
        $minutos = (int) $coincidencias[2];
        if ($horas < 0 || $horas > 23 || $minutos < 0 || $minutos > 59) {
            return null;
        }

        $periodo = $horas >= 12 ? 'PM' : 'AM';
        $hora12 = $horas % 12;
        if ($hora12 === 0) {
            $hora12 = 12;
        }

        return sprintf('%02d:%02d %s', $hora12, $minutos, $periodo);
    }

    /**
     * Normaliza la fecha recibida en `YYYY-MM-DD` o devuelve la fecha actual.
     */
    private function resolverFecha(?string $fecha): string
    {
        $limpia = trim((string) ($fecha ?? ''));
        if ($limpia === '') {
            return date('Y-m-d');
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $limpia)) {
            throw new InvalidArgumentException('La fecha indicada debe tener formato YYYY-MM-DD.', 422);
        }

        return $limpia;
    }

    /**
     * Normaliza una hora en formato 24h (`HH:MM[:SS]`) o 12h (`hh:mm AM/PM`) a `HH:MM:SS`.
     */
    private function resolverHora(?string $hora): string
    {
        $limpia = trim((string) ($hora ?? ''));
        if ($limpia === '') {
            return date('H:i:s');
        }

        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?\s*(AM|PM|a\.?\s*m\.?|p\.?\s*m\.?)$/i', $limpia, $coincidencias)) {
            $hora12 = (int) $coincidencias[1];
            $minutos = (int) $coincidencias[2];
            $segundos = isset($coincidencias[3]) && $coincidencias[3] !== '' ? (int) $coincidencias[3] : 0;
            $periodoRaw = strtolower(str_replace(['.', ' '], '', $coincidencias[4]));

            if ($hora12 < 1 || $hora12 > 12 || $minutos < 0 || $minutos > 59 || $segundos < 0 || $segundos > 59) {
                throw new InvalidArgumentException('La hora en formato 12 horas es inválida.', 422);
            }

            $hora24 = $hora12 % 12;
            if ($periodoRaw === 'pm') {
                $hora24 += 12;
            }

            return sprintf('%02d:%02d:%02d', $hora24, $minutos, $segundos);
        }

        if (preg_match('/^(\d{2}):(\d{2})(?::(\d{2}))?$/', $limpia, $coincidencias)) {
            $hora24 = (int) $coincidencias[1];
            $minutos = (int) $coincidencias[2];
            $segundos = isset($coincidencias[3]) && $coincidencias[3] !== '' ? (int) $coincidencias[3] : 0;
            if ($hora24 < 0 || $hora24 > 23 || $minutos < 0 || $minutos > 59 || $segundos < 0 || $segundos > 59) {
                throw new InvalidArgumentException('La hora indicada está fuera de rango.', 422);
            }

            return sprintf('%02d:%02d:%02d', $hora24, $minutos, $segundos);
        }

        throw new InvalidArgumentException('La hora debe tener formato válido HH:MM (24h o 12h AM/PM).', 422);
    }

    /**
     * Verifica que la fecha/hora de salida no sea cronológicamente anterior a la entrada registrada.
     */
    private function validarCronologiaSalida(DetalleAsistenciaModel $registro, string $fechaSalida, string $horaSalida): void
    {
        $fechaEntrada = substr((string) $registro->fecha, 0, 10);
        if ($fechaSalida < $fechaEntrada) {
            throw new InvalidArgumentException(
                'La fecha de salida no puede ser anterior a la fecha de entrada.',
                422
            );
        }

        if ($fechaSalida === $fechaEntrada) {
            $entradaCorto = substr((string) $registro->hora_entrada, 0, 5);
            $salidaCorto = substr($horaSalida, 0, 5);
            if ($salidaCorto < $entradaCorto) {
                $entrada12 = self::formatearHora12h((string) $registro->hora_entrada) ?? $entradaCorto;
                $salida12 = self::formatearHora12h($horaSalida) ?? $salidaCorto;
                throw new InvalidArgumentException(
                    "La hora de salida ({$salida12}) no puede ser anterior a la hora de entrada ({$entrada12}).",
                    422
                );
            }
        }
    }
}

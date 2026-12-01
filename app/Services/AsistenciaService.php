<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Asistencia\DetalleAsistenciaModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\PersonasModel;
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

        try {
            $nominaActiva = (int) DB::table('empleados')->where('estatus_actual', 1)->count();
            $conteosAsistencia = DB::table('detalle_asistencia')
                ->where('fecha', $dia)
                ->selectRaw(
                    'COUNT(DISTINCT empleado_id) AS presentes_hoy, '
                    . 'COUNT(*) FILTER (WHERE hora_salida IS NULL) AS en_jornada_hoy, '
                    . 'COUNT(*) FILTER (WHERE hora_salida IS NOT NULL) AS cerradas_hoy'
                )
                ->first();

            $enReposo = (int) DB::table('ausencia_justificada')
                ->where('tipo_ausencia', 2)
                ->where('fecha_inicio', '<=', $dia)
                ->where('fecha_fin', '>=', $dia)
                ->distinct()
                ->count('empleado_id');

            return [
                'presentes_hoy' => (int) ($conteosAsistencia->presentes_hoy ?? 0),
                'en_jornada_hoy' => (int) ($conteosAsistencia->en_jornada_hoy ?? 0),
                'cerradas_hoy' => (int) ($conteosAsistencia->cerradas_hoy ?? 0),
                'en_reposo_hoy' => $enReposo,
                'nomina_activa' => $nominaActiva,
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
     * Lista registros reales de `detalle_asistencia` enriquecidos con datos del trabajador para DataTables.
     *
     * @return list<array<string, mixed>>
     */
    public function listarRegistrosDetallados(?string $fecha = null, int $limite = 250): array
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
            ->orderByDesc('detalle_asistencia.fecha')
            ->orderByDesc('detalle_asistencia.dtasistencia_id')
            ->limit(max(1, min($limite, 500)));

        if ($fecha !== null && trim($fecha) !== '') {
            $query->where('detalle_asistencia.fecha', trim($fecha));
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

            $horaEntrada = substr((string) ($fila['hora_entrada'] ?? ''), 0, 5);
            $horaSalida = !empty($fila['hora_salida']) ? substr((string) $fila['hora_salida'], 0, 5) : '';

            $salida[] = [
                'dtasistencia_id' => (int) ($fila['dtasistencia_id'] ?? 0),
                'empleado_id' => (int) ($fila['empleado_id'] ?? 0),
                'codigo_empleado' => (string) ($fila['codigo_empleado'] ?? '—'),
                'cedula' => strtoupper((string) ($fila['nacionalidad'] ?? 'V')) . '-' . (string) ($fila['cedula'] ?? ''),
                'foto_url' => ExploradorArchivosService::resolverFotoPorCedula((string) ($fila['cedula'] ?? '')),
                'nombre_completo' => $nombreMostrar,
                'nivel_academico' => (string) ($fila['nivel_academico'] ?? ''),
                'departamento' => (string) ($fila['departamento'] ?? 'Sin asignar'),
                'cargo' => (string) ($fila['cargo'] ?? 'Sin cargo'),
                'turno' => (string) ($fila['turno'] ?? 'Diurno'),
                'fecha' => substr((string) ($fila['fecha'] ?? ''), 0, 10),
                'hora_entrada' => $horaEntrada,
                'hora_salida' => $horaSalida,
                'estado_jornada' => $horaSalida !== '' ? 'Completada' : 'En jornada',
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
        $dia = $fecha !== null && trim($fecha) !== '' ? trim($fecha) : date('Y-m-d');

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

        $reposo = $this->buscarReposoActivo($empleadoId, $dia);
        $asistenciaDia = DetalleAsistenciaModel::query()
            ->where('empleado_id', $empleadoId)
            ->where('fecha', $dia)
            ->orderByDesc('dtasistencia_id')
            ->first();

        return [
            'empleado_id' => (int) $empleado->empleado_id,
            'codigo_empleado' => (string) ($empleado->codigo_empleado ?? ''),
            'cedula' => strtoupper((string) $persona->nacionalidad) . '-' . (string) $persona->cedula,
            'nombre_completo' => CatalogosService::nombreCompletoPersona($persona),
            'cargo' => $cargoRel instanceof \App\Model\Catalogos\CargoModel ? (string) $cargoRel->cargo : 'Sin cargo',
            'departamento' => $depRel instanceof \App\Model\Catalogos\DepartamentosModel ? (string) $depRel->departamento : 'Sin departamento',
            'fecha' => $dia,
            'en_reposo' => $reposo !== null,
            'reposo' => $reposo,
            'asistencia_hoy' => $asistenciaDia instanceof DetalleAsistenciaModel ? [
                'dtasistencia_id' => (int) $asistenciaDia->dtasistencia_id,
                'turno' => (string) $asistenciaDia->turno,
                'hora_entrada' => substr((string) $asistenciaDia->hora_entrada, 0, 5),
                'hora_salida' => $asistenciaDia->hora_salida !== null && $asistenciaDia->hora_salida !== ''
                    ? substr((string) $asistenciaDia->hora_salida, 0, 5)
                    : null,
            ] : null,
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
        $dia = $fecha !== null && trim($fecha) !== '' ? trim($fecha) : date('Y-m-d');
        $horaMarca = $hora !== null && trim($hora) !== '' ? trim($hora) : date('H:i:s');
        $turnoLimpio = trim($turno) !== '' ? substr(trim($turno), 0, 30) : 'Diurno';

        $empleado = EmpleadosModel::query()->find($empleadoId);
        if (!$empleado instanceof EmpleadosModel) {
            throw new InvalidArgumentException('El trabajador seleccionado no existe.', 404);
        }

        if ((int) $empleado->estatus_actual !== 1) {
            throw new InvalidArgumentException('Solo el personal activo en nómina puede registrar asistencia.', 422);
        }

        // REGLA OBLIGATORIA: Bloquear asistencia si el trabajador tiene un reposo médico activo en la fecha
        $reposoActivo = $this->buscarReposoActivo($empleadoId, $dia);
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

        $abierta = DetalleAsistenciaModel::query()
            ->where('empleado_id', $empleadoId)
            ->where('fecha', $dia)
            ->whereNull('hora_salida')
            ->first();

        if ($abierta instanceof DetalleAsistenciaModel) {
            throw new InvalidArgumentException(
                'El trabajador ya posee una entrada abierta el día ' . $dia . ' a las ' . substr((string) $abierta->hora_entrada, 0, 5) . '.',
                409
            );
        }

        /** @var DetalleAsistenciaModel $creada */
        $creada = DetalleAsistenciaModel::query()->create([
            'empleado_id' => $empleadoId,
            'turno' => $turnoLimpio,
            'fecha' => $dia,
            'hora_entrada' => $horaMarca,
            'hora_salida' => null,
        ]);

        return $creada;
    }

    /**
     * Registra la Salida de la jornada abierta del trabajador en la fecha indicada.
     */
    public function registrarSalida(
        int $empleadoId,
        ?string $fecha = null,
        ?string $hora = null
    ): DetalleAsistenciaModel {
        $dia = $fecha !== null && trim($fecha) !== '' ? trim($fecha) : date('Y-m-d');
        $horaMarca = $hora !== null && trim($hora) !== '' ? trim($hora) : date('H:i:s');

        $abierta = DetalleAsistenciaModel::query()
            ->where('empleado_id', $empleadoId)
            ->where('fecha', $dia)
            ->whereNull('hora_salida')
            ->orderByDesc('dtasistencia_id')
            ->first();

        if (!$abierta instanceof DetalleAsistenciaModel) {
            throw new InvalidArgumentException(
                'El trabajador no tiene una entrada abierta en la fecha ' . $dia . ' para registrar salida.',
                422
            );
        }

        $entradaCorto = substr((string) $abierta->hora_entrada, 0, 5);
        $salidaCorto = substr($horaMarca, 0, 5);
        if ($salidaCorto < $entradaCorto) {
            throw new InvalidArgumentException(
                "La hora de salida ({$salidaCorto}) no puede ser anterior a la hora de entrada ({$entradaCorto}).",
                422
            );
        }

        $abierta->fill(['hora_salida' => $horaMarca]);
        $abierta->save();

        return $abierta;
    }

    /**
     * Finaliza una jornada abierta por su identificador `dtasistencia_id` capturando la hora de salida.
     */
    public function finalizarPorId(int $dtAsistenciaId, ?string $hora = null): DetalleAsistenciaModel
    {
        $registro = DetalleAsistenciaModel::query()->find($dtAsistenciaId);
        if (!$registro instanceof DetalleAsistenciaModel) {
            throw new InvalidArgumentException('El registro de asistencia seleccionado no existe.', 404);
        }

        if ($registro->hora_salida !== null && trim((string) $registro->hora_salida) !== '') {
            throw new InvalidArgumentException('Esta jornada laboral ya fue finalizada anteriormente.', 409);
        }

        $horaMarca = $hora !== null && trim($hora) !== '' ? trim($hora) : date('H:i:s');
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $horaMarca)) {
            throw new InvalidArgumentException('La hora de salida debe tener formato válido HH:MM o HH:MM:SS.', 422);
        }

        if (strlen($horaMarca) === 5) {
            $horaMarca .= ':00';
        }

        $fechaRegistro = substr((string) $registro->fecha, 0, 10);
        if ($fechaRegistro === date('Y-m-d')) {
            $entradaCorto = substr((string) $registro->hora_entrada, 0, 5);
            $salidaCorto = substr($horaMarca, 0, 5);
            if ($salidaCorto < $entradaCorto) {
                throw new InvalidArgumentException(
                    "La hora de salida ({$salidaCorto}) no puede ser anterior a la hora de entrada ({$entradaCorto}).",
                    422
                );
            }
        }

        $registro->fill(['hora_salida' => $horaMarca]);
        $registro->save();

        return $registro;
    }

    /**
     * @return array{activo: bool, ausencia_id: int, fecha_inicio: string, fecha_fin: string, tipo_reposo: string}|null
     */
    private function buscarReposoActivo(int $empleadoId, string $fecha): ?array
    {
        return $this->ausenciasService->obtenerReposoActivoEnFecha($empleadoId, $fecha);
    }
}

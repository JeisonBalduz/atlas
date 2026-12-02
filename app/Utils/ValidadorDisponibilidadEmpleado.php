<?php

declare(strict_types=1);

namespace App\Utils;

use App\Model\Vacaciones\PeriodoVacacionesModel;
use App\Model\Vacaciones\SolicitudVacacionesModel;
use Illuminate\Database\Capsule\Manager as DB;

/**
 * Validador modular de disponibilidad laboral del empleado para solicitudes de vacaciones y ausencias.
 */
final class ValidadorDisponibilidadEmpleado
{
    /**
     * Verifica si el empleado tiene un reposo médico activo en la fecha dada o solapado con un rango.
     *
     * @return array{
     *     activo: bool,
     *     ausencia_id: int,
     *     fecha_inicio: string,
     *     fecha_fin: string,
     *     fecha_fin_visual: string,
     *     tipo_reposo: string
     * }|null
     */
    public function obtenerReposoActivo(
        int $empleadoId,
        ?string $fechaReferencia = null,
        ?string $fechaInicioRango = null,
        ?string $fechaFinRango = null
    ): ?array {
        if ($empleadoId <= 0) {
            return null;
        }

        $fechaCorte = FechaHelper::aIso($fechaReferencia);
        if ($fechaCorte === '') {
            $fechaCorte = date('Y-m-d');
        }

        $inicioRango = FechaHelper::aIso($fechaInicioRango);
        $finRango = FechaHelper::aIso($fechaFinRango);
        $tieneRango = $inicioRango !== '' && $finRango !== '';

        $filaReposo = DB::table('ausencia_justificada')
            ->leftJoin('detalle_reposo', 'detalle_reposo.ausencia_id', '=', 'ausencia_justificada.ausencia_id')
            ->leftJoin('tipo_reposos', 'tipo_reposos.tpreposo_id', '=', 'detalle_reposo.tpreposo_id')
            ->where('ausencia_justificada.empleado_id', $empleadoId)
            ->where('ausencia_justificada.tipo_ausencia', 2)
            ->where(static function ($consultaReposo) use ($fechaCorte, $tieneRango, $inicioRango, $finRango): void {
                $consultaReposo->where(static function ($reposoVigente) use ($fechaCorte): void {
                    $reposoVigente->where('ausencia_justificada.fecha_inicio', '<=', $fechaCorte)
                        ->where('ausencia_justificada.fecha_fin', '>=', $fechaCorte);
                });

                if ($tieneRango) {
                    $consultaReposo->orWhere(static function ($reposoSolapado) use ($inicioRango, $finRango): void {
                        $reposoSolapado->where('ausencia_justificada.fecha_inicio', '<=', $finRango)
                            ->where('ausencia_justificada.fecha_fin', '>=', $inicioRango);
                    });
                }
            })
            ->orderByDesc('ausencia_justificada.fecha_fin')
            ->first([
                'ausencia_justificada.ausencia_id',
                'ausencia_justificada.fecha_inicio',
                'ausencia_justificada.fecha_fin',
                'tipo_reposos.reposo',
            ]);

        if ($filaReposo === null) {
            return null;
        }

        $fechaFinIso = FechaHelper::aIso($filaReposo->fecha_fin);

        return [
            'activo' => true,
            'ausencia_id' => (int) $filaReposo->ausencia_id,
            'fecha_inicio' => FechaHelper::aIso($filaReposo->fecha_inicio),
            'fecha_fin' => $fechaFinIso,
            'fecha_fin_visual' => FechaHelper::aVisual($fechaFinIso),
            'tipo_reposo' => (string) ($filaReposo->reposo ?? 'Reposo médico'),
        ];
    }

    /**
     * Verifica si el empleado posee vacaciones individuales aprobadas en curso o solapadas con el rango,
     * excluyendo las interrumpidas por reposo (6) o suspendidas (7).
     *
     * @return array{
     *     solicitud_vacaciones_id: int,
     *     estatus: int,
     *     estatus_texto: string,
     *     fecha_inicio: string,
     *     fecha_inicio_visual: string,
     *     fecha_final: string,
     *     fecha_final_visual: string,
     *     dias_solicitado: int
     * }|null
     */
    public function obtenerVacacionIndividualActiva(
        int $empleadoId,
        ?string $fechaReferencia = null,
        ?string $fechaInicioRango = null,
        ?string $fechaFinRango = null,
        ?int $excluirSolicitudId = null
    ): ?array {
        if ($empleadoId <= 0) {
            return null;
        }

        $fechaCorte = FechaHelper::aIso($fechaReferencia);
        if ($fechaCorte === '') {
            $fechaCorte = date('Y-m-d');
        }

        $inicioRango = FechaHelper::aIso($fechaInicioRango);
        $finRango = FechaHelper::aIso($fechaFinRango);
        $tieneRango = $inicioRango !== '' && $finRango !== '';

        $consulta = SolicitudVacacionesModel::query()
            ->where('empleado_id', $empleadoId)
            ->whereIn('estatus', [
                SolicitudVacacionesModel::ESTATUS_APROBADA_TH,
                SolicitudVacacionesModel::ESTATUS_APROBADA_GERENCIA,
            ])
            ->where(static function ($consultaVacacion) use ($fechaCorte, $tieneRango, $inicioRango, $finRango): void {
                $consultaVacacion->whereDate('fecha_final', '>=', $fechaCorte);

                if ($tieneRango) {
                    $consultaVacacion->orWhere(static function ($vacacionSolapada) use ($inicioRango, $finRango): void {
                        $vacacionSolapada->whereDate('fecha_inicio', '<=', $finRango)
                            ->whereDate('fecha_final', '>=', $inicioRango);
                    });
                }
            });

        if ($excluirSolicitudId !== null && $excluirSolicitudId > 0) {
            $consulta->where('solicitud_vacaciones_id', '!=', $excluirSolicitudId);
        }

        $vacacionActiva = $consulta
            ->orderByDesc('fecha_final')
            ->orderByDesc('solicitud_vacaciones_id')
            ->first([
                'solicitud_vacaciones_id',
                'estatus',
                'fecha_inicio',
                'fecha_final',
                'dias_solicitado',
            ]);

        if (!$vacacionActiva instanceof SolicitudVacacionesModel) {
            return null;
        }

        $fechaInicioIso = FechaHelper::aIso($vacacionActiva->fecha_inicio);
        $fechaFinalIso = FechaHelper::aIso($vacacionActiva->fecha_final);
        $estatusCodigo = (int) ($vacacionActiva->estatus ?? 0);

        return [
            'solicitud_vacaciones_id' => (int) $vacacionActiva->solicitud_vacaciones_id,
            'estatus' => $estatusCodigo,
            'estatus_texto' => SolicitudVacacionesModel::etiquetaEstatus($estatusCodigo),
            'fecha_inicio' => $fechaInicioIso,
            'fecha_inicio_visual' => FechaHelper::aVisual($fechaInicioIso),
            'fecha_final' => $fechaFinalIso,
            'fecha_final_visual' => FechaHelper::aVisual($fechaFinalIso),
            'dias_solicitado' => (int) $vacacionActiva->dias_solicitado,
        ];
    }

    /**
     * Verifica si el empleado se encuentra en un período de vacaciones colectivas activo hoy
     * o si sus fechas se solapan con una jornada colectiva registrada (excluyendo precarga sin aprobar).
     *
     * @return array{
     *     periodo_vacaciones_id: int,
     *     periodo: int,
     *     fecha_inicio: string,
     *     fecha_inicio_visual: string,
     *     fecha_fin: string,
     *     fecha_fin_visual: string
     * }|null
     */
    public function obtenerVacacionColectivaActiva(
        int $empleadoId,
        ?string $fechaReferencia = null,
        ?string $fechaInicioRango = null,
        ?string $fechaFinRango = null
    ): ?array {
        if ($empleadoId <= 0) {
            return null;
        }

        $fechaCorte = FechaHelper::aIso($fechaReferencia);
        if ($fechaCorte === '') {
            $fechaCorte = date('Y-m-d');
        }

        $inicioRango = FechaHelper::aIso($fechaInicioRango);
        $finRango = FechaHelper::aIso($fechaFinRango);
        $tieneRango = $inicioRango !== '' && $finRango !== '';

        $filaColectiva = DB::table('periodo_vacaciones')
            ->where('empleado_id', $empleadoId)
            ->where('es_colectiva', true)
            ->where('estado_vacaciones', '!=', PeriodoVacacionesModel::ESTADO_PRECARGA)
            ->whereNotNull('fecha_inicio')
            ->whereNotNull('fecha_fin')
            ->where(static function ($consultaColectiva) use ($fechaCorte, $tieneRango, $inicioRango, $finRango): void {
                $consultaColectiva->where(static function ($colectivaHoy) use ($fechaCorte): void {
                    $colectivaHoy->whereDate('fecha_inicio', '<=', $fechaCorte)
                        ->whereDate('fecha_fin', '>=', $fechaCorte);
                });

                if ($tieneRango) {
                    $consultaColectiva->orWhere(static function ($colectivaSolapada) use ($inicioRango, $finRango): void {
                        $colectivaSolapada->whereDate('fecha_inicio', '<=', $finRango)
                            ->whereDate('fecha_fin', '>=', $inicioRango);
                    });
                }
            })
            ->orderByDesc('fecha_fin')
            ->first([
                'periodo_vacaciones_id',
                'periodo',
                'fecha_inicio',
                'fecha_fin',
            ]);

        if ($filaColectiva === null) {
            return null;
        }

        $fechaInicioIso = FechaHelper::aIso($filaColectiva->fecha_inicio);
        $fechaFinIso = FechaHelper::aIso($filaColectiva->fecha_fin);

        return [
            'periodo_vacaciones_id' => (int) $filaColectiva->periodo_vacaciones_id,
            'periodo' => (int) $filaColectiva->periodo,
            'fecha_inicio' => $fechaInicioIso,
            'fecha_inicio_visual' => FechaHelper::aVisual($fechaInicioIso),
            'fecha_fin' => $fechaFinIso,
            'fecha_fin_visual' => FechaHelper::aVisual($fechaFinIso),
        ];
    }

    /**
     * Verifica si el empleado posee un permiso registrado (`tipo_ausencia = 1`) cuyas fechas
     * coincidan o se solapen con el rango solicitado. Si las fechas no coinciden, retorna `null`.
     *
     * @return array{
     *     ausencia_id: int,
     *     fecha_inicio: string,
     *     fecha_inicio_visual: string,
     *     fecha_fin: string,
     *     fecha_fin_visual: string
     * }|null
     */
    public function obtenerPermisoSolapado(int $empleadoId, string $fechaInicio, string $fechaFinal): ?array
    {
        $inicioIso = FechaHelper::aIso($fechaInicio);
        $finalIso = FechaHelper::aIso($fechaFinal);
        if ($empleadoId <= 0 || $inicioIso === '' || $finalIso === '') {
            return null;
        }

        $filaPermiso = DB::table('ausencia_justificada')
            ->where('empleado_id', $empleadoId)
            ->where('tipo_ausencia', 1)
            ->where('fecha_inicio', '<=', $finalIso)
            ->where('fecha_fin', '>=', $inicioIso)
            ->orderByDesc('fecha_fin')
            ->first([
                'ausencia_id',
                'fecha_inicio',
                'fecha_fin',
            ]);

        if ($filaPermiso === null) {
            return null;
        }

        $permisoInicio = FechaHelper::aIso($filaPermiso->fecha_inicio);
        $permisoFin = FechaHelper::aIso($filaPermiso->fecha_fin);

        return [
            'ausencia_id' => (int) $filaPermiso->ausencia_id,
            'fecha_inicio' => $permisoInicio,
            'fecha_inicio_visual' => FechaHelper::aVisual($permisoInicio),
            'fecha_fin' => $permisoFin,
            'fecha_fin_visual' => FechaHelper::aVisual($permisoFin),
        ];
    }

    /**
     * Evalúa las 4 reglas de disponibilidad del empleado para solicitar vacaciones:
     * 1. Reposo médico activo -> bloquea.
     * 2. Vacaciones individuales activas -> bloquea.
     * 3. Vacaciones colectivas activas -> bloquea.
     * 4. Permiso solapado en fechas -> bloquea (permite si no hay cruce de fechas).
     *
     * @return array{disponible: bool, motivo: ?string, mensaje: ?string, detalle: ?array<string, mixed>}
     */
    public function validarDisponibilidadParaVacaciones(
        int $empleadoId,
        string $fechaInicio = '',
        string $fechaFinal = '',
        ?int $excluirSolicitudId = null
    ): array {
        $hoy = date('Y-m-d');

        // 1. Reposo médico activo o solapado
        $reposo = $this->obtenerReposoActivo($empleadoId, $hoy, $fechaInicio, $fechaFinal);
        if ($reposo !== null) {
            return [
                'disponible' => false,
                'motivo' => 'reposo_activo',
                'mensaje' => "No se puede registrar la solicitud: el trabajador posee un reposo médico activo ({$reposo['tipo_reposo']}) vigente hasta el {$reposo['fecha_fin_visual']}.",
                'detalle' => $reposo,
            ];
        }

        // 2. Vacaciones individuales activas o solapadas
        $vacacionIndividual = $this->obtenerVacacionIndividualActiva(
            $empleadoId,
            $hoy,
            $fechaInicio,
            $fechaFinal,
            $excluirSolicitudId
        );
        if ($vacacionIndividual !== null) {
            return [
                'disponible' => false,
                'motivo' => 'vacaciones_individuales_activas',
                'mensaje' => "No se puede registrar la solicitud: el trabajador posee vacaciones individuales en curso hasta el {$vacacionIndividual['fecha_final_visual']} (salvo suspensión o reposo).",
                'detalle' => $vacacionIndividual,
            ];
        }

        // 3. Vacaciones colectivas activas o solapadas
        $vacacionColectiva = $this->obtenerVacacionColectivaActiva($empleadoId, $hoy, $fechaInicio, $fechaFinal);
        if ($vacacionColectiva !== null) {
            return [
                'disponible' => false,
                'motivo' => 'vacaciones_colectivas_activas',
                'mensaje' => "No se puede registrar la solicitud: el trabajador se encuentra en vacaciones colectivas del {$vacacionColectiva['fecha_inicio_visual']} al {$vacacionColectiva['fecha_fin_visual']}.",
                'detalle' => $vacacionColectiva,
            ];
        }

        // 4. Permiso registrado con fechas coincidentes/solapadas
        if ($fechaInicio !== '' && $fechaFinal !== '') {
            $permisoSolapado = $this->obtenerPermisoSolapado($empleadoId, $fechaInicio, $fechaFinal);
            if ($permisoSolapado !== null) {
                return [
                    'disponible' => false,
                    'motivo' => 'permiso_solapado',
                    'mensaje' => "No se puede registrar la solicitud: las fechas seleccionadas coinciden con un permiso registrado del {$permisoSolapado['fecha_inicio_visual']} al {$permisoSolapado['fecha_fin_visual']}.",
                    'detalle' => $permisoSolapado,
                ];
            }
        }

        return [
            'disponible' => true,
            'motivo' => null,
            'mensaje' => null,
            'detalle' => null,
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Movimientos\HistorialMovimientoEmpleadoModel;
use App\Utils\FechaHelper;
use Illuminate\Database\Capsule\Manager as DB;

/**
 * Servicio de consulta para la auditoría unificada e inmutable de movimientos
 * (Ingresos, Egresos, Traslados y Jubilaciones).
 */
final class HistorialMovimientosService
{
    /**
     * Lista la línea de tiempo general con filtros múltiples y rango de fechas (inicio, fin o ambas).
     *
     * @param array<string, mixed> $filtros
     * @return array{data: list<array<string, mixed>>, resumen: array<string, int>}
     */
    public function listarGeneral(array $filtros = []): array
    {
        $consulta = $this->consultaBase();

        $modulo = strtoupper(trim((string) ($filtros['modulo'] ?? '')));
        if ($modulo !== '' && $modulo !== 'TODOS' && in_array($modulo, HistorialMovimientoEmpleadoModel::MODULOS_VALIDOS, true)) {
            $consulta->where('h.modulo', $modulo);
        }

        $empleadoId = isset($filtros['empleado_id']) && is_numeric($filtros['empleado_id']) ? (int) $filtros['empleado_id'] : 0;
        if ($empleadoId > 0) {
            $consulta->where('h.empleado_id', $empleadoId);
        }

        $usuarioId = isset($filtros['usuario_id']) && is_numeric($filtros['usuario_id']) ? (int) $filtros['usuario_id'] : 0;
        if ($usuarioId > 0) {
            $consulta->where('h.usuario_id', $usuarioId);
        }

        $fechaInicio = FechaHelper::aIso((string) ($filtros['fecha_inicio'] ?? ''));
        $fechaFin = FechaHelper::aIso((string) ($filtros['fecha_fin'] ?? ''));
        if ($fechaInicio !== '') {
            $consulta->whereRaw('h.fecha_evento::date >= ?', [$fechaInicio]);
        }
        if ($fechaFin !== '') {
            $consulta->whereRaw('h.fecha_evento::date <= ?', [$fechaFin]);
        }

        return $this->formatearResultado($consulta->limit(500)->get()->all());
    }

    /**
     * Devuelve el historial cronológico completo de un empleado específico.
     *
     * @return list<array<string, mixed>>
     */
    public function listarPorEmpleado(int $empleadoId): array
    {
        $filas = $this->consultaBase()
            ->where('h.empleado_id', $empleadoId)
            ->get()
            ->all();

        return $this->formatearResultado($filas)['data'];
    }

    /**
     * Devuelve el historial cronológico completo de un postulante de Ingresos.
     *
     * @return list<array<string, mixed>>
     */
    public function listarPorPostulante(int $ingresoPostulanteId): array
    {
        $filas = $this->consultaBase()
            ->where('h.ingreso_postulante_id', $ingresoPostulanteId)
            ->get()
            ->all();

        return $this->formatearResultado($filas)['data'];
    }

    private function consultaBase(): \Illuminate\Database\Query\Builder
    {
        return DB::table('historial_movimientos_empleado AS h')
            ->leftJoin('empleados AS e', 'e.empleado_id', '=', 'h.empleado_id')
            ->leftJoin('personas AS pe', 'pe.persona_id', '=', 'e.persona_id')
            ->leftJoin('ingresos_postulantes AS ip', 'ip.ingreso_postulante_id', '=', 'h.ingreso_postulante_id')
            ->leftJoin('usuarios AS u', 'u.usuario_id', '=', 'h.usuario_id')
            ->leftJoin('empleados AS ue', 'ue.empleado_id', '=', 'u.empleado_id')
            ->leftJoin('personas AS up', 'up.persona_id', '=', 'ue.persona_id')
            ->select([
                'h.historial_movimiento_id',
                'h.modulo',
                'h.entidad_tabla',
                'h.entidad_id',
                'h.empleado_id',
                'h.ingreso_postulante_id',
                'h.accion',
                'h.estatus_anterior',
                'h.estatus_nuevo',
                'h.motivo_detalle',
                'h.datos_extra',
                'h.usuario_id',
                'h.fecha_evento',
                'pe.primer_nombre AS emp_pnom',
                'pe.segundo_nombre AS emp_snom',
                'pe.primer_apellido AS emp_pape',
                'pe.segundo_apellido AS emp_sape',
                'pe.nacionalidad AS emp_nac',
                'pe.cedula AS emp_ced',
                'ip.primer_nombre AS post_pnom',
                'ip.primer_apellido AS post_pape',
                'u.nombre_usuario',
                'up.primer_nombre AS usr_pnom',
                'up.primer_apellido AS usr_pape',
            ])
            ->orderByDesc('h.fecha_evento')
            ->orderByDesc('h.historial_movimiento_id');
    }

    /**
     * @param list<object> $filas
     * @return array{data: list<array<string, mixed>>, resumen: array<string, int>}
     */
    private function formatearResultado(array $filas): array
    {
        $data = [];
        $ingresos = 0;
        $egresos = 0;
        $traslados = 0;
        $jubilaciones = 0;

        foreach ($filas as $f) {
            $mod = (string) ($f->modulo ?? '');
            if ($mod === HistorialMovimientoEmpleadoModel::MODULO_INGRESO) {
                $ingresos++;
            } elseif ($mod === HistorialMovimientoEmpleadoModel::MODULO_EGRESO) {
                $egresos++;
            } elseif ($mod === HistorialMovimientoEmpleadoModel::MODULO_TRASLADO) {
                $traslados++;
            } elseif ($mod === HistorialMovimientoEmpleadoModel::MODULO_JUBILACION) {
                $jubilaciones++;
            }

            $nombrePersona = '';
            $identificacion = '';
            if (!empty($f->emp_pnom) || !empty($f->emp_pape)) {
                $nombrePersona = CatalogosService::formatearNombre(
                    (string) ($f->emp_pnom ?? ''),
                    (string) ($f->emp_snom ?? ''),
                    (string) ($f->emp_pape ?? ''),
                    (string) ($f->emp_sape ?? '')
                );
                $identificacion = CatalogosService::formatearCedula($f->emp_nac ?? 'V', $f->emp_ced ?? '');
            } elseif (!empty($f->post_pnom) || !empty($f->post_pape)) {
                $nombrePersona = CatalogosService::formatearNombre(
                    (string) ($f->post_pnom ?? ''),
                    '',
                    (string) ($f->post_pape ?? ''),
                    ''
                );
                $identificacion = 'Postulante #' . (int) ($f->ingreso_postulante_id ?? 0);
            }

            $ejecutor = trim((string) ($f->usr_pnom ?? '') . ' ' . (string) ($f->usr_pape ?? ''));
            if ($ejecutor === '') {
                $ejecutor = (string) ($f->nombre_usuario ?? 'Sistema');
            }

            $extra = null;
            if (is_string($f->datos_extra ?? null) && $f->datos_extra !== '') {
                $decoded = json_decode($f->datos_extra, true);
                $extra = is_array($decoded) ? $decoded : null;
            }

            $data[] = [
                'historial_movimiento_id' => (int) $f->historial_movimiento_id,
                'modulo' => $mod,
                'entidad_tabla' => (string) $f->entidad_tabla,
                'entidad_id' => (int) $f->entidad_id,
                'empleado_id' => $f->empleado_id !== null ? (int) $f->empleado_id : null,
                'ingreso_postulante_id' => $f->ingreso_postulante_id !== null ? (int) $f->ingreso_postulante_id : null,
                'nombre_persona' => $nombrePersona !== '' ? $nombrePersona : 'Registro #' . (int) $f->entidad_id,
                'identificacion' => $identificacion,
                'accion' => (string) $f->accion,
                'estatus_anterior' => $f->estatus_anterior !== null ? (string) $f->estatus_anterior : null,
                'estatus_nuevo' => (string) $f->estatus_nuevo,
                'motivo_detalle' => (string) ($f->motivo_detalle ?? ''),
                'datos_extra' => $extra,
                'usuario_ejecutor' => $ejecutor,
                'nombre_usuario' => (string) ($f->nombre_usuario ?? 'sistema'),
                'fecha_evento' => (string) ($f->fecha_evento ?? ''),
            ];
        }

        return [
            'data' => $data,
            'resumen' => [
                'total' => count($data),
                'ingresos' => $ingresos,
                'egresos' => $egresos,
                'traslados' => $traslados,
                'jubilaciones' => $jubilaciones,
            ],
        ];
    }
}

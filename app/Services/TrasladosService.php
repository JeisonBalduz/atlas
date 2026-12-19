<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Movimientos\DetalleMovimientoModel;
use App\Model\Movimientos\DetalleTrasladoModel;
use App\Model\Personas\EmpleadosModel;
use App\Utils\FechaHelper;
use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as DB;
use InvalidArgumentException;

/**
 * Servicio del módulo de Traslados (interno de departamento, otro centro/sede y comisión de servicio).
 * Exige documento/memorando de soporte y conserva intacta la trayectoria del empleado.
 */
final class TrasladosService
{
    public const ETIQUETAS_TIPO = [
        DetalleTrasladoModel::TIPO_INTERNO_DEPARTAMENTO => 'Cambio de Departamento',
        DetalleTrasladoModel::TIPO_OTRO_CENTRO_SEDE => 'Otro Centro / Sede INCES',
        DetalleTrasladoModel::TIPO_COMISION_SERVICIO => 'Comisión de Servicio',
    ];

    public function __construct(
        private CatalogosService $catalogos,
    ) {
    }

    /**
     * Lista traslados y comisiones de servicio con filtros múltiples y rango de fechas.
     *
     * @param array<string, mixed> $filtros
     * @return array{data: list<array<string, mixed>>, resumen: array<string, int>}
     */
    public function listar(array $filtros = []): array
    {
        $consulta = DB::table('detalle_traslado AS dt')
            ->join('detalle_movimiento AS dm', 'dm.dtmovimiento_id', '=', 'dt.dtmovimiento_id')
            ->join('empleados AS e', 'e.empleado_id', '=', 'dm.empleado_id')
            ->join('personas AS p', 'p.persona_id', '=', 'e.persona_id')
            ->join('departamentos AS do_dep', 'do_dep.departamento_id', '=', 'dt.departamento_actual_id')
            ->join('departamentos AS dd_dep', 'dd_dep.departamento_id', '=', 'dt.departamento_destino_id')
            ->join('dependencias AS do_sed', 'do_sed.dependencia_id', '=', 'dt.dependencia_actual_id')
            ->join('dependencias AS dd_sed', 'dd_sed.dependencia_id', '=', 'dt.dependencia_destino_id')
            ->select([
                'dt.dttraslado_id',
                'dm.empleado_id',
                'dt.tipo_traslado',
                'dt.numero_memorando',
                'dt.motivo_traslado',
                'dt.ente_externo',
                'dt.fecha_notificacion',
                'dt.fecha_efectiva',
                'dt.fecha_fin_comision',
                'dt.documento_id',
                'dt.estatus_traslado',
                'p.primer_nombre',
                'p.segundo_nombre',
                'p.primer_apellido',
                'p.segundo_apellido',
                'p.nacionalidad',
                'p.cedula',
                'do_dep.departamento AS departamento_origen',
                'dd_dep.departamento AS departamento_destino',
                'do_sed.dependencia AS sede_origen',
                'dd_sed.dependencia AS sede_destino',
            ])
            ->orderByDesc('dt.fecha_notificacion')
            ->orderByDesc('dt.dttraslado_id');

        $tipo = strtoupper(trim((string) ($filtros['tipo_traslado'] ?? '')));
        if ($tipo !== '' && $tipo !== 'TODOS' && in_array($tipo, DetalleTrasladoModel::TIPOS_VALIDOS, true)) {
            $consulta->where('dt.tipo_traslado', $tipo);
        }

        $estatus = strtoupper(trim((string) ($filtros['estatus_traslado'] ?? '')));
        if ($estatus !== '' && $estatus !== 'TODOS' && in_array($estatus, DetalleTrasladoModel::ESTATUS_VALIDOS, true)) {
            $consulta->where('dt.estatus_traslado', $estatus);
        }

        if (!empty($filtros['departamento_id']) && is_numeric($filtros['departamento_id'])) {
            $depId = (int) $filtros['departamento_id'];
            $consulta->where(static function (\Illuminate\Database\Query\Builder $q) use ($depId): void {
                $q->where('dt.departamento_actual_id', $depId)->orWhere('dt.departamento_destino_id', $depId);
            });
        }
        if (!empty($filtros['dependencia_id']) && is_numeric($filtros['dependencia_id'])) {
            $sedId = (int) $filtros['dependencia_id'];
            $consulta->where(static function (\Illuminate\Database\Query\Builder $q) use ($sedId): void {
                $q->where('dt.dependencia_actual_id', $sedId)->orWhere('dt.dependencia_destino_id', $sedId);
            });
        }

        $fechaInicio = FechaHelper::aIso((string) ($filtros['fecha_inicio'] ?? ''));
        $fechaFin = FechaHelper::aIso((string) ($filtros['fecha_fin'] ?? ''));
        if ($fechaInicio !== '') {
            $consulta->where('dt.fecha_notificacion', '>=', $fechaInicio);
        }
        if ($fechaFin !== '') {
            $consulta->where('dt.fecha_notificacion', '<=', $fechaFin);
        }

        $filas = $consulta->get();
        $data = [];
        $internos = 0;
        $otrasSedes = 0;
        $comisiones = 0;

        foreach ($filas as $f) {
            $t = (string) ($f->tipo_traslado ?? DetalleTrasladoModel::TIPO_INTERNO_DEPARTAMENTO);
            if ($t === DetalleTrasladoModel::TIPO_INTERNO_DEPARTAMENTO) {
                $internos++;
            } elseif ($t === DetalleTrasladoModel::TIPO_OTRO_CENTRO_SEDE) {
                $otrasSedes++;
            } elseif ($t === DetalleTrasladoModel::TIPO_COMISION_SERVICIO) {
                $comisiones++;
            }

            $data[] = [
                'dttraslado_id' => (int) $f->dttraslado_id,
                'empleado_id' => (int) $f->empleado_id,
                'nombre_completo' => CatalogosService::formatearNombre(
                    (string) $f->primer_nombre,
                    (string) $f->segundo_nombre,
                    (string) $f->primer_apellido,
                    (string) $f->segundo_apellido
                ),
                'cedula' => CatalogosService::formatearCedula((string) $f->nacionalidad, (int) $f->cedula),
                'tipo_traslado' => $t,
                'tipo_label' => self::ETIQUETAS_TIPO[$t] ?? $t,
                'numero_memorando' => (string) ($f->numero_memorando ?? ''),
                'motivo_traslado' => (string) $f->motivo_traslado,
                'departamento_origen' => (string) $f->departamento_origen,
                'departamento_destino' => (string) $f->departamento_destino,
                'sede_origen' => (string) $f->sede_origen,
                'sede_destino' => (string) $f->sede_destino,
                'ente_externo' => (string) ($f->ente_externo ?? ''),
                'fecha_notificacion' => (string) $f->fecha_notificacion,
                'fecha_efectiva' => (string) ($f->fecha_efectiva ?? ''),
                'fecha_fin_comision' => (string) ($f->fecha_fin_comision ?? ''),
                'documento_id' => $f->documento_id !== null ? (int) $f->documento_id : null,
                'estatus_traslado' => (string) ($f->estatus_traslado ?? DetalleTrasladoModel::ESTATUS_EJECUTADO),
            ];
        }

        return [
            'data' => $data,
            'resumen' => [
                'total' => count($data),
                'internos' => $internos,
                'otras_sedes' => $otrasSedes,
                'comision_servicio' => $comisiones,
            ],
        ];
    }

    /**
     * Registra un traslado exigiendo documento/memorando de soporte y actualiza adscripción del empleado si aplica.
     *
     * @param array<string, mixed> $datos
     * @param array<string, mixed> $archivos
     * @return array<string, mixed>
     */
    public function registrarTraslado(
        array $datos,
        array $archivos,
        ?int $usuarioId,
        GestorDocumentos $gestor
    ): array {
        $empleadoId = (int) ($datos['empleado_id'] ?? 0);
        $empleado = EmpleadosModel::query()->find($empleadoId);
        if (!$empleado instanceof EmpleadosModel) {
            throw new InvalidArgumentException('Empleado no encontrado.', 404);
        }
        if ((int) $empleado->estatus_actual === 0) {
            throw new InvalidArgumentException('No se puede trasladar a un empleado inactivo / egresado.', 422);
        }

        $tipo = strtoupper(trim((string) ($datos['tipo_traslado'] ?? '')));
        if (!in_array($tipo, DetalleTrasladoModel::TIPOS_VALIDOS, true)) {
            throw new InvalidArgumentException('Tipo de traslado inválido.', 422);
        }

        $memorando = trim((string) ($datos['numero_memorando'] ?? ''));
        $motivo = trim((string) ($datos['motivo_traslado'] ?? ''));
        $fechaNotif = FechaHelper::aIso((string) ($datos['fecha_notificacion'] ?? date('Y-m-d')));
        $fechaEfectiva = FechaHelper::aIso((string) ($datos['fecha_efectiva'] ?? date('Y-m-d')));
        $fechaFinComision = FechaHelper::aIso((string) ($datos['fecha_fin_comision'] ?? ''));
        $enteExterno = trim((string) ($datos['ente_externo'] ?? ''));

        if ($memorando === '') {
            throw new InvalidArgumentException('El número de memorando de soporte es obligatorio.', 422);
        }
        if ($motivo === '') {
            throw new InvalidArgumentException('Debes indicar el motivo del traslado.', 422);
        }

        $archivoMemo = $archivos['documento_memorando'] ?? null;
        if (!is_array($archivoMemo) || (int) ($archivoMemo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Debes adjuntar el documento / memorando de soporte del traslado.', 422);
        }

        $depActualId = (int) $empleado->departamento_id;
        $sedActualId = (int) $empleado->dependencia_id;
        $depDestinoId = $depActualId;
        $sedDestinoId = $sedActualId;

        if ($tipo === DetalleTrasladoModel::TIPO_INTERNO_DEPARTAMENTO) {
            $depDestinoId = (int) ($datos['departamento_destino_id'] ?? 0);
            if ($depDestinoId <= 0 || $depDestinoId === $depActualId) {
                throw new InvalidArgumentException('Debes seleccionar un departamento destino distinto al actual.', 422);
            }
        } elseif ($tipo === DetalleTrasladoModel::TIPO_OTRO_CENTRO_SEDE) {
            $sedDestinoId = (int) ($datos['dependencia_destino_id'] ?? 0);
            $depDestinoId = (int) ($datos['departamento_destino_id'] ?? $depActualId);
            if ($sedDestinoId <= 0 || $sedDestinoId === $sedActualId) {
                throw new InvalidArgumentException('Debes seleccionar un centro/sede INCES destino distinto al actual.', 422);
            }
        } elseif ($tipo === DetalleTrasladoModel::TIPO_COMISION_SERVICIO) {
            if ($enteExterno === '') {
                throw new InvalidArgumentException('Debes indicar el ente público receptor para la comisión de servicio.', 422);
            }
        }

        $tpMovimientoId = match ($tipo) {
            DetalleTrasladoModel::TIPO_INTERNO_DEPARTAMENTO => 2,
            DetalleTrasladoModel::TIPO_OTRO_CENTRO_SEDE => 3,
            default => 7,
        };
        $tipoDocId = $this->catalogos->resolverTipoDocumentoPorPalabras(['memorando de traslado', 'comisión de servicio'], 15);

        return DB::connection()->transaction(function () use (
            $empleado,
            $empleadoId,
            $tipo,
            $tpMovimientoId,
            $depActualId,
            $depDestinoId,
            $sedActualId,
            $sedDestinoId,
            $enteExterno,
            $memorando,
            $motivo,
            $fechaNotif,
            $fechaEfectiva,
            $fechaFinComision,
            $archivoMemo,
            $tipoDocId,
            $usuarioId,
            $gestor
        ): array {
            $docMemo = $gestor->subir($archivoMemo, $tipoDocId, $empleadoId);

            $movimiento = DetalleMovimientoModel::query()->create([
                'empleado_id' => $empleadoId,
                'tpmovimiento_id' => $tpMovimientoId,
                'codigo' => substr('TR-' . $empleadoId . '-' . date('is'), 0, 10),
            ]);

            $traslado = DetalleTrasladoModel::query()->create([
                'dtmovimiento_id' => (int) $movimiento->dtmovimiento_id,
                'departamento_actual_id' => $depActualId,
                'departamento_destino_id' => $depDestinoId,
                'dependencia_actual_id' => $sedActualId,
                'dependencia_destino_id' => $sedDestinoId,
                'motivo_traslado' => $motivo,
                'fecha_notificacion' => $fechaNotif !== '' ? $fechaNotif : date('Y-m-d'),
                'fecha_efectiva' => $fechaEfectiva !== '' ? $fechaEfectiva : date('Y-m-d'),
                'tipo_traslado' => $tipo,
                'ente_externo' => $enteExterno !== '' ? substr($enteExterno, 0, 180) : null,
                'fecha_fin_comision' => $fechaFinComision !== '' ? $fechaFinComision : null,
                'numero_memorando' => substr($memorando, 0, 50),
                'documento_id' => (int) $docMemo->documentos_id,
                'estatus_traslado' => DetalleTrasladoModel::ESTATUS_EJECUTADO,
                'usuario_registro_id' => $usuarioId,
                'creado_en' => new DateTimeImmutable(),
            ]);

            // Actualizar adscripción actual del empleado solo en traslados internos o de sede
            if ($tipo !== DetalleTrasladoModel::TIPO_COMISION_SERVICIO) {
                $empleado->departamento_id = $depDestinoId;
                $empleado->dependencia_id = $sedDestinoId;
                $empleado->save();
            }

            return [
                'dttraslado_id' => (int) $traslado->dttraslado_id,
                'empleado_id' => $empleadoId,
                'tipo_traslado' => $tipo,
                'documento_id' => (int) $docMemo->documentos_id,
            ];
        });
    }

    /**
     * Finaliza una comisión de servicio temporal (pasa a `FINALIZADO`).
     *
     * @return array<string, mixed>
     */
    public function finalizarComision(int $dttrasladoId, ?int $usuarioId): array
    {
        $traslado = DetalleTrasladoModel::query()->find($dttrasladoId);
        if (!$traslado instanceof DetalleTrasladoModel) {
            throw new InvalidArgumentException('Traslado no encontrado.', 404);
        }
        if ((string) $traslado->tipo_traslado !== DetalleTrasladoModel::TIPO_COMISION_SERVICIO) {
            throw new InvalidArgumentException('Solo se pueden finalizar comisiones de servicio temporales.', 422);
        }

        $traslado->estatus_traslado = DetalleTrasladoModel::ESTATUS_FINALIZADO;
        $traslado->fecha_fin_comision = date('Y-m-d');
        $traslado->usuario_registro_id = $usuarioId ?? $traslado->usuario_registro_id;
        $traslado->save();

        return [
            'dttraslado_id' => $dttrasladoId,
            'estatus_traslado' => DetalleTrasladoModel::ESTATUS_FINALIZADO,
        ];
    }
}

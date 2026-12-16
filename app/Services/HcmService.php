<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Beneficios\DetalleHcmModel;
use Illuminate\Database\Capsule\Manager as DB;

/**
 * Servicio central del módulo HCM (Hospitalización, Cirugía y Maternidad).
 * Fase 1: Lectura de métricas reales, listado agrupado por empleado titular y consulta de familiares registrados.
 */
final class HcmService
{
    /**
     * Etiquetas legibles para los estatus oficiales del módulo HCM.
     *
     * @var array<string, string>
     */
    public const ETIQUETAS_ESTATUS = [
        DetalleHcmModel::ESTATUS_PENDIENTE_INCORPORACION => 'Pendiente Incorporación',
        DetalleHcmModel::ESTATUS_INCORPORADO => 'Incorporado',
        DetalleHcmModel::ESTATUS_PENDIENTE_EXCLUSION => 'Pendiente Exclusión',
        DetalleHcmModel::ESTATUS_EXCLUIDO => 'Excluido',
    ];

    /**
     * Calcula los contadores globales por estatus directamente desde `public.detalle_hcm`.
     *
     * @return array{incorporados: int, pendientes_incorporacion: int, pendientes_exclusion: int, excluidos: int, total: int}
     */
    public function resumenMetricas(): array
    {
        $conteos = DB::table('detalle_hcm')
            ->selectRaw('estatus, COUNT(*)::int AS total')
            ->groupBy('estatus')
            ->pluck('total', 'estatus')
            ->all();

        $incorporados = (int) ($conteos[DetalleHcmModel::ESTATUS_INCORPORADO] ?? 0);
        $pendInc = (int) ($conteos[DetalleHcmModel::ESTATUS_PENDIENTE_INCORPORACION] ?? 0);
        $pendExc = (int) ($conteos[DetalleHcmModel::ESTATUS_PENDIENTE_EXCLUSION] ?? 0);
        $excluidos = (int) ($conteos[DetalleHcmModel::ESTATUS_EXCLUIDO] ?? 0);

        return [
            'incorporados' => $incorporados,
            'pendientes_incorporacion' => $pendInc,
            'pendientes_exclusion' => $pendExc,
            'excluidos' => $excluidos,
            'total' => $incorporados + $pendInc + $pendExc + $excluidos,
        ];
    }

    /**
     * Lista los registros de `public.detalle_hcm` agrupados por empleado titular,
     * aplicando filtros opcionales por empleado, parentesco/tipo y estatus.
     *
     * @param array<string, mixed> $filtros
     * @return array{data: list<array<string, mixed>>, resumen: array{incorporados: int, pendientes_incorporacion: int, pendientes_exclusion: int, excluidos: int, total: int}}
     */
    public function listarAgrupadoPorEmpleado(array $filtros = []): array
    {
        $consulta = DB::table('detalle_hcm AS h')
            ->join('empleados AS e', 'e.empleado_id', '=', 'h.empleado_id')
            ->join('personas AS pt', 'pt.persona_id', '=', 'e.persona_id')
            ->join('personas AS pa', 'pa.persona_id', '=', 'h.persona_id')
            ->leftJoin('nivel_academicos AS na', 'na.nivel_academico_id', '=', 'e.nivel_academico_id')
            ->leftJoin('cargo AS cg', 'cg.cargo_id', '=', 'e.cargo_id')
            ->leftJoin('departamentos AS dep', 'dep.departamento_id', '=', 'e.departamento_id')
            ->leftJoin('familiares AS f', 'f.familia_id', '=', 'h.familia_id')
            ->leftJoin('tipo_parentesco AS tp', 'tp.parentesco_id', '=', 'f.parentesco_id')
            ->select([
                'h.dthcm_id',
                'h.empleado_id',
                'h.persona_id',
                'h.familia_id',
                'h.lote_codigo',
                'h.estatus',
                'h.fecha_ingreso',
                'h.tipo_afiliacion',
                'h.documento_id',
                'h.motivo_exclusion',
                'h.observaciones',
                'h.creado_en',
                'pt.primer_nombre AS titular_pnombre',
                'pt.segundo_nombre AS titular_snombre',
                'pt.primer_apellido AS titular_papellido',
                'pt.segundo_apellido AS titular_sapellido',
                'pt.nacionalidad AS titular_nacionalidad',
                'pt.cedula AS titular_cedula',
                'na.nivel_academico',
                'cg.cargo',
                'dep.departamento',
                'pa.primer_nombre AS afiliado_pnombre',
                'pa.segundo_nombre AS afiliado_snombre',
                'pa.primer_apellido AS afiliado_papellido',
                'pa.segundo_apellido AS afiliado_sapellido',
                'pa.nacionalidad AS afiliado_nacionalidad',
                'pa.cedula AS afiliado_cedula',
                'pa.fecha_nacimiento AS afiliado_fecha_nac',
                'tp.parentesco_id',
                'tp.parentesco',
            ])
            ->orderByDesc('h.dthcm_id');

        $empleadoId = isset($filtros['empleado_id']) && is_numeric($filtros['empleado_id'])
            ? (int) $filtros['empleado_id']
            : 0;
        if ($empleadoId > 0) {
            $consulta->where('h.empleado_id', $empleadoId);
        }

        $estatus = strtoupper(trim((string) ($filtros['estatus'] ?? '')));
        if ($estatus !== '' && $estatus !== 'TODOS' && in_array($estatus, DetalleHcmModel::ESTATUS_VALIDOS, true)) {
            $consulta->where('h.estatus', $estatus);
        }

        $parentescoRaw = strtolower(trim((string) ($filtros['parentesco_id'] ?? '')));
        if ($parentescoRaw === 'titular') {
            $consulta->whereNull('h.familia_id');
        } elseif ($parentescoRaw !== '' && is_numeric($parentescoRaw) && (int) $parentescoRaw > 0) {
            $consulta->where('f.parentesco_id', (int) $parentescoRaw);
        }

        $filas = $consulta->get();

        $grupos = [];
        $resumen = [
            'incorporados' => 0,
            'pendientes_incorporacion' => 0,
            'pendientes_exclusion' => 0,
            'excluidos' => 0,
            'total' => 0,
        ];

        foreach ($filas as $filaObj) {
            $f = (array) $filaObj;
            $empId = (int) $f['empleado_id'];
            $est = (string) $f['estatus'];

            $resumen['total']++;
            if ($est === DetalleHcmModel::ESTATUS_INCORPORADO) {
                $resumen['incorporados']++;
            } elseif ($est === DetalleHcmModel::ESTATUS_PENDIENTE_INCORPORACION) {
                $resumen['pendientes_incorporacion']++;
            } elseif ($est === DetalleHcmModel::ESTATUS_PENDIENTE_EXCLUSION) {
                $resumen['pendientes_exclusion']++;
            } elseif ($est === DetalleHcmModel::ESTATUS_EXCLUIDO) {
                $resumen['excluidos']++;
            }

            if (!isset($grupos[$empId])) {
                $nombreTitular = CatalogosService::formatearNombre(
                    (string) ($f['titular_pnombre'] ?? ''),
                    (string) ($f['titular_snombre'] ?? ''),
                    (string) ($f['titular_papellido'] ?? ''),
                    (string) ($f['titular_sapellido'] ?? '')
                );
                $grupos[$empId] = [
                    'empleado_id' => $empId,
                    'dthcm_id' => null,
                    'nombre_completo' => $nombreTitular,
                    'cedula' => CatalogosService::formatearCedula($f['titular_nacionalidad'] ?? 'V', $f['titular_cedula'] ?? ''),
                    'nivel_academico' => (string) ($f['nivel_academico'] ?? ''),
                    'cargo' => (string) ($f['cargo'] ?? 'Sin cargo'),
                    'departamento' => (string) ($f['departamento'] ?? 'Sin departamento'),
                    'estatus' => $est,
                    'estatus_label' => self::ETIQUETAS_ESTATUS[$est] ?? $est,
                    'lote_codigo' => (string) ($f['lote_codigo'] ?? ''),
                    'fecha_ingreso' => (string) ($f['fecha_ingreso'] ?? ''),
                    'familiares_hcm' => [],
                    'conteo_estatus' => [
                        'incorporados' => 0,
                        'pendientes_incorporacion' => 0,
                        'pendientes_exclusion' => 0,
                        'excluidos' => 0,
                    ],
                ];
            }

            if ($est === DetalleHcmModel::ESTATUS_INCORPORADO) {
                $grupos[$empId]['conteo_estatus']['incorporados']++;
            } elseif ($est === DetalleHcmModel::ESTATUS_PENDIENTE_INCORPORACION) {
                $grupos[$empId]['conteo_estatus']['pendientes_incorporacion']++;
            } elseif ($est === DetalleHcmModel::ESTATUS_PENDIENTE_EXCLUSION) {
                $grupos[$empId]['conteo_estatus']['pendientes_exclusion']++;
            } elseif ($est === DetalleHcmModel::ESTATUS_EXCLUIDO) {
                $grupos[$empId]['conteo_estatus']['excluidos']++;
            }

            if ($f['familia_id'] === null) {
                $grupos[$empId]['dthcm_id'] = (int) $f['dthcm_id'];
                $grupos[$empId]['estatus'] = $est;
                $grupos[$empId]['estatus_label'] = self::ETIQUETAS_ESTATUS[$est] ?? $est;
                $grupos[$empId]['lote_codigo'] = (string) ($f['lote_codigo'] ?? '');
                $grupos[$empId]['fecha_ingreso'] = (string) ($f['fecha_ingreso'] ?? '');
            } else {
                $nombreFam = CatalogosService::formatearNombre(
                    (string) ($f['afiliado_pnombre'] ?? ''),
                    (string) ($f['afiliado_snombre'] ?? ''),
                    (string) ($f['afiliado_papellido'] ?? ''),
                    (string) ($f['afiliado_sapellido'] ?? '')
                );
                $grupos[$empId]['familiares_hcm'][] = [
                    'dthcm_id' => (int) $f['dthcm_id'],
                    'familia_id' => (int) $f['familia_id'],
                    'persona_id' => (int) $f['persona_id'],
                    'nombre_completo' => $nombreFam,
                    'cedula' => CatalogosService::formatearCedula($f['afiliado_nacionalidad'] ?? 'V', $f['afiliado_cedula'] ?? ''),
                    'parentesco_id' => $f['parentesco_id'] !== null ? (int) $f['parentesco_id'] : null,
                    'parentesco' => (string) ($f['parentesco'] ?? ($f['tipo_afiliacion'] ?? 'Familiar')),
                    'estatus' => $est,
                    'estatus_label' => self::ETIQUETAS_ESTATUS[$est] ?? $est,
                    'fecha_ingreso' => (string) ($f['fecha_ingreso'] ?? ''),
                ];
            }
        }

        $listaFinal = [];
        foreach ($grupos as $grupo) {
            $grupo['total_familiares'] = count($grupo['familiares_hcm']);
            $listaFinal[] = $grupo;
        }

        return [
            'data' => $listaFinal,
            'resumen' => $resumen,
        ];
    }

    /**
     * Devuelve la ficha básica del empleado y sus familiares registrados en BD,
     * indicando si ya poseen un registro activo/en proceso en `detalle_hcm`.
     *
     * @return array<string, mixed>|null
     */
    public function listarFamiliaresDeEmpleado(int $empleadoId): ?array
    {
        $empleado = DB::table('empleados AS e')
            ->join('personas AS p', 'p.persona_id', '=', 'e.persona_id')
            ->leftJoin('estado_civil AS ec', 'ec.estado_civil_id', '=', 'p.estado_civil_id')
            ->leftJoin('estatus AS es', 'es.estatus_id', '=', 'e.estatus_id')
            ->where('e.empleado_id', $empleadoId)
            ->select([
                'e.empleado_id',
                'e.persona_id',
                'p.primer_nombre',
                'p.segundo_nombre',
                'p.primer_apellido',
                'p.segundo_apellido',
                'p.nacionalidad',
                'p.cedula',
                'ec.estado_civil',
                'es.estatus AS estatus_laboral',
            ])
            ->first();

        if ($empleado === null) {
            return null;
        }

        $emp = (array) $empleado;
        $personaTitularId = (int) $emp['persona_id'];

        $registrosHcmPorPersona = DB::table('detalle_hcm')
            ->where('empleado_id', $empleadoId)
            ->whereIn('estatus', DetalleHcmModel::ESTATUS_ACTIVOS_EN_PROCESO)
            ->orderByDesc('dthcm_id')
            ->get(['dthcm_id', 'persona_id', 'estatus'])
            ->keyBy('persona_id');

        $familiaresRows = DB::table('familiares AS f')
            ->join('personas AS p', 'p.persona_id', '=', 'f.persona_id')
            ->leftJoin('tipo_parentesco AS tp', 'tp.parentesco_id', '=', 'f.parentesco_id')
            ->where('f.empleado_id', $empleadoId)
            ->orderBy('tp.parentesco_id')
            ->orderBy('p.primer_nombre')
            ->select([
                'f.familia_id',
                'f.persona_id',
                'f.parentesco_id',
                'tp.parentesco',
                'p.primer_nombre',
                'p.segundo_nombre',
                'p.primer_apellido',
                'p.segundo_apellido',
                'p.nacionalidad',
                'p.cedula',
                'p.fecha_nacimiento',
            ])
            ->get();

        $familiares = [];
        foreach ($familiaresRows as $rowObj) {
            $r = (array) $rowObj;
            $pId = (int) $r['persona_id'];
            $hcmExistente = $registrosHcmPorPersona->get($pId);
            $edad = null;
            if (!empty($r['fecha_nacimiento'])) {
                try {
                    $edad = (new \DateTimeImmutable((string) $r['fecha_nacimiento']))->diff(new \DateTimeImmutable('today'))->y;
                } catch (\Throwable) {
                    $edad = null;
                }
            }

            $familiares[] = [
                'familia_id' => (int) $r['familia_id'],
                'persona_id' => $pId,
                'parentesco_id' => $r['parentesco_id'] !== null ? (int) $r['parentesco_id'] : null,
                'parentesco' => (string) ($r['parentesco'] ?? 'Familiar'),
                'nombre_completo' => CatalogosService::formatearNombre(
                    (string) ($r['primer_nombre'] ?? ''),
                    (string) ($r['segundo_nombre'] ?? ''),
                    (string) ($r['primer_apellido'] ?? ''),
                    (string) ($r['segundo_apellido'] ?? '')
                ),
                'cedula' => CatalogosService::formatearCedula($r['nacionalidad'] ?? 'V', $r['cedula'] ?? ''),
                'edad' => $edad,
                'hcm_estatus' => $hcmExistente !== null ? (string) $hcmExistente->estatus : null,
                'hcm_estatus_label' => $hcmExistente !== null
                    ? (self::ETIQUETAS_ESTATUS[(string) $hcmExistente->estatus] ?? (string) $hcmExistente->estatus)
                    : null,
            ];
        }

        $hcmTitular = $registrosHcmPorPersona->get($personaTitularId);

        return [
            'titular' => [
                'empleado_id' => $empleadoId,
                'persona_id' => $personaTitularId,
                'nombre_completo' => CatalogosService::formatearNombre(
                    (string) ($emp['primer_nombre'] ?? ''),
                    (string) ($emp['segundo_nombre'] ?? ''),
                    (string) ($emp['primer_apellido'] ?? ''),
                    (string) ($emp['segundo_apellido'] ?? '')
                ),
                'cedula' => CatalogosService::formatearCedula($emp['nacionalidad'] ?? 'V', $emp['cedula'] ?? ''),
                'estado_civil' => (string) ($emp['estado_civil'] ?? ''),
                'estatus_laboral' => (string) ($emp['estatus_laboral'] ?? ''),
                'hcm_estatus' => $hcmTitular !== null ? (string) $hcmTitular->estatus : null,
                'hcm_estatus_label' => $hcmTitular !== null
                    ? (self::ETIQUETAS_ESTATUS[(string) $hcmTitular->estatus] ?? (string) $hcmTitular->estatus)
                    : null,
            ],
            'familiares' => $familiares,
        ];
    }
}

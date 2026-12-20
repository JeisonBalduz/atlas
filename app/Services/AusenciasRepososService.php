<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Asistencia\AusenciaJustificadaModel;
use App\Model\Asistencia\DetallePermisoModel;
use App\Model\Asistencia\DetalleReposoModel;
use App\Utils\FechaHelper;
use App\Utils\ValidadorDisponibilidadEmpleado;
use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Query\Builder as QueryBuilder;
use InvalidArgumentException;

/**
 * Servicio para consultas, edición, historial, familiares y funciones PL/pgSQL de Ausencias, Permisos y Reposos Médicos.
 */
final class AusenciasRepososService extends BaseVistaService
{
    public const TIPO_DOC_INFORME_MEDICO = 11;
    public const TIPO_DOC_REPOSO_IVSS = 12;
    public const TIPO_DOC_SOPORTE_PERMISO_DEFAULT = 15;

    public const EVENTO_REGISTRO = 'REGISTRO';
    public const EVENTO_EXTENSION = 'EXTENSION';
    public const EVENTO_MODIFICACION = 'MODIFICACION';

    public const MAX_EXTENSIONES_REPOSO = 4;
    public const MAX_TOTAL_REPOSOS = 5;
    public const UMBRAL_EXPEDIENTE_MEDICO = 4;
    public const CLAVE_LIMITE_PERMISOS_MENSUALES = 'limite_permisos_mensuales';
    public const LIMITE_PERMISOS_MENSUALES_DEFAULT = 4;
    public const MENSAJE_LIMITE_PERMISOS_MES = 'culmino sus permisos del mes';

    /**
     * Obtiene el límite mensual configurable de permisos desde `parametros_sistema` (respaldo: 4).
     */
    public function obtenerLimitePermisosMensuales(): int
    {
        try {
            $valor = DB::table('parametros_sistema')
                ->where('clave', self::CLAVE_LIMITE_PERMISOS_MENSUALES)
                ->value('valor');

            if (is_numeric($valor) && (int) $valor >= 1) {
                return (int) $valor;
            }
        } catch (\Throwable) {
            // Respaldo seguro si la tabla aún no existe en entornos aislados
        }

        return self::LIMITE_PERMISOS_MENSUALES_DEFAULT;
    }

    /**
     * Cuenta cuántos permisos (`tipo_ausencia = 1`) tiene registrados un trabajador en el mes
     * calendario correspondiente a `$fechaReferencia` (o el mes actual si se omite).
     */
    public function contarPermisosMensualesEmpleado(
        int $empleadoId,
        ?string $fechaReferencia = null,
        ?int $excluirAusenciaId = null
    ): int {
        if ($empleadoId <= 0) {
            return 0;
        }

        $fechaIso = FechaHelper::aIso($fechaReferencia);
        $fechaBase = $fechaIso !== ''
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $fechaIso)
            : new DateTimeImmutable('today');

        if (!$fechaBase instanceof DateTimeImmutable) {
            $fechaBase = new DateTimeImmutable('today');
        }

        $inicioMes = $fechaBase->format('Y-m-01');
        $finMes = $fechaBase->format('Y-m-t');

        $consulta = DB::table('ausencia_justificada')
            ->where('empleado_id', $empleadoId)
            ->where('tipo_ausencia', AusenciaJustificadaModel::TIPO_PERMISO)
            ->whereBetween('fecha_inicio', [$inicioMes, $finMes]);

        if ($excluirAusenciaId !== null && $excluirAusenciaId > 0) {
            $consulta->where('ausencia_id', '!=', $excluirAusenciaId);
        }

        return (int) $consulta->count();
    }

    /**
     * Evalúa el estado mensual de permisos de un trabajador frente al límite configurable.
     *
     * @return array{
     *     usados: int,
     *     limite: int,
     *     restantes: int,
     *     alcanzado: bool,
     *     mes: string,
     *     mensaje: string
     * }
     */
    public function obtenerEstadoLimitePermisosMensuales(
        int $empleadoId,
        ?string $fechaReferencia = null,
        ?int $excluirAusenciaId = null
    ): array {
        $fechaIso = FechaHelper::aIso($fechaReferencia);
        $fechaBase = $fechaIso !== ''
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $fechaIso)
            : new DateTimeImmutable('today');

        if (!$fechaBase instanceof DateTimeImmutable) {
            $fechaBase = new DateTimeImmutable('today');
        }

        $limite = $this->obtenerLimitePermisosMensuales();
        $usados = $this->contarPermisosMensualesEmpleado($empleadoId, $fechaBase->format('Y-m-d'), $excluirAusenciaId);
        $alcanzado = $usados >= $limite;

        return [
            'usados' => $usados,
            'limite' => $limite,
            'restantes' => max(0, $limite - $usados),
            'alcanzado' => $alcanzado,
            'mes' => $fechaBase->format('m-Y'),
            'mensaje' => self::MENSAJE_LIMITE_PERMISOS_MES,
        ];
    }

    /**
     * Cuenta cuántas extensiones (`tipo_evento = 'EXTENSION'`) tiene registradas un reposo específico.
     */
    public function contarExtensionesReposo(int $ausenciaId): int
    {
        if ($ausenciaId <= 0) {
            return 0;
        }

        return (int) DB::table('historial_ausencias')
            ->where('ausencia_id', $ausenciaId)
            ->where('tipo_evento', self::EVENTO_EXTENSION)
            ->count();
    }

    /**
     * Evalúa el estado de reposos del trabajador (total acumulado entre iniciales y extensiones)
     * y, si se indica un `ausencia_id`, el avance de extensiones de ese reposo (1 inicial + máx. 4 extensiones = 5).
     *
     * @return array{
     *     reposos_iniciales: int,
     *     total_extensiones_empleado: int,
     *     total_reposos_empleado: int,
     *     extensiones_actuales: int,
     *     max_extensiones: int,
     *     total_reposos_caso: int,
     *     max_total_reposos: int,
     *     puede_extender: bool,
     *     debe_abrir_expediente_medico: bool,
     *     expediente_medico_abierto: bool
     * }
     */
    public function resumenRepososEmpleado(int $empleadoId, ?int $ausenciaId = null): array
    {
        $repososIniciales = $empleadoId > 0
            ? (int) DB::table('ausencia_justificada')
                ->where('empleado_id', $empleadoId)
                ->where('tipo_ausencia', AusenciaJustificadaModel::TIPO_REPOSO)
                ->count()
            : 0;

        $totalExtensionesEmpleado = $empleadoId > 0
            ? (int) DB::table('historial_ausencias AS ha')
                ->join('ausencia_justificada AS aj', 'aj.ausencia_id', '=', 'ha.ausencia_id')
                ->where('aj.empleado_id', $empleadoId)
                ->where('aj.tipo_ausencia', AusenciaJustificadaModel::TIPO_REPOSO)
                ->where('ha.tipo_evento', self::EVENTO_EXTENSION)
                ->count()
            : 0;

        $totalRepososEmpleado = $repososIniciales + $totalExtensionesEmpleado;
        $extensionesCaso = $ausenciaId !== null && $ausenciaId > 0
            ? $this->contarExtensionesReposo($ausenciaId)
            : 0;

        $expedienteAbierto = $empleadoId > 0
            ? DB::table('empleados AS emp')
                ->join('documentos AS doc', 'doc.persona_id', '=', 'emp.persona_id')
                ->where('emp.empleado_id', $empleadoId)
                ->where('doc.estatus_documento', 'Vigente')
                ->where('doc.ruta', 'like', '%/expediente-medico/%')
                ->exists()
            : false;

        return [
            'reposos_iniciales' => $repososIniciales,
            'total_extensiones_empleado' => $totalExtensionesEmpleado,
            'total_reposos_empleado' => $totalRepososEmpleado,
            'extensiones_actuales' => $extensionesCaso,
            'max_extensiones' => self::MAX_EXTENSIONES_REPOSO,
            'total_reposos_caso' => 1 + $extensionesCaso,
            'max_total_reposos' => self::MAX_TOTAL_REPOSOS,
            'puede_extender' => $extensionesCaso < self::MAX_EXTENSIONES_REPOSO,
            'debe_abrir_expediente_medico' => $totalRepososEmpleado >= self::UMBRAL_EXPEDIENTE_MEDICO,
            'expediente_medico_abierto' => $expedienteAbierto,
        ];
    }

    /**
     * Devuelve el estado detallado del Expediente Médico del trabajador (documento de apertura y Forma 14-08)
     * para mostrar en el modal de Historial tanto los documentos cargados como los pendientes.
     *
     * @return array{
     *     abierto: bool,
     *     total_reposos: int,
     *     documento_apertura: array{documentos_id: int, nombre_original: string, url_documento: string}|null,
     *     documento_14_08: array{documentos_id: int, nombre_original: string, url_documento: string}|null
     * }
     */
    public function obtenerEstadoExpedienteMedico(int $empleadoId): array
    {
        $resumen = $this->resumenRepososEmpleado($empleadoId);
        $docApertura = null;
        $doc1408 = null;

        if ($empleadoId > 0) {
            $docs = DB::table('empleados AS emp')
                ->join('documentos AS doc', 'doc.persona_id', '=', 'emp.persona_id')
                ->where('emp.empleado_id', $empleadoId)
                ->where('doc.estatus_documento', 'Vigente')
                ->where('doc.ruta', 'like', '%/expediente-medico/%')
                ->orderByDesc('doc.documentos_id')
                ->get(['doc.documentos_id', 'doc.codigo', 'doc.nombre_original']);

            foreach ($docs as $doc) {
                $codigo = strtoupper((string) ($doc->codigo ?? ''));
                $item = [
                    'documentos_id' => (int) $doc->documentos_id,
                    'nombre_original' => (string) ($doc->nombre_original ?? 'Documento'),
                    'url_documento' => '/documentos/' . (int) $doc->documentos_id,
                ];
                if ($docApertura === null && str_starts_with($codigo, 'EM')) {
                    $docApertura = $item;
                } elseif ($doc1408 === null && str_starts_with($codigo, 'F14-')) {
                    $doc1408 = $item;
                }
            }
        }

        return [
            'abierto' => $resumen['expediente_medico_abierto'] || $resumen['debe_abrir_expediente_medico'],
            'total_reposos' => $resumen['total_reposos_empleado'],
            'documento_apertura' => $docApertura,
            'documento_14_08' => $doc1408,
        ];
    }
    /**
     * Conteos reales desde PostgreSQL para las cards superiores del módulo de ausencias.
     *
     * @return array{permisos_total: int, reposos_total: int, reposos_vigentes_hoy: int}
     */
    public function resumenConteos(): array
    {
        $hoy = date('Y-m-d');

        try {
            $conteos = DB::table('ausencia_justificada')
                ->selectRaw(
                    'COUNT(*) FILTER (WHERE tipo_ausencia = 1) AS permisos_total, '
                    . 'COUNT(*) FILTER (WHERE tipo_ausencia = 2) AS reposos_total, '
                    . 'COUNT(*) FILTER (WHERE tipo_ausencia = 2 AND fecha_inicio <= ? AND fecha_fin >= ?) AS reposos_vigentes_hoy',
                    [$hoy, $hoy]
                )
                ->first();

            return [
                'permisos_total' => (int) ($conteos->permisos_total ?? 0),
                'reposos_total' => (int) ($conteos->reposos_total ?? 0),
                'reposos_vigentes_hoy' => (int) ($conteos->reposos_vigentes_hoy ?? 0),
            ];
        } catch (\Throwable) {
            return ['permisos_total' => 0, 'reposos_total' => 0, 'reposos_vigentes_hoy' => 0];
        }
    }

    /**
     * Verifica si un empleado tiene un reposo médico activo en la fecha dada (`YYYY-MM-DD`)
     * delegando en `ValidadorDisponibilidadEmpleado`.
     *
     * @return array{activo: bool, ausencia_id: int, fecha_inicio: string, fecha_fin: string, tipo_reposo: string}|null
     */
    public function obtenerReposoActivoEnFecha(int $empleadoId, string $fecha): ?array
    {
        if (trim($fecha) === '') {
            return null;
        }

        $reposo = (new ValidadorDisponibilidadEmpleado())->obtenerReposoActivo($empleadoId, $fecha);
        if ($reposo === null) {
            return null;
        }

        return [
            'activo' => true,
            'ausencia_id' => $reposo['ausencia_id'],
            'fecha_inicio' => $reposo['fecha_inicio'],
            'fecha_fin' => $reposo['fecha_fin'],
            'tipo_reposo' => $reposo['tipo_reposo'],
        ];
    }

    /**
     * Construye la consulta base directa sobre `ausencia_justificada` (sin vistas en texto ni INNER JOIN restrictivo).
     */
    private function consultaBaseAusencias(bool $conDatosLaborales = false): QueryBuilder
    {
        $columnas = [
            'aj.ausencia_id',
            'aj.empleado_id',
            'aj.familia_id',
            'aj.fecha_inicio',
            'aj.fecha_fin',
            'aj.dias_ausencia',
            'aj.tipo_ausencia',
            'per.nacionalidad',
            'per.cedula',
            'per.primer_nombre',
            'per.segundo_nombre',
            'per.primer_apellido',
            'per.segundo_apellido',
            'na.nivel_academico',
            'dp.dtpermiso_id',
            'dp.tppermiso_id',
            'dp.motivo AS permiso_motivo',
            'dp.remunerable',
            'dp.fecha_solicitud AS permiso_fecha_solicitud',
            'tp.permiso AS permiso_nombre',
            'dr.dtreposo_id',
            'dr.tpreposo_id',
            'dr.descripcion AS reposo_descripcion',
            'dr.tipo_institucion_emisora_id',
            'dr.fecha_solicitud AS reposo_fecha_solicitud',
            'dr.doctor',
            'tr.reposo AS reposo_nombre',
            'tie.institucion AS institucion_emisora',
        ];

        $query = DB::table('ausencia_justificada AS aj')
            ->join('empleados AS emp', 'emp.empleado_id', '=', 'aj.empleado_id')
            ->join('personas AS per', 'per.persona_id', '=', 'emp.persona_id')
            ->leftJoin('nivel_academicos AS na', 'na.nivel_academico_id', '=', 'emp.nivel_academico_id')
            ->leftJoin('detalle_permiso AS dp', 'dp.ausencia_id', '=', 'aj.ausencia_id')
            ->leftJoin('tipo_permisos AS tp', 'tp.tppermiso_id', '=', 'dp.tppermiso_id')
            ->leftJoin('detalle_reposo AS dr', 'dr.ausencia_id', '=', 'aj.ausencia_id')
            ->leftJoin('tipo_reposos AS tr', 'tr.tpreposo_id', '=', 'dr.tpreposo_id')
            ->leftJoin('tipo_institucion_emisora AS tie', 'tie.tpinstitucion_emisora_id', '=', 'dr.tipo_institucion_emisora_id');

        if ($conDatosLaborales) {
            $query->leftJoin('departamentos AS dep', 'dep.departamento_id', '=', 'emp.departamento_id')
                ->leftJoin('dependencias AS depen', 'depen.dependencia_id', '=', 'emp.dependencia_id')
                ->leftJoin('cargo AS crg', 'crg.cargo_id', '=', 'emp.cargo_id')
                ->leftJoin('familiares AS fam', 'fam.familia_id', '=', 'aj.familia_id');
            $columnas = array_merge($columnas, [
                'emp.cargo_id',
                'emp.departamento_id',
                'emp.dependencia_id',
                'dep.departamento',
                'depen.dependencia',
                'crg.cargo',
                'fam.parentesco_id AS familiar_parentesco_id',
            ]);
        }

        return $query->select($columnas);
    }

    /**
     * Formatea una fila cruda proveniente de `consultaBaseAusencias()` a estructura homogénea de API.
     *
     * @param array<int, array{familia_id: int, nombre_completo: string, parentesco: string}> $familiaresPorAusencia
     * @return array<string, mixed>
     */
    private function formatearFilaAusencia(object $filaObj, array $familiaresPorAusencia): array
    {
        $ausenciaId = (int) ($filaObj->ausencia_id ?? 0);
        $tipoNumero = (int) ($filaObj->tipo_ausencia ?? 1);
        $tipoTexto = $tipoNumero === AusenciaJustificadaModel::TIPO_REPOSO ? 'Reposo' : 'Permiso';
        $cedulaCruda = (string) ($filaObj->cedula ?? '');
        $cedulaFormateada = CatalogosService::formatearCedula($filaObj->nacionalidad ?? 'V', $cedulaCruda);
        $familiar = $familiaresPorAusencia[$ausenciaId] ?? null;
        $fechaInicioIso = FechaHelper::aIso($filaObj->fecha_inicio ?? '');
        $fechaFinIso = FechaHelper::aIso($filaObj->fecha_fin ?? '');

        if ($tipoTexto === 'Permiso') {
            $tipoCatalogo = (string) ($filaObj->permiso_nombre ?? 'Permiso administrativo');
            $motivo = (string) ($filaObj->permiso_motivo ?? '');
            $detalle = implode(' · ', array_filter([$tipoCatalogo, $motivo]));
        } else {
            $tipoCatalogo = (string) ($filaObj->reposo_nombre ?? 'Reposo médico');
            $motivo = (string) ($filaObj->reposo_descripcion ?? '');
            $detalle = implode(' · ', array_filter([$tipoCatalogo, $motivo]));
        }

        return [
            'ausencia_id' => $ausenciaId,
            'empleado_id' => (int) ($filaObj->empleado_id ?? 0),
            'familia_id' => $filaObj->familia_id !== null ? (int) $filaObj->familia_id : null,
            'es_familiar' => $familiar !== null || ((int) ($filaObj->familia_id ?? 0) > 0),
            'cedula' => $cedulaFormateada,
            'foto_url' => ExploradorArchivosService::resolverFotoPorCedula($cedulaCruda),
            'nombre_completo' => CatalogosService::formatearNombre(
                (string) ($filaObj->primer_nombre ?? ''),
                (string) ($filaObj->segundo_nombre ?? ''),
                (string) ($filaObj->primer_apellido ?? ''),
                (string) ($filaObj->segundo_apellido ?? '')
            ),
            'nivel_academico' => (string) ($filaObj->nivel_academico ?? ''),
            'tipo_ausencia' => $tipoNumero,
            'tipo_texto' => $tipoTexto,
            'tipo_catalogo' => $tipoCatalogo,
            'detalle' => $detalle !== '' ? $detalle : $tipoTexto,
            'fecha_inicio' => $fechaInicioIso,
            'fecha_fin' => $fechaFinIso,
            'fecha_inicio_iso' => $fechaInicioIso,
            'fecha_fin_iso' => $fechaFinIso,
            'dias_ausencia' => (int) ($filaObj->dias_ausencia ?? 0),
            'familiar' => $familiar,
            'familiar_nombre' => $familiar['nombre_completo'] ?? null,
            'familiar_parentesco' => $familiar['parentesco'] ?? null,
            'tppermiso_id' => isset($filaObj->tppermiso_id) ? (int) $filaObj->tppermiso_id : null,
            'motivo' => (string) ($filaObj->permiso_motivo ?? ''),
            'remunerable' => (bool) ($filaObj->remunerable ?? false),
            'dtreposo_id' => isset($filaObj->dtreposo_id) ? (int) $filaObj->dtreposo_id : null,
            'tpreposo_id' => isset($filaObj->tpreposo_id) ? (int) $filaObj->tpreposo_id : null,
            'institucion' => (string) ($filaObj->institucion_emisora ?? 'No especificada'),
            'doctor' => (string) ($filaObj->doctor ?? ''),
            'descripcion' => (string) ($filaObj->reposo_descripcion ?? ''),
            'fecha_solicitud' => $tipoTexto === 'Permiso'
                ? FechaHelper::aIso($filaObj->permiso_fecha_solicitud ?? '')
                : FechaHelper::aIso($filaObj->reposo_fecha_solicitud ?? ''),
        ];
    }

    /**
     * Lista todas las solicitudes de ausencias justificadas (permisos y reposos)
     * ordenadas por `fecha_fin DESC, ausencia_id DESC`, con soporte de filtros por tipo y rango de fechas.
     *
     * @param array<string, mixed> $filtros
     * @return list<array<string, mixed>>
     */
    public function listarVigentesPorTrabajador(array $filtros = []): array
    {
        $query = $this->consultaBaseAusencias(false);

        $tipo = trim((string) ($filtros['tipo_ausencia'] ?? ''));
        if ($tipo !== '' && strtolower($tipo) !== 'todos') {
            $tipoInt = strcasecmp($tipo, 'Reposo') === 0 || $tipo === '2'
                ? AusenciaJustificadaModel::TIPO_REPOSO
                : AusenciaJustificadaModel::TIPO_PERMISO;
            $query->where('aj.tipo_ausencia', $tipoInt);
        }

        if (!empty($filtros['fecha_inicio'])) {
            $query->where('aj.fecha_inicio', '>=', substr(trim((string) $filtros['fecha_inicio']), 0, 10));
        }
        if (!empty($filtros['fecha_fin'])) {
            $finIso = substr(trim((string) $filtros['fecha_fin']), 0, 10);
            $finSiguiente = preg_match('/^\d{4}-\d{2}-\d{2}$/', $finIso) === 1
                ? (new \DateTimeImmutable($finIso))->modify('+1 day')->format('Y-m-d')
                : $finIso;
            $query->where('aj.fecha_fin', '<', $finSiguiente);
        }

        $filas = $query
            ->orderByDesc('aj.fecha_fin')
            ->orderByDesc('aj.ausencia_id')
            ->limit(1000)
            ->get()
            ->all();

        $ausenciaIds = array_values(array_filter(array_map(
            static fn (object $filaItem): int => (int) ($filaItem->ausencia_id ?? 0),
            $filas
        )));
        $empleadoIds = array_values(array_unique(array_filter(array_map(
            static fn (object $filaItem): int => (int) ($filaItem->empleado_id ?? 0),
            $filas
        ))));

        $familiaresPorAusencia = $this->mapaFamiliaresPorAusencias($ausenciaIds);
        $totalesPorEmpleado = [];
        if ($empleadoIds !== []) {
            $conteosRows = DB::table('ausencia_justificada')
                ->whereIn('empleado_id', $empleadoIds)
                ->groupBy('empleado_id')
                ->get(['empleado_id', DB::raw('COUNT(*) AS total')]);
            foreach ($conteosRows as $rowConteo) {
                $totalesPorEmpleado[(int) $rowConteo->empleado_id] = (int) $rowConteo->total;
            }
        }

        $salida = [];
        foreach ($filas as $filaObj) {
            $formateada = $this->formatearFilaAusencia($filaObj, $familiaresPorAusencia);
            $empId = (int) $formateada['empleado_id'];
            $formateada['total_historial'] = $totalesPorEmpleado[$empId] ?? 1;
            $salida[] = $formateada;
        }

        return $salida;
    }

    /**
     * Obtiene el detalle completo de una ausencia justificada incluyendo familiar, departamento e historial.
     *
     * @return array<string, mixed>|null
     */
    public function obtenerDetalleAusencia(int $ausenciaId): ?array
    {
        if ($ausenciaId <= 0) {
            return null;
        }

        $fila = $this->consultaBaseAusencias(true)
            ->where('aj.ausencia_id', $ausenciaId)
            ->first();

        if ($fila === null) {
            return null;
        }

        $familiares = $this->mapaFamiliaresPorAusencias([$ausenciaId]);
        $detalle = $this->formatearFilaAusencia($fila, $familiares);
        $detalle['departamento'] = (string) ($fila->departamento ?? '');
        $detalle['historial'] = $this->listarHistorialAusencia($ausenciaId);
        if ((int) ($detalle['tipo_ausencia'] ?? 1) === AusenciaJustificadaModel::TIPO_REPOSO) {
            $detalle['resumen_reposo'] = $this->resumenRepososEmpleado((int) $detalle['empleado_id'], $ausenciaId);
        }

        return $detalle;
    }

    /**
     * Devuelve el historial completo de permisos y reposos de un trabajador para consulta y edición individual.
     *
     * @return list<array<string, mixed>>
     */
    public function obtenerHistorialPorEmpleado(int $empleadoId): array
    {
        if ($empleadoId <= 0) {
            return [];
        }

        $filas = $this->consultaBaseAusencias(true)
            ->where('aj.empleado_id', $empleadoId)
            ->orderByDesc('aj.fecha_fin')
            ->orderByDesc('aj.ausencia_id')
            ->get()
            ->all();

        $ausenciaIds = array_values(array_filter(array_map(
            static fn (object $filaItem): int => (int) ($filaItem->ausencia_id ?? 0),
            $filas
        )));

        $familiares = $this->mapaFamiliaresPorAusencias($ausenciaIds);
        $historiales = $this->mapaHistorialPorAusencias($ausenciaIds);

        $registros = [];
        foreach ($filas as $filaObj) {
            $item = $this->formatearFilaAusencia($filaObj, $familiares);
            $item['departamento'] = (string) ($filaObj->departamento ?? '');
            $item['historial'] = $historiales[(int) $item['ausencia_id']] ?? [];
            $registros[] = $item;
        }

        return $registros;
    }

    /**
     * Lista todas las ausencias agrupadas por trabajador (fila padre = Empleado, hijos = historial)
     * con soporte de filtros por tipo, familiar, parentesco, fechas y estructura organizativa (sin N+1).
     *
     * @param array<string, mixed> $filtros
     * @return array{
     *     empleados: list<array<string, mixed>>,
     *     resumen: array{total_empleados: int, total_ausencias: int, total_permisos: int, total_reposos: int, total_por_familiar: int}
     * }
     */
    public function listarDetallesGenerales(array $filtros = []): array
    {
        $query = $this->consultaBaseAusencias(true);

        $tipo = trim((string) ($filtros['tipo_ausencia'] ?? ''));
        if ($tipo !== '' && strtolower($tipo) !== 'todos') {
            $tipoInt = strcasecmp($tipo, 'Reposo') === 0 || $tipo === '2'
                ? AusenciaJustificadaModel::TIPO_REPOSO
                : AusenciaJustificadaModel::TIPO_PERMISO;
            $query->where('aj.tipo_ausencia', $tipoInt);
        }

        $porFamiliar = strtolower(trim((string) ($filtros['por_familiar'] ?? '')));
        if ($porFamiliar === 'familiar') {
            $query->whereNotNull('aj.familia_id');
        } elseif ($porFamiliar === 'titular') {
            $query->whereNull('aj.familia_id');
        }

        if (!empty($filtros['parentesco_id']) && is_numeric($filtros['parentesco_id'])) {
            $query->where('fam.parentesco_id', (int) $filtros['parentesco_id']);
        }
        if (!empty($filtros['tppermiso_id']) && is_numeric($filtros['tppermiso_id'])) {
            $query->where('dp.tppermiso_id', (int) $filtros['tppermiso_id']);
        }
        if (!empty($filtros['tpreposo_id']) && is_numeric($filtros['tpreposo_id'])) {
            $query->where('dr.tpreposo_id', (int) $filtros['tpreposo_id']);
        }
        if (!empty($filtros['departamento_id']) && is_numeric($filtros['departamento_id'])) {
            $query->where('emp.departamento_id', (int) $filtros['departamento_id']);
        }
        if (!empty($filtros['dependencia_id']) && is_numeric($filtros['dependencia_id'])) {
            $query->where('emp.dependencia_id', (int) $filtros['dependencia_id']);
        }
        if (!empty($filtros['cargo_id']) && is_numeric($filtros['cargo_id'])) {
            $query->where('emp.cargo_id', (int) $filtros['cargo_id']);
        }
        if (!empty($filtros['fecha_inicio'])) {
            $query->where('aj.fecha_inicio', '>=', substr(trim((string) $filtros['fecha_inicio']), 0, 10));
        }
        if (!empty($filtros['fecha_fin'])) {
            $finIso = substr(trim((string) $filtros['fecha_fin']), 0, 10);
            $finSiguiente = preg_match('/^\d{4}-\d{2}-\d{2}$/', $finIso) === 1
                ? (new \DateTimeImmutable($finIso))->modify('+1 day')->format('Y-m-d')
                : $finIso;
            $query->where('aj.fecha_fin', '<', $finSiguiente);
        }

        $filas = $query
            ->orderByDesc('aj.fecha_fin')
            ->orderByDesc('aj.ausencia_id')
            ->limit(1500)
            ->get()
            ->all();

        $ausenciaIds = array_values(array_filter(array_map(
            static fn (object $filaItem): int => (int) ($filaItem->ausencia_id ?? 0),
            $filas
        )));

        $familiares = $this->mapaFamiliaresPorAusencias($ausenciaIds);
        $historiales = $this->mapaHistorialPorAusencias($ausenciaIds);

        $grupos = [];
        $totalPermisos = 0;
        $totalReposos = 0;
        $totalPorFamiliar = 0;

        foreach ($filas as $filaObj) {
            $item = $this->formatearFilaAusencia($filaObj, $familiares);
            $ausId = (int) $item['ausencia_id'];
            $empId = (int) $item['empleado_id'];
            $item['departamento'] = (string) ($filaObj->departamento ?? 'Sin asignar');
            $item['dependencia'] = (string) ($filaObj->dependencia ?? 'Sin asignar');
            $item['cargo'] = (string) ($filaObj->cargo ?? 'Sin asignar');
            $item['historial'] = $historiales[$ausId] ?? [];

            if ($item['tipo_texto'] === 'Permiso') {
                $totalPermisos++;
            } else {
                $totalReposos++;
            }
            if (!empty($item['es_familiar'])) {
                $totalPorFamiliar++;
            }

            if (!isset($grupos[$empId])) {
                $grupos[$empId] = [
                    'empleado_id' => $empId,
                    'cedula' => $item['cedula'],
                    'foto_url' => $item['foto_url'],
                    'nombre_completo' => $item['nombre_completo'],
                    'nivel_academico' => $item['nivel_academico'],
                    'cargo' => $item['cargo'],
                    'departamento' => $item['departamento'],
                    'dependencia' => $item['dependencia'],
                    'total_ausencias' => 0,
                    'total_permisos' => 0,
                    'total_reposos' => 0,
                    'total_por_familiar' => 0,
                    'total_dias' => 0,
                    'ultima_fecha_fin' => $item['fecha_fin'],
                    'registros' => [],
                ];
            }

            $grupos[$empId]['total_ausencias']++;
            if ($item['tipo_texto'] === 'Permiso') {
                $grupos[$empId]['total_permisos']++;
            } else {
                $grupos[$empId]['total_reposos']++;
            }
            if (!empty($item['es_familiar'])) {
                $grupos[$empId]['total_por_familiar']++;
            }
            $grupos[$empId]['total_dias'] += (int) $item['dias_ausencia'];
            if ($item['fecha_fin'] > $grupos[$empId]['ultima_fecha_fin']) {
                $grupos[$empId]['ultima_fecha_fin'] = $item['fecha_fin'];
            }
            $grupos[$empId]['registros'][] = $item;
        }

        return [
            'empleados' => array_values($grupos),
            'resumen' => [
                'total_empleados' => count($grupos),
                'total_ausencias' => count($filas),
                'total_permisos' => $totalPermisos,
                'total_reposos' => $totalReposos,
                'total_por_familiar' => $totalPorFamiliar,
            ],
        ];
    }

    /**
     * Verifica si el empleado tiene un reposo médico activo hoy o solapado que aún no haya culminado
     * e impide registrar o modificar solicitudes de vacaciones.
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
    /**
     * Verifica si un empleado tiene un reposo médico activo o futuro solapado que bloquee
     * la solicitud de vacaciones, delegando en `ValidadorDisponibilidadEmpleado`.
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
    public function obtenerReposoBloqueanteParaVacaciones(
        int $empleadoId,
        ?string $fechaInicioVacacion = null,
        ?string $fechaFinVacacion = null
    ): ?array {
        return (new ValidadorDisponibilidadEmpleado())->obtenerReposoActivo(
            $empleadoId,
            date('Y-m-d'),
            $fechaInicioVacacion,
            $fechaFinVacacion
        );
    }

    /**
     * Construye el mensaje institucional de bloqueo cuando un trabajador tiene un reposo médico activo.
     *
     * @param array{fecha_fin_visual: string, tipo_reposo: string} $reposoActivo
     */
    public function construirMensajeBloqueoVacacionesPorReposo(array $reposoActivo): string
    {
        $tipoReposo = trim((string) ($reposoActivo['tipo_reposo'] ?? 'Reposo médico'));
        $fechaFinVisual = trim((string) ($reposoActivo['fecha_fin_visual'] ?? ''));

        return "El trabajador posee un reposo médico activo ({$tipoReposo}) vigente hasta el {$fechaFinVisual}. No puede solicitar ni registrar vacaciones hasta que culmine su reposo.";
    }

    /**
     * Consulta la vista de solo lectura `public.vw_ausencias_justificadas`.
     *
     * @param array<string, mixed> $filtros
     * @return list<object>
     */
    public function listarAusenciasJustificadas(array $filtros = []): array
    {
        $query = DB::table('public.vw_ausencias_justificadas');
        $this->aplicarFiltros(
            $query,
            $filtros,
            camposTexto: ['cedula', 'nombre_completo'],
            camposExactos: ['tipo_ausencia_descripcion'],
            camposEnteros: ['ausencia_id', 'empleado_id'],
        );
        $this->aplicarOrdenYLimites($query, $filtros, 'ausencia_id', 'desc');

        $filas = $query->get()->all();
        $mapaNivel = EmpleadosService::mapaNivelAcademicoPorEmpleados(
            array_map(static fn (object $filaItem): int => (int) ($filaItem->empleado_id ?? 0), $filas)
        );
        foreach ($filas as $filaItem) {
            $empId = (int) ($filaItem->empleado_id ?? 0);
            $filaItem->nivel_academico = $mapaNivel[$empId] ?? '';
        }

        return $filas;
    }

    /**
     * Consulta la vista de solo lectura `public.vw_detalle_permisos`.
     *
     * @param array<string, mixed> $filtros
     * @return list<object>
     */
    public function listarDetallePermisos(array $filtros = []): array
    {
        $query = DB::table('public.vw_detalle_permisos');
        if (!empty($filtros['ausencia_ids']) && is_array($filtros['ausencia_ids'])) {
            $query->whereIn('ausencia_id', array_values($filtros['ausencia_ids']));
        }
        $this->aplicarFiltros(
            $query,
            $filtros,
            camposTexto: ['cedula', 'permiso'],
            camposExactos: ['remunerable_descripcion'],
            camposEnteros: ['dtpermiso_id', 'ausencia_id', 'empleado_id'],
        );
        $this->aplicarOrdenYLimites($query, $filtros, 'dtpermiso_id', 'desc');

        return $query->get()->all();
    }

    /**
     * Consulta la vista de solo lectura `public.vw_detalle_reposos`.
     *
     * @param array<string, mixed> $filtros
     * @return list<object>
     */
    public function listarDetalleReposos(array $filtros = []): array
    {
        $query = DB::table('public.vw_detalle_reposos');
        if (!empty($filtros['ausencia_ids']) && is_array($filtros['ausencia_ids'])) {
            $query->whereIn('ausencia_id', array_values($filtros['ausencia_ids']));
        }
        $this->aplicarFiltros(
            $query,
            $filtros,
            camposTexto: ['cedula', 'tipo_reposo', 'institucion_emisora'],
            camposEnteros: ['dtreposo_id', 'ausencia_id', 'empleado_id'],
        );
        $this->aplicarOrdenYLimites($query, $filtros, 'dtreposo_id', 'desc');

        return $query->get()->all();
    }

    /**
     * Ejecuta `public.fn_registrar_ausencia_justificada(...)` y retorna el `ausencia_id` generado.
     */
    public function registrarAusenciaJustificada(
        int $empleadoId,
        string $fechaInicio,
        string $fechaFin,
        int $diasAusencia,
        int $tipoAusencia
    ): int {
        if (trim($fechaFin) < trim($fechaInicio)) {
            throw new InvalidArgumentException('La fecha fin no puede ser menor que la fecha de inicio.', 422);
        }

        $row = DB::connection()->selectOne(
            'SELECT public.fn_registrar_ausencia_justificada(?, ?, ?, ?, ?) AS resultado',
            [$empleadoId, $fechaInicio, $fechaFin, $diasAusencia, $tipoAusencia]
        );

        return (int) ($row->resultado ?? 0);
    }

    /**
     * Ejecuta `public.fn_registrar_detalle_permiso(...)`.
     */
    public function registrarDetallePermiso(
        int $ausenciaId,
        int $tipoPermisoId,
        string $motivo,
        bool $remunerable,
        string $fechaSolicitud
    ): string {
        $row = DB::connection()->selectOne(
            'SELECT public.fn_registrar_detalle_permiso(?, ?, ?, ?, ?) AS resultado',
            [$ausenciaId, $tipoPermisoId, $motivo, $remunerable, $fechaSolicitud]
        );

        return (string) ($row->resultado ?? '');
    }

    /**
     * Ejecuta `public.fn_registrar_detalle_reposo(...)` y retorna el `dtreposo_id` generado.
     */
    public function registrarDetalleReposo(
        int $ausenciaId,
        int $tipoReposoId,
        string $descripcion,
        ?int $tipoInstitucionEmisoraId,
        string $fechaSolicitud,
        ?string $doctor
    ): int {
        $row = DB::connection()->selectOne(
            'SELECT public.fn_registrar_detalle_reposo(?, ?, ?, ?, ?, ?) AS resultado',
            [$ausenciaId, $tipoReposoId, $descripcion, $tipoInstitucionEmisoraId, $fechaSolicitud, $doctor]
        );

        return (int) ($row->resultado ?? 0);
    }

    /**
     * Registra un evento en la bitácora `historial_ausencias` vinculado al documento de respaldo si existe.
     */
    public function registrarHistorialAusencia(
        int $ausenciaId,
        string $tipoEvento,
        string $fechaInicio,
        string $fechaFin,
        int $diasAusencia,
        ?string $observacion = null,
        ?int $documentoId = null
    ): int {
        $textoObservacion = trim((string) $observacion);

        return (int) DB::table('historial_ausencias')->insertGetId([
            'ausencia_id' => $ausenciaId,
            'tipo_evento' => substr(trim($tipoEvento), 0, 30),
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'dias_ausencia' => $diasAusencia,
            'observacion' => $textoObservacion !== '' ? $textoObservacion : null,
            'documento_id' => ($documentoId !== null && $documentoId > 0) ? $documentoId : null,
        ], 'historial_ausencia_id');
    }

    /**
     * Lista en orden cronológico el historial de eventos, prórrogas y documentos de una ausencia justificada.
     *
     * @return list<array<string, mixed>>
     */
    public function listarHistorialAusencia(int $ausenciaId): array
    {
        if ($ausenciaId <= 0) {
            return [];
        }

        $mapa = $this->mapaHistorialPorAusencias([$ausenciaId]);

        return $mapa[$ausenciaId] ?? [];
    }

    /**
     * Precarga en una única consulta el historial cronológico de eventos y documentos para múltiples ausencias.
     *
     * @param list<int> $ausenciaIds
     * @return array<int, list<array<string, mixed>>>
     */
    public function mapaHistorialPorAusencias(array $ausenciaIds): array
    {
        $idsLimpios = array_values(array_unique(array_filter(array_map('intval', $ausenciaIds), static fn (int $idValor): bool => $idValor > 0)));
        if ($idsLimpios === []) {
            return [];
        }

        $filasHistorial = DB::table('historial_ausencias AS ha')
            ->leftJoin('documentos AS doc', 'doc.documentos_id', '=', 'ha.documento_id')
            ->leftJoin('tipo_documentos AS tdoc', 'tdoc.tpdocumentos_id', '=', 'doc.tipo_documento_id')
            ->whereIn('ha.ausencia_id', $idsLimpios)
            ->orderBy('ha.fecha_registro', 'desc')
            ->orderBy('ha.historial_ausencia_id', 'desc')
            ->get([
                'ha.ausencia_id',
                'ha.historial_ausencia_id',
                'ha.tipo_evento',
                'ha.fecha_inicio',
                'ha.fecha_fin',
                'ha.dias_ausencia',
                'ha.observacion',
                'ha.documento_id',
                'ha.fecha_registro',
                'doc.nombre_original AS documento_nombre',
                'doc.codigo AS documento_codigo',
                'tdoc.tipo_documentos AS tipo_documento',
            ]);

        $mapa = [];
        foreach ($filasHistorial as $eventoHistorial) {
            $ausId = (int) ($eventoHistorial->ausencia_id ?? 0);
            if ($ausId <= 0) {
                continue;
            }
            $fechaInicioIso = FechaHelper::aIso($eventoHistorial->fecha_inicio ?? '');
            $fechaFinIso = FechaHelper::aIso($eventoHistorial->fecha_fin ?? '');
            $fechaRegCruda = (string) ($eventoHistorial->fecha_registro ?? '');
            $marcaReg = $fechaRegCruda !== '' ? strtotime($fechaRegCruda) : false;
            $documentoId = isset($eventoHistorial->documento_id) ? (int) $eventoHistorial->documento_id : 0;

            $mapa[$ausId][] = [
                'historial_ausencia_id' => (int) ($eventoHistorial->historial_ausencia_id ?? 0),
                'tipo_evento' => (string) ($eventoHistorial->tipo_evento ?? self::EVENTO_REGISTRO),
                'fecha_inicio' => $fechaInicioIso,
                'fecha_inicio_visual' => $fechaInicioIso !== '' ? date('d-m-Y', strtotime($fechaInicioIso)) : '—',
                'fecha_fin' => $fechaFinIso,
                'fecha_fin_visual' => $fechaFinIso !== '' ? date('d-m-Y', strtotime($fechaFinIso)) : '—',
                'dias_ausencia' => (int) ($eventoHistorial->dias_ausencia ?? 0),
                'observacion' => (string) ($eventoHistorial->observacion ?? ''),
                'fecha_registro_visual' => $marcaReg !== false ? date('d-m-Y H:i', $marcaReg) : '—',
                'documento_id' => $documentoId > 0 ? $documentoId : null,
                'documento_nombre' => (string) ($eventoHistorial->documento_nombre ?? ''),
                'documento_codigo' => (string) ($eventoHistorial->documento_codigo ?? ''),
                'tipo_documento' => (string) ($eventoHistorial->tipo_documento ?? ''),
                'url_documento' => $documentoId > 0 ? '/documentos/' . $documentoId : null,
            ];
        }

        return $mapa;
    }

    /**
     * Lista los familiares registrados de un trabajador para asignar permisos o reposos médicos.
     *
     * @return list<array{familia_id: int, nombre_completo: string, parentesco: string, etiqueta: string}>
     */
    public function listarFamiliaresPorEmpleado(int $empleadoId): array
    {
        if ($empleadoId <= 0) {
            return [];
        }

        $filas = DB::table('familiares AS fam')
            ->join('personas AS per', 'per.persona_id', '=', 'fam.persona_id')
            ->leftJoin('tipo_parentesco AS tp', 'tp.parentesco_id', '=', 'fam.parentesco_id')
            ->where('fam.empleado_id', $empleadoId)
            ->orderBy('per.primer_apellido', 'asc')
            ->orderBy('per.primer_nombre', 'asc')
            ->get([
                'fam.familia_id',
                'per.primer_nombre',
                'per.segundo_nombre',
                'per.primer_apellido',
                'per.segundo_apellido',
                'tp.parentesco',
            ]);

        $lista = [];
        foreach ($filas as $familiar) {
            $nombre = CatalogosService::formatearNombre(
                (string) ($familiar->primer_nombre ?? ''),
                (string) ($familiar->segundo_nombre ?? ''),
                (string) ($familiar->primer_apellido ?? ''),
                (string) ($familiar->segundo_apellido ?? '')
            );
            $parentesco = (string) ($familiar->parentesco ?? 'Familiar');

            $lista[] = [
                'familia_id' => (int) ($familiar->familia_id ?? 0),
                'nombre_completo' => $nombre,
                'parentesco' => $parentesco,
                'etiqueta' => "{$nombre} ({$parentesco})",
            ];
        }

        return $lista;
    }

    /**
     * Valida que un `familia_id` opcional pertenezca efectivamente al trabajador indicado.
     */
    public function validarFamiliarDeEmpleado(int $empleadoId, ?int $familiaId): ?int
    {
        if ($familiaId === null || $familiaId <= 0) {
            return null;
        }

        $pertenece = DB::table('familiares')
            ->where('familia_id', $familiaId)
            ->where('empleado_id', $empleadoId)
            ->exists();

        if (!$pertenece) {
            throw new InvalidArgumentException('El familiar seleccionado no pertenece al trabajador indicado.', 422);
        }

        return $familiaId;
    }

    /**
     * Consulta los datos del familiar vinculado a una ausencia justificada (si existe).
     *
     * @return array{familia_id: int, nombre_completo: string, parentesco: string}|null
     */
    public function obtenerFamiliarAsignado(int $ausenciaId): ?array
    {
        if ($ausenciaId <= 0) {
            return null;
        }

        $mapa = $this->mapaFamiliaresPorAusencias([$ausenciaId]);

        return $mapa[$ausenciaId] ?? null;
    }

    /**
     * Resuelve en una sola consulta los familiares asignados por `ausencia_id` (evita consultas N+1).
     *
     * @param list<int> $ausenciaIds
     * @return array<int, array{familia_id: int, nombre_completo: string, parentesco: string}>
     */
    public function mapaFamiliaresPorAusencias(array $ausenciaIds): array
    {
        $idsLimpios = array_values(array_unique(array_filter(array_map('intval', $ausenciaIds), static fn (int $idValor): bool => $idValor > 0)));
        if ($idsLimpios === []) {
            return [];
        }

        $filas = DB::table('ausencia_justificada AS aj')
            ->join('familiares AS fam', 'fam.familia_id', '=', 'aj.familia_id')
            ->join('personas AS per', 'per.persona_id', '=', 'fam.persona_id')
            ->leftJoin('tipo_parentesco AS tp', 'tp.parentesco_id', '=', 'fam.parentesco_id')
            ->whereIn('aj.ausencia_id', $idsLimpios)
            ->get([
                'aj.ausencia_id',
                'fam.familia_id',
                'per.primer_nombre',
                'per.segundo_nombre',
                'per.primer_apellido',
                'per.segundo_apellido',
                'tp.parentesco',
            ]);

        $mapa = [];
        foreach ($filas as $filaFamiliar) {
            $ausId = (int) ($filaFamiliar->ausencia_id ?? 0);
            if ($ausId <= 0) {
                continue;
            }
            $mapa[$ausId] = [
                'familia_id' => (int) ($filaFamiliar->familia_id ?? 0),
                'nombre_completo' => CatalogosService::formatearNombre(
                    (string) ($filaFamiliar->primer_nombre ?? ''),
                    (string) ($filaFamiliar->segundo_nombre ?? ''),
                    (string) ($filaFamiliar->primer_apellido ?? ''),
                    (string) ($filaFamiliar->segundo_apellido ?? '')
                ),
                'parentesco' => (string) ($filaFamiliar->parentesco ?? 'Familiar'),
            ];
        }

        return $mapa;
    }

    /**
     * Verifica si al editar o extender un reposo médico existen vacaciones activas solapadas que aún no hayan sido
     * vinculadas por este detalle de reposo.
     *
     * @return list<array<string, mixed>>
     */
    public function buscarVacacionesSolapadasPorAusencia(
        int $ausenciaId,
        string $fechaInicio,
        string $fechaFin,
        VacacionesService $vacacionesService
    ): array {
        $ausencia = AusenciaJustificadaModel::query()->find($ausenciaId);
        if (!$ausencia instanceof AusenciaJustificadaModel || (int) $ausencia->tipo_ausencia !== 2) {
            return [];
        }

        $detalleRep = DetalleReposoModel::query()->where('ausencia_id', $ausenciaId)->first(['dtreposo_id']);
        $detalleReposoIdExcluir = $detalleRep instanceof DetalleReposoModel ? (int) $detalleRep->dtreposo_id : null;

        return $vacacionesService->buscarVacacionesActivasSolapadas(
            (int) $ausencia->empleado_id,
            $fechaInicio,
            $fechaFin,
            $detalleReposoIdExcluir
        );
    }

    /**
     * Actualiza fechas, días y detalle de una ausencia justificada existente, registrando el evento en historial.
     * Si corresponde a un reposo médico y se cruza con vacaciones activas no confirmadas, lanza excepción HTTP 409.
     *
     * @param array<string, mixed> $datosDetalle
     */
    public function actualizarAusencia(
        int $ausenciaId,
        string $fechaInicio,
        string $fechaFin,
        int $diasAusencia,
        array $datosDetalle,
        VacacionesService $vacacionesService,
        bool $confirmarInterrupcionVacaciones = false
    ): AusenciaJustificadaModel {
        $ausencia = AusenciaJustificadaModel::query()->find($ausenciaId);
        if (!$ausencia instanceof AusenciaJustificadaModel) {
            throw new InvalidArgumentException('Ausencia justificada no encontrada.', 404);
        }

        if (trim($fechaFin) < trim($fechaInicio) || $diasAusencia <= 0) {
            throw new InvalidArgumentException('El rango de fechas es inválido (fecha fin debe ser mayor o igual a fecha inicio).', 422);
        }

        $vacacionesSolapadas = [];
        if ((int) $ausencia->tipo_ausencia === 2) {
            $vacacionesSolapadas = $this->buscarVacacionesSolapadasPorAusencia(
                $ausenciaId,
                $fechaInicio,
                $fechaFin,
                $vacacionesService
            );
            if ($vacacionesSolapadas !== [] && !$confirmarInterrupcionVacaciones) {
                throw new InvalidArgumentException(
                    'El trabajador posee vacaciones activas que se cruzan con este reposo médico y requiere confirmación para suspenderlas.',
                    409
                );
            }
        }

        DB::connection()->transaction(function () use (
            $ausencia,
            $ausenciaId,
            $fechaInicio,
            $fechaFin,
            $diasAusencia,
            $datosDetalle,
            $vacacionesService,
            $vacacionesSolapadas
        ): void {
            $ausencia->fill([
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'dias_ausencia' => $diasAusencia,
            ]);
            $ausencia->save();

            if ((int) $ausencia->tipo_ausencia === 1) {
                $detallePerm = DetallePermisoModel::query()->where('ausencia_id', $ausenciaId)->first();
                if ($detallePerm instanceof DetallePermisoModel) {
                    if (!empty($datosDetalle['tppermiso_id'])) {
                        $detallePerm->tppermiso_id = (int) $datosDetalle['tppermiso_id'];
                    }
                    if (isset($datosDetalle['motivo']) && trim((string) $datosDetalle['motivo']) !== '') {
                        $detallePerm->motivo = substr(trim((string) $datosDetalle['motivo']), 0, 255);
                    }
                    if (array_key_exists('remunerable', $datosDetalle)) {
                        $detallePerm->remunerable = (bool) $datosDetalle['remunerable'];
                    }
                    $detallePerm->save();
                }

                $this->registrarHistorialAusencia(
                    $ausenciaId,
                    self::EVENTO_MODIFICACION,
                    $fechaInicio,
                    $fechaFin,
                    $diasAusencia,
                    'Actualización de datos del permiso administrativo'
                );
                return;
            }

            $detalleRep = DetalleReposoModel::query()->where('ausencia_id', $ausenciaId)->first();
            if ($detalleRep instanceof DetalleReposoModel) {
                if (!empty($datosDetalle['tpreposo_id'])) {
                    $detalleRep->tpreposo_id = (int) $datosDetalle['tpreposo_id'];
                }
                if (isset($datosDetalle['descripcion']) && trim((string) $datosDetalle['descripcion']) !== '') {
                    $detalleRep->descripcion = substr(trim((string) $datosDetalle['descripcion']), 0, 255);
                }
                if (array_key_exists('doctor', $datosDetalle)) {
                    $doc = trim((string) ($datosDetalle['doctor'] ?? ''));
                    $detalleRep->doctor = $doc !== '' ? substr($doc, 0, 100) : null;
                }
                if (array_key_exists('tipo_institucion_emisora_id', $datosDetalle)) {
                    $instRaw = $datosDetalle['tipo_institucion_emisora_id'];
                    $detalleRep->tipo_institucion_emisora_id = is_numeric($instRaw) && (int) $instRaw > 0 ? (int) $instRaw : null;
                }
                $detalleRep->save();

                if ($vacacionesSolapadas !== []) {
                    $vacacionesService->reintegrarVacacionesPorReposo(
                        (int) $ausencia->empleado_id,
                        $fechaInicio,
                        $fechaFin,
                        (int) $detalleRep->dtreposo_id
                    );
                }
            }

            $this->registrarHistorialAusencia(
                $ausenciaId,
                self::EVENTO_MODIFICACION,
                $fechaInicio,
                $fechaFin,
                $diasAusencia,
                'Actualización de datos del reposo médico'
            );
        });

        return $ausencia;
    }

    /**
     * Extiende un reposo médico existente usando la nueva fecha inicio y fecha fin indicadas,
     * validando el máximo estricto de 4 extensiones (1 inicial + 4 extensiones = 5 reposos),
     * permitiendo soporte documental opcional y evaluando la apertura de Expediente Médico a los 4 reposos.
     *
     * @return array{
     *     ausencia_id: int,
     *     fecha_inicio: string,
     *     fecha_fin: string,
     *     dias_ausencia: int,
     *     dias_agregados: int,
     *     vacaciones_suspendidas: int,
     *     extensiones_actuales: int,
     *     total_reposos_caso: int,
     *     total_reposos_empleado: int,
     *     debe_abrir_expediente_medico: bool
     * }
     */
    public function extenderReposo(
        int $ausenciaId,
        string $nuevaFechaFin,
        string $observacion,
        ?int $documentoIvssId,
        VacacionesService $vacacionesService,
        bool $confirmarInterrupcionVacaciones = false,
        ?string $nuevaFechaInicio = null
    ): array {
        $ausencia = AusenciaJustificadaModel::query()->find($ausenciaId);
        if (!$ausencia instanceof AusenciaJustificadaModel) {
            throw new InvalidArgumentException('Ausencia justificada no encontrada.', 404);
        }

        if ((int) $ausencia->tipo_ausencia !== 2) {
            throw new InvalidArgumentException('Únicamente los reposos médicos admiten prórroga.', 422);
        }

        $extensionesPrevias = $this->contarExtensionesReposo($ausenciaId);
        if ($extensionesPrevias >= self::MAX_EXTENSIONES_REPOSO) {
            throw new InvalidArgumentException(
                'Este reposo médico alcanzó el límite máximo permitido (1 reposo inicial + 4 extensiones = 5 en total). No se pueden generar más extensiones.',
                422
            );
        }

        $fechaInicioActualStr = FechaHelper::aIso($ausencia->fecha_inicio);
        $fechaFinActualStr = FechaHelper::aIso($ausencia->fecha_fin);
        $nuevaFechaInicioTrim = trim((string) ($nuevaFechaInicio ?? '')) !== ''
            ? trim((string) $nuevaFechaInicio)
            : $fechaInicioActualStr;
        $nuevaFechaFinTrim = trim($nuevaFechaFin);

        $nuevaFechaInicioObj = DateTimeImmutable::createFromFormat('!Y-m-d', $nuevaFechaInicioTrim);
        $fechaFinActualObj = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaFinActualStr);
        $nuevaFechaFinObj = DateTimeImmutable::createFromFormat('!Y-m-d', $nuevaFechaFinTrim);

        if (
            !$nuevaFechaInicioObj instanceof DateTimeImmutable
            || !$fechaFinActualObj instanceof DateTimeImmutable
            || !$nuevaFechaFinObj instanceof DateTimeImmutable
        ) {
            throw new InvalidArgumentException('Las fechas de extensión indicadas no tienen un formato válido.', 422);
        }

        if ($nuevaFechaFinObj < $nuevaFechaInicioObj) {
            throw new InvalidArgumentException('La nueva fecha fin debe ser mayor o igual a la nueva fecha inicio.', 422);
        }

        if ($nuevaFechaFinObj <= $fechaFinActualObj) {
            throw new InvalidArgumentException('La nueva fecha fin debe ser posterior a la fecha de culminación actual del reposo.', 422);
        }

        $documentoOpcionalId = ($documentoIvssId !== null && $documentoIvssId > 0) ? $documentoIvssId : null;

        $diasExtension = (int) $nuevaFechaInicioObj->diff($nuevaFechaFinObj)->days + 1;
        $diasAgregados = max(1, (int) $fechaFinActualObj->diff($nuevaFechaFinObj)->days);

        $vacacionesSolapadas = $this->buscarVacacionesSolapadasPorAusencia(
            $ausenciaId,
            $nuevaFechaInicioTrim,
            $nuevaFechaFinTrim,
            $vacacionesService
        );
        if ($vacacionesSolapadas !== [] && !$confirmarInterrupcionVacaciones) {
            throw new InvalidArgumentException(
                'La extensión del reposo se cruza con vacaciones activas y requiere confirmación para suspenderlas.',
                409
            );
        }

        DB::connection()->transaction(function () use (
            $ausencia,
            $ausenciaId,
            $nuevaFechaInicioTrim,
            $nuevaFechaFinTrim,
            $diasExtension,
            $observacion,
            $documentoOpcionalId,
            $vacacionesService,
            $vacacionesSolapadas
        ): void {
            $ausencia->fill([
                'fecha_inicio' => $nuevaFechaInicioTrim,
                'fecha_fin' => $nuevaFechaFinTrim,
                'dias_ausencia' => $diasExtension,
            ]);
            $ausencia->save();

            $this->registrarHistorialAusencia(
                $ausenciaId,
                self::EVENTO_EXTENSION,
                $nuevaFechaInicioTrim,
                $nuevaFechaFinTrim,
                $diasExtension,
                trim($observacion) !== '' ? trim($observacion) : 'Prórroga de reposo médico',
                $documentoOpcionalId
            );

            if ($vacacionesSolapadas !== []) {
                $detalleRep = DetalleReposoModel::query()->where('ausencia_id', $ausenciaId)->first(['dtreposo_id']);
                if ($detalleRep instanceof DetalleReposoModel) {
                    $vacacionesService->reintegrarVacacionesPorReposo(
                        (int) $ausencia->empleado_id,
                        $nuevaFechaInicioTrim,
                        $nuevaFechaFinTrim,
                        (int) $detalleRep->dtreposo_id
                    );
                }
            }
        });

        $resumenActualizado = $this->resumenRepososEmpleado((int) $ausencia->empleado_id, $ausenciaId);

        return [
            'ausencia_id' => $ausenciaId,
            'fecha_inicio' => $nuevaFechaInicioTrim,
            'fecha_fin' => $nuevaFechaFinTrim,
            'dias_ausencia' => $diasExtension,
            'dias_agregados' => $diasAgregados,
            'vacaciones_suspendidas' => count($vacacionesSolapadas),
            'extensiones_actuales' => $resumenActualizado['extensiones_actuales'],
            'total_reposos_caso' => $resumenActualizado['total_reposos_caso'],
            'total_reposos_empleado' => $resumenActualizado['total_reposos_empleado'],
            'debe_abrir_expediente_medico' => $resumenActualizado['debe_abrir_expediente_medico'],
        ];
    }
}

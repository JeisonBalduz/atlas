<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Asistencia\AusenciaJustificadaModel;
use App\Model\Asistencia\DetallePermisoModel;
use App\Model\Asistencia\DetalleReposoModel;
use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as DB;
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
     * Verifica si un empleado tiene un reposo médico activo en la fecha dada (`YYYY-MM-DD`).
     *
     * @return array{activo: bool, ausencia_id: int, fecha_inicio: string, fecha_fin: string, tipo_reposo: string}|null
     */
    public function obtenerReposoActivoEnFecha(int $empleadoId, string $fecha): ?array
    {
        if ($empleadoId <= 0 || trim($fecha) === '') {
            return null;
        }

        $fila = DB::table('ausencia_justificada')
            ->leftJoin('detalle_reposo', 'detalle_reposo.ausencia_id', '=', 'ausencia_justificada.ausencia_id')
            ->leftJoin('tipo_reposos', 'tipo_reposos.tpreposo_id', '=', 'detalle_reposo.tpreposo_id')
            ->where('ausencia_justificada.empleado_id', $empleadoId)
            ->where('ausencia_justificada.tipo_ausencia', 2)
            ->where('ausencia_justificada.fecha_inicio', '<=', $fecha)
            ->where('ausencia_justificada.fecha_fin', '>=', $fecha)
            ->orderByDesc('ausencia_justificada.fecha_fin')
            ->first([
                'ausencia_justificada.ausencia_id',
                'ausencia_justificada.fecha_inicio',
                'ausencia_justificada.fecha_fin',
                'tipo_reposos.reposo',
            ]);

        if ($fila === null) {
            return null;
        }

        return [
            'activo' => true,
            'ausencia_id' => (int) $fila->ausencia_id,
            'fecha_inicio' => substr((string) $fila->fecha_inicio, 0, 10),
            'fecha_fin' => substr((string) $fila->fecha_fin, 0, 10),
            'tipo_reposo' => (string) ($fila->reposo ?? 'Reposo médico'),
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
    public function obtenerReposoBloqueanteParaVacaciones(
        int $empleadoId,
        ?string $fechaInicioVacacion = null,
        ?string $fechaFinVacacion = null
    ): ?array {
        if ($empleadoId <= 0) {
            return null;
        }

        $fechaHoy = date('Y-m-d');
        $inicioVacacion = trim((string) $fechaInicioVacacion);
        $finVacacion = trim((string) $fechaFinVacacion);
        $tieneRangoVacacion = $inicioVacacion !== '' && $finVacacion !== '';

        $filaReposo = DB::table('ausencia_justificada')
            ->leftJoin('detalle_reposo', 'detalle_reposo.ausencia_id', '=', 'ausencia_justificada.ausencia_id')
            ->leftJoin('tipo_reposos', 'tipo_reposos.tpreposo_id', '=', 'detalle_reposo.tpreposo_id')
            ->where('ausencia_justificada.empleado_id', $empleadoId)
            ->where('ausencia_justificada.tipo_ausencia', 2)
            ->where('ausencia_justificada.fecha_fin', '>=', $fechaHoy)
            ->where(static function ($consultaReposo) use ($fechaHoy, $tieneRangoVacacion, $inicioVacacion, $finVacacion): void {
                $consultaReposo->where(static function ($reposoVigente) use ($fechaHoy): void {
                    $reposoVigente->where('ausencia_justificada.fecha_inicio', '<=', $fechaHoy)
                        ->where('ausencia_justificada.fecha_fin', '>=', $fechaHoy);
                });

                if ($tieneRangoVacacion) {
                    $consultaReposo->orWhere(static function ($reposoSolapado) use ($inicioVacacion, $finVacacion): void {
                        $reposoSolapado->where('ausencia_justificada.fecha_inicio', '<=', $finVacacion)
                            ->where('ausencia_justificada.fecha_fin', '>=', $inicioVacacion);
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

        $fechaFinIso = substr((string) $filaReposo->fecha_fin, 0, 10);
        $marcaFin = strtotime($fechaFinIso);

        return [
            'activo' => true,
            'ausencia_id' => (int) $filaReposo->ausencia_id,
            'fecha_inicio' => substr((string) $filaReposo->fecha_inicio, 0, 10),
            'fecha_fin' => $fechaFinIso,
            'fecha_fin_visual' => $marcaFin !== false ? date('d-m-Y', $marcaFin) : $fechaFinIso,
            'tipo_reposo' => (string) ($filaReposo->reposo ?? 'Reposo médico'),
        ];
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

        $filasHistorial = DB::table('historial_ausencias AS ha')
            ->leftJoin('documentos AS doc', 'doc.documentos_id', '=', 'ha.documento_id')
            ->leftJoin('tipo_documentos AS tdoc', 'tdoc.tpdocumentos_id', '=', 'doc.tipo_documento_id')
            ->where('ha.ausencia_id', $ausenciaId)
            ->orderBy('ha.fecha_registro', 'asc')
            ->orderBy('ha.historial_ausencia_id', 'asc')
            ->get([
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

        $resultado = [];
        foreach ($filasHistorial as $eventoHistorial) {
            $fechaInicioIso = substr((string) ($eventoHistorial->fecha_inicio ?? ''), 0, 10);
            $fechaFinIso = substr((string) ($eventoHistorial->fecha_fin ?? ''), 0, 10);
            $fechaRegCruda = (string) ($eventoHistorial->fecha_registro ?? '');
            $marcaReg = $fechaRegCruda !== '' ? strtotime($fechaRegCruda) : false;
            $documentoId = isset($eventoHistorial->documento_id) ? (int) $eventoHistorial->documento_id : 0;

            $resultado[] = [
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

        return $resultado;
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
     * Extiende la fecha de culminación de un reposo médico existente, registra la prórroga en `historial_ausencias`
     * con su documento IVSS obligatorio y reintegra vacaciones si la extensión alcanza un período vacacional aprobado.
     *
     * @return array{ausencia_id: int, fecha_fin: string, dias_ausencia: int, dias_agregados: int, vacaciones_suspendidas: int}
     */
    public function extenderReposo(
        int $ausenciaId,
        string $nuevaFechaFin,
        string $observacion,
        int $documentoIvssId,
        VacacionesService $vacacionesService,
        bool $confirmarInterrupcionVacaciones = false
    ): array {
        $ausencia = AusenciaJustificadaModel::query()->find($ausenciaId);
        if (!$ausencia instanceof AusenciaJustificadaModel) {
            throw new InvalidArgumentException('Ausencia justificada no encontrada.', 404);
        }

        if ((int) $ausencia->tipo_ausencia !== 2) {
            throw new InvalidArgumentException('Únicamente los reposos médicos admiten prórroga con soporte IVSS.', 422);
        }

        $fechaInicioStr = $ausencia->fecha_inicio instanceof \DateTimeInterface
            ? $ausencia->fecha_inicio->format('Y-m-d')
            : substr((string) $ausencia->fecha_inicio, 0, 10);
        $fechaFinActualStr = $ausencia->fecha_fin instanceof \DateTimeInterface
            ? $ausencia->fecha_fin->format('Y-m-d')
            : substr((string) $ausencia->fecha_fin, 0, 10);

        $fechaInicioObj = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaInicioStr);
        $fechaFinActualObj = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaFinActualStr);
        $nuevaFechaFinTrim = trim($nuevaFechaFin);
        $nuevaFechaFinObj = DateTimeImmutable::createFromFormat('!Y-m-d', $nuevaFechaFinTrim);

        if (!$fechaInicioObj instanceof DateTimeImmutable || !$fechaFinActualObj instanceof DateTimeImmutable || !$nuevaFechaFinObj instanceof DateTimeImmutable) {
            throw new InvalidArgumentException('La nueva fecha fin indicada no tiene un formato válido.', 422);
        }

        if ($nuevaFechaFinObj <= $fechaFinActualObj) {
            throw new InvalidArgumentException('La nueva fecha fin debe ser posterior a la fecha de culminación actual del reposo.', 422);
        }

        if ($documentoIvssId <= 0) {
            throw new InvalidArgumentException('Es obligatorio adjuntar la Constancia del IVSS para extender el reposo.', 422);
        }

        $diasTotales = (int) $fechaInicioObj->diff($nuevaFechaFinObj)->days + 1;
        $diasAgregados = max(1, $diasTotales - (int) $ausencia->dias_ausencia);

        $vacacionesSolapadas = $this->buscarVacacionesSolapadasPorAusencia(
            $ausenciaId,
            $fechaInicioStr,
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
            $fechaInicioStr,
            $nuevaFechaFinTrim,
            $diasTotales,
            $observacion,
            $documentoIvssId,
            $vacacionesService,
            $vacacionesSolapadas
        ): void {
            $ausencia->fill([
                'fecha_fin' => $nuevaFechaFinTrim,
                'dias_ausencia' => $diasTotales,
            ]);
            $ausencia->save();

            $this->registrarHistorialAusencia(
                $ausenciaId,
                self::EVENTO_EXTENSION,
                $fechaInicioStr,
                $nuevaFechaFinTrim,
                $diasTotales,
                trim($observacion) !== '' ? trim($observacion) : 'Prórroga de reposo médico con soporte IVSS',
                $documentoIvssId
            );

            if ($vacacionesSolapadas !== []) {
                $detalleRep = DetalleReposoModel::query()->where('ausencia_id', $ausenciaId)->first(['dtreposo_id']);
                if ($detalleRep instanceof DetalleReposoModel) {
                    $vacacionesService->reintegrarVacacionesPorReposo(
                        (int) $ausencia->empleado_id,
                        $fechaInicioStr,
                        $nuevaFechaFinTrim,
                        (int) $detalleRep->dtreposo_id
                    );
                }
            }
        });

        return [
            'ausencia_id' => $ausenciaId,
            'fecha_fin' => $nuevaFechaFinTrim,
            'dias_ausencia' => $diasTotales,
            'dias_agregados' => $diasAgregados,
            'vacaciones_suspendidas' => count($vacacionesSolapadas),
        ];
    }
}

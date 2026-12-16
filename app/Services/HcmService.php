<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Beneficios\DetalleHcmModel;
use App\Model\Beneficios\HcmHistorialModel;
use Illuminate\Database\Capsule\Manager as DB;
use InvalidArgumentException;

/**
 * Servicio central del módulo HCM (Hospitalización, Cirugía y Maternidad).
 *
 * Cubre:
 * - Fase 1: Métricas reales, listado agrupado por titular y consulta de familiares.
 * - Fase 2: Registro por lote con bloqueo de duplicados y sincronización al Expediente.
 * - Fase 3: Flujo Caracas (INCORPORADO / EXCLUIDO con documento obligatorio) e Historial inmutable.
 * - Fase 4: Módulo de Exclusión con validación de recaudos por motivo.
 * - Fase 5: Validación cruzada de estatus INCORPORADO para el módulo de Beneficios.
 * - Fase 6: Verificación documental previa en Expediente y matriz de reglas por parentesco/edad/estado civil.
 */
final class HcmService
{
    public const ETIQUETAS_ESTATUS = [
        DetalleHcmModel::ESTATUS_PENDIENTE_INCORPORACION => 'Pendiente Incorporación',
        DetalleHcmModel::ESTATUS_INCORPORADO => 'Incorporado',
        DetalleHcmModel::ESTATUS_PENDIENTE_EXCLUSION => 'Pendiente Exclusión',
        DetalleHcmModel::ESTATUS_EXCLUIDO => 'Excluido',
    ];

    public const MOTIVOS_EXCLUSION = [
        'DIVORCIO' => 'Divorcio (Cónyuge / Matrimonio)',
        'DISOLUCION_UNION_ESTABLE' => 'Fin de Unión Estable de Hecho',
        'FAMILIAR' => 'Exclusión de Familiar (Hijo, Padre, Madre u otro)',
        'JUBILACION' => 'Jubilación / Egreso',
        'OTRO' => 'Otro motivo administrativo',
    ];

    /**
     * Calcula los contadores globales por estatus directamente desde `public.detalle_hcm`.
     *
     * @return array{incorporados: int, pendientes_incorporacion: int, pendientes_exclusion: int, excluidos: int, total: int}
     */
    public function resumenMetricas(): array
    {
        $conteos = DB::table('detalle_hcm')
            ->selectRaw('estatus, COUNT(*) AS total')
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
                    'todos_registros' => [],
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

            $nombreAfiliado = CatalogosService::formatearNombre(
                (string) ($f['afiliado_pnombre'] ?? ''),
                (string) ($f['afiliado_snombre'] ?? ''),
                (string) ($f['afiliado_papellido'] ?? ''),
                (string) ($f['afiliado_sapellido'] ?? '')
            );

            $grupos[$empId]['todos_registros'][] = [
                'dthcm_id' => (int) $f['dthcm_id'],
                'familia_id' => $f['familia_id'] !== null ? (int) $f['familia_id'] : null,
                'nombre_completo' => $nombreAfiliado,
                'tipo_afiliacion' => (string) ($f['tipo_afiliacion'] ?? ($f['parentesco'] ?? 'Titular Principal')),
                'lote_codigo' => (string) ($f['lote_codigo'] ?? ''),
                'estatus' => $est,
                'estatus_label' => self::ETIQUETAS_ESTATUS[$est] ?? $est,
            ];

            if ($f['familia_id'] === null) {
                $grupos[$empId]['dthcm_id'] = (int) $f['dthcm_id'];
                $grupos[$empId]['estatus'] = $est;
                $grupos[$empId]['estatus_label'] = self::ETIQUETAS_ESTATUS[$est] ?? $est;
                $grupos[$empId]['lote_codigo'] = (string) ($f['lote_codigo'] ?? '');
                $grupos[$empId]['fecha_ingreso'] = (string) ($f['fecha_ingreso'] ?? '');
            } else {
                $grupos[$empId]['familiares_hcm'][] = [
                    'dthcm_id' => (int) $f['dthcm_id'],
                    'familia_id' => (int) $f['familia_id'],
                    'persona_id' => (int) $f['persona_id'],
                    'nombre_completo' => $nombreAfiliado,
                    'cedula' => CatalogosService::formatearCedula($f['afiliado_nacionalidad'] ?? 'V', $f['afiliado_cedula'] ?? ''),
                    'parentesco_id' => $f['parentesco_id'] !== null ? (int) $f['parentesco_id'] : null,
                    'parentesco' => (string) ($f['parentesco'] ?? ($f['tipo_afiliacion'] ?? 'Familiar')),
                    'lote_codigo' => (string) ($f['lote_codigo'] ?? ''),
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
     * Devuelve la ficha básica del empleado, sus familiares registrados y la evaluación
     * inteligente de reglas de negocio + documentos ya cargados en Expediente (Fase 6).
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
                'e.estatus_id',
                'p.estado_civil_id',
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
        $estadoCivilId = (int) ($emp['estado_civil_id'] ?? 0);
        $estatusLaboralId = (int) ($emp['estatus_id'] ?? 0);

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

        $personaIds = [$personaTitularId];
        foreach ($familiaresRows as $rowObj) {
            $personaIds[] = (int) $rowObj->persona_id;
        }
        $docsVigentesPorPersona = $this->obtenerMapaDocumentosVigentes(array_values(array_unique($personaIds)));

        $docsTitular = $docsVigentesPorPersona[$personaTitularId] ?? [];
        $recaudosTitular = $this->evaluarRecaudosTitular($personaTitularId, $estatusLaboralId, $docsTitular);

        $familiares = [];
        foreach ($familiaresRows as $rowObj) {
            $r = (array) $rowObj;
            $pId = (int) $r['persona_id'];
            $fId = (int) $r['familia_id'];
            $parentescoId = $r['parentesco_id'] !== null ? (int) $r['parentesco_id'] : 0;
            $hcmExistente = $registrosHcmPorPersona->get($pId);
            $edad = $this->calcularEdad($r['fecha_nacimiento'] ?? null);

            $evaluacion = $this->evaluarReglasYDocumentosFamiliar(
                familiaId: $fId,
                personaFamiliarId: $pId,
                parentescoId: $parentescoId,
                edad: $edad,
                estadoCivilTitularId: $estadoCivilId,
                personaTitularId: $personaTitularId,
                docsFamiliar: $docsVigentesPorPersona[$pId] ?? [],
                docsTitular: $docsTitular,
            );

            $familiares[] = [
                'familia_id' => $fId,
                'persona_id' => $pId,
                'parentesco_id' => $parentescoId > 0 ? $parentescoId : null,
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
                'bloqueado_regla' => $evaluacion['bloqueado'],
                'motivo_bloqueo' => $evaluacion['motivo_bloqueo'],
                'recaudos' => $evaluacion['recaudos'],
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
                'estado_civil_id' => $estadoCivilId,
                'estado_civil' => (string) ($emp['estado_civil'] ?? ''),
                'estatus_laboral' => (string) ($emp['estatus_laboral'] ?? ''),
                'es_jubilado' => $estatusLaboralId === 6,
                'hcm_estatus' => $hcmTitular !== null ? (string) $hcmTitular->estatus : null,
                'hcm_estatus_label' => $hcmTitular !== null
                    ? (self::ETIQUETAS_ESTATUS[(string) $hcmTitular->estatus] ?? (string) $hcmTitular->estatus)
                    : null,
                'recaudos' => $recaudosTitular,
            ],
            'familiares' => $familiares,
        ];
    }

    /**
     * Busca un tipo documental en `public.tipo_documentos` por coincidencia de palabras clave.
     *
     * @param list<string> $palabras
     */
    public function resolverTipoDocumentoPorNombre(array $palabras, int $fallbackId = 18): int
    {
        $filas = DB::table('tipo_documentos')->orderBy('tpdocumentos_id')->get(['tpdocumentos_id', 'tipo_documentos']);
        foreach ($filas as $fila) {
            $texto = mb_strtolower((string) $fila->tipo_documentos, 'UTF-8');
            $coincideTodas = true;
            foreach ($palabras as $palabra) {
                if (!str_contains($texto, mb_strtolower($palabra, 'UTF-8'))) {
                    $coincideTodas = false;
                    break;
                }
            }
            if ($coincideTodas) {
                return (int) $fila->tpdocumentos_id;
            }
        }

        return $fallbackId;
    }

    /**
     * Guarda y vincula un documento HCM directamente en el Expediente del empleado (`public.documentos`).
     *
     * @param array<string, mixed>|null $archivo
     */
    public function registrarDocumentoExpediente(
        ?GestorDocumentos $gestorDocumentos,
        ?array $archivo,
        int $tipoDocumentoId,
        int $empleadoId,
        ?int $familiaId = null,
        bool $esSubidaHttp = true,
    ): ?int {
        if ($archivo === null || !isset($archivo['error']) || (int) $archivo['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($gestorDocumentos === null) {
            throw new InvalidArgumentException('El servicio de gestión documental (Expediente) no está disponible.', 500);
        }

        $documento = $gestorDocumentos->subir($archivo, $tipoDocumentoId, $empleadoId, $familiaId, $esSubidaHttp);
        return (int) $documento->documentos_id;
    }

    /**
     * Fase 2 + Fase 6: Registra un lote de incorporación HCM validando duplicados,
     * reglas de parentesco/edad/estado civil y documentos previos o recién adjuntados.
     *
     * @param array<string, mixed> $datos
     * @param array<string, mixed>|null $archivoSoporte
     * @param array<string, array<string, mixed>> $archivosRecaudos Mapa `clave_recaudo => $_FILES item`
     * @return array{lote_codigo: string, total_registrados: int, registros: list<array<string, mixed>>, resumen: array<string, int>}
     */
    public function registrarLoteIncorporacion(
        array $datos,
        ?int $usuarioId = null,
        ?GestorDocumentos $gestorDocumentos = null,
        ?array $archivoSoporte = null,
        array $archivosRecaudos = [],
        bool $esSubidaHttp = true,
    ): array {
        $empleadoId = isset($datos['empleado_id']) && is_numeric($datos['empleado_id'])
            ? (int) $datos['empleado_id']
            : 0;
        if ($empleadoId <= 0) {
            throw new InvalidArgumentException('Debes seleccionar un trabajador titular válido.', 422);
        }

        $incluirTitular = !empty($datos['incluir_titular'])
            && !in_array(strtolower((string) $datos['incluir_titular']), ['0', 'false', 'no'], true);

        $familiaresIdsRaw = $datos['familiares_ids'] ?? [];
        if (is_string($familiaresIdsRaw)) {
            $decodificado = json_decode($familiaresIdsRaw, true);
            $familiaresIdsRaw = is_array($decodificado)
                ? $decodificado
                : array_filter(array_map('trim', explode(',', $familiaresIdsRaw)));
        }
        $familiaresIds = [];
        if (is_array($familiaresIdsRaw)) {
            foreach ($familiaresIdsRaw as $fId) {
                if (is_numeric($fId) && (int) $fId > 0) {
                    $familiaresIds[(int) $fId] = (int) $fId;
                }
            }
        }
        $familiaresIds = array_values($familiaresIds);

        if (!$incluirTitular && $familiaresIds === []) {
            throw new InvalidArgumentException('Selecciona al menos al titular o a uno o más familiares para registrar la solicitud HCM.', 422);
        }

        $fichaCompleta = $this->listarFamiliaresDeEmpleado($empleadoId);
        if ($fichaCompleta === null) {
            throw new InvalidArgumentException('El trabajador seleccionado no existe en el sistema.', 404);
        }

        $titularInfo = $fichaCompleta['titular'];
        $familiaresMapa = [];
        foreach ($fichaCompleta['familiares'] as $famInfo) {
            $familiaresMapa[(int) $famInfo['familia_id']] = $famInfo;
        }

        $integrantes = [];
        $recaudosFaltantesPorSubir = [];

        if ($incluirTitular) {
            $integrantes[] = [
                'persona_id' => (int) $titularInfo['persona_id'],
                'familia_id' => null,
                'tipo_afiliacion' => 'Titular Principal',
                'nombre' => (string) $titularInfo['nombre_completo'],
                'recaudos' => $titularInfo['recaudos'] ?? [],
            ];
        }

        foreach ($familiaresIds as $fId) {
            if (!isset($familiaresMapa[$fId])) {
                throw new InvalidArgumentException('Uno o más familiares seleccionados no pertenecen al trabajador indicado.', 422);
            }
            $famInfo = $familiaresMapa[$fId];
            if (!empty($famInfo['bloqueado_regla'])) {
                throw new InvalidArgumentException(
                    "No se puede incorporar a {$famInfo['nombre_completo']} ({$famInfo['parentesco']}): {$famInfo['motivo_bloqueo']}",
                    422
                );
            }
            $integrantes[] = [
                'persona_id' => (int) $famInfo['persona_id'],
                'familia_id' => $fId,
                'tipo_afiliacion' => (string) $famInfo['parentesco'],
                'nombre' => (string) $famInfo['nombre_completo'],
                'recaudos' => $famInfo['recaudos'] ?? [],
            ];
        }

        // Validación estricta de duplicados (PENDIENTE_INCORPORACION, INCORPORADO o PENDIENTE_EXCLUSION)
        $personaIds = array_column($integrantes, 'persona_id');
        $duplicados = DB::table('detalle_hcm')
            ->whereIn('persona_id', $personaIds)
            ->whereIn('estatus', DetalleHcmModel::ESTATUS_ACTIVOS_EN_PROCESO)
            ->get(['persona_id', 'estatus'])
            ->keyBy('persona_id');

        if ($duplicados->isNotEmpty()) {
            $mensajesDup = [];
            foreach ($integrantes as $item) {
                $dup = $duplicados->get($item['persona_id']);
                if ($dup !== null) {
                    $etiquetaEst = self::ETIQUETAS_ESTATUS[(string) $dup->estatus] ?? (string) $dup->estatus;
                    $mensajesDup[] = "{$item['nombre']} ({$etiquetaEst})";
                }
            }
            throw new InvalidArgumentException(
                'No se puede duplicar el registro en HCM. Ya se encuentran activos o en proceso: ' . implode(', ', $mensajesDup) . '.',
                422
            );
        }

        // Validación de recaudos obligatorios faltantes (Fase 6)
        $nombresFaltantes = [];
        foreach ($integrantes as $item) {
            foreach ($item['recaudos'] as $recaudo) {
                if (!empty($recaudo['cargado']) || empty($recaudo['obligatorio'])) {
                    continue;
                }
                $clave = (string) $recaudo['clave'];
                $archivoAdjunto = $archivosRecaudos[$clave] ?? null;
                $tieneArchivo = is_array($archivoAdjunto)
                    && isset($archivoAdjunto['error'])
                    && (int) $archivoAdjunto['error'] !== UPLOAD_ERR_NO_FILE;

                if (!$tieneArchivo) {
                    $nombresFaltantes[] = "{$recaudo['etiqueta']} ({$item['nombre']})";
                } else {
                    $recaudosFaltantesPorSubir[$clave] = [
                        'archivo' => $archivoAdjunto,
                        'tipo_documento_id' => (int) $recaudo['tipo_documento_id'],
                        'familia_id' => $recaudo['para_titular'] ? null : $item['familia_id'],
                    ];
                }
            }
        }

        if ($nombresFaltantes !== []) {
            throw new InvalidArgumentException(
                'Faltan documentos obligatorios en el Expediente para completar la incorporación HCM: ' . implode(', ', $nombresFaltantes) . '.',
                422
            );
        }

        // Subir todos los recaudos faltantes adjuntados directamente al Expediente
        foreach ($recaudosFaltantesPorSubir as $subida) {
            $this->registrarDocumentoExpediente(
                $gestorDocumentos,
                $subida['archivo'],
                $subida['tipo_documento_id'],
                $empleadoId,
                $subida['familia_id'],
                $esSubidaHttp
            );
        }

        $observaciones = trim((string) ($datos['observaciones'] ?? ''));
        $observaciones = $observaciones !== '' ? $observaciones : null;

        $documentoSoporteId = null;
        if ($archivoSoporte !== null && isset($archivoSoporte['error']) && (int) $archivoSoporte['error'] !== UPLOAD_ERR_NO_FILE) {
            $tipoDocSoporte = $this->resolverTipoDocumentoPorNombre(['hcm', 'incorporación'], 18);
            $documentoSoporteId = $this->registrarDocumentoExpediente(
                $gestorDocumentos,
                $archivoSoporte,
                $tipoDocSoporte,
                $empleadoId,
                null,
                $esSubidaHttp
            );
        }

        $loteCodigo = 'HCM-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
        $ahora = date('Y-m-d H:i:s');
        $hoy = date('Y-m-d');
        $creados = [];

        DB::transaction(static function () use (
            $integrantes,
            $empleadoId,
            $loteCodigo,
            $documentoSoporteId,
            $observaciones,
            $usuarioId,
            $ahora,
            $hoy,
            &$creados
        ): void {
            foreach ($integrantes as $item) {
                $registro = DetalleHcmModel::query()->create([
                    'empleado_id' => $empleadoId,
                    'persona_id' => $item['persona_id'],
                    'familia_id' => $item['familia_id'],
                    'lote_codigo' => $loteCodigo,
                    'estatus' => DetalleHcmModel::ESTATUS_PENDIENTE_INCORPORACION,
                    'fecha_ingreso' => $hoy,
                    'tipo_afiliacion' => $item['tipo_afiliacion'],
                    'documento_id' => $documentoSoporteId,
                    'observaciones' => $observaciones,
                    'usuario_registro_id' => $usuarioId,
                    'creado_en' => $ahora,
                    'actualizado_en' => $ahora,
                ]);

                HcmHistorialModel::query()->create([
                    'dthcm_id' => (int) $registro->dthcm_id,
                    'empleado_id' => $empleadoId,
                    'persona_id' => $item['persona_id'],
                    'estatus_anterior' => null,
                    'estatus_nuevo' => DetalleHcmModel::ESTATUS_PENDIENTE_INCORPORACION,
                    'accion' => HcmHistorialModel::ACCION_SOLICITUD_INCORPORACION,
                    'motivo' => "Solicitud de incorporación en lote {$loteCodigo} ({$item['tipo_afiliacion']})",
                    'observaciones' => $observaciones,
                    'documento_id' => $documentoSoporteId,
                    'usuario_id' => $usuarioId,
                    'fecha_evento' => $ahora,
                ]);

                $creados[] = [
                    'dthcm_id' => (int) $registro->dthcm_id,
                    'persona_id' => $item['persona_id'],
                    'familia_id' => $item['familia_id'],
                    'nombre' => $item['nombre'],
                    'tipo_afiliacion' => $item['tipo_afiliacion'],
                    'estatus' => DetalleHcmModel::ESTATUS_PENDIENTE_INCORPORACION,
                ];
            }
        });

        return [
            'lote_codigo' => $loteCodigo,
            'total_registrados' => count($creados),
            'registros' => $creados,
            'resumen' => $this->resumenMetricas(),
        ];
    }

    /**
     * Fase 3: Confirma incorporación (`PENDIENTE_INCORPORACION` -> `INCORPORADO`) o exclusión
     * (`PENDIENTE_EXCLUSION` -> `EXCLUIDO`) exigiendo obligatoriamente el documento de respaldo de Caracas.
     *
     * @param array<string, mixed>|null $archivoCaracas
     * @return array{actualizados: int, estatus_nuevo: string, documento_id: int, resumen: array<string, int>}
     */
    public function cambiarEstatusCaracas(
        int $dthcmId,
        string $nuevoEstatus,
        ?int $usuarioId = null,
        ?GestorDocumentos $gestorDocumentos = null,
        ?array $archivoCaracas = null,
        ?string $observaciones = null,
        bool $aplicarAlLote = false,
        bool $esSubidaHttp = true,
    ): array {
        $nuevoEstatus = strtoupper(trim($nuevoEstatus));
        if (!in_array($nuevoEstatus, [DetalleHcmModel::ESTATUS_INCORPORADO, DetalleHcmModel::ESTATUS_EXCLUIDO], true)) {
            throw new InvalidArgumentException('Solo se permite confirmar estatus INCORPORADO o EXCLUIDO con respuesta de Caracas.', 422);
        }

        $registro = DetalleHcmModel::query()->find($dthcmId);
        if (!$registro instanceof DetalleHcmModel) {
            throw new InvalidArgumentException("El registro HCM #{$dthcmId} no existe.", 404);
        }

        $estatusEsperado = $nuevoEstatus === DetalleHcmModel::ESTATUS_INCORPORADO
            ? DetalleHcmModel::ESTATUS_PENDIENTE_INCORPORACION
            : DetalleHcmModel::ESTATUS_PENDIENTE_EXCLUSION;

        if ($registro->estatus !== $estatusEsperado) {
            $etActual = self::ETIQUETAS_ESTATUS[$registro->estatus] ?? $registro->estatus;
            $etEsperado = self::ETIQUETAS_ESTATUS[$estatusEsperado] ?? $estatusEsperado;
            throw new InvalidArgumentException(
                "Transición no permitida: el registro está en '{$etActual}' y se requiere '{$etEsperado}' para pasar a '" . (self::ETIQUETAS_ESTATUS[$nuevoEstatus] ?? $nuevoEstatus) . "'.",
                422
            );
        }

        // Documento obligatorio de Caracas
        if ($archivoCaracas === null || !isset($archivoCaracas['error']) || (int) $archivoCaracas['error'] === UPLOAD_ERR_NO_FILE) {
            $tipoRequerido = $nuevoEstatus === DetalleHcmModel::ESTATUS_INCORPORADO
                ? 'documento de confirmación de incorporación enviado por Caracas'
                : 'documento de notificación de exclusión enviado por Caracas';
            throw new InvalidArgumentException(
                "Es obligatorio adjuntar el {$tipoRequerido} para cambiar el estatus.",
                422
            );
        }

        $tipoDocId = $nuevoEstatus === DetalleHcmModel::ESTATUS_INCORPORADO
            ? $this->resolverTipoDocumentoPorNombre(['confirmación', 'incorporación', 'hcm'], 18)
            : $this->resolverTipoDocumentoPorNombre(['notificación', 'exclusión', 'hcm'], 19);

        $documentoId = $this->registrarDocumentoExpediente(
            $gestorDocumentos,
            $archivoCaracas,
            $tipoDocId,
            (int) $registro->empleado_id,
            $registro->familia_id !== null ? (int) $registro->familia_id : null,
            $esSubidaHttp
        );

        if ($documentoId === null) {
            throw new InvalidArgumentException('No se pudo registrar el documento de Caracas en el Expediente.', 422);
        }

        $objetivos = [$registro];
        if ($aplicarAlLote && !empty($registro->lote_codigo)) {
            $objetivos = DetalleHcmModel::query()
                ->where('empleado_id', (int) $registro->empleado_id)
                ->where('lote_codigo', $registro->lote_codigo)
                ->where('estatus', $estatusEsperado)
                ->get()
                ->all();
        }

        $accionHistorial = $nuevoEstatus === DetalleHcmModel::ESTATUS_INCORPORADO
            ? HcmHistorialModel::ACCION_APROBACION_CARACAS
            : HcmHistorialModel::ACCION_CONFIRMACION_EXCLUSION_CARACAS;

        $motivoHistorial = $nuevoEstatus === DetalleHcmModel::ESTATUS_INCORPORADO
            ? 'Confirmación de incorporación HCM recibida de Caracas'
            : 'Confirmación de exclusión HCM recibida de Caracas';

        $obsLimpia = trim((string) ($observaciones ?? ''));
        $obsLimpia = $obsLimpia !== '' ? $obsLimpia : null;
        $ahora = date('Y-m-d H:i:s');

        DB::transaction(static function () use (
            $objetivos,
            $nuevoEstatus,
            $documentoId,
            $accionHistorial,
            $motivoHistorial,
            $obsLimpia,
            $usuarioId,
            $ahora
        ): void {
            /** @var DetalleHcmModel $item */
            foreach ($objetivos as $item) {
                $anterior = (string) $item->estatus;
                $item->estatus = $nuevoEstatus;
                $item->documento_id = $documentoId;
                $item->actualizado_en = $ahora;
                if ($obsLimpia !== null) {
                    $item->observaciones = $obsLimpia;
                }
                $item->save();

                HcmHistorialModel::query()->create([
                    'dthcm_id' => (int) $item->dthcm_id,
                    'empleado_id' => (int) $item->empleado_id,
                    'persona_id' => (int) $item->persona_id,
                    'estatus_anterior' => $anterior,
                    'estatus_nuevo' => $nuevoEstatus,
                    'accion' => $accionHistorial,
                    'motivo' => $motivoHistorial,
                    'observaciones' => $obsLimpia,
                    'documento_id' => $documentoId,
                    'usuario_id' => $usuarioId,
                    'fecha_evento' => $ahora,
                ]);
            }
        });

        return [
            'actualizados' => count($objetivos),
            'estatus_nuevo' => $nuevoEstatus,
            'documento_id' => $documentoId,
            'resumen' => $this->resumenMetricas(),
        ];
    }

    /**
     * Fase 4: Solicita la exclusión de un titular o familiar validando recaudos obligatorios según el caso
     * (Divorcio, Unión Estable de Hecho, Otros Familiares o Jubilación) y pasa a `PENDIENTE_EXCLUSION`.
     *
     * @param array<string, mixed>|null $archivoRespaldo
     * @param array<string, mixed>|null $archivoExposicion
     * @return array{dthcm_id: int, estatus_nuevo: string, documento_id: int|null, resumen: array<string, int>}
     */
    public function solicitarExclusion(
        int $dthcmId,
        string $motivoCodigo,
        string $exposicionMotivos,
        ?int $usuarioId = null,
        ?GestorDocumentos $gestorDocumentos = null,
        ?array $archivoRespaldo = null,
        ?array $archivoExposicion = null,
        bool $esSubidaHttp = true,
    ): array {
        $registro = DetalleHcmModel::query()->find($dthcmId);
        if (!$registro instanceof DetalleHcmModel) {
            throw new InvalidArgumentException("El registro HCM #{$dthcmId} no existe.", 404);
        }

        if (!in_array($registro->estatus, [DetalleHcmModel::ESTATUS_INCORPORADO, DetalleHcmModel::ESTATUS_PENDIENTE_INCORPORACION], true)) {
            $etiqueta = self::ETIQUETAS_ESTATUS[$registro->estatus] ?? $registro->estatus;
            throw new InvalidArgumentException("No se puede solicitar exclusión para un registro en estatus '{$etiqueta}'.", 422);
        }

        $motivoCodigo = strtoupper(trim($motivoCodigo));
        if (!isset(self::MOTIVOS_EXCLUSION[$motivoCodigo])) {
            throw new InvalidArgumentException('Selecciona un motivo de exclusión válido.', 422);
        }

        $textoMotivos = trim($exposicionMotivos);
        $tieneArchivoRespaldo = $archivoRespaldo !== null && isset($archivoRespaldo['error']) && (int) $archivoRespaldo['error'] !== UPLOAD_ERR_NO_FILE;
        $tieneArchivoExposicion = $archivoExposicion !== null && isset($archivoExposicion['error']) && (int) $archivoExposicion['error'] !== UPLOAD_ERR_NO_FILE;

        // Validación estricta de recaudos según tipo de exclusión
        if ($motivoCodigo === 'DIVORCIO' && !$tieneArchivoRespaldo) {
            throw new InvalidArgumentException('La exclusión por Divorcio requiere adjuntar obligatoriamente el Acta de Divorcio.', 422);
        }
        if ($motivoCodigo === 'DISOLUCION_UNION_ESTABLE' && !$tieneArchivoRespaldo) {
            throw new InvalidArgumentException('La exclusión por Fin de Unión Estable de Hecho requiere adjuntar el Documento de Disolución.', 422);
        }
        if ($motivoCodigo === 'JUBILACION' && !$tieneArchivoRespaldo) {
            throw new InvalidArgumentException('La exclusión por Jubilación requiere adjuntar la Resolución o Constancia de Jubilación.', 422);
        }
        if ($textoMotivos === '' && !$tieneArchivoExposicion) {
            throw new InvalidArgumentException('Debes redactar o adjuntar la Exposición de Motivos para solicitar la exclusión.', 422);
        }

        $familiaId = $registro->familia_id !== null ? (int) $registro->familia_id : null;
        $docPrincipalId = null;

        if ($tieneArchivoRespaldo) {
            $tipoDocRespaldo = match ($motivoCodigo) {
                'DIVORCIO' => $this->resolverTipoDocumentoPorNombre(['divorcio'], 21),
                'DISOLUCION_UNION_ESTABLE' => $this->resolverTipoDocumentoPorNombre(['disolución', 'unión'], 20),
                'JUBILACION' => $this->resolverTipoDocumentoPorNombre(['jubilación'], 22),
                default => $this->resolverTipoDocumentoPorNombre(['exposición', 'motivos'], 23),
            };
            $docPrincipalId = $this->registrarDocumentoExpediente(
                $gestorDocumentos,
                $archivoRespaldo,
                $tipoDocRespaldo,
                (int) $registro->empleado_id,
                $familiaId,
                $esSubidaHttp
            );
        }

        if ($tieneArchivoExposicion) {
            $tipoDocMotivos = $this->resolverTipoDocumentoPorNombre(['exposición', 'motivos'], 23);
            $docExpId = $this->registrarDocumentoExpediente(
                $gestorDocumentos,
                $archivoExposicion,
                $tipoDocMotivos,
                (int) $registro->empleado_id,
                $familiaId,
                $esSubidaHttp
            );
            $docPrincipalId ??= $docExpId;
        }

        $anterior = (string) $registro->estatus;
        $ahora = date('Y-m-d H:i:s');
        $accion = $motivoCodigo === 'JUBILACION'
            ? HcmHistorialModel::ACCION_EXCLUSION_JUBILACION
            : HcmHistorialModel::ACCION_SOLICITUD_EXCLUSION;

        DB::transaction(static function () use (
            $registro,
            $anterior,
            $motivoCodigo,
            $textoMotivos,
            $docPrincipalId,
            $accion,
            $usuarioId,
            $ahora
        ): void {
            $registro->estatus = DetalleHcmModel::ESTATUS_PENDIENTE_EXCLUSION;
            $registro->motivo_exclusion = $motivoCodigo;
            if ($docPrincipalId !== null) {
                $registro->documento_id = $docPrincipalId;
            }
            $registro->observaciones = $textoMotivos !== '' ? $textoMotivos : $registro->observaciones;
            $registro->actualizado_en = $ahora;
            $registro->save();

            HcmHistorialModel::query()->create([
                'dthcm_id' => (int) $registro->dthcm_id,
                'empleado_id' => (int) $registro->empleado_id,
                'persona_id' => (int) $registro->persona_id,
                'estatus_anterior' => $anterior,
                'estatus_nuevo' => DetalleHcmModel::ESTATUS_PENDIENTE_EXCLUSION,
                'accion' => $accion,
                'motivo' => self::MOTIVOS_EXCLUSION[$motivoCodigo] ?? $motivoCodigo,
                'observaciones' => $textoMotivos !== '' ? $textoMotivos : null,
                'documento_id' => $docPrincipalId,
                'usuario_id' => $usuarioId,
                'fecha_evento' => $ahora,
            ]);
        });

        return [
            'dthcm_id' => (int) $registro->dthcm_id,
            'estatus_nuevo' => DetalleHcmModel::ESTATUS_PENDIENTE_EXCLUSION,
            'documento_id' => $docPrincipalId,
            'resumen' => $this->resumenMetricas(),
        ];
    }

    /**
     * Fase 3: Devuelve el historial cronológico inmutable de todos los eventos HCM de un trabajador
     * y su grupo familiar, incluyendo referencias descargables a los documentos en Expediente.
     *
     * @return list<array<string, mixed>>
     */
    public function obtenerHistorialEmpleado(int $empleadoId): array
    {
        $filas = DB::table('hcm_historial AS hh')
            ->join('personas AS p', 'p.persona_id', '=', 'hh.persona_id')
            ->leftJoin('detalle_hcm AS h', 'h.dthcm_id', '=', 'hh.dthcm_id')
            ->leftJoin('usuarios AS u', 'u.usuario_id', '=', 'hh.usuario_id')
            ->leftJoin('documentos AS d', 'd.documentos_id', '=', 'hh.documento_id')
            ->where('hh.empleado_id', $empleadoId)
            ->orderByDesc('hh.fecha_evento')
            ->orderByDesc('hh.hcm_historial_id')
            ->select([
                'hh.hcm_historial_id',
                'hh.dthcm_id',
                'hh.estatus_anterior',
                'hh.estatus_nuevo',
                'hh.accion',
                'hh.motivo',
                'hh.observaciones',
                'hh.documento_id',
                'hh.fecha_evento',
                'h.tipo_afiliacion',
                'h.lote_codigo',
                'p.primer_nombre',
                'p.segundo_nombre',
                'p.primer_apellido',
                'p.segundo_apellido',
                'u.nombre_usuario',
                'd.nombre_original AS documento_nombre',
            ])
            ->get();

        $resultado = [];
        foreach ($filas as $filaObj) {
            $f = (array) $filaObj;
            $estAnt = $f['estatus_anterior'] !== null ? (string) $f['estatus_anterior'] : null;
            $estNvo = (string) $f['estatus_nuevo'];

            $resultado[] = [
                'hcm_historial_id' => (int) $f['hcm_historial_id'],
                'dthcm_id' => (int) $f['dthcm_id'],
                'afiliado_nombre' => CatalogosService::formatearNombre(
                    (string) ($f['primer_nombre'] ?? ''),
                    (string) ($f['segundo_nombre'] ?? ''),
                    (string) ($f['primer_apellido'] ?? ''),
                    (string) ($f['segundo_apellido'] ?? '')
                ),
                'tipo_afiliacion' => (string) ($f['tipo_afiliacion'] ?? 'Titular'),
                'lote_codigo' => (string) ($f['lote_codigo'] ?? ''),
                'estatus_anterior' => $estAnt,
                'estatus_anterior_label' => $estAnt !== null ? (self::ETIQUETAS_ESTATUS[$estAnt] ?? $estAnt) : null,
                'estatus_nuevo' => $estNvo,
                'estatus_nuevo_label' => self::ETIQUETAS_ESTATUS[$estNvo] ?? $estNvo,
                'accion' => (string) $f['accion'],
                'motivo' => (string) ($f['motivo'] ?? ''),
                'observaciones' => (string) ($f['observaciones'] ?? ''),
                'usuario' => (string) ($f['nombre_usuario'] ?? 'Sistema'),
                'fecha_evento' => (string) $f['fecha_evento'],
                'documento' => !empty($f['documento_id'])
                    ? [
                        'documentos_id' => (int) $f['documento_id'],
                        'nombre_original' => (string) ($f['documento_nombre'] ?? 'Documento HCM'),
                        'url_descarga' => '/documentos/' . (int) $f['documento_id'],
                    ]
                    : null,
            ];
        }

        return $resultado;
    }

    /**
     * Fase 5: Validación cruzada HCM para el módulo de Beneficios.
     * - Si `persona_id` es empleado titular: exige que el empleado tenga estatus `INCORPORADO` en HCM.
     * - Si `persona_id` es familiar: exige que TANTO el empleado titular COMO el familiar tengan estatus `INCORPORADO`.
     *
     * @throws InvalidArgumentException Cuando no se cumple el requisito de incorporación HCM.
     */
    public function validarPersonaIncorporadaParaBeneficio(int $personaId): void
    {
        if (!DB::schema()->hasTable('detalle_hcm')) {
            return;
        }

        $esEmpleado = DB::table('empleados')->where('persona_id', $personaId)->first(['empleado_id']);

        if ($esEmpleado !== null) {
            $estaIncorporado = DB::table('detalle_hcm')
                ->where('persona_id', $personaId)
                ->where('estatus', DetalleHcmModel::ESTATUS_INCORPORADO)
                ->exists();

            if (!$estaIncorporado) {
                throw new InvalidArgumentException(
                    'El empleado debe estar registrado en la poliza de seguro',
                    422
                );
            }

            return;
        }

        $familiar = DB::table('familiares AS f')
            ->join('empleados AS e', 'e.empleado_id', '=', 'f.empleado_id')
            ->where('f.persona_id', $personaId)
            ->first(['f.familia_id', 'f.empleado_id', 'e.persona_id AS titular_persona_id']);

        if ($familiar === null) {
            return;
        }

        $titularIncorporado = DB::table('detalle_hcm')
            ->where('persona_id', (int) $familiar->titular_persona_id)
            ->where('estatus', DetalleHcmModel::ESTATUS_INCORPORADO)
            ->exists();

        $familiarIncorporado = DB::table('detalle_hcm')
            ->where('persona_id', $personaId)
            ->where('estatus', DetalleHcmModel::ESTATUS_INCORPORADO)
            ->exists();

        if (!$titularIncorporado) {
            throw new InvalidArgumentException(
                'El empleado debe estar registrado en la poliza de seguro',
                422
            );
        }

        if (!$familiarIncorporado) {
            throw new InvalidArgumentException(
                'El familiar debe estar registrado en la poliza de seguro del empleado',
                422
            );
        }
    }

    /**
     * Consulta los tipos de documentos vigentes ya cargados en `public.documentos` por cada `persona_id`.
     *
     * @param list<int> $personaIds
     * @return array<int, array<int, array{documentos_id: int, nombre_original: string}>>
     */
    private function obtenerMapaDocumentosVigentes(array $personaIds): array
    {
        if ($personaIds === []) {
            return [];
        }

        $rows = DB::table('documentos')
            ->whereIn('persona_id', $personaIds)
            ->where('estatus_documento', 'Vigente')
            ->orderByDesc('documentos_id')
            ->get(['documentos_id', 'persona_id', 'tipo_documento_id', 'nombre_original']);

        $mapa = [];
        foreach ($rows as $row) {
            $pId = (int) $row->persona_id;
            $tId = (int) $row->tipo_documento_id;
            if (!isset($mapa[$pId][$tId])) {
                $mapa[$pId][$tId] = [
                    'documentos_id' => (int) $row->documentos_id,
                    'nombre_original' => (string) ($row->nombre_original ?? 'Documento'),
                ];
            }
        }

        return $mapa;
    }

    /**
     * Evalúa recaudos documentales del trabajador titular (incluyendo condición de jubilado).
     *
     * @param array<int, array{documentos_id: int, nombre_original: string}> $docsTitular
     * @return list<array<string, mixed>>
     */
    private function evaluarRecaudosTitular(int $personaTitularId, int $estatusLaboralId, array $docsTitular): array
    {
        $recaudos = [];

        if ($estatusLaboralId === 6) {
            $tipoJub = $this->resolverTipoDocumentoPorNombre(['jubilación'], 22);
            $doc = $docsTitular[$tipoJub] ?? null;
            $recaudos[] = [
                'clave' => "titular_{$personaTitularId}_doc_{$tipoJub}",
                'tipo_documento_id' => $tipoJub,
                'etiqueta' => 'Resolución o Constancia de Jubilación',
                'obligatorio' => true,
                'cargado' => $doc !== null,
                'documento_id' => $doc['documentos_id'] ?? null,
                'nombre_archivo' => $doc['nombre_original'] ?? null,
                'para_titular' => true,
            ];
        }

        return $recaudos;
    }

    /**
     * Matriz de validaciones por parentesco, edad y estado civil (Fase 6).
     *
     * @param array<int, array{documentos_id: int, nombre_original: string}> $docsFamiliar
     * @param array<int, array{documentos_id: int, nombre_original: string}> $docsTitular
     * @return array{bloqueado: bool, motivo_bloqueo: string|null, recaudos: list<array<string, mixed>>}
     */
    private function evaluarReglasYDocumentosFamiliar(
        int $familiaId,
        int $personaFamiliarId,
        int $parentescoId,
        ?int $edad,
        int $estadoCivilTitularId,
        int $personaTitularId,
        array $docsFamiliar,
        array $docsTitular,
    ): array {
        $recaudos = [];

        // 1. Hijo (3) / Hija (4)
        if (in_array($parentescoId, [3, 4], true)) {
            if ($edad !== null && $edad > 26) {
                return [
                    'bloqueado' => true,
                    'motivo_bloqueo' => "Supera el límite máximo de 26 años ({$edad} años) para incorporación al HCM.",
                    'recaudos' => [],
                ];
            }

            $docPartida = $docsFamiliar[3] ?? null;
            $recaudos[] = [
                'clave' => "fam_{$familiaId}_doc_3",
                'tipo_documento_id' => 3,
                'etiqueta' => 'Partida de Nacimiento (Hijo / Hija)',
                'obligatorio' => true,
                'cargado' => $docPartida !== null,
                'documento_id' => $docPartida['documentos_id'] ?? null,
                'nombre_archivo' => $docPartida['nombre_original'] ?? null,
                'para_titular' => false,
            ];

            if ($edad === null || $edad >= 9) {
                $docCedula = $docsFamiliar[1] ?? null;
                $recaudos[] = [
                    'clave' => "fam_{$familiaId}_doc_1",
                    'tipo_documento_id' => 1,
                    'etiqueta' => 'Cédula de Identidad del Hijo / Hija',
                    'obligatorio' => true,
                    'cargado' => $docCedula !== null,
                    'documento_id' => $docCedula['documentos_id'] ?? null,
                    'nombre_archivo' => $docCedula['nombre_original'] ?? null,
                    'para_titular' => false,
                ];
            }

            return ['bloqueado' => false, 'motivo_bloqueo' => null, 'recaudos' => $recaudos];
        }

        // 2. Cónyuge (6): Matrimonio (estado_civil_id = 2) o Unión Estable de Hecho (estado_civil_id = 5)
        if ($parentescoId === 6) {
            if (!in_array($estadoCivilTitularId, [2, 5], true)) {
                return [
                    'bloqueado' => true,
                    'motivo_bloqueo' => 'El estado civil del trabajador debe ser Casado/a o Estado de derecho para incorporar un cónyuge al HCM.',
                    'recaudos' => [],
                ];
            }

            if ($estadoCivilTitularId === 2) {
                $docActa = $docsFamiliar[4] ?? ($docsTitular[4] ?? null);
                $recaudos[] = [
                    'clave' => "fam_{$familiaId}_doc_4",
                    'tipo_documento_id' => 4,
                    'etiqueta' => 'Acta de Matrimonio',
                    'obligatorio' => true,
                    'cargado' => $docActa !== null,
                    'documento_id' => $docActa['documentos_id'] ?? null,
                    'nombre_archivo' => $docActa['nombre_original'] ?? null,
                    'para_titular' => false,
                ];
            } else {
                $docUnion = $docsFamiliar[5] ?? ($docsTitular[5] ?? null);
                $recaudos[] = [
                    'clave' => "fam_{$familiaId}_doc_5",
                    'tipo_documento_id' => 5,
                    'etiqueta' => 'Declaración de Unión Estable de Hecho',
                    'obligatorio' => true,
                    'cargado' => $docUnion !== null,
                    'documento_id' => $docUnion['documentos_id'] ?? null,
                    'nombre_archivo' => $docUnion['nombre_original'] ?? null,
                    'para_titular' => false,
                ];
            }

            $docCedula = $docsFamiliar[1] ?? null;
            $recaudos[] = [
                'clave' => "fam_{$familiaId}_doc_1",
                'tipo_documento_id' => 1,
                'etiqueta' => 'Cédula de Identidad del Cónyuge',
                'obligatorio' => true,
                'cargado' => $docCedula !== null,
                'documento_id' => $docCedula['documentos_id'] ?? null,
                'nombre_archivo' => $docCedula['nombre_original'] ?? null,
                'para_titular' => false,
            ];

            return ['bloqueado' => false, 'motivo_bloqueo' => null, 'recaudos' => $recaudos];
        }

        // 3. Madre (1) / Padre (2): requiere Partida de Nacimiento del EMPLEADO TITULAR
        if (in_array($parentescoId, [1, 2], true)) {
            $docPartidaTitular = $docsTitular[2] ?? null;
            $recaudos[] = [
                'clave' => "titular_{$personaTitularId}_doc_2",
                'tipo_documento_id' => 2,
                'etiqueta' => 'Partida de Nacimiento del Empleado Titular',
                'obligatorio' => true,
                'cargado' => $docPartidaTitular !== null,
                'documento_id' => $docPartidaTitular['documentos_id'] ?? null,
                'nombre_archivo' => $docPartidaTitular['nombre_original'] ?? null,
                'para_titular' => true,
            ];

            $docCedulaPadre = $docsFamiliar[1] ?? null;
            $recaudos[] = [
                'clave' => "fam_{$familiaId}_doc_1",
                'tipo_documento_id' => 1,
                'etiqueta' => 'Cédula de Identidad del Padre / Madre',
                'obligatorio' => true,
                'cargado' => $docCedulaPadre !== null,
                'documento_id' => $docCedulaPadre['documentos_id'] ?? null,
                'nombre_archivo' => $docCedulaPadre['nombre_original'] ?? null,
                'para_titular' => false,
            ];

            return ['bloqueado' => false, 'motivo_bloqueo' => null, 'recaudos' => $recaudos];
        }

        return ['bloqueado' => false, 'motivo_bloqueo' => null, 'recaudos' => $recaudos];
    }

    private function calcularEdad(mixed $fechaNacimiento): ?int
    {
        if (empty($fechaNacimiento)) {
            return null;
        }
        try {
            return (new \DateTimeImmutable((string) $fechaNacimiento))->diff(new \DateTimeImmutable('today'))->y;
        } catch (\Throwable) {
            return null;
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Movimientos\DetalleEgresoModel;
use App\Model\Movimientos\DetalleMovimientoModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\PersonasModel;
use App\Model\Seguridad\UsuariosModel;
use App\Utils\FechaHelper;
use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as DB;
use InvalidArgumentException;

/**
 * Servicio del módulo de Egresos con validación documental por categoría,
 * flujo de aprobación de 4 etapas y desactivación lógica obligatoria (nunca DELETE).
 */
final class EgresosService
{
    public const ETIQUETAS_CATEGORIA = [
        DetalleEgresoModel::CAT_JUBILACION => 'Jubilación',
        DetalleEgresoModel::CAT_PRESTACION_SERVICIOS => 'Prestación de Servicios',
        DetalleEgresoModel::CAT_PENSION => 'Pensión',
        DetalleEgresoModel::CAT_FALLECIMIENTO => 'Fallecimiento',
    ];

    public const ETIQUETAS_FLUJO = [
        DetalleEgresoModel::ESTATUS_SOLICITUD => 'Solicitud',
        DetalleEgresoModel::ESTATUS_REVISION_JEFA_RRHH => 'Revisión Jefa RRHH',
        DetalleEgresoModel::ESTATUS_APROBACION_REGIONAL => 'Aprobación Regional / Gerencia',
        DetalleEgresoModel::ESTATUS_CERRADO_ENVIADO_CARACAS => 'Cerrado / Enviado a Caracas',
        DetalleEgresoModel::ESTATUS_RECHAZADO => 'Rechazado',
    ];

    /** @var array<string, list<string>> */
    public const SUBTIPOS_POR_CATEGORIA = [
        DetalleEgresoModel::CAT_JUBILACION => ['Reglamentaria', 'Especial', 'Reconvención Laboral'],
        DetalleEgresoModel::CAT_PRESTACION_SERVICIOS => ['Renuncia Voluntaria', 'No Renovación de Contrato', 'Despido / Destitución'],
        DetalleEgresoModel::CAT_PENSION => ['Vejez', 'Invalidez', 'Incapacidad'],
        DetalleEgresoModel::CAT_FALLECIMIENTO => ['Fallecimiento'],
    ];

    /** @var array<string, list<string>> */
    private const TRANSICIONES_VALIDAS = [
        DetalleEgresoModel::ESTATUS_SOLICITUD => [
            DetalleEgresoModel::ESTATUS_REVISION_JEFA_RRHH,
            DetalleEgresoModel::ESTATUS_RECHAZADO,
        ],
        DetalleEgresoModel::ESTATUS_REVISION_JEFA_RRHH => [
            DetalleEgresoModel::ESTATUS_APROBACION_REGIONAL,
            DetalleEgresoModel::ESTATUS_RECHAZADO,
        ],
        DetalleEgresoModel::ESTATUS_APROBACION_REGIONAL => [
            DetalleEgresoModel::ESTATUS_CERRADO_ENVIADO_CARACAS,
            DetalleEgresoModel::ESTATUS_RECHAZADO,
        ],
    ];

    public function __construct(
        private CatalogosService $catalogos,
    ) {
    }

    /**
     * Lista egresos con filtros múltiples y rango de fechas (inicio, fin o ambas).
     *
     * @param array<string, mixed> $filtros
     * @return array{data: list<array<string, mixed>>, resumen: array<string, int>}
     */
    public function listar(array $filtros = []): array
    {
        $consulta = DB::table('detalle_egreso AS de')
            ->join('detalle_movimiento AS dm', 'dm.dtmovimiento_id', '=', 'de.dtmovimiento_id')
            ->join('empleados AS e', 'e.empleado_id', '=', 'dm.empleado_id')
            ->join('personas AS p', 'p.persona_id', '=', 'e.persona_id')
            ->join('tipo_egresos AS te', 'te.tpegreso_id', '=', 'de.tpegreso_id')
            ->leftJoin('departamentos AS dep', 'dep.departamento_id', '=', 'e.departamento_id')
            ->leftJoin('cargo AS cg', 'cg.cargo_id', '=', 'e.cargo_id')
            ->select([
                'de.dtegreso_id',
                'de.dtmovimiento_id',
                'dm.empleado_id',
                'de.categoria_egreso',
                'de.subtipo_egreso',
                'de.tpegreso_id',
                'te.tipo_egreso',
                'de.num_resolucion_egreso',
                'de.fecha_notificacion',
                'de.fecha',
                'de.hora',
                'de.descripcion',
                'de.estatus_flujo',
                'de.observacion_etapa',
                'p.primer_nombre',
                'p.segundo_nombre',
                'p.primer_apellido',
                'p.segundo_apellido',
                'p.nacionalidad',
                'p.cedula',
                'dep.departamento',
                'cg.cargo',
            ])
            ->orderByDesc('de.fecha')
            ->orderByDesc('de.dtegreso_id');

        $categoria = strtoupper(trim((string) ($filtros['categoria_egreso'] ?? '')));
        if ($categoria !== '' && $categoria !== 'TODOS' && in_array($categoria, DetalleEgresoModel::CATEGORIAS_VALIDAS, true)) {
            $consulta->where('de.categoria_egreso', $categoria);
        }

        $flujo = strtoupper(trim((string) ($filtros['estatus_flujo'] ?? '')));
        if ($flujo !== '' && $flujo !== 'TODOS' && in_array($flujo, DetalleEgresoModel::ESTATUS_FLUJO_VALIDOS, true)) {
            $consulta->where('de.estatus_flujo', $flujo);
        }

        if (!empty($filtros['departamento_id']) && is_numeric($filtros['departamento_id'])) {
            $consulta->where('e.departamento_id', (int) $filtros['departamento_id']);
        }
        if (!empty($filtros['tpegreso_id']) && is_numeric($filtros['tpegreso_id'])) {
            $consulta->where('de.tpegreso_id', (int) $filtros['tpegreso_id']);
        }

        $fechaInicio = FechaHelper::aIso((string) ($filtros['fecha_inicio'] ?? ''));
        $fechaFin = FechaHelper::aIso((string) ($filtros['fecha_fin'] ?? ''));
        if ($fechaInicio !== '') {
            $consulta->where('de.fecha', '>=', $fechaInicio);
        }
        if ($fechaFin !== '') {
            $consulta->where('de.fecha', '<=', $fechaFin);
        }

        $filas = $consulta->get();
        $data = [];
        $enSolicitud = 0;
        $enRevision = 0;
        $aprobRegional = 0;
        $cerrados = 0;

        foreach ($filas as $f) {
            $est = (string) ($f->estatus_flujo ?? DetalleEgresoModel::ESTATUS_CERRADO_ENVIADO_CARACAS);
            if ($est === DetalleEgresoModel::ESTATUS_SOLICITUD) {
                $enSolicitud++;
            } elseif ($est === DetalleEgresoModel::ESTATUS_REVISION_JEFA_RRHH) {
                $enRevision++;
            } elseif ($est === DetalleEgresoModel::ESTATUS_APROBACION_REGIONAL) {
                $aprobRegional++;
            } elseif ($est === DetalleEgresoModel::ESTATUS_CERRADO_ENVIADO_CARACAS) {
                $cerrados++;
            }

            $cat = (string) ($f->categoria_egreso ?? '');
            $data[] = [
                'dtegreso_id' => (int) $f->dtegreso_id,
                'empleado_id' => (int) $f->empleado_id,
                'nombre_completo' => CatalogosService::formatearNombre(
                    (string) $f->primer_nombre,
                    (string) $f->segundo_nombre,
                    (string) $f->primer_apellido,
                    (string) $f->segundo_apellido
                ),
                'cedula' => CatalogosService::formatearCedula((string) $f->nacionalidad, (int) $f->cedula),
                'departamento' => (string) ($f->departamento ?? 'Sin departamento'),
                'cargo' => (string) ($f->cargo ?? 'Sin cargo'),
                'categoria_egreso' => $cat,
                'categoria_label' => self::ETIQUETAS_CATEGORIA[$cat] ?? (string) $f->tipo_egreso,
                'subtipo_egreso' => (string) ($f->subtipo_egreso ?? ''),
                'tipo_egreso' => (string) $f->tipo_egreso,
                'num_resolucion_egreso' => (string) $f->num_resolucion_egreso,
                'fecha_notificacion' => (string) $f->fecha_notificacion,
                'fecha' => (string) $f->fecha,
                'hora' => (string) $f->hora,
                'estatus_flujo' => $est,
                'estatus_flujo_label' => self::ETIQUETAS_FLUJO[$est] ?? $est,
                'descripcion' => (string) ($f->descripcion ?? ''),
                'observacion_etapa' => (string) ($f->observacion_etapa ?? ''),
                'siguientes_etapas' => self::TRANSICIONES_VALIDAS[$est] ?? [],
            ];
        }

        return [
            'data' => $data,
            'resumen' => [
                'total' => count($data),
                'en_solicitud' => $enSolicitud,
                'en_revision' => $enRevision,
                'aprobacion_regional' => $aprobRegional,
                'cerrados' => $cerrados,
            ],
        ];
    }

    /**
     * Devuelve la matriz de recaudos obligatorios/opcionales para una categoría de egreso,
     * verificando si ya existen vigentes en el expediente del empleado.
     *
     * @return list<array<string, mixed>>
     */
    public function recaudosPorCategoria(int $empleadoId, string $categoria): array
    {
        $cat = strtoupper(trim($categoria));
        $empleado = EmpleadosModel::query()->with('persona')->find($empleadoId);
        $personaId = $empleado instanceof EmpleadosModel ? (int) $empleado->persona_id : 0;

        $vigentes = [];
        if ($personaId > 0) {
            $filasDoc = DB::table('documentos')
                ->where('persona_id', $personaId)
                ->where('estatus_documento', 'Vigente')
                ->get(['tipo_documento_id', 'documentos_id', 'nombre_original']);
            foreach ($filasDoc as $d) {
                $vigentes[(int) $d->tipo_documento_id] = [
                    'documentos_id' => (int) $d->documentos_id,
                    'nombre_original' => (string) $d->nombre_original,
                ];
            }
        }

        $definiciones = match ($cat) {
            DetalleEgresoModel::CAT_JUBILACION => [
                ['clave' => 'rec_cedula', 'etiqueta' => 'Cédula de Identidad', 'palabras' => ['cédula', 'cedula'], 'obligatorio' => true],
                ['clave' => 'rec_partida', 'etiqueta' => 'Partida de Nacimiento', 'palabras' => ['partida de nacimiento del titular'], 'obligatorio' => true],
                ['clave' => 'rec_carta_jub', 'etiqueta' => 'Carta de Solicitud de Jubilación', 'palabras' => ['carta de solicitud de jubilación'], 'obligatorio' => true],
                ['clave' => 'rec_const_inces', 'etiqueta' => 'Última Constancia de Trabajo INCES', 'palabras' => ['constancia de trabajo'], 'obligatorio' => true],
            ],
            DetalleEgresoModel::CAT_PRESTACION_SERVICIOS => [
                ['clave' => 'rec_carta_renuncia', 'etiqueta' => 'Carta de Renuncia u Oficio de No Renovación', 'palabras' => ['carta de renuncia'], 'obligatorio' => true],
                ['clave' => 'rec_entrega_puesto', 'etiqueta' => 'Formato de Entrega de Puesto / Inventario', 'palabras' => ['entrega de puesto'], 'obligatorio' => true],
                ['clave' => 'rec_no_adeudo', 'etiqueta' => 'Constancia de No Adeudo', 'palabras' => ['no adeudo'], 'obligatorio' => true],
            ],
            DetalleEgresoModel::CAT_PENSION => [
                ['clave' => 'rec_cert_ivss', 'etiqueta' => 'Certificación Médica IVSS / Ente Oficial', 'palabras' => ['certificación médica ivss'], 'obligatorio' => true],
                ['clave' => 'rec_cedula', 'etiqueta' => 'Cédula de Identidad', 'palabras' => ['cédula', 'cedula'], 'obligatorio' => true],
                ['clave' => 'rec_historial_cargos', 'etiqueta' => 'Historial de Cargos', 'palabras' => ['historial de cargos'], 'obligatorio' => true],
            ],
            DetalleEgresoModel::CAT_FALLECIMIENTO => [
                ['clave' => 'rec_acta_defuncion', 'etiqueta' => 'Acta de Defunción', 'palabras' => ['acta de defunción'], 'obligatorio' => true],
                ['clave' => 'rec_cedula', 'etiqueta' => 'Cédula del Fallecido', 'palabras' => ['cédula', 'cedula'], 'obligatorio' => true],
                ['clave' => 'rec_acta_matrimonio', 'etiqueta' => 'Acta de Matrimonio / Unión Estable', 'palabras' => ['acta de matrimonio', 'unión estable'], 'obligatorio' => false],
                ['clave' => 'rec_partida_hijos', 'etiqueta' => 'Partida de Nacimiento de Hijos Beneficiarios', 'palabras' => ['partida de nacimiento de hijos'], 'obligatorio' => false],
            ],
            default => [],
        };

        $salida = [];
        foreach ($definiciones as $def) {
            $tipoId = $this->catalogos->resolverTipoDocumentoPorPalabras($def['palabras'], 15);
            $docExistente = $vigentes[$tipoId] ?? null;
            $salida[] = [
                'clave' => $def['clave'],
                'tipo_documento_id' => $tipoId,
                'etiqueta' => $def['etiqueta'],
                'obligatorio' => $def['obligatorio'],
                'cargado' => $docExistente !== null,
                'documento' => $docExistente,
            ];
        }

        return $salida;
    }

    /**
     * Registra una solicitud de egreso en etapa inicial `SOLICITUD`, validando recaudos obligatorios.
     *
     * @param array<string, mixed> $datos
     * @param array<string, mixed> $archivos
     * @return array<string, mixed>
     */
    public function registrarSolicitudEgreso(
        array $datos,
        array $archivos,
        ?int $usuarioId,
        GestorDocumentos $gestor
    ): array {
        $empleadoId = (int) ($datos['empleado_id'] ?? 0);
        $empleado = EmpleadosModel::query()->with('persona')->find($empleadoId);
        if (!$empleado instanceof EmpleadosModel || !$empleado->persona instanceof PersonasModel) {
            throw new InvalidArgumentException('Empleado no encontrado.', 404);
        }
        if ((int) $empleado->estatus_actual === 0) {
            throw new InvalidArgumentException('El empleado ya se encuentra inactivo / egresado.', 422);
        }

        $categoria = strtoupper(trim((string) ($datos['categoria_egreso'] ?? '')));
        if (!in_array($categoria, DetalleEgresoModel::CATEGORIAS_VALIDAS, true)) {
            throw new InvalidArgumentException('Debes seleccionar una categoría de egreso válida.', 422);
        }

        $tpegresoId = (int) ($datos['tpegreso_id'] ?? $this->resolverTipoEgresoPorCategoria($categoria));
        $numResolucion = trim((string) ($datos['num_resolucion_egreso'] ?? ''));
        $fechaNotif = FechaHelper::aIso((string) ($datos['fecha_notificacion'] ?? date('Y-m-d')));
        if ($numResolucion === '') {
            throw new InvalidArgumentException('El número de resolución o referencia de egreso es obligatorio.', 422);
        }

        $recaudos = $this->recaudosPorCategoria($empleadoId, $categoria);
        foreach ($recaudos as $rec) {
            $clave = (string) $rec['clave'];
            $subidoAhora = isset($archivos[$clave]) && is_array($archivos[$clave]) && (int) ($archivos[$clave]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
            if (!empty($rec['obligatorio']) && empty($rec['cargado']) && !$subidoAhora) {
                throw new InvalidArgumentException("Falta el recaudo obligatorio: {$rec['etiqueta']}.", 422);
            }
        }

        $tpMovimientoId = match ($categoria) {
            DetalleEgresoModel::CAT_JUBILACION => 9,
            DetalleEgresoModel::CAT_PENSION => 10,
            default => 15,
        };

        return DB::connection()->transaction(function () use (
            $empleadoId,
            $categoria,
            $datos,
            $tpegresoId,
            $numResolucion,
            $fechaNotif,
            $recaudos,
            $archivos,
            $tpMovimientoId,
            $usuarioId,
            $gestor
        ): array {
            $docPrincipalId = null;
            foreach ($recaudos as $rec) {
                $clave = (string) $rec['clave'];
                $archivo = $archivos[$clave] ?? null;
                if (is_array($archivo) && (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $doc = $gestor->subir($archivo, (int) $rec['tipo_documento_id'], $empleadoId);
                    if ($docPrincipalId === null) {
                        $docPrincipalId = (int) $doc->documentos_id;
                    }
                } elseif ($docPrincipalId === null && is_array($rec['documento'] ?? null)) {
                    $docPrincipalId = (int) $rec['documento']['documentos_id'];
                }
            }

            $movimiento = DetalleMovimientoModel::query()->create([
                'empleado_id' => $empleadoId,
                'tpmovimiento_id' => $tpMovimientoId,
                'codigo' => substr('EGR-' . $empleadoId . '-' . date('is'), 0, 10),
            ]);

            $egreso = DetalleEgresoModel::query()->create([
                'dtmovimiento_id' => (int) $movimiento->dtmovimiento_id,
                'fecha_notificacion' => $fechaNotif !== '' ? $fechaNotif : date('Y-m-d'),
                'num_resolucion_egreso' => substr($numResolucion, 0, 30),
                'descripcion' => trim((string) ($datos['descripcion'] ?? '')) ?: null,
                'tpegreso_id' => $tpegresoId,
                'fecha' => date('Y-m-d'),
                'hora' => date('H:i:s'),
                'categoria_egreso' => $categoria,
                'subtipo_egreso' => substr(trim((string) ($datos['subtipo_egreso'] ?? '')), 0, 60) ?: null,
                'estatus_flujo' => DetalleEgresoModel::ESTATUS_SOLICITUD,
                'documento_principal_id' => $docPrincipalId,
                'observacion_etapa' => 'Solicitud inicial de egreso registrada.',
                'usuario_registro_id' => $usuarioId,
                'actualizado_en' => new DateTimeImmutable(),
            ]);

            return [
                'dtegreso_id' => (int) $egreso->dtegreso_id,
                'empleado_id' => $empleadoId,
                'estatus_flujo' => DetalleEgresoModel::ESTATUS_SOLICITUD,
            ];
        });
    }

    /**
     * Avanza la etapa de aprobación del egreso. Al cerrar (`CERRADO_ENVIADO_CARACAS`),
     * realiza desactivación lógica obligatoria en `empleados` (NUNCA borrado físico).
     *
     * @return array<string, mixed>
     */
    public function avanzarEtapaFlujo(int $dtegresoId, string $nuevoEstatus, ?string $observacion, ?int $usuarioId): array
    {
        $egreso = DetalleEgresoModel::query()->with('detalleMovimiento')->find($dtegresoId);
        if (!$egreso instanceof DetalleEgresoModel) {
            throw new InvalidArgumentException('Registro de egreso no encontrado.', 404);
        }

        $actual = (string) $egreso->estatus_flujo;
        $destino = strtoupper(trim($nuevoEstatus));
        $permitidos = self::TRANSICIONES_VALIDAS[$actual] ?? [];

        if (!in_array($destino, $permitidos, true)) {
            throw new InvalidArgumentException("No se puede pasar el egreso de {$actual} a {$destino}.", 422);
        }

        $empleadoId = (int) ($egreso->detalleMovimiento?->empleado_id ?? 0);

        DB::connection()->transaction(static function () use ($egreso, $destino, $observacion, $usuarioId, $empleadoId): void {
            $egreso->estatus_flujo = $destino;
            $egreso->observacion_etapa = $observacion !== null && trim($observacion) !== ''
                ? trim($observacion)
                : 'Etapa actualizada a ' . (self::ETIQUETAS_FLUJO[$destino] ?? $destino);
            $egreso->usuario_registro_id = $usuarioId ?? $egreso->usuario_registro_id;
            $egreso->actualizado_en = new DateTimeImmutable();
            $egreso->save();

            // Desactivación lógica estricta al cierre (envío a Caracas)
            if ($destino === DetalleEgresoModel::ESTATUS_CERRADO_ENVIADO_CARACAS && $empleadoId > 0) {
                $empleado = EmpleadosModel::query()->find($empleadoId);
                if ($empleado instanceof EmpleadosModel) {
                    $empleado->estatus_actual = 0;
                    if ((string) $egreso->categoria_egreso === DetalleEgresoModel::CAT_JUBILACION) {
                        $empleado->estatus_id = 6; // Jubilado
                    }
                    $empleado->save();
                }

                if (in_array((string) $egreso->categoria_egreso, [DetalleEgresoModel::CAT_PRESTACION_SERVICIOS, DetalleEgresoModel::CAT_FALLECIMIENTO], true)) {
                    UsuariosModel::query()->where('empleado_id', $empleadoId)->update(['estatus' => 0]);
                }
            }
        });

        return [
            'dtegreso_id' => $dtegresoId,
            'estatus_anterior' => $actual,
            'estatus_nuevo' => $destino,
            'empleado_desactivado' => $destino === DetalleEgresoModel::ESTATUS_CERRADO_ENVIADO_CARACAS,
        ];
    }

    private function resolverTipoEgresoPorCategoria(string $categoria): int
    {
        return match ($categoria) {
            DetalleEgresoModel::CAT_JUBILACION => 2,
            DetalleEgresoModel::CAT_PENSION => 5,
            DetalleEgresoModel::CAT_FALLECIMIENTO => 8,
            default => 1,
        };
    }
}

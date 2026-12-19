<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Catalogos\NivelAcademicosModel;
use App\Model\Movimientos\DetalleIngresoModel;
use App\Model\Movimientos\DetalleMovimientoModel;
use App\Model\Movimientos\IngresoPostulanteDocumentoModel;
use App\Model\Movimientos\IngresoPostulanteModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\PersonasModel;
use App\Model\Personas\TelefonoPersonasModel;
use App\Utils\FechaHelper;
use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as DB;
use InvalidArgumentException;

/**
 * Servicio completo del módulo de Ingresos (Flujo de 5 etapas de postulante a empleado).
 */
final class IngresosService
{
    public const ETIQUETAS_ESTATUS = [
        IngresoPostulanteModel::ESTATUS_EN_ESPERA => 'En espera',
        IngresoPostulanteModel::ESTATUS_ASIGNADO_JEFATURA => 'En revisión Jefatura',
        IngresoPostulanteModel::ESTATUS_ENTREVISTA => 'Entrevista',
        IngresoPostulanteModel::ESTATUS_RECHAZADO => 'Rechazado',
        IngresoPostulanteModel::ESTATUS_SELECCIONADO => 'Seleccionado',
        IngresoPostulanteModel::ESTATUS_PENDIENTE => 'Pendiente (Contrato)',
        IngresoPostulanteModel::ESTATUS_FORMALIZADO => 'Formalizado',
    ];

    public function __construct(
        private CatalogosService $catalogos,
    ) {
    }

    /**
     * Lista postulantes con filtros múltiples, rango de fechas y aislamiento opcional por Jefatura.
     *
     * @param array<string, mixed> $filtros
     * @return array{data: list<array<string, mixed>>, resumen: array<string, int>}
     */
    public function listar(array $filtros = [], ?int $soloJefaturaUsuarioId = null): array
    {
        $consulta = DB::table('ingresos_postulantes AS ip')
            ->join('nivel_academicos AS na', 'na.nivel_academico_id', '=', 'ip.nivel_academico_id')
            ->leftJoin('carrera AS ca', 'ca.carrera_id', '=', 'ip.carrera_id')
            ->leftJoin('usuarios AS uj', 'uj.usuario_id', '=', 'ip.usuario_jefatura_id')
            ->leftJoin('empleados AS ej', 'ej.empleado_id', '=', 'uj.empleado_id')
            ->leftJoin('personas AS pj', 'pj.persona_id', '=', 'ej.persona_id')
            ->select([
                'ip.ingreso_postulante_id',
                'ip.primer_nombre',
                'ip.primer_apellido',
                'ip.telefono',
                'ip.nivel_academico_id',
                'na.nivel_academico',
                'na.jerarquia',
                'ip.carrera_id',
                'ca.carrera',
                'ip.estatus',
                'ip.usuario_jefatura_id',
                'uj.nombre_usuario AS jefatura_usuario',
                'pj.primer_nombre AS jefe_pnom',
                'pj.primer_apellido AS jefe_pape',
                'ip.empleado_id',
                'ip.observaciones',
                'ip.fecha_asignacion_jefe',
                'ip.fecha_decision_jefe',
                'ip.fecha_entrevista',
                'ip.fecha_formalizacion',
                'ip.creado_en',
                DB::raw('(SELECT COUNT(*) FROM public.ingresos_postulantes_documentos d WHERE d.ingreso_postulante_id = ip.ingreso_postulante_id) AS total_documentos'),
            ])
            ->orderByDesc('ip.ingreso_postulante_id');

        if ($soloJefaturaUsuarioId !== null && $soloJefaturaUsuarioId > 0) {
            $consulta->where('ip.usuario_jefatura_id', $soloJefaturaUsuarioId);
        } elseif (!empty($filtros['usuario_jefatura_id']) && is_numeric($filtros['usuario_jefatura_id'])) {
            $consulta->where('ip.usuario_jefatura_id', (int) $filtros['usuario_jefatura_id']);
        }

        if (!empty($filtros['nivel_academico_id']) && is_numeric($filtros['nivel_academico_id'])) {
            $consulta->where('ip.nivel_academico_id', (int) $filtros['nivel_academico_id']);
        }
        if (!empty($filtros['carrera_id']) && is_numeric($filtros['carrera_id'])) {
            $consulta->where('ip.carrera_id', (int) $filtros['carrera_id']);
        }

        $estatus = strtoupper(trim((string) ($filtros['estatus'] ?? '')));
        if ($estatus !== '' && $estatus !== 'TODOS' && in_array($estatus, IngresoPostulanteModel::ESTATUS_VALIDOS, true)) {
            $consulta->where('ip.estatus', $estatus);
        }

        $fechaInicio = FechaHelper::aIso((string) ($filtros['fecha_inicio'] ?? ''));
        $fechaFin = FechaHelper::aIso((string) ($filtros['fecha_fin'] ?? ''));
        if ($fechaInicio !== '') {
            $consulta->whereRaw('ip.creado_en::date >= ?', [$fechaInicio]);
        }
        if ($fechaFin !== '') {
            $consulta->whereRaw('ip.creado_en::date <= ?', [$fechaFin]);
        }

        $filas = $consulta->get();
        $data = [];
        $enEspera = 0;
        $asignados = 0;
        $entrevista = 0;
        $seleccionados = 0;
        $pendientes = 0;
        $formalizados = 0;
        $rechazados = 0;

        foreach ($filas as $f) {
            $est = (string) $f->estatus;
            if ($est === IngresoPostulanteModel::ESTATUS_EN_ESPERA) {
                $enEspera++;
            } elseif ($est === IngresoPostulanteModel::ESTATUS_ASIGNADO_JEFATURA) {
                $asignados++;
            } elseif ($est === IngresoPostulanteModel::ESTATUS_ENTREVISTA) {
                $entrevista++;
            } elseif ($est === IngresoPostulanteModel::ESTATUS_SELECCIONADO) {
                $seleccionados++;
            } elseif ($est === IngresoPostulanteModel::ESTATUS_PENDIENTE) {
                $pendientes++;
            } elseif ($est === IngresoPostulanteModel::ESTATUS_FORMALIZADO) {
                $formalizados++;
            } elseif ($est === IngresoPostulanteModel::ESTATUS_RECHAZADO) {
                $rechazados++;
            }

            $nombreJefe = trim((string) ($f->jefe_pnom ?? '') . ' ' . (string) ($f->jefe_pape ?? ''));
            if ($nombreJefe === '' && !empty($f->jefatura_usuario)) {
                $nombreJefe = '@' . (string) $f->jefatura_usuario;
            }

            $data[] = [
                'ingreso_postulante_id' => (int) $f->ingreso_postulante_id,
                'nombre_completo' => CatalogosService::formatearNombre(
                    (string) $f->primer_nombre,
                    '',
                    (string) $f->primer_apellido,
                    ''
                ),
                'primer_nombre' => (string) $f->primer_nombre,
                'primer_apellido' => (string) $f->primer_apellido,
                'telefono' => (string) $f->telefono,
                'nivel_academico_id' => (int) $f->nivel_academico_id,
                'nivel_academico' => (string) $f->nivel_academico,
                'jerarquia' => (int) ($f->jerarquia ?? 1),
                'carrera_id' => $f->carrera_id !== null ? (int) $f->carrera_id : null,
                'carrera' => (string) ($f->carrera ?? 'Sin carrera / N/A'),
                'estatus' => $est,
                'estatus_label' => self::ETIQUETAS_ESTATUS[$est] ?? $est,
                'usuario_jefatura_id' => $f->usuario_jefatura_id !== null ? (int) $f->usuario_jefatura_id : null,
                'jefatura_nombre' => $nombreJefe !== '' ? $nombreJefe : 'Sin asignar',
                'empleado_id' => $f->empleado_id !== null ? (int) $f->empleado_id : null,
                'total_documentos' => (int) ($f->total_documentos ?? 0),
                'observaciones' => (string) ($f->observaciones ?? ''),
                'creado_en' => (string) ($f->creado_en ?? ''),
            ];
        }

        return [
            'data' => $data,
            'resumen' => [
                'total' => count($data),
                'en_espera' => $enEspera,
                'asignados' => $asignados,
                'entrevista' => $entrevista,
                'seleccionados' => $seleccionados,
                'pendientes' => $pendientes,
                'formalizados' => $formalizados,
                'rechazados' => $rechazados,
            ],
        ];
    }

    /**
     * Etapa 1: Registra un posible ingreso con sus datos mínimos en estatus `EN_ESPERA`.
     *
     * @param array<string, mixed> $datos
     */
    public function registrarPosibleIngreso(array $datos, ?int $usuarioId): IngresoPostulanteModel
    {
        $primerNombre = trim((string) ($datos['primer_nombre'] ?? ''));
        $primerApellido = trim((string) ($datos['primer_apellido'] ?? ''));
        $telefono = preg_replace('/[^\d+\-\s()]/', '', trim((string) ($datos['telefono'] ?? ''))) ?? '';
        $nivelId = (int) ($datos['nivel_academico_id'] ?? 0);
        $carreraRaw = $datos['carrera_id'] ?? null;
        $carreraId = is_numeric($carreraRaw) && (int) $carreraRaw > 0 ? (int) $carreraRaw : null;

        if ($primerNombre === '' || $primerApellido === '') {
            throw new InvalidArgumentException('El primer nombre y el primer apellido son obligatorios.', 422);
        }
        if (strlen(preg_replace('/\D+/', '', $telefono) ?? '') < 7) {
            throw new InvalidArgumentException('Debes ingresar un número de teléfono válido (mínimo 7 dígitos).', 422);
        }
        if ($nivelId <= 0 || !NivelAcademicosModel::query()->whereKey($nivelId)->exists()) {
            throw new InvalidArgumentException('Debes seleccionar un nivel académico válido.', 422);
        }

        return IngresoPostulanteModel::query()->create([
            'primer_nombre' => substr($primerNombre, 0, 100),
            'primer_apellido' => substr($primerApellido, 0, 100),
            'telefono' => substr($telefono, 0, 20),
            'nivel_academico_id' => $nivelId,
            'carrera_id' => $carreraId,
            'estatus' => IngresoPostulanteModel::ESTATUS_EN_ESPERA,
            'usuario_registro_id' => $usuarioId,
            'observaciones' => trim((string) ($datos['observaciones'] ?? '')) ?: null,
            'creado_en' => new DateTimeImmutable(),
            'actualizado_en' => new DateTimeImmutable(),
        ]);
    }

    /**
     * Etapa 2: Asigna uno o varios postulantes a un usuario específico con rol Jefatura.
     *
     * @param list<int> $ids
     * @return array{actualizados: int, usuario_jefatura_id: int}
     */
    public function asignarAJefatura(array $ids, int $usuarioJefaturaId, ?string $observaciones = null): array
    {
        if ($ids === []) {
            throw new InvalidArgumentException('Debes seleccionar al menos un postulante para asignar.', 422);
        }

        $esJefeValido = DB::table('usuarios AS u')
            ->join('rol AS r', 'r.rol_id', '=', 'u.rol_id')
            ->where('u.usuario_id', $usuarioJefaturaId)
            ->where('u.estatus', 1)
            ->whereRaw("LOWER(TRIM(r.rol)) = 'jefatura'")
            ->exists();

        if (!$esJefeValido) {
            throw new InvalidArgumentException('El usuario seleccionado no posee un perfil activo con rol Jefatura.', 422);
        }

        $ahora = new DateTimeImmutable();
        $actualizados = 0;

        DB::connection()->transaction(static function () use ($ids, $usuarioJefaturaId, $observaciones, $ahora, &$actualizados): void {
            $postulantes = IngresoPostulanteModel::query()
                ->whereIn('ingreso_postulante_id', $ids)
                ->whereIn('estatus', [IngresoPostulanteModel::ESTATUS_EN_ESPERA, IngresoPostulanteModel::ESTATUS_ASIGNADO_JEFATURA])
                ->get();

            foreach ($postulantes as $p) {
                $p->usuario_jefatura_id = $usuarioJefaturaId;
                $p->estatus = IngresoPostulanteModel::ESTATUS_ASIGNADO_JEFATURA;
                $p->fecha_asignacion_jefe = $ahora;
                if ($observaciones !== null && trim($observaciones) !== '') {
                    $p->observaciones = trim($observaciones);
                }
                $p->actualizado_en = $ahora;
                $p->save();
                $actualizados++;
            }
        });

        if ($actualizados === 0) {
            throw new InvalidArgumentException('Ninguno de los postulantes seleccionados está disponible para asignación a Jefatura.', 422);
        }

        return ['actualizados' => $actualizados, 'usuario_jefatura_id' => $usuarioJefaturaId];
    }

    /**
     * Etapa 3: Jefatura aprueba (→ ENTREVISTA) o rechaza (→ RECHAZADO) por individuo o lote.
     * Valida estrictamente que cada postulante esté asignado al jefe actual (salvo Administrador).
     *
     * @param list<int> $ids
     * @return array{actualizados: int, estatus_nuevo: string}
     */
    public function decisionJefaturaLote(
        array $ids,
        string $decision,
        int $usuarioActualId,
        bool $esAdministrador,
        ?string $observaciones = null
    ): array {
        if ($ids === []) {
            throw new InvalidArgumentException('Debes seleccionar al menos un candidato.', 422);
        }

        $dec = strtoupper(trim($decision));
        if (!in_array($dec, ['APROBAR', 'RECHAZAR'], true)) {
            throw new InvalidArgumentException('Decisión inválida. Usa APROBAR o RECHAZAR.', 422);
        }

        $nuevoEstatus = $dec === 'APROBAR'
            ? IngresoPostulanteModel::ESTATUS_ENTREVISTA
            : IngresoPostulanteModel::ESTATUS_RECHAZADO;

        $postulantes = IngresoPostulanteModel::query()
            ->whereIn('ingreso_postulante_id', $ids)
            ->get();

        if ($postulantes->isEmpty()) {
            throw new InvalidArgumentException('No se encontraron los candidatos indicados.', 404);
        }

        foreach ($postulantes as $p) {
            if (!$esAdministrador && (int) $p->usuario_jefatura_id !== $usuarioActualId) {
                throw new InvalidArgumentException('No tienes permiso para decidir sobre candidatos asignados a otra jefatura.', 403);
            }
        }

        $ahora = new DateTimeImmutable();
        $actualizados = 0;

        DB::connection()->transaction(static function () use ($postulantes, $nuevoEstatus, $observaciones, $ahora, &$actualizados): void {
            foreach ($postulantes as $p) {
                if ((string) $p->estatus !== IngresoPostulanteModel::ESTATUS_ASIGNADO_JEFATURA) {
                    continue;
                }
                $p->estatus = $nuevoEstatus;
                $p->fecha_decision_jefe = $ahora;
                if ($observaciones !== null && trim($observaciones) !== '') {
                    $p->observaciones = trim($observaciones);
                }
                $p->actualizado_en = $ahora;
                $p->save();
                $actualizados++;
            }
        });

        if ($actualizados === 0) {
            throw new InvalidArgumentException('Los candidatos seleccionados no están en revisión de Jefatura.', 422);
        }

        return ['actualizados' => $actualizados, 'estatus_nuevo' => $nuevoEstatus];
    }

    /**
     * Etapa 4A: Resultado de Entrevista (→ SELECCIONADO o RECHAZADO).
     *
     * @param list<int> $ids
     * @return array{actualizados: int, estatus_nuevo: string}
     */
    public function decisionEntrevistaLote(array $ids, string $decision, ?string $observaciones = null): array
    {
        if ($ids === []) {
            throw new InvalidArgumentException('Debes seleccionar al menos un candidato en entrevista.', 422);
        }

        $dec = strtoupper(trim($decision));
        if (!in_array($dec, ['SELECCIONAR', 'APROBAR', 'RECHAZAR'], true)) {
            throw new InvalidArgumentException('Decisión de entrevista inválida.', 422);
        }

        $nuevoEstatus = $dec === 'RECHAZAR'
            ? IngresoPostulanteModel::ESTATUS_RECHAZADO
            : IngresoPostulanteModel::ESTATUS_SELECCIONADO;

        $ahora = new DateTimeImmutable();
        $actualizados = 0;

        DB::connection()->transaction(static function () use ($ids, $nuevoEstatus, $observaciones, $ahora, &$actualizados): void {
            $postulantes = IngresoPostulanteModel::query()
                ->whereIn('ingreso_postulante_id', $ids)
                ->where('estatus', IngresoPostulanteModel::ESTATUS_ENTREVISTA)
                ->get();

            foreach ($postulantes as $p) {
                $p->estatus = $nuevoEstatus;
                $p->fecha_entrevista = $ahora;
                if ($observaciones !== null && trim($observaciones) !== '') {
                    $p->observaciones = trim($observaciones);
                }
                $p->actualizado_en = $ahora;
                $p->save();
                $actualizados++;
            }
        });

        if ($actualizados === 0) {
            throw new InvalidArgumentException('Ninguno de los postulantes seleccionados se encuentra en etapa de Entrevista.', 422);
        }

        return ['actualizados' => $actualizados, 'estatus_nuevo' => $nuevoEstatus];
    }

    /**
     * Etapa 4B: Devuelve los recaudos requeridos (títulos según nivel académico, recaudos base y cursos cargados).
     *
     * @return array<string, mixed>
     */
    public function recaudosRequeridosPostulante(int $ingresoPostulanteId): array
    {
        $postulante = IngresoPostulanteModel::query()
            ->with(['nivelAcademico', 'carrera', 'documentos'])
            ->find($ingresoPostulanteId);

        if (!$postulante instanceof IngresoPostulanteModel) {
            throw new InvalidArgumentException('Postulante no encontrado.', 404);
        }

        $nivel = $postulante->nivelAcademico;
        $jerarquia = $nivel instanceof NivelAcademicosModel ? (int) $nivel->jerarquia : 1;

        $idCedula = $this->catalogos->resolverTipoDocumentoPorPalabras(['cédula', 'cedula'], 1);
        $idRif = $this->catalogos->resolverTipoDocumentoPorPalabras(['registro de información fiscal', 'rif'], 1);
        $idRefBancaria = $this->catalogos->resolverTipoDocumentoPorPalabras(['referencia bancaria'], 15);
        $idConstTrabajo = $this->catalogos->resolverTipoDocumentoPorPalabras(['constancia de trabajos anteriores'], 15);
        $idBachiller = $this->catalogos->resolverTipoDocumentoPorPalabras(['título de bachiller', 'bachiller'], 8);
        $idUniv = $this->catalogos->resolverTipoDocumentoPorPalabras(['título de educación universitaria', 'tsu'], 8);
        $idPostgrado = $this->catalogos->resolverTipoDocumentoPorPalabras(['maestría', 'doctorado', 'especialización'], 9);

        $titulosRequeridos = [];
        if ($jerarquia >= 2 && $jerarquia <= 6) {
            $titulosRequeridos[] = [
                'clave' => 'titulo_bachiller',
                'tipo_documento_id' => $idBachiller,
                'etiqueta' => 'Título de Bachiller',
                'obligatorio' => true,
            ];
        }
        if ($jerarquia === 4) {
            $titulosRequeridos[] = [
                'clave' => 'titulo_tsu',
                'tipo_documento_id' => $idUniv,
                'etiqueta' => 'Título de Técnico Superior Universitario (TSU)',
                'obligatorio' => true,
            ];
        } elseif ($jerarquia === 5 || $jerarquia === 6) {
            $titulosRequeridos[] = [
                'clave' => 'titulo_universitario',
                'tipo_documento_id' => $idUniv,
                'etiqueta' => 'Título Profesional Universitario',
                'obligatorio' => true,
            ];
        } elseif ($jerarquia >= 7) {
            $titulosRequeridos[] = [
                'clave' => 'titulo_universitario',
                'tipo_documento_id' => $idUniv,
                'etiqueta' => 'Título Profesional Universitario (Base)',
                'obligatorio' => true,
            ];
            $titulosRequeridos[] = [
                'clave' => 'titulo_postgrado',
                'tipo_documento_id' => $idPostgrado,
                'etiqueta' => 'Título de Postgrado (Especialización / Maestría / Doctorado)',
                'obligatorio' => true,
            ];
        }

        $recaudosBase = [
            [
                'clave' => 'recaudo_cedula',
                'tipo_documento_id' => $idCedula,
                'etiqueta' => 'Cédula de Identidad',
                'obligatorio' => true,
            ],
            [
                'clave' => 'recaudo_rif',
                'tipo_documento_id' => $idRif,
                'etiqueta' => 'RIF Vigente',
                'obligatorio' => true,
            ],
            [
                'clave' => 'recaudo_referencia_bancaria',
                'tipo_documento_id' => $idRefBancaria,
                'etiqueta' => 'Referencia Bancaria',
                'obligatorio' => true,
            ],
            [
                'clave' => 'recaudo_constancia_laboral',
                'tipo_documento_id' => $idConstTrabajo,
                'etiqueta' => 'Constancias de Trabajos Anteriores',
                'obligatorio' => false,
            ],
        ];

        $docsCargados = [];
        $cursos = [];
        foreach ($postulante->documentos as $doc) {
            $item = [
                'ingreso_doc_id' => (int) $doc->ingreso_doc_id,
                'tipo_documento_id' => (int) $doc->tipo_documento_id,
                'categoria' => (string) $doc->categoria,
                'etiqueta_detalle' => (string) ($doc->etiqueta_detalle ?? ''),
                'nombre_original' => (string) $doc->nombre_original,
                'formato' => (string) $doc->formato,
            ];
            if ($doc->categoria === IngresoPostulanteDocumentoModel::CAT_CURSO) {
                $cursos[] = $item;
            } else {
                $claveDoc = (string) ($doc->etiqueta_detalle ?: '');
                if ($claveDoc !== '') {
                    $docsCargados[$claveDoc] = $item;
                }
            }
        }

        foreach ($titulosRequeridos as &$t) {
            $t['cargado'] = isset($docsCargados[$t['clave']]);
            $t['archivo'] = $docsCargados[$t['clave']] ?? null;
        }
        unset($t);

        foreach ($recaudosBase as &$r) {
            $r['cargado'] = isset($docsCargados[$r['clave']]);
            $r['archivo'] = $docsCargados[$r['clave']] ?? null;
        }
        unset($r);

        return [
            'postulante' => [
                'ingreso_postulante_id' => (int) $postulante->ingreso_postulante_id,
                'nombre_completo' => CatalogosService::formatearNombre($postulante->primer_nombre, '', $postulante->primer_apellido, ''),
                'nivel_academico' => (string) ($nivel?->nivel_academico ?? ''),
                'jerarquia' => $jerarquia,
                'carrera' => (string) ($postulante->carrera?->carrera ?? 'N/A'),
                'estatus' => (string) $postulante->estatus,
            ],
            'titulos' => $titulosRequeridos,
            'recaudos_base' => $recaudosBase,
            'cursos' => $cursos,
        ];
    }

    /**
     * Etapa 4C: Carga títulos, recaudos base y cursos dinámicos. Si todos los obligatorios están listos, pasa a `PENDIENTE`.
     *
     * @param array<string, mixed> $datos
     * @param array<string, mixed> $archivos
     * @return array<string, mixed>
     */
    public function cargarExpedientePostulante(
        int $ingresoPostulanteId,
        array $datos,
        array $archivos,
        ?int $usuarioId,
        GestorDocumentos $gestor
    ): array {
        $postulante = IngresoPostulanteModel::query()->find($ingresoPostulanteId);
        if (!$postulante instanceof IngresoPostulanteModel) {
            throw new InvalidArgumentException('Postulante no encontrado.', 404);
        }

        if (!in_array((string) $postulante->estatus, [IngresoPostulanteModel::ESTATUS_SELECCIONADO, IngresoPostulanteModel::ESTATUS_PENDIENTE], true)) {
            throw new InvalidArgumentException('Solo se puede cargar el expediente para postulantes Seleccionados o Pendientes.', 422);
        }

        $infoRecaudos = $this->recaudosRequeridosPostulante($ingresoPostulanteId);
        $ahora = new DateTimeImmutable();
        $guardados = 0;

        $definiciones = array_merge($infoRecaudos['titulos'], $infoRecaudos['recaudos_base']);
        foreach ($definiciones as $def) {
            $clave = (string) $def['clave'];
            $archivo = $archivos[$clave] ?? null;
            if (!is_array($archivo) || (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }
            $categoria = str_starts_with($clave, 'titulo_')
                ? IngresoPostulanteDocumentoModel::CAT_TITULO
                : IngresoPostulanteDocumentoModel::CAT_RECAUDO_BASE;

            $meta = $gestor->subirParaPostulante($archivo, $ingresoPostulanteId, $clave);

            IngresoPostulanteDocumentoModel::query()
                ->where('ingreso_postulante_id', $ingresoPostulanteId)
                ->where('etiqueta_detalle', $clave)
                ->delete();

            IngresoPostulanteDocumentoModel::query()->create([
                'ingreso_postulante_id' => $ingresoPostulanteId,
                'tipo_documento_id' => (int) $def['tipo_documento_id'],
                'categoria' => $categoria,
                'etiqueta_detalle' => $clave,
                'ruta' => $meta['ruta'],
                'nombre_original' => $meta['nombre_original'],
                'tamano' => $meta['tamano'],
                'formato' => $meta['formato'],
                'usuario_subida_id' => $usuarioId,
                'fecha_subida' => $ahora,
            ]);
            $guardados++;
        }

        // Cursos dinámicos (múltiples archivos)
        $idCursoDoc = $this->catalogos->resolverTipoDocumentoPorPalabras(['certificado de curso', 'curso'], 8);
        $titulosCursos = is_array($datos['cursos_titulos'] ?? null) ? $datos['cursos_titulos'] : [];
        $archivosCursos = $this->normalizarArchivosMultiples($archivos['cursos_archivos'] ?? null);

        foreach ($archivosCursos as $indice => $archivoCurso) {
            if ((int) ($archivoCurso['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }
            $nombreCurso = trim((string) ($titulosCursos[$indice] ?? 'Curso / Certificación #' . ($indice + 1)));
            $meta = $gestor->subirParaPostulante($archivoCurso, $ingresoPostulanteId, 'curso_' . ($indice + 1));

            IngresoPostulanteDocumentoModel::query()->create([
                'ingreso_postulante_id' => $ingresoPostulanteId,
                'tipo_documento_id' => $idCursoDoc,
                'categoria' => IngresoPostulanteDocumentoModel::CAT_CURSO,
                'etiqueta_detalle' => substr($nombreCurso !== '' ? $nombreCurso : 'Curso', 0, 180),
                'ruta' => $meta['ruta'],
                'nombre_original' => $meta['nombre_original'],
                'tamano' => $meta['tamano'],
                'formato' => $meta['formato'],
                'usuario_subida_id' => $usuarioId,
                'fecha_subida' => $ahora,
            ]);
            $guardados++;
        }

        // Verificar si todos los obligatorios están cargados para promover a PENDIENTE
        $estadoActualizado = $this->recaudosRequeridosPostulante($ingresoPostulanteId);
        $todosObligatoriosOk = true;
        foreach (array_merge($estadoActualizado['titulos'], $estadoActualizado['recaudos_base']) as $item) {
            if (!empty($item['obligatorio']) && empty($item['cargado'])) {
                $todosObligatoriosOk = false;
                break;
            }
        }

        if ($todosObligatoriosOk && (string) $postulante->estatus === IngresoPostulanteModel::ESTATUS_SELECCIONADO) {
            $postulante->estatus = IngresoPostulanteModel::ESTATUS_PENDIENTE;
            $postulante->observaciones = 'Expediente base y títulos completados. En espera de notificación y contrato.';
            $postulante->actualizado_en = $ahora;
            $postulante->save();
        }

        return [
            'documentos_guardados' => $guardados,
            'obligatorios_completos' => $todosObligatoriosOk,
            'estatus' => (string) $postulante->estatus,
            'detalle' => $estadoActualizado,
        ];
    }

    /**
     * Etapa 5: Carga Notificación y Contrato, crea el Empleado con `estatus_actual = 2` (En espera)
     * y transfiere todo su expediente a `public.documentos`.
     *
     * @param array<string, mixed> $datos
     * @param array<string, mixed> $archivos
     * @return array<string, mixed>
     */
    public function formalizarAEmpleado(
        int $ingresoPostulanteId,
        array $datos,
        array $archivos,
        ?int $usuarioId,
        GestorDocumentos $gestor
    ): array {
        $postulante = IngresoPostulanteModel::query()->with('documentos')->find($ingresoPostulanteId);
        if (!$postulante instanceof IngresoPostulanteModel) {
            throw new InvalidArgumentException('Postulante no encontrado.', 404);
        }
        if ((string) $postulante->estatus !== IngresoPostulanteModel::ESTATUS_PENDIENTE) {
            throw new InvalidArgumentException('El postulante debe estar en estatus PENDIENTE para poder formalizarlo.', 422);
        }

        $archivoNotificacion = $archivos['notificacion'] ?? null;
        $archivoContrato = $archivos['contrato'] ?? null;
        if (!is_array($archivoNotificacion) || (int) ($archivoNotificacion['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Debes adjuntar el documento de Notificación de ingreso.', 422);
        }
        if (!is_array($archivoContrato) || (int) ($archivoContrato['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Debes adjuntar el Contrato Laboral firmado.', 422);
        }

        $nacionalidad = substr(strtoupper(trim((string) ($datos['nacionalidad'] ?? 'V'))), 0, 1);
        $cedula = (int) ($datos['cedula'] ?? 0);
        $fechaNac = FechaHelper::aIso((string) ($datos['fecha_nacimiento'] ?? ''));
        $genero = trim((string) ($datos['genero'] ?? 'Masculino'));
        $dependenciaId = (int) ($datos['dependencia_id'] ?? 0);
        $departamentoId = (int) ($datos['departamento_id'] ?? 0);
        $cargoId = (int) ($datos['cargo_id'] ?? 0);
        $estatusId = (int) ($datos['estatus_id'] ?? 1);
        $numeroContrato = trim((string) ($datos['numero_contrato'] ?? ''));
        $tiempoContrato = trim((string) ($datos['tiempo_contrato'] ?? 'Tiempo Indeterminado'));
        $fechaIngreso = FechaHelper::aIso((string) ($datos['fecha_ingreso'] ?? date('Y-m-d')));

        if (!in_array($nacionalidad, ['V', 'E'], true) || $cedula <= 0) {
            throw new InvalidArgumentException('Nacionalidad o cédula inválida.', 422);
        }
        if (PersonasModel::query()->where('nacionalidad', $nacionalidad)->where('cedula', $cedula)->exists()) {
            throw new InvalidArgumentException('Ya existe una persona registrada con esa nacionalidad y cédula.', 422);
        }
        if ($fechaNac === '') {
            throw new InvalidArgumentException('La fecha de nacimiento es obligatoria.', 422);
        }
        if ($dependenciaId <= 0 || $departamentoId <= 0 || $cargoId <= 0) {
            throw new InvalidArgumentException('Dependencia, departamento y cargo son obligatorios.', 422);
        }
        if ($numeroContrato === '') {
            throw new InvalidArgumentException('El número de contrato es obligatorio.', 422);
        }

        $idDocNotif = $this->catalogos->resolverTipoDocumentoPorPalabras(['notificación de ingreso', 'notificacion'], 15);
        $idDocContrato = $this->catalogos->resolverTipoDocumentoPorPalabras(['contrato laboral firmado', 'contrato laboral'], 15);
        $ahora = new DateTimeImmutable();

        $resultado = DB::connection()->transaction(function () use (
            $postulante,
            $datos,
            $nacionalidad,
            $cedula,
            $fechaNac,
            $genero,
            $dependenciaId,
            $departamentoId,
            $cargoId,
            $estatusId,
            $numeroContrato,
            $tiempoContrato,
            $fechaIngreso,
            $archivoNotificacion,
            $archivoContrato,
            $idDocNotif,
            $idDocContrato,
            $usuarioId,
            $ahora,
            $gestor
        ): array {
            $persona = PersonasModel::query()->create([
                'primer_nombre' => $postulante->primer_nombre,
                'segundo_nombre' => substr(trim((string) ($datos['segundo_nombre'] ?? '')), 0, 100),
                'primer_apellido' => $postulante->primer_apellido,
                'segundo_apellido' => substr(trim((string) ($datos['segundo_apellido'] ?? '')), 0, 100),
                'genero' => substr($genero, 0, 15),
                'cedula' => $cedula,
                'nacionalidad' => $nacionalidad,
                'fecha_nacimiento' => $fechaNac,
                'estado_civil_id' => !empty($datos['estado_civil_id']) ? (int) $datos['estado_civil_id'] : null,
            ]);

            if (trim($postulante->telefono) !== '') {
                TelefonoPersonasModel::query()->create([
                    'persona_id' => (int) $persona->persona_id,
                    'numero_telefono' => $postulante->telefono,
                    'emergencia' => false,
                ]);
            }

            // Entra con estatus_actual = 2 ("En espera" — pendiente terminar de completar ficha definitiva)
            $empleado = EmpleadosModel::query()->create([
                'persona_id' => (int) $persona->persona_id,
                'dependencia_id' => $dependenciaId,
                'departamento_id' => $departamentoId,
                'estatus_id' => $estatusId > 0 ? $estatusId : 1,
                'cargo_id' => $cargoId,
                'nivel_academico_id' => (int) $postulante->nivel_academico_id,
                'carrera_id' => $postulante->carrera_id,
                'codigo_empleado' => substr((string) $cedula, 0, 10),
                'estatus_actual' => 2,
                'correo' => trim((string) ($datos['correo'] ?? '')) ?: null,
            ]);

            $movimiento = DetalleMovimientoModel::query()->create([
                'empleado_id' => (int) $empleado->empleado_id,
                'tpmovimiento_id' => 1, // Ingreso de Personal
                'codigo' => substr('ING-' . $empleado->empleado_id, 0, 10),
            ]);

            DetalleIngresoModel::query()->create([
                'dtmovimiento_id' => (int) $movimiento->dtmovimiento_id,
                'tiempo_contrato' => substr($tiempoContrato, 0, 30),
                'periodo_prueba' => !empty($datos['periodo_prueba']),
                'numero_contrato' => substr($numeroContrato, 0, 30),
                'fecha_ingreso' => $fechaIngreso !== '' ? $fechaIngreso : date('Y-m-d'),
            ]);

            // Transferir documentos previamente cargados al expediente oficial
            foreach ($postulante->documentos as $docPost) {
                $esCurso = $docPost->categoria === IngresoPostulanteDocumentoModel::CAT_CURSO;
                $docExp = $gestor->transferirPostulanteAExpediente(
                    (string) $docPost->ruta,
                    (string) $docPost->nombre_original,
                    (int) $docPost->tipo_documento_id,
                    (int) $empleado->empleado_id,
                    $esCurso
                );
                $docPost->documento_id = (int) $docExp->documentos_id;
                $docPost->save();
            }

            // Subir Notificación y Contrato directamente al expediente oficial
            $docNotif = $gestor->subir($archivoNotificacion, $idDocNotif, (int) $empleado->empleado_id);
            $docCont = $gestor->subir($archivoContrato, $idDocContrato, (int) $empleado->empleado_id);

            $postulante->nacionalidad = $nacionalidad;
            $postulante->cedula = $cedula;
            $postulante->persona_id = (int) $persona->persona_id;
            $postulante->empleado_id = (int) $empleado->empleado_id;
            $postulante->estatus = IngresoPostulanteModel::ESTATUS_FORMALIZADO;
            $postulante->fecha_formalizacion = $ahora;
            $postulante->observaciones = "Formalizado como Empleado #{$empleado->empleado_id} en estatus En espera (ficha pendiente). Contrato: {$numeroContrato}.";
            $postulante->usuario_registro_id = $usuarioId ?? $postulante->usuario_registro_id;
            $postulante->actualizado_en = $ahora;
            $postulante->save();

            return [
                'ingreso_postulante_id' => (int) $postulante->ingreso_postulante_id,
                'persona_id' => (int) $persona->persona_id,
                'empleado_id' => (int) $empleado->empleado_id,
                'estatus_actual_empleado' => 2,
                'documento_notificacion_id' => (int) $docNotif->documentos_id,
                'documento_contrato_id' => (int) $docCont->documentos_id,
            ];
        });

        return $resultado;
    }

    /**
     * Normaliza archivos múltiples enviados como `cursos_archivos[]`.
     *
     * @return list<array<string, mixed>>
     */
    private function normalizarArchivosMultiples(mixed $campo): array
    {
        if (!is_array($campo) || !isset($campo['name'])) {
            return [];
        }
        if (!is_array($campo['name'])) {
            return [$campo];
        }

        $lista = [];
        foreach ($campo['name'] as $idx => $nombre) {
            $lista[] = [
                'name' => $nombre,
                'type' => $campo['type'][$idx] ?? '',
                'tmp_name' => $campo['tmp_name'][$idx] ?? '',
                'error' => $campo['error'][$idx] ?? UPLOAD_ERR_NO_FILE,
                'size' => $campo['size'][$idx] ?? 0,
            ];
        }

        return $lista;
    }
}

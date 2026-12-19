<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Movimientos\JubiladoRegistroModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\PersonasModel;
use App\Utils\FechaHelper;
use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as DB;
use InvalidArgumentException;

/**
 * Servicio base del módulo de Registro de Jubilados INCES.
 * Contempla reglas de jubilación Reglamentaria, Especial, Reconvención Laboral y control de Fe de Vida.
 */
final class JubiladosService
{
    public const ETIQUETAS_TIPO = [
        JubiladoRegistroModel::TIPO_REGLAMENTARIA => 'Reglamentaria',
        JubiladoRegistroModel::TIPO_ESPECIAL => 'Especial',
        JubiladoRegistroModel::TIPO_RECONVENCION => 'Reconvención Laboral',
    ];

    public const ETIQUETAS_SUBTIPO_ESPECIAL = [
        JubiladoRegistroModel::SUBTIPO_COMPENSACION_EDAD => 'Compensación de edad por servicio',
        JubiladoRegistroModel::SUBTIPO_SALUD_INCAPACIDAD => 'Salud / Incapacidad',
        JubiladoRegistroModel::SUBTIPO_MERITO => 'Mérito institucional (Gerencia General)',
    ];

    /**
     * Lista los registros de jubilados con filtros múltiples y rango de fechas (inicio, fin o ambas).
     *
     * @param array<string, mixed> $filtros
     * @return array{data: list<array<string, mixed>>, resumen: array<string, int>}
     */
    public function listar(array $filtros = []): array
    {
        $consulta = DB::table('jubilados_registros AS j')
            ->join('empleados AS e', 'e.empleado_id', '=', 'j.empleado_id')
            ->join('personas AS p', 'p.persona_id', '=', 'e.persona_id')
            ->leftJoin('departamentos AS dep', 'dep.departamento_id', '=', 'e.departamento_id')
            ->leftJoin('dependencias AS sed', 'sed.dependencia_id', '=', 'e.dependencia_id')
            ->leftJoin('cargo AS cg', 'cg.cargo_id', '=', 'e.cargo_id')
            ->select([
                'j.jubilado_id',
                'j.empleado_id',
                'j.tipo_jubilacion',
                'j.subtipo_especial',
                'j.aprobacion_gerencia_general',
                'j.anos_servicio',
                'j.edad_al_jubilar',
                'j.fecha_jubilacion',
                'j.numero_resolucion',
                'j.fe_vida_vigente',
                'j.fe_vida_fecha_ultima',
                'j.fe_vida_fecha_vencimiento',
                'j.reside_exterior',
                'j.pais_residencia',
                'j.estatus',
                'j.observaciones',
                'p.primer_nombre',
                'p.segundo_nombre',
                'p.primer_apellido',
                'p.segundo_apellido',
                'p.nacionalidad',
                'p.cedula',
                'dep.departamento',
                'sed.dependencia',
                'cg.cargo',
            ])
            ->orderByDesc('j.fecha_jubilacion')
            ->orderByDesc('j.jubilado_id');

        $tipo = strtoupper(trim((string) ($filtros['tipo_jubilacion'] ?? '')));
        if ($tipo !== '' && $tipo !== 'TODOS' && in_array($tipo, JubiladoRegistroModel::TIPOS_VALIDOS, true)) {
            $consulta->where('j.tipo_jubilacion', $tipo);
        }

        $estatus = strtoupper(trim((string) ($filtros['estatus'] ?? '')));
        if ($estatus !== '' && $estatus !== 'TODOS' && in_array($estatus, JubiladoRegistroModel::ESTATUS_VALIDOS, true)) {
            $consulta->where('j.estatus', $estatus);
        }

        if (isset($filtros['fe_vida_vigente']) && in_array((string) $filtros['fe_vida_vigente'], ['0', '1'], true)) {
            $consulta->where('j.fe_vida_vigente', (string) $filtros['fe_vida_vigente'] === '1');
        }

        $fechaInicio = FechaHelper::aIso((string) ($filtros['fecha_inicio'] ?? ''));
        $fechaFin = FechaHelper::aIso((string) ($filtros['fecha_fin'] ?? ''));
        if ($fechaInicio !== '') {
            $consulta->where('j.fecha_jubilacion', '>=', $fechaInicio);
        }
        if ($fechaFin !== '') {
            $consulta->where('j.fecha_jubilacion', '<=', $fechaFin);
        }

        $filas = $consulta->get();
        $data = [];
        $reglamentaria = 0;
        $especial = 0;
        $reconvencion = 0;
        $feVidaPendiente = 0;

        foreach ($filas as $f) {
            $tipoReg = (string) $f->tipo_jubilacion;
            $feVigente = (bool) ($f->fe_vida_vigente ?? false);

            if ($tipoReg === JubiladoRegistroModel::TIPO_REGLAMENTARIA) {
                $reglamentaria++;
            } elseif ($tipoReg === JubiladoRegistroModel::TIPO_ESPECIAL) {
                $especial++;
            } elseif ($tipoReg === JubiladoRegistroModel::TIPO_RECONVENCION) {
                $reconvencion++;
            }
            if (!$feVigente) {
                $feVidaPendiente++;
            }

            $data[] = [
                'jubilado_id' => (int) $f->jubilado_id,
                'empleado_id' => (int) $f->empleado_id,
                'nombre_completo' => CatalogosService::formatearNombre(
                    (string) $f->primer_nombre,
                    (string) $f->segundo_nombre,
                    (string) $f->primer_apellido,
                    (string) $f->segundo_apellido
                ),
                'cedula' => CatalogosService::formatearCedula((string) $f->nacionalidad, (int) $f->cedula),
                'cargo' => (string) ($f->cargo ?? 'Sin cargo'),
                'departamento' => (string) ($f->departamento ?? 'Sin departamento'),
                'dependencia' => (string) ($f->dependencia ?? 'Sin sede'),
                'tipo_jubilacion' => $tipoReg,
                'tipo_label' => self::ETIQUETAS_TIPO[$tipoReg] ?? $tipoReg,
                'subtipo_especial' => (string) ($f->subtipo_especial ?? ''),
                'aprobacion_gerencia_general' => (bool) ($f->aprobacion_gerencia_general ?? false),
                'anos_servicio' => $f->anos_servicio !== null ? (int) $f->anos_servicio : null,
                'edad_al_jubilar' => $f->edad_al_jubilar !== null ? (int) $f->edad_al_jubilar : null,
                'fecha_jubilacion' => (string) ($f->fecha_jubilacion ?? ''),
                'numero_resolucion' => (string) ($f->numero_resolucion ?? ''),
                'fe_vida_vigente' => $feVigente,
                'fe_vida_fecha_ultima' => (string) ($f->fe_vida_fecha_ultima ?? ''),
                'fe_vida_fecha_vencimiento' => (string) ($f->fe_vida_fecha_vencimiento ?? ''),
                'reside_exterior' => (bool) ($f->reside_exterior ?? false),
                'pais_residencia' => (string) ($f->pais_residencia ?? ''),
                'estatus' => (string) $f->estatus,
                'observaciones' => (string) ($f->observaciones ?? ''),
            ];
        }

        return [
            'data' => $data,
            'resumen' => [
                'total' => count($data),
                'reglamentaria' => $reglamentaria,
                'especial' => $especial,
                'reconvencion' => $reconvencion,
                'fe_vida_pendiente' => $feVidaPendiente,
            ],
        ];
    }

    /**
     * Calcula edad, años de servicio y elegibilidad según normativa de jubilación INCES.
     *
     * @return array<string, mixed>|null
     */
    public function evaluarRequisitosEmpleado(int $empleadoId): ?array
    {
        $empleado = EmpleadosModel::query()->with(['persona', 'cargo', 'departamento', 'dependencia'])->find($empleadoId);
        $persona = $empleado instanceof EmpleadosModel ? $empleado->getRelationValue('persona') : null;
        if (!$empleado instanceof EmpleadosModel || !$persona instanceof PersonasModel) {
            return null;
        }

        $hoy = new DateTimeImmutable('today');
        $edad = 0;
        if ($persona->fecha_nacimiento !== null) {
            $edad = (int) $persona->fecha_nacimiento->diff($hoy)->y;
        }

        $fechaIngreso = DB::table('detalle_movimiento AS dm')
            ->join('detalle_ingreso AS di', 'di.dtmovimiento_id', '=', 'dm.dtmovimiento_id')
            ->where('dm.empleado_id', $empleadoId)
            ->orderBy('di.fecha_ingreso', 'asc')
            ->value('di.fecha_ingreso');

        $anosServicio = 0;
        if (is_string($fechaIngreso) && $fechaIngreso !== '') {
            $dtIng = DateTimeImmutable::createFromFormat('!Y-m-d', substr($fechaIngreso, 0, 10));
            if ($dtIng instanceof DateTimeImmutable && $dtIng <= $hoy) {
                $anosServicio = (int) $dtIng->diff($hoy)->y;
            }
        }

        $esMujer = str_starts_with(strtolower(trim((string) $persona->genero)), 'f');
        $cumplePor35 = $anosServicio >= 35;
        $cumpleMujer = $esMujer && $edad >= 55 && $anosServicio >= 15;
        $cumpleHombre = !$esMujer && $edad >= 60 && $anosServicio >= 25;
        $cumpleReglamentaria = $cumplePor35 || $cumpleMujer || $cumpleHombre;

        $motivoSugerido = $cumpleReglamentaria
            ? ($cumplePor35
                ? 'Cumple con 35 años de servicio sin importar la edad.'
                : ($esMujer
                    ? 'Cumple regla reglamentaria femenina (≥ 55 años de edad y ≥ 15 de servicio).'
                    : 'Cumple regla reglamentaria masculina (≥ 60 años de edad y ≥ 25 de servicio).'))
            : 'No alcanza todavía la regla reglamentaria; evalúe Jubilación Especial o Reconvención Laboral.';

        return [
            'empleado_id' => $empleadoId,
            'nombre_completo' => CatalogosService::nombreCompletoPersona($persona),
            'cedula' => CatalogosService::formatearCedula((string) $persona->nacionalidad, (int) $persona->cedula),
            'genero' => (string) $persona->genero,
            'edad' => $edad,
            'anos_servicio' => $anosServicio,
            'fecha_ingreso' => is_string($fechaIngreso) ? substr($fechaIngreso, 0, 10) : '',
            'cargo' => (string) ($empleado->cargo?->cargo ?? ''),
            'departamento' => (string) ($empleado->departamento?->departamento ?? ''),
            'cumple_reglamentaria' => $cumpleReglamentaria,
            'tipo_sugerido' => $cumpleReglamentaria
                ? JubiladoRegistroModel::TIPO_REGLAMENTARIA
                : JubiladoRegistroModel::TIPO_ESPECIAL,
            'motivo_evaluacion' => $motivoSugerido,
        ];
    }

    /**
     * Guarda el registro base de un jubilado (crea o actualiza) y almacena en Expediente los soportes adjuntos.
     *
     * @param array<string, mixed> $datos
     * @param array<string, mixed> $archivos
     * @return array<string, mixed>
     */
    public function registrarBase(
        array $datos,
        array $archivos,
        ?int $usuarioId,
        ?GestorDocumentos $gestor,
        CatalogosService $catalogos
    ): array {
        $empleadoId = (int) ($datos['empleado_id'] ?? 0);
        if ($empleadoId <= 0) {
            throw new InvalidArgumentException('Debes seleccionar un empleado válido.', 422);
        }

        $tipo = strtoupper(trim((string) ($datos['tipo_jubilacion'] ?? '')));
        if (!in_array($tipo, JubiladoRegistroModel::TIPOS_VALIDOS, true)) {
            throw new InvalidArgumentException('Tipo de jubilación inválido.', 422);
        }

        $subtipo = strtoupper(trim((string) ($datos['subtipo_especial'] ?? '')));
        if ($tipo === JubiladoRegistroModel::TIPO_ESPECIAL) {
            if (!in_array($subtipo, JubiladoRegistroModel::SUBTIPOS_ESPECIAL_VALIDOS, true)) {
                throw new InvalidArgumentException('Para jubilación especial debes indicar el subtipo (compensación, salud o mérito).', 422);
            }
        } else {
            $subtipo = '';
        }

        $resideExterior = !empty($datos['reside_exterior']) && !in_array(strtolower((string) $datos['reside_exterior']), ['0', 'false', 'no'], true);
        $feVidaVigente = !empty($datos['fe_vida_vigente']) && !in_array(strtolower((string) $datos['fe_vida_vigente']), ['0', 'false', 'no'], true);
        $aprobGerencia = !empty($datos['aprobacion_gerencia_general']) && !in_array(strtolower((string) $datos['aprobacion_gerencia_general']), ['0', 'false', 'no'], true);

        $fechaJub = FechaHelper::aIso((string) ($datos['fecha_jubilacion'] ?? ''));
        if ($fechaJub === '') {
            $fechaJub = date('Y-m-d');
        }

        $estatus = strtoupper(trim((string) ($datos['estatus'] ?? JubiladoRegistroModel::ESTATUS_EN_TRAMITE)));
        if (!in_array($estatus, JubiladoRegistroModel::ESTATUS_VALIDOS, true)) {
            $estatus = JubiladoRegistroModel::ESTATUS_EN_TRAMITE;
        }

        $evaluacion = $this->evaluarRequisitosEmpleado($empleadoId);
        if ($evaluacion === null) {
            throw new InvalidArgumentException('Empleado no encontrado.', 404);
        }

        $registro = JubiladoRegistroModel::query()->updateOrCreate(
            ['empleado_id' => $empleadoId],
            [
                'tipo_jubilacion' => $tipo,
                'subtipo_especial' => $subtipo !== '' ? $subtipo : null,
                'aprobacion_gerencia_general' => $aprobGerencia,
                'anos_servicio' => isset($datos['anos_servicio']) && is_numeric($datos['anos_servicio'])
                    ? (int) $datos['anos_servicio']
                    : (int) $evaluacion['anos_servicio'],
                'edad_al_jubilar' => isset($datos['edad_al_jubilar']) && is_numeric($datos['edad_al_jubilar'])
                    ? (int) $datos['edad_al_jubilar']
                    : (int) $evaluacion['edad'],
                'fecha_jubilacion' => $fechaJub,
                'numero_resolucion' => substr(trim((string) ($datos['numero_resolucion'] ?? '')), 0, 50) ?: null,
                'fe_vida_vigente' => $feVidaVigente,
                'fe_vida_fecha_ultima' => FechaHelper::aIso((string) ($datos['fe_vida_fecha_ultima'] ?? '')) ?: null,
                'fe_vida_fecha_vencimiento' => FechaHelper::aIso((string) ($datos['fe_vida_fecha_vencimiento'] ?? '')) ?: null,
                'reside_exterior' => $resideExterior,
                'pais_residencia' => substr(trim((string) ($datos['pais_residencia'] ?? '')), 0, 100) ?: null,
                'exposicion_motivos_exterior' => trim((string) ($datos['exposicion_motivos_exterior'] ?? '')) ?: null,
                'estatus' => $estatus,
                'observaciones' => trim((string) ($datos['observaciones'] ?? '')) ?: null,
                'usuario_registro_id' => $usuarioId,
                'actualizado_en' => new DateTimeImmutable(),
            ]
        );

        // Guardar soportes opcionales adjuntos directamente en el Expediente
        if ($gestor !== null) {
            $mapaCampos = [
                'doc_cedula' => ['cedula', 'cédula'],
                'doc_partida' => ['partida de nacimiento del titular', 'partida'],
                'doc_carta_solicitud' => ['carta de solicitud de jubilación', 'jubilación'],
                'doc_constancia_trabajo' => ['constancia de trabajo'],
                'doc_informe_ivss' => ['informe médico', 'ivss'],
                'doc_computo_servicio' => ['cómputo de años de servicio', 'computo'],
                'doc_perfil_tecnico' => ['informe de perfil técnico', 'evaluación de desempeño'],
                'doc_acta_aceptacion' => ['acta de aceptación de reconvención'],
                'doc_planilla_fe_vida' => ['planilla de fe de vida', 'fe de vida'],
                'doc_rif' => ['registro de información fiscal', 'rif'],
                'doc_exposicion_exterior' => ['exposición de motivos (residencia en el exterior)', 'exterior'],
            ];

            foreach ($mapaCampos as $campo => $palabras) {
                $archivo = $archivos[$campo] ?? null;
                if (is_array($archivo) && (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $tipoDocId = $catalogos->resolverTipoDocumentoPorPalabras($palabras, 15);
                    $gestor->subir($archivo, $tipoDocId, $empleadoId);
                }
            }
        }

        return [
            'jubilado_id' => (int) $registro->jubilado_id,
            'empleado_id' => $empleadoId,
            'tipo_jubilacion' => $tipo,
            'estatus' => $estatus,
        ];
    }
}

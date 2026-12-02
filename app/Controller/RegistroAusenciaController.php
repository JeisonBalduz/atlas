<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Model\Asistencia\AusenciaJustificadaModel;
use App\Services\AusenciasRepososService;
use App\Services\CatalogosService;
use App\Services\ExploradorArchivosService;
use App\Services\GestorDocumentos;
use App\Services\VacacionesService;
use App\Utils\Config;
use flight\Engine;
use Illuminate\Database\Capsule\Manager as DB;
use InvalidArgumentException;
use Throwable;

/**
 * Controlador de ausencias justificadas (permisos y reposos médicos) conectado a PostgreSQL.
 */
final class RegistroAusenciaController extends BaseController
{
    private AusenciasRepososService $ausenciasService;
    private VacacionesService $vacacionesService;
    private ExploradorArchivosService $exploradorArchivos;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        ?AusenciasRepososService $ausenciasService = null,
        ?VacacionesService $vacacionesService = null,
        private ?GestorDocumentos $gestorDocumentos = null,
        ?ExploradorArchivosService $exploradorArchivos = null,
    ) {
        parent::__construct($app, $config);
        $this->ausenciasService = $ausenciasService ?? new AusenciasRepososService();
        $this->vacacionesService = $vacacionesService ?? new VacacionesService();
        $this->exploradorArchivos = $exploradorArchivos ?? new ExploradorArchivosService();
    }

    public function render(): void
    {
        $this->renderVista('registro_ausencia', [
            'empleados' => [],
            'tipos_permiso' => $this->catalogos->tiposPermiso(),
            'tipos_reposo' => $this->catalogos->tiposReposo(),
            'tipos_institucion' => $this->catalogos->tiposInstitucionEmisora(),
            'tipos_documentos' => $this->catalogos->tiposDocumentos(),
            'resumen_ausencias' => $this->ausenciasService->resumenConteos(),
        ]);
    }

    /**
     * [GET] Lista ausencias justificadas reales cruzando `vw_ausencias_justificadas`, `vw_detalle_permisos` y `vw_detalle_reposos`.
     */
    /**
     * [GET] Lista únicamente la ausencia más actual por trabajador filtrable por tipo y rango de fechas.
     */
    public function listar(): void
    {
        try {
            $query = $this->app->request()->query;
            $filtros = [
                'tipo_ausencia' => is_string($query['tipo_ausencia'] ?? null) ? trim($query['tipo_ausencia']) : null,
                'fecha_inicio' => is_string($query['fecha_inicio'] ?? null) ? trim($query['fecha_inicio']) : null,
                'fecha_fin' => is_string($query['fecha_fin'] ?? null) ? trim($query['fecha_fin']) : null,
            ];

            $datos = $this->ausenciasService->listarVigentesPorTrabajador($filtros);

            $this->app->json([
                'ok' => true,
                'data' => $datos,
                'resumen' => $this->ausenciasService->resumenConteos(),
            ], 200);
        } catch (Throwable) {
            $this->jsonError('No se pudieron consultar las ausencias justificadas.', 500);
        }
    }

    /**
     * [GET] Detalle de una ausencia justificada incluyendo familiar asignado e historial documental.
     */
    public function show(string $id): void
    {
        $ausenciaId = $this->idPositivo($id, 'ausencia');
        if ($ausenciaId === null) {
            return;
        }

        try {
            $respuesta = $this->ausenciasService->obtenerDetalleAusencia($ausenciaId);
            if ($respuesta === null) {
                $this->jsonError('Ausencia justificada no encontrada.', 404);
                return;
            }

            $this->jsonOk($respuesta);
        } catch (Throwable) {
            $this->jsonError('Error al consultar el detalle de la ausencia.', 500);
        }
    }

    /**
     * [GET] Devuelve el perfil del empleado y su historial completo de permisos y reposos para consulta/edición.
     */
    public function historialEmpleado(string $empleadoId): void
    {
        $empId = $this->idPositivo($empleadoId, 'trabajador');
        if ($empId === null) {
            return;
        }

        try {
            $perfil = $this->exploradorArchivos->perfilEmpleado($empId);
            if ($perfil === null) {
                $this->jsonError('No se encontró la ficha del trabajador seleccionado.', 404);
                return;
            }

            $registros = $this->ausenciasService->obtenerHistorialPorEmpleado($empId);

            $this->jsonOk([
                'perfil' => $perfil,
                'registros' => $registros,
            ]);
        } catch (Throwable) {
            $this->jsonError('No se pudo consultar el historial de ausencias del trabajador.', 500);
        }
    }

    /**
     * [GET] Lista los familiares registrados de un trabajador para asignarlos a un permiso o reposo.
     */
    public function familiaresEmpleado(string $empleadoId): void
    {
        $id = $this->idPositivo($empleadoId, 'empleado');
        if ($id === null) {
            return;
        }

        try {
            $familiares = $this->ausenciasService->listarFamiliaresPorEmpleado($id);
            $this->jsonOk($familiares);
        } catch (Throwable) {
            $this->jsonError('No se pudieron consultar los familiares del trabajador.', 500);
        }
    }

    /**
     * [GET] Pre-verifica si un rango de fechas de reposo médico se cruza con vacaciones activas del trabajador.
     */
    public function verificarCruceVacaciones(): void
    {
        $query = $this->app->request()->query;
        $empleadoId = is_numeric($query['empleado_id'] ?? null) ? (int) $query['empleado_id'] : 0;
        $fechaInicio = trim((string) ($query['fecha_inicio'] ?? ''));
        $fechaFin = trim((string) ($query['fecha_fin'] ?? ''));

        if ($empleadoId <= 0 || $fechaInicio === '' || $fechaFin === '' || $fechaFin < $fechaInicio) {
            $this->jsonError('Parámetros inválidos para verificar cruce de vacaciones.', 422);
            return;
        }

        try {
            $vacacionesAfectadas = $this->vacacionesService->buscarVacacionesActivasSolapadas(
                $empleadoId,
                $fechaInicio,
                $fechaFin
            );

            $this->jsonOk([
                'tiene_cruce' => $vacacionesAfectadas !== [],
                'vacaciones_afectadas' => $vacacionesAfectadas,
            ]);
        } catch (Throwable) {
            $this->jsonError('No se pudo verificar el cruce con vacaciones activas.', 500);
        }
    }

    /**
     * [POST] Registra permiso o reposo médico con familiar opcional, carga documental y control vacacional.
     */
    public function store(): void
    {
        $input = new LimpiarInputs();
        $error = $input->validar(['empleado_id', 'fecha_inicio', 'fecha_fin', 'dias_ausencia', 'tipo_ausencia']);
        if ($error !== null) {
            $this->jsonError($error, 422);
            return;
        }

        $empleadoId = (int) $input->get('empleado_id');
        $fechaInicio = trim((string) $input->get('fecha_inicio'));
        $fechaFin = trim((string) $input->get('fecha_fin'));
        $dias = (int) $input->get('dias_ausencia');
        $tipo = (int) $input->get('tipo_ausencia');
        $confirmarInterrupcion = filter_var(
            $input->get('confirmar_interrupcion_vacaciones', false),
            FILTER_VALIDATE_BOOLEAN
        );

        if ($fechaFin < $fechaInicio) {
            $this->jsonError('La fecha fin no puede ser menor que la fecha de inicio.', 422);
            return;
        }

        if ($empleadoId <= 0 || $dias <= 0 || !in_array($tipo, [1, 2], true)) {
            $this->jsonError('Datos de ausencia inválidos.', 422);
            return;
        }

        try {
            $familiaId = $this->ausenciasService->validarFamiliarDeEmpleado(
                $empleadoId,
                $input->enteroPositivoONulo('familia_id')
            );

            $archivoIvss = $this->archivoSubido('documento_ivss');
            $archivoInforme = $this->archivoSubido('documento_informe_medico');
            $archivoSoporte = $this->archivoSubido('documento_soporte');

            if ($tipo === 2) {
                $tpReposoIdValid = (int) $input->get('tpreposo_id');
                $descripcionValid = trim((string) $input->get('descripcion', ''));
                if ($tpReposoIdValid <= 0 || $descripcionValid === '') {
                    throw new InvalidArgumentException('Debe indicar el tipo de reposo y la descripción médica.', 422);
                }

                if (!$this->tieneArchivoAdjunto($archivoIvss)) {
                    throw new InvalidArgumentException(
                        'Para registrar un reposo médico es obligatorio adjuntar la Constancia de Reposo Médico (IVSS / Ministerio de Salud).',
                        422
                    );
                }
            } else {
                $tpPermisoIdValid = (int) $input->get('tppermiso_id');
                $motivoValid = trim((string) $input->get('motivo', ''));
                if ($tpPermisoIdValid <= 0 || $motivoValid === '') {
                    throw new InvalidArgumentException('Debe indicar el tipo de permiso y el motivo.', 422);
                }

                // Regla de negocio: si el trabajador está de vacaciones vigentes, no se puede emitir un permiso aunque sean fechas distintas
                if ($this->vacacionesService->empleadoEstaDeVacaciones($empleadoId)) {
                    $vacacionVigente = $this->vacacionesService->obtenerVacacionVigenteBloqueante($empleadoId) ?? [];
                    throw new InvalidArgumentException(
                        $this->vacacionesService->construirMensajeBloqueoPermisoPorVacaciones($vacacionVigente),
                        422
                    );
                }
            }

            if (
                ($this->tieneArchivoAdjunto($archivoIvss) || $this->tieneArchivoAdjunto($archivoInforme) || $this->tieneArchivoAdjunto($archivoSoporte))
                && $this->gestorDocumentos === null
            ) {
                throw new InvalidArgumentException('Servicio de carga documental no disponible.', 500);
            }

            $vacacionesAfectadas = [];
            if ($tipo === 2) {
                $vacacionesAfectadas = $this->vacacionesService->buscarVacacionesActivasSolapadas(
                    $empleadoId,
                    $fechaInicio,
                    $fechaFin
                );

                // Exigir confirmación explícita antes de subir archivos y suspender vacaciones activas
                if ($vacacionesAfectadas !== [] && !$confirmarInterrupcion) {
                    $this->responderConflictoVacaciones(
                        'El trabajador posee vacaciones activas que se cruzan con este reposo médico. Confirma si deseas suspender las vacaciones, devolver los días no disfrutados y registrar el reposo.',
                        $vacacionesAfectadas
                    );
                    return;
                }
            }

            $ahora = date('Y-m-d H:i:s');

            $resultado = DB::connection()->transaction(function () use (
                $empleadoId,
                $familiaId,
                $fechaInicio,
                $fechaFin,
                $dias,
                $tipo,
                $ahora,
                $input,
                $vacacionesAfectadas,
                $archivoIvss,
                $archivoInforme,
                $archivoSoporte
            ): array {
                $ausenciaId = $this->ausenciasService->registrarAusenciaJustificada(
                    $empleadoId,
                    $fechaInicio,
                    $fechaFin,
                    $dias,
                    $tipo
                );

                if ($familiaId !== null) {
                    DB::table('ausencia_justificada')
                        ->where('ausencia_id', $ausenciaId)
                        ->update(['familia_id' => $familiaId]);
                }

                if ($tipo === 1) {
                    $tpPermisoId = (int) $input->get('tppermiso_id');
                    $motivo = trim((string) $input->get('motivo', ''));
                    $remunerable = filter_var($input->get('remunerable', true), FILTER_VALIDATE_BOOLEAN);

                    $this->ausenciasService->registrarDetallePermiso(
                        $ausenciaId,
                        $tpPermisoId,
                        substr($motivo, 0, 255),
                        $remunerable,
                        $ahora
                    );

                    $documentoSoporteId = null;
                    if ($this->tieneArchivoAdjunto($archivoSoporte) && $this->gestorDocumentos !== null && $archivoSoporte !== null) {
                        $tipoDocSoporteId = $input->enteroPositivoONulo('tipo_documento_soporte_id')
                            ?? AusenciasRepososService::TIPO_DOC_SOPORTE_PERMISO_DEFAULT;
                        $documentoSubido = $this->gestorDocumentos->subir($archivoSoporte, $tipoDocSoporteId, $empleadoId, $familiaId);
                        $documentoSoporteId = (int) $documentoSubido->documentos_id;
                    }

                    $observacionRegistro = $familiaId !== null
                        ? 'Registro inicial de permiso por atención a familiar: ' . substr($motivo, 0, 180)
                        : 'Registro inicial de permiso: ' . substr($motivo, 0, 180);

                    $this->ausenciasService->registrarHistorialAusencia(
                        $ausenciaId,
                        AusenciasRepososService::EVENTO_REGISTRO,
                        $fechaInicio,
                        $fechaFin,
                        $dias,
                        $observacionRegistro,
                        $documentoSoporteId
                    );

                    return ['ausencia_id' => $ausenciaId, 'mensaje' => 'Permiso registrado correctamente.'];
                }

                $tpReposoId = (int) $input->get('tpreposo_id');
                $descripcion = trim((string) $input->get('descripcion', ''));
                $instRaw = $input->get('tipo_institucion_emisora_id');
                $instId = is_numeric($instRaw) && (int) $instRaw > 0 ? (int) $instRaw : null;
                $doctorRaw = trim((string) $input->get('doctor', ''));
                $doctor = $doctorRaw !== '' ? substr($doctorRaw, 0, 100) : null;

                $dtReposoId = $this->ausenciasService->registrarDetalleReposo(
                    $ausenciaId,
                    $tpReposoId,
                    substr($descripcion, 0, 255),
                    $instId,
                    $ahora,
                    $doctor
                );

                $documentoIvssId = null;
                if ($this->gestorDocumentos !== null && $archivoIvss !== null) {
                    $docIvss = $this->gestorDocumentos->subir(
                        $archivoIvss,
                        AusenciasRepososService::TIPO_DOC_REPOSO_IVSS,
                        $empleadoId,
                        $familiaId
                    );
                    $documentoIvssId = (int) $docIvss->documentos_id;
                }

                $observacionReposo = $familiaId !== null
                    ? 'Registro inicial de reposo por familiar: ' . substr($descripcion, 0, 180)
                    : 'Registro inicial de reposo médico: ' . substr($descripcion, 0, 180);

                $this->ausenciasService->registrarHistorialAusencia(
                    $ausenciaId,
                    AusenciasRepososService::EVENTO_REGISTRO,
                    $fechaInicio,
                    $fechaFin,
                    $dias,
                    $observacionReposo,
                    $documentoIvssId
                );

                if ($this->tieneArchivoAdjunto($archivoInforme) && $this->gestorDocumentos !== null && $archivoInforme !== null) {
                    $docInforme = $this->gestorDocumentos->subir(
                        $archivoInforme,
                        AusenciasRepososService::TIPO_DOC_INFORME_MEDICO,
                        $empleadoId,
                        $familiaId
                    );
                    $this->ausenciasService->registrarHistorialAusencia(
                        $ausenciaId,
                        AusenciasRepososService::EVENTO_REGISTRO,
                        $fechaInicio,
                        $fechaFin,
                        $dias,
                        'Informe médico y tratamiento adjunto en el registro inicial',
                        (int) $docInforme->documentos_id
                    );
                }

                $reintegroMsg = '';
                if ($dtReposoId > 0 && $vacacionesAfectadas !== []) {
                    $reintegroMsg = $this->vacacionesService->reintegrarVacacionesPorReposo(
                        $empleadoId,
                        $fechaInicio,
                        $fechaFin,
                        $dtReposoId
                    );
                }

                $mensaje = 'Reposo médico registrado correctamente.';
                if ($vacacionesAfectadas !== [] && $reintegroMsg !== '') {
                    $mensaje .= ' Se suspendieron las vacaciones activas afectadas y se reintegraron los días no disfrutados.';
                }

                return [
                    'ausencia_id' => $ausenciaId,
                    'dtreposo_id' => $dtReposoId,
                    'vacaciones_suspendidas' => count($vacacionesAfectadas),
                    'mensaje' => $mensaje,
                ];
            });

            $this->jsonOk($resultado, $resultado['mensaje'], 201);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo registrar la ausencia justificada.');
        }
    }

    /**
     * [PUT/POST] Edita fechas, días y motivo/descripción de una ausencia justificada.
     */
    public function update(string $id): void
    {
        $ausenciaId = $this->idPositivo($id, 'ausencia');
        if ($ausenciaId === null) {
            return;
        }

        $input = new LimpiarInputs();
        $error = $input->validar(['fecha_inicio', 'fecha_fin', 'dias_ausencia']);
        if ($error !== null) {
            $this->jsonError($error, 422);
            return;
        }

        $fechaInicio = trim((string) $input->get('fecha_inicio'));
        $fechaFin = trim((string) $input->get('fecha_fin'));
        $dias = (int) $input->get('dias_ausencia');
        $confirmarInterrupcion = filter_var(
            $input->get('confirmar_interrupcion_vacaciones', false),
            FILTER_VALIDATE_BOOLEAN
        );

        if ($fechaFin < $fechaInicio || $dias <= 0) {
            $this->jsonError('La fecha fin debe ser mayor o igual a la fecha de inicio.', 422);
            return;
        }

        try {
            $vacacionesAfectadas = $this->ausenciasService->buscarVacacionesSolapadasPorAusencia(
                $ausenciaId,
                $fechaInicio,
                $fechaFin,
                $this->vacacionesService
            );

            if ($vacacionesAfectadas !== [] && !$confirmarInterrupcion) {
                $this->responderConflictoVacaciones(
                    'El reposo médico modificado se cruza con vacaciones activas. Confirma si deseas suspender las vacaciones, devolver los días no disfrutados y guardar los cambios.',
                    $vacacionesAfectadas
                );
                return;
            }

            $detalle = [
                'tppermiso_id' => $input->get('tppermiso_id'),
                'motivo' => $input->get('motivo'),
                'remunerable' => filter_var($input->get('remunerable', true), FILTER_VALIDATE_BOOLEAN),
                'tpreposo_id' => $input->get('tpreposo_id'),
                'descripcion' => $input->get('descripcion'),
                'doctor' => $input->get('doctor'),
            ];

            $actualizada = $this->ausenciasService->actualizarAusencia(
                $ausenciaId,
                $fechaInicio,
                $fechaFin,
                $dias,
                $detalle,
                $this->vacacionesService,
                $confirmarInterrupcion
            );

            $mensaje = $vacacionesAfectadas !== []
                ? 'Reposo médico actualizado; se suspendieron las vacaciones activas afectadas y se reintegraron los días no disfrutados.'
                : 'Ausencia justificada actualizada correctamente.';

            $this->jsonOk([
                'ausencia_id' => (int) $actualizada->ausencia_id,
                'vacaciones_suspendidas' => count($vacacionesAfectadas),
            ], $mensaje);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo actualizar la ausencia justificada.', 422);
        }
    }

    /**
     * [POST] Extiende un reposo médico existente cargando obligatoriamente la nueva constancia del IVSS.
     */
    public function extenderReposo(string $id): void
    {
        $ausenciaId = $this->idPositivo($id, 'ausencia');
        if ($ausenciaId === null) {
            return;
        }

        $input = new LimpiarInputs();
        $error = $input->validar(['nueva_fecha_fin', 'observacion']);
        if ($error !== null) {
            $this->jsonError($error, 422);
            return;
        }

        $nuevaFechaInicio = trim((string) $input->get('nueva_fecha_inicio', ''));
        $nuevaFechaFin = trim((string) $input->get('nueva_fecha_fin'));
        $observacion = substr(trim((string) $input->get('observacion', '')), 0, 400);
        $confirmarInterrupcion = filter_var(
            $input->get('confirmar_interrupcion_vacaciones', false),
            FILTER_VALIDATE_BOOLEAN
        );

        try {
            $ausencia = AusenciaJustificadaModel::query()->find($ausenciaId);
            if (!$ausencia instanceof AusenciaJustificadaModel) {
                $this->jsonError('Ausencia justificada no encontrada.', 404);
                return;
            }

            if ((int) $ausencia->tipo_ausencia !== 2) {
                $this->jsonError('Solo los reposos médicos admiten extensión con constancia del IVSS.', 422);
                return;
            }

            $fechaInicioActual = $ausencia->fecha_inicio instanceof \DateTimeInterface
                ? $ausencia->fecha_inicio->format('Y-m-d')
                : substr((string) $ausencia->fecha_inicio, 0, 10);
            $fechaFinActual = $ausencia->fecha_fin instanceof \DateTimeInterface
                ? $ausencia->fecha_fin->format('Y-m-d')
                : substr((string) $ausencia->fecha_fin, 0, 10);

            $inicioExtension = $nuevaFechaInicio !== '' ? $nuevaFechaInicio : $fechaInicioActual;
            if ($nuevaFechaFin < $inicioExtension) {
                $this->jsonError('La nueva fecha fin debe ser mayor o igual a la nueva fecha inicio.', 422);
                return;
            }
            if ($nuevaFechaFin <= $fechaFinActual) {
                $this->jsonError('La nueva fecha fin debe ser posterior a la culminación actual del reposo.', 422);
                return;
            }

            $archivoIvss = $this->archivoSubido('documento_ivss');
            if (!$this->tieneArchivoAdjunto($archivoIvss) || $archivoIvss === null) {
                $this->jsonError('Para extender un reposo médico es obligatorio adjuntar la Constancia del IVSS correspondiente a la prórroga.', 422);
                return;
            }

            if ($this->gestorDocumentos === null) {
                $this->jsonError('Servicio de carga documental no disponible.', 500);
                return;
            }

            $vacacionesAfectadas = $this->ausenciasService->buscarVacacionesSolapadasPorAusencia(
                $ausenciaId,
                $inicioExtension,
                $nuevaFechaFin,
                $this->vacacionesService
            );
            if ($vacacionesAfectadas !== [] && !$confirmarInterrupcion) {
                $this->responderConflictoVacaciones(
                    'La extensión del reposo se cruza con vacaciones activas del trabajador. Confirma si deseas suspender las vacaciones, devolver los días no disfrutados y extender el reposo.',
                    $vacacionesAfectadas
                );
                return;
            }

            $familiaId = $ausencia->familia_id !== null && (int) $ausencia->familia_id > 0
                ? (int) $ausencia->familia_id
                : null;

            $documentoIvss = $this->gestorDocumentos->subir(
                $archivoIvss,
                AusenciasRepososService::TIPO_DOC_REPOSO_IVSS,
                (int) $ausencia->empleado_id,
                $familiaId
            );

            $resultado = $this->ausenciasService->extenderReposo(
                $ausenciaId,
                $nuevaFechaFin,
                $observacion,
                (int) $documentoIvss->documentos_id,
                $this->vacacionesService,
                $confirmarInterrupcion,
                $inicioExtension
            );

            $mensaje = 'Reposo médico extendido correctamente (+' . $resultado['dias_agregados'] . ' días).';
            if ($resultado['vacaciones_suspendidas'] > 0) {
                $mensaje .= ' Se suspendieron las vacaciones activas afectadas y se reintegraron los días no disfrutados.';
            }

            $this->jsonOk($resultado, $mensaje);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo extender el reposo médico.', 422);
        }
    }

    /**
     * Emite la respuesta estándar HTTP 409 cuando un reposo médico se cruza con vacaciones activas.
     *
     * @param list<array<string, mixed>> $vacacionesAfectadas
     */
    private function responderConflictoVacaciones(string $mensaje, array $vacacionesAfectadas): void
    {
        $this->app->json([
            'ok' => false,
            'requiere_confirmacion' => true,
            'message' => $mensaje,
            'vacaciones_afectadas' => $vacacionesAfectadas,
        ], 409);
    }

    /**
     * Verifica de forma segura si un archivo enviado vía multipart/form-data contiene carga efectiva.
     *
     * @param array<string, mixed>|null $archivo
     */
    private function tieneArchivoAdjunto(?array $archivo): bool
    {
        if (!is_array($archivo)) {
            return false;
        }

        $codigoError = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($codigoError === UPLOAD_ERR_NO_FILE) {
            return false;
        }

        if ($codigoError !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('El archivo adjunto excede el límite permitido o no se recibió correctamente.', 422);
        }

        return is_string($archivo['tmp_name'] ?? null) && $archivo['tmp_name'] !== '';
    }
}

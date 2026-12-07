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
    private ?ExploradorArchivosService $exploradorArchivos;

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
        $this->exploradorArchivos = $exploradorArchivos
            ?? ($this->gestorDocumentos !== null ? new ExploradorArchivosService($this->gestorDocumentos) : null);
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
            if ($this->exploradorArchivos === null) {
                $this->jsonError('Servicio de expediente de trabajador no disponible.', 500);
                return;
            }

            $perfil = $this->exploradorArchivos->perfilEmpleado($empId);
            if ($perfil === null) {
                $this->jsonError('No se encontró la ficha del trabajador seleccionado.', 404);
                return;
            }

            $registros = $this->ausenciasService->obtenerHistorialPorEmpleado($empId);
            $expedienteMedico = $this->ausenciasService->obtenerEstadoExpedienteMedico($empId);

            $this->jsonOk([
                'perfil' => $perfil,
                'registros' => $registros,
                'expediente_medico' => $expedienteMedico,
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
     * [GET] Devuelve el conteo de permisos usados en el mes y si el empleado alcanzó el límite mensual.
     */
    public function estadoPermisosEmpleado(string $empleadoId): void
    {
        $id = $this->idPositivo($empleadoId, 'empleado');
        if ($id === null) {
            return;
        }

        $query = $this->app->request()->query;
        $fecha = is_string($query['fecha'] ?? null) ? trim($query['fecha']) : null;

        try {
            $this->jsonOk($this->ausenciasService->obtenerEstadoLimitePermisosMensuales($id, $fecha));
        } catch (Throwable) {
            $this->jsonError('No se pudo consultar el límite mensual de permisos del trabajador.', 500);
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
            $archivo1408 = $this->archivoSubido('documento_14_08');

            if ($tipo === 2) {
                $tpReposoIdValid = (int) $input->get('tpreposo_id');
                $descripcionValid = trim((string) $input->get('descripcion', ''));
                if ($tpReposoIdValid <= 0 || $descripcionValid === '') {
                    throw new InvalidArgumentException('Debe indicar el tipo de reposo y la descripción médica.', 422);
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

                // Regla de negocio: límite mensual configurable de permisos por empleado
                $estadoLimite = $this->ausenciasService->obtenerEstadoLimitePermisosMensuales($empleadoId, $fechaInicio);
                if ($estadoLimite['alcanzado']) {
                    throw new InvalidArgumentException(AusenciasRepososService::MENSAJE_LIMITE_PERMISOS_MES, 422);
                }
            }

            if (
                ($this->tieneArchivoAdjunto($archivoIvss)
                    || $this->tieneArchivoAdjunto($archivoInforme)
                    || $this->tieneArchivoAdjunto($archivoSoporte)
                    || $this->tieneArchivoAdjunto($archivo1408))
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
                $archivoSoporte,
                $archivo1408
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
                if ($this->tieneArchivoAdjunto($archivoIvss) && $this->gestorDocumentos !== null && $archivoIvss !== null) {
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

                $resumenReposos = $this->ausenciasService->resumenRepososEmpleado($empleadoId, $ausenciaId);
                $expedienteAbierto = false;
                $expedienteDocId = null;
                $forma1408DocId = null;

                if ($resumenReposos['debe_abrir_expediente_medico'] && $this->gestorDocumentos !== null) {
                    $docExpediente = $this->gestorDocumentos->abrirExpedienteMedico($empleadoId, [
                        'total_reposos' => $resumenReposos['total_reposos_empleado'],
                        'observacion' => 'Apertura automática al alcanzar ' . $resumenReposos['total_reposos_empleado'] . ' reposos registrados.',
                    ]);
                    $expedienteAbierto = true;
                    $expedienteDocId = (int) $docExpediente->documentos_id;

                    if ($this->tieneArchivoAdjunto($archivo1408) && $archivo1408 !== null) {
                        $doc1408 = $this->gestorDocumentos->subirDocumentoExpedienteMedico($archivo1408, $empleadoId);
                        $forma1408DocId = (int) $doc1408->documentos_id;
                    }
                }

                $mensaje = 'Reposo médico registrado correctamente.';
                if ($vacacionesAfectadas !== [] && $reintegroMsg !== '') {
                    $mensaje .= ' Se suspendieron las vacaciones activas afectadas y se reintegraron los días no disfrutados.';
                }
                if ($expedienteAbierto) {
                    $mensaje .= ' Se abrió automáticamente el Expediente Médico del trabajador (puede cargar opcionalmente la Forma 14-08).';
                }

                return [
                    'ausencia_id' => $ausenciaId,
                    'empleado_id' => $empleadoId,
                    'dtreposo_id' => $dtReposoId,
                    'vacaciones_suspendidas' => count($vacacionesAfectadas),
                    'total_reposos_empleado' => $resumenReposos['total_reposos_empleado'],
                    'expediente_medico_abierto' => $expedienteAbierto,
                    'expediente_medico_documento_id' => $expedienteDocId,
                    'forma_14_08_documento_id' => $forma1408DocId,
                    'solicitar_forma_14_08' => $expedienteAbierto && $forma1408DocId === null,
                    'mensaje' => $mensaje,
                ];
            });

            $this->jsonOk($resultado, $resultado['mensaje'], 201);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo registrar la ausencia justificada.');
        }
    }

    /**
     * [PUT/POST] Edita fechas, días y motivo/descripción de una ausencia justificada desde el modal.
     */
    public function update(string $id): void
    {
        $ausenciaId = $this->idPositivo($id, 'ausencia');
        if ($ausenciaId === null) {
            return;
        }

        $input = new LimpiarInputs();
        if ($input->todo() === []) {
            $datosRespaldo = $this->app->request()->data->getData();
            if (is_array($datosRespaldo) && $datosRespaldo !== []) {
                $input = LimpiarInputs::desdeArray($datosRespaldo);
            }
        }

        $error = $input->validar(['fecha_inicio', 'fecha_fin', 'dias_ausencia']);
        if ($error !== null) {
            $this->jsonError($error, 422);
            return;
        }

        $fechaInicio = $input->fechaIso('fecha_inicio') ?? trim((string) $input->get('fecha_inicio'));
        $fechaFin = $input->fechaIso('fecha_fin') ?? trim((string) $input->get('fecha_fin'));
        $dias = (int) $input->get('dias_ausencia');
        $confirmarInterrupcion = filter_var(
            $input->get('confirmar_interrupcion_vacaciones', false),
            FILTER_VALIDATE_BOOLEAN
        );

        if ($fechaInicio === '' || $fechaFin === '' || $fechaFin < $fechaInicio || $dias <= 0) {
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
            if (array_key_exists('tipo_institucion_emisora_id', $input->todo())) {
                $detalle['tipo_institucion_emisora_id'] = $input->get('tipo_institucion_emisora_id');
            }

            $ausenciaActual = AusenciaJustificadaModel::query()->find($ausenciaId);
            if ($ausenciaActual instanceof AusenciaJustificadaModel && (int) $ausenciaActual->tipo_ausencia === AusenciaJustificadaModel::TIPO_PERMISO) {
                $estadoLimite = $this->ausenciasService->obtenerEstadoLimitePermisosMensuales(
                    (int) $ausenciaActual->empleado_id,
                    $fechaInicio,
                    $ausenciaId
                );
                if ($estadoLimite['alcanzado']) {
                    throw new InvalidArgumentException(AusenciasRepososService::MENSAJE_LIMITE_PERMISOS_MES, 422);
                }
            }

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
     * [POST] Extiende un reposo médico existente (máx. 4 extensiones = 5 reposos en total),
     * con soporte documental estrictamente opcional y apertura automática de Expediente Médico al llegar a 4 reposos.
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

        $nuevaFechaInicio = $input->fechaIso('nueva_fecha_inicio') ?? trim((string) $input->get('nueva_fecha_inicio', ''));
        $nuevaFechaFin = $input->fechaIso('nueva_fecha_fin') ?? trim((string) $input->get('nueva_fecha_fin'));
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
                $this->jsonError('Solo los reposos médicos admiten extensión.', 422);
                return;
            }

            $extensionesPrevias = $this->ausenciasService->contarExtensionesReposo($ausenciaId);
            if ($extensionesPrevias >= AusenciasRepososService::MAX_EXTENSIONES_REPOSO) {
                $this->jsonError(
                    'Este reposo médico alcanzó el límite máximo permitido (1 reposo inicial + 4 extensiones = 5 en total). No se pueden generar más extensiones.',
                    422
                );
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
            $archivo1408 = $this->archivoSubido('documento_14_08');
            $tieneIvss = $this->tieneArchivoAdjunto($archivoIvss);
            $tiene1408 = $this->tieneArchivoAdjunto($archivo1408);

            if (($tieneIvss || $tiene1408) && $this->gestorDocumentos === null) {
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

            $documentoIvssId = null;
            if ($tieneIvss && $this->gestorDocumentos !== null && $archivoIvss !== null) {
                $documentoIvss = $this->gestorDocumentos->subir(
                    $archivoIvss,
                    AusenciasRepososService::TIPO_DOC_REPOSO_IVSS,
                    (int) $ausencia->empleado_id,
                    $familiaId
                );
                $documentoIvssId = (int) $documentoIvss->documentos_id;
            }

            $resultado = $this->ausenciasService->extenderReposo(
                $ausenciaId,
                $nuevaFechaFin,
                $observacion,
                $documentoIvssId,
                $this->vacacionesService,
                $confirmarInterrupcion,
                $inicioExtension
            );

            $expedienteAbierto = false;
            $expedienteDocId = null;
            $forma1408DocId = null;

            if ($resultado['debe_abrir_expediente_medico'] && $this->gestorDocumentos !== null) {
                $docExpediente = $this->gestorDocumentos->abrirExpedienteMedico((int) $ausencia->empleado_id, [
                    'total_reposos' => $resultado['total_reposos_empleado'],
                    'observacion' => 'Apertura automática al alcanzar ' . $resultado['total_reposos_empleado'] . ' reposos registrados.',
                ]);
                $expedienteAbierto = true;
                $expedienteDocId = (int) $docExpediente->documentos_id;

                if ($tiene1408 && $archivo1408 !== null) {
                    $doc1408 = $this->gestorDocumentos->subirDocumentoExpedienteMedico($archivo1408, (int) $ausencia->empleado_id);
                    $forma1408DocId = (int) $doc1408->documentos_id;
                }
            }

            $resultado['empleado_id'] = (int) $ausencia->empleado_id;
            $resultado['expediente_medico_abierto'] = $expedienteAbierto;
            $resultado['expediente_medico_documento_id'] = $expedienteDocId;
            $resultado['forma_14_08_documento_id'] = $forma1408DocId;
            $resultado['solicitar_forma_14_08'] = $expedienteAbierto && $forma1408DocId === null;

            $mensaje = 'Reposo médico extendido correctamente (+' . $resultado['dias_agregados'] . ' días).';
            if ($resultado['vacaciones_suspendidas'] > 0) {
                $mensaje .= ' Se suspendieron las vacaciones activas afectadas y se reintegraron los días no disfrutados.';
            }
            if ($expedienteAbierto) {
                $mensaje .= ' Se abrió el Expediente Médico del trabajador en DocumentosInces (puedes cargar opcionalmente la Forma 14-08).';
            }

            $this->jsonOk($resultado, $mensaje);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo extender el reposo médico.', 422);
        }
    }

    /**
     * [POST] Carga de forma opcional el documento Forma 14-08 dentro del Expediente Médico del trabajador en `DocumentosInces`.
     */
    public function subirForma1408(string $empleadoId): void
    {
        $empId = $this->idPositivo($empleadoId, 'trabajador');
        if ($empId === null) {
            return;
        }

        if ($this->gestorDocumentos === null) {
            $this->jsonError('Servicio de carga documental no disponible.', 500);
            return;
        }

        try {
            $archivo1408 = $this->archivoSubido('documento_14_08');
            if (!$this->tieneArchivoAdjunto($archivo1408) || $archivo1408 === null) {
                $this->jsonError('Selecciona el archivo de la Forma 14-08 para cargarlo al Expediente Médico.', 422);
                return;
            }

            $resumen = $this->ausenciasService->resumenRepososEmpleado($empId);
            $this->gestorDocumentos->abrirExpedienteMedico($empId, [
                'total_reposos' => max(AusenciasRepososService::UMBRAL_EXPEDIENTE_MEDICO, $resumen['total_reposos_empleado']),
            ]);

            $documento = $this->gestorDocumentos->subirDocumentoExpedienteMedico($archivo1408, $empId);

            $this->jsonOk([
                'documentos_id' => (int) $documento->documentos_id,
                'nombre_original' => (string) $documento->nombre_original,
                'ruta' => (string) $documento->ruta,
                'url_documento' => '/documentos/' . (int) $documento->documentos_id,
            ], 'Documento Forma 14-08 cargado correctamente en el Expediente Médico del trabajador.', 201);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo cargar la Forma 14-08 en el Expediente Médico.', 422);
        }
    }

    /**
     * [POST] Adjunta posteriormente un soporte documental (Constancia IVSS o justificativo) a un evento
     * de `historial_ausencias` que fue registrado o extendido sin archivo adjunto.
     */
    public function adjuntarDocumentoHistorial(string $historialId): void
    {
        $histId = $this->idPositivo($historialId, 'evento de historial');
        if ($histId === null) {
            return;
        }

        if ($this->gestorDocumentos === null) {
            $this->jsonError('Servicio de carga documental no disponible.', 500);
            return;
        }

        try {
            $archivo = $this->archivoSubido('documento_soporte') ?? $this->archivoSubido('documento_ivss');
            if (!$this->tieneArchivoAdjunto($archivo) || $archivo === null) {
                $this->jsonError('Selecciona un archivo (PDF o imagen) para adjuntar como soporte.', 422);
                return;
            }

            $evento = DB::table('historial_ausencias AS ha')
                ->join('ausencia_justificada AS aj', 'aj.ausencia_id', '=', 'ha.ausencia_id')
                ->where('ha.historial_ausencia_id', $histId)
                ->first(['ha.historial_ausencia_id', 'aj.empleado_id', 'aj.familia_id', 'aj.tipo_ausencia']);

            if ($evento === null) {
                $this->jsonError('Evento de historial no encontrado.', 404);
                return;
            }

            $tipoDocId = (int) $evento->tipo_ausencia === AusenciaJustificadaModel::TIPO_REPOSO
                ? AusenciasRepososService::TIPO_DOC_REPOSO_IVSS
                : AusenciasRepososService::TIPO_DOC_SOPORTE_PERMISO_DEFAULT;

            $familiaId = $evento->familia_id !== null && (int) $evento->familia_id > 0
                ? (int) $evento->familia_id
                : null;

            $documento = $this->gestorDocumentos->subir($archivo, $tipoDocId, (int) $evento->empleado_id, $familiaId);

            DB::table('historial_ausencias')
                ->where('historial_ausencia_id', $histId)
                ->update(['documento_id' => (int) $documento->documentos_id]);

            $this->jsonOk([
                'historial_ausencia_id' => $histId,
                'documento_id' => (int) $documento->documentos_id,
                'nombre_original' => (string) $documento->nombre_original,
                'url_documento' => '/documentos/' . (int) $documento->documentos_id,
            ], 'Soporte documental cargado correctamente en el historial.', 201);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo adjuntar el soporte documental al historial.', 422);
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

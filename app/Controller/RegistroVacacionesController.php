<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Model\Vacaciones\SolicitudVacacionesModel;
use App\Services\AusenciasRepososService;
use App\Services\CatalogosService;
use App\Services\ContextoSesion;
use App\Services\VacacionesService;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador de solicitudes, saldo, edición, suspensión y aprobaciones de vacaciones conectado a PostgreSQL.
 */
final class RegistroVacacionesController extends BaseController
{
    private VacacionesService $vacacionesService;
    private AusenciasRepososService $ausenciasRepososService;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        ?VacacionesService $vacacionesService = null,
        ?AusenciasRepososService $ausenciasRepososService = null,
    ) {
        parent::__construct($app, $config);
        $this->ausenciasRepososService = $ausenciasRepososService ?? new AusenciasRepososService();
        $this->vacacionesService = $vacacionesService ?? new VacacionesService(null, $this->ausenciasRepososService);
    }

    public function render(): void
    {
        $this->vacacionesService->sincronizarVacacionesTerminadas();

        $rolActual = strtolower(trim((string) (ContextoSesion::role() ?? '')));
        $esAdmin = $rolActual === 'administrador';
        $infoColectivas = $this->vacacionesService->resumenColectivasAnio();
        $infoSemanaSanta = $this->vacacionesService->resumenSemanaSantaAnio();

        $this->renderVista('registro_vacaciones', [
            'empleados' => [],
            'total_empleados_activos' => $infoColectivas['total_elegibles'],
            'resumen_vacaciones' => $this->vacacionesService->resumenConteos(),
            'info_colectivas' => $infoColectivas,
            'info_semana_santa' => $infoSemanaSanta,
            'es_administrador' => $esAdmin,
        ]);
    }

    /**
     * [GET] Renderiza la vista de Precarga de Vacaciones Colectivas.
     */
    public function renderPrecargaColectivas(): void
    {
        $info = $this->vacacionesService->resumenColectivasAnio();

        $this->renderVista('precarga_vacaciones', [
            'info_colectivas' => $info,
            'total_pendientes' => $info['total_precarga_pendiente'],
        ]);
    }

    /**
     * [GET] Devuelve la información contractual, cantidad de elegibles y bloqueo anual de colectivas.
     */
    public function infoColectivas(): void
    {
        try {
            $this->jsonOk($this->vacacionesService->resumenColectivasAnio());
        } catch (Throwable) {
            $this->jsonError('No se pudo consultar la información de vacaciones colectivas.', 500);
        }
    }

    /**
     * [GET] Devuelve el conteo de elegibles, rango permitido (1-3 días) y bloqueo anual de Semana Santa.
     */
    public function infoSemanaSanta(): void
    {
        try {
            $this->jsonOk($this->vacacionesService->resumenSemanaSantaAnio());
        } catch (Throwable) {
            $this->jsonError('No se pudo consultar la información de Semana Santa.', 500);
        }
    }

    /**
     * [POST] Aplica la carga anual de Semana Santa (1 a 3 días) con fecha de inicio y fin a los trabajadores elegibles.
     */
    public function generarSemanaSanta(): void
    {
        $input = new LimpiarInputs();
        $diasRaw = $input->get('dias_semana_santa', VacacionesService::DIAS_SEMANA_SANTA_DEFAULT);
        $dias = is_numeric($diasRaw) ? (int) $diasRaw : 0;
        $fechaInicio = trim((string) $input->get('fecha_inicio', ''));
        $fechaFin = trim((string) $input->get('fecha_fin', ''));

        if ($fechaInicio === '' || $fechaFin === '') {
            $this->jsonError('Debes indicar la fecha de inicio y la fecha fin de Semana Santa.', 422);
            return;
        }

        try {
            $resultado = $this->vacacionesService->generarSemanaSanta($dias, null, $fechaInicio, $fechaFin);
            $this->jsonOk(
                $resultado,
                "Semana Santa {$resultado['anio']} aplicada: {$resultado['dias_descontados']} día(s) descontado(s) a {$resultado['procesados']} trabajador(es).",
                201
            );
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo procesar la carga de Semana Santa.');
        }
    }

    /**
     * [POST] Genera la precarga anual de vacaciones colectivas en estado Pendiente con su fecha de inicio y fin.
     */
    public function generarColectivas(): void
    {
        $input = new LimpiarInputs();
        $diasRaw = $input->get('dias_colectivos', VacacionesService::DIAS_COLECTIVOS_DEFAULT);
        $dias = is_numeric($diasRaw) ? (int) $diasRaw : 0;
        $fechaInicio = trim((string) $input->get('fecha_inicio', ''));
        $fechaFin = trim((string) $input->get('fecha_fin', ''));

        if ($fechaInicio === '' || $fechaFin === '') {
            $this->jsonError('Debes indicar la fecha de inicio y la fecha fin de las vacaciones colectivas.', 422);
            return;
        }

        try {
            $resultado = $this->vacacionesService->generarPrecargaColectiva($dias, null, $fechaInicio, $fechaFin);
            $this->jsonOk(
                $resultado + ['url_precarga' => '/vacaciones/colectivas/precarga'],
                "Precarga de vacaciones colectivas {$resultado['anio']} generada para {$resultado['insertados']} trabajador(es).",
                201
            );
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo generar la precarga de vacaciones colectivas.');
        }
    }

    /**
     * [GET] Lista los trabajadores en precarga colectiva pendiente.
     */
    public function listarPrecargaColectivas(): void
    {
        try {
            $info = $this->vacacionesService->resumenColectivasAnio();
            $datos = $this->vacacionesService->listarPrecargaColectiva();
            $this->app->json([
                'ok' => true,
                'data' => $datos,
                'info' => $info,
                'total_pendientes' => count($datos),
            ], 200);
        } catch (Throwable) {
            $this->jsonError('No se pudo consultar la precarga de vacaciones colectivas.', 500);
        }
    }

    /**
     * [POST] Agrega manualmente un empleado elegible a la precarga colectiva.
     */
    public function agregarPrecargaColectivas(): void
    {
        $input = new LimpiarInputs();
        $empleadoId = (int) $input->get('empleado_id', 0);
        $diasRaw = $input->get('dias_colectivos');
        $dias = is_numeric($diasRaw) ? (int) $diasRaw : null;

        try {
            $registro = $this->vacacionesService->agregarEmpleadoPrecargaColectiva($empleadoId, $dias);
            $this->jsonOk([
                'periodo_vacaciones_id' => (int) $registro->periodo_vacaciones_id,
            ], 'Trabajador agregado a la precarga colectiva.', 201);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo agregar el trabajador a la precarga.');
        }
    }

    /**
     * [POST] Guarda cambios eliminando de la precarga colectiva a los trabajadores desmarcados.
     */
    public function actualizarPrecargaColectivas(): void
    {
        $input = new LimpiarInputs();
        $idsExcluidos = $this->normalizarIdsExcluidosDesdeInput($input);

        try {
            $eliminados = $this->vacacionesService->actualizarPrecargaColectiva($idsExcluidos);
            $this->jsonOk([
                'eliminados' => $eliminados,
            ], $eliminados > 0
                ? "Precarga colectiva actualizada ({$eliminados} trabajador(es) excluidos)."
                : 'Cambios de precarga colectiva verificados.');
        } catch (Throwable) {
            $this->jsonError('No se pudieron guardar los cambios de la precarga colectiva.', 500);
        }
    }

    /**
     * [POST] Aprueba la precarga colectiva activando los períodos para cada trabajador incluido.
     */
    public function aprobarPrecargaColectivas(): void
    {
        $input = new LimpiarInputs();
        $idsExcluidos = $this->normalizarIdsExcluidosDesdeInput($input);

        try {
            $aprobados = $this->vacacionesService->aprobarPrecargaColectiva($idsExcluidos);
            if ($aprobados === 0) {
                $this->jsonError('No hay trabajadores seleccionados en la precarga colectiva para aprobar.', 422);
                return;
            }

            $this->jsonOk([
                'aprobados' => $aprobados,
            ], "Vacaciones colectivas aprobadas y acumuladas para {$aprobados} trabajador(es).");
        } catch (Throwable) {
            $this->jsonError('No se pudo aprobar la precarga de vacaciones colectivas.', 500);
        }
    }

    /**
     * [POST] Cancela de forma irreversible la precarga colectiva pendiente.
     */
    public function cancelarPrecargaColectivas(): void
    {
        try {
            $eliminados = $this->vacacionesService->cancelarPrecargaColectiva();
            $this->jsonOk([
                'eliminados' => $eliminados,
            ], 'Precarga de vacaciones colectivas cancelada en su totalidad.');
        } catch (Throwable) {
            $this->jsonError('No se pudo cancelar la precarga colectiva.', 500);
        }
    }

    /**
     * [GET] Lista las solicitudes reales desde `public.vw_solicitudes_vacaciones` junto con métricas reales.
     */
    public function listar(): void
    {
        try {
            $this->vacacionesService->sincronizarVacacionesTerminadas();

            $query = $this->app->request()->query;
            $fechaInicio = trim((string) ($query['fecha_inicio'] ?? ''));
            $fechaFin = trim((string) ($query['fecha_fin'] ?? ''));
            $estatusRaw = $query['estatus'] ?? null;

            $filtros = ['limite' => 250];
            if ($fechaInicio !== '') {
                $filtros['fecha_inicio'] = $fechaInicio;
            }
            if ($fechaFin !== '') {
                $filtros['fecha_fin'] = $fechaFin;
            }
            if ($estatusRaw !== null && $estatusRaw !== '' && $estatusRaw !== 'todos') {
                $filtros['estatus'] = is_string($estatusRaw) ? trim($estatusRaw) : $estatusRaw;
            }

            $filas = $this->vacacionesService->listarSolicitudesVacaciones($filtros);

            $datos = [];
            foreach ($filas as $filaObj) {
                $fila = (array) $filaObj;
                $id = (int) ($fila['solicitud_vacaciones_id'] ?? 0);

                $datos[] = [
                    'solicitud_vacaciones_id' => $id,
                    'empleado_id' => (int) ($fila['empleado_id'] ?? 0),
                    'cedula' => (string) ($fila['cedula'] ?? '—'),
                    'foto_url' => (string) ($fila['foto_url'] ?? '') !== '' ? (string) $fila['foto_url'] : null,
                    'nombre_completo' => (string) ($fila['nombre_completo'] ?? '—'),
                    'nivel_academico' => (string) ($fila['nivel_academico'] ?? ''),
                    'dias_solicitado' => (int) ($fila['dias_solicitado'] ?? 0),
                    'dias_afectados' => (int) ($fila['dias_afectados'] ?? 0),
                    'fecha_inicio' => (string) ($fila['fecha_inicio'] ?? ''),
                    'fecha_final' => (string) ($fila['fecha_final'] ?? ''),
                    'estatus' => isset($fila['estatus']) ? (int) $fila['estatus'] : null,
                    'requiere_gerencia' => (bool) ($fila['gerencia'] ?? false),
                    'estatus_descripcion' => (string) ($fila['estatus_descripcion'] ?? 'Pendiente'),
                ];
            }

            $this->app->json([
                'ok' => true,
                'data' => $datos,
                'resumen' => $this->vacacionesService->resumenConteos(),
            ], 200);
        } catch (Throwable) {
            $this->jsonError('No se pudieron consultar las solicitudes de vacaciones.', 500);
        }
    }

    /**
     * [GET] Lista solicitudes de vacaciones aptas para suspensión (Pendiente = 1, Aprobada RRHH = 2, Aprobada Gerencia = 4).
     */
    public function listarSuspendibles(): void
    {
        try {
            $this->vacacionesService->sincronizarVacacionesTerminadas();
            $filas = $this->vacacionesService->listarSolicitudesVacaciones(['limite' => 250]);

            $datos = [];
            foreach ($filas as $filaObj) {
                $fila = (array) $filaObj;
                $estatus = isset($fila['estatus']) ? (int) $fila['estatus'] : 0;
                if (!in_array($estatus, [
                    SolicitudVacacionesModel::ESTATUS_PENDIENTE,
                    SolicitudVacacionesModel::ESTATUS_APROBADA_TH,
                    SolicitudVacacionesModel::ESTATUS_APROBADA_GERENCIA,
                ], true)) {
                    continue;
                }

                $datos[] = [
                    'solicitud_vacaciones_id' => (int) ($fila['solicitud_vacaciones_id'] ?? 0),
                    'empleado_id' => (int) ($fila['empleado_id'] ?? 0),
                    'cedula' => (string) ($fila['cedula'] ?? '—'),
                    'nombre_completo' => (string) ($fila['nombre_completo'] ?? '—'),
                    'dias_solicitado' => (int) ($fila['dias_solicitado'] ?? 0),
                    'fecha_inicio' => (string) ($fila['fecha_inicio'] ?? ''),
                    'fecha_final' => (string) ($fila['fecha_final'] ?? ''),
                    'estatus' => $estatus,
                    'estatus_descripcion' => (string) ($fila['estatus_descripcion'] ?? 'Pendiente'),
                ];
            }

            $this->jsonOk($datos);
        } catch (Throwable) {
            $this->jsonError('No se pudieron consultar las solicitudes de vacaciones suspendibles.', 500);
        }
    }

    /**
     * [GET] Lista los días feriados aplicables (nacionales, contractuales INCES y móviles) desde PostgreSQL.
     */
    public function feriados(): void
    {
        $query = $this->app->request()->query;
        $anioActual = (int) date('Y');
        $anioInicioRaw = $query['anio_inicio'] ?? $anioActual;
        $anioFinRaw = $query['anio_fin'] ?? ($anioActual + 1);

        $anioInicio = is_numeric($anioInicioRaw) ? (int) $anioInicioRaw : $anioActual;
        $anioFin = is_numeric($anioFinRaw) ? (int) $anioFinRaw : ($anioActual + 1);

        try {
            $catalogo = $this->vacacionesService->obtenerCatalogoFeriados($anioInicio, $anioFin);
            $this->app->response()->header('Cache-Control', 'private, max-age=60');
            $this->jsonOk($catalogo);
        } catch (Throwable) {
            $this->jsonError('No se pudieron consultar los días feriados.', 500);
        }
    }

    /**
     * [GET] Consulta el saldo real de días pendientes de un trabajador (`vw_resumen_vacaciones` + `vw_balance_vacaciones`).
     */
    public function saldo(string $empleadoId): void
    {
        $id = $this->idPositivo($empleadoId, 'empleado');
        if ($id === null) {
            return;
        }

        try {
            $query = $this->app->request()->query;
            $fechaInicio = is_string($query['fecha_inicio'] ?? null) ? trim($query['fecha_inicio']) : '';
            $fechaFinal = is_string($query['fecha_final'] ?? null) ? trim($query['fecha_final']) : '';

            $resumenObj = $this->vacacionesService->listarResumenVacaciones($id)[0] ?? null;
            $resumen = $resumenObj !== null ? (array) $resumenObj : [];
            $periodosAbiertos = $this->vacacionesService->listarBalanceVacaciones($id, 'Pendiente');

            $etiquetasPeriodos = [];
            foreach ($periodosAbiertos as $perObj) {
                $per = (array) $perObj;
                $etiquetasPeriodos[] = sprintf('%s (%d d)', (string) ($per['periodo'] ?? ''), (int) ($per['dias_pendientes'] ?? 0));
            }

            $diasPendientes = (int) ($resumen['total_dias_pendientes'] ?? 0);
            $reposoActivo = $this->ausenciasRepososService->obtenerReposoBloqueanteParaVacaciones($id);
            $vacacionVigente = $this->vacacionesService->obtenerVacacionVigenteBloqueante($id);
            $disponibilidad = $this->vacacionesService->validarDisponibilidadEmpleado($id, $fechaInicio, $fechaFinal);

            $this->jsonOk([
                'empleado_id' => $id,
                'dias_pendientes' => $diasPendientes,
                'periodos_pendientes' => (int) ($resumen['total_periodos_pendientes'] ?? 0),
                'resumen_periodos' => $etiquetasPeriodos !== []
                    ? 'Períodos: ' . implode(', ', $etiquetasPeriodos)
                    : 'Sin períodos vacacionales abiertos',
                'reposo_activo' => $reposoActivo,
                'mensaje_bloqueo_reposo' => $reposoActivo !== null
                    ? $this->ausenciasRepososService->construirMensajeBloqueoVacacionesPorReposo($reposoActivo)
                    : null,
                'vacacion_vigente' => $vacacionVigente,
                'mensaje_bloqueo_vacacion' => $vacacionVigente !== null
                    ? $this->vacacionesService->construirMensajeBloqueoVacacionVigente($vacacionVigente)
                    : null,
                'bloqueo_disponibilidad' => $disponibilidad['disponible'] ? null : $disponibilidad,
            ]);
        } catch (Throwable) {
            $this->jsonError('No se pudo consultar el saldo vacacional del trabajador.', 500);
        }
    }

    /**
     * [GET] Detalle de solicitud combinando `fn_obtener_detalle_vacacion`, `fn_obtener_historial_vacacion`
     * y `fn_obtener_detalle_solicitud_reposo`.
     */
    public function show(string $id): void
    {
        $solicitudId = $this->idPositivo($id, 'solicitud');
        if ($solicitudId === null) {
            return;
        }

        try {
            $detalleRaw = $this->vacacionesService->obtenerDetalleVacacion($solicitudId);
            $historialRaw = $this->vacacionesService->obtenerHistorialVacacion($solicitudId);
            $repososRaw = $this->vacacionesService->obtenerDetalleSolicitudReposo($solicitudId);

            $periodos = [];
            $listaDetalle = is_array($detalleRaw['detalle_solicitud'] ?? null) ? $detalleRaw['detalle_solicitud'] : [];
            foreach ($listaDetalle as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $periodos[] = [
                    'periodo' => $item['periodo_anio'] ?? $item['periodo'] ?? '—',
                    'dias_descontados' => (int) ($item['dias_descontados'] ?? 0),
                ];
            }

            $historial = [];
            $listaHistorial = is_array($historialRaw['historial_solicitud'] ?? null) ? $historialRaw['historial_solicitud'] : [];
            foreach ($listaHistorial as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $fechaHora = trim(((string) ($item['fecha'] ?? '')) . ' ' . ((string) ($item['hora'] ?? '')));
                $historial[] = [
                    'estatus_descripcion' => (string) ($item['estatus_texto'] ?? 'Movimiento'),
                    'fecha_registro' => $fechaHora,
                    'observacion' => (string) ($item['observacion'] ?? ''),
                ];
            }

            $reposos = [];
            $listaReposos = is_array($repososRaw['detalle_solicitud_reposo'] ?? null) ? $repososRaw['detalle_solicitud_reposo'] : [];
            foreach ($listaReposos as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $repInfo = is_array($item['reposo'] ?? null) ? $item['reposo'] : [];
                $reposos[] = [
                    'dias_afectados' => (int) ($item['dias_afectados'] ?? 0),
                    'tipo_reposo' => (string) ($repInfo['descripcion'] ?? 'Reposo médico'),
                    'fecha_inicio_reposo' => (string) ($item['fecha_registro'] ?? ''),
                    'fecha_fin_reposo' => (string) ($item['estatus_validado_texto'] ?? ''),
                ];
            }

            $this->jsonOk([
                'solicitud_vacaciones_id' => $solicitudId,
                'periodos_descontados' => $periodos,
                'historial' => $historial,
                'reposos_afectados' => $reposos,
            ]);
        } catch (Throwable) {
            $this->jsonError('No se pudo consultar el detalle de la solicitud de vacaciones.', 500);
        }
    }

    /**
     * [POST] Registra una solicitud de vacaciones validando rango, días hábiles INCES y saldo acumulado.
     */
    public function store(): void
    {
        $input = new LimpiarInputs();
        $error = $input->validar(['empleado_id', 'fecha_inicio', 'fecha_final']);
        if ($error !== null) {
            $this->jsonError($error, 422);
            return;
        }

        $rango = $this->validarRangoFechasInput($input, false);
        if ($rango === null) {
            return;
        }

        $empleadoId = (int) $input->get('empleado_id');
        $dias = $rango['dias_habiles'] > 0 ? $rango['dias_habiles'] : (int) $input->get('dias_solicitados', 0);

        if ($empleadoId <= 0 || $dias <= 0) {
            $this->jsonError('El rango seleccionado no contiene días hábiles laborables según la normativa INCES.', 422);
            return;
        }

        try {
            $resultado = $this->vacacionesService->registrarSolicitudVacaciones(
                $empleadoId,
                $dias,
                $rango['fecha_inicio'],
                $rango['fecha_final'],
                $rango['gerencia']
            );

            $desc = $resultado['descripcion'];
            if (
                str_contains(strtolower($desc), 'insuficientes')
                || str_contains(strtolower($desc), 'no posee')
                || str_contains(strtolower($desc), 'no tiene suficientes')
                || str_contains(strtolower($desc), 'error')
                || ($resultado['disponibles'] < $dias && !str_contains(strtolower($desc), 'éxito') && !str_contains(strtolower($desc), 'registrad'))
            ) {
                $this->jsonError($desc !== '' ? $desc : 'El trabajador no dispone de días suficientes.', 422);
                return;
            }

            $this->jsonOk($resultado, $desc !== '' ? $desc : 'Solicitud de vacaciones registrada correctamente.', 201);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo registrar la solicitud de vacaciones.', 422);
        }
    }

    /**
     * [PUT/POST] Edita fechas y días hábiles de una solicitud de vacaciones.
     */
    public function update(string $id): void
    {
        $solicitudId = $this->idPositivo($id, 'solicitud');
        if ($solicitudId === null) {
            return;
        }

        $solicitud = SolicitudVacacionesModel::query()->find($solicitudId);
        if (!$solicitud instanceof SolicitudVacacionesModel) {
            $this->jsonError('Solicitud de vacaciones no encontrada.', 404);
            return;
        }

        $input = new LimpiarInputs();
        $error = $input->validar(['fecha_inicio', 'fecha_final']);
        if ($error !== null) {
            $this->jsonError($error, 422);
            return;
        }

        $rango = $this->validarRangoFechasInput($input, (bool) $solicitud->gerencia);
        if ($rango === null) {
            return;
        }

        if ($rango['dias_habiles'] <= 0) {
            $this->jsonError('El nuevo rango de fechas debe contener al menos 1 día hábil laborable.', 422);
            return;
        }

        try {
            $actualizada = $this->vacacionesService->actualizarSolicitud(
                $solicitud,
                $rango['fecha_inicio'],
                $rango['fecha_final'],
                $rango['dias_habiles'],
                $rango['gerencia']
            );

            $this->jsonOk([
                'solicitud_vacaciones_id' => (int) $actualizada->solicitud_vacaciones_id,
                'dias_solicitado' => (int) $actualizada->dias_solicitado,
            ], 'Solicitud de vacaciones actualizada correctamente.');
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo actualizar la solicitud de vacaciones.', 422);
        }
    }

    /**
     * [POST] Actualiza el estatus de la solicitud (RRHH, Gerencia, Suspensión con devolución de días).
     */
    public function cambiarEstatus(string $id): void
    {
        $solicitudId = $this->idPositivo($id, 'solicitud');
        if ($solicitudId === null) {
            return;
        }

        $solicitud = SolicitudVacacionesModel::query()->find($solicitudId);
        if (!$solicitud instanceof SolicitudVacacionesModel) {
            $this->jsonError('Solicitud de vacaciones no encontrada.', 404);
            return;
        }

        $input = new LimpiarInputs();
        $nuevoEstatus = (int) $input->get('estatus', $solicitud->gerencia ? 4 : 2);
        if (!in_array($nuevoEstatus, [0, 1, 2, 3, 4, 5, 6, 7], true)) {
            $this->jsonError('Estatus de vacaciones inválido.', 422);
            return;
        }

        $diasDisfrutados = max(0, (int) $input->get('dias_disfrutados', 0));
        $fechaCorte = trim((string) $input->get('fecha_corte', ''));
        $observacion = trim((string) $input->get('observacion', ''));

        if (in_array($nuevoEstatus, [6, 7], true) && $fechaCorte !== '') {
            $fechaInicioSol = $solicitud->fecha_inicio?->format('Y-m-d') ?? substr((string) $solicitud->fecha_inicio, 0, 10);
            $fechaFinalSol = $solicitud->fecha_final?->format('Y-m-d') ?? substr((string) $solicitud->fecha_final, 0, 10);

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaCorte) || $fechaCorte < $fechaInicioSol || $fechaCorte > $fechaFinalSol) {
                $this->jsonError("La fecha hasta donde disfrutó debe estar entre {$fechaInicioSol} y {$fechaFinalSol}.", 422);
                return;
            }

            $totalSolicitado = (int) $solicitud->dias_solicitado;
            $esRangoInclusivo = $this->vacacionesService->calcularDiasHabilesInces($fechaInicioSol, $fechaFinalSol) === $totalSolicitado;
            $diasCalculados = $esRangoInclusivo
                ? $this->vacacionesService->calcularDiasHabilesInces($fechaInicioSol, $fechaCorte)
                : $this->vacacionesService->calcularDiasDisfrutadosPorCorte($fechaInicioSol, $fechaCorte);

            $diasDisfrutados = max(0, min($totalSolicitado, $diasCalculados));
        }

        try {
            $this->vacacionesService->procesarCambioEstatus($solicitud, $nuevoEstatus, $diasDisfrutados, $observacion);

            $mensaje = match ($nuevoEstatus) {
                2 => 'Solicitud aprobada por Recursos Humanos correctamente.',
                3 => 'Solicitud negada por Recursos Humanos correctamente.',
                4 => 'Solicitud aprobada por Gerencia correctamente.',
                5 => 'Solicitud negada por Gerencia correctamente.',
                6 => 'Vacación interrumpida por reposo y días pendientes reintegrados al saldo.',
                7 => 'Vacación suspendida y días pendientes reintegrados al saldo del trabajador.',
                default => 'Estatus de la solicitud actualizado correctamente.',
            };

            $esSuspensionOReposo = in_array($nuevoEstatus, [6, 7], true);
            $diasReintegrados = $esSuspensionOReposo
                ? max(0, (int) $solicitud->dias_solicitado - (int) $solicitud->dias_afectados)
                : null;

            $this->jsonOk([
                'solicitud_vacaciones_id' => $solicitudId,
                'estatus' => $nuevoEstatus,
                'dias_disfrutados' => $esSuspensionOReposo ? (int) $solicitud->dias_afectados : null,
                'dias_reintegrar' => $diasReintegrados,
            ], $mensaje);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo actualizar el estatus de la solicitud.', 422);
        }
    }

    /**
     * Normaliza la lista de IDs excluidos recibida desde la precarga colectiva.
     *
     * @return list<int>
     */
    private function normalizarIdsExcluidosDesdeInput(LimpiarInputs $input): array
    {
        $excluidosRaw = $input->get('excluidos', []);
        if (!is_array($excluidosRaw)) {
            return [];
        }

        return array_values(array_filter(
            array_map('intval', $excluidosRaw),
            static fn (int $registroId): bool => $registroId > 0
        ));
    }

    /**
     * Valida y normaliza `fecha_inicio`, `fecha_final`, `gerencia` y días hábiles INCES.
     *
     * @return array{fecha_inicio: string, fecha_final: string, gerencia: bool, dias_habiles: int}|null
     */
    private function validarRangoFechasInput(LimpiarInputs $input, bool $gerenciaDefecto): ?array
    {
        $fechaInicio = trim((string) $input->get('fecha_inicio'));
        $fechaFinal = trim((string) $input->get('fecha_final'));
        $gerencia = filter_var($input->get('gerencia', $gerenciaDefecto), FILTER_VALIDATE_BOOLEAN);

        try {
            $fechasValidas = \App\Utils\FechaHelper::validarRango($fechaInicio, $fechaFinal, true);
        } catch (\InvalidArgumentException $excepcionFecha) {
            $this->jsonError($excepcionFecha->getMessage(), 422);
            return null;
        }

        $fechaInicio = (string) $fechasValidas['fecha_inicio'];
        $fechaFinal = (string) $fechasValidas['fecha_fin'];

        $diasHabiles = $fechaFinal > $fechaInicio
            ? $this->vacacionesService->calcularDiasDisfrutadosPorCorte($fechaInicio, $fechaFinal)
            : $this->vacacionesService->calcularDiasHabilesInces($fechaInicio, $fechaFinal);

        return [
            'fecha_inicio' => $fechaInicio,
            'fecha_final' => $fechaFinal,
            'gerencia' => $gerencia,
            'dias_habiles' => $diasHabiles,
        ];
    }
}

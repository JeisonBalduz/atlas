<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Services\AsistenciaService;
use App\Services\CatalogosService;
use App\Services\ContextoSesion;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador del módulo de Asistencia Diaria (Entrada y Salida) con bloqueo automático por reposo médico.
 */
final class AsistenciaController extends BaseController
{
    private AsistenciaService $asistenciaService;
    private CatalogosService $catalogos;

    public function __construct(
        Engine $app,
        Config $config,
        ?AsistenciaService $asistenciaService = null,
        ?CatalogosService $catalogos = null,
    ) {
        parent::__construct($app, $config);
        $this->asistenciaService = $asistenciaService ?? new AsistenciaService();
        $this->catalogos = $catalogos ?? new CatalogosService();
    }

    public function render(): void
    {
        $hoy = date('Y-m-d');

        $this->renderVista('registro_asistencia', [
            'fecha_actual' => $hoy,
            'departamentos' => $this->catalogos->departamentos(),
            'resumen_asistencia' => $this->asistenciaService->resumenDia($hoy),
        ]);
    }

    /**
     * [GET] Lista registros de asistencia filtrados por departamento, turno y fechas, junto al resumen real del día.
     */
    public function listar(): void
    {
        $query = $this->app->request()->query;
        $fecha = isset($query['fecha']) && is_string($query['fecha']) ? trim($query['fecha']) : null;
        $filtros = [
            'departamento_id' => is_numeric($query['departamento_id'] ?? null) ? (int) $query['departamento_id'] : null,
            'turno' => is_string($query['turno'] ?? null) ? trim($query['turno']) : null,
            'fecha_inicio' => is_string($query['fecha_inicio'] ?? null) ? trim($query['fecha_inicio']) : null,
            'fecha_fin' => is_string($query['fecha_fin'] ?? null) ? trim($query['fecha_fin']) : null,
        ];

        try {
            $datos = $this->asistenciaService->listarRegistrosDetallados(
                $fecha !== '' ? $fecha : null,
                250,
                $filtros
            );
            $resumen = $this->asistenciaService->resumenDia(
                $fecha !== null && $fecha !== '' ? $fecha : date('Y-m-d')
            );

            $this->app->json([
                'ok' => true,
                'data' => $datos,
                'resumen' => $resumen,
            ], 200);
        } catch (Throwable) {
            $this->jsonError('No se pudieron consultar los registros de asistencia.', 500);
        }
    }

    /**
     * [GET] Verifica en tiempo real la ficha del empleado, su asistencia del día y si tiene reposo médico activo.
     */
    public function estadoEmpleado(string $empleadoId): void
    {
        $id = $this->idPositivo($empleadoId, 'empleado');
        if ($id === null) {
            return;
        }

        $query = $this->app->request()->query;
        $fecha = isset($query['fecha']) && is_string($query['fecha']) && trim($query['fecha']) !== ''
            ? trim($query['fecha'])
            : date('Y-m-d');

        try {
            $this->jsonOk($this->asistenciaService->consultarEstadoEmpleado($id, $fecha));
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo consultar el estado del trabajador.');
        }
    }

    /**
     * [POST] Registra la Entrada de un trabajador validando que NO se encuentre de reposo médico.
     */
    public function entrada(): void
    {
        $input = new LimpiarInputs();
        $error = $input->validar(['empleado_id']);
        if ($error !== null) {
            $this->jsonError($error, 422);
            return;
        }

        $empleadoId = (int) $input->get('empleado_id');
        $turno = trim((string) $input->get('turno', 'Diurno'));
        $fecha = trim((string) $input->get('fecha', date('Y-m-d')));
        $horaRaw = trim((string) $input->get('hora', ''));
        $hora = $horaRaw !== '' ? $horaRaw : date('H:i:s');

        try {
            $registro = $this->asistenciaService->registrarEntrada($empleadoId, $turno, $fecha, $hora);
            $hora12 = \App\Services\AsistenciaService::formatearHora12h((string) $registro->hora_entrada)
                ?? substr((string) $registro->hora_entrada, 0, 5);
            $this->jsonOk([
                'dtasistencia_id' => (int) $registro->dtasistencia_id,
                'hora_entrada' => substr((string) $registro->hora_entrada, 0, 5),
                'hora_entrada_12h' => $hora12,
            ], "Entrada de asistencia registrada a las {$hora12}.", 201);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo registrar la entrada de asistencia.');
        }
    }

    /**
     * [POST] Registra la Salida de la jornada abierta del trabajador.
     */
    public function salida(): void
    {
        $input = new LimpiarInputs();
        $error = $input->validar(['empleado_id']);
        if ($error !== null) {
            $this->jsonError($error, 422);
            return;
        }

        $empleadoId = (int) $input->get('empleado_id');
        $fecha = trim((string) $input->get('fecha', date('Y-m-d')));
        $horaRaw = trim((string) $input->get('hora', ''));
        $hora = $horaRaw !== '' ? $horaRaw : date('H:i:s');

        try {
            $registro = $this->asistenciaService->registrarSalida($empleadoId, $fecha, $hora);
            $hora12 = \App\Services\AsistenciaService::formatearHora12h((string) $registro->hora_salida)
                ?? substr((string) $registro->hora_salida, 0, 5);
            $this->jsonOk([
                'dtasistencia_id' => (int) $registro->dtasistencia_id,
                'hora_salida' => substr((string) $registro->hora_salida, 0, 5),
                'hora_salida_12h' => $hora12,
                'fecha_salida' => $registro->fecha_salida !== null ? substr((string) $registro->fecha_salida, 0, 10) : $fecha,
            ], "Salida de asistencia registrada a las {$hora12}.");
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo registrar la salida de asistencia.');
        }
    }

    /**
     * [POST] Finaliza una jornada abierta por `dtasistencia_id` registrando fecha y hora de salida.
     */
    public function finalizar(string $id): void
    {
        $dtId = $this->idPositivo($id, 'asistencia');
        if ($dtId === null) {
            return;
        }

        $input = new LimpiarInputs();
        $horaRaw = trim((string) $input->get('hora', ''));
        $hora = $horaRaw !== '' ? $horaRaw : date('H:i:s');
        $fechaSalida = trim((string) $input->get('fecha_salida', ''));

        try {
            $registro = $this->asistenciaService->finalizarPorId($dtId, $hora, $fechaSalida !== '' ? $fechaSalida : null);
            $hora12 = \App\Services\AsistenciaService::formatearHora12h((string) $registro->hora_salida)
                ?? substr((string) $registro->hora_salida, 0, 5);
            $this->jsonOk([
                'dtasistencia_id' => (int) $registro->dtasistencia_id,
                'hora_salida' => substr((string) $registro->hora_salida, 0, 5),
                'hora_salida_12h' => $hora12,
                'fecha_salida' => $registro->fecha_salida !== null ? substr((string) $registro->fecha_salida, 0, 10) : date('Y-m-d'),
            ], "Jornada laboral finalizada a las {$hora12}.");
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo finalizar la jornada laboral.');
        }
    }

    /**
     * [MARCAJE_EMPLEADO] Renderiza la vista minimalista de asistencia personal para el empleado autenticado.
     */
    public function renderMarcajeEmpleado(): void
    {
        $empleadoId = (int) (ContextoSesion::empleadoId() ?? 0);
        $estado = null;
        $errorEstado = null;

        if ($empleadoId > 0) {
            try {
                $estado = $this->asistenciaService->obtenerEstadoMarcajePersonal($empleadoId);
            } catch (Throwable $excepcion) {
                $errorEstado = $excepcion->getMessage();
            }
        } else {
            $errorEstado = 'Tu cuenta de usuario no tiene una ficha de empleado asociada.';
        }

        $this->renderVista('asistencia_empleado', [
            'estado_marcaje' => $estado,
            'error_estado' => $errorEstado,
        ]);
    }

    /**
     * [ESTADO_MARCAJE_API] Devuelve en JSON el estado actual de marcaje (ENTRADA o SALIDA) del empleado en sesión.
     */
    public function estadoMarcajeEmpleado(): void
    {
        $empleadoId = (int) (ContextoSesion::empleadoId() ?? 0);
        if ($empleadoId <= 0) {
            $this->jsonError('Tu cuenta de usuario no tiene una ficha de empleado asociada.', 422);
            return;
        }

        try {
            $this->jsonOk($this->asistenciaService->obtenerEstadoMarcajePersonal($empleadoId));
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo consultar el estado de asistencia.');
        }
    }

    /**
     * [EJECUTAR_MARCAJE_API] Registra ENTRADA o SALIDA del empleado autenticado según su último registro en BD.
     */
    public function marcarPersonal(): void
    {
        $empleadoId = (int) (ContextoSesion::empleadoId() ?? 0);
        if ($empleadoId <= 0) {
            $this->jsonError('Tu cuenta de usuario no tiene una ficha de empleado asociada.', 422);
            return;
        }

        try {
            // [REGLA_ESTRICTO_SALIDA] Si el último registro no tiene salida, solo puede marcar SALIDA
            $estadoActual = $this->asistenciaService->obtenerEstadoMarcajePersonal($empleadoId);
            $hoy = date('Y-m-d');
            $ahora = date('H:i:s');

            if ($estadoActual['tiene_salida_pendiente']) {
                $registro = $this->asistenciaService->registrarSalida($empleadoId, $hoy, $ahora);
                $hora12 = AsistenciaService::formatearHora12h((string) $registro->hora_salida)
                    ?? substr((string) $registro->hora_salida, 0, 5);
                $mensaje = "Salida registrada a las {$hora12}.";
            } else {
                $registro = $this->asistenciaService->registrarEntrada($empleadoId, 'Diurno', $hoy, $ahora);
                $hora12 = AsistenciaService::formatearHora12h((string) $registro->hora_entrada)
                    ?? substr((string) $registro->hora_entrada, 0, 5);
                $mensaje = "Entrada registrada a las {$hora12}.";
            }

            $nuevoEstado = $this->asistenciaService->obtenerEstadoMarcajePersonal($empleadoId);
            $this->jsonOk($nuevoEstado, $mensaje);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo registrar el marcaje de asistencia.');
        }
    }
}

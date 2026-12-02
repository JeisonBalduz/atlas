<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Services\AsistenciaService;
use App\Services\CatalogosService;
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
}

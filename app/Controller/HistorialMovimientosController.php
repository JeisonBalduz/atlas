<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\HistorialMovimientosService;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador de la línea de tiempo / historial unificado de movimientos de empleados.
 */
final class HistorialMovimientosController extends BaseController
{
    private HistorialMovimientosService $historialService;

    public function __construct(
        Engine $app,
        Config $config,
        ?HistorialMovimientosService $historialService = null,
    ) {
        parent::__construct($app, $config);
        $this->historialService = $historialService ?? new HistorialMovimientosService();
    }

    /**
     * [GET /movimientos/historial]
     */
    public function render(): void
    {
        $listado = $this->historialService->listarGeneral();
        $this->renderVista('historial_movimientos', [
            'resumen_movimientos' => $listado['resumen'],
        ]);
    }

    /**
     * [GET /api/movimientos/historial]
     */
    public function listar(): void
    {
        try {
            $query = $this->app->request()->query;
            $resultado = $this->historialService->listarGeneral([
                'modulo' => $query['modulo'] ?? null,
                'empleado_id' => $query['empleado_id'] ?? null,
                'usuario_id' => $query['usuario_id'] ?? null,
                'fecha_inicio' => $query['fecha_inicio'] ?? null,
                'fecha_fin' => $query['fecha_fin'] ?? null,
            ]);

            $this->jsonOk($resultado['data'], '', 200, [
                'resumen' => $resultado['resumen'],
            ]);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar el historial de movimientos.');
        }
    }

    /**
     * [GET /api/movimientos/historial/empleado/@id]
     */
    public function porEmpleado(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        try {
            $this->jsonOk($this->historialService->listarPorEmpleado($empleadoId));
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar el historial del empleado.');
        }
    }

    /**
     * [GET /api/movimientos/historial/postulante/@id]
     */
    public function porPostulante(string $id): void
    {
        $postulanteId = $this->idPositivo($id, 'postulante');
        if ($postulanteId === null) {
            return;
        }

        try {
            $this->jsonOk($this->historialService->listarPorPostulante($postulanteId));
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar el historial del postulante.');
        }
    }
}

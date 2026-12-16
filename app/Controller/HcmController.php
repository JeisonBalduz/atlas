<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\CatalogosService;
use App\Services\HcmService;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador del módulo HCM (Hospitalización, Cirugía y Maternidad).
 */
final class HcmController extends BaseController
{
    private HcmService $hcmService;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        ?HcmService $hcmService = null,
    ) {
        parent::__construct($app, $config);
        $this->hcmService = $hcmService ?? new HcmService();
    }

    /**
     * [GET /hcm] Renderiza la vista Bento del módulo Póliza HCM.
     */
    public function render(): void
    {
        $this->renderVista('hcm', [
            'parentescos' => $this->catalogos->tiposParentesco(),
            'resumen_hcm' => $this->hcmService->resumenMetricas(),
        ]);
    }

    /**
     * [GET /api/hcm] Lista los registros HCM agrupados por empleado titular y sus métricas filtradas.
     */
    public function listar(): void
    {
        try {
            $query = $this->app->request()->query;
            $resultado = $this->hcmService->listarAgrupadoPorEmpleado([
                'empleado_id' => $query['empleado_id'] ?? null,
                'parentesco_id' => $query['parentesco_id'] ?? null,
                'estatus' => $query['estatus'] ?? null,
            ]);

            $this->jsonOk($resultado['data'], '', [
                'resumen' => $resultado['resumen'],
            ]);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar los registros de Póliza HCM.');
        }
    }

    /**
     * [GET /api/hcm/empleado/@id/familiares] Devuelve el titular y sus familiares registrados en BD.
     */
    public function familiaresEmpleado(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        try {
            $datos = $this->hcmService->listarFamiliaresDeEmpleado($empleadoId);
            if ($datos === null) {
                $this->jsonError('Trabajador no encontrado.', 404);
                return;
            }

            $this->jsonOk($datos);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar los familiares del trabajador.');
        }
    }
}

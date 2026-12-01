<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\DashboardService;
use App\Utils\Config;
use flight\Engine;

/**
 * Controlador de la vista principal de inicio conectada al servicio consolidado del panel.
 */
final class InicioController extends BaseController
{
    private DashboardService $dashboardService;

    public function __construct(
        Engine $app,
        Config $config,
        ?DashboardService $dashboardService = null,
    ) {
        parent::__construct($app, $config);
        $this->dashboardService = $dashboardService ?? new DashboardService();
    }

    public function render(): void
    {
        $resumen = $this->dashboardService->consultarDatosReales();
        $this->renderVista('inicio', [
            'metricas' => $resumen['metricas'],
            'serie_archivos' => $resumen['serie_archivos'],
            'usuarios_activos' => array_slice($resumen['usuarios'], 0, 6),
            'actividades_recientes' => array_slice($resumen['actividades'], 0, 4),
        ]);
    }

    /**
     * [GET] Devuelve métricas reales, serie histórica de documentos, usuarios y actividad reciente para `inicio.js`.
     */
    public function datos(): void
    {
        $this->jsonOk($this->dashboardService->consultarDatosReales());
    }
}

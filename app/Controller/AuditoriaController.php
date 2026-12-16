<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\AuditoriaService;
use App\Utils\Config;
use flight\Engine;

/**
 * [CONTROLADOR_AUDITORIA] Controlador de la vista de Auditoría del Sistema (`public.auditoria`).
 */
final class AuditoriaController extends BaseController
{
    private AuditoriaService $auditoriaService;

    public function __construct(
        Engine $app,
        Config $config,
        ?AuditoriaService $auditoriaService = null,
    ) {
        parent::__construct($app, $config);
        $this->auditoriaService = $auditoriaService ?? new AuditoriaService();
    }

    /**
     * [GET] Renderiza la vista de Auditoría del Sistema con métricas y catálogos reales de filtro.
     */
    public function render(): void
    {
        $this->renderVista('auditoria', [
            'resumen_auditoria' => $this->auditoriaService->resumenMetricas(),
            'filtros_auditoria' => $this->auditoriaService->catalogosFiltros(),
        ]);
    }

    /**
     * [GET|POST] Procesa el DataTable Server-Side de eventos de auditoría.
     */
    public function datatable(): void
    {
        $this->responderDataTable(
            fn (array $entrada): array => $this->auditoriaService->listarDatatable($entrada),
            'No se pudieron consultar los registros de auditoría.'
        );
    }
}

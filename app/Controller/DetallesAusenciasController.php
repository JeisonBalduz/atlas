<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\AusenciasRepososService;
use App\Services\CatalogosService;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador de la vista general de Detalles de Ausencias (Permisos y Reposos por Trabajador).
 */
final class DetallesAusenciasController extends BaseController
{
    private AusenciasRepososService $ausenciasService;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        ?AusenciasRepososService $ausenciasService = null,
    ) {
        parent::__construct($app, $config);
        $this->ausenciasService = $ausenciasService ?? new AusenciasRepososService();
    }

    /**
     * [GET] Renderiza la vista general de Detalles de Ausencias con todos sus catálogos de filtro.
     */
    public function render(): void
    {
        $datos = $this->ausenciasService->listarDetallesGenerales();

        $this->renderVista('detalles_ausencias', [
            'tipos_permiso' => $this->catalogos->tiposPermiso(),
            'tipos_reposo' => $this->catalogos->tiposReposo(),
            'tipos_parentesco' => $this->catalogos->tiposParentesco(),
            'departamentos' => $this->catalogos->departamentos(),
            'dependencias' => $this->catalogos->dependencias(true, false),
            'cargos' => $this->catalogos->cargos(),
            'resumen_ausencias' => $datos['resumen'],
        ]);
    }

    /**
     * [GET] Lista ausencias justificadas agrupadas por empleado con filtros detallados (incluyendo `por_familiar`).
     */
    public function listar(): void
    {
        try {
            $query = $this->app->request()->query;
            $filtros = [
                'tipo_ausencia' => is_string($query['tipo_ausencia'] ?? null) ? trim($query['tipo_ausencia']) : null,
                'tppermiso_id' => is_numeric($query['tppermiso_id'] ?? null) ? (int) $query['tppermiso_id'] : null,
                'tpreposo_id' => is_numeric($query['tpreposo_id'] ?? null) ? (int) $query['tpreposo_id'] : null,
                'por_familiar' => is_string($query['por_familiar'] ?? null) ? trim($query['por_familiar']) : null,
                'parentesco_id' => is_numeric($query['parentesco_id'] ?? null) ? (int) $query['parentesco_id'] : null,
                'fecha_inicio' => is_string($query['fecha_inicio'] ?? null) ? trim($query['fecha_inicio']) : null,
                'fecha_fin' => is_string($query['fecha_fin'] ?? null) ? trim($query['fecha_fin']) : null,
                'departamento_id' => is_numeric($query['departamento_id'] ?? null) ? (int) $query['departamento_id'] : null,
                'dependencia_id' => is_numeric($query['dependencia_id'] ?? null) ? (int) $query['dependencia_id'] : null,
                'cargo_id' => is_numeric($query['cargo_id'] ?? null) ? (int) $query['cargo_id'] : null,
            ];

            $datos = $this->ausenciasService->listarDetallesGenerales($filtros);

            $this->app->json([
                'ok' => true,
                'data' => $datos['empleados'],
                'resumen' => $datos['resumen'],
            ], 200);
        } catch (Throwable) {
            $this->jsonError('No se pudo consultar el detalle general de ausencias.', 500);
        }
    }
}

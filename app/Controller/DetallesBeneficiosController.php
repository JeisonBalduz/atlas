<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\BeneficiosService;
use App\Services\CatalogosService;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador de la vista general de Detalles de Beneficios agrupados por trabajador titular.
 */
final class DetallesBeneficiosController extends BaseController
{
    public function __construct(
        Engine $app,
        Config $config,
        private BeneficiosService $beneficiosService,
        private CatalogosService $catalogos,
    ) {
        parent::__construct($app, $config);
    }

    /**
     * [GET] Renderiza la vista general de Detalles de Beneficios con todos sus catálogos de filtro.
     */
    public function render(): void
    {
        $datos = $this->beneficiosService->listarDetallesGenerales();

        $this->renderVista('detalles_beneficios', [
            'tipos_beneficio' => $this->catalogos->tiposBeneficio(),
            'tipos_parentesco' => $this->catalogos->tiposParentesco(),
            'departamentos' => $this->catalogos->departamentos(),
            'dependencias' => $this->catalogos->dependencias(true, false),
            'cargos' => $this->catalogos->cargos(),
            'resumen_beneficios' => $datos['resumen'],
        ]);
    }

    /**
     * [GET] Lista beneficios agrupados por empleado titular filtrables por tipo, parentesco, estatus, fechas y unidad.
     */
    public function listar(): void
    {
        try {
            $query = $this->app->request()->query;
            $filtros = [
                'beneficio_id' => is_numeric($query['beneficio_id'] ?? null) ? (int) $query['beneficio_id'] : null,
                'parentesco_id' => is_string($query['parentesco_id'] ?? null) ? trim($query['parentesco_id']) : null,
                'estatus' => is_string($query['estatus'] ?? null) ? trim($query['estatus']) : null,
                'fecha_inicio' => is_string($query['fecha_inicio'] ?? null) ? trim($query['fecha_inicio']) : null,
                'fecha_fin' => is_string($query['fecha_fin'] ?? null) ? trim($query['fecha_fin']) : null,
                'departamento_id' => is_numeric($query['departamento_id'] ?? null) ? (int) $query['departamento_id'] : null,
                'dependencia_id' => is_numeric($query['dependencia_id'] ?? null) ? (int) $query['dependencia_id'] : null,
                'cargo_id' => is_numeric($query['cargo_id'] ?? null) ? (int) $query['cargo_id'] : null,
            ];

            $datos = $this->beneficiosService->listarDetallesGenerales($filtros);

            $this->app->json([
                'ok' => true,
                'data' => $datos['empleados'],
                'resumen' => $datos['resumen'],
            ], 200);
        } catch (Throwable) {
            $this->jsonError('No se pudo consultar el detalle general de beneficios.', 500);
        }
    }
}

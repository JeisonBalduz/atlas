<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\CatalogosService;
use App\Services\ContextoSesion;
use App\Services\GestorDocumentos;
use App\Services\TrasladosService;
use App\Utils\Config;
use flight\Engine;
use InvalidArgumentException;
use Throwable;

/**
 * Controlador del módulo de Traslados y Comisiones de Servicio.
 */
final class TrasladosController extends BaseController
{
    private TrasladosService $trasladosService;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        private ?GestorDocumentos $gestorDocumentos = null,
        ?TrasladosService $trasladosService = null,
    ) {
        parent::__construct($app, $config);
        $this->trasladosService = $trasladosService ?? new TrasladosService($this->catalogos);
    }

    /**
     * [GET /traslados]
     */
    public function render(): void
    {
        $listado = $this->trasladosService->listar();
        $this->renderVista('traslados', [
            'resumen_traslados' => $listado['resumen'],
            'departamentos' => $this->catalogos->departamentos(),
            'dependencias' => $this->catalogos->dependencias(),
        ]);
    }

    /**
     * [GET /api/traslados]
     */
    public function listar(): void
    {
        try {
            $query = $this->app->request()->query;
            $resultado = $this->trasladosService->listar([
                'tipo_traslado' => $query['tipo_traslado'] ?? null,
                'estatus_traslado' => $query['estatus_traslado'] ?? null,
                'departamento_id' => $query['departamento_id'] ?? null,
                'dependencia_id' => $query['dependencia_id'] ?? null,
                'fecha_inicio' => $query['fecha_inicio'] ?? null,
                'fecha_fin' => $query['fecha_fin'] ?? null,
            ]);

            $this->jsonOk($resultado['data'], '', 200, [
                'resumen' => $resultado['resumen'],
            ]);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar los traslados.');
        }
    }

    /**
     * [POST /api/traslados]
     */
    public function store(): void
    {
        try {
            if ($this->gestorDocumentos === null) {
                throw new InvalidArgumentException('Gestor de documentos no disponible.', 500);
            }
            $datos = $this->app->request()->data->getData();
            $archivos = $this->app->request()->files->getData();
            $uidRaw = ContextoSesion::id();
            $usuarioId = is_numeric($uidRaw) ? (int) $uidRaw : null;

            $resultado = $this->trasladosService->registrarTraslado($datos, $archivos, $usuarioId, $this->gestorDocumentos);
            $this->jsonOk($resultado, 'Traslado registrado correctamente con memorando guardado en Expediente.', 201);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'No se pudo registrar el traslado.');
        }
    }

    /**
     * [POST /api/traslados/finalizar/@id]
     */
    public function finalizarComision(string $id): void
    {
        $trasladoId = $this->idPositivo($id, 'traslado');
        if ($trasladoId === null) {
            return;
        }

        try {
            $uidRaw = ContextoSesion::id();
            $usuarioId = is_numeric($uidRaw) ? (int) $uidRaw : null;
            $resultado = $this->trasladosService->finalizarComision($trasladoId, $usuarioId);
            $this->jsonOk($resultado, 'Comisión de servicio finalizada correctamente.');
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'No se pudo finalizar la comisión de servicio.');
        }
    }
}

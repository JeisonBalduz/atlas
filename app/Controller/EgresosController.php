<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\CatalogosService;
use App\Services\ContextoSesion;
use App\Services\EgresosService;
use App\Services\GestorDocumentos;
use App\Utils\Config;
use flight\Engine;
use InvalidArgumentException;
use Throwable;

/**
 * Controlador del módulo de Egresos con flujo de 4 etapas y desactivación lógica.
 */
final class EgresosController extends BaseController
{
    private EgresosService $egresosService;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        private ?GestorDocumentos $gestorDocumentos = null,
        ?EgresosService $egresosService = null,
    ) {
        parent::__construct($app, $config);
        $this->egresosService = $egresosService ?? new EgresosService($this->catalogos);
    }

    /**
     * [GET /egresos]
     */
    public function render(): void
    {
        $listado = $this->egresosService->listar();
        $this->renderVista('egresos', [
            'resumen_egresos' => $listado['resumen'],
            'departamentos' => $this->catalogos->departamentos(),
            'tipos_egreso' => $this->catalogos->tiposEgreso(),
            'subtipos_por_categoria' => EgresosService::SUBTIPOS_POR_CATEGORIA,
        ]);
    }

    /**
     * [GET /api/egresos]
     */
    public function listar(): void
    {
        try {
            $query = $this->app->request()->query;
            $resultado = $this->egresosService->listar([
                'categoria_egreso' => $query['categoria_egreso'] ?? null,
                'estatus_flujo' => $query['estatus_flujo'] ?? null,
                'departamento_id' => $query['departamento_id'] ?? null,
                'tpegreso_id' => $query['tpegreso_id'] ?? null,
                'fecha_inicio' => $query['fecha_inicio'] ?? null,
                'fecha_fin' => $query['fecha_fin'] ?? null,
            ]);

            $this->jsonOk($resultado['data'], '', 200, [
                'resumen' => $resultado['resumen'],
            ]);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar el módulo de egresos.');
        }
    }

    /**
     * [GET /api/egresos/recaudos/@id]
     */
    public function recaudosEmpleado(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        try {
            $categoria = (string) ($this->app->request()->query['categoria'] ?? '');
            $this->jsonOk($this->egresosService->recaudosPorCategoria($empleadoId, $categoria));
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar los recaudos de egreso.');
        }
    }

    /**
     * [POST /api/egresos]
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

            $resultado = $this->egresosService->registrarSolicitudEgreso($datos, $archivos, $usuarioId, $this->gestorDocumentos);
            $this->jsonOk($resultado, 'Solicitud de egreso registrada correctamente en etapa Solicitud.', 201);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'No se pudo registrar la solicitud de egreso.');
        }
    }

    /**
     * [POST /api/egresos/etapa/@id]
     */
    public function avanzarEtapa(string $id): void
    {
        $dtegresoId = $this->idPositivo($id, 'egreso');
        if ($dtegresoId === null) {
            return;
        }

        try {
            $datos = $this->app->request()->data->getData();
            $nuevoEstatus = (string) ($datos['estatus_flujo'] ?? '');
            $observacion = isset($datos['observacion_etapa']) ? (string) $datos['observacion_etapa'] : null;
            $uidRaw = ContextoSesion::id();
            $usuarioId = is_numeric($uidRaw) ? (int) $uidRaw : null;

            $resultado = $this->egresosService->avanzarEtapaFlujo($dtegresoId, $nuevoEstatus, $observacion, $usuarioId);
            $etiqueta = EgresosService::ETIQUETAS_FLUJO[$resultado['estatus_nuevo']] ?? $resultado['estatus_nuevo'];
            $mensaje = !empty($resultado['empleado_desactivado'])
                ? "Egreso cerrado y enviado a Caracas. El empleado fue desactivado lógicamente."
                : "Egreso actualizado a etapa: {$etiqueta}.";

            $this->jsonOk($resultado, $mensaje);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'No se pudo actualizar la etapa del egreso.');
        }
    }
}

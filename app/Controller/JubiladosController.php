<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\CatalogosService;
use App\Services\ContextoSesion;
use App\Services\GestorDocumentos;
use App\Services\JubiladosService;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador de la vista base de Registro de Jubilados INCES y control de Fe de Vida.
 */
final class JubiladosController extends BaseController
{
    private JubiladosService $jubiladosService;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        private ?GestorDocumentos $gestorDocumentos = null,
        ?JubiladosService $jubiladosService = null,
    ) {
        parent::__construct($app, $config);
        $this->jubiladosService = $jubiladosService ?? new JubiladosService();
    }

    /**
     * [GET /jubilados] Renderiza la vista Bento de Registro de Jubilados.
     */
    public function render(): void
    {
        $listado = $this->jubiladosService->listar();
        $this->renderVista('jubilados', [
            'resumen_jubilados' => $listado['resumen'],
            'departamentos' => $this->catalogos->departamentos(),
            'dependencias' => $this->catalogos->dependencias(),
        ]);
    }

    /**
     * [GET /api/jubilados]
     */
    public function listar(): void
    {
        try {
            $query = $this->app->request()->query;
            $resultado = $this->jubiladosService->listar([
                'tipo_jubilacion' => $query['tipo_jubilacion'] ?? null,
                'estatus' => $query['estatus'] ?? null,
                'fe_vida_vigente' => $query['fe_vida_vigente'] ?? null,
                'fecha_inicio' => $query['fecha_inicio'] ?? null,
                'fecha_fin' => $query['fecha_fin'] ?? null,
            ]);

            $this->jsonOk($resultado['data'], '', 200, [
                'resumen' => $resultado['resumen'],
            ]);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar el registro de jubilados.');
        }
    }

    /**
     * [GET /api/jubilados/evaluar/@id]
     */
    public function evaluarEmpleado(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        try {
            $evaluacion = $this->jubiladosService->evaluarRequisitosEmpleado($empleadoId);
            if ($evaluacion === null) {
                $this->jsonError('Empleado no encontrado.', 404);
                return;
            }
            $this->jsonOk($evaluacion);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al evaluar los requisitos de jubilación del empleado.');
        }
    }

    /**
     * [POST /api/jubilados]
     */
    public function store(): void
    {
        try {
            $datos = $this->app->request()->data->getData();
            $archivos = $this->app->request()->files->getData();
            $uidRaw = ContextoSesion::id();
            $usuarioId = is_numeric($uidRaw) ? (int) $uidRaw : null;

            $resultado = $this->jubiladosService->registrarBase(
                $datos,
                $archivos,
                $usuarioId,
                $this->gestorDocumentos,
                $this->catalogos
            );

            $this->jsonOk($resultado, 'Registro de jubilación guardado correctamente.', 201);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'No se pudo guardar el registro de jubilación.');
        }
    }
}

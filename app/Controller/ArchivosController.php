<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\ExploradorArchivosService;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador para la vista y API del Explorador de Archivos institucional.
 */
final class ArchivosController extends BaseController
{
    public function __construct(
        Engine $app,
        Config $config,
        private ExploradorArchivosService $explorador,
    ) {
        parent::__construct($app, $config);
    }

    public function render(): void
    {
        $this->renderVista('archivos', []);
    }

    /**
     * [GET] Lista las carpetas raíz de todos los trabajadores registrados.
     */
    public function raices(): void
    {
        try {
            $this->jsonOk([
                'carpetas' => $this->explorador->raices(),
            ]);
        } catch (Throwable) {
            $this->jsonError('No se pudieron consultar las carpetas del archivo.', 500);
        }
    }

    /**
     * [GET] Devuelve el perfil y el árbol de carpetas/archivos de un trabajador.
     */
    public function empleado(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        try {
            $this->jsonOk([
                'perfil' => $this->explorador->perfilEmpleado($empleadoId),
                'arbol' => $this->explorador->arbolEmpleado($empleadoId),
            ]);
        } catch (Throwable $e) {
            $codigo = (int) $e->getCode();
            $this->jsonError(
                $codigo >= 400 && $codigo < 500 ? $e->getMessage() : 'No se pudo consultar el expediente documental.',
                $codigo >= 400 && $codigo < 600 ? $codigo : 500
            );
        }
    }
}

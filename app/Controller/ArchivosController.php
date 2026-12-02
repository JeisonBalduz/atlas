<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Personas\EmpleadosModel;
use App\Services\CatalogosService;
use App\Services\ExploradorArchivosService;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador para la vista y API del Explorador de Archivos institucional y Carga de Expedientes.
 */
final class ArchivosController extends BaseController
{
    private CatalogosService $catalogos;

    public function __construct(
        Engine $app,
        Config $config,
        private ExploradorArchivosService $explorador,
        ?CatalogosService $catalogos = null,
    ) {
        parent::__construct($app, $config);
        $this->catalogos = $catalogos ?? new CatalogosService();
    }

    public function render(): void
    {
        $this->renderVista('archivos', []);
    }

    /**
     * [GET] Renderiza la vista de Carga de Archivos por Trabajador (Expediente Digital).
     */
    public function renderCarga(): void
    {
        $this->renderVista('cargar_archivos', []);
    }

    /**
     * [GET] Devuelve el perfil del empleado, recaudos requeridos (cargados y faltantes) y resumen de cumplimiento.
     */
    public function expedienteEmpleado(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        try {
            $empleado = EmpleadosModel::query()->find($empleadoId);
            if (!$empleado instanceof EmpleadosModel) {
                $this->jsonError('Trabajador no encontrado.', 404);
                return;
            }

            $perfil = $this->explorador->perfilEmpleado($empleadoId);
            $recaudos = $this->catalogos->recaudosParaEmpleado(
                (int) $empleado->estado_civil_id,
                (int) $empleado->nivel_academico_id,
                (int) $empleado->persona_id,
                $empleado->cargo_id !== null ? (int) $empleado->cargo_id : null
            );
            $resumen = $this->catalogos->resumenRecaudos($recaudos);

            $this->jsonOk([
                'perfil' => $perfil,
                'recaudos' => $recaudos,
                'resumen' => $resumen,
                'tipos_documentos' => $this->catalogos->tiposDocumentos(),
            ]);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo consultar el expediente de recaudos del trabajador.');
        }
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
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo consultar el expediente documental.');
        }
    }
}

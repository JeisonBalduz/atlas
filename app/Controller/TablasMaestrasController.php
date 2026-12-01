<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Services\CatalogosService;
use App\Services\TablasMaestrasService;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador general para la vista y operaciones CRUD de las 25 Tablas Maestras del sistema.
 */
final class TablasMaestrasController extends BaseController
{
    private TablasMaestrasService $tablasMaestras;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        ?TablasMaestrasService $tablasMaestras = null,
    ) {
        parent::__construct($app, $config);
        $this->tablasMaestras = $tablasMaestras ?? new TablasMaestrasService();
    }

    public function render(): void
    {
        $this->renderVista('tabla_maestra', [
            'estados' => $this->catalogos->estados(false),
            'tipos_documentos' => $this->catalogos->tiposDocumentos(),
        ]);
    }

    public function index(string $tipo): void
    {
        try {
            $input = LimpiarInputs::desdeArray($this->app->request()->query->getData());
            $datos = $this->tablasMaestras->listar($tipo, $input);

            $this->app->json([
                'ok' => true,
                'catalogo' => $tipo,
                'tabla_maestra' => $tipo,
                'data' => $datos,
            ], 200);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo consultar la tabla maestra.', 500);
        }
    }

    public function store(string $tipo): void
    {
        try {
            $creado = $this->tablasMaestras->crear($tipo, new LimpiarInputs());
            $this->jsonOk($creado, 'Registro de tabla maestra creado correctamente.', 201);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo crear el registro en la tabla maestra.', 500);
        }
    }

    public function update(string $tipo, string $id): void
    {
        $registroId = $this->idPositivo($id, 'registro de tabla maestra');
        if ($registroId === null) {
            return;
        }

        try {
            $actualizado = $this->tablasMaestras->actualizar($tipo, $registroId, new LimpiarInputs());
            $this->jsonOk($actualizado, 'Registro de tabla maestra actualizado correctamente.');
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo actualizar el registro de la tabla maestra.', 500);
        }
    }

    public function destroy(string $tipo, string $id): void
    {
        $registroId = $this->idPositivo($id, 'registro de tabla maestra');
        if ($registroId === null) {
            return;
        }

        try {
            $resultado = $this->tablasMaestras->eliminarODesactivar($tipo, $registroId);
            $mensaje = $resultado['desactivado']
                ? 'Registro de tabla maestra desactivado correctamente.'
                : 'Registro de tabla maestra eliminado correctamente.';

            $this->jsonOk($resultado['data'], $mensaje);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion(
                $excepcion,
                'No se puede eliminar este registro porque está asociado a otros datos.',
                409
            );
        }
    }

    public function activar(string $tipo, string $id): void
    {
        $registroId = $this->idPositivo($id, 'registro de tabla maestra');
        if ($registroId === null) {
            return;
        }

        try {
            $activado = $this->tablasMaestras->activar($tipo, $registroId);
            $this->jsonOk($activado, 'Registro de tabla maestra activado correctamente.');
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo activar el registro de la tabla maestra.', 500);
        }
    }
}

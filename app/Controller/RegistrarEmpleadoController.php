<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Services\CatalogosService;
use App\Services\EmpleadoExpedienteService;
use App\Services\GestorDocumentos;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador general para el registro de empleados y consulta de ubicación geográfica activa.
 */
final class RegistrarEmpleadoController extends BaseController
{
    private EmpleadoExpedienteService $expedienteService;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        private ?GestorDocumentos $gestorDocumentos = null,
        ?EmpleadoExpedienteService $expedienteService = null,
    ) {
        parent::__construct($app, $config);
        $this->expedienteService = $expedienteService ?? new EmpleadoExpedienteService($this->catalogos, $this->gestorDocumentos);
    }

    public function render(): void
    {
        $this->renderVista('registrar_empleado', [
            'estados_civiles' => $this->catalogos->estadosCiviles(),
            'tipos_discapacidad' => ['0' => 'Ninguna'] + $this->catalogos->tiposDiscapacidad(),
            'estados' => $this->catalogos->estados(true),
            'municipios' => [],
            'parroquias' => [],
            'estatus' => $this->catalogos->estatus(true),
            'cargos' => $this->catalogos->cargos(true),
            'departamentos' => $this->catalogos->departamentos(true),
            'dependencias' => $this->catalogos->dependencias(true),
            'niveles_academicos' => $this->catalogos->nivelesAcademicos(true),
            'carreras' => $this->catalogos->carreras(true),
            'tipos_documentos' => $this->catalogos->tiposDocumentos(),
            'generos' => $this->catalogos->generos(),
        ]);
    }

    public function store(): void
    {
        $input = new LimpiarInputs();

        $camposRequeridos = $input->get('primerNombre') !== null
            ? ['primerNombre', 'primerApellido', 'nacionalidad', 'cedula', 'genero', 'civil', 'dependencia', 'departamento', 'cargo', 'estatus', 'nivelAcademico']
            : ['primer_nombre', 'primer_apellido', 'nacionalidad', 'cedula', 'genero', 'estado_civil_id', 'dependencia_id', 'departamento_id', 'cargo_id', 'estatus_id', 'nivel_academico_id'];

        $error = $input->validar($camposRequeridos);
        if ($error !== null) {
            $this->jsonError($error, 422);
            return;
        }

        if (!$input->validarNumericos('cedula')) {
            $this->jsonError('La cédula debe contener solo números.', 422);
            return;
        }

        try {
            $resultado = $this->expedienteService->registrar(
                $input,
                $this->app->request()->files->getData()
            );

            $this->jsonOk(
                $resultado,
                'Trabajador registrado en estado Pendiente. Complete sus documentos en la vista de edición.',
                201
            );
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo registrar el trabajador en la base de datos.', 500);
        }
    }

    public function municipios(string $estadoId): void
    {
        $id = $this->idPositivo($estadoId, 'estado');
        if ($id === null) {
            return;
        }

        $this->app->response()->header('Cache-Control', 'private, max-age=60');
        $this->jsonOk($this->catalogos->municipiosPorEstado($id, true));
    }

    public function parroquias(string $municipioId): void
    {
        $id = $this->idPositivo($municipioId, 'municipio');
        if ($id === null) {
            return;
        }

        $this->app->response()->header('Cache-Control', 'private, max-age=60');
        $this->jsonOk($this->catalogos->parroquiasPorMunicipio($id, true));
    }
}

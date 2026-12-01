<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Model\Beneficios\DetalleDiscapacidadModel;
use App\Model\Personas\DireccionModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\PersonasModel;
use App\Model\Ubicacion\MunicipiosModel;
use App\Model\Ubicacion\ParroquiasModel;
use App\Services\CatalogosService;
use App\Services\EmpleadoExpedienteService;
use App\Services\EmpleadosService;
use App\Services\GestorDocumentos;
use App\Services\UtilidadesService;
use App\Utils\Config;
use flight\Engine;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Throwable;

/**
 * Controlador de la vista de edición de empleado con recaudos dinámicos,
 * teléfonos múltiples y auto-activación de estatus (Pendiente -> Activo).
 */
final class EditarEmpleadoController extends BaseController
{
    /** @var list<string> */
    private const OPERADORAS_TELEFONO = ['0412', '0416', '0424', '0422', '0414', '0243'];

    private EmpleadosService $empleadosService;
    private UtilidadesService $utilidades;
    private EmpleadoExpedienteService $expedienteService;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        private ?GestorDocumentos $gestorDocumentos = null,
        ?EmpleadosService $empleadosService = null,
        ?UtilidadesService $utilidades = null,
        ?EmpleadoExpedienteService $expedienteService = null,
    ) {
        parent::__construct($app, $config);
        $this->empleadosService = $empleadosService ?? new EmpleadosService();
        $this->utilidades = $utilidades ?? new UtilidadesService();
        $this->expedienteService = $expedienteService ?? new EmpleadoExpedienteService(
            $this->catalogos,
            $this->gestorDocumentos,
            null,
            null,
            null,
            $this->empleadosService
        );
    }

    public function render(?string $id = null): void
    {
        $idRaw = $id ?? ($this->app->request()->query['id'] ?? null);
        if (!is_numeric($idRaw) || (int) $idRaw <= 0) {
            $this->app->redirect('/empleado/registros');
            return;
        }

        $empleadoId = (int) $idRaw;
        $empleado = EmpleadosModel::query()
            ->with([
                'persona.telefonos',
                'persona.detallesDiscapacidad.gradoDiscapacidad',
                'direccion.parroquia.municipio',
            ])
            ->find($empleadoId);

        $persona = $empleado instanceof EmpleadosModel ? $empleado->getRelationValue('persona') : null;
        if (!$empleado instanceof EmpleadosModel || !$persona instanceof PersonasModel) {
            $this->app->halt(404, 'Empleado no encontrado');
            return;
        }

        $telefonos = $this->expedienteService->obtenerTelefonosNormalizados($empleadoId, $persona);
        $telPrincipal = '';
        $telEmergencia = '';
        foreach ($telefonos as $telefonoItem) {
            if ($telefonoItem['emergencia'] && $telEmergencia === '') {
                $telEmergencia = $telefonoItem['numero_telefono'];
            } elseif (!$telefonoItem['emergencia'] && $telPrincipal === '') {
                $telPrincipal = $telefonoItem['numero_telefono'];
            }
        }

        $direccion = $empleado->getRelationValue('direccion');
        $parroquia = $direccion instanceof DireccionModel ? $direccion->getRelationValue('parroquia') : null;
        $municipio = $parroquia instanceof ParroquiasModel ? $parroquia->getRelationValue('municipio') : null;
        $municipioActualId = $parroquia instanceof ParroquiasModel ? (int) $parroquia->municipio_id : 0;
        $estadoActualId = $municipio instanceof MunicipiosModel ? (int) $municipio->estado_id : 0;

        $recaudos = $this->catalogos->recaudosParaEmpleado(
            (int) ($persona->estado_civil_id ?? 0),
            (int) $empleado->nivel_academico_id,
            (int) $persona->persona_id,
            (int) $empleado->cargo_id
        );

        $detallesDisc = $persona->getRelationValue('detallesDiscapacidad');
        $discapacidadActual = $detallesDisc instanceof EloquentCollection
            ? $detallesDisc->sortByDesc('dt_discapacidad_id')->first()
            : null;
        if (!$discapacidadActual instanceof DetalleDiscapacidadModel) {
            $discapacidadActual = null;
        }

        $tiposDiscapacidadMap = [];
        foreach ($this->catalogos->tiposDiscapacidad() as $nombreTipo) {
            $tiposDiscapacidadMap[(string) $nombreTipo] = (string) $nombreTipo;
        }
        $operadorasMap = array_combine(self::OPERADORAS_TELEFONO, self::OPERADORAS_TELEFONO);
        $viviendaSeleccionada = $this->expedienteService->normalizarTipoVivienda(
            (string) ($direccion instanceof DireccionModel ? $direccion->vivienda : '')
        );
        $fechaNacIso = $persona->fecha_nacimiento !== null
            ? $persona->fecha_nacimiento->format('Y-m-d')
            : null;

        $this->renderVista('editar_empleado', [
            'empleado' => $empleado,
            'persona' => $persona,
            'edadCalculada' => $this->utilidades->calcularEdad($fechaNacIso),
            'direccion' => $direccion,
            'vivienda_seleccionada' => $viviendaSeleccionada,
            'telefonos' => $telefonos,
            'operadoras_telefono' => $operadorasMap,
            'telefono_principal' => $telPrincipal,
            'telefono_emergencia' => $telEmergencia,
            'discapacidad' => $discapacidadActual,
            'tipos_discapacidad' => $tiposDiscapacidadMap,
            'grados_discapacidad' => $this->catalogos->gradosDiscapacidad(),
            'estados_civiles' => $this->catalogos->estadosCiviles(),
            'dependencias' => $this->catalogos->dependencias(true),
            'departamentos' => $this->catalogos->departamentos(true),
            'cargos' => $this->catalogos->cargos(true),
            'estatus' => $this->catalogos->estatus(true),
            'niveles_academicos' => $this->catalogos->nivelesAcademicos(true),
            'carreras' => $this->catalogos->carreras(true),
            'estados' => $this->catalogos->estados(true),
            'municipios' => $estadoActualId > 0 ? $this->catalogos->municipiosPorEstado($estadoActualId, true) : [],
            'parroquias' => $municipioActualId > 0 ? $this->catalogos->parroquiasPorMunicipio($municipioActualId, true) : [],
            'estado_seleccionado' => $estadoActualId > 0 ? (string) $estadoActualId : '',
            'municipio_seleccionado' => $municipioActualId > 0 ? (string) $municipioActualId : '',
            'tipos_documentos' => $this->catalogos->tiposDocumentos(),
            'recaudos' => $recaudos,
            'resumen_recaudos' => $this->catalogos->resumenRecaudos($recaudos),
            'generos' => $this->catalogos->generos((string) $persona->genero),
        ]);
    }

    /**
     * [GET] Recalcula dinámicamente los recaudos requeridos y cargados vigentes al cambiar cargo, nivel académico o estado civil.
     */
    public function recaudos(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        $empleado = EmpleadosModel::query()->with('persona:persona_id,estado_civil_id')->find($empleadoId);
        $persona = $empleado instanceof EmpleadosModel ? $empleado->getRelationValue('persona') : null;
        if (!$empleado instanceof EmpleadosModel || !$persona instanceof PersonasModel) {
            $this->jsonError('Trabajador no encontrado.', 404);
            return;
        }

        $query = $this->app->request()->query;
        $estadoCivilId = is_numeric($query['estado_civil_id'] ?? null)
            ? (int) $query['estado_civil_id']
            : (int) ($persona->estado_civil_id ?? 0);
        $nivelAcademicoId = is_numeric($query['nivel_academico_id'] ?? null)
            ? (int) $query['nivel_academico_id']
            : (int) $empleado->nivel_academico_id;
        $cargoId = is_numeric($query['cargo_id'] ?? null)
            ? (int) $query['cargo_id']
            : (int) $empleado->cargo_id;

        $recaudos = $this->catalogos->recaudosParaEmpleado(
            $estadoCivilId,
            $nivelAcademicoId,
            (int) $empleado->persona_id,
            $cargoId
        );

        $this->jsonOk([
            'recaudos' => $recaudos,
            'resumen' => $this->catalogos->resumenRecaudos($recaudos),
        ]);
    }

    /**
     * [PUT|POST] Actualiza datos personales, laborales, ubicación, múltiples teléfonos y documentos vigentes.
     */
    public function update(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        $empleado = EmpleadosModel::query()->with(['persona.telefonos', 'direccion'])->find($empleadoId);
        if (!$empleado instanceof EmpleadosModel || !$empleado->persona instanceof PersonasModel) {
            $this->jsonError('Trabajador no encontrado.', 404);
            return;
        }

        try {
            $resultado = $this->expedienteService->actualizar(
                $empleado,
                new LimpiarInputs(),
                $this->app->request()->data->getData(),
                $this->app->request()->files->getData()
            );

            $mensaje = $resultado['activado_automaticamente']
                ? 'Expediente actualizado y documentos obligatorios completos. El trabajador pasó automáticamente a estado Activo.'
                : 'Datos del trabajador actualizados correctamente.';

            $this->jsonOk($resultado, $mensaje);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo actualizar el trabajador.', 500);
        }
    }
}

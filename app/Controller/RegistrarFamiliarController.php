<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Model\Personas\EmpleadosModel;
use App\Services\CatalogosService;
use App\Services\FamiliaresService;
use App\Services\GestorDocumentos;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador general para la vista y registro de carga familiar.
 */
final class RegistrarFamiliarController extends BaseController
{
    private FamiliaresService $familiaresService;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        private ?GestorDocumentos $gestorDocumentos = null,
        ?FamiliaresService $familiaresService = null,
    ) {
        parent::__construct($app, $config);
        $this->familiaresService = $familiaresService ?? new FamiliaresService($this->catalogos, $this->gestorDocumentos);
    }

    public function render(): void
    {
        $empleadoPreseleccionado = $this->app->request()->query['empleado'] ?? '';
        $empleadoId = is_numeric($empleadoPreseleccionado) && (int) $empleadoPreseleccionado > 0
            ? (int) $empleadoPreseleccionado
            : 0;

        $empleadoValido = $empleadoId > 0 && EmpleadosModel::query()
            ->where('empleado_id', $empleadoId)
            ->whereIn('estatus_actual', [1, 2])
            ->exists();

        $empleadoSeleccionado = $empleadoValido ? (string) $empleadoId : '';
        $empleadosPreseleccionados = $empleadoValido
            ? $this->catalogos->empleadoParaSelectPorId((int) $empleadoSeleccionado)
            : [];

        $parentescos = $this->catalogos->tiposParentesco();
        $recaudosPorParentesco = [];
        foreach (array_keys($parentescos) as $parentescoId) {
            $recaudosPorParentesco[(string) $parentescoId] = $this->catalogos->recaudosParaFamiliar((int) $parentescoId);
        }

        $tiposDiscMap = [];
        foreach ($this->catalogos->tiposDiscapacidad() as $nombreTipo) {
            $tiposDiscMap[(string) $nombreTipo] = (string) $nombreTipo;
        }

        $this->renderVista('registrar_familiar', [
            'empleados' => $empleadosPreseleccionados,
            'empleado_seleccionado' => $empleadoSeleccionado,
            'estados_civiles' => $this->catalogos->estadosCiviles(),
            'parentescos' => $parentescos,
            'tipos_documentos' => $this->catalogos->tiposDocumentos(),
            'recaudos_por_parentesco' => $recaudosPorParentesco,
            'recaudo_discapacidad' => $this->catalogos->recaudoDiscapacidadUnificado(),
            'tipos_discapacidad' => $tiposDiscMap,
            'grados_discapacidad' => $this->catalogos->gradosDiscapacidad(),
            'generos' => $this->catalogos->generos(),
        ]);
    }

    /**
     * Registra un familiar validando edad < 9 años, tomo/folio según parentesco y discapacidad opcional.
     */
    public function store(): void
    {
        $input = new LimpiarInputs();
        $error = $input->validar([
            'empleado_id',
            'parentesco_id',
            'nacionalidad',
            'primer_nombre',
            'primer_apellido',
            'fecha_nacimiento',
            'genero',
        ]);

        if ($error !== null) {
            $this->jsonError($error, 422);
            return;
        }

        try {
            $resultado = $this->familiaresService->registrar(
                $input,
                $this->app->request()->files->getData()
            );

            $this->jsonOk($resultado, 'Familiar registrado correctamente.', 201);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo registrar el familiar.', 500);
        }
    }
}

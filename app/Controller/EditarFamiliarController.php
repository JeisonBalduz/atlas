<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Model\Beneficios\DetalleDiscapacidadModel;
use App\Model\Personas\FamiliaresModel;
use App\Model\Personas\PersonasModel;
use App\Services\CatalogosService;
use App\Services\FamiliaresService;
use App\Services\GestorDocumentos;
use App\Services\UtilidadesService;
use App\Utils\Config;
use flight\Engine;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Throwable;

/**
 * Controlador general para la vista y actualización de carga familiar.
 */
final class EditarFamiliarController extends BaseController
{
    private UtilidadesService $utilidades;
    private FamiliaresService $familiaresService;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        private ?GestorDocumentos $gestorDocumentos = null,
        ?UtilidadesService $utilidades = null,
        ?FamiliaresService $familiaresService = null,
    ) {
        parent::__construct($app, $config);
        $this->utilidades = $utilidades ?? new UtilidadesService();
        $this->familiaresService = $familiaresService ?? new FamiliaresService($this->catalogos, $this->gestorDocumentos);
    }

    public function render(?string $id = null): void
    {
        $idRaw = $id ?? ($this->app->request()->query['id'] ?? null);
        if (!is_numeric($idRaw) || (int) $idRaw <= 0) {
            $this->app->redirect('/empleado/registros/familiar');
            return;
        }

        $familiar = FamiliaresModel::query()
            ->with(['persona.detallesDiscapacidad.gradoDiscapacidad', 'empleado.persona', 'empleado.cargo', 'tipoParentesco'])
            ->find((int) $idRaw);

        if (!$familiar instanceof FamiliaresModel || !$familiar->persona instanceof PersonasModel) {
            $this->app->halt(404, 'Familiar no encontrado');
            return;
        }

        $persona = $familiar->persona;
        $titularPersona = $familiar->empleado?->persona;
        $personaTitularId = $titularPersona instanceof PersonasModel ? (int) $titularPersona->persona_id : 0;

        $parentescos = $this->catalogos->tiposParentesco();
        $recaudosPorParentesco = [];
        foreach (array_keys($parentescos) as $parentescoId) {
            $recaudosPorParentesco[(string) $parentescoId] = $this->catalogos->recaudosParaFamiliar(
                (int) $parentescoId,
                (int) $persona->persona_id,
                $personaTitularId
            );
        }

        $detallesDisc = $persona->getRelationValue('detallesDiscapacidad');
        $discapacidadActual = $detallesDisc instanceof EloquentCollection
            ? $detallesDisc->sortByDesc('dt_discapacidad_id')->first()
            : null;
        if (!$discapacidadActual instanceof DetalleDiscapacidadModel) {
            $discapacidadActual = null;
        }

        $tiposDiscMap = [];
        foreach ($this->catalogos->tiposDiscapacidad() as $nombreTipo) {
            $tiposDiscMap[(string) $nombreTipo] = (string) $nombreTipo;
        }

        $fechaNacIso = $persona->fecha_nacimiento !== null
            ? $persona->fecha_nacimiento->format('Y-m-d')
            : null;

        $this->renderVista('editar_familiar', [
            'familiar' => $familiar,
            'persona' => $persona,
            'edadVisual' => $this->utilidades->calcularEdad($fechaNacIso),
            'titular' => [
                'empleado_id' => (int) $familiar->empleado_id,
                'persona_id' => $personaTitularId,
                'nombre' => CatalogosService::nombreCompletoPersona($titularPersona),
                'cedula' => $titularPersona instanceof PersonasModel
                    ? strtoupper((string) $titularPersona->nacionalidad) . '-' . (string) $titularPersona->cedula
                    : '',
                'cargo' => (string) ($familiar->empleado?->cargo?->cargo ?? ''),
            ],
            'empleados' => $this->catalogos->empleadoParaSelectPorId((int) $familiar->empleado_id),
            'estados_civiles' => $this->catalogos->estadosCiviles(),
            'parentescos' => $parentescos,
            'tipos_documentos' => $this->catalogos->tiposDocumentos(),
            'recaudos_por_parentesco' => $recaudosPorParentesco,
            'recaudo_discapacidad' => $this->catalogos->recaudoDiscapacidadUnificado((int) $persona->persona_id),
            'discapacidad' => $discapacidadActual,
            'tipos_discapacidad' => $tiposDiscMap,
            'grados_discapacidad' => $this->catalogos->gradosDiscapacidad(),
            'generos' => $this->catalogos->generos($persona->genero !== '' ? $persona->genero : $familiar->genero),
        ]);
    }

    /**
     * [GET] Devuelve recaudos filtrados por parentesco y estado documental vigente del familiar o titular.
     */
    public function recaudos(string $id): void
    {
        $familiaId = $this->idPositivo($id, 'familiar');
        if ($familiaId === null) {
            return;
        }

        $familiar = FamiliaresModel::query()->with(['persona:persona_id', 'empleado.persona:persona_id'])->find($familiaId);
        if (!$familiar instanceof FamiliaresModel || !$familiar->persona instanceof PersonasModel) {
            $this->jsonError('Familiar no encontrado.', 404);
            return;
        }

        $query = $this->app->request()->query;
        $parentescoId = is_numeric($query['parentesco_id'] ?? null)
            ? (int) $query['parentesco_id']
            : (int) $familiar->parentesco_id;
        $personaTitularId = $familiar->empleado?->persona instanceof PersonasModel
            ? (int) $familiar->empleado->persona->persona_id
            : 0;

        $this->jsonOk([
            'recaudos' => $this->catalogos->recaudosParaFamiliar($parentescoId, (int) $familiar->persona_id, $personaTitularId),
            'recaudo_discapacidad' => $this->catalogos->recaudoDiscapacidadUnificado((int) $familiar->persona_id),
        ]);
    }

    /**
     * [PUT|POST] Actualiza datos personales, titular, tomo/folio condicional, cédula < 9 años, discapacidad y documentos.
     */
    public function update(string $id): void
    {
        $familiaId = $this->idPositivo($id, 'familiar');
        if ($familiaId === null) {
            return;
        }

        $familiar = FamiliaresModel::query()->with('persona')->find($familiaId);
        if (!$familiar instanceof FamiliaresModel || !$familiar->persona instanceof PersonasModel) {
            $this->jsonError('Familiar no encontrado.', 404);
            return;
        }

        try {
            $resultado = $this->familiaresService->actualizar(
                $familiar,
                new LimpiarInputs(),
                $this->app->request()->files->getData()
            );

            $this->jsonOk($resultado, 'Familiar actualizado correctamente.');
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo actualizar el familiar.', 500);
        }
    }
}

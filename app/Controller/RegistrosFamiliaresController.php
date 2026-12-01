<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Model\Beneficios\DetalleDiscapacidadModel;
use App\Model\Beneficios\GradoDiscapacidadModel;
use App\Model\Catalogos\TipoParentescoModel;
use App\Model\Personas\DocumentosModel;
use App\Model\Personas\FamiliaresModel;
use App\Model\Personas\PersonasModel;
use App\Services\CatalogosService;
use App\Services\DataTableEloquent;
use App\Services\DiscapacidadService;
use App\Services\ExploradorArchivosService;
use App\Services\FamiliaresService;
use App\Services\GestorDocumentos;
use App\Services\UtilidadesService;
use App\Utils\Config;
use DateTimeImmutable;
use flight\Engine;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

/**
 * Controlador general para la vista, DataTables, consulta y eliminación de vínculos familiares.
 */
final class RegistrosFamiliaresController extends BaseController
{
    private UtilidadesService $utilidades;
    private DiscapacidadService $discapacidadService;
    private FamiliaresService $familiaresService;

    /**
     * Recibe Engine, Config, CatalogosService y servicios opcionales para la gestión de familiares.
     */
    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        private ?GestorDocumentos $gestorDocumentos = null,
        ?UtilidadesService $utilidades = null,
        ?DiscapacidadService $discapacidadService = null,
        ?FamiliaresService $familiaresService = null,
    ) {
        parent::__construct($app, $config);
        $this->utilidades = $utilidades ?? new UtilidadesService();
        $this->discapacidadService = $discapacidadService ?? new DiscapacidadService(null, $this->gestorDocumentos);
        $this->familiaresService = $familiaresService ?? new FamiliaresService($this->catalogos, $this->gestorDocumentos, $this->discapacidadService);
    }

    public function render(): void
    {
        $this->renderVista('registros_familiares', [
            'parentescos' => $this->catalogos->tiposParentesco(),
        ]);
    }

    public function datatable(): void
    {
        $entrada = $this->entradaDataTable();
        $hoy = new DateTimeImmutable('today');

        try {
            $query = FamiliaresModel::query()
                ->select([
                    'familiares.familia_id',
                    'familiares.empleado_id',
                    'familiares.persona_id',
                    'familiares.parentesco_id',
                    'familiares.tomo',
                    'familiares.folio',
                ])
                ->addSelect([
                    'edad_texto' => PersonasModel::selectRaw(
                        $this->utilidades->expresionSql('personas.fecha_nacimiento')
                    )
                        ->whereColumn('personas.persona_id', 'familiares.persona_id')
                        ->limit(1),
                ])
                ->with([
                    'persona:persona_id,primer_nombre,segundo_nombre,primer_apellido,segundo_apellido,nacionalidad,cedula,fecha_nacimiento,genero',
                    'persona.detallesDiscapacidad:dt_discapacidad_id,persona_id,grado_discapacidad_id,dirigido,numero_carnet,entidad_emisora,descripcion,fecha_emision_carnet,fecha_vencimiento_carnet',
                    'persona.detallesDiscapacidad.gradoDiscapacidad:gradodisca_id,nombre_gradodis',
                    'persona.documentos' => static function ($consultaDocumentos): void {
                        $consultaDocumentos->select(['documentos_id', 'persona_id', 'tipo_documento_id', 'nombre_original', 'estatus_documento'])
                            ->where('tipo_documento_id', 10)
                            ->where('estatus_documento', 'Vigente')
                            ->orderByDesc('documentos_id');
                    },
                    'tipoParentesco:parentesco_id,parentesco',
                    'empleado:empleado_id,persona_id,nivel_academico_id',
                    'empleado.persona:persona_id,primer_nombre,segundo_nombre,primer_apellido,segundo_apellido,nacionalidad,cedula',
                    'empleado.nivelAcademico:nivel_academico_id,nivel_academico',
                ]);

            $ordenarPorEdad = static fn (Builder $consulta, string $dir): Builder => $consulta->orderBy(
                PersonasModel::select('fecha_nacimiento')->whereColumn('personas.persona_id', 'familiares.persona_id')->limit(1),
                $dir === 'asc' ? 'desc' : 'asc'
            );

            $columnasOrdenables = [
                'cedula_titular' => static fn (Builder $consulta, string $dir): Builder => $consulta->orderBy(
                    PersonasModel::select('cedula')
                        ->join('empleados', 'empleados.persona_id', '=', 'personas.persona_id')
                        ->whereColumn('empleados.empleado_id', 'familiares.empleado_id')
                        ->limit(1),
                    $dir
                ),
                'empleado_titular' => static fn (Builder $consulta, string $dir): Builder => $consulta->orderBy(
                    PersonasModel::select('primer_apellido')
                        ->join('empleados', 'empleados.persona_id', '=', 'personas.persona_id')
                        ->whereColumn('empleados.empleado_id', 'familiares.empleado_id')
                        ->limit(1),
                    $dir
                ),
                'cedula_familiar' => static fn (Builder $consulta, string $dir): Builder => $consulta->orderBy(
                    PersonasModel::select('cedula')->whereColumn('personas.persona_id', 'familiares.persona_id')->limit(1),
                    $dir
                ),
                'nombre_familiar' => static fn (Builder $consulta, string $dir): Builder => $consulta
                    ->orderBy(PersonasModel::select('primer_apellido')->whereColumn('personas.persona_id', 'familiares.persona_id')->limit(1), $dir)
                    ->orderBy(PersonasModel::select('primer_nombre')->whereColumn('personas.persona_id', 'familiares.persona_id')->limit(1), $dir),
                'parentesco' => static fn (Builder $consulta, string $dir): Builder => $consulta->orderBy(
                    TipoParentescoModel::select('parentesco')->whereColumn('tipo_parentesco.parentesco_id', 'familiares.parentesco_id')->limit(1),
                    $dir
                ),
                'edad' => $ordenarPorEdad,
                'edad_texto' => $ordenarPorEdad,
                'genero' => static fn (Builder $consulta, string $dir): Builder => $consulta->orderBy(
                    PersonasModel::select('genero')->whereColumn('personas.persona_id', 'familiares.persona_id')->limit(1),
                    $dir
                ),
            ];

            $columnasBuscables = [
                'persona.primer_nombre',
                'persona.segundo_nombre',
                'persona.primer_apellido',
                'persona.segundo_apellido',
                'persona.cedula:int',
                'empleado.persona.primer_nombre',
                'empleado.persona.primer_apellido',
                'empleado.persona.cedula:int',
                'tipoParentesco.parentesco',
            ];

            $resultado = DataTableEloquent::procesar(
                query: $query,
                entrada: $entrada,
                columnasOrdenables: $columnasOrdenables,
                columnasBuscables: $columnasBuscables,
                transformar: static function (FamiliaresModel $familiar) use ($hoy): array {
                    $personaFam = $familiar->persona;
                    $personaTit = $familiar->empleado?->persona;

                    $edad = null;
                    $edadTexto = null;
                    $fechaNac = null;
                    if ($personaFam instanceof PersonasModel && $personaFam->fecha_nacimiento !== null) {
                        $fechaNac = $personaFam->fecha_nacimiento->format('Y-m-d');
                        $edad = $personaFam->fecha_nacimiento->diff($hoy)->y;
                        $textoSql = trim((string) ($familiar->getAttribute('edad_texto') ?? ''));
                        $edadTexto = $textoSql !== '' ? $textoSql : null;
                    }

                    $genero = $personaFam instanceof PersonasModel && $personaFam->genero !== ''
                        ? (string) $personaFam->genero
                        : (string) ($familiar->genero ?? '');

                    $detalleDisc = $personaFam instanceof PersonasModel
                        ? $personaFam->detallesDiscapacidad->sortByDesc('dt_discapacidad_id')->first()
                        : null;
                    $docDiscVigente = $personaFam instanceof PersonasModel
                        ? $personaFam->documentos
                            ->filter(static fn (DocumentosModel $documento): bool => (int) $documento->tipo_documento_id === 10 && strcasecmp((string) $documento->estatus_documento, 'Vigente') === 0)
                            ->sortByDesc('documentos_id')
                            ->first()
                        : null;

                    $discapacidad = null;
                    if ($detalleDisc instanceof DetalleDiscapacidadModel) {
                        $gradoNombre = (string) ($detalleDisc->gradoDiscapacidad?->nombre_gradodis ?? '');
                        $tipoNombre = trim((string) ($detalleDisc->dirigido ?? ''));
                        $discapacidad = [
                            'dt_discapacidad_id' => (int) $detalleDisc->dt_discapacidad_id,
                            'grado_discapacidad_id' => (int) $detalleDisc->grado_discapacidad_id,
                            'grado' => $gradoNombre,
                            'tipo' => $tipoNombre,
                            'numero_carnet' => (string) $detalleDisc->numero_carnet,
                            'entidad_emisora' => (string) $detalleDisc->entidad_emisora,
                            'descripcion' => (string) ($detalleDisc->descripcion ?? ''),
                            'fecha_emision_carnet' => $detalleDisc->fecha_emision_carnet->format('Y-m-d'),
                            'fecha_vencimiento_carnet' => $detalleDisc->fecha_vencimiento_carnet->format('Y-m-d'),
                            'documento' => $docDiscVigente instanceof DocumentosModel
                                ? [
                                    'documentos_id' => (int) $docDiscVigente->documentos_id,
                                    'nombre_original' => (string) $docDiscVigente->nombre_original,
                                    'url_descarga' => '/documentos/' . (int) $docDiscVigente->documentos_id,
                                ]
                                : null,
                        ];
                    }

                    $tomo = (int) $familiar->tomo;
                    $folio = (int) $familiar->folio;
                    $tomoFolio = ($tomo === 0 && $folio === 0)
                        ? '—'
                        : 'T-' . (string) $tomo . ' / F-' . (string) $folio;

                    return [
                        'familia_id' => (int) $familiar->familia_id,
                        'empleado_id' => (int) $familiar->empleado_id,
                        'persona_id' => (int) $familiar->persona_id,
                        'cedula_titular' => $personaTit instanceof PersonasModel
                            ? strtoupper((string) $personaTit->nacionalidad) . '-' . (string) $personaTit->cedula
                            : '',
                        'foto_url_titular' => $personaTit instanceof PersonasModel
                            ? ExploradorArchivosService::resolverFotoPorCedula((string) $personaTit->cedula)
                            : null,
                        'nivel_academico_titular' => (string) ($familiar->empleado?->nivelAcademico?->nivel_academico ?? ''),
                        'empleado_titular' => CatalogosService::nombreCompletoPersona($personaTit),
                        'nacionalidad_familiar' => $personaFam instanceof PersonasModel ? strtoupper((string) $personaFam->nacionalidad) : '',
                        'cedula_familiar_numero' => $personaFam instanceof PersonasModel ? (int) $personaFam->cedula : null,
                        'cedula_familiar' => $personaFam instanceof PersonasModel
                            ? strtoupper((string) $personaFam->nacionalidad) . '-' . (string) $personaFam->cedula
                            : '',
                        'nombre_familiar' => CatalogosService::nombreCompletoPersona($personaFam),
                        'parentesco_id' => (int) $familiar->parentesco_id,
                        'parentesco' => (string) ($familiar->tipoParentesco?->parentesco ?? ''),
                        'edad' => $edad,
                        'edad_texto' => $edadTexto,
                        'fecha_nacimiento' => $fechaNac,
                        'genero' => $genero,
                        'tomo' => $tomo,
                        'folio' => $folio,
                        'tomo_folio' => $tomoFolio,
                        'discapacidad' => $discapacidad,
                    ];
                },
                aplicarFiltros: static function (Builder $consulta, array $filtros) use ($hoy): void {
                    if (isset($filtros['empleado_id']) && is_numeric($filtros['empleado_id'])) {
                        $consulta->where('empleado_id', (int) $filtros['empleado_id']);
                    }
                    if (isset($filtros['parentesco_id']) && is_numeric($filtros['parentesco_id'])) {
                        $consulta->where('parentesco_id', (int) $filtros['parentesco_id']);
                    }
                    if (isset($filtros['genero']) && in_array(strtoupper((string) $filtros['genero']), ['M', 'F'], true)) {
                        $generoFiltro = strtoupper((string) $filtros['genero']);
                        $consulta->whereHas('persona', static function (Builder $consultaPersona) use ($generoFiltro): void {
                            $consultaPersona->whereRaw('UPPER(genero) = ?', [$generoFiltro]);
                        });
                    }
                    if (isset($filtros['rango_edad']) && is_string($filtros['rango_edad'])) {
                        $hace12 = $hoy->modify('-12 years')->format('Y-m-d');
                        $hace18 = $hoy->modify('-18 years')->format('Y-m-d');
                        if ($filtros['rango_edad'] === 'menores_12') {
                            $consulta->whereHas('persona', static function (Builder $consultaPersona) use ($hace12): void {
                                $consultaPersona->where('fecha_nacimiento', '>', $hace12);
                            });
                        } elseif ($filtros['rango_edad'] === '12_18') {
                            $consulta->whereHas('persona', static function (Builder $consultaPersona) use ($hace18, $hace12): void {
                                $consultaPersona->whereBetween('fecha_nacimiento', [$hace18, $hace12]);
                            });
                        } elseif ($filtros['rango_edad'] === 'mayores_18') {
                            $consulta->whereHas('persona', static function (Builder $consultaPersona) use ($hace18): void {
                                $consultaPersona->where('fecha_nacimiento', '<', $hace18);
                            });
                        }
                    }
                    if (isset($filtros['con_discapacidad']) && in_array((string) $filtros['con_discapacidad'], ['0', '1'], true)) {
                        if ((string) $filtros['con_discapacidad'] === '1') {
                            $consulta->whereHas('persona.detallesDiscapacidad');
                        } else {
                            $consulta->whereDoesntHave('persona.detallesDiscapacidad');
                        }
                    }
                },
                ordenPorDefecto: ['familia_id', 'desc'],
            );

            $this->app->json($resultado, 200);
        } catch (Throwable) {
            $this->app->json(
                DataTableEloquent::error($entrada, 'Error interno al consultar los registros familiares.'),
                500
            );
        }
    }

    public function show(string $id): void
    {
        $familiaId = $this->idPositivo($id, 'familiar');
        if ($familiaId === null) {
            return;
        }

        $familiar = FamiliaresModel::query()
            ->with(['persona.estadoCivil', 'persona.documentos.tipoDocumento', 'tipoParentesco', 'empleado.persona', 'empleado.cargo'])
            ->find($familiaId);

        if (!$familiar instanceof FamiliaresModel || !$familiar->persona instanceof PersonasModel) {
            $this->jsonError('Familiar no encontrado.', 404);
            return;
        }

        $persona = $familiar->persona;
        $titularPersona = $familiar->empleado?->persona;

        $this->jsonOk([
            'familia_id' => (int) $familiar->familia_id,
            'empleado_id' => (int) $familiar->empleado_id,
            'persona_id' => (int) $familiar->persona_id,
            'parentesco_id' => (int) $familiar->parentesco_id,
            'parentesco' => $familiar->tipoParentesco?->parentesco,
            'tomo' => (int) $familiar->tomo,
            'folio' => (int) $familiar->folio,
            'genero' => $persona->genero !== '' ? $persona->genero : $familiar->genero,
            'titular' => [
                'empleado_id' => (int) $familiar->empleado_id,
                'nombre_completo' => CatalogosService::nombreCompletoPersona($titularPersona),
                'cedula' => $titularPersona instanceof PersonasModel
                    ? strtoupper((string) $titularPersona->nacionalidad) . '-' . (string) $titularPersona->cedula
                    : '',
                'cargo' => $familiar->empleado?->cargo?->cargo,
            ],
            'persona' => [
                'primer_nombre' => $persona->primer_nombre,
                'segundo_nombre' => $persona->segundo_nombre,
                'primer_apellido' => $persona->primer_apellido,
                'segundo_apellido' => $persona->segundo_apellido,
                'nacionalidad' => $persona->nacionalidad,
                'cedula' => (int) $persona->cedula,
                'fecha_nacimiento' => $persona->fecha_nacimiento?->format('Y-m-d'),
                'estado_civil_id' => $persona->estado_civil_id !== null ? (int) $persona->estado_civil_id : null,
            ],
        ]);
    }

    public function destroy(string $id): void
    {
        $familiaId = $this->idPositivo($id, 'familiar');
        if ($familiaId === null) {
            return;
        }

        $familiar = FamiliaresModel::query()->find($familiaId);
        if (!$familiar instanceof FamiliaresModel) {
            $this->jsonError('Familiar no encontrado.', 404);
            return;
        }

        $personaId = (int) $familiar->persona_id;
        $relacionesExternas = $this->familiaresService->verificarRelacionesPersonaExternas($familiar, $personaId);
        if ($relacionesExternas !== []) {
            $this->jsonError(
                'No se puede eliminar el familiar porque posee registros asociados en: ' . implode(', ', $relacionesExternas) . '.',
                409
            );
            return;
        }

        try {
            $this->familiaresService->eliminarSiSinVinculos($familiar);
            $this->jsonOk(['familia_id' => $familiaId], 'Carga familiar eliminada correctamente.');
        } catch (Throwable) {
            $this->jsonError('No se puede eliminar el familiar porque tiene registros vinculados en el sistema.', 409);
        }
    }

    /**
     * Recibe el ID del familiar y los datos CONAPDIS; crea o actualiza su discapacidad y adjunta soporte opcional.
     */
    public function asignarDiscapacidad(string $id): void
    {
        $familiaId = $this->idPositivo($id, 'familiar');
        if ($familiaId === null) {
            return;
        }

        $familiar = FamiliaresModel::query()->with('persona:persona_id')->find($familiaId);
        $personaRel = $familiar instanceof FamiliaresModel ? $familiar->getRelationValue('persona') : null;
        if (!$familiar instanceof FamiliaresModel || !$personaRel instanceof PersonasModel) {
            $this->jsonError('Familiar no encontrado.', 404);
            return;
        }

        try {
            $resultado = $this->discapacidadService->asignarConDocumento(
                personaId: (int) $familiar->persona_id,
                empleadoId: (int) $familiar->empleado_id,
                familiaId: $familiaId,
                input: new LimpiarInputs(),
                archivoSubido: $this->archivoSubido('archivo'),
                rolPorDefecto: 'Familiar',
            );

            $mensaje = $resultado['creado']
                ? 'Discapacidad asignada correctamente al familiar.'
                : 'Discapacidad actualizada correctamente para el familiar.';

            $this->jsonOk([
                'dt_discapacidad_id' => $resultado['dt_discapacidad_id'],
                'persona_id' => $resultado['persona_id'],
                'familia_id' => $familiaId,
                'documento_id' => $resultado['documento_id'],
            ], $mensaje, $resultado['creado'] ? 201 : 200);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo registrar la discapacidad del familiar.', 500);
        }
    }
}

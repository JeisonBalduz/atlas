<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Model\Beneficios\DetalleDiscapacidadModel;
use App\Model\Personas\DocumentosModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\FamiliaresModel;
use App\Model\Personas\PersonasModel;
use App\Services\CatalogosService;
use App\Services\DataTableEloquent;
use App\Services\DiscapacidadService;
use App\Services\EmpleadoDataTableService;
use App\Services\ExploradorArchivosService;
use App\Services\GestorDocumentos;
use App\Utils\Config;
use DateTimeImmutable;
use flight\Engine;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

/**
 * Controlador general para el listado, consultas, DataTables y baja lógica de empleados.
 */
final class RegistrosEmpleadosController extends BaseController
{
    private DiscapacidadService $discapacidadService;
    private EmpleadoDataTableService $empleadoDataTableService;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        private ?GestorDocumentos $gestorDocumentos = null,
        ?DiscapacidadService $discapacidadService = null,
        ?EmpleadoDataTableService $empleadoDataTableService = null,
    ) {
        parent::__construct($app, $config);
        $this->discapacidadService = $discapacidadService ?? new DiscapacidadService(null, $this->gestorDocumentos);
        $this->empleadoDataTableService = $empleadoDataTableService ?? new EmpleadoDataTableService();
    }

    public function render(): void
    {
        $totales = EmpleadosModel::query()
            ->selectRaw('COUNT(*) AS total, COALESCE(SUM(CASE WHEN estatus_actual = 1 THEN 1 ELSE 0 END), 0) AS activos')
            ->toBase()
            ->first();

        $total = (int) ($totales->total ?? 0);
        $activos = (int) ($totales->activos ?? 0);
        $inactivos = max(0, $total - $activos);

        $this->renderVista('registros_empleados', [
            'cargos' => $this->catalogos->cargos(true),
            'estatus_catalogo' => $this->catalogos->estatus(true),
            'dependencias' => $this->catalogos->dependencias(true),
            'departamentos' => $this->catalogos->departamentos(true),
            'niveles_academicos' => $this->catalogos->nivelesAcademicos(true),
            'carreras' => $this->catalogos->carreras(true),
            'tipos_documentos' => $this->catalogos->tiposDocumentos(),
            'tipos_discapacidad' => $this->catalogos->tiposDiscapacidad(),
            'grados_discapacidad' => $this->catalogos->gradosDiscapacidad(),
            'resumen' => [
                'total' => $total,
                'activos' => $activos,
                'inactivos' => $inactivos,
            ],
        ]);
    }

    public function catalogosDiscapacidad(): void
    {
        $this->jsonOk([
            'tipos' => $this->catalogos->tiposDiscapacidad(),
            'grados' => $this->catalogos->gradosDiscapacidad(),
        ]);
    }

    public function buscarParaSelect(): void
    {
        $query = $this->app->request()->query;
        $busqueda = trim((string) ($query['q'] ?? ''));
        $limite = is_numeric($query['limit'] ?? null) ? (int) $query['limit'] : 30;
        $incluirPendientes = in_array((string) ($query['incluir_pendientes'] ?? ''), ['1', 'true'], true);
        $sinUsuario = in_array((string) ($query['sin_usuario'] ?? ''), ['1', 'true'], true);
        $excluirJubilados = in_array((string) ($query['excluir_jubilados'] ?? ''), ['1', 'true'], true);

        $this->jsonOk($this->catalogos->buscarEmpleadosActivosParaSelect($busqueda, $limite, $incluirPendientes, $sinUsuario, $excluirJubilados));
    }

    public function datatable(): void
    {
        $entrada = $this->entradaDataTable();

        try {
            $query = $this->empleadoDataTableService->crearConsultaBase([
                'persona:persona_id,primer_nombre,segundo_nombre,primer_apellido,segundo_apellido,nacionalidad,cedula,fecha_nacimiento',
                'persona.detallesDiscapacidad:dt_discapacidad_id,persona_id,grado_discapacidad_id,dirigido,numero_carnet,entidad_emisora,descripcion,fecha_emision_carnet,fecha_vencimiento_carnet',
                'persona.detallesDiscapacidad.gradoDiscapacidad:gradodisca_id,nombre_gradodis',
                'persona.telefonos:telefono_id,persona_id,numero_telefono,emergencia',
                'persona.documentos' => static function ($consultaDocumentos): void {
                    $consultaDocumentos->select(['documentos_id', 'persona_id', 'tipo_documento_id', 'nombre_original', 'estatus_documento'])
                        ->where('tipo_documento_id', 10)
                        ->where('estatus_documento', 'Vigente')
                        ->orderByDesc('documentos_id');
                },
                'cargo:cargo_id,cargo',
                'departamento:departamento_id,departamento',
                'dependencia:dependencia_id,dependencia',
                'estatus:estatus_id,estatus',
                'nivelAcademico:nivel_academico_id,nivel_academico',
                'carrera:carrera_id,carrera',
            ], true);

            $columnasOrdenables = $this->empleadoDataTableService->columnasOrdenablesBase();
            $columnasBuscables = $this->empleadoDataTableService->columnasBuscablesBase();

            $resultado = DataTableEloquent::procesar(
                query: $query,
                entrada: $entrada,
                columnasOrdenables: $columnasOrdenables,
                columnasBuscables: $columnasBuscables,
                transformar: static function (EmpleadosModel $empleado): array {
                    $persona = $empleado->persona;
                    $detalleDisc = $persona instanceof PersonasModel
                        ? $persona->detallesDiscapacidad->sortByDesc('dt_discapacidad_id')->first()
                        : null;
                    $docDiscVigente = $persona instanceof PersonasModel
                        ? $persona->documentos
                            ->filter(static fn (DocumentosModel $documento): bool => (int) $documento->tipo_documento_id === 10 && strcasecmp((string) $documento->estatus_documento, 'Vigente') === 0)
                            ->sortByDesc('documentos_id')
                            ->first()
                        : null;

                    $discapacidad = null;
                    if ($detalleDisc instanceof DetalleDiscapacidadModel) {
                        $gradoNombre = (string) ($detalleDisc->gradoDiscapacidad?->nombre_gradodis ?? '');
                        $tipoNombre = trim((string) ($detalleDisc->dirigido ?? ''));
                        $etiqueta = $tipoNombre !== '' && $gradoNombre !== ''
                            ? $tipoNombre . ' (' . $gradoNombre . ')'
                            : ($tipoNombre !== '' ? $tipoNombre : ($gradoNombre !== '' ? $gradoNombre : 'Con discapacidad'));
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
                            'etiqueta' => $etiqueta,
                            'documento' => $docDiscVigente instanceof DocumentosModel
                                ? [
                                    'documentos_id' => (int) $docDiscVigente->documentos_id,
                                    'nombre_original' => (string) $docDiscVigente->nombre_original,
                                    'url_descarga' => '/documentos/' . (int) $docDiscVigente->documentos_id,
                                ]
                                : null,
                        ];
                    }

                    $telefonosLista = [];
                    if ($persona instanceof PersonasModel) {
                        foreach ($persona->telefonos as $tel) {
                            $telefonosLista[] = [
                                'telefono_id' => (int) $tel->telefono_id,
                                'numero_telefono' => (string) $tel->numero_telefono,
                                'emergencia' => (bool) ($tel->emergencia ?? false),
                            ];
                        }
                    }

                    $edadTexto = null;
                    if ($persona instanceof PersonasModel && $persona->fecha_nacimiento !== null) {
                        $textoSql = trim((string) ($empleado->getAttribute('edad_texto') ?? ''));
                        $edadTexto = $textoSql !== '' ? $textoSql : null;
                    }

                    return [
                        'empleado_id' => (int) $empleado->empleado_id,
                        'persona_id' => (int) $empleado->persona_id,
                        'codigo_empleado' => (string) ($empleado->codigo_empleado ?? ''),
                        'nacionalidad' => $persona instanceof PersonasModel ? strtoupper((string) $persona->nacionalidad) : '',
                        'cedula_numero' => $persona instanceof PersonasModel ? (int) $persona->cedula : null,
                        'cedula' => $persona instanceof PersonasModel
                            ? strtoupper((string) $persona->nacionalidad) . '-' . (string) $persona->cedula
                            : '',
                        'foto_url' => $persona instanceof PersonasModel
                            ? ExploradorArchivosService::resolverFotoPorCedula((int) $persona->cedula)
                            : null,
                        'nombre_completo' => CatalogosService::nombreCompletoPersona($persona),
                        'edad_texto' => $edadTexto,
                        'cargo' => (string) ($empleado->cargo?->cargo ?? ''),
                        'departamento' => (string) ($empleado->departamento?->departamento ?? ''),
                        'dependencia' => (string) ($empleado->dependencia?->dependencia ?? ''),
                        'estatus' => (string) ($empleado->estatus?->estatus ?? ''),
                        'estatus_id' => (int) $empleado->estatus_id,
                        'estatus_actual' => (int) $empleado->estatus_actual,
                        'activo' => (int) $empleado->estatus_actual === 1,
                        'pendiente' => (int) $empleado->estatus_actual === 2,
                        'discapacidad' => $discapacidad,
                        'telefonos' => $telefonosLista,
                        'nivel_academico' => (string) ($empleado->nivelAcademico?->nivel_academico ?? ''),
                        'carrera' => (string) ($empleado->carrera?->carrera ?? ''),
                        'correo' => (string) ($empleado->correo ?? ''),
                        'total_familiares' => (int) ($empleado->getAttribute('familiares_count') ?? 0),
                    ];
                },
                aplicarFiltros: static function (Builder $consulta, array $filtros): void {
                    if (isset($filtros['cargo_id']) && is_numeric($filtros['cargo_id'])) {
                        $consulta->where('cargo_id', (int) $filtros['cargo_id']);
                    }
                    if (isset($filtros['estatus_id']) && is_numeric($filtros['estatus_id'])) {
                        $consulta->where('estatus_id', (int) $filtros['estatus_id']);
                    }
                    if (isset($filtros['estatus_actual']) && is_numeric($filtros['estatus_actual'])) {
                        $consulta->where('estatus_actual', (int) $filtros['estatus_actual']);
                    }
                    if (isset($filtros['dependencia_id']) && is_numeric($filtros['dependencia_id'])) {
                        $consulta->where('dependencia_id', (int) $filtros['dependencia_id']);
                    }
                    if (isset($filtros['departamento_id']) && is_numeric($filtros['departamento_id'])) {
                        $consulta->where('departamento_id', (int) $filtros['departamento_id']);
                    }
                    if (isset($filtros['nivel_academico_id']) && is_numeric($filtros['nivel_academico_id'])) {
                        $consulta->where('nivel_academico_id', (int) $filtros['nivel_academico_id']);
                    }
                    if (isset($filtros['carrera_id']) && is_numeric($filtros['carrera_id'])) {
                        $consulta->where('carrera_id', (int) $filtros['carrera_id']);
                    }
                },
                ordenPorDefecto: ['empleado_id', 'desc'],
            );

            if ((int) ($resultado['draw'] ?? 1) === 1 || !empty($entrada['incluir_resumen'])) {
                $activosResumen = EmpleadosModel::query()->where('estatus_actual', 1)->count();
                $resultado['resumen'] = [
                    'total' => $resultado['recordsTotal'],
                    'activos' => $activosResumen,
                    'inactivos' => max(0, $resultado['recordsTotal'] - $activosResumen),
                ];
            }

            $this->app->json($resultado, 200);
        } catch (Throwable) {
            $this->app->json(
                DataTableEloquent::error($entrada, 'Error interno al consultar el listado de trabajadores.'),
                500
            );
        }
    }

    public function show(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        $empleado = EmpleadosModel::query()
            ->with([
                'persona.estadoCivil',
                'persona.telefonos',
                'persona.documentos.tipoDocumento',
                'direccion.parroquia.municipio.estado',
                'dependencia',
                'departamento',
                'cargo',
                'estatus',
                'nivelAcademico',
                'carrera',
            ])
            ->withCount('familiares')
            ->find($empleadoId);

        if (!$empleado instanceof EmpleadosModel || !$empleado->persona instanceof PersonasModel) {
            $this->jsonError('Trabajador no encontrado.', 404);
            return;
        }

        $persona = $empleado->persona;
        $telPrincipal = $persona->telefonos->firstWhere('emergencia', false);
        $telEmergencia = $persona->telefonos->firstWhere('emergencia', true);

        $this->jsonOk([
            'empleado_id' => (int) $empleado->empleado_id,
            'persona_id' => (int) $empleado->persona_id,
            'codigo_empleado' => $empleado->codigo_empleado,
            'nombre_completo' => CatalogosService::nombreCompletoPersona($persona),
            'correo' => $empleado->correo,
            'estatus_actual' => (int) $empleado->estatus_actual,
            'dependencia_id' => (int) $empleado->dependencia_id,
            'dependencia' => (string) ($empleado->dependencia?->dependencia ?? ''),
            'departamento_id' => (int) $empleado->departamento_id,
            'departamento' => (string) ($empleado->departamento?->departamento ?? ''),
            'cargo_id' => (int) $empleado->cargo_id,
            'cargo' => (string) ($empleado->cargo?->cargo ?? ''),
            'estatus_id' => (int) $empleado->estatus_id,
            'estatus' => (string) ($empleado->estatus?->estatus ?? ''),
            'nivel_academico_id' => (int) $empleado->nivel_academico_id,
            'nivel_academico' => (string) ($empleado->nivelAcademico?->nivel_academico ?? ''),
            'carrera_id' => $empleado->carrera_id !== null ? (int) $empleado->carrera_id : null,
            'carrera' => (string) ($empleado->carrera?->carrera ?? ''),
            'total_familiares' => (int) ($empleado->getAttribute('familiares_count') ?? 0),
            'persona' => [
                'primer_nombre' => $persona->primer_nombre,
                'segundo_nombre' => $persona->segundo_nombre,
                'primer_apellido' => $persona->primer_apellido,
                'segundo_apellido' => $persona->segundo_apellido,
                'nacionalidad' => $persona->nacionalidad,
                'cedula' => (int) $persona->cedula,
                'genero' => $persona->genero,
                'fecha_nacimiento' => $persona->fecha_nacimiento?->format('Y-m-d'),
                'estado_civil_id' => $persona->estado_civil_id !== null ? (int) $persona->estado_civil_id : null,
            ],
            'direccion' => $empleado->direccion ? [
                'parroquia_id' => (int) $empleado->direccion->parroquia_id,
                'vivienda' => $empleado->direccion->vivienda,
                'calle' => $empleado->direccion->calle,
                'nombre_urb' => $empleado->direccion->nombre_urb,
                'piso_edificio' => $empleado->direccion->piso_edificio,
                'numero_vivienda' => $empleado->direccion->numero_vivienda,
                'descripcion' => $empleado->direccion->descripcion,
            ] : null,
            'telefonos' => [
                'principal' => $telPrincipal?->numero_telefono,
                'emergencia' => $telEmergencia?->numero_telefono,
            ],
        ]);
    }

    public function familiares(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        $empleado = EmpleadosModel::query()
            ->with(['persona', 'cargo', 'departamento', 'familiares.persona', 'familiares.tipoParentesco'])
            ->find($empleadoId);

        if (!$empleado instanceof EmpleadosModel) {
            $this->jsonError('Trabajador no encontrado.', 404);
            return;
        }

        $this->responderFamiliaresEmpleado($empleado);
    }

    /**
     * [GET] Lista los familiares asociados a un trabajador buscando a partir de su `persona_id`.
     */
    public function familiaresPorPersona(string $personaId): void
    {
        $id = $this->idPositivo($personaId, 'persona');
        if ($id === null) {
            return;
        }

        $empleado = EmpleadosModel::query()
            ->with(['persona', 'cargo', 'departamento', 'familiares.persona', 'familiares.tipoParentesco'])
            ->where('persona_id', $id)
            ->first();

        if (!$empleado instanceof EmpleadosModel) {
            $this->jsonError('El trabajador seleccionado no existe.', 404);
            return;
        }

        $this->responderFamiliaresEmpleado($empleado);
    }

    /**
     * Serializa y responde la carga familiar de un empleado ya hidratado.
     */
    private function responderFamiliaresEmpleado(EmpleadosModel $empleado): void
    {
        $hoy = new DateTimeImmutable('today');
        $familiaresData = [];

        foreach ($empleado->familiares as $familiar) {
            $personaFam = $familiar->persona;
            $edad = null;
            $fechaNac = null;

            if ($personaFam instanceof PersonasModel && $personaFam->fecha_nacimiento !== null) {
                $fechaNac = $personaFam->fecha_nacimiento->format('Y-m-d');
                $edad = $personaFam->fecha_nacimiento->diff($hoy)->y;
            }

            $familiaresData[] = [
                'familia_id' => (int) $familiar->familia_id,
                'persona_id' => (int) $familiar->persona_id,
                'nacionalidad' => $personaFam instanceof PersonasModel ? (string) $personaFam->nacionalidad : '',
                'cedula_numero' => $personaFam instanceof PersonasModel ? (int) $personaFam->cedula : null,
                'cedula' => $personaFam instanceof PersonasModel
                    ? strtoupper((string) $personaFam->nacionalidad) . '-' . (string) $personaFam->cedula
                    : '',
                'nombre_completo' => CatalogosService::nombreCompletoPersona($personaFam),
                'parentesco_id' => (int) $familiar->parentesco_id,
                'parentesco' => (string) ($familiar->tipoParentesco?->parentesco ?? ''),
                'fecha_nacimiento' => $fechaNac,
                'edad' => $edad,
                'genero' => $personaFam instanceof PersonasModel && $personaFam->genero !== ''
                    ? (string) $personaFam->genero
                    : (string) ($familiar->genero ?? ''),
                'tomo' => (int) $familiar->tomo,
                'folio' => (int) $familiar->folio,
            ];
        }

        $personaTitular = $empleado->persona;

        $this->app->json([
            'ok' => true,
            'empleado' => [
                'empleado_id' => (int) $empleado->empleado_id,
                'persona_id' => (int) $empleado->persona_id,
                'codigo_empleado' => (string) ($empleado->codigo_empleado ?? ''),
                'cedula' => $personaTitular instanceof PersonasModel
                    ? strtoupper((string) $personaTitular->nacionalidad) . '-' . (string) $personaTitular->cedula
                    : '',
                'nombre_completo' => CatalogosService::nombreCompletoPersona($personaTitular),
                'cargo' => (string) ($empleado->cargo?->cargo ?? ''),
                'departamento' => (string) ($empleado->departamento?->departamento ?? ''),
            ],
            'total' => count($familiaresData),
            'data' => $familiaresData,
        ], 200);
    }

    public function destroy(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        $empleado = EmpleadosModel::query()->find($empleadoId);
        if (!$empleado instanceof EmpleadosModel) {
            $this->jsonError('Trabajador no encontrado.', 404);
            return;
        }

        $empleado->estatus_actual = 0;
        $empleado->save();

        $this->jsonOk(['empleado_id' => $empleadoId, 'estatus_actual' => 0], 'Trabajador desactivado correctamente.');
    }

    public function activar(?string $id = null): void
    {
        $input = new LimpiarInputs();

        if ($id === null) {
            $error = $input->validar(['empleado_id']);
            if ($error !== null) {
                $this->jsonError($error, 422);
                return;
            }
            if (!$input->validarNumericos('empleado_id')) {
                $this->jsonError('Identificador de empleado inválido.', 400);
                return;
            }
            $id = (string) $input->get('empleado_id');
        }

        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        $empleado = EmpleadosModel::query()->find($empleadoId);
        if (!$empleado instanceof EmpleadosModel) {
            $this->jsonError('Trabajador no encontrado.', 404);
            return;
        }

        $empleado->estatus_actual = 1;
        $empleado->save();

        $this->jsonOk(['empleado_id' => $empleadoId, 'estatus_actual' => 1], 'Trabajador activado correctamente.');
    }

    public function asignarDiscapacidad(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        $empleado = EmpleadosModel::query()->with('persona:persona_id')->find($empleadoId);
        if (!$empleado instanceof EmpleadosModel || !$empleado->persona instanceof PersonasModel) {
            $this->jsonError('Trabajador no encontrado.', 404);
            return;
        }

        try {
            $resultado = $this->discapacidadService->asignarConDocumento(
                personaId: (int) $empleado->persona_id,
                empleadoId: $empleadoId,
                familiaId: null,
                input: new LimpiarInputs(),
                archivoSubido: $this->archivoSubido('archivo'),
                rolPorDefecto: 'Trabajador',
            );

            $mensaje = $resultado['creado']
                ? 'Discapacidad asignada correctamente al trabajador.'
                : 'Discapacidad actualizada correctamente para el trabajador.';

            $this->jsonOk([
                'dt_discapacidad_id' => $resultado['dt_discapacidad_id'],
                'persona_id' => $resultado['persona_id'],
                'documento_id' => $resultado['documento_id'],
            ], $mensaje, $resultado['creado'] ? 201 : 200);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo registrar la discapacidad del trabajador.', 500);
        }
    }
}

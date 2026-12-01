<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Catalogos\CargoModel;
use App\Model\Catalogos\DepartamentosModel;
use App\Model\Catalogos\DependenciasModel;
use App\Model\Catalogos\EstatusModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\PersonasModel;
use App\Services\CatalogosService;
use App\Services\DataTableEloquent;
use App\Services\ExploradorArchivosService;
use App\Services\UtilidadesService;
use App\Utils\Config;
use flight\Engine;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

/**
 * Controlador de la vista Ficha Técnica del personal (consulta general y datos preparados para PDF).
 */
class FichaTecnicaController extends BaseController
{
    private UtilidadesService $utilidades;

    public function __construct(
        Engine $app,
        Config $config,
        private ExploradorArchivosService $exploradorArchivos,
        ?UtilidadesService $utilidades = null,
    ) {
        parent::__construct($app, $config);
        $this->utilidades = $utilidades ?? new UtilidadesService();
    }

    /**
     * [GET] Renderiza la vista `ficha_tecnica` con el conteo total general de empleados.
     */
    public function render(): void
    {
        $totalEmpleados = EmpleadosModel::query()->count();

        $this->renderVista('ficha_tecnica', [
            'total_empleados' => $totalEmpleados,
        ]);
    }

    /**
     * [GET/POST] Procesa el DataTable Server-Side de todos los empleados registrados (sin filtrar estatus).
     */
    public function datatable(): void
    {
        $entrada = $this->entradaDataTable();

        try {
            $query = EmpleadosModel::query()
                ->select('empleados.*')
                ->addSelect([
                    'edad_texto' => PersonasModel::selectRaw(
                        $this->utilidades->expresionSql('personas.fecha_nacimiento')
                    )
                        ->whereColumn('personas.persona_id', 'empleados.persona_id')
                        ->limit(1),
                ])
                ->with([
                    'persona',
                    'dependencia',
                    'departamento',
                    'cargo',
                    'estatus',
                ]);

            $ordenarPorEdad = static fn (Builder $q, string $dir): Builder => $q->orderBy(
                PersonasModel::select('fecha_nacimiento')->whereColumn('personas.persona_id', 'empleados.persona_id')->limit(1),
                $dir === 'asc' ? 'desc' : 'asc'
            );

            $columnasOrdenables = [
                'nombre_completo' => static fn (Builder $q, string $dir): Builder => $q
                    ->orderBy(PersonasModel::select('primer_apellido')->whereColumn('personas.persona_id', 'empleados.persona_id')->limit(1), $dir)
                    ->orderBy(PersonasModel::select('primer_nombre')->whereColumn('personas.persona_id', 'empleados.persona_id')->limit(1), $dir),
                'dependencia' => static fn (Builder $q, string $dir): Builder => $q->orderBy(
                    DependenciasModel::select('dependencia')->whereColumn('dependencias.dependencia_id', 'empleados.dependencia_id')->limit(1),
                    $dir
                ),
                'departamento' => static fn (Builder $q, string $dir): Builder => $q->orderBy(
                    DepartamentosModel::select('departamento')->whereColumn('departamentos.departamento_id', 'empleados.departamento_id')->limit(1),
                    $dir
                ),
                'cargo' => static fn (Builder $q, string $dir): Builder => $q->orderBy(
                    CargoModel::select('cargo')->whereColumn('cargo.cargo_id', 'empleados.cargo_id')->limit(1),
                    $dir
                ),
                'estatus' => static fn (Builder $q, string $dir): Builder => $q->orderBy(
                    EstatusModel::select('estatus')->whereColumn('estatus.estatus_id', 'empleados.estatus_id')->limit(1),
                    $dir
                ),
                'edad_texto' => $ordenarPorEdad,
                'correo' => 'correo',
            ];

            $columnasBuscables = [
                'correo',
                'persona.primer_nombre',
                'persona.segundo_nombre',
                'persona.primer_apellido',
                'persona.segundo_apellido',
                'persona.cedula:int',
                'dependencia.dependencia',
                'departamento.departamento',
                'cargo.cargo',
                'estatus.estatus',
            ];

            $explorador = $this->exploradorArchivos;

            $resultado = DataTableEloquent::procesar(
                query: $query,
                entrada: $entrada,
                columnasOrdenables: $columnasOrdenables,
                columnasBuscables: $columnasBuscables,
                transformar: static function (EmpleadosModel $empleado) use ($explorador): array {
                    $persona = $empleado->persona;
                    $cedulaNum = $persona instanceof PersonasModel ? (int) $persona->cedula : 0;
                    $cedula = $persona instanceof PersonasModel
                        ? strtoupper((string) $persona->nacionalidad) . '-' . (string) $cedulaNum
                        : '';

                    $edadTexto = trim((string) ($empleado->getAttribute('edad_texto') ?? ''));

                    return [
                        'empleado_id' => (int) $empleado->empleado_id,
                        'cedula' => $cedula,
                        'cedula_numero' => $cedulaNum,
                        'foto_url' => $explorador->resolverFotoUrl($cedulaNum),
                        'nombre_completo' => CatalogosService::nombreCompletoPersona($persona),
                        'dependencia' => (string) ($empleado->dependencia?->dependencia ?? 'Sin asignar'),
                        'departamento' => (string) ($empleado->departamento?->departamento ?? 'Sin asignar'),
                        'cargo' => (string) ($empleado->cargo?->cargo ?? 'Sin asignar'),
                        'estatus' => (string) ($empleado->estatus?->estatus ?? 'Sin definir'),
                        'estatus_actual' => (int) $empleado->estatus_actual,
                        'edad_texto' => $edadTexto !== '' ? $edadTexto : '—',
                        'correo' => trim((string) ($empleado->correo ?? '')),
                    ];
                },
                ordenPorDefecto: ['empleado_id', 'desc'],
            );

            $this->app->json($resultado, 200);
        } catch (Throwable) {
            $this->app->json(
                DataTableEloquent::error($entrada, 'No se pudo consultar el listado de fichas técnicas.'),
                500
            );
        }
    }

    /**
     * [GET] Devuelve el JSON completo de `public.fn_obtener_ficha_tecnica_empleado`
     * preparado para conectar la generación del PDF en el futuro.
     */
    public function obtenerDatosFicha(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        try {
            $row = DB::connection()->selectOne(
                'SELECT public.fn_obtener_ficha_tecnica_empleado(?) AS ficha',
                [$empleadoId]
            );

            $raw = $row->ficha ?? '{}';
            $datos = is_string($raw) ? (json_decode($raw, true) ?: []) : (array) $raw;

            if (isset($datos['error'])) {
                $this->jsonError((string) $datos['error'], 404);
                return;
            }

            $this->jsonOk($datos);
        } catch (Throwable) {
            $this->jsonError('No se pudo consultar la ficha técnica del empleado.', 500);
        }
    }
}

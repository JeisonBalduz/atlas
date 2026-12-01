<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\PersonasModel;
use App\Services\CatalogosService;
use App\Services\DataTableEloquent;
use App\Services\EmpleadoDataTableService;
use App\Services\EmpleadosService;
use App\Services\ExploradorArchivosService;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador de la vista Ficha Técnica del personal (consulta general y datos preparados para PDF).
 */
final class FichaTecnicaController extends BaseController
{
    private EmpleadoDataTableService $empleadoDataTableService;
    private EmpleadosService $empleadosService;

    public function __construct(
        Engine $app,
        Config $config,
        private ExploradorArchivosService $exploradorArchivos,
        ?EmpleadoDataTableService $empleadoDataTableService = null,
        ?EmpleadosService $empleadosService = null,
    ) {
        parent::__construct($app, $config);
        $this->empleadoDataTableService = $empleadoDataTableService ?? new EmpleadoDataTableService();
        $this->empleadosService = $empleadosService ?? new EmpleadosService();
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
            $query = $this->empleadoDataTableService->crearConsultaBase([
                'persona:persona_id,primer_nombre,segundo_nombre,primer_apellido,segundo_apellido,nacionalidad,cedula,fecha_nacimiento',
                'dependencia:dependencia_id,dependencia',
                'departamento:departamento_id,departamento',
                'cargo:cargo_id,cargo',
                'estatus:estatus_id,estatus',
                'nivelAcademico:nivel_academico_id,nivel_academico',
                'carrera:carrera_id,carrera',
            ]);

            $columnasOrdenables = $this->empleadoDataTableService->columnasOrdenablesBase();
            $columnasBuscables = $this->empleadoDataTableService->columnasBuscablesBase();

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
                        'nivel_academico' => (string) ($empleado->nivelAcademico?->nivel_academico ?? 'Sin registrar'),
                        'carrera' => (string) ($empleado->carrera?->carrera ?? 'Sin registrar'),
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
            $datos = $this->empleadosService->obtenerFichaTecnica($empleadoId);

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

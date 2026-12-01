<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Catalogos\CargoModel;
use App\Model\Catalogos\CarreraModel;
use App\Model\Catalogos\DepartamentosModel;
use App\Model\Catalogos\DependenciasModel;
use App\Model\Catalogos\EstatusModel;
use App\Model\Catalogos\NivelAcademicosModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\PersonasModel;
use Illuminate\Database\Eloquent\Builder;

/**
 * Centraliza la consulta base, subconsultas de ordenamiento y columnas buscables
 * compartidas por los DataTables server-side de empleados y ficha técnica.
 */
final class EmpleadoDataTableService
{
    private UtilidadesService $utilidades;

    public function __construct(?UtilidadesService $utilidades = null)
    {
        $this->utilidades = $utilidades ?? new UtilidadesService();
    }

    /**
     * Construye la consulta Eloquent base sobre `empleados` con edad calculada en SQL
     * y carga ansiosa configurable de relaciones.
     *
     * @param array<int|string, mixed> $relaciones
     * @return Builder<EmpleadosModel>
     */
    public function crearConsultaBase(array $relaciones = [], bool $contarFamiliares = false): Builder
    {
        $consulta = EmpleadosModel::query()
            ->select([
                'empleados.empleado_id',
                'empleados.persona_id',
                'empleados.codigo_empleado',
                'empleados.cargo_id',
                'empleados.departamento_id',
                'empleados.dependencia_id',
                'empleados.estatus_id',
                'empleados.estatus_actual',
                'empleados.nivel_academico_id',
                'empleados.carrera_id',
                'empleados.correo',
            ])
            ->addSelect([
                'edad_texto' => PersonasModel::selectRaw(
                    $this->utilidades->expresionSql('personas.fecha_nacimiento')
                )
                    ->whereColumn('personas.persona_id', 'empleados.persona_id')
                    ->limit(1),
            ]);

        if ($relaciones !== []) {
            $consulta->with($relaciones);
        }

        if ($contarFamiliares) {
            $consulta->withCount('familiares');
        }

        return $consulta;
    }

    /**
     * Devuelve el mapa estándar de columnas ordenables para DataTable de empleados.
     *
     * @return array<string, string|callable(Builder<EmpleadosModel>, string): Builder<EmpleadosModel>>
     */
    public function columnasOrdenablesBase(): array
    {
        $ordenarPorEdad = static fn (Builder $consulta, string $direccion): Builder => $consulta->orderBy(
            PersonasModel::select('fecha_nacimiento')
                ->whereColumn('personas.persona_id', 'empleados.persona_id')
                ->limit(1),
            $direccion === 'asc' ? 'desc' : 'asc'
        );

        return [
            'codigo_empleado' => 'codigo_empleado',
            'correo' => 'correo',
            'cedula' => static fn (Builder $consulta, string $direccion): Builder => $consulta->orderBy(
                PersonasModel::select('cedula')
                    ->whereColumn('personas.persona_id', 'empleados.persona_id')
                    ->limit(1),
                $direccion
            ),
            'nombre_completo' => static fn (Builder $consulta, string $direccion): Builder => $consulta
                ->orderBy(
                    PersonasModel::select('primer_apellido')
                        ->whereColumn('personas.persona_id', 'empleados.persona_id')
                        ->limit(1),
                    $direccion
                )
                ->orderBy(
                    PersonasModel::select('primer_nombre')
                        ->whereColumn('personas.persona_id', 'empleados.persona_id')
                        ->limit(1),
                    $direccion
                ),
            'edad' => $ordenarPorEdad,
            'edad_texto' => $ordenarPorEdad,
            'cargo' => static fn (Builder $consulta, string $direccion): Builder => $consulta->orderBy(
                CargoModel::select('cargo')
                    ->whereColumn('cargo.cargo_id', 'empleados.cargo_id')
                    ->limit(1),
                $direccion
            ),
            'departamento' => static fn (Builder $consulta, string $direccion): Builder => $consulta->orderBy(
                DepartamentosModel::select('departamento')
                    ->whereColumn('departamentos.departamento_id', 'empleados.departamento_id')
                    ->limit(1),
                $direccion
            ),
            'dependencia' => static fn (Builder $consulta, string $direccion): Builder => $consulta->orderBy(
                DependenciasModel::select('dependencia')
                    ->whereColumn('dependencias.dependencia_id', 'empleados.dependencia_id')
                    ->limit(1),
                $direccion
            ),
            'nivel_academico' => static fn (Builder $consulta, string $direccion): Builder => $consulta->orderBy(
                NivelAcademicosModel::select('nivel_academico')
                    ->whereColumn('nivel_academicos.nivel_academico_id', 'empleados.nivel_academico_id')
                    ->limit(1),
                $direccion
            ),
            'carrera' => static fn (Builder $consulta, string $direccion): Builder => $consulta->orderBy(
                CarreraModel::select('carrera')
                    ->whereColumn('carrera.carrera_id', 'empleados.carrera_id')
                    ->limit(1),
                $direccion
            ),
            'estatus' => static fn (Builder $consulta, string $direccion): Builder => $consulta->orderBy(
                EstatusModel::select('estatus')
                    ->whereColumn('estatus.estatus_id', 'empleados.estatus_id')
                    ->limit(1),
                $direccion
            ),
            'estatus_actual' => static fn (Builder $consulta, string $direccion): Builder => $consulta
                ->orderBy('estatus_actual', $direccion)
                ->orderBy(
                    EstatusModel::select('estatus')
                        ->whereColumn('estatus.estatus_id', 'empleados.estatus_id')
                        ->limit(1),
                    $direccion
                ),
        ];
    }

    /**
     * Devuelve la lista estándar de columnas buscables para DataTable de empleados.
     *
     * @return list<string>
     */
    public function columnasBuscablesBase(): array
    {
        return [
            'codigo_empleado',
            'correo',
            'persona.primer_nombre',
            'persona.segundo_nombre',
            'persona.primer_apellido',
            'persona.segundo_apellido',
            'persona.nacionalidad',
            'persona.cedula:int',
            'cargo.cargo',
            'departamento.departamento',
            'dependencia.dependencia',
            'dependencia.codigo',
            'estatus.estatus',
            'nivelAcademico.nivel_academico',
            'carrera.carrera',
        ];
    }
}

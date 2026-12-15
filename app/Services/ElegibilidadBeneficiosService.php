<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Beneficios\DetalleBeneficioModel;
use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as DB;
use InvalidArgumentException;

/**
 * Motor parametrizado de elegibilidad de beneficios socioeconómicos según la Convención Colectiva INCES.
 * Clasifica los 37 beneficios en `empleado`, `familiar` o `ambos` y evalúa titular + carga familiar sin N+1.
 */
final class ElegibilidadBeneficiosService
{
    /**
     * Matriz declarativa de elegibilidad por `tpbeneficio_id` (1..37) conforme a `reglas.md`.
     *
     * @var array<int, array<string, mixed>>
     */
    private const REGLAS_ELEGIBILIDAD = [
        // --- MIXTOS (Empleado + Familiar) ---
        // #19 Servicio Médico Primario Preventivo y Primeros Auxilios [ACTIVO]
        19 => [
            'ambito' => 'ambos',
            'clausula' => 'Cláusulas 39 y 60',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => true,
                'motivo_base' => 'Servicio Médico Primario y Traslado de Emergencia para personal activo, jubilado y pensionado.',
            ],
            'familiar' => [
                'parentescos' => ['conyuge', 'madre', 'padre', 'hijo', 'hija'],
                'parentescos_sin_limite_edad' => ['conyuge', 'madre', 'padre', 'hijo', 'hija'],
                'motivo_base' => 'Atención médica primaria preventiva y traslado de emergencia para el grupo familiar.',
            ],
        ],
        // #20 Ayudas Especiales para Tratamientos Correctivos (Lentes, Prótesis y Órtesis) [DESACTIVADO]
        20 => [
            'ambito' => 'ambos',
            'clausula' => 'Cláusula 40',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => true,
                'motivo_base' => 'Tratamientos correctivos (lentes, prótesis, odontología, botas) para personal activo, contratado, jubilado o pensionado.',
            ],
            'familiar' => [
                'parentescos' => ['conyuge', 'madre', 'padre', 'hijo', 'hija'],
                'parentescos_sin_limite_edad' => ['conyuge', 'madre', 'padre'],
                'edad_maxima' => 25,
                'exime_edad_discapacidad' => true,
                'motivo_base' => 'Cubre cónyuge y padres sin límite de edad, hijos/hijas ≤ 25 años o con discapacidad sin límite.',
            ],
        ],
        // #21 Plan de Asistencia Médica (HCM, Póliza de Vida, Accidentes y Servicios Funerarios) [ACTIVO]
        21 => [
            'ambito' => 'ambos',
            'clausula' => 'Cláusula 41',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => true,
                'motivo_base' => 'Titular cubierto por HCM, Vida, Accidentes y Servicios Funerarios sin límite de edad.',
            ],
            'familiar' => [
                'parentescos' => ['conyuge', 'madre', 'padre', 'hijo', 'hija'],
                'parentescos_sin_limite_edad' => ['conyuge', 'madre', 'padre'],
                'edad_maxima' => 27,
                'exime_edad_discapacidad' => true,
                'motivo_base' => 'HCM y Funerarios: cónyuge y padres sin límite, hijos/hijas ≤ 27 años o con discapacidad (CONAPDIS) sin límite.',
            ],
        ],
        // #32 Actividades de Fin de Año [ACTIVO]
        32 => [
            'ambito' => 'ambos',
            'clausula' => 'Cláusula 54',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => true,
                'motivo_base' => 'Actividades y Fiesta de Fin de Año para personal activo, contratado, maestro, jubilado y pensionado.',
            ],
            'familiar' => [
                'parentescos' => ['hijo', 'hija'],
                'edad_maxima' => 12,
                'motivo_base' => 'Actividad recreacional navideña infantil para hijos e hijas ≤ 12 años.',
            ],
        ],

        // --- EXCLUSIVOS DEL EMPLEADO ---
        // #1 Asignación de Uniformes y Dotación de Trabajo [ACTIVO]
        1 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 11',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'motivo_base' => 'Personal activo en nómina según cargo y área de labores.',
            ],
        ],
        // #2 Gastos de Movilización Local [DESACTIVADO]
        2 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 12',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'motivo_base' => 'Personal activo autorizado para movilización fuera de sede natural.',
            ],
        ],
        // #3 Viáticos y Asignaciones de Viaje [DESACTIVADO]
        3 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 13',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'motivo_base' => 'Personal activo en comisión de viaje institucional.',
            ],
        ],
        // #4 (Permisos Remunerados) eliminado de beneficios: se gestiona en su módulo propio de Ausencias/Permisos.
        // #5 Prima de Profesionalización [DESACTIVADO]
        5 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 24',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'jerarquia_academica_minima' => 4,
                'motivo_base' => 'Personal activo con nivel académico TSU, Universitario o Postgrado acreditado.',
            ],
        ],
        // #6 Prima por Antigüedad [DESACTIVADO]
        6 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 25',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'antiguedad_anios_minima' => 1,
                'motivo_base' => 'Personal activo con antigüedad ≥ 1 año de servicio.',
            ],
        ],
        // #7 Evaluación de Desempeño y Eficiencia [DESACTIVADO]
        7 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 26',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'motivo_base' => 'Personal activo sujeto a evaluación semestral de desempeño.',
            ],
        ],
        // #8 Bono de Producción y Recaudación [DESACTIVADO]
        8 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 27',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'motivo_base' => 'Personal activo en nómina para bono anual de producción y recaudación.',
            ],
        ],
        // #9 Compensación por Sustitución [DESACTIVADO]
        9 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 28',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'motivo_base' => 'Personal activo que cubra suplencia o sustitución de cargo.',
            ],
        ],
        // #10 Vacaciones Colectivas y Bono Vacacional [DESACTIVADO]
        10 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 29',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'motivo_base' => 'Personal activo en nómina con derecho a disfrute y bono vacacional.',
            ],
        ],
        // #11 Bonificación de Fin de Año [DESACTIVADO]
        11 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 30',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => true,
                'motivo_base' => 'Personal activo, jubilado o pensionado para bonificación de fin de año.',
            ],
        ],
        // #12 Prestaciones Sociales e Intereses [DESACTIVADO]
        12 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 31',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'motivo_base' => 'Personal activo bajo régimen de prestaciones sociales LOTTT.',
            ],
        ],
        // #13 Beneficio de Alimentación (Tickets / Carga Electrónica) y Complemento [DESACTIVADO]
        13 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 32',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'motivo_base' => 'Personal activo en nómina con beneficio mensual de alimentación.',
            ],
        ],
        // #14 Servicio de Comedores [ACTIVO]
        14 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 33',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => true,
                'motivo_base' => 'Acceso al servicio institucional de comedores para activos, jubilados y pensionados.',
            ],
        ],
        // #15 Aporte de Caja de Ahorros e Incentivo al Ahorro [DESACTIVADO]
        15 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusulas 34–35',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => true,
                'antiguedad_meses_minima' => 3,
                'motivo_base' => 'Caja de Ahorros (activos/jubilados/pensionados; incentivo anual requiere ≥ 3 meses de antigüedad).',
            ],
        ],
        // #16 Bonificación por Años de Servicio (Quinquenios) [DESACTIVADO]
        16 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 36',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'antiguedad_anios_minima' => 5,
                'motivo_base' => 'Personal activo con ≥ 5 años de servicio (quinquenio cumplido).',
            ],
        ],
        // #17 Ayuda para Mantenimiento de Vehículos y Motos [ACTIVO]
        17 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 37',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'motivo_base' => 'Personal activo con vehículo/moto asignado a labores.',
            ],
        ],
        // #18 Plan Socialista de Ayuda y Solidaridad en Vivienda y Hábitat [DESACTIVADO]
        18 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 38',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'motivo_base' => 'Personal activo elegible para Plan de Vivienda y Hábitat.',
            ],
        ],
        // #22 Juegos Deportivos y Eventos de Recreación [DESACTIVADO]
        22 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusulas 43–44',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => true,
                'motivo_base' => 'Juegos deportivos y eventos recreativos para activos, jubilados y pensionados.',
            ],
        ],
        // #23 Ayuda por Matrimonio o Unión Estable de Hecho [DESACTIVADO]
        23 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 45',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'requiere_estado_civil_union' => true,
                'motivo_base' => 'Titular activo con estado civil Casado o Unión Estable de Hecho.',
            ],
        ],
        // #33 Suministro de Leche por Exposición a Sustancias Nocivas [ACTIVO]
        33 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 59',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'requiere_area_riesgo' => true,
                'motivo_base' => 'Personal activo expuesto a sustancias nocivas, talleres o mantenimiento operativo.',
            ],
        ],
        // #34 Plan Integral de Formación, Autoformación y Mejoramiento Técnico-Profesional [ACTIVO]
        34 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 63',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'motivo_base' => 'Personal activo en plan de formación y mejoramiento técnico-profesional.',
            ],
        ],
        // #35 Contribución para Adquisición de Textos y Útiles Escolares del Trabajador [DESACTIVADO]
        35 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 67',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'motivo_base' => 'Personal activo cursando estudios en cualquier nivel (exige constancia y horario).',
            ],
        ],
        // #36 Beca o Contribución Social para Estudios de Pregrado y Postgrado [DESACTIVADO]
        36 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusula 68',
            'empleado' => [
                'requiere_activo' => true,
                'permite_jubilado' => false,
                'motivo_base' => 'Personal activo cursando estudios universitarios de pregrado o postgrado.',
            ],
        ],
        // #37 Bono Familiar, Medicinas y Plan de Esparcimiento para Jubilados y Pensionados [DESACTIVADO]
        37 => [
            'ambito' => 'empleado',
            'clausula' => 'Cláusulas 87–89',
            'empleado' => [
                'requiere_activo' => false,
                'permite_jubilado' => true,
                'solo_jubilado' => true,
                'motivo_base' => 'Exclusivo para personal con estatus Jubilado o Pensionado.',
            ],
        ],

        // --- EXCLUSIVOS DE FAMILIARES ---
        // #24 Ayuda por Nacimiento y Adopción [DESACTIVADO]
        24 => [
            'ambito' => 'familiar',
            'clausula' => 'Cláusula 46',
            'familiar' => [
                'parentescos' => ['hijo', 'hija'],
                'edad_minima' => 0,
                'edad_maxima' => 1,
                'motivo_base' => 'Hijo o hija recién nacido o recién adoptado (≤ 1 año de edad / registro reciente).',
            ],
        ],
        // #25 Centro de Educación Inicial y Preescolar / Subsidio de Matriz y Mensualidad [ACTIVO]
        25 => [
            'ambito' => 'familiar',
            'clausula' => 'Cláusula 47',
            'familiar' => [
                'parentescos' => ['hijo', 'hija'],
                'edad_minima' => 0,
                'edad_maxima' => 6,
                'motivo_base' => 'Hijo o hija ≤ 6 años en educación inicial o preescolar.',
            ],
        ],
        // #26 Prima por Hijos e Hijas [DESACTIVADO]
        26 => [
            'ambito' => 'familiar',
            'clausula' => 'Cláusula 48',
            'familiar' => [
                'parentescos' => ['hijo', 'hija'],
                'edad_minima' => 0,
                'edad_maxima' => 6,
                'motivo_base' => 'Hijo o hija ≤ 6 años registrado en carga familiar.',
            ],
        ],
        // #27 Ayuda a Hijos e Hijas con Discapacidad o Diversidad Funcional [DESACTIVADO]
        27 => [
            'ambito' => 'familiar',
            'clausula' => 'Cláusula 49',
            'familiar' => [
                'parentescos' => ['hijo', 'hija', 'hermano'],
                'parentescos_sin_limite_edad' => ['hijo', 'hija', 'hermano'],
                'requiere_discapacidad' => true,
                'motivo_base' => 'Hijo/hija (o hermano dependiente) con discapacidad certificada CONAPDIS, sin límite de edad.',
            ],
        ],
        // #28 Ayuda para Útiles Escolares [DESACTIVADO]
        28 => [
            'ambito' => 'familiar',
            'clausula' => 'Cláusula 50',
            'familiar' => [
                'parentescos' => ['hijo', 'hija'],
                'edad_minima' => 3,
                'edad_maxima' => 25,
                'exime_edad_discapacidad' => false,
                'diferencia_tramo_escolar' => true,
                'motivo_base' => 'Hijo o hija estudiante ≤ 25 años (tramo Primaria/Liceo ≤ 17 o Universitario 18–25).',
            ],
        ],
        // #29 Becas de Estudio para Hijos e Hijas [DESACTIVADO]
        29 => [
            'ambito' => 'familiar',
            'clausula' => 'Cláusula 51',
            'familiar' => [
                'parentescos' => ['hijo', 'hija'],
                'edad_minima' => 5,
                'edad_maxima' => 25,
                'exime_edad_discapacidad' => false,
                'diferencia_tramo_escolar' => true,
                'motivo_base' => 'Hijo o hija estudiante ≤ 25 años en Primaria, Media o Universitaria.',
            ],
        ],
        // #30 Ayuda para Juguetes y Día del Niño [DESACTIVADO]
        30 => [
            'ambito' => 'familiar',
            'clausula' => 'Cláusula 52',
            'familiar' => [
                'parentescos' => ['hijo', 'hija'],
                'edad_minima' => 0,
                'edad_maxima' => 12,
                'motivo_base' => 'Hijo o hija ≤ 12 años (Juguetes navideños y Día del Niño).',
            ],
        ],
        // #31 Plan Vacacional para Hijos e Hijas [ACTIVO]
        31 => [
            'ambito' => 'familiar',
            'clausula' => 'Cláusula 53',
            'familiar' => [
                'parentescos' => ['hijo', 'hija'],
                'edad_minima' => 3,
                'edad_maxima' => 15,
                'motivo_base' => 'Hijo o hija entre 3 y 15 años inclusive para Plan Vacacional.',
            ],
        ],
    ];

    /**
     * Devuelve los rangos de edad contractuales por `tpbeneficio_id` para los beneficios que aplican por edad.
     *
     * @return array<int, array{aplica_edad: bool, edad_minima: int, edad_maxima: int|null}>
     */
    public static function obtenerRangosEdadPorBeneficio(): array
    {
        $rangos = [];
        foreach (self::REGLAS_ELEGIBILIDAD as $beneficioId => $regla) {
            $familiar = $regla['familiar'] ?? null;
            if (!is_array($familiar)) {
                continue;
            }
            if (!isset($familiar['edad_minima']) && !isset($familiar['edad_maxima'])) {
                continue;
            }
            $rangos[(int) $beneficioId] = [
                'aplica_edad' => true,
                'edad_minima' => isset($familiar['edad_minima']) ? (int) $familiar['edad_minima'] : 0,
                'edad_maxima' => isset($familiar['edad_maxima']) ? (int) $familiar['edad_maxima'] : null,
            ];
        }

        return $rangos;
    }

    /**
     * Consulta integralmente los datos del empleado titular, sus beneficios ya asignados,
     * los beneficios elegibles (exclusivos y mixtos) y la evaluación completa de cada familiar.
     *
     * @return array<string, mixed>
     */
    public function consultarElegibilidadIntegral(int $empleadoId): array
    {
        if ($empleadoId <= 0) {
            throw new InvalidArgumentException('Identificador de trabajador inválido.', 422);
        }

        $datosEmpleado = $this->obtenerFichaEmpleadoParaElegibilidad($empleadoId);
        $familiaresCrudos = $this->obtenerFamiliaresParaElegibilidad($empleadoId);
        $catalogoBeneficios = $this->obtenerCatalogoBeneficios();

        $todasPersonasIds = [(int) $datosEmpleado['persona_id']];
        foreach ($familiaresCrudos as $familiarItem) {
            $personaFamId = (int) $familiarItem['persona_id'];
            if ($personaFamId > 0) {
                $todasPersonasIds[] = $personaFamId;
            }
        }

        $asignacionesPorPersona = $this->obtenerBeneficiosAsignadosPorPersonas(
            array_values(array_unique($todasPersonasIds))
        );

        $titularPersonaId = (int) $datosEmpleado['persona_id'];
        $asignadosTitular = $asignacionesPorPersona[$titularPersonaId] ?? [];
        $elegiblesTitular = $this->evaluarBeneficiosParaEmpleado(
            $datosEmpleado,
            $catalogoBeneficios,
            $asignadosTitular
        );

        $familiaresEvaluados = [];
        foreach ($familiaresCrudos as $familiarItem) {
            $personaFamId = (int) $familiarItem['persona_id'];
            $asignadosFam = $asignacionesPorPersona[$personaFamId] ?? [];
            $elegiblesFam = $this->evaluarBeneficiosParaFamiliar(
                $familiarItem,
                $datosEmpleado,
                $catalogoBeneficios,
                $asignadosFam
            );

            $familiaresEvaluados[] = [
                'familia_id' => $familiarItem['familia_id'],
                'persona_id' => $personaFamId,
                'nombre_completo' => $familiarItem['nombre_completo'],
                'cedula' => $familiarItem['cedula'],
                'parentesco' => $familiarItem['parentesco'],
                'edad' => $familiarItem['edad'],
                'edad_texto' => $familiarItem['edad'] !== null ? $familiarItem['edad'] . ' años' : 'Sin fecha',
                'tiene_discapacidad' => $familiarItem['tiene_discapacidad'],
                'discapacidad_detalle' => $familiarItem['discapacidad_detalle'],
                'asignados' => $asignadosFam,
                'elegibles' => $elegiblesFam,
            ];
        }

        return [
            'empleado' => $datosEmpleado,
            'titular' => [
                'asignados' => $asignadosTitular,
                'elegibles' => $elegiblesTitular,
            ],
            'familiares' => $familiaresEvaluados,
        ];
    }

    /**
     * Obtiene en una sola consulta los datos completos del trabajador necesarios para evaluar reglas INCES.
     *
     * @return array<string, mixed>
     */
    private function obtenerFichaEmpleadoParaElegibilidad(int $empleadoId): array
    {
        $fila = DB::table('empleados')
            ->join('personas', 'personas.persona_id', '=', 'empleados.persona_id')
            ->leftJoin('cargo', 'cargo.cargo_id', '=', 'empleados.cargo_id')
            ->leftJoin('estatus', 'estatus.estatus_id', '=', 'empleados.estatus_id')
            ->leftJoin('estado_civil', 'estado_civil.estado_civil_id', '=', 'personas.estado_civil_id')
            ->leftJoin('nivel_academicos', 'nivel_academicos.nivel_academico_id', '=', 'empleados.nivel_academico_id')
            ->leftJoin('carrera', 'carrera.carrera_id', '=', 'empleados.carrera_id')
            ->leftJoin('departamentos', 'departamentos.departamento_id', '=', 'empleados.departamento_id')
            ->leftJoin('dependencias', 'dependencias.dependencia_id', '=', 'empleados.dependencia_id')
            ->leftJoin(
                DB::raw('LATERAL (SELECT MIN(di.fecha_ingreso) AS fecha_ingreso FROM detalle_movimiento dm INNER JOIN detalle_ingreso di ON di.dtmovimiento_id = dm.dtmovimiento_id WHERE dm.empleado_id = empleados.empleado_id) AS ing_info'),
                DB::raw('1'),
                '=',
                DB::raw('1')
            )
            ->leftJoin(
                DB::raw('LATERAL (SELECT dd.dt_discapacidad_id, gd.nombre_gradodis FROM detalle_discapacidad dd LEFT JOIN grado_discapacidad gd ON gd.gradodisca_id = dd.grado_discapacidad_id WHERE dd.persona_id = personas.persona_id ORDER BY dd.dt_discapacidad_id DESC LIMIT 1) AS disc_info'),
                DB::raw('1'),
                '=',
                DB::raw('1')
            )
            ->where('empleados.empleado_id', $empleadoId)
            ->select([
                'empleados.empleado_id',
                'empleados.persona_id',
                'empleados.codigo_empleado',
                'empleados.estatus_id',
                'empleados.estatus_actual',
                'personas.nacionalidad',
                'personas.cedula',
                'personas.primer_nombre',
                'personas.segundo_nombre',
                'personas.primer_apellido',
                'personas.segundo_apellido',
                'personas.fecha_nacimiento',
                'personas.estado_civil_id',
                'cargo.cargo',
                'estatus.estatus',
                'estado_civil.estado_civil',
                'nivel_academicos.nivel_academico',
                'nivel_academicos.jerarquia',
                'carrera.carrera',
                'departamentos.departamento',
                'dependencias.dependencia',
                'ing_info.fecha_ingreso',
                'disc_info.dt_discapacidad_id',
                'disc_info.nombre_gradodis',
            ])
            ->first();

        if ($fila === null) {
            throw new InvalidArgumentException('Trabajador no encontrado en la base de datos.', 404);
        }

        $cedulaNum = (string) ($fila->cedula ?? '');
        $nombreCompleto = CatalogosService::formatearNombre(
            (string) ($fila->primer_nombre ?? ''),
            (string) ($fila->segundo_nombre ?? ''),
            (string) ($fila->primer_apellido ?? ''),
            (string) ($fila->segundo_apellido ?? '')
        );
        $fechaNacimiento = $fila->fecha_nacimiento !== null ? substr((string) $fila->fecha_nacimiento, 0, 10) : null;
        $fechaIngreso = $fila->fecha_ingreso !== null ? substr((string) $fila->fecha_ingreso, 0, 10) : null;
        $antiguedad = $this->calcularAntiguedad($fechaIngreso);
        $estatusNombre = (string) ($fila->estatus ?? 'Sin estatus');
        $estatusId = (int) ($fila->estatus_id ?? 0);
        $estatusActual = (int) ($fila->estatus_actual ?? 0);

        return [
            'empleado_id' => (int) $fila->empleado_id,
            'persona_id' => (int) $fila->persona_id,
            'codigo_empleado' => (string) ($fila->codigo_empleado ?? ''),
            'foto_url' => ExploradorArchivosService::resolverFotoPorCedula($cedulaNum),
            'nombre_completo' => $nombreCompleto,
            'cedula' => CatalogosService::formatearCedula($fila->nacionalidad ?? 'V', $cedulaNum),
            'cargo' => (string) ($fila->cargo ?? 'Sin cargo'),
            'estatus_id' => $estatusId,
            'estatus' => $estatusNombre,
            'estatus_actual' => $estatusActual,
            'estatus_actual_texto' => $this->etiquetaEstatusActual($estatusActual),
            'es_jubilado_pensionado' => $this->esEstatusJubiladoOPensionado($estatusNombre, $estatusId),
            'estado_civil_id' => (int) ($fila->estado_civil_id ?? 0),
            'estado_civil' => (string) ($fila->estado_civil ?? 'Sin definir'),
            'nivel_academico' => (string) ($fila->nivel_academico ?? 'Sin registrar'),
            'jerarquia_academica' => (int) ($fila->jerarquia ?? 0),
            'carrera' => (string) ($fila->carrera ?? ''),
            'departamento' => (string) ($fila->departamento ?? 'Sin asignar'),
            'dependencia' => (string) ($fila->dependencia ?? 'Sin asignar'),
            'edad' => $this->calcularEdadExacta($fechaNacimiento),
            'fecha_ingreso' => $fechaIngreso,
            'antiguedad_anios' => $antiguedad['anios'],
            'antiguedad_meses' => $antiguedad['meses'],
            'antiguedad_texto' => $antiguedad['texto'],
            'tiene_discapacidad' => !empty($fila->dt_discapacidad_id),
            'discapacidad_detalle' => (string) ($fila->nombre_gradodis ?? ''),
        ];
    }

    /**
     * Obtiene en una sola consulta la carga familiar del trabajador con su parentesco, edad y discapacidad.
     *
     * @return list<array<string, mixed>>
     */
    private function obtenerFamiliaresParaElegibilidad(int $empleadoId): array
    {
        $filas = DB::table('familiares')
            ->join('personas', 'personas.persona_id', '=', 'familiares.persona_id')
            ->leftJoin('tipo_parentesco', 'tipo_parentesco.parentesco_id', '=', 'familiares.parentesco_id')
            ->leftJoin(
                DB::raw('LATERAL (SELECT dd.dt_discapacidad_id, gd.nombre_gradodis FROM detalle_discapacidad dd LEFT JOIN grado_discapacidad gd ON gd.gradodisca_id = dd.grado_discapacidad_id WHERE dd.persona_id = personas.persona_id ORDER BY dd.dt_discapacidad_id DESC LIMIT 1) AS disc_info'),
                DB::raw('1'),
                '=',
                DB::raw('1')
            )
            ->where('familiares.empleado_id', $empleadoId)
            ->select([
                'familiares.familia_id',
                'familiares.persona_id',
                'familiares.parentesco_id',
                'personas.nacionalidad',
                'personas.cedula',
                'personas.primer_nombre',
                'personas.segundo_nombre',
                'personas.primer_apellido',
                'personas.segundo_apellido',
                'personas.fecha_nacimiento',
                'tipo_parentesco.parentesco',
                'disc_info.dt_discapacidad_id',
                'disc_info.nombre_gradodis',
            ])
            ->orderBy('personas.fecha_nacimiento', 'desc')
            ->orderBy('familiares.familia_id')
            ->get();

        $salida = [];
        foreach ($filas as $filaFamiliar) {
            $fechaNacimiento = $filaFamiliar->fecha_nacimiento !== null
                ? substr((string) $filaFamiliar->fecha_nacimiento, 0, 10)
                : null;
            $cedulaNum = (string) ($filaFamiliar->cedula ?? '');
            $parentescoTexto = (string) ($filaFamiliar->parentesco ?? 'Familiar');

            $salida[] = [
                'familia_id' => (int) $filaFamiliar->familia_id,
                'persona_id' => (int) $filaFamiliar->persona_id,
                'parentesco_id' => (int) ($filaFamiliar->parentesco_id ?? 0),
                'parentesco' => $parentescoTexto,
                'parentesco_clave' => $this->normalizarParentesco($parentescoTexto, (int) ($filaFamiliar->parentesco_id ?? 0)),
                'nombre_completo' => CatalogosService::formatearNombre(
                    (string) ($filaFamiliar->primer_nombre ?? ''),
                    (string) ($filaFamiliar->segundo_nombre ?? ''),
                    (string) ($filaFamiliar->primer_apellido ?? ''),
                    (string) ($filaFamiliar->segundo_apellido ?? '')
                ),
                'cedula' => $cedulaNum !== '' && $cedulaNum !== '0'
                    ? CatalogosService::formatearCedula($filaFamiliar->nacionalidad ?? 'V', $cedulaNum)
                    : 'Sin cédula',
                'edad' => $this->calcularEdadExacta($fechaNacimiento),
                'tiene_discapacidad' => !empty($filaFamiliar->dt_discapacidad_id),
                'discapacidad_detalle' => (string) ($filaFamiliar->nombre_gradodis ?? ''),
            ];
        }

        return $salida;
    }

    /**
     * Consulta los beneficios existentes en `tipo_beneficios` ordenados por identificador.
     *
     * @return array<int, string>
     */
    private function obtenerCatalogoBeneficios(): array
    {
        try {
            $filas = DB::table('tipo_beneficios')
                ->where('estatus', 1)
                ->orderBy('tpbeneficio_id')
                ->get(['tpbeneficio_id', 'tipo_beneficio']);
        } catch (\Throwable) {
            $filas = DB::table('tipo_beneficios')
                ->orderBy('tpbeneficio_id')
                ->get(['tpbeneficio_id', 'tipo_beneficio']);
        }

        $catalogo = [];
        foreach ($filas as $filaBeneficio) {
            $catalogo[(int) $filaBeneficio->tpbeneficio_id] = (string) $filaBeneficio->tipo_beneficio;
        }

        return $catalogo;
    }

    /**
     * Consulta en un único lote todos los beneficios asignados a titular y familiares para evitar N+1.
     *
     * @param list<int> $personasIds
     * @return array<int, list<array<string, mixed>>>
     */
    private function obtenerBeneficiosAsignadosPorPersonas(array $personasIds): array
    {
        if ($personasIds === []) {
            return [];
        }

        $filas = DB::table('detalle_beneficio')
            ->join('tipo_beneficios', 'tipo_beneficios.tpbeneficio_id', '=', 'detalle_beneficio.beneficio_id')
            ->whereIn('detalle_beneficio.persona_id', $personasIds)
            ->select([
                'detalle_beneficio.dtbeneficio_id',
                'detalle_beneficio.persona_id',
                'detalle_beneficio.beneficio_id',
                'detalle_beneficio.fecha_solicitud',
                'detalle_beneficio.fecha_aprobada',
                'detalle_beneficio.estatus',
                'tipo_beneficios.tipo_beneficio',
            ])
            ->orderByDesc('detalle_beneficio.fecha_solicitud')
            ->orderByDesc('detalle_beneficio.dtbeneficio_id')
            ->get();

        $agrupados = [];
        foreach ($filas as $filaAsignado) {
            $personaId = (int) $filaAsignado->persona_id;
            $beneficioId = (int) $filaAsignado->beneficio_id;
            $estatusCodigo = (int) ($filaAsignado->estatus ?? DetalleBeneficioModel::ESTATUS_PENDIENTE);
            $estatusTexto = DetalleBeneficioModel::etiquetaEstatus($estatusCodigo);

            $agrupados[$personaId][] = [
                'dtbeneficio_id' => (int) $filaAsignado->dtbeneficio_id,
                'beneficio_id' => $beneficioId,
                'tipo_beneficio' => (string) $filaAsignado->tipo_beneficio,
                'clausula' => (string) (self::REGLAS_ELEGIBILIDAD[$beneficioId]['clausula'] ?? 'Contrato Colectivo'),
                'fecha_solicitud' => $filaAsignado->fecha_solicitud ? substr((string) $filaAsignado->fecha_solicitud, 0, 10) : '',
                'fecha_aprobada' => $filaAsignado->fecha_aprobada ? substr((string) $filaAsignado->fecha_aprobada, 0, 10) : '',
                'estatus_codigo' => $estatusCodigo,
                'estatus' => $estatusTexto,
            ];
        }

        return $agrupados;
    }

    /**
     * Evalúa qué beneficios (exclusivos de empleado y mixtos) califica el trabajador titular.
     *
     * @param array<string, mixed> $datosEmpleado
     * @param array<int, string> $catalogoBeneficios
     * @param list<array<string, mixed>> $asignadosTitular
     * @return list<array<string, mixed>>
     */
    private function evaluarBeneficiosParaEmpleado(
        array $datosEmpleado,
        array $catalogoBeneficios,
        array $asignadosTitular
    ): array {
        $mapaAsignados = $this->indexarUltimoAsignadoPorBeneficio($asignadosTitular);
        $esActivo = (int) $datosEmpleado['estatus_actual'] === 1;
        $esJubilado = (bool) $datosEmpleado['es_jubilado_pensionado'];
        $elegibles = [];

        foreach ($catalogoBeneficios as $beneficioId => $nombreBeneficio) {
            $regla = self::REGLAS_ELEGIBILIDAD[$beneficioId] ?? null;
            if ($regla === null || !in_array($regla['ambito'], ['empleado', 'ambos'], true)) {
                continue;
            }

            $condicion = $regla['empleado'] ?? null;
            if (!is_array($condicion)) {
                continue;
            }

            $soloJubilado = !empty($condicion['solo_jubilado']);
            $permiteJubilado = !empty($condicion['permite_jubilado']);
            $requiereActivo = !empty($condicion['requiere_activo']);

            if ($soloJubilado && !$esJubilado) {
                continue;
            }

            if (!$soloJubilado) {
                $cumpleEstatus = ($requiereActivo && $esActivo) || ($permiteJubilado && $esJubilado);
                if (!$cumpleEstatus) {
                    continue;
                }
            }

            if (!empty($condicion['requiere_estado_civil_union']) && !$this->tieneEstadoCivilCasadoOUnion($datosEmpleado)) {
                continue;
            }

            $jerarquiaMinima = (int) ($condicion['jerarquia_academica_minima'] ?? 0);
            if ($jerarquiaMinima > 0 && (int) $datosEmpleado['jerarquia_academica'] < $jerarquiaMinima) {
                continue;
            }

            $aniosMinimos = (int) ($condicion['antiguedad_anios_minima'] ?? 0);
            if ($aniosMinimos > 0 && (int) $datosEmpleado['antiguedad_anios'] < $aniosMinimos) {
                continue;
            }

            $mesesMinimos = (int) ($condicion['antiguedad_meses_minima'] ?? 0);
            if ($mesesMinimos > 0 && !$esJubilado && (int) $datosEmpleado['antiguedad_meses'] < $mesesMinimos && $datosEmpleado['fecha_ingreso'] !== null) {
                continue;
            }

            if (!empty($condicion['requiere_area_riesgo']) && !$this->esAreaRiesgoOTaller(
                (string) $datosEmpleado['cargo'],
                (string) $datosEmpleado['departamento'],
                (string) $datosEmpleado['estatus']
            )) {
                continue;
            }

            $motivo = $this->construirMotivoEmpleado($beneficioId, $datosEmpleado, (string) ($condicion['motivo_base'] ?? ''));
            $asignacionPrev = $mapaAsignados[$beneficioId] ?? null;

            $elegibles[] = [
                'beneficio_id' => $beneficioId,
                'tipo_beneficio' => $nombreBeneficio,
                'clausula' => (string) $regla['clausula'],
                'ambito' => (string) $regla['ambito'],
                'motivo' => $motivo,
                'ya_asignado' => $asignacionPrev !== null,
                'estatus_asignacion' => $asignacionPrev['estatus'] ?? null,
            ];
        }

        return $elegibles;
    }

    /**
     * Evalúa qué beneficios (exclusivos de familiar y mixtos) califica un familiar registrado.
     *
     * @param array<string, mixed> $datosFamiliar
     * @param array<string, mixed> $datosEmpleado
     * @param array<int, string> $catalogoBeneficios
     * @param list<array<string, mixed>> $asignadosFamiliar
     * @return list<array<string, mixed>>
     */
    private function evaluarBeneficiosParaFamiliar(
        array $datosFamiliar,
        array $datosEmpleado,
        array $catalogoBeneficios,
        array $asignadosFamiliar
    ): array {
        $titularHabilitado = (int) $datosEmpleado['estatus_actual'] === 1 || (bool) $datosEmpleado['es_jubilado_pensionado'];
        if (!$titularHabilitado) {
            return [];
        }

        $mapaAsignados = $this->indexarUltimoAsignadoPorBeneficio($asignadosFamiliar);
        $parentescoClave = (string) ($datosFamiliar['parentesco_clave'] ?? '');
        $edad = $datosFamiliar['edad'];
        $tieneDiscapacidad = (bool) $datosFamiliar['tiene_discapacidad'];
        $elegibles = [];

        foreach ($catalogoBeneficios as $beneficioId => $nombreBeneficio) {
            $regla = self::REGLAS_ELEGIBILIDAD[$beneficioId] ?? null;
            if ($regla === null || !in_array($regla['ambito'], ['familiar', 'ambos'], true)) {
                continue;
            }

            $condicion = $regla['familiar'] ?? null;
            if (!is_array($condicion)) {
                continue;
            }

            $parentescosPermitidos = $condicion['parentescos'] ?? [];
            if (!in_array($parentescoClave, $parentescosPermitidos, true)) {
                continue;
            }

            if (!empty($condicion['requiere_discapacidad']) && !$tieneDiscapacidad) {
                continue;
            }

            $sinLimitePorParentesco = in_array($parentescoClave, $condicion['parentescos_sin_limite_edad'] ?? [], true);
            $exentoPorDiscapacidad = !empty($condicion['exime_edad_discapacidad']) && $tieneDiscapacidad;

            if (!$sinLimitePorParentesco && !$exentoPorDiscapacidad) {
                if ($edad === null) {
                    continue;
                }
                if (isset($condicion['edad_minima']) && $edad < (int) $condicion['edad_minima']) {
                    continue;
                }
                if (isset($condicion['edad_maxima']) && $edad > (int) $condicion['edad_maxima']) {
                    continue;
                }
            }

            $motivo = $this->construirMotivoFamiliar($datosFamiliar, $condicion, $sinLimitePorParentesco, $exentoPorDiscapacidad);
            $asignacionPrev = $mapaAsignados[$beneficioId] ?? null;

            $elegibles[] = [
                'beneficio_id' => $beneficioId,
                'tipo_beneficio' => $nombreBeneficio,
                'clausula' => (string) $regla['clausula'],
                'ambito' => (string) $regla['ambito'],
                'motivo' => $motivo,
                'ya_asignado' => $asignacionPrev !== null,
                'estatus_asignacion' => $asignacionPrev['estatus'] ?? null,
            ];
        }

        return $elegibles;
    }

    /**
     * Construye el texto explicativo breve de por qué el empleado califica a un beneficio.
     *
     * @param array<string, mixed> $datosEmpleado
     */
    private function construirMotivoEmpleado(int $beneficioId, array $datosEmpleado, string $motivoBase): string
    {
        if ($beneficioId === 5) {
            return sprintf('Titular activo con nivel %s.', (string) $datosEmpleado['nivel_academico']);
        }
        if ($beneficioId === 6 || $beneficioId === 16) {
            return sprintf('Titular activo con %s de antigüedad.', (string) $datosEmpleado['antiguedad_texto']);
        }
        if ($beneficioId === 23) {
            return sprintf('Titular activo con estado civil %s.', (string) $datosEmpleado['estado_civil']);
        }
        if ($beneficioId === 37) {
            return sprintf('Estatus %s habilitado para Cláusulas 87–89.', (string) $datosEmpleado['estatus']);
        }

        return $motivoBase;
    }

    /**
     * Construye el texto explicativo breve de por qué el familiar califica a un beneficio.
     *
     * @param array<string, mixed> $datosFamiliar
     * @param array<string, mixed> $condicion
     */
    private function construirMotivoFamiliar(
        array $datosFamiliar,
        array $condicion,
        bool $sinLimitePorParentesco,
        bool $exentoPorDiscapacidad
    ): string {
        $parentesco = (string) ($datosFamiliar['parentesco'] ?? 'Familiar');
        $edad = $datosFamiliar['edad'];

        if (!empty($condicion['requiere_discapacidad'])) {
            return sprintf('%s con discapacidad certificada (sin límite de edad).', $parentesco);
        }
        if ($exentoPorDiscapacidad) {
            return sprintf('%s con discapacidad certificada (exento de límite de edad).', $parentesco);
        }
        if ($sinLimitePorParentesco) {
            return sprintf('%s con cobertura sin límite de edad.', $parentesco);
        }
        if (!empty($condicion['diferencia_tramo_escolar']) && $edad !== null) {
            $tramo = $edad <= 17 ? 'Tramo Primaria/Media (≤ 17 años)' : 'Tramo Universitario (18–25 años)';
            return sprintf('%s de %d años · %s.', $parentesco, $edad, $tramo);
        }
        if ($edad !== null && isset($condicion['edad_minima'], $condicion['edad_maxima'])) {
            return sprintf('%s de %d años (rango %d a %d años).', $parentesco, $edad, (int) $condicion['edad_minima'], (int) $condicion['edad_maxima']);
        }
        if ($edad !== null && isset($condicion['edad_maxima'])) {
            return sprintf('%s de %d años (≤ %d años).', $parentesco, $edad, (int) $condicion['edad_maxima']);
        }

        return (string) ($condicion['motivo_base'] ?? 'Cumple requisitos contractuales.');
    }

    /**
     * Indexa la última asignación registrada por `beneficio_id` para cruzar rápidamente contra elegibles.
     *
     * @param list<array<string, mixed>> $asignados
     * @return array<int, array<string, mixed>>
     */
    private function indexarUltimoAsignadoPorBeneficio(array $asignados): array
    {
        $mapa = [];
        foreach ($asignados as $itemAsignado) {
            $beneficioId = (int) ($itemAsignado['beneficio_id'] ?? 0);
            if ($beneficioId > 0 && !isset($mapa[$beneficioId])) {
                $mapa[$beneficioId] = $itemAsignado;
            }
        }

        return $mapa;
    }

    /**
     * Calcula la edad exacta en años cumplidos desde una fecha ISO.
     */
    private function calcularEdadExacta(?string $fechaNacimiento): ?int
    {
        if ($fechaNacimiento === null || $fechaNacimiento === '') {
            return null;
        }
        $fechaObj = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaNacimiento);
        if (!$fechaObj instanceof DateTimeImmutable) {
            return null;
        }

        return max(0, $fechaObj->diff(new DateTimeImmutable('today'))->y);
    }

    /**
     * Calcula años y meses de antigüedad laboral a partir de la fecha de ingreso más antigua.
     *
     * @return array{anios: int, meses: int, texto: string}
     */
    private function calcularAntiguedad(?string $fechaIngreso): array
    {
        if ($fechaIngreso === null || $fechaIngreso === '') {
            return ['anios' => 0, 'meses' => 0, 'texto' => 'Sin fecha de ingreso'];
        }
        $ingresoObj = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaIngreso);
        $hoy = new DateTimeImmutable('today');
        if (!$ingresoObj instanceof DateTimeImmutable || $ingresoObj > $hoy) {
            return ['anios' => 0, 'meses' => 0, 'texto' => 'Sin antigüedad registrada'];
        }

        $diff = $ingresoObj->diff($hoy);
        $anios = (int) $diff->y;
        $mesesTotales = ($anios * 12) + (int) $diff->m;
        $texto = $anios > 0
            ? sprintf('%d año(s) y %d mes(es)', $anios, (int) $diff->m)
            : sprintf('%d mes(es)', $mesesTotales);

        return ['anios' => $anios, 'meses' => $mesesTotales, 'texto' => $texto];
    }

    /**
     * Determina si el estatus laboral del trabajador corresponde a Jubilado o Pensionado.
     */
    private function esEstatusJubiladoOPensionado(string $nombreEstatus, int $estatusId): bool
    {
        if ($estatusId === 6) {
            return true;
        }
        $normalizado = mb_strtolower($nombreEstatus, 'UTF-8');

        return str_contains($normalizado, 'jubilad') || str_contains($normalizado, 'pensionad');
    }

    /**
     * Verifica si el estado civil corresponde a Casado o Unión Estable de Hecho (Estado de derecho).
     *
     * @param array<string, mixed> $datosEmpleado
     */
    private function tieneEstadoCivilCasadoOUnion(array $datosEmpleado): bool
    {
        $estadoCivilId = (int) ($datosEmpleado['estado_civil_id'] ?? 0);
        if (in_array($estadoCivilId, [2, 5], true)) {
            return true;
        }
        $texto = mb_strtolower((string) ($datosEmpleado['estado_civil'] ?? ''), 'UTF-8');

        return str_contains($texto, 'casad') || str_contains($texto, 'derecho') || str_contains($texto, 'uni');
    }

    /**
     * Determina si el cargo o departamento del trabajador corresponde a áreas operativas/talleres (Cl. 59).
     */
    private function esAreaRiesgoOTaller(string $cargo, string $departamento, string $estatus): bool
    {
        $combinado = mb_strtolower("{$cargo} {$departamento} {$estatus}", 'UTF-8');
        $combinado = strtr($combinado, [
            'á' => 'a',
            'é' => 'e',
            'í' => 'i',
            'ó' => 'o',
            'ú' => 'u',
            'ü' => 'u',
        ]);
        $palabrasClave = [
            'taller', 'mantenimiento', 'obrero', 'cocina', 'imprenta', 'laboratorio',
            'electric', 'mecan', 'soldad', 'carpint', 'pintur', 'almacen', 'agro', 'riesgo',
        ];
        foreach ($palabrasClave as $clave) {
            if (str_contains($combinado, $clave)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Evalúa si una persona cumple los requisitos contractuales de un beneficio específico.
     * Retorna `null` si es elegible o el motivo legible del incumplimiento si no califica.
     */
    public function evaluarElegibilidadIndividual(
        int $personaId,
        int $beneficioId,
        bool $estricto = false,
        ?string $tipoPersonaFiltro = null
    ): ?string {
        $regla = self::REGLAS_ELEGIBILIDAD[$beneficioId] ?? null;
        if ($regla === null || $personaId <= 0) {
            return null;
        }

        $rolSolicitado = strtolower(trim((string) ($tipoPersonaFiltro ?? '')));

        if ($rolSolicitado === 'empleado') {
            $emp = DB::table('empleados')->where('persona_id', $personaId)->first();
            if ($emp === null) {
                return 'La persona seleccionada no figura como empleado titular.';
            }
            $datosEmp = $this->construirDatosBasicosEmpleado($emp);
            return $this->motivoRechazoEmpleado($beneficioId, $datosEmp, $regla);
        }

        if ($rolSolicitado === 'familiar') {
            $fam = DB::table('familiares')->where('persona_id', $personaId)->first();
            if ($fam === null) {
                return 'La persona seleccionada no figura como familiar registrado.';
            }
            $empTitular = DB::table('empleados')->where('empleado_id', (int) $fam->empleado_id)->first();
            if ($empTitular === null) {
                return 'El trabajador titular asociado al familiar no existe.';
            }
            $datosTitular = $this->construirDatosBasicosEmpleado($empTitular);
            $datosFam = $this->construirDatosBasicosFamiliar($fam);
            return $this->motivoRechazoFamiliar($datosFam, $datosTitular, $regla, $estricto);
        }

        $emp = DB::table('empleados')->where('persona_id', $personaId)->first();
        if ($emp !== null) {
            $datosEmp = $this->construirDatosBasicosEmpleado($emp);
            return $this->motivoRechazoEmpleado($beneficioId, $datosEmp, $regla);
        }

        $fam = DB::table('familiares')->where('persona_id', $personaId)->first();
        if ($fam !== null) {
            $empTitular = DB::table('empleados')->where('empleado_id', (int) $fam->empleado_id)->first();
            if ($empTitular === null) {
                return 'El trabajador titular asociado al familiar no existe.';
            }
            $datosTitular = $this->construirDatosBasicosEmpleado($empTitular);
            $datosFam = $this->construirDatosBasicosFamiliar($fam);
            return $this->motivoRechazoFamiliar($datosFam, $datosTitular, $regla, $estricto);
        }

        return null;
    }

    /**
     * Devuelve la lista de `persona_id` que cumplen estrictamente los requisitos de elegibilidad para carga masiva.
     *
     * @return list<int>
     */
    public function filtrarPersonasElegiblesCargaMasiva(int $beneficioId, string $tipoAsignacion): array
    {
        $regla = self::REGLAS_ELEGIBILIDAD[$beneficioId] ?? null;
        $elegibles = [];

        if ($tipoAsignacion === 'empleado') {
            $empleados = DB::table('empleados')->where('estatus_actual', 1)->get();
            foreach ($empleados as $emp) {
                $personaId = (int) ($emp->persona_id ?? 0);
                if ($personaId <= 0) {
                    continue;
                }
                if ($regla === null) {
                    $elegibles[] = $personaId;
                    continue;
                }
                $datosEmp = $this->construirDatosBasicosEmpleado($emp);
                if ($this->motivoRechazoEmpleado($beneficioId, $datosEmp, $regla) === null) {
                    $elegibles[] = $personaId;
                }
            }

            return array_values(array_unique($elegibles));
        }

        if ($tipoAsignacion === 'familiar') {
            $empleadosActivos = DB::table('empleados')->where('estatus_actual', 1)->get();
            $mapaTitulares = [];
            foreach ($empleadosActivos as $emp) {
                $mapaTitulares[(int) $emp->empleado_id] = $this->construirDatosBasicosEmpleado($emp);
            }

            if ($mapaTitulares === []) {
                return [];
            }

            $familiares = DB::table('familiares')
                ->whereIn('empleado_id', array_keys($mapaTitulares))
                ->get();

            foreach ($familiares as $fam) {
                $personaId = (int) ($fam->persona_id ?? 0);
                $empId = (int) ($fam->empleado_id ?? 0);
                if ($personaId <= 0 || !isset($mapaTitulares[$empId])) {
                    continue;
                }
                if ($regla === null) {
                    $elegibles[] = $personaId;
                    continue;
                }
                $datosFam = $this->construirDatosBasicosFamiliar($fam);
                if ($this->motivoRechazoFamiliar($datosFam, $mapaTitulares[$empId], $regla, true) === null) {
                    $elegibles[] = $personaId;
                }
            }

            return array_values(array_unique($elegibles));
        }

        return [];
    }

    /**
     * @return array<string, mixed>
     */
    private function construirDatosBasicosEmpleado(object $emp): array
    {
        $personaId = (int) ($emp->persona_id ?? 0);
        $persona = $personaId > 0 ? $this->filaTablaSegura('personas', 'persona_id', $personaId) : null;
        $cargoId = isset($emp->cargo_id) ? (int) $emp->cargo_id : 0;
        $deptoId = isset($emp->departamento_id) ? (int) $emp->departamento_id : 0;
        $estatusId = isset($emp->estatus_id) ? (int) $emp->estatus_id : 0;
        $nivelId = isset($emp->nivel_academico_id) ? (int) $emp->nivel_academico_id : 0;

        $cargoNombre = $cargoId > 0 ? (string) ($this->valorTablaSegura('cargo', 'cargo_id', $cargoId, 'cargo') ?? '') : '';
        $deptoNombre = $deptoId > 0 ? (string) ($this->valorTablaSegura('departamentos', 'departamento_id', $deptoId, 'departamento') ?? '') : '';
        $estatusNombre = $estatusId > 0 ? (string) ($this->valorTablaSegura('estatus', 'estatus_id', $estatusId, 'estatus') ?? '') : '';
        $jerarquia = $nivelId > 0 ? (int) ($this->valorTablaSegura('nivel_academicos', 'nivel_academico_id', $nivelId, 'jerarquia') ?? 0) : 0;

        $estadoCivilId = $persona !== null && isset($persona->estado_civil_id) ? (int) $persona->estado_civil_id : 0;
        $estadoCivilNombre = $estadoCivilId > 0
            ? (string) ($this->valorTablaSegura('estado_civil', 'estado_civil_id', $estadoCivilId, 'estado_civil') ?? '')
            : '';

        return [
            'empleado_id' => (int) ($emp->empleado_id ?? 0),
            'persona_id' => $personaId,
            'estatus_actual' => (int) ($emp->estatus_actual ?? 0),
            'estatus_id' => $estatusId,
            'estatus' => $estatusNombre,
            'es_jubilado_pensionado' => $this->esEstatusJubiladoOPensionado($estatusNombre, $estatusId),
            'cargo' => $cargoNombre,
            'departamento' => $deptoNombre,
            'jerarquia_academica' => $jerarquia,
            'estado_civil_id' => $estadoCivilId,
            'estado_civil' => $estadoCivilNombre,
            'fecha_ingreso' => null,
            'antiguedad_anios' => 0,
            'antiguedad_meses' => 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function construirDatosBasicosFamiliar(object $fam): array
    {
        $personaId = (int) ($fam->persona_id ?? 0);
        $parentescoId = (int) ($fam->parentesco_id ?? 0);
        $persona = $personaId > 0 ? $this->filaTablaSegura('personas', 'persona_id', $personaId) : null;
        $parentescoTexto = $parentescoId > 0
            ? (string) ($this->valorTablaSegura('tipo_parentesco', 'parentesco_id', $parentescoId, 'parentesco') ?? '')
            : '';
        $fechaNac = $persona !== null && !empty($persona->fecha_nacimiento)
            ? substr((string) $persona->fecha_nacimiento, 0, 10)
            : null;
        $tieneDisc = $personaId > 0 && $this->existeEnTablaSegura('detalle_discapacidad', 'persona_id', $personaId);

        return [
            'familia_id' => (int) ($fam->familia_id ?? 0),
            'persona_id' => $personaId,
            'parentesco_id' => $parentescoId,
            'parentesco' => $parentescoTexto !== '' ? $parentescoTexto : 'Familiar',
            'parentesco_clave' => $this->normalizarParentesco($parentescoTexto, $parentescoId),
            'edad' => $this->calcularEdadExacta($fechaNac),
            'tiene_discapacidad' => $tieneDisc,
        ];
    }

    private function filaTablaSegura(string $tabla, string $columna, int $id): ?object
    {
        try {
            return DB::table($tabla)->where($columna, $id)->first();
        } catch (\Throwable) {
            return null;
        }
    }

    private function valorTablaSegura(string $tabla, string $columna, int $id, string $campo): mixed
    {
        try {
            return DB::table($tabla)->where($columna, $id)->value($campo);
        } catch (\Throwable) {
            return null;
        }
    }

    private function existeEnTablaSegura(string $tabla, string $columna, int $id): bool
    {
        try {
            return DB::table($tabla)->where($columna, $id)->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @param array<string, mixed> $datosEmpleado
     * @param array<string, mixed> $regla
     */
    private function motivoRechazoEmpleado(int $beneficioId, array $datosEmpleado, array $regla): ?string
    {
        $condicion = $regla['empleado'] ?? null;
        if (!is_array($condicion)) {
            return 'Este beneficio no aplica para empleados titulares.';
        }

        $esActivo = (int) ($datosEmpleado['estatus_actual'] ?? 0) === 1;
        $esJubilado = (bool) ($datosEmpleado['es_jubilado_pensionado'] ?? false);
        $soloJubilado = !empty($condicion['solo_jubilado']);
        $permiteJubilado = !empty($condicion['permite_jubilado']);
        $requiereActivo = !empty($condicion['requiere_activo']);

        if ($soloJubilado && !$esJubilado) {
            return 'Beneficio exclusivo para personal jubilado o pensionado.';
        }

        if (!$soloJubilado) {
            $cumpleEstatus = ($requiereActivo && $esActivo) || ($permiteJubilado && $esJubilado);
            if (!$cumpleEstatus) {
                return 'El trabajador debe encontrarse activo en nómina para optar a este beneficio.';
            }
        }

        if (!empty($condicion['requiere_area_riesgo']) && !$this->esAreaRiesgoOTaller(
            (string) ($datosEmpleado['cargo'] ?? ''),
            (string) ($datosEmpleado['departamento'] ?? ''),
            (string) ($datosEmpleado['estatus'] ?? '')
        )) {
            return 'Este beneficio (Cláusula 59) aplica únicamente a personal en áreas operativas, talleres, mantenimiento o almacén.';
        }

        if (!empty($condicion['requiere_estado_civil_union']) && !$this->tieneEstadoCivilCasadoOUnion($datosEmpleado)) {
            return 'El trabajador debe poseer estado civil Casado o Unión Estable de Hecho.';
        }

        $jerarquiaMinima = (int) ($condicion['jerarquia_academica_minima'] ?? 0);
        if ($jerarquiaMinima > 0 && (int) ($datosEmpleado['jerarquia_academica'] ?? 0) < $jerarquiaMinima) {
            return 'El trabajador no cumple el nivel académico mínimo requerido para este beneficio.';
        }

        return null;
    }

    /**
     * @param array<string, mixed> $datosFamiliar
     * @param array<string, mixed> $datosEmpleado
     * @param array<string, mixed> $regla
     */
    private function motivoRechazoFamiliar(
        array $datosFamiliar,
        array $datosEmpleado,
        array $regla,
        bool $estricto
    ): ?string {
        $titularHabilitado = (int) ($datosEmpleado['estatus_actual'] ?? 0) === 1
            || (bool) ($datosEmpleado['es_jubilado_pensionado'] ?? false);
        if (!$titularHabilitado) {
            return 'El trabajador titular debe estar activo para asignar beneficios a sus familiares.';
        }

        $condicion = $regla['familiar'] ?? null;
        if (!is_array($condicion)) {
            return 'Este beneficio no aplica para carga familiar.';
        }

        $parentescoTexto = mb_strtolower(trim((string) ($datosFamiliar['parentesco'] ?? '')), 'UTF-8');
        $parentescoClave = (string) ($datosFamiliar['parentesco_clave'] ?? '');
        $parentescoAmbiguo = str_contains($parentescoTexto, 'hijo(a)') || str_contains($parentescoTexto, 'hijo/a');
        $parentescosPermitidos = $condicion['parentescos'] ?? [];

        if (!($parentescoAmbiguo && !$estricto) && !in_array($parentescoClave, $parentescosPermitidos, true)) {
            $etiqueta = (string) ($datosFamiliar['parentesco'] ?? 'Familiar');
            return "El parentesco {$etiqueta} no califica para este beneficio según {$regla['clausula']}.";
        }

        $tieneDiscapacidad = (bool) ($datosFamiliar['tiene_discapacidad'] ?? false);
        if (!empty($condicion['requiere_discapacidad']) && !$tieneDiscapacidad) {
            return 'Este beneficio requiere discapacidad certificada registrada en el expediente.';
        }

        $sinLimitePorParentesco = in_array($parentescoClave, $condicion['parentescos_sin_limite_edad'] ?? [], true);
        $exentoPorDiscapacidad = !empty($condicion['exime_edad_discapacidad']) && $tieneDiscapacidad;

        if (!$sinLimitePorParentesco && !$exentoPorDiscapacidad) {
            $edad = $datosFamiliar['edad'];
            if ($edad === null) {
                return $estricto ? 'El familiar no tiene fecha de nacimiento registrada.' : null;
            }
            if (isset($condicion['edad_minima']) && $edad < (int) $condicion['edad_minima']) {
                return sprintf(
                    'El familiar tiene %d años y la edad mínima para este beneficio (%s) es %d años.',
                    $edad,
                    (string) $regla['clausula'],
                    (int) $condicion['edad_minima']
                );
            }
            if (isset($condicion['edad_maxima']) && $edad > (int) $condicion['edad_maxima']) {
                return sprintf(
                    'El familiar tiene %d años y supera la edad máxima de %d años (%s).',
                    $edad,
                    (int) $condicion['edad_maxima'],
                    (string) $regla['clausula']
                );
            }
        }

        return null;
    }

    /**
     * Normaliza el parentesco a claves internas uniformes (`madre`, `padre`, `hijo`, `hija`, `hermano`, `conyuge`).
     */
    private function normalizarParentesco(string $textoParentesco, int $parentescoId): string
    {
        return match ($parentescoId) {
            1 => 'madre',
            2 => 'padre',
            3 => 'hijo',
            4 => 'hija',
            5 => 'hermano',
            6 => 'conyuge',
            default => $this->inferirParentescoDesdeTexto($textoParentesco),
        };
    }

    /**
     * Infiere la clave de parentesco desde su descripción textual.
     */
    private function inferirParentescoDesdeTexto(string $textoParentesco): string
    {
        $limpio = mb_strtolower(trim($textoParentesco), 'UTF-8');
        if (str_contains($limpio, 'madre')) {
            return 'madre';
        }
        if (str_contains($limpio, 'padre')) {
            return 'padre';
        }
        if (str_contains($limpio, 'hija')) {
            return 'hija';
        }
        if (str_contains($limpio, 'hijo')) {
            return 'hijo';
        }
        if (str_contains($limpio, 'herman')) {
            return 'hermano';
        }
        if (str_contains($limpio, 'nyug') || str_contains($limpio, 'espos')) {
            return 'conyuge';
        }

        return $limpio;
    }

    /**
     * Traduce el código numérico `empleados.estatus_actual` a etiqueta legible.
     */
    private function etiquetaEstatusActual(int $estatusActual): string
    {
        return match ($estatusActual) {
            1 => 'Activo en nómina',
            2 => 'Documentos pendientes',
            3 => 'Sin contratar',
            default => 'Inactivo / Baja',
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\LimpiarInputs;
use App\Http\ValidadorDireccionHttp;
use App\Http\ValidadorTelefonoHttp;
use App\Model\Personas\DireccionModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\FamiliaresModel;
use App\Model\Personas\PersonasModel;
use App\Model\Personas\TallaPersonasModel;
use App\Model\Personas\TelefonoPersonasModel;
use App\Model\Ubicacion\MunicipiosModel;
use App\Model\Ubicacion\ParroquiasModel;
use App\Utils\FechaHelper;
use Illuminate\Database\Capsule\Manager as DB;
use InvalidArgumentException;

/**
 * Servicio de autogestión para usuarios con rol Empleado.
 * Regla de seguridad (anti-IDOR): todo método recibe `$empleadoId` resuelto
 * exclusivamente desde la sesión autenticada (`ContextoSesion::empleadoId()`).
 */
final class PortalEmpleadoService
{
    private VacacionesService $vacacionesService;
    private AusenciasRepososService $ausenciasService;
    private FamiliaresService $familiaresService;
    private ValidadorDireccionHttp $validadorDireccion;
    private ValidadorTelefonoHttp $validadorTelefono;

    public function __construct(
        private CatalogosService $catalogos,
        private ?GestorDocumentos $gestorDocumentos = null,
        ?VacacionesService $vacacionesService = null,
        ?AusenciasRepososService $ausenciasService = null,
        ?FamiliaresService $familiaresService = null,
    ) {
        $this->vacacionesService = $vacacionesService ?? new VacacionesService();
        $this->ausenciasService = $ausenciasService ?? new AusenciasRepososService();
        $this->familiaresService = $familiaresService ?? new FamiliaresService($this->catalogos, $this->gestorDocumentos);
        $this->validadorDireccion = new ValidadorDireccionHttp();
        $this->validadorTelefono = new ValidadorTelefonoHttp();
    }

    /**
     * Obtiene el saldo, períodos y solicitudes de vacaciones del empleado autenticado,
     * aplicando filtros opcionales de estatus y rango de fechas (inicio, fin o ambas).
     *
     * @param array<string, mixed> $filtros
     * @return array<string, mixed>
     */
    public function obtenerResumenVacacionesYHistorial(int $empleadoId, array $filtros = []): array
    {
        $historial = $this->vacacionesService->historialIndividualEmpleado($empleadoId);
        $solicitudes = $historial['solicitudes'];

        $estatusFiltro = isset($filtros['estatus']) && $filtros['estatus'] !== '' && $filtros['estatus'] !== 'todos'
            ? (int) $filtros['estatus']
            : null;
        $fechaInicio = FechaHelper::aIso((string) ($filtros['fecha_inicio'] ?? ''));
        $fechaFin = FechaHelper::aIso((string) ($filtros['fecha_fin'] ?? ''));

        $filtradas = array_values(array_filter(
            $solicitudes,
            static function (array $sol) use ($estatusFiltro, $fechaInicio, $fechaFin): bool {
                if ($estatusFiltro !== null && (int) ($sol['estatus'] ?? -1) !== $estatusFiltro) {
                    return false;
                }
                $solInicio = FechaHelper::aIso((string) ($sol['fecha_inicio'] ?? ''));
                $solFin = FechaHelper::aIso((string) ($sol['fecha_final'] ?? ''));
                if ($fechaInicio !== '' && $solFin !== '' && $solFin < $fechaInicio) {
                    return false;
                }
                if ($fechaFin !== '' && $solInicio !== '' && $solInicio > $fechaFin) {
                    return false;
                }

                return true;
            }
        ));

        $periodosPendientes = 0;
        foreach ($historial['periodos'] as $periodo) {
            if ((int) ($periodo['dias_pendientes'] ?? 0) > 0) {
                $periodosPendientes++;
            }
        }

        $resumenBase = $historial['resumen'];
        return [
            'periodos' => $historial['periodos'],
            'solicitudes' => $filtradas,
            'resumen' => [
                'dias_disponibles' => (int) ($resumenBase['total_pendientes'] ?? 0),
                'dias_disfrutados' => (int) ($resumenBase['total_disfrutados'] ?? 0),
                'dias_correspondientes' => (int) ($resumenBase['total_correspondientes'] ?? 0),
                'periodos_pendientes' => $periodosPendientes,
                'total_solicitudes' => count($filtradas),
            ],
        ];
    }

    /**
     * Crea una solicitud de vacaciones propia validando días hábiles INCES, feriados y disponibilidad.
     *
     * @return array{descripcion: string, disponibles: int, solicitados: int, fecha_final: string, fecha_reincorporacion: string}
     */
    public function solicitarVacacionesPropias(
        int $empleadoId,
        string $fechaInicio,
        int $diasSolicitados,
        bool $gerencia = false
    ): array {
        if ($diasSolicitados < 1 || $diasSolicitados > 60) {
            throw new InvalidArgumentException('La cantidad de días solicitados debe estar entre 1 y 60 días hábiles.', 422);
        }

        $fechaInicioIso = FechaHelper::aIso($fechaInicio);
        if ($fechaInicioIso === '') {
            throw new InvalidArgumentException('Debes indicar una fecha de inicio válida.', 422);
        }
        if (!$this->vacacionesService->esDiaHabilInces($fechaInicioIso)) {
            throw new InvalidArgumentException('La fecha de inicio debe ser un día hábil laborable INCES (lunes a viernes no feriado).', 422);
        }

        $calculo = $this->vacacionesService->calcularFechaFinYReincorporacion($fechaInicioIso, $diasSolicitados);
        $fechaFinalIso = $calculo['fecha_final'];
        if ($fechaFinalIso === '') {
            throw new InvalidArgumentException('No se pudo calcular la fecha de finalización de las vacaciones.', 422);
        }

        $resultado = $this->vacacionesService->registrarSolicitudVacaciones(
            $empleadoId,
            $diasSolicitados,
            $fechaInicioIso,
            $fechaFinalIso,
            $gerencia
        );

        return [
            'descripcion' => $resultado['descripcion'],
            'disponibles' => $resultado['disponibles'],
            'solicitados' => $resultado['solicitados'],
            'fecha_final' => $fechaFinalIso,
            'fecha_reincorporacion' => $calculo['fecha_reincorporacion'],
        ];
    }

    /**
     * Consulta el historial de permisos (remunerados / no remunerados) y reposos médicos propios.
     *
     * @param array<string, mixed> $filtros
     * @return array<string, mixed>
     */
    public function listarAusenciasPropias(int $empleadoId, array $filtros = []): array
    {
        $consulta = DB::table('ausencia_justificada AS a')
            ->leftJoin('detalle_permiso AS dp', 'dp.ausencia_id', '=', 'a.ausencia_id')
            ->leftJoin('tipo_permisos AS tp', 'tp.tppermiso_id', '=', 'dp.tppermiso_id')
            ->leftJoin('detalle_reposo AS dr', 'dr.ausencia_id', '=', 'a.ausencia_id')
            ->leftJoin('tipo_reposos AS tr', 'tr.tpreposo_id', '=', 'dr.tpreposo_id')
            ->leftJoin('tipo_institucion_emisora AS tie', 'tie.tpinstitucion_emisora_id', '=', 'dr.tipo_institucion_emisora_id')
            ->where('a.empleado_id', $empleadoId)
            ->select([
                'a.ausencia_id',
                'a.tipo_ausencia',
                'a.fecha_inicio',
                'a.fecha_fin',
                'a.dias_ausencia',
                'dp.remunerable',
                'dp.motivo AS motivo_permiso',
                'tp.permiso AS tipo_permiso',
                'dr.descripcion AS descripcion_reposo',
                'dr.doctor',
                'tr.reposo AS tipo_reposo',
                'tie.institucion AS institucion_emisora',
            ])
            ->orderByDesc('a.fecha_inicio')
            ->orderByDesc('a.ausencia_id');

        $tipo = isset($filtros['tipo_ausencia']) && $filtros['tipo_ausencia'] !== '' && $filtros['tipo_ausencia'] !== 'todos'
            ? (int) $filtros['tipo_ausencia']
            : null;
        if ($tipo !== null && in_array($tipo, [1, 2], true)) {
            $consulta->where('a.tipo_ausencia', $tipo);
        }

        if (isset($filtros['remunerable']) && in_array((string) $filtros['remunerable'], ['0', '1'], true)) {
            $consulta->where('a.tipo_ausencia', 1)
                ->where('dp.remunerable', (string) $filtros['remunerable'] === '1');
        }

        $fechaInicio = FechaHelper::aIso((string) ($filtros['fecha_inicio'] ?? ''));
        $fechaFin = FechaHelper::aIso((string) ($filtros['fecha_fin'] ?? ''));
        if ($fechaInicio !== '') {
            $consulta->where('a.fecha_fin', '>=', $fechaInicio);
        }
        if ($fechaFin !== '') {
            $consulta->where('a.fecha_inicio', '<=', $fechaFin);
        }

        $filas = $consulta->get();
        $ids = [];
        foreach ($filas as $f) {
            $ids[] = (int) $f->ausencia_id;
        }
        $mapaHistorial = $this->ausenciasService->mapaHistorialPorAusencias($ids);

        $data = [];
        $remunerados = 0;
        $noRemunerados = 0;
        $reposos = 0;

        foreach ($filas as $f) {
            $ausId = (int) $f->ausencia_id;
            $esPermiso = (int) $f->tipo_ausencia === 1;
            $esRemunerable = $esPermiso && (bool) ($f->remunerable ?? false);

            if ($esPermiso) {
                if ($esRemunerable) {
                    $remunerados++;
                } else {
                    $noRemunerados++;
                }
            } else {
                $reposos++;
            }

            $data[] = [
                'ausencia_id' => $ausId,
                'tipo_ausencia' => (int) $f->tipo_ausencia,
                'tipo_label' => $esPermiso ? 'Permiso' : 'Reposo Médico',
                'subtipo' => $esPermiso
                    ? (string) ($f->tipo_permiso ?? 'Permiso')
                    : (string) ($f->tipo_reposo ?? 'Reposo'),
                'remunerable' => $esPermiso ? $esRemunerable : null,
                'motivo' => $esPermiso
                    ? (string) ($f->motivo_permiso ?? '')
                    : (string) ($f->descripcion_reposo ?? ''),
                'doctor' => (string) ($f->doctor ?? ''),
                'institucion' => (string) ($f->institucion_emisora ?? ''),
                'fecha_inicio' => (string) ($f->fecha_inicio ?? ''),
                'fecha_fin' => (string) ($f->fecha_fin ?? ''),
                'dias_ausencia' => (int) ($f->dias_ausencia ?? 0),
                'historial' => $mapaHistorial[$ausId] ?? [],
            ];
        }

        return [
            'data' => $data,
            'resumen' => [
                'total' => count($data),
                'permisos_remunerados' => $remunerados,
                'permisos_no_remunerados' => $noRemunerados,
                'reposos' => $reposos,
                'limite_mensual' => $this->ausenciasService->obtenerEstadoLimitePermisosMensuales($empleadoId),
            ],
        ];
    }

    /**
     * Obtiene la ficha personal editable y los datos laborales (solo lectura) del empleado autenticado.
     *
     * @return array<string, mixed>|null
     */
    public function obtenerPerfilPropio(int $empleadoId): ?array
    {
        $empleado = EmpleadosModel::query()
            ->with([
                'persona.estadoCivil',
                'persona.telefonos',
                'direccion.parroquia.municipio.estado',
                'cargo',
                'departamento',
                'dependencia',
                'estatus',
                'nivelAcademico',
                'carrera',
            ])
            ->find($empleadoId);

        $persona = $empleado instanceof EmpleadosModel ? $empleado->getRelationValue('persona') : null;
        if (!$empleado instanceof EmpleadosModel || !$persona instanceof PersonasModel) {
            return null;
        }

        $telPrincipal = '';
        $telEmergencia = '';
        foreach ($persona->telefonos as $tel) {
            if ((bool) $tel->emergencia && $telEmergencia === '') {
                $telEmergencia = (string) $tel->numero_telefono;
            } elseif (!(bool) $tel->emergencia && $telPrincipal === '') {
                $telPrincipal = (string) $tel->numero_telefono;
            }
        }

        $direccion = $empleado->getRelationValue('direccion');
        $parroquia = $direccion instanceof DireccionModel ? $direccion->getRelationValue('parroquia') : null;
        $municipio = $parroquia instanceof ParroquiasModel ? $parroquia->getRelationValue('municipio') : null;
        $municipioId = $parroquia instanceof ParroquiasModel ? (int) $parroquia->municipio_id : 0;
        $estadoId = $municipio instanceof MunicipiosModel ? (int) $municipio->estado_id : 0;

        $talla = TallaPersonasModel::query()->where('persona_id', (int) $persona->persona_id)->first();
        $recaudos = $this->catalogos->recaudosParaEmpleado(
            (int) ($persona->estado_civil_id ?? 0),
            (int) $empleado->nivel_academico_id,
            (int) $persona->persona_id,
            (int) $empleado->cargo_id
        );

        return [
            'empleado_id' => (int) $empleado->empleado_id,
            'persona_id' => (int) $persona->persona_id,
            'nombre_completo' => CatalogosService::nombreCompletoPersona($persona),
            'cedula' => CatalogosService::formatearCedula((string) $persona->nacionalidad, (int) $persona->cedula),
            'codigo_empleado' => (string) ($empleado->codigo_empleado ?? ''),
            'correo' => (string) ($empleado->correo ?? ''),
            'fecha_nacimiento' => $persona->fecha_nacimiento?->format('Y-m-d') ?? '',
            'genero' => (string) $persona->genero,
            'estado_civil_id' => $persona->estado_civil_id !== null ? (int) $persona->estado_civil_id : null,
            'estado_civil' => (string) ($persona->estadoCivil?->estado_civil ?? ''),
            'cargo' => (string) ($empleado->cargo?->cargo ?? ''),
            'departamento' => (string) ($empleado->departamento?->departamento ?? ''),
            'dependencia' => (string) ($empleado->dependencia?->dependencia ?? ''),
            'estatus' => (string) ($empleado->estatus?->estatus ?? ''),
            'estatus_actual' => (int) $empleado->estatus_actual,
            'nivel_academico' => (string) ($empleado->nivelAcademico?->nivel_academico ?? ''),
            'carrera' => (string) ($empleado->carrera?->carrera ?? ''),
            'telefono_principal' => $telPrincipal,
            'telefono_emergencia' => $telEmergencia,
            'direccion' => [
                'estado_id' => $estadoId,
                'estado' => $municipio instanceof MunicipiosModel ? (string) ($municipio->estado?->estado ?? '') : '',
                'municipio_id' => $municipioId,
                'municipio' => $municipio instanceof MunicipiosModel ? (string) ($municipio->municipio ?? '') : '',
                'parroquia_id' => $direccion instanceof DireccionModel ? (int) $direccion->parroquia_id : 0,
                'parroquia' => $parroquia instanceof ParroquiasModel ? (string) ($parroquia->parroquia ?? '') : '',
                'vivienda' => $direccion instanceof DireccionModel ? (string) $direccion->vivienda : '',
                'calle' => $direccion instanceof DireccionModel ? (string) $direccion->calle : '',
                'nombre_urb' => $direccion instanceof DireccionModel ? (string) $direccion->nombre_urb : '',
                'piso_edificio' => $direccion instanceof DireccionModel ? (string) $direccion->piso_edificio : '',
                'numero_vivienda' => $direccion instanceof DireccionModel ? (string) $direccion->numero_vivienda : '',
                'descripcion' => $direccion instanceof DireccionModel ? (string) ($direccion->descripcion ?? '') : '',
            ],
            'tallas' => [
                'talla_camisa' => $talla instanceof TallaPersonasModel ? (string) ($talla->talla_camisa ?? '') : '',
                'talla_pantalon' => $talla instanceof TallaPersonasModel ? (string) ($talla->talla_pantalon ?? '') : '',
                'talla_calzado' => $talla instanceof TallaPersonasModel ? (string) ($talla->talla_calzado ?? '') : '',
                'talla_franela' => $talla instanceof TallaPersonasModel ? (string) ($talla->talla_franela ?? '') : '',
            ],
            'recaudos' => $recaudos,
            'resumen_recaudos' => $this->catalogos->resumenRecaudos($recaudos),
        ];
    }

    /**
     * Actualiza únicamente los campos permitidos por whitelist del perfil propio del empleado.
     * Bloquea cualquier intento de cambiar cargo, departamento, sede, cédula o estatus.
     *
     * @return array<string, mixed>
     */
    public function actualizarPerfilPropio(int $empleadoId, LimpiarInputs $input): array
    {
        $empleado = EmpleadosModel::query()->with(['persona', 'direccion'])->find($empleadoId);
        $persona = $empleado instanceof EmpleadosModel ? $empleado->getRelationValue('persona') : null;
        if (!$empleado instanceof EmpleadosModel || !$persona instanceof PersonasModel) {
            throw new InvalidArgumentException('Ficha de empleado no encontrada.', 404);
        }

        $correoRaw = trim($input->cadena('correo', (string) ($empleado->correo ?? '')));
        if ($correoRaw !== '' && filter_var($correoRaw, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('El formato del correo electrónico no es válido.', 422);
        }
        $correo = $correoRaw !== '' ? substr($correoRaw, 0, 255) : null;

        $estadoCivilId = $input->entero('estado_civil_id', (int) ($persona->estado_civil_id ?? 0));
        $telPrincipal = substr(preg_replace('/\D+/', '', $input->cadena('telefono_principal')) ?? '', 0, 20);
        $telEmergencia = substr(preg_replace('/\D+/', '', $input->cadena('telefono_emergencia')) ?? '', 0, 20);

        if ($telPrincipal !== '') {
            $errTel = $this->validadorTelefono->validar($telPrincipal, 'teléfono principal');
            if ($errTel !== null) {
                throw new InvalidArgumentException($errTel, 422);
            }
        }
        if ($telEmergencia !== '') {
            $errTelEm = $this->validadorTelefono->validar($telEmergencia, 'teléfono de emergencia');
            if ($errTelEm !== null) {
                throw new InvalidArgumentException($errTelEm, 422);
            }
        }

        $dirActual = $empleado->direccion instanceof DireccionModel ? $empleado->direccion : null;
        $parroquiaId = $input->enteroPositivoONulo('parroquia_id');
        $direccionValidada = null;
        if ($parroquiaId !== null) {
            $direccionValidada = $this->validadorDireccion->validarConModelo($input->todo(), $dirActual);
        }

        $tallas = [
            'talla_camisa' => substr(trim($input->cadena('talla_camisa')), 0, 10) ?: null,
            'talla_pantalon' => substr(trim($input->cadena('talla_pantalon')), 0, 10) ?: null,
            'talla_calzado' => substr(trim($input->cadena('talla_calzado')), 0, 10) ?: null,
            'talla_franela' => substr(trim($input->cadena('talla_franela')), 0, 10) ?: null,
        ];

        $empleado->getConnection()->transaction(static function () use (
            $empleado,
            $persona,
            $correo,
            $estadoCivilId,
            $telPrincipal,
            $telEmergencia,
            $parroquiaId,
            $direccionValidada,
            $tallas
        ): void {
            $empleado->correo = $correo;
            $empleado->save();

            if ($estadoCivilId > 0) {
                $persona->estado_civil_id = $estadoCivilId;
                $persona->save();
            }

            if ($telPrincipal !== '') {
                TelefonoPersonasModel::query()->updateOrCreate(
                    ['persona_id' => (int) $persona->persona_id, 'emergencia' => false],
                    ['numero_telefono' => $telPrincipal]
                );
            }
            if ($telEmergencia !== '') {
                TelefonoPersonasModel::query()->updateOrCreate(
                    ['persona_id' => (int) $persona->persona_id, 'emergencia' => true],
                    ['numero_telefono' => $telEmergencia]
                );
            }

            if ($parroquiaId !== null && is_array($direccionValidada) && isset($direccionValidada['datos'])) {
                DireccionModel::query()->updateOrCreate(
                    ['empleado_id' => (int) $empleado->empleado_id],
                    array_merge(['parroquia_id' => $parroquiaId], $direccionValidada['datos'])
                );
            }

            TallaPersonasModel::query()->updateOrCreate(
                ['persona_id' => (int) $persona->persona_id],
                $tallas
            );
        });

        return $this->obtenerPerfilPropio($empleadoId) ?? ['empleado_id' => $empleadoId];
    }

    /**
     * Lista la carga familiar exclusiva del empleado autenticado con filtros y KPIs reactivas.
     *
     * @param array<string, mixed> $filtros
     * @return array<string, mixed>
     */
    public function listarFamiliaresPropios(int $empleadoId, array $filtros = []): array
    {
        $consulta = DB::table('familiares AS f')
            ->join('empleados AS e', 'e.empleado_id', '=', 'f.empleado_id')
            ->join('personas AS pt', 'pt.persona_id', '=', 'e.persona_id')
            ->leftJoin('nivel_academicos AS na', 'na.nivel_academico_id', '=', 'e.nivel_academico_id')
            ->join('personas AS p', 'p.persona_id', '=', 'f.persona_id')
            ->join('tipo_parentesco AS tp', 'tp.parentesco_id', '=', 'f.parentesco_id')
            ->leftJoin('detalle_discapacidad AS dd', 'dd.persona_id', '=', 'p.persona_id')
            ->where('f.empleado_id', $empleadoId)
            ->select([
                'f.familia_id',
                'f.persona_id',
                'f.parentesco_id',
                'tp.parentesco',
                'f.tomo',
                'f.folio',
                'pt.primer_nombre AS tit_primer_nombre',
                'pt.segundo_nombre AS tit_segundo_nombre',
                'pt.primer_apellido AS tit_primer_apellido',
                'pt.segundo_apellido AS tit_segundo_apellido',
                'pt.nacionalidad AS tit_nacionalidad',
                'pt.cedula AS tit_cedula',
                'na.nivel_academico AS tit_nivel_academico',
                'p.primer_nombre',
                'p.segundo_nombre',
                'p.primer_apellido',
                'p.segundo_apellido',
                'p.nacionalidad',
                'p.cedula',
                'p.genero',
                'p.fecha_nacimiento',
                DB::raw('CASE WHEN dd.dt_discapacidad_id IS NOT NULL THEN TRUE ELSE FALSE END AS con_discapacidad'),
            ])
            ->orderByDesc('f.familia_id');

        $parentescoFiltro = $filtros['parentesco'] ?? $filtros['parentesco_id'] ?? null;
        if (!empty($parentescoFiltro) && $parentescoFiltro !== 'todos') {
            $consulta->where('f.parentesco_id', (int) $parentescoFiltro);
        }

        $generoFiltro = trim((string) ($filtros['genero'] ?? ''));
        if ($generoFiltro !== '' && $generoFiltro !== 'todos') {
            if (strcasecmp($generoFiltro, 'F') === 0 || strcasecmp($generoFiltro, 'Femenino') === 0) {
                $consulta->whereIn(DB::raw('LOWER(TRIM(p.genero))'), ['f', 'femenino']);
            } elseif (strcasecmp($generoFiltro, 'M') === 0 || strcasecmp($generoFiltro, 'Masculino') === 0) {
                $consulta->whereIn(DB::raw('LOWER(TRIM(p.genero))'), ['m', 'masculino']);
            }
        }

        $edadFiltro = trim((string) ($filtros['edad'] ?? ''));
        if ($edadFiltro === 'menores_12') {
            $consulta->whereRaw("EXTRACT(YEAR FROM AGE(CURRENT_DATE, p.fecha_nacimiento)) < 12");
        } elseif ($edadFiltro === '12_18') {
            $consulta->whereRaw("EXTRACT(YEAR FROM AGE(CURRENT_DATE, p.fecha_nacimiento)) BETWEEN 12 AND 18");
        } elseif ($edadFiltro === 'mayores_18') {
            $consulta->whereRaw("EXTRACT(YEAR FROM AGE(CURRENT_DATE, p.fecha_nacimiento)) > 18");
        }

        $discFiltro = (string) ($filtros['discapacidad'] ?? '');
        if ($discFiltro === '1') {
            $consulta->whereNotNull('dd.dt_discapacidad_id');
        } elseif ($discFiltro === '0') {
            $consulta->whereNull('dd.dt_discapacidad_id');
        }

        $filas = $consulta->get();
        $data = [];
        $hijos = 0;
        $conyugePadres = 0;
        $conDiscapacidad = 0;
        $hoy = new \DateTimeImmutable('today');

        foreach ($filas as $f) {
            $parId = (int) $f->parentesco_id;
            $tieneDisc = (bool) ($f->con_discapacidad ?? false);
            if (in_array($parId, [3, 4], true)) {
                $hijos++;
            } elseif (in_array($parId, [1, 2, 6], true)) {
                $conyugePadres++;
            }
            if ($tieneDisc) {
                $conDiscapacidad++;
            }

            $fechaNac = (string) ($f->fecha_nacimiento ?? '');
            $edad = null;
            if ($fechaNac !== '') {
                try {
                    $edad = (int) (new \DateTimeImmutable($fechaNac))->diff($hoy)->y;
                } catch (\Throwable) {
                    $edad = null;
                }
            }
            $edadTexto = $edad !== null ? "{$edad} años" : '—';

            $tomo = (int) ($f->tomo ?? 0);
            $folio = (int) ($f->folio ?? 0);
            $tomoFolio = ($tomo > 0 || $folio > 0) ? "Tomo {$tomo} / Folio {$folio}" : 'N/A';

            $nombreFamiliar = CatalogosService::formatearNombre(
                (string) $f->primer_nombre,
                (string) $f->segundo_nombre,
                (string) $f->primer_apellido,
                (string) $f->segundo_apellido
            );
            $empleadoTitular = CatalogosService::formatearNombre(
                (string) $f->tit_primer_nombre,
                (string) $f->tit_segundo_nombre,
                (string) $f->tit_primer_apellido,
                (string) $f->tit_segundo_apellido
            );
            $cedulaFamiliar = (int) $f->cedula > 0
                ? CatalogosService::formatearCedula((string) $f->nacionalidad, (int) $f->cedula)
                : 'Sin cédula';
            $cedulaTitular = CatalogosService::formatearCedula((string) $f->tit_nacionalidad, (int) $f->tit_cedula);

            $data[] = [
                'familia_id' => (int) $f->familia_id,
                'persona_id' => (int) $f->persona_id,
                'cedula_titular' => $cedulaTitular,
                'empleado_titular' => $empleadoTitular,
                'nivel_academico_titular' => (string) ($f->tit_nivel_academico ?? ''),
                'foto_url_titular' => ExploradorArchivosService::resolverFotoPorCedula((int) $f->tit_cedula),
                'cedula_familiar' => $cedulaFamiliar,
                'nombre_familiar' => $nombreFamiliar,
                'nombre_completo' => $nombreFamiliar,
                'cedula' => $cedulaFamiliar,
                'cedula_num' => (int) $f->cedula,
                'parentesco_id' => $parId,
                'parentesco' => (string) $f->parentesco,
                'genero' => (string) $f->genero,
                'fecha_nacimiento' => $fechaNac,
                'edad' => $edad,
                'edad_texto' => $edadTexto,
                'tomo' => $tomo,
                'folio' => $folio,
                'tomo_folio' => $tomoFolio,
                'con_discapacidad' => $tieneDisc,
            ];
        }

        return [
            'data' => $data,
            'resumen' => [
                'total' => count($data),
                'hijos' => $hijos,
                'conyuge_padres' => $conyugePadres,
                'con_discapacidad' => $conDiscapacidad,
            ],
        ];
    }

    /**
     * Registra o actualiza un familiar validando estrictamente que pertenezca al empleado autenticado.
     *
     * @param array<string, mixed> $archivos
     * @return array<string, mixed>
     */
    public function guardarFamiliarPropio(int $empleadoId, ?int $familiaId, LimpiarInputs $input, array $archivos): array
    {
        if ($familiaId !== null && $familiaId > 0) {
            $familiar = FamiliaresModel::query()->with('persona')->find($familiaId);
            if (!$familiar instanceof FamiliaresModel) {
                throw new InvalidArgumentException('Familiar no encontrado.', 404);
            }
            if ((int) $familiar->empleado_id !== $empleadoId) {
                throw new InvalidArgumentException('No tienes permiso para modificar este familiar.', 403);
            }
            $datosForzados = array_merge($input->todo(), ['empleado_id' => $empleadoId]);

            return $this->familiaresService->actualizar($familiar, new LimpiarInputs($datosForzados), $archivos);
        }

        $datosForzados = array_merge($input->todo(), ['empleado_id' => $empleadoId]);

        return $this->familiaresService->registrar(new LimpiarInputs($datosForzados), $archivos);
    }
}

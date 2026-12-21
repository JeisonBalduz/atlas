<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Catalogos\CargoModel;
use App\Model\Catalogos\DepartamentosModel;
use App\Model\Catalogos\DependenciasModel;
use App\Model\Catalogos\EstatusModel;
use App\Model\Catalogos\TipoDocumentosModel;
use App\Model\Catalogos\TipoParentescoModel;
use App\Model\Personas\CarpetaArchivoModel;
use App\Model\Personas\CarpetaEmpleadoModel;
use App\Model\Personas\DocumentosModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\FamiliaresModel;
use App\Model\Personas\PersonasModel;
use App\Model\Seguridad\UsuariosModel;
use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Servicio para el Explorador de Archivos estilo Google Drive + agrupación Android:
 * perfiles, vista general de carpetas/grupos con peso total, árbol documental desempaquetado,
 * gestión de carpetas personalizadas, movimiento lógico de archivos y trazabilidad desde auditoría.
 */
final class ExploradorArchivosService
{
    /** @var list<string> */
    private const COLORES_PERMITIDOS = ['marca', 'grafito', 'sky', 'green', 'yellow', 'red'];

    public function __construct(
        private GestorDocumentos $gestor,
        private string $raizFotos = '',
    ) {
    }

    /**
     * Lista las carpetas raíz de los empleados registrados con conteo y peso total agrupado O(N) en BD.
     *
     * @return list<array{
     *     empleado_id: int,
     *     nombre_completo: string,
     *     cedula: string,
     *     cedula_numero: int,
     *     foto_url: ?string,
     *     estatus_actual: int,
     *     total_documentos: int,
     *     peso_total_bytes: int,
     *     carpeta_id: ?int
     * }>
     */
    public function raices(?string $busqueda = null, ?int $limite = null, int $offset = 0): array
    {
        $consulta = EmpleadosModel::query()
            ->toBase()
            ->join('personas', 'personas.persona_id', '=', 'empleados.persona_id')
            ->select([
                'empleados.empleado_id',
                'empleados.persona_id',
                'empleados.estatus_actual',
                'personas.primer_nombre',
                'personas.segundo_nombre',
                'personas.primer_apellido',
                'personas.segundo_apellido',
                'personas.nacionalidad',
                'personas.cedula',
            ]);

        $terminoLimpio = trim((string) ($busqueda ?? ''));
        if ($terminoLimpio !== '') {
            $conexion = $consulta->getConnection();
            $driver = $conexion instanceof Connection ? $conexion->getDriverName() : 'pgsql';
            $operadorLike = $driver === 'pgsql' ? 'ILIKE' : 'LIKE';
            $patron = '%' . $terminoLimpio . '%';
            $soloDigitos = preg_replace('/\D+/', '', $terminoLimpio) ?? '';
            $consulta->where(static function (QueryBuilder $subconsulta) use ($terminoLimpio, $soloDigitos, $patron, $operadorLike): void {
                if ($soloDigitos !== '' && (ctype_digit($terminoLimpio) || preg_match('/^[VEve]-?\d+$/', $terminoLimpio) === 1)) {
                    $subconsulta->where('personas.cedula', (int) $soloDigitos);
                } else {
                    $subconsulta->where('personas.primer_nombre', $operadorLike, $patron)
                        ->orWhere('personas.segundo_nombre', $operadorLike, $patron)
                        ->orWhere('personas.primer_apellido', $operadorLike, $patron)
                        ->orWhere('personas.segundo_apellido', $operadorLike, $patron)
                        ->orWhere('empleados.codigo_empleado', $operadorLike, $patron);
                    if ($soloDigitos !== '') {
                        $subconsulta->orWhere('personas.cedula', (int) $soloDigitos);
                    }
                }
            });
        }

        $consulta->orderBy('personas.primer_apellido')
            ->orderBy('personas.primer_nombre');

        if ($limite !== null && $limite > 0) {
            $consulta->limit($limite)->offset(max(0, $offset));
        }

        $filas = $consulta->get();
        if ($filas->isEmpty()) {
            return [];
        }

        $personaIds = [];
        $empleadoIds = [];
        foreach ($filas as $fila) {
            $personaId = (int) ($fila->persona_id ?? 0);
            $empleadoId = (int) ($fila->empleado_id ?? 0);
            if ($personaId > 0) {
                $personaIds[$personaId] = $personaId;
            }
            if ($empleadoId > 0) {
                $empleadoIds[$empleadoId] = $empleadoId;
            }
        }

        $statsPropios = [];
        if ($personaIds !== []) {
            $rowsPropios = DB::table('documentos')
                ->whereIn('persona_id', array_values($personaIds))
                ->selectRaw('persona_id, COUNT(*) AS total, COALESCE(SUM(tamano), 0) AS peso')
                ->groupBy('persona_id')
                ->get();
            foreach ($rowsPropios as $r) {
                $statsPropios[(int) $r->persona_id] = [
                    'total' => (int) ($r->total ?? 0),
                    'peso' => (int) ($r->peso ?? 0),
                ];
            }
        }

        $statsFamiliares = [];
        if ($empleadoIds !== []) {
            $rowsFam = DB::table('familiares')
                ->join('documentos', 'documentos.persona_id', '=', 'familiares.persona_id')
                ->whereIn('familiares.empleado_id', array_values($empleadoIds))
                ->selectRaw('familiares.empleado_id, COUNT(*) AS total, COALESCE(SUM(documentos.tamano), 0) AS peso')
                ->groupBy('familiares.empleado_id')
                ->get();
            foreach ($rowsFam as $r) {
                $statsFamiliares[(int) $r->empleado_id] = [
                    'total' => (int) ($r->total ?? 0),
                    'peso' => (int) ($r->peso ?? 0),
                ];
            }
        }

        $asignaciones = [];
        try {
            if ($empleadoIds !== []) {
                $asignaciones = DB::table('carpeta_empleado')
                    ->whereIn('empleado_id', array_values($empleadoIds))
                    ->pluck('carpeta_id', 'empleado_id')
                    ->all();
            }
        } catch (Throwable) {
            $asignaciones = [];
        }

        $salida = [];
        foreach ($filas as $fila) {
            $empleadoId = (int) ($fila->empleado_id ?? 0);
            $personaId = (int) ($fila->persona_id ?? 0);
            $nombre = CatalogosService::formatearNombre(
                (string) ($fila->primer_nombre ?? ''),
                (string) ($fila->segundo_nombre ?? ''),
                (string) ($fila->primer_apellido ?? ''),
                (string) ($fila->segundo_apellido ?? '')
            );
            $cedulaNum = (int) ($fila->cedula ?? 0);
            $cedula = CatalogosService::formatearCedula($fila->nacionalidad ?? 'V', $cedulaNum);
            $propio = $statsPropios[$personaId] ?? ['total' => 0, 'peso' => 0];
            $familiar = $statsFamiliares[$empleadoId] ?? ['total' => 0, 'peso' => 0];
            $carpetaAsignada = isset($asignaciones[$empleadoId]) ? (int) $asignaciones[$empleadoId] : null;

            $salida[] = [
                'empleado_id' => $empleadoId,
                'nombre_completo' => $nombre !== '' ? $nombre : 'Empleado #' . $empleadoId,
                'cedula' => $cedula,
                'cedula_numero' => $cedulaNum,
                'foto_url' => $this->resolverFotoUrl($cedulaNum),
                'estatus_actual' => (int) ($fila->estatus_actual ?? 0),
                'total_documentos' => $propio['total'] + $familiar['total'],
                'peso_total_bytes' => $propio['peso'] + $familiar['peso'],
                'carpeta_id' => $carpetaAsignada,
            ];
        }

        return $salida;
    }

    /**
     * Vista General estilo Google Drive + agrupación Android:
     * devuelve carpetas de grupo personalizadas, carpetas de trabajadores, breadcrumbs y resumen global.
     *
     * @return array<string, mixed>
     */
    public function vistaGeneral(?string $busqueda = null, ?int $carpetaPadreId = null): array
    {
        $todosTrabajadores = $this->raices(null);
        $mapaTrabajadores = [];
        $trabajadoresPorCarpeta = [];
        $totalDocsGlobal = 0;
        $pesoGlobal = 0;

        foreach ($todosTrabajadores as $t) {
            $empId = (int) $t['empleado_id'];
            $mapaTrabajadores[$empId] = $t;
            $claveCarpeta = $t['carpeta_id'] ?? 0;
            $trabajadoresPorCarpeta[$claveCarpeta][] = $t;
            $totalDocsGlobal += (int) $t['total_documentos'];
            $pesoGlobal += (int) $t['peso_total_bytes'];
        }

        $mapaGrupos = $this->cargarMapaCarpetasGenerales();

        if ($carpetaPadreId !== null && !isset($mapaGrupos[$carpetaPadreId])) {
            throw new InvalidArgumentException("La carpeta #{$carpetaPadreId} no existe.", 404);
        }

        // Calcular métricas recursivas y vista previa 2x2 estilo Android para cada grupo
        $hijosGrupo = [];
        foreach ($mapaGrupos as $cid => $g) {
            $pid = $g['carpeta_padre_id'] ?? 0;
            $hijosGrupo[$pid][] = $cid;
        }

        $metricasGrupo = [];
        $calcularMetricas = function (int $cid) use (&$calcularMetricas, &$metricasGrupo, $hijosGrupo, $trabajadoresPorCarpeta, $mapaGrupos): array {
            if (isset($metricasGrupo[$cid])) {
                return $metricasGrupo[$cid];
            }
            $docs = 0;
            $peso = 0;
            $trabajadoresCount = 0;
            $subgruposCount = 0;
            $previews = [];

            foreach ($trabajadoresPorCarpeta[$cid] ?? [] as $trab) {
                $docs += (int) $trab['total_documentos'];
                $peso += (int) $trab['peso_total_bytes'];
                $trabajadoresCount++;
                if (count($previews) < 4) {
                    $previews[] = [
                        'tipo' => 'trabajador',
                        'nombre' => (string) $trab['nombre_completo'],
                        'foto_url' => $trab['foto_url'],
                    ];
                }
            }

            foreach ($hijosGrupo[$cid] ?? [] as $subId) {
                $subgruposCount++;
                $sub = $calcularMetricas($subId);
                $docs += $sub['total_documentos'];
                $peso += $sub['peso_total_bytes'];
                $trabajadoresCount += $sub['total_trabajadores'];
                if (count($previews) < 4) {
                    $previews[] = [
                        'tipo' => 'grupo',
                        'nombre' => (string) ($mapaGrupos[$subId]['nombre'] ?? 'Carpeta'),
                        'foto_url' => null,
                    ];
                }
            }

            $metricasGrupo[$cid] = [
                'total_documentos' => $docs,
                'peso_total_bytes' => $peso,
                'total_trabajadores' => $trabajadoresCount,
                'total_subgrupos' => $subgruposCount,
                'total_elementos' => count($trabajadoresPorCarpeta[$cid] ?? []) + count($hijosGrupo[$cid] ?? []),
                'previews' => $previews,
            ];

            return $metricasGrupo[$cid];
        };

        foreach (array_keys($mapaGrupos) as $cid) {
            $calcularMetricas($cid);
        }

        // Enriquecer nombres de grupo en trabajadores
        foreach ($mapaTrabajadores as $empId => $trab) {
            $cid = $trab['carpeta_id'];
            $mapaTrabajadores[$empId]['carpeta_nombre'] = ($cid !== null && isset($mapaGrupos[$cid]))
                ? (string) $mapaGrupos[$cid]['nombre']
                : null;
        }

        $termino = mb_strtolower(trim((string) ($busqueda ?? '')), 'UTF-8');
        $gruposNivel = [];
        $trabajadoresNivel = [];

        if ($termino !== '') {
            // Búsqueda global en nombres de carpetas/grupos y en trabajadores (nombre o cédula)
            $digitos = preg_replace('/\D+/', '', $termino) ?? '';
            foreach ($mapaGrupos as $cid => $g) {
                if (mb_strpos(mb_strtolower((string) $g['nombre'], 'UTF-8'), $termino, 0, 'UTF-8') !== false) {
                    $gruposNivel[] = array_merge($g, $metricasGrupo[$cid]);
                }
            }
            foreach ($mapaTrabajadores as $t) {
                $nombreLow = mb_strtolower((string) $t['nombre_completo'], 'UTF-8');
                $cedLow = mb_strtolower((string) $t['cedula'], 'UTF-8');
                $coincide = mb_strpos($nombreLow, $termino, 0, 'UTF-8') !== false
                    || mb_strpos($cedLow, $termino, 0, 'UTF-8') !== false
                    || ($digitos !== '' && str_contains((string) $t['cedula_numero'], $digitos));
                if ($coincide) {
                    $trabajadoresNivel[] = $t;
                }
            }
        } else {
            $claveNivel = $carpetaPadreId ?? 0;
            foreach ($hijosGrupo[$claveNivel] ?? [] as $cid) {
                $gruposNivel[] = array_merge($mapaGrupos[$cid], $metricasGrupo[$cid]);
            }
            foreach ($trabajadoresPorCarpeta[$claveNivel] ?? [] as $t) {
                $empId = (int) $t['empleado_id'];
                $trabajadoresNivel[] = $mapaTrabajadores[$empId];
            }
        }

        // Breadcrumbs desde la raíz hasta carpetaPadreId
        $breadcrumbs = [];
        $cursorId = $carpetaPadreId;
        $guardia = 0;
        while ($cursorId !== null && isset($mapaGrupos[$cursorId]) && $guardia < 20) {
            array_unshift($breadcrumbs, [
                'carpeta_id' => $cursorId,
                'nombre' => (string) $mapaGrupos[$cursorId]['nombre'],
            ]);
            $cursorId = $mapaGrupos[$cursorId]['carpeta_padre_id'];
            $guardia++;
        }

        // Árbol plano de todos los grupos para modales de agrupación/movimiento
        $todosGrupos = [];
        $recorrerGrupos = function (int $padreId, int $nivel) use (&$recorrerGrupos, &$todosGrupos, $hijosGrupo, $mapaGrupos, $metricasGrupo): void {
            foreach ($hijosGrupo[$padreId] ?? [] as $cid) {
                $todosGrupos[] = [
                    'carpeta_id' => $cid,
                    'carpeta_padre_id' => $mapaGrupos[$cid]['carpeta_padre_id'],
                    'nombre' => (string) $mapaGrupos[$cid]['nombre'],
                    'nivel' => $nivel,
                    'total_elementos' => $metricasGrupo[$cid]['total_elementos'],
                    'peso_total_bytes' => $metricasGrupo[$cid]['peso_total_bytes'],
                ];
                $recorrerGrupos($cid, $nivel + 1);
            }
        };
        $recorrerGrupos(0, 0);

        $carpetaActual = $carpetaPadreId !== null && isset($mapaGrupos[$carpetaPadreId])
            ? array_merge($mapaGrupos[$carpetaPadreId], $metricasGrupo[$carpetaPadreId])
            : null;

        return [
            'carpeta_actual' => $carpetaActual,
            'breadcrumbs' => $breadcrumbs,
            'grupos' => $gruposNivel,
            'trabajadores' => $trabajadoresNivel,
            'todos_grupos' => $todosGrupos,
            'resumen' => [
                'total_trabajadores' => count($todosTrabajadores),
                'total_grupos' => count($mapaGrupos),
                'total_documentos' => $totalDocsGlobal,
                'peso_total_bytes' => $pesoGlobal,
            ],
        ];
    }

    /**
     * Datos del perfil del trabajador para la tarjeta superior del explorador.
     *
     * @return array{
     *     empleado_id: int,
     *     nombres: string,
     *     apellidos: string,
     *     nombre_completo: string,
     *     cedula: string,
     *     cargo: string,
     *     estatus: string,
     *     estatus_actual: int,
     *     departamento: string,
     *     dependencia: string,
     *     foto_url: ?string
     * }
     */
    public function perfilEmpleado(int $empleadoId): array
    {
        $empleado = EmpleadosModel::query()
            ->select([
                'empleado_id',
                'persona_id',
                'cargo_id',
                'departamento_id',
                'dependencia_id',
                'estatus_id',
                'estatus_actual',
            ])
            ->with([
                'persona:persona_id,primer_nombre,segundo_nombre,primer_apellido,segundo_apellido,nacionalidad,cedula',
                'cargo:cargo_id,cargo',
                'departamento:departamento_id,departamento',
                'dependencia:dependencia_id,dependencia',
                'estatus:estatus_id,estatus',
            ])
            ->find($empleadoId);

        $persona = $empleado instanceof EmpleadosModel ? $empleado->getRelationValue('persona') : null;
        if (!$empleado instanceof EmpleadosModel || !$persona instanceof PersonasModel) {
            throw new InvalidArgumentException('Trabajador no encontrado.', 404);
        }

        $cargo = $empleado->getRelationValue('cargo');
        $estatus = $empleado->getRelationValue('estatus');
        $departamento = $empleado->getRelationValue('departamento');
        $dependencia = $empleado->getRelationValue('dependencia');

        $nombres = CatalogosService::formatearNombre(
            (string) $persona->primer_nombre,
            (string) $persona->segundo_nombre,
            '',
            ''
        );
        $apellidos = CatalogosService::formatearNombre(
            '',
            '',
            (string) $persona->primer_apellido,
            (string) $persona->segundo_apellido
        );
        $cedulaNumero = (int) $persona->cedula;
        $cedula = CatalogosService::formatearCedula($persona->nacionalidad ?: 'V', $cedulaNumero);

        return [
            'empleado_id' => (int) $empleado->empleado_id,
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'nombre_completo' => trim("{$nombres} {$apellidos}"),
            'cedula' => $cedula,
            'cargo' => $cargo instanceof CargoModel ? (string) $cargo->cargo : 'Sin asignar',
            'estatus' => $estatus instanceof EstatusModel ? (string) $estatus->estatus : 'Sin definir',
            'estatus_actual' => (int) $empleado->estatus_actual,
            'departamento' => $departamento instanceof DepartamentosModel ? (string) $departamento->departamento : 'Sin asignar',
            'dependencia' => $dependencia instanceof DependenciasModel ? (string) $dependencia->dependencia : 'Sin asignar',
            'foto_url' => $this->resolverFotoUrl($cedulaNumero),
        ];
    }

    /**
     * Construye el árbol de subcarpetas y archivos de un empleado desde `documentos` y `carpetas_archivo`.
     * - Desempaqueta `personales`: las carpetas de documentos personales aparecen directamente afuera en el nivel raíz.
     * - Mantiene `Familiares` y `Expediente Médico` como carpetas estructuradas.
     * - Integra las carpetas y subcarpetas personalizadas del usuario con sus archivos reubicados.
     *
     * @return list<array<string, mixed>>
     */
    public function arbolEmpleado(int $empleadoId): array
    {
        $empleado = EmpleadosModel::query()
            ->with([
                'persona.documentos.tipoDocumento',
                'persona.documentos.subidoPor.empleado.persona',
                'persona.documentos.actualizadoPor.empleado.persona',
                'familiares.persona.documentos.tipoDocumento',
                'familiares.persona.documentos.subidoPor.empleado.persona',
                'familiares.persona.documentos.actualizadoPor.empleado.persona',
                'familiares.tipoParentesco',
            ])
            ->find($empleadoId);

        $personaTitular = $empleado instanceof EmpleadosModel ? $empleado->getRelationValue('persona') : null;
        if (!$empleado instanceof EmpleadosModel || !$personaTitular instanceof PersonasModel) {
            throw new InvalidArgumentException('Trabajador no encontrado.', 404);
        }

        // Cargar carpetas personalizadas del empleado
        $carpetasCustom = $this->cargarMapaCarpetasEmpleado($empleadoId);
        $docsPorCarpetaCustom = [];

        /** @var array<string, mixed> $raizAuto */
        $raizAuto = [];

        $procesarDoc = function (DocumentosModel $doc, ?string $etiquetaFamiliar = null) use (&$raizAuto, &$docsPorCarpetaCustom, $carpetasCustom): void {
            $cid = $doc->carpeta_id !== null ? (int) $doc->carpeta_id : null;
            if ($cid !== null && isset($carpetasCustom[$cid])) {
                $docsPorCarpetaCustom[$cid][] = $this->formatearArchivo($doc);
                return;
            }
            $this->insertarDocumentoEnArbol($raizAuto, $doc, $etiquetaFamiliar);
        };

        $docsTitular = $personaTitular->getRelationValue('documentos');
        if ($docsTitular instanceof EloquentCollection) {
            foreach ($docsTitular->sortBy('documentos_id') as $doc) {
                if ($doc instanceof DocumentosModel) {
                    $procesarDoc($doc);
                }
            }
        }

        $familiares = $empleado->getRelationValue('familiares');
        if ($familiares instanceof EloquentCollection) {
            foreach ($familiares as $familiar) {
                if (!$familiar instanceof FamiliaresModel) {
                    continue;
                }
                $personaFam = $familiar->getRelationValue('persona');
                if (!$personaFam instanceof PersonasModel) {
                    continue;
                }
                $tipoParentesco = $familiar->getRelationValue('tipoParentesco');
                $nombreFamiliar = CatalogosService::nombreCompletoPersona($personaFam);
                $parentesco = $tipoParentesco instanceof TipoParentescoModel ? trim((string) $tipoParentesco->parentesco) : '';
                $etiquetaFamiliar = $parentesco !== '' ? "{$nombreFamiliar} ({$parentesco})" : $nombreFamiliar;

                $docsFamiliar = $personaFam->getRelationValue('documentos');
                if (!$docsFamiliar instanceof EloquentCollection) {
                    continue;
                }
                foreach ($docsFamiliar->sortBy('documentos_id') as $doc) {
                    if ($doc instanceof DocumentosModel) {
                        $procesarDoc($doc, $etiquetaFamiliar);
                    }
                }
            }
        }

        $nodosPersonalizados = $this->construirArbolPersonalizado($carpetasCustom, $docsPorCarpetaCustom, null);
        $nodosAutomaticos = $this->normalizarHijos($raizAuto);

        return array_merge($nodosPersonalizados, $nodosAutomaticos);
    }

    /**
     * Payload completo para la vista vertical dedicada de un trabajador (`/archivos/empleado/{id}`).
     *
     * @return array<string, mixed>
     */
    public function expedienteDriveEmpleado(int $empleadoId): array
    {
        $perfil = $this->perfilEmpleado($empleadoId);
        $arbol = $this->arbolEmpleado($empleadoId);

        $totalArchivos = 0;
        $pesoTotal = 0;
        foreach ($arbol as $nodo) {
            if (($nodo['tipo'] ?? '') === 'carpeta') {
                $totalArchivos += (int) ($nodo['total_archivos'] ?? 0);
                $pesoTotal += (int) ($nodo['peso_total_bytes'] ?? 0);
            } else {
                $totalArchivos++;
                $pesoTotal += (int) ($nodo['tamano'] ?? 0);
            }
        }

        $breadcrumbs = $this->breadcrumbsEmpleadoEnGeneral($empleadoId);
        $destinos = $this->destinosMovimientoEmpleado($empleadoId);

        return [
            'perfil' => $perfil,
            'arbol' => $arbol,
            'destinos_movimiento' => $destinos,
            'breadcrumbs' => $breadcrumbs,
            'resumen' => [
                'total_archivos' => $totalArchivos,
                'peso_total_bytes' => $pesoTotal,
                'total_carpetas' => count(array_filter($arbol, static fn (array $n): bool => ($n['tipo'] ?? '') === 'carpeta')),
            ],
        ];
    }

    /**
     * Devuelve el árbol seleccionable de carpetas personalizadas del trabajador para el modal "Mover archivo".
     *
     * @return list<array<string, mixed>>
     */
    public function destinosMovimientoEmpleado(int $empleadoId): array
    {
        $carpetas = $this->cargarMapaCarpetasEmpleado($empleadoId);
        $hijosPorPadre = [];
        foreach ($carpetas as $cid => $c) {
            $pid = $c['carpeta_padre_id'] ?? 0;
            $hijosPorPadre[$pid][] = $cid;
        }

        $construir = function (int $padreId) use (&$construir, $hijosPorPadre, $carpetas): array {
            $lista = [];
            foreach ($hijosPorPadre[$padreId] ?? [] as $cid) {
                $lista[] = [
                    'carpeta_id' => $cid,
                    'carpeta_padre_id' => $carpetas[$cid]['carpeta_padre_id'],
                    'nombre' => (string) $carpetas[$cid]['nombre'],
                    'subcarpetas' => $construir($cid),
                ];
            }
            return $lista;
        };

        return $construir(0);
    }

    /**
     * Crea una nueva carpeta personalizada (en la Vista General o dentro del expediente de un empleado).
     *
     * @return array<string, mixed>
     */
    public function crearCarpeta(
        string $nombre,
        string $ambito,
        ?int $empleadoId = null,
        ?int $carpetaPadreId = null,
        ?int $usuarioId = null,
        string $color = 'marca'
    ): array {
        $nombreLimpio = trim($nombre);
        if ($nombreLimpio === '' || mb_strlen($nombreLimpio, 'UTF-8') > 120) {
            throw new InvalidArgumentException('El nombre de la carpeta debe tener entre 1 y 120 caracteres.', 422);
        }

        if (!in_array($ambito, ['general', 'empleado'], true)) {
            throw new InvalidArgumentException('Ámbito de carpeta inválido.', 422);
        }

        if ($ambito === 'general') {
            $empleadoId = null;
        } else {
            if ($empleadoId === null || $empleadoId <= 0 || !EmpleadosModel::query()->where('empleado_id', $empleadoId)->exists()) {
                throw new InvalidArgumentException('Trabajador no encontrado para crear la carpeta.', 404);
            }
        }

        if ($carpetaPadreId !== null) {
            $padre = CarpetaArchivoModel::query()->find($carpetaPadreId);
            if (!$padre instanceof CarpetaArchivoModel) {
                throw new InvalidArgumentException('La carpeta contenedora seleccionada no existe.', 404);
            }
            if ((string) $padre->ambito !== $ambito || ($padre->empleado_id !== null ? (int) $padre->empleado_id : null) !== $empleadoId) {
                throw new InvalidArgumentException('La carpeta padre no pertenece al mismo ámbito.', 422);
            }
        }

        $existeDuplicado = CarpetaArchivoModel::query()
            ->where('ambito', $ambito)
            ->when($empleadoId !== null, static fn ($q) => $q->where('empleado_id', $empleadoId), static fn ($q) => $q->whereNull('empleado_id'))
            ->when($carpetaPadreId !== null, static fn ($q) => $q->where('carpeta_padre_id', $carpetaPadreId), static fn ($q) => $q->whereNull('carpeta_padre_id'))
            ->whereRaw('LOWER(TRIM(nombre)) = LOWER(?)', [$nombreLimpio])
            ->exists();

        if ($existeDuplicado) {
            throw new InvalidArgumentException('Ya existe una carpeta con ese nombre en esta ubicación.', 409);
        }

        $colorValido = in_array($color, self::COLORES_PERMITIDOS, true) ? $color : 'marca';
        $ahora = new DateTimeImmutable();

        $carpeta = CarpetaArchivoModel::query()->create([
            'nombre' => $nombreLimpio,
            'ambito' => $ambito,
            'empleado_id' => $empleadoId,
            'carpeta_padre_id' => $carpetaPadreId,
            'color' => $colorValido,
            'creado_por_usuario_id' => $usuarioId,
            'actualizado_por_usuario_id' => $usuarioId,
            'fecha_creacion' => $ahora,
            'fecha_actualizacion' => $ahora,
        ]);

        return [
            'carpeta_id' => (int) $carpeta->carpeta_id,
            'nombre' => (string) $carpeta->nombre,
            'ambito' => (string) $carpeta->ambito,
            'empleado_id' => $carpeta->empleado_id !== null ? (int) $carpeta->empleado_id : null,
            'carpeta_padre_id' => $carpeta->carpeta_padre_id !== null ? (int) $carpeta->carpeta_padre_id : null,
            'color' => (string) $carpeta->color,
        ];
    }

    /**
     * Renombra y/o mueve una carpeta personalizada validando duplicados y prevención de ciclos.
     *
     * @return array<string, mixed>
     */
    public function actualizarCarpeta(
        int $carpetaId,
        ?string $nuevoNombre = null,
        bool $actualizarPadre = false,
        ?int $nuevoPadreId = null,
        ?int $usuarioId = null
    ): array {
        $carpeta = CarpetaArchivoModel::query()->find($carpetaId);
        if (!$carpeta instanceof CarpetaArchivoModel) {
            throw new InvalidArgumentException('La carpeta no existe.', 404);
        }

        $nombreDestino = $nuevoNombre !== null ? trim($nuevoNombre) : (string) $carpeta->nombre;
        if ($nombreDestino === '' || mb_strlen($nombreDestino, 'UTF-8') > 120) {
            throw new InvalidArgumentException('El nombre de la carpeta debe tener entre 1 y 120 caracteres.', 422);
        }

        $padreDestino = $actualizarPadre ? $nuevoPadreId : ($carpeta->carpeta_padre_id !== null ? (int) $carpeta->carpeta_padre_id : null);

        if ($padreDestino !== null) {
            if ($padreDestino === $carpetaId) {
                throw new InvalidArgumentException('Una carpeta no puede moverse dentro de sí misma.', 422);
            }
            $padre = CarpetaArchivoModel::query()->find($padreDestino);
            if (!$padre instanceof CarpetaArchivoModel) {
                throw new InvalidArgumentException('La carpeta destino no existe.', 404);
            }
            if ((string) $padre->ambito !== (string) $carpeta->ambito || $padre->empleado_id !== $carpeta->empleado_id) {
                throw new InvalidArgumentException('La carpeta destino pertenece a otro ámbito o trabajador.', 422);
            }

            // Prevención explícita de ciclos recorriendo ancestros
            $cursor = $padreDestino;
            $guardia = 0;
            while ($cursor !== null && $guardia < 50) {
                if ($cursor === $carpetaId) {
                    throw new InvalidArgumentException('No puedes mover una carpeta dentro de una de sus propias subcarpetas.', 422);
                }
                $ancestro = CarpetaArchivoModel::query()->select(['carpeta_id', 'carpeta_padre_id'])->find($cursor);
                $cursor = $ancestro instanceof CarpetaArchivoModel && $ancestro->carpeta_padre_id !== null
                    ? (int) $ancestro->carpeta_padre_id
                    : null;
                $guardia++;
            }
        }

        $empId = $carpeta->empleado_id !== null ? (int) $carpeta->empleado_id : null;
        $duplicado = CarpetaArchivoModel::query()
            ->where('carpeta_id', '!=', $carpetaId)
            ->where('ambito', (string) $carpeta->ambito)
            ->when($empId !== null, static fn ($q) => $q->where('empleado_id', $empId), static fn ($q) => $q->whereNull('empleado_id'))
            ->when($padreDestino !== null, static fn ($q) => $q->where('carpeta_padre_id', $padreDestino), static fn ($q) => $q->whereNull('carpeta_padre_id'))
            ->whereRaw('LOWER(TRIM(nombre)) = LOWER(?)', [$nombreDestino])
            ->exists();

        if ($duplicado) {
            throw new InvalidArgumentException('Ya existe otra carpeta con ese nombre en el destino.', 409);
        }

        $carpeta->nombre = $nombreDestino;
        if ($actualizarPadre) {
            $carpeta->carpeta_padre_id = $padreDestino;
        }
        if ($usuarioId !== null) {
            $carpeta->actualizado_por_usuario_id = $usuarioId;
        }
        $carpeta->fecha_actualizacion = new DateTimeImmutable();
        $carpeta->save();

        return [
            'carpeta_id' => (int) $carpeta->carpeta_id,
            'nombre' => (string) $carpeta->nombre,
            'carpeta_padre_id' => $carpeta->carpeta_padre_id !== null ? (int) $carpeta->carpeta_padre_id : null,
        ];
    }

    /**
     * Elimina una carpeta personalizada sin borrar ningún documento físico ni registro documental:
     * los archivos regresan a la carpeta padre (o a su carpeta por tipo) y los empleados agrupados vuelven al nivel padre.
     */
    public function eliminarCarpeta(int $carpetaId, ?int $usuarioId = null): void
    {
        $carpeta = CarpetaArchivoModel::query()->find($carpetaId);
        if (!$carpeta instanceof CarpetaArchivoModel) {
            throw new InvalidArgumentException('La carpeta no existe.', 404);
        }

        $padreId = $carpeta->carpeta_padre_id !== null ? (int) $carpeta->carpeta_padre_id : null;

        DB::connection()->transaction(static function () use ($carpeta, $carpetaId, $padreId, $usuarioId): void {
            // Reubicar subcarpetas directas hacia el padre para no perderlas
            CarpetaArchivoModel::query()
                ->where('carpeta_padre_id', $carpetaId)
                ->update([
                    'carpeta_padre_id' => $padreId,
                    'actualizado_por_usuario_id' => $usuarioId,
                    'fecha_actualizacion' => new DateTimeImmutable(),
                ]);

            // Reubicar documentos de esta carpeta al padre (o null = carpeta automática original)
            DocumentosModel::query()
                ->where('carpeta_id', $carpetaId)
                ->update([
                    'carpeta_id' => $padreId,
                    'actualizado_por_usuario_id' => $usuarioId,
                    'fecha_actualizacion' => new DateTimeImmutable(),
                ]);

            // Reubicar trabajadores agrupados (si tiene padre, suben al padre; si no, vuelven a la raíz)
            if ($padreId !== null) {
                CarpetaEmpleadoModel::query()
                    ->where('carpeta_id', $carpetaId)
                    ->update([
                        'carpeta_id' => $padreId,
                        'asignado_por_usuario_id' => $usuarioId,
                        'fecha_asignacion' => new DateTimeImmutable(),
                    ]);
            } else {
                CarpetaEmpleadoModel::query()->where('carpeta_id', $carpetaId)->delete();
            }

            $carpeta->delete();
        });
    }

    /**
     * Agrupa uno o varios trabajadores dentro de un grupo existente, crea un nuevo grupo estilo Android,
     * o los devuelve a la raíz general (`$carpetaDestinoId === null` sin `$nombreNuevoGrupo`).
     *
     * @param list<int> $empleadoIds
     * @return array<string, mixed>
     */
    public function agruparEmpleados(
        array $empleadoIds,
        ?int $carpetaDestinoId = null,
        ?string $nombreNuevoGrupo = null,
        ?int $carpetaPadreId = null,
        ?int $usuarioId = null
    ): array {
        $idsLimpios = array_values(array_unique(array_filter(array_map('intval', $empleadoIds), static fn (int $id): bool => $id > 0)));
        if ($idsLimpios === []) {
            throw new InvalidArgumentException('Debe indicar al menos un trabajador para agrupar.', 422);
        }

        $existentes = EmpleadosModel::query()->whereIn('empleado_id', $idsLimpios)->pluck('empleado_id')->all();
        if (count($existentes) !== count($idsLimpios)) {
            throw new InvalidArgumentException('Uno o más trabajadores seleccionados no existen.', 404);
        }

        return DB::connection()->transaction(function () use ($idsLimpios, $carpetaDestinoId, $nombreNuevoGrupo, $carpetaPadreId, $usuarioId): array {
            $grupoCreado = null;
            $destinoId = $carpetaDestinoId;

            $nombreGrupo = trim((string) ($nombreNuevoGrupo ?? ''));
            if ($destinoId === null && $nombreGrupo !== '') {
                $grupoCreado = $this->crearCarpeta($nombreGrupo, 'general', null, $carpetaPadreId, $usuarioId);
                $destinoId = (int) $grupoCreado['carpeta_id'];
            }

            if ($destinoId === null) {
                // Sacar a la raíz del Archivo General
                CarpetaEmpleadoModel::query()->whereIn('empleado_id', $idsLimpios)->delete();
                return [
                    'carpeta_id' => null,
                    'grupo' => null,
                    'empleados_actualizados' => $idsLimpios,
                ];
            }

            $carpeta = CarpetaArchivoModel::query()->find($destinoId);
            if (!$carpeta instanceof CarpetaArchivoModel || (string) $carpeta->ambito !== 'general') {
                throw new InvalidArgumentException('La carpeta de grupo destino no existe o no es de ámbito general.', 404);
            }

            $ahora = new DateTimeImmutable();
            foreach ($idsLimpios as $idx => $empId) {
                $asignacion = CarpetaEmpleadoModel::query()->where('empleado_id', $empId)->first();
                if ($asignacion instanceof CarpetaEmpleadoModel) {
                    $asignacion->carpeta_id = $destinoId;
                    $asignacion->orden = $idx;
                    $asignacion->asignado_por_usuario_id = $usuarioId;
                    $asignacion->fecha_asignacion = $ahora;
                    $asignacion->save();
                } else {
                    CarpetaEmpleadoModel::query()->create([
                        'carpeta_id' => $destinoId,
                        'empleado_id' => $empId,
                        'orden' => $idx,
                        'asignado_por_usuario_id' => $usuarioId,
                        'fecha_asignacion' => $ahora,
                    ]);
                }
            }

            return [
                'carpeta_id' => $destinoId,
                'grupo' => $grupoCreado ?? [
                    'carpeta_id' => (int) $carpeta->carpeta_id,
                    'nombre' => (string) $carpeta->nombre,
                ],
                'empleados_actualizados' => $idsLimpios,
            ];
        });
    }

    /**
     * Mueve lógicamente un documento a una carpeta/subcarpeta personalizada del mismo trabajador
     * o lo devuelve a su carpeta automática por tipo (`$carpetaDestinoId === null`).
     *
     * @return array<string, mixed>
     */
    public function moverDocumento(int $documentoId, ?int $carpetaDestinoId, ?int $usuarioId = null): array
    {
        $documento = DocumentosModel::query()->find($documentoId);
        if (!$documento instanceof DocumentosModel) {
            throw new InvalidArgumentException('Documento no encontrado.', 404);
        }

        $empleadoId = $this->resolverEmpleadoIdDeDocumento($documento);
        if ($empleadoId === null) {
            throw new InvalidArgumentException('No se pudo determinar el trabajador propietario del documento.', 422);
        }

        if ($carpetaDestinoId !== null) {
            $carpeta = CarpetaArchivoModel::query()->find($carpetaDestinoId);
            if (!$carpeta instanceof CarpetaArchivoModel) {
                throw new InvalidArgumentException('La carpeta destino no existe.', 404);
            }
            if ((string) $carpeta->ambito !== 'empleado' || (int) $carpeta->empleado_id !== $empleadoId) {
                throw new InvalidArgumentException('La carpeta destino debe pertenecer al expediente de este mismo trabajador.', 422);
            }
        }

        $documento->carpeta_id = $carpetaDestinoId;
        if ($usuarioId !== null) {
            $documento->actualizado_por_usuario_id = $usuarioId;
        }
        $documento->fecha_actualizacion = new DateTimeImmutable();
        $documento->save();

        return [
            'documentos_id' => (int) $documento->documentos_id,
            'empleado_id' => $empleadoId,
            'carpeta_id' => $carpetaDestinoId,
            'nombre' => (string) $documento->nombre_original,
        ];
    }

    /**
     * Genera un archivo ZIP temporal con todos los documentos físicos disponibles del trabajador
     * organizados exactamente según su estructura actual de carpetas y subcarpetas, más un resumen TXT.
     *
     * @return array{ruta_temporal: string, nombre_descarga: string, total_archivos: int}
     */
    public function generarZipExpediente(int $empleadoId): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión ZIP de PHP no está habilitada en el servidor.', 500);
        }

        $perfil = $this->perfilEmpleado($empleadoId);
        $arbol = $this->arbolEmpleado($empleadoId);

        $tmpZip = tempnam(sys_get_temp_dir(), 'atlas_zip_');
        if ($tmpZip === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal para la compresión.', 500);
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpZip, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($tmpZip);
            throw new RuntimeException('No se pudo inicializar el paquete ZIP del expediente.', 500);
        }

        $usados = [];
        $agregados = 0;
        $faltantes = 0;
        $inventario = [];

        $sanitizarSegmento = static function (string $texto, string $respaldo = 'Carpeta'): string {
            $limpio = preg_replace('/[<>:"\/\\\\|?*\x00-\x1F]+/', '_', trim($texto)) ?? '';
            $limpio = trim($limpio, ". \t\n\r\0\x0B");
            return $limpio !== '' ? mb_substr($limpio, 0, 90, 'UTF-8') : $respaldo;
        };

        $rutaUnica = static function (string $rutaPropuesta) use (&$usados): string {
            $clave = mb_strtolower($rutaPropuesta, 'UTF-8');
            if (!isset($usados[$clave])) {
                $usados[$clave] = 1;
                return $rutaPropuesta;
            }
            $info = pathinfo($rutaPropuesta);
            $dir = isset($info['dirname']) && $info['dirname'] !== '.' ? $info['dirname'] . '/' : '';
            $base = $info['filename'] ?? 'archivo';
            $ext = isset($info['extension']) && $info['extension'] !== '' ? '.' . $info['extension'] : '';
            $n = ++$usados[$clave];
            $candidato = "{$dir}{$base} ({$n}){$ext}";
            while (isset($usados[mb_strtolower($candidato, 'UTF-8')])) {
                $n++;
                $candidato = "{$dir}{$base} ({$n}){$ext}";
            }
            $usados[mb_strtolower($candidato, 'UTF-8')] = 1;
            return $candidato;
        };

        $recorrer = function (array $nodos, string $prefijo) use (
            &$recorrer,
            &$agregados,
            &$faltantes,
            &$inventario,
            $zip,
            $sanitizarSegmento,
            $rutaUnica
        ): void {
            foreach ($nodos as $nodo) {
                if (!is_array($nodo)) {
                    continue;
                }
                if (($nodo['tipo'] ?? '') === 'carpeta') {
                    $seg = $sanitizarSegmento((string) ($nodo['etiqueta'] ?? ($nodo['nombre'] ?? 'Carpeta')));
                    $nuevaRuta = $prefijo !== '' ? "{$prefijo}/{$seg}" : $seg;
                    $hijos = is_array($nodo['hijos'] ?? null) ? $nodo['hijos'] : [];
                    if ($hijos === []) {
                        $zip->addEmptyDir($nuevaRuta);
                    } else {
                        $recorrer($hijos, $nuevaRuta);
                    }
                    continue;
                }

                $docId = (int) ($nodo['documentos_id'] ?? 0);
                if ($docId <= 0) {
                    continue;
                }
                $doc = DocumentosModel::query()->find($docId);
                if (!$doc instanceof DocumentosModel) {
                    continue;
                }

                $nombreArchivo = $sanitizarSegmento((string) ($nodo['nombre'] ?? $doc->nombre_original), "documento_{$docId}.pdf");
                $destino = $rutaUnica($prefijo !== '' ? "{$prefijo}/{$nombreArchivo}" : $nombreArchivo);

                try {
                    $rutaAbs = $this->gestor->rutaAbsoluta($doc);
                    if ($zip->addFile($rutaAbs, $destino)) {
                        $agregados++;
                        $inventario[] = "[OK] {$destino} (" . (int) $doc->tamano . ' bytes)';
                    }
                } catch (Throwable) {
                    $faltantes++;
                    $inventario[] = "[NO DISPONIBLE EN DISCO] {$destino}";
                }
            }
        };

        $recorrer($arbol, '');

        $lineasResumen = [
            'INSTITUTO NACIONAL DE CAPACITACIÓN Y EDUCACIÓN SOCIALISTA (INCES)',
            'EXPORTACIÓN DE EXPEDIENTE DIGITAL DEL TRABAJADOR',
            str_repeat('=', 66),
            'Trabajador:   ' . ($perfil['nombre_completo'] ?? ''),
            'Cédula:       ' . ($perfil['cedula'] ?? ''),
            'Cargo:        ' . ($perfil['cargo'] ?? ''),
            'Departamento: ' . ($perfil['departamento'] ?? ''),
            'Dependencia:  ' . ($perfil['dependencia'] ?? ''),
            'Estatus:      ' . ($perfil['estatus'] ?? ''),
            'Exportado el: ' . (new DateTimeImmutable())->format('d/m/Y H:i:s'),
            'Archivos incluidos: ' . $agregados . ($faltantes > 0 ? " ({$faltantes} no disponibles en disco)" : ''),
            str_repeat('-', 66),
            'CONTENIDO DEL ARCHIVO:',
        ];
        if ($inventario === []) {
            $lineasResumen[] = '(Este trabajador aún no tiene documentos físicos cargados)';
        } else {
            foreach ($inventario as $itemInv) {
                $lineasResumen[] = ' - ' . $itemInv;
            }
        }

        $zip->addFromString('RESUMEN_EXPEDIENTE.txt', implode("\r\n", $lineasResumen) . "\r\n");
        $zip->close();

        $cedulaLimpia = preg_replace('/[^A-Za-z0-9_-]+/', '', (string) ($perfil['cedula'] ?? 'EMP')) ?: 'EMP';
        $nombreLimpio = preg_replace('/[^A-Za-z0-9_-]+/', '_', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) ($perfil['nombre_completo'] ?? 'Trabajador')) ?: 'Trabajador');
        $nombreLimpio = trim((string) $nombreLimpio, '_');
        if ($nombreLimpio === '') {
            $nombreLimpio = 'Trabajador_' . $empleadoId;
        }
        $nombreDescarga = sprintf('Expediente_%s_%s.zip', $cedulaLimpia, substr($nombreLimpio, 0, 50));

        return [
            'ruta_temporal' => $tmpZip,
            'nombre_descarga' => $nombreDescarga,
            'total_archivos' => $agregados,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function cargarMapaCarpetasGenerales(): array
    {
        try {
            $filas = DB::table('carpetas_archivo')
                ->leftJoin('usuarios AS uc', 'uc.usuario_id', '=', 'carpetas_archivo.creado_por_usuario_id')
                ->leftJoin('usuarios AS ue', 'ue.usuario_id', '=', 'carpetas_archivo.actualizado_por_usuario_id')
                ->where('carpetas_archivo.ambito', 'general')
                ->orderBy('carpetas_archivo.nombre')
                ->get([
                    'carpetas_archivo.carpeta_id',
                    'carpetas_archivo.nombre',
                    'carpetas_archivo.carpeta_padre_id',
                    'carpetas_archivo.color',
                    'carpetas_archivo.fecha_creacion',
                    'carpetas_archivo.fecha_actualizacion',
                    'uc.nombre_usuario AS creado_por',
                    'ue.nombre_usuario AS actualizado_por',
                ]);

            $mapa = [];
            foreach ($filas as $f) {
                $cid = (int) $f->carpeta_id;
                $mapa[$cid] = [
                    'carpeta_id' => $cid,
                    'nombre' => (string) $f->nombre,
                    'carpeta_padre_id' => $f->carpeta_padre_id !== null ? (int) $f->carpeta_padre_id : null,
                    'color' => (string) ($f->color ?: 'marca'),
                    'creado_por' => $f->creado_por !== null ? (string) $f->creado_por : null,
                    'actualizado_por' => $f->actualizado_por !== null ? (string) $f->actualizado_por : null,
                    'fecha_creacion' => (string) ($f->fecha_creacion ?? ''),
                    'fecha_actualizacion' => (string) ($f->fecha_actualizacion ?? ''),
                ];
            }

            return $mapa;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function cargarMapaCarpetasEmpleado(int $empleadoId): array
    {
        try {
            $filas = DB::table('carpetas_archivo')
                ->leftJoin('usuarios AS uc', 'uc.usuario_id', '=', 'carpetas_archivo.creado_por_usuario_id')
                ->leftJoin('usuarios AS ue', 'ue.usuario_id', '=', 'carpetas_archivo.actualizado_por_usuario_id')
                ->where('carpetas_archivo.ambito', 'empleado')
                ->where('carpetas_archivo.empleado_id', $empleadoId)
                ->orderBy('carpetas_archivo.nombre')
                ->get([
                    'carpetas_archivo.carpeta_id',
                    'carpetas_archivo.nombre',
                    'carpetas_archivo.carpeta_padre_id',
                    'carpetas_archivo.color',
                    'carpetas_archivo.fecha_creacion',
                    'carpetas_archivo.fecha_actualizacion',
                    'uc.nombre_usuario AS creado_por',
                    'ue.nombre_usuario AS actualizado_por',
                ]);

            $mapa = [];
            foreach ($filas as $f) {
                $cid = (int) $f->carpeta_id;
                $mapa[$cid] = [
                    'carpeta_id' => $cid,
                    'nombre' => (string) $f->nombre,
                    'carpeta_padre_id' => $f->carpeta_padre_id !== null ? (int) $f->carpeta_padre_id : null,
                    'color' => (string) ($f->color ?: 'marca'),
                    'creado_por' => $f->creado_por !== null ? (string) $f->creado_por : null,
                    'actualizado_por' => $f->actualizado_por !== null ? (string) $f->actualizado_por : null,
                    'fecha_creacion' => (string) ($f->fecha_creacion ?? ''),
                    'fecha_actualizacion' => (string) ($f->fecha_actualizacion ?? ''),
                ];
            }

            return $mapa;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param array<int, array<string, mixed>> $carpetasCustom
     * @param array<int, list<array<string, mixed>>> $docsPorCarpeta
     * @return list<array<string, mixed>>
     */
    private function construirArbolPersonalizado(array $carpetasCustom, array $docsPorCarpeta, ?int $padreId): array
    {
        $resultado = [];
        foreach ($carpetasCustom as $cid => $carpeta) {
            if ($carpeta['carpeta_padre_id'] !== $padreId) {
                continue;
            }
            $subcarpetas = $this->construirArbolPersonalizado($carpetasCustom, $docsPorCarpeta, $cid);
            $archivos = $docsPorCarpeta[$cid] ?? [];
            $hijos = array_merge($subcarpetas, $archivos);

            $totalArchivos = count($archivos);
            $pesoTotal = 0;
            foreach ($archivos as $a) {
                $pesoTotal += (int) ($a['tamano'] ?? 0);
            }
            foreach ($subcarpetas as $sc) {
                $totalArchivos += (int) ($sc['total_archivos'] ?? 0);
                $pesoTotal += (int) ($sc['peso_total_bytes'] ?? 0);
            }

            $resultado[] = [
                'tipo' => 'carpeta',
                'es_personalizada' => true,
                'carpeta_id' => $cid,
                'carpeta_padre_id' => $padreId,
                'nombre' => (string) $carpeta['nombre'],
                'etiqueta' => (string) $carpeta['nombre'],
                'color' => (string) ($carpeta['color'] ?? 'marca'),
                'creado_por' => $carpeta['creado_por'],
                'actualizado_por' => $carpeta['actualizado_por'],
                'fecha_creacion' => $carpeta['fecha_creacion'],
                'fecha_actualizacion' => $carpeta['fecha_actualizacion'],
                'total_archivos' => $totalArchivos,
                'peso_total_bytes' => $pesoTotal,
                'hijos' => $hijos,
            ];
        }

        return $resultado;
    }

    /**
     * @param array<string, mixed> $raiz
     */
    private function insertarDocumentoEnArbol(
        array &$raiz,
        DocumentosModel $doc,
        ?string $etiquetaFamiliar = null
    ): void {
        $rutaLimpia = trim(str_replace('\\', '/', (string) $doc->ruta), '/');
        $segmentos = array_values(array_filter(explode('/', $rutaLimpia), static fn (string $segmentoRuta): bool => $segmentoRuta !== ''));

        if (count($segmentos) >= 2) {
            array_shift($segmentos); // Carpeta raíz del empleado
            array_pop($segmentos);   // Nombre físico del archivo
        } else {
            $segmentos = [];
        }

        // Desempaquetar 'personales': las carpetas de cada documento personal salen directamente afuera en nivel raíz
        if ($segmentos !== [] && $segmentos[0] === 'personales') {
            array_shift($segmentos);
        }

        if ($segmentos === []) {
            $tipoDoc = $doc->getRelationValue('tipoDocumento');
            $tipoNombre = $tipoDoc instanceof TipoDocumentosModel ? trim((string) $tipoDoc->tipo_documentos) : '';
            $segmentos = [$tipoNombre !== '' ? $tipoNombre : 'otros-documentos'];
        }

        $cursor = &$raiz;
        $totalSeg = count($segmentos);

        foreach ($segmentos as $indice => $seg) {
            if (!isset($cursor[$seg]) || !is_array($cursor[$seg])) {
                $cursor[$seg] = [
                    'tipo' => 'carpeta',
                    'nombre' => $seg,
                    'etiqueta' => $this->etiquetaCarpeta($seg, $indice, $totalSeg, $doc, $etiquetaFamiliar),
                    'carpetas' => [],
                    'archivos' => [],
                ];
            }

            if ($indice === $totalSeg - 1) {
                $cursor[$seg]['archivos'][] = $this->formatearArchivo($doc);
            } else {
                $cursor = &$cursor[$seg]['carpetas'];
            }
        }
    }

    private function etiquetaCarpeta(
        string $segmento,
        int $indice,
        int $totalSeg,
        DocumentosModel $doc,
        ?string $etiquetaFamiliar
    ): string {
        if ($segmento === 'familiares') {
            return 'Familiares';
        }
        if ($segmento === 'expediente-medico') {
            return 'Expediente Médico';
        }
        if ($indice === $totalSeg - 1) {
            $tipoDoc = $doc->getRelationValue('tipoDocumento');
            $tipo = $tipoDoc instanceof TipoDocumentosModel ? trim((string) $tipoDoc->tipo_documentos) : '';
            if ($tipo !== '') {
                return $tipo;
            }
        }
        if ($etiquetaFamiliar !== null && preg_match('/-P\d+$/', $segmento) === 1) {
            return $etiquetaFamiliar;
        }

        return $segmento;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatearArchivo(DocumentosModel $doc): array
    {
        $existe = false;
        try {
            $this->gestor->rutaAbsoluta($doc);
            $existe = true;
        } catch (Throwable) {
            $existe = false;
        }

        $id = (int) $doc->documentos_id;
        $tipoDoc = $doc->getRelationValue('tipoDocumento');
        $subidoPor = $this->nombreUsuarioRelacion($doc->getRelationValue('subidoPor'));
        $actualizadoPor = $this->nombreUsuarioRelacion($doc->getRelationValue('actualizadoPor'));

        return [
            'tipo' => 'archivo',
            'documentos_id' => $id,
            'carpeta_id' => $doc->carpeta_id !== null ? (int) $doc->carpeta_id : null,
            'nombre' => (string) $doc->nombre_original,
            'tipo_documento' => $tipoDoc instanceof TipoDocumentosModel ? trim((string) $tipoDoc->tipo_documentos) : '',
            'formato' => strtolower((string) $doc->formato),
            'tamano' => (int) $doc->tamano,
            'fecha_subida' => $doc->fecha_subida?->format('Y-m-d H:i:s'),
            'fecha_actualizacion' => $doc->fecha_actualizacion?->format('Y-m-d H:i:s'),
            'subido_por' => $subidoPor,
            'actualizado_por' => $actualizadoPor,
            'estatus_documento' => (string) ($doc->estatus_documento ?? 'Vigente'),
            'existe' => $existe,
            'url_ver' => '/documentos/' . $id,
            'url_descargar' => '/documentos/' . $id . '?descargar=1',
        ];
    }

    private function nombreUsuarioRelacion(mixed $usuario): ?string
    {
        if (!$usuario instanceof UsuariosModel) {
            return null;
        }
        $username = trim((string) ($usuario->nombre_usuario ?? ''));
        $empleado = $usuario->getRelationValue('empleado');
        $persona = $empleado instanceof EmpleadosModel ? $empleado->getRelationValue('persona') : null;
        if ($persona instanceof PersonasModel) {
            $nombre = trim(((string) $persona->primer_nombre) . ' ' . ((string) $persona->primer_apellido));
            if ($nombre !== '' && $username !== '') {
                return "{$nombre} (@{$username})";
            }
            if ($nombre !== '') {
                return $nombre;
            }
        }

        return $username !== '' ? "@{$username}" : null;
    }

    /**
     * @param array<string, mixed> $mapaCarpetas
     * @return list<array<string, mixed>>
     */
    private function normalizarHijos(array $mapaCarpetas): array
    {
        $resultado = [];
        foreach ($mapaCarpetas as $nodo) {
            if (!is_array($nodo)) {
                continue;
            }
            $subcarpetas = $this->normalizarHijos($nodo['carpetas'] ?? []);
            $archivos = is_array($nodo['archivos'] ?? null) ? $nodo['archivos'] : [];
            $hijos = array_merge($subcarpetas, $archivos);

            $totalArchivos = count($archivos);
            $pesoTotal = 0;
            foreach ($archivos as $a) {
                $pesoTotal += (int) ($a['tamano'] ?? 0);
            }
            foreach ($subcarpetas as $sc) {
                $totalArchivos += (int) ($sc['total_archivos'] ?? 0);
                $pesoTotal += (int) ($sc['peso_total_bytes'] ?? 0);
            }

            $resultado[] = [
                'tipo' => 'carpeta',
                'es_personalizada' => false,
                'carpeta_id' => null,
                'carpeta_padre_id' => null,
                'nombre' => (string) ($nodo['nombre'] ?? ''),
                'etiqueta' => (string) ($nodo['etiqueta'] ?? ''),
                'total_archivos' => $totalArchivos,
                'peso_total_bytes' => $pesoTotal,
                'hijos' => $hijos,
            ];
        }

        return $resultado;
    }

    /**
     * @return list<array{carpeta_id: int, nombre: string}>
     */
    private function breadcrumbsEmpleadoEnGeneral(int $empleadoId): array
    {
        try {
            $asig = CarpetaEmpleadoModel::query()->where('empleado_id', $empleadoId)->first();
            if (!$asig instanceof CarpetaEmpleadoModel) {
                return [];
            }
            $mapa = $this->cargarMapaCarpetasGenerales();
            $ruta = [];
            $cursor = (int) $asig->carpeta_id;
            $guardia = 0;
            while ($cursor !== null && isset($mapa[$cursor]) && $guardia < 20) {
                array_unshift($ruta, [
                    'carpeta_id' => $cursor,
                    'nombre' => (string) $mapa[$cursor]['nombre'],
                ]);
                $cursor = $mapa[$cursor]['carpeta_padre_id'];
                $guardia++;
            }

            return $ruta;
        } catch (Throwable) {
            return [];
        }
    }

    private function resolverEmpleadoIdDeDocumento(DocumentosModel $documento): ?int
    {
        $personaId = (int) $documento->persona_id;
        $emp = EmpleadosModel::query()->where('persona_id', $personaId)->first(['empleado_id']);
        if ($emp instanceof EmpleadosModel) {
            return (int) $emp->empleado_id;
        }
        $fam = FamiliaresModel::query()->where('persona_id', $personaId)->first(['empleado_id']);
        if ($fam instanceof FamiliaresModel) {
            return (int) $fam->empleado_id;
        }

        return null;
    }

    /**
     * Caché en memoria por petición de archivos `.webp` indexados por cédula.
     * @var array<string, array<int, string>>
     */
    private static array $cacheFotosPorDirectorio = [];

    /**
     * Resuelve de forma estática la URL pública `/photo/{cedula}.webp` en memoria O(1) tras un único escaneo de carpeta.
     */
    public static function resolverFotoPorCedula(int|string $cedula, ?string $raizFotos = null): ?string
    {
        $digitos = preg_replace('/\D+/', '', (string) $cedula);
        if ($digitos === null || $digitos === '') {
            return null;
        }
        $cedulaEntera = (int) $digitos;
        if ($cedulaEntera <= 0) {
            return null;
        }

        $directorio = $raizFotos !== null && $raizFotos !== ''
            ? $raizFotos
            : dirname(__DIR__, 2) . '/app/storage/photos';
        $base = rtrim($directorio, '/\\');
        if ($base === '' || !is_dir($base)) {
            return null;
        }

        if (!isset(self::$cacheFotosPorDirectorio[$base])) {
            $mapa = [];
            $entradas = @scandir($base);
            if (is_array($entradas)) {
                foreach ($entradas as $archivo) {
                    if ($archivo === '.' || $archivo === '..') {
                        continue;
                    }
                    if (preg_match('/^(\d+)\.webp$/i', $archivo, $coincidencias) === 1) {
                        $mapa[(int) $coincidencias[1]] = "/photo/{$archivo}";
                    }
                }
            }
            self::$cacheFotosPorDirectorio[$base] = $mapa;
        }

        return self::$cacheFotosPorDirectorio[$base][$cedulaEntera] ?? null;
    }

    private function resolverFotoUrl(int $cedula): ?string
    {
        return self::resolverFotoPorCedula($cedula, $this->raizFotos);
    }
}

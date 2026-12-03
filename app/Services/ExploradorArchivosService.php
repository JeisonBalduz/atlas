<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Catalogos\CargoModel;
use App\Model\Catalogos\DepartamentosModel;
use App\Model\Catalogos\DependenciasModel;
use App\Model\Catalogos\EstatusModel;
use App\Model\Catalogos\TipoDocumentosModel;
use App\Model\Catalogos\TipoParentescoModel;
use App\Model\Personas\DocumentosModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\FamiliaresModel;
use App\Model\Personas\PersonasModel;
use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use InvalidArgumentException;
use Throwable;

/**
 * Servicio para el Explorador de Archivos: perfiles, carpetas raíz y árbol documental desde BD.
 */
final class ExploradorArchivosService
{
    public function __construct(
        private GestorDocumentos $gestor,
        private string $raizFotos = '',
    ) {
    }

    /**
     * Lista las carpetas raíz de los empleados registrados con conteo agrupado O(N) en BD.
     *
     * @return list<array{empleado_id: int, nombre_completo: string, cedula: string, cedula_numero: int, foto_url: ?string, estatus_actual: int, total_documentos: int}>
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
            $consulta->where(static function (QueryBuilder $subconsulta) use ($terminoLimpio, $patron, $operadorLike): void {
                if (ctype_digit($terminoLimpio)) {
                    $subconsulta->where('personas.cedula', (int) $terminoLimpio);
                } else {
                    $subconsulta->where('personas.primer_nombre', $operadorLike, $patron)
                        ->orWhere('personas.primer_apellido', $operadorLike, $patron)
                        ->orWhere('empleados.codigo_empleado', $operadorLike, $patron);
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

        $conteosPropios = $personaIds !== []
            ? DB::table('documentos')
                ->whereIn('persona_id', array_values($personaIds))
                ->selectRaw('persona_id, COUNT(*) AS total')
                ->groupBy('persona_id')
                ->pluck('total', 'persona_id')
                ->all()
            : [];

        $conteosFamiliares = $empleadoIds !== []
            ? DB::table('familiares')
                ->join('documentos', 'documentos.persona_id', '=', 'familiares.persona_id')
                ->whereIn('familiares.empleado_id', array_values($empleadoIds))
                ->selectRaw('familiares.empleado_id, COUNT(*) AS total')
                ->groupBy('familiares.empleado_id')
                ->pluck('total', 'familiares.empleado_id')
                ->all()
            : [];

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
            $totalDocs = (int) ($conteosPropios[$personaId] ?? 0) + (int) ($conteosFamiliares[$empleadoId] ?? 0);

            $salida[] = [
                'empleado_id' => $empleadoId,
                'nombre_completo' => $nombre !== '' ? $nombre : 'Empleado #' . $empleadoId,
                'cedula' => $cedula,
                'cedula_numero' => $cedulaNum,
                'foto_url' => $this->resolverFotoUrl($cedulaNum),
                'estatus_actual' => (int) ($fila->estatus_actual ?? 0),
                'total_documentos' => $totalDocs,
            ];
        }

        return $salida;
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
     * Construye el árbol de subcarpetas y archivos de un empleado desde la tabla `documentos`.
     *
     * @return list<array<string, mixed>>
     */
    public function arbolEmpleado(int $empleadoId): array
    {
        $empleado = EmpleadosModel::query()
            ->with([
                'persona.documentos.tipoDocumento',
                'familiares.persona.documentos.tipoDocumento',
                'familiares.tipoParentesco',
            ])
            ->find($empleadoId);

        $personaTitular = $empleado instanceof EmpleadosModel ? $empleado->getRelationValue('persona') : null;
        if (!$empleado instanceof EmpleadosModel || !$personaTitular instanceof PersonasModel) {
            throw new InvalidArgumentException('Trabajador no encontrado.', 404);
        }

        /** @var array<string, mixed> $raiz */
        $raiz = [];

        $docsTitular = $personaTitular->getRelationValue('documentos');
        if ($docsTitular instanceof EloquentCollection) {
            foreach ($docsTitular->sortBy('documentos_id') as $doc) {
                if (!$doc instanceof DocumentosModel) {
                    continue;
                }
                $this->insertarDocumentoEnArbol($raiz, $doc);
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
                    if (!$doc instanceof DocumentosModel) {
                        continue;
                    }
                    $this->insertarDocumentoEnArbol($raiz, $doc, $etiquetaFamiliar);
                }
            }
        }

        return $this->normalizarHijos($raiz);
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
            $segmentos = ['personales'];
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
        if ($segmento === 'personales') {
            return 'Documentos personales';
        }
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

        return [
            'tipo' => 'archivo',
            'documentos_id' => $id,
            'nombre' => (string) $doc->nombre_original,
            'formato' => strtolower((string) $doc->formato),
            'tamano' => (int) $doc->tamano,
            'fecha_subida' => $doc->fecha_subida?->format('Y-m-d H:i:s'),
            'estatus_documento' => (string) ($doc->estatus_documento ?? 'Vigente'),
            'existe' => $existe,
            'url_ver' => '/documentos/' . $id,
            'url_descargar' => '/documentos/' . $id . '?descargar=1',
        ];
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
            $hijos = $this->normalizarHijos($nodo['carpetas'] ?? []);
            foreach ($nodo['archivos'] ?? [] as $archivo) {
                $hijos[] = $archivo;
            }
            $resultado[] = [
                'tipo' => 'carpeta',
                'nombre' => (string) ($nodo['nombre'] ?? ''),
                'etiqueta' => (string) ($nodo['etiqueta'] ?? ''),
                'hijos' => $hijos,
            ];
        }

        return $resultado;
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

    /**
     * Resuelve la URL pública `/photo/{cedula}.webp` si la foto física existe en disco.
     */
    public function resolverFotoUrl(int $cedula): ?string
    {
        return self::resolverFotoPorCedula($cedula, $this->raizFotos);
    }
}

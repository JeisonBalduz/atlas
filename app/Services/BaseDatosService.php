<?php

declare(strict_types=1);

namespace App\Services;

use App\Utils\Config;
use App\Utils\FechaHelper;
use Illuminate\Database\Capsule\Manager as DB;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * [SERVICIO_BASE_DATOS] Gestiona respaldos (pg_dump), restauraciones (pg_restore / psql)
 * y el historial de operaciones en `public.historial_respaldos`.
 */
final class BaseDatosService
{
    private const FORMATOS_PERMITIDOS = ['.sql', '.backup'];

    public function __construct(private Config $config)
    {
    }

    /**
     * [RESUMEN_BD] Obtiene conteos reales de respaldos y restauraciones desde `public.historial_respaldos`.
     *
     * @return array{total_respaldos: int, total_restauraciones: int, total_operaciones: int, ultimo_respaldo: ?string}
     */
    public function resumenOperaciones(): array
    {
        try {
            $fila = DB::table('historial_respaldos')
                ->selectRaw(
                    "COUNT(*) AS total_operaciones, "
                    . "COUNT(*) FILTER (WHERE tipo_operacion = 'RESPALDO') AS total_respaldos, "
                    . "COUNT(*) FILTER (WHERE tipo_operacion = 'RESTAURACION') AS total_restauraciones, "
                    . "MAX(creado_en) FILTER (WHERE tipo_operacion = 'RESPALDO') AS ultimo_respaldo"
                )
                ->first();

            $ultimoRaw = $fila->ultimo_respaldo ?? null;
            $ultimoVisual = null;
            if (is_string($ultimoRaw) && $ultimoRaw !== '') {
                $fecha = FechaHelper::aVisual(substr($ultimoRaw, 0, 10));
                $hora12 = AsistenciaService::formatearHora12h(substr($ultimoRaw, 11, 8)) ?? substr($ultimoRaw, 11, 5);
                $ultimoVisual = $fecha !== '' ? "{$fecha} · {$hora12}" : $ultimoRaw;
            }

            return [
                'total_respaldos' => (int) ($fila->total_respaldos ?? 0),
                'total_restauraciones' => (int) ($fila->total_restauraciones ?? 0),
                'total_operaciones' => (int) ($fila->total_operaciones ?? 0),
                'ultimo_respaldo' => $ultimoVisual,
            ];
        } catch (Throwable) {
            return [
                'total_respaldos' => 0,
                'total_restauraciones' => 0,
                'total_operaciones' => 0,
                'ultimo_respaldo' => null,
            ];
        }
    }

    /**
     * [USUARIOS_HISTORIAL_BD] Lista los usuarios existentes para el filtro de historial.
     *
     * @return array<string, string>
     */
    public function opcionesUsuarios(): array
    {
        $salida = [];
        try {
            $filas = DB::table('usuarios')
                ->join('empleados', 'empleados.empleado_id', '=', 'usuarios.empleado_id')
                ->join('personas', 'personas.persona_id', '=', 'empleados.persona_id')
                ->orderBy('usuarios.nombre_usuario')
                ->get([
                    'usuarios.usuario_id',
                    'usuarios.nombre_usuario',
                    'personas.primer_nombre',
                    'personas.primer_apellido',
                ]);

            foreach ($filas as $f) {
                $nombre = trim(($f->primer_nombre ?? '') . ' ' . ($f->primer_apellido ?? ''));
                $salida[(string) $f->usuario_id] = $nombre !== ''
                    ? "{$f->nombre_usuario} ({$nombre})"
                    : (string) $f->nombre_usuario;
            }
        } catch (Throwable) {
            // Respaldo seguro
        }

        return $salida;
    }

    /**
     * [HISTORIAL_RESPALDOS] Lista las operaciones registradas en `public.historial_respaldos` con filtros.
     *
     * @param array<string, mixed> $filtros
     * @return list<array<string, mixed>>
     */
    public function listarHistorial(array $filtros = []): array
    {
        $consulta = DB::table('historial_respaldos')
            ->leftJoin('usuarios', 'usuarios.usuario_id', '=', 'historial_respaldos.usuario_id')
            ->leftJoin('empleados', 'empleados.empleado_id', '=', 'usuarios.empleado_id')
            ->leftJoin('personas', 'personas.persona_id', '=', 'empleados.persona_id')
            ->leftJoin('nivel_academicos', 'nivel_academicos.nivel_academico_id', '=', 'empleados.nivel_academico_id')
            ->select([
                'historial_respaldos.id',
                'historial_respaldos.usuario_id',
                'historial_respaldos.tipo_operacion',
                'historial_respaldos.formato',
                'historial_respaldos.nombre_archivo',
                'historial_respaldos.tamano_bytes',
                'historial_respaldos.creado_en',
                'usuarios.nombre_usuario',
                'personas.nacionalidad',
                'personas.cedula',
                'personas.primer_nombre',
                'personas.segundo_nombre',
                'personas.primer_apellido',
                'personas.segundo_apellido',
                'nivel_academicos.nivel_academico',
            ])
            ->orderByDesc('historial_respaldos.id')
            ->limit(300);

        $tipo = strtoupper(trim((string) ($filtros['tipo_operacion'] ?? '')));
        if (in_array($tipo, ['RESPALDO', 'RESTAURACION'], true)) {
            $consulta->where('historial_respaldos.tipo_operacion', $tipo);
        }

        $formato = strtolower(trim((string) ($filtros['formato'] ?? '')));
        if (in_array($formato, self::FORMATOS_PERMITIDOS, true)) {
            $consulta->where('historial_respaldos.formato', $formato);
        }

        $usuarioId = trim((string) ($filtros['usuario_id'] ?? ''));
        if ($usuarioId !== '' && is_numeric($usuarioId) && (int) $usuarioId > 0) {
            $consulta->where('historial_respaldos.usuario_id', (int) $usuarioId);
        }

        $fechaInicio = trim((string) ($filtros['fecha_inicio'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio) === 1) {
            $consulta->where('historial_respaldos.creado_en', '>=', $fechaInicio . ' 00:00:00');
        }

        $fechaFin = trim((string) ($filtros['fecha_fin'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin) === 1) {
            $diaSiguiente = (new \DateTimeImmutable($fechaFin))->modify('+1 day')->format('Y-m-d');
            $consulta->where('historial_respaldos.creado_en', '<', $diaSiguiente . ' 00:00:00');
        }

        $salida = [];
        foreach ($consulta->get() as $filaObj) {
            /** @var array<string, mixed> $f */
            $f = (array) $filaObj;
            $tienePersona = !empty($f['primer_nombre']) || !empty($f['primer_apellido']);
            $nombreEmpleado = $tienePersona
                ? CatalogosService::formatearNombre(
                    (string) ($f['primer_nombre'] ?? ''),
                    (string) ($f['segundo_nombre'] ?? ''),
                    (string) ($f['primer_apellido'] ?? ''),
                    (string) ($f['segundo_apellido'] ?? '')
                )
                : ($f['nombre_usuario'] ?? 'Sistema');
            $cedulaEmpleado = $tienePersona
                ? CatalogosService::formatearCedula($f['nacionalidad'] ?? 'V', $f['cedula'] ?? '')
                : '';

            $creadoRaw = (string) ($f['creado_en'] ?? '');
            $fechaVis = FechaHelper::aVisual(substr($creadoRaw, 0, 10));
            $hora12 = AsistenciaService::formatearHora12h(substr($creadoRaw, 11, 8)) ?? substr($creadoRaw, 11, 5);

            $salida[] = [
                'id' => (int) ($f['id'] ?? 0),
                'usuario_id' => $f['usuario_id'] !== null ? (int) $f['usuario_id'] : null,
                'nombre_usuario' => (string) ($f['nombre_usuario'] ?? 'Sistema'),
                'nombre_completo' => $nombreEmpleado,
                'cedula' => $cedulaEmpleado,
                'nivel_academico' => (string) ($f['nivel_academico'] ?? ''),
                'foto_url' => !empty($f['cedula'])
                    ? ExploradorArchivosService::resolverFotoPorCedula((string) $f['cedula'])
                    : null,
                'tipo_operacion' => (string) ($f['tipo_operacion'] ?? ''),
                'formato' => (string) ($f['formato'] ?? ''),
                'nombre_archivo' => (string) ($f['nombre_archivo'] ?? ''),
                'tamano_bytes' => (int) ($f['tamano_bytes'] ?? 0),
                'creado_en' => $creadoRaw,
                'creado_en_visual' => $fechaVis !== '' ? "{$fechaVis} · {$hora12}" : $creadoRaw,
            ];
        }

        return $salida;
    }

    /**
     * [RESPALDO_PG_DUMP] Genera un respaldo completo de PostgreSQL en `.sql` o `.backup`
     * y registra la operación en `public.historial_respaldos`.
     *
     * @return array{ruta: string, nombre_archivo: string, formato: string, tamano_bytes: int}
     */
    public function generarRespaldo(?int $usuarioId, string $formato = '.sql'): array
    {
        $formatoLimpio = strtolower(trim($formato));
        if (!in_array($formatoLimpio, self::FORMATOS_PERMITIDOS, true)) {
            throw new InvalidArgumentException('Formato de respaldo inválido. Usa .sql o .backup.', 422);
        }

        $binario = $this->resolverBinarioPg('pg_dump');
        $dir = $this->directorioRespaldos();
        $nombreArchivo = sprintf('atlas_%s_%s%s', $this->nombreBd(), date('Ymd_His'), $formatoLimpio);
        $rutaArchivo = $dir . DIRECTORY_SEPARATOR . $nombreArchivo;

        $formatoPg = $formatoLimpio === '.backup' ? 'custom' : 'plain';
        $args = [
            $binario,
            '-h', $this->hostBd(),
            '-p', $this->puertoBd(),
            '-U', $this->usuarioBd(),
            '--format=' . $formatoPg,
            '--clean',
            '--if-exists',
            '--no-owner',
            '--no-privileges',
            '-f', $rutaArchivo,
            $this->nombreBd(),
        ];

        $this->ejecutarProcesoPg($args);

        if (!is_file($rutaArchivo) || filesize($rutaArchivo) === false) {
            throw new RuntimeException('No se pudo generar el archivo de respaldo.', 500);
        }

        $tamano = (int) filesize($rutaArchivo);
        $this->registrarOperacion($usuarioId, 'RESPALDO', $formatoLimpio, $nombreArchivo, $tamano);

        return [
            'ruta' => $rutaArchivo,
            'nombre_archivo' => $nombreArchivo,
            'formato' => $formatoLimpio,
            'tamano_bytes' => $tamano,
        ];
    }

    /**
     * [RESTAURACION_PG] Valida y restaura un archivo `.sql` o `.backup` en PostgreSQL
     * registrando la operación en `public.historial_respaldos`.
     *
     * @param array<string, mixed> $archivoSubido
     * @return array{nombre_archivo: string, formato: string, tamano_bytes: int}
     */
    public function restaurarRespaldo(?int $usuarioId, array $archivoSubido): array
    {
        $errorSubida = (int) ($archivoSubido['error'] ?? UPLOAD_ERR_NO_FILE);
        $tmpPath = (string) ($archivoSubido['tmp_name'] ?? '');
        $nombreOriginal = basename((string) ($archivoSubido['name'] ?? ''));

        if ($errorSubida !== UPLOAD_ERR_OK || $tmpPath === '' || !is_file($tmpPath)) {
            throw new InvalidArgumentException('Debe adjuntar un archivo de respaldo válido (.sql o .backup).', 422);
        }

        $ext = '.' . strtolower((string) pathinfo($nombreOriginal, PATHINFO_EXTENSION));
        if (!in_array($ext, self::FORMATOS_PERMITIDOS, true)) {
            throw new InvalidArgumentException('Solo se permiten archivos con extensión .sql o .backup.', 422);
        }

        $tamano = (int) ($archivoSubido['size'] ?? filesize($tmpPath) ?: 0);
        if ($tamano <= 0) {
            throw new InvalidArgumentException('El archivo de respaldo está vacío.', 422);
        }

        $dir = $this->directorioRespaldos();
        $nombreSeguro = preg_replace('/[^a-zA-Z0-9._-]/', '_', $nombreOriginal) ?: ('restauracion' . $ext);
        $rutaTemporal = $dir . DIRECTORY_SEPARATOR . 'restore_' . date('Ymd_His') . '_' . $nombreSeguro;
        if (!@copy($tmpPath, $rutaTemporal)) {
            throw new RuntimeException('No se pudo preparar el archivo para restauración.', 500);
        }

        // [PRESERVAR_HISTORIAL_1_A_N] Respaldar en memoria el historial previo antes de restaurar
        $historialPrevio = [];
        try {
            $historialPrevio = DB::table('historial_respaldos')
                ->orderBy('id')
                ->get([
                    'usuario_id',
                    'tipo_operacion',
                    'formato',
                    'nombre_archivo',
                    'tamano_bytes',
                    'creado_en',
                ])
                ->map(static fn (object $r): array => (array) $r)
                ->all();
        } catch (Throwable) {
            $historialPrevio = [];
        }

        try {
            if ($ext === '.backup') {
                $binario = $this->resolverBinarioPg('pg_restore');
                $args = [
                    $binario,
                    '-h', $this->hostBd(),
                    '-p', $this->puertoBd(),
                    '-U', $this->usuarioBd(),
                    '-d', $this->nombreBd(),
                    '--clean',
                    '--if-exists',
                    '--no-owner',
                    '--no-privileges',
                    $rutaTemporal,
                ];
            } else {
                $binario = $this->resolverBinarioPg('psql');
                $args = [
                    $binario,
                    '-h', $this->hostBd(),
                    '-p', $this->puertoBd(),
                    '-U', $this->usuarioBd(),
                    '-d', $this->nombreBd(),
                    '-v', 'ON_ERROR_STOP=1',
                    '-f', $rutaTemporal,
                ];
            }

            // [LIMPIAR_SCHEMA_PUBLIC] Limpiar esquema public en cascada para evitar errores de dependencias FK/triggers al restaurar
            DB::statement('DROP SCHEMA public CASCADE');
            DB::statement('CREATE SCHEMA public');

            // [DESCONECTAR_PDO] Cerrar conexión PHP previa para evitar bloqueos de tabla durante pg_restore/psql
            DB::disconnect();
            $this->ejecutarProcesoPg($args);
        } finally {
            if (is_file($rutaTemporal)) {
                @unlink($rutaTemporal);
            }
        }

        // [REINTEGRAR_HISTORIAL_1_A_N] Asegurar tabla y reinsertar filas previas si el dump no las incluyó
        $this->asegurarTablaHistorial();
        $this->sincronizarSecuenciaHistorial();
        foreach ($historialPrevio as $filaHist) {
            $existe = DB::table('historial_respaldos')
                ->where('tipo_operacion', $filaHist['tipo_operacion'])
                ->where('nombre_archivo', $filaHist['nombre_archivo'])
                ->where('creado_en', $filaHist['creado_en'])
                ->exists();
            if (!$existe) {
                DB::table('historial_respaldos')->insert($filaHist);
            }
        }
        $this->sincronizarSecuenciaHistorial();

        $this->registrarOperacion($usuarioId, 'RESTAURACION', $ext, $nombreOriginal, $tamano);

        return [
            'nombre_archivo' => $nombreOriginal,
            'formato' => $ext,
            'tamano_bytes' => $tamano,
        ];
    }

    /**
     * [REGISTRAR_HISTORIAL_BD] Inserta la auditoría de respaldo/restauración en `public.historial_respaldos`.
     */
    private function registrarOperacion(
        ?int $usuarioId,
        string $tipoOperacion,
        string $formato,
        string $nombreArchivo,
        int $tamanoBytes
    ): void {
        $this->sincronizarSecuenciaHistorial();
        DB::table('historial_respaldos')->insert([
            'usuario_id' => $usuarioId !== null && $usuarioId > 0 ? $usuarioId : null,
            'tipo_operacion' => $tipoOperacion,
            'formato' => $formato,
            'nombre_archivo' => substr($nombreArchivo, 0, 255),
            'tamano_bytes' => max(0, $tamanoBytes),
        ]);
    }

    /**
     * [ASEGURAR_TABLA_HISTORIAL] Garantiza que `public.historial_respaldos` exista tras restaurar cualquier respaldo.
     */
    private function asegurarTablaHistorial(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS public.historial_respaldos (
                id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                usuario_id integer REFERENCES public.usuarios(usuario_id) ON DELETE SET NULL,
                tipo_operacion character varying(20) NOT NULL CHECK (tipo_operacion IN ('RESPALDO', 'RESTAURACION')),
                formato character varying(15) NOT NULL CHECK (formato IN ('.backup', '.sql')),
                nombre_archivo character varying(255) NOT NULL,
                tamano_bytes bigint NOT NULL DEFAULT 0,
                creado_en timestamp with time zone NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
        SQL);
    }

    /**
     * [SINCRONIZAR_SEQ_HISTORIAL] Ajusta la secuencia `historial_respaldos_id_seq` al MAX(id)+1
     * para evitar colisiones de llave primaria tras restauraciones.
     */
    private function sincronizarSecuenciaHistorial(): void
    {
        DB::statement(
            "SELECT setval(pg_get_serial_sequence('public.historial_respaldos', 'id'), "
            . 'COALESCE((SELECT MAX(id) FROM public.historial_respaldos), 0) + 1, false)'
        );
    }

    /**
     * [RESOLVER_BINARIO_PG] Localiza `pg_dump`, `pg_restore` o `psql` en PATH o rutas PostgreSQL estándar.
     */
    private function resolverBinarioPg(string $nombre): string
    {
        $exe = DIRECTORY_SEPARATOR === '\\' ? "{$nombre}.exe" : $nombre;
        $candidatos = [
            "C:\\Program Files\\PostgreSQL\\18\\bin\\{$exe}",
            "C:\\Program Files\\PostgreSQL\\17\\bin\\{$exe}",
            "C:\\Program Files\\PostgreSQL\\16\\bin\\{$exe}",
            "C:\\Program Files\\PostgreSQL\\15\\bin\\{$exe}",
            "/usr/bin/{$nombre}",
            "/usr/local/bin/{$nombre}",
        ];

        foreach ($candidatos as $ruta) {
            if (is_file($ruta)) {
                return $ruta;
            }
        }

        $pathEnv = (string) getenv('PATH');
        foreach (explode(PATH_SEPARATOR, $pathEnv) as $dir) {
            $posible = rtrim($dir, '\\/') . DIRECTORY_SEPARATOR . $exe;
            if ($dir !== '' && is_file($posible)) {
                return $posible;
            }
        }

        throw new RuntimeException("No se encontró el binario de PostgreSQL ({$exe}) en el servidor.", 500);
    }

    /**
     * [EJECUTAR_PG] Ejecuta el proceso PostgreSQL pasando `PGPASSWORD` únicamente por entorno seguro.
     *
     * @param list<string> $comando
     */
    private function ejecutarProcesoPg(array $comando): void
    {
        $entorno = array_merge($_ENV, [
            'PGPASSWORD' => $this->claveBd(),
            'SystemRoot' => (string) (getenv('SystemRoot') ?: 'C:\\Windows'),
            'PATH' => (string) getenv('PATH'),
        ]);

        $descriptores = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $proceso = @proc_open($comando, $descriptores, $pipes, null, $entorno);
        if (!is_resource($proceso)) {
            throw new RuntimeException('No se pudo iniciar el proceso de PostgreSQL.', 500);
        }

        fclose($pipes[0]);
        // [LECTURA_NO_BLOQUEANTE] Leer stdout y stderr en paralelo para evitar deadlock en buffer de pipes en Windows
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $stdout = '';
        $stderr = '';
        $abiertos = [$pipes[1], $pipes[2]];
        while ($abiertos !== []) {
            $leer = $abiertos;
            $escribir = null;
            $excepciones = null;
            $listos = @stream_select($leer, $escribir, $excepciones, 1);
            if ($listos === false) {
                break;
            }
            foreach ($leer as $pipe) {
                $chunk = fread($pipe, 8192);
                if ($chunk !== false && $chunk !== '') {
                    if ($pipe === $pipes[1]) {
                        $stdout .= $chunk;
                    } else {
                        $stderr .= $chunk;
                    }
                }
                if (feof($pipe)) {
                    $idx = array_search($pipe, $abiertos, true);
                    if ($idx !== false) {
                        unset($abiertos[$idx]);
                        $abiertos = array_values($abiertos);
                    }
                }
            }
        }
        fclose($pipes[1]);
        fclose($pipes[2]);

        $codigo = proc_close($proceso);
        if ($codigo !== 0) {
            $detalle = trim((string) ($stderr ?: $stdout));
            throw new RuntimeException(
                $detalle !== '' ? "Error de PostgreSQL: {$detalle}" : 'La operación de PostgreSQL finalizó con errores.',
                500
            );
        }
    }

    private function directorioRespaldos(): string
    {
        $ruta = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'respaldos';
        if (!is_dir($ruta) && !@mkdir($ruta, 0775, true) && !is_dir($ruta)) {
            throw new RuntimeException('No se pudo crear el directorio de respaldos.', 500);
        }
        return $ruta;
    }

    private function hostBd(): string
    {
        return (string) $this->config->get('database.host', 'localhost');
    }

    private function puertoBd(): string
    {
        return (string) $this->config->get('database.port', '5432');
    }

    private function nombreBd(): string
    {
        return (string) $this->config->get('database.dbname', 'talento_humano');
    }

    private function usuarioBd(): string
    {
        return (string) $this->config->get('database.user', 'postgres');
    }

    private function claveBd(): string
    {
        return (string) $this->config->get('database.password', '');
    }
}

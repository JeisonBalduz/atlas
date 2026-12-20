<?php

declare(strict_types=1);

namespace App\Services;

use App\Utils\FechaHelper;
use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager as DB;
use Throwable;

/**
 * Servicio de consulta y filtrado Server-Side del módulo de Auditoría del Sistema (`public.auditoria`).
 */
final class AuditoriaService
{
    /**
     * [METRICAS_AUDITORIA] Obtiene el resumen global de eventos auditados (totales, hoy y por tipo de cambio).
     *
     * @return array{total: int, hoy: int, inserts: int, updates: int, deletes: int}
     */
    public function resumenMetricas(): array
    {
        try {
            $inicioHoy = date('Y-m-d') . ' 00:00:00';
            $inicioManana = (new DateTimeImmutable('tomorrow'))->format('Y-m-d') . ' 00:00:00';
            $fila = DB::table('auditoria')
                ->selectRaw(
                    "COUNT(*) AS total, "
                    . "COALESCE(SUM(CASE WHEN fecha_creacion >= ? AND fecha_creacion < ? THEN 1 ELSE 0 END), 0) AS hoy, "
                    . "COALESCE(SUM(CASE WHEN UPPER(accion_realizada) = 'INSERT' THEN 1 ELSE 0 END), 0) AS inserts, "
                    . "COALESCE(SUM(CASE WHEN UPPER(accion_realizada) = 'UPDATE' THEN 1 ELSE 0 END), 0) AS updates, "
                    . "COALESCE(SUM(CASE WHEN UPPER(accion_realizada) = 'DELETE' THEN 1 ELSE 0 END), 0) AS deletes",
                    [$inicioHoy, $inicioManana]
                )
                ->first();

            return [
                'total' => (int) ($fila->total ?? 0),
                'hoy' => (int) ($fila->hoy ?? 0),
                'inserts' => (int) ($fila->inserts ?? 0),
                'updates' => (int) ($fila->updates ?? 0),
                'deletes' => (int) ($fila->deletes ?? 0),
            ];
        } catch (Throwable) {
            return ['total' => 0, 'hoy' => 0, 'inserts' => 0, 'updates' => 0, 'deletes' => 0];
        }
    }

    /**
     * [CATALOGOS_FILTROS_AUDITORIA] Construye los catálogos reales para los selectores de filtro.
     *
     * @return array{
     *     usuarios: array<string, string>,
     *     acciones: array<string, string>,
     *     tablas: array<string, string>
     * }
     */
    public function catalogosFiltros(): array
    {
        $usuariosMap = ['sistema' => 'Sistema / BD (sin usuario)'];
        try {
            $usuarios = DB::table('usuarios')
                ->join('empleados', 'empleados.empleado_id', '=', 'usuarios.empleado_id')
                ->join('personas', 'personas.persona_id', '=', 'empleados.persona_id')
                ->orderBy('usuarios.nombre_usuario')
                ->get([
                    'usuarios.usuario_id',
                    'usuarios.nombre_usuario',
                    'personas.primer_nombre',
                    'personas.primer_apellido',
                ]);

            foreach ($usuarios as $u) {
                $nombre = trim(($u->primer_nombre ?? '') . ' ' . ($u->primer_apellido ?? ''));
                $etiqueta = $nombre !== ''
                    ? "{$u->nombre_usuario} ({$nombre})"
                    : (string) $u->nombre_usuario;
                $usuariosMap[(string) $u->usuario_id] = $etiqueta;
            }
        } catch (Throwable) {
            // Respaldo seguro si falla la consulta de usuarios
        }

        $accionesMap = [];
        try {
            $acciones = DB::table('auditoria')
                ->select('accion_realizada')
                ->distinct()
                ->orderBy('accion_realizada')
                ->pluck('accion_realizada')
                ->all();
            foreach ($acciones as $acc) {
                $val = trim((string) $acc);
                if ($val !== '') {
                    $accionesMap[$val] = $val;
                }
            }
        } catch (Throwable) {
            $accionesMap = ['INSERT' => 'INSERT', 'UPDATE' => 'UPDATE', 'DELETE' => 'DELETE'];
        }

        $tablasMap = [];
        try {
            $tablas = DB::table('auditoria')
                ->whereNotNull('tabla_afectada')
                ->select('tabla_afectada')
                ->distinct()
                ->orderBy('tabla_afectada')
                ->pluck('tabla_afectada')
                ->all();
            foreach ($tablas as $tbl) {
                $val = trim((string) $tbl);
                if ($val !== '') {
                    $tablasMap[$val] = $val;
                }
            }
        } catch (Throwable) {
            // Respaldo seguro
        }

        return [
            'usuarios' => $usuariosMap,
            'acciones' => $accionesMap,
            'tablas' => $tablasMap,
        ];
    }

    /**
     * [DATATABLE_AUDITORIA] Consulta Server-Side paginada con todos los campos de `auditoria`
     * más la información del empleado asociado al usuario.
     *
     * @param array<string, mixed> $entrada
     * @return array<string, mixed>
     */
    public function listarDatatable(array $entrada): array
    {
        $draw = is_numeric($entrada['draw'] ?? null) ? (int) $entrada['draw'] : 1;
        $start = is_numeric($entrada['start'] ?? null) ? max(0, (int) $entrada['start']) : 0;
        $lengthRaw = is_numeric($entrada['length'] ?? null) ? (int) $entrada['length'] : 10;
        $length = $lengthRaw <= 0 ? 100 : min($lengthRaw, 100);

        $consulta = DB::table('auditoria')
            ->leftJoin('usuarios', 'usuarios.usuario_id', '=', 'auditoria.usuario_id')
            ->leftJoin('empleados', 'empleados.empleado_id', '=', 'usuarios.empleado_id')
            ->leftJoin('personas', 'personas.persona_id', '=', 'empleados.persona_id')
            ->leftJoin('nivel_academicos', 'nivel_academicos.nivel_academico_id', '=', 'empleados.nivel_academico_id')
            ->select([
                'auditoria.auditoria_id',
                'auditoria.usuario_id',
                'auditoria.codigo',
                'auditoria.accion_realizada',
                'auditoria.navegador',
                'auditoria.sistema_operativo',
                'auditoria.ip',
                'auditoria.fecha_creacion',
                'auditoria.descripcion',
                'auditoria.datos_usuario',
                'auditoria.tabla_afectada',
                'auditoria.registro_id',
                'auditoria.datos_anteriores',
                'auditoria.datos_nuevos',
                'auditoria.campos_modificados',
                'usuarios.nombre_usuario',
                'personas.nacionalidad',
                'personas.cedula',
                'personas.primer_nombre',
                'personas.segundo_nombre',
                'personas.primer_apellido',
                'personas.segundo_apellido',
                'nivel_academicos.nivel_academico',
            ]);

        // [FILTRO_USUARIO] Filtrar por usuario específico o por eventos del sistema (usuario_id IS NULL)
        $usuarioFiltro = trim((string) ($entrada['usuario_id'] ?? ''));
        $tieneFiltroUsuario = false;
        if ($usuarioFiltro === 'sistema') {
            $consulta->whereNull('auditoria.usuario_id');
            $tieneFiltroUsuario = true;
        } elseif ($usuarioFiltro !== '' && is_numeric($usuarioFiltro) && (int) $usuarioFiltro > 0) {
            $consulta->where('auditoria.usuario_id', (int) $usuarioFiltro);
            $tieneFiltroUsuario = true;
        }

        // [FILTRO_ACCION] Filtrar por tipo de cambio (INSERT, UPDATE, DELETE)
        $accionFiltro = trim((string) ($entrada['accion_realizada'] ?? ''));
        $tieneFiltroAccion = $accionFiltro !== '' && strtolower($accionFiltro) !== 'todos';
        if ($tieneFiltroAccion) {
            $consulta->whereRaw('UPPER(auditoria.accion_realizada) = UPPER(?)', [$accionFiltro]);
        }

        // [FILTRO_TABLA] Filtrar por tabla afectada
        $tablaFiltro = trim((string) ($entrada['tabla_afectada'] ?? ''));
        $tieneFiltroTabla = $tablaFiltro !== '' && strtolower($tablaFiltro) !== 'todos';
        if ($tieneFiltroTabla) {
            $consulta->where('auditoria.tabla_afectada', $tablaFiltro);
        }

        // [FILTRO_FECHAS] Filtrar por rango SARGable de fecha_creacion (aprovecha idx_auditoria_fecha_creacion)
        $fechaInicio = trim((string) ($entrada['fecha_inicio'] ?? ''));
        $tieneFechaInicio = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicio) === 1;
        if ($tieneFechaInicio) {
            $consulta->where('auditoria.fecha_creacion', '>=', $fechaInicio . ' 00:00:00');
        }

        $fechaFin = trim((string) ($entrada['fecha_fin'] ?? ''));
        $tieneFechaFin = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFin) === 1;
        if ($tieneFechaFin) {
            $siguienteFin = (new DateTimeImmutable($fechaFin))->modify('+1 day')->format('Y-m-d');
            $consulta->where('auditoria.fecha_creacion', '<', $siguienteFin . ' 00:00:00');
        }

        // [BUSCADOR_GLOBAL] Búsqueda multi-término sobre campos de auditoría, usuario y empleado
        $busquedaRaw = $entrada['search'] ?? '';
        $busqueda = is_array($busquedaRaw)
            ? trim((string) ($busquedaRaw['value'] ?? ''))
            : trim((string) $busquedaRaw);

        if ($busqueda !== '') {
            $terminos = preg_split('/\s+/u', $busqueda, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $operadorLike = DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

            foreach (array_slice($terminos, 0, 6) as $termino) {
                $escapado = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $termino);
                $patron = "%{$escapado}%";

                $consulta->where(static function ($sub) use ($termino, $patron, $operadorLike): void {
                    $sub->where('auditoria.codigo', $operadorLike, $patron)
                        ->orWhere('auditoria.accion_realizada', $operadorLike, $patron)
                        ->orWhere('auditoria.descripcion', $operadorLike, $patron)
                        ->orWhere('auditoria.tabla_afectada', $operadorLike, $patron)
                        ->orWhere('auditoria.registro_id', $operadorLike, $patron)
                        ->orWhere('auditoria.ip', $operadorLike, $patron)
                        ->orWhere('auditoria.navegador', $operadorLike, $patron)
                        ->orWhere('auditoria.sistema_operativo', $operadorLike, $patron)
                        ->orWhere('usuarios.nombre_usuario', $operadorLike, $patron)
                        ->orWhere('personas.primer_nombre', $operadorLike, $patron)
                        ->orWhere('personas.primer_apellido', $operadorLike, $patron);

                    if (ctype_digit($termino)) {
                        $sub->orWhere('auditoria.auditoria_id', (int) $termino)
                            ->orWhere('personas.cedula', (int) $termino);
                    }
                });
            }
        }

        $huboFiltro = $tieneFiltroUsuario
            || $tieneFiltroAccion
            || $tieneFiltroTabla
            || $tieneFechaInicio
            || $tieneFechaFin
            || $busqueda !== '';

        // Unifica conteo total/filtrado y métricas de tarjetas en una sola pasada SQL
        if ($huboFiltro) {
            $recordsTotal = (int) DB::table('auditoria')->count();
            $resumenFiltrado = $this->resumenMetricasDesdeConsulta(clone $consulta);
            $recordsFiltered = $resumenFiltrado['total'];
        } else {
            $resumenFiltrado = $this->resumenMetricas();
            $recordsTotal = $resumenFiltrado['total'];
            $recordsFiltered = $recordsTotal;
        }

        $columnasOrdenables = [
            'auditoria_id' => 'auditoria.auditoria_id',
            'empleado_nombre' => 'personas.primer_apellido',
            'usuario_id' => 'auditoria.usuario_id',
            'fecha_creacion' => 'auditoria.fecha_creacion',
            'accion_realizada' => 'auditoria.accion_realizada',
            'codigo' => 'auditoria.codigo',
            'tabla_afectada' => 'auditoria.tabla_afectada',
            'registro_id' => 'auditoria.registro_id',
            'ip' => 'auditoria.ip',
            'navegador' => 'auditoria.navegador',
            'sistema_operativo' => 'auditoria.sistema_operativo',
        ];

        $ordenAplicado = false;
        $ordenes = $entrada['order'] ?? null;
        $columnasEntrada = $entrada['columns'] ?? null;
        if (is_array($ordenes) && is_array($columnasEntrada)) {
            foreach ($ordenes as $ordenItem) {
                $indiceCol = is_array($ordenItem) && is_numeric($ordenItem['column'] ?? null) ? (int) $ordenItem['column'] : -1;
                $claveCol = is_array($columnasEntrada[$indiceCol] ?? null) ? (string) ($columnasEntrada[$indiceCol]['data'] ?? '') : '';
                if ($claveCol === '' || !isset($columnasOrdenables[$claveCol])) {
                    continue;
                }
                $direccion = strtolower((string) ($ordenItem['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
                $consulta->orderBy($columnasOrdenables[$claveCol], $direccion);
                $ordenAplicado = true;
            }
        }

        if (!$ordenAplicado) {
            $consulta->orderByDesc('auditoria.auditoria_id');
        }

        $filas = $consulta->skip($start)->take($length)->get();
        $data = [];

        foreach ($filas as $filaObj) {
            /** @var array<string, mixed> $f */
            $f = (array) $filaObj;
            $tieneEmpleado = !empty($f['primer_nombre']) || !empty($f['primer_apellido']);
            $nombreEmpleado = $tieneEmpleado
                ? CatalogosService::formatearNombre(
                    (string) ($f['primer_nombre'] ?? ''),
                    (string) ($f['segundo_nombre'] ?? ''),
                    (string) ($f['primer_apellido'] ?? ''),
                    (string) ($f['segundo_apellido'] ?? '')
                )
                : null;
            $cedulaEmpleado = $tieneEmpleado
                ? CatalogosService::formatearCedula($f['nacionalidad'] ?? 'V', $f['cedula'] ?? '')
                : null;

            $fechaRaw = (string) ($f['fecha_creacion'] ?? '');
            $fechaSolo = substr($fechaRaw, 0, 10);
            $horaSolo = substr($fechaRaw, 11, 8);
            $fechaVisual = FechaHelper::aVisual($fechaSolo);
            $hora12 = AsistenciaService::formatearHora12h($horaSolo) ?? $horaSolo;

            $data[] = [
                'auditoria_id' => (int) ($f['auditoria_id'] ?? 0),
                'usuario_id' => $f['usuario_id'] !== null ? (int) $f['usuario_id'] : null,
                'nombre_usuario' => $f['nombre_usuario'] ?? null,
                'empleado_nombre' => $nombreEmpleado,
                'empleado_cedula' => $cedulaEmpleado,
                'nivel_academico' => (string) ($f['nivel_academico'] ?? ''),
                'foto_url' => !empty($f['cedula'])
                    ? ExploradorArchivosService::resolverFotoPorCedula((string) $f['cedula'])
                    : null,
                'codigo' => (string) ($f['codigo'] ?? ''),
                'accion_realizada' => (string) ($f['accion_realizada'] ?? ''),
                'navegador' => (string) ($f['navegador'] ?? ''),
                'sistema_operativo' => $f['sistema_operativo'] ?? null,
                'ip' => (string) ($f['ip'] ?? ''),
                'fecha_creacion' => $fechaRaw,
                'fecha_creacion_visual' => $fechaVisual !== '' ? "{$fechaVisual} · {$hora12}" : $fechaRaw,
                'descripcion' => $f['descripcion'] ?? null,
                'datos_usuario' => $this->decodificarJson($f['datos_usuario'] ?? null),
                'tabla_afectada' => $f['tabla_afectada'] ?? null,
                'registro_id' => $f['registro_id'] ?? null,
                'datos_anteriores' => $this->decodificarJson($f['datos_anteriores'] ?? null),
                'datos_nuevos' => $this->decodificarJson($f['datos_nuevos'] ?? null),
                'campos_modificados' => $this->normalizarArrayPg($f['campos_modificados'] ?? null),
            ];
        }

        return [
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'resumen' => $resumenFiltrado,
            'data' => $data,
        ];
    }

    /**
     * Calcula en una sola agregación SQL el total filtrado y las métricas de tarjetas de auditoría.
     *
     * @param \Illuminate\Database\Query\Builder $consultaFiltrada
     * @return array{total: int, hoy: int, inserts: int, updates: int, deletes: int}
     */
    private function resumenMetricasDesdeConsulta(\Illuminate\Database\Query\Builder $consultaFiltrada): array
    {
        $inicioHoy = date('Y-m-d') . ' 00:00:00';
        $inicioManana = (new DateTimeImmutable('tomorrow'))->format('Y-m-d') . ' 00:00:00';

        $consultaFiltrada->orders = null;
        $consultaFiltrada->columns = null;
        $fila = $consultaFiltrada
            ->selectRaw(
                "COUNT(auditoria.auditoria_id) AS total, "
                . "COALESCE(SUM(CASE WHEN auditoria.fecha_creacion >= ? AND auditoria.fecha_creacion < ? THEN 1 ELSE 0 END), 0) AS hoy, "
                . "COALESCE(SUM(CASE WHEN UPPER(auditoria.accion_realizada) = 'INSERT' THEN 1 ELSE 0 END), 0) AS inserts, "
                . "COALESCE(SUM(CASE WHEN UPPER(auditoria.accion_realizada) = 'UPDATE' THEN 1 ELSE 0 END), 0) AS updates, "
                . "COALESCE(SUM(CASE WHEN UPPER(auditoria.accion_realizada) = 'DELETE' THEN 1 ELSE 0 END), 0) AS deletes",
                [$inicioHoy, $inicioManana]
            )
            ->first();

        return [
            'total' => (int) ($fila->total ?? 0),
            'hoy' => (int) ($fila->hoy ?? 0),
            'inserts' => (int) ($fila->inserts ?? 0),
            'updates' => (int) ($fila->updates ?? 0),
            'deletes' => (int) ($fila->deletes ?? 0),
        ];
    }

    /**
     * [DECODIFICAR_JSONB] Convierte valores JSONB de PostgreSQL en arreglos asociativos seguros.
     *
     * @return array<string, mixed>|null
     */
    private function decodificarJson(mixed $valor): ?array
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if (is_array($valor)) {
            return $valor;
        }
        $decodificado = json_decode((string) $valor, true);
        return is_array($decodificado) ? $decodificado : null;
    }

    /**
     * [NORMALIZAR_ARRAY_PG] Convierte el arreglo PostgreSQL `{col1,col2}` a lista PHP legible.
     *
     * @return list<string>
     */
    private function normalizarArrayPg(mixed $valor): array
    {
        if ($valor === null || $valor === '') {
            return [];
        }
        if (is_array($valor)) {
            return array_values(array_map('strval', $valor));
        }
        $limpio = trim((string) $valor, "{} \t\n\r");
        if ($limpio === '') {
            return [];
        }
        return array_values(array_map(
            static fn (string $item): string => trim($item, '" '),
            explode(',', $limpio)
        ));
    }
}

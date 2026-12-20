<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\commands\MigrateCommand;
use App\Http\StaticAssetResponder;
use App\Services\AsistenciaService;
use App\Services\AuditoriaService;
use App\Services\DashboardService;
use App\Services\VacacionesService;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\TestCase;

/**
 * Verifica las optimizaciones de consultas SQL/Eloquent (consolidación de conteos,
 * filtros SARGables, actualización masiva sin N+1, compresión gzip y migración de índices).
 */
final class PerformanceOptimizationsTest extends TestCase
{
    private Capsule $capsule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->capsule = new Capsule();
        $this->capsule->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->capsule->setAsGlobal();
        $this->capsule->bootEloquent();

        $schema = $this->capsule->getConnection()->getSchemaBuilder();

        $schema->create('personas', static function (Blueprint $t): void {
            $t->increments('persona_id');
            $t->string('primer_nombre')->default('');
            $t->string('segundo_nombre')->default('');
            $t->string('primer_apellido')->default('');
            $t->string('segundo_apellido')->default('');
            $t->string('nacionalidad')->default('V');
            $t->integer('cedula')->default(0);
            $t->date('fecha_nacimiento')->nullable();
        });

        $schema->create('departamentos', static function (Blueprint $t): void {
            $t->increments('departamento_id');
            $t->string('departamento')->default('');
        });

        $schema->create('nivel_academicos', static function (Blueprint $t): void {
            $t->increments('nivel_academico_id');
            $t->string('nivel_academico')->default('');
        });

        $schema->create('empleados', static function (Blueprint $t): void {
            $t->increments('empleado_id');
            $t->integer('persona_id');
            $t->integer('departamento_id')->default(1);
            $t->integer('nivel_academico_id')->default(1);
            $t->integer('estatus_actual')->default(1);
        });

        $schema->create('usuarios', static function (Blueprint $t): void {
            $t->increments('usuario_id');
            $t->integer('empleado_id')->nullable();
            $t->string('nombre_usuario')->default('admin');
            $t->integer('estatus')->default(1);
        });

        $schema->create('detalle_asistencia', static function (Blueprint $t): void {
            $t->increments('dtasistencia_id');
            $t->integer('empleado_id');
            $t->string('turno')->default('Diurno');
            $t->date('fecha');
            $t->string('hora_entrada')->default('08:00:00');
            $t->date('fecha_salida')->nullable();
            $t->string('hora_salida')->nullable();
        });

        $schema->create('ausencia_justificada', static function (Blueprint $t): void {
            $t->increments('ausencia_id');
            $t->integer('empleado_id');
            $t->integer('tipo_ausencia');
            $t->date('fecha_inicio');
            $t->date('fecha_fin');
        });

        $schema->create('solicitud_vacaciones', static function (Blueprint $t): void {
            $t->increments('solicitud_vacaciones_id');
            $t->integer('empleado_id');
            $t->date('fecha_inicio');
            $t->date('fecha_final');
            $t->integer('estatus')->default(2);
            $t->boolean('gerencia')->default(false);
        });

        $schema->create('periodo_vacaciones', static function (Blueprint $t): void {
            $t->increments('periodo_vacaciones_id');
            $t->integer('empleado_id');
            $t->string('estado_vacaciones')->default('Pendiente');
            $t->integer('dias_pendientes')->default(15);
        });

        $schema->create('detalle_beneficio', static function (Blueprint $t): void {
            $t->increments('dtbeneficio_id');
            $t->integer('persona_id');
            $t->integer('beneficio_id');
            $t->integer('estatus')->default(2);
            $t->date('fecha_solicitud');
        });

        $schema->create('documentos', static function (Blueprint $t): void {
            $t->increments('documentos_id');
            $t->integer('persona_id');
            $t->string('estatus_documento')->default('Vigente');
            $t->string('fecha_subida')->nullable();
        });

        $schema->create('familiares', static function (Blueprint $t): void {
            $t->increments('familia_id');
            $t->integer('empleado_id');
            $t->integer('persona_id');
        });

        $schema->create('auditoria', static function (Blueprint $t): void {
            $t->increments('auditoria_id');
            $t->integer('usuario_id')->nullable();
            $t->string('codigo')->default('');
            $t->string('accion_realizada');
            $t->string('navegador')->default('');
            $t->string('sistema_operativo')->default('');
            $t->string('ip')->default('127.0.0.1');
            $t->string('fecha_creacion');
            $t->string('descripcion')->default('');
            $t->string('datos_usuario')->nullable();
            $t->string('tabla_afectada')->default('empleados');
            $t->string('registro_id')->default('1');
            $t->string('datos_anteriores')->nullable();
            $t->string('datos_nuevos')->nullable();
            $t->string('campos_modificados')->nullable();
        });
    }

    public function testAuditoriaConsolidaMetricasYUsaRangosSargables(): void
    {
        $conn = $this->capsule->getConnection();
        $hoy = date('Y-m-d');
        $ayer = date('Y-m-d', strtotime('-1 day'));

        $conn->table('auditoria')->insert([
            ['accion_realizada' => 'INSERT', 'fecha_creacion' => $hoy . ' 09:30:00', 'tabla_afectada' => 'empleados', 'codigo' => 'AUD-1'],
            ['accion_realizada' => 'UPDATE', 'fecha_creacion' => $hoy . ' 11:00:00', 'tabla_afectada' => 'empleados', 'codigo' => 'AUD-2'],
            ['accion_realizada' => 'DELETE', 'fecha_creacion' => $ayer . ' 16:45:00', 'tabla_afectada' => 'usuarios', 'codigo' => 'AUD-3'],
        ]);

        $servicio = new AuditoriaService();

        // 1. Sin filtros: reutiliza el total del resumen en 1 consulta agregada + 1 consulta de página (2 total)
        $conn->flushQueryLog();
        $conn->enableQueryLog();
        $sinFiltros = $servicio->listarDatatable(['draw' => 1, 'start' => 0, 'length' => 10]);
        $queriesSinFiltros = $conn->getQueryLog();

        self::assertSame(3, $sinFiltros['recordsTotal']);
        self::assertSame(3, $sinFiltros['recordsFiltered']);
        self::assertSame(['total' => 3, 'hoy' => 2, 'inserts' => 1, 'updates' => 1, 'deletes' => 1], $sinFiltros['resumen']);
        self::assertCount(2, $queriesSinFiltros);

        // 2. Con filtro de fecha SARGable: 1 count total + 1 agregación filtrada + 1 página (3 total en vez de 6)
        $conn->flushQueryLog();
        $filtrado = $servicio->listarDatatable([
            'draw' => 2,
            'start' => 0,
            'length' => 10,
            'fecha_inicio' => $hoy,
            'fecha_fin' => $hoy,
        ]);
        $queriesFiltrado = $conn->getQueryLog();

        self::assertSame(3, $filtrado['recordsTotal']);
        self::assertSame(2, $filtrado['recordsFiltered']);
        self::assertSame(['total' => 2, 'hoy' => 2, 'inserts' => 1, 'updates' => 1, 'deletes' => 0], $filtrado['resumen']);
        self::assertCount(3, $queriesFiltrado);
    }

    public function testAsistenciaResumenDiaConsolidaEnUnSoloRoundTrip(): void
    {
        $conn = $this->capsule->getConnection();
        $hoy = '2026-06-15';

        $conn->table('empleados')->insert([
            ['persona_id' => 1, 'estatus_actual' => 1],
            ['persona_id' => 2, 'estatus_actual' => 1],
            ['persona_id' => 3, 'estatus_actual' => 0],
        ]);
        $conn->table('detalle_asistencia')->insert([
            ['empleado_id' => 1, 'fecha' => $hoy . ' 00:00:00', 'hora_entrada' => '08:00:00', 'hora_salida' => null],
            ['empleado_id' => 2, 'fecha' => $hoy, 'hora_entrada' => '08:05:00', 'hora_salida' => '16:30:00'],
        ]);
        $conn->table('ausencia_justificada')->insert([
            ['empleado_id' => 1, 'tipo_ausencia' => 2, 'fecha_inicio' => '2026-06-14', 'fecha_fin' => '2026-06-16'],
        ]);

        $servicio = new AsistenciaService();
        $conn->flushQueryLog();
        $conn->enableQueryLog();
        $resumen = $servicio->resumenDia($hoy);
        $queries = $conn->getQueryLog();

        self::assertCount(1, $queries);
        self::assertSame([
            'presentes_hoy' => 2,
            'en_jornada_hoy' => 1,
            'cerradas_hoy' => 1,
            'en_reposo_hoy' => 1,
            'nomina_activa' => 2,
        ], $resumen);
    }

    public function testDashboardConsolidaMetricasEnUnaSolaConsulta(): void
    {
        $conn = $this->capsule->getConnection();
        $hoy = date('Y-m-d');

        $conn->table('empleados')->insert([
            ['persona_id' => 1, 'estatus_actual' => 1],
            ['persona_id' => 2, 'estatus_actual' => 1],
        ]);
        $conn->table('detalle_asistencia')->insert([
            ['empleado_id' => 1, 'fecha' => $hoy, 'hora_entrada' => '08:00:00'],
        ]);
        $conn->table('ausencia_justificada')->insert([
            ['empleado_id' => 1, 'tipo_ausencia' => 1, 'fecha_inicio' => $hoy, 'fecha_fin' => $hoy],
            ['empleado_id' => 2, 'tipo_ausencia' => 2, 'fecha_inicio' => $hoy, 'fecha_fin' => $hoy],
        ]);
        $conn->table('solicitud_vacaciones')->insert([
            ['empleado_id' => 1, 'fecha_inicio' => $hoy, 'fecha_final' => $hoy, 'estatus' => 2],
        ]);
        $conn->table('detalle_beneficio')->insert([
            ['persona_id' => 1, 'beneficio_id' => 1, 'estatus' => 2, 'fecha_solicitud' => $hoy],
        ]);
        $conn->table('documentos')->insert([
            ['persona_id' => 1, 'estatus_documento' => 'Vigente', 'fecha_subida' => $hoy . ' 10:00:00'],
            ['persona_id' => 1, 'estatus_documento' => 'Archivado', 'fecha_subida' => $hoy . ' 10:00:00'],
        ]);
        $conn->table('familiares')->insert([
            ['empleado_id' => 1, 'persona_id' => 2],
        ]);
        $conn->table('usuarios')->insert([
            ['empleado_id' => 1, 'nombre_usuario' => 'jefe', 'estatus' => 1],
        ]);

        // Verifica directamente la consulta consolidada de DashboardService sin depender de vistas PG
        $dashboard = new DashboardService();
        $datos = $dashboard->consultarDatosReales();
        $metricas = $datos['metricas'];

        self::assertSame(2, $metricas['nomina_activa']);
        self::assertSame(1, $metricas['presentes_hoy']);
        self::assertSame(50, $metricas['porcentaje_asistencia_hoy']);
        self::assertSame(1, $metricas['permisos']);
        self::assertSame(1, $metricas['reposos']);
        self::assertSame(2, $metricas['ausencias_hoy']);
        self::assertSame(1, $metricas['vacaciones']);
        self::assertSame(1, $metricas['beneficios']);
        self::assertSame(1, $metricas['expedientes']);
        self::assertSame(1, $metricas['familiares']);
        self::assertSame(1, $metricas['usuarios_activos']);
    }

    public function testVacacionesSincronizacionReactivaEnBloqueSinNMasUno(): void
    {
        $conn = $this->capsule->getConnection();
        $conn->table('solicitud_vacaciones')->insert([
            ['empleado_id' => 1, 'fecha_inicio' => '2026-01-01', 'fecha_final' => '2026-01-10', 'estatus' => 2, 'gerencia' => false],
            ['empleado_id' => 2, 'fecha_inicio' => '2026-06-01', 'fecha_final' => '2026-06-25', 'estatus' => 0, 'gerencia' => false],
            ['empleado_id' => 3, 'fecha_inicio' => '2026-06-01', 'fecha_final' => '2026-06-28', 'estatus' => 0, 'gerencia' => true],
        ]);

        $servicio = new VacacionesService();
        $actualizados = $servicio->sincronizarVacacionesTerminadas('2026-06-15');

        self::assertSame(3, $actualizados);
        self::assertSame(0, (int) $conn->table('solicitud_vacaciones')->where('empleado_id', 1)->value('estatus'));
        self::assertSame(2, (int) $conn->table('solicitud_vacaciones')->where('empleado_id', 2)->value('estatus'));
        self::assertSame(4, (int) $conn->table('solicitud_vacaciones')->where('empleado_id', 3)->value('estatus'));
    }

    public function testStaticAssetResponderDetectaSoporteGzip(): void
    {
        self::assertTrue(StaticAssetResponder::clienteAceptaGzip('gzip, deflate, br'));
        self::assertTrue(StaticAssetResponder::clienteAceptaGzip('GZIP'));
        self::assertFalse(StaticAssetResponder::clienteAceptaGzip('deflate, br'));
        self::assertFalse(StaticAssetResponder::clienteAceptaGzip(''));
    }

    public function testMigracionIndicesOptimizacionEsValidaYReversible(): void
    {
        $ruta = dirname(__DIR__, 2) . '/migrations/20261220140000_indices_optimizacion_consultas.pgsql.sql';
        self::assertFileExists($ruta);

        $contenido = file_get_contents($ruta);
        self::assertIsString($contenido);

        $up = MigrateCommand::extraerSeccionMigracion($contenido, 'up');
        $down = MigrateCommand::extraerSeccionMigracion($contenido, 'down');

        preg_match_all('/CREATE\s+INDEX\s+IF\s+NOT\s+EXISTS/i', $up, $creados);
        preg_match_all('/DROP\s+INDEX\s+IF\s+EXISTS/i', $down, $eliminados);

        self::assertGreaterThanOrEqual(40, count($creados[0]));
        self::assertSame(count($creados[0]), count($eliminados[0]));
    }
}

<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Vacaciones\PeriodoVacacionesModel;
use App\Utils\ValidadorDisponibilidadEmpleado;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\TestCase;

final class ValidadorDisponibilidadEmpleadoTest extends TestCase
{
    private Capsule $capsule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->capsule = new Capsule();
        $this->capsule->addConnection([
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $this->capsule->setAsGlobal();
        $this->capsule->bootEloquent();

        $this->capsule->schema()->create('periodo_vacaciones', static function (Blueprint $table): void {
            $table->increments('periodo_vacaciones_id');
            $table->integer('empleado_id');
            $table->integer('periodo');
            $table->string('estado_vacaciones');
            $table->integer('dias_pendientes')->default(0);
            $table->integer('dias_disfrutados')->default(0);
            $table->integer('dias_correspondientes')->default(30);
            $table->boolean('es_colectiva')->default(false);
            $table->boolean('es_semana_santa')->default(false);
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
        });
    }

    public function testNoBloqueaPorVacacionesColectivasFuturasQueAunNoInician(): void
    {
        Capsule::table('periodo_vacaciones')->insert([
            'empleado_id' => 10,
            'periodo' => 2026,
            'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_PENDIENTE,
            'dias_pendientes' => 13,
            'dias_disfrutados' => 17,
            'dias_correspondientes' => 30,
            'es_colectiva' => true,
            'es_semana_santa' => false,
            'fecha_inicio' => '2026-12-14',
            'fecha_fin' => '2027-01-13',
        ]);

        $validador = new ValidadorDisponibilidadEmpleado();

        // Antes del inicio de las colectivas (03/12/2026 < 14/12/2026), incluso si el rango solicitado cruza el 14/12
        $resultado = $validador->obtenerVacacionColectivaActiva(10, '2026-12-03', '2026-12-03', '2026-12-16');

        self::assertNull($resultado);
    }

    public function testBloqueaCuandoLasVacacionesColectivasYaEstanEnCurso(): void
    {
        Capsule::table('periodo_vacaciones')->insert([
            'empleado_id' => 10,
            'periodo' => 2026,
            'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_PENDIENTE,
            'dias_pendientes' => 13,
            'dias_disfrutados' => 17,
            'dias_correspondientes' => 30,
            'es_colectiva' => true,
            'es_semana_santa' => false,
            'fecha_inicio' => '2026-12-14',
            'fecha_fin' => '2027-01-13',
        ]);

        $validador = new ValidadorDisponibilidadEmpleado();
        $resultado = $validador->obtenerVacacionColectivaActiva(10, '2026-12-14');

        self::assertNotNull($resultado);
        self::assertSame(2026, $resultado['periodo']);
        self::assertSame('2026-12-14', $resultado['fecha_inicio']);
        self::assertSame('2027-01-13', $resultado['fecha_fin']);
    }

    public function testNoBloqueaCuandoLasVacacionesColectivasYaCulminaronOEstanEnPrecarga(): void
    {
        Capsule::table('periodo_vacaciones')->insert([
            [
                'empleado_id' => 10,
                'periodo' => 2026,
                'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_PENDIENTE,
                'dias_pendientes' => 13,
                'dias_disfrutados' => 17,
                'dias_correspondientes' => 30,
                'es_colectiva' => true,
                'es_semana_santa' => false,
                'fecha_inicio' => '2026-12-14',
                'fecha_fin' => '2027-01-13',
            ],
            [
                'empleado_id' => 11,
                'periodo' => 2026,
                'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_PRECARGA,
                'dias_pendientes' => 13,
                'dias_disfrutados' => 17,
                'dias_correspondientes' => 30,
                'es_colectiva' => true,
                'es_semana_santa' => false,
                'fecha_inicio' => '2026-12-14',
                'fecha_fin' => '2027-01-13',
            ],
        ]);

        $validador = new ValidadorDisponibilidadEmpleado();

        self::assertNull($validador->obtenerVacacionColectivaActiva(10, '2027-01-14'));
        self::assertNull($validador->obtenerVacacionColectivaActiva(11, '2026-12-20'));
    }
}

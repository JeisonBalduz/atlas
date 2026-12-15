<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\RegistroAusenciaController;
use App\Model\Asistencia\AusenciaJustificadaModel;
use App\Model\Asistencia\DetalleAsistenciaModel;
use App\Model\Beneficios\TipoBeneficiosModel;
use App\Model\Vacaciones\PeriodoVacacionesModel;
use App\Model\Vacaciones\SolicitudVacacionesModel;
use App\Services\AsistenciaService;
use App\Services\AusenciasRepososService;
use App\Services\BeneficiosService;
use App\Services\CatalogosService;
use App\Services\ExploradorArchivosService;
use App\Services\GestorDocumentos;
use App\Services\VacacionesService;
use App\Utils\Config;
use flight\Engine;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ActualizacionAtlasV4Test extends TestCase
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

        $this->crearEsquema();
        $this->poblarDatosBase();
    }

    private function crearEsquema(): void
    {
        $schema = $this->capsule->schema();

        $schema->create('estatus', function (Blueprint $table): void {
            $table->increments('estatus_id');
            $table->string('estatus');
        });

        $schema->create('personas', function (Blueprint $table): void {
            $table->increments('persona_id');
            $table->string('nacionalidad')->default('V');
            $table->integer('cedula')->unique();
            $table->string('primer_nombre');
            $table->string('segundo_nombre')->nullable();
            $table->string('primer_apellido');
            $table->string('segundo_apellido')->nullable();
            $table->date('fecha_nacimiento')->nullable();
        });

        $schema->create('cargo', function (Blueprint $table): void {
            $table->increments('cargo_id');
            $table->string('cargo');
        });

        $schema->create('departamentos', function (Blueprint $table): void {
            $table->increments('departamento_id');
            $table->string('departamento');
        });

        $schema->create('dependencias', function (Blueprint $table): void {
            $table->increments('dependencia_id');
            $table->string('dependencia');
        });

        $schema->create('nivel_academicos', function (Blueprint $table): void {
            $table->increments('nivel_academico_id');
            $table->string('nivel_academico');
        });

        $schema->create('empleados', function (Blueprint $table): void {
            $table->increments('empleado_id');
            $table->integer('persona_id');
            $table->string('codigo_empleado')->nullable();
            $table->integer('estatus_id')->default(1);
            $table->integer('estatus_actual')->default(1);
            $table->integer('cargo_id')->nullable();
            $table->integer('departamento_id')->nullable();
            $table->integer('dependencia_id')->nullable();
            $table->integer('nivel_academico_id')->nullable();
        });

        $schema->create('tipo_parentesco', function (Blueprint $table): void {
            $table->increments('parentesco_id');
            $table->string('parentesco');
        });

        $schema->create('familiares', function (Blueprint $table): void {
            $table->increments('familia_id');
            $table->integer('persona_id');
            $table->integer('empleado_id');
            $table->integer('parentesco_id');
        });

        $schema->create('tipo_beneficios', function (Blueprint $table): void {
            $table->integer('tpbeneficio_id')->primary();
            $table->string('tipo_beneficio');
            $table->string('destinatario')->default('ambos');
            $table->boolean('activo')->default(true);
        });

        $schema->create('detalle_beneficio', function (Blueprint $table): void {
            $table->increments('dtbeneficio_id');
            $table->integer('beneficio_id');
            $table->integer('persona_id');
            $table->date('fecha_solicitud');
            $table->date('fecha_aprobada')->nullable();
            $table->integer('estatus')->default(2);
        });

        $schema->create('tipo_documentos', function (Blueprint $table): void {
            $table->increments('tpdocumentos_id');
            $table->string('tipo_documentos');
        });

        $schema->create('documentos', function (Blueprint $table): void {
            $table->increments('documentos_id');
            $table->integer('tipo_documento_id');
            $table->integer('persona_id');
            $table->string('codigo')->nullable();
            $table->string('ruta')->nullable();
            $table->string('estatus_documento')->default('Vigente');
            $table->string('nombre_original')->default('doc.pdf');
            $table->integer('tamano')->default(100);
            $table->string('formato')->default('pdf');
            $table->dateTime('fecha_subida')->nullable();
        });

        $schema->create('periodo_vacaciones', function (Blueprint $table): void {
            $table->increments('periodo_vacaciones_id');
            $table->integer('empleado_id');
            $table->integer('periodo');
            $table->string('estado_vacaciones')->default('Abiertas');
            $table->integer('dias_pendientes')->default(30);
            $table->integer('dias_disfrutados')->default(0);
            $table->integer('dias_correspondientes')->default(30);
            $table->boolean('es_colectiva')->default(false);
            $table->boolean('es_semana_santa')->default(false);
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
        });

        $schema->create('solicitud_vacaciones', function (Blueprint $table): void {
            $table->increments('solicitud_vacaciones_id');
            $table->integer('empleado_id');
            $table->integer('dias_solicitado');
            $table->integer('dias_afectados')->default(0);
            $table->date('fecha_inicio');
            $table->date('fecha_final');
            $table->integer('estatus')->default(1);
            $table->boolean('gerencia')->default(false);
        });

        $schema->create('detalle_vacaciones', function (Blueprint $table): void {
            $table->increments('dt_vacaciones_id');
            $table->integer('solicitud_vacaciones_id');
            $table->integer('periodo_vacaciones_id');
            $table->integer('dia_descontados');
        });

        $schema->create('detalle_solicitud_reposo', function (Blueprint $table): void {
            $table->increments('dtsolicitud_reposo_id');
            $table->integer('solicitud_vacaciones_id');
            $table->integer('dtreposo_id');
            $table->integer('dias_afectados')->default(0);
            $table->dateTime('fecha_registro')->nullable();
        });

        $schema->create('ausencia_justificada', function (Blueprint $table): void {
            $table->increments('ausencia_id');
            $table->integer('empleado_id');
            $table->integer('familia_id')->nullable();
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->integer('dias_ausencia');
            $table->integer('tipo_ausencia');
        });

        $schema->create('tipo_permisos', function (Blueprint $table): void {
            $table->increments('tppermiso_id');
            $table->string('permiso');
        });

        $schema->create('detalle_permiso', function (Blueprint $table): void {
            $table->increments('dtpermiso_id');
            $table->integer('ausencia_id');
            $table->integer('tppermiso_id');
            $table->string('motivo')->nullable();
            $table->boolean('remunerable')->default(true);
            $table->dateTime('fecha_solicitud')->nullable();
        });

        $schema->create('tipo_reposos', function (Blueprint $table): void {
            $table->increments('tpreposo_id');
            $table->string('reposo');
        });

        $schema->create('tipo_institucion_emisora', function (Blueprint $table): void {
            $table->increments('tpinstitucion_emisora_id');
            $table->string('institucion');
        });

        $schema->create('detalle_reposo', function (Blueprint $table): void {
            $table->increments('dtreposo_id');
            $table->integer('ausencia_id');
            $table->integer('tpreposo_id');
            $table->string('descripcion')->nullable();
            $table->integer('tipo_institucion_emisora_id')->nullable();
            $table->dateTime('fecha_solicitud')->nullable();
            $table->string('doctor')->nullable();
        });

        $schema->create('historial_ausencias', function (Blueprint $table): void {
            $table->increments('historial_ausencia_id');
            $table->integer('ausencia_id');
            $table->string('tipo_evento');
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->integer('dias_ausencia');
            $table->text('observacion')->nullable();
            $table->integer('documento_id')->nullable();
            $table->dateTime('fecha_registro')->nullable();
        });

        $schema->create('detalle_asistencia', function (Blueprint $table): void {
            $table->increments('dtasistencia_id');
            $table->integer('empleado_id');
            $table->string('turno');
            $table->date('fecha');
            $table->string('hora_entrada');
            $table->date('fecha_salida')->nullable();
            $table->string('hora_salida')->nullable();
        });
    }

    private function poblarDatosBase(): void
    {
        $db = $this->capsule->getConnection();
        $db->table('estatus')->insert([
            ['estatus_id' => 1, 'estatus' => 'Activo'],
            ['estatus_id' => 6, 'estatus' => 'Jubilado'],
        ]);
        $db->table('cargo')->insert(['cargo_id' => 1, 'cargo' => 'Analista']);
        $db->table('departamentos')->insert(['departamento_id' => 1, 'departamento' => 'Talento Humano']);
        $db->table('dependencias')->insert(['dependencia_id' => 1, 'dependencia' => 'Sede Regional']);
        $db->table('nivel_academicos')->insert(['nivel_academico_id' => 1, 'nivel_academico' => 'Licenciado']);
        $db->table('tipo_parentesco')->insert(['parentesco_id' => 1, 'parentesco' => 'Hijo(a)']);

        $db->table('personas')->insert([
            ['persona_id' => 1, 'nacionalidad' => 'v', 'cedula' => 20123456, 'primer_nombre' => 'Carlos', 'primer_apellido' => 'Perez'],
            ['persona_id' => 2, 'nacionalidad' => 'v', 'cedula' => 30123456, 'primer_nombre' => 'Lucia', 'primer_apellido' => 'Perez'],
        ]);

        $db->table('empleados')->insert([
            'empleado_id' => 1,
            'persona_id' => 1,
            'codigo_empleado' => 'EMP-001',
            'estatus_id' => 1,
            'estatus_actual' => 1,
            'cargo_id' => 1,
            'departamento_id' => 1,
            'dependencia_id' => 1,
            'nivel_academico_id' => 1,
        ]);

        $db->table('familiares')->insert([
            'familia_id' => 1,
            'persona_id' => 2,
            'empleado_id' => 1,
            'parentesco_id' => 1,
        ]);

        $db->table('tipo_beneficios')->insert([
            ['tpbeneficio_id' => 2, 'tipo_beneficio' => 'Prima Profesional', 'destinatario' => 'empleado', 'activo' => true],
            ['tpbeneficio_id' => 24, 'tipo_beneficio' => 'Útiles Escolares', 'destinatario' => 'familiar', 'activo' => true],
            ['tpbeneficio_id' => 32, 'tipo_beneficio' => 'Fiesta de Fin de Año', 'destinatario' => 'ambos', 'activo' => true],
        ]);

        $db->table('tipo_reposos')->insert(['tpreposo_id' => 1, 'reposo' => 'Reposo Médico']);
        $db->table('tipo_permisos')->insert(['tppermiso_id' => 1, 'permiso' => 'Cuidado Familiar']);
    }

    public function testFormatearCedulaYTipoBeneficiosDestinatario(): void
    {
        self::assertSame('V-20123456', CatalogosService::formatearCedula('v', 20123456));

        $modeloSoloEmpleado = TipoBeneficiosModel::query()->findOrFail(2);
        $modeloAmbos = TipoBeneficiosModel::query()->findOrFail(32);

        self::assertTrue($modeloSoloEmpleado->esAplicableA(TipoBeneficiosModel::DESTINATARIO_EMPLEADO));
        self::assertFalse($modeloSoloEmpleado->esAplicableA(TipoBeneficiosModel::DESTINATARIO_FAMILIAR));
        self::assertTrue($modeloAmbos->esAplicableA(TipoBeneficiosModel::DESTINATARIO_EMPLEADO));
        self::assertTrue($modeloAmbos->esAplicableA(TipoBeneficiosModel::DESTINATARIO_FAMILIAR));

        $servicio = new BeneficiosService();

        // #32 Fiesta de Fin de Año aplica a empleado y familiar
        $benEmpleado = $servicio->registrar(1, 32, '2026-11-15');
        $benFamiliar = $servicio->registrar(2, 32, '2026-11-16');
        self::assertGreaterThan(0, $benEmpleado->dtbeneficio_id);
        self::assertGreaterThan(0, $benFamiliar->dtbeneficio_id);

        // Beneficio exclusivo de familiar rechazado en titular
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionCode(422);
        $servicio->registrar(1, 24, '2026-11-16');
    }

    public function testSemanaSantaRangoDiasYReglaAnual(): void
    {
        $servicio = new VacacionesService();

        try {
            $servicio->generarSemanaSanta(4, 2026);
            self::fail('Debió rechazar 4 días en Semana Santa.');
        } catch (InvalidArgumentException $excepcion) {
            self::assertSame(422, $excepcion->getCode());
        }

        $resultado = $servicio->generarSemanaSanta(3, 2026, '2026-04-06', '2026-04-08');
        self::assertSame(2026, $resultado['anio']);
        self::assertSame(3, $resultado['dias_descontados']);
        self::assertSame(1, $resultado['procesados']);
        self::assertSame('2026-04-06', $resultado['fecha_inicio']);
        self::assertSame('2026-04-08', $resultado['fecha_fin']);

        $periodo = PeriodoVacacionesModel::query()->where('empleado_id', 1)->where('periodo', 2026)->firstOrFail();
        self::assertSame(27, $periodo->dias_pendientes);
        self::assertTrue($periodo->es_semana_santa);
        self::assertSame('2026-04-06', $periodo->fecha_inicio?->format('Y-m-d'));
        self::assertSame('2026-04-08', $periodo->fecha_fin?->format('Y-m-d'));

        // Colectivas 2027 con rango propio fecha_inicio / fecha_fin
        $colectivas = $servicio->generarPrecargaColectiva(17, 2027, '2027-08-02', '2027-08-24');
        self::assertSame(1, $colectivas['insertados']);
        self::assertSame('2027-08-02', $colectivas['fecha_inicio']);
        self::assertSame('2027-08-24', $colectivas['fecha_fin']);
        $periodoCol = PeriodoVacacionesModel::query()->where('empleado_id', 1)->where('periodo', 2027)->firstOrFail();
        self::assertSame('2027-08-02', $periodoCol->fecha_inicio?->format('Y-m-d'));
        self::assertSame('2027-08-24', $periodoCol->fecha_fin?->format('Y-m-d'));

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionCode(409);
        $servicio->generarSemanaSanta(2, 2026);
    }

    public function testSincronizarVacacionesTerminadasOptimizado(): void
    {
        $servicio = new VacacionesService();

        // Periodo Abiertas con saldo > 0 no debe cambiar
        PeriodoVacacionesModel::query()->create([
            'empleado_id' => 1,
            'periodo' => 2025,
            'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_PENDIENTE,
            'dias_correspondientes' => 30,
            'dias_disfrutados' => 10,
            'dias_pendientes' => 20,
        ]);

        self::assertSame(0, $servicio->sincronizarVacacionesTerminadas());

        // Periodo Abiertas agotado (dias_pendientes = 0) + solicitud vencida -> Cerrado / 0
        $periodoAgotado = PeriodoVacacionesModel::query()->create([
            'empleado_id' => 1,
            'periodo' => 2024,
            'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_PENDIENTE,
            'dias_correspondientes' => 30,
            'dias_disfrutados' => 30,
            'dias_pendientes' => 0,
        ]);
        // Periodo erróneamente marcado Terminadas con saldo pendiente > 0 -> se corrige a Abiertas
        $periodoMalTerminado = PeriodoVacacionesModel::query()->create([
            'empleado_id' => 1,
            'periodo' => 2023,
            'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_TERMINADO,
            'dias_correspondientes' => 30,
            'dias_disfrutados' => 15,
            'dias_pendientes' => 15,
        ]);
        $solicitudVencida = SolicitudVacacionesModel::query()->create([
            'empleado_id' => 1,
            'dias_solicitado' => 5,
            'dias_afectados' => 5,
            'fecha_inicio' => '2025-01-02',
            'fecha_final' => '2025-01-08',
            'estatus' => 2,
            'gerencia' => false,
        ]);

        $actualizados = $servicio->sincronizarVacacionesTerminadas('2026-12-02');
        self::assertSame(3, $actualizados);

        $periodoAgotado->refresh();
        $periodoMalTerminado->refresh();
        $solicitudVencida->refresh();
        self::assertSame(PeriodoVacacionesModel::ESTADO_TERMINADO, $periodoAgotado->estado_vacaciones);
        self::assertSame(PeriodoVacacionesModel::ESTADO_PENDIENTE, $periodoMalTerminado->estado_vacaciones);
        self::assertSame(0, $solicitudVencida->estatus);

        // Solicitud con fecha_final >= fechaReferencia permanece abierta/aprobada
        $solicitudVigente = SolicitudVacacionesModel::query()->create([
            'empleado_id' => 1,
            'dias_solicitado' => 4,
            'dias_afectados' => 4,
            'fecha_inicio' => '2026-12-01',
            'fecha_final' => '2026-12-05',
            'estatus' => 2,
            'gerencia' => false,
        ]);
        self::assertSame(0, $servicio->sincronizarVacacionesTerminadas('2026-12-02'));
        $solicitudVigente->refresh();
        self::assertSame(2, $solicitudVigente->estatus);

        // Cuando la fecha de hoy supera su fecha_final, se marca automáticamente como Terminada (0)
        self::assertSame(1, $servicio->sincronizarVacacionesTerminadas('2026-12-06'));
        $solicitudVigente->refresh();
        self::assertSame(0, $solicitudVigente->estatus);

        // Segunda llamada sin nuevos cambios: no ejecuta actualizaciones innecesarias
        self::assertSame(0, $servicio->sincronizarVacacionesTerminadas('2026-12-06'));

        // Separación de estatus de aprobación vs estatus de disfrute por fecha final
        $pendienteAbierta = $servicio->resolverEstatusSolicitudDetalle(1, 'Pendiente', false, '2026-12-10', '2026-12-02');
        self::assertSame('Pendiente', $pendienteAbierta['estatus_aprobacion']);
        self::assertSame(PeriodoVacacionesModel::ESTADO_PENDIENTE, $pendienteAbierta['estatus_disfrute']);

        $gerenciaTerminada = $servicio->resolverEstatusSolicitudDetalle(0, 'Terminada', true, '2026-01-30', '2026-12-02');
        self::assertSame('Aprobada por Gerencia', $gerenciaTerminada['estatus_aprobacion']);
        self::assertSame(PeriodoVacacionesModel::ESTADO_TERMINADO, $gerenciaTerminada['estatus_disfrute']);

        $thVigente = $servicio->resolverEstatusSolicitudDetalle(2, 'Aprobada por Talento Humano', false, '2026-12-05', '2026-12-02');
        self::assertSame('Aprobada por Talento Humano', $thVigente['estatus_aprobacion']);
        self::assertSame(PeriodoVacacionesModel::ESTADO_PENDIENTE, $thVigente['estatus_disfrute']);

        $reposo = $servicio->resolverEstatusSolicitudDetalle(6, 'Reposo', false, '2026-09-11', '2026-12-02');
        self::assertSame('Reposo', $reposo['estatus_aprobacion']);
        self::assertSame('Reposo', $reposo['estatus_disfrute']);

        // Constantes de SolicitudVacacionesModel y negación RRHH / Gerencia
        self::assertSame('Terminado', SolicitudVacacionesModel::etiquetaEstatus(0));
        self::assertSame('Pendiente', SolicitudVacacionesModel::etiquetaEstatus(1));
        self::assertSame('Aprobada por Talento Humano', SolicitudVacacionesModel::etiquetaEstatus(2));
        self::assertSame('Negada por Talento Humano', SolicitudVacacionesModel::etiquetaEstatus(3));
        self::assertSame('Aprobada por Gerencia', SolicitudVacacionesModel::etiquetaEstatus(4));
        self::assertSame('Negada por Gerencia', SolicitudVacacionesModel::etiquetaEstatus(5));
        self::assertSame('Reposo', SolicitudVacacionesModel::etiquetaEstatus(6));

        $solNegarTh = SolicitudVacacionesModel::query()->create([
            'empleado_id' => 1,
            'dias_solicitado' => 3,
            'dias_afectados' => 3,
            'fecha_inicio' => '2026-12-10',
            'fecha_final' => '2026-12-14',
            'estatus' => SolicitudVacacionesModel::ESTATUS_PENDIENTE,
            'gerencia' => false,
        ]);
        $servicio->procesarCambioEstatus($solNegarTh, SolicitudVacacionesModel::ESTATUS_NEGADA_TH);
        $solNegarTh->refresh();
        self::assertSame(3, $solNegarTh->estatus);
        self::assertSame(0, $solNegarTh->dias_afectados);

        $servicio->procesarCambioEstatus($solNegarTh, SolicitudVacacionesModel::ESTATUS_NEGADA_GERENCIA);
        $solNegarTh->refresh();
        self::assertSame(5, $solNegarTh->estatus);
        self::assertTrue((bool) $solNegarTh->gerencia);

        // Consistencia exacta al solicitar exactamente el mismo número de días disponibles (ej. 13 de 13)
        $calc13 = $servicio->calcularFechaFinYReincorporacion('2026-12-02', 13);
        self::assertSame(13, $servicio->calcularDiasDisfrutadosPorCorte('2026-12-02', $calc13['fecha_final']));

        // Vacación en Reposo (estatus = 6) rechaza aprobar o negar
        $solReposo = SolicitudVacacionesModel::query()->create([
            'empleado_id' => 1,
            'dias_solicitado' => 4,
            'dias_afectados' => 2,
            'fecha_inicio' => '2026-12-01',
            'fecha_final' => '2026-12-05',
            'estatus' => SolicitudVacacionesModel::ESTATUS_REPOSO,
            'gerencia' => true,
        ]);
        try {
            $servicio->procesarCambioEstatus($solReposo, SolicitudVacacionesModel::ESTATUS_APROBADA_TH);
            self::fail('No debe aprobarse una solicitud en Reposo.');
        } catch (InvalidArgumentException $excepcion) {
            self::assertSame(422, $excepcion->getCode());
        }

        // Estatus 7 = Suspendida manual: etiqueta, detalle, transición con reintegro y bloqueo de aprobación/negación
        self::assertSame(7, SolicitudVacacionesModel::ESTATUS_SUSPENDIDA);
        self::assertSame('Suspendida', SolicitudVacacionesModel::etiquetaEstatus(SolicitudVacacionesModel::ESTATUS_SUSPENDIDA));
        $detalleSuspendida = $servicio->resolverEstatusSolicitudDetalle(7, 'Suspendida', false, '2026-12-10', '2026-12-02');
        self::assertSame('Suspendida', $detalleSuspendida['estatus_aprobacion']);
        self::assertSame('Suspendida', $detalleSuspendida['estatus_disfrute']);

        $periodoSuspendible = PeriodoVacacionesModel::query()->create([
            'empleado_id' => 1,
            'periodo' => 2026,
            'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_PENDIENTE,
            'dias_correspondientes' => 30,
            'dias_disfrutados' => 8,
            'dias_pendientes' => 22,
        ]);
        $solSuspendible = SolicitudVacacionesModel::query()->create([
            'empleado_id' => 1,
            'dias_solicitado' => 8,
            'dias_afectados' => 8,
            'fecha_inicio' => '2026-11-02',
            'fecha_final' => '2026-11-12',
            'estatus' => SolicitudVacacionesModel::ESTATUS_APROBADA_TH,
            'gerencia' => false,
        ]);
        $this->capsule->getConnection()->table('detalle_vacaciones')->insert([
            'solicitud_vacaciones_id' => $solSuspendible->solicitud_vacaciones_id,
            'periodo_vacaciones_id' => $periodoSuspendible->periodo_vacaciones_id,
            'dia_descontados' => 8,
        ]);
        $servicio->procesarCambioEstatus($solSuspendible, SolicitudVacacionesModel::ESTATUS_SUSPENDIDA, 6);
        $solSuspendible->refresh();
        $periodoSuspendible->refresh();
        self::assertSame(7, (int) $solSuspendible->estatus);
        self::assertSame(6, (int) $solSuspendible->dias_afectados);
        self::assertSame(24, (int) $periodoSuspendible->dias_pendientes);
        self::assertSame(6, (int) $periodoSuspendible->dias_disfrutados);

        try {
            $servicio->procesarCambioEstatus($solSuspendible, SolicitudVacacionesModel::ESTATUS_NEGADA_GERENCIA);
            self::fail('No debe aprobarse ni negarse una solicitud Suspendida.');
        } catch (InvalidArgumentException $excepcion) {
            self::assertSame(422, $excepcion->getCode());
        }

        // Ejemplo suspensión: 8 días solicitados -> fecha corte al día 6 => 6 disfrutados, 2 a reintegrar
        $calc8 = $servicio->calcularFechaFinYReincorporacion('2026-11-02', 8);
        $disfrutadosAlDia6 = $servicio->calcularDiasDisfrutadosPorCorte('2026-11-02', '2026-11-10');
        self::assertSame(6, $disfrutadosAlDia6);
        self::assertSame(2, 8 - $disfrutadosAlDia6);
        self::assertSame('2026-11-12', $calc8['fecha_final']);

        // Vacación terminada (estatus = 0) bloquea edición de fechas/días
        $solTerminada = SolicitudVacacionesModel::query()->create([
            'empleado_id' => 1,
            'dias_solicitado' => 5,
            'dias_afectados' => 5,
            'fecha_inicio' => '2025-05-05',
            'fecha_final' => '2025-05-12',
            'estatus' => SolicitudVacacionesModel::ESTATUS_TERMINADA,
            'gerencia' => false,
        ]);

        // Permite conservar fechas sin cambios
        $actualizadaMismasFechas = $servicio->actualizarSolicitud($solTerminada, '2025-05-05', '2025-05-12', 5, true);
        self::assertTrue((bool) $actualizadaMismasFechas->gerencia);

        // Rechaza modificar fecha_inicio / fecha_final / dias en vacación terminada
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionCode(422);
        $servicio->actualizarSolicitud($solTerminada, '2025-05-06', '2025-05-13', 5, true);
    }

    public function testAusenciasExtensionConAmbasFechasYFiltroPorFamiliar(): void
    {
        $servicioAusencias = new AusenciasRepososService();
        $servicioVacaciones = new VacacionesService();

        $reposo = AusenciaJustificadaModel::query()->create([
            'empleado_id' => 1,
            'familia_id' => null,
            'fecha_inicio' => '2026-04-01',
            'fecha_fin' => '2026-04-05',
            'dias_ausencia' => 5,
            'tipo_ausencia' => 2,
        ]);
        $this->capsule->getConnection()->table('detalle_reposo')->insert([
            'ausencia_id' => $reposo->ausencia_id,
            'tpreposo_id' => 1,
            'descripcion' => 'Reposo inicial',
        ]);

        $permisoFamiliar = AusenciaJustificadaModel::query()->create([
            'empleado_id' => 1,
            'familia_id' => 1,
            'fecha_inicio' => '2026-05-10',
            'fecha_fin' => '2026-05-11',
            'dias_ausencia' => 2,
            'tipo_ausencia' => 1,
        ]);
        $this->capsule->getConnection()->table('detalle_permiso')->insert([
            'ausencia_id' => $permisoFamiliar->ausencia_id,
            'tppermiso_id' => 1,
            'motivo' => 'Consulta pediatrica',
            'remunerable' => true,
        ]);

        $ext = $servicioAusencias->extenderReposo(
            (int) $reposo->ausencia_id,
            '2026-04-12',
            'Prórroga médica',
            99,
            $servicioVacaciones,
            false,
            '2026-04-06'
        );

        self::assertSame('2026-04-06', $ext['fecha_inicio']);
        self::assertSame('2026-04-12', $ext['fecha_fin']);
        self::assertSame(7, $ext['dias_ausencia']);

        $historial = $servicioAusencias->obtenerHistorialPorEmpleado(1);
        self::assertCount(2, $historial);

        $detallesFamiliar = $servicioAusencias->listarDetallesGenerales(['por_familiar' => 'familiar']);
        self::assertSame(1, $detallesFamiliar['resumen']['total_por_familiar']);
        self::assertCount(1, $detallesFamiliar['empleados'][0]['registros']);
    }

    public function testAsistenciaFormato12hYFechaSalida(): void
    {
        self::assertSame('12:15 AM', AsistenciaService::formatearHora12h('00:15:00'));
        self::assertSame('12:00 PM', AsistenciaService::formatearHora12h('12:00'));
        self::assertSame('04:30 PM', AsistenciaService::formatearHora12h('16:30:00'));
        self::assertSame('11:59 PM', AsistenciaService::formatearHora12h('23:59'));

        $servicio = new AsistenciaService();
        $entrada = $servicio->registrarEntrada(1, 'Diurno', '2026-05-18', '08:15 AM');
        self::assertSame('08:15:00', $entrada->hora_entrada);

        $salida = $servicio->registrarSalida(1, '2026-05-18', '04:30 PM');
        self::assertSame('16:30:00', $salida->hora_salida);
        self::assertSame('2026-05-18', substr((string) $salida->fecha_salida, 0, 10));

        $listado = $servicio->listarRegistrosDetallados('2026-05-18');
        self::assertCount(1, $listado);
        self::assertSame('18-05-2026', $listado[0]['fecha_inicio']);
        self::assertSame('08:15 AM', $listado[0]['hora_entrada_12h']);
        self::assertSame('18-05-2026', $listado[0]['fecha_fin']);
        self::assertSame('04:30 PM', $listado[0]['hora_salida_12h']);

        self::assertCount(1, $servicio->listarRegistrosDetallados(null, 250, [
            'departamento_id' => 1,
            'turno' => 'Diurno',
            'fecha_inicio' => '2026-05-18',
            'fecha_fin' => '2026-05-18',
        ]));
        self::assertCount(0, $servicio->listarRegistrosDetallados(null, 250, [
            'turno' => 'Tarde',
        ]));
        self::assertCount(0, $servicio->listarRegistrosDetallados(null, 250, [
            'departamento_id' => 999,
        ]));
    }

    public function testDetallesVacacionesSinFechasEnPeriodosYEstatusSegunDiasPendientes(): void
    {
        $db = $this->capsule->getConnection();
        $db->statement("ATTACH DATABASE ':memory:' AS public");
        $db->statement(<<<'SQL'
            CREATE TABLE public.vw_solicitudes_vacaciones (
                solicitud_vacaciones_id INTEGER,
                empleado_id INTEGER,
                cedula TEXT,
                nombre_completo TEXT,
                dias_solicitado INTEGER,
                dias_afectados INTEGER,
                fecha_inicio TEXT,
                fecha_final TEXT,
                estatus_descripcion TEXT
            )
        SQL);

        // Empleado 1: tiene período 2026 con fecha_inicio/fecha_fin pasadas pero 27 días pendientes -> debe ser Abiertas
        PeriodoVacacionesModel::query()->create([
            'empleado_id' => 1,
            'periodo' => 2026,
            'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_PENDIENTE,
            'dias_correspondientes' => 30,
            'dias_disfrutados' => 3,
            'dias_pendientes' => 27,
            'es_semana_santa' => true,
            'fecha_inicio' => '2026-04-06',
            'fecha_fin' => '2026-04-08',
        ]);

        $db->table('empleados')->insert([
            'empleado_id' => 2,
            'persona_id' => 2,
            'codigo_empleado' => 'EMP-002',
            'estatus_id' => 1,
            'estatus_actual' => 1,
            'cargo_id' => 1,
            'departamento_id' => 1,
            'dependencia_id' => 1,
            'nivel_academico_id' => 1,
        ]);

        // Empleado 2: período agotado, días pendientes = 0 -> debe ser Cerrado
        PeriodoVacacionesModel::query()->create([
            'empleado_id' => 2,
            'periodo' => 2025,
            'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_TERMINADO,
            'dias_correspondientes' => 30,
            'dias_disfrutados' => 30,
            'dias_pendientes' => 0,
        ]);

        $servicio = new VacacionesService();
        $detalles = $servicio->listarDetallesGenerales();

        self::assertCount(2, $detalles['registros']);
        // Orden descendente: primero el último registro creado (empleado 2), de último el primero (empleado 1)
        self::assertSame(2, (int) $detalles['registros'][0]['empleado_id']);
        self::assertSame(1, (int) $detalles['registros'][1]['empleado_id']);

        $porEmpleado = [];
        foreach ($detalles['registros'] as $filaEmp) {
            $porEmpleado[(int) $filaEmp['empleado_id']] = $filaEmp;
        }

        // Empleado 1 con 27 días pendientes debe figurar Abiertas y su período no expone fecha_inicio/fecha_fin
        self::assertSame(PeriodoVacacionesModel::ESTADO_PENDIENTE, $porEmpleado[1]['estado_vacaciones']);
        self::assertSame(27, $porEmpleado[1]['dias_pendientes']);
        self::assertCount(1, $porEmpleado[1]['historial']);
        self::assertSame(PeriodoVacacionesModel::ESTADO_PENDIENTE, $porEmpleado[1]['historial'][0]['estado_vacaciones']);
        self::assertSame(PeriodoVacacionesModel::ESTADO_PENDIENTE, $porEmpleado[1]['historial'][0]['estatus_disfrute']);
        self::assertArrayHasKey('fecha_inicio', $porEmpleado[1]['historial'][0]);
        self::assertArrayHasKey('fecha_fin', $porEmpleado[1]['historial'][0]);

        // Empleado 2 con 0 días pendientes debe figurar Cerrado
        self::assertSame(PeriodoVacacionesModel::ESTADO_TERMINADO, $porEmpleado[2]['estado_vacaciones']);
        self::assertSame(PeriodoVacacionesModel::ESTADO_TERMINADO, $porEmpleado[2]['historial'][0]['estado_vacaciones']);

        // Historial individual también expone fechas en períodos y respeta Pendiente con saldo > 0
        $hist1 = $servicio->historialIndividualEmpleado(1);
        self::assertCount(1, $hist1['periodos']);
        self::assertSame(PeriodoVacacionesModel::ESTADO_PENDIENTE, $hist1['periodos'][0]['estado_vacaciones']);
        self::assertArrayHasKey('fecha_inicio', $hist1['periodos'][0]);
        self::assertArrayHasKey('fecha_fin', $hist1['periodos'][0]);
    }

    public function testFlujoAprobacionSecuencialRrhhLuegoGerencia(): void
    {
        $servicio = new VacacionesService();

        PeriodoVacacionesModel::query()->create([
            'empleado_id' => 1,
            'periodo' => 2026,
            'estado_vacaciones' => PeriodoVacacionesModel::ESTADO_PENDIENTE,
            'dias_correspondientes' => 30,
            'dias_disfrutados' => 0,
            'dias_pendientes' => 30,
        ]);

        // Solicitud con gerencia = true: no puede ser aprobada ni negada por Gerencia sin pasar primero por RRHH
        $solGerencia = SolicitudVacacionesModel::query()->create([
            'empleado_id' => 1,
            'dias_solicitado' => 5,
            'dias_afectados' => 5,
            'fecha_inicio' => '2026-12-10',
            'fecha_final' => '2026-12-16',
            'estatus' => SolicitudVacacionesModel::ESTATUS_PENDIENTE,
            'gerencia' => true,
        ]);

        try {
            $servicio->procesarCambioEstatus($solGerencia, SolicitudVacacionesModel::ESTATUS_APROBADA_GERENCIA);
            self::fail('No debe aprobar por Gerencia antes de RRHH.');
        } catch (InvalidArgumentException $excepcion) {
            self::assertSame(422, $excepcion->getCode());
        }

        try {
            $servicio->procesarCambioEstatus($solGerencia, SolicitudVacacionesModel::ESTATUS_NEGADA_GERENCIA);
            self::fail('No debe negar por Gerencia antes de pasar por RRHH.');
        } catch (InvalidArgumentException $excepcion) {
            self::assertSame(422, $excepcion->getCode());
        }

        // Paso 1: Aprueba RRHH (2), preservando `gerencia = true` para habilitar después a Gerencia
        $servicio->procesarCambioEstatus($solGerencia, SolicitudVacacionesModel::ESTATUS_APROBADA_TH);
        $solGerencia->refresh();
        self::assertSame(SolicitudVacacionesModel::ESTATUS_APROBADA_TH, (int) $solGerencia->estatus);
        self::assertTrue((bool) $solGerencia->gerencia);

        // Paso 2: Ahora sí puede aprobar Gerencia (4)
        $servicio->procesarCambioEstatus($solGerencia, SolicitudVacacionesModel::ESTATUS_APROBADA_GERENCIA);
        $solGerencia->refresh();
        self::assertSame(SolicitudVacacionesModel::ESTATUS_APROBADA_GERENCIA, (int) $solGerencia->estatus);
        self::assertTrue((bool) $solGerencia->gerencia);

        // Solicitud sin gerencia = false rechaza aprobación por Gerencia
        $solSoloRrhh = SolicitudVacacionesModel::query()->create([
            'empleado_id' => 1,
            'dias_solicitado' => 3,
            'dias_afectados' => 3,
            'fecha_inicio' => '2026-12-18',
            'fecha_final' => '2026-12-22',
            'estatus' => SolicitudVacacionesModel::ESTATUS_APROBADA_TH,
            'gerencia' => false,
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionCode(422);
        $servicio->procesarCambioEstatus($solSoloRrhh, SolicitudVacacionesModel::ESTATUS_APROBADA_GERENCIA);
    }

    public function testBloqueoPorVacacionesEnCursoYExcepcionSuspensionOReposo(): void
    {
        $servicio = new VacacionesService();
        $fechaHoy = date('Y-m-d');
        $fechaInicio = date('Y-m-d', strtotime('-1 day'));
        $fechaFin = date('Y-m-d', strtotime('+5 days'));

        // Trabajador con vacación aprobada vigente (fecha_hoy <= fecha_final)
        $vacacionVigente = SolicitudVacacionesModel::query()->create([
            'empleado_id' => 1,
            'dias_solicitado' => 5,
            'dias_afectados' => 5,
            'fecha_inicio' => $fechaInicio,
            'fecha_final' => $fechaFin,
            'estatus' => SolicitudVacacionesModel::ESTATUS_APROBADA_TH,
            'gerencia' => false,
        ]);

        $bloqueante = $servicio->obtenerVacacionVigenteBloqueante(1, $fechaHoy);
        self::assertNotNull($bloqueante);
        self::assertSame((int) $vacacionVigente->solicitud_vacaciones_id, $bloqueante['solicitud_vacaciones_id']);
        self::assertStringContainsString(
            date('d-m-Y', strtotime($fechaFin)),
            $servicio->construirMensajeBloqueoVacacionVigente($bloqueante)
        );

        // Debe bloquear incluso si la nueva solicitud es para fechas futuras distintas
        $futuroInicio = date('Y-m-d', strtotime('+20 days'));
        $futuroFin = date('Y-m-d', strtotime('+25 days'));
        try {
            $servicio->registrarSolicitudVacaciones(1, 4, $futuroInicio, $futuroFin, false);
            self::fail('Debió bloquear una nueva solicitud mientras existen vacaciones en curso.');
        } catch (InvalidArgumentException $excepcion) {
            self::assertSame(422, $excepcion->getCode());
            self::assertStringContainsString(date('d-m-Y', strtotime($fechaFin)), $excepcion->getMessage());
        }

        // Cuando fecha_hoy > fecha_final, ya no bloquea
        $despuesDeFin = date('Y-m-d', strtotime('+6 days'));
        self::assertNull($servicio->obtenerVacacionVigenteBloqueante(1, $despuesDeFin));

        // Excepción obligatoria: si pasa a Suspendida (7) o Reposo (6), SÍ debe permitir solicitar nuevamente
        $vacacionVigente->estatus = SolicitudVacacionesModel::ESTATUS_SUSPENDIDA;
        $vacacionVigente->save();
        self::assertNull($servicio->obtenerVacacionVigenteBloqueante(1, $fechaHoy));

        $vacacionVigente->estatus = SolicitudVacacionesModel::ESTATUS_REPOSO;
        $vacacionVigente->save();
        self::assertNull($servicio->obtenerVacacionVigenteBloqueante(1, $fechaHoy));
    }

    public function testMetodosVacacionesYBloqueoEmisionPermisoMientrasEstaDeVacaciones(): void
    {
        $servicio = new VacacionesService();
        $fechaHoy = date('Y-m-d');
        $fechaInicio = date('Y-m-d', strtotime('-1 day'));
        $fechaFin = date('Y-m-d', strtotime('+4 days'));

        $vacacion = SolicitudVacacionesModel::query()->create([
            'empleado_id' => 1,
            'dias_solicitado' => 5,
            'dias_afectados' => 5,
            'fecha_inicio' => $fechaInicio,
            'fecha_final' => $fechaFin,
            'estatus' => SolicitudVacacionesModel::ESTATUS_APROBADA_GERENCIA,
            'gerencia' => true,
        ]);

        // 1. Método 1: empleadoEstaDeVacaciones
        self::assertTrue($servicio->empleadoEstaDeVacaciones(1, $fechaHoy));
        self::assertFalse($servicio->empleadoEstaDeVacaciones(1, date('Y-m-d', strtotime('+6 days'))));

        // 2. Método 2: empleadoEstaDeVacacionesEntreFechas
        self::assertTrue($servicio->empleadoEstaDeVacacionesEntreFechas(1, $fechaInicio, $fechaFin));
        self::assertFalse($servicio->empleadoEstaDeVacacionesEntreFechas(
            1,
            date('Y-m-d', strtotime('+10 days')),
            date('Y-m-d', strtotime('+12 days'))
        ));

        // 3. Bloqueo de emisión de Permiso en RegistroAusenciaController aunque las fechas sean diferentes
        $captura = (object) ['codigo' => 0, 'json' => []];
        $appMock = new class ($captura) extends Engine {
            public function __construct(private object $captura)
            {
                parent::__construct();
            }

            public function json($data, int $code = 200, bool $encode = true, string $charset = 'utf-8', int $option = 0): void
            {
                $this->captura->codigo = $code;
                $this->captura->json = is_array($data) ? $data : [];
            }
        };

        $_POST = [
            'empleado_id' => '1',
            'tipo_ausencia' => '1',
            'fecha_inicio' => date('Y-m-d', strtotime('+15 days')),
            'fecha_fin' => date('Y-m-d', strtotime('+16 days')),
            'dias_ausencia' => '2',
            'tppermiso_id' => '1',
            'motivo' => 'Trámite personal',
        ];
        $_SERVER['REQUEST_METHOD'] = 'POST';

        $gestor = new GestorDocumentos($this->capsule->getConnection(), sys_get_temp_dir(), 5242880);
        $controlador = new RegistroAusenciaController(
            $appMock,
            new Config([]),
            new CatalogosService(),
            new AusenciasRepososService(),
            $servicio,
            $gestor,
            new ExploradorArchivosService($gestor)
        );
        $controlador->store();

        self::assertSame(422, $captura->codigo);
        self::assertFalse((bool) ($captura->json['ok'] ?? true));
        self::assertStringContainsString(
            date('d-m-Y', strtotime($fechaFin)),
            (string) ($captura->json['message'] ?? '')
        );

        // Si las vacaciones pasan a Suspendida (7), empleadoEstaDeVacaciones pasa a false y ya permite emitir el permiso
        $vacacion->estatus = SolicitudVacacionesModel::ESTATUS_SUSPENDIDA;
        $vacacion->save();
        self::assertFalse($servicio->empleadoEstaDeVacaciones(1, $fechaHoy));

        $_POST = [];
    }
}

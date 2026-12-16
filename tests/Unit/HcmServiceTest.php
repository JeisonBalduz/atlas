<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Beneficios\DetalleHcmModel;
use App\Services\GestorDocumentos;
use App\Services\HcmService;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/**
 * Fase 7: Pruebas integrales del Módulo HCM (lotes, duplicados, matriz por parentesco/edad/estado civil,
 * flujo Caracas con documento obligatorio, historial inmutable, exclusión y validación cruzada en Beneficios).
 */
final class HcmServiceTest extends TestCase
{
    private Capsule $capsule;
    private HcmService $service;
    private GestorDocumentos $gestorDocumentos;
    private string $tempDir;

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

        $schema = $this->capsule->schema();

        $schema->create('estado_civil', static function (Blueprint $t): void {
            $t->integer('estado_civil_id')->primary();
            $t->string('estado_civil');
        });
        $schema->create('estatus', static function (Blueprint $t): void {
            $t->integer('estatus_id')->primary();
            $t->string('estatus');
        });
        $schema->create('tipo_parentesco', static function (Blueprint $t): void {
            $t->integer('parentesco_id')->primary();
            $t->string('parentesco');
        });
        $schema->create('tipo_documentos', static function (Blueprint $t): void {
            $t->integer('tpdocumentos_id')->primary();
            $t->string('tipo_documentos');
        });
        $schema->create('personas', static function (Blueprint $t): void {
            $t->increments('persona_id');
            $t->string('primer_nombre');
            $t->string('segundo_nombre')->nullable();
            $t->string('primer_apellido');
            $t->string('segundo_apellido')->nullable();
            $t->string('nacionalidad')->default('V');
            $t->string('cedula')->nullable();
            $t->date('fecha_nacimiento')->nullable();
            $t->integer('estado_civil_id')->default(1);
        });
        $schema->create('empleados', static function (Blueprint $t): void {
            $t->increments('empleado_id');
            $t->integer('persona_id');
            $t->integer('estatus_id')->default(4);
            $t->integer('nivel_academico_id')->nullable();
            $t->integer('cargo_id')->nullable();
            $t->integer('departamento_id')->nullable();
        });
        $schema->create('familiares', static function (Blueprint $t): void {
            $t->increments('familia_id');
            $t->integer('empleado_id');
            $t->integer('persona_id');
            $t->integer('parentesco_id');
        });
        $schema->create('usuarios', static function (Blueprint $t): void {
            $t->increments('usuario_id');
            $t->string('nombre_usuario');
        });
        $schema->create('documentos', static function (Blueprint $t): void {
            $t->increments('documentos_id');
            $t->integer('persona_id');
            $t->integer('tipo_documento_id');
            $t->string('codigo')->nullable();
            $t->string('ruta')->nullable();
            $t->string('nombre_original')->nullable();
            $t->string('formato')->nullable();
            $t->integer('tamano')->nullable();
            $t->string('estatus_documento')->default('Vigente');
            $t->string('fecha_subida')->nullable();
        });
        $schema->create('detalle_hcm', static function (Blueprint $t): void {
            $t->increments('dthcm_id');
            $t->integer('empleado_id');
            $t->integer('persona_id');
            $t->integer('familia_id')->nullable();
            $t->string('lote_codigo')->nullable();
            $t->string('estatus')->default(DetalleHcmModel::ESTATUS_PENDIENTE_INCORPORACION);
            $t->date('fecha_ingreso');
            $t->string('tipo_afiliacion')->nullable();
            $t->integer('documento_id')->nullable();
            $t->string('motivo_exclusion')->nullable();
            $t->text('observaciones')->nullable();
            $t->integer('usuario_registro_id')->nullable();
            $t->string('creado_en')->nullable();
            $t->string('actualizado_en')->nullable();
        });
        $schema->create('hcm_historial', static function (Blueprint $t): void {
            $t->increments('hcm_historial_id');
            $t->integer('dthcm_id');
            $t->integer('empleado_id');
            $t->integer('persona_id');
            $t->string('estatus_anterior')->nullable();
            $t->string('estatus_nuevo');
            $t->string('accion');
            $t->text('motivo')->nullable();
            $t->text('observaciones')->nullable();
            $t->integer('documento_id')->nullable();
            $t->integer('usuario_id')->nullable();
            $t->string('fecha_evento')->nullable();
        });

        // Catálogos base
        $db = $this->capsule->getConnection();
        $db->table('estado_civil')->insert([
            ['estado_civil_id' => 1, 'estado_civil' => 'Soltero/a'],
            ['estado_civil_id' => 2, 'estado_civil' => 'Casado/a'],
            ['estado_civil_id' => 5, 'estado_civil' => 'Estado de derecho'],
        ]);
        $db->table('estatus')->insert([
            ['estatus_id' => 4, 'estatus' => 'Empleado'],
            ['estatus_id' => 6, 'estatus' => 'Jubilado'],
        ]);
        $db->table('tipo_parentesco')->insert([
            ['parentesco_id' => 1, 'parentesco' => 'Madre'],
            ['parentesco_id' => 2, 'parentesco' => 'Padre'],
            ['parentesco_id' => 3, 'parentesco' => 'Hijo'],
            ['parentesco_id' => 4, 'parentesco' => 'Hija'],
            ['parentesco_id' => 6, 'parentesco' => 'Cónyuge'],
        ]);
        $db->table('tipo_documentos')->insert([
            ['tpdocumentos_id' => 1, 'tipo_documentos' => 'Cédula de Identidad'],
            ['tpdocumentos_id' => 2, 'tipo_documentos' => 'Partida de Nacimiento del Titular'],
            ['tpdocumentos_id' => 3, 'tipo_documentos' => 'Partida de Nacimiento de Hijos / Hijas'],
            ['tpdocumentos_id' => 4, 'tipo_documentos' => 'Acta de Matrimonio'],
            ['tpdocumentos_id' => 5, 'tipo_documentos' => 'Declaración de Unión Estable de Hecho'],
            ['tpdocumentos_id' => 18, 'tipo_documentos' => 'Confirmación de Incorporación HCM (Caracas)'],
            ['tpdocumentos_id' => 19, 'tipo_documentos' => 'Notificación de Exclusión HCM (Caracas)'],
            ['tpdocumentos_id' => 20, 'tipo_documentos' => 'Documento de Disolución de Unión Estable de Hecho'],
            ['tpdocumentos_id' => 21, 'tipo_documentos' => 'Acta de Divorcio'],
            ['tpdocumentos_id' => 22, 'tipo_documentos' => 'Resolución o Constancia de Jubilación'],
            ['tpdocumentos_id' => 23, 'tipo_documentos' => 'Exposición de Motivos (Exclusión HCM)'],
        ]);
        $db->table('usuarios')->insert(['usuario_id' => 1, 'nombre_usuario' => 'admin']);

        // Empleado #1 Casado (persona 1) + Hijo 10 años (persona 2) + Hijo 27 años (persona 3) + Cónyuge (persona 4) + Madre (persona 5)
        $db->table('personas')->insert([
            ['persona_id' => 1, 'primer_nombre' => 'Carlos', 'primer_apellido' => 'Pérez', 'cedula' => '15000001', 'fecha_nacimiento' => '1985-05-10', 'estado_civil_id' => 2],
            ['persona_id' => 2, 'primer_nombre' => 'Luis', 'primer_apellido' => 'Pérez', 'cedula' => '32000002', 'fecha_nacimiento' => date('Y-m-d', strtotime('-10 years')), 'estado_civil_id' => 1],
            ['persona_id' => 3, 'primer_nombre' => 'Andrés', 'primer_apellido' => 'Pérez', 'cedula' => '25000003', 'fecha_nacimiento' => date('Y-m-d', strtotime('-27 years')), 'estado_civil_id' => 1],
            ['persona_id' => 4, 'primer_nombre' => 'María', 'primer_apellido' => 'Gómez', 'cedula' => '16000004', 'fecha_nacimiento' => '1987-03-20', 'estado_civil_id' => 2],
            ['persona_id' => 5, 'primer_nombre' => 'Rosa', 'primer_apellido' => 'Pérez', 'cedula' => '8000005', 'fecha_nacimiento' => '1960-01-15', 'estado_civil_id' => 2],
            // Empleado #2 Soltero (persona 6) + Cónyuge (persona 7)
            ['persona_id' => 6, 'primer_nombre' => 'Pedro', 'primer_apellido' => 'Rojas', 'cedula' => '19000006', 'fecha_nacimiento' => '1992-07-01', 'estado_civil_id' => 1],
            ['persona_id' => 7, 'primer_nombre' => 'Ana', 'primer_apellido' => 'Díaz', 'cedula' => '20000007', 'fecha_nacimiento' => '1994-09-12', 'estado_civil_id' => 1],
        ]);
        $db->table('empleados')->insert([
            ['empleado_id' => 1, 'persona_id' => 1, 'estatus_id' => 4],
            ['empleado_id' => 2, 'persona_id' => 6, 'estatus_id' => 4],
        ]);
        $db->table('familiares')->insert([
            ['familia_id' => 1, 'empleado_id' => 1, 'persona_id' => 2, 'parentesco_id' => 3], // Hijo 10 años
            ['familia_id' => 2, 'empleado_id' => 1, 'persona_id' => 3, 'parentesco_id' => 3], // Hijo 27 años
            ['familia_id' => 3, 'empleado_id' => 1, 'persona_id' => 4, 'parentesco_id' => 6], // Cónyuge
            ['familia_id' => 4, 'empleado_id' => 1, 'persona_id' => 5, 'parentesco_id' => 1], // Madre
            ['familia_id' => 5, 'empleado_id' => 2, 'persona_id' => 7, 'parentesco_id' => 6], // Cónyuge de soltero
        ]);

        // Documentos vigentes precargados para Hijo #1 (partida + cedula) y Cónyuge #3 (acta + cedula)
        $db->table('documentos')->insert([
            ['persona_id' => 2, 'tipo_documento_id' => 3, 'nombre_original' => 'partida_luis.pdf', 'estatus_documento' => 'Vigente'],
            ['persona_id' => 2, 'tipo_documento_id' => 1, 'nombre_original' => 'cedula_luis.pdf', 'estatus_documento' => 'Vigente'],
            ['persona_id' => 4, 'tipo_documento_id' => 4, 'nombre_original' => 'acta_matrimonio.pdf', 'estatus_documento' => 'Vigente'],
            ['persona_id' => 4, 'tipo_documento_id' => 1, 'nombre_original' => 'cedula_maria.pdf', 'estatus_documento' => 'Vigente'],
            ['persona_id' => 5, 'tipo_documento_id' => 1, 'nombre_original' => 'cedula_rosa.pdf', 'estatus_documento' => 'Vigente'],
        ]);

        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'atlas_hcm_test_' . uniqid();
        mkdir($this->tempDir, 0777, true);
        $this->gestorDocumentos = new GestorDocumentos($db, $this->tempDir);
        $this->service = new HcmService();
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tempDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($it as $file) {
                $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
            }
            @rmdir($this->tempDir);
        }
        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function crearArchivoPdfTemporal(string $nombre = 'soporte_caracas.pdf'): array
    {
        $ruta = $this->tempDir . DIRECTORY_SEPARATOR . uniqid('pdf_') . '.pdf';
        file_put_contents($ruta, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n");
        return [
            'name' => $nombre,
            'type' => 'application/pdf',
            'tmp_name' => $ruta,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($ruta),
        ];
    }

    public function testLoteIncorporacionYBloqueoDeDuplicados(): void
    {
        $res = $this->service->registrarLoteIncorporacion(
            [
                'empleado_id' => 1,
                'incluir_titular' => '1',
                'familiares_ids' => [1, 3],
                'observaciones' => 'Lote inicial',
            ],
            1,
            $this->gestorDocumentos,
            null,
            [],
            false
        );

        self::assertSame(3, $res['total_registrados']);
        self::assertSame(3, $res['resumen']['pendientes_incorporacion']);
        self::assertCount(3, $this->service->obtenerHistorialEmpleado(1));

        // Intentar duplicar uno de los ya registrados debe bloquear
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No se puede duplicar el registro en HCM');
        $this->service->registrarLoteIncorporacion(
            [
                'empleado_id' => 1,
                'incluir_titular' => '0',
                'familiares_ids' => [1],
            ],
            1,
            $this->gestorDocumentos,
            null,
            [],
            false
        );
    }

    public function testBloqueaHijoMayorDe26Anos(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Supera el límite máximo de 26 años');

        $this->service->registrarLoteIncorporacion(
            [
                'empleado_id' => 1,
                'incluir_titular' => '0',
                'familiares_ids' => [2], // Hijo de 27 años
            ],
            1,
            $this->gestorDocumentos,
            null,
            [],
            false
        );
    }

    public function testBloqueaConyugeConTitularSoltero(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Casado/a o Estado de derecho');

        $this->service->registrarLoteIncorporacion(
            [
                'empleado_id' => 2, // Soltero
                'incluir_titular' => '0',
                'familiares_ids' => [5],
            ],
            1,
            $this->gestorDocumentos,
            null,
            [],
            false
        );
    }

    public function testMadreExigePartidaNacimientoDelEmpleadoTitular(): void
    {
        // Sin partida de nacimiento del empleado titular -> bloquea
        try {
            $this->service->registrarLoteIncorporacion(
                ['empleado_id' => 1, 'incluir_titular' => '0', 'familiares_ids' => [4]],
                1,
                $this->gestorDocumentos,
                null,
                [],
                false
            );
            self::fail('Debió exigir la Partida de Nacimiento del Empleado Titular.');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString('Partida de Nacimiento del Empleado Titular', $e->getMessage());
        }

        // Adjuntando la partida del titular en el mismo envío -> permite y la guarda en Expediente
        $res = $this->service->registrarLoteIncorporacion(
            ['empleado_id' => 1, 'incluir_titular' => '0', 'familiares_ids' => [4]],
            1,
            $this->gestorDocumentos,
            null,
            ['titular_1_doc_2' => $this->crearArchivoPdfTemporal('partida_titular.pdf')],
            false
        );

        self::assertSame(1, $res['total_registrados']);
        self::assertTrue(
            $this->capsule->getConnection()->table('documentos')
                ->where('persona_id', 1)
                ->where('tipo_documento_id', 2)
                ->where('estatus_documento', 'Vigente')
                ->exists()
        );
    }

    public function testFlujoCaracasExigeDocumentoYValidaBeneficiosYExclusion(): void
    {
        // 1. Registrar titular + cónyuge (lote)
        $lote = $this->service->registrarLoteIncorporacion(
            ['empleado_id' => 1, 'incluir_titular' => '1', 'familiares_ids' => [3]],
            1,
            $this->gestorDocumentos,
            null,
            [],
            false
        );

        $dthcmTitular = (int) $lote['registros'][0]['dthcm_id'];
        $dthcmConyuge = (int) $lote['registros'][1]['dthcm_id'];

        // 2. Beneficios bloqueado mientras está PENDIENTE_INCORPORACION
        try {
            $this->service->validarPersonaIncorporadaParaBeneficio(1);
            self::fail('Debió bloquear beneficio a titular en PENDIENTE_INCORPORACION.');
        } catch (InvalidArgumentException $e) {
            self::assertSame('El empleado debe estar registrado en la poliza de seguro', $e->getMessage());
        }

        // 3. Intentar pasar a INCORPORADO sin documento Caracas -> bloquea
        try {
            $this->service->cambiarEstatusCaracas($dthcmTitular, DetalleHcmModel::ESTATUS_INCORPORADO, 1, $this->gestorDocumentos, null, null, false, false);
            self::fail('Debió bloquear cambio a INCORPORADO sin documento de Caracas.');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString('obligatorio adjuntar', $e->getMessage());
        }

        // 4. Confirmar lote completo con documento de Caracas -> ambos pasan a INCORPORADO
        $confirmacion = $this->service->cambiarEstatusCaracas(
            $dthcmTitular,
            DetalleHcmModel::ESTATUS_INCORPORADO,
            1,
            $this->gestorDocumentos,
            $this->crearArchivoPdfTemporal('caracas_aprobado.pdf'),
            'Oficio CCS-2026-01',
            true,
            false
        );
        self::assertSame(2, $confirmacion['actualizados']);
        self::assertSame(2, $confirmacion['resumen']['incorporados']);

        // 5. Ahora Beneficios PERMITE tanto al titular (persona 1) como al cónyuge (persona 4)
        $this->service->validarPersonaIncorporadaParaBeneficio(1);
        $this->service->validarPersonaIncorporadaParaBeneficio(4);

        // 6. Exclusión por Divorcio sin Acta de Divorcio -> bloquea
        try {
            $this->service->solicitarExclusion($dthcmConyuge, 'DIVORCIO', 'Sentencia firme', 1, $this->gestorDocumentos, null, null, false);
            self::fail('Debió exigir Acta de Divorcio.');
        } catch (InvalidArgumentException $e) {
            self::assertStringContainsString('Acta de Divorcio', $e->getMessage());
        }

        // 7. Exclusión por Divorcio con Acta + Exposición -> PENDIENTE_EXCLUSION
        $exc = $this->service->solicitarExclusion(
            $dthcmConyuge,
            'DIVORCIO',
            'Sentencia de divorcio ejecutoriada.',
            1,
            $this->gestorDocumentos,
            $this->crearArchivoPdfTemporal('acta_divorcio.pdf'),
            null,
            false
        );
        self::assertSame(DetalleHcmModel::ESTATUS_PENDIENTE_EXCLUSION, $exc['estatus_nuevo']);

        // 8. Confirmar exclusión con documento Caracas -> EXCLUIDO
        $excFinal = $this->service->cambiarEstatusCaracas(
            $dthcmConyuge,
            DetalleHcmModel::ESTATUS_EXCLUIDO,
            1,
            $this->gestorDocumentos,
            $this->crearArchivoPdfTemporal('caracas_exclusion.pdf'),
            'Notificación CCS-EXC-01',
            false,
            false
        );
        self::assertSame(DetalleHcmModel::ESTATUS_EXCLUIDO, $excFinal['estatus_nuevo']);

        // 9. Beneficios ahora BLOQUEA al cónyuge excluido (persona 4), pero sigue permitiendo al titular (persona 1)
        $this->service->validarPersonaIncorporadaParaBeneficio(1);
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('El familiar debe estar registrado en la poliza de seguro del empleado');
        $this->service->validarPersonaIncorporadaParaBeneficio(4);
    }
}

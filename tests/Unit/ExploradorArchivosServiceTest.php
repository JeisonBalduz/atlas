<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Catalogos\TipoDocumentosModel;
use App\Model\Personas\DocumentosModel;
use App\Services\ExploradorArchivosService;
use App\Services\GestorDocumentos;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ExploradorArchivosServiceTest extends TestCase
{
    private Capsule $capsule;
    private ExploradorArchivosService $servicio;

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

        $schema->create('personas', static function (Blueprint $table): void {
            $table->increments('persona_id');
            $table->string('primer_nombre');
            $table->string('segundo_nombre')->default('');
            $table->string('primer_apellido');
            $table->string('segundo_apellido')->default('');
            $table->integer('cedula');
            $table->string('nacionalidad')->default('V');
        });

        $schema->create('cargo', static function (Blueprint $table): void {
            $table->increments('cargo_id');
            $table->string('cargo');
        });

        $schema->create('departamentos', static function (Blueprint $table): void {
            $table->increments('departamento_id');
            $table->string('departamento');
        });

        $schema->create('dependencias', static function (Blueprint $table): void {
            $table->increments('dependencia_id');
            $table->string('dependencia');
        });

        $schema->create('estatus', static function (Blueprint $table): void {
            $table->increments('estatus_id');
            $table->string('estatus');
        });

        $schema->create('empleados', static function (Blueprint $table): void {
            $table->increments('empleado_id');
            $table->integer('persona_id');
            $table->integer('dependencia_id')->default(1);
            $table->integer('departamento_id')->default(1);
            $table->integer('estatus_id')->default(1);
            $table->integer('cargo_id')->default(1);
            $table->string('codigo_empleado')->nullable();
            $table->integer('estatus_actual')->default(1);
        });

        $schema->create('tipo_parentesco', static function (Blueprint $table): void {
            $table->increments('parentesco_id');
            $table->string('parentesco');
        });

        $schema->create('familiares', static function (Blueprint $table): void {
            $table->increments('familia_id');
            $table->integer('empleado_id');
            $table->integer('persona_id');
            $table->integer('parentesco_id')->default(1);
        });

        $schema->create('tipo_documentos', static function (Blueprint $table): void {
            $table->increments('tpdocumentos_id');
            $table->string('tipo_documentos');
        });

        $schema->create('usuarios', static function (Blueprint $table): void {
            $table->increments('usuario_id');
            $table->integer('empleado_id')->nullable();
            $table->string('nombre_usuario');
        });

        $schema->create('carpetas_archivo', static function (Blueprint $table): void {
            $table->increments('carpeta_id');
            $table->string('nombre');
            $table->string('ambito')->default('general');
            $table->integer('empleado_id')->nullable();
            $table->integer('carpeta_padre_id')->nullable();
            $table->string('color')->default('marca');
            $table->integer('creado_por_usuario_id')->nullable();
            $table->integer('actualizado_por_usuario_id')->nullable();
            $table->dateTime('fecha_creacion')->nullable();
            $table->dateTime('fecha_actualizacion')->nullable();
        });

        $schema->create('carpeta_empleado', static function (Blueprint $table): void {
            $table->increments('carpeta_empleado_id');
            $table->integer('carpeta_id');
            $table->integer('empleado_id')->unique();
            $table->integer('orden')->default(0);
            $table->integer('asignado_por_usuario_id')->nullable();
            $table->dateTime('fecha_asignacion')->nullable();
        });

        $schema->create('documentos', static function (Blueprint $table): void {
            $table->increments('documentos_id');
            $table->integer('tipo_documento_id');
            $table->integer('persona_id');
            $table->string('codigo')->nullable();
            $table->string('ruta');
            $table->string('estatus_documento')->default('Vigente');
            $table->string('nombre_original');
            $table->integer('tamano');
            $table->string('formato');
            $table->dateTime('fecha_subida')->nullable();
            $table->integer('carpeta_id')->nullable();
            $table->integer('subido_por_usuario_id')->nullable();
            $table->integer('actualizado_por_usuario_id')->nullable();
            $table->dateTime('fecha_actualizacion')->nullable();
        });

        $db = $this->capsule->getConnection();
        $db->table('cargo')->insert(['cargo_id' => 1, 'cargo' => 'Analista']);
        $db->table('departamentos')->insert(['departamento_id' => 1, 'departamento' => 'Talento Humano']);
        $db->table('dependencias')->insert(['dependencia_id' => 1, 'dependencia' => 'Sede Aragua']);
        $db->table('estatus')->insert(['estatus_id' => 1, 'estatus' => 'Activo']);
        $db->table('tipo_parentesco')->insert(['parentesco_id' => 1, 'parentesco' => 'Hijo']);
        $db->table('tipo_documentos')->insert([
            ['tpdocumentos_id' => 1, 'tipo_documentos' => 'Cédula de Identidad'],
            ['tpdocumentos_id' => 2, 'tipo_documentos' => 'RIF'],
            ['tpdocumentos_id' => 3, 'tipo_documentos' => 'Partida de Nacimiento'],
        ]);

        $db->table('personas')->insert([
            ['persona_id' => 1, 'primer_nombre' => 'Ana', 'primer_apellido' => 'Gómez', 'cedula' => 20111222, 'nacionalidad' => 'V'],
            ['persona_id' => 2, 'primer_nombre' => 'Luis', 'primer_apellido' => 'Pérez', 'cedula' => 25333444, 'nacionalidad' => 'V'],
            ['persona_id' => 3, 'primer_nombre' => 'Sofía', 'primer_apellido' => 'Gómez', 'cedula' => 32000111, 'nacionalidad' => 'V'],
        ]);
        $db->table('empleados')->insert([
            ['empleado_id' => 1, 'persona_id' => 1, 'codigo_empleado' => 'EMP-01', 'estatus_actual' => 1],
            ['empleado_id' => 2, 'persona_id' => 2, 'codigo_empleado' => 'EMP-02', 'estatus_actual' => 1],
        ]);
        $db->table('familiares')->insert([
            ['familia_id' => 1, 'empleado_id' => 1, 'persona_id' => 3, 'parentesco_id' => 1],
        ]);
        $db->table('usuarios')->insert([
            ['usuario_id' => 1, 'empleado_id' => 1, 'nombre_usuario' => 'agomez'],
        ]);

        $db->table('documentos')->insert([
            [
                'tipo_documento_id' => 1,
                'persona_id' => 1,
                'ruta' => 'V20111222-E1/personales/cedula/cedula.pdf',
                'nombre_original' => 'cedula_ana.pdf',
                'tamano' => 102400,
                'formato' => 'pdf',
                'subido_por_usuario_id' => 1,
            ],
            [
                'tipo_documento_id' => 2,
                'persona_id' => 1,
                'ruta' => 'V20111222-E1/personales/rif/rif.pdf',
                'nombre_original' => 'rif_ana.pdf',
                'tamano' => 51200,
                'formato' => 'pdf',
                'subido_por_usuario_id' => 1,
            ],
            [
                'tipo_documento_id' => 3,
                'persona_id' => 3,
                'ruta' => 'V20111222-E1/familiares/sofia-P3/partida/partida.pdf',
                'nombre_original' => 'partida_sofia.pdf',
                'tamano' => 204800,
                'formato' => 'pdf',
                'subido_por_usuario_id' => 1,
            ],
            [
                'tipo_documento_id' => 1,
                'persona_id' => 2,
                'ruta' => 'V25333444-E2/personales/cedula/cedula_luis.pdf',
                'nombre_original' => 'cedula_luis.pdf',
                'tamano' => 80000,
                'formato' => 'pdf',
                'subido_por_usuario_id' => 1,
            ],
        ]);

        $gestor = new GestorDocumentos($db, sys_get_temp_dir(), 5242880);
        $this->servicio = new ExploradorArchivosService($gestor, '');
    }

    public function testArbolEmpleadoDesempaquetaDocumentosPersonalesYSumaPeso(): void
    {
        $exp = $this->servicio->expedienteDriveEmpleado(1);
        $etiquetas = array_map(static fn (array $n): string => (string) $n['etiqueta'], $exp['arbol']);

        $this->assertNotContains('Documentos personales', $etiquetas);
        $this->assertContains('Cédula de Identidad', $etiquetas);
        $this->assertContains('RIF', $etiquetas);
        $this->assertContains('Familiares', $etiquetas);
        $this->assertSame(358400, $exp['resumen']['peso_total_bytes']);
        $this->assertSame(3, $exp['resumen']['total_archivos']);
    }

    public function testVistaGeneralCalculaPesoYAgrupaEstiloAndroid(): void
    {
        $res = $this->servicio->agruparEmpleados([1, 2], null, 'Gerencia Regional', null, 1);
        $grupoId = (int) $res['carpeta_id'];
        $this->assertGreaterThan(0, $grupoId);

        $vistaRaiz = $this->servicio->vistaGeneral();
        $this->assertCount(1, $vistaRaiz['grupos']);
        $this->assertCount(0, $vistaRaiz['trabajadores']);
        $this->assertSame(438400, $vistaRaiz['grupos'][0]['peso_total_bytes']);
        $this->assertCount(2, $vistaRaiz['grupos'][0]['previews']);

        $vistaDentro = $this->servicio->vistaGeneral(null, $grupoId);
        $this->assertCount(2, $vistaDentro['trabajadores']);
        $this->assertSame('Gerencia Regional', $vistaDentro['breadcrumbs'][0]['nombre']);

        // Desagrupar empleado 2 hacia la raíz
        $this->servicio->agruparEmpleados([2], null, null, null, 1);
        $vistaTrasSacar = $this->servicio->vistaGeneral();
        $this->assertCount(1, $vistaTrasSacar['trabajadores']);
        $this->assertSame(2, $vistaTrasSacar['trabajadores'][0]['empleado_id']);
    }

    public function testCarpetasPersonalizadasSubcarpetasMoverArchivoYEliminarSinPerderDocumentos(): void
    {
        $padre = $this->servicio->crearCarpeta('Verificados 2026', 'empleado', 1, null, 1);
        $hija = $this->servicio->crearCarpeta('Fiscales', 'empleado', 1, (int) $padre['carpeta_id'], 1);

        // Prevenir ciclo al mover padre dentro de su propia subcarpeta
        $this->expectException(InvalidArgumentException::class);
        try {
            $this->servicio->actualizarCarpeta((int) $padre['carpeta_id'], null, true, (int) $hija['carpeta_id'], 1);
        } finally {
            // Mover documento #2 (RIF) a subcarpeta 'Fiscales'
            $this->servicio->moverDocumento(2, (int) $hija['carpeta_id'], 1);
            $doc = DocumentosModel::query()->find(2);
            $this->assertSame((int) $hija['carpeta_id'], (int) $doc?->carpeta_id);

            // Eliminar subcarpeta: el archivo NO se borra, sube a la carpeta padre
            $this->servicio->eliminarCarpeta((int) $hija['carpeta_id'], 1);
            $docTrasBorrar = DocumentosModel::query()->find(2);
            $this->assertNotNull($docTrasBorrar);
            $this->assertSame((int) $padre['carpeta_id'], (int) $docTrasBorrar?->carpeta_id);
        }
    }

    public function testGenerarZipExpedienteCreaPaqueteValidoConResumen(): void
    {
        if (!class_exists(\ZipArchive::class)) {
            $this->markTestSkipped('Extensión ZipArchive no disponible.');
        }

        $paquete = $this->servicio->generarZipExpediente(1);
        $this->assertFileExists($paquete['ruta_temporal']);
        $this->assertStringEndsWith('.zip', $paquete['nombre_descarga']);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($paquete['ruta_temporal']) === true);
        $resumen = $zip->getFromName('RESUMEN_EXPEDIENTE.txt');
        $zip->close();
        @unlink($paquete['ruta_temporal']);

        $this->assertIsString($resumen);
        $this->assertStringContainsString('Ana Gómez', $resumen);
        $this->assertStringContainsString('20111222', $resumen);
    }
}

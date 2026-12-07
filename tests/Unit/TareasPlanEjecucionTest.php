<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\RegistroAusenciaController;
use App\Http\LimpiarInputs;
use App\Model\Personas\DocumentosModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\PersonasModel;
use App\Services\AusenciasRepososService;
use App\Utils\Config;
use flight\Engine;
use InvalidArgumentException;
use App\Model\Seguridad\PermisosModel;
use App\Model\Seguridad\RolModel;
use App\Model\Seguridad\RolPermisoModel;
use App\Model\Seguridad\UsuarioPermisosModel;
use App\Services\BeneficiosService;
use App\Services\CatalogosService;
use App\Services\ExploradorArchivosService;
use App\Services\FamiliaresService;
use App\Services\GestorDocumentos;
use App\Services\TablasMaestrasService;
use App\Services\UsuariosService;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class TareasPlanEjecucionTest extends TestCase
{
    private Capsule $capsule;
    private string $tempDir;
    private string $raizDocs;
    private GestorDocumentos $gestor;
    private CatalogosService $catalogos;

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

        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'atlas_plan_test_' . bin2hex(random_bytes(5));
        $this->raizDocs = $this->tempDir . DIRECTORY_SEPARATOR . 'DocumentosInces';
        mkdir($this->tempDir, 0775, true);

        $this->gestor = new GestorDocumentos(
            $this->capsule->getConnection(),
            $this->raizDocs,
            5242880
        );
        $this->catalogos = new CatalogosService();
    }

    protected function tearDown(): void
    {
        $this->eliminarDirectorio($this->tempDir);
        parent::tearDown();
    }

    public function testUsuariosServiceCreaUsuarioConPermisosPersonalizadosYListaRoles(): void
    {
        $servicio = new UsuariosService();

        $roles = $servicio->listarRolesConDetalle();
        self::assertCount(1, $roles);
        self::assertSame([1, 2, 3], $roles[0]['permiso_ids']);

        $creado = $servicio->crearUsuario(
            empleadoId: 1,
            rolId: 1,
            nombreUsuario: 'operador.test',
            clavePlana: 'secreto123',
            pin: null,
            permisoIds: [1, 3, 999]
        );

        $permisosGuardados = UsuarioPermisosModel::query()
            ->where('usuario_id', (int) $creado->usuario_id)
            ->orderBy('permiso_id')
            ->pluck('permiso_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        self::assertSame([1, 3], $permisosGuardados);
    }

    public function testFamiliarHijoConNivelEducativoOpcionalSinArchivoNoBloqueaRegistro(): void
    {
        $servicio = new FamiliaresService($this->catalogos, $this->gestor);

        $input = LimpiarInputs::desdeArray([
            'empleado_id' => '1',
            'parentesco_id' => '3',
            'nacionalidad' => 'V',
            'cedula' => '',
            'primer_nombre' => 'Mateo',
            'segundo_nombre' => 'Andres',
            'primer_apellido' => 'Rojas',
            'segundo_apellido' => 'Diaz',
            'fecha_nacimiento' => date('Y-m-d', strtotime('-7 years')),
            'genero' => 'Masculino',
            'tomo' => '10',
            'folio' => '25',
            'nivel_educativo' => 'Secundaria',
        ]);

        $resultado = $servicio->registrar($input, [], false);

        self::assertGreaterThan(0, (int) $resultado['familia_id']);
        self::assertSame([], $resultado['documentos_ids']);
        self::assertSame(0, DocumentosModel::query()->count());
    }

    public function testFamiliarHijoSinNivelEducativoEsRechazado(): void
    {
        $servicio = new FamiliaresService($this->catalogos, $this->gestor);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionCode(422);

        $servicio->registrar(LimpiarInputs::desdeArray([
            'empleado_id' => '1',
            'parentesco_id' => '3',
            'nacionalidad' => 'V',
            'cedula' => '',
            'primer_nombre' => 'Tomas',
            'segundo_nombre' => 'Enrique',
            'primer_apellido' => 'Rojas',
            'segundo_apellido' => 'Diaz',
            'fecha_nacimiento' => date('Y-m-d', strtotime('-7 years')),
            'genero' => 'Masculino',
            'tomo' => '10',
            'folio' => '29',
        ]), [], false);
    }

    public function testFamiliarHijoConNivelEducativoNingunoIgnoraDocumentoEscolar(): void
    {
        $servicio = new FamiliaresService($this->catalogos, $this->gestor);
        $pdfTmp = $this->crearArchivoPdfTemporal('ninguno.pdf');

        $input = LimpiarInputs::desdeArray([
            'empleado_id' => '1',
            'parentesco_id' => '3',
            'nacionalidad' => 'V',
            'cedula' => '',
            'primer_nombre' => 'Lucas',
            'segundo_nombre' => 'Jose',
            'primer_apellido' => 'Rojas',
            'segundo_apellido' => 'Diaz',
            'fecha_nacimiento' => date('Y-m-d', strtotime('-6 years')),
            'genero' => 'Masculino',
            'tomo' => '11',
            'folio' => '35',
            'nivel_educativo' => 'Ninguno',
        ]);

        $archivos = [
            'documentos' => [
                'name' => [6 => 'constancia.pdf'],
                'type' => [6 => 'application/pdf'],
                'tmp_name' => [6 => $pdfTmp],
                'error' => [6 => UPLOAD_ERR_OK],
                'size' => [6 => filesize($pdfTmp) ?: 100],
            ],
        ];

        $resultado = $servicio->registrar($input, $archivos, false);

        self::assertGreaterThan(0, (int) $resultado['familia_id']);
        self::assertSame([], $resultado['documentos_ids']);
        self::assertSame(0, DocumentosModel::query()->count());
    }

    public function testFamiliarHijaConNivelUniversidadGuardaDocumentoYSeReflejaEnExpediente(): void
    {
        $servicio = new FamiliaresService($this->catalogos, $this->gestor);
        $pdfTmp = $this->crearArchivoPdfTemporal('constancia.pdf');

        $input = LimpiarInputs::desdeArray([
            'empleado_id' => '1',
            'parentesco_id' => '4',
            'nacionalidad' => 'V',
            'cedula' => '29123456',
            'primer_nombre' => 'Valeria',
            'segundo_nombre' => 'Sofia',
            'primer_apellido' => 'Rojas',
            'segundo_apellido' => 'Diaz',
            'fecha_nacimiento' => date('Y-m-d', strtotime('-19 years')),
            'genero' => 'Femenino',
            'tomo' => '14',
            'folio' => '88',
            'nivel_educativo' => 'Universidad',
        ]);

        $archivos = [
            'documentos' => [
                'name' => [6 => 'constancia.pdf'],
                'type' => [6 => 'application/pdf'],
                'tmp_name' => [6 => $pdfTmp],
                'error' => [6 => UPLOAD_ERR_OK],
                'size' => [6 => filesize($pdfTmp) ?: 100],
            ],
        ];

        $resultado = $servicio->registrar($input, $archivos, false);

        self::assertCount(1, $resultado['documentos_ids']);
        $doc = DocumentosModel::query()->find((int) $resultado['documentos_ids'][0]);
        self::assertInstanceOf(DocumentosModel::class, $doc);
        self::assertSame(6, (int) $doc->tipo_documento_id);
        self::assertSame('Vigente', (string) $doc->estatus_documento);
        self::assertSame('Universidad_constancia.pdf', (string) $doc->nombre_original);

        $explorador = new ExploradorArchivosService($this->gestor);
        $arbol = $explorador->arbolEmpleado(1);
        $rutasNombres = $this->aplanarNombresArbol($arbol);

        self::assertContains('Familiares', $rutasNombres);
        self::assertContains('Valeria Sofia Rojas Diaz (Hija)', $rutasNombres);
        self::assertContains('Constancia de Estudio', $rutasNombres);
        self::assertContains('Universidad_constancia.pdf', $rutasNombres);
    }

    public function testTablasMaestrasTipoBeneficiosSoportaEstatusActivoYFiltraSelectores(): void
    {
        $maestras = new TablasMaestrasService();

        $listado = $maestras->listar('tipo_beneficios', LimpiarInputs::desdeArray([]));
        self::assertCount(7, $listado);

        $desactivado = $maestras->eliminarODesactivar('tipo_beneficios', 2);
        self::assertTrue($desactivado['desactivado']);
        self::assertSame(0, (int) $desactivado['data']['estatus']);

        $catalogos = new CatalogosService();
        $soloActivos = $catalogos->tiposBeneficio();
        self::assertArrayHasKey(1, $soloActivos);
        self::assertArrayNotHasKey(2, $soloActivos);
        self::assertArrayNotHasKey(30, $soloActivos);

        $metaActivos = $catalogos->tiposBeneficioConDestinatario();
        $metaIds = array_column($metaActivos, 'tpbeneficio_id');
        self::assertContains(1, $metaIds);
        self::assertNotContains(2, $metaIds);
        self::assertNotContains(30, $metaIds);

        $soloInactivos = $maestras->listar('tipo_beneficios', LimpiarInputs::desdeArray(['activo' => '0']));
        $inactivosIds = array_column($soloInactivos, 'tpbeneficio_id');
        self::assertContains(2, $inactivosIds);
        self::assertContains(30, $inactivosIds);

        $reactivado = $maestras->activar('tipo_beneficios', 2);
        self::assertSame(1, (int) $reactivado['estatus']);

        $creadoInactivo = $maestras->crear('tipo_beneficios', LimpiarInputs::desdeArray([
            'tipo_beneficio' => 'Beneficio Prueba',
            'destinatario' => 'empleado',
            'estatus' => false,
        ]));
        self::assertSame(0, (int) $creadoInactivo['estatus']);
    }

    public function testConcordanciaGeneroParentescoYHermana(): void
    {
        $servicio = new FamiliaresService($this->catalogos, $this->gestor);

        $recaudosHermana = $this->catalogos->recaudosParaFamiliar(7);
        self::assertNotEmpty($recaudosHermana);
        self::assertSame([1, 14, 10], array_column($recaudosHermana, 'tipo_documento_id'));

        // Hermana con género Masculino debe rechazarse (422)
        try {
            $servicio->registrar(LimpiarInputs::desdeArray([
                'empleado_id' => '1',
                'parentesco_id' => '7',
                'nacionalidad' => 'V',
                'cedula' => '25000111',
                'primer_nombre' => 'Ana',
                'segundo_nombre' => 'Maria',
                'primer_apellido' => 'Rojas',
                'segundo_apellido' => 'Diaz',
                'fecha_nacimiento' => '1992-05-10',
                'genero' => 'Masculino',
            ]), [], false);
            self::fail('Debió rechazar Hermana con género Masculino.');
        } catch (InvalidArgumentException $e) {
            self::assertSame(422, $e->getCode());
        }

        // Hermana con género Femenino debe registrarse correctamente
        $resHermana = $servicio->registrar(LimpiarInputs::desdeArray([
            'empleado_id' => '1',
            'parentesco_id' => '7',
            'nacionalidad' => 'V',
            'cedula' => '25000111',
            'primer_nombre' => 'Ana',
            'segundo_nombre' => 'Maria',
            'primer_apellido' => 'Rojas',
            'segundo_apellido' => 'Diaz',
            'fecha_nacimiento' => '1992-05-10',
            'genero' => 'Femenino',
        ]), [], false);
        self::assertGreaterThan(0, (int) $resHermana['familia_id']);

        // Hermano con género Femenino debe rechazarse (422)
        try {
            $servicio->registrar(LimpiarInputs::desdeArray([
                'empleado_id' => '1',
                'parentesco_id' => '5',
                'nacionalidad' => 'V',
                'cedula' => '25000222',
                'primer_nombre' => 'Luis',
                'segundo_nombre' => 'Miguel',
                'primer_apellido' => 'Rojas',
                'segundo_apellido' => 'Diaz',
                'fecha_nacimiento' => '1994-06-12',
                'genero' => 'Femenino',
            ]), [], false);
            self::fail('Debió rechazar Hermano con género Femenino.');
        } catch (InvalidArgumentException $e) {
            self::assertSame(422, $e->getCode());
        }

        // Trabajador hombre (empleado 1, Masculino) -> Cónyuge Masculino rechazado, Femenino aceptado
        try {
            $servicio->registrar(LimpiarInputs::desdeArray([
                'empleado_id' => '1',
                'parentesco_id' => '6',
                'nacionalidad' => 'V',
                'cedula' => '21000333',
                'primer_nombre' => 'Pedro',
                'segundo_nombre' => 'Jose',
                'primer_apellido' => 'Perez',
                'segundo_apellido' => 'Gomez',
                'fecha_nacimiento' => '1988-02-14',
                'genero' => 'Masculino',
            ]), [], false);
            self::fail('Debió rechazar Cónyuge Masculino para trabajador Masculino.');
        } catch (InvalidArgumentException $e) {
            self::assertSame(422, $e->getCode());
        }

        $resConyugeMujer = $servicio->registrar(LimpiarInputs::desdeArray([
            'empleado_id' => '1',
            'parentesco_id' => '6',
            'nacionalidad' => 'V',
            'cedula' => '21000334',
            'primer_nombre' => 'Laura',
            'segundo_nombre' => 'Isabel',
            'primer_apellido' => 'Mendez',
            'segundo_apellido' => 'Gomez',
            'fecha_nacimiento' => '1988-02-14',
            'genero' => 'Femenino',
        ]), [], false);
        self::assertGreaterThan(0, (int) $resConyugeMujer['familia_id']);

        // Trabajadora mujer (empleado 2, Femenino) -> Cónyuge Femenino rechazado, Masculino aceptado
        try {
            $servicio->registrar(LimpiarInputs::desdeArray([
                'empleado_id' => '2',
                'parentesco_id' => '6',
                'nacionalidad' => 'V',
                'cedula' => '21000444',
                'primer_nombre' => 'Sofia',
                'segundo_nombre' => 'Elena',
                'primer_apellido' => 'Lopez',
                'segundo_apellido' => 'Rivas',
                'fecha_nacimiento' => '1989-08-20',
                'genero' => 'Femenino',
            ]), [], false);
            self::fail('Debió rechazar Cónyuge Femenino para trabajadora Femenino.');
        } catch (InvalidArgumentException $e) {
            self::assertSame(422, $e->getCode());
        }

        $resConyugeHombre = $servicio->registrar(LimpiarInputs::desdeArray([
            'empleado_id' => '2',
            'parentesco_id' => '6',
            'nacionalidad' => 'V',
            'cedula' => '21000445',
            'primer_nombre' => 'Diego',
            'segundo_nombre' => 'Alejandro',
            'primer_apellido' => 'Silva',
            'segundo_apellido' => 'Rivas',
            'fecha_nacimiento' => '1987-11-03',
            'genero' => 'Masculino',
        ]), [], false);
        self::assertGreaterThan(0, (int) $resConyugeHombre['familia_id']);
    }

    public function testBeneficiosValidanEstatusActivoYRequisitosEnIndividualYCargaMasiva(): void
    {
        $beneficiosService = new BeneficiosService();

        // 1. Beneficio desactivado (estatus = 0, ej. #30) debe rechazarse en individual y carga masiva
        try {
            $beneficiosService->registrar(1, 30, '2026-12-01');
            self::fail('Debió rechazar un beneficio con estatus = 0.');
        } catch (InvalidArgumentException $e) {
            self::assertSame(422, $e->getCode());
        }

        // 2. Beneficio #4 (Permisos Remunerados) ya fue eliminado del catálogo de beneficios y debe rechazarse
        try {
            $beneficiosService->generarCargaMasiva(4, 'empleado');
            self::fail('Debió rechazar el beneficio eliminado #4.');
        } catch (InvalidArgumentException $e) {
            self::assertSame(422, $e->getCode());
        }

        // 3. Carga masiva de Suministro de Leche (#33) solo incluye al empleado en Almacén (persona 1) y excluye Administración (persona 2)
        $resLeche = $beneficiosService->generarCargaMasiva(33, 'empleado');
        self::assertSame(1, $resLeche['insertados']);
        self::assertSame(1, $resLeche['elegibles_encontrados']);

        // 4. Familiares de prueba para Preescolar (#25: 0-6), Plan Vacacional (#31: 3-15) y HCM (#21: <=27 o discapacidad)
        $this->capsule->table('personas')->insert([
            ['persona_id' => 10, 'primer_nombre' => 'Bebé', 'segundo_nombre' => 'Uno', 'primer_apellido' => 'Rojas', 'segundo_apellido' => 'Diaz', 'genero' => 'Masculino', 'cedula' => 900010001, 'nacionalidad' => 'V', 'fecha_nacimiento' => date('Y-m-d', strtotime('-4 years'))],
            ['persona_id' => 11, 'primer_nombre' => 'Joven', 'segundo_nombre' => 'Dos', 'primer_apellido' => 'Rojas', 'segundo_apellido' => 'Diaz', 'genero' => 'Femenino', 'cedula' => 30001111, 'nacionalidad' => 'V', 'fecha_nacimiento' => date('Y-m-d', strtotime('-14 years'))],
            ['persona_id' => 12, 'primer_nombre' => 'Adulto', 'segundo_nombre' => 'Tres', 'primer_apellido' => 'Rojas', 'segundo_apellido' => 'Diaz', 'genero' => 'Masculino', 'cedula' => 22001222, 'nacionalidad' => 'V', 'fecha_nacimiento' => date('Y-m-d', strtotime('-30 years'))],
            ['persona_id' => 13, 'primer_nombre' => 'Especial', 'segundo_nombre' => 'Cuatro', 'primer_apellido' => 'Rojas', 'segundo_apellido' => 'Diaz', 'genero' => 'Femenino', 'cedula' => 23001333, 'nacionalidad' => 'V', 'fecha_nacimiento' => date('Y-m-d', strtotime('-30 years'))],
        ]);
        $this->capsule->table('familiares')->insert([
            ['familia_id' => 10, 'empleado_id' => 1, 'persona_id' => 10, 'parentesco_id' => 3], // Hijo 4 años
            ['familia_id' => 11, 'empleado_id' => 1, 'persona_id' => 11, 'parentesco_id' => 4], // Hija 14 años
            ['familia_id' => 12, 'empleado_id' => 1, 'persona_id' => 12, 'parentesco_id' => 3], // Hijo 30 años sin discapacidad
            ['familia_id' => 13, 'empleado_id' => 1, 'persona_id' => 13, 'parentesco_id' => 4], // Hija 30 años con discapacidad
        ]);
        $this->capsule->table('detalle_discapacidad')->insert([
            ['persona_id' => 13, 'grado_discapacidad_id' => 1, 'numero_carnet' => 'CONAPDIS-30'],
        ]);

        // Preescolar (#25): solo Hijo 4 años (persona 10)
        $resPreescolar = $beneficiosService->generarCargaMasiva(25, 'familiar');
        self::assertSame(1, $resPreescolar['insertados']);

        // Plan Vacacional (#31): Hijo 4 años (10) + Hija 14 años (11)
        $resVacacional = $beneficiosService->generarCargaMasiva(31, 'familiar');
        self::assertSame(2, $resVacacional['insertados']);

        // HCM (#21): Hijo 4 (10), Hija 14 (11) y Hija 30 con discapacidad (13); excluye Hijo 30 sin discapacidad (12)
        $resHcm = $beneficiosService->generarCargaMasiva(21, 'familiar');
        self::assertSame(3, $resHcm['insertados']);

        // Asignación individual de Plan Vacacional (#31) para Hijo 30 años debe rechazarse (422)
        try {
            $beneficiosService->registrar(12, 31, '2026-08-01');
            self::fail('Debió rechazar Plan Vacacional para hijo de 30 años.');
        } catch (InvalidArgumentException $e) {
            self::assertSame(422, $e->getCode());
        }

        // Asignación individual de HCM (#21) para Hija 30 años con discapacidad sí debe permitirse
        $hcmDisc = $beneficiosService->registrar(13, 21, '2026-12-01');
        self::assertGreaterThan(0, (int) $hcmDisc->dtbeneficio_id);
    }

    public function testPrecargaBeneficiosRespetaFiltrosYValidacionesContractuales(): void
    {
        $catalogos = new CatalogosService();
        $beneficiosService = new BeneficiosService();

        $this->capsule->table('personas')->insert([
            ['persona_id' => 10, 'primer_nombre' => 'Sofia', 'segundo_nombre' => 'Ana', 'primer_apellido' => 'Rojas', 'segundo_apellido' => 'Diaz', 'genero' => 'Femenino', 'cedula' => 900010010, 'nacionalidad' => 'V', 'fecha_nacimiento' => date('Y-m-d', strtotime('-4 years'))],
            ['persona_id' => 12, 'primer_nombre' => 'Marcos', 'segundo_nombre' => 'Luis', 'primer_apellido' => 'Rojas', 'segundo_apellido' => 'Diaz', 'genero' => 'Masculino', 'cedula' => 22001222, 'nacionalidad' => 'V', 'fecha_nacimiento' => date('Y-m-d', strtotime('-30 years'))],
            ['persona_id' => 99, 'primer_nombre' => 'Externo', 'segundo_nombre' => 'SinRol', 'primer_apellido' => 'Rojas', 'segundo_apellido' => 'Nulo', 'genero' => 'Masculino', 'cedula' => 99999999, 'nacionalidad' => 'V', 'fecha_nacimiento' => '1990-01-01'],
        ]);
        $this->capsule->table('familiares')->insert([
            ['familia_id' => 10, 'empleado_id' => 1, 'persona_id' => 10, 'parentesco_id' => 4], // Hija 4 años
            ['familia_id' => 12, 'empleado_id' => 1, 'persona_id' => 12, 'parentesco_id' => 3], // Hijo 30 años
        ]);

        // 1. Filtro /api/select/personas distingue empleados vs familiares y excluye personas sin rol
        $soloEmpleados = $catalogos->buscarPersonasParaSelect('Rojas', 20, false, 'empleado');
        self::assertCount(1, $soloEmpleados);
        self::assertSame('1', $soloEmpleados[0]['value']);
        self::assertSame('empleado', $soloEmpleados[0]['tipo_persona']);

        $soloFamiliares = $catalogos->buscarPersonasParaSelect('Rojas', 20, false, 'familiar');
        $idsFamiliares = array_column($soloFamiliares, 'value');
        self::assertEqualsCanonicalizing(['10', '12'], $idsFamiliares);
        foreach ($soloFamiliares as $itemFam) {
            self::assertSame('familiar', $itemFam['tipo_persona']);
        }

        $todos = $catalogos->buscarPersonasParaSelect('Rojas', 20, false, null);
        $idsTodos = array_column($todos, 'value');
        self::assertNotContains('99', $idsTodos);

        // 2. Mismatch entre filtro/destinatario y beneficio debe rechazarse (422)
        try {
            $beneficiosService->agregarAPrecarga(1, 25, null, null, null, false, 'empleado');
            self::fail('Debió rechazar un beneficio exclusivo de familiar para un empleado.');
        } catch (InvalidArgumentException $e) {
            self::assertSame(422, $e->getCode());
        }

        // 3. Elegibilidad por edad en precarga: Hijo de 30 años rechazado para Plan Vacacional (#31: 3-15)
        try {
            $beneficiosService->agregarAPrecarga(12, 31, null, null, null, false, 'familiar');
            self::fail('Debió rechazar Plan Vacacional para hijo de 30 años.');
        } catch (InvalidArgumentException $e) {
            self::assertSame(422, $e->getCode());
        }

        // 4. Soporte documental obligatorio en precarga: Preescolar (#25) exige Constancia/Partida Vigente
        try {
            $beneficiosService->agregarAPrecarga(10, 25, null, null, null, false, 'familiar');
            self::fail('Debió exigir soporte documental vigente para Preescolar (#25) en precarga.');
        } catch (InvalidArgumentException $e) {
            self::assertSame(422, $e->getCode());
        }

        $this->capsule->table('documentos')->insert([
            'tipo_documento_id' => 6,
            'persona_id' => 10,
            'codigo' => 'DOC-PRE-10',
            'ruta' => 'DocumentosInces/EMP-001/familiares/10/06-constancia/constancia.pdf',
            'estatus_documento' => 'Vigente',
            'nombre_original' => 'constancia.pdf',
            'tamano' => 1024,
            'formato' => 'pdf',
            'fecha_subida' => date('Y-m-d H:i:s'),
        ]);

        $precargaPreescolar = $beneficiosService->agregarAPrecarga(10, 25, null, null, null, false, 'familiar');
        self::assertGreaterThan(0, (int) $precargaPreescolar->dtbeneficio_id);

        // 5. Periodicidad contractual en precarga: beneficio mensual (#33) ya otorgado este mes debe rechazarse
        $beneficiosService->registrar(1, 33, date('Y-m-d'));
        try {
            $beneficiosService->agregarAPrecarga(1, 33, null, null, null, false, 'empleado');
            self::fail('Debió rechazar Suministro de Leche (#33) en precarga si ya fue asignado en el mismo mes.');
        } catch (InvalidArgumentException $e) {
            self::assertSame(422, $e->getCode());
        }
    }

    public function testLimiteMensualPermisosConfigurableYAlerta(): void
    {
        $ausenciasService = new AusenciasRepososService();
        $tablasService = new TablasMaestrasService();
        $mesActual = date('Y-m');

        self::assertSame(4, $ausenciasService->obtenerLimitePermisosMensuales());

        // Registrar 4 permisos en el mes actual
        for ($i = 1; $i <= 4; $i++) {
            $dia = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $this->capsule->table('ausencia_justificada')->insert([
                'empleado_id' => 1,
                'fecha_inicio' => "{$mesActual}-{$dia}",
                'fecha_fin' => "{$mesActual}-{$dia}",
                'dias_ausencia' => 1,
                'tipo_ausencia' => 1,
            ]);
        }

        $estado = $ausenciasService->obtenerEstadoLimitePermisosMensuales(1, "{$mesActual}-10");
        self::assertSame(4, $estado['usados']);
        self::assertSame(4, $estado['limite']);
        self::assertSame(0, $estado['restantes']);
        self::assertTrue($estado['alcanzado']);
        self::assertSame('culmino sus permisos del mes', $estado['mensaje']);

        // 5to permiso en el mismo mes debe rechazarse en el controlador con HTTP 422 y mensaje exacto
        $captura = (object) ['codigo' => 0, 'json' => []];
        $app = $this->crearMockEngineAusencia([
            'empleado_id' => 1,
            'fecha_inicio' => "{$mesActual}-15",
            'fecha_fin' => "{$mesActual}-15",
            'dias_ausencia' => 1,
            'tipo_ausencia' => 1,
            'tppermiso_id' => 1,
            'motivo' => 'Trámite personal',
            'remunerable' => true,
        ], $captura);

        $controller = new RegistroAusenciaController(
            $app,
            new Config([]),
            $this->catalogos,
            $ausenciasService
        );
        $controller->store();
        self::assertSame(422, $captura->codigo, json_encode($captura->json) ?: '');
        self::assertSame('culmino sus permisos del mes', $captura->json['message'] ?? '');

        // Endpoint estadoPermisosEmpleado reporta alcanzado = true
        $capturaEstado = (object) ['codigo' => 0, 'json' => []];
        $appEstado = $this->crearMockEngineAusencia([], $capturaEstado, ['fecha' => "{$mesActual}-15"]);
        (new RegistroAusenciaController($appEstado, new Config([]), $this->catalogos, $ausenciasService))->estadoPermisosEmpleado('1');
        self::assertSame(200, $capturaEstado->codigo);
        self::assertTrue($capturaEstado->json['data']['alcanzado'] ?? false);

        // Aumentar límite a 5 desde Tablas Maestras (parametros_sistema)
        $tablasService->actualizar('parametros_sistema', 1, LimpiarInputs::desdeArray([
            'nombre' => 'Límite mensual de permisos por empleado',
            'clave' => 'limite_permisos_mensuales',
            'valor' => '5',
        ]));

        self::assertSame(5, $ausenciasService->obtenerLimitePermisosMensuales());
        $estadoAmpliado = $ausenciasService->obtenerEstadoLimitePermisosMensuales(1, "{$mesActual}-15");
        self::assertFalse($estadoAmpliado['alcanzado']);
        self::assertSame(1, $estadoAmpliado['restantes']);

        // Un mes diferente no está bloqueado
        $otroMes = date('Y-m', strtotime('+1 month'));
        $estadoOtroMes = $ausenciasService->obtenerEstadoLimitePermisosMensuales(1, "{$otroMes}-05");
        self::assertFalse($estadoOtroMes['alcanzado']);
        self::assertSame(0, $estadoOtroMes['usados']);

        // Valor inválido en parametros_sistema se rechaza con 422
        try {
            $tablasService->actualizar('parametros_sistema', 1, LimpiarInputs::desdeArray([
                'valor' => '0',
            ]));
            self::fail('Debió rechazar un límite mensual menor a 1.');
        } catch (InvalidArgumentException $e) {
            self::assertSame(422, $e->getCode());
        }

        // Verificar que listarVigentesPorTrabajador() devuelve TODAS las solicitudes del mismo empleado (y filtra correctamente)
        $this->capsule->table('ausencia_justificada')->insert([
            'empleado_id' => 1,
            'fecha_inicio' => "{$mesActual}-20",
            'fecha_fin' => "{$mesActual}-22",
            'dias_ausencia' => 3,
            'tipo_ausencia' => 2,
        ]);

        $todas = $ausenciasService->listarVigentesPorTrabajador(['tipo_ausencia' => 'todos']);
        self::assertCount(5, $todas);

        $soloPermisos = $ausenciasService->listarVigentesPorTrabajador(['tipo_ausencia' => 'Permiso']);
        self::assertCount(4, $soloPermisos);

        $soloReposos = $ausenciasService->listarVigentesPorTrabajador(['tipo_ausencia' => 'Reposo']);
        self::assertCount(1, $soloReposos);
    }

    /**
     * @param array<string, mixed> $postData
     * @param array<string, mixed> $queryData
     * @return Engine<object>
     */
    private function crearMockEngineAusencia(array $postData, object $captura, array $queryData = []): Engine
    {
        $_POST = $postData;
        $_GET = $queryData;
        $_FILES = [];

        $request = new class ($postData, $queryData) {
            /** @var object */
            public object $data;
            /** @var object */
            public object $files;
            /** @var \ArrayObject<string, mixed> */
            public \ArrayObject $query;

            /**
             * @param array<string, mixed> $postData
             * @param array<string, mixed> $queryData
             */
            public function __construct(array $postData, array $queryData)
            {
                $this->data = new class ($postData) {
                    /** @param array<string, mixed> $d */
                    public function __construct(private array $d) {}
                    /** @return array<string, mixed> */
                    public function getData(): array { return $this->d; }
                };
                $this->files = new class {
                    /** @return array<string, mixed> */
                    public function getData(): array { return []; }
                };
                $this->query = new \ArrayObject($queryData);
            }
        };

        $mock = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'json'])
            ->getMock();

        $mock->method('request')->willReturn($request);
        $mock->method('json')->willReturnCallback(static function (mixed $data, int $code = 200) use ($captura): void {
            $captura->codigo = $code;
            $captura->json = is_array($data) ? $data : [];
        });

        return $mock;
    }

    /**
     * @param list<array<string, mixed>> $nodos
     * @return list<string>
     */
    private function aplanarNombresArbol(array $nodos): array
    {
        $nombres = [];
        foreach ($nodos as $nodo) {
            if (isset($nodo['etiqueta']) && is_string($nodo['etiqueta'])) {
                $nombres[] = $nodo['etiqueta'];
            }
            if (isset($nodo['nombre']) && is_string($nodo['nombre'])) {
                $nombres[] = $nodo['nombre'];
            }
            if (!empty($nodo['hijos']) && is_array($nodo['hijos'])) {
                array_push($nombres, ...$this->aplanarNombresArbol($nodo['hijos']));
            }
        }

        return $nombres;
    }

    private function crearArchivoPdfTemporal(string $nombre): string
    {
        $ruta = $this->tempDir . DIRECTORY_SEPARATOR . $nombre;
        file_put_contents($ruta, "%PDF-1.4\n1 0 obj <<>> endobj\ntrailer <<>>\n%%EOF\n");
        return $ruta;
    }

    private function crearEsquema(): void
    {
        $schema = $this->capsule->schema();

        $schema->create('personas', static function (Blueprint $table): void {
            $table->increments('persona_id');
            $table->string('primer_nombre');
            $table->string('segundo_nombre')->default('');
            $table->string('primer_apellido');
            $table->string('segundo_apellido')->default('');
            $table->string('genero')->default('Masculino');
            $table->integer('cedula');
            $table->string('nacionalidad')->default('V');
            $table->date('fecha_nacimiento');
            $table->integer('estado_civil_id')->nullable();
        });

        $schema->create('cargo', static function (Blueprint $table): void {
            $table->increments('cargo_id');
            $table->string('cargo');
        });

        $schema->create('departamentos', static function (Blueprint $table): void {
            $table->increments('departamento_id');
            $table->string('departamento');
        });

        $schema->create('estatus', static function (Blueprint $table): void {
            $table->increments('estatus_id');
            $table->string('estatus');
        });

        $schema->create('nivel_academicos', static function (Blueprint $table): void {
            $table->increments('nivel_academico_id');
            $table->string('nivel_academico');
            $table->integer('jerarquia')->default(1);
        });

        $schema->create('estado_civil', static function (Blueprint $table): void {
            $table->increments('estado_civil_id');
            $table->string('estado_civil');
        });

        $schema->create('detalle_discapacidad', static function (Blueprint $table): void {
            $table->increments('dt_discapacidad_id');
            $table->integer('persona_id');
            $table->integer('grado_discapacidad_id')->nullable();
            $table->string('numero_carnet')->nullable();
        });

        $schema->create('empleados', static function (Blueprint $table): void {
            $table->increments('empleado_id');
            $table->integer('persona_id');
            $table->string('codigo_empleado')->nullable();
            $table->integer('estatus_actual')->default(1);
            $table->integer('estatus_id')->default(1);
            $table->integer('cargo_id')->default(1);
            $table->integer('departamento_id')->default(1);
            $table->integer('nivel_academico_id')->default(1);
            $table->string('correo')->nullable();
        });

        $schema->create('tipo_parentesco', static function (Blueprint $table): void {
            $table->increments('parentesco_id');
            $table->string('parentesco');
        });

        $schema->create('familiares', static function (Blueprint $table): void {
            $table->increments('familia_id');
            $table->integer('empleado_id');
            $table->integer('persona_id');
            $table->integer('parentesco_id');
            $table->integer('tomo')->default(0);
            $table->integer('folio')->default(0);
            $table->string('genero')->nullable();
        });

        $schema->create('tipo_documentos', static function (Blueprint $table): void {
            $table->increments('tpdocumentos_id');
            $table->string('tipo_documentos');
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
        });

        $schema->create('rol', static function (Blueprint $table): void {
            $table->increments('rol_id');
            $table->string('rol');
        });

        $schema->create('permisos', static function (Blueprint $table): void {
            $table->increments('permisos_id');
            $table->string('permiso');
            $table->string('descripcion')->nullable();
        });

        $schema->create('rol_permiso', static function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('rol_id');
            $table->integer('permiso_id');
        });

        $schema->create('usuarios', static function (Blueprint $table): void {
            $table->increments('usuario_id');
            $table->integer('rol_id');
            $table->integer('empleado_id');
            $table->string('nombre_usuario');
            $table->string('contrasena');
            $table->integer('pin')->nullable();
            $table->integer('estatus')->default(1);
            $table->integer('intentos')->default(0);
        });

        $schema->create('usuario_permisos', static function (Blueprint $table): void {
            $table->increments('id');
            $table->integer('usuario_id');
            $table->integer('permiso_id');
        });

        $schema->create('tipo_beneficios', static function (Blueprint $table): void {
            $table->increments('tpbeneficio_id');
            $table->string('tipo_beneficio');
            $table->string('destinatario')->default('ambos');
            $table->smallInteger('estatus')->default(1);
        });

        $schema->create('detalle_beneficio', static function (Blueprint $table): void {
            $table->increments('dtbeneficio_id');
            $table->integer('persona_id');
            $table->integer('beneficio_id');
            $table->date('fecha_solicitud');
            $table->date('fecha_aprobada')->nullable();
            $table->smallInteger('estatus')->default(2);
        });

        $schema->create('parametros_sistema', static function (Blueprint $table): void {
            $table->increments('parametro_id');
            $table->string('clave')->unique();
            $table->string('nombre');
            $table->string('valor');
            $table->string('descripcion')->nullable();
            $table->dateTime('actualizado_en')->nullable();
        });

        $schema->create('ausencia_justificada', static function (Blueprint $table): void {
            $table->increments('ausencia_id');
            $table->integer('empleado_id');
            $table->integer('familia_id')->nullable();
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->integer('dias_ausencia');
            $table->integer('tipo_ausencia');
        });

        $schema->create('tipo_permisos', static function (Blueprint $table): void {
            $table->increments('tppermiso_id');
            $table->string('permiso');
        });

        $schema->create('detalle_permiso', static function (Blueprint $table): void {
            $table->increments('dtpermiso_id');
            $table->integer('ausencia_id');
            $table->integer('tppermiso_id');
            $table->string('motivo');
            $table->boolean('remunerable')->default(true);
            $table->dateTime('fecha_solicitud')->nullable();
        });

        $schema->create('tipo_reposos', static function (Blueprint $table): void {
            $table->increments('tpreposo_id');
            $table->string('reposo');
        });

        $schema->create('tipo_institucion_emisora', static function (Blueprint $table): void {
            $table->increments('tpinstitucion_emisora_id');
            $table->string('institucion');
        });

        $schema->create('detalle_reposo', static function (Blueprint $table): void {
            $table->increments('dtreposo_id');
            $table->integer('ausencia_id');
            $table->integer('tpreposo_id');
            $table->string('descripcion')->nullable();
            $table->integer('tipo_institucion_emisora_id')->nullable();
            $table->dateTime('fecha_solicitud')->nullable();
            $table->string('doctor')->nullable();
        });

        $schema->create('historial_ausencias', static function (Blueprint $table): void {
            $table->increments('historial_id');
            $table->integer('ausencia_id');
            $table->string('tipo_evento');
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->integer('dias_ausencia')->nullable();
            $table->string('observacion')->nullable();
            $table->integer('documento_id')->nullable();
            $table->dateTime('fecha_registro')->nullable();
        });

        $schema->create('solicitud_vacaciones', static function (Blueprint $table): void {
            $table->increments('solicitud_vacaciones_id');
            $table->integer('dias_solicitado');
            $table->integer('dias_afectados')->default(0);
            $table->date('fecha_inicio');
            $table->date('fecha_final');
            $table->integer('estatus')->default(1);
            $table->integer('empleado_id');
            $table->boolean('gerencia')->default(false);
        });
    }

    private function poblarDatosBase(): void
    {
        PersonasModel::query()->create([
            'persona_id' => 1,
            'primer_nombre' => 'Carlos',
            'segundo_nombre' => 'Alberto',
            'primer_apellido' => 'Rojas',
            'segundo_apellido' => 'Perez',
            'genero' => 'Masculino',
            'cedula' => 12345678,
            'nacionalidad' => 'V',
            'fecha_nacimiento' => '1985-03-15',
            'estado_civil_id' => 1,
        ]);

        PersonasModel::query()->create([
            'persona_id' => 2,
            'primer_nombre' => 'Maria',
            'segundo_nombre' => 'Fernanda',
            'primer_apellido' => 'Gomez',
            'segundo_apellido' => 'Ruiz',
            'genero' => 'Femenino',
            'cedula' => 18765432,
            'nacionalidad' => 'V',
            'fecha_nacimiento' => '1988-07-22',
            'estado_civil_id' => 1,
        ]);

        $this->capsule->table('cargo')->insert([
            ['cargo_id' => 1, 'cargo' => 'Auxiliar I'],
            ['cargo_id' => 2, 'cargo' => 'Analista II'],
        ]);
        $this->capsule->table('departamentos')->insert([
            ['departamento_id' => 1, 'departamento' => 'Almacén'],
            ['departamento_id' => 2, 'departamento' => 'Administración'],
        ]);
        $this->capsule->table('estatus')->insert([
            ['estatus_id' => 1, 'estatus' => 'Empleado'],
        ]);
        $this->capsule->table('nivel_academicos')->insert([
            ['nivel_academico_id' => 1, 'nivel_academico' => 'Bachiller', 'jerarquia' => 2],
        ]);
        $this->capsule->table('estado_civil')->insert([
            ['estado_civil_id' => 1, 'estado_civil' => 'Soltero'],
        ]);

        EmpleadosModel::query()->create([
            'empleado_id' => 1,
            'persona_id' => 1,
            'codigo_empleado' => 'EMP-001',
            'estatus_actual' => 1,
            'estatus_id' => 1,
            'cargo_id' => 1,
            'departamento_id' => 1,
            'nivel_academico_id' => 1,
        ]);

        EmpleadosModel::query()->create([
            'empleado_id' => 2,
            'persona_id' => 2,
            'codigo_empleado' => 'EMP-002',
            'estatus_actual' => 1,
            'estatus_id' => 1,
            'cargo_id' => 2,
            'departamento_id' => 2,
            'nivel_academico_id' => 1,
        ]);

        $this->capsule->table('tipo_parentesco')->insert([
            ['parentesco_id' => 1, 'parentesco' => 'Madre'],
            ['parentesco_id' => 2, 'parentesco' => 'Padre'],
            ['parentesco_id' => 3, 'parentesco' => 'Hijo'],
            ['parentesco_id' => 4, 'parentesco' => 'Hija'],
            ['parentesco_id' => 5, 'parentesco' => 'Hermano'],
            ['parentesco_id' => 6, 'parentesco' => 'Cónyuge'],
            ['parentesco_id' => 7, 'parentesco' => 'Hermana'],
        ]);
        $this->capsule->table('tipo_documentos')->insert([
            ['tpdocumentos_id' => 1, 'tipo_documentos' => 'Cédula'],
            ['tpdocumentos_id' => 6, 'tipo_documentos' => 'Constancia de Estudio'],
            ['tpdocumentos_id' => 10, 'tipo_documentos' => 'Certificado CONAPDIS'],
            ['tpdocumentos_id' => 14, 'tipo_documentos' => 'Sentencia Judicial'],
        ]);

        RolModel::query()->create(['rol_id' => 1, 'rol' => 'Analista']);
        PermisosModel::query()->create(['permisos_id' => 1, 'permiso' => 'usuarios.ver', 'descripcion' => 'Ver usuarios']);
        PermisosModel::query()->create(['permisos_id' => 2, 'permiso' => 'usuarios.crear', 'descripcion' => 'Crear usuarios']);
        PermisosModel::query()->create(['permisos_id' => 3, 'permiso' => 'familiares.ver', 'descripcion' => 'Ver familiares']);
        RolPermisoModel::query()->create(['rol_id' => 1, 'permiso_id' => 1]);
        RolPermisoModel::query()->create(['rol_id' => 1, 'permiso_id' => 2]);
        RolPermisoModel::query()->create(['rol_id' => 1, 'permiso_id' => 3]);

        $this->capsule->table('tipo_beneficios')->insert([
            ['tpbeneficio_id' => 1, 'tipo_beneficio' => 'Uniformes', 'destinatario' => 'empleado', 'estatus' => 1],
            ['tpbeneficio_id' => 2, 'tipo_beneficio' => 'Viáticos', 'destinatario' => 'empleado', 'estatus' => 1],
            ['tpbeneficio_id' => 21, 'tipo_beneficio' => 'HCM y Funerarios', 'destinatario' => 'ambos', 'estatus' => 1],
            ['tpbeneficio_id' => 25, 'tipo_beneficio' => 'Preescolar INCES', 'destinatario' => 'familiar', 'estatus' => 1],
            ['tpbeneficio_id' => 30, 'tipo_beneficio' => 'Juguetes (Desactivado)', 'destinatario' => 'familiar', 'estatus' => 0],
            ['tpbeneficio_id' => 31, 'tipo_beneficio' => 'Plan Vacacional', 'destinatario' => 'familiar', 'estatus' => 1],
            ['tpbeneficio_id' => 33, 'tipo_beneficio' => 'Suministro de Leche', 'destinatario' => 'empleado', 'estatus' => 1],
        ]);

        $this->capsule->table('parametros_sistema')->insert([
            'parametro_id' => 1,
            'clave' => 'limite_permisos_mensuales',
            'nombre' => 'Límite mensual de permisos por empleado',
            'valor' => '4',
            'descripcion' => 'Tope mensual configurable de permisos.',
        ]);

        $this->capsule->table('tipo_permisos')->insert([
            'tppermiso_id' => 1,
            'permiso' => 'Personal',
        ]);
    }

    private function eliminarDirectorio(string $ruta): void
    {
        if (!is_dir($ruta)) {
            return;
        }
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($ruta, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($ruta);
    }
}

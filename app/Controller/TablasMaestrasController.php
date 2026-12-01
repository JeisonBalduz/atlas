<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Model\Asistencia\TipoInstitucionEmisoraModel;
use App\Model\Asistencia\TipoPermisosModel;
use App\Model\Asistencia\TipoRepososModel;
use App\Model\Beneficios\GradoDiscapacidadModel;
use App\Model\Beneficios\TipoBeneficiosModel;
use App\Model\Beneficios\TipoDiscapacidadModel;
use App\Model\Beneficios\TipoPatologiasModel;
use App\Model\Catalogos\CargoModel;
use App\Model\Catalogos\CarreraModel;
use App\Model\Catalogos\DepartamentosModel;
use App\Model\Catalogos\DependenciasModel;
use App\Model\Catalogos\EstadoCivilModel;
use App\Model\Catalogos\EstatusModel;
use App\Model\Catalogos\NivelAcademicosModel;
use App\Model\Catalogos\TipoDocumentosModel;
use App\Model\Catalogos\TipoParentescoModel;
use App\Model\Movimientos\TipoEgresosModel;
use App\Model\Movimientos\TipoMovimientosModel;
use App\Model\Movimientos\TipoSancionesModel;
use App\Model\Tramites\TipoTramiteModel;
use App\Model\Ubicacion\CiudadesModel;
use App\Model\Ubicacion\EstadosModel;
use App\Model\Ubicacion\MunicipiosModel;
use App\Model\Ubicacion\ParroquiasModel;
use App\Model\Vacaciones\DiasFeriadosModel;
use App\Services\CatalogosService;
use App\Utils\Config;
use flight\Engine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Controlador general para la vista y operaciones CRUD de las Tablas Maestras del sistema.
 * Administra los 25 catálogos institucionales (con soporte de activación lógica o eliminación según tabla).
 */
class TablasMaestrasController extends BaseController
{
    /** @var array<string, array{modelo: class-string<Model>, campo: string, limite: int, tiene_activo: bool}> */
    private const CATALOGOS = [
        'estatus' => ['modelo' => EstatusModel::class, 'campo' => 'estatus', 'limite' => 50, 'tiene_activo' => true],
        'dependencias' => ['modelo' => DependenciasModel::class, 'campo' => 'dependencia', 'limite' => 100, 'tiene_activo' => true],
        'departamentos' => ['modelo' => DepartamentosModel::class, 'campo' => 'departamento', 'limite' => 100, 'tiene_activo' => true],
        'cargo' => ['modelo' => CargoModel::class, 'campo' => 'cargo', 'limite' => 50, 'tiene_activo' => true],
        'nivel_academicos' => ['modelo' => NivelAcademicosModel::class, 'campo' => 'nivel_academico', 'limite' => 100, 'tiene_activo' => true],
        'carrera' => ['modelo' => CarreraModel::class, 'campo' => 'carrera', 'limite' => 150, 'tiene_activo' => true],
        'estados' => ['modelo' => EstadosModel::class, 'campo' => 'estado', 'limite' => 100, 'tiene_activo' => true],
        'municipios' => ['modelo' => MunicipiosModel::class, 'campo' => 'municipio', 'limite' => 100, 'tiene_activo' => true],
        'parroquias' => ['modelo' => ParroquiasModel::class, 'campo' => 'parroquia', 'limite' => 100, 'tiene_activo' => true],
        'ciudades' => ['modelo' => CiudadesModel::class, 'campo' => 'ciudad', 'limite' => 200, 'tiene_activo' => false],
        'estado_civil' => ['modelo' => EstadoCivilModel::class, 'campo' => 'estado_civil', 'limite' => 50, 'tiene_activo' => true],
        'tipo_permisos' => ['modelo' => TipoPermisosModel::class, 'campo' => 'permiso', 'limite' => 100, 'tiene_activo' => true],
        'tipo_reposos' => ['modelo' => TipoRepososModel::class, 'campo' => 'reposo', 'limite' => 100, 'tiene_activo' => true],
        'tipo_institucion_emisora' => ['modelo' => TipoInstitucionEmisoraModel::class, 'campo' => 'institucion', 'limite' => 100, 'tiene_activo' => false],
        'tipo_documentos' => ['modelo' => TipoDocumentosModel::class, 'campo' => 'tipo_documentos', 'limite' => 150, 'tiene_activo' => false],
        'tipo_parentesco' => ['modelo' => TipoParentescoModel::class, 'campo' => 'parentesco', 'limite' => 50, 'tiene_activo' => false],
        'tipo_beneficios' => ['modelo' => TipoBeneficiosModel::class, 'campo' => 'tipo_beneficio', 'limite' => 100, 'tiene_activo' => false],
        'tipo_discapacidad' => ['modelo' => TipoDiscapacidadModel::class, 'campo' => 'tipo_discapacidad', 'limite' => 100, 'tiene_activo' => false],
        'grado_discapacidad' => ['modelo' => GradoDiscapacidadModel::class, 'campo' => 'nombre_gradodis', 'limite' => 100, 'tiene_activo' => false],
        'tipo_patologias' => ['modelo' => TipoPatologiasModel::class, 'campo' => 'tipo_patologia', 'limite' => 100, 'tiene_activo' => false],
        'tipo_egresos' => ['modelo' => TipoEgresosModel::class, 'campo' => 'tipo_egreso', 'limite' => 200, 'tiene_activo' => false],
        'tipo_movimientos' => ['modelo' => TipoMovimientosModel::class, 'campo' => 'tipo_movimiento', 'limite' => 100, 'tiene_activo' => false],
        'tipo_sanciones' => ['modelo' => TipoSancionesModel::class, 'campo' => 'tipo_sancion', 'limite' => 100, 'tiene_activo' => false],
        'tipo_tramite' => ['modelo' => TipoTramiteModel::class, 'campo' => 'tipo_tramite', 'limite' => 100, 'tiene_activo' => false],
        'dias_feriados' => ['modelo' => DiasFeriadosModel::class, 'campo' => 'descripcion', 'limite' => 150, 'tiene_activo' => true],
    ];

    /** @var array<string, list<string>> */
    private const RELACIONES = [
        'dependencias' => ['estado'],
        'municipios' => ['estado'],
        'ciudades' => ['estado'],
        'parroquias' => ['municipio.estado'],
    ];

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
    ) {
        parent::__construct($app, $config);
    }

    public function render(): void
    {
        $this->renderVista('tabla_maestra', [
            'estados' => $this->catalogos->estados(false),
            'tipos_documentos' => $this->catalogos->tiposDocumentos(),
        ]);
    }

    public function index(string $tipo): void
    {
        $definicion = self::CATALOGOS[$tipo] ?? null;
        if ($definicion === null) {
            $this->jsonError('Catálogo no reconocido.', 404);
            return;
        }

        $input = $this->limpiarQuery();

        /** @var class-string<Model> $modelo */
        $modelo = $definicion['modelo'];
        $query = $modelo::query();

        $relaciones = self::RELACIONES[$tipo] ?? [];
        if ($relaciones !== []) {
            $query->with($relaciones);
        }

        $this->aplicarFiltros($query, $tipo, $definicion, $input);

        if ($tipo === 'nivel_academicos') {
            $query->orderBy('jerarquia');
        }

        $query->orderBy($definicion['campo']);

        $this->app->json([
            'ok' => true,
            'catalogo' => $tipo,
            'data' => $query->get()->map(static fn (Model $m): array => $m->toArray())->values()->all(),
        ], 200);
    }

    public function store(string $tipo): void
    {
        $definicion = self::CATALOGOS[$tipo] ?? null;
        if ($definicion === null) {
            $this->jsonError('Catálogo no reconocido.', 404);
            return;
        }

        $input = new LimpiarInputs();
        $resultado = $this->construirPayload($tipo, $definicion, $input, null);
        if (!isset($resultado['payload'])) {
            $this->jsonError($resultado['error'] ?? 'Datos inválidos.', 422);
            return;
        }

        try {
            /** @var class-string<Model> $modelo */
            $modelo = $definicion['modelo'];
            $creado = $modelo::query()->create($resultado['payload']);
            $this->cargarRelaciones($tipo, $creado);

            $this->jsonOk($creado->toArray(), 'Registro de catálogo creado correctamente.', 201);
        } catch (Throwable) {
            $this->jsonError('No se pudo crear el registro en el catálogo.', 500);
        }
    }

    public function update(string $tipo, string $id): void
    {
        $definicion = self::CATALOGOS[$tipo] ?? null;
        if ($definicion === null) {
            $this->jsonError('Catálogo no reconocido.', 404);
            return;
        }

        if (!ctype_digit($id) || (int) $id <= 0) {
            $this->jsonError('Identificador inválido.', 400);
            return;
        }

        /** @var class-string<Model> $modelo */
        $modelo = $definicion['modelo'];
        $registro = $modelo::query()->find((int) $id);
        if (!$registro instanceof Model) {
            $this->jsonError('Registro de catálogo no encontrado.', 404);
            return;
        }

        $input = new LimpiarInputs();
        $resultado = $this->construirPayload($tipo, $definicion, $input, $registro);
        if (!isset($resultado['payload'])) {
            $this->jsonError($resultado['error'] ?? 'Datos inválidos.', 422);
            return;
        }

        try {
            $registro->fill($resultado['payload']);
            $registro->save();
            $this->cargarRelaciones($tipo, $registro);

            $this->jsonOk($registro->toArray(), 'Registro de catálogo actualizado correctamente.');
        } catch (Throwable) {
            $this->jsonError('No se pudo actualizar el registro del catálogo.', 500);
        }
    }

    public function destroy(string $tipo, string $id): void
    {
        $definicion = self::CATALOGOS[$tipo] ?? null;
        if ($definicion === null) {
            $this->jsonError('Catálogo no reconocido.', 404);
            return;
        }

        if (!ctype_digit($id) || (int) $id <= 0) {
            $this->jsonError('Identificador inválido.', 400);
            return;
        }

        /** @var class-string<Model> $modelo */
        $modelo = $definicion['modelo'];
        $registro = $modelo::query()->find((int) $id);
        if (!$registro instanceof Model) {
            $this->jsonError('Registro de catálogo no encontrado.', 404);
            return;
        }

        try {
            if ($definicion['tiene_activo']) {
                $registro->setAttribute('activo', false);
                $registro->save();

                $this->jsonOk($registro->toArray(), 'Registro de catálogo desactivado correctamente.');
                return;
            }

            $registro->delete();
            $this->jsonOk(['id' => (int) $id], 'Registro de catálogo eliminado correctamente.');
        } catch (Throwable) {
            $this->jsonError('No se puede eliminar este registro porque está asociado a otros datos.', 409);
        }
    }

    public function activar(string $tipo, string $id): void
    {
        $definicion = self::CATALOGOS[$tipo] ?? null;
        if ($definicion === null || !$definicion['tiene_activo']) {
            $this->jsonError('Catálogo no reconocido o sin soporte de activación.', 404);
            return;
        }

        if (!ctype_digit($id) || (int) $id <= 0) {
            $this->jsonError('Identificador inválido.', 400);
            return;
        }

        /** @var class-string<Model> $modelo */
        $modelo = $definicion['modelo'];
        $registro = $modelo::query()->find((int) $id);
        if (!$registro instanceof Model) {
            $this->jsonError('Registro de catálogo no encontrado.', 404);
            return;
        }

        try {
            $registro->setAttribute('activo', true);
            $registro->save();
            $this->cargarRelaciones($tipo, $registro);

            $this->jsonOk($registro->toArray(), 'Registro de catálogo activado correctamente.');
        } catch (Throwable) {
            $this->jsonError('No se pudo activar el registro del catálogo.', 500);
        }
    }

    private function limpiarQuery(): LimpiarInputs
    {
        $postOriginal = $_POST;
        $contentTypeOriginal = $_SERVER['CONTENT_TYPE'] ?? null;
        $_POST = $this->app->request()->query->getData();
        $_SERVER['CONTENT_TYPE'] = '';

        try {
            return new LimpiarInputs();
        } finally {
            $_POST = $postOriginal;
            if ($contentTypeOriginal === null) {
                unset($_SERVER['CONTENT_TYPE']);
            } else {
                $_SERVER['CONTENT_TYPE'] = $contentTypeOriginal;
            }
        }
    }

    /**
     * @param Builder<Model> $query
     * @param array{modelo: class-string<Model>, campo: string, limite: int, tiene_activo: bool} $definicion
     */
    private function aplicarFiltros(Builder $query, string $tipo, array $definicion, LimpiarInputs $input): void
    {
        if ($definicion['tiene_activo']) {
            $activo = $input->get('activo');
            if ($activo === '1' || $activo === 1 || $activo === true || $activo === 'true') {
                $query->where('activo', true);
            } elseif ($activo === '0' || $activo === 0 || $activo === false || $activo === 'false') {
                $query->where('activo', false);
            }
        }

        $estadoId = self::enteroPositivo($input->get('estado_id'));
        $municipioId = self::enteroPositivo($input->get('municipio_id'));

        if (($tipo === 'dependencias' || $tipo === 'municipios' || $tipo === 'ciudades') && $estadoId !== null) {
            $query->where('estado_id', $estadoId);
        }

        if ($tipo === 'parroquias') {
            if ($municipioId !== null) {
                $query->where('municipio_id', $municipioId);
            } elseif ($estadoId !== null) {
                $query->whereHas('municipio', static function (Builder $sub) use ($estadoId): void {
                    $sub->where('estado_id', $estadoId);
                });
            }
        }

        $busqueda = trim((string) ($input->get('buscar') ?? $input->get('q', '')));
        if ($busqueda !== '') {
            $conn = $query->getConnection();
            $op = $conn instanceof \Illuminate\Database\Connection && $conn->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $patron = '%' . $busqueda . '%';
            $campo = $definicion['campo'];

            $query->where(static function (Builder $q) use ($tipo, $campo, $op, $patron): void {
                $q->where($campo, $op, $patron);
                if ($tipo === 'dependencias') {
                    $q->orWhere('codigo', $op, $patron);
                }
            });
        }
    }

    /**
     * @param array{modelo: class-string<Model>, campo: string, limite: int, tiene_activo: bool} $definicion
     * @return array{payload: array<string, mixed>}|array{error: string}
     */
    private function construirPayload(string $tipo, array $definicion, LimpiarInputs $input, ?Model $registro): array
    {
        $esCreacion = $registro === null;
        $campo = $definicion['campo'];
        $porDefecto = $esCreacion ? '' : (string) $registro->getAttribute($campo);
        $valor = substr((string) ($input->get($campo) ?? $input->get('nombre', $porDefecto)), 0, $definicion['limite']);

        if ($valor === '') {
            return ['error' => "El campo '{$campo}' es obligatorio."];
        }

        $payload = [$campo => $valor];

        if ($definicion['tiene_activo']) {
            $activoRaw = $input->get('activo');
            if ($activoRaw !== null) {
                $payload['activo'] = filter_var($activoRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $activoRaw;
            } elseif ($esCreacion) {
                $payload['activo'] = true;
            }
        }

        if ($tipo === 'dependencias') {
            if ($esCreacion) {
                $errorDep = $input->validar(['codigo', 'estado_id']);
                if ($errorDep !== null) {
                    return ['error' => $errorDep];
                }
            }
            $codigo = $input->get('codigo');
            if ($codigo !== null) {
                $codigoLimpio = substr((string) $codigo, 0, 20);
                if ($codigoLimpio === '') {
                    return ['error' => "El campo 'codigo' es obligatorio."];
                }
                $payload['codigo'] = $codigoLimpio;
            }
            $estadoId = self::enteroPositivo($input->get('estado_id'));
            if ($esCreacion || $input->get('estado_id') !== null) {
                if ($estadoId === null || !EstadosModel::query()->whereKey($estadoId)->exists()) {
                    return ['error' => 'El estado seleccionado no es válido.'];
                }
                $payload['estado_id'] = $estadoId;
            }
        }

        if ($tipo === 'municipios' || $tipo === 'ciudades') {
            $estadoId = self::enteroPositivo($input->get('estado_id'));
            if ($esCreacion || $input->get('estado_id') !== null) {
                if ($estadoId === null || !EstadosModel::query()->whereKey($estadoId)->exists()) {
                    return ['error' => 'Debes seleccionar un estado válido.'];
                }
                $payload['estado_id'] = $estadoId;
            }
            if ($tipo === 'ciudades') {
                $capitalRaw = $input->get('capital');
                $payload['capital'] = $capitalRaw !== null
                    ? (filter_var($capitalRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $capitalRaw)
                    : ($esCreacion ? false : (bool) $registro->getAttribute('capital'));
            }
        }

        if ($tipo === 'grado_discapacidad') {
            $minRaw = $input->get('porcentaje_min', $esCreacion ? null : $registro->getAttribute('porcentaje_min'));
            $maxRaw = $input->get('porcentaje_max', $esCreacion ? null : $registro->getAttribute('porcentaje_max'));
            if (!is_numeric($minRaw) || !is_numeric($maxRaw)) {
                return ['error' => 'Los porcentajes mínimo y máximo son obligatorios.'];
            }
            $min = (float) $minRaw;
            $max = (float) $maxRaw;
            if ($min < 0 || $max > 100 || $min > $max) {
                return ['error' => 'El rango de porcentajes debe estar entre 0 y 100 (mínimo ≤ máximo).'];
            }
            $payload['porcentaje_min'] = $min;
            $payload['porcentaje_max'] = $max;
        }

        if ($tipo === 'tipo_egresos') {
            $desc = trim((string) ($input->get('descripcion') ?? ($esCreacion ? '' : $registro->getAttribute('descripcion'))));
            if ($desc === '') {
                return ['error' => 'La descripción del tipo de egreso es obligatoria.'];
            }
            $payload['descripcion'] = $desc;
        }

        if ($tipo === 'dias_feriados') {
            $tipoFeriado = substr(trim((string) ($input->get('tipo') ?? ($esCreacion ? 'Nacional' : $registro->getAttribute('tipo')))), 0, 30);
            if ($tipoFeriado === '') {
                return ['error' => 'El tipo de día feriado es obligatorio.'];
            }
            $payload['tipo'] = $tipoFeriado;

            $recRaw = $input->get('es_recurrente');
            $esRecurrente = $recRaw !== null
                ? (filter_var($recRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $recRaw)
                : ($esCreacion ? false : (bool) $registro->getAttribute('es_recurrente'));
            $payload['es_recurrente'] = $esRecurrente;

            if ($esRecurrente) {
                $mes = (int) ($input->get('mes') ?? ($esCreacion ? 0 : $registro->getAttribute('mes')));
                $dia = (int) ($input->get('dia') ?? ($esCreacion ? 0 : $registro->getAttribute('dia')));
                if ($mes < 1 || $mes > 12 || $dia < 1 || $dia > 31) {
                    return ['error' => 'Para un feriado recurrente, indica un mes (1-12) y día (1-31) válidos.'];
                }
                $payload['mes'] = $mes;
                $payload['dia'] = $dia;
                $payload['fecha'] = null;
            } else {
                $fechaRaw = trim((string) ($input->get('fecha') ?? ($esCreacion ? '' : substr((string) $registro->getAttribute('fecha'), 0, 10))));
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaRaw) !== 1) {
                    return ['error' => 'Para un feriado no recurrente, indica una fecha válida (YYYY-MM-DD).'];
                }
                $payload['fecha'] = $fechaRaw;
                $payload['mes'] = null;
                $payload['dia'] = null;
            }
        }

        if ($tipo === 'parroquias') {
            $municipioId = self::enteroPositivo($input->get('municipio_id'));
            if ($esCreacion || $input->get('municipio_id') !== null) {
                if ($municipioId === null || !MunicipiosModel::query()->whereKey($municipioId)->exists()) {
                    return ['error' => 'Debes seleccionar un municipio válido para la parroquia.'];
                }
                $payload['municipio_id'] = $municipioId;
            }
        }

        if ($tipo === 'nivel_academicos') {
            $jerarquiaRaw = $input->get('jerarquia');
            if ($esCreacion && ($jerarquiaRaw === null || !is_numeric($jerarquiaRaw))) {
                return ['error' => 'Para nivel académico la jerarquía numérica es obligatoria.'];
            }
            if ($jerarquiaRaw !== null && is_numeric($jerarquiaRaw)) {
                $payload['jerarquia'] = (int) $jerarquiaRaw;
            }
        }

        return ['payload' => $payload];
    }

    private function cargarRelaciones(string $tipo, Model $registro): void
    {
        $relaciones = self::RELACIONES[$tipo] ?? [];
        if ($relaciones !== []) {
            $registro->load($relaciones);
        }
    }

    private static function enteroPositivo(mixed $valor): ?int
    {
        if (is_int($valor)) {
            return $valor > 0 ? $valor : null;
        }
        if (is_string($valor) && ctype_digit($valor) && (int) $valor > 0) {
            return (int) $valor;
        }

        return null;
    }
}

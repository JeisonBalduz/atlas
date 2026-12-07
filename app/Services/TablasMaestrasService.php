<?php

declare(strict_types=1);

namespace App\Services;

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
use App\Model\Catalogos\ParametroSistemaModel;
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
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Servicio centralizado para administración de las 25 Tablas Maestras institucionales.
 */
final class TablasMaestrasService
{
    /** @var array<string, array{modelo: class-string<Model>, campo: string, limite: int, tiene_activo: bool, campo_activo?: string, activo_entero?: bool}> */
    private const DEFINICIONES = [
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
        'tipo_beneficios' => ['modelo' => TipoBeneficiosModel::class, 'campo' => 'tipo_beneficio', 'limite' => 100, 'tiene_activo' => true, 'campo_activo' => 'estatus', 'activo_entero' => true],
        'tipo_discapacidad' => ['modelo' => TipoDiscapacidadModel::class, 'campo' => 'tipo_discapacidad', 'limite' => 100, 'tiene_activo' => false],
        'grado_discapacidad' => ['modelo' => GradoDiscapacidadModel::class, 'campo' => 'nombre_gradodis', 'limite' => 100, 'tiene_activo' => false],
        'tipo_patologias' => ['modelo' => TipoPatologiasModel::class, 'campo' => 'tipo_patologia', 'limite' => 100, 'tiene_activo' => false],
        'tipo_egresos' => ['modelo' => TipoEgresosModel::class, 'campo' => 'tipo_egreso', 'limite' => 200, 'tiene_activo' => false],
        'tipo_movimientos' => ['modelo' => TipoMovimientosModel::class, 'campo' => 'tipo_movimiento', 'limite' => 100, 'tiene_activo' => false],
        'tipo_sanciones' => ['modelo' => TipoSancionesModel::class, 'campo' => 'tipo_sancion', 'limite' => 100, 'tiene_activo' => false],
        'tipo_tramite' => ['modelo' => TipoTramiteModel::class, 'campo' => 'tipo_tramite', 'limite' => 100, 'tiene_activo' => false],
        'dias_feriados' => ['modelo' => DiasFeriadosModel::class, 'campo' => 'descripcion', 'limite' => 150, 'tiene_activo' => true],
        'parametros_sistema' => ['modelo' => ParametroSistemaModel::class, 'campo' => 'nombre', 'limite' => 150, 'tiene_activo' => false],
    ];

    /** @var array<string, list<string>> */
    private const RELACIONES = [
        'dependencias' => ['estado:estado_id,estado'],
        'municipios' => ['estado:estado_id,estado'],
        'ciudades' => ['estado:estado_id,estado'],
        'parroquias' => ['municipio:municipio_id,municipio,estado_id', 'municipio.estado:estado_id,estado'],
    ];

    /**
     * Lista registros de la tabla maestra seleccionada aplicando filtros e eager loading acotado.
     *
     * @return list<array<string, mixed>>
     */
    public function listar(string $tipo, LimpiarInputs $input): array
    {
        $definicion = $this->definicion($tipo);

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

        return $query->get()->map(static fn (Model $modeloItem): array => $modeloItem->toArray())->values()->all();
    }

    /**
     * Crea un registro en la tabla maestra solicitada.
     *
     * @return array<string, mixed>
     */
    public function crear(string $tipo, LimpiarInputs $input): array
    {
        $definicion = $this->definicion($tipo);
        $payload = $this->construirPayload($tipo, $definicion, $input, null);

        /** @var class-string<Model> $modelo */
        $modelo = $definicion['modelo'];
        $creado = $modelo::query()->create($payload);
        $this->cargarRelaciones($tipo, $creado);

        return $creado->toArray();
    }

    /**
     * Actualiza un registro existente de la tabla maestra.
     *
     * @return array<string, mixed>
     */
    public function actualizar(string $tipo, int $registroId, LimpiarInputs $input): array
    {
        $definicion = $this->definicion($tipo);
        $registro = $this->buscarORomper($definicion, $registroId);
        $payload = $this->construirPayload($tipo, $definicion, $input, $registro);

        $registro->fill($payload);
        $registro->save();
        $this->cargarRelaciones($tipo, $registro);

        return $registro->toArray();
    }

    /**
     * Desactiva lógicamente o elimina físicamente un registro según soporte de la tabla maestra.
     *
     * @return array{desactivado: bool, data: array<string, mixed>}
     */
    public function eliminarODesactivar(string $tipo, int $registroId): array
    {
        $definicion = $this->definicion($tipo);
        $registro = $this->buscarORomper($definicion, $registroId);

        if ($definicion['tiene_activo']) {
            $campoActivo = $definicion['campo_activo'] ?? 'activo';
            $valorInactivo = !empty($definicion['activo_entero']) ? 0 : false;
            $registro->setAttribute($campoActivo, $valorInactivo);
            $registro->save();

            return ['desactivado' => true, 'data' => $registro->toArray()];
        }

        $registro->delete();

        return ['desactivado' => false, 'data' => ['id' => $registroId]];
    }

    /**
     * Reactiva lógicamente un registro en una tabla maestra con columna `activo` o `estatus`.
     *
     * @return array<string, mixed>
     */
    public function activar(string $tipo, int $registroId): array
    {
        $definicion = self::DEFINICIONES[$tipo] ?? null;
        if ($definicion === null || !$definicion['tiene_activo']) {
            throw new InvalidArgumentException('Tabla maestra no reconocida o sin soporte de activación.', 404);
        }

        $campoActivo = $definicion['campo_activo'] ?? 'activo';
        $valorActivo = !empty($definicion['activo_entero']) ? 1 : true;
        $registro = $this->buscarORomper($definicion, $registroId);
        $registro->setAttribute($campoActivo, $valorActivo);
        $registro->save();
        $this->cargarRelaciones($tipo, $registro);

        return $registro->toArray();
    }

    /**
     * @return array{modelo: class-string<Model>, campo: string, limite: int, tiene_activo: bool, campo_activo?: string, activo_entero?: bool}
     */
    private function definicion(string $tipo): array
    {
        $definicion = self::DEFINICIONES[$tipo] ?? null;
        if ($definicion === null) {
            throw new InvalidArgumentException('Tabla maestra no reconocida.', 404);
        }

        return $definicion;
    }

    /**
     * @param array{modelo: class-string<Model>, campo: string, limite: int, tiene_activo: bool, campo_activo?: string, activo_entero?: bool} $definicion
     */
    private function buscarORomper(array $definicion, int $registroId): Model
    {
        /** @var class-string<Model> $modelo */
        $modelo = $definicion['modelo'];
        $registro = $modelo::query()->find($registroId);
        if (!$registro instanceof Model) {
            throw new InvalidArgumentException('Registro de tabla maestra no encontrado.', 404);
        }

        return $registro;
    }

    /**
     * @param Builder<Model> $query
     * @param array{modelo: class-string<Model>, campo: string, limite: int, tiene_activo: bool, campo_activo?: string, activo_entero?: bool} $definicion
     */
    private function aplicarFiltros(Builder $query, string $tipo, array $definicion, LimpiarInputs $input): void
    {
        if ($definicion['tiene_activo']) {
            $campoActivo = $definicion['campo_activo'] ?? 'activo';
            $esEntero = !empty($definicion['activo_entero']);
            $activo = $input->get('activo') ?? $input->get($campoActivo);
            if ($activo === '1' || $activo === 1 || $activo === true || $activo === 'true') {
                $query->where($campoActivo, $esEntero ? 1 : true);
            } elseif ($activo === '0' || $activo === 0 || $activo === false || $activo === 'false') {
                $query->where($campoActivo, $esEntero ? 0 : false);
            }
        }

        $estadoId = $input->enteroPositivoONulo('estado_id');
        $municipioId = $input->enteroPositivoONulo('municipio_id');

        if (($tipo === 'dependencias' || $tipo === 'municipios' || $tipo === 'ciudades') && $estadoId !== null) {
            $query->where('estado_id', $estadoId);
        }

        if ($tipo === 'parroquias') {
            if ($municipioId !== null) {
                $query->where('municipio_id', $municipioId);
            } elseif ($estadoId !== null) {
                $query->whereHas('municipio', static function (Builder $subconsulta) use ($estadoId): void {
                    $subconsulta->where('estado_id', $estadoId);
                });
            }
        }

        $busqueda = trim((string) ($input->get('buscar') ?? $input->get('q', '')));
        if ($busqueda !== '') {
            $conn = $query->getConnection();
            $operadorLike = $conn instanceof Connection && $conn->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $patron = '%' . $busqueda . '%';
            $campo = $definicion['campo'];

            $query->where(static function (Builder $consulta) use ($tipo, $campo, $operadorLike, $patron): void {
                $consulta->where($campo, $operadorLike, $patron);
                if ($tipo === 'dependencias') {
                    $consulta->orWhere('codigo', $operadorLike, $patron);
                }
            });
        }
    }

    /**
     * @param array{modelo: class-string<Model>, campo: string, limite: int, tiene_activo: bool, campo_activo?: string, activo_entero?: bool} $definicion
     * @return array<string, mixed>
     */
    private function construirPayload(string $tipo, array $definicion, LimpiarInputs $input, ?Model $registro): array
    {
        $esCreacion = $registro === null;
        $campo = $definicion['campo'];
        $porDefecto = $esCreacion ? '' : (string) $registro->getAttribute($campo);
        $valor = substr((string) ($input->get($campo) ?? $input->get('nombre', $porDefecto)), 0, $definicion['limite']);

        if ($valor === '') {
            throw new InvalidArgumentException("El campo '{$campo}' es obligatorio.", 422);
        }

        $payload = [$campo => $valor];

        if ($definicion['tiene_activo']) {
            $campoActivo = $definicion['campo_activo'] ?? 'activo';
            $esEntero = !empty($definicion['activo_entero']);
            $activoRaw = $input->get($campoActivo) ?? $input->get('activo');
            if ($activoRaw !== null) {
                $boolVal = filter_var($activoRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $activoRaw;
                $payload[$campoActivo] = $esEntero ? ($boolVal ? 1 : 0) : $boolVal;
            } elseif ($esCreacion) {
                $payload[$campoActivo] = $esEntero ? 1 : true;
            }
        }

        if ($tipo === 'dependencias') {
            if ($esCreacion) {
                $errorDep = $input->validar(['codigo', 'estado_id']);
                if ($errorDep !== null) {
                    throw new InvalidArgumentException($errorDep, 422);
                }
            }
            $codigo = $input->get('codigo');
            if ($codigo !== null) {
                $codigoLimpio = substr((string) $codigo, 0, 20);
                if ($codigoLimpio === '') {
                    throw new InvalidArgumentException("El campo 'codigo' es obligatorio.", 422);
                }
                $payload['codigo'] = $codigoLimpio;
            }
            $estadoId = $input->enteroPositivoONulo('estado_id');
            if ($esCreacion || $input->get('estado_id') !== null) {
                if ($estadoId === null || !EstadosModel::query()->whereKey($estadoId)->exists()) {
                    throw new InvalidArgumentException('El estado seleccionado no es válido.', 422);
                }
                $payload['estado_id'] = $estadoId;
            }
        }

        if ($tipo === 'municipios' || $tipo === 'ciudades') {
            $estadoId = $input->enteroPositivoONulo('estado_id');
            if ($esCreacion || $input->get('estado_id') !== null) {
                if ($estadoId === null || !EstadosModel::query()->whereKey($estadoId)->exists()) {
                    throw new InvalidArgumentException('Debes seleccionar un estado válido.', 422);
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
                throw new InvalidArgumentException('Los porcentajes mínimo y máximo son obligatorios.', 422);
            }
            $min = (float) $minRaw;
            $max = (float) $maxRaw;
            if ($min < 0 || $max > 100 || $min > $max) {
                throw new InvalidArgumentException('El rango de porcentajes debe estar entre 0 y 100 (mínimo ≤ máximo).', 422);
            }
            $payload['porcentaje_min'] = $min;
            $payload['porcentaje_max'] = $max;
        }

        if ($tipo === 'tipo_egresos') {
            $desc = trim((string) ($input->get('descripcion') ?? ($esCreacion ? '' : $registro->getAttribute('descripcion'))));
            if ($desc === '') {
                throw new InvalidArgumentException('La descripción del tipo de egreso es obligatoria.', 422);
            }
            $payload['descripcion'] = $desc;
        }

        if ($tipo === 'dias_feriados') {
            $tipoFeriado = substr(trim((string) ($input->get('tipo') ?? ($esCreacion ? 'Nacional' : $registro->getAttribute('tipo')))), 0, 30);
            if ($tipoFeriado === '') {
                throw new InvalidArgumentException('El tipo de día feriado es obligatorio.', 422);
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
                    throw new InvalidArgumentException('Para un feriado recurrente, indica un mes y día válidos.', 422);
                }
                $payload['mes'] = $mes;
                $payload['dia'] = $dia;
                $payload['fecha'] = null;
            } else {
                $fechaRaw = trim((string) ($input->get('fecha') ?? ($esCreacion ? '' : substr((string) $registro->getAttribute('fecha'), 0, 10))));
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaRaw) !== 1) {
                    throw new InvalidArgumentException('Para un feriado no recurrente, indica una fecha válida (YYYY-MM-DD).', 422);
                }
                $payload['fecha'] = $fechaRaw;
                $payload['mes'] = null;
                $payload['dia'] = null;
            }
        }

        if ($tipo === 'parroquias') {
            $municipioId = $input->enteroPositivoONulo('municipio_id');
            if ($esCreacion || $input->get('municipio_id') !== null) {
                if ($municipioId === null || !MunicipiosModel::query()->whereKey($municipioId)->exists()) {
                    throw new InvalidArgumentException('Debes seleccionar un municipio válido para la parroquia.', 422);
                }
                $payload['municipio_id'] = $municipioId;
            }
        }

        if ($tipo === 'nivel_academicos') {
            $jerarquiaRaw = $input->get('jerarquia');
            if ($esCreacion && ($jerarquiaRaw === null || !is_numeric($jerarquiaRaw))) {
                throw new InvalidArgumentException('Para nivel académico la jerarquía numérica es obligatoria.', 422);
            }
            if ($jerarquiaRaw !== null && is_numeric($jerarquiaRaw)) {
                $payload['jerarquia'] = (int) $jerarquiaRaw;
            }
        }

        if ($tipo === 'tipo_beneficios') {
            $destinatarioRaw = $input->get('destinatario');
            $destinatario = strtolower(trim((string) ($destinatarioRaw ?? ($esCreacion ? TipoBeneficiosModel::DESTINATARIO_AMBOS : $registro->getAttribute('destinatario')))));
            if (!in_array($destinatario, TipoBeneficiosModel::DESTINATARIOS_VALIDOS, true)) {
                throw new InvalidArgumentException('El destinatario del beneficio debe ser empleado, familiar o ambos.', 422);
            }
            $payload['destinatario'] = $destinatario;
        }

        if ($tipo === 'parametros_sistema') {
            $clavePorDefecto = $esCreacion ? '' : (string) $registro->getAttribute('clave');
            $clave = strtolower(trim((string) ($input->get('clave') ?? $clavePorDefecto)));
            if ($clave === '' || !preg_match('/^[a-z0-9_]+$/', $clave)) {
                throw new InvalidArgumentException("El campo 'clave' es obligatorio y solo admite letras minúsculas, números y guion bajo.", 422);
            }

            $valorPorDefecto = $esCreacion ? '' : (string) $registro->getAttribute('valor');
            $valorParam = trim((string) ($input->get('valor') ?? $valorPorDefecto));
            if ($valorParam === '') {
                throw new InvalidArgumentException("El campo 'valor' es obligatorio.", 422);
            }

            if ($clave === 'limite_permisos_mensuales' && (!ctype_digit($valorParam) || (int) $valorParam < 1)) {
                throw new InvalidArgumentException('El límite mensual de permisos debe ser un número entero mayor o igual a 1.', 422);
            }

            $payload['clave'] = substr($clave, 0, 100);
            $payload['valor'] = substr($valorParam, 0, 255);
            $descripcionParam = $input->get('descripcion');
            if ($descripcionParam !== null) {
                $payload['descripcion'] = substr(trim((string) $descripcionParam), 0, 255);
            }
        }

        return $payload;
    }

    private function cargarRelaciones(string $tipo, Model $registro): void
    {
        $relaciones = self::RELACIONES[$tipo] ?? [];
        if ($relaciones !== []) {
            $registro->load($relaciones);
        }
    }
}

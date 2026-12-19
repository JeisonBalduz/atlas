<?php

declare(strict_types=1);

namespace App\Model\Movimientos;

use App\Model\Catalogos\CarreraModel;
use App\Model\Catalogos\NivelAcademicosModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\PersonasModel;
use App\Model\Seguridad\UsuariosModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modelo Eloquent de la tabla `public.ingresos_postulantes`.
 *
 * @property int $ingreso_postulante_id
 * @property string $primer_nombre
 * @property string $primer_apellido
 * @property string $telefono
 * @property int $nivel_academico_id
 * @property int|null $carrera_id
 * @property string|null $nacionalidad
 * @property int|null $cedula
 * @property string|null $correo
 * @property string $estatus
 * @property int|null $usuario_jefatura_id
 * @property int|null $usuario_registro_id
 * @property \Carbon\CarbonImmutable|null $fecha_asignacion_jefe
 * @property \Carbon\CarbonImmutable|null $fecha_decision_jefe
 * @property \Carbon\CarbonImmutable|null $fecha_entrevista
 * @property \Carbon\CarbonImmutable|null $fecha_formalizacion
 * @property string|null $observaciones
 * @property int|null $persona_id
 * @property int|null $empleado_id
 * @property \Carbon\CarbonImmutable $creado_en
 * @property \Carbon\CarbonImmutable $actualizado_en
 */
class IngresoPostulanteModel extends Model
{
    public const ESTATUS_EN_ESPERA = 'EN_ESPERA';
    public const ESTATUS_ASIGNADO_JEFATURA = 'ASIGNADO_JEFATURA';
    public const ESTATUS_ENTREVISTA = 'ENTREVISTA';
    public const ESTATUS_RECHAZADO = 'RECHAZADO';
    public const ESTATUS_SELECCIONADO = 'SELECCIONADO';
    public const ESTATUS_PENDIENTE = 'PENDIENTE';
    public const ESTATUS_FORMALIZADO = 'FORMALIZADO';

    /** @var list<string> */
    public const ESTATUS_VALIDOS = [
        self::ESTATUS_EN_ESPERA,
        self::ESTATUS_ASIGNADO_JEFATURA,
        self::ESTATUS_ENTREVISTA,
        self::ESTATUS_RECHAZADO,
        self::ESTATUS_SELECCIONADO,
        self::ESTATUS_PENDIENTE,
        self::ESTATUS_FORMALIZADO,
    ];

    /** @var string */
    protected $table = 'ingresos_postulantes';

    /** @var string */
    protected $primaryKey = 'ingreso_postulante_id';

    /** @var string */
    protected $keyType = 'int';

    /** @var bool */
    public $incrementing = true;

    /** @var bool */
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'primer_nombre',
        'primer_apellido',
        'telefono',
        'nivel_academico_id',
        'carrera_id',
        'nacionalidad',
        'cedula',
        'correo',
        'estatus',
        'usuario_jefatura_id',
        'usuario_registro_id',
        'fecha_asignacion_jefe',
        'fecha_decision_jefe',
        'fecha_entrevista',
        'fecha_formalizacion',
        'observaciones',
        'persona_id',
        'empleado_id',
        'creado_en',
        'actualizado_en',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ingreso_postulante_id' => 'integer',
        'primer_nombre' => 'string',
        'primer_apellido' => 'string',
        'telefono' => 'string',
        'nivel_academico_id' => 'integer',
        'carrera_id' => 'integer',
        'nacionalidad' => 'string',
        'cedula' => 'integer',
        'correo' => 'string',
        'estatus' => 'string',
        'usuario_jefatura_id' => 'integer',
        'usuario_registro_id' => 'integer',
        'fecha_asignacion_jefe' => 'immutable_datetime',
        'fecha_decision_jefe' => 'immutable_datetime',
        'fecha_entrevista' => 'immutable_datetime',
        'fecha_formalizacion' => 'immutable_datetime',
        'observaciones' => 'string',
        'persona_id' => 'integer',
        'empleado_id' => 'integer',
        'creado_en' => 'immutable_datetime',
        'actualizado_en' => 'immutable_datetime',
    ];

    /**
     * @return BelongsTo<NivelAcademicosModel, $this>
     */
    public function nivelAcademico(): BelongsTo
    {
        return $this->belongsTo(NivelAcademicosModel::class, 'nivel_academico_id', 'nivel_academico_id');
    }

    /**
     * @return BelongsTo<CarreraModel, $this>
     */
    public function carrera(): BelongsTo
    {
        return $this->belongsTo(CarreraModel::class, 'carrera_id', 'carrera_id');
    }

    /**
     * @return BelongsTo<UsuariosModel, $this>
     */
    public function usuarioJefatura(): BelongsTo
    {
        return $this->belongsTo(UsuariosModel::class, 'usuario_jefatura_id', 'usuario_id');
    }

    /**
     * @return BelongsTo<UsuariosModel, $this>
     */
    public function usuarioRegistro(): BelongsTo
    {
        return $this->belongsTo(UsuariosModel::class, 'usuario_registro_id', 'usuario_id');
    }

    /**
     * @return BelongsTo<PersonasModel, $this>
     */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(PersonasModel::class, 'persona_id', 'persona_id');
    }

    /**
     * @return BelongsTo<EmpleadosModel, $this>
     */
    public function empleado(): BelongsTo
    {
        return $this->belongsTo(EmpleadosModel::class, 'empleado_id', 'empleado_id');
    }

    /**
     * @return HasMany<IngresoPostulanteDocumentoModel, $this>
     */
    public function documentos(): HasMany
    {
        return $this->hasMany(IngresoPostulanteDocumentoModel::class, 'ingreso_postulante_id', 'ingreso_postulante_id');
    }
}

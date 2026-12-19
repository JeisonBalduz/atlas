<?php

declare(strict_types=1);

namespace App\Model\Movimientos;

use App\Model\Personas\EmpleadosModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo Eloquent de la tabla `public.jubilados_registros`.
 *
 * @property int $jubilado_id
 * @property int $empleado_id
 * @property string $tipo_jubilacion
 * @property string|null $subtipo_especial
 * @property bool $aprobacion_gerencia_general
 * @property int|null $anos_servicio
 * @property int|null $edad_al_jubilar
 * @property \Illuminate\Support\Carbon $fecha_jubilacion
 * @property string|null $numero_resolucion
 * @property bool $fe_vida_vigente
 * @property \Illuminate\Support\Carbon|null $fe_vida_fecha_ultima
 * @property \Illuminate\Support\Carbon|null $fe_vida_fecha_vencimiento
 * @property bool $reside_exterior
 * @property string|null $pais_residencia
 * @property string|null $exposicion_motivos_exterior
 * @property string $estatus
 * @property string|null $observaciones
 * @property int|null $usuario_registro_id
 * @property \Carbon\CarbonImmutable $creado_en
 * @property \Carbon\CarbonImmutable $actualizado_en
 */
class JubiladoRegistroModel extends Model
{
    public const TIPO_REGLAMENTARIA = 'REGLAMENTARIA';
    public const TIPO_ESPECIAL = 'ESPECIAL';
    public const TIPO_RECONVENCION = 'RECONVENCION_LABORAL';

    /** @var list<string> */
    public const TIPOS_VALIDOS = [
        self::TIPO_REGLAMENTARIA,
        self::TIPO_ESPECIAL,
        self::TIPO_RECONVENCION,
    ];

    public const SUBTIPO_COMPENSACION_EDAD = 'COMPENSACION_EDAD';
    public const SUBTIPO_SALUD_INCAPACIDAD = 'SALUD_INCAPACIDAD';
    public const SUBTIPO_MERITO = 'MERITO';

    /** @var list<string> */
    public const SUBTIPOS_ESPECIAL_VALIDOS = [
        self::SUBTIPO_COMPENSACION_EDAD,
        self::SUBTIPO_SALUD_INCAPACIDAD,
        self::SUBTIPO_MERITO,
    ];

    public const ESTATUS_EN_TRAMITE = 'EN_TRAMITE';
    public const ESTATUS_ACTIVO = 'ACTIVO';
    public const ESTATUS_SUSPENDIDO_FE_VIDA = 'SUSPENDIDO_FE_VIDA';
    public const ESTATUS_FALLECIDO = 'FALLECIDO';

    /** @var list<string> */
    public const ESTATUS_VALIDOS = [
        self::ESTATUS_EN_TRAMITE,
        self::ESTATUS_ACTIVO,
        self::ESTATUS_SUSPENDIDO_FE_VIDA,
        self::ESTATUS_FALLECIDO,
    ];

    /** @var string */
    protected $table = 'jubilados_registros';

    /** @var string */
    protected $primaryKey = 'jubilado_id';

    /** @var string */
    protected $keyType = 'int';

    /** @var bool */
    public $incrementing = true;

    /** @var bool */
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'empleado_id',
        'tipo_jubilacion',
        'subtipo_especial',
        'aprobacion_gerencia_general',
        'anos_servicio',
        'edad_al_jubilar',
        'fecha_jubilacion',
        'numero_resolucion',
        'fe_vida_vigente',
        'fe_vida_fecha_ultima',
        'fe_vida_fecha_vencimiento',
        'reside_exterior',
        'pais_residencia',
        'exposicion_motivos_exterior',
        'estatus',
        'observaciones',
        'usuario_registro_id',
        'creado_en',
        'actualizado_en',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'jubilado_id' => 'integer',
        'empleado_id' => 'integer',
        'tipo_jubilacion' => 'string',
        'subtipo_especial' => 'string',
        'aprobacion_gerencia_general' => 'boolean',
        'anos_servicio' => 'integer',
        'edad_al_jubilar' => 'integer',
        'fecha_jubilacion' => 'date',
        'numero_resolucion' => 'string',
        'fe_vida_vigente' => 'boolean',
        'fe_vida_fecha_ultima' => 'date',
        'fe_vida_fecha_vencimiento' => 'date',
        'reside_exterior' => 'boolean',
        'pais_residencia' => 'string',
        'exposicion_motivos_exterior' => 'string',
        'estatus' => 'string',
        'observaciones' => 'string',
        'usuario_registro_id' => 'integer',
        'creado_en' => 'immutable_datetime',
        'actualizado_en' => 'immutable_datetime',
    ];

    /**
     * @return BelongsTo<EmpleadosModel, $this>
     */
    public function empleado(): BelongsTo
    {
        return $this->belongsTo(EmpleadosModel::class, 'empleado_id', 'empleado_id');
    }
}

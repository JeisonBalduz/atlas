<?php

declare(strict_types=1);

namespace App\Model\Beneficios;

use App\Model\Personas\DocumentosModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\FamiliaresModel;
use App\Model\Personas\PersonasModel;
use App\Model\Seguridad\UsuariosModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modelo Eloquent de la tabla `public.detalle_hcm`.
 *
 * @property int $dthcm_id
 * @property int $empleado_id
 * @property int $persona_id
 * @property int|null $familia_id
 * @property string|null $lote_codigo
 * @property string $estatus
 * @property \Illuminate\Support\Carbon $fecha_ingreso
 * @property string|null $tipo_afiliacion
 * @property int|null $documento_id
 * @property string|null $motivo_exclusion
 * @property string|null $observaciones
 * @property int|null $usuario_registro_id
 * @property \Illuminate\Support\Carbon $creado_en
 * @property \Illuminate\Support\Carbon $actualizado_en
 */
class DetalleHcmModel extends Model
{
    public const ESTATUS_PENDIENTE_INCORPORACION = 'PENDIENTE_INCORPORACION';
    public const ESTATUS_INCORPORADO = 'INCORPORADO';
    public const ESTATUS_PENDIENTE_EXCLUSION = 'PENDIENTE_EXCLUSION';
    public const ESTATUS_EXCLUIDO = 'EXCLUIDO';

    /** @var list<string> */
    public const ESTATUS_VALIDOS = [
        self::ESTATUS_PENDIENTE_INCORPORACION,
        self::ESTATUS_INCORPORADO,
        self::ESTATUS_PENDIENTE_EXCLUSION,
        self::ESTATUS_EXCLUIDO,
    ];

    /** @var list<string> Estatus que impiden duplicar una nueva incorporación */
    public const ESTATUS_ACTIVOS_EN_PROCESO = [
        self::ESTATUS_PENDIENTE_INCORPORACION,
        self::ESTATUS_INCORPORADO,
        self::ESTATUS_PENDIENTE_EXCLUSION,
    ];

    /** @var string */
    protected $table = 'detalle_hcm';

    /** @var string */
    protected $primaryKey = 'dthcm_id';

    /** @var string */
    protected $keyType = 'int';

    /** @var bool */
    public $incrementing = true;

    /** @var bool */
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'empleado_id',
        'persona_id',
        'familia_id',
        'lote_codigo',
        'estatus',
        'fecha_ingreso',
        'tipo_afiliacion',
        'documento_id',
        'motivo_exclusion',
        'observaciones',
        'usuario_registro_id',
        'creado_en',
        'actualizado_en',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'dthcm_id' => 'integer',
        'empleado_id' => 'integer',
        'persona_id' => 'integer',
        'familia_id' => 'integer',
        'lote_codigo' => 'string',
        'estatus' => 'string',
        'fecha_ingreso' => 'date',
        'tipo_afiliacion' => 'string',
        'documento_id' => 'integer',
        'motivo_exclusion' => 'string',
        'observaciones' => 'string',
        'usuario_registro_id' => 'integer',
        'creado_en' => 'datetime',
        'actualizado_en' => 'datetime',
    ];

    /**
     * @return BelongsTo<EmpleadosModel, $this>
     */
    public function empleado(): BelongsTo
    {
        return $this->belongsTo(EmpleadosModel::class, 'empleado_id', 'empleado_id');
    }

    /**
     * @return BelongsTo<PersonasModel, $this>
     */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(PersonasModel::class, 'persona_id', 'persona_id');
    }

    /**
     * @return BelongsTo<FamiliaresModel, $this>
     */
    public function familiar(): BelongsTo
    {
        return $this->belongsTo(FamiliaresModel::class, 'familia_id', 'familia_id');
    }

    /**
     * @return BelongsTo<DocumentosModel, $this>
     */
    public function documento(): BelongsTo
    {
        return $this->belongsTo(DocumentosModel::class, 'documento_id', 'documentos_id');
    }

    /**
     * @return BelongsTo<UsuariosModel, $this>
     */
    public function usuarioRegistro(): BelongsTo
    {
        return $this->belongsTo(UsuariosModel::class, 'usuario_registro_id', 'usuario_id');
    }

    /**
     * @return HasMany<HcmHistorialModel, $this>
     */
    public function historial(): HasMany
    {
        return $this->hasMany(HcmHistorialModel::class, 'dthcm_id', 'dthcm_id')
            ->orderByDesc('fecha_evento');
    }
}

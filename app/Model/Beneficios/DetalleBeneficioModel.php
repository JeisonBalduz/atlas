<?php

declare(strict_types=1);

namespace App\Model\Beneficios;

use App\Model\Personas\PersonasModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo Eloquent de la tabla `detalle_beneficio`.
 *
 * Convención de `estatus`:
 * - 1 = Aprobado
 * - 2 = Pendiente
 * - 3 = Negado
 *
 * @property int $dtbeneficio_id
 * @property int $persona_id
 * @property int $beneficio_id
 * @property \Illuminate\Support\Carbon $fecha_solicitud
 * @property \Illuminate\Support\Carbon|null $fecha_aprobada
 * @property int $estatus Estatus del beneficio: 1 = Aprobado, 2 = Pendiente, 3 = Negado
 */
class DetalleBeneficioModel extends Model
{
    /** Estatus 1: Beneficio aprobado (con fecha de aprobación). */
    public const ESTATUS_APROBADO = 1;

    /** Estatus 2: Beneficio pendiente por aprobar (incluye precargas masivas). */
    public const ESTATUS_PENDIENTE = 2;

    /** Estatus 3: Beneficio negado / rechazado. */
    public const ESTATUS_NEGADO = 3;

    /** @var string */
    protected $table = 'detalle_beneficio';

    /** @var string */
    protected $primaryKey = 'dtbeneficio_id';

    /** @var string */
    protected $keyType = 'int';

    /** @var bool */
    public $incrementing = true;

    /** @var bool */
    public $timestamps = false;

    /**
     * Campos asignables en masa.
     * Nota sobre `estatus`: 1 = Aprobado, 2 = Pendiente, 3 = Negado.
     *
     * @var list<string>
     */
    protected $fillable = [
        'persona_id',
        'beneficio_id',
        'fecha_solicitud',
        'fecha_aprobada',
        'estatus', // 1 = Aprobado, 2 = Pendiente, 3 = Negado
    ];

    /** @var array<string, string> */
    protected $casts = [
        'dtbeneficio_id' => 'integer',
        'persona_id' => 'integer',
        'beneficio_id' => 'integer',
        'fecha_solicitud' => 'date',
        'fecha_aprobada' => 'date',
        'estatus' => 'integer',
    ];

    /**
     * Convierte el código numérico de estatus del beneficio en su etiqueta legible.
     */
    public static function etiquetaEstatus(int $codigo): string
    {
        return match ($codigo) {
            self::ESTATUS_APROBADO => 'Aprobado',
            self::ESTATUS_NEGADO => 'Negado',
            default => 'Pendiente',
        };
    }

    /**
     * @return BelongsTo<PersonasModel, $this>
     */
    public function persona(): BelongsTo
    {
        return $this->belongsTo(PersonasModel::class, 'persona_id', 'persona_id');
    }

    /**
     * @return BelongsTo<TipoBeneficiosModel, $this>
     */
    public function tipoBeneficio(): BelongsTo
    {
        return $this->belongsTo(TipoBeneficiosModel::class, 'beneficio_id', 'tpbeneficio_id');
    }
}

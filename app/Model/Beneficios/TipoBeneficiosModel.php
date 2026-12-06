<?php

declare(strict_types=1);

namespace App\Model\Beneficios;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modelo Eloquent de la tabla `tipo_beneficios`.
 *
 * @property int $tpbeneficio_id
 * @property string $tipo_beneficio
 * @property string $destinatario Ámbito de aplicación: 'empleado' | 'familiar' | 'ambos'
 * @property int $estatus 1 = Activo, 0 = Desactivado
 */
class TipoBeneficiosModel extends Model
{
    public const ESTATUS_ACTIVO = 1;
    public const ESTATUS_INACTIVO = 0;

    public const DESTINATARIO_EMPLEADO = 'empleado';
    public const DESTINATARIO_FAMILIAR = 'familiar';
    public const DESTINATARIO_AMBOS = 'ambos';

    /** @var list<string> */
    public const DESTINATARIOS_VALIDOS = [
        self::DESTINATARIO_EMPLEADO,
        self::DESTINATARIO_FAMILIAR,
        self::DESTINATARIO_AMBOS,
    ];

    /** @var string */
    protected $table = 'tipo_beneficios';

    /** @var string */
    protected $primaryKey = 'tpbeneficio_id';

    /** @var string */
    protected $keyType = 'int';

    /** @var bool */
    public $incrementing = true;

    /** @var bool */
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'tipo_beneficio',
        'destinatario',
        'estatus',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'tpbeneficio_id' => 'integer',
        'tipo_beneficio' => 'string',
        'destinatario' => 'string',
        'estatus' => 'integer',
    ];

    /**
     * Indica si el beneficio aplica al tipo de destinatario indicado ('empleado' o 'familiar').
     */
    public function esAplicableA(string $tipoDestinatario): bool
    {
        $ambito = strtolower(trim((string) ($this->destinatario ?? self::DESTINATARIO_AMBOS)));
        if ($ambito === self::DESTINATARIO_AMBOS || $ambito === '') {
            return true;
        }

        return $ambito === strtolower(trim($tipoDestinatario));
    }

    /**
     * @return HasMany<DetalleBeneficioModel, $this>
     */
    public function detallesBeneficio(): HasMany
    {
        return $this->hasMany(DetalleBeneficioModel::class, 'beneficio_id', 'tpbeneficio_id');
    }
}

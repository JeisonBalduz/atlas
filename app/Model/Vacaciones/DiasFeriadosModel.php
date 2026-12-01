<?php

declare(strict_types=1);

namespace App\Model\Vacaciones;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo Eloquent de la tabla `dias_feriados`.
 *
 * @property int $feriado_id
 * @property \Illuminate\Support\Carbon|null $fecha
 * @property int|null $mes
 * @property int|null $dia
 * @property string $tipo
 * @property string $descripcion
 * @property bool $es_recurrente
 * @property bool $activo
 */
class DiasFeriadosModel extends Model
{
    /** @var string */
    protected $table = 'dias_feriados';

    /** @var string */
    protected $primaryKey = 'feriado_id';

    /** @var string */
    protected $keyType = 'int';

    /** @var bool */
    public $incrementing = true;

    /** @var bool */
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'fecha',
        'mes',
        'dia',
        'tipo',
        'descripcion',
        'es_recurrente',
        'activo',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'feriado_id' => 'integer',
        'fecha' => 'date:Y-m-d',
        'mes' => 'integer',
        'dia' => 'integer',
        'tipo' => 'string',
        'descripcion' => 'string',
        'es_recurrente' => 'boolean',
        'activo' => 'boolean',
    ];
}

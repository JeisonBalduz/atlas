<?php

declare(strict_types=1);

namespace App\Model\Catalogos;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo Eloquent de la tabla `parametros_sistema`.
 *
 * @property int $parametro_id
 * @property string $clave
 * @property string $nombre
 * @property string $valor
 * @property string|null $descripcion
 */
class ParametroSistemaModel extends Model
{
    /** @var string */
    protected $table = 'parametros_sistema';

    /** @var string */
    protected $primaryKey = 'parametro_id';

    /** @var string */
    protected $keyType = 'int';

    /** @var bool */
    public $incrementing = true;

    /** @var bool */
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'clave',
        'nombre',
        'valor',
        'descripcion',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'parametro_id' => 'integer',
        'clave' => 'string',
        'nombre' => 'string',
        'valor' => 'string',
        'descripcion' => 'string',
    ];
}

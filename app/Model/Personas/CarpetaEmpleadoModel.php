<?php

declare(strict_types=1);

namespace App\Model\Personas;

use App\Model\Seguridad\UsuariosModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo Eloquent de la tabla `carpeta_empleado` (agrupación de carpetas de trabajadores en Vista General).
 *
 * @property int $carpeta_empleado_id
 * @property int $carpeta_id
 * @property int $empleado_id
 * @property int $orden
 * @property int|null $asignado_por_usuario_id
 * @property \Carbon\CarbonImmutable|null $fecha_asignacion
 */
class CarpetaEmpleadoModel extends Model
{
    /** @var string */
    protected $table = 'carpeta_empleado';

    /** @var string */
    protected $primaryKey = 'carpeta_empleado_id';

    /** @var string */
    protected $keyType = 'int';

    /** @var bool */
    public $incrementing = true;

    /** @var bool */
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'carpeta_id',
        'empleado_id',
        'orden',
        'asignado_por_usuario_id',
        'fecha_asignacion',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'carpeta_empleado_id' => 'integer',
        'carpeta_id' => 'integer',
        'empleado_id' => 'integer',
        'orden' => 'integer',
        'asignado_por_usuario_id' => 'integer',
        'fecha_asignacion' => 'immutable_datetime',
    ];

    /**
     * @return BelongsTo<CarpetaArchivoModel, $this>
     */
    public function carpeta(): BelongsTo
    {
        return $this->belongsTo(CarpetaArchivoModel::class, 'carpeta_id', 'carpeta_id');
    }

    /**
     * @return BelongsTo<EmpleadosModel, $this>
     */
    public function empleado(): BelongsTo
    {
        return $this->belongsTo(EmpleadosModel::class, 'empleado_id', 'empleado_id');
    }

    /**
     * @return BelongsTo<UsuariosModel, $this>
     */
    public function asignador(): BelongsTo
    {
        return $this->belongsTo(UsuariosModel::class, 'asignado_por_usuario_id', 'usuario_id');
    }
}

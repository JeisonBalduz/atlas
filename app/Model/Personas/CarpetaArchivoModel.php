<?php

declare(strict_types=1);

namespace App\Model\Personas;

use App\Model\Seguridad\UsuariosModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modelo Eloquent de la tabla `carpetas_archivo`.
 *
 * @property int $carpeta_id
 * @property string $nombre
 * @property string $ambito
 * @property int|null $empleado_id
 * @property int|null $carpeta_padre_id
 * @property string $color
 * @property int|null $creado_por_usuario_id
 * @property int|null $actualizado_por_usuario_id
 * @property \Carbon\CarbonImmutable|null $fecha_creacion
 * @property \Carbon\CarbonImmutable|null $fecha_actualizacion
 */
class CarpetaArchivoModel extends Model
{
    /** @var string */
    protected $table = 'carpetas_archivo';

    /** @var string */
    protected $primaryKey = 'carpeta_id';

    /** @var string */
    protected $keyType = 'int';

    /** @var bool */
    public $incrementing = true;

    /** @var bool */
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'nombre',
        'ambito',
        'empleado_id',
        'carpeta_padre_id',
        'color',
        'creado_por_usuario_id',
        'actualizado_por_usuario_id',
        'fecha_creacion',
        'fecha_actualizacion',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'carpeta_id' => 'integer',
        'nombre' => 'string',
        'ambito' => 'string',
        'empleado_id' => 'integer',
        'carpeta_padre_id' => 'integer',
        'color' => 'string',
        'creado_por_usuario_id' => 'integer',
        'actualizado_por_usuario_id' => 'integer',
        'fecha_creacion' => 'immutable_datetime',
        'fecha_actualizacion' => 'immutable_datetime',
    ];

    /**
     * @return BelongsTo<CarpetaArchivoModel, $this>
     */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'carpeta_padre_id', 'carpeta_id');
    }

    /**
     * @return HasMany<CarpetaArchivoModel, $this>
     */
    public function subcarpetas(): HasMany
    {
        return $this->hasMany(self::class, 'carpeta_padre_id', 'carpeta_id');
    }

    /**
     * @return BelongsTo<EmpleadosModel, $this>
     */
    public function empleado(): BelongsTo
    {
        return $this->belongsTo(EmpleadosModel::class, 'empleado_id', 'empleado_id');
    }

    /**
     * @return HasMany<CarpetaEmpleadoModel, $this>
     */
    public function asignacionesEmpleados(): HasMany
    {
        return $this->hasMany(CarpetaEmpleadoModel::class, 'carpeta_id', 'carpeta_id');
    }

    /**
     * @return HasMany<DocumentosModel, $this>
     */
    public function documentos(): HasMany
    {
        return $this->hasMany(DocumentosModel::class, 'carpeta_id', 'carpeta_id');
    }

    /**
     * @return BelongsTo<UsuariosModel, $this>
     */
    public function creador(): BelongsTo
    {
        return $this->belongsTo(UsuariosModel::class, 'creado_por_usuario_id', 'usuario_id');
    }

    /**
     * @return BelongsTo<UsuariosModel, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(UsuariosModel::class, 'actualizado_por_usuario_id', 'usuario_id');
    }
}

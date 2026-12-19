<?php

declare(strict_types=1);

namespace App\Model\Movimientos;

use App\Model\Personas\EmpleadosModel;
use App\Model\Seguridad\UsuariosModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo Eloquent inmutable de la tabla `public.historial_movimientos_empleado`.
 *
 * @property int $historial_movimiento_id
 * @property string $modulo
 * @property string $entidad_tabla
 * @property int $entidad_id
 * @property int|null $empleado_id
 * @property int|null $ingreso_postulante_id
 * @property string $accion
 * @property string|null $estatus_anterior
 * @property string $estatus_nuevo
 * @property string|null $motivo_detalle
 * @property array<string, mixed>|null $datos_extra
 * @property int|null $usuario_id
 * @property \Carbon\CarbonImmutable $fecha_evento
 */
class HistorialMovimientoEmpleadoModel extends Model
{
    public const MODULO_INGRESO = 'INGRESO';
    public const MODULO_EGRESO = 'EGRESO';
    public const MODULO_TRASLADO = 'TRASLADO';
    public const MODULO_JUBILACION = 'JUBILACION';

    /** @var list<string> */
    public const MODULOS_VALIDOS = [
        self::MODULO_INGRESO,
        self::MODULO_EGRESO,
        self::MODULO_TRASLADO,
        self::MODULO_JUBILACION,
    ];

    /** @var string */
    protected $table = 'historial_movimientos_empleado';

    /** @var string */
    protected $primaryKey = 'historial_movimiento_id';

    /** @var string */
    protected $keyType = 'int';

    /** @var bool */
    public $incrementing = true;

    /** @var bool */
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'modulo',
        'entidad_tabla',
        'entidad_id',
        'empleado_id',
        'ingreso_postulante_id',
        'accion',
        'estatus_anterior',
        'estatus_nuevo',
        'motivo_detalle',
        'datos_extra',
        'usuario_id',
        'fecha_evento',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'historial_movimiento_id' => 'integer',
        'modulo' => 'string',
        'entidad_tabla' => 'string',
        'entidad_id' => 'integer',
        'empleado_id' => 'integer',
        'ingreso_postulante_id' => 'integer',
        'accion' => 'string',
        'estatus_anterior' => 'string',
        'estatus_nuevo' => 'string',
        'motivo_detalle' => 'string',
        'datos_extra' => 'array',
        'usuario_id' => 'integer',
        'fecha_evento' => 'immutable_datetime',
    ];

    /**
     * @return BelongsTo<EmpleadosModel, $this>
     */
    public function empleado(): BelongsTo
    {
        return $this->belongsTo(EmpleadosModel::class, 'empleado_id', 'empleado_id');
    }

    /**
     * @return BelongsTo<IngresoPostulanteModel, $this>
     */
    public function postulante(): BelongsTo
    {
        return $this->belongsTo(IngresoPostulanteModel::class, 'ingreso_postulante_id', 'ingreso_postulante_id');
    }

    /**
     * @return BelongsTo<UsuariosModel, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(UsuariosModel::class, 'usuario_id', 'usuario_id');
    }
}

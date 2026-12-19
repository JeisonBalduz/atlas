<?php

declare(strict_types=1);

namespace App\Model\Movimientos;

use App\Model\Catalogos\DepartamentosModel;
use App\Model\Catalogos\DependenciasModel;
use App\Model\Personas\DocumentosModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo Eloquent de la tabla `detalle_traslado`.
 *
 * @property int $dttraslado_id
 * @property int $dtmovimiento_id
 * @property int $departamento_actual_id
 * @property int $departamento_destino_id
 * @property int $dependencia_actual_id
 * @property int $dependencia_destino_id
 * @property string $motivo_traslado
 * @property \Illuminate\Support\Carbon $fecha_notificacion
 * @property \Illuminate\Support\Carbon|null $fecha_efectiva
 * @property string $tipo_traslado
 * @property string|null $ente_externo
 * @property \Illuminate\Support\Carbon|null $fecha_fin_comision
 * @property string $numero_memorando
 * @property int|null $documento_id
 * @property string $estatus_traslado
 * @property int|null $usuario_registro_id
 * @property \Carbon\CarbonImmutable|null $creado_en
 */
class DetalleTrasladoModel extends Model
{
    public const TIPO_INTERNO_DEPARTAMENTO = 'INTERNO_DEPARTAMENTO';
    public const TIPO_OTRO_CENTRO_SEDE = 'OTRO_CENTRO_SEDE';
    public const TIPO_COMISION_SERVICIO = 'COMISION_SERVICIO';

    /** @var list<string> */
    public const TIPOS_VALIDOS = [
        self::TIPO_INTERNO_DEPARTAMENTO,
        self::TIPO_OTRO_CENTRO_SEDE,
        self::TIPO_COMISION_SERVICIO,
    ];

    public const ESTATUS_PENDIENTE = 'PENDIENTE';
    public const ESTATUS_EJECUTADO = 'EJECUTADO';
    public const ESTATUS_FINALIZADO = 'FINALIZADO';
    public const ESTATUS_ANULADO = 'ANULADO';

    /** @var list<string> */
    public const ESTATUS_VALIDOS = [
        self::ESTATUS_PENDIENTE,
        self::ESTATUS_EJECUTADO,
        self::ESTATUS_FINALIZADO,
        self::ESTATUS_ANULADO,
    ];

    /** @var string */
    protected $table = 'detalle_traslado';

    /** @var string */
    protected $primaryKey = 'dttraslado_id';

    /** @var string */
    protected $keyType = 'int';

    /** @var bool */
    public $incrementing = true;

    /** @var bool */
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'dtmovimiento_id',
        'departamento_actual_id',
        'departamento_destino_id',
        'dependencia_actual_id',
        'dependencia_destino_id',
        'motivo_traslado',
        'fecha_notificacion',
        'fecha_efectiva',
        'tipo_traslado',
        'ente_externo',
        'fecha_fin_comision',
        'numero_memorando',
        'documento_id',
        'estatus_traslado',
        'usuario_registro_id',
        'creado_en',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'dttraslado_id' => 'integer',
        'dtmovimiento_id' => 'integer',
        'departamento_actual_id' => 'integer',
        'departamento_destino_id' => 'integer',
        'dependencia_actual_id' => 'integer',
        'dependencia_destino_id' => 'integer',
        'motivo_traslado' => 'string',
        'fecha_notificacion' => 'date',
        'fecha_efectiva' => 'date',
        'tipo_traslado' => 'string',
        'ente_externo' => 'string',
        'fecha_fin_comision' => 'date',
        'numero_memorando' => 'string',
        'documento_id' => 'integer',
        'estatus_traslado' => 'string',
        'usuario_registro_id' => 'integer',
        'creado_en' => 'immutable_datetime',
    ];

    /**
     * @return BelongsTo<DetalleMovimientoModel, $this>
     */
    public function detalleMovimiento(): BelongsTo
    {
        return $this->belongsTo(DetalleMovimientoModel::class, 'dtmovimiento_id', 'dtmovimiento_id');
    }

    /**
     * @return BelongsTo<DepartamentosModel, $this>
     */
    public function departamentoActual(): BelongsTo
    {
        return $this->belongsTo(DepartamentosModel::class, 'departamento_actual_id', 'departamento_id');
    }

    /**
     * @return BelongsTo<DepartamentosModel, $this>
     */
    public function departamentoDestino(): BelongsTo
    {
        return $this->belongsTo(DepartamentosModel::class, 'departamento_destino_id', 'departamento_id');
    }

    /**
     * @return BelongsTo<DependenciasModel, $this>
     */
    public function dependenciaActual(): BelongsTo
    {
        return $this->belongsTo(DependenciasModel::class, 'dependencia_actual_id', 'dependencia_id');
    }

    /**
     * @return BelongsTo<DependenciasModel, $this>
     */
    public function dependenciaDestino(): BelongsTo
    {
        return $this->belongsTo(DependenciasModel::class, 'dependencia_destino_id', 'dependencia_id');
    }

    /**
     * @return BelongsTo<DocumentosModel, $this>
     */
    public function documento(): BelongsTo
    {
        return $this->belongsTo(DocumentosModel::class, 'documento_id', 'documentos_id');
    }
}

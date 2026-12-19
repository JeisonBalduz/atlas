<?php

declare(strict_types=1);

namespace App\Model\Movimientos;

use App\Model\Personas\DocumentosModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo Eloquent de la tabla `detalle_egreso`.
 *
 * @property int $dtegreso_id
 * @property int $dtmovimiento_id
 * @property \Illuminate\Support\Carbon $fecha_notificacion
 * @property string $num_resolucion_egreso
 * @property string|null $descripcion
 * @property int $tpegreso_id
 * @property \Illuminate\Support\Carbon $fecha
 * @property string $hora
 * @property string|null $categoria_egreso
 * @property string|null $subtipo_egreso
 * @property string $estatus_flujo
 * @property int|null $documento_principal_id
 * @property string|null $observacion_etapa
 * @property int|null $usuario_registro_id
 * @property \Carbon\CarbonImmutable|null $actualizado_en
 */
class DetalleEgresoModel extends Model
{
    public const CAT_JUBILACION = 'JUBILACION';
    public const CAT_PRESTACION_SERVICIOS = 'PRESTACION_SERVICIOS';
    public const CAT_PENSION = 'PENSION';
    public const CAT_FALLECIMIENTO = 'FALLECIMIENTO';

    /** @var list<string> */
    public const CATEGORIAS_VALIDAS = [
        self::CAT_JUBILACION,
        self::CAT_PRESTACION_SERVICIOS,
        self::CAT_PENSION,
        self::CAT_FALLECIMIENTO,
    ];

    public const ESTATUS_SOLICITUD = 'SOLICITUD';
    public const ESTATUS_REVISION_JEFA_RRHH = 'REVISION_JEFA_RRHH';
    public const ESTATUS_APROBACION_REGIONAL = 'APROBACION_REGIONAL';
    public const ESTATUS_CERRADO_ENVIADO_CARACAS = 'CERRADO_ENVIADO_CARACAS';
    public const ESTATUS_RECHAZADO = 'RECHAZADO';

    /** @var list<string> */
    public const ESTATUS_FLUJO_VALIDOS = [
        self::ESTATUS_SOLICITUD,
        self::ESTATUS_REVISION_JEFA_RRHH,
        self::ESTATUS_APROBACION_REGIONAL,
        self::ESTATUS_CERRADO_ENVIADO_CARACAS,
        self::ESTATUS_RECHAZADO,
    ];

    /** @var string */
    protected $table = 'detalle_egreso';

    /** @var string */
    protected $primaryKey = 'dtegreso_id';

    /** @var string */
    protected $keyType = 'int';

    /** @var bool */
    public $incrementing = true;

    /** @var bool */
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'dtmovimiento_id',
        'fecha_notificacion',
        'num_resolucion_egreso',
        'descripcion',
        'tpegreso_id',
        'fecha',
        'hora',
        'categoria_egreso',
        'subtipo_egreso',
        'estatus_flujo',
        'documento_principal_id',
        'observacion_etapa',
        'usuario_registro_id',
        'actualizado_en',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'dtegreso_id' => 'integer',
        'dtmovimiento_id' => 'integer',
        'fecha_notificacion' => 'date',
        'num_resolucion_egreso' => 'string',
        'descripcion' => 'string',
        'tpegreso_id' => 'integer',
        'fecha' => 'date',
        'hora' => 'string',
        'categoria_egreso' => 'string',
        'subtipo_egreso' => 'string',
        'estatus_flujo' => 'string',
        'documento_principal_id' => 'integer',
        'observacion_etapa' => 'string',
        'usuario_registro_id' => 'integer',
        'actualizado_en' => 'immutable_datetime',
    ];

    /**
     * @return BelongsTo<DetalleMovimientoModel, $this>
     */
    public function detalleMovimiento(): BelongsTo
    {
        return $this->belongsTo(DetalleMovimientoModel::class, 'dtmovimiento_id', 'dtmovimiento_id');
    }

    /**
     * @return BelongsTo<TipoEgresosModel, $this>
     */
    public function tipoEgreso(): BelongsTo
    {
        return $this->belongsTo(TipoEgresosModel::class, 'tpegreso_id', 'tpegreso_id');
    }

    /**
     * @return BelongsTo<DocumentosModel, $this>
     */
    public function documentoPrincipal(): BelongsTo
    {
        return $this->belongsTo(DocumentosModel::class, 'documento_principal_id', 'documentos_id');
    }
}

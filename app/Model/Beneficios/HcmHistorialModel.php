<?php

declare(strict_types=1);

namespace App\Model\Beneficios;

use App\Model\Personas\DocumentosModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\PersonasModel;
use App\Model\Seguridad\UsuariosModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo Eloquent inmutable de la tabla `public.hcm_historial`.
 *
 * @property int $hcm_historial_id
 * @property int $dthcm_id
 * @property int $empleado_id
 * @property int $persona_id
 * @property string|null $estatus_anterior
 * @property string $estatus_nuevo
 * @property string $accion
 * @property string|null $motivo
 * @property string|null $observaciones
 * @property int|null $documento_id
 * @property int|null $usuario_id
 * @property \Illuminate\Support\Carbon $fecha_evento
 */
class HcmHistorialModel extends Model
{
    public const ACCION_SOLICITUD_INCORPORACION = 'SOLICITUD_INCORPORACION';
    public const ACCION_APROBACION_CARACAS = 'APROBACION_CARACAS';
    public const ACCION_SOLICITUD_EXCLUSION = 'SOLICITUD_EXCLUSION';
    public const ACCION_CONFIRMACION_EXCLUSION_CARACAS = 'CONFIRMACION_EXCLUSION_CARACAS';
    public const ACCION_EXCLUSION_JUBILACION = 'EXCLUSION_JUBILACION';

    /** @var string */
    protected $table = 'hcm_historial';

    /** @var string */
    protected $primaryKey = 'hcm_historial_id';

    /** @var string */
    protected $keyType = 'int';

    /** @var bool */
    public $incrementing = true;

    /** @var bool */
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'dthcm_id',
        'empleado_id',
        'persona_id',
        'estatus_anterior',
        'estatus_nuevo',
        'accion',
        'motivo',
        'observaciones',
        'documento_id',
        'usuario_id',
        'fecha_evento',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'hcm_historial_id' => 'integer',
        'dthcm_id' => 'integer',
        'empleado_id' => 'integer',
        'persona_id' => 'integer',
        'estatus_anterior' => 'string',
        'estatus_nuevo' => 'string',
        'accion' => 'string',
        'motivo' => 'string',
        'observaciones' => 'string',
        'documento_id' => 'integer',
        'usuario_id' => 'integer',
        'fecha_evento' => 'datetime',
    ];

    /**
     * @return BelongsTo<DetalleHcmModel, $this>
     */
    public function detalleHcm(): BelongsTo
    {
        return $this->belongsTo(DetalleHcmModel::class, 'dthcm_id', 'dthcm_id');
    }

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
     * @return BelongsTo<DocumentosModel, $this>
     */
    public function documento(): BelongsTo
    {
        return $this->belongsTo(DocumentosModel::class, 'documento_id', 'documentos_id');
    }

    /**
     * @return BelongsTo<UsuariosModel, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(UsuariosModel::class, 'usuario_id', 'usuario_id');
    }
}

<?php

declare(strict_types=1);

namespace App\Model\Vacaciones;

use App\Model\Personas\EmpleadosModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modelo Eloquent de la tabla `solicitud_vacaciones`.
 *
 * Estatus de cada solicitud de vacaciones:
 * - 0 = Terminada
 * - 1 = Pendiente
 * - 2 = Aprobada por Talento Humano
 * - 3 = Negada por Talento Humano
 * - 4 = Aprobada por Gerencia
 * - 5 = Negada por Gerencia
 * - 6 = Reposo
 * - 7 = Suspendida
 *
 * @property int $solicitud_vacaciones_id
 * @property int $dias_solicitado
 * @property int $dias_afectados
 * @property \Illuminate\Support\Carbon $fecha_inicio
 * @property \Illuminate\Support\Carbon $fecha_final
 * @property int|null $estatus Estatus (0=Terminada, 1=Pendiente, 2=Aprobada TH, 3=Negada TH, 4=Aprobada Gerencia, 5=Negada Gerencia, 6=Reposo, 7=Suspendida)
 * @property int|null $empleado_id
 * @property bool|null $gerencia
 */
class SolicitudVacacionesModel extends Model
{
    public const ESTATUS_TERMINADA = 0;
    public const ESTATUS_PENDIENTE = 1;
    public const ESTATUS_APROBADA_TH = 2;
    public const ESTATUS_NEGADA_TH = 3;
    public const ESTATUS_APROBADA_GERENCIA = 4;
    public const ESTATUS_NEGADA_GERENCIA = 5;
    public const ESTATUS_REPOSO = 6;
    public const ESTATUS_SUSPENDIDA = 7;

    /**
     * Devuelve la etiqueta textual oficial asociada al código de estatus de la solicitud.
     */
    public static function etiquetaEstatus(int $codigo): string
    {
        return match ($codigo) {
            self::ESTATUS_TERMINADA => 'Terminado',
            self::ESTATUS_PENDIENTE => 'Pendiente',
            self::ESTATUS_APROBADA_TH => 'Aprobada por Talento Humano',
            self::ESTATUS_NEGADA_TH => 'Negada por Talento Humano',
            self::ESTATUS_APROBADA_GERENCIA => 'Aprobada por Gerencia',
            self::ESTATUS_NEGADA_GERENCIA => 'Negada por Gerencia',
            self::ESTATUS_REPOSO => 'Reposo',
            self::ESTATUS_SUSPENDIDA => 'Suspendida',
            default => 'Desconocido',
        };
    }

    /** @var string */
    protected $table = 'solicitud_vacaciones';

    /** @var string */
    protected $primaryKey = 'solicitud_vacaciones_id';

    /** @var string */
    protected $keyType = 'int';

    /** @var bool */
    public $incrementing = true;

    /** @var bool */
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'dias_solicitado',
        'dias_afectados',
        'fecha_inicio',
        'fecha_final',
        'estatus',
        'empleado_id',
        'gerencia',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'solicitud_vacaciones_id' => 'integer',
        'dias_solicitado' => 'integer',
        'dias_afectados' => 'integer',
        'fecha_inicio' => 'date',
        'fecha_final' => 'date',
        'estatus' => 'integer',
        'empleado_id' => 'integer',
        'gerencia' => 'boolean',
    ];

    /**
     * @return BelongsTo<EmpleadosModel, $this>
     */
    public function empleado(): BelongsTo
    {
        return $this->belongsTo(EmpleadosModel::class, 'empleado_id', 'empleado_id');
    }

    /**
     * @return HasMany<DetalleVacacionesModel, $this>
     */
    public function detallesVacaciones(): HasMany
    {
        return $this->hasMany(DetalleVacacionesModel::class, 'solicitud_vacaciones_id', 'solicitud_vacaciones_id');
    }

    /**
     * @return HasMany<HistorialVacacionesModel, $this>
     */
    public function historialVacaciones(): HasMany
    {
        return $this->hasMany(HistorialVacacionesModel::class, 'solicitud_vacaciones_id', 'solicitud_vacaciones_id');
    }

    /**
     * @return HasMany<DetalleSolicitudReposoModel, $this>
     */
    public function detallesSolicitudReposo(): HasMany
    {
        return $this->hasMany(DetalleSolicitudReposoModel::class, 'solicitud_vacaciones_id', 'solicitud_vacaciones_id');
    }
}

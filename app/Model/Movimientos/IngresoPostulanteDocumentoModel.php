<?php

declare(strict_types=1);

namespace App\Model\Movimientos;

use App\Model\Catalogos\TipoDocumentosModel;
use App\Model\Personas\DocumentosModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modelo Eloquent de la tabla `public.ingresos_postulantes_documentos`.
 *
 * @property int $ingreso_doc_id
 * @property int $ingreso_postulante_id
 * @property int $tipo_documento_id
 * @property string $categoria
 * @property string|null $etiqueta_detalle
 * @property string $ruta
 * @property string $nombre_original
 * @property int $tamano
 * @property string $formato
 * @property int|null $documento_id
 * @property int|null $usuario_subida_id
 * @property \Carbon\CarbonImmutable $fecha_subida
 */
class IngresoPostulanteDocumentoModel extends Model
{
    public const CAT_TITULO = 'TITULO';
    public const CAT_CURSO = 'CURSO';
    public const CAT_RECAUDO_BASE = 'RECAUDO_BASE';
    public const CAT_NOTIFICACION = 'NOTIFICACION';
    public const CAT_CONTRATO = 'CONTRATO';

    /** @var string */
    protected $table = 'ingresos_postulantes_documentos';

    /** @var string */
    protected $primaryKey = 'ingreso_doc_id';

    /** @var string */
    protected $keyType = 'int';

    /** @var bool */
    public $incrementing = true;

    /** @var bool */
    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'ingreso_postulante_id',
        'tipo_documento_id',
        'categoria',
        'etiqueta_detalle',
        'ruta',
        'nombre_original',
        'tamano',
        'formato',
        'documento_id',
        'usuario_subida_id',
        'fecha_subida',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'ingreso_doc_id' => 'integer',
        'ingreso_postulante_id' => 'integer',
        'tipo_documento_id' => 'integer',
        'categoria' => 'string',
        'etiqueta_detalle' => 'string',
        'ruta' => 'string',
        'nombre_original' => 'string',
        'tamano' => 'integer',
        'formato' => 'string',
        'documento_id' => 'integer',
        'usuario_subida_id' => 'integer',
        'fecha_subida' => 'immutable_datetime',
    ];

    /**
     * @return BelongsTo<IngresoPostulanteModel, $this>
     */
    public function postulante(): BelongsTo
    {
        return $this->belongsTo(IngresoPostulanteModel::class, 'ingreso_postulante_id', 'ingreso_postulante_id');
    }

    /**
     * @return BelongsTo<TipoDocumentosModel, $this>
     */
    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumentosModel::class, 'tipo_documento_id', 'tpdocumentos_id');
    }

    /**
     * @return BelongsTo<DocumentosModel, $this>
     */
    public function documentoExpediente(): BelongsTo
    {
        return $this->belongsTo(DocumentosModel::class, 'documento_id', 'documentos_id');
    }
}

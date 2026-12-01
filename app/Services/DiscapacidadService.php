<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\LimpiarInputs;
use App\Http\ValidadorDiscapacidadHttp;
use App\Model\Beneficios\DetalleDiscapacidadModel;
use InvalidArgumentException;

/**
 * Servicio centralizado para validar, crear/actualizar registros de discapacidad y adjuntar certificado CONAPDIS.
 */
final class DiscapacidadService
{
    private ValidadorDiscapacidadHttp $validador;

    public function __construct(
        ?ValidadorDiscapacidadHttp $validador = null,
        private ?GestorDocumentos $gestorDocumentos = null,
    ) {
        $this->validador = $validador ?? new ValidadorDiscapacidadHttp();
    }

    /**
     * Valida los datos de discapacidad solo cuando el flag (`discapacidad_activa` o `tiene_discapacidad`) está activo.
     *
     * @return array{datos?: array<string, mixed>, error?: string}
     */
    public function validarDatosOpcional(
        LimpiarInputs $input,
        string $campoBandera = 'tiene_discapacidad',
        string $rolPorDefecto = 'Familiar',
        bool $requiereEntidadExplicita = false,
    ): array {
        if ((string) $input->get($campoBandera, '0') !== '1') {
            return [];
        }

        try {
            $datosValidados = $this->validador->validarConOpciones(
                $input->todo(),
                $rolPorDefecto,
                $requiereEntidadExplicita
            );

            return ['datos' => $datosValidados];
        } catch (InvalidArgumentException $excepcion) {
            return ['error' => $excepcion->getMessage()];
        }
    }

    /**
     * Valida de forma obligatoria los datos enviados desde el modal de asignación rápida de discapacidad.
     *
     * @return array<string, mixed>
     */
    public function validarParaAsignacionDirecta(LimpiarInputs $input, string $rolPorDefecto): array
    {
        return $this->validador->validarConOpciones($input->todo(), $rolPorDefecto, false);
    }

    /**
     * Crea o actualiza el registro de discapacidad en `detalle_discapacidad` para cualquier persona.
     *
     * @param array<string, mixed> $datos
     * @return array{detalle: DetalleDiscapacidadModel, creado: bool}
     */
    public function guardarParaPersona(int $personaId, array $datos): array
    {
        $detalleId = (int) ($datos['dt_discapacidad_id'] ?? 0);
        unset($datos['dt_discapacidad_id']);

        $existente = $detalleId > 0
            ? DetalleDiscapacidadModel::query()
                ->where('dt_discapacidad_id', $detalleId)
                ->where('persona_id', $personaId)
                ->first()
            : DetalleDiscapacidadModel::query()
                ->where('persona_id', $personaId)
                ->orderByDesc('dt_discapacidad_id')
                ->first();

        if ($existente instanceof DetalleDiscapacidadModel) {
            $existente->fill($datos);
            $existente->save();

            return ['detalle' => $existente, 'creado' => false];
        }

        $creado = DetalleDiscapacidadModel::query()->create(array_merge(['persona_id' => $personaId], $datos));

        return ['detalle' => $creado, 'creado' => true];
    }

    /**
     * Guarda o actualiza la discapacidad y adjunta el soporte documental opcional (tipo 10) en una operación unificada.
     *
     * @param array<string, mixed>|null $archivoSubido
     * @return array{dt_discapacidad_id: int, persona_id: int, documento_id: int|null, creado: bool}
     */
    public function asignarConDocumento(
        int $personaId,
        int $empleadoId,
        ?int $familiaId,
        LimpiarInputs $input,
        ?array $archivoSubido = null,
        string $rolPorDefecto = 'Trabajador',
    ): array {
        $datosValidados = $this->validarParaAsignacionDirecta($input, $rolPorDefecto);
        $resultado = $this->guardarParaPersona($personaId, $datosValidados);

        $documentoId = null;
        if (
            $this->gestorDocumentos !== null
            && is_array($archivoSubido)
            && ($archivoSubido['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ) {
            $documento = $this->gestorDocumentos->subir($archivoSubido, 10, $empleadoId, $familiaId);
            $documentoId = (int) $documento->documentos_id;
        }

        return [
            'dt_discapacidad_id' => (int) $resultado['detalle']->dt_discapacidad_id,
            'persona_id' => $personaId,
            'documento_id' => $documentoId,
            'creado' => $resultado['creado'],
        ];
    }
}

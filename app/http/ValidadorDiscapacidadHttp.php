<?php

declare(strict_types=1);

namespace App\Http;

use App\Interfaces\ValidadorEntradaInterface;
use App\Model\Beneficios\GradoDiscapacidadModel;
use InvalidArgumentException;

/**
 * Validador HTTP unificado para asignación/actualización de discapacidad y carnet CONAPDIS.
 */
final class ValidadorDiscapacidadHttp implements ValidadorEntradaInterface
{
    /**
     * @param array<string, mixed> $datosEntrada
     * @return array{
     *     dt_discapacidad_id: int,
     *     dirigido: string,
     *     grado_discapacidad_id: int,
     *     numero_carnet: string,
     *     entidad_emisora: string,
     *     descripcion: string|null,
     *     fecha_emision_carnet: string,
     *     fecha_vencimiento_carnet: string
     * }
     */
    public function validar(array $datosEntrada): array
    {
        return $this->validarConOpciones($datosEntrada);
    }

    /**
     * @param array<string, mixed> $datosEntrada
     * @return array{
     *     dt_discapacidad_id: int,
     *     dirigido: string,
     *     grado_discapacidad_id: int,
     *     numero_carnet: string,
     *     entidad_emisora: string,
     *     descripcion: string|null,
     *     fecha_emision_carnet: string,
     *     fecha_vencimiento_carnet: string
     * }
     */
    public function validarConOpciones(
        array $datosEntrada,
        string $rolPorDefecto = 'Familiar',
        bool $requiereEntidadExplicita = false,
    ): array {
        $input = LimpiarInputs::desdeArray($datosEntrada);

        $gradoId = $input->entero('grado_discapacidad_id', 0);
        if ($gradoId <= 0 || !GradoDiscapacidadModel::query()->whereKey($gradoId)->exists()) {
            throw new InvalidArgumentException('Debe seleccionar un grado de discapacidad válido.', 422);
        }

        $numeroCarnet = $input->cadena('numero_carnet');
        if ($numeroCarnet === '') {
            throw new InvalidArgumentException('El número de carnet CONAPDIS es obligatorio.', 422);
        }

        $entidadCruda = $input->cadena('entidad_emisora');
        if ($requiereEntidadExplicita && $entidadCruda === '') {
            throw new InvalidArgumentException('La entidad emisora del carnet de discapacidad es obligatoria.', 422);
        }
        $entidadEmisora = $entidadCruda !== '' ? $entidadCruda : 'CONAPDIS';

        $tipoNombre = $input->cadena('tipo_discapacidad');
        if ($tipoNombre === '') {
            $tipoNombre = $input->cadena('dirigido');
        }

        $descripcion = $input->cadena('descripcion_discapacidad');
        if ($descripcion === '') {
            $descripcion = $input->cadena('descripcion');
        }

        $emisionCruda = $input->cadena('fecha_emision_carnet');
        $vencimientoCruda = $input->cadena('fecha_vencimiento_carnet');

        $fechaEmision = $emisionCruda !== '' ? $input->fechaIso('fecha_emision_carnet') : date('Y-m-d');
        $fechaVencimiento = $vencimientoCruda !== ''
            ? $input->fechaIso('fecha_vencimiento_carnet')
            : date('Y-m-d', strtotime('+5 years'));

        if ($fechaEmision === null) {
            throw new InvalidArgumentException('La fecha de emisión del carnet no tiene un formato válido.', 422);
        }
        if ($fechaVencimiento === null) {
            throw new InvalidArgumentException('La fecha de vencimiento del carnet no tiene un formato válido.', 422);
        }
        if ($fechaVencimiento < $fechaEmision) {
            throw new InvalidArgumentException('La fecha de vencimiento del carnet no puede ser menor que la fecha de emisión.', 422);
        }

        return [
            'dt_discapacidad_id' => $input->entero('dt_discapacidad_id', 0),
            'grado_discapacidad_id' => $gradoId,
            'numero_carnet' => mb_substr($numeroCarnet, 0, 30, 'UTF-8'),
            'entidad_emisora' => mb_substr($entidadEmisora, 0, 100, 'UTF-8'),
            'descripcion' => $descripcion !== '' ? mb_substr($descripcion, 0, 255, 'UTF-8') : null,
            'dirigido' => $tipoNombre !== '' ? mb_substr($tipoNombre, 0, 30, 'UTF-8') : $rolPorDefecto,
            'fecha_emision_carnet' => $fechaEmision,
            'fecha_vencimiento_carnet' => $fechaVencimiento,
        ];
    }
}

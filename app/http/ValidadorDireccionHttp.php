<?php

declare(strict_types=1);

namespace App\Http;

use App\Interfaces\ValidadorEntradaInterface;
use App\Model\Personas\DireccionModel;
use App\Utils\PatronesValidacion;
use InvalidArgumentException;

/**
 * Validador HTTP unificado para direcciones residenciales (`Casa` o `Departamento`).
 */
final class ValidadorDireccionHttp implements ValidadorEntradaInterface
{
    /** @var list<string> */
    private const TIPOS_VIVIENDA = ['Casa', 'Departamento'];

    /**
     * @param array<string, mixed> $datosEntrada
     * @return array<string, mixed>
     */
    public function validar(array $datosEntrada): array
    {
        return $this->validarConModelo($datosEntrada, null);
    }

    /**
     * Valida la dirección considerando una dirección previa opcional durante la edición.
     *
     * @param array<string, mixed> $datosEntrada
     * @return array{datos?: array<string, mixed>}
     */
    public function validarConModelo(array $datosEntrada, ?DireccionModel $dirActual = null): array
    {
        $input = LimpiarInputs::desdeArray($datosEntrada);

        $hayCamposDireccion = $input->get('vivienda') !== null
            || $input->get('calle') !== null
            || $input->get('nombre_urb') !== null
            || $input->get('piso_edificio') !== null
            || $input->get('numero_vivienda') !== null
            || $input->get('descripcion') !== null;

        if (!$hayCamposDireccion) {
            if ($dirActual === null) {
                return [];
            }

            return [
                'datos' => [
                    'vivienda' => substr((string) $dirActual->vivienda, 0, 30),
                    'calle' => substr((string) $dirActual->calle, 0, 30),
                    'nombre_urb' => substr((string) $dirActual->nombre_urb, 0, 100),
                    'piso_edificio' => substr((string) $dirActual->piso_edificio, 0, 10),
                    'numero_vivienda' => substr((string) $dirActual->numero_vivienda, 0, 10),
                    'descripcion' => $dirActual->descripcion !== null ? substr((string) $dirActual->descripcion, 0, 255) : null,
                ],
            ];
        }

        $vivienda = trim((string) $input->get('vivienda', $dirActual?->vivienda ?? ''));
        if (!in_array($vivienda, self::TIPOS_VIVIENDA, true)) {
            throw new InvalidArgumentException('El tipo de vivienda debe ser Casa o Departamento.', 422);
        }

        $calle = trim((string) $input->get('calle', $dirActual?->calle ?? ''));
        if ($calle === '' || preg_match(PatronesValidacion::TEXTO_NUMEROS, $calle) !== 1) {
            throw new InvalidArgumentException('La Calle / Avenida es obligatoria y solo permite texto y números.', 422);
        }

        $numeroVivienda = trim((string) $input->get('numero_vivienda', $dirActual?->numero_vivienda ?? ''));
        if ($numeroVivienda === '' || preg_match(PatronesValidacion::DIRECCION_BASICA, $numeroVivienda) !== 1) {
            throw new InvalidArgumentException('El Número de vivienda es obligatorio y solo permite texto y números.', 422);
        }

        $esDepartamento = $vivienda === 'Departamento';
        $nombreUrb = trim((string) $input->get('nombre_urb', $esDepartamento ? ($dirActual?->nombre_urb ?? '') : ''));
        $pisoEdificio = trim((string) $input->get('piso_edificio', $esDepartamento ? ($dirActual?->piso_edificio ?? '') : ''));

        if ($esDepartamento) {
            if ($nombreUrb === '' || preg_match(PatronesValidacion::SOLO_TEXTO, $nombreUrb) !== 1) {
                throw new InvalidArgumentException('El Nombre de la urbanización es obligatorio para Departamento y solo permite texto.', 422);
            }
            if ($pisoEdificio === '' || preg_match(PatronesValidacion::TEXTO_NUMEROS, $pisoEdificio) !== 1) {
                throw new InvalidArgumentException('El Piso / Edificio es obligatorio para Departamento y solo permite texto y números.', 422);
            }
        } else {
            if ($nombreUrb !== '' && strtoupper($nombreUrb) !== 'N/A' && preg_match(PatronesValidacion::SOLO_TEXTO, $nombreUrb) !== 1) {
                throw new InvalidArgumentException('La Urbanización / Sector solo permite texto.', 422);
            }
            $nombreUrb = $nombreUrb !== '' ? $nombreUrb : 'N/A';
            $pisoEdificio = 'N/A';
        }

        $descripcion = trim((string) $input->get('descripcion', (string) ($dirActual?->descripcion ?? '')));
        if ($descripcion !== '' && preg_match(PatronesValidacion::TEXTO_NUMEROS, $descripcion) !== 1) {
            throw new InvalidArgumentException('El Punto de referencia / Descripción solo permite texto.', 422);
        }

        return [
            'datos' => [
                'vivienda' => substr($vivienda, 0, 30),
                'calle' => substr($calle, 0, 30),
                'nombre_urb' => substr($nombreUrb, 0, 100),
                'piso_edificio' => substr($pisoEdificio, 0, 10),
                'numero_vivienda' => substr($numeroVivienda, 0, 10),
                'descripcion' => $descripcion !== '' ? substr($descripcion, 0, 255) : null,
            ],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Interfaces;

/**
 * Contrato común para validadores HTTP especializados en peticiones del sistema Atlas.
 */
interface ValidadorEntradaInterface
{
    /**
     * Valida y normaliza el arreglo de datos de entrada o lanza InvalidArgumentException (HTTP 422).
     *
     * @param array<string, mixed> $datosEntrada
     * @return array<string, mixed>
     */
    public function validar(array $datosEntrada): array;
}

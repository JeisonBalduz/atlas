<?php

declare(strict_types=1);

namespace App\Utils;

use DateTimeInterface;
use InvalidArgumentException;

/**
 * Utilidad centralizada para normalización, formateo y validación de rangos de fechas.
 */
final class FechaHelper
{
    /**
     * Normaliza una fecha (DateTimeInterface o cadena) al formato ISO `YYYY-MM-DD`.
     */
    public static function aIso(mixed $fecha): string
    {
        if ($fecha instanceof DateTimeInterface) {
            return $fecha->format('Y-m-d');
        }

        return substr(trim((string) ($fecha ?? '')), 0, 10);
    }

    /**
     * Convierte una fecha a formato visual (por defecto `DD-MM-YYYY`).
     */
    public static function aVisual(mixed $fecha, string $formato = 'd-m-Y'): string
    {
        if ($fecha instanceof DateTimeInterface) {
            return $fecha->format($formato);
        }

        $fechaIso = self::aIso($fecha);
        if ($fechaIso === '') {
            return '';
        }

        $marcaTiempo = strtotime($fechaIso);
        return $marcaTiempo !== false ? date($formato, $marcaTiempo) : $fechaIso;
    }

    /**
     * Valida un rango de fechas ISO (`YYYY-MM-DD`) asegurando que `fecha_fin >= fecha_inicio`.
     *
     * @return array{fecha_inicio: ?string, fecha_fin: ?string}
     */
    public static function validarRango(?string $fechaInicio, ?string $fechaFin, bool $obligatorio = false): array
    {
        $inicio = self::aIso($fechaInicio);
        $fin = self::aIso($fechaFin);

        if ($inicio === '' && $fin === '') {
            if ($obligatorio) {
                throw new InvalidArgumentException('Debes indicar fechas válidas de inicio y fin.', 422);
            }

            return ['fecha_inicio' => null, 'fecha_fin' => null];
        }

        if (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $inicio)
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fin)
        ) {
            throw new InvalidArgumentException('Debes indicar fechas válidas de inicio y fin (YYYY-MM-DD).', 422);
        }

        if ($fin < $inicio) {
            throw new InvalidArgumentException('La fecha fin no puede ser menor que la fecha de inicio.', 422);
        }

        return ['fecha_inicio' => $inicio, 'fecha_fin' => $fin];
    }
}

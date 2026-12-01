<?php

declare(strict_types=1);

namespace App\Http;

use App\Interfaces\ValidadorEntradaInterface;
use InvalidArgumentException;

/**
 * Validador HTTP para listas de teléfonos de contacto y control de un máximo de 1 teléfono de emergencia.
 */
final class ValidadorTelefonoHttp implements ValidadorEntradaInterface
{
    private const OPERADORAS_VALIDAS = ['0412', '0416', '0424', '0422', '0414', '0243'];

    /**
     * @param array<string, mixed> $datosEntrada
     * @return list<array{numero: string, emergencia: bool}>
     */
    public function validar(array $datosEntrada): array
    {
        $numerosRaw = $datosEntrada['telefonos_numero'] ?? null;
        $operadorasRaw = $datosEntrada['telefonos_operadora'] ?? null;
        $digitosRaw = $datosEntrada['telefonos_digitos'] ?? null;
        $emergenciaRaw = $datosEntrada['telefonos_emergencia'] ?? [];

        $lista = [];
        if (is_array($operadorasRaw) && is_array($digitosRaw)) {
            $cantidad = max(count($operadorasRaw), count($digitosRaw));
            for ($indiceTelefono = 0; $indiceTelefono < $cantidad; $indiceTelefono++) {
                $operadora = trim((string) ($operadorasRaw[$indiceTelefono] ?? ''));
                $digitos = preg_replace('/\D+/', '', (string) ($digitosRaw[$indiceTelefono] ?? '')) ?? '';
                if ($operadora === '' && $digitos === '') {
                    continue;
                }
                if (!in_array($operadora, self::OPERADORAS_VALIDAS, true) || strlen($digitos) !== 7) {
                    throw new InvalidArgumentException('Cada teléfono debe usar una operadora válida y 7 dígitos.', 422);
                }

                $esEmergencia = isset($emergenciaRaw[$indiceTelefono])
                    && in_array((string) $emergenciaRaw[$indiceTelefono], ['1', 'true', 'on'], true);

                $lista[] = [
                    'numero' => "{$operadora}-{$digitos}",
                    'emergencia' => $esEmergencia,
                ];
            }
        } elseif (is_array($numerosRaw)) {
            foreach ($numerosRaw as $indiceTelefono => $valorNumero) {
                $texto = trim((string) $valorNumero);
                if ($texto === '') {
                    continue;
                }
                $digitosSolo = preg_replace('/\D+/', '', $texto) ?? '';
                if (strlen($digitosSolo) !== 11) {
                    throw new InvalidArgumentException('Cada teléfono debe contener exactamente 11 dígitos con código de área válido.', 422);
                }
                $prefijo = substr($digitosSolo, 0, 4);
                $cuerpo = substr($digitosSolo, 4, 7);
                if (!in_array($prefijo, self::OPERADORAS_VALIDAS, true)) {
                    throw new InvalidArgumentException('Selecciona una operadora válida: 0412, 0416, 0424, 0422, 0414 o 0243.', 422);
                }

                $esEmergencia = isset($emergenciaRaw[$indiceTelefono])
                    && in_array((string) $emergenciaRaw[$indiceTelefono], ['1', 'true', 'on'], true);

                $lista[] = [
                    'numero' => "{$prefijo}-{$cuerpo}",
                    'emergencia' => $esEmergencia,
                ];
            }
        }

        if ($lista === []) {
            throw new InvalidArgumentException('Debes registrar al menos un teléfono de contacto válido.', 422);
        }

        $totalEmergencias = count(array_filter($lista, static fn (array $item): bool => $item['emergencia']));
        if ($totalEmergencias > 1) {
            throw new InvalidArgumentException('Solo puedes designar 1 teléfono de emergencia.', 422);
        }

        return $lista;
    }
}

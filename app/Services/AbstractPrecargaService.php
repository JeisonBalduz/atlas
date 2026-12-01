<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Capsule\Manager as DB;

/**
 * Clase base abstracta para centralizar el manejo de lotes de precarga masiva
 * (normalización de excluidos, procesamiento en bloques de 500 IDs y transacciones).
 * Mantiene constructor sin argumentos obligatorios para compatibilidad con Dice (`services.php`).
 */
abstract class AbstractPrecargaService extends BaseVistaService
{
    /**
     * Normaliza un arreglo mixto de identificadores excluidos hacia una lista única de enteros positivos.
     *
     * @param list<int|string> $idsCrudos
     * @return list<int>
     */
    protected function normalizarIdsExcluidos(array $idsCrudos): array
    {
        $idsLimpios = array_map('intval', $idsCrudos);
        $idsPositivos = array_filter(
            $idsLimpios,
            static fn (int $idRegistro): bool => $idRegistro > 0
        );

        return array_values(array_unique($idsPositivos));
    }

    /**
     * Ejecuta una operación SQL en bloques de 500 IDs dentro de una única transacción.
     *
     * @param list<int> $ids
     * @param callable(list<int>): int $procesarChunk
     */
    protected function ejecutarEnLotesDe500(array $ids, callable $procesarChunk): int
    {
        if ($ids === []) {
            return 0;
        }

        return (int) DB::connection()->transaction(static function () use ($ids, $procesarChunk): int {
            $acumulado = 0;
            foreach (array_chunk($ids, 500) as $bloqueIds) {
                $acumulado += (int) $procesarChunk($bloqueIds);
            }

            return $acumulado;
        });
    }
}

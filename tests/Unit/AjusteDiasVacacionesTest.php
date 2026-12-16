<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Vacaciones\PeriodoVacacionesModel;
use App\Services\VacacionesService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AjusteDiasVacacionesTest extends TestCase
{
    public function testSumarDiasIncrementaSoloDisponiblesManteniendoCorrespondientesFijo(): void
    {
        $resultado = VacacionesService::calcularAjusteDiasPeriodo(
            diasCorrespondientes: 30,
            diasDisfrutados: 30,
            diasPendientes: 0,
            estadoActual: PeriodoVacacionesModel::ESTADO_TERMINADO,
            anio: 2025,
            operacion: 'sumar',
            dias: 4,
            motivo: 'Días adicionales otorgados por ajuste de antigüedad.'
        );

        $this->assertSame('sumar', $resultado['operacion']);
        $this->assertSame(30, $resultado['dias_correspondientes']);
        $this->assertSame(30, $resultado['dias_disfrutados']);
        $this->assertSame(4, $resultado['dias_pendientes']);
        $this->assertSame(PeriodoVacacionesModel::ESTADO_PENDIENTE, $resultado['estado_vacaciones']);
    }

    public function testQuitarTodosLosDiasDisponiblesMarcaPeriodoTerminadoManteniendoCorrespondientes(): void
    {
        $resultado = VacacionesService::calcularAjusteDiasPeriodo(
            diasCorrespondientes: 30,
            diasDisfrutados: 25,
            diasPendientes: 5,
            estadoActual: PeriodoVacacionesModel::ESTADO_PENDIENTE,
            anio: 2024,
            operacion: 'quitar',
            dias: 5,
            motivo: 'Corrección administrativa de días disfrutados previamente.'
        );

        $this->assertSame('quitar', $resultado['operacion']);
        $this->assertSame(30, $resultado['dias_correspondientes']);
        $this->assertSame(25, $resultado['dias_disfrutados']);
        $this->assertSame(0, $resultado['dias_pendientes']);
        $this->assertSame(PeriodoVacacionesModel::ESTADO_TERMINADO, $resultado['estado_vacaciones']);
    }

    public function testQuitarMasDiasDeLosDisponiblesLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No puedes quitar 6 día(s) al año 2025 porque solo tiene 5 día(s) disponibles.');

        VacacionesService::calcularAjusteDiasPeriodo(
            diasCorrespondientes: 30,
            diasDisfrutados: 25,
            diasPendientes: 5,
            estadoActual: PeriodoVacacionesModel::ESTADO_PENDIENTE,
            anio: 2025,
            operacion: 'quitar',
            dias: 6,
            motivo: 'Intento de descuento superior al saldo disponible.'
        );
    }

    public function testQuitarCuandoPeriodoTieneCeroDisponiblesLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('El período 2023 no tiene días disponibles para quitar.');

        VacacionesService::calcularAjusteDiasPeriodo(
            diasCorrespondientes: 30,
            diasDisfrutados: 30,
            diasPendientes: 0,
            estadoActual: PeriodoVacacionesModel::ESTADO_TERMINADO,
            anio: 2023,
            operacion: 'quitar',
            dias: 1,
            motivo: 'Intento sobre período agotado.'
        );
    }

    public function testMotivoObligatorioEsValidado(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('El motivo del ajuste es obligatorio');

        VacacionesService::calcularAjusteDiasPeriodo(
            diasCorrespondientes: 30,
            diasDisfrutados: 10,
            diasPendientes: 20,
            estadoActual: PeriodoVacacionesModel::ESTADO_PENDIENTE,
            anio: 2025,
            operacion: 'sumar',
            dias: 2,
            motivo: '   '
        );
    }

    public function testSumarDiasHastaElTopeDeTreintaEsPermitido(): void
    {
        $resultado = VacacionesService::calcularAjusteDiasPeriodo(
            diasCorrespondientes: 30,
            diasDisfrutados: 16,
            diasPendientes: 14,
            estadoActual: PeriodoVacacionesModel::ESTADO_PENDIENTE,
            anio: 2025,
            operacion: 'sumar',
            dias: 16,
            motivo: 'Reposición de días hasta completar el máximo anual.'
        );

        $this->assertSame(30, $resultado['dias_correspondientes']);
        $this->assertSame(30, $resultado['dias_pendientes']);
    }

    public function testSumarMasDeLoFaltanteParaElMaximoLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No puedes sumar 16 día(s) al año 2025 porque solo faltan 15 día(s) para alcanzar el máximo de 30 días.');

        VacacionesService::calcularAjusteDiasPeriodo(
            diasCorrespondientes: 30,
            diasDisfrutados: 15,
            diasPendientes: 15,
            estadoActual: PeriodoVacacionesModel::ESTADO_PENDIENTE,
            anio: 2025,
            operacion: 'sumar',
            dias: 16,
            motivo: 'Intento de superar el tope de 30 días.'
        );
    }

    public function testSumarCuandoYaTieneElMaximoDisponibleLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('El período 2025 ya alcanzó el máximo de 30 día(s) disponibles.');

        VacacionesService::calcularAjusteDiasPeriodo(
            diasCorrespondientes: 30,
            diasDisfrutados: 0,
            diasPendientes: 30,
            estadoActual: PeriodoVacacionesModel::ESTADO_PENDIENTE,
            anio: 2025,
            operacion: 'sumar',
            dias: 1,
            motivo: 'Intento sobre período ya completo.'
        );
    }

    public function testCantidadNoPositivaLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('La cantidad de días debe ser un número entero mayor o igual a 1.');

        VacacionesService::calcularAjusteDiasPeriodo(
            diasCorrespondientes: 30,
            diasDisfrutados: 10,
            diasPendientes: 20,
            estadoActual: PeriodoVacacionesModel::ESTADO_PENDIENTE,
            anio: 2025,
            operacion: 'sumar',
            dias: 0,
            motivo: 'Motivo válido de prueba.'
        );
    }
}

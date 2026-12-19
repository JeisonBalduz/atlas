<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Movimientos\DetalleEgresoModel;
use App\Model\Movimientos\DetalleTrasladoModel;
use App\Model\Movimientos\HistorialMovimientoEmpleadoModel;
use App\Model\Movimientos\IngresoPostulanteDocumentoModel;
use App\Model\Movimientos\IngresoPostulanteModel;
use App\Model\Movimientos\JubiladoRegistroModel;
use App\Services\EgresosService;
use App\Services\IngresosService;
use App\Services\JubiladosService;
use App\Services\TrasladosService;
use PHPUnit\Framework\TestCase;

final class NuevosModulosPortalMovimientosTest extends TestCase
{
    public function testConstantesEstatusIngresosPostulantes(): void
    {
        $esperados = [
            'EN_ESPERA',
            'ASIGNADO_JEFATURA',
            'ENTREVISTA',
            'RECHAZADO',
            'SELECCIONADO',
            'PENDIENTE',
            'FORMALIZADO',
        ];
        $this->assertSame($esperados, IngresoPostulanteModel::ESTATUS_VALIDOS);
        $this->assertArrayHasKey(IngresoPostulanteModel::ESTATUS_EN_ESPERA, IngresosService::ETIQUETAS_ESTATUS);
        $this->assertSame('CURSO', IngresoPostulanteDocumentoModel::CAT_CURSO);
    }

    public function testConstantesJubiladosYEgresosYTraslados(): void
    {
        $this->assertSame(
            ['REGLAMENTARIA', 'ESPECIAL', 'RECONVENCION_LABORAL'],
            JubiladoRegistroModel::TIPOS_VALIDOS
        );
        $this->assertArrayHasKey(JubiladoRegistroModel::TIPO_REGLAMENTARIA, JubiladosService::ETIQUETAS_TIPO);

        $this->assertSame(
            ['JUBILACION', 'PRESTACION_SERVICIOS', 'PENSION', 'FALLECIMIENTO'],
            DetalleEgresoModel::CATEGORIAS_VALIDAS
        );
        $this->assertArrayHasKey(DetalleEgresoModel::ESTATUS_CERRADO_ENVIADO_CARACAS, EgresosService::ETIQUETAS_FLUJO);

        $this->assertSame(
            ['INTERNO_DEPARTAMENTO', 'OTRO_CENTRO_SEDE', 'COMISION_SERVICIO'],
            DetalleTrasladoModel::TIPOS_VALIDOS
        );
        $this->assertArrayHasKey(DetalleTrasladoModel::TIPO_COMISION_SERVICIO, TrasladosService::ETIQUETAS_TIPO);

        $this->assertSame(
            ['INGRESO', 'EGRESO', 'TRASLADO', 'JUBILACION'],
            HistorialMovimientoEmpleadoModel::MODULOS_VALIDOS
        );
    }

    public function testSubtiposEgresoCubrenTodasLasCategorias(): void
    {
        foreach (DetalleEgresoModel::CATEGORIAS_VALIDAS as $categoria) {
            $this->assertArrayHasKey($categoria, EgresosService::SUBTIPOS_POR_CATEGORIA);
            $this->assertNotEmpty(EgresosService::SUBTIPOS_POR_CATEGORIA[$categoria]);
        }
    }
}

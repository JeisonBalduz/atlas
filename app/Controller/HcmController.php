<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\CatalogosService;
use App\Services\ContextoSesion;
use App\Services\GestorDocumentos;
use App\Services\HcmService;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador completo del módulo HCM (Hospitalización, Cirugía y Maternidad).
 */
final class HcmController extends BaseController
{
    private HcmService $hcmService;
    private ?GestorDocumentos $gestorDocumentos;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        ?HcmService $hcmService = null,
        ?GestorDocumentos $gestorDocumentos = null,
    ) {
        parent::__construct($app, $config);
        $this->hcmService = $hcmService ?? new HcmService();
        $this->gestorDocumentos = $gestorDocumentos;
    }

    /**
     * [GET /hcm] Renderiza la vista Bento del módulo Póliza HCM.
     */
    public function render(): void
    {
        $this->renderVista('hcm', [
            'parentescos' => $this->catalogos->tiposParentesco(),
            'resumen_hcm' => $this->hcmService->resumenMetricas(),
            'motivos_exclusion' => HcmService::MOTIVOS_EXCLUSION,
        ]);
    }

    /**
     * [GET /api/hcm] Lista los registros HCM agrupados por empleado titular y sus métricas filtradas.
     */
    public function listar(): void
    {
        try {
            $query = $this->app->request()->query;
            $resultado = $this->hcmService->listarAgrupadoPorEmpleado([
                'empleado_id' => $query['empleado_id'] ?? null,
                'parentesco_id' => $query['parentesco_id'] ?? null,
                'estatus' => $query['estatus'] ?? null,
            ]);

            $this->jsonOk($resultado['data'], '', 200, [
                'resumen' => $resultado['resumen'],
            ]);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar los registros de Póliza HCM.');
        }
    }

    /**
     * [GET /api/hcm/empleado/@id/familiares] Devuelve el titular, familiares registrados,
     * reglas de elegibilidad y verificación de documentos previos en Expediente.
     */
    public function familiaresEmpleado(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        try {
            $datos = $this->hcmService->listarFamiliaresDeEmpleado($empleadoId);
            if ($datos === null) {
                $this->jsonError('Trabajador no encontrado.', 404);
                return;
            }

            $this->jsonOk($datos);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar los familiares del trabajador.');
        }
    }

    /**
     * [POST /api/hcm] Registra un lote de incorporación HCM (Titular y/o familiares)
     * validando duplicados, reglas de negocio y recaudos obligatorios faltantes.
     */
    public function store(): void
    {
        try {
            $datos = $this->app->request()->data->getData();
            $archivos = $this->app->request()->files->getData();
            $archivoSoporte = isset($archivos['documento_soporte']) && is_array($archivos['documento_soporte'])
                ? $archivos['documento_soporte']
                : null;

            $archivosRecaudos = $this->extraerArchivosRecaudos($archivos);

            $resultado = $this->hcmService->registrarLoteIncorporacion(
                $datos,
                $this->usuarioIdAutenticado(),
                $this->gestorDocumentos,
                $archivoSoporte,
                $archivosRecaudos
            );

            $total = (int) $resultado['total_registrados'];
            $mensaje = "Solicitud HCM registrada en lote {$resultado['lote_codigo']} ({$total} " . ($total === 1 ? 'integrante' : 'integrantes') . ' en Pendiente Incorporación).';

            $this->jsonOk($resultado, $mensaje, 201);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al registrar la solicitud de incorporación HCM.');
        }
    }

    /**
     * [POST /api/hcm/estatus/@id] Confirma INCORPORADO o EXCLUIDO exigiendo documento de Caracas.
     */
    public function cambiarEstatus(string $id): void
    {
        $dthcmId = $this->idPositivo($id, 'registro HCM');
        if ($dthcmId === null) {
            return;
        }

        try {
            $datos = $this->app->request()->data->getData();
            $archivos = $this->app->request()->files->getData();
            $archivoCaracas = isset($archivos['documento_caracas']) && is_array($archivos['documento_caracas'])
                ? $archivos['documento_caracas']
                : null;

            $nuevoEstatus = (string) ($datos['estatus'] ?? '');
            $observaciones = isset($datos['observaciones']) ? (string) $datos['observaciones'] : null;
            $aplicarAlLote = !empty($datos['aplicar_lote'])
                && !in_array(strtolower((string) $datos['aplicar_lote']), ['0', 'false', 'no'], true);

            $resultado = $this->hcmService->cambiarEstatusCaracas(
                $dthcmId,
                $nuevoEstatus,
                $this->usuarioIdAutenticado(),
                $this->gestorDocumentos,
                $archivoCaracas,
                $observaciones,
                $aplicarAlLote
            );

            $etiqueta = HcmService::ETIQUETAS_ESTATUS[$resultado['estatus_nuevo']] ?? $resultado['estatus_nuevo'];
            $cant = (int) $resultado['actualizados'];
            $mensaje = "Estatus actualizado a {$etiqueta} ({$cant} " . ($cant === 1 ? 'registro' : 'registros') . ') con documento guardado en Expediente.';

            $this->jsonOk($resultado, $mensaje);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al actualizar el estatus HCM con respuesta de Caracas.');
        }
    }

    /**
     * [POST /api/hcm/excluir/@id] Solicita la exclusión de un titular o familiar validando recaudos obligatorios.
     */
    public function excluir(string $id): void
    {
        $dthcmId = $this->idPositivo($id, 'registro HCM');
        if ($dthcmId === null) {
            return;
        }

        try {
            $datos = $this->app->request()->data->getData();
            $archivos = $this->app->request()->files->getData();

            $archivoRespaldo = isset($archivos['documento_respaldo']) && is_array($archivos['documento_respaldo'])
                ? $archivos['documento_respaldo']
                : null;
            $archivoExposicion = isset($archivos['documento_exposicion']) && is_array($archivos['documento_exposicion'])
                ? $archivos['documento_exposicion']
                : null;

            $resultado = $this->hcmService->solicitarExclusion(
                $dthcmId,
                (string) ($datos['motivo_exclusion'] ?? ''),
                (string) ($datos['exposicion_motivos'] ?? ''),
                $this->usuarioIdAutenticado(),
                $this->gestorDocumentos,
                $archivoRespaldo,
                $archivoExposicion
            );

            $this->jsonOk(
                $resultado,
                'Solicitud de exclusión registrada en estatus Pendiente Exclusión. Queda a la espera de confirmación de Caracas.'
            );
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al registrar la solicitud de exclusión HCM.');
        }
    }

    /**
     * [GET /api/hcm/empleado/@id/historial] Devuelve el historial inmutable de movimientos HCM del trabajador.
     */
    public function historial(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        try {
            $eventos = $this->hcmService->obtenerHistorialEmpleado($empleadoId);
            $this->jsonOk($eventos);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar el historial HCM del trabajador.');
        }
    }

    private function usuarioIdAutenticado(): ?int
    {
        $sesion = ContextoSesion::todo();
        return isset($sesion['usuario_id']) && is_numeric($sesion['usuario_id'])
            ? (int) $sesion['usuario_id']
            : null;
    }

    /**
     * Normaliza archivos recibidos bajo `recaudos[clave]` o `recaudo_<clave>`.
     *
     * @param array<string, mixed> $archivos
     * @return array<string, array<string, mixed>>
     */
    private function extraerArchivosRecaudos(array $archivos): array
    {
        $mapa = [];

        if (isset($archivos['recaudos']) && is_array($archivos['recaudos']) && isset($archivos['recaudos']['name']) && is_array($archivos['recaudos']['name'])) {
            foreach ($archivos['recaudos']['name'] as $clave => $nombre) {
                $mapa[(string) $clave] = [
                    'name' => $nombre,
                    'type' => $archivos['recaudos']['type'][$clave] ?? '',
                    'tmp_name' => $archivos['recaudos']['tmp_name'][$clave] ?? '',
                    'error' => $archivos['recaudos']['error'][$clave] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $archivos['recaudos']['size'][$clave] ?? 0,
                ];
            }
        }

        foreach ($archivos as $campo => $valor) {
            if (str_starts_with((string) $campo, 'recaudo_') && is_array($valor)) {
                $clave = substr((string) $campo, 8);
                if ($clave !== '') {
                    $mapa[$clave] = $valor;
                }
            }
        }

        return $mapa;
    }
}

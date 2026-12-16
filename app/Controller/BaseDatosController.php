<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Services\BaseDatosService;
use App\Services\ContextoSesion;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * [CONTROLADOR_BASE_DATOS] Controlador de respaldo, restauración e historial de PostgreSQL.
 */
final class BaseDatosController extends BaseController
{
    private BaseDatosService $baseDatosService;

    public function __construct(
        Engine $app,
        Config $config,
        ?BaseDatosService $baseDatosService = null,
    ) {
        parent::__construct($app, $config);
        $this->baseDatosService = $baseDatosService ?? new BaseDatosService($config);
    }

    /**
     * [GET] Renderiza la vista de Base de Datos con métricas reales y filtros de usuarios.
     */
    public function render(): void
    {
        $this->renderVista('base_datos', [
            'resumen_bd' => $this->baseDatosService->resumenOperaciones(),
            'usuarios_bd' => $this->baseDatosService->opcionesUsuarios(),
        ]);
    }

    /**
     * [GET] Lista el historial de respaldos y restauraciones junto al resumen actualizado.
     */
    public function listarHistorial(): void
    {
        $query = $this->app->request()->query;
        $filtros = [
            'tipo_operacion' => is_string($query['tipo_operacion'] ?? null) ? trim($query['tipo_operacion']) : '',
            'formato' => is_string($query['formato'] ?? null) ? trim($query['formato']) : '',
            'usuario_id' => is_numeric($query['usuario_id'] ?? null) ? (string) $query['usuario_id'] : '',
            'fecha_inicio' => is_string($query['fecha_inicio'] ?? null) ? trim($query['fecha_inicio']) : '',
            'fecha_fin' => is_string($query['fecha_fin'] ?? null) ? trim($query['fecha_fin']) : '',
        ];

        try {
            $this->app->json([
                'ok' => true,
                'data' => $this->baseDatosService->listarHistorial($filtros),
                'resumen' => $this->baseDatosService->resumenOperaciones(),
            ], 200);
        } catch (Throwable) {
            $this->jsonError('No se pudo consultar el historial de operaciones de base de datos.', 500);
        }
    }

    /**
     * [POST] Genera un respaldo PostgreSQL (.sql o .backup) y lo envía para descarga directa.
     */
    public function descargarRespaldo(): void
    {
        $input = new LimpiarInputs();
        $formato = trim((string) $input->get('formato', '.sql'));
        $usuarioId = is_numeric(ContextoSesion::id()) ? (int) ContextoSesion::id() : null;

        try {
            $respaldo = $this->baseDatosService->generarRespaldo($usuarioId, $formato);
            $ruta = $respaldo['ruta'];

            if (ob_get_level() > 0) {
                ob_end_clean();
            }

            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $respaldo['nombre_archivo'] . '"');
            header('Content-Length: ' . $respaldo['tamano_bytes']);
            header('Cache-Control: no-store, no-cache, must-revalidate');
            readfile($ruta);
            @unlink($ruta);
            exit;
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo generar el respaldo de la base de datos.');
        }
    }

    /**
     * [POST] Recibe un archivo `.sql` o `.backup`, restaura la base de datos y registra la operación.
     */
    public function restaurar(): void
    {
        $archivo = $_FILES['archivo_respaldo'] ?? [];
        $usuarioId = is_numeric(ContextoSesion::id()) ? (int) ContextoSesion::id() : null;

        try {
            $resultado = $this->baseDatosService->restaurarRespaldo(
                $usuarioId,
                is_array($archivo) ? $archivo : []
            );

            $this->jsonOk(
                [
                    'operacion' => $resultado,
                    'resumen' => $this->baseDatosService->resumenOperaciones(),
                ],
                "Base de datos restaurada correctamente desde {$resultado['nombre_archivo']}."
            );
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo restaurar la base de datos.');
        }
    }
}

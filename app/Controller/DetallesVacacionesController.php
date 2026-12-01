<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\ExploradorArchivosService;
use App\Services\VacacionesService;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador de la vista general de Vacaciones, Colectivas e Historial Individual por trabajador.
 */
final class DetallesVacacionesController extends BaseController
{
    private VacacionesService $vacacionesService;

    public function __construct(
        Engine $app,
        Config $config,
        private ExploradorArchivosService $exploradorArchivos,
        ?VacacionesService $vacacionesService = null,
    ) {
        parent::__construct($app, $config);
        $this->vacacionesService = $vacacionesService ?? new VacacionesService();
    }

    /**
     * [GET] Renderiza la vista general de Detalles de Vacaciones.
     */
    public function render(): void
    {
        $datos = $this->vacacionesService->listarDetallesGenerales();

        $this->renderVista('detalles_vacaciones', [
            'anios_disponibles' => $datos['anios'],
            'resumen_detalles' => $datos['resumen'],
        ]);
    }

    /**
     * [GET] Lista períodos de vacaciones generales y colectivas (opcionalmente filtrados por año).
     */
    public function listar(): void
    {
        try {
            $anioRaw = $this->app->request()->query['anio'] ?? null;
            $anio = is_numeric($anioRaw) && (int) $anioRaw > 0 ? (int) $anioRaw : null;
            $datos = $this->vacacionesService->listarDetallesGenerales($anio);

            $this->app->json([
                'ok' => true,
                'data' => $datos['registros'],
                'anios' => $datos['anios'],
                'resumen' => $datos['resumen'],
            ], 200);
        } catch (Throwable) {
            $this->jsonError('No se pudo consultar el detalle general de vacaciones.', 500);
        }
    }

    /**
     * [GET] Devuelve el perfil del empleado estilo Archivos y su historial vertical de vacaciones año por año.
     */
    public function historialEmpleado(string $empleadoId): void
    {
        $idNumerico = (int) $empleadoId;
        if ($idNumerico <= 0) {
            $this->jsonError('Identificador de trabajador inválido.', 422);
            return;
        }

        try {
            $perfil = $this->exploradorArchivos->perfilEmpleado($idNumerico);
            if ($perfil === null) {
                $this->jsonError('No se encontró la ficha del trabajador seleccionado.', 404);
                return;
            }

            $historial = $this->vacacionesService->historialIndividualEmpleado($idNumerico);

            $this->jsonOk([
                'perfil' => $perfil,
                'periodos' => $historial['periodos'],
                'resumen' => $historial['resumen'],
            ]);
        } catch (Throwable) {
            $this->jsonError('No se pudo consultar el historial de vacaciones del trabajador.', 500);
        }
    }
}

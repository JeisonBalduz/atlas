<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\CatalogosService;
use App\Services\ExploradorArchivosService;
use App\Services\VacacionesService;
use App\Utils\Config;
use flight\Engine;
use InvalidArgumentException;
use Throwable;

/**
 * Controlador de la vista general de Vacaciones, Colectivas, Semana Santa e Historial Individual por trabajador.
 */
final class DetallesVacacionesController extends BaseController
{
    private VacacionesService $vacacionesService;

    public function __construct(
        Engine $app,
        Config $config,
        private ExploradorArchivosService $exploradorArchivos,
        private CatalogosService $catalogos,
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
        $this->vacacionesService->sincronizarVacacionesTerminadas();
        $datos = $this->vacacionesService->listarDetallesGenerales();

        $this->renderVista('detalles_vacaciones', [
            'anios_disponibles' => $datos['anios'],
            'resumen_detalles' => $datos['resumen'],
            'cargos' => $this->catalogos->cargos(),
            'departamentos' => $this->catalogos->departamentos(),
            'dependencias' => $this->catalogos->dependencias(true, false),
        ]);
    }

    /**
     * [GET] Lista períodos de vacaciones generales, colectivas y Semana Santa con soporte para filtros.
     */
    public function listar(): void
    {
        try {
            $this->vacacionesService->sincronizarVacacionesTerminadas();

            $query = $this->app->request()->query;
            $anioRaw = $query['anio'] ?? null;
            $anio = is_numeric($anioRaw) && (int) $anioRaw > 0 ? (int) $anioRaw : null;

            $filtros = [
                'modalidad' => is_string($query['modalidad'] ?? null) ? trim($query['modalidad']) : null,
                'cargo_id' => is_numeric($query['cargo_id'] ?? null) ? (int) $query['cargo_id'] : null,
                'departamento_id' => is_numeric($query['departamento_id'] ?? null) ? (int) $query['departamento_id'] : null,
                'dependencia_id' => is_numeric($query['dependencia_id'] ?? null) ? (int) $query['dependencia_id'] : null,
            ];

            $datos = $this->vacacionesService->listarDetallesGenerales($anio, $filtros);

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
     * [GET] Devuelve el perfil del empleado estilo Archivos y su historial vertical de vacaciones y solicitudes.
     */
    public function historialEmpleado(string $empleadoId): void
    {
        $idNumerico = (int) $empleadoId;
        if ($idNumerico <= 0) {
            $this->jsonError('Identificador de trabajador inválido.', 422);
            return;
        }

        try {
            $this->vacacionesService->sincronizarVacacionesTerminadas();

            $perfil = $this->exploradorArchivos->perfilEmpleado($idNumerico);
            if ($perfil === null) {
                $this->jsonError('No se encontró la ficha del trabajador seleccionado.', 404);
                return;
            }

            $historial = $this->vacacionesService->historialIndividualEmpleado($idNumerico);

            $this->jsonOk([
                'perfil' => $perfil,
                'periodos' => $historial['periodos'],
                'solicitudes' => $historial['solicitudes'],
                'resumen' => $historial['resumen'],
            ]);
        } catch (Throwable) {
            $this->jsonError('No se pudo consultar el historial de vacaciones del trabajador.', 500);
        }
    }

    /**
     * [POST] Ajusta (suma o quita) días de vacaciones de un período específico del trabajador con motivo obligatorio.
     */
    public function ajustarDias(string $empleadoId): void
    {
        $idNumerico = (int) $empleadoId;
        if ($idNumerico <= 0) {
            $this->jsonError('Identificador de trabajador inválido.', 422);
            return;
        }

        $body = $this->app->request()->data->getData();
        if (!is_array($body)) {
            $body = [];
        }
        $periodoId = isset($body['periodo_vacaciones_id']) && is_numeric($body['periodo_vacaciones_id'])
            ? (int) $body['periodo_vacaciones_id']
            : 0;
        $operacion = is_string($body['operacion'] ?? null) ? trim($body['operacion']) : '';
        $dias = isset($body['dias']) && is_numeric($body['dias']) ? (int) $body['dias'] : 0;
        $motivo = is_string($body['motivo'] ?? null) ? trim($body['motivo']) : '';

        if ($periodoId <= 0) {
            $this->jsonError('Debes seleccionar un año vacacional válido.', 422);
            return;
        }

        try {
            $resultado = $this->vacacionesService->ajustarDiasPeriodo(
                $idNumerico,
                $periodoId,
                $operacion,
                $dias,
                $motivo
            );

            $accionTexto = $resultado['operacion'] === 'sumar' ? 'sumaron' : 'quitaron';
            $this->jsonOk(
                $resultado,
                "Se {$accionTexto} {$resultado['dias_ajustados']} día(s) al período {$resultado['periodo']} correctamente."
            );
        } catch (InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (Throwable) {
            $this->jsonError('No se pudo aplicar el ajuste de días de vacaciones.', 500);
        }
    }
}

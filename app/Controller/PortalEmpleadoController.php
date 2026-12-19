<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Services\CatalogosService;
use App\Services\ContextoSesion;
use App\Services\GestorDocumentos;
use App\Services\PortalEmpleadoService;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador del Portal de Autogestión para usuarios con rol Empleado.
 * Seguridad IDOR: jamás acepta `empleado_id` desde la petición HTTP;
 * siempre utiliza `ContextoSesion::empleadoId()`.
 */
final class PortalEmpleadoController extends BaseController
{
    private PortalEmpleadoService $portalService;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        ?GestorDocumentos $gestorDocumentos = null,
        ?PortalEmpleadoService $portalService = null,
    ) {
        parent::__construct($app, $config);
        $this->portalService = $portalService ?? new PortalEmpleadoService($this->catalogos, $gestorDocumentos);
    }

    /**
     * Redirige la raíz del portal a la vista de vacaciones propias.
     */
    public function render(): void
    {
        $this->renderVacaciones();
    }

    /**
     * [GET /mi-portal/vacaciones] Vista de saldo, períodos, historial y solicitud de vacaciones propias.
     */
    public function renderVacaciones(): void
    {
        $empleadoId = (int) (ContextoSesion::empleadoId() ?? 0);
        $datos = $empleadoId > 0
            ? $this->portalService->obtenerResumenVacacionesYHistorial($empleadoId)
            : ['periodos' => [], 'solicitudes' => [], 'resumen' => []];

        $this->renderVista('portal_empleado_vacaciones', [
            'empleado_id_propio' => $empleadoId,
            'error_portal' => $empleadoId <= 0 ? 'Tu cuenta de usuario no tiene un expediente de empleado vinculado.' : null,
            'resumen_portal_vac' => $datos['resumen'],
            'periodos_vacaciones' => $datos['periodos'],
        ]);
    }

    /**
     * [GET /mi-portal/ausencias] Vista de historial propio de permisos y reposos médicos.
     */
    public function renderAusencias(): void
    {
        $empleadoId = (int) (ContextoSesion::empleadoId() ?? 0);
        $datos = $empleadoId > 0
            ? $this->portalService->listarAusenciasPropias($empleadoId)
            : ['data' => [], 'resumen' => []];

        $this->renderVista('portal_empleado_ausencias', [
            'empleado_id_propio' => $empleadoId,
            'error_portal' => $empleadoId <= 0 ? 'Tu cuenta de usuario no tiene un expediente de empleado vinculado.' : null,
            'resumen_ausencias_portal' => $datos['resumen'],
        ]);
    }

    /**
     * [GET /mi-portal/perfil] Vista de consulta y edición controlada de datos personales propios.
     */
    public function renderPerfil(): void
    {
        $empleadoId = (int) (ContextoSesion::empleadoId() ?? 0);
        $perfil = $empleadoId > 0 ? $this->portalService->obtenerPerfilPropio($empleadoId) : null;

        $estadoId = (int) ($perfil['direccion']['estado_id'] ?? 0);
        $municipioId = (int) ($perfil['direccion']['municipio_id'] ?? 0);

        $this->renderVista('portal_empleado_perfil', [
            'empleado_id_propio' => $empleadoId,
            'error_portal' => $perfil === null ? 'No se encontró un expediente de empleado vinculado a tu usuario.' : null,
            'perfil' => $perfil,
            'estados_civiles' => $this->catalogos->estadosCiviles(),
            'estados' => $this->catalogos->estados(),
            'municipios' => $estadoId > 0 ? $this->catalogos->municipiosPorEstado($estadoId) : [],
            'parroquias' => $municipioId > 0 ? $this->catalogos->parroquiasPorMunicipio($municipioId) : [],
        ]);
    }

    /**
     * [GET /mi-portal/familiares] Vista de consulta y gestión de la carga familiar propia.
     */
    public function renderFamiliares(): void
    {
        $empleadoId = (int) (ContextoSesion::empleadoId() ?? 0);
        $datos = $empleadoId > 0
            ? $this->portalService->listarFamiliaresPropios($empleadoId)
            : ['data' => [], 'resumen' => []];

        $this->renderVista('portal_empleado_familiares', [
            'empleado_id_propio' => $empleadoId,
            'error_portal' => $empleadoId <= 0 ? 'Tu cuenta de usuario no tiene un expediente de empleado vinculado.' : null,
            'resumen_fam_portal' => $datos['resumen'],
            'parentescos' => $this->catalogos->tiposParentesco(),
            'generos' => $this->catalogos->generos(),
            'estados_civiles' => $this->catalogos->estadosCiviles(),
        ]);
    }

    /**
     * [GET /api/portal-empleado/vacaciones]
     */
    public function datosVacaciones(): void
    {
        $empleadoId = $this->resolverEmpleadoPropio();
        if ($empleadoId === null) {
            return;
        }

        try {
            $query = $this->app->request()->query;
            $resultado = $this->portalService->obtenerResumenVacacionesYHistorial($empleadoId, [
                'estatus' => $query['estatus'] ?? null,
                'fecha_inicio' => $query['fecha_inicio'] ?? null,
                'fecha_fin' => $query['fecha_fin'] ?? null,
            ]);

            $this->jsonOk($resultado['solicitudes'], '', 200, [
                'periodos' => $resultado['periodos'],
                'resumen' => $resultado['resumen'],
            ]);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar tus vacaciones.');
        }
    }

    /**
     * [POST /api/portal-empleado/vacaciones]
     */
    public function solicitarVacaciones(): void
    {
        $empleadoId = $this->resolverEmpleadoPropio();
        if ($empleadoId === null) {
            return;
        }

        try {
            $input = new LimpiarInputs();
            $fechaInicio = $input->cadena('fecha_inicio');
            $dias = $input->entero('dias_solicitado', 0);

            // Desde el Portal del Empleado nunca se solicita aprobación de gerencia directamente
            $resultado = $this->portalService->solicitarVacacionesPropias($empleadoId, $fechaInicio, $dias, false);
            $this->jsonOk($resultado, 'Solicitud de vacaciones enviada correctamente.', 201);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'No se pudo registrar tu solicitud de vacaciones.');
        }
    }

    /**
     * [GET /api/portal-empleado/ausencias]
     */
    public function datosAusencias(): void
    {
        $empleadoId = $this->resolverEmpleadoPropio();
        if ($empleadoId === null) {
            return;
        }

        try {
            $query = $this->app->request()->query;
            $resultado = $this->portalService->listarAusenciasPropias($empleadoId, [
                'tipo_ausencia' => $query['tipo_ausencia'] ?? null,
                'remunerable' => $query['remunerable'] ?? null,
                'fecha_inicio' => $query['fecha_inicio'] ?? null,
                'fecha_fin' => $query['fecha_fin'] ?? null,
            ]);

            $this->jsonOk($resultado['data'], '', 200, [
                'resumen' => $resultado['resumen'],
            ]);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar tus permisos y reposos.');
        }
    }

    /**
     * [GET /api/portal-empleado/perfil]
     */
    public function datosPerfil(): void
    {
        $empleadoId = $this->resolverEmpleadoPropio();
        if ($empleadoId === null) {
            return;
        }

        try {
            $perfil = $this->portalService->obtenerPerfilPropio($empleadoId);
            if ($perfil === null) {
                $this->jsonError('Expediente de empleado no encontrado.', 404);
                return;
            }
            $this->jsonOk($perfil);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar tu perfil.');
        }
    }

    /**
     * [POST /api/portal-empleado/perfil]
     */
    public function actualizarPerfil(): void
    {
        $empleadoId = $this->resolverEmpleadoPropio();
        if ($empleadoId === null) {
            return;
        }

        try {
            $input = new LimpiarInputs();
            $perfil = $this->portalService->actualizarPerfilPropio($empleadoId, $input);
            $this->jsonOk($perfil, 'Tus datos personales fueron actualizados correctamente.');
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'No se pudieron actualizar tus datos personales.');
        }
    }

    /**
     * [GET /api/portal-empleado/familiares]
     */
    public function datosFamiliares(): void
    {
        $empleadoId = $this->resolverEmpleadoPropio();
        if ($empleadoId === null) {
            return;
        }

        try {
            $query = $this->app->request()->query;
            $resultado = $this->portalService->listarFamiliaresPropios($empleadoId, [
                'parentesco' => $query['parentesco'] ?? $query['parentesco_id'] ?? null,
                'genero' => $query['genero'] ?? null,
                'edad' => $query['edad'] ?? null,
                'discapacidad' => $query['discapacidad'] ?? null,
            ]);

            $this->jsonOk($resultado['data'], '', 200, [
                'resumen' => $resultado['resumen'],
            ]);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar tu carga familiar.');
        }
    }

    /**
     * [POST /api/portal-empleado/familiares] y [POST /api/portal-empleado/familiares/@id]
     */
    public function guardarFamiliar(?string $id = null): void
    {
        $empleadoId = $this->resolverEmpleadoPropio();
        if ($empleadoId === null) {
            return;
        }

        $familiaId = null;
        if ($id !== null && $id !== '') {
            $familiaId = $this->idPositivo($id, 'familiar');
            if ($familiaId === null) {
                return;
            }
        }

        try {
            $input = new LimpiarInputs();
            $archivos = $this->app->request()->files->getData();
            $resultado = $this->portalService->guardarFamiliarPropio($empleadoId, $familiaId, $input, $archivos);
            $mensaje = $familiaId !== null
                ? 'Familiar actualizado correctamente.'
                : 'Familiar registrado en tu carga familiar correctamente.';
            $this->jsonOk($resultado, $mensaje, $familiaId !== null ? 200 : 201);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'No se pudo guardar el familiar.');
        }
    }

    private function resolverEmpleadoPropio(): ?int
    {
        $empleadoId = (int) (ContextoSesion::empleadoId() ?? 0);
        if ($empleadoId <= 0) {
            $this->jsonError('Tu cuenta de usuario no tiene un expediente de empleado vinculado.', 403);
            return null;
        }

        return $empleadoId;
    }
}

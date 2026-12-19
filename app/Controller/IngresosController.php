<?php

declare(strict_types=1);

namespace App\Controller;

use App\Services\CatalogosService;
use App\Services\ContextoSesion;
use App\Services\GestorDocumentos;
use App\Services\IngresosService;
use App\Utils\Config;
use flight\Engine;
use InvalidArgumentException;
use Throwable;

/**
 * Controlador del módulo de Ingresos (flujo completo RRHH/Admin + vista exclusiva de Jefatura).
 */
final class IngresosController extends BaseController
{
    private IngresosService $ingresosService;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        private ?GestorDocumentos $gestorDocumentos = null,
        ?IngresosService $ingresosService = null,
    ) {
        parent::__construct($app, $config);
        $this->ingresosService = $ingresosService ?? new IngresosService($this->catalogos);
    }

    /**
     * [GET /ingresos] Vista principal RRHH / Admin del módulo de Ingresos.
     */
    public function render(): void
    {
        $listado = $this->ingresosService->listar();
        $this->renderVista('ingresos', [
            'resumen_ingresos' => $listado['resumen'],
            'niveles_academicos' => $this->catalogos->nivelesAcademicos(),
            'carreras' => $this->catalogos->carreras(),
            'dependencias' => $this->catalogos->dependencias(),
            'departamentos' => $this->catalogos->departamentos(),
            'cargos' => $this->catalogos->cargos(),
            'estatus_laboral' => $this->catalogos->estatus(),
            'estados_civiles' => $this->catalogos->estadosCiviles(),
            'generos' => $this->catalogos->generos(),
            'usuarios_jefatura' => $this->catalogos->usuariosConRolJefatura(),
        ]);
    }

    /**
     * [GET /ingresos/jefatura] Vista exclusiva de Jefatura para aprobar/rechazar candidatos asignados.
     */
    public function renderJefatura(): void
    {
        $soloJefeId = ContextoSesion::esAdministrador() ? null : (int) (ContextoSesion::id() ?? 0);
        $listado = $this->ingresosService->listar([], $soloJefeId);

        $this->renderVista('ingresos_jefatura', [
            'resumen_jefatura' => $listado['resumen'],
            'niveles_academicos' => $this->catalogos->nivelesAcademicos(),
            'carreras' => $this->catalogos->carreras(),
            'es_admin' => ContextoSesion::esAdministrador(),
        ]);
    }

    /**
     * [GET /api/select/usuarios-jefatura]
     */
    public function usuariosJefaturaSelect(): void
    {
        try {
            $q = (string) ($this->app->request()->query['q'] ?? '');
            $this->jsonOk($this->catalogos->usuariosConRolJefatura($q));
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar los usuarios con rol Jefatura.');
        }
    }

    /**
     * [GET /api/ingresos]
     */
    public function listar(): void
    {
        try {
            $query = $this->app->request()->query;
            $resultado = $this->ingresosService->listar([
                'nivel_academico_id' => $query['nivel_academico_id'] ?? null,
                'carrera_id' => $query['carrera_id'] ?? null,
                'estatus' => $query['estatus'] ?? null,
                'usuario_jefatura_id' => $query['usuario_jefatura_id'] ?? null,
                'fecha_inicio' => $query['fecha_inicio'] ?? null,
                'fecha_fin' => $query['fecha_fin'] ?? null,
            ]);

            $this->jsonOk($resultado['data'], '', 200, [
                'resumen' => $resultado['resumen'],
            ]);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar los postulantes de ingreso.');
        }
    }

    /**
     * [GET /api/ingresos/jefatura] Aislado estrictamente por `usuario_jefatura_id` (salvo Admin).
     */
    public function listarJefatura(): void
    {
        try {
            $query = $this->app->request()->query;
            $soloJefeId = ContextoSesion::esAdministrador() ? null : (int) (ContextoSesion::id() ?? 0);

            $resultado = $this->ingresosService->listar([
                'nivel_academico_id' => $query['nivel_academico_id'] ?? null,
                'carrera_id' => $query['carrera_id'] ?? null,
                'estatus' => $query['estatus'] ?? null,
                'fecha_inicio' => $query['fecha_inicio'] ?? null,
                'fecha_fin' => $query['fecha_fin'] ?? null,
            ], $soloJefeId);

            $this->jsonOk($resultado['data'], '', 200, [
                'resumen' => $resultado['resumen'],
            ]);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar los candidatos asignados.');
        }
    }

    /**
     * [POST /api/ingresos] Etapa 1: Registra un posible ingreso en estatus `EN_ESPERA`.
     */
    public function store(): void
    {
        try {
            $datos = $this->app->request()->data->getData();
            $uidRaw = ContextoSesion::id();
            $usuarioId = is_numeric($uidRaw) ? (int) $uidRaw : null;

            $postulante = $this->ingresosService->registrarPosibleIngreso($datos, $usuarioId);
            $this->jsonOk([
                'ingreso_postulante_id' => (int) $postulante->ingreso_postulante_id,
                'estatus' => (string) $postulante->estatus,
            ], 'Posible ingreso registrado en estatus En espera.', 201);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'No se pudo registrar el posible ingreso.');
        }
    }

    /**
     * [POST /api/ingresos/asignar-jefatura] Etapa 2: Asigna uno o varios postulantes a un jefe.
     */
    public function asignarJefatura(): void
    {
        try {
            $datos = $this->app->request()->data->getData();
            $ids = $this->parsearListaIdsEnteros($datos['ids'] ?? []);
            $usuarioJefeId = (int) ($datos['usuario_jefatura_id'] ?? 0);
            $obs = isset($datos['observaciones']) ? (string) $datos['observaciones'] : null;

            $resultado = $this->ingresosService->asignarAJefatura($ids, $usuarioJefeId, $obs);
            $this->jsonOk($resultado, "Se asignaron {$resultado['actualizados']} candidato(s) a Jefatura.");
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'No se pudieron asignar los candidatos a Jefatura.');
        }
    }

    /**
     * [POST /api/ingresos/jefatura/decision] Etapa 3: Jefatura aprueba (→ ENTREVISTA) o rechaza.
     */
    public function decisionJefatura(): void
    {
        try {
            $datos = $this->app->request()->data->getData();
            $ids = $this->parsearListaIdsEnteros($datos['ids'] ?? []);
            $decision = (string) ($datos['decision'] ?? '');
            $obs = isset($datos['observaciones']) ? (string) $datos['observaciones'] : null;

            $resultado = $this->ingresosService->decisionJefaturaLote(
                $ids,
                $decision,
                (int) (ContextoSesion::id() ?? 0),
                ContextoSesion::esAdministrador(),
                $obs
            );

            $etiqueta = $resultado['estatus_nuevo'] === 'ENTREVISTA' ? 'Entrevista' : 'Rechazado';
            $this->jsonOk($resultado, "{$resultado['actualizados']} candidato(s) actualizados a {$etiqueta}.");
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'No se pudo procesar la decisión de Jefatura.');
        }
    }

    /**
     * [POST /api/ingresos/entrevista/decision] Etapa 4A: Resultado de entrevista (→ SELECCIONADO / RECHAZADO).
     */
    public function decisionEntrevista(): void
    {
        try {
            $datos = $this->app->request()->data->getData();
            $ids = $this->parsearListaIdsEnteros($datos['ids'] ?? []);
            $decision = (string) ($datos['decision'] ?? '');
            $obs = isset($datos['observaciones']) ? (string) $datos['observaciones'] : null;

            $resultado = $this->ingresosService->decisionEntrevistaLote($ids, $decision, $obs);
            $this->jsonOk($resultado, "{$resultado['actualizados']} candidato(s) actualizados a {$resultado['estatus_nuevo']}.");
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'No se pudo registrar el resultado de entrevista.');
        }
    }

    /**
     * [GET /api/ingresos/@id/recaudos] Etapa 4B: Recaudos requeridos según nivel académico.
     */
    public function recaudos(string $id): void
    {
        $postulanteId = $this->idPositivo($id, 'postulante');
        if ($postulanteId === null) {
            return;
        }

        try {
            $this->jsonOk($this->ingresosService->recaudosRequeridosPostulante($postulanteId));
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'Error al consultar los recaudos requeridos.');
        }
    }

    /**
     * [POST /api/ingresos/@id/expediente] Etapa 4C: Carga múltiple de títulos, cursos y recaudos base.
     */
    public function cargarExpediente(string $id): void
    {
        $postulanteId = $this->idPositivo($id, 'postulante');
        if ($postulanteId === null) {
            return;
        }

        try {
            if ($this->gestorDocumentos === null) {
                throw new InvalidArgumentException('Gestor de documentos no disponible.', 500);
            }
            $datos = $this->app->request()->data->getData();
            $archivos = $this->app->request()->files->getData();
            $uidRaw = ContextoSesion::id();
            $usuarioId = is_numeric($uidRaw) ? (int) $uidRaw : null;

            $resultado = $this->ingresosService->cargarExpedientePostulante(
                $postulanteId,
                $datos,
                $archivos,
                $usuarioId,
                $this->gestorDocumentos
            );

            $mensaje = !empty($resultado['obligatorios_completos'])
                ? 'Expediente completo cargado. El candidato pasó a estatus Pendiente (esperando notificación y contrato).'
                : "Se guardaron {$resultado['documentos_guardados']} documento(s). Faltan recaudos obligatorios para pasar a Pendiente.";

            $this->jsonOk($resultado, $mensaje);
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'No se pudo cargar el expediente del postulante.');
        }
    }

    /**
     * [POST /api/ingresos/@id/formalizar] Etapa 5: Carga notificación/contrato y promueve a empleado (`estatus_actual = 2`).
     */
    public function formalizar(string $id): void
    {
        $postulanteId = $this->idPositivo($id, 'postulante');
        if ($postulanteId === null) {
            return;
        }

        try {
            if ($this->gestorDocumentos === null) {
                throw new InvalidArgumentException('Gestor de documentos no disponible.', 500);
            }
            $datos = $this->app->request()->data->getData();
            $archivos = $this->app->request()->files->getData();
            $uidRaw = ContextoSesion::id();
            $usuarioId = is_numeric($uidRaw) ? (int) $uidRaw : null;

            $resultado = $this->ingresosService->formalizarAEmpleado(
                $postulanteId,
                $datos,
                $archivos,
                $usuarioId,
                $this->gestorDocumentos
            );

            $this->jsonOk(
                $resultado,
                "Postulante formalizado como Empleado #{$resultado['empleado_id']} en estatus En espera. Completa su ficha definitiva en Editar Empleado.",
                201
            );
        } catch (Throwable $e) {
            $this->responderExcepcion($e, 'No se pudo formalizar el ingreso a empleado.');
        }
    }
}

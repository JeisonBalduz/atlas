<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Model\Personas\EmpleadosModel;
use App\Services\CatalogosService;
use App\Services\ContextoSesion;
use App\Services\ExploradorArchivosService;
use App\Utils\Config;
use flight\Engine;
use Throwable;

/**
 * Controlador para la vista y API del Explorador de Archivos institucional (estilo Google Drive + Android)
 * y Carga de Expedientes.
 */
final class ArchivosController extends BaseController
{
    private CatalogosService $catalogos;

    public function __construct(
        Engine $app,
        Config $config,
        private ExploradorArchivosService $explorador,
        ?CatalogosService $catalogos = null,
    ) {
        parent::__construct($app, $config);
        $this->catalogos = $catalogos ?? new CatalogosService();
    }

    /**
     * [GET] Vista General del Explorador de Archivos (`/archivos`).
     */
    public function render(): void
    {
        $carpetaInicial = $this->app->request()->query['carpeta'] ?? null;
        $carpetaId = is_numeric($carpetaInicial) && (int) $carpetaInicial > 0 ? (int) $carpetaInicial : null;

        $this->renderVista('archivos', [
            'carpeta_inicial_id' => $carpetaId,
            'puede_crear' => $this->tienePermisoActual('archivos.crear'),
            'puede_editar' => $this->tienePermisoActual('archivos.editar'),
        ]);
    }

    /**
     * [GET] Vista vertical dedicada al expediente documental de un trabajador (`/archivos/empleado/{id}`).
     */
    public function renderEmpleado(string $id): void
    {
        if (!ctype_digit($id) || (int) $id <= 0) {
            $this->app->redirect('/archivos');
            return;
        }

        $empleadoId = (int) $id;
        try {
            $datos = $this->explorador->expedienteDriveEmpleado($empleadoId);
        } catch (Throwable) {
            $this->app->redirect('/archivos');
            return;
        }

        $this->renderVista('archivos_empleado', [
            'empleado_id' => $empleadoId,
            'perfil_inicial' => $datos['perfil'],
            'resumen_inicial' => $datos['resumen'],
            'breadcrumbs_inicial' => $datos['breadcrumbs'],
            'puede_crear' => $this->tienePermisoActual('archivos.crear'),
            'puede_editar' => $this->tienePermisoActual('archivos.editar'),
        ]);
    }

    /**
     * [GET] Descarga comprimida en ZIP con toda la información y documentos del trabajador.
     */
    public function descargarZipEmpleado(string $id): void
    {
        if (!ctype_digit($id) || (int) $id <= 0) {
            $this->app->halt(400, 'Identificador de trabajador inválido.');
            return;
        }

        $rutaTemporal = null;
        try {
            $paquete = $this->explorador->generarZipExpediente((int) $id);
            $rutaTemporal = $paquete['ruta_temporal'];
            $nombreSeguro = str_replace(["\r", "\n", '"'], '', $paquete['nombre_descarga']);

            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, no-store');
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $nombreSeguro . '"');
            $tamano = filesize($rutaTemporal);
            if ($tamano !== false) {
                header('Content-Length: ' . (string) $tamano);
            }

            readfile($rutaTemporal);
        } catch (Throwable $excepcion) {
            $codigo = $excepcion->getCode();
            $http = is_int($codigo) && $codigo >= 400 && $codigo < 600 ? $codigo : 500;
            $this->app->halt($http, $excepcion->getMessage() ?: 'No se pudo generar el archivo comprimido.');
            return;
        } finally {
            if (is_string($rutaTemporal) && is_file($rutaTemporal)) {
                @unlink($rutaTemporal);
            }
        }

        if (empty(getenv('PHPUNIT_TEST')) && PHP_SAPI !== 'cli') {
            exit;
        }
    }

    /**
     * [GET] Renderiza la vista de Carga de Archivos por Trabajador (Expediente Digital).
     */
    public function renderCarga(): void
    {
        $this->renderVista('cargar_archivos', []);
    }

    /**
     * [GET] Devuelve el perfil del empleado, recaudos requeridos (cargados y faltantes) y resumen de cumplimiento.
     */
    public function expedienteEmpleado(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        try {
            $empleado = EmpleadosModel::query()->find($empleadoId);
            if (!$empleado instanceof EmpleadosModel) {
                $this->jsonError('Trabajador no encontrado.', 404);
                return;
            }

            $perfil = $this->explorador->perfilEmpleado($empleadoId);
            $recaudos = $this->catalogos->recaudosParaEmpleado(
                (int) $empleado->estado_civil_id,
                (int) $empleado->nivel_academico_id,
                (int) $empleado->persona_id,
                $empleado->cargo_id !== null ? (int) $empleado->cargo_id : null
            );
            $resumen = $this->catalogos->resumenRecaudos($recaudos);

            $this->jsonOk([
                'perfil' => $perfil,
                'recaudos' => $recaudos,
                'resumen' => $resumen,
                'tipos_documentos' => $this->catalogos->tiposDocumentos(),
            ]);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo consultar el expediente de recaudos del trabajador.');
        }
    }

    /**
     * [GET] Lista la Vista General (grupos estilo Android, carpetas de trabajadores con peso total y breadcrumbs).
     * Mantiene la clave `carpetas` por compatibilidad hacia atrás.
     */
    public function raices(): void
    {
        try {
            $query = $this->app->request()->query;
            $busquedaRaw = $query['q'] ?? ($query['busqueda'] ?? null);
            $busqueda = is_string($busquedaRaw) ? trim($busquedaRaw) : null;
            $carpetaRaw = $query['carpeta_id'] ?? null;
            $carpetaPadreId = is_numeric($carpetaRaw) && (int) $carpetaRaw > 0 ? (int) $carpetaRaw : null;

            $vista = $this->explorador->vistaGeneral($busqueda, $carpetaPadreId);
            $vista['carpetas'] = $vista['trabajadores'];

            $this->jsonOk($vista);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudieron consultar las carpetas del archivo.');
        }
    }

    /**
     * [GET] Devuelve el perfil, árbol desempaquetado, destinos de movimiento y resumen de un trabajador.
     */
    public function empleado(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        try {
            $this->jsonOk($this->explorador->expedienteDriveEmpleado($empleadoId));
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo consultar el expediente documental.');
        }
    }

    /**
     * [POST] Crea una carpeta personalizada (en Archivo General o dentro del expediente de un trabajador).
     */
    public function crearCarpeta(): void
    {
        $input = new LimpiarInputs();
        $datos = $this->leerPayloadJsonOForm($input);
        $nombre = trim((string) ($datos['nombre'] ?? ''));
        $ambito = trim((string) ($datos['ambito'] ?? 'general'));
        $empleadoId = isset($datos['empleado_id']) && is_numeric($datos['empleado_id']) && (int) $datos['empleado_id'] > 0
            ? (int) $datos['empleado_id']
            : null;
        $padreId = isset($datos['carpeta_padre_id']) && is_numeric($datos['carpeta_padre_id']) && (int) $datos['carpeta_padre_id'] > 0
            ? (int) $datos['carpeta_padre_id']
            : null;
        $color = trim((string) ($datos['color'] ?? 'marca'));

        try {
            $carpeta = $this->explorador->crearCarpeta(
                $nombre,
                $ambito,
                $empleadoId,
                $padreId,
                $this->usuarioAutenticadoId(),
                $color
            );
            $this->jsonOk($carpeta, 'Carpeta creada correctamente.', 201);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo crear la carpeta.');
        }
    }

    /**
     * [PATCH] Renombra y/o mueve una carpeta personalizada.
     */
    public function actualizarCarpeta(string $id): void
    {
        $carpetaId = $this->idPositivo($id, 'carpeta');
        if ($carpetaId === null) {
            return;
        }

        $input = new LimpiarInputs();
        $datos = $this->leerPayloadJsonOForm($input);
        $nuevoNombre = array_key_exists('nombre', $datos) ? trim((string) $datos['nombre']) : null;
        $actualizarPadre = array_key_exists('carpeta_padre_id', $datos);
        $nuevoPadreId = ($actualizarPadre && is_numeric($datos['carpeta_padre_id']) && (int) $datos['carpeta_padre_id'] > 0)
            ? (int) $datos['carpeta_padre_id']
            : null;

        try {
            $resultado = $this->explorador->actualizarCarpeta(
                $carpetaId,
                $nuevoNombre,
                $actualizarPadre,
                $nuevoPadreId,
                $this->usuarioAutenticadoId()
            );
            $this->jsonOk($resultado, 'Carpeta actualizada correctamente.');
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo actualizar la carpeta.');
        }
    }

    /**
     * [DELETE] Elimina una carpeta personalizada conservando todos los documentos intactos.
     */
    public function eliminarCarpeta(string $id): void
    {
        $carpetaId = $this->idPositivo($id, 'carpeta');
        if ($carpetaId === null) {
            return;
        }

        try {
            $this->explorador->eliminarCarpeta($carpetaId, $this->usuarioAutenticadoId());
            $this->jsonOk(['carpeta_id' => $carpetaId], 'Carpeta eliminada. Los archivos fueron conservados en su ubicación anterior.');
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo eliminar la carpeta.');
        }
    }

    /**
     * [POST] Agrupa o desagrupa carpetas de trabajadores estilo Android en la Vista General.
     */
    public function agruparEmpleados(): void
    {
        $input = new LimpiarInputs();
        $datos = $this->leerPayloadJsonOForm($input);

        $empleadoIds = $this->parsearListaIdsEnteros($datos['empleado_ids'] ?? ($datos['empleado_id'] ?? []));
        $carpetaDestinoId = isset($datos['carpeta_id']) && is_numeric($datos['carpeta_id']) && (int) $datos['carpeta_id'] > 0
            ? (int) $datos['carpeta_id']
            : null;
        $nombreNuevoGrupo = isset($datos['nombre_grupo']) ? trim((string) $datos['nombre_grupo']) : null;
        $carpetaPadreId = isset($datos['carpeta_padre_id']) && is_numeric($datos['carpeta_padre_id']) && (int) $datos['carpeta_padre_id'] > 0
            ? (int) $datos['carpeta_padre_id']
            : null;

        try {
            $resultado = $this->explorador->agruparEmpleados(
                $empleadoIds,
                $carpetaDestinoId,
                $nombreNuevoGrupo,
                $carpetaPadreId,
                $this->usuarioAutenticadoId()
            );
            $mensaje = $resultado['carpeta_id'] === null
                ? 'Carpeta devuelta al Archivo General.'
                : 'Carpetas agrupadas correctamente.';
            $this->jsonOk($resultado, $mensaje);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudieron agrupar las carpetas.');
        }
    }

    /**
     * [PATCH] Mueve un archivo a otra carpeta/subcarpeta del mismo trabajador.
     */
    public function moverDocumento(string $id): void
    {
        $docId = $this->idPositivo($id, 'documento');
        if ($docId === null) {
            return;
        }

        $input = new LimpiarInputs();
        $datos = $this->leerPayloadJsonOForm($input);
        $carpetaDestinoId = isset($datos['carpeta_id']) && is_numeric($datos['carpeta_id']) && (int) $datos['carpeta_id'] > 0
            ? (int) $datos['carpeta_id']
            : null;

        try {
            $resultado = $this->explorador->moverDocumento($docId, $carpetaDestinoId, $this->usuarioAutenticadoId());
            $this->jsonOk($resultado, 'Archivo movido correctamente.');
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo mover el archivo.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function leerPayloadJsonOForm(LimpiarInputs $input): array
    {
        $datos = $input->todo();
        if ($datos !== []) {
            return $datos;
        }

        $request = $this->app->request();
        $rawData = $request->data->getData();
        if (is_array($rawData) && $rawData !== []) {
            return $rawData;
        }

        $body = $request->getBody();
        if (is_string($body) && trim($body) !== '') {
            $decoded = json_decode($body, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    private function usuarioAutenticadoId(): ?int
    {
        try {
            $id = ContextoSesion::id();
            return is_numeric($id) && (int) $id > 0 ? (int) $id : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function tienePermisoActual(string $permiso): bool
    {
        try {
            $datos = ContextoSesion::todo();
            $permisos = $datos['permisos'] ?? [];
            if (is_array($permisos)) {
                return in_array($permiso, $permisos, true);
            }
            return true;
        } catch (Throwable) {
            return true;
        }
    }
}

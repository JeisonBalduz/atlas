<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Services\BeneficiosService;
use App\Services\CatalogosService;
use App\Services\DataTableEloquent;
use App\Services\GestorDocumentos;
use App\Utils\Config;
use flight\Engine;
use Illuminate\Database\Capsule\Manager as DB;
use Throwable;

/**
 * Controlador de asignación y aprobación de beneficios socioeconómicos conectado a BD real y Contrato Colectivo INCES.
 */
final class RegistroBeneficiosController extends BaseController
{
    private BeneficiosService $beneficiosService;
    private ?GestorDocumentos $gestorDocumentos;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        ?BeneficiosService $beneficiosService = null,
        ?GestorDocumentos $gestorDocumentos = null,
    ) {
        parent::__construct($app, $config);
        $this->beneficiosService = $beneficiosService ?? new BeneficiosService();
        $this->gestorDocumentos = $gestorDocumentos;
    }

    public function render(): void
    {
        $tiposDocumentos = $this->catalogos->tiposDocumentos();

        $this->renderVista('registro_beneficios', [
            'personas' => [],
            'total_beneficiarios' => $this->catalogos->contarPersonasElegibles(),
            'total_pendientes' => $this->beneficiosService->contarPendientes(),
            'tipos_beneficio' => $this->catalogos->tiposBeneficio(),
            'tipos_documentos' => $tiposDocumentos,
            'reglas_beneficios' => $this->beneficiosService->obtenerReglasParaCliente($tiposDocumentos),
        ]);
    }

    /**
     * [GET] Renderiza la vista de Precarga de Beneficios Masivos (`estatus = 2`).
     */
    public function renderPrecarga(): void
    {
        $this->renderVista('precarga_beneficios', [
            'tipos_beneficio' => $this->catalogos->tiposBeneficio(),
            'total_pendientes' => $this->beneficiosService->contarPendientes(),
        ]);
    }

    public function buscarPersonasParaSelect(): void
    {
        $query = $this->app->request()->query;
        $busqueda = trim((string) ($query['q'] ?? ''));
        $limite = is_numeric($query['limit'] ?? null) ? (int) $query['limit'] : 30;
        $soloEmpleados = in_array((string) ($query['solo_empleados'] ?? ''), ['1', 'true'], true);

        $this->jsonOk($this->catalogos->buscarPersonasParaSelect($busqueda, $limite, $soloEmpleados));
    }

    /**
     * [GET] Verifica si una persona ya posee documentos vigentes requeridos para un beneficio.
     */
    public function estadoDocumental(): void
    {
        $query = $this->app->request()->query;
        $personaId = is_numeric($query['persona_id'] ?? null) ? (int) $query['persona_id'] : 0;
        $beneficioId = is_numeric($query['beneficio_id'] ?? null) ? (int) $query['beneficio_id'] : 0;

        if ($personaId <= 0 || $beneficioId <= 0) {
            $this->jsonOk(['requiere_documento' => false, 'tiene_vigente' => true, 'documentos_vigentes' => []]);
            return;
        }

        try {
            $this->jsonOk($this->beneficiosService->estadoDocumentalPersonaBeneficio($personaId, $beneficioId));
        } catch (Throwable) {
            $this->jsonOk(['requiere_documento' => false, 'tiene_vigente' => false, 'documentos_vigentes' => []]);
        }
    }

    public function listar(): void
    {
        try {
            $this->jsonOk($this->beneficiosService->listar());
        } catch (Throwable) {
            $this->jsonError('No se pudieron consultar los beneficios asignados.', 500);
        }
    }

    /**
     * [POST] Procesa el DataTable Server-Side de beneficios asignados.
     */
    public function datatable(): void
    {
        $entrada = $this->entradaDataTable();

        try {
            $this->app->json($this->beneficiosService->listarDatatable($entrada), 200);
        } catch (Throwable) {
            $this->app->json(
                DataTableEloquent::error($entrada, 'No se pudieron consultar los beneficios asignados.'),
                500
            );
        }
    }

    public function store(): void
    {
        $input = new LimpiarInputs();
        $error = $input->validar(['persona_id', 'beneficio_id', 'fecha_solicitud']);
        if ($error !== null) {
            $this->jsonError($error, 422);
            return;
        }

        try {
            $aprobadaRaw = $input->get('fecha_aprobada');
            $fechaAprobada = is_string($aprobadaRaw) && trim($aprobadaRaw) !== '' ? trim($aprobadaRaw) : null;
            $tipoDocRaw = $input->get('tipo_documento_id');
            $tipoDocId = is_numeric($tipoDocRaw) && (int) $tipoDocRaw > 0 ? (int) $tipoDocRaw : null;

            $archivoSoporte = $this->archivoSubido('archivo_soporte');

            $gestor = $this->gestorDocumentos ?? new GestorDocumentos(
                DB::connection(),
                dirname(__DIR__, 2) . '/app/storage/DocumentosInces'
            );

            $estatusRaw = $input->get('estatus');
            $estatus = is_numeric($estatusRaw) && (int) $estatusRaw > 0 ? (int) $estatusRaw : null;

            $registro = $this->beneficiosService->registrar(
                (int) $input->get('persona_id'),
                (int) $input->get('beneficio_id'),
                trim((string) $input->get('fecha_solicitud')),
                $fechaAprobada,
                $archivoSoporte,
                $tipoDocId,
                $gestor,
                true,
                $estatus
            );

            $this->jsonOk(['dtbeneficio_id' => (int) $registro->dtbeneficio_id], 'Beneficio asignado correctamente conforme al Contrato Colectivo.', 201);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo asignar el beneficio.');
        }
    }

    public function cargaMasiva(): void
    {
        $input = new LimpiarInputs();
        $beneficioId = (int) $input->get('beneficio_id', 0);
        $tipoAsignacion = trim((string) $input->get('tipo_asignacion', ''));

        try {
            $resultado = $this->beneficiosService->generarCargaMasiva($beneficioId, $tipoAsignacion);
            $insertados = (int) ($resultado['insertados'] ?? 0);

            $this->jsonOk(
                $resultado,
                $insertados > 0
                    ? "Precarga generada con {$insertados} beneficiarios pendientes por aprobar."
                    : 'No hay beneficiarios nuevos por agregar a la precarga.',
                201
            );
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo realizar la carga masiva del beneficio.');
        }
    }

    /**
     * Recibe el ID del beneficio asignado y los datos enviados; actualiza beneficiario, tipo, fechas y soporte.
     */
    public function update(string $id): void
    {
        $dtId = $this->idPositivo($id, 'beneficio');
        if ($dtId === null) {
            return;
        }

        $input = new LimpiarInputs();
        $error = $input->validar(['persona_id', 'beneficio_id', 'fecha_solicitud']);
        if ($error !== null) {
            $this->jsonError($error, 422);
            return;
        }

        try {
            $aprobadaRaw = $input->get('fecha_aprobada');
            $fechaAprobada = is_string($aprobadaRaw) && trim($aprobadaRaw) !== '' ? trim($aprobadaRaw) : null;
            $tipoDocRaw = $input->get('tipo_documento_id');
            $tipoDocId = is_numeric($tipoDocRaw) && (int) $tipoDocRaw > 0 ? (int) $tipoDocRaw : null;

            $archivoSoporte = $this->archivoSubido('archivo_soporte');

            $gestor = $this->gestorDocumentos ?? new GestorDocumentos(
                DB::connection(),
                dirname(__DIR__, 2) . '/app/storage/DocumentosInces'
            );

            $estatusRaw = $input->get('estatus');
            $estatus = is_numeric($estatusRaw) && (int) $estatusRaw > 0 ? (int) $estatusRaw : null;

            $registro = $this->beneficiosService->actualizar(
                $dtId,
                (int) $input->get('persona_id'),
                (int) $input->get('beneficio_id'),
                trim((string) $input->get('fecha_solicitud')),
                $fechaAprobada,
                $archivoSoporte,
                $tipoDocId,
                $gestor,
                true,
                $estatus
            );

            $this->jsonOk([
                'dtbeneficio_id' => (int) $registro->dtbeneficio_id,
                'persona_id' => (int) $registro->persona_id,
                'beneficio_id' => (int) $registro->beneficio_id,
            ], 'Beneficio actualizado correctamente.');
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo actualizar el beneficio.');
        }
    }

    public function aprobar(string $id): void
    {
        $dtId = $this->idPositivo($id, 'beneficio');
        if ($dtId === null) {
            return;
        }

        try {
            $registro = $this->beneficiosService->aprobar($dtId);
            $this->jsonOk([
                'dtbeneficio_id' => (int) $registro->dtbeneficio_id,
                'fecha_aprobada' => $registro->fecha_aprobada?->format('Y-m-d'),
                'estatus' => (int) $registro->estatus,
            ], 'Beneficio aprobado correctamente.');
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo aprobar el beneficio.');
        }
    }

    /**
     * [GET] Lista los registros pendientes en precarga filtrados opcionalmente por tipo de persona y beneficio.
     */
    public function listarPrecarga(): void
    {
        $query = $this->app->request()->query;
        $tipoRaw = trim((string) ($query['tipo_persona'] ?? ''));
        $tipoPersona = in_array($tipoRaw, ['empleado', 'familiar'], true) ? $tipoRaw : null;
        $beneficioRaw = $query['beneficio_id'] ?? null;
        $beneficioId = is_numeric($beneficioRaw) && (int) $beneficioRaw > 0 ? (int) $beneficioRaw : null;

        try {
            $datos = $this->beneficiosService->listarPrecarga($tipoPersona, $beneficioId);
            $this->app->json([
                'ok' => true,
                'data' => $datos,
                'total_pendientes' => $this->beneficiosService->contarPendientes(),
            ], 200);
        } catch (Throwable) {
            $this->jsonError('No se pudo consultar la precarga de beneficios.', 500);
        }
    }

    /**
     * [POST] Agrega manualmente una persona (empleado o familiar) a la precarga pendiente.
     */
    public function agregarPrecarga(): void
    {
        $input = new LimpiarInputs();
        $personaId = (int) $input->get('persona_id', 0);
        $beneficioId = (int) $input->get('beneficio_id', 0);

        if ($personaId <= 0 || $beneficioId <= 0) {
            $this->jsonError('Selecciona una persona y un tipo de beneficio válidos.', 422);
            return;
        }

        try {
            $registro = $this->beneficiosService->agregarAPrecarga($personaId, $beneficioId);
            $this->jsonOk([
                'dtbeneficio_id' => (int) $registro->dtbeneficio_id,
                'total_pendientes' => $this->beneficiosService->contarPendientes(),
            ], 'Persona agregada a la precarga pendiente.', 201);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo agregar la persona a la precarga.');
        }
    }

    /**
     * [POST] Guarda cambios en la precarga eliminando las filas desmarcadas.
     */
    public function actualizarPrecarga(): void
    {
        $input = new LimpiarInputs();
        $idsExcluidos = $this->parsearListaIdsEnteros($input->get('excluidos', []));

        try {
            $eliminados = $this->beneficiosService->actualizarPrecarga($idsExcluidos);
            $this->jsonOk([
                'eliminados' => $eliminados,
                'total_pendientes' => $this->beneficiosService->contarPendientes(),
            ], $eliminados > 0
                ? "Precarga actualizada ({$eliminados} registro(s) excluidos)."
                : 'Cambios de precarga verificados.');
        } catch (Throwable) {
            $this->jsonError('No se pudieron guardar los cambios de la precarga.', 500);
        }
    }

    /**
     * [POST] Aprueba todos los registros pendientes de la precarga asignándoles fecha de aprobación de hoy.
     */
    public function aprobarPrecarga(): void
    {
        $input = new LimpiarInputs();
        $idsExcluidos = $this->parsearListaIdsEnteros($input->get('excluidos', []));

        try {
            $aprobados = $this->beneficiosService->aprobarPrecarga($idsExcluidos);
            if ($aprobados === 0) {
                $this->jsonError('No hay registros seleccionados en precarga para aprobar.', 422);
                return;
            }

            $this->jsonOk([
                'aprobados' => $aprobados,
            ], "Carga masiva aprobada correctamente para {$aprobados} beneficiario(s).");
        } catch (Throwable) {
            $this->jsonError('No se pudo aprobar la precarga masiva de beneficios.', 500);
        }
    }

    /**
     * [POST] Cancela y elimina de forma irreversible toda la precarga pendiente.
     */
    public function cancelarPrecarga(): void
    {
        try {
            $eliminados = $this->beneficiosService->cancelarPrecarga();
            $this->jsonOk([
                'eliminados' => $eliminados,
            ], 'Precarga masiva cancelada en su totalidad.');
        } catch (Throwable) {
            $this->jsonError('No se pudo cancelar la precarga masiva.', 500);
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Services\BeneficiosService;
use App\Services\CatalogosService;
use App\Services\ElegibilidadBeneficiosService;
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
    private ElegibilidadBeneficiosService $elegibilidadService;
    private ?GestorDocumentos $gestorDocumentos;

    public function __construct(
        Engine $app,
        Config $config,
        private CatalogosService $catalogos,
        ?BeneficiosService $beneficiosService = null,
        ?GestorDocumentos $gestorDocumentos = null,
        ?ElegibilidadBeneficiosService $elegibilidadService = null,
    ) {
        parent::__construct($app, $config);
        $this->beneficiosService = $beneficiosService ?? new BeneficiosService();
        $this->gestorDocumentos = $gestorDocumentos;
        $this->elegibilidadService = $elegibilidadService ?? new ElegibilidadBeneficiosService();
    }

    public function render(): void
    {
        $tiposDocumentos = $this->catalogos->tiposDocumentos();

        $this->renderVista('registro_beneficios', [
            'personas' => [],
            'total_beneficiarios' => $this->catalogos->contarPersonasElegibles(),
            'total_pendientes' => $this->beneficiosService->contarPendientes(),
            'tipos_beneficio' => $this->catalogos->tiposBeneficio(),
            'tipos_beneficio_meta' => $this->catalogos->tiposBeneficioConDestinatario(),
            'tipos_parentesco' => $this->catalogos->tiposParentesco(),
            'tipos_documentos' => $tiposDocumentos,
            'reglas_beneficios' => $this->beneficiosService->obtenerReglasParaCliente($tiposDocumentos),
        ]);
    }

    /**
     * [GET] Renderiza la vista de Precarga de Beneficios Masivos (`estatus = 2`).
     */
    public function renderPrecarga(): void
    {
        $tiposDocumentos = $this->catalogos->tiposDocumentos();

        $this->renderVista('precarga_beneficios', [
            'tipos_beneficio' => $this->catalogos->tiposBeneficio(),
            'tipos_beneficio_meta' => $this->catalogos->tiposBeneficioConDestinatario(),
            'tipos_documentos' => $tiposDocumentos,
            'reglas_beneficios' => $this->beneficiosService->obtenerReglasParaCliente($tiposDocumentos),
            'departamentos' => $this->catalogos->departamentos(true),
            'dependencias' => $this->catalogos->dependencias(true),
            'total_pendientes' => $this->beneficiosService->contarPendientes(),
        ]);
    }

    public function buscarPersonasParaSelect(): void
    {
        $query = $this->app->request()->query;
        $busqueda = trim((string) ($query['q'] ?? ''));
        $limite = is_numeric($query['limit'] ?? null) ? (int) $query['limit'] : 30;
        $soloEmpleados = in_array((string) ($query['solo_empleados'] ?? ''), ['1', 'true'], true);
        $tipoRaw = strtolower(trim((string) ($query['tipo_persona'] ?? '')));
        $tipoPersona = in_array($tipoRaw, ['empleado', 'familiar'], true) ? $tipoRaw : null;

        $this->jsonOk($this->catalogos->buscarPersonasParaSelect($busqueda, $limite, $soloEmpleados, $tipoPersona));
    }

    /**
     * [GET] Evalúa integralmente los beneficios asignados y elegibles de un trabajador y su carga familiar.
     */
    public function elegibilidadEmpleado(string $empleadoId): void
    {
        $id = $this->idPositivo($empleadoId, 'empleado');
        if ($id === null) {
            return;
        }

        try {
            $this->jsonOk($this->elegibilidadService->consultarElegibilidadIntegral($id));
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, 'No se pudo consultar la elegibilidad de beneficios del trabajador.');
        }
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
        $this->responderDataTable(
            fn (array $entrada): array => $this->beneficiosService->listarDatatable($entrada),
            'No se pudieron consultar los beneficios asignados.'
        );
    }

    /**
     * [POST] Registra la asignación individual de un beneficio validando reglas contractuales y soporte.
     */
    public function store(): void
    {
        $input = new LimpiarInputs();
        $error = $input->validar(['persona_id', 'beneficio_id', 'fecha_solicitud']);
        if ($error !== null) {
            $this->jsonError($error, 422);
            return;
        }

        try {
            $datos = $this->extraerDatosFormularioBeneficio($input);
            $registro = $this->beneficiosService->registrar(
                $datos['persona_id'],
                $datos['beneficio_id'],
                $datos['fecha_solicitud'],
                $datos['fecha_aprobada'],
                $datos['archivo_soporte'],
                $datos['tipo_documento_id'],
                $this->resolverGestorDocumentos(),
                true,
                $datos['estatus']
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
            $elegibles = (int) ($resultado['elegibles_encontrados'] ?? 0);

            $mensaje = $insertados > 0
                ? "Precarga generada con {$insertados} beneficiario(s) elegible(s) pendientes por aprobar."
                : ($elegibles === 0
                    ? 'Ningún beneficiario cumple los requisitos contractuales de este beneficio para la carga masiva.'
                    : 'Todos los beneficiarios elegibles ya fueron agregados a la precarga o solicitados hoy.');

            $this->jsonOk(
                $resultado,
                $mensaje,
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
            $datos = $this->extraerDatosFormularioBeneficio($input);
            $registro = $this->beneficiosService->actualizar(
                $dtId,
                $datos['persona_id'],
                $datos['beneficio_id'],
                $datos['fecha_solicitud'],
                $datos['fecha_aprobada'],
                $datos['archivo_soporte'],
                $datos['tipo_documento_id'],
                $this->resolverGestorDocumentos(),
                true,
                $datos['estatus']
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

    /**
     * Extrae y normaliza los campos compartidos del formulario de registro/edición de beneficios.
     *
     * @return array{persona_id: int, beneficio_id: int, fecha_solicitud: string, fecha_aprobada: ?string, tipo_documento_id: ?int, archivo_soporte: ?array<string, mixed>, estatus: ?int}
     */
    private function extraerDatosFormularioBeneficio(LimpiarInputs $input): array
    {
        $aprobadaRaw = $input->get('fecha_aprobada');
        $tipoDocRaw = $input->get('tipo_documento_id');
        $estatusRaw = $input->get('estatus');

        return [
            'persona_id' => (int) $input->get('persona_id'),
            'beneficio_id' => (int) $input->get('beneficio_id'),
            'fecha_solicitud' => trim((string) $input->get('fecha_solicitud')),
            'fecha_aprobada' => is_string($aprobadaRaw) && trim($aprobadaRaw) !== '' ? trim($aprobadaRaw) : null,
            'tipo_documento_id' => is_numeric($tipoDocRaw) && (int) $tipoDocRaw > 0 ? (int) $tipoDocRaw : null,
            'archivo_soporte' => $this->archivoSubido('archivo_soporte'),
            'estatus' => is_numeric($estatusRaw) && (int) $estatusRaw > 0 ? (int) $estatusRaw : null,
        ];
    }

    /**
     * Resuelve el gestor documental inyectado o instancia la configuración por defecto de DocumentosInces.
     */
    private function resolverGestorDocumentos(): GestorDocumentos
    {
        return $this->gestorDocumentos ?? new GestorDocumentos(
            DB::connection(),
            dirname(__DIR__, 2) . '/app/storage/DocumentosInces'
        );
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
     * [GET] Lista los registros pendientes en precarga filtrados por tipo de persona, beneficio, departamento y dependencia.
     */
    public function listarPrecarga(): void
    {
        $query = $this->app->request()->query;
        $tipoRaw = trim((string) ($query['tipo_persona'] ?? ''));
        $tipoPersona = in_array($tipoRaw, ['empleado', 'familiar'], true) ? $tipoRaw : null;
        $beneficioRaw = $query['beneficio_id'] ?? null;
        $beneficioId = is_numeric($beneficioRaw) && (int) $beneficioRaw > 0 ? (int) $beneficioRaw : null;
        $departamentoRaw = $query['departamento_id'] ?? null;
        $departamentoId = is_numeric($departamentoRaw) && (int) $departamentoRaw > 0 ? (int) $departamentoRaw : null;
        $dependenciaRaw = $query['dependencia_id'] ?? null;
        $dependenciaId = is_numeric($dependenciaRaw) && (int) $dependenciaRaw > 0 ? (int) $dependenciaRaw : null;

        try {
            $datos = $this->beneficiosService->listarPrecarga($tipoPersona, $beneficioId, $departamentoId, $dependenciaId);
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
        $tipoRaw = strtolower(trim((string) $input->get('tipo_persona', '')));
        $tipoPersona = in_array($tipoRaw, ['empleado', 'familiar'], true) ? $tipoRaw : null;
        $tipoDocRaw = $input->get('tipo_documento_id');
        $tipoDocumentoId = is_numeric($tipoDocRaw) && (int) $tipoDocRaw > 0 ? (int) $tipoDocRaw : null;
        $archivoSoporte = $this->archivoSubido('archivo_soporte');

        if ($personaId <= 0 || $beneficioId <= 0) {
            $this->jsonError('Selecciona una persona y un tipo de beneficio válidos.', 422);
            return;
        }

        try {
            $registro = $this->beneficiosService->agregarAPrecarga(
                $personaId,
                $beneficioId,
                $archivoSoporte,
                $tipoDocumentoId,
                $this->resolverGestorDocumentos(),
                true,
                $tipoPersona
            );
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

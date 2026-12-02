<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Model\Personas\DocumentosModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\FamiliaresModel;
use App\Model\Personas\PersonasModel;
use App\Services\CatalogosService;
use App\Services\GestorDocumentos;
use App\Utils\Config;
use finfo;
use flight\Engine;
use Throwable;

/**
 * Sub-controlador especializado en carga, reemplazo, listado y descarga segura de documentos.
 */
final class DocumentosController extends BaseController
{
    private CatalogosService $catalogos;

    public function __construct(
        Engine $app,
        Config $config,
        private ?GestorDocumentos $gestorDocumentos = null,
        ?CatalogosService $catalogos = null,
    ) {
        parent::__construct($app, $config);
        $this->catalogos = $catalogos ?? new CatalogosService();
    }

    /**
     * [GET] Redirecciona al Explorador de Archivos si se accede al controlador como vista.
     */
    public function render(): void
    {
        $this->app->redirect('/archivos');
    }

    /**
     * [GET] Lista los documentos personales y familiares de un trabajador.
     */
    public function listarDocumentos(string $id): void
    {
        $empleadoId = $this->idPositivo($id, 'empleado');
        if ($empleadoId === null) {
            return;
        }

        $empleado = EmpleadosModel::query()
            ->with([
                'persona:persona_id,nacionalidad,cedula,primer_nombre,segundo_nombre,primer_apellido,segundo_apellido',
                'persona.documentos.tipoDocumento',
                'familiares:familia_id,empleado_id,persona_id,parentesco_id',
                'familiares.persona:persona_id,nacionalidad,cedula,primer_nombre,segundo_nombre,primer_apellido,segundo_apellido',
                'familiares.persona.documentos.tipoDocumento',
                'familiares.tipoParentesco',
            ])
            ->find($empleadoId);

        if (!$empleado instanceof EmpleadosModel || !$empleado->persona instanceof PersonasModel) {
            $this->jsonError('Trabajador no encontrado.', 404);
            return;
        }

        $personales = $empleado->persona->documentos
            ->sortBy('documentos_id')
            ->map(static fn (DocumentosModel $documento): array => self::formatearDocumento($documento))
            ->values()
            ->all();

        $familiaresDocs = [];
        foreach ($empleado->familiares as $familiar) {
            if (!$familiar instanceof FamiliaresModel || !$familiar->persona instanceof PersonasModel) {
                continue;
            }
            foreach ($familiar->persona->documentos->sortBy('documentos_id') as $documento) {
                $item = self::formatearDocumento($documento);
                $item['familia_id'] = (int) $familiar->familia_id;
                $item['parentesco'] = (string) ($familiar->tipoParentesco?->parentesco ?? '');
                $item['propietario_nombre'] = CatalogosService::nombreCompletoPersona($familiar->persona);
                $familiaresDocs[] = $item;
            }
        }

        $this->app->json([
            'ok' => true,
            'empleado_id' => $empleadoId,
            'personales' => $personales,
            'familiares' => $familiaresDocs,
        ], 200);
    }

    /**
     * [POST] Sube un documento nuevo marcándolo como Vigente.
     */
    public function subirDocumento(): void
    {
        if ($this->gestorDocumentos === null) {
            $this->jsonError('Servicio documental no disponible.', 500);
            return;
        }

        $input = new LimpiarInputs();
        $error = $input->validar(['tipo_documento_id', 'empleado_id']);
        if ($error !== null) {
            $this->jsonError($error, 422);
            return;
        }

        $tipoDocumentoId = $input->entero('tipo_documento_id', 0);
        $empleadoId = $input->entero('empleado_id', 0);
        $familiaId = $input->enteroPositivoONulo('familia_id');
        $entradaArchivo = $this->archivoSubido('archivo');

        if ($entradaArchivo === null) {
            $this->jsonError('Debe adjuntar un archivo en el campo "archivo".', 422);
            return;
        }

        try {
            $documento = $this->gestorDocumentos->subir($entradaArchivo, $tipoDocumentoId, $empleadoId, $familiaId);
            $payload = self::formatearDocumento($documento);
            $activadoAutomaticamente = false;
            $resumenRecaudos = null;

            if ($familiaId === null && $empleadoId > 0) {
                $empleado = EmpleadosModel::query()->find($empleadoId);
                if ($empleado instanceof EmpleadosModel) {
                    $recaudos = $this->catalogos->recaudosParaEmpleado(
                        (int) $empleado->estado_civil_id,
                        (int) $empleado->nivel_academico_id,
                        (int) $empleado->persona_id,
                        $empleado->cargo_id !== null ? (int) $empleado->cargo_id : null
                    );
                    $resumenRecaudos = $this->catalogos->resumenRecaudos($recaudos);

                    if ((int) $empleado->estatus_actual === 2 && !empty($resumenRecaudos['completos'])) {
                        $empleado->estatus_actual = 1;
                        $empleado->save();
                        $activadoAutomaticamente = true;
                    }
                }
            }

            $payload['activado_automaticamente'] = $activadoAutomaticamente;
            $payload['resumen'] = $resumenRecaudos;

            $mensaje = $activadoAutomaticamente
                ? 'Documento cargado como Vigente. El trabajador completó todos sus recaudos obligatorios y fue activado en nómina.'
                : 'Documento cargado como Vigente.';

            $this->jsonOk($payload, $mensaje, 201);
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, $excepcion->getMessage() ?: 'Error al cargar el documento.', 500);
        }
    }

    /**
     * [POST] Reemplaza un documento pasando la versión previa a No vigente.
     */
    public function reemplazarDocumento(string $id): void
    {
        if ($this->gestorDocumentos === null) {
            $this->jsonError('Servicio documental no disponible.', 500);
            return;
        }

        $docId = $this->idPositivo($id, 'documento');
        if ($docId === null) {
            return;
        }

        $input = new LimpiarInputs();
        $entradaArchivo = $this->archivoSubido('archivo');
        if ($entradaArchivo === null) {
            $this->jsonError('Debe adjuntar el nuevo archivo en el campo "archivo".', 422);
            return;
        }

        $nuevoTipoId = $input->enteroPositivoONulo('tipo_documento_id');
        $empleadoId = $input->enteroPositivoONulo('empleado_id');
        $familiaId = $input->enteroPositivoONulo('familia_id');

        try {
            $documento = $this->gestorDocumentos->reemplazar($docId, $entradaArchivo, $nuevoTipoId, $empleadoId, $familiaId);
            $this->jsonOk(self::formatearDocumento($documento), 'Documento actualizado; versión anterior pasada a No vigente.');
        } catch (Throwable $excepcion) {
            $this->responderExcepcion($excepcion, $excepcion->getMessage() ?: 'Error al reemplazar el documento.', 500);
        }
    }

    /**
     * [GET] Sirve de forma segura un documento físico almacenado en DocumentosInces.
     */
    public function descargarDocumento(string $id): void
    {
        if ($this->gestorDocumentos === null) {
            $this->app->halt(500, 'Servicio documental no disponible.');
            return;
        }

        $documento = ctype_digit($id) && (int) $id > 0 ? DocumentosModel::query()->find((int) $id) : null;
        if (!$documento instanceof DocumentosModel) {
            $this->app->halt(404, 'Documento no encontrado.');
            return;
        }

        try {
            $rutaAbsoluta = $this->gestorDocumentos->rutaAbsoluta($documento);
        } catch (Throwable $excepcion) {
            $codigo = $excepcion->getCode();
            $codigoHttp = is_int($codigo) && $codigo >= 400 && $codigo < 600 ? $codigo : 404;
            $this->app->halt($codigoHttp, $excepcion->getMessage());
            return;
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($rutaAbsoluta);
        $mimesPermitidos = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
        if (!is_string($mime) || !in_array($mime, $mimesPermitidos, true)) {
            $this->app->halt(415, 'Tipo de archivo no permitido.');
            return;
        }

        $disposicion = ($this->app->request()->query['descargar'] ?? '') === '1' ? 'attachment' : 'inline';
        $nombreSeguro = str_replace(["\r", "\n", '"'], '', (string) $documento->nombre_original) ?: basename($rutaAbsoluta);

        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header('Content-Type: ' . $mime);
        header('Content-Disposition: ' . $disposicion . '; filename="' . $nombreSeguro . '"');
        if (($tamano = filesize($rutaAbsoluta)) !== false) {
            header('Content-Length: ' . (string) $tamano);
        }

        readfile($rutaAbsoluta);
        if (empty(getenv('PHPUNIT_TEST')) && PHP_SAPI !== 'cli') {
            exit;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function formatearDocumento(DocumentosModel $documento): array
    {
        return [
            'documentos_id' => (int) $documento->documentos_id,
            'tipo_documento_id' => (int) $documento->tipo_documento_id,
            'tipo_documento' => (string) ($documento->tipoDocumento?->tipo_documentos ?? ''),
            'persona_id' => (int) $documento->persona_id,
            'codigo' => (string) ($documento->codigo ?? ''),
            'ruta' => (string) $documento->ruta,
            'estatus_documento' => (string) ($documento->estatus_documento ?? 'Vigente'),
            'nombre_original' => (string) $documento->nombre_original,
            'tamano' => (int) $documento->tamano,
            'formato' => (string) ($documento->formato ?? ''),
            'mime_type' => (string) ($documento->formato ?? ''),
            'fecha_subida' => $documento->fecha_subida ? $documento->fecha_subida->format('Y-m-d') : null,
            'url_descarga' => '/documentos/' . (int) $documento->documentos_id,
        ];
    }
}

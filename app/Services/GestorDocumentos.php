<?php

declare(strict_types=1);

namespace App\Services;

use App\Model\Catalogos\TipoDocumentosModel;
use App\Model\Personas\DocumentosModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\FamiliaresModel;
use App\Model\Personas\PersonasModel;
use DateTimeImmutable;
use finfo;
use Illuminate\Database\ConnectionInterface;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Servicio unificado y directo para carga, reemplazo y control de vigencia de documentos.
 * Regla obligatoria: al subir un archivo nuevo de un documento ya cargado para la misma persona,
 * el registro anterior cambia de 'Vigente' a 'No vigente' y el nuevo queda 'Vigente'.
 */
final class GestorDocumentos
{
    /** @var array<string, list<string>> */
    private const MIME_POR_EXTENSION = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
    ];

    /** @var list<string> */
    private const EXTENSIONES_PELIGROSAS = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8',
        'exe', 'sh', 'bat', 'cmd', 'com', 'js', 'mjs', 'html', 'htm', 'svg', 'asp', 'aspx', 'jsp',
    ];

    private int $tamanoMaximoBytes;

    public function __construct(
        private ConnectionInterface $db,
        private string $raizAlmacenamiento,
        int $tamanoMaximoBytes = 5242880,
    ) {
        $this->tamanoMaximoBytes = $tamanoMaximoBytes > 0 ? $tamanoMaximoBytes : 5242880;
    }

    /**
     * Valida, guarda en disco y registra el documento como 'Vigente', marcando como 'No vigente'
     * cualquier versión anterior del mismo tipo para la misma persona.
     *
     * @param array<string, mixed> $archivo
     */
    public function subir(
        array $archivo,
        int $tipoDocumentoId,
        int $empleadoId,
        ?int $familiaId = null,
        bool $esSubidaHttp = true
    ): DocumentosModel {
        $validado = $this->validarArchivo($archivo, $esSubidaHttp);
        $ahora = new DateTimeImmutable();
        $destino = $this->construirDestino($tipoDocumentoId, $empleadoId, $familiaId, $validado['extension'], $ahora);
        $rutaFisica = $this->guardarEnDisco($validado['tmp_name'], $destino['carpeta_relativa'], $destino['nombre_archivo'], $esSubidaHttp);

        try {
            $documento = $this->registrarVersionVigente($destino, $validado, $ahora);
        } catch (Throwable $excepcion) {
            if (is_file($rutaFisica)) {
                @unlink($rutaFisica);
            }
            throw $excepcion;
        }

        $documento->load(['tipoDocumento', 'persona']);

        return $documento;
    }

    /**
     * Reemplaza un documento existente marcándolo como 'No vigente' y creando el nuevo como 'Vigente'.
     *
     * @param array<string, mixed> $archivo
     */
    public function reemplazar(
        int $documentoId,
        array $archivo,
        ?int $nuevoTipoDocumentoId = null,
        ?int $empleadoId = null,
        ?int $familiaId = null,
        bool $esSubidaHttp = true
    ): DocumentosModel {
        $validado = $this->validarArchivo($archivo, $esSubidaHttp);

        $anterior = DocumentosModel::query()->with(['persona.empleado', 'persona.familiares'])->find($documentoId);
        if (!$anterior instanceof DocumentosModel) {
            throw new InvalidArgumentException("El documento #{$documentoId} no existe.", 404);
        }

        $propietario = $this->resolverPropietario($anterior, $empleadoId, $familiaId);
        $ahora = new DateTimeImmutable();
        $destino = $this->construirDestino(
            $nuevoTipoDocumentoId ?? (int) $anterior->tipo_documento_id,
            $propietario['empleado_id'],
            $propietario['familia_id'],
            $validado['extension'],
            $ahora
        );

        $rutaNuevaFisica = $this->guardarEnDisco($validado['tmp_name'], $destino['carpeta_relativa'], $destino['nombre_archivo'], $esSubidaHttp);

        try {
            $nuevo = $this->registrarVersionVigente($destino, $validado, $ahora, $anterior);
        } catch (Throwable $excepcion) {
            if (is_file($rutaNuevaFisica)) {
                @unlink($rutaNuevaFisica);
            }
            throw $excepcion;
        }

        $nuevo->load(['tipoDocumento', 'persona']);

        return $nuevo;
    }

    /**
     * Desactiva la versión vigente anterior (y el documento reemplazado si aplica) y registra el nuevo documento como `'Vigente'`.
     *
     * @param array<string, mixed> $destino
     * @param array<string, mixed> $validado
     */
    private function registrarVersionVigente(
        array $destino,
        array $validado,
        DateTimeImmutable $ahora,
        ?DocumentosModel $anterior = null
    ): DocumentosModel {
        /** @var DocumentosModel $documento */
        $documento = $this->db->transaction(static function () use ($destino, $validado, $ahora, $anterior): DocumentosModel {
            if ($anterior instanceof DocumentosModel) {
                $anterior->estatus_documento = 'No vigente';
                $anterior->save();
            }

            DocumentosModel::query()
                ->where('persona_id', $destino['persona_id'])
                ->where('tipo_documento_id', $destino['tipo_documento_id'])
                ->where('estatus_documento', 'Vigente')
                ->update(['estatus_documento' => 'No vigente']);

            return DocumentosModel::query()->create([
                'tipo_documento_id' => $destino['tipo_documento_id'],
                'persona_id' => $destino['persona_id'],
                'codigo' => $destino['codigo'],
                'ruta' => $destino['ruta_relativa'],
                'estatus_documento' => 'Vigente',
                'nombre_original' => $validado['nombre_original'],
                'tamano' => $validado['tamano'],
                'formato' => $validado['extension'],
                'fecha_subida' => $ahora,
            ]);
        });

        return $documento;
    }

    public function rutaAbsoluta(DocumentosModel $documento): string
    {
        $rutaRelativa = (string) $documento->ruta;
        $raizReal = realpath($this->raizAlmacenamiento);

        if ($rutaRelativa === '' || str_contains($rutaRelativa, '..') || str_contains($rutaRelativa, "\0")) {
            throw new RuntimeException('La ruta documental registrada no es válida.', 400);
        }

        if ($raizReal === false) {
            throw new InvalidArgumentException('El directorio DocumentosInces no existe.', 404);
        }

        $archivoReal = realpath($raizReal . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($rutaRelativa, '/\\')));
        if ($archivoReal === false || !is_file($archivoReal) || !str_starts_with($archivoReal, $raizReal . DIRECTORY_SEPARATOR)) {
            throw new InvalidArgumentException('El archivo del documento no existe en disco.', 404);
        }

        return $archivoReal;
    }

    /**
     * Genera o recupera el Expediente Médico del trabajador dentro de `DocumentosInces/{carpetaTitular}/expediente-medico/`.
     * Crea la carpeta física y un PDF oficial de apertura registrado en `documentos` para que aparezca en el explorador.
     *
     * @param array<string, mixed> $resumenReposos
     */
    public function abrirExpedienteMedico(int $empleadoId, array $resumenReposos = []): DocumentosModel
    {
        $empleado = $empleadoId > 0 ? EmpleadosModel::query()->with('persona')->find($empleadoId) : null;
        $titular = $empleado instanceof EmpleadosModel ? $empleado->getRelationValue('persona') : null;
        if (!$empleado instanceof EmpleadosModel || !$titular instanceof PersonasModel) {
            throw new InvalidArgumentException("No existe el trabajador #{$empleadoId}.", 404);
        }

        $personaId = (int) $titular->persona_id;
        $existente = DocumentosModel::query()
            ->where('persona_id', $personaId)
            ->where('estatus_documento', 'Vigente')
            ->where('ruta', 'like', '%/expediente-medico/%')
            ->where('codigo', 'like', 'EM%')
            ->orderByDesc('documentos_id')
            ->first();

        if ($existente instanceof DocumentosModel) {
            try {
                $this->rutaAbsoluta($existente);
                $existente->load(['tipoDocumento', 'persona']);
                return $existente;
            } catch (Throwable) {
                // Si el archivo físico faltaba en disco, se regenera debajo
            }
        }

        $ahora = new DateTimeImmutable();
        $nacionalidad = strtoupper((string) $titular->nacionalidad ?: 'V');
        $cedula = (int) $titular->cedula;
        $carpetaTitular = sprintf('%s%d-E%d', $nacionalidad, $cedula, (int) $empleado->empleado_id);
        $carpetaRelativa = "{$carpetaTitular}/expediente-medico";
        $hash = strtoupper(bin2hex(random_bytes(3)));
        $nombreArchivo = sprintf('expediente-medico_%s_%s.pdf', $ahora->format('Ymd-His'), strtolower($hash));
        $rutaRelativa = "{$carpetaRelativa}/{$nombreArchivo}";
        $codigo = substr(sprintf('EM%d-%s', (int) $empleado->empleado_id, $hash), 0, 10);

        $nombreTrabajador = trim(implode(' ', array_filter([
            (string) $titular->primer_nombre,
            (string) $titular->segundo_nombre,
            (string) $titular->primer_apellido,
            (string) $titular->segundo_apellido,
        ])));
        $totalReposos = (int) ($resumenReposos['total_reposos'] ?? 4);
        $observacion = trim((string) ($resumenReposos['observacion'] ?? 'Apertura automática al alcanzar 4 reposos médicos registrados.'));

        $contenidoPdf = $this->generarPdfTextoSimple([
            'INSTITUTO NACIONAL DE CAPACITACION Y EDUCACION SOCIALISTA (INCES)',
            'APERTURA DE EXPEDIENTE MEDICO DEL TRABAJADOR',
            '------------------------------------------------------------------',
            'Fecha de apertura: ' . $ahora->format('d/m/Y H:i'),
            'Trabajador: ' . ($nombreTrabajador !== '' ? $nombreTrabajador : 'Trabajador #' . $empleadoId),
            'Cedula de Identidad: ' . $nacionalidad . '-' . $cedula,
            'Total de reposos registrados: ' . $totalReposos,
            'Estado del expediente: Abierto automaticamente',
            'Documento complementario opcional: Forma 14-08 (IVSS)',
            'Observacion: ' . $observacion,
        ]);

        $carpetaDestino = $this->raizAlmacenamiento . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $carpetaRelativa);
        if (!is_dir($carpetaDestino) && !@mkdir($carpetaDestino, 0750, true) && !is_dir($carpetaDestino)) {
            throw new RuntimeException('No se pudo crear la carpeta del Expediente Médico.', 500);
        }

        $rutaFisica = $carpetaDestino . DIRECTORY_SEPARATOR . $nombreArchivo;
        if (@file_put_contents($rutaFisica, $contenidoPdf) === false) {
            throw new RuntimeException('No se pudo generar el archivo del Expediente Médico.', 500);
        }

        try {
            /** @var DocumentosModel $documento */
            $documento = $this->db->transaction(static function () use (
                $personaId,
                $codigo,
                $rutaRelativa,
                $nacionalidad,
                $cedula,
                $contenidoPdf,
                $ahora
            ): DocumentosModel {
                DocumentosModel::query()
                    ->where('persona_id', $personaId)
                    ->where('codigo', 'like', 'EM%')
                    ->where('estatus_documento', 'Vigente')
                    ->update(['estatus_documento' => 'No vigente']);

                return DocumentosModel::query()->create([
                    'tipo_documento_id' => AusenciasRepososService::TIPO_DOC_INFORME_MEDICO,
                    'persona_id' => $personaId,
                    'codigo' => $codigo,
                    'ruta' => $rutaRelativa,
                    'estatus_documento' => 'Vigente',
                    'nombre_original' => "Expediente_Medico_{$nacionalidad}{$cedula}.pdf",
                    'tamano' => strlen($contenidoPdf),
                    'formato' => 'pdf',
                    'fecha_subida' => $ahora,
                ]);
            });
        } catch (Throwable $excepcion) {
            if (is_file($rutaFisica)) {
                @unlink($rutaFisica);
            }
            throw $excepcion;
        }

        $documento->load(['tipoDocumento', 'persona']);

        return $documento;
    }

    /**
     * Sube un documento opcional (por ejemplo Forma 14-08) dentro de la carpeta `expediente-medico`
     * del trabajador en `DocumentosInces`, manteniendo la estructura por cédula.
     *
     * @param array<string, mixed> $archivo
     */
    public function subirDocumentoExpedienteMedico(
        array $archivo,
        int $empleadoId,
        string $prefijoNombre = 'forma-14-08',
        bool $esSubidaHttp = true
    ): DocumentosModel {
        $validado = $this->validarArchivo($archivo, $esSubidaHttp);

        $empleado = $empleadoId > 0 ? EmpleadosModel::query()->with('persona')->find($empleadoId) : null;
        $titular = $empleado instanceof EmpleadosModel ? $empleado->getRelationValue('persona') : null;
        if (!$empleado instanceof EmpleadosModel || !$titular instanceof PersonasModel) {
            throw new InvalidArgumentException("No existe el trabajador #{$empleadoId}.", 404);
        }

        $ahora = new DateTimeImmutable();
        $nacionalidad = strtoupper((string) $titular->nacionalidad ?: 'V');
        $cedula = (int) $titular->cedula;
        $carpetaTitular = sprintf('%s%d-E%d', $nacionalidad, $cedula, (int) $empleado->empleado_id);
        $carpetaRelativa = "{$carpetaTitular}/expediente-medico";
        $hash = strtoupper(bin2hex(random_bytes(3)));
        $slugPrefijo = $this->slug($prefijoNombre, 32);
        $nombreArchivo = sprintf('%s_%s_%s.%s', $slugPrefijo, $ahora->format('Ymd-His'), strtolower($hash), $validado['extension']);
        $rutaRelativa = "{$carpetaRelativa}/{$nombreArchivo}";
        $codigo = substr(sprintf('F14-%s', $hash), 0, 10);
        $personaId = (int) $titular->persona_id;

        $rutaFisica = $this->guardarEnDisco($validado['tmp_name'], $carpetaRelativa, $nombreArchivo, $esSubidaHttp);

        try {
            /** @var DocumentosModel $documento */
            $documento = $this->db->transaction(static function () use (
                $personaId,
                $codigo,
                $rutaRelativa,
                $validado,
                $ahora
            ): DocumentosModel {
                DocumentosModel::query()
                    ->where('persona_id', $personaId)
                    ->where('codigo', 'like', 'F14-%')
                    ->where('estatus_documento', 'Vigente')
                    ->update(['estatus_documento' => 'No vigente']);

                return DocumentosModel::query()->create([
                    'tipo_documento_id' => AusenciasRepososService::TIPO_DOC_INFORME_MEDICO,
                    'persona_id' => $personaId,
                    'codigo' => $codigo,
                    'ruta' => $rutaRelativa,
                    'estatus_documento' => 'Vigente',
                    'nombre_original' => substr('Forma 14-08 - ' . $validado['nombre_original'], 0, 200),
                    'tamano' => $validado['tamano'],
                    'formato' => $validado['extension'],
                    'fecha_subida' => $ahora,
                ]);
            });
        } catch (Throwable $excepcion) {
            if (is_file($rutaFisica)) {
                @unlink($rutaFisica);
            }
            throw $excepcion;
        }

        $documento->load(['tipoDocumento', 'persona']);

        return $documento;
    }

    /**
     * Genera un archivo PDF 1.4 válido y liviano sin dependencias externas a partir de líneas de texto.
     *
     * @param list<string> $lineas
     */
    private function generarPdfTextoSimple(array $lineas): string
    {
        $contenidoLineas = ["BT", "/F1 11 Tf", "50 760 Td", "16 TL"];
        foreach ($lineas as $indice => $linea) {
            $limpia = function_exists('iconv')
                ? (@iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $linea) ?: $linea)
                : $linea;
            $escapada = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $limpia);
            $contenidoLineas[] = ($indice === 0 ? '' : 'T* ') . "({$escapada}) Tj";
        }
        $contenidoLineas[] = "ET";
        $stream = implode("\n", $contenidoLineas);

        $objetos = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>",
            4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>",
            5 => "<< /Length " . strlen($stream) . " >>\nstream\n{$stream}\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objetos as $numero => $cuerpo) {
            $offsets[$numero] = strlen($pdf);
            $pdf .= "{$numero} 0 obj\n{$cuerpo}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjetos = count($objetos) + 1;
        $pdf .= "xref\n0 {$totalObjetos}\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objetos); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$totalObjetos} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    /**
     * @param array<string, mixed> $archivo
     * @return array{tmp_name: string, nombre_original: string, extension: string, tamano: int}
     */
    private function validarArchivo(array $archivo, bool $esSubidaHttp): array
    {
        if (!isset($archivo['name'], $archivo['tmp_name'], $archivo['error']) || !is_string($archivo['name']) || !is_string($archivo['tmp_name'])) {
            throw new InvalidArgumentException('Estructura de archivo inválida.', 422);
        }

        if ((int) $archivo['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Error al recibir el archivo subido.', 422);
        }

        $tmp = $archivo['tmp_name'];
        if ($tmp === '' || !is_file($tmp) || ($esSubidaHttp && !is_uploaded_file($tmp))) {
            throw new InvalidArgumentException('El archivo temporal no es válido.', 422);
        }

        $tamano = filesize($tmp);
        if ($tamano === false || $tamano <= 0 || $tamano > $this->tamanoMaximoBytes) {
            $maxMb = round($this->tamanoMaximoBytes / 1048576, 2);
            throw new InvalidArgumentException("El archivo debe pesar entre 1 byte y {$maxMb} MB.", 422);
        }

        $base = basename(str_replace('\\', '/', trim($archivo['name'])));
        $partes = explode('.', $base);
        if ($base === '' || str_contains($base, "\0") || count($partes) < 2) {
            throw new InvalidArgumentException('El archivo debe tener un nombre y extensión válidos.', 422);
        }

        $extension = strtolower((string) array_pop($partes));
        if (!isset(self::MIME_POR_EXTENSION[$extension])) {
            throw new InvalidArgumentException("Extensión .{$extension} no permitida.", 422);
        }

        foreach ($partes as $indice => $parte) {
            if ($indice > 0 && in_array(strtolower($parte), self::EXTENSIONES_PELIGROSAS, true)) {
                throw new InvalidArgumentException('Nombre rechazado por doble extensión peligrosa.', 422);
            }
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!is_string($mime) || !in_array($mime, self::MIME_POR_EXTENSION[$extension], true)) {
            throw new InvalidArgumentException("El contenido del archivo no coincide con .{$extension}.", 422);
        }

        return [
            'tmp_name' => $tmp,
            'nombre_original' => substr($base, 0, 200) ?: 'documento',
            'extension' => $extension,
            'tamano' => (int) $tamano,
        ];
    }

    /**
     * @return array{
     *     tipo_documento_id: int,
     *     persona_id: int,
     *     carpeta_relativa: string,
     *     nombre_archivo: string,
     *     ruta_relativa: string,
     *     codigo: string
     * }
     */
    private function construirDestino(
        int $tipoDocumentoId,
        int $empleadoId,
        ?int $familiaId,
        string $extension,
        DateTimeImmutable $fecha
    ): array {
        $tipo = $tipoDocumentoId > 0 ? TipoDocumentosModel::query()->find($tipoDocumentoId) : null;
        if (!$tipo instanceof TipoDocumentosModel) {
            throw new InvalidArgumentException("El tipo de documento #{$tipoDocumentoId} no existe.", 404);
        }

        $empleado = $empleadoId > 0 ? EmpleadosModel::query()->with('persona')->find($empleadoId) : null;
        $titular = $empleado instanceof EmpleadosModel ? $empleado->getRelationValue('persona') : null;
        if (!$empleado instanceof EmpleadosModel || !$titular instanceof PersonasModel) {
            throw new InvalidArgumentException("No existe el trabajador #{$empleadoId}.", 404);
        }

        $carpetaTitular = sprintf('%s%d-E%d', strtoupper((string) $titular->nacionalidad ?: 'V'), (int) $titular->cedula, (int) $empleado->empleado_id);
        $hash = strtoupper(bin2hex(random_bytes(3)));
        $carpetaTipo = sprintf('%02d-%s', (int) $tipo->tpdocumentos_id, $this->slug((string) $tipo->tipo_documentos, 60));

        if ($familiaId !== null) {
            $familiar = FamiliaresModel::query()->with('persona')->where('familia_id', $familiaId)->where('empleado_id', $empleadoId)->first();
            $personaFam = $familiar instanceof FamiliaresModel ? $familiar->getRelationValue('persona') : null;
            if (!$familiar instanceof FamiliaresModel || !$personaFam instanceof PersonasModel) {
                throw new InvalidArgumentException("El familiar #{$familiaId} no pertenece al trabajador #{$empleadoId}.", 404);
            }

            $personaId = (int) $personaFam->persona_id;
            $carpetaFam = sprintf('%s%d-P%d', strtoupper((string) $personaFam->nacionalidad ?: 'V'), (int) $personaFam->cedula, $personaId);
            $carpeta = "{$carpetaTitular}/familiares/{$carpetaFam}/{$carpetaTipo}";
            $codigo = substr(sprintf('DF%d-%s', (int) $familiar->familia_id, $hash), 0, 10);
        } else {
            $personaId = (int) $titular->persona_id;
            $carpeta = "{$carpetaTitular}/personales/{$carpetaTipo}";
            $codigo = substr(sprintf('DE%d-%s', (int) $empleado->empleado_id, $hash), 0, 10);
        }

        $nombreArchivo = sprintf('%s_%s_%s.%s', $this->slug((string) $tipo->tipo_documentos, 32), $fecha->format('Ymd-His'), strtolower($hash), $extension);

        return [
            'tipo_documento_id' => (int) $tipo->tpdocumentos_id,
            'persona_id' => $personaId,
            'carpeta_relativa' => $carpeta,
            'nombre_archivo' => $nombreArchivo,
            'ruta_relativa' => "{$carpeta}/{$nombreArchivo}",
            'codigo' => $codigo,
        ];
    }

    /**
     * @return array{empleado_id: int, familia_id: ?int}
     */
    private function resolverPropietario(DocumentosModel $documento, ?int $empleadoId, ?int $familiaId): array
    {
        if ($empleadoId !== null) {
            return ['empleado_id' => $empleadoId, 'familia_id' => $familiaId];
        }

        if ($familiaId !== null) {
            $fam = FamiliaresModel::query()->find($familiaId);
            if (!$fam instanceof FamiliaresModel) {
                throw new InvalidArgumentException("No existe el familiar #{$familiaId}.", 404);
            }

            return ['empleado_id' => (int) $fam->empleado_id, 'familia_id' => (int) $fam->familia_id];
        }

        $persona = $documento->getRelationValue('persona');
        if ($persona instanceof PersonasModel) {
            $familiares = $persona->getRelationValue('familiares');
            if (str_contains((string) $documento->ruta, '/familiares/') && $familiares instanceof \Illuminate\Database\Eloquent\Collection && $familiares->isNotEmpty()) {
                $fam = $familiares->first();
                if ($fam instanceof FamiliaresModel) {
                    return ['empleado_id' => (int) $fam->empleado_id, 'familia_id' => (int) $fam->familia_id];
                }
            }
            $emp = $persona->getRelationValue('empleado');
            if ($emp instanceof EmpleadosModel) {
                return ['empleado_id' => (int) $emp->empleado_id, 'familia_id' => null];
            }
        }

        throw new InvalidArgumentException('No fue posible determinar el propietario del documento.', 404);
    }

    private function guardarEnDisco(string $origenTemporal, string $carpetaRelativa, string $nombreArchivo, bool $esSubidaHttp): string
    {
        $carpetaDestino = $this->raizAlmacenamiento
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $carpetaRelativa);

        if (!is_dir($carpetaDestino) && !@mkdir($carpetaDestino, 0750, true) && !is_dir($carpetaDestino)) {
            throw new RuntimeException('No se pudo crear la carpeta del documento.', 500);
        }

        $rutaFinal = $carpetaDestino . DIRECTORY_SEPARATOR . $nombreArchivo;
        $ok = $esSubidaHttp ? @move_uploaded_file($origenTemporal, $rutaFinal) : @copy($origenTemporal, $rutaFinal);
        if (!$ok) {
            throw new RuntimeException('No se pudo mover el archivo a su carpeta destino.', 500);
        }

        return $rutaFinal;
    }

    private function slug(string $texto, int $max): string
    {
        $mapa = [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
            'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ñ' => 'n',
        ];
        $limpio = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(strtr(trim($texto), $mapa))), '-');

        return $limpio !== '' ? rtrim(substr($limpio, 0, $max), '-') : 'documento';
    }

    /**
     * Valida y almacena temporalmente un documento de postulante bajo `DocumentosInces/postulantes/P{id}/`.
     *
     * @param array<string, mixed> $archivo
     * @return array{ruta: string, nombre_original: string, tamano: int, formato: string}
     */
    public function subirParaPostulante(
        array $archivo,
        int $ingresoPostulanteId,
        string $categoria,
        bool $esSubidaHttp = true
    ): array {
        $validado = $this->validarArchivo($archivo, $esSubidaHttp);
        $ahora = new DateTimeImmutable();
        $hash = strtolower(bin2hex(random_bytes(3)));
        $carpetaRelativa = sprintf('postulantes/P%d', max(1, $ingresoPostulanteId));
        $nombreArchivo = sprintf(
            '%s_%s_%s.%s',
            $this->slug($categoria, 24),
            $ahora->format('Ymd-His'),
            $hash,
            $validado['extension']
        );

        $this->guardarEnDisco($validado['tmp_name'], $carpetaRelativa, $nombreArchivo, $esSubidaHttp);

        return [
            'ruta' => "{$carpetaRelativa}/{$nombreArchivo}",
            'nombre_original' => $validado['nombre_original'],
            'tamano' => $validado['tamano'],
            'formato' => $validado['extension'],
        ];
    }

    /**
     * Copia un documento previamente cargado de un postulante al expediente oficial del empleado
     * y lo registra como `'Vigente'` en `public.documentos`.
     */
    public function transferirPostulanteAExpediente(
        string $rutaRelativaPostulante,
        string $nombreOriginal,
        int $tipoDocumentoId,
        int $empleadoId,
        bool $permitirMultiplesVigentes = false
    ): DocumentosModel {
        $raizReal = realpath($this->raizAlmacenamiento);
        if ($raizReal === false || $rutaRelativaPostulante === '' || str_contains($rutaRelativaPostulante, '..') || str_contains($rutaRelativaPostulante, "\0")) {
            throw new InvalidArgumentException('Ruta de documento de postulante inválida.', 400);
        }

        $origenReal = realpath($raizReal . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($rutaRelativaPostulante, '/\\')));
        if ($origenReal === false || !is_file($origenReal) || !str_starts_with($origenReal, $raizReal . DIRECTORY_SEPARATOR)) {
            throw new InvalidArgumentException('El archivo temporal del postulante no existe en disco.', 404);
        }

        $extension = strtolower(pathinfo($origenReal, PATHINFO_EXTENSION));
        if (!isset(self::MIME_POR_EXTENSION[$extension])) {
            throw new InvalidArgumentException('Extensión de documento de postulante no permitida.', 422);
        }

        $tamano = filesize($origenReal);
        $ahora = new DateTimeImmutable();
        $destino = $this->construirDestino($tipoDocumentoId, $empleadoId, null, $extension, $ahora);
        $rutaFisica = $this->guardarEnDisco($origenReal, $destino['carpeta_relativa'], $destino['nombre_archivo'], false);

        try {
            /** @var DocumentosModel $documento */
            $documento = $this->db->transaction(static function () use ($destino, $nombreOriginal, $tamano, $extension, $ahora, $permitirMultiplesVigentes): DocumentosModel {
                if (!$permitirMultiplesVigentes) {
                    DocumentosModel::query()
                        ->where('persona_id', $destino['persona_id'])
                        ->where('tipo_documento_id', $destino['tipo_documento_id'])
                        ->where('estatus_documento', 'Vigente')
                        ->update(['estatus_documento' => 'No vigente']);
                }

                return DocumentosModel::query()->create([
                    'tipo_documento_id' => $destino['tipo_documento_id'],
                    'persona_id' => $destino['persona_id'],
                    'codigo' => $destino['codigo'],
                    'ruta' => $destino['ruta_relativa'],
                    'estatus_documento' => 'Vigente',
                    'nombre_original' => substr($nombreOriginal !== '' ? $nombreOriginal : 'documento', 0, 200),
                    'tamano' => $tamano !== false ? (int) $tamano : 0,
                    'formato' => $extension,
                    'fecha_subida' => $ahora,
                ]);
            });
        } catch (Throwable $excepcion) {
            if (is_file($rutaFisica)) {
                @unlink($rutaFisica);
            }
            throw $excepcion;
        }

        return $documento;
    }

    /**
     * Resuelve y devuelve la ruta absoluta segura de un archivo de postulante para descarga protegida.
     */
    public function rutaAbsolutaPostulante(string $rutaRelativa): string
    {
        $raizReal = realpath($this->raizAlmacenamiento);
        if ($raizReal === false || $rutaRelativa === '' || str_contains($rutaRelativa, '..') || str_contains($rutaRelativa, "\0")) {
            throw new RuntimeException('Ruta de archivo de postulante no válida.', 400);
        }

        $archivoReal = realpath($raizReal . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($rutaRelativa, '/\\')));
        if ($archivoReal === false || !is_file($archivoReal) || !str_starts_with($archivoReal, $raizReal . DIRECTORY_SEPARATOR)) {
            throw new InvalidArgumentException('El archivo solicitado no existe en disco.', 404);
        }

        return $archivoReal;
    }
}

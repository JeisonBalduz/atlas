<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\LimpiarInputs;
use App\Model\Catalogos\TipoParentescoModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\FamiliaresModel;
use App\Model\Personas\PersonasModel;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use Throwable;

/**
 * Servicio centralizado para validación, alta, edición, generación temporal de cédula y baja segura de familiares.
 */
final class FamiliaresService
{
    private DiscapacidadService $discapacidadService;

    public function __construct(
        private CatalogosService $catalogos,
        private ?GestorDocumentos $gestorDocumentos = null,
        ?DiscapacidadService $discapacidadService = null,
    ) {
        $this->discapacidadService = $discapacidadService ?? new DiscapacidadService(null, $this->gestorDocumentos);
    }

    /**
     * Determina si un ID de parentesco corresponde a Hijo o Hija (requiere tomo y folio).
     */
    public function esParentescoHijo(int $parentescoId): bool
    {
        $nombre = (string) (TipoParentescoModel::query()->whereKey($parentescoId)->value('parentesco') ?? '');
        if ($nombre !== '') {
            return preg_match('/^hij[oa]\b/iu', trim($nombre)) === 1;
        }

        return in_array($parentescoId, [3, 4], true);
    }

    /**
     * Evalúa si la fecha de nacimiento corresponde a una persona menor de 9 años.
     */
    public function esMenorDeNueve(string $fechaNacimiento): bool
    {
        $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaNacimiento);
        if (!$fecha instanceof DateTimeImmutable) {
            return false;
        }

        $hoy = new DateTimeImmutable('today');
        return $fecha <= $hoy && $fecha->diff($hoy)->y < 9;
    }

    /**
     * Genera una cédula numérica temporal (900000000-999999999) con tomo y folio sin colisiones en BD.
     */
    public function generarCedulaTemporalUnica(string $nacionalidad, int $tomo, int $folio, int $personaIdExcluir = 0): int
    {
        $tomoBloque = str_pad((string) (abs($tomo) % 10000), 4, '0', STR_PAD_LEFT);
        $folioBloque = str_pad((string) (abs($folio) % 10000), 4, '0', STR_PAD_LEFT);
        $candidata = (int) ('9' . $tomoBloque . $folioBloque);

        if ($candidata < 900000000 || $candidata > 999999999) {
            $candidata = 900000001;
        }

        $intentos = 0;
        while ($intentos < 500) {
            $query = PersonasModel::query()
                ->where('nacionalidad', $nacionalidad)
                ->where('cedula', $candidata);
            if ($personaIdExcluir > 0) {
                $query->where('persona_id', '!=', $personaIdExcluir);
            }
            if (!$query->exists()) {
                break;
            }
            $candidata = $candidata >= 999999999 ? 900000001 : $candidata + 1;
            $intentos++;
        }

        return $candidata;
    }

    /**
     * Valida y registra un nuevo familiar con su persona, discapacidad opcional y documentos.
     *
     * @param array<string, mixed> $archivos
     * @return array<string, mixed>
     */
    public function registrar(LimpiarInputs $input, array $archivos, bool $requiereUploadHttp = true): array
    {
        $empleadoId = $input->entero('empleado_id', 0);
        $parentescoId = $input->entero('parentesco_id', 0);
        $nacionalidad = substr(strtoupper($input->cadena('nacionalidad', 'V')), 0, 1);
        $fechaNacimiento = $input->cadena('fecha_nacimiento');

        if (!in_array($nacionalidad, ['V', 'E'], true)) {
            throw new InvalidArgumentException('Nacionalidad del familiar inválida.', 422);
        }

        [$tomo, $folio] = $this->resolverTomoFolioRegistro(
            $parentescoId,
            $input->cadena('tomo'),
            $input->cadena('folio')
        );

        $cedulaRaw = $input->cadena('cedula');
        $cedulaTemporalGenerada = false;
        if ($cedulaRaw === '') {
            if (!$this->esMenorDeNueve($fechaNacimiento)) {
                throw new InvalidArgumentException('La cédula del familiar es obligatoria para personas de 9 años o más.', 422);
            }
            $cedula = $this->generarCedulaTemporalUnica($nacionalidad, $tomo, $folio);
            $cedulaTemporalGenerada = true;
        } else {
            if (!ctype_digit($cedulaRaw) || (int) $cedulaRaw <= 0) {
                throw new InvalidArgumentException('La cédula debe contener solo números válidos.', 422);
            }
            $cedula = (int) $cedulaRaw;
        }

        $discapacidadValidada = $this->discapacidadService->validarDatosOpcional(
            $input,
            'tiene_discapacidad',
            'Familiar',
            false
        );
        if (isset($discapacidadValidada['error'])) {
            throw new InvalidArgumentException($discapacidadValidada['error'], 422);
        }

        $estadoCivilId = $input->enteroPositivoONulo('estado_civil_id');
        $primerNombre = substr($input->cadena('primer_nombre'), 0, 100);
        $segundoNombre = substr($input->cadena('segundo_nombre'), 0, 100);
        $primerApellido = substr($input->cadena('primer_apellido'), 0, 100);
        $segundoApellido = substr($input->cadena('segundo_apellido'), 0, 100);
        $genero = substr($input->cadena('genero', 'Masculino'), 0, 20);
        $this->validarConcordanciaGeneroParentesco($parentescoId, $genero, $empleadoId);

        $entradaArchivo = $archivos['archivo'] ?? null;
        $documentosPorTipo = CatalogosService::normalizarArchivosPorTipo($archivos);
        $tipoDocumentoId = $input->enteroPositivoONulo('tipo_documento_id');

        $nivelEducativoRaw = trim($input->cadena('nivel_educativo', ''));
        $nivelesValidos = ['Primaria', 'Secundaria', 'Universidad', 'Ninguno'];
        $nivelEducativo = in_array($nivelEducativoRaw, $nivelesValidos, true) ? $nivelEducativoRaw : '';

        if ($this->esParentescoHijo($parentescoId) && $nivelEducativo === '') {
            throw new InvalidArgumentException('El nivel educativo es obligatorio para hijos e hijas.', 422);
        }

        if (!$this->esParentescoHijo($parentescoId) || $nivelEducativo === '' || $nivelEducativo === 'Ninguno') {
            unset($documentosPorTipo[6]);
        } elseif (isset($documentosPorTipo[6]) && is_string($documentosPorTipo[6]['name'] ?? null)) {
            $nombreBase = trim((string) $documentosPorTipo[6]['name']);
            if ($nombreBase !== '' && !str_starts_with($nombreBase, $nivelEducativo . '_')) {
                $documentosPorTipo[6]['name'] = $nivelEducativo . '_' . $nombreBase;
            }
        }

        $conexion = (new FamiliaresModel())->getConnection();

        return $conexion->transaction(function () use (
            $empleadoId,
            $parentescoId,
            $estadoCivilId,
            $nacionalidad,
            $cedula,
            $cedulaTemporalGenerada,
            $primerNombre,
            $segundoNombre,
            $primerApellido,
            $segundoApellido,
            $fechaNacimiento,
            $genero,
            $tomo,
            $folio,
            $discapacidadValidada,
            $entradaArchivo,
            $tipoDocumentoId,
            $documentosPorTipo,
            $requiereUploadHttp
        ): array {
            $persona = PersonasModel::query()
                ->where('nacionalidad', $nacionalidad)
                ->where('cedula', $cedula)
                ->first();

            if ($persona instanceof PersonasModel) {
                $yaVinculado = FamiliaresModel::query()
                    ->where('empleado_id', $empleadoId)
                    ->where('persona_id', (int) $persona->persona_id)
                    ->exists();
                if ($yaVinculado) {
                    throw new InvalidArgumentException('Esta persona ya se encuentra registrada como familiar del trabajador.', 422);
                }
            } else {
                $persona = PersonasModel::query()->create([
                    'primer_nombre' => $primerNombre,
                    'segundo_nombre' => $segundoNombre,
                    'primer_apellido' => $primerApellido,
                    'segundo_apellido' => $segundoApellido,
                    'genero' => $genero,
                    'cedula' => $cedula,
                    'nacionalidad' => $nacionalidad,
                    'fecha_nacimiento' => $fechaNacimiento,
                    'estado_civil_id' => $estadoCivilId,
                ]);
            }

            $familiar = FamiliaresModel::query()->create([
                'empleado_id' => $empleadoId,
                'persona_id' => (int) $persona->persona_id,
                'parentesco_id' => $parentescoId,
                'tomo' => $tomo,
                'folio' => $folio,
                'genero' => $genero,
            ]);

            if (isset($discapacidadValidada['datos'])) {
                $this->discapacidadService->guardarParaPersona((int) $persona->persona_id, $discapacidadValidada['datos']);
            }

            $documentosIds = [];
            $familiaId = (int) $familiar->familia_id;
            if ($this->gestorDocumentos !== null) {
                if (is_array($entradaArchivo) && ($entradaArchivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE && $tipoDocumentoId !== null) {
                    $documentosIds[] = (int) $this->gestorDocumentos->subir($entradaArchivo, $tipoDocumentoId, $empleadoId, $familiaId, $requiereUploadHttp)->documentos_id;
                }

                foreach ($documentosPorTipo as $tipoDocId => $archivoDoc) {
                    $documentosIds[] = (int) $this->gestorDocumentos->subir($archivoDoc, (int) $tipoDocId, $empleadoId, $familiaId, $requiereUploadHttp)->documentos_id;
                }
            }

            return [
                'familia_id' => $familiaId,
                'persona_id' => (int) $persona->persona_id,
                'empleado_id' => (int) $familiar->empleado_id,
                'cedula' => $cedula,
                'cedula_temporal' => $cedulaTemporalGenerada,
                'documento_id' => $documentosIds[0] ?? null,
                'documentos_ids' => $documentosIds,
            ];
        });
    }

    /**
     * Valida y actualiza un familiar existente junto con persona, discapacidad y documentos.
     *
     * @param array<string, mixed> $archivos
     * @return array<string, mixed>
     */
    public function actualizar(FamiliaresModel $familiar, LimpiarInputs $input, array $archivos): array
    {
        $personaActual = $familiar->persona;
        if (!$personaActual instanceof PersonasModel) {
            throw new InvalidArgumentException('Familiar no encontrado.', 404);
        }

        $familiaId = (int) $familiar->familia_id;
        $nuevoEmpleadoId = $input->enteroPositivoONulo('empleado_id') ?? (int) $familiar->empleado_id;

        if ($nuevoEmpleadoId !== (int) $familiar->empleado_id) {
            if (!EmpleadosModel::query()->whereKey($nuevoEmpleadoId)->exists()) {
                throw new InvalidArgumentException('El empleado titular seleccionado no existe.', 422);
            }
            $vinculoDuplicado = FamiliaresModel::query()
                ->where('empleado_id', $nuevoEmpleadoId)
                ->where('persona_id', (int) $personaActual->persona_id)
                ->where('familia_id', '!=', $familiaId)
                ->exists();
            if ($vinculoDuplicado) {
                throw new InvalidArgumentException('Este familiar ya está asociado al trabajador titular seleccionado.', 422);
            }
        }

        $parentescoId = $input->entero('parentesco_id', (int) $familiar->parentesco_id);
        [$tomo, $folio] = $this->resolverTomoFolioEdicion(
            $parentescoId,
            $input->get('tomo'),
            $input->get('folio'),
            (int) $familiar->tomo,
            (int) $familiar->folio
        );

        $nacionalidad = substr(strtoupper($input->cadena('nacionalidad', (string) $personaActual->nacionalidad)), 0, 1);
        if (!in_array($nacionalidad, ['V', 'E'], true)) {
            throw new InvalidArgumentException('Nacionalidad del familiar inválida.', 422);
        }

        $fechaDefecto = $personaActual->fecha_nacimiento instanceof DateTimeInterface
            ? $personaActual->fecha_nacimiento->format('Y-m-d')
            : '';
        $fechaNacimiento = $input->cadena('fecha_nacimiento', $fechaDefecto);

        $cedulaEnviada = $input->get('cedula');
        $cedulaRaw = $cedulaEnviada !== null ? trim((string) $cedulaEnviada) : (string) $personaActual->cedula;
        if ($cedulaRaw === '') {
            if (!$this->esMenorDeNueve($fechaNacimiento)) {
                throw new InvalidArgumentException('La cédula del familiar es obligatoria para personas de 9 años o más.', 422);
            }
            $cedula = $this->generarCedulaTemporalUnica($nacionalidad, $tomo, $folio, (int) $personaActual->persona_id);
        } else {
            if (!ctype_digit($cedulaRaw) || (int) $cedulaRaw <= 0) {
                throw new InvalidArgumentException('Nacionalidad o cédula del familiar inválida.', 422);
            }
            $cedula = (int) $cedulaRaw;
        }

        $duplicada = PersonasModel::query()
            ->where('nacionalidad', $nacionalidad)
            ->where('cedula', $cedula)
            ->where('persona_id', '!=', (int) $personaActual->persona_id)
            ->exists();
        if ($duplicada) {
            throw new InvalidArgumentException('Ya existe otra persona con esa nacionalidad y cédula.', 422);
        }

        $discapacidadValidada = $this->discapacidadService->validarDatosOpcional(
            $input,
            'tiene_discapacidad',
            'Familiar',
            false
        );
        if (isset($discapacidadValidada['error'])) {
            throw new InvalidArgumentException($discapacidadValidada['error'], 422);
        }

        $estadoCivilId = $input->enteroPositivoONulo('estado_civil_id');
        $primerNombre = substr($input->cadena('primer_nombre', (string) $personaActual->primer_nombre), 0, 100);
        $segundoNombre = substr($input->cadena('segundo_nombre', (string) $personaActual->segundo_nombre), 0, 100);
        $primerApellido = substr($input->cadena('primer_apellido', (string) $personaActual->primer_apellido), 0, 100);
        $segundoApellido = substr($input->cadena('segundo_apellido', (string) $personaActual->segundo_apellido), 0, 100);
        $genero = substr($input->cadena('genero', (string) $personaActual->genero), 0, 20);
        if ($genero !== '') {
            $this->validarConcordanciaGeneroParentesco($parentescoId, $genero, $nuevoEmpleadoId);
        }
        $documentosPorTipo = CatalogosService::normalizarArchivosPorTipo($archivos);

        $documentosIds = $familiar->getConnection()->transaction(function () use (
            $familiar,
            $personaActual,
            $nuevoEmpleadoId,
            $parentescoId,
            $estadoCivilId,
            $nacionalidad,
            $cedula,
            $primerNombre,
            $segundoNombre,
            $primerApellido,
            $segundoApellido,
            $fechaNacimiento,
            $genero,
            $tomo,
            $folio,
            $discapacidadValidada,
            $documentosPorTipo
        ): array {
            $personaActual->fill([
                'primer_nombre' => $primerNombre,
                'segundo_nombre' => $segundoNombre,
                'primer_apellido' => $primerApellido,
                'segundo_apellido' => $segundoApellido,
                'genero' => $genero,
                'cedula' => $cedula,
                'nacionalidad' => $nacionalidad,
                'fecha_nacimiento' => $fechaNacimiento,
                'estado_civil_id' => $estadoCivilId,
            ]);
            $personaActual->save();

            $familiar->fill([
                'empleado_id' => $nuevoEmpleadoId,
                'parentesco_id' => $parentescoId,
                'tomo' => $tomo,
                'folio' => $folio,
                'genero' => $genero,
            ]);
            $familiar->save();

            if (isset($discapacidadValidada['datos'])) {
                $this->discapacidadService->guardarParaPersona((int) $personaActual->persona_id, $discapacidadValidada['datos']);
            }

            $procesados = [];
            if ($this->gestorDocumentos !== null) {
                foreach ($documentosPorTipo as $tipoDocId => $archivoDoc) {
                    $nuevo = $this->gestorDocumentos->subir(
                        $archivoDoc,
                        (int) $tipoDocId,
                        $nuevoEmpleadoId,
                        (int) $familiar->familia_id
                    );
                    $procesados[] = (int) $nuevo->documentos_id;
                }
            }

            return $procesados;
        });

        return [
            'familia_id' => $familiaId,
            'empleado_id' => $nuevoEmpleadoId,
            'cedula' => $cedula,
            'documentos_ids' => $documentosIds,
        ];
    }

    /**
     * Verifica en una sola consulta SQL si `persona_id` posee registros en otras tablas distintas de `familiares`.
     *
     * @return list<string>
     */
    public function verificarRelacionesPersonaExternas(FamiliaresModel $familiar, int $personaId): array
    {
        if ($personaId <= 0) {
            return [];
        }

        $conn = $familiar->getConnection();
        $tablasAVerificar = [
            'rel_docs' => ['documentos', 'Expediente documental'],
            'rel_benef' => ['detalle_beneficio', 'Beneficios asignados'],
            'rel_hcm' => ['detalle_hcm', 'Póliza HCM'],
            'rel_disc' => ['detalle_discapacidad', 'Registro de discapacidad'],
            'rel_emp' => ['empleados', 'Ficha de empleado titular'],
            'rel_talla' => ['talla_personas', 'Dotación de tallas'],
            'rel_tel' => ['telefono_personas', 'Teléfonos registrados'],
            'rel_post' => ['postulacion', 'Postulaciones'],
            'rel_tram' => ['tramite', 'Trámites administrativos'],
        ];

        try {
            $expresiones = [];
            $bindings = [];
            foreach ($tablasAVerificar as $alias => [$tabla, $_etiqueta]) {
                $expresiones[] = "EXISTS(SELECT 1 FROM {$tabla} WHERE persona_id = ?) AS {$alias}";
                $bindings[] = $personaId;
            }

            $fila = (array) $conn->selectOne('SELECT ' . implode(', ', $expresiones), $bindings);
            $vinculosDetectados = [];
            foreach ($tablasAVerificar as $alias => [$_tabla, $etiqueta]) {
                if (!empty($fila[$alias])) {
                    $vinculosDetectados[] = $etiqueta;
                }
            }

            return $vinculosDetectados;
        } catch (Throwable) {
            $vinculosDetectados = [];
            foreach ($tablasAVerificar as [$_tabla, $etiqueta]) {
                try {
                    if ($conn->table($_tabla)->where('persona_id', $personaId)->exists()) {
                        $vinculosDetectados[] = $etiqueta;
                    }
                } catch (Throwable) {
                }
            }
            return $vinculosDetectados;
        }
    }

    /**
     * Elimina el vínculo familiar y la persona huérfana si no quedan otros vínculos.
     */
    public function eliminarSiSinVinculos(FamiliaresModel $familiar): int
    {
        $familiaId = (int) $familiar->familia_id;
        $personaId = (int) $familiar->persona_id;
        $conn = $familiar->getConnection();

        $conn->transaction(static function () use ($familiar, $personaId): void {
            $familiar->delete();

            if ($personaId > 0 && !FamiliaresModel::query()->where('persona_id', $personaId)->exists()) {
                PersonasModel::query()->where('persona_id', $personaId)->delete();
            }
        });

        return $familiaId;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function resolverTomoFolioRegistro(int $parentescoId, string $tomoRaw, string $folioRaw): array
    {
        $requiereTomoFolio = $this->esParentescoHijo($parentescoId);

        if ($requiereTomoFolio) {
            if ($tomoRaw === '' || $folioRaw === '') {
                throw new InvalidArgumentException('El tomo y el folio del acta son obligatorios para hijos e hijas.', 422);
            }
            if (!ctype_digit($tomoRaw) || !ctype_digit($folioRaw) || (int) $tomoRaw <= 0 || (int) $folioRaw <= 0) {
                throw new InvalidArgumentException('El tomo y el folio deben contener solo números positivos.', 422);
            }

            return [(int) $tomoRaw, (int) $folioRaw];
        }

        if (($tomoRaw !== '' && !ctype_digit($tomoRaw)) || ($folioRaw !== '' && !ctype_digit($folioRaw))) {
            throw new InvalidArgumentException('El tomo y el folio deben contener solo números.', 422);
        }

        return [$tomoRaw !== '' ? (int) $tomoRaw : 0, $folioRaw !== '' ? (int) $folioRaw : 0];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function resolverTomoFolioEdicion(
        int $parentescoId,
        mixed $tomoEnviado,
        mixed $folioEnviado,
        int $tomoActual,
        int $folioActual,
    ): array {
        $requiereTomoFolio = $this->esParentescoHijo($parentescoId);

        if ($requiereTomoFolio) {
            $tomoStr = trim((string) ($tomoEnviado ?? $tomoActual));
            $folioStr = trim((string) ($folioEnviado ?? $folioActual));
            if ($tomoStr === '' || $folioStr === '' || !ctype_digit($tomoStr) || !ctype_digit($folioStr) || (int) $tomoStr <= 0 || (int) $folioStr <= 0) {
                throw new InvalidArgumentException('El tomo y el folio del acta deben ser números positivos para hijos e hijas.', 422);
            }

            return [(int) $tomoStr, (int) $folioStr];
        }

        $tomoStr = trim((string) ($tomoEnviado ?? ''));
        $folioStr = trim((string) ($folioEnviado ?? ''));
        if (($tomoStr !== '' && !ctype_digit($tomoStr)) || ($folioStr !== '' && !ctype_digit($folioStr))) {
            throw new InvalidArgumentException('El tomo y el folio deben contener solo números.', 422);
        }

        return [
            $tomoStr !== '' ? (int) $tomoStr : ($tomoEnviado === null ? $tomoActual : 0),
            $folioStr !== '' ? (int) $folioStr : ($folioEnviado === null ? $folioActual : 0),
        ];
    }

    private function normalizarGeneroTexto(string $genero): ?string
    {
        $limpio = function_exists('mb_strtolower')
            ? mb_strtolower(trim($genero), 'UTF-8')
            : strtolower(trim($genero));

        return match ($limpio) {
            'm', 'masculino' => 'Masculino',
            'f', 'femenino' => 'Femenino',
            default => null,
        };
    }

    /**
     * Valida que el género del familiar concuerde con su parentesco y, en el caso de Cónyuge,
     * sea opuesto al género del empleado titular.
     */
    private function validarConcordanciaGeneroParentesco(int $parentescoId, string $generoFamiliar, int $empleadoId): void
    {
        $generoNorm = $this->normalizarGeneroTexto($generoFamiliar);
        if ($generoNorm === null) {
            throw new InvalidArgumentException('El género seleccionado para el familiar no es válido.', 422);
        }

        $nombreRaw = (string) (TipoParentescoModel::query()->whereKey($parentescoId)->value('parentesco') ?? '');
        $fallbacks = [
            1 => 'Madre',
            2 => 'Padre',
            3 => 'Hijo',
            4 => 'Hija',
            5 => 'Hermano',
            6 => 'Cónyuge',
            7 => 'Hermana',
        ];
        $etiqueta = trim($nombreRaw) !== '' ? trim($nombreRaw) : ($fallbacks[$parentescoId] ?? '');
        $clave = function_exists('mb_strtolower')
            ? mb_strtolower($etiqueta, 'UTF-8')
            : strtolower($etiqueta);

        $generoEsperado = null;
        if (preg_match('/^(madre|hija|hermana)$/u', $clave) === 1) {
            $generoEsperado = 'Femenino';
        } elseif (preg_match('/^(padre|hijo|hermano)$/u', $clave) === 1) {
            $generoEsperado = 'Masculino';
        } elseif (str_contains($clave, 'nyug') || $parentescoId === 6) {
            $empleado = EmpleadosModel::query()->with('persona:persona_id,genero')->find($empleadoId);
            $personaTitular = $empleado instanceof EmpleadosModel ? $empleado->getRelationValue('persona') : null;
            $generoTitular = $personaTitular instanceof PersonasModel
                ? $this->normalizarGeneroTexto((string) $personaTitular->genero)
                : null;

            if ($generoTitular === 'Masculino') {
                $generoEsperado = 'Femenino';
            } elseif ($generoTitular === 'Femenino') {
                $generoEsperado = 'Masculino';
            }
        }

        if ($generoEsperado !== null && $generoNorm !== $generoEsperado) {
            if (str_contains($clave, 'nyug') || $parentescoId === 6) {
                $opuesto = $generoEsperado === 'Femenino' ? 'Masculino' : 'Femenino';
                throw new InvalidArgumentException(
                    "Para un trabajador de género {$opuesto}, el cónyuge debe ser de género {$generoEsperado}.",
                    422
                );
            }

            throw new InvalidArgumentException(
                "El género del familiar debe ser {$generoEsperado} cuando el parentesco es {$etiqueta}.",
                422
            );
        }
    }
}

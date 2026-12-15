<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\LimpiarInputs;
use App\Http\ValidadorDireccionHttp;
use App\Http\ValidadorTelefonoHttp;
use App\Model\Personas\DireccionModel;
use App\Model\Personas\EmpleadosModel;
use App\Model\Personas\PersonasModel;
use App\Model\Personas\TelefonoPersonasModel;
use DateTimeImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use InvalidArgumentException;
use Throwable;

/**
 * Servicio centralizado para validación, alta, actualización de expediente laboral, dirección, teléfonos y recaudos.
 */
final class EmpleadoExpedienteService
{
    /** @var list<string> */
    private const OPERADORAS_TELEFONO = ['0412', '0416', '0424', '0422', '0414', '0243'];

    private DiscapacidadService $discapacidadService;
    private ValidadorDireccionHttp $validadorDireccion;
    private ValidadorTelefonoHttp $validadorTelefono;
    private EmpleadosService $empleadosService;

    public function __construct(
        private CatalogosService $catalogos,
        private ?GestorDocumentos $gestorDocumentos = null,
        ?DiscapacidadService $discapacidadService = null,
        ?ValidadorDireccionHttp $validadorDireccion = null,
        ?ValidadorTelefonoHttp $validadorTelefono = null,
        ?EmpleadosService $empleadosService = null,
    ) {
        $this->discapacidadService = $discapacidadService ?? new DiscapacidadService(null, $this->gestorDocumentos);
        $this->validadorDireccion = $validadorDireccion ?? new ValidadorDireccionHttp();
        $this->validadorTelefono = $validadorTelefono ?? new ValidadorTelefonoHttp();
        $this->empleadosService = $empleadosService ?? new EmpleadosService();
    }

    /**
     * Registra un trabajador completo con persona, dirección, teléfonos y recaudos en transacción.
     *
     * @param array<string, mixed> $archivos
     * @return array<string, mixed>
     */
    public function registrar(LimpiarInputs $input, array $archivos): array
    {
        $nacionalidad = substr(strtoupper($input->cadena('nacionalidad', 'V')), 0, 1);
        $cedula = $input->entero('cedula', 0);

        if (!in_array($nacionalidad, ['V', 'E'], true) || $cedula <= 0) {
            throw new InvalidArgumentException('Nacionalidad o cédula inválida.', 422);
        }

        if (PersonasModel::query()->where('nacionalidad', $nacionalidad)->where('cedula', $cedula)->exists()) {
            throw new InvalidArgumentException('Ya existe una persona registrada con esa nacionalidad y cédula.', 422);
        }

        $primerNombre = substr((string) ($input->get('primer_nombre') ?? $input->get('primerNombre', '')), 0, 100);
        $segundoNombre = substr((string) ($input->get('segundo_nombre') ?? $input->get('segundoNombre', '')), 0, 100);
        $primerApellido = substr((string) ($input->get('primer_apellido') ?? $input->get('primerApellido', '')), 0, 100);
        $segundoApellido = substr((string) ($input->get('segundo_apellido') ?? $input->get('segundoApellido', '')), 0, 100);
        $genero = $input->cadena('genero', 'Masculino');

        $fechaNacimiento = $input->cadena('fecha_nacimiento');
        if ($fechaNacimiento === '') {
            throw new InvalidArgumentException('La fecha de nacimiento es obligatoria.', 422);
        }

        $dtFechaNacimiento = DateTimeImmutable::createFromFormat('Y-m-d', $fechaNacimiento);
        if ($dtFechaNacimiento === false || $dtFechaNacimiento->format('Y-m-d') !== $fechaNacimiento) {
            throw new InvalidArgumentException('La fecha de nacimiento debe tener el formato válido YYYY-MM-DD.', 422);
        }

        $hoy = new DateTimeImmutable('today');
        $fechaNacNormalizada = $dtFechaNacimiento->setTime(0, 0);
        if ($fechaNacNormalizada > $hoy) {
            throw new InvalidArgumentException('La fecha de nacimiento no puede ser futura.', 422);
        }

        $edadCalculada = $fechaNacNormalizada->diff($hoy)->y;
        if ($edadCalculada > 110) {
            throw new InvalidArgumentException('La fecha de nacimiento excede el rango de edad permitido.', 422);
        }

        $estadoCivilId = (int) ($input->get('estado_civil_id') ?? $input->get('civil', 0));
        $dependenciaId = (int) ($input->get('dependencia_id') ?? $input->get('dependencia', 0));
        $departamentoId = (int) ($input->get('departamento_id') ?? $input->get('departamento', 0));
        $cargoId = (int) ($input->get('cargo_id') ?? $input->get('cargo', 0));
        $estatusId = (int) ($input->get('estatus_id') ?? $input->get('estatus', 0));
        $nivelAcademicoId = (int) ($input->get('nivel_academico_id') ?? $input->get('nivelAcademico', 0));
        $carreraRaw = $input->get('carrera_id') ?? $input->get('carrera');
        $carreraId = is_numeric($carreraRaw) && (int) $carreraRaw > 0 ? (int) $carreraRaw : null;

        $codigoInput = $input->cadena('codigo_empleado');
        $codigoEmpleado = substr($codigoInput !== '' ? $codigoInput : (string) $cedula, 0, 10);

        $correoRaw = $input->cadena('correo');
        $correo = $correoRaw !== '' ? substr($correoRaw, 0, 255) : null;

        $parroquiaRaw = $input->get('parroquia_id') ?? $input->get('parroquia');
        $parroquiaId = is_numeric($parroquiaRaw) && (int) $parroquiaRaw > 0 ? (int) $parroquiaRaw : null;

        $telPrincipal = $input->cadena('telefono_principal');
        if ($telPrincipal === '' && $input->get('linea') && $input->get('telefono')) {
            $telPrincipal = (string) $input->get('linea') . (string) $input->get('telefono');
        }
        $telPrincipal = substr($telPrincipal, 0, 20);
        $telEmergencia = substr($input->cadena('telefono_emergencia'), 0, 20);

        $entradaArchivo = $archivos['archivo'] ?? null;
        $archivoContrato = $archivos['contratoArchivo'] ?? null;
        $archivoNotificacion = $archivos['notacionAchivo'] ?? null;
        $documentosPorTipo = CatalogosService::normalizarArchivosPorTipo($archivos);
        $tipoDocumentoId = $input->enteroPositivoONulo('tipo_documento_id');

        $conexion = (new EmpleadosModel())->getConnection();

        return $conexion->transaction(function () use (
            $primerNombre,
            $segundoNombre,
            $primerApellido,
            $segundoApellido,
            $genero,
            $cedula,
            $nacionalidad,
            $fechaNacimiento,
            $estadoCivilId,
            $dependenciaId,
            $departamentoId,
            $estatusId,
            $cargoId,
            $nivelAcademicoId,
            $carreraId,
            $codigoEmpleado,
            $correo,
            $parroquiaId,
            $input,
            $telPrincipal,
            $telEmergencia,
            $entradaArchivo,
            $archivoContrato,
            $archivoNotificacion,
            $documentosPorTipo,
            $tipoDocumentoId
        ): array {
            $persona = PersonasModel::query()->create([
                'primer_nombre' => $primerNombre,
                'segundo_nombre' => $segundoNombre,
                'primer_apellido' => $primerApellido,
                'segundo_apellido' => $segundoApellido,
                'genero' => $genero,
                'cedula' => $cedula,
                'nacionalidad' => $nacionalidad,
                'fecha_nacimiento' => $fechaNacimiento,
                'estado_civil_id' => $estadoCivilId > 0 ? $estadoCivilId : null,
            ]);

            $empleado = EmpleadosModel::query()->create([
                'persona_id' => (int) $persona->persona_id,
                'dependencia_id' => $dependenciaId,
                'departamento_id' => $departamentoId,
                'estatus_id' => $estatusId,
                'cargo_id' => $cargoId,
                'nivel_academico_id' => $nivelAcademicoId,
                'carrera_id' => $carreraId,
                'codigo_empleado' => $codigoEmpleado,
                'estatus_actual' => 2,
                'correo' => $correo,
            ]);

            if ($parroquiaId !== null) {
                DireccionModel::query()->create([
                    'empleado_id' => (int) $empleado->empleado_id,
                    'parroquia_id' => $parroquiaId,
                    'vivienda' => substr($input->cadena('vivienda', 'Casa'), 0, 30),
                    'calle' => substr($input->cadena('calle', 'S/N'), 0, 30),
                    'nombre_urb' => substr($input->cadena('nombre_urb', 'N/A'), 0, 100),
                    'piso_edificio' => substr($input->cadena('piso_edificio', 'N/A'), 0, 10),
                    'numero_vivienda' => substr($input->cadena('numero_vivienda', 'S/N'), 0, 10),
                    'descripcion' => $input->get('descripcion') ? substr($input->cadena('descripcion'), 0, 255) : null,
                ]);
            }

            if ($telPrincipal !== '') {
                TelefonoPersonasModel::query()->create([
                    'persona_id' => (int) $persona->persona_id,
                    'numero_telefono' => $telPrincipal,
                    'emergencia' => false,
                ]);
            }

            if ($telEmergencia !== '') {
                TelefonoPersonasModel::query()->create([
                    'persona_id' => (int) $persona->persona_id,
                    'numero_telefono' => $telEmergencia,
                    'emergencia' => true,
                ]);
            }

            $documentosIds = [];
            $empleadoId = (int) $empleado->empleado_id;
            if ($this->gestorDocumentos !== null) {
                if (is_array($entradaArchivo) && ($entradaArchivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE && $tipoDocumentoId !== null) {
                    $documentosIds[] = (int) $this->gestorDocumentos->subir($entradaArchivo, $tipoDocumentoId, $empleadoId)->documentos_id;
                }

                if (is_array($archivoContrato) && ($archivoContrato['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $tipoContratoId = $this->catalogos->resolverTipoDocumentoPorPalabras(['contrato laboral', 'contrato'], 15);
                    $documentosIds[] = (int) $this->gestorDocumentos->subir($archivoContrato, $tipoContratoId, $empleadoId)->documentos_id;
                }

                if (is_array($archivoNotificacion) && ($archivoNotificacion['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $tipoNotifId = $this->catalogos->resolverTipoDocumentoPorPalabras(['notificación del contrato', 'notificacion del contrato', 'notificacion'], 15);
                    $documentosIds[] = (int) $this->gestorDocumentos->subir($archivoNotificacion, $tipoNotifId, $empleadoId)->documentos_id;
                }

                foreach ($documentosPorTipo as $tipoDocId => $archivoDoc) {
                    $documentosIds[] = (int) $this->gestorDocumentos->subir($archivoDoc, (int) $tipoDocId, $empleadoId)->documentos_id;
                }
            }

            return [
                'empleado_id' => $empleadoId,
                'persona_id' => (int) $persona->persona_id,
                'codigo_empleado' => (string) $empleado->codigo_empleado,
                'estatus_actual' => 2,
                'documento_id' => $documentosIds[0] ?? null,
                'documentos_ids' => $documentosIds,
            ];
        });
    }

    /**
     * Actualiza datos personales, laborales, ubicación, teléfonos, discapacidad, documentos y auto-activación.
     *
     * @param array<string, mixed> $datosRequestRespaldo
     * @param array<string, mixed> $archivos
     * @return array<string, mixed>
     */
    public function actualizar(
        EmpleadosModel $empleado,
        LimpiarInputs $input,
        array $datosRequestRespaldo,
        array $archivos,
    ): array {
        $persona = $empleado->getRelationValue('persona');
        if (!$persona instanceof PersonasModel) {
            throw new InvalidArgumentException('Trabajador no encontrado.', 404);
        }

        $dirRel = $empleado->getRelationValue('direccion');
        $dirActual = $dirRel instanceof DireccionModel ? $dirRel : null;

        $nacionalidad = substr(strtoupper($input->cadena('nacionalidad', (string) $persona->nacionalidad)), 0, 1);
        $cedula = (int) $input->get('cedula', (string) $persona->cedula);
        if (!in_array($nacionalidad, ['V', 'E'], true) || $cedula <= 0) {
            throw new InvalidArgumentException('Nacionalidad o cédula inválida.', 422);
        }

        $duplicada = PersonasModel::query()
            ->where('nacionalidad', $nacionalidad)
            ->where('cedula', $cedula)
            ->where('persona_id', '!=', (int) $empleado->persona_id)
            ->exists();
        if ($duplicada) {
            throw new InvalidArgumentException('Ya existe otra persona registrada con esa nacionalidad y cédula.', 422);
        }

        $telefonosEntrada = $this->extraerTelefonosDeSolicitud($input, $datosRequestRespaldo);
        if (isset($telefonosEntrada['error'])) {
            throw new InvalidArgumentException((string) $telefonosEntrada['error'], 422);
        }

        $primerNombre = substr($input->cadena('primer_nombre', (string) $persona->primer_nombre), 0, 100);
        $segundoNombre = substr($input->cadena('segundo_nombre', (string) $persona->segundo_nombre), 0, 100);
        $primerApellido = substr($input->cadena('primer_apellido', (string) $persona->primer_apellido), 0, 100);
        $segundoApellido = substr($input->cadena('segundo_apellido', (string) $persona->segundo_apellido), 0, 100);
        $genero = $input->cadena('genero', (string) $persona->genero);
        $fechaNacDefecto = $persona->fecha_nacimiento instanceof DateTimeInterface
            ? $persona->fecha_nacimiento->format('Y-m-d')
            : '';
        $fechaNacimiento = $input->cadena('fecha_nacimiento', $fechaNacDefecto);
        $estadoCivilId = $input->entero('estado_civil_id', (int) ($persona->estado_civil_id ?? 0));

        $dependenciaId = $input->entero('dependencia_id', (int) $empleado->dependencia_id);
        $departamentoId = $input->entero('departamento_id', (int) $empleado->departamento_id);
        $cargoId = $input->entero('cargo_id', (int) $empleado->cargo_id);
        $estatusId = $input->entero('estatus_id', (int) $empleado->estatus_id);
        $nivelAcademicoId = $input->entero('nivel_academico_id', (int) $empleado->nivel_academico_id);
        $carreraRaw = $input->get('carrera_id', $empleado->carrera_id);
        $carreraId = is_numeric($carreraRaw) && (int) $carreraRaw > 0 ? (int) $carreraRaw : null;

        $codigoRaw = trim((string) $input->get('codigo_empleado', (string) ($empleado->codigo_empleado ?? $cedula)));
        $codigoEmpleado = substr($codigoRaw !== '' ? $codigoRaw : (string) $cedula, 0, 10);
        if ($codigoEmpleado === '') {
            throw new InvalidArgumentException('El código de empleado es obligatorio.', 422);
        }
        $codigoDuplicado = EmpleadosModel::query()
            ->where('codigo_empleado', $codigoEmpleado)
            ->where('empleado_id', '!=', (int) $empleado->empleado_id)
            ->exists();
        if ($codigoDuplicado) {
            throw new InvalidArgumentException('El código de empleado ya pertenece a otro trabajador.', 422);
        }

        $estatusActualRaw = $input->get('estatus_actual', $empleado->estatus_actual);
        $estatusActual = is_numeric($estatusActualRaw) && in_array((int) $estatusActualRaw, [0, 1, 2, 3], true)
            ? (int) $estatusActualRaw
            : (int) $empleado->estatus_actual;

        $correoRaw = trim((string) $input->get('correo', (string) ($empleado->correo ?? '')));
        $correo = $correoRaw !== '' ? substr($correoRaw, 0, 255) : null;

        $parroquiaRaw = $input->get('parroquia_id', $dirActual?->parroquia_id);
        $parroquiaId = is_numeric($parroquiaRaw) && (int) $parroquiaRaw > 0 ? (int) $parroquiaRaw : null;

        $documentosPorTipo = CatalogosService::normalizarArchivosPorTipo($archivos);
        $direccionValidada = $this->validadorDireccion->validarConModelo($input->todo(), $dirActual);

        $discapacidadValidada = $this->discapacidadService->validarDatosOpcional(
            $input,
            'discapacidad_activa',
            'Trabajador',
            true
        );
        if (isset($discapacidadValidada['error'])) {
            throw new InvalidArgumentException($discapacidadValidada['error'], 422);
        }

        return $empleado->getConnection()->transaction(function () use (
            $persona,
            $empleado,
            $primerNombre,
            $segundoNombre,
            $primerApellido,
            $segundoApellido,
            $genero,
            $cedula,
            $nacionalidad,
            $fechaNacimiento,
            $estadoCivilId,
            $dependenciaId,
            $departamentoId,
            $estatusId,
            $cargoId,
            $nivelAcademicoId,
            $carreraId,
            $codigoEmpleado,
            $estatusActual,
            $correo,
            $parroquiaId,
            $direccionValidada,
            $discapacidadValidada,
            $telefonosEntrada,
            $documentosPorTipo
        ): array {
            $persona->fill([
                'primer_nombre' => $primerNombre,
                'segundo_nombre' => $segundoNombre,
                'primer_apellido' => $primerApellido,
                'segundo_apellido' => $segundoApellido,
                'genero' => $genero,
                'cedula' => $cedula,
                'nacionalidad' => $nacionalidad,
                'fecha_nacimiento' => $fechaNacimiento,
                'estado_civil_id' => $estadoCivilId > 0 ? $estadoCivilId : null,
            ]);
            $persona->save();

            $empleado->fill([
                'dependencia_id' => $dependenciaId,
                'departamento_id' => $departamentoId,
                'estatus_id' => $estatusId,
                'cargo_id' => $cargoId,
                'nivel_academico_id' => $nivelAcademicoId,
                'carrera_id' => $carreraId,
                'codigo_empleado' => $codigoEmpleado,
                'estatus_actual' => $estatusActual,
                'correo' => $correo,
            ]);
            $empleado->save();

            if ($parroquiaId !== null && isset($direccionValidada['datos'])) {
                DireccionModel::query()->updateOrCreate(
                    ['empleado_id' => (int) $empleado->empleado_id],
                    array_merge(['parroquia_id' => $parroquiaId], $direccionValidada['datos'])
                );
            }

            if (isset($discapacidadValidada['datos'])) {
                $this->discapacidadService->guardarParaPersona((int) $persona->persona_id, $discapacidadValidada['datos']);
            }

            $this->sincronizarTelefonosPersona((int) $persona->persona_id, $telefonosEntrada);

            $documentosProcesados = [];
            if ($this->gestorDocumentos !== null) {
                foreach ($documentosPorTipo as $tipoDocId => $archivoDoc) {
                    $nuevo = $this->gestorDocumentos->subir($archivoDoc, (int) $tipoDocId, (int) $empleado->empleado_id);
                    $documentosProcesados[] = (int) $nuevo->documentos_id;
                }
            }

            $activadoAutomaticamente = false;
            if (
                (int) $empleado->estatus_actual === 2
                && $this->catalogos->recaudosObligatoriosCompletosEmpleado(
                    $estadoCivilId,
                    $nivelAcademicoId,
                    (int) $persona->persona_id,
                    $cargoId
                )
            ) {
                $empleado->estatus_actual = 1;
                $empleado->save();
                $activadoAutomaticamente = true;
            }

            return [
                'empleado_id' => (int) $empleado->empleado_id,
                'estatus_actual' => (int) $empleado->estatus_actual,
                'activado_automaticamente' => $activadoAutomaticamente,
                'documentos_ids' => $documentosProcesados,
            ];
        });
    }

    /**
     * Obtiene los teléfonos del trabajador divididos en operadora y 7 dígitos para edición.
     *
     * @return list<array{telefono_id: int|null, numero_telefono: string, operadora: string, digitos: string, emergencia: bool}>
     */
    public function obtenerTelefonosNormalizados(int $empleadoId, PersonasModel $persona): array
    {
        $lista = [];

        try {
            $desdeFuncion = $this->empleadosService->obtenerTelefonos($empleadoId);
            $itemsFn = is_array($desdeFuncion['telefonos'] ?? null) ? $desdeFuncion['telefonos'] : $desdeFuncion;
            if (is_array($itemsFn) && isset($itemsFn[0]) && is_array($itemsFn[0])) {
                foreach ($itemsFn as $fila) {
                    if (!is_array($fila)) {
                        continue;
                    }
                    $numero = trim((string) ($fila['numero_telefono'] ?? $fila['telefono'] ?? ''));
                    if ($numero === '') {
                        continue;
                    }
                    $partes = $this->dividirTelefono($numero);
                    $lista[] = [
                        'telefono_id' => isset($fila['telefono_id']) ? (int) $fila['telefono_id'] : null,
                        'numero_telefono' => $numero,
                        'operadora' => $partes['operadora'],
                        'digitos' => $partes['digitos'],
                        'emergencia' => (bool) ($fila['emergencia'] ?? false),
                    ];
                }
            }
        } catch (Throwable) {
        }

        if ($lista === []) {
            $telefonosCol = $persona->getRelationValue('telefonos');
            if ($telefonosCol instanceof EloquentCollection) {
                foreach ($telefonosCol->sortBy('telefono_id') as $telefonoModel) {
                    if ($telefonoModel instanceof TelefonoPersonasModel) {
                        $partes = $this->dividirTelefono((string) $telefonoModel->numero_telefono);
                        $lista[] = [
                            'telefono_id' => (int) $telefonoModel->telefono_id,
                            'numero_telefono' => (string) $telefonoModel->numero_telefono,
                            'operadora' => $partes['operadora'],
                            'digitos' => $partes['digitos'],
                            'emergencia' => (bool) $telefonoModel->emergencia,
                        ];
                    }
                }
            }
        }

        if ($lista === []) {
            $lista[] = [
                'telefono_id' => null,
                'numero_telefono' => '',
                'operadora' => '',
                'digitos' => '',
                'emergencia' => false,
            ];
        }

        return $lista;
    }

    /**
     * Normaliza el tipo de vivienda almacenado a `Casa` o `Departamento`.
     */
    public function normalizarTipoVivienda(string $vivienda): string
    {
        $limpio = strtolower(trim($vivienda));
        if ($limpio === 'departamento' || $limpio === 'apartamento') {
            return 'Departamento';
        }
        if ($limpio === 'casa') {
            return 'Casa';
        }

        return '';
    }

    /**
     * @return array{operadora: string, digitos: string}
     */
    public function dividirTelefono(string $numero): array
    {
        $limpio = trim($numero);
        if (str_contains($limpio, '-')) {
            [$operadoraParte, $digitosParte] = explode('-', $limpio, 2);
            $opLimpia = preg_replace('/\D/', '', $operadoraParte) ?? '';
            $digLimpios = substr(preg_replace('/\D/', '', $digitosParte) ?? '', 0, 7);

            return [
                'operadora' => in_array($opLimpia, self::OPERADORAS_TELEFONO, true) ? $opLimpia : '',
                'digitos' => $digLimpios,
            ];
        }

        $soloDigitos = preg_replace('/\D/', '', $limpio) ?? '';
        if (strlen($soloDigitos) >= 11) {
            $operadoraParte = substr($soloDigitos, 0, 4);

            return [
                'operadora' => in_array($operadoraParte, self::OPERADORAS_TELEFONO, true) ? $operadoraParte : '',
                'digitos' => substr($soloDigitos, 4, 7),
            ];
        }

        return ['operadora' => '', 'digitos' => substr($soloDigitos, 0, 7)];
    }

    /**
     * @param array<string, mixed> $datosReq
     * @return array{modo: 'lista'|'legacy'|'ninguno', items?: list<array{numero_telefono: string, emergencia: bool}>, principal?: string, emergencia?: string}|array{error: string}
     */
    private function extraerTelefonosDeSolicitud(LimpiarInputs $input, array $datosReq): array
    {
        $todo = $input->todo();
        $operadorasRaw = $todo['telefonos_operadora'] ?? $datosReq['telefonos_operadora'] ?? null;
        $digitosRaw = $todo['telefonos_digitos'] ?? $datosReq['telefonos_digitos'] ?? null;
        $numerosRaw = $todo['telefonos_numero'] ?? $datosReq['telefonos_numero'] ?? null;
        $emergenciasRaw = $todo['telefonos_emergencia'] ?? $datosReq['telefonos_emergencia'] ?? [];

        if (is_array($operadorasRaw) && is_array($digitosRaw)) {
            try {
                $validados = $this->validadorTelefono->validar([
                    'telefonos_operadora' => $operadorasRaw,
                    'telefonos_digitos' => $digitosRaw,
                    'telefonos_emergencia' => $emergenciasRaw,
                ]);
                return [
                    'modo' => 'lista',
                    'items' => array_map(
                        static fn (array $item): array => [
                            'numero_telefono' => $item['numero'],
                            'emergencia' => $item['emergencia'],
                        ],
                        $validados
                    ),
                ];
            } catch (InvalidArgumentException $excepcion) {
                return ['error' => $excepcion->getMessage()];
            }
        }

        if (is_array($numerosRaw)) {
            $items = [];
            $totalEmergencia = 0;
            foreach ($numerosRaw as $indiceNumero => $numRaw) {
                $numero = substr(trim((string) $numRaw), 0, 20);
                if ($numero === '') {
                    continue;
                }
                $valorEmg = is_array($emergenciasRaw) ? ($emergenciasRaw[$indiceNumero] ?? false) : false;
                $esEmergencia = $valorEmg === '1' || $valorEmg === 1 || $valorEmg === true || $valorEmg === 'true';
                if ($esEmergencia) {
                    $totalEmergencia++;
                }
                $items[] = [
                    'numero_telefono' => $numero,
                    'emergencia' => $esEmergencia,
                ];
            }

            if ($totalEmergencia > 1) {
                return ['error' => 'Solo se permite registrar un (1) teléfono de emergencia por trabajador.'];
            }

            return ['modo' => 'lista', 'items' => $items];
        }

        $telPrincipal = substr($input->cadena('telefono_principal'), 0, 20);
        $telEmergencia = substr($input->cadena('telefono_emergencia'), 0, 20);
        if ($telPrincipal !== '' || $telEmergencia !== '') {
            return [
                'modo' => 'legacy',
                'principal' => $telPrincipal,
                'emergencia' => $telEmergencia,
            ];
        }

        return ['modo' => 'ninguno'];
    }

    /**
     * Sincroniza los teléfonos de la persona aplicando cambios diferenciales:
     * si los números y el indicador de emergencia no cambiaron, no ejecuta DELETE/INSERT innecesarios ni ensucia auditoría.
     *
     * @param array{modo: 'lista'|'legacy'|'ninguno', items?: list<array{numero_telefono: string, emergencia: bool}>, principal?: string, emergencia?: string} $datosTelefonos
     */
    private function sincronizarTelefonosPersona(int $personaId, array $datosTelefonos): void
    {
        if ($datosTelefonos['modo'] === 'lista') {
            $itemsCrudos = $datosTelefonos['items'] ?? [];
            $conteoEmergencia = 0;
            $nuevosNormalizados = [];

            foreach ($itemsCrudos as $item) {
                $numero = trim($item['numero_telefono']);
                if ($numero === '') {
                    continue;
                }
                $esEmergencia = $item['emergencia'] && $conteoEmergencia === 0;
                if ($esEmergencia) {
                    $conteoEmergencia++;
                }
                $nuevosNormalizados[] = [
                    'numero_telefono' => $numero,
                    'emergencia' => $esEmergencia,
                ];
            }

            $existentes = TelefonoPersonasModel::query()
                ->where('persona_id', $personaId)
                ->orderBy('telefono_id')
                ->get();

            // Comparar conjunto actual vs entrante; si son idénticos, no tocar la tabla
            $claveItem = static fn (string $num, bool $emg): string => trim($num) . '|' . ($emg ? '1' : '0');
            $mapaExistentes = [];
            foreach ($existentes as $telModel) {
                $clave = $claveItem((string) $telModel->numero_telefono, (bool) $telModel->emergencia);
                $mapaExistentes[$clave][] = $telModel;
            }

            $pendientesCrear = [];
            foreach ($nuevosNormalizados as $nuevoItem) {
                $clave = $claveItem($nuevoItem['numero_telefono'], $nuevoItem['emergencia']);
                if (!empty($mapaExistentes[$clave])) {
                    array_shift($mapaExistentes[$clave]);
                } else {
                    $pendientesCrear[] = $nuevoItem;
                }
            }

            $idsEliminar = [];
            foreach ($mapaExistentes as $sobrantes) {
                foreach ($sobrantes as $sobranteModel) {
                    $idsEliminar[] = (int) $sobranteModel->telefono_id;
                }
            }

            if ($idsEliminar === [] && $pendientesCrear === []) {
                return;
            }

            if ($idsEliminar !== []) {
                TelefonoPersonasModel::query()->whereIn('telefono_id', $idsEliminar)->delete();
            }

            foreach ($pendientesCrear as $crearItem) {
                TelefonoPersonasModel::query()->create([
                    'persona_id' => $personaId,
                    'numero_telefono' => $crearItem['numero_telefono'],
                    'emergencia' => $crearItem['emergencia'],
                ]);
            }

            return;
        }

        if ($datosTelefonos['modo'] === 'legacy') {
            $principal = trim($datosTelefonos['principal'] ?? '');
            $emergencia = trim($datosTelefonos['emergencia'] ?? '');

            if ($principal !== '') {
                TelefonoPersonasModel::query()->updateOrCreate(
                    ['persona_id' => $personaId, 'emergencia' => false],
                    ['numero_telefono' => $principal]
                );
            }

            if ($emergencia !== '') {
                $emergenciaActual = TelefonoPersonasModel::query()
                    ->where('persona_id', $personaId)
                    ->where('emergencia', true)
                    ->orderBy('telefono_id')
                    ->first();

                if ($emergenciaActual instanceof TelefonoPersonasModel) {
                    if (trim((string) $emergenciaActual->numero_telefono) !== $emergencia) {
                        $emergenciaActual->numero_telefono = $emergencia;
                        $emergenciaActual->save();
                    }
                } else {
                    TelefonoPersonasModel::query()->create([
                        'persona_id' => $personaId,
                        'numero_telefono' => $emergencia,
                        'emergencia' => true,
                    ]);
                }
            }

            if (TelefonoPersonasModel::query()->where('persona_id', $personaId)->where('emergencia', true)->count() > 1) {
                throw new InvalidArgumentException('Solo puede existir un teléfono de emergencia.', 422);
            }
        }
    }
}

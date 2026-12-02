<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Interfaces\RenderInterfaces;
use App\Services\ContextoSesion;
use App\Services\DataTableEloquent;
use App\Utils\Config;
use flight\Engine;
use InvalidArgumentException;
use Throwable;

/**
 * Controlador base con utilidades HTTP compartidas (renderizado BladeOne, respuestas JSON,
 * validación de identificadores y lectura de payloads).
 */
abstract class BaseController implements RenderInterfaces
{
    public function __construct(
        protected Engine $app,
        protected Config $config,
    ) {
    }

    /**
     * Construye el objeto de usuario autenticado con alias compatibles para vistas Blade.
     */
    protected function usuarioActual(): object
    {
        $datos = ContextoSesion::todo();
        $nombreMostrar = trim((string) ($datos['empleado_nombre'] ?? ''));
        if ($nombreMostrar === '') {
            $nombreMostrar = trim((string) ($datos['nombre_usuario'] ?? ''));
        }
        if ($nombreMostrar === '') {
            $nombreMostrar = 'Usuario';
        }

        $rol = trim((string) ($datos['rol'] ?? ''));
        if ($rol === '') {
            $rol = 'Usuario';
        }

        $datos['username'] = $nombreMostrar;
        $datos['role'] = $rol;

        return (object) $datos;
    }

    /**
     * Renderiza una plantilla BladeOne inyectando automáticamente `env`, `debug` y `usuario`.
     *
     * @param array<string, mixed> $datos
     */
    protected function renderVista(string $vista, array $datos = []): void
    {
        $this->app->render($vista, array_merge([
            'env' => $this->config->env(),
            'debug' => $this->config->isDebug(),
            'usuario' => $this->usuarioActual(),
        ], $datos));
    }

    /**
     * Envía una respuesta JSON exitosa estándar.
     *
     * @param array<string, mixed> $extra
     */
    protected function jsonOk(mixed $data = null, string $message = '', int $status = 200, array $extra = []): void
    {
        $payload = ['ok' => true];
        if ($message !== '') {
            $payload['message'] = $message;
        }
        if ($data !== null) {
            $payload['data'] = $data;
        }
        if ($extra !== []) {
            $payload = array_merge($payload, $extra);
        }

        $this->app->json($payload, $status);
    }

    /**
     * Envía una respuesta JSON de error estándar.
     *
     * @param array<string, mixed> $extra
     */
    protected function jsonError(string $message, int $status = 400, array $extra = []): void
    {
        $payload = array_merge([
            'ok' => false,
            'message' => $message,
        ], $extra);

        $this->app->json($payload, $status);
    }

    /**
     * Ejecuta una consulta DataTables Server-Side y maneja errores en formato estándar.
     *
     * @param callable(array<string, mixed>): array<string, mixed> $resolver
     */
    protected function responderDataTable(callable $resolver, string $mensajeError = 'No se pudo cargar la tabla.'): void
    {
        $entrada = $this->entradaDataTable();

        try {
            $resultado = $resolver($entrada);
            $this->app->json($resultado, 200);
        } catch (Throwable) {
            $this->app->json(DataTableEloquent::error($entrada, $mensajeError), 500);
        }
    }

    /**
     * Valida que el parámetro de ruta sea un entero positivo; si no, responde 400 JSON.
     */
    protected function idPositivo(string $id, string $entidad = 'registro'): ?int
    {
        if (!ctype_digit($id) || (int) $id <= 0) {
            $this->jsonError("Identificador de {$entidad} inválido.", 400);
            return null;
        }

        return (int) $id;
    }

    /**
     * Extrae la entrada de DataTables usando LimpiarInputs con respaldo GET/POST del Engine.
     *
     * @return array<string, mixed>
     */
    protected function entradaDataTable(): array
    {
        $entrada = (new LimpiarInputs())->todo();
        if ($entrada !== []) {
            return $entrada;
        }

        $request = $this->app->request();

        return $request->method === 'GET'
            ? $request->query->getData()
            : $request->data->getData();
    }

    /**
     * Unifica la respuesta HTTP/JSON ante excepciones de dominio o infraestructura.
     */
    protected function responderExcepcion(
        Throwable $excepcion,
        string $mensajeGenerico,
        int $codigoPorDefecto = 500,
    ): void {
        $codigoCrudo = $excepcion->getCode();
        $codigoHttp = is_int($codigoCrudo) && $codigoCrudo >= 400 && $codigoCrudo <= 499
            ? $codigoCrudo
            : ($excepcion instanceof InvalidArgumentException ? 422 : $codigoPorDefecto);

        $mensaje = $excepcion instanceof InvalidArgumentException
            ? $excepcion->getMessage()
            : $mensajeGenerico;

        $this->jsonError($mensaje, $codigoHttp);
    }

    /**
     * Normaliza un arreglo o cadena separada por comas/corchetes en una lista única de IDs enteros positivos.
     *
     * @return list<int>
     */
    protected function parsearListaIdsEnteros(mixed $valorCrudo): array
    {
        $elementos = [];

        if (is_array($valorCrudo)) {
            $elementos = $valorCrudo;
        } elseif (is_string($valorCrudo)) {
            $textoLimpio = trim($valorCrudo);
            if ($textoLimpio !== '') {
                $decodificado = json_decode($textoLimpio, true);
                $elementos = is_array($decodificado)
                    ? $decodificado
                    : explode(',', trim($textoLimpio, "[] \t\n\r\0\x0B"));
            }
        }

        $idsNormalizados = [];
        foreach ($elementos as $item) {
            if (is_numeric($item) && (int) $item > 0) {
                $idsNormalizados[] = (int) $item;
            }
        }

        return array_values(array_unique($idsNormalizados));
    }

    /**
     * Lee un archivo subido individual desde `$this->app->request()->files` evitando acceso directo a `$_FILES`.
     *
     * @return array<string, mixed>|null
     */
    protected function archivoSubido(string $nombreCampo): ?array
    {
        $archivos = $this->app->request()->files->getData();
        $archivo = $archivos[$nombreCampo] ?? null;

        if (!is_array($archivo) || !isset($archivo['tmp_name']) || !is_string($archivo['tmp_name'])) {
            return null;
        }

        return $archivo;
    }
}

<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Contenedor e higienizador de entradas HTTP (JSON, POST o arreglos inyectados sin mutar superglobales).
 */
final class LimpiarInputs
{
    /** @var array<string, mixed> */
    private array $data = [];

    /**
     * @param array<string, mixed>|null $datosIniciales
     */
    public function __construct(?array $datosIniciales = null)
    {
        if ($datosIniciales !== null) {
            $this->data = $datosIniciales;
            return;
        }

        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '');
        if (str_contains($contentType, 'application/json')) {
            $rawInput = file_get_contents('php://input');
            $decoded = is_string($rawInput) ? json_decode($rawInput, true) : null;
            $this->data = is_array($decoded) ? $decoded : [];
            return;
        }

        if ($_POST !== []) {
            $this->data = $_POST;
            return;
        }

        $rawInput = file_get_contents('php://input');
        if (is_string($rawInput) && trim($rawInput) !== '') {
            $decoded = json_decode($rawInput, true);
            if (is_array($decoded)) {
                $this->data = $decoded;
                return;
            }
            parse_str($rawInput, $parsed);
            if (is_array($parsed) && $parsed !== []) {
                $this->data = $parsed;
                return;
            }
        }

        $this->data = [];
    }

    /**
     * Construye una instancia limpia a partir de cualquier arreglo (ej. query string o payload interno).
     *
     * @param array<string, mixed> $datosCrudos
     */
    public static function desdeArray(array $datosCrudos): self
    {
        return new self($datosCrudos);
    }

    /**
     * Obtiene un valor del request aplicando trim y stripslashes cuando corresponde.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        if (!array_key_exists($key, $this->data)) {
            return $default;
        }

        $value = $this->data[$key];
        if (is_string($value)) {
            return trim(stripslashes($value));
        }

        return $value;
    }

    /**
     * Retorna una cadena limpia (o fallback por defecto).
     */
    public function cadena(string $key, string $default = ''): string
    {
        $valor = $this->get($key, $default);
        return is_scalar($valor) ? trim((string) $valor) : $default;
    }

    /**
     * Retorna un entero (o default si no es numérico).
     */
    public function entero(string $key, int $default = 0): int
    {
        $valor = $this->get($key);
        return is_numeric($valor) ? (int) $valor : $default;
    }

    /**
     * Retorna entero positivo mayor a cero o null si viene vacío / inválido.
     */
    public function enteroPositivoONulo(string $key): ?int
    {
        $valor = $this->entero($key, 0);
        return $valor > 0 ? $valor : null;
    }

    /**
     * Interpreta valores booleanos comunes ('1', 'true', 'on', 'si', true, 1).
     */
    public function booleano(string $key, bool $default = false): bool
    {
        if (!array_key_exists($key, $this->data)) {
            return $default;
        }

        $valor = $this->get($key);
        if (is_bool($valor)) {
            return $valor;
        }
        if (is_int($valor) || is_float($valor)) {
            return (int) $valor === 1;
        }

        return in_array(strtolower(trim((string) $valor)), ['1', 'true', 'on', 'si', 'sí', 'yes'], true);
    }

    /**
     * Normaliza fechas recibidas en ISO (YYYY-MM-DD) o visual (DD-MM-YYYY) a YYYY-MM-DD, o null si inválida.
     */
    public function fechaIso(string $key): ?string
    {
        $texto = $this->cadena($key);
        if ($texto === '') {
            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $texto, $partes) === 1) {
            return checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1]) ? $texto : null;
        }

        if (preg_match('/^(\d{2})[-\/](\d{2})[-\/](\d{4})$/', $texto, $partes) === 1) {
            $dia = (int) $partes[1];
            $mes = (int) $partes[2];
            $anio = (int) $partes[3];
            return checkdate($mes, $dia, $anio) ? sprintf('%04d-%02d-%02d', $anio, $mes, $dia) : null;
        }

        return null;
    }

    /**
     * Retorna todos los datos capturados.
     *
     * @return array<string, mixed>
     */
    public function todo(): array
    {
        return $this->data;
    }

    /**
     * Valida que los campos requeridos tengan contenido no vacío.
     *
     * @param list<string> $fields
     */
    public function validar(array $fields): ?string
    {
        foreach ($fields as $field) {
            $value = $this->get($field);
            if ($value === null || $value === '' || $value === []) {
                return "El campo '{$field}' es obligatorio.";
            }
        }

        return null;
    }

    /**
     * Valida que un campo contenga estrictamente dígitos numéricos.
     */
    public function validarNumericos(string $field): bool
    {
        $value = $this->get($field);
        return is_scalar($value) && ctype_digit((string) $value);
    }

    /**
     * Valida que un campo contenga estrictamente caracteres alfabéticos ASCII.
     */
    public function validarTexto(string $field): bool
    {
        $value = $this->get($field);
        return is_scalar($value) && ctype_alpha((string) $value);
    }
}

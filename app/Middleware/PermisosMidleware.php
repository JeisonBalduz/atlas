<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\ContextoSesion;
use Flight;

final class PermisosMidleware
{
    /** @var list<string> */
    private array $permisosRequeridos;

    /**
     * @param string|list<string> $permisosRequeridos
     */
    public function __construct(string|array $permisosRequeridos)
    {
        $this->permisosRequeridos = is_array($permisosRequeridos)
            ? array_values($permisosRequeridos)
            : [$permisosRequeridos];
    }

    public static function permiso(string $permiso): self
    {
        return new self($permiso);
    }

    /**
     * @param list<string> $permisos
     */
    public static function alguno(array $permisos): self
    {
        return new self($permisos);
    }

    public function before(): void
    {
        if (ContextoSesion::tieneAlgunPermiso($this->permisosRequeridos)) {
            return;
        }

        $this->restriccionAcceso();
    }

    private function restriccionAcceso(): void
    {
        $request = Flight::request();
        $esPeticionJson = $request->ajax
            || str_starts_with($request->url, '/api/')
            || str_contains(strtolower($request->accept), 'application/json');

        $etiquetaPermiso = implode(' o ', $this->permisosRequeridos);

        if ($esPeticionJson) {
            Flight::json([
                'ok' => false,
                'error' => 'Acceso denegado',
                'message' => 'No tienes permisos para realizar esta acción (' . $etiquetaPermiso . ')',
            ], 403);
            exit;
        }

        $datos = ContextoSesion::todo();
        $nombreMostrar = trim((string) ($datos['empleado_nombre'] ?? ''));
        if ($nombreMostrar === '') {
            $nombreMostrar = trim((string) ($datos['nombre_usuario'] ?? 'Usuario'));
        }
        $rol = trim((string) ($datos['rol'] ?? 'Usuario'));
        $datos['username'] = $nombreMostrar;
        $datos['role'] = $rol;

        Flight::response()->status(403);
        Flight::render('layouts.permiso_acceso', [
            'permisoRequerido' => $etiquetaPermiso,
            'usuario' => (object) $datos,
            'es_administrador' => ContextoSesion::esAdministrador(),
            'permisos_usuario' => ContextoSesion::nombresPermisos(),
        ]);
        Flight::response()->send();
        exit;
    }
}

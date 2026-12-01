<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

final class UsuarioModel extends Model
{
    protected $table = 'usuarios';

    protected $primaryKey = '';

    public $incrementing = false;
    public $timestamps = false;

    // Recupera credencial mínima del usuario por nombre de usuario en una sola consulta SQL
    /**
     * @return array{usuario_id: int, contrasena: string, estatus: mixed}|null
     */
    public static function obtenerCredencialPorUsuario(string $usuario): ?array
    {
        $fila = static::query()
            ->where('nombre_usuario', $usuario)
            ->first(['usuario_id', 'contrasena', 'estatus']);

        if ($fila === null) {
            return null;
        }

        return [
            'usuario_id' => (int) $fila->usuario_id,
            'contrasena' => (string) ($fila->contrasena ?? ''),
            'estatus' => $fila->estatus,
        ];
    }

    // Recupera la contraseña del usuario por su nombre de usuario
    public static function obtenerClaveUsuario(string $usuario): ?string
    {
        return static::where('nombre_usuario', $usuario)->value('contrasena');
    }

    // Verifica si un usuario existe por su nombre de usuario
    public static function existeUsuario(string $usuario): bool
    {
        return static::where('nombre_usuario', $usuario)->exists();
    }

    // Recupera el ID del usuario por su nombre de usuario
    public static function obtenerUsuarioId(string $usuario): ?int
    {
        return self::where('nombre_usuario', $usuario)->value('usuario_id');
    }

    // Recupera todos los datos del usuario por su ID
    public function obtenerTodoDatosUsuarioId(string|int $user_id): ?array
    {
        $resultado = self::selectRaw("fn_obtener_datos_usuario(?) as datos", [$user_id])
            ->first();

        if (!$resultado || empty($resultado->datos)) {
            return null;
        }

        // Pasamos el string JSON que envió Postgres a un array nativo asociativo de PHP
        return json_decode($resultado->datos, true);
    }

}

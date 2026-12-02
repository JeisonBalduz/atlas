<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LimpiarInputs;
use App\Model\UsuarioModel;
use App\Services\AutentecionSesion;
use App\Services\ManejadorClave;
use App\Utils\Config;
use flight\Engine;
use InvalidArgumentException;

/**
 * Controlador encargado de renderizar el acceso, autenticar credenciales y cerrar la sesión activa.
 */
final class SesionController extends BaseController
{
    private LimpiarInputs $input;
    private UsuarioModel $usuarioModel;

    /**
     * Inicializa dependencias HTTP y helpers de entrada y usuario.
     */
    public function __construct(
        Engine $app,
        Config $config
    ) {
        parent::__construct($app, $config);
        $this->input = new LimpiarInputs();
        $this->usuarioModel = new UsuarioModel();
    }

    /**
     * Renderiza la pantalla principal de inicio de sesión.
     */
    public function render(): void
    {
        $this->renderVista('autenticacion', [
            'message' => 'Bienvenido a Atlas',
        ]);
    }

    /**
     * Valida usuario y contraseña, verifica estatus activo e inicia la sesión institucional.
     */
    public function autentecacion(): void
    {
        $errorValidacion = $this->input->validar(['usuario', 'clave']);
        if ($errorValidacion !== null) {
            $this->jsonError($errorValidacion, 400);
            return;
        }

        $usuario = $this->input->get('usuario');
        $clave = $this->input->get('clave');

        $credencial = UsuarioModel::obtenerCredencialPorUsuario($usuario);
        if ($credencial === null) {
            $this->jsonError('El usuario ingresado no existe', 404);
            return;
        }

        $claveUsuario = $credencial['contrasena'];
        if ($claveUsuario === '' || !ManejadorClave::verificar($clave, $claveUsuario)) {
            $this->jsonError('La contraseña es incorrecta', 401);
            return;
        }

        $usuarioId = (int) $credencial['usuario_id'];
        if ($usuarioId <= 0) {
            $this->jsonError('Error interno al procesar la identidad del usuario', 500);
            return;
        }

        $usuarioDatos = $this->usuarioModel->obtenerTodoDatosUsuarioId($usuarioId);

        if (empty($usuarioDatos)) {
            $this->jsonError('No se pudieron recuperar los datos de perfil del usuario', 422);
            return;
        }

        if (strtolower((string) ($usuarioDatos['estatus'] ?? '')) !== 'activo') {
            $this->jsonError('Esta cuenta de usuario se encuentra desactivada. Contacta al administrador.', 403);
            return;
        }

        try {
            AutentecionSesion::autenticacion($usuarioDatos);

            $this->jsonOk(null, '¡Inicio de sesión exitoso!', 200, [
                'success' => true,
                'redirect' => '/Inicio',
            ]);
        } catch (InvalidArgumentException $excepcion) {
            $this->jsonError($excepcion->getMessage(), 422, ['success' => false]);
        }
    }

    /**
     * Cierra la sesión del usuario autenticado.
     */
    public function cerrarSesion(): void
    {
        AutentecionSesion::cerrarSesion();
    }
}

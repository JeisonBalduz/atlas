<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use App\Model\UsuarioModel;
use App\Http\LimpiarInputs;
use App\Services\ManejadorClave;
use App\Services\AutentecionSesion;
use App\Interfaces\RenderInterfaces;
use flight\Engine;
use InvalidArgumentException;


final class SesionController implements RenderInterfaces
{

    private LimpiarInputs $input;
    private UsuarioModel $usuarioModel;

    // Las propiedades $app y $config se declaran y asignan directamente en los argumentos
    public function __construct(
        private Engine $app,
        private Config $config
    ) {
        // Solo inicializas la clase interna que no viene por inyección de dependencias
        $this->input = new LimpiarInputs();
        $this->usuarioModel = new UsuarioModel();
    }

    public function render(): void
    {
        // Lógica del controlador Login
        $this->app->render('autenticacion', [
            'message' => 'Bienvenido a Atlas',
            'env' => $this->config->env(),
            'debug' => $this->config->isDebug(),
        ]);
    }

    public function autentecacion(): void
    {
        // 1. Validamos que los campos obligatorios no estén vacíos
        $errorValidacion = $this->input->validar(['usuario', 'clave']);
        if ($errorValidacion !== null) {
            $this->app->json([
                'ok' => false,
                'message' => $errorValidacion
            ], 400);
            return;
        }

        $usuario = $this->input->get('usuario');
        $clave = $this->input->get('clave');

        // 1 consulta SQL única para verificar existencia, hash de contraseña y estatus
        $credencial = UsuarioModel::obtenerCredencialPorUsuario($usuario);
        if ($credencial === null) {
            $this->app->json([
                'ok' => false,
                'message' => 'El usuario ingresado no existe'
            ], 404);
            return;
        }

        $claveUsuario = $credencial['contrasena'];
        if ($claveUsuario === '' || !ManejadorClave::verificar($clave, $claveUsuario)) {
            $this->app->json([
                'ok' => false,
                'message' => 'La contraseña es incorrecta'
            ], 401);
            return;
        }

        $usuarioId = (int) $credencial['usuario_id'];
        if ($usuarioId <= 0) {
            $this->app->json([
                'ok' => false,
                'message' => 'Error interno al procesar la identidad del usuario'
            ], 500);
            return;
        }

        // 2ª consulta SQL únicamente tras validar la contraseña
        $usuarioDatos = $this->usuarioModel->obtenerTodoDatosUsuarioId($usuarioId);
        
        if (empty($usuarioDatos)) {
            $this->app->json([
                'ok' => false,
                'message' => 'No se pudieron recuperar los datos de perfil del usuario'
            ], 422); // 422 Unprocessable Entity
            return;
        }

        if (strtolower((string) ($usuarioDatos['estatus'] ?? '')) !== 'activo') {
            $this->app->json([
                'ok' => false,
                'message' => 'Esta cuenta de usuario se encuentra desactivada. Contacta al administrador.'
            ], 403);
            return;
        }
        // Gestión del inicio de sesión y manejo seguro del estado de la aplicación
        try {
            AutentecionSesion::autenticacion($usuarioDatos);

            $this->app->json([
                'ok' => true,
                'success' => true,
                'message' => '¡Inicio de sesión exitoso!',
                'redirect' => '/Inicio'
            ], 200);

        } catch (InvalidArgumentException $excepcion) {
            $this->app->json([
                'ok' => false,
                'success' => false,
                'message' => $excepcion->getMessage()
            ], 422);
        }
    }

    public function cerrarSesion(): void
    {
        AutentecionSesion::cerrarSesion();
    }

}

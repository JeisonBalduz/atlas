<?php

declare(strict_types=1);

namespace App\Controller;

/**
 * Controlador de vista pura para la configuración visual del usuario (tema del menú lateral).
 * No realiza consultas a base de datos ni modifica lógica de negocio; la preferencia se persiste en localStorage.
 */
final class ConfiguracionController extends BaseController
{
    public function render(): void
    {
        $this->renderVista('configuracion');
    }
}

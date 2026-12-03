<?php

declare(strict_types=1);

namespace App\Middleware;

use App\config\ClavesSesion;
use App\Services\ContextoSesion;
use flight\Engine;
use flight\Session;
use Illuminate\Database\Capsule\Manager as DB;
use Throwable;

class SesionMiddleware
{
    /** @var Engine<object> */
    private Engine $app;

    private ?Session $session;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, ?Session $session = null)
    {
        $this->app = $app;
        $this->session = $session;
    }

    /**
     * Verifica la sesión activa, propaga el contexto del usuario a PostgreSQL para auditoría
     * y responde con 401 JSON en rutas API/AJAX o redirecciona en web si no hay sesión.
     *
     * @param array<string, mixed> $params
     */
    public function before(array $params = []): void
    {
        $autenticado = $this->session !== null
            ? $this->session->get(ClavesSesion::ESTA_AUTENTICADO) === true
            : ContextoSesion::comprobar();

        if ($autenticado) {
            $this->propagacionContextoAuditoria();
            return;
        }

        $request = $this->app->request();
        $esPeticionJson = $request->ajax
            || str_starts_with($request->url, '/api/')
            || str_contains(strtolower($request->accept), 'application/json');

        if ($esPeticionJson) {
            $this->app->jsonHalt([
                'ok' => false,
                'message' => 'Sesión no iniciada o expirada.',
            ], 401);
            return;
        }

        $this->app->redirect('/autenticacion');
        if (empty(getenv('PHPUNIT_TEST')) && PHP_SAPI !== 'cli') {
            exit;
        }
    }

    /**
     * Configura las variables de sesión de PostgreSQL (`app.current_user_id`, `app.current_ip`,
     * `app.current_browser` y `app.current_os`) para que `tg_registrar_auditoria()` registre
     * automáticamente quién realizó cada INSERT/UPDATE/DELETE en cualquier módulo.
     */
    private function propagacionContextoAuditoria(): void
    {
        try {
            $conexion = DB::connection();
            if ($conexion->getDriverName() !== 'pgsql') {
                return;
            }

            $usuarioIdCrudo = $this->session !== null
                ? $this->session->get(ClavesSesion::ID)
                : ContextoSesion::id();
            $usuarioIdTexto = is_numeric($usuarioIdCrudo) && (int) $usuarioIdCrudo > 0
                ? (string) (int) $usuarioIdCrudo
                : '';

            $request = $this->app->request();
            $ipCruda = trim((string) ($request->proxy_ip !== '' ? $request->proxy_ip : $request->ip));
            if (str_contains($ipCruda, ',')) {
                $ipCruda = trim(explode(',', $ipCruda)[0]);
            }
            $ip = substr($ipCruda !== '' ? $ipCruda : '127.0.0.1', 0, 40);

            $userAgent = trim((string) $request->user_agent);
            $navegador = substr($this->detectarNavegador($userAgent), 0, 150);
            $sistemaOperativo = substr($this->detectarSistemaOperativo($userAgent), 0, 150);

            $conexion->select(
                "SELECT set_config('app.current_user_id', ?, false), "
                . "set_config('app.current_ip', ?, false), "
                . "set_config('app.current_browser', ?, false), "
                . "set_config('app.current_os', ?, false)",
                [$usuarioIdTexto, $ip, $navegador, $sistemaOperativo]
            );
        } catch (Throwable) {
            // No bloquear la petición HTTP si la conexión aún no está inicializada (ej. pruebas aisladas)
        }
    }

    /**
     * Identifica el navegador principal a partir del encabezado User-Agent.
     */
    private function detectarNavegador(string $userAgent): string
    {
        if ($userAgent === '') {
            return 'Desconocido';
        }
        if (str_contains($userAgent, 'Edg/')) {
            return 'Microsoft Edge';
        }
        if (str_contains($userAgent, 'OPR/') || str_contains($userAgent, 'Opera')) {
            return 'Opera';
        }
        if (str_contains($userAgent, 'Chrome/') && !str_contains($userAgent, 'Chromium')) {
            return 'Google Chrome';
        }
        if (str_contains($userAgent, 'Firefox/')) {
            return 'Mozilla Firefox';
        }
        if (str_contains($userAgent, 'Safari/') && !str_contains($userAgent, 'Chrome/')) {
            return 'Safari';
        }

        return substr($userAgent, 0, 150);
    }

    /**
     * Identifica el sistema operativo principal a partir del encabezado User-Agent.
     */
    private function detectarSistemaOperativo(string $userAgent): string
    {
        if ($userAgent === '') {
            return 'Desconocido';
        }
        if (stripos($userAgent, 'Windows') !== false) {
            return 'Windows';
        }
        if (stripos($userAgent, 'Android') !== false) {
            return 'Android';
        }
        if (stripos($userAgent, 'iPhone') !== false || stripos($userAgent, 'iPad') !== false) {
            return 'iOS';
        }
        if (stripos($userAgent, 'Mac OS') !== false || stripos($userAgent, 'Macintosh') !== false) {
            return 'macOS';
        }
        if (stripos($userAgent, 'Linux') !== false) {
            return 'Linux';
        }

        return 'Otro';
    }
}

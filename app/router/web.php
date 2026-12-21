<?php

declare(strict_types=1);

/**
 * Application web routes (vistas BladeOne y descargas protegidas).
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\ArchivosController;
use App\Controller\AsistenciaController;
use App\Controller\AuditoriaController;
use App\Controller\BaseDatosController;
use App\Controller\ConfiguracionController;
use App\Controller\DetallesAusenciasController;
use App\Controller\DetallesBeneficiosController;
use App\Controller\DetallesVacacionesController;
use App\Controller\DocumentosController;
use App\Controller\EditarEmpleadoController;
use App\Controller\EditarFamiliarController;
use App\Controller\EgresosController;
use App\Controller\FichaTecnicaController;
use App\Controller\HcmController;
use App\Controller\HistorialMovimientosController;
use App\Controller\IngresosController;
use App\Controller\InicioController;
use App\Controller\JubiladosController;
use App\Controller\PortalEmpleadoController;
use App\Controller\RegistrarEmpleadoController;
use App\Controller\RegistrarFamiliarController;
use App\Controller\RegistroAusenciaController;
use App\Controller\RegistroBeneficiosController;
use App\Controller\RegistrosEmpleadosController;
use App\Controller\RegistrosFamiliaresController;
use App\Controller\RegistroVacacionesController;
use App\Controller\RolesPermisosController;
use App\Controller\SesionController;
use App\Controller\TablasMaestrasController;
use App\Controller\TrasladosController;
use App\Controller\UsuariosController;
use App\Middleware\PermisosMidleware;
use App\Middleware\SesionMiddleware;

// Ruta de bienvenida
$router->get('/', [SesionController::class, 'render']);

// Ruta para el módulo Login
$router->get('/autenticacion', [SesionController::class, 'render']);

// Ruta para el módulo Dashboard
$router->get('/inicio', [InicioController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class);

// Ruta para registrar un empleado
$router->get('/empleado/registrar', [RegistrarEmpleadoController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('registroEmpleado.crear'));

// Rutas de tabla de empleados registrados
$router->get('/empleado/registros', [RegistrosEmpleadosController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('registroEmpleado.ver'));

// Rutas para editar un empleado (con ID en ruta o fallback por query)
$router->get('/empleado/editar/@id:[0-9]+', [EditarEmpleadoController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('registroEmpleado.editar'));

$router->get('/empleado/editar', [EditarEmpleadoController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('registroEmpleado.editar'));

// Ruta de tabla de familiares registrados
$router->get('/empleado/registros/familiar', [RegistrosFamiliaresController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('registroFamiliar.ver'));

// Ruta para asignar un familiar a un empleado
$router->get('/empleado/registrar/familiar', [RegistrarFamiliarController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('registroFamiliar.crear'));

// Rutas para editar un familiar (con ID en ruta o fallback por query)
$router->get('/empleado/familiar/editar/@id:[0-9]+', [EditarFamiliarController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('registroFamiliar.editar'));

$router->get('/empleado/familiar/editar', [EditarFamiliarController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('registroFamiliar.editar'));

// Ruta para asignar vacaciones
$router->get('/vacaciones', [RegistroVacacionesController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'));

// Ruta general de detalles de vacaciones y colectivas
$router->get('/vacaciones/detalles', [DetallesVacacionesController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'));

// Ruta de revisión y aprobación de precarga de vacaciones colectivas
$router->get('/vacaciones/colectivas/precarga', [RegistroVacacionesController::class, 'renderPrecargaColectivas'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'));

// Ruta para asignar ausencias justificadas de permisos y reposos
$router->get('/ausencia', [RegistroAusenciaController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('ausencias.ver'));

// Ruta general de detalles de ausencias justificadas (permisos, reposos y cargas familiares)
$router->get('/ausencia/detalles', [DetallesAusenciasController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('ausencias.ver'));

// Ruta para control diario de asistencia (entrada y salida)
$router->get('/asistencia', [AsistenciaController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('asistencia.ver'));

// [MARCAJE_EMPLEADO] Vista minimalista de asistencia personal para empleados
$router->get('/asistencia/empleado', [AsistenciaController::class, 'renderMarcajeEmpleado'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('asistenciaEmpleado.ver'));

// Ruta para asignar un beneficio a un trabajador o familiar
$router->get('/beneficios', [RegistroBeneficiosController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('beneficios.ver'));

// Ruta general de detalles de beneficios por trabajador y carga familiar
$router->get('/beneficios/detalles', [DetallesBeneficiosController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('beneficios.ver'));

// Ruta de revisión y aprobación de precarga masiva de beneficios
$router->get('/beneficios/precarga', [RegistroBeneficiosController::class, 'renderPrecarga'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('beneficios.ver'));

// Ruta del módulo Póliza HCM (Hospitalización, Cirugía y Maternidad)
$router->get('/hcm', [HcmController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('hcm.ver'));

// Ruta de catálogos del sistema
$router->get('/tablasmaestras', [TablasMaestrasController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('tablasMaestras.ver'));

// Rutas de Seguridad: Usuarios, Roles y Permisos
$router->get('/usuarios', [UsuariosController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('usuarios.ver'));

$router->get('/roles-permisos', [RolesPermisosController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('roles.ver'));

// [AUDITORIA_WEB] Ruta de Auditoría del Sistema
$router->get('/auditoria', [AuditoriaController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('auditoria.ver'));

// [BASE_DATOS_WEB] Ruta de Respaldo y Restauración de Base de Datos
$router->get('/base-datos', [BaseDatosController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::alguno(['respaldoBaseDatos.ver', 'restauracionBaseDatos.ver']));

// Explorador de archivos, Ficha Técnica, carga de expedientes y descarga segura de documentos
$router->get('/archivos/cargar', [ArchivosController::class, 'renderCarga'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('archivos.crear'));
$router->get('/ficha-tecnica', [FichaTecnicaController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('fichaTecnica.ver'));

$router->get('/archivos', [ArchivosController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('archivos.ver'));
$router->get('/archivos/empleado/@id:[0-9]+', [ArchivosController::class, 'renderEmpleado'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('archivos.ver'));
$router->get('/archivos/empleado/@id:[0-9]+/zip', [ArchivosController::class, 'descargarZipEmpleado'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('archivos.ver'));

$router->get('/documentos/@id:[0-9]+', [DocumentosController::class, 'descargarDocumento'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::alguno(['archivos.ver', 'registroEmpleado.ver', 'registroFamiliar.ver', 'ausencias.ver', 'beneficios.ver', 'portalEmpleado.perfil', 'movilizacion.ver']));

// --- Portal de Autogestión (Rol Empleado) ---
$router->get('/mi-portal/vacaciones', [PortalEmpleadoController::class, 'renderVacaciones'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::alguno(['portalEmpleado.vacaciones', 'portalEmpleado.ver']));
$router->get('/mi-portal/ausencias', [PortalEmpleadoController::class, 'renderAusencias'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::alguno(['portalEmpleado.ausencias', 'portalEmpleado.ver']));
$router->get('/mi-portal/perfil', [PortalEmpleadoController::class, 'renderPerfil'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::alguno(['portalEmpleado.perfil', 'portalEmpleado.ver']));
$router->get('/mi-portal/familiares', [PortalEmpleadoController::class, 'renderFamiliares'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::alguno(['portalEmpleado.familiares', 'portalEmpleado.ver']));

// --- Registro de Jubilados INCES ---
$router->get('/jubilados', [JubiladosController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('jubilados.ver'));

// --- Módulo de Ingresos (RRHH + Jefatura) ---
$router->get('/ingresos', [IngresosController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('ingresos.ver'));
$router->get('/ingresos/jefatura', [IngresosController::class, 'renderJefatura'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::alguno(['ingresos.jefatura', 'ingresosJefatura.ver']));

// --- Módulos de Egresos, Traslados e Historial de Movimientos ---
$router->get('/egresos', [EgresosController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('egresos.ver'));
$router->get('/traslados', [TrasladosController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('movilizacion.ver'));
$router->get('/movimientos/historial', [HistorialMovimientosController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class)
    ->addMiddleware(PermisosMidleware::permiso('movimientosHistorial.ver'));

// Configuración visual del usuario (tema del menú lateral)
$router->get('/configuracion', [ConfiguracionController::class, 'render'])
    ->addMiddleware(SesionMiddleware::class);

// Cerramos la sesión
$router->get('/cerrar_sesion', [SesionController::class, 'cerrarSesion'])
    ->addMiddleware(SesionMiddleware::class);

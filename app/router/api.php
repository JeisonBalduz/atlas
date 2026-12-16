<?php

declare(strict_types=1);

/**
 * Application API routes apuntando a los controladores generales de `App\Controller`.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\ArchivosController;
use App\Controller\AsistenciaController;
use App\Controller\AuditoriaController;
use App\Controller\BaseDatosController;
use App\Controller\DetallesAusenciasController;
use App\Controller\DetallesBeneficiosController;
use App\Controller\DetallesVacacionesController;
use App\Controller\DocumentosController;
use App\Controller\EditarEmpleadoController;
use App\Controller\EditarFamiliarController;
use App\Controller\FichaTecnicaController;
use App\Controller\InicioController;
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
use App\Controller\UsuariosController;
use App\Middleware\SesionMiddleware;
use flight\net\Router;

// Autenticación pública
$router->post('/api/autenticacion', [SesionController::class, 'autentecacion']);

// Endpoints protegidos por sesión
$router->group('/api', function (Router $router): void {
    // --- Inicio (métricas reales, usuarios y actividad reciente) ---
    $router->get('/inicio/datos', [InicioController::class, 'datos']);

    // --- Trabajadores ---
    $router->post('/empleados/datatable', [RegistrosEmpleadosController::class, 'datatable']);
    $router->get('/empleados/datatable', [RegistrosEmpleadosController::class, 'datatable']);
    $router->get('/empleados/familiares/@id:[0-9]+', [RegistrosEmpleadosController::class, 'familiares']);
    $router->get('/empleados/familiares-persona/@personaId:[0-9]+', [RegistrosEmpleadosController::class, 'familiaresPorPersona']);
    $router->get('/empleados/documentos/@id:[0-9]+', [DocumentosController::class, 'listarDocumentos']);
    $router->get('/empleados/recaudos/@id:[0-9]+', [EditarEmpleadoController::class, 'recaudos']);
    $router->post('/empleados/activar/@id:[0-9]+', [RegistrosEmpleadosController::class, 'activar']);
    $router->post('/empleados/activar', [RegistrosEmpleadosController::class, 'activar']);
    $router->post('/empleados/discapacidad/@id:[0-9]+', [RegistrosEmpleadosController::class, 'asignarDiscapacidad']);
    $router->get('/empleados/@id:[0-9]+', [RegistrosEmpleadosController::class, 'show']);
    $router->post('/empleados', [RegistrarEmpleadoController::class, 'store']);
    $router->put('/empleados/@id:[0-9]+', [EditarEmpleadoController::class, 'update']);
    $router->post('/empleados/@id:[0-9]+', [EditarEmpleadoController::class, 'update']);
    $router->get('/discapacidad/catalogos', [RegistrosEmpleadosController::class, 'catalogosDiscapacidad']);
    $router->delete('/empleados/@id:[0-9]+', [RegistrosEmpleadosController::class, 'destroy']);

    // --- Familiares ---
    $router->post('/familiares/datatable', [RegistrosFamiliaresController::class, 'datatable']);
    $router->get('/familiares/datatable', [RegistrosFamiliaresController::class, 'datatable']);
    $router->get('/familiares/recaudos/@id:[0-9]+', [EditarFamiliarController::class, 'recaudos']);
    $router->post('/familiares/discapacidad/@id:[0-9]+', [RegistrosFamiliaresController::class, 'asignarDiscapacidad']);
    $router->get('/familiares/@id:[0-9]+', [RegistrosFamiliaresController::class, 'show']);
    $router->post('/familiares', [RegistrarFamiliarController::class, 'store']);
    $router->put('/familiares/@id:[0-9]+', [EditarFamiliarController::class, 'update']);
    $router->post('/familiares/@id:[0-9]+', [EditarFamiliarController::class, 'update']);
    $router->delete('/familiares/@id:[0-9]+', [RegistrosFamiliaresController::class, 'destroy']);

    // --- Ausencias Justificadas (Permisos y Reposos Médicos) ---
    $router->get('/ausencias', [RegistroAusenciaController::class, 'listar']);
    $router->get('/ausencias/detalles', [DetallesAusenciasController::class, 'listar']);
    $router->get('/ausencias/historial-empleado/@empleadoId:[0-9]+', [RegistroAusenciaController::class, 'historialEmpleado']);
    $router->get('/ausencias/verificar-cruce-vacaciones', [RegistroAusenciaController::class, 'verificarCruceVacaciones']);
    $router->get('/ausencias/familiares-empleado/@empleadoId:[0-9]+', [RegistroAusenciaController::class, 'familiaresEmpleado']);
    $router->get('/ausencias/estado-permisos/@empleadoId:[0-9]+', [RegistroAusenciaController::class, 'estadoPermisosEmpleado']);
    $router->post('/ausencias/extender/@id:[0-9]+', [RegistroAusenciaController::class, 'extenderReposo']);
    $router->post('/ausencias/expediente-medico/@empleadoId:[0-9]+', [RegistroAusenciaController::class, 'subirForma1408']);
    $router->post('/ausencias/historial-documento/@historialId:[0-9]+', [RegistroAusenciaController::class, 'adjuntarDocumentoHistorial']);
    $router->get('/ausencias/@id:[0-9]+', [RegistroAusenciaController::class, 'show']);
    $router->post('/ausencias', [RegistroAusenciaController::class, 'store']);
    $router->put('/ausencias/@id:[0-9]+', [RegistroAusenciaController::class, 'update']);
    $router->post('/ausencias/@id:[0-9]+', [RegistroAusenciaController::class, 'update']);

    // --- Vacaciones y Colectivas ---
    $router->get('/vacaciones', [RegistroVacacionesController::class, 'listar']);
    $router->get('/vacaciones/detalles', [DetallesVacacionesController::class, 'listar']);
    $router->get('/vacaciones/historial-empleado/@empleadoId:[0-9]+', [DetallesVacacionesController::class, 'historialEmpleado']);
    $router->post('/vacaciones/historial-empleado/@empleadoId:[0-9]+/ajustar-dias', [DetallesVacacionesController::class, 'ajustarDias']);
    $router->get('/vacaciones/feriados', [RegistroVacacionesController::class, 'feriados']);
    $router->get('/vacaciones/colectivas/info', [RegistroVacacionesController::class, 'infoColectivas']);
    $router->post('/vacaciones/colectivas/generar', [RegistroVacacionesController::class, 'generarColectivas']);
    $router->get('/vacaciones/semana-santa/info', [RegistroVacacionesController::class, 'infoSemanaSanta']);
    $router->post('/vacaciones/semana-santa/generar', [RegistroVacacionesController::class, 'generarSemanaSanta']);
    $router->get('/vacaciones/colectivas/precarga', [RegistroVacacionesController::class, 'listarPrecargaColectivas']);
    $router->post('/vacaciones/colectivas/precarga/agregar', [RegistroVacacionesController::class, 'agregarPrecargaColectivas']);
    $router->post('/vacaciones/colectivas/precarga/actualizar', [RegistroVacacionesController::class, 'actualizarPrecargaColectivas']);
    $router->post('/vacaciones/colectivas/precarga/aprobar', [RegistroVacacionesController::class, 'aprobarPrecargaColectivas']);
    $router->post('/vacaciones/colectivas/precarga/cancelar', [RegistroVacacionesController::class, 'cancelarPrecargaColectivas']);
    $router->get('/vacaciones/saldo/@empleadoId:[0-9]+', [RegistroVacacionesController::class, 'saldo']);
    $router->get('/vacaciones/suspendibles', [RegistroVacacionesController::class, 'listarSuspendibles']);
    $router->post('/vacaciones/estatus/@id:[0-9]+', [RegistroVacacionesController::class, 'cambiarEstatus']);
    $router->get('/vacaciones/@id:[0-9]+', [RegistroVacacionesController::class, 'show']);
    $router->post('/vacaciones', [RegistroVacacionesController::class, 'store']);
    $router->put('/vacaciones/@id:[0-9]+', [RegistroVacacionesController::class, 'update']);

    // --- Asistencia Diaria (Entrada / Salida y bloqueo por reposo) ---
    $router->get('/asistencia', [AsistenciaController::class, 'listar']);
    $router->get('/asistencia/mi-estado', [AsistenciaController::class, 'estadoMarcajeEmpleado']);
    $router->post('/asistencia/marcar', [AsistenciaController::class, 'marcarPersonal']);
    $router->get('/asistencia/empleado/@empleadoId:[0-9]+', [AsistenciaController::class, 'estadoEmpleado']);
    $router->post('/asistencia/entrada', [AsistenciaController::class, 'entrada']);
    $router->post('/asistencia/salida', [AsistenciaController::class, 'salida']);
    $router->post('/asistencia/finalizar/@id:[0-9]+', [AsistenciaController::class, 'finalizar']);

    // --- Beneficios Socioeconómicos y Precarga Masiva ---
    $router->get('/beneficios', [RegistroBeneficiosController::class, 'listar']);
    $router->get('/beneficios/detalles', [DetallesBeneficiosController::class, 'listar']);
    $router->post('/beneficios/datatable', [RegistroBeneficiosController::class, 'datatable']);
    $router->get('/beneficios/elegibilidad/@empleadoId:[0-9]+', [RegistroBeneficiosController::class, 'elegibilidadEmpleado']);
    $router->get('/beneficios/estado-documental', [RegistroBeneficiosController::class, 'estadoDocumental']);
    $router->get('/beneficios/precarga', [RegistroBeneficiosController::class, 'listarPrecarga']);
    $router->post('/beneficios/precarga/agregar', [RegistroBeneficiosController::class, 'agregarPrecarga']);
    $router->post('/beneficios/precarga/actualizar', [RegistroBeneficiosController::class, 'actualizarPrecarga']);
    $router->post('/beneficios/precarga/aprobar', [RegistroBeneficiosController::class, 'aprobarPrecarga']);
    $router->post('/beneficios/precarga/cancelar', [RegistroBeneficiosController::class, 'cancelarPrecarga']);
    $router->post('/beneficios', [RegistroBeneficiosController::class, 'store']);
    $router->post('/beneficios/carga-masiva', [RegistroBeneficiosController::class, 'cargaMasiva']);
    $router->post('/beneficios/aprobar/@id:[0-9]+', [RegistroBeneficiosController::class, 'aprobar']);
    $router->put('/beneficios/@id:[0-9]+', [RegistroBeneficiosController::class, 'update']);
    $router->post('/beneficios/@id:[0-9]+', [RegistroBeneficiosController::class, 'update']);

    // --- Seguridad: Usuarios, Roles y Permisos ---
    $router->get('/usuarios', [UsuariosController::class, 'listar']);
    $router->post('/usuarios', [UsuariosController::class, 'store']);
    $router->post('/usuarios/estatus/@id:[0-9]+', [UsuariosController::class, 'cambiarEstatus']);
    $router->get('/usuarios/permisos/@id:[0-9]+', [UsuariosController::class, 'permisos']);
    $router->put('/usuarios/permisos/@id:[0-9]+', [UsuariosController::class, 'actualizarPermisos']);
    $router->put('/usuarios/@id:[0-9]+', [UsuariosController::class, 'update']);

    $router->get('/roles', [RolesPermisosController::class, 'listar']);
    $router->post('/roles', [RolesPermisosController::class, 'store']);
    $router->put('/roles/permisos/@id:[0-9]+', [RolesPermisosController::class, 'actualizarPermisos']);
    $router->put('/roles/@id:[0-9]+', [RolesPermisosController::class, 'update']);

    // --- [AUDITORIA_API] Auditoría del Sistema (DataTables Server-Side) ---
    $router->post('/auditoria/datatable', [AuditoriaController::class, 'datatable']);
    $router->get('/auditoria/datatable', [AuditoriaController::class, 'datatable']);

    // --- [BASE_DATOS_API] Respaldo, Restauración e Historial PostgreSQL ---
    $router->get('/base-datos/historial', [BaseDatosController::class, 'listarHistorial']);
    $router->post('/base-datos/respaldo', [BaseDatosController::class, 'descargarRespaldo']);
    $router->post('/base-datos/restaurar', [BaseDatosController::class, 'restaurar']);

    // --- Gestión Documental y Ficha Técnica ---
    $router->post('/ficha-tecnica/datatable', [FichaTecnicaController::class, 'datatable']);
    $router->get('/ficha-tecnica/datatable', [FichaTecnicaController::class, 'datatable']);
    $router->get('/ficha-tecnica/empleado/@id:[0-9]+', [FichaTecnicaController::class, 'obtenerDatosFicha']);
    $router->get('/archivos/raices', [ArchivosController::class, 'raices']);
    $router->get('/archivos/expediente/@id:[0-9]+', [ArchivosController::class, 'expedienteEmpleado']);
    $router->get('/archivos/empleado/@id:[0-9]+', [ArchivosController::class, 'empleado']);
    $router->post('/documentos', [DocumentosController::class, 'subirDocumento']);
    $router->post('/documentos/reemplazar/@id:[0-9]+', [DocumentosController::class, 'reemplazarDocumento']);

    // --- Selects dependientes de Ubicación ---
    $router->get('/ubicacion/municipios/@estadoId:[0-9]+', [RegistrarEmpleadoController::class, 'municipios']);
    $router->get('/ubicacion/parroquias/@municipioId:[0-9]+', [RegistrarEmpleadoController::class, 'parroquias']);

    // --- Selects remotos bajo demanda ---
    $router->get('/select/empleados', [RegistrosEmpleadosController::class, 'buscarParaSelect']);
    $router->get('/select/personas', [RegistroBeneficiosController::class, 'buscarPersonasParaSelect']);

    // --- Catálogos / Tablas Maestras ---
    $router->get('/catalogos/@tipo', [TablasMaestrasController::class, 'index']);
    $router->post('/catalogos/@tipo', [TablasMaestrasController::class, 'store']);
    $router->post('/catalogos/@tipo/activar/@id:[0-9]+', [TablasMaestrasController::class, 'activar']);
    $router->put('/catalogos/@tipo/@id:[0-9]+', [TablasMaestrasController::class, 'update']);
    $router->delete('/catalogos/@tipo/@id:[0-9]+', [TablasMaestrasController::class, 'destroy']);
}, [SesionMiddleware::class]);

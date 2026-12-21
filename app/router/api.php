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
use flight\net\Router;

// Autenticación pública
$router->post('/api/autenticacion', [SesionController::class, 'autentecacion']);

// Endpoints protegidos por sesión y permisos granulares
$router->group('/api', function (Router $router): void {
    // --- Inicio (métricas reales, usuarios y actividad reciente) ---
    $router->get('/inicio/datos', [InicioController::class, 'datos']);

    // --- Trabajadores ---
    $router->post('/empleados/datatable', [RegistrosEmpleadosController::class, 'datatable'])
        ->addMiddleware(PermisosMidleware::permiso('registroEmpleado.ver'));
    $router->get('/empleados/datatable', [RegistrosEmpleadosController::class, 'datatable'])
        ->addMiddleware(PermisosMidleware::permiso('registroEmpleado.ver'));
    $router->get('/empleados/familiares/@id:[0-9]+', [RegistrosEmpleadosController::class, 'familiares'])
        ->addMiddleware(PermisosMidleware::alguno(['registroEmpleado.ver', 'registroFamiliar.ver']));
    $router->get('/empleados/familiares-persona/@personaId:[0-9]+', [RegistrosEmpleadosController::class, 'familiaresPorPersona'])
        ->addMiddleware(PermisosMidleware::alguno(['registroEmpleado.ver', 'registroFamiliar.ver']));
    $router->get('/empleados/documentos/@id:[0-9]+', [DocumentosController::class, 'listarDocumentos'])
        ->addMiddleware(PermisosMidleware::alguno(['registroEmpleado.ver', 'archivos.ver']));
    $router->get('/empleados/recaudos/@id:[0-9]+', [EditarEmpleadoController::class, 'recaudos'])
        ->addMiddleware(PermisosMidleware::alguno(['registroEmpleado.ver', 'registroEmpleado.editar']));
    $router->post('/empleados/activar/@id:[0-9]+', [RegistrosEmpleadosController::class, 'activar'])
        ->addMiddleware(PermisosMidleware::permiso('registroEmpleado.editar'));
    $router->post('/empleados/activar', [RegistrosEmpleadosController::class, 'activar'])
        ->addMiddleware(PermisosMidleware::permiso('registroEmpleado.editar'));
    $router->post('/empleados/discapacidad/@id:[0-9]+', [RegistrosEmpleadosController::class, 'asignarDiscapacidad'])
        ->addMiddleware(PermisosMidleware::permiso('registroEmpleado.editar'));
    $router->get('/empleados/@id:[0-9]+', [RegistrosEmpleadosController::class, 'show'])
        ->addMiddleware(PermisosMidleware::alguno(['registroEmpleado.ver', 'registroFamiliar.ver', 'registroFamiliar.crear', 'registroFamiliar.editar']));
    $router->post('/empleados', [RegistrarEmpleadoController::class, 'store'])
        ->addMiddleware(PermisosMidleware::permiso('registroEmpleado.crear'));
    $router->put('/empleados/@id:[0-9]+', [EditarEmpleadoController::class, 'update'])
        ->addMiddleware(PermisosMidleware::permiso('registroEmpleado.editar'));
    $router->post('/empleados/@id:[0-9]+', [EditarEmpleadoController::class, 'update'])
        ->addMiddleware(PermisosMidleware::permiso('registroEmpleado.editar'));
    $router->get('/discapacidad/catalogos', [RegistrosEmpleadosController::class, 'catalogosDiscapacidad']);
    $router->delete('/empleados/@id:[0-9]+', [RegistrosEmpleadosController::class, 'destroy'])
        ->addMiddleware(PermisosMidleware::permiso('registroEmpleado.eliminar'));

    // --- Familiares ---
    $router->post('/familiares/datatable', [RegistrosFamiliaresController::class, 'datatable'])
        ->addMiddleware(PermisosMidleware::permiso('registroFamiliar.ver'));
    $router->get('/familiares/datatable', [RegistrosFamiliaresController::class, 'datatable'])
        ->addMiddleware(PermisosMidleware::permiso('registroFamiliar.ver'));
    $router->get('/familiares/recaudos/@id:[0-9]+', [EditarFamiliarController::class, 'recaudos'])
        ->addMiddleware(PermisosMidleware::alguno(['registroFamiliar.ver', 'registroFamiliar.editar']));
    $router->post('/familiares/discapacidad/@id:[0-9]+', [RegistrosFamiliaresController::class, 'asignarDiscapacidad'])
        ->addMiddleware(PermisosMidleware::permiso('registroFamiliar.editar'));
    $router->get('/familiares/@id:[0-9]+', [RegistrosFamiliaresController::class, 'show'])
        ->addMiddleware(PermisosMidleware::permiso('registroFamiliar.ver'));
    $router->post('/familiares', [RegistrarFamiliarController::class, 'store'])
        ->addMiddleware(PermisosMidleware::permiso('registroFamiliar.crear'));
    $router->put('/familiares/@id:[0-9]+', [EditarFamiliarController::class, 'update'])
        ->addMiddleware(PermisosMidleware::permiso('registroFamiliar.editar'));
    $router->post('/familiares/@id:[0-9]+', [EditarFamiliarController::class, 'update'])
        ->addMiddleware(PermisosMidleware::permiso('registroFamiliar.editar'));
    $router->delete('/familiares/@id:[0-9]+', [RegistrosFamiliaresController::class, 'destroy'])
        ->addMiddleware(PermisosMidleware::permiso('registroFamiliar.eliminar'));

    // --- Ausencias Justificadas (Permisos y Reposos Médicos) ---
    $router->get('/ausencias', [RegistroAusenciaController::class, 'listar'])
        ->addMiddleware(PermisosMidleware::permiso('ausencias.ver'));
    $router->get('/ausencias/detalles', [DetallesAusenciasController::class, 'listar'])
        ->addMiddleware(PermisosMidleware::permiso('ausencias.ver'));
    $router->get('/ausencias/historial-empleado/@empleadoId:[0-9]+', [RegistroAusenciaController::class, 'historialEmpleado'])
        ->addMiddleware(PermisosMidleware::permiso('ausencias.ver'));
    $router->get('/ausencias/verificar-cruce-vacaciones', [RegistroAusenciaController::class, 'verificarCruceVacaciones'])
        ->addMiddleware(PermisosMidleware::alguno(['ausencias.crear', 'ausencias.editar']));
    $router->get('/ausencias/familiares-empleado/@empleadoId:[0-9]+', [RegistroAusenciaController::class, 'familiaresEmpleado'])
        ->addMiddleware(PermisosMidleware::alguno(['ausencias.ver', 'ausencias.crear', 'ausencias.editar']));
    $router->get('/ausencias/estado-permisos/@empleadoId:[0-9]+', [RegistroAusenciaController::class, 'estadoPermisosEmpleado'])
        ->addMiddleware(PermisosMidleware::alguno(['ausencias.ver', 'ausencias.crear', 'ausencias.editar']));
    $router->post('/ausencias/extender/@id:[0-9]+', [RegistroAusenciaController::class, 'extenderReposo'])
        ->addMiddleware(PermisosMidleware::permiso('ausencias.editar'));
    $router->post('/ausencias/expediente-medico/@empleadoId:[0-9]+', [RegistroAusenciaController::class, 'subirForma1408'])
        ->addMiddleware(PermisosMidleware::permiso('ausencias.editar'));
    $router->post('/ausencias/historial-documento/@historialId:[0-9]+', [RegistroAusenciaController::class, 'adjuntarDocumentoHistorial'])
        ->addMiddleware(PermisosMidleware::permiso('ausencias.editar'));
    $router->get('/ausencias/@id:[0-9]+', [RegistroAusenciaController::class, 'show'])
        ->addMiddleware(PermisosMidleware::permiso('ausencias.ver'));
    $router->post('/ausencias', [RegistroAusenciaController::class, 'store'])
        ->addMiddleware(PermisosMidleware::permiso('ausencias.crear'));
    $router->put('/ausencias/@id:[0-9]+', [RegistroAusenciaController::class, 'update'])
        ->addMiddleware(PermisosMidleware::permiso('ausencias.editar'));
    $router->post('/ausencias/@id:[0-9]+', [RegistroAusenciaController::class, 'update'])
        ->addMiddleware(PermisosMidleware::permiso('ausencias.editar'));

    // --- Vacaciones y Colectivas ---
    $router->get('/vacaciones', [RegistroVacacionesController::class, 'listar'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'));
    $router->get('/vacaciones/detalles', [DetallesVacacionesController::class, 'listar'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'));
    $router->get('/vacaciones/historial-empleado/@empleadoId:[0-9]+', [DetallesVacacionesController::class, 'historialEmpleado'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'));
    $router->post('/vacaciones/historial-empleado/@empleadoId:[0-9]+/ajustar-dias', [DetallesVacacionesController::class, 'ajustarDias'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.editar'));
    $router->get('/vacaciones/feriados', [RegistroVacacionesController::class, 'feriados']);
    $router->get('/vacaciones/colectivas/info', [RegistroVacacionesController::class, 'infoColectivas'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'));
    $router->post('/vacaciones/colectivas/generar', [RegistroVacacionesController::class, 'generarColectivas'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.crear'));
    $router->get('/vacaciones/semana-santa/info', [RegistroVacacionesController::class, 'infoSemanaSanta'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'));
    $router->post('/vacaciones/semana-santa/generar', [RegistroVacacionesController::class, 'generarSemanaSanta'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.crear'));
    $router->get('/vacaciones/colectivas/precarga', [RegistroVacacionesController::class, 'listarPrecargaColectivas'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'));
    $router->post('/vacaciones/colectivas/precarga/agregar', [RegistroVacacionesController::class, 'agregarPrecargaColectivas'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.crear'));
    $router->post('/vacaciones/colectivas/precarga/actualizar', [RegistroVacacionesController::class, 'actualizarPrecargaColectivas'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.editar'));
    $router->post('/vacaciones/colectivas/precarga/aprobar', [RegistroVacacionesController::class, 'aprobarPrecargaColectivas'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.editar'));
    $router->post('/vacaciones/colectivas/precarga/cancelar', [RegistroVacacionesController::class, 'cancelarPrecargaColectivas'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.eliminar'));
    $router->get('/vacaciones/saldo/@empleadoId:[0-9]+', [RegistroVacacionesController::class, 'saldo'])
        ->addMiddleware(PermisosMidleware::alguno(['vacaciones.ver', 'vacaciones.crear', 'vacaciones.editar']));
    $router->get('/vacaciones/suspendibles', [RegistroVacacionesController::class, 'listarSuspendibles'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.editar'));
    $router->post('/vacaciones/estatus/@id:[0-9]+', [RegistroVacacionesController::class, 'cambiarEstatus'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.editar'));
    $router->get('/vacaciones/@id:[0-9]+', [RegistroVacacionesController::class, 'show'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'));
    $router->post('/vacaciones', [RegistroVacacionesController::class, 'store'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.crear'));
    $router->put('/vacaciones/@id:[0-9]+', [RegistroVacacionesController::class, 'update'])
        ->addMiddleware(PermisosMidleware::permiso('vacaciones.editar'));

    // --- Asistencia Diaria (Entrada / Salida y bloqueo por reposo) ---
    $router->get('/asistencia', [AsistenciaController::class, 'listar'])
        ->addMiddleware(PermisosMidleware::permiso('asistencia.ver'));
    $router->get('/asistencia/mi-estado', [AsistenciaController::class, 'estadoMarcajeEmpleado'])
        ->addMiddleware(PermisosMidleware::permiso('asistenciaEmpleado.ver'));
    $router->post('/asistencia/marcar', [AsistenciaController::class, 'marcarPersonal'])
        ->addMiddleware(PermisosMidleware::permiso('asistenciaEmpleado.crear'));
    $router->get('/asistencia/empleado/@empleadoId:[0-9]+', [AsistenciaController::class, 'estadoEmpleado'])
        ->addMiddleware(PermisosMidleware::permiso('asistencia.ver'));
    $router->post('/asistencia/entrada', [AsistenciaController::class, 'entrada'])
        ->addMiddleware(PermisosMidleware::permiso('asistencia.crear'));
    $router->post('/asistencia/salida', [AsistenciaController::class, 'salida'])
        ->addMiddleware(PermisosMidleware::permiso('asistencia.editar'));
    $router->post('/asistencia/finalizar/@id:[0-9]+', [AsistenciaController::class, 'finalizar'])
        ->addMiddleware(PermisosMidleware::permiso('asistencia.editar'));

    // --- Beneficios Socioeconómicos y Precarga Masiva ---
    $router->get('/beneficios', [RegistroBeneficiosController::class, 'listar'])
        ->addMiddleware(PermisosMidleware::permiso('beneficios.ver'));
    $router->get('/beneficios/detalles', [DetallesBeneficiosController::class, 'listar'])
        ->addMiddleware(PermisosMidleware::permiso('beneficios.ver'));
    $router->post('/beneficios/datatable', [RegistroBeneficiosController::class, 'datatable'])
        ->addMiddleware(PermisosMidleware::permiso('beneficios.ver'));
    $router->get('/beneficios/elegibilidad/@empleadoId:[0-9]+', [RegistroBeneficiosController::class, 'elegibilidadEmpleado'])
        ->addMiddleware(PermisosMidleware::permiso('beneficios.ver'));
    $router->get('/beneficios/estado-documental', [RegistroBeneficiosController::class, 'estadoDocumental'])
        ->addMiddleware(PermisosMidleware::alguno(['beneficios.ver', 'beneficios.crear', 'beneficios.editar']));
    $router->get('/beneficios/precarga', [RegistroBeneficiosController::class, 'listarPrecarga'])
        ->addMiddleware(PermisosMidleware::permiso('beneficios.ver'));
    $router->post('/beneficios/precarga/agregar', [RegistroBeneficiosController::class, 'agregarPrecarga'])
        ->addMiddleware(PermisosMidleware::permiso('beneficios.crear'));
    $router->post('/beneficios/precarga/actualizar', [RegistroBeneficiosController::class, 'actualizarPrecarga'])
        ->addMiddleware(PermisosMidleware::permiso('beneficios.editar'));
    $router->post('/beneficios/precarga/aprobar', [RegistroBeneficiosController::class, 'aprobarPrecarga'])
        ->addMiddleware(PermisosMidleware::permiso('beneficios.editar'));
    $router->post('/beneficios/precarga/cancelar', [RegistroBeneficiosController::class, 'cancelarPrecarga'])
        ->addMiddleware(PermisosMidleware::permiso('beneficios.eliminar'));
    $router->post('/beneficios', [RegistroBeneficiosController::class, 'store'])
        ->addMiddleware(PermisosMidleware::permiso('beneficios.crear'));
    $router->post('/beneficios/carga-masiva', [RegistroBeneficiosController::class, 'cargaMasiva'])
        ->addMiddleware(PermisosMidleware::permiso('beneficios.crear'));
    $router->post('/beneficios/aprobar/@id:[0-9]+', [RegistroBeneficiosController::class, 'aprobar'])
        ->addMiddleware(PermisosMidleware::permiso('beneficios.editar'));
    $router->put('/beneficios/@id:[0-9]+', [RegistroBeneficiosController::class, 'update'])
        ->addMiddleware(PermisosMidleware::permiso('beneficios.editar'));
    $router->post('/beneficios/@id:[0-9]+', [RegistroBeneficiosController::class, 'update'])
        ->addMiddleware(PermisosMidleware::permiso('beneficios.editar'));

    // --- Póliza HCM (Hospitalización, Cirugía y Maternidad) ---
    $router->get('/hcm', [HcmController::class, 'listar'])
        ->addMiddleware(PermisosMidleware::permiso('hcm.ver'));
    $router->post('/hcm', [HcmController::class, 'store'])
        ->addMiddleware(PermisosMidleware::permiso('hcm.crear'));
    $router->post('/hcm/estatus/@id:[0-9]+', [HcmController::class, 'cambiarEstatus'])
        ->addMiddleware(PermisosMidleware::alguno(['hcm.aprobar', 'hcm.editar']));
    $router->post('/hcm/excluir/@id:[0-9]+', [HcmController::class, 'excluir'])
        ->addMiddleware(PermisosMidleware::alguno(['hcm.excluir', 'hcm.editar']));
    $router->get('/hcm/empleado/@id:[0-9]+/familiares', [HcmController::class, 'familiaresEmpleado'])
        ->addMiddleware(PermisosMidleware::permiso('hcm.ver'));
    $router->get('/hcm/empleado/@id:[0-9]+/historial', [HcmController::class, 'historial'])
        ->addMiddleware(PermisosMidleware::permiso('hcm.historial'));

    // --- Seguridad: Usuarios, Roles y Permisos ---
    $router->get('/usuarios', [UsuariosController::class, 'listar'])
        ->addMiddleware(PermisosMidleware::permiso('usuarios.ver'));
    $router->post('/usuarios', [UsuariosController::class, 'store'])
        ->addMiddleware(PermisosMidleware::permiso('usuarios.crear'));
    $router->post('/usuarios/estatus/@id:[0-9]+', [UsuariosController::class, 'cambiarEstatus'])
        ->addMiddleware(PermisosMidleware::alguno(['usuarios.editar', 'usuarios.eliminar']));
    $router->get('/usuarios/permisos/@id:[0-9]+', [UsuariosController::class, 'permisos'])
        ->addMiddleware(PermisosMidleware::permiso('usuarios.ver'));
    $router->put('/usuarios/permisos/@id:[0-9]+', [UsuariosController::class, 'actualizarPermisos'])
        ->addMiddleware(PermisosMidleware::permiso('usuarios.editar'));
    $router->put('/usuarios/@id:[0-9]+', [UsuariosController::class, 'update'])
        ->addMiddleware(PermisosMidleware::permiso('usuarios.editar'));

    $router->get('/roles', [RolesPermisosController::class, 'listar'])
        ->addMiddleware(PermisosMidleware::alguno(['roles.ver', 'usuarios.crear', 'usuarios.editar']));
    $router->post('/roles', [RolesPermisosController::class, 'store'])
        ->addMiddleware(PermisosMidleware::permiso('roles.crear'));
    $router->put('/roles/permisos/@id:[0-9]+', [RolesPermisosController::class, 'actualizarPermisos'])
        ->addMiddleware(PermisosMidleware::permiso('roles.editar'));
    $router->put('/roles/@id:[0-9]+', [RolesPermisosController::class, 'update'])
        ->addMiddleware(PermisosMidleware::permiso('roles.editar'));

    // --- [AUDITORIA_API] Auditoría del Sistema (DataTables Server-Side) ---
    $router->post('/auditoria/datatable', [AuditoriaController::class, 'datatable'])
        ->addMiddleware(PermisosMidleware::permiso('auditoria.ver'));
    $router->get('/auditoria/datatable', [AuditoriaController::class, 'datatable'])
        ->addMiddleware(PermisosMidleware::permiso('auditoria.ver'));

    // --- [BASE_DATOS_API] Respaldo, Restauración e Historial PostgreSQL ---
    $router->get('/base-datos/historial', [BaseDatosController::class, 'listarHistorial'])
        ->addMiddleware(PermisosMidleware::alguno(['respaldoBaseDatos.ver', 'restauracionBaseDatos.ver']));
    $router->post('/base-datos/respaldo', [BaseDatosController::class, 'descargarRespaldo'])
        ->addMiddleware(PermisosMidleware::permiso('respaldoBaseDatos.crear'));
    $router->post('/base-datos/restaurar', [BaseDatosController::class, 'restaurar'])
        ->addMiddleware(PermisosMidleware::permiso('restauracionBaseDatos.editar'));

    // --- Gestión Documental y Ficha Técnica ---
    $router->post('/ficha-tecnica/datatable', [FichaTecnicaController::class, 'datatable'])
        ->addMiddleware(PermisosMidleware::permiso('fichaTecnica.ver'));
    $router->get('/ficha-tecnica/datatable', [FichaTecnicaController::class, 'datatable'])
        ->addMiddleware(PermisosMidleware::permiso('fichaTecnica.ver'));
    $router->get('/ficha-tecnica/empleado/@id:[0-9]+', [FichaTecnicaController::class, 'obtenerDatosFicha'])
        ->addMiddleware(PermisosMidleware::permiso('fichaTecnica.ver'));
    $router->get('/archivos/raices', [ArchivosController::class, 'raices'])
        ->addMiddleware(PermisosMidleware::permiso('archivos.ver'));
    $router->get('/archivos/expediente/@id:[0-9]+', [ArchivosController::class, 'expedienteEmpleado'])
        ->addMiddleware(PermisosMidleware::alguno(['archivos.ver', 'archivos.crear']));
    $router->get('/archivos/empleado/@id:[0-9]+', [ArchivosController::class, 'empleado'])
        ->addMiddleware(PermisosMidleware::permiso('archivos.ver'));
    $router->post('/archivos/carpetas', [ArchivosController::class, 'crearCarpeta'])
        ->addMiddleware(PermisosMidleware::alguno(['archivos.crear', 'archivos.editar']));
    $router->patch('/archivos/carpetas/@id:[0-9]+', [ArchivosController::class, 'actualizarCarpeta'])
        ->addMiddleware(PermisosMidleware::permiso('archivos.editar'));
    $router->delete('/archivos/carpetas/@id:[0-9]+', [ArchivosController::class, 'eliminarCarpeta'])
        ->addMiddleware(PermisosMidleware::permiso('archivos.editar'));
    $router->post('/archivos/agrupar', [ArchivosController::class, 'agruparEmpleados'])
        ->addMiddleware(PermisosMidleware::alguno(['archivos.crear', 'archivos.editar']));
    $router->patch('/archivos/documentos/@id:[0-9]+/mover', [ArchivosController::class, 'moverDocumento'])
        ->addMiddleware(PermisosMidleware::permiso('archivos.editar'));
    $router->post('/documentos', [DocumentosController::class, 'subirDocumento'])
        ->addMiddleware(PermisosMidleware::alguno(['archivos.crear', 'registroEmpleado.editar', 'registroFamiliar.editar']));
    $router->post('/documentos/reemplazar/@id:[0-9]+', [DocumentosController::class, 'reemplazarDocumento'])
        ->addMiddleware(PermisosMidleware::alguno(['archivos.editar', 'registroEmpleado.editar', 'registroFamiliar.editar']));

    // --- Selects dependientes de Ubicación ---
    $router->get('/ubicacion/municipios/@estadoId:[0-9]+', [RegistrarEmpleadoController::class, 'municipios']);
    $router->get('/ubicacion/parroquias/@municipioId:[0-9]+', [RegistrarEmpleadoController::class, 'parroquias']);

    // --- Selects remotos bajo demanda ---
    $router->get('/select/empleados', [RegistrosEmpleadosController::class, 'buscarParaSelect']);
    $router->get('/select/personas', [RegistroBeneficiosController::class, 'buscarPersonasParaSelect']);

    // --- Catálogos / Tablas Maestras ---
    $router->get('/catalogos/@tipo', [TablasMaestrasController::class, 'index'])
        ->addMiddleware(PermisosMidleware::permiso('tablasMaestras.ver'));
    $router->post('/catalogos/@tipo', [TablasMaestrasController::class, 'store'])
        ->addMiddleware(PermisosMidleware::permiso('tablasMaestras.crear'));
    $router->post('/catalogos/@tipo/activar/@id:[0-9]+', [TablasMaestrasController::class, 'activar'])
        ->addMiddleware(PermisosMidleware::permiso('tablasMaestras.editar'));
    $router->put('/catalogos/@tipo/@id:[0-9]+', [TablasMaestrasController::class, 'update'])
        ->addMiddleware(PermisosMidleware::permiso('tablasMaestras.editar'));
    $router->delete('/catalogos/@tipo/@id:[0-9]+', [TablasMaestrasController::class, 'destroy'])
        ->addMiddleware(PermisosMidleware::permiso('tablasMaestras.eliminar'));

    // --- Portal de Autogestión (Rol Empleado) ---
    $router->get('/portal-empleado/vacaciones', [PortalEmpleadoController::class, 'datosVacaciones'])
        ->addMiddleware(PermisosMidleware::alguno(['portalEmpleado.vacaciones', 'portalEmpleado.ver']));
    $router->post('/portal-empleado/vacaciones', [PortalEmpleadoController::class, 'solicitarVacaciones'])
        ->addMiddleware(PermisosMidleware::alguno(['portalEmpleado.vacaciones', 'portalEmpleado.crear']));
    $router->get('/portal-empleado/ausencias', [PortalEmpleadoController::class, 'datosAusencias'])
        ->addMiddleware(PermisosMidleware::alguno(['portalEmpleado.ausencias', 'portalEmpleado.ver']));
    $router->get('/portal-empleado/perfil', [PortalEmpleadoController::class, 'datosPerfil'])
        ->addMiddleware(PermisosMidleware::alguno(['portalEmpleado.perfil', 'portalEmpleado.ver']));
    $router->post('/portal-empleado/perfil', [PortalEmpleadoController::class, 'actualizarPerfil'])
        ->addMiddleware(PermisosMidleware::alguno(['portalEmpleado.perfil', 'portalEmpleado.editar']));
    $router->get('/portal-empleado/familiares', [PortalEmpleadoController::class, 'datosFamiliares'])
        ->addMiddleware(PermisosMidleware::alguno(['portalEmpleado.familiares', 'portalEmpleado.ver']));
    $router->post('/portal-empleado/familiares', [PortalEmpleadoController::class, 'guardarFamiliar'])
        ->addMiddleware(PermisosMidleware::alguno(['portalEmpleado.familiares', 'portalEmpleado.crear']));
    $router->post('/portal-empleado/familiares/@id:[0-9]+', [PortalEmpleadoController::class, 'guardarFamiliar'])
        ->addMiddleware(PermisosMidleware::alguno(['portalEmpleado.familiares', 'portalEmpleado.editar']));

    // --- Jubilados INCES ---
    $router->get('/jubilados', [JubiladosController::class, 'listar'])
        ->addMiddleware(PermisosMidleware::permiso('jubilados.ver'));
    $router->get('/jubilados/evaluar/@id:[0-9]+', [JubiladosController::class, 'evaluarEmpleado'])
        ->addMiddleware(PermisosMidleware::permiso('jubilados.ver'));
    $router->post('/jubilados', [JubiladosController::class, 'store'])
        ->addMiddleware(PermisosMidleware::permiso('jubilados.crear'));

    // --- Ingresos (RRHH + Jefatura) ---
    $router->get('/select/usuarios-jefatura', [IngresosController::class, 'usuariosJefaturaSelect'])
        ->addMiddleware(PermisosMidleware::permiso('ingresos.ver'));
    $router->get('/ingresos', [IngresosController::class, 'listar'])
        ->addMiddleware(PermisosMidleware::permiso('ingresos.ver'));
    $router->post('/ingresos', [IngresosController::class, 'store'])
        ->addMiddleware(PermisosMidleware::permiso('ingresos.crear'));
    $router->post('/ingresos/asignar-jefatura', [IngresosController::class, 'asignarJefatura'])
        ->addMiddleware(PermisosMidleware::permiso('ingresos.editar'));
    $router->get('/ingresos/jefatura', [IngresosController::class, 'listarJefatura'])
        ->addMiddleware(PermisosMidleware::alguno(['ingresos.jefatura', 'ingresosJefatura.ver']));
    $router->post('/ingresos/jefatura/decision', [IngresosController::class, 'decisionJefatura'])
        ->addMiddleware(PermisosMidleware::alguno(['ingresos.jefatura', 'ingresosJefatura.editar']));
    $router->post('/ingresos/entrevista/decision', [IngresosController::class, 'decisionEntrevista'])
        ->addMiddleware(PermisosMidleware::permiso('ingresos.editar'));
    $router->get('/ingresos/@id:[0-9]+/recaudos', [IngresosController::class, 'recaudos'])
        ->addMiddleware(PermisosMidleware::permiso('ingresos.ver'));
    $router->post('/ingresos/@id:[0-9]+/expediente', [IngresosController::class, 'cargarExpediente'])
        ->addMiddleware(PermisosMidleware::permiso('ingresos.editar'));
    $router->post('/ingresos/@id:[0-9]+/formalizar', [IngresosController::class, 'formalizar'])
        ->addMiddleware(PermisosMidleware::permiso('ingresos.formalizar'));

    // --- Egresos ---
    $router->get('/egresos', [EgresosController::class, 'listar'])
        ->addMiddleware(PermisosMidleware::permiso('egresos.ver'));
    $router->get('/egresos/recaudos/@id:[0-9]+', [EgresosController::class, 'recaudosEmpleado'])
        ->addMiddleware(PermisosMidleware::permiso('egresos.ver'));
    $router->post('/egresos', [EgresosController::class, 'store'])
        ->addMiddleware(PermisosMidleware::permiso('egresos.crear'));
    $router->post('/egresos/etapa/@id:[0-9]+', [EgresosController::class, 'avanzarEtapa'])
        ->addMiddleware(PermisosMidleware::alguno(['egresos.aprobar', 'egresos.editar']));

    // --- Traslados y Comisiones de Servicio ---
    $router->get('/traslados', [TrasladosController::class, 'listar'])
        ->addMiddleware(PermisosMidleware::permiso('movilizacion.ver'));
    $router->post('/traslados', [TrasladosController::class, 'store'])
        ->addMiddleware(PermisosMidleware::permiso('movilizacion.crear'));
    $router->post('/traslados/finalizar/@id:[0-9]+', [TrasladosController::class, 'finalizarComision'])
        ->addMiddleware(PermisosMidleware::permiso('movilizacion.editar'));

    // --- Historial Unificado de Movimientos ---
    $router->get('/movimientos/historial', [HistorialMovimientosController::class, 'listar'])
        ->addMiddleware(PermisosMidleware::permiso('movimientosHistorial.ver'));
    $router->get('/movimientos/historial/empleado/@id:[0-9]+', [HistorialMovimientosController::class, 'porEmpleado'])
        ->addMiddleware(PermisosMidleware::permiso('movimientosHistorial.ver'));
    $router->get('/movimientos/historial/postulante/@id:[0-9]+', [HistorialMovimientosController::class, 'porPostulante'])
        ->addMiddleware(PermisosMidleware::permiso('ingresos.ver'));
}, [SesionMiddleware::class]);

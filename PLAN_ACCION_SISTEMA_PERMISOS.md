# PLAN DE ACCIÓN — SISTEMA DE PERMISOS GRANULARES (ATLAS)

> **Modo de ejecución objetivo:** Hydrogen (ejecución secuencial, atómica y exacta).  
> **Auditoría base:** Inspección real de PostgreSQL (`rol`, `permisos`, `rol_permiso`, `usuario_permisos`, `usuarios`, `fn_obtener_datos_usuario`), rutas (`app/router/api.php`, `app/router/web.php`), middleware (`app/Middleware/PermisosMidleware.php`), sesión (`app/Services/ContextoSesion.php`), controladores, 25 vistas `.blade.php`, menú lateral y scripts `.js`.

---

## REGLAS INQUEBRANTABLES PARA HYDROGEN

1. **CERO PRUEBAS:** No ejecutar ni crear pruebas unitarias, tests de integración, scripts de verificación automatizada ni `composer test`.
2. **PROHIBIDO TOCAR `app/config/`:** Ninguna tarea de este plan modifica archivos dentro de `app/config/`.
3. **CERO REFACTORS FUERA DE ALCANCE:** Modificar únicamente los archivos, líneas y tablas indicados en cada tarea.
4. **PERMISOS, NUNCA ROLES:** Nunca validar por nombre o ID de rol en rutas, controladores, vistas ni JS. Toda validación debe verificar un permiso específico (`modulo.accion`), con el único bypass centralizado para el rol **`Administrador`** (dentro de `ContextoSesion::esAdministrador()` y el helper JS `tienePermiso()`).
5. **REUTILIZAR INFRAESTRUCTURA EXISTENTE:** Reutilizar `App\Middleware\PermisosMidleware`, `App\Services\ContextoSesion`, `BaseController::renderVista()` y `resources/views/layouts/permiso_acceso.blade.php`.
6. **PERMISOS EDITABLES EN BD:** La asignación inicial de roles se persiste en `rol_permiso` (y se sincroniza en `usuario_permisos`) para que pueda modificarse dinámicamente desde `/roles-permisos` y `/usuarios` sin tocar código.

---

## HALLAZGOS CRÍTICOS DE LA AUDITORÍA (BASE DEL PLAN)

Antes de entrar a las fases, estos son los **5 hallazgos técnicos reales** detectados en el código y la base de datos que este plan resuelve:

1. **Bug en `ContextoSesion::tienePermiso()` (`app/Services/ContextoSesion.php:118-121`):**
   - `fn_obtener_datos_usuario()` en PostgreSQL devuelve `permisos` como arreglo de objetos: `[{"permiso_id": 1, "nombre_permiso": "beneficios.ver"}, ...]`.
   - `ContextoSesion::tienePermiso()` hace `in_array($permiso, self::permisos(), true)`, lo que **siempre devuelve `false`** al buscar un `string` dentro de un arreglo de arrays asociativos. Tampoco tiene bypass para `Administrador`.
2. **Bugs en `PermisosMidleware` (`app/Middleware/PermisosMidleware.php`):**
   - Solo detecta JSON con `Flight::request()->ajax`, pero `resources/js/class/Solicitud.js` envía `Accept: application/json` sin `X-Requested-With`, por lo que las rutas `/api/*` devolverían HTML 403 en lugar de JSON 403.
   - Usa `App\Model\VwEmpleadoModel::obtenerCedulaId(1)` (clase inexistente y ID `1` hardcodeado).
   - Solo soporta 1 permiso exacto; varias rutas compartidas (ej. `POST /api/documentos`, `GET /documentos/@id`, `GET /base-datos`) necesitan soporte OR (`PermisosMidleware::alguno([...])`).
3. **Bugs en `resources/views/layouts/permiso_acceso.blade.php`:**
   - Usa `@section('siderbar')` + `@include('layouts.siderbar')` (inexistente; el archivo real es `layouts.menu_lateral` y la sección en `layouts/app.blade.php` es `@yield('menu_lateral')`).
   - Usa `@section('content')` y `@section('title')` en lugar de `@section('contenido')` y `@section('titulo')`.
   - Usa `$user->username`, `$user->role`, `$permissionRequire` y `./photo/{{$cedula}}.webp` en lugar de `$usuario` y `$permisoRequerido`.
4. **Menú lateral colapsado hardcodeado en JS (`resources/js/menuLateral.js:1-41`):**
   - `menusData` está hardcodeado en JS. Si solo se ocultan enlaces en `menu_lateral.blade.php`, la burbuja del menú colapsado (`#sidebar-bubble`) seguiría mostrando rutas prohibidas. Debe leer los `<a>` visibles del DOM (`.accordion-content a`).
5. **Validación por rol hardcodeada en Vacaciones (`app/Controller/RegistroVacacionesController.php:41-52`, `registro_vacaciones.blade.php:353`, `registro_vacaciones.js:304`):**
   - Actualmente usa `$esAdmin` (`data-es-admin`) para mostrar/ocultar acciones de editar/aprobar/negar/suspender vacaciones. Debe migrarse a validación por permiso (`vacaciones.editar`) para que Jefatura y Especialista (y cualquier rol con ese permiso) puedan operar.

---

# FASE 1: AUDITORÍA Y ACTUALIZACIÓN DE BASE DE DATOS (`permisos`)

## 1.1 Estado actual de la tabla `permisos` (63 registros existentes)

La tabla `public.permisos` (`permisos_id`, `permiso`, `descripcion`) actualmente usa la nomenclatura `modulo.ver`, `modulo.crear`, `modulo.editar` (sin `.eliminar` en ningún módulo y sin registros para varios módulos activos):

| Rango ID | Módulo actual en BD | Permisos existentes | Estado respecto al sistema real |
|---:|---|---|---|
| 1–3 | `beneficios` | `.ver`, `.crear`, `.editar` | Activo. Falta `beneficios.eliminar` |
| 4–6 | `vacaciones` | `.ver`, `.crear`, `.editar` | Activo. Falta `vacaciones.eliminar` |
| 7–9 | `estatus` | `.ver`, `.crear`, `.editar` | Catálogo parcial (cubierto por `tablasMaestras.*`) |
| 10–12 | `cargos` | `.ver`, `.crear`, `.editar` | Catálogo parcial (cubierto por `tablasMaestras.*`) |
| 13–15 | `dependencias` | `.ver`, `.crear`, `.editar` | Catálogo parcial (cubierto por `tablasMaestras.*`) |
| 16–18 | `departamentos` | `.ver`, `.crear`, `.editar` | Catálogo parcial (cubierto por `tablasMaestras.*`) |
| 19–21 | `usuarios` | `.ver`, `.crear`, `.editar` | Activo. Falta `usuarios.eliminar` |
| 22–24 | `reposos` | `.ver`, `.crear`, `.editar` | Legado (unificado en UI/API en `ausencias.*`) |
| 25–27 | `permisosLaborales` | `.ver`, `.crear`, `.editar` | Legado (unificado en UI/API en `ausencias.*`) |
| 28–30 | `registroEmpleado` | `.ver`, `.crear`, `.editar` | Activo. Falta `registroEmpleado.eliminar` |
| 31–33 | `registroFamiliar` | `.ver`, `.crear`, `.editar` | Activo. Falta `registroFamiliar.eliminar` |
| 34–36 | `postulantes` | `.ver`, `.crear`, `.editar` | Sin rutas actuales (conservar sin borrar) |
| 37–39 | `discapacidad` | `.ver`, `.crear`, `.editar` | Catálogo parcial (conservar sin borrar) |
| 40–42 | `discapacidadPersonal` | `.ver`, `.crear`, `.editar` | Submódulo de empleados/familiares (conservar) |
| 43–45 | `egresos` | `.ver`, `.crear`, `.editar` | Sin rutas actuales (conservar) |
| 46–48 | `ingresos` | `.ver`, `.crear`, `.editar` | Sin rutas actuales (conservar) |
| 49–51 | `movilizacion` | `.ver`, `.crear`, `.editar` | Sin rutas actuales (conservar) |
| 52–54 | `solicitudesVacaciones` | `.ver`, `.crear`, `.editar` | Legado (unificado en `vacaciones.*`) |
| 55–57 | `solicitudesReposos` | `.ver`, `.crear`, `.editar` | Legado (unificado en `ausencias.*`) |
| 58–60 | `solicitudesPermisosLaborales` | `.ver`, `.crear`, `.editar` | Legado (unificado en `ausencias.*`) |
| 61 | `auditoria` | `auditoria.ver` | Activo (solo lectura, completo) |
| 62 | `respaldoBaseDatos` | `respaldoBaseDatos.ver` | Activo. Falta `respaldoBaseDatos.crear` |
| 63 | `restauracionBaseDatos` | `restauracionBaseDatos.ver` | Activo. Falta `restauracionBaseDatos.editar` |

> **Nota sobre nomenclatura:** Se **respetan y conservan** los 63 registros existentes con `.ver`, `.crear`, `.editar` (sin romper IDs existentes ni foreign keys) y se agregan los permisos faltantes (`.eliminar` y módulos nuevos) siguiendo exactamente el mismo patrón `modulo.ver`, `modulo.crear`, `modulo.editar`, `modulo.eliminar`.

---

## Tarea 1.1 — Insertar permisos faltantes en `public.permisos` (PostgreSQL)

Ejecutar el siguiente bloque SQL idempotente en PostgreSQL (no borra ni altera ninguno de los 63 permisos existentes; solo inserta los 29 permisos faltantes si no existen):

```sql
INSERT INTO public.permisos (permiso, descripcion)
SELECT v.permiso, v.descripcion
FROM (VALUES
    -- Faltantes .eliminar de módulos existentes
    ('registroEmpleado.eliminar', 'Permiso para desactivar/eliminar en el módulo de empleados'),
    ('registroFamiliar.eliminar', 'Permiso para eliminar en el módulo de familiares'),
    ('beneficios.eliminar',       'Permiso para cancelar/eliminar en el módulo de beneficios'),
    ('vacaciones.eliminar',       'Permiso para cancelar/eliminar en el módulo de vacaciones'),
    ('usuarios.eliminar',         'Permiso para desactivar/eliminar en el módulo de usuarios'),

    -- Módulo Ausencias (Permisos y Reposos unificados en /ausencia y /ausencia/detalles)
    ('ausencias.ver',             'Permiso para ver en el módulo de ausencias (permisos y reposos)'),
    ('ausencias.crear',           'Permiso para crear en el módulo de ausencias (permisos y reposos)'),
    ('ausencias.editar',          'Permiso para editar/extender en el módulo de ausencias (permisos y reposos)'),
    ('ausencias.eliminar',        'Permiso para eliminar en el módulo de ausencias (permisos y reposos)'),

    -- Módulo Asistencia (Gestión general en /asistencia)
    ('asistencia.ver',            'Permiso para ver en el módulo de gestión de asistencia'),
    ('asistencia.crear',          'Permiso para registrar entradas en el módulo de gestión de asistencia'),
    ('asistencia.editar',         'Permiso para registrar salidas y finalizar jornadas en asistencia'),
    ('asistencia.eliminar',       'Permiso para eliminar registros en el módulo de asistencia'),

    -- Módulo Marcar Asistencia Personal (/asistencia/empleado)
    ('asistenciaEmpleado.ver',    'Permiso para ver la pantalla de marcaje personal de asistencia'),
    ('asistenciaEmpleado.crear',  'Permiso para marcar entrada/salida personal de asistencia'),

    -- Módulo Tablas Maestras (/tablasmaestras y /api/catalogos/*)
    ('tablasMaestras.ver',        'Permiso para ver los catálogos en tablas maestras'),
    ('tablasMaestras.crear',      'Permiso para crear registros en tablas maestras'),
    ('tablasMaestras.editar',     'Permiso para editar y activar registros en tablas maestras'),
    ('tablasMaestras.eliminar',   'Permiso para desactivar o eliminar registros en tablas maestras'),

    -- Módulo Roles y Permisos (/roles-permisos y /api/roles/*)
    ('roles.ver',                 'Permiso para ver roles y su matriz de permisos'),
    ('roles.crear',               'Permiso para crear nuevos roles'),
    ('roles.editar',              'Permiso para editar roles y asignar permisos'),
    ('roles.eliminar',            'Permiso para eliminar roles'),

    -- Módulo Archivos y Carga Documental (/archivos, /archivos/cargar, /api/archivos/*, /api/documentos*)
    ('archivos.ver',              'Permiso para explorar y descargar documentos en archivos'),
    ('archivos.crear',            'Permiso para cargar nuevos documentos en archivos'),
    ('archivos.editar',           'Permiso para reemplazar documentos existentes en archivos'),
    ('archivos.eliminar',         'Permiso para eliminar documentos en archivos'),

    -- Módulo Ficha Técnica (/ficha-tecnica y /api/ficha-tecnica/*)
    ('fichaTecnica.ver',          'Permiso para consultar y descargar fichas técnicas'),

    -- Acciones de Base de Datos (separa Respaldo vs Restauración para Jefatura)
    ('respaldoBaseDatos.crear',      'Permiso para generar y descargar respaldos de la base de datos'),
    ('restauracionBaseDatos.editar', 'Permiso para cargar y restaurar respaldos de la base de datos')
) AS v(permiso, descripcion)
WHERE NOT EXISTS (
    SELECT 1 FROM public.permisos p WHERE p.permiso = v.permiso
);
```

---

# FASE 2: CORRECCIÓN DEL CORE DE PERMISOS Y PROTECCIÓN DE RUTAS

## Tarea 2.1 — Corregir `app/Services/ContextoSesion.php`

**Archivo:** `app/Services/ContextoSesion.php`  
**Cambio puntual:**
1. Agregar `esAdministrador(): bool` que compare de forma segura (insensible a mayúsculas y espacios):
   ```php
   public static function esAdministrador(): bool
   {
       return strtolower(trim((string) (self::role() ?? ''))) === 'administrador';
   }
   ```
2. Agregar `nombresPermisos(): array` que normalice `self::permisos()` extrayendo el código de permiso tanto si viene como `['permiso_id' => 1, 'nombre_permiso' => 'beneficios.ver']` como si viene como `string`:
   ```php
   /**
    * @return list<string>
    */
   public static function nombresPermisos(): array
   {
       $crudos = self::permisos();
       $nombres = [];

       foreach ($crudos as $item) {
           if (is_string($item) && $item !== '') {
               $nombres[] = $item;
           } elseif (is_array($item) && !empty($item['nombre_permiso']) && is_string($item['nombre_permiso'])) {
               $nombres[] = $item['nombre_permiso'];
           } elseif (is_object($item) && !empty($item->nombre_permiso) && is_string($item->nombre_permiso)) {
               $nombres[] = $item->nombre_permiso;
           }
       }

       return array_values(array_unique($nombres));
   }
   ```
3. Corregir `tienePermiso(string $permiso): bool` (líneas 118–121) para aplicar el bypass de Administrador y comparar contra `self::nombresPermisos()`:
   ```php
   public static function tienePermiso(string $permiso): bool
   {
       if (self::esAdministrador()) {
           return true;
       }

       return in_array($permiso, self::nombresPermisos(), true);
   }
   ```
4. Agregar `tieneAlgunPermiso(array $permisos): bool`:
   ```php
   /**
    * @param list<string> $permisos
    */
   public static function tieneAlgunPermiso(array $permisos): bool
   {
       if (self::esAdministrador()) {
           return true;
       }

       $actuales = self::nombresPermisos();
       foreach ($permisos as $permiso) {
           if (in_array($permiso, $actuales, true)) {
               return true;
           }
       }

       return false;
   }
   ```

---

## Tarea 2.2 — Ajustar `app/Middleware/PermisosMidleware.php`

**Archivo:** `app/Middleware/PermisosMidleware.php`  
**Cambios puntuales (reutilizando la clase existente sin renombrarla):**
1. Eliminar `use App\Model\VwEmpleadoModel;` (línea 8, clase inexistente).
2. Permitir recibir `string|array $permisosRequeridos` en el constructor y agregar el método estático `alguno(array $permisos): self` junto al existente `permiso(string $permiso): self`:
   ```php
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
   ```
3. En `before(): void` (líneas 25–38), delegar a `ContextoSesion::tieneAlgunPermiso($this->permisosRequeridos)` (que ya incluye el bypass de `Administrador`):
   ```php
   public function before(): void
   {
       if (ContextoSesion::tieneAlgunPermiso($this->permisosRequeridos)) {
           return;
       }

       $this->restriccionAcceso();
   }
   ```
4. En `restriccionAcceso(): void` (líneas 40–64):
   - Detectar peticiones API/JSON igual que `SesionMiddleware`:
     ```php
     $request = Flight::request();
     $esPeticionJson = $request->ajax
         || str_starts_with($request->url, '/api/')
         || str_contains(strtolower($request->accept), 'application/json');

     $etiquetaPermiso = implode(' o ', $this->permisosRequeridos);

     if ($esPeticionJson) {
         Flight::json([
             'ok'      => false,
             'error'   => 'Acceso denegado',
             'message' => 'No tienes permisos para realizar esta acción (' . $etiquetaPermiso . ')',
         ], 403);
         exit;
     }
     ```
   - Para peticiones web HTML, construir el objeto `$usuario` con el mismo formato que `BaseController::usuarioActual()` (`username`, `role`) y renderizar `layouts.permiso_acceso`:
     ```php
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
         'usuario'          => (object) $datos,
         'es_administrador' => ContextoSesion::esAdministrador(),
         'permisos_usuario' => ContextoSesion::nombresPermisos(),
     ]);
     Flight::response()->send();
     exit;
     ```

---

## Tarea 2.3 — Corregir `resources/views/layouts/permiso_acceso.blade.php`

**Archivo:** `resources/views/layouts/permiso_acceso.blade.php`  
**Cambios puntuales:**
- Línea 3: cambiar `@section('title', 'Permissionaccess')` → `@section('titulo', 'Acceso Restringido')`.
- Líneas 7–9: cambiar `@section('siderbar')` / `@include('layouts.siderbar')` → `@section('menu_lateral')` / `@include('layouts.menu_lateral')`.
- Línea 15: cambiar `@section('content')` → `@section('contenido')`.
- Línea 49: cambiar `src="./photo/{{$cedula}}.webp"` → `src="/assets/icons/usuarioPrueba.webp"`.
- Línea 50: cambiar `{{ $user->username ?? 'Roberto Medina' }}` → `{{ $usuario->username ?? 'Usuario' }}`.
- Línea 58: cambiar `{{ $user->role }}` → `{{ $usuario->role ?? 'Sin rol' }}`.
- Línea 67: cambiar `{{ $permissionRequire ?? 'sin asignar' }}` → `{{ $permisoRequerido ?? 'sin asignar' }}`.
- Línea 79: mantener botón `Regresar` y agregar opcionalmente enlace `<a href="/inicio">Ir al Inicio</a>`.

---

## Tarea 2.4 — Exponer permisos del usuario autenticado desde `BaseController` hacia Blade y JS

**Archivo 1:** `app/Controller/BaseController.php`  
- En `renderVista(string $vista, array $datos = [])` (líneas 58–65), agregar `es_administrador` y `permisos_usuario` a los datos base inyectados en todas las vistas:
  ```php
  protected function renderVista(string $vista, array $datos = []): void
  {
      $this->app->render($vista, array_merge([
          'env' => $this->config->env(),
          'debug' => $this->config->isDebug(),
          'usuario' => $this->usuarioActual(),
          'es_administrador' => ContextoSesion::esAdministrador(),
          'permisos_usuario' => ContextoSesion::nombresPermisos(),
      ], $datos));
  }
  ```

**Archivo 2:** `resources/views/layouts/app.blade.php`  
- En la etiqueta `<body class="">` (línea 25), inyectar los dos atributos `data-*`:
  ```html
  <body class="" data-es-admin="{{ !empty($es_administrador) ? '1' : '0' }}" data-permisos='@json($permisos_usuario ?? [])'>
  ```

**Archivo 3 (nuevo utilitario mínimo):** `resources/js/utils/permisos.js`  
- Crear este archivo de ~25 líneas para que cualquier script `.js` y `templates/tabla_*.js` valide permisos sin consultar roles:
  ```js
  let cachePermisos = null;
  let cacheEsAdmin = null;

  function inicializarPermisos() {
    if (cachePermisos !== null) return;
    const body = document.body;
    cacheEsAdmin = body?.dataset?.esAdmin === '1';
    try {
      const lista = JSON.parse(body?.dataset?.permisos || '[]');
      cachePermisos = new Set(Array.isArray(lista) ? lista : []);
    } catch {
      cachePermisos = new Set();
    }
  }

  export function tienePermiso(permiso) {
    inicializarPermisos();
    if (cacheEsAdmin) return true;
    return cachePermisos.has(permiso);
  }

  export function tieneAlgunPermiso(permisos = []) {
    inicializarPermisos();
    if (cacheEsAdmin) return true;
    return permisos.some((p) => cachePermisos.has(p));
  }
  ```

---

## Tarea 2.5 — Proteger ruta por ruta en `app/router/api.php`

**Archivo:** `app/router/api.php`  
Importar `use App\Middleware\PermisosMidleware;` al inicio del archivo.  
Todas las rutas dentro de `$router->group('/api', ..., [SesionMiddleware::class])` ya ejecutan `SesionMiddleware` primero. Aplicar `->addMiddleware(...)` exactamente según la siguiente tabla:

### A. Endpoints públicos o meramente informativos/auxiliares (NO llevan `PermisosMidleware`)

| Método | Ruta en `api.php` | Motivo |
|---|---|---|
| `POST` | `/api/autenticacion` | Login público (sin middleware) |
| `GET` | `/api/inicio/datos` | Dashboard general de inicio para cualquier usuario autenticado |
| `GET` | `/api/discapacidad/catalogos` | Catálogo auxiliar del modal de discapacidad (usado en Empleados y Familiares) |
| `GET` | `/api/ubicacion/municipios/@estadoId:[0-9]+` | Select dependiente de ubicación (auxiliar) |
| `GET` | `/api/ubicacion/parroquias/@municipioId:[0-9]+` | Select dependiente de ubicación (auxiliar) |
| `GET` | `/api/select/empleados` | Buscador TomSelect compartido en múltiples módulos (auxiliar) |
| `GET` | `/api/select/personas` | Buscador TomSelect compartido (auxiliar) |
| `GET` | `/api/vacaciones/feriados` | Calendario de días feriados (auxiliar) |

### B. Endpoints con `PermisosMidleware` obligatorio

| Módulo | Método | Ruta en `api.php` | Middleware exacto a encadenar |
|---|---|---|---|
| **Trabajadores** | `POST` | `/empleados/datatable` | `->addMiddleware(PermisosMidleware::permiso('registroEmpleado.ver'))` |
| **Trabajadores** | `GET` | `/empleados/datatable` | `->addMiddleware(PermisosMidleware::permiso('registroEmpleado.ver'))` |
| **Trabajadores** | `GET` | `/empleados/familiares/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::alguno(['registroEmpleado.ver', 'registroFamiliar.ver']))` |
| **Trabajadores** | `GET` | `/empleados/familiares-persona/@personaId:[0-9]+` | `->addMiddleware(PermisosMidleware::alguno(['registroEmpleado.ver', 'registroFamiliar.ver']))` |
| **Trabajadores** | `GET` | `/empleados/documentos/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::alguno(['registroEmpleado.ver', 'archivos.ver']))` |
| **Trabajadores** | `GET` | `/empleados/recaudos/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::alguno(['registroEmpleado.ver', 'registroEmpleado.editar']))` |
| **Trabajadores** | `POST` | `/empleados/activar/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('registroEmpleado.editar'))` |
| **Trabajadores** | `POST` | `/empleados/activar` | `->addMiddleware(PermisosMidleware::permiso('registroEmpleado.editar'))` |
| **Trabajadores** | `POST` | `/empleados/discapacidad/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('registroEmpleado.editar'))` |
| **Trabajadores** | `GET` | `/empleados/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::alguno(['registroEmpleado.ver', 'registroFamiliar.ver', 'registroFamiliar.crear', 'registroFamiliar.editar']))` |
| **Trabajadores** | `POST` | `/empleados` | `->addMiddleware(PermisosMidleware::permiso('registroEmpleado.crear'))` |
| **Trabajadores** | `PUT` | `/empleados/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('registroEmpleado.editar'))` |
| **Trabajadores** | `POST` | `/empleados/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('registroEmpleado.editar'))` |
| **Trabajadores** | `DELETE` | `/empleados/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('registroEmpleado.eliminar'))` |
| **Familiares** | `POST` | `/familiares/datatable` | `->addMiddleware(PermisosMidleware::permiso('registroFamiliar.ver'))` |
| **Familiares** | `GET` | `/familiares/datatable` | `->addMiddleware(PermisosMidleware::permiso('registroFamiliar.ver'))` |
| **Familiares** | `GET` | `/familiares/recaudos/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::alguno(['registroFamiliar.ver', 'registroFamiliar.editar']))` |
| **Familiares** | `POST` | `/familiares/discapacidad/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('registroFamiliar.editar'))` |
| **Familiares** | `GET` | `/familiares/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('registroFamiliar.ver'))` |
| **Familiares** | `POST` | `/familiares` | `->addMiddleware(PermisosMidleware::permiso('registroFamiliar.crear'))` |
| **Familiares** | `PUT` | `/familiares/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('registroFamiliar.editar'))` |
| **Familiares** | `POST` | `/familiares/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('registroFamiliar.editar'))` |
| **Familiares** | `DELETE` | `/familiares/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('registroFamiliar.eliminar'))` |
| **Ausencias** | `GET` | `/ausencias` | `->addMiddleware(PermisosMidleware::permiso('ausencias.ver'))` |
| **Ausencias** | `GET` | `/ausencias/detalles` | `->addMiddleware(PermisosMidleware::permiso('ausencias.ver'))` |
| **Ausencias** | `GET` | `/ausencias/historial-empleado/@empleadoId:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('ausencias.ver'))` |
| **Ausencias** | `GET` | `/ausencias/verificar-cruce-vacaciones` | `->addMiddleware(PermisosMidleware::alguno(['ausencias.crear', 'ausencias.editar']))` |
| **Ausencias** | `GET` | `/ausencias/familiares-empleado/@empleadoId:[0-9]+` | `->addMiddleware(PermisosMidleware::alguno(['ausencias.ver', 'ausencias.crear', 'ausencias.editar']))` |
| **Ausencias** | `GET` | `/ausencias/estado-permisos/@empleadoId:[0-9]+` | `->addMiddleware(PermisosMidleware::alguno(['ausencias.ver', 'ausencias.crear', 'ausencias.editar']))` |
| **Ausencias** | `POST` | `/ausencias/extender/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('ausencias.editar'))` |
| **Ausencias** | `POST` | `/ausencias/expediente-medico/@empleadoId:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('ausencias.editar'))` |
| **Ausencias** | `POST` | `/ausencias/historial-documento/@historialId:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('ausencias.editar'))` |
| **Ausencias** | `GET` | `/ausencias/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('ausencias.ver'))` |
| **Ausencias** | `POST` | `/ausencias` | `->addMiddleware(PermisosMidleware::permiso('ausencias.crear'))` |
| **Ausencias** | `PUT` | `/ausencias/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('ausencias.editar'))` |
| **Ausencias** | `POST` | `/ausencias/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('ausencias.editar'))` |
| **Vacaciones** | `GET` | `/vacaciones` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'))` |
| **Vacaciones** | `GET` | `/vacaciones/detalles` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'))` |
| **Vacaciones** | `GET` | `/vacaciones/historial-empleado/@empleadoId:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'))` |
| **Vacaciones** | `GET` | `/vacaciones/colectivas/info` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'))` |
| **Vacaciones** | `POST` | `/vacaciones/colectivas/generar` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.crear'))` |
| **Vacaciones** | `GET` | `/vacaciones/semana-santa/info` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'))` |
| **Vacaciones** | `POST` | `/vacaciones/semana-santa/generar` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.crear'))` |
| **Vacaciones** | `GET` | `/vacaciones/colectivas/precarga` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'))` |
| **Vacaciones** | `POST` | `/vacaciones/colectivas/precarga/agregar` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.crear'))` |
| **Vacaciones** | `POST` | `/vacaciones/colectivas/precarga/actualizar` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.editar'))` |
| **Vacaciones** | `POST` | `/vacaciones/colectivas/precarga/aprobar` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.editar'))` |
| **Vacaciones** | `POST` | `/vacaciones/colectivas/precarga/cancelar` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.eliminar'))` |
| **Vacaciones** | `GET` | `/vacaciones/saldo/@empleadoId:[0-9]+` | `->addMiddleware(PermisosMidleware::alguno(['vacaciones.ver', 'vacaciones.crear', 'vacaciones.editar']))` |
| **Vacaciones** | `GET` | `/vacaciones/suspendibles` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.editar'))` |
| **Vacaciones** | `POST` | `/vacaciones/estatus/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.editar'))` |
| **Vacaciones** | `GET` | `/vacaciones/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'))` |
| **Vacaciones** | `POST` | `/vacaciones` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.crear'))` |
| **Vacaciones** | `PUT` | `/vacaciones/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.editar'))` |
| **Asistencia** | `GET` | `/asistencia` | `->addMiddleware(PermisosMidleware::permiso('asistencia.ver'))` |
| **Asistencia** | `GET` | `/asistencia/mi-estado` | `->addMiddleware(PermisosMidleware::permiso('asistenciaEmpleado.ver'))` |
| **Asistencia** | `POST` | `/asistencia/marcar` | `->addMiddleware(PermisosMidleware::permiso('asistenciaEmpleado.crear'))` |
| **Asistencia** | `GET` | `/asistencia/empleado/@empleadoId:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('asistencia.ver'))` |
| **Asistencia** | `POST` | `/asistencia/entrada` | `->addMiddleware(PermisosMidleware::permiso('asistencia.crear'))` |
| **Asistencia** | `POST` | `/asistencia/salida` | `->addMiddleware(PermisosMidleware::permiso('asistencia.editar'))` |
| **Asistencia** | `POST` | `/asistencia/finalizar/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('asistencia.editar'))` |
| **Beneficios** | `GET` | `/beneficios` | `->addMiddleware(PermisosMidleware::permiso('beneficios.ver'))` |
| **Beneficios** | `GET` | `/beneficios/detalles` | `->addMiddleware(PermisosMidleware::permiso('beneficios.ver'))` |
| **Beneficios** | `POST` | `/beneficios/datatable` | `->addMiddleware(PermisosMidleware::permiso('beneficios.ver'))` |
| **Beneficios** | `GET` | `/beneficios/elegibilidad/@empleadoId:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('beneficios.ver'))` |
| **Beneficios** | `GET` | `/beneficios/estado-documental` | `->addMiddleware(PermisosMidleware::alguno(['beneficios.ver', 'beneficios.crear', 'beneficios.editar']))` |
| **Beneficios** | `GET` | `/beneficios/precarga` | `->addMiddleware(PermisosMidleware::permiso('beneficios.ver'))` |
| **Beneficios** | `POST` | `/beneficios/precarga/agregar` | `->addMiddleware(PermisosMidleware::permiso('beneficios.crear'))` |
| **Beneficios** | `POST` | `/beneficios/precarga/actualizar` | `->addMiddleware(PermisosMidleware::permiso('beneficios.editar'))` |
| **Beneficios** | `POST` | `/beneficios/precarga/aprobar` | `->addMiddleware(PermisosMidleware::permiso('beneficios.editar'))` |
| **Beneficios** | `POST` | `/beneficios/precarga/cancelar` | `->addMiddleware(PermisosMidleware::permiso('beneficios.eliminar'))` |
| **Beneficios** | `POST` | `/beneficios` | `->addMiddleware(PermisosMidleware::permiso('beneficios.crear'))` |
| **Beneficios** | `POST` | `/beneficios/carga-masiva` | `->addMiddleware(PermisosMidleware::permiso('beneficios.crear'))` |
| **Beneficios** | `POST` | `/beneficios/aprobar/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('beneficios.editar'))` |
| **Beneficios** | `PUT` | `/beneficios/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('beneficios.editar'))` |
| **Beneficios** | `POST` | `/beneficios/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('beneficios.editar'))` |
| **Usuarios** | `GET` | `/usuarios` | `->addMiddleware(PermisosMidleware::permiso('usuarios.ver'))` |
| **Usuarios** | `POST` | `/usuarios` | `->addMiddleware(PermisosMidleware::permiso('usuarios.crear'))` |
| **Usuarios** | `POST` | `/usuarios/estatus/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::alguno(['usuarios.editar', 'usuarios.eliminar']))` |
| **Usuarios** | `GET` | `/usuarios/permisos/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('usuarios.ver'))` |
| **Usuarios** | `PUT` | `/usuarios/permisos/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('usuarios.editar'))` |
| **Usuarios** | `PUT` | `/usuarios/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('usuarios.editar'))` |
| **Roles** | `GET` | `/roles` | `->addMiddleware(PermisosMidleware::alguno(['roles.ver', 'usuarios.crear', 'usuarios.editar']))` |
| **Roles** | `POST` | `/roles` | `->addMiddleware(PermisosMidleware::permiso('roles.crear'))` |
| **Roles** | `PUT` | `/roles/permisos/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('roles.editar'))` |
| **Roles** | `PUT` | `/roles/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('roles.editar'))` |
| **Auditoría** | `POST` | `/auditoria/datatable` | `->addMiddleware(PermisosMidleware::permiso('auditoria.ver'))` |
| **Auditoría** | `GET` | `/auditoria/datatable` | `->addMiddleware(PermisosMidleware::permiso('auditoria.ver'))` |
| **Base de Datos** | `GET` | `/base-datos/historial` | `->addMiddleware(PermisosMidleware::alguno(['respaldoBaseDatos.ver', 'restauracionBaseDatos.ver']))` |
| **Base de Datos** | `POST` | `/base-datos/respaldo` | `->addMiddleware(PermisosMidleware::permiso('respaldoBaseDatos.crear'))` |
| **Base de Datos** | `POST` | `/base-datos/restaurar` | `->addMiddleware(PermisosMidleware::permiso('restauracionBaseDatos.editar'))` |
| **Ficha Técnica** | `POST` | `/ficha-tecnica/datatable` | `->addMiddleware(PermisosMidleware::permiso('fichaTecnica.ver'))` |
| **Ficha Técnica** | `GET` | `/ficha-tecnica/datatable` | `->addMiddleware(PermisosMidleware::permiso('fichaTecnica.ver'))` |
| **Ficha Técnica** | `GET` | `/ficha-tecnica/empleado/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('fichaTecnica.ver'))` |
| **Archivos** | `GET` | `/archivos/raices` | `->addMiddleware(PermisosMidleware::permiso('archivos.ver'))` |
| **Archivos** | `GET` | `/archivos/expediente/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::alguno(['archivos.ver', 'archivos.crear']))` |
| **Archivos** | `GET` | `/archivos/empleado/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('archivos.ver'))` |
| **Documentos** | `POST` | `/documentos` | `->addMiddleware(PermisosMidleware::alguno(['archivos.crear', 'registroEmpleado.editar', 'registroFamiliar.editar']))` |
| **Documentos** | `POST` | `/documentos/reemplazar/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::alguno(['archivos.editar', 'registroEmpleado.editar', 'registroFamiliar.editar']))` |
| **Tablas Maestras** | `GET` | `/catalogos/@tipo` | `->addMiddleware(PermisosMidleware::permiso('tablasMaestras.ver'))` |
| **Tablas Maestras** | `POST` | `/catalogos/@tipo` | `->addMiddleware(PermisosMidleware::permiso('tablasMaestras.crear'))` |
| **Tablas Maestras** | `POST` | `/catalogos/@tipo/activar/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('tablasMaestras.editar'))` |
| **Tablas Maestras** | `PUT` | `/catalogos/@tipo/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('tablasMaestras.editar'))` |
| **Tablas Maestras** | `DELETE` | `/catalogos/@tipo/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::permiso('tablasMaestras.eliminar'))` |

---

## Tarea 2.6 — Proteger ruta por ruta en `app/router/web.php`

**Archivo:** `app/router/web.php`  
Importar `use App\Middleware\PermisosMidleware;`.  
Mantener `SesionMiddleware::class` primero y encadenar `->addMiddleware(PermisosMidleware::...)` en cada vista:

| Ruta en `web.php` | Middleware exacto (después de `SesionMiddleware::class`) |
|---|---|
| `/`, `/autenticacion` | Pública (sin middleware) |
| `/inicio`, `/cerrar_sesion` | Solo `SesionMiddleware::class` |
| `/empleado/registrar` | `->addMiddleware(PermisosMidleware::permiso('registroEmpleado.crear'))` |
| `/empleado/registros` | `->addMiddleware(PermisosMidleware::permiso('registroEmpleado.ver'))` |
| `/empleado/editar/@id:[0-9]+` y `/empleado/editar` | `->addMiddleware(PermisosMidleware::permiso('registroEmpleado.editar'))` |
| `/empleado/registros/familiar` | `->addMiddleware(PermisosMidleware::permiso('registroFamiliar.ver'))` |
| `/empleado/registrar/familiar` | `->addMiddleware(PermisosMidleware::permiso('registroFamiliar.crear'))` |
| `/empleado/familiar/editar/@id:[0-9]+` y `/empleado/familiar/editar` | `->addMiddleware(PermisosMidleware::permiso('registroFamiliar.editar'))` |
| `/vacaciones` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'))` |
| `/vacaciones/detalles` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'))` |
| `/vacaciones/colectivas/precarga` | `->addMiddleware(PermisosMidleware::permiso('vacaciones.ver'))` |
| `/ausencia` | `->addMiddleware(PermisosMidleware::permiso('ausencias.ver'))` |
| `/ausencia/detalles` | `->addMiddleware(PermisosMidleware::permiso('ausencias.ver'))` |
| `/asistencia` | `->addMiddleware(PermisosMidleware::permiso('asistencia.ver'))` |
| `/asistencia/empleado` | `->addMiddleware(PermisosMidleware::permiso('asistenciaEmpleado.ver'))` |
| `/beneficios` | `->addMiddleware(PermisosMidleware::permiso('beneficios.ver'))` |
| `/beneficios/detalles` | `->addMiddleware(PermisosMidleware::permiso('beneficios.ver'))` |
| `/beneficios/precarga` | `->addMiddleware(PermisosMidleware::permiso('beneficios.ver'))` |
| `/tablasmaestras` | `->addMiddleware(PermisosMidleware::permiso('tablasMaestras.ver'))` |
| `/usuarios` | `->addMiddleware(PermisosMidleware::permiso('usuarios.ver'))` |
| `/roles-permisos` | `->addMiddleware(PermisosMidleware::permiso('roles.ver'))` |
| `/auditoria` | `->addMiddleware(PermisosMidleware::permiso('auditoria.ver'))` |
| `/base-datos` | `->addMiddleware(PermisosMidleware::alguno(['respaldoBaseDatos.ver', 'restauracionBaseDatos.ver']))` |
| `/archivos/cargar` | `->addMiddleware(PermisosMidleware::permiso('archivos.crear'))` |
| `/ficha-tecnica` | `->addMiddleware(PermisosMidleware::permiso('fichaTecnica.ver'))` |
| `/archivos` | `->addMiddleware(PermisosMidleware::permiso('archivos.ver'))` |
| `/documentos/@id:[0-9]+` | `->addMiddleware(PermisosMidleware::alguno(['archivos.ver', 'registroEmpleado.ver', 'registroFamiliar.ver', 'ausencias.ver', 'beneficios.ver']))` |

---

# FASE 3: CONTROL DE PERMISOS VISTA POR VISTA Y ACCIÓN POR ACCIÓN (BLADE Y JS)

> **Patrón uniforme en Blade:** usar `\App\Services\ContextoSesion::tienePermiso('...')` o `\App\Services\ContextoSesion::tieneAlgunPermiso([...])`.  
> **Patrón uniforme en JS:** importar `{ tienePermiso }` desde `/js/utils/permisos.js` (o `../utils/permisos.js` en `templates/`).

---

## Tarea 3.1 — Menú Lateral (`menu_lateral.blade.php` + `menuLateral.js`)

### 1. `resources/views/layouts/menu_lateral.blade.php`
Envolver cada grupo `.menu-item-container` con `tieneAlgunPermiso([...])` y cada enlace `<a>` interno con `tienePermiso('...')`:

| Bloque `data-menu` | Condición del contenedor padre | Enlaces internos y permiso exacto |
|---|---|---|
| `inicio` | Siempre visible | `/inicio` |
| `nomina` | `tieneAlgunPermiso(['registroEmpleado.crear', 'registroFamiliar.crear', 'registroEmpleado.ver', 'registroFamiliar.ver'])` | `/empleado/registrar` (`registroEmpleado.crear`)<br>`/empleado/registrar/familiar` (`registroFamiliar.crear`)<br>`/empleado/registros` (`registroEmpleado.ver`)<br>`/empleado/registros/familiar` (`registroFamiliar.ver`) |
| `tablasmaestras` | `tienePermiso('tablasMaestras.ver')` | `/tablasmaestras` (`tablasMaestras.ver`) |
| `beneficios` | `tienePermiso('beneficios.ver')` | `/beneficios`, `/beneficios/precarga`, `/beneficios/detalles` (`beneficios.ver`) |
| `vacaciones` | `tienePermiso('vacaciones.ver')` | `/vacaciones`, `/vacaciones/colectivas/precarga`, `/vacaciones/detalles` (`vacaciones.ver`) |
| `ausencias` | `tienePermiso('ausencias.ver')` | `/ausencia`, `/ausencia/detalles` (`ausencias.ver`) |
| `asistencias` | `tieneAlgunPermiso(['asistencia.ver', 'asistenciaEmpleado.ver'])` | `/asistencia` (`asistencia.ver`)<br>`/asistencia/empleado` (`asistenciaEmpleado.ver`) |
| `usuarios` | `tieneAlgunPermiso(['usuarios.ver', 'roles.ver'])` | `/usuarios` (`usuarios.ver`)<br>`/roles-permisos` (`roles.ver`) |
| `archivo` | `tieneAlgunPermiso(['fichaTecnica.ver', 'archivos.crear', 'archivos.ver'])` | `/ficha-tecnica` (`fichaTecnica.ver`)<br>`/archivos/cargar` (`archivos.crear`)<br>`/archivos` (`archivos.ver`) |
| `administrador` | `tieneAlgunPermiso(['respaldoBaseDatos.ver', 'restauracionBaseDatos.ver', 'auditoria.ver'])` | `/base-datos` (`tieneAlgunPermiso(['respaldoBaseDatos.ver', 'restauracionBaseDatos.ver'])`)<br>`/auditoria` (`auditoria.ver`) |

### 2. `resources/js/menuLateral.js`
- Eliminar la dependencia del objeto hardcodeado `menusData` (líneas 1–41) en `mostrarBurbujaMenu(btn, menuKey)`.
- Leer los enlaces directamente desde el DOM del contenedor (ya filtrados por Blade):
  ```js
  const container = btn.closest('.menu-item-container');
  const enlaces = Array.from(container?.querySelectorAll('.accordion-content a') || []);
  if (enlaces.length === 0 || !sidebarBubble || !sidebarBubbleList) {
    closeSidebarBubble();
    return;
  }
  sidebarBubbleList.innerHTML = enlaces
    .map((a) => `<li><a href="${a.getAttribute('href')}" class="block px-4 py-2.5 mx-1 rounded-xl transition-all text-zinc-300 hover:text-white hover:bg-zinc-800/50">${a.textContent.trim()}</a></li>`)
    .join('');
  ```

---

## Tarea 3.2 — Vista Inicio (`inicio.blade.php`)

- `resources/views/inicio.blade.php`:
  - Dropdown `#opciones-inicio-header` (L33–51):
    - Mostrar `<a href="/empleado/registrar/familiar">` ("Asignar Familiar") solo si `tienePermiso('registroFamiliar.crear')`.
    - Mostrar `<a href="/empleado/registrar">` ("Registrar Empleado") solo si `tienePermiso('registroEmpleado.crear')`.
    - Ocultar todo el dropdown `#opciones-inicio-header` si no tiene ninguno de los dos permisos.
  - Botón `#btn-ver-bitacora` (L211–213): mostrar solo si `tienePermiso('auditoria.ver')`.
  - Dropdown `#opciones-inicio-usuarios` / botón `#btn-ver-usuarios` (L243–256): mostrar solo si `tienePermiso('usuarios.ver')`.

---

## Tarea 3.3 — Módulo Empleados (`registrar_empleado`, `registros_empleados`, `editar_empleado`)

### 1. `resources/views/registrar_empleado.blade.php`
- La ruta `/empleado/registrar` ya exige `registroEmpleado.crear`. No requiere cambios internos adicionales.

### 2. `resources/views/registros_empleados.blade.php` + `resources/js/templates/tabla_empleados.js` + `resources/views/components/templates/modal_tabla_familiares.blade.php`
- **`registros_empleados.blade.php`:**
  - En `#opciones-empleados` (L84–102):
    - `Ver Carga Familiar` (`/empleado/registros/familiar`) → solo si `tienePermiso('registroFamiliar.ver')`.
    - `Registrar Empleado` (`/empleado/registrar`) → solo si `tienePermiso('registroEmpleado.crear')`.
    - Ocultar el dropdown completo si no tiene ninguno.
- **`components/templates/modal_tabla_familiares.blade.php`:**
  - Enlaces `[data-enlace-asignar-familiar]` (L11–18) y `[data-enlace-agregar-familiar]` (L33–40) → solo si `tienePermiso('registroFamiliar.crear')`.
- **`resources/js/templates/tabla_empleados.js`:**
  - Importar `{ tienePermiso }` de `../utils/permisos.js`.
  - En `renderDiscapacidad()` (L45–64):
    - Si tiene discapacidad: botón `Ver` solo si `tienePermiso('registroEmpleado.editar')` (o en modo solo lectura; si no tiene `registroEmpleado.editar`, ocultar el botón de guardar en `#modal-discapacidad-empleado` o mostrar badge informativo sin botón `Asignar`).
    - Si NO tiene discapacidad: botón `Asignar` solo si `tienePermiso('registroEmpleado.editar')` (si no, mostrar `—`).
  - En `renderAccionesDropdown()` (L89–158):
    - `Completar expediente` (L89–100) y `Editar` (L133–139) → incluir solo si `tienePermiso('registroEmpleado.editar')`.
    - `Familiares` (L116–124) → incluir solo si `tienePermiso('registroFamiliar.ver') || tienePermiso('registroEmpleado.ver')`.
    - `Teléfonos` (L101–108, L125–132) → siempre visible (pertenece a `registroEmpleado.ver`).
    - `Eliminar` (L140–149, cuando `fila.activo`) → incluir solo si `tienePermiso('registroEmpleado.eliminar')`.
    - `Activar` (L150–158, cuando `!fila.activo`) → incluir solo si `tienePermiso('registroEmpleado.editar')`.
  - En `renderFilaTablaFamiliaresModal()` (L206–215):
    - Botón/enlace `Editar` familiar → incluir solo si `tienePermiso('registroFamiliar.editar')`.

### 3. `resources/views/editar_empleado.blade.php`
- La ruta `/empleado/editar/@id` ya exige `registroEmpleado.editar`.
- En `#opciones-editar-empleado` (L59–82):
  - `Volver a Empleados` (`/empleado/registros`) → solo si `tienePermiso('registroEmpleado.ver')`.

---

## Tarea 3.4 — Módulo Familiares (`registrar_familiar`, `registros_familiares`, `editar_familiar`)

### 1. `resources/views/registrar_familiar.blade.php`
- La ruta `/empleado/registrar/familiar` ya exige `registroFamiliar.crear`.
- En `#opciones-registrar-familiar` (L29–40): mostrar `Volver al listado` solo si `tienePermiso('registroFamiliar.ver')`.

### 2. `resources/views/registros_familiares.blade.php` + `resources/js/templates/tabla_familiares.js`
- **`registros_familiares.blade.php`:**
  - En `#opciones-familiares` (L69–87):
    - `Directorio de Empleados` (`/empleado/registros`) → solo si `tienePermiso('registroEmpleado.ver')`.
    - `Registrar Familiar` (`/empleado/registrar/familiar`) → solo si `tienePermiso('registroFamiliar.crear')`.
    - Ocultar dropdown si no tiene ninguno.
- **`resources/js/templates/tabla_familiares.js`:**
  - Importar `{ tienePermiso }` de `../utils/permisos.js`.
  - En `renderDiscapacidad()` (L24–43):
    - Botón `Asignar` → solo si `tienePermiso('registroFamiliar.editar')` (si no, mostrar `—`).
    - Botón `Ver` → solo si `tienePermiso('registroFamiliar.editar')` (si no, mostrar badge `Registrada`).
  - En `renderAccionesDropdown()` (L55–78):
    - `Ver` (`accion: 'mostrar'`) → siempre visible (`registroFamiliar.ver`).
    - `Editar` (L63–69) → incluir solo si `tienePermiso('registroFamiliar.editar')`.
    - `Eliminar` (L70–78) → incluir solo si `tienePermiso('registroFamiliar.eliminar')`.

### 3. `resources/views/editar_familiar.blade.php`
- La ruta `/empleado/familiar/editar/@id` ya exige `registroFamiliar.editar`.
- En `#opciones-editar-familiar` (L37–48): mostrar `Volver a Familiares` solo si `tienePermiso('registroFamiliar.ver')`.

---

## Tarea 3.5 — Módulo Tablas Maestras (`tabla_maestra.blade.php` + `tabla_catalogo.js`)

- **`resources/views/tabla_maestra.blade.php`:**
  - Dropdown `#opciones-tabla-maestra` / botón `#btn-nuevo-catalogo` ("Nuevo Registro", L165–177) → renderizar solo si `tienePermiso('tablasMaestras.crear')`.
- **`resources/js/templates/tabla_catalogo.js`:**
  - Importar `{ tienePermiso }` de `../utils/permisos.js`.
  - En `construirColumnasCatalogo()` (L403–448):
    - `Editar` (`accion: 'editar'`) → incluir solo si `tienePermiso('tablasMaestras.editar')`.
    - `Activar` (`accion: 'activar'`) → incluir solo si `tienePermiso('tablasMaestras.editar')`.
    - `Eliminar` / `Desactivar` (`accion: 'eliminar'`) → incluir solo si `tienePermiso('tablasMaestras.eliminar')`.
    - Si el arreglo de acciones queda vacío, devolver `'<span class="text-xs text-zinc-400">—</span>'`.

---

## Tarea 3.6 — Módulo Beneficios (`registro_beneficios`, `precarga_beneficios`, `detalles_beneficios`)

### 1. `resources/views/registro_beneficios.blade.php` + `tabla_beneficios.js` + `registro_beneficios.js`
- **`registro_beneficios.blade.php`:**
  - Formulario `#formulario-beneficios` (bloque de registro/edición, L68–244): mostrar solo si `tieneAlgunPermiso(['beneficios.crear', 'beneficios.editar'])`. Si solo tiene `beneficios.editar` y no `beneficios.crear`, ocultar el bloque hasta que pulse "Editar" o deshabilitar el botón `Registrar Beneficio` en modo creación.
  - En `#menu-dropdown-opciones-beneficios` (L275–304):
    - `#btn-revisar-pendientes-beneficio` (`/beneficios/precarga`) → visible con `beneficios.ver`.
    - `#btn-carga-masiva-beneficio` ("Carga masiva", L287–295) → solo si `tienePermiso('beneficios.crear')`.
    - `#btn-abrir-consulta-elegibilidad` → visible con `beneficios.ver`.
- **`resources/js/templates/tabla_beneficios.js`:**
  - Importar `{ tienePermiso }` de `../utils/permisos.js`.
  - En `renderAccionesBeneficio()` (L15–41):
    - `Ver` (`accion: 'mostrar'`) → siempre visible (`beneficios.ver`).
    - `Editar` (`accion: 'editar'`) → incluir solo si `tienePermiso('beneficios.editar')`.
    - `Aprobar` (`accion: 'aprobar'`, si `estatus === 'Pendiente'`) → incluir solo si `tienePermiso('beneficios.editar')`.
- **`resources/js/registro_beneficios.js`:**
  - En `abrirModalBeneficio()` (L422–434): mostrar botón `Aprobar hoy` en `#modal-detalle-beneficio` solo si `registro.estatus === 'Pendiente' && tienePermiso('beneficios.editar')`.

### 2. `resources/views/precarga_beneficios.blade.php` + `tabla_precarga_beneficios.js`
- **`precarga_beneficios.blade.php`:**
  - `#btn-agregar-persona-precarga` ("Agregar persona", L77–85) → solo si `tienePermiso('beneficios.crear')`.
  - `#chk-maestro-precarga-beneficios` (L155–161) y `#btn-actualizar-precarga` ("Actualizar cambios", L174–180) → solo si `tienePermiso('beneficios.editar')`.
  - `#btn-aceptar-precarga` ("Aceptar", L182–188) → solo si `tienePermiso('beneficios.editar')`.
  - `#btn-cancelar-precarga` ("Cancelar", L190–196) → solo si `tienePermiso('beneficios.eliminar')`.
- **`resources/js/templates/tabla_precarga_beneficios.js`:**
  - Deshabilitar checkbox `.chk-fila-precarga` si `!tienePermiso('beneficios.editar')`.

### 3. `resources/views/detalles_beneficios.blade.php`
- Vista 100% de solo lectura; ya protegida por `beneficios.ver` en `web.php`.

---

## Tarea 3.7 — Módulo Vacaciones (`RegistroVacacionesController`, `registro_vacaciones`, `precarga_vacaciones`, `detalles_vacaciones`)

### 1. Eliminar validación por rol en `app/Controller/RegistroVacacionesController.php`
- Eliminar líneas 41–42 (`$rolActual` / `$esAdmin`) y línea 52 (`'es_administrador' => $esAdmin`), ya que `BaseController::renderVista` inyecta los permisos de forma centralizada y la UI debe validar por `vacaciones.editar` (Regla de Oro: permisos, no roles).

### 2. `resources/views/registro_vacaciones.blade.php` + `registro_vacaciones.js` + `tabla_vacaciones.js`
- **`registro_vacaciones.blade.php`:**
  - Formulario `#formulario-vacaciones` (L215–220): renderizar el formulario de nueva solicitud solo si `tienePermiso('vacaciones.crear')`.
  - En `#menu-dropdown-colectivas` (L252–300):
    - `#btn-revisar-precarga-colectivas` y `#opcion-detalles-vacaciones` → visibles con `vacaciones.ver`.
    - `#opcion-vacaciones-colectivas` ("Colectivas", L265–273) → solo si `tienePermiso('vacaciones.crear')`.
    - `#opcion-vacaciones-semana-santa` ("Semana Santa", L274–282) → solo si `tienePermiso('vacaciones.crear')`.
    - `#opcion-suspender-vacaciones` ("Suspender", L292–300) → solo si `tienePermiso('vacaciones.editar')`.
  - En `#tabla-vacaciones` (L353): eliminar el atributo `data-es-admin`.
- **`resources/js/registro_vacaciones.js`:**
  - Importar `{ tienePermiso }` de `./utils/permisos.js`.
  - Reemplazar `const esAdmin = nodoTabla?.dataset?.esAdmin === '1';` (L304) por `const puedeEditarVacaciones = tienePermiso('vacaciones.editar');` y usarlo en `verDetalleSolicitud` (L911) y al construir columnas de `tabla_vacaciones.js`.
- **`resources/js/templates/tabla_vacaciones.js`:**
  - Renombrar/interpretar el flag recibido (o importar `tienePermiso('vacaciones.editar')` directamente):
    - `Ver` (`accion: 'mostrar'`) → siempre visible (`vacaciones.ver`).
    - `Editar`, `Aprobar (Recursos Humanos)`, `Aprobar (Gerencia)`, `Negar (Recursos Humanos)`, `Negar (Gerencia)`, `Suspender` → incluir solo si `tienePermiso('vacaciones.editar')`.

### 3. `resources/views/precarga_vacaciones.blade.php` + `tabla_precarga_vacaciones.js`
- **`precarga_vacaciones.blade.php`:**
  - `#btn-agregar-empleado-precarga-vac` ("Agregar empleado", L68–76) → solo si `tienePermiso('vacaciones.crear')`.
  - `#chk-maestro-precarga-vacaciones` (L84–90), `#btn-actualizar-precarga-vac` (L103–109) y `#btn-aceptar-precarga-vac` (L111–117) → solo si `tienePermiso('vacaciones.editar')`.
  - `#btn-cancelar-precarga-vac` ("Cancelar", L119–125) → solo si `tienePermiso('vacaciones.eliminar')`.
- **`resources/js/templates/tabla_precarga_vacaciones.js`:**
  - Deshabilitar checkbox `.chk-fila-precarga-vac` si `!tienePermiso('vacaciones.editar')`.

### 4. `resources/views/detalles_vacaciones.blade.php`
- Vista 100% de solo lectura; ya protegida por `vacaciones.ver` en `web.php`.

---

## Tarea 3.8 — Módulo Ausencias / Permisos y Reposos (`registro_ausencia`, `detalles_ausencias`)

### 1. `resources/views/registro_ausencia.blade.php` + `tabla_ausencias.js` + `registro_ausencia.js` + `renderHistorialAusencia.js`
- **`registro_ausencia.blade.php`:**
  - Formulario `#formulario-ausencia` (bloque de creación, L333–338): renderizar solo si `tienePermiso('ausencias.crear')`.
- **`resources/js/templates/tabla_ausencias.js`:**
  - Importar `{ tienePermiso }` de `../utils/permisos.js`.
  - En `renderAccionesAusencia()` (L11–41):
    - `Ver` (`accion: 'mostrar'`) y `Historial` (`accion: 'historial'`) → siempre visibles (`ausencias.ver`).
    - `Editar` (`accion: 'editar'`, L24) → incluir solo si `tienePermiso('ausencias.editar')`.
- **`resources/js/registro_ausencia.js`:**
  - Importar `{ tienePermiso }` de `./utils/permisos.js`.
  - En `renderDetalleAusencia()` (L139–146): mostrar `#btn-toggle-extender-reposo` y formulario de extensión solo si `puedeExtender && tienePermiso('ausencias.editar')`.
  - En `renderDetalleAusencia()` (L118–121): mostrar enlace `Ver en Expediente` (`/archivos`) solo si `tienePermiso('archivos.ver')`.
  - En `abrirHistorialEmpleadoAusencias()` (L986–993):
    - Renderizar `button[data-editar-ausencia-id]` solo si `tienePermiso('ausencias.editar')`.
    - Pasar `permitirAdjuntar: tienePermiso('ausencias.editar')` a `renderHistorialAusencia(...)` (esto oculta automáticamente `[data-btn-adjuntar-historial]` y `[data-btn-hist-subir-1408]`).

### 2. `resources/views/detalles_ausencias.blade.php`
- Vista 100% de solo lectura; ya protegida por `ausencias.ver` en `web.php`.

---

## Tarea 3.9 — Módulo Asistencias (`registro_asistencia`, `asistencia_empleado`)

### 1. `resources/views/registro_asistencia.blade.php` + `tabla_asistencia.js`
- **`registro_asistencia.blade.php`:**
  - Formulario `#formulario-asistencia`: mostrar solo si `tieneAlgunPermiso(['asistencia.crear', 'asistencia.editar'])`.
  - `#btn-marcar-entrada` (L195–201) → solo si `tienePermiso('asistencia.crear')`.
  - `#btn-marcar-salida` (L203–209) → solo si `tienePermiso('asistencia.editar')`.
- **`resources/js/templates/tabla_asistencia.js`:**
  - Importar `{ tienePermiso }` de `../utils/permisos.js`.
  - En `renderAccionesAsistencia()` (L11–42):
    - `Ver` (`accion: 'mostrar'`) → siempre visible (`asistencia.ver`).
    - `Finalizar` (`accion: 'finalizar'`, L26) → incluir solo si `!hora_salida && tienePermiso('asistencia.editar')`.

### 2. `resources/views/asistencia_empleado.blade.php`
- `#btn-marcar-asistencia-empleado` (L77–86) → renderizar solo si `tienePermiso('asistenciaEmpleado.crear')` (si solo tiene `asistenciaEmpleado.ver`, mostrar solo el estado del día sin botón de marcaje).

---

## Tarea 3.10 — Módulo Seguridad: Usuarios y Roles (`usuarios`, `roles_permisos`)

### 1. `resources/views/usuarios.blade.php` + `tabla_usuarios.js`
- **`usuarios.blade.php`:**
  - En `#opciones-usuarios` (L70–90):
    - Enlace `Roles y Permisos` (`/roles-permisos`, L73–80) → solo si `tienePermiso('roles.ver')`.
    - Botón `#btn-crear-usuario` ("Crear", L81–89) → solo si `tienePermiso('usuarios.crear')`.
    - Ocultar dropdown si no tiene ninguno.
- **`resources/js/templates/tabla_usuarios.js`:**
  - Importar `{ tienePermiso }` de `../utils/permisos.js`.
  - En dropdown por fila (L58–94):
    - `Permisos` (`accion: 'permisos'`, L63) → incluir solo si `tienePermiso('usuarios.editar')`.
    - `Editar` (`accion: 'editar'`, L70) → incluir solo si `tienePermiso('usuarios.editar')`.
    - `Desactivar` (`accion: 'desactivar'`, L78, si `activo`) → incluir solo si `tienePermiso('usuarios.eliminar')`.
    - `Activar` (`accion: 'activar'`, L86, si `!activo`) → incluir solo si `tienePermiso('usuarios.editar')`.
    - Si no hay acciones disponibles, mostrar `'<span class="text-xs text-zinc-400">—</span>'`.

### 2. `resources/views/roles_permisos.blade.php` + `tabla_roles.js`
- **`roles_permisos.blade.php`:**
  - En `#opciones-roles-permisos` (L70–90):
    - Enlace `Ir a Usuarios` (`/usuarios`, L73–80) → solo si `tienePermiso('usuarios.ver')`.
    - Botón `#btn-nuevo-rol` ("Nuevo Rol", L81–89) → solo si `tienePermiso('roles.crear')`.
  - En `#formulario-permisos-rol` (L118–166):
    - Botones `#btn-rol-marcar-todos`, `#btn-rol-desmarcar-todos` y `#btn-guardar-permisos-rol` → mostrar solo si `tienePermiso('roles.editar')`.
- **`resources/js/templates/tabla_roles.js`:**
  - Importar `{ tienePermiso }` de `../utils/permisos.js`.
  - `Permisos` (`accion: 'configurar-permisos'`, L36) → siempre visible (para inspección; guardar depende de `roles.editar`).
  - `Editar` (`accion: 'editar'`, L43) → incluir solo si `tienePermiso('roles.editar')`.

---

## Tarea 3.11 — Módulo Archivo y Ficha Técnica (`ficha_tecnica`, `cargar_archivos`, `archivos`)

- **`resources/views/ficha_tecnica.blade.php`:** ya protegida por `fichaTecnica.ver` en `web.php` (solo consulta/descarga).
- **`resources/views/cargar_archivos.blade.php`:** ya protegida por `archivos.crear` en `web.php`.
  - En `#opciones-cargar-archivos` (L28–40): mostrar `Ir al Explorador` (`/archivos`) solo si `tienePermiso('archivos.ver')`.
- **`resources/views/archivos.blade.php`:** ya protegida por `archivos.ver` en `web.php` (solo exploración y descarga).

---

## Tarea 3.12 — Módulo Base de Datos y Auditoría (`base_datos`, `auditoria`)

- **`resources/views/base_datos.blade.php`:**
  - Tarjeta completa del formulario `#form-respaldo-bd` (incluye `#btn-descargar-respaldo-bd`, L91–98): renderizar solo si `tienePermiso('respaldoBaseDatos.crear')`.
  - Tarjeta completa del formulario `#form-restauracion-bd` (incluye `#btn-restaurar-bd`, L127–134) y modal `#modal-confirmar-restauracion-bd` (L233–243): renderizar solo si `tienePermiso('restauracionBaseDatos.editar')`.
  - *(Efecto exacto para Jefatura: puede entrar a `/base-datos`, ve el historial y la tarjeta de **Respaldo**, pero NO ve la tarjeta ni el modal de **Restauración**, y el endpoint `POST /api/base-datos/restaurar` le devuelve 403).*
- **`resources/views/auditoria.blade.php`:**
  - Vista 100% de solo lectura; ya protegida por `auditoria.ver` en `web.php` y `api.php` (Jefatura no la ve en el menú y recibe 403 si intenta acceder por URL).

---

# FASE 4: ASIGNACIÓN INICIAL DE PERMISOS POR ROL EN BASE DE DATOS (`rol_permiso` y `usuario_permisos`)

> **Importante:** Las asignaciones quedan registradas en `public.rol_permiso` para que luego puedan editarse o revocarse libremente desde `/roles-permisos`. Además, se sincroniza `public.usuario_permisos` para los usuarios existentes de cada rol, ya que `fn_obtener_datos_usuario()` lee los permisos efectivos de sesión desde `usuario_permisos`.

## Resumen de la matriz inicial por rol

| Rol (`rol_id`) | Permisos asignados en `rol_permiso` | Exclusiones explícitas |
|---|---|---|
| **Administrador** (`1`) | Todos los permisos activos del sistema (+ bypass total en `ContextoSesion::esAdministrador()`). | Ninguna |
| **Jefatura** (`2`) | Todos los permisos activos de: Empleados, Familiares, Beneficios, Vacaciones, Ausencias, Asistencia, Asistencia Empleado, Tablas Maestras, Usuarios, Roles, Archivos, Ficha Técnica y **Respaldo de Base de Datos** (`respaldoBaseDatos.ver`, `respaldoBaseDatos.crear`). | **NO tiene** `auditoria.ver`<br>**NO tiene** `restauracionBaseDatos.ver`, `restauracionBaseDatos.editar` |
| **Analista** (`3`) | Únicamente `.ver`, `.crear`, `.editar`, `.eliminar` en:<br>• `registroEmpleado.*`<br>• `registroFamiliar.*`<br>• `beneficios.*` (asignar, precarga y detalles)<br>• `asistencia.*` y `asistenciaEmpleado.ver` / `asistenciaEmpleado.crear` | Todo lo demás |
| **Especialista** (`4`) | Únicamente `.ver`, `.crear`, `.editar`, `.eliminar` en:<br>• `registroEmpleado.*`<br>• `registroFamiliar.*`<br>• `vacaciones.*` (gestión, precarga y detalles)<br>• `ausencias.*` (permisos, reposos y detalles)<br>• `asistencia.*` y `asistenciaEmpleado.ver` / `asistenciaEmpleado.crear`<br>• `tablasMaestras.*` | Todo lo demás |
| **Empleado** (`5`) *(nota)* | Se conserva o puede limitarse a `asistenciaEmpleado.ver` y `asistenciaEmpleado.crear` si el equipo lo requiere (no se altera fuera del alcance salvo que se indique). | — |

---

## Tarea 4.1 — Ejecutar SQL de asignación inicial en `public.rol_permiso` y sincronización de `public.usuario_permisos`

Ejecutar dentro de una transacción en PostgreSQL **después de completar la Tarea 1.1**:

```sql
BEGIN;

-- 1. Limpiar asignaciones anteriores únicamente para los 4 roles configurados (1=Administrador, 2=Jefatura, 3=Analista, 4=Especialista)
DELETE FROM public.rol_permiso
WHERE rol_id IN (1, 2, 3, 4);

-- 2. ROL 1: ADMINISTRADOR (todos los permisos registrados en la tabla permisos)
INSERT INTO public.rol_permiso (rol_id, permiso_id)
SELECT 1, p.permisos_id
FROM public.permisos p;

-- 3. ROL 2: JEFATURA (todos los módulos activos EXCEPTO Auditoría y Restaurar Base de Datos)
INSERT INTO public.rol_permiso (rol_id, permiso_id)
SELECT 2, p.permisos_id
FROM public.permisos p
WHERE p.permiso IN (
    'registroEmpleado.ver', 'registroEmpleado.crear', 'registroEmpleado.editar', 'registroEmpleado.eliminar',
    'registroFamiliar.ver', 'registroFamiliar.crear', 'registroFamiliar.editar', 'registroFamiliar.eliminar',
    'beneficios.ver',       'beneficios.crear',       'beneficios.editar',       'beneficios.eliminar',
    'vacaciones.ver',       'vacaciones.crear',       'vacaciones.editar',       'vacaciones.eliminar',
    'ausencias.ver',        'ausencias.crear',        'ausencias.editar',        'ausencias.eliminar',
    'asistencia.ver',       'asistencia.crear',       'asistencia.editar',       'asistencia.eliminar',
    'asistenciaEmpleado.ver', 'asistenciaEmpleado.crear',
    'tablasMaestras.ver',   'tablasMaestras.crear',   'tablasMaestras.editar',   'tablasMaestras.eliminar',
    'usuarios.ver',         'usuarios.crear',         'usuarios.editar',         'usuarios.eliminar',
    'roles.ver',            'roles.crear',            'roles.editar',            'roles.eliminar',
    'archivos.ver',         'archivos.crear',         'archivos.editar',         'archivos.eliminar',
    'fichaTecnica.ver',
    'respaldoBaseDatos.ver', 'respaldoBaseDatos.crear'
);

-- 4. ROL 3: ANALISTA (Empleados, Familiares, Beneficios y Asistencia)
INSERT INTO public.rol_permiso (rol_id, permiso_id)
SELECT 3, p.permisos_id
FROM public.permisos p
WHERE p.permiso IN (
    'registroEmpleado.ver', 'registroEmpleado.crear', 'registroEmpleado.editar', 'registroEmpleado.eliminar',
    'registroFamiliar.ver', 'registroFamiliar.crear', 'registroFamiliar.editar', 'registroFamiliar.eliminar',
    'beneficios.ver',       'beneficios.crear',       'beneficios.editar',       'beneficios.eliminar',
    'asistencia.ver',       'asistencia.crear',       'asistencia.editar',       'asistencia.eliminar',
    'asistenciaEmpleado.ver', 'asistenciaEmpleado.crear'
);

-- 5. ROL 4: ESPECIALISTA (Empleados, Familiares, Vacaciones, Ausencias, Asistencia y Tabla Maestra)
INSERT INTO public.rol_permiso (rol_id, permiso_id)
SELECT 4, p.permisos_id
FROM public.permisos p
WHERE p.permiso IN (
    'registroEmpleado.ver', 'registroEmpleado.crear', 'registroEmpleado.editar', 'registroEmpleado.eliminar',
    'registroFamiliar.ver', 'registroFamiliar.crear', 'registroFamiliar.editar', 'registroFamiliar.eliminar',
    'vacaciones.ver',       'vacaciones.crear',       'vacaciones.editar',       'vacaciones.eliminar',
    'ausencias.ver',        'ausencias.crear',        'ausencias.editar',        'ausencias.eliminar',
    'asistencia.ver',       'asistencia.crear',       'asistencia.editar',       'asistencia.eliminar',
    'asistenciaEmpleado.ver', 'asistenciaEmpleado.crear',
    'tablasMaestras.ver',   'tablasMaestras.crear',   'tablasMaestras.editar',   'tablasMaestras.eliminar'
);

-- 6. Sincronizar usuario_permisos para los usuarios existentes de los roles 1, 2, 3 y 4
--    (Necesario porque fn_obtener_datos_usuario() carga los permisos de sesión desde usuario_permisos)
DELETE FROM public.usuario_permisos
WHERE usuario_id IN (
    SELECT usuario_id FROM public.usuarios WHERE rol_id IN (1, 2, 3, 4)
);

INSERT INTO public.usuario_permisos (usuario_id, permiso_id)
SELECT u.usuario_id, rp.permiso_id
FROM public.usuarios u
INNER JOIN public.rol_permiso rp ON rp.rol_id = u.rol_id
WHERE u.rol_id IN (1, 2, 3, 4);

COMMIT;
```

---

## ORDEN SECUENCIAL DE EJECUCIÓN PARA HYDROGEN

1. **Fase 1:** Ejecutar **Tarea 1.1** (SQL en `public.permisos`).
2. **Fase 2 (Core):** Ejecutar **Tareas 2.1 → 2.2 → 2.3 → 2.4** (`ContextoSesion.php`, `PermisosMidleware.php`, `permiso_acceso.blade.php`, `BaseController.php`, `app.blade.php`, `resources/js/utils/permisos.js`).
3. **Fase 2 (Rutas):** Ejecutar **Tareas 2.5 y 2.6** (`app/router/api.php`, `app/router/web.php`).
4. **Fase 3 (UI):** Ejecutar **Tareas 3.1 → 3.12** en orden (menú lateral + 11 módulos vista por vista y template JS por template JS).
5. **Fase 4 (Roles):** Ejecutar **Tarea 4.1** (SQL en `public.rol_permiso` + sincronización en `public.usuario_permisos`).
6. **Nota operativa final:** Los usuarios con sesión abierta deberán cerrar sesión e iniciar sesión nuevamente para recargar su arreglo de permisos desde `fn_obtener_datos_usuario()`.

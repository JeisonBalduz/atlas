# PLAN_HISTORIAL_EXTENSIONES_DOCUMENTOS_AUSENCIAS.md

> **Documento ejecutable paso a paso para Gemini 4 Hydrogen (modo High).**  
> Ejecutar **secuencialmente**, marcando cada checkbox (`- [x]`) solo al completar y verificar el micropaso correspondiente.

---

## REGLAS OBLIGATORIAS DE ARQUITECTURA, DISEÑO Y CÓDIGO

1. **Cero sobreingeniería y NO reinventar la rueda:**
   - Reutiliza íntegramente lo que **ya existe** en el sistema:
     - `App\Services\GestorDocumentos` (`subir()`, `rutaAbsoluta()`) para validar, almacenar en `DocumentosInces/` y registrar en `documentos` (tanto para titular como para familiar).
     - `BaseController::archivoSubido('nombre_campo')` para leer archivos sin usar `$_FILES`.
     - `/documentos/{documentos_id}` (`DocumentosController::descargarDocumento`) para visualizar/descargar archivos subidos.
     - `components/file.blade.php` para campos de archivo en Blade.
     - `Solicitud.post(url, formData)` (`resources/js/class/Solicitud.js` ya detecta `instanceof FormData` automáticamente).
     - `Modal.js`, `crearListaDetalle`, `crearBadge`, `crearAlertaConfirmacion`.
   - No crear tablas ni modelos redundantes: `historial_ausencias` se consulta con `DB::table('historial_ausencias')` (mismo patrón que `historial_vacaciones`).
2. **Zonas prohibidas:**
   - **NO tocar** `app/config/` (ni `config/`) ni archivos compilados de Tailwind CSS (`resources/css/output.css`, `public/build/*`).
   - **NO crear** tests PHPUnit.
3. **DRY, SOLID y código limpio (PHP y JS):**
   - Toda lógica de negocio, validaciones y consultas SQL parametrizadas viven en `app/Services/` (`AusenciasRepososService`, `VacacionesService`, `GestorDocumentos`).
   - **Nomenclatura estricta:** Prohibido usar iniciales sueltas en parámetros o bucles (nada de `(e)`, `(i)`, `(v)`). Usar palabras descriptivas (`(evento)`, `(familiar)`, `(eventoHistorial)`, `(archivoIvss)`).
   - **Comentarios obligatorios:** Documentar brevemente qué hace cada método o función creada o modificada en PHP y JS.
4. **Estética Tailwind Flux:**
   - Paleta `marca` (`#052659`), `green`, `red`, `yellow`, `sky`, `slate-50`, `text-zinc-900`, `text-zinc-500`.
   - Sombra `shadow-[0_15px_30px_rgba(0,0,0,0.05)]`, botones sólidos con hover unificado y alertas con regla `50/200/800`.

---

## FASE 1: Referencia de Auditoría (Piezas Existentes Reutilizables)

| Recurso existente | Ubicación | Cómo se reutiliza en este plan |
|---|---|---|
| Subida y vigencia de archivos | `app/Services/GestorDocumentos.php` (`subir`, L57–100) | Recibe `($archivo, $tipoDocumentoId, $empleadoId, $familiaId)`. Si `$familiaId` viene informado, guarda automáticamente en `DocumentosInces/.../familiares/...`; si es `null`, en `.../personales/...`. Retorna `DocumentosModel` con `documentos_id`. |
| Lectura segura de archivo HTTP | `app/Controller/BaseController.php` (`archivoSubido`, L181–191) | Lee archivos desde `$this->app->request()->files->getData()` sin acceder a `$_FILES`. |
| Visualización segura de documento | `app/Controller/DocumentosController.php` (`descargarDocumento`, L166–210) | Ruta pública autenticada `/documentos/{documentos_id}` (inline PDF/imagen o `?descargar=1`). |
| Catálogo `tipo_documentos` | PostgreSQL `public.tipo_documentos` | ID `12`: *Constancia de Reposo Médico (IVSS / Ministerio de Salud)*; ID `11`: *Informe Médico y Tratamiento Especializado*; ID `22`: *Acta de Defunción*; ID `3`: *Partida de Nacimiento de Hijos / Hijas*; ID `4`: *Acta de Matrimonio*; ID `7`: *Calendario y Horario Académico Certificado*. |
| Componente de archivo Blade | `resources/views/components/file.blade.php` | Input de archivo estilizado con `accept`, `hint`, `required` y mensaje de error. |
| Envío `FormData` en JS | `resources/js/class/Solicitud.js` (L110–121) | `Solicitud.post(url, formData)` ya elimina `Content-Type` para permitir `multipart/form-data` automático. |

- [x] **1.1** Confirmar que `app/config/services.php` inyecta `GestorDocumentos` vía Dice en controladores (igual que en `DocumentosController::__construct`). Si `RegistroAusenciaController` agrega `?GestorDocumentos $gestorDocumentos = null`, Dice lo inyectará automáticamente.

---

## FASE 2: Esquema PostgreSQL Minimalista (Sin Redundancias)

Diseño acordado con el usuario:
- **`historial_ausencias`** NO repite `empleado_id` (porque `ausencia_justificada` ya tiene `empleado_id`) y NO duplica pares de fechas `_anterior`/`_nueva` (porque el `tipo_evento` indica si fue `REGISTRO`, `EXTENSION`, `MODIFICACION` o `CONVALIDACION`).
- **`ausencia_justificada`** agrega una única columna nullable `familia_id` para asociar permisos o reposos que correspondan a un familiar del trabajador.

### 2.1 Ejecutar cambios DDL en PostgreSQL

- [x] **2.1.1** Aplicar en PostgreSQL (vía script temporal en `scratch/` o `psql`, sin dejar archivos basura en el repo) el siguiente DDL idempotente:
  ```sql
  ALTER TABLE public.ausencia_justificada
      ADD COLUMN IF NOT EXISTS familia_id INTEGER NULL
          REFERENCES public.familiares(familia_id) ON DELETE SET NULL;

  CREATE TABLE IF NOT EXISTS public.historial_ausencias (
      historial_ausencia_id SERIAL PRIMARY KEY,
      ausencia_id INTEGER NOT NULL
          REFERENCES public.ausencia_justificada(ausencia_id) ON DELETE CASCADE,
      tipo_evento VARCHAR(30) NOT NULL,
      fecha_inicio DATE NOT NULL,
      fecha_fin DATE NOT NULL,
      dias_ausencia SMALLINT NOT NULL,
      observacion TEXT NULL,
      documento_id INTEGER NULL
          REFERENCES public.documentos(documentos_id) ON DELETE SET NULL,
      fecha_registro TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
  );

  CREATE INDEX IF NOT EXISTS idx_historial_ausencias_ausencia_id
      ON public.historial_ausencias (ausencia_id);
  ```
- [x] **2.1.2** Poblar el evento `'REGISTRO'` inicial para las ausencias ya existentes en `ausencia_justificada` que aún no tengan filas en `historial_ausencias` (para que la línea de tiempo nunca aparezca vacía en registros previos):
  ```sql
  INSERT INTO public.historial_ausencias (ausencia_id, tipo_evento, fecha_inicio, fecha_fin, dias_ausencia, observacion)
  SELECT aj.ausencia_id, 'REGISTRO', aj.fecha_inicio, aj.fecha_fin, aj.dias_ausencia, 'Registro inicial de ausencia justificada'
  FROM public.ausencia_justificada aj
  WHERE NOT EXISTS (
      SELECT 1 FROM public.historial_ausencias ha WHERE ha.ausencia_id = aj.ausencia_id
  );
  ```
- [x] **2.1.3** Actualizar `$fillable` y `$casts` en `app/Model/Asistencia/AusenciaJustificadaModel.php` para incluir `'familia_id'` (`'familia_id' => 'integer'`).
- [x] **2.1.4** Verificar en PostgreSQL que `ausencia_justificada.familia_id` y `historial_ausencias` existen con sus llaves foráneas e índices.

---

## FASE 3: Backend — Familiares, Carga Documental, Historial y Extensión de Reposo

### 3.1 Servicios (`AusenciasRepososService` y `VacacionesService`)

- [x] **3.1.1** Abrir `app/Services/AusenciasRepososService.php` y agregar constantes de tipos de documento y eventos:
  - `public const TIPO_DOC_INFORME_MEDICO = 11;`
  - `public const TIPO_DOC_REPOSO_IVSS = 12;`
  - `public const EVENTO_REGISTRO = 'REGISTRO';`
  - `public const EVENTO_EXTENSION = 'EXTENSION';`
  - `public const EVENTO_MODIFICACION = 'MODIFICACION';`
  - `public const EVENTO_CONVALIDACION = 'CONVALIDACION';`
- [x] **3.1.2** Agregar en `AusenciasRepososService` el método documentado `registrarHistorialAusencia(int $ausenciaId, string $tipoEvento, string $fechaInicio, string $fechaFin, int $diasAusencia, ?string $observacion = null, ?int $documentoId = null): int` que inserte en `historial_ausencias` y retorne el `historial_ausencia_id`.
- [x] **3.1.3** Agregar en `AusenciasRepososService` el método documentado `listarHistorialAusencia(int $ausenciaId): array` que consulte `historial_ausencias` con `leftJoin` a `documentos` y `tipo_documentos` (columnas explícitas: `historial_ausencia_id`, `tipo_evento`, `fecha_inicio`, `fecha_fin`, `dias_ausencia`, `observacion`, `documento_id`, `fecha_registro`, `documentos.nombre_original`, `tipo_documentos.tipo_documentos`), ordenando por `fecha_registro ASC, historial_ausencia_id ASC`, e incluyendo `'url_documento' => $documentoId > 0 ? '/documentos/' . $documentoId : null`.
- [x] **3.1.4** Agregar en `AusenciasRepososService` el método documentado `listarFamiliaresPorEmpleado(int $empleadoId): array` que consulte `familiares` + `personas` + `tipo_parentesco` para un `empleado_id` (columnas explícitas: `familia_id`, `nacionalidad`, `cedula`, `primer_nombre`, `segundo_nombre`, `primer_apellido`, `segundo_apellido`, `parentesco`), devolviendo `familia_id`, `nombre_completo`, `parentesco` y `etiqueta` (`"Nombre Apellido (Parentesco)"`).
- [x] **3.1.5** Agregar en `AusenciasRepososService` el método documentado `validarFamiliarDeEmpleado(int $empleadoId, ?int $familiaId): ?int` que retorne `null` si `$familiaId` es nulo/0, o valide que `familia_id` pertenezca realmente al `$empleadoId` (lanzando `InvalidArgumentException(..., 422)` si no coincide).
- [x] **3.1.6** Agregar en `AusenciasRepososService` el método documentado `obtenerFamiliarAsignado(int $ausenciaId): ?array` (y un mapa en lote `mapaFamiliaresPorAusencias(array $ausenciaIds): array` para evitar consultas N+1 en `listar()`) que devuelva `familia_id`, `nombre_completo` y `parentesco` si `ausencia_justificada.familia_id` no es nulo.
- [x] **3.1.7** Ajustar la guardia de cruce con vacaciones para soportar **extensiones de reposo**:
  - En `VacacionesService::buscarVacacionesActivasSolapadas(int $empleadoId, string $fechaInicioReposo, string $fechaFinReposo, ?int $detalleReposoIdExcluir = null): array`: si `$detalleReposoIdExcluir` viene informado, excluir únicamente las `solicitud_vacaciones_id` que ya tengan vínculo en `detalle_solicitud_reposo` para ese `dtreposo_id` (en vez de bloquear todo el reposo), de modo que si una **extensión** alcanza nuevas vacaciones aprobadas, también las detecte.
  - En `VacacionesService::reintegrarVacacionesPorReposo(...)`: comprobar si aún existen solicitudes aprobadas (`estatus IN (2, 4)`) solapadas que **no** estén registradas en `detalle_solicitud_reposo` para ese `dtreposo_id`; si no existen, retornar sin duplicar; si existen nuevas solicitudes afectadas por la extensión, ejecutar `fn_reintegrar_vacaciones_por_reposo`.
- [x] **3.1.8** Agregar en `AusenciasRepososService` el método documentado `extenderReposo(...)`:
  - Parámetros: `int $ausenciaId`, `string $nuevaFechaFin`, `string $observacion`, `int $documentoIvssId`, `VacacionesService $vacacionesService`, `bool $confirmarInterrupcionVacaciones = false`.
  - Validar que la ausencia existe y es `tipo_ausencia === 2` (solo los reposos se extienden con documento IVSS).
  - Validar que `$nuevaFechaFin` sea estrictamente mayor (`>`) que la `fecha_fin` actual del reposo.
  - Calcular `$nuevosDiasTotales` desde `fecha_inicio` original hasta `$nuevaFechaFin` (inclusive).
  - Verificar cruce con vacaciones activas no vinculadas; si hay cruce y `!$confirmarInterrupcionVacaciones`, lanzar `InvalidArgumentException(..., 409)`.
  - Dentro de `DB::connection()->transaction(...)`:
    1. Actualizar `ausencia_justificada` (`fecha_fin = $nuevaFechaFin`, `dias_ausencia = $nuevosDiasTotales`).
    2. Insertar en `historial_ausencias` con `tipo_evento = 'EXTENSION'`, `fecha_inicio`, `fecha_fin = $nuevaFechaFin`, `dias_ausencia = $nuevosDiasTotales`, `observacion`, `documento_id = $documentoIvssId`.
    3. Si hay cruce confirmado con vacaciones activas, invocar `$vacacionesService->reintegrarVacacionesPorReposo(...)`.
- [x] **3.1.9** En `AusenciasRepososService::actualizarAusencia(...)`, después de guardar los cambios dentro de la transacción, registrar un evento `'MODIFICACION'` en `historial_ausencias` con las fechas/días vigentes y observación descriptiva.

### 3.2 Rutas API y `RegistroAusenciaController`

- [x] **3.2.1** Abrir `app/router/api.php` y registrar dos rutas en el bloque de Ausencias Justificadas (antes de `/ausencias/@id:[0-9]+`):
  ```php
  $router->get('/ausencias/familiares-empleado/@empleadoId:[0-9]+', [RegistroAusenciaController::class, 'familiaresEmpleado']);
  $router->post('/ausencias/extender/@id:[0-9]+', [RegistroAusenciaController::class, 'extenderReposo']);
  ```
- [x] **3.2.2** Abrir `app/Controller/RegistroAusenciaController.php`:
  - Inyectar `?GestorDocumentos $gestorDocumentos = null` en el constructor (igual que `DocumentosController`).
  - Crear `public function familiaresEmpleado(string $empleadoId): void` que delegue a `$this->ausenciasService->listarFamiliaresPorEmpleado($id)` y responda `jsonOk($familiares)`.
- [x] **3.2.3** Revisar y mejorar `RegistroAusenciaController::listar()` (L52–124):
  - Verificar que todos los campos requeridos por la tabla (`ausencia_id`, `empleado_id`, `cedula`, `foto_url`, `nombre_completo`, `nivel_academico`, `tipo_texto`, `fecha_inicio`, `fecha_fin`, `dias_ausencia`) lleguen limpios y sin nulos inesperados.
  - Agregar `familiar_nombre` y `familiar_parentesco` usando `mapaFamiliaresPorAusencias($todosLosIds)` (una sola consulta, cero N+1) para que en la tabla o detalle se identifique cuando corresponde a un familiar.
- [x] **3.2.4** Actualizar `RegistroAusenciaController::show(string $id)` (L129–207):
  - Incluir `'familiar' => $this->ausenciasService->obtenerFamiliarAsignado($ausenciaId)`.
  - Incluir `'historial' => $this->ausenciasService->listarHistorialAusencia($ausenciaId)` (incluye los enlaces `/documentos/{documento_id}` de cada evento).
- [x] **3.2.5** Actualizar `RegistroAusenciaController::store()` para soportar `FormData` (archivos) + familiar + reglas documentales estrictas:
  - Leer `familia_id` opcional y validarlo con `$this->ausenciasService->validarFamiliarDeEmpleado($empleadoId, $familiaId)`.
  - **Regla documental por tipo:**
    - **Si es Reposo (`tipo === 2`):** exigir obligatoriamente `$archivoIvss = $this->archivoSubido('documento_ivss')` (si falta, responder HTTP `422`: *"Para registrar un reposo médico es obligatorio adjuntar la Constancia de Reposo Médico (IVSS / Ministerio de Salud)."*). Permitir opcionalmente `$archivoInforme = $this->archivoSubido('documento_informe_medico')` (tipo `11`).
    - **Si es Permiso (`tipo === 1`):** leer opcionalmente `$archivoSoporte = $this->archivoSubido('documento_soporte')` y `tipo_documento_soporte_id` (por defecto resolver un tipo válido de `tipo_documentos` según el permiso o `15` si no se indica).
  - Mantener el pre-chequeo de cruce con vacaciones (`409 requiere_confirmacion`) **antes** de subir archivos a disco y abrir la transacción (evita dejar archivos huérfanos si el usuario aún no confirma).
  - Subir los archivos mediante `$this->gestorDocumentos->subir($archivo, $tipoDocumentoId, $empleadoId, $familiaId)` (si `$familiaId !== null`, el archivo se archiva automáticamente en la carpeta del familiar).
  - Guardar `familia_id` en `ausencia_justificada` (`DB::table('ausencia_justificada')->where('ausencia_id', $ausenciaId)->update(['familia_id' => $familiaId])` si `$familiaId !== null`).
  - Insertar el evento `'REGISTRO'` en `historial_ausencias` con el `documento_id` principal (`documento_ivss` en reposo o `documento_soporte` en permiso). Si además se subió `documento_informe_medico` en reposo, registrar un segundo registro o nota en historial vinculado a ese `documento_id` para que ambos documentos sean visibles y descargables desde el modal **Ver**.
- [x] **3.2.6** Crear `RegistroAusenciaController::extenderReposo(string $id): void`:
  - Validar `nueva_fecha_fin` y `observacion` (motivo de la extensión).
  - **Exigir obligatoriamente** `$archivoIvss = $this->archivoSubido('documento_ivss')` (si falta, responder HTTP `422`: *"Para extender un reposo médico es obligatorio cargar la Constancia del IVSS correspondiente a la prórroga."*).
  - Pre-verificar cruce con vacaciones activas (con `confirmar_interrupcion_vacaciones`); si hay cruce sin confirmar, responder HTTP `409` con `requiere_confirmacion: true` y `vacaciones_afectadas` **antes** de subir el archivo a disco.
  - Subir `$archivoIvss` con `$this->gestorDocumentos->subir($archivoIvss, AusenciasRepososService::TIPO_DOC_REPOSO_IVSS, $empleadoId, $familiaId)`.
  - Invocar `$this->ausenciasService->extenderReposo(...)` y retornar `jsonOk` con el resumen actualizado.
- [x] **3.2.7** En `RegistroAusenciaController::validarReposo(string $id)`, tras convalidar exitosamente, registrar un evento `'CONVALIDACION'` en `historial_ausencias` con el código/institución en `observacion`.
- [x] **3.2.8** Verificar sintaxis PHP de todos los archivos modificados (`php -l`).

---

## FASE 4: Frontend — Formulario con Familiar/Documentos y Modal "Ver" con Extensión e Historial

### 4.1 Vista Blade (`resources/views/registro_ausencia.blade.php`)

- [x] **4.1.1** Actualizar el subtítulo del `<header>` (L32) quitando `"y reanudación anticipada"` → `"Gestiona permisos administrativos y reposos médicos con historial de prórrogas, soportes documentales y control vacacional"`.
- [x] **4.1.2** Debajo del selector de `Empleado` (`#empleado_id`, L103), agregar un bloque limpio y compacto para asignar familiar opcionalmente (disponible tanto para Permiso como para Reposo):
  - Checkbox `"¿Esta ausencia corresponde a un familiar?"` (`id="es_por_familiar"`).
  - Contenedor oculto `#contenedor-familiar-ausencia` con un `<select id="familia_id" name="familia_id">` estándar (con clases Tailwind Flux del proyecto) que se llena dinámicamente con los familiares del trabajador seleccionado.
- [x] **4.1.3** En `#bloque-campos-permiso` (L175–200), agregar al final:
  - Selector opcional `tipo_documento_soporte_id` (usando `$tipos_documentos ?? []`, ya pasado por el controlador en `render()` L44) y campo de archivo usando `@component('components.file', ['label' => 'Documento justificativo del permiso (opcional)', 'id' => 'documento_soporte', 'name' => 'documento_soporte', 'accept' => '.pdf,.jpg,.jpeg,.png,.webp', 'hint' => 'PDF o imagen (máx. 5 MB).'])`.
- [x] **4.1.4** En `#bloque-campos-reposo` (L203–241), agregar al final (documentación más estricta para reposos):
  - `@component('components.file', ['label' => 'Constancia de Reposo Médico IVSS / MPPS *', 'id' => 'documento_ivss', 'name' => 'documento_ivss', 'accept' => '.pdf,.jpg,.jpeg,.png,.webp', 'hint' => 'Obligatorio para reposos médicos. PDF o imagen (máx. 5 MB).', 'required' => true])`
  - `@component('components.file', ['label' => 'Informe médico / Tratamiento (opcional)', 'id' => 'documento_informe_medico', 'name' => 'documento_informe_medico', 'accept' => '.pdf,.jpg,.jpeg,.png,.webp', 'hint' => 'Soporte clínico adicional si aplica (máx. 5 MB).'])`
- [x] **4.1.5** Asegurar que `<form id="formulario-ausencia" ...>` incluya `enctype="multipart/form-data"`.

### 4.2 Lógica JS (`resources/js/registro_ausencia.js` y `resources/js/templates/tabla_ausencias.js`)

- [x] **4.2.1** Revisar `resources/js/templates/tabla_ausencias.js` para confirmar que las 7 columnas coinciden exactamente con los `<th>` de `registro_ausencia.blade.php` (`Cédula`, `Empleado`, `Tipo`, `Inicio`, `Fin`, `Días`, `Acciones`) y, si `filaRegistro.familiar_nombre` viene informado, mostrar un subtítulo discreto debajo del badge de `Tipo` (ej. `"Familiar: María Pérez"`) sin sobrecargar la tabla.
- [x] **4.2.2** En `resources/js/registro_ausencia.js`, implementar carga de familiares del trabajador:
  - Función flecha `cargarFamiliaresEmpleado = async (empleadoId) => { ... }` que consulte `GET /api/ausencias/familiares-empleado/${empleadoId}` y rellene las `<option>` de `#familia_id` (si el empleado no tiene familiares registrados, mostrar aviso `"Este trabajador no tiene familiares registrados"` y deshabilitar el select).
  - Escuchar `change` en `#empleado_id` y en `#es_por_familiar` para mostrar/ocultar `#contenedor-familiar-ausencia` y limpiar `#familia_id` cuando se desmarca.
- [x] **4.2.3** Actualizar el envío (`submit`) de `#formulario-ausencia` para enviar `FormData`:
  - Validar en cliente que si `es_por_familiar` está marcado, se haya seleccionado `#familia_id`.
  - Validar en cliente que si `tipo === 2` (Reposo médico), se haya adjuntado un archivo en `#documento_ivss` (y validar tamaño ≤ 5 MB).
  - Mantener intacta la pre-verificación `GET /api/ausencias/verificar-cruce-vacaciones` y el modal `solicitarConfirmacionCruceVacaciones(...)` antes de enviar.
  - Construir `const datosFormulario = new FormData()` con todos los campos de texto + los archivos adjuntos (`documento_ivss`, `documento_informe_medico` o `documento_soporte`) + `familia_id` (si aplica) + `confirmar_interrupcion_vacaciones` (si aplica), y enviarlo con `Solicitud.post('/api/ausencias', datosFormulario)`.
  - Al terminar con éxito, resetear formulario, ocultar `#contenedor-familiar-ausencia` y recargar tabla.
- [x] **4.2.4** En `renderDetalleAusencia(detalle, institucionesMapa)` dentro de `resources/js/registro_ausencia.js`:
  - Si `detalle.familiar` existe, agregar una tarjeta en `crearListaDetalle` mostrando `Familiar vinculado: ${detalle.familiar.nombre_completo} (${detalle.familiar.parentesco})`.
  - Agregar función flecha auxiliar `renderHistorialAusencia = (historial = []) => { ... }` que renderice la línea de tiempo de `detalle.historial` con badge de color por evento (`REGISTRO` → `sky`, `EXTENSION` → `yellow`, `MODIFICACION` → `neutro`, `CONVALIDACION` → `green`), rango de fechas, días, observación y botón/enlace **"Ver documento"** (`<a href="${eventoHistorial.url_documento}" target="_blank" rel="noopener noreferrer">`) cuando exista `url_documento`.
  - Si `detalle.tipo_texto === 'Reposo'`, agregar dentro del cuerpo del modal **Ver** un botón sólido **"Extender reposo"** (`id="btn-toggle-extender-reposo"`) que despliegue el formulario `#form-extender-reposo` (oculto inicialmente para no saturar el modal) con:
    - Input fecha `ext-reposo-fecha-fin` (doble formato, `minDate` = día siguiente a `detalle.fecha_fin`),
    - Input texto `ext-reposo-observacion` (motivo de la extensión),
    - Input de archivo obligatorio `ext-reposo-documento-ivss` (*Constancia IVSS de la prórroga*),
    - Botón sólido **"Confirmar extensión"** que envíe `FormData` a `POST /api/ausencias/extender/${detalle.ausencia_id}`:
      - Si el backend responde `409 requiere_confirmacion` (la extensión cruza con vacaciones activas), mostrar confirmación explícita antes de reenviar con `confirmar_interrupcion_vacaciones = '1'`.
      - Si responde `200`, mostrar toast de éxito, recargar la tabla `cargarAusencias()` y refrescar el modal **Ver** (`verDetalleAusencia`) para ver inmediatamente la nueva fecha fin y el evento `EXTENSION` con su documento en el historial.
- [x] **4.2.5** Verificar sintaxis PHP (`php -l`) y sintaxis JS ESM (`node --input-type=module --check`).

---

## FASE 5: Verificación Funcional Integral

- [ ] **5.1** **Tabla de Permisos y Reposos:** Abrir `registro_ausencia`, confirmar que carga sin errores JS/HTTP, muestra las 7 columnas alineadas y refleja correctamente los registros existentes.
- [ ] **5.2** **Permiso por familiar + justificativo:** Registrar un permiso marcando `"¿Es por un familiar?"`, seleccionar un familiar del empleado y adjuntar un justificativo PDF/imagen. Confirmar que el archivo se guarda en `DocumentosInces/.../familiares/...`, aparece el familiar y el documento descargable en el modal **Ver** dentro del historial (`REGISTRO`).
- [ ] **5.3** **Reposo médico estricto (IVSS obligatorio):** Intentar registrar un reposo sin adjuntar `documento_ivss` y confirmar bloqueo tanto en frontend como en backend (`422`). Adjuntar Constancia IVSS (y opcionalmente Informe Médico), guardar y verificar que el archivo se descarga correctamente desde `/documentos/{id}`.
- [ ] **5.4** **Extensión de reposo desde modal "Ver":** Abrir **Ver** en un reposo, pulsar **"Extender reposo"**, intentar extender sin archivo IVSS (debe bloquear), luego indicar una fecha fin posterior, motivo y Constancia IVSS. Confirmar que:
  - `ausencia_justificada.fecha_fin` y `dias_ausencia` se actualizan.
  - Se agrega el evento `EXTENSION` en `historial_ausencias` con enlace directo al nuevo documento IVSS (sin borrar el evento `REGISTRO` previo).
  - Si la nueva fecha fin cruza con vacaciones aprobadas del trabajador, pide confirmación antes de suspenderlas y devolver los días.
- [ ] **5.5** Revisar consola JS y pestaña Network: **0 errores de JS y 0 respuestas HTTP 500/404**.

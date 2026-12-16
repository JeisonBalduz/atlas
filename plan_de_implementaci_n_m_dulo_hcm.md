# Plan de Implementación: Módulo HCM (Hospitalización, Cirugía y Maternidad)

> **Directriz para Antigravity (Neon & Hydrogen):**
> Este plan está estructurado fase por fase. **Neon** debe analizar el código existente antes de planificar cada fase, y **Hydrogen** debe ejecutar estrictamente un paso a la vez sin saltarse validaciones.
>
> **Regla de Oro — No inventar la rueda:** Antes de crear cualquier componente, vista, modal, filtro o estilo, inspeccionar el proyecto actual y reutilizar las estructuras HTML, clases CSS, paleta de colores, botones dropdown, modales y servicios existentes. Solo crear elementos nuevos si se confirma que no existen.

---

## Fase 0: Auditoría del Proyecto y Base de Datos (Planificación — Neon)

Antes de escribir código de interfaz o lógica, realizar un levantamiento completo del repositorio y la base de datos.

### 0.1. Inventario de Componentes Reutilizables
- [ ] Localizar el menú lateral (`sidebar`) y revisar cómo se registran las rutas y permisos.
- [ ] Identificar la estructura estándar de vistas de **2 columnas** (formulario + tabla) y **cards de resumen** que se actualizan dinámicamente con la tabla.
- [ ] Ubicar el componente de **botón dropdown negro** con submenú de acciones.
- [ ] Ubicar los filtros existentes: buscador de **empleado** y selector de **tipo de descendiente / parentesco**.
- [ ] Revisar cómo se almacenan y consultan los documentos en el módulo de **Expediente** y en el registro de **Familiares**.
- [ ] Revisar el módulo de **Beneficios** (empleados y familiares) para identificar dónde inyectar la validación de HCM.

### 0.2. Auditoría de Base de Datos y Modelos
- [ ] Inspeccionar la tabla actual de `hcm` en la base de datos.
- [ ] **Limpieza de esquema:** Identificar y eliminar campos innecesarios en la tabla `hcm` actual.
- [ ] Verificar/diseñar las tablas necesarias para soportar:
  1. **Registro HCM (`hcm` / `hcm_afiliados`):** Relación con empleado, familiar (nullable si es titular), lote/solicitud, estatus actual y vínculo con el expediente.
  2. **Historial HCM (`hcm_historial`):** Registro inmutable de cada cambio de estado (incorporación, aprobación Caracas, solicitud de exclusión, confirmación de exclusión, jubilación), fecha, usuario responsable, motivo y documento adjunto.
- [ ] Definir los **estatus con palabras clave claras** (Enum o constantes):
  - `PENDIENTE_INCORPORACION`: Registrado localmente, esperando aprobación de Caracas.
  - `INCORPORADO` (o `ACTIVO_HCM`): Aprobado por Caracas con documento de respaldo cargado.
  - `PENDIENTE_EXCLUSION`: Solicitud de exclusión enviada, esperando confirmación de Caracas.
  - `EXCLUIDO`: Confirmado por Caracas con documento de respaldo cargado.
- [ ] Crear migraciones (si aplica) y actualizar los **Modelos** correspondientes.

---

## Fase 1: Interfaz de Usuario (Vista HCM y Sidebar)

Construir la estructura visual respetando al 100% los colores, tipografía y patrones del proyecto.

### 1.1. Navegación
- [ ] Agregar el acceso al módulo **HCM** en el menú lateral (`sidebar`).

### 1.2. Layout Principal (2 Columnas + Cards)
- [ ] **Cards de Resumen (Superior):** Crear las cards estadísticas (ej. *Total Incorporados*, *Pendientes de Incorporación*, *Pendientes de Exclusión*, *Excluidos*) conectadas reactivamente a los datos de la tabla.
- [ ] **Columna 1 — Formulario de Incorporación (Lote):**
  - Buscador de **empleado existente**.
  - Selector múltiple para incorporar **familiares previamente registrados** (permitir armar un lote: empleado + 1, 2, 3 o más familiares en una misma operación).
  - Área dinámica de carga de documentos faltantes (se activará en la Fase 3).
- [ ] **Columna 2 — Tabla de Empleados en HCM:**
  - Mostrar empleados registrados en HCM con su estatus actual (badge con color distintivo según palabra clave).
  - **Filtros:** Reutilizar el filtro por **empleado** y el filtro por **tipo de descendiente / parentesco**.
  - **Acciones:** Reutilizar el **botón dropdown negro** con submenú para:
    - *Ver Familiares / Detalle* (abre modal).
    - *Cambiar Estatus / Cargar Respuesta Caracas*.
    - *Ver Historial HCM*.
    - *Exclusión* (dejar el botón visible y estructurado; su lógica completa se activará en la Fase 5).

### 1.3. Modal de Familiares en HCM
- [ ] Crear/reutilizar un modal que liste todos los familiares incorporados bajo un empleado en el HCM, mostrando su parentesco, estatus actual y el botón de **Exclusión** por cada familiar.

---

## Fase 2: Lógica de Incorporación por Lote e Integración con Expediente

### 2.1. Registro por Lote (Titular + Familiares)
- [ ] Permitir registrar al empleado titular solo, o en un **lote junto con 1, 2, 3 o más familiares** previamente registrados en el sistema.
- [ ] **Validación de Duplicados:** Antes de guardar, verificar si el empleado o alguno de los familiares seleccionados ya se encuentra en estatus `PENDIENTE_INCORPORACION` o `INCORPORADO` en el HCM. Bloquear duplicados con un mensaje claro.
- [ ] Al crear la solicitud de incorporación, asignar automáticamente el estatus `PENDIENTE_INCORPORACION`.

### 2.2. Sincronización con Expediente
- [ ] Asegurar que toda documentación cargada durante el proceso de HCM (incorporación, aprobación de Caracas, exclusión) se guarde y vincule automáticamente en el **Expediente** del empleado.

---

## Fase 3: Flujo de Aprobación (Caracas) e Historial HCM

### 3.1. Cambio de Estatus con Documento Obligatorio
- [ ] **Aprobación de Incorporación (`PENDIENTE_INCORPORACION` $\rightarrow$ `INCORPORADO`):**
  - Al intentar cambiar el estatus a `INCORPORADO` (cargado), exigir obligatoriamente la carga del **documento de confirmación enviado por Caracas**.
  - No permitir el cambio de estado sin el archivo adjunto.
- [ ] **Confirmación de Exclusión (`PENDIENTE_EXCLUSION` $\rightarrow$ `EXCLUIDO`):**
  - Al intentar cambiar el estatus a `EXCLUIDO`, exigir obligatoriamente el **documento de notificación de exclusión enviado por Caracas**.

### 3.2. Registro de Historial
- [ ] Cada creación o cambio de estatus debe generar un registro automático en `hcm_historial` guardando: estatus anterior, estatus nuevo, fecha, usuario, observaciones/motivo y referencia al documento.
- [ ] Habilitar la vista/modal de consulta del historial desde el dropdown de acciones.

---

## Fase 4: Módulo de Exclusión

Activar y conectar completamente el botón **Exclusión** (tanto para el empleado titular como para familiares individuales desde el modal).

### 4.1. Reglas y Documentos para Exclusión
Al presionar **Exclusión**, abrir un modal/formulario que solicite los recaudos según el caso:
- [ ] **Por Divorcio (Cónyuge / Matrimonio):**
  - Requerido: **Acta de divorcio** + **Exposición de motivos**.
- [ ] **Por Fin de Unión Estable de Hecho (Estado de derecho):**
  - Requerido: **Documento de disolución de unión estable** + **Exposición de motivos**.
- [ ] **Otros Familiares (Hijos, Padres, etc.):**
  - Requerido: **Exposición de motivos**.
- [ ] **Por Jubilación / Egreso (si aplica):**
  - Contemplar el motivo de **jubilación** y su documentación de respaldo correspondiente.

### 4.2. Transición de Estado
- [ ] Al confirmar la solicitud de exclusión, el registro pasa a estatus `PENDIENTE_EXCLUSION` (y se registra en el historial + expediente), quedando a la espera del documento final de Caracas.

---

## Fase 5: Validación Cruzada en el Módulo de Beneficios

Garantizar la integridad entre HCM y Beneficios.

- [ ] **Beneficios para Empleados:** Validar que el empleado tenga estatus `INCORPORADO` en el HCM. Si no está en el HCM (o está pendiente/excluido), bloquear la solicitud del beneficio y mostrar alerta informativa.
- [ ] **Beneficios para Familiares:** Validar que **tanto el empleado como el familiar específico** tengan estatus `INCORPORADO` en el HCM. No permitir optar por beneficios si alguno de los dos no está activo en el HCM.

---

## Fase 6: Validaciones Documentales y de Reglas de Negocio (Familiares y Empleados)

> *Nota: Esta fase se ejecuta al final de la lógica principal según lo solicitado, validando primero los documentos que el sistema ya tiene cargados del registro previo del familiar.*

### 6.1. Verificación Inteligente de Documentos Previos
- [ ] Al seleccionar un empleado o familiar para incorporar al HCM, el sistema debe consultar primero si los documentos requeridos **ya fueron cargados previamente** en el módulo de familiares/expediente.
- [ ] Si el documento ya existe, marcarlo como verificado (check verde).
- [ ] Si falta algún documento obligatorio, habilitar dinámicamente el input para solicitarlo antes de permitir guardar la incorporación.

### 6.2. Matriz de Validaciones por Parentesco y Condición
- [ ] **Hijo / Hija:**
  - **Límite de edad:** Si es **mayor de 26 años** ($> 26$), bloquear su incorporación al HCM.
  - **Documentos:** Partida de nacimiento + Cédula de identidad (según aplique por edad/registro).
- [ ] **Esposo / Esposa (Matrimonio):**
  - **Validación de perfil:** El estado civil del empleado debe ser **Casado**.
  - **Documentos:** Acta de matrimonio + Cédula de identidad del cónyuge.
- [ ] **Concubino / Unión Estable de Hecho:**
  - **Documentos:** Acta de unión estable de hecho + Cédula de identidad del cónyuge.
- [ ] **Padres (Padre / Madre):**
  - **Documentos:** Partida/Acta de nacimiento del **empleado** (para acreditar filiación).
- [ ] **Jubilación:**
  - Validar condición y recaudos aplicables si el empleado se gestiona bajo estatus de jubilado.

---

## Fase 7: Pruebas y Verificación Integral

Ejecutar y documentar todas las pruebas antes de dar por cerrado el módulo:

- [ ] **Pruebas de UI/UX:** Verificar responsive en 2 columnas, actualización automática de las cards al filtrar/agregar/excluir, funcionamiento del dropdown negro y modales.
- [ ] **Pruebas de Lote y Duplicados:** Incorporar empleado + 3 familiares en un solo paso; intentar volver a incorporar a uno de ellos y confirmar bloqueo.
- [ ] **Pruebas de Reglas de Familiares:**
  - Intentar incorporar un hijo de 27 años (debe bloquear).
  - Intentar incorporar esposa con empleado en estado civil "Soltero" (debe bloquear).
  - Probar familiar con documentos ya cargados vs. familiar con documentos faltantes.
  - Probar incorporación de padres (solicitud de partida de nacimiento del empleado).
- [ ] **Pruebas de Flujo Caracas e Historial:**
  - Intentar pasar a `INCORPORADO` sin documento de Caracas (debe bloquear).
  - Subir documento, confirmar cambio de estado, verificar guardado en Expediente y registro en Historial.
- [ ] **Pruebas de Exclusión:** Probar exclusión por divorcio (exige acta + exposición de motivos) y por otro familiar (exige exposición de motivos), pasando a `PENDIENTE_EXCLUSION` y luego a `EXCLUIDO` con documento de Caracas.
- [ ] **Pruebas en Beneficios:** Intentar asignar beneficio a empleado/familiar fuera de HCM o en estado `PENDIENTE` (debe bloquear) y luego con estado `INCORPORADO` (debe permitir).
# Plan de Ejecución Atómico — Atlas (Hydrogen Medium)

> **Alcance:** Plan determinista dividido Tarea por Tarea y Acción por Acción para ser ejecutado por **Hydrogen Medium** sin ambigüedades.
> **Restricción de seguridad:** Prohibido leer o modificar cualquier archivo dentro de `config/`.

---

## TAREA 1: Permisos dinámicos al crear usuario (`usuarios.blade.php`)

### Diagnóstico de causa raíz
1. **Error fatal (`ReferenceError`) en `resources/js/usuarios.js`:**
   - Las funciones `clonarEstadoVacio`, `clonarEstadoCargando` y `clonarEstadoError` se invocan dentro de `pintarPermisosDelRolEnCrear()` (líneas 172, 181 y 189) y `abrirModalPermisosUsuario()` (líneas 205 y 212), **pero nunca fueron importadas** desde `/js/components/modal/estadosModal.js`.
   - Al hacer clic en `#btn-crear-usuario` (línea 433), se llama `pintarPermisosDelRolEnCrear(0)`, lo que lanza `ReferenceError: clonarEstadoVacio is not defined` antes de ejecutar `asegurarPermisosPorRol()` y `modalCrear.abrir(...)`.
   - Al cambiar `#crear_rol_id` (línea 444), se llama `pintarPermisosDelRolEnCrear(evento.target.value)`, lo que lanza `ReferenceError: clonarEstadoCargando is not defined`, impidiendo que los permisos del rol se consulten o rendericen en `#contenedor-permisos-usuario`.
   - Al no renderizarse ningún `input[name="permiso_ids[]"]` dentro de `#contenedor-permisos-usuario`, los botones **"Todos"** (`[data-marcar-permisos="1"]`) y **"Ninguno"** (`[data-marcar-permisos="0"]`) no encuentran checkboxes que modificar.
2. **Falta de refresco de caché, manejo de error y renderizado de iconos Lucide:**
   - `asegurarPermisosPorRol()` guarda caché permanente en memoria (`permisosPorRol`) y, si `/api/roles` falla, deja el `Map` vacío, mostrando erróneamente *"Este rol no tiene permisos asignados todavía"* en lugar de un estado de error.
   - Al insertar nodos con `clonarEstadoVacio` / `clonarEstadoError`, no se invoca `window.lucide?.createIcons({ root: contenedorPermisosCrear })`.
3. **Verificación del backend (ya operativo, sin cambios requeridos):**
   - `GET /api/roles` (`RolesPermisosController::listar` → `UsuariosService::listarRolesConDetalle`) ya devuelve `rol_id`, `rol`, `permisos_count` y `permiso_ids` (array de enteros).
   - `POST /api/usuarios` (`UsuariosController::store` líneas 69–88 → `UsuariosService::crearUsuario` líneas 266–296) ya recibe `permiso_ids` en el payload JSON, los intersecta con los permisos del rol seleccionado y los persiste en `usuario_permisos` mediante `$creado->permisos()->sync($permisosAsignar)`.

---

### Acción 1.1 — Importar helpers de estados de modal en `resources/js/usuarios.js`
- **Archivo exacto:** `resources/js/usuarios.js`
- **Bloque a buscar (líneas 9–11):**
  ```js
  import { crearConfirmadorDialogo } from '/js/components/modal/confirmarAccion.js';
  import { Modal } from '/js/components/modal/Modal.js';
  ```
- **Cambio exacto a aplicar:** Agregar inmediatamente después de la línea de `Modal` la importación de los tres helpers desde `/js/components/modal/estadosModal.js`:
  ```js
  import { crearConfirmadorDialogo } from '/js/components/modal/confirmarAccion.js';
  import {
    clonarEstadoCargando,
    clonarEstadoError,
    clonarEstadoVacio,
  } from '/js/components/modal/estadosModal.js';
  import { Modal } from '/js/components/modal/Modal.js';
  ```
- **Criterio de verificación rápida:** Al abrir `/usuarios` en el navegador y pulsar **Crear**, la consola del navegador no debe mostrar ningún `ReferenceError` y el modal `#modal-crear-usuario` debe abrirse mostrando el estado vacío *"Selecciona un rol para desplegar sus permisos."* con su ícono.

---

### Acción 1.2 — Robustecer la carga de permisos por rol y evitar condiciones de carrera en `resources/js/usuarios.js`
- **Archivo exacto:** `resources/js/usuarios.js`
- **Bloque a buscar (líneas 146–199):** Funciones `asegurarPermisosPorRol` y `pintarPermisosDelRolEnCrear`.
- **Cambio exacto a aplicar:** Reemplazar ambas funciones por la siguiente implementación que:
  1. Permite forzar recarga (`forzar = false`) al abrir el modal de creación para reflejar cambios recientes hechos en `/roles-permisos`.
  2. Retorna `boolean` (`true` si la consulta fue exitosa, `false` si falló) para mostrar `clonarEstadoError` en caso de error de red/servidor.
  3. Verifica que el valor actual de `selectCrearRol.value` siga coincidiendo con `id` tras el `await` para evitar condiciones de carrera si el usuario cambia de rol rápidamente.
  4. Renderiza iconos Lucide dentro de `#contenedor-permisos-usuario` y sincroniza el estado habilitado/deshabilitado de los botones `[data-marcar-permisos]`.

  ```js
  let promesaPermisosPorRol = null;
  const asegurarPermisosPorRol = async (forzar = false) => {
    if (!forzar && permisosPorRol.size > 0) return true;
    if (promesaPermisosPorRol) return promesaPermisosPorRol;

    promesaPermisosPorRol = (async () => {
      const res = await Solicitud.get('/api/roles');
      if (!res.ok || !res.data?.ok || !Array.isArray(res.data.data)) {
        return false;
      }

      const nuevoMapa = new Map();
      res.data.data.forEach((rol) => {
        nuevoMapa.set(Number(rol.rol_id), new Set((rol.permiso_ids || []).map(Number)));
      });
      permisosPorRol = nuevoMapa;
      return true;
    })().finally(() => {
      promesaPermisosPorRol = null;
    });

    return promesaPermisosPorRol;
  };

  const actualizarBotonesMarcarPermisos = (habilitados) => {
    formCrear?.querySelectorAll('[data-marcar-permisos]').forEach((boton) => {
      boton.disabled = !habilitados;
      boton.classList.toggle('opacity-50', !habilitados);
      boton.classList.toggle('cursor-not-allowed', !habilitados);
      boton.classList.toggle('cursor-pointer', habilitados);
    });
  };

  const pintarPermisosDelRolEnCrear = async (rolId) => {
    if (!contenedorPermisosCrear) return;
    const id = Number(rolId || 0);
    if (!id) {
      actualizarBotonesMarcarPermisos(false);
      contenedorPermisosCrear.replaceChildren(
        clonarEstadoVacio({
          icono: 'key-round',
          titulo: 'Selecciona un rol para desplegar sus permisos.',
        })
      );
      contenedorPermisosCrear.firstElementChild?.classList.add('col-span-full');
      window.lucide?.createIcons({ root: contenedorPermisosCrear });
      return;
    }

    actualizarBotonesMarcarPermisos(false);
    contenedorPermisosCrear.replaceChildren(clonarEstadoCargando('Cargando permisos del rol...'));
    contenedorPermisosCrear.firstElementChild?.classList.add('col-span-full');

    const okCarga = await asegurarPermisosPorRol();
    if (Number(selectCrearRol?.value || 0) !== id) return;

    if (!okCarga) {
      contenedorPermisosCrear.replaceChildren(
        clonarEstadoError({
          titulo: 'No se pudieron consultar los permisos del rol',
          mensaje: 'Intenta seleccionar nuevamente el rol o recargar la página.',
        })
      );
      contenedorPermisosCrear.firstElementChild?.classList.add('col-span-full');
      window.lucide?.createIcons({ root: contenedorPermisosCrear });
      return;
    }

    const idsRol = Array.from(permisosPorRol.get(id) || []);

    if (idsRol.length === 0) {
      contenedorPermisosCrear.replaceChildren(
        clonarEstadoVacio({
          icono: 'shield-alert',
          titulo: 'Este rol no tiene permisos asignados todavía.',
        })
      );
      contenedorPermisosCrear.firstElementChild?.classList.add('col-span-full');
      window.lucide?.createIcons({ root: contenedorPermisosCrear });
      return;
    }

    contenedorPermisosCrear.innerHTML = renderGruposPermisos(catalogoPermisos, idsRol, true);
    actualizarBotonesMarcarPermisos(true);
  };
  ```
- **Criterio de verificación rápida:**
  1. Abrir el modal **Crear usuario** y seleccionar un rol con permisos asignados: deben aparecer las tarjetas agrupadas por módulo con todos los checkboxes del rol marcados por defecto (siguiendo el estilo de `roles_permisos.blade.php` vía `tpl-grupo-permisos` y `tpl-item-permiso`).
  2. Cambiar a otro rol: los permisos deben actualizarse inmediatamente.
  3. Pulsar **Ninguno**: todos los checkboxes visibles deben desmarcarse; pulsar **Todos**: todos deben volver a marcarse.

---

### Acción 1.3 — Refrescar caché de roles al abrir el modal de creación y verificar el envío de permisos personalizados en `resources/js/usuarios.js`
- **Archivo exacto:** `resources/js/usuarios.js`
- **Bloque a buscar (líneas 430–455):**
  ```js
  document.getElementById('btn-crear-usuario')?.addEventListener('click', () => {
    formCrear?.reset();
    limpiarAlertaFormulario(formCrear);
    pintarPermisosDelRolEnCrear(0);
    asegurarPermisosPorRol();
    modalCrear.abrir({
      mostrarConfirmar: true,
      textoConfirmar: 'Crear usuario',
      varianteConfirmar: 'green',
      alConfirmar: manejarCrearUsuario,
    });
  });

  selectCrearRol?.addEventListener('change', (evento) => {
    pintarPermisosDelRolEnCrear(evento.target.value);
  });

  formCrear?.addEventListener('click', (evento) => {
    const btn = evento.target.closest('[data-marcar-permisos]');
    if (!btn) return;
    const marcar = btn.dataset.marcarPermisos === '1';
    contenedorPermisosCrear
      ?.querySelectorAll('input[name="permiso_ids[]"]')
      .forEach((chk) => (chk.checked = marcar));
  });
  ```
- **Cambio exacto a aplicar:**
  1. Cambiar `asegurarPermisosPorRol();` por `asegurarPermisosPorRol(true);` para garantizar datos frescos si se editaron roles previamente.
  2. Asegurar en el listener de `[data-marcar-permisos]` que ignore clics cuando el botón esté deshabilitado (`if (!btn || btn.disabled) return;`).
  ```js
  document.getElementById('btn-crear-usuario')?.addEventListener('click', () => {
    formCrear?.reset();
    limpiarAlertaFormulario(formCrear);
    pintarPermisosDelRolEnCrear(0);
    asegurarPermisosPorRol(true);
    modalCrear.abrir({
      mostrarConfirmar: true,
      textoConfirmar: 'Crear usuario',
      varianteConfirmar: 'green',
      alConfirmar: manejarCrearUsuario,
    });
  });

  selectCrearRol?.addEventListener('change', (evento) => {
    pintarPermisosDelRolEnCrear(evento.target.value);
  });

  formCrear?.addEventListener('click', (evento) => {
    const btn = evento.target.closest('[data-marcar-permisos]');
    if (!btn || btn.disabled) return;
    const marcar = btn.dataset.marcarPermisos === '1';
    contenedorPermisosCrear
      ?.querySelectorAll('input[name="permiso_ids[]"]')
      .forEach((chk) => {
        chk.checked = marcar;
      });
  });
  ```
- **Criterio de verificación rápida:**
  1. Crear un usuario seleccionando un rol, desmarcando manualmente 2 permisos y confirmando.
  2. Verificar en la tabla de usuarios que la columna **Permisos** muestra el conteo personalizado exacto (total del rol menos 2).
  3. Abrir la acción **Permisos** de ese usuario recién creado en la tabla: el modal debe abrir sin errores (`clonarEstadoCargando` ya importado) y reflejar exactamente los permisos seleccionados.

---

## TAREA 2: Nivel educativo y documentos opcionales de hijos (`registrar_familiar.blade.php`)

### Diagnóstico y diseño arquitectónico
1. **Selector existente del proyecto:** El proyecto utiliza `@component('components.select', [...])` (controlado por `resources/js/components/select/selectPersonalizado.js`).
2. **Trampa detectada en validación frontend (`resources/js/registrar_familiar.js` línea 112):**
   - Actualmente `InputValidador.requerido("#formulario-registrar-familiar select, #fecha_nacimiento")` marca como obligatorios **todos** los `<select>` del formulario, incluso los opcionales. Debe restringirse a `#formulario-registrar-familiar select[required], #fecha_nacimiento` para que `#nivel_educativo` nunca bloquee el envío cuando esté oculto o vacío.
3. **Documento de estudio y mapeo al Expediente:**
   - En `CatalogosService::recaudosParaFamiliar()`, para `parentesco_id` Hijo (`3`) o Hija (`4`), el tipo de documento de constancia de estudios es **`tipo_documento_id = 6`** (`Constancia de Estudio`), con `'obligatorio' => false`.
   - En `FamiliaresService::registrar()`, los archivos enviados como `documentos[6]` son procesados por `CatalogosService::normalizarArchivosPorTipo()` (que omite silenciosamente entradas sin archivo `UPLOAD_ERR_NO_FILE`, haciéndolo 100% opcional) y guardados por `GestorDocumentos::subir($archivoDoc, 6, $empleadoId, $familiaId)` bajo `DocumentosInces/{Titular}/familiares/{Familiar}/06-constancia-de-estudio/...` en tabla `documentos` con `estatus_documento = 'Vigente'`.
   - En el Expediente (`ExploradorArchivosService::arbolEmpleado()` usado en `/archivos`, `DocumentosController::listarDocumentos()` y `RegistrosFamiliaresController`), todos los registros en `documentos` vinculados al `persona_id` del familiar se muestran automáticamente bajo la carpeta `Familiares → {Nombre Familiar} ({Parentesco}) → Constancia de Estudio`.
   - Para que el nivel educativo (`Primaria`, `Secundaria` o `Universidad`) sea visible de inmediato en el Expediente sin alterar el esquema de tablas, `FamiliaresService::registrar()` prefijará el nombre original del archivo subido en `documentos[6]` con el nivel educativo seleccionado (ej. `Primaria_constancia.pdf`), preservando intacta su extensión y validación MIME.

---

### Acción 2.1 — Agregar el selector condicional de Nivel Educativo en `resources/views/registrar_familiar.blade.php`
- **Archivo exacto:** `resources/views/registrar_familiar.blade.php`
- **Bloque a buscar (líneas 262–274):** Cierre del segundo bloque `data-bloque-tomo-folio` (Folio del Acta) justo antes del `</div>` de cierre de la grilla de datos personales.
  ```blade
            <div data-bloque-tomo-folio>
                @component('components.input', [
                    'label' => 'Folio del Acta',
                    'id' => 'folio',
                    'name' => 'folio',
                    'placeholder' => 'Número de folio',
                    'maxlength' => 6,
                    'leftIcon' => 'file-text',
                    'required' => true,
                ])
                @endcomponent
            </div>
        </div>
  ```
- **Cambio exacto a aplicar:** Insertar inmediatamente después del `</div>` del bloque de `folio` (y antes del `</div>` que cierra `<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">`) el bloque condicional con `@component('components.select', ...)`:
  ```blade
            <div data-bloque-nivel-educativo class="hidden sm:col-span-2">
                @component('components.select', [
                    'label' => 'Nivel educativo (opcional)',
                    'id' => 'nivel_educativo',
                    'name' => 'nivel_educativo',
                    'placeholder' => 'Seleccionar nivel educativo...',
                    'required' => false,
                    'options' => [
                        'Primaria' => 'Primaria',
                        'Secundaria' => 'Secundaria',
                        'Universidad' => 'Universidad',
                        'Ninguno' => 'Ninguno',
                    ],
                ])
                @endcomponent
            </div>
  ```
- **Criterio de verificación rápida:** Al cargar `/empleado/registrar-familiar`, el campo **Nivel educativo (opcional)** inicia oculto y no rompe el layout de 2 columnas. Al inspeccionar el DOM, existe `#nivel_educativo` dentro de `[data-custom-select]` con las 4 opciones exactas (`Primaria`, `Secundaria`, `Universidad`, `Ninguno`) y sin atributo `required`.

---

### Acción 2.2 — Agregar helpers de nivel educativo y filtrado de documento escolar en `resources/js/utils/reglasFamiliar.js`
- **Archivo exacto:** `resources/js/utils/reglasFamiliar.js`
- **Bloque a buscar (líneas 76–99):** Función `sincronizarVisibilidadTomoFolio`.
- **Cambio exacto a aplicar:**
  1. Primero, corregir un detalle de `esParentescoHijo` (líneas 6–10) para que solo retorne `true` cuando efectivamente hay un parentesco seleccionado que corresponda a Hijo/Hija, o agregar una función dedicada `esParentescoHijoSeleccionado(selectParentesco)` que retorne `false` cuando el valor está vacío `""` (así el selector de nivel educativo no aparece hasta que el usuario seleccione explícitamente **Hijo** o **Hija**).
  2. Agregar al final de `resources/js/utils/reglasFamiliar.js` las funciones exportadas `esParentescoHijoSeleccionado`, `sincronizarBloqueNivelEducativo` y `filtrarRecaudosPorNivelEducativo`:

  ```js
  const METADATA_NIVEL_EDUCATIVO = {
    Primaria: {
      etiqueta: "Constancia de Estudio — Primaria",
      motivo: "Opcional · Constancia de estudio o inscripción de educación primaria.",
    },
    Secundaria: {
      etiqueta: "Constancia de Estudio — Secundaria",
      motivo: "Opcional · Constancia de estudio o inscripción de educación secundaria/media.",
    },
    Universidad: {
      etiqueta: "Constancia de Estudio — Universidad",
      motivo: "Opcional · Constancia de estudio o inscripción universitaria (hasta 27 años).",
    },
  };

  // Retorna true únicamente si el usuario seleccionó explícitamente Hijo o Hija.
  export const esParentescoHijoSeleccionado = (selectParentesco) => {
    if (!selectParentesco) return false;
    const valor = String(selectParentesco.value || "").trim();
    if (!valor) return false;
    return esParentescoHijo(selectParentesco);
  };

  // Muestra u oculta el selector de Nivel Educativo solo cuando el parentesco es Hijo o Hija.
  export const sincronizarBloqueNivelEducativo = ({
    selectParentesco,
    bloqueNivelEducativo,
    selectNivelEducativo,
    alOcultar = null,
  }) => {
    const mostrar = esParentescoHijoSeleccionado(selectParentesco);
    bloqueNivelEducativo?.classList.toggle("hidden", !mostrar);

    if (selectNivelEducativo) {
      selectNivelEducativo.required = false;
      selectNivelEducativo.disabled = !mostrar;
      if (!mostrar && selectNivelEducativo.value) {
        selectNivelEducativo.value = "";
        if (typeof alOcultar === "function") alOcultar();
      }
    }

    return mostrar;
  };

  // Filtra/personaliza el recaudo de Constancia de Estudio (tipo_documento_id = 6) según el nivel educativo elegido.
  // Siempre garantiza obligatorio: false. Si es 'Ninguno' o vacío, oculta el campo de documento de estudio.
  export const filtrarRecaudosPorNivelEducativo = (
    listaRecaudos,
    esHijo,
    nivelEducativo,
  ) => {
    const base = Array.isArray(listaRecaudos) ? listaRecaudos : [];
    const sinEstudio = base.filter((rec) => Number(rec.tipo_documento_id) !== 6);

    if (!esHijo) {
      return base;
    }

    const nivel = String(nivelEducativo || "").trim();
    const meta = METADATA_NIVEL_EDUCATIVO[nivel];
    if (!meta) {
      // 'Ninguno' o sin seleccionar: no muestra campo de documento escolar
      return sinEstudio;
    }

    const existente = base.find((rec) => Number(rec.tipo_documento_id) === 6);
    const recaudoEstudio = {
      ...(existente || {
        tipo_documento_id: 6,
        nombre: "Constancia de Estudio",
        grupo: "familiar",
        es_titular: false,
        cargado: false,
      }),
      tipo_documento_id: 6,
      etiqueta: meta.etiqueta,
      motivo: meta.motivo,
      condicion: meta.motivo,
      obligatorio: false,
    };

    return [...sinEstudio, recaudoEstudio];
  };
  ```
- **Criterio de verificación rápida:** Revisar que no haya errores de sintaxis JS y que las tres funciones nuevas queden exportadas limpiamente desde `resources/js/utils/reglasFamiliar.js`.

---

### Acción 2.3 — Conectar el selector de Nivel Educativo y los recaudos dinámicos en `resources/js/registrar_familiar.js`
- **Archivo exacto:** `resources/js/registrar_familiar.js`
- **Bloque 1 a buscar (líneas 11–26):** Importaciones de `selectPersonalizado.js` y `reglasFamiliar.js`.
- **Cambio exacto 1:** Importar `reiniciarSelectPersonalizado` de `/js/components/select/selectPersonalizado.js` y las nuevas funciones `esParentescoHijoSeleccionado`, `filtrarRecaudosPorNivelEducativo`, `sincronizarBloqueNivelEducativo` de `/js/utils/reglasFamiliar.js`:
  ```js
  import {
    inicializarSelectsPersonalizados,
    reiniciarSelectPersonalizado,
  } from "/js/components/select/selectPersonalizado.js";
  ```
  ```js
  import {
    esParentescoHijoSeleccionado,
    filtrarRecaudosPorDiscapacidad,
    filtrarRecaudosPorNivelEducativo,
    sincronizarBloqueNivelEducativo,
    sincronizarPanelDiscapacidad,
    sincronizarReglaCedulaMenor,
    sincronizarVisibilidadTomoFolio,
    validarBloqueDiscapacidadFamiliar,
  } from "/js/utils/reglasFamiliar.js";
  ```
- **Bloque 2 a buscar (líneas 112–114):**
  ```js
    InputValidador.requerido(
      "#formulario-registrar-familiar select, #fecha_nacimiento",
    );
  ```
- **Cambio exacto 2:** Cambiar el selector para que solo valide `<select>` que tengan el atributo `required`:
  ```js
    InputValidador.requerido(
      "#formulario-registrar-familiar select[required], #fecha_nacimiento",
    );
  ```
- **Bloque 3 a buscar (líneas 128–190):** Referencias del DOM, `actualizarRecaudos` y `sincronizarReglasDinamicas`.
- **Cambio exacto 3:**
  1. Agregar referencias:
     ```js
     const bloqueNivelEducativo = document.querySelector("[data-bloque-nivel-educativo]");
     const selectNivelEducativo = document.getElementById("nivel_educativo");
     ```
  2. Dentro de `actualizarRecaudos(parentescoId)`: aplicar `filtrarRecaudosPorNivelEducativo` después de `filtrarRecaudosPorDiscapacidad`:
     ```js
     const actualizarRecaudos = (parentescoId) => {
       if (!contenedorRecaudos) return;
       const base = recaudosPorParentesco[String(parentescoId || "")] || [];
       const tieneDiscapacidad = inputTieneDisc?.value === "1";
       const conDiscapacidad =
         base.length > 0
           ? filtrarRecaudosPorDiscapacidad(
               base,
               tieneDiscapacidad,
               recaudoDiscapacidadBase,
             )
           : [];
       const lista = filtrarRecaudosPorNivelEducativo(
         conDiscapacidad,
         esParentescoHijoSeleccionado(selectParentesco),
         selectNivelEducativo?.value || "",
       );
       contenedorRecaudos.innerHTML = renderRecaudosFamiliar(lista);
       if (Array.isArray(lista) && lista.length > 0) {
         InputValidador.archivo(".atlas-doc-fam-input", { tamanoMaximoMB: 5 });
       }
     };
     ```
  3. Dentro de `sincronizarReglasDinamicas()`: invocar `sincronizarBloqueNivelEducativo`:
     ```js
     sincronizarBloqueNivelEducativo({
       selectParentesco,
       bloqueNivelEducativo,
       selectNivelEducativo,
       alOcultar: () => reiniciarSelectPersonalizado(selectNivelEducativo),
     });
     ```
- **Bloque 4 a buscar (líneas 236–242):** Listeners de `selectParentesco`.
- **Cambio exacto 4:** Agregar el listener `change` para `selectNivelEducativo`:
  ```js
  selectNivelEducativo?.addEventListener("change", () => {
    actualizarRecaudos(selectParentesco?.value);
  });
  ```
- **Bloque 5 a buscar (líneas 304–321):** Listener de `#btn-limpiar-familiar`.
- **Cambio exacto 5:** Asegurar que al limpiar se reinicie `selectNivelEducativo` y se oculte `bloqueNivelEducativo` (ya queda cubierto en `setTimeout(() => { sincronizarReglasDinamicas(); actualizarRecaudos(selectParentesco?.value); }, 0)` si además llamamos `reiniciarSelectPersonalizado(selectNivelEducativo)`).
- **Criterio de verificación rápida:**
  1. Seleccionar parentesco **Madre** o **Cónyuge**: el selector **Nivel educativo** permanece oculto.
  2. Seleccionar parentesco **Hijo** o **Hija**: aparece **Nivel educativo**; por defecto el campo de documento escolar NO aparece.
  3. Elegir `Primaria`, `Secundaria` o `Universidad`: aparece la tarjeta **Constancia de Estudio — {Nivel}** con badge **Opcional** y el input de archivo `documentos[6]`.
  4. Elegir `Ninguno`: desaparece inmediatamente la tarjeta de Constancia de Estudio.
  5. Enviar el formulario con `Primaria` seleccionado **sin adjuntar archivo**: el formulario NO debe bloquearse y debe enviar el POST normalmente.

---

### Acción 2.4 — Procesar `nivel_educativo` de forma estrictamente opcional y etiquetar el documento para el Expediente en `app/Services/FamiliaresService.php`
- **Archivo exacto:** `app/Services/FamiliaresService.php`
- **Bloque a buscar (líneas 145–151 y líneas 218–221):**
  ```php
        $entradaArchivo = $archivos['archivo'] ?? null;
        $documentosPorTipo = CatalogosService::normalizarArchivosPorTipo($archivos);
        $tipoDocumentoId = $input->enteroPositivoONulo('tipo_documento_id');
  ```
  y dentro de la transacción:
  ```php
                foreach ($documentosPorTipo as $tipoDocId => $archivoDoc) {
                    $documentosIds[] = (int) $this->gestorDocumentos->subir($archivoDoc, (int) $tipoDocId, $empleadoId, $familiaId)->documentos_id;
                }
  ```
- **Cambio exacto a aplicar:**
  1. Justo después de `$documentosPorTipo = CatalogosService::normalizarArchivosPorTipo($archivos);`, leer y sanear `nivel_educativo` (sin exigir jamás que venga lleno ni que traiga documento):
     ```php
        $nivelEducativoRaw = trim($input->cadena('nivel_educativo', ''));
        $nivelesValidos = ['Primaria', 'Secundaria', 'Universidad', 'Ninguno'];
        $nivelEducativo = in_array($nivelEducativoRaw, $nivelesValidos, true) ? $nivelEducativoRaw : '';

        if (!$this->esParentescoHijo($parentescoId) || $nivelEducativo === '' || $nivelEducativo === 'Ninguno') {
            unset($documentosPorTipo[6]);
        } elseif (isset($documentosPorTipo[6]) && is_string($documentosPorTipo[6]['name'] ?? null)) {
            $nombreBase = trim((string) $documentosPorTipo[6]['name']);
            if ($nombreBase !== '' && !str_starts_with($nombreBase, $nivelEducativo . '_')) {
                $documentosPorTipo[6]['name'] = $nivelEducativo . '_' . $nombreBase;
            }
        }
     ```
  2. No agregar ninguna validación obligatoria sobre `documentos[6]` ni sobre `nivel_educativo`.
- **Criterio de verificación rápida:**
  1. Registrar un hijo seleccionando `Secundaria` **sin subir archivo**: debe responder HTTP `201` y crear el familiar sin errores.
  2. Registrar un hijo seleccionando `Universidad` **subiendo un PDF** (`constancia.pdf`): debe responder HTTP `201`, guardar el documento en `documentos` con `tipo_documento_id = 6`, `estatus_documento = 'Vigente'` y `nombre_original = 'Universidad_constancia.pdf'`.
  3. Abrir `/archivos` (Explorador de Archivos / Expediente Digital), seleccionar al trabajador titular y expandir `Familiares → {Nombre del Hijo} (Hijo) → Constancia de Estudio`: debe aparecer visible `Universidad_constancia.pdf` con botones **Ver** y **Descargar** funcionales.
  4. Ejecutar `composer check` (PHPUnit + PHPStan nivel 8) y verificar que no haya errores.

---

## TAREA 3: Requisitos de beneficios y limpieza en Tabla Maestra (`[COMPLETADO]`)

### Beneficios activos (`estatus = 1`) vs. desactivados (`estatus = 0`)
- **Activos (`11` registros alineados con `beneficios.txt`):** `1` (Uniformes), `4` (Permisos Remunerados — solo individual), `14` (Comedores), `17` (Motorizados), `19` (Atención Médica Primaria y Ambulancia), `21` (HCM, Vida y Funerarios), `25` (Preescolar INCES), `31` (Plan Vacacional), `32` (Fiesta Navideña), `33` (Suministro de Leche), `34` (Capacitación y Cursos).
- **Desactivados (`26` registros):** IDs `2, 3, 5, 6, 7, 8, 9, 10, 11, 12, 13, 15, 16, 18, 20, 22, 23, 24, 26, 27, 28, 29, 30, 35, 36, 37`.

### Acciones ejecutadas
1. **Migración PostgreSQL (`migrations/20261206165600_alter_tipo_beneficios_estatus.pgsql.sql`):**
   - Agrega columna `estatus SMALLINT NOT NULL DEFAULT 1 CHECK (estatus IN (0, 1))` en `public.tipo_beneficios` y actualiza los 11 activos (`estatus = 1`) y 26 desactivados (`estatus = 0`).
2. **Modelo, Tabla Maestra y Catálogos:**
   - `app/Model/Beneficios/TipoBeneficiosModel.php`: mapea `estatus` (`1`/`0`).
   - `app/Services/TablasMaestrasService.php`: habilita `tiene_activo => true` con `campo_activo => 'estatus'` y `activo_entero => true` para `tipo_beneficios`.
   - `resources/js/templates/tabla_catalogo.js` y `resources/js/catalogo.js`: columna **"Estatus"** en `tabla_maestra.blade.php` mostrando badge **Activo/Inactivo**, filtro por estado y botones **Activar/Desactivar**.
   - `app/Services/CatalogosService.php` y `app/Services/ElegibilidadBeneficiosService.php`: filtran selectores y catálogo por `estatus = 1`.
3. **Motor de Requisitos y Validaciones en Asignación Individual / Carga Masiva:**
   - `app/Services/ElegibilidadBeneficiosService.php`: normalización sin acentos en `esAreaRiesgoOTaller` (ej. `Almacén`) + métodos portables `evaluarElegibilidadIndividual()` y `filtrarPersonasElegiblesCargaMasiva()` para validar edad, parentesco, discapacidad y estatus laboral.
   - `app/Services/BeneficiosService.php`, `app/Controller/RegistroBeneficiosController.php` y `resources/js/registro_beneficios.js`:
     - Bloquea beneficios desactivados (`estatus = 0`) en asignación individual, precarga y carga masiva.
     - Excluye el beneficio `#4` (Permisos Remunerados) de carga masiva (`permite_masivo: false`).
     - Aplica filtros reales de elegibilidad en `generarCargaMasiva()` y `validarYNormalizarSolicitud()`.
     - Ajusta `#21` (HCM) para no exigir Informe Médico en la inclusión inicial.

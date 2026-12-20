@extends('layouts.app')

@section('titulo', 'Ingresos y Postulantes | Atlas')

@push('styles')
    @include('components.datatables_assets')
@endpush

@section('main_class', 'ml-64 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
@php $res = $resumen_ingresos ?? []; @endphp
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    <header class="atlas-bento-card col-span-full xl:col-span-4 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="user-plus" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Captación y Selección <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Módulo de Ingresos</h1>
            <p class="text-sm text-slate-300">Registro de posibles ingresos, asignación a Jefatura, entrevista, carga de títulos/cursos y formalización a empleado.</p>
        </div>
    </div>
    </header>

    <div class="col-span-full xl:col-span-8 grid grid-cols-2 lg:grid-cols-4 gap-4">
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="bar-chart-3" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Total Postulantes</span>
            </div>
            <p id="kpi-ing-total" class="mt-4 text-3xl font-bold">{{ $res['total'] ?? 0 }}</p>
        </div>
    </article>
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-marca text-white shadow-atlas-card">
            <i data-lucide="clock" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">En Espera</span>
            </div>
            <p id="kpi-ing-espera" class="mt-4 text-3xl font-bold text-zinc-900">{{ $res['en_espera'] ?? 0 }}</p>
        </div>
    </article>
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-sky-600 text-white shadow-atlas-card">
            <i data-lucide="layers" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Jefat. / Entrevista</span>
            </div>
            <p id="kpi-ing-entrevista" class="mt-4 text-3xl font-bold text-sky-800">{{ ($res['asignados'] ?? 0) + ($res['entrevista'] ?? 0) }}</p>
        </div>
    </article>
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-green-600 text-white shadow-atlas-card">
            <i data-lucide="layers" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Pend. / Formaliz.</span>
            </div>
            <p id="kpi-ing-formalizados" class="mt-4 text-3xl font-bold text-green-800">{{ ($res['pendientes'] ?? 0) + ($res['formalizados'] ?? 0) }}</p>
        </div>
    </article>
    </div>

    {{-- Columna izquierda: Registro mínimo de posible ingreso --}}
    <section class="col-span-full lg:col-span-4 self-start rounded-2xl bg-white shadow-atlas-card p-6">
        <header class="mb-5">
            <h2 class="text-lg font-semibold text-zinc-900">Registrar Posible Ingreso</h2>
            <p class="text-xs text-zinc-500">Se guarda en estatus inicial <strong>En espera</strong> para su posterior filtrado y asignación.</p>
        </header>

        <form id="form-nuevo-ingreso" class="space-y-4" novalidate>
            @component('components.alerta_formulario') @endcomponent
            @component('components.input', ['label' => 'Primer nombre', 'id' => 'ing_primer_nombre', 'name' => 'primer_nombre', 'required' => true, 'placeholder' => 'Colocar nombre']) @endcomponent
            @component('components.input', ['label' => 'Primer apellido', 'id' => 'ing_primer_apellido', 'name' => 'primer_apellido', 'required' => true, 'placeholder' => 'Colocar apellido']) @endcomponent
            @component('components.input', ['label' => 'Número de teléfono', 'id' => 'ing_telefono', 'name' => 'telefono', 'required' => true, 'placeholder' => '04121234567']) @endcomponent
            @component('components.select', [
                'label' => 'Nivel académico',
                'id' => 'ing_nivel_academico_id',
                'name' => 'nivel_academico_id',
                'required' => true,
                'search' => true,
                'options' => $niveles_academicos ?? [],
            ]) @endcomponent
            @component('components.select', [
                'label' => 'Carrera / Especialidad',
                'id' => 'ing_carrera_id',
                'name' => 'carrera_id',
                'search' => true,
                'placeholder' => 'Opcional / según nivel',
                'options' => ['' => 'No aplica / Sin carrera'] + ($carreras ?? []),
            ]) @endcomponent
            <div>
                <label for="ing_observaciones" class="block text-sm font-medium text-zinc-900 mb-1.5">Observaciones (opcional)</label>
                <textarea id="ing_observaciones" name="observaciones" rows="2" placeholder="Notas del perfil..."
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-zinc-900 focus:border-black focus:outline-none focus:ring-2 focus:ring-black/20"></textarea>
            </div>
            @component('components.boton', [
                'tipo' => 'submit',
                'id' => 'btn-registrar-ingreso',
                'variante' => 'negro',
                'texto' => 'Guardar Posible Ingreso',
                'clasesExtra' => 'sm:w-full',
            ]) @endcomponent
        </form>
</section>

    {{-- Columna derecha: Tabla de postulantes con checkboxes y acciones por lote --}}
    @component('components.contenedor_tabla', [
        'colSpan' => 'col-span-full lg:col-span-8',
        'idTitulo' => 'titulo-tabla-ingresos',
        'icono' => 'user-search',
        'titulo' => 'Banco de Postulantes <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Filtra por nivel, carrera, estatus o fechas. Marca checkboxes para asignar lotes a Jefatura o aprobar entrevistas.',
        'tablaId' => 'tabla-ingresos',
    ])
        @slot('acciones')
            @component('components.dropdown_opciones', [
                'id' => 'opciones-ingresos',
                'variante' => 'negro',
            ])
                <button type="button" id="btn-lote-asignar-jefatura" role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 cursor-pointer">
                    <i data-lucide="send" class="h-4 w-4 text-marca"></i><span>Asignar seleccionados a Jefatura</span>
                </button>
                <button type="button" id="btn-lote-aprobar-entrevista" role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-green-800 hover:bg-green-50 cursor-pointer">
                    <i data-lucide="check-check" class="h-4 w-4 text-green-700"></i><span>Seleccionar (aprobar entrevista)</span>
                </button>
                <button type="button" id="btn-lote-rechazar-entrevista" role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-red-700 hover:bg-red-50 cursor-pointer">
                    <i data-lucide="x-circle" class="h-4 w-4 text-red-600"></i><span>Rechazar (entrevista)</span>
                </button>
                <a href="/ingresos/jefatura" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-sm font-medium text-zinc-900 hover:bg-slate-50">
                    <i data-lucide="user-check" class="h-4 w-4 text-zinc-600"></i><span>Ir a Vista Jefatura</span>
                </a>
                <a href="/movimientos/historial" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-sm font-medium text-zinc-900 hover:bg-slate-50">
                    <i data-lucide="history" class="h-4 w-4 text-zinc-600"></i><span>Historial General</span>
                </a>
            @endcomponent
        @endslot

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 mb-4">
            @component('components.select', [
                'id' => 'filtro-ing-nivel', 'name' => 'nivel_academico_id', 'label' => 'Nivel académico', 'selected' => 'todos', 'search' => true,
                'options' => ['todos' => 'Todos los niveles'] + ($niveles_academicos ?? []),
            ]) @endcomponent
            @component('components.select', [
                'id' => 'filtro-ing-carrera', 'name' => 'carrera_id', 'label' => 'Carrera / Especialidad', 'selected' => 'todos', 'search' => true,
                'options' => ['todos' => 'Todas las carreras'] + ($carreras ?? []),
            ]) @endcomponent
            @component('components.select', [
                'id' => 'filtro-ing-estatus', 'name' => 'estatus', 'label' => 'Estatus', 'selected' => 'todos',
                'options' => [
                    'todos' => 'Todos',
                    'EN_ESPERA' => 'En espera',
                    'ASIGNADO_JEFATURA' => 'En revisión Jefatura',
                    'ENTREVISTA' => 'Entrevista',
                    'SELECCIONADO' => 'Seleccionado',
                    'PENDIENTE' => 'Pendiente (Contrato)',
                    'FORMALIZADO' => 'Formalizado',
                    'RECHAZADO' => 'Rechazado',
                ],
            ]) @endcomponent
            @php
                $opcionesJefaturaFiltro = ['todos' => 'Todas las jefaturas'];
                foreach (($usuarios_jefatura ?? []) as $jItem) {
                    $opcionesJefaturaFiltro[(string) ($jItem['value'] ?? '')] = (string) ($jItem['label'] ?? '');
                }
            @endphp
            @component('components.select', [
                'id' => 'filtro-ing-jefatura', 'name' => 'usuario_jefatura_id', 'label' => 'Jefatura asignada', 'selected' => 'todos',
                'options' => $opcionesJefaturaFiltro,
            ]) @endcomponent
            <div class="space-y-1.5">
                <label for="filtro-ing-inicio" class="block text-sm font-medium text-zinc-900">Fecha desde</label>
                <div class="relative">
                    <input id="filtro-ing-inicio" type="text" placeholder="dd-mm-yyyy" autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white" />
                    <input type="hidden" id="filtro-ing-inicio-iso" />
                </div>
            </div>
            <div class="space-y-1.5">
                <label for="filtro-ing-fin" class="block text-sm font-medium text-zinc-900">Fecha hasta</label>
                <div class="relative">
                    <input id="filtro-ing-fin" type="text" placeholder="dd-mm-yyyy" autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white" />
                    <input type="hidden" id="filtro-ing-fin-iso" />
                </div>
            </div>
        </div>

        <table id="tabla-ingresos" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th class="w-8"><input type="checkbox" id="chk-ing-todos" class="h-4 w-4 rounded border-slate-300" aria-label="Seleccionar todos"></th>
                    <th>Postulante</th>
                    <th>Nivel / Carrera</th>
                    <th>Jefatura</th>
                    <th class="text-center">Estatus</th>
                    <th>Registro</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    @endcomponent
</div>

{{-- Modal 1: Asignar a Jefatura --}}
@component('components.modal', [
    'id' => 'modal-asignar-jefatura',
    'titulo' => 'Asignar Candidatos a Jefatura',
    'tamano' => 'md',
    'mostrarPie' => false,
])
    <form id="form-asignar-jefatura" class="space-y-4" novalidate>
        @component('components.alerta_formulario') @endcomponent
        <p id="lbl-asignar-cantidad" class="rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2.5 text-xs font-medium text-sky-900">0 candidato(s) seleccionados.</p>
        @component('components.select', [
            'label' => 'Usuario con rol Jefatura',
            'id' => 'asig_usuario_jefatura_id',
            'name' => 'usuario_jefatura_id',
            'required' => true,
            'search' => true,
            'options' => $usuarios_jefatura ?? [],
        ]) @endcomponent
        <div>
            <label for="asig_observaciones" class="block text-sm font-medium text-zinc-900 mb-1.5">Nota para la Jefatura (opcional)</label>
            <textarea id="asig_observaciones" name="observaciones" rows="2" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-zinc-900"></textarea>
        </div>
        <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-200">
            @component('components.boton', ['tipo' => 'button', 'id' => 'btn-cancelar-asig', 'variante' => 'red', 'texto' => 'Cancelar']) @endcomponent
            @component('components.boton', ['tipo' => 'submit', 'id' => 'btn-confirmar-asig', 'variante' => 'negro', 'texto' => 'Asignar a Jefatura']) @endcomponent
        </div>
    </form>
@endcomponent

{{-- Modal 2: Carga múltiple de Expediente (Títulos, Cursos y Recaudos Base) --}}
@component('components.modal', [
    'id' => 'modal-expediente-postulante',
    'titulo' => 'Cargar Expediente del Seleccionado',
    'subtitulo' => 'Al completar todos los títulos y recaudos obligatorios, pasará a estatus Pendiente.',
    'tamano' => 'lg',
    'mostrarPie' => false,
])
    <form id="form-expediente-postulante" enctype="multipart/form-data" class="space-y-5" novalidate>
        @component('components.alerta_formulario') @endcomponent
        <input type="hidden" id="exp_postulante_id" value="">
        <div id="exp-contenedor-dinamico" class="space-y-4"></div>

        <fieldset class="rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
            <div class="flex items-center justify-between">
                <legend class="text-xs font-bold uppercase tracking-wider text-zinc-600">Cursos y Certificaciones (dinámico)</legend>
                <button type="button" id="btn-agregar-curso" class="inline-flex items-center gap-1 rounded-lg bg-zinc-900 px-2.5 py-1 text-xs font-semibold text-white hover:bg-zinc-800 cursor-pointer">
                    <i data-lucide="plus" class="h-3.5 w-3.5"></i><span>Agregar otro curso</span>
                </button>
            </div>
            <div id="exp-cursos-cargados" class="space-y-1.5"></div>
            <div id="exp-lista-cursos-nuevos" class="space-y-2.5"></div>
        </fieldset>

        <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-200">
            @component('components.boton', ['tipo' => 'button', 'id' => 'btn-cancelar-exp', 'variante' => 'red', 'texto' => 'Cerrar']) @endcomponent
            @component('components.boton', ['tipo' => 'submit', 'id' => 'btn-guardar-exp', 'variante' => 'negro', 'texto' => 'Guardar Documentos']) @endcomponent
        </div>
    </form>
@endcomponent

{{-- Modal 3: Formalización a Empleado (Notificación + Contrato) --}}
@component('components.modal', [
    'id' => 'modal-formalizar-ingreso',
    'titulo' => 'Formalizar Ingreso a Empleado',
    'subtitulo' => 'Entrará a la tabla de empleados en estatus En espera para completar su ficha definitiva.',
    'tamano' => 'lg',
    'mostrarPie' => false,
])
    <form id="form-formalizar-ingreso" enctype="multipart/form-data" class="space-y-4" novalidate>
        @component('components.alerta_formulario') @endcomponent
        <input type="hidden" id="form_postulante_id" value="">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @component('components.select', ['label' => 'Nacionalidad', 'id' => 'f_nac', 'name' => 'nacionalidad', 'selected' => 'V', 'options' => ['V' => 'V - Venezolano', 'E' => 'E - Extranjero']]) @endcomponent
            @component('components.input', ['label' => 'Cédula', 'id' => 'f_cedula', 'name' => 'cedula', 'type' => 'number', 'required' => true]) @endcomponent
            @component('components.input', ['label' => 'Segundo nombre', 'id' => 'f_snom', 'name' => 'segundo_nombre']) @endcomponent
            @component('components.input', ['label' => 'Segundo apellido', 'id' => 'f_sape', 'name' => 'segundo_apellido']) @endcomponent
            @component('components.select', ['label' => 'Género', 'id' => 'f_genero', 'name' => 'genero', 'options' => $generos ?? ['Masculino' => 'Masculino', 'Femenino' => 'Femenino']]) @endcomponent
            <div class="space-y-1.5">
                <label for="f_fecha_nac" class="block text-sm font-medium text-zinc-900">Fecha de nacimiento</label>
                <div class="relative">
                    <input id="f_fecha_nac" type="text" placeholder="dd-mm-yyyy" autocomplete="off" required class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm" />
                    <input type="hidden" id="f_fecha_nac_iso" name="fecha_nacimiento" />
                </div>
            </div>
            @component('components.select', ['label' => 'Dependencia / Sede', 'id' => 'f_dependencia_id', 'name' => 'dependencia_id', 'search' => true, 'required' => true, 'options' => $dependencias ?? []]) @endcomponent
            @component('components.select', ['label' => 'Departamento', 'id' => 'f_departamento_id', 'name' => 'departamento_id', 'search' => true, 'required' => true, 'options' => $departamentos ?? []]) @endcomponent
            @component('components.select', ['label' => 'Cargo', 'id' => 'f_cargo_id', 'name' => 'cargo_id', 'search' => true, 'required' => true, 'options' => $cargos ?? []]) @endcomponent
            @component('components.select', ['label' => 'Estatus laboral', 'id' => 'f_estatus_id', 'name' => 'estatus_id', 'selected' => '1', 'options' => $estatus_laboral ?? []]) @endcomponent
            @component('components.input', ['label' => 'N° de Contrato', 'id' => 'f_num_contrato', 'name' => 'numero_contrato', 'required' => true]) @endcomponent
            @component('components.input', ['label' => 'Tiempo de Contrato', 'id' => 'f_tiempo_contrato', 'name' => 'tiempo_contrato', 'value' => 'Tiempo Indeterminado', 'required' => true]) @endcomponent
            <div class="space-y-1.5">
                <label for="f_fecha_ingreso" class="block text-sm font-medium text-zinc-900">Fecha de ingreso</label>
                <div class="relative">
                    <input id="f_fecha_ingreso" type="text" placeholder="dd-mm-yyyy" autocomplete="off" required class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm" />
                    <input type="hidden" id="f_fecha_ingreso_iso" name="fecha_ingreso" />
                </div>
            </div>
            @component('components.select', ['label' => 'Estado Civil', 'id' => 'f_estado_civil_id', 'name' => 'estado_civil_id', 'options' => $estados_civiles ?? []]) @endcomponent
        </div>

        <fieldset class="rounded-2xl border border-green-200 bg-green-50 p-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
            <legend class="px-2 text-xs font-bold uppercase tracking-wider text-green-800">Documentos Obligatorios de Formalización</legend>
            @component('components.file', ['label' => 'Notificación de Ingreso *', 'id' => 'f_notificacion', 'name' => 'notificacion', 'required' => true]) @endcomponent
            @component('components.file', ['label' => 'Contrato Laboral Firmado *', 'id' => 'f_contrato', 'name' => 'contrato', 'required' => true]) @endcomponent
        </fieldset>

        <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-200">
            @component('components.boton', ['tipo' => 'button', 'id' => 'btn-cancelar-form-ing', 'variante' => 'red', 'texto' => 'Cancelar']) @endcomponent
            @component('components.boton', ['tipo' => 'submit', 'id' => 'btn-confirmar-form-ing', 'variante' => 'green', 'texto' => 'Promover a Empleado (En espera)']) @endcomponent
        </div>
    </form>
@endcomponent

@component('components.modal', ['id' => 'modal-historial-movimientos', 'titulo' => 'Historial de Movimientos', 'tamano' => 'lg']) @endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/ingresos.js"></script>
@endpush

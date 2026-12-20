@extends('layouts.app')

@section('titulo', 'Detalles de Ausencias | Atlas')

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
<div class="grid grid-cols-1 md:grid-cols-12 gap-5 sm:gap-6 atlas-vista-entrada">

    {{-- Card 1 (Bento Hero Oscura): Cabecera Detalle de Ausencias --}}
    <header class="atlas-bento-card col-span-full lg:col-span-6 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="calendar-off" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2.5">
            <div class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-medium text-zinc-200">
                <span>Permisos y Reposos Médicos <span class="text-red-400 font-bold">INCES</span></span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Detalles de Ausencias <span class="text-red-600">INCES</span></h1>
            <p class="text-sm text-slate-300 max-w-2xl">
                Consulta detallada por trabajador, criterios organizativos, cargas familiares y trazabilidad completa de prórrogas
            </p>
        </div>
    </div>
    </header>

    {{-- Card 2 (Bento Marca): Trabajadores y Ausencias --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="users" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
        <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-marca-100">Trabajadores con Ausencias</span>
        </div>
        <div class="mt-4">
            <p id="resumen-aus-det-empleados" class="text-3xl font-bold tracking-tight">{{ $resumen_ausencias['total_empleados'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-marca-100">
                <span id="resumen-aus-det-total">{{ $resumen_ausencias['total_ausencias'] ?? 0 }}</span> registros históricos totales
            </p>
        </div>
    </div>
    </article>

    {{-- Card 3 (Bento Blanca con Acento Yellow/Sky): Desglose Familiar y Reposos --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-yellow-600 text-white shadow-atlas-card">
            <i data-lucide="heart-handshake" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
        <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-zinc-500">Por Familiar / Reposos</span>
        </div>
        <div class="mt-4">
            <p id="resumen-aus-det-familiar" class="text-3xl font-bold tracking-tight text-zinc-900">{{ $resumen_ausencias['total_por_familiar'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-zinc-500">
                <span id="resumen-aus-det-permisos">{{ $resumen_ausencias['total_permisos'] ?? 0 }}</span> permisos ·
                <span id="resumen-aus-det-reposos">{{ $resumen_ausencias['total_reposos'] ?? 0 }}</span> reposos
            </p>
        </div>
    </div>
    </article>

    {{-- Tabla General Desplegable de Detalles de Ausencias --}}
    @component('components.contenedor_tabla', [
        'idTitulo' => 'titulo-tabla-detalles-ausencias',
        'icono' => 'calendar-clock',
        'iconoClase' => 'rounded-xl bg-marca-100 text-marca-800',
        'titulo' => 'Historial Detallado de Ausencias <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Despliega cada trabajador para revisar todos sus permisos, reposos, prórrogas y vinculación con familiares.',
    ])
        @slot('acciones')
            @component('components.dropdown_opciones', [
                'id' => 'opciones-detalles-ausencias',
            ])
                <a
                    href="/ausencia"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors"
                >
                    <i data-lucide="arrow-left" class="h-4 w-4 text-zinc-700 shrink-0" aria-hidden="true"></i>
                    <span>Volver a Permisos y Reposos</span>
                </a>
            @endcomponent
        @endslot
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            <div>
                @component('components.select', [
                    'id' => 'filtro-aus-det-tipo',
                    'name' => 'filtro_aus_det_tipo',
                    'label' => 'Tipo de ausencia',
                    'placeholder' => 'Todos los tipos',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todos los tipos',
                        'Permiso' => 'Permiso',
                        'Reposo' => 'Reposo',
                    ],
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-aus-det-por-familiar',
                    'name' => 'filtro_aus_det_por_familiar',
                    'label' => '¿Por familiar?',
                    'placeholder' => 'Todos (titular y familiar)',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todos (titular y familiar)',
                        'titular' => 'Solo trabajador titular',
                        'familiar' => 'Por familiar',
                    ],
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-aus-det-parentesco',
                    'name' => 'filtro_aus_det_parentesco',
                    'label' => 'Parentesco familiar',
                    'placeholder' => 'Todos los parentescos',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los parentescos'] + ($tipos_parentesco ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-aus-det-tppermiso',
                    'name' => 'filtro_aus_det_tppermiso',
                    'label' => 'Categoría de permiso',
                    'placeholder' => 'Todos los permisos',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los permisos'] + ($tipos_permiso ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-aus-det-tpreposo',
                    'name' => 'filtro_aus_det_tpreposo',
                    'label' => 'Tipo de reposo',
                    'placeholder' => 'Todos los reposos',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los reposos'] + ($tipos_reposo ?? []),
                ])
                @endcomponent
            </div>

            <div class="space-y-1.5">
                <label for="filtro-aus-det-fecha-inicio" class="block text-sm font-medium text-zinc-900">Fecha inicio</label>
                <div class="relative">
                    <input
                        id="filtro-aus-det-fecha-inicio"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                    />
                    <input type="hidden" id="filtro-aus-det-fecha-inicio-iso" />
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="filtro-aus-det-fecha-fin" class="block text-sm font-medium text-zinc-900">Fecha fin</label>
                <div class="relative">
                    <input
                        id="filtro-aus-det-fecha-fin"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                    />
                    <input type="hidden" id="filtro-aus-det-fecha-fin-iso" />
                </div>
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-aus-det-cargo',
                    'name' => 'filtro_aus_det_cargo',
                    'label' => 'Cargo',
                    'placeholder' => 'Todos los cargos',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los cargos'] + ($cargos ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-aus-det-departamento',
                    'name' => 'filtro_aus_det_departamento',
                    'label' => 'Departamento',
                    'placeholder' => 'Todos los departamentos',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los departamentos'] + ($departamentos ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-aus-det-dependencia',
                    'name' => 'filtro_aus_det_dependencia',
                    'label' => 'Dependencia',
                    'placeholder' => 'Todas las dependencias',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todas las dependencias'] + ($dependencias ?? []),
                ])
                @endcomponent
            </div>
        </div>

        <table id="tabla-detalles-ausencias" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th class="w-10"></th>
                    <th>Trabajador</th>
                    <th>Cédula</th>
                    <th>Cargo y Depto</th>
                    <th class="text-center">Permisos</th>
                    <th class="text-center">Reposos</th>
                    <th class="text-center">Por Familiar</th>
                    <th class="text-center">Días Totales</th>
                    <th>Última Culminación</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent
</div>

@component('components.modal_detalle', [
    'id' => 'modal-historial-ausencia-detalle',
    'titulo' => 'Historial',
    'subtitulo' => 'Trazabilidad cronológica completa del permiso o reposo seleccionado.',
    'tamano' => 'xl',
    'textoCancelar' => 'Cerrar',
])
    <div id="contenido-modal-historial-ausencia" class="space-y-3"></div>
@endcomponent
@endsection

@push('scripts')
<script type="module" src="/js/detalles_ausencias.js"></script>
@endpush

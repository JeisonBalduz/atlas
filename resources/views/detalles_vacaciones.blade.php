@extends('layouts.app')

@section('titulo', 'Detalles de Vacaciones | Atlas')

@push('styles')
    @include('components.datatables_assets')
@endpush

@section('main_class', 'ml-20 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6 bg-slate-50')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
@php
    $aniosOpciones = ['todos' => 'Todos los años'];
    foreach (($anios_disponibles ?? []) as $anioItem) {
        $aniosOpciones[(string) $anioItem] = (string) $anioItem;
    }
    $resumenInicial = $resumen_detalles ?? [
        'total_periodos' => 0,
        'total_colectivas' => 0,
        'total_pendientes' => 0,
    ];
@endphp
<div class="grid grid-cols-1 md:grid-cols-12 gap-5 sm:gap-6">

    {{-- Card Negro Bento Hero Oscura --}}
    <header class="col-span-full lg:col-span-6 rounded-3xl border border-zinc-900 bg-zinc-950 p-6 sm:p-7 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between gap-4">
        <div class="space-y-2.5">
            <div class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-medium text-zinc-200">
                <span>Vacaciones Generales y Colectivas <span class="text-red-600 font-bold">INCES</span></span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Detalles de Vacaciones <span class="text-red-600">INCES</span></h1>
            <p class="text-sm text-zinc-400 max-w-2xl">
                Supervisa todos los períodos vacacionales, vacaciones colectivas anuales y el historial individual por trabajador
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="/vacaciones"
                class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-zinc-900 shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-slate-100 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-zinc-950">
                <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Volver a Solicitudes</span>
            </a>
        </div>
    </header>

    {{-- Métrica 1: Períodos Registrados --}}
    <article class="col-span-full sm:col-span-6 lg:col-span-3 rounded-3xl border border-marca bg-marca p-6 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
        <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-marca-100">Períodos Generados</span>
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-marca-800 text-white">
                <i data-lucide="calendar-range" class="h-5 w-5" aria-hidden="true"></i>
            </span>
        </div>
        <div class="mt-4">
            <p id="resumen-detalles-total" class="text-3xl font-bold tracking-tight">{{ $resumenInicial['total_periodos'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-marca-100">Registros individuales y colectivos</p>
        </div>
    </article>

    {{-- Métrica 2: Colectivas y Saldo Pendiente --}}
    <article class="col-span-full sm:col-span-6 lg:col-span-3 rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
        <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-zinc-500">Períodos Colectivos</span>
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-100 text-sky-700">
                <i data-lucide="users" class="h-5 w-5" aria-hidden="true"></i>
            </span>
        </div>
        <div class="mt-4">
            <p id="resumen-detalles-colectivas" class="text-3xl font-bold tracking-tight text-zinc-900">{{ $resumenInicial['total_colectivas'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-zinc-500">
                <span id="resumen-detalles-pendientes">{{ $resumenInicial['total_pendientes'] ?? 0 }}</span> períodos en estado pendiente
            </p>
        </div>
    </article>

    {{-- Tabla General de Detalles de Vacaciones --}}
    @component('components.contenedor_tabla', [
        'idTitulo' => 'titulo-tabla-detalles-vacaciones',
        'icono' => 'calendar-check-2',
        'iconoClase' => 'rounded-xl bg-marca-100 text-marca-800',
        'titulo' => 'Vacaciones y Colectivas <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Filtra por año, cédula o nombre y pulsa Ver para consultar el historial vertical individual',
    ])
        @slot('acciones')
            <button
                type="button"
                id="btn-abrir-historial-vacaciones"
                class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-marca px-4 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
            >
                <i data-lucide="history" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Historial Individual</span>
            </button>
        @endslot

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            <div>
                @component('components.select', [
                    'id' => 'filtro-anio-vacaciones',
                    'name' => 'filtro_anio_vacaciones',
                    'label' => 'Filtrar por Año',
                    'placeholder' => 'Todos los años',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => $aniosOpciones,
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-modalidad-vacaciones',
                    'name' => 'filtro_modalidad_vacaciones',
                    'label' => 'Modalidad',
                    'placeholder' => 'Todas las modalidades',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todas las modalidades',
                        'individual' => 'Individual',
                        'colectiva' => 'Colectiva',
                        'semana_santa' => 'Semana Santa',
                    ],
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-cargo-vacaciones',
                    'name' => 'filtro_cargo_vacaciones',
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
                    'id' => 'filtro-departamento-vacaciones',
                    'name' => 'filtro_departamento_vacaciones',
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
                    'id' => 'filtro-dependencia-vacaciones',
                    'name' => 'filtro_dependencia_vacaciones',
                    'label' => 'Dependencia',
                    'placeholder' => 'Todas las dependencias',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todas las dependencias'] + ($dependencias ?? []),
                ])
                @endcomponent
            </div>
        </div>

        <table id="tabla-detalles-vacaciones" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th class="w-10"></th>
                    <th>Trabajador</th>
                    <th>Cédula</th>
                    <th>Cargo y Depto</th>
                    <th class="text-center">Períodos</th>
                    <th class="text-center">Corresp.</th>
                    <th class="text-center">Disfrutados</th>
                    <th class="text-center">Pendientes</th>
                    <th class="text-center">Estatus</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent
</div>

{{-- Modal Grande para Consulta de Historial Individual --}}
@component('components.modal', [
    'id' => 'modal-historial-empleado-vacaciones',
    'titulo' => 'Historial Individual de Vacaciones',
    'subtitulo' => 'Selecciona un trabajador por cédula o nombre para ver su expediente vacacional completo',
    'tamano' => 'xl',
    'textoCerrar' => 'Cerrar',
])
    <div class="space-y-5">
        <div>
            @component('components.select', [
                'id' => 'select-historial-empleado',
                'name' => 'select_historial_empleado',
                'label' => 'Buscar trabajador por cédula o nombre',
                'placeholder' => 'Escribe cédula o nombre completo...',
                'search' => true,
                'remoteUrl' => '/api/select/empleados?incluir_pendientes=1',
                'options' => [],
            ])
            @endcomponent
        </div>

        <div id="historial-vac-estado-vacio" class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-10 text-center">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-marca-100 text-marca-800">
                <i data-lucide="user-search" class="h-6 w-6" aria-hidden="true"></i>
            </div>
            <p class="text-sm font-semibold text-zinc-900">Ningún trabajador seleccionado</p>
            <p class="mt-1 text-xs text-zinc-500">Utiliza el buscador superior para desplegar el perfil y los años vacacionales del empleado</p>
        </div>

        <div id="historial-vac-cargando" class="hidden py-8 text-center text-sm text-zinc-500">
            Consultando ficha e historial de vacaciones...
        </div>

        <div id="historial-vac-contenido" class="hidden space-y-5">
            @component('components.perfil_trabajador_card', [
                'prefijo' => 'historial-vac',
                'oculto' => false,
            ])
            @endcomponent

            <section class="space-y-3">
                <header class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="text-sm font-semibold uppercase tracking-wider text-zinc-700">Historial Vertical por Año</h4>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span id="historial-vac-resumen-totales" class="text-xs font-medium text-zinc-500"></span>
                        @component('components.boton_refrescar_tabla', [
                            'id' => 'btn-refrescar-historial-vacaciones',
                            'titulo' => 'Refrescar historial del trabajador',
                        ])
                        @endcomponent
                    </div>
                </header>

                <ul id="lista-historial-anual-vacaciones" class="space-y-3"></ul>
            </section>

            <section class="space-y-3">
                <header class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="text-sm font-semibold uppercase tracking-wider text-zinc-700">Solicitudes de Vacaciones Registradas</h4>
                    <span id="historial-vac-resumen-solicitudes" class="text-xs font-medium text-zinc-500"></span>
                </header>

                <ul id="lista-historial-solicitudes-vacaciones" class="space-y-2.5"></ul>
            </section>
        </div>
    </div>
@endcomponent
@endsection

@push('scripts')
<script type="module" src="/js/detalles_vacaciones.js"></script>
@endpush

@extends('layouts.app')

@section('titulo', 'Detalles de Beneficios | Atlas')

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

    {{-- Card 1 (Bento Hero Oscura): Cabecera Detalles de Beneficios --}}
    <header class="atlas-bento-card col-span-full lg:col-span-6 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="gift" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2.5">
            <div class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-medium text-zinc-200">
                <span>Bienestar Social <span class="text-red-400 font-bold">INCES</span></span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">Detalles de Beneficios <span class="text-red-600">INCES</span></h1>
            <p class="text-sm text-slate-300 max-w-2xl">
                Supervisa los beneficios otorgados por trabajador titular y su carga familiar, filtrados por tipo, parentesco, estatus y unidad
            </p>
        </div>
    </div>
    </header>

    {{-- Card 2 (Bento Marca): Trabajadores y Beneficios --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="award" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
        <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-marca-100">Titulares Beneficiados</span>
        </div>
        <div class="mt-4">
            <p id="resumen-ben-det-empleados" class="text-3xl font-bold tracking-tight">{{ $resumen_beneficios['total_empleados'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-marca-100">
                <span id="resumen-ben-det-total">{{ $resumen_beneficios['total_beneficios'] ?? 0 }}</span> asignaciones totales
            </p>
        </div>
    </div>
    </article>

    {{-- Card 3 (Bento Blanca con Acento Verde): Propios vs Familiares y Estatus --}}
    <article class="atlas-bento-card col-span-full sm:col-span-6 lg:col-span-3 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-green-600 text-white shadow-atlas-card">
            <i data-lucide="users" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
        <div class="flex items-center justify-between">
            <span class="text-sm font-medium text-zinc-500">Propios / Familiares</span>
        </div>
        <div class="mt-4">
            <p id="resumen-ben-det-aprobados" class="text-3xl font-bold tracking-tight text-zinc-900">{{ $resumen_beneficios['total_aprobados'] ?? 0 }}</p>
            <p class="mt-1 text-xs text-zinc-500">
                aprobados · <span id="resumen-ben-det-propios">{{ $resumen_beneficios['total_propios'] ?? 0 }}</span> propios ·
                <span id="resumen-ben-det-familiares">{{ $resumen_beneficios['total_familiares'] ?? 0 }}</span> familiares
            </p>
        </div>
    </div>
    </article>

    {{-- Tabla General Desplegable de Detalles de Beneficios --}}
    @component('components.contenedor_tabla', [
        'idTitulo' => 'titulo-tabla-detalles-beneficios',
        'icono' => 'list-checks',
        'iconoClase' => 'rounded-xl bg-marca-100 text-marca-800',
        'titulo' => 'Historial Detallado de Beneficios <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Despliega cada empleado titular para visualizar todos los beneficios asignados a su ficha y cargas familiares.',
    ])
        @slot('acciones')
            <div id="contenedor-dropdown-opciones-detalles-beneficios" class="relative z-40 w-full sm:w-auto">
                <button
                    type="button"
                    id="btn-dropdown-opciones-detalles-beneficios"
                    aria-haspopup="menu"
                    aria-expanded="false"
                    class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-marca px-4 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
                >
                    <i data-lucide="sliders-horizontal" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span>Opciones</span>
                    <i data-lucide="chevron-down" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                </button>

                <div
                    id="menu-dropdown-opciones-detalles-beneficios"
                    role="menu"
                    class="hidden absolute right-0 mt-2 w-64 origin-top-right rounded-xl border border-slate-200 bg-white py-1.5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] z-50"
                >
                    <a
                        href="/beneficios"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors"
                    >
                        <i data-lucide="arrow-left" class="h-4 w-4 text-zinc-700 shrink-0" aria-hidden="true"></i>
                        <span>Volver a Asignar Beneficios</span>
                    </a>
                </div>
            </div>
        @endslot
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
            <div>
                @component('components.select', [
                    'id' => 'filtro-ben-det-beneficio',
                    'name' => 'filtro_ben_det_beneficio',
                    'label' => 'Tipo de beneficio',
                    'placeholder' => 'Todos los beneficios',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los beneficios'] + ($tipos_beneficio ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-ben-det-parentesco',
                    'name' => 'filtro_ben_det_parentesco',
                    'label' => 'Parentesco / Destinatario',
                    'placeholder' => 'Todos los destinatarios',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los destinatarios', 'titular' => 'Empleado Titular'] + ($tipos_parentesco ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-ben-det-estatus',
                    'name' => 'filtro_ben_det_estatus',
                    'label' => 'Estatus',
                    'placeholder' => 'Todos los estatus',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todos los estatus',
                        'Aprobado' => 'Aprobado',
                        'Pendiente' => 'Pendiente',
                        'Negado' => 'Negado',
                    ],
                ])
                @endcomponent
            </div>

            <div class="space-y-1.5">
                <label for="filtro-ben-det-fecha-inicio" class="block text-sm font-medium text-zinc-900">Fecha inicio</label>
                <div class="relative">
                    <input
                        id="filtro-ben-det-fecha-inicio"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                    />
                    <input type="hidden" id="filtro-ben-det-fecha-inicio-iso" />
                </div>
            </div>

            <div class="space-y-1.5">
                <label for="filtro-ben-det-fecha-fin" class="block text-sm font-medium text-zinc-900">Fecha fin</label>
                <div class="relative">
                    <input
                        id="filtro-ben-det-fecha-fin"
                        type="text"
                        placeholder="Fecha"
                        autocomplete="off"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none transition duration-200 focus:border-black focus:bg-white"
                    />
                    <input type="hidden" id="filtro-ben-det-fecha-fin-iso" />
                </div>
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-ben-det-cargo',
                    'name' => 'filtro_ben_det_cargo',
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
                    'id' => 'filtro-ben-det-departamento',
                    'name' => 'filtro_ben_det_departamento',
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
                    'id' => 'filtro-ben-det-dependencia',
                    'name' => 'filtro_ben_det_dependencia',
                    'label' => 'Dependencia',
                    'placeholder' => 'Todas las dependencias',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todas las dependencias'] + ($dependencias ?? []),
                ])
                @endcomponent
            </div>
        </div>

        <table id="tabla-detalles-beneficios" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th class="w-10"></th>
                    <th>Trabajador Titular</th>
                    <th>Cédula</th>
                    <th>Cargo y Depto</th>
                    <th class="text-center">Propios</th>
                    <th class="text-center">Familiares</th>
                    <th class="text-center">Aprobados</th>
                    <th class="text-center">Pendientes</th>
                    <th>Última Solicitud</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent
</div>
@endsection

@push('scripts')
<script type="module" src="/js/detalles_beneficios.js"></script>
@endpush

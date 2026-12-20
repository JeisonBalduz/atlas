@extends('layouts.app')

@section('titulo', 'Ficha Técnica del Personal')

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
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Card 1 (Bento Hero Oscura): Cabecera de Ficha Técnica --}}
    <header class="atlas-bento-card col-span-full lg:col-span-8 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="file-badge" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
            <div class="space-y-2">
                <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                    <span>Expedientes · Consulta General <span class="text-red-400 font-bold">INCES</span></span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Ficha Técnica del Personal</h1>
                <p class="text-sm text-slate-300">Consulta general de todos los trabajadores registrados activos, jubilados, pendientes e inactivos.</p>
            </div>
        </div>
    </header>

    {{-- Card 2 (Bento Marca): Indicador general de empleados --}}
    <article class="atlas-bento-card col-span-full lg:col-span-4 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="users" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 text-white flex flex-col justify-between h-full">
            <div class="flex items-center justify-between gap-3">
                <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Total de Empleados</span>
            </div>
            <div class="mt-4">
                <p id="total-empleados-ficha-tecnica" class="text-4xl font-bold tracking-tight text-white tabular-nums">
                    {{ $total_empleados ?? 0 }}
                </p>
                <p class="mt-1 text-xs text-marca-100">Trabajadores en expediente institucional</p>
            </div>
        </div>
    </article>

    {{-- Tabla principal Server-Side de Ficha Técnica --}}
    @component('components.contenedor_tabla', [
        'idTitulo' => 'titulo-tabla-ficha-tecnica',
        'icono' => 'id-card',
        'titulo' => 'Directorio para Ficha Técnica <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Visualiza fotografía, adscripción administrativa, estatus, edad, correo y descarga de ficha.',
    ])
        <table id="tabla-ficha-tecnica" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th>Nombre y Apellido</th>
                    <th>Dependencia</th>
                    <th>Departamento</th>
                    <th>Cargo</th>
                    <th>Nivel Académico</th>
                    <th>Carrera</th>
                    <th class="text-center">Estatus</th>
                    <th class="text-center">Edad</th>
                    <th>Correo</th>
                    <th class="text-right">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>
    @endcomponent
</div>
@endsection

@push('scripts')
    <script type="module" src="/js/ficha_tecnica.js"></script>
@endpush

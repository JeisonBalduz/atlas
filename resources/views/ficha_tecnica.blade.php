@extends('layouts.app')

@section('titulo', 'Ficha Técnica del Personal')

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
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Card única de cabecera e indicador general de empleados --}}
    <header class="col-span-full rounded-3xl border border-marca bg-marca p-6 sm:p-7 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-marca-700 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-white">
                <i data-lucide="file-badge" class="h-3.5 w-3.5" aria-hidden="true"></i>
                <span>Expedientes · Consulta General INCES</span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Ficha Técnica del Personal</h1>
            <p class="text-sm text-marca-100">Consulta general de todos los trabajadores registrados activos, jubilados, pendientes e inactivos.</p>
        </div>

        <article class="rounded-2xl border border-marca-600 bg-marca-700 px-6 py-4 min-w-52 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-3">
                <span class="text-xs font-semibold uppercase tracking-wider text-marca-100">Total de Empleados</span>
                <i data-lucide="users" class="h-4 w-4 text-white" aria-hidden="true"></i>
            </div>
            <p id="total-empleados-ficha-tecnica" class="mt-2 text-4xl font-bold tracking-tight text-white">
                {{ $total_empleados ?? 0 }}
            </p>
        </article>
    </header>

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
                    <th>Foto</th>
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

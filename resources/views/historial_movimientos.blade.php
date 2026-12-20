@extends('layouts.app')

@section('titulo', 'Historial de Movimientos | Atlas')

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
@php $res = $resumen_movimientos ?? []; @endphp
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    <header class="atlas-bento-card col-span-full xl:col-span-4 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="history" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Auditoría de Trayectoria <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Historial de Movimientos</h1>
            <p class="text-sm text-slate-300">Registro automático (triggers PostgreSQL) con fecha, hora exacta, usuario ejecutor y transición de estatus.</p>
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
                <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Total Eventos</span>
            </div>
            <p id="kpi-hm-total" class="mt-4 text-3xl font-bold">{{ $res['total'] ?? 0 }}</p>
        </div>
    </article>
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-green-600 text-white shadow-atlas-card">
            <i data-lucide="user-plus" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Ingresos</span>
            </div>
            <p id="kpi-hm-ingresos" class="mt-4 text-3xl font-bold text-green-800">{{ $res['ingresos'] ?? 0 }}</p>
        </div>
    </article>
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-red-600 text-white shadow-atlas-card">
            <i data-lucide="user-minus" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Egresos</span>
            </div>
            <p id="kpi-hm-egresos" class="mt-4 text-3xl font-bold text-red-800">{{ $res['egresos'] ?? 0 }}</p>
        </div>
    </article>
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-sky-600 text-white shadow-atlas-card">
            <i data-lucide="arrow-left-right" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Traslados / Jub.</span>
            </div>
            <p id="kpi-hm-otros" class="mt-4 text-3xl font-bold text-sky-800">{{ ($res['traslados'] ?? 0) + ($res['jubilaciones'] ?? 0) }}</p>
        </div>
    </article>
    </div>

    @component('components.contenedor_tabla', [
        'idTitulo' => 'titulo-tabla-hist-mov',
        'icono' => 'history',
        'titulo' => 'Línea de Tiempo General de Movimientos',
        'subtitulo' => 'Filtra por módulo, empleado o rango de fechas (solo inicio, solo fin o ambas).',
        'tablaId' => 'tabla-historial-movimientos',
    ])
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            @component('components.select', [
                'id' => 'filtro-hm-modulo', 'name' => 'modulo', 'label' => 'Módulo', 'selected' => 'todos',
                'options' => [
                    'todos' => 'Todos los módulos',
                    'INGRESO' => 'Ingresos',
                    'EGRESO' => 'Egresos',
                    'TRASLADO' => 'Traslados',
                    'JUBILACION' => 'Jubilaciones',
                ],
            ]) @endcomponent
            @component('components.select', [
                'id' => 'filtro-hm-empleado', 'name' => 'empleado_id', 'label' => 'Empleado', 'selected' => '',
                'search' => true, 'placeholder' => 'Todos los empleados',
                'remoteUrl' => '/api/select/empleados?incluir_pendientes=1',
                'options' => ['' => 'Todos los empleados'],
            ]) @endcomponent
            <div class="space-y-1.5">
                <label for="filtro-hm-inicio" class="block text-sm font-medium text-zinc-900">Fecha desde</label>
                <div class="relative">
                    <input id="filtro-hm-inicio" type="text" placeholder="dd-mm-yyyy" autocomplete="off" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm" />
                    <input type="hidden" id="filtro-hm-inicio-iso" />
                </div>
            </div>
            <div class="space-y-1.5">
                <label for="filtro-hm-fin" class="block text-sm font-medium text-zinc-900">Fecha hasta</label>
                <div class="relative">
                    <input id="filtro-hm-fin" type="text" placeholder="dd-mm-yyyy" autocomplete="off" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm" />
                    <input type="hidden" id="filtro-hm-fin-iso" />
                </div>
            </div>
        </div>

        <table id="tabla-historial-movimientos" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th>Fecha y Hora</th>
                    <th class="text-center">Módulo</th>
                    <th>Persona / Empleado</th>
                    <th>Transición</th>
                    <th>Motivo / Detalle</th>
                    <th>Ejecutado por</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    @endcomponent
</div>

@component('components.modal', ['id' => 'modal-historial-movimientos', 'titulo' => 'Línea de Tiempo del Empleado', 'tamano' => 'lg']) @endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/historial_movimientos.js"></script>
@endpush

@extends('layouts.app')

@section('titulo', 'Historial de Movimientos | Atlas')

@push('styles')
    @include('components.datatables_assets')
@endpush

@section('main_class', 'ml-64 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6 bg-slate-50')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
@php $res = $resumen_movimientos ?? []; @endphp
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    <header class="col-span-full xl:col-span-4 rounded-3xl border border-zinc-900 bg-zinc-950 p-6 sm:p-7 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between gap-4">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-zinc-200">
                <span>Auditoría de Trayectoria <span class="text-red-600 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Historial de Movimientos</h1>
            <p class="text-sm text-zinc-400">Registro automático (triggers PostgreSQL) con fecha, hora exacta, usuario ejecutor y transición de estatus.</p>
        </div>
    </header>

    <div class="col-span-full xl:col-span-8 grid grid-cols-2 lg:grid-cols-4 gap-4">
        <article class="rounded-3xl border border-marca bg-marca p-5 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Total Eventos</span>
            <p id="kpi-hm-total" class="mt-4 text-3xl font-bold">{{ $res['total'] ?? 0 }}</p>
        </article>
        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Ingresos</span>
            <p id="kpi-hm-ingresos" class="mt-4 text-3xl font-bold text-green-800">{{ $res['ingresos'] ?? 0 }}</p>
        </article>
        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Egresos</span>
            <p id="kpi-hm-egresos" class="mt-4 text-3xl font-bold text-red-800">{{ $res['egresos'] ?? 0 }}</p>
        </article>
        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Traslados / Jub.</span>
            <p id="kpi-hm-otros" class="mt-4 text-3xl font-bold text-sky-800">{{ ($res['traslados'] ?? 0) + ($res['jubilaciones'] ?? 0) }}</p>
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

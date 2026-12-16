@extends('layouts.app')

@section('titulo', 'Póliza HCM')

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
@php
    $resumenInicial = $resumen_hcm ?? [];
    $opcionesParentesco = [
        'todos' => 'Todos los tipos',
        'titular' => 'Solo Titular',
    ] + ($parentescos ?? []);
@endphp

<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Card 1 (Bento Hero Oscura): Cabecera del módulo HCM --}}
    <header class="col-span-full xl:col-span-4 rounded-3xl border border-zinc-900 bg-zinc-950 p-6 sm:p-7 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between gap-4">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-zinc-200">
                <span>Salud y Bienestar <span class="text-red-600 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Póliza HCM <span class="text-red-600">INCES</span></h1>
            <p class="text-sm text-zinc-400">Gestión integral de incorporaciones por lote, confirmaciones de Caracas, exclusiones y trazabilidad documental</p>
        </div>
    </header>

    {{-- Sub-grid de 4 Cards Reactivas de Resumen (sincronizadas con la tabla) --}}
    <div class="col-span-full xl:col-span-8 grid grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Card KPI 1: Incorporados --}}
        <article class="rounded-3xl border border-marca bg-marca p-5 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Incorporados</span>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-marca-700 text-white">
                    <i data-lucide="shield-check" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
            <div class="mt-4">
                <p id="resumen-hcm-incorporados" class="text-3xl font-bold tracking-tight text-white">{{ $resumenInicial['incorporados'] ?? 0 }}</p>
                <p class="mt-1 text-xs text-marca-100">Activos en póliza HCM</p>
            </div>
        </article>

        {{-- Card KPI 2: Pendientes de Incorporación --}}
        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Pend. Incorporación</span>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-yellow-100 text-yellow-800">
                    <i data-lucide="clock" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
            <div class="mt-4">
                <p id="resumen-hcm-pend-inc" class="text-3xl font-bold tracking-tight text-zinc-900">{{ $resumenInicial['pendientes_incorporacion'] ?? 0 }}</p>
                <p class="mt-1 text-xs text-zinc-500">Esperando confirmación Caracas</p>
            </div>
        </article>

        {{-- Card KPI 3: Pendientes de Exclusión --}}
        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Pend. Exclusión</span>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-800">
                    <i data-lucide="user-minus" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
            <div class="mt-4">
                <p id="resumen-hcm-pend-exc" class="text-3xl font-bold tracking-tight text-zinc-900">{{ $resumenInicial['pendientes_exclusion'] ?? 0 }}</p>
                <p class="mt-1 text-xs text-zinc-500">En trámite de retiro</p>
            </div>
        </article>

        {{-- Card KPI 4: Excluidos --}}
        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Excluidos</span>
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100 text-red-800">
                    <i data-lucide="shield-off" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
            <div class="mt-4">
                <p id="resumen-hcm-excluidos" class="text-3xl font-bold tracking-tight text-red-800">{{ $resumenInicial['excluidos'] ?? 0 }}</p>
                <p class="mt-1 text-xs text-zinc-500">Confirmados fuera de póliza</p>
            </div>
        </article>
    </div>

    {{-- Columna 1: Formulario de Incorporación por Lote (Titular + Familiares) --}}
    <section class="col-span-full lg:col-span-4 self-start h-fit rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)]">
        <header class="mb-5">
            <h2 class="text-lg font-semibold text-zinc-900">Incorporación por Lote</h2>
            <p class="text-sm text-zinc-500">Selecciona al trabajador titular y marca uno o varios familiares registrados para incorporarlos juntos al HCM.</p>
        </header>

        <form id="formulario-hcm-lote" class="space-y-5" novalidate>
            @component('components.alerta_formulario')
            @endcomponent

            {{-- Buscador de empleado existente --}}
            <div>
                @component('components.select', [
                    'label' => 'Empleado titular',
                    'id' => 'hcm_empleado_id',
                    'name' => 'empleado_id',
                    'placeholder' => 'Buscar por nombre o cédula...',
                    'search' => true,
                    'required' => true,
                    'remoteUrl' => '/api/select/empleados?incluir_pendientes=1',
                    'options' => ['' => 'Seleccionar trabajador...'],
                ])
                @endcomponent
            </div>

            {{-- Bloque dinámico de titular + selector múltiple de familiares --}}
            <div id="hcm-bloque-lote" class="hidden space-y-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-600">Integrantes del Lote</span>
                    <span id="hcm-badge-contador-lote" class="inline-flex items-center rounded-full bg-marca px-2.5 py-0.5 text-xs font-semibold text-white">0 seleccionados</span>
                </div>

                {{-- Casilla del titular --}}
                <label id="hcm-wrap-titular" class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-3 cursor-pointer hover:border-marca-300 transition-colors">
                    <input type="checkbox" id="hcm_incluir_titular" name="incluir_titular" value="1" checked
                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-marca focus:ring-marca-500 cursor-pointer">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span id="hcm-titular-nombre" class="text-sm font-semibold text-zinc-900">—</span>
                            <span id="hcm-titular-badge-estado"></span>
                        </div>
                        <p id="hcm-titular-detalle" class="mt-0.5 text-xs text-zinc-500">Titular Principal</p>
                    </div>
                </label>

                {{-- Selector múltiple de familiares registrados --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-zinc-600">Familiares registrados del trabajador</span>
                        <button type="button" id="btn-hcm-seleccionar-todos-fam" class="text-xs font-medium text-marca hover:underline cursor-pointer">
                            Marcar disponibles
                        </button>
                    </div>
                    <div id="hcm-lista-familiares-lote" class="space-y-2 max-h-56 overflow-y-auto pr-1">
                        <p class="text-xs text-zinc-500 text-center py-3">Selecciona un empleado para cargar sus familiares.</p>
                    </div>
                </div>
            </div>

            {{-- Área dinámica reservada para documentos faltantes (se activa en Fase 3 / Fase 6) --}}
            <div id="hcm-contenedor-documentos-dinamicos" class="hidden rounded-2xl border border-dashed border-slate-300 bg-slate-50/70 p-4 space-y-2">
                <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-zinc-600">
                    <i data-lucide="file-check-2" class="h-4 w-4 text-marca" aria-hidden="true"></i>
                    <span>Recaudos Documentales HCM</span>
                </div>
                <div id="hcm-lista-recaudos-dinamicos" class="space-y-2 text-xs text-zinc-500"></div>
            </div>

            {{-- Observaciones opcionales --}}
            <div>
                <label for="hcm_observaciones" class="block text-sm font-medium text-zinc-700 mb-1.5">Observaciones (opcional)</label>
                <textarea id="hcm_observaciones" name="observaciones" rows="2"
                    placeholder="Notas de remisión a Caracas o detalles del lote..."
                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-zinc-900 placeholder:text-zinc-400 focus:border-marca-500 focus:outline-none focus:ring-2 focus:ring-marca-500/20 transition-all"></textarea>
            </div>

            <button
                type="submit"
                id="btn-registrar-hcm-lote"
                class="inline-flex w-full items-center justify-center rounded-xl bg-marca px-5 py-2.5 text-sm font-semibold text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
            >
                Registrar Solicitud HCM
            </button>
        </form>
    </section>

    {{-- Columna 2: Tabla de Empleados en HCM --}}
    @component('components.contenedor_tabla', [
        'colSpan' => 'col-span-full lg:col-span-8',
        'idTitulo' => 'titulo-tabla-hcm',
        'icono' => 'heart-pulse',
        'iconoClase' => 'rounded-xl bg-marca-100 text-marca-800',
        'titulo' => 'Afiliados en Póliza HCM <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Consulta empleados titulares, carga familiar afiliada, estatus actual y trazabilidad de Caracas.',
    ])
        @slot('acciones')
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    data-refrescar-tabla
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-700 shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-slate-50 hover:text-zinc-900 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
                >
                    <i data-lucide="refresh-cw" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    <span>Refrescar</span>
                </button>
            </div>
        @endslot

        {{-- Filtros: Empleado, Parentesco/Tipo y Estatus --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
            <div>
                @component('components.select', [
                    'id' => 'filtro-hcm-empleado',
                    'name' => 'filtro_hcm_empleado',
                    'label' => 'Empleado',
                    'placeholder' => 'Todos los empleados',
                    'selected' => '',
                    'search' => true,
                    'remoteUrl' => '/api/select/empleados?incluir_pendientes=1',
                    'options' => ['' => 'Todos los empleados'],
                ])
                @endcomponent
            </div>
            <div>
                @component('components.select', [
                    'id' => 'filtro-hcm-parentesco',
                    'name' => 'filtro_hcm_parentesco',
                    'label' => 'Parentesco / Tipo',
                    'placeholder' => 'Todos los tipos',
                    'selected' => 'todos',
                    'options' => $opcionesParentesco,
                ])
                @endcomponent
            </div>
            <div>
                @component('components.select', [
                    'id' => 'filtro-hcm-estatus',
                    'name' => 'filtro_hcm_estatus',
                    'label' => 'Estatus HCM',
                    'placeholder' => 'Todos los estatus',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Todos los estatus',
                        'PENDIENTE_INCORPORACION' => 'Pendiente Incorporación',
                        'INCORPORADO' => 'Incorporado',
                        'PENDIENTE_EXCLUSION' => 'Pendiente Exclusión',
                        'EXCLUIDO' => 'Excluido',
                    ],
                ])
                @endcomponent
            </div>
        </div>

        <div class="overflow-x-auto">
            <table id="tabla-hcm" class="w-full text-left border-collapse">
                <thead>
                    <tr>
                        <th>Trabajador Titular</th>
                        <th class="text-center">Familiares HCM</th>
                        <th class="text-center">Estatus</th>
                        <th class="text-center">Fecha Ingreso</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    @endcomponent
</div>

{{-- Modal: Familiares del Trabajador en HCM --}}
@component('components.modal', [
    'id' => 'modal-hcm-familiares',
    'titulo' => 'Familiares en Póliza HCM',
    'subtitulo' => 'Listado de dependientes afiliados bajo el trabajador titular.',
    'tamano' => 'lg',
    'textoCancelar' => 'Cerrar',
])
@endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/hcm.js"></script>
@endpush

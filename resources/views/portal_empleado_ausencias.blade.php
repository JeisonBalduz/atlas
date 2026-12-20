@extends('layouts.app')

@section('titulo', 'Mis Permisos y Reposos | Mi Portal')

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
@php $res = $resumen_ausencias_portal ?? []; $lim = $res['limite_mensual'] ?? []; @endphp
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    <header class="atlas-bento-card col-span-full xl:col-span-4 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="calendar-off" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Mi Portal <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Mis Permisos y Reposos</h1>
            <p class="text-sm text-slate-300">Historial completo de permisos remunerados, no remunerados y reposos médicos registrados.</p>
        </div>
        @if (!empty($lim))
            <span class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-semibold text-zinc-100">
                Permisos del mes: {{ $lim['usados'] ?? 0 }} / {{ $lim['limite'] ?? 4 }}
            </span>
        @endif
    </div>
    </header>

    <div class="col-span-full xl:col-span-8 grid grid-cols-2 lg:grid-cols-4 gap-4">
        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
                <i data-lucide="clipboard-list" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 text-white flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Total</span>
                </div>
                <p id="kpi-pa-total" class="mt-4 text-3xl font-bold text-white tabular-nums">{{ $res['total'] ?? 0 }}</p>
            </div>
        </article>
        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-green-600 text-white shadow-atlas-card">
                <i data-lucide="badge-check" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Remunerados</span>
                </div>
                <p id="kpi-pa-rem" class="mt-4 text-3xl font-bold text-green-800 tabular-nums">{{ $res['permisos_remunerados'] ?? 0 }}</p>
            </div>
        </article>
        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-yellow-600 text-white shadow-atlas-card">
                <i data-lucide="clock" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">No Remun.</span>
                </div>
                <p id="kpi-pa-norem" class="mt-4 text-3xl font-bold text-zinc-900 tabular-nums">{{ $res['permisos_no_remunerados'] ?? 0 }}</p>
            </div>
        </article>
        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-red-600 text-white shadow-atlas-card">
                <i data-lucide="stethoscope" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Reposos</span>
                </div>
                <p id="kpi-pa-reposos" class="mt-4 text-3xl font-bold text-red-800 tabular-nums">{{ $res['reposos'] ?? 0 }}</p>
            </div>
        </article>
    </div>

    @if (!empty($error_portal))
        <div class="col-span-full rounded-2xl border border-red-200 bg-red-50 p-5 text-sm font-medium text-red-800">{{ $error_portal }}</div>
    @else
        @component('components.contenedor_tabla', [
            'idTitulo' => 'titulo-portal-ausencias',
            'icono' => 'file-clock',
            'titulo' => 'Mi Historial de Ausencias Justificadas',
            'subtitulo' => 'Filtra por tipo, condición salarial y rango de fechas.',
            'tablaId' => 'tabla-portal-ausencias',
        ])
            @slot('acciones')
                @component('components.dropdown_opciones', [
                    'id' => 'opciones-portal-ausencias',
                    'variante' => 'negro',
                ])
                    <a href="/mi-portal/vacaciones" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-sm font-medium text-zinc-900 hover:bg-slate-50">
                        <i data-lucide="palmtree" class="h-4 w-4 text-zinc-600"></i><span>Mis Vacaciones</span>
                    </a>
                    <a href="/mi-portal/perfil" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-sm font-medium text-zinc-900 hover:bg-slate-50">
                        <i data-lucide="user" class="h-4 w-4 text-zinc-600"></i><span>Mi Perfil</span>
                    </a>
                @endcomponent
            @endslot

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
                <div>
                    @component('components.select', [
                        'id' => 'filtro-pa-tipo',
                        'name' => 'tipo_ausencia',
                        'label' => 'Tipo',
                        'selected' => 'todos',
                        'options' => ['todos' => 'Todos', '1' => 'Permiso', '2' => 'Reposo Médico'],
                    ]) @endcomponent
                </div>
                <div>
                    @component('components.select', [
                        'id' => 'filtro-pa-remunerable',
                        'name' => 'remunerable',
                        'label' => 'Condición (Permisos)',
                        'selected' => 'todos',
                        'options' => ['todos' => 'Todas', '1' => 'Remunerado', '0' => 'No remunerado'],
                    ]) @endcomponent
                </div>
                <div class="space-y-1.5">
                    <label for="filtro-pa-inicio" class="block text-sm font-medium text-zinc-900">Fecha desde</label>
                    <div class="relative">
                        <input id="filtro-pa-inicio" type="text" placeholder="dd-mm-yyyy" autocomplete="off"
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white" />
                        <input type="hidden" id="filtro-pa-inicio-iso" />
                    </div>
                </div>
                <div class="space-y-1.5">
                    <label for="filtro-pa-fin" class="block text-sm font-medium text-zinc-900">Fecha hasta</label>
                    <div class="relative">
                        <input id="filtro-pa-fin" type="text" placeholder="dd-mm-yyyy" autocomplete="off"
                            class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm text-zinc-900 outline-none focus:border-black focus:bg-white" />
                        <input type="hidden" id="filtro-pa-fin-iso" />
                    </div>
                </div>
            </div>

            <table id="tabla-portal-ausencias" class="w-full text-sm text-left">
                <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                    <tr>
                        <th>Tipo</th>
                        <th>Subtipo / Motivo</th>
                        <th class="text-center">Condición</th>
                        <th>Desde</th>
                        <th>Hasta</th>
                        <th class="text-center">Días</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        @endcomponent
    @endif
</div>

@component('components.modal', [
    'id' => 'modal-pa-historial',
    'titulo' => 'Seguimiento de Ausencia',
    'tamano' => 'lg',
]) @endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/portal_empleado_ausencias.js"></script>
@endpush

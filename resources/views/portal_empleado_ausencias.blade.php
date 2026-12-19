@extends('layouts.app')

@section('titulo', 'Mis Permisos y Reposos | Mi Portal')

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
@php $res = $resumen_ausencias_portal ?? []; $lim = $res['limite_mensual'] ?? []; @endphp
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    <header class="col-span-full xl:col-span-4 rounded-3xl border border-zinc-900 bg-zinc-950 p-6 sm:p-7 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between gap-4">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-zinc-200">
                <span>Mi Portal <span class="text-red-600 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Mis Permisos y Reposos</h1>
            <p class="text-sm text-zinc-400">Historial completo de permisos remunerados, no remunerados y reposos médicos registrados.</p>
        </div>
        @if (!empty($lim))
            <span class="inline-flex w-fit items-center rounded-full bg-zinc-800 px-3 py-1 text-xs font-semibold text-zinc-100">
                Permisos del mes: {{ $lim['usados'] ?? 0 }} / {{ $lim['limite'] ?? 4 }}
            </span>
        @endif
    </header>

    <div class="col-span-full xl:col-span-8 grid grid-cols-2 lg:grid-cols-4 gap-4">
        <article class="rounded-3xl border border-marca bg-marca p-5 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Total</span>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-marca-700 text-white"><i data-lucide="clipboard-list" class="h-5 w-5"></i></div>
            </div>
            <p id="kpi-pa-total" class="mt-4 text-3xl font-bold text-white">{{ $res['total'] ?? 0 }}</p>
        </article>
        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Remunerados</span>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-100 text-green-800"><i data-lucide="badge-check" class="h-5 w-5"></i></div>
            </div>
            <p id="kpi-pa-rem" class="mt-4 text-3xl font-bold text-green-800">{{ $res['permisos_remunerados'] ?? 0 }}</p>
        </article>
        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">No Remun.</span>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-yellow-100 text-yellow-800"><i data-lucide="clock" class="h-5 w-5"></i></div>
            </div>
            <p id="kpi-pa-norem" class="mt-4 text-3xl font-bold text-zinc-900">{{ $res['permisos_no_remunerados'] ?? 0 }}</p>
        </article>
        <article class="rounded-3xl border border-slate-200 bg-white p-5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Reposos</span>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-100 text-red-800"><i data-lucide="stethoscope" class="h-5 w-5"></i></div>
            </div>
            <p id="kpi-pa-reposos" class="mt-4 text-3xl font-bold text-red-800">{{ $res['reposos'] ?? 0 }}</p>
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

@extends('layouts.app')

@section('titulo', 'Revisión de Candidatos — Jefatura | Atlas')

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
@php $res = $resumen_jefatura ?? []; @endphp
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    <header class="atlas-bento-card col-span-full xl:col-span-4 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="clipboard-check" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Evaluación Jefatura <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Preselección de Candidatos</h1>
            <p class="text-sm text-slate-300">
                {{ !empty($es_admin) ? 'Vista global (Administrador).' : 'Solo visualizas los candidatos asignados directamente a tu usuario.' }}
                Marca uno o varios y aprueba para pasarlos a Entrevista.
            </p>
        </div>
    </div>
    </header>

    <div class="col-span-full xl:col-span-8 grid grid-cols-2 lg:grid-cols-4 gap-4">
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="layers" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full text-white">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Asignados</span>
            </div>
            <p id="kpi-jef-total" class="mt-4 text-3xl font-bold">{{ $res['total'] ?? 0 }}</p>
        </div>
    </article>
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-yellow-600 text-white shadow-atlas-card">
            <i data-lucide="layers" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Por Decidir</span>
            </div>
            <p id="kpi-jef-pendientes" class="mt-4 text-3xl font-bold text-yellow-800">{{ $res['asignados'] ?? 0 }}</p>
        </div>
    </article>
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-green-600 text-white shadow-atlas-card">
            <i data-lucide="layers" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">A Entrevista</span>
            </div>
            <p id="kpi-jef-entrevista" class="mt-4 text-3xl font-bold text-green-800">{{ $res['entrevista'] ?? 0 }}</p>
        </div>
    </article>
        <article class="atlas-bento-card  relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-red-600 text-white shadow-atlas-card">
            <i data-lucide="user-minus" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Rechazados</span>
            </div>
            <p id="kpi-jef-rechazados" class="mt-4 text-3xl font-bold text-red-800">{{ $res['rechazados'] ?? 0 }}</p>
        </div>
    </article>
    </div>

    @component('components.contenedor_tabla', [
        'idTitulo' => 'titulo-tabla-ing-jefatura',
        'icono' => 'user-check',
        'titulo' => 'Candidatos Asignados para Revisión',
        'subtitulo' => 'Selecciona candidatos con los checkboxes para aprobar (→ Entrevista) o rechazar de forma individual o por lote.',
        'tablaId' => 'tabla-ingresos-jefatura',
    ])
        @slot('acciones')
            <div class="flex flex-wrap items-center gap-2">
                @component('components.boton', ['id' => 'btn-jef-aprobar-lote', 'variante' => 'green', 'texto' => 'Aprobar a Entrevista']) @endcomponent
                @component('components.boton', ['id' => 'btn-jef-rechazar-lote', 'variante' => 'red', 'texto' => 'Rechazar seleccionados']) @endcomponent
            </div>
        @endslot

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
            @component('components.select', [
                'id' => 'filtro-jef-nivel', 'name' => 'nivel_academico_id', 'label' => 'Nivel académico', 'selected' => 'todos', 'search' => true,
                'options' => ['todos' => 'Todos'] + ($niveles_academicos ?? []),
            ]) @endcomponent
            @component('components.select', [
                'id' => 'filtro-jef-carrera', 'name' => 'carrera_id', 'label' => 'Carrera', 'selected' => 'todos', 'search' => true,
                'options' => ['todos' => 'Todas'] + ($carreras ?? []),
            ]) @endcomponent
            @component('components.select', [
                'id' => 'filtro-jef-estatus', 'name' => 'estatus', 'label' => 'Estatus', 'selected' => 'todos',
                'options' => [
                    'todos' => 'Todos',
                    'ASIGNADO_JEFATURA' => 'Pendiente de revisión',
                    'ENTREVISTA' => 'Aprobado (Entrevista)',
                    'RECHAZADO' => 'Rechazado',
                ],
            ]) @endcomponent
            <div class="space-y-1.5">
                <label for="filtro-jef-inicio" class="block text-sm font-medium text-zinc-900">Fecha desde</label>
                <div class="relative">
                    <input id="filtro-jef-inicio" type="text" placeholder="dd-mm-yyyy" autocomplete="off" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm" />
                    <input type="hidden" id="filtro-jef-inicio-iso" />
                </div>
            </div>
            <div class="space-y-1.5">
                <label for="filtro-jef-fin" class="block text-sm font-medium text-zinc-900">Fecha hasta</label>
                <div class="relative">
                    <input id="filtro-jef-fin" type="text" placeholder="dd-mm-yyyy" autocomplete="off" class="w-full rounded-lg border border-slate-300 bg-slate-50 py-2.5 pl-3 pr-10 text-sm" />
                    <input type="hidden" id="filtro-jef-fin-iso" />
                </div>
            </div>
        </div>

        <table id="tabla-ingresos-jefatura" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th class="w-8"><input type="checkbox" id="chk-jef-todos" class="h-4 w-4 rounded border-slate-300" aria-label="Seleccionar todos"></th>
                    <th>Candidato</th>
                    <th>Teléfono</th>
                    <th>Nivel Académico</th>
                    <th>Carrera</th>
                    <th class="text-center">Estatus</th>
                    <th>Registro</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    @endcomponent
</div>

@component('components.modal', ['id' => 'modal-historial-movimientos', 'titulo' => 'Historial del Candidato', 'tamano' => 'lg']) @endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/ingresos_jefatura.js"></script>
@endpush

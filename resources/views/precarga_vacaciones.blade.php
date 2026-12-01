@extends('layouts.app')

@section('titulo', 'Precarga de Vacaciones Colectivas')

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
    $infoCol = $info_colectivas ?? [
        'anio' => (int) date('Y'),
        'dias_precarga_aplicados' => 17,
        'dias_precarga_acumulados' => 13,
    ];
@endphp
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Card 1 (Bento Marca): Título de Precarga de vacaciones colectivas --}}
    <header class="col-span-full lg:col-span-8 rounded-3xl border border-marca bg-marca p-6 sm:p-7 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between gap-4">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-marca-700 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-white">
                <i data-lucide="palmtree" class="h-3.5 w-3.5" aria-hidden="true"></i>
                <span>Cláusula 29 · Período <span id="precarga-vac-anio">{{ $infoCol['anio'] }}</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">PRECARGA de vacaciones colectivas</h1>
            <p id="subtitulo-precarga-vacaciones" class="text-sm text-marca-100">
                Revisa la nómina activa incluida con {{ $infoCol['dias_precarga_aplicados'] }} días colectivos descontados y {{ $infoCol['dias_precarga_acumulados'] }} días acumulados por trabajador.
            </p>
        </div>

        <nav aria-label="Navegación de precarga de vacaciones" class="flex flex-wrap items-center gap-3 pt-1">
            <a
                href="/vacaciones"
                class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-zinc-900 px-4 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-zinc-800 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-marca"
            >
                <i data-lucide="arrow-left" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Regresar a Vacaciones</span>
            </a>
        </nav>
    </header>

    {{-- Card 2 (Bento Blanca): Contador en tiempo real de trabajadores --}}
    <article class="col-span-full lg:col-span-4 rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col justify-between">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Trabajadores en Precarga</span>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-100 text-sky-800">
                <i data-lucide="users" class="h-5 w-5" aria-hidden="true"></i>
            </div>
        </div>
        <div class="mt-4">
            <p id="contador-precarga-vacaciones" class="text-4xl font-bold tracking-tight text-zinc-900">{{ $total_pendientes ?? 0 }}</p>
            <p class="mt-2 text-xs font-medium text-zinc-500">Trabajadores activos seleccionados en tiempo real</p>
        </div>
    </article>

    {{-- Tabla principal de precarga colectiva --}}
    @component('components.contenedor_tabla', [
        'idTitulo' => 'titulo-tabla-precarga-vacaciones',
        'icono' => 'calendar-check-2',
        'titulo' => 'Listado de Vacaciones Colectivas <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Desmarca cualquier trabajador para excluirlo en tiempo real antes de aprobar el período.',
    ])
        @slot('acciones')
            <button
                type="button"
                id="btn-agregar-empleado-precarga-vac"
                class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
            >
                <i data-lucide="user-plus" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Agregar empleado</span>
            </button>
        @endslot

        <table id="tabla-precarga-vacaciones" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th class="w-12 text-center">
                        <input
                            type="checkbox"
                            id="chk-maestro-precarga-vacaciones"
                            checked
                            aria-label="Seleccionar o desmarcar visibles"
                            class="h-4 w-4 rounded border-slate-300 text-marca focus:ring-2 focus:ring-marca-500 cursor-pointer"
                        />
                    </th>
                    <th>Nombre y Apellido</th>
                    <th>Cédula</th>
                    <th>Edad</th>
                    <th class="text-center">Días Colectivos / Acumulados</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>

        {{-- 3 Botones inferiores de acción --}}
        <footer class="mt-6 flex flex-col sm:flex-row sm:items-center sm:justify-end gap-3 border-t border-slate-200 pt-5">
            <button
                type="button"
                id="btn-actualizar-precarga-vac"
                class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
            >
                <i data-lucide="refresh-cw" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Actualizar cambios</span>
            </button>

            <button
                type="button"
                id="btn-aceptar-precarga-vac"
                class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-green-600 px-5 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-green-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 cursor-pointer"
            >
                <i data-lucide="check-circle" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Aceptar</span>
            </button>

            <button
                type="button"
                id="btn-cancelar-precarga-vac"
                class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all duration-200 hover:bg-red-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 cursor-pointer"
            >
                <i data-lucide="trash-2" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                <span>Cancelar</span>
            </button>
        </footer>
    @endcomponent
</div>

{{-- Modal para agregar manualmente un trabajador activo elegible --}}
@component('components.modal', [
    'id' => 'modal-agregar-empleado-precarga-vac',
    'titulo' => 'Agregar empleado a la precarga colectiva',
    'subtitulo' => 'Solo trabajadores activos en nómina sin jubilados.',
    'tamano' => 'md',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Agregar a precarga',
    'varianteConfirmar' => 'marca',
])
    <form id="form-agregar-empleado-precarga-vac" class="space-y-4" novalidate>
        @component('components.alerta_formulario')
        @endcomponent

        @component('components.select', [
            'label' => 'Empleado elegible',
            'id' => 'precarga_vac_empleado_id',
            'name' => 'empleado_id',
            'placeholder' => 'Buscar empleado activo por nombre o cédula...',
            'required' => true,
            'search' => true,
            'remoteUrl' => '/api/select/empleados?excluir_jubilados=1',
            'options' => [],
        ])
        @endcomponent

        @component('components.input', [
            'label' => 'Días colectivos asignados',
            'id' => 'precarga_vac_dias_colectivos',
            'name' => 'dias_colectivos',
            'type' => 'number',
            'value' => $infoCol['dias_precarga_aplicados'] ?? 17,
            'required' => true,
        ])
        @endcomponent
    </form>
@endcomponent

{{-- Modal confirmación Aceptar precarga colectiva --}}
@component('components.modal_alerta_confirmacion', [
    'id' => 'modal-confirmar-aceptar-precarga-vac',
    'titulo' => 'Confirmar vacaciones colectivas',
    'mensaje' => '¿Estás seguro de realizar/generar esta carga masiva?',
    'variante' => 'yellow',
    'varianteCancelar' => 'red',
    'textoCancelar' => 'Cancelar',
    'varianteAceptar' => 'green',
    'textoAceptar' => 'Aceptar',
])
@endcomponent

{{-- Modal advertencia Cancelar precarga colectiva --}}
@component('components.modal_alerta_confirmacion', [
    'id' => 'modal-confirmar-cancelar-precarga-vac',
    'titulo' => 'Cancelar precarga colectiva',
    'mensaje' => 'Al cancelar estas asignaciones no hay vuelta atrás, se cancelarán en su totalidad y deberá generar otra.',
    'variante' => 'red',
    'varianteCancelar' => 'neutro',
    'textoCancelar' => 'Volver',
    'varianteAceptar' => 'red',
    'textoAceptar' => 'Cancelar totalidad',
])
@endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/precarga_vacaciones.js"></script>
@endpush

@extends('layouts.app')

@section('titulo', 'Precarga de Vacaciones Colectivas')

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

    {{-- Card 1 (Bento Hero Oscura): Título de Precarga de vacaciones colectivas --}}
    <header class="atlas-bento-card col-span-full lg:col-span-8 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="calendar-range" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Período <span id="precarga-vac-anio" class="font-bold text-red-600">{{ date('Y') }}</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Precarga de vacaciones colectivas</h1>
            <p id="subtitulo-precarga-vacaciones" class="text-sm text-slate-300">
                Revisa la nómina activa incluida con {{ $info_colectivas['dias_precarga_aplicados'] ?? 0 }} días colectivos descontados y {{ $info_colectivas['dias_precarga_acumulados'] ?? 0 }} días acumulados por trabajador.
            </p>
        </div>
    </div>
    </header>

    {{-- Card 2 (Bento Blanca): Contador en tiempo real de trabajadores --}}
    <article class="atlas-bento-card col-span-full lg:col-span-4 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-sky-600 text-white shadow-atlas-card">
            <i data-lucide="users" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Trabajadores en Precarga</span>
        </div>
        <div class="mt-4">
            <p id="contador-precarga-vacaciones" class="text-4xl font-bold tracking-tight text-zinc-900">{{ $total_pendientes ?? 0 }}</p>
        </div>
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
            @component('components.dropdown_opciones', [
                'id' => 'opciones-precarga-vacaciones',
            ])
                <a
                    href="/vacaciones"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors"
                >
                    <i data-lucide="arrow-left" class="h-4 w-4 text-zinc-700 shrink-0" aria-hidden="true"></i>
                    <span>Regresar a Vacaciones</span>
                </a>
                <button
                    type="button"
                    id="btn-agregar-empleado-precarga-vac"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors cursor-pointer"
                >
                    <i data-lucide="user-plus" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                    <span>Agregar empleado</span>
                </button>
            @endcomponent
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
        <div class="atlas-dock-br-wrap -mx-6 -mb-6 mt-6 pt-2">
            <footer class="atlas-dock-br">
            <button
                type="button"
                id="btn-actualizar-precarga-vac"
                class="inline-flex w-full sm:w-auto items-center justify-center rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-atlas-card transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
            >
                Actualizar cambios
            </button>

            <button
                type="button"
                id="btn-aceptar-precarga-vac"
                class="inline-flex w-full sm:w-auto items-center justify-center rounded-xl bg-green-600 px-5 py-2.5 text-sm font-medium text-white shadow-atlas-card transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-green-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 cursor-pointer"
            >
                Aceptar
            </button>

            <button
                type="button"
                id="btn-cancelar-precarga-vac"
                class="inline-flex w-full sm:w-auto items-center justify-center rounded-xl bg-red-600 px-5 py-2.5 text-sm font-medium text-white shadow-atlas-card transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-red-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 cursor-pointer"
            >
                Cancelar
            </button>
        </footer>
        </div>
    @endcomponent
</div>

{{-- Modal para agregar manualmente un trabajador activo elegible --}}
@component('components.modal', [
    'id' => 'modal-agregar-empleado-precarga-vac',
    'titulo' => 'Agregar empleado a la precarga colectiva',
    'subtitulo' => 'Solo trabajadores activos en nómina sin jubilados.',
    'tamano' => 'lg',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Agregar a precarga',
    'varianteConfirmar' => 'green',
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
            'value' => $info_colectivas['dias_precarga_aplicados'],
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
    'varianteCancelar' => 'red',
    'textoCancelar' => 'Volver',
    'varianteAceptar' => 'red',
    'textoAceptar' => 'Cancelar totalidad',
])
@endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/precarga_vacaciones.js"></script>
@endpush

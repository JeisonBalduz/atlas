@extends('layouts.app')

@section('titulo', 'Precarga de Beneficios Masivos')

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

    {{-- Card 1 (Bento Hero Oscura): Título de Precarga --}}
    <header class="atlas-bento-card col-span-full lg:col-span-8 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="layers" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <div class="space-y-2">
            <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                <span>Precarga de beneficios <span class="text-red-400 font-bold">INCES</span></span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Precarga de beneficios masivos</h1>
            <p class="text-sm text-slate-300">Revisa, depura o agrega beneficiarios pendientes antes de confirmar la asignación definitiva y su fecha de aprobación.</p>
        </div>
    </div>
    </header>

    {{-- Card 2 (Bento Blanca): Contador en tiempo real y estatus de la precarga --}}
    <article class="atlas-bento-card col-span-full lg:col-span-4 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-yellow-600 text-white shadow-atlas-card">
            <i data-lucide="bar-chart-3" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full ">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Personas en Precarga</span>
            <span
                id="badge-estatus-precarga-beneficios"
                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ ($total_pendientes ?? 0) > 0 ? 'border-yellow-600 bg-yellow-600 text-white' : 'border-zinc-700 bg-zinc-700 text-white' }}"
            >
                {{ ($total_pendientes ?? 0) > 0 ? 'Pendiente' : 'Sin precarga activa' }}
            </span>
        </div>
        <div class="mt-4">
            <p id="contador-precarga-beneficios" class="text-4xl font-bold tracking-tight text-zinc-900">{{ $total_pendientes ?? 0 }}</p>
            <p id="subtitulo-contador-precarga" class="mt-2 text-xs font-medium text-zinc-500">Empleados y familiares seleccionados en tiempo real</p>
        </div>
    </div>
    </article>

    {{-- Tabla principal de precarga --}}
    @component('components.contenedor_tabla', [
        'idTitulo' => 'titulo-tabla-precarga-beneficios',
        'icono' => 'list-checks',
        'titulo' => 'Listado de Precarga de Beneficios <span class="text-red-600">INCES</span>',
        'subtitulo' => 'Desmarca la casilla de cualquier persona para excluirla en tiempo real antes de aprobar.',
    ])
        @slot('acciones')
            <div id="contenedor-dropdown-opciones-precarga-beneficios" class="relative z-40 w-full sm:w-auto">
                <button
                    type="button"
                    id="btn-dropdown-opciones-precarga-beneficios"
                    aria-haspopup="menu"
                    aria-expanded="false"
                    class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-marca px-4 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
                >
                    <i data-lucide="sliders-horizontal" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                    <span>Opciones</span>
                    <i data-lucide="chevron-down" class="h-4 w-4 shrink-0" aria-hidden="true"></i>
                </button>

                <div
                    id="menu-dropdown-opciones-precarga-beneficios"
                    role="menu"
                    class="hidden absolute right-0 mt-2 w-60 origin-top-right rounded-xl border border-slate-200 bg-white py-1.5 shadow-[0_15px_30px_rgba(0,0,0,0.05)] z-50"
                >
                    <button
                        type="button"
                        id="btn-agregar-persona-precarga"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors cursor-pointer"
                    >
                        <i data-lucide="user-plus" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                        <span>Agregar persona</span>
                    </button>
                    <a
                        href="/beneficios"
                        role="menuitem"
                        class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors border-t border-slate-100 mt-1 pt-2"
                    >
                        <i data-lucide="arrow-left" class="h-4 w-4 text-zinc-700 shrink-0" aria-hidden="true"></i>
                        <span>Regresar a Beneficios</span>
                    </a>
                </div>
            </div>
        @endslot

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 mb-4">
            <div>
                @component('components.select', [
                    'id' => 'filtro-tipo-persona-precarga',
                    'name' => 'tipo_persona',
                    'placeholder' => 'Empleados y Familiares',
                    'selected' => 'todos',
                    'options' => [
                        'todos' => 'Empleados y Familiares',
                        'empleado' => 'Solo Empleados',
                        'familiar' => 'Solo Familiares',
                    ],
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-beneficio-precarga',
                    'name' => 'beneficio_id',
                    'placeholder' => 'Todos los beneficios',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los beneficios'] + ($tipos_beneficio ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-departamento-precarga',
                    'name' => 'departamento_id',
                    'placeholder' => 'Todos los departamentos',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todos los departamentos'] + ($departamentos ?? []),
                ])
                @endcomponent
            </div>

            <div>
                @component('components.select', [
                    'id' => 'filtro-dependencia-precarga',
                    'name' => 'dependencia_id',
                    'placeholder' => 'Todas las dependencias',
                    'selected' => 'todos',
                    'search' => true,
                    'options' => ['todos' => 'Todas las dependencias'] + ($dependencias ?? []),
                ])
                @endcomponent
            </div>
        </div>

        <table id="tabla-precarga-beneficios" class="w-full text-sm text-left">
            <thead class="text-xs font-semibold uppercase tracking-wider text-zinc-700">
                <tr>
                    <th class="w-12 text-center">
                        <input
                            type="checkbox"
                            id="chk-maestro-precarga-beneficios"
                            checked
                            aria-label="Seleccionar o desmarcar visibles"
                            class="h-4 w-4 rounded border-slate-300 text-marca focus:ring-2 focus:ring-marca-500 cursor-pointer"
                        />
                    </th>
                    <th>Nombre y Apellido</th>
                    <th>Beneficio</th>
                    <th>Edad</th>
                    <th class="text-center">Estatus</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-zinc-700"></tbody>
        </table>

        {{-- 3 Botones inferiores de acción --}}
        <div class="atlas-dock-br-wrap -mx-6 -mb-6 mt-6 pt-2">
            <footer class="atlas-dock-br">
            <button
                type="button"
                id="btn-actualizar-precarga"
                class="inline-flex w-full sm:w-auto items-center justify-center rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-atlas-card transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
            >
                Actualizar cambios
            </button>

            <button
                type="button"
                id="btn-aceptar-precarga"
                class="inline-flex w-full sm:w-auto items-center justify-center rounded-xl bg-green-600 px-5 py-2.5 text-sm font-medium text-white shadow-atlas-card transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-green-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 cursor-pointer"
            >
                Aceptar
            </button>

            <button
                type="button"
                id="btn-cancelar-precarga"
                class="inline-flex w-full sm:w-auto items-center justify-center rounded-xl bg-red-600 px-5 py-2.5 text-sm font-medium text-white shadow-atlas-card transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-red-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 cursor-pointer"
            >
                Cancelar
            </button>
        </footer>
        </div>
    @endcomponent
</div>

{{-- Modal para agregar manualmente una persona a la precarga --}}
@component('components.modal', [
    'id' => 'modal-agregar-persona-precarga',
    'titulo' => 'Agregar persona a la precarga',
    'subtitulo' => 'Selecciona un empleado o familiar y el beneficio aplicable.',
    'tamano' => 'lg',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Asignar beneficio',
    'varianteConfirmar' => 'green',
])
    <form id="form-agregar-persona-precarga"
        enctype="multipart/form-data"
        data-reglas="{{ json_encode($reglas_beneficios ?? [], JSON_UNESCAPED_UNICODE) }}"
        data-beneficios-meta="{{ json_encode($tipos_beneficio_meta ?? [], JSON_UNESCAPED_UNICODE) }}"
        class="space-y-4"
        novalidate>
        @component('components.alerta_formulario')
        @endcomponent

        @component('components.select', [
            'label' => '1. Tipo de beneficiario',
            'id' => 'precarga_tipo_persona',
            'name' => 'tipo_persona',
            'placeholder' => 'Empleados y Familiares',
            'selected' => 'todos',
            'options' => [
                'todos' => 'Empleados y Familiares',
                'empleado' => 'Solo Empleados',
                'familiar' => 'Solo Familiares',
            ],
        ])
        @endcomponent

        @component('components.select', [
            'label' => '2. Empleado o Familiar',
            'id' => 'precarga_persona_id',
            'name' => 'persona_id',
            'placeholder' => 'Buscar empleado o familiar por nombre o cédula...',
            'required' => true,
            'search' => true,
            'remoteUrl' => '/api/select/personas',
            'options' => [],
        ])
        @endcomponent

        @component('components.select', [
            'label' => '3. Tipo de beneficio',
            'id' => 'precarga_beneficio_id',
            'name' => 'beneficio_id',
            'placeholder' => 'Selecciona primero empleado o familiar...',
            'required' => true,
            'search' => true,
            'disabled' => true,
            'options' => [],
        ])
        @endcomponent

        {{-- Tarjeta informativa dinámica según Contrato Colectivo y soporte documental --}}
        <article id="precarga-panel-regla-beneficio" class="hidden rounded-2xl border border-slate-200 bg-slate-50 p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span id="precarga-regla-clausula" class="inline-flex items-center rounded-full bg-marca px-2.5 py-0.5 text-xs font-semibold text-white"></span>
                <span id="precarga-regla-badge-doc"></span>
            </div>
            <p id="precarga-regla-periodicidad" class="text-xs font-semibold text-zinc-900"></p>
            <p id="precarga-regla-nota" class="text-xs text-zinc-600"></p>

            <div id="precarga-bloque-documento-beneficio" class="hidden space-y-2.5 border-t border-slate-200 pt-3">
                <div id="precarga-estado-doc-vigente" class="hidden rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-xs text-green-800"></div>
                <div id="precarga-contenedor-select-tipo-doc"></div>
                <div>
                    <label for="precarga_archivo_soporte" class="block text-xs font-semibold text-zinc-900 mb-1">
                        Soporte documental PDF, JPG o PNG máximo 5 MB
                    </label>
                    <input
                        id="precarga_archivo_soporte"
                        name="archivo_soporte"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png,.webp"
                        class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-zinc-700 outline-none transition duration-200 focus:border-black focus:ring-2 focus:ring-black focus:ring-offset-2 file:mr-2.5 file:rounded-lg file:border-0 file:bg-zinc-900 file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-white hover:file:bg-zinc-800 cursor-pointer"
                    />
                </div>
            </div>
        </article>
    </form>
@endcomponent

{{-- Modal confirmación Aceptar precarga --}}
@component('components.modal_alerta_confirmacion', [
    'id' => 'modal-confirmar-aceptar-precarga',
    'titulo' => 'Confirmar carga masiva',
    'mensaje' => '¿Estás seguro de realizar/generar esta carga masiva?',
    'variante' => 'yellow',
    'varianteCancelar' => 'red',
    'textoCancelar' => 'Cancelar',
    'varianteAceptar' => 'green',
    'textoAceptar' => 'Aceptar',
])
@endcomponent

{{-- Modal advertencia Cancelar precarga --}}
@component('components.modal_alerta_confirmacion', [
    'id' => 'modal-confirmar-cancelar-precarga',
    'titulo' => 'Cancelar precarga masiva',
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
    <script type="module" src="/js/precarga_beneficios.js"></script>
@endpush

@extends('layouts.app')

@section('titulo', 'Explorador de Archivos')

@section('main_class', 'ml-64 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Cabecera del módulo --}}
    <header class="atlas-bento-card col-span-full relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-2xl bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-10 w-10 items-center justify-center rounded-xl bg-white text-marca shadow-atlas-card">
            <i data-lucide="folder-open" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
        <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
            <span>Archivo Institucional <span class="text-red-400 font-bold">INCES</span></span>
        </span>
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Explorador de Archivos</h1>
        <p class="text-sm text-slate-300">Consulta la estructura documental por trabajador o explora el archivo general del personal registrado</p>
    </div>
    </header>

    {{-- Barra superior de selección y modo global --}}
    <section id="barra-explorador" class="col-span-full rounded-2xl bg-white p-6 shadow-atlas-card flex flex-col lg:flex-row lg:items-center gap-4">
        <div class="flex-1">
            @component('components.select', [
                'id' => 'explorador_empleado_id',
                'name' => 'empleado_id',
                'label' => 'Buscar trabajador',
                'placeholder' => 'Buscar empleado por nombre o cédula...',
                'search' => true,
                'remoteUrl' => '/api/select/empleados?incluir_pendientes=1',
                'options' => [],
            ])
            @endcomponent
        </div>

        <button
            type="button"
            id="btn-explorador-todos"
            class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-[transform,background-color,border-color,color,opacity] duration-200 hover:bg-marca-700 hover:-translate-y-0.5 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
        >
            <i data-lucide="folders" class="h-4 w-4" aria-hidden="true"></i>
            <span>Todos</span>
        </button>
    </section>

    {{-- Modo A: Tarjeta de perfil del trabajador compartida --}}
    @component('components.perfil_trabajador_card', [
        'prefijo' => 'perfil',
        'oculto' => true,
        'claseExtra' => 'col-span-full',
    ])
    @endcomponent

    {{-- Contenedor del árbol de carpetas y archivos --}}
    <section id="seccion-carpetas" class="col-span-full rounded-2xl bg-white p-6 shadow-atlas-card space-y-4">
        <header class="flex items-center justify-between gap-3 border-b border-slate-200 pb-4">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-marca-100 text-marca-800">
                    <i data-lucide="folder-tree" class="h-5 w-5" aria-hidden="true"></i>
                </div>
                <div>
                    <h2 id="titulo-carpetas" class="text-lg font-semibold text-zinc-900">Carpetas</h2>
                    <p id="subtitulo-carpetas" class="text-xs text-zinc-500">Explora subcarpetas y visualiza o descarga documentos de forma segura.</p>
                </div>
            </div>
        </header>

        <div id="arbol-carpetas" class="space-y-2">
            <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-zinc-500">
                Selecciona un trabajador o pulsa <strong>Todos</strong> para explorar las carpetas.
            </p>
        </div>
    </section>
</div>

{{-- Modal de confirmación de descarga --}}
@component('components.modal_alerta_confirmacion', [
    'id' => 'modal-confirmar-descarga',
    'titulo' => 'Confirmar descarga',
    'mensaje' => '¿Estás seguro de descargar este archivo?',
    'submensajeId' => 'descarga-nombre-archivo',
    'variante' => 'yellow',
    'varianteCancelar' => 'red',
    'textoCancelar' => 'Cancelar',
    'varianteAceptar' => 'green',
    'textoAceptar' => 'Aceptar',
])
@endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/archivos.js"></script>
@endpush

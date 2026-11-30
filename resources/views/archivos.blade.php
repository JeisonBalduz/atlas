@extends('layouts.app')

@section('titulo', 'Explorador de Archivos')

@push('styles')
<style nonce="{{ $csp_nonce }}">
    #tarjeta-perfil-trabajador {
        background: linear-gradient(135deg, var(--color-marca-50) 0%, #ffffff 55%, var(--color-marca-100) 100%);
    }
</style>
@endpush

@section('main_class', 'ml-20 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6 bg-slate-50')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Cabecera del módulo --}}
    <header class="col-span-full rounded-3xl border border-zinc-900 bg-zinc-950 p-6 sm:p-7 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col gap-2">
        <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-zinc-300">
            <i data-lucide="folder-open" class="h-3.5 w-3.5" aria-hidden="true"></i>
            <span>Archivo Institucional · DocumentosInces</span>
        </span>
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Explorador de Archivos</h1>
        <p class="text-sm text-zinc-400">Consulta la estructura documental por trabajador o explora el archivo general del personal registrado.</p>
    </header>

    {{-- Barra superior de selección y modo global --}}
    <section id="barra-explorador" class="col-span-full rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)] flex flex-col lg:flex-row lg:items-center gap-4">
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
            class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-marca px-5 py-2.5 text-sm font-medium text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all hover:bg-marca-700 focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
        >
            <i data-lucide="folders" class="h-4 w-4" aria-hidden="true"></i>
            <span>Todos</span>
        </button>
    </section>

    {{-- Modo A: Tarjeta de perfil del trabajador con degradado de marca --}}
    <article id="tarjeta-perfil-trabajador" class="hidden col-span-full rounded-3xl border border-marca-200 p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)]">
        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
            <img
                id="perfil-foto"
                src=""
                alt="Foto del trabajador"
                class="hidden h-16 w-16 rounded-2xl object-cover ring-4 ring-white shrink-0"
            />
            <div
                id="perfil-iniciales"
                class="flex h-16 w-16 items-center justify-center rounded-2xl bg-marca text-xl font-bold text-white ring-4 ring-white shrink-0"
            ></div>

            <div class="min-w-0">
                <h2 id="perfil-nombre" class="text-xl font-bold text-zinc-900"></h2>
                <p id="perfil-cedula" class="text-sm font-medium text-marca-700"></p>
            </div>
        </div>

        <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
            <div class="rounded-xl border border-slate-200 bg-white p-3">
                <dt class="text-xs font-medium text-zinc-500">Cargo</dt>
                <dd id="perfil-cargo" class="mt-1 font-semibold text-zinc-900"></dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-3">
                <dt class="text-xs font-medium text-zinc-500">Estatus</dt>
                <dd id="perfil-estatus" class="mt-1 font-semibold text-zinc-900"></dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-3">
                <dt class="text-xs font-medium text-zinc-500">Departamento</dt>
                <dd id="perfil-departamento" class="mt-1 font-semibold text-zinc-900"></dd>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-3">
                <dt class="text-xs font-medium text-zinc-500">Dependencia</dt>
                <dd id="perfil-dependencia" class="mt-1 font-semibold text-zinc-900"></dd>
            </div>
        </dl>
    </article>

    {{-- Contenedor del árbol de carpetas y archivos --}}
    <section id="seccion-carpetas" class="col-span-full rounded-3xl border border-slate-200 bg-white p-6 shadow-[0_15px_30px_rgba(0,0,0,0.05)] space-y-4">
        <header class="flex items-center justify-between gap-3 border-b border-slate-200 pb-4">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-marca-50 border border-marca-200 text-marca-800">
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
<dialog
    id="modal-confirmar-descarga"
    role="alertdialog"
    aria-modal="true"
    aria-labelledby="modal-confirmar-descarga-titulo"
    aria-describedby="modal-confirmar-descarga-descripcion"
    closedby="any"
    class="z-60 m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-zinc-200 bg-white p-0 text-zinc-900 shadow-[0_15px_30px_rgba(0,0,0,0.05)] overscroll-contain backdrop:bg-zinc-900/50 backdrop:backdrop-blur-xs backdrop:overflow-hidden backdrop:overscroll-contain"
>
    <section class="p-6 space-y-4">
        <header class="flex items-center justify-between gap-3">
            <h2 id="modal-confirmar-descarga-titulo" class="text-zinc-900 font-semibold text-base">
                Confirmar descarga
            </h2>
        </header>

        <div
            id="modal-confirmar-descarga-descripcion"
            class="bg-yellow-50 border border-yellow-200 text-yellow-900 rounded-lg p-4 text-sm leading-relaxed"
        >
            <p>¿Estás seguro de descargar este archivo?</p>
            <p id="descarga-nombre-archivo" class="mt-1 font-semibold"></p>
        </div>

        <footer class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-1">
            <button
                type="button"
                id="btn-cancelar-descarga"
                class="w-full sm:w-auto rounded-lg px-4 py-2 text-sm font-medium bg-red-600 hover:bg-red-700 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 cursor-pointer"
            >
                Cancelar
            </button>
            <button
                type="button"
                id="btn-aceptar-descarga"
                class="w-full sm:w-auto rounded-lg px-4 py-2 text-sm font-medium bg-green-600 hover:bg-green-700 text-white shadow-[0_15px_30px_rgba(0,0,0,0.05)] transition-all focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 cursor-pointer"
            >
                Aceptar
            </button>
        </footer>
    </section>
</dialog>
@endsection

@push('scripts')
    <script type="module" src="/js/archivos.js"></script>
@endpush

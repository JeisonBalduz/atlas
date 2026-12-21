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
<div
    id="explorador-archivos-app"
    data-carpeta-inicial="{{ $carpeta_inicial_id ?? '' }}"
    data-puede-crear="{{ !empty($puede_crear) ? '1' : '0' }}"
    data-puede-editar="{{ !empty($puede_editar) ? '1' : '0' }}"
    class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada"
>
    {{-- Fila Superior Bento: Hero Oscura (5 cols) + 3 KPIs esculpidos (7 cols) --}}
    <header class="atlas-bento-card col-span-full xl:col-span-5 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-grafito-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="folder-open" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-3 h-full">
            <div class="space-y-2">
                <span class="inline-flex w-fit items-center rounded-md bg-white/12 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider leading-none text-white">
                    <span>Archivo Institucional <span class="font-bold text-red-500">INCES</span></span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Explorador de Archivos</h1>
                <p class="text-sm text-slate-300">Organiza expedientes en carpetas, agrupa trabajadores al estilo Android y consulta cada expediente en vista vertical.</p>
            </div>
        </div>
    </header>

    <div class="col-span-full xl:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-4">
        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
                <i data-lucide="users" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 text-white flex flex-col justify-between h-full">
                <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Trabajadores</span>
                <div class="mt-4">
                    <p id="kpi-archivos-trabajadores" class="text-3xl font-bold text-white tabular-nums">0</p>
                    <p class="mt-1 text-xs text-marca-100">Carpetas de personal</p>
                </div>
            </div>
        </article>

        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-sky-600 text-white shadow-atlas-card">
                <i data-lucide="folders" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Grupos</span>
                <div class="mt-4">
                    <p id="kpi-archivos-grupos" class="text-3xl font-bold text-zinc-900 tabular-nums">0</p>
                    <p class="mt-1 text-xs text-zinc-500">Carpetas organizadas</p>
                </div>
            </div>
        </article>

        <article class="atlas-bento-card relative">
            <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-white shadow-atlas-card overflow-hidden"></div>
            <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-green-600 text-white shadow-atlas-card">
                <i data-lucide="hard-drive" class="h-5 w-5" aria-hidden="true"></i>
            </div>
            <div class="relative z-10 p-5 sm:p-6 pr-14 flex flex-col justify-between h-full">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Espacio Total</span>
                <div class="mt-4">
                    <p id="kpi-archivos-peso" class="text-3xl font-bold text-zinc-900 tabular-nums">0 KB</p>
                    <p id="kpi-archivos-docs" class="mt-1 text-xs text-zinc-500 tabular-nums">0 archivos registrados</p>
                </div>
            </div>
        </article>
    </div>

    {{-- Grid principal estilo Google Drive + Agrupación Android (con dock de botones incrustado .atlas-dock-tr) --}}
    <section id="seccion-carpetas" class="col-span-full rounded-2xl bg-white shadow-atlas-card">
        <header class="relative z-40 flex flex-col gap-3 rounded-t-2xl border-b border-slate-100 px-5 sm:px-6 pt-5 pb-4 sm:flex-row sm:items-start sm:justify-between sm:pr-0 sm:pt-0">
            <div class="min-w-0 sm:pt-5">
                <nav id="breadcrumbs-general" aria-label="Ruta actual" class="flex flex-wrap items-center gap-1.5 text-base sm:text-lg font-semibold leading-snug text-zinc-900">
                    <button type="button" data-nav-carpeta="" class="text-left text-zinc-900 hover:text-marca transition-colors cursor-pointer">
                        Archivos Generales
                    </button>
                </nav>
                <p id="subtitulo-carpetas" class="text-xs sm:text-[13px] leading-relaxed text-zinc-500 mt-1">
                    Haz clic en un trabajador para abrir su expediente vertical. Arrastra una carpeta sobre otra para agruparla al estilo Android.
                </p>
            </div>

            <div class="atlas-dock-tr shrink-0">
                <button
                    type="button"
                    id="btn-explorador-todos"
                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-marca px-3.5 text-xs font-semibold text-white shadow-atlas-card transition-[transform,background-color] duration-150 hover:bg-marca-700 active:scale-[0.97] focus:outline-none focus:ring-2 focus:ring-marca-500 focus:ring-offset-2 cursor-pointer"
                >
                    <i data-lucide="layout-grid" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    <span>Todos</span>
                </button>

                @if (!empty($puede_crear) || !empty($puede_editar))
                    <button
                        type="button"
                        id="btn-nueva-carpeta-general"
                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-grafito-950 px-3.5 text-xs font-semibold text-white shadow-atlas-card transition-[transform,background-color] duration-150 hover:bg-grafito-800 active:scale-[0.97] focus:outline-none focus:ring-2 focus:ring-grafito-700 focus:ring-offset-2 cursor-pointer"
                    >
                        <i data-lucide="folder-plus" class="h-3.5 w-3.5" aria-hidden="true"></i>
                        <span>Nueva carpeta</span>
                    </button>
                @endif

                <a
                    href="/archivos/cargar"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-white px-3 text-xs font-semibold text-marca shadow-atlas-card transition-colors hover:bg-marca hover:text-white"
                >
                    <i data-lucide="file-up" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    <span>Cargar archivos</span>
                </a>

                <button
                    type="button"
                    id="btn-refrescar-general"
                    title="Actualizar vista"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-white text-zinc-700 shadow-atlas-card transition-[transform,background-color,color] duration-150 hover:bg-marca hover:text-white active:scale-95 cursor-pointer"
                >
                    <i data-lucide="refresh-cw" class="h-4 w-4" aria-hidden="true"></i>
                </button>
            </div>
        </header>

        {{-- Buscador integrado dentro de la card --}}
        <div class="px-5 sm:px-6 pt-4">
            <label for="buscador-archivos-general" class="sr-only">Buscar trabajador o carpeta</label>
            <div class="relative">
                <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-zinc-400" aria-hidden="true"></i>
                <input
                    id="buscador-archivos-general"
                    type="search"
                    autocomplete="off"
                    placeholder="Buscar trabajador por nombre, apellido, cédula o nombre de carpeta..."
                    class="w-full h-11 rounded-xl border border-slate-200 bg-slate-50 pl-10 pr-4 text-sm text-zinc-900 placeholder:text-zinc-400 outline-none transition-[border-color,background-color,box-shadow] duration-150 focus:border-marca focus:bg-white focus:ring-2 focus:ring-marca-500/20"
                />
            </div>
        </div>

        {{-- Zona de soltado rápida para sacar carpetas de un grupo hacia la raíz (visible solo dentro de un grupo) --}}
        <div
            id="zona-sacar-grupo"
            data-drop-raiz="1"
            class="hidden mx-5 sm:mx-6 mt-4 rounded-xl border-2 border-dashed border-marca-300 bg-marca-50/70 px-4 py-3 text-center text-xs font-semibold text-marca transition-[background-color,border-color,transform] duration-150"
        >
            Suelta aquí la carpeta para sacarla de este grupo y devolverla al Archivo General
        </div>

        <div id="grid-carpetas-generales" class="p-5 sm:p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
            <div class="col-span-full py-12 text-center text-sm text-zinc-500">
                Cargando carpetas del archivo institucional...
            </div>
        </div>

        <div id="paginacion-carpetas-generales" class="hidden border-t border-slate-100 px-5 sm:px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-3">
            <p id="contador-carpetas-visibles" class="text-xs font-medium text-zinc-500 tabular-nums"></p>
            <button
                type="button"
                id="btn-cargar-mas-carpetas"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-marca-50 px-4 py-2 text-xs font-semibold text-marca transition-colors hover:bg-marca hover:text-white cursor-pointer"
            >
                <i data-lucide="plus" class="h-3.5 w-3.5" aria-hidden="true"></i>
                <span>Cargar más carpetas</span>
            </button>
        </div>
    </section>
</div>

{{-- Modal: Crear / Renombrar Carpeta o Grupo --}}
@component('components.modal', [
    'id' => 'modal-carpeta-archivo',
    'titulo' => 'Nueva carpeta',
    'subtitulo' => 'Organiza carpetas de trabajadores o subgrupos con el nombre que necesites.',
    'tamano' => 'sm',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Guardar carpeta',
    'varianteConfirmar' => 'marca',
])
    <form id="form-carpeta-archivo" class="space-y-4" novalidate>
        <input type="hidden" id="carpeta-form-modo" value="crear" />
        <input type="hidden" id="carpeta-form-id" value="" />
        <input type="hidden" id="carpeta-form-padre-id" value="" />
        <input type="hidden" id="carpeta-form-empleados-iniciales" value="" />

        <div class="space-y-1.5">
            <label for="carpeta-form-nombre" class="block text-sm font-medium text-zinc-900">Nombre de la carpeta</label>
            <input
                id="carpeta-form-nombre"
                type="text"
                maxlength="120"
                required
                placeholder="Ej: Gerencia Regional, Expedientes 2026..."
                class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-zinc-900 outline-none focus:border-marca focus:bg-white focus:ring-2 focus:ring-marca-500/20"
            />
        </div>

        <div id="carpeta-form-colores-wrap" class="space-y-2">
            <span class="block text-sm font-medium text-zinc-900">Color de etiqueta</span>
            <div class="flex flex-wrap items-center gap-2" role="radiogroup" aria-label="Color de carpeta">
                @foreach (['marca' => 'bg-marca', 'grafito' => 'bg-grafito-900', 'sky' => 'bg-sky-600', 'green' => 'bg-green-600', 'yellow' => 'bg-yellow-600', 'red' => 'bg-red-600'] as $claveColor => $bgClase)
                    <label class="cursor-pointer">
                        <input type="radio" name="color_carpeta" value="{{ $claveColor }}" {{ $claveColor === 'marca' ? 'checked' : '' }} class="peer sr-only" />
                        <span class="flex h-8 w-8 items-center justify-center rounded-full {{ $bgClase }} text-white ring-2 ring-transparent ring-offset-2 peer-checked:ring-marca transition-transform active:scale-95">
                            <i data-lucide="folder" class="h-4 w-4" aria-hidden="true"></i>
                        </span>
                    </label>
                @endforeach
            </div>
        </div>

        <p id="carpeta-form-error" class="hidden rounded-xl bg-red-600 px-3.5 py-2 text-xs font-semibold text-white" role="alert"></p>
    </form>
@endcomponent

{{-- Modal: Agrupar / Mover Carpeta de Trabajador estilo Android --}}
@component('components.modal', [
    'id' => 'modal-agrupar-carpeta',
    'titulo' => 'Agrupar carpeta de trabajador',
    'subtitulo' => 'Elige un grupo existente, crea uno nuevo o devuélvela a la raíz del Archivo General.',
    'tamano' => 'md',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Aplicar agrupación',
    'varianteConfirmar' => 'marca',
])
    <div class="space-y-4">
        <div id="agrupar-trabajador-resumen" class="rounded-xl bg-slate-50 p-3.5 text-sm font-medium text-zinc-900"></div>

        <div class="space-y-2">
            <span class="block text-xs font-semibold uppercase tracking-wider text-zinc-500">Seleccionar ubicación destino</span>
            <div id="agrupar-lista-destinos" class="max-h-60 overflow-y-auto space-y-1.5 pr-1"></div>
        </div>

        <div class="border-t border-slate-100 pt-3 space-y-2">
            <label for="agrupar-nuevo-nombre" class="block text-xs font-semibold uppercase tracking-wider text-zinc-500">
                O crear un grupo nuevo ahora mismo
            </label>
            <input
                id="agrupar-nuevo-nombre"
                type="text"
                maxlength="120"
                placeholder="Nombre del nuevo grupo (opcional)..."
                class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2 text-sm text-zinc-900 outline-none focus:border-marca focus:bg-white focus:ring-2 focus:ring-marca-500/20"
            />
        </div>

        <p id="agrupar-error" class="hidden rounded-xl bg-red-600 px-3.5 py-2 text-xs font-semibold text-white" role="alert"></p>
    </div>
@endcomponent

{{-- Modal: Confirmar eliminación segura de carpeta --}}
@component('components.modal_alerta_confirmacion', [
    'id' => 'modal-confirmar-eliminar-carpeta',
    'titulo' => 'Eliminar carpeta',
    'mensaje' => 'Las carpetas y archivos dentro de ella NO se borrarán: regresarán automáticamente al nivel superior.',
    'submensajeId' => 'eliminar-carpeta-nombre',
    'variante' => 'red',
    'varianteCancelar' => 'zinc',
    'textoCancelar' => 'Cancelar',
    'varianteAceptar' => 'red',
    'textoAceptar' => 'Eliminar carpeta',
])
@endcomponent
@endsection

@push('scripts')
    <script type="module" src="/js/archivos.js"></script>
@endpush

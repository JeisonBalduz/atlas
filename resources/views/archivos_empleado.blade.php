@extends('layouts.app')

@section('titulo', ($perfil_inicial['nombre_completo'] ?? 'Expediente') . ' | Explorador de Archivos')

@section('main_class', 'ml-64 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
@php
    $perfil = $perfil_inicial ?? [];
    $res = $resumen_inicial ?? [];
    $bytes = (int) ($res['peso_total_bytes'] ?? 0);
    $pesoFmt = $bytes < 1024
        ? $bytes . ' B'
        : ($bytes < 1048576 ? number_format($bytes / 1024, 1) . ' KB' : number_format($bytes / 1048576, 2) . ' MB');
@endphp
<div
    id="expediente-drive-app"
    data-empleado-id="{{ (int) ($empleado_id ?? 0) }}"
    data-puede-crear="{{ !empty($puede_crear) ? '1' : '0' }}"
    data-puede-editar="{{ !empty($puede_editar) ? '1' : '0' }}"
    class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada"
>
    {{-- Navegación de retorno limpia fuera de cualquier card --}}
    <nav aria-label="Ruta del expediente" class="col-span-full flex flex-wrap items-center gap-2 text-xs sm:text-sm font-medium text-zinc-600">
        <a
            href="/archivos"
            class="inline-flex items-center gap-1.5 rounded-xl bg-white px-3.5 py-2 text-xs font-semibold text-marca shadow-atlas-card transition-[transform,background-color,color] duration-150 hover:bg-marca hover:text-white active:scale-[0.97]"
        >
            <i data-lucide="arrow-left" class="h-3.5 w-3.5" aria-hidden="true"></i>
            <span>Archivo General</span>
        </a>
        @foreach (($breadcrumbs_inicial ?? []) as $crumb)
            <span class="text-zinc-400">/</span>
            <a href="/archivos?carpeta={{ (int) $crumb['carpeta_id'] }}" class="rounded-lg px-2 py-1 text-zinc-700 hover:bg-white hover:text-marca transition-colors">
                {{ $crumb['nombre'] }}
            </a>
        @endforeach
        <span class="text-zinc-400">/</span>
        <span class="font-semibold text-zinc-900">{{ $perfil['nombre_completo'] ?? 'Expediente' }}</span>
    </nav>

    {{-- Fila Superior Bento: Cabecera del Trabajador (8 cols, sin botones) + Peso Total del Expediente (4 cols) --}}
    <header class="atlas-bento-card col-span-full xl:col-span-8 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-grafito-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="folder-kanban" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col justify-between gap-4 h-full">
            <div class="space-y-2">
                <span class="inline-flex w-fit items-center rounded-md bg-white/12 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider leading-none text-white">
                    <span>Expediente Digital <span class="font-bold text-red-500">INCES</span></span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">
                    {{ $perfil['nombre_completo'] ?? 'Expediente del Trabajador' }}
                </h1>
                <p class="text-sm text-slate-300">
                    Cédula: <strong class="text-white">{{ $perfil['cedula'] ?? '—' }}</strong>
                    · {{ $perfil['cargo'] ?? 'Sin cargo' }}
                    · {{ $perfil['dependencia'] ?? 'Sin dependencia' }}
                </p>
            </div>
        </div>
    </header>

    <article class="atlas-bento-card col-span-full xl:col-span-4 relative">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-marca via-marca-800 to-marca-700 shadow-atlas-card overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="hard-drive" class="h-5 w-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-5 sm:p-6 pr-14 text-white flex flex-col justify-between h-full">
            <span class="text-xs font-semibold uppercase tracking-wider text-marca-200">Peso de la Carpeta</span>
            <div class="mt-4">
                <p id="kpi-emp-peso" class="text-3xl font-bold text-white tabular-nums">{{ $pesoFmt }}</p>
                <p id="kpi-emp-resumen" class="mt-1 text-xs text-marca-100 tabular-nums">
                    {{ (int) ($res['total_archivos'] ?? 0) }} archivos · {{ (int) ($res['total_carpetas'] ?? 0) }} carpetas
                </p>
            </div>
        </div>
    </article>

    {{-- Tarjeta de perfil resumida --}}
    @component('components.perfil_trabajador_card', [
        'prefijo' => 'perfil',
        'oculto' => false,
        'claseExtra' => 'col-span-full',
    ])
    @endcomponent

    {{-- Árbol vertical completo estilo Google Drive con dock de botones incrustado .atlas-dock-tr --}}
    <section class="col-span-full rounded-2xl bg-white shadow-atlas-card self-start">
        <header class="relative z-40 flex flex-col gap-3 rounded-t-2xl border-b border-slate-100 px-5 sm:px-6 pt-5 pb-4 sm:flex-row sm:items-start sm:justify-between sm:pr-0 sm:pt-0">
            <div class="min-w-0 sm:pt-5">
                <h2 class="text-base sm:text-lg font-semibold leading-snug text-zinc-900">Carpetas y Documentos del Expediente</h2>
                <p class="text-xs sm:text-[13px] leading-relaxed text-zinc-500 mt-1">
                    Las carpetas de documentos personales aparecen directamente aquí junto a Familiares, Expediente Médico y tus carpetas personalizadas.
                </p>
            </div>

            <div class="atlas-dock-tr shrink-0">
                <a
                    href="/archivos/empleado/{{ (int) ($empleado_id ?? 0) }}/zip"
                    id="btn-descargar-zip-expediente"
                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-green-600 px-3.5 text-xs font-semibold text-white shadow-atlas-card transition-[transform,background-color] duration-150 hover:bg-green-700 active:scale-[0.97]"
                >
                    <i data-lucide="archive" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    <span>Descargar ZIP</span>
                </a>

                @if (!empty($puede_crear) || !empty($puede_editar))
                    <button
                        type="button"
                        id="btn-nueva-carpeta-empleado"
                        class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-marca px-3.5 text-xs font-semibold text-white shadow-atlas-card transition-[transform,background-color] duration-150 hover:bg-marca-700 active:scale-[0.97] cursor-pointer"
                    >
                        <i data-lucide="folder-plus" class="h-3.5 w-3.5" aria-hidden="true"></i>
                        <span>Nueva carpeta</span>
                    </button>
                @endif

                <a
                    href="/archivos/cargar"
                    class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-grafito-950 px-3.5 text-xs font-semibold text-white shadow-atlas-card transition-[transform,background-color] duration-150 hover:bg-grafito-800 active:scale-[0.97]"
                >
                    <i data-lucide="file-up" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    <span>Cargar documento</span>
                </a>

                <button
                    type="button"
                    id="btn-refrescar-expediente"
                    title="Actualizar expediente"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-white text-zinc-700 shadow-atlas-card transition-[transform,background-color,color] duration-150 hover:bg-marca hover:text-white active:scale-95 cursor-pointer"
                >
                    <i data-lucide="refresh-cw" class="h-4 w-4" aria-hidden="true"></i>
                </button>
            </div>
        </header>

        {{-- Filtro rápido y controles expandir/contraer integrados dentro de la card --}}
        <div class="px-5 sm:px-6 pt-4 flex flex-col sm:flex-row sm:items-center gap-3">
            <div class="relative flex-1 min-w-0">
                <label for="buscador-archivos-empleado" class="sr-only">Filtrar carpetas o documentos del trabajador</label>
                <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-zinc-400" aria-hidden="true"></i>
                <input
                    id="buscador-archivos-empleado"
                    type="search"
                    autocomplete="off"
                    placeholder="Buscar por nombre de archivo, tipo o carpeta..."
                    class="w-full h-10 rounded-xl border border-slate-200 bg-slate-50 pl-10 pr-4 text-sm text-zinc-900 placeholder:text-zinc-400 outline-none transition-[border-color,background-color,box-shadow] duration-150 focus:border-marca focus:bg-white focus:ring-2 focus:ring-marca-500/20"
                />
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                <button
                    type="button"
                    id="btn-expandir-todas"
                    class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-medium text-zinc-700 hover:bg-marca-50 hover:text-marca transition-colors cursor-pointer"
                >
                    Expandir todo
                </button>
                <button
                    type="button"
                    id="btn-contraer-todas"
                    class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-medium text-zinc-700 hover:bg-marca-50 hover:text-marca transition-colors cursor-pointer"
                >
                    Contraer todo
                </button>
            </div>
        </div>

        <div id="arbol-carpetas-empleado" class="p-5 sm:p-6 space-y-3">
            <p class="py-10 text-center text-sm text-zinc-500">Cargando estructura documental...</p>
        </div>
    </section>
</div>

{{-- Modal: Crear / Renombrar Carpeta o Subcarpeta del Trabajador --}}
@component('components.modal', [
    'id' => 'modal-carpeta-empleado',
    'titulo' => 'Nueva carpeta en el expediente',
    'subtitulo' => 'Crea carpetas y subcarpetas personalizadas para organizar los archivos de este trabajador.',
    'tamano' => 'sm',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Guardar carpeta',
    'varianteConfirmar' => 'marca',
])
    <form id="form-carpeta-empleado" class="space-y-4" novalidate>
        <input type="hidden" id="emp-carpeta-modo" value="crear" />
        <input type="hidden" id="emp-carpeta-id" value="" />
        <input type="hidden" id="emp-carpeta-padre-id" value="" />

        <div id="emp-carpeta-ubicacion-info" class="hidden rounded-xl bg-marca-50 px-3.5 py-2 text-xs font-medium text-marca"></div>

        <div class="space-y-1.5">
            <label for="emp-carpeta-nombre" class="block text-sm font-medium text-zinc-900">Nombre de la carpeta</label>
            <input
                id="emp-carpeta-nombre"
                type="text"
                maxlength="120"
                required
                placeholder="Ej: Constancias 2026, Soportes Médicos..."
                class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-zinc-900 outline-none focus:border-marca focus:bg-white focus:ring-2 focus:ring-marca-500/20"
            />
        </div>

        <p id="emp-carpeta-error" class="hidden rounded-xl bg-red-600 px-3.5 py-2 text-xs font-semibold text-white" role="alert"></p>
    </form>
@endcomponent

{{-- Modal: Mover Archivo (Árbol de Carpetas y Subcarpetas estilo Google Drive) --}}
@component('components.modal', [
    'id' => 'modal-mover-archivo',
    'titulo' => 'Mover archivo',
    'subtitulo' => 'Selecciona la carpeta o subcarpeta destino dentro del expediente del trabajador.',
    'tamano' => 'md',
    'textoCancelar' => 'Cancelar',
    'textoConfirmar' => 'Mover aquí',
    'varianteConfirmar' => 'marca',
])
    <div class="space-y-4">
        <div id="mover-archivo-resumen" class="flex items-center gap-2.5 rounded-xl bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-zinc-900"></div>

        <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Carpetas y subcarpetas disponibles</span>
                <button
                    type="button"
                    id="btn-crear-subcarpeta-desde-mover"
                    class="inline-flex items-center gap-1 rounded-lg bg-marca-50 px-2.5 py-1 text-xs font-semibold text-marca hover:bg-marca hover:text-white transition-colors cursor-pointer"
                >
                    <i data-lucide="folder-plus" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    <span>Nueva carpeta aquí</span>
                </button>
            </div>

            <div id="mover-arbol-destinos" class="max-h-64 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/70 p-2 space-y-1"></div>
        </div>

        <div id="mover-inline-nueva-carpeta" class="hidden rounded-xl border border-marca-200 bg-marca-50/60 p-3 space-y-2">
            <label for="mover-inline-nombre" class="block text-xs font-semibold text-marca">Crear subcarpeta dentro del destino seleccionado</label>
            <div class="flex gap-2">
                <input
                    id="mover-inline-nombre"
                    type="text"
                    maxlength="120"
                    placeholder="Nombre de la nueva carpeta..."
                    class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-zinc-900 outline-none focus:border-marca"
                />
                <button
                    type="button"
                    id="btn-confirmar-inline-carpeta"
                    class="rounded-lg bg-marca px-3 py-1.5 text-xs font-semibold text-white hover:bg-marca-700 cursor-pointer"
                >
                    Crear
                </button>
            </div>
        </div>

        <p id="mover-archivo-error" class="hidden rounded-xl bg-red-600 px-3.5 py-2 text-xs font-semibold text-white" role="alert"></p>
    </div>
@endcomponent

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

{{-- Modal de confirmación de eliminación de carpeta --}}
@component('components.modal_alerta_confirmacion', [
    'id' => 'modal-confirmar-eliminar-carpeta',
    'titulo' => 'Eliminar carpeta',
    'mensaje' => 'Ningún archivo será borrado: los documentos de esta carpeta volverán automáticamente al nivel superior o a su carpeta por tipo.',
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
    <script type="module" src="/js/archivos_empleado.js"></script>
@endpush

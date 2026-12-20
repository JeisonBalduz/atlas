@extends('layouts.app')

@section('titulo', 'Cargar Archivos | Atlas')

@section('main_class', 'ml-64 transition-[margin] duration-300 flex-1 h-screen overflow-y-auto px-6 md:px-10 xl:px-12 2xl:px-16 pb-12 pt-6')

@section('menu_lateral')
    @include('layouts.menu_lateral')
@endsection

@section('header')
    @include('layouts.header')
@endsection

@section('contenido')
<div class="w-full max-w-none mx-auto grid grid-cols-1 md:grid-cols-12 gap-6 atlas-vista-entrada">

    {{-- Card 1 (Bento Hero Oscura): Cabecera del módulo de carga documental --}}
    <header class="atlas-bento-card col-span-full relative z-30">
        <div class="atlas-scoop-tr absolute inset-0 rounded-[28px] bg-linear-to-br from-grafito-950 via-grafito-900 to-marca-950 shadow-atlas overflow-hidden"></div>
        <div class="absolute top-0 right-0 z-20 flex h-11 w-11 items-center justify-center rounded-full bg-white text-marca shadow-atlas-card">
            <i data-lucide="folder-up" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <div class="relative z-10 p-6 sm:p-7 pr-16 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4 h-full">
            <div class="space-y-2">
                <span class="inline-flex w-fit items-center rounded-md bg-white/15 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-slate-200">
                    <span>Expediente Digital <span class="text-red-400 font-bold">INCES</span></span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Cargar Archivos del Trabajador</h1>
                <p class="text-sm text-slate-300">Consulta los documentos cargados y faltantes de cada empleado y sube o actualiza recaudos individualmente.</p>
            </div>

            @component('components.dropdown_opciones', [
                'id' => 'opciones-cargar-archivos',
                'claseContenedor' => 'shrink-0',
            ])
                <a
                    href="/archivos"
                    role="menuitem"
                    class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm font-medium text-zinc-900 hover:bg-slate-50 transition-colors"
                >
                    <i data-lucide="folder-tree" class="h-4 w-4 text-marca shrink-0" aria-hidden="true"></i>
                    <span>Ir al Explorador</span>
                </a>
            @endcomponent
        </div>
    </header>

    {{-- Barra de búsqueda de trabajador --}}
    <section class="col-span-full rounded-2xl bg-white p-6 shadow-atlas-card flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div class="flex-1">
            @component('components.select', [
                'id' => 'carga_archivos_empleado_id',
                'name' => 'empleado_id',
                'label' => 'Buscar trabajador por nombre o cédula',
                'placeholder' => 'Escribe nombre completo o número de cédula...',
                'search' => true,
                'remoteUrl' => '/api/select/empleados?incluir_pendientes=1',
                'options' => [],
            ])
            @endcomponent
        </div>

        @component('components.boton_refrescar_tabla', [
            'id' => 'btn-refrescar-carga-expediente',
            'titulo' => 'Refrescar expediente del trabajador seleccionado',
        ])
        @endcomponent
    </section>

    {{-- Estado inicial sin trabajador seleccionado --}}
    <section id="carga-archivos-estado-vacio" class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center shadow-atlas-card space-y-3">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-marca-50 text-marca">
            <i data-lucide="file-up" class="h-7 w-7" aria-hidden="true"></i>
        </div>
        <div class="max-w-md mx-auto space-y-1">
            <h2 class="text-base font-semibold text-zinc-900">Selecciona un trabajador</h2>
            <p class="text-sm text-zinc-500">Elige un trabajador del buscador superior para verificar qué documentos tiene cargados, cuáles le faltan y cargar archivos uno por uno.</p>
        </div>
    </section>

    {{-- Estado de carga AJAX --}}
    <section id="carga-archivos-cargando" class="hidden col-span-full rounded-2xl bg-white p-10 text-center shadow-atlas-card">
        <p class="text-sm font-medium text-zinc-500">Consultando recaudos y expediente digital...</p>
    </section>

    {{-- Ficha resumen del trabajador seleccionado --}}
    @component('components.perfil_trabajador_card', [
        'prefijo' => 'carga-emp',
        'oculto' => true,
        'claseExtra' => 'col-span-full',
    ])
    @endcomponent

    {{-- Panel de cumplimiento y tarjetas de recaudos --}}
    <section id="panel-carga-recaudos" class="hidden col-span-full rounded-2xl bg-white shadow-atlas-card p-6 space-y-5">
        <header class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-slate-200 pb-4">
            <div class="flex flex-wrap items-center gap-2.5">
                <span id="badge-contador-obligatorios" class="inline-flex items-center gap-1.5 rounded-full border border-yellow-600 bg-yellow-600 px-3 py-1 text-xs font-semibold text-white">
                    <span id="texto-contador-obligatorios">Obligatorios vigentes: 0 / 0</span>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-green-600 bg-green-600 px-3 py-1 text-xs font-semibold text-white">
                    <span id="texto-contador-totales">Cargados totales: 0 / 0</span>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-red-600 bg-red-600 px-3 py-1 text-xs font-semibold text-white">
                    <span id="texto-contador-faltantes">Faltantes: 0</span>
                </span>
            </div>

            {{-- Filtro rápido visual: Todos | Faltantes | Cargados --}}
            <div class="inline-flex w-fit rounded-xl border border-slate-200 bg-slate-50 p-1" role="group" aria-label="Filtrar estado de documentos">
                <button type="button" data-filtro-recaudo="todos" class="btn-filtro-recaudo rounded-lg bg-marca px-3 py-1.5 text-xs font-medium text-white transition-[transform,background-color,border-color,color,opacity] cursor-pointer">Todos</button>
                <button type="button" data-filtro-recaudo="faltantes" class="btn-filtro-recaudo rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-500 hover:text-zinc-900 transition-[transform,background-color,border-color,color,opacity] cursor-pointer">Faltantes</button>
                <button type="button" data-filtro-recaudo="cargados" class="btn-filtro-recaudo rounded-lg px-3 py-1.5 text-xs font-medium text-zinc-500 hover:text-zinc-900 transition-[transform,background-color,border-color,color,opacity] cursor-pointer">Cargados</button>
            </div>
        </header>

        <div id="contenedor-recaudos-carga" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4"></div>
</section>
</div>
@endsection

@push('scripts')
    <script type="module" src="/js/cargar_archivos.js"></script>
@endpush
